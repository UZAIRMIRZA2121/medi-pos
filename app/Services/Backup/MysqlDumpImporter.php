<?php

namespace App\Services\Backup;

use App\Services\License\SettingsVault;
use Generator;
use Illuminate\Database\ConnectionInterface;
use Illuminate\Support\Facades\DB;
use RuntimeException;

/**
 * Imports the rows of a MySQL / MariaDB .sql backup (XAMPP mysqldump,
 * phpMyAdmin export, or this app's own MySQL backup) into the SQLite
 * database of a desktop install.
 *
 * - Only the data is taken from the file. The tables already exist on SQLite
 *   (Laravel migrations), so CREATE/ALTER/DROP and other MySQL statements are
 *   only read for column order, never executed.
 * - Rows are upserted by primary key, like the MySQL "Smart Sync" restore:
 *   existing records stay, records with the same id are replaced.
 * - Columns or tables that do not exist on this install are skipped and
 *   reported (backup from an older/newer version).
 * - Everything runs in one transaction: a broken file changes nothing.
 * - The file is streamed, so large backups do not need much memory.
 */
class MysqlDumpImporter
{
    /** Framework tables that belong to this install, not to the shop's data. */
    const SKIP_TABLES = array('migrations', 'sessions', 'cache', 'cache_locks', 'jobs', 'job_batches', 'failed_jobs');

    /** @var ConnectionInterface */
    private $db;
    /** @var \PDO */
    private $pdo;
    /** table => column names in the order of the dump's CREATE TABLE */
    private $dumpColumns = array();
    /** table => [column => true], or false when the table does not exist here */
    private $localColumns = array();
    /** table => [column => true] for TIMESTAMP columns of the dump's CREATE TABLE */
    private $timestampColumns = array();
    /** Time zone the dump wrote TIMESTAMP values in (mysqldump / phpMyAdmin: SET TIME_ZONE='+00:00'). */
    private $dumpTimeZone = null;
    /** @var \DateTimeZone the app's time zone, in which Laravel stores dates on SQLite */
    private $appTimeZone;
    /** prepared INSERT statements by table + column list */
    private $prepared = array();
    private $report;

    public function __construct(?ConnectionInterface $db = null)
    {
        $this->db = $db ?: DB::connection();
    }

    /** True when the file looks like a SQL dump (and not, say, a SQLite file or an image). */
    public static function looksLikeSqlDump(string $path): bool
    {
        $handle = @fopen($path, 'rb');
        if (!$handle) {
            return false;
        }
        $head = (string) fread($handle, 65536);
        fclose($handle);
        if ($head === '' || strpos($head, "\0") !== false) {
            return false;
        }

        return (bool) preg_match('/\b(CREATE\s+TABLE|INSERT\s+INTO|REPLACE\s+INTO)\b/i', $head);
    }

    /**
     * @return array{rows:int, tables:array<string,int>, skipped_tables:array<string,int>, skipped_columns:array<string,array>}
     */
    public function import(string $path): array
    {
        if ($this->db->getDriverName() !== 'sqlite') {
            throw new RuntimeException('The .sql import is only for the SQLite (desktop) database.');
        }
        $handle = @fopen($path, 'rb');
        if (!$handle) {
            throw new RuntimeException('The backup file could not be opened.');
        }

        $this->pdo = $this->db->getPdo();
        $this->report = array('rows' => 0, 'tables' => array(), 'skipped_tables' => array(), 'skipped_columns' => array());
        $this->dumpColumns = $this->localColumns = $this->prepared = $this->timestampColumns = array();
        $this->dumpTimeZone = null;
        $this->appTimeZone = new \DateTimeZone(date_default_timezone_get());

        // Rows arrive in table order, not in foreign-key order.
        $foreignKeys = (int) $this->pdo->query('PRAGMA foreign_keys')->fetchColumn();
        $this->pdo->exec('PRAGMA foreign_keys = OFF');
        $this->db->beginTransaction(); // nests as a savepoint if a transaction is already open
        try {
            foreach ($this->statements($handle) as $sql) {
                $this->handle($sql);
            }
            if ($this->report['rows'] === 0) {
                throw new RuntimeException('No data (INSERT statements) was found in this backup file.');
            }
            $this->db->commit();
        } catch (\Throwable $e) {
            $this->db->rollBack();
            throw $e;
        } finally {
            fclose($handle);
            $this->prepared = array();
            $this->pdo->exec('PRAGMA foreign_keys = ' . ($foreignKeys ? 'ON' : 'OFF'));
        }

        return $this->report;
    }

    // ---------------------------------------------------------------- statements

    private function handle(string $sql): void
    {
        if (preg_match('/^CREATE\s+(?:TEMPORARY\s+)?TABLE\s+(?:IF\s+NOT\s+EXISTS\s+)?' . self::NAME . '\s*\(/i', $sql, $m)) {
            list($this->dumpColumns[$m[1]], $this->timestampColumns[$m[1]]) = $this->columnsFromCreate($sql);

            return;
        }
        // MySQL stores TIMESTAMP in UTC and dumps it in the session time zone set here.
        if (preg_match('/^SET\s+(?:SESSION\s+|@@SESSION\.|@@)?TIME_ZONE\s*=\s*(.+)$/is', $sql, $m)) {
            $zone = trim(trim($m[1]), '\'"');
            try {
                $this->dumpTimeZone = $zone[0] === '@' || strcasecmp($zone, 'SYSTEM') === 0 ? null : new \DateTimeZone($zone);
            } catch (\Exception $e) {
                $this->dumpTimeZone = null;
            }

            return;
        }

        $header = '/^(?:INSERT|REPLACE)\s+(?:LOW_PRIORITY\s+|DELAYED\s+|HIGH_PRIORITY\s+)?(?:IGNORE\s+)?(?:INTO\s+)?'
            . self::NAME . '\s*(?:\(([^)]*)\)\s*)?VALUES?\s*/i';
        if (!preg_match($header, $sql, $m)) {
            return; // SET, DROP, ALTER, LOCK, transaction control, ... are not needed
        }
        $table = $m[1];
        $columns = isset($m[2]) && trim($m[2]) !== '' ? $this->columnList($m[2]) : ($this->dumpColumns[$table] ?? null);

        $local = $this->localColumns($table);
        if (in_array(strtolower($table), self::SKIP_TABLES, true) || $local === false) {
            $skipped = 0;
            foreach ($this->rows($sql, strlen($m[0])) as $row) {
                $skipped++;
            }
            $this->report['skipped_tables'][$table] = ($this->report['skipped_tables'][$table] ?? 0) + $skipped;

            return;
        }
        if (!$columns) {
            throw new RuntimeException("The backup has rows for `{$table}` without column names. Export it with column names (phpMyAdmin: \"complete inserts\").");
        }

        $keep = array();
        foreach ($columns as $i => $column) {
            if (isset($local[$column])) {
                $keep[$i] = $column;
            } else {
                $this->report['skipped_columns'][$table][$column] = true;
            }
        }
        if (!$keep) {
            return;
        }
        $statement = $this->insertStatement($table, array_values($keep));
        $convert = array();
        if ($this->dumpTimeZone !== null && $this->dumpTimeZone->getName() !== $this->appTimeZone->getName()) {
            $convert = array_intersect_key($this->timestampColumns[$table] ?? array(), array_flip($keep));
        }

        $count = 0;
        foreach ($this->rows($sql, strlen($m[0])) as $row) {
            if (count($row) !== count($columns)) {
                throw new RuntimeException("A row for `{$table}` has " . count($row) . ' values but ' . count($columns) . ' columns.');
            }
            $data = array();
            foreach ($keep as $i => $column) {
                $data[$column] = isset($convert[$column]) ? $this->toAppTime($row[$i]) : $row[$i];
            }
            // Protected settings are stored encrypted on a licensed desktop install.
            $data = SettingsVault::importRow($table, $data);
            $statement->execute(array_values($data));
            $count++;
        }
        $this->report['tables'][$table] = ($this->report['tables'][$table] ?? 0) + $count;
        $this->report['rows'] += $count;
    }

    /** A table name, optionally quoted and/or prefixed with a database name. Group 1 = table. */
    const NAME = '(?:`[^`]+`\.|[A-Za-z0-9_$]+\.)?`?([A-Za-z0-9_$]+)`?';

    /** @return array{0: string[], 1: array<string,bool>} column names in order, TIMESTAMP columns */
    private function columnsFromCreate(string $sql): array
    {
        $columns = array();
        $timestamps = array();
        // mysqldump and phpMyAdmin put one column per line; keys/constraints do not start with a backtick.
        foreach (preg_split('/\r?\n/', $sql) as $i => $line) {
            if ($i > 0 && preg_match('/^\s*`([^`]+)`\s+(\w+)/', $line, $m)) {
                $columns[] = $m[1];
                if (strtolower($m[2]) === 'timestamp') {
                    $timestamps[$m[1]] = true;
                }
            }
        }

        return array($columns, $timestamps);
    }

    /** "Y-m-d H:i:s" in the dump's time zone -> the app's time zone (as Laravel writes it). */
    private function toAppTime($value)
    {
        if (!is_string($value) || $value === '' || strpos($value, '0000-00-00') === 0) {
            return $value;
        }
        $date = \DateTime::createFromFormat('Y-m-d H:i:s.u', $value, $this->dumpTimeZone)
            ?: \DateTime::createFromFormat('Y-m-d H:i:s', $value, $this->dumpTimeZone);
        if (!$date) {
            return $value;
        }
        $date->setTimezone($this->appTimeZone);

        return $date->format(strpos($value, '.') !== false ? 'Y-m-d H:i:s.u' : 'Y-m-d H:i:s');
    }

    private function columnList(string $list): array
    {
        $columns = array();
        foreach (explode(',', $list) as $part) {
            $columns[] = trim(trim($part), '`"[] ');
        }

        return $columns;
    }

    /** @return array<string,bool>|false */
    private function localColumns(string $table)
    {
        if (!array_key_exists($table, $this->localColumns)) {
            $columns = array();
            foreach ($this->pdo->query('PRAGMA table_info(' . $this->quote($table) . ')') as $info) {
                $columns[$info['name']] = true;
            }
            $this->localColumns[$table] = $columns ?: false;
        }

        return $this->localColumns[$table];
    }

    private function insertStatement(string $table, array $columns): \PDOStatement
    {
        $key = $table . '|' . implode(',', $columns);
        if (!isset($this->prepared[$key])) {
            $sql = 'INSERT OR REPLACE INTO ' . $this->quote($table)
                . ' (' . implode(', ', array_map(array($this, 'quote'), $columns)) . ')'
                . ' VALUES (' . implode(', ', array_fill(0, count($columns), '?')) . ')';
            $this->prepared[$key] = $this->pdo->prepare($sql);
        }

        return $this->prepared[$key];
    }

    private function quote(string $name): string
    {
        return '"' . str_replace('"', '""', $name) . '"';
    }

    // ---------------------------------------------------------------- values

    /** Yields each "( ... )" tuple after VALUES as a list of PHP values. */
    private function rows(string $sql, int $pos): Generator
    {
        $len = strlen($sql);
        while (true) {
            $pos += strspn($sql, " \t\r\n,", $pos);
            if ($pos >= $len || preg_match('/\GON\s+DUPLICATE\s+KEY/i', $sql, $m, 0, $pos)) {
                return;
            }
            if ($sql[$pos] !== '(') {
                throw new RuntimeException('Unexpected text in the backup near: ' . substr($sql, $pos, 40));
            }
            $pos++;
            $row = array();
            while (true) {
                $pos += strspn($sql, " \t\r\n", $pos);
                list($value, $pos) = $this->value($sql, $pos);
                $row[] = $value;
                $pos += strspn($sql, " \t\r\n", $pos);
                $c = $pos < $len ? $sql[$pos] : '';
                $pos++;
                if ($c === ',') {
                    continue;
                }
                if ($c === ')') {
                    break;
                }
                throw new RuntimeException('Broken row in the backup near: ' . substr($sql, max(0, $pos - 30), 60));
            }
            yield $row;
        }
    }

    private function value(string $sql, int $pos): array
    {
        $c = $sql[$pos] ?? '';
        if ($c === "'" || $c === '"') {
            return $this->string($sql, $pos);
        }
        if (preg_match('/\GNULL\b/i', $sql, $m, 0, $pos)) {
            return array(null, $pos + 4);
        }
        if (preg_match('/\G0x([0-9A-Fa-f]*)/', $sql, $m, 0, $pos)) { // before numbers: "0x41" is not 0
            $hex = strlen($m[1]) % 2 ? '0' . $m[1] : $m[1];

            return array(hex2bin($hex), $pos + strlen($m[0]));
        }
        if (preg_match('/\G[-+]?\d+(?![\d.eE])/', $sql, $m, 0, $pos)) {
            $n = $m[0];
            $int = filter_var($n, FILTER_VALIDATE_INT);

            return array($int !== false ? $int : $n, $pos + strlen($n));
        }
        if (preg_match('/\G[-+]?(?:\d+\.?\d*|\.\d+)(?:[eE][-+]?\d+)?/', $sql, $m, 0, $pos)) {
            return array($m[0], $pos + strlen($m[0]));
        }
        if (preg_match('/\G_[A-Za-z0-9]+\s*(?=[\'"])/', $sql, $m, 0, $pos)) { // _binary '...', _utf8mb4'...'
            return $this->string($sql, $pos + strlen($m[0]));
        }
        if (preg_match('/\G[xX]\'([0-9A-Fa-f]*)\'/', $sql, $m, 0, $pos)) {
            $hex = strlen($m[1]) % 2 ? '0' . $m[1] : $m[1];

            return array(hex2bin($hex), $pos + strlen($m[0]));
        }
        if (preg_match('/\G[bB]\'([01]*)\'/', $sql, $m, 0, $pos)) {
            return array($m[1] === '' ? 0 : bindec($m[1]), $pos + strlen($m[0]));
        }
        if (preg_match('/\G(TRUE|FALSE)\b/i', $sql, $m, 0, $pos)) {
            return array(strtoupper($m[1]) === 'TRUE' ? 1 : 0, $pos + strlen($m[0]));
        }
        if (preg_match('/\G(?:CURRENT_TIMESTAMP|NOW)(?:\s*\(\s*\))?/i', $sql, $m, 0, $pos)) {
            return array(date('Y-m-d H:i:s'), $pos + strlen($m[0]));
        }

        throw new RuntimeException('Unknown value in the backup near: ' . substr($sql, $pos, 40));
    }

    /** MySQL string literal: backslash escapes and doubled quotes. */
    private function string(string $sql, int $pos): array
    {
        static $escapes = array(
            '0' => "\0", "'" => "'", '"' => '"', 'b' => "\x08", 'n' => "\n", 'r' => "\r",
            't' => "\t", 'Z' => "\x1A", '\\' => '\\', '%' => '\\%', '_' => '\\_',
        );
        $len = strlen($sql);
        $quote = $sql[$pos];
        $pos++;
        $out = '';
        while (true) {
            $n = strcspn($sql, $quote . '\\', $pos);
            $out .= substr($sql, $pos, $n);
            $pos += $n;
            if ($pos >= $len) {
                throw new RuntimeException('A text value in the backup is not closed (file cut off?).');
            }
            if ($sql[$pos] === '\\') {
                $next = $sql[$pos + 1] ?? '';
                $out .= $escapes[$next] ?? $next;
                $pos += 2;
                continue;
            }
            if (($sql[$pos + 1] ?? '') === $quote) { // '' inside '...'
                $out .= $quote;
                $pos += 2;
                continue;
            }

            return array($out, $pos + 1);
        }
    }

    // ---------------------------------------------------------------- reader

    /**
     * Splits the file into statements on ";" outside quotes and comments,
     * reading it in 1 MB chunks. Comments (including MySQL /*! ... *\/
     * version comments) are dropped.
     */
    private function statements($handle): Generator
    {
        $stmt = '';
        $quote = null;   // ', " or ` while inside a quoted part
        $comment = null; // '/*' or 'line'
        $versioned = false; // inside "/*!40103 ... */": MySQL runs that text, so it is kept
        $carry = '';

        while (true) {
            $chunk = $carry . (string) fread($handle, 1048576);
            $carry = '';
            $eof = feof($handle);
            $len = strlen($chunk);
            if ($len === 0 && $eof) {
                break;
            }
            $i = 0;
            while ($i < $len) {
                if ($comment === '/*') {
                    $end = strpos($chunk, '*/', $i);
                    if ($end === false) {
                        $carry = $eof ? '' : substr($chunk, -1); // "*" of a "*/" split across chunks
                        $i = $len;
                        break;
                    }
                    $i = $end + 2;
                    $comment = null;
                    $stmt .= ' ';
                    continue;
                }
                if ($comment === 'line') {
                    $end = strpos($chunk, "\n", $i);
                    if ($end === false) {
                        $i = $len;
                        break;
                    }
                    $i = $end + 1;
                    $comment = null;
                    $stmt .= "\n";
                    continue;
                }
                if ($quote !== null) {
                    $n = strcspn($chunk, $quote . '\\', $i);
                    $stmt .= substr($chunk, $i, $n);
                    $i += $n;
                    if ($i >= $len) {
                        break;
                    }
                    if ($chunk[$i] === '\\') {
                        if ($i + 1 >= $len && !$eof) {
                            $carry = '\\';
                            $i = $len;
                            break;
                        }
                        $stmt .= substr($chunk, $i, 2);
                        $i += 2;
                        continue;
                    }
                    $stmt .= $quote; // a doubled quote closes and reopens: same text
                    $quote = null;
                    $i++;
                    continue;
                }

                $n = strcspn($chunk, "'\"`;-#/*", $i);
                $stmt .= substr($chunk, $i, $n);
                $i += $n;
                if ($i >= $len) {
                    break;
                }
                $c = $chunk[$i];
                if ($c === "'" || $c === '"' || $c === '`') {
                    $quote = $c;
                    $stmt .= $c;
                    $i++;
                    continue;
                }
                if ($c === ';') {
                    $done = trim($stmt);
                    $stmt = '';
                    $i++;
                    if ($done !== '') {
                        yield $done;
                    }
                    continue;
                }
                if ($c === '#') {
                    $comment = 'line';
                    $i++;
                    continue;
                }
                // "-- ", "/*", "/*!" and "*/" need the next characters, which may be in the next chunk.
                if ($i + 10 >= $len && !$eof) { // 10: room for "/*!" + version digits
                    $carry = substr($chunk, $i);
                    $i = $len;
                    break;
                }
                $next = $chunk[$i + 1] ?? '';
                if ($c === '-' && $next === '-' && ($i + 2 >= $len || ctype_space($chunk[$i + 2]))) {
                    $comment = 'line';
                    $i += 2;
                    continue;
                }
                if ($c === '/' && $next === '*' && ($chunk[$i + 2] ?? '') === '!') {
                    $versioned = true;
                    $i += 3;
                    $i += strspn($chunk, '0123456789', $i); // version number, e.g. 40103
                    continue;
                }
                if ($c === '/' && $next === '*') {
                    $comment = '/*';
                    $i += 2;
                    continue;
                }
                if ($c === '*' && $next === '/' && $versioned) {
                    $versioned = false;
                    $i += 2;
                    continue;
                }
                $stmt .= $c;
                $i++;
            }
            if ($eof && $carry === '') {
                break;
            }
        }

        $done = trim($stmt);
        if ($done !== '') {
            yield $done;
        }
    }
}

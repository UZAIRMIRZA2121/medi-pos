<?php

namespace Tests\Feature;

use App\Models\User;
use App\Services\Backup\MysqlDumpImporter;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

/**
 * MySQL .sql backups (XAMPP mysqldump / phpMyAdmin) restored into the SQLite
 * database of a desktop install.
 */
class SqlBackupImportTest extends TestCase
{
    use RefreshDatabase;

    private function dump(string $sql): string
    {
        $path = tempnam(sys_get_temp_dir(), 'dump') . '.sql';
        file_put_contents($path, $sql);

        return $path;
    }

    /** mysqldump style: no column names in INSERT, column order from CREATE TABLE, UTC timestamps. */
    private function mysqldump(): string
    {
        return <<<'SQL'
-- MariaDB dump 10.19  Distrib 10.4.32-MariaDB, for Win64 (AMD64)
/*!40101 SET NAMES utf8mb4 */;
/*!40103 SET @OLD_TIME_ZONE=@@TIME_ZONE */;
/*!40103 SET TIME_ZONE='+00:00' */;

DROP TABLE IF EXISTS `categories`;
CREATE TABLE `categories` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `name` varchar(255) NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `old_column` varchar(10) DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  `user_id` bigint(20) unsigned DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `categories_user_id_index` (`user_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

LOCK TABLES `categories` WRITE;
/*!40000 ALTER TABLE `categories` DISABLE KEYS */;
INSERT INTO `categories` VALUES (1,'Tablets; \"500mg\" -- /* x */','2026-01-01 19:00:00','old',NULL,7),(2,'O\'Neil\'s \\ path\nline','2026-06-30 20:30:00',NULL,'2026-06-30 20:30:00',NULL),(3,'دوائی',NULL,NULL,NULL,7);
/*!40000 ALTER TABLE `categories` ENABLE KEYS */;
UNLOCK TABLES;

CREATE TABLE `migrations` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `migration` varchar(255) NOT NULL,
  `batch` int(11) NOT NULL,
  PRIMARY KEY (`id`)
);
INSERT INTO `migrations` VALUES (1,'0001_01_01_000000_create_users_table',1);
/*!40103 SET TIME_ZONE=@OLD_TIME_ZONE */;
SQL;
    }

    public function test_mysqldump_rows_are_imported_into_sqlite(): void
    {
        $migrations = DB::table('migrations')->count();

        $report = (new MysqlDumpImporter())->import($this->dump($this->mysqldump()));

        $this->assertSame(3, $report['rows']);
        $this->assertSame(['categories' => 3], $report['tables']);
        $this->assertSame(['migrations' => 1], $report['skipped_tables']);
        $this->assertSame(['old_column'], array_keys($report['skipped_columns']['categories']));
        $this->assertSame($migrations, DB::table('migrations')->count(), 'this install keeps its own migrations table');

        $one = DB::table('categories')->find(1);
        $this->assertSame('Tablets; "500mg" -- /* x */', $one->name);
        $this->assertSame(7, (int) $one->user_id);
        // TIMESTAMP values are dumped in UTC; the app stores Asia/Karachi (+05:00).
        $this->assertSame('2026-01-02 00:00:00', $one->created_at);
        $this->assertNull($one->updated_at);

        $this->assertSame("O'Neil's \\ path\nline", DB::table('categories')->find(2)->name);
        $this->assertSame('2026-07-01 01:30:00', DB::table('categories')->find(2)->updated_at);
        $this->assertSame('دوائی', DB::table('categories')->find(3)->name);
    }

    public function test_phpmyadmin_export_with_column_names(): void
    {
        $sql = <<<'SQL'
-- phpMyAdmin SQL Dump
SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";

CREATE TABLE `categories` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `user_id` bigint(20) UNSIGNED DEFAULT NULL,
  `name` varchar(255) NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

INSERT INTO `categories` (`id`, `user_id`, `name`, `created_at`, `updated_at`) VALUES
(10, 1, 'Syrup', '2026-03-01 10:00:00', NULL),
(11, NULL, 'It''s ok', NULL, NULL);

ALTER TABLE `categories`
  ADD PRIMARY KEY (`id`);
COMMIT;
SQL;

        $report = (new MysqlDumpImporter())->import($this->dump($sql));

        $this->assertSame(2, $report['rows']);
        $this->assertSame("It's ok", DB::table('categories')->find(11)->name);
        $this->assertSame('2026-03-01 15:00:00', DB::table('categories')->find(10)->created_at);
    }

    public function test_existing_records_stay_and_same_ids_are_replaced(): void
    {
        DB::table('categories')->insert([
            ['id' => 1, 'name' => 'Local old name', 'user_id' => 7],
            ['id' => 50, 'name' => 'Only on this PC', 'user_id' => 7],
        ]);

        (new MysqlDumpImporter())->import($this->dump($this->mysqldump()));

        $this->assertSame('Tablets; "500mg" -- /* x */', DB::table('categories')->find(1)->name);
        $this->assertSame('Only on this PC', DB::table('categories')->find(50)->name);
        $this->assertSame(4, DB::table('categories')->count());
    }

    public function test_a_broken_file_changes_nothing(): void
    {
        DB::table('categories')->insert(['id' => 1, 'name' => 'Keep me', 'user_id' => 7]);
        $cut = substr($this->mysqldump(), 0, strpos($this->mysqldump(), 'دوائی'));

        try {
            (new MysqlDumpImporter())->import($this->dump($cut));
            $this->fail('A cut-off file must not import.');
        } catch (\RuntimeException $e) {
            $this->assertStringContainsString('not closed', $e->getMessage());
        }

        $this->assertSame('Keep me', DB::table('categories')->find(1)->name);
        $this->assertSame(1, DB::table('categories')->count());
    }

    public function test_login_page_restore_works_only_while_there_are_no_users(): void
    {
        $sql = <<<'SQL'
SET time_zone = "+00:00";
CREATE TABLE `users` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `name` varchar(255) NOT NULL,
  `email` varchar(255) NOT NULL,
  `password` varchar(255) NOT NULL,
  `type` varchar(255) NOT NULL
);
INSERT INTO `users` (`id`, `name`, `email`, `password`, `type`) VALUES
(5, 'Old Store', 'store@example.com', '$2y$12$abcdefghijklmnopqrstuuJ6Vb5U6rB2v0o5G3bTn1oVhXyXyXyXy', 'store');
SQL;
        $upload = fn () => UploadedFile::fake()->createWithContent('backup.sql', $sql);

        $this->get('/login')->assertSee('Move your data to this PC');

        $this->post(route('backup.restore-offline'), ['backup_file' => $upload()])
            ->assertRedirect('/login')
            ->assertSessionHas('status');
        $this->assertSame('store@example.com', User::find(5)->email);

        // Now that an account exists, nobody may restore from the login page.
        $this->get('/login')->assertDontSee('Move your data to this PC');
        $this->post(route('backup.restore-offline'), ['backup_file' => $upload()])->assertForbidden();
    }

    public function test_login_page_restore_is_never_offered_on_mysql(): void
    {
        $default = config('database.default');
        config(['database.default' => 'mysql']);
        try {
            $this->assertFalse(\App\Http\Controllers\BackupController::offlineRestoreAllowed());
        } finally {
            config(['database.default' => $default]); // the test database is rolled back on this connection
        }
    }
}

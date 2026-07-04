<?php

$dbName = 'medi_pos';
$dbUser = 'root';
$dbPass = '';

$dumpPath = 'c:\xampp\mysql\bin\mysqldump.exe';
$passArg = $dbPass ? '--password="' . $dbPass . '"' : '';

$backupFile = 'C:\xampp\htdocs\medi-pos\storage\app\test_backup_2.sql';

$command = sprintf(
    '"%s" --user="%s" %s --host="127.0.0.1" "%s" > "%s"',
    $dumpPath,
    $dbUser,
    $passArg,
    $dbName,
    $backupFile
);
exec($command . ' 2>&1', $out, $ret);
echo "Dump Return: $ret\n";
print_r($out);

// Now try restoring
$mysqlPath = 'c:\xampp\mysql\bin\mysql.exe';
$command2 = sprintf(
    '"%s" --user="%s" %s --host="127.0.0.1" "%s" < "%s"',
    $mysqlPath,
    $dbUser,
    $passArg,
    $dbName,
    $backupFile
);
exec($command2 . ' 2>&1', $out2, $ret2);
echo "Restore Return: $ret2\n";
print_r($out2);


<?php
$out = [];
$ret = 0;
// Test empty password and with password
$command = 'c:\xampp\mysql\bin\mysql.exe --user=root --password="" --host=127.0.0.1 medipos < test_restore.sql 2>&1';
exec($command, $out, $ret);
echo "Command: $command\n";
print_r($out);
echo "Return: $ret\n";

$command2 = 'c:\xampp\mysql\bin\mysql.exe --user=root --host=127.0.0.1 medipos < test_restore.sql 2>&1';
$out2 = [];
$ret2 = 0;
exec($command2, $out2, $ret2);
echo "Command 2: $command2\n";
print_r($out2);
echo "Return 2: $ret2\n";

<?php
if(PHP_SAPI!='cli') exit;
require __DIR__.'/config.php';
$db->exec(file_get_contents(__DIR__.'/schema.sql'));
if(!query("SHOW COLUMNS FROM customers LIKE 'owner'")->fetch()) $db->exec('ALTER TABLE customers ADD owner INT NULL');
if(query('SELECT count(*) FROM staff')->fetchColumn()) exit("Already installed.\n");
$password=bin2hex(random_bytes(10));
query("INSERT INTO staff(name,email,hash,role,status) VALUES('Administrator','admin@finora.local',?,'Admin','Active')",password_hash($password,PASSWORD_DEFAULT));
echo "Login admin@finora.local   Password $password\n";

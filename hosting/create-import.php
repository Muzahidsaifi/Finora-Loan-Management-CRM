<?php
if(PHP_SAPI!=='cli')exit;
$password=bin2hex(random_bytes(14));
$hash=password_hash($password,PASSWORD_DEFAULT);
$schema=file_get_contents(__DIR__.'/finora-private/schema.sql');
if(!$schema)exit("Missing schema.\n");
$file=__DIR__.'/first-install-'.bin2hex(random_bytes(4)).'.sql';
$sql=$schema."\nINSERT INTO staff(name,email,hash,role,status) SELECT 'Administrator','admin@finora.local','$hash','Admin','Active' WHERE NOT EXISTS (SELECT 1 FROM staff);\n";
if(file_put_contents($file,$sql)!==strlen($sql))exit("Cannot write SQL.\n");
echo "Import only on a new EMPTY database: $file\nLogin admin@finora.local   Password $password\nStore the password privately and change after login.\n";

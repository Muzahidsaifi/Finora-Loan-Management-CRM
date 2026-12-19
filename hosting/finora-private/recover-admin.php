<?php
if(PHP_SAPI!=='cli')exit;
require __DIR__.'/config.php';
$email=$argv[1]??'admin@finora.local';
$admin=query("SELECT id FROM staff WHERE email=? AND role='Admin' AND status='Active'",$email)->fetchColumn();
if(!$admin)exit("No matching active admin.\n");
echo "Reset password and revoke current sessions for $email? Type RESET to continue: ";
if(trim(fgets(STDIN))!=='RESET')exit("Cancelled.\n");
$password=bin2hex(random_bytes(12));
$db->beginTransaction();
query("UPDATE staff SET hash=?,version=version+1 WHERE id=?",password_hash($password,PASSWORD_DEFAULT),$admin);
query("INSERT INTO history(actor,entity,record_id,action,stamp) VALUES(?,'staff',?,'Local administrator recovery',?)",$admin,$admin,date('Y-m-d H:i:s'));
$db->commit();
echo "Temporary password: $password\nChange it in My account after login.\n";

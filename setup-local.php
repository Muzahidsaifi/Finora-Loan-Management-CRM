<?php
if(PHP_SAPI!='cli')exit;
if(!getenv('CRM_DSN')){
 $port=require __DIR__.'/xampp-port.php';
 $port=filter_var($port,FILTER_VALIDATE_INT,['options'=>['min_range'=>1,'max_range'=>65535]])?:3306;
 $server=new PDO("mysql:host=127.0.0.1;port=$port;charset=utf8mb4",getenv('CRM_USER') ?: 'root',getenv('CRM_PASS') ?: '');
 $server->exec('CREATE DATABASE IF NOT EXISTS finora CHARACTER SET utf8mb4');
}
require __DIR__.'/install.php';

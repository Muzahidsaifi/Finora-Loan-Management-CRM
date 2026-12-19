<?php
$ini=getenv('FINORA_INI')?:'C:/xampp/mysql/bin/my.ini';
$port=getenv('FINORA_PORT');
if(!$port){
 if(!is_readable($ini))stopNow("Cannot read $ini. Set FINORA_PORT to the MySQL port from XAMPP.");
 $section='';
 foreach(file($ini) as $line){
  if(preg_match('/^\s*\[([^\]]+)\]/',$line,$m))$section=strtolower(trim($m[1]));
  if($section==='mysqld' && preg_match('/^\s*port\s*=\s*["\x27]?(\d+)/i',$line,$m))$port=$m[1];
 }
}
return $port;

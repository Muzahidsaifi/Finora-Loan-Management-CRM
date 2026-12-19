<?php
date_default_timezone_set('Asia/Kolkata');
$dsn=getenv('CRM_DSN');
if(!$dsn){
 $dbPort=require __DIR__.'/xampp-port.php';
 $dbPort=filter_var($dbPort,FILTER_VALIDATE_INT,['options'=>['min_range'=>1,'max_range'=>65535]])?:3306;
 $dsn="mysql:host=127.0.0.1;port=$dbPort;dbname=finora;charset=utf8mb4";
}
$db=new PDO($dsn,getenv('CRM_USER') ?: 'root',getenv('CRM_PASS') ?: '',[
 PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION,PDO::ATTR_DEFAULT_FETCH_MODE=>PDO::FETCH_ASSOC,PDO::ATTR_EMULATE_PREPARES=>false
]);
function query($sql,...$values){
 global $db;
 $s=$db->prepare($sql);
 $s->execute($values);
 return $s;
}
function schedule($amount,$rate,$months,$date){
 $r=$rate/1200;
 $fixed=round($r ? $amount*$r/(1-(1+$r)**(-$months)) : $amount/$months);
 $start=new DateTimeImmutable($date);
 for($i=0;$i<$months;$i++){
  $base=$start->modify('first day of this month')->modify("+$i months");
  $due=$base->format('Y-m-').sprintf('%02d',min($start->format('d'),$base->format('t')));
  $interest=round($amount*$r);
  $principal=$i==$months-1?$amount:min($amount,$fixed-$interest);
  if($principal<=0) throw new DomainException('Choose a shorter tenure or lower rate for paise precision.');
  yield [$due,$principal,$interest];
  $amount-=$principal;
 }
}

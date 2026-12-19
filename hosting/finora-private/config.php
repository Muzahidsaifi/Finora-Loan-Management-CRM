<?php
date_default_timezone_set('Asia/Kolkata');
$creds=require __DIR__.'/database.php';
if(empty($creds['password']) || empty($creds['user']) || strtolower($creds['user'])==='root' || str_contains($creds['dsn'],'CHANGE_DATABASE')){
 throw new RuntimeException('Check your private database settings');
}
$dsn=$creds['dsn'];
if(PHP_SAPI==='cli' && ($argv[1]??'')==='restore'){
 if(!getenv('CRM_DSN') || getenv('CRM_DSN')===$dsn)throw new RuntimeException('Set CRM_DSN to an empty recovery database');
 $dsn=getenv('CRM_DSN');
}
$db=new PDO($dsn,$creds['user'],$creds['password'],[
 PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION,PDO::ATTR_DEFAULT_FETCH_MODE=>PDO::FETCH_ASSOC,PDO::ATTR_EMULATE_PREPARES=>false
]);
unset($creds);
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

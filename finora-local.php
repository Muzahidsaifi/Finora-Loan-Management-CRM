<?php
if(PHP_SAPI!=='cli')exit;
function stopNow($reason){fwrite(STDERR,"\nSTOP: $reason\n");exit(1);}
if(PHP_VERSION_ID<80100)stopNow('PHP 8.1 or newer required.');
foreach(['pdo_mysql','fileinfo'] as $ext)if(!extension_loaded($ext))stopNow("Enable $ext in php.ini and retry.");
$project=getenv('FINORA_DIR')?:__DIR__;
if(!is_file($project.'/install.php'))$project='C:/xampp/htdocs/projects/Finora';
if(!is_dir($project)||!chdir($project))stopNow("Cannot locate Finora. Put both launcher files beside install.php.");
foreach(['public/api.php','public/index.html','install.php','config.php','schema.sql','settings.php'] as $f)if(!is_file($f))stopNow("Missing $f in ".getcwd());
$practice=($argv[1]??'')==='practice';
$dbName=$practice?'finora_practice':'finora';
putenv('FINORA_PRACTICE='.($practice?'1':'0'));
$port=require __DIR__.'/xampp-port.php';
if(!filter_var($port,FILTER_VALIDATE_INT,['options'=>['min_range'=>1,'max_range'=>65535]]))stopNow('No MySQL server port found. Set FINORA_PORT manually.');
echo "Project: ".getcwd()."\nMySQL: 127.0.0.1:$port / $dbName\n";
$base="mysql:host=127.0.0.1;port=$port;charset=utf8mb4";
putenv("CRM_DSN=$base;dbname=$dbName");
try{
 $server=new PDO($base,getenv('CRM_USER')?:'root',getenv('CRM_PASS')?:'',[PDO::ATTR_TIMEOUT=>4,PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION]);
 $server->exec("CREATE DATABASE IF NOT EXISTS $dbName CHARACTER SET utf8mb4");
 $server->exec("USE $dbName");
 echo "Connected to ".$server->query('SELECT VERSION()')->fetchColumn()."\n";
}catch(PDOException $e){
 $code=$e->errorInfo[1]??$e->getCode();
 stopNow("MySQL $code - ".match((int)$code){
  2002,2003=>"Start MySQL in XAMPP. Verify the running port is $port.",
  1045,1698=>'Login rejected. Check CRM_USER and CRM_PASS in this terminal.',
  1044,1142=>'Database permission denied. Check access to finora.',
  default=>'Check database service and user permissions.'
 });
}
$php=escapeshellarg(PHP_BINARY);
passthru($php.' -d display_errors=1 install.php',$rc);
if($rc)stopNow("Database installation failed. See output above.");
try{
 foreach(['staff','customers','loans','docs','leads','payments','emis','tasks','history','attempts','reversals'] as $t)$server->query("SELECT 1 FROM $t LIMIT 1");
}catch(PDOException $e){stopNow("Missing or inaccessible table: $t");}
$server=null;
$web=$practice?8095:8080;
$last=$web+9;
for(;$web<=$last;$web++){
 $sock=@stream_socket_server("tcp://127.0.0.1:$web");
 if($sock){fclose($sock);break;}
}
if($web>$last)stopNow('No available web port.');
echo "Database ready. Open http://127.0.0.1:$web/ in your browser. Keep this terminal open.\n";
passthru($php." -d upload_max_filesize=2M -d post_max_size=4M -d display_errors=0 -d log_errors=1 -S 127.0.0.1:$web -t public",$rc);
exit($rc);

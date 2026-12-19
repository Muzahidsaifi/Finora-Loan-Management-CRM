<?php
// CLI only. Import is restricted to an empty, separately configured database.
if(PHP_SAPI!=='cli') exit;
function ensure($condition,$message){
 if(!$condition)throw new RuntimeException($message);
}
function writeLine($file,$value){
 $line=base64_encode($value)."\n";
 ensure(fwrite($file,$line)===strlen($line),'Disk write failed');
}
function readLine($file){
 $line=fgets($file,5000000);
 ensure($line!==false,'Incomplete archive');
 $bytes=base64_decode(trim($line),true);
 ensure($bytes!==false,'Invalid archive');
 return $bytes;
}
try{
 require __DIR__.'/config.php';
 ensure(extension_loaded('sodium'),'Enable extension=sodium in php.ini');
 $mode=$argv[1]??'';
 $path=$argv[2]??'';
 ensure($path && in_array($mode,['backup','restore'],true),'Usage: php archive.php backup|restore file.finora');
 $secret=getenv('FINORA_ARCHIVE_KEY')?:'';
 ensure(strlen($secret)>=16,'Set FINORA_ARCHIVE_KEY to a unique passphrase of at least 16 characters');
 $tables=['staff','customers','leads','loans','docs','tasks','emis','payments','history','reversals'];
 $out=$mode==='backup';
 if(!$out){
  ensure(getenv('CRM_DSN') && !query('SHOW TABLES')->fetchColumn(),'Restore requires CRM_DSN pointing to a new empty database');
 }
 $file=fopen($path,$out?'xb':'rb');
 ensure($file,'Cannot open file. Existing archives cannot be overwritten.');
 $salt=$out?random_bytes(SODIUM_CRYPTO_PWHASH_SALTBYTES):readLine($file);
 $key=sodium_crypto_pwhash(SODIUM_CRYPTO_SECRETSTREAM_XCHACHA20POLY1305_KEYBYTES,$secret,$salt,SODIUM_CRYPTO_PWHASH_OPSLIMIT_INTERACTIVE,SODIUM_CRYPTO_PWHASH_MEMLIMIT_INTERACTIVE);
 $final=SODIUM_CRYPTO_SECRETSTREAM_XCHACHA20POLY1305_TAG_FINAL;
 $count=0;
 if($out){
  [$state,$header]=sodium_crypto_secretstream_xchacha20poly1305_init_push($key);
  writeLine($file,$salt);
  writeLine($file,$header);
  $db->setAttribute(PDO::MYSQL_ATTR_USE_BUFFERED_QUERY,false);
  $db->exec('SET TRANSACTION ISOLATION LEVEL REPEATABLE READ');
  $db->beginTransaction();
  foreach($tables as $table){
   foreach(query("SELECT * FROM $table ORDER BY 1") as $row){
    if($table==='docs')$row['content']=base64_encode($row['content']);
    $json=json_encode([$table,$row],JSON_THROW_ON_ERROR|JSON_UNESCAPED_SLASHES);
    writeLine($file,sodium_crypto_secretstream_xchacha20poly1305_push($state,$json));
    $count++;
   }
  }
  writeLine($file,sodium_crypto_secretstream_xchacha20poly1305_push($state,(string)$count,'',$final));
 }else{
  $state=sodium_crypto_secretstream_xchacha20poly1305_init_pull(readLine($file),$key);
  while(true){
   $entry=sodium_crypto_secretstream_xchacha20poly1305_pull($state,readLine($file));
   ensure($entry!==false,'Wrong passphrase or damaged archive');
   [$json,$tag]=$entry;
   if($tag===$final){
    ensure($count>0 && $json===(string)$count && fgetc($file)===false,'Unexpected archive length');
    break;
   }
   if(!$count){
    $db->exec(file_get_contents(__DIR__.'/schema.sql'));
    $db->beginTransaction();
   }
   [$table,$row]=json_decode($json,true,512,JSON_THROW_ON_ERROR);
   ensure(in_array($table,$tables,true),'Invalid table');
   if($table==='docs')$row['content']=base64_decode($row['content'],true);
   foreach(array_keys($row) as $col)ensure(preg_match('/^[a-z_]+$/D',$col),'Invalid column');
   query("INSERT INTO $table SET ".implode('=?,',array_keys($row)).'=?',...array_values($row));
   $count++;
  }
 }
 $db->commit();
 fclose($file);
 echo "$mode complete. $count records.\n";
}catch(Throwable $e){
 if(isset($db)&&$db->inTransaction())$db->rollBack();
 fwrite(STDERR,$e->getMessage()."\n");
 exit(1);
}

<?php
ini_set('display_errors','0');
ini_set('session.use_strict_mode','1');
$practice=PHP_SAPI==='cli-server' && getenv('FINORA_PRACTICE')==='1';
session_name($practice?'FinoraPractice':'FinoraCRM');
header('X-Frame-Options: DENY');
header('Referrer-Policy: no-referrer');
if(PHP_SAPI!=='cli-server' && (empty($_SERVER['HTTPS']) || $_SERVER['HTTPS']==='off')){
 http_response_code(403);exit('{"error":"HTTPS required. Verify the domain SSL configuration."}');
}
if($_SERVER['REQUEST_METHOD']==='POST' && empty($_POST)){
 header('Content-Type: application/json');exit('{"error":"Request too large or empty. Upload a file under 2 MB."}');
}
session_start(['cookie_httponly'=>true,'cookie_samesite'=>'Strict','cookie_secure'=>!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS']!='off']);
header('Cache-Control: no-store');
header('X-Content-Type-Options: nosniff');
header('Content-Type: application/json');
function send($data){echo json_encode($data,JSON_INVALID_UTF8_SUBSTITUTE);exit;}
function check($ok,$message='Invalid request'){
 if(!$ok) throw new DomainException($message);
}
function field($key,$optional=false,$limit=100){
 $v=trim($_POST[$key]??'');
 check(($optional || $v!=='') && strlen($v)<=$limit,"Check $key");
 return $v;
}
function choice($key,$list){
 $v=field($key);
 check(in_array($v,$list,true),"Invalid $key");
 return $v;
}
function day($key){
 $v=field($key);
 check(preg_match('/^[0-9]{4}-[0-9]{2}-[0-9]{2}$/D',$v) && date('Y-m-d',strtotime($v))===$v,"Check $key");
 return $v;
}
function money(){
 $v=field('amount');
 check(preg_match('/^[0-9]{1,10}(\.[0-9]{1,2})?$/D',$v) && $v>0,'Enter a positive rupee amount with up to two decimals');
 return (int)round($v*100);
}
function locked($table,$id){
 $r=query("SELECT * FROM $table WHERE id=? FOR UPDATE",$id)->fetch();
 check($r,'Record missing');
 return $r;
}
function accessTo($table,$id){
 global $manager,$uid;
 if($manager)return;
 $sql=match($table){
  'customers','leads'=>"SELECT owner FROM $table WHERE id=?",
  'loans'=>'SELECT c.owner FROM loans l JOIN customers c ON c.id=l.customer WHERE l.id=?',
  'docs'=>'SELECT c.owner FROM docs d JOIN loans l ON d.loan=l.id JOIN customers c ON c.id=l.customer WHERE d.id=?'
 };
 check(query($sql.' FOR UPDATE',$id)->fetchColumn()==$uid,'This record is assigned to another employee');
}
function save($table,$id,$fields){
 global $db;
 $set=implode('=?,',array_keys($fields)).'=?';
 if($id){
  locked($table,$id);
  query("UPDATE $table SET $set WHERE id=?",...array_values([...$fields,'id'=>$id]));
  return $id;
 }
 query("INSERT INTO $table SET $set",...array_values($fields));
 return (int)$db->lastInsertId();
}
try{
 require dirname(__DIR__).'/finora-private/config.php';
 $settings=require dirname(__DIR__).'/finora-private/settings.php';
 if($practice)$settings['brand']='Practice';
 $settings['practice']=$practice;
 $today=date('Y-m-d');
 if(time()-($_SESSION['last']??time())>1800) $_SESSION=[];
 $_SESSION['last']=time();
 $token=$_SESSION['token']??=bin2hex(random_bytes(24));
 $op=$_POST['op']??'read';
 if($op!='read' && !isset($_SESSION['id']) && $op!='login')send(['me'=>null,'token'=>$token]);
 if($op!='read') check(hash_equals($token,$_POST['token']??''),'Refresh this page and try again');
 if($op=='logout'){$_SESSION=[];session_destroy();send(['ok'=>true]);}
 if($op=='login'){
  $fp=hash('sha256',$_SERVER['REMOTE_ADDR'].'|'.strtolower(field('email')));
  query('DELETE FROM attempts WHERE started<?',time()-900);
  query('INSERT INTO attempts VALUES(?,1,?) ON DUPLICATE KEY UPDATE hits=hits+1',$fp,time());
  check(query('SELECT hits FROM attempts WHERE fingerprint=?',$fp)->fetchColumn()<=10,'Too many attempts. Try again in 15 minutes.');
  $u=query("SELECT * FROM staff WHERE email=? AND status='Active'",field('email'))->fetch();
  if(!$u || !password_verify($_POST['password']??'',$u['hash'])){
   usleep(600000);throw new DomainException('Invalid login');
  }
  query('DELETE FROM attempts WHERE fingerprint=?',$fp);
  session_regenerate_id(true);
  $_SESSION=['id'=>$u['id'],'version'=>$u['version'],'last'=>time()];
  send(['ok'=>true]);
 }
 $uid=$_SESSION['id']??0;
 $me=query("SELECT id,name,email,role FROM staff WHERE id=? AND version=? AND status='Active'",$uid,$_SESSION['version']??0)->fetch();
 if(!$me) send(['token'=>$token,'me'=>null,'settings'=>['brand'=>$settings['brand'],'practice'=>$practice]]);
 $admin=$me['role']=='Admin';
 $manager=$admin || $me['role']=='Manager';
 if(isset($_GET['file'])){
  accessTo('docs',(int)$_GET['file']);
  $file=query('SELECT mime,content FROM docs WHERE id=?',(int)$_GET['file'])->fetch();
  check($file);
  header('Content-Type: application/octet-stream');
  header('Content-Disposition: attachment; filename=document-'.(int)$_GET['file'].'.'.explode('/',$file['mime'])[1]);
  echo $file['content'];exit;
 }
 if($op=='read'){
  $db->beginTransaction();
  $data=compact('me','token','today','settings');
  foreach(['customers','leads','loans','tasks','emis','payments','docs','staff','history'] as $t){
   if($t=='history'&&!$manager)continue;
   $cols=match($t){
    'docs'=>'id,loan,name,status,notes',
    'staff'=>$admin?'id,name,email,role,status':'id,name,status',
    default=>'*'
   };
   $own="SELECT id FROM customers WHERE owner=$uid";
   $loans="SELECT id FROM loans WHERE customer IN ($own)";
   $scope=$manager?'':match($t){
    'customers','leads'=>" WHERE owner=$uid",
    'loans'=>" WHERE customer IN ($own)",
    'docs','emis'=>" WHERE loan IN ($loans)",
    'payments'=>" WHERE emi IN (SELECT id FROM emis WHERE loan IN ($loans))",
    'tasks'=>" WHERE (customer IN ($own) OR lead_id IN (SELECT id FROM leads WHERE owner=$uid)) AND owner=$uid",
    default=>''
   };
   $from=$t=='payments'?'payments LEFT JOIN reversals ON payment=payments.id':$t;
   $data[$t]=query("SELECT $cols FROM $from$scope ORDER BY id DESC")->fetchAll();
  }
  $db->commit();
  send($data);
 }
 $db->beginTransaction();
 $id=(int)($_POST['id']??0);
 $action=$id?'Updated':'Created';
 $entity=$op;
 $notes=field('notes',true,2000);
 if(in_array($op,['customers','leads','tasks'])){
  $owner=(int)($_POST['owner']??$uid);
  check($manager || $owner==$uid,'Only managers can assign work');
  check(query("SELECT id FROM staff WHERE id=? AND status='Active'",$owner)->fetchColumn(),'Select an active employee');
 }
 switch($op){
 case 'password':
  $u=locked('staff',$uid);
  check(password_verify($_POST['current']??'',$u['hash']),'Current password is incorrect');
  $pw=$_POST['password']??'';
  check(strlen($pw)>=12 && strlen($pw)<=72 && $pw!==$_POST['current'],'Use a different password of 12–72 bytes');
  $id=$uid;$entity='staff';$action='Changed password';
  query('UPDATE staff SET hash=?,version=version+1 WHERE id=?',password_hash($pw,PASSWORD_DEFAULT),$uid);
  break;
 case 'reverse':
  check($admin,'Admin only');
  check(strlen($notes)>=5,'Enter a reason for this correction');
  $loan=query('SELECT e.loan FROM payments p JOIN emis e ON e.id=p.emi WHERE p.id=?',$id)->fetchColumn();
  $l=locked('loans',$loan);
  $payment=locked('payments',$id);
  check(!query('SELECT payment FROM reversals WHERE payment=?',$id)->fetchColumn(),'Already reversed');
  $e=locked('emis',$payment['emi']);
  check($e['paid']>=$payment['amount'],'Check the ledger before reversing');
  query('INSERT INTO reversals VALUES(?,?,?,?)',$id,$uid,$notes,date('Y-m-d H:i:s'));
  query('UPDATE emis SET paid=paid-? WHERE id=?',$payment['amount'],$e['id']);
  if($l['status']=='Closed'){
   save('loans',$loan,['status'=>'Disbursed']);
   query("INSERT INTO history(actor,entity,record_id,action,stamp) VALUES(?,'loans',?,'Reopened after receipt reversal',?)",$uid,$loan,date('Y-m-d H:i:s'));
  }
  $entity='payments';$action="Reversed receipt #$id · $notes";
  break;
 case 'staff':
  check($admin,'Admin only');
  check($id!=$uid,'Use another admin to change your own access');
  $email=field('email');
  check(filter_var($email,FILTER_VALIDATE_EMAIL),'Invalid email');
  $fields=['name'=>field('name'),'email'=>$email,'role'=>choice('role',['Admin','Manager','Agent']),'status'=>choice('status',['Active','Disabled'])];
  if($id)$fields['version']=locked('staff',$id)['version']+1;
  if(!$id || !empty($_POST['password'])){
   $pw=$_POST['password']??'';
   check(strlen($pw)>=12 && strlen($pw)<=72,'Use 12–72 password bytes');
   $fields['hash']=password_hash($pw,PASSWORD_DEFAULT);
  }
  $id=save('staff',$id,$fields);
  break;
 case 'customers':
 case 'leads':
  if($id) accessTo($op,$id);
  $phone=field('phone');
  check(preg_match('/^[0-9]{10}$/D',$phone),'Use a 10 digit phone number');
  $fields=['owner'=>$owner,'name'=>field('name'),'phone'=>$phone,'notes'=>$notes];
  if($op=='customers'){
   $email=field('email',true);
   check(!$email||filter_var($email,FILTER_VALIDATE_EMAIL),'Invalid email');
   $fields+=['email'=>$email,'address'=>field('address',true,500)];
  }else{
   if($id)check(locked('leads',$id)['status']!='Converted','Already converted');
   $fields+=['product'=>field('product'),'source'=>field('source'),'owner'=>(int)field('owner'),'status'=>choice('status',['New','Contacted','Qualified','Lost'])];
  }
  $id=save($op,$id,$fields);
  $key=$op=='leads'?'lead_id':'customer';
  query("UPDATE tasks SET owner=? WHERE $key=? AND status='Open'",$owner,$id);
  break;
 case 'convert':
  $entity='leads';
  accessTo('leads',$id);
  $lead=locked('leads',$id);
  check(!$lead['customer'],'Already converted');
  $c=query('SELECT id FROM customers WHERE phone=?',$lead['phone'])->fetchColumn();
  if($c)accessTo('customers',$c);
  if(!$c)$c=save('customers',0,array_intersect_key($lead,array_flip(['name','phone','notes','owner'])));
  save('leads',$id,['customer'=>$c,'status'=>'Converted']);
  $action="Linked customer #$c";
  break;
 case 'tasks':
  $link=explode('-',field('contact'));
  check(count($link)==2 && in_array($link[0],['L','C']));
  if($id){
   $previous=locked('tasks',$id);
   if(!$manager)check($previous['owner']==$uid,'Task unavailable');
   accessTo($previous['customer']?'customers':'leads',$previous['customer']?:$previous['lead_id']);
  }
  $target=$link[0]=='L'?'leads':'customers';
  accessTo($target,(int)$link[1]);
  $assigned=locked($target,(int)$link[1]);
  check($assigned['owner']==$owner || query('SELECT role FROM staff WHERE id=?',$owner)->fetchColumn()!='Agent','Assign to the contact owner or a manager');
  $id=save('tasks',$id,['lead_id'=>$link[0]=='L'?(int)$link[1]:null,'customer'=>$link[0]=='C'?(int)$link[1]:null,'owner'=>(int)field('owner'),'subject'=>field('subject',false,180),'due'=>day('due'),'notes'=>$notes,'status'=>choice('status',['Open','Done'])]);
  break;
 case 'loans':
  accessTo('customers',(int)field('customer'));
  if($id)accessTo('loans',$id);
  if($id)check(locked('loans',$id)['status']=='Submitted','Terms locked after review starts');
  $rate=field('rate');$months=field('months');$amount=money();
  check(preg_match('/^[0-9]{1,2}(\.[0-9]{1,2})?$/D',$rate) && preg_match('/^[1-9][0-9]{0,2}$/D',$months) && $months<=360 && $amount>=100000,'Check terms. Minimum ₹1,000, maximum 360 months.');
  foreach(schedule($amount,$rate,$months,$today) as $validated){}
  $fields=['product'=>field('product'),'customer'=>(int)field('customer'),'amount'=>$amount,'rate'=>$rate,'months'=>$months];
  if($id)check(locked('loans',$id)['customer']==$fields['customer'],'Customer cannot change');
  else $fields+=['created'=>$today,'status'=>'Submitted'];
  $id=save('loans',$id,$fields);
  break;
 case 'stage':
  check($manager,'Manager only');
  $entity='loans';
  $loan=locked('loans',$id);
  $next=['Submitted'=>['Review','Rejected'],'Review'=>['Approved','Rejected','Submitted'],'Approved'=>['Disbursed','Rejected']];
  $status=choice('status',$next[$loan['status']]??[]);
  $fields=['status'=>$status];
  if(in_array($status,['Approved','Disbursed'])){
   $labels=query("SELECT name FROM docs WHERE loan=? AND status='Verified'",$id)->fetchAll(PDO::FETCH_COLUMN);
   foreach($settings['requiredDocuments'] as $label){
    check(in_array(strtolower($label),array_map('strtolower',$labels),true),'Missing verified document: '.$label);
   }
   $docs=query('SELECT status FROM docs WHERE loan=?',$id)->fetchAll(PDO::FETCH_COLUMN);
   check(in_array('Verified',$docs) && !in_array('Pending',$docs),'Verify at least one document and resolve all pending files');
  }
  if($status=='Disbursed'){
   $first=day('first_due');
   check($first>$today && $first<'9900-01-01','First due date must be in the future');
   $fields+=['first_due'=>$first,'issued'=>$today];
   foreach(schedule($loan['amount'],$loan['rate'],$loan['months'],$first) as $row)
    query('INSERT INTO emis(loan,due,principal,interest) VALUES(?,?,?,?)',$id,...$row);
  }
  save('loans',$id,$fields);
  $action=$loan['status']." → $status $notes";
  break;
 case 'docs':
  $loan=(int)field('loan');
  accessTo('loans',$loan);
  check(in_array(locked('loans',$loan)['status'],['Submitted','Review']),'Upload during submission or review');
  $f=$_FILES['file']??null;
  check($f && !$f['error'] && $f['size']<=2097152,'Upload a file up to 2 MB');
  $mime=(new finfo(FILEINFO_MIME_TYPE))->file($f['tmp_name']);
  check(in_array($mime,['application/pdf','image/jpeg','image/png']),'PDF, JPG or PNG required');
  $id=save('docs',0,['name'=>field('name'),'loan'=>$loan,'mime'=>$mime,'content'=>file_get_contents($f['tmp_name']),'status'=>'Pending']);
  break;
 case 'verify':
  check($manager,'Manager only');
  $entity='docs';
  $doc=locked('docs',$id);
  check($doc['status']=='Pending','Already reviewed');
  check(in_array(locked('loans',$doc['loan'])['status'],['Submitted','Review']),'Loan review is complete');
  $action=choice('status',['Verified','Rejected']);
  save('docs',$id,['status'=>$action,'notes'=>$notes]);
  break;
 case 'payments':
  $emi=(int)field('emi');
  $loan=query('SELECT loan FROM emis WHERE id=?',$emi)->fetchColumn();
  accessTo('loans',$loan);
  $l=locked('loans',$loan);
  $e=locked('emis',$emi);
  $amount=money();
  check($l['status']=='Disbursed' && $amount<=$e['principal']+$e['interest']-$e['paid'],'Amount exceeds remaining balance');
  $received=day('received');
  check($received>=$l['issued'] && $received<=$today,'Check payment date');
  $id=save('payments',0,['emi'=>$emi,'received'=>$received,'actor'=>$uid,'amount'=>$amount,'method'=>choice('method',['UPI','Bank','Cash','Cheque']),'reference'=>field('reference')]);
  query('UPDATE emis SET paid=paid+? WHERE id=?',$amount,$emi);
  if(!query('SELECT count(*) FROM emis WHERE loan=? AND paid<principal+interest',$loan)->fetchColumn()){
   save('loans',$loan,['status'=>'Closed']);
   query("INSERT INTO history(actor,entity,record_id,action,stamp) VALUES(?,'loans',?,'Closed',?)",$uid,$loan,date('Y-m-d H:i:s'));
  }
  break;
 default:throw new DomainException('Unknown action');
 }
 query('INSERT INTO history(actor,entity,record_id,action,stamp) VALUES(?,?,?,?,?)',$uid,$entity,$id,$action,date('Y-m-d H:i:s'));
 $db->commit();
 if($op=='password')$_SESSION['version']++;
 send(['ok'=>true,'id'=>$id]);
}catch(Throwable $e){
 if(isset($db)&&$db->inTransaction())$db->rollBack();
 if(!($e instanceof DomainException))error_log('CRM error '.get_class($e).' '.$e->getCode().' at line '.$e->getLine());
 send(['error'=>$e instanceof DomainException?$e->getMessage():($e->getCode()=='23000'?'Duplicate phone, email, payment reference or invalid linked record':'Check database setup and server logs')]);
}

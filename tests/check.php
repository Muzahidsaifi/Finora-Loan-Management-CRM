<?php
// Read-only diagnostics. No records are created or changed.
if(PHP_SAPI!=='cli')exit;
require dirname(__DIR__).'/config.php';
function verify($ok,$label){
 if(!$ok){fwrite(STDERR,"FAILED: $label\n");exit(1);}
 echo "PASS: $label\n";
}
foreach(['staff','customers','leads','loans','docs','tasks','emis','payments','history','reversals','attempts'] as $table){
 query("SELECT 1 FROM $table LIMIT 1");
}
verify(query("SELECT COUNT(*) FROM staff WHERE role='Admin' AND status='Active'")->fetchColumn()>0,'Tables and active administrator');
$rows=iterator_to_array(schedule(30000000,9,3,'2027-01-31'));
verify($rows[1][0]=='2027-02-28' && $rows[2][0]=='2027-03-31','Month-end dates');
verify(array_sum(array_column($rows,1))==30000000 && array_sum(array_column($rows,2))==451121,'Principal and interest in paise');
$rows=iterator_to_array(schedule(100000,0,12,'2028-01-31'));
verify($rows[1][0]=='2028-02-29' && array_sum(array_column($rows,1))==100000 && array_sum(array_column($rows,2))==0,'Leap year and zero interest');
verify(!query("SELECT COUNT(*) FROM emis e WHERE e.paid<0 OR e.paid>e.principal+e.interest OR e.paid<>(SELECT COALESCE(SUM(p.amount),0) FROM payments p LEFT JOIN reversals r ON p.id=r.payment WHERE p.emi=e.id AND r.payment IS NULL)")->fetchColumn(),'Receipt reconciliation');
verify(!query("SELECT COUNT(*) FROM loans l WHERE status IN ('Closed','Disbursed') AND ((SELECT COUNT(*) FROM emis WHERE loan=l.id)<>l.months OR (SELECT SUM(principal) FROM emis WHERE loan=l.id)<>l.amount OR (status='Closed')<>(NOT EXISTS(SELECT 1 FROM emis WHERE loan=l.id AND paid<principal+interest)))")->fetchColumn(),'Loan schedules and closure');

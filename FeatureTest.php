<?php
require __DIR__.'/app/Core/Database.php';
require __DIR__.'/app/Services/AllocationService.php';
use App\Core\Database;
use App\Services\AllocationService;
$db=Database::connection();
$checks=[];$checks[]=[(int)$db->query("SELECT COUNT(*) FROM exam_registrations WHERE exam_session_id=1 AND status='eligible'")->fetchColumn()===615,'615 eligible candidates'];
$checks[]=[(int)$db->query("SELECT COUNT(*) FROM seat_allocations WHERE exam_session_id=1 AND is_active=1")->fetchColumn()===615,'615 active allocations'];
$checks[]=[(int)$db->query("SELECT COUNT(*) FROM (SELECT seat_id FROM seat_allocations WHERE exam_session_id=1 AND is_active=1 GROUP BY seat_id HAVING COUNT(*)>1)d")->fetchColumn()===0,'No duplicate seats'];
$checks[]=[(int)$db->query("SELECT COUNT(*) FROM (SELECT student_id FROM seat_allocations WHERE exam_session_id=1 AND is_active=1 GROUP BY student_id HAVING COUNT(*)>1)d")->fetchColumn()===0,'No duplicate students'];
$checks[]=[(int)$db->query("SELECT COUNT(*) FROM seat_allocations sa JOIN students s ON s.id=sa.student_id JOIN seats se ON se.id=sa.seat_id WHERE sa.exam_session_id=1 AND sa.is_active=1 AND s.special_seating_required=1 AND se.is_accessible=0")->fetchColumn()===0,'Accessible seating respected'];
$checks[]=[(int)$db->query("SELECT COUNT(*) FROM seat_allocations sa JOIN seats se ON se.id=sa.seat_id WHERE sa.exam_session_id=1 AND sa.is_active=1 AND se.status='blocked'")->fetchColumn()===0,'No blocked seats'];
$hallCount=(int)$db->query("SELECT COUNT(*) FROM hall_allocations WHERE exam_session_id=1")->fetchColumn();$checks[]=[$hallCount>=1,'Hall allocations exist'];
$checks[]=[(int)$db->query("SELECT COUNT(*) FROM invigilation_duties WHERE exam_session_id=1 AND status='assigned'")->fetchColumn()>=$hallCount,'Invigilator coverage present'];
$checks[]=[(string)$db->query("SELECT status FROM allocation_runs WHERE exam_session_id=1 ORDER BY id DESC LIMIT 1")->fetchColumn()==='succeeded','Allocation run succeeded'];
$checks[]=[(string)$db->query("SELECT status FROM exam_sessions WHERE id=1")->fetchColumn()==='published','Examination published'];
foreach($checks as $check){if(!$check[0]){fwrite(STDERR,'FAIL: '.$check[1]."\n");exit(1);}echo 'PASS: '.$check[1]."\n";}

$admin=(int)$db->query("SELECT id FROM users WHERE email='admin@unilak.ac.rw' LIMIT 1")->fetchColumn();
$start=microtime(true);
$result=(new AllocationService())->allocate(1,$admin);
$elapsed=microtime(true)-$start;
if($result['allocated']!==615){fwrite(STDERR,"FAIL: allocation returned {$result['allocated']} candidates\n");exit(1);}if($elapsed>=10){fwrite(STDERR,'FAIL: allocation took '.number_format($elapsed,3)." seconds\n");exit(1);}echo 'PASS: 615-candidate allocation completed in '.number_format($elapsed,3)." seconds\n";
echo 'Passed 11 feature and performance checks.'."\n";

<?php

namespace App\Controllers;

use App\Core\Database;
use App\Core\Session;
use App\Services\AllocationService;

final class ExaminationController
{
    public function overrideSeat(int $examId): void
    {
        Session::requireRole(['System Administrator','Examination Officer']);
        if (!Session::verifyCsrf((string)($_POST['csrf_token'] ?? ''))) { http_response_code(419); echo 'Session expired'; return; }
        $studentId=(int)($_POST['student_id'] ?? 0); $seatId=(int)($_POST['seat_id'] ?? 0); $reason=trim((string)($_POST['reason'] ?? ''));
        if ($studentId<=0 || $seatId<=0 || $reason==='') { $_SESSION['flash_error']='Student, seat, and reason are required.'; header('Location: '.$GLOBALS['config']['base_url'].'/examinations/'.$examId.'/approval'); exit; }
        $db=Database::connection();
        $check=$db->prepare("SELECT id FROM seat_allocations WHERE exam_session_id=:exam AND seat_id=:seat AND is_active=1 AND student_id!=:student LIMIT 1");
        $check->execute(['exam'=>$examId,'seat'=>$seatId,'student'=>$studentId]);
        if ($check->fetch()) { $_SESSION['flash_error']='That seat is already occupied.'; header('Location: '.$GLOBALS['config']['base_url'].'/examinations/'.$examId.'/approval'); exit; }
        $db->beginTransaction();
        try {
            $db->prepare("UPDATE seat_allocations SET is_active=0 WHERE exam_session_id=:exam AND student_id=:student AND is_active=1")->execute(['exam'=>$examId,'student'=>$studentId]);
            $latest=(int)$db->query("SELECT COALESCE(MAX(id),0) FROM allocation_versions WHERE exam_session_id=$examId")->fetchColumn();
            $db->prepare("INSERT INTO seat_allocations (exam_session_id,student_id,seat_id,allocation_version_id,is_active) VALUES (:exam,:student,:seat,:version,1)")->execute(['exam'=>$examId,'student'=>$studentId,'seat'=>$seatId,'version'=>$latest]);
            $db->prepare("INSERT INTO audit_logs (user_id,title,action,entity_type,entity_id,details_json) VALUES (:user,'Seat manually changed','manual_override','seat_allocation',:student,:details)")->execute(['user'=>Session::get('user_id'),'student'=>$studentId,'details'=>json_encode(['exam_session_id'=>$examId,'seat_id'=>$seatId,'reason'=>$reason])]);
            $db->commit(); $_SESSION['flash']='Seat assignment updated and audited.';
        } catch (\Throwable $exception) { if($db->inTransaction()) $db->rollBack(); $_SESSION['flash_error']=$exception->getMessage(); }
        header('Location: '.$GLOBALS['config']['base_url'].'/examinations/'.$examId.'/approval'); exit;
    }

    public function import(): void
    {
        Session::requireRole(['System Administrator','Examination Officer']);
        if ($_SERVER['REQUEST_METHOD'] === 'GET') {
            extract(['title' => 'Import examinations']);
            require dirname(__DIR__) . '/Views/examinations/import.php';
            return;
        }

        if (!Session::verifyCsrf((string) ($_POST['csrf_token'] ?? ''))) {
            http_response_code(419);
            echo 'Session expired';
            return;
        }

        if (empty($_FILES['csv']['tmp_name']) || !is_uploaded_file($_FILES['csv']['tmp_name'])) {
            $_SESSION['flash_error'] = 'Please choose a valid CSV file.';
            header('Location: ' . $GLOBALS['config']['base_url'] . '/examinations/import');
            exit;
        }

        $handle = fopen($_FILES['csv']['tmp_name'], 'r');
        $header = $handle ? fgetcsv($handle) : false;
        $required = ['class_id','exam_type','study_session','starts_at','ends_at','duration_minutes'];
        if (!$header || array_diff($required, array_map('trim', $header))) {
            $_SESSION['flash_error'] = 'CSV headers must include: ' . implode(', ', $required);
            if ($handle) fclose($handle);
            header('Location: ' . $GLOBALS['config']['base_url'] . '/examinations/import');
            exit;
        }

        $db = Database::connection();
        $insert = $db->prepare("INSERT INTO exam_sessions (class_id,exam_type,study_session,starts_at,ends_at,duration_minutes,instructions,status) VALUES (:class,:type,:session,:starts,:ends,:duration,:instructions,'draft')");
        $count = 0;
        while (($row = fgetcsv($handle)) !== false) {
            if (count($row) !== count($header)) continue;
            $data = array_combine($header, array_map('trim', $row));
            if (!is_numeric($data['class_id'])) continue;
            $insert->execute(['class' => (int)$data['class_id'], 'type' => in_array($data['exam_type'], ['CAT','Final'], true) ? $data['exam_type'] : 'CAT', 'session' => in_array($data['study_session'], ['Day','Evening','Weekend'], true) ? $data['study_session'] : 'Day', 'starts' => str_replace('T',' ', $data['starts_at']), 'ends' => str_replace('T',' ', $data['ends_at']), 'duration' => (int)$data['duration_minutes'], 'instructions' => $data['instructions'] ?? '']);
            $count++;
        }
        fclose($handle);
        $_SESSION['flash'] = $count . ' examination records imported.';
        header('Location: ' . $GLOBALS['config']['base_url'] . '/examinations');
        exit;
    }

    public function approval(int $examId): void
    {
        Session::requireRole(['Examination Officer','Dean','System Administrator']);
        $db = Database::connection();
        $exam = $db->prepare("SELECT es.*,c.code,c.name AS course_name FROM exam_sessions es JOIN classes cl ON cl.id=es.class_id JOIN courses c ON c.id=cl.course_id WHERE es.id=:id");
        $exam->execute(['id' => $examId]);
        $row = $exam->fetch();
        $latest = $db->prepare('SELECT id,version_number,status FROM allocation_versions WHERE exam_session_id=:exam ORDER BY version_number DESC LIMIT 1');
        $latest->execute(['exam' => $examId]);
        $version = $latest->fetch();
        extract(['title' => 'Allocation approval', 'exam' => $row, 'version' => $version]);
        require dirname(__DIR__) . '/Views/examinations/approval.php';
    }

    public function decideApproval(int $examId): void
    {
        Session::requireRole(['Dean','System Administrator','Examination Officer']);
        if (!Session::verifyCsrf((string) ($_POST['csrf_token'] ?? ''))) { http_response_code(419); echo 'Session expired'; return; }
        $decision = ($_POST['decision'] ?? '') === 'approved' ? 'approved' : 'rejected';
        $db = Database::connection();
        $latest = $db->prepare('SELECT id FROM allocation_versions WHERE exam_session_id=:exam ORDER BY version_number DESC LIMIT 1');
        $latest->execute(['exam' => $examId]);
        $versionId = (int)$latest->fetchColumn();
        $db->prepare("INSERT INTO approvals (exam_session_id,allocation_version_id,reviewer_id,decision,comments,reviewed_at) VALUES (:exam,:version,:reviewer,:decision,:comments,CURRENT_TIMESTAMP)")
            ->execute(['exam'=>$examId,'version'=>$versionId,'reviewer'=>Session::get('user_id'),'decision'=>$decision,'comments'=>trim((string)$_POST['comments'])]);
        if ($decision === 'approved') {
            $db->prepare("UPDATE allocation_versions SET status='approved' WHERE id=:id")->execute(['id'=>$versionId]);
        }
        $_SESSION['flash'] = 'Allocation ' . $decision . '.';
        header('Location: ' . $GLOBALS['config']['base_url'] . '/examinations');
        exit;
    }

    public function complete(int $examId): void
    {
        Session::requireRole(['Examination Officer','Invigilator','System Administrator']);
        if (!Session::verifyCsrf((string) ($_POST['csrf_token'] ?? ''))) { http_response_code(419); echo 'Session expired'; return; }
        $db = Database::connection();
        $db->prepare("UPDATE exam_sessions SET status='completed' WHERE id=:id")->execute(['id'=>$examId]);
        $db->prepare("UPDATE invigilation_duties SET status='completed' WHERE exam_session_id=:exam")->execute(['exam'=>$examId]);
        $_SESSION['flash'] = 'Examination marked as completed.';
        header('Location: ' . $GLOBALS['config']['base_url'] . '/examinations');
        exit;
    }

    public function index(): void
    {
        Session::requireRole(['System Administrator','Examination Officer','Dean','Lecturer','Invigilator']);
        $db = Database::connection();
        $rows = $db->query("SELECT es.*, c.name AS course_name,c.code AS course_code,cl.name AS class_name,
            (SELECT COUNT(*) FROM exam_registrations er WHERE er.exam_session_id=es.id AND er.status='eligible') AS candidates
            FROM exam_sessions es JOIN classes cl ON cl.id=es.class_id JOIN courses c ON c.id=cl.course_id
            ORDER BY es.starts_at DESC LIMIT 250")->fetchAll();
        extract(['title' => 'Examination schedules', 'rows' => $rows]);
        require dirname(__DIR__) . '/Views/examinations/index.php';
    }

    public function create(): void
    {
        Session::requireRole(['System Administrator','Examination Officer']);
        if (!Session::verifyCsrf((string) ($_POST['csrf_token'] ?? ''))) {
            http_response_code(419);
            echo 'Session expired';
            return;
        }

        $db = Database::connection();
        $statement = $db->prepare("INSERT INTO exam_sessions
            (class_id,exam_type,study_session,starts_at,ends_at,duration_minutes,instructions,status)
            VALUES (:class,:type,:session,:starts,:ends,:duration,:instructions,'draft')");
        $statement->execute([
            'class' => (int) $_POST['class_id'],
            'type' => $_POST['exam_type'],
            'session' => $_POST['study_session'],
            'starts' => str_replace('T', ' ', (string) $_POST['starts_at']),
            'ends' => str_replace('T', ' ', (string) $_POST['ends_at']),
            'duration' => (int) $_POST['duration_minutes'],
            'instructions' => trim((string) $_POST['instructions']),
        ]);

        $base = $GLOBALS['config']['base_url'];
        header('Location: ' . $base . '/examinations');
        exit;
    }

    public function allocate(int $examId): void
    {
        Session::requireRole(['System Administrator','Examination Officer']);
        if (!Session::verifyCsrf((string) ($_POST['csrf_token'] ?? ''))) {
            http_response_code(419);
            echo 'Session expired';
            return;
        }

        try {
            $result = (new AllocationService())->allocate($examId, (int) Session::get('user_id'));
            $_SESSION['flash'] = 'Allocation completed for version ' . $result['version'] . ': ' . $result['allocated'] . ' students allocated.';
        } catch (\Throwable $exception) {
            $_SESSION['flash_error'] = $exception->getMessage();
        }

        $base = $GLOBALS['config']['base_url'];
        header('Location: ' . $base . '/examinations');
        exit;
    }

    public function publish(int $examId): void
    {
        Session::requireRole(['System Administrator','Examination Officer']);
        if (!Session::verifyCsrf((string) ($_POST['csrf_token'] ?? ''))) {
            http_response_code(419);
            echo 'Session expired';
            return;
        }

        $db = Database::connection();
        $latest = $db->prepare("SELECT id FROM allocation_versions WHERE exam_session_id=:exam ORDER BY version_number DESC LIMIT 1");
        $latest->execute(['exam' => $examId]);
        $versionId = (int) $latest->fetchColumn();
        if ($versionId === 0) {
            $_SESSION['flash_error'] = 'Run allocation before publishing.';
        } else {
            $db->prepare("UPDATE allocation_versions SET status='published' WHERE id=:id")
                ->execute(['id' => $versionId]);
            $db->prepare("UPDATE exam_sessions SET status='published' WHERE id=:id")
                ->execute(['id' => $examId]);
            $studentUsers=$db->prepare("SELECT DISTINCT u.id FROM seat_allocations sa JOIN students s ON s.id=sa.student_id JOIN users u ON u.id=s.user_id WHERE sa.exam_session_id=:exam AND sa.is_active=1");
            $studentUsers->execute(['exam'=>$examId]);
            $notify=$db->prepare("INSERT INTO notifications (user_id,title,message) VALUES (:user,'Examination arrangement published','Your examination hall and seat allocation are now available.')");
            foreach($studentUsers->fetchAll() as $studentUser) $notify->execute(['user'=>$studentUser['id']]);
            $_SESSION['flash'] = 'Allocation published successfully.';
        }

        $base = $GLOBALS['config']['base_url'];
        header('Location: ' . $base . '/examinations');
        exit;
    }
}

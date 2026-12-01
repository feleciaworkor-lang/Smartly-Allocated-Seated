<?php

namespace App\Controllers;

use App\Core\Database;
use App\Core\Session;

final class PortalController
{
    public function verifySeat(): void
    {
        $token=trim((string)($_GET['token'] ?? ''));
        $db=Database::connection();
        $statement=$db->prepare("SELECT s.registration_number,s.name,es.id AS exam_id,es.starts_at,es.ends_at,h.name AS hall_name,se.seat_number,
            CASE WHEN svt.revoked_at IS NULL AND (svt.expires_at IS NULL OR svt.expires_at>CURRENT_TIMESTAMP) THEN 'Valid' ELSE 'Invalid' END AS validity
            FROM seat_verification_tokens svt JOIN seat_allocations sa ON sa.id=svt.seat_allocation_id JOIN students s ON s.id=sa.student_id
            JOIN exam_sessions es ON es.id=sa.exam_session_id JOIN seats se ON se.id=sa.seat_id JOIN halls h ON h.id=se.hall_id
            WHERE svt.token=:token LIMIT 1");
        $statement->execute(['token'=>$token]);
        $row=$statement->fetch();
        extract(['title'=>'Seat verification','row'=>$row]);
        require dirname(__DIR__) . '/Views/portals/verify-seat.php';
    }

    public function seatSlip(): void
    {
        Session::requireRole(['Student','System Administrator','Examination Officer']);
        $db = Database::connection();
        $studentId = 0;
        $student = $db->prepare('SELECT id,name,registration_number,email FROM students WHERE user_id=:user LIMIT 1');
        $student->execute(['user'=>Session::get('user_id')]);
        $profile=$student->fetch();
        if ($profile) $studentId=(int)$profile['id'];
        $rows=[];
        if ($studentId>0) {
            $statement=$db->prepare("SELECT sa.id AS allocation_id,es.*,c.code,c.name AS course_name,h.name AS hall_name,h.location,se.seat_number,se.row_number,se.column_number
                FROM seat_allocations sa JOIN exam_sessions es ON es.id=sa.exam_session_id JOIN classes cl ON cl.id=es.class_id
                JOIN courses c ON c.id=cl.course_id JOIN seats se ON se.id=sa.seat_id JOIN halls h ON h.id=se.hall_id
                WHERE sa.student_id=:student AND sa.is_active=1 AND es.status='published' ORDER BY es.starts_at ASC");
            $statement->execute(['student'=>$studentId]);
            $rows=$statement->fetchAll();
            foreach ($rows as &$row) {
                $tokenStatement=$db->prepare("SELECT token FROM seat_verification_tokens WHERE seat_allocation_id=:allocation AND revoked_at IS NULL AND (expires_at IS NULL OR expires_at>CURRENT_TIMESTAMP) LIMIT 1");
                $tokenStatement->execute(['allocation'=>$row['allocation_id']]);
                $token=(string)$tokenStatement->fetchColumn();
                if ($token==='') {
                    $token=bin2hex(random_bytes(32));
                    $db->prepare("INSERT INTO seat_verification_tokens (seat_allocation_id,token) VALUES (:allocation,:token)")->execute(['allocation'=>$row['allocation_id'],'token'=>$token]);
                }
                $row['verification_token']=$token;
            }
            unset($row);
        }
        extract(['title'=>'My seat slips','profile'=>$profile ?: ['name'=>'Student','registration_number'=>'-'],'rows'=>$rows]);
        require dirname(__DIR__) . '/Views/portals/seat-slip.php';
    }

    public function availability(): void
    {
        Session::requireRole(['Lecturer','System Administrator','Examination Officer']);
        if (!Session::verifyCsrf((string)($_POST['csrf_token'] ?? ''))) { http_response_code(419); echo 'Session expired'; return; }
        $db=Database::connection();
        $staff=$db->prepare('SELECT id FROM staff WHERE user_id=:user LIMIT 1');
        $staff->execute(['user'=>Session::get('user_id')]);
        $staffId=(int)$staff->fetchColumn();
        if ($staffId>0) {
            $db->prepare("INSERT INTO staff_availability (staff_id,available_from,available_to,status) VALUES (:staff,:from,:to,:status)")
                ->execute(['staff'=>$staffId,'from'=>str_replace('T',' ',(string)$_POST['available_from']),'to'=>str_replace('T',' ',(string)$_POST['available_to']),'status'=>($_POST['status'] ?? 'available')==='unavailable'?'unavailable':'available']);
        }
        $_SESSION['flash']='Availability submitted.';
        header('Location: '.$GLOBALS['config']['base_url'].'/lecturer/duties'); exit;
    }

    public function lecturer(): void
    {
        Session::requireRole(['Lecturer','System Administrator','Examination Officer']);
        $db=Database::connection();
        $rows=$db->query("SELECT es.*,c.code,c.name AS course_name,cl.name AS class_name FROM exam_sessions es JOIN classes cl ON cl.id=es.class_id JOIN courses c ON c.id=cl.course_id ORDER BY es.starts_at DESC LIMIT 100")->fetchAll();
        extract(['title'=>'Lecturer workspace','rows'=>$rows]);
        require dirname(__DIR__) . '/Views/portals/lecturer.php';
    }

    public function dean(): void
    {
        Session::requireRole(['Dean','System Administrator','Examination Officer']);
        $db=Database::connection();
        $rows=$db->query("SELECT es.*,c.code,c.name AS course_name,(SELECT COUNT(*) FROM exam_registrations er WHERE er.exam_session_id=es.id) AS candidates FROM exam_sessions es JOIN classes cl ON cl.id=es.class_id JOIN courses c ON c.id=cl.course_id ORDER BY es.starts_at DESC LIMIT 100")->fetchAll();
        extract(['title'=>'Dean review','rows'=>$rows]);
        require dirname(__DIR__) . '/Views/portals/dean.php';
    }

    public function student(): void
    {
        Session::requireRole(['Student','System Administrator','Examination Officer']);
        $db = Database::connection();
        $rows = [];
        $studentId = null;

        if (Session::get('role') === 'Student') {
            $student = $db->prepare('SELECT id FROM students WHERE user_id=:user LIMIT 1');
            $student->execute(['user' => Session::get('user_id')]);
            $studentId = (int) $student->fetchColumn();
        }

        if ($studentId > 0) {
            $statement = $db->prepare("SELECT es.*,c.code,c.name AS course_name,h.name AS hall_name,h.location,se.seat_number,se.row_number,se.column_number,
                sa.id AS allocation_id,av.status AS publication_status
                FROM seat_allocations sa
                JOIN exam_sessions es ON es.id=sa.exam_session_id
                JOIN classes cl ON cl.id=es.class_id JOIN courses c ON c.id=cl.course_id
                JOIN seats se ON se.id=sa.seat_id JOIN halls h ON h.id=se.hall_id
                JOIN allocation_versions av ON av.id=sa.allocation_version_id
                WHERE sa.student_id=:student AND sa.is_active=1 AND es.status='published'
                ORDER BY es.starts_at ASC");
            $statement->execute(['student' => $studentId]);
            $rows = $statement->fetchAll();
        }

        extract(['title' => 'My examinations', 'rows' => $rows]);
        require dirname(__DIR__) . '/Views/portals/student.php';
    }

    public function invigilator(): void
    {
        Session::requireRole(['Invigilator','Lecturer','System Administrator','Examination Officer']);
        $db = Database::connection();
        $staffId = 0;
        $staff = $db->prepare('SELECT id FROM staff WHERE user_id=:user LIMIT 1');
        $staff->execute(['user' => Session::get('user_id')]);
        $staffId = (int) $staff->fetchColumn();

        $rows = [];
        if ($staffId > 0) {
            $statement = $db->prepare("SELECT d.*,es.starts_at,es.ends_at,h.name AS hall_name,h.location,c.code,c.name AS course_name
                FROM invigilation_duties d JOIN exam_sessions es ON es.id=d.exam_session_id
                JOIN halls h ON h.id=d.hall_id JOIN classes cl ON cl.id=es.class_id JOIN courses c ON c.id=cl.course_id
                WHERE d.staff_id=:staff ORDER BY es.starts_at ASC");
            $statement->execute(['staff' => $staffId]);
            $rows = $statement->fetchAll();
        }

        extract(['title' => 'My invigilation duties', 'rows' => $rows]);
        require dirname(__DIR__) . '/Views/portals/invigilator.php';
    }
}

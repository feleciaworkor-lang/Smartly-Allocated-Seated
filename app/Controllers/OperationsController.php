<?php

namespace App\Controllers;

use App\Core\Database;
use App\Core\Session;

final class OperationsController
{
    public function index(string $mode): void
    {
        Session::requireRole(['Invigilator','Examination Officer','System Administrator','Dean']);
        $db = Database::connection();
        $examinations = $db->query("SELECT es.id,es.exam_type,es.study_session,es.starts_at,es.status,c.code,c.name AS course_name
            FROM exam_sessions es JOIN classes cl ON cl.id=es.class_id JOIN courses c ON c.id=cl.course_id
            ORDER BY es.starts_at DESC LIMIT 100")->fetchAll();
        extract(['title' => $mode === 'incidents' ? 'Examination incidents' : 'Examination attendance', 'mode' => $mode, 'examinations' => $examinations]);
        require dirname(__DIR__) . '/Views/operations/index.php';
    }

    public function attendance(int $examId): void
    {
        Session::requireRole(['Invigilator','Examination Officer','System Administrator']);
        $db = Database::connection();
        $students = $db->prepare("SELECT s.id,s.registration_number,s.name,sa.seat_id,se.seat_number,h.name AS hall_name,
            (SELECT status FROM attendance a WHERE a.exam_session_id=:exam AND a.student_id=s.id LIMIT 1) AS attendance_status
            FROM exam_registrations er JOIN students s ON s.id=er.student_id
            LEFT JOIN seat_allocations sa ON sa.exam_session_id=er.exam_session_id AND sa.student_id=s.id AND sa.is_active=1
            LEFT JOIN seats se ON se.id=sa.seat_id LEFT JOIN halls h ON h.id=se.hall_id
            WHERE er.exam_session_id=:exam AND er.status='eligible' ORDER BY s.name ASC");
        $students->execute(['exam' => $examId]);
        extract(['title' => 'Attendance', 'examId' => $examId, 'students' => $students->fetchAll()]);
        require dirname(__DIR__) . '/Views/operations/attendance.php';
    }

    public function markAttendance(int $examId): void
    {
        Session::requireRole(['Invigilator','Examination Officer','System Administrator']);
        if (!Session::verifyCsrf((string) ($_POST['csrf_token'] ?? ''))) {
            http_response_code(419);
            echo 'Session expired';
            return;
        }
        $db = Database::connection();
        $insert = $db->prepare("INSERT INTO attendance (exam_session_id,student_id,status,marked_by)
            VALUES (:exam,:student,:status,:user)
            ON DUPLICATE KEY UPDATE status=VALUES(status),marked_by=VALUES(marked_by),marked_at=CURRENT_TIMESTAMP");
        foreach (($_POST['status'] ?? []) as $studentId => $status) {
            if (!in_array($status, ['present','absent','late'], true)) {
                continue;
            }
            $insert->execute(['exam' => $examId, 'student' => (int)$studentId, 'status' => $status, 'user' => Session::get('user_id')]);
        }
        $_SESSION['flash'] = 'Attendance saved.';
        header('Location: ' . $GLOBALS['config']['base_url'] . '/attendance/' . $examId);
        exit;
    }

    public function reportIncident(int $examId): void
    {
        Session::requireRole(['Invigilator','Examination Officer','System Administrator']);
        if (!Session::verifyCsrf((string) ($_POST['csrf_token'] ?? ''))) {
            http_response_code(419);
            echo 'Session expired';
            return;
        }
        $db = Database::connection();
        $db->prepare("INSERT INTO incidents (exam_session_id,student_id,reported_by,category,description,status)
            VALUES (:exam,:student,:user,:category,:description,'open')")
            ->execute([
                'exam' => $examId,
                'student' => ($_POST['student_id'] !== '' ? (int)$_POST['student_id'] : null),
                'user' => Session::get('user_id'),
                'category' => trim((string)$_POST['category']),
                'description' => trim((string)$_POST['description']),
            ]);
        $_SESSION['flash'] = 'Incident submitted.';
        header('Location: ' . $GLOBALS['config']['base_url'] . '/incidents/' . $examId);
        exit;
    }

    public function incidents(int $examId): void
    {
        Session::requireRole(['Invigilator','Examination Officer','System Administrator','Dean']);
        $db = Database::connection();
        $statement = $db->prepare("SELECT i.*,s.registration_number,s.name AS student_name,u.name AS reported_by_name
            FROM incidents i LEFT JOIN students s ON s.id=i.student_id JOIN users u ON u.id=i.reported_by
            WHERE i.exam_session_id=:exam ORDER BY i.reported_at DESC");
        $statement->execute(['exam' => $examId]);
        extract(['title' => 'Examination incidents', 'examId' => $examId, 'incidents' => $statement->fetchAll()]);
        require dirname(__DIR__) . '/Views/operations/incidents.php';
    }
}

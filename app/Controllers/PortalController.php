<?php

namespace App\Controllers;

use App\Core\Database;
use App\Core\Session;

final class PortalController
{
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

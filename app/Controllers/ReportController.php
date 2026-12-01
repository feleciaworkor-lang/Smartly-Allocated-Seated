<?php

namespace App\Controllers;

use App\Core\Database;
use App\Core\Session;

final class ReportController
{
    public function index(): void
    {
        Session::requireRole(['System Administrator','Examination Officer','Dean','Lecturer','Invigilator']);
        $db = Database::connection();
        $summary = $db->query("SELECT
            (SELECT COUNT(*) FROM exam_sessions) AS examinations,
            (SELECT COUNT(*) FROM seat_allocations WHERE is_active=1) AS allocations,
            (SELECT COUNT(*) FROM attendance WHERE status='present') AS present,
            (SELECT COUNT(*) FROM incidents WHERE status!='resolved') AS open_incidents")->fetch();
        extract(['title' => 'Examination reports', 'summary' => $summary]);
        require dirname(__DIR__) . '/Views/reports/index.php';
    }

    public function allocation(int $examId): void
    {
        Session::requireRole(['System Administrator','Examination Officer','Dean','Lecturer','Invigilator']);
        $db = Database::connection();
        $statement = $db->prepare("SELECT s.registration_number,s.name,c.code AS course_code,h.name AS hall_name,se.seat_number,se.row_number,se.column_number
            FROM seat_allocations sa JOIN students s ON s.id=sa.student_id JOIN seats se ON se.id=sa.seat_id JOIN halls h ON h.id=se.hall_id
            JOIN exam_sessions es ON es.id=sa.exam_session_id JOIN classes cl ON cl.id=es.class_id JOIN courses c ON c.id=cl.course_id
            WHERE sa.exam_session_id=:exam AND sa.is_active=1 ORDER BY h.name,se.row_number,se.column_number");
        $statement->execute(['exam' => $examId]);
        $rows = $statement->fetchAll();
        header('Content-Type: text/csv; charset=utf-8');
        header('Content-Disposition: attachment; filename="seat-allocation-' . $examId . '.csv"');
        $out = fopen('php://output', 'w');
        fputcsv($out, ['Registration Number','Student','Course','Hall','Seat','Row','Column']);
        foreach ($rows as $row) {
            fputcsv($out, $row);
        }
        fclose($out);
    }
}

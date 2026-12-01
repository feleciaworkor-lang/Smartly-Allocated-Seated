<?php

namespace App\Controllers;

use App\Core\Database;
use App\Core\Session;
use App\Services\AllocationService;

final class ExaminationController
{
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
            $_SESSION['flash'] = 'Allocation published successfully.';
        }

        $base = $GLOBALS['config']['base_url'];
        header('Location: ' . $base . '/examinations');
        exit;
    }
}

<?php

namespace App\Controllers;

use App\Core\Database;
use App\Core\Session;

final class DashboardController
{
    public function backupCreate(): void
    {
        Session::requireRole(['System Administrator','ICT Support Officer']);
        if (!Session::verifyCsrf((string)($_POST['csrf_token'] ?? ''))) { http_response_code(419); echo 'Session expired'; return; }
        $db=Database::connection();
        $insert=$db->prepare("INSERT INTO backup_runs (initiated_by,status) VALUES (:user,'running')");
        $insert->execute(['user'=>Session::get('user_id')]);
        $backupId=(int)$db->lastInsertId();
        $directory=dirname(__DIR__,2).'/storage/backups';
        if (!is_dir($directory)) mkdir($directory,0755,true);
        $file=$directory.'/smartly-allocated-seat-'.date('Ymd-His').'.sql';
        $mysqldump='C:\\xampp\\mysql\\bin\\mysqldump.exe';
        $command='"'.$mysqldump.'" -uroot smartly_allocated_seat > "'.$file.'"';
        exec($command,$output,$status);
        $db->prepare("UPDATE backup_runs SET status=:status,file_path=:file,completed_at=CURRENT_TIMESTAMP WHERE id=:id")
            ->execute(['status'=>$status===0?'succeeded':'failed','file'=>$status===0?$file:null,'id'=>$backupId]);
        $_SESSION['flash']=$status===0?'Database backup created successfully.':'Backup could not be created.';
        header('Location: '.$GLOBALS['config']['base_url'].'/backups'); exit;
    }

    public function settingsSave(): void
    {
        Session::requireRole(['System Administrator','ICT Support Officer']);
        if (!Session::verifyCsrf((string)($_POST['csrf_token'] ?? ''))) { http_response_code(419); echo 'Session expired'; return; }
        $db=Database::connection();
        $update=$db->prepare("INSERT INTO system_settings (setting_key,setting_value,updated_by) VALUES (:key,:value,:user)
            ON DUPLICATE KEY UPDATE setting_value=VALUES(setting_value),updated_by=VALUES(updated_by)");
        foreach(['invigilator_ratio','minimum_invigilators','seat_spacing','approval_required'] as $key) {
            if (array_key_exists($key,$_POST)) $update->execute(['key'=>$key,'value'=>trim((string)$_POST[$key]),'user'=>Session::get('user_id')]);
        }
        $_SESSION['flash']='System settings saved.';
        header('Location: '.$GLOBALS['config']['base_url'].'/settings'); exit;
    }

    public function inbox(): void
    {
        if (!Session::isAuthenticated()) { header('Location: ' . $GLOBALS['config']['base_url'] . '/login'); exit; }
        $db = Database::connection();
        $statement = $db->prepare('SELECT * FROM notifications WHERE user_id=:user ORDER BY created_at DESC LIMIT 100');
        $statement->execute(['user'=>Session::get('user_id')]);
        $rows=$statement->fetchAll();
        extract(['title'=>'Inbox','rows'=>$rows]);
        require dirname(__DIR__) . '/Views/dashboard/inbox.php';
    }

    public function backups(): void
    {
        Session::requireRole(['System Administrator','ICT Support Officer']);
        $db = Database::connection();
        $rows=$db->query('SELECT * FROM backup_runs ORDER BY started_at DESC LIMIT 50')->fetchAll();
        extract(['title'=>'Backup and recovery','rows'=>$rows]);
        require dirname(__DIR__) . '/Views/dashboard/backups.php';
    }

    public function settings(): void
    {
        Session::requireRole(['System Administrator','ICT Support Officer']);
        $db = Database::connection();
        $settings = $db->query('SELECT setting_key,setting_value,updated_at FROM system_settings ORDER BY setting_key')->fetchAll();
        extract(['title' => 'System settings', 'settings' => $settings]);
        require dirname(__DIR__) . '/Views/dashboard/settings.php';
    }

    public function index(): void
    {
        if (!Session::isAuthenticated()) {
            header('Location: ' . $GLOBALS['config']['base_url'] . '/login');
            exit;
        }

        $role = (string) Session::get('role');
        $portalRoutes = [
            'Student' => '/student/examinations',
            'Invigilator' => '/invigilator/duties',
            'Lecturer' => '/lecturer/duties',
            'Dean' => '/dean/review',
        ];
        if (isset($portalRoutes[$role])) {
            header('Location: ' . $GLOBALS['config']['base_url'] . $portalRoutes[$role]);
            exit;
        }

        $db = Database::connection();
        $stats = [
            'students' => (int) $db->query('SELECT COUNT(*) FROM students')->fetchColumn(),
            'staff' => (int) $db->query('SELECT COUNT(*) FROM staff')->fetchColumn(),
            'halls' => (int) $db->query('SELECT COUNT(*) FROM halls')->fetchColumn(),
            'upcoming' => (int) $db->query("SELECT COUNT(*) FROM exam_sessions WHERE status IN ('draft','approved','published')")->fetchColumn(),
        ];

        $recent = $db->query('SELECT title, action, created_at FROM audit_logs ORDER BY created_at DESC LIMIT 5')->fetchAll();
        extract(['title' => 'Dashboard', 'stats' => $stats, 'recent' => $recent]);
        require dirname(__DIR__) . '/Views/dashboard/index.php';
    }
}

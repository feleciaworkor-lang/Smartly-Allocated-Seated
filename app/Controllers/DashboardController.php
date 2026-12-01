<?php

namespace App\Controllers;

use App\Core\Database;
use App\Core\Session;

final class DashboardController
{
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

<?php

namespace App\Controllers;

use App\Core\Database;
use App\Core\Session;

final class ManagementController
{
    public function index(string $module): void
    {
        Session::requireRole(['System Administrator','Examination Officer','Dean','ICT Support Officer']);
        $db = Database::connection();

        $definitions = [
            'faculties' => ['title' => 'Faculties', 'table' => 'faculties', 'columns' => ['name','code']],
            'departments' => ['title' => 'Departments', 'table' => 'departments', 'columns' => ['name','code']],
            'programmes' => ['title' => 'Academic programmes', 'table' => 'programmes', 'columns' => ['name','code']],
            'courses' => ['title' => 'Courses', 'table' => 'courses', 'columns' => ['code','name','credits']],
            'halls' => ['title' => 'Examination halls', 'table' => 'halls', 'columns' => ['name','location','rows_count','columns_count','usable_capacity','is_active']],
            'students' => ['title' => 'Students', 'table' => 'students', 'columns' => ['registration_number','name','email','special_seating_required','is_active']],
            'staff' => ['title' => 'Staff', 'table' => 'staff', 'columns' => ['staff_number','name','is_active']],
            'users' => ['title' => 'Users', 'table' => 'users', 'columns' => ['name','email','is_active']],
        ];

        if (!isset($definitions[$module])) {
            http_response_code(404);
            echo 'Module not found';
            return;
        }

        $definition = $definitions[$module];
        $search = trim((string) ($_GET['q'] ?? ''));
        $where = '';
        $params = [];
        if ($search !== '') {
            $whereParts = array_map(fn(string $column): string => "$column LIKE :query", $definition['columns']);
            $where = ' WHERE ' . implode(' OR ', $whereParts);
            $params['query'] = '%' . $search . '%';
        }

        $statement = $db->prepare('SELECT * FROM ' . $definition['table'] . $where . ' ORDER BY id DESC LIMIT 250');
        $statement->execute($params);
        $rows = $statement->fetchAll();

        extract(['title' => $definition['title'], 'module' => $module, 'definition' => $definition, 'rows' => $rows, 'search' => $search]);
        require dirname(__DIR__) . '/Views/management/index.php';
    }

    public function create(string $module): void
    {
        Session::requireRole(['System Administrator','Examination Officer','ICT Support Officer']);
        if (!Session::verifyCsrf((string) ($_POST['csrf_token'] ?? ''))) {
            http_response_code(419);
            echo 'Session expired';
            return;
        }

        $db = Database::connection();
        $allowed = ['faculties','departments','programmes','courses','halls','students','staff','users'];
        if (!in_array($module, $allowed, true)) {
            http_response_code(404);
            return;
        }

        try {
            if ($module === 'faculties') {
                $db->prepare('INSERT INTO faculties (name,code) VALUES (:name,:code)')->execute(['name' => trim((string)$_POST['name']), 'code' => strtoupper(trim((string)$_POST['code']))]);
            } elseif ($module === 'departments') {
                $db->prepare('INSERT INTO departments (faculty_id,name,code) VALUES (:faculty,:name,:code)')->execute(['faculty' => (int)$_POST['faculty_id'], 'name' => trim((string)$_POST['name']), 'code' => strtoupper(trim((string)$_POST['code']))]);
            } elseif ($module === 'programmes') {
                $db->prepare('INSERT INTO programmes (department_id,name,code) VALUES (:department,:name,:code)')->execute(['department' => (int)$_POST['department_id'], 'name' => trim((string)$_POST['name']), 'code' => strtoupper(trim((string)$_POST['code']))]);
            } elseif ($module === 'courses') {
                $db->prepare('INSERT INTO courses (department_id,code,name,credits) VALUES (:department,:code,:name,:credits)')->execute(['department' => (int)$_POST['department_id'], 'code' => strtoupper(trim((string)$_POST['code'])), 'name' => trim((string)$_POST['name']), 'credits' => (int)$_POST['credits']]);
            } elseif ($module === 'halls') {
                $db->beginTransaction();
                $insert = $db->prepare('INSERT INTO halls (name,location,rows_count,columns_count,usable_capacity,is_active) VALUES (:name,:location,:rows,:columns,:capacity,1)');
                $insert->execute(['name' => trim((string)$_POST['name']), 'location' => trim((string)$_POST['location']), 'rows' => (int)$_POST['rows'], 'columns' => (int)$_POST['columns'], 'capacity' => (int)$_POST['capacity']]);
                $hallId = (int) $db->lastInsertId();
                $seatInsert = $db->prepare('INSERT IGNORE INTO seats (hall_id,seat_number,row_number,column_number,status,is_accessible) VALUES (:hall,:seat,:row,:column,\'available\',:accessible)');
                $rows = (int) $_POST['rows'];
                $columns = (int) $_POST['columns'];
                $capacity = (int) $_POST['capacity'];
                $count = 0;
                for ($row = 1; $row <= $rows && $count < $capacity; $row++) {
                    for ($column = 1; $column <= $columns && $count < $capacity; $column++) {
                        $seatInsert->execute(['hall' => $hallId, 'seat' => chr(64 + $row) . '-' . $column, 'row' => $row, 'column' => $column, 'accessible' => $row === 1 ? 1 : 0]);
                        $count++;
                    }
                }
                $db->commit();
            } elseif ($module === 'students') {
                $db->prepare('INSERT INTO students (registration_number,name,email,special_seating_required,is_active) VALUES (:number,:name,:email,:special,1)')->execute(['number' => trim((string)$_POST['registration_number']), 'name' => trim((string)$_POST['name']), 'email' => trim((string)$_POST['email']), 'special' => isset($_POST['special_seating_required']) ? 1 : 0]);
            } elseif ($module === 'staff') {
                $db->prepare('INSERT INTO staff (name,staff_number,is_active) VALUES (:name,:number,1)')->execute(['name' => trim((string)$_POST['name'],), 'number' => trim((string)$_POST['staff_number'])]);
            } elseif ($module === 'users') {
                $hash = password_hash((string)$_POST['password'], PASSWORD_DEFAULT);
                $db->prepare('INSERT INTO users (role_id,name,email,password_hash,is_active) VALUES (:role,:name,:email,:hash,1)')->execute(['role' => (int)$_POST['role_id'], 'name' => trim((string)$_POST['name']), 'email' => strtolower(trim((string)$_POST['email'])), 'hash' => $hash]);
            }

            $db->prepare("INSERT INTO audit_logs (user_id,title,action,entity_type,details_json) VALUES (:user,:title,:action,:entity,:details)")
                ->execute(['user' => Session::get('user_id'), 'title' => 'Record created', 'action' => 'create_' . $module, 'entity' => $module, 'details' => json_encode($_POST)]);
        } catch (\Throwable $exception) {
            if ($db->inTransaction()) {
                $db->rollBack();
            }
            http_response_code(422);
            echo 'Could not save record: ' . htmlspecialchars($exception->getMessage());
            return;
        }

        $base = $GLOBALS['config']['base_url'];
        header('Location: ' . $base . '/management/' . $module);
        exit;
    }
}

<?php

namespace App\Controllers;

use App\Core\Database;
use App\Core\Session;
use PDO;

final class AuthController
{
    public function loginForm(): void
    {
        if (Session::isAuthenticated()) {
            header('Location: ' . $GLOBALS['config']['base_url'] . '/dashboard');
            exit;
        }
        $this->render('auth/login', ['title' => 'Sign in']);
    }

    public function login(): void
    {
        if (!Session::verifyCsrf((string) ($_POST['csrf_token'] ?? ''))) {
            http_response_code(419);
            $this->render('auth/login', ['title' => 'Sign in', 'error' => 'Your session expired. Please try again.']);
            return;
        }

        $email = strtolower(trim((string) ($_POST['email'] ?? '')));
        $password = (string) ($_POST['password'] ?? '');

        $db = Database::connection();
        $statement = $db->prepare('SELECT u.*, r.name AS role_name FROM users u JOIN roles r ON r.id = u.role_id WHERE u.email = :email AND u.is_active = 1 LIMIT 1');
        $statement->execute(['email' => $email]);
        $user = $statement->fetch();

        if (!$user || !password_verify($password, $user['password_hash'])) {
            $history = $db->prepare("INSERT INTO login_history (user_id,email,status,ip_address) VALUES (:user,:email,'failed',:ip)");
            $history->execute(['user' => $user['id'] ?? null, 'email' => $email, 'ip' => $_SERVER['REMOTE_ADDR'] ?? null]);
            if ($user) {
                $db->prepare('UPDATE users SET failed_login_attempts=failed_login_attempts+1 WHERE id=:id')->execute(['id'=>$user['id']]);
            }
            $this->render('auth/login', ['title' => 'Sign in', 'error' => 'Invalid email or password.']);
            return;
        }

        session_regenerate_id(true);
        $db->prepare("UPDATE users SET failed_login_attempts=0,last_login_at=CURRENT_TIMESTAMP WHERE id=:id")->execute(['id'=>$user['id']]);
        $db->prepare("INSERT INTO login_history (user_id,email,status,ip_address) VALUES (:user,:email,'succeeded',:ip)")->execute(['user'=>$user['id'],'email'=>$email,'ip'=>$_SERVER['REMOTE_ADDR'] ?? null]);
        Session::set('user_id', (int) $user['id']);
        Session::set('role', $user['role_name']);
        Session::set('user_name', $user['name']);

        header('Location: ' . $GLOBALS['config']['base_url'] . '/dashboard');
        exit;
    }

    public function logout(): void
    {
        $_SESSION = [];
        if (ini_get('session.use_cookies')) {
            $params = session_get_cookie_params();
            setcookie(session_name(), '', time() - 42000, $params['path'], $params['domain'], $params['secure'], $params['httponly']);
        }
        session_destroy();
        header('Location: ' . $GLOBALS['config']['base_url'] . '/login');
        exit;
    }

    private function render(string $view, array $data = []): void
    {
        extract($data);
        require dirname(__DIR__) . '/Views/' . $view . '.php';
    }
}

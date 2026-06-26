<?php
// controllers/AuthController.php

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/session.php';

class AuthController {
    private Database $db;

    public function __construct() {
        $this->db = Database::getInstance();
    }

    public function login(): void {
        if (isLoggedIn()) {
            redirect(BASE_URL . 'index.php?page=dashboard');
        }

        $error = '';
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            if (!verifyCsrf($_POST['csrf_token'] ?? '')) {
                $error = 'Invalid request. Please try again.';
            } else {
                $username = trim($_POST['username'] ?? '');
                $password = $_POST['password'] ?? '';

                if ($username && $password) {
                    $user = $this->db->fetchOne(
                        "SELECT id, name, username, password, role, status FROM users WHERE username = ?",
                        's', [$username]
                    );

                    if (!$user) {
                        $error = 'Invalid username or password.';
                    } elseif ($user['role'] !== 'admin') {
                        $error = 'Access denied. Only admin accounts can log in.';
                    } elseif ($user['status'] !== 'active') {
                        $error = 'Your account is inactive. Contact the administrator.';
                    } elseif (!password_verify($password, $user['password'])) {
                        $error = 'Invalid username or password.';
                    } else {
                        session_regenerate_id(true);
                        $_SESSION['user_id']   = $user['id'];
                        $_SESSION['user_name'] = $user['name'];
                        $_SESSION['user_role'] = $user['role'];
                        redirect(BASE_URL . 'index.php?page=dashboard');
                    }
                } else {
                    $error = 'Please enter username and password.';
                }
            }
        }

        require_once __DIR__ . '/../views/auth/login.php';
    }

    public function logout(): void {
        $_SESSION = [];
        session_destroy();
        redirect(BASE_URL . 'index.php?page=login');
    }
}

<?php
// controllers/UserController.php

require_once __DIR__ . '/../config/database.php';

class UserController {
    private Database $db;

    public function __construct() {
        $this->db = Database::getInstance();
    }

    public function index(): void {
        $users = $this->db->fetchAll(
            "SELECT id, name, username, role, status, created_at FROM users ORDER BY name"
        );
        $flash    = flashGet('success');
        $flashErr = flashGet('error');
        require_once __DIR__ . '/../views/users/index.php';
    }

    public function save(): void {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') redirect(BASE_URL . 'index.php?page=users');
        if (!verifyCsrf($_POST['csrf_token'] ?? '')) {
            flashSet('error', 'Invalid CSRF token.');
            redirect(BASE_URL . 'index.php?page=users');
        }

        $id       = (int)($_POST['id'] ?? 0);
        $name     = trim($_POST['name'] ?? '');
        $username = trim($_POST['username'] ?? '');
        $role     = in_array($_POST['role'] ?? '', ['admin','staff']) ? $_POST['role'] : 'staff';
        $status   = in_array($_POST['status'] ?? '', ['active','inactive']) ? $_POST['status'] : 'active';
        $password = $_POST['password'] ?? '';

        if (!$name || !$username) {
            flashSet('error', 'Name and username are required.');
            redirect(BASE_URL . 'index.php?page=users');
        }

        if ($id > 0) {
            if ($password) {
                $hash = password_hash($password, PASSWORD_BCRYPT);
                $this->db->execute(
                    "UPDATE users SET name=?, username=?, role=?, status=?, password=? WHERE id=?",
                    'sssssi', [$name, $username, $role, $status, $hash, $id]
                );
            } else {
                $this->db->execute(
                    "UPDATE users SET name=?, username=?, role=?, status=? WHERE id=?",
                    'ssssi', [$name, $username, $role, $status, $id]
                );
            }
            flashSet('success', 'User updated.');
        } else {
            if (!$password) {
                flashSet('error', 'Password is required for new users.');
                redirect(BASE_URL . 'index.php?page=users');
            }
            $hash = password_hash($password, PASSWORD_BCRYPT);
            $this->db->execute(
                "INSERT INTO users (name, username, password, role, status) VALUES (?,?,?,?,?)",
                'sssss', [$name, $username, $hash, $role, $status]
            );
            flashSet('success', 'User created.');
        }
        redirect(BASE_URL . 'index.php?page=users');
    }

    public function delete(): void {
        if (!verifyCsrf($_POST['csrf_token'] ?? '')) jsonResponse(['error' => 'Invalid CSRF'], 403);
        $id = (int)($_POST['id'] ?? 0);
        if ($id === sessionUser()['id']) {
            jsonResponse(['error' => 'Cannot delete your own account.'], 400);
        }
        $this->db->execute("DELETE FROM users WHERE id=?", 'i', [$id]);
        jsonResponse(['success' => true]);
    }
}

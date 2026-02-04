<?php
// src/api/login.php
declare(strict_types=1);

require_once __DIR__ . '/../../src/config.php';
require_once __DIR__ . '/../../src/auth.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    json_response(['success' => false, 'message' => 'Invalid request method.'], 405);
}

$email    = trim($_POST['email'] ?? '');
$password = $_POST['password'] ?? '';

if ($email === '' || $password === '') {
    json_response(['success' => false, 'message' => 'Email and password are required.'], 400);
}

if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
    json_response(['success' => false, 'message' => 'Invalid email address.'], 400);
}

$pdo = get_db_connection();

// Use schema: users(id, email, password_hash, role, last_login, ...)
$stmt = $pdo->prepare('SELECT id, password_hash, role FROM users WHERE email = :email LIMIT 1');
$stmt->execute(['email' => $email]);
$user = $stmt->fetch();

if (!$user || !password_verify($password, $user['password_hash'])) {
    json_response(['success' => false, 'message' => 'Incorrect email or password.'], 401);
}

// Update last_login timestamp.
$update = $pdo->prepare('UPDATE users SET last_login = NOW() WHERE id = :id');
$update->execute(['id' => $user['id']]);

login_user((int) $user['id'], (string) $user['role']);

json_response([
    'success' => true,
    'message' => 'Login successful.',
    'data'    => [
        'user_id' => (int) $user['id'],
        'role'    => (string) $user['role'],
    ],
]);


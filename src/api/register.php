<?php
// src/api/register.php
declare(strict_types=1);

require_once __DIR__ . '/../../src/config.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    json_response(['success' => false, 'message' => 'Invalid request method.'], 405);
}

$name     = trim($_POST['name'] ?? '');
$email    = trim($_POST['email'] ?? '');
$phone    = trim($_POST['phone'] ?? '');
$password = $_POST['password'] ?? '';

if ($name === '' || $email === '' || $phone === '' || $password === '') {
    json_response(['success' => false, 'message' => 'All fields are required.'], 400);
}

if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
    json_response(['success' => false, 'message' => 'Invalid email address.'], 400);
}

if (strlen($password) < 6) {
    json_response(['success' => false, 'message' => 'Password must be at least 6 characters.'], 400);
}

$pdo = get_db_connection();

// Check if email already exists.
$stmt = $pdo->prepare('SELECT id FROM users WHERE email = :email LIMIT 1');
$stmt->execute(['email' => $email]);
if ($stmt->fetch()) {
    json_response(['success' => false, 'message' => 'Email is already registered.'], 400);
}

// Insert user with hashed password.
// Matches schema:
// full_name, email, phone, password_hash, role, created_at, (last_login, is_verified defaulted)
$passwordHash = password_hash($password, PASSWORD_DEFAULT);

$insert = $pdo->prepare(
    'INSERT INTO users (full_name, email, phone, password_hash, role, created_at)
     VALUES (:full_name, :email, :phone, :password_hash, :role, NOW())'
);

try {
    $pdo->beginTransaction();

    $insert->execute([
        'full_name'     => $name,
        'email'         => $email,
        'phone'         => $phone,
        'password_hash' => $passwordHash,
        'role'          => 'user',
    ]);

    $userId = (int)$pdo->lastInsertId();

    // Create an initial wallet row for this user with zero balance.
    $walletStmt = $pdo->prepare(
        'INSERT INTO wallets (user_id, balance, last_updated)
         VALUES (:user_id, 0, NOW())'
    );
    $walletStmt->execute(['user_id' => $userId]);

    $pdo->commit();
} catch (PDOException $e) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    json_response(['success' => false, 'message' => 'Could not create user.'], 500);
}

json_response(['success' => true, 'message' => 'Account created successfully. You can now log in.'], 201);


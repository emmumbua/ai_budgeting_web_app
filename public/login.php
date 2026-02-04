<?php
declare(strict_types=1);

require_once __DIR__ . '/../src/config.php';
require_once __DIR__ . '/../src/auth.php';

// If already logged in, go to dashboard.
if (is_logged_in()) {
    header('Location: /public/dashboard.php');
    exit;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Faulu AI Budgeting - Login</title>
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="stylesheet" href="/assets/css/styles.css">
</head>
<body>
<div class="auth-container">
    <h1 class="app-title">Faulu AI Budgeting</h1>
    <h2 class="page-title">Login</h2>

    <form id="login-form" class="auth-form">
        <div class="form-group">
            <label for="email">Email</label>
            <input type="email" id="email" name="email" required placeholder="e.g. jane@example.com">
        </div>
        <div class="form-group">
            <label for="password">Password</label>
            <input type="password" id="password" name="password" required placeholder="Enter your password">
        </div>
        <button type="submit" class="btn btn-primary">Login</button>
        <p id="login-message" class="form-message"></p>
    </form>

    <p class="auth-switch">
        Don't have an account?
        <a href="/public/register.php">Create one</a>
    </p>
</div>

<script src="/assets/js/auth.js"></script>
</body>
</html>


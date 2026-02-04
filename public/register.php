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
    <title>Faulu AI Budgeting - Register</title>
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="stylesheet" href="/assets/css/styles.css">
</head>
<body>
<div class="auth-container">
    <h1 class="app-title">Faulu AI Budgeting</h1>
    <h2 class="page-title">Create Account</h2>

    <form id="register-form" class="auth-form">
        <div class="form-group">
            <label for="name">Full Name</label>
            <input type="text" id="name" name="name" required placeholder="e.g. Jane Achieng">
        </div>
        <div class="form-group">
            <label for="email">Email</label>
            <input type="email" id="email" name="email" required placeholder="e.g. jane@example.com">
        </div>
        <div class="form-group">
            <label for="phone">Phone Number</label>
            <input type="tel" id="phone" name="phone" required placeholder="e.g. 0712 345 678">
        </div>
        <div class="form-group">
            <label for="password">Password</label>
            <input type="password" id="password" name="password" required minlength="6" placeholder="At least 6 characters">
        </div>
        <div class="form-group">
            <label for="confirm_password">Confirm Password</label>
            <input type="password" id="confirm_password" name="confirm_password" required minlength="6" placeholder="Re-enter your password">
        </div>
        <button type="submit" class="btn btn-primary">Register</button>
        <p id="register-message" class="form-message"></p>
    </form>

    <p class="auth-switch">
        Already have an account?
        <a href="/public/login.php">Login here</a>
    </p>
</div>

<script src="/assets/js/auth.js"></script>
</body>
</html>


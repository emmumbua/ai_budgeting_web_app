<?php
// src/auth.php
// Simple authentication helpers and user-related utilities.

declare(strict_types=1);

require_once __DIR__ . '/config.php';

/**
 * Check if a user is logged in.
 *
 * @return bool
 */
function is_logged_in(): bool
{
    return isset($_SESSION['user_id']);
}

/**
 * Require that the user is logged in, otherwise redirect to login page.
 *
 * @return void
 */
function require_login(): void
{
    if (!is_logged_in()) {
        header('Location: /public/login.php');
        exit;
    }
}

/**
 * Get the currently logged-in user's ID.
 *
 * @return int|null
 */
function current_user_id(): ?int
{
    return isset($_SESSION['user_id']) ? (int) $_SESSION['user_id'] : null;
}

/**
 * Get the currently logged-in user's role.
 *
 * @return string|null
 */
function current_user_role(): ?string
{
    return isset($_SESSION['user_role']) ? (string) $_SESSION['user_role'] : null;
}

/**
 * Log a user in by setting session variables.
 *
 * @param int $userId
 * @param string $role
 * @return void
 */
function login_user(int $userId, string $role = 'user'): void
{
    $_SESSION['user_id'] = $userId;
    $_SESSION['user_role'] = $role;
}

/**
 * Log the current user out and destroy the session.
 *
 * @return void
 */
function logout_user(): void
{
    $_SESSION = [];
    if (ini_get('session.use_cookies')) {
        $params = session_get_cookie_params();
        setcookie(session_name(), '', time() - 42000,
            $params['path'], $params['domain'],
            $params['secure'], $params['httponly']
        );
    }
    session_destroy();
}


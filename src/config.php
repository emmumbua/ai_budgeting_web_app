<?php
// src/config.php
// Central configuration file for database connection and common settings.

declare(strict_types=1);

// Start a secure session for the whole app.
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Database connection settings.
const DB_HOST = 'localhost';
const DB_NAME = 'budgeting_app';
const DB_USER = 'root';
const DB_PASS = '';
const DB_CHARSET = 'utf8mb4';

/**
 * Get a shared PDO connection.
 *
 * @return PDO
 */
function get_db_connection(): PDO
{
    static $pdo = null;

    if ($pdo === null) {
        $dsn = 'mysql:host=' . DB_HOST . ';dbname=' . DB_NAME . ';charset=' . DB_CHARSET;

        $options = [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES   => false,
        ];

        try {
            $pdo = new PDO($dsn, DB_USER, DB_PASS, $options);
        } catch (PDOException $e) {
           
            http_response_code(500);
            echo 'Database connection failed. Please check src/config.php.';
            exit;
        }
    }

    return $pdo;
}

/**
 * Helper: send JSON response and exit.
 *
 * @param mixed $data
 * @param int $status
 * @return void
 */
function json_response($data, int $status = 200): void
{
    http_response_code($status);
    header('Content-Type: application/json');
    echo json_encode($data);
    exit;
}


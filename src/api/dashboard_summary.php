<?php
// src/api/dashboard_summary.php
declare(strict_types=1);

require_once __DIR__ . '/../../src/config.php';
require_once __DIR__ . '/../../src/auth.php';

if (!is_logged_in()) {
    json_response(['success' => false, 'message' => 'Not authenticated.'], 401);
}

$userId = current_user_id();
$pdo    = get_db_connection();

// Very simple summary using the provided schema.
// Total income and expenses for the current month.
$summary = [
    'total_income'   => 0.0,
    'total_expenses' => 0.0,
    'wallet_balance' => 0.0,
];

// Replace column and type values as needed to match your schema.
try {
    // transactions table: (user_id, amount, type [income/expense], date, ...)
    $stmtInc = $pdo->prepare(
        "SELECT COALESCE(SUM(amount), 0) AS total_income
         FROM transactions
         WHERE user_id = :user_id
           AND type = 'income'
           AND MONTH(date) = MONTH(CURDATE())
           AND YEAR(date) = YEAR(CURDATE())"
    );
    $stmtInc->execute(['user_id' => $userId]);
    $summary['total_income'] = (float) ($stmtInc->fetch()['total_income'] ?? 0);

    $stmtExp = $pdo->prepare(
        "SELECT COALESCE(SUM(amount), 0) AS total_expenses
         FROM transactions
         WHERE user_id = :user_id
           AND type = 'expense'
           AND MONTH(date) = MONTH(CURDATE())
           AND YEAR(date) = YEAR(CURDATE())"
    );
    $stmtExp->execute(['user_id' => $userId]);
    $summary['total_expenses'] = (float) ($stmtExp->fetch()['total_expenses'] ?? 0);

    // Example: wallets table with (user_id, balance)
    $stmtWallet = $pdo->prepare(
        "SELECT balance FROM wallets WHERE user_id = :user_id LIMIT 1"
    );
    $stmtWallet->execute(['user_id' => $userId]);
    $wallet = $stmtWallet->fetch();
    $summary['wallet_balance'] = $wallet ? (float) $wallet['balance'] : 0.0;
} catch (PDOException $e) {
    json_response(['success' => false, 'message' => 'Could not load summary.'], 500);
}

$message = sprintf(
    'This month, your total income is KES %.2f, total spending is KES %.2f, and your wallet balance is KES %.2f.',
    $summary['total_income'],
    $summary['total_expenses'],
    $summary['wallet_balance']
);

json_response([
    'success' => true,
    'message' => $message,
    'data'    => $summary,
]);


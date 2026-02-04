<?php
// src/api/transactions.php
// Add and list transactions, and update wallet balance.

declare(strict_types=1);

require_once __DIR__ . '/../../src/config.php';
require_once __DIR__ . '/../../src/auth.php';

if (!is_logged_in()) {
    json_response(['success' => false, 'message' => 'Not authenticated.'], 401);
}

$method = $_SERVER['REQUEST_METHOD'];
$action = $_GET['action'] ?? $_POST['action'] ?? 'list';
$userId = current_user_id();
$pdo    = get_db_connection();

if ($method === 'GET' && $action === 'list') {
    // List latest 20 transactions for this user.
    $stmt = $pdo->prepare(
        "SELECT id, amount, type, category, date, description, budget_id, created_at
         FROM transactions
         WHERE user_id = :user_id
         ORDER BY date DESC, created_at DESC
         LIMIT 20"
    );
    $stmt->execute(['user_id' => $userId]);
    $rows = $stmt->fetchAll();

    if (!$rows) {
        json_response([
            'success' => true,
            'message' => 'You have not recorded any transactions yet.',
            'data'    => [],
        ]);
    }

    json_response([
        'success' => true,
        'message' => 'Transactions loaded.',
        'data'    => $rows,
    ]);
}

if ($method === 'POST' && $action === 'create') {
    $amount      = (float)($_POST['amount'] ?? 0);
    $type        = $_POST['type'] ?? '';
    $category    = trim($_POST['category'] ?? '');
    $date        = $_POST['date'] ?? '';
    $description = trim($_POST['description'] ?? '');
    $budgetIdRaw = $_POST['budget_id'] ?? null;
    $budgetId    = $budgetIdRaw !== null && $budgetIdRaw !== '' ? (int)$budgetIdRaw : null;

    if ($amount <= 0 || !in_array($type, ['income', 'expense'], true) || $category === '' || $date === '') {
        json_response(['success' => false, 'message' => 'Please provide amount, type, category, and date.'], 400);
    }

    // Determine wallet balance change.
    $delta = $type === 'income' ? $amount : -$amount;

    try {
        $pdo->beginTransaction();

        $insert = $pdo->prepare(
            "INSERT INTO transactions (user_id, budget_id, amount, type, category, date, description, created_at)
             VALUES (:user_id, :budget_id, :amount, :type, :category, :date, :description, NOW())"
        );

        $insert->execute([
            'user_id'    => $userId,
            'budget_id'  => $budgetId,
            'amount'     => $amount,
            'type'       => $type,
            'category'   => $category,
            'date'       => $date,
            'description'=> $description,
        ]);

        // Update wallet balance atomically.
        $wallet = $pdo->prepare(
            "UPDATE wallets
             SET balance = balance + :delta,
                 last_updated = NOW()
             WHERE user_id = :user_id"
        );
        $wallet->execute([
            'delta'   => $delta,
            'user_id' => $userId,
        ]);

        $pdo->commit();
    } catch (PDOException $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        json_response(['success' => false, 'message' => 'Could not save transaction.'], 500);
    }

    json_response(['success' => true, 'message' => 'Transaction recorded successfully.']);
}

json_response(['success' => false, 'message' => 'Unsupported request.'], 400);


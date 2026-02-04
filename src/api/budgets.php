<?php
// src/api/budgets.php
// Create and list budgets + categories for the current user.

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
    // List active budgets for this user, including categories.
    $stmt = $pdo->prepare(
        "SELECT id, name, duration, total_allocated, start_date, end_date, status, created_at
         FROM budgets
         WHERE user_id = :user_id
         ORDER BY created_at DESC"
    );
    $stmt->execute(['user_id' => $userId]);
    $budgets = $stmt->fetchAll();

    if (!$budgets) {
        json_response([
            'success' => true,
            'message' => 'You have not created any budgets yet.',
            'data'    => [],
        ]);
    }

    // Attach categories for each budget (simple N+1, ok for small academic project).
    $catStmt = $pdo->prepare(
        "SELECT id, name, allocation
         FROM budget_categories
         WHERE budget_id = :budget_id"
    );
    foreach ($budgets as &$budget) {
        $catStmt->execute(['budget_id' => $budget['id']]);
        $budget['categories'] = $catStmt->fetchAll();
    }
    unset($budget);

    json_response([
        'success' => true,
        'message' => 'Budgets loaded.',
        'data'    => $budgets,
    ]);
}

if ($method === 'POST' && $action === 'create') {
    $name       = trim($_POST['name'] ?? '');
    $duration   = $_POST['duration'] ?? '';
    $startDate  = $_POST['start_date'] ?? null;
    $endDate    = $_POST['end_date'] ?? null;

    if ($name === '' || !in_array($duration, ['weekly', 'monthly'], true)) {
        json_response(['success' => false, 'message' => 'Please provide a budget name and a valid duration.'], 400);
    }

    // Collect up to 5 category rows (name_X, allocation_X).
    $categories = [];
    for ($i = 1; $i <= 5; $i++) {
        $cName = trim($_POST["category_name_$i"] ?? '');
        $cAlloc = trim($_POST["category_alloc_$i"] ?? '');
        if ($cName !== '' && $cAlloc !== '') {
            $amount = (float)$cAlloc;
            if ($amount < 0) {
                json_response(['success' => false, 'message' => 'Allocation amounts must be positive.'], 400);
            }
            $categories[] = ['name' => $cName, 'allocation' => $amount];
        }
    }

    if (empty($categories)) {
        json_response(['success' => false, 'message' => 'Please add at least one category with an amount.'], 400);
    }

    $totalAllocated = 0.0;
    foreach ($categories as $cat) {
        $totalAllocated += $cat['allocation'];
    }

    try {
        $pdo->beginTransaction();

        $insertBudget = $pdo->prepare(
            "INSERT INTO budgets (user_id, name, duration, total_allocated, start_date, end_date, status, created_at)
             VALUES (:user_id, :name, :duration, :total_allocated, :start_date, :end_date, 'active', NOW())"
        );

        $insertBudget->execute([
            'user_id'        => $userId,
            'name'           => $name,
            'duration'       => $duration,
            'total_allocated'=> $totalAllocated,
            'start_date'     => $startDate ?: null,
            'end_date'       => $endDate ?: null,
        ]);

        $budgetId = (int)$pdo->lastInsertId();

        $insertCat = $pdo->prepare(
            "INSERT INTO budget_categories (budget_id, name, allocation)
             VALUES (:budget_id, :name, :allocation)"
        );

        foreach ($categories as $cat) {
            $insertCat->execute([
                'budget_id' => $budgetId,
                'name'      => $cat['name'],
                'allocation'=> $cat['allocation'],
            ]);
        }

        $pdo->commit();
    } catch (PDOException $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        json_response(['success' => false, 'message' => 'Could not create budget.'], 500);
    }

    json_response(['success' => true, 'message' => 'Budget created successfully.']);
}

// If none of the routes matched:
json_response(['success' => false, 'message' => 'Unsupported request.'], 400);


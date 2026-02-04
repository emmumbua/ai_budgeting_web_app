<?php
// src/api/ai_advisor.php
// Connects PHP to the Python AI budgeting advisor.

declare(strict_types=1);

require_once __DIR__ . '/../../src/config.php';
require_once __DIR__ . '/../../src/auth.php';

if (!is_logged_in()) {
    json_response(['success' => false, 'message' => 'Not authenticated.'], 401);
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    json_response(['success' => false, 'message' => 'Invalid request method.'], 405);
}

$userId      = current_user_id();
$pdo         = get_db_connection();
$userMessage = trim($_POST['message'] ?? '');

if ($userMessage === '') {
    json_response(['success' => false, 'message' => 'Please type a question or request.'], 400);
}

// Build financial summary and category breakdown for recent period (last 90 days).
try {
    $summary = [
        'total_income'   => 0.0,
        'total_expenses' => 0.0,
        'wallet_balance' => 0.0,
    ];

    $stmtInc = $pdo->prepare(
        "SELECT COALESCE(SUM(amount), 0) AS total_income
         FROM transactions
         WHERE user_id = :user_id
           AND type = 'income'
           AND date >= DATE_SUB(CURDATE(), INTERVAL 90 DAY)"
    );
    $stmtInc->execute(['user_id' => $userId]);
    $summary['total_income'] = (float)($stmtInc->fetch()['total_income'] ?? 0);

    $stmtExp = $pdo->prepare(
        "SELECT COALESCE(SUM(amount), 0) AS total_expenses
         FROM transactions
         WHERE user_id = :user_id
           AND type = 'expense'
           AND date >= DATE_SUB(CURDATE(), INTERVAL 90 DAY)"
    );
    $stmtExp->execute(['user_id' => $userId]);
    $summary['total_expenses'] = (float)($stmtExp->fetch()['total_expenses'] ?? 0);

    $stmtWallet = $pdo->prepare(
        "SELECT balance FROM wallets WHERE user_id = :user_id LIMIT 1"
    );
    $stmtWallet->execute(['user_id' => $userId]);
    $wallet = $stmtWallet->fetch();
    $summary['wallet_balance'] = $wallet ? (float)$wallet['balance'] : 0.0;

    // Category breakdown.
    $stmtCat = $pdo->prepare(
        "SELECT category, COALESCE(SUM(amount), 0) AS total_spent
         FROM transactions
         WHERE user_id = :user_id
           AND type = 'expense'
           AND date >= DATE_SUB(CURDATE(), INTERVAL 90 DAY)
         GROUP BY category
         ORDER BY total_spent DESC"
    );
    $stmtCat->execute(['user_id' => $userId]);
    $categories = [];
    foreach ($stmtCat->fetchAll() as $row) {
        $categories[] = [
            'name'   => $row['category'],
            'amount' => (float)$row['total_spent'],
        ];
    }
} catch (PDOException $e) {
    json_response(['success' => false, 'message' => 'Could not prepare data for AI advisor.'], 500);
}

$payload = [
    'summary'    => $summary,
    'categories' => $categories,
    'question'   => $userMessage,
];

// Call the Python advisor script.
$pythonPath = 'python'; // Adjust to 'python3' if needed on your system.
$scriptPath = realpath(__DIR__ . '/../../ai_engine/advisor.py');

if ($scriptPath === false) {
    json_response(['success' => false, 'message' => 'AI engine script not found.'], 500);
}

$cmd = escapeshellcmd($pythonPath . ' ' . $scriptPath);

$descriptorspec = [
    0 => ['pipe', 'r'], // stdin
    1 => ['pipe', 'w'], // stdout
    2 => ['pipe', 'w'], // stderr
];

$process = proc_open($cmd, $descriptorspec, $pipes);

if (!is_resource($process)) {
    json_response(['success' => false, 'message' => 'Could not start AI engine.'], 500);
}

fwrite($pipes[0], json_encode($payload));
fclose($pipes[0]);

$rawOutput = stream_get_contents($pipes[1]);
fclose($pipes[1]);

$rawError = stream_get_contents($pipes[2]);
fclose($pipes[2]);

$exitCode = proc_close($process);

if ($exitCode !== 0 || !$rawOutput) {
    // Log error if needed; for now we just return a friendly message.
    json_response([
        'success' => false,
        'message' => 'The AI advisor is currently unavailable. Please try again later.',
    ], 500);
}

$ai = json_decode($rawOutput, true);
if (!is_array($ai)) {
    json_response([
        'success' => false,
        'message' => 'The AI response could not be understood.',
    ], 500);
}

$insights   = $ai['insights'] ?? [];
$adviceList = $ai['advice'] ?? [];
$confidence = isset($ai['confidence']) ? (float)$ai['confidence'] : null;

// Save conversation history.
$responseText = implode("\n", array_merge(
    ['Insights:'],
    array_map(fn($x) => '- ' . $x, $insights),
    ['',
     'Advice:'],
    array_map(fn($x) => '- ' . $x, $adviceList)
));

try {
    $insertConv = $pdo->prepare(
        "INSERT INTO ai_conversations (user_id, user_message, ai_response, intent, confidence, created_at)
         VALUES (:user_id, :user_message, :ai_response, :intent, :confidence, NOW())"
    );
    $insertConv->execute([
        'user_id'      => $userId,
        'user_message' => $userMessage,
        'ai_response'  => $responseText,
        'intent'       => null,
        'confidence'   => $confidence,
    ]);
} catch (PDOException $e) {
    // Do not fail the user if logging the conversation fails.
}

// Simple text reply for the frontend chat.
$friendlyText = $responseText;

json_response([
    'success'    => true,
    'message'    => 'AI advisor response ready.',
    'data'       => [
        'insights'   => $insights,
        'advice'     => $adviceList,
        'confidence' => $confidence,
        'text'       => $friendlyText,
    ],
]);


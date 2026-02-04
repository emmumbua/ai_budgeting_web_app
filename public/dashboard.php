<?php
declare(strict_types=1);

require_once __DIR__ . '/../src/config.php';
require_once __DIR__ . '/../src/auth.php';

require_login();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Dashboard - Faulu AI Budgeting</title>
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="stylesheet" href="/assets/css/styles.css">
</head>
<body>
<div class="layout">
    <div class="top-bar">
        <div>
            <h1 class="app-title">Faulu AI Budgeting</h1>
            <p>Welcome to your budgeting dashboard.</p>
        </div>
        <div>
            <a href="/public/ai_advisor.php" class="btn btn-primary" style="margin-bottom:0.5rem;">Open AI Advisor</a>
            <form action="/public/logout.php" method="post" style="display:inline;">
                <button type="submit" class="btn">Logout</button>
            </form>
        </div>
    </div>

    <div class="card">
        <h2 class="card-title">Quick Summary</h2>
        <p id="summary-text">Loading your financial summary...</p>
    </div>

    <div class="card">
        <h2 class="card-title">Next Steps</h2>
        <ul>
            <li>Create or review your current budget.</li>
            <li>Add your latest income and expenses.</li>
            <li>Ask the AI Advisor how you can save more.</li>
        </ul>
    </div>
</div>

<script src="/assets/js/dashboard.js"></script>
</body>
</html>


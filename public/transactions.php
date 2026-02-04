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
    <title>Transactions - Faulu AI Budgeting</title>
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="stylesheet" href="/assets/css/styles.css">
</head>
<body>
<div class="layout">
    <div class="top-bar">
        <div>
            <h1 class="app-title">Transactions</h1>
            <p>Record your income and expenses.</p>
        </div>
        <div>
            <a href="/public/dashboard.php" class="btn">Back to Dashboard</a>
        </div>
    </div>

    <div class="card">
        <h2 class="card-title">Add Transaction</h2>
        <form id="transaction-form">
            <div class="form-group">
                <label for="amount">Amount (KES)</label>
                <input type="number" step="0.01" min="0" id="amount" name="amount" required>
            </div>
            <div class="form-group">
                <label for="type">Type</label>
                <select id="type" name="type" required>
                    <option value="">Select type</option>
                    <option value="income">Income (money coming in)</option>
                    <option value="expense">Expense (money going out)</option>
                </select>
            </div>
            <div class="form-group">
                <label for="category">Category</label>
                <input type="text" id="category" name="category" required placeholder="e.g. Food, Transport, Rent">
            </div>
            <div class="form-group">
                <label for="date">Date</label>
                <input type="date" id="date" name="date" required>
            </div>
            <div class="form-group">
                <label for="description">Short Description (optional)</label>
                <input type="text" id="description" name="description" placeholder="e.g. Groceries at supermarket">
            </div>
            <div class="form-group">
                <label for="budget_id">Budget (optional)</label>
                <input type="number" id="budget_id" name="budget_id" placeholder="Enter budget ID if known">
            </div>
            <button type="submit" class="btn btn-primary">Save Transaction</button>
            <p id="transaction-message" class="form-message"></p>
        </form>
    </div>

    <div class="card">
        <h2 class="card-title">Recent Transactions</h2>
        <p id="transactions-empty" style="margin-bottom:0.5rem;">Loading transactions...</p>
        <table id="transactions-table" style="width:100%; border-collapse:collapse; display:none; font-size:0.9rem;">
            <thead>
            <tr>
                <th style="text-align:left; padding:0.25rem;">Date</th>
                <th style="text-align:left; padding:0.25rem;">Type</th>
                <th style="text-align:left; padding:0.25rem;">Category</th>
                <th style="text-align:left; padding:0.25rem;">Amount (KES)</th>
                <th style="text-align:left; padding:0.25rem;">Description</th>
            </tr>
            </thead>
            <tbody></tbody>
        </table>
    </div>
</div>

<script src="/assets/js/transactions.js"></script>
</body>
</html>


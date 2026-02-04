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
    <title>Budgets - Faulu AI Budgeting</title>
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="stylesheet" href="/assets/css/styles.css">
</head>
<body>
<div class="layout">
    <div class="top-bar">
        <div>
            <h1 class="app-title">Your Budgets</h1>
            <p>Create and view your weekly or monthly budgets.</p>
        </div>
        <div>
            <a href="/public/dashboard.php" class="btn">Back to Dashboard</a>
        </div>
    </div>

    <div class="card">
        <h2 class="card-title">Create New Budget</h2>
        <form id="budget-form">
            <div class="form-group">
                <label for="name">Budget Name</label>
                <input type="text" id="name" name="name" required placeholder="e.g. January Household Budget">
            </div>
            <div class="form-group">
                <label for="duration">Duration</label>
                <select id="duration" name="duration" required>
                    <option value="">Select duration</option>
                    <option value="weekly">Weekly</option>
                    <option value="monthly">Monthly</option>
                </select>
            </div>
            <div class="form-group">
                <label for="start_date">Start Date</label>
                <input type="date" id="start_date" name="start_date">
            </div>
            <div class="form-group">
                <label for="end_date">End Date</label>
                <input type="date" id="end_date" name="end_date">
            </div>

            <h3 class="card-title" style="margin-top:1rem;">Categories (up to 5)</h3>
            <?php for ($i = 1; $i <= 5; $i++): ?>
                <div class="form-group">
                    <label>Category <?php echo $i; ?> Name &amp; Allocation (KES)</label>
                    <div style="display:flex; gap:0.5rem;">
                        <input type="text" name="category_name_<?php echo $i; ?>" placeholder="e.g. Food">
                        <input type="number" step="0.01" min="0" name="category_alloc_<?php echo $i; ?>" placeholder="e.g. 5000">
                    </div>
                </div>
            <?php endfor; ?>

            <button type="submit" class="btn btn-primary">Save Budget</button>
            <p id="budget-message" class="form-message"></p>
        </form>
    </div>

    <div class="card">
        <h2 class="card-title">Your Budgets</h2>
        <p id="budgets-empty" style="margin-bottom:0.5rem;">Loading budgets...</p>
        <table id="budgets-table" style="width:100%; border-collapse:collapse; display:none; font-size:0.9rem;">
            <thead>
            <tr>
                <th style="text-align:left; padding:0.25rem;">Name</th>
                <th style="text-align:left; padding:0.25rem;">Duration</th>
                <th style="text-align:left; padding:0.25rem;">Allocated (KES)</th>
                <th style="text-align:left; padding:0.25rem;">Period</th>
                <th style="text-align:left; padding:0.25rem;">Status</th>
            </tr>
            </thead>
            <tbody></tbody>
        </table>
    </div>
</div>

<script src="/assets/js/budgets.js"></script>
</body>
</html>


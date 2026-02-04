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
    <title>AI Financial Advisor - Faulu AI Budgeting</title>
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="stylesheet" href="/assets/css/styles.css">
    <style>
        .chat-container {
            display: flex;
            flex-direction: column;
            gap: 0.75rem;
        }
        .chat-bubble {
            padding: 0.6rem 0.8rem;
            border-radius: 6px;
            max-width: 90%;
            font-size: 0.95rem;
            white-space: pre-wrap;
        }
        .chat-user {
            align-self: flex-end;
            background: #0ea5e9;
            color: #fff;
        }
        .chat-ai {
            align-self: flex-start;
            background: #e5f3ff;
            color: #1e293b;
        }
    </style>
</head>
<body>
<div class="layout">
    <div class="top-bar">
        <div>
            <h1 class="app-title">AI Financial Advisor</h1>
            <p>Ask questions about your spending and savings in simple language.</p>
        </div>
        <div>
            <a href="/public/dashboard.php" class="btn">Back to Dashboard</a>
        </div>
    </div>

    <div class="card" style="height:60vh; overflow-y:auto; margin-bottom:1rem;">
        <div id="chat" class="chat-container">
            <div class="chat-bubble chat-ai">
                Hello! I am your budgeting assistant. I will look at your income and expenses and give you
                simple suggestions. You can ask things like:
                <br><br>
                - How can I reduce my spending this month?<br>
                - Am I overspending on food?<br>
                - How much should I try to save?
            </div>
        </div>
    </div>

    <div class="card">
        <form id="ai-form">
            <div class="form-group">
                <label for="message">Your question or request</label>
                <input type="text" id="message" name="message" required placeholder="Type your question here in simple English...">
            </div>
            <button type="submit" class="btn btn-primary">Ask Advisor</button>
            <p id="ai-message" class="form-message"></p>
        </form>
    </div>
</div>

<script src="/assets/js/ai_advisor.js"></script>
</body>
</html>


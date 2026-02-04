AI Budgeting Web Application for Faulu Microfinance Bank
========================================================

This is an academic final year project: an **AI-powered budgeting web application** designed for low-income individuals and small business owners in Kenya, focusing on simplicity, education, and financial awareness.

### Technology Stack

- **Frontend**: HTML5, CSS3, Vanilla JavaScript (Fetch API)
- **Backend**: PHP 8.3 (three-tier architecture, JSON APIs)
- **Database**: MySQL 8+
- **AI Engine**: Python (rule-based advisor, optional ML with scikit-learn)

### High-Level Features

- User registration and login (hashed passwords, session-based auth)
- Budget creation (weekly/monthly) and category allocations
- Recording income and expense transactions
- Wallet balance and savings outcome tracking
- Analytics dashboard (summaries and charts)
- AI Financial Advisor chatbot for spending insights and simple forecasts

### Project Structure (planned)

- `public/`
  - Entry point pages (login, register, dashboard, budgets, AI advisor)
- `src/`
  - `config.php` – database connection and common settings
  - `auth.php` – authentication helpers (login checks, role checks)
  - `api/` – JSON endpoints for frontend (login, budgets, transactions, AI, reports)
  - `models/` – simple PHP classes wrapping database access
- `assets/`
  - `css/` – global styles and component styles
  - `js/` – page-specific JavaScript using Fetch API
- `ai_engine/`
  - `advisor.py` – Python AI budgeting advisor module
  - `requirements.txt` – Python dependencies

> Note: The **MySQL database and tables are assumed to be pre-created** according to the project specification (`users`, `budgets`, `budget_categories`, `transactions`, `wallets`, `ai_conversations`, `reports`). The PHP layer will integrate with this existing schema without altering it.

### Getting Started (high level)

1. Configure Apache / PHP to serve the `public/` directory as the document root.
2. Update `src/config.php` with your MySQL connection settings.
3. Create a Python virtual environment, install packages from `ai_engine/requirements.txt`, and ensure `python` is available on the server PATH.
4. Access `public/register.php` to create a user, then log in via `public/login.php`.
5. Use the dashboard to manage budgets, record transactions, and open the AI Advisor page.

More detailed documentation (SRS, SDS, user manual, and test cases) can be written based on this structure and implementation.


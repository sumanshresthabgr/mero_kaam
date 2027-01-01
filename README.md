# MeroKaam — Payroll & Wage Tracker

A lightweight PHP + MySQL wage statement and shift-tracking web app with authentication, security-question password recovery, leave-day tracking, month-end projections, and print/PDF export.

- **Live Demo (InfinityFree):** [https://merokaam.infinityfree.me/](https://merokaam.infinityfree.me/)

## Dashboard Preview


```text
![MeroKaam Dashboard](docs/dashboard.png)
```

## Features

- Session-based authentication (`login.php`, `register.php`, `logout.php`) and security-question password recovery (`forgot_password.php`) with `password_hash()` / `password_verify()` and CSRF tokens.
- Daily wage record CRUD (`work_date`, `start_time`, `end_time`, `hourly_rate`) with overnight-shift hour calculation and `₩` formatting.
- KPI cards for total hours, total earned, average hourly rate, unentered days, session-based leave/off days, and expected month-end ranges.
- Print-ready stylesheet (`window.print()`) for PDF/statement exports.
- Environment auto-detection in `db.php` for local XAMPP and InfinityFree MySQL.

## Folder Directory

```text
merokaam/
├── docs/
│   └── dashboard.png        # Dashboard screenshot for README
├── db.php                   # Local XAMPP / InfinityFree DB connection
├── index.php                # Main wage dashboard, CRUD, KPIs & print view
├── layout.php               # Shared layout placeholder
├── login.php                # Sign-in page
├── logout.php               # Session cleanup & redirect
├── register.php             # Account creation + security question setup
├── forgot_password.php      # Security question lookup & password reset
└── README.md                # Project documentation
```

## Example Workflow

```text
1. Open [https://merokaam.infinityfree.me/register.php](https://merokaam.infinityfree.me/register.php) and create an account with a recovery question.
2. Sign in at [https://merokaam.infinityfree.me/login.php](https://merokaam.infinityfree.me/login.php).
3. On the dashboard (index.php):
   - Add Record: Date 2026-12-01, Rate 11000, Start 09:00, End 17:00 -> 8 hrs (₩88,000).
   - Leave / Off Days: Enter comma-separated day numbers (e.g., 12, 18, 25) and click Save Leave.
   - Filter / Export: Switch Month and Year, then click Save as PDF / Print.
```

## Database Schema (MySQL)

```sql
CREATE TABLE users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    username VARCHAR(100) NOT NULL UNIQUE,
    password VARCHAR(255) NOT NULL,
    secret_question VARCHAR(255) NOT NULL,
    secret_answer VARCHAR(255) NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE records (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    work_date DATE NOT NULL,
    start_time VARCHAR(10) NOT NULL,
    end_time VARCHAR(10) NOT NULL,
    hours_worked DECIMAL(6,2) NOT NULL,
    hourly_rate DECIMAL(12,2) NOT NULL,
    total_wage DECIMAL(14,2) NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_user_date (user_id, work_date),
    CONSTRAINT fk_records_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
);
```

## Local & InfinityFree Setup

```text
Local (XAMPP):
1. Place the project inside htdocs/merokaam/.
2. Start Apache and MySQL, create the wage_tracker database, and run the SQL schema above.
3. Visit http://localhost/merokaam/.

InfinityFree:
1. Upload the PHP files to htdocs/ via File Manager or FTP.
2. Create the MySQL database in the InfinityFree control panel and import the tables.
3. Confirm the host, username, password, and database name in db.php.
```

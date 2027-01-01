# MeroKaam — Payroll & Wage Tracker

<p align="left">
  <a href="https://merokaam.infinityfree.me/">
    <img src="https://img.shields.io/badge/Live%20Demo-InfinityFree-7c3aed?style=for-the-badge&logo=googlechrome&logoColor=white" alt="Live Demo" />
  </a>
  <a href="https://merokaam.infinityfree.me/login.php">
    <img src="https://img.shields.io/badge/Sign%20In-login.php-0ea5e9?style=for-the-badge&logo=keycdn&logoColor=white" alt="Sign In" />
  </a>
  <a href="https://merokaam.infinityfree.me/register.php">
    <img src="https://img.shields.io/badge/Create%20Account-register.php-10b981?style=for-the-badge&logo=userplus&logoColor=white" alt="Register" />
  </a>
  <a href="mailto:your-email@example.com?subject=MeroKaam%20Support">
    <img src="https://img.shields.io/badge/Mail%20Me-Need%20Help%3F-ef4444?style=for-the-badge&logo=gmail&logoColor=white" alt="Mail Me" />
  </a>
</p>

[![Views](https://komarev.com/ghpvc/?username=YOUR_GITHUB_USERNAME&repo=merokaam&label=Views&color=8c52ff)](https://github.com/YOUR_GITHUB_USERNAME/merokaam)
[![Repo Visits](https://img.shields.io/badge/dynamic/json?color=06b6d4&label=Repo%20Visits&query=%24.count&url=https%3A%2F%2Fapi.countapi.xyz%2Fhit%2FYOUR_GITHUB_USERNAME-merokaam%2Fvisits)](https://github.com/YOUR_GITHUB_USERNAME/merokaam)
[![Downloads](https://img.shields.io/github/downloads/YOUR_GITHUB_USERNAME/merokaam/total?color=a3e635&label=Downloads)](https://github.com/YOUR_GITHUB_USERNAME/merokaam/releases)

A lightweight PHP + MySQL wage statement and shift-tracking web app with authentication, security-question password recovery, leave-day tracking, month-end projections, and print/PDF export[cite: 1, 2, 3, 5, 6, 7].

## Dashboard Preview

![MeroKaam Dashboard](docs/dashboard.png)[cite: 8, 9]

## Features

- **Authentication & Recovery:** Session-based login (`login.php`), registration (`register.php`), logout (`logout.php`), and security-question password reset (`forgot_password.php`) with `password_hash()` / `password_verify()` and CSRF tokens[cite: 2, 3, 4, 5, 6, 7].
- **Daily Wage CRUD:** Add and manage `work_date`, `start_time`, `end_time`, and `hourly_rate` with overnight-shift hour calculation and `₩` formatting[cite: 3].
- **KPIs & Projections:** Total hours, total earned, average hourly rate, unentered days, session-based leave/off days, and expected month-end ranges[cite: 3].
- **Print / PDF Statements:** Print-ready stylesheet (`window.print()`) for PDF/statement exports[cite: 3].
- **Environment Auto-Detection:** `db.php` switches between local XAMPP and InfinityFree MySQL[cite: 1].

## Folder Directory

```text
merokaam/
├── docs/
│   ├── dashboard.png            # Dashboard screenshot for README
│   ├── infinityfree-steps.png   # InfinityFree 3-step setup diagram
│   └── env-switch.png           # XAMPP vs InfinityFree db.php diagram
├── db.php                       # Local XAMPP / InfinityFree DB connection
├── index.php                    # Main wage dashboard, CRUD, KPIs & print view
├── layout.php                   # Shared layout placeholder
├── login.php                    # Sign-in page
├── logout.php                   # Session cleanup & redirect
├── register.php                 # Account creation + security question setup
├── forgot_password.php          # Security question lookup & password reset
└── README.md                    # Project documentation
```

## Example Workflow

```text
1. Click Create Account ([https://merokaam.infinityfree.me/register.php](https://merokaam.infinityfree.me/register.php)) and set a recovery question.
2. Click Sign In ([https://merokaam.infinityfree.me/login.php](https://merokaam.infinityfree.me/login.php)).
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

## How to Host on InfinityFree

![InfinityFree Setup Steps](docs/infinityfree-steps.png)[cite: 10]

1. **Create Account & Subdomain:** Sign up on InfinityFree and claim your domain/subdomain (e.g., `merokaam.infinityfree.me`).
2. **Create MySQL Database:** In the client area / VistaPanel, open **MySQL Databases**, create a database, and copy the **Hostname**, **Username**, **Password**, and **Database Name**.
3. **Import Tables:** Open **phpMyAdmin** for that database and run the SQL schema above (`users` and `records`).
4. **Configure `db.php`:** Populate the online `else` branch (`$host`, `$user`, `$pass`, `$dbname`) while keeping local XAMPP settings in the `if ($isLocal)` branch[cite: 1].
5. **Upload Files:** Open **File Manager** (or connect via FTP) and upload `db.php`, `index.php`, `login.php`, `logout.php`, `register.php`, `forgot_password.php`, and `layout.php` into `htdocs/`[cite: 1, 2, 3, 4, 5, 6, 7].
6. **Verify:** Visit your live URL, register an account, and test login, shift saving, and printing[cite: 3, 5, 7].

## Local vs. InfinityFree Environment Switch

![Local vs InfinityFree Environment Switch](docs/env-switch.png)[cite: 11]

```text
Local (XAMPP):
1. Place the project inside htdocs/merokaam/.
2. Start Apache and MySQL, create wage_tracker, and run the SQL schema.
3. Open http://localhost/merokaam/.
```

## Help & Support

<p align="left">
  <a href="mailto:your-sumansumanstha69@gmail.com?subject=MeroKaam%20Support%20Request">
    <img src="https://img.shields.io/badge/Email%20Developer-Send%20Message-2563eb?style=for-the-badge&logo=maildotru&logoColor=white" alt="Email Developer" />
  </a>
</p>

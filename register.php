<?php
session_start();
require_once __DIR__ . '/db.php';

header('X-Frame-Options: SAMEORIGIN');
header('X-Content-Type-Options: nosniff');
header('Referrer-Policy: strict-origin-when-cross-origin');

if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}
$csrf_token = $_SESSION['csrf_token'];

$message = "";
$message_type = "";

if (isset($_POST['register'])) {
    $posted_csrf = $_POST['csrf_token'] ?? '';
    if (!is_string($posted_csrf) || !hash_equals($csrf_token, $posted_csrf)) {
        http_response_code(403);
        $message = "Invalid request token. Please refresh and try again.";
        $message_type = "error";
    } else {
        $user = trim((string)($_POST['username'] ?? ''));
        $raw_pass = (string)($_POST['password'] ?? '');
        $question = trim((string)($_POST['secret_question'] ?? ''));
        $raw_answer = strtolower(trim((string)($_POST['secret_answer'] ?? '')));

        if ($user === '' || $raw_pass === '' || $question === '' || $raw_answer === '') {
            $message = "Please fill out all required fields.";
            $message_type = "error";
        } else {
            $check = $conn->prepare("SELECT id FROM users WHERE username = ? LIMIT 1");
            $check->bind_param("s", $user);
            $check->execute();
            $exists = $check->get_result()->num_rows > 0;
            $check->close();

            if ($exists) {
                $message = "Username already taken!";
                $message_type = "error";
            } else {
                $pass = password_hash($raw_pass, PASSWORD_DEFAULT);
                $answer_hash = password_hash($raw_answer, PASSWORD_DEFAULT);

                $stmt = $conn->prepare("INSERT INTO users (username, password, secret_question, secret_answer) VALUES (?, ?, ?, ?)");
                $stmt->bind_param("ssss", $user, $pass, $question, $answer_hash);

                if ($stmt->execute()) {
                    $message = "Account created successfully!";
                    $message_type = "success";
                } else {
                    $message = "Registration failed. Please try again.";
                    $message_type = "error";
                }
                $stmt->close();
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Create Account — Neon Lime</title>
    <style>
        :root {
            --bg:
                radial-gradient(circle at 85% 12%, rgba(255, 46, 147, 0.24) 0%, transparent 46%),
                radial-gradient(circle at 12% 88%, rgba(163, 230, 53, 0.18) 0%, transparent 48%),
                linear-gradient(160deg, #12091d 0%, #090b14 58%, #0d1312 100%);
            --card-bg: rgba(18, 15, 31, 0.9);
            --card-border: rgba(255, 46, 147, 0.34);
            --card-shadow: 0 24px 60px rgba(0, 0, 0, 0.72), 0 0 32px rgba(255, 46, 147, 0.14);
            --text: #f8fafc;
            --muted: #a1a1aa;
            --input-bg: rgba(10, 10, 20, 0.92);
            --input-border: rgba(244, 114, 182, 0.24);
            --input-focus: #a3e635;
            --accent: linear-gradient(135deg, #ff2e93 0%, #a3e635 100%);
            --accent-text: #090b14;
            --recovery-bg: rgba(255, 46, 147, 0.08);
            --recovery-border: #a3e635;
            --error-bg: rgba(244, 63, 94, 0.16);
            --error-border: rgba(251, 113, 133, 0.4);
            --error-text: #fda4af;
            --success-bg: rgba(163, 230, 53, 0.14);
            --success-border: rgba(163, 230, 53, 0.45);
            --success-text: #d9f99d;
        }

        * { box-sizing: border-box; }

        body {
            font-family: 'Poppins', 'Inter', system-ui, sans-serif;
            background: var(--bg);
            color: var(--text);
            display: flex;
            justify-content: center;
            align-items: center;
            min-height: 100vh;
            margin: 0;
            padding: 20px;
        }

        body::before {
            content: "";
            position: fixed;
            inset: 0;
            background-image:
                linear-gradient(rgba(255, 46, 147, 0.05) 1px, transparent 1px),
                linear-gradient(90deg, rgba(163, 230, 53, 0.045) 1px, transparent 1px);
            background-size: 38px 38px;
            pointer-events: none;
        }

        .card {
            position: relative;
            z-index: 1;
            background: var(--card-bg);
            backdrop-filter: blur(14px);
            border: 1px solid var(--card-border);
            padding: 32px 28px;
            border-radius: 18px;
            box-shadow: var(--card-shadow);
            width: 100%;
            max-width: 410px;
        }

        h2 {
            margin: 0 0 4px;
            font-size: 24px;
            letter-spacing: -0.02em;
        }

        .subtitle {
            margin: 0 0 18px;
            font-size: 13px;
            color: var(--muted);
        }

        label {
            display: block;
            margin-bottom: 6px;
            font-weight: 600;
            font-size: 12.5px;
            color: #e2e8f0;
            margin-top: 14px;
        }

        input, select {
            width: 100%;
            padding: 12px 14px;
            background: var(--input-bg);
            color: var(--text);
            border: 1px solid var(--input-border);
            border-radius: 10px;
            font-size: 14px;
            transition: border-color 0.2s ease, box-shadow 0.2s ease;
        }

        input:focus, select:focus {
            outline: none;
            border-color: var(--input-focus);
            box-shadow: 0 0 0 3px rgba(163, 230, 53, 0.2);
        }

        .recovery-box {
            background: var(--recovery-bg);
            padding: 14px 16px;
            border-radius: 12px;
            margin-top: 20px;
            border-left: 4px solid var(--recovery-border);
            border-top: 1px solid rgba(255, 46, 147, 0.2);
            border-right: 1px solid rgba(255, 46, 147, 0.2);
            border-bottom: 1px solid rgba(255, 46, 147, 0.2);
        }

        .recovery-title {
            margin: 0 0 4px;
            font-weight: 700;
            font-size: 13px;
            color: #bef264;
        }

        .note {
            font-size: 12px;
            color: var(--muted);
            margin: 8px 0 0;
            line-height: 1.45;
        }

        button.submit-btn {
            width: 100%;
            padding: 13px;
            background: var(--accent);
            color: var(--accent-text);
            border: none;
            border-radius: 10px;
            cursor: pointer;
            font-weight: 700;
            margin-top: 22px;
            font-size: 15px;
            box-shadow: 0 10px 26px rgba(255, 46, 147, 0.22);
            transition: filter 0.2s ease, transform 0.1s ease;
        }

        button.submit-btn:hover { filter: brightness(1.07); }
        button.submit-btn:active { transform: scale(0.99); }

        .msg {
            padding: 10px 12px;
            border-radius: 10px;
            font-size: 13.5px;
            margin: 0 0 14px;
            border: 1px solid transparent;
        }

        .msg.error {
            background: var(--error-bg);
            border-color: var(--error-border);
            color: var(--error-text);
        }

        .msg.success {
            background: var(--success-bg);
            border-color: var(--success-border);
            color: var(--success-text);
        }

        .msg a {
            color: #a3e635;
            font-weight: 600;
        }

        .footer-link {
            text-align: center;
            font-size: 13.5px;
            margin-top: 18px;
        }

        .footer-link a {
            color: #f472b6;
            text-decoration: none;
            font-weight: 500;
        }

        .footer-link a:hover { text-decoration: underline; }
    </style>
</head>
<body>
    <div class="card">
        <h2>Create Account</h2>
        <p class="subtitle">Acid Lime &amp; Magenta Neon workspace</p>

        <?php if ($message !== ''): ?>
            <div class="msg <?php echo htmlspecialchars($message_type); ?>">
                <?php echo htmlspecialchars($message); ?>
                <?php if ($message_type === 'success'): ?>
                    <a href="login.php">Login here</a>
                <?php endif; ?>
            </div>
        <?php endif; ?>

        <form method="POST" autocomplete="off">
            <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($csrf_token); ?>">

            <label>Username</label>
            <input type="text" name="username" required placeholder="Choose a username" autocomplete="username">

            <label>Password</label>
            <input type="password" name="password" required placeholder="Choose a password" autocomplete="new-password">

            <div class="recovery-box">
                <p class="recovery-title">Password Recovery Settings</p>

                <label>Security Question</label>
                <select name="secret_question" required>
                    <option value="" disabled selected>Select a question...</option>
                    <option value="What was the name of your first pet?">What was the name of your first pet?</option>
                    <option value="What is your mother's maiden name?">What is your mother's maiden name?</option>
                    <option value="What was the name of your elementary school?">What was the name of your elementary school?</option>
                    <option value="What is your favorite food?">What is your favorite food?</option>
                </select>

                <label>Your Answer</label>
                <input type="text" name="secret_answer" required placeholder="Answer is required for reset">
                <p class="note">This answer will be used if you ever forget your password.</p>
            </div>

            <button type="submit" name="register" class="submit-btn">Create My Account</button>
        </form>

        <p class="footer-link">
            <a href="login.php">Already have an account? Login</a>
        </p>
    </div>
</body>
</html>
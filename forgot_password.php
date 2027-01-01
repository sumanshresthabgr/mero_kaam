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
$username_input = trim((string)($_POST['username'] ?? ''));
$secret_question = "";
$question_loaded = false;

function fetch_secret_question(mysqli $conn, string $username): ?string {
    $stmt = $conn->prepare("SELECT secret_question FROM users WHERE username = ? LIMIT 1");
    if (!$stmt) {
        return null;
    }
    $stmt->bind_param("s", $username);
    $stmt->execute();
    $row = $stmt->get_result()->fetch_assoc();
    $stmt->close();

    if (!$row) {
        return null;
    }
    $q = trim((string)($row['secret_question'] ?? ''));
    return $q !== '' ? $q : null;
}

if (isset($_POST['lookup_question'])) {
    $posted_csrf = $_POST['csrf_token'] ?? '';
    if (!is_string($posted_csrf) || !hash_equals($csrf_token, $posted_csrf)) {
        http_response_code(403);
        $message = "Invalid request token. Please refresh and try again.";
        $message_type = "error";
    } elseif ($username_input === '') {
        $message = "Please enter your username first.";
        $message_type = "error";
    } else {
        $found_question = fetch_secret_question($conn, $username_input);
        if ($found_question !== null) {
            $secret_question = $found_question;
            $question_loaded = true;
        } else {
            $message = "No recovery question found for that username.";
            $message_type = "error";
        }
    }
}

if (isset($_POST['reset_password'])) {
    $posted_csrf = $_POST['csrf_token'] ?? '';
    if (!is_string($posted_csrf) || !hash_equals($csrf_token, $posted_csrf)) {
        http_response_code(403);
        $message = "Invalid request token. Please refresh and try again.";
        $message_type = "error";
    } else {
        $answer = strtolower(trim((string)($_POST['answer'] ?? '')));
        $raw_new_pass = (string)($_POST['new_password'] ?? '');

        if ($username_input === '' || $answer === '' || $raw_new_pass === '') {
            $message = "Please fill out all required fields.";
            $message_type = "error";
            $found_question = $username_input !== '' ? fetch_secret_question($conn, $username_input) : null;
            if ($found_question !== null) {
                $secret_question = $found_question;
                $question_loaded = true;
            }
        } else {
            $stmt = $conn->prepare("SELECT id, secret_question, secret_answer FROM users WHERE username = ? LIMIT 1");
            $stmt->bind_param("s", $username_input);
            $stmt->execute();
            $user = $stmt->get_result()->fetch_assoc();
            $stmt->close();

            if ($user) {
                $q = trim((string)($user['secret_question'] ?? ''));
                if ($q !== '') {
                    $secret_question = $q;
                    $question_loaded = true;
                }
            }

            $stored_answer = (string)($user['secret_answer'] ?? '');
            $is_hashed = str_starts_with($stored_answer, '$2y$') || str_starts_with($stored_answer, '$argon2');
            $answer_valid = $user && (
                ($is_hashed && password_verify($answer, $stored_answer)) ||
                (!$is_hashed && $stored_answer !== '' && hash_equals(strtolower(trim($stored_answer)), $answer))
            );

            if ($answer_valid) {
                $new_pass = password_hash($raw_new_pass, PASSWORD_DEFAULT);
                $user_id = (int)$user['id'];

                if (!$is_hashed) {
                    $upgraded_answer = password_hash($answer, PASSWORD_DEFAULT);
                    $upd = $conn->prepare("UPDATE users SET password = ?, secret_answer = ? WHERE id = ?");
                    $upd->bind_param("ssi", $new_pass, $upgraded_answer, $user_id);
                } else {
                    $upd = $conn->prepare("UPDATE users SET password = ? WHERE id = ?");
                    $upd->bind_param("si", $new_pass, $user_id);
                }

                if ($upd->execute()) {
                    $message = "Password updated successfully!";
                    $message_type = "success";
                    $question_loaded = false;
                    $secret_question = "";
                } else {
                    $message = "Could not update password. Please try again.";
                    $message_type = "error";
                }
                $upd->close();
            } else {
                $message = "Incorrect username or answer.";
                $message_type = "error";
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
    <title>Reset Password — Neon Lime</title>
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
            --question-bg: rgba(163, 230, 53, 0.09);
            --question-border: rgba(163, 230, 53, 0.42);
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
            max-width: 400px;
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
            font-size: 12.5px;
            font-weight: 600;
            color: #e2e8f0;
            margin-top: 12px;
        }

        input {
            width: 100%;
            padding: 12px 14px;
            margin: 6px 0 8px;
            background: var(--input-bg);
            color: var(--text);
            border: 1px solid var(--input-border);
            border-radius: 10px;
            font-size: 14px;
            transition: border-color 0.2s ease, box-shadow 0.2s ease;
        }

        input:focus {
            outline: none;
            border-color: var(--input-focus);
            box-shadow: 0 0 0 3px rgba(163, 230, 53, 0.2);
        }

        .row-lookup {
            display: flex;
            gap: 8px;
            align-items: center;
            margin: 6px 0 8px;
        }

        .row-lookup input {
            margin: 0;
            flex: 1;
        }

        button.lookup-btn {
            padding: 12px 14px;
            background: rgba(255, 46, 147, 0.16);
            color: #f9a8d4;
            border: 1px solid rgba(255, 46, 147, 0.45);
            border-radius: 10px;
            cursor: pointer;
            font-weight: 700;
            font-size: 13px;
            white-space: nowrap;
            transition: background 0.2s ease, color 0.2s ease;
        }

        button.lookup-btn:hover {
            background: rgba(255, 46, 147, 0.28);
            color: #ffffff;
        }

        .question-box {
            margin: 12px 0 4px;
            padding: 12px 14px;
            border-radius: 12px;
            background: var(--question-bg);
            border: 1px solid var(--question-border);
            border-left: 4px solid #a3e635;
        }

        .question-label {
            font-size: 11px;
            text-transform: uppercase;
            letter-spacing: 0.06em;
            color: #bef264;
            font-weight: 700;
            margin: 0 0 4px;
        }

        .question-text {
            font-size: 14px;
            font-weight: 600;
            color: #f8fafc;
            margin: 0;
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
            margin-top: 16px;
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
        <h2>Reset Password</h2>
        <p class="subtitle">Look up your security question, then set a new password</p>

        <?php if ($message !== ''): ?>
            <div class="msg <?php echo htmlspecialchars($message_type); ?>">
                <?php echo htmlspecialchars($message); ?>
                <?php if ($message_type === 'success'): ?>
                    <a href="login.php">Login now</a>
                <?php endif; ?>
            </div>
        <?php endif; ?>

        <form method="POST" autocomplete="off">
            <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($csrf_token); ?>">

            <label>Username</label>
            <div class="row-lookup">
                <input type="text" name="username" value="<?php echo htmlspecialchars($username_input); ?>" required placeholder="Enter your username" autocomplete="username">
                <button type="submit" name="lookup_question" class="lookup-btn" formnovalidate>Find Question</button>
            </div>

            <?php if ($question_loaded && $secret_question !== ''): ?>
                <div class="question-box">
                    <p class="question-label">Saved Security Question</p>
                    <p class="question-text"><?php echo htmlspecialchars($secret_question); ?></p>
                </div>
            <?php endif; ?>

            <label>Security Answer</label>
            <input type="text" name="answer" required placeholder="Your secret answer">

            <label>New Password</label>
            <input type="password" name="new_password" required placeholder="Enter new password" autocomplete="new-password">

            <button type="submit" name="reset_password" class="submit-btn">Save New Password</button>
        </form>

        <p class="footer-link"><a href="login.php">Back to Login</a></p>
    </div>
</body>
</html>
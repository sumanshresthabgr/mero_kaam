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

// Login Logic
if (isset($_POST['login'])) {
    $posted_csrf = $_POST['csrf_token'] ?? '';
    if (!is_string($posted_csrf) || !hash_equals($csrf_token, $posted_csrf)) {
        http_response_code(403);
        $error = "Invalid request token. Please refresh and try again.";
    } else {
        $user = trim($_POST['username'] ?? '');
        $pass = $_POST['password'] ?? '';

        $stmt = $conn->prepare("SELECT id, username, password FROM users WHERE username = ? LIMIT 1");
        $stmt->bind_param("s", $user);
        $stmt->execute();
        $userData = $stmt->get_result()->fetch_assoc();
        $stmt->close();

        if ($userData && password_verify($pass, $userData['password'])) {
            session_regenerate_id(true);
            $_SESSION['user_id']  = (int)$userData['id'];
            $_SESSION['username'] = $userData['username'];
            header("Location: index.php");
            exit();
        } else {
            $error = "Invalid Username or Password";
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login — Neon</title>
    <style>
        :root {
            --bg: radial-gradient(circle at 20% 15%, #1d1440 0%, #090c16 55%, #061826 100%);
            --card-bg: rgba(15, 20, 36, 0.88);
            --card-border: rgba(56, 189, 248, 0.32);
            --card-shadow: 0 24px 60px rgba(0, 0, 0, 0.65), 0 0 28px rgba(140, 82, 255, 0.16);
            --text: #f1f5f9;
            --muted: #94a3b8;
            --input-bg: rgba(9, 13, 24, 0.92);
            --input-border: rgba(148, 163, 184, 0.25);
            --input-focus: #38bdf8;
            --accent: linear-gradient(135deg, #8c52ff 0%, #06b6d4 100%);
            --accent-text: #ffffff;
            --error-bg: rgba(239, 68, 68, 0.14);
            --error-border: rgba(248, 113, 113, 0.35);
            --error-text: #fca5a5;
        }

        * { box-sizing: border-box; }

        body {
            font-family: 'Inter', system-ui, -apple-system, sans-serif;
            display: flex;
            justify-content: center;
            align-items: center;
            min-height: 100vh;
            background: var(--bg);
            color: var(--text);
            margin: 0;
            padding: 18px;
        }

        body::before {
            content: "";
            position: fixed;
            inset: 0;
            background-image:
                linear-gradient(rgba(56, 189, 248, 0.05) 1px, transparent 1px),
                linear-gradient(90deg, rgba(140, 82, 255, 0.05) 1px, transparent 1px);
            background-size: 44px 44px;
            pointer-events: none;
        }

        .card {
            position: relative;
            z-index: 1;
            background: var(--card-bg);
            backdrop-filter: blur(14px);
            border: 1px solid var(--card-border);
            padding: 36px 32px;
            border-radius: 18px;
            box-shadow: var(--card-shadow);
            width: 100%;
            max-width: 360px;
        }

        h2 {
            margin: 0 0 6px;
            text-align: center;
            font-size: 24px;
            letter-spacing: -0.02em;
        }

        .subtitle {
            margin: 0 0 22px;
            text-align: center;
            font-size: 13px;
            color: var(--muted);
        }

        input {
            display: block;
            width: 100%;
            padding: 12px 14px;
            margin-bottom: 14px;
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
            box-shadow: 0 0 0 3px rgba(56, 189, 248, 0.2);
        }

        button.submit-btn {
            width: 100%;
            padding: 12px;
            background: var(--accent);
            color: var(--accent-text);
            border: none;
            border-radius: 10px;
            cursor: pointer;
            font-size: 15px;
            font-weight: 600;
            box-shadow: 0 8px 24px rgba(6, 182, 212, 0.22);
            transition: filter 0.2s ease, transform 0.1s ease;
        }

        button.submit-btn:hover { filter: brightness(1.08); }
        button.submit-btn:active { transform: scale(0.99); }

        .error-msg {
            color: var(--error-text);
            background: var(--error-bg);
            border: 1px solid var(--error-border);
            padding: 10px 12px;
            border-radius: 10px;
            text-align: center;
            font-size: 13px;
            margin: 0 0 16px;
        }

        .links {
            margin-top: 18px;
            text-align: center;
            font-size: 13.5px;
            color: var(--muted);
        }

        .links p { margin: 7px 0; }

        .links a {
            color: var(--input-focus);
            text-decoration: none;
            font-weight: 500;
        }

        .links a:hover { text-decoration: underline; }
    </style>
</head>
<body>
    <div class="card">
        <h2>Welcome back</h2>
        <p class="subtitle">Sign in to your payroll workspace</p>

        <?php if (isset($error)): ?>
            <p class="error-msg"><?php echo htmlspecialchars($error); ?></p>
        <?php endif; ?>

        <form method="POST">
            <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($csrf_token); ?>">
            <input type="text" name="username" placeholder="Username" required autocomplete="username">
            <input type="password" name="password" placeholder="Password" required autocomplete="current-password">
            <button type="submit" name="login" class="submit-btn">Login</button>
        </form>

        <div class="links">
            <p><a href="register.php">Create Account</a></p>
            <p><a href="forgot_password.php">Forgot Password?</a></p>
        </div>
    </div>
</body>
</html>
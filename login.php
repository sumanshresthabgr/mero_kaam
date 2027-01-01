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

$oauth_error = $_SESSION['oauth_error'] ?? '';
unset($_SESSION['oauth_error']);

// Login Logic
if (isset($_POST['login'])) {
    $posted_csrf = $_POST['csrf_token'] ?? '';
    if (!is_string($posted_csrf) || !hash_equals($csrf_token, $posted_csrf)) {
        http_response_code(403);
        $error = "Invalid request token. Please refresh and try again.";
    } else {
        $user = trim((string)($_POST['username'] ?? ''));
        $pass = (string)($_POST['password'] ?? '');

        $stmt = $conn->prepare("SELECT id, username, password FROM users WHERE username = ? LIMIT 1");
        $stmt->bind_param("s", $user);
        $stmt->execute();
        $userData = $stmt->get_result()->fetch_assoc();
        $stmt->close();

        if ($userData && !empty($userData['password']) && password_verify($pass, $userData['password'])) {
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
<html>
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login</title>
    <style>
        body {
            font-family: sans-serif;
            display: flex;
            justify-content: center;
            align-items: center;
            min-height: 100vh;
            background: #f4f7f6;
            margin: 0;
            padding: 15px;
            box-sizing: border-box;
        }
        .card {
            background: white;
            padding: 36px;
            border-radius: 12px;
            box-shadow: 0 4px 14px rgba(0,0,0,0.08);
            width: 100%;
            max-width: 340px;
        }
        h2 {
            margin-top: 0;
            text-align: center;
            color: #333;
        }
        input {
            display: block;
            width: 100%;
            padding: 11px 12px;
            margin-bottom: 14px;
            border: 1px solid #ddd;
            border-radius: 6px;
            box-sizing: border-box;
            font-size: 14px;
        }
        button.primary {
            width: 100%;
            padding: 11px;
            background: #8c52ff;
            color: white;
            border: none;
            border-radius: 6px;
            cursor: pointer;
            font-size: 15px;
            font-weight: 600;
        }
        button.primary:hover {
            background: #7a42eb;
        }
        .divider {
            display: flex;
            align-items: center;
            gap: 10px;
            margin: 18px 0;
            color: #888;
            font-size: 12px;
        }
        .divider::before, .divider::after {
            content: "";
            flex: 1;
            height: 1px;
            background: #e5e7eb;
        }
        .oauth-btn {
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
            width: 100%;
            padding: 10px 12px;
            border-radius: 6px;
            text-decoration: none;
            font-size: 14px;
            font-weight: 600;
            box-sizing: border-box;
            margin-bottom: 10px;
            border: 1px solid #ddd;
        }
        .oauth-google {
            background: #fff;
            color: #1f2937;
        }
        .oauth-google:hover {
            background: #f9fafb;
        }
        .oauth-facebook {
            background: #1877f2;
            color: #fff;
            border-color: #1877f2;
        }
        .oauth-facebook:hover {
            background: #1565d8;
        }
        .error-msg {
            color: #b91c1c;
            background: #fff1f1;
            border: 1px solid #fecaca;
            padding: 10px;
            border-radius: 6px;
            text-align: center;
            font-size: 13px;
            margin-bottom: 14px;
        }
        .links {
            margin-top: 16px;
            text-align: center;
            font-size: 14px;
        }
        .links a {
            color: #8c52ff;
            text-decoration: none;
        }
        .links a:hover {
            text-decoration: underline;
        }
    </style>
</head>
<body>
    <div class="card">
        <h2>Login</h2>

        <?php if (!empty($error)): ?>
            <div class="error-msg"><?php echo htmlspecialchars($error); ?></div>
        <?php elseif ($oauth_error !== ''): ?>
            <div class="error-msg"><?php echo htmlspecialchars($oauth_error); ?></div>
        <?php endif; ?>

        <form method="POST">
            <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($csrf_token); ?>">
            <input type="text" name="username" placeholder="Username" required autocomplete="username">
            <input type="password" name="password" placeholder="Password" required autocomplete="current-password">
            <button type="submit" name="login" class="primary">Login</button>
        </form>

        <div class="divider">OR CONTINUE WITH</div>

        <a class="oauth-btn oauth-google" href="oauth_google.php">Continue with Google (Gmail)</a>
        <a class="oauth-btn oauth-facebook" href="oauth_facebook.php">Continue with Facebook</a>

        <div class="links">
            <p><a href="register.php">Create Account</a></p>
            <p><a href="forgot_password.php">Forgot Password?</a></p>
        </div>
    </div>
</body>
</html>
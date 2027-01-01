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

$error = '';
$success = '';

if (isset($_POST['register'])) {
    $posted_csrf = $_POST['csrf_token'] ?? '';
    if (!is_string($posted_csrf) || !hash_equals($csrf_token, $posted_csrf)) {
        http_response_code(403);
        $error = "Invalid request token. Please refresh and try again.";
    } else {
        $username = trim((string)($_POST['username'] ?? ''));
        $email    = trim((string)($_POST['email'] ?? ''));
        $pass     = (string)($_POST['password'] ?? '');
        $confirm  = (string)($_POST['confirm_password'] ?? '');

        if ($username === '' || strlen($username) < 3 || strlen($username) > 50) {
            $error = "Username must be between 3 and 50 characters.";
        } elseif (!preg_match('/^[a-zA-Z0-9_.-]+$/', $username)) {
            $error = "Username can only contain letters, numbers, dots, hyphens, and underscores.";
        } elseif ($email !== '' && !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $error = "Please enter a valid email address.";
        } elseif (strlen($pass) < 6) {
            $error = "Password must be at least 6 characters.";
        } elseif ($pass !== $confirm) {
            $error = "Passwords do not match.";
        } else {
            // Check if username already exists
            $check = $conn->prepare("SELECT id FROM users WHERE username = ? LIMIT 1");
            $check->bind_param("s", $username);
            $check->execute();
            $exists = $check->get_result()->fetch_assoc();
            $check->close();

            if ($exists) {
                $error = "That username is already taken.";
            } else {
                $hash = password_hash($pass, PASSWORD_DEFAULT);
                $emailParam = ($email !== '') ? $email : null;

                // Supports users table with optional email column
                $hasEmailCol = false;
                $colRes = $conn->query("SHOW COLUMNS FROM users LIKE 'email'");
                if ($colRes && $colRes->num_rows > 0) {
                    $hasEmailCol = true;
                }

                if ($hasEmailCol) {
                    $stmt = $conn->prepare("INSERT INTO users (username, email, password) VALUES (?, ?, ?)");
                    $stmt->bind_param("sss", $username, $emailParam, $hash);
                } else {
                    $stmt = $conn->prepare("INSERT INTO users (username, password) VALUES (?, ?)");
                    $stmt->bind_param("ss", $username, $hash);
                }

                if ($stmt->execute()) {
                    $newId = (int)$conn->insert_id;
                    $stmt->close();

                    session_regenerate_id(true);
                    $_SESSION['user_id']  = $newId;
                    $_SESSION['username'] = $username;
                    header("Location: index.php");
                    exit();
                } else {
                    $error = "Could not create account. Please try again.";
                    $stmt->close();
                }
            }
        }
    }
}
?>
<!DOCTYPE html>
<html>
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Create Account</title>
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
        <h2>Create Account</h2>

        <?php if ($error !== ''): ?>
            <div class="error-msg"><?php echo htmlspecialchars($error); ?></div>
        <?php elseif ($oauth_error !== ''): ?>
            <div class="error-msg"><?php echo htmlspecialchars($oauth_error); ?></div>
        <?php endif; ?>

        <form method="POST">
            <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($csrf_token); ?>">
            <input type="text" name="username" placeholder="Username" required autocomplete="username">
            <input type="email" name="email" placeholder="Email (optional)" autocomplete="email">
            <input type="password" name="password" placeholder="Password (min 6 chars)" required autocomplete="new-password">
            <input type="password" name="confirm_password" placeholder="Confirm Password" required autocomplete="new-password">
            <button type="submit" name="register" class="primary">Register</button>
        </form>

        <div class="divider">OR SIGN UP WITH</div>

        <a class="oauth-btn oauth-google" href="oauth_google.php">Sign up with Google (Gmail)</a>
        <a class="oauth-btn oauth-facebook" href="oauth_facebook.php">Sign up with Facebook</a>

        <div class="links">
            <p>Already have an account? <a href="login.php">Login</a></p>
        </div>
    </div>
</body>
</html>
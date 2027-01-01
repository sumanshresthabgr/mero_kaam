<?php
include 'db.php';
$message = "";

if (isset($_POST['reset_password'])) {
    $username = $_POST['username'];
    $answer = strtolower(trim($_POST['answer'])); // Normalize answer to lowercase
    $new_pass = password_hash($_POST['new_password'], PASSWORD_DEFAULT);

    // 1. Verify username and secret answer
    $stmt = $conn->prepare("SELECT id FROM users WHERE username = ? AND LOWER(secret_answer) = ?");
    $stmt->bind_param("ss", $username, $answer);
    $stmt->execute();
    $res = $stmt->get_result();

    if ($res->num_rows > 0) {
        // 2. Answer matches, update the password
        $upd = $conn->prepare("UPDATE users SET password = ? WHERE username = ?");
        $upd->bind_param("ss", $new_pass, $username);
        if ($upd->execute()) {
            $message = "<p style='color:green;'>Success! <a href='login.php'>Login now</a></p>";
        }
    } else {
        $message = "<p style='color:red;'>Incorrect username or answer.</p>";
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Reset Password</title>
    <style>
        body { font-family: 'Poppins', sans-serif; background: #f4f7f6; display: flex; justify-content: center; align-items: center; height: 100vh; margin: 0; }
        .card { background: white; padding: 30px; border-radius: 15px; box-shadow: 0 10px 25px rgba(0,0,0,0.05); width: 100%; max-width: 400px; }
        input { width: 100%; padding: 12px; margin: 10px 0; border: 1.5px solid #eee; border-radius: 8px; box-sizing: border-box; }
        button { width: 100%; padding: 12px; background: #8c52ff; color: white; border: none; border-radius: 8px; cursor: pointer; font-weight: bold; margin-top: 10px; }
        label { font-size: 13px; font-weight: 600; color: #666; }
    </style>
</head>
<body>
    <div class="card">
        <h2 style="margin-top:0;">Reset Password</h2>
        <?php echo $message; ?>
        <form method="POST">
            <label>Username</label>
            <input type="text" name="username" required placeholder="Enter your username">
            
            <label>Security Answer</label>
            <input type="text" name="answer" required placeholder="Your secret answer">
            
            <label>New Password</label>
            <input type="password" name="new_password" required placeholder="Enter new password">
            
            <button type="submit" name="reset_password">Save New Password</button>
        </form>
        <p style="text-align:center; font-size:13px;"><a href="login.php" style="color:#888; text-decoration:none;">Back to Login</a></p>
    </div>
</body>
</html>
<?php
include 'db.php';
$message = "";

if (isset($_POST['register'])) {
    $user = $_POST['username'];
    $pass = password_hash($_POST['password'], PASSWORD_DEFAULT);
    $question = $_POST['secret_question'];
    // We trim and lowercase the answer so it's easier for the user to remember later
    $answer = strtolower(trim($_POST['secret_answer'])); 

    // 1. Check if username exists
    $check = $conn->prepare("SELECT id FROM users WHERE username = ?");
    $check->bind_param("s", $user);
    $check->execute();
    if ($check->get_result()->num_rows > 0) {
        $message = "<p style='color:red;'>Username already taken!</p>";
    } else {
        // 2. Insert user with mandatory secret question and answer
        $stmt = $conn->prepare("INSERT INTO users (username, password, secret_question, secret_answer) VALUES (?, ?, ?, ?)");
        $stmt->bind_param("ssss", $user, $pass, $question, $answer);
        
        if ($stmt->execute()) {
            $message = "<p style='color:green;'>Account created successfully! <a href='login.php'>Login here</a></p>";
        } else {
            $message = "<p style='color:red;'>Registration failed. Please try again.</p>";
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Create Account</title>
    <style>
        body { font-family: 'Poppins', sans-serif; background: #f4f7f6; display: flex; justify-content: center; align-items: center; min-height: 100vh; margin: 0; padding: 20px; }
        .card { background: white; padding: 30px; border-radius: 15px; box-shadow: 0 10px 25px rgba(0,0,0,0.05); width: 100%; max-width: 400px; }
        h2 { margin-top: 0; color: #333; }
        label { display: block; margin-bottom: 5px; font-weight: 600; font-size: 13px; color: #666; margin-top: 15px; }
        input, select { width: 100%; padding: 12px; border: 1.5px solid #eee; border-radius: 8px; box-sizing: border-box; font-size: 14px; }
        button { width: 100%; padding: 12px; background: #8c52ff; color: white; border: none; border-radius: 8px; cursor: pointer; font-weight: bold; margin-top: 25px; font-size: 16px; }
        .note { font-size: 12px; color: #999; margin-top: 10px; line-height: 1.4; }
    </style>
</head>
<body>
    <div class="card">
        <h2>Register</h2>
        <?php echo $message; ?>
        <form method="POST" autocomplete="off">
            <label>Username</label>
            <input type="text" name="username" required placeholder="Choose a username">
            
            <label>Password</label>
            <input type="password" name="password" required placeholder="Choose a password">
            
            <div style="background: #f9f7ff; padding: 15px; border-radius: 10px; margin-top: 20px; border-left: 4px solid #8c52ff;">
                <p style="margin: 0; font-weight: bold; font-size: 13px; color: #8c52ff;">Password Recovery Settings</p>
                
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
            
            <button type="submit" name="register">Create My Account</button>
        </form>
        <p style="text-align:center; font-size:13px; margin-top: 20px;">
            <a href="login.php" style="color:#888; text-decoration:none;">Already have an account? Login</a>
        </p>
    </div>
</body>
</html>
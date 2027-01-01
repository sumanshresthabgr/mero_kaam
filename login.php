<?php
session_start();

// Database credentials
$hostname = "sql304.infinityfree.com"; 
$db_user  = "if0_40854236";           
$db_pass  = "u80kc6AHtlEA";  
$db_name  = "if0_40854236_payroll";   

// Establish connection
$conn = mysqli_connect($hostname, $db_user, $db_pass, $db_name);

// Check connection
if (!$conn) {
    die("Connection failed: " . mysqli_connect_error());
}

// Login Logic
if (isset($_POST['login'])) {
    $user = mysqli_real_escape_string($conn, $_POST['username']);
    $pass = $_POST['password'];
    
    // Query to find user
    $res = mysqli_query($conn, "SELECT * FROM users WHERE username='$user'");
    $userData = mysqli_fetch_assoc($res);

    if ($userData && password_verify($pass, $userData['password'])) {
        $_SESSION['user_id'] = $userData['id'];
        header("Location: index.php");
        exit();
    } else { 
        $error = "Invalid Username or Password"; 
    }
}
?>
<!DOCTYPE html>
<html>
<head>
    <title>Login</title>
    <style>
        body {
            font-family: sans-serif; 
            display: flex; 
            justify-content: center; 
            align-items: center; 
            height: 100vh; 
            background: #f4f7f6;
            margin: 0;
        }
        .card {
            background: white; 
            padding: 40px; 
            border-radius: 10px; 
            box-shadow: 0 4px 10px rgba(0,0,0,0.1);
            width: 300px;
        }
        h2 {
            margin-top: 0;
            text-align: center;
            color: #333;
        }
        input {
            display: block; 
            width: 100%; 
            padding: 10px; 
            margin-bottom: 20px;
            border: 1px solid #ddd;
            border-radius: 5px;
            box-sizing: border-box; /* Ensures padding doesn't affect width */
        }
        button {
            width: 100%; 
            padding: 10px; 
            background: #8c52ff; 
            color: white; 
            border: none; 
            border-radius: 5px;
            cursor: pointer;
            font-size: 16px;
        }
        button:hover {
            background: #7a42eb;
        }
        .error-msg {
            color: red;
            text-align: center;
            font-size: 14px;
        }
        .links {
            margin-top: 15px; 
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
        
        <?php if(isset($error)): ?>
            <p class="error-msg"><?php echo $error; ?></p>
        <?php endif; ?>

        <form method="POST">
            <input type="text" name="username" placeholder="Username" required>
            <input type="password" name="password" placeholder="Password" required>
            <button type="submit" name="login">Login</button>
        </form>

        <div class="links">
            <p><a href="register.php">Create Account</a></p>
            <p><a href="forgot_password.php">Forgot Password?</a></p>
        </div>
    </div>
</body>
</html>
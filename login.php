<?php
require_once 'includes/db_connect.php';
require_once 'includes/auth_session.php';

/* Redirect if already logged in */
if (isset($_SESSION['user_id'])) {
    redirectBasedOnRole($_SESSION['role']);
}

$error = '';
$ip = $_SERVER['REMOTE_ADDR'];

/* -----------------------------
   LOGIN RATE LIMIT (5 attempts / 10 min)
------------------------------ */
$stmt = $pdo->prepare("
    SELECT COUNT(*) 
    FROM login_attempts 
    WHERE ip_address = ? 
      AND attempt_time > (NOW() - INTERVAL 10 MINUTE)
");
$stmt->execute([$ip]);
$failedAttempts = $stmt->fetchColumn();

if ($failedAttempts >= 5) {
    $error = "Too many failed login attempts. Try again after 10 minutes.";
}

/* -----------------------------
   HANDLE LOGIN
------------------------------ */
if ($_SERVER["REQUEST_METHOD"] === "POST" && $error === '') {

    $username = trim($_POST['username']);
    $password = $_POST['password'];

    if ($username === '' || $password === '') {
        $error = "Please enter both username and password.";
    } else {

        $stmt = $pdo->prepare("
            SELECT id, username, password, role, full_name 
            FROM users 
            WHERE username = :username AND is_active = 1
        ");
        $stmt->execute(['username' => $username]);
        $user = $stmt->fetch();

        if ($user && password_verify($password, $user['password'])) {

            /* Regenerate session ID */
            session_regenerate_id(true);

            $_SESSION['user_id']   = $user['id'];
            $_SESSION['username']  = $user['username'];
            $_SESSION['role']      = $user['role'];
            $_SESSION['full_name'] = $user['full_name'];

            /* Clear failed login attempts */
            $clear = $pdo->prepare(
                "DELETE FROM login_attempts WHERE ip_address = ?"
            );
            $clear->execute([$ip]);

            redirectBasedOnRole($user['role']);

        } else {

            /* Log failed login attempt */
            $log = $pdo->prepare("
                INSERT INTO login_attempts (username, ip_address)
                VALUES (?, ?)
            ");
            $log->execute([$username, $ip]);

            $error = "Invalid username or password.";
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login - Attendance System</title>
    <link rel="stylesheet" href="assets/css/style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <style>
        .auth-page {
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            background: #f0f2f5;
            padding: 20px;
        }
        
        .auth-box {
            background: white;
            border-radius: 12px;
            box-shadow: 0 2px 4px rgba(0,0,0,0.1), 0 8px 16px rgba(0,0,0,0.1);
            padding: 40px;
            width: 100%;
            max-width: 420px;
        }
        
        .auth-box h1 {
            font-size: 1.75rem;
            font-weight: 700;
            color: #1c1e21;
            margin-bottom: 0.5rem;
        }
        
        .auth-box .subtitle {
            color: #606770;
            font-size: 0.95rem;
            margin-bottom: 1.5rem;
            padding-bottom: 1.5rem;
            border-bottom: 1px solid #dadde1;
        }
        
        .form-group {
            margin-bottom: 1rem;
        }
        
        .form-group input {
            width: 100%;
            padding: 14px 16px;
            font-size: 1rem;
            border: 1px solid #dddfe2;
            border-radius: 6px;
            background: #f5f6f7;
            transition: border-color 0.2s;
            box-sizing: border-box;
        }
        
        .form-group input:focus {
            outline: none;
            border-color: #1877f2;
            background: white;
        }
        
        .auth-btn {
            width: 100%;
            background: #1877f2;
            color: white;
            border: none;
            padding: 12px;
            font-size: 1.1rem;
            font-weight: 600;
            border-radius: 6px;
            cursor: pointer;
            margin-top: 0.5rem;
            transition: background-color 0.2s;
        }
        
        .auth-btn:hover {
            background: #166fe5;
        }
        
        .alert {
            padding: 12px 16px;
            border-radius: 6px;
            margin-bottom: 1rem;
            font-size: 0.9rem;
        }
        
        .alert-danger {
            background: #fee;
            color: #c00;
            border: 1px solid #fcc;
        }
        
        .link-text {
            text-align: center;
            margin-top: 1rem;
        }
        
        .link-text a {
            color: #1877f2;
            text-decoration: none;
            font-size: 0.9rem;
            font-weight: 500;
        }
        
        .link-text a:hover {
            text-decoration: underline;
        }
        
        .back-link {
            text-align: center;
            margin-top: 1.5rem;
            padding-top: 1.5rem;
            border-top: 1px solid #dadde1;
        }
        
        .back-link a {
            color: #606770;
            text-decoration: none;
            font-size: 0.9rem;
        }
        
        .back-link a:hover {
            text-decoration: underline;
        }
    </style>
</head>
<body>

<div class="auth-page">
    <div class="auth-box">
        <h1>Welcome Back</h1>
        <p class="subtitle">Log in to your account to continue</p>

        <?php if ($error): ?>
            <div class="alert alert-danger">
                <i class="fas fa-exclamation-circle"></i> <?= htmlspecialchars($error) ?>
            </div>
        <?php endif; ?>

        <form method="POST">
            <div class="form-group">
                <input type="text" 
                       name="username" 
                       placeholder="Email address or username" 
                       required 
                       autofocus>
            </div>

            <div class="form-group">
                <input type="password" 
                       name="password" 
                       placeholder="Password" 
                       required>
            </div>

            <button type="submit" class="auth-btn">Log In</button>
        </form>

        <div class="link-text">
            <a href="forgot_password.php">Forgot password?</a>
        </div>

        <div class="back-link">
            <a href="index.php"><i class="fas fa-arrow-left"></i> Back to Home</a>
        </div>
    </div>
</div>

</body>
</html>

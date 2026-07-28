<?php
session_start();

if (isset($_SESSION['user_id'])) {
    require_once 'includes/auth_session.php';
    redirectBasedOnRole($_SESSION['role']);
    exit();
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Attendance Management System</title>
    <link rel="stylesheet" href="assets/css/style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <style>
        .landing-page {
            min-height: 100vh;
            display: flex;
            background: #f0f2f5;
        }
        
        .landing-left {
            flex: 1;
            display: flex;
            flex-direction: column;
            justify-content: center;
            padding: 100px 80px;
            background: linear-gradient(135deg, #1877f2 0%, #0d66d0 100%);
            color: white;
        }
        
        .landing-logo {
            font-size: 4rem;
            font-weight: 800;
            margin-bottom: 1rem;
            letter-spacing: -2px;
        }
        
        .landing-tagline {
            font-size: 1.75rem;
            font-weight: 400;
            line-height: 1.5;
            max-width: 500px;
        }
        
        .landing-right {
            flex: 1;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 40px;
        }
        
        .login-box {
            background: white;
            border-radius: 12px;
            box-shadow: 0 2px 4px rgba(0,0,0,0.1), 0 8px 16px rgba(0,0,0,0.1);
            padding: 30px;
            width: 100%;
            max-width: 420px;
        }
        
        .login-box h2 {
            font-size: 1.75rem;
            font-weight: 700;
            color: #1c1e21;
            margin-bottom: 0.5rem;
        }
        
        .login-box .subtitle {
            color: #606770;
            font-size: 0.95rem;
            margin-bottom: 1.5rem;
            padding-bottom: 1.5rem;
            border-bottom: 1px solid #dadde1;
        }
        
        .login-form .form-group {
            margin-bottom: 1rem;
        }
        
        .login-form input {
            width: 100%;
            padding: 14px 16px;
            font-size: 1rem;
            border: 1px solid #dddfe2;
            border-radius: 6px;
            background: #f5f6f7;
            transition: border-color 0.2s;
        }
        
        .login-form input:focus {
            outline: none;
            border-color: #1877f2;
            background: white;
        }
        
        .login-btn {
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
        
        .login-btn:hover {
            background: #166fe5;
        }
        
        .forgot-password-link {
            text-align: center;
            margin-top: 1rem;
        }
        
        .forgot-password-link a {
            color: #1877f2;
            text-decoration: none;
            font-size: 0.9rem;
            font-weight: 500;
        }
        
        .forgot-password-link a:hover {
            text-decoration: underline;
        }
        
        .divider {
            text-align: center;
            margin: 1.5rem 0;
            position: relative;
            border-top: 1px solid #dadde1;
        }
        
        .divider span {
            background: white;
            padding: 0 12px;
            position: relative;
            top: -10px;
            color: #606770;
            font-size: 0.9rem;
        }
        
        .create-account-btn {
            width: 100%;
            background: #42b72a;
            color: white;
            border: none;
            padding: 12px;
            font-size: 1rem;
            font-weight: 600;
            border-radius: 6px;
            cursor: pointer;
            text-decoration: none;
            display: block;
            text-align: center;
            transition: background-color 0.2s;
        }
        
        .create-account-btn:hover {
            background: #36a420;
        }
        
        .features-list {
            margin-top: 3rem;
            list-style: none;
            padding: 0;
        }
        
        .features-list li {
            margin-bottom: 1rem;
            font-size: 1.1rem;
            display: flex;
            align-items: center;
            gap: 12px;
        }
        
        .features-list li i {
            font-size: 1.5rem;
        }
        
        @media (max-width: 900px) {
            .landing-page {
                flex-direction: column;
            }
            
            .landing-left {
                padding: 60px 40px;
                text-align: center;
            }
            
            .landing-logo {
                font-size: 3rem;
            }
            
            .landing-tagline {
                font-size: 1.5rem;
            }
        }
    </style>
</head>
<body>
<div class="landing-page">
    <!-- Left Side: Branding -->
    <div class="landing-left">
        <div class="landing-logo">
            <i class="fas fa-graduation-cap"></i> Attendance System
        </div>
        <p class="landing-tagline">
            Connect your school community. Track attendance, manage classes, and generate reports with ease.
        </p>
        <ul class="features-list">
            <li><i class="fas fa-check-circle"></i> <span>Role-based access for Admin, Staff & Students</span></li>
            <li><i class="fas fa-check-circle"></i> <span>Real-time attendance tracking</span></li>
            <li><i class="fas fa-check-circle"></i> <span>Comprehensive reports & analytics</span></li>
            <li><i class="fas fa-check-circle"></i> <span>Secure & reliable platform</span></li>
        </ul>
    </div>

    <!-- Right Side: Login Form -->
    <div class="landing-right">
        <div class="login-box">
            <h2>Welcome Back</h2>
            <p class="subtitle">Log in to your account to continue</p>
            
            <form method="POST" action="login.php" class="login-form">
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
                
                <button type="submit" class="login-btn">
                    Log In
                </button>
                
                <div class="forgot-password-link">
                    <a href="forgot_password.php">Forgot password?</a>
                </div>
                
                <div style="text-align:center; margin-top:1.5rem; padding-top:1.5rem; border-top:1px solid #dadde1;">
                    <p style="color:#606770; font-size:0.9rem;">
                        Need an account? <a href="login.php" style="color:#1877f2; text-decoration:none; font-weight:600;">Contact Administrator</a>
                    </p>
                </div>
            </form>
        </div>
    </div>
</div>
</body>
</html>

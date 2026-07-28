<?php
// forgot_password.php
require_once 'includes/db_connect.php';
require_once 'includes/auth_session.php';
require_once 'includes/email_helper.php';

/* Redirect if already logged in */
if (isset($_SESSION['user_id'])) {
    redirectBasedOnRole($_SESSION['role']);
}

$message = '';
$error = '';
$reset_link = '';
$email_sent = false;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim($_POST['username'] ?? '');

    if ($username === '') {
        $error = "Please enter your username/email.";
    } else {
        // Find user by username (which is email)
        $stmt = $pdo->prepare("
            SELECT id, username, full_name, role 
            FROM users 
            WHERE username = ? AND is_active = 1
        ");
        $stmt->execute([$username]);
        $user = $stmt->fetch();

        if ($user) {
            // Generate reset token
            $token = bin2hex(random_bytes(32));
            $expires_at = date('Y-m-d H:i:s', strtotime('+1 hour')); // Token valid for 1 hour

            // Delete old unused tokens for this user
            $delete_old = $pdo->prepare("DELETE FROM password_resets WHERE user_id = ? AND used = 0");
            $delete_old->execute([$user['id']]);

            // Insert new reset token
            $insert = $pdo->prepare("
                INSERT INTO password_resets (user_id, token, expires_at) 
                VALUES (?, ?, ?)
            ");
            $insert->execute([$user['id'], $token, $expires_at]);

            // Generate reset link
            $protocol = isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on' ? 'https' : 'http';
            $host = $_SERVER['HTTP_HOST'];
            $base_path = dirname($_SERVER['SCRIPT_NAME']);
            $reset_link = $protocol . '://' . $host . $base_path . '/reset_password.php?token=' . $token;

            // Try to send email
            $email_sent = sendPasswordResetEmail($user['username'], $user['full_name'], $reset_link);
            
            if ($email_sent) {
                $message = "Password reset link has been sent to your email address (" . htmlspecialchars($user['username']) . "). ";
                $message .= "Please check your inbox and click the link to reset your password. The link will expire in 1 hour.";
            } else {
                // If email fails (common in local development), show link on screen
                $message = "Password reset link has been generated for " . htmlspecialchars($user['full_name']) . ". ";
                $message .= "Use the link below to reset your password. The link will expire in 1 hour.";
                $message .= "<br><small style='color: #606770;'>(Email delivery unavailable - displaying link here)</small>";
            }
        } else {
            $error = "No active account found with that username/email. Please check your credentials and try again.";
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Forgot Password</title>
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
            line-height: 1.5;
        }
        
        .alert-danger {
            background: #fee;
            color: #c00;
            border: 1px solid #fcc;
        }
        
        .alert-success {
            background: #dcfce7;
            color: #166534;
            border: 1px solid #86efac;
        }
        
        .link-box {
            margin-top: 1rem;
            padding: 1rem;
            background: #f5f6f7;
            border-radius: 6px;
            border: 1px solid #dddfe2;
        }
        
        .link-box input {
            width: 100%;
            padding: 10px;
            border: 1px solid #dddfe2;
            border-radius: 4px;
            background: white;
            font-size: 0.85rem;
            margin-bottom: 0.5rem;
        }
        
        .copy-btn {
            width: 100%;
            background: #42b72a;
            color: white;
            border: none;
            padding: 10px;
            font-size: 0.9rem;
            font-weight: 600;
            border-radius: 6px;
            cursor: pointer;
            transition: background-color 0.2s;
        }
        
        .copy-btn:hover {
            background: #36a420;
        }
        
        .back-link {
            text-align: center;
            margin-top: 1.5rem;
            padding-top: 1.5rem;
            border-top: 1px solid #dadde1;
        }
        
        .back-link a {
            color: #1877f2;
            text-decoration: none;
            font-size: 0.9rem;
            font-weight: 500;
        }
        
        .back-link a:hover {
            text-decoration: underline;
        }
        
        .success-box {
            text-align: center;
            padding: 1.5rem;
            background: #dcfce7;
            border-radius: 6px;
            margin-top: 1rem;
        }
        
        .success-box i {
            font-size: 2.5rem;
            color: #166534;
            margin-bottom: 0.5rem;
        }
    </style>
</head>
<body>

<div class="auth-page">
    <div class="auth-box">
        <h1>Forgot Password?</h1>
        <p class="subtitle">Enter your username/email to receive a password reset link</p>

        <?php if ($message): ?>
            <div class="alert alert-success">
                <?= $message; ?>
            </div>
            
            <?php if ($reset_link && !$email_sent): ?>
                <div class="link-box">
                    <p style="font-weight:600; margin-bottom:0.5rem; color:#1c1e21; font-size:0.9rem;">
                        <i class="fas fa-link"></i> Reset Link:
                    </p>
                    <input type="text" 
                           value="<?= htmlspecialchars($reset_link); ?>" 
                           readonly 
                           id="resetLinkInput">
                    <button onclick="copyResetLink()" class="copy-btn">
                        <i class="fas fa-copy"></i> Copy Link
                    </button>
                </div>
            <?php elseif ($email_sent): ?>
                <div class="success-box">
                    <i class="fas fa-envelope"></i>
                    <p style="color:#166534; font-weight:600; margin-top:0.5rem;">Check your email inbox!</p>
                    <p style="font-size:0.85rem; color:#606770; margin-top:0.5rem;">
                        Didn't receive the email? Check your spam folder or try again.
                    </p>
                </div>
            <?php endif; ?>
        <?php endif; ?>

        <?php if ($error): ?>
            <div class="alert alert-danger">
                <i class="fas fa-exclamation-circle"></i> <?= htmlspecialchars($error); ?>
            </div>
        <?php endif; ?>

        <?php if (!$message || !$reset_link): ?>
            <form method="POST">
                <div class="form-group">
                    <input type="text" 
                           name="username" 
                           placeholder="Enter your email address"
                           required 
                           autofocus>
                </div>

                <button type="submit" class="auth-btn">
                    <i class="fas fa-key"></i> Send Reset Link
                </button>
            </form>
        <?php endif; ?>

        <div class="back-link">
            <a href="login.php"><i class="fas fa-arrow-left"></i> Back to Login</a>
        </div>
    </div>
</div>

<script>
function copyResetLink() {
    const input = document.getElementById('resetLinkInput');
    input.select();
    input.setSelectionRange(0, 99999);
    document.execCommand('copy');
    
    const btn = event.target.closest('button');
    const originalText = btn.innerHTML;
    btn.innerHTML = '<i class="fas fa-check"></i> Copied!';
    btn.style.background = '#166534';
    
    setTimeout(() => {
        btn.innerHTML = originalText;
        btn.style.background = '';
    }, 2000);
}
</script>

</body>
</html>

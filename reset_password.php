<?php
// reset_password.php
require_once 'includes/db_connect.php';
require_once 'includes/auth_session.php';

/* Redirect if already logged in */
if (isset($_SESSION['user_id'])) {
    redirectBasedOnRole($_SESSION['role']);
}

$message = '';
$error = '';
$valid_token = false;
$token = $_GET['token'] ?? '';

// Validate token
if ($token) {
    $stmt = $pdo->prepare("
        SELECT pr.*, u.id AS user_id, u.username, u.full_name 
        FROM password_resets pr
        JOIN users u ON u.id = pr.user_id
        WHERE pr.token = ? 
          AND pr.used = 0 
          AND pr.expires_at > NOW()
          AND u.is_active = 1
    ");
    $stmt->execute([$token]);
    $reset_data = $stmt->fetch();

    if ($reset_data) {
        $valid_token = true;
    } else {
        $error = "Invalid or expired reset link. Please request a new password reset.";
    }
} else {
    $error = "No reset token provided.";
}

// Handle password reset
if ($_SERVER['REQUEST_METHOD'] === 'POST' && $valid_token) {
    $new_password = $_POST['new_password'] ?? '';
    $confirm_password = $_POST['confirm_password'] ?? '';

    if ($new_password === '' || $confirm_password === '') {
        $error = "Please fill in all fields.";
    } elseif ($new_password !== $confirm_password) {
        $error = "Passwords do not match.";
    } elseif (!isStrongPassword($new_password)) {
        $error = "Password must be at least 8 characters with uppercase, lowercase, number, and special character.";
    } else {
        try {
            $pdo->beginTransaction();

            // Update password
            $hashed_password = password_hash($new_password, PASSWORD_DEFAULT);
            $update = $pdo->prepare("UPDATE users SET password = ? WHERE id = ?");
            $update->execute([$hashed_password, $reset_data['user_id']]);

            // Mark token as used
            $mark_used = $pdo->prepare("UPDATE password_resets SET used = 1 WHERE token = ?");
            $mark_used->execute([$token]);

            $pdo->commit();

            $message = "Password reset successfully! Redirecting to login...";
            $valid_token = false; // Prevent form from showing

            // Redirect to login after 2 seconds
            header("refresh:2;url=login.php");
        } catch (Exception $e) {
            $pdo->rollBack();
            $error = "An error occurred. Please try again.";
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Reset Password</title>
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
            text-align: center;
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
        
        .form-group small {
            color: #606770;
            font-size: 0.85rem;
            display: block;
            margin-top: 0.5rem;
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
        
        .alert-success {
            background: #dcfce7;
            color: #166534;
            border: 1px solid #86efac;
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
    </style>
</head>
<body>

<div class="auth-page">
    <div class="auth-box">
        <h1>Reset Password</h1>

        <?php if ($message): ?>
            <div class="alert alert-success">
                <i class="fas fa-check-circle"></i> <?= htmlspecialchars($message); ?>
            </div>
        <?php endif; ?>

        <?php if ($error): ?>
            <div class="alert alert-danger">
                <i class="fas fa-exclamation-circle"></i> <?= htmlspecialchars($error); ?>
            </div>
        <?php endif; ?>

        <?php if ($valid_token): ?>
            <p class="subtitle">
                Reset password for <strong><?= htmlspecialchars($reset_data['full_name']); ?></strong><br>
                <small>(<?= htmlspecialchars($reset_data['username']); ?>)</small>
            </p>

            <form method="POST">
                <div class="form-group">
                    <input type="password" 
                           name="new_password" 
                           placeholder="New Password"
                           required 
                           autofocus>
                    <small>
                        Must contain uppercase, lowercase, number, and special character (min 8 chars)
                    </small>
                </div>

                <div class="form-group">
                    <input type="password" 
                           name="confirm_password" 
                           placeholder="Confirm New Password"
                           required>
                </div>

                <button type="submit" class="auth-btn">
                    <i class="fas fa-save"></i> Reset Password
                </button>
            </form>
        <?php elseif (!$message): ?>
            <div style="text-align:center; margin-top:2rem;">
                <a href="forgot_password.php" class="auth-btn" style="text-decoration:none; display:inline-block;">
                    <i class="fas fa-redo"></i> Request New Reset Link
                </a>
            </div>
        <?php endif; ?>

        <div class="back-link">
            <a href="login.php"><i class="fas fa-arrow-left"></i> Back to Login</a>
        </div>
    </div>
</div>

</body>
</html>

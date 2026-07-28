<?php
require_once 'includes/db_connect.php';
require_once 'includes/auth_session.php';

checkLoggedIn();

$user_id = $_SESSION['user_id'];
$message = '';
$error   = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $current = $_POST['current_password'];
    $new     = $_POST['new_password'];
    $confirm = $_POST['confirm_password'];

    // Fetch current password
    $stmt = $pdo->prepare("SELECT password FROM users WHERE id = ?");
    $stmt->execute([$user_id]);
    $user = $stmt->fetch();

    if (!$user || !password_verify($current, $user['password'])) {
        $error = "Current password is incorrect.";
    } elseif ($new !== $confirm) {
        $error = "New passwords do not match.";
    } elseif (!isStrongPassword($new)) {
        $error = "Password must be at least 8 characters with uppercase, lowercase, number, and special character.";
    } else {
        $hash = password_hash($new, PASSWORD_DEFAULT);
        $update = $pdo->prepare("UPDATE users SET password = ? WHERE id = ?");
        $update->execute([$hash, $user_id]);

        $message = "Password updated successfully.";
    }
}

// Determine redirect URL based on role
$redirect_url = 'dashboard.php';
if ($_SESSION['role'] === 'admin') {
    $redirect_url = 'admin/dashboard.php';
} elseif ($_SESSION['role'] === 'staff') {
    $redirect_url = 'staff/dashboard.php';
} elseif ($_SESSION['role'] === 'student') {
    $redirect_url = 'student/dashboard.php';
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Change Password</title>
    <link rel="stylesheet" href="assets/css/style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
</head>
<body>

<div class="dashboard-layout">
    <nav class="sidebar">
        <h2 class="sidebar-title">Account Settings</h2>
        <a href="<?= $redirect_url; ?>" class="nav-link">
            <i class="fas fa-arrow-left"></i> Back to Dashboard
        </a>
        <a href="logout.php" class="nav-link logout-link">
            <i class="fas fa-sign-out-alt"></i> Logout
        </a>
    </nav>

    <main class="main-content">
        <header style="margin-bottom:2rem;">
            <h1>Change Password</h1>
            <p style="color:var(--text-muted);">Update your account password.</p>
        </header>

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

        <div class="card" style="max-width:500px;">
            <form method="POST">
                <div class="form-group">
                    <label class="form-label">Current Password</label>
                    <input type="password" name="current_password" class="form-control" required>
                </div>

                <div class="form-group">
                    <label class="form-label">New Password</label>
                    <input type="password" name="new_password" class="form-control" required>
                    <small style="color:var(--text-muted); font-size:0.85rem;">
                        Must contain uppercase, lowercase, number, and special character (min 8 chars)
                    </small>
                </div>

                <div class="form-group">
                    <label class="form-label">Confirm New Password</label>
                    <input type="password" name="confirm_password" class="form-control" required>
                </div>

                <button type="submit" class="btn btn-primary">
                    <i class="fas fa-save"></i> Update Password
                </button>
            </form>
        </div>
    </main>
</div>

</body>
</html>

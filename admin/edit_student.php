<?php
// admin/edit_student.php
require_once '../includes/db_connect.php';
require_once '../includes/auth_session.php';

checkRole(['admin']);

$id = $_GET['id'] ?? null;
if (!$id) {
    header("Location: manage_students.php");
    exit;
}

/* Fetch student */
$stmt = $pdo->prepare("
    SELECT id, full_name, username 
    FROM users 
    WHERE id = ? AND role = 'student' AND is_active = 1
");
$stmt->execute([$id]);
$student = $stmt->fetch();

if (!$student) {
    header("Location: manage_students.php");
    exit;
}

$message = '';
$error = '';

/* Handle update */
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $full_name = trim($_POST['full_name']);
    $username  = trim($_POST['username']);
    $password  = $_POST['password'] ?? '';

    /* Validation */
    if ($full_name === '' || $username === '') {
        $error = "All fields are required.";
    } elseif (!filter_var($username, FILTER_VALIDATE_EMAIL)) {
        $error = "Username must be a valid email address.";
    } else {
        // Check if username is taken by another user
        $check = $pdo->prepare("SELECT id FROM users WHERE username = ? AND id != ?");
        $check->execute([$username, $id]);
        
        if ($check->fetch()) {
            $error = "This email is already taken by another user.";
        } else {
            if (!empty($password)) {
                if (!isStrongPassword($password)) {
                    $error = "Password must be at least 8 characters with uppercase, lowercase, number, and special character.";
                } else {
                    $hash = password_hash($password, PASSWORD_DEFAULT);
                    $stmt = $pdo->prepare("
                        UPDATE users 
                        SET full_name = ?, username = ?, password = ?
                        WHERE id = ?
                    ");
                    $stmt->execute([$full_name, $username, $hash, $id]);
                    $message = "Student updated successfully!";
                }
            } else {
                $stmt = $pdo->prepare("
                    UPDATE users 
                    SET full_name = ?, username = ?
                    WHERE id = ?
                ");
                $stmt->execute([$full_name, $username, $id]);
                $message = "Student updated successfully!";
            }
        }
    }
    
    // Refresh student data
    if ($message) {
        $stmt = $pdo->prepare("
            SELECT id, full_name, username 
            FROM users 
            WHERE id = ? AND role = 'student'
        ");
        $stmt->execute([$id]);
        $student = $stmt->fetch();
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Edit Student</title>
    <link rel="stylesheet" href="../assets/css/style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
</head>
<body>

<div class="dashboard-layout">
    <nav class="sidebar">
        <h2 class="sidebar-title">School Admin</h2>
        <a href="dashboard.php" class="nav-link"><i class="fas fa-home"></i> Dashboard</a>
        <a href="manage_students.php" class="nav-link active"><i class="fas fa-user-graduate"></i> Students</a>
        <a href="manage_staff.php" class="nav-link"><i class="fas fa-chalkboard-teacher"></i> Staff</a>
        <a href="manage_classes.php" class="nav-link"><i class="fas fa-book"></i> Classes</a>
        <a href="enroll_student.php" class="nav-link"><i class="fas fa-user-plus"></i> Enrollment</a>
        <a href="../logout.php" class="nav-link logout-link"><i class="fas fa-sign-out-alt"></i> Logout</a>
    </nav>

    <main class="main-content">
        <header style="margin-bottom:2rem;">
            <h1>Edit Student</h1>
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

        <div class="card">
            <form method="POST">
                <div class="form-group">
                    <label class="form-label">Full Name</label>
                    <input type="text"
                           name="full_name"
                           value="<?= htmlspecialchars($student['full_name']); ?>"
                           class="form-control"
                           required>
                </div>

                <div class="form-group">
                    <label class="form-label">Email (Username)</label>
                    <input type="email"
                           name="username"
                           value="<?= htmlspecialchars($student['username']); ?>"
                           class="form-control"
                           required>
                </div>

                <div class="form-group">
                    <label class="form-label">New Password (optional)</label>
                    <input type="password"
                           name="password"
                           class="form-control"
                           placeholder="Leave blank to keep current password">
                    <small style="color:var(--text-muted); font-size:0.85rem;">
                        Min 8 chars with uppercase, lowercase, number, and special character
                    </small>
                </div>

                <div style="display:flex; gap:1rem;">
                    <button type="submit" class="btn btn-primary">
                        <i class="fas fa-save"></i> Update Student
                    </button>
                    <a href="manage_students.php" class="btn" style="width:auto;">
                        <i class="fas fa-arrow-left"></i> Back
                    </a>
                </div>
            </form>
        </div>
    </main>
</div>

</body>
</html>

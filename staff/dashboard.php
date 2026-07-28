<?php
// staff/dashboard.php
require_once '../includes/db_connect.php';
require_once '../includes/auth_session.php';

checkRole(['staff']);

$teacher_id = $_SESSION['user_id'];

/* Verify staff is active */
$stmt = $pdo->prepare("
    SELECT is_active
    FROM users
    WHERE id = ? AND role = 'staff'
    LIMIT 1
");
$stmt->execute([$teacher_id]);
$is_active = $stmt->fetchColumn();

if (!$is_active) {
    header("Location: ../logout.php");
    exit();
}

/* Fetch only classes assigned to this staff */
$stmt = $pdo->prepare("
    SELECT id, class_name
    FROM classes
    WHERE teacher_id = ?
    ORDER BY class_name
");
$stmt->execute([$teacher_id]);
$classes = $stmt->fetchAll();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Staff Dashboard</title>
    <link rel="stylesheet" href="../assets/css/style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
</head>
<body>

<div class="dashboard-layout">
    <nav class="sidebar">
        <h2 class="sidebar-title">Staff Portal</h2>
        <a href="dashboard.php" class="nav-link active">
            <i class="fas fa-home"></i> My Classes
        </a>
        <a href="search_students.php" class="nav-link">
            <i class="fas fa-search"></i> Search Students
        </a>
        <a href="attendance_report.php" class="nav-link">
            <i class="fas fa-file-download"></i> Attendance Report
        </a>
        <a href="../change_password.php" class="nav-link">
            <i class="fas fa-key"></i> Change Password
        </a>
        <a href="../logout.php" class="nav-link logout-link">
            <i class="fas fa-sign-out-alt"></i> Logout
        </a>
    </nav>

    <main class="main-content">
        <header style="margin-bottom:2rem;">
            <h1>My Classes</h1>
            <p style="color:var(--text-muted);">Select a class to take attendance.</p>
        </header>

        <?php if (!empty($classes)): ?>
            <div style="display:grid; grid-template-columns:repeat(auto-fit, minmax(300px,1fr)); gap:1.5rem;">
                <?php foreach ($classes as $c): ?>
                    <div class="card">
                        <h3><?= htmlspecialchars($c['class_name']); ?></h3>
                        <p style="color:var(--text-muted); margin-bottom:1rem;">
                            ID: #<?= $c['id'] ?>
                        </p>
                        <a href="take_attendance.php?class_id=<?= $c['id'] ?>" class="btn btn-primary">
                            Take Attendance
                            <i class="fas fa-arrow-right" style="margin-left:0.5rem;"></i>
                        </a>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php else: ?>
            <div class="card">
                <p style="text-align:center; padding:2rem; color:var(--text-muted);">
                    You have not been assigned to any classes yet.
                </p>
            </div>
        <?php endif; ?>
    </main>
</div>

</body>
</html>

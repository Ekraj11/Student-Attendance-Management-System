<?php
// student/dashboard.php
require_once '../includes/db_connect.php';
require_once '../includes/auth_session.php';

checkRole(['student']);

$student_id = $_SESSION['user_id'];

/* Verify active student */
$stmt = $pdo->prepare("
    SELECT full_name, is_active
    FROM users
    WHERE id = ? AND role = 'student'
    LIMIT 1
");
$stmt->execute([$student_id]);
$user = $stmt->fetch();

if (!$user || !$user['is_active']) {
    header("Location: ../logout.php");
    exit();
}

/* Fetch enrolled classes */
$stmt = $pdo->prepare("
    SELECT 
        c.id AS class_id,
        c.class_name,
        u.full_name AS teacher_name
    FROM enrollments e
    JOIN classes c ON e.class_id = c.id
    LEFT JOIN users u ON u.id = c.teacher_id
    WHERE e.student_id = ?
    ORDER BY c.class_name
");
$stmt->execute([$student_id]);
$enrolled_classes = $stmt->fetchAll();

/* Fetch attendance stats */
$stmt = $pdo->prepare("
    SELECT class_id, status, COUNT(*) AS total
    FROM attendance
    WHERE student_id = ?
    GROUP BY class_id, status
");
$stmt->execute([$student_id]);

$attendance_stats = [];
foreach ($stmt->fetchAll() as $row) {
    $attendance_stats[$row['class_id']][$row['status']] = $row['total'];
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Student Dashboard</title>
    <link rel="stylesheet" href="../assets/css/style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
</head>
<body>

<div class="dashboard-layout">
    <nav class="sidebar">
        <h2 class="sidebar-title">Student Portal</h2>
        <a href="dashboard.php" class="nav-link active">
            <i class="fas fa-home"></i> My Attendance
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
            <h1>Welcome, <?= htmlspecialchars($user['full_name']); ?></h1>
            <p style="color:var(--text-muted);">View your attendance summary for all enrolled classes.</p>
        </header>

        <?php if (!empty($enrolled_classes)): ?>
            <div style="display:grid; grid-template-columns:repeat(auto-fit, minmax(300px, 1fr)); gap:1.5rem;">
                <?php foreach ($enrolled_classes as $class):
                    $stats = $attendance_stats[$class['class_id']] ?? [];

                    $present = $stats['present'] ?? 0;
                    $absent  = $stats['absent'] ?? 0;
                    $late    = $stats['late'] ?? 0;

                    $total = $present + $absent + $late;
                    $percentage = $total > 0
                        ? round((($present + $late) / $total) * 100)
                        : 0;
                ?>
                    <div class="card">
                        <h3><?= htmlspecialchars($class['class_name']); ?></h3>
                        <p style="color:var(--text-muted); margin-bottom:1rem;">
                            Teacher: <?= htmlspecialchars($class['teacher_name'] ?? 'Not Assigned'); ?>
                        </p>

                        <div style="margin:1.5rem 0;">
                            <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:0.5rem;">
                                <span style="font-weight:600;">Attendance Rate</span>
                                <span style="font-size:1.5rem; font-weight:700; color:var(--primary);">
                                    <?= $percentage; ?>%
                                </span>
                            </div>
                            
                            <div style="background:var(--border); height:8px; border-radius:4px; overflow:hidden;">
                                <div style="background:linear-gradient(90deg, var(--primary), var(--secondary)); 
                                            height:100%; width:<?= $percentage; ?>%; transition:width 0.3s;">
                                </div>
                            </div>
                        </div>

                        <div style="display:grid; grid-template-columns:repeat(3, 1fr); gap:1rem; margin-top:1.5rem;">
                            <div style="text-align:center;">
                                <div style="font-size:1.5rem; font-weight:700; color:var(--success-text);">
                                    <?= $present; ?>
                                </div>
                                <div style="font-size:0.85rem; color:var(--text-muted);">Present</div>
                            </div>
                            <div style="text-align:center;">
                                <div style="font-size:1.5rem; font-weight:700; color:var(--danger-text);">
                                    <?= $absent; ?>
                                </div>
                                <div style="font-size:0.85rem; color:var(--text-muted);">Absent</div>
                            </div>
                            <div style="text-align:center;">
                                <div style="font-size:1.5rem; font-weight:700; color:var(--warning-text);">
                                    <?= $late; ?>
                                </div>
                                <div style="font-size:0.85rem; color:var(--text-muted);">Late</div>
                            </div>
                        </div>

                        <div style="margin-top:1rem; padding-top:1rem; border-top:1px solid var(--border); text-align:center; color:var(--text-muted); font-size:0.9rem;">
                            Total Records: <strong><?= $total; ?></strong>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php else: ?>
            <div class="card">
                <p style="text-align:center; padding:2rem; color:var(--text-muted);">
                    You are not enrolled in any classes yet.
                </p>
            </div>
        <?php endif; ?>
    </main>
</div>

</body>
</html>

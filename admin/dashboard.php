<?php
// admin/dashboard.php
require_once '../includes/db_connect.php';
require_once '../includes/auth_session.php';

checkRole(['admin']);

// Fetch basic stats (ONLY ACTIVE USERS)
$student_count = $pdo->query(
    "SELECT COUNT(*) FROM users WHERE role='student' AND is_active = 1"
)->fetchColumn();

$staff_count = $pdo->query(
    "SELECT COUNT(*) FROM users WHERE role='staff' AND is_active = 1"
)->fetchColumn();

$class_count = $pdo->query(
    "SELECT COUNT(*) FROM classes"
)->fetchColumn();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Admin Dashboard</title>
    <link rel="stylesheet" href="../assets/css/style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
</head>
<body>
<div class="dashboard-layout">
    <nav class="sidebar">
        <h2 class="sidebar-title">School Admin</h2>
        <a href="dashboard.php" class="nav-link active"><i class="fas fa-home"></i> Dashboard</a>
        <a href="manage_students.php" class="nav-link"><i class="fas fa-user-graduate"></i> Students</a>
        <a href="manage_staff.php" class="nav-link"><i class="fas fa-chalkboard-teacher"></i> Staff</a>
        <a href="manage_classes.php" class="nav-link"><i class="fas fa-book"></i> Classes</a>
        <a href="enroll_student.php" class="nav-link"><i class="fas fa-user-plus"></i> Enrollment</a>
        <a href="../logout.php" class="nav-link logout-link"><i class="fas fa-sign-out-alt"></i> Logout</a>
    </nav>

    <main class="main-content">
        <header style="display:flex; justify-content:space-between; align-items:center; margin-bottom:2rem;">
            <h1>Dashboard</h1>
            <div class="user-info">
                Welcome, <?php echo htmlspecialchars($_SESSION['full_name']); ?>
            </div>
        </header>

        <div style="display:grid; grid-template-columns:repeat(auto-fit,minmax(240px,1fr)); gap:1.5rem;">
            <div class="card">
                <div style="display:flex; align-items:center; gap:1rem; margin-bottom:1rem;">
                    <div style="width:48px; height:48px; background:linear-gradient(135deg, var(--primary), var(--secondary)); border-radius:12px; display:flex; align-items:center; justify-content:center;">
                        <i class="fas fa-user-graduate" style="color:white; font-size:1.5rem;"></i>
                    </div>
                    <h3 style="margin:0;">Total Students</h3>
                </div>
                <p style="font-size:2.5rem;font-weight:700; color:var(--primary); margin:0;"><?php echo $student_count; ?></p>
                <p style="color:var(--text-muted); font-size:0.9rem; margin-top:0.5rem;">Active students</p>
            </div>
            <div class="card">
                <div style="display:flex; align-items:center; gap:1rem; margin-bottom:1rem;">
                    <div style="width:48px; height:48px; background:linear-gradient(135deg, #8b5cf6, #ec4899); border-radius:12px; display:flex; align-items:center; justify-content:center;">
                        <i class="fas fa-chalkboard-teacher" style="color:white; font-size:1.5rem;"></i>
                    </div>
                    <h3 style="margin:0;">Total Staff</h3>
                </div>
                <p style="font-size:2.5rem;font-weight:700; color:#8b5cf6; margin:0;"><?php echo $staff_count; ?></p>
                <p style="color:var(--text-muted); font-size:0.9rem; margin-top:0.5rem;">Active teachers</p>
            </div>
            <div class="card">
                <div style="display:flex; align-items:center; gap:1rem; margin-bottom:1rem;">
                    <div style="width:48px; height:48px; background:linear-gradient(135deg, #10b981, #3b82f6); border-radius:12px; display:flex; align-items:center; justify-content:center;">
                        <i class="fas fa-book" style="color:white; font-size:1.5rem;"></i>
                    </div>
                    <h3 style="margin:0;">Total Classes</h3>
                </div>
                <p style="font-size:2.5rem;font-weight:700; color:#10b981; margin:0;"><?php echo $class_count; ?></p>
                <p style="color:var(--text-muted); font-size:0.9rem; margin-top:0.5rem;">All classes</p>
            </div>
        </div>
    </main>
</div>
</body>
</html>

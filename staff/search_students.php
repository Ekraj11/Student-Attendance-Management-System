<?php
// staff/search_students.php
require_once '../includes/db_connect.php';
require_once '../includes/auth_session.php';

checkRole(['staff']);

$staff_id = $_SESSION['user_id'];
$search = $_GET['search'] ?? '';
$students = [];

if ($search !== '') {
    $searchTerm = "%{$search}%";
    
    // Search students from classes assigned to this staff
    $stmt = $pdo->prepare("
        SELECT DISTINCT u.id, u.full_name, u.username
        FROM users u
        INNER JOIN enrollments e ON e.student_id = u.id
        INNER JOIN classes c ON c.id = e.class_id
        WHERE c.teacher_id = ?
          AND u.role = 'student'
          AND u.is_active = 1
          AND (u.full_name LIKE ? OR u.username LIKE ?)
        ORDER BY u.full_name
    ");
    $stmt->execute([$staff_id, $searchTerm, $searchTerm]);
    $students = $stmt->fetchAll();
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Search Students</title>
    <link rel="stylesheet" href="../assets/css/style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
</head>
<body>

<div class="dashboard-layout">
    <nav class="sidebar">
        <h2 class="sidebar-title">Staff Portal</h2>
        <a href="dashboard.php" class="nav-link">
            <i class="fas fa-home"></i> My Classes
        </a>
        <a href="search_students.php" class="nav-link active">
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
            <h1>Search Students</h1>
            <p style="color:var(--text-muted);">Search for students in your classes.</p>
        </header>

        <!-- SEARCH FORM -->
        <div class="card">
            <form method="GET" style="display:flex; gap:1rem; align-items:end;">
                <div class="form-group" style="flex:1; margin-bottom:0;">
                    <label class="form-label">Search by Name or Email</label>
                    <input type="text" name="search" class="form-control"
                           placeholder="Enter student name or email..."
                           value="<?= htmlspecialchars($search) ?>"
                           autofocus>
                </div>
                <button type="submit" class="btn btn-primary" style="width:auto;">
                    <i class="fas fa-search"></i> Search
                </button>
                <?php if ($search): ?>
                    <a href="search_students.php" class="btn" style="width:auto;">
                        <i class="fas fa-times"></i> Clear
                    </a>
                <?php endif; ?>
            </form>
        </div>

        <!-- RESULTS -->
        <?php if ($search !== ''): ?>
            <div class="card">
                <?php if (!empty($students)): ?>
                    <h3 style="margin-bottom:1rem;">Search Results (<?= count($students); ?>)</h3>
                    <table>
                        <thead>
                            <tr>
                                <th>ID</th>
                                <th>Full Name</th>
                                <th>Email</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($students as $s): ?>
                                <tr>
                                    <td>#<?= $s['id']; ?></td>
                                    <td><?= htmlspecialchars($s['full_name']); ?></td>
                                    <td><?= htmlspecialchars($s['username']); ?></td>
                                    <td>
                                        <a href="../admin/student_report.php?id=<?= $s['id']; ?>" 
                                           class="btn-icon"
                                           title="View Report">
                                            <i class="fas fa-chart-bar"></i>
                                        </a>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                <?php else: ?>
                    <p style="text-align:center; padding:2rem; color:var(--text-muted);">
                        No students found matching your search.
                    </p>
                <?php endif; ?>
            </div>
        <?php endif; ?>
    </main>
</div>

</body>
</html>






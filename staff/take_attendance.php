<?php
// staff/take_attendance.php
require_once '../includes/db_connect.php';
require_once '../includes/auth_session.php';

checkRole(['staff']);

if (!isset($_GET['class_id'])) {
    header("Location: dashboard.php");
    exit();
}

$class_id = (int)$_GET['class_id'];
$date = isset($_GET['date']) ? $_GET['date'] : date('Y-m-d');
$message = '';
$error = '';

// Verify class belongs to logged-in staff
$stmt = $pdo->prepare("
    SELECT * FROM classes 
    WHERE id = ? AND teacher_id = ?
");
$stmt->execute([$class_id, $_SESSION['user_id']]);
$class = $stmt->fetch();

if (!$class) {
    die("Access Denied: You are not assigned to this class.");
}

// SAVE ATTENDANCE
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $attendance_data = $_POST['status'] ?? [];
    $date = $_POST['date'];

    if (empty($attendance_data)) {
        $error = "Please mark attendance for at least one student.";
    } else {
        try {
            $pdo->beginTransaction();

            // Delete old attendance (edit support)
            $delete = $pdo->prepare("
                DELETE FROM attendance 
                WHERE class_id = ? AND date = ?
            ");
            $delete->execute([$class_id, $date]);

            // Insert attendance records
            $insert = $pdo->prepare("
                INSERT INTO attendance 
                (student_id, class_id, date, status, marked_by)
                VALUES (?, ?, ?, ?, ?)
            ");

            foreach ($attendance_data as $student_id => $status) {
                $insert->execute([
                    $student_id,
                    $class_id,
                    $date,
                    $status,
                    $_SESSION['user_id']
                ]);
            }

            $pdo->commit();
            $message = "Attendance saved successfully for " . date('M d, Y', strtotime($date)) . ".";
        } catch (Exception $e) {
            $pdo->rollBack();
            $error = "Error: " . $e->getMessage();
        }
    }
}

// FETCH STUDENTS
$stmt = $pdo->prepare("
    SELECT u.id, u.full_name, u.username
    FROM enrollments e
    JOIN users u ON u.id = e.student_id
    WHERE e.class_id = ? AND u.is_active = 1
    ORDER BY u.full_name
");
$stmt->execute([$class_id]);
$students = $stmt->fetchAll();

// Existing attendance
$stmt = $pdo->prepare("
    SELECT student_id, status 
    FROM attendance 
    WHERE class_id = ? AND date = ?
");
$stmt->execute([$class_id, $date]);
$existing_attendance = $stmt->fetchAll(PDO::FETCH_KEY_PAIR);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Take Attendance</title>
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
            <h1><?= htmlspecialchars($class['class_name']); ?></h1>
            <p style="color:var(--text-muted);">Mark attendance for students.</p>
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

        <?php if (empty($students)): ?>
            <div class="card">
                <p style="text-align:center; padding:2rem; color:var(--text-muted);">
                    No students enrolled in this class.
                </p>
            </div>
        <?php else: ?>
            <div class="card">
                <form method="POST">
                    <div class="form-group">
                        <label class="form-label">Date</label>
                        <input type="date" name="date" value="<?= htmlspecialchars($date); ?>" 
                               class="form-control" required 
                               max="<?= date('Y-m-d'); ?>">
                    </div>

                    <table style="margin-top:1.5rem;">
                        <thead>
                            <tr>
                                <th>Student Name</th>
                                <th>Email</th>
                                <th>Status</th>
                            </tr>
                        </thead>
                        <tbody>
                        <?php foreach ($students as $student): 
                            $status = $existing_attendance[$student['id']] ?? 'present';
                        ?>
                            <tr>
                                <td><?= htmlspecialchars($student['full_name']); ?></td>
                                <td><?= htmlspecialchars($student['username']); ?></td>
                                <td>
                                    <div style="display:flex; gap:1.5rem; align-items:center;">
                                        <label style="display:flex; align-items:center; cursor:pointer;">
                                            <input type="radio" name="status[<?= $student['id']; ?>]" 
                                                   value="present" style="margin-right:0.5rem;"
                                                   <?= $status === 'present' ? 'checked' : ''; ?>>
                                            <span class="badge badge-success">Present</span>
                                        </label>
                                        <label style="display:flex; align-items:center; cursor:pointer;">
                                            <input type="radio" name="status[<?= $student['id']; ?>]" 
                                                   value="absent" style="margin-right:0.5rem;"
                                                   <?= $status === 'absent' ? 'checked' : ''; ?>>
                                            <span class="badge badge-danger">Absent</span>
                                        </label>
                                        <label style="display:flex; align-items:center; cursor:pointer;">
                                            <input type="radio" name="status[<?= $student['id']; ?>]" 
                                                   value="late" style="margin-right:0.5rem;"
                                                   <?= $status === 'late' ? 'checked' : ''; ?>>
                                            <span class="badge badge-warning">Late</span>
                                        </label>
                                    </div>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                        </tbody>
                    </table>

                    <div style="margin-top:2rem;">
                        <button type="submit" class="btn btn-primary">
                            <i class="fas fa-save"></i> Save Attendance
                        </button>
                        <a href="dashboard.php" class="btn" style="width:auto; margin-left:1rem;">
                            <i class="fas fa-arrow-left"></i> Back
                        </a>
                    </div>
                </form>
            </div>
        <?php endif; ?>
    </main>
</div>

</body>
</html>

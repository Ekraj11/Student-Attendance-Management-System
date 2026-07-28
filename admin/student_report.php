<?php
// admin/student_report.php
require_once '../includes/db_connect.php';
require_once '../includes/auth_session.php';
require_once '../includes/pdf_helper.php';

checkRole(['admin', 'staff']);

$student_id = (int)($_GET['id'] ?? 0);
$from = $_GET['from'] ?? '';
$to   = $_GET['to'] ?? '';

// Handle PDF download
if (isset($_GET['download']) && $_GET['download'] === 'pdf') {
    if (!$student_id) {
        header("Location: manage_students.php");
        exit();
    }

    // Fetch student
    $stmt = $pdo->prepare("SELECT full_name, username FROM users WHERE id = ? AND role = 'student'");
    $stmt->execute([$student_id]);
    $student = $stmt->fetch();

    if (!$student) {
        header("Location: manage_students.php");
        exit();
    }

    // Fetch attendance
    $sql = "SELECT a.date, a.status, c.class_name FROM attendance a JOIN classes c ON c.id = a.class_id WHERE a.student_id = ?";
    $params = [$student_id];

    if ($from && $to) {
        $sql .= " AND a.date BETWEEN ? AND ?";
        $params[] = $from;
        $params[] = $to;
    }
    $sql .= " ORDER BY a.date DESC";

    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    $records = $stmt->fetchAll();

    // Calculate totals
    $present = 0;
    $absent = 0;
    $late = 0;
    foreach ($records as $r) {
        if ($r['status'] === 'present') $present++;
        elseif ($r['status'] === 'absent') $absent++;
        elseif ($r['status'] === 'late') $late++;
    }
    $total = $present + $absent + $late;
    $percentage = $total > 0 ? round((($present + $late) / $total) * 100) : 0;

    // Prepare PDF data
    $pdfData = [
        'student_info' => [
            'name' => $student['full_name'],
            'email' => $student['username']
        ],
        'period' => $from && $to ? date('M d, Y', strtotime($from)) . ' to ' . date('M d, Y', strtotime($to)) : 'All Time',
        'columns' => ['Date', 'Class', 'Status'],
        'records' => array_map(function($r) {
            return [
                date('M d, Y', strtotime($r['date'])),
                $r['class_name'],
                ucfirst($r['status'])
            ];
        }, $records),
        'totals' => [
            'present' => $present,
            'absent' => $absent,
            'late' => $late,
            'total' => $total,
            'percentage' => $percentage
        ]
    ];

    $filename = 'attendance_report_' . preg_replace('/[^a-z0-9]/i', '_', $student['full_name']) . '_' . date('Y-m-d') . '.html';
    $html = generateAttendancePDF($pdfData, "Student Attendance Report");
    outputPDF($html, $filename);
    exit;
}

if (!$student_id) {
    header("Location: manage_students.php");
    exit();
}

/* FETCH STUDENT */
$stmt = $pdo->prepare("
    SELECT full_name, username
    FROM users
    WHERE id = ? AND role = 'student'
");
$stmt->execute([$student_id]);
$student = $stmt->fetch();

if (!$student) {
    header("Location: manage_students.php");
    exit();
}

/* FETCH ATTENDANCE */
$sql = "
    SELECT a.date, a.status, c.class_name
    FROM attendance a
    JOIN classes c ON c.id = a.class_id
    WHERE a.student_id = ?
";

$params = [$student_id];

if ($from && $to) {
    $sql .= " AND a.date BETWEEN ? AND ?";
    $params[] = $from;
    $params[] = $to;
}

$sql .= " ORDER BY a.date DESC";

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$records = $stmt->fetchAll();

// Calculate stats
$present = 0;
$absent = 0;
$late = 0;
foreach ($records as $r) {
    if ($r['status'] === 'present') $present++;
    elseif ($r['status'] === 'absent') $absent++;
    elseif ($r['status'] === 'late') $late++;
}
$total = $present + $absent + $late;
$percentage = $total > 0 ? round((($present + $late) / $total) * 100) : 0;
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Student Report</title>
    <link rel="stylesheet" href="../assets/css/style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
</head>
<body>

<div class="dashboard-layout">
    <nav class="sidebar">
        <h2 class="sidebar-title"><?= $_SESSION['role'] === 'admin' ? 'School Admin' : 'Staff Portal'; ?></h2>
        <?php if ($_SESSION['role'] === 'admin'): ?>
            <a href="dashboard.php" class="nav-link"><i class="fas fa-home"></i> Dashboard</a>
            <a href="manage_students.php" class="nav-link active"><i class="fas fa-user-graduate"></i> Students</a>
            <a href="manage_staff.php" class="nav-link"><i class="fas fa-chalkboard-teacher"></i> Staff</a>
            <a href="manage_classes.php" class="nav-link"><i class="fas fa-book"></i> Classes</a>
            <a href="enroll_student.php" class="nav-link"><i class="fas fa-user-plus"></i> Enrollment</a>
        <?php else: ?>
            <a href="../staff/dashboard.php" class="nav-link"><i class="fas fa-home"></i> My Classes</a>
            <a href="../staff/search_students.php" class="nav-link active"><i class="fas fa-search"></i> Search Students</a>
            <a href="../staff/attendance_report.php" class="nav-link"><i class="fas fa-file-download"></i> Attendance Report</a>
            <a href="../change_password.php" class="nav-link"><i class="fas fa-key"></i> Change Password</a>
        <?php endif; ?>
        <a href="../logout.php" class="nav-link logout-link"><i class="fas fa-sign-out-alt"></i> Logout</a>
    </nav>

    <main class="main-content">
        <header style="display:flex; justify-content:space-between; align-items:start; margin-bottom:2rem;">
            <div>
                <h1>Attendance Report</h1>
                <div style="margin-top:1rem;">
                    <p><strong>Name:</strong> <?= htmlspecialchars($student['full_name']); ?></p>
                    <p style="color:var(--text-muted);"><strong>Email:</strong> <?= htmlspecialchars($student['username']); ?></p>
                </div>
            </div>
            <a href="?id=<?= $student_id; ?>&from=<?= htmlspecialchars($from); ?>&to=<?= htmlspecialchars($to); ?>&download=pdf" 
               class="btn btn-primary" 
               style="width:auto;">
                <i class="fas fa-file-pdf"></i> Download PDF
            </a>
        </header>

        <!-- STATS -->
        <div style="display:grid; grid-template-columns:repeat(auto-fit, minmax(200px, 1fr)); gap:1.5rem; margin-bottom:2rem;">
            <div class="card">
                <div style="font-size:2rem; font-weight:700; color:var(--primary);"><?= $percentage; ?>%</div>
                <div style="color:var(--text-muted);">Attendance Rate</div>
            </div>
            <div class="card">
                <div style="font-size:2rem; font-weight:700; color:var(--success-text);"><?= $present; ?></div>
                <div style="color:var(--text-muted);">Present</div>
            </div>
            <div class="card">
                <div style="font-size:2rem; font-weight:700; color:var(--danger-text);"><?= $absent; ?></div>
                <div style="color:var(--text-muted);">Absent</div>
            </div>
            <div class="card">
                <div style="font-size:2rem; font-weight:700; color:var(--warning-text);"><?= $late; ?></div>
                <div style="color:var(--text-muted);">Late</div>
            </div>
        </div>

        <!-- FILTER -->
        <div class="card" style="margin-bottom:1.5rem;">
            <form method="GET" style="display:flex; gap:1rem; align-items:end;">
                <input type="hidden" name="id" value="<?= $student_id; ?>">
                <div class="form-group" style="flex:1; margin-bottom:0;">
                    <label class="form-label">From Date</label>
                    <input type="date" name="from" value="<?= htmlspecialchars($from); ?>" class="form-control">
                </div>
                <div class="form-group" style="flex:1; margin-bottom:0;">
                    <label class="form-label">To Date</label>
                    <input type="date" name="to" value="<?= htmlspecialchars($to); ?>" class="form-control">
                </div>
                <button type="submit" class="btn btn-primary" style="width:auto;">
                    <i class="fas fa-filter"></i> Filter
                </button>
                <a href="student_report.php?id=<?= $student_id; ?>" class="btn" style="width:auto;">
                    <i class="fas fa-times"></i> Clear
                </a>
            </form>
        </div>

        <!-- TABLE -->
        <div class="card">
            <table>
                <thead>
                    <tr>
                        <th>Date</th>
                        <th>Class</th>
                        <th>Status</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (!empty($records)): ?>
                        <?php foreach ($records as $r): ?>
                            <tr>
                                <td><?= date('M d, Y', strtotime($r['date'])); ?></td>
                                <td><?= htmlspecialchars($r['class_name']); ?></td>
                                <td>
                                    <?php if ($r['status'] === 'present'): ?>
                                        <span class="badge badge-success">Present</span>
                                    <?php elseif ($r['status'] === 'absent'): ?>
                                        <span class="badge badge-danger">Absent</span>
                                    <?php else: ?>
                                        <span class="badge badge-warning">Late</span>
                                    <?php endif; ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                        <tr style="background:#f8fafc; font-weight:bold;">
                            <td colspan="2" style="text-align:right; padding:1rem;">Total Records:</td>
                            <td style="padding:1rem;"><?= $total; ?></td>
                        </tr>
                    <?php else: ?>
                        <tr>
                            <td colspan="3" style="text-align:center; padding:2rem; color:var(--text-muted);">
                                No attendance records found.
                            </td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </main>
</div>

</body>
</html>

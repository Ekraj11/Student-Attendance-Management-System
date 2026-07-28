<?php
// staff/attendance_report.php
require_once '../includes/db_connect.php';
require_once '../includes/auth_session.php';
require_once '../includes/pdf_helper.php';

checkRole(['staff']);

$staff_id = $_SESSION['user_id'];

/* Fetch classes assigned to this staff */
$stmt = $pdo->prepare("
    SELECT id, class_name
    FROM classes
    WHERE teacher_id = ?
    ORDER BY class_name
");
$stmt->execute([$staff_id]);
$classes = $stmt->fetchAll();

/* HANDLE PDF DOWNLOAD */
if ($_SERVER['REQUEST_METHOD'] === 'GET' && isset($_GET['download']) && $_GET['download'] === 'pdf') {
    $class_id  = (int) $_GET['class_id'];
    $from_date = $_GET['from_date'];
    $to_date   = $_GET['to_date'];

    /* Verify staff owns class */
    $check = $pdo->prepare("SELECT id, class_name FROM classes WHERE id = ? AND teacher_id = ?");
    $check->execute([$class_id, $staff_id]);
    $class = $check->fetch();

    if (!$class) {
        die("Access denied.");
    }

    // Get teacher name
    $teacher_stmt = $pdo->prepare("SELECT full_name FROM users WHERE id = ?");
    $teacher_stmt->execute([$staff_id]);
    $teacher = $teacher_stmt->fetchColumn();

    /* Fetch attendance */
    $stmt = $pdo->prepare("
        SELECT
            u.full_name AS student_name,
            u.username AS student_email,
            a.date,
            a.status
        FROM attendance a
        JOIN users u ON u.id = a.student_id
        WHERE a.class_id = ?
        AND a.date BETWEEN ? AND ?
        ORDER BY u.full_name, a.date
    ");
    $stmt->execute([$class_id, $from_date, $to_date]);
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

    // Prepare PDF data
    $pdfData = [
        'class_info' => [
            'name' => $class['class_name'],
            'teacher' => $teacher
        ],
        'period' => date('M d, Y', strtotime($from_date)) . ' to ' . date('M d, Y', strtotime($to_date)),
        'columns' => ['Student Name', 'Email', 'Date', 'Status'],
        'records' => array_map(function($r) {
            return [
                $r['student_name'],
                $r['student_email'],
                date('M d, Y', strtotime($r['date'])),
                ucfirst($r['status'])
            ];
        }, $records),
        'totals' => [
            'present' => $present,
            'absent' => $absent,
            'late' => $late,
            'total' => $total
        ]
    ];

    $filename = 'class_attendance_' . preg_replace('/[^a-z0-9]/i', '_', $class['class_name']) . '_' . date('Y-m-d') . '.html';
    $html = generateAttendancePDF($pdfData, "Class Attendance Report");
    outputPDF($html, $filename);
    exit;
}

/* DOWNLOAD CSV */
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['download_csv'])) {
    $class_id  = (int) $_POST['class_id'];
    $from_date = $_POST['from_date'];
    $to_date   = $_POST['to_date'];

    /* Verify staff owns class */
    $check = $pdo->prepare("
        SELECT id FROM classes
        WHERE id = ? AND teacher_id = ?
    ");
    $check->execute([$class_id, $staff_id]);

    if (!$check->fetch()) {
        die("Access denied.");
    }

    /* Fetch attendance */
    $stmt = $pdo->prepare("
        SELECT
            u.full_name,
            u.username,
            a.date,
            a.status
        FROM attendance a
        JOIN users u ON u.id = a.student_id
        WHERE a.class_id = ?
        AND a.date BETWEEN ? AND ?
        ORDER BY u.full_name, a.date
    ");
    $stmt->execute([$class_id, $from_date, $to_date]);
    $records = $stmt->fetchAll();

    /* CSV headers */
    header('Content-Type: text/csv');
    header('Content-Disposition: attachment; filename=attendance_report_' . date('Y-m-d') . '.csv');

    $output = fopen('php://output', 'w');

    fputcsv($output, ['Student Name', 'Email', 'Date', 'Status']);

    foreach ($records as $row) {
        fputcsv($output, [
            $row['full_name'],
            $row['username'],
            $row['date'],
            ucfirst($row['status'])
        ]);
    }

    fclose($output);
    exit();
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Attendance Report</title>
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
        <a href="attendance_report.php" class="nav-link active">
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
            <h1>Download Attendance Report</h1>
            <p style="color:var(--text-muted);">Generate and download attendance reports for your classes.</p>
        </header>

        <div class="card" style="max-width:600px;">
            <form method="POST" id="reportForm">
                <div class="form-group">
                    <label class="form-label">Class</label>
                    <select name="class_id" id="class_id" class="form-control" required>
                        <option value="">Select Class</option>
                        <?php foreach ($classes as $c): ?>
                            <option value="<?= $c['id']; ?>">
                                <?= htmlspecialchars($c['class_name']); ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="form-group">
                    <label class="form-label">From Date</label>
                    <input type="date" name="from_date" id="from_date" class="form-control" required>
                </div>

                <div class="form-group">
                    <label class="form-label">To Date</label>
                    <input type="date" name="to_date" id="to_date" class="form-control" required>
                </div>

                <div style="display:flex; gap:1rem;">
                    <button type="submit" name="download_csv" class="btn btn-primary" style="flex:1;">
                        <i class="fas fa-file-csv"></i> Download CSV
                    </button>
                    <button type="button" onclick="downloadPDF()" class="btn btn-primary" style="flex:1; background:linear-gradient(135deg, #dc2626, #991b1b);">
                        <i class="fas fa-file-pdf"></i> Download PDF
                    </button>
                </div>
            </form>
        </div>
    </main>
</div>

<script>
function downloadPDF() {
    const classId = document.getElementById('class_id').value;
    const fromDate = document.getElementById('from_date').value;
    const toDate = document.getElementById('to_date').value;
    
    if (!classId || !fromDate || !toDate) {
        alert('Please fill in all fields');
        return;
    }
    
    window.location.href = '?download=pdf&class_id=' + classId + '&from_date=' + fromDate + '&to_date=' + toDate;
}
</script>

</body>
</html>

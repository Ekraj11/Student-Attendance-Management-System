<?php
// admin/enroll_student.php
require_once '../includes/db_connect.php';
require_once '../includes/auth_session.php';

checkRole(['admin']);

$message = "";
$error = "";

/* -------------------------
   HANDLE EDIT ENROLLMENT
-------------------------- */
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'edit') {
    $enrollment_id = (int) $_POST['enrollment_id'];
    $student_id = (int) $_POST['student_id'];
    $old_class_id = (int) $_POST['old_class_id'];
    $new_class_id = (int) $_POST['new_class_id'];
    
    if ($new_class_id == $old_class_id) {
        $error = "Student is already enrolled in this class.";
    } else {
        try {
            $pdo->beginTransaction();
            
            // Delete old enrollment
            $stmt = $pdo->prepare("DELETE FROM enrollments WHERE student_id = ? AND class_id = ?");
            $stmt->execute([$student_id, $old_class_id]);
            
            // Check if student is already in new class
            $check = $pdo->prepare("SELECT id FROM enrollments WHERE student_id = ? AND class_id = ?");
            $check->execute([$student_id, $new_class_id]);
            
            if ($check->fetch()) {
                $pdo->rollBack();
                $error = "Student is already enrolled in the selected class.";
            } else {
                // Insert new enrollment
                $stmt = $pdo->prepare("INSERT INTO enrollments (student_id, class_id) VALUES (?, ?)");
                $stmt->execute([$student_id, $new_class_id]);
                
                $pdo->commit();
                $message = "Enrollment updated successfully!";
            }
        } catch (PDOException $e) {
            $pdo->rollBack();
            $error = "Error: " . $e->getMessage();
        }
    }
}

/* -------------------------
   HANDLE UNENROLLMENT
-------------------------- */
if (isset($_GET['unenroll_id']) && isset($_GET['class_id'])) {
    $student_id = (int) $_GET['unenroll_id'];
    $class_id = (int) $_GET['class_id'];
    
    try {
        $stmt = $pdo->prepare("DELETE FROM enrollments WHERE student_id = ? AND class_id = ?");
        $stmt->execute([$student_id, $class_id]);
        $message = "Student unenrolled successfully!";
    } catch (PDOException $e) {
        $error = "Error: " . $e->getMessage();
    }
}

/* -------------------------
   FETCH ACTIVE STUDENTS
-------------------------- */
$stmt = $pdo->prepare("
    SELECT id, full_name
    FROM users
    WHERE role = 'student' AND is_active = 1
    ORDER BY full_name ASC
");
$stmt->execute();
$students = $stmt->fetchAll();

/* -------------------------
   FETCH CLASSES
-------------------------- */
$stmt = $pdo->prepare("
    SELECT id, class_name
    FROM classes
    ORDER BY class_name ASC
");
$stmt->execute();
$classes = $stmt->fetchAll();

/* -------------------------
   HANDLE ENROLLMENT
-------------------------- */
if ($_SERVER['REQUEST_METHOD'] === 'POST' && (!isset($_POST['action']) || $_POST['action'] !== 'edit')) {
    $student_id = $_POST['student_id'] ?? null;
    $class_id   = $_POST['class_id'] ?? null;

    if (!$student_id || !$class_id) {
        $error = "Please select both student and class.";
    } else {
        try {
            $stmt = $pdo->prepare("
                INSERT INTO enrollments (student_id, class_id)
                VALUES (?, ?)
            ");
            $stmt->execute([$student_id, $class_id]);
            $message = "Student enrolled successfully!";
        } catch (PDOException $e) {
            if ($e->getCode() == 23000) {
                $error = "Student is already enrolled in this class.";
            } else {
                $error = "Error: " . $e->getMessage();
            }
        }
    }
}

/* -------------------------
   FETCH ALL ENROLLMENTS WITH DETAILS
-------------------------- */
$stmt = $pdo->query("
    SELECT 
        e.id AS enrollment_id,
        e.student_id,
        e.class_id,
        u.full_name AS student_name,
        u.username AS student_email,
        c.class_name,
        t.full_name AS teacher_name
    FROM enrollments e
    INNER JOIN users u ON u.id = e.student_id
    INNER JOIN classes c ON c.id = e.class_id
    LEFT JOIN users t ON t.id = c.teacher_id
    ORDER BY c.class_name, u.full_name
");
$enrollments = $stmt->fetchAll();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Enroll Student</title>
    <link rel="stylesheet" href="../assets/css/style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <script src="../assets/js/main.js" defer></script>
</head>
<body>

<div class="dashboard-layout">
    <nav class="sidebar">
        <h2 class="sidebar-title">School Admin</h2>
        <a href="dashboard.php" class="nav-link"><i class="fas fa-home"></i> Dashboard</a>
        <a href="manage_students.php" class="nav-link"><i class="fas fa-user-graduate"></i> Students</a>
        <a href="manage_staff.php" class="nav-link"><i class="fas fa-chalkboard-teacher"></i> Staff</a>
        <a href="manage_classes.php" class="nav-link"><i class="fas fa-book"></i> Classes</a>
        <a href="enroll_student.php" class="nav-link active"><i class="fas fa-user-plus"></i> Enrollment</a>
        <a href="../logout.php" class="nav-link logout-link"><i class="fas fa-sign-out-alt"></i> Logout</a>
    </nav>

    <main class="main-content">
        <header style="margin-bottom:2rem;">
            <h1>Enroll Student</h1>
            <p style="color:#606770;">Enroll students into classes and manage enrollments.</p>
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

        <!-- ENROLLMENT FORM -->
        <div class="card">
            <h3 style="margin-bottom:1.5rem;">Enroll New Student</h3>
            <form method="POST">
                <div class="form-group">
                    <label class="form-label">Student</label>
                    <select name="student_id" class="form-control" required>
                        <option value="">Select Student</option>
                        <?php foreach ($students as $s): ?>
                            <option value="<?= $s['id']; ?>">
                                <?= htmlspecialchars($s['full_name']); ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="form-group">
                    <label class="form-label">Class</label>
                    <select name="class_id" class="form-control" required>
                        <option value="">Select Class</option>
                        <?php foreach ($classes as $c): ?>
                            <option value="<?= $c['id']; ?>">
                                <?= htmlspecialchars($c['class_name']); ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <button type="submit" class="btn btn-primary">
                    <i class="fas fa-user-plus"></i> Enroll Student
                </button>
            </form>
        </div>

        <!-- ENROLLMENTS TABLE -->
        <div class="card">
            <h3 style="margin-bottom:1.5rem;">Enrolled Students (<?= count($enrollments); ?>)</h3>
            
            <?php if (!empty($enrollments)): ?>
                <table>
                    <thead>
                        <tr>
                            <th>Student Name</th>
                            <th>Email</th>
                            <th>Class</th>
                            <th>Teacher</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($enrollments as $enroll): ?>
                            <tr>
                                <td><?= htmlspecialchars($enroll['student_name']); ?></td>
                                <td><?= htmlspecialchars($enroll['student_email']); ?></td>
                                <td><?= htmlspecialchars($enroll['class_name']); ?></td>
                                <td><?= htmlspecialchars($enroll['teacher_name'] ?? 'Not Assigned'); ?></td>
                                <td>
                                    <a href="#"
                                       class="btn-icon"
                                       title="Edit"
                                       onclick="event.preventDefault(); openEditModal(<?= $enroll['enrollment_id']; ?>, <?= $enroll['student_id']; ?>, '<?= htmlspecialchars($enroll['student_name'], ENT_QUOTES); ?>', <?= $enroll['class_id']; ?>, '<?= htmlspecialchars($enroll['class_name'], ENT_QUOTES); ?>')">
                                        <i class="fas fa-edit"></i>
                                    </a>
                                    <a href="?unenroll_id=<?= $enroll['student_id']; ?>&class_id=<?= $enroll['class_id']; ?>"
                                       class="btn-icon delete"
                                       title="Unenroll"
                                       onclick="return confirm('Remove <?= htmlspecialchars($enroll['student_name']); ?> from <?= htmlspecialchars($enroll['class_name']); ?>?')">
                                        <i class="fas fa-user-times"></i>
                                    </a>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            <?php else: ?>
                <p style="text-align:center; padding:2rem; color:#606770;">
                    No enrollments found. Enroll students to see them here.
                </p>
            <?php endif; ?>
        </div>
    </main>
</div>

<!-- EDIT ENROLLMENT MODAL -->
<div id="editEnrollmentModal" class="modal-overlay">
    <div class="modal-content">
        <span class="close-modal" onclick="closeModal('editEnrollmentModal')">&times;</span>
        <h2>Edit Enrollment</h2>

        <form method="POST" id="editEnrollmentForm">
            <input type="hidden" name="action" value="edit">
            <input type="hidden" name="enrollment_id" id="edit_enrollment_id">
            <input type="hidden" name="student_id" id="edit_student_id">
            <input type="hidden" name="old_class_id" id="edit_old_class_id">

            <div class="form-group">
                <label class="form-label">Student</label>
                <input type="text" id="edit_student_name" class="form-control" readonly style="background:#f5f6f7;">
            </div>

            <div class="form-group">
                <label class="form-label">Change Class</label>
                <select name="new_class_id" id="edit_new_class_id" class="form-control" required>
                    <option value="">Select Class</option>
                    <?php foreach ($classes as $c): ?>
                        <option value="<?= $c['id']; ?>">
                            <?= htmlspecialchars($c['class_name']); ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>

            <button type="submit" class="btn btn-primary">
                <i class="fas fa-save"></i> Update Enrollment
            </button>
        </form>
    </div>
</div>

<script>
function openEditModal(enrollmentId, studentId, studentName, currentClassId, currentClassName) {
    document.getElementById('edit_enrollment_id').value = enrollmentId;
    document.getElementById('edit_student_id').value = studentId;
    document.getElementById('edit_old_class_id').value = currentClassId;
    document.getElementById('edit_student_name').value = studentName;
    document.getElementById('edit_new_class_id').value = currentClassId;
    openModal('editEnrollmentModal');
}
</script>

</body>
</html>

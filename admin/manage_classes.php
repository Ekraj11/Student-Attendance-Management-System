<?php
// admin/manage_classes.php
require_once '../includes/db_connect.php';
require_once '../includes/auth_session.php';

checkRole(['admin']);
$message = '';
$error = '';

// EDIT CLASS
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'edit') {
    $class_id = (int) $_POST['class_id'];
    $class_name = trim($_POST['class_name']);
    $teacher_id = $_POST['teacher_id'] ?: null;

    if ($class_name === '') {
        $error = "Class name is required.";
    } else {
        $stmt = $pdo->prepare(
            "UPDATE classes SET class_name = ?, teacher_id = ? WHERE id = ?"
        );
        $stmt->execute([$class_name, $teacher_id, $class_id]);
        $message = "Class updated successfully!";
    }
}

// ADD CLASS
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'add') {
    $class_name = trim($_POST['class_name']);
    $teacher_id = $_POST['teacher_id'] ?: null;

    if ($class_name === '') {
        $error = "Class name is required.";
    } else {
        $stmt = $pdo->prepare(
            "INSERT INTO classes (class_name, teacher_id, created_at) VALUES (?, ?, NOW())"
        );
        $stmt->execute([$class_name, $teacher_id]);
        $message = "Class added successfully!";
    }
}

// DELETE CLASS
if (isset($_GET['delete_id'])) {
    $class_id = (int) $_GET['delete_id'];

    try {
        $pdo->beginTransaction();

        // 1️⃣ Delete attendance records
        $stmt = $pdo->prepare("DELETE FROM attendance WHERE class_id = ?");
        $stmt->execute([$class_id]);

        // 2️⃣ Delete enrollments
        $stmt = $pdo->prepare("DELETE FROM enrollments WHERE class_id = ?");
        $stmt->execute([$class_id]);

        // 3️⃣ Delete class
        $stmt = $pdo->prepare("DELETE FROM classes WHERE id = ?");
        $stmt->execute([$class_id]);

        $pdo->commit();
        header("Location: manage_classes.php");
        exit();

    } catch (Exception $e) {
        $pdo->rollBack();
        $error = "Cannot delete class. It is still in use.";
    }
}

// FETCH CLASSES
$stmt = $pdo->query("
    SELECT c.*, u.full_name AS teacher_name
    FROM classes c
    LEFT JOIN users u ON u.id = c.teacher_id
    ORDER BY c.created_at DESC
");
$classes = $stmt->fetchAll();

// FETCH STAFF
$teachers = $pdo->query(
    "SELECT id, full_name FROM users WHERE role='staff' AND is_active=1 ORDER BY full_name"
)->fetchAll();

// Get class data for edit modal
$edit_class = null;
if (isset($_GET['edit_id'])) {
    $edit_id = (int) $_GET['edit_id'];
    $stmt = $pdo->prepare("SELECT * FROM classes WHERE id = ?");
    $stmt->execute([$edit_id]);
    $edit_class = $stmt->fetch();
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Manage Classes</title>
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
        <a href="manage_classes.php" class="nav-link active"><i class="fas fa-book"></i> Classes</a>
        <a href="enroll_student.php" class="nav-link"><i class="fas fa-user-plus"></i> Enrollment</a>
        <a href="../logout.php" class="nav-link logout-link"><i class="fas fa-sign-out-alt"></i> Logout</a>
    </nav>

    <main class="main-content">
        <header style="display:flex; justify-content:space-between; align-items:center; margin-bottom:2rem;">
            <h1>Manage Classes</h1>
            <button class="btn btn-primary" style="width:auto;" onclick="openModal('addClassModal')">
                <i class="fas fa-plus"></i> Add Class
            </button>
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

        <!-- CLASS TABLE -->
        <div class="card">
            <table>
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Class</th>
                        <th>Teacher</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                <?php if (!empty($classes)): ?>
                    <?php foreach ($classes as $c): ?>
                        <tr>
                            <td>#<?= $c['id']; ?></td>
                            <td><?= htmlspecialchars($c['class_name']); ?></td>
                            <td><?= htmlspecialchars($c['teacher_name'] ?? 'Not Assigned'); ?></td>
                            <td>
                                <a href="#"
                                   class="btn-icon"
                                   title="Edit"
                                   onclick="event.preventDefault(); openEditModal(<?= $c['id']; ?>, '<?= htmlspecialchars($c['class_name'], ENT_QUOTES); ?>', '<?= $c['teacher_id'] ? $c['teacher_id'] : ''; ?>')">
                                    <i class="fas fa-edit"></i>
                                </a>
                                <a href="?delete_id=<?= $c['id']; ?>"
                                   class="btn-icon delete"
                                   title="Delete"
                                   onclick="return confirm('Delete this class and all related data? This action cannot be undone.')">
                                    <i class="fas fa-trash"></i>
                                </a>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php else: ?>
                    <tr>
                        <td colspan="4" style="text-align:center; padding:2rem;">
                            No classes found.
                        </td>
                    </tr>
                <?php endif; ?>
                </tbody>
            </table>
        </div>
    </main>
</div>

<!-- ADD CLASS MODAL -->
<div id="addClassModal" class="modal-overlay">
    <div class="modal-content">
        <span class="close-modal" onclick="closeModal('addClassModal')">&times;</span>
        <h2>Add New Class</h2>

        <form method="POST">
            <input type="hidden" name="action" value="add">

            <div class="form-group">
                <label class="form-label">Class Name</label>
                <input type="text" name="class_name" class="form-control" required>
            </div>

            <div class="form-group">
                <label class="form-label">Assign Teacher</label>
                <select name="teacher_id" class="form-control">
                    <option value="">-- None --</option>
                    <?php foreach ($teachers as $t): ?>
                        <option value="<?= $t['id']; ?>">
                            <?= htmlspecialchars($t['full_name']); ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>

            <button type="submit" class="btn btn-primary">
                <i class="fas fa-plus"></i> Add Class
            </button>
        </form>
    </div>
</div>

<!-- EDIT CLASS MODAL -->
<div id="editClassModal" class="modal-overlay">
    <div class="modal-content">
        <span class="close-modal" onclick="closeModal('editClassModal')">&times;</span>
        <h2>Edit Class</h2>

        <form method="POST" id="editClassForm">
            <input type="hidden" name="action" value="edit">
            <input type="hidden" name="class_id" id="edit_class_id">

            <div class="form-group">
                <label class="form-label">Class Name</label>
                <input type="text" name="class_name" id="edit_class_name" class="form-control" required>
            </div>

            <div class="form-group">
                <label class="form-label">Assign Teacher</label>
                <select name="teacher_id" id="edit_teacher_id" class="form-control">
                    <option value="">-- None --</option>
                    <?php foreach ($teachers as $t): ?>
                        <option value="<?= $t['id']; ?>">
                            <?= htmlspecialchars($t['full_name']); ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>

            <button type="submit" class="btn btn-primary">
                <i class="fas fa-save"></i> Update Class
            </button>
        </form>
    </div>
</div>

<script>
function openEditModal(classId, className, teacherId) {
    document.getElementById('edit_class_id').value = classId;
    document.getElementById('edit_class_name').value = className;
    document.getElementById('edit_teacher_id').value = teacherId ? teacherId : '';
    openModal('editClassModal');
}
</script>

</body>
</html>

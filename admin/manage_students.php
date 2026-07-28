<?php
// admin/manage_students.php
require_once '../includes/db_connect.php';
require_once '../includes/auth_session.php';

checkRole(['admin']);

$message = '';
$error = '';

/* ======================
   ADD STUDENT
====================== */
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'add') {
    $full_name = trim($_POST['full_name'] ?? '');
    $username  = trim($_POST['username'] ?? '');
    $password  = $_POST['password'] ?? '';

    if ($full_name === '' || $username === '' || $password === '') {
        $error = "All fields are required.";
    } elseif (!filter_var($username, FILTER_VALIDATE_EMAIL)) {
        $error = "Username must be a valid email address.";
    } elseif (!isStrongPassword($password)) {
        $error = "Password must be at least 8 characters with uppercase, lowercase, number, and special character.";
    } else {
        // Check duplicate username
        $check = $pdo->prepare("SELECT id FROM users WHERE username = ?");
        $check->execute([$username]);

        if ($check->fetch()) {
            $error = "Username already exists.";
        } else {
            $hashed = password_hash($password, PASSWORD_DEFAULT);

            $stmt = $pdo->prepare("
                INSERT INTO users (full_name, username, password, role, is_active, created_at)
                VALUES (?, ?, ?, 'student', 1, NOW())
            ");
            $stmt->execute([$full_name, $username, $hashed]);

            $message = "Student added successfully!";
        }
    }
}

/* ======================
   SOFT DELETE STUDENT
====================== */
if (isset($_GET['delete_id'])) {
    $id = (int) $_GET['delete_id'];

    $stmt = $pdo->prepare("
        UPDATE users
        SET is_active = 0
        WHERE id = ? AND role = 'student'
    ");
    $stmt->execute([$id]);

    header("Location: manage_students.php");
    exit();
}

/* ======================
   SEARCH & FETCH STUDENTS
====================== */
$search = $_GET['search'] ?? '';
$where = "role = 'student' AND is_active = 1";
$params = [];

if ($search !== '') {
    $where .= " AND (full_name LIKE ? OR username LIKE ?)";
    $searchTerm = "%{$search}%";
    $params = [$searchTerm, $searchTerm];
}

$stmt = $pdo->prepare("
    SELECT id, full_name, username, created_at
    FROM users
    WHERE {$where}
    ORDER BY created_at DESC
");
$stmt->execute($params);
$students = $stmt->fetchAll();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Manage Students</title>
    <link rel="stylesheet" href="../assets/css/style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <script src="../assets/js/main.js" defer></script>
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
        <header style="display:flex; justify-content:space-between; align-items:center; margin-bottom:2rem;">
            <h1>Manage Students</h1>
            <button class="btn btn-primary" style="width:auto;" onclick="openModal('addStudentModal')">
                <i class="fas fa-plus"></i> Add Student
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

        <!-- SEARCH -->
        <div class="card">
            <form method="GET" style="display:flex; gap:1rem; align-items:end;">
                <div class="form-group" style="flex:1; margin-bottom:0;">
                    <label class="form-label">Search Students</label>
                    <input type="text" name="search" class="form-control"
                           placeholder="Search by name or email..."
                           value="<?= htmlspecialchars($search) ?>">
                </div>
                <button type="submit" class="btn btn-primary" style="width:auto;">
                    <i class="fas fa-search"></i> Search
                </button>
                <?php if ($search): ?>
                    <a href="manage_students.php" class="btn" style="width:auto;">
                        <i class="fas fa-times"></i> Clear
                    </a>
                <?php endif; ?>
            </form>
        </div>

        <!-- TABLE -->
        <div class="card">
            <table>
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Full Name</th>
                        <th>Email</th>
                        <th>Joined Date</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                <?php if (!empty($students)): ?>
                    <?php foreach ($students as $s): ?>
                        <tr>
                            <td>#<?= $s['id']; ?></td>
                            <td><?= htmlspecialchars($s['full_name']); ?></td>
                            <td><?= htmlspecialchars($s['username']); ?></td>
                            <td><?= date('M d, Y', strtotime($s['created_at'])); ?></td>
                            <td>
                                <a href="edit_student.php?id=<?= $s['id']; ?>" 
                                   class="btn-icon" 
                                   title="Edit">
                                    <i class="fas fa-edit"></i>
                                </a>
                                <a href="?delete_id=<?= $s['id']; ?>"
                                   class="btn-icon delete"
                                   title="Deactivate"
                                   onclick="return confirm('Deactivate this student? They will not be able to login.')">
                                    <i class="fas fa-trash"></i>
                                </a>
                                <a href="student_report.php?id=<?= $s['id']; ?>"
                                   class="btn-icon"
                                   title="View Report">
                                    <i class="fas fa-chart-bar"></i>
                                </a>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php else: ?>
                    <tr>
                        <td colspan="5" style="text-align:center; padding:2rem;">
                            <?= $search ? 'No students found matching your search.' : 'No students found.'; ?>
                        </td>
                    </tr>
                <?php endif; ?>
                </tbody>
            </table>
        </div>
    </main>
</div>

<!-- ADD STUDENT MODAL -->
<div id="addStudentModal" class="modal-overlay">
    <div class="modal-content">
        <span class="close-modal" onclick="closeModal('addStudentModal')">&times;</span>
        <h2>Add New Student</h2>

        <form method="POST">
            <input type="hidden" name="action" value="add">

            <div class="form-group">
                <label class="form-label">Full Name</label>
                <input type="text" name="full_name" class="form-control" required>
            </div>

            <div class="form-group">
                <label class="form-label">Email (Username)</label>
                <input type="email" name="username" class="form-control" required>
                <small style="color:var(--text-muted); font-size:0.85rem;">
                    Must be a valid email address
                </small>
            </div>

            <div class="form-group">
                <label class="form-label">Password</label>
                <input type="password" name="password" class="form-control" required>
                <small style="color:var(--text-muted); font-size:0.85rem;">
                    Min 8 chars with uppercase, lowercase, number, and special character
                </small>
            </div>

            <button type="submit" class="btn btn-primary">
                <i class="fas fa-plus"></i> Create Student
            </button>
        </form>
    </div>
</div>

</body>
</html>

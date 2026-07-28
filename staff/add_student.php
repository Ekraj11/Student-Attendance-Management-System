<?php
require_once '../includes/db_connect.php';
require_once '../includes/auth_session.php';

checkRole(['staff']);

$teacher_id = $_SESSION['user_id'];
$message = '';
$error = '';

/* ===============================
   FETCH STAFF ASSIGNED CLASSES
================================ */
$stmt = $pdo->prepare("SELECT id, name FROM classes WHERE teacher_id = ?");
$stmt->execute([$teacher_id]);
$classes = $stmt->fetchAll();

/* ===============================
   HANDLE ADD STUDENT FORM
================================ */
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $full_name = trim($_POST['full_name']);
    $username  = trim($_POST['username']);
    $password  = $_POST['password'];
    $class_id  = $_POST['class_id'];

    if (!$full_name || !$username || !$password || !$class_id) {
        $error = "All fields are required.";
    } else {

        // SECURITY: check class belongs to staff
        $check = $pdo->prepare(
            "SELECT id FROM classes WHERE id = ? AND teacher_id = ?"
        );
        $check->execute([$class_id, $teacher_id]);

        if (!$check->fetch()) {
            $error = "Unauthorized class selection.";
        } else {

            try {
                $pdo->beginTransaction();

                // 1️⃣ Create student login
                $stmt = $pdo->prepare("
                    INSERT INTO users (username, password, full_name, role)
                    VALUES (?, ?, ?, 'student')
                ");
                $stmt->execute([
                    $username,
                    password_hash($password, PASSWORD_DEFAULT),
                    $full_name
                ]);

                $user_id = $pdo->lastInsertId();

                // 2️⃣ Assign student to class
                $stmt = $pdo->prepare("
                    INSERT INTO students (user_id, class_id)
                    VALUES (?, ?)
                ");
                $stmt->execute([$user_id, $class_id]);

                $pdo->commit();
                $message = "Student added successfully!";

            } catch (PDOException $e) {
                $pdo->rollBack();
                $error = "Error: Username already exists or DB error.";
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Add Student</title>
    <link rel="stylesheet" href="../assets/css/style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
</head>
<body>

<div class="dashboard-layout">
    <!-- SIDEBAR -->
    <nav class="sidebar">
        <h2 class="sidebar-title">Staff Portal</h2>
        <a href="dashboard.php" class="nav-link">
            <i class="fas fa-home"></i> My Classes
        </a>
        <a href="add_student.php" class="nav-link active">
            <i class="fas fa-user-plus"></i> Add Student
        </a>
        <a href="../logout.php" class="nav-link logout-link">
            <i class="fas fa-sign-out-alt"></i> Logout
        </a>
    </nav>

    <!-- MAIN CONTENT -->
    <main class="main-content">
        <h1>Add Student</h1>

        <?php if ($message): ?>
            <div class="alert alert-success"><?= htmlspecialchars($message) ?></div>
        <?php endif; ?>

        <?php if ($error): ?>
            <div class="alert alert-danger"><?= htmlspecialchars($error) ?></div>
        <?php endif; ?>

        <div class="card" style="max-width:500px;">
            <form method="POST">

                <div class="form-group">
                    <label>Full Name</label>
                    <input type="text" name="full_name" class="form-control" required>
                </div>

                <div class="form-group">
                    <label>Username</label>
                    <input type="text" name="username" class="form-control" required>
                </div>

                <div class="form-group">
                    <label>Password</label>
                    <input type="password" name="password" class="form-control" required>
                </div>

                <div class="form-group">
                    <label>Select Class</label>
                    <select name="class_id" class="form-control" required>
                        <option value="">-- Select Class --</option>
                        <?php foreach ($classes as $class): ?>
                            <option value="<?= $class['id']; ?>">
                                <?= htmlspecialchars($class['name']); ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <button type="submit" class="btn btn-primary">
                    <i class="fas fa-save"></i> Add Student
                </button>

            </form>
        </div>
    </main>
</div>

</body>
</html>

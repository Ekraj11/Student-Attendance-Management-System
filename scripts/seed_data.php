<?php
// scripts/seed_data.php
require_once __DIR__ . '/../includes/db_connect.php';

echo "Seeding data...\n";

$pass_hash = password_hash('password', PASSWORD_DEFAULT);

// Helper to create user
function createUser($pdo, $username, $role, $name, $hash)
{
    try {
        $stmt = $pdo->prepare("INSERT INTO users (username, password, full_name, role) VALUES (?, ?, ?, ?)");
        $stmt->execute([$username, $hash, $name, $role]);
        return $pdo->lastInsertId();
    } catch (Exception $e) {
        // Assume exists, fetch id
        $stmt = $pdo->prepare("SELECT id FROM users WHERE username = ?");
        $stmt->execute([$username]);
        return $stmt->fetchColumn();
    }
}

// 1. Create Staff
$t1 = createUser($pdo, 'teacher1', 'Staff', 'John Doe (Math)', $pass_hash);
$t2 = createUser($pdo, 'teacher2', 'Staff', 'Jane Smith (Science)', $pass_hash);

echo "Created Teachers.\n";

// 2. Create Students
$s1 = createUser($pdo, 'student1', 'student', 'Alice Johnson', $pass_hash);
$s2 = createUser($pdo, 'student2', 'student', 'Bob Wilson', $pass_hash);
$s3 = createUser($pdo, 'student3', 'student', 'Charlie Brown', $pass_hash);

echo "Created Students.\n";

// 3. Create Classes
function createClass($pdo, $name, $tid)
{
    $stmt = $pdo->prepare("INSERT INTO classes (name, teacher_id) VALUES (?, ?)");
    $stmt->execute([$name, $tid]);
    return $pdo->lastInsertId();
}

// Check if classes exist to avoid dupes on re-run
$stmt = $pdo->query("SELECT COUNT(*) FROM classes");
if ($stmt->fetchColumn() == 0) {
    $c1 = createClass($pdo, 'Grade 10 Mathematics', $t1);
    $c2 = createClass($pdo, 'Grade 10 Science', $t2);
    $c3 = createClass($pdo, 'Grade 11 Physics', $t2);
    echo "Created Classes.\n";

    // 4. Enroll Students
    $enroll = $pdo->prepare("INSERT INTO enrollments (student_id, class_id) VALUES (?, ?)");

    // Enroll S1, S2 in Math
    $enroll->execute([$s1, $c1]);
    $enroll->execute([$s2, $c1]);

    // Enroll S2, S3 in Science
    $enroll->execute([$s2, $c2]);
    $enroll->execute([$s3, $c2]);

    echo "Enrolled Students.\n";
} else {
    echo "Classes already exist, skipping class creation/enrollment.\n";
}

echo "Seeding Complete.\n";
echo "Default Password for all new users: 'password'\n";
?>
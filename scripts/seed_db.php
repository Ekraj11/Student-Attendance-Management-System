<?php
// scripts/seed_db.php
require_once __DIR__ . '/../includes/db_connect.php';

echo "Seeding database...\n";

// Create Admin User
$admin_user = 'admin';
$admin_pass = 'admin123';
$admin_hash = password_hash($admin_pass, PASSWORD_DEFAULT);

try {
    // Check if admin exists
    $stmt = $pdo->prepare("SELECT COUNT(*) FROM users WHERE username = ?");
    $stmt->execute([$admin_user]);

    if ($stmt->fetchColumn() == 0) {
        $stmt = $pdo->prepare("INSERT INTO users (username, password, full_name, role) VALUES (?, ?, ?, ?)");
        $stmt->execute([$admin_user, $admin_hash, 'System Admin', 'admin']);
        echo "Admin user created (user: admin, pass: admin123)\n";
    } else {
        echo "Admin user already exists.\n";
    }
} catch (PDOException $e) {
    echo "Error: " . $e->getMessage() . "\n";
}

echo "Done.\n";
?>
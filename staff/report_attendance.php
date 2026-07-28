<?php
require_once '../includes/db_connect.php';
require_once '../includes/auth_session.php';

checkRole(['staff']);

if (isset($_POST['download'])) {

    $student = $_POST['student_id'];
    $from = $_POST['from'];
    $to = $_POST['to'];

    header("Content-Type: text/csv");
    header("Content-Disposition: attachment; filename=attendance_report.csv");

    $out = fopen("php://output", "w");
    fputcsv($out, ['Date','Class','Status']);

    $stmt = $pdo->prepare("
        SELECT a.date, c.class_name, a.status
        FROM attendance a
        JOIN classes c ON c.id = a.class_id
        WHERE a.student_id = ? AND a.date BETWEEN ? AND ?
        ORDER BY a.date
    ");
    $stmt->execute([$student,$from,$to]);

    while ($row = $stmt->fetch()) {
        fputcsv($out, $row);
    }
    fclose($out);
    exit();
}

<?php
// includes/pdf_helper.php
// Simple PDF generator using HTML/CSS that can be printed to PDF

function generateAttendancePDF($data, $title = "Attendance Report") {
    ob_start();
    ?>
<!DOCTYPE html>
<html>
<head>
    <meta charset="UTF-8">
    <title><?= htmlspecialchars($title); ?></title>
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }
        @page {
            margin: 1cm;
        }
        body {
            font-family: Arial, sans-serif;
            font-size: 10pt;
            line-height: 1.4;
            color: #333;
        }
        .header {
            text-align: center;
            margin-bottom: 20px;
            padding-bottom: 15px;
            border-bottom: 3px solid #6366f1;
        }
        .header h1 {
            font-size: 24pt;
            color: #6366f1;
            margin-bottom: 5px;
        }
        .header p {
            font-size: 10pt;
            color: #666;
        }
        .info-section {
            margin-bottom: 20px;
            padding: 10px;
            background: #f8f9fa;
            border-radius: 5px;
        }
        .info-section p {
            margin: 5px 0;
        }
        table {
            width: 100%;
            border-collapse: collapse;
            margin: 20px 0;
        }
        th {
            background: #6366f1;
            color: white;
            padding: 10px;
            text-align: left;
            font-weight: bold;
        }
        td {
            padding: 8px 10px;
            border-bottom: 1px solid #ddd;
        }
        tr:nth-child(even) {
            background: #f8f9fa;
        }
        .summary {
            margin-top: 30px;
            padding: 15px;
            background: #f0f0f0;
            border-radius: 5px;
        }
        .summary h3 {
            margin-bottom: 10px;
            color: #6366f1;
        }
        .summary-grid {
            display: grid;
            grid-template-columns: repeat(4, 1fr);
            gap: 15px;
            margin-top: 10px;
        }
        .summary-item {
            text-align: center;
            padding: 10px;
            background: white;
            border-radius: 5px;
        }
        .summary-item .label {
            font-size: 9pt;
            color: #666;
            margin-bottom: 5px;
        }
        .summary-item .value {
            font-size: 18pt;
            font-weight: bold;
            color: #333;
        }
        .summary-item.present .value {
            color: #166534;
        }
        .summary-item.absent .value {
            color: #991b1b;
        }
        .summary-item.late .value {
            color: #92400e;
        }
        .summary-item.total .value {
            color: #6366f1;
        }
        .footer {
            margin-top: 30px;
            padding-top: 10px;
            border-top: 1px solid #ddd;
            text-align: center;
            font-size: 9pt;
            color: #666;
        }
        @media print {
            .no-print {
                display: none;
            }
        }
    </style>
</head>
<body>
    <div class="header">
        <h1><?= htmlspecialchars($title); ?></h1>
        <p>Generated on <?= date('F d, Y h:i A'); ?></p>
    </div>

    <?php if (isset($data['student_info'])): ?>
    <div class="info-section">
        <p><strong>Student Name:</strong> <?= htmlspecialchars($data['student_info']['name']); ?></p>
        <p><strong>Email:</strong> <?= htmlspecialchars($data['student_info']['email']); ?></p>
        <?php if (isset($data['period'])): ?>
        <p><strong>Period:</strong> <?= htmlspecialchars($data['period']); ?></p>
        <?php endif; ?>
    </div>
    <?php endif; ?>

    <?php if (isset($data['class_info'])): ?>
    <div class="info-section">
        <p><strong>Class:</strong> <?= htmlspecialchars($data['class_info']['name']); ?></p>
        <?php if (isset($data['class_info']['teacher'])): ?>
        <p><strong>Teacher:</strong> <?= htmlspecialchars($data['class_info']['teacher']); ?></p>
        <?php endif; ?>
        <?php if (isset($data['period'])): ?>
        <p><strong>Period:</strong> <?= htmlspecialchars($data['period']); ?></p>
        <?php endif; ?>
    </div>
    <?php endif; ?>

    <?php if (!empty($data['records'])): ?>
    <table>
        <thead>
            <tr>
                <?php foreach ($data['columns'] as $col): ?>
                <th><?= htmlspecialchars($col); ?></th>
                <?php endforeach; ?>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($data['records'] as $record): ?>
            <tr>
                <?php foreach ($record as $value): ?>
                <td><?= htmlspecialchars($value); ?></td>
                <?php endforeach; ?>
            </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
    <?php endif; ?>

    <?php if (isset($data['totals'])): ?>
    <div class="summary">
        <h3>Summary Statistics</h3>
        <div class="summary-grid">
            <div class="summary-item present">
                <div class="label">Present</div>
                <div class="value"><?= $data['totals']['present'] ?? 0; ?></div>
            </div>
            <div class="summary-item absent">
                <div class="label">Absent</div>
                <div class="value"><?= $data['totals']['absent'] ?? 0; ?></div>
            </div>
            <div class="summary-item late">
                <div class="label">Late</div>
                <div class="value"><?= $data['totals']['late'] ?? 0; ?></div>
            </div>
            <div class="summary-item total">
                <div class="label">Total</div>
                <div class="value"><?= $data['totals']['total'] ?? 0; ?></div>
            </div>
        </div>
        <?php if (isset($data['totals']['percentage'])): ?>
        <div style="margin-top: 15px; text-align: center;">
            <strong>Attendance Rate: <?= $data['totals']['percentage']; ?>%</strong>
        </div>
        <?php endif; ?>
    </div>
    <?php endif; ?>

    <div class="footer">
        <p>This is a system-generated report. For questions, contact your administrator.</p>
    </div>
</body>
</html>
    <?php
    return ob_get_clean();
}

function outputPDF($html, $filename = 'attendance_report.pdf') {
    header('Content-Type: text/html; charset=UTF-8');
    header('Content-Disposition: inline; filename="' . $filename . '"');
    echo $html;
    echo '<script>window.onload = function() { window.print(); }</script>';
    exit;
}






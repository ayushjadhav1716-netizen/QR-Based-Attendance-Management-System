<?php
session_start();
if (!isset($_SESSION['teacher'])) {
    header("Location: login.php");
    exit();
}

include 'db.php';
include 'attendance_report_service.php';

$filters = attendance_normalize_filters($_GET);
$months = attendance_semester_months();
$report = attendance_fetch_report($conn, $filters);
$range = $report['range'];
$subjectRows = $report['subject_wise'];
$overallRows = $report['overall'];

$subjectGroups = [];
foreach ($subjectRows as $row) {
    $subjectId = (int)$row['subject_id'];
    if (!isset($subjectGroups[$subjectId])) {
        $subjectGroups[$subjectId] = [
            'subject_name' => $row['subject_name'],
            'rows' => []
        ];
    }
    $subjectGroups[$subjectId]['rows'][] = $row;
}
ksort($subjectGroups);
foreach ($subjectGroups as &$group) {
    usort($group['rows'], function ($a, $b) {
        return $a['roll_no'] <=> $b['roll_no'];
    });
}
unset($group);

$selectedSubjectId = isset($_GET['subject_id']) ? (int)$_GET['subject_id'] : 0;
if ($selectedSubjectId > 0 && isset($subjectGroups[$selectedSubjectId])) {
    $subjectGroups = [$selectedSubjectId => $subjectGroups[$selectedSubjectId]];
}

$modeLabel = ($filters['mode'] === 'cumulative') ? 'Cumulative' : 'Monthly';
$monthLabel = $months[$filters['month']];
$fileName = "Attendance_" . $modeLabel . "_" . $monthLabel . "_" . $filters['year'] . "_" . $filters['batch'] . ".xls";
$fileName = preg_replace('/[^a-zA-Z0-9_.-]/', '_', $fileName);

header('Content-Type: application/vnd.ms-excel; charset=UTF-8');
header('Content-Disposition: attachment; filename="' . $fileName . '"');
header('Pragma: no-cache');
header('Expires: 0');

function h($v) {
    return htmlspecialchars((string)$v, ENT_QUOTES, 'UTF-8');
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <style>
        body { font-family: Calibri, Arial, sans-serif; color: #1e293b; }
        .title { text-align: center; margin-bottom: 10px; }
        .title h1 { margin: 0; font-size: 22px; }
        .title p { margin: 4px 0; color: #475569; }
        .meta { width: 100%; border-collapse: collapse; margin-bottom: 14px; }
        .meta td { border: 1px solid #cbd5e1; padding: 6px 8px; }
        .meta .key { background: #e2e8f0; font-weight: 700; width: 16%; }
        table.report { width: 100%; border-collapse: collapse; margin-bottom: 18px; }
        table.report th, table.report td { border: 1px solid #94a3b8; padding: 7px 8px; font-size: 11pt; }
        table.report th { background: #0f172a; color: #fff; font-weight: 700; }
        table.report tr:nth-child(even) td { background: #f8fafc; }
        .right { text-align: right; }
        .section { margin: 10px 0 6px; font-size: 14pt; font-weight: 700; color: #0f172a; }
    </style>
</head>
<body>
    <div class="title">
        <h1>Attendance Report</h1>
        <p>Semester Window: <?php echo h($range['start_label']); ?> to <?php echo h($range['end_label']); ?></p>
    </div>

    <table class="meta">
        <tr>
            <td class="key">Mode</td>
            <td><?php echo h($modeLabel); ?></td>
            <td class="key">Month</td>
            <td><?php echo h($monthLabel . ' ' . $filters['year']); ?></td>
        </tr>
        <tr>
            <td class="key">Batch</td>
            <td><?php echo h($filters['batch']); ?></td>
            <td class="key">Generated On</td>
            <td><?php echo h(date('d M Y h:i A')); ?></td>
        </tr>
    </table>

    <div class="section">A. Subject-wise Attendance</div>
    <?php if (count($subjectGroups) === 0): ?>
        <table class="report">
            <tbody>
                <tr><td>No data found.</td></tr>
            </tbody>
        </table>
    <?php else: ?>
        <?php foreach ($subjectGroups as $group): ?>
            <div style="font-weight:700; margin:8px 0 4px; color:#0f172a;">
                Subject: <?php echo h($group['subject_name']); ?>
            </div>
            <table class="report">
                <thead>
                    <tr>
                        <th>Roll No</th>
                        <th>Student Name</th>
                        <th>Batch</th>
                        <th class="right">Total Conducted</th>
                        <th class="right">Total Present</th>
                        <th class="right">Total Absent</th>
                        <th class="right">Attendance %</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($group['rows'] as $row): ?>
                        <tr>
                            <td><?php echo h($row['roll_no']); ?></td>
                            <td><?php echo h($row['student_name']); ?></td>
                            <td><?php echo h($row['batch']); ?></td>
                            <td class="right"><?php echo h($row['total_conducted']); ?></td>
                            <td class="right"><?php echo h($row['total_present']); ?></td>
                            <td class="right"><?php echo h($row['total_absent']); ?></td>
                            <td class="right"><?php echo h(number_format($row['attendance_pct'], 2)); ?>%</td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        <?php endforeach; ?>
    <?php endif; ?>

    <div class="section">B. Overall Attendance</div>
    <table class="report">
        <thead>
            <tr>
                <th>Roll No</th>
                <th>Student Name</th>
                <th>Batch</th>
                <th class="right">Total Classes</th>
                <th class="right">Total Present</th>
                <th class="right">Total Absent</th>
                <th class="right">Overall %</th>
            </tr>
        </thead>
        <tbody>
            <?php if (count($overallRows) === 0): ?>
                <tr><td colspan="7">No data found.</td></tr>
            <?php else: ?>
                <?php foreach ($overallRows as $row): ?>
                    <tr>
                        <td><?php echo h($row['roll_no']); ?></td>
                        <td><?php echo h($row['student_name']); ?></td>
                        <td><?php echo h($row['batch']); ?></td>
                        <td class="right"><?php echo h($row['total_classes']); ?></td>
                        <td class="right"><?php echo h($row['total_present']); ?></td>
                        <td class="right"><?php echo h($row['total_absent']); ?></td>
                        <td class="right"><?php echo h(number_format($row['overall_pct'], 2)); ?>%</td>
                    </tr>
                <?php endforeach; ?>
            <?php endif; ?>
        </tbody>
    </table>
</body>
</html>

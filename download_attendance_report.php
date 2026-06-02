<?php
include 'db.php';

function h($value) {
    return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
}

$subject_id = isset($_GET['subject_id']) ? (int)$_GET['subject_id'] : 0;
$slot_id = isset($_GET['slot_id']) ? (int)$_GET['slot_id'] : 0;
$day_name = isset($_GET['day_name']) ? trim($_GET['day_name']) : '';
$batch = isset($_GET['batch']) ? trim($_GET['batch']) : 'ALL';
$attendance_date = isset($_GET['attendance_date']) && $_GET['attendance_date'] !== ''
    ? trim($_GET['attendance_date'])
    : date('Y-m-d');

if ($subject_id <= 0 || $day_name === '') {
    http_response_code(400);
    die("Invalid request: subject_id and day_name are required.");
}

$subject_name = 'Unknown Subject';
$sub_stmt = $conn->prepare("SELECT subject_name FROM subjects WHERE subject_id = ?");
if ($sub_stmt) {
    $sub_stmt->bind_param("i", $subject_id);
    $sub_stmt->execute();
    $sub_result = $sub_stmt->get_result();
    if ($sub_result && $sub_result->num_rows > 0) {
        $subject_row = $sub_result->fetch_assoc();
        $subject_name = $subject_row['subject_name'];
    }
}

$rows = [];
$present_total = 0;
if ($slot_id > 0) {
    $sql = "SELECT
                s.roll_no,
                s.student_name,
                s.prn,
                MAX(a.attendance_time) AS attendance_time,
                CASE WHEN COUNT(a.attendance_id) > 0 THEN 'Present' ELSE 'Absent' END AS attendance_status
            FROM students s
            LEFT JOIN attendance a
              ON a.student_prn = s.prn
             AND a.timetable_slot_id = ?
             AND a.attendance_date = ?
            WHERE (? = 'ALL' OR s.batch = ?)
            GROUP BY s.prn, s.roll_no, s.student_name
            ORDER BY CAST(s.roll_no AS UNSIGNED) ASC, s.roll_no ASC";
    $stmt = $conn->prepare($sql);
} else {
    $sql = "SELECT
                s.roll_no,
                s.student_name,
                s.prn,
                MAX(a.attendance_time) AS attendance_time,
                CASE WHEN COUNT(a.attendance_id) > 0 THEN 'Present' ELSE 'Absent' END AS attendance_status
            FROM students s
            LEFT JOIN attendance a
              ON a.student_prn = s.prn
             AND a.subject_id = ?
             AND a.day_name = ?
             AND a.attendance_date = ?
            WHERE (? = 'ALL' OR s.batch = ?)
            GROUP BY s.prn, s.roll_no, s.student_name
            ORDER BY CAST(s.roll_no AS UNSIGNED) ASC, s.roll_no ASC";
    $stmt = $conn->prepare($sql);
}

if (!$stmt) {
    http_response_code(500);
    die("Unable to generate report.");
}

if ($slot_id > 0) {
    $stmt->bind_param("isss", $slot_id, $attendance_date, $batch, $batch);
} else {
    $stmt->bind_param("issss", $subject_id, $day_name, $attendance_date, $batch, $batch);
}

$stmt->execute();
$result = $stmt->get_result();
while ($row = $result->fetch_assoc()) {
    if ($row['attendance_status'] === 'Present') {
        $present_total++;
    }
    $rows[] = $row;
}

$subject_slug = preg_replace('/[^a-zA-Z0-9]+/', '_', $subject_name);
$day_slug = preg_replace('/[^a-zA-Z0-9]+/', '_', $day_name);
$date_slug = preg_replace('/[^a-zA-Z0-9]+/', '_', $attendance_date);
$filename = "Attendance_Report_{$subject_slug}_{$day_slug}_{$date_slug}.xls";

header('Content-Type: application/vnd.ms-excel; charset=UTF-8');
header('Content-Disposition: attachment; filename="' . $filename . '"');
header('Pragma: no-cache');
header('Expires: 0');

$report_date = date('d M Y', strtotime($attendance_date));
$generated_on = date('d M Y h:i A');
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <style>
        body {
            font-family: Calibri, Arial, sans-serif;
            font-size: 12pt;
            color: #1f2937;
            margin: 20px;
        }
        .report-title {
            text-align: center;
            margin-bottom: 10px;
        }
        .report-title h1 {
            margin: 0;
            font-size: 20pt;
            color: #0f172a;
        }
        .report-title p {
            margin: 4px 0 0;
            font-size: 11pt;
            color: #475569;
        }
        .meta-table {
            width: 100%;
            border-collapse: collapse;
            margin: 16px 0 18px;
        }
        .meta-table td {
            border: 1px solid #cbd5e1;
            padding: 8px 10px;
            font-size: 11pt;
        }
        .meta-key {
            background: #e2e8f0;
            font-weight: bold;
            width: 16%;
        }
        .main-table {
            width: 100%;
            border-collapse: collapse;
        }
        .main-table th, .main-table td {
            border: 1px solid #94a3b8;
            padding: 8px 10px;
            text-align: left;
        }
        .main-table th {
            background: #0f172a;
            color: #ffffff;
            font-size: 11pt;
            font-weight: bold;
        }
        .main-table tr:nth-child(even) td {
            background: #f8fafc;
        }
        .prn-cell {
            mso-number-format: "\@";
        }
        .center { text-align: center; }
        .signature-wrap {
            margin-top: 38px;
            width: 100%;
            border-collapse: collapse;
        }
        .signature-wrap td {
            width: 50%;
            font-size: 11pt;
            vertical-align: bottom;
        }
        .sig-line {
            margin-top: 40px;
            border-top: 1px solid #64748b;
            width: 220px;
            padding-top: 6px;
            text-align: center;
        }
    </style>
</head>
<body>
    <div class="report-title">
        <h1>Attendance Session Report</h1>
        <p>Department of Artificial Intelligence & Data Science</p>
    </div>

    <table class="meta-table">
        <tr>
            <td class="meta-key">Subject</td>
            <td><?php echo h($subject_name); ?></td>
            <td class="meta-key">Date</td>
            <td><?php echo h($report_date); ?></td>
        </tr>
        <tr>
            <td class="meta-key">Day</td>
            <td><?php echo h($day_name); ?></td>
            <td class="meta-key">Batch</td>
            <td><?php echo h($batch); ?></td>
        </tr>
        <tr>
            <td class="meta-key">Total Present</td>
            <td><?php echo h($present_total); ?></td>
            <td class="meta-key">Generated On</td>
            <td><?php echo h($generated_on); ?></td>
        </tr>
    </table>

    <table class="main-table">
        <thead>
            <tr>
                <th class="center">Sr. No.</th>
                <th class="center">Roll No</th>
                <th>Student Name</th>
                <th>PRN</th>
                <th class="center">Scan Time</th>
                <th class="center">Status</th>
            </tr>
        </thead>
        <tbody>
            <?php if (count($rows) === 0): ?>
                <tr>
                    <td colspan="6" class="center">No attendance records found for this session.</td>
                </tr>
            <?php else: ?>
                <?php $sr = 1; ?>
                <?php foreach ($rows as $row): ?>
                    <tr>
                        <td class="center"><?php echo h($sr++); ?></td>
                        <td class="center"><?php echo h($row['roll_no']); ?></td>
                        <td><?php echo h($row['student_name']); ?></td>
                        <td class="prn-cell"><?php echo h($row['prn']); ?></td>
                        <td class="center"><?php echo h($row['attendance_time'] ? date("h:i A", strtotime($row['attendance_time'])) : '-'); ?></td>
                        <td class="center"><?php echo h($row['attendance_status']); ?></td>
                    </tr>
                <?php endforeach; ?>
            <?php endif; ?>
        </tbody>
    </table>

    <table class="signature-wrap">
        <tr>
            <td>
                <div class="sig-line">Faculty Signature</div>
            </td>
            <td style="text-align:right;">
                <div class="sig-line" style="margin-left:auto;">HOD / Office Verification</div>
            </td>
        </tr>
    </table>
</body>
</html>

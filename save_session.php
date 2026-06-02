<?php
session_start();
if (!isset($_SESSION['teacher'])) {
    http_response_code(401);
    echo json_encode(['ok' => false, 'message' => 'Unauthorized.']);
    exit;
}

include 'db.php';

header('Content-Type: application/json; charset=UTF-8');

function respond($ok, $message, $session = null, $rows = []) {
    $presentTotal = 0;
    foreach ($rows as $row) {
        if (isset($row['status']) && $row['status'] === 'Present') {
            $presentTotal++;
        }
    }

    echo json_encode([
        'ok' => $ok,
        'message' => $message,
        'session' => $session,
        'present_total' => $presentTotal,
        'total' => count($rows),
        'rows' => $rows
    ]);
    exit;
}

$teacher_name = isset($_SESSION['teacher']) ? (string)$_SESSION['teacher'] : '';
$teacher_username = isset($_SESSION['teacher_username']) ? (string)$_SESSION['teacher_username'] : '';
$teacher_code = isset($_SESSION['teacher_code']) ? strtoupper((string)$_SESSION['teacher_code']) : '';
if ($teacher_code === '' && $teacher_username !== '') {
    $teacherParts = explode('_', $teacher_username);
    $teacher_code = strtoupper($teacherParts[0]);
}

$slot_id = isset($_GET['slot_id']) ? (int)$_GET['slot_id'] : 0;
$is_adjusted = isset($_GET['adjusted']) && (string)$_GET['adjusted'] === '1' ? 1 : 0;
$subject_id = isset($_GET['subject_id']) ? (int)$_GET['subject_id'] : 0;
$day_name = isset($_GET['day_name']) ? trim($_GET['day_name']) : '';
$batch = isset($_GET['batch']) ? trim($_GET['batch']) : 'ALL';
$attendance_date = isset($_GET['attendance_date']) && $_GET['attendance_date'] !== ''
    ? trim($_GET['attendance_date'])
    : date('Y-m-d');
$slot_start = null;
$slot_end = null;

if ($slot_id > 0) {
    $slot_stmt = $conn->prepare(
        "SELECT t.id, t.subject_id, t.day_name, t.batch_target, t.start_time, t.end_time, UPPER(COALESCE(t.teacher_code, '')) AS teacher_code
         FROM class_timetable t
         WHERE t.id = ?"
    );
    if (!$slot_stmt) {
        http_response_code(500);
        respond(false, 'Unable to validate timetable slot.');
    }
    $slot_stmt->bind_param("i", $slot_id);
    $slot_stmt->execute();
    $slot_result = $slot_stmt->get_result();
    if (!$slot_result || $slot_result->num_rows !== 1) {
        http_response_code(400);
        respond(false, 'Invalid timetable slot.');
    }

    $slot_row = $slot_result->fetch_assoc();
    if ($teacher_code !== '' && $slot_row['teacher_code'] !== '' && $slot_row['teacher_code'] !== $teacher_code && $is_adjusted !== 1) {
        http_response_code(403);
        respond(false, 'This slot does not belong to logged-in teacher.');
    }

    $subject_id = (int)$slot_row['subject_id'];
    $day_name = $slot_row['day_name'];
    $batch = $slot_row['batch_target'] !== '' ? $slot_row['batch_target'] : 'ALL';
    $slot_start = $slot_row['start_time'];
    $slot_end = $slot_row['end_time'];
}

if ($subject_id <= 0 || $day_name === '') {
    http_response_code(400);
    respond(false, 'Missing required parameters.');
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

if ($slot_id > 0 && $teacher_username !== '') {
    $session_stmt = $conn->prepare(
        "INSERT INTO lecture_sessions
            (teacher_username, teacher_name, teacher_code, timetable_slot_id, subject_id, batch_target, day_name, lecture_date, is_adjusted, start_time, end_time)
         VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
         ON DUPLICATE KEY UPDATE
            teacher_username = VALUES(teacher_username),
            teacher_name = VALUES(teacher_name),
            teacher_code = VALUES(teacher_code),
            is_adjusted = VALUES(is_adjusted),
            updated_at = CURRENT_TIMESTAMP"
    );
    if ($session_stmt) {
        $session_stmt->bind_param(
            "sssiisssiss",
            $teacher_username,
            $teacher_name,
            $teacher_code,
            $slot_id,
            $subject_id,
            $batch,
            $day_name,
            $attendance_date,
            $is_adjusted,
            $slot_start,
            $slot_end
        );
        $session_stmt->execute();
    }
}

$rows = [];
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
    respond(false, 'Failed to prepare final report query.');
}

if ($slot_id > 0) {
    $stmt->bind_param("isss", $slot_id, $attendance_date, $batch, $batch);
} else {
    $stmt->bind_param("issss", $subject_id, $day_name, $attendance_date, $batch, $batch);
}

$stmt->execute();
$result = $stmt->get_result();

while ($row = $result->fetch_assoc()) {
    $rows[] = [
        'roll_no' => $row['roll_no'],
        'student_name' => $row['student_name'],
        'prn' => $row['prn'],
        'attendance_time' => $row['attendance_time'] ? date("h:i A", strtotime($row['attendance_time'])) : '',
        'status' => $row['attendance_status']
    ];
}

$session = [
    'slot_id' => $slot_id,
    'subject_id' => $subject_id,
    'subject_name' => $subject_name,
    'day_name' => $day_name,
    'attendance_date' => $attendance_date,
    'batch' => $batch,
    'teacher_code' => $teacher_code,
    'is_adjusted' => $is_adjusted
];

respond(true, 'Session finalized and sorted by roll number.', $session, $rows);
?>

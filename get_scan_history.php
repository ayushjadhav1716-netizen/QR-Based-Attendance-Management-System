<?php
include 'db.php';
$sub_id = isset($_GET['subject_id']) ? (int)$_GET['subject_id'] : 0;
$slot_id = isset($_GET['slot_id']) ? (int)$_GET['slot_id'] : 0;
$day = isset($_GET['day']) ? trim($_GET['day']) : '';
$today = isset($_GET['attendance_date']) && $_GET['attendance_date'] !== '' ? trim($_GET['attendance_date']) : date('Y-m-d');

if ($slot_id > 0) {
    $sql = "SELECT s.roll_no, s.student_name, s.prn, a.attendance_time
            FROM attendance a
            JOIN students s ON a.student_prn = s.prn
            WHERE a.timetable_slot_id = ?
              AND a.attendance_date = ?
            ORDER BY a.attendance_id DESC";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("is", $slot_id, $today);
} else {
    $sql = "SELECT s.roll_no, s.student_name, s.prn, a.attendance_time
            FROM attendance a
            JOIN students s ON a.student_prn = s.prn
            WHERE a.subject_id = ?
              AND a.day_name = ?
              AND a.attendance_date = ?
            ORDER BY a.attendance_id DESC";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("iss", $sub_id, $day, $today);
}

$result = false;
if ($stmt) {
    $stmt->execute();
    $result = $stmt->get_result();
}

if($result && $result->num_rows > 0) {
    while($row = $result->fetch_assoc()) {
        $time = date("h:i A", strtotime($row['attendance_time']));
        echo "<tr>
                <td><b>{$row['roll_no']}</b></td>
                <td>{$row['student_name']}</td>
                <td>$time</td>
                <td><button class='btn-delete' onclick=\"deleteAttendance('{$row['prn']}')\">DELETE</button></td>
              </tr>";
    }
} else {
    echo "<tr><td colspan='4' style='text-align:center; color:#94a3b8;'>No scans yet. Start scanning...</td></tr>";
}
?>

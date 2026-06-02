<?php
include 'db.php';

if(isset($_POST['prn'])) {
    $prn = trim($_POST['prn']);
    $sub_id = (int)$_POST['subject_id'];
    $slot_id = isset($_POST['slot_id']) ? (int)$_POST['slot_id'] : 0;
    $day = isset($_POST['day']) ? trim($_POST['day']) : '';
    $today = isset($_POST['attendance_date']) && $_POST['attendance_date'] !== ''
        ? trim($_POST['attendance_date'])
        : date('Y-m-d');

    if ($slot_id > 0) {
        $sql = "DELETE FROM attendance
                WHERE student_prn = ?
                  AND subject_id = ?
                  AND timetable_slot_id = ?
                  AND attendance_date = ?";
        $stmt = $conn->prepare($sql);
        if ($stmt) {
            $stmt->bind_param("siis", $prn, $sub_id, $slot_id, $today);
            $stmt->execute();
        }
    } else {
        $sql = "DELETE FROM attendance
                WHERE student_prn = ?
                  AND subject_id = ?
                  AND day_name = ?
                  AND attendance_date = ?";
        $stmt = $conn->prepare($sql);
        if ($stmt) {
            $stmt->bind_param("siss", $prn, $sub_id, $day, $today);
            $stmt->execute();
        }
    }
    echo "Deleted";
}
?>

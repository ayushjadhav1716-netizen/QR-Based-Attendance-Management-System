<?php
include 'db.php';

if (isset($_POST['prn'])) {
    $prn = trim($_POST['prn']);
    $subject_id = (int)$_POST['subject_id'];
    $slot_id = isset($_POST['slot_id']) ? (int)$_POST['slot_id'] : 0;
    $batch = $_POST['batch'];
    $day_name = $_POST['day_name']; // IMPORTANT: This must match the day on dashboard
    $today = isset($_POST['attendance_date']) && $_POST['attendance_date'] !== ''
        ? trim($_POST['attendance_date'])
        : date('Y-m-d');

    // 1. Get student info and batch
    $stmt = $conn->prepare("SELECT student_name, batch FROM students WHERE prn = ?");
    $stmt->bind_param("s", $prn);
    $stmt->execute();
    $res = $stmt->get_result();

    if ($row = $res->fetch_assoc()) {
        $name = $row['student_name'];
        $s_batch = $row['batch'];

        // 2. Batch check for practicals
        if ($batch != 'ALL' && $s_batch != $batch) {
            echo "Error: $name belongs to $s_batch. Wrong batch!";
            exit;
        }

        // 3. STRICT Duplicate check (Checks PRN + Subject + Day + Date)
        if ($slot_id > 0) {
            $check = $conn->prepare("SELECT attendance_id FROM attendance WHERE student_prn=? AND subject_id=? AND day_name=? AND attendance_date=? AND timetable_slot_id=?");
            $check->bind_param("sissi", $prn, $subject_id, $day_name, $today, $slot_id);
        } else {
            $check = $conn->prepare("SELECT attendance_id FROM attendance WHERE student_prn=? AND subject_id=? AND day_name=? AND attendance_date=?");
            $check->bind_param("siss", $prn, $subject_id, $day_name, $today);
        }
        $check->execute();

        if ($check->get_result()->num_rows > 0) {
            echo "Already Marked: $name is Present for this timeslot.";
        } else {
            // 4. Insert with explicit Day Name + Slot Id (when available)
            if ($slot_id > 0) {
                $ins = $conn->prepare("INSERT INTO attendance (student_prn, subject_id, timetable_slot_id, day_name, attendance_date, status) VALUES (?, ?, ?, ?, ?, 'Present')");
                $ins->bind_param("siiss", $prn, $subject_id, $slot_id, $day_name, $today);
            } else {
                $ins = $conn->prepare("INSERT INTO attendance (student_prn, subject_id, day_name, attendance_date, status) VALUES (?, ?, ?, ?, 'Present')");
                $ins->bind_param("siss", $prn, $subject_id, $day_name, $today);
            }
            $ins->execute();
            echo "Success: $name marked Present!";
        }
    } else {
        echo "Error: Invalid PRN ($prn)";
    }
}
?>

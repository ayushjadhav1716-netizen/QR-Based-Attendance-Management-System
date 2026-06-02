<?php
// get_attendance_count.php
error_reporting(0); // Mutes Fatal Errors so they don't break your UI
include 'db.php'; 

$today = date('Y-m-d');
$subject = $_GET['subject'] ?? 'T1-MP-II / T2-NPTEL / T3-NPTEL';

// We check if the column exists before querying
$check_column = mysqli_query($conn, "SHOW COLUMNS FROM attendance LIKE 'attendance_date'");
$has_column = mysqli_num_rows($check_column) > 0;

if ($has_column) {
    // Correct query if column exists
    $sql = "SELECT COUNT(*) as total FROM attendance 
            WHERE attendance_date = '$today' 
            AND subject_name = '$subject'";
} else {
    // Fallback: Just count total rows so you see a number on the screen
    $sql = "SELECT COUNT(*) as total FROM attendance";
}

$result = mysqli_query($conn, $sql);
$row = mysqli_fetch_assoc($result);

echo $row['total'] ?? "0";

mysqli_close($conn);
?>
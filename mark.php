<?php
include 'db.php';

// Catch the subject from the URL and the PRN from the QR Scanner
$subject = $_GET['sub']; 
$prn = $_POST['prn']; 
$date = date('Y-m-d');
$time = date('H:i:s');

// 1. Prevent duplicate scans for the SAME subject on the SAME day
$check = mysqli_query($conn, "SELECT id FROM attendance WHERE prn='$prn' AND subject='$subject' AND date='$date'");

if (mysqli_num_rows($check) > 0) {
    echo "Duplicate: Attendance already marked for $subject today.";
} else {
    // 2. Insert the fresh record
    $sql = "INSERT INTO attendance (prn, subject, date, time, status) 
            VALUES ('$prn', '$subject', '$date', '$time', 'Present')";
    
    if(mysqli_query($conn, $sql)) {
        echo "Successfully marked Present for $subject";
    } else {
        echo "Database Error: " . mysqli_error($conn);
    }
}
?>
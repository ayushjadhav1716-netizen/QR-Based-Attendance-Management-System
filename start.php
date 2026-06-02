<?php
include("db.php");

// Get values from URL
$timetable_id = $_GET['id'];
$date = $_GET['date'];
?>

<!DOCTYPE html>
<html>
<head>
    <title>Start Lecture</title>
</head>

<body>

<h2>Lecture Started</h2>

<p><b>Timetable ID:</b> <?php echo $timetable_id; ?></p>
<p><b>Date:</b> <?php echo $date; ?></p>

<br>

<!-- 🔥 IMPORTANT LINK -->
<a href="scan.html?timetable_id=<?php echo $timetable_id; ?>&date=<?php echo $date; ?>">
    <button style="padding:10px; font-size:16px;">Start QR Scanner</button>
</a>

</body>
</html>

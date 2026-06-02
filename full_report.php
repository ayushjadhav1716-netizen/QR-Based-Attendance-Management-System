<?php
include("db.php");

$query = "
SELECT 
    students.name,
    students.prn,
    timetable.subject,
    timetable.start_time,
    timetable.end_time,
    attendance.date,
    attendance.status
FROM attendance
JOIN students ON attendance.prn = students.prn
JOIN timetable ON attendance.timetable_id = timetable.id
ORDER BY attendance.date DESC
";

$result = mysqli_query($conn, $query);
?>

<h2>Full Attendance Report</h2>

<table border="1">
<tr>
    <th>Name</th>
    <th>PRN</th>
    <th>Subject</th>
    <th>Time</th>
    <th>Date</th>
    <th>Status</th>
</tr>

<?php while($row = mysqli_fetch_assoc($result)) { ?>
<tr>
    <td><?php echo $row['name']; ?></td>
    <td><?php echo $row['prn']; ?></td>
    <td><?php echo $row['subject']; ?></td>
    <td><?php echo $row['start_time'] . " - " . $row['end_time']; ?></td>
    <td><?php echo $row['date']; ?></td>
    <td><?php echo $row['status']; ?></td>
</tr>
<?php } ?>

</table>

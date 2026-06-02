<?php
include("db.php");

$query = "
SELECT 
    students.name,
    students.prn,
    COUNT(attendance.id) AS total_days,
    SUM(attendance.status = 'present') AS present_days,
    (SUM(attendance.status = 'present') / COUNT(attendance.id)) * 100 AS percentage
FROM students
LEFT JOIN attendance ON students.prn = attendance.prn
GROUP BY students.prn
HAVING percentage < 30
";

$result = mysqli_query($conn, $query);
?>

<!DOCTYPE html>
<html>
<head>
    <title>Critical Attendance List</title>
</head>
<body>

<h2>Critical Students (Below 30%)</h2>

<table border="1">
<tr>
    <th>Name</th>
    <th>PRN</th>
    <th>Total Days</th>
    <th>Present</th>
    <th>Percentage</th>
</tr>

<?php while($row = mysqli_fetch_assoc($result)) { ?>
<tr style="color:red;">
    <td><?php echo $row['name']; ?></td>
    <td><?php echo $row['prn']; ?></td>
    <td><?php echo $row['total_days']; ?></td>
    <td><?php echo $row['present_days']; ?></td>
    <td><?php echo round($row['percentage'],2); ?>%</td>
</tr>
<?php } ?>

</table>

</body>
</html>

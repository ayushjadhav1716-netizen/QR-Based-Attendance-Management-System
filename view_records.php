<?php 
include 'db.php'; 
?>
<!DOCTYPE html>
<html>
<head>
    <title>Live Attendance Logs</title>
    <style>
        body { font-family: sans-serif; padding: 20px; background: #f4f7f6; }
        table { width: 100%; border-collapse: collapse; background: white; border-radius: 8px; overflow: hidden; }
        th, td { padding: 12px; border: 1px solid #ddd; text-align: left; }
        th { background: #2c3e50; color: white; }
        tr:nth-child(even) { background: #f9f9f9; }
        .timestamp { color: #7f8c8d; font-size: 0.9em; }
    </style>
</head>
<body>
    <h2>Live Attendance Logs - <?php echo date('d-M-Y'); ?></h2>
    <table>
        <tr>
            <th>Time</th>
            <th>Roll No</th>
            <th>Student Name</th>
            <th>Subject</th>
            <th>Status</th>
        </tr>
        <?php
        $sql = "SELECT a.attendance_time, s.roll_no, s.student_name, sub.subject_name 
                FROM attendance a
                JOIN students s ON a.student_prn = s.prn
                JOIN subjects sub ON a.subject_id = sub.subject_id
                WHERE a.attendance_date = CURDATE()
                ORDER BY a.attendance_time DESC";
        
        $result = $conn->query($sql);
        while($row = $result->fetch_assoc()) {
            echo "<tr>
                    <td class='timestamp'>{$row['attendance_time']}</td>
                    <td>{$row['roll_no']}</td>
                    <td>{$row['student_name']}</td>
                    <td>{$row['subject_name']}</td>
                    <td><b style='color:green;'>Present</b></td>
                  </tr>";
        }
        ?>
    </table>
    <br>
    <a href="dashboard.php" style="text-decoration:none; color:#3498db;">← Back to Dashboard</a>
</body>
</html>
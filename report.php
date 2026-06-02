<?php
include 'db.php';

function capped_percentage($present, $total) {
    if ((int)$total <= 0) {
        return 0.0;
    }
    $effectivePresent = max(0, min((int)$present, (int)$total));
    return round(($effectivePresent / $total) * 100, 2);
}

echo "<html><head><title>Attendance Report</title>
<style>
    table { width: 90%; margin: auto; border-collapse: collapse; font-family: Arial; }
    th, td { padding: 10px; border: 1px solid #ddd; text-align: center; }
    th { background: #333; color: white; }
    .red { color: red; font-weight: bold; }
    .green { color: green; font-weight: bold; }
</style></head><body>";

echo "<h1 style='text-align:center;'>Subject-Wise Attendance Report</h1>";

// 1. Get the list of subjects from your table
$sub_query = mysqli_query($conn, "SELECT * FROM subjects");

while($subject = mysqli_fetch_assoc($sub_query)) {
    $s_name = $subject['subject_name'];
    $total_lectures = $subject['total_lectures'];

    echo "<h3>Report for: $s_name (Total Lectures: $total_lectures)</h3>";
    echo "<table><tr><th>Roll No</th><th>Name</th><th>Attended</th><th>Percentage</th><th>Status</th></tr>";

    // 2. Calculate attendance for each student for this specific subject
    $sql = "SELECT s.roll_no, s.name, COUNT(a.id) as count 
            FROM students s 
            LEFT JOIN attendance a ON s.prn = a.prn AND a.subject = '$s_name'
            GROUP BY s.roll_no";

    $result = mysqli_query($conn, $sql);
    while($row = mysqli_fetch_assoc($result)) {
        $attended = $row['count'];
        $percent = capped_percentage($attended, $total_lectures);
        
        // 3. Apply the 75% Rule
        $status = ($percent < 75) ? "DEFAULTER" : "OK";
        $class = ($percent < 75) ? "red" : "green";

        echo "<tr class='$class'>
                <td>".$row['roll_no']."</td>
                <td>".$row['name']."</td>
                <td>$attended</td>
                <td>".round($percent, 2)."%</td>
                <td>$status</td>
              </tr>";
    }
    echo "</table><br><hr>";
}
echo "</body></html>";
?>

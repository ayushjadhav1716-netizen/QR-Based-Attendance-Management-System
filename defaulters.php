<?php
include 'db.php';

function capped_percentage($present, $total) {
    if ((int)$total <= 0) {
        return 0.0;
    }
    $effectivePresent = max(0, min((int)$present, (int)$total));
    return round(($effectivePresent / $total) * 100, 2);
}

// 1. Get the subject we want to check (e.g., DL)
$check_subject = 'DL'; 

// 2. Get the total lectures for that subject from our 'subjects' table
$subject_query = mysqli_query($conn, "SELECT total_lectures FROM subjects WHERE subject_name = '$check_subject'");
$subject_data = mysqli_fetch_assoc($subject_query);
$total_possible = $subject_data['total_lectures'];

echo "<h2>Defaulter List for: $check_subject (Total Lectures: $total_possible)</h2>";
echo "<table border='1'>
<tr>
    <th>Roll No</th>
    <th>Name</th>
    <th>Attended</th>
    <th>Percentage</th>
    <th>Status</th>
</tr>";

// 3. Count attendance for each student for THIS subject
$sql = "SELECT s.roll_no, s.name, COUNT(a.id) as attended_count 
        FROM students s
        LEFT JOIN attendance a ON s.prn = a.prn AND a.subject = '$check_subject'
        GROUP BY s.roll_no";

$result = mysqli_query($conn, $sql);

while($row = mysqli_fetch_assoc($result)) {
    $attended = $row['attended_count'];
    
    // Calculate Percentage: (Attended / Total) * 100
    $percentage = capped_percentage($attended, $total_possible);

    // Determine if they are a defaulter (Below 75%)
    $color = ($percentage < 75) ? "red" : "black";
    $status = ($percentage < 75) ? "DEFAULTER" : "OK";

    echo "<tr style='color: $color;'>
            <td>".$row['roll_no']."</td>
            <td>".$row['name']."</td>
            <td>$attended</td>
            <td>$percentage%</td>
            <td>$status</td>
          </tr>";
}
echo "</table>";
?>

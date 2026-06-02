<?php
include 'db.php'; 

// 1. Open the file
$filename = "students.csv"; 
$handle = fopen($filename, "r");

// 2. Skip the header row (Roll No, Name, etc.)
fgetcsv($handle);

$count = 0;
while (($data = fgetcsv($handle, 1000, ",")) !== FALSE) {
    // We skip index 0 and 1 because of the leading commas in your file
    // Index 2 = Roll No, Index 3 = Name, Index 4 = PRN
    $roll_no = mysqli_real_escape_string($conn, $data[2]); 
    $name    = mysqli_real_escape_string($conn, $data[3]);
    $prn     = mysqli_real_escape_string($conn, $data[4]);

    if(!empty($roll_no)) {
        $sql = "INSERT INTO students (roll_no, name, prn) VALUES ('$roll_no', '$name', '$prn')";
        mysqli_query($conn, $sql);
        $count++;
    }
}

fclose($handle);
echo "<h1>Success! $count Students imported to your database.</h1>";
echo "<br><a href='view_students.php'>Click here to see the Professional Table</a>";
?>
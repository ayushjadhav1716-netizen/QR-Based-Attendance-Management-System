<?php
// monthly_report.php
include 'db.php';

function capped_percentage($present, $total) {
    if ((int)$total <= 0) {
        return 0.0;
    }
    $effectivePresent = max(0, min((int)$present, (int)$total));
    return round(($effectivePresent / $total) * 100, 1);
}

// 1. Define Semester VI Subjects & Conducted Counts
$subjects = [
    'CNS' => 40, 
    'DS'  => 35, 
    'AI'  => 30, 
    'WT'  => 25
];

// Calculate Grand Total of Conducted Lectures
$grand_total_conducted = array_sum($subjects);
$start_date = '2026-03-01';
$end_date   = '2026-03-31';

// 2. The Power Query: Fetches total scans across all subjects for each student
$sql = "SELECT s.*, 
        (SELECT COUNT(*) FROM attendance a 
         WHERE a.roll_no = s.roll_no 
         AND a.date BETWEEN '$start_date' AND '$end_date') as total_attended 
        FROM students s ORDER BY s.roll_no ASC";

$result = mysqli_query($conn, $sql);

$safe = []; $defaulter = []; $critical = [];

if ($result) {
    while($row = mysqli_fetch_assoc($result)) {
        // SEM V LOGIC: (Total Attended / Grand Total Conducted)
        $total_attended = $row['total_attended'];
        $pct = capped_percentage($total_attended, $grand_total_conducted);
        
        $row['percentage'] = $pct;
        $row['display_name'] = $row['name'] ?? $row['student_name'] ?? 'Roll: '.$row['roll_no'];

        // Categorization based on Dept Standards
        if ($pct >= 75) $safe[] = $row;
        elseif ($pct >= 30) $defaulter[] = $row;
        else $critical[] = $row;
    }
}
?>

<div class="analytics-container" style="font-family: 'Plus Jakarta Sans'; padding: 20px;">
    <div style="background: #0f172a; color: white; padding: 20px; border-radius: 15px; margin-bottom: 30px; display: flex; justify-content: space-between; align-items: center;">
        <div>
            <h2 style="margin: 0;">Sem VI Consolidated Analysis</h2>
            <p style="margin: 5px 0 0; opacity: 0.7;">Based on Semester V Weighted Logic</p>
        </div>
        <div style="text-align: center; border-left: 1px solid #334155; padding-left: 20px;">
            <small style="text-transform: uppercase; font-weight: 800; font-size: 0.6em;">Total Load</small>
            <div style="font-size: 1.5em; font-weight: 800;"><?php echo $grand_total_conducted; ?> Lecs</div>
        </div>
    </div>

    <div style="display: grid; grid-template-columns: 1fr 1fr 1fr; gap: 20px; margin-bottom: 30px;">
        <div style="background: #f0fdf4; border: 1px solid #dcfce7; padding: 20px; border-radius: 15px; text-align: center;">
            <h1 style="color: #166534; margin: 0;"><?php echo count($safe); ?></h1>
            <p style="font-weight: 800; color: #166534; font-size: 0.8em;">SAFE ZONE</p>
        </div>
        <div style="background: #fffbeb; border: 1px solid #fef3c7; padding: 20px; border-radius: 15px; text-align: center;">
            <h1 style="color: #92400e; margin: 0;"><?php echo count($defaulter); ?></h1>
            <p style="font-weight: 800; color: #92400e; font-size: 0.8em;">DEFAULTERS</p>
        </div>
        <div style="background: #fef2f2; border: 1px solid #fee2e2; padding: 20px; border-radius: 15px; text-align: center;">
            <h1 style="color: #991b1b; margin: 0;"><?php echo count($critical); ?></h1>
            <p style="font-weight: 800; color: #991b1b; font-size: 0.8em;">CRITICAL</p>
        </div>
    </div>
</div>

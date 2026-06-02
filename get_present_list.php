<?php
// get_present_list.php
include 'db.php';

$subject = $_GET['subject'] ?? 'CNS';
$today = date('Y-m-d');

/** * POWERFUL SQL JOIN: 
 * We link 'attendance' (a) with 'students' (s) 
 * We use CAST to ensure Roll 2 comes before Roll 10
 */
$sql = "SELECT a.roll_no, s.name, s.prn, a.time 
        FROM attendance a
        INNER JOIN students s ON a.roll_no = s.roll_no
        WHERE a.subject_name LIKE '%$subject%' 
        AND a.date = '$today'
        ORDER BY CAST(a.roll_no AS UNSIGNED) ASC";

$result = mysqli_query($conn, $sql);
?>

<table style="width: 100%; border-collapse: collapse; text-align: left; font-family: 'Plus Jakarta Sans', sans-serif;">
    <thead>
        <tr style="background: #f8fafc; border-bottom: 2px solid #e2e8f0;">
            <th style="padding: 15px; color: #64748b; font-weight: 800; font-size: 0.75em; text-transform: uppercase;">Roll No</th>
            <th style="padding: 15px; color: #64748b; font-weight: 800; font-size: 0.75em; text-transform: uppercase;">Student Full Name</th>
            <th style="padding: 15px; color: #64748b; font-weight: 800; font-size: 0.75em; text-transform: uppercase;">PRN Number</th>
            <th style="padding: 15px; color: #64748b; font-weight: 800; font-size: 0.75em; text-transform: uppercase;">In-Time</th>
        </tr>
    </thead>
    <tbody>
        <?php if(mysqli_num_rows($result) > 0): ?>
            <?php while($row = mysqli_fetch_assoc($result)): ?>
            <tr style="border-bottom: 1px solid #f1f5f9; transition: background 0.2s;" onmouseover="this.style.background='#fcfdfe'" onmouseout="this.style.background='transparent'">
                <td style="padding: 15px; font-weight: 800; color: #2563eb;"><?php echo $row['roll_no']; ?></td>
                <td style="padding: 15px; font-weight: 600; color: #1e293b;"><?php echo $row['name']; ?></td>
                <td style="padding: 15px; font-family: 'JetBrains Mono', monospace; color: #64748b; font-size: 0.9em;"><?php echo $row['prn']; ?></td>
                <td style="padding: 15px; font-size: 0.85em; font-weight: 700; color: #94a3b8;"><?php echo date("h:i A", strtotime($row['time'])); ?></td>
            </tr>
            <?php endwhile; ?>
        <?php else: ?>
            <tr>
                <td colspan="4" style="padding: 50px; text-align: center;">
                    <div style="color: #94a3b8; font-weight: 600;">No students recorded for <?php echo date('d M Y'); ?>.</div>
                    <small style="color: #cbd5e1;">Start scanning to build the list.</small>
                </td>
            </tr>
        <?php endif; ?>
    </tbody>
</table>

<div style="margin-top: 20px; padding-top: 20px; border-top: 1px solid #f1f5f9; text-align: right; color: #94a3b8; font-size: 0.75em; font-weight: 600;">
    Generated on <?php echo date("d-m-Y H:i:s"); ?> | AI & Data Science Portal
</div>
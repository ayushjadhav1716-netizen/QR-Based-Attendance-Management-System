<?php
// student_list.php
include 'db.php';

// Fetch all students - using * is safer while we debug column names
$query = "SELECT * FROM students ORDER BY roll_no ASC";
$result = mysqli_query($conn, $query);

if (!$result) {
    echo "<div style='padding:20px; color:red; background:#fee2e2; border-radius:10px;'>
            <strong>Database Error:</strong> " . mysqli_error($conn) . "
          </div>";
    exit();
}
?>

<div class="directory-container" style="padding: 10px; font-family: 'Plus Jakarta Sans', sans-serif;">
    <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 25px;">
        <div>
            <h2 style="margin: 0; font-weight: 800; color: #0f172a; font-size: 1.5rem;">Student Directory</h2>
            <p style="margin: 5px 0 0 0; color: #64748b; font-size: 0.9rem;">Manage and view all registered students in AI & DS.</p>
        </div>
        <div style="background: #f1f5f9; padding: 8px 15px; border-radius: 8px; font-weight: 700; color: #475569; font-size: 0.85rem;">
            Total Students: <?php echo mysqli_num_rows($result); ?>
        </div>
    </div>

    <div style="background: white; border-radius: 16px; box-shadow: 0 4px 6px -1px rgba(0,0,0,0.05); border: 1px solid #e2e8f0; overflow: hidden;">
        <table style="width: 100%; border-collapse: collapse; text-align: left;">
            <thead>
                <tr style="background: #f8fafc; border-bottom: 2px solid #f1f5f9;">
                    <th style="padding: 16px; font-size: 0.8rem; text-transform: uppercase; letter-spacing: 0.05em; color: #64748b;">Roll No</th>
                    <th style="padding: 16px; font-size: 0.8rem; text-transform: uppercase; letter-spacing: 0.05em; color: #64748b;">Full Name</th>
                    <th style="padding: 16px; font-size: 0.8rem; text-transform: uppercase; letter-spacing: 0.05em; color: #64748b;">PRN Number</th>
                    <th style="padding: 16px; font-size: 0.8rem; text-transform: uppercase; letter-spacing: 0.05em; color: #64748b;">Batch</th>
                </tr>
            </thead>
            <tbody>
                <?php while($row = mysqli_fetch_assoc($result)): ?>
                <tr style="border-bottom: 1px solid #f1f5f9; transition: background 0.2s;" onmouseover="this.style.background='#fcfdfe'" onmouseout="this.style.background='transparent'">
                    <td style="padding: 16px; font-weight: 700; color: #0f172a;"><?php echo $row['roll_no']; ?></td>
                    <td style="padding: 16px; font-weight: 600; color: #1e293b;">
                        <?php 
                            // SAFE CHECK: Tries multiple common column names
                            echo $row['name'] ?? $row['student_name'] ?? $row['full_name'] ?? 'Unknown Student'; 
                        ?>
                    </td>
                    <td style="padding: 16px; color: #64748b; font-family: monospace; font-size: 0.95rem;">
                        <?php echo $row['prn'] ?? 'N/A'; ?>
                    </td>
                    <td style="padding: 16px;">
                        <span style="background: #eff6ff; color: #2563eb; padding: 5px 12px; border-radius: 20px; font-size: 0.75rem; font-weight: 800;">
                            <?php echo $row['batch'] ?? 'General'; ?>
                        </span>
                    </td>
                </tr>
                <?php endwhile; ?>
            </tbody>
        </table>
    </div>
</div>
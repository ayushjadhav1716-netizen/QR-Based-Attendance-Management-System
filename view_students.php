<?php include 'db.php'; ?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Student Directory | AI & DS</title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;600;700&display=swap" rel="stylesheet">
    <style>
        :root {
            --sidebar-bg: #0f172a;
            --main-bg: #f8fafc;
            --primary-blue: #2563eb;
            --accent-gold: #f59e0b;
            --text-dark: #1e293b;
        }

        body { font-family: 'Inter', sans-serif; margin: 0; display: flex; background: var(--main-bg); height: 100vh; overflow: hidden; }

        /* Sidebar */
        .sidebar { width: 280px; background: var(--sidebar-bg); color: white; height: 100vh; display: flex; flex-direction: column; padding: 20px 0; border-right: 1px solid rgba(255,255,255,0.05); }
        .nav-item { padding: 16px 30px; display: block; text-decoration: none; color: #94a3b8; font-size: 14px; font-weight: 500; transition: 0.3s; }
        .nav-item:hover { background: #1e293b; color: white; }
        .nav-item.active { background: var(--primary-blue); color: white; border-radius: 0 30px 30px 0; margin-right: 15px; }

        /* Content */
        .main-content { flex: 1; padding: 40px; overflow-y: auto; }
        .header-section { display: flex; justify-content: space-between; align-items: center; margin-bottom: 30px; }
        
        /* Directory Card */
        .directory-card { background: white; border-radius: 24px; padding: 0; box-shadow: 0 10px 25px rgba(0,0,0,0.03); overflow: hidden; border: 1px solid #e2e8f0; }
        
        .card-header { padding: 25px 35px; background: linear-gradient(90deg, #fff, #fefce8); border-bottom: 1px solid #e2e8f0; display: flex; justify-content: space-between; align-items: center; }
        .card-header h2 { margin: 0; font-size: 22px; color: var(--text-dark); }

        table { width: 100%; border-collapse: collapse; }
        th { text-align: left; padding: 18px 35px; background: #f8fafc; color: #64748b; font-size: 11px; text-transform: uppercase; letter-spacing: 1.5px; border-bottom: 1px solid #e2e8f0; }
        td { padding: 16px 35px; border-bottom: 1px solid #f1f5f9; font-size: 14px; color: var(--text-dark); }
        tr:hover { background: #fffbeb; transition: 0.2s; }

        .batch-pill { padding: 5px 12px; border-radius: 6px; font-weight: 700; font-size: 11px; }
        .t1 { background: #dcfce7; color: #166534; }
        .t2 { background: #fef9c3; color: #854d0e; }
        .t3 { background: #dbeafe; color: #1e40af; }

        .prn-text { font-family: 'Courier New', monospace; color: var(--primary-blue); font-weight: 600; }
        .roll-circle { background: var(--sidebar-bg); color: white; padding: 4px 10px; border-radius: 50px; font-size: 12px; font-weight: 700; }

        .back-btn { background: var(--accent-gold); color: #000; padding: 10px 20px; border-radius: 10px; text-decoration: none; font-weight: 700; font-size: 13px; transition: 0.3s; box-shadow: 0 4px 10px rgba(245, 158, 11, 0.2); }
        .back-btn:hover { transform: scale(1.05); background: #d97706; color: #fff; }
    </style>
</head>
<body>

<div class="sidebar">
    <div style="text-align:center; padding:20px; margin-bottom: 20px;">
        <h2 style="margin:0;">AI & DS</h2>
        <p style="font-size:10px; color:#94a3b8; letter-spacing:1px;">MANAGEMENT SYSTEM</p>
    </div>
    <a href="dashboard.php" class="nav-item">📊 Dashboard Stats</a>
    <a href="view_timetable.php" class="nav-item">📅 Class Timetable</a>
    <a href="view_students.php" class="nav-item active">👥 Student Directory</a>
    <a href="attendance_reports.php" class="nav-item">Attendance Reports</a>
</div>

<div class="main-content">
    <div class="header-section">
        <div>
            <h1 style="margin:0; font-size: 28px;">Student Directory</h1>
            <p style="color: #64748b; margin: 5px 0;">Managing 67 Active Students of TY B.Tech</p>
        </div>
        <a href="dashboard.php" class="back-btn">← RETURN TO DASHBOARD</a>
    </div>

    <div class="directory-card">
        <div class="card-header">
            <h2>Official Academic Roll Call</h2>
            <div style="font-size: 13px; font-weight: 600; color: var(--accent-gold);">Batch Split: T1(23), T2(22), T3(22)</div>
        </div>
        <table>
            <thead>
                <tr>
                    <th>Roll No</th>
                    <th>Full Name</th>
                    <th>PRN Number</th>
                    <th>Allotted Batch</th>
                </tr>
            </thead>
            <tbody>
                <?php
                $sql = "SELECT roll_no, student_name, prn, batch FROM students ORDER BY roll_no ASC";
                $result = $conn->query($sql);
                while($row = $result->fetch_assoc()) {
                    $b_class = strtolower($row['batch']);
                    echo "<tr>
                        <td><span class='roll-circle'>{$row['roll_no']}</span></td>
                        <td><b>{$row['student_name']}</b></td>
                        <td class='prn-text'>{$row['prn']}</td>
                        <td><span class='batch-pill $b_class'>{$row['batch']}</span></td>
                    </tr>";
                }
                ?>
            </tbody>
        </table>
    </div>
</div>

</body>
</html>

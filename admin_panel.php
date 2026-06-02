<?php
session_start();
include 'db.php';

// 1. Define the $page variable at the absolute top to prevent warnings
$page = $_GET['page'] ?? 'stats'; 

// 2. Security Check (Ensures only logged-in teachers can enter)
if (!isset($_SESSION['teacher'])) {
    header("Location: login.php");
    exit();
}
$teacher = $_SESSION['teacher'];
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>AI & DS | Academic Portal</title>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;600;800&display=swap" rel="stylesheet">
    <style>
        :root { --primary: #2563eb; --dark: #0f172a; --bg: #f8fafc; }
        body { font-family: 'Plus Jakarta Sans', sans-serif; margin: 0; display: flex; height: 100vh; background: var(--bg); color: #1e293b; overflow: hidden; }
        
        /* Sidebar Styling */
        .sidebar { width: 280px; background: var(--dark); color: white; padding: 30px 20px; display: flex; flex-direction: column; }
        .dept-brand { text-align: center; margin-bottom: 40px; border-bottom: 1px solid rgba(255,255,255,0.1); padding-bottom: 20px; }
        .dept-name { font-size: 0.7em; color: #94a3b8; letter-spacing: 1px; font-weight: 800; margin-top: 5px; line-height: 1.4; }
        
        .nav-link { display: flex; align-items: center; gap: 12px; padding: 14px 18px; color: #94a3b8; text-decoration: none; border-radius: 12px; margin-bottom: 8px; transition: 0.3s; font-weight: 600; font-size: 0.9em; }
        .nav-link:hover { background: rgba(255,255,255,0.05); color: white; }
        .nav-link.active { background: var(--primary); color: white; box-shadow: 0 10px 20px rgba(37, 99, 235, 0.2); }

        /* Main Workspace Area */
        .main { flex: 1; display: flex; flex-direction: column; overflow: hidden; }
        .header { background: white; padding: 20px 40px; display: flex; justify-content: space-between; align-items: center; border-bottom: 1px solid #e2e8f0; }
        .content { flex: 1; padding: 35px; overflow-y: auto; background: #f1f5f9; }
        
        .badge { background: #dcfce7; color: #166534; padding: 4px 12px; border-radius: 20px; font-size: 0.7em; font-weight: 800; margin-left: 10px; vertical-align: middle; }
        .logout { margin-top: auto; padding: 14px 18px; color: #f87171; border: 1px solid #f87171; border-radius: 10px; text-decoration: none; text-align: center; font-weight: 700; transition: 0.3s; display: block; width: 100%; box-sizing: border-box; cursor: pointer; }
        .logout:hover { background: #f87171; color: white; border-color: #f87171; transform: translateY(-2px); box-shadow: 0 4px 12px rgba(248, 113, 113, 0.3); }
    </style>
</head>
<body>

    <div class="sidebar">
        <div class="dept-brand">
            <div style="font-size: 1.5em; font-weight: 800;">AI & DS</div>
            <div class="dept-name">DEPT. OF ARTIFICIAL INTELLIGENCE<br>& DATA SCIENCE</div>
        </div>

        <nav>
            <a href="?page=stats" class="nav-link <?php echo ($page=='stats' || $page=='')?'active':''; ?>">📊 Dashboard Stats</a>
            <a href="?page=timetable" class="nav-link <?php echo $page=='timetable'?'active':''; ?>">🗓️ Class Timetable</a>
            <a href="?page=monthly" class="nav-link <?php echo $page=='monthly'?'active':''; ?>">📈 Monthly Analytics</a>
            <a href="?page=students" class="nav-link <?php echo $page=='students'?'active':''; ?>">👥 Student Directory</a>
        </nav>

        <a href="logout.php" class="logout" onclick="return confirm('Are you sure you want to logout from the system?');">🔓 System Logout</a>
    </div>

    <div class="main">
        <div class="header">
            <div>
                <span style="color: #64748b; font-size: 0.85em;">Faculty Member:</span>
                <div style="font-weight: 800; font-size: 1.1em; color: var(--dark);">
                    <?php echo $teacher; ?> <span class="badge">CLASS TEACHER</span>
                </div>
            </div>
            <div style="text-align: right;">
                <div style="font-weight: 800; color: var(--dark); font-size: 1em;"><?php echo date('l, d M Y'); ?></div>
                <div style="font-size: 0.8em; color: #94a3b8; font-weight: 600;">TY B.Tech | Semester VI</div>
            </div>
        </div>

        <div class="content">
            <?php 
                // CRITICAL FIX: The Switch Logic
                switch($page) {
                    case 'timetable': 
                        include 'view_timetable.php'; 
                        break;
                    case 'monthly': 
                        include 'monthly_report.php'; 
                        break;
                    case 'students': 
                        include 'student_list.php'; // This now loads correctly
                        break;
                    case 'scan': 
                        include 'scan.php'; 
                        break;
                    case 'stats':
                    default: 
                        include 'dashboard_stats.php'; 
                        break;
                }
            ?>
        </div>
    </div>

</body>
</html>
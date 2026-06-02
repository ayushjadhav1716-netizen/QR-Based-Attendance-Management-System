<?php
session_start();

header("Cache-Control: no-store, no-cache, must-revalidate, max-age=0");
header("Cache-Control: post-check=0, pre-check=0", false);
header("Pragma: no-cache");

include 'db.php';

// 1. SESSION PROTECTION: Kick out unauthorized users
if (!isset($_SESSION['teacher'])) {
    header("Location: login.php");
    exit();
}
$teacher = $_SESSION['teacher'];
$teacher_username = isset($_SESSION['teacher_username']) ? $_SESSION['teacher_username'] : '';
$teacher_code = isset($_SESSION['teacher_code']) ? strtoupper((string)$_SESSION['teacher_code']) : '';
if ($teacher_code === '' && $teacher_username !== '') {
    $username_parts = explode('_', $teacher_username);
    $teacher_code = strtoupper($username_parts[0]);
}

// 2. LOGIC: Date and Day Management
$selected_day = isset($_GET['day']) ? $_GET['day'] : date('l');
$full_date = date('l, d M Y');

// 3. DATABASE HELPER: Get Live Count for the specific slot
function getLiveCount($conn, $subject_id, $batch_target, $viewing_day, $slot_id = 0) {
    $today = date('Y-m-d');
    if ($slot_id > 0) {
        if ($batch_target === 'ALL') {
            $sql = "SELECT COUNT(*) AS total
                    FROM attendance
                    WHERE timetable_slot_id = ? AND attendance_date = ?";
            $stmt = $conn->prepare($sql);
            if (!$stmt) {
                return 0;
            }
            $stmt->bind_param("is", $slot_id, $today);
        } else {
            $sql = "SELECT COUNT(*) AS total
                    FROM attendance a
                    JOIN students s ON a.student_prn = s.prn
                    WHERE a.timetable_slot_id = ? AND a.attendance_date = ? AND s.batch = ?";
            $stmt = $conn->prepare($sql);
            if (!$stmt) {
                return 0;
            }
            $stmt->bind_param("iss", $slot_id, $today, $batch_target);
        }
    } else {
        if ($batch_target == 'ALL') {
            $sql = "SELECT COUNT(*) as total FROM attendance
                    WHERE subject_id = ? AND day_name = ? AND attendance_date = ?";
            $stmt = $conn->prepare($sql);
            if (!$stmt) {
                return 0;
            }
            $stmt->bind_param("iss", $subject_id, $viewing_day, $today);
        } else {
            $sql = "SELECT COUNT(*) as total FROM attendance a
                    JOIN students s ON a.student_prn = s.prn
                    WHERE a.subject_id = ? AND a.day_name = ? AND a.attendance_date = ? AND s.batch = ?";
            $stmt = $conn->prepare($sql);
            if (!$stmt) {
                return 0;
            }
            $stmt->bind_param("isss", $subject_id, $viewing_day, $today, $batch_target);
        }
    }

    $stmt->execute();
    $result = $stmt->get_result();
    if (!$result) {
        return 0;
    }
    $row = $result->fetch_assoc();
    return $row ? (int)$row['total'] : 0;
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>AI & DS | Faculty Portal</title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;600;700;800&display=swap" rel="stylesheet">
    <style>
        :root { --sidebar-bg: #0f172a; --main-bg: #f8fafc; --primary-blue: #2563eb; --text-dark: #1e293b; --text-muted: #64748b; }
        body { font-family: 'Inter', sans-serif; margin: 0; display: flex; background: var(--main-bg); color: var(--text-dark); height: 100vh; overflow: hidden; }

        /* --- SIDEBAR --- */
        .sidebar { width: 280px; background: var(--sidebar-bg); color: white; height: 100vh; display: flex; flex-direction: column; flex-shrink: 0; }
        .dept-logo { padding: 40px 25px; text-align: center; border-bottom: 1px solid #1e293b; }
        .dept-logo h2 { margin: 0; font-size: 24px; font-weight: 800; }
        .dept-logo p { font-size: 10px; color: #94a3b8; text-transform: uppercase; margin-top: 5px; letter-spacing: 1px; }

        .nav-list { flex: 1; padding: 20px 0; }
        .nav-item { padding: 16px 30px; display: flex; align-items: center; text-decoration: none; color: #94a3b8; font-size: 14px; font-weight: 600; transition: 0.3s; }
        .nav-item:hover { background: #1e293b; color: white; }
        .nav-item.active { background: var(--primary-blue); color: white; }

        /* FIXED LOGOUT SECTION */
        .logout-section { padding: 25px; border-top: 1px solid #1e293b; margin-top: auto; }
        .logout-btn { 
            display: block; width: 100%; padding: 12px; background: rgba(239, 68, 68, 0.1); 
            color: #ef4444; text-align: center; text-decoration: none; border-radius: 10px; 
            font-weight: 800; font-size: 12px; border: 1px solid rgba(239, 68, 68, 0.2); transition: 0.3s; 
        }
        .logout-btn:hover { background: #ef4444; color: white; }

        /* --- MAIN CONTENT --- */
        .main-content { flex: 1; padding: 40px; overflow-y: auto; }
        .top-header { display: flex; justify-content: space-between; align-items: center; margin-bottom: 40px; }
        .badge-teacher { background: #dcfce7; color: #166534; padding: 4px 12px; border-radius: 20px; font-size: 11px; font-weight: 700; text-transform: uppercase; margin-left: 10px; }

        .session-card { 
            background: white; border-radius: 20px; padding: 25px; margin-bottom: 15px; 
            display: flex; justify-content: space-between; align-items: center; 
            box-shadow: 0 4px 6px -1px rgba(0,0,0,0.05); border: 1px solid #e2e8f0; transition: 0.3s;
        }
        .session-card:hover { transform: translateY(-3px); border-color: var(--primary-blue); }

        .time-box { background: #f1f5f9; padding: 10px 20px; border-radius: 10px; font-weight: 700; font-size: 13px; color: var(--text-muted); min-width: 130px; text-align: center; border: 1px solid #e2e8f0; }
        .session-info { flex: 1; padding: 0 30px; }
        .session-info h3 { margin: 0; font-size: 18px; color: #0f172a; }
        .session-info p { margin: 5px 0 0; font-size: 10px; color: #94a3b8; font-weight: 700; text-transform: uppercase; }

        .stat-box { text-align: right; padding-right: 30px; }
        .stat-box b { font-size: 24px; color: var(--primary-blue); display: block; }
        .stat-box span { font-size: 10px; font-weight: 800; color: #cbd5e1; text-transform: uppercase; }

        .btn-scan { background: #0f172a; color: white; padding: 12px 22px; border-radius: 10px; text-decoration: none; font-weight: 700; font-size: 12px; transition: 0.3s; text-transform: uppercase; }
        .btn-scan:hover { background: var(--primary-blue); }
        .btn-adjust { background: #f59e0b; color: #111827; padding: 12px 22px; border-radius: 10px; text-decoration: none; font-weight: 800; font-size: 12px; transition: 0.3s; text-transform: uppercase; }
        .btn-adjust:hover { background: #fbbf24; }
        .section-title { font-weight: 800; letter-spacing: -0.5px; margin: 30px 0 8px; }
        .section-sub { color: #64748b; font-size: 13px; margin: 0 0 18px; }

        select { padding: 10px 20px; border-radius: 10px; border: 1px solid #e2e8f0; font-weight: 600; cursor: pointer; margin-bottom: 30px; background: white; }

        /* --- RESPONSIVE MOBILE LAYOUT --- */
        @media (max-width: 768px) {
            body { flex-direction: column; height: auto; overflow: visible; }
            .sidebar { width: 100%; height: auto; flex-shrink: 1; }
            .nav-list { display: flex; flex-wrap: wrap; justify-content: center; padding: 10px 0; }
            .nav-item { padding: 10px 15px; font-size: 13px; }
            .logout-section { padding: 15px; }
            
            .main-content { padding: 20px; overflow-y: visible; }
            .top-header { flex-direction: column; align-items: flex-start; gap: 15px; margin-bottom: 25px; }
            .top-header > div { text-align: left !important; }
            
            .session-card { flex-direction: column; align-items: flex-start; gap: 15px; position: relative; padding: 20px; }
            .time-box { text-align: left; padding: 8px 15px; }
            .session-info { padding: 0; }
            .stat-box { position: absolute; right: 20px; top: 20px; text-align: right; }
            .btn-scan { width: 100%; text-align: center; box-sizing: border-box; margin-top: 10px; }
        }
    </style>
</head>
<body>

<div class="sidebar">
    <div class="dept-logo">
        <h2>AI & DS</h2>
        <p>YTC Faculty Portal</p>
    </div>
    
    <div class="nav-list">
        <a href="dashboard.php" class="nav-item active">📊 Dashboard Stats</a>
        <a href="view_timetable.php" class="nav-item">📅 Class Timetable</a>
        <a href="attendance_reports.php" class="nav-item">Attendance Reports</a>
        <a href="view_students.php" class="nav-item">👥 Student Directory</a>
    </div>

    <div class="logout-section">
        <a href="logout.php" onclick="return confirm('Confirm Logout?');" class="logout-btn">SYSTEM LOGOUT</a>
    </div>
</div>

<div class="main-content">
    <div class="top-header">
        <div>
            <span style="color: var(--text-muted); font-size: 13px;">Faculty In-Charge:</span><br>
            <b><?php echo htmlspecialchars($teacher); ?></b> <span class="badge-teacher">Class Teacher</span>
        </div>
        <div style="text-align: right;">
            <b style="font-size: 18px;"><?php echo $full_date; ?></b><br>
            <span style="color: var(--text-muted); font-size: 12px; font-weight: 600;">TY B.Tech | Semester VI</span>
        </div>
    </div>

    <h1 style="font-weight: 800; letter-spacing: -1px; margin-bottom: 5px;">My Lecture Timetable</h1>
    <p style="color: #64748b; font-size: 13px; margin-bottom: 30px;">Showing slots mapped to <b><?php echo htmlspecialchars($teacher_code); ?></b>. Select the correct timeslot to start attendance for that lecture only.</p>
    
    <form method="GET">
        <select name="day" onchange="this.form.submit()">
            <?php 
            foreach(['Monday','Tuesday','Wednesday','Thursday','Friday'] as $d) {
                $sel = ($selected_day == $d) ? 'selected' : '';
                echo "<option value='$d' $sel>$d</option>";
            }
            ?>
        </select>
    </form>

    <div class="sessions-list">
        <?php
        $sql = "SELECT t.*, s.subject_name
                FROM class_timetable t
                LEFT JOIN subjects s ON t.subject_id = s.subject_id
                WHERE t.day_name = ?
                  AND UPPER(COALESCE(t.teacher_code, '')) = ?
                ORDER BY t.start_time ASC";
        $stmt = $conn->prepare($sql);
        $result = false;
        if ($stmt) {
            $stmt->bind_param("ss", $selected_day, $teacher_code);
            $stmt->execute();
            $result = $stmt->get_result();
        }

        if($result && $result->num_rows > 0) {
            while($row = $result->fetch_assoc()) {
                $sub_id = $row['subject_id'];
                $batch = $row['batch_target'];
                $slot_id = (int)$row['id'];
                $slot_label = $row['subject_name'] ? $row['subject_name'] : 'TPC / Library';
                $is_non_scan_slot = empty($row['subject_id']);
                $p_count = $is_non_scan_slot ? null : getLiveCount($conn, $sub_id, $batch, $selected_day, $slot_id);
                $total = ($batch == 'ALL') ? 67 : ($batch == 'T1' ? 23 : 22);
                $time = date("h:i A", strtotime($row['start_time'])) . " - " . date("h:i A", strtotime($row['end_time']));
                ?>
                <div class="session-card">
                    <div class="time-box"><?php echo $time; ?></div>
                    <div class="session-info">
                        <h3><?php echo ($batch != 'ALL' ? "($batch) " : "") . htmlspecialchars($slot_label); ?></h3>
                        <p>
                            Slot ID <?php echo $slot_id; ?> | Teacher <?php echo htmlspecialchars($teacher_code); ?>
                            <?php if ($is_non_scan_slot): ?> | TPC / Library Session<?php endif; ?>
                        </p>
                    </div>
                    <div class="stat-box">
                        <?php if ($is_non_scan_slot): ?>
                            <b>--</b>
                            <span>NO SCAN</span>
                        <?php else: ?>
                            <b><?php echo $p_count; ?><span> / <?php echo $total; ?></span></b>
                            <span>PRESENT</span>
                        <?php endif; ?>
                    </div>
                    <?php if ($is_non_scan_slot): ?>
                        <span class="btn-scan" style="background:#94a3b8; cursor:not-allowed;">TPC / Library</span>
                    <?php else: ?>
                        <a href="scan.php?slot_id=<?php echo $slot_id; ?>&subject_id=<?php echo $sub_id; ?>&id=<?php echo $sub_id; ?>&batch=<?php echo urlencode($batch); ?>&day_name=<?php echo urlencode($selected_day); ?>" class="btn-scan">Activate Scan</a>
                    <?php endif; ?>
                </div>
                <?php
            }
        } else {
            echo "<div style='background:white; padding:40px; border-radius:15px; text-align:center; color:#94a3b8; font-weight:600;'>No sessions scheduled for $selected_day for teacher code " . htmlspecialchars($teacher_code) . ".</div>";
        }
        ?>
    </div>

    <h2 class="section-title">Extra / Adjusted Lectures</h2>
    <p class="section-sub">Use this when a faculty member is on leave and you are taking their lecture. This attendance will be saved against that exact slot.</p>
    <div class="sessions-list">
        <?php
        $extra_sql = "SELECT t.*, s.subject_name
                      FROM class_timetable t
                      JOIN subjects s ON t.subject_id = s.subject_id
                      WHERE t.day_name = ?
                        AND UPPER(COALESCE(t.teacher_code, '')) <> ?
                      ORDER BY t.start_time ASC";
        $extra_stmt = $conn->prepare($extra_sql);
        $extra_result = false;
        if ($extra_stmt) {
            $extra_stmt->bind_param("ss", $selected_day, $teacher_code);
            $extra_stmt->execute();
            $extra_result = $extra_stmt->get_result();
        }

        if ($extra_result && $extra_result->num_rows > 0) {
            while ($row = $extra_result->fetch_assoc()) {
                $sub_id = (int)$row['subject_id'];
                $batch = $row['batch_target'];
                $slot_id = (int)$row['id'];
                $p_count = getLiveCount($conn, $sub_id, $batch, $selected_day, $slot_id);
                $total = ($batch == 'ALL') ? 67 : ($batch == 'T1' ? 23 : 22);
                $time = date("h:i A", strtotime($row['start_time'])) . " - " . date("h:i A", strtotime($row['end_time']));
                ?>
                <div class="session-card">
                    <div class="time-box"><?php echo $time; ?></div>
                    <div class="session-info">
                        <h3><?php echo ($batch != 'ALL' ? "($batch) " : "") . $row['subject_name']; ?></h3>
                        <p>Original: <?php echo htmlspecialchars(strtoupper((string)$row['teacher_code'])); ?> | Adjusted by: <?php echo htmlspecialchars($teacher_code); ?></p>
                    </div>
                    <div class="stat-box">
                        <b><?php echo $p_count; ?><span> / <?php echo $total; ?></span></b>
                        <span>PRESENT</span>
                    </div>
                    <a href="scan.php?adjusted=1&slot_id=<?php echo $slot_id; ?>&subject_id=<?php echo $sub_id; ?>&id=<?php echo $sub_id; ?>&batch=<?php echo urlencode($batch); ?>&day_name=<?php echo urlencode($selected_day); ?>" class="btn-adjust">Take Adjusted Attendance</a>
                </div>
                <?php
            }
        } else {
            echo "<div style='background:white; padding:24px; border-radius:15px; text-align:center; color:#94a3b8; font-weight:600;'>No adjustment slots available for $selected_day.</div>";
        }
        ?>
    </div>
</div>
</body>
</html>

<?php
session_start();
if (!isset($_SESSION['teacher'])) {
    header("Location: login.php");
    exit();
}

include 'db.php';

$teacher_code = isset($_SESSION['teacher_code']) ? strtoupper((string)$_SESSION['teacher_code']) : '';
if ($teacher_code === '' && isset($_SESSION['teacher_username'])) {
    $parts = explode('_', (string)$_SESSION['teacher_username']);
    $teacher_code = strtoupper($parts[0]);
}

// Backward-compatible query parsing:
// old links send "id", newer links send "subject_id".
$current_slot_id = isset($_GET['slot_id']) ? (int)$_GET['slot_id'] : 0;
$is_adjusted = isset($_GET['adjusted']) && (string)$_GET['adjusted'] === '1';
$current_subject = isset($_GET['subject_id']) ? (int)$_GET['subject_id'] : (isset($_GET['id']) ? (int)$_GET['id'] : 0);
$current_batch = isset($_GET['batch']) && $_GET['batch'] !== '' ? $_GET['batch'] : 'ALL';
$current_day = isset($_GET['day_name']) && $_GET['day_name'] !== '' ? $_GET['day_name'] : date('l');
$current_date_iso = date('Y-m-d');
$current_date_label = date('d M Y');
$current_time_window = '';

if ($current_slot_id > 0) {
    $slot_stmt = $conn->prepare(
        "SELECT t.id, t.subject_id, t.day_name, t.batch_target, t.start_time, t.end_time, UPPER(COALESCE(t.teacher_code, '')) AS teacher_code, s.subject_name
         FROM class_timetable t
         JOIN subjects s ON s.subject_id = t.subject_id
         WHERE t.id = ?"
    );
    if ($slot_stmt) {
        $slot_stmt->bind_param("i", $current_slot_id);
        $slot_stmt->execute();
        $slot_result = $slot_stmt->get_result();
        if ($slot_result && $slot_result->num_rows === 1) {
            $slot = $slot_result->fetch_assoc();
            if ($teacher_code !== '' && $slot['teacher_code'] !== '' && $slot['teacher_code'] !== $teacher_code && !$is_adjusted) {
                http_response_code(403);
                die("You are not authorized to open this slot. Use adjusted lecture option.");
            }

            $current_subject = (int)$slot['subject_id'];
            $current_batch = $slot['batch_target'] !== '' ? $slot['batch_target'] : 'ALL';
            $current_day = $slot['day_name'];
            $current_time_window = date("h:i A", strtotime($slot['start_time'])) . " - " . date("h:i A", strtotime($slot['end_time']));
        }
    }
}

if ($current_subject <= 0) {
    http_response_code(400);
    die("Invalid subject id.");
}

$sub_name = "Unknown Subject";
$sub_stmt = $conn->prepare("SELECT subject_name FROM subjects WHERE subject_id = ?");
if ($sub_stmt) {
    $sub_stmt->bind_param("i", $current_subject);
    $sub_stmt->execute();
    $sub_result = $sub_stmt->get_result();
    if ($sub_result && $sub_result->num_rows > 0) {
        $row = $sub_result->fetch_assoc();
        $sub_name = $row['subject_name'];
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Live Scanner | <?php echo htmlspecialchars($sub_name); ?></title>
    <script src="https://unpkg.com/html5-qrcode"></script>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;600;700&display=swap" rel="stylesheet">
    <style>
        :root { --navy: #0f172a; --blue: #2563eb; --gold: #f59e0b; --red: #ef4444; }
        body {
            font-family: 'Inter', sans-serif;
            margin: 0;
            background: #eef1f5;
            display: flex;
            flex-direction: column;
            align-items: center;
            padding: 20px;
        }
        .scan-header { text-align: center; margin-bottom: 20px; }
        .scan-header h2 { margin: 0 0 8px; color: var(--navy); font-size: 44px; }
        .batch-tag { background: var(--gold); padding: 4px 12px; border-radius: 6px; font-size: 12px; font-weight: 700; }
        .sound-tools {
            display: flex;
            justify-content: center;
            align-items: center;
            gap: 10px;
            flex-wrap: wrap;
            margin-bottom: 16px;
        }
        .sound-btn {
            background: #0f172a;
            color: #fff;
            border: none;
            border-radius: 10px;
            padding: 10px 16px;
            font-size: 13px;
            font-weight: 700;
            cursor: pointer;
        }
        .sound-status {
            font-size: 12px;
            font-weight: 700;
            color: #64748b;
            background: #fff;
            border: 1px solid #d4d9e1;
            border-radius: 999px;
            padding: 8px 12px;
        }

        #reader {
            width: 100%;
            max-width: 420px;
            background: white;
            border-radius: 18px;
            border: 1px solid #d4d9e1;
            overflow: hidden;
            box-shadow: 0 8px 18px rgba(0,0,0,0.08);
        }

        .history-container {
            width: 100%;
            max-width: 900px;
            margin-top: 30px;
            background: white;
            border-radius: 22px;
            padding: 25px;
            box-shadow: 0 4px 12px rgba(0,0,0,0.04);
        }
        .history-container h3 {
            margin-top: 0;
            display: flex;
            justify-content: space-between;
            align-items: center;
            color: #0f172a;
            font-size: 40px;
        }

        table { width: 100%; border-collapse: collapse; margin-top: 10px; }
        th {
            text-align: left;
            font-size: 12px;
            text-transform: uppercase;
            color: #64748b;
            padding: 10px;
            border-bottom: 2px solid #e2e8f0;
            background: #f8fafc;
            letter-spacing: 0.5px;
        }
        td {
            padding: 12px 10px;
            border-bottom: 1px solid #f1f5f9;
            font-size: 20px;
        }
        tbody tr:nth-child(even) td {
            background: #fbfdff;
        }
        tbody tr:hover td {
            background: #f1f5f9;
        }
        .btn-delete {
            color: #ef4444;
            cursor: pointer;
            border: none;
            background: none;
            font-weight: 700;
            font-size: 14px;
        }

        .success-toast {
            background: #dcfce7;
            color: #166534;
            padding: 14px;
            border-radius: 10px;
            margin-bottom: 12px;
            display: none;
            width: 100%;
            max-width: 420px;
            text-align: center;
            font-weight: 600;
        }

        .finish-wrap { text-align: center; margin-top: 20px; }
        .action-buttons {
            display: flex;
            justify-content: center;
            flex-wrap: wrap;
            gap: 12px;
        }
        .finish-btn {
            background: var(--navy);
            color: white;
            padding: 10px 24px;
            border-radius: 10px;
            border: none;
            cursor: pointer;
            font-weight: 700;
            font-size: 14px;
        }
        .download-btn {
            background: #2563eb;
            color: white;
            padding: 10px 24px;
            border-radius: 10px;
            border: none;
            cursor: pointer;
            font-weight: 700;
            font-size: 14px;
        }
    </style>
</head>
<body>
    <div class="scan-header">
        <h2><?php echo htmlspecialchars($sub_name); ?></h2>
        <p>
            <span class="batch-tag"><?php echo htmlspecialchars($current_batch); ?></span>
            <?php if ($is_adjusted): ?> | <span class="batch-tag" style="background:#ef4444;color:#fff;">ADJUSTED LECTURE</span><?php endif; ?>
            | <?php echo htmlspecialchars($current_day); ?>
            <?php if ($current_time_window !== ''): ?> | <?php echo htmlspecialchars($current_time_window); ?><?php endif; ?>
            | <?php echo htmlspecialchars($current_date_label); ?>
        </p>
    </div>

    <div id="success-msg" class="success-toast"></div>
    <div class="sound-tools">
        <button type="button" class="sound-btn" onclick="enableSound()">Enable Sound</button>
        <span id="sound-status" class="sound-status">Sound off. Tap Enable Sound once.</span>
    </div>
    <div id="reader"></div>

    <div class="history-container">
        <h3>Live Attendance Log <span id="log-count" style="color:var(--blue); font-size:38px;">(0)</span></h3>
        <table>
            <thead>
                <tr>
                    <th>Roll No</th>
                    <th>Student Name</th>
                    <th>Time</th>
                    <th>Action</th>
                </tr>
            </thead>
            <tbody id="attendance-list"></tbody>
        </table>
        <div class="finish-wrap">
            <div class="action-buttons">
                <button onclick="saveAndFinishSession()" class="finish-btn">SAVE & FINISH SESSION</button>
                <button onclick="downloadAttendance()" class="download-btn">DOWNLOAD SORTED ATTENDANCE LIST</button>
            </div>
        </div>
    </div>

    <script>
        const CURRENT_SUBJECT = <?php echo json_encode($current_subject); ?>;
        const CURRENT_SLOT = <?php echo json_encode($current_slot_id); ?>;
        const IS_ADJUSTED = <?php echo $is_adjusted ? '1' : '0'; ?>;
        const CURRENT_BATCH = <?php echo json_encode($current_batch); ?>;
        const CURRENT_DAY = <?php echo json_encode($current_day); ?>;
        const CURRENT_DATE = <?php echo json_encode($current_date_iso); ?>;
        const BEEP_URL = "assets/scan-beep.wav?v=20260514b";
        let lastScanned = "";
        let audioUnlocked = false;
        let beepAudio = null;

        function loadHistory() {
            fetch(`get_scan_history.php?subject_id=${encodeURIComponent(CURRENT_SUBJECT)}&day=${encodeURIComponent(CURRENT_DAY)}&slot_id=${encodeURIComponent(CURRENT_SLOT)}&attendance_date=${encodeURIComponent(CURRENT_DATE)}`)
                .then(res => res.text())
                .then(data => {
                    document.getElementById('attendance-list').innerHTML = data;
                    const rows = document.getElementById('attendance-list').getElementsByTagName('tr').length;
                    document.getElementById('log-count').innerText = `(${rows})`;
                });
        }

        function showMessage(text) {
            const msgBox = document.getElementById('success-msg');
            msgBox.innerText = text;
            msgBox.style.display = 'block';
            setTimeout(() => { msgBox.style.display = 'none'; }, 2500);
        }

        function setSoundStatus(text) {
            const node = document.getElementById('sound-status');
            if (node) {
                node.innerText = text;
            }
        }

        function unlockAudio() {
            beepAudio = new Audio("shortbeet.mpeg");
            beepAudio.preload = "auto";
            beepAudio.playsInline = true;
            beepAudio.volume = 1;

            return beepAudio.play().then(() => {
                audioUnlocked = true;
                setSoundStatus("Sound enabled.");
            }).catch(() => {});
        }

        function playBeep() {
            if (navigator.vibrate) {
                navigator.vibrate(80);
            }

            if (!audioUnlocked) {
                setSoundStatus("Sound is blocked. Tap Enable Sound.");
                return;
            }

            try {
                const audio = new Audio("shortbeet.mpeg");
                audio.preload = "auto";
                audio.playsInline = true;
                audio.volume = 1;
                const playPromise = audio.play();
                if (playPromise && typeof playPromise.catch === 'function') {
                    playPromise.catch(() => {
                        setSoundStatus("Sound is blocked. Tap Enable Sound again.");
                    });
                }
            } catch (error) {
                setSoundStatus("Sound is blocked. Tap Enable Sound again.");
            }
        }

        function enableSound() {
            unlockAudio().then(() => {
                if (audioUnlocked) {
                    playBeep();
                } else {
                    setSoundStatus("Sound is blocked. Check browser permissions.");
                }
            });
        }

        function onScanSuccess(decodedText) {
            const cleanPRN = decodedText.replace("PRN", "").trim();
            if (!cleanPRN || cleanPRN === lastScanned) return;
            lastScanned = cleanPRN;
            setTimeout(() => { lastScanned = ""; }, 1500);

            fetch('record_attendance.php', {
                method: 'POST',
                headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
                body: `prn=${encodeURIComponent(cleanPRN)}&subject_id=${encodeURIComponent(CURRENT_SUBJECT)}&slot_id=${encodeURIComponent(CURRENT_SLOT)}&batch=${encodeURIComponent(CURRENT_BATCH)}&day_name=${encodeURIComponent(CURRENT_DAY)}&attendance_date=${encodeURIComponent(CURRENT_DATE)}`
            })
            .then(res => res.text())
            .then(data => {
                if (data.toLowerCase().indexOf('success:') === 0 || data.toLowerCase().indexOf('already marked:') === 0) {
                    playBeep();
                }
                showMessage(data);
                loadHistory();
            });
        }

        function onScanFailure(errorMessage) {
            // Ignore frame-by-frame decode misses.
        }

        async function fetchSortedSessionData() {
            const params = new URLSearchParams({
                slot_id: CURRENT_SLOT,
                adjusted: IS_ADJUSTED,
                subject_id: CURRENT_SUBJECT,
                day_name: CURRENT_DAY,
                batch: CURRENT_BATCH,
                attendance_date: CURRENT_DATE
            });

            const response = await fetch(`save_session.php?${params.toString()}`);
            if (!response.ok) {
                throw new Error(`Save request failed (${response.status})`);
            }

            const data = await response.json();
            if (!data.ok) {
                throw new Error(data.message || "Unable to finalize session.");
            }
            return data;
        }

        async function downloadAttendance() {
            try {
                const data = await fetchSortedSessionData();
                if (data.total === 0) {
                    showMessage("No records found for this session.");
                    return;
                }

                const params = new URLSearchParams({
                    slot_id: CURRENT_SLOT,
                    adjusted: IS_ADJUSTED,
                    subject_id: CURRENT_SUBJECT,
                    day_name: CURRENT_DAY,
                    batch: CURRENT_BATCH,
                    attendance_date: CURRENT_DATE
                });

                const reportUrl = `download_attendance_report.php?${params.toString()}`;
                const anchor = document.createElement("a");
                anchor.href = reportUrl;
                document.body.appendChild(anchor);
                anchor.click();
                document.body.removeChild(anchor);

                showMessage(`Report downloaded: ${data.present_total} present, ${data.total - data.present_total} absent.`);
            } catch (error) {
                showMessage(`Error: ${error.message}`);
            }
        }

        async function saveAndFinishSession() {
            try {
                const data = await fetchSortedSessionData();
                showMessage(`Session saved. ${data.present_total} present, ${data.total - data.present_total} absent.`);
                setTimeout(() => { window.close(); }, 700);
            } catch (error) {
                showMessage(`Error: ${error.message}`);
            }
        }

        function deleteAttendance(prn) {
            if (!confirm("Are you sure you want to remove this student?")) return;

            fetch('delete_attendance.php', {
                method: 'POST',
                headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
                body: `prn=${encodeURIComponent(prn)}&subject_id=${encodeURIComponent(CURRENT_SUBJECT)}&slot_id=${encodeURIComponent(CURRENT_SLOT)}&day=${encodeURIComponent(CURRENT_DAY)}&attendance_date=${encodeURIComponent(CURRENT_DATE)}`
            })
            .then(res => res.text())
            .then(() => loadHistory());
        }

        // Use upload-first mode, matching your screenshot, with camera as fallback link.
        const scanner = new Html5QrcodeScanner(
            "reader",
            {
                fps: 10,
                qrbox: { width: 250, height: 250 },
                rememberLastUsedCamera: false,
                supportedScanTypes: [
                    Html5QrcodeScanType.SCAN_TYPE_FILE,
                    Html5QrcodeScanType.SCAN_TYPE_CAMERA
                ]
            },
            false
        );

        ['click', 'touchstart', 'pointerdown'].forEach((eventName) => {
            document.addEventListener(eventName, unlockAudio, { passive: true, once: true });
        });

        scanner.render(onScanSuccess, onScanFailure);
        loadHistory();
        setInterval(loadHistory, 3000);
    </script>
</body>
</html>

<?php
// dashboard_stats.php
$currentDay = date('l'); 
$timetable = [
    'Saturday' => [
        ['time' => '10:00 AM - 12:00 PM', 'sub' => 'T1-MP-II / T2-NPTEL / T3-NPTEL', 'loc' => 'LAB 210'],
        ['time' => '12:40 PM - 01:40 PM', 'sub' => 'CNS (T) (SRN)', 'loc' => 'LAB 210'],
        ['time' => '01:40 PM - 02:40 PM', 'sub' => 'DL (T) (NMP)', 'loc' => 'LAB 210'],
        ['time' => '02:50 PM - 03:50 PM', 'sub' => 'GFM / TPC', 'loc' => 'LAB 210']
    ],
    'Friday' => [
        ['time' => '10:00 AM - 12:00 PM', 'sub' => 'T1-CNS / T2-MP-I / T3-MP-I', 'loc' => 'LAB 210'],
        ['time' => '12:40 PM - 01:40 PM', 'sub' => 'CNS (SRN)', 'loc' => 'LAB 210'],
        ['time' => '01:40 PM - 02:40 PM', 'sub' => 'DL (NMP)', 'loc' => 'LAB 210'],
        ['time' => '02:50 PM - 03:50 PM', 'sub' => 'GFM / TPC', 'loc' => 'LAB 210'],
        ['time' => '03:50 PM - 04:50 PM', 'sub' => 'TPC / Library', 'loc' => 'Mentor Slot']
    ],
    'Sunday' => [
        ['time' => '10:00 AM - 12:00 PM', 'sub' => 'Project Meeting', 'loc' => 'Online'],
        ['time' => '02:00 PM - 04:00 PM', 'sub' => 'Self Study / NPTEL', 'loc' => 'Library']
    ]
    // Add other days as needed...
];

$today_classes = $timetable[$currentDay] ?? $timetable['Saturday']; // Default to Saturday for testing
?>

<div class="stats-container" style="padding: 20px;">
    <h2 style="font-weight: 800; margin-bottom: 20px;">Select Session to Initialize (<?php echo $currentDay; ?>)</h2>

    <?php foreach($today_classes as $index => $class): ?>
    <div class="session-card" style="background: white; border-radius: 12px; padding: 20px; display: flex; justify-content: space-between; align-items: center; border: 1px solid #e2e8f0; margin-bottom: 15px; box-shadow: 0 2px 4px rgba(0,0,0,0.02);">
        
        <div class="session-info" style="flex: 1;">
            <div style="font-size: 0.75em; color: #64748b; font-weight: 700;"><?php echo $class['time']; ?></div>
            <div style="font-size: 1.1em; font-weight: 800; color: #0f172a; margin: 4px 0;"><?php echo $class['sub']; ?></div>
            <div style="font-size: 0.8em; color: #94a3b8;"><?php echo $class['loc']; ?> | AI & DS ENGINEERING</div>
        </div>
        
        <div style="text-align: center; margin: 0 40px;">
            <span id="count-<?php echo $index; ?>" style="font-size: 2.2em; font-weight: 800; color: #2563eb; display: block; line-height: 1;">0/67</span>
            <div style="font-size: 0.6em; color: #64748b; font-weight: 800; margin-top: 5px;">PRESENT</div>
        </div>

        <a href="?page=scan&subject=<?php echo urlencode($class['sub']); ?>" style="background: #0f172a; color: white; padding: 10px 18px; border-radius: 8px; text-decoration: none; font-weight: 700; font-size: 0.8em;">SCAN ATTENDANCE</a>
    </div>

    <script>
        // Update this specific card every 2 seconds
        setInterval(function() {
            fetch('get_attendance_count.php?subject=<?php echo urlencode($class['sub']); ?>')
                .then(res => res.text())
                .then(data => {
                    let display = document.getElementById('count-<?php echo $index; ?>');
                    if(display && !isNaN(data.trim())) {
                        display.innerText = data.trim() + "/67";
                    }
                });
        }, 2000);
    </script>
    <?php endforeach; ?>
</div>

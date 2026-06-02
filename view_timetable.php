<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Class Timetable | AI and DS Engineering</title>
    <link href="https://fonts.googleapis.com/css2?family=Outfit:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <style>
        :root {
            --primary: #4F46E5;
            --primary-hover: #4338CA;
            --secondary: #10B981;
            --accent: #F59E0B;
            --bg-gradient-start: #f8fafc;
            --bg-gradient-end: #e2e8f0;
            --sidebar-bg: linear-gradient(135deg, #1e293b 0%, #0f172a 100%);
            --card-bg: rgba(255, 255, 255, 0.9);
            --text-main: #334155;
            --text-muted: #64748b;
            --border-color: #e2e8f0;
            --shadow-sm: 0 1px 3px rgba(0,0,0,0.1);
            --shadow-md: 0 4px 6px -1px rgba(0,0,0,0.1), 0 2px 4px -1px rgba(0,0,0,0.06);
            --glass-bg: rgba(255, 255, 255, 0.7);
            --glass-border: rgba(255, 255, 255, 0.5);
            --danger: #ef4444;
        }
        * { box-sizing: border-box; }
        
        body {
            margin: 0;
            font-family: 'Outfit', sans-serif;
            display: flex;
            min-height: 100vh;
            background: linear-gradient(135deg, var(--bg-gradient-start), var(--bg-gradient-end));
            color: var(--text-main);
            overflow-x: hidden;
        }

        /* Animations */
        @keyframes slideInLeft {
            from { opacity: 0; transform: translateX(-40px); }
            to { opacity: 1; transform: translateX(0); }
        }
        @keyframes fadeInDown {
            from { opacity: 0; transform: translateY(-30px); }
            to { opacity: 1; transform: translateY(0); }
        }
        @keyframes fadeUpIn {
            from { opacity: 0; transform: translateY(30px); }
            to { opacity: 1; transform: translateY(0); }
        }
        @keyframes pulseGlow {
            0% { box-shadow: 0 0 0 0 rgba(79, 70, 229, 0.4); }
            70% { box-shadow: 0 0 0 12px rgba(79, 70, 229, 0); }
            100% { box-shadow: 0 0 0 0 rgba(79, 70, 229, 0); }
        }
        @keyframes shine {
            to { background-position: 200% center; }
        }

        /* Sidebar */
        .sidebar {
            width: 280px;
            background: var(--sidebar-bg);
            color: #fff;
            display: flex;
            flex-direction: column;
            flex-shrink: 0;
            box-shadow: 4px 0 20px rgba(0,0,0,0.15);
            animation: slideInLeft 0.7s cubic-bezier(0.16, 1, 0.3, 1) forwards;
            position: relative;
            z-index: 50;
        }
        .logo {
            text-align: center;
            padding: 42px 24px;
            border-bottom: 1px solid rgba(255,255,255,0.06);
            background: rgba(255,255,255,0.02);
        }
        .logo h2 {
            margin: 0;
            font-size: 30px;
            font-weight: 800;
            background: linear-gradient(to right, #60a5fa, #c084fc);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            letter-spacing: 1px;
        }
        .logo p {
            margin: 10px 0 0;
            color: #94a3b8;
            font-size: 11px;
            letter-spacing: 2.5px;
            text-transform: uppercase;
            font-weight: 700;
        }
        .nav-list {
            padding: 24px 0;
            flex: 1;
        }
        .nav-item {
            display: flex;
            align-items: center;
            text-decoration: none;
            color: #cbd5e1;
            font-weight: 600;
            font-size: 15px;
            padding: 16px 32px;
            border-left: 4px solid transparent;
            transition: all 0.3s ease;
            position: relative;
            overflow: hidden;
        }
        .nav-item::before {
            content: '';
            position: absolute;
            left: 0; top: 0; bottom: 0; width: 100%;
            background: linear-gradient(90deg, rgba(255,255,255,0.08) 0%, transparent 100%);
            opacity: 0;
            transition: opacity 0.3s ease;
            z-index: -1;
        }
        .nav-item:hover {
            color: #fff;
            padding-left: 38px;
        }
        .nav-item:hover::before { opacity: 1; }
        .nav-item.active {
            color: #fff;
            border-left-color: #60a5fa;
            background: rgba(255,255,255,0.06);
            font-weight: 700;
        }
        .logout-wrap {
            padding: 24px;
            border-top: 1px solid rgba(255,255,255,0.06);
        }
        .logout-btn {
            display: block;
            text-align: center;
            text-decoration: none;
            color: var(--danger);
            background: rgba(239, 68, 68, 0.12);
            border: 1px solid rgba(239, 68, 68, 0.25);
            border-radius: 12px;
            padding: 14px;
            font-weight: 700;
            font-size: 14px;
            transition: all 0.3s ease;
        }
        .logout-btn:hover {
            background: rgba(239, 68, 68, 0.25);
            transform: translateY(-2px);
            box-shadow: 0 6px 12px rgba(239, 68, 68, 0.2);
            color: #fca5a5;
        }

        /* Main Area */
        .main {
            flex: 1;
            padding: 32px 40px;
            overflow-y: auto;
            position: relative;
        }
        .main::before, .main::after {
            content: '';
            position: absolute;
            border-radius: 50%;
            filter: blur(90px);
            opacity: 0.6;
            z-index: -1;
            animation: fadeUpIn 2s ease-out forwards;
        }
        .main::before {
            top: -50px; left: -50px; width: 450px; height: 450px;
            background: rgba(96, 165, 250, 0.35);
            animation-delay: 0.1s;
        }
        .main::after {
            bottom: -50px; right: -50px; width: 350px; height: 350px;
            background: rgba(167, 139, 250, 0.25);
            animation-delay: 0.3s;
        }

        .main-inner {
            max-width: 1440px;
            margin: 0 auto;
        }

        /* Hero */
        .hero {
            background: var(--glass-bg);
            backdrop-filter: blur(20px);
            -webkit-backdrop-filter: blur(20px);
            border: 1px solid var(--glass-border);
            border-radius: 24px;
            box-shadow: var(--shadow-md);
            padding: 34px 40px;
            margin-bottom: 28px;
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: 24px;
            flex-wrap: wrap;
            animation: fadeInDown 0.7s cubic-bezier(0.16, 1, 0.3, 1) forwards;
        }
        .hero h1 {
            margin: 0;
            font-size: 38px;
            font-weight: 800;
            line-height: 1.2;
            color: #0f172a;
            letter-spacing: -0.5px;
        }
        .hero p {
            margin: 12px 0 0;
            color: var(--text-muted);
            font-size: 16px;
            font-weight: 500;
            max-width: 600px;
        }
        .hero-tags {
            display: flex;
            gap: 12px;
            flex-wrap: wrap;
            margin-top: 20px;
        }
        .chip {
            border-radius: 999px;
            padding: 8px 18px;
            font-size: 13px;
            font-weight: 800;
            letter-spacing: 0.5px;
            box-shadow: var(--shadow-sm);
            transition: transform 0.2s ease, box-shadow 0.2s ease;
        }
        .chip:hover {
            transform: translateY(-2px);
            box-shadow: var(--shadow-md);
        }
        .chip.blue { background: #eff6ff; color: #1d4ed8; border: 1px solid #bfdbfe; }
        .chip.amber { background: #fffbeb; color: #b45309; border: 1px solid #fde68a; }
        .chip.mint { background: #f0fdf4; color: #15803d; border: 1px solid #bbf7d0; }

        .hero-room {
            background: linear-gradient(135deg, #3b82f6 0%, #4f46e5 100%);
            color: #fff;
            border-radius: 18px;
            padding: 18px 28px;
            font-size: 15px;
            font-weight: 800;
            letter-spacing: 0.5px;
            box-shadow: 0 12px 20px -3px rgba(79, 70, 229, 0.35);
            display: flex;
            align-items: center;
            gap: 12px;
            animation: pulseGlow 3s infinite;
        }
        .hero-room::before {
            content: '📍';
            font-size: 20px;
        }

        /* Panel & Table */
        .panel {
            background: var(--card-bg);
            backdrop-filter: blur(24px);
            -webkit-backdrop-filter: blur(24px);
            border: 1px solid var(--glass-border);
            border-radius: 24px;
            box-shadow: var(--shadow-md);
            overflow: hidden;
            animation: fadeUpIn 0.8s cubic-bezier(0.16, 1, 0.3, 1) forwards;
            animation-delay: 0.2s;
            opacity: 0;
            margin-bottom: 30px;
        }
        .panel-head {
            padding: 26px 36px;
            border-bottom: 1px solid var(--border-color);
            background: rgba(255, 255, 255, 0.6);
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: 16px;
            flex-wrap: wrap;
        }
        .panel-head h2 {
            margin: 0;
            font-size: 24px;
            color: #0f172a;
            font-weight: 800;
        }
        .panel-head span {
            color: var(--text-main);
            font-size: 14px;
            font-weight: 700;
            background: #e2e8f0;
            padding: 8px 16px;
            border-radius: 999px;
            box-shadow: inset 0 2px 4px rgba(0,0,0,0.03);
        }
        
        .table-wrap {
            overflow-x: auto;
            padding-bottom: 12px;
        }
        .table-wrap::-webkit-scrollbar { height: 10px; }
        .table-wrap::-webkit-scrollbar-track { background: #f8fafc; border-radius: 5px; }
        .table-wrap::-webkit-scrollbar-thumb { background: #cbd5e1; border-radius: 5px; border: 2px solid #f8fafc; }
        .table-wrap::-webkit-scrollbar-thumb:hover { background: #94a3b8; }

        .tt-table {
            width: 100%;
            min-width: 1240px;
            border-collapse: separate;
            border-spacing: 0;
        }
        .tt-table th, .tt-table td {
            border-bottom: 1px solid var(--border-color);
            border-right: 1px solid var(--border-color);
        }
        .tt-table th:last-child, .tt-table td:last-child {
            border-right: 0;
        }
        .tt-table thead th {
            position: sticky;
            top: 0;
            z-index: 10;
            background: rgba(248, 250, 252, 0.95);
            backdrop-filter: blur(12px);
            color: #334155;
            font-size: 14px;
            font-weight: 800;
            text-transform: uppercase;
            letter-spacing: 1px;
            padding: 20px 18px;
            text-align: left;
            border-bottom: 2px solid #cbd5e1;
        }
        .tt-table thead th:not(:first-child) {
            text-align: center;
        }
        
        .time-col {
            width: 160px;
            min-width: 160px;
            background: rgba(241, 245, 249, 0.5);
            color: #475569;
            font-size: 13px;
            font-weight: 800;
            text-transform: uppercase;
            letter-spacing: 0.6px;
            text-align: center;
            padding: 18px;
            vertical-align: middle !important;
        }

        .slot-cell {
            padding: 14px;
            background: transparent;
            min-height: 120px;
            vertical-align: top;
            transition: background 0.3s ease;
        }
        .slot-cell:hover {
            background: rgba(241, 245, 249, 0.5);
        }

        /* Slots */
        .slot-card {
            border: 1px solid rgba(255,255,255,0.9);
            border-radius: 16px;
            padding: 18px;
            margin-bottom: 12px;
            background: linear-gradient(145deg, #ffffff 0%, #f8fafc 100%);
            box-shadow: 0 4px 10px rgba(0,0,0,0.03), inset 0 2px 4px rgba(255,255,255,1);
            transition: all 0.4s cubic-bezier(0.175, 0.885, 0.32, 1.275);
            animation: fadeUpIn 0.6s ease-out forwards;
            opacity: 0;
            cursor: pointer;
            position: relative;
            z-index: 1;
            overflow: hidden;
        }
        .slot-card::after {
            content: '';
            position: absolute;
            left: 0; top: 0; bottom: 0;
            width: 5px;
            background: linear-gradient(to bottom, #60a5fa, #818cf8);
            border-radius: 5px 0 0 5px;
            opacity: 0.8;
            transition: all 0.3s ease;
        }
        .slot-card:hover {
            transform: translateY(-8px) scale(1.02);
            box-shadow: 0 22px 30px -5px rgba(59, 130, 246, 0.18), 0 12px 12px -5px rgba(59, 130, 246, 0.12);
            border-color: #bfdbfe;
            background: #ffffff;
            z-index: 20;
        }
        .slot-card:hover::after {
            width: 8px;
            opacity: 1;
            background: linear-gradient(to bottom, #3b82f6, #6366f1);
        }

        /* Staggered Animations */
        tbody tr:nth-child(1) .slot-card { animation-delay: 0.3s; }
        tbody tr:nth-child(2) td { animation-delay: 0.4s; }
        tbody tr:nth-child(3) .slot-card { animation-delay: 0.5s; }
        tbody tr:nth-child(4) .slot-card { animation-delay: 0.6s; }
        tbody tr:nth-child(5) td { animation-delay: 0.7s; }
        tbody tr:nth-child(6) .slot-card { animation-delay: 0.8s; }
        tbody tr:nth-child(7) .slot-card { animation-delay: 0.9s; }
        
        .slot-card:last-child {
            margin-bottom: 0;
        }

        .slot-title {
            margin: 0 0 10px 0;
            color: #1e293b;
            font-size: 16px;
            font-weight: 800;
            line-height: 1.3;
            padding-left: 8px;
        }
        .slot-meta {
            margin: 0;
            color: var(--text-muted);
            font-size: 14px;
            font-weight: 600;
            padding-left: 8px;
            display: flex;
            align-items: center;
            gap: 8px;
        }
        .slot-meta strong {
            color: #4f46e5;
            font-weight: 800;
            background: #e0e7ff;
            padding: 4px 10px;
            border-radius: 8px;
        }

        /* Batches inside slots */
        .batch-row {
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: 12px;
            margin-bottom: 10px;
            font-size: 13px;
            color: #334155;
            padding: 8px 12px;
            background: rgba(248, 250, 252, 0.9);
            border-radius: 10px;
            border: 1px solid rgba(226, 232, 240, 0.8);
            transition: all 0.2s ease;
        }
        .batch-row:hover {
            background: #f1f5f9;
            transform: translateX(4px);
            border-color: #cbd5e1;
        }
        .batch-row:last-child { margin-bottom: 0; }
        .batch-row strong { font-weight: 800; color: #0f172a; font-size: 14px; }
        
        .room-badge {
            border-radius: 8px;
            background: #e2e8f0;
            color: #1e293b;
            font-size: 11px;
            font-weight: 800;
            padding: 5px 10px;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            box-shadow: 0 1px 2px rgba(0,0,0,0.06);
        }

        /* Breaks */
        .break-row td {
            background: repeating-linear-gradient(
                -45deg,
                #fffbeb,
                #fffbeb 12px,
                #fef3c7 12px,
                #fef3c7 24px
            );
            color: #b45309;
            text-align: center;
            padding: 18px;
            font-size: 15px;
            font-weight: 800;
            text-transform: uppercase;
            letter-spacing: 3px;
            box-shadow: inset 0 2px 6px rgba(0,0,0,0.04);
            animation: fadeInDown 0.6s ease-out forwards;
            opacity: 0;
            vertical-align: middle;
        }

        /* Legend */
        .legend {
            padding: 24px 36px;
            border-top: 1px solid var(--border-color);
            background: rgba(248, 250, 252, 0.6);
            display: flex;
            flex-wrap: wrap;
            gap: 14px;
            align-items: center;
        }
        .legend span {
            font-size: 13px;
            padding: 10px 18px;
            border-radius: 12px;
        }

        /* Responsive */
        @media (max-width: 1200px) {
            .main { padding: 24px; }
            .hero { padding: 28px; }
            .hero h1 { font-size: 32px; }
        }
        @media (max-width: 980px) {
            body { flex-direction: column; }
            .sidebar { 
                width: 100%; 
                animation: fadeInDown 0.5s ease-out forwards;
                box-shadow: 0 4px 15px rgba(0,0,0,0.1);
            }
            .sidebar .nav-list { display: flex; flex-wrap: wrap; justify-content: center; padding: 12px 0; }
            .sidebar .nav-item { padding: 12px 20px; font-size: 14px; border-left: none; border-bottom: 4px solid transparent; }
            .sidebar .nav-item.active { border-left: none; border-bottom-color: #60a5fa; }
            .sidebar .logo { padding: 24px; }
            .hero { flex-direction: column; align-items: flex-start; }
            .hero-room { align-self: flex-start; }
        }
        @media (max-width: 640px) {
            .main { padding: 16px; }
            .panel-head { padding: 20px; flex-direction: column; align-items: flex-start; }
            .legend { padding: 20px; }
            .table-wrap { padding-bottom: 8px; }
        }
    </style>
</head>
<body>
    <aside class="sidebar">
        <div class="logo">
            <h2>AI & DS</h2>
            <p>Faculty Portal</p>
        </div>
        <div class="nav-list">
            <a class="nav-item" href="dashboard.php">Dashboard</a>
            <a class="nav-item active" href="view_timetable.php">Class Timetable</a>
            <a class="nav-item" href="attendance_reports.php">Attendance Reports</a>
            <a class="nav-item" href="view_students.php">Student Directory</a>
        </div>
        <div class="logout-wrap">
            <a class="logout-btn" href="logout.php" onclick="return confirm('Confirm logout?')">System Logout</a>
        </div>
    </aside>

    <main class="main">
        <div class="main-inner">
            <section class="hero">
                <div>
                    <h1>Class Timetable</h1>
                    <p>TY B.Tech Semester VI weekly planning board for AI and DS with clear slot-level details.</p>
                    <div class="hero-tags">
                        <span class="chip blue">Academic Year 2025-26</span>
                        <span class="chip amber">Semester VI</span>
                        <span class="chip mint">Division: TY A</span>
                    </div>
                </div>
                <span class="hero-room">Primary Venue: Lab 210</span>
            </section>

            <section class="panel">
                <div class="panel-head">
                    <h2>Weekly Schedule Matrix</h2>
                    <span>Theory and practical slots with faculty and room mapping</span>
                </div>
                <div class="table-wrap">
                    <table class="tt-table">
                        <thead>
                            <tr>
                                <th class="time-col">Time</th>
                                <th>Monday</th>
                                <th>Tuesday</th>
                                <th>Wednesday</th>
                                <th>Thursday</th>
                                <th>Friday</th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr>
                                <td class="time-col">10:00 AM - 12:00 PM</td>
                                <td class="slot-cell">
                                    <div class="slot-card">
                                        <div class="batch-row"><strong>T1 - DL (NMP)</strong><span class="room-badge">L208</span></div>
                                        <div class="batch-row"><strong>T2 - AML (PVS)</strong><span class="room-badge">L214</span></div>
                                        <div class="batch-row"><strong>T3 - NPTEL</strong><span class="room-badge">L211</span></div>
                                    </div>
                                </td>
                                <td class="slot-cell">
                                    <div class="slot-card">
                                        <div class="batch-row"><strong>T1 - MP-II (THO)</strong><span class="room-badge">L211</span></div>
                                        <div class="batch-row"><strong>T2 - DL (NMP)</strong><span class="room-badge">L208</span></div>
                                        <div class="batch-row"><strong>T3 - AML</strong><span class="room-badge">L214</span></div>
                                    </div>
                                </td>
                                <td class="slot-cell">
                                    <div class="slot-card">
                                        <div class="batch-row"><strong>T1 - AML (PVS)</strong><span class="room-badge">L214</span></div>
                                        <div class="batch-row"><strong>T2 - NPTEL</strong><span class="room-badge">L211</span></div>
                                        <div class="batch-row"><strong>T3 - DL</strong><span class="room-badge">L208</span></div>
                                    </div>
                                </td>
                                <td class="slot-cell">
                                    <div class="slot-card">
                                        <div class="batch-row"><strong>T1 - NPTEL (DAK)</strong><span class="room-badge">L211</span></div>
                                        <div class="batch-row"><strong>T2 - MP-II (THO)</strong><span class="room-badge">L214</span></div>
                                        <div class="batch-row"><strong>T3 - MP-II</strong><span class="room-badge">L208</span></div>
                                    </div>
                                </td>
                                <td class="slot-cell">
                                    <div class="slot-card">
                                        <div class="batch-row"><strong>T1 - MP-II (SRN)</strong><span class="room-badge">L211</span></div>
                                        <div class="batch-row"><strong>T2 - NPTEL (DAK)</strong><span class="room-badge">L214</span></div>
                                        <div class="batch-row"><strong>T3 - NPTEL</strong><span class="room-badge">L208</span></div>
                                    </div>
                                </td>
                            </tr>

                            <tr class="break-row">
                                <td colspan="6">Lunch Break (12:00 PM - 12:40 PM)</td>
                            </tr>

                            <tr>
                                <td class="time-col">12:40 PM - 01:40 PM</td>
                                <td class="slot-cell"><div class="slot-card"><p class="slot-title">CNS</p><p class="slot-meta"><strong>SRN</strong></p></div></td>
                                <td class="slot-cell"><div class="slot-card"><p class="slot-title">CNS</p><p class="slot-meta"><strong>SRN</strong></p></div></td>
                                <td class="slot-cell"><div class="slot-card"><p class="slot-title">DL</p><p class="slot-meta"><strong>NMP</strong></p></div></td>
                                <td class="slot-cell"><div class="slot-card"><p class="slot-title">CNS</p><p class="slot-meta"><strong>SRN</strong></p></div></td>
                                <td class="slot-cell"><div class="slot-card"><p class="slot-title">CNS (Tutorial)</p><p class="slot-meta"><strong>SRN</strong></p></div></td>
                            </tr>

                            <tr>
                                <td class="time-col">01:40 PM - 02:40 PM</td>
                                <td class="slot-cell"><div class="slot-card"><p class="slot-title">AML</p><p class="slot-meta"><strong>PVS</strong></p></div></td>
                                <td class="slot-cell"><div class="slot-card"><p class="slot-title">AML</p><p class="slot-meta"><strong>PVS</strong></p></div></td>
                                <td class="slot-cell"><div class="slot-card"><p class="slot-title">AML</p><p class="slot-meta"><strong>PVS</strong></p></div></td>
                                <td class="slot-cell"><div class="slot-card"><p class="slot-title">Web Development</p><p class="slot-meta"><strong>THO</strong></p></div></td>
                                <td class="slot-cell"><div class="slot-card"><p class="slot-title">DL (Tutorial)</p><p class="slot-meta"><strong>NMP</strong></p></div></td>
                            </tr>

                            <tr class="break-row">
                                <td colspan="6">Short Break (02:40 PM - 02:50 PM)</td>
                            </tr>

                            <tr>
                                <td class="time-col">02:50 PM - 03:50 PM</td>
                                <td class="slot-cell"><div class="slot-card"><p class="slot-title">DL</p><p class="slot-meta"><strong>NMP</strong></p></div></td>
                                <td class="slot-cell"><div class="slot-card"><p class="slot-title">Development Engineering</p><p class="slot-meta"><strong>ADT</strong></p></div></td>
                                <td class="slot-cell"><div class="slot-card"><p class="slot-title">Development Engineering</p><p class="slot-meta"><strong>ADT</strong></p></div></td>
                                <td class="slot-cell"><div class="slot-card"><p class="slot-title">DL</p><p class="slot-meta"><strong>NMP</strong></p></div></td>
                                <td class="slot-cell"><div class="slot-card"><p class="slot-title">GFM / TPC</p><p class="slot-meta"><strong>SRN</strong></p></div></td>
                            </tr>

                            <tr>
                                <td class="time-col">03:50 PM - 04:50 PM</td>
                                <td class="slot-cell"><div class="slot-card"><p class="slot-title">Web Development</p><p class="slot-meta"><strong>THO</strong></p></div></td>
                                <td class="slot-cell"><div class="slot-card"><p class="slot-title">Web Development</p><p class="slot-meta"><strong>THO</strong></p></div></td>
                                <td class="slot-cell"><div class="slot-card"><p class="slot-title">Web Development</p><p class="slot-meta"><strong>THO</strong></p></div></td>
                                <td class="slot-cell"><div class="slot-card"><p class="slot-title">Development Engineering</p><p class="slot-meta"><strong>ADT</strong></p></div></td>
                                <td class="slot-cell"><div class="slot-card"><p class="slot-title">TPC / Library</p><p class="slot-meta"><strong>Mentor Slot</strong></p></div></td>
                            </tr>
                        </tbody>
                    </table>
                </div>
                <div class="legend">
                    <span class="chip blue">DL: Deep Learning</span>
                    <span class="chip mint">AML: Advanced Machine Learning</span>
                    <span class="chip amber">CNS: Cryptography and Network Security</span>
                </div>
            </section>
        </div>
    </main>
</body>
</html>

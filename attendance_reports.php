<?php
session_start();
if (!isset($_SESSION['teacher'])) {
    header("Location: login.php");
    exit();
}

include 'db.php';
include 'attendance_report_service.php';

$filters = attendance_normalize_filters($_GET);
$months = attendance_semester_months();

$report = attendance_fetch_report($conn, $filters);
$subjectRows = $report['subject_wise'];
$overallRows = $report['overall'];
$overallBuckets = isset($report['overall_buckets']) ? $report['overall_buckets'] : ['critical' => [], 'defaulter' => [], 'safe' => []];
$range = $report['range'];

$subjectGroups = [];
foreach ($subjectRows as $row) {
    $subjectId = (int)$row['subject_id'];
    if (!isset($subjectGroups[$subjectId])) {
        $subjectGroups[$subjectId] = [
            'subject_id' => $subjectId,
            'subject_name' => $row['subject_name'],
            'rows' => [],
            'total_conducted' => 0,
            'total_present' => 0,
            'total_absent' => 0,
            'avg_pct' => 0.0
        ];
    }

    $subjectGroups[$subjectId]['rows'][] = $row;
    $subjectGroups[$subjectId]['total_conducted'] += (int)$row['total_conducted'];
    $subjectGroups[$subjectId]['total_present'] += (int)$row['total_present'];
    $subjectGroups[$subjectId]['total_absent'] += (int)$row['total_absent'];
}

ksort($subjectGroups);
foreach ($subjectGroups as &$group) {
    usort($group['rows'], function ($a, $b) {
        return $a['roll_no'] <=> $b['roll_no'];
    });

    $sumPct = 0.0;
    $countPct = count($group['rows']);
    foreach ($group['rows'] as $r) {
        $sumPct += (float)$r['attendance_pct'];
    }
    $group['avg_pct'] = ($countPct > 0) ? ($sumPct / $countPct) : 0.0;
}
unset($group);

$baseParams = [
    'mode' => $filters['mode'],
    'month' => $filters['month'],
    'year' => $filters['year'],
    'batch' => $filters['batch']
];

$reportView = isset($_GET['view']) ? strtolower(trim((string)$_GET['view'])) : 'subject';
if (!in_array($reportView, ['subject', 'overall'], true)) {
    $reportView = 'subject';
}
$baseParams['view'] = $reportView;

$subjectIds = array_keys($subjectGroups);
$selectedSubjectId = isset($_GET['subject_id']) ? (int)$_GET['subject_id'] : (count($subjectIds) > 0 ? (int)$subjectIds[0] : 0);
if ($selectedSubjectId > 0 && !isset($subjectGroups[$selectedSubjectId])) {
    $selectedSubjectId = (count($subjectIds) > 0) ? (int)$subjectIds[0] : 0;
}
$selectedSubject = ($selectedSubjectId > 0 && isset($subjectGroups[$selectedSubjectId])) ? $subjectGroups[$selectedSubjectId] : null;

$overallAvg = 0.0;
if (count($overallRows) > 0) {
    $overallAvg = array_sum(array_map(function ($row) {
        return $row['overall_pct'];
    }, $overallRows)) / count($overallRows);
}

$monthlyLabel = $months[$filters['month']] . " " . $filters['year'];
$modeLabel = ($filters['mode'] === 'cumulative') ? 'Cumulative' : 'Monthly';

function e($v) {
    return htmlspecialchars((string)$v, ENT_QUOTES, 'UTF-8');
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Attendance Reports</title>
    <link href="https://fonts.googleapis.com/css2?family=Manrope:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <style>
        :root {
            --navy: #0f172a;
            --navy-soft: #1e293b;
            --blue: #1d4ed8;
            --blue-soft: #e8f0ff;
            --teal: #0f766e;
            --amber: #b45309;
            --bg: #edf2f8;
            --panel: #ffffff;
            --text: #102a43;
            --muted: #5f7288;
            --line: #d7e2ef;
            --shadow: 0 14px 30px rgba(15, 23, 42, 0.08);
        }
        * {
            box-sizing: border-box;
        }
        body {
            margin: 0;
            font-family: 'Manrope', sans-serif;
            background: radial-gradient(circle at top right, #dbeafe 0%, #edf2f8 45%, #edf2f8 100%);
            color: var(--text);
            display: flex;
            min-height: 100vh;
        }
        .sidebar {
            width: 280px;
            background: linear-gradient(180deg, #0b1a34 0%, #0f172a 100%);
            color: #fff;
            display: flex;
            flex-direction: column;
        }
        .logo {
            padding: 34px 24px;
            text-align: center;
            border-bottom: 1px solid #1f2e48;
        }
        .logo h2 {
            margin: 0;
            font-size: 24px;
            font-weight: 800;
            letter-spacing: 0.3px;
        }
        .logo p {
            margin: 6px 0 0;
            font-size: 10px;
            color: #99acc6;
            letter-spacing: 1.1px;
            text-transform: uppercase;
        }
        .nav-list {
            padding: 18px 0;
            flex: 1;
        }
        .nav-item {
            display: block;
            text-decoration: none;
            color: #9ab0cb;
            font-weight: 700;
            font-size: 13px;
            letter-spacing: 0.2px;
            padding: 14px 28px;
            border-left: 3px solid transparent;
            transition: 0.2s ease;
        }
        .nav-item:hover {
            background: #1a2740;
            color: #fff;
        }
        .nav-item.active {
            background: #1d4ed8;
            color: #fff;
            border-left-color: #93c5fd;
        }
        .logout-wrap {
            margin-top: auto;
            padding: 20px;
            border-top: 1px solid #1f2e48;
        }
        .logout-btn {
            display: block;
            text-align: center;
            background: rgba(239, 68, 68, 0.14);
            color: #fecaca;
            text-decoration: none;
            font-weight: 700;
            border-radius: 12px;
            padding: 12px;
            border: 1px solid rgba(248, 113, 113, 0.25);
            transition: 0.2s ease;
        }
        .logout-btn:hover {
            background: rgba(239, 68, 68, 0.25);
        }
        .main {
            flex: 1;
            padding: 24px;
            overflow-x: hidden;
            overflow-y: auto;
        }
        .main-inner {
            max-width: 1400px;
            margin: 0 auto;
        }
        .hero {
            background: linear-gradient(125deg, #ffffff 0%, #f4f8ff 100%);
            border: 1px solid var(--line);
            border-radius: 22px;
            padding: 24px 26px;
            margin-bottom: 16px;
            box-shadow: var(--shadow);
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: 18px;
            flex-wrap: wrap;
        }
        .hero h1 {
            margin: 0;
            font-size: 31px;
            line-height: 1.1;
            letter-spacing: -0.5px;
        }
        .hero .sub {
            margin: 8px 0 0;
            color: var(--muted);
            font-size: 14px;
            font-weight: 600;
        }
        .hero-meta {
            display: flex;
            gap: 8px;
            flex-wrap: wrap;
            margin-top: 12px;
        }
        .meta-chip {
            border-radius: 999px;
            padding: 7px 12px;
            font-size: 12px;
            font-weight: 700;
            background: #e2e8f0;
            color: #334155;
        }
        .meta-chip.primary {
            background: #dbeafe;
            color: #1d4ed8;
        }
        .pill {
            background: #1d4ed8;
            color: #fff;
            font-weight: 800;
            border-radius: 999px;
            padding: 10px 16px;
            font-size: 12px;
            letter-spacing: 0.2px;
            text-transform: uppercase;
        }
        .filters-card {
            background: var(--panel);
            border: 1px solid var(--line);
            border-radius: 18px;
            padding: 16px;
            margin-bottom: 16px;
            box-shadow: var(--shadow);
        }
        .filter-grid {
            display: grid;
            grid-template-columns: repeat(12, minmax(0, 1fr));
            gap: 12px;
            align-items: end;
        }
        .field {
            min-width: 0;
        }
        .field.view-field {
            grid-column: span 3;
        }
        .field.mode-field {
            grid-column: span 3;
        }
        .field.month-field {
            grid-column: span 2;
        }
        .field.year-field {
            grid-column: span 2;
        }
        .field.batch-field {
            grid-column: span 2;
        }
        .field label {
            display: block;
            font-size: 12px;
            color: var(--muted);
            font-weight: 700;
            margin-bottom: 6px;
            letter-spacing: 0.3px;
            text-transform: uppercase;
        }
        .field select,
        .field input {
            width: 100%;
            padding: 11px 12px;
            border: 1px solid var(--line);
            border-radius: 12px;
            font-size: 14px;
            font-family: inherit;
            color: #1e293b;
            background: #fff;
        }
        .field select:focus,
        .field input:focus {
            outline: none;
            border-color: #93c5fd;
            box-shadow: 0 0 0 3px #dbeafe;
        }
        .mode-switch {
            display: grid;
            grid-template-columns: repeat(2, minmax(0, 1fr));
            border: 1px solid var(--line);
            border-radius: 12px;
            overflow: hidden;
            background: #fff;
        }
        .mode-option {
            position: relative;
            cursor: pointer;
        }
        .mode-option input {
            position: absolute;
            opacity: 0;
            pointer-events: none;
        }
        .mode-option span {
            display: block;
            text-align: center;
            padding: 11px 8px;
            font-size: 13px;
            font-weight: 800;
            color: #475569;
            background: #fff;
            transition: 0.15s ease;
        }
        .mode-option input:checked + span {
            background: var(--blue-soft);
            color: #1d4ed8;
        }
        .actions {
            grid-column: 1 / -1;
            display: flex;
            justify-content: flex-end;
            gap: 10px;
            padding-top: 4px;
        }
        .btn {
            border: 0;
            border-radius: 12px;
            padding: 11px 16px;
            cursor: pointer;
            font-weight: 800;
            font-size: 13px;
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            letter-spacing: 0.2px;
        }
        .btn-primary {
            background: #1d4ed8;
            color: #fff;
        }
        .btn-secondary {
            background: #0b1a34;
            color: #fff;
        }
        .stats-grid {
            display: grid;
            grid-template-columns: repeat(4, minmax(180px, 1fr));
            gap: 12px;
            margin-bottom: 16px;
        }
        .stat-card {
            background: var(--panel);
            border: 1px solid var(--line);
            border-radius: 16px;
            padding: 15px 16px;
            box-shadow: var(--shadow);
        }
        .stat-card span {
            display: block;
            color: var(--muted);
            font-size: 11px;
            font-weight: 800;
            letter-spacing: 0.7px;
            text-transform: uppercase;
            margin-bottom: 6px;
        }
        .stat-card strong {
            font-size: 26px;
            line-height: 1.1;
            letter-spacing: -0.4px;
        }
        .stat-card strong.text {
            font-size: 18px;
        }
        .content-card {
            background: var(--panel);
            border: 1px solid var(--line);
            border-radius: 18px;
            overflow: hidden;
            box-shadow: var(--shadow);
            margin-bottom: 16px;
        }
        .card-head {
            padding: 15px 16px;
            border-bottom: 1px solid var(--line);
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: 10px;
            flex-wrap: wrap;
            background: #fbfcfe;
        }
        .card-head h2 {
            margin: 0;
            font-size: 20px;
            letter-spacing: -0.3px;
        }
        .badge {
            border-radius: 999px;
            padding: 6px 10px;
            font-size: 11px;
            font-weight: 800;
            letter-spacing: 0.3px;
            text-transform: uppercase;
            background: #e2e8f0;
            color: #334155;
        }
        .subject-layout {
            display: grid;
            grid-template-columns: 280px minmax(0, 1fr);
            min-height: 520px;
        }
        .subject-nav {
            border-right: 1px solid var(--line);
            padding: 14px;
            background: #f8fbff;
            overflow-y: auto;
        }
        .subject-nav-title {
            margin: 0 0 10px;
            font-size: 12px;
            font-weight: 800;
            color: var(--muted);
            text-transform: uppercase;
            letter-spacing: 0.8px;
        }
        .subject-nav-item {
            display: block;
            border: 1px solid var(--line);
            background: #fff;
            border-radius: 12px;
            padding: 10px 11px;
            text-decoration: none;
            color: #0f172a;
            margin-bottom: 8px;
            transition: 0.16s ease;
        }
        .subject-nav-item:last-child {
            margin-bottom: 0;
        }
        .subject-nav-item:hover {
            border-color: #bfdbfe;
            background: #f8fbff;
        }
        .subject-nav-item.active {
            border-color: #93c5fd;
            background: #eff6ff;
            box-shadow: inset 0 0 0 1px #bfdbfe;
        }
        .subject-title {
            display: block;
            font-size: 13px;
            font-weight: 800;
            line-height: 1.25;
        }
        .subject-note {
            display: block;
            margin-top: 4px;
            font-size: 11px;
            font-weight: 700;
            color: var(--muted);
        }
        .subject-score {
            display: inline-block;
            margin-top: 5px;
            font-size: 11px;
            font-weight: 800;
            color: #1d4ed8;
            background: #dbeafe;
            border-radius: 999px;
            padding: 4px 8px;
        }
        .subject-content {
            padding: 16px;
        }
        .subject-summary {
            display: grid;
            grid-template-columns: repeat(3, minmax(120px, 1fr));
            gap: 10px;
            margin-bottom: 12px;
        }
        .summary-chip {
            border: 1px solid var(--line);
            border-radius: 12px;
            padding: 11px;
            background: #fff;
        }
        .summary-chip span {
            display: block;
            color: var(--muted);
            font-size: 11px;
            font-weight: 800;
            text-transform: uppercase;
            letter-spacing: 0.65px;
        }
        .summary-chip strong {
            display: block;
            margin-top: 5px;
            font-size: 21px;
            letter-spacing: -0.3px;
        }
        .table-wrap {
            overflow: auto;
            border: 1px solid var(--line);
            border-radius: 12px;
            background: #fff;
        }
        table {
            width: 100%;
            border-collapse: collapse;
            min-width: 860px;
        }
        th,
        td {
            padding: 11px 12px;
            border-bottom: 1px solid #eef2f7;
            text-align: left;
            font-size: 13px;
            white-space: nowrap;
        }
        th {
            position: sticky;
            top: 0;
            background: #f7f9fc;
            color: #475569;
            text-transform: uppercase;
            letter-spacing: 0.7px;
            font-size: 11px;
            font-weight: 800;
            z-index: 1;
        }
        tbody tr:nth-child(even) td {
            background: #fcfdff;
        }
        tbody tr:hover td {
            background: #f2f8ff;
        }
        .right {
            text-align: right;
        }
        .empty-state {
            padding: 18px;
            color: var(--muted);
            font-size: 14px;
            border: 1px dashed var(--line);
            border-radius: 12px;
            background: #f8fafd;
            margin: 14px;
        }
        .overall-shell {
            padding: 16px;
        }
        .overall-note {
            margin: 0 0 10px;
            color: var(--muted);
            font-size: 13px;
            font-weight: 700;
        }
        .category-grid {
            display: grid;
            grid-template-columns: repeat(3, minmax(0, 1fr));
            gap: 12px;
            margin-top: 16px;
        }
        .category-card {
            border: 1px solid var(--line);
            border-radius: 16px;
            background: #fff;
            overflow: hidden;
        }
        .category-card.critical {
            border-color: #fecaca;
        }
        .category-card.defaulter {
            border-color: #fde68a;
        }
        .category-card.safe {
            border-color: #bbf7d0;
        }
        .category-head {
            padding: 14px 16px;
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: 10px;
            font-weight: 800;
        }
        .category-card.critical .category-head {
            background: #fef2f2;
            color: #991b1b;
        }
        .category-card.defaulter .category-head {
            background: #fffbeb;
            color: #b45309;
        }
        .category-card.safe .category-head {
            background: #f0fdf4;
            color: #166534;
        }
        .category-body {
            max-height: 320px;
            overflow: auto;
        }
        .category-empty {
            padding: 16px;
            color: var(--muted);
            font-size: 13px;
        }
        .category-list {
            width: 100%;
            min-width: 0;
        }
        .category-list th,
        .category-list td {
            font-size: 12px;
            white-space: normal;
        }
        @media (max-width: 1200px) {
            .filter-grid {
                grid-template-columns: repeat(6, minmax(0, 1fr));
            }
            .field.view-field,
            .field.mode-field,
            .field.month-field,
            .field.year-field,
            .field.batch-field {
                grid-column: span 3;
            }
            .stats-grid {
                grid-template-columns: repeat(2, minmax(180px, 1fr));
            }
            .subject-layout {
                grid-template-columns: 1fr;
            }
            .subject-nav {
                border-right: 0;
                border-bottom: 1px solid var(--line);
            }
            .category-grid {
                grid-template-columns: 1fr;
            }
        }
        @media (max-width: 900px) {
            body {
                flex-direction: column;
            }
            .sidebar {
                width: 100%;
            }
            .main {
                padding: 18px;
            }
            .hero h1 {
                font-size: 27px;
            }
            .filter-grid {
                grid-template-columns: repeat(2, minmax(0, 1fr));
            }
            .field.view-field,
            .field.mode-field,
            .field.month-field,
            .field.year-field,
            .field.batch-field {
                grid-column: span 2;
            }
            .actions {
                justify-content: stretch;
                flex-direction: column;
            }
            .btn {
                width: 100%;
            }
            .stats-grid {
                grid-template-columns: 1fr;
            }
            .subject-summary {
                grid-template-columns: 1fr;
            }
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
            <a class="nav-item" href="view_timetable.php">Class Timetable</a>
            <a class="nav-item active" href="attendance_reports.php">Attendance Reports</a>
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
                    <h1>Attendance Reports</h1>
                    <p class="sub">Generate clean monthly or cumulative reports with batch-level filtering and absent-safe calculations.</p>
                    <div class="hero-meta">
                        <span class="meta-chip primary">Mode: <?php echo e($modeLabel); ?></span>
                        <span class="meta-chip">Window: <?php echo e($range['start_label']); ?> to <?php echo e($range['end_label']); ?></span>
                    </div>
                </div>
                <span class="pill"><?php echo e($monthlyLabel); ?></span>
            </section>

            <section class="filters-card">
                <form method="GET" class="filter-grid">
                    <div class="field view-field">
                        <label for="view">Report View</label>
                        <div class="mode-switch" id="view">
                            <label class="mode-option">
                                <input type="radio" name="view" value="subject" <?php echo ($reportView === 'subject') ? 'checked' : ''; ?>>
                                <span>Subject-wise</span>
                            </label>
                            <label class="mode-option">
                                <input type="radio" name="view" value="overall" <?php echo ($reportView === 'overall') ? 'checked' : ''; ?>>
                                <span>Overall</span>
                            </label>
                        </div>
                    </div>
                    <div class="field mode-field">
                        <label for="mode">Attendance Mode</label>
                        <div class="mode-switch" id="mode">
                            <label class="mode-option">
                                <input type="radio" name="mode" value="monthly" <?php echo ($filters['mode'] === 'monthly') ? 'checked' : ''; ?>>
                                <span>Monthly</span>
                            </label>
                            <label class="mode-option">
                                <input type="radio" name="mode" value="cumulative" <?php echo ($filters['mode'] === 'cumulative') ? 'checked' : ''; ?>>
                                <span>Cumulative</span>
                            </label>
                        </div>
                    </div>
                    <div class="field month-field">
                        <label for="month">Month</label>
                        <select id="month" name="month">
                            <?php foreach ($months as $num => $label): ?>
                                <option value="<?php echo e($num); ?>" <?php echo ($filters['month'] === $num) ? 'selected' : ''; ?>>
                                    <?php echo e($label); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="field year-field">
                        <label for="year">Year</label>
                        <input id="year" name="year" type="number" min="2000" max="2100" value="<?php echo e($filters['year']); ?>">
                    </div>
                    <div class="field batch-field">
                        <label for="batch">Batch</label>
                        <select id="batch" name="batch">
                            <option value="ALL" <?php echo ($filters['batch'] === 'ALL') ? 'selected' : ''; ?>>ALL</option>
                            <option value="T1" <?php echo ($filters['batch'] === 'T1') ? 'selected' : ''; ?>>T1</option>
                            <option value="T2" <?php echo ($filters['batch'] === 'T2') ? 'selected' : ''; ?>>T2</option>
                            <option value="T3" <?php echo ($filters['batch'] === 'T3') ? 'selected' : ''; ?>>T3</option>
                        </select>
                    </div>
                    <div class="actions">
                        <input type="hidden" name="subject_id" value="<?php echo e($selectedSubjectId); ?>">
                        <button class="btn btn-primary" type="submit">Apply Filters</button>
                        <?php
                        $exportParams = $baseParams;
                        if ($reportView === 'subject' && $selectedSubjectId > 0) {
                            $exportParams['subject_id'] = $selectedSubjectId;
                        }
                        ?>
                        <a class="btn btn-secondary" href="attendance_report_export.php?<?php echo e(http_build_query($exportParams)); ?>">Export Excel</a>
                    </div>
                </form>
            </section>

            <section class="stats-grid">
                <article class="stat-card">
                    <span>Students In Report</span>
                    <strong><?php echo e(count($overallRows)); ?></strong>
                </article>
                <article class="stat-card">
                    <span>Subjects In Report</span>
                    <strong><?php echo e(count($subjectGroups)); ?></strong>
                </article>
                <article class="stat-card">
                    <span>Average Overall %</span>
                    <strong><?php echo e(number_format($overallAvg, 2)); ?>%</strong>
                </article>
                <article class="stat-card">
                    <span>Current View</span>
                    <strong class="text"><?php echo e($reportView === 'subject' ? 'Subject-wise' : 'Overall'); ?></strong>
                </article>
            </section>

            <?php if ($reportView === 'subject'): ?>
                <section class="content-card">
                    <div class="card-head">
                        <h2>Subject-wise Attendance</h2>
                        <span class="badge">Missing records are counted as absent</span>
                    </div>
                    <?php if (count($subjectGroups) === 0): ?>
                        <div class="empty-state">No subject data found for selected filters.</div>
                    <?php else: ?>
                        <div class="subject-layout">
                            <aside class="subject-nav">
                                <p class="subject-nav-title">Subject Folders</p>
                                <?php foreach ($subjectGroups as $sid => $group): ?>
                                    <?php $tabParams = $baseParams; $tabParams['subject_id'] = $sid; ?>
                                    <a class="subject-nav-item <?php echo ($selectedSubjectId === (int)$sid) ? 'active' : ''; ?>" href="attendance_reports.php?<?php echo e(http_build_query($tabParams)); ?>">
                                        <span class="subject-title"><?php echo e($group['subject_name']); ?></span>
                                        <span class="subject-note"><?php echo e(count($group['rows'])); ?> students</span>
                                        <span class="subject-score">Avg <?php echo e(number_format($group['avg_pct'], 2)); ?>%</span>
                                    </a>
                                <?php endforeach; ?>
                            </aside>
                            <div class="subject-content">
                                <?php if ($selectedSubject): ?>
                                    <div class="subject-summary">
                                        <div class="summary-chip">
                                            <span>Students</span>
                                            <strong><?php echo e(count($selectedSubject['rows'])); ?></strong>
                                        </div>
                                        <div class="summary-chip">
                                            <span>Average %</span>
                                            <strong><?php echo e(number_format($selectedSubject['avg_pct'], 2)); ?>%</strong>
                                        </div>
                                        <div class="summary-chip">
                                            <span>Total Present</span>
                                            <strong><?php echo e($selectedSubject['total_present']); ?></strong>
                                        </div>
                                    </div>
                                    <div class="table-wrap">
                                        <table>
                                            <thead>
                                                <tr>
                                                    <th>Roll No</th>
                                                    <th>Student Name</th>
                                                    <th>Batch</th>
                                                    <th class="right">Total Classes Conducted</th>
                                                    <th class="right">Total Present</th>
                                                    <th class="right">Total Absent</th>
                                                    <th class="right">Attendance %</th>
                                                </tr>
                                            </thead>
                                            <tbody>
                                                <?php foreach ($selectedSubject['rows'] as $row): ?>
                                                    <tr>
                                                        <td><?php echo e($row['roll_no']); ?></td>
                                                        <td><?php echo e($row['student_name']); ?></td>
                                                        <td><?php echo e($row['batch']); ?></td>
                                                        <td class="right"><?php echo e($row['total_conducted']); ?></td>
                                                        <td class="right"><?php echo e($row['total_present']); ?></td>
                                                        <td class="right"><?php echo e($row['total_absent']); ?></td>
                                                        <td class="right"><?php echo e(number_format($row['attendance_pct'], 2)); ?>%</td>
                                                    </tr>
                                                <?php endforeach; ?>
                                            </tbody>
                                        </table>
                                    </div>
                                <?php else: ?>
                                    <div class="empty-state">No subject selected.</div>
                                <?php endif; ?>
                            </div>
                        </div>
                    <?php endif; ?>
                </section>
            <?php endif; ?>

            <?php if ($reportView === 'overall'): ?>
                <section class="content-card">
                    <div class="card-head">
                        <h2>Overall Attendance</h2>
                        <span class="badge">Combined across all listed subjects</span>
                    </div>
                    <div class="overall-shell">
                        <p class="overall-note">Overall attendance aggregates all subject sessions within the selected reporting window.</p>
                        <div class="table-wrap">
                            <table>
                                <thead>
                                    <tr>
                                        <th>Roll No</th>
                                        <th>Student Name</th>
                                        <th>Batch</th>
                                        <th class="right">Total Classes</th>
                                        <th class="right">Total Present</th>
                                        <th class="right">Total Absent</th>
                                        <th class="right">Overall %</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php if (count($overallRows) === 0): ?>
                                        <tr><td colspan="7">No data found for selected filters.</td></tr>
                                    <?php else: ?>
                                        <?php foreach ($overallRows as $row): ?>
                                            <tr>
                                                <td><?php echo e($row['roll_no']); ?></td>
                                                <td><?php echo e($row['student_name']); ?></td>
                                                <td><?php echo e($row['batch']); ?></td>
                                                <td class="right"><?php echo e($row['total_classes']); ?></td>
                                                <td class="right"><?php echo e($row['total_present']); ?></td>
                                                <td class="right"><?php echo e($row['total_absent']); ?></td>
                                                <td class="right"><?php echo e(number_format($row['overall_pct'], 2)); ?>%</td>
                                            </tr>
                                        <?php endforeach; ?>
                                    <?php endif; ?>
                                </tbody>
                            </table>
                        </div>
                        <div class="category-grid">
                            <section class="category-card critical">
                                <div class="category-head">
                                    <span>Critical</span>
                                    <span><?php echo e(count($overallBuckets['critical'])); ?> students</span>
                                </div>
                                <div class="category-body">
                                    <?php if (count($overallBuckets['critical']) === 0): ?>
                                        <div class="category-empty">No students below 30% attendance.</div>
                                    <?php else: ?>
                                        <table class="category-list">
                                            <thead>
                                                <tr>
                                                    <th>Roll No</th>
                                                    <th>Name</th>
                                                    <th class="right">%</th>
                                                </tr>
                                            </thead>
                                            <tbody>
                                                <?php foreach ($overallBuckets['critical'] as $row): ?>
                                                    <tr>
                                                        <td><?php echo e($row['roll_no']); ?></td>
                                                        <td><?php echo e($row['student_name']); ?></td>
                                                        <td class="right"><?php echo e(number_format($row['overall_pct'], 2)); ?>%</td>
                                                    </tr>
                                                <?php endforeach; ?>
                                            </tbody>
                                        </table>
                                    <?php endif; ?>
                                </div>
                            </section>
                            <section class="category-card defaulter">
                                <div class="category-head">
                                    <span>Defaulter</span>
                                    <span><?php echo e(count($overallBuckets['defaulter'])); ?> students</span>
                                </div>
                                <div class="category-body">
                                    <?php if (count($overallBuckets['defaulter']) === 0): ?>
                                        <div class="category-empty">No students between 30% and 74.99% attendance.</div>
                                    <?php else: ?>
                                        <table class="category-list">
                                            <thead>
                                                <tr>
                                                    <th>Roll No</th>
                                                    <th>Name</th>
                                                    <th class="right">%</th>
                                                </tr>
                                            </thead>
                                            <tbody>
                                                <?php foreach ($overallBuckets['defaulter'] as $row): ?>
                                                    <tr>
                                                        <td><?php echo e($row['roll_no']); ?></td>
                                                        <td><?php echo e($row['student_name']); ?></td>
                                                        <td class="right"><?php echo e(number_format($row['overall_pct'], 2)); ?>%</td>
                                                    </tr>
                                                <?php endforeach; ?>
                                            </tbody>
                                        </table>
                                    <?php endif; ?>
                                </div>
                            </section>
                            <section class="category-card safe">
                                <div class="category-head">
                                    <span>Safe / Regular</span>
                                    <span><?php echo e(count($overallBuckets['safe'])); ?> students</span>
                                </div>
                                <div class="category-body">
                                    <?php if (count($overallBuckets['safe']) === 0): ?>
                                        <div class="category-empty">No students at or above 75% attendance.</div>
                                    <?php else: ?>
                                        <table class="category-list">
                                            <thead>
                                                <tr>
                                                    <th>Roll No</th>
                                                    <th>Name</th>
                                                    <th class="right">%</th>
                                                </tr>
                                            </thead>
                                            <tbody>
                                                <?php foreach ($overallBuckets['safe'] as $row): ?>
                                                    <tr>
                                                        <td><?php echo e($row['roll_no']); ?></td>
                                                        <td><?php echo e($row['student_name']); ?></td>
                                                        <td class="right"><?php echo e(number_format($row['overall_pct'], 2)); ?>%</td>
                                                    </tr>
                                                <?php endforeach; ?>
                                            </tbody>
                                        </table>
                                    <?php endif; ?>
                                </div>
                            </section>
                        </div>
                    </div>
                </section>
            <?php endif; ?>
        </div>
    </main>
</body>
</html>

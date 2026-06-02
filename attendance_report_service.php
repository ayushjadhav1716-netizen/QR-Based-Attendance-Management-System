<?php

function attendance_allowed_modes() {
    return ['monthly', 'cumulative'];
}

function attendance_allowed_batches() {
    return ['ALL', 'T1', 'T2', 'T3'];
}

function attendance_semester_months() {
    return [
        1 => 'January',
        2 => 'February',
        3 => 'March',
        4 => 'April',
        5 => 'May',
        6 => 'June',
        7 => 'July',
        8 => 'August',
        9 => 'September',
        10 => 'October',
        11 => 'November',
        12 => 'December'
    ];
}

function attendance_normalize_filters($input) {
    $modes = attendance_allowed_modes();
    $batches = attendance_allowed_batches();
    $months = attendance_semester_months();

    $mode = isset($input['mode']) ? strtolower(trim($input['mode'])) : 'monthly';
    if (!in_array($mode, $modes, true)) {
        $mode = 'monthly';
    }

    $month = isset($input['month']) ? (int)$input['month'] : (int)date('n');
    if (!array_key_exists($month, $months)) {
        $month = min(12, max(1, (int)date('n')));
        if (!array_key_exists($month, $months)) {
            $month = 1;
        }
    }

    $year = isset($input['year']) ? (int)$input['year'] : (int)date('Y');
    if ($year < 2000 || $year > 2100) {
        $year = (int)date('Y');
    }

    $batch = isset($input['batch']) ? strtoupper(trim($input['batch'])) : 'ALL';
    if (!in_array($batch, $batches, true)) {
        $batch = 'ALL';
    }

    return [
        'mode' => $mode,
        'month' => $month,
        'year' => $year,
        'batch' => $batch
    ];
}

function attendance_build_date_range($mode, $month, $year) {
    $monthStart = DateTime::createFromFormat('Y-n-j', $year . '-' . $month . '-1');
    if (!$monthStart) {
        $monthStart = new DateTime($year . '-01-01');
    }

    $monthEnd = clone $monthStart;
    $monthEnd->modify('last day of this month');

    if ($mode === 'cumulative') {
        $start = DateTime::createFromFormat('Y-n-j', $year . '-1-1');
        if (!$start) {
            $start = new DateTime($year . '-01-01');
        }
        $end = $monthEnd;
    } else {
        $start = $monthStart;
        $end = $monthEnd;
    }

    return [
        'start' => $start->format('Y-m-d'),
        'end' => $end->format('Y-m-d'),
        'start_label' => $start->format('d M Y'),
        'end_label' => $end->format('d M Y')
    ];
}

function attendance_percentage($present, $total) {
    if ($total <= 0) {
        return 0.0;
    }
    $present = max(0, min((int)$present, (int)$total));
    return ($present / $total) * 100.0;
}

function attendance_effective_present($present, $total) {
    if ($total <= 0) {
        return 0;
    }
    return max(0, min((int)$present, (int)$total));
}

function attendance_classify_percentage($percentage) {
    if ($percentage < 30.0) {
        return 'critical';
    }
    if ($percentage < 75.0) {
        return 'defaulter';
    }
    return 'safe';
}

function attendance_bucket_rows($rows, $percentageKey) {
    $buckets = [
        'critical' => [],
        'defaulter' => [],
        'safe' => []
    ];

    foreach ($rows as $row) {
        $bucket = attendance_classify_percentage(isset($row[$percentageKey]) ? (float)$row[$percentageKey] : 0.0);
        $buckets[$bucket][] = $row;
    }

    return $buckets;
}

function attendance_fetch_students($conn, $batch) {
    $sql = "SELECT prn, roll_no, student_name, batch
            FROM students
            WHERE (? = 'ALL' OR batch = ?)
            ORDER BY roll_no ASC";

    $stmt = $conn->prepare($sql);
    if (!$stmt) {
        throw new Exception('Failed to prepare student query: ' . $conn->error);
    }

    $stmt->bind_param("ss", $batch, $batch);
    $stmt->execute();
    $result = $stmt->get_result();

    $rows = [];
    while ($row = $result->fetch_assoc()) {
        $rows[] = [
            'prn' => $row['prn'],
            'roll_no' => (int)$row['roll_no'],
            'student_name' => $row['student_name'],
            'batch' => strtoupper($row['batch'])
        ];
    }
    return $rows;
}

function attendance_fetch_subjects($conn) {
    $sql = "SELECT subject_id, subject_name FROM subjects ORDER BY subject_id ASC";
    $result = $conn->query($sql);
    if (!$result) {
        throw new Exception('Failed to fetch subjects: ' . $conn->error);
    }

    $rows = [];
    while ($row = $result->fetch_assoc()) {
        $rows[] = [
            'subject_id' => (int)$row['subject_id'],
            'subject_name' => $row['subject_name']
        ];
    }
    return $rows;
}

function attendance_fetch_present_map($conn, $startDate, $endDate, $batch) {
    $sql = "SELECT
                a.student_prn,
                a.subject_id,
                SUM(CASE WHEN a.status = 'Present' THEN 1 ELSE 0 END) AS total_present
            FROM attendance a
            JOIN students st ON st.prn = a.student_prn
            WHERE a.attendance_date BETWEEN ? AND ?
              AND (? = 'ALL' OR st.batch = ?)
            GROUP BY a.student_prn, a.subject_id";

    $stmt = $conn->prepare($sql);
    if (!$stmt) {
        throw new Exception('Failed to prepare present-count query: ' . $conn->error);
    }

    $stmt->bind_param("ssss", $startDate, $endDate, $batch, $batch);
    $stmt->execute();
    $result = $stmt->get_result();

    $map = [];
    while ($row = $result->fetch_assoc()) {
        $prn = $row['student_prn'];
        $subjectId = (int)$row['subject_id'];
        $map[$prn][$subjectId] = (int)$row['total_present'];
    }

    return $map;
}

function attendance_fetch_session_conducted_map($conn, $startDate, $endDate, $batchFilter) {
    $batches = ['T1', 'T2', 'T3'];
    $conducted = [];

    $sql = "SELECT subject_id, batch_target, COUNT(*) AS session_count
            FROM lecture_sessions
            WHERE lecture_date BETWEEN ? AND ?
            GROUP BY subject_id, batch_target";

    $stmt = $conn->prepare($sql);
    if (!$stmt) {
        throw new Exception('Failed to prepare lecture session query: ' . $conn->error);
    }

    $stmt->bind_param("ss", $startDate, $endDate);
    $stmt->execute();
    $result = $stmt->get_result();

    while ($row = $result->fetch_assoc()) {
        $subjectId = (int)$row['subject_id'];
        $batchTarget = strtoupper(trim((string)$row['batch_target']));
        $sessionCount = (int)$row['session_count'];

        if ($sessionCount <= 0) {
            continue;
        }

        if ($batchTarget === '' || $batchTarget === 'ALL') {
            foreach ($batches as $b) {
                if ($batchFilter !== 'ALL' && $b !== $batchFilter) {
                    continue;
                }
                if (!isset($conducted[$b][$subjectId])) {
                    $conducted[$b][$subjectId] = 0;
                }
                $conducted[$b][$subjectId] += $sessionCount;
            }
        } elseif (in_array($batchTarget, $batches, true)) {
            if ($batchFilter !== 'ALL' && $batchTarget !== $batchFilter) {
                continue;
            }
            if (!isset($conducted[$batchTarget][$subjectId])) {
                $conducted[$batchTarget][$subjectId] = 0;
            }
            $conducted[$batchTarget][$subjectId] += $sessionCount;
        }
    }

    return $conducted;
}

function attendance_fetch_report($conn, $filters) {
    $range = attendance_build_date_range($filters['mode'], $filters['month'], $filters['year']);
    $students = attendance_fetch_students($conn, $filters['batch']);
    $subjects = attendance_fetch_subjects($conn);
    $presentMap = attendance_fetch_present_map($conn, $range['start'], $range['end'], $filters['batch']);
    $conductedMap = attendance_fetch_session_conducted_map($conn, $range['start'], $range['end'], $filters['batch']);

    $subjectWise = [];
    $overall = [];

    foreach ($students as $student) {
        $batch = $student['batch'];
        $studentTotalClasses = 0;
        $studentTotalPresent = 0;

        foreach ($subjects as $subject) {
            $subjectId = $subject['subject_id'];
            $conducted = isset($conductedMap[$batch][$subjectId]) ? (int)$conductedMap[$batch][$subjectId] : 0;
            $presentRaw = isset($presentMap[$student['prn']][$subjectId]) ? (int)$presentMap[$student['prn']][$subjectId] : 0;
            $present = attendance_effective_present($presentRaw, $conducted);
            $absent = max(0, $conducted - $present);

            $studentTotalClasses += $conducted;
            $studentTotalPresent += $present;

            $subjectWise[] = [
                'roll_no' => $student['roll_no'],
                'student_name' => $student['student_name'],
                'batch' => $batch,
                'subject_id' => $subjectId,
                'subject_name' => $subject['subject_name'],
                'total_conducted' => $conducted,
                'total_present' => $present,
                'total_absent' => $absent,
                'attendance_pct' => attendance_percentage($present, $conducted)
            ];
        }

        $overall[] = [
            'roll_no' => $student['roll_no'],
            'student_name' => $student['student_name'],
            'batch' => $batch,
            'total_classes' => $studentTotalClasses,
            'total_present' => $studentTotalPresent,
            'total_absent' => max(0, $studentTotalClasses - $studentTotalPresent),
            'overall_pct' => attendance_percentage($studentTotalPresent, $studentTotalClasses)
        ];
    }

    $overallBuckets = attendance_bucket_rows($overall, 'overall_pct');

    return [
        'filters' => $filters,
        'range' => $range,
        'subject_wise' => $subjectWise,
        'overall' => $overall,
        'overall_buckets' => $overallBuckets
    ];
}

<?php
$conn = new mysqli("127.0.0.1", "root", "", "attendance_system");

if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

function attendance_column_exists($conn, $table, $column) {
    $tableEsc = $conn->real_escape_string($table);
    $columnEsc = $conn->real_escape_string($column);
    $sql = "SHOW COLUMNS FROM `{$tableEsc}` LIKE '{$columnEsc}'";
    $result = $conn->query($sql);
    return $result && $result->num_rows > 0;
}

function attendance_index_exists($conn, $table, $indexName) {
    $tableEsc = $conn->real_escape_string($table);
    $indexEsc = $conn->real_escape_string($indexName);
    $sql = "SHOW INDEX FROM `{$tableEsc}` WHERE Key_name = '{$indexEsc}'";
    $result = $conn->query($sql);
    return $result && $result->num_rows > 0;
}

function ensure_attendance_runtime_schema($conn) {
    if (!attendance_column_exists($conn, 'attendance', 'timetable_slot_id')) {
        $conn->query("ALTER TABLE attendance ADD COLUMN timetable_slot_id INT NULL AFTER subject_id");
        $conn->query("CREATE INDEX idx_attendance_slot_date ON attendance (timetable_slot_id, attendance_date)");
    }

    $conn->query(
        "CREATE TABLE IF NOT EXISTS lecture_sessions (
            session_id INT AUTO_INCREMENT PRIMARY KEY,
            teacher_username VARCHAR(50) NOT NULL,
            teacher_name VARCHAR(120) DEFAULT NULL,
            teacher_code VARCHAR(10) DEFAULT NULL,
            timetable_slot_id INT NOT NULL,
            subject_id INT NOT NULL,
            batch_target VARCHAR(10) NOT NULL DEFAULT 'ALL',
            day_name VARCHAR(20) NOT NULL,
            lecture_date DATE NOT NULL,
            is_adjusted TINYINT(1) NOT NULL DEFAULT 0,
            start_time TIME DEFAULT NULL,
            end_time TIME DEFAULT NULL,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            UNIQUE KEY uq_teacher_slot_day (teacher_username, timetable_slot_id, lecture_date),
            KEY idx_lecture_date (lecture_date),
            KEY idx_lecture_subject_batch (subject_id, batch_target)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4"
    );

    if (!attendance_column_exists($conn, 'lecture_sessions', 'is_adjusted')) {
        $conn->query("ALTER TABLE lecture_sessions ADD COLUMN is_adjusted TINYINT(1) NOT NULL DEFAULT 0 AFTER lecture_date");
    }

    if (attendance_index_exists($conn, 'lecture_sessions', 'uq_teacher_slot_day')) {
        $conn->query("ALTER TABLE lecture_sessions DROP INDEX uq_teacher_slot_day");
    }
    $conn->query(
        "DELETE ls1
         FROM lecture_sessions ls1
         JOIN lecture_sessions ls2
           ON ls1.timetable_slot_id = ls2.timetable_slot_id
          AND ls1.lecture_date = ls2.lecture_date
          AND ls1.session_id < ls2.session_id"
    );
    if (!attendance_index_exists($conn, 'lecture_sessions', 'uq_slot_day')) {
        $conn->query("ALTER TABLE lecture_sessions ADD UNIQUE INDEX uq_slot_day (timetable_slot_id, lecture_date)");
    }
}

// ensure_attendance_runtime_schema($conn);
?>

<?php
// Returns an error message if this time cannot be used, or '' if it is free.
// $mode 'request': the student's Pending, Approved and Rescheduled bookings all block.
// $mode 'approve': only already Approved bookings block.
function findClash($conn, $student_id, $lecturer_id, $date, $start, $end, $exclude_id = 0, $mode = 'request')
{
    if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $date)
        || !preg_match('/^\d{2}:\d{2}(:\d{2})?$/', $start)
        || !preg_match('/^\d{2}:\d{2}(:\d{2})?$/', $end)) {
        return "Please enter a valid date and time.";
    }
    if (strtotime($end) <= strtotime($start)) {
        return "End time must be later than start time.";
    }

    $student_id  = (int) $student_id;
    $lecturer_id = (int) $lecturer_id;
    $exclude_id  = (int) $exclude_id;

    $blocked = $conn->query("SELECT id FROM unavailable_dates
                             WHERE lecturer_id = $lecturer_id AND unavailable_date = '$date'");
    if ($blocked->num_rows > 0) {
        return "The lecturer is unavailable on that date.";
    }

    $student_statuses = $mode === 'approve' ? "'Approved'" : "'Pending','Approved','Rescheduled'";

    // Two times overlap when each one starts before the other ends.
    $res = $conn->query("
        SELECT b.student_id, b.title,
               COALESCE(s.start_time, b.requested_start) AS s_time,
               COALESCE(s.end_time, b.requested_end) AS e_time
        FROM bookings b
        LEFT JOIN slots s ON b.slot_id = s.id
        WHERE b.id <> $exclude_id
          AND COALESCE(s.slot_date, b.requested_date) = '$date'
          AND COALESCE(s.start_time, b.requested_start) < '$end'
          AND COALESCE(s.end_time, b.requested_end) > '$start'
          AND ( (b.student_id = $student_id AND b.status IN ($student_statuses))
             OR (COALESCE(s.lecturer_id, b.lecturer_id) = $lecturer_id AND b.status = 'Approved') )
        ORDER BY (b.student_id = $student_id) DESC
        LIMIT 1");

    $row = $res->fetch_assoc();
    if (!$row) {
        return '';
    }
    $time = substr($row['s_time'], 0, 5) . ' - ' . substr($row['e_time'], 0, 5);
    if ((int) $row['student_id'] === $student_id) {
        // Lecturers don't see the title of a booking that may be with someone else.
        $what = ($_SESSION['role'] ?? '') === 'student' ? '"' . htmlspecialchars($row['title']) . '"' : 'another booking';
        return "Time clash: You already have a booking request for $what on $date at $time.";
    }
    return "Time clash: You already have an approved consultation on $date, $time.";
    
}
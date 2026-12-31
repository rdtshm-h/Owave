<?php
include 'db.php';
require_once 'notification.php';
require_once 'booking_checks.php';

// Auto-cancel Pending requests older than 3 days or within 1 hour of start time
$expired = $conn->query("
    SELECT b.id, b.slot_id
    FROM bookings b
    LEFT JOIN slots s ON b.slot_id = s.id
    WHERE b.status = 'Pending'
      AND (
          b.created_at <= (NOW() - INTERVAL 3 DAY)
          OR TIMESTAMP(
              COALESCE(s.slot_date, b.requested_date),
              COALESCE(s.start_time, b.requested_start)
          ) <= (NOW() + INTERVAL 1 HOUR)
      )
");
if ($expired && $expired->num_rows > 0) {
    while ($exp = $expired->fetch_assoc()) {
        $eid = (int)$exp['id'];
        $conn->begin_transaction();
        $conn->query("UPDATE bookings SET status='Auto-Cancelled' WHERE id=$eid AND status='Pending'");
        if ($conn->affected_rows !== 1) {
            $conn->rollback();
            continue;
        }
        if (!empty($exp['slot_id'])) {
            $conn->query("UPDATE slots SET status='Open' WHERE id=" . (int)$exp['slot_id']);
        }
        $conn->commit();
        notifyBookingEvent($conn, $eid, 'auto_cancelled');
    }
}

if (!isset($_SESSION['user_id']) || $_SESSION['role'] != 'student') {
    header("Location: login.php");
    exit();
}

$uid = $_SESSION['user_id'];
$msg = "";

// 1. Handle Custom Slot Request (when lecturer hasn't opened a slot)
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['custom_request'])) {
    $lecturer_id = intval($_POST['lecturer_id']);
    $title = $conn->real_escape_string($_POST['title']);
    $desc = $conn->real_escape_string($_POST['description']);
    $consultation_type = (isset($_POST['consultation_type']) && $_POST['consultation_type'] === 'Group')
        ? 'Group'
        : 'Individual';
    $r_date = $conn->real_escape_string($_POST['requested_date']);
    $r_start = $conn->real_escape_string($_POST['requested_start']);
    $r_end = $conn->real_escape_string($_POST['requested_end']);
    $r_mode = $_POST['requested_mode'] === 'Online' ? 'Online' : 'Physical';

    $sql = "INSERT INTO bookings (slot_id, student_id, lecturer_id, title, description, consultation_type, requested_date, requested_start, requested_end, requested_mode, status) 
            VALUES (NULL, $uid, $lecturer_id, '$title', '$desc', '$consultation_type', '$r_date', '$r_start', '$r_end', '$r_mode', 'Pending')";
    $clash = findClash($conn, $uid, $lecturer_id, $r_date, $r_start, $r_end);
    if ($r_end <= $r_start) {
        $msg = "End time must be later than start time.";
    } elseif ($r_date < date('Y-m-d') || ($r_date === date('Y-m-d') && $r_start <= date('H:i'))) {
        $msg = "You cannot request a consultation for a time that has already passed.";
    } elseif ($r_start < '08:00' || $r_start > '22:00' || $r_end > '23:00') {
        $msg = "Custom consultation requests must start between 8:00 AM and 10:00 PM, and end by 11:00 PM.";
    } elseif ($clash !== '') {
        $msg = $clash;
    } elseif ($conn->query($sql)) {
        notifyBookingEvent($conn, $conn->insert_id, 'created');
        $msg = "Custom consultation request sent to lecturer!";
    } else {
        $msg = "Error submitting custom request: " . $conn->error;
    }
}

// 2. Handle Reschedule (Only allowed ONCE, if Approved AND >= 2 hours before start)
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['reschedule_booking'])) {
    $bid       = intval($_POST['booking_id']);
    $new_date  = $_POST['new_date'] ?? '';
    $new_start = $_POST['new_start'] ?? '';
    $new_end   = $_POST['new_end'] ?? '';
    $note      = $conn->real_escape_string(trim($_POST['reschedule_note'] ?? ''));

    $check = $conn->query("
        SELECT b.*,
               COALESCE(s.slot_date, b.requested_date) AS cur_date,
               COALESCE(s.start_time, b.requested_start) AS cur_start
        FROM bookings b
        LEFT JOIN slots s ON b.slot_id = s.id
        WHERE b.id = $bid AND b.student_id = $uid AND b.status = 'Approved'
    ");

    if (!$check) {
        $msg = "SQL Error (check): " . $conn->error;
    } elseif ($check->num_rows === 0) {
        $msg = "Cannot reschedule: booking #$bid is not Approved or does not belong to you.";
    } else {
        $row = $check->fetch_assoc();
        $consult_ts = strtotime($row['cur_date'] . ' ' . $row['cur_start']);

        if (!empty($row['reschedule_note'])) {
            $msg = "Cannot reschedule: this booking has already been rescheduled once.";
        } elseif ($consult_ts === false || ($consult_ts - time()) < 7200) {
            $msg = "Cannot reschedule: must be at least 2 hours before the consultation time.";
        } elseif (($clash = findClash($conn, $row['student_id'], $uid, $new_date, $new_start, $new_end, $bid)) !== '') {
            $msg = $clash;
        } else {
            if (!empty($row['slot_id'])) {
                $conn->query("UPDATE slots SET status='Open' WHERE id=" . (int)$row['slot_id']);
            }
            $upd = $conn->query("UPDATE bookings SET
                slot_id = NULL,
                requested_date = '$new_date',
                requested_start = '$new_start',
                requested_end = '$new_end',
                reschedule_note = '$note',
                status = 'Rescheduled'
                WHERE id = $bid");

            if (!$upd) {
                $msg = "SQL Error (update): " . $conn->error;
            } else {
                notifyBookingEvent($conn, $bid, 'rescheduled', 'student');
                $msg = "Reschedule request submitted! Waiting for lecturer confirmation.";
            }
        }
    }
}

// 3. Handle Cancel
if (isset($_GET['cancel'])) {
    $bid = intval($_GET['cancel']);
    $slot_row = $conn->query("SELECT slot_id FROM bookings WHERE id=$bid AND student_id=$uid")->fetch_assoc();
    if ($slot_row) {
        $conn->query("UPDATE bookings SET status='Cancelled' WHERE id=$bid AND student_id=$uid AND status IN ('Pending','Approved','Rescheduled')");
        if ($conn->affected_rows === 1) {
            notifyBookingEvent($conn, $bid, 'cancelled', 'student');
            if (!empty($slot_row['slot_id'])) {
                $conn->query("UPDATE slots SET status='Open' WHERE id=" . (int)$slot_row['slot_id']);
            }
        }
    }
    header("Location: my_requests.php");
    exit();
}

// Fetch Lecturers for the Custom Request dropdown
$lecturers = $conn->query("SELECT id, full_name FROM users WHERE role='lecturer' ORDER BY full_name ASC");

// Fetch Student Requests (LEFT JOIN slots so custom requests with NULL slot_id also appear)
$filter = isset($_GET['status']) ? $conn->real_escape_string($_GET['status']) : '';
$sql = "SELECT b.*, 
        COALESCE(s.slot_date, b.requested_date) AS final_date,
        COALESCE(s.start_time, b.requested_start) AS final_start,
        COALESCE(s.end_time, b.requested_end) AS final_end,
        COALESCE(s.mode, b.requested_mode) AS final_mode,
        COALESCE(s.location_or_link, 'To be confirmed by lecturer') AS final_loc,
        u.full_name AS lecturer_name
        FROM bookings b
        LEFT JOIN slots s ON b.slot_id = s.id
        JOIN users u ON COALESCE(s.lecturer_id, b.lecturer_id) = u.id
        WHERE b.student_id = $uid";
if ($filter === 'Cancelled') {
    $sql .= " AND b.status IN ('Cancelled', 'Auto-Cancelled')";
} elseif ($filter) {
    $sql .= " AND b.status = '$filter'";
}
$sql .= " ORDER BY b.id DESC";
$requests = $conn->query($sql);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>My Requests - CONSULTWAVE</title>
    <link rel="stylesheet" href="css/style.css?v3">
    <script>
        function toggleBox(id) {
            var el = document.getElementById(id);
            el.style.display = (el.style.display === 'none' || el.style.display === '') ? 'block' : 'none';
        }
    </script>
</head>
<body>
<div class="dashboard-layout">
    <div class="sidebar">
        <div>
            <div class="brand-logo">CONSULTWAVE <span>CONSULTATION SYSTEM</span></div>
            <div class="nav-section-title">Workspace</div>
            <div class="nav-links">
                <a href="student_dashboard.php">Overview</a>
                <a href="find_slot.php">Find a slot</a>
                <a href="my_requests.php" class="active">My requests</a>
                <a href="upcoming.php">Upcoming</a>
            </div>
        </div>
        <div class="user-profile-box">
            <strong><?= htmlspecialchars($_SESSION['full_name']) ?></strong>
            <span>Student</span><br>
            <a href="logout.php" class="logout-link">Log out</a>
        </div>
    </div>

    <div class="main-content">
        <?php include 'back_button.php'; ?>
        <div class="top-header">
            <div>
                <div class="role-tag">Student Dashboard</div>
                <h1>My requests</h1>
            </div>
            <button onclick="toggleBox('customRequestForm')" class="btn-green">+ Request Custom Slot</button>
            <?php include 'bell.php'; ?>
        </div>

        <?php if ($msg):
            $ok = preg_match('/^(Consultation request submitted|Custom consultation request sent|Reschedule request submitted)/', $msg);
        ?>
            <div class="alert <?= $ok ? '' : 'alert-error' ?>"><?= $msg ?></div>
        <?php endif; ?>

        <!-- Hidden Custom Request Form (When lecturer hasn't opened a slot) -->
        <div id="customRequestForm" class="card" style="display:none; margin-bottom:24px; border:1px solid #694d75;">
            <h3 style="margin-bottom:6px;">Request a Custom Consultation Time</h3>
            <p style="font-size:13px; color:#7d6b85; margin-bottom:16px;">Lecturer hasn't opened a slot? Propose a preferred date and time directly.</p>
            <form method="POST">
                <div style="display:grid; grid-template-columns: 1fr 1fr 220px; gap:14px;">
                    <div class="form-group">
                        <label>Select Lecturer</label>
                        <select name="lecturer_id" required>
                            <option value="">-- Choose Lecturer --</option>
                            <?php while($l = $lecturers->fetch_assoc()): ?>
                                <option value="<?= $l['id'] ?>"><?= htmlspecialchars($l['full_name']) ?></option>
                            <?php endwhile; ?>
                        </select>
                    </div>
                    <div class="form-group">
                        <label>Consultation Topic</label>
                        <input type="text" name="title" placeholder="e.g., FYP Chapter 1 Review" required>
                    </div>
                    <div class="form-group">
                        <label>Consultation as</label>
                        <div style="display:flex; gap:8px;">
                            <label style="flex:1; display:flex; align-items:center; justify-content:center; gap:6px; padding:9px; border:1px solid #d8d0e0; border-radius:8px; cursor:pointer; font-size:13px;">
                                <input type="radio" name="consultation_type" value="Individual" checked> Individual
                            </label>
                            <label style="flex:1; display:flex; align-items:center; justify-content:center; gap:6px; padding:9px; border:1px solid #d8d0e0; border-radius:8px; cursor:pointer; font-size:13px;">
                                <input type="radio" name="consultation_type" value="Group"> Group (Max 5)
                            </label>
                        </div>
                    </div>
                </div>

                <div style="display:grid; grid-template-columns: 1fr 1fr 1fr 1fr; gap:14px;">
                    <div class="form-group">
                        <label>Preferred Date</label>
                        <input type="date" id="req_date" name="requested_date" min="<?= date('Y-m-d') ?>" value="<?= date('Y-m-d') ?>" required>
                    </div>
                    <div class="form-group">
                        <label>Start Time</label>
                        <select id="req_start" name="requested_start" required></select>
                    </div>
                    <div class="form-group">
                        <label>End Time</label>
                        <select id="req_end" name="requested_end" required></select>
                    </div>
                    <div class="form-group">
                        <label>Mode</label>
                        <select name="requested_mode">
                            <option value="Physical">Physical</option>
                            <option value="Online">Online</option>
                        </select>
                    </div>
                </div>

                <div class="form-group">
                    <label>Reason / Agenda</label>
                    <input type="text" name="description" placeholder="Briefly describe what you'd like to discuss..." required>
                </div>

                <button type="submit" name="custom_request" class="btn-plum" style="width:auto; padding:10px 24px;">Submit Custom Request</button>
            </form>
        </div>

        <!-- Status Filter Tabs -->
        <div style="margin-bottom:20px; display:flex; gap:16px; font-size:13px;">
            <a href="my_requests.php" style="text-decoration:none; color:<?= $filter === '' ? '#694d75' : '#665d6e' ?>; font-weight:<?= $filter === '' ? '700' : '400' ?>;">All</a>
            <a href="?status=Pending" style="text-decoration:none; color:<?= $filter === 'Pending' ? '#694d75' : '#665d6e' ?>; font-weight:<?= $filter === 'Pending' ? '700' : '400' ?>;">Pending</a>
            <a href="?status=Approved" style="text-decoration:none; color:<?= $filter === 'Approved' ? '#694d75' : '#665d6e' ?>; font-weight:<?= $filter === 'Approved' ? '700' : '400' ?>;">Approved</a>
            <a href="?status=Rescheduled" style="text-decoration:none; color:<?= $filter === 'Rescheduled' ? '#694d75' : '#665d6e' ?>; font-weight:<?= $filter === 'Rescheduled' ? '700' : '400' ?>;">Rescheduled</a>
            <a href="?status=Rejected" style="text-decoration:none; color:<?= $filter === 'Rejected' ? '#694d75' : '#665d6e' ?>; font-weight:<?= $filter === 'Rejected' ? '700' : '400' ?>;">Rejected</a>
            <a href="?status=Cancelled" style="text-decoration:none; color:<?= $filter === 'Cancelled' ? '#694d75' : '#665d6e' ?>; font-weight:<?= $filter === 'Cancelled' ? '700' : '400' ?>;">Cancelled</a>
            <a href="?status=Completed" style="text-decoration:none; color:<?= $filter === 'Completed' ? '#694d75' : '#665d6e' ?>; font-weight:<?= $filter === 'Completed' ? '700' : '400' ?>;">Completed</a>
        </div>

        <!-- Request List -->
        <?php if ($requests && $requests->num_rows > 0): ?>
            <?php while($r = $requests->fetch_assoc()): ?>
        <?php
            $ctype = ($r['consultation_type'] ?? 'Individual') === 'Group' ? 'Group' : 'Individual';
            $consult_ts = strtotime($r['final_date'] . ' ' . $r['final_start']);
            $already_rescheduled = !empty($r['reschedule_note']);
            $can_reschedule = ($r['status'] === 'Approved' && !$already_rescheduled && ($consult_ts - time()) >= 7200);
        ?>
        <div class="card" style="margin-bottom:16px;">
            <div style="display:flex; justify-content:space-between; align-items:flex-start;">
                <div>
                    <h3 style="font-size:17px;">
                        <?= htmlspecialchars($r['title']) ?>
                        <span style="font-size:11px; background:<?= $ctype === 'Group' ? '#fef3c7' : '#eef2ff' ?>; color:<?= $ctype === 'Group' ? '#92400e' : '#3730a3' ?>; padding:2px 8px; border-radius:4px; margin-left:6px;">
                            <?= $ctype ?>
                        </span>
                        <?php if(is_null($r['slot_id']) && $r['status'] != 'Rescheduled'): ?>
                            <span style="font-size:11px; background:#f3eff6; color:#694d75; padding:2px 8px; border-radius:4px; margin-left:6px;">Custom Request</span>
                        <?php endif; ?>
                    </h3>
                    <small style="color:#7d6b85;">
                        <?= htmlspecialchars($r['lecturer_name']) ?> • 
                        <?= date('D, d M Y', strtotime($r['final_date'])) ?> • 
                        <?= substr($r['final_start'],0,5) ?> - <?= substr($r['final_end'],0,5) ?>
                    </small>
                    <p style="font-size:13px; margin-top:8px; color:#4f4657;"><?= htmlspecialchars($r['description']) ?></p>
                    <p style="font-size:12px; margin-top:6px; color:#694d75;"><?= $r['final_mode'] ?>: <?= htmlspecialchars($r['final_loc']) ?></p>
                    
                    <?php if(!empty($r['reschedule_note'])): ?>
                        <p style="font-size:12px; margin-top:6px; color:#3730a3; background:#eef2ff; padding:6px 10px; border-radius:6px;">
                            <strong>Reschedule Note:</strong> <?= htmlspecialchars($r['reschedule_note']) ?>
                        </p>
                    <?php endif; ?>
                </div>

                <div style="text-align:right;">
                    <span class="badge badge-<?= $r['status'] ?>"><?= $r['status'] ?></span><br><br>
                    
                    <?php if ($can_reschedule): ?>
                        <button onclick="toggleBox('resched_<?= $r['id'] ?>')" style="background:#e0e7ff; color:#3730a3; border:none; padding:6px 12px; border-radius:6px; font-size:12px; font-weight:600; cursor:pointer;">
                            Reschedule
                        </button>
                    <?php elseif ($r['status'] === 'Rescheduled'): ?>
                        <span style="display:inline-block; background:#fef3c7; color:#92400e; border:1px solid #fde68a; padding:6px 12px; border-radius:6px; font-size:12px; font-weight:600;">
                            Reschedule Pending
                        </span>
                    <?php elseif ($r['status'] === 'Approved' && $already_rescheduled): ?>
                        <small style="color:#7d6b85; font-size:11px;">Already rescheduled</small>
                    <?php elseif ($r['status'] === 'Approved'): ?>
                        <small style="color:#7d6b85; font-size:11px;">Reschedule closed</small>
                    <?php endif; ?>

                    <?php if($r['status'] == 'Pending' || $r['status'] == 'Approved' || $r['status'] == 'Rescheduled'): ?>
                        <a href="?cancel=<?= $r['id'] ?>" onclick="return confirm('Cancel this request?')" style="font-size:12px; color:#b91c1c; text-decoration:none; margin-left:8px;">Cancel</a>
                    <?php endif; ?>
                </div>
            </div>

            <!-- Hidden Inline Reschedule Form (Only rendered when Approved, not yet rescheduled & >= 2h before start) -->
            <?php if ($can_reschedule): ?>
            <div id="resched_<?= $r['id'] ?>" style="display:none; margin-top:16px; padding-top:16px; border-top:1px solid #ebe6f0;">
                <form method="POST" style="display:grid; grid-template-columns: 1fr 1fr 1fr 1.5fr auto; gap:10px; align-items:end;">
                    <input type="hidden" name="booking_id" value="<?= $r['id'] ?>">
                    <div class="form-group" style="margin:0;">
                        <label>New Date</label>
                        <input type="date" name="new_date" min="<?= date('Y-m-d') ?>" required>
                    </div>
                    <div class="form-group" style="margin:0;">
                        <label>New Start</label>
                        <input type="time" name="new_start" required>
                    </div>
                    <div class="form-group" style="margin:0;">
                        <label>New End</label>
                        <input type="time" name="new_end" required>
                    </div>
                    <div class="form-group" style="margin:0;">
                        <label>Reason for Rescheduling</label>
                        <input type="text" name="reschedule_note" placeholder="e.g., Class clash" required>
                    </div>
                    <button type="submit" name="reschedule_booking" class="btn-plum" style="margin:0; padding:10px 14px;">Confirm Reschedule</button>
                </form>
            </div>
            <?php endif; ?>
        </div>
        <?php endwhile; ?>
        <?php else: ?>
            <div class="card" style="text-align:center; padding:40px 24px; color:#7d6b85;">
                <h3 style="margin-bottom:6px; color:#2b2333;">
                    <?= $filter ? "No " . htmlspecialchars($filter) . " requests" : "No requests yet" ?>
                </h3>
                <p style="font-size:13px;">
                    <?= $filter
                        ? "You don't have any consultation requests under this status."
                        : "Browse open slots or click + Request Custom Slot to book a consultation." ?>
                </p>
            </div>
        <?php endif; ?>
    </div>
</div>
<script>
const reqDate = document.getElementById('req_date');
const reqStart = document.getElementById('req_start');
const reqEnd = document.getElementById('req_end');

function generateReqTimes(startHour = 8, endHour = 23, endMinute = 0, stepMinutes = 15) {
    const times = [];
    for (let h = startHour; h <= endHour; h++) {
        for (let m = 0; m < 60; m += stepMinutes) {
            if (h === endHour && m > endMinute) continue;
            const hh = String(h).padStart(2, '0');
            const mm = String(m).padStart(2, '0');
            const value = `${hh}:${mm}`;
            const label = new Date(2000, 0, 1, h, m).toLocaleTimeString([], {
                hour: 'numeric',
                minute: '2-digit',
                hour12: true
            });
            times.push({ value, label, totalMinutes: h * 60 + m });
        }
    }
    return times;
}

const reqAllTimes = generateReqTimes(8, 23, 0, 15); // 8:00 AM - 11:00 PM in 15-min steps

function getTodayStr() {
    const now = new Date();
    const y = now.getFullYear();
    const m = String(now.getMonth() + 1).padStart(2, '0');
    const d = String(now.getDate()).padStart(2, '0');
    return `${y}-${m}-${d}`;
}

function updateReqStart() {
    const isToday = reqDate.value === getTodayStr();
    const now = new Date();
    const currentMinutes = now.getHours() * 60 + now.getMinutes();

    reqStart.innerHTML = '';
    let firstValid = null;

    reqAllTimes.forEach(t => {
        if (t.totalMinutes > 22 * 60) return; // Start time max 10:00 PM
        if (isToday && t.totalMinutes <= currentMinutes) return; // Hide past times today
        const opt = document.createElement('option');
        opt.value = t.value;
        opt.textContent = t.label;
        reqStart.appendChild(opt);
        if (!firstValid) firstValid = t.value;
    });

    if (!firstValid) {
        const opt = document.createElement('option');
        opt.value = '';
        opt.textContent = 'No times left today';
        opt.disabled = true;
        opt.selected = true;
        reqStart.appendChild(opt);
    }

    updateReqEnd();
}

function updateReqEnd() {
    const selectedStart = reqStart.value;
    reqEnd.innerHTML = '';

    if (!selectedStart) {
        const opt = document.createElement('option');
        opt.value = '';
        opt.textContent = '--';
        opt.disabled = true;
        opt.selected = true;
        reqEnd.appendChild(opt);
        return;
    }

    const [sh, sm] = selectedStart.split(':').map(Number);
    const startMins = sh * 60 + sm;

    reqAllTimes.forEach(t => {
        if (t.totalMinutes <= startMins) return; // End time must be after start time
        const opt = document.createElement('option');
        opt.value = t.value;
        opt.textContent = t.label;
        reqEnd.appendChild(opt);
    });
}

reqDate.addEventListener('change', updateReqStart);
reqStart.addEventListener('change', updateReqEnd);

updateReqStart();
</script>
</body>
</html>
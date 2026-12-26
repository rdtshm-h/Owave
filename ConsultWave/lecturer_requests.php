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

if (!isset($_SESSION['user_id']) || $_SESSION['role'] != 'lecturer') {
    header("Location: login.php");
    exit();
}

$uid = $_SESSION['user_id'];
$msg = "";

// Approve or Reject Request as well as handles Pending and Rescheduled
if (isset($_GET['action']) && isset($_GET['id'])) {
    $bid = intval($_GET['id']);
    $action = $_GET['action'] == 'approve' ? 'Approved' : 'Rejected';

    // Only this lecturer's own requests that are still waiting for an answer
    $target = $conn->query("
        SELECT b.student_id, b.slot_id,
               COALESCE(s.slot_date, b.requested_date) AS d,
               COALESCE(s.start_time, b.requested_start) AS st,
               COALESCE(s.end_time, b.requested_end) AS et
        FROM bookings b
        LEFT JOIN slots s ON b.slot_id = s.id
        WHERE b.id = $bid AND COALESCE(s.lecturer_id, b.lecturer_id) = $uid
          AND b.status IN ('Pending', 'Rescheduled')")->fetch_assoc();

    $clash = '';
    if ($target && $action === 'Approved') {
        $clash = findClash($conn, $target['student_id'], $uid, $target['d'], $target['st'], $target['et'], $bid, 'approve');
    }

    if ($clash !== '') {
        $msg = $clash;
    } else {
        if ($target) {
            $conn->query("UPDATE bookings SET status='$action' WHERE id=$bid");
            if (!empty($target['slot_id'])) {
                $new_slot_status = ($action === 'Approved') ? 'Booked' : 'Open';
                $conn->query("UPDATE slots SET status='$new_slot_status' WHERE id=" . (int)$target['slot_id']);
            }
            notifyBookingEvent($conn, $bid, $action == 'Approved' ? 'approved' : 'rejected');
        }
        header("Location: lecturer_requests.php");
        exit();
    }
}

// Both the lecturer and student can only reschedule after the booking slot already approved and atleast 2 hours before the starting time
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['lecturer_reschedule'])) {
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
        WHERE b.id = $bid AND COALESCE(s.lecturer_id, b.lecturer_id) = $uid AND b.status = 'Approved'
    ");

    if (!$check) {
        $msg = "SQL Error (check): " . $conn->error;
    } elseif ($check->num_rows === 0) {
        $msg = "Cannot reschedule: booking #$bid is not Approved or does not belong to you.";
    } else {
        $row = $check->fetch_assoc();
        $consult_ts = strtotime($row['cur_date'] . ' ' . $row['cur_start']);

        if ($consult_ts === false || ($consult_ts - time()) < 7200) {
            $msg = "Cannot reschedule: must be at least 2 hours before the consultation time.";
        } elseif (($clash = findClash($conn, $row['student_id'], $uid, $new_date, $new_start, $new_end, $bid)) !== '') {
            $msg = $clash;
        } else {
            if (!empty($row['slot_id'])) {
                $conn->query("UPDATE slots SET status='Open' WHERE id=" . (int)$row['slot_id']);
            }
            $upd = $conn->query("UPDATE bookings SET 
                slot_id = NULL,
                lecturer_id = $uid,
                requested_date = '$new_date',
                requested_start = '$new_start',
                requested_end = '$new_end',
                reschedule_note = 'Rescheduled by Lecturer: $note',
                status = 'Approved'
                WHERE id = $bid");

            if (!$upd) {
                $msg = "SQL Error (update): " . $conn->error;
            } else {
                notifyBookingEvent($conn, $bid, 'rescheduled', 'lecturer');
                $msg = "Reschedule request submitted successfully!";
            }
        }
    }
}

$requests = $conn->query("SELECT b.*, 
                          COALESCE(s.slot_date, b.requested_date) AS final_date,
                          COALESCE(s.start_time, b.requested_start) AS final_start,
                          COALESCE(s.end_time, b.requested_end) AS final_end,
                          COALESCE(s.mode, b.requested_mode) AS final_mode,
                          u.full_name as student_name, u.email as student_email 
                          FROM bookings b 
                          LEFT JOIN slots s ON b.slot_id = s.id 
                          JOIN users u ON b.student_id = u.id 
                          WHERE COALESCE(s.lecturer_id, b.lecturer_id) = $uid 
                          ORDER BY b.id DESC");
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Consultation Requests - CONSULTWAVE</title>
    <link rel="stylesheet" href="css/style.css?v2">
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
                <a href="lecturer_dashboard.php">Overview</a>
                <a href="manage_slots.php">Manage slots</a>
                <a href="lecturer_requests.php" class="active">Requests</a>
                <a href="upcoming.php">Upcoming</a>
            </div>
        </div>
        <div class="user-profile-box">
            <strong><?= htmlspecialchars($_SESSION['full_name']) ?></strong>
            <span>Lecturer</span><br>
            <a href="logout.php" class="logout-link">Log out</a>
        </div>
    </div>

    <div class="main-content">
        <?php include 'back_button.php'; ?>
        <div class="top-header">
            <div>
                <div class="role-tag">Lecturer Workspace</div>
                <h1>Student Consultation Requests</h1>
            </div>
            <?php include 'bell.php'; ?>
        </div>

        <?php if ($msg):
    $ok = preg_match('/^(Consultation request submitted|Custom consultation request sent|Reschedule request submitted)/', $msg);
?>
    <div class="alert <?= $ok ? '' : 'alert-error' ?>"><?= $msg ?></div>
<?php endif; ?>

        <?php if ($requests && $requests->num_rows > 0): ?>
    <?php while($r = $requests->fetch_assoc()): ?>
        <?php
            $ctype = ($r['consultation_type'] ?? 'Individual') === 'Group' ? 'Group' : 'Individual';
            $consult_ts = strtotime($r['final_date'] . ' ' . $r['final_start']);
            $can_reschedule = ($r['status'] === 'Approved' && ($consult_ts - time()) >= 7200);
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
                        From: <strong><?= htmlspecialchars($r['student_name']) ?></strong> (<?= htmlspecialchars($r['student_email']) ?>) • 
                        <?= date('D, d M Y', strtotime($r['final_date'])) ?> (<?= substr($r['final_start'],0,5) ?> - <?= substr($r['final_end'],0,5) ?>) • <?= $r['final_mode'] ?>
                    </small>
                    <p style="font-size:13px; margin-top:8px; color:#4f4657;"><?= htmlspecialchars($r['description']) ?></p>
                    
                    <?php if(!empty($r['reschedule_note'])): ?>
                        <p style="font-size:12px; margin-top:6px; color:#3730a3; background:#eef2ff; padding:6px 10px; border-radius:6px;">
                            <strong>Reschedule Note:</strong> <?= htmlspecialchars($r['reschedule_note']) ?>
                        </p>
                    <?php endif; ?>
                </div>

                <div style="text-align:right;">
                    <span class="badge badge-<?= $r['status'] ?>"><?= $r['status'] ?></span><br><br>
                    
                    <?php if($r['status'] == 'Pending' || $r['status'] == 'Rescheduled'): ?>
                        <a href="?action=approve&id=<?= $r['id'] ?>" class="btn-green" style="padding:6px 12px; font-size:12px;">Approve</a>
                        <a href="?action=reject&id=<?= $r['id'] ?>" style="padding:6px 12px; font-size:12px; background:#fee2e2; color:#b91c1c; border-radius:6px; text-decoration:none; font-weight:600;">Reject</a>
                    <?php endif; ?>

                    <?php if($can_reschedule): ?>
                        <button onclick="toggleBox('lec_resched_<?= $r['id'] ?>')" style="background:#e0e7ff; color:#3730a3; border:none; padding:6px 12px; border-radius:6px; font-size:12px; font-weight:600; cursor:pointer;">
                            Reschedule
                        </button>
                    <?php elseif($r['status'] === 'Rescheduled'): ?>
                        <span style="display:inline-block; margin-top:6px; background:#fef3c7; color:#92400e; border:1px solid #fde68a; padding:5px 10px; border-radius:6px; font-size:11px; font-weight:600;">
                            Reschedule Pending
                        </span>
                    <?php elseif($r['status'] == 'Approved'): ?>
                        <small style="color:#7d6b85; font-size:11px;">Reschedule closed</small>
                    <?php endif; ?>
                </div>
            </div>

            <?php if($can_reschedule): ?>
            <div id="lec_resched_<?= $r['id'] ?>" style="display:none; margin-top:16px; padding-top:16px; border-top:1px solid #ebe6f0;">
                <form method="POST" style="display:grid; grid-template-columns: 1fr 1fr 1fr 1.5fr auto; gap:10px; align-items:end;">
                    <input type="hidden" name="booking_id" value="<?= $r['id'] ?>">
                    <div class="form-group" style="margin:0;"><label>New Date</label><input type="date" name="new_date" min="<?= date('Y-m-d') ?>" required></div>
                    <div class="form-group" style="margin:0;"><label>New Start</label><input type="time" name="new_start" required></div>
                    <div class="form-group" style="margin:0;"><label>New End</label><input type="time" name="new_end" required></div>
                    <div class="form-group" style="margin:0;"><label>Reason</label><input type="text" name="reschedule_note" placeholder="e.g., Faculty meeting" required></div>
                    <button type="submit" name="lecturer_reschedule" class="btn-plum" style="margin:0; padding:10px 14px;">Save New Time</button>
                </form>
            </div>
            <?php endif; ?>
        </div>
        <?php endwhile; ?>
<?php else: ?>
    <div class="card" style="text-align:center; padding:40px 24px; color:#7d6b85;">
        <h3 style="margin-bottom:6px; color:#2b2333;">No requests from students yet</h3>
        <p style="font-size:13px;">When students book one of your slots or send a custom consultation request, it will appear here.</p>
    </div>
<?php endif; ?>
    </div>
</div>
</body>
</html>
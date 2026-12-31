<?php
include 'db.php';
require_once 'notification.php';
require_once 'booking_checks.php';
if (!isset($_SESSION['user_id']) || $_SESSION['role'] != 'student') {
    header("Location: login.php"); exit();
}
$uid = $_SESSION['user_id'];
$msg = "";

$schools = ['TISSA', 'SBM', 'SEFB', 'SOC', 'SMMTC', 'SQS', 'SAPSP', 'SoE', 'SOG', 'SOIS'];
$lecturers = $conn->query("SELECT id, full_name FROM users WHERE role='lecturer' ORDER BY full_name ASC");
$lecturer_names = [];
if ($lecturers) {
    while ($l = $lecturers->fetch_assoc()) {
        $lecturer_names[] = $l['full_name'];
    }
}

// Handle Booking Submission
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['book_slot'])) {
    $slot_id = intval($_POST['slot_id']);
    $title = $conn->real_escape_string($_POST['title']);
    $desc = $conn->real_escape_string($_POST['description']);
    $consultation_type = (isset($_POST['consultation_type']) && $_POST['consultation_type'] === 'Group')
        ? 'Group'
        : 'Individual';

    // Check if the slot is still Open before booking
    $check_slot = $conn->query("SELECT id, lecturer_id, slot_date, start_time, end_time FROM slots WHERE id=$slot_id AND status='Open'");
    if ($check_slot && $check_slot->num_rows > 0) {
        $slot_data = $check_slot->fetch_assoc();
        $lecturer_id = (int) $slot_data['lecturer_id'];
        $clash = findClash($conn, $uid, $lecturer_id, $slot_data['slot_date'], $slot_data['start_time'], $slot_data['end_time']);
        if ($clash !== '') {
            $msg = $clash;
                } else {
            $conn->begin_transaction();
            $conn->query("UPDATE slots SET status='Booked' WHERE id=$slot_id AND status='Open'");
            if ($conn->affected_rows !== 1) {   // another student got it first
                $conn->rollback();
                $msg = "This consultation slot is no longer available.";
            } elseif ($conn->query("INSERT INTO bookings (slot_id, student_id, lecturer_id, title, description, consultation_type) VALUES ($slot_id, $uid, $lecturer_id, '$title', '$desc', '$consultation_type')")) {
                $new_booking_id = $conn->insert_id;
                $conn->commit();
                notifyBookingEvent($conn, $new_booking_id, 'created');
                header("Location: find_slot.php?booked=1");
                exit();
            } else {
                $conn->rollback();
                $msg = "Error submitting booking. Please try again.";
            }
        }
    } else {
                $msg = "This consultation slot is no longer available.";
    }
}

// Show the success message after the redirect
if (isset($_GET['booked'])) {
    $msg = "Consultation request submitted successfully!";
}

// Filters
$lecturer_name = isset($_GET['lecturer']) ? trim($_GET['lecturer']) : '';
$lecturer_esc  = $conn->real_escape_string($lecturer_name);
$school_raw = isset($_GET['school']) ? $_GET['school'] : '';
$school = in_array($school_raw, $schools, true) ? $conn->real_escape_string($school_raw) : '';
$date = isset($_GET['date']) ? $conn->real_escape_string($_GET['date']) : '';
$mode = isset($_GET['mode']) ? $conn->real_escape_string($_GET['mode']) : '';

$query = "SELECT s.*, u.full_name as lecturer_name, u.school as lecturer_school
          FROM slots s
          JOIN users u ON s.lecturer_id = u.id
          WHERE s.status = 'Open'
            AND (
                (TIME_TO_SEC(TIMEDIFF(s.end_time, s.start_time)) > 3600
                    AND TIMESTAMP(s.slot_date, s.end_time) > (NOW() + INTERVAL 1 HOUR))
                OR
                (TIME_TO_SEC(TIMEDIFF(s.end_time, s.start_time)) <= 3600
                    AND TIMESTAMP(s.slot_date, s.start_time) > NOW())
            )
            AND NOT EXISTS (
                SELECT 1 FROM bookings b
                WHERE b.slot_id = s.id
                  AND b.status IN ('Pending', 'Approved', 'Rescheduled')
            )";
            if ($lecturer_esc !== '') $query .= " AND u.full_name LIKE '%$lecturer_esc%'";
if ($school) $query .= " AND u.school = '$school'";
if ($date) $query .= " AND s.slot_date = '$date'";
if ($mode) $query .= " AND s.mode = '$mode'";
$slots = $conn->query($query);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Find a Slot - CONSULTWAVE</title>
    <link rel="stylesheet" href="css/style.css?v2">
</head>
<body>
<div class="dashboard-layout">
    <div class="sidebar">
        <div>
            <div class="brand-logo">CONSULTWAVE <span>CONSULTATION SYSTEM</span></div>
            <div class="nav-section-title">Workspace</div>
            <div class="nav-links">
                <a href="student_dashboard.php">Overview</a>
                <a href="find_slot.php" class="active">Find a slot</a>
                <a href="my_requests.php">My requests</a>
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
                <h1>Find a consultation slot</h1>
            </div>
            <?php include 'bell.php'; ?>
        </div>

        <?php if ($msg):
    $ok = preg_match('/^(Consultation request submitted|Custom consultation request sent|Reschedule request submitted)/', $msg);
?>
    <div class="alert <?= $ok ? '' : 'alert-error' ?>"><?= $msg ?></div>
<?php endif; ?>

        <div class="card">
            <form method="GET" style="display:grid; grid-template-columns: repeat(4, 1fr) auto; gap:12px; align-items:end;">
               <div class="form-group" style="margin:0; position:relative;" id="lecturerPicker">
    <label>Lecturer</label>
    <div style="position:relative; display:flex; align-items:center;">
        <input type="text" id="lecturerInput" name="lecturer" autocomplete="off"
               placeholder="Search or select lecturer..."
               value="<?= htmlspecialchars($lecturer_name) ?>" style="padding-right:30px;">
        <button type="button" id="clearLecturer" title="Clear"
                style="position:absolute; right:8px; background:none; border:none; color:#7d6b85; font-size:16px; cursor:pointer; display:<?= $lecturer_name !== '' ? 'block' : 'none' ?>;">×</button>
    </div>
    <div id="lecturerDropdown" style="display:none; position:absolute; top:100%; left:0; right:0; z-index:30; background:#fff; border:1px solid #d8d0e0; border-radius:8px; margin-top:4px; max-height:210px; overflow-y:auto; box-shadow:0 8px 20px rgba(45,27,54,0.12);">
        <div class="lec-opt" data-val="" style="padding:8px 12px; font-size:13px; color:#7d6b85; cursor:pointer;">All lecturers</div>
        <?php foreach ($lecturer_names as $name): ?>
            <div class="lec-opt" data-val="<?= htmlspecialchars($name) ?>" style="padding:8px 12px; font-size:13px; cursor:pointer;">
                <?= htmlspecialchars($name) ?>
            </div>
        <?php endforeach; ?>
    </div>
</div>
                <div class="form-group" style="margin:0;">
                    <label>School</label>
                    <select name="school">
                        <option value="">All schools</option>
                        <?php foreach ($schools as $sc): ?>
                            <option value="<?= htmlspecialchars($sc) ?>" <?= $school === $sc ? 'selected' : '' ?>>
                                <?= htmlspecialchars($sc) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="form-group" style="margin:0;">
                    <label>Date</label>
                    <input type="date" name="date" value="<?= htmlspecialchars($date) ?>">
                </div>
                <div class="form-group" style="margin:0;">
                    <label>Consultation type</label>
                    <select name="mode">
                        <option value="">All types</option>
                        <option value="Physical" <?= $mode=='Physical'?'selected':'' ?>>Physical</option>
                        <option value="Online" <?= $mode=='Online'?'selected':'' ?>>Online</option>
                    </select>
                </div>
                <button type="submit" class="btn-plum" style="margin:0; padding:11px 20px;">Filter</button>
            </form>
        </div>

       <?php
$has_filter = ($lecturer_name !== '' || $school !== '' || $date !== '' || $mode !== '');
?>
<?php if ($slots && $slots->num_rows > 0): ?>
    <div class="slot-grid">
        <?php while ($s = $slots->fetch_assoc()): ?>
            <div class="card">
                <div style="display:flex; justify-content:space-between; align-items:start; margin-bottom:12px;">
                    <div>
                        <strong><?= htmlspecialchars($s['lecturer_name']) ?></strong>
                        <?php if (!empty($s['lecturer_school'])): ?>
                            <span style="color:#7d6b85; font-size:12px;">• <?= htmlspecialchars($s['lecturer_school']) ?></span>
                        <?php endif; ?><br>
                        <small style="color:#7d6b85;"><?= date('D, d M Y', strtotime($s['slot_date'])) ?></small>
                    </div>
                    <span class="badge badge-Open">Open</span>
                </div>
                <p style="font-size:13px; margin-bottom:14px;">
                    Time: <strong><?= substr($s['start_time'], 0, 5) ?> - <?= substr($s['end_time'], 0, 5) ?></strong><br>
                    Mode: <strong><?= $s['mode'] ?></strong> (<?= htmlspecialchars($s['location_or_link']) ?>)
                </p>
                <form method="POST" style="border-top:1px solid #f0ecf5; padding-top:12px;">
                    <input type="hidden" name="slot_id" value="<?= $s['id'] ?>">
                    <div class="form-group" style="margin-bottom:10px;">
                        <label style="display:block; font-size:12px; margin-bottom:6px;">Consultation as</label>
                        <div style="display:flex; gap:8px;">
                            <label style="flex:1; display:flex; align-items:center; justify-content:flex-start; gap:8px; padding:8px 12px; border:1px solid #d8d0e0; 
                                          border-radius:8px; background:#fff; cursor:pointer; font-size:13px; margin:0; white-space:nowrap;">
                                <input type="radio" name="consultation_type" value="Individual" checked
                                       style="width:16px; min-width:16px; height:16px; margin:0; padding:0; accent-color:#694d75;"
                                       onchange="this.closest('form').querySelector('.group-note').style.display='none';">
                                Individual
                            </label>
                            <label style="flex:1; display:flex; align-items:center; justify-content:flex-start; gap:8px; padding:8px 12px; border:1px solid #d8d0e0;
                                          border-radius:8px; background:#fff; cursor:pointer; font-size:13px; margin:0; white-space:nowrap;">
                                <input type="radio" name="consultation_type" value="Group"
                                       style="width:16px; min-width:16px; height:16px; margin:0; padding:0; accent-color:#694d75;"
                                       onchange="this.closest('form').querySelector('.group-note').style.display='block';">
                                Group
                            </label>
                        </div>
                        <small class="group-note" style="display:none; color:#92400e; font-size:11px; margin-top:4px;">
                            * Maximum 5 persons per group consultation.
                        </small>
                    </div>
                    <div class="form-group" style="margin-bottom:8px;">
                        <input type="text" name="title" placeholder="Topic (e.g., FYP Proposal)" required>
                    </div>
                    <div class="form-group" style="margin-bottom:8px;">
                        <input type="text" name="description" placeholder="Brief note for lecturer..." required>
                    </div>
                    <button type="submit" name="book_slot" class="btn-green" style="width:100%;">Select & Book Slot</button>
                </form>
            </div>
        <?php endwhile; ?>
    </div>
<?php else: ?>
    <div class="card" style="padding:14px 18px; display:flex; align-items:center; justify-content:space-between; gap:12px;">
        <span style="font-size:13px; color:#991b1b;">
            <?= $has_filter
                ? 'No consultation slots match your search.'
                : 'No open consultation slots available right now.' ?>
        </span>
        <?php if ($has_filter): ?>
            <a href="find_slot.php"
               style="padding:5px 12px; font-size:12px; border-radius:6px; border:1px solid #d8d0e0; background:#fff; color:#4b3554; text-decoration:none;
                      white-space:nowrap;">Refresh
            </a>
        <?php endif; ?>
    </div>
<?php endif; ?>
<script>
(() => {
    const input = document.getElementById('lecturerInput');
    const menu  = document.getElementById('lecturerDropdown');
    const clear = document.getElementById('clearLecturer');
    const box   = document.getElementById('lecturerPicker');
    if (!input || !menu) return;

    const opts = [...menu.querySelectorAll('.lec-opt')];
    const syncClear = () => clear && (clear.style.display = input.value.trim() ? 'block' : 'none');
    const showMenu = (q = '') => {
        const s = q.trim().toLowerCase();
        opts.forEach(o => {
            const v = (o.dataset.val || '').toLowerCase();
            o.style.display = (!v || !s || v.includes(s)) ? 'block' : 'none';
        });
        menu.style.display = 'block';
    };

    input.addEventListener('focus', () => { showMenu(''); setTimeout(() => input.select(), 0); });
    input.addEventListener('click', () => showMenu(''));
    input.addEventListener('input', () => { syncClear(); showMenu(input.value); });

    opts.forEach(o => {
        o.addEventListener('mouseenter', () => o.style.background = '#f6f2fa');
        o.addEventListener('mouseleave', () => o.style.background = 'transparent');
        o.addEventListener('mousedown', e => {
            e.preventDefault();
            input.value = o.dataset.val || '';
            menu.style.display = 'none';
            syncClear();
            input.form.submit();
        });
    });

    clear?.addEventListener('click', () => { input.value = ''; syncClear(); showMenu(''); input.focus(); });
    document.addEventListener('click', e => { if (!box.contains(e.target)) menu.style.display = 'none'; });
})();
</script>
</body>
</html>
</div>
</body>
</html>

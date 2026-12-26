<?php
include 'db.php';
if (!isset($_SESSION['user_id']) || $_SESSION['role'] != 'lecturer') {
    header("Location: login.php"); exit();
}
$uid = $_SESSION['user_id'];

$msg = '';
$msg_type = '';

// Create Slot (checks time order, unavailable dates, and overlaps)
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['create_slot'])) {
    $date  = $_POST['slot_date'];
    $start = $_POST['start_time'];
    $end   = $_POST['end_time'];
    $mode  = $_POST['mode'];
    $loc   = trim($_POST['location_or_link']);

    // 1. Make sure end time is after start time
    if ($end <= $start) {
        $msg = "End time must be later than start time.";
        $msg_type = "error";
    } elseif ($date < date('Y-m-d') || ($date === date('Y-m-d') && $start <= date('H:i'))) {
        $msg = "You cannot create a slot for a time that has already passed.";
        $msg_type = "error";
    } else {
        // 2. Check if the date is blocked as unavailable
        $blocked = $conn->prepare(
            "SELECT id FROM unavailable_dates WHERE lecturer_id = ? AND unavailable_date = ?"
        );
        $blocked->bind_param("is", $uid, $date);
        $blocked->execute();
        $isBlocked = $blocked->get_result()->fetch_assoc();
        $blocked->close();

        if ($isBlocked) {
            $msg = "You cannot create a slot on $date because it is marked as unavailable. Unblock it first.";
            $msg_type = "error";
        } else {
            // 3. Check if the same lecturer already has a slot overlapping this date & time
            $check = $conn->prepare(
                "SELECT id, start_time, end_time, location_or_link
                 FROM slots
                 WHERE lecturer_id = ?
                   AND slot_date = ?
                   AND (start_time < ? AND end_time > ?)"
            );
            $check->bind_param("isss", $uid, $date, $end, $start);
            $check->execute();
            $existing = $check->get_result()->fetch_assoc();
            $check->close();

            if ($existing) {
                $exStart = substr($existing['start_time'], 0, 5);
                $exEnd   = substr($existing['end_time'], 0, 5);
                $msg = "Slot conflict! You already have a slot on $date from $exStart to $exEnd ({$existing['location_or_link']}).";
                $msg_type = "error";
            } else {
                // 4. Safe to insert
                $stmt = $conn->prepare(
                    "INSERT INTO slots (lecturer_id, slot_date, start_time, end_time, mode, location_or_link)
                     VALUES (?, ?, ?, ?, ?, ?)"
                );
                $stmt->bind_param("isssss", $uid, $date, $start, $end, $mode, $loc);
                if ($stmt->execute()) {
                    $msg = "Consultation slot created successfully.";
                    $msg_type = "success";
                } else {
                    $msg = "Could not create slot. Please try again.";
                    $msg_type = "error";
                }
                $stmt->close();
            }
        }
    }
}

// block unavailable date. Checks past dates, duplicates, and existing slots
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['block_date'])) {
    $udate = $_POST['unavailable_date'];
    $today = date('Y-m-d');

    if ($udate < $today) {
        $msg = "You cannot block a date in the past.";
        $msg_type = "error";
    } else {
        // 1. Check if date is already blocked
        $dup = $conn->prepare(
            "SELECT id FROM unavailable_dates WHERE lecturer_id = ? AND unavailable_date = ?"
        );
        $dup->bind_param("is", $uid, $udate);
        $dup->execute();
        $alreadyBlocked = $dup->get_result()->fetch_assoc();
        $dup->close();

        if ($alreadyBlocked) {
            $msg = "$udate is already marked as unavailable.";
            $msg_type = "error";
        } else {
            // 2. Check if there are already slots on this date
            $slotCheck = $conn->prepare(
                "SELECT COUNT(*) AS c FROM slots WHERE lecturer_id = ? AND slot_date = ?"
            );
            $slotCheck->bind_param("is", $uid, $udate);
            $slotCheck->execute();
            $slotCount = (int) $slotCheck->get_result()->fetch_assoc()['c'];
            $slotCheck->close();

            if ($slotCount > 0) {
                $msg = "Cannot block $udate because you still have $slotCount slot(s) scheduled on that date. Please delete them first.";
                $msg_type = "error";
            } else {
                // 3. Safe to insert
                $ins = $conn->prepare(
                    "INSERT INTO unavailable_dates (lecturer_id, unavailable_date) VALUES (?, ?)"
                );
                $ins->bind_param("is", $uid, $udate);
                if ($ins->execute()) {
                    $msg = "$udate has been blocked as unavailable.";
                    $msg_type = "success";
                } else {
                    $msg = "Could not block date. Please try again.";
                    $msg_type = "error";
                }
                $ins->close();
            }
        }
    }
}

// Unblock Date or Delete Slot
if (isset($_GET['unblock'])) {
    $id = intval($_GET['unblock']);
    $conn->query("DELETE FROM unavailable_dates WHERE id=$id AND lecturer_id=$uid");
    header("Location: manage_slots.php"); exit();
}
if (isset($_GET['delete_slot'])) {
    $id = intval($_GET['delete_slot']);
    $conn->query("DELETE FROM slots WHERE id=$id AND lecturer_id=$uid");
    header("Location: manage_slots.php"); exit();
}

$unavailable = $conn->query("SELECT * FROM unavailable_dates WHERE lecturer_id=$uid ORDER BY unavailable_date ASC");
$slots = $conn->query("
    SELECT * FROM slots
    WHERE lecturer_id=$uid
      AND (
          status != 'Open'
          OR (TIME_TO_SEC(TIMEDIFF(end_time, start_time)) > 3600
              AND TIMESTAMP(slot_date, end_time) > (NOW() + INTERVAL 1 HOUR))
          OR (TIME_TO_SEC(TIMEDIFF(end_time, start_time)) <= 3600
              AND TIMESTAMP(slot_date, start_time) > NOW())
      )
    ORDER BY slot_date ASC, start_time ASC
");
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Manage Slots - CONSULTWAVE</title>
    <link rel="stylesheet" href="css/style.css">
</head>
<body>
<div class="dashboard-layout">
    <div class="sidebar">
        <div>
            <div class="brand-logo">CONSULTWAVE <span>CONSULTATION SYSTEM</span></div>
            <div class="nav-section-title">Workspace</div>
            <div class="nav-links">
                <a href="lecturer_dashboard.php">Overview</a>
                <a href="manage_slots.php" class="active">Manage slots</a>
                <a href="lecturer_requests.php">Requests</a>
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
                <h1>Manage slots</h1>
            </div>
            <?php include 'bell.php'; ?>
        </div>

        <?php if ($msg): ?>
    <div style="
        padding: 12px 16px;
        border-radius: 8px;
        margin-bottom: 16px;
        font-size: 13px;
        background: <?= $msg_type === 'success' ? '#ecfdf5' : '#fef2f2' ?>;
        color: <?= $msg_type === 'success' ? '#065f46' : '#991b1b' ?>;
        border: 1px solid <?= $msg_type === 'success' ? '#a7f3d0' : '#fecaca' ?>;
    ">
        <?= htmlspecialchars($msg) ?>
    </div>
<?php endif; ?>

        <!-- Create New Slot Form -->
        <div class="card" style="margin-bottom:20px;">
            <h3 style="margin-bottom:14px;">+ Create a new consultation slot</h3>
            <form method="POST" style="display:grid; grid-template-columns: repeat(5, 1fr) auto; gap:10px; align-items:end;">
            <div class="form-group" style="margin:0;">
            <label>Date</label>
                <input type="date" id="slot_date" name="slot_date" min="<?= date('Y-m-d') ?>" value="<?= date('Y-m-d') ?>" required>
            </div>
            <div class="form-group" style="margin:0;">
                <label>Start Time</label>
                <select id="start_time" name="start_time" required></select>
            </div>
            <div class="form-group" style="margin:0;">
                <label>End Time</label>
                <select id="end_time" name="end_time" required></select>
            </div>
            <div class="form-group" style="margin:0;">
                    <label>Mode</label>
                    <select name="mode">
                        <option value="Physical">Physical</option>
                        <option value="Online">Online</option>
                    </select>
                </div>
                <div class="form-group" style="margin:0;"><label>Room / Meeting Link</label><input type="text" name="location_or_link" placeholder="SOC Room 204 / Meet URL" required></div>
                <button type="submit" name="create_slot" class="btn-green">Create Slot</button>
            </form>
        </div>

        <!-- Unavailable Dates Section -->
        <div class="card" style="margin-bottom:20px;">
            <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:12px;">
                <h3>Unavailable dates</h3>
                <form method="POST" style="display:flex; gap:8px;">
                    <input type="date" name="unavailable_date" min="<?= date('Y-m-d') ?>" style="padding:6px 10px; border:1px solid #ddd; border-radius:6px;" required>
                    <button type="submit" name="block_date" class="btn-plum" style="margin:0; padding:7px 14px;">Block date</button>
                </form>
            </div>
            <?php while($u = $unavailable->fetch_assoc()): ?>
                <div class="list-item">
                    <span><?= date('D, d M Y', strtotime($u['unavailable_date'])) ?></span>
                    <a href="?unblock=<?= $u['id'] ?>" style="font-size:12px; color:#694d75; text-decoration:none; border:1px solid #ddd; padding:4px 10px; border-radius:6px;">Unblock</a>
                </div>
            <?php endwhile; ?>
        </div>

        <!-- Existing Slots Grid -->
        <div class="slot-grid">
            <?php while($s = $slots->fetch_assoc()): ?>
            <div class="card">
                <div style="display:flex; justify-content:space-between; margin-bottom:8px;">
                    <strong><?= date('D, d M Y', strtotime($s['slot_date'])) ?></strong>
                    <span class="badge badge-<?= $s['status'] ?>"><?= $s['status'] ?></span>
                </div>
                <p style="font-size:13px; color:#665d6e;"><?= substr($s['start_time'],0,5) ?> - <?= substr($s['end_time'],0,5) ?> • <?= $s['mode'] ?></p>
                <p style="font-size:12px; color:#4f4657; margin-top:4px;"><?= htmlspecialchars($s['location_or_link']) ?></p>
                <div style="margin-top:14px; text-align:right;">
                    <a href="?delete_slot=<?= $s['id'] ?>" onclick="return confirm('Delete this slot?')" style="font-size:12px; color:#b91c1c; text-decoration:none;">Delete</a>
                </div>
            </div>
            <?php endwhile; ?>
        </div>
    </div>
</div>
</div>
<script>
const dateInput = document.getElementById('slot_date');
const startSelect = document.getElementById('start_time');
const endSelect = document.getElementById('end_time');

function generateTimes(startHour = 8, endHour = 22, stepMinutes = 15) {
    const times = [];
    for (let h = startHour; h <= endHour; h++) {
        for (let m = 0; m < 60; m += stepMinutes) {
            if (h === endHour && m > 0) continue;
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

const allTimes = generateTimes(8, 23, 15);

function getTodayStr() {
    const now = new Date();
    const y = now.getFullYear();
    const m = String(now.getMonth() + 1).padStart(2, '0');
    const d = String(now.getDate()).padStart(2, '0');
    return `${y}-${m}-${d}`;
}

function updateStartOptions() {
    const isToday = dateInput.value === getTodayStr();
    const now = new Date();
    const currentMinutes = now.getHours() * 60 + now.getMinutes();

    startSelect.innerHTML = '';
    let firstValid = null;

    allTimes.forEach(t => {
        if (t.totalMinutes > 22 * 60) return; // start time max 10:00 PM
        if (isToday && t.totalMinutes <= currentMinutes) return;
        const opt = document.createElement('option');
        opt.value = t.value;
        opt.textContent = t.label;
        startSelect.appendChild(opt);
        if (!firstValid) firstValid = t.value;
    });

    if (!firstValid) {
        const opt = document.createElement('option');
        opt.value = '';
        opt.textContent = 'No times left today';
        opt.disabled = true;
        opt.selected = true;
        startSelect.appendChild(opt);
    }

    updateEndOptions();
}

function updateEndOptions() {
    const selectedStart = startSelect.value;
    endSelect.innerHTML = '';

    if (!selectedStart) {
        const opt = document.createElement('option');
        opt.value = '';
        opt.textContent = '--';
        opt.disabled = true;
        opt.selected = true;
        endSelect.appendChild(opt);
        return;
    }

    const [sh, sm] = selectedStart.split(':').map(Number);
    const startMins = sh * 60 + sm;

    allTimes.forEach(t => {
        if (t.totalMinutes <= startMins) return;
        const opt = document.createElement('option');
        opt.value = t.value;
        opt.textContent = t.label;
        endSelect.appendChild(opt);
    });
}

dateInput.addEventListener('change', updateStartOptions);
startSelect.addEventListener('change', updateEndOptions);

updateStartOptions();
</script>
</body>
</html>

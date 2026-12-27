<?php
include 'db.php';
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php"); exit();
}

$uid = $_SESSION['user_id'];
$role = $_SESSION['role'];

// Lecturer action: Mark consultation as Completed
if ($role == 'lecturer' && isset($_GET['complete'])) {
    $bid = intval($_GET['complete']);
    $conn->query("UPDATE bookings b
              LEFT JOIN slots s ON b.slot_id = s.id
              SET b.status = 'Completed'
              WHERE b.id = $bid
                AND b.status = 'Approved'
                AND COALESCE(s.lecturer_id, b.lecturer_id) = $uid
                AND TIMESTAMP(COALESCE(s.slot_date, b.requested_date),
                              COALESCE(s.start_time, b.requested_start)) <= NOW()");
    header("Location: upcoming.php"); exit();
}

// Fetch upcoming approved & rescheduled Consultations based on role
if ($role == 'student') {
    $sql = "SELECT b.*,
                   COALESCE(s.slot_date, b.requested_date) AS slot_date,
                   COALESCE(s.start_time, b.requested_start) AS start_time,
                   COALESCE(s.end_time, b.requested_end) AS end_time,
                   COALESCE(s.mode, b.requested_mode) AS mode,
                   COALESCE(s.location_or_link, 'To be confirmed by lecturer') AS location_or_link,
                   u.full_name AS partner_name,
                   u.email AS partner_email
            FROM bookings b
            LEFT JOIN slots s ON b.slot_id = s.id
            JOIN users u ON COALESCE(s.lecturer_id, b.lecturer_id) = u.id
            WHERE b.student_id = $uid
              AND b.status IN ('Approved', 'Rescheduled')
              AND COALESCE(s.slot_date, b.requested_date) >= CURDATE()
            ORDER BY slot_date ASC, start_time ASC";
} else {
    $sql = "SELECT b.*,
    (TIMESTAMP(COALESCE(s.slot_date, b.requested_date), COALESCE(s.start_time, b.requested_start)) <= NOW()) AS has_started,
                   COALESCE(s.slot_date, b.requested_date) AS slot_date,
                   COALESCE(s.start_time, b.requested_start) AS start_time,
                   COALESCE(s.end_time, b.requested_end) AS end_time,
                   COALESCE(s.mode, b.requested_mode) AS mode,
                   COALESCE(s.location_or_link, 'To be confirmed') AS location_or_link,
                   u.full_name AS partner_name,
                   u.email AS partner_email
            FROM bookings b
            LEFT JOIN slots s ON b.slot_id = s.id
            JOIN users u ON b.student_id = u.id
            WHERE COALESCE(s.lecturer_id, b.lecturer_id) = $uid
              AND b.status IN ('Approved', 'Rescheduled')
              AND (COALESCE(s.slot_date, b.requested_date) >= CURDATE() OR b.status = 'Approved')
            ORDER BY slot_date ASC, start_time ASC";
}

$upcoming = $conn->query($sql);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Upcoming Consultations - CONSULTWAVE</title>
    <link rel="stylesheet" href="css/style.css">
</head>
<body>
<div class="dashboard-layout">
    <!-- Dynamic Sidebar based on Role -->
    <div class="sidebar">
        <div>
            <div class="brand-logo">CONSULTWAVE <span>CONSULTATION SYSTEM</span></div>
            <div class="nav-section-title">Workspace</div>
            <div class="nav-links">
                <?php if ($role == 'student'): ?>
                    <a href="student_dashboard.php">Overview</a>
                    <a href="find_slot.php">Find a slot</a>
                    <a href="my_requests.php">My requests</a>
                    <a href="upcoming.php" class="active">Upcoming</a>
                <?php else: ?>
                    <a href="lecturer_dashboard.php">Overview</a>
                    <a href="manage_slots.php">Manage slots</a>
                    <a href="lecturer_requests.php">Requests</a>
                    <a href="upcoming.php" class="active">Upcoming</a>
                <?php endif; ?>
            </div>
        </div>
        <div class="user-profile-box">
            <strong><?= htmlspecialchars($_SESSION['full_name']) ?></strong>
            <span><?= ucfirst($role) ?></span><br>
            <a href="logout.php" class="logout-link">Log out</a>
        </div>
    </div>

    <div class="main-content">
        <?php include 'back_button.php'; ?>
        <div class="top-header">
            <div>
                <div class="role-tag"><?= ucfirst($role) ?> Workspace</div>
                <h1>Upcoming consultations</h1>
            </div>
            <?php if ($role == 'student'): ?>
                <a href="find_slot.php" class="btn-green">+ Book another slot</a>
            <?php else: ?>
                <a href="manage_slots.php" class="btn-green">+ Create a slot</a>
                <?php include 'bell.php'; ?>
            <?php endif; ?>
        </div>

        <?php if ($upcoming->num_rows > 0): ?>
            <div class="slot-grid">
                <?php while($row = $upcoming->fetch_assoc()): ?>
                <?php $ctype = ($row['consultation_type'] ?? 'Individual') === 'Group' ? 'Group' : 'Individual'; ?>
                <div class="card">
                    <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:12px;">
                        <span style="font-size:12px; font-weight:600; color:#694d75; background:#f3eff6; padding:4px 10px; border-radius:6px;">
                            <?= date('D, d M Y', strtotime($row['slot_date'])) ?> • <?= substr($row['start_time'], 0, 5) ?> - <?= substr($row['end_time'], 0, 5) ?>
                        </span>
                        <span class="badge badge-<?= $row['status'] ?>">
                            <?= $row['status'] === 'Approved' ? 'Confirmed' : 'Rescheduled' ?>
                        </span>
                    </div>

                    <!--Reschedule note -->
                    <?php if (!empty($row['reschedule_note'])): ?>
                        <p style="font-size:12px; color:#3730a3; background:#eef2ff; padding:6px 10px; border-radius:6px; margin-bottom:12px;">
                            <strong>Reschedule Note:</strong> <?= htmlspecialchars($row['reschedule_note']) ?>
                        </p>
                    <?php endif; ?>

                    <h3 style="font-size:18px; margin-bottom:6px;">
                        <?= htmlspecialchars($row['title']) ?>
                        <span style="font-size:11px; background:<?= $ctype === 'Group' ? '#fef3c7' : '#eef2ff' ?>; color:<?= $ctype === 'Group' ? '#92400e' : '#3730a3' ?>; padding:2px 8px; border-radius:4px; margin-left:6px;">
                            <?= $ctype ?>
                        </span>
                    </h3>
                    <p style="font-size:13px; color:#665d6e; margin-bottom:12px;">
                        <?= $role == 'student' ? 'Lecturer:' : 'Student:' ?> 
                        <strong><?= htmlspecialchars($row['partner_name']) ?></strong> (<?= htmlspecialchars($row['partner_email']) ?>)
                    </p>

                    <p style="font-size:13px; color:#4f4657; margin-bottom:14px; background:#faf9fb; padding:10px; border-radius:8px; border:1px solid #f0ecf5;">
                        <?= htmlspecialchars($row['description']) ?>
                    </p>

                    <div style="display:flex; justify-content:space-between; align-items:center; border-top:1px solid #f0ecf5; padding-top:12px; font-size:13px;">
                        <div>
                            <strong><?= $row['mode'] ?>:</strong>
                            <?php if ($row['mode'] == 'Online' && filter_var($row['location_or_link'], FILTER_VALIDATE_URL)): ?>
                                <a href="<?= htmlspecialchars($row['location_or_link']) ?>" target="_blank" style="color:#3a5a40; font-weight:600;">Join Meeting</a>
                            <?php else: ?>
                                <span style="color:#4f4657;"><?= htmlspecialchars($row['location_or_link']) ?></span>
                            <?php endif; ?>
                        </div>

                        <?php if ($role == 'lecturer'):
    if ($row['status'] !== 'Approved') {
        $click = "alert('Please approve the rescheduled date and time first.'); return false;";
    } elseif (!$row['has_started']) {
        $click = "alert('You cannot mark this as completed yet. The consultation has not started.'); return false;";
    } else {
        $click = "return confirm('Mark this consultation as completed?');";
    }
?>
    <a href="?complete=<?= $row['id'] ?>" onclick="<?= $click ?>" class="btn-plum" style="width:auto; margin:0; padding:6px 12px; font-size:12px; text-decoration:none;">
        Mark Completed
    </a>
<?php endif; ?>
                    </div>
                </div>
                <?php endwhile; ?>
            </div>
        <?php else: ?>
            <div class="card" style="text-align:center; padding:48px 20px;">
                <h3 style="margin-bottom:8px;">No upcoming consultations</h3>
                <p style="font-size:14px; color:#7d6b85; margin-bottom:18px;">
                    <?= $role == 'student' ? 'You do not have any approved consultations scheduled yet.' : 'You have no confirmed student sessions on your upcoming schedule.' ?>
                </p>
                <a href="<?= $role == 'student' ? 'find_slot.php' : 'lecturer_requests.php' ?>" class="btn-plum" style="display:inline-block; width:auto; padding:10px 20px; text-decoration:none;">
                    <?= $role == 'student' ? 'Find a consultation slot' : 'Review pending requests' ?>
                </a>
            </div>
        <?php endif; ?>
    </div>
</div>
</body>
</html>

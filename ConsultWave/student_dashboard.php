<?php
include 'db.php';
if (!isset($_SESSION['user_id']) || $_SESSION['role'] != 'student') {
    header("Location: login.php"); exit();
}
$uid = $_SESSION['user_id'];

$upcoming_count = $conn->query("SELECT COUNT(*) as c FROM bookings WHERE student_id=$uid AND status='Approved'")->fetch_assoc()['c'];
$pending_count = $conn->query("SELECT COUNT(*) as c FROM bookings WHERE student_id=$uid AND status='Pending'")->fetch_assoc()['c'];
$open_slots = $conn->query("
    SELECT COUNT(*) as c
    FROM slots
    WHERE status='Open'
      AND (
          (TIME_TO_SEC(TIMEDIFF(end_time, start_time)) > 3600
              AND TIMESTAMP(slot_date, end_time) > (NOW() + INTERVAL 1 HOUR))
          OR
          (TIME_TO_SEC(TIMEDIFF(end_time, start_time)) <= 3600
              AND TIMESTAMP(slot_date, start_time) > NOW())
      )
      AND NOT EXISTS (
          SELECT 1 FROM bookings b
          WHERE b.slot_id = slots.id
            AND b.status IN ('Pending', 'Approved', 'Rescheduled')
      )
")->fetch_assoc()['c'];

$recent = $conn->query("SELECT b.*, s.slot_date, s.start_time, s.end_time FROM bookings b JOIN slots s ON b.slot_id=s.id WHERE b.student_id=$uid ORDER BY b.id DESC LIMIT 3");
$next = $conn->query("SELECT b.*, s.slot_date, s.start_time, s.end_time, s.location_or_link, u.full_name as lecturer FROM bookings b JOIN slots s ON b.slot_id=s.id JOIN users u ON s.lecturer_id=u.id WHERE b.student_id=$uid AND b.status='Approved' AND s.slot_date >= CURDATE() ORDER BY s.slot_date ASC LIMIT 1")->fetch_assoc();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Student Dashboard - CONSULTWAVE</title>
    <link rel="stylesheet" href="css/style.css?v3">
</head>
<body>
<div class="dashboard-layout">
    <div class="sidebar">
        <div>
            <div class="brand-logo">CONSULTWAVE <span>CONSULTATION SYSTEM</span></div>
            <div class="nav-section-title">Workspace</div>
            <div class="nav-links">
                <a href="student_dashboard.php" class="active">Overview</a>
                <a href="find_slot.php">Find a slot</a>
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
        <div class="top-header">
            <div>
                <div class="role-tag">Student Dashboard</div>
                <h1>Welcome, <?= htmlspecialchars($_SESSION['full_name']) ?></h1>
            </div>
            <a href="find_slot.php" class="btn-green">+ Book a consultation</a>
            <?php include 'bell.php'; ?>
        </div>

        <div class="banner-card">
            <small>Booking & Schedule</small>
            <h3>Need a conversation with your lecturer?</h3>
            <p>Browse open slots, send a custom request, and see when you're confirmed.</p>
        </div>

         <div class="stats-grid">
            <a href="upcoming.php" class="stat-card stat-link" style="text-decoration:none; color:inherit; display:block;">
                <small style="color:#7d6b85; text-decoration:none;">Upcoming consultation</small>
                <h2 style="color:#2b2333; text-decoration:none;"><?= $upcoming_count ?></h2>
            </a>
            <a href="my_requests.php?status=Pending" class="stat-card stat-link" style="text-decoration:none; color:inherit; display:block;">
                <small style="color:#7d6b85; text-decoration:none;">Awaiting response</small>
                <h2 style="color:#2b2333; text-decoration:none;"><?= $pending_count ?></h2>
            </a>
            <a href="find_slot.php" class="stat-card stat-link" style="text-decoration:none; color:inherit; display:block;">
                <small style="color:#7d6b85; text-decoration:none;">Open slots</small>
                <h2 style="color:#2b2333; text-decoration:none;"><?= $open_slots ?></h2>
            </a>
        </div>

        <div class="two-col-grid">
            <div class="card">
                <div style="display:flex; justify-content:space-between; margin-bottom:12px;">
                    <h3>Recent requests</h3>
                    <a href="my_requests.php" style="font-size:12px; color:#694d75;">View all</a>
                </div>
                <?php while($r = $recent->fetch_assoc()): ?>
                <div class="list-item">
                    <div>
                        <strong><?= htmlspecialchars($r['title']) ?></strong><br>
                        <small style="color:#7d6b85;"><?= date('D, d M Y', strtotime($r['slot_date'])) ?> • <?= substr($r['start_time'],0,5) ?> - <?= substr($r['end_time'],0,5) ?></small>
                    </div>
                    <span class="badge badge-<?= $r['status'] ?>"><?= $r['status'] ?></span>
                </div>
                <?php endwhile; ?>
            </div>

            <div class="card">
                <h3 style="margin-bottom:12px;">Next consultation</h3>
                <?php if($next): ?>
                    <strong><?= htmlspecialchars($next['title']) ?></strong>
                    <p style="font-size:13px; color:#665d6e; margin:6px 0;">With <?= htmlspecialchars($next['lecturer']) ?><br><?= date('D, d M Y', strtotime($next['slot_date'])) ?> • <?= substr($next['start_time'],0,5) ?></p>
                    <div style="background:#f4f1f7; padding:10px; border-radius:6px; font-size:12px; margin-top:10px;">
                        Location/Link: <strong><?= htmlspecialchars($next['location_or_link']) ?></strong>
                    </div>
                <?php else: ?>
                    <p style="font-size:13px; color:#7d6b85;">No upcoming approved consultations.</p>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>
</body>
</html>

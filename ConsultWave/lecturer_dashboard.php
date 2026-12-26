<?php
include 'db.php';
if (!isset($_SESSION['user_id']) || $_SESSION['role'] != 'lecturer') {
    header("Location: login.php"); exit();
}
$uid = $_SESSION['user_id'];

$approved = $conn->query("
    SELECT COUNT(*) as c
    FROM bookings b
    LEFT JOIN slots s ON b.slot_id = s.id
    WHERE COALESCE(s.lecturer_id, b.lecturer_id) = $uid
      AND b.status = 'Approved'
      AND COALESCE(s.slot_date, b.requested_date) >= CURDATE()
")->fetch_assoc()['c'];
$pending = $conn->query("SELECT COUNT(*) as c FROM bookings b LEFT JOIN slots s ON b.slot_id=s.id WHERE COALESCE(s.lecturer_id, b.lecturer_id)=$uid AND b.status IN ('Pending', 'Rescheduled')")->fetch_assoc()['c'];
$open = $conn->query("
    SELECT COUNT(*) as c
    FROM slots
    WHERE lecturer_id=$uid
      AND status='Open'
      AND (
          (TIME_TO_SEC(TIMEDIFF(end_time, start_time)) > 3600
              AND TIMESTAMP(slot_date, end_time) > (NOW() + INTERVAL 1 HOUR))
          OR
          (TIME_TO_SEC(TIMEDIFF(end_time, start_time)) <= 3600
              AND TIMESTAMP(slot_date, start_time) > NOW())
      )
")->fetch_assoc()['c'];

$recent = $conn->query("SELECT b.*, 
    COALESCE(s.slot_date, b.requested_date) AS slot_date, 
    COALESCE(s.start_time, b.requested_start) AS start_time, 
    COALESCE(s.end_time, b.requested_end) AS end_time, 
    u.full_name AS student 
    FROM bookings b 
    LEFT JOIN slots s ON b.slot_id = s.id 
    JOIN users u ON b.student_id = u.id 
    WHERE COALESCE(s.lecturer_id, b.lecturer_id) = $uid 
    ORDER BY b.id DESC LIMIT 3");

$next = $conn->query("SELECT b.*, 
    COALESCE(s.slot_date, b.requested_date) AS slot_date, 
    COALESCE(s.start_time, b.requested_start) AS start_time, 
    COALESCE(s.location_or_link, 'To be confirmed by lecturer') AS location_or_link, 
    u.full_name as student 
    FROM bookings b 
    LEFT JOIN slots s ON b.slot_id=s.id 
    JOIN users u ON b.student_id=u.id 
    WHERE COALESCE(s.lecturer_id, b.lecturer_id)=$uid 
      AND b.status='Approved' 
      AND COALESCE(s.slot_date, b.requested_date) >= CURDATE() 
    ORDER BY slot_date ASC LIMIT 1")->fetch_assoc();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Lecturer Dashboard - CONSULTWAVE</title>
    <link rel="stylesheet" href="css/style.css?v=2">
</head>
<body>
<div class="dashboard-layout">
    <div class="sidebar">
        <div>
            <div class="brand-logo">CONSULTWAVE <span>CONSULTATION SYSTEM</span></div>
            <div class="nav-section-title">Workspace</div>
            <div class="nav-links">
                <a href="lecturer_dashboard.php" class="active">Overview</a>
                <a href="manage_slots.php">Manage slots</a>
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
        <div class="top-header">
            <div>
                <div class="role-tag">Lecturer Dashboard</div>
                <h1>Welcome, <?= htmlspecialchars($_SESSION['full_name']) ?></h1>
            </div>
            <a href="manage_slots.php" class="btn-green">+ Create a slot</a>
            <?php include 'bell.php'; ?>
        </div>

        <div class="banner-card">
            <small>Your Consultation Desk</small>
            <h3>Manage Student Consultation.</h3>
            <p>Share availability, review incoming bookings and update open times in one place.</p>
        </div>

        <div class="stats-grid">
            <a href="upcoming.php" class="stat-card stat-link" style="text-decoration:none; color:inherit; display:block;">
                <small style="color:#7d6b85; text-decoration:none;">Upcoming consultation</small>
                <h2 style="color:#2b2333; text-decoration:none;"><?= $approved ?></h2>
            </a>
            <a href="lecturer_requests.php" class="stat-card stat-link" style="text-decoration:none; color:inherit; display:block;">
                <small style="color:#7d6b85; text-decoration:none;">Pending response</small>
                <h2 style="color:#2b2333; text-decoration:none;"><?= $pending ?></h2>
            </a>
            <a href="manage_slots.php" class="stat-card stat-link" style="text-decoration:none; color:inherit; display:block;">
                <small style="color:#7d6b85; text-decoration:none;">Open slots</small>
                <h2 style="color:#2b2333; text-decoration:none;"><?= $open ?></h2>
            </a>
        </div>

        <div class="two-col-grid">
            <div class="card">
                <div style="display:flex; justify-content:space-between; margin-bottom:12px;">
                    <h3>Recent requests</h3>
                    <a href="lecturer_requests.php" style="font-size:12px; color:#694d75;">View all</a>
                </div>
                <?php while($r = $recent->fetch_assoc()): ?>
                <div class="list-item">
                    <div>
                        <strong><?= htmlspecialchars($r['title']) ?> (<?= htmlspecialchars($r['student']) ?>)</strong><br>
                        <small style="color:#7d6b85;"><?= date('D, d M Y', strtotime($r['slot_date'])) ?> • <?= substr($r['start_time'],0,5) ?></small>
                    </div>
                    <span class="badge badge-<?= $r['status'] ?>"><?= $r['status'] ?></span>
                </div>
                <?php endwhile; ?>
            </div>

            <div class="card">
                <h3 style="margin-bottom:12px;">Next consultation</h3>
                <?php if($next): ?>
                    <strong><?= htmlspecialchars($next['title']) ?></strong>
                    <p style="font-size:13px; color:#665d6e; margin:6px 0;">Student: <?= htmlspecialchars($next['student']) ?><br><?= date('D, d M Y', strtotime($next['slot_date'])) ?> • <?= substr($next['start_time'],0,5) ?></p>
                    <div style="background:#f4f1f7; padding:10px; border-radius:6px; font-size:12px; margin-top:10px;">
                        Location/Link: <strong><?= htmlspecialchars($next['location_or_link']) ?></strong>
                    </div>
                <?php else: ?>
                    <p style="font-size:13px; color:#7d6b85;">No upcoming consultations scheduled.</p>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>
</body>
</html>
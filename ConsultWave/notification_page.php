<?php
include 'db.php';
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php"); exit();
}
$uid  = (int) $_SESSION['user_id'];
$role = $_SESSION['role'];
$target = ($role == 'student') ? 'my_requests.php' : 'lecturer_requests.php';

// Open one notification: mark it as read, then go to the related page
if (isset($_GET['open'])) {
    $nid = intval($_GET['open']);
    $conn->query("UPDATE notifications SET is_read = 1 WHERE id = $nid AND user_id = $uid");
    header("Location: $target"); exit();
}

// Mark one notification as read (stay on this page)
if (isset($_GET['read'])) {
    $nid = intval($_GET['read']);
    $conn->query("UPDATE notifications SET is_read = 1 WHERE id = $nid AND user_id = $uid");
    header("Location: notification_page.php"); exit();
}

// Mark all as read
if (isset($_GET['read_all'])) {
    $conn->query("UPDATE notifications SET is_read = 1 WHERE user_id = $uid AND is_read = 0");
    header("Location: notification_page.php"); exit();
}

$notifs = $conn->query("SELECT id, booking_id, message, is_read, created_at
                        FROM notifications WHERE user_id = $uid
                        ORDER BY created_at DESC, id DESC LIMIT 50");
$unread = (int) $conn->query("SELECT COUNT(*) AS c FROM notifications WHERE user_id = $uid AND is_read = 0")->fetch_assoc()['c'];
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Notifications - CONSULTWAVE</title>
    <link rel="stylesheet" href="css/style.css">
</head>
<body>
<div class="dashboard-layout">
    <div class="sidebar">
        <div>
            <div class="brand-logo">CONSULTWAVE <span>ACADEMIC CONSULTATION SYSTEM</span></div>
            <div class="nav-section-title">Workspace</div>
            <div class="nav-links">
                <?php if ($role == 'student'): ?>
                    <a href="student_dashboard.php">Overview</a>
                    <a href="find_slot.php">Find a slot</a>
                    <a href="my_requests.php">My requests</a>
                    <a href="upcoming.php">Upcoming</a>
                <?php else: ?>
                    <a href="lecturer_dashboard.php">Overview</a>
                    <a href="manage_slots.php">Manage slots</a>
                    <a href="lecturer_requests.php">Requests</a>
                    <a href="upcoming.php">Upcoming</a>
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
        <div class="top-header">
            <div>
                <div class="role-tag"><?= ucfirst($role) ?> Workspace</div>
                <h1>Notifications</h1>
            </div>
            <?php if ($unread > 0): ?>
                <a href="?read_all=1" class="btn-outline">Mark all as read</a>
            <?php endif; ?>
            <?php include 'bell.php'; ?>
        </div>

        <div class="card">
            <?php if ($notifs && $notifs->num_rows > 0): ?>
                <?php while ($n = $notifs->fetch_assoc()): ?>
                <div class="notif-item <?= $n['is_read'] ? '' : 'unread' ?>">
                    <div>
                        <p class="notif-msg"><?= htmlspecialchars($n['message']) ?></p>
                        <p class="notif-time"><?= date('D, d M Y, H:i', strtotime($n['created_at'])) ?></p>
                    </div>
                    <div class="notif-actions">
                        <a href="?open=<?= $n['id'] ?>">View</a>
                        <?php if (!$n['is_read']): ?>
                            <a href="?read=<?= $n['id'] ?>">Mark as read</a>
                        <?php endif; ?>
                    </div>
                </div>
                <?php endwhile; ?>
            <?php else: ?>
                <div style="text-align:center; padding:40px 20px;">
                    <h3 style="margin-bottom:8px;">No notifications yet</h3>
                    <p style="font-size:14px; color:#7d6b85;">You will see updates about your consultations here.</p>
                </div>
            <?php endif; ?>
        </div>
    </div>
</div>
</body>
</html>
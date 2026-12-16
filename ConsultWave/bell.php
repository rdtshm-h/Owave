<?php
if (isset($_SESSION['user_id'], $conn)) {
    $bell_uid   = (int) $_SESSION['user_id'];
    $bell_res   = $conn->query("SELECT COUNT(*) AS c FROM notifications WHERE user_id = $bell_uid AND is_read = 0");
    $bell_count = $bell_res ? (int) $bell_res->fetch_assoc()['c'] : 0;
?>
<a href="notification_page.php" class="bell-btn" title="Notifications" aria-label="Notifications">
    <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
        <path d="M18 8A6 6 0 0 0 6 8c0 7-3 9-3 9h18s-3-2-3-9"/>
        <path d="M13.73 21a2 2 0 0 1-3.46 0"/>
    </svg>
    <?php if ($bell_count > 0): ?>
        <span class="bell-badge"><?= $bell_count > 9 ? '9+' : $bell_count ?></span>
    <?php endif; ?>
</a>
<?php } ?>
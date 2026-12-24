<?php

require_once __DIR__ . '/db.php';
require_once __DIR__ . '/notification.php';

$res = $conn->query(
    "SELECT id, slot_id FROM bookings
     WHERE status = 'Pending' AND created_at <= (NOW() - INTERVAL 3 DAY)"
);

$count = 0;
while ($row = $res->fetch_assoc()) {
    $bid = (int) $row['id'];

    $conn->begin_transaction();
    $conn->query("UPDATE bookings SET status = 'Auto-Cancelled' WHERE id = $bid AND status = 'Pending'");

    if ($conn->affected_rows !== 1) {   // someone approved/rejected it in the meantime
        $conn->rollback();
        continue;
    }
    if (!empty($row['slot_id'])) {      // release the slot so others can book it
        $conn->query('UPDATE slots SET status = \'Open\' WHERE id = ' . (int) $row['slot_id']);
    }
    $conn->commit();

    notifyBookingEvent($conn, $bid, 'auto_cancelled');
    $count++;
}

echo "$count request(s) auto-cancelled.\n";

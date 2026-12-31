<?php

require_once __DIR__ . '/db.php';
require_once __DIR__ . '/notification.php';

$res = $conn->query("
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
        $conn->query("UPDATE slots SET status = 'Open' WHERE id = " . (int) $row['slot_id']);
    }
    $conn->commit();

    notifyBookingEvent($conn, $bid, 'auto_cancelled');
    $count++;
}

echo "$count request(s) auto-cancelled.\n";
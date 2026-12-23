<?php

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception as MailException;

require_once __DIR__ . '/phpmailer/src/Exception.php';
require_once __DIR__ . '/phpmailer/src/PHPMailer.php';
require_once __DIR__ . '/phpmailer/src/SMTP.php';

// ---------- SMTP settings ----------
require_once __DIR__ . '/mail_config.php';

// ---------- 1. Send email ----------
function sendEmail(string $to, string $subject, string $body): bool
{
    $mail = new PHPMailer(true);
    try {
        $mail->isSMTP();
        $mail->Host       = MAIL_HOST;
        $mail->SMTPAuth   = true;
        $mail->Username   = MAIL_USERNAME;
        $mail->Password   = MAIL_PASSWORD;
        $mail->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;
        $mail->Port       = MAIL_PORT;
        $mail->Timeout    = 10;            // don't hang the page if SMTP is slow

        $mail->setFrom(MAIL_FROM, MAIL_FROM_NAME);
        $mail->addAddress($to);
        $mail->Subject = $subject;
        $mail->Body    = $body;
        $mail->isHTML(false);

        $mail->send();
        return true;
    } catch (MailException $e) {
        error_log('OWAVE mail error: ' . $mail->ErrorInfo);
        return false;
    }
}

// ---------- 2. Save notification + send email ----------
function addNotification(mysqli $conn, array $to, ?int $bookingId, string $subject, string $message): void
{
    // Save first, so an email failure never breaks the booking flow.
    $stmt = $conn->prepare('INSERT INTO notifications (user_id, booking_id, message) VALUES (?, ?, ?)');
    $uid = (int) $to['id'];
    $stmt->bind_param('iis', $uid, $bookingId, $message);
    $stmt->execute();
    $nid = $conn->insert_id;
    $stmt->close();

    if (sendEmail($to['email'], "[OWAVE] $subject", $message . "\n\n- OWAVE Consultation System")) {
        $conn->query('UPDATE notifications SET email_sent = 1 WHERE id = ' . (int) $nid);
    }
}

// ---------- 3. Main function ----------
/**
 * @param string      $event  created | approved | rejected | cancelled | rescheduled | auto_cancelled
 * @param string|null $actor  'student' or 'lecturer' = who did the action
 *                            (needed for "cancelled" and "rescheduled")
 */
function notifyBookingEvent(mysqli $conn, int $bookingId, string $event, ?string $actor = null): void
{
    // COALESCE handles both normal slot bookings and custom requests (slot_id = NULL)
    $stmt = $conn->prepare(
        'SELECT b.title, b.consultation_type, b.reschedule_note,
                COALESCE(s.slot_date,  b.requested_date)  AS d,
                COALESCE(s.start_time, b.requested_start) AS st,
                COALESCE(s.end_time,   b.requested_end)   AS et,
                stu.id AS student_id,  stu.full_name AS student_name,  stu.email AS student_email,
                lec.id AS lecturer_id, lec.full_name AS lecturer_name, lec.email AS lecturer_email
         FROM bookings b
         LEFT JOIN slots s ON s.id = b.slot_id
         JOIN users stu ON stu.id = b.student_id
         JOIN users lec ON lec.id = COALESCE(s.lecturer_id, b.lecturer_id)
         WHERE b.id = ?'
    );
    $stmt->bind_param('i', $bookingId);
    $stmt->execute();
    $d = $stmt->get_result()->fetch_assoc();
    $stmt->close();

    if (!$d) {
        error_log("OWAVE notify: booking $bookingId not found (or has no lecturer)");
        return;
    }

    $when = $d['d']
        ? date('D, d M Y', strtotime($d['d'])) . ', ' . substr($d['st'], 0, 5) . '-' . substr($d['et'], 0, 5)
        : 'the requested time';
    $ctype = ($d['consultation_type'] ?? 'Individual') === 'Group' ? 'Group' : 'Individual';
    $topic = $d['title'] . " ($ctype)";
    $note  = trim(str_replace('Rescheduled by Lecturer:', '', (string) $d['reschedule_note']));
    $noteText = $note !== '' ? " Reason: $note." : '';

    $student  = ['id' => $d['student_id'],  'email' => $d['student_email']];
    $lecturer = ['id' => $d['lecturer_id'], 'email' => $d['lecturer_email']];

    $out = []; // each: [recipient, subject, message]

    switch ($event) {
        case 'created':
            $out[] = [$lecturer, 'New consultation request',
                "{$d['student_name']} requested a consultation on $when. Topic: $topic. Please approve or reject it."];
            break;

        case 'approved':
            $out[] = [$student, 'Consultation approved',
                "Your consultation \"$topic\" with {$d['lecturer_name']} on $when has been approved."];
            break;

        case 'rejected':
            $out[] = [$student, 'Consultation rejected',
                "Your consultation request \"$topic\" with {$d['lecturer_name']} on $when was rejected."];
            break;

        case 'cancelled':
            if ($actor === 'student') {
                $out[] = [$lecturer, 'Consultation cancelled',
                    "{$d['student_name']} cancelled the consultation \"$topic\" on $when."];
            } else {
                $out[] = [$student, 'Consultation cancelled',
                    "{$d['lecturer_name']} cancelled your consultation \"$topic\" on $when."];
            }
            break;

        case 'rescheduled':
            if ($actor === 'student') {
                $out[] = [$lecturer, 'Reschedule request',
                    "{$d['student_name']} proposed a new time for \"$topic\": $when.$noteText Please approve or reject."];
            } else {
                $out[] = [$student, 'Consultation rescheduled',
                    "{$d['lecturer_name']} rescheduled your consultation \"$topic\" to $when.$noteText"];
            }
            break;

        case 'auto_cancelled':
            $out[] = [$student, 'Request auto-cancelled',
                "Your request \"$topic\" for $when was automatically cancelled because the lecturer did not respond within 3 days."];
            $out[] = [$lecturer, 'Request auto-cancelled',
                "The request \"$topic\" from {$d['student_name']} for $when was automatically cancelled (no response within 3 days)."];
            break;

        default:
            error_log("OWAVE notify: unknown event '$event'");
            return;
    }

    foreach ($out as [$to, $subject, $text]) {
        addNotification($conn, $to, $bookingId, $subject, $text);
    }
}

// ---------- 4. Read / mark as read (for a notification bell/page later) ----------
function getNotifications(mysqli $conn, int $userId, int $limit = 20): array
{
    $stmt = $conn->prepare(
        'SELECT id, message, is_read, created_at FROM notifications
         WHERE user_id = ? ORDER BY created_at DESC, id DESC LIMIT ?'
    );
    $stmt->bind_param('ii', $userId, $limit);
    $stmt->execute();
    $rows = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
    $stmt->close();
    return $rows;
}

function countUnread(mysqli $conn, int $userId): int
{
    $stmt = $conn->prepare('SELECT COUNT(*) AS c FROM notifications WHERE user_id = ? AND is_read = 0');
    $stmt->bind_param('i', $userId);
    $stmt->execute();
    $c = (int) $stmt->get_result()->fetch_assoc()['c'];
    $stmt->close();
    return $c;
}

function markAsRead(mysqli $conn, int $notificationId, int $userId): void
{
    // user_id check: users can only change their own notifications (SCB17)
    $stmt = $conn->prepare('UPDATE notifications SET is_read = 1 WHERE id = ? AND user_id = ?');
    $stmt->bind_param('ii', $notificationId, $userId);
    $stmt->execute();
    $stmt->close();
}

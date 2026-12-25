<?php
$back_fallback = (isset($_SESSION['role']) && $_SESSION['role'] === 'lecturer')
    ? 'lecturer_dashboard.php'
    : 'student_dashboard.php';
?>
<a href="javascript:void(0);"
   onclick="if (document.referrer && document.referrer.indexOf(window.location.host) !== -1) { history.back(); } else { window.location.href='<?= $back_fallback ?>'; }"
   style="display:inline-flex; align-items:center; gap:6px; font-size:13px; font-weight:600; color:#694d75; text-decoration:none; padding:6px 12px; border-radius:8px; background:#f3eff6; border:1px solid #e5dce9; margin-bottom:14px;">
    &larr; Back
</a>
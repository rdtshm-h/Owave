<?php
include 'db.php';
$msg = "";

$schools = ['TISSA', 'SBM', 'SEFB', 'SOC', 'SMMTC', 'SQS', 'SAPSP', 'SoE', 'SOG', 'SOIS'];

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $full_name = $conn->real_escape_string($_POST['full_name']);
    $email = $conn->real_escape_string($_POST['email']);
    $password = $_POST['password'];
    $confirm = $_POST['confirm_password'];
    $role = $_POST['role'];
    $school_raw = isset($_POST['school']) ? $_POST['school'] : '';
    $school = in_array($school_raw, $schools, true) ? $conn->real_escape_string($school_raw) : '';

    if ($password !== $confirm) {
        $msg = "Passwords do not match!";
    } elseif ($school === '') {
        $msg = "Please select a school.";
    } else {
        $hashed = password_hash($password, PASSWORD_DEFAULT);
        $sql = "INSERT INTO users (full_name, email, password, role, school) VALUES ('$full_name', '$email', '$hashed', '$role', '$school')";
        if ($conn->query($sql)) {
            header("Location: login.php");
            exit();
        } else {
            $msg = "Error: Email already registered.";
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>CONSULTWAVE - Sign Up</title>
    <link rel="stylesheet" href="css/style.css">
</head>
<body>
<div class="auth-container">
    <div class="auth-left">
        <div class="brand-logo">CONSULTWAVE <span>CONSULTATION SYSTEM</span></div>
        <div class="auth-hero">
            <small style="font-size:10px; letter-spacing:1px; color:#7d6b85;">Lets Join Our Community.</small>
            <h1>BOOK.MEET.DONE</h1>
            <p>Create your account to connect with students and lecturers through meaningful academic conversations.</p>
        </div>
        <div></div>
    </div>
    <div class="auth-right">
        <div class="auth-box">
            <div class="auth-subtitle">Create your account</div>
            <h2>Get started with CONSULTWAVE</h2>
            <?php if ($msg) echo "<p style='color:red; font-size:13px; margin-bottom:10px;'>$msg</p>"; ?>
            <form method="POST">
                <div class="form-group">
                    <label>Full name</label>
                    <input type="text" name="full_name" placeholder="Your full name" required>
                </div>
                <div class="form-group">
                    <label>Email</label>
                    <input type="email" name="email" placeholder="Your email address" required>
                </div>
                <div class="form-group">
                    <label>Password</label>
                    <input type="password" name="password" placeholder="Create a password" required>
                </div>
                <div class="form-group">
                    <label>Confirm password</label>
                    <input type="password" name="confirm_password" placeholder="Confirm your password" required>
                </div>
                <div class="form-group">
                    <label>School</label>
                    <select name="school" required style="width:100%; padding:10px; border:1px solid #d8d0e0; border-radius:8px; background:#fff;">
                        <option value="">Select your school</option>
                        <?php foreach ($schools as $sc): ?>
                            <option value="<?= htmlspecialchars($sc) ?>"><?= htmlspecialchars($sc) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <label style="font-size:12px; font-weight:600; display:block; margin-bottom:6px;">I am a</label>
                <div class="role-selector">
                    <label class="role-option">Student <input type="radio" name="role" value="student" checked></label>
                    <label class="role-option">Lecturer <input type="radio" name="role" value="lecturer"></label>
                </div>
                <button type="submit" class="btn-plum">Create account</button>
            </form>
            <div class="auth-footer">Already have an account? <a href="login.php">Log in</a></div>
        </div>
    </div>
</div>
</body>
</html>

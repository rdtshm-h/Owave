<?php
include 'db.php';
$error = "";

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $email = $conn->real_escape_string($_POST['email']);
    $password = $_POST['password'];
    $role = $_POST['role'];

    $res = $conn->query("SELECT * FROM users WHERE email='$email' AND role='$role'");
    if ($res->num_rows > 0) {
        $user = $res->fetch_assoc();
        if (password_verify($password, $user['password'])) {
            $_SESSION['user_id'] = $user['id'];
            $_SESSION['full_name'] = $user['full_name'];
            $_SESSION['role'] = $user['role'];
            header("Location: " . ($role == 'student' ? "student_dashboard.php" : "lecturer_dashboard.php"));
            exit();
        } else {
            $error = "Invalid password.";
        }
    } else {
        $error = "Account not found for selected role.";
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>OWAVE - Login</title>
    <link rel="stylesheet" href="css/style.css">
</head>
<body>
<div class="auth-container">
    <div class="auth-left">
        <div class="brand-logo">CONSULTWAVE <span>CONSULTATION SYSTEM</span></div>
        <div class="auth-hero">
            <h1>Welcome to CONSULTWAVE</h1>
            <p>book your time, and skip the back-and-forth emails.</p>
        </div>
        <div class="auth-features">
            <div class="feature-item"><strong>Book consultations</strong><br>Schedule at your convenience</div>
            <div class="feature-item"><strong>Have conversations</strong><br>Connect directly with lecturers</div>
            <div class="feature-item"><strong>Make academic progress</strong><br>Track your upcoming sessions</div>
        </div>
    </div>
    <div class="auth-right">
        <div class="auth-box">
            <div class="auth-subtitle">Sign in to CONSULTWAVE</div>
            <h2>Log in to your account</h2>
            <?php if ($error) echo "<p style='color:red; font-size:13px; margin-bottom:10px;'>$error</p>"; ?>
            <form method="POST">
                <div class="role-selector">
                    <label class="role-option">Student <input type="radio" name="role" value="student" checked></label>
                    <label class="role-option">Lecturer <input type="radio" name="role" value="lecturer"></label>
                </div>
                <div class="form-group">
                    <label>Email</label>
                    <input type="email" name="email" placeholder="Enter your email" required>
                </div>
                <div class="form-group">
                    <label>Password</label>
                    <input type="password" name="password" placeholder="Enter your password" required>
                </div>
                <button type="submit" class="btn-plum">Log in</button>
            </form>
            <div class="auth-footer">New to CONSULTWAVE? <a href="signup.php">Create an account</a></div>
        </div>
    </div>
</div>
</body>
</html>

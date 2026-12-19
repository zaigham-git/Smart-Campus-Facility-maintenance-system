<?php
ob_start();
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once 'config/db.php';

if (empty($_SESSION['pending_register'])) {
    header("Location: register");
    exit();
}

$pending = $_SESSION['pending_register'];
$message = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $entered_otp = trim($_POST['otp'] ?? '');

    if (time() > $pending['expires_at']) {
        unset($_SESSION['pending_register']);
        $message = "OTP has expired. Please register again.";
    } elseif (!password_verify($entered_otp, $pending['otp_hash'])) {
        $message = "Invalid OTP. Please check your email and try again.";
    } else {
        try {
            $insert = $conn->prepare("
                INSERT INTO users (name, email, password, role)
                VALUES (?, ?, ?, ?)
            ");
            $insert->execute([
                $pending['name'],
                $pending['email'],
                $pending['password'],
                $pending['role']
            ]);

            unset($_SESSION['pending_register']);
            header("Location: login?registered=1");
            exit();
        } catch (PDOException $e) {
            $message = "Database error: " . $e->getMessage();
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Verify Email | Smart Campus</title>
    <link rel="stylesheet" href="style.css?v=3">
</head>
<body>
<div class="forgot-container">
    <div class="forgot-card">
        <h2>Verify Your Email</h2>
        <p>We sent a 6-digit OTP to <strong><?= htmlspecialchars($pending['email']) ?></strong>.</p>

        <?php if ($message !== ''): ?>
            <div class="forgot-message"><?= htmlspecialchars($message) ?></div>
        <?php endif; ?>

        <form method="POST">
            <label>Enter OTP</label>
            <input type="text" name="otp" maxlength="6" placeholder="123456" required>
            <button type="submit">Verify & Create Account</button>
        </form>

        <p class="back-login">
            <a href="register">Use a different email</a>
        </p>
    </div>
</div>
</body>
</html>

<?php

session_start();

require_once 'config/db.php';
require_once 'config/mail.php';

// Check whether email exists in session
if (!isset($_SESSION['otp_email'])) {
    header("Location: forget_password.php");
    exit();
}

$email = $_SESSION['otp_email'];

// 60 seconds resend cooldown
$cooldown = 60;

if (isset($_SESSION['otp_last_sent_at'])) {

    $timePassed = time() - $_SESSION['otp_last_sent_at'];

    if ($timePassed < $cooldown) {

        $_SESSION['resend_message'] =
            "Please wait " . ($cooldown - $timePassed) .
            " seconds before requesting another OTP.";

        header("Location: verify_otp.php");
        exit();
    }
}

// Generate new 6 digit OTP
$otp = (string) random_int(100000, 999999);

// Hash OTP
$otpHash = password_hash($otp, PASSWORD_DEFAULT);

// Delete previous OTP
$delete = $conn->prepare("
    DELETE FROM password_resets WHERE email = ?
");

$delete->bind_param("s", $email);
$delete->execute();

// Insert new OTP with 5 minutes expiry
$insert = $conn->prepare("
    INSERT INTO password_resets
    (email, otp_hash, expires_at, attempts)
    VALUES (?, ?, DATE_ADD(NOW(), INTERVAL 5 MINUTE), 0)
");

$insert->bind_param("ss", $email);

if ($insert->execute()) {

    if (sendOTPEmail($email, $otp)) {

        $_SESSION['otp_last_sent_at'] = time();

        // Clear previous verification status
        unset($_SESSION['reset_verified']);

        $_SESSION['resend_message'] =
            "A new OTP has been sent to your email address.";

    } else {

        // Remove OTP if email sending fails
        $delete = $conn->prepare("
            DELETE FROM password_resets WHERE email = ?
        ");

        $delete->bind_param("s", $email);
        $delete->execute();

        $_SESSION['resend_message'] =
            "Unable to send OTP. Please try again later.";
    }

} else {

    $_SESSION['resend_message'] =
        "Unable to generate OTP. Please try again.";
}

header("Location: verify_otp.php");
exit();

?>

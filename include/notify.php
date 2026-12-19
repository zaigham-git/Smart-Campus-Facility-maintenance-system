<?php
// Kisi ek user ko notification bhejne ke liye
function sendNotification($conn, $user_id, $complaint_id, $message) {
    $stmt = $conn->prepare(
        "INSERT INTO notifications (user_id, complaint_id, message, is_read)
         VALUES (?, ?, ?, FALSE)"
    );
    $stmt->execute([(int)$user_id, (int)$complaint_id, $message]);
}

// Sab admins ko ek saath notification bhejne ke liye
function notifyAllAdmins($conn, $complaint_id, $message) {
    $stmt = $conn->query("SELECT id FROM users WHERE role = 'admin'");
    $admins = $stmt->fetchAll(PDO::FETCH_COLUMN);

    foreach ($admins as $admin_id) {
        sendNotification($conn, $admin_id, $complaint_id, $message);
    }
}
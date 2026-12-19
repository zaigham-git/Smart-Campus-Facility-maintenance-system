<?php
require_once __DIR__ . '/../include/notify.php';
require_once 'includes/auth.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header("Location: assigned_tasks");
    exit();
}

$complaint_id = (int) ($_POST['complaint_id'] ?? 0);
$status = $_POST['status'] ?? '';
$remarks = trim($_POST['resolution_remarks'] ?? '');

if (
    $complaint_id <= 0 ||
    !in_array($status, ['In Progress', 'Resolved'], true) ||
    ($status === 'Resolved' && $remarks === '')
) {
    header("Location: assigned_tasks");
    exit();
}

try {
    // 1. Update se pehle complaint ka student_id aur category fetch karein
    $info = $conn->prepare("
        SELECT student_id, category
        FROM complaints
        WHERE id = ? AND assigned_to = ?
    ");
    $info->execute([$complaint_id, $user_id]);
    $complaint = $info->fetch(PDO::FETCH_ASSOC);

    if (!$complaint) {
        header("Location: assigned_tasks?error=1");
        exit();
    }

    // 2. Update only complaints assigned to this staff member (PDO)
    $stmt = $conn->prepare("
        UPDATE complaints
        SET status = ?, resolution_remarks = ?
        WHERE id = ? AND assigned_to = ?
    ");

    $stmt->execute([
        $status,
        $remarks,
        $complaint_id,
        $user_id
    ]);

    if ($stmt->rowCount() > 0) {
        // Student ko notification
        sendNotification(
            $conn,
            $complaint['student_id'],
            $complaint_id,
            "Your {$complaint['category']} complaint (#$complaint_id) status is now: $status."
        );

        // Sab Admins ko notification
        notifyAllAdmins(
            $conn,
            $complaint_id,
            "Staff (" . ($_SESSION['name'] ?? 'Maintenance') . ") updated complaint #$complaint_id status to: $status."
        );

        header("Location: assigned_tasks?success=1");
    } else {
        header("Location: assigned_tasks?error=1");
    }
} catch (PDOException $e) {
    header("Location: assigned_tasks?error=1");
}

exit();
?>
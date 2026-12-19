<?php
require_once __DIR__ . '/../include/notify.php';
require_once 'includes/auth.php';

$error = "";
$success = "";

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $complaint_id = (int)($_POST['complaint_id'] ?? 0);
    $staff_id = (int)($_POST['staff_id'] ?? 0);

    try {
        $check = $conn->prepare(
            "SELECT id FROM users WHERE id = ? AND role = 'maintenance'"
        );
        $check->execute([$staff_id]);
        $valid_staff = (bool) $check->fetch();

        if ($complaint_id <= 0 || !$valid_staff) {
            $error = "Please select a valid complaint and maintenance staff.";
        } else {

            $stmt = $conn->prepare(
                "SELECT id FROM complaints WHERE id = ?"
            );
            $stmt->execute([$complaint_id]);
            $exists = (bool) $stmt->fetch();

            if (!$exists) {
                $error = "Complaint not found.";
            } else {

                $update = $conn->prepare(
                    "UPDATE complaints SET assigned_to = ? WHERE id = ?"
                );
                sendNotification(
    $conn,
    $staff_id,
    $complaint_id,
    "Complaint #$complaint_id has been assigned to you by Admin."
);

                if ($update->execute([$staff_id, $complaint_id])) {

                    $message = "Complaint #$complaint_id has been assigned to you.";

                    $notify = $conn->prepare(
                        "INSERT INTO notifications (user_id, complaint_id, message)
                         VALUES (?, ?, ?)"
                    );
                    $notify->execute([$staff_id, $complaint_id, $message]);

                    $success = "Complaint assigned successfully.";
                } else {
                    $error = "Could not assign complaint.";
                }
            }
        }
    } catch (PDOException $e) {
        $error = "Database error: " . $e->getMessage();
    }
}

try {
    $staffStmt = $conn->query(
        "SELECT id, name FROM users WHERE role = 'maintenance' ORDER BY name"
    );
    $staffList = $staffStmt->fetchAll(PDO::FETCH_ASSOC);

    $complaintsStmt = $conn->query(
        "SELECT c.id, c.category, c.status, u.name AS student_name,
                staff.name AS staff_name
         FROM complaints c
         JOIN users u ON c.student_id = u.id
         LEFT JOIN users staff ON c.assigned_to = staff.id
         ORDER BY c.created_at DESC"
    );
    $complaints = $complaintsStmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    die("Database error: " . $e->getMessage());
}

require_once 'includes/header.php';
?>

<section class="page-heading">
    <div>
        <h1>Assign Complaints</h1>
        <p>Assign campus issues to maintenance team members.</p>
    </div>
</section>

<div class="content-card">

    <?php if ($error): ?>
        <div class="message error"><?= htmlspecialchars($error) ?></div>
    <?php endif; ?>

    <?php if ($success): ?>
        <div class="message success"><?= htmlspecialchars($success) ?></div>
    <?php endif; ?>

    <div class="table-wrapper">
        <table>
            <thead>
                <tr>
                    <th>Complaint</th>
                    <th>Student</th>
                    <th>Status</th>
                    <th>Assigned Staff</th>
                    <th>Assign / Reassign</th>
                </tr>
            </thead>

            <tbody>
            <?php if (!empty($complaints)): ?>
                <?php foreach ($complaints as $row): ?>
                    <tr>
                        <td>
                            #<?= $row['id'] ?> -
                            <?= htmlspecialchars($row['category']) ?>
                        </td>

                        <td><?= htmlspecialchars($row['student_name']) ?></td>
                        <td><?= htmlspecialchars($row['status']) ?></td>
                        <td><?= htmlspecialchars($row['staff_name'] ?? 'Not assigned') ?></td>

                        <td>
                            <form method="POST" class="role-form">
                                <input type="hidden" name="complaint_id"
                                       value="<?= $row['id'] ?>">

                                <select name="staff_id" required>
                                    <option value="">Select Staff</option>

                                    <?php foreach ($staffList as $person): ?>
                                        <option value="<?= $person['id'] ?>">
                                            <?= htmlspecialchars($person['name']) ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>

                                <button class="small-btn" type="submit">
                                    Assign
                                </button>
                            </form>
                        </td>
                    </tr>
                <?php endforeach; ?>
            <?php else: ?>
                <tr>
                    <td colspan="5" class="empty">No complaints found.</td>
                </tr>
            <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

</main>
</div>
</body>
</html>
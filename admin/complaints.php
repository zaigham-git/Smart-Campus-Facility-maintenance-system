<?php
require_once __DIR__ . '/../include/notify.php';
require_once 'includes/auth.php';

$error = "";
$success = "";

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    // ===== 1. COMPLAINT DELETE KARNA (Admin Password Verification ke saath) =====
    if (isset($_POST['delete_complaint'])) {

        $complaint_id = (int)($_POST['complaint_id'] ?? 0);
        $admin_password = $_POST['admin_password'] ?? '';

        if ($complaint_id <= 0) {
            $error = "Invalid complaint selected.";
        } elseif ($admin_password === '') {
            $error = "Please enter your admin password to delete a complaint.";
        } else {

            try {
                // Step 1: Current logged-in admin ka password database se verify karo
                $auth_stmt = $conn->prepare("SELECT password FROM users WHERE id = ?");
                $auth_stmt->execute([$user_id]);
                $admin_row = $auth_stmt->fetch(PDO::FETCH_ASSOC);

                if (!$admin_row || !password_verify($admin_password, $admin_row['password'])) {
                    $error = "Incorrect admin password. Complaint was not deleted.";
                } else {
                    // Step 2: Check karo ke complaint mojood hai
                    $check = $conn->prepare("SELECT id FROM complaints WHERE id = ?");
                    $check->execute([$complaint_id]);
                    $target = $check->fetch(PDO::FETCH_ASSOC);

                    if (!$target) {
                        $error = "Complaint not found.";
                    } else {
                        // Transaction taake notifications aur complaint dono safely delete hon
                        $conn->beginTransaction();

                        // Is complaint se judi notifications delete karo
                        $stmt1 = $conn->prepare("DELETE FROM notifications WHERE complaint_id = ?");
                        $stmt1->execute([$complaint_id]);

                        // Aakhir mein complaint delete karo
                        $stmt2 = $conn->prepare("DELETE FROM complaints WHERE id = ?");
                        $stmt2->execute([$complaint_id]);

                        $conn->commit();
                        $success = "Complaint #$complaint_id deleted successfully.";
                    }
                }
            } catch (PDOException $e) {
                if ($conn->inTransaction()) {
                    $conn->rollBack();
                }
                $error = "Could not delete complaint: " . $e->getMessage();
            }
        }

    // ===== 2. STATUS & PRIORITY UPDATE KARNA (+ Student Notification) =====
    } else {

        $complaint_id = (int)($_POST['complaint_id'] ?? 0);
        $new_status = $_POST['status'] ?? '';
        $new_priority = $_POST['priority'] ?? '';

        $allowed_statuses = ['Pending', 'In Progress', 'Resolved'];
        $allowed_priorities = ['Low', 'Medium', 'High'];

        if (
            $complaint_id <= 0 ||
            !in_array($new_status, $allowed_statuses, true) ||
            !in_array($new_priority, $allowed_priorities, true)
        ) {
            $error = "Invalid complaint data selected.";
        } else {
            try {
                // Update se pehle student_id, category aur purana status fetch karein
                $info = $conn->prepare("SELECT student_id, category, status, priority FROM complaints WHERE id = ?");
                $info->execute([$complaint_id]);
                $complaint = $info->fetch(PDO::FETCH_ASSOC);

                if (!$complaint) {
                    $error = "Complaint not found.";
                } else {
                    $update = $conn->prepare(
                        "UPDATE complaints SET status = ?, priority = ? WHERE id = ?"
                    );
                    if ($update->execute([$new_status, $new_priority, $complaint_id])) {
                        // Student ko notification bhejein
                        sendNotification(
                            $conn,
                            $complaint['student_id'],
                            $complaint_id,
                            "Your {$complaint['category']} complaint (#$complaint_id) status has been updated to: $new_status (Priority: $new_priority)."
                        );

                        $success = "Complaint #$complaint_id updated successfully.";
                    } else {
                        $error = "Could not update complaint.";
                    }
                }
            } catch (PDOException $e) {
                $error = "Database error: " . $e->getMessage();
            }
        }
    }
}

// ===== Status Filter =====
$status_options = ['Pending', 'In Progress', 'Resolved'];
$status_filter = $_GET['status'] ?? '';

if (!in_array($status_filter, $status_options, true)) {
    $status_filter = '';
}

try {
    $sql = "SELECT c.*,
                   u.name AS student_name,
                   s.name AS staff_name,
                   b.building_name,
                   l.location_name,
                   l.room_number
            FROM complaints c
            JOIN users u ON c.student_id = u.id
            LEFT JOIN users s ON c.assigned_to = s.id
            JOIN locations l ON c.location_id = l.id
            JOIN buildings b ON l.building_id = b.id";

    if ($status_filter !== '') {
        $sql .= " WHERE c.status = ?";
        $sql .= " ORDER BY c.id DESC";
        $stmt = $conn->prepare($sql);
        $stmt->execute([$status_filter]);
    } else {
        $sql .= " ORDER BY c.id DESC";
        $stmt = $conn->prepare($sql);
        $stmt->execute();
    }

    $complaints = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    die("Database error: " . $e->getMessage());
}

require_once 'includes/header.php';
?>

<section class="page-heading">
    <div>
        <h1>All Complaints</h1>
        <p>Manage, update, or remove campus maintenance complaints.</p>
    </div>
</section>

<!-- Filter tabs -->
<div class="filter-tabs">
    <a href="complaints" class="<?= $status_filter === '' ? 'active' : '' ?>">All</a>

    <?php foreach ($status_options as $opt): ?>
        <a href="complaints?status=<?= urlencode($opt) ?>"
           class="<?= $status_filter === $opt ? 'active' : '' ?>">
            <?= htmlspecialchars($opt) ?>
        </a>
    <?php endforeach; ?>
</div>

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
                    <th>ID / Student</th>
                    <th>Issue</th>
                    <th>Location</th>
                    <th>Assigned Staff</th>
                    <th>Manage</th>
                </tr>
            </thead>

            <tbody>
            <?php if (empty($complaints)): ?>
                <tr>
                    <td colspan="5" class="empty">No complaints found.</td>
                </tr>
            <?php else: ?>
                <?php foreach ($complaints as $row): ?>
                    <?php
                        $statusClass = strtolower(str_replace(' ', '-', $row['status']));
                    ?>
                    <tr>
                        <td>
                            <div style="font-weight:600; color:#4f46e5;">#<?= (int)$row['id'] ?></div>
                            <div style="font-weight:500; margin:2px 0;"><?= htmlspecialchars($row['student_name']) ?></div>
                            <span class="status-badge <?= htmlspecialchars($statusClass) ?>">
                                <?= htmlspecialchars($row['status']) ?>
                            </span>
                        </td>

                        <td>
                            <div style="font-weight:600;"><?= htmlspecialchars($row['category']) ?></div>
                            <div style="font-size:13px; color:#6b7280;"><?= htmlspecialchars($row['priority']) ?> priority</div>
                            <a href="complaint_details?id=<?= (int)$row['id'] ?>" style="font-size:13px;">
                                View Details &rarr;
                            </a>
                        </td>

                        <td>
                            <div><?= htmlspecialchars($row['building_name']) ?></div>
                            <div style="font-size:13px; color:#6b7280;">
                                Room <?= htmlspecialchars($row['room_number'] ?? $row['room'] ?? '-') ?> - <?= htmlspecialchars($row['location_name']) ?>
                            </div>
                        </td>

                        <td>
                            <?= htmlspecialchars($row['staff_name'] ?? 'Not assigned') ?>
                        </td>

                        <td>
                            <div style="display:flex; align-items:center; gap:8px; flex-wrap:nowrap;">
                                <form method="POST" class="role-form" style="margin:0; display:flex; align-items:center; gap:8px;">
                                    <input type="hidden" name="complaint_id" value="<?= (int)$row['id'] ?>">

                                    <select name="status" required>
                                        <option value="Pending" <?= $row['status'] === 'Pending' ? 'selected' : '' ?>>Pending</option>
                                        <option value="In Progress" <?= $row['status'] === 'In Progress' ? 'selected' : '' ?>>In Progress</option>
                                        <option value="Resolved" <?= $row['status'] === 'Resolved' ? 'selected' : '' ?>>Resolved</option>
                                    </select>

                                    <select name="priority" required>
                                        <option value="Low" <?= $row['priority'] === 'Low' ? 'selected' : '' ?>>Low</option>
                                        <option value="Medium" <?= $row['priority'] === 'Medium' ? 'selected' : '' ?>>Medium</option>
                                        <option value="High" <?= $row['priority'] === 'High' ? 'selected' : '' ?>>High</option>
                                    </select>

                                    <button type="submit" class="small-btn">
                                        Save
                                    </button>
                                </form>

                                <button type="button"
                                        class="small-btn"
                                        style="background:#ef4444; color:#fff; border:none;"
                                        onclick="openDeleteModal(<?= (int)$row['id'] ?>, <?= htmlspecialchars(json_encode($row['category'] . ' by ' . $row['student_name']), ENT_QUOTES, 'UTF-8') ?>)">
                                    Delete
                                </button>
                            </div>
                        </td>
                    </tr>
                <?php endforeach; ?>
            <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<!-- ===== Password Confirmation Modal ===== -->
<div id="deleteModal" style="display:none; position:fixed; inset:0; background:rgba(0,0,0,0.5); z-index:9999; align-items:center; justify-content:center; padding:16px;">
    <div style="background:#fff; width:100%; max-width:420px; border-radius:12px; padding:24px; box-shadow:0 15px 35px rgba(0,0,0,0.2);">
        <h3 style="margin:0 0 8px; color:#1f2937;">Confirm Complaint Deletion</h3>
        <p style="margin:0 0 16px; color:#6b7280; font-size:14px;">
            You are about to permanently delete <strong id="deleteComplaintLabel" style="color:#111827;"></strong>.
            Please enter your admin password to continue.
        </p>

        <form method="POST" autocomplete="off">
            <input type="hidden" name="complaint_id" id="deleteComplaintId">

            <label for="admin_password" style="display:block; margin-bottom:6px; font-weight:600; font-size:14px; color:#374151;">
                Admin Password
            </label>
            <input type="password"
                   id="admin_password"
                   name="admin_password"
                   placeholder="Enter your password"
                   required
                   style="width:100%; padding:10px 12px; border:1px solid #d1d5db; border-radius:8px; margin-bottom:18px; box-sizing:border-box;">

            <div style="display:flex; justify-content:flex-end; gap:10px;">
                <button type="button"
                        onclick="closeDeleteModal()"
                        style="padding:9px 16px; border:1px solid #d1d5db; background:#fff; color:#374151; border-radius:8px; cursor:pointer; font-weight:500;">
                    Cancel
                </button>
                <button type="submit"
                        name="delete_complaint"
                        style="padding:9px 16px; border:none; background:#ef4444; color:#fff; border-radius:8px; cursor:pointer; font-weight:600;">
                    Confirm Delete
                </button>
            </div>
        </form>
    </div>
</div>

</main>
</div>

<script>
const deleteModal = document.getElementById('deleteModal');
const deleteComplaintId = document.getElementById('deleteComplaintId');
const deleteComplaintLabel = document.getElementById('deleteComplaintLabel');
const adminPasswordInput = document.getElementById('admin_password');

function openDeleteModal(id, info) {
    deleteComplaintId.value = id;
    deleteComplaintLabel.textContent = 'Complaint #' + id + ' (' + info + ')';
    adminPasswordInput.value = '';
    deleteModal.style.display = 'flex';
    setTimeout(() => adminPasswordInput.focus(), 50);
}

function closeDeleteModal() {
    deleteModal.style.display = 'none';
    deleteComplaintId.value = '';
    adminPasswordInput.value = '';
}

// Modal ke bahar click karne par close ho jaye
deleteModal.addEventListener('click', function (e) {
    if (e.target === deleteModal) {
        closeDeleteModal();
    }
});

// Escape key dabane par close ho jaye
document.addEventListener('keydown', function (e) {
    if (e.key === 'Escape' && deleteModal.style.display === 'flex') {
        closeDeleteModal();
    }
});
</script>

</body>
</html>
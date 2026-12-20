<?php
require_once __DIR__ . '/includes/auth.php';

$statusFilter = $_GET['status'] ?? '';
$allowedStatuses = ['Pending', 'In Progress', 'Resolved'];

try {
    if (in_array($statusFilter, $allowedStatuses, true)) {
        $query = $conn->prepare("
            SELECT c.*, u.name AS student_name,
                   b.building_name, l.location_name
            FROM complaints c
            JOIN users u ON c.student_id = u.id
            JOIN locations l ON c.location_id = l.id
            JOIN buildings b ON l.building_id = b.id
            WHERE c.assigned_to = ? AND c.status = ?
            ORDER BY c.id ASC
        ");
        $query->execute([$user_id, $statusFilter]);
    } else {
        $statusFilter = '';
        $query = $conn->prepare("
            SELECT c.*, u.name AS student_name,
                   b.building_name, l.location_name
            FROM complaints c
            JOIN users u ON c.student_id = u.id
            JOIN locations l ON c.location_id = l.id
            JOIN buildings b ON l.building_id = b.id
            WHERE c.assigned_to = ?
            ORDER BY c.id ASC
        ");
        $query->execute([$user_id]);
    }

    $complaints = $query->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    die("Database error: " . $e->getMessage());
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Assigned Complaints</title>
    <link rel="stylesheet" href="css/maintenance.css?v=5">
</head>
<body>

<div class="dashboard-container">

    <?php include __DIR__ . '/includes/header.php'; ?>

    <main class="main-content">

        <div class="topbar">
            <div>
                <h2>Assigned Complaints</h2>
                <p>
                    <?php echo $statusFilter ? 'Showing ' . htmlspecialchars($statusFilter) . ' tasks.' : 'View and manage your assigned campus complaints.'; ?>
                </p>
            </div>
        </div>

        <div style="display:flex; gap:10px; flex-wrap:wrap; margin-bottom:20px;">
            <a href="assigned_tasks.php"
               style="padding:7px 14px; border-radius:6px; text-decoration:none; font-size:14px; <?php echo $statusFilter === '' ? 'background:#4F46E5; color:#fff;' : 'background:#f1f5f9; color:#334155;'; ?>">
                All
            </a>
            <a href="assigned_tasks.php?status=Pending"
               style="padding:7px 14px; border-radius:6px; text-decoration:none; font-size:14px; <?php echo $statusFilter === 'Pending' ? 'background:#f59e0b; color:#fff;' : 'background:#f1f5f9; color:#334155;'; ?>">
                Pending
            </a>
            <a href="assigned_tasks.php?status=In%20Progress"
               style="padding:7px 14px; border-radius:6px; text-decoration:none; font-size:14px; <?php echo $statusFilter === 'In Progress' ? 'background:#0ea5e9; color:#fff;' : 'background:#f1f5f9; color:#334155;'; ?>">
                In Progress
            </a>
            <a href="assigned_tasks.php?status=Resolved"
               style="padding:7px 14px; border-radius:6px; text-decoration:none; font-size:14px; <?php echo $statusFilter === 'Resolved' ? 'background:#10b981; color:#fff;' : 'background:#f1f5f9; color:#334155;'; ?>">
                Resolved
            </a>
        </div>

        <?php if (!empty($complaints)): ?>

            <?php foreach ($complaints as $row): ?>

                <div class="task-card">

                    <div class="task-heading">
                        <h3>Complaint #<?php echo $row['id']; ?></h3>

                        <span class="status">
                            <?php echo htmlspecialchars($row['status']); ?>
                        </span>
                    </div>

                    <p><strong>Student:</strong>
                        <?php echo htmlspecialchars($row['student_name']); ?>
                    </p>

                    <p><strong>Category:</strong>
                        <?php echo htmlspecialchars($row['category']); ?>
                    </p>

                    <p><strong>Description:</strong></p>

                    <p>
                        <?php echo nl2br(htmlspecialchars($row['description'])); ?>
                    </p>

                    <p><strong>Building:</strong>
                        <?php echo htmlspecialchars($row['building_name']); ?>
                    </p>

                    <p><strong>Location:</strong>
                        <?php echo htmlspecialchars($row['location_name']); ?>
                    </p>

                    <p><strong>Room:</strong>
                        <?php echo htmlspecialchars($row['room'] ?? 'Not specified'); ?>
                    </p>

                    <p><strong>Priority:</strong>
                        <?php echo htmlspecialchars($row['priority']); ?>
                    </p>

                    <?php if (!empty($row['image_path'])): ?>

                        <p><strong>Complaint Image:</strong></p>

                        <img
                            src="../student/<?php echo htmlspecialchars($row['image_path']); ?>"
                            alt="Complaint Image"
                            class="complaint-image"
                        >

                    <?php endif; ?>

                    <p><strong>Submitted:</strong>
                        <?php echo htmlspecialchars($row['created_at']); ?>
                    </p>

                    <form action="update_status.php" method="POST">

                        <input type="hidden" name="complaint_id"
                               value="<?php echo $row['id']; ?>">

                        <label>Update Status</label>

                        <select name="status" required
                            <?php echo $row['status'] == 'Resolved' ? 'disabled' : ''; ?>>

                            <option value="In Progress"
                                <?php echo $row['status'] == 'In Progress' ? 'selected' : ''; ?>>
                                In Progress
                            </option>

                            <option value="Resolved">
                                Resolved
                            </option>

                        </select>

                        <label>Resolution Remarks</label>

                        <textarea
                            name="resolution_remarks"
                            rows="3"
                            placeholder="Describe the work performed..."
                            <?php echo $row['status'] == 'Resolved' ? 'disabled' : ''; ?>
                        ><?php echo htmlspecialchars($row['resolution_remarks'] ?? ''); ?></textarea>

                        <?php if ($row['status'] != 'Resolved'): ?>

                            <button type="submit" class="update-btn">
                                Update Complaint
                            </button>

                        <?php else: ?>

                            <p class="resolved-message">
                                This complaint has been resolved.
                            </p>

                        <?php endif; ?>

                    </form>

                </div>

            <?php endforeach; ?>

        <?php else: ?>

            <div class="task-card">
                <p>
                    <?php echo $statusFilter ? 'No ' . htmlspecialchars($statusFilter) . ' tasks found.' : 'No complaints have been assigned to you yet.'; ?>
                </p>
            </div>

        <?php endif; ?>

    </main>

</div>

</body>
</html>
<?php
require_once 'includes/auth.php';

$statusFilter = $_GET['status'] ?? '';
$allowedStatuses = ['Pending', 'In Progress', 'Resolved'];

try {
    if (in_array($statusFilter, $allowedStatuses, true)) {
        $sql = "SELECT c.*, l.location_name, b.building_name
                FROM complaints c
                JOIN locations l ON c.location_id = l.id
                JOIN buildings b ON l.building_id = b.id
                WHERE c.student_id = ? AND c.status = ?
                ORDER BY c.created_at DESC";

        $stmt = $conn->prepare($sql);
        $stmt->execute([$user_id, $statusFilter]);
    } else {
        $statusFilter = '';
        $sql = "SELECT c.*, l.location_name, b.building_name
                FROM complaints c
                JOIN locations l ON c.location_id = l.id
                JOIN buildings b ON l.building_id = b.id
                WHERE c.student_id = ?
                ORDER BY c.created_at DESC";

        $stmt = $conn->prepare($sql);
        $stmt->execute([$user_id]);
    }

    $complaints = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    die("Database error: " . $e->getMessage());
}
?>

<?php include 'includes/header.php'; ?>

<div class="topbar">
    <div>
        <h2>My Complaints</h2>
        <p>
            <?php echo $statusFilter ? 'Showing ' . htmlspecialchars($statusFilter) . ' complaints.' : 'Track all your submitted complaints.'; ?>
        </p>
    </div>

    <a href="report_issue.php" class="primary-btn">
        + New Complaint
    </a>
</div>

<div class="content-card">

    <div style="display:flex; gap:10px; flex-wrap:wrap; margin-bottom:20px;">
        <a href="my_complaints.php"
           style="padding:7px 14px; border-radius:6px; text-decoration:none; font-size:14px; <?php echo $statusFilter === '' ? 'background:#4F46E5; color:#fff;' : 'background:#f1f5f9; color:#334155;'; ?>">
            All
        </a>
        <a href="my_complaints.php?status=Pending"
           style="padding:7px 14px; border-radius:6px; text-decoration:none; font-size:14px; <?php echo $statusFilter === 'Pending' ? 'background:#f59e0b; color:#fff;' : 'background:#f1f5f9; color:#334155;'; ?>">
            Pending
        </a>
        <a href="my_complaints.php?status=In%20Progress"
           style="padding:7px 14px; border-radius:6px; text-decoration:none; font-size:14px; <?php echo $statusFilter === 'In Progress' ? 'background:#0ea5e9; color:#fff;' : 'background:#f1f5f9; color:#334155;'; ?>">
            In Progress
        </a>
        <a href="my_complaints.php?status=Resolved"
           style="padding:7px 14px; border-radius:6px; text-decoration:none; font-size:14px; <?php echo $statusFilter === 'Resolved' ? 'background:#10b981; color:#fff;' : 'background:#f1f5f9; color:#334155;'; ?>">
            Resolved
        </a>
    </div>

    <?php if (isset($_GET['success'])): ?>
        <p style="color:green; margin-bottom:15px;">
            Complaint submitted successfully!
        </p>
    <?php endif; ?>

    <table>
        <thead>
            <tr>
                <th>ID</th>
                <th>Category</th>
                <th>Location</th>
                <th>Priority</th>
                <th>Status</th>
                <th>Date</th>
                <th>Action</th>
            </tr>
        </thead>

        <tbody>

        <?php if (!empty($complaints)): ?>

            <?php foreach ($complaints as $row): ?>

                <tr>
                    <td>#<?php echo $row['id']; ?></td>

                    <td>
                        <?php echo htmlspecialchars($row['category']); ?>
                    </td>

                    <td>
                        <?php echo htmlspecialchars(
                            $row['building_name'] . ' - ' .
                            $row['location_name']
                        ); ?>
                    </td>

                    <td>
                        <?php echo htmlspecialchars($row['priority']); ?>
                    </td>

                    <td>
                        <span class="status">
                            <?php echo htmlspecialchars($row['status']); ?>
                        </span>
                    </td>

                    <td>
                        <?php echo date(
                            'd M Y',
                            strtotime($row['created_at'])
                        ); ?>
                    </td>

                    <td>
                        <a href="complaint_details.php?id=<?php echo $row['id']; ?>">
                            View Details
                        </a>
                    </td>
                </tr>

            <?php endforeach; ?>

        <?php else: ?>

            <tr>
                <td colspan="7">
                    <?php echo $statusFilter ? 'No ' . htmlspecialchars($statusFilter) . ' complaints found.' : 'You have not submitted any complaints yet.'; ?>
                </td>
            </tr>

        <?php endif; ?>

        </tbody>
    </table>

</div>

<?php include 'includes/footer.php'; ?>
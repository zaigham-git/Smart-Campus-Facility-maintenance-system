<?php
require_once 'includes/auth.php';

try {
    // Complaint statistics (PDO + PostgreSQL compatible)
    $sql = "SELECT
            COUNT(*) AS total,
            COUNT(*) FILTER (WHERE status = 'Pending') AS pending,
            COUNT(*) FILTER (WHERE status = 'In Progress') AS in_progress,
            COUNT(*) FILTER (WHERE status = 'Resolved') AS resolved
            FROM complaints
            WHERE student_id = ?";

    $stmt = $conn->prepare($sql);
    $stmt->execute([$user_id]);
    $stats = $stmt->fetch(PDO::FETCH_ASSOC);

    // Recent complaints
    $sql = "SELECT id, category, status, priority, created_at
            FROM complaints
            WHERE student_id = ?
            ORDER BY created_at DESC
            LIMIT 5";

    $stmt = $conn->prepare($sql);
    $stmt->execute([$user_id]);
    $complaints = $stmt->fetchAll(PDO::FETCH_ASSOC);

} catch (PDOException $e) {
    die("Database error: " . $e->getMessage());
}
?>

<?php include 'includes/header.php'; ?>

<div class="topbar">
    <div>
        <h2>Student Dashboard</h2>
        <p>Welcome back, <?php echo htmlspecialchars($_SESSION['name']); ?>!</p>
    </div>

    <div class="user-info">
        Student Portal
    </div>
</div>

<div class="welcome-card">
    <div>
        <h2>Welcome to Smart Campus!</h2>
        <p>Report campus issues and track their progress easily.</p>
        <a href="report_issue.php" class="primary-btn">
            + Report New Issue
        </a>
    </div>
</div>

<div class="stats-container">

    <a href="my_complaints.php" class="stat-card" style="text-decoration: none; color: inherit;">
        <h3>Total Complaints</h3>
        <h1><?php echo $stats['total'] ?? 0; ?></h1>
    </a>

    <a href="my_complaints.php?status=Pending" class="stat-card pending" style="text-decoration: none; color: inherit;">
        <h3>Pending</h3>
        <h1><?php echo $stats['pending'] ?? 0; ?></h1>
    </a>

    <a href="my_complaints.php?status=In%20Progress" class="stat-card progress" style="text-decoration: none; color: inherit;">
        <h3>In Progress</h3>
        <h1><?php echo $stats['in_progress'] ?? 0; ?></h1>
    </a>

    <a href="my_complaints.php?status=Resolved" class="stat-card resolved" style="text-decoration: none; color: inherit;">
        <h3>Resolved</h3>
        <h1><?php echo $stats['resolved'] ?? 0; ?></h1>
    </a>

</div>

<div class="content-card">

    <div class="section-heading">
        <h2>Recent Complaints</h2>
        <a href="my_complaints.php">View All</a>
    </div>

    <table>
        <thead>
            <tr>
                <th>ID</th>
                <th>Category</th>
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
                        <?php echo htmlspecialchars($row['priority']); ?>
                    </td>

                    <td>
                        <span class="status">
                            <?php echo htmlspecialchars($row['status']); ?>
                        </span>
                    </td>

                    <td>
                        <?php echo date('d M Y', strtotime($row['created_at'])); ?>
                    </td>

                    <td>
                        <a href="complaint_details.php?id=<?php echo $row['id']; ?>">
                            View
                        </a>
                    </td>
                </tr>

            <?php endforeach; ?>

        <?php else: ?>

            <tr>
                <td colspan="6">You have not submitted any complaints yet.</td>
            </tr>

        <?php endif; ?>

        </tbody>
    </table>

</div>

<?php include 'includes/footer.php'; ?>
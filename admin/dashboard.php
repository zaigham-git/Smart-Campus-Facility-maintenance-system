<?php
require_once __DIR__ . '/includes/auth.php';

function getCount($conn, $sql) {
    $stmt = $conn->query($sql);
    return (int) $stmt->fetchColumn();
}

try {
    $total = getCount($conn, "SELECT COUNT(*) FROM complaints");

    $pending = getCount($conn,
        "SELECT COUNT(*) FROM complaints WHERE status = 'Pending'");

    $progress = getCount($conn,
        "SELECT COUNT(*) FROM complaints WHERE status = 'In Progress'");

    $resolved = getCount($conn,
        "SELECT COUNT(*) FROM complaints WHERE status = 'Resolved'");

    $students = getCount($conn,
        "SELECT COUNT(*) FROM users WHERE role = 'student'");

    $staff = getCount($conn,
        "SELECT COUNT(*) FROM users WHERE role = 'maintenance'");

    $recentStmt = $conn->query(
        "SELECT c.id, c.category, c.status, c.priority, c.created_at,
                u.name AS student_name
         FROM complaints c
         JOIN users u ON c.student_id = u.id
         ORDER BY c.created_at DESC
         LIMIT 6"
    );
    $recentComplaints = $recentStmt->fetchAll(PDO::FETCH_ASSOC);

} catch (PDOException $e) {
    die("Database error: " . $e->getMessage());
}

require_once __DIR__ . '/includes/header.php';
?>

<section class="page-heading">
    <div>
        <h1>Dashboard Overview</h1>
        <p>Monitor campus complaints and system activity.</p>
    </div>
</section>

<div class="stats-grid">

    <a class="stat-card" href="complaints.php">
        <span>Total Complaints</span>
        <h2><?= $total ?></h2>
        <small class="card-link">View all complaints &rarr;</small>
    </a>

    <a class="stat-card" href="complaints.php?status=Pending">
        <span>Pending</span>
        <h2><?= $pending ?></h2>
        <small class="card-link">View pending &rarr;</small>
    </a>

    <a class="stat-card" href="complaints.php?status=In+Progress">
        <span>In Progress</span>
        <h2><?= $progress ?></h2>
        <small class="card-link">View in progress &rarr;</small>
    </a>

    <a class="stat-card" href="complaints.php?status=Resolved">
        <span>Resolved</span>
        <h2><?= $resolved ?></h2>
        <small class="card-link">View resolved &rarr;</small>
    </a>

    <a class="stat-card" href="manage_users.php?role=student">
        <span>Total Students</span>
        <h2><?= $students ?></h2>
        <small class="card-link">View students &rarr;</small>
    </a>

    <a class="stat-card" href="manage_users.php?role=maintenance">
        <span>Maintenance Staff</span>
        <h2><?= $staff ?></h2>
        <small class="card-link">View staff &rarr;</small>
    </a>

</div>

<div class="content-card">
    <div class="card-heading">
        <h3>Recent Complaints</h3>
        <a href="complaints.php">View All</a>
    </div>

    <div class="table-wrapper">
        <table>
            <thead>
                <tr>
                    <th>ID</th>
                    <th>Student</th>
                    <th>Category</th>
                    <th>Priority</th>
                    <th>Status</th>
                    <th>Date</th>
                    <th></th>
                </tr>
            </thead>

            <tbody>
            <?php if (!empty($recentComplaints)): ?>
                <?php foreach ($recentComplaints as $row): ?>
                    <!-- Poori row par click karne se complaint ki details khulti hain -->
                    <tr class="clickable-row"
                        onclick="window.location.href='complaint_details.php?id=<?= $row['id'] ?>'">
                        <td>#<?= $row['id'] ?></td>
                        <td><?= htmlspecialchars($row['student_name'] ?? '') ?></td>
                        <td><?= htmlspecialchars($row['category'] ?? '') ?></td>
                        <td><?= htmlspecialchars($row['priority'] ?? 'Normal') ?></td>
                        <td>
                            <span class="status <?= strtolower(str_replace(' ', '-', $row['status'] ?? '')) ?>">
                                <?= htmlspecialchars($row['status'] ?? '') ?>
                            </span>
                        </td>
                        <td><?= date('d M Y', strtotime($row['created_at'])) ?></td>
                        <td>
                            <a href="complaint_details.php?id=<?= $row['id'] ?>">View</a>
                        </td>
                    </tr>
                <?php endforeach; ?>
            <?php else: ?>
                <tr><td colspan="7" class="empty">No complaints submitted yet.</td></tr>
            <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

</main>
</div>
</body>
</html>
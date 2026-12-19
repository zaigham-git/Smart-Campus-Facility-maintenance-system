<?php
require_once 'includes/auth.php';

if (isset($_GET['download']) && $_GET['download'] === 'csv') {

    if (ob_get_length()) {
        ob_clean();
    }

    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename=campus_complaints_report.csv');

    $output = fopen('php://output', 'w');

    fputcsv($output, [
        'Complaint ID', 'Student', 'Category', 'Description', 'Building',
        'Location', 'Status', 'Priority', 'Date'
    ]);

    try {
        $stmt = $conn->query(
            "SELECT c.id, u.name, c.category, c.description,
                    b.building_name, l.location_name,
                    c.status, c.priority, c.created_at
             FROM complaints c
             JOIN users u ON c.student_id = u.id
             JOIN locations l ON c.location_id = l.id
             JOIN buildings b ON l.building_id = b.id
             ORDER BY c.id ASC"
        );

        while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
            fputcsv($output, $row);
        }
    } catch (PDOException $e) {
        fputcsv($output, ['Error', $e->getMessage()]);
    }

    fclose($output);
    exit;
}

function reportCount($conn, $status) {
    $stmt = $conn->prepare(
        "SELECT COUNT(*) FROM complaints WHERE status = ?"
    );
    $stmt->execute([$status]);
    return (int) $stmt->fetchColumn();
}

try {
    $total = (int) $conn->query(
        "SELECT COUNT(*) FROM complaints"
    )->fetchColumn();

    $pending = reportCount($conn, 'Pending');
    $progress = reportCount($conn, 'In Progress');
    $resolved = reportCount($conn, 'Resolved');
} catch (PDOException $e) {
    die("Database error: " . $e->getMessage());
}

require_once 'includes/header.php';
?>

<section class="page-heading">
    <div>
        <h1>Reports & Analytics</h1>
        <p>Review campus complaint statistics and export records.</p>
    </div>

    <a href="reports.php?download=csv" class="primary-btn">
        Download CSV Report
    </a>
</section>

<div class="stats-grid">
    <div class="stat-card">
        <span>Total Complaints</span>
        <h2><?= $total ?></h2>
    </div>

    <div class="stat-card">
        <span>Pending</span>
        <h2><?= $pending ?></h2>
    </div>

    <div class="stat-card">
        <span>In Progress</span>
        <h2><?= $progress ?></h2>
    </div>

    <div class="stat-card">
        <span>Resolved</span>
        <h2><?= $resolved ?></h2>
    </div>
</div>

<div class="content-card">
    <h3>Complaint Status Summary</h3>
    <p>Total submitted complaints: <strong><?= $total ?></strong></p>
    <p>Pending complaints: <strong><?= $pending ?></strong></p>
    <p>In Progress complaints: <strong><?= $progress ?></strong></p>
    <p>Resolved complaints: <strong><?= $resolved ?></strong></p>
</div>

</main>
</div>
</body>
</html>
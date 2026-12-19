<?php
require_once 'includes/auth.php';

$error = "";
$success = "";

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $complaint_id = (int)($_POST['complaint_id'] ?? 0);
    $status = $_POST['status'] ?? '';
    $priority = $_POST['priority'] ?? '';

    $allowed_status = ['Pending', 'In Progress', 'Resolved'];
    $allowed_priority = ['Low', 'Medium', 'High'];

    if (
        $complaint_id <= 0 ||
        !in_array($status, $allowed_status, true) ||
        !in_array($priority, $allowed_priority, true)
    ) {
        $error = "Invalid complaint details.";
    } else {

        try {
            $stmt = $conn->prepare(
                "SELECT student_id, status FROM complaints WHERE id = ?"
            );
            $stmt->execute([$complaint_id]);
            $complaint = $stmt->fetch(PDO::FETCH_ASSOC);

            if (!$complaint) {
                $error = "Complaint not found.";
            } else {
                $old_status = $complaint['status'];

                $update = $conn->prepare(
                    "UPDATE complaints SET status = ?, priority = ? WHERE id = ?"
                );

                if ($update->execute([$status, $priority, $complaint_id])) {

                    if ($old_status !== $status) {
                        $message = "Your complaint #$complaint_id status changed to $status.";

                        $notify = $conn->prepare(
                            "INSERT INTO notifications (user_id, complaint_id, message)
                             VALUES (?, ?, ?)"
                        );
                        $notify->execute([
                            $complaint['student_id'],
                            $complaint_id,
                            $message
                        ]);
                    }

                    $success = "Complaint updated successfully.";
                } else {
                    $error = "Could not update complaint.";
                }
            }
        } catch (PDOException $e) {
            $error = "Database error: " . $e->getMessage();
        }
    }
}

// ===== Status filter (dashboard ke cards se aata hai, jaise ?status=Pending) =====
$filter_options = ['Pending', 'In Progress', 'Resolved'];
$filter = $_GET['status'] ?? '';

if (!in_array($filter, $filter_options, true)) {
    $filter = '';   // ghalat ya khali value = saari complaints
}

try {
    $sql = "SELECT c.*, u.name AS student_name,
                   l.room_number, l.location_name, b.building_name,
                   staff.name AS staff_name
            FROM complaints c
            JOIN users u ON c.student_id = u.id
            JOIN locations l ON c.location_id = l.id
            JOIN buildings b ON l.building_id = b.id
            LEFT JOIN users staff ON c.assigned_to = staff.id";

    $params = [];
    if ($filter !== '') {
        $sql .= " WHERE c.status = ?";
        $params[] = $filter;
    }

    $sql .= " ORDER BY c.created_at DESC";

    $list = $conn->prepare($sql);
    $list->execute($params);
    $complaints = $list->fetchAll(PDO::FETCH_ASSOC);

} catch (PDOException $e) {
    die("Database error: " . $e->getMessage());
}

require_once 'includes/header.php';
?>

<section class="page-heading">
    <div>
        <h1><?= $filter ? htmlspecialchars($filter) . ' Complaints' : 'All Complaints' ?></h1>
        <p>Review complaints and manage their priority and status.</p>
    </div>
</section>

<!-- Filter tabs -->
<div class="filter-tabs">
    <a href="complaints.php" class="<?= $filter === '' ? 'active' : '' ?>">All</a>

    <?php foreach ($filter_options as $option): ?>
        <a href="complaints.php?status=<?= urlencode($option) ?>"
           class="<?= $filter === $option ? 'active' : '' ?>">
            <?= $option ?>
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
                <tr><td colspan="5" class="empty">No complaints found.</td></tr>
            <?php else: ?>
                <?php foreach ($complaints as $row): ?>
                    <!-- Row par click = complaint details (form wale hisse par click se nahi) -->
                    <tr id="complaint-<?= $row['id'] ?>" class="clickable-row"
                        data-href="complaint_details.php?id=<?= $row['id'] ?>">
                        <td>
                            <a href="complaint_details.php?id=<?= $row['id'] ?>">#<?= $row['id'] ?></a><br>
                            <?= htmlspecialchars($row['student_name']) ?><br>
                            <span class="status <?= strtolower(str_replace(' ', '-', $row['status'])) ?>">
                                <?= htmlspecialchars($row['status']) ?>
                            </span>
                        </td>

                        <td>
                            <strong><?= htmlspecialchars($row['category']) ?></strong><br>
                            <small><?= htmlspecialchars($row['priority']) ?> priority</small><br>
                            <a href="complaint_details.php?id=<?= $row['id'] ?>" class="row-link">
                                View Details &rarr;
                            </a>
                        </td>

                        <td>
                            <?= htmlspecialchars($row['building_name']) ?><br>
                            <small>
                                Room <?= htmlspecialchars($row['room_number'] ?? '-') ?>
- <?= htmlspecialchars($row['location_name']) ?>
                            </small>
                        </td>

                        <td>
                            <?= htmlspecialchars($row['staff_name'] ?? 'Not assigned') ?>
                        </td>

                        <td>
                            <form method="POST" class="manage-form">
                                <input type="hidden" name="complaint_id"
                                       value="<?= $row['id'] ?>">

                                <select name="status">
                                    <?php foreach (['Pending', 'In Progress', 'Resolved'] as $s): ?>
                                        <option value="<?= $s ?>"
                                            <?= $row['status'] == $s ? 'selected' : '' ?>>
                                            <?= $s ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>

                                <select name="priority">
                                    <?php foreach (['Low', 'Medium', 'High'] as $p): ?>
                                        <option value="<?= $p ?>"
                                            <?= $row['priority'] == $p ? 'selected' : '' ?>>
                                            <?= $p ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>

                                <button type="submit" class="small-btn">
                                    Save
                                </button>
                            </form>
                        </td>
                    </tr>
                <?php endforeach; ?>
            <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

</main>
</div>

<script>
// Row par click karne se complaint details khulti hain.
// Lekin agar click dropdown, button ya link par ho to row wala kaam nahi hota,
// taa ke Status/Priority badalna normal tarah chalta rahe.
document.querySelectorAll('tr[data-href]').forEach(function (row) {
    row.addEventListener('click', function (event) {
        if (event.target.closest('a, button, select, input, form')) {
            return;
        }
        window.location.href = row.dataset.href;
    });
});
</script>

</body>
</html>
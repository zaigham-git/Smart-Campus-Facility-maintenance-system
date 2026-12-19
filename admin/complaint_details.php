<?php
require_once 'includes/auth.php';

// URL se complaint ki ID lo (jaise complaint_details.php?id=4)
$complaint_id = (int)($_GET['id'] ?? 0);
$complaint = null;

if ($complaint_id > 0) {
    try {
        $stmt = $conn->prepare(
            "SELECT c.*,
                    u.name  AS student_name,
                    u.email AS student_email,
                    l.room_number, l.location_name,
                    b.building_name,
                    staff.name AS staff_name
             FROM complaints c
             JOIN users u ON c.student_id = u.id
             JOIN locations l ON c.location_id = l.id
             JOIN buildings b ON l.building_id = b.id
             LEFT JOIN users staff ON c.assigned_to = staff.id
             WHERE c.id = ?"
        );
        $stmt->execute([$complaint_id]);
        $complaint = $stmt->fetch(PDO::FETCH_ASSOC) ?: null;
    } catch (PDOException $e) {
        die("Database error: " . $e->getMessage());
    }
}

require_once 'includes/header.php';
?>

<a href="javascript:history.back()" class="back-link">&larr; Back</a>

<?php if (!$complaint): ?>

    <div class="content-card">
        <div class="message error">Complaint not found.</div>
        <a href="complaints.php" class="primary-btn">Go to All Complaints</a>
    </div>

<?php else: ?>

    <?php $status_class = strtolower(str_replace(' ', '-', $complaint['status'])); ?>

    <section class="page-heading">
        <div>
            <h1>Complaint #<?= $complaint['id'] ?></h1>
            <p>Submitted on <?= date('d M Y, h:i A', strtotime($complaint['created_at'])) ?></p>
        </div>

        <span class="status <?= $status_class ?>">
            <?= htmlspecialchars($complaint['status']) ?>
        </span>
    </section>

    <div class="details-grid">

        <!-- ===== Left: masla kya hai ===== -->
        <div class="content-card">
            <h3>Issue Description</h3>
            <p class="detail-text">
                <?= nl2br(htmlspecialchars($complaint['description'])) ?>
            </p>

            <?php if (!empty($complaint['image_path'])): ?>
                <h3 class="detail-subheading">Attached Image</h3>
                <a href="../student/<?= htmlspecialchars($complaint['image_path']) ?>" target="_blank">
                    <img src="../student/<?= htmlspecialchars($complaint['image_path']) ?>"
                         alt="Complaint image" class="detail-image">
                </a>
            <?php endif; ?>

            <?php if (!empty($complaint['resolution_remarks'])): ?>
                <h3 class="detail-subheading">Resolution Remarks</h3>
                <p class="detail-text remarks">
                    <?= nl2br(htmlspecialchars($complaint['resolution_remarks'])) ?>
                </p>
            <?php endif; ?>
        </div>

        <!-- ===== Right: complaint ki maloomat ===== -->
        <div class="content-card">
            <h3>Complaint Information</h3>

            <div class="info-list">
                <div>
                    <span>Student</span>
                    <strong><?= htmlspecialchars($complaint['student_name']) ?></strong>
                    <small><?= htmlspecialchars($complaint['student_email']) ?></small>
                </div>

                <div>
                    <span>Category</span>
                    <strong><?= htmlspecialchars($complaint['category']) ?></strong>
                </div>

                <div>
                    <span>Priority</span>
                    <strong><?= htmlspecialchars($complaint['priority']) ?></strong>
                </div>

                <div>
                    <span>Building</span>
                    <strong><?= htmlspecialchars($complaint['building_name']) ?></strong>
                </div>

                <div>
                    <span>Room</span>
                    <strong>
                        <?= htmlspecialchars($complaint['room_number'] ?? '-') ?>
- <?= htmlspecialchars($complaint['location_name']) ?>
                    </strong>
                </div>

                <?php if (!empty($complaint['room'])): ?>
                    <div>
                        <span>Room (written by student)</span>
                        <strong><?= htmlspecialchars($complaint['room']) ?></strong>
                    </div>
                <?php endif; ?>

                <div>
                    <span>Assigned Staff</span>
                    <strong><?= htmlspecialchars($complaint['staff_name'] ?? 'Not assigned yet') ?></strong>
                </div>
            </div>

            <div class="detail-actions">
                <a href="complaints.php#complaint-<?= $complaint['id'] ?>" class="primary-btn">
                    Update Status / Priority
                </a>
                <a href="assignments.php" class="secondary-btn">Assign Staff</a>
            </div>
        </div>

    </div>

<?php endif; ?>

</main>
</div>
</body>
</html>
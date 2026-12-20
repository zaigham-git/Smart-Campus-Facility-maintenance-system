<?php
$currentPage = basename($_SERVER['PHP_SELF']);
$staff_name = $_SESSION['name'] ?? 'Maintenance Staff';
$sidebar_role = ucfirst($_SESSION['role'] ?? 'Maintenance');
$sidebar_photo = $_SESSION['profile_image'] ?? '';

// Agar session mein photo empty ho lekin DB mein mojood ho, to DB se fetch karo
if (empty($sidebar_photo) && isset($conn, $_SESSION['user_id'])) {
    try {
        $imgStmt = $conn->prepare("SELECT profile_image FROM users WHERE id = ?");
        $imgStmt->execute([$_SESSION['user_id']]);
        $dbImg = $imgStmt->fetchColumn();
        if (!empty($dbImg)) {
            $sidebar_photo = $dbImg;
            $_SESSION['profile_image'] = $dbImg;
        }
    } catch (PDOException $e) {
        // ignore
    }
}

$sidebar_initial = strtoupper(substr(trim($staff_name), 0, 1));
?>

<aside class="sidebar">

    <div class="logo">
        <h2>Smart Campus</h2>
        <p>Maintenance Panel</p>
    </div>

    <a href="profile.php" class="sidebar-user-card">
        <div class="sidebar-user-avatar">
            <?php if (!empty($sidebar_photo)): ?>
                <img src="<?php echo htmlspecialchars(strpos($sidebar_photo, 'data:image/') === 0 ? $sidebar_photo : '../' . $sidebar_photo); ?>" alt="Profile">
            <?php else: ?>
                <span><?php echo $sidebar_initial; ?></span>
            <?php endif; ?>
        </div>
        <div class="sidebar-user-info">
            <div class="sidebar-user-name"><?php echo htmlspecialchars($staff_name); ?></div>
            <div class="sidebar-user-role"><?php echo htmlspecialchars($sidebar_role); ?></div>
        </div>
    </a>

    <nav>
        <a href="dashboard.php"
           class="<?php echo $currentPage == 'dashboard.php' ? 'active' : ''; ?>">
           Dashboard
        </a>

        <a href="assigned_tasks.php"
           class="<?php echo $currentPage == 'assigned_tasks.php' ? 'active' : ''; ?>">
           Assigned Complaints
        </a>

        <a href="completed_tasks.php"
           class="<?php echo $currentPage == 'completed_tasks.php' ? 'active' : ''; ?>">
           Completed Tasks
        </a>

        <a href="profile.php"
           class="<?php echo $currentPage == 'profile.php' ? 'active' : ''; ?>">
           My Profile
        </a>
    </nav>

    <a href="logout.php" class="logout">Logout</a>

</aside>

<script>
// Status aur priority badges ko unke text ke hisaab se rang deta hai
// (Pending = peela, In Progress = neela, Resolved = hara)
document.addEventListener('DOMContentLoaded', function () {
    document.querySelectorAll('.status, .priority').forEach(function (badge) {
        var text = badge.textContent.trim().toLowerCase().replace(/\s+/g, '-');
        var allowed = ['pending', 'in-progress', 'resolved', 'low', 'medium', 'high'];

        if (allowed.indexOf(text) !== -1) {
            badge.classList.add(text);
        }
    });
});
</script>
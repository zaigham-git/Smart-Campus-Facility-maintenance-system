<?php
$current_page = basename($_SERVER['PHP_SELF']);

// Sidebar user card data
$sidebar_name = $_SESSION['name'] ?? 'User';
$sidebar_role = ucfirst($_SESSION['role'] ?? 'Student');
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

$sidebar_initial = strtoupper(substr(trim($sidebar_name), 0, 1));
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Student Dashboard | Smart Campus</title>
    <link rel="stylesheet" href="css/student.css?v=7">
</head>
<body>

<div class="dashboard-container">

    <aside class="sidebar">

        <div class="brand">
            <h2>Smart Campus</h2>
            <p>Student Portal</p>
        </div>

        <a href="profile.php" class="sidebar-user-card">
            <div class="sidebar-user-avatar">
                <?php if (!empty($sidebar_photo)): ?>
                    <img src="<?= htmlspecialchars(strpos($sidebar_photo, 'data:image/') === 0 ? $sidebar_photo : '../' . $sidebar_photo) ?>" alt="Profile">
                <?php else: ?>
                    <span><?= $sidebar_initial ?></span>
                <?php endif; ?>
            </div>
            <div class="sidebar-user-info">
                <div class="sidebar-user-name"><?= htmlspecialchars($sidebar_name) ?></div>
                <div class="sidebar-user-role"><?= htmlspecialchars($sidebar_role) ?></div>
            </div>
        </a>

        <nav>
            <a href="dashboard.php" class="<?= $current_page == 'dashboard.php' ? 'active' : '' ?>">Dashboard</a>
            <a href="report_issue.php" class="<?= $current_page == 'report_issue.php' ? 'active' : '' ?>">Report New Issue</a>
            <a href="my_complaints.php" class="<?= $current_page == 'my_complaints.php' ? 'active' : '' ?>">My Complaints</a>
            <a href="notifications.php" class="<?= $current_page == 'notifications.php' ? 'active' : '' ?>">Notifications</a>
            <a href="profile.php" class="<?= $current_page == 'profile.php' ? 'active' : '' ?>">My Profile</a>
            <a href="logout.php">Logout</a>
        </nav>

    </aside>

    <main class="main-content">
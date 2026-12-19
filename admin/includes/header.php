<?php
$current_page = basename($_SERVER['PHP_SELF']);

// Sidebar avatar ke liye admin ki profile photo (agar lagi ho)
$header_photo = null;
try {
    $header_stmt = $conn->prepare("SELECT profile_image FROM users WHERE id = ?");
    $header_stmt->execute([$user_id]);
    $header_photo = $header_stmt->fetchColumn() ?: null;
} catch (PDOException $e) {
    $header_photo = null;
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Portal | Smart Campus</title>
    <link rel="stylesheet" href="css/admin.css?v=8">
</head>
<body>

<div class="layout">

    <aside class="sidebar">
        <div class="brand">Smart Campus</div>

        <!-- Photo / naam par click = My Profile -->
        <a href="profile.php" class="user-info" title="Open my profile">
            <div class="avatar">
                <?php if ($header_photo): ?>
                    <!-- Photo lagi hai to photo -->
                    <img src="../<?= htmlspecialchars($header_photo) ?>" alt="Profile photo">
                <?php else: ?>
                    <!-- Warna naam ka pehla harf -->
                    <?= strtoupper(substr($_SESSION['name'], 0, 1)) ?>
                <?php endif; ?>
            </div>
            <div>
                <strong><?= htmlspecialchars($_SESSION['name']) ?></strong>
                <small>Administrator</small>
            </div>
        </a>

        <nav>
            <a class="<?= $current_page == 'dashboard.php' ? 'active' : '' ?>"
               href="dashboard.php">Dashboard</a>

            <a class="<?= $current_page == 'complaints.php' ? 'active' : '' ?>"
               href="complaints.php">All Complaints</a>

            <a class="<?= $current_page == 'manage_users.php' ? 'active' : '' ?>"
               href="manage_users.php">Manage Users</a>

            <a class="<?= $current_page == 'assignments.php' ? 'active' : '' ?>"
               href="assignments.php">Assign Complaints</a>

            <a class="<?= $current_page == 'locations.php' ? 'active' : '' ?>"
               href="locations.php">Buildings & Locations</a>

            <a class="<?= $current_page == 'reports.php' ? 'active' : '' ?>"
               href="reports.php">Generate Reports</a>

            <a class="<?= $current_page == 'profile.php' ? 'active' : '' ?>"
               href="profile.php">My Profile</a>
        </nav>

        <a href="logout.php" class="logout">Logout</a>
    </aside>

    <main class="main-content">

        <header class="topbar">
            <h2>Admin Portal</h2>
            <span>Welcome, <?= htmlspecialchars($_SESSION['name']) ?></span>
        </header>
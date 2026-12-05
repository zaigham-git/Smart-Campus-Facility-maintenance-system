<?php
$current_page = basename($_SERVER['PHP_SELF']);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Student Dashboard | Smart Campus</title>
    <link rel="stylesheet" href="css/student.css?v=6">
</head>
<body>

<div class="dashboard-container">

    <aside class="sidebar">

        <div class="brand">
            <h2>Smart Campus</h2>
            <p>Student Portal</p>
        </div>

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
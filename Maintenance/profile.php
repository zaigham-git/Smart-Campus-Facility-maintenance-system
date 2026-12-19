<?php
require_once 'includes/auth.php';
require_once __DIR__ . '/../include/profile_photo.php';   // photo upload helper

$message = '';
$message_type = 'error';   // 'success' ya 'error' (message ka rang)

try {
    // ===== User ki current information (PDO) =====
    $stmt = $conn->prepare("
        SELECT name, email, profile_image, created_at
        FROM users
        WHERE id = ?
    ");
    $stmt->execute([$user_id]);
    $user = $stmt->fetch(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    die("Database error: " . $e->getMessage());
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    // Bohat bari file ho to PHP $_POST hi khali kar deta hai
    if (empty($_POST) && ($_SERVER['CONTENT_LENGTH'] ?? 0) > 0) {
        $message = "Photo is too large. Maximum size is 2 MB.";
    }

    // Har form ke andar ek hidden "action" hai jo batata hai kaun sa form submit hua
    $action = $_POST['action'] ?? '';

    // ===== 1. Photo upload =====
    if ($action === 'upload_photo') {

        $result = upload_profile_photo(
            $conn, $user_id, $_FILES['profile_photo'] ?? null, $user['profile_image']
        );

        $message = $result['message'];
        $message_type = $result['ok'] ? 'success' : 'error';
        $user['profile_image'] = $result['path'];

    // ===== 2. Photo remove =====
    } elseif ($action === 'remove_photo') {

        $result = remove_profile_photo($conn, $user_id, $user['profile_image']);

        $message = $result['message'];
        $message_type = 'success';
        $user['profile_image'] = null;

    // ===== 3. Naam / email update =====
    } elseif ($action === 'update_info') {

        $name = trim($_POST['name'] ?? '');
        $email = strtolower(trim($_POST['email'] ?? ''));

        if ($name === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) {

            $message = "Please enter a valid name and email address.";

        } else {

            try {
                // Check: yeh email kisi aur user ki to nahi
                $check = $conn->prepare("
                    SELECT id FROM users
                    WHERE email = ? AND id != ?
                ");
                $check->execute([$email, $user_id]);
                $email_taken = (bool) $check->fetch();

                if ($email_taken) {

                    $message = "This email is already used by another account.";

                } else {

                    $update = $conn->prepare("
                        UPDATE users
                        SET name = ?, email = ?
                        WHERE id = ?
                    ");

                    if ($update->execute([$name, $email, $user_id])) {
                        $_SESSION['name'] = $name;

                        $user['name'] = $name;
                        $user['email'] = $email;

                        $message = "Profile updated successfully!";
                        $message_type = 'success';
                    } else {
                        $message = "Could not update profile. Please try again.";
                    }
                }
            } catch (PDOException $e) {
                $message = "Database error: " . $e->getMessage();
            }
        }
    }
}

// Photo na ho to avatar me naam ka pehla harf dikhta hai
$photo_url = profile_photo_url($user['profile_image']);
$initial = strtoupper(substr($user['name'], 0, 1));
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My Profile | Smart Campus</title>
    <link rel="stylesheet" href="css/maintenance.css?v=6">
</head>
<body>

<div class="dashboard-container">

    <?php include 'includes/header.php'; ?>

    <main class="main-content">

        <div class="topbar">
            <div>
                <h2>My Profile</h2>
                <p>Manage your personal information.</p>
            </div>
        </div>

        <div class="profile-layout">

            <!-- ===== Left card: photo + naam ===== -->
            <div class="content-card profile-summary">

                <div class="profile-avatar">
                    <?php if ($photo_url): ?>
                        <img src="<?= htmlspecialchars($photo_url) ?>" alt="Profile photo">
                    <?php else: ?>
                        <?= htmlspecialchars($initial) ?>
                    <?php endif; ?>
                </div>

                <h2><?= htmlspecialchars($user['name']) ?></h2>
                <p class="profile-email"><?= htmlspecialchars($user['email']) ?></p>
                <span class="role-badge">Maintenance Staff</span>

                <div class="photo-actions">
                    <!-- File choose karte hi form khud submit ho jata hai -->
                    <form method="POST" enctype="multipart/form-data">
                        <input type="hidden" name="action" value="upload_photo">

                        <label for="profile_photo" class="photo-btn">
                            <?= $photo_url ? 'Change Photo' : 'Upload Photo' ?>
                        </label>

                        <input type="file" id="profile_photo" name="profile_photo"
                               accept=".jpg,.jpeg,.png,.webp"
                               onchange="this.form.submit()" hidden>
                    </form>

                    <?php if ($photo_url): ?>
                        <form method="POST">
                            <input type="hidden" name="action" value="remove_photo">
                            <button type="submit" class="remove-photo-btn"
                                    onclick="return confirm('Remove your profile photo?');">
                                Remove
                            </button>
                        </form>
                    <?php endif; ?>
                </div>

                <p class="photo-hint">JPG, PNG or WEBP &middot; Max 2 MB</p>

                <p class="profile-meta">
                    Member since <?= date('d M Y', strtotime($user['created_at'])) ?>
                </p>
            </div>

            <!-- ===== Right card: information form ===== -->
            <div class="content-card">
                <div class="profile-heading">
                    <h2>Maintenance Staff Information</h2>
                    <p>Update your personal account details.</p>
                </div>

                <?php if ($message !== ''): ?>
                    <div class="message <?= $message_type ?>">
                        <?= htmlspecialchars($message) ?>
                    </div>
                <?php endif; ?>

                <form method="POST">
                    <input type="hidden" name="action" value="update_info">

                    <div class="form-grid">
                        <div>
                            <label for="name">Full Name</label>
                            <input type="text" id="name" name="name"
                                   value="<?= htmlspecialchars($user['name']) ?>"
                                   required>
                        </div>

                        <div>
                            <label for="email">Email Address</label>
                            <input type="email" id="email" name="email"
                                   value="<?= htmlspecialchars($user['email']) ?>"
                                   required>
                        </div>

                        <div>
                            <label>Account Role</label>
                            <input type="text" value="Maintenance Staff" disabled>
                        </div>

                        <div>
                            <label>Registered On</label>
                            <input type="text"
                                   value="<?= date('d M Y, h:i A', strtotime($user['created_at'])) ?>"
                                   disabled>
                        </div>
                    </div>

                    <button type="submit" class="update-btn">
                        Save Changes
                    </button>
                </form>
            </div>

        </div>

    </main>

</div>

</body>
</html>
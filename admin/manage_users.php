<?php
require_once 'includes/auth.php';

$error = "";
$success = "";

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $target_id = (int)($_POST['user_id'] ?? 0);
    $new_role = $_POST['role'] ?? '';

    $allowed_roles = ['student', 'maintenance', 'admin'];

    if ($target_id <= 0 || !in_array($new_role, $allowed_roles, true)) {
        $error = "Invalid user or role selected.";
    } elseif ($target_id === $user_id) {
        $error = "You cannot change your own role.";
    } else {

        try {
            $check = $conn->prepare("SELECT id FROM users WHERE id = ?");
            $check->execute([$target_id]);
            $exists = (bool) $check->fetch();

            if (!$exists) {
                $error = "User not found.";
            } else {
                $update = $conn->prepare(
                    "UPDATE users SET role = ? WHERE id = ?"
                );

                if ($update->execute([$new_role, $target_id])) {
                    $success = "User role updated successfully.";
                } else {
                    $error = "Could not update user role.";
                }
            }
        } catch (PDOException $e) {
            $error = "Database error: " . $e->getMessage();
        }
    }
}

// ===== Role filter (dashboard ke cards se aata hai, jaise ?role=student) =====
$role_options = [
    'student'     => 'Students',
    'maintenance' => 'Maintenance Staff',
    'admin'       => 'Admins'
];
$role_filter = $_GET['role'] ?? '';

if (!array_key_exists($role_filter, $role_options)) {
    $role_filter = '';   // ghalat ya khali value = saare users
}

try {
    if ($role_filter !== '') {
        $list = $conn->prepare(
            "SELECT id, name, email, role, created_at
             FROM users WHERE role = ? ORDER BY id DESC"
        );
        $list->execute([$role_filter]);
    } else {
        $list = $conn->prepare(
            "SELECT id, name, email, role, created_at
             FROM users ORDER BY id DESC"
        );
        $list->execute();
    }

    $users = $list->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    die("Database error: " . $e->getMessage());
}

require_once 'includes/header.php';
?>

<section class="page-heading">
    <div>
        <h1><?= $role_filter ? $role_options[$role_filter] : 'Manage Users' ?></h1>
        <p>Assign roles to registered users.</p>
    </div>
</section>

<!-- Filter tabs -->
<div class="filter-tabs">
    <a href="manage_users.php" class="<?= $role_filter === '' ? 'active' : '' ?>">All Users</a>

    <?php foreach ($role_options as $value => $label): ?>
        <a href="manage_users.php?role=<?= $value ?>"
           class="<?= $role_filter === $value ? 'active' : '' ?>">
            <?= $label ?>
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
                    <th>ID</th>
                    <th>Name</th>
                    <th>Email</th>
                    <th>Current Role</th>
                    <th>Registered</th>
                    <th>Assign Role</th>
                </tr>
            </thead>

            <tbody>
            <?php if (empty($users)): ?>
                <tr><td colspan="6" class="empty">No users found.</td></tr>
            <?php else: ?>
                <?php foreach ($users as $row): ?>
                    <tr>
                        <td><?= $row['id'] ?></td>
                        <td><?= htmlspecialchars($row['name']) ?></td>
                        <td><?= htmlspecialchars($row['email']) ?></td>
                        <td><?= htmlspecialchars(ucfirst($row['role'])) ?></td>
                        <td><?= date('d M Y', strtotime($row['created_at'])) ?></td>
                        <td>
                            <?php if ($row['id'] == $user_id): ?>
                                <small>Current account</small>
                            <?php else: ?>
                                <form method="POST" class="role-form">
                                    <input type="hidden" name="user_id"
                                           value="<?= $row['id'] ?>">

                                    <select name="role" required>
                                        <option value="student"
                                            <?= $row['role'] == 'student' ? 'selected' : '' ?>>
                                            Student
                                        </option>

                                        <option value="maintenance"
                                            <?= $row['role'] == 'maintenance' ? 'selected' : '' ?>>
                                            Maintenance
                                        </option>

                                        <option value="admin"
                                            <?= $row['role'] == 'admin' ? 'selected' : '' ?>>
                                            Admin
                                        </option>
                                    </select>

                                    <button type="submit" class="small-btn">
                                        Update
                                    </button>
                                </form>
                            <?php endif; ?>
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
</body>
</html>
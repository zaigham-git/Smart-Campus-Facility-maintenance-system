<?php
require_once 'includes/auth.php';

$error = "";
$success = "";

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    // ===== 1. USER DELETE KARNA (Admin Password Verification ke saath) =====
    if (isset($_POST['delete_user'])) {

        $target_id = (int)($_POST['user_id'] ?? 0);
        $admin_password = $_POST['admin_password'] ?? '';

        if ($target_id <= 0) {
            $error = "Invalid user selected.";
        } elseif ($target_id === $user_id) {
            $error = "You cannot delete your own account.";
        } elseif ($admin_password === '') {
            $error = "Please enter your admin password to delete a user.";
        } else {

            try {
                // Step 1: Current logged-in admin ka password database se verify karo
                $auth_stmt = $conn->prepare("SELECT password FROM users WHERE id = ?");
                $auth_stmt->execute([$user_id]);
                $admin_row = $auth_stmt->fetch(PDO::FETCH_ASSOC);

                if (!$admin_row || !password_verify($admin_password, $admin_row['password'])) {
                    $error = "Incorrect admin password. User was not deleted.";
                } else {
                    // Step 2: Check karo ke target user mojood hai
                    $check = $conn->prepare("SELECT id, name FROM users WHERE id = ?");
                    $check->execute([$target_id]);
                    $target_user = $check->fetch(PDO::FETCH_ASSOC);

                    if (!$target_user) {
                        $error = "User not found.";
                    } else {
                        // Transaction taa ke agar koi step fail ho to kuch adhora na rahe
                        $conn->beginTransaction();

                        // User ki notifications delete karo
                        $stmt1 = $conn->prepare("DELETE FROM notifications WHERE user_id = ?");
                        $stmt1->execute([$target_id]);

                        // Agar yeh maintenance staff hai to uski assigned complaints unassign karo
                        $stmt2 = $conn->prepare("UPDATE complaints SET assigned_to = NULL WHERE assigned_to = ?");
                        $stmt2->execute([$target_id]);

                        // Agar yeh student hai to uski submitted complaints delete karo
                        $stmt3 = $conn->prepare("DELETE FROM complaints WHERE student_id = ?");
                        $stmt3->execute([$target_id]);

                        // Aakhir mein user delete karo
                        $stmt4 = $conn->prepare("DELETE FROM users WHERE id = ?");
                        $stmt4->execute([$target_id]);

                        $conn->commit();
                        $success = "User \"" . $target_user['name'] . "\" deleted successfully.";
                    }
                }
            } catch (PDOException $e) {
                if ($conn->inTransaction()) {
                    $conn->rollBack();
                }
                $error = "Could not delete user: " . $e->getMessage();
            }
        }

    // ===== 2. USER ROLE UPDATE KARNA =====
    } else {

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
        <p>Assign roles or remove registered users.</p>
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
                    <th>Actions</th>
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
                                <div style="display:flex; align-items:center; gap:8px; flex-wrap:nowrap;">
                                    <form method="POST" class="role-form" style="margin:0;">
                                        <input type="hidden" name="user_id" value="<?= $row['id'] ?>">

                                        <select name="role" required>
                                            <option value="student" <?= $row['role'] == 'student' ? 'selected' : '' ?>>
                                                Student
                                            </option>
                                            <option value="maintenance" <?= $row['role'] == 'maintenance' ? 'selected' : '' ?>>
                                                Maintenance
                                            </option>
                                            <option value="admin" <?= $row['role'] == 'admin' ? 'selected' : '' ?>>
                                                Admin
                                            </option>
                                        </select>

                                        <button type="submit" class="small-btn">
                                            Update
                                        </button>
                                    </form>

                                    <button type="button"
                                            class="small-btn"
                                            style="background:#ef4444; color:#fff; border:none;"
                                            onclick="openDeleteModal(<?= $row['id'] ?>, <?= htmlspecialchars(json_encode($row['name']), ENT_QUOTES, 'UTF-8') ?>)">
                                        Delete
                                    </button>
                                </div>
                            <?php endif; ?>
                        </td>
                    </tr>
                <?php endforeach; ?>
            <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<!-- ===== Password Confirmation Modal ===== -->
<div id="deleteModal" style="display:none; position:fixed; inset:0; background:rgba(0,0,0,0.5); z-index:9999; align-items:center; justify-content:center; padding:16px;">
    <div style="background:#fff; width:100%; max-width:420px; border-radius:12px; padding:24px; box-shadow:0 15px 35px rgba(0,0,0,0.2);">
        <h3 style="margin:0 0 8px; color:#1f2937;">Confirm User Deletion</h3>
        <p style="margin:0 0 16px; color:#6b7280; font-size:14px;">
            You are about to permanently delete <strong id="deleteUserName" style="color:#111827;"></strong>.
            Please enter your admin password to continue.
        </p>

        <form method="POST" autocomplete="off">
            <input type="hidden" name="user_id" id="deleteUserId">

            <label for="admin_password" style="display:block; margin-bottom:6px; font-weight:600; font-size:14px; color:#374151;">
                Admin Password
            </label>
            <input type="password"
                   id="admin_password"
                   name="admin_password"
                   placeholder="Enter your password"
                   required
                   style="width:100%; padding:10px 12px; border:1px solid #d1d5db; border-radius:8px; margin-bottom:18px; box-sizing:border-box;">

            <div style="display:flex; justify-content:flex-end; gap:10px;">
                <button type="button"
                        onclick="closeDeleteModal()"
                        style="padding:9px 16px; border:1px solid #d1d5db; background:#fff; color:#374151; border-radius:8px; cursor:pointer; font-weight:500;">
                    Cancel
                </button>
                <button type="submit"
                        name="delete_user"
                        style="padding:9px 16px; border:none; background:#ef4444; color:#fff; border-radius:8px; cursor:pointer; font-weight:600;">
                    Confirm Delete
                </button>
            </div>
        </form>
    </div>
</div>

</main>
</div>

<script>
const deleteModal = document.getElementById('deleteModal');
const deleteUserId = document.getElementById('deleteUserId');
const deleteUserName = document.getElementById('deleteUserName');
const adminPasswordInput = document.getElementById('admin_password');

function openDeleteModal(id, name) {
    deleteUserId.value = id;
    deleteUserName.textContent = name;
    adminPasswordInput.value = '';
    deleteModal.style.display = 'flex';
    setTimeout(() => adminPasswordInput.focus(), 50);
}

function closeDeleteModal() {
    deleteModal.style.display = 'none';
    deleteUserId.value = '';
    adminPasswordInput.value = '';
}

// Modal ke bahar click karne par close ho jaye
deleteModal.addEventListener('click', function (e) {
    if (e.target === deleteModal) {
        closeDeleteModal();
    }
});

// Escape key dabane par close ho jaye
document.addEventListener('keydown', function (e) {
    if (e.key === 'Escape' && deleteModal.style.display === 'flex') {
        closeDeleteModal();
    }
});
</script>

</body>
</html>
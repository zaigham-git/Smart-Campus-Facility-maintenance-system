<?php
require_once 'includes/auth.php';

$error = "";
$success = "";

// Room Name dropdown ke options
$room_types = [
    'Class',
    'Lab',
    'Office',
    'Seminar Hall',
    'Auditorium',
    'Kitchen',
    'Store Room',
    'Washrooms',
    'Studio',
    'Musical Room'
];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    if (isset($_POST['add_building'])) {

        $building = trim($_POST['building_name'] ?? '');

        if ($building === '') {
            $error = "Enter a building name.";
        } else {

            try {
                // STEP 1: Check karo ke yeh building pehle se mojood to nahi
                $check = $conn->prepare(
                    "SELECT id FROM buildings WHERE building_name = ? LIMIT 1"
                );
                $check->execute([$building]);
                $already_exists = (bool) $check->fetch();

                if ($already_exists) {
                    $error = "Building \"$building\" already exists. Duplicate buildings are not allowed.";
                } else {

                    // STEP 2: Insert karo (database ki UNIQUE restriction bhi backup ke taur par hai)
                    $stmt = $conn->prepare(
                        "INSERT INTO buildings (building_name) VALUES (?)"
                    );

                    if ($stmt->execute([$building])) {
                        $success = "Building added successfully.";
                    } else {
                        $error = "Could not add building.";
                    }
                }

            } catch (PDOException $e) {
                // '23505' = PostgreSQL ka "unique_violation" (Duplicate entry) error code
                if ($e->getCode() == '23505') {
                    $error = "Building \"$building\" already exists. Duplicate buildings are not allowed.";
                } else {
                    $error = "Could not add building.";
                }
            }
        }

    } elseif (isset($_POST['add_location'])) {

        $building_id = (int)($_POST['building_id'] ?? 0);
        $room_number = trim($_POST['room_number'] ?? '');
        $location = trim($_POST['location_name'] ?? '');

        if ($building_id <= 0 || $room_number === '' || !in_array($location, $room_types, true)) {
            $error = "Select a building, a valid room name, and enter the room number.";
        } elseif (strlen($room_number) > 20) {
            $error = "Room number can be at most 20 characters.";
        } else {

            try {
                // STEP 1: Check karo ke isi building me yeh room number pehle se to nahi
                $check = $conn->prepare(
                    "SELECT id FROM locations
                     WHERE building_id = ? AND room_number = ?
                     LIMIT 1"
                );
                $check->execute([$building_id, $room_number]);
                $already_exists = (bool) $check->fetch();

                if ($already_exists) {
                    $error = "Room number \"$room_number\" is already registered in this building. Duplicate rooms are not allowed.";
                } else {

                    // STEP 2: Insert karo (database ki UNIQUE restriction bhi backup ke taur par hai)
                    $stmt = $conn->prepare(
                        "INSERT INTO locations (building_id, room_number, location_name)
                         VALUES (?, ?, ?)"
                    );

                    if ($stmt->execute([$building_id, $room_number, $location])) {
                        $success = "Room added successfully.";
                    } else {
                        $error = "Could not add room.";
                    }
                }

            } catch (PDOException $e) {
                if ($e->getCode() == '23505') {
                    $error = "Room number \"$room_number\" is already registered in this building. Duplicate rooms are not allowed.";
                } else {
                    $error = "Could not add room.";
                }
            }
        }

    } elseif (isset($_POST['edit_location'])) {

        $location_id = (int)($_POST['location_id'] ?? 0);
        $building_id = (int)($_POST['building_id'] ?? 0);
        $room_number = trim($_POST['room_number'] ?? '');
        $location = trim($_POST['location_name'] ?? '');

        if ($location_id <= 0 || $building_id <= 0 || $room_number === '' || !in_array($location, $room_types, true)) {
            $error = "Select a building, a valid room name, and enter the room number.";
        } elseif (strlen($room_number) > 20) {
            $error = "Room number can be at most 20 characters.";
        } else {

            try {
                // Check: kya is building mein kisi aur room ka yeh same number pehle se mojood hai?
                $check = $conn->prepare(
                    "SELECT id FROM locations
                     WHERE building_id = ? AND room_number = ? AND id != ?
                     LIMIT 1"
                );
                $check->execute([$building_id, $room_number, $location_id]);
                $already_exists = (bool) $check->fetch();

                if ($already_exists) {
                    $error = "Room number \"$room_number\" is already registered in this building. Duplicate rooms are not allowed.";
                } else {

                    $stmt = $conn->prepare(
                        "UPDATE locations
                         SET building_id = ?, room_number = ?, location_name = ?
                         WHERE id = ?"
                    );

                    if ($stmt->execute([$building_id, $room_number, $location, $location_id])) {
                        $success = "Room updated successfully.";
                    } else {
                        $error = "Could not update room.";
                    }
                }

            } catch (PDOException $e) {
                if ($e->getCode() == '23505') {
                    $error = "Room number \"$room_number\" is already registered in this building. Duplicate rooms are not allowed.";
                } else {
                    $error = "Could not update room.";
                }
            }
        }
    }
}

try {
    $buildingsStmt = $conn->query(
        "SELECT id, building_name FROM buildings ORDER BY building_name"
    );
    $buildings = $buildingsStmt->fetchAll(PDO::FETCH_ASSOC);

    $locationsStmt = $conn->query(
        "SELECT l.id, l.building_id, l.room_number, l.location_name, b.building_name
         FROM locations l
         JOIN buildings b ON l.building_id = b.id
         ORDER BY b.building_name, l.room_number"
    );
    $all_locations = $locationsStmt->fetchAll(PDO::FETCH_ASSOC);

} catch (PDOException $e) {
    die("Database error: " . $e->getMessage());
}

require_once 'includes/header.php';
?>

<section class="page-heading">
    <div>
        <h1>Buildings & Locations</h1>
        <p>Manage campus buildings and their rooms.</p>
    </div>
</section>

<?php if ($error): ?>
    <div class="message error"><?= htmlspecialchars($error) ?></div>
<?php endif; ?>

<?php if ($success): ?>
    <div class="message success"><?= htmlspecialchars($success) ?></div>
<?php endif; ?>

<div class="two-column">

    <!-- ===== Card 1: Nayi building ===== -->
    <div class="content-card form-card">
        <div class="form-card-head">
            <span class="form-icon building"></span>
            <div>
                <h3>Add New Building</h3>
                <p class="card-subtitle">Register a new building on campus.</p>
            </div>
        </div>

        <form method="POST" autocomplete="off">
            <label for="building_name">Building Name</label>
            <input type="text" id="building_name" name="building_name"
                   placeholder="e.g. CS Building"
                   autocomplete="off" required>
            <p class="field-hint">Each building name must be unique.</p>

            <button type="submit" name="add_building" class="primary-btn">
                Add Building
            </button>
        </form>
    </div>

    <!-- ===== Card 2: Building me naya room ===== -->
    <div class="content-card form-card">
        <div class="form-card-head">
            <span class="form-icon room"></span>
            <div>
                <h3>Add New Room</h3>
                <p class="card-subtitle">Add a room to an existing building.</p>
            </div>
        </div>

        <form method="POST" autocomplete="off">
            <label for="building_id">Select Building</label>
            <select id="building_id" name="building_id" required>
                <option value="">Select Building</option>

                <?php foreach ($buildings as $b): ?>
                    <option value="<?= $b['id'] ?>">
                        <?= htmlspecialchars($b['building_name']) ?>
                    </option>
                <?php endforeach; ?>
            </select>

            <!-- Room Name (dropdown) pehle, Room Number baad me -->
            <div class="form-row">
                <div>
                    <label for="location_name">Room Name</label>
                    <select id="location_name" name="location_name" required>
                        <option value="">Select Room Name</option>
                        <?php foreach ($room_types as $type): ?>
                            <option value="<?= htmlspecialchars($type) ?>">
                                <?= htmlspecialchars($type) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div>
                    <label for="room_number">Room Number</label>
                    <input type="text" id="room_number" name="room_number"
                           placeholder="e.g. 101" maxlength="20"
                           autocomplete="off" required>
                </div>
            </div>
            <p class="field-hint">Room number must be unique within the selected building.</p>

            <button type="submit" name="add_location" class="primary-btn">
                Add Room
            </button>
        </form>
    </div>

</div>

<!-- ===== Saare rooms ki list ===== -->
<div class="content-card">
    <div class="card-heading">
        <h3>Existing Campus Rooms</h3>
        <span class="count-badge"><?= count($all_locations) ?> rooms</span>
    </div>

    <div class="table-wrapper">
        <table>
            <thead>
                <tr>
                    <th>Building</th>
                    <th>Room Name</th>
                    <th>Room No.</th>
                    <th>Action</th>
                </tr>
            </thead>

            <tbody>
                <?php if (!empty($all_locations)): ?>
                    <?php foreach ($all_locations as $loc): ?>
                        <tr>
                            <td><?= htmlspecialchars($loc['building_name']) ?></td>
                            <td><?= htmlspecialchars($loc['location_name']) ?></td>
                            <td>
                                <span class="room-badge">
                                    <?= htmlspecialchars($loc['room_number'] ?? '-') ?>
                                </span>
                            </td>
                            <td>
                                <button type="button"
                                        class="small-btn"
                                        onclick='openEditRoomModal(
                                            <?= (int)$loc['id'] ?>,
                                            <?= (int)$loc['building_id'] ?>,
                                            <?= json_encode($loc['location_name']) ?>,
                                            <?= json_encode($loc['room_number'] ?? '') ?>
                                        )'>
                                    Edit
                                </button>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php else: ?>
                    <tr><td colspan="4" class="empty">No rooms added yet.</td></tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<!-- ===== Edit Room Modal ===== -->
<div id="editRoomModal" style="display:none; position:fixed; inset:0; background:rgba(0,0,0,0.5); z-index:9999; align-items:center; justify-content:center; padding:16px;">
    <div style="background:#fff; width:100%; max-width:440px; border-radius:12px; padding:24px; box-shadow:0 15px 35px rgba(0,0,0,0.2);">
        <h3 style="margin:0 0 6px; color:#1f2937;">Edit Room Details</h3>
        <p style="margin:0 0 18px; color:#6b7280; font-size:14px;">
            Update the building/department, room name, or room number.
        </p>

        <form method="POST" autocomplete="off">
            <input type="hidden" name="location_id" id="edit_location_id">

            <label for="edit_building_id" style="display:block; margin-bottom:6px; font-weight:600; font-size:14px; color:#374151;">
                Building / Department
            </label>
            <select id="edit_building_id" name="building_id" required
                    style="width:100%; padding:10px 12px; border:1px solid #d1d5db; border-radius:8px; margin-bottom:14px; box-sizing:border-box;">
                <?php foreach ($buildings as $b): ?>
                    <option value="<?= $b['id'] ?>">
                        <?= htmlspecialchars($b['building_name']) ?>
                    </option>
                <?php endforeach; ?>
            </select>

            <label for="edit_location_name" style="display:block; margin-bottom:6px; font-weight:600; font-size:14px; color:#374151;">
                Room Name
            </label>
            <select id="edit_location_name" name="location_name" required
                    style="width:100%; padding:10px 12px; border:1px solid #d1d5db; border-radius:8px; margin-bottom:14px; box-sizing:border-box;">
                <option value="">Select Room Name</option>
                <?php foreach ($room_types as $type): ?>
                    <option value="<?= htmlspecialchars($type) ?>">
                        <?= htmlspecialchars($type) ?>
                    </option>
                <?php endforeach; ?>
            </select>

            <label for="edit_room_number" style="display:block; margin-bottom:6px; font-weight:600; font-size:14px; color:#374151;">
                Room Number
            </label>
            <input type="text" id="edit_room_number" name="room_number" maxlength="20" required
                   style="width:100%; padding:10px 12px; border:1px solid #d1d5db; border-radius:8px; margin-bottom:18px; box-sizing:border-box;">

            <div style="display:flex; justify-content:flex-end; gap:10px;">
                <button type="button"
                        onclick="closeEditRoomModal()"
                        style="padding:9px 16px; border:1px solid #d1d5db; background:#fff; color:#374151; border-radius:8px; cursor:pointer; font-weight:500;">
                    Cancel
                </button>
                <button type="submit"
                        name="edit_location"
                        class="primary-btn"
                        style="width:auto; padding:9px 18px;">
                    Save Changes
                </button>
            </div>
        </form>
    </div>
</div>

</main>
</div>

<script>
const editRoomModal = document.getElementById('editRoomModal');
const editLocationId = document.getElementById('edit_location_id');
const editBuildingId = document.getElementById('edit_building_id');
const editLocationName = document.getElementById('edit_location_name');
const editRoomNumber = document.getElementById('edit_room_number');

function openEditRoomModal(id, buildingId, roomName, roomNumber) {
    editLocationId.value = id;
    editBuildingId.value = buildingId;
    editLocationName.value = roomName;
    editRoomNumber.value = roomNumber;
    editRoomModal.style.display = 'flex';
    setTimeout(() => editLocationName.focus(), 50);
}

function closeEditRoomModal() {
    editRoomModal.style.display = 'none';
}

// Modal ke bahar click karne par close ho jaye
editRoomModal.addEventListener('click', function (e) {
    if (e.target === editRoomModal) {
        closeEditRoomModal();
    }
});

// Escape key dabane par close ho jaye
document.addEventListener('keydown', function (e) {
    if (e.key === 'Escape' && editRoomModal.style.display === 'flex') {
        closeEditRoomModal();
    }
});
</script>

</body>
</html>
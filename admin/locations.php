<?php
require_once 'includes/auth.php';

$error = "";
$success = "";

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
        $location = trim($_POST['location_name'] ?? '');   // room ka naam

        if ($building_id <= 0 || $room_number === '' || $location === '') {
            $error = "Select a building and enter both room name and room number.";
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
                // '23505' = PostgreSQL ka "unique_violation" (Duplicate entry) error code
                if ($e->getCode() == '23505') {
                    $error = "Room number \"$room_number\" is already registered in this building. Duplicate rooms are not allowed.";
                } else {
                    $error = "Could not add room.";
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
        "SELECT l.room_number, l.location_name, b.building_name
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

            <!-- Room Name pehle, Room Number baad me (ek hi line me) -->
            <div class="form-row">
                <div>
                    <label for="location_name">Room Name</label>
                    <input type="text" id="location_name" name="location_name"
                           placeholder="e.g. Computer Lab"
                           autocomplete="off" required>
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
                        </tr>
                    <?php endforeach; ?>
                <?php else: ?>
                    <tr><td colspan="3" class="empty">No rooms added yet.</td></tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

</main>
</div>
</body>
</html>
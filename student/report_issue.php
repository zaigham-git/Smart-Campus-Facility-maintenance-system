<?php
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/../include/notify.php';
$message = "";
$error = "";

// Fixed Room Types (Exact match with Admin panel options)
$roomTypes = [
    'Class',
    'Lab',
    'Seminar Hall',
    'Auditorium',
    'Office',
    'Musical Room',
    'Studio',
    'Wahroom',
    'Kitchen'
];

// Fetch buildings and locations (PDO)
try {
    $sql = "SELECT l.id, l.building_id, l.room_number, l.location_name,
                   b.building_name
            FROM locations l
            JOIN buildings b ON l.building_id = b.id
            ORDER BY b.building_name, l.location_name, l.room_number";

    $locationsStmt = $conn->query($sql);
    $locations = $locationsStmt->fetchAll(PDO::FETCH_ASSOC);

    // Unique buildings for the first dropdown
    $buildings = [];
    foreach ($locations as $loc) {
        $bId = $loc['building_id'];
        if (!isset($buildings[$bId])) {
            $buildings[$bId] = $loc['building_name'];
        }
    }
} catch (PDOException $e) {
    die("Database error: " . $e->getMessage());
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $category = trim($_POST['category'] ?? '');
    $description = trim($_POST['description'] ?? '');
    $building_id = (int) ($_POST['building_id'] ?? 0);
    $room_type = trim($_POST['room_type'] ?? '');
    $location_id = (int) ($_POST['location_id'] ?? 0);
    $room = trim($_POST['room'] ?? '');

    $allowed_categories = [
        'Electrical', 'Plumbing', 'Furniture',
        'Cleaning', 'Other'
    ];

    if (
        !in_array($category, $allowed_categories, true) ||
        empty($description) ||
        $building_id <= 0 ||
        $room === ''
    ) {
        $error = "Please fill all required fields correctly.";
    } else {

        try {
            $selectedLoc = null;

            // Agar user ne exact suggestion click ki thi ya match ho raha hai
            if ($location_id > 0) {
                $check = $conn->prepare("SELECT id, room_number FROM locations WHERE id = ?");
                $check->execute([$location_id]);
                $selectedLoc = $check->fetch(PDO::FETCH_ASSOC);
            }

            // Agar manually type kiya hai to building + room_number match karne ki koshish karein
            if (!$selectedLoc) {
                $cleanRoom = preg_replace('/^room\s+/i', '', $room);
                $matchStmt = $conn->prepare(
                    "SELECT id, room_number FROM locations
                     WHERE building_id = ? AND LOWER(TRIM(room_number)) = LOWER(TRIM(?))
                     LIMIT 1"
                );
                $matchStmt->execute([$building_id, $cleanRoom]);
                $selectedLoc = $matchStmt->fetch(PDO::FETCH_ASSOC);
            }

            // Agar phir bhi naya room hai to usi building ki valid location_id use karein
            if (!$selectedLoc) {
                $fallback = $conn->prepare(
                    "SELECT id FROM locations WHERE building_id = ? ORDER BY id ASC LIMIT 1"
                );
                $fallback->execute([$building_id]);
                $selectedLoc = $fallback->fetch(PDO::FETCH_ASSOC);

                if (!$selectedLoc) {
                    $error = "Selected building has no locations configured yet.";
                } else {
                    $location_id = (int) $selectedLoc['id'];
                    if ($room_type !== '' && stripos($room, "($room_type)") === false) {
                        $room = $room . " ($room_type)";
                    }
                }
            } else {
                $location_id = (int) $selectedLoc['id'];
            }

            if (empty($error)) {
                $image_path = null;

                // Image upload (Vercel compatible - Base64 DB storage)
                if (
                    isset($_FILES['issue_image']) &&
                    $_FILES['issue_image']['error'] !== UPLOAD_ERR_NO_FILE
                ) {

                    if ($_FILES['issue_image']['error'] !== UPLOAD_ERR_OK) {
                        $error = "Image upload failed.";
                    } elseif ($_FILES['issue_image']['size'] > 3 * 1024 * 1024) {
                        $error = "Image size must be less than 3 MB.";
                    } else {

                        $tmp = $_FILES['issue_image']['tmp_name'];
                        $imageInfo = @getimagesize($tmp);

                        $allowed_types = [
                            'image/jpeg' => 'image/jpeg',
                            'image/png'  => 'image/png',
                            'image/webp' => 'image/webp'
                        ];

                        $mime = $imageInfo['mime'] ?? '';

                        if (!isset($allowed_types[$mime])) {
                            $error = "Only JPG, PNG and WEBP images are allowed.";
                        } else {
                            $imageData = @file_get_contents($tmp);
                            if ($imageData !== false) {
                                $image_path = 'data:' . $allowed_types[$mime] . ';base64,' . base64_encode($imageData);
                            } else {
                                $error = "Unable to read image.";
                            }
                        }
                    }
                }

                if (empty($error)) {

                    $sql = "INSERT INTO complaints
                            (student_id, category, description,
                             image_path, location_id, room)
                            VALUES (?, ?, ?, ?, ?, ?)";

                    $stmt = $conn->prepare($sql);

                    if ($stmt->execute([
                        $user_id,
                        $category,
                        $description,
                        $image_path,
                        $location_id,
                        $room
                    ])) {
                        $new_complaint_id = $conn->lastInsertId();
                        notifyAllAdmins(
                            $conn,
                            $new_complaint_id,
                            "New $category complaint (#$new_complaint_id) submitted by " . ($_SESSION['name'] ?? 'a student') . "."
                        );
                        header("Location: my_complaints.php?success=1");
                        exit;
                    } else {
                        $error = "Something went wrong. Please try again.";
                    }
                }
            }
        } catch (PDOException $e) {
            $error = "Database error: " . $e->getMessage();
        }
    }
}
?>

<?php include __DIR__ . '/includes/header.php'; ?>

<style>
.room-combobox {
    position: relative;
    width: 100%;
}
.room-suggestions {
    position: absolute;
    top: 100%;
    left: 0;
    right: 0;
    background: #ffffff;
    border: 1px solid #cbd5e1;
    border-top: none;
    border-radius: 0 0 8px 8px;
    max-height: 200px;
    overflow-y: auto;
    z-index: 1000;
    display: none;
    box-shadow: 0 6px 16px rgba(15, 23, 42, 0.08);
}
.room-suggestion-item {
    padding: 10px 14px;
    cursor: pointer;
    font-size: 14px;
    color: #1e293b;
    border-bottom: 1px solid #f1f5f9;
}
.room-suggestion-item:last-child {
    border-bottom: none;
}
.room-suggestion-item:hover {
    background: #f1f5f9;
    color: #4f46e5;
}
.room-suggestion-empty {
    padding: 10px 14px;
    font-size: 13px;
    color: #64748b;
    font-style: italic;
}
</style>

<div class="topbar">
    <div>
        <h2>Report New Issue</h2>
        <p>Submit a campus maintenance complaint.</p>
    </div>
</div>

<div class="content-card">

    <?php if ($error): ?>
        <p style="color:red; margin-bottom:15px;">
            <?php echo htmlspecialchars($error); ?>
        </p>
    <?php endif; ?>

    <form method="POST" enctype="multipart/form-data">

        <label>Issue Category *</label>
        <select name="category" required>
            <option value="">Select Category</option>
            <option value="Electrical">Electrical</option>
            <option value="Plumbing">Plumbing</option>
            <option value="Furniture">Furniture</option>
            <option value="Cleaning">Cleaning</option>
            <option value="Other">Other</option>
        </select>

        <label>Issue Description *</label>
        <textarea name="description" rows="5"
                  placeholder="Describe your issue..."
                  required></textarea>

        <label>Building *</label>
        <select id="buildingSelect" name="building_id" required>
            <option value="">-- Select Building --</option>
            <?php foreach ($buildings as $bId => $bName): ?>
                <option value="<?php echo $bId; ?>">
                    <?php echo htmlspecialchars($bName); ?>
                </option>
            <?php endforeach; ?>
        </select>

        <label>Room Type / Category *</label>
        <select id="typeSelect" name="room_type" required disabled>
            <option value="">-- Select Building First --</option>
        </select>

        <label>Room Number *</label>
        <div class="room-combobox">
            <input type="text"
                   id="roomInput"
                   name="room"
                   placeholder="-- Select Room Type First --"
                   autocomplete="off"
                   required
                   disabled>
            <input type="hidden" id="locationIdHidden" name="location_id" value="0">
            <div id="roomSuggestions" class="room-suggestions"></div>
        </div>

        <label>Upload Issue Image</label>
        <input type="file" name="issue_image"
               accept=".jpg,.jpeg,.png,.webp">

        <button type="submit" class="primary-btn">
            Submit Complaint
        </button>

    </form>

</div>

<script>
const locations = <?php echo json_encode($locations); ?>;
const roomTypes = <?php echo json_encode($roomTypes); ?>;

const buildingSel = document.getElementById('buildingSelect');
const typeSel = document.getElementById('typeSelect');
const roomInput = document.getElementById('roomInput');
const locIdHidden = document.getElementById('locationIdHidden');
const suggestionsBox = document.getElementById('roomSuggestions');

let currentFilteredRooms = [];

function renderSuggestions(query) {
    suggestionsBox.innerHTML = '';
    const q = (query || '').trim().toLowerCase();

    const matches = currentFilteredRooms.filter(l => {
        const label = ('room ' + l.room_number).toLowerCase();
        const num = String(l.room_number).toLowerCase();
        return q === '' || num.includes(q) || label.includes(q);
    });

    if (matches.length === 0) {
        const emptyDiv = document.createElement('div');
        emptyDiv.className = 'room-suggestion-empty';
        emptyDiv.textContent = q
            ? 'No matching room — your typed value "' + query.trim() + '" will be used.'
            : 'No rooms listed yet — type room number manually.';
        suggestionsBox.appendChild(emptyDiv);
    } else {
        matches.forEach(l => {
            const item = document.createElement('div');
            item.className = 'room-suggestion-item';
            item.textContent = 'Room ' + l.room_number;
            item.addEventListener('mousedown', function (e) {
                e.preventDefault();
                roomInput.value = l.room_number;
                locIdHidden.value = l.id;
                suggestionsBox.style.display = 'none';
            });
            suggestionsBox.appendChild(item);
        });
    }

    suggestionsBox.style.display = 'block';
}

buildingSel.addEventListener('change', function () {
    const bId = this.value;
    typeSel.innerHTML = '<option value="">-- Select Room Type --</option>';
    roomInput.value = '';
    roomInput.disabled = true;
    roomInput.placeholder = '-- Select Room Type First --';
    locIdHidden.value = '0';
    suggestionsBox.style.display = 'none';
    currentFilteredRooms = [];

    if (!bId) {
        typeSel.disabled = true;
        return;
    }

    roomTypes.forEach(t => {
        const opt = document.createElement('option');
        opt.value = t;
        opt.textContent = t;
        typeSel.appendChild(opt);
    });

    typeSel.disabled = false;
});

typeSel.addEventListener('change', function () {
    const bId = buildingSel.value;
    const type = this.value.trim().toLowerCase();
    roomInput.value = '';
    locIdHidden.value = '0';
    suggestionsBox.style.display = 'none';

    if (!type) {
        roomInput.disabled = true;
        roomInput.placeholder = '-- Select Room Type First --';
        currentFilteredRooms = [];
        return;
    }

    currentFilteredRooms = locations.filter(l => {
        const locType = (l.location_name || '').trim().toLowerCase();
        return String(l.building_id) === String(bId) && locType === type;
    });

    roomInput.disabled = false;
    roomInput.placeholder = currentFilteredRooms.length > 0
        ? 'Type or choose room number...'
        : 'Type room number manually...';
});

roomInput.addEventListener('focus', function () {
    if (!this.disabled) {
        renderSuggestions(this.value);
    }
});

roomInput.addEventListener('input', function () {
    locIdHidden.value = '0';
    renderSuggestions(this.value);
});

roomInput.addEventListener('blur', function () {
    setTimeout(() => {
        suggestionsBox.style.display = 'none';
    }, 150);
});
</script>

<?php include __DIR__ . '/includes/footer.php'; ?>
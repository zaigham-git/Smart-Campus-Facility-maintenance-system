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
    $location_id = (int) ($_POST['location_id'] ?? 0);
    $room = trim($_POST['room'] ?? '');

    $allowed_categories = [
        'Electrical', 'Plumbing', 'Furniture',
        'Cleaning', 'Other'
    ];

    if (
        !in_array($category, $allowed_categories, true) ||
        empty($description) ||
        $location_id <= 0
    ) {
        $error = "Please fill all required fields correctly.";
    } else {

        try {
            // Check selected location exists and auto-fetch room_number
            $check = $conn->prepare(
                "SELECT id, room_number FROM locations WHERE id = ?"
            );
            $check->execute([$location_id]);
            $selectedLoc = $check->fetch(PDO::FETCH_ASSOC);

            if (!$selectedLoc) {
                $error = "Invalid location selected.";
            } else {
                if ($room === '') {
                    $room = (string) ($selectedLoc['room_number'] ?? '');
                }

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
        <select id="buildingSelect" required>
            <option value="">-- Select Building --</option>
            <?php foreach ($buildings as $bId => $bName): ?>
                <option value="<?php echo $bId; ?>">
                    <?php echo htmlspecialchars($bName); ?>
                </option>
            <?php endforeach; ?>
        </select>

        <label>Room Type / Category *</label>
        <select id="typeSelect" required disabled>
            <option value="">-- Select Building First --</option>
        </select>

        <label>Room Number *</label>
        <select id="locationSelect" name="location_id" required disabled>
            <option value="">-- Select Room Type First --</option>
        </select>

        <!-- Hidden field auto-filled with selected room number -->
        <input type="hidden" name="room" id="roomHidden" value="">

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
const locSel = document.getElementById('locationSelect');
const roomHidden = document.getElementById('roomHidden');

buildingSel.addEventListener('change', function () {
    const bId = this.value;
    typeSel.innerHTML = '<option value="">-- Select Room Type --</option>';
    locSel.innerHTML = '<option value="">-- Select Room Type First --</option>';
    locSel.disabled = true;
    roomHidden.value = '';

    if (!bId) {
        typeSel.disabled = true;
        return;
    }

    // Hamesha exact Admin wali 9 Room Types show hongi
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
    locSel.innerHTML = '<option value="">-- Select Room --</option>';
    roomHidden.value = '';

    if (!type) {
        locSel.disabled = true;
        return;
    }

    const filtered = locations.filter(l => {
        const locType = (l.location_name || '').trim().toLowerCase();
        return String(l.building_id) === String(bId) && locType === type;
    });

    if (filtered.length === 0) {
        locSel.innerHTML = '<option value="">No rooms available for this type</option>';
        locSel.disabled = true;
        return;
    }

    filtered.forEach(l => {
        const opt = document.createElement('option');
        opt.value = l.id;
        opt.textContent = 'Room ' + l.room_number;
        opt.dataset.room = l.room_number;
        locSel.appendChild(opt);
    });

    locSel.disabled = false;
});

locSel.addEventListener('change', function () {
    const selectedOpt = this.options[this.selectedIndex];
    roomHidden.value = selectedOpt && selectedOpt.dataset.room ? selectedOpt.dataset.room : '';
});
</script>

<?php include __DIR__ . '/includes/footer.php'; ?>
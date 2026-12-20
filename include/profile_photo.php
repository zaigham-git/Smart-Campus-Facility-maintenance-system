<?php
/*
- ============================================================
-  PROFILE PHOTO HELPER (Vercel Compatible - Base64 DB Storage)
-  Teeno panels (Admin, Student, Maintenance) ki profile photo
-  upload / remove ka kaam isi ek file me hota hai.
- ============================================================
 */

// Ziada se ziada photo size: 2 MB
define('PROFILE_MAX_SIZE', 2 * 1024 * 1024);


/*
- Database wali value ko <img src> ke liye URL banata hai.
- Agar value Base64 data URI hai to direct return karta hai,
- warna purani path ke aage "../" laga deta hai.
 */
function profile_photo_url($path)
{
    if (!$path) {
        return '';
    }

    if (strpos($path, 'data:image/') === 0) {
        return $path;
    }

    return '../' . $path;
}


/*
- Purani photo ko safely ignore karta hai (Vercel read-only disk par unlink() nahi chalta).
 */
function delete_profile_photo_file($path)
{
    return;
}


/*
- Nayi photo ko Base64 bana kar seedha database me save karta hai.
- Return: ['ok' => true/false, 'message' => '...', 'path' => naya data URI ya purana]
 */
function upload_profile_photo($conn, $user_id, $file, $old_path)
{
    // 1. Kya file aayi bhi hai?
    if (!isset($file) || $file['error'] === UPLOAD_ERR_NO_FILE) {
        return ['ok' => false, 'message' => 'Please choose a photo first.', 'path' => $old_path];
    }

    if ($file['error'] !== UPLOAD_ERR_OK) {
        return ['ok' => false, 'message' => 'Photo upload failed. Please try again.', 'path' => $old_path];
    }

    // 2. Size check
    if ($file['size'] > PROFILE_MAX_SIZE) {
        return ['ok' => false, 'message' => 'Photo must be smaller than 2 MB.', 'path' => $old_path];
    }

    // 3. Kya yeh waqai image hai?
    $info = @getimagesize($file['tmp_name']);

    $allowed = [
        IMAGETYPE_JPEG => 'image/jpeg',
        IMAGETYPE_PNG  => 'image/png',
        IMAGETYPE_WEBP => 'image/webp'
    ];

    if ($info === false || !isset($allowed[$info[2]])) {
        return ['ok' => false, 'message' => 'Only JPG, PNG or WEBP images are allowed.', 'path' => $old_path];
    }

    // 4. Image ko Base64 Data URI me convert karo
    $imageData = @file_get_contents($file['tmp_name']);
    if ($imageData === false) {
        return ['ok' => false, 'message' => 'Could not read the uploaded photo.', 'path' => $old_path];
    }

    $base64Uri = 'data:' . $allowed[$info[2]] . ';base64,' . base64_encode($imageData);

    // 5. Database me save karo (PDO)
    try {
        $stmt = $conn->prepare("UPDATE users SET profile_image = ? WHERE id = ?");
        $saved = $stmt->execute([$base64Uri, $user_id]);
    } catch (PDOException $e) {
        return ['ok' => false, 'message' => 'Database error: ' . $e->getMessage(), 'path' => $old_path];
    }

    if (!$saved) {
        return ['ok' => false, 'message' => 'Could not save the photo.', 'path' => $old_path];
    }

    // 6. Session update karo
    $_SESSION['profile_image'] = $base64Uri;

    return ['ok' => true, 'message' => 'Profile photo updated successfully!', 'path' => $base64Uri];
}


/*
- Photo hata deta hai (database se).
 */
function remove_profile_photo($conn, $user_id, $old_path)
{
    try {
        $stmt = $conn->prepare("UPDATE users SET profile_image = NULL WHERE id = ?");
        $stmt->execute([$user_id]);
    } catch (PDOException $e) {
        return ['ok' => false, 'message' => 'Could not remove photo from database.', 'path' => $old_path];
    }

    unset($_SESSION['profile_image']);

    return ['ok' => true, 'message' => 'Profile photo removed.', 'path' => null];
}
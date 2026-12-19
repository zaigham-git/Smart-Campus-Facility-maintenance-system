<?php
/*
- ============================================================
-  PROFILE PHOTO HELPER
-  Teeno panels (Admin, Student, Maintenance) ki profile photo
-  upload / remove ka kaam isi ek file me hota hai.
- ============================================================
 *
-  Photo kahan save hoti hai:  project/uploads/profiles/
-  Database me kya save hota hai:  "uploads/profiles/user_5_ab12cd.jpg"
 */

// Disk par folder ka poora rasta (is file se ek folder upar = project root)
define('PROFILE_UPLOAD_DIR', __DIR__ . '/../uploads/profiles/');

// Ziada se ziada photo size: 2 MB
define('PROFILE_MAX_SIZE', 2 * 1024 * 1024);


/*
- Database wale path ko <img src> ke liye URL banata hai.
- Saare profile pages ek folder andar hain (admin/, student/, Maintenance/)
- is liye aage "../" lagta hai.
 */
function profile_photo_url($path)
{
    return $path ? '../' . $path : '';
}


/*
- Purani photo disk se delete karta hai.
- basename() sirf file ka naam rakhta hai, taa ke koi "../" wala
- ghalat path de kar kisi aur file ko delete na kar sake.
 */
function delete_profile_photo_file($path)
{
    if (!$path) {
        return;
    }

    $file = PROFILE_UPLOAD_DIR . basename($path);

    if (is_file($file)) {
        unlink($file);
    }
}


/*
- Nayi photo upload karta hai.
- Return: ['ok' => true/false, 'message' => '...', 'path' => naya path ya purana]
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

    // 3. Kya yeh waqai image hai? (sirf extension par bharosa nahi karte)
    $info = @getimagesize($file['tmp_name']);

    $allowed = [
        IMAGETYPE_JPEG => 'jpg',
        IMAGETYPE_PNG  => 'png',
        IMAGETYPE_WEBP => 'webp'
    ];

    if ($info === false || !isset($allowed[$info[2]])) {
        return ['ok' => false, 'message' => 'Only JPG, PNG or WEBP images are allowed.', 'path' => $old_path];
    }

    // 4. Folder na ho to bana do
    if (!is_dir(PROFILE_UPLOAD_DIR)) {
        if (!@mkdir(PROFILE_UPLOAD_DIR, 0755, true)) {
            return ['ok' => false, 'message' => 'Could not create upload directory.', 'path' => $old_path];
        }
    }

    // 5. Naya random naam (user ka asli file naam use nahi karte)
    $new_name = 'user_' . $user_id . '_' . bin2hex(random_bytes(6)) . '.' . $allowed[$info[2]];
    $new_path = 'uploads/profiles/' . $new_name;

    if (!@move_uploaded_file($file['tmp_name'], PROFILE_UPLOAD_DIR . $new_name)) {
        return ['ok' => false, 'message' => 'Could not save the photo.', 'path' => $old_path];
    }

    // 6. Database me naya path save karo (PDO)
    try {
        $stmt = $conn->prepare("UPDATE users SET profile_image = ? WHERE id = ?");
        $saved = $stmt->execute([$new_path, $user_id]);
    } catch (PDOException $e) {
        $saved = false;
    }

    if (!$saved) {
        delete_profile_photo_file($new_path);
        return ['ok' => false, 'message' => 'Could not save the photo.', 'path' => $old_path];
    }

    // 7. Purani photo delete karo aur session update karo
    delete_profile_photo_file($old_path);
    $_SESSION['profile_image'] = $new_path;

    return ['ok' => true, 'message' => 'Profile photo updated successfully!', 'path' => $new_path];
}


/*
- Photo hata deta hai (database se bhi, disk se bhi).
 */
function remove_profile_photo($conn, $user_id, $old_path)
{
    try {
        $stmt = $conn->prepare("UPDATE users SET profile_image = NULL WHERE id = ?");
        $stmt->execute([$user_id]);
    } catch (PDOException $e) {
        return ['ok' => false, 'message' => 'Could not remove photo from database.', 'path' => $old_path];
    }

    delete_profile_photo_file($old_path);
    unset($_SESSION['profile_image']);

    return ['ok' => true, 'message' => 'Profile photo removed.', 'path' => null];
}
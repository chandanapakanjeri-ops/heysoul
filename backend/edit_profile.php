<?php
// =============================================
// edit_profile.php — Two purposes:
// 1. GET request  → returns current user data
// 2. POST request → saves updated user data
// =============================================

error_reporting(E_ALL);
ini_set('display_errors', 1);

require_once __DIR__ . '/session_config.php';
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: ' . (isset($_SERVER['HTTP_ORIGIN']) ? $_SERVER['HTTP_ORIGIN'] : '*'));
header('Access-Control-Allow-Credentials: true');

// Database connection
$conn = mysqli_connect('localhost', 'root', '', 'soulconnect');
if (!$conn) {
    echo json_encode(['success' => false, 'message' => 'DB error: ' . mysqli_connect_error()]);
    exit();
}

// Must be logged in
if (!isset($_SESSION['user_id'])) {
    echo json_encode(['success' => false, 'message' => 'Not logged in.', 'redirect' => '/heysoul/frontend/login.html']);
    exit();
}

$user_id = $_SESSION['user_id'];

// =============================================
// GET REQUEST — fetch current profile data
// Called when edit page first loads
// =============================================
if ($_SERVER['REQUEST_METHOD'] === 'GET') {

    $stmt = mysqli_prepare($conn,
        "SELECT first_name, last_name, email, mobile, dob, gender,
                profile_pic, religion, caste, education, occupation,
                state, city, about_me
         FROM users WHERE id = ?"
    );
    mysqli_stmt_bind_param($stmt, "i", $user_id);
    mysqli_stmt_execute($stmt);
    $result = mysqli_stmt_get_result($stmt);
    $user   = mysqli_fetch_assoc($result);
    mysqli_stmt_close($stmt);

    if (!$user) {
        echo json_encode(['success' => false, 'message' => 'User not found.']);
        exit();
    }

    // Build profile pic URL
    $pic_url = '';
    if ($user['profile_pic']) {
        $pic_url = '/heysoul/uploads/profile_pics/' . $user['profile_pic'];
    }

    echo json_encode([
        'success' => true,
        'user'    => [
            'first_name'  => $user['first_name'],
            'last_name'   => $user['last_name'],
            'email'       => $user['email'],
            'mobile'      => $user['mobile'],
            'dob'         => $user['dob'],
            'gender'      => $user['gender'],
            'religion'    => $user['religion']   ?? '',
            'caste'       => $user['caste']      ?? '',
            'education'   => $user['education']  ?? '',
            'occupation'  => $user['occupation'] ?? '',
            'state'       => $user['state']      ?? '',
            'city'        => $user['city']       ?? '',
            'about_me'    => $user['about_me']   ?? '',
            'profile_pic' => $pic_url,
        ]
    ]);
    exit();
}

// =============================================
// POST REQUEST — save updated profile data
// =============================================
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    // Helper to clean input
    function sanitize($v) { return htmlspecialchars(trim($v)); }

    $first_name  = sanitize($_POST['first_name']  ?? '');
    $last_name   = sanitize($_POST['last_name']   ?? '');
    $mobile      = sanitize($_POST['mobile']      ?? '');
    $dob         = sanitize($_POST['dob']         ?? '');
    $gender      = sanitize($_POST['gender']      ?? '');
    $religion    = sanitize($_POST['religion']    ?? '');
    $caste       = sanitize($_POST['caste']       ?? '');
    $education   = sanitize($_POST['education']   ?? '');
    $occupation  = sanitize($_POST['occupation']  ?? '');
    $state       = sanitize($_POST['state']       ?? '');
    $city        = sanitize($_POST['city']        ?? '');
    $about_me    = sanitize($_POST['about_me']    ?? '');
    $new_password= $_POST['new_password']         ?? '';

    // Basic validation
    if (!$first_name || !$last_name || !$mobile || !$dob || !$gender) {
        echo json_encode(['success' => false, 'message' => 'Name, mobile, DOB and gender are required.']);
        exit();
    }

    if (!preg_match('/^[0-9]{10}$/', $mobile)) {
        echo json_encode(['success' => false, 'message' => 'Mobile must be exactly 10 digits.']);
        exit();
    }

    // ---- Handle profile picture update ----
    // First get current pic name so we don't lose it
    $pic_stmt = mysqli_prepare($conn, "SELECT profile_pic FROM users WHERE id = ?");
    mysqli_stmt_bind_param($pic_stmt, "i", $user_id);
    mysqli_stmt_execute($pic_stmt);
    $pic_result      = mysqli_stmt_get_result($pic_stmt);
    $current_user    = mysqli_fetch_assoc($pic_result);
    $profile_pic_name = $current_user['profile_pic']; // keep existing pic by default
    mysqli_stmt_close($pic_stmt);

    // Check if a NEW picture was uploaded
    if (isset($_FILES['profile_pic']) && $_FILES['profile_pic']['error'] === UPLOAD_ERR_OK) {

        $ext           = strtolower(pathinfo($_FILES['profile_pic']['name'], PATHINFO_EXTENSION));
        $allowed       = ['jpg', 'jpeg', 'png', 'gif', 'webp'];

        if (!in_array($ext, $allowed)) {
            echo json_encode(['success' => false, 'message' => 'Only JPG, PNG, GIF, WEBP allowed.']);
            exit();
        }

        if ($_FILES['profile_pic']['size'] > 10 * 1024 * 1024) {
            echo json_encode(['success' => false, 'message' => 'Image must be under 2MB.']);
            exit();
        }

        $upload_dir = $_SERVER['DOCUMENT_ROOT'] . '/heysoul/uploads/profile_pics/';

        if (!is_dir($upload_dir)) {
            mkdir($upload_dir, 0755, true);
        }

        if (!is_writable($upload_dir)) {
            echo json_encode(['success' => false, 'message' => 'Upload folder not writable. Run: sudo chmod 777 /opt/lampp/htdocs/heysoul/uploads/']);
            exit();
        }

        // Delete old picture file if it exists
        if ($profile_pic_name && file_exists($upload_dir . $profile_pic_name)) {
            unlink($upload_dir . $profile_pic_name);
        }

        // Save new picture with unique name
        $profile_pic_name = uniqid('pic_', true) . '.' . $ext;

        if (!move_uploaded_file($_FILES['profile_pic']['tmp_name'], $upload_dir . $profile_pic_name)) {
            echo json_encode(['success' => false, 'message' => 'Failed to save new image.']);
            exit();
        }
    }

    // ---- Build SQL based on whether password is being changed ----
    if (!empty($new_password)) {

        // Validate new password length
        if (strlen($new_password) < 6) {
            echo json_encode(['success' => false, 'message' => 'New password must be at least 6 characters.']);
            exit();
        }

        $hashed = password_hash($new_password, PASSWORD_DEFAULT);

        // Update WITH new password
        $stmt = mysqli_prepare($conn,
            "UPDATE users SET
                first_name=?, last_name=?, mobile=?, dob=?, gender=?,
                profile_pic=?, religion=?, caste=?, education=?,
                occupation=?, state=?, city=?, about_me=?, password=?
             WHERE id=?"
        );
        mysqli_stmt_bind_param($stmt, "ssssssssssssssi",
            $first_name, $last_name, $mobile, $dob, $gender,
            $profile_pic_name, $religion, $caste, $education,
            $occupation, $state, $city, $about_me, $hashed,
            $user_id
        );

    } else {

        // Update WITHOUT changing password
        $stmt = mysqli_prepare($conn,
            "UPDATE users SET
                first_name=?, last_name=?, mobile=?, dob=?, gender=?,
                profile_pic=?, religion=?, caste=?, education=?,
                occupation=?, state=?, city=?, about_me=?
             WHERE id=?"
        );
        mysqli_stmt_bind_param($stmt, "sssssssssssssi",
            $first_name, $last_name, $mobile, $dob, $gender,
            $profile_pic_name, $religion, $caste, $education,
            $occupation, $state, $city, $about_me,
            $user_id
        );
    }

    if (mysqli_stmt_execute($stmt)) {
        // Update session name in case it changed
        $_SESSION['user_name'] = $first_name . ' ' . $last_name;

        echo json_encode([
            'success' => true,
            'message' => '✅ Profile updated successfully!',
            'redirect'=> '/heysoul/frontend/dashboard.html'
        ]);
    } else {
        echo json_encode([
            'success' => false,
            'message' => 'Update failed: ' . mysqli_error($conn)
        ]);
    }

    mysqli_stmt_close($stmt);
    mysqli_close($conn);
    exit();
}

// If neither GET nor POST
echo json_encode(['success' => false, 'message' => 'Invalid request method.']);
?>

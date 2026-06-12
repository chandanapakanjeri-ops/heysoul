<?php
// Turn on errors so we can see problems clearly
error_reporting(E_ALL);
ini_set('display_errors', 1);

require_once __DIR__ . '/session_config.php';
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: ' . (isset($_SERVER['HTTP_ORIGIN']) ? $_SERVER['HTTP_ORIGIN'] : '*'));
header('Access-Control-Allow-Credentials: true');

// Direct DB connection (no separate file needed)
$conn = mysqli_connect('localhost', 'root', '', 'soulconnect');

if (!$conn) {
    echo json_encode([
        'success' => false,
        'message' => 'DB connection failed: ' . mysqli_connect_error()
    ]);
    exit();
}

// Only allow POST
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['success' => false, 'message' => 'Invalid request.']);
    exit();
}

// =============================================
// Read all form inputs
// =============================================
function sanitize($value) {
    return htmlspecialchars(trim($value));
}

$first_name  = sanitize($_POST['first_name']  ?? '');
$last_name   = sanitize($_POST['last_name']   ?? '');
$email       = sanitize($_POST['email']       ?? '');
$mobile      = sanitize($_POST['mobile']      ?? '');
$password    = $_POST['password']             ?? '';
$dob         = sanitize($_POST['dob']         ?? '');
$gender      = sanitize($_POST['gender']      ?? '');
$religion    = sanitize($_POST['religion']    ?? '');
$caste       = sanitize($_POST['caste']       ?? '');
$education   = sanitize($_POST['education']   ?? '');
$occupation  = sanitize($_POST['occupation']  ?? '');
$state       = sanitize($_POST['state']       ?? '');
$city        = sanitize($_POST['city']        ?? '');
$about_me    = sanitize($_POST['about_me']    ?? '');

// =============================================
// Validate required fields
// =============================================
if (!$first_name || !$last_name || !$email || !$mobile ||
    !$password   || !$dob       || !$gender) {
    echo json_encode(['success' => false, 'message' => 'All basic fields are required.']);
    exit();
}

if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
    echo json_encode(['success' => false, 'message' => 'Please enter a valid email address.']);
    exit();
}

if (!preg_match('/^[0-9]{10}$/', $mobile)) {
    echo json_encode(['success' => false, 'message' => 'Mobile number must be exactly 10 digits.']);
    exit();
}

if (strlen($password) < 6) {
    echo json_encode(['success' => false, 'message' => 'Password must be at least 6 characters.']);
    exit();
}

// =============================================
// Check if email already exists
// =============================================
$check = mysqli_prepare($conn, "SELECT id FROM users WHERE email = ?");
mysqli_stmt_bind_param($check, "s", $email);
mysqli_stmt_execute($check);
mysqli_stmt_store_result($check);

if (mysqli_stmt_num_rows($check) > 0) {
    echo json_encode(['success' => false, 'message' => 'This email is already registered. Please login.']);
    exit();
}
mysqli_stmt_close($check);

// =============================================
// Handle Profile Picture Upload
// =============================================
$profile_pic_name = NULL;

if (isset($_FILES['profile_pic']) && $_FILES['profile_pic']['error'] === UPLOAD_ERR_OK) {

    $original_name = $_FILES['profile_pic']['name'];
    $extension     = strtolower(pathinfo($original_name, PATHINFO_EXTENSION));
    $allowed_types = ['jpg', 'jpeg', 'png', 'gif', 'webp'];

    if (!in_array($extension, $allowed_types)) {
        echo json_encode(['success' => false, 'message' => 'Only JPG, PNG, GIF, WEBP images allowed.']);
        exit();
    }

    if ($_FILES['profile_pic']['size'] > 20 * 1024 * 1024) {
        echo json_encode(['success' => false, 'message' => 'Image must be less than 10MB.']);
        exit();
    }

    // =============================================
    // USE ABSOLUTE PATH — this always works in XAMPP
    // DOCUMENT_ROOT = C:/xampp/htdocs
    // So full path = C:/xampp/htdocs/heysoul/uploads/profile_pics/
    // =============================================
    $upload_dir = $_SERVER['DOCUMENT_ROOT'] . '/heysoul/uploads/profile_pics/';

    // Create folder if it doesn't exist
    if (!is_dir($upload_dir)) {
        // true = create nested folders, 0755 = read/write permissions
        mkdir($upload_dir, 0755, true);
    }

    // Check if folder is writable
    if (!is_writable($upload_dir)) {
        echo json_encode([
            'success' => false,
            'message' => 'Upload folder is not writable. Path: ' . $upload_dir
        ]);
        exit();
    }

    // Create unique filename to avoid overwriting
    $profile_pic_name = uniqid('pic_', true) . '.' . $extension;

    // Move uploaded file to our folder
    if (!move_uploaded_file($_FILES['profile_pic']['tmp_name'], $upload_dir . $profile_pic_name)) {
        echo json_encode(['success' => false, 'message' => 'Failed to save image. Please try again.']);
        exit();
    }

} else if (isset($_FILES['profile_pic']) && $_FILES['profile_pic']['error'] !== UPLOAD_ERR_NO_FILE) {
    // There was an upload error — tell us what it was
    $upload_errors = [
        1 => 'File too large (server limit)',
        2 => 'File too large (form limit)',
        3 => 'File only partially uploaded',
        4 => 'No file uploaded',
        6 => 'Missing temp folder',
        7 => 'Failed to write to disk',
        8 => 'Upload stopped by extension'
    ];
    $err_code = $_FILES['profile_pic']['error'];
    echo json_encode([
        'success' => false,
        'message' => 'Upload error: ' . ($upload_errors[$err_code] ?? 'Unknown error code ' . $err_code)
    ]);
    exit();
}

// =============================================
// Hash password — never save plain text!
// =============================================
$hashed_password = password_hash($password, PASSWORD_DEFAULT);

// =============================================
// Insert into database
// =============================================
$sql = "INSERT INTO users
    (first_name, last_name, email, mobile, password, dob, gender,
     profile_pic, religion, caste, education, occupation, state, city, about_me)
    VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)";

$stmt = mysqli_prepare($conn, $sql);
mysqli_stmt_bind_param($stmt, "sssssssssssssss",
    $first_name, $last_name, $email, $mobile, $hashed_password,
    $dob, $gender, $profile_pic_name,
    $religion, $caste, $education, $occupation, $state, $city, $about_me
);

if (mysqli_stmt_execute($stmt)) {
    $new_user_id = mysqli_insert_id($conn);

    $_SESSION['user_id']   = $new_user_id;
    $_SESSION['user_name'] = $first_name . ' ' . $last_name;

    echo json_encode([
        'success'   => true,
        'message'   => 'Registration successful! Welcome to Soulconnect.',
        'user_id'   => $new_user_id,
        'user_name' => $first_name . ' ' . $last_name,
        'redirect'  => '/heysoul/frontend/search.html'
    ]);
} else {
    echo json_encode([
        'success' => false,
        'message' => 'Registration failed: ' . mysqli_error($conn)
    ]);
}

mysqli_stmt_close($stmt);
mysqli_close($conn);
?>

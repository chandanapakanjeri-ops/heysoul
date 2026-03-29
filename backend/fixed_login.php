<?php
// Turn on error reporting so we can see what's wrong
error_reporting(E_ALL);
ini_set('display_errors', 1);

// Allow requests from frontend pages
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: POST');

session_start();

// Connect to database directly here (no separate file needed for now)
$conn = mysqli_connect('localhost', 'root', '', 'soulconnect');

// If database connection fails, tell us why
if (!$conn) {
    echo json_encode([
        'success' => false,
        'message' => 'DB connection failed: ' . mysqli_connect_error()
    ]);
    exit();
}

// Only allow POST requests
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['success' => false, 'message' => 'Invalid request.']);
    exit();
}

// Read inputs
$email    = trim($_POST['email']    ?? '');
$password = trim($_POST['password'] ?? '');

// Check fields are not empty
if (!$email || !$password) {
    echo json_encode(['success' => false, 'message' => 'Please enter both email and password.']);
    exit();
}

// Find user by email
$stmt = mysqli_prepare($conn, "SELECT id, first_name, last_name, password FROM users WHERE email = ?");
mysqli_stmt_bind_param($stmt, "s", $email);
mysqli_stmt_execute($stmt);
$result = mysqli_stmt_get_result($stmt);
$user   = mysqli_fetch_assoc($result);
mysqli_stmt_close($stmt);

// No user found
if (!$user) {
    echo json_encode(['success' => false, 'message' => 'No account found with this email. Please register first.']);
    exit();
}

// Wrong password
if (!password_verify($password, $user['password'])) {
    echo json_encode(['success' => false, 'message' => 'Incorrect password. Please try again.']);
    exit();
}

// Login success — save session
$_SESSION['user_id']   = $user['id'];
$_SESSION['user_name'] = $user['first_name'] . ' ' . $user['last_name'];
$_SESSION['logged_in'] = true;

echo json_encode([
    'success'   => true,
    'message'   => 'Login successful! Welcome back, ' . $user['first_name'] . '!',
    'user_name' => $user['first_name'] . ' ' . $user['last_name'],
    'redirect'  => '../frontend/search.html'
]);

mysqli_close($conn);
?>

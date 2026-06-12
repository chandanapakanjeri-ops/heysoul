<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);

require_once __DIR__ . '/session_config.php';
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: ' . (isset($_SERVER['HTTP_ORIGIN']) ? $_SERVER['HTTP_ORIGIN'] : '*'));
header('Access-Control-Allow-Credentials: true');
header('Access-Control-Allow-Methods: POST');

$conn = mysqli_connect('localhost', 'root', '', 'soulconnect');

if (!$conn) {
    echo json_encode(['success' => false, 'message' => 'DB connection failed: ' . mysqli_connect_error()]);
    exit();
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['success' => false, 'message' => 'Invalid request.']);
    exit();
}

$email    = trim($_POST['email']    ?? '');
$password = trim($_POST['password'] ?? '');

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

if (!$user) {
    echo json_encode(['success' => false, 'message' => 'No account found with this email. Please register first.']);
    exit();
}

if (!password_verify($password, $user['password'])) {
    echo json_encode(['success' => false, 'message' => 'Incorrect password. Please try again.']);
    exit();
}

// Save session
$_SESSION['user_id']   = $user['id'];
$_SESSION['user_name'] = $user['first_name'] . ' ' . $user['last_name'];
$_SESSION['logged_in'] = true;

// ---- Redirect to DASHBOARD after login ----
echo json_encode([
    'success'   => true,
    'message'   => 'Login successful! Welcome back, ' . $user['first_name'] . '!',
    'user_name' => $user['first_name'] . ' ' . $user['last_name'],
    'redirect'  => '/heysoul/frontend/dashboard.html'   // ← goes to dashboard now
]);

mysqli_close($conn);
?>

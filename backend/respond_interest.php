<?php
// =============================================
// respond_interest.php
// Called when user clicks Accept or Reject
// Updates the status in interests table
// =============================================

error_reporting(E_ALL);
ini_set('display_errors', 1);

require_once __DIR__ . '/session_config.php';
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: ' . (isset($_SERVER['HTTP_ORIGIN']) ? $_SERVER['HTTP_ORIGIN'] : '*'));
header('Access-Control-Allow-Credentials: true');

// Must be logged in
if (!isset($_SESSION['user_id'])) {
    echo json_encode(['success' => false, 'message' => 'Please login first.']);
    exit();
}

// Only POST allowed
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['success' => false, 'message' => 'Invalid request.']);
    exit();
}

$conn = mysqli_connect('localhost', 'root', '', 'soulconnect');
if (!$conn) {
    echo json_encode(['success' => false, 'message' => 'DB error: ' . mysqli_connect_error()]);
    exit();
}

$receiver_id = $_SESSION['user_id'];                  // logged in user = receiver
$sender_id   = intval($_POST['sender_id']   ?? 0);    // who sent the interest
$action      = trim($_POST['action']        ?? '');   // 'accepted' or 'rejected'

// Validate inputs
if ($sender_id <= 0) {
    echo json_encode(['success' => false, 'message' => 'Invalid sender.']);
    exit();
}

if ($action !== 'accepted' && $action !== 'rejected') {
    echo json_encode(['success' => false, 'message' => 'Invalid action. Must be accepted or rejected.']);
    exit();
}

// =============================================
// Update the status in interests table
// Only update if:
//   - sender_id matches who sent it
//   - receiver_id matches logged in user
//   - current status is 'pending' (can't change already decided ones)
// =============================================
$stmt = mysqli_prepare($conn,
    "UPDATE interests
     SET status = ?
     WHERE sender_id = ?
     AND receiver_id = ?
     AND status = 'pending'"
);
mysqli_stmt_bind_param($stmt, "sii", $action, $sender_id, $receiver_id);
mysqli_stmt_execute($stmt);

$rows_updated = mysqli_stmt_affected_rows($stmt);
mysqli_stmt_close($stmt);
mysqli_close($conn);

if ($rows_updated > 0) {
    // Send back a nice message based on action
    $msg = ($action === 'accepted')
        ? '✅ You accepted this interest!'
        : '❌ You rejected this interest.';

    echo json_encode([
        'success' => true,
        'message' => $msg,
        'action'  => $action
    ]);
} else {
    echo json_encode([
        'success' => false,
        'message' => 'Could not update. Interest may have already been responded to.'
    ]);
}
?>

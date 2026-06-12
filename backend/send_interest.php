<?php
// =============================================
// send_interest.php — Records Interest Between Users
//
// When a user clicks "Send Interest" on a profile card,
// this script saves that action in the 'interests' table.
// =============================================

require_once __DIR__ . '/session_config.php';

header('Content-Type: application/json');
header('Access-Control-Allow-Origin: ' . (isset($_SERVER['HTTP_ORIGIN']) ? $_SERVER['HTTP_ORIGIN'] : '*'));
header('Access-Control-Allow-Credentials: true');
require_once '../config/db.php';

// Only logged-in users can send interest
if (!isset($_SESSION['user_id'])) {
    respondJSON(false, "Please login to send interest.");
}

// Only accept POST requests
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    respondJSON(false, "Invalid request.");
}

// ---- Read inputs ----
$sender_id   = $_SESSION['user_id'];              // current logged-in user
$receiver_id = intval($_POST['receiver_id'] ?? 0); // profile they clicked on

// Validate receiver ID
if ($receiver_id <= 0) {
    respondJSON(false, "Invalid profile selected.");
}

// Can't send interest to yourself
if ($sender_id === $receiver_id) {
    respondJSON(false, "You cannot send interest to yourself!");
}

// =============================================
// Insert into interests table
// INSERT IGNORE means: if this pair already exists
// (unique key), just ignore the duplicate instead
// of throwing an error.
// =============================================
$stmt = mysqli_prepare($conn,
    "INSERT IGNORE INTO interests (sender_id, receiver_id) VALUES (?, ?)"
);
mysqli_stmt_bind_param($stmt, "ii", $sender_id, $receiver_id); // "ii" = two integers
mysqli_stmt_execute($stmt);

// mysqli_stmt_affected_rows tells us if a row was actually inserted
// 0 means the interest was already sent before (duplicate)
$rows_affected = mysqli_stmt_affected_rows($stmt);

mysqli_stmt_close($stmt);
mysqli_close($conn);

if ($rows_affected > 0) {
    respondJSON(true, "💌 Interest sent successfully!");
} else {
    respondJSON(false, "You have already sent interest to this profile.");
}

// ---- Helper ----
function respondJSON($success, $message, $extra = []) {
    header('Content-Type: application/json');
    echo json_encode(array_merge(['success' => $success, 'message' => $message], $extra));
    exit();
}
?>

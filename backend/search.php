<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);

require_once __DIR__ . '/session_config.php';
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: ' . (isset($_SERVER['HTTP_ORIGIN']) ? $_SERVER['HTTP_ORIGIN'] : '*'));
header('Access-Control-Allow-Credentials: true');

// Direct DB connection
$conn = mysqli_connect('localhost', 'root', '', 'soulconnect');

if (!$conn) {
    echo json_encode(['success' => false, 'message' => 'DB error: ' . mysqli_connect_error()]);
    exit();
}

// Only allow GET requests
if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    echo json_encode(['success' => false, 'message' => 'Invalid request.']);
    exit();
}

// Release session lock immediately — search only reads session, never writes.
// Without this, concurrent requests (e.g. dashboard + search) can block each other.
session_write_close();

// =============================================
// Read ALL filter values from URL
// =============================================
$gender    = trim($_GET['gender']    ?? '');
$age_min   = intval($_GET['age_min'] ?? 0);
$age_max   = intval($_GET['age_max'] ?? 0);
$religion  = trim($_GET['religion']  ?? '');
$education = trim($_GET['education'] ?? '');
$state     = trim($_GET['state']     ?? '');
$caste     = trim($_GET['caste']     ?? '');
$name      = trim($_GET['name']      ?? '');

// =============================================
// Build SQL query dynamically
// =============================================
$sql         = "SELECT id, first_name, last_name, dob, gender,
                       profile_pic, religion, caste, education,
                       occupation, state, city
                FROM users
                WHERE 1=1";

$params      = [];
$param_types = "";

// ---- Gender filter ----
if ($gender !== '') {
    $sql          .= " AND gender = ?";
    $params[]      = $gender;
    $param_types  .= "s";
}

// ---- Age filter ----
if ($age_min > 0) {
    $sql          .= " AND TIMESTAMPDIFF(YEAR, dob, CURDATE()) >= ?";
    $params[]      = $age_min;
    $param_types  .= "i";
}
if ($age_max > 0 && $age_max < 100) {
    $sql          .= " AND TIMESTAMPDIFF(YEAR, dob, CURDATE()) <= ?";
    $params[]      = $age_max;
    $param_types  .= "i";
}

// ---- Religion filter ----
if ($religion !== '') {
    $sql          .= " AND religion = ?";
    $params[]      = $religion;
    $param_types  .= "s";
}

// ---- Education filter ----
if ($education !== '') {
    $sql          .= " AND education = ?";
    $params[]      = $education;
    $param_types  .= "s";
}

// ---- State filter ----
if ($state !== '') {
    $sql          .= " AND state = ?";
    $params[]      = $state;
    $param_types  .= "s";
}

// ---- Caste filter ----
// LIKE with % means partial match
// e.g. searching "brahmin" will match "Brahmin Iyer", "Brahmin Smartha" etc.
// strtolower not needed — MySQL LIKE is case-insensitive by default
if ($caste !== '') {
    $caste_like    = '%' . $caste . '%';
    $sql          .= " AND caste LIKE ?";
    $params[]      = $caste_like;
    $param_types  .= "s";
}

// ---- Name filter ----
// Searches first_name, last_name, and full name combined
// So "Rahul", "Sharma", or "Rahul Sharma" all work
if ($name !== '') {
    $name_like     = '%' . $name . '%';
    $sql          .= " AND (
                        first_name LIKE ?
                        OR last_name LIKE ?
                        OR CONCAT(first_name, ' ', last_name) LIKE ?
                     )";
    // We add the same value 3 times for 3 ? placeholders
    $params[]      = $name_like;
    $params[]      = $name_like;
    $params[]      = $name_like;
    $param_types  .= "sss";  // 3 strings
}

// Newest profiles first
$sql .= " ORDER BY created_at DESC";

// =============================================
// Execute query safely using prepared statement
// =============================================
$stmt = mysqli_prepare($conn, $sql);

if (!$stmt) {
    echo json_encode(['success' => false, 'message' => 'Query error: ' . mysqli_error($conn)]);
    exit();
}

// Bind params only if filters were applied
if (!empty($params)) {
    $bind_args = array_merge([$param_types], $params);
    mysqli_stmt_bind_param($stmt, ...$bind_args);
}

mysqli_stmt_execute($stmt);
$result = mysqli_stmt_get_result($stmt);

// =============================================
// Build results array
// =============================================
$profiles = [];

while ($row = mysqli_fetch_assoc($result)) {

    // Calculate age from DOB
    $dob_obj = new DateTime($row['dob']);
    $age     = $dob_obj->diff(new DateTime())->y;

    // Absolute URL for profile picture
    if ($row['profile_pic']) {
        $pic_url = '/heysoul/uploads/profile_pics/' . $row['profile_pic'];
    } else {
        $pic_url = '';
    }

    $profiles[] = [
        'id'          => $row['id'],
        'name'        => $row['first_name'] . ' ' . $row['last_name'],
        'age'         => $age,
        'gender'      => $row['gender'],
        'religion'    => $row['religion']   ?? 'N/A',
        'caste'       => $row['caste']      ?? 'N/A',
        'education'   => $row['education']  ?? 'N/A',
        'occupation'  => $row['occupation'] ?? 'N/A',
        'state'       => $row['state']      ?? 'N/A',
        'city'        => $row['city']       ?? 'N/A',
        'profile_pic' => $pic_url,
    ];
}

mysqli_stmt_close($stmt);
mysqli_close($conn);

// Send response
echo json_encode([
    'success'  => true,
    'count'    => count($profiles),
    'profiles' => $profiles
]);
?>

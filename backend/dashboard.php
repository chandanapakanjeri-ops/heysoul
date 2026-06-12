<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);

require_once __DIR__ . '/session_config.php';
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: ' . (isset($_SERVER['HTTP_ORIGIN']) ? $_SERVER['HTTP_ORIGIN'] : '*'));
header('Access-Control-Allow-Credentials: true');

$conn = mysqli_connect('localhost', 'root', '', 'soulconnect');
if (!$conn) {
    echo json_encode(['success' => false, 'message' => 'DB error: ' . mysqli_connect_error()]);
    exit();
}

if (!isset($_SESSION['user_id'])) {
    echo json_encode(['success' => false, 'message' => 'Not logged in.', 'redirect' => '/heysoul/frontend/login.html']);
    exit();
}

$user_id = $_SESSION['user_id'];

// 1. Get user profile
$stmt = mysqli_prepare($conn,
    "SELECT id, first_name, last_name, email, mobile, dob, gender,
            profile_pic, religion, caste, education, occupation,
            state, city, about_me, created_at
     FROM users WHERE id = ?"
);
mysqli_stmt_bind_param($stmt, "i", $user_id);
mysqli_stmt_execute($stmt);
$r1   = mysqli_stmt_get_result($stmt);
$user = mysqli_fetch_assoc($r1);
mysqli_free_result($r1);
mysqli_stmt_close($stmt);

if (!$user) {
    echo json_encode(['success' => false, 'message' => 'User not found.']);
    exit();
}

$age = (new DateTime($user['dob']))->diff(new DateTime())->y;

// 2. Count interests SENT
$s1 = mysqli_prepare($conn, "SELECT COUNT(*) as cnt FROM interests WHERE sender_id = ?");
mysqli_stmt_bind_param($s1, "i", $user_id);
mysqli_stmt_execute($s1);
$r2             = mysqli_stmt_get_result($s1);
$interests_sent = mysqli_fetch_assoc($r2)['cnt'];
mysqli_free_result($r2);
mysqli_stmt_close($s1);

// 3. Count interests RECEIVED
$s2 = mysqli_prepare($conn, "SELECT COUNT(*) as cnt FROM interests WHERE receiver_id = ?");
mysqli_stmt_bind_param($s2, "i", $user_id);
mysqli_stmt_execute($s2);
$r3                 = mysqli_stmt_get_result($s2);
$interests_received = mysqli_fetch_assoc($r3)['cnt'];
mysqli_free_result($r3);
mysqli_stmt_close($s2);

// 4. Count PENDING interests
$s2b = mysqli_prepare($conn,
    "SELECT COUNT(*) as cnt FROM interests WHERE receiver_id = ? AND status = 'pending'"
);
mysqli_stmt_bind_param($s2b, "i", $user_id);
mysqli_stmt_execute($s2b);
$r4            = mysqli_stmt_get_result($s2b);
$pending_count = mysqli_fetch_assoc($r4)['cnt'];
mysqli_free_result($r4);
mysqli_stmt_close($s2b);

// 5. Total profiles
$s3 = mysqli_prepare($conn, "SELECT COUNT(*) as cnt FROM users WHERE id != ?");
mysqli_stmt_bind_param($s3, "i", $user_id);
mysqli_stmt_execute($s3);
$r5             = mysqli_stmt_get_result($s3);
$total_profiles = mysqli_fetch_assoc($r5)['cnt'];
mysqli_free_result($r5);
mysqli_stmt_close($s3);

// 6. Suggested matches
$opp_gender = ($user['gender'] === 'male') ? 'female' : 'male';
$s4 = mysqli_prepare($conn,
    "SELECT id, first_name, last_name, dob, gender, profile_pic,
            religion, education, occupation, state, city
     FROM users WHERE gender = ? AND id != ?
     ORDER BY created_at DESC LIMIT 3"
);
mysqli_stmt_bind_param($s4, "si", $opp_gender, $user_id);
mysqli_stmt_execute($s4);
$r6          = mysqli_stmt_get_result($s4);
$suggestions = [];

while ($row = mysqli_fetch_assoc($r6)) {
    $sug_age       = (new DateTime($row['dob']))->diff(new DateTime())->y;
    $pic           = $row['profile_pic'] ? '/heysoul/uploads/profile_pics/' . $row['profile_pic'] : '';
    $suggestions[] = [
        'id'          => $row['id'],
        'name'        => $row['first_name'] . ' ' . $row['last_name'],
        'age'         => $sug_age,
        'religion'    => $row['religion']   ?? 'N/A',
        'education'   => $row['education']  ?? 'N/A',
        'occupation'  => $row['occupation'] ?? 'N/A',
        'city'        => $row['city']       ?? 'N/A',
        'state'       => $row['state']      ?? 'N/A',
        'profile_pic' => $pic,
        'gender'      => $row['gender'],
    ];
}
mysqli_free_result($r6);
mysqli_stmt_close($s4);

// 7. People who sent interest TO ME
$s5 = mysqli_prepare($conn,
    "SELECT u.id, u.first_name, u.last_name, u.dob, u.gender,
            u.profile_pic, u.religion, u.education,
            u.occupation, u.city, u.state,
            i.sent_at, i.status
     FROM interests i
     JOIN users u ON u.id = i.sender_id
     WHERE i.receiver_id = ?
     ORDER BY CASE i.status WHEN 'pending' THEN 0 ELSE 1 END, i.sent_at DESC"
);
mysqli_stmt_bind_param($s5, "i", $user_id);
mysqli_stmt_execute($s5);
$r7       = mysqli_stmt_get_result($s5);
$liked_me = [];

while ($row = mysqli_fetch_assoc($r7)) {
    $liked_age  = (new DateTime($row['dob']))->diff(new DateTime())->y;
    $pic        = $row['profile_pic'] ? '/heysoul/uploads/profile_pics/' . $row['profile_pic'] : '';
    $liked_me[] = [
        'id'          => $row['id'],
        'name'        => $row['first_name'] . ' ' . $row['last_name'],
        'age'         => $liked_age,
        'gender'      => $row['gender'],
        'religion'    => $row['religion']   ?? 'N/A',
        'education'   => $row['education']  ?? 'N/A',
        'occupation'  => $row['occupation'] ?? 'N/A',
        'city'        => $row['city']       ?? 'N/A',
        'state'       => $row['state']      ?? 'N/A',
        'profile_pic' => $pic,
        'sent_at'     => date('d M Y, h:i A', strtotime($row['sent_at'])),
        'status'      => $row['status'],
    ];
}
mysqli_free_result($r7);
mysqli_stmt_close($s5);

// 8. Profiles I sent interest TO
$s6 = mysqli_prepare($conn,
    "SELECT u.id, u.first_name, u.last_name, u.dob, u.gender,
            u.profile_pic, u.religion, u.education,
            u.occupation, u.city, u.state,
            i.sent_at, i.status
     FROM interests i
     JOIN users u ON u.id = i.receiver_id
     WHERE i.sender_id = ?
     ORDER BY i.sent_at DESC"
);
mysqli_stmt_bind_param($s6, "i", $user_id);
mysqli_stmt_execute($s6);
$r8      = mysqli_stmt_get_result($s6);
$sent_to = [];

while ($row = mysqli_fetch_assoc($r8)) {
    $sent_age  = (new DateTime($row['dob']))->diff(new DateTime())->y;
    $pic       = $row['profile_pic'] ? '/heysoul/uploads/profile_pics/' . $row['profile_pic'] : '';
    $sent_to[] = [
        'id'          => $row['id'],
        'name'        => $row['first_name'] . ' ' . $row['last_name'],
        'age'         => $sent_age,
        'gender'      => $row['gender'],
        'religion'    => $row['religion']   ?? 'N/A',
        'education'   => $row['education']  ?? 'N/A',
        'occupation'  => $row['occupation'] ?? 'N/A',
        'city'        => $row['city']       ?? 'N/A',
        'state'       => $row['state']      ?? 'N/A',
        'profile_pic' => $pic,
        'sent_at'     => date('d M Y, h:i A', strtotime($row['sent_at'])),
        'status'      => $row['status'],
    ];
}
mysqli_free_result($r8);
mysqli_stmt_close($s6);

// =============================================
// 9. MUTUAL MATCHES — contact details revealed
//
// Condition for mutual match:
//   A sent interest to B  AND  B accepted it  (i2)
//   B sent interest to A  AND  A accepted it  (i1)
// Both must be true = MUTUAL MATCH
// =============================================
$s7 = mysqli_prepare($conn,
    "SELECT u.id, u.first_name, u.last_name, u.dob, u.gender,
            u.profile_pic, u.religion, u.education,
            u.occupation, u.city, u.state,
            u.email, u.mobile
     FROM users u
     JOIN interests i1 ON i1.sender_id = u.id
                       AND i1.receiver_id = ?
                       AND i1.status = 'accepted'
     JOIN interests i2 ON i2.sender_id = ?
                       AND i2.receiver_id = u.id
                       AND i2.status = 'accepted'
     ORDER BY u.first_name ASC"
);
mysqli_stmt_bind_param($s7, "ii", $user_id, $user_id);
mysqli_stmt_execute($s7);
$r9      = mysqli_stmt_get_result($s7);
$matches = [];

while ($row = mysqli_fetch_assoc($r9)) {
    $match_age = (new DateTime($row['dob']))->diff(new DateTime())->y;
    $pic       = $row['profile_pic'] ? '/heysoul/uploads/profile_pics/' . $row['profile_pic'] : '';

    $matches[] = [
        'id'          => $row['id'],
        'name'        => $row['first_name'] . ' ' . $row['last_name'],
        'age'         => $match_age,
        'gender'      => $row['gender'],
        'religion'    => $row['religion']   ?? 'N/A',
        'education'   => $row['education']  ?? 'N/A',
        'occupation'  => $row['occupation'] ?? 'N/A',
        'city'        => $row['city']       ?? 'N/A',
        'state'       => $row['state']      ?? 'N/A',
        'profile_pic' => $pic,
        // Contact details — ONLY revealed for mutual matches
        'email'       => $row['email'],
        'mobile'      => $row['mobile'],
    ];
}
mysqli_free_result($r9);
mysqli_stmt_close($s7);

$pic_url     = $user['profile_pic'] ? '/heysoul/uploads/profile_pics/' . $user['profile_pic'] : '';
$match_count = count($matches);

echo json_encode([
    'success' => true,
    'user'    => [
        'id'          => $user['id'],
        'name'        => $user['first_name'] . ' ' . $user['last_name'],
        'first_name'  => $user['first_name'],
        'email'       => $user['email'],
        'mobile'      => $user['mobile'],
        'age'         => $age,
        'gender'      => $user['gender'],
        'religion'    => $user['religion']   ?? 'Not set',
        'education'   => $user['education']  ?? 'Not set',
        'occupation'  => $user['occupation'] ?? 'Not set',
        'city'        => $user['city']       ?? 'Not set',
        'state'       => $user['state']      ?? 'Not set',
        'about_me'    => $user['about_me']   ?? '',
        'profile_pic' => $pic_url,
        'member_since'=> date('M Y', strtotime($user['created_at'])),
    ],
    'stats' => [
        'interests_sent'     => $interests_sent,
        'interests_received' => $interests_received,
        'pending_count'      => $pending_count,
        'total_profiles'     => $total_profiles,
        'mutual_matches'     => $match_count,
    ],
    'suggestions' => $suggestions,
    'liked_me'    => $liked_me,
    'sent_to'     => $sent_to,
    'matches'     => $matches,
]);

mysqli_close($conn);
?>

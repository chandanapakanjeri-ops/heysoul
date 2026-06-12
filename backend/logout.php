<?php
require_once __DIR__ . '/session_config.php';
$_SESSION = [];
session_destroy();
// Delete the cookie explicitly
setcookie(session_name(), '', time() - 3600, '/');
// Redirect to a page that clears localStorage
header('Location: ../frontend/logged_out.html');
exit();
?>

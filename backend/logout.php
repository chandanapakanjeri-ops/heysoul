<?php
// =============================================
// logout.php — Logs the user out
//
// Destroys the PHP session (clears all session
// variables) and redirects to the home page.
// =============================================

session_start();       // Must start session before we can destroy it
session_destroy();     // Deletes all session data from server

// Redirect to home page after logout
// header('Location: ...') tells browser to go to a new URL
header('Location: ../frontend/index.html');
exit();
?>

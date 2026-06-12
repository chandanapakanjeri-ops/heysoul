<?php
// session_config.php — Consistent session startup for all PHP files.
// Include this FIRST in every PHP file, before any header() or output.

// Use a fixed session name so all files share the same cookie
session_name('HEYSOUL_SESSION');

// Only set cookie params if a session hasn't started yet
if (session_status() === PHP_SESSION_NONE) {
    session_set_cookie_params([
        'lifetime' => 86400,     // 24 hours — survives page navigation
        'path'     => '/',       // valid for entire site
        'domain'   => '',        // current host (localhost)
        'secure'   => false,     // no HTTPS needed on local
        'httponly' => true,      // JS cannot access cookie
        'samesite' => 'Lax'
    ]);
    session_start();
}
?>

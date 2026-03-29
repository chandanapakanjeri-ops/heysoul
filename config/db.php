<?php
// =============================================
// db.php — Database Connection File
// This file connects PHP to your MySQL database
// running in XAMPP (phpMyAdmin).
//
// HOW TO USE:
//   Include this file at the top of any PHP file
//   that needs to talk to the database:
//   require_once '../config/db.php';
// =============================================

// Your XAMPP database settings
define('DB_HOST', 'localhost');   // XAMPP always uses localhost
define('DB_USER', 'root');        // default XAMPP MySQL username
define('DB_PASS', '');            // default XAMPP password is empty
define('DB_NAME', 'soulconnect'); // the database we will create

// Create the connection using mysqli (MySQL Improved)
// mysqli_connect(host, username, password, database_name)
$conn = mysqli_connect(DB_HOST, DB_USER, DB_PASS, DB_NAME);

// Check if connection worked
// mysqli_connect_error() returns the error message if connection failed
if (!$conn) {
    // die() stops the script and shows an error message
    die("❌ Database connection failed: " . mysqli_connect_error());
}

// Set character encoding to UTF-8
// This supports Hindi/regional characters and emojis
mysqli_set_charset($conn, "utf8");

// If you want to test the connection, uncomment this line:
// echo "✅ Connected to database successfully!";
?>

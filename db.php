<?php
// db.php - connects to the database
// Same idea as connection.php from class

include_once 'config.php';

// Connect - just like mysqli_connect in class
$conn = mysqli_connect(DB_HOST, DB_USER, DB_PASS, DB_NAME);

if (!$conn) {
    die("Database connection failed. Make sure MySQL is running in XAMPP.");
}

// Make sure text (Arabic, emojis etc.) works properly
mysqli_set_charset($conn, "utf8mb4");

<?php
if (!isset($conn)) {
    $host     = "localhost";
    $dbname   = "delina_db";
    $username = "root";
    $password = "";

    $conn = mysqli_connect($host, $username, $password, $dbname);

    if (!$conn) {
        // Don't expose connection details in production
        error_log("DB connection failed: " . mysqli_connect_error());
        die("Service temporarily unavailable. Please try again later.");
    }

    mysqli_set_charset($conn, "utf8mb4");
}

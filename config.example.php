
<?php

$host = "localhost";
$username = "YOUR_DB_USERNAME";
$password = "YOUR_DB_PASSWORD";
$database = "student_management_system";

$conn = mysqli_connect($host, $username, $password, $database);

if (!$conn) {
    die("Database Connection Failed");
}

mysqli_set_charset($conn, "utf8mb4");

?>

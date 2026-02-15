<?php


$servername = "localhost";  // Usually 'localhost'
$username = "root";         // Your MySQL username
$password = "";             // Your MySQL password
$database = "alumni";  // Replace with your DB name

// Create a connection
$con = mysqli_connect($servername, $username, $password, $database);

// Check connection
if (!$con) {
    die("Connection failed: " . mysqli_connect_error());
}

// Optional: Set character set to avoid encoding issues
mysqli_set_charset($con, "utf8mb4");
?>

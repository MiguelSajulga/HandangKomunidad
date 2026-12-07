<?php
$host = "localhost";
$user = "root";
$pass = ""; // Default XAMPP MySQL password is empty
$dbname = "handangkomunidad";

// Create connection
$conn = mysqli_connect($host, $user, $pass, $dbname);

// Check connection
if (!$conn) {
    die("Database Connection Failed: " . mysqli_connect_error());
}
?>
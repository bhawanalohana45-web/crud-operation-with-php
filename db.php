<?php

$host = "localhost";
$user = "root";
$password = "";
$database = "student_task"; 
$port = 3310;              

$conn = new mysqli($host, $user, $password, $database, $port);

if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}


?>
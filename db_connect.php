<?php
$servername = "localhost";
$username = "root";
$password = "";
$dbname = "inventory_management_system";

$conn = new mysqli($servername, $username, $password, $dbname);

if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

function setNotification($title, $message, $type = 'success') {
    $_SESSION['notification'] = [
        'title' => $title,
        'message' => $message,
        'type' => $type
    ];
}
?>
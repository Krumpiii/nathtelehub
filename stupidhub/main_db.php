<?php
function getMainDbConnection() {
    $conn = new mysqli('localhost', 'root', '5y7qvtuzXh9c', 'telegram_hub_main'); // Adjust credentials as needed
    if ($conn->connect_error) {
        die('Main DB connection failed: ' . $conn->connect_error);
    }
    return $conn;
} 
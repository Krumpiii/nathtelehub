<?php
session_start();
require_once 'main_db.php';

function getDbConnection() {
    if (!isset($_SESSION['username'])) {
        die('Not logged in.');
    }
    $mainConn = getMainDbConnection();
    $stmt = $mainConn->prepare('SELECT db_name FROM users WHERE BINARY username=?');
    $stmt->bind_param('s', $_SESSION['username']);
    $stmt->execute();
    $stmt->bind_result($db_name);
    if ($stmt->fetch()) {
        $mainConn->close();
        $conn = new mysqli('localhost', 'root', '5y7qvtuzXh9c', $db_name); // Use your global DB user/pass
        if ($conn->connect_error) {
            die('Connection failed: ' . $conn->connect_error);
        }
        return $conn;
    } else {
        $mainConn->close();
        die('User database not found.');
    }
}
// Example usage: $conn = getDbConnection(); 
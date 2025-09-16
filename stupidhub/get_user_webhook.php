<?php
require_once 'main_db.php';
session_start();
$username = isset($_SESSION['username']) ? $_SESSION['username'] : '';
if (!$username) {
    echo json_encode(['webhook' => null]);
    exit;
}
$conn = getMainDbConnection();
$stmt = $conn->prepare('SELECT n8n_webhook FROM users WHERE BINARY username=?');
$stmt->bind_param('s', $username);
$stmt->execute();
$stmt->bind_result($webhook);
$stmt->fetch();
$stmt->close();
$conn->close();
echo json_encode(['webhook' => $webhook]); 
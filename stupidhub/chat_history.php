<?php
require_once 'db.php';
$user_id = isset($_GET['user_id']) ? intval($_GET['user_id']) : 0;
$conn = getDbConnection();
if (!$conn) {
    die('DB connection failed: ' . mysqli_connect_error());
}
$stmt = $conn->prepare('SELECT message, user_id, username, is_image FROM chats WHERE user_id=? OR user_id=-1 ORDER BY id ASC');
if (!$stmt) {
    die('Prepare failed: ' . $conn->error);
}
$stmt->bind_param('i', $user_id);
$stmt->execute();
$res = $stmt->get_result();
$messages = [];
while ($row = $res->fetch_assoc()) {
    $messages[] = [
        'message' => $row['message'],
        'user_id' => $row['user_id'],
        'username' => $row['username'],
        'is_image' => isset($row['is_image']) ? (int)$row['is_image'] : 0
    ];
}
header('Content-Type: application/json');
echo json_encode($messages);
$conn->close(); 
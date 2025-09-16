<?php
require_once 'db.php';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $chat_id = intval($_POST['chat_id']);
    $conn = getDbConnection();
    $stmt = $conn->prepare('DELETE FROM chats WHERE id=?');
    $stmt->bind_param('i', $chat_id);
    $stmt->execute();
    $conn->close();
    echo json_encode(['success' => true]);
    exit;
}
echo json_encode(['success' => false]); 
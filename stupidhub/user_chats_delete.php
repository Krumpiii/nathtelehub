<?php
require_once 'db.php';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $user_id = intval($_POST['user_id']);
    $conn = getDbConnection();
    
    // Delete all bookings for this user
    $stmt = $conn->prepare('DELETE FROM bookings WHERE user_id=?');
    $stmt->bind_param('i', $user_id);
    $stmt->execute();
    
    // Delete all chats for this user
    $stmt2 = $conn->prepare('DELETE FROM chats WHERE user_id=?');
    $stmt2->bind_param('i', $user_id);
    $stmt2->execute();
    
    $conn->close();
    echo json_encode(['success' => true]);
    exit;
}
echo json_encode(['success' => false]); 
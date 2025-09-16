<?php
require_once 'db.php';
$booking_id = isset($_GET['booking_id']) ? intval($_GET['booking_id']) : 0;
$conn = getDbConnection();
$stmt = $conn->prepare('SELECT user_id, username FROM chats WHERE booking_id=? LIMIT 1');
$stmt->bind_param('i', $booking_id);
$stmt->execute();
$res = $stmt->get_result();
if ($row = $res->fetch_assoc()) {
    echo json_encode(['user_id' => $row['user_id'], 'username' => $row['username']]);
} else {
    echo json_encode(['user_id' => null, 'username' => null]);
}
$conn->close(); 
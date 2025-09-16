<?php
require_once 'db.php';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $user_id = intval($_POST['user_id']);
    $conn = getDbConnection();
    // Get all booking_ids for this user from chats
    $res = $conn->prepare('SELECT DISTINCT booking_id FROM chats WHERE user_id=? AND booking_id IS NOT NULL');
    $res->bind_param('i', $user_id);
    $res->execute();
    $result = $res->get_result();
    $booking_ids = [];
    while ($row = $result->fetch_assoc()) {
        $booking_ids[] = $row['booking_id'];
    }
    if (!empty($booking_ids)) {
        $in = implode(',', array_fill(0, count($booking_ids), '?'));
        $types = str_repeat('i', count($booking_ids));
        $stmt = $conn->prepare('DELETE FROM bookings WHERE id IN (' . $in . ')');
        $stmt->bind_param($types, ...$booking_ids);
        $stmt->execute();
    }
    $conn->close();
    echo json_encode(['success' => true]);
    exit;
}
echo json_encode(['success' => false]); 
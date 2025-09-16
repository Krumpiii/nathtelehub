<?php
require_once 'db.php';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $booking_id = intval($_POST['booking_id']);
    $conn = getDbConnection();
    
    // First, get the user_id for this booking
    $stmt = $conn->prepare('SELECT user_id FROM bookings WHERE id=?');
    $stmt->bind_param('i', $booking_id);
    $stmt->execute();
    $result = $stmt->get_result();
    if ($row = $result->fetch_assoc()) {
        $user_id = $row['user_id'];
        
        // Delete all chats for this user
        $stmt2 = $conn->prepare('DELETE FROM chats WHERE user_id=?');
        $stmt2->bind_param('i', $user_id);
        $stmt2->execute();
        
        // Delete the booking
        $stmt3 = $conn->prepare('DELETE FROM bookings WHERE id=?');
        $stmt3->bind_param('i', $booking_id);
        $stmt3->execute();
        
        $conn->close();
        echo json_encode(['success' => true]);
        exit;
    }
    $conn->close();
}
echo json_encode(['success' => false]); 
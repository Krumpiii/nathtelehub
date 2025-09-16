<?php
require_once 'db.php';
$conn = getDbConnection();
$sql = "SELECT id, user_id, message, booking_id FROM chats ORDER BY id DESC LIMIT 50";
$res = $conn->query($sql);
if ($res && $res->num_rows > 0) {
    while ($row = $res->fetch_assoc()) {
        $bookingIdAttr = ($row['booking_id'] && $row['booking_id'] > 0) ? $row['booking_id'] : '';
        echo '<div class="chat-item" style="display:flex;align-items:center;justify-content:space-between;gap:0.7rem;">';
        echo '<div><b>User #' . htmlspecialchars($row['user_id']) . ':</b> ' . htmlspecialchars($row['message']) . '</div>';
        echo '<div style="display:flex;align-items:center;gap:0.5rem;">';
        if ($bookingIdAttr) {
            echo '<span class="chat-link" data-booking="' . $bookingIdAttr . '">View Booking</span>';
        }
        echo '<button class="chat-delete-btn" data-chat-id="' . $row['id'] . '" data-booking-id="' . $bookingIdAttr . '" title="Delete chat"><svg width="16" height="16" viewBox="0 0 20 20" fill="none" style="vertical-align:middle;"><path d="M6 8V15M10 8V15M14 8V15M3 5H17M8 5V3H12V5" stroke="#ff3c7e" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"/></svg></button>';
        echo '</div>';
        echo '</div>';
    }
} else {
    echo '<div>No chats found.</div>';
}
$conn->close(); 
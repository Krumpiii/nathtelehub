<?php
require_once 'db.php';
$user_id = isset($_GET['user_id']) ? intval($_GET['user_id']) : 0;
$booking_id = isset($_GET['booking_id']) ? intval($_GET['booking_id']) : 0;
$conn = getDbConnection();
if ($user_id) {
    $stmt = $conn->prepare('SELECT guest_name, platform, details, photo FROM bookings WHERE user_id=? ORDER BY id DESC LIMIT 1');
    $stmt->bind_param('i', $user_id);
} else {
    $stmt = $conn->prepare('SELECT guest_name, platform, details, photo FROM bookings WHERE id=?');
    $stmt->bind_param('i', $booking_id);
}
$stmt->execute();
$res = $stmt->get_result();
if ($row = $res->fetch_assoc()) {
    echo '<h5>Order Details</h5>';
    echo '<div><b>Guest:</b> ' . htmlspecialchars($row['guest_name']) . '</div>';
    echo '<div><b>Platform:</b> ' . htmlspecialchars($row['platform']) . '</div>';
    echo '<div><b>Details:</b> ' . htmlspecialchars($row['details']) . '</div>';
    if (!empty($row['photo'])) {
        echo '<div style="margin-top:0.8rem;text-align:center;">';
        echo '<img src="' . htmlspecialchars($row['photo']) . '" alt="Order Photo" style="max-width:98%;max-height:320px;border-radius:10px;background:#181a20;">';
        echo '</div>';
    }
} else {
    echo '<div style="color:#888;">No orders found.</div>';
}
$conn->close(); 
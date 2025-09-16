<?php
require_once 'db.php';
$conn = getDbConnection();
$sql = "SELECT b.id, b.guest_name, b.platform, b.details, b.user_id FROM bookings b ORDER BY b.id DESC LIMIT 50";
$res = $conn->query($sql);
if ($res && $res->num_rows > 0) {
    while ($row = $res->fetch_assoc()) {
        echo '<div class="booking-card" id="booking-' . $row['id'] . '">';
        echo '<div class="booking-card-title"><b>' . htmlspecialchars($row['guest_name']) . '</b> (' . htmlspecialchars($row['platform']) . ')</div>';
        echo '<div class="booking-card-details">' . htmlspecialchars($row['details']) . '</div>';
        echo '<div class="booking-card-actions">';
        echo '<button class="booking-delete-btn" data-booking-id="' . $row['id'] . '" title="Delete booking"><svg width="18" height="18" viewBox="0 0 20 20" fill="none" style="vertical-align:middle;"><path d="M6 8V15M10 8V15M14 8V15M3 5H17M8 5V3H12V5" stroke="#ff3c7e" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"/></svg></button>';
        echo '<button class="booking-view-chat-btn" data-user-id="' . $row['user_id'] . '" title="View chat"><svg width="18" height="18" viewBox="0 0 20 20" fill="none" style="vertical-align:middle;"><path d="M3 17V4a2 2 0 0 1 2-2h10a2 2 0 0 1 2 2v10a2 2 0 0 1-2 2H7l-4 4z" stroke="#00ffb3" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"/></svg></button>';
        echo '</div>';
        echo '</div>';
    }
} else {
    echo '<div>No bookings found.</div>';
}
$conn->close(); 
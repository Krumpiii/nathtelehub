<?php
require_once 'db.php';
$conn = getDbConnection();
$res = $conn->query("
    SELECT c.user_id, 
           COALESCE(
               (SELECT username FROM chats WHERE user_id = c.user_id AND username IS NOT NULL AND username != '' ORDER BY id ASC LIMIT 1),
               'User'
           ) as username
    FROM chats c
    GROUP BY c.user_id
    ORDER BY MAX(c.id) DESC
");
$users = [];
while ($row = $res->fetch_assoc()) {
    $users[] = ['user_id' => $row['user_id'], 'username' => $row['username']];
}
// Note: For user_bookings_delete.php to work, bookings table must have a user_id column.
header('Content-Type: application/json');
echo json_encode($users);
$conn->close(); 
<?php
require_once 'db.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $user_id = intval($_POST['user_id']);
    $message = trim($_POST['message']);
    $is_admin = isset($_POST['as_admin']) && $_POST['as_admin'] == '1';
    
    // Determine the username based on who is sending the message
    if ($is_admin) {
        // This is a panel owner sending a message
        if (isset($_SESSION['admin_username'])) {
            // Admin panel user
            $username = $_SESSION['admin_username'];
        } elseif (isset($_SESSION['username'])) {
            // Regular panel user (dashboard)
            $username = $_SESSION['username'];
        } else {
            // Fallback
            $username = 'admin';
        }
    } else {
        // This is a regular user sending a message
        $username = isset($_POST['username']) ? $_POST['username'] : 'User';
    }
    if ($user_id && $message) {
        $conn = getDbConnection();
        $stmt = $conn->prepare('INSERT INTO chats (user_id, message, username) VALUES (?, ?, ?)');
        $stmt->bind_param('iss', $user_id, $message, $username);
        $stmt->execute();
        $conn->close();
	
        // Get sender ID - for admin users, we need to get it from the database
        if ($is_admin) {
            $mainConn = getMainDbConnection();
            $stmt2 = $mainConn->prepare('SELECT id FROM users WHERE BINARY username=?');
            $stmt2->bind_param('s', $username);
            $stmt2->execute();
            $stmt2->bind_result($sender_id);
            $stmt2->fetch();
            $stmt2->close();
            $mainConn->close();
        } else {
            $sender_id = $_SESSION['id'];
        }
        
        // Fetch webhook for this user from main DB
        $mainConn = getMainDbConnection();
        $stmt2 = $mainConn->prepare('SELECT n8n_webhook FROM users WHERE id=?');
        $stmt2->bind_param('i', $sender_id);
        $stmt2->execute();
        $stmt2->bind_result($webhook);
        $stmt2->fetch();
        $stmt2->close();
        $mainConn->close();

        if ($webhook) {
            $url = $webhook . '?user_id=' . urlencode($user_id) . '&message=' . urlencode($message);
            // Use file_get_contents or cURL to send the POST
            $opts = [
                'http' => [
                    'method' => 'POST',
                    'header' => "Content-Type: application/x-www-form-urlencoded\r\n"
                ]
            ];
            $context = stream_context_create($opts);
            @file_get_contents($url, false, $context);
        }

        echo json_encode(['success' => true]);
        exit;
    }
}
echo json_encode(['success' => false]); 
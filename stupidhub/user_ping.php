<?php
require_once 'db.php';
require_once 'main_db.php';

header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['success' => false, 'error' => 'Invalid request method']);
    exit;
}

$user_id = isset($_POST['user_id']) ? intval($_POST['user_id']) : 0;

if (!$user_id) {
    echo json_encode(['success' => false, 'error' => 'User ID is required']);
    exit;
}

try {
    // Get the current user's webhook from main DB
    $username = isset($_SESSION['admin_username']) ? $_SESSION['admin_username'] : $_SESSION['username'];
    if (!$username) {
        echo json_encode(['success' => false, 'error' => 'Not logged in']);
        exit;
    }
    
    $mainConn = getMainDbConnection();
    $stmt = $mainConn->prepare('SELECT id, n8n_webhook FROM users WHERE BINARY username=?');
    $stmt->bind_param('s', $username);
    $stmt->execute();
    $stmt->bind_result($sender_id, $webhook);
    $stmt->fetch();
    $stmt->close();
    $mainConn->close();

    if (!$webhook) {
        echo json_encode(['success' => false, 'error' => 'No webhook configured']);
        exit;
    }

    // Create ping message
    $ping_message = "/ping " . $user_id;
    
    // Send webhook
    $url = $webhook . '?user_id=' . urlencode($user_id) . '&message=' . urlencode($ping_message);
    $opts = [
        'http' => [
            'method' => 'POST',
            'header' => "Content-Type: application/x-www-form-urlencoded\r\n"
        ]
    ];
    $context = stream_context_create($opts);
    $result = @file_get_contents($url, false, $context);
    
    if ($result !== false) {
        echo json_encode(['success' => true, 'message' => 'Ping sent successfully']);
    } else {
        echo json_encode(['success' => false, 'error' => 'Failed to send ping webhook']);
    }
    
} catch (Exception $e) {
    echo json_encode(['success' => false, 'error' => 'Error sending ping: ' . $e->getMessage()]);
}
?>
<?php
require_once 'db.php';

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
    $conn = getDbConnection();
    
    // Check if session table exists and has the required columns
    $checkTable = $conn->query("SHOW TABLES LIKE 'session'");
    if ($checkTable->num_rows === 0) {
        echo json_encode(['success' => false, 'error' => 'Session table does not exist']);
        exit;
    }
    
    // Check if user exists in session table
    $stmt = $conn->prepare('SELECT user_id FROM session WHERE user_id = ?');
    $stmt->bind_param('i', $user_id);
    $stmt->execute();
    $result = $stmt->get_result();
    
    if ($result->num_rows === 0) {
        // Insert new record if user doesn't exist
        $stmt = $conn->prepare('INSERT INTO session (user_id, session, try) VALUES (?, ?, ?)');
        $session_status = 'menu';
        $try_count = 0;
        $stmt->bind_param('isi', $user_id, $session_status, $try_count);
    } else {
        // Update existing record
        $stmt = $conn->prepare('UPDATE session SET session = ?, try = ? WHERE user_id = ?');
        $session_status = 'menu';
        $try_count = 0;
        $stmt->bind_param('sii', $session_status, $try_count, $user_id);
    }
    
    if ($stmt->execute()) {
        echo json_encode(['success' => true, 'message' => 'User unblocked successfully']);
    } else {
        echo json_encode(['success' => false, 'error' => 'Failed to unblock user: ' . $conn->error]);
    }
    
    $conn->close();
    
} catch (Exception $e) {
    echo json_encode(['success' => false, 'error' => 'Database error: ' . $e->getMessage()]);
}
?>
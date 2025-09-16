<?php
require_once 'db.php';

header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    echo json_encode(['success' => false, 'error' => 'Invalid request method']);
    exit;
}

$user_id = isset($_GET['user_id']) ? intval($_GET['user_id']) : 0;

if (!$user_id) {
    echo json_encode(['success' => false, 'error' => 'User ID is required']);
    exit;
}

try {
    $conn = getDbConnection();
    
    // Check if session table exists
    $checkTable = $conn->query("SHOW TABLES LIKE 'session'");
    if ($checkTable->num_rows === 0) {
        echo json_encode(['success' => false, 'error' => 'Session table does not exist']);
        exit;
    }
    
    // Get user's balance from session table
    $stmt = $conn->prepare('SELECT balance FROM session WHERE user_id = ?');
    $stmt->bind_param('i', $user_id);
    $stmt->execute();
    $result = $stmt->get_result();
    
    if ($result->num_rows === 0) {
        // User doesn't exist in session table, return 0 balance
        echo json_encode(['success' => true, 'balance' => 0]);
    } else {
        $row = $result->fetch_assoc();
        $balance = isset($row['balance']) ? floatval($row['balance']) : 0;
        echo json_encode(['success' => true, 'balance' => $balance]);
    }
    
    $conn->close();
    
} catch (Exception $e) {
    echo json_encode(['success' => false, 'error' => 'Database error: ' . $e->getMessage()]);
}
?>
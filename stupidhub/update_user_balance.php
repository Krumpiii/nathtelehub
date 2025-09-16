<?php
require_once 'db.php';

header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['success' => false, 'error' => 'Invalid request method']);
    exit;
}

$user_id = isset($_POST['user_id']) ? intval($_POST['user_id']) : 0;
$amount = isset($_POST['amount']) ? floatval($_POST['amount']) : 0;
$action = isset($_POST['action']) ? $_POST['action'] : '';

if (!$user_id || !$amount || !in_array($action, ['add', 'remove'])) {
    echo json_encode(['success' => false, 'error' => 'Invalid parameters']);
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
    
    // Get current balance
    $stmt = $conn->prepare('SELECT balance FROM session WHERE user_id = ?');
    $stmt->bind_param('i', $user_id);
    $stmt->execute();
    $result = $stmt->get_result();
    
    if ($result->num_rows === 0) {
        // User doesn't exist, create new record
        $new_balance = ($action === 'add') ? $amount : 0; // Can't remove from 0 balance
        $stmt = $conn->prepare('INSERT INTO session (user_id, balance) VALUES (?, ?)');
        $stmt->bind_param('id', $user_id, $new_balance);
    } else {
        // User exists, update balance
        $row = $result->fetch_assoc();
        $current_balance = isset($row['balance']) ? floatval($row['balance']) : 0;
        
        if ($action === 'add') {
            $new_balance = $current_balance + $amount;
        } else { // remove
            $new_balance = max(0, $current_balance - $amount); // Don't go below 0
        }
        
        $stmt = $conn->prepare('UPDATE session SET balance = ? WHERE user_id = ?');
        $stmt->bind_param('di', $new_balance, $user_id);
    }
    
    if ($stmt->execute()) {
        echo json_encode(['success' => true, 'new_balance' => $new_balance, 'message' => 'Balance updated successfully']);
    } else {
        echo json_encode(['success' => false, 'error' => 'Failed to update balance: ' . $conn->error]);
    }
    
    $conn->close();
    
} catch (Exception $e) {
    echo json_encode(['success' => false, 'error' => 'Database error: ' . $e->getMessage()]);
}
?>
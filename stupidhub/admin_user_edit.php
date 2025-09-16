<?php
require_once 'main_db.php';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $id = intval($_POST['id']);
    $username = $_POST['username'];
    $db_name = $_POST['db_name'];
    $n8n_webhook = $_POST['n8n_webhook'];
    $conn = getMainDbConnection();
    if (!empty($_POST['password'])) {
        $password = password_hash($_POST['password'], PASSWORD_DEFAULT);
        $stmt = $conn->prepare('UPDATE users SET username=?, password=?, db_name=?, n8n_webhook=? WHERE id=?');
        $stmt->bind_param('ssssi', $username, $password, $db_name, $n8n_webhook, $id);
    } else {
        $stmt = $conn->prepare('UPDATE users SET username=?, db_name=?, n8n_webhook=? WHERE id=?');
        $stmt->bind_param('sssi', $username, $db_name, $n8n_webhook, $id);
    }
    $success = $stmt->execute();
    $conn->close();
    if ($success) {
        echo json_encode(['success' => true]);
    } else {
        echo json_encode(['success' => false, 'error' => $conn->error]);
    }
    exit;
}
echo json_encode(['success' => false, 'error' => 'Invalid request method']); 
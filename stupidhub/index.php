<?php
session_start();
require_once 'main_db.php';
$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = $_POST['username'];
    $password = $_POST['password'];
    $conn = getMainDbConnection();
    
    // On r�cup�re � la fois l'id et le hash du mot de passe
    $stmt = $conn->prepare('SELECT id, password FROM users WHERE BINARY username=?'); // Case-sensitive exact match
    $stmt->bind_param('s', $username);
    $stmt->execute();
    
    // Bind des r�sultats
    $stmt->bind_result($id, $hash);
    
    if ($stmt->fetch() && password_verify($password, $hash)) {
        $_SESSION['username'] = $username;
        $_SESSION['id'] = $id; // On stocke l'id dans la session
        header('Location: dashboard.php');
        exit;
    } else {
        $error = 'Invalid credentials';
    }
    $conn->close();
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login - Telegram Hub</title>
    <link rel="stylesheet" href="styles.css">
</head>
<body class="login-bg">
    <div class="login-container">
        <h2>Telegram Hub Login</h2>
        <p style="font-size:0.9rem;color:#888;margin-bottom:1rem;">Username and password are case-sensitive</p>
        <?php if ($error): ?><div class="error"><?= $error ?></div><?php endif; ?>
        <form method="post">
            <input type="text" name="username" placeholder="Username" required><br>
            <input type="password" name="password" placeholder="Password" required><br>
            <button type="submit">Login</button>
        </form>
    </div>
</body>
</html> 
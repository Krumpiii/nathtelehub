<?php
session_start();
require_once 'main_db.php';
if (!isset($_SESSION['admin_logged_in']) || !$_SESSION['admin_logged_in']) {
    header('Location: admin_login.php');
    exit;
}
$username = isset($_SESSION['admin_username']) ? $_SESSION['admin_username'] : '';
$is_admin = 0;
if ($username) {
    $mainConn = getMainDbConnection();
    $stmt = $mainConn->prepare('SELECT is_admin FROM users WHERE BINARY username=?');
    $stmt->bind_param('s', $username);
    $stmt->execute();
    $stmt->bind_result($is_admin);
    $stmt->fetch();
    $mainConn->close();
}
$conn = getMainDbConnection();
$error = '';
$success = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = $_POST['username'];
    $password = password_hash($_POST['password'], PASSWORD_DEFAULT);
    $db_name = $_POST['db_name'];
    $n8n_webhook = $_POST['n8n_webhook'];
    $stmt = $conn->prepare('INSERT INTO users (username, password, db_name, n8n_webhook, is_admin) VALUES (?, ?, ?, ?, 0)');
    $stmt->bind_param('ssss', $username, $password, $db_name, $n8n_webhook);
    if ($stmt->execute()) {
        $success = 'User created successfully!';
    } else {
        $error = 'Error creating user: ' . $conn->error;
    }
}
$users = $conn->query('SELECT * FROM users');
$user_count = $users->num_rows;
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>User Management - Admin Panel</title>
    <link rel="stylesheet" href="styles.css">
    <style>
    .sidebar-admin-btn {
        display: block;
        margin-bottom: 1.2rem;
        padding: 0.5rem 1rem;
        border-radius: 8px;
        background: #2d5fff;
        color: #fff;
        text-align: center;
        font-weight: 600;
        text-decoration: none;
        transition: background 0.18s;
    }
    .sidebar-divider {
        border: none;
        border-top: 1.5px solid #232946;
        margin: 0 0 1.1rem 0;
    }
    .card {
        background: #20222b;
        border-radius: 10px;
        box-shadow: 0 1.5px 8px #0004;
        padding: 1.2rem 1.3rem 1rem 1.3rem;
        margin: 1.2rem 0 2rem 0;
        max-width: 350px;
        min-width: 220px;
        border: 1px solid #232946;
        display: flex;
        flex-direction: column;
        align-items: stretch;
        gap: 0.7rem;
    }
    .card .form-title {
        display: none;
    }
    .form-title {
        font-size: 1.08rem;
        font-weight: 700;
        color: #232946;
        margin-bottom: 0.5rem;
        letter-spacing: 0.2px;
        text-align: center;
    }
    .form-divider {
        border: none;
        border-top: 1px solid #e0e0e0;
        margin: 0.7rem 0 1.1rem 0;
    }
    .user-form {
        display: flex;
        flex-direction: column;
        gap: 0.7rem;
        width: 100%;
        align-items: stretch;
    }
    .user-form-row {
        display: flex;
        flex-direction: column;
        gap: 0.5rem;
        width: 100%;
    }
    .user-form label {
        font-size: 0.97rem;
        color: #b0b8c1;
        margin-bottom: 0.18rem;
        font-weight: 500;
        letter-spacing: 0.1px;
        display: block;
    }
    .user-form input[type="text"],
    .user-form input[type="password"] {
        width: 100%;
        max-width: 100%;
        padding: 0.45rem 0.7rem;
        border-radius: 6px;
        border: 1.2px solid #232946;
        font-size: 0.97rem;
        background: #262a36;
        color: #e0e0e0;
        transition: border 0.18s, box-shadow 0.18s, background 0.18s;
        box-shadow: 0 1px 4px #0002;
        box-sizing: border-box;
    }
    .user-form input[type="text"]:focus,
    .user-form input[type="password"]:focus {
        outline: none;
        border: 1.2px solid #2d5fff;
        background: #232946;
        box-shadow: 0 0 0 2px #2d5fff22;
    }
    .user-form input[type="checkbox"] {
        width: auto;
        margin-right: 0.5rem;
    }
    .user-form .form-actions {
        align-items: flex-end;
        margin-top: 0;
        gap: 0.7rem;
    }
    .user-form .form-actions button {
        flex: 1 1 0;
        min-width: 0;
        max-width: 100%;
    }
    .user-form button {
        padding: 0.45rem 1.1rem;
        border-radius: 7px;
        font-size: 0.97rem;
        font-weight: 600;
        background: #2d5fff;
        color: #fff;
        border: none;
        box-shadow: 0 1px 4px #2d5fff22;
        transition: background 0.18s, color 0.18s, box-shadow 0.18s;
    }
    .user-form button:hover, .user-form button:focus {
        background: #1a3fa6;
        color: #fff;
        box-shadow: 0 2px 8px #2d5fff33;
    }
    @media (max-width: 900px) {
        .card, .user-form, .user-form-row {
            flex-direction: column;
            gap: 0.7rem;
            align-items: stretch;
        }
        .user-form input[type="text"], .user-form input[type="password"] {
            max-width: 100%;
        }
        .user-form .form-actions {
            margin-left: 0;
        }
    }
    .user-actions {
        display: flex;
        gap: 0.5rem;
        justify-content: center;
    }
    .user-edit-btn, .user-delete-btn {
        background: none;
        border: none;
        padding: 0.1rem 0.2rem;
        cursor: pointer;
        vertical-align: middle;
        outline: none;
        transition: color 0.15s;
    }
    .user-edit-btn svg path {
        transition: stroke 0.15s;
    }
    .user-edit-btn:hover svg path {
        stroke: #00eaff;
    }
    .user-delete-btn svg path {
        transition: stroke 0.15s;
    }
    .user-delete-btn:hover svg path {
        stroke: #ff1744;
    }
    </style>
</head>
<body>
    <div class="sidebar">
        <h2>Admin Panel</h2>
        <hr class="sidebar-divider" />
        <div class="sidebar-welcome">
            Welcome, <b><?= htmlspecialchars($username) ?></b>.<br>
            We're currently taking care of <b><?= $user_count ?></b> client<?= $user_count == 1 ? '' : 's' ?>.
        </div>
        <?php if ($is_admin): ?>
        <a href="dashboard.php" class="sidebar-admin-btn">Go to Dashboard</a>
        <?php endif; ?>
        <ul>
            <li><a href="admin.php">All Bookings</a></li>
            <li><a href="admin_users.php" class="active">User Management</a></li>
            <li><a href="admin_logout.php">Logout</a></li>
        </ul>
    </div>
    <div class="main-content">
        <h3>User Management</h3>
        <?php if ($error): ?><div class="error"><?= $error ?></div><?php endif; ?>
        <?php if ($success): ?><div class="success"><?= $success ?></div><?php endif; ?>
        <h4 style="margin-top:2.2rem;display:flex;align-items:center;gap:0.7rem;">All Users
            <button id="open-add-user-modal" title="Add New User" style="background:#19c37d;border:none;padding:0.3rem 0.5rem;border-radius:6px;cursor:pointer;display:flex;align-items:center;justify-content:center;">
                <svg width="18" height="18" viewBox="0 0 20 20" fill="none"><path d="M10 4V16M4 10H16" stroke="#fff" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/></svg>
            </button>
        </h4>
        <div id="add-user-modal" style="display:none;position:fixed;top:0;left:0;width:100vw;height:100vh;background:rgba(24,26,32,0.85);z-index:1000;align-items:center;justify-content:center;">
            <div style="display:flex;align-items:center;justify-content:center;width:100vw;height:100vh;">
                <div class="card">
                    <div class="form-title">Add New User</div>
                  
                    <form method="post" class="user-form" autocomplete="off">
                        <div class="user-form-row">
                            <div>
                                <label for="username">Username</label>
                                <input type="text" name="username" id="username" placeholder="Username" required>
                            </div>
                            <div>
                                <label for="password">Password</label>
                                <input type="password" name="password" id="password" placeholder="Password" required>
                            </div>
                            <div>
                                <label for="db_name">Database Name</label>
                                <input type="text" name="db_name" id="db_name" placeholder="Database Name" required>
                            </div>
                            <div>
                                <label for="n8n_webhook">n8n Webhook</label>
                                <input type="text" name="n8n_webhook" id="n8n_webhook" placeholder="n8n Webhook URL" required>
                            </div>

                        </div>
                        <div class="form-actions">
                            <button type="submit">Create User</button>
                            <button type="button" id="close-add-user-modal" style="margin-left:0.7rem;background:#232946;">Cancel</button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
        <script>
        document.getElementById('open-add-user-modal').onclick = function() {
            document.getElementById('add-user-modal').style.display = 'flex';
        };
        document.getElementById('close-add-user-modal').onclick = function() {
            document.getElementById('add-user-modal').style.display = 'none';
        };
        </script>
        <table>
            <tr><th>ID</th><th>Username</th><th>Database</th><th>Webhook</th><th>Actions</th></tr>
            <?php while ($row = $users->fetch_assoc()): ?>
                <tr data-n8n-webhook="<?= htmlspecialchars($row['n8n_webhook']) ?>">
                    <td><?= $row['id'] ?></td>
                    <td><?= htmlspecialchars($row['username']) ?></td>
                    <td><?= htmlspecialchars($row['db_name']) ?></td>
                    <td style="max-width:180px;overflow-x:auto;word-break:break-all;"><?= htmlspecialchars($row['n8n_webhook']) ?></td>
                    <td class="user-actions">
                        <button class="user-edit-btn" data-user-id="<?= $row['id'] ?>" title="Edit user"><svg width="16" height="16" viewBox="0 0 20 20" fill="none"><path d="M4 13.5V16h2.5l7.1-7.1a1 1 0 0 0 0-1.4l-2.1-2.1a1 1 0 0 0-1.4 0L4 13.5z" stroke="#00eaff" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"/></svg></button>
                        <button class="user-delete-btn" data-user-id="<?= $row['id'] ?>" title="Delete user"><svg width="16" height="16" viewBox="0 0 20 20" fill="none"><path d="M6 8V15M10 8V15M14 8V15M3 5H17M8 5V3H12V5" stroke="#ff3c7e" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"/></svg></button>
                    </td>
                </tr>
            <?php endwhile; ?>
        </table>
        <!-- Edit User Modal -->
        <div id="edit-user-modal" style="display:none;position:fixed;top:0;left:0;width:100vw;height:100vh;background:rgba(24,26,32,0.85);z-index:1000;align-items:center;justify-content:center;">
            <div style="display:flex;align-items:center;justify-content:center;width:100vw;height:100vh;">
                <div class="card">
                    <div class="form-title">Edit User</div>
                    <form id="edit-user-form" class="user-form" autocomplete="off">
                        <input type="hidden" name="edit_user_id" id="edit_user_id">
                        <div class="user-form-row">
                            <div>
                                <label for="edit_username">Username</label>
                                <input type="text" name="edit_username" id="edit_username" required>
                            </div>
                            <div>
                                <label for="edit_password">Password (leave blank to keep current)</label>
                                <input type="password" name="edit_password" id="edit_password">
                            </div>
                            <div>
                                <label for="edit_db_name">Database Name</label>
                                <input type="text" name="edit_db_name" id="edit_db_name" required>
                            </div>
                            <div>
                                <label for="edit_n8n_webhook">n8n Webhook</label>
                                <input type="text" name="edit_n8n_webhook" id="edit_n8n_webhook" placeholder="n8n Webhook URL" required>
                            </div>
                        </div>

                        <div class="form-actions">
                            <button type="button" id="edit-user-cancel" style="background:#232946;">Cancel</button>
                            <button type="submit">Save</button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
    <script src="admin_users.js"></script>
</body>
</html> 
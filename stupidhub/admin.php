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
// Fetch all users and their databases
$conn = getMainDbConnection();
$users = $conn->query('SELECT * FROM users');
$userDbs = [];
while ($row = $users->fetch_assoc()) {
    $userDbs[] = $row;
}
$user_count = count($userDbs);
$conn->close();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Panel - Telegram Hub</title>
    <link rel="stylesheet" href="styles.css">
    <script>
    window.CURRENT_USERNAME = <?= json_encode($username) ?>;
    </script>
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
    .admin-bookings-group {
        margin-bottom: 2.2rem;
        background: #181a20;
        border-radius: 10px;
        box-shadow: 0 2px 16px #0004;
        padding: 1.2rem 1.2rem 0.7rem 1.2rem;
    }
    .admin-bookings-header {
        display: flex;
        align-items: center;
        justify-content: space-between;
        cursor: pointer;
        font-size: 1.08rem;
        color: #00eaff;
        font-weight: 600;
        margin-bottom: 0.7rem;
    }
    .admin-bookings-header .count {
        color: #00ffb3;
        font-size: 0.98rem;
        font-weight: 500;
        margin-left: 1.2rem;
    }
    .admin-bookings-grid {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(260px, 1fr));
        gap: 1.2rem;
        margin-bottom: 1.2rem;
        margin-top: 0.7rem;
    }
    .admin-booking-card {
        background: #20222b;
        border-radius: 10px;
        border: 1px solid #232946;
        padding: 1.1rem 1.1rem 0.9rem 1.1rem;
        display: flex;
        flex-direction: column;
        gap: 0.6rem;
        min-width: 0;
        font-size: 0.97rem;
    }
    .admin-booking-card .title {
        color: #00eaff;
        font-size: 1.05rem;
        font-weight: 600;
        margin-bottom: 0.2rem;
    }
    .admin-booking-card .details {
        color: #e0e0e0;
        opacity: 0.93;
    }
    .admin-bookings-collapse {
        display: none;
    }
    .admin-bookings-group.open .admin-bookings-collapse {
        display: block;
        animation: fadeIn 0.4s;
    }
    .admin-bookings-header .arrow {
        font-size: 1.1rem;
        margin-right: 0.5rem;
        transition: transform 0.2s;
    }
    .admin-bookings-group.open .admin-bookings-header .arrow {
        transform: rotate(90deg);
    }
    @keyframes fadeIn {
        from { opacity: 0; transform: translateY(10px); }
        to { opacity: 1; transform: translateY(0); }
    }
    </style>
</head>
<body>
    <!-- Mobile Navigation -->
    <nav class="mobile-nav">
        <ul>
            <li><a href="admin.php" class="active">All Bookings</a></li>
            <li><a href="admin_users.php">User Management</a></li>
            <li><a href="admin_logout.php">Logout</a></li>
        </ul>
    </nav>
    
    <div class="sidebar" id="sidebar">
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
            <li><a href="admin.php" class="active">All Bookings</a></li>
            <li><a href="admin_users.php">User Management</a></li>
            <li><a href="admin_logout.php">Logout</a></li>
        </ul>
    </div>
    <div class="main-content">
        <h3>All Orders (All Databases)</h3>
        <div id="all-bookings-list">
            <?php
            foreach ($userDbs as $user) {
                $db = $user['db_name'];
                $userLabel = htmlspecialchars($user['username']);
                $dbLabel = htmlspecialchars($db);
                $userConn = new mysqli('localhost', 'root', '', $db); // Adjust credentials as needed
                if ($userConn->connect_error) {
                    echo '<div class="error">Could not connect to ' . $dbLabel . '</div>';
                    continue;
                }
                $res = $userConn->query('SELECT id, guest_name, platform, details FROM bookings ORDER BY id DESC LIMIT 100');
                $bookings = [];
                while ($res && ($row = $res->fetch_assoc())) {
                    $bookings[] = $row;
                }
                $count = count($bookings);
                echo '<div class="admin-bookings-group" data-db="' . $dbLabel . '">';
                echo '<div class="admin-bookings-header" onclick="this.parentNode.classList.toggle(\'open\')">'
                    .'<span class="arrow">&#9654;</span>'
                    .'Orders for <b>' . $dbLabel . '</b> (User: <b>' . $userLabel . '</b>)'
                    .'<span class="count">' . $count . ' booking' . ($count == 1 ? '' : 's') . '</span>'
                    .'</div>';
                echo '<div class="admin-bookings-collapse">';
                if ($count > 0) {
                    echo '<div class="admin-bookings-grid">';
                    foreach ($bookings as $b) {
                        echo '<div class="admin-booking-card">';
                        echo '<div class="title"><b>' . htmlspecialchars($b['guest_name']) . '</b> (' . htmlspecialchars($b['platform']) . ')</div>';
                        echo '<div class="details">' . htmlspecialchars($b['details']) . '</div>';
                        echo '</div>';
                    }
                    echo '</div>';
                } else {
                    echo '<div style="color:#888;">No bookings found.</div>';
                }
                echo '</div>';
                echo '</div>';
                $userConn->close();
            }
            ?>
        </div>
    </div>
    <script>
    // Collapse/expand booking groups
    document.querySelectorAll('.admin-bookings-header').forEach(function(header) {
        header.onclick = function() {
            header.parentNode.classList.toggle('open');
        };
    });
    // Open the first group by default
    document.addEventListener('DOMContentLoaded', function() {
        var first = document.querySelector('.admin-bookings-group');
        if (first) first.classList.add('open');
    });
    </script>
</body>
</html> 
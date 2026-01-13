<?php
session_start();

// Include database connection
$conn = include 'db_connect.php';

// Simple admin authentication (you can enhance this)
$ADMIN_USERNAME = 'admin';
$ADMIN_PASSWORD = 'admin123'; // Change this!

// Check if admin is logged in
if (!isset($_SESSION['admin_logged_in'])) {
    // Show login form
    if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['admin_login'])) {
        $username = $_POST['username'] ?? '';
        $password = $_POST['password'] ?? '';
        
        if ($username === $ADMIN_USERNAME && $password === $ADMIN_PASSWORD) {
            $_SESSION['admin_logged_in'] = true;
            header("Location: admin.php");
            exit();
        } else {
            $error = "Invalid admin credentials";
        }
    }
    ?>
    <!DOCTYPE html>
    <html lang="en">
    <head>
        <meta charset="UTF-8">
        <meta name="viewport" content="width=device-width, initial-scale=1.0">
        <title>Admin Login</title>
        <style>
            * {
                margin: 0;
                padding: 0;
                box-sizing: border-box;
            }
            body {
                font-family: Arial, sans-serif;
                background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
                min-height: 100vh;
                display: flex;
                justify-content: center;
                align-items: center;
            }
            .admin-login {
                background: white;
                padding: 40px;
                border-radius: 10px;
                box-shadow: 0 10px 25px rgba(0, 0, 0, 0.2);
                width: 100%;
                max-width: 400px;
            }
            h2 {
                text-align: center;
                color: #333;
                margin-bottom: 30px;
            }
            .form-group {
                margin-bottom: 20px;
            }
            label {
                display: block;
                margin-bottom: 8px;
                color: #555;
                font-weight: 500;
            }
            input[type="text"],
            input[type="password"] {
                width: 100%;
                padding: 12px;
                border: 1px solid #ddd;
                border-radius: 5px;
                font-size: 14px;
            }
            button {
                width: 100%;
                padding: 12px;
                background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
                color: white;
                border: none;
                border-radius: 5px;
                font-size: 16px;
                font-weight: 600;
                cursor: pointer;
            }
            .error {
                background-color: #fee;
                color: #c33;
                padding: 10px;
                border-radius: 5px;
                margin-bottom: 20px;
                text-align: center;
            }
        </style>
    </head>
    <body>
        <div class="admin-login">
            <h2>Admin Login</h2>
            <?php if (isset($error)) echo '<div class="error">' . $error . '</div>'; ?>
            <form method="POST">
                <div class="form-group">
                    <label for="username">Username</label>
                    <input type="text" id="username" name="username" required>
                </div>
                <div class="form-group">
                    <label for="password">Password</label>
                    <input type="password" id="password" name="password" required>
                </div>
                <button type="submit" name="admin_login">Login</button>
            </form>
        </div>
    </body>
    </html>
    <?php
    exit();
}

// Admin is logged in - show logs
$sql = "SELECT id, email, login_time, logout_time, latitude, longitude FROM login_logs ORDER BY login_time DESC";
$result = $conn->query($sql);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Dashboard - Login Logs</title>
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }
        body {
            font-family: Arial, sans-serif;
            background: #f5f5f5;
            padding: 20px;
        }
        .container {
            max-width: 1200px;
            margin: 0 auto;
            background: white;
            padding: 30px;
            border-radius: 10px;
            box-shadow: 0 2px 10px rgba(0, 0, 0, 0.1);
        }
        h1 {
            color: #333;
            margin-bottom: 20px;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }
        .logout-btn {
            padding: 10px 20px;
            background: #c33;
            color: white;
            text-decoration: none;
            border-radius: 5px;
            font-size: 14px;
        }
        .logout-btn:hover {
            background: #a22;
        }
        table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 20px;
        }
        th, td {
            padding: 12px;
            text-align: left;
            border-bottom: 1px solid #ddd;
        }
        th {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            font-weight: 600;
        }
        tr:hover {
            background-color: #f9f9f9;
        }
        .active {
            color: #3c3;
            font-weight: bold;
        }
        .logged-out {
            color: #c33;
        }
        .no-data {
            text-align: center;
            padding: 40px;
            color: #999;
        }
        .stats {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 20px;
            margin-bottom: 30px;
        }
        .stat-card {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            padding: 20px;
            border-radius: 10px;
            text-align: center;
        }
        .stat-card h3 {
            font-size: 32px;
            margin-bottom: 5px;
        }
        .stat-card p {
            font-size: 14px;
            opacity: 0.9;
        }
    </style>
</head>
<body>
    <div class="container">
        <h1>
            <span>Login Logs Dashboard</span>
            <a href="?logout_admin=1" class="logout-btn">Logout</a>
        </h1>
        
        <?php
        // Handle admin logout
        if (isset($_GET['logout_admin'])) {
            session_destroy();
            header("Location: admin.php");
            exit();
        }
        
        // Calculate statistics
        $totalLogins = $result->num_rows;
        $activeUsers = $conn->query("SELECT COUNT(*) as count FROM login_logs WHERE logout_time IS NULL")->fetch_assoc()['count'];
        $todayLogins = $conn->query("SELECT COUNT(*) as count FROM login_logs WHERE DATE(login_time) = CURDATE()")->fetch_assoc()['count'];
        ?>
        
        <div class="stats">
            <div class="stat-card">
                <h3><?php echo $totalLogins; ?></h3>
                <p>Total Logins</p>
            </div>
            <div class="stat-card">
                <h3><?php echo $activeUsers; ?></h3>
                <p>Currently Active</p>
            </div>
            <div class="stat-card">
                <h3><?php echo $todayLogins; ?></h3>
                <p>Today's Logins</p>
            </div>
        </div>
        
        <?php if ($result->num_rows > 0): ?>
            <table>
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Email</th>
                        <th>Login Time</th>
                        <th>Logout Time</th>
                        <th>Duration</th>
                        <th>Location</th>
                        <th>Status</th>
                    </tr>
                </thead>
                <tbody>
                    <?php while ($row = $result->fetch_assoc()): ?>
                        <tr>
                            <td><?php echo $row['id']; ?></td>
                            <td><?php echo htmlspecialchars($row['email']); ?></td>
                            <td><?php echo $row['login_time']; ?></td>
                            <td>
                                <?php 
                                if ($row['logout_time']) {
                                    echo $row['logout_time'];
                                } else {
                                    echo '<span class="active">Still Active</span>';
                                }
                                ?>
                            </td>
                            <td>
                                <?php
                                if ($row['logout_time']) {
                                    $login = new DateTime($row['login_time']);
                                    $logout = new DateTime($row['logout_time']);
                                    $interval = $login->diff($logout);
                                    echo $interval->format('%h hrs %i min');
                                } else {
                                    echo '-';
                                }
                                ?>
                            </td>
                            <td>
                                <?php 
                                if ($row['latitude'] && $row['longitude']) {
                                    echo round($row['latitude'], 4) . ', ' . round($row['longitude'], 4);
                                } else {
                                    echo '-';
                                }
                                ?>
                            </td>
                            <td>
                                <?php
                                if ($row['logout_time']) {
                                    echo '<span class="logged-out">Logged Out</span>';
                                } else {
                                    echo '<span class="active">Active</span>';
                                }
                                ?>
                            </td>
                        </tr>
                    <?php endwhile; ?>
                </tbody>
            </table>
        <?php else: ?>
            <div class="no-data">No login logs available</div>
        <?php endif; ?>
    </div>
</body>
</html>
<?php $conn->close(); ?>

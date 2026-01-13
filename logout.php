<?php
session_start();

// Include database connection
$conn = include 'db_connect.php';

if (isset($_SESSION['user_email']) && isset($_SESSION['login_id'])) {
    $loginId = $_SESSION['login_id'];
    $logoutTime = date('Y-m-d H:i:s');
    
    // Update logout time in login_logs table
    $sql = "UPDATE login_logs SET logout_time = ? WHERE id = ?";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("si", $logoutTime, $loginId);
    $stmt->execute();
    $stmt->close();
    
    // Destroy session
    session_unset();
    session_destroy();
    
    // Redirect to login page
    header("Location: login.php?logout=success");
    exit();
} else {
    // No session, redirect to login
    header("Location: login.php");
    exit();
}
?>

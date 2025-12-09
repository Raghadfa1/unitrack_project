<?php
require_once 'config.php';

// Check if user is logged in
if (isset($_SESSION['user_id'])) {
    header('Location: dashboard.php');
    exit();
}

// Create database on first access
if (!file_exists('database_created.flag')) {
    require_once 'create_database.php';
    createDatabaseAndTables();
    file_put_contents('database_created.flag', 'true');
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>UniTrack - Student Task Manager</title>
    <link rel="stylesheet" href="style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
</head>
<body>
    <div class="container">
        <div class="welcome-section">
            <div class="logo">
                <i class="fas fa-tasks"></i>
                <h1>UniTrack</h1>
            </div>
            <p class="tagline">Your Intelligent Academic Task Manager</p>
            <p class="description">Stay organized, meet deadlines, and reduce stress with UniTrack's smart task management system designed specifically for students.</p>
            
            <div class="features">
                <div class="feature">
                    <i class="fas fa-calendar-alt"></i>
                    <h3>Calendar View</h3>
                    <p>View tasks in daily, weekly, or monthly layout</p>
                </div>
                <div class="feature">
                    <i class="fas fa-bell"></i>
                    <h3>Smart Reminders</h3>
                    <p>Never miss a deadline with customizable alerts</p>
                </div>
                <div class="feature">
                    <i class="fas fa-chart-pie"></i>
                    <h3>Progress Tracking</h3>
                    <p>Monitor your academic progress</p>
                </div>
            </div>
            
            <div class="auth-buttons">
                <a href="login.php" class="btn btn-primary">
                    <i class="fas fa-sign-in-alt"></i> Login
                </a>
                <a href="register.php" class="btn btn-secondary">
                    <i class="fas fa-user-plus"></i> Register
                </a>
            </div>
        </div>
    </div>
</body>
</html>
<?php
session_start();

// Database configuration
define('DB_HOST', 'localhost');
define('DB_USER', 'root');
define('DB_PASS', '');
define('DB_NAME', 'unitrack_db');

// Application settings
define('APP_NAME', 'UniTrack');
define('BASE_URL', 'http://localhost/unitrack/');

// Create database connection
function getDBConnection() {
    try {
        $conn = new mysqli(DB_HOST, DB_USER, DB_PASS);
        
        if ($conn->connect_error) {
            throw new Exception("Connection failed: " . $conn->connect_error);
        }
        
        return $conn;
    } catch (Exception $e) {
        die("Database connection failed: " . $e->getMessage());
    }
}

function getUserTasks($user_id, $status = null) {
    $conn = new mysqli(DB_HOST, DB_USER, DB_PASS, DB_NAME);
    
    $query = "SELECT * FROM tasks WHERE user_id = ?";
    if ($status) {
        $query .= " AND status = ? ORDER BY due_date ASC, priority DESC";
        $stmt = $conn->prepare($query);
        $stmt->bind_param("is", $user_id, $status);
    } else {
        $query .= " ORDER BY due_date ASC, priority DESC";
        $stmt = $conn->prepare($query);
        $stmt->bind_param("i", $user_id);
    }
    
    $stmt->execute();
    $result = $stmt->get_result();
    $tasks = $result->fetch_all(MYSQLI_ASSOC);
    
    $stmt->close();
    $conn->close();
    
    return $tasks;
}

// Get tasks by date range
function getTasksByDateRange($user_id, $start_date, $end_date) {
    $conn = new mysqli(DB_HOST, DB_USER, DB_PASS, DB_NAME);
    
    $query = "SELECT * FROM tasks WHERE user_id = ? AND due_date BETWEEN ? AND ? ORDER BY due_date ASC";
    $stmt = $conn->prepare($query);
    $stmt->bind_param("iss", $user_id, $start_date, $end_date);
    
    $stmt->execute();
    $result = $stmt->get_result();
    $tasks = $result->fetch_all(MYSQLI_ASSOC);
    
    $stmt->close();
    $conn->close();
    
    return $tasks;
}

// Get task statistics
function getTaskStatistics($user_id) {
    $conn = new mysqli(DB_HOST, DB_USER, DB_PASS, DB_NAME);
    
    $stats = [];
    
    // Total tasks
    $stmt = $conn->prepare("SELECT COUNT(*) as count FROM tasks WHERE user_id = ?");
    $stmt->bind_param("i", $user_id);
    $stmt->execute();
    $result = $stmt->get_result();
    $stats['total'] = $result->fetch_assoc()['count'];
    $stmt->close();
    
    // Completed tasks
    $stmt = $conn->prepare("SELECT COUNT(*) as count FROM tasks WHERE user_id = ? AND status = 'completed'");
    $stmt->bind_param("i", $user_id);
    $stmt->execute();
    $result = $stmt->get_result();
    $stats['completed'] = $result->fetch_assoc()['count'];
    $stmt->close();
    
    // Pending tasks
    $stats['pending'] = $stats['total'] - $stats['completed'];
    
    // Tasks by priority
    $stmt = $conn->prepare("SELECT priority, COUNT(*) as count FROM tasks WHERE user_id = ? GROUP BY priority");
    $stmt->bind_param("i", $user_id);
    $stmt->execute();
    $result = $stmt->get_result();
    $stats['by_priority'] = $result->fetch_all(MYSQLI_ASSOC);
    $stmt->close();
    
    // Tasks by category
    $stmt = $conn->prepare("SELECT category, COUNT(*) as count FROM tasks WHERE user_id = ? GROUP BY category");
    $stmt->bind_param("i", $user_id);
    $stmt->execute();
    $result = $stmt->get_result();
    $stats['by_category'] = $result->fetch_all(MYSQLI_ASSOC);
    $stmt->close();
    
    // Completion rate
    $stats['completion_rate'] = $stats['total'] > 0 ? round(($stats['completed'] / $stats['total']) * 100) : 0;
    
    // Tasks due this week
    $start_week = date('Y-m-d', strtotime('monday this week'));
    $end_week = date('Y-m-d', strtotime('sunday this week'));
    $stmt = $conn->prepare("SELECT COUNT(*) as count FROM tasks WHERE user_id = ? AND due_date BETWEEN ? AND ? AND status = 'pending'");
    $stmt->bind_param("iss", $user_id, $start_week, $end_week);
    $stmt->execute();
    $result = $stmt->get_result();
    $stats['due_this_week'] = $result->fetch_assoc()['count'];
    $stmt->close();
    
    // Overdue tasks
    $today = date('Y-m-d');
    $stmt = $conn->prepare("SELECT COUNT(*) as count FROM tasks WHERE user_id = ? AND due_date < ? AND status = 'pending'");
    $stmt->bind_param("is", $user_id, $today);
    $stmt->execute();
    $result = $stmt->get_result();
    $stats['overdue'] = $result->fetch_assoc()['count'];
    $stmt->close();
    
    $conn->close();
    
    return $stats;
}

// Get monthly completion trend
function getMonthlyTrend($user_id) {
    $conn = new mysqli(DB_HOST, DB_USER, DB_PASS, DB_NAME);
    
    $query = "SELECT 
                DATE_FORMAT(created_at, '%Y-%m') as month,
                COUNT(*) as total_tasks,
                SUM(CASE WHEN status = 'completed' THEN 1 ELSE 0 END) as completed_tasks
              FROM tasks 
              WHERE user_id = ? 
              GROUP BY DATE_FORMAT(created_at, '%Y-%m')
              ORDER BY month DESC
              LIMIT 6";
    
    $stmt = $conn->prepare($query);
    $stmt->bind_param("i", $user_id);
    $stmt->execute();
    $result = $stmt->get_result();
    $trends = $result->fetch_all(MYSQLI_ASSOC);
    
    $stmt->close();
    $conn->close();
    
    return $trends;
}
?>
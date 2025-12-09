<?php
require_once 'config.php';

if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit();
}

// Get current month and year
$month = isset($_GET['month']) ? intval($_GET['month']) : date('n');
$year = isset($_GET['year']) ? intval($_GET['year']) : date('Y');

// Adjust if month is out of range
if ($month < 1) {
    $month = 12;
    $year--;
} elseif ($month > 12) {
    $month = 1;
    $year++;
}

// Get first day of month
$first_day = mktime(0, 0, 0, $month, 1, $year);
$days_in_month = date('t', $first_day);
$month_name = date('F', $first_day);
$day_of_week = date('w', $first_day);

// Adjust for Sunday start (0 = Sunday)
$day_of_week = $day_of_week == 0 ? 7 : $day_of_week;

// Get tasks for the month
$start_date = date('Y-m-01', $first_day);
$end_date = date('Y-m-t', $first_day);
$tasks = getTasksByDateRange($_SESSION['user_id'], $start_date, $end_date);

// Group tasks by day
$tasks_by_day = [];
foreach ($tasks as $task) {
    $day = date('j', strtotime($task['due_date']));
    if (!isset($tasks_by_day[$day])) {
        $tasks_by_day[$day] = [];
    }
    $tasks_by_day[$day][] = $task;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Calendar - UniTrack</title>
    <link rel="stylesheet" href="style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        .calendar-container {
            background: white;
            border-radius: var(--border-radius);
            padding: 2rem;
            box-shadow: var(--shadow);
        }
        
        .calendar-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 2rem;
        }
        
        .calendar-nav {
            display: flex;
            align-items: center;
            gap: 1rem;
        }
        
        .calendar-nav h2 {
            min-width: 200px;
            text-align: center;
        }
        
        .weekdays {
            display: grid;
            grid-template-columns: repeat(7, 1fr);
            gap: 1px;
            margin-bottom: 1rem;
        }
        
        .weekday {
            text-align: center;
            padding: 1rem;
            background: var(--primary);
            color: white;
            font-weight: 600;
        }
        
        .calendar-grid {
            display: grid;
            grid-template-columns: repeat(7, 1fr);
            gap: 1px;
            background: var(--gray-light);
            border: 1px solid var(--gray-light);
        }
        
        .calendar-day {
            min-height: 120px;
            background: white;
            padding: 0.5rem;
            border: 1px solid var(--gray-light);
            position: relative;
        }
        
        .day-number {
            font-weight: bold;
            margin-bottom: 0.5rem;
        }
        
        .today .day-number {
            background: var(--primary);
            color: white;
            width: 30px;
            height: 30px;
            display: flex;
            align-items: center;
            justify-content: center;
            border-radius: 50%;
        }
        
        .day-tasks {
            overflow-y: auto;
            max-height: 80px;
        }
        
        .day-task {
            font-size: 0.8rem;
            padding: 0.25rem 0.5rem;
            margin-bottom: 0.25rem;
            border-radius: 4px;
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
        }
        
        .task-priority-high {
            background: #ffeaea;
            border-left: 3px solid var(--danger);
        }
        
        .task-priority-medium {
            background: #fff3cd;
            border-left: 3px solid #ffc107;
        }
        
        .task-priority-low {
            background: #d4edda;
            border-left: 3px solid var(--success);
        }
        
        .other-month {
            background: #f8f9fa;
            color: var(--gray);
        }
        
        .calendar-legend {
            display: flex;
            gap: 2rem;
            margin-top: 2rem;
            padding-top: 1rem;
            border-top: 1px solid var(--gray-light);
        }
        
        .legend-item {
            display: flex;
            align-items: center;
            gap: 0.5rem;
        }
        
        .legend-color {
            width: 20px;
            height: 20px;
            border-radius: 4px;
        }
        
        .legend-high { background: #ffeaea; border-left: 3px solid var(--danger); }
        .legend-medium { background: #fff3cd; border-left: 3px solid #ffc107; }
        .legend-low { background: #d4edda; border-left: 3px solid var(--success); }
    </style>
</head>
<body>
    <div class="dashboard">
        <!-- Sidebar -->
        <div class="sidebar">
            <div class="logo">
                <i class="fas fa-tasks"></i>
                <h2>UniTrack</h2>
            </div>
            
            <div class="user-info">
                <div class="avatar">
                    <i class="fas fa-user-circle"></i>
                </div>
                <h3><?php echo htmlspecialchars($_SESSION['user_name']); ?></h3>
                <p><?php echo htmlspecialchars($_SESSION['user_email']); ?></p>
            </div>
            
            <nav class="sidebar-nav">
                <a href="dashboard.php">
                    <i class="fas fa-home"></i> Dashboard
                </a>
                <a href="add_task.php">
                    <i class="fas fa-plus-circle"></i> Add Task
                </a>
                <a href="calendar.php" class="active">
                    <i class="fas fa-calendar-alt"></i> Calendar
                </a>
                <a href="analytics.php">
                    <i class="fas fa-chart-bar"></i> Analytics
                </a>
                <a href="settings.php">
                    <i class="fas fa-cog"></i> Settings
                </a>
                <a href="logout.php" class="logout">
                    <i class="fas fa-sign-out-alt"></i> Logout
                </a>
            </nav>
        </div>
        
        <!-- Main Content -->
        <div class="main-content">
            <header class="header">
                <h1>Calendar View</h1>
                <div class="header-actions">
                    <button class="btn btn-primary" onclick="location.href='add_task.php'">
                        <i class="fas fa-plus"></i> Add New Task
                    </button>
                </div>
            </header>
            
            <div class="calendar-container">
                <div class="calendar-header">
                    <div class="calendar-nav">
                        <button class="btn btn-outline" onclick="location.href='?month=<?php echo $month-1; ?>&year=<?php echo $year; ?>'">
                            <i class="fas fa-chevron-left"></i> Previous
                        </button>
                        <h2><?php echo $month_name . ' ' . $year; ?></h2>
                        <button class="btn btn-outline" onclick="location.href='?month=<?php echo $month+1; ?>&year=<?php echo $year; ?>'">
                            Next <i class="fas fa-chevron-right"></i>
                        </button>
                    </div>
                    <button class="btn btn-primary" onclick="location.href='?month=<?php echo date('n'); ?>&year=<?php echo date('Y'); ?>'">
                        Current Month
                    </button>
                </div>
                
                <div class="weekdays">
                    <div class="weekday">Monday</div>
                    <div class="weekday">Tuesday</div>
                    <div class="weekday">Wednesday</div>
                    <div class="weekday">Thursday</div>
                    <div class="weekday">Friday</div>
                    <div class="weekday">Saturday</div>
                    <div class="weekday">Sunday</div>
                </div>
                
                <div class="calendar-grid">
                    <?php
                    // Empty cells for days before first day of month
                    for ($i = 1; $i < $day_of_week; $i++) {
                        echo '<div class="calendar-day other-month"></div>';
                    }
                    
                    // Days of the month
                    for ($day = 1; $day <= $days_in_month; $day++) {
                        $is_today = ($day == date('j') && $month == date('n') && $year == date('Y'));
                        $day_class = $is_today ? 'calendar-day today' : 'calendar-day';
                        
                        echo '<div class="' . $day_class . '">';
                        echo '<div class="day-number">' . $day . '</div>';
                        
                        if (isset($tasks_by_day[$day])) {
                            echo '<div class="day-tasks">';
                            foreach ($tasks_by_day[$day] as $task) {
                                $priority_class = 'task-priority-' . $task['priority'];
                                echo '<div class="day-task ' . $priority_class . '" title="' . htmlspecialchars($task['title']) . '">';
                                echo htmlspecialchars(substr($task['title'], 0, 20)) . (strlen($task['title']) > 20 ? '...' : '');
                                echo '</div>';
                            }
                            echo '</div>';
                        }
                        
                        echo '</div>';
                        
                        // New row after Saturday
                        if (($day + $day_of_week - 1) % 7 == 0 && $day != $days_in_month) {
                            echo '</div><div class="calendar-grid">';
                        }
                    }
                    
                    // Empty cells for remaining days
                    $total_cells = ceil(($days_in_month + $day_of_week - 1) / 7) * 7;
                    $remaining_cells = $total_cells - ($days_in_month + $day_of_week - 1);
                    
                    for ($i = 0; $i < $remaining_cells; $i++) {
                        echo '<div class="calendar-day other-month"></div>';
                    }
                    ?>
                </div>
                
                <div class="calendar-legend">
                    <div class="legend-item">
                        <div class="legend-color legend-high"></div>
                        <span>High Priority</span>
                    </div>
                    <div class="legend-item">
                        <div class="legend-color legend-medium"></div>
                        <span>Medium Priority</span>
                    </div>
                    <div class="legend-item">
                        <div class="legend-color legend-low"></div>
                        <span>Low Priority</span>
                    </div>
                    <div class="legend-item">
                        <div style="background: var(--primary); width: 30px; height: 30px; border-radius: 50%;"></div>
                        <span>Today</span>
                    </div>
                </div>
            </div>
        </div>
    </div>
    
    <script src="script.js"></script>
</body>
</html>
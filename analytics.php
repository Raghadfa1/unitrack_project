<?php
require_once 'config.php';

if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit();
}

// Get statistics
$stats = getTaskStatistics($_SESSION['user_id']);
$monthly_trend = getMonthlyTrend($_SESSION['user_id']);

// Prepare data for charts
$priority_data = [];
foreach ($stats['by_priority'] as $item) {
    $priority_data[] = [
        'priority' => ucfirst($item['priority']),
        'count' => $item['count']
    ];
}

$category_data = [];
foreach ($stats['by_category'] as $item) {
    $category_data[] = [
        'category' => ucfirst($item['category']),
        'count' => $item['count']
    ];
}

// Monthly trend for chart
$months = [];
$completed_trend = [];
$total_trend = [];

foreach ($monthly_trend as $trend) {
    $months[] = date('M Y', strtotime($trend['month'] . '-01'));
    $completed_trend[] = $trend['completed_tasks'];
    $total_trend[] = $trend['total_tasks'];
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Analytics - UniTrack</title>
    <link rel="stylesheet" href="style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <style>
        .analytics-container {
            background: white;
            border-radius: var(--border-radius);
            padding: 2rem;
            box-shadow: var(--shadow);
        }
        
        .charts-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(400px, 1fr));
            gap: 2rem;
            margin-top: 2rem;
        }
        
        .chart-container {
            background: white;
            border-radius: var(--border-radius);
            padding: 1.5rem;
            box-shadow: 0 2px 4px rgba(0,0,0,0.1);
        }
        
        .chart-container h3 {
            margin-bottom: 1rem;
            color: var(--dark);
        }
        
        .stats-cards {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 1.5rem;
            margin-bottom: 2rem;
        }
        
        .stat-card-analytics {
            background: white;
            border-radius: var(--border-radius);
            padding: 1.5rem;
            box-shadow: 0 2px 4px rgba(0,0,0,0.1);
            text-align: center;
        }
        
        .stat-card-analytics h3 {
            font-size: 2rem;
            margin-bottom: 0.5rem;
            color: var(--primary);
        }
        
        .stat-card-analytics p {
            color: var(--gray);
            font-size: 0.9rem;
        }
        
        .stat-icon-analytics {
            font-size: 2rem;
            margin-bottom: 1rem;
            color: var(--primary);
        }
        
        .insights {
            background: white;
            border-radius: var(--border-radius);
            padding: 1.5rem;
            margin-top: 2rem;
            box-shadow: 0 2px 4px rgba(0,0,0,0.1);
        }
        
        .insights h3 {
            margin-bottom: 1rem;
            color: var(--dark);
        }
        
        .insight-item {
            display: flex;
            align-items: center;
            gap: 1rem;
            padding: 1rem;
            margin-bottom: 0.5rem;
            background: var(--light);
            border-radius: var(--border-radius);
        }
        
        .insight-icon {
            width: 40px;
            height: 40px;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            font-size: 1.2rem;
        }
        
        .insight-good {
            background: var(--success);
        }
        
        .insight-warning {
            background: #ffc107;
        }
        
        .insight-danger {
            background: var(--danger);
        }
        
        .insight-info {
            background: var(--primary);
        }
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
                <a href="calendar.php">
                    <i class="fas fa-calendar-alt"></i> Calendar
                </a>
                <a href="analytics.php" class="active">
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
                <h1>Analytics & Statistics</h1>
                <div class="header-actions">
                    <button class="btn btn-primary" onclick="window.print()">
                        <i class="fas fa-print"></i> Print Report
                    </button>
                </div>
            </header>
            
            <div class="analytics-container">
                <div class="stats-cards">
                    <div class="stat-card-analytics">
                        <div class="stat-icon-analytics">
                            <i class="fas fa-tasks"></i>
                        </div>
                        <h3><?php echo $stats['total']; ?></h3>
                        <p>Total Tasks</p>
                    </div>
                    
                    <div class="stat-card-analytics">
                        <div class="stat-icon-analytics">
                            <i class="fas fa-check-circle"></i>
                        </div>
                        <h3><?php echo $stats['completed']; ?></h3>
                        <p>Completed Tasks</p>
                    </div>
                    
                    <div class="stat-card-analytics">
                        <div class="stat-icon-analytics">
                            <i class="fas fa-clock"></i>
                        </div>
                        <h3><?php echo $stats['pending']; ?></h3>
                        <p>Pending Tasks</p>
                    </div>
                    
                    <div class="stat-card-analytics">
                        <div class="stat-icon-analytics">
                            <i class="fas fa-percentage"></i>
                        </div>
                        <h3><?php echo $stats['completion_rate']; ?>%</h3>
                        <p>Completion Rate</p>
                    </div>
                    
                    <div class="stat-card-analytics">
                        <div class="stat-icon-analytics">
                            <i class="fas fa-calendar-week"></i>
                        </div>
                        <h3><?php echo $stats['due_this_week']; ?></h3>
                        <p>Due This Week</p>
                    </div>
                    
                    <div class="stat-card-analytics">
                        <div class="stat-icon-analytics">
                            <i class="fas fa-exclamation-triangle"></i>
                        </div>
                        <h3><?php echo $stats['overdue']; ?></h3>
                        <p>Overdue Tasks</p>
                    </div>
                </div>
                
                <div class="charts-grid">
                    <div class="chart-container">
                        <h3>Tasks by Priority</h3>
                        <canvas id="priorityChart" height="250"></canvas>
                    </div>
                    
                    <div class="chart-container">
                        <h3>Tasks by Category</h3>
                        <canvas id="categoryChart" height="250"></canvas>
                    </div>
                    
                    <div class="chart-container" style="grid-column: span 2;">
                        <h3>Monthly Progress Trend</h3>
                        <canvas id="trendChart" height="100"></canvas>
                    </div>
                </div>
                
                <div class="insights">
                    <h3>Performance Insights</h3>
                    
                    <?php
                    // Generate insights based on statistics
                    if ($stats['completion_rate'] >= 80) {
                        echo '<div class="insight-item">
                                <div class="insight-icon insight-good">
                                    <i class="fas fa-trophy"></i>
                                </div>
                                <div>
                                    <h4>Excellent Performance!</h4>
                                    <p>Your completion rate is ' . $stats['completion_rate'] . '%. Keep up the good work!</p>
                                </div>
                              </div>';
                    } elseif ($stats['completion_rate'] >= 60) {
                        echo '<div class="insight-item">
                                <div class="insight-icon insight-info">
                                    <i class="fas fa-thumbs-up"></i>
                                </div>
                                <div>
                                    <h4>Good Progress</h4>
                                    <p>Your completion rate is ' . $stats['completion_rate'] . '%. You\'re on the right track!</p>
                                </div>
                              </div>';
                    } else {
                        echo '<div class="insight-item">
                                <div class="insight-icon insight-warning">
                                    <i class="fas fa-exclamation-triangle"></i>
                                </div>
                                <div>
                                    <h4>Need Improvement</h4>
                                    <p>Your completion rate is ' . $stats['completion_rate'] . '%. Try to complete more tasks on time.</p>
                                </div>
                              </div>';
                    }
                    
                    if ($stats['overdue'] > 0) {
                        echo '<div class="insight-item">
                                <div class="insight-icon insight-danger">
                                    <i class="fas fa-clock"></i>
                                </div>
                                <div>
                                    <h4>Overdue Tasks Alert</h4>
                                    <p>You have ' . $stats['overdue'] . ' overdue tasks. Consider prioritizing these tasks.</p>
                                </div>
                              </div>';
                    }
                    
                    if ($stats['due_this_week'] > 0) {
                        echo '<div class="insight-item">
                                <div class="insight-icon insight-info">
                                    <i class="fas fa-calendar-day"></i>
                                </div>
                                <div>
                                    <h4>Upcoming Deadlines</h4>
                                    <p>You have ' . $stats['due_this_week'] . ' tasks due this week. Plan your time accordingly.</p>
                                </div>
                              </div>';
                    }
                    
                    if ($stats['pending'] > 10) {
                        echo '<div class="insight-item">
                                <div class="insight-icon insight-warning">
                                    <i class="fas fa-tasks"></i>
                                </div>
                                <div>
                                    <h4>High Workload</h4>
                                    <p>You have ' . $stats['pending'] . ' pending tasks. Consider breaking them into smaller tasks.</p>
                                </div>
                              </div>';
                    }
                    ?>
                </div>
            </div>
        </div>
    </div>
    
    <script>
    // Priority Chart
    const priorityCtx = document.getElementById('priorityChart').getContext('2d');
    const priorityChart = new Chart(priorityCtx, {
        type: 'doughnut',
        data: {
            labels: <?php echo json_encode(array_column($priority_data, 'priority')); ?>,
            datasets: [{
                data: <?php echo json_encode(array_column($priority_data, 'count')); ?>,
                backgroundColor: [
                    '#f72585', // High - Red
                    '#ffc107', // Medium - Yellow
                    '#4cc9f0'  // Low - Blue
                ],
                borderWidth: 2
            }]
        },
        options: {
            responsive: true,
            plugins: {
                legend: {
                    position: 'bottom'
                }
            }
        }
    });
    
    // Category Chart
    const categoryCtx = document.getElementById('categoryChart').getContext('2d');
    const categoryChart = new Chart(categoryCtx, {
        type: 'bar',
        data: {
            labels: <?php echo json_encode(array_column($category_data, 'category')); ?>,
            datasets: [{
                label: 'Number of Tasks',
                data: <?php echo json_encode(array_column($category_data, 'count')); ?>,
                backgroundColor: '#4361ee',
                borderColor: '#3a56d4',
                borderWidth: 1
            }]
        },
        options: {
            responsive: true,
            scales: {
                y: {
                    beginAtZero: true,
                    ticks: {
                        stepSize: 1
                    }
                }
            },
            plugins: {
                legend: {
                    display: false
                }
            }
        }
    });
    
    // Trend Chart
    const trendCtx = document.getElementById('trendChart').getContext('2d');
    const trendChart = new Chart(trendCtx, {
        type: 'line',
        data: {
            labels: <?php echo json_encode($months); ?>,
            datasets: [
                {
                    label: 'Total Tasks',
                    data: <?php echo json_encode($total_trend); ?>,
                    borderColor: '#4361ee',
                    backgroundColor: 'rgba(67, 97, 238, 0.1)',
                    tension: 0.4,
                    fill: true
                },
                {
                    label: 'Completed Tasks',
                    data: <?php echo json_encode($completed_trend); ?>,
                    borderColor: '#4cc9f0',
                    backgroundColor: 'rgba(76, 201, 240, 0.1)',
                    tension: 0.4,
                    fill: true
                }
            ]
        },
        options: {
            responsive: true,
            interaction: {
                mode: 'index',
                intersect: false
            },
            scales: {
                y: {
                    beginAtZero: true,
                    ticks: {
                        stepSize: 1
                    }
                }
            }
        }
    });
    </script>
    
    <script src="script.js"></script>
</body>
</html>
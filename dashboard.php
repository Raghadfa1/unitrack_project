<?php
require_once 'config.php';

if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit();
}

// Get user's tasks
$pending_tasks = getUserTasks($_SESSION['user_id'], 'pending');
$completed_tasks = getUserTasks($_SESSION['user_id'], 'completed');

// Statistics
$total_tasks = count($pending_tasks) + count($completed_tasks);
$completion_rate = $total_tasks > 0 ? round((count($completed_tasks) / $total_tasks) * 100) : 0;

// Get upcoming tasks (next 7 days)
$conn = new mysqli(DB_HOST, DB_USER, DB_PASS, DB_NAME);
$seven_days = date('Y-m-d', strtotime('+7 days'));
$today = date('Y-m-d');

// Count tasks due in next 7 days
$stmt = $conn->prepare("SELECT COUNT(*) as count FROM tasks WHERE user_id = ? AND due_date BETWEEN ? AND ? AND status = 'pending'");
$stmt->bind_param("iss", $_SESSION['user_id'], $today, $seven_days);
$stmt->execute();
$result = $stmt->get_result();
$upcoming_count = $result->fetch_assoc()['count'];
$stmt->close();

// Count overdue tasks
$stmt = $conn->prepare("SELECT COUNT(*) as count FROM tasks WHERE user_id = ? AND due_date < ? AND status = 'pending'");
$stmt->bind_param("is", $_SESSION['user_id'], $today);
$stmt->execute();
$result = $stmt->get_result();
$overdue_count = $result->fetch_assoc()['count'];
$stmt->close();

$conn->close();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard - UniTrack</title>
    <link rel="stylesheet" href="style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        /* ... جميع أنماط CSS السابقة بدون تغيير ... */
        .dashboard {
            display: flex;
            min-height: 100vh;
            background-color: var(--light);
        }
        
        .sidebar {
            width: 250px;
            background: white;
            box-shadow: var(--shadow);
            padding: 1.5rem;
            position: fixed;
            height: 100vh;
            overflow-y: auto;
        }
        
        /* ... باقي الأنماط ... */
        
        /* إضافة أنماط للأزرار */
        .btn {
            padding: 0.75rem 1.5rem;
            border: none;
            border-radius: var(--border-radius);
            cursor: pointer;
            font-weight: 500;
            transition: all 0.3s ease;
            display: inline-flex;
            align-items: center;
            gap: 0.5rem;
            text-decoration: none;
        }
        
        .btn-primary {
            background-color: var(--primary);
            color: white;
        }
        
        .btn-primary:hover {
            background-color: var(--primary-dark);
            transform: translateY(-2px);
        }
        
        .btn-outline {
            background-color: transparent;
            color: var(--gray);
            border: 1px solid var(--gray-light);
        }
        
        .btn-outline:hover, .btn-outline.active {
            background-color: var(--primary);
            color: white;
            border-color: var(--primary);
        }
        
        .hidden {
            display: none !important;
        }
        
        /* ... باقي الأنماط ... */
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
                <a href="dashboard.php" class="active">
                    <i class="fas fa-home"></i> Dashboard
                </a>
                <a href="add_task.php">
                    <i class="fas fa-plus-circle"></i> Add Task
                </a>
                <a href="calendar.php">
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
                <h1>Dashboard</h1>
                <div class="header-actions">
                    <button class="btn btn-primary" onclick="location.href='add_task.php'">
                        <i class="fas fa-plus"></i> Add New Task
                    </button>
                    <div class="theme-toggle">
                        <i class="fas fa-moon"></i>
                    </div>
                </div>
            </header>
            
            <!-- Stats Cards -->
            <div class="stats-grid">
                <div class="stat-card">
                    <div class="stat-icon pending">
                        <i class="fas fa-clock"></i>
                    </div>
                    <div class="stat-info">
                        <h3 id="pending-count"><?php echo count($pending_tasks); ?></h3>
                        <p>Pending Tasks</p>
                    </div>
                </div>
                
                <div class="stat-card">
                    <div class="stat-icon completed">
                        <i class="fas fa-check-circle"></i>
                    </div>
                    <div class="stat-info">
                        <h3 id="completed-count"><?php echo count($completed_tasks); ?></h3>
                        <p>Completed Tasks</p>
                    </div>
                </div>
                
                <div class="stat-card">
                    <div class="stat-icon upcoming">
                        <i class="fas fa-calendar-day"></i>
                    </div>
                    <div class="stat-info">
                        <h3><?php echo $upcoming_count; ?></h3>
                        <p>Due in 7 Days</p>
                    </div>
                </div>
                
                <div class="stat-card">
                    <div class="stat-icon rate">
                        <i class="fas fa-chart-line"></i>
                    </div>
                    <div class="stat-info">
                        <h3 id="completion-rate"><?php echo $completion_rate; ?>%</h3>
                        <p>Completion Rate</p>
                    </div>
                </div>
            </div>
            
            <!-- Tasks Section -->
            <div class="tasks-section">
                <div class="section-header">
                    <h2>Your Tasks</h2>
                    <div class="view-toggle">
                        <button class="btn btn-outline active" id="view-pending" data-view="pending">Pending</button>
                        <button class="btn btn-outline" id="view-completed" data-view="completed">Completed</button>
                    </div>
                </div>
                
                <!-- Pending Tasks -->
                <div class="tasks-list" id="pending-tasks">
                    <?php if (empty($pending_tasks)): ?>
                        <div class="empty-state">
                            <i class="fas fa-check-circle"></i>
                            <h3>No pending tasks</h3>
                            <p>All caught up! Add a new task to get started.</p>
                        </div>
                    <?php else: ?>
                        <?php foreach ($pending_tasks as $task): ?>
                            <div class="task-card priority-<?php echo $task['priority']; ?>" id="task-<?php echo $task['id']; ?>">
                                <div class="task-status">
                                    <input type="checkbox" class="task-checkbox" data-id="<?php echo $task['id']; ?>">
                                </div>
                                <div class="task-content">
                                    <div class="task-header">
                                        <h3><?php echo htmlspecialchars($task['title']); ?></h3>
                                        <span class="task-category"><?php echo ucfirst($task['category']); ?></span>
                                    </div>
                                    <?php if (!empty($task['description'])): ?>
                                        <p class="task-description"><?php echo htmlspecialchars($task['description']); ?></p>
                                    <?php endif; ?>
                                    <div class="task-footer">
                                        <div class="task-meta">
                                            <span class="due-date">
                                                <i class="far fa-calendar"></i>
                                                Due: <?php echo date('M d, Y', strtotime($task['due_date'])); ?>
                                            </span>
                                            <?php if ($task['grade_weight'] > 0): ?>
                                                <span class="grade-weight">
                                                    <i class="fas fa-weight-hanging"></i>
                                                    <?php echo $task['grade_weight']; ?>% of grade
                                                </span>
                                            <?php endif; ?>
                                        </div>
                                        <div class="task-actions">
                                            <button class="btn-icon edit-task" data-id="<?php echo $task['id']; ?>">
                                                <i class="fas fa-edit"></i>
                                            </button>
                                            <button class="btn-icon delete-task" data-id="<?php echo $task['id']; ?>">
                                                <i class="fas fa-trash"></i>
                                            </button>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </div>
                
                <!-- Completed Tasks -->
                <div class="tasks-list hidden" id="completed-tasks">
                    <?php if (empty($completed_tasks)): ?>
                        <div class="empty-state">
                            <i class="fas fa-tasks"></i>
                            <h3>No completed tasks</h3>
                            <p>Complete some tasks to see them here.</p>
                        </div>
                    <?php else: ?>
                        <?php foreach ($completed_tasks as $task): ?>
                            <div class="task-card completed" id="task-<?php echo $task['id']; ?>">
                                <div class="task-status">
                                    <i class="fas fa-check-circle"></i>
                                </div>
                                <div class="task-content">
                                    <div class="task-header">
                                        <h3 class="completed"><?php echo htmlspecialchars($task['title']); ?></h3>
                                        <span class="task-category"><?php echo ucfirst($task['category']); ?></span>
                                    </div>
                                    <?php if (!empty($task['description'])): ?>
                                        <p class="task-description"><?php echo htmlspecialchars($task['description']); ?></p>
                                    <?php endif; ?>
                                    <div class="task-footer">
                                        <div class="task-meta">
                                            <span class="due-date">
                                                <i class="far fa-calendar"></i>
                                                Completed on <?php echo date('M d, Y', strtotime($task['updated_at'] ?? $task['created_at'])); ?>
                                            </span>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </div>
            </div>
            
            <!-- Upcoming Deadlines -->
            <div class="upcoming-section">
                <h2>Upcoming Deadlines</h2>
                <div class="upcoming-list">
                    <?php 
                    // Filter tasks due in next 7 days
                    $upcoming_tasks = array_filter($pending_tasks, function($task) use ($today, $seven_days) {
                        return $task['due_date'] >= $today && $task['due_date'] <= $seven_days;
                    });
                    
                    // Sort by due date
                    usort($upcoming_tasks, function($a, $b) {
                        return strtotime($a['due_date']) - strtotime($b['due_date']);
                    });
                    
                    // Limit to 5 tasks
                    $upcoming_tasks = array_slice($upcoming_tasks, 0, 5);
                    
                    if (empty($upcoming_tasks)): ?>
                        <p class="no-upcoming">No upcoming deadlines in the next 7 days</p>
                    <?php else: ?>
                        <?php foreach ($upcoming_tasks as $task): ?>
                            <div class="upcoming-item">
                                <div class="upcoming-date">
                                    <span class="day"><?php echo date('d', strtotime($task['due_date'])); ?></span>
                                    <span class="month"><?php echo date('M', strtotime($task['due_date'])); ?></span>
                                </div>
                                <div class="upcoming-details">
                                    <h4><?php echo htmlspecialchars($task['title']); ?></h4>
                                    <p><?php echo ucfirst($task['category']); ?> • <?php echo ucfirst($task['priority']); ?> priority</p>
                                </div>
                                <div class="upcoming-actions">
                                    <span class="days-left">
                                        <?php 
                                        $days = floor((strtotime($task['due_date']) - time()) / (60 * 60 * 24));
                                        if ($days == 0) {
                                            echo 'Today';
                                        } elseif ($days == 1) {
                                            echo 'Tomorrow';
                                        } elseif ($days < 0) {
                                            echo 'Overdue';
                                        } else {
                                            echo $days . ' days';
                                        }
                                        ?>
                                    </span>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
    
    <!-- JavaScript -->
    <script>
    // DOM Ready
    document.addEventListener('DOMContentLoaded', function() {
        // View toggle for tasks
        const viewPendingBtn = document.getElementById('view-pending');
        const viewCompletedBtn = document.getElementById('view-completed');
        const pendingTasksDiv = document.getElementById('pending-tasks');
        const completedTasksDiv = document.getElementById('completed-tasks');
        
        if (viewPendingBtn && viewCompletedBtn) {
            viewPendingBtn.addEventListener('click', function() {
                viewPendingBtn.classList.add('active');
                viewCompletedBtn.classList.remove('active');
                pendingTasksDiv.classList.remove('hidden');
                completedTasksDiv.classList.add('hidden');
            });
            
            viewCompletedBtn.addEventListener('click', function() {
                viewCompletedBtn.classList.add('active');
                viewPendingBtn.classList.remove('active');
                completedTasksDiv.classList.remove('hidden');
                pendingTasksDiv.classList.add('hidden');
            });
        }
        
        // Task completion toggle
        const taskCheckboxes = document.querySelectorAll('.task-checkbox');
        taskCheckboxes.forEach(checkbox => {
            checkbox.addEventListener('change', function() {
                const taskId = this.dataset.id;
                const taskCard = this.closest('.task-card');
                
                if (this.checked) {
                    // Mark task as completed
                    markTaskAsCompleted(taskId, taskCard);
                }
            });
        });
        
        // Edit task buttons
        const editButtons = document.querySelectorAll('.edit-task');
        editButtons.forEach(button => {
            button.addEventListener('click', function() {
                const taskId = this.dataset.id;
                window.location.href = 'edit_task.php?id=' + taskId;
            });
        });
        
        // Delete task buttons
        const deleteButtons = document.querySelectorAll('.delete-task');
        deleteButtons.forEach(button => {
            button.addEventListener('click', function(e) {
                e.preventDefault();
                e.stopPropagation();
                const taskId = this.dataset.id;
                
                if (confirm('Are you sure you want to delete this task?')) {
                    deleteTask(taskId);
                }
            });
        });
        
        // Theme toggle
        const themeToggle = document.querySelector('.theme-toggle');
        if (themeToggle) {
            themeToggle.addEventListener('click', toggleTheme);
        }
        
        // Initialize theme
        initializeTheme();
    });
    
    // AJAX Functions
    function markTaskAsCompleted(taskId, taskCard) {
        const xhr = new XMLHttpRequest();
        xhr.open('POST', 'api.php?action=complete_task', true);
        xhr.setRequestHeader('Content-Type', 'application/x-www-form-urlencoded');
        
        xhr.onload = function() {
            if (this.status === 200) {
                try {
                    const response = JSON.parse(this.responseText);
                    if (response.success) {
                        // Move task to completed list
                        moveTaskToCompleted(taskCard, taskId);
                        showToast('Task marked as completed!', 'success');
                    } else {
                        showToast(response.message || 'Error completing task', 'error');
                        taskCard.querySelector('.task-checkbox').checked = false;
                    }
                } catch (e) {
                    showToast('Error parsing response', 'error');
                    taskCard.querySelector('.task-checkbox').checked = false;
                }
            } else {
                showToast('Network error: ' + this.status, 'error');
                taskCard.querySelector('.task-checkbox').checked = false;
            }
        };
        
        xhr.onerror = function() {
            showToast('Network error', 'error');
            taskCard.querySelector('.task-checkbox').checked = false;
        };
        
        xhr.send('task_id=' + taskId);
    }
    
    function deleteTask(taskId) {
        const xhr = new XMLHttpRequest();
        xhr.open('POST', 'api.php?action=delete_task', true);
        xhr.setRequestHeader('Content-Type', 'application/x-www-form-urlencoded');
        
        xhr.onload = function() {
            if (this.status === 200) {
                try {
                    const response = JSON.parse(this.responseText);
                    if (response.success) {
                        // Remove task from DOM
                        const taskElement = document.getElementById('task-' + taskId);
                        if (taskElement) {
                            taskElement.style.opacity = '0';
                            taskElement.style.transform = 'translateX(-100%)';
                            setTimeout(() => {
                                taskElement.remove();
                                updateTaskCounters();
                            }, 300);
                        }
                        showToast('Task deleted successfully!', 'success');
                    } else {
                        showToast(response.message || 'Error deleting task', 'error');
                    }
                } catch (e) {
                    showToast('Error parsing response', 'error');
                }
            }
        };
        
        xhr.onerror = function() {
            showToast('Network error', 'error');
        };
        
        xhr.send('task_id=' + taskId);
    }
    
    function toggleTheme() {
        const body = document.body;
        const isDark = body.classList.toggle('dark-theme');
        
        // Save preference
        localStorage.setItem('theme', isDark ? 'dark' : 'light');
        
        // Update icon
        const icon = document.querySelector('.theme-toggle i');
        if (icon) {
            icon.className = isDark ? 'fas fa-sun' : 'fas fa-moon';
        }
        
        showToast('Theme changed to ' + (isDark ? 'dark' : 'light') + ' mode', 'success');
    }
    
    function moveTaskToCompleted(taskCard, taskId) {
        const completedTasksDiv = document.getElementById('completed-tasks');
        const pendingTasksDiv = document.getElementById('pending-tasks');
        
        if (!completedTasksDiv || !pendingTasksDiv) return;
        
        // Clone the task card
        const clonedCard = taskCard.cloneNode(true);
        
        // Update the cloned card for completed state
        clonedCard.classList.remove('priority-high', 'priority-medium', 'priority-low');
        clonedCard.classList.add('completed');
        
        // Update task status section
        const taskStatusDiv = clonedCard.querySelector('.task-status');
        if (taskStatusDiv) {
            taskStatusDiv.innerHTML = '<i class="fas fa-check-circle"></i>';
        }
        
        // Update task title
        const taskTitle = clonedCard.querySelector('h3');
        if (taskTitle) {
            taskTitle.classList.add('completed');
        }
        
        // Remove edit and delete buttons
        const taskActions = clonedCard.querySelector('.task-actions');
        if (taskActions) {
            taskActions.remove();
        }
        
        // Update due date to completion date
        const dueDateSpan = clonedCard.querySelector('.due-date');
        if (dueDateSpan) {
            const now = new Date();
            const formattedDate = now.toLocaleDateString('en-US', { 
                month: 'short', 
                day: 'numeric', 
                year: 'numeric' 
            });
            dueDateSpan.innerHTML = '<i class="far fa-calendar"></i> Completed on ' + formattedDate;
        }
        
        // Remove grade weight if exists
        const gradeWeightSpan = clonedCard.querySelector('.grade-weight');
        if (gradeWeightSpan) {
            gradeWeightSpan.remove();
        }
        
        // Add to completed tasks
        completedTasksDiv.appendChild(clonedCard);
        
        // Remove empty state if exists
        const emptyState = completedTasksDiv.querySelector('.empty-state');
        if (emptyState) {
            emptyState.remove();
        }
        
        // Animate removal from pending
        taskCard.style.opacity = '0';
        taskCard.style.transform = 'translateX(100%)';
        setTimeout(() => {
            taskCard.remove();
            updateTaskCounters();
            
            // Check if pending tasks is now empty
            if (pendingTasksDiv.querySelectorAll('.task-card').length === 0) {
                const emptyStateHTML = `
                    <div class="empty-state">
                        <i class="fas fa-check-circle"></i>
                        <h3>No pending tasks</h3>
                        <p>All caught up! Add a new task to get started.</p>
                    </div>
                `;
                pendingTasksDiv.innerHTML = emptyStateHTML;
            }
        }, 300);
    }
    
    function updateTaskCounters() {
        const pendingCount = document.querySelectorAll('#pending-tasks .task-card').length;
        const completedCount = document.querySelectorAll('#completed-tasks .task-card').length;
        const totalCount = pendingCount + completedCount;
        
        // Update counters in UI
        const pendingCountElement = document.getElementById('pending-count');
        const completedCountElement = document.getElementById('completed-count');
        const completionRateElement = document.getElementById('completion-rate');
        
        if (pendingCountElement) {
            pendingCountElement.textContent = pendingCount;
        }
        
        if (completedCountElement) {
            completedCountElement.textContent = completedCount;
        }
        
        if (completionRateElement) {
            const completionRate = totalCount > 0 ? Math.round((completedCount / totalCount) * 100) : 0;
            completionRateElement.textContent = completionRate + '%';
        }
    }
    
    function showToast(message, type = 'info') {
        // Remove existing toasts
        const existingToasts = document.querySelectorAll('.toast');
        existingToasts.forEach(toast => toast.remove());
        
        // Create toast
        const toast = document.createElement('div');
        toast.className = 'toast toast-' + type;
        toast.innerHTML = `
            <div class="toast-content">
                <i class="fas fa-${type === 'success' ? 'check-circle' : type === 'error' ? 'exclamation-circle' : 'info-circle'}"></i>
                <span>${message}</span>
            </div>
            <button class="toast-close"><i class="fas fa-times"></i></button>
        `;
        
        // Style toast
        toast.style.position = 'fixed';
        toast.style.bottom = '20px';
        toast.style.right = '20px';
        toast.style.backgroundColor = type === 'success' ? '#4caf50' : type === 'error' ? '#f44336' : '#2196f3';
        toast.style.color = 'white';
        toast.style.padding = '1rem 1.5rem';
        toast.style.borderRadius = '8px';
        toast.style.display = 'flex';
        toast.style.alignItems = 'center';
        toast.style.justifyContent = 'space-between';
        toast.style.gap = '1rem';
        toast.style.zIndex = '1000';
        toast.style.boxShadow = '0 4px 12px rgba(0,0,0,0.15)';
        toast.style.minWidth = '300px';
        toast.style.maxWidth = '400px';
        toast.style.animation = 'slideIn 0.3s ease';
        
        document.body.appendChild(toast);
        
        // Add close button functionality
        const closeBtn = toast.querySelector('.toast-close');
        closeBtn.addEventListener('click', () => {
            toast.style.animation = 'slideOut 0.3s ease';
            setTimeout(() => toast.remove(), 300);
        });
        
        // Auto remove after 5 seconds
        setTimeout(() => {
            if (toast.parentNode) {
                toast.style.animation = 'slideOut 0.3s ease';
                setTimeout(() => toast.remove(), 300);
            }
        }, 5000);
    }
    
    function initializeTheme() {
        const savedTheme = localStorage.getItem('theme') || 'light';
        const isDark = savedTheme === 'dark' || (savedTheme === 'auto' && window.matchMedia('(prefers-color-scheme: dark)').matches);
        
        if (isDark) {
            document.body.classList.add('dark-theme');
        }
        
        // Update theme toggle icon if exists
        const themeIcon = document.querySelector('.theme-toggle i');
        if (themeIcon) {
            themeIcon.className = isDark ? 'fas fa-sun' : 'fas fa-moon';
        }
    }
    
    // Add CSS for toast animations
    const style = document.createElement('style');
    style.textContent = `
        @keyframes slideIn {
            from {
                transform: translateX(100%);
                opacity: 0;
            }
            to {
                transform: translateX(0);
                opacity: 1;
            }
        }
        
        @keyframes slideOut {
            from {
                transform: translateX(0);
                opacity: 1;
            }
            to {
                transform: translateX(100%);
                opacity: 0;
            }
        }
        
        .toast-close {
            background: none;
            border: none;
            color: white;
            cursor: pointer;
            padding: 0;
            font-size: 1rem;
            opacity: 0.8;
            transition: opacity 0.2s;
        }
        
        .toast-close:hover {
            opacity: 1;
        }
        
        .btn {
            padding: 0.75rem 1.5rem;
            border: none;
            border-radius: 6px;
            cursor: pointer;
            font-weight: 500;
            transition: all 0.3s ease;
            display: inline-flex;
            align-items: center;
            gap: 0.5rem;
            text-decoration: none;
            font-size: 0.9rem;
        }
        
        .btn-primary {
            background-color: #4361ee;
            color: white;
        }
        
        .btn-primary:hover {
            background-color: #3a56d4;
            transform: translateY(-2px);
        }
        
        .btn-outline {
            background-color: transparent;
            color: #666;
            border: 1px solid #ddd;
        }
        
        .btn-outline:hover, .btn-outline.active {
            background-color: #4361ee;
            color: white;
            border-color: #4361ee;
        }
    `;
    document.head.appendChild(style);
    </script>
</body>
</html>
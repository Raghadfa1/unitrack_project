<?php
require_once 'config.php';

if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit();
}

// Check if task ID is provided
if (!isset($_GET['id'])) {
    header('Location: dashboard.php');
    exit();
}

$task_id = intval($_GET['id']);
$error = '';
$success = '';

// Fetch task details
$conn = new mysqli(DB_HOST, DB_USER, DB_PASS, DB_NAME);
$stmt = $conn->prepare("SELECT * FROM tasks WHERE id = ? AND user_id = ?");
$stmt->bind_param("ii", $task_id, $_SESSION['user_id']);
$stmt->execute();
$result = $stmt->get_result();
$task = $result->fetch_assoc();

if (!$task) {
    header('Location: dashboard.php');
    exit();
}

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $title = trim($_POST['title']);
    $description = trim($_POST['description']);
    $due_date = $_POST['due_date'];
    $category = $_POST['category'];
    $priority = $_POST['priority'];
    $grade_weight = $_POST['grade_weight'] ?: 0;
    
    if (empty($title) || empty($due_date)) {
        $error = 'Title and due date are required!';
    } else {
        $stmt = $conn->prepare("UPDATE tasks SET title = ?, description = ?, due_date = ?, category = ?, priority = ?, grade_weight = ? WHERE id = ? AND user_id = ?");
        $stmt->bind_param("sssssiii", $title, $description, $due_date, $category, $priority, $grade_weight, $task_id, $_SESSION['user_id']);
        
        if ($stmt->execute()) {
            $success = 'Task updated successfully!';
            // Update task array with new values
            $task = array_merge($task, $_POST);
        } else {
            $error = 'Failed to update task. Please try again.';
        }
    }
}

$stmt->close();
$conn->close();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Edit Task - UniTrack</title>
    <link rel="stylesheet" href="style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
</head>
<body>
    <div class="dashboard">
        <!-- Sidebar (same as dashboard) -->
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
                <a href="#">
                    <i class="fas fa-calendar-alt"></i> Calendar
                </a>
                <a href="#">
                    <i class="fas fa-chart-bar"></i> Analytics
                </a>
                <a href="#">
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
                <h1>Edit Task</h1>
                <div class="header-actions">
                    <button class="btn btn-outline" onclick="location.href='dashboard.php'">
                        <i class="fas fa-arrow-left"></i> Back to Dashboard
                    </button>
                </div>
            </header>
            
            <div class="form-container">
                <?php if ($error): ?>
                    <div class="alert alert-error"><?php echo $error; ?></div>
                <?php endif; ?>
                
                <?php if ($success): ?>
                    <div class="alert alert-success"><?php echo $success; ?></div>
                <?php endif; ?>
                
                <form method="POST" action="" class="task-form">
                    <div class="form-row">
                        <div class="form-group">
                            <label for="title">
                                <i class="fas fa-heading"></i> Task Title *
                            </label>
                            <input type="text" id="title" name="title" required 
                                   value="<?php echo htmlspecialchars($task['title']); ?>">
                        </div>
                        
                        <div class="form-group">
                            <label for="due_date">
                                <i class="far fa-calendar-alt"></i> Due Date *
                            </label>
                            <input type="date" id="due_date" name="due_date" required 
                                   value="<?php echo htmlspecialchars($task['due_date']); ?>">
                        </div>
                    </div>
                    
                    <div class="form-group">
                        <label for="description">
                            <i class="fas fa-align-left"></i> Description
                        </label>
                        <textarea id="description" name="description" rows="4"><?php echo htmlspecialchars($task['description']); ?></textarea>
                    </div>
                    
                    <div class="form-row">
                        <div class="form-group">
                            <label for="category">
                                <i class="fas fa-tag"></i> Category
                            </label>
                            <select id="category" name="category">
                                <option value="assignment" <?php echo $task['category'] == 'assignment' ? 'selected' : ''; ?>>Assignment</option>
                                <option value="quiz" <?php echo $task['category'] == 'quiz' ? 'selected' : ''; ?>>Quiz</option>
                                <option value="exam" <?php echo $task['category'] == 'exam' ? 'selected' : ''; ?>>Exam</option>
                                <option value="project" <?php echo $task['category'] == 'project' ? 'selected' : ''; ?>>Project</option>
                                <option value="lab" <?php echo $task['category'] == 'lab' ? 'selected' : ''; ?>>Lab Report</option>
                                <option value="other" <?php echo $task['category'] == 'other' ? 'selected' : ''; ?>>Other</option>
                            </select>
                        </div>
                        
                        <div class="form-group">
                            <label for="priority">
                                <i class="fas fa-exclamation-circle"></i> Priority Level
                            </label>
                            <select id="priority" name="priority">
                                <option value="low" <?php echo $task['priority'] == 'low' ? 'selected' : ''; ?>>Low</option>
                                <option value="medium" <?php echo $task['priority'] == 'medium' ? 'selected' : ''; ?>>Medium</option>
                                <option value="high" <?php echo $task['priority'] == 'high' ? 'selected' : ''; ?>>High</option>
                            </select>
                        </div>
                        
                        <div class="form-group">
                            <label for="grade_weight">
                                <i class="fas fa-weight-hanging"></i> Grade Weight (%)
                            </label>
                            <input type="number" id="grade_weight" name="grade_weight" min="0" max="100" 
                                   value="<?php echo htmlspecialchars($task['grade_weight']); ?>">
                        </div>
                    </div>
                    
                    <div class="form-actions">
                        <button type="submit" class="btn btn-primary">
                            <i class="fas fa-save"></i> Update Task
                        </button>
                        <button type="button" class="btn btn-outline" onclick="location.href='dashboard.php'">
                            <i class="fas fa-times"></i> Cancel
                        </button>
                        <button type="button" class="btn btn-danger delete-confirm" data-id="<?php echo $task['id']; ?>">
                            <i class="fas fa-trash"></i> Delete Task
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
    
    <script src="script.js"></script>
</body>
</html>
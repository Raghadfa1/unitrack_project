<?php
require_once 'config.php';

if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit();
}

$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $title = trim($_POST['title']);
    $description = trim($_POST['description']);
    $due_date = $_POST['due_date'];
    $category = $_POST['category'];
    $priority = $_POST['priority'];
    $grade_weight = $_POST['grade_weight'] ?: 0;
    
    // Validation
    if (empty($title) || empty($due_date)) {
        $error = 'Title and due date are required!';
    } else {
        $conn = new mysqli(DB_HOST, DB_USER, DB_PASS, DB_NAME);
        
        $stmt = $conn->prepare("INSERT INTO tasks (user_id, title, description, due_date, category, priority, grade_weight) VALUES (?, ?, ?, ?, ?, ?, ?)");
        $stmt->bind_param("isssssi", $_SESSION['user_id'], $title, $description, $due_date, $category, $priority, $grade_weight);
        
        if ($stmt->execute()) {
            $success = 'Task added successfully!';
            // Clear form
            $_POST = array();
        } else {
            $error = 'Failed to add task. Please try again.';
        }
        
        $stmt->close();
        $conn->close();
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Add Task - UniTrack</title>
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
    <a href="add_task.php" class="active">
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
                <h1>Add New Task</h1>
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
                                   placeholder="Enter task title" value="<?php echo isset($_POST['title']) ? htmlspecialchars($_POST['title']) : ''; ?>">
                        </div>
                        
                        <div class="form-group">
                            <label for="due_date">
                                <i class="far fa-calendar-alt"></i> Due Date *
                            </label>
                            <input type="date" id="due_date" name="due_date" required 
                                   value="<?php echo isset($_POST['due_date']) ? htmlspecialchars($_POST['due_date']) : ''; ?>">
                        </div>
                    </div>
                    
                    <div class="form-group">
                        <label for="description">
                            <i class="fas fa-align-left"></i> Description
                        </label>
                        <textarea id="description" name="description" rows="4" 
                                  placeholder="Enter task description"><?php echo isset($_POST['description']) ? htmlspecialchars($_POST['description']) : ''; ?></textarea>
                    </div>
                    
                    <div class="form-row">
                        <div class="form-group">
                            <label for="category">
                                <i class="fas fa-tag"></i> Category
                            </label>
                            <select id="category" name="category">
                                <option value="assignment" <?php echo (isset($_POST['category']) && $_POST['category'] == 'assignment') ? 'selected' : ''; ?>>Assignment</option>
                                <option value="quiz" <?php echo (isset($_POST['category']) && $_POST['category'] == 'quiz') ? 'selected' : ''; ?>>Quiz</option>
                                <option value="exam" <?php echo (isset($_POST['category']) && $_POST['category'] == 'exam') ? 'selected' : ''; ?>>Exam</option>
                                <option value="project" <?php echo (isset($_POST['category']) && $_POST['category'] == 'project') ? 'selected' : ''; ?>>Project</option>
                                <option value="lab" <?php echo (isset($_POST['category']) && $_POST['category'] == 'lab') ? 'selected' : ''; ?>>Lab Report</option>
                                <option value="other" <?php echo (isset($_POST['category']) && $_POST['category'] == 'other') ? 'selected' : ''; ?>>Other</option>
                            </select>
                        </div>
                        
                        <div class="form-group">
                            <label for="priority">
                                <i class="fas fa-exclamation-circle"></i> Priority Level
                            </label>
                            <select id="priority" name="priority">
                                <option value="low" <?php echo (isset($_POST['priority']) && $_POST['priority'] == 'low') ? 'selected' : ''; ?>>Low</option>
                                <option value="medium" <?php echo (isset($_POST['priority']) && $_POST['priority'] == 'medium') ? 'selected' : 'selected'; ?>>Medium</option>
                                <option value="high" <?php echo (isset($_POST['priority']) && $_POST['priority'] == 'high') ? 'selected' : ''; ?>>High</option>
                            </select>
                        </div>
                        
                        <div class="form-group">
                            <label for="grade_weight">
                                <i class="fas fa-weight-hanging"></i> Grade Weight (%)
                            </label>
                            <input type="number" id="grade_weight" name="grade_weight" min="0" max="100" 
                                   placeholder="0" value="<?php echo isset($_POST['grade_weight']) ? htmlspecialchars($_POST['grade_weight']) : '0'; ?>">
                        </div>
                    </div>
                    
                    <div class="form-actions">
                        <button type="submit" class="btn btn-primary">
                            <i class="fas fa-save"></i> Save Task
                        </button>
                        <button type="button" class="btn btn-outline" onclick="location.href='dashboard.php'">
                            <i class="fas fa-times"></i> Cancel
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
    
    <script src="script.js"></script>
</body>
</html>
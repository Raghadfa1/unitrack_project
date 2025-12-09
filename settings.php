<?php
require_once 'config.php';

if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit();
}

$success = '';
$error = '';

// Handle profile update
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_profile'])) {
    $name = trim($_POST['name']);
    $email = trim($_POST['email']);
    $current_password = $_POST['current_password'];
    $new_password = $_POST['new_password'];
    $confirm_password = $_POST['confirm_password'];
    
    if (empty($name)) {
        $error = 'Name is required!';
    } else {
        $conn = new mysqli(DB_HOST, DB_USER, DB_PASS, DB_NAME);
        
        // Check if email already exists (if changed)
        if ($email !== $_SESSION['user_email']) {
            $stmt = $conn->prepare("SELECT id FROM users WHERE email = ? AND id != ?");
            $stmt->bind_param("si", $email, $_SESSION['user_id']);
            $stmt->execute();
            $stmt->store_result();
            
            if ($stmt->num_rows > 0) {
                $error = 'Email already exists!';
                $stmt->close();
            } else {
                $stmt->close();
            }
        }
        
        if (empty($error)) {
            // Update name and email
            $stmt = $conn->prepare("UPDATE users SET name = ?, email = ? WHERE id = ?");
            $stmt->bind_param("ssi", $name, $email, $_SESSION['user_id']);
            
            if ($stmt->execute()) {
                $_SESSION['user_name'] = $name;
                $_SESSION['user_email'] = $email;
                $success = 'Profile updated successfully!';
            } else {
                $error = 'Failed to update profile!';
            }
            $stmt->close();
        }
        
        // Update password if provided
        if (!empty($new_password) && empty($error)) {
            if ($new_password !== $confirm_password) {
                $error = 'New passwords do not match!';
            } elseif (strlen($new_password) < 6) {
                $error = 'New password must be at least 6 characters!';
            } else {
                // Verify current password
                $stmt = $conn->prepare("SELECT password FROM users WHERE id = ?");
                $stmt->bind_param("i", $_SESSION['user_id']);
                $stmt->execute();
                $result = $stmt->get_result();
                $user = $result->fetch_assoc();
                $stmt->close();
                
                if (password_verify($current_password, $user['password'])) {
                    $hashed_password = password_hash($new_password, PASSWORD_DEFAULT);
                    $stmt = $conn->prepare("UPDATE users SET password = ? WHERE id = ?");
                    $stmt->bind_param("si", $hashed_password, $_SESSION['user_id']);
                    
                    if ($stmt->execute()) {
                        $success = 'Profile and password updated successfully!';
                    } else {
                        $error = 'Failed to update password!';
                    }
                    $stmt->close();
                } else {
                    $error = 'Current password is incorrect!';
                }
            }
        }
        
        $conn->close();
    }
}

// Get user data for form
$conn = new mysqli(DB_HOST, DB_USER, DB_PASS, DB_NAME);
$stmt = $conn->prepare("SELECT name, email FROM users WHERE id = ?");
$stmt->bind_param("i", $_SESSION['user_id']);
$stmt->execute();
$result = $stmt->get_result();
$user = $result->fetch_assoc();
$stmt->close();
$conn->close();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Settings - UniTrack</title>
    <link rel="stylesheet" href="style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        .settings-container {
            background: white;
            border-radius: var(--border-radius);
            padding: 2rem;
            box-shadow: var(--shadow);
        }
        
        .settings-tabs {
            display: flex;
            gap: 1rem;
            margin-bottom: 2rem;
            border-bottom: 1px solid var(--gray-light);
        }
        
        .tab {
            padding: 0.75rem 1.5rem;
            background: none;
            border: none;
            color: var(--gray);
            cursor: pointer;
            position: relative;
            font-weight: 500;
        }
        
        .tab.active {
            color: var(--primary);
        }
        
        .tab.active::after {
            content: '';
            position: absolute;
            bottom: -1px;
            left: 0;
            right: 0;
            height: 3px;
            background: var(--primary);
            border-radius: 3px 3px 0 0;
        }
        
        .tab-content {
            display: none;
        }
        
        .tab-content.active {
            display: block;
        }
        
        .settings-section {
            margin-bottom: 2rem;
        }
        
        .settings-section h3 {
            margin-bottom: 1rem;
            color: var(--dark);
            padding-bottom: 0.5rem;
            border-bottom: 1px solid var(--gray-light);
        }
        
        .notification-item {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 1rem;
            background: var(--light);
            border-radius: var(--border-radius);
            margin-bottom: 0.5rem;
        }
        
        .toggle-switch {
            position: relative;
            display: inline-block;
            width: 60px;
            height: 30px;
        }
        
        .toggle-switch input {
            opacity: 0;
            width: 0;
            height: 0;
        }
        
        .toggle-slider {
            position: absolute;
            cursor: pointer;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background-color: #ccc;
            transition: .4s;
            border-radius: 30px;
        }
        
        .toggle-slider:before {
            position: absolute;
            content: "";
            height: 22px;
            width: 22px;
            left: 4px;
            bottom: 4px;
            background-color: white;
            transition: .4s;
            border-radius: 50%;
        }
        
        input:checked + .toggle-slider {
            background-color: var(--primary);
        }
        
        input:checked + .toggle-slider:before {
            transform: translateX(30px);
        }
        
        .danger-zone {
            border: 2px solid var(--danger);
            border-radius: var(--border-radius);
            padding: 1.5rem;
            margin-top: 3rem;
        }
        
        .danger-zone h3 {
            color: var(--danger);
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
                <a href="analytics.php">
                    <i class="fas fa-chart-bar"></i> Analytics
                </a>
                <a href="settings.php" class="active">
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
                <h1>Settings</h1>
                <div class="header-actions">
                    <button class="btn btn-outline" onclick="location.href='dashboard.php'">
                        <i class="fas fa-arrow-left"></i> Back to Dashboard
                    </button>
                </div>
            </header>
            
            <div class="settings-container">
                <div class="settings-tabs">
                    <button class="tab active" data-tab="profile">Profile</button>
                    <button class="tab" data-tab="notifications">Notifications</button>
                    <button class="tab" data-tab="appearance">Appearance</button>
                </div>
                
                <?php if ($success): ?>
                    <div class="alert alert-success"><?php echo $success; ?></div>
                <?php endif; ?>
                
                <?php if ($error): ?>
                    <div class="alert alert-error"><?php echo $error; ?></div>
                <?php endif; ?>
                
                <!-- Profile Tab -->
                <div class="tab-content active" id="profile-tab">
                    <div class="settings-section">
                        <h3>Personal Information</h3>
                        <form method="POST" action="">
                            <input type="hidden" name="update_profile" value="1">
                            
                            <div class="form-group">
                                <label for="name">
                                    <i class="fas fa-user"></i> Full Name
                                </label>
                                <input type="text" id="name" name="name" required 
                                       value="<?php echo htmlspecialchars($user['name']); ?>">
                            </div>
                            
                            <div class="form-group">
                                <label for="email">
                                    <i class="fas fa-envelope"></i> Email Address
                                </label>
                                <input type="email" id="email" name="email" required 
                                       value="<?php echo htmlspecialchars($user['email']); ?>">
                            </div>
                            
                            <div class="form-group">
                                <label for="current_password">
                                    <i class="fas fa-lock"></i> Current Password
                                </label>
                                <input type="password" id="current_password" name="current_password" 
                                       placeholder="Enter current password to change it">
                                <small>Leave empty if you don't want to change password</small>
                            </div>
                            
                            <div class="form-row">
                                <div class="form-group">
                                    <label for="new_password">
                                        <i class="fas fa-key"></i> New Password
                                    </label>
                                    <input type="password" id="new_password" name="new_password" 
                                           placeholder="Enter new password">
                                </div>
                                
                                <div class="form-group">
                                    <label for="confirm_password">
                                        <i class="fas fa-key"></i> Confirm New Password
                                    </label>
                                    <input type="password" id="confirm_password" name="confirm_password" 
                                           placeholder="Confirm new password">
                                </div>
                            </div>
                            
                            <div class="form-actions">
                                <button type="submit" class="btn btn-primary">
                                    <i class="fas fa-save"></i> Save Changes
                                </button>
                            </div>
                        </form>
                    </div>
                </div>
                
                <!-- Notifications Tab -->
                <div class="tab-content" id="notifications-tab">
                    <div class="settings-section">
                        <h3>Notification Preferences</h3>
                        
                        <div class="notification-item">
                            <div>
                                <h4>Email Notifications</h4>
                                <p>Receive email reminders for upcoming deadlines</p>
                            </div>
                            <label class="toggle-switch">
                                <input type="checkbox" checked>
                                <span class="toggle-slider"></span>
                            </label>
                        </div>
                        
                        <div class="notification-item">
                            <div>
                                <h4>Push Notifications</h4>
                                <p>Receive browser notifications for tasks</p>
                            </div>
                            <label class="toggle-switch">
                                <input type="checkbox" checked>
                                <span class="toggle-slider"></span>
                            </label>
                        </div>
                        
                        <div class="notification-item">
                            <div>
                                <h4>Daily Summary</h4>
                                <p>Receive daily summary of tasks and deadlines</p>
                            </div>
                            <label class="toggle-switch">
                                <input type="checkbox">
                                <span class="toggle-slider"></span>
                            </label>
                        </div>
                        
                        <div class="notification-item">
                            <div>
                                <h4>Weekly Report</h4>
                                <p>Receive weekly progress report every Monday</p>
                            </div>
                            <label class="toggle-switch">
                                <input type="checkbox" checked>
                                <span class="toggle-slider"></span>
                            </label>
                        </div>
                    </div>
                    
                    <div class="settings-section">
                        <h3>Reminder Settings</h3>
                        
                        <div class="form-group">
                            <label for="default_reminder">
                                <i class="fas fa-clock"></i> Default Reminder Time
                            </label>
                            <select id="default_reminder" name="default_reminder">
                                <option value="15">15 minutes before</option>
                                <option value="30" selected>30 minutes before</option>
                                <option value="60">1 hour before</option>
                                <option value="1440">1 day before</option>
                                <option value="2880">2 days before</option>
                                <option value="10080">1 week before</option>
                            </select>
                        </div>
                        
                        <div class="form-group">
                            <label for="working_hours">
                                <i class="fas fa-business-time"></i> Working Hours
                            </label>
                            <div class="form-row">
                                <input type="time" id="work_start" name="work_start" value="09:00">
                                <span>to</span>
                                <input type="time" id="work_end" name="work_end" value="17:00">
                            </div>
                            <small>Notifications will only be sent during these hours</small>
                        </div>
                    </div>
                </div>
                
                <!-- Appearance Tab -->
                <div class="tab-content" id="appearance-tab">
                    <div class="settings-section">
                        <h3>Theme Settings</h3>
                        
                        <div class="form-group">
                            <label for="theme">
                                <i class="fas fa-palette"></i> Theme
                            </label>
                            <select id="theme" name="theme">
                                <option value="light">Light Theme</option>
                                <option value="dark">Dark Theme</option>
                                <option value="auto">Auto (System)</option>
                            </select>
                        </div>
                        
                        <div class="form-group">
                            <label for="accent_color">
                                <i class="fas fa-fill-drip"></i> Accent Color
                            </label>
                            <div class="color-options">
                                <div class="color-option" style="background: #4361ee;" data-color="#4361ee"></div>
                                <div class="color-option" style="background: #f72585;" data-color="#f72585"></div>
                                <div class="color-option" style="background: #4cc9f0;" data-color="#4cc9f0"></div>
                                <div class="color-option" style="background: #7209b7;" data-color="#7209b7"></div>
                                <div class="color-option" style="background: #3a0ca3;" data-color="#3a0ca3"></div>
                            </div>
                        </div>
                        
                        <div class="form-group">
                            <label for="density">
                                <i class="fas fa-compress-arrows-alt"></i> Display Density
                            </label>
                            <select id="density" name="density">
                                <option value="comfortable">Comfortable</option>
                                <option value="compact" selected>Compact</option>
                            </select>
                        </div>
                        
                        <div class="notification-item">
                            <div>
                                <h4>Show Completed Tasks</h4>
                                <p>Display completed tasks in the task list</p>
                            </div>
                            <label class="toggle-switch">
                                <input type="checkbox" checked>
                                <span class="toggle-slider"></span>
                            </label>
                        </div>
                        
                        <div class="notification-item">
                            <div>
                                <h4>Animations</h4>
                                <p>Enable animations and transitions</p>
                            </div>
                            <label class="toggle-switch">
                                <input type="checkbox" checked>
                                <span class="toggle-slider"></span>
                            </label>
                        </div>
                    </div>
                </div>
                
                <!-- Danger Zone -->
                <div class="danger-zone">
                    <h3>Danger Zone</h3>
                    <p>These actions are irreversible. Please proceed with caution.</p>
                    
                    <div class="form-actions">
                        <button type="button" class="btn btn-outline" onclick="exportData()">
                            <i class="fas fa-download"></i> Export All Data
                        </button>
                        
                        <button type="button" class="btn btn-danger" onclick="deleteAccount()">
                            <i class="fas fa-trash"></i> Delete Account
                        </button>
                    </div>
                </div>
            </div>
        </div>
    </div>
    
    <script>
    // Tab functionality
    document.querySelectorAll('.tab').forEach(tab => {
        tab.addEventListener('click', () => {
            // Remove active class from all tabs and contents
            document.querySelectorAll('.tab').forEach(t => t.classList.remove('active'));
            document.querySelectorAll('.tab-content').forEach(c => c.classList.remove('active'));
            
            // Add active class to clicked tab
            tab.classList.add('active');
            
            // Show corresponding content
            const tabId = tab.dataset.tab;
            document.getElementById(${tabId}-tab).classList.add('active');
        });
    });
    
    // Color picker
    document.querySelectorAll('.color-option').forEach(option => {
        option.addEventListener('click', function() {
            const color = this.dataset.color;
            document.querySelectorAll('.color-option').forEach(opt => {
                opt.style.border = '2px solid transparent';
            });
            this.style.border = 2px solid ${color};
            document.documentElement.style.setProperty('--primary', color);
            localStorage.setItem('accent-color', color);
        });
    });
    
    // Load saved accent color
    const savedColor = localStorage.getItem('accent-color');
    if (savedColor) {
        document.documentElement.style.setProperty('--primary', savedColor);
        document.querySelectorAll('.color-option').forEach(option => {
            if (option.dataset.color === savedColor) {
                option.style.border = 2px solid ${savedColor};
            }
        });
    }
    
    function exportData() {
        if (confirm('This will export all your tasks as a JSON file. Continue?')) {
            // In a real application, this would make an AJAX request to export data
            showToast('Export started. You will receive an email with your data.', 'info');
        }
    }
    
    function deleteAccount() {
        if (confirm('Are you absolutely sure? This will permanently delete your account and all your data. This action cannot be undone.')) {
            if (prompt('Type "DELETE" to confirm:') === 'DELETE') {
                // In a real application, this would make an AJAX request to delete account
                showToast('Account deletion request submitted.', 'info');
            }
        }
    }
    
    // Theme selector
    const themeSelect = document.getElementById('theme');
    if (themeSelect) {
        const savedTheme = localStorage.getItem('theme') || 'light';
        themeSelect.value = savedTheme;
        
        themeSelect.addEventListener('change', function() {
            const theme = this.value;
            localStorage.setItem('theme', theme);
            
            if (theme === 'dark' || (theme === 'auto' && window.matchMedia('(prefers-color-scheme: dark)').matches)) {
                document.body.classList.add('dark-theme');
            } else {
                document.body.classList.remove('dark-theme');
            }
            
            showToast('Theme updated', 'success');
        });
    }
    </script>
    
    <script src="script.js"></script>
</body>
</html>
<?php
require_once 'config.php';

header('Content-Type: application/json');

if (!isset($_SESSION['user_id'])) {
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit();
}

$action = $_GET['action'] ?? '';

switch ($action) {
    case 'complete_task':
        if (isset($_POST['task_id'])) {
            $task_id = intval($_POST['task_id']);
            $conn = new mysqli(DB_HOST, DB_USER, DB_PASS, DB_NAME);
            
            $stmt = $conn->prepare("UPDATE tasks SET status = 'completed', created_at = NOW() WHERE id = ? AND user_id = ?");
            $stmt->bind_param("ii", $task_id, $_SESSION['user_id']);
            
            if ($stmt->execute()) {
                // جلب بيانات المهمة المحدثة
                $stmt2 = $conn->prepare("SELECT * FROM tasks WHERE id = ?");
                $stmt2->bind_param("i", $task_id);
                $stmt2->execute();
                $result = $stmt2->get_result();
                $task = $result->fetch_assoc();
                $stmt2->close();
                
                echo json_encode([
                    'success' => true, 
                    'message' => 'Task completed',
                    'task' => $task
                ]);
            } else {
                echo json_encode(['success' => false, 'message' => 'Failed to complete task: ' . $conn->error]);
            }
            
            $stmt->close();
            $conn->close();
        }
        break;
        
    case 'get_completed_tasks':
        $conn = new mysqli(DB_HOST, DB_USER, DB_PASS, DB_NAME);
        $stmt = $conn->prepare("SELECT * FROM tasks WHERE user_id = ? AND status = 'completed' ORDER BY created_at DESC");
        $stmt->bind_param("i", $_SESSION['user_id']);
        $stmt->execute();
        $result = $stmt->get_result();
        $tasks = $result->fetch_all(MYSQLI_ASSOC);
        
        echo json_encode([
            'success' => true,
            'tasks' => $tasks
        ]);
        
        $stmt->close();
        $conn->close();
        break;
        
    case 'delete_task':
        if (isset($_POST['task_id'])) {
            $task_id = intval($_POST['task_id']);
            $conn = new mysqli(DB_HOST, DB_USER, DB_PASS, DB_NAME);
            
            $stmt = $conn->prepare("DELETE FROM tasks WHERE id = ? AND user_id = ?");
            $stmt->bind_param("ii", $task_id, $_SESSION['user_id']);
            
            if ($stmt->execute()) {
                echo json_encode(['success' => true, 'message' => 'Task deleted']);
            } else {
                echo json_encode(['success' => false, 'message' => 'Failed to delete task']);
            }
            
            $stmt->close();
            $conn->close();
        }
        break;
        
    default:
        echo json_encode(['success' => false, 'message' => 'Invalid action']);
        break;
}
?>
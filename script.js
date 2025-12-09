// DOM Ready
document.addEventListener('DOMContentLoaded', function() {
    // View toggle for tasks
    const viewButtons = document.querySelectorAll('.view-toggle .btn');
    const taskLists = document.querySelectorAll('.tasks-list');
    
    if (viewButtons.length > 0) {
        viewButtons.forEach(button => {
            button.addEventListener('click', function() {
                const view = this.dataset.view;
                
                // Update active button
                viewButtons.forEach(btn => btn.classList.remove('active'));
                this.classList.add('active');
                
                // Show/hide task lists
                taskLists.forEach(list => list.classList.add('hidden'));
                document.getElementById(${view}-tasks).classList.remove('hidden');
                
                // إذا فتحنا تبويب Completed وجلب المهام إذا كانت فارغة
                if (view === 'completed') {
                    const completedList = document.getElementById('completed-tasks');
                    if (completedList.children.length === 0 || 
                        completedList.querySelector('.empty-state')) {
                        loadCompletedTasks();
                    }
                }
            });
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
            window.location.href = edit_task.php?id=${taskId};
        });
    });
    
    // Delete task buttons
    const deleteButtons = document.querySelectorAll('.delete-task, .delete-confirm');
    deleteButtons.forEach(button => {
        button.addEventListener('click', function(e) {
            e.preventDefault();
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
    
    // Set minimum date to today for date inputs
    const dateInputs = document.querySelectorAll('input[type="date"]');
    const today = new Date().toISOString().split('T')[0];
    dateInputs.forEach(input => {
        input.min = today;
        if (!input.value) {
            input.value = today;
        }
    });
    
    // Form validation
    const forms = document.querySelectorAll('form');
    forms.forEach(form => {
        form.addEventListener('submit', function(e) {
            const requiredFields = this.querySelectorAll('[required]');
            let isValid = true;
            
            requiredFields.forEach(field => {
                if (!field.value.trim()) {
                    isValid = false;
                    field.style.borderColor = 'var(--danger)';
                    
                    // Add error message
                    let errorMsg = field.nextElementSibling;
                    if (!errorMsg || !errorMsg.classList.contains('error-msg')) {
                        errorMsg = document.createElement('div');
                        errorMsg.className = 'error-msg';
                        errorMsg.style.color = 'var(--danger)';
                        errorMsg.style.fontSize = '0.85rem';
                        errorMsg.style.marginTop = '0.25rem';
                        errorMsg.textContent = 'This field is required';
                        field.parentNode.appendChild(errorMsg);
                    }
                } else {
                    field.style.borderColor = '';
                    const errorMsg = field.parentNode.querySelector('.error-msg');
                    if (errorMsg) {
                        errorMsg.remove();
                    }
                }
            });
            
            if (!isValid) {
                e.preventDefault();
                showToast('Please fill all required fields', 'error');
            }
        });
    });
});

// AJAX Functions
function markTaskAsCompleted(taskId, taskCard) {
    const xhr = new XMLHttpRequest();
    xhr.open('POST', 'api.php?action=complete_task', true);
    xhr.setRequestHeader('Content-Type', 'application/x-www-form-urlencoded');
    
    xhr.onload = function() {
        if (this.status === 200) {
            const response = JSON.parse(this.responseText);
            if (response.success) {
                taskCard.classList.add('completed');
                taskCard.querySelector('h3').classList.add('completed');
                showToast('Task marked as completed!', 'success');
                
                // Update stats without refresh
                updateStats();
                
                // Move task to completed list
                moveTaskToCompleted(taskCard);
            } else {
                showToast(response.message || 'Error completing task', 'error');
                taskCard.querySelector('.task-checkbox').checked = false;
            }
        }
    };
    
    xhr.onerror = function() {
        showToast('Network error', 'error');
        taskCard.querySelector('.task-checkbox').checked = false;
    };
    
    xhr.send(task_id=${taskId});
}

function deleteTask(taskId) {
    const xhr = new XMLHttpRequest();
    xhr.open('POST', 'api.php?action=delete_task', true);
    xhr.setRequestHeader('Content-Type', 'application/x-www-form-urlencoded');
    
    xhr.onload = function() {
        if (this.status === 200) {
            const response = JSON.parse(this.responseText);
            if (response.success) {
                showToast('Task deleted successfully!', 'success');
                
                // Remove task from DOM or reload page
                setTimeout(() => {
                    if (window.location.pathname.includes('edit_task.php')) {
                        window.location.href = 'dashboard.php';
                    } else {
                        window.location.reload();
                    }
                }, 1000);
            } else {
                showToast(response.message || 'Error deleting task', 'error');
            }
        }
    };
    
    xhr.onerror = function() {
        showToast('Network error', 'error');
    };
    
    xhr.send(task_id=${taskId});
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
    
    showToast(Theme changed to ${isDark ? 'dark' : 'light'} mode, 'success');
}

function showToast(message, type = 'info') {
    // Remove existing toasts
    const existingToasts = document.querySelectorAll('.toast');
    existingToasts.forEach(toast => toast.remove());
    
    // Create toast
    const toast = document.createElement('div');
    toast.className = toast toast-${type};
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

// ================ NEW FUNCTIONS ADDED ================

// نقل المهمة للقائمة المكتملة
function moveTaskToCompleted(taskCard) {
    const completedTasks = document.getElementById('completed-tasks');
    const pendingTasks = document.getElementById('pending-tasks');
    
    if (completedTasks && pendingTasks) {
        // تغيير شكل المهمة
        taskCard.classList.add('completed');
        taskCard.querySelector('.task-checkbox').style.display = 'none';
        
        // إزالة زر Complete وإضافة أيقونة
        const taskStatus = taskCard.querySelector('.task-status');
        taskStatus.innerHTML = '<i class="fas fa-check-circle"></i>';
        
        // نقل المهمة للقائمة المكتملة
        setTimeout(() => {
            taskCard.remove();
            completedTasks.appendChild(taskCard);
            
            // إذا صارت القائمة المعلقة فارغة، أظهر رسالة
            if (pendingTasks.children.length === 0 || 
                (pendingTasks.children.length === 1 && pendingTasks.querySelector('.empty-state'))) {
                pendingTasks.innerHTML = `
                    <div class="empty-state">
                        <i class="fas fa-check-circle"></i>
                        <h3>No pending tasks</h3>
                        <p>All caught up! Add a new task to get started.</p>
                    </div>
                `;
            }
            
            // تحديث العداد
            updateTaskCounters();
        }, 500);
    }
}

// تحديث العداد
function updateTaskCounters() {
    const pendingTasks = document.querySelectorAll('#pending-tasks .task-card:not(.completed)').length;
    const completedTasks = document.querySelectorAll('#completed-tasks .task-card.completed').length;
    
    // تحديث الأرقام في الإحصائيات
    const statHeaders = document.querySelectorAll('.stat-info h3');
    if (statHeaders.length >= 4) {
        statHeaders[0].textContent = pendingTasks;
        statHeaders[1].textContent = completedTasks;
        
        // تحديث النسبة
        const total = pendingTasks + completedTasks;
        const rate = total > 0 ? Math.round((completedTasks / total) * 100) : 0;
        statHeaders[3].textContent = rate + '%';
    }
}

// تحديث الإحصائيات
function updateStats() {
    // هذه دالة بسيطة، يمكن تطويرها لطلب بيانات من السيرفر
    updateTaskCounters();
}

// جلب المهام المكتملة من السيرفر
function loadCompletedTasks() {
    const xhr = new XMLHttpRequest();
    xhr.open('GET', 'api.php?action=get_completed_tasks', true);
    
    xhr.onload = function() {
        if (this.status === 200) {
            const response = JSON.parse(this.responseText);
            if (response.success) {
                // عرض المهام المكتملة
                displayCompletedTasks(response.tasks);
            }
        }
    };
    
    xhr.send();
}

// عرض المهام المكتملة
function displayCompletedTasks(tasks) {
    const container = document.getElementById('completed-tasks');
    if (!container) return;
    
    if (!tasks || tasks.length === 0) {
        container.innerHTML = `
            <div class="empty-state">
                <i class="fas fa-tasks"></i>
                <h3>No completed tasks</h3>
                <p>Complete some tasks to see them here.</p>
            </div>
        `;
        return;
    }
    
    let html = '';
    tasks.forEach(task => {
        html += `
            <div class="task-card completed">
                <div class="task-status">
                    <i class="fas fa-check-circle"></i>
                </div>
                <div class="task-content">
                    <div class="task-header">
                        <h3 class="completed">${escapeHtml(task.title)}</h3>
                        <span class="task-category">${capitalizeFirst(task.category)}</span>
                    </div>
                    ${task.description ? <p class="task-description">${escapeHtml(task.description)}</p> : ''}
                    <div class="task-footer">
                        <div class="task-meta">
                            <span class="due-date">
                                <i class="far fa-calendar"></i>
                                Completed on ${formatDate(task.created_at)}
                            </span>
                        </div>
                    </div>
                </div>
            </div>
        `;
    });
    
    container.innerHTML = html;
}

// دوال مساعدة
function escapeHtml(text) {
    if (!text) return '';
    const div = document.createElement('div');
    div.textContent = text;
    return div.innerHTML;
}

function capitalizeFirst(string) {
    if (!string) return '';
    return string.charAt(0).toUpperCase() + string.slice(1);
}

function formatDate(dateString) {
    if (!dateString) return 'Unknown date';
    try {
        const date = new Date(dateString);
        return date.toLocaleDateString('en-US', { 
            month: 'short', 
            day: 'numeric', 
            year: 'numeric' 
        });
    } catch (e) {
        return 'Invalid date';
    }
}

// ================ END OF NEW FUNCTIONS ================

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
    }
`;
document.head.appendChild(style);

// Theme management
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

// Initialize theme on page load
window.addEventListener('load', initializeTheme);
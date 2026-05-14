<?php
session_start();
require_once 'backend/config/database.php';
require_once 'backend/classes/Auth.php';
require_once 'backend/classes/UserManager.php';

$database = new Database();
$db = $database->getConnection();
$auth = new Auth($database);
$userManager = new UserManager($database);

// Require login and admin role
$auth->requireLogin();
$auth->requireRole('admin');

$current_user = $auth->getCurrentUser();

// Handle form submissions
$action = $_GET['action'] ?? 'list';
$message = '';
$message_type = '';

// Handle CRUD operations
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    switch ($_POST['form_action']) {
        case 'create_user':
            $role = $_POST['role'];
            
            // Auto-generate username based on role
            $generatedUsername = $userManager->generateUsername($role);
            if (!$generatedUsername) {
                $message = 'Failed to generate username. Please try again.';
                $message_type = 'error';
                break;
            }
            
            $data = [
                'username' => $generatedUsername,
                'email' => trim($_POST['email']),
                'password_hash' => $auth->hashPassword($_POST['password']),
                'first_name' => trim($_POST['first_name']),
                'last_name' => trim($_POST['last_name']),
                'role' => $role,
                'phone' => trim($_POST['phone']),
                'address' => trim($_POST['address']),
                'is_active' => $_POST['is_active'] ?? 0,
                'department' => trim($_POST['department'] ?? ''),
                'specialization' => trim($_POST['specialization'] ?? ''),
                'hire_date' => $_POST['hire_date'] ?? date('Y-m-d'),
                'salary' => floatval($_POST['salary'] ?? 0)
            ];
            
            // Validation
            if (empty($data['username']) || empty($data['email']) || 
                empty($data['first_name']) || empty($data['last_name']) || empty($_POST['password'])) {
                $message = 'Please fill in all required fields.';
                $message_type = 'error';
            } elseif ($userManager->usernameExists($data['username'])) {
                // Auto-generate username can collide if records were soft-deactivated.
                // Retry generating until we get a unique username.
                $retry = 0;
                while ($retry < 10 && $userManager->usernameExists($data['username'])) {
                    $generatedUsername = $userManager->generateUsername($role);
                    // Add suffix if still colliding
                    if ($userManager->usernameExists($generatedUsername)) {
                        $generatedUsername .= '_' . ($retry + 1);
                    }
                    $data['username'] = $generatedUsername;
                    $retry++;
                }
                if ($userManager->usernameExists($data['username'])) {
                    $message = 'Username already exists. Please try again.';
                    $message_type = 'error';
                }
            } elseif ($userManager->emailExists($data['email'])) {

                $message = 'Email already exists.';
                $message_type = 'error';
            } elseif (strlen($_POST['password']) < 6) {
                $message = 'Password must be at least 6 characters long.';
                $message_type = 'error';
            } else {
                try {
                    if ($userManager->createUser($data)) {
                        $message = 'User created successfully!';
                        $message_type = 'success';
                        $action = 'list';
                    } else {
                        $message = 'Failed to create user. Please try again.';
                        $message_type = 'error';
                    }
                } catch (Exception $e) {
                    $message = 'Error creating user: ' . $e->getMessage();
                    $message_type = 'error';
                }
            }
            break;
            
        case 'update_user':
            $user_id = $_POST['user_id'];
            $data = [
                'username' => trim($_POST['username']),
                'email' => trim($_POST['email']),
                'first_name' => trim($_POST['first_name']),
                'last_name' => trim($_POST['last_name']),
                'role' => $_POST['role'],
                'phone' => trim($_POST['phone']),
                'address' => trim($_POST['address']),
                'is_active' => $_POST['is_active'] ?? 0,
                'department' => trim($_POST['department'] ?? ''),
                'specialization' => trim($_POST['specialization'] ?? ''),
                'hire_date' => $_POST['hire_date'] ?: date('Y-m-d'),
                'salary' => floatval($_POST['salary'] ?? 0)
            ];
            
            // Add password if provided
            if (!empty($_POST['password'])) {
                $data['password'] = $_POST['password'];
                $data['password_hash'] = $auth->hashPassword($_POST['password']);
            }
            
            // Validation
            if (empty($data['username']) || empty($data['email']) || 
                empty($data['first_name']) || empty($data['last_name'])) {
                $message = 'Please fill in all required fields.';
                $message_type = 'error';
            } elseif ($userManager->usernameExists($data['username'], $user_id)) {
                $message = 'Username already exists.';
                $message_type = 'error';
            } elseif ($userManager->emailExists($data['email'], $user_id)) {
                $message = 'Email already exists.';
                $message_type = 'error';
            } elseif (!empty($_POST['password']) && strlen($_POST['password']) < 6) {
                $message = 'Password must be at least 6 characters long.';
                $message_type = 'error';
            } else {
                if ($userManager->updateUser($user_id, $data)) {
                    $message = 'User updated successfully!';
                    $message_type = 'success';
                    $action = 'list';
                } else {
                    $message = 'Failed to update user. Please try again.';
                    $message_type = 'error';
                }
            }
            break;
            
        case 'delete_user':
            $user_id = $_POST['user_id'];
            if ($user_id == $current_user['user_id']) {
                $message = 'You cannot delete your own account.';
                $message_type = 'error';
            } else {
                    if ($userManager->deleteUser($user_id)) {
                        $message = 'User deleted successfully! (Account deactivated)';
                        $message_type = 'success';
                        $action = 'list';
                    } else {
                        $message = 'Failed to delete user. Please try again.';
                        $message_type = 'error';
                    }

            }
            break;
            
        case 'reset_password':
            $user_id = $_POST['user_id'];
            $new_password = $_POST['new_password'];
            
            if (strlen($new_password) < 6) {
                $message = 'Password must be at least 6 characters long.';
                $message_type = 'error';
            } else {
                if ($userManager->resetPassword($user_id, $new_password)) {
                    $message = 'Password reset successfully!';
                    $message_type = 'success';
                } else {
                    $message = 'Failed to reset password. Please try again.';
                    $message_type = 'error';
                }
            }
            break;
    }
}

// Get data based on action
$users = [];
$user_to_edit = null;
$user_stats = [];

switch ($action) {
    case 'list':
        $role_filter = $_GET['role'] ?? '';
        $search = $_GET['search'] ?? '';
        $users = $userManager->getUsers($role_filter, $search);
        $user_stats = $userManager->getUserStats();
        break;

    case 'create':
        // Initialize empty data so the create form renders correctly
        $user_to_edit = [
            'first_name' => '',
            'last_name' => '',
            'email' => '',
            'username' => '',
            'role' => 'teacher',
            'phone' => '',
            'address' => '',
            'is_active' => 1,
            'department' => '',
            'specialization' => '',
            'hire_date' => date('Y-m-d'),
            'salary' => 0
        ];
        break;

    case 'edit':
        $user_id = $_GET['id'] ?? 0;
        $user_to_edit = $userManager->getUserById($user_id);
        if (!$user_to_edit) {
            $message = 'User not found.';
            $message_type = 'error';
            $action = 'list';
            $users = $userManager->getUsers();
        }
        break;

    case 'view':
        $user_id = $_GET['id'] ?? 0;
        $user_to_edit = $userManager->getUserById($user_id);
        if (!$user_to_edit) {
            $message = 'User not found.';
            $message_type = 'error';
            $action = 'list';
            $users = $userManager->getUsers();
        }
        break;
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>User Management - School Management System</title>
    <link rel="stylesheet" href="assets/css/style.css">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
</head>
<body>
    <div class="admin-layout">
        <!-- Sidebar -->
        <aside class="sidebar" id="sidebar">
            <div class="sidebar-header">
                <div class="logo">
                    <div class="logo-icon">S</div>
                    <div class="logo-text">
                        <h3>School Admin</h3>
                        <p>Management System</p>
                    </div>
                </div>
            </div>
            
            <nav class="sidebar-nav">
                <div class="nav-section">
                    <div class="nav-section-title">Main</div>
                    <a href="dashboard.php" class="nav-item">
                        <i class="fas fa-chart-line"></i>
                        Dashboard
                    </a>
                    <a href="users.php" class="nav-item active">
                        <i class="fas fa-users"></i>
                        User Management
                    </a>
                    <a href="student_records.php" class="nav-item">
                        <i class="fas fa-graduation-cap"></i>
                        Student Records
                    </a>
                </div>
                
                <div class="nav-section">
                    <div class="nav-section-title">Academic</div>
                    <a href="subjects.php" class="nav-item">
                        <i class="fas fa-book"></i>
                        Subjects & Curriculum
                    </a>
                </div>
                
                <div class="nav-section">
                    <div class="nav-section-title">System</div>
                    <a href="logout.php" class="nav-item">
                        <i class="fas fa-sign-out-alt"></i>
                        Logout
                    </a>
                </div>
            </nav>
        </aside>
        
        <!-- Main Content -->
        <main class="main-content">
            <!-- Header -->
            <header class="header">
                <div class="header-left">
                    <button class="btn btn-outline btn-sm" onclick="toggleSidebar()">
                        <span>☰</span>
                    </button>
                    <div class="search-bar">
                        <i>🔍</i>
                        <input type="text" placeholder="Search users...">
                    </div>
                </div>
                
                <div class="header-right">
                    <div class="notification-bell">
                        <span>🔔</span>
                        <div class="notification-badge"></div>
                    </div>
                    
                    <div class="user-menu">
                        <div class="user-avatar">
                            <?php echo strtoupper(substr($current_user['first_name'], 0, 1) . substr($current_user['last_name'], 0, 1)); ?>
                        </div>
                        <div class="user-info">
                            <div class="user-name"><?php echo htmlspecialchars($current_user['first_name'] . ' ' . $current_user['last_name']); ?></div>
                            <div class="user-role"><?php echo ucfirst($current_user['role']); ?></div>
                        </div>
                    </div>
                </div>
            </header>
            
            <!-- Page Content -->
            <div class="content">
                <!-- Page Header -->
                <div class="page-header">
                    <h1 class="page-title">User Management</h1>
                    <p class="page-description">Manage system users, roles, and permissions</p>
                </div>
                
                <!-- Messages -->
                <?php if ($message): ?>
                    <div class="alert alert-<?php echo $message_type; ?>">
                        <?php echo htmlspecialchars($message); ?>
                    </div>
                <?php endif; ?>
                
                <?php if ($action === 'list'): ?>
                    <!-- Statistics Cards -->
                    <div class="stats-grid" style="margin-bottom: 30px;">
                        <div class="stat-card primary">
                            <div class="stat-icon">👥</div>
                            <div class="stat-value">
                                <?php 
                                $total_users = array_sum(array_column($user_stats['by_role'] ?? [], 'count'));
                                echo number_format($total_users);
                                ?>
                            </div>
                            <div class="stat-label">Total Users</div>
                        </div>
                        
                        <div class="stat-card success">
                            <div class="stat-icon">👨‍🏫</div>
                            <div class="stat-value">
                                <?php 
                                $admin_count = 0;
                                foreach ($user_stats['by_role'] ?? [] as $role) {
                                    if ($role['role'] === 'admin') $admin_count = $role['count'];
                                }
                                echo number_format($admin_count);
                                ?>
                            </div>
                            <div class="stat-label">Administrators</div>
                        </div>
                        
                        <div class="stat-card warning">
                            <div class="stat-icon">👨‍🏫</div>
                            <div class="stat-value">
                                <?php 
                                $teacher_count = 0;
                                foreach ($user_stats['by_role'] ?? [] as $role) {
                                    if ($role['role'] === 'teacher') $teacher_count = $role['count'];
                                }
                                echo number_format($teacher_count);
                                ?>
                            </div>
                            <div class="stat-label">Teachers</div>
                        </div>
                        
                        <div class="stat-card danger">
                            <div class="stat-icon">👨‍👩‍👧‍👦</div>
                            <div class="stat-value">
                                <?php 
                                $parent_count = 0;
                                foreach ($user_stats['by_role'] ?? [] as $role) {
                                    if ($role['role'] === 'parent') $parent_count = $role['count'];
                                }
                                echo number_format($parent_count);
                                ?>
                            </div>
                            <div class="stat-label">Parents</div>
                        </div>
                    </div>
                    
                    <!-- Filters and Actions -->
                    <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 20px;">
                        <div style="display: flex; gap: 15px; align-items: center;">
                            <form method="GET" style="display: flex; gap: 10px; align-items: center;">
                                <select name="role" class="form-select" style="width: 150px;">
                                    <option value="">All Roles</option>
                                    <option value="admin" <?php echo ($_GET['role'] ?? '') === 'admin' ? 'selected' : ''; ?>>Admin</option>
                                    <option value="teacher" <?php echo ($_GET['role'] ?? '') === 'teacher' ? 'selected' : ''; ?>>Teacher</option>
                                    <option value="parent" <?php echo ($_GET['role'] ?? '') === 'parent' ? 'selected' : ''; ?>>Parent</option>
                                </select>
                                <input type="text" name="search" placeholder="Search..." class="form-input" style="width: 200px;" value="<?php echo htmlspecialchars($_GET['search'] ?? ''); ?>">
                                <button type="submit" class="btn btn-primary btn-sm">Filter</button>
                            </form>
                        </div>
                        
                        <a href="?action=create" class="btn btn-primary">
                            <span>+</span> Add New User
                        </a>
                    </div>
                    
                    <!-- Users Table -->
                    <div class="table-container">
                        <table class="table">
                            <thead>
                                <tr>
                                    <th>Name</th>
                                    <th>Username</th>
                                    <th>Email</th>
                                    <th>Role</th>
                                    <th>Phone</th>
                                    <th>Status</th>
                                    <th>Last Login</th>
                                    <th>Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if (empty($users)): ?>
                                    <tr>
                                        <td colspan="8" style="text-align: center; padding: 40px; color: #4b5563;">
                                            No users found
                                        </td>
                                    </tr>
                                <?php else: ?>
                                    <?php foreach ($users as $user): ?>
                                        <tr>
                                            <td>
                                                <div style="display: flex; align-items: center; gap: 10px;">
                                                    <div class="user-avatar" style="width: 32px; height: 32px; font-size: 12px;">
                                                        <?php echo strtoupper(substr($user['first_name'], 0, 1) . substr($user['last_name'], 0, 1)); ?>
                                                    </div>
                                                    <div>
                                                        <div style="font-weight: 500;"><?php echo htmlspecialchars($user['first_name'] . ' ' . $user['last_name']); ?></div>
                                                    </div>
                                                </div>
                                            </td>
                                            <td><?php echo htmlspecialchars($user['username']); ?></td>
                                            <td><?php echo htmlspecialchars($user['email']); ?></td>
                                            <td>
                                                <span style="padding: 4px 8px; border-radius: 4px; font-size: 12px; font-weight: 500; 
                                                       <?php 
                                                       $role_colors = [
                                                           'admin' => 'background: #fef3c7; color: #92400e;',
                                                           'teacher' => 'background: #dbeafe; color: #1e40af;',
                                                           'parent' => 'background: #dcfce7; color: #166534;',
                                                           'staff' => 'background: #e5e7eb; color: #1f2937;'
                                                       ];
                                                       echo $role_colors[$user['role']] ?? '';
                                                       ?>">
                                                    <?php echo ucfirst($user['role']); ?>
                                                </span>
                                            </td>
                                            <td><?php echo htmlspecialchars($user['phone'] ?: 'N/A'); ?></td>
                                            <td>
                                                <span style="padding: 4px 8px; border-radius: 4px; font-size: 12px; font-weight: 500;
                                                       <?php echo $user['is_active'] ? 'background: #dcfce7; color: #166534;' : 'background: #fee2e2; color: #991b1b;'; ?>">
                                                    <?php echo $user['is_active'] ? 'Active' : 'Inactive'; ?>
                                                </span>
                                            </td>
                                            <td>
                                                <?php echo $user['last_login'] ? date('M d, Y h:i A', strtotime($user['last_login'])) : 'Never'; ?>
                                            </td>
                                            <td>
                                                <div style="display: flex; gap: 5px;">
                                                    <a href="?action=view&id=<?php echo $user['user_id']; ?>" class="btn btn-outline btn-sm">View</a>
                                                    <a href="?action=edit&id=<?php echo $user['user_id']; ?>" class="btn btn-outline btn-sm">Edit</a>
                                                    <?php if ($user['user_id'] != $current_user['user_id']): ?>
                                                        <button onclick="confirmDelete(<?php echo $user['user_id']; ?>, '<?php echo htmlspecialchars($user['first_name'] . ' ' . $user['last_name']); ?>')" class="btn btn-danger btn-sm">Delete</button>
                                                    <?php endif; ?>
                                                </div>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                    
                <?php elseif ($action === 'create' || $action === 'edit'): ?>
                    <!-- User Form -->
                    <div class="card">
                        <div class="card-header">
                            <h3 class="card-title"><?php echo $action === 'edit' ? 'Edit User' : 'Create New User'; ?></h3>
                        </div>
                        <div class="card-body">
                            <form method="POST" id="userForm">
                                <input type="hidden" name="form_action" value="<?php echo $action === 'edit' ? 'update_user' : 'create_user'; ?>">
                                <?php if ($action === 'edit'): ?>
                                    <input type="hidden" name="user_id" value="<?php echo $user_to_edit['user_id']; ?>">
                                <?php endif; ?>
                                
                                <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 20px;">
                                    <!-- Left Column -->
                                    <div>
                                        <div class="form-group">
                                            <label class="form-label">First Name *</label>
                                            <input type="text" name="first_name" class="form-input" required
                                                   value="<?php echo htmlspecialchars($user_to_edit['first_name'] ?? ''); ?>">
                                        </div>
                                        
                                        <div class="form-group">
                                            <label class="form-label">Last Name *</label>
                                            <input type="text" name="last_name" class="form-input" required
                                                   value="<?php echo htmlspecialchars($user_to_edit['last_name'] ?? ''); ?>">
                                        </div>
                                        
                                        <?php if ($action === 'edit'): ?>
                                        <div class="form-group">
                                            <label class="form-label">Username *</label>
                                            <input type="text" name="username" class="form-input" readonly
                                                   value="<?php echo htmlspecialchars($user_to_edit['username'] ?? ''); ?>"
                                                   style="background-color: #f3f4f6;">
                                            <small style="color: #6b7280;">Username cannot be changed</small>
                                        </div>
                                        <?php else: ?>
                                        <div class="form-group">
                                            <label class="form-label">Username</label>
                                            <input type="text" class="form-input" readonly
                                                   value="Will be auto-generated based on role"
                                                   style="background-color: #f3f4f6;">
                                            <small style="color: #6b7280;">Username will be automatically generated (e.g., teacher_G01-001)</small>
                                        </div>
                                        <?php endif; ?>
                                        
                                        <div class="form-group">
                                            <label class="form-label">Email *</label>
                                            <input type="email" name="email" class="form-input" required
                                                   value="<?php echo htmlspecialchars($user_to_edit['email'] ?? ''); ?>">
                                        </div>
                                        
                                        <div class="form-group">
                                            <label class="form-label">Password <?php echo $action === 'edit' ? '(leave blank to keep current)' : '*'; ?></label>
                                            <input type="password" name="password" class="form-input" <?php echo $action === 'create' ? 'required' : ''; ?>>
                                        </div>
                                    </div>
                                    
                                    <!-- Right Column -->
                                    <div>
                                        <div class="form-group">
                                            <label class="form-label">Role *</label>
                                            <select name="role" class="form-select" required>
                                                <option value="">Select Role</option>
                                                <option value="admin" <?php echo ($user_to_edit['role'] ?? '') === 'admin' ? 'selected' : ''; ?>>Administrator</option>
                                                <option value="teacher" <?php echo ($user_to_edit['role'] ?? '') === 'teacher' ? 'selected' : ''; ?>>Teacher</option>
                                                <option value="parent" <?php echo ($user_to_edit['role'] ?? '') === 'parent' ? 'selected' : ''; ?>>Parent</option>
                                            </select>
                                        </div>
                                        
                                        <div class="form-group">
                                            <label class="form-label">Phone</label>
                                            <input type="tel" name="phone" class="form-input"
                                                   value="<?php echo htmlspecialchars($user_to_edit['phone'] ?? ''); ?>">
                                        </div>
                                        
                                        <div class="form-group">
                                            <label class="form-label">Address</label>
                                            <textarea name="address" class="form-textarea" rows="3"><?php echo htmlspecialchars($user_to_edit['address'] ?? ''); ?></textarea>
                                        </div>
                                        
                                        <div class="form-group">
                                            <label class="form-label">Status</label>
                                            <select name="is_active" class="form-select" required>
                                                <option value="1" <?php echo (isset($user_to_edit['is_active']) && $user_to_edit['is_active']) ? 'selected' : ''; ?>>✅ Active</option>
                                                <option value="0" <?php echo (isset($user_to_edit['is_active']) && !$user_to_edit['is_active']) ? 'selected' : ''; ?>>❌ Inactive</option>
                                            </select>
                                        </div>
                                    </div>
                                </div>
                                
                                <!-- Teacher-specific fields (shown when role is teacher) -->
                                <div id="teacherFields" style="display: none; margin-top: 20px; padding-top: 20px; border-top: 1px solid #e2e8f0;">
                                    <h4 style="margin-bottom: 15px; color: #374151;">Teacher Information</h4>
                                    <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 20px;">
                                        <div>
                                            <div class="form-group">
                                                <label class="form-label">Department</label>
                                                <input type="text" name="department" class="form-input"
                                                       value="<?php echo htmlspecialchars($user_to_edit['department'] ?? ''); ?>">
                                            </div>
                                        </div>
                                        
                                        <div>
                                            <div class="form-group">
                                                <label class="form-label">Specialization</label>
                                                <input type="text" name="specialization" class="form-input"
                                                       value="<?php echo htmlspecialchars($user_to_edit['specialization'] ?? ''); ?>">
                                            </div>
                                            
                                            <div class="form-group">
                                                <label class="form-label">Hire Date</label>
                                                <input type="date" name="hire_date" class="form-input"
                                                       value="<?php echo htmlspecialchars($user_to_edit['hire_date'] ?? ''); ?>">
                                            </div>
                                            
                                            <div class="form-group">
                                                <label class="form-label">Salary</label>
                                                <input type="number" name="salary" class="form-input" step="0.01"
                                                       value="<?php echo htmlspecialchars($user_to_edit['salary'] ?? ''); ?>">
                                            </div>
                                        </div>
                                    </div>
                                </div>
                                                                
                                <div style="display: flex; gap: 10px; margin-top: 30px;">
                                    <button type="submit" class="btn btn-primary">
                                        <?php echo $action === 'edit' ? 'Update User' : 'Create User'; ?>
                                    </button>
                                    <a href="users.php" class="btn btn-outline">Cancel</a>
                                </div>
                            </form>
                        </div>
                    </div>
                    
                <?php elseif ($action === 'view'): ?>
                    <!-- User Details -->
                    <div class="card">
                        <div class="card-header">
                            <h3 class="card-title">User Details</h3>
                        </div>
                        <div class="card-body">
                            <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 30px;">
                                <!-- Basic Information -->
                                <div>
                                    <h4 style="margin-bottom: 15px; color: #374151;">Basic Information</h4>
                                    <div style="display: flex; flex-direction: column; gap: 10px;">
                                        <div><strong>Name:</strong> <?php echo htmlspecialchars($user_to_edit['first_name'] . ' ' . $user_to_edit['last_name']); ?></div>
                                        <div><strong>Username:</strong> <?php echo htmlspecialchars($user_to_edit['username']); ?></div>
                                        <div><strong>Email:</strong> <?php echo htmlspecialchars($user_to_edit['email']); ?></div>
                                        <div><strong>Role:</strong> <?php echo ucfirst($user_to_edit['role']); ?></div>
                                        <div><strong>Phone:</strong> <?php echo htmlspecialchars($user_to_edit['phone'] ?: 'N/A'); ?></div>
                                        <div><strong>Address:</strong> <?php echo htmlspecialchars($user_to_edit['address'] ?: 'N/A'); ?></div>
                                        <div><strong>Status:</strong> 
                                            <span style="padding: 4px 8px; border-radius: 4px; font-size: 12px; font-weight: 500;
                                                   <?php echo $user_to_edit['is_active'] ? 'background: #dcfce7; color: #166534;' : 'background: #fee2e2; color: #991b1b;'; ?>">
                                                <?php echo $user_to_edit['is_active'] ? 'Active' : 'Inactive'; ?>
                                            </span>
                                        </div>
                                    </div>
                                </div>
                                
                                <!-- System Information -->
                                <div>
                                    <h4 style="margin-bottom: 15px; color: #374151;">System Information</h4>
                                    <div style="display: flex; flex-direction: column; gap: 10px;">
                                        <div><strong>User ID:</strong> <?php echo $user_to_edit['user_id']; ?></div>
                                        <div><strong>Created:</strong> <?php echo date('M d, Y h:i A', strtotime($user_to_edit['created_at'])); ?></div>
                                        <div><strong>Last Login:</strong> <?php echo $user_to_edit['last_login'] ? date('M d, Y h:i A', strtotime($user_to_edit['last_login'])) : 'Never'; ?></div>
                                        
                                                                            </div>
                                </div>
                            </div>
                            
                            <div style="display: flex; gap: 10px; margin-top: 30px;">
                                <a href="?action=edit&id=<?php echo $user_to_edit['user_id']; ?>" class="btn btn-primary">Edit User</a>
                                <button onclick="showPasswordResetModal(<?php echo $user_to_edit['user_id']; ?>)" class="btn btn-secondary">Reset Password</button>
                                <a href="users.php" class="btn btn-outline">Back to List</a>
                            </div>
                        </div>
                    </div>
                <?php endif; ?>
            </div>
        </main>
    </div>
    
    <!-- Delete Confirmation Modal -->
    <div id="deleteModal" class="modal">
        <div class="modal-content">
            <div class="modal-header">
                <h3 class="modal-title">Confirm Delete</h3>
                <button class="modal-close" onclick="closeModal('deleteModal')">&times;</button>
            </div>
            <div class="modal-body">
                <p>Are you sure you want to delete "<span id="deleteUserName"></span>"?</p>
                <p style="color: #ef4444; margin-top: 10px;">This action cannot be undone. The user will be deactivated and will no longer be able to access the system.</p>
            </div>
            <div class="modal-footer">
                <form method="POST" id="deleteForm">
                    <input type="hidden" name="form_action" value="delete_user">
                    <input type="hidden" name="user_id" id="deleteUserId">
                    <button type="submit" class="btn btn-danger">Delete User</button>
                    <button type="button" class="btn btn-outline" onclick="closeModal('deleteModal')">Cancel</button>
                </form>
            </div>
        </div>
    </div>
    
    <!-- Password Reset Modal -->
    <div id="passwordResetModal" class="modal">
        <div class="modal-content">
            <div class="modal-header">
                <h3 class="modal-title">Reset Password</h3>
                <button class="modal-close" onclick="closeModal('passwordResetModal')">&times;</button>
            </div>
            <div class="modal-body">
                <form method="POST" id="passwordResetForm">
                    <input type="hidden" name="form_action" value="reset_password">
                    <input type="hidden" name="user_id" id="resetUserId">
                    
                    <div class="form-group">
                        <label class="form-label">New Password *</label>
                        <input type="password" name="new_password" class="form-input" required minlength="6">
                        <small style="color: #64748b;">Password must be at least 6 characters long.</small>
                    </div>
                </form>
            </div>
            <div class="modal-footer">
                <button type="submit" form="passwordResetForm" class="btn btn-primary">Reset Password</button>
                <button type="button" class="btn btn-outline" onclick="closeModal('passwordResetModal')">Cancel</button>
            </div>
        </div>
    </div>
    
    <script src="assets/js/users.js"></script>
</body>
</html>

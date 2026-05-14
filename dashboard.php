<?php
session_start();
require_once 'backend/config/database.php';
require_once 'backend/classes/Auth.php';

$database = new Database();
$db = $database->getConnection();
$auth = new Auth($database);

// Require login to access dashboard
$auth->requireLogin();

// Get current user info
$current_user = $auth->getCurrentUser();

// Get dashboard statistics
try {
    // Total students
    $stmt = $db->query("SELECT COUNT(*) as total FROM students WHERE is_active = 1");
    $total_students = $stmt->fetch(PDO::FETCH_ASSOC)['total'];
    
    // Total teachers
    $stmt = $db->query("SELECT COUNT(*) as total FROM teachers t JOIN users u ON t.user_id = u.user_id WHERE t.is_active = 1 AND u.is_active = 1");
    $total_teachers = $stmt->fetch(PDO::FETCH_ASSOC)['total'];
    
    // Total parents
    $stmt = $db->query("SELECT COUNT(*) as total FROM users WHERE role = 'parent' AND is_active = 1");
    $total_parents = $stmt->fetch(PDO::FETCH_ASSOC)['total'];
    
    // Total classes/sections
    $stmt = $db->query("SELECT COUNT(*) as total FROM sections WHERE is_active = 1");
    $total_classes = $stmt->fetch(PDO::FETCH_ASSOC)['total'];
    
    // Enrollment by grade level (de-duplicate by grade_level number)
    $stmt = $db->query("SELECT gl.grade_level, MAX(gl.grade_name) AS grade_name, COUNT(s.student_id) as enrollment 
                       FROM grade_levels gl 
                       LEFT JOIN students s ON gl.grade_id = s.grade_id AND s.is_active = 1 
                       GROUP BY gl.grade_level 
                       ORDER BY gl.grade_level");
    $enrollment_by_grade = $stmt->fetchAll(PDO::FETCH_ASSOC);




    
    // Today's attendance rate
    $stmt = $db->query("SELECT 
                       ROUND((COUNT(CASE WHEN status = 'present' THEN 1 END) / COUNT(*)) * 100, 1) as attendance_rate 
                       FROM attendance WHERE date = CURDATE()");
    $attendance_data = $stmt->fetch(PDO::FETCH_ASSOC);
    $attendance_rate = $attendance_data['attendance_rate'] ?: 0;
    
    // Recent payments
    $stmt = $db->query("SELECT p.payment_id, p.amount_paid, p.payment_date, p.payment_method,
                       CONCAT(s.first_name, ' ', s.last_name) as student_name
                       FROM payments p 
                       JOIN students s ON p.student_id = s.student_id 
                       ORDER BY p.created_at DESC LIMIT 5");
    $recent_payments = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    // Recent announcements
    $stmt = $db->query("SELECT a.title, a.created_at, CONCAT(u.first_name, ' ', u.last_name) as created_by_name
                       FROM announcements a 
                       JOIN users u ON a.created_by = u.user_id 
                       WHERE a.is_active = 1 
                       ORDER BY a.created_at DESC LIMIT 5");
    $recent_announcements = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
} catch(PDOException $exception) {
    error_log("Dashboard data error: " . $exception->getMessage());
    // Set default values in case of error
    $total_students = 0;
    $total_teachers = 0;
    $total_parents = 0;
    $total_classes = 0;
    $enrollment_by_grade = [];
    $attendance_rate = 0;
    $recent_payments = [];
    $recent_announcements = [];
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard - School Management System</title>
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
                    <a href="dashboard.php" class="nav-item active">
                        <i class="fas fa-chart-line"></i>
                        Dashboard
                    </a>
                    <a href="users.php" class="nav-item">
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
                        <i class="fas fa-bars"></i>
                    </button>
                    <div class="search-bar">
                        <i class="fas fa-search"></i>
                        <input type="text" placeholder="Search...">
                    </div>
                </div>
                
                <div class="header-right">
                    <div class="notification-bell">
                        <i class="fas fa-bell"></i>
                        <div class="notification-badge"></div>
                    </div>
                    
                    <div class="user-menu">
                        <div class="user-avatar">
                            <?php if (!empty($current_user['profile_picture'])): ?>
                                <img src="<?php echo htmlspecialchars($current_user['profile_picture']); ?>" alt="Profile" style="width: 100%; height: 100%; object-fit: cover; border-radius: 50%;">
                            <?php else: ?>
                                <?php echo strtoupper(substr($current_user['first_name'], 0, 1) . substr($current_user['last_name'], 0, 1)); ?>
                            <?php endif; ?>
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
                    <h1 class="page-title">Dashboard</h1>
                    <p class="page-description">Welcome back! Here's an overview of your school management system.</p>
                </div>
                
                <!-- Statistics Cards -->
                <div class="stats-grid">
                    <div class="stat-card primary">
                        <div class="stat-icon"><i class="fas fa-graduation-cap"></i></div>
                        <div class="stat-value"><?php echo number_format($total_students); ?></div>
                        <div class="stat-label">Total Students</div>
                        <div class="stat-change positive">
                            <i class="fas fa-arrow-up"></i> 12% from last month
                        </div>
                    </div>
                    
                    <div class="stat-card success">
                        <div class="stat-icon"><i class="fas fa-chalkboard-teacher"></i></div>
                        <div class="stat-value"><?php echo number_format($total_teachers); ?></div>
                        <div class="stat-label">Total Teachers</div>
                        <div class="stat-change positive">
                            <i class="fas fa-arrow-up"></i> 2 new this month
                        </div>
                    </div>
                    
                    <div class="stat-card warning">
                        <div class="stat-icon"><i class="fas fa-users"></i></div>
                        <div class="stat-value"><?php echo number_format($total_parents); ?></div>
                        <div class="stat-label">Total Parents</div>
                        <div class="stat-change positive">
                            <i class="fas fa-arrow-up"></i> 8% growth
                        </div>
                    </div>
                    
                                    </div>
                
                <!-- Dashboard Grid -->
                <div style="display: grid; grid-template-columns: 2fr 1fr; gap: 30px; margin-bottom: 30px;">
                    <!-- Enrollment Chart -->
                    <div class="card">
                        <div class="card-header">
                            <h3 class="card-title">Enrollment by Grade Level</h3>
                        </div>
                        <div class="card-body">
                            <div style="display: flex; flex-direction: column; gap: 15px;">
                                <?php foreach ($enrollment_by_grade as $grade): ?>
                                    <div style="display: flex; justify-content: space-between; align-items: center;">
                                        <span style="font-weight: 500;"><?php echo htmlspecialchars($grade['grade_name']); ?></span>
                                        <div style="display: flex; align-items: center; gap: 10px;">
                                            <div style="width: 150px; height: 8px; background: #e2e8f0; border-radius: 4px; overflow: hidden;">
                                                <div style="width: <?php echo min(100, ($grade['enrollment'] / 50) * 100); ?>%; height: 100%; background: linear-gradient(90deg, #667eea, #764ba2);"></div>
                                            </div>
                                            <span style="font-weight: 600; color: #1e293b;"><?php echo $grade['enrollment']; ?></span>
                                        </div>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                        </div>
                    </div>
                    

                </div>
                
                <!-- Recent Activity -->
                <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 30px;">
                </div>
            </div>
        </main>
    </div>
    
    <script src="assets/js/dashboard.js"></script>
</body>
</html>


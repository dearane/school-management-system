<?php
session_start();
require_once '../backend/config/database.php';
require_once '../backend/classes/Auth.php';

// Handle logout request
if (isset($_GET['logout']) || isset($_POST['logout'])) {
    session_destroy();
    header('Location: ../login.php');
    exit();
}

$database = new Database();
$db = $database->getConnection();
$auth = new Auth($database);

// Require login and parent role
$auth->requireLogin();
$auth->requireRole('parent');

// Get current parent info
$current_parent = $auth->getCurrentUser();

// Get parent's students
$students_data = [];
$grades_data = [];
$announcements_data = [];
if ($current_parent) {
    try {
        $stmt = $db->prepare("SELECT s.student_id, s.lrn, s.first_name, s.last_name, s.grade_id, s.section_id,
                             gl.grade_name, gl.grade_level, sec.section_name
                             FROM students s
                             LEFT JOIN grade_levels gl ON s.grade_id = gl.grade_id
                             LEFT JOIN sections sec ON s.section_id = sec.section_id
                             WHERE s.parent_id = :parent_id AND s.is_active = 1");
        $stmt->bindParam(':parent_id', $current_parent['user_id']);
        $stmt->execute();
        $students_data = $stmt->fetchAll(PDO::FETCH_ASSOC);
    } catch(PDOException $e) {
        error_log("Error fetching students data: " . $e->getMessage());
        $students_data = [];
    }

    try {
        $stmt = $db->prepare("SELECT ar.record_id, ar.student_id, ar.final_grade, ar.grading_period, ar.remarks,
                             ar.academic_year, ar.recorded_by, s.first_name AS student_first_name,
                             s.last_name AS student_last_name, s.lrn, sub.subject_name, sub.subject_code,
                             u.first_name AS teacher_first_name, u.last_name AS teacher_last_name
                             FROM academic_records ar
                             JOIN students s ON ar.student_id = s.student_id
                             LEFT JOIN subjects sub ON ar.subject_id = sub.subject_id
                             LEFT JOIN users u ON ar.recorded_by = u.user_id
                             WHERE s.parent_id = :parent_id
                               AND u.role = 'teacher'
                             ORDER BY ar.academic_year DESC, s.last_name, s.first_name, sub.subject_name
                             LIMIT 10");
        $stmt->bindParam(':parent_id', $current_parent['user_id']);
        $stmt->execute();
        $grades_data = $stmt->fetchAll(PDO::FETCH_ASSOC);
    } catch(PDOException $e) {
        error_log("Error fetching parent grades: " . $e->getMessage());
        $grades_data = [];
    }

    try {
        $stmt = $db->prepare("SELECT a.announcement_id AS id, a.title, a.content, a.announcement_type,
                             a.target_audience, a.created_at, a.created_by, u.first_name AS teacher_first_name,
                             u.last_name AS teacher_last_name
                             FROM announcements a
                             LEFT JOIN users u ON a.created_by = u.user_id
                             WHERE a.is_active = 1
                               AND (a.target_audience IN ('parents', 'all') OR a.for_parent = 1)
                               AND u.role = 'teacher'
                             ORDER BY a.created_at DESC
                             LIMIT 10");
        $stmt->execute();
        $announcements_data = $stmt->fetchAll(PDO::FETCH_ASSOC);
    } catch(PDOException $e) {
        error_log("Error fetching parent announcements: " . $e->getMessage());
        $announcements_data = [];
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Parent Portal - <?php echo htmlspecialchars($current_parent['first_name'] . ' ' . $current_parent['last_name']); ?></title>
    <link rel="stylesheet" href="styles.css">
</head>
<body>
    <nav class="navbar">
        <div class="nav-container">
            <div class="nav-brand">
                <h2>Parent Portal</h2>
            </div>
            <div class="nav-menu">
                <button class="nav-item active" data-section="overview">Overview</button>
                <button class="nav-item" data-section="attendance">Attendance</button>
                <button class="nav-item" data-section="grades">Grades</button>
                <button class="nav-item" data-section="announcements">Announcements</button>
                <a href="../logout.php" class="logout-btn" style="text-decoration: none; display: inline-block; padding: 8px 16px; background: #dc3545; color: white; border: none; border-radius: 4px; cursor: pointer;">Logout</a>
            </div>
        </div>
    </nav>

    <div class="main-container">
        <aside class="sidebar">
            <div class="student-info">
                <h3>Parent Information</h3>
                <div class="student-card">
                    <div class="student-avatar"></div>
                    <div class="student-details">
                        <h4 id="parentName"><?php echo htmlspecialchars($current_parent['first_name'] . ' ' . $current_parent['last_name']); ?></h4>
                        <p id="parentEmail">Email: <?php echo htmlspecialchars($current_parent['email']); ?></p>
                        <p id="parentPhone">Phone: <?php echo htmlspecialchars($current_parent['phone'] ?? 'N/A'); ?></p>
                    </div>
                </div>
            </div>
            
            <?php if (!empty($students_data)): ?>
            <div class="student-info">
                <h3>Grades</h3>
                <?php foreach ($students_data as $student): ?>
                <div class="student-card">
                    <div class="student-avatar"></div>
                    <div class="student-details">
                        <h4 id="studentName"><?php echo htmlspecialchars($student['first_name'] . ' ' . $student['last_name']); ?></h4>
                        <p id="studentId">Student ID: <?php echo htmlspecialchars($student['lrn']); ?></p>
                        <p id="studentGrade">Grade: <?php echo htmlspecialchars($student['grade_name'] ?? 'N/A'); ?> - Level <?php echo htmlspecialchars($student['grade_level'] ?? 'N/A'); ?></p>
                        <p id="studentSection">Section: <?php echo htmlspecialchars($student['section_name'] ?? 'N/A'); ?></p>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>
            <?php else: ?>
            <div class="student-info">
                <h3>No Students Found</h3>
                <p>No students are currently assigned to this parent account.</p>
            </div>
            <?php endif; ?>
            
            <div class="quick-stats">
                <h3>Quick Stats</h3>
                <div class="stat-item">
                    <span class="stat-label">Attendance Rate</span>
                    <span class="stat-value" id="attendanceRate">95%</span>
                </div>
                <div class="stat-item">
                    <span class="stat-label">Current GPA</span>
                    <span class="stat-value" id="currentGPA">3.8</span>
                </div>
                <div class="stat-item">
                    <span class="stat-label">Recent Activity</span>
                    <span class="stat-value" id="recentActivity">Active</span>
                </div>
            </div>
        </aside>

        <main class="content">
            <!-- Overview Section -->
            <section class="section active" id="overview">
                <h2>Overview</h2>
                <div class="dashboard-grid">
                    <div class="dashboard-card">
                        <h3>Recent Attendance</h3>
                        <div class="attendance-summary">
                            <div class="attendance-item present">
                                <span class="date">Today</span>
                                <span class="status">Present</span>
                            </div>
                            <div class="attendance-item present">
                                <span class="date">Yesterday</span>
                                <span class="status">Present</span>
                            </div>
                            <div class="attendance-item absent">
                                <span class="date">Monday</span>
                                <span class="status">Absent</span>
                            </div>
                        </div>
                    </div>
                    
                    <div class="dashboard-card">
                        <h3>Latest Grades</h3>
                        <div class="grades-summary">
                            <div class="grade-item">
                                <span class="subject">Mathematics</span>
                                <span class="grade">A</span>
                            </div>
                            <div class="grade-item">
                                <span class="subject">Science</span>
                                <span class="grade">B+</span>
                            </div>
                            <div class="grade-item">
                                <span class="subject">English</span>
                                <span class="grade">A-</span>
                            </div>
                        </div>
                    </div>
                    
                    <div class="dashboard-card">
                        <h3>Recent Announcements</h3>
                        <div class="announcements-summary">
                            <div class="announcement-item">
                                <span class="title">Parent-Teacher Meeting</span>
                                <span class="date">2 days ago</span>
                            </div>
                            <div class="announcement-item">
                                <span class="title">School Holiday Notice</span>
                                <span class="date">5 days ago</span>
                            </div>
                        </div>
                    </div>
                </div>
            </section>

            <!-- Attendance Section -->
            <section class="section" id="attendance">
                <h2>Attendance Records</h2>
                <div class="attendance-container">
                    <div class="attendance-filters">
                        <select id="attendanceMonth">
                            <option value="all">All Months</option>
                            <option value="january">January</option>
                            <option value="february">February</option>
                            <option value="march">March</option>
                        </select>
                        <select id="attendanceStatus">
                            <option value="all">All Status</option>
                            <option value="present">Present</option>
                            <option value="absent">Absent</option>
                            <option value="late">Late</option>
                        </select>
                    </div>
                    
                    <div class="attendance-table-container">
                        <table class="attendance-table">
                            <thead>
                                <tr>
                                    <th>Date</th>
                                    <th>Status</th>
                                    <th>Time In</th>
                                    <th>Time Out</th>
                                    <th>Remarks</th>
                                </tr>
                            </thead>
                            <tbody id="attendanceTableBody">
                                <!-- Data will be populated from database -->
                            </tbody>
                        </table>
                    </div>
                </div>
            </section>

            <!-- Grades Section -->
            <section class="section" id="grades">
                <h2>Academic Grades</h2>
                <div class="grades-container">
                    <div class="grade-filters">
                        <select id="gradeQuarter">
                            <option value="all">All Quarters</option>
                            <option value="q1">First Quarter</option>
                            <option value="q2">Second Quarter</option>
                            <option value="q3">Third Quarter</option>
                            <option value="q4">Fourth Quarter</option>
                        </select>
                        <select id="gradeSubject">
                            <option value="all">All Subjects</option>
                            <option value="math">Mathematics</option>
                            <option value="science">Science</option>
                            <option value="english">English</option>
                            <option value="filipino">Filipino</option>
                        </select>
                    </div>
                    
                    <div class="grades-table-container">
                        <table class="grades-table">
                            <thead>
                                <tr>
                                    <th>Subject</th>
                                    <th>Teacher</th>
                                    <th>Quarter</th>
                                    <th>Grade</th>
                                    <th>Remarks</th>
                                </tr>
                            </thead>
                            <tbody id="gradesTableBody">
                                <?php if (!empty($grades_data)): ?>
                                    <?php foreach ($grades_data as $grade): ?>
                                        <tr>
                                            <td><?php echo htmlspecialchars($grade['subject_name'] ?? 'N/A'); ?></td>
                                            <td><?php echo htmlspecialchars(trim(($grade['teacher_first_name'] ?? '') . ' ' . ($grade['teacher_last_name'] ?? ''))); ?></td>
                                            <td><?php echo htmlspecialchars($grade['grading_period'] ?? 'N/A'); ?></td>
                                            <td><?php 
                                                $numericGrade = floatval($grade['final_grade'] ?? 0);
                                                if ($numericGrade >= 90) echo 'A';
                                                elseif ($numericGrade >= 85) echo 'B+';
                                                elseif ($numericGrade >= 80) echo 'B';
                                                elseif ($numericGrade >= 75) echo 'C+';
                                                elseif ($numericGrade >= 70) echo 'C';
                                                elseif ($numericGrade >= 65) echo 'D';
                                                else echo 'F';
                                            ?></td>
                                            <td><?php echo htmlspecialchars($grade['remarks'] ?? ''); ?></td>
                                        </tr>
                                    <?php endforeach; ?>
                                <?php else: ?>
                                    <tr>
                                        <td colspan="5" style="text-align: center; padding: 20px;">No grades data available.</td>
                                    </tr>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </section>

            <!-- Announcements Section -->
            <section class="section" id="announcements">
                <h2>School Announcements</h2>
                <div class="announcements-container">
                    <div class="announcement-filters">
                        <select id="announcementType">
                            <option value="all">All Types</option>
                            <option value="general">General</option>
                            <option value="meeting">Meeting</option>
                            <option value="holiday">Holiday</option>
                            <option value="event">Event</option>
                        </select>
                    </div>
                    
                    <div class="announcements-list" id="announcementsList">
                        <?php if (!empty($announcements_data)): ?>
                            <?php foreach ($announcements_data as $announcement): ?>
                                <div class="announcement-item" data-type="<?php echo htmlspecialchars($announcement['announcement_type'] ?? 'general'); ?>">
                                    <div class="announcement-header">
                                        <h3><?php echo htmlspecialchars($announcement['title']); ?></h3>
                                        <span class="announcement-type <?php echo htmlspecialchars($announcement['announcement_type'] ?? 'general'); ?>">
                                            <?php echo htmlspecialchars(ucfirst($announcement['announcement_type'] ?? 'general')); ?>
                                        </span>
                                    </div>
                                    <div class="announcement-content">
                                        <p><?php echo htmlspecialchars($announcement['content']); ?></p>
                                    </div>
                                    <div class="announcement-footer">
                                        <span class="announcement-date">
                                            <i class="fas fa-calendar"></i>
                                            <?php echo htmlspecialchars(date('M d, Y', strtotime($announcement['created_at']))); ?>
                                        </span>
                                        <span class="announcement-author">
                                            <i class="fas fa-user"></i>
                                            <?php echo htmlspecialchars(trim(($announcement['teacher_first_name'] ?? '') . ' ' . ($announcement['teacher_last_name'] ?? ''))); ?>
                                        </span>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <div class="no-announcements">
                                <i class="fas fa-bullhorn"></i>
                                <p>No announcements available at this time.</p>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
            </section>
        </main>
    </div>

    <!-- Background Color Customization Panel -->
    <div class="color-customizer" id="colorCustomizer">
        <button class="color-customizer-btn" id="colorToggleBtn">
            <span>🎨</span>
        </button>
        <div class="color-panel" id="colorPanel">
            <h4>Theme Customization</h4>
            <div class="theme-options">
                <div class="theme-option" data-theme="default">
                    <div class="theme-preview">
                        <div class="preview-primary" style="background: #800000"></div>
                        <div class="preview-secondary" style="background: #1a1a1a"></div>
                        <div class="preview-accent" style="background: #cc9900"></div>
                    </div>
                    <span>Default Theme</span>
                </div>
                <div class="theme-option" data-theme="ocean">
                    <div class="theme-preview">
                        <div class="preview-primary" style="background: #0f4c75"></div>
                        <div class="preview-secondary" style="background: #0f3460"></div>
                        <div class="preview-accent" style="background: #3282b8"></div>
                    </div>
                    <span>Ocean Blue</span>
                </div>
                <div class="theme-option" data-theme="forest">
                    <div class="theme-preview">
                        <div class="preview-primary" style="background: #2d5016"></div>
                        <div class="preview-secondary" style="background: #1a2f0a"></div>
                        <div class="preview-accent" style="background: #4a7c2e"></div>
                    </div>
                    <span>Forest Green</span>
                </div>
                <div class="theme-option" data-theme="sunset">
                    <div class="theme-preview">
                        <div class="preview-primary" style="background: #d35400"></div>
                        <div class="preview-secondary" style="background: #7f4e0e"></div>
                        <div class="preview-accent" style="background: #f39c12"></div>
                    </div>
                    <span>Sunset Orange</span>
                </div>
                <div class="theme-option" data-theme="purple">
                    <div class="theme-preview">
                        <div class="preview-primary" style="background: #6c1c8e"></div>
                        <div class="preview-secondary" style="background: #2d1b69"></div>
                        <div class="preview-accent" style="background: #9b59b6"></div>
                    </div>
                    <span>Royal Purple</span>
                </div>
                <div class="theme-option" data-theme="midnight">
                    <div class="theme-preview">
                        <div class="preview-primary" style="background: #1a1a2e"></div>
                        <div class="preview-secondary" style="background: #0f0f0f"></div>
                        <div class="preview-accent" style="background: #16213e"></div>
                    </div>
                    <span>Midnight Blue</span>
                </div>
            </div>
            <div class="custom-theme-section">
                <h5>Custom Theme Colors</h5>
                <div class="color-inputs">
                    <div class="color-input-group">
                        <label for="primaryColor">Primary Color:</label>
                        <input type="color" id="primaryColor" value="#800000">
                    </div>
                    <div class="color-input-group">
                        <label for="secondaryColor">Secondary Color:</label>
                        <input type="color" id="secondaryColor" value="#1a1a1a">
                    </div>
                    <div class="color-input-group">
                        <label for="accentColor">Accent Color:</label>
                        <input type="color" id="accentColor" value="#cc9900">
                    </div>
                </div>
                <button class="apply-custom-theme-btn" id="applyCustomTheme">Apply Custom Theme</button>
            </div>
            <div class="reset-section">
                <button class="reset-theme-btn" id="resetTheme">Reset to Default</button>
            </div>
        </div>
    </div>

    <script src="parent.js"></script>
</body>
</html>

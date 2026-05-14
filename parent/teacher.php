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

// Require login and teacher role
$auth->requireLogin();
$auth->requireRole('teacher');

// Get current teacher info
$current_teacher = $auth->getCurrentUser();

// Get teacher details from teachers table
$teacher_details = null;
if ($current_teacher) {
    try {
        $stmt = $db->prepare("SELECT t.employee_id, t.department, t.specialization, t.hire_date, t.salary 
                             FROM teachers t WHERE t.user_id = :user_id");
        $stmt->bindParam(':user_id', $current_teacher['user_id']);
        $stmt->execute();
        $teacher_details = $stmt->fetch(PDO::FETCH_ASSOC);
    } catch(PDOException $e) {
        error_log("Error fetching teacher details: " . $e->getMessage());
        $teacher_details = ['employee_id' => 'N/A', 'department' => 'N/A', 'specialization' => 'N/A'];
    }
}

// Get teacher's subjects/assignments
$teacher_subjects = [];
if ($current_teacher) {
    try {
        $stmt = $db->prepare("SELECT s.subject_name, s.subject_code, sec.section_name, gl.grade_name 
                             FROM subject_assignments sa 
                             JOIN subjects s ON sa.subject_id = s.subject_id 
                             JOIN sections sec ON sa.section_id = sec.section_id 
                             JOIN grade_levels gl ON sec.grade_id = gl.grade_id 
                             WHERE sa.teacher_id = :teacher_id AND sa.is_active = 1");
        $stmt->bindParam(':teacher_id', $current_teacher['user_id']);
        $stmt->execute();
        $teacher_subjects = $stmt->fetchAll(PDO::FETCH_ASSOC);
    } catch(PDOException $e) {
        error_log("Error fetching teacher subjects: " . $e->getMessage());
        $teacher_subjects = [];
    }
}

// Get teacher's assigned students
$teacher_students = [];
if ($current_teacher) {
    try {
        $stmt = $db->prepare("SELECT s.student_id, s.lrn, s.first_name, s.last_name, s.middle_name, s.grade_id, s.section_id,
                                     s.rfid_uid, s.enrollment_date, s.phone, s.email,
                                     gl.grade_name, sec.section_name,
                                     p.first_name as parent_first_name, p.last_name as parent_last_name, p.phone as parent_phone
                             FROM students s
                             LEFT JOIN grade_levels gl ON s.grade_id = gl.grade_id
                             LEFT JOIN sections sec ON s.section_id = sec.section_id
                             LEFT JOIN users p ON s.parent_id = p.user_id
                             WHERE s.teacher_id = :teacher_id AND s.is_active = 1
                             ORDER BY s.last_name, s.first_name");
        $stmt->bindParam(':teacher_id', $current_teacher['user_id']);
        $stmt->execute();
        $teacher_students = $stmt->fetchAll(PDO::FETCH_ASSOC);
    } catch(PDOException $e) {
        error_log("Error fetching teacher students: " . $e->getMessage());
        $teacher_students = [];
    }
}

// Get announcements relevant to teachers
$teacher_announcements = [];
try {
    $stmt = $db->prepare("SELECT a.*, u.first_name as created_by_name, u.last_name as created_by_last_name
                         FROM announcements a
                         LEFT JOIN users u ON a.created_by = u.user_id
                         WHERE a.is_active = 1 
                         AND (a.target_audience = 'all' OR a.target_audience = 'teachers' OR a.target_audience = 'specific_grades')
                         AND (a.expires_at IS NULL OR a.expires_at > NOW())
                         ORDER BY a.priority DESC, a.created_at DESC
                         LIMIT 10");
    $stmt->execute();
    $all_announcements = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    // Filter announcements by teacher's students' grades if needed
    foreach ($all_announcements as $announcement) {
        if ($announcement['target_audience'] === 'specific_grades' && !empty($announcement['grade_ids'])) {
            $grade_ids = json_decode($announcement['grade_ids'], true);
            $teacher_student_grades = array_unique(array_column($teacher_students, 'grade_id'));
            
            // Check if any of teacher's students are in the target grades
            if (array_intersect($grade_ids, $teacher_student_grades)) {
                $teacher_announcements[] = $announcement;
            }
        } else {
            $teacher_announcements[] = $announcement;
        }
    }
} catch(PDOException $e) {
    error_log("Error fetching teacher announcements: " . $e->getMessage());
    $teacher_announcements = [];
}

// Get grades data for teacher's students
$teacher_grades = [];
if (!empty($teacher_students)) {
    $student_ids = array_column($teacher_students, 'student_id');
    $placeholders = str_repeat('?,', count($student_ids) - 1) . '?';
    
    try {
        $stmt = $db->prepare("SELECT ar.*, s.first_name as student_first_name, s.last_name as student_last_name, 
                                     sub.subject_name, sub.subject_code, u.first_name as recorded_by_name, u.last_name as recorded_by_last_name
                             FROM academic_records ar
                             LEFT JOIN students s ON ar.student_id = s.student_id
                             LEFT JOIN subjects sub ON ar.subject_id = sub.subject_id
                             LEFT JOIN users u ON ar.recorded_by = u.user_id
                             WHERE ar.student_id IN ($placeholders)
                             ORDER BY ar.academic_year DESC, ar.grading_period DESC, s.last_name, sub.subject_name");
        $stmt->execute($student_ids);
        $teacher_grades = $stmt->fetchAll(PDO::FETCH_ASSOC);
    } catch(PDOException $e) {
        error_log("Error fetching teacher grades: " . $e->getMessage());
        $teacher_grades = [];
    }
}

// Get attendance data for teacher's students
$teacher_attendance = [];
if (!empty($teacher_students)) {
    $student_ids = array_column($teacher_students, 'student_id');
    $placeholders = str_repeat('?,', count($student_ids) - 1) . '?';
    
    try {
        $stmt = $db->prepare("SELECT a.*, s.first_name as student_first_name, s.last_name as student_last_name,
                                     u.first_name as recorded_by_name, u.last_name as recorded_by_last_name
                             FROM attendance a
                             LEFT JOIN students s ON a.student_id = s.student_id
                             LEFT JOIN users u ON a.recorded_by = u.user_id
                             WHERE a.student_id IN ($placeholders)
                             ORDER BY a.date DESC, s.last_name, s.first_name");
        $stmt->execute($student_ids);
        $teacher_attendance = $stmt->fetchAll(PDO::FETCH_ASSOC);
    } catch(PDOException $e) {
        error_log("Error fetching teacher attendance: " . $e->getMessage());
        $teacher_attendance = [];
    }
}

// Calculate attendance rate
$attendance_rate = 0;
if (!empty($teacher_attendance)) {
    $present_count = 0;
    $total_count = 0;
    foreach ($teacher_attendance as $attendance) {
        if ($attendance['status'] === 'present') {
            $present_count++;
        }
        $total_count++;
    }
    $attendance_rate = $total_count > 0 ? round(($present_count / $total_count) * 100, 1) : 0;
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Teacher Portal - <?php echo htmlspecialchars($current_teacher['first_name'] . ' ' . $current_teacher['last_name']); ?></title>
    <link rel="stylesheet" href="styles.css">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
</head>
<body>
    <nav class="navbar">
        <div class="nav-container">
            <div class="nav-brand">
                <h2>Teacher Portal</h2>
            </div>
            <div class="nav-menu">
                <button class="nav-item active" data-section="overview">
                    <i class="fas fa-home"></i>
                    Overview
                </button>
                <button class="nav-item" data-section="students">
                    <i class="fas fa-users"></i>
                    Students
                </button>
                <button class="nav-item" data-section="attendance">
                    <i class="fas fa-check-circle"></i>
                    Attendance
                </button>
                <button class="nav-item" data-section="rfid">
                    <i class="fas fa-wifi"></i>
                    RFID
                </button>
                <button class="nav-item" data-section="grades">
                    <i class="fas fa-chart-line"></i>
                    Grades
                </button>
                <button class="nav-item" data-section="announcements">
                    <i class="fas fa-bullhorn"></i>
                    Announcements
                </button>
                <a href="../logout.php" class="logout-btn" style="text-decoration: none; display: inline-flex; align-items: center; gap: 8px; padding: 8px 16px; background: #ef4444; color: white; border: none; border-radius: 8px; cursor: pointer;">
                    <i class="fas fa-sign-out-alt"></i>
                    Logout
                </a>
            </div>
        </div>
    </nav>

    <div class="main-container">
        <aside class="sidebar">
            <div class="teacher-info">
                <h3>Teacher Information</h3>
                <div class="teacher-card">
                    <div class="teacher-avatar">
                        <i class="fas fa-chalkboard-teacher"></i>
                    </div>
                    <div class="teacher-details">
                        <h4 id="teacherName"><?php echo htmlspecialchars($current_teacher['first_name'] . ' ' . $current_teacher['last_name']); ?></h4>
                        <p id="teacherId">Teacher ID: <?php echo htmlspecialchars($teacher_details['employee_id'] ?? 'N/A'); ?></p>
                        <p id="teacherEmail"><i class="fas fa-envelope"></i> Email: <?php echo htmlspecialchars($current_teacher['email']); ?></p>

                        <p id="teacherSubject"><i class="fas fa-book"></i> Subject: <?php
                            if (!empty($teacher_subjects)) {
                                // Display only the assigned subject name(s) (no multilingual extras)
                                $subjects = array_map(function($s) {
                                    // If subject_name contains multilingual parts, show only the English-like code name
                                    // (fallback to full subject_name if it doesn't match expected formats)
                                    $name = trim((string)($s['subject_name'] ?? ''));
                                    if (preg_match('/\b(math|science|english|filipino)\b/i', $name, $m)) {
                                        return ucfirst(strtolower($m[1]));
                                    }
                                    return htmlspecialchars($name);
                                }, $teacher_subjects);
                                // Remove duplicates and keep order
                                $subjects = array_values(array_unique($subjects));
                                echo implode(', ', $subjects);

                            } else {
                                echo htmlspecialchars($teacher_details['specialization'] ?? 'No subject assigned');
                            }
                        ?></p>

                        <?php if ($teacher_details['hire_date']): ?>
                        <p id="hireDate"><i class="fas fa-calendar-alt"></i> Hire Date: <?php echo date('F j, Y', strtotime($teacher_details['hire_date'])); ?></p>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
            
            <?php if (!empty($teacher_subjects)): ?>
            <div class="teacher-info">
                <h3>Current Assignments</h3>
                <?php foreach ($teacher_subjects as $assignment): ?>
                <div class="teacher-card">
                    <div class="teacher-details">
                        <h4><?php echo htmlspecialchars($assignment['subject_name']); ?></h4>
                        <p>Grade: <?php echo htmlspecialchars($assignment['grade_name'] ?? 'Elementary'); ?></p>
                        <p>Section: <?php echo htmlspecialchars($assignment['section_name'] ?? 'N/A'); ?></p>
                        <p>Subject Code: <?php echo htmlspecialchars($assignment['subject_code'] ?? 'N/A'); ?></p>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>
            <?php endif; ?>
            
            <div class="quick-stats">
                <h3>Class Statistics</h3>
                <div class="stat-item">
                    <span class="stat-label"><i class="fas fa-users"></i> Total Students</span>
                    <input type="number" class="stat-value editable" id="totalStudents" min="0" value="0" style="color: #1e293b !important;">
                </div>
                <div class="stat-item">
                    <span class="stat-label"><i class="fas fa-chart-line"></i> Average Grade</span>
                    <input type="number" class="stat-value editable" id="averageGrade" min="0" max="100" step="0.1" value="0.0" style="color: #1e293b !important;">
                </div>
                <div class="stat-item">
                    <span class="stat-label"><i class="fas fa-percentage"></i> Attendance Rate</span>
                    <input type="number" class="stat-value editable" id="classAttendanceRate" min="0" max="100" value="<?php echo $attendance_rate; ?>" style="color: #1e293b !important;">
                </div>
                            </div>
        </aside>

        <main class="content">
            <!-- Overview Section -->
            <section class="section active" id="overview">
                <h2>Teacher Dashboard</h2>
                <div class="dashboard-grid">
                    <div class="dashboard-card">
                        <h3>Recent Activities</h3>
                        <div class="activity-list">
                            <div class="activity-item">
                                <span class="activity-text">Grades posted for Mathematics</span>
                                <span class="activity-time">2 hours ago</span>
                            </div>
                            <div class="activity-item">
                                <span class="activity-text">New announcement created</span>
                                <span class="activity-time">1 day ago</span>
                            </div>
                            <div class="activity-item">
                                <span class="activity-text">Student enrollment updated</span>
                                <span class="activity-time">3 days ago</span>
                            </div>
                        </div>
                    </div>
                    
                    <div class="dashboard-card">
                        <h3>Quick Actions</h3>
                        <div class="quick-actions">
                            <button class="action-btn" id="addGradeBtn">Add Grades</button>
                            <button class="action-btn" id="addStudentBtn">Add Student</button>
                            <button class="action-btn" id="postAnnouncementBtn">Post Announcement</button>
                            <button class="action-btn" id="takeAttendanceBtn">Take Attendance</button>
                        </div>
                    </div>
                    
                    <div class="dashboard-card">
                        <h3>Upcoming Events</h3>
                        <div class="events-list">
                            <div class="event-item">
                                <span class="event-title">Parent-Teacher Conference</span>
                                <span class="event-date">Tomorrow, 2:00 PM</span>
                            </div>
                            <div class="event-item">
                                <span class="event-title">Faculty Meeting</span>
                                <span class="event-date">Friday, 3:00 PM</span>
                            </div>
                        </div>
                    </div>
                </div>
            </section>

            <!-- Students Section -->
            <section class="section" id="students">
                <h2>Student Management</h2>
                <div class="students-container">
                    <div class="students-header">
                        <div class="search-bar">
                            <input type="text" id="studentSearch" placeholder="Search students...">
                            <button class="search-btn">Search</button>
                        </div>
                    </div>
                    
                    <div class="students-table-container">
                        <table class="students-table">
                            <thead>
                                <tr>
                                    <th>Student ID</th>
                                    <th>Name</th>
                                    <th>Grade</th>
                                    <th>Section</th>
                                    <th>Contact</th>
                                    <th>Status</th>
                                    <th>Actions</th>
                                </tr>
                            </thead>
                            <tbody id="studentsTableBody">
                                <?php if (!empty($teacher_students)): ?>
                                    <?php foreach ($teacher_students as $student): ?>
                                    <tr>
                                        <td><?php echo htmlspecialchars($student['lrn']); ?></td>
                                        <td>
                                            <div class="student-info">
                                                <strong><?php echo htmlspecialchars($student['first_name'] . ' ' . $student['last_name']); ?></strong>
                                                <?php if ($student['middle_name']): ?>
                                                    <span><?php echo htmlspecialchars($student['middle_name']); ?></span>
                                                <?php endif; ?>
                                            </div>
                                        </td>
                                        <td><?php echo htmlspecialchars($student['grade_name'] ?? 'N/A'); ?></td>
                                        <td><?php echo htmlspecialchars($student['section_name'] ?? 'N/A'); ?></td>
                                        <td>
                                            <div class="contact-info">
                                                <?php if ($student['phone']): ?>
                                                    <div><i class="fas fa-phone"></i> <?php echo htmlspecialchars($student['phone']); ?></div>
                                                <?php endif; ?>
                                                <?php if ($student['email']): ?>
                                                    <div><i class="fas fa-envelope"></i> <?php echo htmlspecialchars($student['email']); ?></div>
                                                <?php endif; ?>
                                            </div>
                                        </td>
                                        <td>
                                            <span class="status-badge active">Active</span>
                                        </td>
                                        <td>
                                            <div class="action-buttons">
                                                <button class="btn btn-sm btn-primary" onclick="viewStudent(<?php echo $student['student_id']; ?>)">
                                                    <i class="fas fa-eye"></i>
                                                </button>
                                                <button class="btn btn-sm btn-outline" onclick="contactParent(<?php echo $student['student_id']; ?>)">
                                                    <i class="fas fa-phone"></i>
                                                </button>
                                            </div>
                                        </td>
                                    </tr>
                                    <?php endforeach; ?>
                                <?php else: ?>
                                    <tr>
                                        <td colspan="7" class="text-center">
                                            <p>No students assigned to this teacher.</p>
                                        </td>
                                    </tr>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </section>

            <!-- Grades Section -->
            <section class="section" id="grades">
                <h2>Grade Management</h2>
                <div class="grades-container">
                    <div class="grades-header">
                        <div class="grade-filters">
                            <select id="gradeSubject">
                                <option value="all">All Subjects</option>
                                <option value="math">Mathematics</option>
                                <option value="science">Science</option>
                                <option value="english">English</option>
                                <option value="filipino">Filipino</option>
                            </select>
                            <select id="gradeQuarter">
                                <option value="all">All Quarters</option>
                                <option value="q1">First Quarter</option>
                                <option value="q2">Second Quarter</option>
                                <option value="q3">Third Quarter</option>
                                <option value="q4">Fourth Quarter</option>
                            </select>
                        </div>
                        <button class="add-btn" id="addNewGrade">Add New Grade</button>
                    </div>
                    
                    <div class="grades-table-container">
                        <table class="grades-table">
                            <thead>
                                <tr>
                                    <th>LRN</th>
                                    <th>Student Name</th>
                                    <th>Subject</th>
                                    <th>Quarter</th>
                                    <th>Final Grade</th>
                                    <th>Remarks</th>
                                    <th>Actions</th>
                                </tr>
                            </thead>
                            <tbody id="gradesTableBody">
                                <!-- Data will be populated from database -->
                            </tbody>
                        </table>
                    </div>
                </div>
            </section>

            <!-- Attendance Section -->
            <section class="section" id="attendance">
                <h2>Attendance Management</h2>
                <div class="attendance-container">
                    <div class="attendance-header">
                        <div class="attendance-controls">
                            <div class="date-selector">
                                <label for="attendanceDate">Date:</label>
                                <input type="date" id="attendanceDate" class="form-input" value="<?php echo date('Y-m-d'); ?>">
                            </div>
                            <div class="class-selector">
                                <label for="attendanceClass">Class:</label>
                                <select id="attendanceClass" class="form-select">
                                    <option value="">All Classes</option>
                                    <?php if (!empty($teacher_students)): ?>
                                        <?php 
                                        $classes = [];
                                        foreach ($teacher_students as $student) {
                                            $class_key = ($student['grade_name'] ?? 'N/A') . ' - ' . ($student['section_name'] ?? 'N/A');
                                            if (!isset($classes[$class_key])) {
                                                $classes[$class_key] = [];
                                            }
                                            $classes[$class_key][] = $student;
                                        }
                                        foreach ($classes as $class_name => $students): ?>
                                            <option value="<?php echo htmlspecialchars($class_name); ?>"><?php echo htmlspecialchars($class_name); ?></option>
                                        <?php endforeach; ?>
                                    <?php endif; ?>
                                </select>
                            </div>
                            <button class="btn btn-primary" id="loadAttendanceBtn">Load Students</button>
                            <button class="btn btn-success" id="saveAttendanceBtn" style="display: none;">Save Attendance</button>
                        </div>
                    </div>
                    
                    <div class="attendance-content" id="attendanceContent" style="display: none;">
                        <div class="attendance-summary">
                            <div class="summary-item">
                                <span class="summary-label">Total Students:</span>
                                <span class="summary-value" id="totalStudentsCount">0</span>
                            </div>
                            <div class="summary-item">
                                <span class="summary-label">Present:</span>
                                <span class="summary-value present" id="presentCount">0</span>
                            </div>
                            <div class="summary-item">
                                <span class="summary-label">Absent:</span>
                                <span class="summary-value absent" id="absentCount">0</span>
                            </div>
                            <div class="summary-item">
                                <span class="summary-label">Late:</span>
                                <span class="summary-value late" id="lateCount">0</span>
                            </div>
                        </div>
                        
                        <div class="attendance-table-container">
                            <table class="attendance-table">
                                <thead>
                                    <tr>
                                        <th>Student ID</th>
                                        <th>Name</th>
                                        <th>Grade & Section</th>
                                        <th>Status</th>
                                        <th>Remarks</th>
                                    </tr>
                                </thead>
                                <tbody id="attendanceTableBody">
                                    <!-- Students will be loaded here dynamically -->
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </section>

            <!-- RFID Management Section -->
            <section class="section" id="rfid">
                <h2>RFID Card Management</h2>
                <div class="rfid-container">
                    <div class="rfid-header">
                        <div class="rfid-controls">
                            <div class="rfid-scanner">
                                <h3>RFID Scanner</h3>
                                <div class="scanner-status" id="scannerStatus">
                                    <span class="status-indicator idle"></span>
                                    <span class="status-text">Ready to scan</span>
                                </div>
                                <button class="btn btn-primary" id="connectScannerBtn">Connect Scanner</button>
                                <button class="btn btn-secondary" id="testScanBtn">Test Scan</button>
                            </div>
                            <div class="rfid-stats">
                                <div class="stat-item">
                                    <span class="stat-label">Total Students:</span>
                                    <span class="stat-value" id="totalStudentsRfid">0</span>
                                </div>
                                <div class="stat-item">
                                    <span class="stat-label">With RFID:</span>
                                    <span class="stat-value" id="studentsWithRfid">0</span>
                                </div>
                                <div class="stat-item">
                                    <span class="stat-label">Without RFID:</span>
                                    <span class="stat-value" id="studentsWithoutRfid">0</span>
                                </div>
                            </div>
                        </div>
                    </div>
                    
                    <div class="rfid-content">
                        <div class="rfid-search">
                            <input type="text" id="rfidSearchInput" placeholder="Search students by name, LRN, or RFID..." class="search-input">
                            <button class="search-btn" id="rfidSearchBtn">Search</button>
                        </div>
                        
                        <div class="rfid-table-container">
                            <table class="rfid-table">
                                <thead>
                                    <tr>
                                        <th>Student ID</th>
                                        <th>Name</th>
                                        <th>Grade & Section</th>
                                        <th>RFID Status</th>
                                        <th>RFID UID</th>
                                        <th>Actions</th>
                                    </tr>
                                </thead>
                                <tbody id="rfidTableBody">
                                    <!-- Students will be loaded here -->
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </section>

            <!-- Announcements Section -->
            <section class="section" id="announcements">
                <h2>Announcement Management</h2>
                <div class="announcements-container">
                    <div class="announcements-header">
                        <button class="add-btn" id="createAnnouncement">Create New Announcement</button>
                    </div>
                    
                    <div class="announcements-list" id="announcementsList">
                        <!-- Announcements will be populated from database -->
                    </div>
                </div>
            </section>
        </main>
    </div>


    <!-- Modal for Adding Grade -->
    <div class="modal" id="addGradeModal">
        <div class="modal-content" style="max-height: 85vh !important; overflow-y: scroll !important;">
            <div class="modal-header">
                <h3>Add Grade</h3>
                <span class="close-btn">&times;</span>
            </div>
            <form class="modal-form" id="addGradeForm">
                <input type="hidden" id="gradeRecordId" name="recordId" value="">
                <div class="form-group">
                    <label for="gradeStudent">Student</label>
                    <select id="gradeStudent" name="gradeStudent" required>
                        <option value="">Select Student</option>
                    </select>
                </div>
                <div class="form-group">
                    <label for="gradeSubjectModal">Subject</label>
                    <select id="gradeSubjectModal" name="gradeSubject" required>
                        <option value="">Select Subject</option>
                        <option value="MATH">Mathematics</option>
                        <option value="SCIENCE">Science</option>
                        <option value="ENGLISH">English</option>
                        <option value="FILIPINO">Filipino</option>
                    </select>
                </div>
                <div class="form-group">
                    <label for="gradeQuarterModal">Quarter</label>
                    <select id="gradeQuarterModal" name="gradeQuarter" required>
                        <option value="">Select Quarter</option>
                        <option value="q1">First Quarter</option>
                        <option value="q2">Second Quarter</option>
                        <option value="q3">Third Quarter</option>
                        <option value="q4">Fourth Quarter</option>
                    </select>
                </div>
                <div class="form-group">
                    <label for="writtenWorks">Written Works (40%)</label>
                    <input type="number" id="writtenWorks" name="writtenWorks" min="0" max="100" step="0.01" required style="color: #1e293b !important;">
                </div>
                <div class="form-group">
                    <label for="performanceTasks">Performance Tasks (40%)</label>
                    <input type="number" id="performanceTasks" name="performanceTasks" min="0" max="100" step="0.01" required style="color: #1e293b !important;">
                </div>
                <div class="form-group">
                    <label for="quarterlyAssessment">Quarterly Assessment (20%)</label>
                    <input type="number" id="quarterlyAssessment" name="quarterlyAssessment" min="0" max="100" step="0.01" required style="color: #1e293b !important;">
                </div>
                <div class="form-group">
                    <label for="gradeValue">Final Grade (Auto-calculated)</label>
                    <input type="number" id="gradeValue" name="gradeValue" min="0" max="100" readonly style="background: #f5f5f5; color: #1e293b !important;">
                </div>
                <div class="form-group">
                    <label for="gradeRemarks">Remarks</label>
                    <textarea id="gradeRemarks" name="gradeRemarks" rows="3"></textarea>
                </div>
                <div class="form-actions">
                    <button type="button" class="cancel-btn">Cancel</button>
                    <button type="submit" class="submit-btn">Add Grade</button>
                </div>
            </form>
        </div>
    </div>

    <!-- Modal for Creating Announcement -->
    <div class="modal" id="announcementModal">
        <div class="modal-content">
            <div class="modal-header">
                <h3>Create Announcement</h3>
                <span class="close-btn">&times;</span>
            </div>
            <form class="modal-form" id="announcementForm">
                <div class="form-group">
                    <label for="announcementTitle">Title</label>
                    <input type="text" id="announcementTitle" name="announcementTitle" required>
                </div>
                <div class="form-group">
                    <label for="announcementType">Type</label>
                    <select id="announcementType" name="announcementType" required>
                        <option value="">Select Type</option>
                        <option value="general">General</option>
                        <option value="meeting">Meeting</option>
                        <option value="holiday">Holiday</option>
                        <option value="event">Event</option>
                    </select>
                </div>
                <div class="form-group">
                    <label for="announcementMessage">Message</label>
                    <textarea id="announcementMessage" name="announcementMessage" rows="5" required></textarea>
                </div>
                <div class="form-group">
                    <label for="announcementDate">Date</label>
                    <input type="date" id="announcementDate" name="announcementDate" required>
                </div>
                <div class="form-actions">
                    <button type="button" class="cancel-btn">Cancel</button>
                    <button type="submit" class="submit-btn">Post Announcement</button>
                </div>
            </form>
        </div>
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

    <script src="teacher.js?v=<?php echo time(); ?>"></script>
</body>
</html>

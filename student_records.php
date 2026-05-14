<?php
session_start();
require_once 'backend/config/database.php';
require_once 'backend/classes/Auth.php';

$database = new Database();
$db = $database->getConnection();
$auth = new Auth($database);

// Require login
$auth->requireLogin();

// Get current user
$current_user = $auth->getCurrentUser();

// Get student records
$students_data = [];
if ($current_user) {
    try {
        $stmt = $db->prepare("SELECT s.student_id, s.lrn, s.first_name, s.last_name, s.middle_name, 
                                     s.birth_date, s.gender, s.address, s.phone, s.email,
                                     gl.grade_name, sec.section_name, s.enrollment_date,
                                     s.profile_image, s.is_active
                                     FROM students s
                                     LEFT JOIN grade_levels gl ON s.grade_id = gl.grade_id
                                     LEFT JOIN sections sec ON s.section_id = sec.section_id
                                     WHERE s.is_active = 1
                                     ORDER BY s.last_name, s.first_name");
        $stmt->execute();
        $students_data = $stmt->fetchAll(PDO::FETCH_ASSOC);
    } catch(PDOException $e) {
        error_log("Error fetching student records: " . $e->getMessage());
        $students_data = [];
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Student Records - School Management System</title>
    <link rel="stylesheet" href="assets/css/style.css">
    <link rel="stylesheet" href="assets/css/student-records.css?v=2">
    <style>
        table.data-table {
            width: 100% !important;
            table-layout: fixed !important;
            border-collapse: collapse !important;
            box-sizing: border-box !important;
        }
        table.data-table th,
        table.data-table td,
        table.data-table tr {
            box-sizing: border-box !important;
        }
        table.data-table th,
        table.data-table td {
            display: table-cell !important;
            padding: 12px !important;
            vertical-align: middle !important;
            border: 1px solid #e5e7eb !important;
            overflow: hidden !important;
            text-overflow: ellipsis !important;
            white-space: nowrap !important;
        }
        table.data-table {
            width: 100% !important;
            table-layout: auto !important;
            border-collapse: collapse !important;
            border-spacing: 0 !important;
        }
        table.data-table tr {
            display: table-row !important;
        }
        table.data-table th {
            text-align: left !important;
            background: #f9fafb !important;
        }
        table.data-table th.col-lrn,
        table.data-table td.col-lrn,
        table.data-table th.col-status,
        table.data-table td.col-status,
        table.data-table th.col-actions,
        table.data-table td.col-actions {
            text-align: center !important;
        }
        table.data-table td.col-name,
        table.data-table td.col-grade,
        table.data-table td.col-section,
        table.data-table td.col-contact {
            text-align: left !important;
        }
        table.data-table th.col-lrn,
        table.data-table td.col-lrn {
            min-width: 160px !important;
            max-width: 160px !important;
        }
        table.data-table th.col-name,
        table.data-table td.col-name {
            min-width: 260px !important;
            max-width: 260px !important;
        }
        table.data-table th.col-grade,
        table.data-table td.col-grade {
            min-width: 100px !important;
            max-width: 100px !important;
        }
        table.data-table th.col-section,
        table.data-table td.col-section {
            min-width: 100px !important;
            max-width: 100px !important;
        }
        table.data-table th.col-contact,
        table.data-table td.col-contact {
            min-width: 140px !important;
            max-width: 140px !important;
        }
        table.data-table th.col-status,
        table.data-table td.col-status {
            min-width: 110px !important;
            max-width: 110px !important;
        }
        table.data-table th.col-actions,
        table.data-table td.col-actions {
            min-width: 160px !important;
            max-width: 160px !important;
        }
        table.data-table th:nth-child(1),
        table.data-table td:nth-child(1),
        table.data-table th:nth-child(6),
        table.data-table td:nth-child(6),
        table.data-table th:nth-child(7),
        table.data-table td:nth-child(7) {
            text-align: center !important;
        }
        table.data-table td:nth-child(2),
        table.data-table td:nth-child(3),
        table.data-table td:nth-child(4),
        table.data-table td:nth-child(5) {
            text-align: left !important;
        }
    </style>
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
                    <a href="users.php" class="nav-item">
                        <i class="fas fa-users"></i>
                        User Management
                    </a>
                    <a href="student_records.php" class="nav-item active">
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
            <header class="content-header">
                <div class="header-content">
                    <h1>Student Records</h1>
                    <div class="header-actions">
                        <button class="btn btn-primary" onclick="window.location.href='add_student.php'">
                            <i class="fas fa-plus"></i>
                            Add New Student
                        </button>
                    </div>
                </div>
            </header>

            <div class="content-body">
                <!-- Statistics Cards -->
                <div class="stats-grid">
                    <div class="stat-card">
                        <div class="stat-icon">
                            <i class="fas fa-graduation-cap"></i>
                        </div>
                        <div class="stat-info">
                            <h3><?php echo count($students_data); ?></h3>
                            <p>Total Students</p>
                        </div>
                    </div>
                    
                    <div class="stat-card">
                        <div class="stat-icon">
                            <i class="fas fa-user-check"></i>
                        </div>
                        <div class="stat-info">
                            <h3><?php echo count(array_filter($students_data, function($s) { return $s['is_active']; })); ?></h3>
                            <p>Active Students</p>
                        </div>
                    </div>
                    
                    <div class="stat-card">
                        <div class="stat-icon">
                            <i class="fas fa-layer-group"></i>
                        </div>
                        <div class="stat-info">
                            <h3><?php 
                                // Calculate the maximum number of students per grade level (normalized)
                                $grades = ['Grade 1', 'Grade 2', 'Grade 3', 'Grade 4', 'Grade 5', 'Grade 6'];
                                $grade_counts = array_fill(0, count($grades), 0);
                                foreach ($students_data as $student) {
                                    $gradeName = isset($student['grade_name']) ? trim((string)$student['grade_name']) : '';
                                    if ($gradeName === '') continue;
                                    $gradeName = preg_replace('/\s+/', ' ', $gradeName);

                                    $index = array_search($gradeName, $grades, true);
                                    if ($index !== false) {
                                        $grade_counts[$index]++;
                                    }
                                }

                                echo max($grade_counts);

                            ?></h3>
                            <p>Grade Levels</p>
                        </div>
                    </div>
                </div>

                <!-- Students Table -->
                <div class="table-container">
                    <div class="table-header">
                        <h2>All Students</h2>
                        <div class="table-actions">
                            <input type="text" id="searchInput" placeholder="Search students..." class="search-input">
                            <button class="btn btn-outline" onclick="exportStudentRecords()">
                                <i class="fas fa-download"></i>
                                Export
                            </button>
                        </div>
                    </div>
                    
                    <table class="data-table" id="studentsTable" style="width:100%; table-layout:auto; border-collapse:collapse;">
                        <thead>
                            <tr>
                                <th class="col-lrn">LRN</th>
                                <th class="col-name">NAME</th>
                                <th class="col-grade">GRADE</th>
                                <th class="col-section">SECTION</th>
                                <th class="col-contact">CONTACT</th>
                                <th class="col-status">STATUS</th>
                                <th class="col-actions">ACTIONS</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (!empty($students_data)): ?>
                                <?php foreach ($students_data as $student): ?>
                                <tr>
                                    <td class="col-lrn">
                                        <?php echo htmlspecialchars($student['lrn'] ?? 'N/A'); ?>
                                    </td>
                                    <td class="col-name">
                                        <div class="student-info">
                                            <strong><?php echo htmlspecialchars($student['first_name'] . ' ' . $student['last_name']); ?></strong>
                                            <?php if ($student['middle_name']): ?>
                                                <div><?php echo htmlspecialchars($student['middle_name']); ?></div>
                                            <?php endif; ?>
                                        </div>
                                    </td>
                                    <td class="col-grade"><?php echo htmlspecialchars($student['grade_name'] ?? 'N/A'); ?></td>
                                    <td class="col-section"><?php echo htmlspecialchars($student['section_name'] ?? 'N/A'); ?></td>
                                    <td class="col-contact"><?php echo htmlspecialchars($student['phone'] ?? 'N/A'); ?></td>
                                    <td class="col-status">
                                        <span class="badge badge-<?php echo $student['is_active'] ? 'success' : 'danger'; ?>">
                                            <?php echo $student['is_active'] ? 'ACTIVE' : 'INACTIVE'; ?>
                                        </span>
                                    </td>
                                    <td class="col-actions">
                                        <div class="action-buttons">
                                            <button class="btn btn-sm btn-primary" onclick="viewStudent(<?php echo $student['student_id']; ?>)">
                                                View
                                            </button>
                                            <button class="btn btn-sm btn-outline" onclick="editStudent(<?php echo $student['student_id']; ?>)">
                                                Edit
                                            </button>
                                            <button class="btn btn-sm btn-danger" onclick="deleteStudent(<?php echo $student['student_id']; ?>)">
                                                Delete
                                            </button>
                                        </div>
                                    </td>
                                </tr>
                                <?php endforeach; ?>
                            <?php else: ?>
                                <tr>
                                    <td colspan="7" class="text-center">
                                        <p>No students found in the system.</p>
                                        <button class="btn btn-primary" onclick="window.location.href='add_student.php'">
                                            Add First Student
                                        </button>
                                    </td>
                                </tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </main>
    </div>

    <script>
        // Search functionality
        document.getElementById('searchInput').addEventListener('input', function(e) {
            const searchTerm = e.target.value.toLowerCase();
            const rows = document.querySelectorAll('#studentsTable tbody tr');
            
            rows.forEach(row => {
                const text = row.textContent.toLowerCase();
                row.style.display = text.includes(searchTerm) ? '' : 'none';
            });
        });

        // Student action functions
        function viewStudent(studentId) {
            window.location.href = `view_student.php?id=${studentId}`;
        }

        function editStudent(studentId) {
            window.location.href = `edit_student.php?id=${studentId}`;
        }

        function deleteStudent(studentId) {
            if (confirm('Are you sure you want to delete this student?')) {
                window.location.href = `delete_student.php?id=${studentId}`;
            }
        }

        function exportStudentRecords() {
            // CSV export with proper formatting for Excel
            const table = document.getElementById('studentsTable');
            const rows = table.querySelectorAll('tbody tr');
            
            let csv = 'LRN,Name,Grade,Section,Contact,Status\n';
            
            rows.forEach(row => {
                const cells = row.querySelectorAll('td');
                const rowData = Array.from(cells).slice(0, -1).map((cell, index) => {
                    let content = cell.textContent.trim();
                    // Format LRN as text to prevent scientific notation in Excel
                    if (index === 0) { // LRN column (now index 0)
                        content = '="' + content + '"'; // Prefix with = to force text format
                    }
                    return '"' + content.replace(/"/g, '""') + '"'; // Escape quotes
                }).join(',');
                csv += rowData + '\n';
            });
            
            const blob = new Blob([csv], { type: 'text/csv;charset=utf-8' });
            const url = window.URL.createObjectURL(blob);
            const a = document.createElement('a');
            a.href = url;
            a.download = 'student_records.csv';
            a.click();
        }
    </script>
</body>
</html>

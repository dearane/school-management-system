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

// Get subjects data
$subjects_data = [];
if ($current_user) {
    try {
        $stmt = $db->prepare("SELECT s.subject_id, s.subject_name, s.subject_code, s.description,
                                     s.grade_id, gl.grade_name AS grade_level, s.units, s.is_active, s.created_at
                                     FROM subjects s
                                     LEFT JOIN grade_levels gl ON s.grade_id = gl.grade_id
                                     WHERE s.subject_name NOT LIKE '%Chinese%'
                                     AND s.subject_code NOT LIKE '%CHI%'
                                     AND s.subject_name NOT LIKE '%Mandarin%'
                                     AND s.subject_name NOT LIKE '%中文%'
                                     ORDER BY s.subject_name");
        $stmt->execute();
        $subjects_data = $stmt->fetchAll(PDO::FETCH_ASSOC);
    } catch(PDOException $e) {
        error_log("Error fetching subjects: " . $e->getMessage());
        $subjects_data = [];
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Subjects & Curriculum - School Management System</title>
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
                    <a href="subjects.php" class="nav-item active">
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
                    <h1>Subjects & Curriculum</h1>
                    <div class="header-actions">
                        <button class="btn btn-primary" onclick="window.location.href='add_subject.php'">
                            <span class="icon-add"></span>
                            Add New Subject
                        </button>
                    </div>
                </div>
            </header>

            <div class="content-body">
                <!-- Statistics Cards -->
                <div class="stats-grid">
                    <div class="stat-card">
                        <div class="stat-icon">
                            <span class="icon-subjects"></span>
                        </div>
                        <div class="stat-info">
                            <h3><?php echo count($subjects_data); ?></h3>
                            <p>Total Subjects</p>
                        </div>
                    </div>
                    
                    <div class="stat-card">
                        <div class="stat-icon">
                            <span class="icon-active"></span>
                        </div>
                        <div class="stat-info">
                            <h3><?php echo count(array_filter($subjects_data, function($s) { return $s['is_active']; })); ?></h3>
                            <p>Active Subjects</p>
                        </div>
                    </div>
                </div>

                <!-- Subjects Table -->
                <div class="table-container">
                    <div class="table-header">
                        <h2>All Subjects</h2>
                        <div class="table-actions">
                            <input type="text" id="searchInput" placeholder="Search subjects..." class="search-input">
                            <select class="filter-select" id="gradeFilter">
                                <option value="">All Levels</option>
                                <?php 
                                // De-duplicate grade level options by grade_level number (Kindergarten + 1-6 only)
                                $levelsByNumber = [];
                                foreach ($subjects_data as $row) {
                                    $name = $row['grade_level'] ?? '';
                                    $idName = $row['grade_id'] ?? null;
                                    // Prefer grade_level numeric field by resolving through grade_id if needed.
                                    // Since query selects grade_id too, we can map via a stable normalize of the displayed name.
                                    // Here we just normalize the name; duplicates are still possible if grade_name duplicates.
                                    $norm = is_string($name) ? preg_replace('/\s+/', ' ', trim($name)) : '';
                                    if ($norm === '') continue;
                                    $levelsByNumber[$norm] = $norm;
                                }
                                $levels = array_values($levelsByNumber);
                                sort($levels);
                                foreach ($levels as $level): ?>
                                    <option value="<?php echo htmlspecialchars($level); ?>"><?php echo htmlspecialchars($level); ?></option>
                                <?php endforeach; ?>
                            </select>
                            <button class="btn btn-outline" onclick="exportSubjectRecords()">
                                <span class="icon-export"></span>
                                Export
                            </button>
                        </div>
                    </div>
                    
                    <table class="table data-table" id="subjectsTable">
                        <thead>
                            <tr>
                                <th>Subject ID</th>
                                <th>Subject Name</th>
                                <th>Subject Code</th>
                                <th>Grade Level</th>
                                <th>Units</th>
                                <th>Status</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (!empty($subjects_data)): ?>
                                <?php foreach ($subjects_data as $subject): ?>
                                <tr>
                                    <td><?php echo htmlspecialchars($subject['subject_id']); ?></td>
                                    <td><?php echo htmlspecialchars($subject['subject_name']); ?></td>
                                    <td><?php echo htmlspecialchars($subject['subject_code']); ?></td>
                                    <td><?php echo htmlspecialchars($subject['grade_level']); ?></td>
                                    <td><?php echo $subject['units']; ?></td>
                                    <td>
                                        <span class="badge badge-<?php echo $subject['is_active'] ? 'success' : 'danger'; ?>">
                                            <?php echo $subject['is_active'] ? 'Active' : 'Inactive'; ?>
                                        </span>
                                    </td>
                                    <td>
                                        <div class="action-buttons">
                                            <button class="btn btn-sm btn-primary" onclick="viewSubject(<?php echo $subject['subject_id']; ?>)">
                                                View
                                            </button>
                                            <button class="btn btn-sm btn-outline" onclick="editSubject(<?php echo $subject['subject_id']; ?>)">
                                                Edit
                                            </button>
                                            <button class="btn btn-sm btn-danger" onclick="deleteSubject(<?php echo $subject['subject_id']; ?>)">
                                                Delete
                                            </button>
                                        </div>
                                    </td>
                                </tr>
                                <?php endforeach; ?>
                            <?php else: ?>
                                <tr>
                                    <td colspan="8" class="text-center">
                                        <p>No subjects found in the system.</p>
                                        <button class="btn btn-primary" onclick="window.location.href='add_subject.php'">
                                            Add First Subject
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
            const rows = document.querySelectorAll('#subjectsTable tbody tr');
            
            rows.forEach(row => {
                const text = row.textContent.toLowerCase();
                row.style.display = text.includes(searchTerm) ? '' : 'none';
            });
        });

        // Grade level filter
        document.getElementById('gradeFilter').addEventListener('change', function(e) {
            const selectedLevel = e.target.value;
            const rows = document.querySelectorAll('#subjectsTable tbody tr');
            
            rows.forEach(row => {
                const levelCell = row.cells[3]; // Grade Level column
                if (selectedLevel === '' || levelCell.textContent.includes(selectedLevel)) {
                    row.style.display = '';
                } else {
                    row.style.display = 'none';
                }
            });
        });

        // Subject action functions
        function viewSubject(subjectId) {
            window.location.href = `view_subject.php?id=${subjectId}`;
        }

        function editSubject(subjectId) {
            window.location.href = `edit_subject.php?id=${subjectId}`;
        }

        function deleteSubject(subjectId) {
            if (confirm('Are you sure you want to delete this subject?')) {
                window.location.href = `delete_subject.php?id=${subjectId}`;
            }
        }

        function exportSubjectRecords() {
            // Simple CSV export
            const table = document.getElementById('subjectsTable');
            const rows = table.querySelectorAll('tbody tr');
            
            let csv = 'Subject ID,Subject Name,Subject Code,Grade Level,Units,Status\n';
            
            rows.forEach(row => {
                const cells = row.querySelectorAll('td');
                const rowData = Array.from(cells).slice(0, -1).map(cell => cell.textContent.trim()).join(',');
                csv += rowData + '\n';
            });
            
            const blob = new Blob([csv], { type: 'text/csv' });
            const url = window.URL.createObjectURL(blob);
            const a = document.createElement('a');
            a.href = url;
            a.download = 'subject_records.csv';
            a.click();
        }
    </script>
</body>
</html>

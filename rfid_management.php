<?php
session_start();
require_once 'backend/config/database.php';
require_once 'backend/classes/Auth.php';

$database = new Database();
$db = $database->getConnection();
$auth = new Auth($database);

// Require login and admin/teacher role
$auth->requireLogin();
$auth->requireRole(['admin', 'teacher']);

// Get current user info
$current_user = $auth->getCurrentUser();

// Handle form submissions
$message = '';
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    
    switch ($action) {
        case 'assign_rfid':
            $student_id = $_POST['student_id'] ?? '';
            $rfid_uid = $_POST['rfid_uid'] ?? '';
            
            if (empty($student_id) || empty($rfid_uid)) {
                $error = 'Student ID and RFID UID are required';
            } else {
                try {
                    // Check if student exists
                    $check_stmt = $db->prepare("SELECT student_id FROM students WHERE student_id = :student_id");
                    $check_stmt->bindParam(':student_id', $student_id);
                    $check_stmt->execute();
                    
                    if (!$check_stmt->fetch()) {
                        $error = 'Student not found';
                    } else {
                        // Update RFID assignment
                        $update_stmt = $db->prepare("UPDATE students SET rfid_uid = :rfid_uid WHERE student_id = :student_id");
                        $update_stmt->bindParam(':rfid_uid', $rfid_uid);
                        $update_stmt->bindParam(':student_id', $student_id);
                        $update_stmt->execute();
                        
                        $message = 'RFID card assigned successfully!';
                    }
                } catch (PDOException $e) {
                    $error = 'Error assigning RFID: ' . $e->getMessage();
                }
            }
            break;
            
        case 'remove_rfid':
            $student_id = $_POST['student_id'] ?? '';
            
            if (empty($student_id)) {
                $error = 'Student ID is required';
            } else {
                try {
                    // Remove RFID assignment
                    $update_stmt = $db->prepare("UPDATE students SET rfid_uid = NULL WHERE student_id = :student_id");
                    $update_stmt->bindParam(':student_id', $student_id);
                    $update_stmt->execute();
                    
                    $message = 'RFID card removed successfully!';
                } catch (PDOException $e) {
                    $error = 'Error removing RFID: ' . $e->getMessage();
                }
            }
            break;
    }
}

// Get all students with RFID status
$students = [];
try {
    $stmt = $db->prepare("SELECT s.student_id, s.lrn, s.first_name, s.last_name, s.middle_name, 
                             s.grade_id, s.section_id, s.rfid_uid, s.enrollment_date,
                             gl.grade_name, sec.section_name
                             FROM students s
                             LEFT JOIN grade_levels gl ON s.grade_id = gl.grade_id
                             LEFT JOIN sections sec ON s.section_id = sec.section_id
                             WHERE s.is_active = 1
                             ORDER BY gl.grade_level, sec.section_name, s.last_name, s.first_name");
    $stmt->execute();
    $students = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    $students = [];
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>RFID Management - School Management System</title>
    <link rel="stylesheet" href="assets/css/style.css">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        .rfid-container {
            max-width: 1200px;
            margin: 0 auto;
            padding: 20px;
        }
        .rfid-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 20px;
        }
        .rfid-controls {
            display: flex;
            gap: 15px;
            align-items: center;
        }
        .form-input, .form-select {
            padding: 10px;
            border: 1px solid #ddd;
            border-radius: 6px;
            font-size: 14px;
        }
        .btn {
            padding: 10px 20px;
            border: none;
            border-radius: 6px;
            cursor: pointer;
            font-size: 14px;
            font-weight: 500;
        }
        .btn-primary {
            background: #3b82f6;
            color: white;
        }
        .btn-danger {
            background: #ef4444;
            color: white;
        }
        .btn-success {
            background: #10b981;
            color: white;
        }
        .rfid-table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 20px;
        }
        .rfid-table th,
        .rfid-table td {
            padding: 12px;
            text-align: left;
            border-bottom: 1px solid #e5e7eb;
        }
        .rfid-table th {
            background: #f9fafb;
            font-weight: 600;
            color: #374151;
        }
        .rfid-table tr:hover {
            background: #f9fafb;
        }
        .rfid-status {
            display: inline-flex;
            align-items: center;
            gap: 4px;
            padding: 2px 6px;
            border-radius: 4px;
            font-size: 11px;
            font-weight: 500;
        }
        .rfid-assigned {
            background: #d1fae5;
            color: #065f46;
        }
        .rfid-unassigned {
            background: #f3f4f6;
            color: #6b7280;
        }
        .alert {
            padding: 10px 20px;
            border-radius: 6px;
            margin: 10px 0;
        }
        .alert-success {
            background: #d1fae5;
            color: #065f46;
            border: 1px solid #10b981;
        }
        .alert-error {
            background: #fee2e2;
            color: #991b1b;
            border: 1px solid #ef4444;
        }
        .search-bar {
            display: flex;
            gap: 10px;
            margin-bottom: 20px;
        }
        .search-input {
            flex: 1;
            padding: 10px;
            border: 1px solid #ddd;
            border-radius: 6px;
            font-size: 14px;
        }
    </style>
</head>
<body>
    <div class="rfid-container">
        <div class="rfid-header">
            <h1>RFID Card Management</h1>
            <a href="dashboard.php" style="text-decoration: none; color: #3b82f6;">
                <i class="fas fa-arrow-left"></i> Back to Dashboard
            </a>
        </div>
        
        <?php if ($message): ?>
            <div class="alert alert-success">
                <?php echo htmlspecialchars($message); ?>
            </div>
        <?php endif; ?>
        
        <?php if ($error): ?>
            <div class="alert alert-error">
                <?php echo htmlspecialchars($error); ?>
            </div>
        <?php endif; ?>

        <!-- RFID Assignment Form -->
        <div class="rfid-controls">
            <form method="POST">
                <input type="hidden" name="action" value="assign_rfid">
                
                <div>
                    <label for="studentSelect">Select Student:</label>
                    <select id="studentSelect" name="student_id" class="form-select" required>
                        <option value="">Choose a student...</option>
                        <?php foreach ($students as $student): ?>
                            <option value="<?php echo $student['student_id']; ?>">
                                <?php echo htmlspecialchars($student['first_name'] . ' ' . $student['last_name']); ?>
                                (<?php echo htmlspecialchars($student['lrn']); ?>)
                                <?php echo !empty($student['rfid_uid']) ? '- No RFID' : '- RFID: ' . substr($student['rfid_uid'], 0, 8); ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                
                <div>
                    <label for="rfidInput">RFID UID:</label>
                    <input type="text" id="rfidInput" name="rfid_uid" class="form-input" 
                           placeholder="Scan RFID card or enter UID manually" maxlength="32">
                </div>
                
                <button type="submit" class="btn btn-primary">Assign RFID</button>
            </form>
        </div>

        <!-- RFID Status Table -->
        <div class="rfid-table-container">
            <table class="rfid-table">
                <thead>
                    <tr>
                        <th>Student ID</th>
                        <th>Name</th>
                        <th>LRN</th>
                        <th>Grade & Section</th>
                        <th>RFID Status</th>
                        <th>RFID UID</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($students as $student): ?>
                        <tr>
                            <td><?php echo htmlspecialchars($student['student_id']); ?></td>
                            <td>
                                <strong><?php echo htmlspecialchars($student['first_name'] . ' ' . $student['last_name']); ?></strong>
                                <?php if ($student['middle_name']): ?>
                                    <span><?php echo htmlspecialchars($student['middle_name']); ?></span>
                                <?php endif; ?>
                            </td>
                            <td><?php echo htmlspecialchars($student['lrn']); ?></td>
                            <td>
                                <?php echo htmlspecialchars($student['grade_name'] ?? 'N/A'); ?>
                                <?php if ($student['section_name']): ?>
                                    - <?php echo htmlspecialchars($student['section_name']); ?>
                                <?php endif; ?>
                            </td>
                            <td>
                                <?php if ($student['rfid_uid']): ?>
                                    <span class="rfid-status rfid-assigned">
                                        <i class="fas fa-wifi"></i> Assigned
                                    </span>
                                <?php else: ?>
                                    <span class="rfid-status rfid-unassigned">
                                        <i class="fas fa-times"></i> Not Assigned
                                    </span>
                                <?php endif; ?>
                            </td>
                            <td>
                                <?php if ($student['rfid_uid']): ?>
                                    <code><?php echo htmlspecialchars(substr($student['rfid_uid'], 0, 8)); ?></code>
                                <?php else: ?>
                                    <span style="color: #6b7280;">-</span>
                                <?php endif; ?>
                            </td>
                            <td>
                                <?php if ($student['rfid_uid']): ?>
                                    <form method="POST" style="display: inline;">
                                        <input type="hidden" name="action" value="remove_rfid">
                                        <input type="hidden" name="student_id" value="<?php echo $student['student_id']; ?>">
                                        <button type="submit" class="btn btn-danger" 
                                                onclick="return confirm('Remove RFID card from <?php echo htmlspecialchars($student['first_name'] . ' ' . $student['last_name']); ?>?')">
                                            <i class="fas fa-trash"></i> Remove
                                        </button>
                                    </form>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>

    <script>
        // Auto-refresh every 30 seconds
        setTimeout(function() {
            window.location.reload();
        }, 30000);
        
        // Handle RFID scan simulation
        document.getElementById('rfidInput').addEventListener('input', function(e) {
            const value = e.target.value;
            if (value.length === 8 || value.length === 10 || value.length === 32) {
                // Auto-select student when RFID is entered
                const studentSelect = document.getElementById('studentSelect');
                const options = studentSelect.options;
                
                for (let i = 0; i < options.length; i++) {
                    const option = options[i];
                    const studentName = option.textContent;
                    
                    if (studentName.includes('RFID: ' + value) || 
                        studentName.includes('No RFID') && value.length === 32) {
                        studentSelect.value = option.value;
                        break;
                    }
                }
            }
        });
    </script>
</body>
</html>

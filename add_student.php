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

// Get parents (users with role 'parent')
$parents_data = [];
try {
    $stmt = $db->prepare("SELECT user_id, first_name, last_name, email FROM users WHERE role = 'parent' AND is_active = 1 ORDER BY last_name, first_name");
    $stmt->execute();
    $parents_data = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch(PDOException $e) {
    error_log("Error fetching parents: " . $e->getMessage());
    $parents_data = [];
}

// Get teachers (users with role 'teacher')
$teachers_data = [];
try {
    $stmt = $db->prepare("SELECT u.user_id, u.first_name, u.last_name, t.employee_id 
                          FROM users u 
                          LEFT JOIN teachers t ON u.user_id = t.user_id 
                          WHERE u.role = 'teacher' AND u.is_active = 1 
                          ORDER BY u.last_name, u.first_name");
    $stmt->execute();
    $teachers_data = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch(PDOException $e) {
    error_log("Error fetching teachers: " . $e->getMessage());
    $teachers_data = [];
}

// Get grade levels (de-duplicate by grade_level number)
$grade_levels = [];
try {
    $stmt = $db->query("SELECT grade_level, MAX(grade_id) AS grade_id, MAX(grade_name) AS grade_name
                        FROM grade_levels
                        WHERE is_active = 1
                        GROUP BY grade_level
                        ORDER BY grade_level");
    $grade_levels = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch(PDOException $e) {
    error_log("Error fetching grade levels: " . $e->getMessage());
    $grade_levels = [];
}


// Get sections (with teacher info)
$sections_data = [];
try {
    $stmt = $db->prepare("SELECT s.section_id, s.section_name, s.grade_id, s.teacher_id, 
                                 u.first_name as teacher_first_name, u.last_name as teacher_last_name,
                                 gl.grade_name
                          FROM sections s 
                          LEFT JOIN users u ON s.teacher_id = u.user_id 
                          LEFT JOIN grade_levels gl ON s.grade_id = gl.grade_id
                          WHERE s.is_active = 1 
                          ORDER BY gl.grade_level, s.section_name");
    $stmt->execute();
    $sections_data = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch(PDOException $e) {
    error_log("Error fetching sections: " . $e->getMessage());
    $sections_data = [];
}

// Handle form submission
$error_message = '';
$success_message = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Get form data
    $lrn = trim($_POST['lrn'] ?? '');
    $first_name = trim($_POST['first_name'] ?? '');
    $last_name = trim($_POST['last_name'] ?? '');
    $middle_name = trim($_POST['middle_name'] ?? '');
    $birth_date = $_POST['birth_date'] ?? '';
    $gender = $_POST['gender'] ?? '';
    $address = trim($_POST['address'] ?? '');
    $phone = trim($_POST['phone'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $parent_id = $_POST['parent_id'] ?? '';
    $teacher_id = !empty($_POST['teacher_id']) ? $_POST['teacher_id'] : null;
    $section_id = !empty($_POST['section_id']) ? $_POST['section_id'] : null;
    $grade_id = $_POST['grade_id'] ?? '';
    $enrollment_date = $_POST['enrollment_date'] ?? date('Y-m-d');

    // Validation
    if (empty($lrn) || empty($first_name) || empty($last_name) || empty($birth_date) || 
        empty($gender) || empty($address) || empty($parent_id) || empty($grade_id)) {
        $error_message = "Please fill in all required fields.";
    } elseif (!empty($lrn) && !preg_match('/^\d{10,12}$/', $lrn)) {
        $error_message = "LRN must be 10-12 digits.";
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL) && !empty($email)) {
        $error_message = "Please enter a valid email address.";
    } else {
        try {
            // Check if LRN already exists
            $check_stmt = $db->prepare("SELECT student_id FROM students WHERE lrn = :lrn");
            $check_stmt->bindParam(':lrn', $lrn);
            $check_stmt->execute();
            
            if ($check_stmt->fetch()) {
                $error_message = "LRN already exists in the system.";
            } else {
                // Insert new student with student_id matching parent_id
                $insert_stmt = $db->prepare("INSERT INTO students (student_id, lrn, first_name, last_name, middle_name, birth_date, gender, address, phone, email, parent_id, teacher_id, section_id, grade_id, enrollment_date) 
                                           VALUES (:parent_id, :lrn, :first_name, :last_name, :middle_name, :birth_date, :gender, :address, :phone, :email, :parent_id, :teacher_id, :section_id, :grade_id, :enrollment_date)");
                
                $insert_stmt->bindParam(':parent_id', $parent_id);
                $insert_stmt->bindParam(':lrn', $lrn);
                $insert_stmt->bindParam(':first_name', $first_name);
                $insert_stmt->bindParam(':last_name', $last_name);
                $insert_stmt->bindParam(':middle_name', $middle_name);
                $insert_stmt->bindParam(':birth_date', $birth_date);
                $insert_stmt->bindParam(':gender', $gender);
                $insert_stmt->bindParam(':address', $address);
                $insert_stmt->bindParam(':phone', $phone);
                $insert_stmt->bindParam(':email', $email);
                $insert_stmt->bindParam(':teacher_id', $teacher_id);
                $insert_stmt->bindParam(':section_id', $section_id);
                $insert_stmt->bindParam(':grade_id', $grade_id);
                $insert_stmt->bindParam(':enrollment_date', $enrollment_date);
                
                if ($insert_stmt->execute()) {
                    $success_message = "Student added successfully!";
                    // Clear form
                    $_POST = array();
                } else {
                    $error_message = "Error adding student. Please try again.";
                    // Log the actual database error for debugging
                    error_log("Database error: " . print_r($insert_stmt->errorInfo(), true));
                }
            }
        } catch(PDOException $e) {
            error_log("Error adding student: " . $e->getMessage());
            $error_message = "Database error. Please try again.";
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Add New Student - School Management System</title>
    <link rel="stylesheet" href="assets/css/style.css">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        .form-container {
            max-width: 800px;
            margin: 0 auto;
            padding: 2rem;
            background: white;
            border-radius: 12px;
            box-shadow: 0 4px 6px rgba(0, 0, 0, 0.1);
        }
        
        .form-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: 1.5rem;
            margin-bottom: 1.5rem;
        }
        
        .form-group {
            display: flex;
            flex-direction: column;
        }
        
        .form-group.full-width {
            grid-column: 1 / -1;
        }
        
        .form-group label {
            font-weight: 500;
            margin-bottom: 0.5rem;
            color: #374151;
        }
        
        .form-group label .required {
            color: #ef4444;
        }
        
        .form-group input,
        .form-group select,
        .form-group textarea {
            padding: 0.75rem;
            border: 1px solid #d1d5db;
            border-radius: 8px;
            font-size: 1rem;
            transition: border-color 0.2s;
        }
        
        .form-group input:focus,
        .form-group select:focus,
        .form-group textarea:focus {
            outline: none;
            border-color: #800000;
            box-shadow: 0 0 0 3px rgba(128, 0, 0, 0.1);
        }
        
        .form-group textarea {
            resize: vertical;
            min-height: 100px;
        }
        
        .form-actions {
            display: flex;
            gap: 1rem;
            justify-content: flex-end;
            margin-top: 2rem;
        }
        
        .alert {
            padding: 1rem;
            border-radius: 8px;
            margin-bottom: 1.5rem;
        }
        
        .alert-success {
            background-color: #10b981;
            color: white;
        }
        
        .alert-error {
            background-color: #ef4444;
            color: white;
        }
        
        .section-title {
            font-size: 1.25rem;
            font-weight: 600;
            margin: 2rem 0 1rem 0;
            color: #1f2937;
            border-bottom: 2px solid #e5e7eb;
            padding-bottom: 0.5rem;
        }
        
        .section-title:first-child {
            margin-top: 0;
        }
        
        .radio-group {
            display: flex;
            gap: 1.5rem;
            margin-top: 0.5rem;
        }
        
        .radio-option {
            display: flex;
            align-items: center;
            gap: 0.5rem;
        }
        
        .radio-option input[type="radio"] {
            width: auto;
        }
    </style>
</head>
<body>
    <div class="admin-layout">
        <!-- Sidebar -->
        <aside class="sidebar" id="sidebar">
            <div class="sidebar-header">
                <div class="logo">
                    <div class="logo-icon">S</div>
                    <div class="logo-text">
                        <h1>School Admin</h1>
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
                    <h1>Add New Student</h1>
                    <div class="header-actions">
                        <a href="student_records.php" class="btn btn-outline">
                            <i class="fas fa-arrow-left"></i>
                            Back to Students
                        </a>
                    </div>
                </div>
            </header>

            <div class="content-body">
                <div class="form-container">
                    <?php if (!empty($success_message)): ?>
                        <div class="alert alert-success">
                            <i class="fas fa-check-circle"></i>
                            <?php echo htmlspecialchars($success_message); ?>
                        </div>
                    <?php endif; ?>
                    
                    <?php if (!empty($error_message)): ?>
                        <div class="alert alert-error">
                            <i class="fas fa-exclamation-circle"></i>
                            <?php echo htmlspecialchars($error_message); ?>
                        </div>
                    <?php endif; ?>

                    <form method="POST" action="">
                        <!-- Personal Information -->
                        <h2 class="section-title">Personal Information</h2>
                        <div class="form-grid">
                            <div class="form-group">
                                <label for="lrn">Learner's Reference Number (LRN) <span class="required">*</span></label>
                                <input type="text" id="lrn" name="lrn" value="<?php echo htmlspecialchars($_POST['lrn'] ?? ''); ?>" 
                                       placeholder="12-digit LRN" maxlength="12" pattern="\d{12}" required>
                            </div>
                            
                            <div class="form-group">
                                <label for="first_name">First Name <span class="required">*</span></label>
                                <input type="text" id="first_name" name="first_name" value="<?php echo htmlspecialchars($_POST['first_name'] ?? ''); ?>" required>
                            </div>
                            
                            <div class="form-group">
                                <label for="last_name">Last Name <span class="required">*</span></label>
                                <input type="text" id="last_name" name="last_name" value="<?php echo htmlspecialchars($_POST['last_name'] ?? ''); ?>" required>
                            </div>
                            
                            <div class="form-group">
                                <label for="middle_name">Middle Name</label>
                                <input type="text" id="middle_name" name="middle_name" value="<?php echo htmlspecialchars($_POST['middle_name'] ?? ''); ?>">
                            </div>
                            
                            <div class="form-group">
                                <label for="birth_date">Birth Date <span class="required">*</span></label>
                                <input type="date" id="birth_date" name="birth_date" value="<?php echo htmlspecialchars($_POST['birth_date'] ?? ''); ?>" required>
                            </div>
                            
                            <div class="form-group">
                                <label>Gender <span class="required">*</span></label>
                                <div class="radio-group">
                                    <div class="radio-option">
                                        <input type="radio" id="male" name="gender" value="male" <?php echo (($_POST['gender'] ?? '') === 'male') ? 'checked' : ''; ?> required>
                                        <label for="male">Male</label>
                                    </div>
                                    <div class="radio-option">
                                        <input type="radio" id="female" name="gender" value="female" <?php echo (($_POST['gender'] ?? '') === 'female') ? 'checked' : ''; ?> required>
                                        <label for="female">Female</label>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- Contact Information -->
                        <h2 class="section-title">Contact Information</h2>
                        <div class="form-grid">
                            <div class="form-group full-width">
                                <label for="address">Address <span class="required">*</span></label>
                                <textarea id="address" name="address" required><?php echo htmlspecialchars($_POST['address'] ?? ''); ?></textarea>
                            </div>
                            
                            <div class="form-group">
                                <label for="phone">Phone Number</label>
                                <input type="tel" id="phone" name="phone" value="<?php echo htmlspecialchars($_POST['phone'] ?? ''); ?>" placeholder="09XX-XXX-XXXX">
                            </div>
                            
                            <div class="form-group">
                                <label for="email">Email Address</label>
                                <input type="email" id="email" name="email" value="<?php echo htmlspecialchars($_POST['email'] ?? ''); ?>" placeholder="student@example.com">
                            </div>
                        </div>

                        <!-- Academic Information -->
                        <h2 class="section-title">Academic Information</h2>
                        <div class="form-grid">
                            <div class="form-group">
                                <label for="parent_id">Parent/Guardian <span class="required">*</span></label>
                                <select id="parent_id" name="parent_id" required>
                                    <option value="">Select Parent/Guardian</option>
                                    <?php foreach ($parents_data as $parent): ?>
                                        <option value="<?php echo $parent['user_id']; ?>" <?php echo (($_POST['parent_id'] ?? '') == $parent['user_id']) ? 'selected' : ''; ?>>
                                            <?php echo htmlspecialchars($parent['first_name'] . ' ' . $parent['last_name']); ?> 
                                            (<?php echo htmlspecialchars($parent['email']); ?>)
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            
                            <div class="form-group">
                                <label for="grade_id">Grade Level <span class="required">*</span></label>
                                <select id="grade_id" name="grade_id" required>
                                    <option value="">Select Grade Level</option>
                                    <?php foreach ($grade_levels as $grade): ?>
                                        <option value="<?php echo $grade['grade_id']; ?>" <?php echo (($_POST['grade_id'] ?? '') == $grade['grade_id']) ? 'selected' : ''; ?>>
                                            <?php echo htmlspecialchars($grade['grade_name']); ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            
                            <div class="form-group">
                                <label for="teacher_id">Advising Teacher</label>
                                <select id="teacher_id" name="teacher_id">
                                    <option value="">Select Teacher (Optional)</option>
                                    <?php foreach ($teachers_data as $teacher): ?>
                                        <option value="<?php echo $teacher['user_id']; ?>" 
                                                <?php echo (($_POST['teacher_id'] ?? '') == $teacher['user_id']) ? 'selected' : ''; ?>>
                                            <?php echo htmlspecialchars($teacher['first_name'] . ' ' . $teacher['last_name']); ?>
                                            <?php if ($teacher['employee_id']): ?>
                                                (ID: <?php echo htmlspecialchars($teacher['employee_id']); ?>)
                                            <?php endif; ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            
                            <div class="form-group">
                                <label for="enrollment_date">Enrollment Date</label>
                                <input type="date" id="enrollment_date" name="enrollment_date" value="<?php echo htmlspecialchars($_POST['enrollment_date'] ?? date('Y-m-d')); ?>">
                            </div>
                        </div>

                        <div class="form-actions">
                            <a href="student_records.php" class="btn btn-outline">
                                <i class="fas fa-times"></i>
                                Cancel
                            </a>
                            <button type="submit" class="btn btn-primary">
                                <i class="fas fa-save"></i>
                                Add Student
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </main>
    </div>

    <script>
        // Form validation
        document.querySelector('form').addEventListener('submit', function(e) {
            const lrn = document.getElementById('lrn').value;
            if (!/^\d{12}$/.test(lrn)) {
                e.preventDefault();
                alert('LRN must be exactly 12 digits.');
                return false;
            }
        });
    </script>
</body>
</html>

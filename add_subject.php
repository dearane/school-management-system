<?php
session_start();
require_once 'backend/config/database.php';
require_once 'backend/classes/Auth.php';

$database = new Database();
$db = $database->getConnection();
$auth = new Auth($database);

$auth->requireLogin();
$current_user = $auth->getCurrentUser();

$grade_levels = [];
try {
    $stmt = $db->query("SELECT grade_level, MAX(grade_id) AS grade_id, MAX(grade_name) AS grade_name
                        FROM grade_levels
                        WHERE is_active = 1
                        GROUP BY grade_level
                        ORDER BY grade_level");
    $grade_levels = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    error_log("Error fetching grade levels: " . $e->getMessage());
    $grade_levels = [];
}


$error_message = '';
$success_message = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $subject_code = trim($_POST['subject_code'] ?? '');
    $subject_name = trim($_POST['subject_name'] ?? '');
    $grade_id = $_POST['grade_id'] ?? '';
    $units = $_POST['units'] ?? '';
    $is_active = isset($_POST['is_active']) ? 1 : 0;

    if (empty($subject_code) || empty($subject_name) || empty($grade_id) || $units === '') {
        $error_message = 'Please fill in all required fields.';
    } elseif (!ctype_digit($units) || (int)$units < 1) {
        $error_message = 'Units must be a positive integer.';
    } else {
        try {
            $check_stmt = $db->prepare("SELECT subject_id FROM subjects WHERE subject_code = :subject_code OR subject_name = :subject_name");
            $check_stmt->bindParam(':subject_code', $subject_code);
            $check_stmt->bindParam(':subject_name', $subject_name);
            $check_stmt->execute();

            if ($check_stmt->fetch()) {
                $error_message = 'A subject with that code or name already exists.';
            } else {
                $insert_stmt = $db->prepare("INSERT INTO subjects (subject_code, subject_name, grade_id, units, is_active) VALUES (:subject_code, :subject_name, :grade_id, :units, :is_active)");
                $insert_stmt->bindParam(':subject_code', $subject_code);
                $insert_stmt->bindParam(':subject_name', $subject_name);
                $insert_stmt->bindParam(':grade_id', $grade_id);
                $insert_stmt->bindParam(':units', $units, PDO::PARAM_INT);
                $insert_stmt->bindParam(':is_active', $is_active, PDO::PARAM_INT);

                if ($insert_stmt->execute()) {
                    $success_message = 'Subject added successfully!';
                    $_POST = [];
                } else {
                    $error_message = 'Unable to add subject. Please try again.';
                    error_log('Error inserting subject: ' . print_r($insert_stmt->errorInfo(), true));
                }
            }
        } catch (PDOException $e) {
            error_log('Error adding subject: ' . $e->getMessage());
            $error_message = 'Database error occurred. Please try again later.';
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Add New Subject - School Management System</title>
    <link rel="stylesheet" href="assets/css/style.css">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        .form-container {
            max-width: 940px;
            margin: 0 auto;
            padding: 2.5rem;
            background: #ffffff;
            border-radius: 24px;
            box-shadow: 0 20px 50px rgba(15, 23, 42, 0.08);
        }
        .form-grid {
            display: grid;
            grid-template-columns: repeat(2, minmax(0, 1fr));
            gap: 1.5rem;
        }
        .form-grid .form-group.full-width {
            grid-column: 1 / -1;
        }
        .form-label {
            margin-bottom: 0.75rem;
        }
        .form-input,
        .form-select,
        .form-textarea {
            min-height: 48px;
            font-size: 0.95rem;
        }
        .form-textarea {
            min-height: 140px;
        }
        .checkbox-field {
            display: flex;
            align-items: center;
            gap: 0.75rem;
            font-size: 0.95rem;
            color: #374151;
            margin-top: 0.35rem;
        }
        .checkbox-field input {
            width: auto;
            height: auto;
            margin: 0;
        }
        .button-row {
            display: flex;
            justify-content: flex-end;
            gap: 1rem;
            flex-wrap: wrap;
            margin-top: 1.75rem;
        }
        .section-title {
            margin-bottom: 1.5rem;
            font-size: 1.4rem;
            font-weight: 700;
            color: #111827;
        }
        @media (max-width: 768px) {
            .form-grid {
                grid-template-columns: 1fr;
            }
        }
    </style>
</head>
<body>
    <div class="admin-layout">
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
                    <a href="student_records.php" class="nav-item">
                        <i class="fas fa-graduation-cap"></i>
                        Student Records
                    </a>
                </div>

                <div class="nav-section">
                    <div class="nav-section-title">Academic</div>
                    <a href="subjects.php" class="nav-item active">
                        <i class="fas fa-book-open"></i>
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

        <main class="main-content">
            <header class="content-header">
                <div class="header-content">
                    <h1>Add New Subject</h1>
                    <div class="header-actions">
                        <button class="btn btn-outline" onclick="window.location.href='subjects.php'">
                            <i class="fas fa-arrow-left"></i>
                            Back to Subjects
                        </button>
                    </div>
                </div>
            </header>

            <div class="content-body">
                <div class="form-container">
                    <?php if (!empty($success_message)): ?>
                        <div class="alert alert-success"><?php echo $success_message; ?></div>
                    <?php endif; ?>
                    <?php if (!empty($error_message)): ?>
                        <div class="alert alert-error"><?php echo $error_message; ?></div>
                    <?php endif; ?>

                    <p class="section-title">Subject Details</p>
                    <form method="POST" action="add_subject.php">
                        <div class="form-grid">
                            <div class="form-group">
                                <label class="form-label" for="subject_code">Subject Code <span class="required">*</span></label>
                                <input class="form-input" type="text" id="subject_code" name="subject_code" required value="<?php echo htmlspecialchars($_POST['subject_code'] ?? ''); ?>">
                            </div>
                            <div class="form-group">
                                <label class="form-label" for="subject_name">Subject Name <span class="required">*</span></label>
                                <input class="form-input" type="text" id="subject_name" name="subject_name" required value="<?php echo htmlspecialchars($_POST['subject_name'] ?? ''); ?>">
                            </div>
                            <div class="form-group">
                                <label class="form-label" for="grade_id">Grade Level <span class="required">*</span></label>
                                <select class="form-select" id="grade_id" name="grade_id" required>
                                    <option value="">Select Grade Level</option>
                                    <?php foreach ($grade_levels as $grade): ?>
                                        <option value="<?php echo $grade['grade_id']; ?>" <?php echo (($_POST['grade_id'] ?? '') == $grade['grade_id']) ? 'selected' : ''; ?>><?php echo htmlspecialchars($grade['grade_name']); ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div class="form-group">
                                <label class="form-label" for="units">Units <span class="required">*</span></label>
                                <input class="form-input" type="number" id="units" name="units" min="1" value="<?php echo htmlspecialchars($_POST['units'] ?? '1'); ?>" required>
                            </div>
                                                        <div class="form-group full-width">
                                <label class="checkbox-field">
                                    <input type="checkbox" name="is_active" value="1" <?php echo isset($_POST['is_active']) ? 'checked' : ''; ?>>
                                    Active subject
                                </label>
                            </div>
                        </div>

                        <div class="button-row">
                            <button type="button" class="btn btn-outline" onclick="window.location.href='subjects.php'">Cancel</button>
                            <button type="submit" class="btn btn-primary">Save Subject</button>
                        </div>
                    </form>
                </div>
            </div>
        </main>
    </div>
</body>
</html>

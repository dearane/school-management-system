<?php
/**
 * User Management Class
 * Handles all user-related operations
 */

class UserManager {
    private $db;
    
    public function __construct($database) {
        $this->db = $database->getConnection();
    }
    
    /**
     * Get all users with optional filtering
     */
    public function getUsers($role = null, $search = null, $limit = 50, $offset = 0) {
        try {
            $sql = "SELECT u.user_id, u.username, u.email, u.first_name, u.last_name, 
                           u.role, u.phone, u.is_active, u.created_at, u.last_login,
                           t.employee_id, t.department
                    FROM users u
                    LEFT JOIN teachers t ON u.user_id = t.user_id
                    WHERE 1=1";
            
            $params = [];
            
            if ($role) {
                $sql .= " AND u.role = :role";
                $params[':role'] = $role;
            }
            
            if ($search) {
                $sql .= " AND (u.first_name LIKE :search OR u.last_name LIKE :search OR 
                             u.username LIKE :search OR u.email LIKE :search)";
                $params[':search'] = '%' . $search . '%';
            }
            
            $sql .= " ORDER BY u.created_at DESC LIMIT :limit OFFSET :offset";
            $params[':limit'] = $limit;
            $params[':offset'] = $offset;
            
            $stmt = $this->db->prepare($sql);
            foreach ($params as $key => $value) {
                   if ($key === ':limit' || $key === ':offset') {
                    $stmt->bindValue($key, $value, PDO::PARAM_INT);
                } else {
                    $stmt->bindValue($key, $value);
                }
            }
            $stmt->execute();
            
            return $stmt->fetchAll(PDO::FETCH_ASSOC);
        } catch(PDOException $exception) {
            error_log("Get users error: " . $exception->getMessage());
            return [];
        }
    }
    
    /**
     * Get user by ID
     */
    public function getUserById($user_id) {
        try {
            $sql = "SELECT u.*, t.employee_id, t.department, t.specialization, t.hire_date, t.salary
                    FROM users u
                    LEFT JOIN teachers t ON u.user_id = t.user_id
                    WHERE u.user_id = :user_id";
            
            $stmt = $this->db->prepare($sql);
            $stmt->bindParam(':user_id', $user_id);
            $stmt->execute();
            
            return $stmt->fetch(PDO::FETCH_ASSOC);
        } catch(PDOException $exception) {
            error_log("Get user by ID error: " . $exception->getMessage());
            return false;
        }
    }
    
    /**
     * Create new user
     */
    public function createUser($data) {
        try {
            $this->db->beginTransaction();
            
            // Insert into users table
            $sql = "INSERT INTO users (username, email, password_hash, first_name, last_name, 
                                     role, phone, address, is_active) 
                    VALUES (:username, :email, :password_hash, :first_name, :last_name, 
                           :role, :phone, :address, :is_active)";
            
            $stmt = $this->db->prepare($sql);
            $stmt->bindParam(':username', $data['username']);
            $stmt->bindParam(':email', $data['email']);
            $stmt->bindParam(':password_hash', $data['password_hash']);
            $stmt->bindParam(':first_name', $data['first_name']);
            $stmt->bindParam(':last_name', $data['last_name']);
            $stmt->bindParam(':role', $data['role']);
            $stmt->bindParam(':phone', $data['phone']);
            $stmt->bindParam(':address', $data['address']);
            $stmt->bindParam(':is_active', $data['is_active']);
            $stmt->execute();
            
            $user_id = $this->db->lastInsertId();
            
            // If user is a teacher, add to teachers table
            if ($data['role'] === 'teacher') {
                // Auto-generate employee_id if not provided or if duplicate
                if (empty($data['employee_id'])) {
                    $data['employee_id'] = $this->generateEmployeeId();
                } else {
                    // Check if employee_id already exists
                    $checkSql = "SELECT COUNT(*) as count FROM teachers WHERE employee_id = :employee_id";
                    $checkStmt = $this->db->prepare($checkSql);
                    $checkStmt->bindParam(':employee_id', $data['employee_id']);
                    $checkStmt->execute();
                    $result = $checkStmt->fetch(PDO::FETCH_ASSOC);
                    
                    if ($result['count'] > 0) {
                        // Auto-generate new employee_id
                        $data['employee_id'] = $this->generateEmployeeId();
                    }
                }
                
                $sql = "INSERT INTO teachers (user_id, employee_id, department, specialization, hire_date, salary) 
                        VALUES (:user_id, :employee_id, :department, :specialization, :hire_date, :salary)";
                
                $stmt = $this->db->prepare($sql);
                $stmt->bindParam(':user_id', $user_id);
                $stmt->bindParam(':employee_id', $data['employee_id']);
                $stmt->bindParam(':department', $data['department']);
                $stmt->bindParam(':specialization', $data['specialization']);
                $stmt->bindParam(':hire_date', $data['hire_date']);
                $stmt->bindParam(':salary', $data['salary']);
                $stmt->execute();
            }
            
            // Log the action
            $this->logActivity($_SESSION['user_id'], 'create', 'users', $user_id, null, $data);
            
            $this->db->commit();
            return $user_id;
            
        } catch(PDOException $exception) {
            $this->db->rollBack();
            $error_message = "Create user error: " . $exception->getMessage();
            error_log($error_message);
            
            // Return detailed error for debugging
            throw new Exception($error_message);
            return false;
        }
    }
    
    /**
     * Update user
     */
    public function updateUser($user_id, $data) {
        try {
            $this->db->beginTransaction();
            
            // Get old data for logging
            $old_data = $this->getUserById($user_id);
            
            // Update users table
            $sql = "UPDATE users SET username = :username, email = :email, first_name = :first_name, 
                                   last_name = :last_name, role = :role, phone = :phone, 
                                   address = :address, is_active = :is_active
                    WHERE user_id = :user_id";
            
            $stmt = $this->db->prepare($sql);
            $stmt->bindParam(':username', $data['username']);
            $stmt->bindParam(':email', $data['email']);
            $stmt->bindParam(':first_name', $data['first_name']);
            $stmt->bindParam(':last_name', $data['last_name']);
            $stmt->bindParam(':role', $data['role']);
            $stmt->bindParam(':phone', $data['phone']);
            $stmt->bindParam(':address', $data['address']);
            $stmt->bindParam(':is_active', $data['is_active']);
            $stmt->bindParam(':user_id', $user_id);
            $stmt->execute();
            
            // Update password if provided
            if (!empty($data['password'])) {
                $sql = "UPDATE users SET password_hash = :password_hash WHERE user_id = :user_id";
                $stmt = $this->db->prepare($sql);
                $stmt->bindParam(':password_hash', $data['password_hash']);
                $stmt->bindParam(':user_id', $user_id);
                $stmt->execute();
            }
            
            // Handle teacher-specific data
            if ($data['role'] === 'teacher') {
                // Check if teacher record exists
                $stmt = $this->db->prepare("SELECT teacher_id FROM teachers WHERE user_id = :user_id");
                $stmt->bindParam(':user_id', $user_id);
                $stmt->execute();
                $teacher_exists = $stmt->fetch(PDO::FETCH_ASSOC);
                
                if ($teacher_exists) {
                    // Update existing teacher record
                    $sql = "UPDATE teachers SET employee_id = :employee_id, department = :department, 
                                           specialization = :specialization, hire_date = :hire_date, salary = :salary
                            WHERE user_id = :user_id";
                } else {
                    // Insert new teacher record
                    $sql = "INSERT INTO teachers (user_id, employee_id, department, specialization, hire_date, salary) 
                            VALUES (:user_id, :employee_id, :department, :specialization, :hire_date, :salary)";
                }
                
                $stmt = $this->db->prepare($sql);
                $stmt->bindParam(':user_id', $user_id);
                $stmt->bindParam(':employee_id', $data['employee_id']);
                $stmt->bindParam(':department', $data['department']);
                $stmt->bindParam(':specialization', $data['specialization']);
                $stmt->bindParam(':hire_date', $data['hire_date']);
                $stmt->bindParam(':salary', $data['salary']);
                $stmt->execute();
            } else {
                // Remove teacher record if role changed from teacher
                $stmt = $this->db->prepare("DELETE FROM teachers WHERE user_id = :user_id");
                $stmt->bindParam(':user_id', $user_id);
                $stmt->execute();
            }
            
            // Log the action
            $this->logActivity($_SESSION['user_id'], 'update', 'users', $user_id, $old_data, $data);
            
            $this->db->commit();
            return true;
            
        } catch(PDOException $exception) {
            $this->db->rollBack();
            error_log("Update user error: " . $exception->getMessage());
            return false;
        }
    }
    
    /**
     * Delete user (deactivate + cleanup)
     * Instead of hard-deleting, this marks the user inactive to avoid FK/constraint issues
     * that can happen if other tables reference the user.
     */
    public function deleteUser($user_id) {
        try {
            $old_data = $this->getUserById($user_id);

            $this->db->beginTransaction();

            // Soft delete: deactivate user
            $stmt = $this->db->prepare("UPDATE users SET is_active = 0 WHERE user_id = :user_id");
            $stmt->bindParam(':user_id', $user_id);
            $stmt->execute();

            // If user is a teacher, remove teacher profile row (safe cleanup)
            $stmt = $this->db->prepare("DELETE FROM teachers WHERE user_id = :user_id");
            $stmt->bindParam(':user_id', $user_id);
            $stmt->execute();

            $this->db->commit();

            $this->logActivity($_SESSION['user_id'], 'delete', 'users', $user_id, $old_data, ['is_active' => 0]);

            return true;
        } catch(PDOException $exception) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            error_log("Delete user error: " . $exception->getMessage());
            return false;
        }
    }

    
    /**
     * Reset user password
     */
    public function resetPassword($user_id, $new_password) {
        try {
            $password_hash = password_hash($new_password, PASSWORD_DEFAULT);
            
            $sql = "UPDATE users SET password_hash = :password_hash WHERE user_id = :user_id";
            $stmt = $this->db->prepare($sql);
            $stmt->bindParam(':password_hash', $password_hash);
            $stmt->bindParam(':user_id', $user_id);
            $stmt->execute();
            
            // Log the action (without logging the actual password)
            $this->logActivity($_SESSION['user_id'], 'update', 'users', $user_id, null, ['password_reset' => true]);
            
            return true;
            
        } catch(PDOException $exception) {
            error_log("Reset password error: " . $exception->getMessage());
            return false;
        }
    }
    
    /**
     * Get user statistics
     */
    public function getUserStats() {
        try {
            $stats = [];
            
            // Total users by role
            $stmt = $this->db->query("SELECT role, COUNT(*) as count FROM users WHERE is_active = 1 GROUP BY role");
            $stats['by_role'] = $stmt->fetchAll(PDO::FETCH_ASSOC);
            
            // Recent registrations
            $stmt = $this->db->query("SELECT COUNT(*) as count FROM users WHERE created_at >= DATE_SUB(NOW(), INTERVAL 30 DAY) AND is_active = 1");
            $stats['recent_registrations'] = $stmt->fetch(PDO::FETCH_ASSOC)['count'];
            
            // Active vs inactive
            $stmt = $this->db->query("SELECT is_active, COUNT(*) as count FROM users GROUP BY is_active");
            $stats['active_status'] = $stmt->fetchAll(PDO::FETCH_ASSOC);
            
            return $stats;
            
        } catch(PDOException $exception) {
            error_log("Get user stats error: " . $exception->getMessage());
            return [];
        }
    }
    
    /**
     * Check if username exists
     */
    public function usernameExists($username, $exclude_user_id = null) {
        try {
            $sql = "SELECT user_id FROM users WHERE username = :username";
            if ($exclude_user_id) {
                $sql .= " AND user_id != :exclude_user_id";
            }
            
            $stmt = $this->db->prepare($sql);
            $stmt->bindParam(':username', $username);
            if ($exclude_user_id) {
                $stmt->bindParam(':exclude_user_id', $exclude_user_id);
            }
            $stmt->execute();
            
            return $stmt->fetch(PDO::FETCH_ASSOC) !== false;
            
        } catch(PDOException $exception) {
            error_log("Check username error: " . $exception->getMessage());
            return true; // Assume exists to prevent duplicates on error
        }
    }
    
    /**
     * Check if email exists
     */
    public function emailExists($email, $exclude_user_id = null) {
        try {
            $sql = "SELECT user_id FROM users WHERE email = :email";
            if ($exclude_user_id) {
                $sql .= " AND user_id != :exclude_user_id";
            }
            
            $stmt = $this->db->prepare($sql);
            $stmt->bindParam(':email', $email);
            if ($exclude_user_id) {
                $stmt->bindParam(':exclude_user_id', $exclude_user_id);
            }
            $stmt->execute();
            
            return $stmt->fetch(PDO::FETCH_ASSOC) !== false;
            
        } catch(PDOException $exception) {
            error_log("Check email error: " . $exception->getMessage());
            return true; // Assume exists to prevent duplicates on error
        }
    }
    
    /**
     * Log user activity
     */
    private function logActivity($user_id, $action, $table_name, $record_id, $old_values, $new_values) {
        // Only log if user_id is available
        if (!$user_id) {
            return;
        }
        
        try {
            $sql = "INSERT INTO audit_logs (user_id, action, table_name, record_id, old_values, new_values, ip_address, user_agent) 
                    VALUES (:user_id, :action, :table_name, :record_id, :old_values, :new_values, :ip_address, :user_agent)";
            
            $stmt = $this->db->prepare($sql);
            $stmt->bindParam(':user_id', $user_id);
            $stmt->bindParam(':action', $action);
            $stmt->bindParam(':table_name', $table_name);
            $stmt->bindParam(':record_id', $record_id);
            
            $old_json = $old_values ? json_encode($old_values) : null;
            $new_json = $new_values ? json_encode($new_values) : null;
            $ip_address = $_SERVER['REMOTE_ADDR'] ?? '127.0.0.1';
            $user_agent = $_SERVER['HTTP_USER_AGENT'] ?? 'Unknown';
            
            $stmt->bindParam(':old_values', $old_json);
            $stmt->bindParam(':new_values', $new_json);
            $stmt->bindParam(':ip_address', $ip_address);
            $stmt->bindParam(':user_agent', $user_agent);
            $stmt->execute();
            
        } catch(PDOException $exception) {
            error_log("Log activity error: " . $exception->getMessage());
        }
    }
    
    /**
     * Generate automatic username based on role
     */
    public function generateUsername($role) {
        try {
            // Get the count of users with the same role
            $sql = "SELECT COUNT(*) as count FROM users WHERE role = :role";
            $stmt = $this->db->prepare($sql);
            $stmt->bindParam(':role', $role);
            $stmt->execute();
            $result = $stmt->fetch(PDO::FETCH_ASSOC);
            $count = $result['count'];
            
            // Generate next number (count + 1)
            $nextNumber = $count + 1;
            
            // Format with 3 digits (001, 002, etc.)
            $formattedNumber = str_pad($nextNumber, 3, '0', STR_PAD_LEFT);
            
            // Generate username based on role
            switch(strtolower($role)) {
                case 'teacher':
                    return "teacher_G01-{$formattedNumber}";
                    break;
                case 'parent':
                    return "parent_G01-{$formattedNumber}";
                    break;
                case 'admin':
                    return "admin_G01-{$formattedNumber}";
                    break;
                default:
                    return "user_G01-{$formattedNumber}";
                    break;
            }
            
        } catch(PDOException $exception) {
            error_log("Generate username error: " . $exception->getMessage());
            return null;
        }
    }
    
    /**
     * Generate automatic employee ID for teachers
     */
    public function generateEmployeeId() {
        try {
            // Get the highest existing employee_id number
            $sql = "SELECT MAX(CAST(SUBSTRING(employee_id, 2) AS UNSIGNED)) as max_num FROM teachers WHERE employee_id REGEXP '^T[0-9]+$'";
            $stmt = $this->db->prepare($sql);
            $stmt->execute();
            $result = $stmt->fetch(PDO::FETCH_ASSOC);
            
            $nextNum = ($result['max_num'] ?? 0) + 1;
            
            // Format with 3 digits (T006, T007, etc.)
            return "T" . str_pad($nextNum, 3, '0', STR_PAD_LEFT);
            
        } catch(PDOException $exception) {
            error_log("Generate employee ID error: " . $exception->getMessage());
            return "T" . str_pad(rand(1, 999), 3, '0', STR_PAD_LEFT);
        }
    }
}
?>

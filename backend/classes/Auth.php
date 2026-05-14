<?php
/**
 * Authentication Class
 * Handles user login, logout, and session management
 */

class Auth {
    private $db;
    
    public function __construct($database) {
        $this->db = $database->getConnection();
    }
    
    /**
     * User login
     */
    public function login($username, $password) {
        try {
            $query = "SELECT user_id, username, email, password_hash, first_name, last_name, role, is_active 
                     FROM users WHERE username = :username OR email = :username LIMIT 1";
            
            $stmt = $this->db->prepare($query);
            $stmt->bindParam(':username', $username);
            $stmt->execute();
            
            $user = $stmt->fetch(PDO::FETCH_ASSOC);
            
            if ($user && $user['is_active'] && password_verify($password, $user['password_hash'])) {
                // Update last login
                $this->updateLastLogin($user['user_id']);
                
                // Set session variables
                $_SESSION['user_id'] = $user['user_id'];
                $_SESSION['username'] = $user['username'];
                $_SESSION['first_name'] = $user['first_name'];
                $_SESSION['last_name'] = $user['last_name'];
                $_SESSION['role'] = $user['role'];
                $_SESSION['logged_in'] = true;
                
                // Log the login
                $this->logActivity($user['user_id'], 'login');
                
                return true;
            }
            
            return false;
        } catch(PDOException $exception) {
            error_log("Login error: " . $exception->getMessage());
            return false;
        }
    }
    
    /**
     * User logout
     */
    public function logout() {
        if (isset($_SESSION['user_id'])) {
            $this->logActivity($_SESSION['user_id'], 'logout');
        }
        
        session_destroy();
        header('Location: ../login.php');
        exit();
    }
    
    /**
     * Check if user is logged in
     */
    public function isLoggedIn() {
        return isset($_SESSION['logged_in']) && $_SESSION['logged_in'] === true;
    }
    
    /**
     * Check if user has specific role
     */
    public function hasRole($role) {
        return isset($_SESSION['role']) && $_SESSION['role'] === $role;
    }
    
    /**
     * Require login to access page
     */
    public function requireLogin() {
        if (!$this->isLoggedIn()) {
            header('Location: ../login.php');
            exit();
        }
    }
    
    /**
     * Require specific role to access page
     */
    public function requireRole($role) {
        $this->requireLogin();
        
        if (!$this->hasRole($role)) {
            $_SESSION['error'] = 'Access denied. Insufficient permissions.';
            header('Location: dashboard.php');
            exit();
        }
    }
    
    /**
     * Get current user information
     */
    public function getCurrentUser() {
        if (!$this->isLoggedIn()) {
            return null;
        }
        
        try {
            $query = "SELECT user_id, username, email, first_name, last_name, role, profile_image 
                     FROM users WHERE user_id = :user_id LIMIT 1";
            
            $stmt = $this->db->prepare($query);
            $stmt->bindParam(':user_id', $_SESSION['user_id']);
            $stmt->execute();
            
            return $stmt->fetch(PDO::FETCH_ASSOC);
        } catch(PDOException $exception) {
            error_log("Get current user error: " . $exception->getMessage());
            return null;
        }
    }
    
    /**
     * Update last login timestamp
     */
    private function updateLastLogin($user_id) {
        try {
            $query = "UPDATE users SET last_login = CURRENT_TIMESTAMP WHERE user_id = :user_id";
            $stmt = $this->db->prepare($query);
            $stmt->bindParam(':user_id', $user_id);
            $stmt->execute();
        } catch(PDOException $exception) {
            error_log("Update last login error: " . $exception->getMessage());
        }
    }
    
    /**
     * Log user activity
     */
    private function logActivity($user_id, $action) {
        try {
            $query = "INSERT INTO audit_logs (user_id, action, ip_address, user_agent) 
                     VALUES (:user_id, :action, :ip_address, :user_agent)";
            
            $stmt = $this->db->prepare($query);
            $stmt->bindParam(':user_id', $user_id);
            $stmt->bindParam(':action', $action);
            $stmt->bindParam(':ip_address', $_SERVER['REMOTE_ADDR']);
            $stmt->bindParam(':user_agent', $_SERVER['HTTP_USER_AGENT']);
            $stmt->execute();
        } catch(PDOException $exception) {
            error_log("Log activity error: " . $exception->getMessage());
        }
    }
    
    /**
     * Hash password
     */
    public function hashPassword($password) {
        return password_hash($password, PASSWORD_DEFAULT);
    }
    
    /**
     * Verify password
     */
    public function verifyPassword($password, $hash) {
        return password_verify($password, $hash);
    }
}
?>

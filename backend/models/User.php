<?php
/**
 * User Model
 * AI Budgeting Web App - Faulu Microfinance Bank
 */

require_once __DIR__ . '/../config/config.php';

class User {
    private $conn;
    private $table_name = "users";
    
    public $id;
    public $full_name;
    public $email;
    public $phone;
    public $password_hash;
    public $role;
    public $created_at;
    public $last_login;
    public $is_verified;
    
    public function __construct($db) {
        $this->conn = $db;
    }
    
    // Register new user
    public function register($full_name, $email, $phone, $password) {
        try {
            // Check if email already exists
            if ($this->emailExists($email)) {
                return ['success' => false, 'message' => 'Email already exists'];
            }
            
            // Validate password
            if (!validatePassword($password)) {
                return ['success' => false, 'message' => 'Password must be at least 8 characters with uppercase, lowercase, and numbers'];
            }
            
            // Hash password
            $password_hash = password_hash($password, PASSWORD_ARGON2ID, ['cost' => HASH_COST]);
            
            // Insert user
            $query = "INSERT INTO " . $this->table_name . " 
                     (full_name, email, phone, password_hash) 
                     VALUES (:full_name, :email, :phone, :password_hash)";
            
            $stmt = $this->conn->prepare($query);
            
            // Sanitize inputs
            $full_name = sanitizeInput($full_name);
            $email = sanitizeInput($email);
            $phone = sanitizeInput($phone);
            
            // Bind values
            $stmt->bindParam(":full_name", $full_name);
            $stmt->bindParam(":email", $email);
            $stmt->bindParam(":phone", $phone);
            $stmt->bindParam(":password_hash", $password_hash);
            
            if ($stmt->execute()) {
                $user_id = $this->conn->lastInsertId();
                
                // Create wallet for user
                if ($this->createWallet($user_id)) {
                    return ['success' => true, 'user_id' => $user_id, 'message' => 'Registration successful'];
                } else {
                    return ['success' => false, 'message' => 'User registered but wallet creation failed'];
                }
            } else {
                return ['success' => false, 'message' => 'Registration failed'];
            }
        } catch(PDOException $exception) {
            return ['success' => false, 'message' => 'Database error: ' . $exception->getMessage()];
        }
    }
    
    // Check if email exists
    public function emailExists($email) {
        $query = "SELECT id FROM " . $this->table_name . " WHERE email = :email LIMIT 1";
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(":email", $email);
        $stmt->execute();
        
        return $stmt->rowCount() > 0;
    }
    
    // Create wallet for user
    private function createWallet($user_id) {
        $query = "INSERT INTO wallets (user_id, balance) VALUES (:user_id, 0)";
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(":user_id", $user_id);
        
        return $stmt->execute();
    }
    
    // Login user
    public function login($email, $password, $remember = false) {
        try {
            $query = "SELECT id, full_name, email, password_hash, role, last_login 
                     FROM " . $this->table_name . " 
                     WHERE email = :email LIMIT 1";
            
            $stmt = $this->conn->prepare($query);
            $stmt->bindParam(":email", $email);
            $stmt->execute();
            
            if ($stmt->rowCount() > 0) {
                $row = $stmt->fetch(PDO::FETCH_ASSOC);
                
                if (password_verify($password, $row['password_hash'])) {
                    // Update last login
                    $this->updateLastLogin($row['id']);
                    
                    // Set session
                    $_SESSION['user_id'] = $row['id'];
                    $_SESSION['full_name'] = $row['full_name'];
                    $_SESSION['email'] = $row['email'];
                    $_SESSION['role'] = $row['role'];
                    
                    // Set remember me cookie if requested
                    if ($remember) {
                        $token = generateToken();
                        $this->setRememberToken($row['id'], $token);
                        setcookie('remember_token', $token, time() + REMEMBER_LIFETIME, '/', '', false, true);
                    }
                    
                    return ['success' => true, 'user' => $row];
                } else {
                    return ['success' => false, 'message' => 'Invalid password'];
                }
            } else {
                return ['success' => false, 'message' => 'Email not found'];
            }
        } catch(PDOException $exception) {
            return ['success' => false, 'message' => 'Database error: ' . $exception->getMessage()];
        }
    }
    
    // Update last login
    private function updateLastLogin($user_id) {
        $query = "UPDATE " . $this->table_name . " SET last_login = NOW() WHERE id = :user_id";
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(":user_id", $user_id);
        $stmt->execute();
    }
    
    // Set remember token
    private function setRememberToken($user_id, $token) {
        // This would require a remember_tokens table - for now using session
        $_SESSION['remember_token'] = $token;
    }
    
    // Get user by ID
    public function getUserById($user_id) {
        try {
            $query = "SELECT id, full_name, email, phone, role, created_at, last_login 
                     FROM " . $this->table_name . " 
                     WHERE id = :user_id LIMIT 1";
            
            $stmt = $this->conn->prepare($query);
            $stmt->bindParam(":user_id", $user_id);
            $stmt->execute();
            
            if ($stmt->rowCount() > 0) {
                return $stmt->fetch(PDO::FETCH_ASSOC);
            }
            return null;
        } catch(PDOException $exception) {
            return null;
        }
    }
    
    // Update user profile
    public function updateProfile($user_id, $full_name, $email, $phone) {
        try {
            // Check if email is being changed and if it already exists
            $current_user = $this->getUserById($user_id);
            if ($current_user['email'] !== $email && $this->emailExists($email)) {
                return ['success' => false, 'message' => 'Email already exists'];
            }
            
            $query = "UPDATE " . $this->table_name . " 
                     SET full_name = :full_name, email = :email, phone = :phone 
                     WHERE id = :user_id";
            
            $stmt = $this->conn->prepare($query);
            
            $full_name = sanitizeInput($full_name);
            $email = sanitizeInput($email);
            $phone = sanitizeInput($phone);
            
            $stmt->bindParam(":full_name", $full_name);
            $stmt->bindParam(":email", $email);
            $stmt->bindParam(":phone", $phone);
            $stmt->bindParam(":user_id", $user_id);
            
            if ($stmt->execute()) {
                // Update session
                $_SESSION['full_name'] = $full_name;
                $_SESSION['email'] = $email;
                
                return ['success' => true, 'message' => 'Profile updated successfully'];
            } else {
                return ['success' => false, 'message' => 'Profile update failed'];
            }
        } catch(PDOException $exception) {
            return ['success' => false, 'message' => 'Database error: ' . $exception->getMessage()];
        }
    }
    
    // Change password
    public function changePassword($user_id, $current_password, $new_password) {
        try {
            // Get current password hash
            $query = "SELECT password_hash FROM " . $this->table_name . " WHERE id = :user_id LIMIT 1";
            $stmt = $this->conn->prepare($query);
            $stmt->bindParam(":user_id", $user_id);
            $stmt->execute();
            
            if ($stmt->rowCount() > 0) {
                $row = $stmt->fetch(PDO::FETCH_ASSOC);
                
                if (password_verify($current_password, $row['password_hash'])) {
                    // Validate new password
                    if (!validatePassword($new_password)) {
                        return ['success' => false, 'message' => 'New password must be at least 8 characters with uppercase, lowercase, and numbers'];
                    }
                    
                    // Hash new password
                    $new_password_hash = password_hash($new_password, PASSWORD_ARGON2ID, ['cost' => HASH_COST]);
                    
                    // Update password
                    $update_query = "UPDATE " . $this->table_name . " SET password_hash = :password_hash WHERE id = :user_id";
                    $update_stmt = $this->conn->prepare($update_query);
                    $update_stmt->bindParam(":password_hash", $new_password_hash);
                    $update_stmt->bindParam(":user_id", $user_id);
                    
                    if ($update_stmt->execute()) {
                        return ['success' => true, 'message' => 'Password changed successfully'];
                    } else {
                        return ['success' => false, 'message' => 'Password update failed'];
                    }
                } else {
                    return ['success' => false, 'message' => 'Current password is incorrect'];
                }
            } else {
                return ['success' => false, 'message' => 'User not found'];
            }
        } catch(PDOException $exception) {
            return ['success' => false, 'message' => 'Database error: ' . $exception->getMessage()];
        }
    }
    
    // Logout user
    public function logout() {
        // Destroy session
        session_destroy();
        
        // Clear remember me cookie
        if (isset($_COOKIE['remember_token'])) {
            setcookie('remember_token', '', time() - 3600, '/', '', false, true);
            unset($_COOKIE['remember_token']);
        }
        
        return ['success' => true, 'message' => 'Logged out successfully'];
    }
}
?>

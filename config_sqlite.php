<?php
// SQLite configuration for Practice 10
define('DB_FILE', __DIR__ . '/prac10_login.db');

// Session configuration
define('SESSION_TIMEOUT', 1800); // 30 minutes in seconds
define('REMEMBER_ME_DURATION', 604800); // 7 days in seconds

// Security settings
define('HASH_COST', 12);
define('MAX_LOGIN_ATTEMPTS', 5);
define('LOCKOUT_DURATION', 900); // 15 minutes in seconds

// Start session with secure settings
if (session_status() === PHP_SESSION_NONE) {
    ini_set('session.cookie_httponly', 1);
    ini_set('session.cookie_secure', 0); // Set to 1 for HTTPS
    ini_set('session.use_strict_mode', 1);
    session_start();
}

// SQLite Database connection
try {
    $pdo = new PDO("sqlite:" . DB_FILE);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    $pdo->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
    
    // Enable foreign key support
    $pdo->exec("PRAGMA foreign_keys = ON");
    
    // Create tables if they don't exist
    createTables($pdo);
    
} catch (PDOException $e) {
    die("Database connection failed: " . $e->getMessage());
}

// Create necessary tables
function createTables($pdo) {
    // Users table
    $pdo->exec("CREATE TABLE IF NOT EXISTS users (
        id INTEGER PRIMARY KEY AUTOINCREMENT,
        username VARCHAR(50) UNIQUE NOT NULL,
        email VARCHAR(100) UNIQUE NOT NULL,
        password VARCHAR(255) NOT NULL,
        role VARCHAR(10) DEFAULT 'user',
        created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
        last_login DATETIME NULL,
        is_active BOOLEAN DEFAULT 1,
        login_attempts INTEGER DEFAULT 0,
        locked_until DATETIME NULL
    )");
    
    // Sessions table
    $pdo->exec("CREATE TABLE IF NOT EXISTS user_sessions (
        session_id VARCHAR(128) PRIMARY KEY,
        user_id INTEGER NOT NULL,
        ip_address VARCHAR(45),
        user_agent TEXT,
        created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
        last_activity DATETIME DEFAULT CURRENT_TIMESTAMP,
        is_active BOOLEAN DEFAULT 1,
        FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
    )");
    
    // Login attempts table
    $pdo->exec("CREATE TABLE IF NOT EXISTS login_attempts (
        id INTEGER PRIMARY KEY AUTOINCREMENT,
        username VARCHAR(50),
        ip_address VARCHAR(45),
        attempt_time DATETIME DEFAULT CURRENT_TIMESTAMP,
        success BOOLEAN DEFAULT 0,
        user_agent TEXT
    )");
    
    // Remember me tokens table
    $pdo->exec("CREATE TABLE IF NOT EXISTS remember_tokens (
        id INTEGER PRIMARY KEY AUTOINCREMENT,
        user_id INTEGER NOT NULL,
        token_hash VARCHAR(255) NOT NULL,
        created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
        expires_at DATETIME NOT NULL,
        FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
    )");
    
    // Insert default users
    insertDefaultUsers($pdo);
}

// Insert default users if they don't exist
function insertDefaultUsers($pdo) {
    // Check if users already exist
    $stmt = $pdo->query("SELECT COUNT(*) FROM users");
    if ($stmt->fetchColumn() == 0) {
        // Create demo users
        $users = [
            [
                'username' => 'admin',
                'email' => 'admin@demo.com',
                'password' => password_hash('admin123', PASSWORD_DEFAULT),
                'role' => 'admin'
            ],
            [
                'username' => 'user1',
                'email' => 'user1@demo.com',
                'password' => password_hash('user123', PASSWORD_DEFAULT),
                'role' => 'user'
            ],
            [
                'username' => 'testuser',
                'email' => 'test@demo.com',
                'password' => password_hash('test123', PASSWORD_DEFAULT),
                'role' => 'user'
            ]
        ];
        
        $stmt = $pdo->prepare("INSERT INTO users (username, email, password, role) VALUES (?, ?, ?, ?)");
        
        foreach ($users as $user) {
            $stmt->execute([$user['username'], $user['email'], $user['password'], $user['role']]);
        }
    }
}

// Check if user is logged in
function isLoggedIn() {
    return isset($_SESSION['user_id']) && isset($_SESSION['username']);
}

// Get current user data
function getCurrentUser() {
    global $pdo;
    
    if (!isLoggedIn()) {
        return null;
    }
    
    $stmt = $pdo->prepare("SELECT * FROM users WHERE id = ?");
    $stmt->execute([$_SESSION['user_id']]);
    return $stmt->fetch();
}

// Log login attempt
function logLoginAttempt($username, $success = false) {
    global $pdo;
    
    $stmt = $pdo->prepare("INSERT INTO login_attempts (username, ip_address, success, user_agent) VALUES (?, ?, ?, ?)");
    $stmt->execute([
        $username,
        $_SERVER['REMOTE_ADDR'] ?? '127.0.0.1',
        $success,
        $_SERVER['HTTP_USER_AGENT'] ?? 'Unknown'
    ]);
}

// Check if user is locked out
function isUserLockedOut($username) {
    global $pdo;
    
    // Get user
    $stmt = $pdo->prepare("SELECT locked_until FROM users WHERE username = ?");
    $stmt->execute([$username]);
    $user = $stmt->fetch();
    
    if ($user && $user['locked_until']) {
        $lockedUntil = new DateTime($user['locked_until']);
        $now = new DateTime();
        
        if ($now < $lockedUntil) {
            return true;
        } else {
            // Unlock user
            $stmt = $pdo->prepare("UPDATE users SET locked_until = NULL, login_attempts = 0 WHERE username = ?");
            $stmt->execute([$username]);
        }
    }
    
    return false;
}

// Lock user account
function lockUserAccount($username) {
    global $pdo;
    
    $lockUntil = new DateTime();
    $lockUntil->add(new DateInterval('PT' . LOCKOUT_DURATION . 'S'));
    
    $stmt = $pdo->prepare("UPDATE users SET locked_until = ?, login_attempts = ? WHERE username = ?");
    $stmt->execute([$lockUntil->format('Y-m-d H:i:s'), MAX_LOGIN_ATTEMPTS, $username]);
}

// Authenticate user
function authenticateUser($username, $password) {
    global $pdo;
    
    // Check if user is locked out
    if (isUserLockedOut($username)) {
        return ['success' => false, 'message' => 'Account is temporarily locked due to too many failed attempts.'];
    }
    
    // Get user
    $stmt = $pdo->prepare("SELECT * FROM users WHERE username = ? OR email = ?");
    $stmt->execute([$username, $username]);
    $user = $stmt->fetch();
    
    if (!$user) {
        logLoginAttempt($username, false);
        return ['success' => false, 'message' => 'Invalid username or password.'];
    }
    
    // Check if account is active
    if (!$user['is_active']) {
        return ['success' => false, 'message' => 'Account is disabled. Please contact administrator.'];
    }
    
    // Verify password
    if (!password_verify($password, $user['password'])) {
        // Increment login attempts
        $attempts = $user['login_attempts'] + 1;
        
        if ($attempts >= MAX_LOGIN_ATTEMPTS) {
            lockUserAccount($username);
            logLoginAttempt($username, false);
            return ['success' => false, 'message' => 'Too many failed attempts. Account has been locked.'];
        } else {
            $stmt = $pdo->prepare("UPDATE users SET login_attempts = ? WHERE id = ?");
            $stmt->execute([$attempts, $user['id']]);
            
            logLoginAttempt($username, false);
            return ['success' => false, 'message' => 'Invalid username or password.'];
        }
    }
    
    // Successful login
    logLoginAttempt($username, true);
    
    // Reset login attempts and update last login
    $stmt = $pdo->prepare("UPDATE users SET login_attempts = 0, locked_until = NULL, last_login = CURRENT_TIMESTAMP WHERE id = ?");
    $stmt->execute([$user['id']]);
    
    // Create session
    session_regenerate_id(true);
    $_SESSION['user_id'] = $user['id'];
    $_SESSION['username'] = $user['username'];
    $_SESSION['role'] = $user['role'];
    $_SESSION['login_time'] = time();
    
    return ['success' => true, 'user' => $user];
}

// Logout user
function logout() {
    global $pdo;
    
    // Clean up session from database if exists
    if (isset($_SESSION['session_id'])) {
        $stmt = $pdo->prepare("DELETE FROM user_sessions WHERE session_id = ?");
        $stmt->execute([$_SESSION['session_id']]);
    }
    
    // Destroy session
    session_destroy();
    session_start();
    session_regenerate_id(true);
}

// Register new user
function registerUser($username, $email, $password) {
    global $pdo;
    
    // Check if username already exists
    $stmt = $pdo->prepare("SELECT id FROM users WHERE username = ? OR email = ?");
    $stmt->execute([$username, $email]);
    
    if ($stmt->fetch()) {
        return ['success' => false, 'message' => 'Username or email already exists.'];
    }
    
    // Hash password
    $hashedPassword = password_hash($password, PASSWORD_DEFAULT);
    
    // Insert user
    $stmt = $pdo->prepare("INSERT INTO users (username, email, password) VALUES (?, ?, ?)");
    
    try {
        $stmt->execute([$username, $email, $hashedPassword]);
        return ['success' => true, 'message' => 'Registration successful!'];
    } catch (PDOException $e) {
        return ['success' => false, 'message' => 'Registration failed. Please try again.'];
    }
}

// Sanitize input
function sanitizeInput($input) {
    return htmlspecialchars(trim($input), ENT_QUOTES, 'UTF-8');
}

// Validate email
function validateEmail($email) {
    return filter_var($email, FILTER_VALIDATE_EMAIL);
}

// Check session timeout
function checkSessionTimeout() {
    if (isset($_SESSION['login_time'])) {
        if (time() - $_SESSION['login_time'] > SESSION_TIMEOUT) {
            logout();
            return false;
        }
    }
    return true;
}

// Clean expired sessions
function cleanExpiredSessions() {
    global $pdo;
    
    $expiredTime = date('Y-m-d H:i:s', time() - SESSION_TIMEOUT);
    $stmt = $pdo->prepare("DELETE FROM user_sessions WHERE last_activity < ?");
    $stmt->execute([$expiredTime]);
}

// Run cleanup on every request
cleanExpiredSessions();
?>

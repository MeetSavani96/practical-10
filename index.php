<?php
require_once 'config_sqlite.php';

// Redirect to dashboard if already logged in
if (isLoggedIn()) {
    header('Location: dashboard.php');
    exit();
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Secure Login System - Practice 10 - Meet Savani</title>
    <link rel="stylesheet" href="css/basic_style.css">
</head>
<body>
    <div class="container">
        <div class="header">
            <h1>Secure Login System</h1>
            <p>Created by Meet Savani - Practice 10</p>
        </div>
        
        <nav class="nav">
            <ul>
                <li><a href="login.php">Login</a></li>
                <li><a href="register.php">Register</a></li>
                <li><a href="dashboard.php">Dashboard</a></li>
            </ul>
        </nav>

        <div class="card">
            <div class="card-header">Welcome to Secure Login System</div>
            <p>This is a comprehensive authentication system with session management and security features.</p>
            
            <div class="text-center mt-20">
                <a href="login.php" class="btn btn-primary">Login</a>
                <a href="register.php" class="btn btn-success">Register</a>
            </div>
        </div>

        <div class="card">
            <div class="card-header">Features</div>
            <ul>
                <li>Secure user authentication</li>
                <li>Session management</li>
                <li>Password encryption</li>
                <li>User registration</li>
                <li>Protected dashboard</li>
            </ul>
        </div>
            <div class="feature">
                <div class="feature-icon">
                    <i class="fas fa-user-shield"></i>
                </div>
                <div class="feature-title">User Authentication</div>
                <div class="feature-text">Secure login with password hashing and session management</div>
            </div>
            <div class="feature">
                <div class="feature-icon">
                    <i class="fas fa-clock"></i>
                </div>
                <div class="feature-title">Session Timeout</div>
                <div class="feature-text">Automatic logout after 30 minutes of inactivity</div>
            </div>
            <div class="feature">
                <div class="feature-icon">
                    <i class="fas fa-users-cog"></i>
                </div>
                <div class="feature-title">Role-Based Access</div>
                <div class="feature-text">Admin and user roles with different permission levels</div>
            </div>
            <div class="feature">
                <div class="feature-icon">
                    <i class="fas fa-history"></i>
                </div>
                <div class="feature-title">Activity Tracking</div>
                <div class="feature-text">Complete login history and session monitoring</div>
            </div>
        </div>

        <div style="margin: 2rem 0;">
            <a href="login.php" class="btn btn-primary" style="margin: 0.5rem;">
                <i class="fas fa-arrow-right"></i>
                Access Login System
            </a>
            <a href="dashboard.php" class="btn btn-secondary" style="margin: 0.5rem;">
                <i class="fas fa-tachometer-alt"></i>
                View Dashboard
            </a>
        </div>
    </main>

    <div class="demo-info">
        <h3>
            <i class="fas fa-key"></i>
            Demo Accounts Available
        </h3>
        <div class="demo-account">
            <strong>Administrator:</strong>
            <span>admin / admin123</span>
        </div>
        <div class="demo-account">
            <strong>Standard User:</strong>
            <span>user / user123</span>
        </div>
        <div class="demo-account">
            <strong>Demo Account:</strong>
            <span>demo / demo123</span>
        </div>
    </div>

    <section class="security-features">
        <h2><i class="fas fa-shield-alt"></i> Security Features</h2>
        <div class="security-grid">
            <div class="security-item">
                <div class="security-icon"><i class="fas fa-check-circle"></i></div>
                <div class="security-text">Password hashing with bcrypt algorithm and configurable cost</div>
            </div>
            <div class="security-item">
                <div class="security-icon"><i class="fas fa-check-circle"></i></div>
                <div class="security-text">Session timeout and automatic cleanup of expired sessions</div>
            </div>
            <div class="security-item">
                <div class="security-icon"><i class="fas fa-check-circle"></i></div>
                <div class="security-text">Brute force protection with account lockout mechanism</div>
            </div>
            <div class="security-item">
                <div class="security-icon"><i class="fas fa-check-circle"></i></div>
                <div class="security-text">SQL injection prevention using prepared statements</div>
            </div>
            <div class="security-item">
                <div class="security-icon"><i class="fas fa-check-circle"></i></div>
                <div class="security-text">Session fixation protection and secure session handling</div>
            </div>
            <div class="security-item">
                <div class="security-icon"><i class="fas fa-check-circle"></i></div>
                <div class="security-text">Remember me functionality with secure token management</div>
            </div>
            <div class="security-item">
                <div class="security-icon"><i class="fas fa-check-circle"></i></div>
                <div class="security-text">Role-based access control for different user types</div>
            </div>
            <div class="security-item">
                <div class="security-icon"><i class="fas fa-check-circle"></i></div>
                <div class="security-text">Comprehensive login attempt tracking and monitoring</div>
            </div>
        </div>
    </section>

        <div class="footer">
            <p>&copy; 2025 Meet Savani - Web Development Practice 10</p>
        </div>
    </div>
    <script src="js/basic_script.js"></script>
</body>
</html>
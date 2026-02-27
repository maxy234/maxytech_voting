<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once '../config.php';

$message = '';
$error = '';
$step = isset($_GET['step']) ? $_GET['step'] : 'request';

// Handle password reset request
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['action'])) {
    if ($_POST['action'] == 'request') {
        $username = mysqli_real_escape_string($conn, $_POST['username']);
        
        // Check if admin exists
        $query = "SELECT * FROM admin WHERE username = '$username'";
        $result = mysqli_query($conn, $query);
        
        if (mysqli_num_rows($result) > 0) {
            $admin = mysqli_fetch_assoc($result);
            
            // Generate reset token
            $token = bin2hex(random_bytes(32));
            $expires = date('Y-m-d H:i:s', strtotime('+1 hour'));
            
            // Save token to database (you'll need to add a reset_tokens table)
            $create_table = "CREATE TABLE IF NOT EXISTS password_resets (
                id INT PRIMARY KEY AUTO_INCREMENT,
                admin_id INT NOT NULL,
                token VARCHAR(100) UNIQUE NOT NULL,
                expires_at DATETIME NOT NULL,
                used TINYINT DEFAULT 0,
                created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                FOREIGN KEY (admin_id) REFERENCES admin(id) ON DELETE CASCADE
            )";
            mysqli_query($conn, $create_table);
            
            // Insert token
            $insert = "INSERT INTO password_resets (admin_id, token, expires_at) 
                       VALUES ('{$admin['id']}', '$token', '$expires')";
            
            if (mysqli_query($conn, $insert)) {
                // In a real system, you would send an email here
                // For local testing, we'll show the reset link
                $reset_link = "http://localhost/election-system/admin/reset-password.php?token=" . $token;
                
                // Since we can't send email locally, we'll display the link
                $message = "Password reset link generated. <br> 
                           <strong>For testing, use this link:</strong> <br>
                           <a href='$reset_link' class='reset-link'>$reset_link</a>";
                
                // For production, you would send email:
                // $to = "admin@school.edu";
                // $subject = "Password Reset Request";
                // $message = "Click here to reset your password: " . $reset_link;
                // mail($to, $subject, $message);
            } else {
                $error = "Error generating reset token";
            }
        } else {
            $error = "Username not found";
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Forgot Password - Admin</title>
    <link rel="stylesheet" href="admin-style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <style>
        body {
            background: linear-gradient(135deg, var(--primary-color), var(--primary-dark));
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            font-family: 'Inter', sans-serif;
            margin: 0;
            padding: 20px;
        }
        
        .forgot-container {
            width: 100%;
            max-width: 450px;
        }
        
        .forgot-card {
            background: white;
            border-radius: 20px;
            padding: 40px;
            box-shadow: 0 20px 40px rgba(0,0,0,0.3);
            animation: slideUp 0.5s ease;
        }
        
        @keyframes slideUp {
            from {
                opacity: 0;
                transform: translateY(30px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }
        
        .forgot-header {
            text-align: center;
            margin-bottom: 30px;
        }
        
        .forgot-header img {
            width: 100px;
            height: 100px;
            border-radius: 50%;
            margin-bottom: 20px;
            border: 4px solid var(--secondary-color);
            padding: 5px;
            background: white;
        }
        
        .forgot-header h2 {
            color: var(--primary-color);
            font-size: 2rem;
            margin-bottom: 10px;
            font-weight: 600;
        }
        
        .forgot-header p {
            color: var(--text-muted);
            font-size: 0.95rem;
        }
        
        .alert {
            padding: 15px 20px;
            border-radius: 10px;
            margin-bottom: 20px;
            display: flex;
            align-items: center;
            gap: 10px;
            animation: slideIn 0.3s ease;
        }
        
        .alert-success {
            background: #d4edda;
            color: #155724;
            border-left: 4px solid #28a745;
        }
        
        .alert-danger {
            background: #f8d7da;
            color: #721c24;
            border-left: 4px solid #dc3545;
        }
        
        .alert-info {
            background: #d1ecf1;
            color: #0c5460;
            border-left: 4px solid #17a2b8;
        }
        
        @keyframes slideIn {
            from {
                opacity: 0;
                transform: translateX(-20px);
            }
            to {
                opacity: 1;
                transform: translateX(0);
            }
        }
        
        .form-group {
            margin-bottom: 25px;
        }
        
        .form-group label {
            display: block;
            margin-bottom: 8px;
            font-weight: 500;
            color: var(--text-primary);
        }
        
        .form-group label i {
            color: var(--primary-color);
            margin-right: 5px;
        }
        
        .input-group {
            position: relative;
        }
        
        .input-group i {
            position: absolute;
            left: 15px;
            top: 50%;
            transform: translateY(-50%);
            color: var(--text-muted);
            font-size: 1.1rem;
        }
        
        .input-group input {
            width: 100%;
            padding: 15px 15px 15px 45px;
            border: 2px solid var(--border-color);
            border-radius: 10px;
            font-size: 1rem;
            transition: all 0.3s ease;
            font-family: inherit;
        }
        
        .input-group input:focus {
            outline: none;
            border-color: var(--primary-color);
            box-shadow: 0 0 0 4px rgba(0,100,0,0.1);
        }
        
        .btn-reset {
            width: 100%;
            padding: 15px;
            background: linear-gradient(135deg, var(--primary-color), var(--primary-dark));
            color: white;
            border: none;
            border-radius: 10px;
            font-size: 1.1rem;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s ease;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 10px;
            position: relative;
            overflow: hidden;
        }
        
        .btn-reset::before {
            content: '';
            position: absolute;
            top: 50%;
            left: 50%;
            width: 0;
            height: 0;
            border-radius: 50%;
            background: rgba(255,255,255,0.3);
            transform: translate(-50%, -50%);
            transition: width 0.6s, height 0.6s;
        }
        
        .btn-reset:hover::before {
            width: 300px;
            height: 300px;
        }
        
        .btn-reset:hover {
            transform: translateY(-2px);
            box-shadow: 0 10px 20px rgba(0,0,0,0.2);
        }
        
        .btn-reset:disabled {
            opacity: 0.6;
            cursor: not-allowed;
        }
        
        .reset-link {
            color: var(--primary-color);
            word-break: break-all;
            text-decoration: none;
            font-weight: 500;
        }
        
        .reset-link:hover {
            text-decoration: underline;
            color: var(--secondary-color);
        }
        
        .back-to-login {
            text-align: center;
            margin-top: 25px;
            padding-top: 25px;
            border-top: 2px solid var(--border-color);
        }
        
        .back-to-login a {
            color: var(--primary-color);
            text-decoration: none;
            font-weight: 500;
            transition: all 0.3s ease;
            display: inline-flex;
            align-items: center;
            gap: 5px;
        }
        
        .back-to-login a:hover {
            color: var(--secondary-color);
            transform: translateX(-5px);
        }
        
        .info-box {
            background: #e3f2fd;
            border-radius: 10px;
            padding: 15px;
            margin-bottom: 20px;
            display: flex;
            align-items: flex-start;
            gap: 10px;
            color: #0c5460;
        }
        
        .info-box i {
            font-size: 1.2rem;
            color: var(--info-color);
        }
        
        .info-box p {
            margin: 0;
            font-size: 0.9rem;
            line-height: 1.5;
        }
        
        .steps {
            display: flex;
            justify-content: space-between;
            margin-bottom: 30px;
            position: relative;
        }
        
        .steps::before {
            content: '';
            position: absolute;
            top: 15px;
            left: 0;
            width: 100%;
            height: 2px;
            background: var(--border-color);
            z-index: 1;
        }
        
        .step {
            position: relative;
            z-index: 2;
            background: white;
            padding: 0 10px;
            text-align: center;
        }
        
        .step-number {
            width: 30px;
            height: 30px;
            border-radius: 50%;
            background: var(--border-color);
            color: var(--text-muted);
            display: flex;
            align-items: center;
            justify-content: center;
            margin: 0 auto 5px;
            font-weight: 600;
        }
        
        .step.active .step-number {
            background: var(--primary-color);
            color: white;
        }
        
        .step.completed .step-number {
            background: var(--success-color);
            color: white;
        }
        
        .step-label {
            font-size: 0.8rem;
            color: var(--text-muted);
        }
        
        .step.active .step-label {
            color: var(--primary-color);
            font-weight: 500;
        }
    </style>
</head>
<body>
    <div class="forgot-container">
        <div class="forgot-card">
            <div class="forgot-header">
                <img src="../assets/logo.png" alt="School Logo" onerror="this.src='https://via.placeholder.com/100x100?text=Logo'">
                <h2><i class="fas fa-key"></i> Forgot Password</h2>
                <p>Reset your admin password</p>
            </div>
            
            <!-- Steps Indicator -->
            <div class="steps">
                <div class="step <?php echo $step == 'request' ? 'active' : ''; ?>">
                    <div class="step-number">1</div>
                    <div class="step-label">Request</div>
                </div>
                <div class="step <?php echo $step == 'verify' ? 'active' : ''; ?>">
                    <div class="step-number">2</div>
                    <div class="step-label">Verify</div>
                </div>
                <div class="step <?php echo $step == 'reset' ? 'active' : ''; ?>">
                    <div class="step-number">3</div>
                    <div class="step-label">Reset</div>
                </div>
            </div>
            
            <?php if ($message): ?>
                <div class="alert alert-success">
                    <i class="fas fa-check-circle"></i>
                    <div><?php echo $message; ?></div>
                </div>
            <?php endif; ?>
            
            <?php if ($error): ?>
                <div class="alert alert-danger">
                    <i class="fas fa-exclamation-circle"></i>
                    <div><?php echo $error; ?></div>
                </div>
            <?php endif; ?>
            
            <!-- Info Box for Local Testing -->
            <div class="info-box">
                <i class="fas fa-info-circle"></i>
                <p>
                    <strong>Local Testing Mode:</strong> Since email is not configured, 
                    the reset link will be displayed on screen after submission.
                </p>
            </div>
            
            <?php if ($step == 'request'): ?>
                <!-- Request Form -->
                <form method="POST" action="" id="forgotForm">
                    <input type="hidden" name="action" value="request">
                    
                    <div class="form-group">
                        <label for="username">
                            <i class="fas fa-user"></i> Username
                        </label>
                        <div class="input-group">
                            <i class="fas fa-user"></i>
                            <input type="text" id="username" name="username" required 
                                   placeholder="Enter your admin username"
                                   value="<?php echo isset($_POST['username']) ? htmlspecialchars($_POST['username']) : ''; ?>">
                        </div>
                    </div>
                    
                    <button type="submit" class="btn-reset" id="submitBtn">
                        <i class="fas fa-paper-plane"></i> Send Reset Link
                    </button>
                </form>
            <?php endif; ?>
            
            <div class="back-to-login">
                <a href="index.php">
                    <i class="fas fa-arrow-left"></i> Back to Login
                </a>
            </div>
        </div>
    </div>
    
    <script>
        document.getElementById('forgotForm')?.addEventListener('submit', function(e) {
            const btn = document.getElementById('submitBtn');
            btn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Processing...';
            btn.disabled = true;
        });
        
        // Auto-focus username field
        document.getElementById('username')?.focus();
        
        // Add animation to input
        const input = document.querySelector('.input-group input');
        if (input) {
            input.addEventListener('focus', function() {
                this.parentElement.style.transform = 'scale(1.02)';
            });
            
            input.addEventListener('blur', function() {
                this.parentElement.style.transform = 'scale(1)';
            });
        }
    </script>
</body>
</html>
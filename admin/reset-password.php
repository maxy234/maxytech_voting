<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once '../config.php';

$message = '';
$error = '';
$token_valid = false;
$admin_id = null;

// Check if token is provided
if (isset($_GET['token'])) {
    $token = mysqli_real_escape_string($conn, $_GET['token']);
    
    // Verify token
    $query = "SELECT * FROM password_resets 
              WHERE token = '$token' 
              AND used = 0 
              AND expires_at > NOW()";
    $result = mysqli_query($conn, $query);
    
    if (mysqli_num_rows($result) > 0) {
        $reset = mysqli_fetch_assoc($result);
        $token_valid = true;
        $admin_id = $reset['admin_id'];
    } else {
        $error = "Invalid or expired reset token";
    }
}

// Handle password reset
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['action']) && $_POST['action'] == 'reset') {
    $password = $_POST['password'];
    $confirm_password = $_POST['confirm_password'];
    $admin_id = $_POST['admin_id'];
    $token = $_POST['token'];
    
    if ($password !== $confirm_password) {
        $error = "Passwords do not match";
    } elseif (strlen($password) < 8) {
        $error = "Password must be at least 8 characters long";
    } else {
        // Update password
        $hashed_password = md5($password); // In production, use password_hash()
        $update = "UPDATE admin SET password = '$hashed_password' WHERE id = $admin_id";
        
        if (mysqli_query($conn, $update)) {
            // Mark token as used
            mysqli_query($conn, "UPDATE password_resets SET used = 1 WHERE token = '$token'");
            
            $message = "Password has been reset successfully!";
            
            // Redirect to login after 3 seconds
            header("refresh:3;url=index.php");
        } else {
            $error = "Error updating password";
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Reset Password - Admin</title>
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
        
        .reset-container {
            width: 100%;
            max-width: 450px;
        }
        
        .reset-card {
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
        
        .reset-header {
            text-align: center;
            margin-bottom: 30px;
        }
        
        .reset-header img {
            width: 100px;
            height: 100px;
            border-radius: 50%;
            margin-bottom: 20px;
            border: 4px solid var(--secondary-color);
            padding: 5px;
            background: white;
        }
        
        .reset-header h2 {
            color: var(--primary-color);
            font-size: 2rem;
            margin-bottom: 10px;
            font-weight: 600;
        }
        
        .reset-header p {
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
        
        .alert-warning {
            background: #fff3cd;
            color: #856404;
            border-left: 4px solid #ffc107;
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
        
        .input-group .toggle-password {
            position: absolute;
            right: 15px;
            top: 50%;
            transform: translateY(-50%);
            cursor: pointer;
            color: var(--text-muted);
            z-index: 10;
        }
        
        .input-group .toggle-password:hover {
            color: var(--primary-color);
        }
        
        .password-strength {
            margin-top: 5px;
            height: 5px;
            border-radius: 5px;
            background: #e0e0e0;
            overflow: hidden;
        }
        
        .password-strength-bar {
            height: 100%;
            width: 0;
            transition: width 0.3s ease;
        }
        
        .password-strength-text {
            font-size: 0.8rem;
            margin-top: 5px;
            color: var(--text-muted);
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
        
        .requirements {
            background: #f8f9fa;
            border-radius: 10px;
            padding: 15px;
            margin-bottom: 20px;
        }
        
        .requirements h4 {
            color: var(--primary-color);
            margin-bottom: 10px;
            font-size: 0.95rem;
        }
        
        .requirements ul {
            list-style: none;
            padding: 0;
        }
        
        .requirements li {
            font-size: 0.85rem;
            color: var(--text-muted);
            margin-bottom: 5px;
            display: flex;
            align-items: center;
            gap: 5px;
        }
        
        .requirements li i {
            width: 16px;
            color: var(--text-muted);
        }
        
        .requirements li.valid i {
            color: var(--success-color);
        }
        
        .requirements li.invalid i {
            color: var(--danger-color);
        }
    </style>
</head>
<body>
    <div class="reset-container">
        <div class="reset-card">
            <div class="reset-header">
                <img src="../assets/logo.png" alt="School Logo" onerror="this.src='https://via.placeholder.com/100x100?text=Logo'">
                <h2><i class="fas fa-lock"></i> Reset Password</h2>
                <p>Create a new password for your account</p>
            </div>
            
            <?php if ($message): ?>
                <div class="alert alert-success">
                    <i class="fas fa-check-circle"></i>
                    <div>
                        <strong><?php echo $message; ?></strong>
                        <br>
                        <small>Redirecting to login page...</small>
                    </div>
                </div>
            <?php endif; ?>
            
            <?php if ($error): ?>
                <div class="alert alert-danger">
                    <i class="fas fa-exclamation-circle"></i>
                    <div><?php echo $error; ?></div>
                </div>
            <?php endif; ?>
            
            <?php if (!$token_valid && !$message): ?>
                <div class="alert alert-warning">
                    <i class="fas fa-exclamation-triangle"></i>
                    <div>
                        <strong>Invalid or expired reset link</strong>
                        <br>
                        <small>Please request a new password reset link.</small>
                    </div>
                </div>
                
                <div class="back-to-login">
                    <a href="forgot-password.php">
                        <i class="fas fa-key"></i> Request New Reset Link
                    </a>
                </div>
            <?php endif; ?>
            
            <?php if ($token_valid && !$message): ?>
                <!-- Password Requirements -->
                <div class="requirements">
                    <h4><i class="fas fa-shield-alt"></i> Password Requirements:</h4>
                    <ul id="requirements">
                        <li id="req-length" class="invalid">
                            <i class="fas fa-times-circle"></i> At least 8 characters
                        </li>
                        <li id="req-number" class="invalid">
                            <i class="fas fa-times-circle"></i> At least one number
                        </li>
                        <li id="req-uppercase" class="invalid">
                            <i class="fas fa-times-circle"></i> At least one uppercase letter
                        </li>
                        <li id="req-lowercase" class="invalid">
                            <i class="fas fa-times-circle"></i> At least one lowercase letter
                        </li>
                        <li id="req-match" class="invalid">
                            <i class="fas fa-times-circle"></i> Passwords match
                        </li>
                    </ul>
                </div>
                
                <!-- Reset Form -->
                <form method="POST" action="" id="resetForm">
                    <input type="hidden" name="action" value="reset">
                    <input type="hidden" name="admin_id" value="<?php echo $admin_id; ?>">
                    <input type="hidden" name="token" value="<?php echo htmlspecialchars($_GET['token']); ?>">
                    
                    <div class="form-group">
                        <label for="password">
                            <i class="fas fa-lock"></i> New Password
                        </label>
                        <div class="input-group">
                            <i class="fas fa-lock"></i>
                            <input type="password" id="password" name="password" required 
                                   placeholder="Enter new password">
                            <i class="fas fa-eye toggle-password" onclick="togglePassword('password')"></i>
                        </div>
                        <div class="password-strength">
                            <div class="password-strength-bar" id="strengthBar"></div>
                        </div>
                        <div class="password-strength-text" id="strengthText"></div>
                    </div>
                    
                    <div class="form-group">
                        <label for="confirm_password">
                            <i class="fas fa-check-circle"></i> Confirm Password
                        </label>
                        <div class="input-group">
                            <i class="fas fa-check-circle"></i>
                            <input type="password" id="confirm_password" name="confirm_password" required 
                                   placeholder="Confirm new password">
                            <i class="fas fa-eye toggle-password" onclick="togglePassword('confirm_password')"></i>
                        </div>
                    </div>
                    
                    <button type="submit" class="btn-reset" id="submitBtn" disabled>
                        <i class="fas fa-save"></i> Reset Password
                    </button>
                </form>
            <?php endif; ?>
            
            <?php if (!$message): ?>
                <div class="back-to-login">
                    <a href="index.php">
                        <i class="fas fa-arrow-left"></i> Back to Login
                    </a>
                </div>
            <?php endif; ?>
        </div>
    </div>
    
    <script>
        function togglePassword(fieldId) {
            const field = document.getElementById(fieldId);
            const icon = event.target;
            
            if (field.type === 'password') {
                field.type = 'text';
                icon.classList.remove('fa-eye');
                icon.classList.add('fa-eye-slash');
            } else {
                field.type = 'password';
                icon.classList.remove('fa-eye-slash');
                icon.classList.add('fa-eye');
            }
        }
        
        <?php if ($token_valid): ?>
        // Password strength checker
        const password = document.getElementById('password');
        const confirm = document.getElementById('confirm_password');
        const submitBtn = document.getElementById('submitBtn');
        
        const reqLength = document.getElementById('req-length');
        const reqNumber = document.getElementById('req-number');
        const reqUppercase = document.getElementById('req-uppercase');
        const reqLowercase = document.getElementById('req-lowercase');
        const reqMatch = document.getElementById('req-match');
        const strengthBar = document.getElementById('strengthBar');
        const strengthText = document.getElementById('strengthText');
        
        function checkPasswordStrength() {
            const pass = password.value;
            const conf = confirm.value;
            
            // Check requirements
            const hasLength = pass.length >= 8;
            const hasNumber = /\d/.test(pass);
            const hasUppercase = /[A-Z]/.test(pass);
            const hasLowercase = /[a-z]/.test(pass);
            const hasMatch = pass === conf && pass !== '';
            
            // Update requirement indicators
            updateRequirement(reqLength, hasLength);
            updateRequirement(reqNumber, hasNumber);
            updateRequirement(reqUppercase, hasUppercase);
            updateRequirement(reqLowercase, hasLowercase);
            updateRequirement(reqMatch, hasMatch && pass !== '');
            
            // Calculate strength
            let strength = 0;
            if (hasLength) strength += 25;
            if (hasNumber) strength += 25;
            if (hasUppercase) strength += 25;
            if (hasLowercase) strength += 25;
            
            // Update strength bar
            strengthBar.style.width = strength + '%';
            
            if (strength <= 25) {
                strengthBar.style.background = '#dc3545';
                strengthText.textContent = 'Weak password';
            } else if (strength <= 50) {
                strengthBar.style.background = '#ffc107';
                strengthText.textContent = 'Fair password';
            } else if (strength <= 75) {
                strengthBar.style.background = '#17a2b8';
                strengthText.textContent = 'Good password';
            } else {
                strengthBar.style.background = '#28a745';
                strengthText.textContent = 'Strong password';
            }
            
            // Enable/disable submit button
            submitBtn.disabled = !(hasLength && hasNumber && hasUppercase && hasLowercase && hasMatch && pass !== '');
        }
        
        function updateRequirement(element, isValid) {
            if (isValid) {
                element.className = 'valid';
                element.innerHTML = '<i class="fas fa-check-circle"></i> ' + element.textContent.replace(/^.+\s/, '');
            } else {
                element.className = 'invalid';
                element.innerHTML = '<i class="fas fa-times-circle"></i> ' + element.textContent.replace(/^.+\s/, '');
            }
        }
        
        password.addEventListener('input', checkPasswordStrength);
        confirm.addEventListener('input', checkPasswordStrength);
        
        // Form submission animation
        document.getElementById('resetForm').addEventListener('submit', function(e) {
            const btn = document.getElementById('submitBtn');
            btn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Resetting Password...';
            btn.disabled = true;
        });
        <?php endif; ?>
    </script>
</body>
</html>
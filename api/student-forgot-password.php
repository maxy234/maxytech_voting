<?php
require_once '../config.php';

header('Content-Type: application/json');

$response = ['success' => false, 'message' => ''];

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $action = $_POST['action'] ?? '';
    
    // Step 1: Verify Student ID
    if ($action == 'verify') {
        $student_id = mysqli_real_escape_string($conn, $_POST['student_id']);
        $class = mysqli_real_escape_string($conn, $_POST['class'] ?? '');
        
        // Check if student exists
        $query = "SELECT * FROM students WHERE student_id = '$student_id'";
        if (!empty($class)) {
            $query .= " AND class = '$class'";
        }
        
        $result = mysqli_query($conn, $query);
        
        if (mysqli_num_rows($result) > 0) {
            $student = mysqli_fetch_assoc($result);
            
            // Generate a temporary token
            $token = bin2hex(random_bytes(32));
            $expires = date('Y-m-d H:i:s', strtotime('+15 minutes'));
            
            // Store token in database
            $create_table = "CREATE TABLE IF NOT EXISTS password_resets (
                id INT PRIMARY KEY AUTO_INCREMENT,
                student_id INT NOT NULL,
                token VARCHAR(100) UNIQUE NOT NULL,
                expires_at DATETIME NOT NULL,
                used TINYINT DEFAULT 0,
                created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
            )";
            mysqli_query($conn, $create_table);
            
            // Delete old tokens for this student
            mysqli_query($conn, "DELETE FROM password_resets WHERE student_id = {$student['id']}");
            
            // Insert new token
            $insert = "INSERT INTO password_resets (student_id, token, expires_at) 
                       VALUES ({$student['id']}, '$token', '$expires')";
            
            if (mysqli_query($conn, $insert)) {
                $response['success'] = true;
                $response['message'] = 'Student verified';
                $response['data'] = [
                    'name' => $student['fullname'],
                    'student_id' => $student['student_id'],
                    'class' => $student['class'],
                    'security_question' => 'What is your favorite color?', // You would store this in database
                    'token' => $token
                ];
            } else {
                $response['message'] = 'Error generating reset token';
            }
        } else {
            $response['message'] = 'Student ID not found';
        }
    }
    
    // Step 2: Verify Security Answer
    elseif ($action == 'verify_answer') {
        $token = mysqli_real_escape_string($conn, $_POST['token']);
        $answer = mysqli_real_escape_string($conn, $_POST['answer']);
        
        // Check if token is valid
        $token_query = "SELECT * FROM password_resets 
                        WHERE token = '$token' 
                        AND used = 0 
                        AND expires_at > NOW()";
        $token_result = mysqli_query($conn, $token_query);
        
        if (mysqli_num_rows($token_result) > 0) {
            $reset = mysqli_fetch_assoc($token_result);
            
            // In production, verify against stored security answer
            // For demo, accept any non-empty answer
            if (!empty($answer)) {
                $response['success'] = true;
                $response['message'] = 'Answer verified';
                $response['token'] = $token;
            } else {
                $response['message'] = 'Incorrect answer';
            }
        } else {
            $response['message'] = 'Invalid or expired token';
        }
    }
    
    // Step 3: Reset Password
    elseif ($action == 'reset') {
        $token = mysqli_real_escape_string($conn, $_POST['token']);
        $password = $_POST['password'];
        
        // Validate password strength
        if (strlen($password) < 8) {
            $response['message'] = 'Password must be at least 8 characters';
        } elseif (!preg_match('/[A-Z]/', $password)) {
            $response['message'] = 'Password must contain at least one uppercase letter';
        } elseif (!preg_match('/[0-9]/', $password)) {
            $response['message'] = 'Password must contain at least one number';
        } else {
            // Check token
            $token_query = "SELECT * FROM password_resets 
                            WHERE token = '$token' 
                            AND used = 0 
                            AND expires_at > NOW()";
            $token_result = mysqli_query($conn, $token_query);
            
            if (mysqli_num_rows($token_result) > 0) {
                $reset = mysqli_fetch_assoc($token_result);
                
                // Update password
                $hashed_password = md5($password); // In production, use password_hash()
                $update = "UPDATE students SET password = '$hashed_password' WHERE id = {$reset['student_id']}";
                
                if (mysqli_query($conn, $update)) {
                    // Mark token as used
                    mysqli_query($conn, "UPDATE password_resets SET used = 1 WHERE token = '$token'");
                    
                    $response['success'] = true;
                    $response['message'] = 'Password reset successfully';
                } else {
                    $response['message'] = 'Error updating password';
                }
            } else {
                $response['message'] = 'Invalid or expired token';
            }
        }
    }
}

echo json_encode($response);
?>
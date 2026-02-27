<?php
session_start();
require_once '../config.php';

header('Content-Type: application/json');

$response = ['success' => false, 'message' => ''];

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $student_id = mysqli_real_escape_string($conn, $_POST['student_id']);
    $password = md5($_POST['password']); // In production, use password_verify()
    $remember = isset($_POST['remember']) ? true : false;
    
    // Query to check student credentials
    $query = "SELECT * FROM students WHERE student_id = '$student_id' AND password = '$password'";
    $result = mysqli_query($conn, $query);
    
    if (mysqli_num_rows($result) == 1) {
        $student = mysqli_fetch_assoc($result);
        
        // Check if student is approved
        if ($student['is_approved'] == 0) {
            $response['message'] = 'Your account is pending approval from admin';
            echo json_encode($response);
            exit();
        }
        
        // Check if student has already voted
        if ($student['has_voted'] == 1) {
            $response['message'] = 'You have already voted. You cannot vote again.';
            $response['redirect'] = 'results.html'; // Changed to .html
            echo json_encode($response);
            exit();
        }
        
        // Set session variables
        $_SESSION['student_id'] = $student['id'];
        $_SESSION['student_name'] = $student['fullname'];
        $_SESSION['student_data'] = $student;
        $_SESSION['logged_in'] = true;
        
        // Set remember me cookie if requested
        if ($remember) {
            $token = bin2hex(random_bytes(32));
            $expiry = time() + (86400 * 30); // 30 days
            setcookie('remember_token', $token, $expiry, '/');
        }
        
        $response['success'] = true;
        $response['message'] = 'Login successful';
        $response['redirect'] = 'voting-page.html'; // Changed to correct filename
        $response['student'] = [
            'name' => $student['fullname'],
            'id' => $student['student_id'],
            'class' => $student['class']
        ];
    } else {
        $response['message'] = 'Invalid student ID or password';
    }
}

echo json_encode($response);
?>
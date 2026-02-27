<?php
require_once '../config.php';

header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: POST');
header('Access-Control-Allow-Headers: Content-Type');

$response = ['success' => false, 'message' => ''];

// Check if it's a POST request
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    
    // Get and sanitize inputs
    $fullname = isset($_POST['fullname']) ? trim(mysqli_real_escape_string($conn, $_POST['fullname'])) : '';
    $student_id = isset($_POST['student_id']) ? trim(mysqli_real_escape_string($conn, $_POST['student_id'])) : '';
    $class = isset($_POST['class']) ? trim(mysqli_real_escape_string($conn, $_POST['class'])) : '';
    $password = isset($_POST['password']) ? $_POST['password'] : '';
    
    // Debug: Log received data
    error_log("Registration attempt - Fullname: $fullname, Student ID: $student_id, Class: $class");
    
    // Validate inputs
    if (empty($fullname)) {
        $response['message'] = 'Full name is required';
        echo json_encode($response);
        exit();
    }
    
    if (empty($student_id)) {
        $response['message'] = 'Student ID is required';
        echo json_encode($response);
        exit();
    }
    
    if (empty($class)) {
        $response['message'] = 'Class is required';
        echo json_encode($response);
        exit();
    }
    
    if (empty($password)) {
        $response['message'] = 'Password is required';
        echo json_encode($response);
        exit();
    }
    
    // Validate password strength
    if (strlen($password) < 8) {
        $response['message'] = 'Password must be at least 8 characters';
        echo json_encode($response);
        exit();
    }
    
    // Hash password
    $hashed_password = md5($password); // Consider using password_hash() in production
    
    // Check if student ID already exists
    $check_query = "SELECT id FROM students WHERE student_id = '$student_id'";
    $check_result = mysqli_query($conn, $check_query);
    
    if (!$check_result) {
        $response['message'] = 'Database error: ' . mysqli_error($conn);
        echo json_encode($response);
        exit();
    }
    
    if (mysqli_num_rows($check_result) > 0) {
        $response['message'] = 'Student ID already registered';
        echo json_encode($response);
        exit();
    }
    
    // Insert new student
    $query = "INSERT INTO students (fullname, student_id, class, password, is_approved, has_voted) 
              VALUES ('$fullname', '$student_id', '$class', '$hashed_password', 0, 0)";
    
    if (mysqli_query($conn, $query)) {
        $response['success'] = true;
        $response['message'] = 'Registration successful! Please wait for admin approval.';
        
        // Get the inserted ID
        $new_id = mysqli_insert_id($conn);
        $response['student_id'] = $new_id;
        
        // Optional: Log successful registration
        error_log("Student registered successfully - ID: $new_id");
        
    } else {
        $response['message'] = 'Registration failed: ' . mysqli_error($conn);
        error_log("Registration failed: " . mysqli_error($conn));
    }
    
} else {
    $response['message'] = 'Invalid request method';
}

echo json_encode($response);
?>
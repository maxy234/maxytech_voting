<?php
session_start();
require_once '../config.php';

header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    if (!isset($_SESSION['student_id'])) {
        echo json_encode(['success' => false, 'message' => 'Please login first']);
        exit();
    }
    
    $student_id = $_SESSION['student_id'];
    $data = json_decode(file_get_contents('php://input'), true);
    $votes = $data['votes'];
    
    // Check if student has already voted
    $check = mysqli_query($conn, "SELECT has_voted FROM students WHERE id = $student_id");
    $student = mysqli_fetch_assoc($check);
    
    if ($student['has_voted'] == 1) {
        echo json_encode(['success' => false, 'message' => 'You have already voted']);
        exit();
    }
    
    // Start transaction
    mysqli_begin_transaction($conn);
    
    try {
        foreach ($votes as $candidate_id) {
            mysqli_query($conn, "UPDATE candidates SET votes = votes + 1 WHERE id = $candidate_id");
        }
        
        mysqli_query($conn, "UPDATE students SET has_voted = 1 WHERE id = $student_id");
        
        mysqli_commit($conn);
        
        echo json_encode(['success' => true, 'message' => 'Vote submitted successfully']);
    } catch (Exception $e) {
        mysqli_rollback($conn);
        echo json_encode(['success' => false, 'message' => 'Failed to submit vote']);
    }
}
?>
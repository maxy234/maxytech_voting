<?php
session_start();
require_once '../config.php';

header('Content-Type: application/json');

$response = ['logged_in' => false];

if (isset($_SESSION['student_id'])) {
    $student_id = $_SESSION['student_id'];
    
    $query = "SELECT fullname, student_id, class FROM students WHERE id = $student_id";
    $result = mysqli_query($conn, $query);
    
    if (mysqli_num_rows($result) > 0) {
        $student = mysqli_fetch_assoc($result);
        $response['logged_in'] = true;
        $response['student'] = [
            'name' => $student['fullname'],
            'id' => $student['student_id'],
            'class' => $student['class']
        ];
    }
}

echo json_encode($response);
?>
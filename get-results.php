<?php
// Simple results fetcher - save as get-results.php in root folder

// Turn on error reporting for debugging
error_reporting(E_ALL);
ini_set('display_errors', 1);

header('Content-Type: application/json');

// Database connection
$conn = mysqli_connect('localhost', 'root', '', 'election_system');

if (!$conn) {
    echo json_encode(['error' => 'Database connection failed: ' . mysqli_connect_error()]);
    exit;
}

// Get statistics
$stats = [];

// Total voters
$result = mysqli_query($conn, "SELECT COUNT(*) as total FROM students WHERE is_approved = 1");
$stats['total_voters'] = $result ? (int)mysqli_fetch_assoc($result)['total'] : 0;

// Total votes cast
$result = mysqli_query($conn, "SELECT SUM(votes) as total FROM candidates");
$stats['votes_cast'] = $result ? (int)mysqli_fetch_assoc($result)['total'] : 0;

// Turnout
$stats['turnout'] = $stats['total_voters'] > 0 ? round(($stats['votes_cast'] / $stats['total_voters']) * 100, 1) : 0;

// Total candidates
$result = mysqli_query($conn, "SELECT COUNT(*) as total FROM candidates");
$stats['total_candidates'] = $result ? (int)mysqli_fetch_assoc($result)['total'] : 0;

// Get positions and candidates
$positions = [];
$pos_result = mysqli_query($conn, "SELECT * FROM positions ORDER BY display_order");

while ($pos = mysqli_fetch_assoc($pos_result)) {
    $candidates = [];
    $can_result = mysqli_query($conn, "SELECT * FROM candidates WHERE position_id = " . $pos['id'] . " ORDER BY votes DESC");
    
    while ($can = mysqli_fetch_assoc($can_result)) {
        $candidates[] = [
            'id' => (int)$can['id'],
            'name' => $can['name'],
            'votes' => (int)$can['votes'],
            'message' => $can['campaign_message'] ?? ''
        ];
    }
    
    $positions[] = [
        'id' => (int)$pos['id'],
        'name' => $pos['position_name'],
        'candidates' => $candidates
    ];
}

echo json_encode([
    'positions' => $positions,
    'statistics' => $stats,
    'last_updated' => date('Y-m-d H:i:s')
]);

mysqli_close($conn);
?>
<?php
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');

// Database connection
$conn = mysqli_connect('localhost', 'root', '', 'election_system');

if (!$conn) {
    echo json_encode([
        'success' => false,
        'error' => 'Database connection failed: ' . mysqli_connect_error()
    ]);
    exit;
}

// Set charset to UTF-8
mysqli_set_charset($conn, 'utf8');

try {
    // Get total voters (approved students)
    $voters_query = "SELECT COUNT(*) as total FROM students WHERE is_approved = 1";
    $voters_result = mysqli_query($conn, $voters_query);
    $total_voters = 0;
    if ($voters_result && mysqli_num_rows($voters_result) > 0) {
        $total_voters = mysqli_fetch_assoc($voters_result)['total'];
    }

    // Get positions
    $positions_query = "SELECT * FROM positions ORDER BY display_order";
    $positions_result = mysqli_query($conn, $positions_query);

    if (!$positions_result) {
        throw new Exception('Error fetching positions: ' . mysqli_error($conn));
    }

    $positions = [];
    $total_votes_cast = 0;
    $total_candidates = 0;

    while ($position = mysqli_fetch_assoc($positions_result)) {
        // Get candidates for this position
        $candidates_query = "SELECT id, name, campaign_message as message, votes 
                            FROM candidates 
                            WHERE position_id = " . $position['id'] . " 
                            ORDER BY votes DESC";
        $candidates_result = mysqli_query($conn, $candidates_query);

        if (!$candidates_result) {
            throw new Exception('Error fetching candidates: ' . mysqli_error($conn));
        }

        $candidates = [];
        $position_votes = 0;

        while ($candidate = mysqli_fetch_assoc($candidates_result)) {
            $candidates[] = [
                'id' => (int)$candidate['id'],
                'name' => $candidate['name'],
                'votes' => (int)$candidate['votes'],
                'message' => $candidate['message'] ?? ''
            ];
            $position_votes += (int)$candidate['votes'];
        }

        $total_votes_cast += $position_votes;
        $total_candidates += count($candidates);

        $positions[] = [
            'id' => (int)$position['id'],
            'name' => $position['position_name'],
            'candidates' => $candidates,
            'total_votes' => $position_votes
        ];
    }

    // Calculate turnout percentage
    $turnout = 0;
    if ($total_voters > 0) {
        $turnout = round(($total_votes_cast / $total_voters) * 100, 1);
    }

    // Prepare response
    $response = [
        'success' => true,
        'positions' => $positions,
        'statistics' => [
            'total_voters' => (int)$total_voters,
            'votes_cast' => $total_votes_cast,
            'turnout' => $turnout,
            'total_candidates' => $total_candidates
        ],
        'last_updated' => date('Y-m-d H:i:s')
    ];

    echo json_encode($response, JSON_PRETTY_PRINT);

} catch (Exception $e) {
    echo json_encode([
        'success' => false,
        'error' => $e->getMessage()
    ]);
}

mysqli_close($conn);
?>
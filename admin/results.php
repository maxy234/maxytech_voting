<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once '../config.php';

// Check if logged in
if (!isset($_SESSION['admin_logged_in'])) {
    header('Location: index.php');
    exit();
}

// Get statistics
$total_voters = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) as count FROM students WHERE is_approved = 1"))['count'];
$total_votes = mysqli_fetch_assoc(mysqli_query($conn, "SELECT SUM(votes) as total FROM candidates"))['total'] ?: 0;
$turnout = $total_voters > 0 ? round(($total_votes / $total_voters) * 100, 1) : 0;

// Get positions with candidates
$positions = mysqli_query($conn, "SELECT * FROM positions ORDER BY display_order");
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Election Results - Admin Panel</title>
    <link rel="stylesheet" href="admin-style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <style>
        .results-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 2rem;
            flex-wrap: wrap;
            gap: 1rem;
        }
        
        .stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 1.5rem;
            margin-bottom: 2rem;
        }
        
        .stat-card {
            background: white;
            border-radius: 15px;
            padding: 1.5rem;
            text-align: center;
            box-shadow: var(--shadow-sm);
            transition: var(--transition);
            border: 1px solid var(--border-color);
        }
        
        .stat-card:hover {
            transform: translateY(-5px);
            box-shadow: var(--shadow-lg);
        }
        
        .stat-icon {
            width: 60px;
            height: 60px;
            background: linear-gradient(135deg, var(--primary-color), var(--primary-light));
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            margin: 0 auto 1rem;
            color: white;
            font-size: 1.5rem;
        }
        
        .stat-value {
            font-size: 2rem;
            font-weight: 700;
            color: var(--primary-color);
            line-height: 1.2;
        }
        
        .stat-label {
            color: var(--text-muted);
            font-size: 0.9rem;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }
        
        .position-results {
            background: white;
            border-radius: 15px;
            padding: 2rem;
            margin-bottom: 2rem;
            box-shadow: var(--shadow-sm);
            border: 1px solid var(--border-color);
        }
        
        .position-title {
            color: var(--primary-color);
            font-size: 1.5rem;
            margin-bottom: 1.5rem;
            padding-bottom: 0.5rem;
            border-bottom: 3px solid var(--secondary-color);
            display: flex;
            align-items: center;
            gap: 10px;
        }
        
        .candidate-result {
            margin-bottom: 1.5rem;
        }
        
        .candidate-info {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 0.5rem;
        }
        
        .candidate-name {
            font-weight: 500;
            color: var(--text-primary);
        }
        
        .candidate-votes {
            font-weight: 600;
            color: var(--primary-color);
        }
        
        .progress-container {
            width: 100%;
            height: 40px;
            background: #f0f0f0;
            border-radius: 20px;
            overflow: hidden;
            position: relative;
        }
        
        .progress-bar {
            height: 100%;
            background: linear-gradient(90deg, var(--primary-color), var(--secondary-color));
            border-radius: 20px;
            transition: width 1.5s ease-in-out;
            display: flex;
            align-items: center;
            justify-content: flex-end;
            padding-right: 15px;
            color: white;
            font-weight: 500;
            position: relative;
        }
        
        .progress-bar::after {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background: linear-gradient(90deg, transparent, rgba(255,255,255,0.2), transparent);
            animation: shimmer 2s infinite;
        }
        
        @keyframes shimmer {
            0% { transform: translateX(-100%); }
            100% { transform: translateX(100%); }
        }
        
        .percentage-badge {
            display: inline-block;
            padding: 0.2rem 0.8rem;
            background: var(--primary-color);
            color: white;
            border-radius: 20px;
            font-size: 0.8rem;
            margin-left: 10px;
        }
        
        .winner-badge {
            display: inline-flex;
            align-items: center;
            gap: 5px;
            padding: 0.3rem 1rem;
            background: var(--secondary-color);
            color: var(--primary-color);
            border-radius: 20px;
            font-size: 0.8rem;
            font-weight: 600;
        }
        
        .charts-container {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(400px, 1fr));
            gap: 2rem;
            margin: 3rem 0;
        }
        
        .chart-card {
            background: white;
            border-radius: 15px;
            padding: 1.5rem;
            box-shadow: var(--shadow-sm);
        }
        
        .chart-title {
            color: var(--primary-color);
            margin-bottom: 1rem;
            text-align: center;
            font-size: 1.1rem;
        }
        
        .chart-wrapper {
            position: relative;
            height: 300px;
            width: 100%;
        }
        
        .export-options {
            display: flex;
            gap: 1rem;
            justify-content: flex-end;
            margin-bottom: 1rem;
        }
        
        .tab-container {
            display: flex;
            gap: 0.5rem;
            margin-bottom: 2rem;
            border-bottom: 2px solid var(--border-color);
            padding-bottom: 0.5rem;
        }
        
        .tab {
            padding: 0.7rem 1.5rem;
            background: transparent;
            border: none;
            cursor: pointer;
            font-weight: 500;
            color: var(--text-secondary);
            transition: var(--transition);
            position: relative;
        }
        
        .tab::after {
            content: '';
            position: absolute;
            bottom: -0.7rem;
            left: 0;
            width: 100%;
            height: 2px;
            background: var(--primary-color);
            transform: scaleX(0);
            transition: transform 0.3s ease;
        }
        
        .tab:hover {
            color: var(--primary-color);
        }
        
        .tab.active {
            color: var(--primary-color);
            font-weight: 600;
        }
        
        .tab.active::after {
            transform: scaleX(1);
        }
        
        .tab-content {
            display: none;
        }
        
        .tab-content.active {
            display: block;
            animation: fadeIn 0.5s ease;
        }
        
        @keyframes fadeIn {
            from { opacity: 0; }
            to { opacity: 1; }
        }
    </style>
</head>
<body>
    <div class="admin-container">
        <!-- Sidebar -->
        <div class="sidebar">
            <div class="sidebar-header">
                <img src="../assets/logo.png" alt="Logo" onerror="this.src='https://via.placeholder.com/80x80?text=Admin'">
                <h3>Admin Panel</h3>
                <p><i class="fas fa-user-circle"></i> <?php echo $_SESSION['admin_username']; ?></p>
            </div>
            
            <ul class="sidebar-menu">
                <li>
                    <a href="dashboard.php">
                        <i class="fas fa-tachometer-alt"></i>
                        <span>Dashboard</span>
                    </a>
                </li>
                <li>
                    <a href="positions.php">
                        <i class="fas fa-list"></i>
                        <span>Positions</span>
                    </a>
                </li>
                <li>
                    <a href="candidates.php">
                        <i class="fas fa-user-tie"></i>
                        <span>Candidates</span>
                    </a>
                </li>
                <li>
                    <a href="add-candidate.php">
                        <i class="fas fa-user-plus"></i>
                        <span>Add Candidate</span>
                    </a>
                </li>
                <li>
                    <a href="students.php">
                        <i class="fas fa-users"></i>
                        <span>Students</span>
                    </a>
                </li>
                <li class="active">
                    <a href="results.php">
                        <i class="fas fa-chart-bar"></i>
                        <span>Results</span>
                    </a>
                </li>
                <li>
                    <a href="settings.php">
                        <i class="fas fa-cog"></i>
                        <span>Settings</span>
                    </a>
                </li>
                <li>
                    <a href="logout.php">
                        <i class="fas fa-sign-out-alt"></i>
                        <span>Logout</span>
                    </a>
                </li>
            </ul>
        </div>
        
        <!-- Main Content -->
        <div class="main-content">
            <div class="page-header">
                <h2>
                    <i class="fas fa-chart-bar"></i>
                    Election Results
                </h2>
                <div class="header-actions">
                    <div class="date-display">
                        <i class="far fa-calendar-alt"></i>
                        <?php echo date('l, F j, Y'); ?>
                    </div>
                </div>
            </div>
            
            <!-- Statistics Cards -->
            <div class="stats-grid">
                <div class="stat-card">
                    <div class="stat-icon">
                        <i class="fas fa-users"></i>
                    </div>
                    <div class="stat-value"><?php echo $total_voters; ?></div>
                    <div class="stat-label">Registered Voters</div>
                </div>
                
                <div class="stat-card">
                    <div class="stat-icon">
                        <i class="fas fa-vote-yea"></i>
                    </div>
                    <div class="stat-value"><?php echo $total_votes; ?></div>
                    <div class="stat-label">Votes Cast</div>
                </div>
                
                <div class="stat-card">
                    <div class="stat-icon">
                        <i class="fas fa-percent"></i>
                    </div>
                    <div class="stat-value"><?php echo $turnout; ?>%</div>
                    <div class="stat-label">Turnout</div>
                </div>
                
                <div class="stat-card">
                    <div class="stat-icon">
                        <i class="fas fa-clock"></i>
                    </div>
                    <div class="stat-value" id="liveTime">--:--:--</div>
                    <div class="stat-label">Last Updated</div>
                </div>
            </div>
            
            <!-- Export Options -->
            <div class="export-options">
                <button class="btn btn-outline" onclick="exportResults('pdf')">
                    <i class="fas fa-file-pdf"></i> Export PDF
                </button>
                <button class="btn btn-outline" onclick="exportResults('csv')">
                    <i class="fas fa-file-csv"></i> Export CSV
                </button>
                <button class="btn btn-outline" onclick="exportResults('print')">
                    <i class="fas fa-print"></i> Print
                </button>
                <button class="btn btn-primary" onclick="refreshResults()">
                    <i class="fas fa-sync-alt"></i> Refresh
                </button>
            </div>
            
            <!-- Tabs -->
            <div class="tab-container">
                <button class="tab active" onclick="showTab('results')">Results</button>
                <button class="tab" onclick="showTab('charts')">Charts</button>
                <button class="tab" onclick="showTab('winners')">Winners</button>
            </div>
            
            <!-- Results Tab -->
            <div id="resultsTab" class="tab-content active">
                <?php while ($position = mysqli_fetch_assoc($positions)): 
                    // Get candidates for this position
                    $candidates = mysqli_query($conn, "SELECT * FROM candidates WHERE position_id = {$position['id']} ORDER BY votes DESC");
                    
                    if (mysqli_num_rows($candidates) == 0) continue;
                    
                    // Calculate total votes for this position
                    $total_position_votes = 0;
                    $candidates_array = [];
                    while ($candidate = mysqli_fetch_assoc($candidates)) {
                        $total_position_votes += $candidate['votes'];
                        $candidates_array[] = $candidate;
                    }
                    
                    // Find winner
                    $winner = !empty($candidates_array) ? $candidates_array[0] : null;
                ?>
                    <div class="position-results">
                        <h3 class="position-title">
                            <i class="fas fa-user-tie"></i> <?php echo htmlspecialchars($position['position_name']); ?>
                            <span style="margin-left: auto; font-size: 0.9rem; color: var(--text-muted);">
                                Total: <?php echo $total_position_votes; ?> votes
                            </span>
                        </h3>
                        
                        <?php foreach ($candidates_array as $candidate): 
                            $percentage = $total_position_votes > 0 ? round(($candidate['votes'] / $total_position_votes) * 100, 1) : 0;
                            $is_winner = $winner && $candidate['id'] == $winner['id'] && $candidate['votes'] > 0;
                        ?>
                            <div class="candidate-result">
                                <div class="candidate-info">
                                    <div>
                                        <span class="candidate-name">
                                            <?php echo htmlspecialchars($candidate['name']); ?>
                                            <?php if ($is_winner): ?>
                                                <span class="winner-badge">
                                                    <i class="fas fa-crown"></i> Winner
                                                </span>
                                            <?php endif; ?>
                                        </span>
                                    </div>
                                    <span class="candidate-votes">
                                        <?php echo $candidate['votes']; ?> votes 
                                        <span class="percentage-badge"><?php echo $percentage; ?>%</span>
                                    </span>
                                </div>
                                <div class="progress-container">
                                    <div class="progress-bar" style="width: <?php echo $percentage; ?>%">
                                        <?php echo $percentage; ?>%
                                    </div>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php endwhile; ?>
            </div>
            
            <!-- Charts Tab -->
            <div id="chartsTab" class="tab-content">
                <div class="charts-container" id="chartsContainer">
                    <?php 
                    // Reset positions pointer
                    mysqli_data_seek($positions, 0);
                    while ($position = mysqli_fetch_assoc($positions)): 
                        $candidates = mysqli_query($conn, "SELECT name, votes FROM candidates WHERE position_id = {$position['id']} ORDER BY votes DESC");
                        
                        if (mysqli_num_rows($candidates) < 2) continue;
                        
                        $chart_data = [];
                        while ($candidate = mysqli_fetch_assoc($candidates)) {
                            $chart_data[] = $candidate;
                        }
                    ?>
                        <div class="chart-card">
                            <h4 class="chart-title"><?php echo htmlspecialchars($position['position_name']); ?></h4>
                            <div class="chart-wrapper">
                                <canvas id="chart-<?php echo $position['id']; ?>"></canvas>
                            </div>
                        </div>
                    <?php endwhile; ?>
                </div>
            </div>
            
            <!-- Winners Tab -->
            <div id="winnersTab" class="tab-content">
                <div class="card">
                    <div class="card-header">
                        <h3><i class="fas fa-crown"></i> Election Winners</h3>
                    </div>
                    <div class="table-responsive">
                        <table class="data-table">
                            <thead>
                                <tr>
                                    <th>Position</th>
                                    <th>Winner</th>
                                    <th>Votes</th>
                                    <th>Percentage</th>
                                    <th>Runner Up</th>
                                    <th>Margin</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php 
                                mysqli_data_seek($positions, 0);
                                while ($position = mysqli_fetch_assoc($positions)): 
                                    $candidates = mysqli_query($conn, "SELECT * FROM candidates WHERE position_id = {$position['id']} ORDER BY votes DESC LIMIT 2");
                                    
                                    if (mysqli_num_rows($candidates) == 0) continue;
                                    
                                    $candidates_list = [];
                                    while ($c = mysqli_fetch_assoc($candidates)) {
                                        $candidates_list[] = $c;
                                    }
                                    
                                    $winner = $candidates_list[0] ?? null;
                                    $runner_up = $candidates_list[1] ?? null;
                                    
                                    if (!$winner || $winner['votes'] == 0) continue;
                                    
                                    $total = mysqli_fetch_assoc(mysqli_query($conn, "SELECT SUM(votes) as total FROM candidates WHERE position_id = {$position['id']}"))['total'];
                                    $percentage = $total > 0 ? round(($winner['votes'] / $total) * 100, 1) : 0;
                                    $margin = $runner_up ? ($winner['votes'] - $runner_up['votes']) : $winner['votes'];
                                ?>
                                    <tr>
                                        <td><strong><?php echo htmlspecialchars($position['position_name']); ?></strong></td>
                                        <td>
                                            <i class="fas fa-crown" style="color: var(--secondary-color);"></i>
                                            <?php echo htmlspecialchars($winner['name']); ?>
                                        </td>
                                        <td><?php echo $winner['votes']; ?></td>
                                        <td><?php echo $percentage; ?>%</td>
                                        <td><?php echo $runner_up ? htmlspecialchars($runner_up['name']) : 'N/A'; ?></td>
                                        <td><?php echo $margin; ?> votes</td>
                                    </tr>
                                <?php endwhile; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>
    
    <script>
        // Live time update
        function updateLiveTime() {
            const now = new Date();
            const timeStr = now.toLocaleTimeString();
            document.getElementById('liveTime').textContent = timeStr;
        }
        setInterval(updateLiveTime, 1000);
        updateLiveTime();
        
        // Tab switching
        function showTab(tab) {
            // Update tabs
            document.querySelectorAll('.tab').forEach(t => t.classList.remove('active'));
            event.target.classList.add('active');
            
            // Show corresponding content
            document.querySelectorAll('.tab-content').forEach(c => c.classList.remove('active'));
            document.getElementById(tab + 'Tab').classList.add('active');
        }
        
        // Initialize charts
        <?php 
        mysqli_data_seek($positions, 0);
        while ($position = mysqli_fetch_assoc($positions)): 
            $candidates = mysqli_query($conn, "SELECT name, votes FROM candidates WHERE position_id = {$position['id']} ORDER BY votes DESC");
            $chart_data = [];
            $chart_labels = [];
            $chart_votes = [];
            
            while ($candidate = mysqli_fetch_assoc($candidates)) {
                $chart_labels[] = $candidate['name'];
                $chart_votes[] = $candidate['votes'];
            }
            
            if (count($chart_votes) > 0):
        ?>
            setTimeout(() => {
                const ctx = document.getElementById('chart-<?php echo $position['id']; ?>')?.getContext('2d');
                if (ctx) {
                    new Chart(ctx, {
                        type: 'bar',
                        data: {
                            labels: <?php echo json_encode($chart_labels); ?>,
                            datasets: [{
                                label: 'Votes',
                                data: <?php echo json_encode($chart_votes); ?>,
                                backgroundColor: 'rgba(0, 100, 0, 0.7)',
                                borderColor: 'rgba(255, 215, 0, 1)',
                                borderWidth: 2,
                                borderRadius: 5
                            }]
                        },
                        options: {
                            responsive: true,
                            maintainAspectRatio: false,
                            plugins: {
                                legend: {
                                    display: false
                                }
                            },
                            scales: {
                                y: {
                                    beginAtZero: true,
                                    ticks: {
                                        stepSize: 1
                                    }
                                }
                            }
                        }
                    });
                }
            }, 100);
        <?php 
            endif;
        endwhile; 
        ?>
        
        // Export functions
        function exportResults(type) {
            if (type === 'print') {
                window.print();
            } else if (type === 'pdf') {
                alert('PDF export will be available in the full version');
            } else if (type === 'csv') {
                exportToCSV();
            }
        }
        
        function exportToCSV() {
            let csv = "Position,Candidate,Votes,Percentage\n";
            
            <?php 
            mysqli_data_seek($positions, 0);
            while ($position = mysqli_fetch_assoc($positions)): 
                $candidates = mysqli_query($conn, "SELECT * FROM candidates WHERE position_id = {$position['id']}");
                $total = mysqli_fetch_assoc(mysqli_query($conn, "SELECT SUM(votes) as total FROM candidates WHERE position_id = {$position['id']}"))['total'];
                
                while ($candidate = mysqli_fetch_assoc($candidates)):
                    $percentage = $total > 0 ? round(($candidate['votes'] / $total) * 100, 1) : 0;
            ?>
                    csv += "<?php echo addslashes($position['position_name']); ?>,<?php echo addslashes($candidate['name']); ?>,<?php echo $candidate['votes']; ?>,<?php echo $percentage; ?>%\n";
            <?php 
                endwhile;
            endwhile; 
            ?>
            
            const blob = new Blob([csv], { type: 'text/csv' });
            const url = window.URL.createObjectURL(blob);
            const a = document.createElement('a');
            a.href = url;
            a.download = 'election_results.csv';
            a.click();
        }
        
        function refreshResults() {
            location.reload();
        }
    </script>
</body>
</html>
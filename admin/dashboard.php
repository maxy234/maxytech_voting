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
$total_students = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) as count FROM students"))['count'];
$approved_students = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) as count FROM students WHERE is_approved = 1"))['count'];
$total_votes = mysqli_fetch_assoc(mysqli_query($conn, "SELECT SUM(votes) as total FROM candidates"))['total'];
$total_candidates = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) as count FROM candidates"))['count'];
$pending_approvals = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) as count FROM students WHERE is_approved = 0"))['count'];
$total_positions = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) as count FROM positions"))['count'];

// Get election status
$election_status = mysqli_fetch_assoc(mysqli_query($conn, "SELECT setting_value FROM election_settings WHERE setting_name = 'election_status'"))['setting_value'] ?? 'inactive';
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Dashboard - School Election System</title>
    <link rel="stylesheet" href="admin-style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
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
                <li class="active">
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
                        <?php if ($pending_approvals > 0): ?>
                            <span class="badge"><?php echo $pending_approvals; ?></span>
                        <?php endif; ?>
                    </a>
                </li>
                <li>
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
                    <i class="fas fa-tachometer-alt"></i>
                    Dashboard
                </h2>
                <div class="header-actions">
                    <div class="date-display">
                        <i class="far fa-calendar-alt"></i>
                        <?php echo date('l, F j, Y'); ?>
                    </div>
                    <div class="election-status">
                        <span class="status-badge <?php echo $election_status; ?>">
                            <i class="fas fa-<?php echo $election_status == 'active' ? 'play' : 'pause'; ?>"></i>
                            Election <?php echo ucfirst($election_status); ?>
                        </span>
                    </div>
                </div>
            </div>
            
            <!-- Statistics Cards -->
            <div class="stats-grid">
                <div class="stat-card animate-fade-in-up">
                    <div class="stat-icon">
                        <i class="fas fa-users"></i>
                    </div>
                    <div class="stat-details">
                        <h3><?php echo $total_students; ?></h3>
                        <p>Total Students</p>
                        <small><?php echo $approved_students; ?> approved</small>
                    </div>
                </div>
                
                <div class="stat-card animate-fade-in-up" style="animation-delay: 0.1s;">
                    <div class="stat-icon">
                        <i class="fas fa-check-circle"></i>
                    </div>
                    <div class="stat-details">
                        <h3><?php echo $approved_students; ?></h3>
                        <p>Approved Voters</p>
                        <small><?php echo $pending_approvals; ?> pending</small>
                    </div>
                </div>
                
                <div class="stat-card animate-fade-in-up" style="animation-delay: 0.2s;">
                    <div class="stat-icon">
                        <i class="fas fa-vote-yea"></i>
                    </div>
                    <div class="stat-details">
                        <h3><?php echo $total_votes ?: 0; ?></h3>
                        <p>Total Votes Cast</p>
                        <small><?php echo $total_votes ? round(($total_votes/$approved_students)*100, 1) : 0; ?>% turnout</small>
                    </div>
                </div>
                
                <div class="stat-card animate-fade-in-up" style="animation-delay: 0.3s;">
                    <div class="stat-icon">
                        <i class="fas fa-user-tie"></i>
                    </div>
                    <div class="stat-details">
                        <h3><?php echo $total_candidates; ?></h3>
                        <p>Total Candidates</p>
                        <small>for <?php echo $total_positions; ?> positions</small>
                    </div>
                </div>
            </div>
            
            <!-- Election Control Card -->
            <div class="card">
                <div class="card-header">
                    <h3><i class="fas fa-sliders-h"></i> Election Control Panel</h3>
                    <span class="badge">Admin Only</span>
                </div>
                <div style="display: flex; gap: 1rem; flex-wrap: wrap; justify-content: center;">
                    <button class="btn btn-success <?php echo $election_status == 'active' ? 'active' : ''; ?>" 
                            onclick="controlElection('start')" 
                            <?php echo $election_status == 'active' ? 'disabled' : ''; ?>>
                        <i class="fas fa-play"></i> Start Election
                    </button>
                    <button class="btn btn-warning <?php echo $election_status == 'paused' ? 'active' : ''; ?>" 
                            onclick="controlElection('pause')"
                            <?php echo $election_status == 'paused' ? 'disabled' : ''; ?>>
                        <i class="fas fa-pause"></i> Pause Election
                    </button>
                    <button class="btn btn-danger" onclick="controlElection('end')">
                        <i class="fas fa-stop"></i> End Election
                    </button>
                    <button class="btn btn-secondary" onclick="controlElection('reset')">
                        <i class="fas fa-redo-alt"></i> Reset Election
                    </button>
                </div>
            </div>
            
            <!-- Charts Row -->
            <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 2rem;">
                <!-- Voting Progress Chart -->
                <div class="card">
                    <div class="card-header">
                        <h3><i class="fas fa-chart-pie"></i> Voting Progress</h3>
                    </div>
                    <div class="chart-container" style="height: 300px;">
                        <canvas id="votingChart"></canvas>
                    </div>
                </div>
                
                <!-- Recent Activity -->
                <div class="card">
                    <div class="card-header">
                        <h3><i class="fas fa-history"></i> Recent Activity</h3>
                        <a href="#" class="btn btn-sm btn-outline">View All</a>
                    </div>
                    <div class="activity-list">
                        <?php
                        $activities = mysqli_query($conn, "
                            SELECT 'register' as type, fullname, registered_at as date 
                            FROM students 
                            ORDER BY registered_at DESC 
                            LIMIT 5
                        ");
                        
                        while ($activity = mysqli_fetch_assoc($activities)) {
                            $time_ago = time() - strtotime($activity['date']);
                            $minutes = floor($time_ago / 60);
                            $hours = floor($time_ago / 3600);
                            $days = floor($time_ago / 86400);
                            
                            if ($days > 0) {
                                $time_text = $days . ' day' . ($days > 1 ? 's' : '') . ' ago';
                            } elseif ($hours > 0) {
                                $time_text = $hours . ' hour' . ($hours > 1 ? 's' : '') . ' ago';
                            } elseif ($minutes > 0) {
                                $time_text = $minutes . ' minute' . ($minutes > 1 ? 's' : '') . ' ago';
                            } else {
                                $time_text = 'just now';
                            }
                            ?>
                            <div class="activity-item">
                                <div class="activity-icon">
                                    <i class="fas fa-user-plus"></i>
                                </div>
                                <div class="activity-details">
                                    <p><strong><?php echo htmlspecialchars($activity['fullname']); ?></strong> registered as a voter</p>
                                    <small><i class="far fa-clock"></i> <?php echo $time_text; ?></small>
                                </div>
                            </div>
                            <?php
                        }
                        ?>
                    </div>
                </div>
            </div>
            
            <!-- Quick Actions -->
            <div class="card" style="margin-top: 2rem;">
                <div class="card-header">
                    <h3><i class="fas fa-bolt"></i> Quick Actions</h3>
                </div>
                <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 1rem;">
                    <a href="add-candidate.php" class="btn btn-outline" style="padding: 1rem;">
                        <i class="fas fa-user-plus"></i> Add Candidate
                    </a>
                    <a href="students.php?filter=pending" class="btn btn-outline" style="padding: 1rem;">
                        <i class="fas fa-user-check"></i> Approve Students
                        <?php if ($pending_approvals > 0): ?>
                            <span class="badge"><?php echo $pending_approvals; ?></span>
                        <?php endif; ?>
                    </a>
                    <a href="positions.php" class="btn btn-outline" style="padding: 1rem;">
                        <i class="fas fa-list"></i> Manage Positions
                    </a>
                    <a href="results.php" class="btn btn-outline" style="padding: 1rem;">
                        <i class="fas fa-chart-bar"></i> View Results
                    </a>
                </div>
            </div>
        </div>
    </div>
    
    <script>
        // Voting Progress Chart
        const ctx = document.getElementById('votingChart').getContext('2d');
        new Chart(ctx, {
            type: 'doughnut',
            data: {
                labels: ['Voted', 'Not Voted'],
                datasets: [{
                    data: [<?php echo $total_votes ?: 0; ?>, <?php echo $approved_students - ($total_votes ?: 0); ?>],
                    backgroundColor: ['#28a745', '#dc3545'],
                    borderWidth: 0,
                    hoverOffset: 4
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                cutout: '70%',
                plugins: {
                    legend: {
                        position: 'bottom',
                        labels: {
                            padding: 20,
                            font: {
                                size: 12
                            }
                        }
                    },
                    tooltip: {
                        callbacks: {
                            label: function(context) {
                                const total = <?php echo $approved_students; ?>;
                                const value = context.raw;
                                const percentage = total > 0 ? ((value / total) * 100).toFixed(1) : 0;
                                return `${context.label}: ${value} (${percentage}%)`;
                            }
                        }
                    }
                }
            }
        });
        
        function controlElection(action) {
            let confirmMessage = '';
            
            switch(action) {
                case 'start':
                    confirmMessage = 'Are you sure you want to start the election?';
                    break;
                case 'pause':
                    confirmMessage = 'Are you sure you want to pause the election?';
                    break;
                case 'end':
                    confirmMessage = 'Are you sure you want to end the election? This will stop all voting!';
                    break;
                case 'reset':
                    confirmMessage = 'WARNING: This will reset ALL votes and cannot be undone! Type "RESET" to confirm.';
                    break;
            }
            
            if (action === 'reset') {
                const confirmation = prompt(confirmMessage);
                if (confirmation !== 'RESET') {
                    alert('Reset cancelled');
                    return;
                }
            } else {
                if (!confirm(confirmMessage)) {
                    return;
                }
            }
            
            // Show loading
            const btn = event.target;
            const originalText = btn.innerHTML;
            btn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Processing...';
            btn.disabled = true;
            
            // Make AJAX request
            fetch('api/control-election.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                },
                body: JSON.stringify({ action: action })
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    showNotification(data.message, 'success');
                    setTimeout(() => {
                        location.reload();
                    }, 1500);
                } else {
                    showNotification(data.message, 'error');
                    btn.innerHTML = originalText;
                    btn.disabled = false;
                }
            })
            .catch(error => {
                showNotification('An error occurred', 'error');
                btn.innerHTML = originalText;
                btn.disabled = false;
            });
        }
        
        function showNotification(message, type) {
            const notification = document.createElement('div');
            notification.className = `alert alert-${type}`;
            notification.innerHTML = `
                <i class="fas fa-${type === 'success' ? 'check-circle' : 'exclamation-circle'}"></i>
                <span>${message}</span>
                <button class="close" onclick="this.parentElement.remove()">&times;</button>
            `;
            notification.style.position = 'fixed';
            notification.style.top = '20px';
            notification.style.right = '20px';
            notification.style.zIndex = '9999';
            notification.style.minWidth = '300px';
            document.body.appendChild(notification);
            
            setTimeout(() => {
                notification.remove();
            }, 5000);
        }
    </script>
</body>
</html>
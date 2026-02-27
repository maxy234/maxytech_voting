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

$message = '';
$error = '';

// Handle Delete Candidate
if (isset($_GET['delete'])) {
    $id = mysqli_real_escape_string($conn, $_GET['delete']);
    
    // Get image filename to delete
    $img_query = mysqli_query($conn, "SELECT image FROM candidates WHERE id = $id");
    $img = mysqli_fetch_assoc($img_query);
    
    if ($img['image'] && file_exists(UPLOAD_PATH . $img['image'])) {
        unlink(UPLOAD_PATH . $img['image']);
    }
    
    $query = "DELETE FROM candidates WHERE id = $id";
    if (mysqli_query($conn, $query)) {
        $message = "Candidate deleted successfully!";
    } else {
        $error = "Error deleting candidate: " . mysqli_error($conn);
    }
}

// Handle Reset Votes
if (isset($_GET['reset_votes'])) {
    $id = mysqli_real_escape_string($conn, $_GET['reset_votes']);
    $query = "UPDATE candidates SET votes = 0 WHERE id = $id";
    if (mysqli_query($conn, $query)) {
        $message = "Votes reset successfully!";
    } else {
        $error = "Error resetting votes: " . mysqli_error($conn);
    }
}

// Get filter
$position_filter = isset($_GET['position']) ? $_GET['position'] : 'all';
$search = isset($_GET['search']) ? $_GET['search'] : '';

// Build query
$query = "SELECT c.*, p.position_name 
          FROM candidates c 
          LEFT JOIN positions p ON c.position_id = p.id 
          WHERE 1=1";

if ($position_filter != 'all') {
    $position_filter = mysqli_real_escape_string($conn, $position_filter);
    $query .= " AND c.position_id = '$position_filter'";
}

if ($search) {
    $search = mysqli_real_escape_string($conn, $search);
    $query .= " AND (c.name LIKE '%$search%' OR c.campaign_message LIKE '%$search%')";
}

$query .= " ORDER BY p.display_order, c.votes DESC";
$candidates = mysqli_query($conn, $query);

// Get positions for filter
$positions = mysqli_query($conn, "SELECT * FROM positions ORDER BY display_order");
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Candidates - Admin Panel</title>
    <link rel="stylesheet" href="admin-style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <style>
        .candidates-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(350px, 1fr));
            gap: 1.5rem;
            margin-top: 2rem;
        }
        
        .candidate-card {
            background: white;
            border-radius: 15px;
            overflow: hidden;
            box-shadow: var(--shadow-sm);
            transition: var(--transition);
            border: 1px solid var(--border-color);
            position: relative;
        }
        
        .candidate-card:hover {
            transform: translateY(-5px);
            box-shadow: var(--shadow-lg);
        }
        
        .candidate-image {
            height: 200px;
            overflow: hidden;
            position: relative;
            background: linear-gradient(135deg, var(--primary-color), var(--primary-dark));
        }
        
        .candidate-image img {
            width: 100%;
            height: 100%;
            object-fit: cover;
            transition: var(--transition);
        }
        
        .candidate-card:hover .candidate-image img {
            transform: scale(1.1);
        }
        
        .candidate-image .no-image {
            width: 100%;
            height: 100%;
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            font-size: 4rem;
        }
        
        .candidate-badge {
            position: absolute;
            top: 10px;
            right: 10px;
            background: var(--secondary-color);
            color: var(--primary-color);
            padding: 0.3rem 0.8rem;
            border-radius: 20px;
            font-size: 0.8rem;
            font-weight: 600;
            z-index: 2;
        }
        
        .candidate-info {
            padding: 1.5rem;
        }
        
        .candidate-name {
            font-size: 1.2rem;
            font-weight: 600;
            color: var(--primary-color);
            margin-bottom: 0.3rem;
        }
        
        .candidate-position {
            color: var(--secondary-color);
            font-weight: 500;
            font-size: 0.9rem;
            margin-bottom: 1rem;
            display: flex;
            align-items: center;
            gap: 5px;
        }
        
        .candidate-message {
            color: var(--text-muted);
            font-size: 0.9rem;
            margin-bottom: 1rem;
            padding: 0.5rem;
            background: #f8f9fa;
            border-radius: 8px;
            border-left: 3px solid var(--primary-color);
        }
        
        .candidate-stats {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 1rem;
            padding: 0.5rem;
            background: linear-gradient(135deg, #f8f9fa, #e9ecef);
            border-radius: 8px;
        }
        
        .votes-count {
            font-size: 1.1rem;
            font-weight: 600;
            color: var(--primary-color);
        }
        
        .votes-count i {
            color: var(--secondary-color);
            margin-right: 5px;
        }
        
        .vote-percentage {
            background: var(--primary-color);
            color: white;
            padding: 0.2rem 0.5rem;
            border-radius: 20px;
            font-size: 0.8rem;
        }
        
        .candidate-actions {
            display: flex;
            gap: 0.5rem;
            justify-content: flex-end;
            border-top: 1px solid var(--border-color);
            padding-top: 1rem;
        }
        
        .btn-icon {
            width: 35px;
            height: 35px;
            border-radius: 8px;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            transition: var(--transition);
            cursor: pointer;
            border: none;
            background: transparent;
        }
        
        .btn-icon:hover {
            transform: scale(1.1);
        }
        
        .btn-icon.edit:hover {
            background: #e3f2fd;
            color: #1976d2;
        }
        
        .btn-icon.delete:hover {
            background: #ffebee;
            color: var(--danger-color);
        }
        
        .btn-icon.reset:hover {
            background: #fff3e0;
            color: #f57c00;
        }
        
        .filter-bar {
            background: white;
            padding: 1.5rem;
            border-radius: 15px;
            margin-bottom: 2rem;
            display: flex;
            gap: 1rem;
            flex-wrap: wrap;
            align-items: flex-end;
            border: 1px solid var(--border-color);
        }
        
        .filter-group {
            flex: 1;
            min-width: 200px;
        }
        
        .filter-group label {
            display: block;
            margin-bottom: 0.5rem;
            font-weight: 500;
            color: var(--text-secondary);
        }
        
        .empty-state {
            text-align: center;
            padding: 3rem;
            background: white;
            border-radius: 15px;
        }
        
        .empty-state i {
            font-size: 4rem;
            color: var(--text-muted);
            margin-bottom: 1rem;
        }
        
        .empty-state h3 {
            color: var(--text-primary);
            margin-bottom: 0.5rem;
        }
        
        .empty-state p {
            color: var(--text-muted);
            margin-bottom: 2rem;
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
                <li class="active">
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
                    <i class="fas fa-user-tie"></i>
                    Manage Candidates
                </h2>
                <div class="header-actions">
                    <a href="add-candidate.php" class="btn btn-primary">
                        <i class="fas fa-plus"></i> Add New Candidate
                    </a>
                </div>
            </div>
            
            <?php if ($message): ?>
                <div class="alert alert-success">
                    <i class="fas fa-check-circle"></i>
                    <span><?php echo $message; ?></span>
                    <button class="close" onclick="this.parentElement.remove()">&times;</button>
                </div>
            <?php endif; ?>
            
            <?php if ($error): ?>
                <div class="alert alert-danger">
                    <i class="fas fa-exclamation-circle"></i>
                    <span><?php echo $error; ?></span>
                    <button class="close" onclick="this.parentElement.remove()">&times;</button>
                </div>
            <?php endif; ?>
            
            <!-- Filter Bar -->
            <div class="filter-bar">
                <div class="filter-group">
                    <label><i class="fas fa-filter"></i> Filter by Position</label>
                    <select class="form-control" onchange="window.location.href='?position='+this.value<?php echo $search ? '+&search=<?php echo $search; ?>' : ''; ?>">
                        <option value="all" <?php echo $position_filter == 'all' ? 'selected' : ''; ?>>All Positions</option>
                        <?php while ($position = mysqli_fetch_assoc($positions)): ?>
                            <option value="<?php echo $position['id']; ?>" <?php echo $position_filter == $position['id'] ? 'selected' : ''; ?>>
                                <?php echo htmlspecialchars($position['position_name']); ?>
                            </option>
                        <?php endwhile; ?>
                    </select>
                </div>
                
                <div class="filter-group">
                    <label><i class="fas fa-search"></i> Search</label>
                    <form method="GET" style="display: flex; gap: 5px;">
                        <input type="hidden" name="position" value="<?php echo $position_filter; ?>">
                        <input type="text" name="search" class="form-control" 
                               placeholder="Search by name or message" 
                               value="<?php echo htmlspecialchars($search); ?>">
                        <button type="submit" class="btn btn-primary">
                            <i class="fas fa-search"></i>
                        </button>
                    </form>
                </div>
            </div>
            
            <?php if (mysqli_num_rows($candidates) > 0): ?>
                <div class="candidates-grid">
                    <?php while ($candidate = mysqli_fetch_assoc($candidates)): 
                        // Get total votes for this position to calculate percentage
                        $total_query = mysqli_query($conn, "SELECT SUM(votes) as total FROM candidates WHERE position_id = {$candidate['position_id']}");
                        $total_votes = mysqli_fetch_assoc($total_query)['total'];
                        $percentage = $total_votes > 0 ? round(($candidate['votes'] / $total_votes) * 100, 1) : 0;
                    ?>
                        <div class="candidate-card">
                            <div class="candidate-image">
                                <?php if ($candidate['image'] && file_exists(UPLOAD_PATH . $candidate['image'])): ?>
                                    <img src="<?php echo UPLOAD_URL . $candidate['image']; ?>" alt="<?php echo htmlspecialchars($candidate['name']); ?>">
                                <?php else: ?>
                                    <div class="no-image">
                                        <i class="fas fa-user-circle"></i>
                                    </div>
                                <?php endif; ?>
                                <span class="candidate-badge">
                                    <i class="fas fa-vote-yea"></i> <?php echo $candidate['votes']; ?> votes
                                </span>
                            </div>
                            
                            <div class="candidate-info">
                                <h3 class="candidate-name"><?php echo htmlspecialchars($candidate['name']); ?></h3>
                                <div class="candidate-position">
                                    <i class="fas fa-briefcase"></i> <?php echo htmlspecialchars($candidate['position_name']); ?>
                                </div>
                                
                                <?php if ($candidate['campaign_message']): ?>
                                    <div class="candidate-message">
                                        <i class="fas fa-quote-left"></i>
                                        <?php echo htmlspecialchars($candidate['campaign_message']); ?>
                                    </div>
                                <?php endif; ?>
                                
                                <div class="candidate-stats">
                                    <span class="votes-count">
                                        <i class="fas fa-chart-bar"></i> <?php echo $candidate['votes']; ?> votes
                                    </span>
                                    <span class="vote-percentage"><?php echo $percentage; ?>%</span>
                                </div>
                                
                                <div class="candidate-actions">
                                    <button class="btn-icon edit" onclick="editCandidate(<?php echo $candidate['id']; ?>)" title="Edit">
                                        <i class="fas fa-edit"></i>
                                    </button>
                                    <button class="btn-icon reset" onclick="resetVotes(<?php echo $candidate['id']; ?>)" title="Reset Votes">
                                        <i class="fas fa-undo-alt"></i>
                                    </button>
                                    <button class="btn-icon delete" onclick="deleteCandidate(<?php echo $candidate['id']; ?>)" title="Delete">
                                        <i class="fas fa-trash"></i>
                                    </button>
                                </div>
                            </div>
                        </div>
                    <?php endwhile; ?>
                </div>
            <?php else: ?>
                <div class="empty-state">
                    <i class="fas fa-user-tie"></i>
                    <h3>No Candidates Found</h3>
                    <p><?php echo $search ? 'No candidates match your search.' : 'Start by adding your first candidate.'; ?></p>
                    <a href="add-candidate.php" class="btn btn-primary">
                        <i class="fas fa-plus"></i> Add Candidate
                    </a>
                </div>
            <?php endif; ?>
        </div>
    </div>
    
    <script>
        function editCandidate(id) {
            window.location.href = 'edit-candidate.php?id=' + id;
        }
        
        function deleteCandidate(id) {
            if (confirm('Are you sure you want to delete this candidate? This action cannot be undone.')) {
                window.location.href = 'candidates.php?delete=' + id;
            }
        }
        
        function resetVotes(id) {
            if (confirm('Are you sure you want to reset votes for this candidate?')) {
                window.location.href = 'candidates.php?reset_votes=' + id;
            }
        }
    </script>
</body>
</html>
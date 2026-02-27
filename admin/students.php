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

// Handle actions
if (isset($_GET['action'])) {
    $id = mysqli_real_escape_string($conn, $_GET['id']);
    
    if ($_GET['action'] == 'approve') {
        mysqli_query($conn, "UPDATE students SET is_approved = 1 WHERE id = $id");
        $message = 'Student approved successfully';
    } elseif ($_GET['action'] == 'delete') {
        mysqli_query($conn, "DELETE FROM students WHERE id = $id");
        $message = 'Student deleted successfully';
    } elseif ($_GET['action'] == 'reset_vote') {
        mysqli_query($conn, "UPDATE students SET has_voted = 0 WHERE id = $id");
        $message = 'Vote reset successfully';
    }
}

// Get filter
$filter = isset($_GET['filter']) ? $_GET['filter'] : 'all';
$search = isset($_GET['search']) ? $_GET['search'] : '';

// Build query
$query = "SELECT * FROM students WHERE 1=1";

if ($filter == 'pending') {
    $query .= " AND is_approved = 0";
} elseif ($filter == 'approved') {
    $query .= " AND is_approved = 1";
} elseif ($filter == 'voted') {
    $query .= " AND has_voted = 1";
} elseif ($filter == 'not_voted') {
    $query .= " AND has_voted = 0";
}

if ($search) {
    $search = mysqli_real_escape_string($conn, $search);
    $query .= " AND (fullname LIKE '%$search%' OR student_id LIKE '%$search%' OR class LIKE '%$search%')";
}

$query .= " ORDER BY registered_at DESC";
$students = mysqli_query($conn, $query);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Students - Admin Panel</title>
    <link rel="stylesheet" href="admin-style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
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
                <li class="active">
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
                    <i class="fas fa-users"></i>
                    Manage Students
                </h2>
                <div class="header-actions">
                    <button class="btn btn-success" onclick="exportStudents()">
                        <i class="fas fa-download"></i> Export
                    </button>
                </div>
            </div>
            
            <?php if (isset($message)): ?>
                <div class="alert alert-success">
                    <i class="fas fa-check-circle"></i>
                    <span><?php echo $message; ?></span>
                    <button class="close" onclick="this.parentElement.remove()">&times;</button>
                </div>
            <?php endif; ?>
            
            <!-- Filter Bar -->
            <div class="filter-bar">
                <div class="filter-group">
                    <label><i class="fas fa-filter"></i> Filter</label>
                    <select class="form-control" onchange="window.location.href='?filter='+this.value">
                        <option value="all" <?php echo $filter == 'all' ? 'selected' : ''; ?>>All Students</option>
                        <option value="pending" <?php echo $filter == 'pending' ? 'selected' : ''; ?>>Pending Approval</option>
                        <option value="approved" <?php echo $filter == 'approved' ? 'selected' : ''; ?>>Approved</option>
                        <option value="voted" <?php echo $filter == 'voted' ? 'selected' : ''; ?>>Voted</option>
                        <option value="not_voted" <?php echo $filter == 'not_voted' ? 'selected' : ''; ?>>Not Voted</option>
                    </select>
                </div>
                
                <div class="filter-group">
                    <label><i class="fas fa-search"></i> Search</label>
                    <form method="GET" style="display: flex; gap: 5px;">
                        <input type="hidden" name="filter" value="<?php echo $filter; ?>">
                        <input type="text" name="search" class="form-control" 
                               placeholder="Search by name, ID or class" 
                               value="<?php echo htmlspecialchars($search); ?>">
                        <button type="submit" class="btn btn-primary">
                            <i class="fas fa-search"></i>
                        </button>
                    </form>
                </div>
            </div>
            
            <!-- Students Table -->
            <div class="card">
                <div class="table-responsive">
                    <table class="data-table">
                        <thead>
                            <tr>
                                <th>ID</th>
                                <th>Full Name</th>
                                <th>Student ID</th>
                                <th>Class</th>
                                <th>Status</th>
                                <th>Voted</th>
                                <th>Registered</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (mysqli_num_rows($students) > 0): ?>
                                <?php while ($student = mysqli_fetch_assoc($students)): ?>
                                    <tr>
                                        <td>#<?php echo $student['id']; ?></td>
                                        <td><strong><?php echo htmlspecialchars($student['fullname']); ?></strong></td>
                                        <td><?php echo htmlspecialchars($student['student_id']); ?></td>
                                        <td><?php echo htmlspecialchars($student['class']); ?></td>
                                        <td>
                                            <?php if ($student['is_approved']): ?>
                                                <span class="status-badge active">
                                                    <i class="fas fa-check-circle"></i> Approved
                                                </span>
                                            <?php else: ?>
                                                <span class="status-badge pending">
                                                    <i class="fas fa-clock"></i> Pending
                                                </span>
                                            <?php endif; ?>
                                        </td>
                                        <td>
                                            <?php if ($student['has_voted']): ?>
                                                <span class="status-badge active">
                                                    <i class="fas fa-vote-yea"></i> Yes
                                                </span>
                                            <?php else: ?>
                                                <span class="status-badge inactive">
                                                    <i class="fas fa-times-circle"></i> No
                                                </span>
                                            <?php endif; ?>
                                        </td>
                                        <td><?php echo date('M d, Y', strtotime($student['registered_at'])); ?></td>
                                        <td>
                                            <div class="table-actions">
                                                <?php if (!$student['is_approved']): ?>
                                                    <a href="?action=approve&id=<?php echo $student['id']; ?>&filter=<?php echo $filter; ?>" 
                                                       class="btn-icon" title="Approve" onclick="return confirm('Approve this student?')">
                                                        <i class="fas fa-check-circle text-success"></i>
                                                    </a>
                                                <?php endif; ?>
                                                
                                                <?php if ($student['has_voted']): ?>
                                                    <a href="?action=reset_vote&id=<?php echo $student['id']; ?>&filter=<?php echo $filter; ?>" 
                                                       class="btn-icon" title="Reset Vote" onclick="return confirm('Reset vote for this student?')">
                                                        <i class="fas fa-undo-alt text-warning"></i>
                                                    </a>
                                                <?php endif; ?>
                                                
                                                <a href="#" class="btn-icon" title="View" onclick="viewStudent(<?php echo $student['id']; ?>)">
                                                    <i class="fas fa-eye text-info"></i>
                                                </a>
                                                
                                                <a href="?action=delete&id=<?php echo $student['id']; ?>&filter=<?php echo $filter; ?>" 
                                                   class="btn-icon delete" title="Delete" 
                                                   onclick="return confirm('Are you sure you want to delete this student?')">
                                                    <i class="fas fa-trash text-danger"></i>
                                                </a>
                                            </div>
                                        </td>
                                    </tr>
                                <?php endwhile; ?>
                            <?php else: ?>
                                <tr>
                                    <td colspan="8" style="text-align: center; padding: 3rem;">
                                        <i class="fas fa-users" style="font-size: 3rem; color: var(--text-muted);"></i>
                                        <p style="margin-top: 1rem;">No students found</p>
                                    </td>
                                </tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
    
    <!-- View Student Modal -->
    <div id="viewModal" class="modal">
        <div class="modal-content">
            <div class="modal-header">
                <h3><i class="fas fa-user-circle"></i> Student Details</h3>
                <button class="close" onclick="closeModal()">&times;</button>
            </div>
            <div class="modal-body" id="studentDetails">
                <!-- Loaded via AJAX -->
                <div style="text-align: center; padding: 2rem;">
                    <div class="spinner"></div>
                    <p>Loading...</p>
                </div>
            </div>
            <div class="modal-footer">
                <button class="btn btn-secondary" onclick="closeModal()">Close</button>
            </div>
        </div>
    </div>
    
    <script>
        function viewStudent(id) {
            const modal = document.getElementById('viewModal');
            const details = document.getElementById('studentDetails');
            
            modal.classList.add('show');
            
            // Load student details via AJAX
            fetch('api/get-student.php?id=' + id)
                .then(response => response.text())
                .then(data => {
                    details.innerHTML = data;
                })
                .catch(error => {
                    details.innerHTML = '<p class="text-danger">Error loading student details</p>';
                });
        }
        
        function closeModal() {
            document.getElementById('viewModal').classList.remove('show');
        }
        
        function exportStudents() {
            window.location.href = 'export-students.php?filter=<?php echo $filter; ?>';
        }
        
        // Close modal when clicking outside
        window.onclick = function(event) {
            const modal = document.getElementById('viewModal');
            if (event.target == modal) {
                closeModal();
            }
        }
    </script>
</body>
</html>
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

// Handle Add Position
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['action'])) {
    if ($_POST['action'] == 'add') {
        $position_name = mysqli_real_escape_string($conn, $_POST['position_name']);
        $display_order = mysqli_real_escape_string($conn, $_POST['display_order']);
        
        $query = "INSERT INTO positions (position_name, display_order) VALUES ('$position_name', '$display_order')";
        if (mysqli_query($conn, $query)) {
            $message = "Position added successfully!";
        } else {
            $error = "Error adding position: " . mysqli_error($conn);
        }
    }
    
    // Handle Edit Position
    if ($_POST['action'] == 'edit') {
        $id = mysqli_real_escape_string($conn, $_POST['id']);
        $position_name = mysqli_real_escape_string($conn, $_POST['position_name']);
        $display_order = mysqli_real_escape_string($conn, $_POST['display_order']);
        
        $query = "UPDATE positions SET position_name = '$position_name', display_order = '$display_order' WHERE id = $id";
        if (mysqli_query($conn, $query)) {
            $message = "Position updated successfully!";
        } else {
            $error = "Error updating position: " . mysqli_error($conn);
        }
    }
}

// Handle Delete Position
if (isset($_GET['delete'])) {
    $id = mysqli_real_escape_string($conn, $_GET['delete']);
    
    // Check if position has candidates
    $check = mysqli_query($conn, "SELECT COUNT(*) as count FROM candidates WHERE position_id = $id");
    $count = mysqli_fetch_assoc($check)['count'];
    
    if ($count > 0) {
        $error = "Cannot delete position because it has $count candidate(s) assigned.";
    } else {
        $query = "DELETE FROM positions WHERE id = $id";
        if (mysqli_query($conn, $query)) {
            $message = "Position deleted successfully!";
        } else {
            $error = "Error deleting position: " . mysqli_error($conn);
        }
    }
}

// Get all positions
$positions = mysqli_query($conn, "SELECT * FROM positions ORDER BY display_order");
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Positions - Admin Panel</title>
    <link rel="stylesheet" href="admin-style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <style>
        .positions-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(300px, 1fr));
            gap: 1.5rem;
            margin-top: 2rem;
        }
        
        .position-card {
            background: white;
            border-radius: 15px;
            padding: 1.5rem;
            box-shadow: var(--shadow-sm);
            transition: var(--transition);
            border: 1px solid var(--border-color);
            position: relative;
            overflow: hidden;
        }
        
        .position-card:hover {
            transform: translateY(-5px);
            box-shadow: var(--shadow-lg);
        }
        
        .position-card::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            width: 4px;
            height: 100%;
            background: linear-gradient(135deg, var(--primary-color), var(--secondary-color));
        }
        
        .position-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 1rem;
        }
        
        .position-title {
            font-size: 1.2rem;
            font-weight: 600;
            color: var(--primary-color);
        }
        
        .position-order {
            background: var(--primary-color);
            color: white;
            padding: 0.2rem 0.8rem;
            border-radius: 20px;
            font-size: 0.8rem;
        }
        
        .position-stats {
            display: flex;
            gap: 1rem;
            margin: 1rem 0;
            color: var(--text-muted);
            font-size: 0.9rem;
        }
        
        .position-stats i {
            color: var(--secondary-color);
            margin-right: 5px;
        }
        
        .position-actions {
            display: flex;
            gap: 0.5rem;
            justify-content: flex-end;
            margin-top: 1rem;
            padding-top: 1rem;
            border-top: 1px solid var(--border-color);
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
        
        .btn-icon.view:hover {
            background: #e8f5e9;
            color: var(--success-color);
        }
        
        .modal {
            display: none;
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: rgba(0,0,0,0.5);
            z-index: 2000;
            align-items: center;
            justify-content: center;
        }
        
        .modal.show {
            display: flex;
        }
        
        .modal-content {
            background: white;
            border-radius: 20px;
            width: 90%;
            max-width: 500px;
            max-height: 90vh;
            overflow-y: auto;
            animation: slideUp 0.3s ease;
        }
        
        @keyframes slideUp {
            from {
                opacity: 0;
                transform: translateY(50px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }
        
        .modal-header {
            padding: 1.5rem;
            border-bottom: 1px solid var(--border-color);
            display: flex;
            justify-content: space-between;
            align-items: center;
            background: linear-gradient(135deg, var(--primary-color), var(--primary-dark));
            color: white;
            border-radius: 20px 20px 0 0;
        }
        
        .modal-header h3 {
            font-size: 1.3rem;
            display: flex;
            align-items: center;
            gap: 10px;
        }
        
        .modal-header .close {
            background: transparent;
            border: none;
            color: white;
            font-size: 1.5rem;
            cursor: pointer;
            transition: var(--transition);
        }
        
        .modal-header .close:hover {
            transform: scale(1.2);
        }
        
        .modal-body {
            padding: 1.5rem;
        }
        
        .modal-footer {
            padding: 1.5rem;
            border-top: 1px solid var(--border-color);
            display: flex;
            justify-content: flex-end;
            gap: 1rem;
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
        
        .sortable-ghost {
            opacity: 0.5;
            background: #c8e6c9;
        }
        
        .sortable-drag {
            opacity: 0.9;
            transform: rotate(2deg);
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
                <li class="active">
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
                    <i class="fas fa-list"></i>
                    Manage Positions
                </h2>
                <div class="header-actions">
                    <button class="btn btn-primary" onclick="openAddModal()">
                        <i class="fas fa-plus"></i> Add New Position
                    </button>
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
            
            <?php if (mysqli_num_rows($positions) > 0): ?>
                <div class="positions-grid" id="positionsGrid">
                    <?php while ($position = mysqli_fetch_assoc($positions)): 
                        // Get candidate count for this position
                        $count_query = mysqli_query($conn, "SELECT COUNT(*) as count FROM candidates WHERE position_id = {$position['id']}");
                        $candidate_count = mysqli_fetch_assoc($count_query)['count'];
                    ?>
                        <div class="position-card" data-id="<?php echo $position['id']; ?>">
                            <div class="position-header">
                                <span class="position-title"><?php echo htmlspecialchars($position['position_name']); ?></span>
                                <span class="position-order">Order: <?php echo $position['display_order']; ?></span>
                            </div>
                            
                            <div class="position-stats">
                                <span><i class="fas fa-user-tie"></i> <?php echo $candidate_count; ?> Candidates</span>
                            </div>
                            
                            <div class="position-actions">
                                <button class="btn-icon edit" onclick="editPosition(<?php echo $position['id']; ?>, '<?php echo htmlspecialchars($position['position_name']); ?>', <?php echo $position['display_order']; ?>)">
                                    <i class="fas fa-edit"></i>
                                </button>
                                <button class="btn-icon view" onclick="viewPosition(<?php echo $position['id']; ?>)">
                                    <i class="fas fa-eye"></i>
                                </button>
                                <button class="btn-icon delete" onclick="deletePosition(<?php echo $position['id']; ?>)">
                                    <i class="fas fa-trash"></i>
                                </button>
                            </div>
                        </div>
                    <?php endwhile; ?>
                </div>
            <?php else: ?>
                <div class="empty-state">
                    <i class="fas fa-list"></i>
                    <h3>No Positions Found</h3>
                    <p>Start by adding your first election position.</p>
                    <button class="btn btn-primary" onclick="openAddModal()">
                        <i class="fas fa-plus"></i> Add First Position
                    </button>
                </div>
            <?php endif; ?>
        </div>
    </div>
    
    <!-- Add/Edit Position Modal -->
    <div id="positionModal" class="modal">
        <div class="modal-content">
            <div class="modal-header">
                <h3 id="modalTitle"><i class="fas fa-plus-circle"></i> Add New Position</h3>
                <button class="close" onclick="closeModal()">&times;</button>
            </div>
            <form method="POST" action="" id="positionForm">
                <div class="modal-body">
                    <input type="hidden" name="action" id="formAction" value="add">
                    <input type="hidden" name="id" id="positionId">
                    
                    <div class="form-group">
                        <label for="position_name">
                            <i class="fas fa-tag"></i> Position Name
                        </label>
                        <input type="text" class="form-control" id="position_name" name="position_name" 
                               required placeholder="e.g., President, Vice President">
                    </div>
                    
                    <div class="form-group">
                        <label for="display_order">
                            <i class="fas fa-sort-numeric-down"></i> Display Order
                        </label>
                        <input type="number" class="form-control" id="display_order" name="display_order" 
                               required min="1" value="1">
                        <small class="form-text">Lower numbers appear first</small>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-outline" onclick="closeModal()">Cancel</button>
                    <button type="submit" class="btn btn-primary" id="saveBtn">
                        <i class="fas fa-save"></i> Save Position
                    </button>
                </div>
            </form>
        </div>
    </div>
    
    <!-- View Position Modal -->
    <div id="viewModal" class="modal">
        <div class="modal-content">
            <div class="modal-header">
                <h3><i class="fas fa-info-circle"></i> Position Details</h3>
                <button class="close" onclick="closeViewModal()">&times;</button>
            </div>
            <div class="modal-body" id="viewContent">
                <div style="text-align: center; padding: 2rem;">
                    <div class="spinner"></div>
                    <p>Loading...</p>
                </div>
            </div>
            <div class="modal-footer">
                <button class="btn btn-secondary" onclick="closeViewModal()">Close</button>
            </div>
        </div>
    </div>
    
    <script>
        // Open Add Modal
        function openAddModal() {
            document.getElementById('modalTitle').innerHTML = '<i class="fas fa-plus-circle"></i> Add New Position';
            document.getElementById('formAction').value = 'add';
            document.getElementById('positionId').value = '';
            document.getElementById('position_name').value = '';
            document.getElementById('display_order').value = '1';
            document.getElementById('positionModal').classList.add('show');
        }
        
        // Edit Position
        function editPosition(id, name, order) {
            document.getElementById('modalTitle').innerHTML = '<i class="fas fa-edit"></i> Edit Position';
            document.getElementById('formAction').value = 'edit';
            document.getElementById('positionId').value = id;
            document.getElementById('position_name').value = name;
            document.getElementById('display_order').value = order;
            document.getElementById('positionModal').classList.add('show');
        }
        
        // View Position
        function viewPosition(id) {
            const modal = document.getElementById('viewModal');
            const content = document.getElementById('viewContent');
            modal.classList.add('show');
            
            // Load position details via AJAX
            fetch('api/get-position.php?id=' + id)
                .then(response => response.text())
                .then(data => {
                    content.innerHTML = data;
                })
                .catch(error => {
                    content.innerHTML = '<p class="text-danger">Error loading position details</p>';
                });
        }
        
        // Delete Position
        function deletePosition(id) {
            if (confirm('Are you sure you want to delete this position? This action cannot be undone.')) {
                window.location.href = 'positions.php?delete=' + id;
            }
        }
        
        // Close Modals
        function closeModal() {
            document.getElementById('positionModal').classList.remove('show');
        }
        
        function closeViewModal() {
            document.getElementById('viewModal').classList.remove('show');
        }
        
        // Close modal when clicking outside
        window.onclick = function(event) {
            const modal = document.getElementById('positionModal');
            const viewModal = document.getElementById('viewModal');
            if (event.target == modal) {
                closeModal();
            }
            if (event.target == viewModal) {
                closeViewModal();
            }
        }
        
        // Form validation
        document.getElementById('positionForm').addEventListener('submit', function(e) {
            const name = document.getElementById('position_name').value.trim();
            const order = document.getElementById('display_order').value;
            
            if (!name) {
                e.preventDefault();
                alert('Please enter a position name');
                return;
            }
            
            if (order < 1) {
                e.preventDefault();
                alert('Display order must be at least 1');
                return;
            }
            
            const btn = document.getElementById('saveBtn');
            btn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Saving...';
            btn.disabled = true;
        });
    </script>
</body>
</html>
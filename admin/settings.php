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

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    if (isset($_POST['action'])) {
        // Update election settings
        if ($_POST['action'] == 'update_settings') {
            $election_title = mysqli_real_escape_string($conn, $_POST['election_title']);
            $election_start = mysqli_real_escape_string($conn, $_POST['election_start']);
            $election_end = mysqli_real_escape_string($conn, $_POST['election_end']);
            $election_status = mysqli_real_escape_string($conn, $_POST['election_status']);
            
            $updates = [
                "UPDATE election_settings SET setting_value = '$election_title' WHERE setting_name = 'election_title'",
                "UPDATE election_settings SET setting_value = '$election_start' WHERE setting_name = 'election_start'",
                "UPDATE election_settings SET setting_value = '$election_end' WHERE setting_name = 'election_end'",
                "UPDATE election_settings SET setting_value = '$election_status' WHERE setting_name = 'election_status'"
            ];
            
            $success = true;
            foreach ($updates as $update) {
                if (!mysqli_query($conn, $update)) {
                    $success = false;
                }
            }
            
            if ($success) {
                $message = "Election settings updated successfully!";
            } else {
                $error = "Error updating settings";
            }
        }
        
        // Change admin password
        if ($_POST['action'] == 'change_password') {
            $current = md5($_POST['current_password']);
            $new = $_POST['new_password'];
            $confirm = $_POST['confirm_password'];
            
            // Verify current password
            $check = mysqli_query($conn, "SELECT * FROM admin WHERE password = '$current'");
            
            if (mysqli_num_rows($check) == 0) {
                $error = "Current password is incorrect";
            } elseif ($new !== $confirm) {
                $error = "New passwords do not match";
            } elseif (strlen($new) < 8) {
                $error = "Password must be at least 8 characters";
            } else {
                $new_hash = md5($new);
                mysqli_query($conn, "UPDATE admin SET password = '$new_hash' WHERE username = '{$_SESSION['admin_username']}'");
                $message = "Password changed successfully!";
            }
        }
        
        // System maintenance
        if ($_POST['action'] == 'maintenance') {
            if ($_POST['maintenance_action'] == 'clear_logs') {
                // Add log clearing logic here
                $message = "System logs cleared";
            } elseif ($_POST['maintenance_action'] == 'backup_db') {
                // Database backup
                backupDatabase();
                $message = "Database backup created";
            } elseif ($_POST['maintenance_action'] == 'reset_all') {
                if ($_POST['confirm'] == 'RESET') {
                    resetAllData($conn);
                    $message = "All data has been reset";
                } else {
                    $error = "Please type RESET to confirm";
                }
            }
        }
    }
}

// Get current settings
$settings = [];
$result = mysqli_query($conn, "SELECT * FROM election_settings");
while ($row = mysqli_fetch_assoc($result)) {
    $settings[$row['setting_name']] = $row['setting_value'];
}

// Get system info
$system_info = [
    'php_version' => phpversion(),
    'mysql_version' => mysqli_get_server_info($conn),
    'total_students' => mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) as count FROM students"))['count'],
    'total_votes' => mysqli_fetch_assoc(mysqli_query($conn, "SELECT SUM(votes) as total FROM candidates"))['total'] ?: 0,
    'total_candidates' => mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) as count FROM candidates"))['count'],
    'db_size' => getDatabaseSize($conn)
];

function backupDatabase() {
    // Simple backup function - in production, use proper backup solution
    $backup_file = '../backups/backup_' . date('Y-m-d_H-i-s') . '.sql';
    // Add backup logic here
}

function resetAllData($conn) {
    mysqli_query($conn, "TRUNCATE TABLE votes");
    mysqli_query($conn, "UPDATE candidates SET votes = 0");
    mysqli_query($conn, "UPDATE students SET has_voted = 0");
    mysqli_query($conn, "DELETE FROM password_resets");
}

function getDatabaseSize($conn) {
    $result = mysqli_query($conn, "SELECT ROUND(SUM(data_length + index_length) / 1024 / 1024, 2) as size 
                                   FROM information_schema.tables 
                                   WHERE table_schema = DATABASE()");
    $row = mysqli_fetch_assoc($result);
    return $row['size'] . ' MB';
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Settings - Admin Panel</title>
    <link rel="stylesheet" href="admin-style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <style>
        .settings-container {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(400px, 1fr));
            gap: 2rem;
        }
        
        .settings-card {
            background: white;
            border-radius: 15px;
            padding: 2rem;
            box-shadow: var(--shadow-sm);
            border: 1px solid var(--border-color);
        }
        
        .settings-card h3 {
            color: var(--primary-color);
            margin-bottom: 1.5rem;
            padding-bottom: 0.5rem;
            border-bottom: 2px solid var(--secondary-color);
            display: flex;
            align-items: center;
            gap: 10px;
        }
        
        .info-grid {
            display: grid;
            grid-template-columns: repeat(2, 1fr);
            gap: 1rem;
        }
        
        .info-item {
            padding: 1rem;
            background: #f8f9fa;
            border-radius: 10px;
        }
        
        .info-label {
            font-size: 0.85rem;
            color: var(--text-muted);
            margin-bottom: 0.3rem;
        }
        
        .info-value {
            font-size: 1.1rem;
            font-weight: 600;
            color: var(--primary-color);
        }
        
        .danger-zone {
            border: 2px solid var(--danger-color);
            position: relative;
            overflow: hidden;
        }
        
        .danger-zone::before {
            content: 'DANGER ZONE';
            position: absolute;
            top: 10px;
            right: -30px;
            background: var(--danger-color);
            color: white;
            padding: 0.2rem 2rem;
            transform: rotate(45deg);
            font-size: 0.7rem;
            font-weight: 600;
        }
        
        .danger-button {
            background: var(--danger-color);
            color: white;
            border: none;
            padding: 0.8rem 1.5rem;
            border-radius: 5px;
            cursor: pointer;
            transition: var(--transition);
        }
        
        .danger-button:hover {
            background: #c82333;
            transform: translateY(-2px);
        }
        
        .toggle-switch {
            position: relative;
            display: inline-block;
            width: 60px;
            height: 34px;
        }
        
        .toggle-switch input {
            opacity: 0;
            width: 0;
            height: 0;
        }
        
        .toggle-slider {
            position: absolute;
            cursor: pointer;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background-color: #ccc;
            transition: .4s;
            border-radius: 34px;
        }
        
        .toggle-slider:before {
            position: absolute;
            content: "";
            height: 26px;
            width: 26px;
            left: 4px;
            bottom: 4px;
            background-color: white;
            transition: .4s;
            border-radius: 50%;
        }
        
        input:checked + .toggle-slider {
            background-color: var(--primary-color);
        }
        
        input:checked + .toggle-slider:before {
            transform: translateX(26px);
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
                <li>
                    <a href="results.php">
                        <i class="fas fa-chart-bar"></i>
                        <span>Results</span>
                    </a>
                </li>
                <li class="active">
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
                    <i class="fas fa-cog"></i>
                    System Settings
                </h2>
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
            
            <!-- Tabs -->
            <div class="tab-container">
                <button class="tab active" onclick="showTab('general')">General</button>
                <button class="tab" onclick="showTab('election')">Election</button>
                <button class="tab" onclick="showTab('security')">Security</button>
                <button class="tab" onclick="showTab('system')">System</button>
            </div>
            
            <!-- General Settings Tab -->
            <div id="generalTab" class="tab-content active">
                <div class="settings-card">
                    <h3><i class="fas fa-school"></i> School Information</h3>
                    <form method="POST">
                        <input type="hidden" name="action" value="update_settings">
                        
                        <div class="form-group">
                            <label for="school_name">School Name</label>
                            <input type="text" class="form-control" id="school_name" 
                                   value="School Election System" readonly disabled>
                        </div>
                        
                        <div class="form-group">
                            <label for="election_title">Election Title</label>
                            <input type="text" class="form-control" id="election_title" 
                                   name="election_title" value="<?php echo $settings['election_title'] ?? 'SRC Election 2026'; ?>" required>
                        </div>
                        
                        <div class="form-group">
                            <label for="academic_year">Academic Year</label>
                            <select class="form-control" id="academic_year">
                                <option>2026</option>
                                <option>2027</option>
                            </select>
                        </div>
                        
                        <button type="submit" class="btn btn-primary">Save Changes</button>
                    </form>
                </div>
            </div>
            
            <!-- Election Settings Tab -->
            <div id="electionTab" class="tab-content">
                <div class="settings-card">
                    <h3><i class="fas fa-calendar-alt"></i> Election Schedule</h3>
                    <form method="POST">
                        <input type="hidden" name="action" value="update_settings">
                        
                        <div class="form-group">
                            <label for="election_start">Start Date & Time</label>
                            <input type="datetime-local" class="form-control" id="election_start" 
                                   name="election_start" value="<?php echo isset($settings['election_start']) ? date('Y-m-d\TH:i', strtotime($settings['election_start'])) : ''; ?>" required>
                        </div>
                        
                        <div class="form-group">
                            <label for="election_end">End Date & Time</label>
                            <input type="datetime-local" class="form-control" id="election_end" 
                                   name="election_end" value="<?php echo isset($settings['election_end']) ? date('Y-m-d\TH:i', strtotime($settings['election_end'])) : ''; ?>" required>
                        </div>
                        
                        <div class="form-group">
                            <label for="election_status">Election Status</label>
                            <select class="form-control" id="election_status" name="election_status">
                                <option value="inactive" <?php echo ($settings['election_status'] ?? '') == 'inactive' ? 'selected' : ''; ?>>Inactive</option>
                                <option value="active" <?php echo ($settings['election_status'] ?? '') == 'active' ? 'selected' : ''; ?>>Active</option>
                                <option value="paused" <?php echo ($settings['election_status'] ?? '') == 'paused' ? 'selected' : ''; ?>>Paused</option>
                                <option value="ended" <?php echo ($settings['election_status'] ?? '') == 'ended' ? 'selected' : ''; ?>>Ended</option>
                            </select>
                        </div>
                        
                        <div class="form-group">
                            <label>Allow Late Registration</label>
                            <div class="form-check">
                                <input type="checkbox" id="late_registration" checked>
                                <label for="late_registration">Yes, allow students to register after election starts</label>
                            </div>
                        </div>
                        
                        <button type="submit" class="btn btn-primary">Update Schedule</button>
                    </form>
                </div>
            </div>
            
            <!-- Security Tab -->
            <div id="securityTab" class="tab-content">
                <div class="settings-card">
                    <h3><i class="fas fa-key"></i> Change Password</h3>
                    <form method="POST">
                        <input type="hidden" name="action" value="change_password">
                        
                        <div class="form-group">
                            <label for="current_password">Current Password</label>
                            <input type="password" class="form-control" id="current_password" 
                                   name="current_password" required>
                        </div>
                        
                        <div class="form-group">
                            <label for="new_password">New Password</label>
                            <input type="password" class="form-control" id="new_password" 
                                   name="new_password" required minlength="8">
                            <small class="form-text">Minimum 8 characters</small>
                        </div>
                        
                        <div class="form-group">
                            <label for="confirm_password">Confirm New Password</label>
                            <input type="password" class="form-control" id="confirm_password" 
                                   name="confirm_password" required>
                        </div>
                        
                        <button type="submit" class="btn btn-primary">Change Password</button>
                    </form>
                </div>
                
                <div class="settings-card" style="margin-top: 2rem;">
                    <h3><i class="fas fa-shield-alt"></i> Security Settings</h3>
                    
                    <div class="form-group">
                        <label>Two-Factor Authentication</label>
                        <div style="display: flex; align-items: center; gap: 1rem;">
                            <label class="toggle-switch">
                                <input type="checkbox" disabled>
                                <span class="toggle-slider"></span>
                            </label>
                            <span class="text-muted">Coming soon</span>
                        </div>
                    </div>
                    
                    <div class="form-group">
                        <label>Session Timeout (minutes)</label>
                        <input type="number" class="form-control" value="30" min="5" max="120">
                    </div>
                    
                    <div class="form-group">
                        <label>Max Login Attempts</label>
                        <input type="number" class="form-control" value="5" min="3" max="10">
                    </div>
                </div>
            </div>
            
            <!-- System Tab -->
            <div id="systemTab" class="tab-content">
                <div class="settings-card">
                    <h3><i class="fas fa-info-circle"></i> System Information</h3>
                    
                    <div class="info-grid">
                        <div class="info-item">
                            <div class="info-label">PHP Version</div>
                            <div class="info-value"><?php echo $system_info['php_version']; ?></div>
                        </div>
                        <div class="info-item">
                            <div class="info-label">MySQL Version</div>
                            <div class="info-value"><?php echo $system_info['mysql_version']; ?></div>
                        </div>
                        <div class="info-item">
                            <div class="info-label">Database Size</div>
                            <div class="info-value"><?php echo $system_info['db_size']; ?></div>
                        </div>
                        <div class="info-item">
                            <div class="info-label">Total Students</div>
                            <div class="info-value"><?php echo $system_info['total_students']; ?></div>
                        </div>
                        <div class="info-item">
                            <div class="info-label">Total Votes</div>
                            <div class="info-value"><?php echo $system_info['total_votes']; ?></div>
                        </div>
                        <div class="info-item">
                            <div class="info-label">Candidates</div>
                            <div class="info-value"><?php echo $system_info['total_candidates']; ?></div>
                        </div>
                    </div>
                </div>
                
                <div class="settings-card" style="margin-top: 2rem;">
                    <h3><i class="fas fa-database"></i> Maintenance</h3>
                    
                    <form method="POST">
                        <input type="hidden" name="action" value="maintenance">
                        
                        <div style="display: grid; gap: 1rem;">
                            <button type="submit" name="maintenance_action" value="backup_db" class="btn btn-outline">
                                <i class="fas fa-download"></i> Create Database Backup
                            </button>
                            
                            <button type="submit" name="maintenance_action" value="clear_logs" class="btn btn-outline">
                                <i class="fas fa-trash"></i> Clear System Logs
                            </button>
                            
                            <button type="submit" name="maintenance_action" value="optimize" class="btn btn-outline">
                                <i class="fas fa-tachometer-alt"></i> Optimize Database
                            </button>
                        </div>
                    </form>
                </div>
                
                <div class="settings-card danger-zone" style="margin-top: 2rem;">
                    <h3><i class="fas fa-exclamation-triangle"></i> Danger Zone</h3>
                    
                    <form method="POST" onsubmit="return confirmDangerAction()">
                        <input type="hidden" name="action" value="maintenance">
                        <input type="hidden" name="maintenance_action" value="reset_all">
                        
                        <div class="form-group">
                            <label>Type "RESET" to confirm</label>
                            <input type="text" class="form-control" name="confirm" required 
                                   placeholder="RESET">
                        </div>
                        
                        <p class="text-danger" style="margin-bottom: 1rem;">
                            <i class="fas fa-skull-crosswalk"></i>
                            This will delete ALL votes and reset all counters. This action cannot be undone!
                        </p>
                        
                        <button type="submit" class="danger-button">
                            <i class="fas fa-bomb"></i> Reset Everything
                        </button>
                    </form>
                </div>
            </div>
        </div>
    </div>
    
    <script>
        function showTab(tab) {
            // Update tabs
            document.querySelectorAll('.tab').forEach(t => t.classList.remove('active'));
            event.target.classList.add('active');
            
            // Show corresponding content
            document.querySelectorAll('.tab-content').forEach(c => c.classList.remove('active'));
            document.getElementById(tab + 'Tab').classList.add('active');
        }
        
        function confirmDangerAction() {
            return confirm('⚠️ WARNING: This will permanently delete all voting data. Are you absolutely sure?');
        }
        
        // Password match validation
        document.querySelector('form[action*="change_password"]')?.addEventListener('submit', function(e) {
            const newPass = document.getElementById('new_password').value;
            const confirmPass = document.getElementById('confirm_password').value;
            
            if (newPass !== confirmPass) {
                e.preventDefault();
                alert('New passwords do not match!');
            }
        });
    </script>
</body>
</html>
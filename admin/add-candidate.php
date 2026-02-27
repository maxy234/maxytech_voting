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

// Get positions for dropdown
$positions = mysqli_query($conn, "SELECT * FROM positions ORDER BY display_order");

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $name = mysqli_real_escape_string($conn, $_POST['name']);
    $position_id = mysqli_real_escape_string($conn, $_POST['position_id']);
    $campaign_message = mysqli_real_escape_string($conn, $_POST['campaign_message']);
    
    // Handle image upload
    $image = '';
    if (isset($_FILES['image']) && $_FILES['image']['error'] == 0) {
        $allowed = ['jpg', 'jpeg', 'png', 'gif'];
        $filename = $_FILES['image']['name'];
        $ext = strtolower(pathinfo($filename, PATHINFO_EXTENSION));
        
        if (in_array($ext, $allowed)) {
            $new_filename = uniqid() . '.' . $ext;
            $upload_path = UPLOAD_PATH . $new_filename;
            
            if (move_uploaded_file($_FILES['image']['tmp_name'], $upload_path)) {
                $image = $new_filename;
            } else {
                $error = 'Failed to upload image';
            }
        } else {
            $error = 'Invalid file type. Only JPG, PNG and GIF allowed';
        }
    }
    
    if (empty($error)) {
        $query = "INSERT INTO candidates (name, position_id, image, campaign_message) 
                  VALUES ('$name', '$position_id', '$image', '$campaign_message')";
        
        if (mysqli_query($conn, $query)) {
            $message = 'Candidate added successfully!';
        } else {
            $error = 'Error adding candidate: ' . mysqli_error($conn);
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Add Candidate - Admin Panel</title>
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
                <li class="active">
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
                    <i class="fas fa-user-plus"></i>
                    Add New Candidate
                </h2>
                <div class="header-actions">
                    <a href="candidates.php" class="btn btn-outline">
                        <i class="fas fa-arrow-left"></i> Back to Candidates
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
            
            <div class="card">
                <div class="card-header">
                    <h3><i class="fas fa-edit"></i> Candidate Information</h3>
                </div>
                
                <form method="POST" action="" enctype="multipart/form-data" id="candidateForm">
                    <div class="form-group">
                        <label for="name">
                            <i class="fas fa-user"></i> Full Name
                        </label>
                        <input type="text" class="form-control" id="name" name="name" 
                               required placeholder="Enter candidate's full name">
                    </div>
                    
                    <div class="form-group">
                        <label for="position_id">
                            <i class="fas fa-briefcase"></i> Position
                        </label>
                        <select class="form-control" id="position_id" name="position_id" required>
                            <option value="">Select Position</option>
                            <?php while ($position = mysqli_fetch_assoc($positions)): ?>
                                <option value="<?php echo $position['id']; ?>">
                                    <?php echo htmlspecialchars($position['position_name']); ?>
                                </option>
                            <?php endwhile; ?>
                        </select>
                    </div>
                    
                    <div class="form-group">
                        <label for="campaign_message">
                            <i class="fas fa-comment"></i> Campaign Message
                        </label>
                        <textarea class="form-control" id="campaign_message" name="campaign_message" 
                                  rows="4" placeholder="Enter candidate's campaign message or manifesto"></textarea>
                        <small class="form-text">Brief message to voters (optional)</small>
                    </div>
                    
                    <div class="form-group">
                        <label for="image">
                            <i class="fas fa-image"></i> Candidate Photo
                        </label>
                        <div style="border: 2px dashed var(--border-color); padding: 2rem; text-align: center; border-radius: 10px; cursor: pointer; transition: var(--transition);" 
                             onclick="document.getElementById('image').click()" 
                             onmouseover="this.style.borderColor='var(--primary-color)'"
                             onmouseout="this.style.borderColor='var(--border-color)'">
                            <i class="fas fa-cloud-upload-alt" style="font-size: 3rem; color: var(--primary-color);"></i>
                            <p style="margin-top: 1rem;">Click to upload or drag and drop</p>
                            <p style="font-size: 0.85rem; color: var(--text-muted);">JPG, PNG or GIF (Max 2MB)</p>
                            <input type="file" id="image" name="image" accept="image/*" style="display: none;" onchange="previewImage(this)">
                        </div>
                        <div id="imagePreview" style="margin-top: 1rem; text-align: center; display: none;">
                            <img src="#" alt="Preview" style="max-width: 200px; max-height: 200px; border-radius: 10px; border: 3px solid var(--primary-color);">
                        </div>
                    </div>
                    
                    <div style="display: flex; gap: 1rem; margin-top: 2rem;">
                        <button type="submit" class="btn btn-primary btn-lg" style="flex: 1;">
                            <i class="fas fa-save"></i> Add Candidate
                        </button>
                        <button type="reset" class="btn btn-outline btn-lg" style="flex: 1;">
                            <i class="fas fa-undo"></i> Reset Form
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
    
    <script>
        function previewImage(input) {
            const preview = document.getElementById('imagePreview');
            const previewImg = preview.querySelector('img');
            
            if (input.files && input.files[0]) {
                const reader = new FileReader();
                
                reader.onload = function(e) {
                    previewImg.src = e.target.result;
                    preview.style.display = 'block';
                }
                
                reader.readAsDataURL(input.files[0]);
            }
        }
        
        // Form validation
        document.getElementById('candidateForm').addEventListener('submit', function(e) {
            const name = document.getElementById('name').value.trim();
            const position = document.getElementById('position_id').value;
            
            if (!name || !position) {
                e.preventDefault();
                alert('Please fill in all required fields');
            }
        });
    </script>
</body>
</html>
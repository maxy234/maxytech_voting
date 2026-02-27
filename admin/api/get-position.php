<?php
require_once '../../config.php';

$id = mysqli_real_escape_string($conn, $_GET['id']);

// Get position details
$position = mysqli_query($conn, "SELECT * FROM positions WHERE id = $id");
$pos = mysqli_fetch_assoc($position);

// Get candidates for this position
$candidates = mysqli_query($conn, "SELECT * FROM candidates WHERE position_id = $id ORDER BY votes DESC");

if ($pos) {
    ?>
    <div style="text-align: center; margin-bottom: 2rem;">
        <div style="width: 80px; height: 80px; background: var(--primary-color); border-radius: 50%; display: flex; align-items: center; justify-content: center; margin: 0 auto 1rem;">
            <i class="fas fa-list" style="font-size: 2rem; color: white;"></i>
        </div>
        <h3><?php echo htmlspecialchars($pos['position_name']); ?></h3>
        <p class="text-muted">Display Order: <?php echo $pos['display_order']; ?></p>
    </div>
    
    <h4 style="margin-bottom: 1rem;">Candidates</h4>
    
    <?php if (mysqli_num_rows($candidates) > 0): ?>
        <div style="display: grid; gap: 1rem;">
            <?php while ($candidate = mysqli_fetch_assoc($candidates)): ?>
                <div style="display: flex; align-items: center; gap: 1rem; padding: 1rem; background: #f8f9fa; border-radius: 10px;">
                    <div style="width: 50px; height: 50px; border-radius: 50%; overflow: hidden; background: var(--primary-color);">
                        <?php if ($candidate['image'] && file_exists(UPLOAD_PATH . $candidate['image'])): ?>
                            <img src="<?php echo UPLOAD_URL . $candidate['image']; ?>" 
                                 style="width: 100%; height: 100%; object-fit: cover;">
                        <?php else: ?>
                            <div style="width: 100%; height: 100%; display: flex; align-items: center; justify-content: center; color: white;">
                                <i class="fas fa-user"></i>
                            </div>
                        <?php endif; ?>
                    </div>
                    <div style="flex: 1;">
                        <strong><?php echo htmlspecialchars($candidate['name']); ?></strong>
                        <div style="display: flex; gap: 1rem; font-size: 0.9rem; color: var(--text-muted);">
                            <span><i class="fas fa-vote-yea"></i> <?php echo $candidate['votes']; ?> votes</span>
                        </div>
                    </div>
                </div>
            <?php endwhile; ?>
        </div>
    <?php else: ?>
        <p class="text-center text-muted">No candidates for this position</p>
    <?php endif; ?>
    
    <?php
} else {
    echo '<p class="text-danger">Position not found</p>';
}
?>
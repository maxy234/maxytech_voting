<?php
require_once '../../config.php';

$id = mysqli_real_escape_string($conn, $_GET['id']);
$query = "SELECT * FROM students WHERE id = $id";
$result = mysqli_query($conn, $query);

if ($student = mysqli_fetch_assoc($result)) {
    ?>
    <div style="text-align: center;">
        <div style="width: 100px; height: 100px; border-radius: 50%; background: var(--primary-color); margin: 0 auto 1rem; display: flex; align-items: center; justify-content: center;">
            <i class="fas fa-user-graduate" style="font-size: 3rem; color: white;"></i>
        </div>
        <h3><?php echo htmlspecialchars($student['fullname']); ?></h3>
        <p style="color: var(--text-muted);">Student ID: <?php echo htmlspecialchars($student['student_id']); ?></p>
    </div>
    
    <div style="margin-top: 2rem;">
        <table style="width: 100%;">
            <tr>
                <td style="padding: 0.5rem; font-weight: 600;">Class:</td>
                <td style="padding: 0.5rem;"><?php echo htmlspecialchars($student['class']); ?></td>
            </tr>
            <tr>
                <td style="padding: 0.5rem; font-weight: 600;">Status:</td>
                <td style="padding: 0.5rem;">
                    <?php if ($student['is_approved']): ?>
                        <span class="status-badge active">Approved</span>
                    <?php else: ?>
                        <span class="status-badge pending">Pending</span>
                    <?php endif; ?>
                </td>
            </tr>
            <tr>
                <td style="padding: 0.5rem; font-weight: 600;">Voting Status:</td>
                <td style="padding: 0.5rem;">
                    <?php if ($student['has_voted']): ?>
                        <span class="status-badge active">Voted</span>
                    <?php else: ?>
                        <span class="status-badge inactive">Not Voted</span>
                    <?php endif; ?>
                </td>
            </tr>
            <tr>
                <td style="padding: 0.5rem; font-weight: 600;">Registered:</td>
                <td style="padding: 0.5rem;"><?php echo date('F j, Y g:i A', strtotime($student['registered_at'])); ?></td>
            </tr>
        </table>
    </div>
    <?php
} else {
    echo '<p class="text-danger">Student not found</p>';
}
?>
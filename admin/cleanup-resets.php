<?php
require_once '../config.php';

// Delete expired reset tokens
mysqli_query($conn, "DELETE FROM password_resets WHERE expires_at < NOW()");

echo "Expired tokens cleaned up!";
?>
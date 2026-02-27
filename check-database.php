<?php
require_once 'config.php';

echo "<h2>Database Check</h2>";

// Check connection
if (!$conn) {
    die("Connection failed: " . mysqli_connect_error());
}
echo "✅ Database connected successfully<br>";

// Check if database exists
$db_selected = mysqli_select_db($conn, DB_NAME);
if ($db_selected) {
    echo "✅ Database '" . DB_NAME . "' exists<br>";
} else {
    echo "❌ Database '" . DB_NAME . "' does not exist<br>";
}

// Check if students table exists
$table_check = mysqli_query($conn, "SHOW TABLES LIKE 'students'");
if (mysqli_num_rows($table_check) > 0) {
    echo "✅ 'students' table exists<br>";
    
    // Show table structure
    $structure = mysqli_query($conn, "DESCRIBE students");
    echo "<h3>Table Structure:</h3>";
    echo "<table border='1' cellpadding='5'>";
    echo "<tr><th>Field</th><th>Type</th><th>Null</th><th>Key</th><th>Default</th></tr>";
    while ($row = mysqli_fetch_assoc($structure)) {
        echo "<tr>";
        echo "<td>" . $row['Field'] . "</td>";
        echo "<td>" . $row['Type'] . "</td>";
        echo "<td>" . $row['Null'] . "</td>";
        echo "<td>" . $row['Key'] . "</td>";
        echo "<td>" . ($row['Default'] ?? 'NULL') . "</td>";
        echo "</tr>";
    }
    echo "</table>";
    
    // Count records
    $count = mysqli_query($conn, "SELECT COUNT(*) as total FROM students");
    $row = mysqli_fetch_assoc($count);
    echo "<p>Total students: " . $row['total'] . "</p>";
    
} else {
    echo "❌ 'students' table does not exist<br>";
    
    // Create table if not exists
    $create = "CREATE TABLE IF NOT EXISTS students (
        id INT PRIMARY KEY AUTO_INCREMENT,
        fullname VARCHAR(100) NOT NULL,
        student_id VARCHAR(20) UNIQUE NOT NULL,
        class VARCHAR(20) NOT NULL,
        password VARCHAR(255) NOT NULL,
        has_voted TINYINT DEFAULT 0,
        is_approved TINYINT DEFAULT 0,
        registered_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
    )";
    
    if (mysqli_query($conn, $create)) {
        echo "✅ 'students' table created successfully<br>";
    } else {
        echo "❌ Failed to create table: " . mysqli_error($conn) . "<br>";
    }
}

// Show PHP error log location
echo "<h3>Debug Info:</h3>";
echo "PHP Error Log: " . ini_get('error_log') . "<br>";
echo "Display Errors: " . (ini_get('display_errors') ? 'On' : 'Off') . "<br>";
?>
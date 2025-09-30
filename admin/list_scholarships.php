<?php
require_once '../includes/config.php';

// Check database connection
if (!$conn) {
    die("Connection failed: " . mysqli_connect_error());
}

// Select database
if (!mysqli_select_db($conn, DB_NAME)) {
    die("Error selecting database: " . mysqli_error($conn));
}

echo "<h2>All Scholarships in Database</h2>";

// Query all scholarships
$query = "SELECT scholarship_id, applicant_name, status, scholarship_amount, created_at FROM scholarships ORDER BY scholarship_id";
$result = mysqli_query($conn, $query);

if (!$result) {
    echo "<p style='color: red;'><strong>Query Error:</strong> " . mysqli_error($conn) . "</p>";
} else {
    if (mysqli_num_rows($result) == 0) {
        echo "<p><strong>No scholarships found in database</strong></p>";
        
        // Check if table exists
        $table_check = mysqli_query($conn, "SHOW TABLES LIKE 'scholarships'");
        if (mysqli_num_rows($table_check) == 0) {
            echo "<p style='color: red;'>Scholarships table does not exist!</p>";
        } else {
            echo "<p>Scholarships table exists but is empty.</p>";
        }
    } else {
        echo "<table border='1' style='border-collapse: collapse; width: 100%;'>";
        echo "<tr><th>ID</th><th>Name</th><th>Status</th><th>Amount</th><th>Created</th><th>Actions</th></tr>";
        
        while ($row = mysqli_fetch_assoc($result)) {
            echo "<tr>";
            echo "<td>" . $row['scholarship_id'] . "</td>";
            echo "<td>" . htmlspecialchars($row['applicant_name']) . "</td>";
            echo "<td><strong>" . $row['status'] . "</strong></td>";
            echo "<td>$" . number_format($row['scholarship_amount'], 2) . "</td>";
            echo "<td>" . $row['created_at'] . "</td>";
            echo "<td><a href='view-scholarship.php?id=" . $row['scholarship_id'] . "' target='_blank'>View</a></td>";
            echo "</tr>";
        }
        echo "</table>";
    }
}

mysqli_close($conn);
?>
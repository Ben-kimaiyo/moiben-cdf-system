<?php
// Simple debug script to check scholarship status
require_once '../includes/config.php';

// Get scholarship ID from URL
$scholarship_id = isset($_GET['id']) ? (int)$_GET['id'] : 1;

echo "<h2>Debug Scholarship #$scholarship_id</h2>";

// Check database connection
if (!$conn) {
    die("Connection failed: " . mysqli_connect_error());
}

// Select database
if (!mysqli_select_db($conn, DB_NAME)) {
    die("Error selecting database: " . mysqli_error($conn));
}

// Query scholarship
$query = "SELECT * FROM scholarships WHERE scholarship_id = $scholarship_id";
echo "<p><strong>Query:</strong> $query</p>";

$result = mysqli_query($conn, $query);

if (!$result) {
    echo "<p style='color: red;'><strong>Query Error:</strong> " . mysqli_error($conn) . "</p>";
} else {
    if (mysqli_num_rows($result) == 0) {
        echo "<p style='color: orange;'><strong>No scholarship found with ID $scholarship_id</strong></p>";
        
        // Show available scholarships
        $all_query = "SELECT scholarship_id, applicant_name, status FROM scholarships LIMIT 5";
        $all_result = mysqli_query($conn, $all_query);
        
        if ($all_result && mysqli_num_rows($all_result) > 0) {
            echo "<h3>Available Scholarships:</h3><ul>";
            while ($row = mysqli_fetch_assoc($all_result)) {
                echo "<li>ID: {$row['scholarship_id']}, Name: {$row['applicant_name']}, Status: {$row['status']}</li>";
            }
            echo "</ul>";
        }
    } else {
        $scholarship = mysqli_fetch_assoc($result);
        echo "<h3>Scholarship Found:</h3>";
        echo "<pre>" . print_r($scholarship, true) . "</pre>";
        
        echo "<h3>Status Check:</h3>";
        echo "<p>Status: '" . $scholarship['status'] . "'</p>";
        echo "<p>Status == 'pending': " . ($scholarship['status'] == 'pending' ? 'TRUE' : 'FALSE') . "</p>";
        echo "<p>Status == 'approved': " . ($scholarship['status'] == 'approved' ? 'TRUE' : 'FALSE') . "</p>";
        echo "<p>Status == 'rejected': " . ($scholarship['status'] == 'rejected' ? 'TRUE' : 'FALSE') . "</p>";
    }
}

mysqli_close($conn);
?>
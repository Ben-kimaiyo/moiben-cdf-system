<?php
/**
 * Database Migration Script - Add scholarship_id to documents table
 * Run this script once to update the documents table structure
 */

include 'includes/config.php';

echo "<h2>Database Migration: Adding scholarship_id to documents table</h2>";

try {
    // Check if scholarship_id column already exists
    $check_column = "SHOW COLUMNS FROM documents LIKE 'scholarship_id'";
    $column_result = mysqli_query($conn, $check_column);
    
    if (mysqli_num_rows($column_result) == 0) {
        echo "<p>Adding scholarship_id column to documents table...</p>";
        
        // Add scholarship_id column
        $alter_sql = "ALTER TABLE documents ADD COLUMN scholarship_id INT(11) UNSIGNED NULL";
        if (mysqli_query($conn, $alter_sql)) {
            echo "<p style='color: green;'>✓ Successfully added scholarship_id column</p>";
        } else {
            throw new Exception("Error adding column: " . mysqli_error($conn));
        }
        
        // Add foreign key constraint
        $fk_sql = "ALTER TABLE documents ADD CONSTRAINT fk_documents_scholarship 
                   FOREIGN KEY (scholarship_id) REFERENCES scholarships(id) ON DELETE CASCADE";
        if (mysqli_query($conn, $fk_sql)) {
            echo "<p style='color: green;'>✓ Successfully added foreign key constraint</p>";
        } else {
            throw new Exception("Error adding foreign key: " . mysqli_error($conn));
        }
        
        echo "<p style='color: green;'><strong>Migration completed successfully!</strong></p>";
        echo "<p>The documents table now has a scholarship_id column that links documents to specific scholarship applications.</p>";
        
    } else {
        echo "<p style='color: orange;'>scholarship_id column already exists in documents table. No migration needed.</p>";
    }
    
    // Show updated table structure
    echo "<h3>Current documents table structure:</h3>";
    $describe_sql = "DESCRIBE documents";
    $describe_result = mysqli_query($conn, $describe_sql);
    
    echo "<table border='1' cellpadding='5' cellspacing='0'>";
    echo "<tr><th>Field</th><th>Type</th><th>Null</th><th>Key</th><th>Default</th><th>Extra</th></tr>";
    
    while ($row = mysqli_fetch_assoc($describe_result)) {
        echo "<tr>";
        echo "<td>" . $row['Field'] . "</td>";
        echo "<td>" . $row['Type'] . "</td>";
        echo "<td>" . $row['Null'] . "</td>";
        echo "<td>" . $row['Key'] . "</td>";
        echo "<td>" . ($row['Default'] ?? 'NULL') . "</td>";
        echo "<td>" . $row['Extra'] . "</td>";
        echo "</tr>";
    }
    echo "</table>";
    
} catch (Exception $e) {
    echo "<p style='color: red;'><strong>Migration failed:</strong> " . $e->getMessage() . "</p>";
}

mysqli_close($conn);
?>
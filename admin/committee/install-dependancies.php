<?php
// This script helps install the required dependencies for export functionality

echo "Installing dependencies for PDF export functionality...\n";

// Check if TCPDF directory exists
if (!file_exists('../../vendor/tcpdf')) {
    echo "Creating vendor directory...\n";
    
    // Create vendor directory if it doesn't exist
    if (!file_exists('../../vendor')) {
        mkdir('../../vendor', 0755, true);
    }
    
    // Download TCPDF
    echo "Downloading TCPDF...\n";
    $tcpdfUrl = 'https://github.com/tecnickcom/TCPDF/archive/refs/tags/6.4.4.zip';
    $zipFile = '../../vendor/tcpdf.zip';
    
    // Use cURL to download the file
    $ch = curl_init();
    curl_setopt($ch, CURLOPT_URL, $tcpdfUrl);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, 1);
    curl_setopt($ch, CURLOPT_FOLLOWLOCATION, 1);
    $data = curl_exec($ch);
    curl_close($ch);
    
    file_put_contents($zipFile, $data);
    
    // Extract the ZIP file
    echo "Extracting TCPDF...\n";
    $zip = new ZipArchive;
    if ($zip->open($zipFile) === TRUE) {
        $zip->extractTo('../../vendor/');
        $zip->close();
        
        // Rename the extracted directory
        rename('../../vendor/TCPDF-6.4.4', '../../vendor/tcpdf');
        
        // Remove the ZIP file
        unlink($zipFile);
        
        echo "TCPDF installed successfully!\n";
    } else {
        echo "Failed to extract TCPDF. Please install it manually.\n";
        echo "Download from: https://github.com/tecnickcom/TCPDF/releases\n";
        echo "Extract to: ../../vendor/tcpdf\n";
    }
} else {
    echo "TCPDF is already installed.\n";
}

echo "Setup complete! You can now use the PDF and Excel download functionality in reports.php\n";
?>


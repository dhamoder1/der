<?php
// Script to create required upload directories with proper permissions
$upload_dirs = [
    'uploads',
    'uploads/pets',
    'uploads/qr_codes',
    'uploads/logo'
];

echo "Creating upload directories...\n";

foreach ($upload_dirs as $dir) {
    if (!is_dir($dir)) {
        if (mkdir($dir, 0755, true)) {
            echo "✓ Created directory: $dir\n";
            
            // Create .htaccess for security
            $htaccess_content = "Order deny,allow\nDeny from all\n";
            file_put_contents("$dir/.htaccess", $htaccess_content);
            echo "✓ Created .htaccess in: $dir\n";
        } else {
            echo "✗ Failed to create directory: $dir\n";
        }
    } else {
        echo "✓ Directory already exists: $dir\n";
        
        // Ensure proper permissions
        if (chmod($dir, 0755)) {
            echo "✓ Set permissions for: $dir\n";
        }
    }
}

echo "\nUpload directory setup completed!\n";

// Also create index.html files to prevent directory listing
$index_content = "<!DOCTYPE html><html><head><title>403 Forbidden</title></head><body><h1>Directory access forbidden</h1></body></html>";

foreach ($upload_dirs as $dir) {
    $index_file = "$dir/index.html";
    if (!file_exists($index_file)) {
        file_put_contents($index_file, $index_content);
        echo "✓ Created index.html in: $dir\n";
    }
}

echo "\nAll security files created successfully!\n";
?>

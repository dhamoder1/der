<?php
require_once 'auth.php';
require_once '../db.php';
requireAdmin();

// Handle form submissions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    $response = [];
    
    try {
        switch ($action) {
            case 'update_general':
                // Update general settings
                $settings = [
                    'site_title' => trim($_POST['site_title'] ?? ''),
                    'site_description' => trim($_POST['site_description'] ?? ''),
                    'contact_email' => trim($_POST['contact_email'] ?? ''),
                    'contact_phone' => trim($_POST['contact_phone'] ?? ''),
                    'address' => trim($_POST['address'] ?? '')
                ];
                
                foreach ($settings as $key => $value) {
                    $stmt = $conn->prepare("INSERT INTO settings (`key`, `value`) VALUES (?, ?) ON DUPLICATE KEY UPDATE `value` = ?");
                    $stmt->execute([$key, $value, $value]);
                }
                
                $response = [
                    'success' => true,
                    'message' => 'General settings updated successfully!',
                    'reload' => true
                ];
                break;
                
            case 'update_appearance':
                // Update appearance settings
                $settings = [
                    'primary_color' => trim($_POST['primary_color'] ?? '#667eea'),
                    'secondary_color' => trim($_POST['secondary_color'] ?? '#764ba2'),
                    'font_family' => trim($_POST['font_family'] ?? 'Poppins'),
                    'logo_url' => trim($_POST['logo_url'] ?? '')
                ];
                
                foreach ($settings as $key => $value) {
                    $stmt = $conn->prepare("INSERT INTO settings (`key`, `value`) VALUES (?, ?) ON DUPLICATE KEY UPDATE `value` = ?");
                    $stmt->execute([$key, $value, $value]);
                }
                
                // Handle logo upload
                if (isset($_FILES['logo_upload']) && $_FILES['logo_upload']['error'] === UPLOAD_ERR_OK) {
                    $logo_path = uploadLogo($_FILES['logo_upload']);
                    if ($logo_path) {
                        $stmt = $conn->prepare("INSERT INTO settings (`key`, `value`) VALUES ('logo_url', ?) ON DUPLICATE KEY UPDATE `value` = ?");
                        $stmt->execute([$logo_path, $logo_path]);
                    }
                }
                
                $response = [
                    'success' => true,
                    'message' => 'Appearance settings updated successfully!',
                    'reload' => true
                ];
                break;
                
            default:
                throw new Exception('Invalid action');
        }
    } catch (Exception $e) {
        $response = [
            'success' => false,
            'message' => $e->getMessage()
        ];
    }
    
    header('Content-Type: application/json');
    echo json_encode($response);
    exit;
}

// Helper function to upload logo
function uploadLogo($file) {
    $upload_dir = '../uploads/logo/';
    if (!is_dir($upload_dir)) {
        mkdir($upload_dir, 0755, true);
    }
    
    $allowed_types = ['image/jpeg', 'image/png', 'image/gif', 'image/webp', 'image/svg+xml'];
    $max_size = 3 * 1024 * 1024; // 3MB
    
    if ($file['size'] > $max_size) {
        throw new Exception('Logo size must be less than 3MB');
    }
    
    $finfo = finfo_open(FILEINFO_MIME_TYPE);
    $mime_type = finfo_file($finfo, $file['tmp_name']);
    finfo_close($finfo);
    
    if (!in_array($mime_type, $allowed_types)) {
        throw new Exception('Only JPEG, PNG, GIF, WebP, and SVG images are allowed for logos');
    }
    
    $extension = pathinfo($file['name'], PATHINFO_EXTENSION);
    $filename = 'logo_' . time() . '.' . $extension;
    $filepath = $upload_dir . $filename;
    
    if (move_uploaded_file($file['tmp_name'], $filepath)) {
        return $filepath;
    }
    
    throw new Exception('Failed to upload logo');
}

// Get all settings
$settings_result = $conn->query("SELECT `key`, `value` FROM settings");
$settings = [];
while ($row = $settings_result->fetch()) {
    $settings[$row['key']] = $row['value'];
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Settings - Pet Adoption Paradise</title>
    <link rel="stylesheet" href="admin.css">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
</head>
<body>
    <!-- Admin Header -->
    <header class="admin-header">
        <div class="admin-nav">
            <div class="admin-logo">
                <span class="logo-icon">🐾</span>
                <span>System Settings</span>
            </div>
            <div class="admin-user">
                <span>Welcome, <?php echo htmlspecialchars($_SESSION['user']['name']); ?></span>
                <a href="logout.php" class="logout-btn">Logout</a>
            </div>
        </div>
    </header>

    <!-- Admin Container -->
    <div class="admin-container">
        <!-- Sidebar -->
        <aside class="admin-sidebar">
            <nav class="sidebar-nav">
                <a href="index.php" class="nav-item">
                    <i class="fas fa-tachometer-alt"></i>
                    Dashboard
                </a>
                <a href="users.php" class="nav-item">
                    <i class="fas fa-users"></i>
                    Users
                </a>
                <a href="pets.php" class="nav-item">
                    <i class="fas fa-paw"></i>
                    Pets
                </a>
                <a href="donations.php" class="nav-item">
                    <i class="fas fa-donate"></i>
                    Donations
                </a>
                <a href="settings.php" class="nav-item active">
                    <i class="fas fa-cog"></i>
                    Settings
                </a>
            </nav>
        </aside>

        <!-- Main Content -->
        <main class="admin-main">
            <!-- Page Header -->
            <div class="page-header">
                <h1>System Settings</h1>
            </div>

            <!-- General Settings -->
            <div class="settings-section">
                <h2>General Settings</h2>
                
                <form method="POST" data-ajax>
                    <input type="hidden" name="action" value="update_general">
                    
                    <div class="form-group">
                        <label class="form-label">Site Title</label>
                        <input type="text" name="site_title" class="form-input" 
                               value="<?php echo htmlspecialchars($settings['site_title'] ?? 'Pet Adoption Paradise'); ?>" 
                               placeholder="Pet Adoption Paradise">
                    </div>
                    
                    <div class="form-group">
                        <label class="form-label">Site Description</label>
                        <textarea name="site_description" class="form-textarea" rows="3" 
                                  placeholder="Find your perfect pet companion"><?php echo htmlspecialchars($settings['site_description'] ?? ''); ?></textarea>
                    </div>
                    
                    <div class="form-row">
                        <div class="form-group">
                            <label class="form-label">Contact Email</label>
                            <input type="email" name="contact_email" class="form-input" 
                                   value="<?php echo htmlspecialchars($settings['contact_email'] ?? ''); ?>" 
                                   placeholder="contact@example.com">
                        </div>
                        
                        <div class="form-group">
                            <label class="form-label">Contact Phone</label>
                            <input type="tel" name="contact_phone" class="form-input" 
                                   value="<?php echo htmlspecialchars($settings['contact_phone'] ?? ''); ?>" 
                                   placeholder="+1 (555) 123-4567">
                        </div>
                    </div>
                    
                    <div class="form-group">
                        <label class="form-label">Address</label>
                        <textarea name="address" class="form-textarea" rows="2" 
                                  placeholder="123 Pet Street, City, State, ZIP"><?php echo htmlspecialchars($settings['address'] ?? ''); ?></textarea>
                    </div>
                    
                    <div class="form-actions">
                        <button type="submit" class="btn btn-primary">
                            <i class="fas fa-save"></i>
                            Save General Settings
                        </button>
                    </div>
                </form>
            </div>

            <!-- Appearance Settings -->
            <div class="settings-section">
                <h2>Appearance Settings</h2>
                
                <form method="POST" enctype="multipart/form-data" data-ajax>
                    <input type="hidden" name="action" value="update_appearance">
                    
                    <div class="form-row">
                        <div class="form-group">
                            <label class="form-label">Primary Color</label>
                            <input type="color" name="primary_color" class="form-input" 
                                   value="<?php echo htmlspecialchars($settings['primary_color'] ?? '#667eea'); ?>" 
                                   style="height: 40px;">
                        </div>
                        
                        <div class="form-group">
                            <label class="form-label">Secondary Color</label>
                            <input type="color" name="secondary_color" class="form-input" 
                                   value="<?php echo htmlspecialchars($settings['secondary_color'] ?? '#764ba2'); ?>" 
                                   style="height: 40px;">
                        </div>
                    </div>
                    
                    <div class="form-group">
                        <label class="form-label">Font Family</label>
                        <select name="font_family" class="form-select">
                            <option value="Poppins" <?php echo ($settings['font_family'] ?? 'Poppins') === 'Poppins' ? 'selected' : ''; ?>>Poppins</option>
                            <option value="Roboto" <?php echo ($settings['font_family'] ?? '') === 'Roboto' ? 'selected' : ''; ?>>Roboto</option>
                            <option value="Open Sans" <?php echo ($settings['font_family'] ?? '') === 'Open Sans' ? 'selected' : ''; ?>>Open Sans</option>
                            <option value="Montserrat" <?php echo ($settings['font_family'] ?? '') === 'Montserrat' ? 'selected' : ''; ?>>Montserrat</option>
                            <option value="Lato" <?php echo ($settings['font_family'] ?? '') === 'Lato' ? 'selected' : ''; ?>>Lato</option>
                        </select>
                    </div>
                    
                    <div class="form-group">
                        <label class="form-label">Logo URL</label>
                        <input type="text" name="logo_url" class="form-input" 
                               value="<?php echo htmlspecialchars($settings['logo_url'] ?? ''); ?>" 
                               placeholder="https://example.com/logo.png">
                    </div>
                    
                    <div class="form-group">
                        <label class="form-label">Upload Logo</label>
                        <input type="file" name="logo_upload" accept="image/*" class="form-input" data-preview="logoPreview">
                        <?php if (isset($settings['logo_url']) && $settings['logo_url']): ?>
                            <div style="margin-top: 1rem;">
                                <img id="logoPreview" src="<?php echo $settings['logo_url']; ?>" alt="Logo" style="max-width: 200px; max-height: 100px; border-radius: 4px;">
                                <p style="font-size: 0.8rem; color: #666; margin-top: 0.5rem;">
                                    Current Logo
                                </p>
                            </div>
                        <?php else: ?>
                            <div style="margin-top: 1rem;">
                                <img id="logoPreview" src="" alt="Logo preview" style="max-width: 200px; max-height: 100px; border-radius: 4px; display: none;">
                            </div>
                        <?php endif; ?>
                    </div>
                    
                    <div class="form-actions">
                        <button type="submit" class="btn btn-primary">
                            <i class="fas fa-save"></i>
                            Save Appearance Settings
                        </button>
                    </div>
                </form>
            </div>

            <!-- System Information -->
            <div class="settings-section">
                <h2>System Information</h2>
                
                <div class="info-grid">
                    <div class="info-item">
                        <label>PHP Version:</label>
                        <span><?php echo phpversion(); ?></span>
                    </div>
                    
                    <div class="info-item">
                        <label>Database:</label>
                        <span>MySQL</span>
                    </div>
                    
                    <div class="info-item">
                        <label>Server:</label>
                        <span><?php echo $_SERVER['SERVER_SOFTWARE'] ?? 'Unknown'; ?></span>
                    </div>
                    
                    <div class="info-item">
                        <label>Total Users:</label>
                        <span><?php echo $conn->query("SELECT COUNT(*) as count FROM users")->fetch()['count']; ?></span>
                    </div>
                    
                    <div class="info-item">
                        <label>Total Pets:</label>
                        <span><?php echo $conn->query("SELECT COUNT(*) as count FROM pets")->fetch()['count']; ?></span>
                    </div>
                    
                    <div class="info-item">
                        <label>Total Donations:</label>
                        <span><?php echo $conn->query("SELECT COUNT(*) as count FROM donations")->fetch()['count']; ?></span>
                    </div>
                </div>
            </div>

            <!-- Maintenance Actions -->
            <div class="settings-section">
                <h2>Maintenance Actions</h2>
                
                <div class="maintenance-actions">
                    <button class="btn btn-primary" onclick="backupDatabase()">
                        <i class="fas fa-database"></i>
                        Backup Database
                    </button>
                    
                    <button class="btn" onclick="clearCache()">
                        <i class="fas fa-broom"></i>
                        Clear Cache
                    </button>
                    
                    <button class="btn btn-danger" onclick="resetDemoData()">
                        <i class="fas fa-trash"></i>
                        Reset Demo Data
                    </button>
                </div>
            </div>
        </main>
    </div>

    <script src="admin.js"></script>
    <style>
        .settings-section {
            background: white;
            padding: 2rem;
            border-radius: 10px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
            margin-bottom: 2rem;
        }
        
        .info-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: 1rem;
        }
        
        .info-item {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 1rem;
            background: #f8f9fa;
            border-radius: 5px;
        }
        
        .info-item label {
            font-weight: 500;
            color: #2c3e50;
        }
        
        .info-item span {
            color: #7f8c8d;
        }
        
        .maintenance-actions {
            display: flex;
            gap: 1rem;
            flex-wrap: wrap;
        }
        
        .form-row {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 1rem;
        }
        
        .page-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 2rem;
        }
        
        .form-actions {
            display: flex;
            gap: 1rem;
            margin-top: 1.5rem;
        }
        
        @media (max-width: 768px) {
            .form-row {
                grid-template-columns: 1fr;
            }
            
            .maintenance-actions {
                flex-direction: column;
            }
            
            .info-grid {
                grid-template-columns: 1fr;
            }
        }
        
        /* Color input styling */
        input[type="color"] {
            padding: 0;
            border: 2px solid #ddd;
            border-radius: 5px;
            cursor: pointer;
        }
        
        input[type="color"]::-webkit-color-swatch {
            border: none;
            border-radius: 3px;
        }
        
        input[type="color"]::-webkit-color-swatch-wrapper {
            padding: 0;
        }
    </style>
    
    <script>
        function backupDatabase() {
            if (confirm('This will create a backup of the database. Continue?')) {
                showNotification('Database backup started...', 'success');
                // Simulate backup process
                setTimeout(() => {
                    showNotification('Database backup completed successfully!', 'success');
                }, 2000);
            }
        }
        
        function clearCache() {
            if (confirm('Clear all cached data?')) {
                showNotification('Cache cleared successfully!', 'success');
            }
        }
        
        function resetDemoData() {
            if (confirm('WARNING: This will reset all demo data. This action cannot be undone. Continue?')) {
                showNotification('Demo data reset started...', 'success');
                // Simulate reset process
                setTimeout(() => {
                    showNotification('Demo data reset completed!', 'success');
                }, 2000);
            }
        }
    </script>
</body>
</html>

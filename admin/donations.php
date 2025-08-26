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
            case 'update_settings':
                // Update donation settings
                $settings = [
                    'upi_id' => trim($_POST['upi_id'] ?? ''),
                    'bank_name' => trim($_POST['bank_name'] ?? ''),
                    'account_number' => trim($_POST['account_number'] ?? ''),
                    'ifsc' => trim($_POST['ifsc'] ?? ''),
                    'card_last4' => trim($_POST['card_last4'] ?? '')
                ];
                
                foreach ($settings as $key => $value) {
                    $stmt = $conn->prepare("INSERT INTO settings (`key`, `value`) VALUES (?, ?) ON DUPLICATE KEY UPDATE `value` = ?");
                    $stmt->execute([$key, $value, $value]);
                }
                
                // Handle QR code upload
                if (isset($_FILES['donation_qr']) && $_FILES['donation_qr']['error'] === UPLOAD_ERR_OK) {
                    $qr_path = uploadQRCode($_FILES['donation_qr']);
                    if ($qr_path) {
                        $stmt = $conn->prepare("INSERT INTO settings (`key`, `value`) VALUES ('donation_qr', ?) ON DUPLICATE KEY UPDATE `value` = ?");
                        $stmt->execute([$qr_path, $qr_path]);
                    }
                }
                
                $response = [
                    'success' => true,
                    'message' => 'Donation settings updated successfully!',
                    'reload' => true
                ];
                break;
                
            case 'delete_donation':
                $id = $_POST['id'];
                
                $stmt = $conn->prepare("DELETE FROM donations WHERE id = ?");
                $stmt->execute([$id]);
                
                $response = [
                    'success' => true,
                    'message' => 'Donation record deleted successfully!',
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

// Helper function to upload QR code
function uploadQRCode($file) {
    $upload_dir = '../uploads/qr_codes/';
    if (!is_dir($upload_dir)) {
        mkdir($upload_dir, 0755, true);
    }
    
    $allowed_types = ['image/jpeg', 'image/png', 'image/gif', 'image/webp'];
    $max_size = 2 * 1024 * 1024; // 2MB
    
    if ($file['size'] > $max_size) {
        throw new Exception('QR code size must be less than 2MB');
    }
    
    $finfo = finfo_open(FILEINFO_MIME_TYPE);
    $mime_type = finfo_file($finfo, $file['tmp_name']);
    finfo_close($finfo);
    
    if (!in_array($mime_type, $allowed_types)) {
        throw new Exception('Only JPEG, PNG, GIF, and WebP images are allowed for QR codes');
    }
    
    $extension = pathinfo($file['name'], PATHINFO_EXTENSION);
    $filename = 'qr_code_' . time() . '.' . $extension;
    $filepath = $upload_dir . $filename;
    
    if (move_uploaded_file($file['tmp_name'], $filepath)) {
        return $filepath;
    }
    
    throw new Exception('Failed to upload QR code');
}

// Get all donations
$donations = $conn->query("SELECT * FROM donations ORDER BY created_at DESC")->fetchAll();

// Get donation settings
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
    <title>Donation Management - Pet Adoption Paradise</title>
    <link rel="stylesheet" href="admin.css">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.general_public.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
</head>
<body>
    <!-- Admin Header -->
    <header class="admin-header">
        <div class="admin-nav">
            <div class="admin-logo">
                <span class="logo-icon">🐾</span>
                <span>Donation Management</span>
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
                <a href="donations.php" class="nav-item active">
                    <i class="fas fa-donate"></i>
                    Donations
                </a>
                <a href="settings.php" class="nav-item">
                    <i class="fas fa-cog"></i>
                    Settings
                </a>
            </nav>
        </aside>

        <!-- Main Content -->
        <main class="admin-main">
            <!-- Page Header -->
            <div class="page-header">
                <h1>Donation Management</h1>
            </div>

            <!-- Donation Settings -->
            <div class="settings-section">
                <h2>Donation Payment Settings</h2>
                
                <form method="POST" enctype="multipart/form-data" data-ajax>
                    <input type="hidden" name="action" value="update_settings">
                    
                    <div class="form-row">
                        <div class="form-group">
                            <label class="form-label">UPI ID</label>
                            <input type="text" name="upi_id" class="form-input" 
                                   value="<?php echo htmlspecialchars($settings['upi_id'] ?? ''); ?>" 
                                   placeholder="yourname@upi">
                        </div>
                        
                        <div class="form-group">
                            <label class="form-label">Bank Name</label>
                            <input type="text" name="bank_name" class="form-input" 
                                   value="<?php echo htmlspecialchars($settings['bank_name'] ?? ''); ?>" 
                                   placeholder="Bank Name">
                        </div>
                    </div>
                    
                    <div class="form-row">
                        <div class="form-group">
                            <label class="form-label">Account Number</label>
                            <input type="text" name="account_number" class="form-input" 
                                   value="<?php echo htmlspecialchars($settings['account_number'] ?? ''); ?>" 
                                   placeholder="1234567890">
                        </div>
                        
                        <div class="form-group">
                            <label class="form-label">IFSC Code</label>
                            <input type="text" name="ifsc" class="form-input" 
                                   value="<?php echo htmlspecialchars($settings['ifsc'] ?? ''); ?>" 
                                   placeholder="ABCD0123456">
                        </div>
                    </div>
                    
                    <div class="form-group">
                        <label class="form-label">Card Last 4 Digits (Optional)</label>
                        <input type="text" name="card_last4" class="form-input" 
                               value="<?php echo htmlspecialchars($settings['card_last4'] ?? ''); ?>" 
                               placeholder="1234" maxlength="4">
                    </div>
                    
                    <div class="form-group">
                        <label class="form-label">Donation QR Code</label>
                        <input type="file" name="donation_qr" accept="image/*" class="form-input" data-preview="qrPreview">
                        <?php if (isset($settings['donation_qr']) && $settings['donation_qr']): ?>
                            <div style="margin-top: 1rem;">
                                <img id="qrPreview" src="<?php echo $settings['donation_qr']; ?>" alt="QR Code" style="max-width: 200px; max-height: 200px; border-radius: 8px;">
                                <p style="font-size: 0.8rem; color: #666; margin-top: 0.5rem;">
                                    Current QR Code
                                </p>
                            </div>
                        <?php else: ?>
                            <div style="margin-top: 1rem;">
                                <img id="qrPreview" src="" alt="QR Code preview" style="max-width: 200px; max-height: 200px; border-radius: 8px; display: none;">
                            </div>
                        <?php endif; ?>
                    </div>
                    
                    <div class="form-actions">
                        <button type="submit" class="btn btn-primary">
                            <i class="fas fa-save"></i>
                            Update Settings
                        </button>
                    </div>
                </form>
            </div>

            <!-- Donation Records -->
            <div class="table-container">
                <div class="table-header">
                    <h2>Donation Records (<?php echo count($donations); ?>)</h2>
                    <div class="table-actions">
                        <input type="text" class="form-input search-input" placeholder="Search donations..." style="max-width: 300px;">
                    </div>
                </div>
                
                <table class="data-table">
                    <thead>
                        <tr>
                            <th>ID</th>
                            <th>Donor Name</th>
                            <th>Email</th>
                            <th>Amount</th>
                            <th>Payment Method</th>
                            <th>Date</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($donations as $donation): ?>
                            <tr>
                                <td><?php echo $donation['id']; ?></td>
                                <td>
                                    <strong><?php echo htmlspecialchars($donation['donor_name']); ?></strong>
                                </td>
                                <td><?php echo htmlspecialchars($donation['email']); ?></td>
                                <td>
                                    <span class="amount-badge">
                                        $<?php echo number_format($donation['amount'], 2); ?>
                                    </span>
                                </td>
                                <td>
                                    <span class="method-badge">
                                        <?php echo ucfirst(str_replace('_', ' ', $donation['method'])); ?>
                                    </span>
                                </td>
                                <td><?php echo date('M j, Y', strtotime($donation['created_at'])); ?></td>
                                <td>
                                    <div class="table-actions">
                                        <span class="action-icon delete-icon" 
                                              data-id="<?php echo $donation['id']; ?>" 
                                              data-type="donation" 
                                              data-name="Donation #<?php echo $donation['id']; ?>">
                                            <i class="fas fa-trash"></i>
                                        </span>
                                    </div>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
            
            <!-- Donation Statistics -->
            <div class="stats-section">
                <h2>Donation Statistics</h2>
                <div class="stats-grid">
                    <?php
                    $total_donations = $conn->query("SELECT COUNT(*) as count FROM donations")->fetch()['count'];
                    $total_amount = $conn->query("SELECT COALESCE(SUM(amount), 0) as total FROM donations")->fetch()['total'];
                    $avg_donation = $total_donations > 0 ? $total_amount / $total_donations : 0;
                    $recent_donations = $conn->query("SELECT COUNT(*) as count FROM donations WHERE created_at >= DATE_SUB(NOW(), INTERVAL 7 DAY)")->fetch()['count'];
                    ?>
                    
                    <div class="stat-card">
                        <div class="stat-icon">
                            <i class="fas fa-donate"></i>
                        </div>
                        <div class="stat-info">
                            <h3><?php echo $total_donations; ?></h3>
                            <p>Total Donations</p>
                        </div>
                    </div>
                    
                    <div class="stat-card">
                        <div class="stat-icon">
                            <i class="fas fa-money-bill-wave"></i>
                        </div>
                        <div class="stat-info">
                            <h3>$<?php echo number_format($total_amount, 2); ?></h3>
                            <p>Total Amount</p>
                        </div>
                    </div>
                    
                    <div class="stat-card">
                        <div class="stat-icon">
                            <i class="fas fa-chart-line"></i>
                        </div>
                        <div class="stat-info">
                            <h3>$<?php echo number_format($avg_donation, 2); ?></h3>
                            <p>Average Donation</p>
                        </div>
                    </div>
                    
                    <div class="stat-card">
                        <div class="stat-icon">
                            <i class="fas fa-calendar-week"></i>
                        </div>
                        <div class="stat-info">
                            <h3><?php echo $recent_donations; ?></h3>
                            <p>Last 7 Days</p>
                        </div>
                    </div>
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
        
        .stats-section {
            background: white;
            padding: 2rem;
            border-radius: 10px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
            margin-top: 2rem;
        }
        
        .stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 1.5rem;
            margin-top: 1rem;
        }
        
        .amount-badge {
            padding: 0.25rem 0.75rem;
            border-radius: 20px;
            background: #e8f5e8;
            color: #2e7d32;
            font-weight: 500;
        }
        
        .method-badge {
            padding: 0.25rem 0.5rem;
            border-radius: 4px;
            background: #e3f2fd;
            color: #1976d2;
            font-size: 0.8rem;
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
        
        .table-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 1rem;
        }
        
        @media (max-width: 768px) {
            .form-row {
                grid-template-columns: 1fr;
            }
            
            .stats-grid {
                grid-template-columns: 1fr 1fr;
            }
        }
    </style>
</body>
</html>

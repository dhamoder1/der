<?php
require_once 'auth.php';
require_once '../db.php';
require_once '../config.php';
requireAdmin();

// Handle form submissions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    $response = [];
    
    try {
        // Check database connection first
        if (!$conn) {
            throw new Exception('Database connection failed. Please try again later.');
        }
        
        switch ($action) {
            case 'add':
                $name = trim($_POST['name']);
                $breed = trim($_POST['breed']);
                $age = (float)$_POST['age'];
                $category_id = (int)$_POST['category_id'];
                $price = (float)$_POST['price'];
                $description = trim($_POST['description']);
                $status = $_POST['status'] ?? 'available';
                
                // Validate inputs
                if (empty($name) || empty($breed) || empty($description)) {
                    throw new Exception('All fields are required');
                }
                
                if ($age <= 0 || $price < 0) {
                    throw new Exception('Age and price must be positive values');
                }
                
                // Validate category exists
                $stmt = $conn->prepare("SELECT id FROM categories WHERE id = ?");
                if (!$stmt) {
                    throw new Exception('Database query preparation failed. Please try again.');
                }
                $stmt->execute([$category_id]);
                if ($stmt->rowCount() === 0) {
                    throw new Exception('Invalid category selected');
                }
                
                // Validate user exists
                $stmt = $conn->prepare("SELECT id FROM users WHERE id = ?");
                if (!$stmt) {
                    throw new Exception('Database query preparation failed. Please try again.');
                }
                $stmt->execute([$_SESSION['user']['id']]);
                if ($stmt->rowCount() === 0) {
                    throw new Exception('Invalid user account');
                }
                
                // Start transaction for atomic operations
                $conn->beginTransaction();
                
                try {
                    // Insert pet
                    $stmt = $conn->prepare("INSERT INTO pets (name, breed, age, category_id, price, description, status, user_id) VALUES (?, ?, ?, ?, ?, ?, ?, ?)");
                    if (!$stmt) {
                        throw new Exception('Database query preparation failed. Please try again.');
                    }
                    
                    if (!$stmt->execute([$name, $breed, $age, $category_id, $price, $description, $status, $_SESSION['user']['id']])) {
                        throw new Exception('Failed to add pet: ' . implode(", ", $stmt->errorInfo()));
                    }
                    $pet_id = $conn->lastInsertId();
                    
                    // Handle image upload - store in pet_images table
                    if (isset($_FILES['image']) && $_FILES['image']['error'] === UPLOAD_ERR_OK) {
                        $image_path = uploadPetImage($_FILES['image'], $pet_id);
                        if ($image_path) {
                            // Insert into pet_images table
                            $stmt = $conn->prepare("INSERT INTO pet_images (pet_id, image_path, is_primary) VALUES (?, ?, 1)");
                            if (!$stmt) {
                                throw new Exception('Database query preparation failed. Please try again.');
                            }
                            $stmt->execute([$pet_id, $image_path]);
                        }
                    }
                    
                    // Commit transaction
                    $conn->commit();
                    
                    $response = [
                        'success' => true,
                        'message' => 'Pet added successfully!',
                        'reload' => true
                    ];
                    
                } catch (Exception $e) {
                    // Rollback transaction on error
                    $conn->rollBack();
                    throw $e;
                }
                break;
                
            case 'edit':
                $id = $_POST['id'];
                $name = trim($_POST['name']);
                $breed = trim($_POST['breed']);
                $age = (float)$_POST['age'];
                $category_id = (int)$_POST['category_id'];
                $price = (float)$_POST['price'];
                $description = trim($_POST['description']);
                $status = $_POST['status'] ?? 'available';
                
                // Validate inputs
                if (empty($name) || empty($breed) || empty($description)) {
                    throw new Exception('All fields are required');
                }
                
                if ($age <= 0 || $price < 0) {
                    throw new Exception('Age and price must be positive values');
                }
                
                // Update pet
                $stmt = $conn->prepare("UPDATE pets SET name = ?, breed = ?, age = ?, category_id = ?, price = ?, description = ?, status = ? WHERE id = ?");
                $stmt->execute([$name, $breed, $age, $category_id, $price, $description, $status, $id]);
                
                // Handle image upload - store in pet_images table
                if (isset($_FILES['image']) && $_FILES['image']['error'] === UPLOAD_ERR_OK) {
                    $image_path = uploadPetImage($_FILES['image'], $id);
                    if ($image_path) {
                        // Check if image already exists for this pet
                        $stmt = $conn->prepare("SELECT id FROM pet_images WHERE pet_id = ? AND is_primary = 1");
                        $stmt->execute([$id]);
                        
                        if ($stmt->rowCount() > 0) {
                            // Update existing image
                            $stmt = $conn->prepare("UPDATE pet_images SET image_path = ? WHERE pet_id = ? AND is_primary = 1");
                            $stmt->execute([$image_path, $id]);
                        } else {
                            // Insert new image
                            $stmt = $conn->prepare("INSERT INTO pet_images (pet_id, image_path, is_primary) VALUES (?, ?, 1)");
                            $stmt->execute([$id, $image_path]);
                        }
                    }
                }
                
                $response = [
                    'success' => true,
                    'message' => 'Pet updated successfully!',
                    'reload' => true
                ];
                break;
                
            case 'delete':
                $id = $_POST['id'];
                
                // Delete pet images if they exist in pet_images table
                $stmt = $conn->prepare("SELECT image_path FROM pet_images WHERE pet_id = ?");
                $stmt->execute([$id]);
                $images = $stmt->fetchAll();
                
                foreach ($images as $image) {
                    if ($image['image_path'] && file_exists($_SERVER['DOCUMENT_ROOT'] . $image['image_path'])) {
                        unlink($_SERVER['DOCUMENT_ROOT'] . $image['image_path']);
                    }
                }
                
                // Delete from pet_images table
                $stmt = $conn->prepare("DELETE FROM pet_images WHERE pet_id = ?");
                $stmt->execute([$id]);
                
                // Delete from pets table
                $stmt = $conn->prepare("DELETE FROM pets WHERE id = ?");
                $stmt->execute([$id]);
                
                $response = [
                    'success' => true,
                    'message' => 'Pet deleted successfully!',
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

// Helper function to upload pet image
function uploadPetImage($file, $pet_id) {
    // Use relative path from the root of your website
    $upload_dir = $_SERVER['DOCUMENT_ROOT'] . '/pet/uploads/pets/';
    
    // Ensure upload directory exists with proper permissions
    if (!is_dir($upload_dir)) {
        if (!mkdir($upload_dir, 0755, true)) {
            throw new Exception('Failed to create upload directory');
        }
        
        // Create .htaccess for security
        $htaccess_content = "Order deny,allow\nDeny from all\n";
        file_put_contents($upload_dir . '.htaccess', $htaccess_content);
    }
    
    $allowed_types = ['image/jpeg', 'image/png', 'image/gif', 'image/webp'];
    $max_size = 5 * 1024 * 1024; // 5MB
    
    // Check file upload error
    if ($file['error'] !== UPLOAD_ERR_OK) {
        throw new Exception('File upload error: ' . $file['error']);
    }
    
    if ($file['size'] > $max_size) {
        throw new Exception('Image size must be less than 5MB');
    }
    
    $finfo = finfo_open(FILEINFO_MIME_TYPE);
    $mime_type = finfo_file($finfo, $file['tmp_name']);
    finfo_close($finfo);
    
    if (!in_array($mime_type, $allowed_types)) {
        throw new Exception('Only JPEG, PNG, GIF, and WebP images are allowed');
    }
    
    $extension = pathinfo($file['name'], PATHINFO_EXTENSION);
    $filename = 'pet_' . $pet_id . '_' . time() . '.' . $extension;
    $filepath = $upload_dir . $filename;
    
    if (move_uploaded_file($file['tmp_name'], $filepath)) {
        // Return the relative path for database storage
        return '/pet/uploads/pets/' . $filename;
    }
    
    throw new Exception('Failed to move uploaded file. Check directory permissions.');
}

// Get all pets with category information
$pets = $conn->query("
    SELECT p.*, c.name as category_name, c.icon as category_icon 
    FROM pets p 
    LEFT JOIN categories c ON p.category_id = c.id 
    ORDER BY p.created_at DESC
")->fetchAll();

// Get all categories
$categories = $conn->query("SELECT * FROM categories ORDER BY name")->fetchAll();

// Check if we're in add/edit mode
$action = $_GET['action'] ?? '';
$editPet = null;

if (isset($_GET['id'])) {
    $stmt = $conn->prepare("
        SELECT p.*, c.name as category_name, c.icon as category_icon 
        FROM pets p 
        LEFT JOIN categories c ON p.category_id = c.id 
        WHERE p.id = ?
    ");
    $stmt->execute([$_GET['id']]);
    $editPet = $stmt->fetch();
    
    // Get pet image if it exists in pet_images table
    if ($editPet) {
        $stmt = $conn->prepare("SELECT image_path FROM pet_images WHERE pet_id = ? AND is_primary = 1");
        $stmt->execute([$editPet['id']]);
        $image = $stmt->fetch();
        $editPet['image_path'] = $image['image_path'] ?? null;
    }
}

// Get primary images for all pets to display in the table
$petImages = [];
$stmt = $conn->prepare("SELECT pet_id, image_path FROM pet_images WHERE is_primary = 1");
$stmt->execute();
$images = $stmt->fetchAll();
foreach ($images as $image) {
    $petImages[$image['pet_id']] = $image['image_path'];
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Pet Management - Pet Adoption Paradise</title>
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
                <span>Pet Management</span>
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
                <a href="pets.php" class="nav-item active">
                    <i class="fas fa-paw"></i>
                    Pets
                </a>
                <a href="donations.php" class="nav-item">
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
                <h1>Pet Management</h1>
                <a href="pets.php?action=add" class="btn btn-primary">
                    <i class="fas fa-plus"></i>
                    Add New Pet
                </a>
            </div>

            <?php if ($action === 'add' || $action === 'edit'): ?>
                <!-- Add/Edit Pet Form -->
                <div class="form-container">
                    <h2><?php echo $action === 'add' ? 'Add New Pet' : 'Edit Pet'; ?></h2>
                    
                    <form method="POST" enctype="multipart/form-data" id="petForm">
                        <input type="hidden" name="action" value="<?php echo $action; ?>">
                        <?php if ($action === 'edit' && $editPet): ?>
                            <input type="hidden" name="id" value="<?php echo $editPet['id']; ?>">
                        <?php endif; ?>
                        
                        <div class="form-row">
                            <div class="form-group">
                                <label class="form-label">Pet Name</label>
                                <input type="text" name="name" class="form-input" 
                                       value="<?php echo $editPet['name'] ?? ''; ?>" required>
                            </div>
                            
                            <div class="form-group">
                                <label class="form-label">Breed</label>
                                <input type="text" name="breed" class="form-input" 
                                       value="<?php echo $editPet['breed'] ?? ''; ?>" required>
                            </div>
                        </div>
                        
                        <div class="form-row">
                            <div class="form-group">
                                <label class="form-label">Age (years)</label>
                                <input type="number" name="age" class="form-input" step="0.1" min="0"
                                       value="<?php echo $editPet['age'] ?? ''; ?>" required>
                            </div>
                            
                            <div class="form-group">
                                <label class="form-label">Price ($)</label>
                                <input type="number" name="price" class="form-input" step="0.01" min="0"
                                       value="<?php echo $editPet['price'] ?? ''; ?>" required>
                            </div>
                        </div>
                        
                        <div class="form-group">
                            <label class="form-label">Category</label>
                            <select name="category_id" class="form-select" required>
                                <option value="">Select Category</option>
                                <?php foreach ($categories as $category): ?>
                                    <option value="<?php echo $category['id']; ?>" 
                                            <?php echo ($editPet['category_id'] ?? '') == $category['id'] ? 'selected' : ''; ?>>
                                        <?php echo $category['icon'] . ' ' . htmlspecialchars($category['name']); ?>
                                    </option>
                                <?php endforeach; ?>
                                </select>
                        </div>
                        
                        <div class="form-group">
                            <label class="form-label">Status</label>
                            <select name="status" class="form-select" required>
                                <option value="available" <?php echo ($editPet['status'] ?? 'available') === 'available' ? 'selected' : ''; ?>>Available</option>
                                <option value="sold" <?php echo ($editPet['status'] ?? '') === 'sold' ? 'selected' : ''; ?>>Sold</option>
                                <option value="pending" <?php echo ($editPet['status'] ?? '') === 'pending' ? 'selected' : ''; ?>>Pending</option>
                            </select>
                        </div>
                        
                        <div class="form-group">
                            <label class="form-label">Description</label>
                            <textarea name="description" class="form-textarea" rows="4" required><?php echo $editPet['description'] ?? ''; ?></textarea>
                        </div>
                        
                        <div class="form-group">
                            <label class="form-label">Pet Image</label>
                            <input type="file" name="image" accept="image/*" class="form-input" id="imageInput">
                            <?php if ($action === 'edit' && $editPet && $editPet['image_path']): ?>
                                <div style="margin-top: 1rem;">
                                    <img id="imagePreview" src="..<?php echo $editPet['image_path']; ?>" alt="Current image" style="max-width: 200px; max-height: 200px; border-radius: 8px;">
                                </div>
                            <?php else: ?>
                                <div style="margin-top: 1rem;">
                                    <img id="imagePreview" src="" alt="Image preview" style="max-width: 200px; max-height: 200px; border-radius: 8px; display: none;">
                                </div>
                            <?php endif; ?>
                        </div>
                        
                        <div class="form-actions">
                            <button type="submit" class="btn btn-primary">
                                <i class="fas fa-save"></i>
                                <?php echo $action === 'add' ? 'Add Pet' : 'Update Pet'; ?>
                            </button>
                            <a href="pets.php" class="btn">Cancel</a>
                        </div>
                    </form>
                </div>
            <?php else: ?>
                <!-- Pets Table -->
                <div class="table-container">
                    <div class="table-header">
                        <h2>All Pets (<?php echo count($pets); ?>)</h2>
                        <div class="table-actions">
                            <input type="text" class="form-input search-input" placeholder="Search pets..." style="max-width: 300px;">
                        </div>
                    </div>
                    
                    <table class="data-table">
                        <thead>
                            <tr>
                                <th>Image</th>
                                <th>Name</th>
                                <th>Breed</th>
                                <th>Category</th>
                                <th>Age</th>
                                <th>Price</th>
                                <th>Status</th>
                                <th>Created</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($pets as $pet): ?>
                                <tr>
                                    <td>
                                        <?php if (isset($petImages[$pet['id']]) && $petImages[$pet['id']]): ?>
                                            <img src="..<?php echo $petImages[$pet['id']]; ?>" alt="<?php echo htmlspecialchars($pet['name']); ?>" style="width: 50px; height: 50px; object-fit: cover; border-radius: 4px;">
                                        <?php else: ?>
                                            <div style="width: 50px; height: 50px; background: #f0f0f0; border-radius: 4px; display: flex; align-items: center; justify-content: center;">
                                                <?php echo $pet['category_icon'] ?? '🐾'; ?>
                                            </div>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <strong><?php echo htmlspecialchars($pet['name']); ?></strong>
                                    </td>
                                    <td><?php echo htmlspecialchars($pet['breed']); ?></td>
                                    <td>
                                        <span class="category-badge">
                                            <?php echo $pet['category_icon'] ?? '🐾'; ?> 
                                            <?php echo htmlspecialchars($pet['category_name'] ?? 'Unknown'); ?>
                                        </span>
                                    </td>
                                    <td><?php echo $pet['age']; ?> yrs</td>
                                    <td>$<?php echo number_format($pet['price'], 2); ?></td>
                                    <td>
                                        <span class="status-badge <?php echo $pet['status']; ?>">
                                            <?php echo ucfirst($pet['status']); ?>
                                        </span>
                                    </td>
                                    <td><?php echo date('M j, Y', strtotime($pet['created_at'])); ?></td>
                                    <td>
                                        <div class="table-actions">
                                            <a href="pets.php?action=edit&id=<?php echo $pet['id']; ?>" class="action-icon edit-icon">
                                                <i class="fas fa-edit"></i>
                                            </a>
                                            <span class="action-icon delete-icon" 
                                                  data-id="<?php echo $pet['id']; ?>" 
                                                  data-type="pet" 
                                                  data-name="<?php echo htmlspecialchars($pet['name']); ?>">
                                                <i class="fas fa-trash"></i>
                                            </span>
                                        </div>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>
        </main>
    </div>

    <script src="admin.js"></script>
    <script>
        // Image preview functionality
        document.getElementById('imageInput')?.addEventListener('change', function() {
            const preview = document.getElementById('imagePreview');
            const file = this.files[0];
            
            if (file) {
                const reader = new FileReader();
                reader.onload = function(e) {
                    preview.src = e.target.result;
                    preview.style.display = 'block';
                };
                reader.readAsDataURL(file);
            }
        });

        // Handle form submission with AJAX
        document.getElementById('petForm')?.addEventListener('submit', async function(e) {
            e.preventDefault();
            
            const formData = new FormData(this);
            const submitBtn = this.querySelector('button[type="submit"]');
            const originalText = submitBtn.innerHTML;
            
            try {
                // Show loading state
                submitBtn.innerHTML = '<span class="loading-spinner"></span> Processing...';
                submitBtn.disabled = true;
                
                const response = await fetch('pets.php', {
                    method: 'POST',
                    body: formData
                });
                
                const result = await response.json();
                
                if (result.success) {
                    alert(result.message || 'Operation completed successfully!');
                    if (result.reload) {
                        window.location.reload();
                    }
                } else {
                    alert(result.message || 'Operation failed!');
                }
            } catch (error) {
                console.error('Error:', error);
                alert('An unexpected error occurred. Please try again.');
            } finally {
                submitBtn.innerHTML = originalText;
                submitBtn.disabled = false;
            }
        });
    </script>
    <style>
        .form-row {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 1rem;
        }
        
        .status-badge {
            padding: 0.25rem 0.75rem;
            border-radius: 20px;
            font-size: 0.8rem;
            font-weight: 500;
        }
        
        .status-badge.available {
            background: #e8f5e8;
            color: #2e7d32;
        }
        
        .status-badge.sold {
            background: #ffebee;
            color: #c62828;
        }
        
        .status-badge.pending {
            background: #fff3e0;
            color: #ef6c00;
        }
        
        .category-badge {
            padding: 0.25rem 0.5rem;
            border-radius: 4px;
            background: #f0f0f0;
            font-size: 0.8rem;
        }
        
        .page-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 2rem;
        }
        
        .form-container {
            background: white;
            padding: 2rem;
            border-radius: 10px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
            max-width: 800px;
            margin: 0 auto;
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
        }
    </style>
</body>
</html>
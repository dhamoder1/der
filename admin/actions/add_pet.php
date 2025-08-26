<?php
require_once '../auth.php';
require_once '../../db.php';
require_once '../../config.php';
requireAdmin();

header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['success' => false, 'message' => 'Method not allowed']);
    exit;
}

try {
    // Check database connection first
    if (!$conn) {
        throw new Exception('Database connection failed. Please try again later.');
    }
    
    // Get form data
    $name = trim($_POST['name'] ?? '');
    $breed = trim($_POST['breed'] ?? '');
    $age = (float)($_POST['age'] ?? 0);
    $category_id = (int)($_POST['category_id'] ?? 0);
    $price = (float)($_POST['price'] ?? 0);
    $description = trim($_POST['description'] ?? '');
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
        
        echo json_encode([
            'success' => true,
            'message' => 'Pet added successfully!',
            'pet_id' => $pet_id
        ]);
        
    } catch (Exception $e) {
        // Rollback transaction on error
        $conn->rollBack();
        throw $e;
    }
    
} catch (Exception $e) {
    echo json_encode([
        'success' => false,
        'message' => $e->getMessage()
    ]);
}

// Helper function to upload pet image
function uploadPetImage($file, $pet_id) {
    $upload_dir = __DIR__ . '/../../uploads/pets/';
    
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
        return $filepath;
    }
    
    throw new Exception('Failed to move uploaded file. Check directory permissions.');
}
?>

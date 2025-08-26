<?php
// sell_pet.php - Handles user pet selling form submissions
require_once __DIR__ . '/config.php';
require_once __DIR__ . '/db.php';

header('Content-Type: application/json');

// Check if session is already started
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['success' => false, 'message' => 'Method Not Allowed']);
    exit;
}

// Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    echo json_encode(['success' => false, 'message' => 'Please login to list your pet']);
    exit;
}

try {
    // Get form data
    $name = trim($_POST['pet_name'] ?? '');
    $breed = trim($_POST['breed'] ?? '');
    $age = (float)($_POST['age'] ?? 0);
    $category_id = (int)($_POST['category_id'] ?? 0);
    $price = (float)($_POST['price'] ?? 0);
    $description = trim($_POST['description'] ?? '');
    $user_id = $_SESSION['user_id'];

    // Validate inputs
    if (empty($name) || empty($breed) || empty($description)) {
        throw new Exception('All fields are required');
    }

    if ($age <= 0 || $price < 0) {
        throw new Exception('Age and price must be positive values');
    }

    if ($category_id <= 0) {
        throw new Exception('Please select a valid category');
    }

    // Validate category exists
    $stmt = $conn->prepare("SELECT id FROM categories WHERE id = ?");
    $stmt->execute([$category_id]);
    if ($stmt->rowCount() === 0) {
        throw new Exception('Invalid category selected');
    }

    // Validate user exists
    $stmt = $conn->prepare("SELECT id FROM users WHERE id = ?");
    $stmt->execute([$user_id]);
    if ($stmt->rowCount() === 0) {
        throw new Exception('Invalid user account');
    }

    // Insert pet without image column
    $stmt = $conn->prepare("INSERT INTO pets (name, breed, age, category_id, price, description, status, user_id) VALUES (?, ?, ?, ?, ?, ?, 'available', ?)");
    $stmt->execute([$name, $breed, $age, $category_id, $price, $description, $user_id]);
    $pet_id = $conn->lastInsertId();
    
    // Handle image upload if provided - store in pet_images table
    if (isset($_FILES['pet_photo']) && $_FILES['pet_photo']['error'] === UPLOAD_ERR_OK) {
        $image_path = uploadPetImage($_FILES['pet_photo'], $pet_id);
        if ($image_path) {
            // Insert into pet_images table
            $stmt = $conn->prepare("INSERT INTO pet_images (pet_id, image_path, is_primary) VALUES (?, ?, 1)");
            $stmt->execute([$pet_id, $image_path]);
        }
    }

    echo json_encode([
        'success' => true,
        'message' => 'Pet listed successfully! It will be available for adoption once approved.',
        'pet_id' => $pet_id
    ]);

} catch (Exception $e) {
    error_log("Sell pet error: " . $e->getMessage());
    echo json_encode([
        'success' => false,
        'message' => $e->getMessage()
    ]);
}

// Helper function to upload pet image
function uploadPetImage($file, $pet_id) {
    $upload_dir = __DIR__ . '/uploads/pets/';
    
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

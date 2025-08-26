<?php
require_once '../auth.php';
require_once '../../db.php';
requireAdmin();

header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['success' => false, 'message' => 'Method not allowed']);
    exit;
}

$data = json_decode(file_get_contents('php://input'), true);
$id = $data['id'] ?? null;

if (!$id) {
    echo json_encode(['success' => false, 'message' => 'Pet ID is required']);
    exit;
}

try {
    // Get pet images from pet_images table before deletion
    $stmt = $conn->prepare("SELECT image_path FROM pet_images WHERE pet_id = ?");
    $stmt->execute([$id]);
    $images = $stmt->fetchAll();
    
    // Delete the image files if they exist
    foreach ($images as $image) {
        if ($image['image_path'] && file_exists($image['image_path'])) {
            unlink($image['image_path']);
        }
    }
    
    // Delete from pet_images table first (due to foreign key constraints)
    $stmt = $conn->prepare("DELETE FROM pet_images WHERE pet_id = ?");
    $stmt->execute([$id]);
    
    // Delete the pet record
    $stmt = $conn->prepare("DELETE FROM pets WHERE id = ?");
    $stmt->execute([$id]);
    
    echo json_encode(['success' => true, 'message' => 'Pet deleted successfully']);
} catch (Exception $e) {
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
}
?>

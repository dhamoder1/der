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
            case 'add':
                $name = trim($_POST['name']);
                $email = trim($_POST['email']);
                $password = $_POST['password'];
                $role = $_POST['role'] ?? 'user';
                $address = trim($_POST['address'] ?? '');
                
                // Validate inputs
                if (empty($name) || empty($email) || empty($password)) {
                    throw new Exception('All fields are required');
                }
                
                if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
                    throw new Exception('Invalid email format');
                }
                
                // Check if email exists
                $stmt = $conn->prepare("SELECT id FROM users WHERE email = ?");
                $stmt->execute([$email]);
                if ($stmt->fetch()) {
                    throw new Exception('Email already exists');
                }
                
                // Hash password
                $hashedPassword = password_hash($password, PASSWORD_DEFAULT);
                
                // Insert user
                $stmt = $conn->prepare("INSERT INTO users (name, email, password, role, address) VALUES (?, ?, ?, ?, ?)");
                $stmt->execute([$name, $email, $hashedPassword, $role, $address]);
                
                $response = [
                    'success' => true,
                    'message' => 'User added successfully!',
                    'reload' => true
                ];
                break;
                
            case 'edit':
                $id = $_POST['id'];
                $name = trim($_POST['name']);
                $email = trim($_POST['email']);
                $role = $_POST['role'] ?? 'user';
                $address = trim($_POST['address'] ?? '');
                
                // Validate inputs
                if (empty($name) || empty($email)) {
                    throw new Exception('Name and email are required');
                }
                
                if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
                    throw new Exception('Invalid email format');
                }
                
                // Check if email exists for other users
                $stmt = $conn->prepare("SELECT id FROM users WHERE email = ? AND id != ?");
                $stmt->execute([$email, $id]);
                if ($stmt->fetch()) {
                    throw new Exception('Email already exists for another user');
                }
                
                // Update user
                $stmt = $conn->prepare("UPDATE users SET name = ?, email = ?, role = ?, address = ? WHERE id = ?");
                $stmt->execute([$name, $email, $role, $address, $id]);
                
                $response = [
                    'success' => true,
                    'message' => 'User updated successfully!',
                    'reload' => true
                ];
                break;
                
            case 'delete':
                $id = $_POST['id'];
                
                // Prevent self-deletion
                if ($id == $_SESSION['user']['id']) {
                    throw new Exception('Cannot delete your own account');
                }
                
                $stmt = $conn->prepare("DELETE FROM users WHERE id = ?");
                $stmt->execute([$id]);
                
                $response = [
                    'success' => true,
                    'message' => 'User deleted successfully!',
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

// Get all users
$users = $conn->query("SELECT * FROM users ORDER BY created_at DESC")->fetchAll();

// Check if we're in add/edit mode
$action = $_GET['action'] ?? '';
$editUser = null;

if (isset($_GET['id'])) {
    $stmt = $conn->prepare("SELECT * FROM users WHERE id = ?");
    $stmt->execute([$_GET['id']]);
    $editUser = $stmt->fetch();
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>User Management - Pet Adoption Paradise</title>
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
                <span>User Management</span>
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
                <a href="users.php" class="nav-item active">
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
                <h1>User Management</h1>
                <a href="users.php?action=add" class="btn btn-primary">
                    <i class="fas fa-user-plus"></i>
                    Add New User
                </a>
            </div>

            <?php if ($action === 'add' || $action === 'edit'): ?>
                <!-- Add/Edit User Form -->
                <div class="form-container">
                    <h2><?php echo $action === 'add' ? 'Add New User' : 'Edit User'; ?></h2>
                    
                    <form method="POST" data-ajax>
                        <input type="hidden" name="action" value="<?php echo $action; ?>">
                        <?php if ($action === 'edit' && $editUser): ?>
                            <input type="hidden" name="id" value="<?php echo $editUser['id']; ?>">
                        <?php endif; ?>
                        
                        <div class="form-group">
                            <label class="form-label">Full Name</label>
                            <input type="text" name="name" class="form-input" 
                                   value="<?php echo $editUser['name'] ?? ''; ?>" required>
                        </div>
                        
                        <div class="form-group">
                            <label class="form-label">Email Address</label>
                            <input type="email" name="email" class="form-input" 
                                   value="<?php echo $editUser['email'] ?? ''; ?>" required>
                        </div>
                        
                        <?php if ($action === 'add'): ?>
                            <div class="form-group">
                                <label class="form-label">Password</label>
                                <input type="password" name="password" class="form-input" required>
                            </div>
                        <?php endif; ?>
                        
                        <div class="form-group">
                            <label class="form-label">Role</label>
                            <select name="role" class="form-select" required>
                                <option value="user" <?php echo ($editUser['role'] ?? 'user') === 'user' ? 'selected' : ''; ?>>User</option>
                                <option value="admin" <?php echo ($editUser['role'] ?? '') === 'admin' ? 'selected' : ''; ?>>Admin</option>
                            </select>
                        </div>
                        
                        <div class="form-group">
                            <label class="form-label">Address (Optional)</label>
                            <textarea name="address" class="form-textarea" rows="3"><?php echo $editUser['address'] ?? ''; ?></textarea>
                        </div>
                        
                        <div class="form-actions">
                            <button type="submit" class="btn btn-primary">
                                <i class="fas fa-save"></i>
                                <?php echo $action === 'add' ? 'Add User' : 'Update User'; ?>
                            </button>
                            <a href="users.php" class="btn">Cancel</a>
                        </div>
                    </form>
                </div>
            <?php else: ?>
                <!-- Users Table -->
                <div class="table-container">
                    <div class="table-header">
                        <h2>All Users (<?php echo count($users); ?>)</h2>
                        <div class="table-actions">
                            <input type="text" class="form-input search-input" placeholder="Search users..." style="max-width: 300px;">
                        </div>
                    </div>
                    
                    <table class="data-table">
                        <thead>
                            <tr>
                                <th>ID</th>
                                <th>Name</th>
                                <th>Email</th>
                                <th>Role</th>
                                <th>Address</th>
                                <th>Created</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($users as $user): ?>
                                <tr>
                                    <td><?php echo $user['id']; ?></td>
                                    <td>
                                        <strong><?php echo htmlspecialchars($user['name']); ?></strong>
                                    </td>
                                    <td><?php echo htmlspecialchars($user['email']); ?></td>
                                    <td>
                                        <span class="role-badge <?php echo $user['role']; ?>">
                                            <?php echo ucfirst($user['role']); ?>
                                        </span>
                                    </td>
                                    <td><?php echo htmlspecialchars($user['address'] ?? 'N/A'); ?></td>
                                    <td><?php echo date('M j, Y', strtotime($user['created_at'])); ?></td>
                                    <td>
                                        <div class="table-actions">
                                            <a href="users.php?action=edit&id=<?php echo $user['id']; ?>" class="action-icon edit-icon">
                                                <i class="fas fa-edit"></i>
                                            </a>
                                            <?php if ($user['id'] != $_SESSION['user']['id']): ?>
                                                <span class="action-icon delete-icon" 
                                                      data-id="<?php echo $user['id']; ?>" 
                                                      data-type="user" 
                                                      data-name="<?php echo htmlspecialchars($user['name']); ?>">
                                                    <i class="fas fa-trash"></i>
                                                </span>
                                            <?php endif; ?>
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
    <style>
        .role-badge {
            padding: 0.25rem 0.75rem;
            border-radius: 20px;
            font-size: 0.8rem;
            font-weight: 500;
        }
        
        .role-badge.admin {
            background: #e3f2fd;
            color: #1976d2;
        }
        
        .role-badge.user {
            background: #f3e5f5;
            color: #7b1fa2;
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
            max-width: 600px;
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
    </style>
</body>
</html>

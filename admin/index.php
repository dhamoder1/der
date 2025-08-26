<?php
require_once 'auth.php';
require_once '../db.php';
requireAdmin();

// Get statistics for dashboard
$stats = [
    'total_users' => $conn->query("SELECT COUNT(*) as count FROM users")->fetch()['count'],
    'total_pets' => $conn->query("SELECT COUNT(*) as count FROM pets")->fetch()['count'],
    'available_pets' => $conn->query("SELECT COUNT(*) as count FROM pets WHERE status = 'available'")->fetch()['count'],
    'total_donations' => $conn->query("SELECT COUNT(*) as count FROM donations")->fetch()['count'],
    'total_revenue' => $conn->query("SELECT COALESCE(SUM(amount), 0) as total FROM donations")->fetch()['total'],
    'recent_users' => $conn->query("SELECT * FROM users ORDER BY created_at DESC LIMIT 5")->fetchAll(),
    'recent_pets' => $conn->query("SELECT p.*, c.name as category_name FROM pets p LEFT JOIN categories c ON p.category_id = c.id ORDER BY p.created_at DESC LIMIT 5")->fetchAll()
];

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
    <title>Admin Dashboard - Pet Adoption Paradise</title>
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
                <span>Admin Dashboard</span>
            </div>
            <div class="admin-user">
                <span>Welcome, <?php echo htmlspecialchars($_SESSION['user']['name']); ?></span>
                <a href="logout.php" class="logout-btn">Logout</a>
            </div>
        </div>
    </header>

    <!-- Admin Sidebar -->
    <div class="admin-container">
        <aside class="admin-sidebar">
            <nav class="sidebar-nav">
                <a href="index.php" class="nav-item active">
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
                <a href="settings.php" class="nav-item">
                    <i class="fas fa-cog"></i>
                    Settings
                </a>
            </nav>
        </aside>

        <!-- Main Content -->
        <main class="admin-main">
            <!-- Dashboard Stats -->
            <div class="dashboard-stats">
                <div class="stat-card">
                    <div class="stat-icon">
                        <i class="fas fa-users"></i>
                    </div>
                    <div class="stat-info">
                        <h3><?php echo $stats['total_users']; ?></h3>
                        <p>Total Users</p>
                    </div>
                </div>

                <div class="stat-card">
                    <div class="stat-icon">
                        <i class="fas fa-paw"></i>
                    </div>
                    <div class="stat-info">
                        <h3><?php echo $stats['total_pets']; ?></h3>
                        <p>Total Pets</p>
                    </div>
                </div>

                <div class="stat-card">
                    <div class="stat-icon">
                        <i class="fas fa-home"></i>
                    </div>
                    <div class="stat-info">
                        <h3><?php echo $stats['available_pets']; ?></h3>
                        <p>Available Pets</p>
                    </div>
                </div>

                <div class="stat-card">
                    <div class="stat-icon">
                        <i class="fas fa-donate"></i>
                    </div>
                    <div class="stat-info">
                        <h3>$<?php echo number_format($stats['total_revenue'], 2); ?></h3>
                        <p>Total Revenue</p>
                    </div>
                </div>
            </div>

            <!-- Quick Actions -->
            <div class="quick-actions">
                <h2>Quick Actions</h2>
                <div class="action-buttons">
                    <a href="users.php?action=add" class="action-btn">
                        <i class="fas fa-user-plus"></i>
                        Add User
                    </a>
                    <a href="pets.php?action=add" class="action-btn">
                        <i class="fas fa-plus"></i>
                        Add Pet
                    </a>
                    <a href="settings.php" class="action-btn">
                        <i class="fas fa-cog"></i>
                        Update Settings
                    </a>
                    <a href="../index.php" class="action-btn" target="_blank">
                        <i class="fas fa-eye"></i>
                        View Site
                    </a>
                </div>
            </div>

            <!-- Recent Activity -->
            <div class="recent-activity">
                <div class="recent-users">
                    <h3>Recent Users</h3>
                    <div class="activity-list">
                        <?php foreach ($stats['recent_users'] as $user): ?>
                            <div class="activity-item">
                                <div class="activity-icon">
                                    <i class="fas fa-user"></i>
                                </div>
                                <div class="activity-info">
                                    <p><strong><?php echo htmlspecialchars($user['name']); ?></strong></p>
                                    <small><?php echo htmlspecialchars($user['email']); ?></small>
                                    <small>Role: <?php echo htmlspecialchars($user['role']); ?></small>
                                </div>
                                <div class="activity-time">
                                    <?php echo date('M j, Y', strtotime($user['created_at'])); ?>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                </div>

                <div class="recent-pets">
                    <h3>Recent Pets</h3>
                    <div class="activity-list">
                        <?php foreach ($stats['recent_pets'] as $pet): ?>
                            <div class="activity-item">
                                <div class="activity-icon">
                                    <i class="fas fa-paw"></i>
                                </div>
                                <div class="activity-info">
                                    <p><strong><?php echo htmlspecialchars($pet['name']); ?></strong></p>
                                    <small>Breed: <?php echo htmlspecialchars($pet['breed']); ?></small>
                                    <small>Status: <?php echo htmlspecialchars($pet['status']); ?></small>
                                </div>
                                <div class="activity-time">
                                    $<?php echo number_format($pet['price'], 2); ?>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                </div>
            </div>
        </main>
    </div>

    <script src="admin.js"></script>
</body>
</html>

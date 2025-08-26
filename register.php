<?php
include 'db.php';

$errors = [];

// Fetch current admin count BEFORE processing the form
$stmt = $conn->query("SELECT COUNT(*) FROM users WHERE role = 'admin'");
$adminCount = $stmt->fetchColumn();

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $name     = trim($_POST['name']);
    $email    = trim($_POST['email']);
    $password = $_POST['password'];
    $role     = $_POST['role'];

    if (!$name || !$email || !$password || !$role) {
        $errors[] = "All fields are required.";
    }

    if ($role === 'admin' && $adminCount >= 2) {
        $errors[] = "Only 2 admins can be registered.";
    }

    $stmt = $conn->prepare("SELECT * FROM users WHERE email = ?");
    $stmt->execute([$email]);
    if ($stmt->rowCount() > 0) {
        $errors[] = "Email already registered.";
    }

    if (empty($errors)) {
        $hashedPassword = password_hash($password, PASSWORD_BCRYPT);
        $stmt = $conn->prepare("INSERT INTO users (name, email, password, role) VALUES (?, ?, ?, ?)");
        $stmt->execute([$name, $email, $hashedPassword, $role]);
        header("Location: login.php");
        exit();
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Register - Pet Adoption Paradise</title>
    <link rel="stylesheet" href="files/login-register-3d.css">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <style>
        body {
            font-family: 'Poppins', sans-serif;
        }
    </style>
</head>
<body>
    <!-- Pet decorative elements -->
    <div class="pet-paw">🐾</div>
    <div class="pet-paw">🐾</div>
    <div class="pet-paw">🐾</div>
    <div class="pet-paw">🐾</div>
    <div class="pet-paw">🐾</div>
    
    <!-- Pet silhouettes -->
    <div class="pet-silhouette cat">🐱</div>
    <div class="pet-silhouette dog">🐶</div>
    
    <!-- Floating pet icons -->
    <div class="floating-pet">🐕</div>
    <div class="floating-pet">🐈</div>
    <div class="floating-pet">🐇</div>

    <div class="auth-container-3d">
        <div class="auth-header-3d">
            <div class="logo-3d">
                <span class="logo-icon">🐾</span>
                <h2>Join Our Pet Paradise</h2>
            </div>
            <p>Create your account to start your pet adoption journey</p>
        </div>

        <?php if (!empty($errors)): ?>
            <div class="error-3d">
                <div class="error-icon">⚠️</div>
                <div>
                    <?php foreach($errors as $e): ?>
                        <p><?php echo htmlspecialchars($e); ?></p>
                    <?php endforeach; ?>
                </div>
            </div>
        <?php endif; ?>

        <form method="POST" class="auth-form-3d">
            <div class="form-group-3d">
                <label for="name">
                    <span class="input-icon">👤</span>
                    Full Name
                </label>
                <input type="text" id="name" name="name" class="form-control-3d" placeholder="Enter your full name" required
				 pattern="[A-Za-z\s]+"  oninput="this.value = this.value.replace(/[^A-Za-z\s]/g, '')">
            </div>

            <div class="form-group-3d">
                <label for="email">
                    <span class="input-icon">📧</span>
                    Email Address
                </label>
                <input type="email" id="email" name="email" class="form-control-3d" placeholder="pawfect@example.com" required>
            </div>

            <div class="form-group-3d">
                <label for="password">
                    <span class="input-icon">🔒</span>
                    Password
                </label>
                <input type="password" id="password" name="password" class="form-control-3d" placeholder="••••••••" required>
                <div class="password-toggle" onclick="togglePassword()">
                    <span class="toggle-icon">👁️</span>
                </div>
            </div>

            <div class="form-group-3d">
                <label for="role">
                    <span class="input-icon">🎭</span>
                    Register as
                </label>
                <select id="role" name="role" class="select-3d" required>
                    <option value="">Select role...</option>
                    <option value="user">Pet Lover (User)</option>
                    <?php if ($adminCount < 2): ?>
                        <option value="admin">Administrator</option>
                    <?php endif; ?>
                </select>
                
                <?php if ($adminCount >= 2): ?>
                    <small style="color: var(--text-secondary); display: block; margin-top: 0.5rem; font-size: 0.9rem;">
                        ⚠️ Administrator registration is currently limited
                    </small>
                <?php endif; ?>
            </div>

            <button type="submit" class="btn-3d-primary">
                <span class="btn-icon">🐾</span>
                Create Your Account
            </button>
        </form>

        <div class="auth-links-3d">
            <a href="login.php" class="auth-link-3d">
                <span class="link-icon">🔙</span>
                Already have an account? Login
            </a>
        </div>
        
        <div class="auth-footer-3d">
            <p>Become part of our loving pet adoption community</p>
        </div>
    </div>

    <script>
        // Add loading state to button on form submit
        document.querySelector('form').addEventListener('submit', function(e) {
            const button = this.querySelector('.btn-3d-primary');
            button.classList.add('loading');
            button.innerHTML = '<span class="loading-spinner"></span> Creating Account...';
        });

        // Password visibility toggle
        function togglePassword() {
            const passwordInput = document.getElementById('password');
            const toggleIcon = document.querySelector('.toggle-icon');
            
            if (passwordInput.type === 'password') {
                passwordInput.type = 'text';
                toggleIcon.textContent = '👁️‍🗨️';
            } else {
                passwordInput.type = 'password';
                toggleIcon.textContent = '👁️';
            }
        }

        // Add floating animation to pet icons
        document.addEventListener('DOMContentLoaded', function() {
            const floatingPets = document.querySelectorAll('.floating-pet');
            floatingPets.forEach((pet, index) => {
                pet.style.animationDelay = `${index * 2}s`;
            });
        });
    </script>
</body>
</html>

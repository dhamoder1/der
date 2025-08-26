<?php
include 'db.php';


if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $email = trim($_POST['email']);
    $password = $_POST['password'];

    $stmt = $conn->prepare("SELECT * FROM users WHERE email = ?");
    $stmt->execute([$email]);
    $user = $stmt->fetch(PDO::FETCH_ASSOC);

    if ($user && password_verify($password, $user['password'])) {
        // Set session data in the format expected by admin section
        $_SESSION['user'] = [
            'id' => $user['id'],
            'name' => $user['name'],
            'role' => $user['role']
        ];
        
        // Also set individual variables for backward compatibility with index.php
        $_SESSION['user_id'] = $user['id'];
        $_SESSION['username'] = $user['name'];
        $_SESSION['role'] = $user['role'];

        if ($user['role'] === 'admin') {
            header("Location: admin/index.php");
            exit();
        } else {
            header("Location: index.php");
            exit();
        }
        exit();
    } else {
        $error = "Invalid credentials.";
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login - Pet Adoption Paradise</title>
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
                <h2>Welcome Back to Pet Paradise</h2>
            </div>
            <p>Sign in to continue your pet adoption journey</p>
        </div>

        <?php if (isset($error)): ?>
            <div class="error-3d">
                <div class="error-icon">⚠️</div>
                <?php echo htmlspecialchars($error); ?>
            </div>
        <?php endif; ?>

        <form method="POST" class="auth-form-3d">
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

            <button type="submit" class="btn-3d-primary">
                <span class="btn-icon">🐾</span>
                Login to Your Account
            </button>
        </form>

        <div class="auth-links-3d">
            <a href="register.php" class="auth-link-3d">
                <span class="link-icon">➕</span>
                Create New Account
            </a>
            <a href="#" class="auth-link-3d">
                <span class="link-icon">🔑</span>
                Forgot Password?
            </a>
        </div>
        
        <div class="auth-footer-3d">
            <p>Join thousands of pet lovers finding their perfect companions</p>
        </div>
    </div>

    <script>
        // Add loading state to button on form submit
        document.querySelector('form').addEventListener('submit', function(e) {
            const button = this.querySelector('.btn-3d-primary');
            button.classList.add('loading');
            button.innerHTML = '<span class="loading-spinner"></span> Logging in...';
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

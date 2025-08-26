<?php
require_once __DIR__ . '/db.php';

// Get all pets for adoption section with their images
$pets_query = $conn->query("
    SELECT p.*, c.name as category_name, c.icon as category_icon, pi.image_path 
    FROM pets p 
    LEFT JOIN categories c ON p.category_id = c.id 
    LEFT JOIN pet_images pi ON p.id = pi.pet_id AND pi.is_primary = 1
    WHERE p.status = 'available'
    ORDER BY p.created_at DESC 
    LIMIT 6
");
$pets = $pets_query->fetchAll(PDO::FETCH_ASSOC);

// Get all categories for filters
$categories_query = $conn->query("SELECT * FROM categories ORDER BY name");
$categories = $categories_query->fetchAll(PDO::FETCH_ASSOC);

// Check if user is logged in
$is_logged_in = isset($_SESSION['user_id']);
$user_name = $is_logged_in ? $_SESSION['username'] : '';
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Pet Adoption Paradise - Find Your Perfect Companion</title>
    <link rel="stylesheet" href="main.css">
    <!-- Optional: <link rel="stylesheet" href="files/login-register-3d.css"> -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
</head>
<body>
    <!-- Pet decorative elements -->
    <div class="pet-paw">🐾</div>
    <div class="pet-paw">🐾</div>
    <div class="pet-paw">🐾</div>
    <div class="pet-paw">🐾</div>
    <div class="pet-paw">🐾</div>
    
    <div class="pet-silhouette cat">🐱</div>
    <div class="pet-silhouette dog">🐶</div>
    
    <div class="floating-pet">🐕</div>
    <div class="floating-pet">🐈</div>
    <div class="floating-pet">🐇</div>

    <!-- Header -->
    <header class="header">
        <nav class="nav">
            <div class="logo">
                <span class="logo-icon">🐾</span>
                <span>Pet Adoption Paradise</span>
            </div>
            <ul class="nav-links">
                <li><a href="#adoption" class="nav-link">Adopt</a></li>
                <li><a href="#selling" class="nav-link">Sell</a></li>
                <li><a href="#donation" class="nav-link">Donate</a></li>
                <?php if ($is_logged_in): ?>
                    <li><span class="nav-link">Welcome, <?php echo htmlspecialchars($user_name); ?>!</span></li>
                    <li><a href="logout.php" class="nav-link">Logout</a></li>
                <?php else: ?>
                    <li><a href="login.php" class="nav-link">Login</a></li>
                    <li><a href="register.php" class="nav-link">Register</a></li>
                <?php endif; ?>
            </ul>
        </nav>
    </header>

    <!-- Main Content -->
    <main class="main-content">
        <!-- Hero Section -->
        <section class="hero-section">
            <h1 class="hero-title">Find Your Perfect Pet Companion</h1>
            <p class="hero-subtitle">Join thousands of pet lovers in our community. Adopt, sell, or support our cause.</p>
            <div class="cta-buttons">
                <a href="#adoption" class="btn btn-primary">Browse Pets</a>
                <a href="#selling" class="btn btn-secondary">List Your Pet</a>
            </div>
        </section>

        <!-- Adoption Section -->
        <section id="adoption" class="section">
            <h2 class="section-title">🐾 Available for Adoption</h2>
            <p class="section-subtitle">Find your new best friend from our loving community</p>

            <!-- Category Filters -->
            <div class="category-filters">
                <button class="filter-btn active" data-category="all">All Pets</button>
                <?php foreach ($categories as $category): ?>
                    <button class="filter-btn" data-category="<?php echo $category['id']; ?>">
                        <?php echo $category['icon'] . ' ' . htmlspecialchars($category['name']); ?>
                    </button>
                <?php endforeach; ?>
            </div>

            <!-- Pets Grid -->
            <div class="pets-grid">
                <?php foreach ($pets as $pet): ?>
                    <div class="pet-card" data-category="<?php echo $pet['category_id']; ?>">
                        <div class="pet-image">
                            <?php if (!empty($pet['image_path'])): ?>
                                <img src="<?php echo htmlspecialchars($pet['image_path']); ?>" alt="<?php echo htmlspecialchars($pet['name']); ?>" class="pet-photo">
                            <?php else: ?>
                                <?php echo $pet['category_icon']; ?>
                            <?php endif; ?>
                        </div>
                        <h3 class="pet-name"><?php echo htmlspecialchars($pet['name']); ?></h3>
                        <div class="pet-details">
                            <p><strong>Breed:</strong> <?php echo htmlspecialchars($pet['breed']); ?></p>
                            <p><strong>Age:</strong> <?php echo $pet['age']; ?> years</p>
                            <p><strong>Category:</strong> <?php echo htmlspecialchars($pet['category_name']); ?></p>
                        </div>
                        <div class="pet-price">$<?php echo number_format($pet['price'], 2); ?></div>
                        <p class="pet-description"><?php echo htmlspecialchars($pet['description']); ?></p>
                        <?php if ($is_logged_in): ?>
                            <button class="btn btn-primary" onclick="adoptPet(<?php echo $pet['id']; ?>)">
                                Adopt Now
                            </button>
                        <?php else: ?>
                            <a href="login.php" class="btn btn-primary">Login to Adopt</a>
                        <?php endif; ?>
                    </div>
                <?php endforeach; ?>
            </div>
        </section>

        <!-- Selling Section -->
        <section id="selling" class="section">
            <h2 class="section-title">💰 Sell Your Pet</h2>
            <p class="section-subtitle">List your pet for adoption and find them a loving home</p>

            <form id="sellForm" class="auth-form-3d" enctype="multipart/form-data">
                <div class="form-group">
                    <label class="form-label">Pet Name</label>
                    <input type="text" name="pet_name" class="form-input" required placeholder="Enter pet name">
                </div>

                <div class="form-group">
                    <label class="form-label">Breed</label>
                    <input type="text" name="breed" class="form-input" required placeholder="Enter breed">
                </div>

                <div class="form-group">
                    <label class="form-label">Age (years)</label>
                    <input type="number" name="age" class="form-input" required min="0" step="0.1" placeholder="Age">
                </div>

                <div class="form-group">
                    <label class="form-label">Category</label>
                    <select name="category_id" class="form-select" required>
                        <option value="">Select Category</option>
                        <?php foreach ($categories as $category): ?>
                            <option value="<?php echo $category['id']; ?>">
                                <?php echo $category['icon'] . ' ' . htmlspecialchars($category['name']); ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="form-group">
                    <label class="form-label">Price ($)</label>
                    <input type="number" name="price" class="form-input" required min="0" step="0.01" placeholder="0.00">
                </div>

                <div class="form-group">
                    <label class="form-label">Description</label>
                    <textarea name="description" class="form-textarea" rows="4" required placeholder="Tell us about your pet..."></textarea>
                </div>

                <div class="form-group">
                    <label class="form-label">Pet Photo</label>
                    <input type="file" name="pet_photo" accept="image/*" class="form-input">
                </div>

                <?php if ($is_logged_in): ?>
                    <button type="submit" class="btn btn-primary">
                        <i class="fas fa-paw"></i> List for Adoption
                    </button>
                <?php else: ?>
                    <a href="login.php" class="btn btn-primary">Login to List Your Pet</a>
                <?php endif; ?>
            </form>
        </section>

        <!-- Donation Section -->
        <section id="donation" class="section">
            <h2 class="section-title">❤️ Support Our Cause</h2>
            <p class="section-subtitle">Your donation helps us rescue and care for abandoned pets</p>

            <div class="donation-box">
                <div class="donation-content">
                    <h3>Make a Difference Today</h3>
                    <p>Every donation, no matter how small, helps us provide food, shelter, and medical care to pets in need.</p>
                    
                    <div class="qr-code">
                        <i class="fas fa-qrcode" style="font-size: 3rem;"></i>
                        <p>Scan to Donate</p>
                    </div>

                    <div class="payment-methods">
                        <div class="payment-method">
                            <i class="fab fa-cc-visa" style="font-size: 2rem;"></i>
                            <p>Credit Card</p>
                        </div>
                        <div class="payment-method">
                            <i class="fab fa-paypal" style="font-size: 2rem;"></i>
                            <p>PayPal</p>
                        </div>
                        <div class="payment-method">
                            <i class="fas fa-university" style="font-size: 2rem;"></i>
                            <p>Bank Transfer</p>
                        </div>
                        <div class="payment-method">
                            <i class="fas fa-mobile-alt" style="font-size: 2rem;"></i>
                            <p>UPI</p>
                        </div>
                    </div>

                    <form id="donationForm" class="auth-form-3d">
                        <div class="form-group">
                            <label class="form-label">Donation Amount ($)</label>
                            <input type="number" name="amount" class="form-input" required min="1" step="0.01" placeholder="10.00">
                        </div>

                        <div class="form-group">
                            <label class="form-label">Your Name</label>
                            <input type="text" name="donor_name" class="form-input" required placeholder="Enter your name">
                        </div>

                        <div class="form-group">
                            <label class="form-label">Email</label>
                            <input type="email" name="email" class="form-input" required placeholder="your@email.com">
                        </div>

                        <div class="form-group">
                            <label class="form-label">Message (Optional)</label>
                            <textarea name="message" class="form-textarea" rows="3" placeholder="Your message of support..."></textarea>
                        </div>

                        <button type="submit" class="btn btn-primary">
                            <i class="fas fa-heart"></i> Donate Now
                        </button>
                    </form>
                </div>
            </div>

            <div class="impact-stats">
                <div class="stat">
                    <h3>500+</h3>
                    <p>Pets Rescued</p>
                </div>
                <div class="stat">
                    <h3>$50K+</h3>
                    <p>Raised</p>
                </div>
                <div class="stat">
                    <h3>100+</h3>
                    <p>Happy Families</p>
                </div>
            </div>
        </section>
    </main>

    <!-- Footer -->
    <footer class="footer">
        <div class="footer-content">
            <p>&copy; 2024 Pet Adoption Paradise. All rights reserved.</p>
            <p>Made with ❤️ for our furry friends</p>
        </div>
    </footer>

    <script>
        // Category filtering
        document.querySelectorAll('.filter-btn').forEach(btn => {
            btn.addEventListener('click', () => {
                document.querySelectorAll('.filter-btn').forEach(b => b.classList.remove('active'));
                btn.classList.add('active');
                
                const category = btn.dataset.category;
                document.querySelectorAll('.pet-card').forEach(card => {
                    if (category === 'all' || card.dataset.category === category) {
                        card.style.display = 'block';
                    } else {
                        card.style.display = 'none';
                    }
                });
            });
        });

        // Pet listing form submission
        document.getElementById('sellForm')?.addEventListener('submit', async (e) => {
            e.preventDefault();
            
            if (!<?php echo $is_logged_in ? 'true' : 'false'; ?>) {
                alert('Please login to list your pet');
                window.location.href = 'login.php';
                return;
            }

            const formData = new FormData(e.target);
            const submitBtn = e.target.querySelector('button[type="submit"]');
            const originalText = submitBtn.innerHTML;

            try {
                submitBtn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Listing...';
                submitBtn.disabled = true;

                const response = await fetch('sell_pet.php', {
                    method: 'POST',
                    body: formData
                });

                const result = await response.json();

                if (result.success) {
                    alert('Pet listed successfully!');
                    e.target.reset();
                    // Refresh page to show new listing
                    window.location.reload();
                } else {
                    alert('Error: ' + result.message);
                }
            } catch (error) {
                alert('Network error: Please try again');
                console.error('Error:', error);
            } finally {
                submitBtn.innerHTML = originalText;
                submitBtn.disabled = false;
            }
        });

        // Donation form submission
        document.getElementById('donationForm')?.addEventListener('submit', async (e) => {
            e.preventDefault();
            
            const formData = new FormData(e.target);
            formData.append('type', 'donation');
            
            const submitBtn = e.target.querySelector('button[type="submit"]');
            const originalText = submitBtn.innerHTML;

            try {
                submitBtn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Processing...';
                submitBtn.disabled = true;

                const response = await fetch('payment.php', {
                    method: 'POST',
                    body: formData
                });

                const result = await response.json();

                if (result.success) {
                    alert('Thank you for your donation! Your support means the world to us. ❤️');
                    e.target.reset();
                } else {
                    alert('Donation failed: ' + result.message);
                }
            } catch (error) {
                alert('Network error: Please try again');
                console.error('Error:', error);
            } finally {
                submitBtn.innerHTML = originalText;
                submitBtn.disabled = false;
            }
        });

        // Pet adoption function
        async function adoptPet(petId) {
            if (!<?php echo $is_logged_in ? 'true' : 'false'; ?>) {
                alert('Please login to adopt a pet');
                window.location.href = 'login.php';
                return;
            }

            if (!confirm('Are you sure you want to adopt this pet?')) {
                return;
            }

            try {
                const formData = new FormData();
                formData.append('type', 'purchase');
                formData.append('pet_id', petId);
                formData.append('payment_method', 'card');

                const response = await fetch('payment.php', {
                    method: 'POST',
                    body: formData
                });

                const result = await response.json();

                if (result.success) {
                    alert(`Congratulations! You have successfully adopted ${result.pet_name}! 🎉`);
                    // Refresh to update availability
                    window.location.reload();
                } else {
                    alert('Adoption failed: ' + result.message);
                }
            } catch (error) {
                alert('Network error: Please try again');
                console.error('Error:', error);
            }
        }

        // Payment method selection
        document.querySelectorAll('.payment-method').forEach(method => {
            method.addEventListener('click', () => {
                document.querySelectorAll('.payment-method').forEach(m => {
                    m.style.borderColor = 'var(--card-border)';
                    m.style.background = 'rgba(255, 255, 255, 0.05)';
                });
                
                method.style.borderColor = 'var(--primary-color)';
                method.style.background = 'rgba(255, 255, 255, 0.1)';
            });
        });

        // Smooth scrolling for navigation
        document.querySelectorAll('a[href^="#"]').forEach(anchor => {
            anchor.addEventListener('click', function (e) {
                e.preventDefault();
                const target = document.querySelector(this.getAttribute('href'));
                if (target) {
                    target.scrollIntoView({
                        behavior: 'smooth',
                        block: 'start'
                    });
                }
            });
        });

        // Add loading animations
        document.addEventListener('DOMContentLoaded', function() {
            // Animate elements on scroll
            const observer = new IntersectionObserver((entries) => {
                entries.forEach(entry => {
                    if (entry.isIntersecting) {
                        entry.target.style.opacity = 1;
                        entry.target.style.transform = 'translateY(0)';
                    }
                });
            }, { threshold: 0.1 });

            document.querySelectorAll('.pet-card, .section').forEach(el => {
                el.style.opacity = 0;
                el.style.transform = 'translateY(20px)';
                el.style.transition = 'opacity 0.6s ease, transform 0.6s ease';
                observer.observe(el);
            });
        });
    </script>
</body>
</html>

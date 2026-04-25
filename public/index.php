<?php
require_once __DIR__ . '/../includes/header.php';
?>

<!-- Hero Section with Background Animation -->
<section class="hero hero-enhanced">
    <div class="hero-bg-pattern"></div>
    <div class="hero-content">
        <div class="hero-badge">
            <span class="badge-icon">🌱</span>
            <span>Smart Farming Solutions</span>
        </div>
        <h1 class="hero-title">
            Cultivate Success with 
            <span class="gradient-text">Modern Farming</span>
        </h1>
        <p class="hero-description">
            Streamline your agricultural operations with our all-in-one platform. 
            Manage supplies, connect with experts, trade in marketplace, and grow your farming business.
        </p>
        <div class="hero-actions">
            <?php if (!is_logged_in()): ?>
                <a class="btn btn-primary btn-large" href="<?= BASE_URL ?>/signup.php">
                    <span>🚜</span> Get Started Free
                </a>
                <a class="btn btn-outline btn-large" href="<?= BASE_URL ?>/login.php">
                    <span>👋</span> Sign In
                </a>
            <?php else: ?>
                <a class="btn btn-primary btn-large" href="<?= BASE_URL ?>/dashboard.php">
                    <span>📊</span> Go to Dashboard
                </a>
                <a class="btn btn-outline btn-large" href="<?= BASE_URL ?>/marketplace.php">
                    <span>🛒</span> Explore Marketplace
                </a>
            <?php endif; ?>
        </div>
        
        <!-- Trust Indicators -->
        <div class="trust-indicators">
            <div class="trust-item">
                <span class="trust-number">500+</span>
                <span class="trust-label">Active Farmers</span>
            </div>
            <div class="trust-item">
                <span class="trust-number">50+</span>
                <span class="trust-label">Expert Advisors</span>
            </div>
            <div class="trust-item">
                <span class="trust-number">1000+</span>
                <span class="trust-label">Orders Completed</span>
            </div>
        </div>
    </div>
    <div class="hero-image">
        <div class="floating-card card-1">🌾 Smart Irrigation</div>
        <div class="floating-card card-2">📦 Quick Delivery</div>
        <div class="floating-card card-3">💬 Expert Support</div>
    </div>
</section>

<!-- Stats Counter Section -->
<section class="stats-section">
    <div class="container">
        <div class="stats-grid">
            <div class="stat-card" data-count="1250">
                <div class="stat-icon">👨‍🌾</div>
                <div class="stat-number" id="statFarmers">0</div>
                <div class="stat-label">Happy Farmers</div>
            </div>
            <div class="stat-card" data-count="342">
                <div class="stat-icon">🤝</div>
                <div class="stat-number" id="statSuppliers">0</div>
                <div class="stat-label">Trusted Suppliers</div>
            </div>
            <div class="stat-card" data-count="2850">
                <div class="stat-icon">📦</div>
                <div class="stat-number" id="statOrders">0</div>
                <div class="stat-label">Orders Delivered</div>
            </div>
            <div class="stat-card" data-count="98">
                <div class="stat-icon">⭐</div>
                <div class="stat-number" id="statRating">0</div>
                <div class="stat-label">Satisfaction Rate</div>
            </div>
        </div>
    </div>
</section>

<!-- Features Section with Icons -->
<section class="features-section">
    <div class="container">
        <div class="section-header">
            <span class="section-tag">What We Offer</span>
            <h2 class="section-title">Complete Farming Ecosystem</h2>
            <p class="section-subtitle">Everything you need to manage, grow, and succeed in modern agriculture</p>
        </div>
        
        <div class="features-grid">
            <div class="feature-card">
                <div class="feature-icon">👥</div>
                <h3>Role-based Access</h3>
                <p>Tailored experiences for Admins, Farmers, Suppliers, Buyers, and Advisors with specific permissions.</p>
                <a href="#" class="feature-link">Learn more →</a>
            </div>
            
            <div class="feature-card">
                <div class="feature-icon">🛒</div>
                <h3>Smart Marketplace</h3>
                <p>Suppliers list products, buyers place orders with real-time tracking and inventory management.</p>
                <a href="<?= BASE_URL ?>/marketplace.php" class="feature-link">Explore products →</a>
            </div>
            
            <div class="feature-card">
                <div class="feature-icon">💡</div>
                <h3>Expert Advisory</h3>
                <p>Get professional agricultural advice, crop recommendations, and problem-solving from experts.</p>
                <a href="#" class="feature-link">Consult experts →</a>
            </div>
            
            <div class="feature-card">
                <div class="feature-icon">💬</div>
                <h3>Community Forum</h3>
                <p>Connect with fellow farmers, share experiences, ask questions, and grow together.</p>
                <a href="#" class="feature-link">Join discussion →</a>
            </div>
            
            <div class="feature-card">
                <div class="feature-icon">📊</div>
                <h3>Analytics Dashboard</h3>
                <p>Track your farm performance, sales metrics, and growth with visual insights.</p>
                <a href="#" class="feature-link">View analytics →</a>
            </div>
            
            <div class="feature-card">
                <div class="feature-icon">🔒</div>
                <h3>Secure Platform</h3>
                <p>Your data is protected with enterprise-grade security and privacy controls.</p>
                <a href="#" class="feature-link">Learn more →</a>
            </div>
        </div>
    </div>
</section>

<!-- How It Works Section -->
<section class="howitworks-section">
    <div class="container">
        <div class="section-header">
            <span class="section-tag">Simple Process</span>
            <h2 class="section-title">Get Started in 3 Easy Steps</h2>
            <p class="section-subtitle">Join thousands of farmers already growing with our platform</p>
        </div>
        
        <div class="steps-container">
            <div class="step">
                <div class="step-number">1</div>
                <div class="step-icon">📝</div>
                <h3>Create Account</h3>
                <p>Sign up for free and choose your role - Farmer, Supplier, Buyer, or Advisor</p>
            </div>
            <div class="step-arrow">→</div>
            <div class="step">
                <div class="step-number">2</div>
                <div class="step-icon">⚙️</div>
                <h3>Setup Profile</h3>
                <p>Complete your profile and start exploring features relevant to your role</p>
            </div>
            <div class="step-arrow">→</div>
            <div class="step">
                <div class="step-number">3</div>
                <div class="step-icon">🚀</div>
                <h3>Start Growing</h3>
                <p>Access marketplace, connect with advisors, and join community discussions</p>
            </div>
        </div>
        
        <div class="cta-center">
            <a class="btn btn-primary btn-large" href="<?= BASE_URL ?>/signup.php">
                Start Your Journey 🚀
            </a>
        </div>
    </div>
</section>

<!-- Testimonials Section -->
<section class="testimonials-section">
    <div class="container">
        <div class="section-header">
            <span class="section-tag">Success Stories</span>
            <h2 class="section-title">What Our Farmers Say</h2>
            <p class="section-subtitle">Trusted by agricultural communities across the region</p>
        </div>
        
        <div class="testimonials-grid">
            <div class="testimonial-card">
                <div class="testimonial-quote">"</div>
                <p class="testimonial-text">This platform transformed how I manage my farm supplies. The marketplace is easy to use and delivery is always on time!</p>
                <div class="testimonial-author">
                    <div class="author-avatar">RK</div>
                    <div class="author-info">
                        <h4>Rajesh Kumar</h4>
                        <span>Wheat Farmer, Punjab</span>
                    </div>
                </div>
                <div class="testimonial-rating">★★★★★</div>
            </div>
            
            <div class="testimonial-card">
                <div class="testimonial-quote">"</div>
                <p class="testimonial-text">The advisory feature helped me increase my crop yield by 40%. Expert advice is just a click away!</p>
                <div class="testimonial-author">
                    <div class="author-avatar">SP</div>
                    <div class="author-info">
                        <h4>Sunita Patil</h4>
                        <span>Vegetable Farmer, Maharashtra</span>
                    </div>
                </div>
                <div class="testimonial-rating">★★★★★</div>
            </div>
            
            <div class="testimonial-card">
                <div class="testimonial-quote">"</div>
                <p class="testimonial-text">As a supplier, I've expanded my customer base significantly. The platform is intuitive and support is great!</p>
                <div class="testimonial-author">
                    <div class="author-avatar">AM</div>
                    <div class="author-info">
                        <h4>Amit Mehta</h4>
                        <span>Seed Supplier, Gujarat</span>
                    </div>
                </div>
                <div class="testimonial-rating">★★★★★</div>
            </div>
        </div>
    </div>
</section>

<!-- CTA Banner -->
<section class="cta-banner">
    <div class="container">
        <div class="cta-content">
            <h3>Ready to Transform Your Farming Experience?</h3>
            <p>Join the digital revolution in agriculture today</p>
            <?php if (!is_logged_in()): ?>
                <a class="btn btn-light btn-large" href="<?= BASE_URL ?>/signup.php">Create Free Account →</a>
            <?php else: ?>
                <a class="btn btn-light btn-large" href="<?= BASE_URL ?>/dashboard.php">Go to Dashboard →</a>
            <?php endif; ?>
        </div>
    </div>
</section>

<style>
/* Enhanced Styles for Index Page */
.hero-enhanced {
    position: relative;
    display: flex;
    align-items: center;
    justify-content: space-between;
    flex-wrap: wrap;
    gap: 2rem;
    overflow: hidden;
}

.hero-bg-pattern {
    position: absolute;
    top: 0;
    left: 0;
    right: 0;
    bottom: 0;
    background-image: radial-gradient(var(--brand-light) 1px, transparent 1px);
    background-size: 30px 30px;
    opacity: 0.3;
    pointer-events: none;
}

.hero-content {
    flex: 1;
    min-width: 280px;
    position: relative;
    z-index: 2;
}

.hero-badge {
    display: inline-flex;
    align-items: center;
    gap: 0.5rem;
    background: var(--brand-light);
    padding: 0.4rem 1rem;
    border-radius: 50px;
    font-size: 0.85rem;
    font-weight: 600;
    color: var(--brand);
    margin-bottom: 1.5rem;
}

.hero-title {
    font-size: clamp(2rem, 4vw, 3rem);
    font-weight: 800;
    line-height: 1.2;
    margin-bottom: 1rem;
}

.gradient-text {
    background: linear-gradient(135deg, var(--brand), var(--brand-2));
    background-clip: text;
    -webkit-background-clip: text;
    color: transparent;
}

.hero-description {
    font-size: 1.1rem;
    color: var(--muted);
    margin-bottom: 2rem;
    max-width: 500px;
}

.btn-large {
    padding: 0.9rem 1.8rem;
    font-size: 1rem;
}

.btn-primary {
    background: linear-gradient(135deg, var(--brand), var(--brand-2));
    box-shadow: var(--shadow-md);
}

.btn-outline {
    background: transparent;
    border: 2px solid var(--brand);
    color: var(--brand);
}

.btn-outline:hover {
    background: var(--brand-light);
}

.btn-light {
    background: white;
    color: var(--brand);
    border: none;
}

.btn-light:hover {
    transform: translateY(-2px);
    box-shadow: var(--shadow-md);
}

.trust-indicators {
    display: flex;
    gap: 2rem;
    margin-top: 2.5rem;
    padding-top: 1.5rem;
    border-top: 1px solid var(--line);
}

.trust-item {
    display: flex;
    flex-direction: column;
}

.trust-number {
    font-size: 1.5rem;
    font-weight: 800;
    color: var(--brand);
}

.trust-label {
    font-size: 0.85rem;
    color: var(--muted);
}

.hero-image {
    flex: 1;
    min-width: 280px;
    position: relative;
    height: 300px;
}

.floating-card {
    position: absolute;
    background: var(--panel);
    padding: 0.8rem 1.2rem;
    border-radius: var(--radius-md);
    box-shadow: var(--shadow-lg);
    font-weight: 600;
    animation: float 3s ease-in-out infinite;
}

.card-1 {
    top: 20%;
    left: 10%;
    animation-delay: 0s;
}

.card-2 {
    top: 50%;
    right: 10%;
    animation-delay: 1s;
}

.card-3 {
    bottom: 20%;
    left: 30%;
    animation-delay: 2s;
}

@keyframes float {
    0%, 100% { transform: translateY(0px); }
    50% { transform: translateY(-15px); }
}

/* Stats Section */
.stats-section {
    padding: 3rem 0;
    background: var(--brand-light);
}

.stats-grid {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
    gap: 2rem;
    text-align: center;
}

.stat-card {
    padding: 1.5rem;
}

.stat-icon {
    font-size: 2.5rem;
    margin-bottom: 0.5rem;
}

.stat-number {
    font-size: 2.5rem;
    font-weight: 800;
    color: var(--brand);
}

.stat-label {
    color: var(--muted);
    font-size: 0.9rem;
}

/* Features Section */
.features-section {
    padding: 4rem 0;
}

.section-header {
    text-align: center;
    margin-bottom: 3rem;
}

.section-tag {
    display: inline-block;
    padding: 0.3rem 1rem;
    background: var(--brand-light);
    color: var(--brand);
    border-radius: 50px;
    font-size: 0.85rem;
    font-weight: 600;
    margin-bottom: 1rem;
}

.section-title {
    font-size: clamp(1.8rem, 3vw, 2.5rem);
    font-weight: 700;
    margin-bottom: 0.5rem;
}

.section-subtitle {
    color: var(--muted);
    max-width: 600px;
    margin: 0 auto;
}

.features-grid {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(320px, 1fr));
    gap: 2rem;
}

.feature-card {
    background: var(--panel);
    border-radius: var(--radius-lg);
    padding: 2rem;
    transition: all var(--transition-normal);
    border: 1px solid var(--line);
}

.feature-card:hover {
    transform: translateY(-5px);
    box-shadow: var(--shadow-lg);
    border-color: var(--brand-light);
}

.feature-icon {
    font-size: 2.5rem;
    margin-bottom: 1rem;
}

.feature-card h3 {
    margin-bottom: 0.75rem;
    font-size: 1.3rem;
}

.feature-card p {
    color: var(--muted);
    margin-bottom: 1rem;
    line-height: 1.6;
}

.feature-link {
    color: var(--brand);
    text-decoration: none;
    font-weight: 600;
    transition: color var(--transition-fast);
}

.feature-link:hover {
    color: var(--brand-2);
}

/* How It Works */
.howitworks-section {
    padding: 4rem 0;
    background: linear-gradient(135deg, var(--bg), var(--panel));
}

.steps-container {
    display: flex;
    align-items: center;
    justify-content: center;
    flex-wrap: wrap;
    gap: 1rem;
    margin: 3rem 0;
}

.step {
    text-align: center;
    background: var(--panel);
    padding: 2rem;
    border-radius: var(--radius-lg);
    min-width: 220px;
    position: relative;
    box-shadow: var(--shadow-md);
}

.step-number {
    position: absolute;
    top: -15px;
    left: -15px;
    width: 40px;
    height: 40px;
    background: var(--brand);
    color: white;
    border-radius: 50%;
    display: flex;
    align-items: center;
    justify-content: center;
    font-weight: 800;
    font-size: 1.2rem;
}

.step-icon {
    font-size: 3rem;
    margin-bottom: 1rem;
}

.step h3 {
    margin-bottom: 0.5rem;
}

.step p {
    color: var(--muted);
    font-size: 0.9rem;
}

.step-arrow {
    font-size: 2rem;
    color: var(--brand);
    font-weight: bold;
}

.cta-center {
    text-align: center;
    margin-top: 2rem;
}

/* Testimonials */
.testimonials-section {
    padding: 4rem 0;
}

.testimonials-grid {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(320px, 1fr));
    gap: 2rem;
}

.testimonial-card {
    background: var(--panel);
    border-radius: var(--radius-lg);
    padding: 2rem;
    position: relative;
    border: 1px solid var(--line);
    transition: all var(--transition-normal);
}

.testimonial-card:hover {
    transform: translateY(-5px);
    box-shadow: var(--shadow-lg);
}

.testimonial-quote {
    font-size: 4rem;
    color: var(--brand);
    opacity: 0.3;
    position: absolute;
    top: 1rem;
    right: 1.5rem;
    font-family: serif;
}

.testimonial-text {
    font-style: italic;
    margin-bottom: 1.5rem;
    line-height: 1.6;
}

.testimonial-author {
    display: flex;
    align-items: center;
    gap: 1rem;
    margin-bottom: 0.5rem;
}

.author-avatar {
    width: 50px;
    height: 50px;
    background: var(--brand-light);
    border-radius: 50%;
    display: flex;
    align-items: center;
    justify-content: center;
    font-weight: 700;
    color: var(--brand);
}

.author-info h4 {
    margin-bottom: 0.2rem;
    font-size: 1rem;
}

.author-info span {
    font-size: 0.8rem;
    color: var(--muted);
}

.testimonial-rating {
    color: #fbbf24;
    font-size: 0.9rem;
}

/* CTA Banner */
.cta-banner {
    background: linear-gradient(135deg, var(--brand), var(--brand-2));
    padding: 4rem 2rem;
    border-radius: var(--radius-xl);
    margin: 2rem auto;
    text-align: center;
    color: white;
}

.cta-content h3 {
    font-size: 1.8rem;
    margin-bottom: 0.5rem;
}

.cta-content p {
    margin-bottom: 1.5rem;
    opacity: 0.95;
}

/* Responsive */
@media (max-width: 768px) {
    .steps-container {
        flex-direction: column;
    }
    
    .step-arrow {
        transform: rotate(90deg);
    }
    
    .hero-enhanced {
        flex-direction: column;
        text-align: center;
    }
    
    .hero-description {
        margin-left: auto;
        margin-right: auto;
    }
    
    .trust-indicators {
        justify-content: center;
    }
    
    .hero-image {
        display: none;
    }
    
    .features-grid {
        grid-template-columns: 1fr;
    }
}
</style>

<script>
// Animated counter for stats
document.addEventListener('DOMContentLoaded', function() {
    const statCards = document.querySelectorAll('.stat-card');
    
    const animateNumber = (element, target) => {
        let current = 0;
        const increment = target / 50;
        const timer = setInterval(() => {
            current += increment;
            if (current >= target) {
                element.textContent = target + (element.id === 'statRating' ? '%' : '+');
                clearInterval(timer);
            } else {
                element.textContent = Math.floor(current) + (element.id === 'statRating' ? '%' : '');
            }
        }, 30);
    };
    
    const observerOptions = {
        threshold: 0.5,
        rootMargin: '0px'
    };
    
    const observer = new IntersectionObserver((entries) => {
        entries.forEach(entry => {
            if (entry.isIntersecting) {
                const card = entry.target;
                const target = parseInt(card.dataset.count);
                const numberElement = card.querySelector('.stat-number');
                if (numberElement && !card.dataset.animated) {
                    card.dataset.animated = 'true';
                    if (numberElement.id === 'statRating') {
                        animateNumber(numberElement, target);
                    } else {
                        animateNumber(numberElement, target);
                    }
                }
            }
        });
    }, observerOptions);
    
    statCards.forEach(card => observer.observe(card));
    
    // Set initial values for stats
    document.getElementById('statFarmers') && (document.getElementById('statFarmers').textContent = '0');
    document.getElementById('statSuppliers') && (document.getElementById('statSuppliers').textContent = '0');
    document.getElementById('statOrders') && (document.getElementById('statOrders').textContent = '0');
    document.getElementById('statRating') && (document.getElementById('statRating').textContent = '0%');
});
</script>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
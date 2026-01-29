<?php
/**
 * About Page - 3D Printing Company
 */

$pageTitle = "About Us";
require_once 'config/config.php';
?>

<!-- Hero Section -->
<section class="hero-section text-center py-5 mb-5">
    <div class="container">
        <div class="row justify-content-center">
            <div class="col-lg-8">
                <h1 class="display-4 fw-bold mb-4">
                    <i class="fas fa-store me-3"></i>About CarkCom
                </h1>
                <p class="lead mb-4">Your Trusted Online Shopping Destination for Quality Products</p>
                <div class="d-flex justify-content-center gap-3">
                    <button class="btn btn-primary btn-lg">
                        <i class="fas fa-play me-2"></i>Watch Our Story
                    </button>
                    <button class="btn btn-outline-light btn-lg">
                        <i class="fas fa-info-circle me-2"></i>Learn More
                    </button>
                </div>
            </div>
        </div>
    </div>
</section>

<!-- Company Overview -->
<section class="py-5">
    <div class="container">
        <div class="row align-items-center">
            <div class="col-lg-6 mb-4 mb-lg-0">
                <div class="about-image">
                    <img src="https://picsum.photos/seed/carkcom-office/600x400.jpg" 
                         alt="CarkCom Office" 
                         class="img-fluid rounded-3 shadow">
                </div>
            </div>
            <div class="col-lg-6">
                <div class="about-content">
                    <h2 class="display-5 fw-bold mb-4">Our Story</h2>
                    <p class="lead mb-3">Building India's Most Trusted E-commerce Platform</p>
                    <p class="mb-4">
                        Founded in 2018, CarkCom started as a small online store with a mission to provide 
                        authentic products at competitive prices. From humble beginnings in a 200 sq ft office, 
                        we've grown into a comprehensive e-commerce platform serving millions of customers across India.
                    </p>
                    <p class="mb-4">
                        Our journey has been driven by customer trust and our commitment to quality. Today, 
                        we partner with thousands of sellers and brands to offer over 100,000+ products across 
                        multiple categories, all backed by our quality assurance and exceptional customer service.
                    </p>
                    <div class="row g-3">
                        <div class="col-6">
                            <div class="stat-box text-center p-3 bg-light rounded">
                                <h3 class="fw-bold text-primary">5M+</h3>
                                <p class="mb-0">Happy Customers</p>
                            </div>
                        </div>
                        <div class="col-6">
                            <div class="stat-box text-center p-3 bg-light rounded">
                                <h3 class="fw-bold text-primary">100K+</h3>
                                <p class="mb-0">Products Listed</p>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>

<!-- Our Services -->
<section class="py-5 bg-light">
    <div class="container">
        <div class="text-center mb-5">
            <h2 class="display-5 fw-bold mb-3">Our Services</h2>
            <p class="lead">Comprehensive E-commerce Solutions for Modern Shopping</p>
        </div>
        <div class="row g-4">
            <div class="col-md-6 col-lg-3">
                <div class="service-card card h-100 text-center p-4">
                    <div class="service-icon mb-3">
                        <i class="fas fa-shopping-bag fa-3x text-primary"></i>
                    </div>
                    <h4 class="card-title">Wide Product Range</h4>
                    <p class="card-text">
                        100,000+ products across electronics, fashion, home, beauty, and more categories.
                    </p>
                </div>
            </div>
            <div class="col-md-6 col-lg-3">
                <div class="service-card card h-100 text-center p-4">
                    <div class="service-icon mb-3">
                        <i class="fas fa-truck fa-3x text-success"></i>
                    </div>
                    <h4 class="card-title">Fast Delivery</h4>
                    <p class="card-text">
                        Same-day delivery in major cities, 2-3 days nationwide, free shipping on orders above ₹999.
                    </p>
                </div>
            </div>
            <div class="col-md-6 col-lg-3">
                <div class="service-card card h-100 text-center p-4">
                    <div class="service-icon mb-3">
                        <i class="fas fa-shield-alt fa-3x text-warning"></i>
                    </div>
                    <h4 class="card-title">Secure Payments</h4>
                    <p class="card-text">
                        Multiple payment options with bank-level security and buyer protection guarantee.
                    </p>
                </div>
            </div>
            <div class="col-md-6 col-lg-3">
                <div class="service-card card h-100 text-center p-4">
                    <div class="service-icon mb-3">
                        <i class="fas fa-headset fa-3x text-info"></i>
                    </div>
                    <h4 class="card-title">24/7 Support</h4>
                    <p class="card-text">
                        Round-the-clock customer support via phone, email, and live chat.
                    </p>
                </div>
            </div>
        </div>
    </div>
</section>

<!-- Technology & Equipment -->
<section class="py-5">
    <div class="container">
        <div class="text-center mb-5">
            <h2 class="display-5 fw-bold mb-3">Our Technology</h2>
            <p class="lead">Cutting-Edge Technology Powering Your Shopping Experience</p>
        </div>
        <div class="row g-4">
            <div class="col-lg-4">
                <div class="tech-card card h-100">
                    <div class="card-body">
                        <h4 class="card-title">
                            <i class="fas fa-mobile-alt me-2 text-primary"></i>
                            Mobile-First Platform
                        </h4>
                        <ul class="list-unstyled">
                            <li><i class="fas fa-check text-success me-2"></i>Native iOS & Android Apps</li>
                            <li><i class="fas fa-check text-success me-2"></i>Progressive Web App</li>
                            <li><i class="fas fa-check text-success me-2"></i>One-Click Ordering</li>
                            <li><i class="fas fa-check text-success me-2"></i>Offline Shopping Mode</li>
                        </ul>
                    </div>
                </div>
            </div>
            <div class="col-lg-4">
                <div class="tech-card card h-100">
                    <div class="card-body">
                        <h4 class="card-title">
                            <i class="fas fa-brain me-2 text-success"></i>
                            AI-Powered Features
                        </h4>
                        <ul class="list-unstyled">
                            <li><i class="fas fa-check text-success me-2"></i>Personalized Recommendations</li>
                            <li><i class="fas fa-check text-success me-2"></i>Smart Search & Discovery</li>
                            <li><i class="fas fa-check text-success me-2"></i>Fraud Detection System</li>
                            <li><i class="fas fa-check text-success me-2"></i>Dynamic Pricing Engine</li>
                        </ul>
                    </div>
                </div>
            </div>
            <div class="col-lg-4">
                <div class="tech-card card h-100">
                    <div class="card-body">
                        <h4 class="card-title">
                            <i class="fas fa-server me-2 text-warning"></i>
                            Infrastructure
                        </h4>
                        <ul class="list-unstyled">
                            <li><i class="fas fa-check text-success me-2"></i>Cloud-Based Architecture</li>
                            <li><i class="fas fa-check text-success me-2"></i>99.9% Uptime Guarantee</li>
                            <li><i class="fas fa-check text-success me-2"></i>Auto-Scaling Technology</li>
                            <li><i class="fas fa-check text-success me-2"></i>Global CDN Network</li>
                        </ul>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>

<!-- Team Section -->
<section class="py-5 bg-light">
    <div class="container">
        <div class="text-center mb-5">
            <h2 class="display-5 fw-bold mb-3">Our Team</h2>
            <p class="lead">The Visionaries Behind CarkCom's Success</p>
        </div>
        <div class="row g-4">
            <div class="col-md-6 col-lg-3">
                <div class="team-member text-center">
                    <div class="member-avatar mb-3">
                        <img src="https://picsum.photos/seed/ceo-rajesh/200x200.jpg" 
                             alt="CEO" 
                             class="img-fluid rounded-circle">
                    </div>
                    <h5 class="member-name">Rajesh Kumar</h5>
                    <p class="member-role text-muted">CEO & Founder</p>
                    <p class="member-bio small">15+ years in e-commerce and digital transformation. Previously led product teams at major tech companies.</p>
                    <div class="member-social">
                        <a href="#" class="text-primary me-2"><i class="fab fa-linkedin"></i></a>
                        <a href="#" class="text-primary me-2"><i class="fab fa-twitter"></i></a>
                        <a href="#" class="text-primary"><i class="fas fa-envelope"></i></a>
                    </div>
                </div>
            </div>
            <div class="col-md-6 col-lg-3">
                <div class="team-member text-center">
                    <div class="member-avatar mb-3">
                        <img src="https://picsum.photos/seed/cto-priya/200x200.jpg" 
                             alt="CTO" 
                             class="img-fluid rounded-circle">
                    </div>
                    <h5 class="member-name">Priya Sharma</h5>
                    <p class="member-role text-muted">CTO</p>
                    <p class="member-bio small">Expert in scalable architecture and AI. Ex-Google engineer with multiple patents in e-commerce technology.</p>
                    <div class="member-social">
                        <a href="#" class="text-primary me-2"><i class="fab fa-linkedin"></i></a>
                        <a href="#" class="text-primary me-2"><i class="fab fa-github"></i></a>
                        <a href="#" class="text-primary"><i class="fas fa-envelope"></i></a>
                    </div>
                </div>
            </div>
            <div class="col-md-6 col-lg-3">
                <div class="team-member text-center">
                    <div class="member-avatar mb-3">
                        <img src="https://picsum.photos/seed/coo-amit/200x200.jpg" 
                             alt="COO" 
                             class="img-fluid rounded-circle">
                    </div>
                    <h5 class="member-name">Amit Patel</h5>
                    <p class="member-role text-muted">COO</p>
                    <p class="member-bio small">Operations expert with experience in scaling e-commerce platforms. Previously led operations at India's largest retail chain.</p>
                    <div class="member-social">
                        <a href="#" class="text-primary me-2"><i class="fab fa-linkedin"></i></a>
                        <a href="#" class="text-primary me-2"><i class="fab fa-twitter"></i></a>
                        <a href="#" class="text-primary"><i class="fas fa-envelope"></i></a>
                    </div>
                </div>
            </div>
            <div class="col-md-6 col-lg-3">
                <div class="team-member text-center">
                    <div class="member-avatar mb-3">
                        <img src="https://picsum.photos/seed/cmo-neha/200x200.jpg" 
                             alt="CMO" 
                             class="img-fluid rounded-circle">
                    </div>
                    <h5 class="member-name">Neha Singh</h5>
                    <p class="member-role text-muted">CMO</p>
                    <p class="member-bio small">Marketing strategist who helped grow user base from 10K to 5M+ in just 4 years. Expert in digital marketing and brand building.</p>
                    <div class="member-social">
                        <a href="#" class="text-primary me-2"><i class="fab fa-linkedin"></i></a>
                        <a href="#" class="text-primary me-2"><i class="fab fa-twitter"></i></a>
                        <a href="#" class="text-primary"><i class="fas fa-envelope"></i></a>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>

<!-- Industries We Serve -->
<section class="py-5">
    <div class="container">
        <div class="text-center mb-5">
            <h2 class="display-5 fw-bold mb-3">Industries We Serve</h2>
            <p class="lead">Trusted by Leading Companies Across Multiple Sectors</p>
        </div>
        <div class="row g-4">
            <div class="col-md-4">
                <div class="industry-card card h-100 text-center p-4">
                    <i class="fas fa-heartbeat fa-3x text-danger mb-3"></i>
                    <h4>Healthcare</h4>
                    <p>Medical devices, prosthetics, and surgical instruments</p>
                </div>
            </div>
            <div class="col-md-4">
                <div class="industry-card card h-100 text-center p-4">
                    <i class="fas fa-car fa-3x text-primary mb-3"></i>
                    <h4>Automotive</h4>
                    <p>Prototypes, custom parts, and manufacturing tools</p>
                </div>
            </div>
            <div class="col-md-4">
                <div class="industry-card card h-100 text-center p-4">
                    <i class="fas fa-plane fa-3x text-info mb-3"></i>
                    <h4>Aerospace</h4>
                    <p>Lightweight components and specialized parts</p>
                </div>
            </div>
            <div class="col-md-4">
                <div class="industry-card card h-100 text-center p-4">
                    <i class="fas fa-graduation-cap fa-3x text-success mb-3"></i>
                    <h4>Education</h4>
                    <p>Educational models and research equipment</p>
                </div>
            </div>
            <div class="col-md-4">
                <div class="industry-card card h-100 text-center p-4">
                    <i class="fas fa-home fa-3x text-warning mb-3"></i>
                    <h4>Architecture</h4>
                    <p>Building models and architectural prototypes</p>
                </div>
            </div>
            <div class="col-md-4">
                <div class="industry-card card h-100 text-center p-4">
                    <i class="fas fa-gamepad fa-3x text-secondary mb-3"></i>
                    <h4>Entertainment</h4>
                    <p>Props, models, and custom game components</p>
                </div>
            </div>
        </div>
    </div>
</section>

<!-- Contact CTA -->
<section class="py-5 bg-primary text-white">
    <div class="container">
        <div class="row align-items-center">
            <div class="col-lg-8">
                <h2 class="display-5 fw-bold mb-3">Join the CarkCom Family</h2>
                <p class="lead mb-0">Experience the future of online shopping with millions of satisfied customers. Start your journey with us today!</p>
            </div>
            <div class="col-lg-4 text-lg-end">
                <a href="index.php?page=register" class="btn btn-light btn-lg me-2">
                    <i class="fas fa-user-plus me-2"></i>Sign Up
                </a>
                <a href="index.php?page=products" class="btn btn-outline-light btn-lg">
                    <i class="fas fa-shopping-cart me-2"></i>Shop Now
                </a>
            </div>
        </div>
    </div>
</section>

<style>
/* About Page Styles */
.hero-section {
    background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
    color: white;
    padding: 120px 0 80px;
    position: relative;
    overflow: hidden;
}

.hero-section::before {
    content: '';
    position: absolute;
    top: 0;
    left: 0;
    right: 0;
    bottom: 0;
    background: url('data:image/svg+xml,<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 100 100"><defs><pattern id="grid" width="10" height="10" patternUnits="userSpaceOnUse"><path d="M 10 0 L 0 0 0 10" fill="none" stroke="rgba(255,255,255,0.1)" stroke-width="0.5"/></pattern></defs><rect width="100" height="100" fill="url(%23grid)"/></svg>');
    opacity: 0.3;
}

.about-image img {
    transition: transform 0.3s ease;
}

.about-image img:hover {
    transform: scale(1.05);
}

.service-card {
    transition: all 0.3s ease;
    border: none;
    box-shadow: 0 4px 6px rgba(0,0,0,0.1);
}

.service-card:hover {
    transform: translateY(-10px);
    box-shadow: 0 8px 25px rgba(0,0,0,0.15);
}

.service-icon {
    transition: transform 0.3s ease;
}

.service-card:hover .service-icon {
    transform: scale(1.1);
}

.tech-card {
    transition: all 0.3s ease;
    border: none;
    box-shadow: 0 4px 6px rgba(0,0,0,0.1);
}

.tech-card:hover {
    transform: translateY(-5px);
    box-shadow: 0 8px 25px rgba(0,0,0,0.15);
}

.team-member {
    transition: transform 0.3s ease;
}

.team-member:hover {
    transform: translateY(-5px);
}

.member-avatar img {
    transition: transform 0.3s ease;
    border: 4px solid #fff;
    box-shadow: 0 4px 15px rgba(0,0,0,0.1);
}

.team-member:hover .member-avatar img {
    transform: scale(1.05);
}

.member-social a {
    transition: transform 0.2s ease;
}

.member-social a:hover {
    transform: scale(1.2);
}

.industry-card {
    transition: all 0.3s ease;
    border: none;
    box-shadow: 0 4px 6px rgba(0,0,0,0.1);
}

.industry-card:hover {
    transform: translateY(-10px);
    box-shadow: 0 8px 25px rgba(0,0,0,0.15);
}

.industry-card i {
    transition: transform 0.3s ease;
}

.industry-card:hover i {
    transform: scale(1.1) rotate(5deg);
}

.stat-box {
    transition: all 0.3s ease;
}

.stat-box:hover {
    transform: translateY(-5px);
    box-shadow: 0 8px 25px rgba(0,0,0,0.1);
}

/* Animations */
@keyframes float {
    0%, 100% { transform: translateY(0); }
    50% { transform: translateY(-10px); }
}

.service-icon i {
    animation: float 3s ease-in-out infinite;
}

.tech-card:hover .service-icon i {
    animation: none;
}

/* Responsive adjustments */
@media (max-width: 768px) {
    .hero-section {
        padding: 80px 0 60px;
    }
    
    .display-4 {
        font-size: 2rem;
    }
    
    .display-5 {
        font-size: 1.5rem;
    }
}
</style>

<script>
document.addEventListener('DOMContentLoaded', function() {
    // Smooth scroll for anchor links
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
    
    // Animate stats on scroll
    const observerOptions = {
        threshold: 0.5,
        rootMargin: '0px'
    };
    
    const observer = new IntersectionObserver((entries) => {
        entries.forEach(entry => {
            if (entry.isIntersecting) {
                entry.target.style.animation = 'fadeInUp 0.6s ease forwards';
            }
        });
    }, observerOptions);
    
    document.querySelectorAll('.stat-box, .service-card, .tech-card').forEach(el => {
        observer.observe(el);
    });
});

// Add fadeInUp animation
const style = document.createElement('style');
style.textContent = `
    @keyframes fadeInUp {
        from {
            opacity: 0;
            transform: translateY(30px);
        }
        to {
            opacity: 1;
            transform: translateY(0);
        }
    }
`;
document.head.appendChild(style);
</script>
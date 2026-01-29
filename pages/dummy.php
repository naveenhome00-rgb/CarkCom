<?php
/**
 * Dummy Page - Modern UI Components Showcase
 */

$pageTitle = "Dummy Page";
require_once 'config/config.php';
?>

<!-- Include Header -->
<?php require_once 'includes/header.php'; ?>

<!-- Hero Section -->
<section class="hero-section text-center py-5 mb-5">
    <div class="container">
        <div class="row justify-content-center">
            <div class="col-lg-8">
                <h1 class="display-4 fw-bold mb-4">
                    <i class="fas fa-rocket me-3"></i>Modern UI Showcase
                </h1>
                <p class="lead mb-4">Explore our vibrant interface with cutting-edge design components</p>
                <div class="d-flex justify-content-center gap-3">
                    <button class="btn btn-primary btn-lg">
                        <i class="fas fa-play me-2"></i>Get Started
                    </button>
                    <button class="btn btn-outline-light btn-lg">
                        <i class="fas fa-info-circle me-2"></i>Learn More
                    </button>
                </div>
            </div>
        </div>
    </div>
</section>

<!-- Interactive Components Section -->
<section class="py-5 mb-5">
    <div class="container">
        <div class="text-center mb-5">
            <h2 class="display-5 fw-bold mb-3">Interactive Components</h2>
            <p class="lead text-muted">Engage with our dynamic UI elements</p>
        </div>
        
        <div class="row g-4">
            <!-- Dropdown Menus -->
            <div class="col-lg-6">
                <div class="card h-100 border-0 shadow-sm hover-card">
                    <div class="card-body p-4">
                        <h5 class="card-title mb-4">
                            <i class="fas fa-chevron-down me-2 text-primary"></i>Dropdown Menus
                        </h5>
                        
                        <div class="mb-3">
                            <label class="form-label">Basic Dropdown</label>
                            <div class="dropdown">
                                <button class="btn btn-primary dropdown-toggle" type="button" id="dropdown1" data-bs-toggle="dropdown">
                                    Choose Option
                                </button>
                                <ul class="dropdown-menu">
                                    <li><a class="dropdown-item" href="#"><i class="fas fa-home me-2"></i>Home</a></li>
                                    <li><a class="dropdown-item" href="#"><i class="fas fa-user me-2"></i>Profile</a></li>
                                    <li><a class="dropdown-item" href="#"><i class="fas fa-cog me-2"></i>Settings</a></li>
                                    <li><hr class="dropdown-divider"></li>
                                    <li><a class="dropdown-item" href="#"><i class="fas fa-sign-out-alt me-2"></i>Logout</a></li>
                                </ul>
                            </div>
                        </div>
                        
                        <div class="mb-3">
                            <label class="form-label">Colored Dropdown</label>
                            <div class="dropdown">
                                <button class="btn btn-success dropdown-toggle" type="button" id="dropdown2" data-bs-toggle="dropdown">
                                    <i class="fas fa-palette me-2"></i>Themes
                                </button>
                                <ul class="dropdown-menu">
                                    <li><a class="dropdown-item text-primary" href="#"><i class="fas fa-sun me-2"></i>Light Theme</a></li>
                                    <li><a class="dropdown-item text-dark" href="#"><i class="fas fa-moon me-2"></i>Dark Theme</a></li>
                                    <li><a class="dropdown-item text-info" href="#"><i class="fas fa-adjust me-2"></i>Auto Theme</a></li>
                                </ul>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            
            <!-- Form Elements -->
            <div class="col-lg-6">
                <div class="card h-100 border-0 shadow-sm hover-card">
                    <div class="card-body p-4">
                        <h5 class="card-title mb-4">
                            <i class="fas fa-edit me-2 text-success"></i>Form Elements
                        </h5>
                        
                        <div class="mb-3">
                            <label class="form-label">Text Input</label>
                            <input type="text" class="form-control" placeholder="Enter your name">
                        </div>
                        
                        <div class="mb-3">
                            <label class="form-label">Email Input</label>
                            <div class="input-group">
                                <span class="input-group-text"><i class="fas fa-envelope"></i></span>
                                <input type="email" class="form-control" placeholder="email@example.com">
                            </div>
                        </div>
                        
                        <div class="mb-3">
                            <label class="form-label">Select Field</label>
                            <select class="form-select">
                                <option selected>Choose category...</option>
                                <option>Technology</option>
                                <option>Design</option>
                                <option>Marketing</option>
                                <option>Development</option>
                            </select>
                        </div>
                        
                        <div class="mb-3">
                            <label class="form-label">Textarea</label>
                            <textarea class="form-control" rows="3" placeholder="Enter your message..."></textarea>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>

<!-- Cards Gallery -->
<section class="py-5 mb-5 bg-light">
    <div class="container">
        <div class="text-center mb-5">
            <h2 class="display-5 fw-bold mb-3">Card Components</h2>
            <p class="lead text-muted">Beautiful card layouts with various styles</p>
        </div>
        
        <div class="row g-4">
            <div class="col-md-4">
                <div class="card h-100 border-0 shadow-sm hover-card">
                    <img src="https://picsum.photos/seed/card1/400/200.jpg" class="card-img-top" alt="Card image">
                    <div class="card-body">
                        <h5 class="card-title">Image Card</h5>
                        <p class="card-text">Beautiful card with image header and hover effects.</p>
                        <div class="d-flex justify-content-between align-items-center">
                            <small class="text-muted">Last updated 3 mins ago</small>
                            <button class="btn btn-sm btn-outline-primary">View</button>
                        </div>
                    </div>
                </div>
            </div>
            
            <div class="col-md-4">
                <div class="card h-100 border-0 shadow-sm hover-card">
                    <div class="card-body text-center">
                        <div class="feature-icon mb-3">
                            <i class="fas fa-star fa-3x text-warning"></i>
                        </div>
                        <h5 class="card-title">Icon Card</h5>
                        <p class="card-text">Centered icon with elegant animations and effects.</p>
                        <div class="btn-group w-100" role="group">
                            <button type="button" class="btn btn-outline-primary">Like</button>
                            <button type="button" class="btn btn-outline-success">Share</button>
                        </div>
                    </div>
                </div>
            </div>
            
            <div class="col-md-4">
                <div class="card h-100 border-0 shadow-sm hover-card">
                    <div class="card-body">
                        <h5 class="card-title">List Card</h5>
                        <ul class="list-group list-group-flush">
                            <li class="list-group-item d-flex justify-content-between align-items-center">
                                <span><i class="fas fa-check text-success me-2"></i>Feature One</span>
                                <span class="badge bg-primary rounded-pill">New</span>
                            </li>
                            <li class="list-group-item d-flex justify-content-between align-items-center">
                                <span><i class="fas fa-check text-success me-2"></i>Feature Two</span>
                                <span class="badge bg-success rounded-pill">Active</span>
                            </li>
                            <li class="list-group-item d-flex justify-content-between align-items-center">
                                <span><i class="fas fa-check text-success me-2"></i>Feature Three</span>
                                <span class="badge bg-secondary rounded-pill">Beta</span>
                            </li>
                        </ul>
                        <div class="card-footer bg-transparent">
                            <small class="text-muted">3 features available</small>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>

<!-- Interactive Elements -->
<section class="py-5 mb-5">
    <div class="container">
        <div class="text-center mb-5">
            <h2 class="display-5 fw-bold mb-3">Interactive Elements</h2>
            <p class="lead text-muted">Buttons, badges, progress bars and more</p>
        </div>
        
        <div class="row g-4">
            <!-- Buttons -->
            <div class="col-lg-6">
                <div class="card h-100 border-0 shadow-sm hover-card">
                    <div class="card-body p-4">
                        <h5 class="card-title mb-4">
                            <i class="fas fa-mouse-pointer me-2 text-info"></i>Button Variations
                        </h5>
                        
                        <div class="mb-3">
                            <h6>Button Sizes</h6>
                            <div class="d-flex gap-2 mb-3">
                                <button class="btn btn-primary btn-lg">Large</button>
                                <button class="btn btn-secondary">Default</button>
                                <button class="btn btn-success btn-sm">Small</button>
                            </div>
                        </div>
                        
                        <div class="mb-3">
                            <h6>Button Styles</h6>
                            <div class="d-flex flex-wrap gap-2 mb-3">
                                <button class="btn btn-primary">Primary</button>
                                <button class="btn btn-secondary">Secondary</button>
                                <button class="btn btn-success">Success</button>
                                <button class="btn btn-danger">Danger</button>
                                <button class="btn btn-warning">Warning</button>
                                <button class="btn btn-info">Info</button>
                            </div>
                        </div>
                        
                        <div class="mb-3">
                            <h6>Outline Buttons</h6>
                            <div class="d-flex flex-wrap gap-2">
                                <button class="btn btn-outline-primary">Primary</button>
                                <button class="btn btn-outline-success">Success</button>
                                <button class="btn btn-outline-danger">Danger</button>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            
            <!-- Badges & Progress -->
            <div class="col-lg-6">
                <div class="card h-100 border-0 shadow-sm hover-card">
                    <div class="card-body p-4">
                        <h5 class="card-title mb-4">
                            <i class="fas fa-chart-line me-2 text-warning"></i>Badges & Progress
                        </h5>
                        
                        <div class="mb-4">
                            <h6>Badges</h6>
                            <div class="d-flex flex-wrap gap-2 mb-3">
                                <span class="badge bg-primary">Primary</span>
                                <span class="badge bg-secondary">Secondary</span>
                                <span class="badge bg-success">Success</span>
                                <span class="badge bg-danger">Danger</span>
                                <span class="badge bg-warning text-dark">Warning</span>
                                <span class="badge bg-info">Info</span>
                            </div>
                            <div class="d-flex flex-wrap gap-2">
                                <span class="badge rounded-pill bg-primary">Pill</span>
                                <span class="badge rounded-pill bg-success">Pill</span>
                                <span class="badge rounded-pill bg-danger">Pill</span>
                            </div>
                        </div>
                        
                        <div class="mb-3">
                            <h6>Progress Bars</h6>
                            <div class="mb-2">
                                <div class="d-flex justify-content-between mb-1">
                                    <small>HTML/CSS</small>
                                    <small>90%</small>
                                </div>
                                <div class="progress" style="height: 10px;">
                                    <div class="progress-bar bg-success" style="width: 90%"></div>
                                </div>
                            </div>
                            <div class="mb-2">
                                <div class="d-flex justify-content-between mb-1">
                                    <small>JavaScript</small>
                                    <small>75%</small>
                                </div>
                                <div class="progress" style="height: 10px;">
                                    <div class="progress-bar bg-info" style="width: 75%"></div>
                                </div>
                            </div>
                            <div class="mb-2">
                                <div class="d-flex justify-content-between mb-1">
                                    <small>PHP</small>
                                    <small>60%</small>
                                </div>
                                <div class="progress" style="height: 10px;">
                                    <div class="progress-bar bg-warning" style="width: 60%"></div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>

<!-- Statistics Section -->
<section class="py-5 mb-5 bg-gradient">
    <div class="container">
        <div class="text-center mb-5">
            <h2 class="display-5 fw-bold mb-3 text-white">Live Statistics</h2>
            <p class="lead text-white-50">Real-time metrics and performance indicators</p>
        </div>
        
        <div class="row g-4">
            <div class="col-md-3">
                <div class="text-center stat-card">
                    <div class="stat-number text-primary fw-bold display-4 mb-2" data-target="1234">0</div>
                    <p class="text-white mb-0">Active Users</p>
                </div>
            </div>
            <div class="col-md-3">
                <div class="text-center stat-card">
                    <div class="stat-number text-success fw-bold display-4 mb-2" data-target="5678">0</div>
                    <p class="text-white mb-0">Transactions</p>
                </div>
            </div>
            <div class="col-md-3">
                <div class="text-center stat-card">
                    <div class="stat-number text-warning fw-bold display-4 mb-2" data-target="910">0</div>
                    <p class="text-white mb-0">Products</p>
                </div>
            </div>
            <div class="col-md-3">
                <div class="text-center stat-card">
                    <div class="stat-number text-info fw-bold display-4 mb-2" data-target="99">0</div>
                    <p class="text-white mb-0">Satisfaction %</p>
                </div>
            </div>
        </div>
    </div>
</section>

<!-- Testimonials -->
<section class="py-5 mb-5">
    <div class="container">
        <div class="text-center mb-5">
            <h2 class="display-5 fw-bold mb-3">User Testimonials</h2>
            <p class="lead text-muted">What our users say about our platform</p>
        </div>
        
        <div class="row g-4">
            <div class="col-md-4">
                <div class="card h-100 border-0 shadow-sm hover-card">
                    <div class="card-body p-4">
                        <div class="mb-3">
                            <i class="fas fa-star text-warning"></i>
                            <i class="fas fa-star text-warning"></i>
                            <i class="fas fa-star text-warning"></i>
                            <i class="fas fa-star text-warning"></i>
                            <i class="fas fa-star text-warning"></i>
                        </div>
                        <p class="mb-3">"Exceptional user experience with elegant design and smooth interactions. Highly recommended!"</p>
                        <div class="d-flex align-items-center">
                            <div class="avatar-circle bg-primary text-white me-3">
                                <i class="fas fa-user"></i>
                            </div>
                            <div>
                                <h6 class="mb-0">John Doe</h6>
                                <small class="text-muted">Product Manager</small>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            
            <div class="col-md-4">
                <div class="card h-100 border-0 shadow-sm hover-card">
                    <div class="card-body p-4">
                        <div class="mb-3">
                            <i class="fas fa-star text-warning"></i>
                            <i class="fas fa-star text-warning"></i>
                            <i class="fas fa-star text-warning"></i>
                            <i class="fas fa-star text-warning"></i>
                            <i class="fas fa-star text-warning"></i>
                        </div>
                        <p class="mb-3">"Beautiful interface with intuitive navigation. Makes complex tasks feel simple and enjoyable."</p>
                        <div class="d-flex align-items-center">
                            <div class="avatar-circle bg-success text-white me-3">
                                <i class="fas fa-user"></i>
                            </div>
                            <div>
                                <h6 class="mb-0">Jane Smith</h6>
                                <small class="text-muted">UX Designer</small>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            
            <div class="col-md-4">
                <div class="card h-100 border-0 shadow-sm hover-card">
                    <div class="card-body p-4">
                        <div class="mb-3">
                            <i class="fas fa-star text-warning"></i>
                            <i class="fas fa-star text-warning"></i>
                            <i class="fas fa-star text-warning"></i>
                            <i class="fas fa-star text-warning"></i>
                            <i class="fas fa-star text-warning"></i>
                        </div>
                        <p class="mb-3">"Outstanding performance and attention to detail. This platform sets the standard for excellence."</p>
                        <div class="d-flex align-items-center">
                            <div class="avatar-circle bg-warning text-white me-3">
                                <i class="fas fa-user"></i>
                            </div>
                            <div>
                                <h6 class="mb-0">Mike Johnson</h6>
                                <small class="text-muted">Developer</small>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>

<!-- Call to Action -->
<section class="py-5 text-center">
    <div class="container">
        <div class="row justify-content-center">
            <div class="col-lg-8">
                <h2 class="display-5 fw-bold mb-4">Ready to Get Started?</h2>
                <p class="lead mb-4">Experience the power and beauty of our modern platform today.</p>
                <div class="d-flex justify-content-center gap-3">
                    <button class="btn btn-primary btn-lg">
                        <i class="fas fa-rocket me-2"></i>Launch Demo
                    </button>
                    <button class="btn btn-outline-primary btn-lg">
                        <i class="fas fa-book me-2"></i>View Documentation
                    </button>
                </div>
            </div>
        </div>
    </div>
</section>

<!-- Modern Theme Styles -->
<style>
/* Modern Gradient Theme */
:root {
    --primary-gradient: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
    --secondary-gradient: linear-gradient(135deg, #f093fb 0%, #f5576c 100%);
    --success-gradient: linear-gradient(135deg, #4facfe 0%, #00f2fe 100%);
    --warning-gradient: linear-gradient(135deg, #43e97b 0%, #38f9d7 100%);
    --dark-gradient: linear-gradient(135deg, #30cfd0 0%, #330867 100%);
}

/* Hero Section */
.hero-section {
    background: var(--primary-gradient);
    color: #ffffff;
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
    background: url('data:image/svg+xml,<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 100 100"><defs><pattern id="modern-grid" width="20" height="20" patternUnits="userSpaceOnUse"><path d="M 20 0 L 0 0 0 20 M 10 0 L 10 20 M 0 10 L 20 10" fill="none" stroke="rgba(255, 255, 255, 0.1)" stroke-width="0.5"/></pattern></defs><rect width="100" height="100" fill="url(%23modern-grid)"/></svg>');
    opacity: 0.3;
    animation: float 20s ease-in-out infinite;
}

.hero-section::after {
    content: '';
    position: absolute;
    top: 0;
    left: 0;
    right: 0;
    bottom: 0;
    background: radial-gradient(circle at 50% 50%, rgba(255, 255, 255, 0.1) 0%, transparent 70%);
    animation: pulse 4s ease-in-out infinite;
}

/* Card Styles */
.hover-card {
    transition: all 0.4s cubic-bezier(0.175, 0.885, 0.32, 1.275);
    border-radius: 16px;
    background: #ffffff;
    border: 1px solid rgba(102, 126, 234, 0.1);
    position: relative;
    overflow: hidden;
    box-shadow: 0 10px 30px rgba(0, 0, 0, 0.1);
}

.hover-card::before {
    content: '';
    position: absolute;
    top: 0;
    left: -100%;
    width: 100%;
    height: 100%;
    background: linear-gradient(90deg, transparent, rgba(255, 255, 255, 0.4), transparent);
    transition: left 0.5s;
}

.hover-card:hover::before {
    left: 100%;
}

.hover-card:hover {
    transform: translateY(-10px) scale(1.02);
    box-shadow: 0 20px 40px rgba(102, 126, 234, 0.2);
    border-color: rgba(102, 126, 234, 0.3);
}

/* Feature Icon */
.feature-icon {
    width: 80px;
    height: 80px;
    margin: 0 auto;
    display: flex;
    align-items: center;
    justify-content: center;
    border-radius: 20px;
    background: var(--success-gradient);
    transition: all 0.4s cubic-bezier(0.175, 0.885, 0.32, 1.275);
    position: relative;
    overflow: hidden;
    box-shadow: 0 10px 25px rgba(79, 172, 254, 0.3);
}

.feature-icon:hover {
    transform: scale(1.1) rotate(5deg);
    box-shadow: 0 15px 35px rgba(79, 172, 254, 0.4);
}

/* Avatar Circle */
.avatar-circle {
    width: 50px;
    height: 50px;
    border-radius: 50%;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 1.2rem;
    transition: all 0.3s ease;
    position: relative;
    overflow: hidden;
    background: var(--primary-gradient);
    box-shadow: 0 5px 15px rgba(102, 126, 234, 0.3);
}

.avatar-circle:hover {
    transform: scale(1.1);
    box-shadow: 0 8px 25px rgba(102, 126, 234, 0.4);
}

/* Buttons */
.btn {
    border-radius: 10px;
    font-weight: 600;
    transition: all 0.3s ease;
    position: relative;
    overflow: hidden;
}

.btn-primary {
    background: var(--primary-gradient);
    border: none;
}

.btn-primary:hover {
    transform: translateY(-2px);
    box-shadow: 0 10px 25px rgba(102, 126, 234, 0.3);
}

.btn-success {
    background: var(--success-gradient);
    border: none;
}

.btn-success:hover {
    transform: translateY(-2px);
    box-shadow: 0 10px 25px rgba(79, 172, 254, 0.3);
}

/* Progress Bars */
.progress {
    border-radius: 10px;
    overflow: hidden;
    background-color: rgba(0, 0, 0, 0.1);
}

.progress-bar {
    border-radius: 10px;
    transition: width 1.5s ease-in-out;
}

/* Statistics */
.stat-number {
    font-size: 3rem;
    font-weight: 700;
    background: var(--primary-gradient);
    -webkit-background-clip: text;
    -webkit-text-fill-color: transparent;
    background-clip: text;
    position: relative;
}

.stat-card {
    padding: 2rem;
    border-radius: 20px;
    background: rgba(255, 255, 255, 0.1);
    backdrop-filter: blur(10px);
    border: 1px solid rgba(255, 255, 255, 0.2);
    transition: all 0.3s ease;
}

.stat-card:hover {
    transform: translateY(-5px);
    background: rgba(255, 255, 255, 0.15);
}

/* Background Gradient */
.bg-gradient {
    background: var(--dark-gradient);
    position: relative;
}

.bg-gradient::before {
    content: '';
    position: absolute;
    top: 0;
    left: 0;
    right: 0;
    bottom: 0;
    background: url('data:image/svg+xml,<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 100 100"><defs><pattern id="stats-grid" width="30" height="30" patternUnits="userSpaceOnUse"><circle cx="15" cy="15" r="1" fill="rgba(255, 255, 255, 0.1)"/></pattern></defs><rect width="100" height="100" fill="url(%23stats-grid)"/></svg>');
    opacity: 0.3;
}

/* Form Controls */
.form-control, .form-select {
    border-radius: 10px;
    border: 2px solid rgba(102, 126, 234, 0.2);
    transition: all 0.3s ease;
}

.form-control:focus, .form-select:focus {
    border-color: #667eea;
    box-shadow: 0 0 0 0.2rem rgba(102, 126, 234, 0.25);
}

/* Dropdowns */
.dropdown-menu {
    border-radius: 12px;
    border: none;
    box-shadow: 0 10px 30px rgba(0, 0, 0, 0.1);
    padding: 0.5rem;
}

.dropdown-item {
    border-radius: 8px;
    transition: all 0.2s ease;
}

.dropdown-item:hover {
    background: var(--primary-gradient);
    color: white;
    transform: translateX(5px);
}

/* Badges */
.badge {
    border-radius: 8px;
    font-weight: 600;
}

/* Animations */
@keyframes float {
    0%, 100% { transform: translateY(0px); }
    50% { transform: translateY(-20px); }
}

@keyframes pulse {
    0%, 100% { transform: scale(1); }
    50% { transform: scale(1.05); }
}

/* Body Background */
body {
    background: linear-gradient(135deg, #f5f7fa 0%, #c3cfe2 100%);
    min-height: 100vh;
    font-family: 'Inter', -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif;
}

/* Dark Theme Support */
[data-theme="dark"] .hover-card {
    background: #2d3748;
    border-color: rgba(102, 126, 234, 0.2);
    color: #ffffff;
}

[data-theme="dark"] .form-control,
[data-theme="dark"] .form-select {
    background: #2d3748;
    border-color: rgba(102, 126, 234, 0.3);
    color: #ffffff;
}

[data-theme="dark"] .dropdown-menu {
    background: #2d3748;
}

[data-theme="dark"] .dropdown-item {
    color: #ffffff;
}

[data-theme="dark"] .dropdown-item:hover {
    background: var(--primary-gradient);
}
</style>

<!-- JavaScript -->
<script>
// Animated Counter
function animateCounter() {
    const counters = document.querySelectorAll('.stat-number');
    
    counters.forEach(counter => {
        const target = parseInt(counter.getAttribute('data-target'));
        const duration = 2000;
        const increment = target / (duration / 16);
        let current = 0;
        
        const updateCounter = () => {
            current += increment;
            if (current < target) {
                counter.textContent = Math.ceil(current);
                requestAnimationFrame(updateCounter);
            } else {
                counter.textContent = target;
            }
        };
        
        updateCounter();
    });
}

// Intersection Observer for animations
document.addEventListener('DOMContentLoaded', function() {
    const observer = new IntersectionObserver((entries) => {
        entries.forEach(entry => {
            if (entry.isIntersecting) {
                animateCounter();
                observer.disconnect();
            }
        });
    });
    
    const statsSection = document.querySelector('.stat-number');
    if (statsSection) {
        observer.observe(statsSection);
    }
    
    // Animate progress bars on scroll
    const progressObserver = new IntersectionObserver((entries) => {
        entries.forEach(entry => {
            if (entry.isIntersecting) {
                const progressBars = entry.target.querySelectorAll('.progress-bar');
                progressBars.forEach(bar => {
                    const width = bar.style.width;
                    bar.style.width = '0';
                    setTimeout(() => {
                        bar.style.width = width;
                    }, 100);
                });
            }
        });
    });
    
    const progressSection = document.querySelector('.progress');
    if (progressSection) {
        progressObserver.observe(progressSection.parentElement);
    }
});

// Interactive button effects
document.querySelectorAll('.btn').forEach(button => {
    button.addEventListener('click', function(e) {
        const ripple = document.createElement('span');
        const rect = this.getBoundingClientRect();
        const size = Math.max(rect.width, rect.height);
        const x = e.clientX - rect.left - size / 2;
        const y = e.clientY - rect.top - size / 2;
        
        ripple.style.width = ripple.style.height = size + 'px';
        ripple.style.left = x + 'px';
        ripple.style.top = y + 'px';
        ripple.classList.add('ripple');
        
        this.appendChild(ripple);
        
        setTimeout(() => {
            ripple.remove();
        }, 600);
    });
});

// Add ripple effect styles
const style = document.createElement('style');
style.textContent = `
    .btn {
        position: relative;
        overflow: hidden;
    }
    
    .ripple {
        position: absolute;
        border-radius: 50%;
        background: rgba(255, 255, 255, 0.5);
        transform: scale(0);
        animation: ripple-animation 0.6s ease-out;
        pointer-events: none;
    }
    
    @keyframes ripple-animation {
        to {
            transform: scale(4);
            opacity: 0;
        }
    }
`;
document.head.appendChild(style);
</script>

<!-- Include Footer -->
<?php require_once 'includes/footer.php'; ?>
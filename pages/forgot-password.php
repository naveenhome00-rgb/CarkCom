<?php
/**
 * Forgot Password Page
 */

$pageTitle = "Forgot Password";
require_once 'config/config.php';

// Initialize variables
$email = '';
$error = '';
$success = '';

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['submit'])) {
    $email = sanitizeInput($_POST['email']);
    
    // Validate email
    if (empty($email)) {
        $error = 'Please enter your email address.';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = 'Please enter a valid email address.';
    } else {
        // Check if email exists in database
        $stmt = $pdo->prepare("SELECT id, username FROM users WHERE email = ?");
        $stmt->execute([$email]);
        $user = $stmt->fetch();
        
        if ($user) {
            // Generate reset token
            $token = bin2hex(random_bytes(32));
            $expiry = date('Y-m-d H:i:s', strtotime('+1 hour'));
            
            // Store reset token in database
            $stmt = $pdo->prepare("UPDATE users SET reset_token = ?, reset_token_expiry = ? WHERE id = ?");
            $stmt->execute([$token, $expiry, $user['id']]);
            
            // Send reset email (in production, use actual email service)
            $resetLink = "http://localhost/CarkCom/index.php?page=reset-password&token=" . $token;
            
            // For demo purposes, we'll store the link in session
            $_SESSION['reset_link'] = $resetLink;
            $_SESSION['reset_email'] = $email;
            
            $success = 'Password reset instructions have been sent to your email address.';
            $email = ''; // Clear email field
        } else {
            // Don't reveal if email exists or not for security
            $success = 'If an account with that email exists, password reset instructions have been sent.';
            $email = ''; // Clear email field
        }
    }
}
?>

<!-- Forgot Password Form -->
<div class="container py-5">
    <div class="row justify-content-center">
        <div class="col-md-6 col-lg-4">
            <div class="card shadow-lg border-0">
                <div class="card-body p-5">
                    <!-- Logo and Title -->
                    <div class="text-center mb-4">
                        <div class="mb-3">
                            <i class="fas fa-lock fa-3x text-primary"></i>
                        </div>
                        <h2 class="card-title fw-bold mb-2">Forgot Password</h2>
                        <p class="text-muted">Enter your email to reset your password</p>
                    </div>

                    <!-- Success Message -->
                    <?php if (!empty($success)): ?>
                        <div class="alert alert-success alert-dismissible fade show" role="alert">
                            <i class="fas fa-check-circle me-2"></i>
                            <?php echo htmlspecialchars($success); ?>
                            <?php if (isset($_SESSION['reset_link'])): ?>
                                <br><small class="d-block mt-2">
                                    <strong>Demo Mode:</strong> 
                                    <a href="<?php echo htmlspecialchars($_SESSION['reset_link']); ?>" class="alert-link">
                                        Click here for reset link
                                    </a>
                                </small>
                            <?php endif; ?>
                            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                        </div>
                    <?php endif; ?>

                    <!-- Error Message -->
                    <?php if (!empty($error)): ?>
                        <div class="alert alert-danger alert-dismissible fade show" role="alert">
                            <i class="fas fa-exclamation-triangle me-2"></i>
                            <?php echo htmlspecialchars($error); ?>
                            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                        </div>
                    <?php endif; ?>

                    <!-- Forgot Password Form -->
                    <?php if (empty($success)): ?>
                        <form method="POST" action="index.php?page=forgot-password">
                            <div class="mb-4">
                                <label for="email" class="form-label fw-semibold">
                                    <i class="fas fa-envelope me-2"></i>Email Address
                                </label>
                                <input type="email" 
                                       class="form-control form-control-lg" 
                                       id="email" 
                                       name="email" 
                                       value="<?php echo htmlspecialchars($email); ?>"
                                       placeholder="Enter your email address"
                                       required
                                       autocomplete="email">
                                <div class="form-text">
                                    We'll send you a link to reset your password.
                                </div>
                            </div>

                            <div class="d-grid gap-3">
                                <button type="submit" 
                                        name="submit" 
                                        class="btn btn-primary btn-lg">
                                    <i class="fas fa-paper-plane me-2"></i>
                                    Send Reset Link
                                </button>
                                
                                <a href="index.php?page=login" 
                                   class="btn btn-outline-secondary btn-lg">
                                    <i class="fas fa-arrow-left me-2"></i>
                                    Back to Login
                                </a>
                            </div>
                        </form>
                    <?php else: ?>
                        <!-- Return to Login Button -->
                        <div class="d-grid">
                            <a href="index.php?page=login" 
                               class="btn btn-primary btn-lg">
                                <i class="fas fa-sign-in-alt me-2"></i>
                                Return to Login
                            </a>
                        </div>
                    <?php endif; ?>

                    <!-- Additional Help -->
                    <div class="text-center mt-4">
                        <small class="text-muted">
                            <i class="fas fa-question-circle me-1"></i>
                            Need help? 
                            <a href="index.php?page=contact" class="text-decoration-none">Contact Support</a>
                        </small>
                    </div>
                </div>
            </div>

            <!-- Security Notice -->
            <div class="text-center mt-4">
                <small class="text-muted">
                    <i class="fas fa-shield-alt me-1"></i>
                    Your information is secure and encrypted
                </small>
            </div>
        </div>
    </div>
</div>

<style>
/* Forgot Password Page Styles */
.card {
    border-radius: 15px;
    overflow: hidden;
    border: 1px solid #e0e0e0;
}

.card-body {
    background: linear-gradient(135deg, #ffffff 0%, #f8f9fa 100%);
}

.fa-lock {
    background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
    -webkit-background-clip: text;
    -webkit-text-fill-color: transparent;
    background-clip: text;
}

.form-control {
    border-radius: 10px;
    border: 2px solid #e0e0e0;
    transition: all 0.3s ease;
    padding: 12px 15px;
}

.form-control:focus {
    border-color: #667eea;
    box-shadow: 0 0 0 0.2rem rgba(102, 126, 234, 0.25);
}

.btn-primary {
    background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
    border: none;
    border-radius: 10px;
    padding: 12px;
    font-weight: 600;
    transition: all 0.3s ease;
}

.btn-primary:hover {
    transform: translateY(-2px);
    box-shadow: 0 8px 25px rgba(102, 126, 234, 0.3);
}

.btn-outline-secondary {
    border-radius: 10px;
    padding: 12px;
    font-weight: 600;
    transition: all 0.3s ease;
}

.btn-outline-secondary:hover {
    transform: translateY(-2px);
}

.alert {
    border-radius: 10px;
    border: none;
    animation: slideIn 0.3s ease;
}

@keyframes slideIn {
    from {
        opacity: 0;
        transform: translateY(-10px);
    }
    to {
        opacity: 1;
        transform: translateY(0);
    }
}

.form-text {
    color: #6c757d;
    font-size: 0.875rem;
}

.card-title {
    color: #2c3e50;
}

.text-muted {
    color: #6c757d !important;
}

/* Dark Theme Styles */
[data-theme="dark"] .card {
    background: linear-gradient(135deg, #2d3748 0%, #1a202c 100%) !important;
    border: 1px solid #4a5568 !important;
    color: #e2e8f0 !important;
}

[data-theme="dark"] .card-body {
    background: transparent !important;
}

[data-theme="dark"] .card-title {
    color: #e2e8f0 !important;
}

[data-theme="dark"] .form-control {
    background: linear-gradient(135deg, #2d3748 0%, #1a202c 100%) !important;
    border: 2px solid #4a5568 !important;
    color: #e2e8f0 !important;
}

[data-theme="dark"] .form-control:focus {
    background: #2d3748 !important;
    border-color: #667eea !important;
    color: #e2e8f0 !important;
    box-shadow: 0 0 0 0.2rem rgba(102, 126, 234, 0.25) !important;
}

[data-theme="dark"] .form-control::placeholder {
    color: #a0aec0 !important;
}

[data-theme="dark"] .form-text {
    color: #a0aec0 !important;
}

[data-theme="dark"] .btn-primary {
    background: linear-gradient(135deg, #667eea 0%, #764ba2 100%) !important;
    border: none !important;
    color: #ffffff !important;
}

[data-theme="dark"] .btn-primary:hover {
    background: linear-gradient(135deg, #5a6fd8 0%, #6b5b95 100%) !important;
    transform: translateY(-2px);
    box-shadow: 0 8px 25px rgba(102, 126, 234, 0.3) !important;
}

[data-theme="dark"] .btn-outline-secondary {
    border: 2px solid #4a5568 !important;
    color: #e2e8f0 !important;
}

[data-theme="dark"] .btn-outline-secondary:hover {
    background: linear-gradient(135deg, #4a5568 0%, #2d3748 100%) !important;
    border-color: #718096 !important;
    color: #e2e8f0 !important;
    transform: translateY(-2px);
}

[data-theme="dark"] .form-control[readonly], 
[data-theme="dark"] .form-control[disabled] {
    background: linear-gradient(135deg, #4a5568 0%, #2d3748 100%) !important;
    color: #a0aec0 !important;
    opacity: 1 !important;
}

[data-theme="dark"] .alert-success {
    background: linear-gradient(135deg, #2d5a3d 0%, #1a3d2e 100%) !important;
    border: 1px solid #38a169 !important;
    color: #c6f6d5 !important;
}

[data-theme="dark"] .alert-danger {
    background: linear-gradient(135deg, #5a2d2d 0%, #3d1a1a 100%) !important;
    border: 1px solid #e53e3e !important;
    color: #fed7d7 !important;
}

[data-theme="dark"] .fa-lock {
    background: linear-gradient(135deg, #667eea 0%, #764ba2 100%) !important;
    -webkit-background-clip: text !important;
    -webkit-text-fill-color: transparent !important;
    background-clip: text !important;
}

[data-theme="dark"] .text-muted {
    color: #a0aec0 !important;
}

[data-theme="dark"] body {
    background: linear-gradient(135deg, #1a202c 0%, #2d3748 50%, #4a5568 100%) !important;
    color: #e2e8f0 !important;
}

/* Dark theme for input group buttons */
[data-theme="dark"] .input-group .btn {
    background: linear-gradient(135deg, #4a5568 0%, #2d3748 100%) !important;
    border: 2px solid #4a5568 !important;
    color: #e2e8f0 !important;
}

[data-theme="dark"] .input-group .btn:hover {
    background: linear-gradient(135deg, #718096 0%, #4a5568 100%) !important;
    border-color: #718096 !important;
}

/* Responsive adjustments */
@media (max-width: 768px) {
    .container {
        padding: 2rem 1rem;
    }
    
    .card-body {
        padding: 2rem !important;
    }
}
</style>

<script>
// Form validation and UX enhancements
document.addEventListener('DOMContentLoaded', function() {
    const form = document.querySelector('form');
    const emailInput = document.getElementById('email');
    const submitBtn = document.querySelector('button[type="submit"]');
    
    // Email validation feedback
    emailInput.addEventListener('input', function() {
        const email = this.value;
        const isValid = /^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(email);
        
        if (email && !isValid) {
            this.classList.add('is-invalid');
            this.classList.remove('is-valid');
        } else if (email && isValid) {
            this.classList.add('is-valid');
            this.classList.remove('is-invalid');
        } else {
            this.classList.remove('is-valid', 'is-invalid');
        }
    });
    
    // Form submission loading state
    if (form) {
        form.addEventListener('submit', function() {
            if (submitBtn) {
                submitBtn.disabled = true;
                submitBtn.innerHTML = '<i class="fas fa-spinner fa-spin me-2"></i>Sending...';
            }
        });
    }
    
    // Auto-dismiss success messages after 10 seconds
    const successAlert = document.querySelector('.alert-success');
    if (successAlert) {
        setTimeout(() => {
            const bsAlert = new bootstrap.Alert(successAlert);
            bsAlert.close();
        }, 10000);
    }
});
</script>

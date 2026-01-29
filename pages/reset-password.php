<?php
/**
 * Reset Password Page
 */

$pageTitle = "Reset Password";
require_once 'config/config.php';

// Initialize variables
$token = isset($_GET['token']) ? sanitizeInput($_GET['token']) : '';
$password = '';
$confirmPassword = '';
$error = '';
$success = '';

// Verify token
$validToken = false;
$userEmail = '';

if (!empty($token)) {
    $stmt = $pdo->prepare("SELECT id, email, reset_token_expiry FROM users WHERE reset_token = ?");
    $stmt->execute([$token]);
    $user = $stmt->fetch();
    
    if ($user && strtotime($user['reset_token_expiry']) > time()) {
        $validToken = true;
        $userEmail = $user['email'];
    } else {
        $error = 'Invalid or expired reset token. Please request a new password reset.';
    }
} else {
    $error = 'Reset token is required.';
}

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['submit']) && $validToken) {
    $password = sanitizeInput($_POST['password']);
    $confirmPassword = sanitizeInput($_POST['confirm_password']);
    
    // Validate passwords
    if (empty($password)) {
        $error = 'Please enter a new password.';
    } elseif (strlen($password) < 8) {
        $error = 'Password must be at least 8 characters long.';
    } elseif ($password !== $confirmPassword) {
        $error = 'Passwords do not match.';
    } else {
        // Hash the new password
        $hashedPassword = password_hash($password, PASSWORD_DEFAULT);
        
        // Update password and clear reset token
        $stmt = $pdo->prepare("UPDATE users SET password = ?, reset_token = NULL, reset_token_expiry = NULL WHERE reset_token = ?");
        $stmt->execute([$hashedPassword, $token]);
        
        $success = 'Your password has been successfully reset. You can now login with your new password.';
        
        // Clear form
        $password = '';
        $confirmPassword = '';
    }
}
?>

<!-- Reset Password Form -->
<div class="container py-5">
    <div class="row justify-content-center">
        <div class="col-md-6 col-lg-4">
            <div class="card shadow-lg border-0">
                <div class="card-body p-5">
                    <!-- Logo and Title -->
                    <div class="text-center mb-4">
                        <div class="mb-3">
                            <i class="fas fa-key fa-3x text-success"></i>
                        </div>
                        <h2 class="card-title fw-bold mb-2">Reset Password</h2>
                        <p class="text-muted">Create your new password</p>
                    </div>

                    <!-- Success Message -->
                    <?php if (!empty($success)): ?>
                        <div class="alert alert-success alert-dismissible fade show" role="alert">
                            <i class="fas fa-check-circle me-2"></i>
                            <?php echo htmlspecialchars($success); ?>
                            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                        </div>
                        
                        <!-- Login Button -->
                        <div class="d-grid">
                            <a href="index.php?page=login" class="btn btn-primary btn-lg">
                                <i class="fas fa-sign-in-alt me-2"></i>
                                Go to Login
                            </a>
                        </div>
                    <?php endif; ?>

                    <!-- Error Message -->
                    <?php if (!empty($error)): ?>
                        <div class="alert alert-danger alert-dismissible fade show" role="alert">
                            <i class="fas fa-exclamation-triangle me-2"></i>
                            <?php echo htmlspecialchars($error); ?>
                            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                        </div>
                        
                        <!-- Request New Reset Link -->
                        <div class="d-grid">
                            <a href="index.php?page=forgot-password" class="btn btn-outline-primary btn-lg">
                                <i class="fas fa-redo me-2"></i>
                                Request New Reset Link
                            </a>
                        </div>
                    <?php endif; ?>

                    <!-- Reset Password Form -->
                    <?php if ($validToken && empty($success)): ?>
                        <form method="POST" action="index.php?page=reset-password&token=<?php echo htmlspecialchars($token); ?>">
                            <div class="mb-3">
                                <label for="email" class="form-label fw-semibold">
                                    <i class="fas fa-envelope me-2"></i>Email Address
                                </label>
                                <input type="email" 
                                       class="form-control" 
                                       id="email" 
                                       value="<?php echo htmlspecialchars($userEmail); ?>"
                                       readonly
                                       disabled>
                                <div class="form-text">
                                    This is the email associated with your account.
                                </div>
                            </div>

                            <div class="mb-3">
                                <label for="password" class="form-label fw-semibold">
                                    <i class="fas fa-lock me-2"></i>New Password
                                </label>
                                <div class="input-group">
                                    <input type="password" 
                                           class="form-control form-control-lg" 
                                           id="password" 
                                           name="password" 
                                           value="<?php echo htmlspecialchars($password); ?>"
                                           placeholder="Enter new password"
                                           required
                                           autocomplete="new-password">
                                    <button class="btn btn-outline-secondary" type="button" id="togglePassword">
                                        <i class="fas fa-eye"></i>
                                    </button>
                                </div>
                                <div class="form-text">
                                    Password must be at least 8 characters long.
                                </div>
                            </div>

                            <div class="mb-4">
                                <label for="confirm_password" class="form-label fw-semibold">
                                    <i class="fas fa-lock me-2"></i>Confirm Password
                                </label>
                                <div class="input-group">
                                    <input type="password" 
                                           class="form-control form-control-lg" 
                                           id="confirm_password" 
                                           name="confirm_password" 
                                           value="<?php echo htmlspecialchars($confirmPassword); ?>"
                                           placeholder="Confirm new password"
                                           required
                                           autocomplete="new-password">
                                    <button class="btn btn-outline-secondary" type="button" id="toggleConfirmPassword">
                                        <i class="fas fa-eye"></i>
                                    </button>
                                </div>
                            </div>

                            <!-- Password Strength Indicator -->
                            <div class="mb-4">
                                <div class="d-flex justify-content-between align-items-center mb-2">
                                    <small class="text-muted">Password Strength:</small>
                                    <small id="strengthText" class="text-muted">Enter password</small>
                                </div>
                                <div class="progress" style="height: 5px;">
                                    <div id="strengthBar" class="progress-bar" role="progressbar" style="width: 0%"></div>
                                </div>
                            </div>

                            <div class="d-grid gap-3">
                                <button type="submit" 
                                        name="submit" 
                                        class="btn btn-success btn-lg">
                                    <i class="fas fa-check me-2"></i>
                                    Reset Password
                                </button>
                                
                                <a href="index.php?page=login" 
                                   class="btn btn-outline-secondary btn-lg">
                                    <i class="fas fa-times me-2"></i>
                                    Cancel
                                </a>
                            </div>
                        </form>
                    <?php endif; ?>

                    <!-- Security Notice -->
                    <div class="text-center mt-4">
                        <small class="text-muted">
                            <i class="fas fa-shield-alt me-1"></i>
                            Your connection is secure and encrypted
                        </small>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<style>
/* Reset Password Page Styles */
.card {
    border-radius: 15px;
    overflow: hidden;
    border: 1px solid #e0e0e0;
}

.card-body {
    background: linear-gradient(135deg, #ffffff 0%, #f8f9fa 100%);
}

.fa-key {
    background: linear-gradient(135deg, #28a745 0%, #20c997 100%);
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
    border-color: #28a745;
    box-shadow: 0 0 0 0.2rem rgba(40, 167, 69, 0.25);
}

.btn-success {
    background: linear-gradient(135deg, #28a745 0%, #20c997 100%);
    border: none;
    border-radius: 10px;
    padding: 12px;
    font-weight: 600;
    transition: all 0.3s ease;
}

.btn-success:hover {
    transform: translateY(-2px);
    box-shadow: 0 8px 25px rgba(40, 167, 69, 0.3);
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

.progress {
    background-color: #e9ecef;
    border-radius: 5px;
}

.progress-bar {
    transition: width 0.3s ease;
}

.strength-weak { background-color: #dc3545; }
.strength-fair { background-color: #ffc107; }
.strength-good { background-color: #28a745; }
.strength-strong { background-color: #007bff; }

.input-group .btn {
    border-radius: 0 10px 10px 0;
}

.form-control[readonly], .form-control[disabled] {
    background-color: #f8f9fa;
    opacity: 1;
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
    border-color: #28a745 !important;
    color: #e2e8f0 !important;
    box-shadow: 0 0 0 0.2rem rgba(40, 167, 69, 0.25) !important;
}

[data-theme="dark"] .form-control::placeholder {
    color: #a0aec0 !important;
}

[data-theme="dark"] .form-text {
    color: #a0aec0 !important;
}

[data-theme="dark"] .btn-success {
    background: linear-gradient(135deg, #28a745 0%, #20c997 100%) !important;
    border: none !important;
    color: #ffffff !important;
}

[data-theme="dark"] .btn-success:hover {
    background: linear-gradient(135deg, #218838 0%, #1e7e34 100%) !important;
    transform: translateY(-2px);
    box-shadow: 0 8px 25px rgba(40, 167, 69, 0.3) !important;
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

[data-theme="dark"] .fa-key {
    background: linear-gradient(135deg, #28a745 0%, #20c997 100%) !important;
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

[data-theme="dark"] .progress {
    background-color: #4a5568 !important;
}

[data-theme="dark"] .strength-weak { background-color: #e53e3e !important; }
[data-theme="dark"] .strength-fair { background-color: #ffc107 !important; }
[data-theme="dark"] .strength-good { background-color: #28a745 !important; }
[data-theme="dark"] .strength-strong { background-color: #007bff !important; }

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
</style>

<script>
document.addEventListener('DOMContentLoaded', function() {
    const form = document.querySelector('form');
    const passwordInput = document.getElementById('password');
    const confirmPasswordInput = document.getElementById('confirm_password');
    const togglePasswordBtn = document.getElementById('togglePassword');
    const toggleConfirmPasswordBtn = document.getElementById('toggleConfirmPassword');
    const strengthBar = document.getElementById('strengthBar');
    const strengthText = document.getElementById('strengthText');
    const submitBtn = document.querySelector('button[type="submit"]');
    
    // Password visibility toggle
    togglePasswordBtn?.addEventListener('click', function() {
        const type = passwordInput.type === 'password' ? 'text' : 'password';
        passwordInput.type = type;
        this.innerHTML = type === 'password' ? '<i class="fas fa-eye"></i>' : '<i class="fas fa-eye-slash"></i>';
    });
    
    toggleConfirmPasswordBtn?.addEventListener('click', function() {
        const type = confirmPasswordInput.type === 'password' ? 'text' : 'password';
        confirmPasswordInput.type = type;
        this.innerHTML = type === 'password' ? '<i class="fas fa-eye"></i>' : '<i class="fas fa-eye-slash"></i>';
    });
    
    // Password strength checker
    passwordInput?.addEventListener('input', function() {
        const password = this.value;
        let strength = 0;
        let strengthText = '';
        let strengthClass = '';
        
        if (password.length >= 8) strength++;
        if (password.match(/[a-z]/) && password.match(/[A-Z]/)) strength++;
        if (password.match(/[0-9]/)) strength++;
        if (password.match(/[^a-zA-Z0-9]/)) strength++;
        
        switch (strength) {
            case 0:
            case 1:
                strengthText = 'Weak';
                strengthClass = 'strength-weak';
                break;
            case 2:
                strengthText = 'Fair';
                strengthClass = 'strength-fair';
                break;
            case 3:
                strengthText = 'Good';
                strengthClass = 'strength-good';
                break;
            case 4:
                strengthText = 'Strong';
                strengthClass = 'strength-strong';
                break;
        }
        
        strengthBar.style.width = (strength * 25) + '%';
        strengthBar.className = 'progress-bar ' + strengthClass;
        document.getElementById('strengthText').textContent = strengthText;
        document.getElementById('strengthText').className = 'text-' + (strength >= 2 ? 'success' : 'warning');
    });
    
    // Password confirmation validation
    confirmPasswordInput?.addEventListener('input', function() {
        if (this.value && this.value !== passwordInput.value) {
            this.classList.add('is-invalid');
            this.classList.remove('is-valid');
        } else if (this.value && this.value === passwordInput.value) {
            this.classList.add('is-valid');
            this.classList.remove('is-invalid');
        } else {
            this.classList.remove('is-valid', 'is-invalid');
        }
    });
    
    // Form submission
    if (form) {
        form.addEventListener('submit', function(e) {
            if (passwordInput.value !== confirmPasswordInput.value) {
                e.preventDefault();
                confirmPasswordInput.classList.add('is-invalid');
                return false;
            }
            
            if (submitBtn) {
                submitBtn.disabled = true;
                submitBtn.innerHTML = '<i class="fas fa-spinner fa-spin me-2"></i>Resetting...';
            }
        });
    }
});
</script>

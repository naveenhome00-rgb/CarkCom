<?php
$pageTitle = "Contact Us";
require_once 'config/config.php';

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['submit_contact'])) {
    $name = sanitizeInput($_POST['name']);
    $email = sanitizeInput($_POST['email']);
    $subject = sanitizeInput($_POST['subject']);
    $message = sanitizeInput($_POST['message']);
    
    // Validate email
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        header("Location: index.php?page=contact&error=email_invalid");
        exit;
    }
    
    // Send email (in a real implementation, you would use PHP's mail function)
    $to = ADMIN_EMAIL;
    $subject = "Contact Form: $subject";
    $headers = "From: $name <$email>\r\n";
    $headers .= "Reply-To: $to\r\n";
    $headers .= "Content-Type: text/plain; charset=UTF-8\r\n";
    
    $emailBody = "Name: $name\n";
    $emailBody .= "Email: $email\n";
    $emailBody .= "Subject: $subject\n\n";
    $emailBody .= "Message:\n$message\n";
    
    $success = mail($to, $subject, $emailBody, $headers);
    
    if ($success) {
        header("Location: index.php?page=contact&success=1");
        exit;
    } else {
        header("Location: index.php?page=contact&error=send_failed");
        exit;
    }
}

// Get success/error messages
$success = isset($_GET['success']);
$error =isset($_GET['error']);
?>

<!-- Page Header -->
<section class="py-5 bg-light">
    <div class="container">
        <div class="row align-items-center">
            <div class="col-lg-6">
                <h1 class="display-4 fw-bold mb-4">Contact Us</h1>
                <p class="lead">Get in touch with our team</p>
            </div>
            <div class="col-lg-6">
                <div class="text-center">
                    <i class="fas fa-envelope fa-5x text-primary mb-3"></i>
                    <h3>We're Here to Help</h3>
                    <p class="lead">Reach out to us anytime!</p>
                </div>
            </div>
        </div>
    </div>
</section>

<!-- Contact Information -->
<section class="py-5">
    <div class="container">
        <?php if ($success): ?>
            <div class="alert alert-success alert-dismissible fade show" role="alert">
                <i class="fas fa-check-circle me-2"></i>
                Your message has been sent successfully! We'll get back to you soon.
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        <?php endif; ?>

        <?php if ($error): ?>
            <div class="alert alert-danger alert-dismissible fade show" role="alert">
                <i class="fas fa-exclamation-triangle me-2"></i>
                <?php
                switch ($error) {
                    case 'email_invalid': echo 'Please enter a valid email address.'; break;
                    case 'send_failed': echo 'Sorry, there was an error sending your message. Please try again.'; break;
                    default: echo 'An error occurred. Please try again.'; break;
                }
                ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        <?php endif; ?>

        <div class="row">
            <!-- Contact Form -->
            <div class="col-lg-8 mb-4">
                <div class="card">
                    <div class="card-header">
                        <h5 class="card-title mb-0">Send us a Message</h5>
                    </div>
                    <div class="card-body">
                        <form method="POST">
                            <div class="row">
                                <div class="col-md-6">
                                    <div class="mb-3">
                                        <label for="name" class="form-label">Your Name *</label>
                                        <input type="text" name="name" id="name" class="form-control" required>
                                    </div>
                                </div>
                                <div class="col-md-6">
                                    <div class="mb-3">
                                        <label for="email" class="form-label">Email Address *</label>
                                        <input type="email" name="email" id="email" class="form-control" required>
                                    </div>
                                </div>
                            </div>
                            
                            <div class="mb-3">
                                <label for="subject" class="form-label">Subject *</label>
                                <input type="text" name="subject" id="subject" class="form-control" required>
                            </div>
                            
                            <div class="mb-3">
                                <label for="message" class="form-label">Message *</label>
                                <textarea name="message" id="message" class="form-control" rows="5" required></textarea>
                            </div>
                            
                            <div class="text-center">
                                <button type="submit" name="submit_contact" class="btn btn-primary btn-lg">
                                    <i class="fas fa-paper-plane me-2"></i> Send Message
                                </button>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
            
            <!-- Contact Information -->
            <div class="col-lg-4 mb-4">
                <div class="card">
                    <div class="card-header">
                        <h5 class="card-title mb-0">Contact Information</h5>
                    </div>
                    <div class="card-body">
                        <div class="mb-3">
                            <h6><i class="fas fa-map-marker-alt me-2"></i>Address</h6>
                            <p>
                                CarkCom Office<br>
                                123, MG Road, 4th Floor<br>
                                Mumbai, Maharashtra 400001<br>
                                India
                            </p>
                        </div>
                        
                        <div class="mb-3">
                            <h6><i class="fas fa-phone me-2"></i>Phone</h6>
                            <p>+91 98765 43210</p>
                        </div>
                        
                        <div class="mb-3">
                            <h6><i class="fas fa-envelope me-2"></i>Email</h6>
                            <p>support@carkcom.com</p>
                        </div>
                        <div class="mb-3">
                            <h6><i class="fas fa-clock me-2"></i>Business Hours</h6>
                            <p>Monday - Friday: 9:00 AM - 6:00 PM</p>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        
        <!-- Contact Methods -->
        <div class="row">
            <div class="col-md-4 mb-4">
                <div class="card">
                    <div class="card-header">
                        <h5 class="card-title mb-0">Connect With Us</h5>
                    </div>
                    <div class="card-body">
                        <div class="d-grid gap-3">
                            <div class="text-center">
                                <a href="#" class="btn btn-outline-primary btn-lg w-100" onclick="makeCall('+91987643210')">
                                    <i class="fas fa-phone me-2"></i> Call Us
                                </a>
                            </div>
                            <div class="text-center">
                                <a href="mailto:support@carkcom.com" class="btn btn-outline-primary btn-lg w-100" onclick="sendEmail('support@carkcom.com')">
                                    <i class="fas fa-envelope me-2"></i> Email Us
                                </a>
                            </div>
                            <div class="text-center">
                                <button type="button" class="btn btn-outline-primary btn-lg w-100" onclick="startLiveChat()">
                                    <i class="fas fa-comments me-2"></i> Live Chat
                                </button>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            
            <div class="col-md-4 mb-4">
                <div class="card">
                    <div class="card-header">
                        <h5 class="card-title mb-0">Follow Us</h5>
                    </div>
                    <div class="card-body">
                        <div class="d-flex justify-content-around align-items-center">
                            <a href="#" class="social-icon social-facebook me-2"><i class="fab fa-facebook"></i></a>
                            <a href="#" class="social-icon social-twitter me-2"><i class="fab fa-twitter"></i></a>
                            <a href="#" class="social-icon social-instagram me-2"><i class="fab fa-instagram"></i></a>
                            <a href="#" class="social-icon social-linkedin me-2"><i class="fab fa-linkedin"></i></a>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- FAQ Section -->
    <section class="py-5 bg-light">
        <div class="container">
            <div class="text-center mb-5">
                <h2 class="display-5 fw-bold">Frequently Asked Questions</h2>
                <p class="lead">Find answers to common questions about CarkCom</p>
            </div>
            
            <div class="row">
                <div class="col-lg-6">
                    <div class="card mb-3">
                        <div class="card-header">
                            <h6 class="mb-0"><i class="fas fa-shipping-fast me-2"></i> What are your shipping options?</h6>
                        </div>
                        <div class="card-body">
                            <p class="mb-0">We offer free shipping on orders above ₹999. Standard delivery takes 5-7 business days, while express delivery takes 2-3 business days for a nominal fee.</p>
                        </div>
                    </div>
                    
                    <div class="card mb-3">
                        <div class="card-header">
                            <h6 class="mb-0"><i class="fas fa-undo me-2"></i> What is your return policy?</h6>
                        </div>
                        <div class="card-body">
                            <p class="mb-0">We offer a 30-day return policy for most items. Products must be unused and in original packaging. Simply contact our support team to initiate a return.</p>
                        </div>
                    </div>
                    
                    <div class="card mb-3">
                        <div class="card-header">
                            <h6 class="mb-0"><i class="fas fa-credit-card me-2"></i> What payment methods do you accept?</h6>
                        </div>
                        <div class="card-body">
                            <p class="mb-0">We accept all major credit/debit cards, UPI, net banking, wallets (PayTM, PhonePe, Amazon Pay), and cash on delivery for orders below ₹5000.</p>
                        </div>
                    </div>
                </div>
                
                <div class="col-lg-6">
                    <div class="card mb-3">
                        <div class="card-header">
                            <h6 class="mb-0"><i class="fas fa-shield-alt me-2"></i> Is my payment information secure?</h6>
                        </div>
                        <div class="card-body">
                            <p class="mb-0">Yes, we use industry-standard SSL encryption and comply with PCI DSS standards. Your payment information is never stored on our servers.</p>
                        </div>
                    </div>
                    
                    <div class="card mb-3">
                        <div class="card-header">
                            <h6 class="mb-0"><i class="fas fa-box me-2"></i> How do I track my order?</h6>
                        </div>
                        <div class="card-body">
                            <p class="mb-0">Once your order ships, you'll receive a tracking number via email and SMS. You can track your package on our website or the courier's website.</p>
                        </div>
                    </div>
                    
                    <div class="card mb-3">
                        <div class="card-header">
                            <h6 class="mb-0"><i class="fas fa-gift me-2"></i> Do you offer gift wrapping?</h6>
                        </div>
                        <div class="card-body">
                            <p class="mb-0">Yes! We offer premium gift wrapping services for ₹50 per item. You can also add a personalized message during checkout.</p>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- Testimonials Section -->
    <section class="py-5">
        <div class="container">
            <div class="text-center mb-5">
                <h2 class="display-5 fw-bold">What Our Customers Say</h2>
                <p class="lead">Real reviews from real customers</p>
            </div>
            
            <div class="row">
                <div class="col-lg-4 mb-4">
                    <div class="card h-100">
                        <div class="card-body">
                            <div class="mb-3">
                                <i class="fas fa-star text-warning"></i>
                                <i class="fas fa-star text-warning"></i>
                                <i class="fas fa-star text-warning"></i>
                                <i class="fas fa-star text-warning"></i>
                                <i class="fas fa-star text-warning"></i>
                            </div>
                            <p class="card-text">"Excellent service and fast delivery! The product quality exceeded my expectations. Customer support was very helpful with my queries."</p>
                            <footer class="blockquote-footer">
                                <strong>Rahul Sharma</strong> from Mumbai
                            </footer>
                        </div>
                    </div>
                </div>
                
                <div class="col-lg-4 mb-4">
                    <div class="card h-100">
                        <div class="card-body">
                            <div class="mb-3">
                                <i class="fas fa-star text-warning"></i>
                                <i class="fas fa-star text-warning"></i>
                                <i class="fas fa-star text-warning"></i>
                                <i class="fas fa-star text-warning"></i>
                                <i class="fas fa-star text-warning"></i>
                            </div>
                            <p class="card-text">"Great shopping experience! Wide range of products and competitive prices. The return process was smooth and hassle-free."</p>
                            <footer class="blockquote-footer">
                                <strong>Priya Patel</strong> from Delhi
                            </footer>
                        </div>
                    </div>
                </div>
                
                <div class="col-lg-4 mb-4">
                    <div class="card h-100">
                        <div class="card-body">
                            <div class="mb-3">
                                <i class="fas fa-star text-warning"></i>
                                <i class="fas fa-star text-warning"></i>
                                <i class="fas fa-star text-warning"></i>
                                <i class="fas fa-star text-warning"></i>
                                <i class="far fa-star text-warning"></i>
                            </div>
                            <p class="card-text">"Very satisfied with my purchase. The website is easy to navigate and the checkout process is simple. Will definitely shop again!"</p>
                            <footer class="blockquote-footer">
                                <strong>Amit Kumar</strong> from Bangalore
                            </footer>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- Support Team Section -->
    <section class="py-5 bg-light">
        <div class="container">
            <div class="text-center mb-5">
                <h2 class="display-5 fw-bold">Meet Our Support Team</h2>
                <p class="lead">Dedicated professionals ready to help you</p>
            </div>
            
            <div class="row">
                <div class="col-lg-3 col-md-6 mb-4">
                    <div class="card text-center">
                        <div class="card-body">
                            <img src="https://picsum.photos/seed/support1/150/150.jpg" class="rounded-circle mb-3" alt="Support Agent">
                            <h6 class="card-title">Sarah Johnson</h6>
                            <p class="text-muted">Customer Success Manager</p>
                            <p class="small">5+ years of experience in customer service</p>
                            <div class="mt-2">
                                <i class="fas fa-envelope text-primary me-2"></i>
                                <i class="fas fa-phone text-primary me-2"></i>
                                <i class="fab fa-linkedin text-primary"></i>
                            </div>
                        </div>
                    </div>
                </div>
                
                <div class="col-lg-3 col-md-6 mb-4">
                    <div class="card text-center">
                        <div class="card-body">
                            <img src="https://picsum.photos/seed/support2/150/150.jpg" class="rounded-circle mb-3" alt="Support Agent">
                            <h6 class="card-title">Michael Chen</h6>
                            <p class="text-muted">Technical Support Specialist</p>
                            <p class="small">Expert in product troubleshooting</p>
                            <div class="mt-2">
                                <i class="fas fa-envelope text-primary me-2"></i>
                                <i class="fas fa-phone text-primary me-2"></i>
                                <i class="fab fa-linkedin text-primary"></i>
                            </div>
                        </div>
                    </div>
                </div>
                
                <div class="col-lg-3 col-md-6 mb-4">
                    <div class="card text-center">
                        <div class="card-body">
                            <img src="https://picsum.photos/seed/support3/150/150.jpg" class="rounded-circle mb-3" alt="Support Agent">
                            <h6 class="card-title">Emily Rodriguez</h6>
                            <p class="text-muted">Sales Representative</p>
                            <p class="small">Helps you find the perfect products</p>
                            <div class="mt-2">
                                <i class="fas fa-envelope text-primary me-2"></i>
                                <i class="fas fa-phone text-primary me-2"></i>
                                <i class="fab fa-linkedin text-primary"></i>
                            </div>
                        </div>
                    </div>
                </div>
                
                <div class="col-lg-3 col-md-6 mb-4">
                    <div class="card text-center">
                        <div class="card-body">
                            <img src="https://picsum.photos/seed/support4/150/150.jpg" class="rounded-circle mb-3" alt="Support Agent">
                            <h6 class="card-title">David Wilson</h6>
                            <p class="text-muted">Logistics Coordinator</p>
                            <p class="small">Ensures timely delivery of your orders</p>
                            <div class="mt-2">
                                <i class="fas fa-envelope text-primary me-2"></i>
                                <i class="fas fa-phone text-primary me-2"></i>
                                <i class="fab fa-linkedin text-primary"></i>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- Additional Services Section -->
    <section class="py-5">
        <div class="container">
            <div class="text-center mb-5">
                <h2 class="display-5 fw-bold">Additional Services</h2>
                <p class="lead">More ways we can help you</p>
            </div>
            
            <div class="row">
                <div class="col-lg-3 col-md-6 mb-4">
                    <div class="card h-100 text-center">
                        <div class="card-body">
                            <div class="mb-3">
                                <i class="fas fa-tools fa-3x text-primary"></i>
                            </div>
                            <h6 class="card-title">Product Installation</h6>
                            <p class="card-text">Professional installation services available for electronics and appliances</p>
                        </div>
                    </div>
                </div>
                
                <div class="col-lg-3 col-md-6 mb-4">
                    <div class="card h-100 text-center">
                        <div class="card-body">
                            <div class="mb-3">
                                <i class="fas fa-shield-alt fa-3x text-success"></i>
                            </div>
                            <h6 class="card-title">Extended Warranty</h6>
                            <p class="card-text">Protect your investment with our comprehensive warranty plans</p>
                        </div>
                    </div>
                </div>
                
                <div class="col-lg-3 col-md-6 mb-4">
                    <div class="card h-100 text-center">
                        <div class="card-body">
                            <div class="mb-3">
                                <i class="fas fa-graduation-cap fa-3x text-info"></i>
                            </div>
                            <h6 class="card-title">Product Training</h6>
                            <p class="card-text">Free tutorials and guides to help you make the most of your purchases</p>
                        </div>
                    </div>
                </div>
                
                <div class="col-lg-3 col-md-6 mb-4">
                    <div class="card h-100 text-center">
                        <div class="card-body">
                            <div class="mb-3">
                                <i class="fas fa-handshake fa-3x text-warning"></i>
                            </div>
                            <h6 class="card-title">Corporate Solutions</h6>
                            <p class="card-text">Special pricing and services for business customers</p>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- Emergency Contact Section -->
    <section class="py-5 bg-danger text-white">
        <div class="container">
            <div class="row align-items-center">
                <div class="col-lg-8">
                    <h3 class="mb-3"><i class="fas fa-exclamation-triangle me-2"></i>Need Urgent Assistance?</h3>
                    <p class="mb-0">For order-related emergencies, call our dedicated helpline available 24/7</p>
                </div>
                <div class="col-lg-4 text-center">
                    <a href="tel:+91987643211" class="btn btn-light btn-lg">
                        <i class="fas fa-phone-alt me-2"></i>Emergency: +91 98764 32111
                    </a>
                </div>
            </div>
        </div>
    </section>

<style>
    .bg-danger {
        --bs-bg-opacity: 1;
        background-color: rgb(75 91 197) !important;
    }
    
    .contact-icon {
        width: 40px;
        height: 40px;
        border-radius: 50%;
        display: flex;
        align-items: center;
        justify-content: center;
        color: white;
        text-decoration: none;
        transition: transform 0.3s ease;
    }
    
    .contact-icon:hover {
        transform: scale(1.1);
    }
    
    .social-facebook { background-color: #1877f2; }
    .social-twitter { background-color: #1da1f2; }
    .social-instagram { background-color: #e4405f; }
    .social-linkedin { background-color: #0077b5; }
</style>

<script>
    // Live Chat functionality (placeholder)
    function startLiveChat() {
        // This would typically open a chat widget
        alert('Live chat feature coming soon!');
    }
    
    // Phone call functionality (placeholder)
    function makeCall(phone) {
        window.location = 'tel:' + phone;
    }
    
    // Email functionality (placeholder)
    function sendEmail(email) {
        window.location.href = 'mailto:' + email;
    }
</script>

<!-- Go to Top Button -->
<script src="../assets/js/goto-top.js"></script>
</body>
</html>

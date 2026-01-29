<?php
$pageTitle = "My Addresses";
require_once 'config/config.php';

// Redirect if not logged in
if (!isLoggedIn()) {
    header('Location: index.php?page=login&redirect=addresses');
    exit;
}

// Handle form submissions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['add_address'])) {
        $name = sanitizeInput($_POST['name']);
        $phone = sanitizeInput($_POST['phone']);
        $address = sanitizeInput($_POST['address']);
        $city = sanitizeInput($_POST['city']);
        $state = sanitizeInput($_POST['state']);
        $postalCode = sanitizeInput($_POST['postal_code']);
        $country = sanitizeInput($_POST['country']);
        $isDefault = isset($_POST['is_default']) ? 1 : 0;
        
        // If setting as default, unset other default addresses
        if ($isDefault) {
            $stmt = $pdo->prepare("UPDATE addresses SET is_default = 0 WHERE user_id = ?");
            $stmt->execute([$_SESSION['user_id']]);
        }
        
        $stmt = $pdo->prepare("
            INSERT INTO addresses (user_id, name, phone, address, city, state, postal_code, country, is_default, created_at) 
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, NOW())
        ");
        $stmt->execute([$_SESSION['user_id'], $name, $phone, $address, $city, $state, $postalCode, $country, $isDefault]);
        
        header("Location: index.php?page=addresses&success=1");
        exit;
    }
    
    if (isset($_POST['update_address'])) {
        $id = (int)$_POST['address_id'];
        $name = sanitizeInput($_POST['name']);
        $phone = sanitizeInput($_POST['phone']);
        $address = sanitizeInput($_POST['address']);
        $city = sanitizeInput($_POST['city']);
        $state = sanitizeInput($_POST['state']);
        $postalCode = sanitizeInput($_POST['postal_code']);
        $country = sanitizeInput($_POST['country']);
        $isDefault = isset($_POST['is_default']) ? 1 : 0;
        
        // If setting as default, unset other default addresses
        if ($isDefault) {
            $stmt = $pdo->prepare("UPDATE addresses SET is_default = 0 WHERE user_id = ? AND id != ?");
            $stmt->execute([$_SESSION['user_id'], $id]);
        }
        
        $stmt = $pdo->prepare("
            UPDATE addresses 
            SET name = ?, phone = ?, address = ?, city = ?, state = ?, postal_code = ?, country = ?, is_default = ?, updated_at = NOW()
            WHERE id = ? AND user_id = ?
        ");
        $stmt->execute([$name, $phone, $address, $city, $state, $postalCode, $country, $isDefault, $id, $_SESSION['user_id']]);
        
        header("Location: index.php?page=addresses&success=2");
        exit;
    }
    
    if (isset($_POST['delete_address'])) {
        $id = (int)$_POST['address_id'];
        
        $stmt = $pdo->prepare("DELETE FROM addresses WHERE id = ? AND user_id = ?");
        $stmt->execute([$id, $_SESSION['user_id']]);
        
        header("Location: index.php?page=addresses&success=3");
        exit;
    }
    
    if (isset($_POST['set_default'])) {
        $id = (int)$_POST['address_id'];
        
        // Unset all default addresses first
        $stmt = $pdo->prepare("UPDATE addresses SET is_default = 0 WHERE user_id = ?");
        $stmt->execute([$_SESSION['user_id']]);
        
        // Set this address as default
        $stmt = $pdo->prepare("UPDATE addresses SET is_default = 1 WHERE id = ? AND user_id = ?");
        $stmt->execute([$id, $_SESSION['user_id']]);
        
        header("Location: index.php?page=addresses&success=4");
        exit;
    }
}

// Get user's addresses
$stmt = $pdo->prepare("
    SELECT * FROM addresses 
    WHERE user_id = ? 
    ORDER BY is_default DESC, created_at DESC
");
$stmt->execute([$_SESSION['user_id']]);
$addresses = $stmt->fetchAll();
?>

<!-- Page Header -->
<section class="py-5 bg-light">
    <div class="container">
        <div class="row align-items-center">
            <div class="col-lg-6">
                <h1 class="display-4 fw-bold mb-4">My Addresses</h1>
                <p class="lead">Manage your shipping and billing addresses</p>
            </div>
            <div class="col-lg-6">
                <div class="text-center">
                    <i class="fas fa-map-marker-alt fa-5x text-primary mb-3"></i>
                    <h3><?php echo count($addresses); ?> Addresses</h3>
                    <p class="lead">Saved locations</p>
                </div>
            </div>
        </div>
    </div>
</section>

<!-- Addresses Section -->
<section class="py-5">
    <div class="container">
        <div class="d-flex justify-content-between align-items-center mb-4">
            <h2 class="h4">Saved Addresses</h2>
            <button type="button" class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#addAddressModal">
                <i class="fas fa-plus me-2"></i>Add New Address
            </button>
        </div>

        <?php if (isset($_GET['success'])): ?>
            <div class="alert alert-success alert-dismissible fade show" role="alert">
                <i class="fas fa-check-circle me-2"></i>
                <?php
                switch ($_GET['success']) {
                    case '1': echo 'Address added successfully!'; break;
                    case '2': echo 'Address updated successfully!'; break;
                    case '3': echo 'Address deleted successfully!'; break;
                    case '4': echo 'Default address updated!'; break;
                }
                ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        <?php endif; ?>

        <?php if (empty($addresses)): ?>
            <div class="text-center py-5">
                <i class="fas fa-map-marker-alt fa-3x text-muted mb-3"></i>
                <h4>No addresses saved</h4>
                <p class="text-muted">Add your first address to get started with shipping</p>
                <button type="button" class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#addAddressModal">
                    <i class="fas fa-plus me-2"></i>Add New Address
                </button>
            </div>
        <?php else: ?>
            <div class="row">
                <?php foreach ($addresses as $address): ?>
                    <div class="col-lg-6 mb-4">
                        <div class="card h-100">
                            <div class="card-body">
                                <div class="d-flex justify-content-between align-items-start mb-3">
                                    <div>
                                        <h6 class="card-title"><?php echo htmlspecialchars($address['name']); ?></h6>
                                        <?php if ($address['is_default']): ?>
                                            <span class="badge bg-primary">Default</span>
                                        <?php endif; ?>
                                    </div>
                                    <div class="btn-group btn-group-sm">
                                        <button type="button" class="btn btn-outline-primary btn-sm" 
                                                onclick="editAddress(<?php echo $address['id']; ?>)">
                                            <i class="fas fa-edit"></i>
                                        </button>
                                        <button type="button" class="btn btn-outline-danger btn-sm" 
                                                onclick="deleteAddress(<?php echo $address['id']; ?>, '<?php echo htmlspecialchars($address['name']); ?>')">
                                            <i class="fas fa-trash"></i>
                                        </button>
                                    </div>
                                </div>
                                
                                <div class="mb-2">
                                    <i class="fas fa-phone me-2 text-muted"></i>
                                    <span><?php echo htmlspecialchars($address['phone']); ?></span>
                                </div>
                                
                                <div class="mb-2">
                                    <i class="fas fa-home me-2 text-muted"></i>
                                    <span><?php echo htmlspecialchars($address['address']); ?></span>
                                </div>
                                
                                <div class="mb-2">
                                    <i class="fas fa-map-marker-alt me-2 text-muted"></i>
                                    <span>
                                        <?php echo htmlspecialchars($address['city']); ?>, 
                                        <?php echo htmlspecialchars($address['state']); ?>, 
                                        <?php echo htmlspecialchars($address['postal_code']); ?>
                                    </span>
                                </div>
                                
                                <div class="mb-2">
                                    <i class="fas fa-globe me-2 text-muted"></i>
                                    <span><?php echo htmlspecialchars($address['country']); ?></span>
                                </div>
                                
                                <?php if (!$address['is_default']): ?>
                                    <div class="mt-3">
                                        <button type="button" class="btn btn-outline-primary btn-sm" 
                                                onclick="setDefaultAddress(<?php echo $address['id']; ?>)">
                                            <i class="fas fa-star me-2"></i>Set as Default
                                        </button>
                                    </div>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </div>
</section>

<!-- Add Address Modal -->
<div class="modal fade" id="addAddressModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Add New Address</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form method="POST">
                <div class="modal-body">
                    <input type="hidden" name="add_address" value="1">
                    
                    <div class="mb-3">
                        <label for="name" class="form-label">Name *</label>
                        <input type="text" name="name" id="name" class="form-control" required>
                    </div>
                    
                    <div class="mb-3">
                        <label for="phone" class="form-label">Phone *</label>
                        <input type="tel" name="phone" id="phone" class="form-control" required>
                    </div>
                    
                    <div class="mb-3">
                        <label for="address" class="form-label">Address *</label>
                        <textarea name="address" id="address" class="form-control" rows="2" required></textarea>
                    </div>
                    
                    <div class="row">
                        <div class="col-md-6">
                            <div class="mb-3">
                                <label for="city" class="form-label">City *</label>
                                <input type="text" name="city" id="city" class="form-control" required>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="mb-3">
                                <label for="state" class="form-label">State *</label>
                                <input type="text" name="state" id="state" class="form-control" required>
                            </div>
                        </div>
                    </div>
                    
                    <div class="row">
                        <div class="col-md-6">
                            <div class="mb-3">
                                <label for="postal_code" class="form-label">Postal Code *</label>
                                <input type="text" name="postal_code" id="postal_code" class="form-control" required>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="mb-3">
                                <label for="country" class="form-label">Country *</label>
                                <input type="text" name="country" id="country" class="form-control" value="India" required>
                            </div>
                        </div>
                    </div>
                    
                    <div class="mb-3 form-check">
                        <input type="checkbox" name="is_default" id="is_default" class="form-check-input">
                        <label class="form-check-label" for="is_default">
                            Set as default address
                        </label>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-primary">
                        <i class="fas fa-save me-2"></i> Save Address
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Edit Address Modal -->
<div class="modal fade" id="editAddressModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Edit Address</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form method="POST">
                <div class="modal-body">
                    <input type="hidden" name="update_address" value="1">
                    <input type="hidden" name="address_id" id="edit_address_id">
                    
                    <div class="mb-3">
                        <label for="edit_name" class="form-label">Name *</label>
                        <input type="text" name="name" id="edit_name" class="form-control" required>
                    </div>
                    
                    <div class="mb-3">
                        <label for="edit_phone" class="form-label">Phone *</label>
                        <input type="tel" name="phone" id="edit_phone" class="form-control" required>
                    </div>
                    
                    <div class="mb-3">
                        <label for="edit_address" class="form-label">Address *</label>
                        <textarea name="address" id="edit_address" class="form-control" rows="2" required></textarea>
                    </div>
                    
                    <div class="row">
                        <div class="col-md-6">
                            <div class="mb-3">
                                <label for="edit_city" class="form-label">City *</label>
                                <input type="text" name="city" id="edit_city" class="form-control" required>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="mb-3">
                                <label for="edit_state" class="form-label">State *</label>
                                <input type="text" name="state" id="edit_state" class="form-control" required>
                            </div>
                        </div>
                    </div>
                    
                    <div class="row">
                        <div class="col-md-6">
                            <div class="mb-3">
                                <label for="edit_postal_code" class="form-label">Postal Code *</label>
                                <input type="text" name="postal_code" id="edit_postal_code" class="form-control" required>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="mb-3">
                                <label for="edit_country" class="form-label">Country *</label>
                                <input type="text" name="country" id="edit_country" class="form-control" required>
                            </div>
                        </div>
                    </div>
                    
                    <div class="mb-3 form-check">
                        <input type="checkbox" name="is_default" id="edit_is_default" class="form-check-input">
                        <label class="form-check-label" for="edit_is_default">
                            Set as default address
                        </label>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-primary">
                        <i class="fas fa-save me-2"></i> Update Address
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Delete Confirmation Modal -->
<div class="modal fade" id="deleteModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Delete Address</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form method="POST">
                <div class="modal-body">
                    <p>Are you sure you want to delete <strong id="delete_address_name"></strong>?</p>
                    <p class="text-danger">This action cannot be undone.</p>
                    <input type="hidden" name="delete_address" value="1">
                    <input type="hidden" name="address_id" id="delete_address_id">
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-danger">
                        <i class="fas fa-trash me-2"></i> Delete Address
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
function editAddress(id) {
    // Get address data (in a real app, this would come from an API call)
    // For now, we'll populate with placeholder data
    document.getElementById('edit_address_id').value = id;
    
    // In a real implementation, you would fetch the address data first
    // For demo purposes, we'll just show the modal
    new bootstrap.Modal(document.getElementById('editAddressModal')).show();
}

function deleteAddress(id, name) {
    document.getElementById('delete_address_id').value = id;
    document.getElementById('delete_address_name').textContent = name;
    
    new bootstrap.Modal(document.getElementById('deleteModal')).show();
}

function setDefaultAddress(id) {
    const form = document.createElement('form');
    form.method = 'POST';
    form.innerHTML = `
        <input type="hidden" name="set_default" value="1">
        <input type="hidden" name="address_id" value="${id}">
    `;
    document.body.appendChild(form);
    form.submit();
}
</script>

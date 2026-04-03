<?php
require_once '../config/functions.php';
require_patient();

// Search and filter variables
$search = isset($_GET['search']) ? sanitize_input($_GET['search']) : '';
$category = isset($_GET['category']) ? sanitize_input($_GET['category']) : '';

// Build query
$query = "SELECT m.*, p.name as pharmacy_name, p.address as pharmacy_address 
          FROM medicines m 
          JOIN pharmacies p ON m.pharmacy_id = p.id 
          WHERE m.quantity_in_stock > 0";
$params = [];

if (!empty($search)) {
    $query .= " AND (m.name LIKE ? OR m.description LIKE ?)";
    $search_param = "%$search%";
    $params[] = $search_param;
    $params[] = $search_param;
}

if (!empty($category)) {
    $query .= " AND m.category = ?";
    $params[] = $category;
}

$query .= " ORDER BY m.name";

// Get medicines
$medicines = $database->fetchAll($query, $params);

// Get categories
$categories_query = "SELECT DISTINCT category FROM medicines WHERE category IS NOT NULL ORDER BY category";
$categories = $database->fetchAll($categories_query);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Medicines - Medicine Ordering System</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <link href="css/style.css" rel="stylesheet">
</head>
<body>
    <!-- Header -->
    <header class="header">
        <nav class="navbar navbar-expand-lg navbar-dark">
            <div class="container">
                <a class="navbar-brand" href="patient_dashboard.php">
                    <i class="fas fa-pills"></i> Medicine System
                </a>
                
                <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav">
                    <span class="navbar-toggler-icon"></span>
                </button>
                
                <div class="collapse navbar-collapse" id="navbarNav">
                    <ul class="navbar-nav me-auto">
                        <li class="nav-item">
                            <a class="nav-link" href="patient_dashboard.php">
                                <i class="fas fa-home"></i> Dashboard
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link active" href="medicines.php">
                                <i class="fas fa-capsules"></i> Medicines
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link" href="orders.php">
                                <i class="fas fa-shopping-cart"></i> My Orders
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link" href="prescriptions.php">
                                <i class="fas fa-file-medical"></i> Prescriptions
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link" href="pharmacies.php">
                                <i class="fas fa-map-marked-alt"></i> Pharmacies
                            </a>
                        </li>
                    </ul>
                    
                    <ul class="navbar-nav">
                        <li class="nav-item dropdown">
                            <a class="nav-link dropdown-toggle" href="#" role="button" data-bs-toggle="dropdown">
                                <i class="fas fa-user"></i> <?php echo htmlspecialchars($_SESSION['user_name']); ?>
                            </a>
                            <ul class="dropdown-menu dropdown-menu-end">
                                <li><a class="dropdown-item" href="profile.php">
                                    <i class="fas fa-user-edit"></i> Profile
                                </a></li>
                                <li><hr class="dropdown-divider"></li>
                                <li><a class="dropdown-item" href="logout.php">
                                    <i class="fas fa-sign-out-alt"></i> Logout
                                </a></li>
                            </ul>
                        </li>
                    </ul>
                </div>
            </div>
        </nav>
    </header>

    <!-- Main Content -->
    <main class="container mt-4">
        <div class="row">
            <div class="col-12">
                <h2><i class="fas fa-capsules"></i> Available Medicines</h2>
                <p class="text-muted">Browse and order medicines from licensed pharmacies</p>
            </div>
        </div>

        <!-- Search and Filter -->
        <div class="row mb-4">
            <div class="col-12">
                <div class="card">
                    <div class="card-body">
                        <form method="GET" action="">
                            <div class="row">
                                <div class="col-md-6">
                                    <div class="search-box">
                                        <i class="fas fa-search"></i>
                                        <input type="text" class="form-control" name="search" 
                                               placeholder="Search medicines by name or description..." 
                                               value="<?php echo htmlspecialchars($search); ?>">
                                    </div>
                                </div>
                                <div class="col-md-3">
                                    <select class="form-select" name="category">
                                        <option value="">All Categories</option>
                                        <?php foreach ($categories as $cat): ?>
                                            <option value="<?php echo htmlspecialchars($cat['category']); ?>" 
                                                    <?php echo ($category == $cat['category']) ? 'selected' : ''; ?>>
                                                <?php echo htmlspecialchars($cat['category']); ?>
                                            </option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                                <div class="col-md-3">
                                    <button type="submit" class="btn btn-primary w-100">
                                        <i class="fas fa-search"></i> Search
                                    </button>
                                </div>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
        </div>

        <!-- Results -->
        <div class="row">
            <?php if (count($medicines) > 0): ?>
                <?php foreach ($medicines as $medicine): ?>
                    <div class="col-lg-4 col-md-6 mb-4">
                        <div class="card h-100">
                            <div class="card-body">
                                <h5 class="card-title"><?php echo htmlspecialchars($medicine['name']); ?></h5>
                                <p class="text-muted small mb-2">
                                    <i class="fas fa-store"></i> <?php echo htmlspecialchars($medicine['pharmacy_name']); ?>
                                </p>
                                
                                <?php if ($medicine['category']): ?>
                                    <span class="badge bg-info mb-2"><?php echo htmlspecialchars($medicine['category']); ?></span>
                                <?php endif; ?>
                                
                                <p class="card-text"><?php echo htmlspecialchars($medicine['description']); ?></p>
                                
                                <div class="d-flex justify-content-between align-items-center mb-3">
                                    <div>
                                        <span class="medicine-price"><?php echo format_currency($medicine['price']); ?></span>
                                        <small class="text-muted d-block">per unit</small>
                                    </div>
                                    <div class="text-end">
                                        <?php if ($medicine['quantity_in_stock'] > 10): ?>
                                            <span class="text-success">
                                                <i class="fas fa-check-circle"></i> In Stock
                                            </span>
                                        <?php elseif ($medicine['quantity_in_stock'] > 0): ?>
                                            <span class="text-warning">
                                                <i class="fas fa-exclamation-triangle"></i> <?php echo $medicine['quantity_in_stock']; ?> left
                                            </span>
                                        <?php else: ?>
                                            <span class="text-danger">
                                                <i class="fas fa-times-circle"></i> Out of Stock
                                            </span>
                                        <?php endif; ?>
                                    </div>
                                </div>
                                
                                <?php if ($medicine['quantity_in_stock'] > 0): ?>
                                    <button class="btn btn-primary w-100" 
                                            onclick="orderMedicine(<?php echo $medicine['id']; ?>, '<?php echo htmlspecialchars($medicine['name']); ?>', <?php echo $medicine['price']; ?>)">
                                        <i class="fas fa-shopping-cart"></i> Order Now
                                    </button>
                                <?php else: ?>
                                    <button class="btn btn-secondary w-100" disabled>
                                        <i class="fas fa-times-circle"></i> Out of Stock
                                    </button>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            <?php else: ?>
                <div class="col-12">
                    <div class="text-center py-5">
                        <i class="fas fa-capsules fa-4x text-muted mb-3"></i>
                        <h4>No medicines found</h4>
                        <p class="text-muted">Try adjusting your search criteria or browse all medicines.</p>
                        <a href="medicines.php" class="btn btn-primary">Browse All Medicines</a>
                    </div>
                </div>
            <?php endif; ?>
        </div>
    </main>

    <!-- Order Modal -->
    <div class="modal fade" id="orderModal" tabindex="-1">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Order Medicine</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <form id="orderForm">
                        <input type="hidden" id="medicine_id" name="medicine_id">
                        <input type="hidden" id="medicine_name" name="medicine_name">
                        <input type="hidden" id="medicine_price" name="medicine_price">
                        
                        <div class="mb-3">
                            <label class="form-label">Medicine</label>
                            <p class="form-control-plaintext" id="display_medicine_name"></p>
                        </div>
                        
                        <div class="mb-3">
                            <label for="quantity" class="form-label">Quantity</label>
                            <input type="number" class="form-control" id="quantity" name="quantity" 
                                   min="1" value="1" required>
                            <small class="text-muted">Maximum quantity may be limited by stock availability</small>
                        </div>
                        
                        <div class="mb-3">
                            <label class="form-label">Total Price</label>
                            <p class="form-control-plaintext fw-bold" id="total_price">RWF 0.00</p>
                        </div>
                        
                        <div class="mb-3">
                            <label for="order_notes" class="form-label">Order Notes (Optional)</label>
                            <textarea class="form-control" id="order_notes" name="order_notes" rows="3" 
                                      placeholder="Any special instructions or requirements..."></textarea>
                        </div>
                        
                        <div class="mb-3">
                            <div class="form-check">
                                <input class="form-check-input" type="checkbox" id="requires_prescription">
                                <label class="form-check-label" for="requires_prescription">
                                    This medicine requires a prescription
                                </label>
                            </div>
                        </div>
                    </form>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="button" class="btn btn-primary" onclick="submitOrder()">
                        <i class="fas fa-shopping-cart"></i> Place Order
                    </button>
                </div>
            </div>
        </div>
    </div>

    <!-- Footer -->
    <footer class="bg-dark text-white text-center py-3 mt-5">
        <div class="container">
            <p>&copy; 2024 Medicine Ordering System. Serving Musanze District, Rwanda.</p>
        </div>
    </footer>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        let orderModal;
        
        document.addEventListener('DOMContentLoaded', function() {
            orderModal = new bootstrap.Modal(document.getElementById('orderModal'));
        });
        
        function orderMedicine(medicineId, medicineName, price) {
            document.getElementById('medicine_id').value = medicineId;
            document.getElementById('medicine_name').value = medicineName;
            document.getElementById('medicine_price').value = price;
            document.getElementById('display_medicine_name').textContent = medicineName;
            document.getElementById('quantity').value = 1;
            document.getElementById('order_notes').value = '';
            document.getElementById('requires_prescription').checked = false;
            updateTotalPrice();
            orderModal.show();
        }
        
        function updateTotalPrice() {
            const price = parseFloat(document.getElementById('medicine_price').value);
            const quantity = parseInt(document.getElementById('quantity').value);
            const total = price * quantity;
            document.getElementById('total_price').textContent = 'RWF ' + total.toFixed(2);
        }
        
        document.getElementById('quantity').addEventListener('input', updateTotalPrice);
        
        function submitOrder() {
            const form = document.getElementById('orderForm');
            const formData = new FormData(form);
            
            if (document.getElementById('requires_prescription').checked) {
                // Redirect to prescription upload
                const params = new URLSearchParams();
                params.append('medicine_id', formData.get('medicine_id'));
                params.append('quantity', formData.get('quantity'));
                params.append('order_notes', formData.get('order_notes'));
                window.location.href = 'upload_prescription.php?' + params.toString();
                return;
            }
            
            // Submit order without prescription
            fetch('backend/process_order.php', {
                method: 'POST',
                body: formData
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    orderModal.hide();
                    alert('Order placed successfully!');
                    window.location.reload();
                } else {
                    alert('Error: ' + data.message);
                }
            })
            .catch(error => {
                console.error('Error:', error);
                alert('An error occurred while placing your order.');
            });
        }
    </script>
</body>
</html>

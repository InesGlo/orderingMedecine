<?php
require_once '../config/functions.php';
require_patient();

// Get medicine details from URL parameters if coming from order page
$medicine_id = isset($_GET['medicine_id']) ? intval($_GET['medicine_id']) : 0;
$quantity = isset($_GET['quantity']) ? intval($_GET['quantity']) : 1;
$order_notes = isset($_GET['order_notes']) ? sanitize_input($_GET['order_notes']) : '';

// Get medicine details if medicine_id is provided
$medicine = null;
if ($medicine_id > 0) {
    $query = "SELECT * FROM medicines WHERE id = ? AND quantity_in_stock > 0";
    $medicine = $database->fetch($query, [$medicine_id]);
}

$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $medicine_id = intval($_POST['medicine_id']);
    $quantity = intval($_POST['quantity']);
    $order_notes = sanitize_input($_POST['order_notes']);
    
    // Handle file upload
    if (isset($_FILES['prescription']) && $_FILES['prescription']['error'] == 0) {
        $upload_result = upload_prescription($_FILES['prescription'], $_SESSION['user_id']);
        
        if ($upload_result['success']) {
            // Create prescription record
            $query = "INSERT INTO prescriptions (user_id, file_path, original_filename, status) VALUES (?, ?, ?, 'pending')";
            $prescription_id = $database->insert($query, [
                $_SESSION['user_id'],
                $upload_result['filepath'],
                $_FILES['prescription']['name']
            ]);
            
            if ($prescription_id) {
                // Create order with prescription
                $medicine_query = "SELECT * FROM medicines WHERE id = ?";
                $medicine_data = $database->fetch($medicine_query, [$medicine_id]);
                
                if ($medicine_data && $medicine_data['quantity_in_stock'] >= $quantity) {
                    $total_price = $medicine_data['price'] * $quantity;
                    
                    $order_query = "INSERT INTO orders (user_id, medicine_id, prescription_id, quantity, total_price, status, order_notes, pharmacy_id) VALUES (?, ?, ?, ?, ?, 'pending', ?, ?)";
                    $order_id = $database->insert($order_query, [
                        $_SESSION['user_id'],
                        $medicine_id,
                        $prescription_id,
                        $quantity,
                        $total_price,
                        $order_notes,
                        $medicine_data['pharmacy_id']
                    ]);
                    
                    if ($order_id) {
                        // Notify pharmacists
                        create_notification($medicine_data['pharmacy_id'], 'New Prescription Order', 
                            'A new prescription order requires verification. Order #' . $order_id, 'info');
                        
                        $success = 'Prescription uploaded successfully! Your order has been placed and is pending verification.';
                        
                        // Clear form
                        $_POST = [];
                        $medicine_id = 0;
                        $quantity = 1;
                        $order_notes = '';
                    } else {
                        $error = 'Failed to create order. Please try again.';
                    }
                } else {
                    $error = 'Medicine not available or insufficient stock.';
                }
            } else {
                $error = 'Failed to save prescription record.';
            }
        } else {
            $error = $upload_result['message'];
        }
    } else {
        $error = 'Please select a prescription file to upload.';
    }
}

// Get existing prescriptions
$prescriptions_query = "SELECT * FROM prescriptions WHERE user_id = ? ORDER BY created_at DESC";
$prescriptions = $database->fetchAll($prescriptions_query, [$_SESSION['user_id']]);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Upload Prescription - Medicine Ordering System</title>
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
                            <a class="nav-link" href="medicines.php">
                                <i class="fas fa-capsules"></i> Medicines
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link" href="orders.php">
                                <i class="fas fa-shopping-cart"></i> My Orders
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link active" href="prescriptions.php">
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
                <h2><i class="fas fa-file-medical"></i> Upload Prescription</h2>
                <p class="text-muted">Upload your prescription for verification and order processing</p>
            </div>
        </div>

        <?php if ($error): ?>
            <div class="alert alert-danger alert-dismissible fade show" role="alert">
                <?php echo $error; ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        <?php endif; ?>
        
        <?php if ($success): ?>
            <div class="alert alert-success alert-dismissible fade show" role="alert">
                <?php echo $success; ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        <?php endif; ?>

        <div class="row">
            <!-- Upload Form -->
            <div class="col-lg-8">
                <div class="card">
                    <div class="card-header">
                        <h5><i class="fas fa-upload"></i> Upload New Prescription</h5>
                    </div>
                    <div class="card-body">
                        <form method="POST" action="" enctype="multipart/form-data" id="prescriptionForm">
                            <?php if ($medicine): ?>
                                <div class="alert alert-info">
                                    <strong>Ordering:</strong> <?php echo htmlspecialchars($medicine['name']); ?>
                                    <br><strong>Price:</strong> <?php echo format_currency($medicine['price']); ?> per unit
                                </div>
                                <input type="hidden" name="medicine_id" value="<?php echo $medicine['id']; ?>">
                                <input type="hidden" name="quantity" value="<?php echo $quantity; ?>">
                                <input type="hidden" name="order_notes" value="<?php echo htmlspecialchars($order_notes); ?>">
                            <?php else: ?>
                                <div class="mb-3">
                                    <label for="medicine_id" class="form-label">Select Medicine (Optional)</label>
                                    <select class="form-select" id="medicine_id" name="medicine_id">
                                        <option value="">Upload prescription only</option>
                                        <?php
                                        $medicines_query = "SELECT m.*, p.name as pharmacy_name FROM medicines m JOIN pharmacies p ON m.pharmacy_id = p.id WHERE m.quantity_in_stock > 0 ORDER BY m.name";
                                        $available_medicines = $database->fetchAll($medicines_query);
                                        foreach ($available_medicines as $med):
                                        ?>
                                            <option value="<?php echo $med['id']; ?>">
                                                <?php echo htmlspecialchars($med['name']); ?> - <?php echo format_currency($med['price']); ?> (<?php echo htmlspecialchars($med['pharmacy_name']); ?>)
                                            </option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                                
                                <div class="mb-3">
                                    <label for="quantity" class="form-label">Quantity</label>
                                    <input type="number" class="form-control" id="quantity" name="quantity" value="1" min="1">
                                </div>
                                
                                <div class="mb-3">
                                    <label for="order_notes" class="form-label">Order Notes (Optional)</label>
                                    <textarea class="form-control" id="order_notes" name="order_notes" rows="3" 
                                              placeholder="Any special instructions or requirements..."></textarea>
                                </div>
                            <?php endif; ?>
                            
                            <div class="mb-4">
                                <label for="prescription" class="form-label">
                                    <i class="fas fa-file-medical"></i> Prescription File *
                                </label>
                                <div class="upload-area" id="uploadArea">
                                    <i class="fas fa-cloud-upload-alt fa-3x text-muted mb-3"></i>
                                    <h5>Drop your prescription here</h5>
                                    <p class="text-muted">or click to browse</p>
                                    <p class="small text-muted">Supported formats: JPG, JPEG, PNG, PDF (Max 5MB)</p>
                                    <input type="file" class="form-control d-none" id="prescription" name="prescription" 
                                           accept=".jpg,.jpeg,.png,.pdf" required>
                                </div>
                                <div id="fileInfo" class="mt-2"></div>
                            </div>
                            
                            <div class="alert alert-warning">
                                <i class="fas fa-exclamation-triangle"></i>
                                <strong>Important:</strong> Please ensure your prescription is clear and includes:
                                <ul class="mb-0 mt-2">
                                    <li>Patient name and date</li>
                                    <li>Doctor's name and signature</li>
                                    <li>Medication names and dosages</li>
                                    <li>Prescription date</li>
                                </ul>
                            </div>
                            
                            <button type="submit" class="btn btn-primary w-100">
                                <i class="fas fa-upload"></i> Upload Prescription
                            </button>
                        </form>
                    </div>
                </div>
            </div>

            <!-- Existing Prescriptions -->
            <div class="col-lg-4">
                <div class="card">
                    <div class="card-header">
                        <h5><i class="fas fa-history"></i> Recent Prescriptions</h5>
                    </div>
                    <div class="card-body">
                        <?php if (count($prescriptions) > 0): ?>
                            <?php foreach (array_slice($prescriptions, 0, 5) as $prescription): ?>
                                <div class="prescription-item mb-3 p-3 border rounded">
                                    <div class="d-flex justify-content-between align-items-start">
                                        <div>
                                            <h6 class="mb-1"><?php echo htmlspecialchars($prescription['original_filename']); ?></h6>
                                            <small class="text-muted">
                                                <?php echo date('M d, Y H:i', strtotime($prescription['created_at'])); ?>
                                            </small>
                                        </div>
                                        <span class="badge bg-<?php echo $prescription['status'] == 'verified' ? 'success' : ($prescription['status'] == 'rejected' ? 'danger' : 'warning'); ?>">
                                            <?php echo ucfirst($prescription['status']); ?>
                                        </span>
                                    </div>
                                    <?php if ($prescription['notes']): ?>
                                        <small class="text-muted d-block mt-2">
                                            <?php echo htmlspecialchars($prescription['notes']); ?>
                                        </small>
                                    <?php endif; ?>
                                </div>
                            <?php endforeach; ?>
                            
                            <?php if (count($prescriptions) > 5): ?>
                                <div class="text-center mt-3">
                                    <a href="prescriptions.php" class="btn btn-sm btn-outline-primary">View All Prescriptions</a>
                                </div>
                            <?php endif; ?>
                        <?php else: ?>
                            <div class="text-center py-4">
                                <i class="fas fa-file-medical fa-3x text-muted mb-3"></i>
                                <p class="text-muted">No prescriptions uploaded yet</p>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>

                <!-- Help Section -->
                <div class="card mt-3">
                    <div class="card-header">
                        <h5><i class="fas fa-question-circle"></i> Help & Guidelines</h5>
                    </div>
                    <div class="card-body">
                        <h6>Prescription Requirements:</h6>
                        <ul class="small">
                            <li>Must be issued by a licensed healthcare provider</li>
                            <li>Clear and legible handwriting or typed</li>
                            <li>Include patient identification</li>
                            <li>Valid within the last 6 months</li>
                        </ul>
                        
                        <h6 class="mt-3">File Guidelines:</h6>
                        <ul class="small">
                            <li>Maximum file size: 5MB</li>
                            <li>Accepted formats: JPG, PNG, PDF</li>
                            <li>Ensure good lighting and focus for photos</li>
                            <li>Crop unnecessary background</li>
                        </ul>
                    </div>
                </div>
            </div>
        </div>
    </main>

    <!-- Footer -->
    <footer class="bg-dark text-white text-center py-3 mt-5">
        <div class="container">
            <p>&copy; 2024 Medicine Ordering System. Serving Musanze District, Rwanda.</p>
        </div>
    </footer>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        // File upload handling
        const uploadArea = document.getElementById('uploadArea');
        const fileInput = document.getElementById('prescription');
        const fileInfo = document.getElementById('fileInfo');

        uploadArea.addEventListener('click', () => {
            fileInput.click();
        });

        uploadArea.addEventListener('dragover', (e) => {
            e.preventDefault();
            uploadArea.classList.add('dragover');
        });

        uploadArea.addEventListener('dragleave', () => {
            uploadArea.classList.remove('dragover');
        });

        uploadArea.addEventListener('drop', (e) => {
            e.preventDefault();
            uploadArea.classList.remove('dragover');
            
            const files = e.dataTransfer.files;
            if (files.length > 0) {
                fileInput.files = files;
                displayFileInfo(files[0]);
            }
        });

        fileInput.addEventListener('change', (e) => {
            if (e.target.files.length > 0) {
                displayFileInfo(e.target.files[0]);
            }
        });

        function displayFileInfo(file) {
            const fileSize = (file.size / 1024 / 1024).toFixed(2);
            const fileType = file.type.split('/')[1].toUpperCase();
            
            fileInfo.innerHTML = `
                <div class="alert alert-info">
                    <i class="fas fa-file"></i> 
                    <strong>${file.name}</strong> 
                    <span class="badge bg-secondary">${fileType}</span>
                    <span class="text-muted">(${fileSize} MB)</span>
                </div>
            `;
        }

        // Auto-hide alerts after 5 seconds
        setTimeout(function() {
            const alerts = document.querySelectorAll('.alert');
            alerts.forEach(function(alert) {
                const bsAlert = new bootstrap.Alert(alert);
                bsAlert.close();
            });
        }, 5000);
    </script>
</body>
</html>

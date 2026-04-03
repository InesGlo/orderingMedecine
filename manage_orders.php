<?php
require_once '../config/functions.php';
require_pharmacist();

// Get pharmacist information
$pharmacist_query = "SELECT u.*, p.* FROM users u JOIN pharmacies p ON u.id = p.pharmacist_id WHERE u.id = ?";
$pharmacist = $database->fetch($pharmacist_query, [$_SESSION['user_id']]);

// Handle order status updates
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['action'])) {
    $order_id = intval($_POST['order_id']);
    $action = sanitize_input($_POST['action']);
    $notes = sanitize_input($_POST['notes'] ?? '');
    
    $status_map = [
        'approve' => 'approved',
        'reject' => 'rejected',
        'process' => 'processing',
        'ready' => 'ready',
        'complete' => 'completed',
        'cancel' => 'cancelled'
    ];
    
    if (isset($status_map[$action])) {
        $new_status = $status_map[$action];
        
        if (update_order_status($order_id, $new_status, $_SESSION['user_id'], $notes)) {
            $success = "Order #$order_id has been " . ucfirst($new_status) . " successfully.";
        } else {
            $error = "Failed to update order status. Please try again.";
        }
    }
}

// Get filter parameters
$status_filter = isset($_GET['status']) ? sanitize_input($_GET['status']) : '';
$search = isset($_GET['search']) ? sanitize_input($_GET['search']) : '';

// Build query
$query = "SELECT o.*, u.name as patient_name, u.email as patient_email, u.phone as patient_phone, 
          m.name as medicine_name, m.price as medicine_price, p.file_path as prescription_file
          FROM orders o 
          JOIN users u ON o.user_id = u.id 
          JOIN medicines m ON o.medicine_id = m.id 
          LEFT JOIN prescriptions p ON o.prescription_id = p.id
          WHERE o.pharmacy_id = ?";
$params = [$pharmacist['id']];

if (!empty($status_filter)) {
    $query .= " AND o.status = ?";
    $params[] = $status_filter;
}

if (!empty($search)) {
    $query .= " AND (u.name LIKE ? OR m.name LIKE ? OR o.id LIKE ?)";
    $search_param = "%$search%";
    $params[] = $search_param;
    $params[] = $search_param;
    $params[] = $search_param;
}

$query .= " ORDER BY o.created_at DESC";

// Get orders
$orders = $database->fetchAll($query, $params);

// Get order statistics
$status_stats_query = "SELECT status, COUNT(*) as count FROM orders WHERE pharmacy_id = ? GROUP BY status";
$status_stats = $database->fetchAll($status_stats_query, [$pharmacist['id']]);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Orders - Medicine Ordering System</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <link href="css/admin.css" rel="stylesheet">
</head>
<body>
    <div class="admin-layout">
        <!-- Sidebar -->
        <aside class="admin-sidebar">
            <div class="sidebar-header">
                <h4><i class="fas fa-pills"></i> Pharmacist Panel</h4>
                <small><?php echo htmlspecialchars($pharmacist['name']); ?></small>
            </div>
            
            <nav class="nav-menu">
                <a href="pharmacist_dashboard.php" class="nav-link">
                    <i class="fas fa-tachometer-alt"></i> Dashboard
                </a>
                <a href="manage_orders.php" class="nav-link active">
                    <i class="fas fa-shopping-cart"></i> Manage Orders
                </a>
                <a href="verify_prescriptions.php" class="nav-link">
                    <i class="fas fa-file-medical"></i> Verify Prescriptions
                </a>
                <a href="manage_medicines.php" class="nav-link">
                    <i class="fas fa-capsules"></i> Manage Medicines
                </a>
                <a href="inventory.php" class="nav-link">
                    <i class="fas fa-warehouse"></i> Inventory
                </a>
                <a href="pharmacy_profile.php" class="nav-link">
                    <i class="fas fa-store"></i> Pharmacy Profile
                </a>
                <a href="reports.php" class="nav-link">
                    <i class="fas fa-chart-bar"></i> Reports
                </a>
                <a href="../frontend/logout.php" class="nav-link">
                    <i class="fas fa-sign-out-alt"></i> Logout
                </a>
            </nav>
        </aside>

        <!-- Main Content -->
        <main class="admin-content">
            <!-- Header -->
            <header class="admin-header">
                <div class="header-title">
                    <h2>Manage Orders</h2>
                    <p class="text-muted mb-0">Process and track customer orders</p>
                </div>
                <div class="header-actions">
                    <button class="btn btn-outline-secondary" onclick="window.print()">
                        <i class="fas fa-print"></i> Print
                    </button>
                </div>
            </header>

            <div class="container-fluid p-4">
                <?php if (isset($success)): ?>
                    <div class="alert alert-success alert-dismissible fade show" role="alert">
                        <?php echo $success; ?>
                        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                    </div>
                <?php endif; ?>
                
                <?php if (isset($error)): ?>
                    <div class="alert alert-danger alert-dismissible fade show" role="alert">
                        <?php echo $error; ?>
                        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                    </div>
                <?php endif; ?>

                <!-- Statistics Cards -->
                <div class="row mb-4">
                    <?php foreach ($status_stats as $stat): ?>
                        <div class="col-lg-2 col-md-4">
                            <div class="stat-card">
                                <div class="stat-number"><?php echo $stat['count']; ?></div>
                                <div class="stat-label"><?php echo ucfirst($stat['status']); ?></div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>

                <!-- Filters -->
                <div class="admin-card mb-4">
                    <div class="card-body">
                        <form method="GET" action="">
                            <div class="row">
                                <div class="col-md-4">
                                    <label class="form-label">Search Orders</label>
                                    <input type="text" class="form-control" name="search" 
                                           placeholder="Search by patient, medicine, or order ID..." 
                                           value="<?php echo htmlspecialchars($search); ?>">
                                </div>
                                <div class="col-md-3">
                                    <label class="form-label">Status Filter</label>
                                    <select class="form-select" name="status">
                                        <option value="">All Status</option>
                                        <option value="pending" <?php echo ($status_filter == 'pending') ? 'selected' : ''; ?>>Pending</option>
                                        <option value="approved" <?php echo ($status_filter == 'approved') ? 'selected' : ''; ?>>Approved</option>
                                        <option value="rejected" <?php echo ($status_filter == 'rejected') ? 'selected' : ''; ?>>Rejected</option>
                                        <option value="processing" <?php echo ($status_filter == 'processing') ? 'selected' : ''; ?>>Processing</option>
                                        <option value="ready" <?php echo ($status_filter == 'ready') ? 'selected' : ''; ?>>Ready</option>
                                        <option value="completed" <?php echo ($status_filter == 'completed') ? 'selected' : ''; ?>>Completed</option>
                                        <option value="cancelled" <?php echo ($status_filter == 'cancelled') ? 'selected' : ''; ?>>Cancelled</option>
                                    </select>
                                </div>
                                <div class="col-md-2">
                                    <label class="form-label">&nbsp;</label>
                                    <button type="submit" class="btn btn-primary w-100">
                                        <i class="fas fa-search"></i> Filter
                                    </button>
                                </div>
                                <div class="col-md-3">
                                    <label class="form-label">&nbsp;</label>
                                    <a href="manage_orders.php" class="btn btn-outline-secondary w-100">
                                        <i class="fas fa-times"></i> Clear Filters
                                    </a>
                                </div>
                            </div>
                        </form>
                    </div>
                </div>

                <!-- Orders Table -->
                <div class="admin-card">
                    <div class="card-header">
                        <h5><i class="fas fa-shopping-cart"></i> Orders List</h5>
                        <small>Total: <?php echo count($orders); ?> orders</small>
                    </div>
                    <div class="card-body">
                        <?php if (count($orders) > 0): ?>
                            <div class="table-responsive">
                                <table class="table table-hover">
                                    <thead>
                                        <tr>
                                            <th>Order ID</th>
                                            <th>Patient</th>
                                            <th>Contact</th>
                                            <th>Medicine</th>
                                            <th>Quantity</th>
                                            <th>Total</th>
                                            <th>Status</th>
                                            <th>Date</th>
                                            <th>Actions</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php foreach ($orders as $order): ?>
                                            <tr>
                                                <td><strong>#<?php echo $order['id']; ?></strong></td>
                                                <td><?php echo htmlspecialchars($order['patient_name']); ?></td>
                                                <td>
                                                    <small>
                                                        <?php echo htmlspecialchars($order['patient_phone']); ?>
                                                        <br><?php echo htmlspecialchars($order['patient_email']); ?>
                                                    </small>
                                                </td>
                                                <td><?php echo htmlspecialchars($order['medicine_name']); ?></td>
                                                <td><?php echo $order['quantity']; ?></td>
                                                <td><?php echo format_currency($order['total_price']); ?></td>
                                                <td>
                                                    <span class="status-badge status-<?php echo $order['status']; ?>">
                                                        <?php echo ucfirst($order['status']); ?>
                                                    </span>
                                                </td>
                                                <td>
                                                    <small><?php echo date('M d, Y', strtotime($order['created_at'])); ?></small>
                                                </td>
                                                <td>
                                                    <div class="btn-group" role="group">
                                                        <button class="btn btn-sm btn-outline-primary" onclick="viewOrderDetails(<?php echo $order['id']; ?>)">
                                                            <i class="fas fa-eye"></i>
                                                        </button>
                                                        <?php if ($order['prescription_file']): ?>
                                                            <button class="btn btn-sm btn-outline-info" onclick="viewPrescription('<?php echo $order['prescription_file']; ?>')">
                                                                <i class="fas fa-file-medical"></i>
                                                            </button>
                                                        <?php endif; ?>
                                                    </div>
                                                    
                                                    <!-- Action Buttons -->
                                                    <div class="mt-2">
                                                        <?php if ($order['status'] == 'pending'): ?>
                                                            <button class="btn btn-sm btn-success" onclick="updateOrderStatus(<?php echo $order['id']; ?>, 'approve')">
                                                                <i class="fas fa-check"></i> Approve
                                                            </button>
                                                            <button class="btn btn-sm btn-danger" onclick="updateOrderStatus(<?php echo $order['id']; ?>, 'reject')">
                                                                <i class="fas fa-times"></i> Reject
                                                            </button>
                                                        <?php elseif ($order['status'] == 'approved'): ?>
                                                            <button class="btn btn-sm btn-primary" onclick="updateOrderStatus(<?php echo $order['id']; ?>, 'process')">
                                                                <i class="fas fa-cog"></i> Process
                                                            </button>
                                                        <?php elseif ($order['status'] == 'processing'): ?>
                                                            <button class="btn btn-sm btn-info" onclick="updateOrderStatus(<?php echo $order['id']; ?>, 'ready')">
                                                                <i class="fas fa-check-circle"></i> Ready
                                                            </button>
                                                        <?php elseif ($order['status'] == 'ready'): ?>
                                                            <button class="btn btn-sm btn-success" onclick="updateOrderStatus(<?php echo $order['id']; ?>, 'complete')">
                                                                <i class="fas fa-check-double"></i> Complete
                                                            </button>
                                                        <?php endif; ?>
                                                    </div>
                                                </td>
                                            </tr>
                                        <?php endforeach; ?>
                                    </tbody>
                                </table>
                            </div>
                        <?php else: ?>
                            <div class="text-center py-5">
                                <i class="fas fa-shopping-cart fa-4x text-muted mb-3"></i>
                                <h4>No orders found</h4>
                                <p class="text-muted">No orders match your current filters.</p>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </main>
    </div>

    <!-- Order Details Modal -->
    <div class="modal fade" id="orderDetailsModal" tabindex="-1">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Order Details</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body" id="orderDetailsContent">
                    <!-- Content will be loaded via AJAX -->
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
                </div>
            </div>
        </div>
    </div>

    <!-- Update Status Modal -->
    <div class="modal fade" id="updateStatusModal" tabindex="-1">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Update Order Status</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <form method="POST" action="" id="updateStatusForm">
                    <div class="modal-body">
                        <input type="hidden" name="order_id" id="modal_order_id">
                        <input type="hidden" name="action" id="modal_action">
                        
                        <div class="mb-3">
                            <label class="form-label">Notes (Optional)</label>
                            <textarea class="form-control" name="notes" rows="3" placeholder="Add any notes about this status update..."></textarea>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                        <button type="submit" class="btn btn-primary">Update Status</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- Prescription Viewer Modal -->
    <div class="modal fade" id="prescriptionModal" tabindex="-1">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Prescription</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <div id="prescriptionContent">
                        <!-- Prescription will be loaded here -->
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        function viewOrderDetails(orderId) {
            fetch('get_order_details.php?id=' + orderId)
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        document.getElementById('orderDetailsContent').innerHTML = data.html;
                        new bootstrap.Modal(document.getElementById('orderDetailsModal')).show();
                    } else {
                        alert('Error loading order details');
                    }
                })
                .catch(error => {
                    console.error('Error:', error);
                    alert('Error loading order details');
                });
        }
        
        function viewPrescription(filePath) {
            const fileExtension = filePath.split('.').pop().toLowerCase();
            let content = '';
            
            if (['jpg', 'jpeg', 'png'].includes(fileExtension)) {
                content = `<img src="../uploads/prescriptions/${filePath}" class="img-fluid" alt="Prescription">`;
            } else if (fileExtension === 'pdf') {
                content = `<embed src="../uploads/prescriptions/${filePath}" type="application/pdf" width="100%" height="600px">`;
            }
            
            document.getElementById('prescriptionContent').innerHTML = content;
            new bootstrap.Modal(document.getElementById('prescriptionModal')).show();
        }
        
        function updateOrderStatus(orderId, action) {
            document.getElementById('modal_order_id').value = orderId;
            document.getElementById('modal_action').value = action;
            new bootstrap.Modal(document.getElementById('updateStatusModal')).show();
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

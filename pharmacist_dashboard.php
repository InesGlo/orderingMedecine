<?php
require_once '../config/functions.php';
require_pharmacist();

// Get pharmacist information
$pharmacist_query = "SELECT u.*, p.* FROM users u JOIN pharmacies p ON u.id = p.pharmacist_id WHERE u.id = ?";
$pharmacist = $database->fetch($pharmacist_query, [$_SESSION['user_id']]);

// Get dashboard statistics
$stats = [];

// Total orders
$stats['total_orders'] = $database->count("SELECT COUNT(*) FROM orders WHERE pharmacy_id = ?", [$pharmacist['id']]);

// Pending orders
$stats['pending_orders'] = $database->count("SELECT COUNT(*) FROM orders WHERE pharmacy_id = ? AND status = 'pending'", [$pharmacist['id']]);

// Pending prescriptions
$stats['pending_prescriptions'] = $database->count("SELECT COUNT(*) FROM prescriptions WHERE status = 'pending'");

// Low stock medicines
$stats['low_stock'] = $database->count("SELECT COUNT(*) FROM medicines WHERE pharmacy_id = ? AND quantity_in_stock < 10", [$pharmacist['id']]);

// Get recent orders
$recent_orders_query = "SELECT o.*, u.name as patient_name, m.name as medicine_name 
                       FROM orders o 
                       JOIN users u ON o.user_id = u.id 
                       JOIN medicines m ON o.medicine_id = m.id 
                       WHERE o.pharmacy_id = ? 
                       ORDER BY o.created_at DESC 
                       LIMIT 5";
$recent_orders = $database->fetchAll($recent_orders_query, [$pharmacist['id']]);

// Get pending prescriptions
$pending_prescriptions_query = "SELECT p.*, u.name as patient_name 
                                FROM prescriptions p 
                                JOIN users u ON p.user_id = u.id 
                                WHERE p.status = 'pending' 
                                ORDER BY p.created_at DESC 
                                LIMIT 5";
$pending_prescriptions = $database->fetchAll($pending_prescriptions_query);

// Get low stock medicines
$low_stock_query = "SELECT * FROM medicines WHERE pharmacy_id = ? AND quantity_in_stock < 10 ORDER BY quantity_in_stock ASC";
$low_stock_medicines = $database->fetchAll($low_stock_query, [$pharmacist['id']]);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Pharmacist Dashboard - Medicine Ordering System</title>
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
                <a href="pharmacist_dashboard.php" class="nav-link active">
                    <i class="fas fa-tachometer-alt"></i> Dashboard
                </a>
                <a href="manage_orders.php" class="nav-link">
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
                    <h2>Pharmacist Dashboard</h2>
                    <p class="text-muted mb-0">Manage your pharmacy operations</p>
                </div>
                <div class="header-actions">
                    <div class="dropdown">
                        <button class="btn btn-outline-primary dropdown-toggle" type="button" data-bs-toggle="dropdown">
                            <i class="fas fa-bell"></i> Notifications
                            <?php if ($stats['pending_orders'] + $stats['pending_prescriptions'] > 0): ?>
                                <span class="badge bg-danger"><?php echo $stats['pending_orders'] + $stats['pending_prescriptions']; ?></span>
                            <?php endif; ?>
                        </button>
                        <ul class="dropdown-menu dropdown-menu-end">
                            <li><h6 class="dropdown-header">Pending Items</h6></li>
                            <li><a class="dropdown-item" href="manage_orders.php">
                                <i class="fas fa-shopping-cart"></i> <?php echo $stats['pending_orders']; ?> Pending Orders
                            </a></li>
                            <li><a class="dropdown-item" href="verify_prescriptions.php">
                                <i class="fas fa-file-medical"></i> <?php echo $stats['pending_prescriptions']; ?> Pending Prescriptions
                            </a></li>
                        </ul>
                    </div>
                    <button class="btn btn-primary" onclick="window.location.href='manage_medicines.php'">
                        <i class="fas fa-plus"></i> Add Medicine
                    </button>
                </div>
            </header>

            <div class="container-fluid p-4">
                <!-- Statistics Cards -->
                <div class="row mb-4">
                    <div class="col-lg-3 col-md-6">
                        <div class="stat-card">
                            <div class="stat-icon">
                                <i class="fas fa-shopping-cart"></i>
                            </div>
                            <div class="stat-number"><?php echo $stats['total_orders']; ?></div>
                            <div class="stat-label">Total Orders</div>
                        </div>
                    </div>
                    <div class="col-lg-3 col-md-6">
                        <div class="stat-card">
                            <div class="stat-icon" style="color: var(--admin-warning);">
                                <i class="fas fa-clock"></i>
                            </div>
                            <div class="stat-number"><?php echo $stats['pending_orders']; ?></div>
                            <div class="stat-label">Pending Orders</div>
                        </div>
                    </div>
                    <div class="col-lg-3 col-md-6">
                        <div class="stat-card">
                            <div class="stat-icon" style="color: var(--admin-success);">
                                <i class="fas fa-file-medical"></i>
                            </div>
                            <div class="stat-number"><?php echo $stats['pending_prescriptions']; ?></div>
                            <div class="stat-label">Pending Prescriptions</div>
                        </div>
                    </div>
                    <div class="col-lg-3 col-md-6">
                        <div class="stat-card">
                            <div class="stat-icon" style="color: var(--admin-danger);">
                                <i class="fas fa-exclamation-triangle"></i>
                            </div>
                            <div class="stat-number"><?php echo $stats['low_stock']; ?></div>
                            <div class="stat-label">Low Stock Items</div>
                        </div>
                    </div>
                </div>

                <!-- Quick Actions -->
                <div class="quick-actions mb-4">
                    <a href="manage_orders.php" class="quick-action-card">
                        <div class="action-icon">
                            <i class="fas fa-shopping-cart"></i>
                        </div>
                        <div class="action-title">Manage Orders</div>
                    </a>
                    <a href="verify_prescriptions.php" class="quick-action-card">
                        <div class="action-icon">
                            <i class="fas fa-file-medical"></i>
                        </div>
                        <div class="action-title">Verify Prescriptions</div>
                    </a>
                    <a href="manage_medicines.php" class="quick-action-card">
                        <div class="action-icon">
                            <i class="fas fa-capsules"></i>
                        </div>
                        <div class="action-title">Add Medicine</div>
                    </a>
                    <a href="inventory.php" class="quick-action-card">
                        <div class="action-icon">
                            <i class="fas fa-warehouse"></i>
                        </div>
                        <div class="action-title">Update Inventory</div>
                    </a>
                </div>

                <div class="row">
                    <!-- Recent Orders -->
                    <div class="col-lg-8">
                        <div class="admin-card">
                            <div class="card-header">
                                <h5><i class="fas fa-shopping-cart"></i> Recent Orders</h5>
                            </div>
                            <div class="card-body">
                                <?php if (count($recent_orders) > 0): ?>
                                    <div class="table-responsive">
                                        <table class="table table-hover">
                                            <thead>
                                                <tr>
                                                    <th>Order ID</th>
                                                    <th>Patient</th>
                                                    <th>Medicine</th>
                                                    <th>Quantity</th>
                                                    <th>Total</th>
                                                    <th>Status</th>
                                                    <th>Actions</th>
                                                </tr>
                                            </thead>
                                            <tbody>
                                                <?php foreach ($recent_orders as $order): ?>
                                                    <tr>
                                                        <td>#<?php echo $order['id']; ?></td>
                                                        <td><?php echo htmlspecialchars($order['patient_name']); ?></td>
                                                        <td><?php echo htmlspecialchars($order['medicine_name']); ?></td>
                                                        <td><?php echo $order['quantity']; ?></td>
                                                        <td><?php echo format_currency($order['total_price']); ?></td>
                                                        <td>
                                                            <span class="status-badge status-<?php echo $order['status']; ?>">
                                                                <?php echo ucfirst($order['status']); ?>
                                                            </span>
                                                        </td>
                                                        <td>
                                                            <button class="action-btn action-view" onclick="viewOrder(<?php echo $order['id']; ?>)">
                                                                <i class="fas fa-eye"></i>
                                                            </button>
                                                        </td>
                                                    </tr>
                                                <?php endforeach; ?>
                                            </tbody>
                                        </table>
                                    </div>
                                    <div class="text-center mt-3">
                                        <a href="manage_orders.php" class="btn btn-primary">View All Orders</a>
                                    </div>
                                <?php else: ?>
                                    <div class="text-center py-4">
                                        <i class="fas fa-shopping-cart fa-3x text-muted mb-3"></i>
                                        <p class="text-muted">No orders received yet</p>
                                    </div>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>

                    <!-- Pending Prescriptions -->
                    <div class="col-lg-4">
                        <div class="admin-card">
                            <div class="card-header">
                                <h5><i class="fas fa-file-medical"></i> Pending Prescriptions</h5>
                            </div>
                            <div class="card-body">
                                <?php if (count($pending_prescriptions) > 0): ?>
                                    <?php foreach ($pending_prescriptions as $prescription): ?>
                                        <div class="prescription-item mb-3 p-3 border rounded">
                                            <div class="d-flex justify-content-between align-items-start">
                                                <div>
                                                    <h6 class="mb-1"><?php echo htmlspecialchars($prescription['patient_name']); ?></h6>
                                                    <small class="text-muted">
                                                        <?php echo date('M d, Y H:i', strtotime($prescription['created_at'])); ?>
                                                    </small>
                                                </div>
                                                <button class="action-btn action-view" onclick="viewPrescription(<?php echo $prescription['id']; ?>)">
                                                    <i class="fas fa-eye"></i>
                                                </button>
                                            </div>
                                        </div>
                                    <?php endforeach; ?>
                                    
                                    <div class="text-center mt-3">
                                        <a href="verify_prescriptions.php" class="btn btn-primary">Verify All Prescriptions</a>
                                    </div>
                                <?php else: ?>
                                    <div class="text-center py-4">
                                        <i class="fas fa-file-medical fa-3x text-muted mb-3"></i>
                                        <p class="text-muted">No pending prescriptions</p>
                                    </div>
                                <?php endif; ?>
                            </div>
                        </div>

                        <!-- Low Stock Alert -->
                        <?php if (count($low_stock_medicines) > 0): ?>
                            <div class="admin-card mt-3">
                                <div class="card-header" style="background: linear-gradient(135deg, var(--admin-danger), #c0392b);">
                                    <h5><i class="fas fa-exclamation-triangle"></i> Low Stock Alert</h5>
                                </div>
                                <div class="card-body">
                                    <?php foreach (array_slice($low_stock_medicines, 0, 3) as $medicine): ?>
                                        <div class="inventory-item">
                                            <div class="medicine-info">
                                                <strong><?php echo htmlspecialchars($medicine['name']); ?></strong>
                                                <br><small class="text-muted"><?php echo format_currency($medicine['price']); ?></small>
                                            </div>
                                            <div class="stock-info">
                                                <span class="stock-low"><?php echo $medicine['quantity_in_stock']; ?> left</span>
                                            </div>
                                        </div>
                                    <?php endforeach; ?>
                                    
                                    <?php if (count($low_stock_medicines) > 3): ?>
                                        <div class="text-center mt-3">
                                            <a href="inventory.php" class="btn btn-sm btn-warning">View All Low Stock Items</a>
                                        </div>
                                    <?php endif; ?>
                                </div>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </main>
    </div>

    <!-- Footer -->
    <footer class="bg-dark text-white text-center py-3">
        <div class="container">
            <p>&copy; 2024 Medicine Ordering System. Pharmacist Panel.</p>
        </div>
    </footer>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        function viewOrder(orderId) {
            window.location.href = 'manage_orders.php?view=' + orderId;
        }
        
        function viewPrescription(prescriptionId) {
            window.location.href = 'verify_prescriptions.php?view=' + prescriptionId;
        }
        
        // Auto-refresh dashboard every 30 seconds
        setInterval(function() {
            location.reload();
        }, 30000);
    </script>
</body>
</html>

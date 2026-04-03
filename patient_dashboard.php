<?php
require_once '../config/functions.php';
require_patient();

// Get user information
$user_query = "SELECT * FROM users WHERE id = ?";
$user = $database->fetch($user_query, [$_SESSION['user_id']]);

// Get recent orders
$orders_query = "SELECT o.*, m.name as medicine_name, m.price as medicine_price 
                 FROM orders o 
                 JOIN medicines m ON o.medicine_id = m.id 
                 WHERE o.user_id = ? 
                 ORDER BY o.created_at DESC 
                 LIMIT 5";
$recent_orders = $database->fetchAll($orders_query, [$_SESSION['user_id']]);

// Get unread notifications
$notifications = get_unread_notifications($_SESSION['user_id']);

// Get available medicines
$medicines_query = "SELECT m.*, p.name as pharmacy_name 
                    FROM medicines m 
                    JOIN pharmacies p ON m.pharmacy_id = p.id 
                    WHERE m.quantity_in_stock > 0 
                    ORDER BY m.name 
                    LIMIT 10";
$medicines = $database->fetchAll($medicines_query);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Patient Dashboard - Medicine Ordering System</title>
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
                            <a class="nav-link active" href="patient_dashboard.php">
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
                                <i class="fas fa-bell"></i>
                                <?php if (count($notifications) > 0): ?>
                                    <span class="notification-badge"><?php echo count($notifications); ?></span>
                                <?php endif; ?>
                            </a>
                            <ul class="dropdown-menu dropdown-menu-end">
                                <?php if (count($notifications) > 0): ?>
                                    <?php foreach ($notifications as $notification): ?>
                                        <li class="notification-item <?php echo !$notification['is_read'] ? 'unread' : ''; ?>">
                                            <small class="text-muted"><?php echo date('M d, H:i', strtotime($notification['created_at'])); ?></small>
                                            <div><?php echo htmlspecialchars($notification['title']); ?></div>
                                            <small><?php echo htmlspecialchars($notification['message']); ?></small>
                                        </li>
                                    <?php endforeach; ?>
                                    <li><hr class="dropdown-divider"></li>
                                    <li><a class="dropdown-item" href="notifications.php">View All</a></li>
                                <?php else: ?>
                                    <li><span class="dropdown-item">No new notifications</span></li>
                                <?php endif; ?>
                            </ul>
                        </li>
                        <li class="nav-item dropdown">
                            <a class="nav-link dropdown-toggle" href="#" role="button" data-bs-toggle="dropdown">
                                <i class="fas fa-user"></i> <?php echo htmlspecialchars($user['name']); ?>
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
                <h2>Welcome, <?php echo htmlspecialchars($user['name']); ?>!</h2>
                <p class="text-muted">Order medicines online from licensed pharmacies in Musanze District</p>
            </div>
        </div>

        <!-- Dashboard Stats -->
        <div class="row mb-4">
            <div class="col-md-3">
                <div class="dashboard-card">
                    <div class="dashboard-stat">
                        <h3><?php echo count($recent_orders); ?></h3>
                        <p>Recent Orders</p>
                    </div>
                </div>
            </div>
            <div class="col-md-3">
                <div class="dashboard-card">
                    <div class="dashboard-stat">
                        <h3><?php echo count($medicines); ?></h3>
                        <p>Available Medicines</p>
                    </div>
                </div>
            </div>
            <div class="col-md-3">
                <div class="dashboard-card">
                    <div class="dashboard-stat">
                        <h3><?php echo count($notifications); ?></h3>
                        <p>Unread Notifications</p>
                    </div>
                </div>
            </div>
            <div class="col-md-3">
                <div class="dashboard-card">
                    <div class="dashboard-stat">
                        <h3>24/7</h3>
                        <p>Service Available</p>
                    </div>
                </div>
            </div>
        </div>

        <div class="row">
            <!-- Recent Orders -->
            <div class="col-lg-8">
                <div class="card">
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
                                            <th>Medicine</th>
                                            <th>Quantity</th>
                                            <th>Total Price</th>
                                            <th>Status</th>
                                            <th>Date</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php foreach ($recent_orders as $order): ?>
                                            <tr>
                                                <td>#<?php echo $order['id']; ?></td>
                                                <td><?php echo htmlspecialchars($order['medicine_name']); ?></td>
                                                <td><?php echo $order['quantity']; ?></td>
                                                <td><?php echo format_currency($order['total_price']); ?></td>
                                                <td>
                                                    <span class="order-status status-<?php echo $order['status']; ?>">
                                                        <?php echo ucfirst($order['status']); ?>
                                                    </span>
                                                </td>
                                                <td><?php echo date('M d, Y', strtotime($order['created_at'])); ?></td>
                                            </tr>
                                        <?php endforeach; ?>
                                    </tbody>
                                </table>
                            </div>
                            <div class="text-center mt-3">
                                <a href="orders.php" class="btn btn-primary">View All Orders</a>
                            </div>
                        <?php else: ?>
                            <div class="text-center py-4">
                                <i class="fas fa-shopping-cart fa-3x text-muted mb-3"></i>
                                <p class="text-muted">You haven't placed any orders yet.</p>
                                <a href="medicines.php" class="btn btn-primary">Browse Medicines</a>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>

            <!-- Quick Actions -->
            <div class="col-lg-4">
                <div class="card">
                    <div class="card-header">
                        <h5><i class="fas fa-bolt"></i> Quick Actions</h5>
                    </div>
                    <div class="card-body">
                        <div class="d-grid gap-2">
                            <a href="medicines.php" class="btn btn-primary">
                                <i class="fas fa-capsules"></i> Browse Medicines
                            </a>
                            <a href="upload_prescription.php" class="btn btn-success">
                                <i class="fas fa-file-medical"></i> Upload Prescription
                            </a>
                            <a href="pharmacies.php" class="btn btn-info">
                                <i class="fas fa-map-marked-alt"></i> Find Pharmacies
                            </a>
                            <a href="orders.php" class="btn btn-warning">
                                <i class="fas fa-list"></i> View Orders
                            </a>
                        </div>
                    </div>
                </div>

                <!-- Available Medicines Preview -->
                <div class="card mt-3">
                    <div class="card-header">
                        <h5><i class="fas fa-capsules"></i> Available Medicines</h5>
                    </div>
                    <div class="card-body">
                        <?php if (count($medicines) > 0): ?>
                            <?php foreach (array_slice($medicines, 0, 5) as $medicine): ?>
                                <div class="medicine-card">
                                    <h6><?php echo htmlspecialchars($medicine['name']); ?></h6>
                                    <div class="d-flex justify-content-between align-items-center">
                                        <span class="medicine-price"><?php echo format_currency($medicine['price']); ?></span>
                                        <small class="medicine-stock">
                                            <?php if ($medicine['quantity_in_stock'] > 10): ?>
                                                <i class="fas fa-check-circle text-success"></i> In Stock
                                            <?php elseif ($medicine['quantity_in_stock'] > 0): ?>
                                                <i class="fas fa-exclamation-triangle text-warning"></i> Low Stock
                                            <?php else: ?>
                                                <i class="fas fa-times-circle text-danger"></i> Out of Stock
                                            <?php endif; ?>
                                        </small>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                            <div class="text-center mt-3">
                                <a href="medicines.php" class="btn btn-sm btn-outline-primary">View All Medicines</a>
                            </div>
                        <?php else: ?>
                            <p class="text-muted">No medicines available at the moment.</p>
                        <?php endif; ?>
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
    <script src="js/dashboard.js"></script>
</body>
</html>

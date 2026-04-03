<?php
/**
 * Helper Functions
 * Secure Online Medicine Ordering System
 */

// Start session if not already started
if (session_status() == PHP_SESSION_NONE) {
    session_start();
}

// Database connection
require_once 'database.php';
$database = new Database();
$conn = $database->getConnection();

// Security functions
function sanitize_input($data) {
    $data = trim($data);
    $data = stripslashes($data);
    $data = htmlspecialchars($data);
    return $data;
}

function validate_email($email) {
    return filter_var($email, FILTER_VALIDATE_EMAIL);
}

function hash_password($password) {
    return password_hash($password, PASSWORD_DEFAULT);
}

function verify_password($password, $hashed_password) {
    return password_verify($password, $hashed_password);
}

// Authentication functions
function is_logged_in() {
    return isset($_SESSION['user_id']);
}

function is_patient() {
    return isset($_SESSION['user_role']) && $_SESSION['user_role'] == 'patient';
}

function is_pharmacist() {
    return isset($_SESSION['user_role']) && $_SESSION['user_role'] == 'pharmacist';
}

function require_login() {
    if (!is_logged_in()) {
        header('Location: ../frontend/login.php');
        exit();
    }
}

function require_patient() {
    require_login();
    if (!is_patient()) {
        header('Location: ../frontend/login.php');
        exit();
    }
}

function require_pharmacist() {
    require_login();
    if (!is_pharmacist()) {
        header('Location: ../frontend/login.php');
        exit();
    }
}

// File upload functions
function upload_prescription($file, $user_id) {
    $target_dir = "../uploads/prescriptions/";
    
    // Create directory if it doesn't exist
    if (!file_exists($target_dir)) {
        mkdir($target_dir, 0777, true);
    }
    
    // Generate unique filename
    $file_extension = strtolower(pathinfo($file["name"], PATHINFO_EXTENSION));
    $allowed_extensions = ['jpg', 'jpeg', 'png', 'pdf'];
    
    if (!in_array($file_extension, $allowed_extensions)) {
        return ['success' => false, 'message' => 'Only JPG, JPEG, PNG, and PDF files are allowed'];
    }
    
    // Check file size (5MB max)
    if ($file["size"] > 5000000) {
        return ['success' => false, 'message' => 'File size must be less than 5MB'];
    }
    
    $unique_filename = "prescription_" . $user_id . "_" . time() . "." . $file_extension;
    $target_file = $target_dir . $unique_filename;
    
    if (move_uploaded_file($file["tmp_name"], $target_file)) {
        return ['success' => true, 'filename' => $unique_filename, 'filepath' => $target_file];
    } else {
        return ['success' => false, 'message' => 'Error uploading file'];
    }
}

// Notification functions
function create_notification($user_id, $title, $message, $type = 'info') {
    global $conn;
    
    $query = "INSERT INTO notifications (user_id, title, message, type) VALUES (?, ?, ?, ?)";
    $params = [$user_id, $title, $message, $type];
    
    $stmt = $conn->prepare($query);
    return $stmt->execute($params);
}

function get_unread_notifications($user_id) {
    global $conn;
    
    $query = "SELECT * FROM notifications WHERE user_id = ? AND is_read = FALSE ORDER BY created_at DESC LIMIT 10";
    $stmt = $conn->prepare($query);
    $stmt->execute([$user_id]);
    
    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}

function mark_notification_read($notification_id) {
    global $conn;
    
    $query = "UPDATE notifications SET is_read = TRUE WHERE id = ?";
    $stmt = $conn->prepare($query);
    return $stmt->execute([$notification_id]);
}

// Order status functions
function update_order_status($order_id, $status, $changed_by, $notes = '') {
    global $conn;
    
    try {
        $conn->beginTransaction();
        
        // Update order status
        $query = "UPDATE orders SET status = ?, processed_by = ?, updated_at = CURRENT_TIMESTAMP WHERE id = ?";
        $stmt = $conn->prepare($query);
        $stmt->execute([$status, $changed_by, $order_id]);
        
        // Add to status history
        $query = "INSERT INTO order_status_history (order_id, status, changed_by, notes) VALUES (?, ?, ?, ?)";
        $stmt = $conn->prepare($query);
        $stmt->execute([$order_id, $status, $changed_by, $notes]);
        
        // Notify user
        $order_query = "SELECT o.*, u.name as user_name, u.email as user_email FROM orders o JOIN users u ON o.user_id = u.id WHERE o.id = ?";
        $stmt = $conn->prepare($order_query);
        $stmt->execute([$order_id]);
        $order = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if ($order) {
            $title = "Order Status Update";
            $message = "Your order #{$order_id} has been {$status}.";
            create_notification($order['user_id'], $title, $message, 'info');
        }
        
        $conn->commit();
        return true;
    } catch (Exception $e) {
        $conn->rollback();
        error_log("Order status update error: " . $e->getMessage());
        return false;
    }
}

// Format currency
function format_currency($amount) {
    return 'RWF ' . number_format($amount, 2);
}

// Calculate distance between two GPS coordinates (in kilometers)
function calculate_distance($lat1, $lon1, $lat2, $lon2) {
    $earth_radius = 6371; // Earth's radius in kilometers
    
    $lat_diff = deg2rad($lat2 - $lat1);
    $lon_diff = deg2rad($lon2 - $lon1);
    
    $a = sin($lat_diff/2) * sin($lat_diff/2) + cos(deg2rad($lat1)) * cos(deg2rad($lat2)) * sin($lon_diff/2) * sin($lon_diff/2);
    $c = 2 * atan2(sqrt($a), sqrt(1-$a));
    
    return $earth_radius * $c;
}

// Generate random string for tokens
function generate_random_string($length = 32) {
    return bin2hex(random_bytes($length));
}

// Display success/error messages
function display_message($type, $message) {
    $class = $type == 'success' ? 'alert-success' : 'alert-danger';
    echo "<div class='alert {$class} alert-dismissible fade show' role='alert'>
            {$message}
            <button type='button' class='btn-close' data-bs-dismiss='alert'></button>
          </div>";
}

// Check if user has unread notifications
function has_unread_notifications($user_id) {
    global $conn;
    
    $query = "SELECT COUNT(*) as count FROM notifications WHERE user_id = ? AND is_read = FALSE";
    $stmt = $conn->prepare($query);
    $stmt->execute([$user_id]);
    $result = $stmt->fetch(PDO::FETCH_ASSOC);
    
    return $result['count'] > 0;
}
?>

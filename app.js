// Medicine Ordering System - Main Application JavaScript
class MedicineApp {
    constructor() {
        this.currentUser = null;
        this.currentPage = 'login';
        this.data = {
            users: [],
            medicines: [],
            pharmacies: [],
            orders: [],
            prescriptions: [],
            notifications: []
        };
    }

    // Initialize the application
    static init() {
        window.app = new MedicineApp();
        window.app.loadData().then(() => {
            window.app.checkAuth();
            window.app.render();
        });
    }

    // Load all data from JSON files
    async loadData() {
        try {
            const responses = await Promise.all([
                fetch('data/users.json'),
                fetch('data/medicines.json'),
                fetch('data/pharmacies.json'),
                fetch('data/admin.json'),
                fetch('data/gps_locations.json')
            ]);

            const [usersData, medicinesData, pharmaciesData, adminData, gpsData] = await Promise.all(
                responses.map(response => response.json())
            );

            this.data.users = usersData.users || [];
            this.data.medicines = medicinesData.medicines || [];
            this.data.pharmacies = gpsData.pharmacies || pharmaciesData.pharmacies || [];
            this.data.admin = adminData.admin || null;
            this.data.systemSettings = adminData.system_settings || {};
            this.data.medicalCenters = gpsData.medical_centers || [];

            // Load orders and prescriptions from localStorage
            this.data.orders = JSON.parse(localStorage.getItem('orders') || '[]');
            this.data.prescriptions = JSON.parse(localStorage.getItem('prescriptions') || '[]');
            this.data.notifications = JSON.parse(localStorage.getItem('notifications') || '[]');

        } catch (error) {
            console.error('Error loading data:', error);
            this.showMessage('Error loading application data', 'error');
        }
    }

    // Check if user is authenticated
    checkAuth() {
        const userData = localStorage.getItem('currentUser');
        if (userData) {
            this.currentUser = JSON.parse(userData);
            if (this.currentUser.role === 'admin') {
                this.currentPage = 'admin-dashboard';
            } else if (this.currentUser.role === 'pharmacist') {
                this.currentPage = 'pharmacist-dashboard';
            } else {
                this.currentPage = 'patient-dashboard';
            }
        }
    }

    // Save data to localStorage
    saveData() {
        localStorage.setItem('orders', JSON.stringify(this.data.orders));
        localStorage.setItem('prescriptions', JSON.stringify(this.data.prescriptions));
        localStorage.setItem('notifications', JSON.stringify(this.data.notifications));
    }

    // Render the current page
    render() {
        const navbar = document.getElementById('navbar');
        const mainContent = document.getElementById('main-content');

        // Render navbar
        navbar.innerHTML = this.renderNavbar();

        // Render main content based on current page
        switch (this.currentPage) {
            case 'login':
                mainContent.innerHTML = this.renderLoginPage();
                break;
            case 'admin-login':
                mainContent.innerHTML = this.renderAdminLoginPage();
                break;
            case 'register':
                mainContent.innerHTML = this.renderRegisterPage();
                break;
            case 'patient-dashboard':
                mainContent.innerHTML = this.renderPatientDashboard();
                break;
            case 'pharmacist-dashboard':
                mainContent.innerHTML = this.renderPharmacistDashboard();
                break;
            case 'admin-dashboard':
                mainContent.innerHTML = this.renderAdminDashboard();
                break;
            case 'medicines':
                mainContent.innerHTML = this.renderMedicinesPage();
                break;
            case 'orders':
                mainContent.innerHTML = this.renderOrdersPage();
                break;
            case 'prescriptions':
                mainContent.innerHTML = this.renderPrescriptionsPage();
                break;
            case 'pharmacies':
                mainContent.innerHTML = this.renderPharmaciesPage();
                break;
            default:
                mainContent.innerHTML = this.renderLoginPage();
        }

        // Add event listeners
        this.addEventListeners();
    }

    // Render navigation bar
    renderNavbar() {
        if (!this.currentUser) {
            return `
                <nav class="header navbar navbar-expand-lg navbar-dark">
                    <div class="container">
                        <a class="navbar-brand" href="#" onclick="app.navigateTo('login')">
                            <i class="fas fa-pills"></i> ${this.data.systemSettings.site_name || 'Medicine System'}
                        </a>
                        <div class="navbar-nav ms-auto">
                            <a class="nav-link" href="#" onclick="app.navigateTo('login')">Login</a>
                            <a class="nav-link" href="#" onclick="app.navigateTo('register')">Register</a>
                            <a class="nav-link" href="#" onclick="app.navigateTo('admin-login')">
                                <i class="fas fa-user-shield"></i> Admin
                            </a>
                        </div>
                    </div>
                </nav>
            `;
        }

        const isAdmin = this.currentUser.role === 'admin';
        const isPharmacist = this.currentUser.role === 'pharmacist';
        const unreadCount = this.data.notifications.filter(n => n.user_id === this.currentUser.id && !n.is_read).length;

        return `
            <nav class="header navbar navbar-expand-lg navbar-dark">
                <div class="container">
                    <a class="navbar-brand" href="#" onclick="app.navigateTo('${isAdmin ? 'admin-dashboard' : (isPharmacist ? 'pharmacist-dashboard' : 'patient-dashboard')}')">
                        <i class="fas fa-pills"></i> ${this.data.systemSettings.site_name || 'Medicine System'}
                    </a>
                    
                    <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav">
                        <span class="navbar-toggler-icon"></span>
                    </button>
                    
                    <div class="collapse navbar-collapse" id="navbarNav">
                        <ul class="navbar-nav me-auto">
                            ${isAdmin ? this.renderAdminNavItems() : (isPharmacist ? this.renderPharmacistNavItems() : this.renderPatientNavItems())}
                        </ul>
                        
                        <ul class="navbar-nav">
                            <li class="nav-item dropdown">
                                <a class="nav-link dropdown-toggle position-relative" href="#" role="button" data-bs-toggle="dropdown">
                                    <i class="fas fa-bell"></i>
                                    ${unreadCount > 0 ? `<span class="notification-badge">${unreadCount}</span>` : ''}
                                </a>
                                <ul class="dropdown-menu dropdown-menu-end">
                                    ${this.renderNotificationDropdown()}
                                </ul>
                            </li>
                            <li class="nav-item dropdown">
                                <a class="nav-link dropdown-toggle" href="#" role="button" data-bs-toggle="dropdown">
                                    <i class="fas fa-user"></i> ${this.currentUser.name}
                                </a>
                                <ul class="dropdown-menu dropdown-menu-end">
                                    <li><a class="dropdown-item" href="#" onclick="app.logout()">
                                        <i class="fas fa-sign-out-alt"></i> Logout
                                    </a></li>
                                </ul>
                            </li>
                        </ul>
                    </div>
                </div>
            </nav>
        `;
    }

    // Render admin navigation items
    renderAdminNavItems() {
        return `
            <li class="nav-item">
                <a class="nav-link ${this.currentPage === 'admin-dashboard' ? 'active' : ''}" 
                   href="#" onclick="app.navigateTo('admin-dashboard')">
                    <i class="fas fa-tachometer-alt"></i> Dashboard
                </a>
            </li>
            <li class="nav-item">
                <a class="nav-link ${this.currentPage === 'admin-users' ? 'active' : ''}" 
                   href="#" onclick="app.navigateTo('admin-users')">
                    <i class="fas fa-users"></i> Manage Users
                </a>
            </li>
            <li class="nav-item">
                <a class="nav-link ${this.currentPage === 'admin-pharmacies' ? 'active' : ''}" 
                   href="#" onclick="app.navigateTo('admin-pharmacies')">
                    <i class="fas fa-store"></i> Manage Pharmacies
                </a>
            </li>
            <li class="nav-item">
                <a class="nav-link ${this.currentPage === 'admin-medicines' ? 'active' : ''}" 
                   href="#" onclick="app.navigateTo('admin-medicines')">
                    <i class="fas fa-capsules"></i> Manage Medicines
                </a>
            </li>
            <li class="nav-item">
                <a class="nav-link ${this.currentPage === 'admin-orders' ? 'active' : ''}" 
                   href="#" onclick="app.navigateTo('admin-orders')">
                    <i class="fas fa-shopping-cart"></i> All Orders
                </a>
            </li>
            <li class="nav-item">
                <a class="nav-link ${this.currentPage === 'admin-settings' ? 'active' : ''}" 
                   href="#" onclick="app.navigateTo('admin-settings')">
                    <i class="fas fa-cog"></i> Settings
                </a>
            </li>
        `;
    }

    // Render patient navigation items
    renderPatientNavItems() {
        return `
            <li class="nav-item">
                <a class="nav-link ${this.currentPage === 'patient-dashboard' ? 'active' : ''}" 
                   href="#" onclick="app.navigateTo('patient-dashboard')">
                    <i class="fas fa-home"></i> Dashboard
                </a>
            </li>
            <li class="nav-item">
                <a class="nav-link ${this.currentPage === 'medicines' ? 'active' : ''}" 
                   href="#" onclick="app.navigateTo('medicines')">
                    <i class="fas fa-capsules"></i> Medicines
                </a>
            </li>
            <li class="nav-item">
                <a class="nav-link ${this.currentPage === 'orders' ? 'active' : ''}" 
                   href="#" onclick="app.navigateTo('orders')">
                    <i class="fas fa-shopping-cart"></i> My Orders
                </a>
            </li>
            <li class="nav-item">
                <a class="nav-link ${this.currentPage === 'prescriptions' ? 'active' : ''}" 
                   href="#" onclick="app.navigateTo('prescriptions')">
                    <i class="fas fa-file-medical"></i> Prescriptions
                </a>
            </li>
            <li class="nav-item">
                <a class="nav-link ${this.currentPage === 'pharmacies' ? 'active' : ''}" 
                   href="#" onclick="app.navigateTo('pharmacies')">
                    <i class="fas fa-map-marked-alt"></i> Pharmacies
                </a>
            </li>
        `;
    }

    // Render pharmacist navigation items
    renderPharmacistNavItems() {
        return `
            <li class="nav-item">
                <a class="nav-link ${this.currentPage === 'pharmacist-dashboard' ? 'active' : ''}" 
                   href="#" onclick="app.navigateTo('pharmacist-dashboard')">
                    <i class="fas fa-tachometer-alt"></i> Dashboard
                </a>
            </li>
            <li class="nav-item">
                <a class="nav-link ${this.currentPage === 'orders' ? 'active' : ''}" 
                   href="#" onclick="app.navigateTo('orders')">
                    <i class="fas fa-shopping-cart"></i> Manage Orders
                </a>
            </li>
            <li class="nav-item">
                <a class="nav-link" href="#" onclick="app.showMessage('Prescription verification coming soon', 'info')">
                    <i class="fas fa-file-medical"></i> Verify Prescriptions
                </a>
            </li>
            <li class="nav-item">
                <a class="nav-link" href="#" onclick="app.showMessage('Medicine management coming soon', 'info')">
                    <i class="fas fa-capsules"></i> Manage Medicines
                </a>
            </li>
        `;
    }

    // Render notification dropdown
    renderNotificationDropdown() {
        const notifications = this.data.notifications.filter(n => n.user_id === this.currentUser.id && !n.is_read).slice(0, 5);
        
        if (notifications.length === 0) {
            return '<li><span class="dropdown-item">No new notifications</span></li>';
        }

        return notifications.map(notification => `
            <li class="notification-item unread">
                <small class="text-muted">${new Date(notification.created_at).toLocaleDateString()}</small>
                <div>${notification.title}</div>
                <small>${notification.message}</small>
            </li>
        `).join('') + '<li><hr class="dropdown-divider"></li><li><a class="dropdown-item" href="#" onclick="app.markAllNotificationsRead()">Mark all as read</a></li>';
    }

    // Render login page
    renderLoginPage() {
        return `
            <div class="container mt-5">
                <div class="row justify-content-center">
                    <div class="col-md-6 col-lg-4">
                        <div class="card shadow">
                            <div class="card-header text-center">
                                <h4><i class="fas fa-pills"></i> Medicine Ordering System</h4>
                                <p class="mb-0">Musanze District, Rwanda</p>
                            </div>
                            <div class="card-body">
                                <form id="loginForm">
                                    <div class="mb-3">
                                        <label for="email" class="form-label">
                                            <i class="fas fa-envelope"></i> Email Address
                                        </label>
                                        <input type="email" class="form-control" id="email" required>
                                    </div>
                                    
                                    <div class="mb-3">
                                        <label for="password" class="form-label">
                                            <i class="fas fa-lock"></i> Password
                                        </label>
                                        <input type="password" class="form-control" id="password" required>
                                    </div>
                                    
                                    <button type="submit" class="btn btn-primary w-100">
                                        <i class="fas fa-sign-in-alt"></i> Login
                                    </button>
                                </form>
                                
                                <hr>
                                
                                <div class="text-center">
                                    <p class="mb-0">Don't have an account?</p>
                                    <a href="#" onclick="app.navigateTo('register')" class="btn btn-outline-primary btn-sm">
                                        <i class="fas fa-user-plus"></i> Register Here
                                    </a>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        `;
    }

    // Render register page
    renderRegisterPage() {
        return `
            <div class="container mt-5">
                <div class="row justify-content-center">
                    <div class="col-md-8 col-lg-6">
                        <div class="card shadow">
                            <div class="card-header text-center">
                                <h4><i class="fas fa-user-plus"></i> Create Account</h4>
                                <p class="mb-0">Join Medicine Ordering System - Musanze District</p>
                            </div>
                            <div class="card-body">
                                <form id="registerForm">
                                    <div class="row">
                                        <div class="col-md-6 mb-3">
                                            <label for="name" class="form-label">
                                                <i class="fas fa-user"></i> Full Name *
                                            </label>
                                            <input type="text" class="form-control" id="name" required>
                                        </div>
                                        
                                        <div class="col-md-6 mb-3">
                                            <label for="email" class="form-label">
                                                <i class="fas fa-envelope"></i> Email Address *
                                            </label>
                                            <input type="email" class="form-control" id="email" required>
                                        </div>
                                    </div>
                                    
                                    <div class="row">
                                        <div class="col-md-6 mb-3">
                                            <label for="password" class="form-label">
                                                <i class="fas fa-lock"></i> Password *
                                            </label>
                                            <input type="password" class="form-control" id="password" minlength="6" required>
                                            <small class="text-muted">Minimum 6 characters</small>
                                        </div>
                                        
                                        <div class="col-md-6 mb-3">
                                            <label for="confirmPassword" class="form-label">
                                                <i class="fas fa-lock"></i> Confirm Password *
                                            </label>
                                            <input type="password" class="form-control" id="confirmPassword" minlength="6" required>
                                        </div>
                                    </div>
                                    
                                    <div class="row">
                                        <div class="col-md-6 mb-3">
                                            <label for="phone" class="form-label">
                                                <i class="fas fa-phone"></i> Phone Number
                                            </label>
                                            <input type="tel" class="form-control" id="phone">
                                        </div>
                                        
                                        <div class="col-md-6 mb-3">
                                            <label for="role" class="form-label">
                                                <i class="fas fa-user-tag"></i> Account Type *
                                            </label>
                                            <select class="form-select" id="role" required>
                                                <option value="">Select Role</option>
                                                <option value="patient">Patient</option>
                                                <option value="pharmacist">Pharmacist</option>
                                            </select>
                                        </div>
                                    </div>
                                    
                                    <div class="mb-3">
                                        <label for="address" class="form-label">
                                            <i class="fas fa-map-marker-alt"></i> Address
                                        </label>
                                        <textarea class="form-control" id="address" rows="2"></textarea>
                                    </div>
                                    
                                    <button type="submit" class="btn btn-primary w-100">
                                        <i class="fas fa-user-plus"></i> Create Account
                                    </button>
                                </form>
                                
                                <hr>
                                
                                <div class="text-center">
                                    <p class="mb-0">Already have an account?</p>
                                    <a href="#" onclick="app.navigateTo('login')" class="btn btn-outline-primary btn-sm">
                                        <i class="fas fa-sign-in-alt"></i> Login Here
                                    </a>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        `;
    }

    // Render patient dashboard
    renderPatientDashboard() {
        const userOrders = this.data.orders.filter(order => order.user_id === this.currentUser.id);
        const availableMedicines = this.data.medicines.filter(medicine => medicine.quantity_in_stock > 0);
        const unreadNotifications = this.data.notifications.filter(n => n.user_id === this.currentUser.id && !n.is_read);

        return `
            <div class="container mt-4">
                <div class="row">
                    <div class="col-12">
                        <h2>Welcome, ${this.currentUser.name}!</h2>
                        <p class="text-muted">Order medicines online from licensed pharmacies in Musanze District</p>
                    </div>
                </div>

                <!-- Dashboard Stats -->
                <div class="row mb-4">
                    <div class="col-md-3">
                        <div class="dashboard-card">
                            <div class="dashboard-stat">
                                <h3>${userOrders.length}</h3>
                                <p>Recent Orders</p>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-3">
                        <div class="dashboard-card">
                            <div class="dashboard-stat">
                                <h3>${availableMedicines.length}</h3>
                                <p>Available Medicines</p>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-3">
                        <div class="dashboard-card">
                            <div class="dashboard-stat">
                                <h3>${unreadNotifications.length}</h3>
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
                                ${userOrders.length > 0 ? this.renderOrdersTable(userOrders.slice(0, 5)) : `
                                    <div class="text-center py-4">
                                        <i class="fas fa-shopping-cart fa-3x text-muted mb-3"></i>
                                        <p class="text-muted">You haven't placed any orders yet.</p>
                                        <a href="#" onclick="app.navigateTo('medicines')" class="btn btn-primary">Browse Medicines</a>
                                    </div>
                                `}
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
                                    <a href="#" onclick="app.navigateTo('medicines')" class="btn btn-primary">
                                        <i class="fas fa-capsules"></i> Browse Medicines
                                    </a>
                                    <a href="#" onclick="app.navigateTo('prescriptions')" class="btn btn-success">
                                        <i class="fas fa-file-medical"></i> Upload Prescription
                                    </a>
                                    <a href="#" onclick="app.navigateTo('pharmacies')" class="btn btn-info">
                                        <i class="fas fa-map-marked-alt"></i> Find Pharmacies
                                    </a>
                                    <a href="#" onclick="app.navigateTo('orders')" class="btn btn-warning">
                                        <i class="fas fa-list"></i> View Orders
                                    </a>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        `;
    }

    // Render admin dashboard
    renderAdminDashboard() {
        const allUsers = this.data.users;
        const allOrders = this.data.orders;
        const allPharmacies = this.data.pharmacies;
        const pendingOrders = allOrders.filter(order => order.status === 'pending');
        const totalMedicines = this.data.medicines.length;
        const lowStockMedicines = this.data.medicines.filter(m => m.quantity_in_stock < 10);

        return `
            <div class="container mt-4">
                <div class="row">
                    <div class="col-12">
                        <h2><i class="fas fa-user-shield"></i> Administrator Dashboard</h2>
                        <p class="text-muted">System administration and management</p>
                    </div>
                </div>

                <!-- System Statistics -->
                <div class="row mb-4">
                    <div class="col-md-3">
                        <div class="dashboard-card">
                            <div class="dashboard-stat">
                                <h3>${allUsers.length}</h3>
                                <p>Total Users</p>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-3">
                        <div class="dashboard-card">
                            <div class="dashboard-stat">
                                <h3>${allPharmacies.length}</h3>
                                <p>Pharmacies</p>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-3">
                        <div class="dashboard-card">
                            <div class="dashboard-stat">
                                <h3>${totalMedicines}</h3>
                                <p>Total Medicines</p>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-3">
                        <div class="dashboard-card">
                            <div class="dashboard-stat">
                                <h3>${allOrders.length}</h3>
                                <p>Total Orders</p>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="row mb-4">
                    <div class="col-md-3">
                        <div class="dashboard-card">
                            <div class="dashboard-stat">
                                <h3>${pendingOrders.length}</h3>
                                <p>Pending Orders</p>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-3">
                        <div class="dashboard-card">
                            <div class="dashboard-stat">
                                <h3>${lowStockMedicines.length}</h3>
                                <p>Low Stock Items</p>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-3">
                        <div class="dashboard-card">
                            <div class="dashboard-stat">
                                <h3>${this.data.medicalCenters.length}</h3>
                                <p>Medical Centers</p>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-3">
                        <div class="dashboard-card">
                            <div class="dashboard-stat">
                                <h3>24/7</h3>
                                <p>System Uptime</p>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="row">
                    <!-- Quick Actions -->
                    <div class="col-lg-6">
                        <div class="card">
                            <div class="card-header">
                                <h5><i class="fas fa-bolt"></i> Quick Actions</h5>
                            </div>
                            <div class="card-body">
                                <div class="d-grid gap-2">
                                    <a href="#" onclick="app.navigateTo('admin-users')" class="btn btn-primary">
                                        <i class="fas fa-users"></i> Manage Users
                                    </a>
                                    <a href="#" onclick="app.navigateTo('admin-pharmacies')" class="btn btn-success">
                                        <i class="fas fa-store"></i> Manage Pharmacies
                                    </a>
                                    <a href="#" onclick="app.navigateTo('admin-medicines')" class="btn btn-info">
                                        <i class="fas fa-capsules"></i> Manage Medicines
                                    </a>
                                    <a href="#" onclick="app.navigateTo('admin-orders')" class="btn btn-warning">
                                        <i class="fas fa-shopping-cart"></i> View All Orders
                                    </a>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- System Status -->
                    <div class="col-lg-6">
                        <div class="card">
                            <div class="card-header">
                                <h5><i class="fas fa-server"></i> System Status</h5>
                            </div>
                            <div class="card-body">
                                <div class="row">
                                    <div class="col-md-6">
                                        <h6>Registration Status</h6>
                                        <span class="badge bg-${this.data.systemSettings.registration_enabled ? 'success' : 'danger'}">
                                            ${this.data.systemSettings.registration_enabled ? 'Enabled' : 'Disabled'}
                                        </span>
                                    </div>
                                    <div class="col-md-6">
                                        <h6>Maintenance Mode</h6>
                                        <span class="badge bg-${this.data.systemSettings.maintenance_mode ? 'warning' : 'success'}">
                                            ${this.data.systemSettings.maintenance_mode ? 'Active' : 'Normal'}
                                        </span>
                                    </div>
                                </div>
                                <div class="row mt-3">
                                    <div class="col-md-6">
                                        <h6>System Version</h6>
                                        <span class="badge bg-info">${this.data.systemSettings.version || '1.0.0'}</span>
                                    </div>
                                    <div class="col-md-6">
                                        <h6>Last Backup</h6>
                                        <span class="badge bg-secondary">Today</span>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Recent Activity -->
                <div class="row">
                    <div class="col-12">
                        <div class="card">
                            <div class="card-header">
                                <h5><i class="fas fa-clock"></i> Recent Activity</h5>
                            </div>
                            <div class="card-body">
                                ${this.renderRecentActivity()}
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        `;
    }

    // Render pharmacist dashboard
    renderPharmacistDashboard() {
        const allOrders = this.data.orders;
        const pendingOrders = allOrders.filter(order => order.status === 'pending');
        const pendingPrescriptions = this.data.prescriptions.filter(p => p.status === 'pending');
        const lowStockMedicines = this.data.medicines.filter(m => m.quantity_in_stock < 10);

        return `
            <div class="container mt-4">
                <div class="row">
                    <div class="col-12">
                        <h2>Pharmacist Dashboard</h2>
                        <p class="text-muted">Manage your pharmacy operations</p>
                    </div>
                </div>

                <!-- Statistics Cards -->
                <div class="row mb-4">
                    <div class="col-md-3">
                        <div class="dashboard-card">
                            <div class="dashboard-stat">
                                <h3>${allOrders.length}</h3>
                                <p>Total Orders</p>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-3">
                        <div class="dashboard-card">
                            <div class="dashboard-stat">
                                <h3>${pendingOrders.length}</h3>
                                <p>Pending Orders</p>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-3">
                        <div class="dashboard-card">
                            <div class="dashboard-stat">
                                <h3>${pendingPrescriptions.length}</h3>
                                <p>Pending Prescriptions</p>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-3">
                        <div class="dashboard-card">
                            <div class="dashboard-stat">
                                <h3>${lowStockMedicines.length}</h3>
                                <p>Low Stock Items</p>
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
                                ${allOrders.length > 0 ? this.renderOrdersTable(allOrders.slice(0, 5), true) : `
                                    <div class="text-center py-4">
                                        <i class="fas fa-shopping-cart fa-3x text-muted mb-3"></i>
                                        <p class="text-muted">No orders received yet</p>
                                    </div>
                                `}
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
                                    <a href="#" onclick="app.navigateTo('orders')" class="btn btn-primary">
                                        <i class="fas fa-shopping-cart"></i> Manage Orders
                                    </a>
                                    <a href="#" onclick="app.showMessage('Prescription verification coming soon', 'info')" class="btn btn-success">
                                        <i class="fas fa-file-medical"></i> Verify Prescriptions
                                    </a>
                                    <a href="#" onclick="app.showMessage('Medicine management coming soon', 'info')" class="btn btn-info">
                                        <i class="fas fa-capsules"></i> Manage Medicines
                                    </a>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        `;
    }

    // Render orders table
    renderOrdersTable(orders, isPharmacist = false) {
        return `
            <div class="table-responsive">
                <table class="table table-hover">
                    <thead>
                        <tr>
                            <th>Order ID</th>
                            ${isPharmacist ? '<th>Patient</th>' : ''}
                            <th>Medicine</th>
                            <th>Quantity</th>
                            <th>Total Price</th>
                            <th>Status</th>
                            <th>Date</th>
                        </tr>
                    </thead>
                    <tbody>
                        ${orders.map(order => {
                            const medicine = this.data.medicines.find(m => m.id === order.medicine_id);
                            const user = this.data.users.find(u => u.id === order.user_id);
                            return `
                                <tr>
                                    <td>#${order.id}</td>
                                    ${isPharmacist ? `<td>${user ? user.name : 'Unknown'}</td>` : ''}
                                    <td>${medicine ? medicine.name : 'Unknown'}</td>
                                    <td>${order.quantity}</td>
                                    <td>RWF ${order.total_price.toFixed(2)}</td>
                                    <td>
                                        <span class="order-status status-${order.status}">
                                            ${order.status.charAt(0).toUpperCase() + order.status.slice(1)}
                                        </span>
                                    </td>
                                    <td>${new Date(order.created_at).toLocaleDateString()}</td>
                                </tr>
                            `;
                        }).join('')}
                    </tbody>
                </table>
            </div>
            <div class="text-center mt-3">
                <a href="#" onclick="app.navigateTo('orders')" class="btn btn-primary">View All Orders</a>
            </div>
        `;
    }

    // Render medicines page
    renderMedicinesPage() {
        const medicines = this.data.medicines.filter(medicine => medicine.quantity_in_stock > 0);
        const categories = [...new Set(medicines.map(m => m.category))];

        return `
            <div class="container mt-4">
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
                                <div class="row">
                                    <div class="col-md-6">
                                        <div class="search-box">
                                            <i class="fas fa-search"></i>
                                            <input type="text" class="form-control" id="medicineSearch" 
                                                   placeholder="Search medicines by name or description...">
                                        </div>
                                    </div>
                                    <div class="col-md-3">
                                        <select class="form-select" id="categoryFilter">
                                            <option value="">All Categories</option>
                                            ${categories.map(cat => `<option value="${cat}">${cat}</option>`).join('')}
                                        </select>
                                    </div>
                                    <div class="col-md-3">
                                        <button class="btn btn-primary w-100" onclick="app.filterMedicines()">
                                            <i class="fas fa-search"></i> Search
                                        </button>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Medicines Grid -->
                <div class="row" id="medicinesGrid">
                    ${medicines.map(medicine => this.renderMedicineCard(medicine)).join('')}
                </div>
            </div>
        `;
    }

    // Render medicine card
    renderMedicineCard(medicine) {
        const pharmacy = this.data.pharmacies.find(p => p.id === medicine.pharmacy_id);
        return `
            <div class="col-lg-4 col-md-6 mb-4">
                <div class="card h-100">
                    <div class="card-body">
                        <h5 class="card-title">${medicine.name}</h5>
                        <p class="text-muted small mb-2">
                            <i class="fas fa-store"></i> ${pharmacy ? pharmacy.name : 'Unknown Pharmacy'}
                        </p>
                        
                        ${medicine.category ? `<span class="badge bg-info mb-2">${medicine.category}</span>` : ''}
                        
                        <p class="card-text">${medicine.description}</p>
                        
                        <div class="d-flex justify-content-between align-items-center mb-3">
                            <div>
                                <span class="medicine-price">RWF ${medicine.price.toFixed(2)}</span>
                                <small class="text-muted d-block">per unit</small>
                            </div>
                            <div class="text-end">
                                ${medicine.quantity_in_stock > 10 ? 
                                    `<span class="text-success"><i class="fas fa-check-circle"></i> In Stock</span>` :
                                    medicine.quantity_in_stock > 0 ?
                                    `<span class="text-warning"><i class="fas fa-exclamation-triangle"></i> ${medicine.quantity_in_stock} left</span>` :
                                    `<span class="text-danger"><i class="fas fa-times-circle"></i> Out of Stock</span>`
                                }
                            </div>
                        </div>
                        
                        ${medicine.quantity_in_stock > 0 ? 
                            `<button class="btn btn-primary w-100" onclick="app.orderMedicine(${medicine.id})">
                                <i class="fas fa-shopping-cart"></i> Order Now
                            </button>` :
                            `<button class="btn btn-secondary w-100" disabled>
                                <i class="fas fa-times-circle"></i> Out of Stock
                            </button>`
                        }
                    </div>
                </div>
            </div>
        `;
    }

    // Render orders page
    renderOrdersPage() {
        const orders = this.currentUser.role === 'pharmacist' ? 
            this.data.orders : 
            this.data.orders.filter(order => order.user_id === this.currentUser.id);

        return `
            <div class="container mt-4">
                <div class="row">
                    <div class="col-12">
                        <h2><i class="fas fa-shopping-cart"></i> ${this.currentUser.role === 'pharmacist' ? 'Manage Orders' : 'My Orders'}</h2>
                        <p class="text-muted">${this.currentUser.role === 'pharmacist' ? 'Process and track customer orders' : 'Track your medicine orders'}</p>
                    </div>
                </div>

                <div class="card">
                    <div class="card-header">
                        <h5><i class="fas fa-list"></i> Orders List</h5>
                        <small>Total: ${orders.length} orders</small>
                    </div>
                    <div class="card-body">
                        ${orders.length > 0 ? this.renderOrdersTable(orders, this.currentUser.role === 'pharmacist') : `
                            <div class="text-center py-5">
                                <i class="fas fa-shopping-cart fa-4x text-muted mb-3"></i>
                                <h4>No orders found</h4>
                                <p class="text-muted">${this.currentUser.role === 'patient' ? 'You haven\'t placed any orders yet.' : 'No orders have been received yet.'}</p>
                                ${this.currentUser.role === 'patient' ? '<a href="#" onclick="app.navigateTo(\'medicines\')" class="btn btn-primary">Browse Medicines</a>' : ''}
                            </div>
                        `}
                    </div>
                </div>
            </div>
        `;
    }

    // Render prescriptions page
    renderPrescriptionsPage() {
        const prescriptions = this.data.prescriptions.filter(p => p.user_id === this.currentUser.id);

        return `
            <div class="container mt-4">
                <div class="row">
                    <div class="col-12">
                        <h2><i class="fas fa-file-medical"></i> My Prescriptions</h2>
                        <p class="text-muted">Manage your prescription uploads and verification status</p>
                    </div>
                </div>

                <div class="row">
                    <div class="col-lg-8">
                        <div class="card">
                            <div class="card-header">
                                <h5><i class="fas fa-history"></i> Prescription History</h5>
                            </div>
                            <div class="card-body">
                                ${prescriptions.length > 0 ? `
                                    <div class="table-responsive">
                                        <table class="table table-hover">
                                            <thead>
                                                <tr>
                                                    <th>File Name</th>
                                                    <th>Status</th>
                                                    <th>Uploaded Date</th>
                                                    <th>Actions</th>
                                                </tr>
                                            </thead>
                                            <tbody>
                                                ${prescriptions.map(prescription => `
                                                    <tr>
                                                        <td>${prescription.original_filename}</td>
                                                        <td>
                                                            <span class="badge bg-${prescription.status === 'verified' ? 'success' : (prescription.status === 'rejected' ? 'danger' : 'warning')}">
                                                                ${prescription.status.charAt(0).toUpperCase() + prescription.status.slice(1)}
                                                            </span>
                                                        </td>
                                                        <td>${new Date(prescription.created_at).toLocaleDateString()}</td>
                                                        <td>
                                                            <button class="btn btn-sm btn-outline-primary" onclick="app.viewPrescription(${prescription.id})">
                                                                <i class="fas fa-eye"></i> View
                                                            </button>
                                                        </td>
                                                    </tr>
                                                `).join('')}
                                            </tbody>
                                        </table>
                                    </div>
                                ` : `
                                    <div class="text-center py-4">
                                        <i class="fas fa-file-medical fa-3x text-muted mb-3"></i>
                                        <p class="text-muted">No prescriptions uploaded yet</p>
                                    </div>
                                `}
                            </div>
                        </div>
                    </div>

                    <div class="col-lg-4">
                        <div class="card">
                            <div class="card-header">
                                <h5><i class="fas fa-upload"></i> Upload New Prescription</h5>
                            </div>
                            <div class="card-body">
                                <div class="upload-area" onclick="document.getElementById('prescriptionFile').click()">
                                    <i class="fas fa-cloud-upload-alt fa-3x text-muted mb-3"></i>
                                    <h5>Drop your prescription here</h5>
                                    <p class="text-muted">or click to browse</p>
                                    <p class="small text-muted">Supported formats: JPG, JPEG, PNG, PDF (Max 5MB)</p>
                                    <input type="file" id="prescriptionFile" style="display: none;" accept=".jpg,.jpeg,.png,.pdf">
                                </div>
                                <button class="btn btn-primary w-100 mt-3" onclick="app.uploadPrescription()">
                                    <i class="fas fa-upload"></i> Upload Prescription
                                </button>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        `;
    }

    // Render recent activity
    renderRecentActivity() {
        const recentOrders = this.data.orders.slice(0, 5);
        const recentUsers = this.data.users.slice(0, 3);
        
        return `
            <div class="timeline">
                ${recentOrders.map(order => {
                    const user = this.data.users.find(u => u.id === order.user_id);
                    const medicine = this.data.medicines.find(m => m.id === order.medicine_id);
                    return `
                        <div class="timeline-item mb-3">
                            <div class="timeline-marker bg-primary"></div>
                            <div class="timeline-content">
                                <h6>New Order</h6>
                                <p class="mb-1">${user ? user.name : 'Unknown'} ordered ${medicine ? medicine.name : 'Unknown'}</p>
                                <small class="text-muted">${new Date(order.created_at).toLocaleString()}</small>
                                <span class="badge bg-info">${order.status}</span>
                            </div>
                        </div>
                    `;
                }).join('')}
                
                ${recentUsers.map(user => `
                    <div class="timeline-item mb-3">
                        <div class="timeline-marker bg-success"></div>
                        <div class="timeline-content">
                            <h6>New User</h6>
                            <p class="mb-1">${user.name} registered as ${user.role}</p>
                            <small class="text-muted">${new Date(user.created_at).toLocaleString()}</small>
                            <span class="badge bg-secondary">${user.role}</span>
                        </div>
                    </div>
                `).join('')}
            </div>
        `;
    }

    // Render pharmacies page with GPS
    renderPharmaciesPage() {
        return `
            <div class="container mt-4">
                <div class="row">
                    <div class="col-12">
                        <h2><i class="fas fa-map-marked-alt"></i> Pharmacies in Musanze District</h2>
                        <p class="text-muted">Find licensed pharmacies near you with GPS location</p>
                    </div>
                </div>

                <!-- GPS Controls -->
                <div class="row mb-4">
                    <div class="col-12">
                        <div class="card">
                            <div class="card-body">
                                <div class="row">
                                    <div class="col-md-4">
                                        <button class="btn btn-primary w-100" onclick="app.getCurrentLocation()">
                                            <i class="fas fa-location-crosshairs"></i> Get My Location
                                        </button>
                                    </div>
                                    <div class="col-md-4">
                                        <div class="search-box">
                                            <i class="fas fa-search"></i>
                                            <input type="text" class="form-control" id="pharmacySearch" 
                                                   placeholder="Search pharmacies by name or address...">
                                        </div>
                                    </div>
                                    <div class="col-md-4">
                                        <select class="form-select" id="serviceFilter">
                                            <option value="">All Services</option>
                                            <option value="Prescription Filling">Prescription Filling</option>
                                            <option value="Emergency Services">Emergency Services</option>
                                            <option value="Over-the-Counter">Over-the-Counter</option>
                                        </select>
                                    </div>
                                </div>
                                <div class="row mt-3">
                                    <div class="col-12">
                                        <div class="form-check">
                                            <input class="form-check-input" type="checkbox" id="showMap" checked>
                                            <label class="form-check-label" for="showMap">
                                                Show Map View
                                            </label>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Map Container -->
                <div class="row mb-4" id="mapContainer" style="display: none;">
                    <div class="col-12">
                        <div class="card">
                            <div class="card-header">
                                <h5><i class="fas fa-map"></i> Pharmacy Locations</h5>
                            </div>
                            <div class="card-body">
                                <div id="pharmacyMap" style="height: 500px; width: 100%;"></div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Pharmacies Grid -->
                <div class="row" id="pharmaciesGrid">
                    ${this.data.pharmacies.map(pharmacy => this.renderPharmacyCard(pharmacy)).join('')}
                </div>
            </div>
        `;
    }

    // Render pharmacy card with enhanced info
    renderPharmacyCard(pharmacy) {
        const distance = this.userLocation ? this.calculateDistance(pharmacy.latitude, pharmacy.longitude) : 0;
        return `
            <div class="col-lg-6 mb-4">
                <div class="card h-100">
                    <div class="card-body">
                        <div class="d-flex justify-content-between align-items-start mb-3">
                            <div>
                                <h5 class="card-title">
                                    <i class="fas fa-store"></i> ${pharmacy.name}
                                </h5>
                                <div class="rating mb-2">
                                    ${this.renderStars(pharmacy.rating || 0)}
                                    <small class="text-muted">(${pharmacy.rating || 0}/5.0)</small>
                                </div>
                            </div>
                            <div class="text-end">
                                <span class="badge bg-${distance < 5 ? 'success' : (distance < 10 ? 'warning' : 'secondary')}">
                                    ${distance > 0 ? distance.toFixed(1) + ' km away' : 'Distance unknown'}
                                </span>
                            </div>
                        </div>
                        
                        <p class="card-text">
                            <i class="fas fa-map-marker-alt"></i> ${pharmacy.address}<br>
                            <i class="fas fa-phone"></i> ${pharmacy.phone}<br>
                            <i class="fas fa-envelope"></i> ${pharmacy.email}
                        </p>
                        
                        <div class="mb-3">
                            <h6>Opening Hours:</h6>
                            <small class="text-muted">${pharmacy.opening_hours || 'Not specified'}</small>
                        </div>
                        
                        <div class="mb-3">
                            <h6>Services:</h6>
                            <div>
                                ${(pharmacy.services || []).map(service => 
                                    `<span class="badge bg-info me-1">${service}</span>`
                                ).join(' ')}
                            </div>
                        </div>
                        
                        <div class="d-grid gap-2">
                            <button class="btn btn-primary" onclick="app.getDirections(${pharmacy.latitude}, ${pharmacy.longitude})">
                                <i class="fas fa-directions"></i> Get Directions
                            </button>
                            <button class="btn btn-outline-primary" onclick="app.callPharmacy('${pharmacy.phone}')">
                                <i class="fas fa-phone"></i> Call Pharmacy
                            </button>
                            <button class="btn btn-outline-secondary" onclick="app.viewPharmacyDetails(${pharmacy.id})">
                                <i class="fas fa-info-circle"></i> View Details
                            </button>
                        </div>
                    </div>
                </div>
            </div>
        `;
    }

    // Render star rating
    renderStars(rating) {
        const fullStars = Math.floor(rating);
        const halfStar = rating % 1 >= 0.5;
        const emptyStars = 5 - fullStars - (halfStar ? 1 : 0);
        
        let stars = '';
        for (let i = 0; i < fullStars; i++) {
            stars += '<i class="fas fa-star text-warning"></i>';
        }
        if (halfStar) {
            stars += '<i class="fas fa-star-half-alt text-warning"></i>';
        }
        for (let i = 0; i < emptyStars; i++) {
            stars += '<i class="far fa-star text-warning"></i>';
        }
        return stars;
    }

    // Add event listeners
    addEventListeners() {
        // Login form
        const loginForm = document.getElementById('loginForm');
        if (loginForm) {
            loginForm.addEventListener('submit', (e) => {
                e.preventDefault();
                this.handleLogin();
            });
        }

        // Admin login form
        const adminLoginForm = document.getElementById('adminLoginForm');
        if (adminLoginForm) {
            adminLoginForm.addEventListener('submit', (e) => {
                e.preventDefault();
                this.handleAdminLogin();
            });
        }

        // Register form
        const registerForm = document.getElementById('registerForm');
        if (registerForm) {
            registerForm.addEventListener('submit', (e) => {
                e.preventDefault();
                this.handleRegister();
            });
        }

        // Medicine search
        const searchInput = document.getElementById('medicineSearch');
        if (searchInput) {
            searchInput.addEventListener('input', () => this.filterMedicines());
        }

        // Pharmacy search
        const pharmacySearchInput = document.getElementById('pharmacySearch');
        if (pharmacySearchInput) {
            pharmacySearchInput.addEventListener('input', () => this.filterPharmacies());
        }

        // Service filter
        const serviceFilter = document.getElementById('serviceFilter');
        if (serviceFilter) {
            serviceFilter.addEventListener('change', () => this.filterPharmacies());
        }

        // Show map checkbox
        const showMapCheckbox = document.getElementById('showMap');
        if (showMapCheckbox) {
            showMapCheckbox.addEventListener('change', (e) => {
                const mapContainer = document.getElementById('mapContainer');
                const gridContainer = document.getElementById('pharmaciesGrid');
                if (e.target.checked) {
                    mapContainer.style.display = 'block';
                    gridContainer.style.display = 'none';
                    this.initializeMap();
                } else {
                    mapContainer.style.display = 'none';
                    gridContainer.style.display = 'flex';
                }
            });
        }
    }

    // Handle login
    handleLogin() {
        const email = document.getElementById('email').value;
        const password = document.getElementById('password').value;

        const user = this.data.users.find(u => u.email === email);
        if (user && this.validatePassword(password, user.password)) {
            this.currentUser = user;
            localStorage.setItem('currentUser', JSON.stringify(user));
            this.showMessage('Login successful!', 'success');
            this.currentPage = user.role === 'pharmacist' ? 'pharmacist-dashboard' : 'patient-dashboard';
            this.render();
        } else {
            this.showMessage('Invalid email or password', 'error');
        }
    }

    // Handle registration
    handleRegister() {
        const formData = {
            name: document.getElementById('name').value,
            email: document.getElementById('email').value,
            password: document.getElementById('password').value,
            confirmPassword: document.getElementById('confirmPassword').value,
            phone: document.getElementById('phone').value,
            role: document.getElementById('role').value,
            address: document.getElementById('address').value
        };

        // Validation
        if (!formData.name || !formData.email || !formData.password || !formData.confirmPassword || !formData.role) {
            this.showMessage('Please fill in all required fields', 'error');
            return;
        }

        if (formData.password !== formData.confirmPassword) {
            this.showMessage('Passwords do not match', 'error');
            return;
        }

        if (formData.password.length < 6) {
            this.showMessage('Password must be at least 6 characters long', 'error');
            return;
        }

        // Check if email already exists
        if (this.data.users.find(u => u.email === formData.email)) {
            this.showMessage('Email address already registered', 'error');
            return;
        }

        // Create new user
        const newUser = {
            id: Math.max(...this.data.users.map(u => u.id)) + 1,
            name: formData.name,
            email: formData.email,
            password: this.hashPassword(formData.password),
            role: formData.role,
            phone: formData.phone,
            address: formData.address,
            created_at: new Date().toISOString(),
            updated_at: new Date().toISOString()
        };

        this.data.users.push(newUser);
        
        // Save to localStorage (in a real app, this would be saved to a database)
        const usersData = { users: this.data.users };
        // In a real implementation, you'd save this to a file or database
        
        this.showMessage('Registration successful! Please login.', 'success');
        this.navigateTo('login');
    }

    // Navigate to page
    navigateTo(page) {
        this.currentPage = page;
        this.render();
    }

    // Logout
    logout() {
        this.currentUser = null;
        localStorage.removeItem('currentUser');
        this.currentPage = 'login';
        this.render();
        this.showMessage('Logged out successfully', 'success');
    }

    // Order medicine
    orderMedicine(medicineId) {
        if (!this.currentUser) {
            this.showMessage('Please login to order medicines', 'error');
            this.navigateTo('login');
            return;
        }

        const medicine = this.data.medicines.find(m => m.id === medicineId);
        if (!medicine) {
            this.showMessage('Medicine not found', 'error');
            return;
        }

        // Create order
        const newOrder = {
            id: Math.max(...this.data.orders.map(o => o.id), 0) + 1,
            user_id: this.currentUser.id,
            medicine_id: medicineId,
            quantity: 1,
            total_price: medicine.price,
            status: 'pending',
            order_notes: '',
            pharmacy_id: medicine.pharmacy_id,
            created_at: new Date().toISOString(),
            updated_at: new Date().toISOString()
        };

        this.data.orders.push(newOrder);
        this.saveData();

        // Create notification
        this.createNotification(this.currentUser.id, 'Order Placed', `Your order for ${medicine.name} has been placed successfully.`, 'success');

        this.showMessage('Order placed successfully!', 'success');
    }

    // Filter medicines
    filterMedicines() {
        const searchTerm = document.getElementById('medicineSearch').value.toLowerCase();
        const categoryFilter = document.getElementById('categoryFilter').value;
        
        const medicines = this.data.medicines.filter(medicine => {
            const matchesSearch = medicine.name.toLowerCase().includes(searchTerm) || 
                                 medicine.description.toLowerCase().includes(searchTerm);
            const matchesCategory = !categoryFilter || medicine.category === categoryFilter;
            return matchesSearch && matchesCategory && medicine.quantity_in_stock > 0;
        });

        const grid = document.getElementById('medicinesGrid');
        if (grid) {
            grid.innerHTML = medicines.map(medicine => this.renderMedicineCard(medicine)).join('');
        }
    }

    // Upload prescription
    uploadPrescription() {
        const fileInput = document.getElementById('prescriptionFile');
        if (!fileInput.files.length) {
            this.showMessage('Please select a file to upload', 'error');
            return;
        }

        const file = fileInput.files[0];
        
        // Validate file type
        const allowedTypes = ['image/jpeg', 'image/jpg', 'image/png', 'application/pdf'];
        if (!allowedTypes.includes(file.type)) {
            this.showMessage('Only JPG, PNG, and PDF files are allowed', 'error');
            return;
        }

        // Validate file size (5MB)
        if (file.size > 5 * 1024 * 1024) {
            this.showMessage('File size must be less than 5MB', 'error');
            return;
        }

        // Create prescription record
        const newPrescription = {
            id: Math.max(...this.data.prescriptions.map(p => p.id), 0) + 1,
            user_id: this.currentUser.id,
            file_path: URL.createObjectURL(file), // In a real app, this would be uploaded to a server
            original_filename: file.name,
            status: 'pending',
            notes: '',
            created_at: new Date().toISOString()
        };

        this.data.prescriptions.push(newPrescription);
        this.saveData();

        this.showMessage('Prescription uploaded successfully!', 'success');
        this.render();
    }

    // Create notification
    createNotification(userId, title, message, type = 'info') {
        const notification = {
            id: Math.max(...this.data.notifications.map(n => n.id), 0) + 1,
            user_id: userId,
            title: title,
            message: message,
            type: type,
            is_read: false,
            created_at: new Date().toISOString()
        };

        this.data.notifications.push(notification);
        this.saveData();
    }

    // Mark all notifications as read
    markAllNotificationsRead() {
        this.data.notifications.forEach(n => {
            if (n.user_id === this.currentUser.id) {
                n.is_read = true;
            }
        });
        this.saveData();
        this.render();
    }

    // Get directions to pharmacy
    getDirections(lat, lng) {
        const url = `https://www.google.com/maps/dir/?api=1&destination=${lat},${lng}`;
        window.open(url, '_blank');
    }

    // Call pharmacy
    callPharmacy(phone) {
        window.location.href = `tel:${phone}`;
    }

    // Show message
    showMessage(message, type = 'info') {
        const alertClass = type === 'error' ? 'alert-danger' : 
                          type === 'success' ? 'alert-success' : 
                          type === 'warning' ? 'alert-warning' : 'alert-info';
        
        const alertHtml = `
            <div class="alert ${alertClass} alert-dismissible fade show position-fixed top-0 start-50 translate-middle-x mt-3" style="z-index: 9999;" role="alert">
                ${message}
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        `;
        
        document.body.insertAdjacentHTML('afterbegin', alertHtml);
        
        // Auto-hide after 5 seconds
        setTimeout(() => {
            const alert = document.querySelector('.alert');
            if (alert) {
                const bsAlert = new bootstrap.Alert(alert);
                bsAlert.close();
            }
        }, 5000);
    }

    // Password hashing (simplified for demo)
    hashPassword(password) {
        // In a real application, use a proper hashing library
        return btoa(password + 'salt'); // This is NOT secure, for demo only
    }

    // Password validation (simplified for demo)
    validatePassword(password, hash) {
        // In a real application, use a proper password verification
        return this.hashPassword(password) === hash;
    }

    // Get current GPS location
    getCurrentLocation() {
        if (navigator.geolocation) {
            navigator.geolocation.getCurrentPosition(
                (position) => {
                    this.userLocation = {
                        latitude: position.coords.latitude,
                        longitude: position.coords.longitude
                    };
                    this.showMessage('Location found! Filtering pharmacies by distance.', 'success');
                    this.filterPharmacies();
                },
                (error) => {
                    console.error('Geolocation error:', error);
                    this.showMessage('Unable to get your location. Please enable location services.', 'error');
                }
            );
        } else {
            this.showMessage('Geolocation is not supported by your browser.', 'error');
        }
    }

    // Initialize Google Map
    initializeMap() {
        if (typeof google !== 'undefined' && this.data.pharmacies.length > 0) {
            const mapDiv = document.getElementById('pharmacyMap');
            if (mapDiv && !this.map) {
                // Initialize map centered on Musanze District
                this.map = new google.maps.Map(mapDiv, {
                    center: { lat: -1.5278, lng: 29.6344 },
                    zoom: 12,
                    mapTypeId: google.maps.MapTypeId.ROADMAP
                });

                // Add markers for each pharmacy
                this.data.pharmacies.forEach(pharmacy => {
                    const marker = new google.maps.Marker({
                        position: { lat: pharmacy.latitude, lng: pharmacy.longitude },
                        map: this.map,
                        title: pharmacy.name
                    });

                    // Add info window
                    const infoWindow = new google.maps.InfoWindow({
                        content: `
                            <div style="padding: 10px;">
                                <h5>${pharmacy.name}</h5>
                                <p><strong>Address:</strong> ${pharmacy.address}</p>
                                <p><strong>Phone:</strong> ${pharmacy.phone}</p>
                                <p><strong>Hours:</strong> ${pharmacy.opening_hours || 'Not specified'}</p>
                                <p><strong>Rating:</strong> ${this.renderStars(pharmacy.rating || 0)}</p>
                                <button onclick="app.getDirections(${pharmacy.latitude}, ${pharmacy.longitude})" 
                                        class="btn btn-primary btn-sm">Get Directions</button>
                            </div>
                        `
                    });

                    marker.addListener('click', () => {
                        infoWindow.open(this.map, marker);
                    });
                });
            }
        } else {
            // Fallback if Google Maps is not available
            const mapDiv = document.getElementById('pharmacyMap');
            if (mapDiv) {
                mapDiv.innerHTML = `
                    <div class="alert alert-info">
                        <i class="fas fa-exclamation-triangle"></i> 
                        Google Maps is not available. Please check your internet connection.
                        <br><small>Pharmacy locations are still listed below with distance calculations.</small>
                    </div>
                `;
            }
        }
    }

    // Filter pharmacies based on search and service
    filterPharmacies() {
        const searchTerm = document.getElementById('pharmacySearch')?.value.toLowerCase() || '';
        const serviceFilter = document.getElementById('serviceFilter')?.value || '';
        
        let filteredPharmacies = this.data.pharmacies.filter(pharmacy => {
            const matchesSearch = !searchTerm || 
                                 pharmacy.name.toLowerCase().includes(searchTerm) || 
                                 pharmacy.address.toLowerCase().includes(searchTerm);
            const matchesService = !serviceFilter || (pharmacy.services && pharmacy.services.includes(serviceFilter));
            return matchesSearch && matchesService;
        });

        // Sort by distance if user location is available
        if (this.userLocation) {
            filteredPharmacies.sort((a, b) => {
                const distA = this.calculateDistance(a.latitude, a.longitude);
                const distB = this.calculateDistance(b.latitude, b.longitude);
                return distA - distB;
            });
        }

        // Update the display
        const gridContainer = document.getElementById('pharmaciesGrid');
        if (gridContainer) {
            gridContainer.innerHTML = filteredPharmacies.map(pharmacy => this.renderPharmacyCard(pharmacy)).join('');
        }
    }

    // Calculate distance between two points
    calculateDistance(lat1, lon1, lat2, lon2) {
        if (!this.userLocation) {
            return 0; // Return 0 if no user location
        }
        
        const R = 6371; // Earth's radius in kilometers
        const dLat = (lat2 - lat1) * Math.PI / 180;
        const dLon = (lon2 - lon1) * Math.PI / 180;
        const a = 
            Math.sin(dLat / 2) * Math.sin(dLon / 2) * 
            Math.cos(lat1 * Math.PI / 180) * Math.cos(lat2 * Math.PI / 180);
        const c = 2 * Math.atan2(Math.sqrt(a * a), Math.sqrt(1 - a * a));
        return R * c;
    }

    // Calculate distance from user location to pharmacy
    calculateDistance(pharmacyLat, pharmacyLon) {
        if (!this.userLocation) {
            return 999; // Return large number if no user location
        }
        
        const R = 6371; // Earth's radius in kilometers
        const dLat = (pharmacyLat - this.userLocation.latitude) * Math.PI / 180;
        const dLon = (pharmacyLon - this.userLocation.longitude) * Math.PI / 180;
        const a = 
            Math.sin(dLat / 2) * Math.sin(dLon / 2) * 
            Math.cos(this.userLocation.latitude * Math.PI / 180) * Math.cos(pharmacyLat * Math.PI / 180);
        const c = 2 * Math.atan2(Math.sqrt(a * a), Math.sqrt(1 - a * a));
        return R * c;
    }

    // View pharmacy details
    viewPharmacyDetails(pharmacyId) {
        const pharmacy = this.data.pharmacies.find(p => p.id === pharmacyId);
        if (!pharmacy) {
            this.showMessage('Pharmacy not found', 'error');
            return;
        }

        // Create modal with pharmacy details
        const modalHtml = `
            <div class="modal fade" id="pharmacyModal" tabindex="-1">
                <div class="modal-dialog modal-lg">
                    <div class="modal-content">
                        <div class="modal-header">
                            <h5 class="modal-title">
                                <i class="fas fa-store"></i> ${pharmacy.name}
                            </h5>
                            <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                        </div>
                        <div class="modal-body">
                            <div class="row">
                                <div class="col-md-6">
                                    <h6>Contact Information</h6>
                                    <p><strong>Address:</strong> ${pharmacy.address}</p>
                                    <p><strong>Phone:</strong> ${pharmacy.phone}</p>
                                    <p><strong>Email:</strong> ${pharmacy.email}</p>
                                    <p><strong>Rating:</strong> ${this.renderStars(pharmacy.rating || 0)}</p>
                                </div>
                                <div class="col-md-6">
                                    <h6>Services</h6>
                                    <div>
                                        ${(pharmacy.services || []).map(service => 
                                            `<span class="badge bg-info me-1">${service}</span>`
                                        ).join(' ')}
                                    </div>
                                    <h6 class="mt-3">Opening Hours</h6>
                                    <p class="text-muted">${pharmacy.opening_hours || 'Not specified'}</p>
                                </div>
                            </div>
                        </div>
                        <div class="modal-footer">
                            <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
                            <button type="button" class="btn btn-primary" onclick="app.getDirections(${pharmacy.latitude}, ${pharmacy.longitude})">
                                <i class="fas fa-directions"></i> Get Directions
                            </button>
                        </div>
                    </div>
                </div>
            </div>
        `;

        // Add modal to page and show it
        document.body.insertAdjacentHTML('beforeend', modalHtml);
        const modal = new bootstrap.Modal(document.getElementById('pharmacyModal'));
        modal.show();
    }

    // Handle admin login
    handleAdminLogin() {
        const email = document.getElementById('adminEmail').value;
        const password = document.getElementById('adminPassword').value;

        if (email === this.data.admin.email && this.validatePassword(password, this.data.admin.password)) {
            this.currentUser = this.data.admin;
            localStorage.setItem('currentUser', JSON.stringify(this.data.admin));
            this.showMessage('Admin login successful!', 'success');
            this.currentPage = 'admin-dashboard';
            this.render();
        } else {
            this.showMessage('Invalid admin credentials', 'error');
        }
    }

    // Render admin login page
    renderAdminLoginPage() {
        return `
            <div class="container mt-5">
                <div class="row justify-content-center">
                    <div class="col-md-6 col-lg-4">
                        <div class="card shadow">
                            <div class="card-header text-center bg-dark text-white">
                                <h4><i class="fas fa-user-shield"></i> Admin Login</h4>
                                <p class="mb-0">Medicine Ordering System Administration</p>
                            </div>
                            <div class="card-body">
                                <form id="adminLoginForm">
                                    <div class="mb-3">
                                        <label for="adminEmail" class="form-label">
                                            <i class="fas fa-envelope"></i> Admin Email
                                        </label>
                                        <input type="email" class="form-control" id="adminEmail" required>
                                    </div>
                                    
                                    <div class="mb-3">
                                        <label for="adminPassword" class="form-label">
                                            <i class="fas fa-lock"></i> Admin Password
                                        </label>
                                        <input type="password" class="form-control" id="adminPassword" required>
                                    </div>
                                    
                                    <button type="submit" class="btn btn-primary w-100">
                                        <i class="fas fa-sign-in-alt"></i> Admin Login
                                    </button>
                                </form>
                                
                                <hr>
                                
                                <div class="text-center">
                                    <p class="mb-0">Regular user?</p>
                                    <a href="#" onclick="app.navigateTo('login')" class="btn btn-outline-primary btn-sm">
                                        <i class="fas fa-user"></i> User Login
                                    </a>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        `;
    }
}

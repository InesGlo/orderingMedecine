# Secure Online Medicine Ordering System

A comprehensive web application for licensed pharmacies in Musanze District, Rwanda, enabling patients to order medicines online and pharmacists to manage orders efficiently.

## Features

### Patient Features
- User registration and secure authentication
- Search and browse available medicines
- Upload prescriptions (images and PDFs)
- Place and track medicine orders
- View nearby pharmacies using GPS/location
- Real-time notifications for order updates

### Pharmacist Features
- Secure admin dashboard
- View and verify uploaded prescriptions
- Approve or reject orders
- Manage medicine inventory
- Track all orders and update status
- View pharmacy analytics

## Technology Stack

- **Frontend**: HTML5, CSS3, JavaScript, Bootstrap 5
- **Backend**: PHP 8.x
- **Database**: MySQL/MariaDB
- **Server**: Apache (XAMPP/WAMP)
- **Security**: Password hashing (bcrypt), Input validation, SQL injection prevention

## System Requirements

- PHP 7.4 or higher
- MySQL 5.7 or higher
- Apache web server
- GD library for image processing
- File upload permissions

## Installation Instructions

### 1. Setup XAMPP Server

1. Download and install XAMPP from [https://www.apachefriends.org](https://www.apachefriends.org)
2. Start Apache and MySQL services from XAMPP Control Panel

### 2. Database Setup

1. Open phpMyAdmin: http://localhost/phpmyadmin
2. Create a new database named `medicine_ordering_system`
3. Import the database schema:
   - Click on the created database
   - Click "Import" tab
   - Choose `database/schema.sql` from the project files
   - Click "Go" to import

### 3. Project Setup

1. Copy the entire project folder to XAMPP htdocs directory:
   ```
   C:\xampp\htdocs\OrderingSystemM\
   ```

2. Create necessary directories with proper permissions:
   ```
   mkdir uploads/prescriptions
   chmod 755 uploads
   chmod 755 uploads/prescriptions
   ```

### 4. Configuration

1. Update database configuration in `config/database.php` if needed:
   ```php
   private $host = 'localhost';
   private $db_name = 'medicine_ordering_system';
   private $username = 'root';
   private $password = ''; // Your MySQL password
   ```

2. Ensure file upload permissions are set correctly in `php.ini`:
   ```ini
   upload_max_filesize = 5M
   post_max_size = 5M
   file_uploads = On
   ```

### 5. Access the Application

1. Open your web browser and navigate to:
   ```
   http://localhost/OrderingSystemM/frontend/
   ```

2. The system will redirect to the login page.

## Default Login Credentials

### Pharmacist Account
- **Email**: jean@pharmacy.rw
- **Password**: password
- **Role**: Pharmacist

### Patient Accounts
- **Email**: marie@email.rw
- **Password**: password
- **Role**: Patient

- **Email**: jeanb@email.rw
- **Password**: password
- **Role**: Patient

## Directory Structure

```
OrderingSystemM/
├── frontend/                 # Patient-facing interface
│   ├── css/                 # Frontend styles
│   ├── js/                  # Frontend JavaScript
│   ├── login.php           # Login page
│   ├── register.php        # Registration page
│   ├── patient_dashboard.php
│   ├── medicines.php       # Browse medicines
│   ├── upload_prescription.php
│   └── orders.php          # View orders
├── backend/                 # Pharmacist admin panel
│   ├── css/                 # Admin styles
│   ├── pharmacist_dashboard.php
│   ├── manage_orders.php   # Order management
│   ├── manage_medicines.php
│   └── verify_prescriptions.php
├── config/                  # Configuration files
│   ├── database.php        # Database connection
│   └── functions.php       # Helper functions
├── database/                # Database files
│   └── schema.sql          # Database schema
├── uploads/                 # File uploads
│   └── prescriptions/       # Prescription files
└── README.md               # This file
```

## Security Features

- **Password Hashing**: All passwords are hashed using PHP's password_hash() function (bcrypt)
- **SQL Injection Prevention**: All database queries use prepared statements
- **Input Validation**: All user inputs are sanitized and validated
- **File Upload Security**: Only allowed file types are accepted, file size limits enforced
- **Session Management**: Secure session handling with proper timeout
- **Role-Based Access**: Different access levels for patients and pharmacists

## Usage Guide

### For Patients

1. **Registration**: Create an account with email and password
2. **Browse Medicines**: Search and filter available medicines
3. **Upload Prescription**: Upload prescription images or PDFs for prescription medications
4. **Place Order**: Select medicines and quantity, add notes if needed
5. **Track Orders**: View order status and history
6. **Find Pharmacies**: Locate nearby pharmacies using GPS

### For Pharmacists

1. **Login**: Access the admin dashboard with pharmacist credentials
2. **Verify Prescriptions**: Review and approve/reject uploaded prescriptions
3. **Manage Orders**: Process orders, update status, and handle customer requests
4. **Inventory Management**: Add, update, and track medicine stock
5. **View Analytics**: Monitor sales, orders, and pharmacy performance

## API Endpoints

### Order Processing
- `POST backend/process_order.php` - Place new order
- `POST backend/update_order_status.php` - Update order status

### Notifications
- `GET backend/get_notifications.php` - Get user notifications
- `POST backend/mark_notification_read.php` - Mark notification as read

### Prescription Management
- `POST backend/upload_prescription.php` - Upload prescription file
- `GET backend/view_prescription.php` - View prescription details

## Browser Support

- Chrome 80+
- Firefox 75+
- Safari 13+
- Edge 80+

## Mobile Responsiveness

The application is fully responsive and works on:
- Desktop computers
- Tablets
- Mobile phones (iOS and Android)

## Troubleshooting

### Common Issues

1. **Database Connection Error**
   - Check XAMPP MySQL service is running
   - Verify database credentials in `config/database.php`
   - Ensure database `medicine_ordering_system` exists

2. **File Upload Not Working**
   - Check `uploads/` directory permissions
   - Verify PHP upload limits in `php.ini`
   - Ensure GD library is enabled

3. **Session Issues**
   - Check session save path permissions
   - Verify cookies are enabled in browser

4. **Page Not Found (404)**
   - Ensure Apache mod_rewrite is enabled
   - Check .htaccess file if present
   - Verify file paths are correct

### Error Logs

Check the following logs for debugging:
- Apache error log: `C:\xampp\apache\logs\error.log`
- PHP error log: `C:\xampp\php\logs\php_error_log`
- MySQL error log: `C:\xampp\mysql\data\mysql_error.log`

## Performance Optimization

- Database indexes are properly configured
- Images are optimized for web
- CSS and JavaScript are minified
- Caching headers are set appropriately
- AJAX requests are used for real-time updates

## Future Enhancements

- Mobile app development
- Payment gateway integration
- SMS notifications
- Advanced analytics dashboard
- Multi-pharmacy support
- Medicine interaction checker
- Doctor consultation booking

## Support

For technical support or questions:
- Email: support@medicine-ordering-system.rw
- Phone: +250 788 123 456

## License

This project is licensed under the MIT License - see the LICENSE file for details.

## Credits

Developed for the healthcare sector in Musanze District, Rwanda.
© 2024 Medicine Ordering System. All rights reserved.

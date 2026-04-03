# Secure Online Medicine Ordering System - HTML/CSS/JavaScript Version

A comprehensive web application for licensed pharmacies in Musanze District, Rwanda, built with pure HTML, CSS, and JavaScript with JSON data storage.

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

- **Frontend**: HTML5, CSS3, JavaScript (ES6+)
- **UI Framework**: Bootstrap 5
- **Icons**: Font Awesome 6
- **Data Storage**: JSON files + localStorage
- **Password Hashing**: bcrypt.js (client-side)
- **Maps**: Google Maps API integration

## System Requirements

- Modern web browser (Chrome, Firefox, Safari, Edge)
- No server required - runs entirely in the browser
- Internet connection for Google Maps

## Installation Instructions

### 1. Project Setup

1. Download or clone the project to your local machine
2. Navigate to the project directory in your terminal or file explorer

### 2. Run the Application

Since this is a pure client-side application, you have several options to run it:

#### Option 1: Direct File Opening
1. Double-click on `index.html` to open it in your default browser
2. The application will load immediately

#### Option 2: Live Server (Recommended for Development)
1. Install Visual Studio Code
2. Install the "Live Server" extension
3. Right-click on `index.html` and select "Open with Live Server"
4. The application will open at `http://127.0.0.1:5500`

#### Option 3: Python HTTP Server
```bash
# Navigate to project directory
cd OrderingSystemM

# Start Python server
python -m http.server 8000

# Open browser to http://localhost:8000
```

#### Option 4: Node.js HTTP Server
```bash
# Install http-server globally
npm install -g http-server

# Navigate to project directory
cd OrderingSystemM

# Start server
http-server -p 8000

# Open browser to http://localhost:8000
```

## Directory Structure

```
OrderingSystemM/
├── index.html              # Main application entry point
├── css/
│   └── style.css          # Application styles
├── js/
│   └── app.js             # Main application logic
├── data/
│   ├── users.json         # User data
│   ├── medicines.json     # Medicine inventory
│   └── pharmacies.json   # Pharmacy information
├── uploads/               # File upload directory (for prescriptions)
└── README-HTML-JS.md     # This file
```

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

## Data Storage

This application uses a hybrid data storage approach:

### Static Data (JSON Files)
- **Users**: `data/users.json` - User accounts and authentication
- **Medicines**: `data/medicines.json` - Medicine inventory and pricing
- **Pharmacies**: `data/pharmacies.json` - Pharmacy locations and details

### Dynamic Data (localStorage)
- **Orders**: Patient orders and status tracking
- **Prescriptions**: Uploaded prescription files and verification status
- **Notifications**: User notifications and alerts

## Security Features

- **Password Hashing**: Client-side password hashing using bcrypt.js
- **Input Validation**: Form validation and sanitization
- **Session Management**: Browser localStorage for user sessions
- **Role-Based Access**: Different access levels for patients and pharmacists
- **File Upload Security**: File type and size validation

## Usage Guide

### For Patients

1. **Registration**: Create an account with email and password
2. **Login**: Access your personal dashboard
3. **Browse Medicines**: Search and filter available medicines
4. **Upload Prescriptions**: Upload prescription images or PDFs
5. **Place Orders**: Select medicines and quantity
6. **Track Orders**: View order status and history
7. **Find Pharmacies**: Locate nearby pharmacies using GPS

### For Pharmacists

1. **Login**: Access the admin dashboard
2. **View Dashboard**: Monitor order statistics and alerts
3. **Manage Orders**: Process and update order status
4. **Verify Prescriptions**: Review uploaded prescriptions
5. **Manage Inventory**: Update medicine stock levels
6. **View Analytics**: Track sales and performance

## API Integration

The application is designed to easily integrate with backend APIs:

### Data Loading
```javascript
// Static data is loaded from JSON files
fetch('data/users.json').then(response => response.json())
```

### Dynamic Data
```javascript
// Dynamic data is stored in localStorage
localStorage.setItem('orders', JSON.stringify(orders))
```

### Backend Integration
To connect to a real backend, replace the data loading methods:

```javascript
// Replace JSON file loading with API calls
async loadData() {
    const response = await fetch('/api/users');
    this.data.users = await response.json();
}
```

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

## Performance Optimization

- Lazy loading of data
- Efficient DOM manipulation
- Minimal external dependencies
- Optimized CSS and JavaScript
- Local storage caching

## Future Enhancements

- Real backend API integration
- Mobile app development
- Payment gateway integration
- SMS notifications
- Advanced analytics dashboard
- Multi-pharmacy support
- Medicine interaction checker
- Doctor consultation booking

## Troubleshooting

### Common Issues

1. **CORS Errors**: Use a local server instead of opening files directly
2. **File Upload Not Working**: Check browser permissions and file size limits
3. **Maps Not Loading**: Ensure internet connection and valid Google Maps API key
4. **Data Not Persisting**: Check localStorage is enabled in browser

### Browser Console Errors
Open browser developer tools (F12) to check for JavaScript errors:
- Network tab: Check if JSON files are loading correctly
- Console tab: Look for JavaScript errors
- Application tab: Check localStorage data

## Development

### Adding New Features

1. **New Pages**: Add new rendering methods in `js/app.js`
2. **New Data Types**: Add new JSON files in `data/` directory
3. **New Styles**: Add CSS classes in `css/style.css`
4. **New Components**: Create reusable JavaScript functions

### Code Structure

- **MedicineApp Class**: Main application controller
- **Data Management**: JSON file loading and localStorage operations
- **Rendering Methods**: Dynamic HTML generation
- **Event Handlers**: User interaction handling
- **Utility Functions**: Helper methods for common operations

## Support

For technical support or questions:
- Email: support@medicine-ordering-system.rw
- Phone: +250 788 123 456

## License

This project is licensed under the MIT License - see the LICENSE file for details.

## Credits

Developed for the healthcare sector in Musanze District, Rwanda.
© 2024 Medicine Ordering System. All rights reserved.

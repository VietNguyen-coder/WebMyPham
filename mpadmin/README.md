# MPAdmin - PHP Admin Panel

A complete PHP admin panel for managing users, products, and orders with a modern, responsive interface.

## Features

- **Dashboard**: Statistics overview with recent orders and quick actions
- **User Management**: Complete CRUD operations for user accounts
- **Product Management**: Add, edit, delete products with inventory tracking
- **Order Management**: View and manage orders with status updates
- **Security**: SQL injection protection with prepared statements
- **Responsive Design**: Modern UI that works on all devices
- **Interactive Features**: Modals, alerts, and form validation

## Installation

### Prerequisites

- XAMPP (Apache + MySQL + PHP)
- Web browser

### Setup Steps

1. **Start XAMPP Services**
   - Open XAMPP Control Panel
   - Start Apache and MySQL services

2. **Create Database**
   - Open phpMyAdmin (http://localhost/phpmyadmin)
   - Create a new database named `mpstore`
   - Import the database schema:
     - Go to the `mpstore` database
     - Click "Import" tab
     - Choose file: `database_schema.sql`
     - Click "Go"

3. **Configure Database Connection**
   - The database configuration is in `includes/config.php`
   - Default settings:
     - Host: localhost
     - User: root
     - Password: (empty)
     - Database: mpstore

4. **Access the Admin Panel**
   - Navigate to: http://localhost/mpadmin
   - Default login credentials:
     - Username: admin
     - Password: admin123

## File Structure

```
mpadmin/
├── css/
│   └── style.css          # Main stylesheet
├── js/
│   └── script.js          # JavaScript functionality
├── includes/
│   ├── config.php         # Database configuration
│   ├── functions.php      # Utility functions
│   ├── header.php         # Common header
│   └── footer.php         # Common footer
├── index.php              # Dashboard
├── login.php              # Login page
├── logout.php             # Logout handler
├── users.php              # User management
├── products.php           # Product management
├── orders.php             # Order management
├── get_order_details.php  # Order details API
├── database_schema.sql    # Database setup
└── README.md              # This file
```

## Database Schema

### Tables

- **users**: User accounts and authentication
- **products**: Product catalog with inventory
- **orders**: Customer orders
- **order_items**: Individual items in each order

### Sample Data

The database schema includes sample data:
- 1 admin user (admin/admin123)
- 5 sample products
- 3 sample orders with items

## Usage

### Dashboard
- View statistics (users, products, orders, revenue)
- See recent orders
- Quick access to management sections

### User Management
- Add new users with roles (admin/user)
- Edit user information
- Change passwords
- Delete users (except current user)

### Product Management
- Add products with name, price, description, stock
- Edit product details
- Delete products
- Pagination for large catalogs

### Order Management
- View all orders with filtering
- Update order status
- View detailed order information
- Delete orders

## Security Features

- SQL injection protection with prepared statements
- Session-based authentication
- Role-based access control
- Input sanitization and validation
- XSS protection with htmlspecialchars()

## Customization

### Styling
- Modify `css/style.css` for visual changes
- Color scheme uses CSS custom properties
- Responsive design with mobile-first approach

### Functionality
- Add new features in `includes/functions.php`
- Extend JavaScript in `js/script.js`
- Modify database schema as needed

## Troubleshooting

### Common Issues

1. **Database Connection Error**
   - Check XAMPP MySQL is running
   - Verify database name in config.php
   - Ensure database exists and has data

2. **Login Issues**
   - Check if admin user exists in database
   - Verify password in database matches expected value
   - Clear browser cache and cookies

3. **Page Not Loading**
   - Check Apache is running in XAMPP
   - Verify file permissions
   - Check for PHP errors in browser console

### Error Logs
- Check XAMPP error logs in `xampp/apache/logs/error.log`
- Enable PHP error reporting in `php.ini`

## Support

For issues or questions:
1. Check the troubleshooting section
2. Verify all prerequisites are met
3. Check error logs for specific error messages

## License

This project is open source and available under the MIT License.

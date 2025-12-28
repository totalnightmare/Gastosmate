# Expense Tracker System

A complete expense tracking web application built with HTML, CSS, JavaScript, and PHP.

## Features

### Core Functionality
- **User Authentication**: Secure registration and login system with password hashing
- **Dashboard**: Real-time overview of monthly spending, category breakdown, and budget status
- **CRUD Operations**: Full Create, Read, Update, Delete functionality for expenses
- **Search & Filter**: Advanced filtering by date range, category, and amount thresholds
- **Budget Management**: Set monthly budgets and track spending progress
- **Category System**: Pre-defined expense categories with color coding

### Technical Features
- Form validation (client-side and server-side)
- Error handling and user feedback
- Responsive design for mobile and desktop
- Clean, minimal, and formal UI/UX
- Secure session management
- SQL injection prevention with prepared statements

## Installation & Setup

### Prerequisites
- XAMPP (or any PHP/MySQL environment)
- PHP 7.4 or higher
- MySQL 5.7 or higher

### Step 1: Extract Files
1. Copy the `expensetracker` folder to `c:\xampp\htdocs\`

### Step 2: Create Database
1. Start XAMPP Control Panel
2. Start Apache and MySQL services
3. Open phpMyAdmin: `http://localhost/phpmyadmin`
4. Click on "Import" tab
5. Choose the `database.sql` file from the project folder
6. Click "Go" to execute the SQL script

**If upgrading from an older version:**
1. Run `migrate_budgets.sql` to update the budget table structure

**OR manually create the database:**
1. Create a new database named `expense_tracker`
2. Execute the SQL code from `database.sql` file

### Step 3: Configure Database Connection
The default configuration in `config.php` is:
```php
define('DB_HOST', 'localhost');
define('DB_USER', 'root');
define('DB_PASS', '');
define('DB_NAME', 'expense_tracker');
```

If your MySQL credentials are different, update these values in `config.php`.

### Step 4: Access the Application
1. Open your browser
2. Navigate to: `http://localhost/expensetracker/login.php`
3. Create a new account by clicking "Register here"

## File Structure

```
expensetracker/
├── css/
│   └── style.css           # All styling for the application
├── js/
│   ├── validation.js       # Form validation logic
│   └── dashboard.js        # Dashboard interactions
├── config.php              # Database configuration
├── database.sql            # Database schema
├── login.php               # Login page
├── register.php            # Registration page
├── logout.php              # Logout handler
├── index.php               # Main dashboard
├── add_expense.php         # Add new expense
├── edit_expense.php        # Edit existing expense
├── delete_expense.php      # Delete expense handler
├── set_budget.php          # Set monthly budget
└── README.md               # This file
```

## Usage Guide

### 1. Registration
- Navigate to the registration page
- Enter username (min 3 characters)
- Enter valid email address
- Create password (min 6 characters)
- Confirm password
- Click "Register"
- Default expense categories will be automatically created

### 2. Login
- Enter username or email
- Enter password
- Click "Login"

### 3. Dashboard
The dashboard displays:
- **Current Spending**: Total expenses for current budget period
- **Budget**: Your budget target with type (weekly/monthly/yearly)
- **Budget Status**: Visual indicator of spending vs budget with remaining amount
- **Category Breakdown**: Spending by category
- **Filter Options**: Filter expenses by various criteria
- **Expenses List**: All your expenses with edit/delete options

### 4. Setting Budget
1. Click "Set/Change Budget" link on dashboard
2. Select budget type:
   - **Weekly**: Set budget for a specific week
   - **Monthly**: Set budget for a specific month
   - **Yearly**: Set budget for an entire year
3. Choose the period (week/month/year)
4. Enter budget amount
5. Click "Set Budget"
6. The system will prevent you from adding expenses that exceed your budget

### 5. Adding Expenses
1. Click "+ Add Expense" button
2. Select category
3. Enter amount
4. Choose date
5. Add description (optional)
6. Click "Add Expense"
7. **Note**: If the expense would exceed your budget for that period, you'll receive an error message

### 6. Filtering Expenses
Use the filter form to narrow down expenses:
- **Category**: Filter by specific category
- **Date Range**: Select from and to dates
- **Amount Range**: Set minimum and maximum amounts
- Click "Apply Filters" to search
- Click "Clear Filters" to reset

### 7. Budget Protection
The system will automatically:
- Calculate your spending for the current budget period
- Show remaining budget or overspending amount
- Prevent adding/editing expenses that would exceed your budget
- Display color-coded status:
  - Green: Under 80% of budget (Safe)
  - Orange: 80-99% of budget (Warning)
  - Red: Over budget (Exceeded)
4. Dashboard will show budget status with color indicators:
   - Green: Under 80% of budget
   - Orange: 80-99% of budget
   - Red: Over budget

### 8. Editing/Deleting Expenses
- Click ✏️ icon to edit an expense
- Click 🗑️ icon to delete (with confirmation)
- **Note**: When editing, the system will check if the new amount would exceed your budget

## Security Features

- **Password Hashing**: Using PHP's `password_hash()` and `password_verify()`
- **SQL Injection Prevention**: All queries use prepared statements
- **Session Management**: Secure session handling
- **Input Sanitization**: All user inputs are sanitized
- **XSS Prevention**: HTML special characters are escaped
- **Access Control**: Protected pages require login

## Browser Compatibility

- Chrome (latest)
- Firefox (latest)
- Safari (latest)
- Edge (latest)
- Mobile browsers

## Default Categories

Upon registration, the following categories are created:
1. Food & Dining
2. Transportation
3. Shopping
4. Entertainment
5. Bills & Utilities
6. Healthcare
7. Others

## Troubleshooting

### Cannot connect to database
- Ensure MySQL is running in XAMPP
- Verify database credentials in `config.php`
- Check if database `expense_tracker` exists

### Page shows blank
- Check PHP error logs in `xampp/apache/logs/error.log`
- Ensure all files are in correct directory
- Verify PHP version compatibility

### Session issues
- Clear browser cookies
- Check if sessions are enabled in `php.ini`
- Verify write permissions on session directory

### Styling not loading
- Clear browser cache
- Check if `css/style.css` file exists
- Verify file paths in HTML files

## Support

For issues or questions:
1. Check this README file
2. Review PHP error logs
3. Verify database connection
4. Check browser console for JavaScript errors

## License

This project is created for educational purposes.

## Version

Version 1.0 - December 2025

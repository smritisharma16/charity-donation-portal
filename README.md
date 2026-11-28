# Charity & Donation Management Portal

## About the Project

This is a web application for managing charitable causes, donations, and volunteer applications. It provides a public-facing website for visitors to explore causes and make simulated donations, along with an admin panel for managing the portal content.

## Problem Statement

Charity organizations need a way to showcase their causes and collect information from potential donors and volunteers. This portal provides a centralized platform to:

- Display charitable causes with descriptions and funding goals
- Record donation contributions (simulated for testing purposes)
- Manage volunteer applications and their status
- Allow administrators to add/edit causes, manage users, and process volunteer applications

## Objectives

- Create a searchable list of charitable causes that visitors can browse
- Enable users to create accounts and submit volunteer applications
- Provide an admin interface for content management
- Record and display donation information for each cause
- Maintain user roles (admin/user) for access control

## Implemented Features

### Public-Facing Pages
- **Home Page** (`index.php`): Introduction and overview of causes
- **Causes List** (`causes.php`): Display all active causes with images and target amounts
- **Individual Cause Pages**: Each cause shows description, target vs. raised amount

### User-Facing Pages
- **Registration** (`register.php`): Create new user accounts
- **Login** (`login.php`): Authenticate registered users
- **Donate** (`donate.php`): Submit simulated donations for specific causes
- **Volunteer Application** (`volunteer_apply.php`): Submit applications with skills and availability
- **Donations List** (`donations.php`): View user's donation history
- **Volunteer Applications** (`volunteer_applications.php`): View and manage user's submissions

### Admin Panel
- **Dashboard** (`admin/index.php`): Admin overview
- **Cause Management** (`admin/causes.php`, `admin/add_cause.php`, `admin/edit_cause.php`): Add, edit, delete causes
- **User Management** (`admin/users.php`, `admin/edit_user.php`): View and manage user accounts
- **Volunteer Applications** (`admin/volunteers.php`, `admin/volunteer_detail.php`): Review and update volunteer status

## Technologies Used

- **Frontend**: HTML5, CSS3, Vanilla JavaScript
- **Backend**: PHP 8+, MySQLi (MySQL Improved)
- **Database**: MySQL with InnoDB engine
- **Session Security**: Secure session cookies with HttpOnly and SameSite attributes

## Project Folder Structure

```
charity_portal/
├── admin/                    # Admin panel files
│   ├── index.php             # Admin dashboard
│   ├── causes.php            # List all causes
│   ├── add_cause.php         # Add new cause form
│   ├── edit_cause.php        # Edit existing cause
│   ├── delete_cause.php      # Delete cause handler
│   ├── users.php             # User management
│   ├── edit_user.php         # Edit user form
│   ├── delete_user.php       # Delete user handler
│   ├── view_user.php         # View user details
│   ├── donations.php         # Admin donations list
│   ├── volunteers.php        # Volunteer applications list
│   └── volunteer_detail.php  # View/update volunteer status
├── includes/                 # Reusable components
│   ├── header.php            # HTML header template
│   ├── navbar.php            # Navigation bar
│   ├── footer.php            # HTML footer template
│   └── auth.php              # Authentication helpers
├── assets/                   # Static assets
│   ├── css/
│   │   └── style.css         # Stylesheet
│   ├── js/
│   │   └── script.js         # JavaScript utilities
│   └── images/               # Image files for causes
├── config/
│   └── database.php          # Database connection settings
├── database/
│   └── charity_portal.sql  # Database schema
├── index.php                 # Home page
├── causes.php                # Causes listing
├── donate.php                # Donation form
├── donations.php             # User donations page
├── volunteer_apply.php       # Volunteer application form
├── volunteer_applications.php # User applications page
├── login.php                 # Login page
├── register.php              # Registration page
├── logout.php                # Logout handler
├── receipt.php               # Donation receipt page
└── README.md                 # This file
```

## Database Overview

### Tables and Relationships

**Users Table**
- `id`: Primary key, auto-increment
- `name`: User's full name
- `email`: Unique email address
- `password`: Hashed password (bcrypt)
- `role`: 'user' or 'admin'
- `created_at`: Account creation timestamp

**Causes Table**
- `id`: Primary key, auto-increment
- `title`: Cause title
- `description`: Detailed description
- `target_amount`: Funding goal
- `image`: URL or path to cause image
- `status`: 'active' or 'inactive'
- `created_at`/`updated_at`: Timestamps

**Donations Table**
- `id`: Primary key, auto-increment
- `user_id`: Foreign key to users (who donated)
- `cause_id`: Foreign key to causes (what was donated to)
- `cause_title`: Denormalized title for records
- `amount`: Donation amount
- `status`: Always 'simulated' (no real payment processing)
- `created_at`: Donation timestamp

**Volunteers Table**
- `id`: Primary key, auto-increment
- `user_id`: Foreign key to users
- `phone`: Contact number
- `skills`: User's skills and interests
- `availability`: Time availability
- `motivation`: Why they want to volunteer
- `status`: 'pending', 'approved', or 'rejected'
- `created_at`/`updated_at`: Timestamps

### Relationships
- Users can make many Donations (one-to-many)
- Causes can have many Donations (one-to-many)
- Users can have one Volunteer application (one-to-one)

## Installation and Setup (Windows/XAMPP)

1. Ensure XAMPP is installed with Apache and MySQL services running
2. Stop any other services using port 80 or 3306
3. Place the `charity_portal` folder in `C:\xampp\htdocs\`
4. Start Apache and MySQL from the XAMPP Control Panel
5. Open your browser and navigate to `http://localhost/charity_portal/`

## Database Creation

1. Open phpMyAdmin at `http://localhost/phpmyadmin/`
2. Click "Databases" in the left sidebar
3. Create a new database:
   - Database name: `charity_portal`
   - Collation: `utf8mb4_unicode_ci`
4. Click "Create"
5. Select the new database from the left panel
6. Go to the "Import" tab
7. Choose file: `database/charity_portal.sql`
8. Click "Go" to import

Alternative: Import via SQL tab with the contents of `database/charity_portal.sql`

## User Roles and Permissions

### User Role
- Can view public content (causes, donation forms)
- Can create an account and log in
- Can submit volunteer applications
- Can view their own donation history and applications

### Admin Role
- All user permissions
- Full access to admin panel
- Can add, edit, and delete causes
- Can view and edit all user accounts
- Can approve or reject volunteer applications
- Cannot delete themselves if they are the last admin

## Security Measures

### Authentication & Session Security
- Password hashing using `password_hash()` (bcrypt)
- Password verification using `password_verify()`
- Session ID regeneration on login
- HTTP-only session cookies
- SameSite cookie attribute (Lax mode)

### CSRF Protection
- All forms include CSRF tokens
- Token validation before processing POST requests
- Tokens generated using cryptographically secure `random_bytes()`

### Input Validation & Output Encoding
- Server-side input validation for all form fields
- Output escaping using `esc()` helper (htmlspecialchars)
- Prepared statements with parameter binding for all database queries

### Path Traversal Prevention (Image URLs)
- Only HTTPS URLs accepted (with validation)
- Local image paths restricted to `/charity_portal/assets/images/`
- SVG files rejected (extension whitelist: jpg, jpeg, png, gif, webp)
- Null bytes, control characters, and query strings rejected in paths
- Directory boundary checks using `realpath()` verification

### Database Security
- Prepared statements prevent SQL injection
- Foreign key constraints maintain data integrity
- Errors logged server-side, not exposed to users

## Current Limitations

- **Simulated Donations**: No real payment gateway integration. Donations are recorded for testing purposes only and no money is transferred.
- **No Email Notifications**: The system does not send emails for registration confirmations, password resets, or donation receipts.
- **File Uploads Not Implemented**: Cause images must be hosted externally or via manual server configuration.
- **Single Admin Interface**: Only one admin view; no multi-admin collaboration features.
- **No Search on Public Pages**: Users cannot search or filter causes without visiting the admin panel.

## Possible Future Improvements

- Integrate Stripe or PayPal for real payment processing
- Add email notifications via PHPMailer or similar library
- Implement file upload for cause images
- Add search and filtering on the causes page
- Create password reset functionality
- Add donor leaderboards or public donation tracking
- Implement image optimization and CDN support
- Add unit tests and automated testing
- Create REST API for mobile app integration
- Add multilingual support

## License

This project is provided for educational purposes. Feel free to use and modify it for learning or non-commercial applications.
made by -smriti sharma date - 29/11/26 time 3:41 am

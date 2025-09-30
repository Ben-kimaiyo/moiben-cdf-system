# 🎓 Scholarship Loan Fund System (SLFS)

A comprehensive web-based scholarship management system built with PHP and MySQL for educational institutions and organizations to manage scholarship applications, approvals, and disbursements.

## 📋 Table of Contents

- [Features](#features)
- [System Requirements](#system-requirements)
- [Installation](#installation)
- [Configuration](#configuration)
- [Usage](#usage)
- [User Roles](#user-roles)
- [Database Schema](#database-schema)
- [File Structure](#file-structure)
- [Contributing](#contributing)
- [License](#license)
- [Support](#support)

## ✨ Features

### 🎓 Student Features
- **Application Management**: Submit and track scholarship applications
- **Document Upload**: Upload required documents (transcripts, recommendation letters, etc.)
- **Application Status**: Real-time status tracking (pending, approved, rejected, disbursed)
- **Profile Management**: Update personal and academic information
- **Dashboard**: Overview of application status and history

### 👥 Committee Features
- **Application Review**: Review and evaluate scholarship applications
- **Document Verification**: Access and verify uploaded documents
- **Decision Making**: Approve or reject applications with notes
- **Disbursement Management**: Process scholarship disbursements
- **Reporting**: Generate detailed reports and analytics

### 🛠️ Admin Features
- **User Management**: Manage students, committee members, and admins
- **System Configuration**: Configure scholarship criteria and settings
- **Financial Tracking**: Monitor scholarship disbursements and budgets
- **Audit Trail**: Track all system activities and changes
- **Backup & Recovery**: Database backup and restoration tools

### 📊 Reporting & Analytics
- **Application Reports**: Detailed application statistics
- **Financial Reports**: Disbursement tracking and budget analysis
- **Export Functionality**: PDF and Excel export capabilities
- **Real-time Dashboard**: Live statistics and metrics

## 🔧 System Requirements

### Server Requirements
- **Web Server**: Apache 2.4+ or Nginx 1.18+
- **PHP**: Version 7.4 or higher (PHP 8.0+ recommended)
- **Database**: MySQL 5.7+ or MariaDB 10.2+
- **Storage**: Minimum 1GB free space (more for document storage)

### PHP Extensions Required
- `mysqli` or `pdo_mysql`
- `gd` (for image processing)
- `fileinfo` (for file uploads)
- `session` (for session management)
- `json` (for data handling)
- `mbstring` (for string handling)

### Browser Support
- Chrome 70+
- Firefox 65+
- Safari 12+
- Edge 79+

## 🚀 Installation

### 1. Clone or Download
```bash
# Clone the repository
git clone https://github.com/yourusername/slfs.git

# Or download and extract the ZIP file
```

### 2. Web Server Setup
```bash
# For XAMPP users
# Place the project in: C:\xampp\htdocs\slfs\

# For LAMP/WAMP users
# Place the project in your web server's document root
```

### 3. Database Setup
1. Create a new MySQL database:
```sql
CREATE DATABASE moiben_cdf_db CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
```

2. Import the database schema:
```sql
# Run the SQL script provided in /database/schema.sql
```

### 4. Configuration
1. Copy the configuration template:
```bash
cp includes/config.example.php includes/config.php
```

2. Edit `includes/config.php` with your database details:
```php
define('DB_HOST', 'localhost');
define('DB_USER', 'your_username');
define('DB_PASS', 'your_password');
define('DB_NAME', 'moiben_cdf_db');
```

### 5. File Permissions
Set appropriate permissions for upload directories:
```bash
chmod 755 uploads/
chmod 755 documents/
chmod 644 includes/config.php
```

## ⚙️ Configuration

### Database Configuration
Update the database settings in `includes/config.php`:

```php
// Database configuration
define('DB_HOST', 'localhost');
define('DB_USER', 'your_db_user');
define('DB_PASS', 'your_db_password');
define('DB_NAME', 'moiben_cdf_db');

// Site configuration
define('SITE_NAME', 'Your Institution Scholarship System');
define('SITE_URL', 'https://your-domain.com');
```

### Email Configuration
Configure SMTP settings for notifications:

```php
// Email configuration
define('SMTP_HOST', 'your-smtp-server.com');
define('SMTP_PORT', 587);
define('SMTP_USERNAME', 'your-email@domain.com');
define('SMTP_PASSWORD', 'your-email-password');
```

### File Upload Settings
Configure upload limits in `includes/config.php`:

```php
// File upload settings
define('MAX_FILE_SIZE', 5 * 1024 * 1024); // 5MB
define('ALLOWED_FILE_TYPES', 'pdf,doc,docx,jpg,jpeg,png');
```

## 📖 Usage

### Initial Setup
1. Access the system via your web browser: `http://localhost/slfs/`
2. Run the database installer: `http://localhost/slfs/install/`
3. Create the first admin account
4. Log in and configure system settings

### Default Login Credentials
After installation, use these credentials to access the admin panel:
- **Username**: `admin`
- **Password**: `admin123`
- **⚠️ Important**: Change these credentials immediately after first login!

### Creating Users
1. **Admin Dashboard** → **User Management** → **Add New User**
2. Select user type (Student, Committee, Admin)
3. Fill in required information
4. Set initial password (user can change later)

### Managing Scholarships
1. **Configure Scholarship Criteria** in Admin Settings
2. **Students** can apply through their dashboard
3. **Committee** reviews applications
4. **Approved** scholarships can be disbursed by committee/admin

## 👤 User Roles

### 🎓 Student
- Submit scholarship applications
- Upload required documents
- Track application status
- Update profile information
- View scholarship history

### 👥 Committee Member
- Review scholarship applications
- Evaluate submitted documents
- Approve/reject applications
- Add review comments
- Process disbursements

### 🛠️ Administrator
- Full system access
- User management
- System configuration
- Financial oversight
- Generate reports
- Database maintenance

## 🗄️ Database Schema

### Core Tables
- `users` - User accounts and profiles
- `scholarships` - Scholarship applications
- `documents` - Uploaded document files
- `admin_logs` - System activity logs

### Key Relationships
- Users → Scholarships (One-to-Many)
- Scholarships → Documents (One-to-Many)
- Users → Admin Logs (for audit trail)

## 📁 File Structure

```
slfs/
├── 📁 admin/                    # Admin panel
│   ├── 📁 committee/           # Committee-specific pages
│   ├── dashboard.php           # Admin dashboard
│   ├── users.php              # User management
│   └── reports.php            # System reports
├── 📁 user/                    # Student interface
│   ├── dashboard.php          # Student dashboard
│   ├── apply.php              # Scholarship application
│   └── profile.php            # User profile
├── 📁 includes/                # Core system files
│   ├── config.php             # Database configuration
│   ├── functions.php          # Helper functions
│   └── session.php            # Session management
├── 📁 assets/                  # Static resources
│   ├── 📁 css/                # Stylesheets
│   ├── 📁 js/                 # JavaScript files
│   └── 📁 images/             # Image assets
├── 📁 uploads/                 # User uploaded files
├── 📁 documents/               # System documents
├── index.php                   # Landing page
├── login.php                   # Authentication
└── README.md                   # This file
```

## 🛡️ Security Features

- **SQL Injection Protection**: Parameterized queries
- **XSS Prevention**: Input sanitization and output escaping
- **CSRF Protection**: Token-based form validation
- **File Upload Security**: Type validation and secure storage
- **Session Management**: Secure session handling
- **Password Security**: Bcrypt hashing
- **Access Control**: Role-based permissions

## 🧪 Testing

### Manual Testing
1. Test user registration and login
2. Verify scholarship application process
3. Check document upload functionality
4. Test committee review workflow
5. Verify disbursement process

### Database Testing
```sql
-- Verify table structure
DESCRIBE scholarships;

-- Check sample data
SELECT * FROM users LIMIT 5;
SELECT * FROM scholarships LIMIT 5;
```

## 🔧 Troubleshooting

### Common Issues

#### Database Connection Errors
```
Error: Connection failed: Access denied
```
**Solution**: Check database credentials in `includes/config.php`

#### File Upload Issues
```
Error: File too large
```
**Solution**: Increase PHP upload limits in `php.ini`:
```ini
upload_max_filesize = 10M
post_max_size = 10M
```

#### Permission Errors
```
Error: Cannot write to upload directory
```
**Solution**: Set correct permissions:
```bash
chmod 755 uploads/
chmod 755 documents/
```

## 📊 Backup & Maintenance

### Database Backup
```bash
# Create backup
mysqldump -u username -p moiben_cdf_db > backup_$(date +%Y%m%d).sql

# Restore backup
mysql -u username -p moiben_cdf_db < backup_20251001.sql
```

### File Backup
```bash
# Backup uploaded files
tar -czf uploads_backup_$(date +%Y%m%d).tar.gz uploads/
```

### Regular Maintenance
- Monitor database size and performance
- Clean up old temporary files
- Review and archive old applications
- Update system regularly for security patches

## 🤝 Contributing

1. Fork the repository
2. Create a feature branch (`git checkout -b feature/AmazingFeature`)
3. Commit your changes (`git commit -m 'Add some AmazingFeature'`)
4. Push to the branch (`git push origin feature/AmazingFeature`)
5. Open a Pull Request

### Development Guidelines
- Follow PSR-12 coding standards
- Write meaningful commit messages
- Test thoroughly before submitting
- Update documentation for new features

## 📄 License

This project is licensed under the MIT License - see the [LICENSE](LICENSE) file for details.

## 🆘 Support

### Documentation
- [Installation Guide](docs/installation.md)
- [User Manual](docs/user-manual.md)
- [Admin Guide](docs/admin-guide.md)
- [API Documentation](docs/api.md)

### Getting Help
- **Issues**: [GitHub Issues](https://github.com/yourusername/slfs/issues)
- **Discussions**: [GitHub Discussions](https://github.com/yourusername/slfs/discussions)
- **Email**: support@yourorganization.com

### Community
- Join our [Discord Server](https://discord.gg/your-invite)
- Follow us on [Twitter](https://twitter.com/your-handle)

---

## 🚀 Quick Start Commands

```bash
# 1. Setup database
mysql -u root -p -e "CREATE DATABASE moiben_cdf_db;"

# 2. Import schema
mysql -u root -p moiben_cdf_db < database/schema.sql

# 3. Configure system
cp includes/config.example.php includes/config.php

# 4. Set permissions
chmod 755 uploads/ documents/

# 5. Access system
# Open: http://localhost/slfs/
```

---

**Made with ❤️ for educational institutions worldwide**

*Last updated: October 2025*
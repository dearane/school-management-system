# Installation Guide

This guide will help you set up the School Management System on your server.

## 🚀 Quick Start

### Prerequisites
- PHP 8.0 or higher
- MySQL 5.7 or higher
- Web server (Apache/Nginx)
- Basic knowledge of web server administration

### Installation Steps

#### 1. Download the System
```bash
# Extract the files to your web directory
# For example: /var/www/html/school-management/
```

#### 2. Create Database
```sql
-- Login to MySQL
mysql -u root -p

-- Create database
CREATE DATABASE school_management_system;

-- Create user (optional but recommended)
CREATE USER 'school_admin'@'localhost' IDENTIFIED BY 'your_password';
GRANT ALL PRIVILEGES ON school_management_system.* TO 'school_admin'@'localhost';
FLUSH PRIVILEGES;
```

#### 3. Import Database Schema
```bash
# Import the main schema
mysql -u school_admin -p school_management_system < database/schema.sql

# Import sample data (optional)
mysql -u school_admin -p school_management_system < database/dummy_data.sql
```

#### 4. Configure Database Connection
Edit `backend/config/database.php`:
```php
private $host = 'localhost';
private $db_name = 'school_management_system';
private $username = 'school_admin';
private $password = 'your_password';
```

#### 5. Set File Permissions
```bash
# Set proper permissions
chmod 755 uploads/
chmod 755 documents/
chmod -R 644 assets/
chmod 644 *.php
```

#### 6. Access the System
Open your browser and navigate to your installation URL.

**Default Login:**
- Username: `admin`
- Password: `admin123`

## 🖥️ Web Server Configuration

### Apache Configuration
Create `/etc/apache2/sites-available/school-management.conf`:
```apache
<VirtualHost *:80>
    ServerName your-domain.com
    DocumentRoot /var/www/html/school-management
    
    <Directory /var/www/html/school-management>
        AllowOverride All
        Require all granted
    </Directory>
    
    ErrorLog ${APACHE_LOG_DIR}/school-management_error.log
    CustomLog ${APACHE_LOG_DIR}/school-management_access.log combined
</VirtualHost>
```

Enable the site:
```bash
sudo a2ensite school-management
sudo a2enmod rewrite
sudo systemctl restart apache2
```

### Nginx Configuration
Create `/etc/nginx/sites-available/school-management`:
```nginx
server {
    listen 80;
    server_name your-domain.com;
    root /var/www/html/school-management;
    index index.php index.html;
    
    location / {
        try_files $uri $uri/ /index.php?$query_string;
    }
    
    location ~ \.php$ {
        fastcgi_pass unix:/var/run/php/php8.0-fpm.sock;
        fastcgi_index index.php;
        fastcgi_param SCRIPT_FILENAME $document_root$fastcgi_script_name;
        include fastcgi_params;
    }
    
    location ~ /\.ht {
        deny all;
    }
}
```

Enable the site:
```bash
sudo ln -s /etc/nginx/sites-available/school-management /etc/nginx/sites-enabled/
sudo nginx -t
sudo systemctl restart nginx
```

## 🔧 PHP Configuration

Edit your `php.ini` file:
```ini
; Basic settings
memory_limit = 256M
max_execution_time = 300
max_input_time = 300

; File upload settings
upload_max_filesize = 10M
post_max_size = 10M
max_file_uploads = 20

; Error reporting (production)
display_errors = Off
log_errors = On
error_log = /var/log/php_errors.log

; Session settings
session.save_path = "/var/lib/php/sessions"
session.gc_maxlifetime = 7200
```

## 🗄️ Database Optimization

### MySQL Configuration
Add to `/etc/mysql/mysql.conf.d/mysqld.cnf`:
```ini
[mysqld]
# General settings
innodb_buffer_pool_size = 1G
innodb_log_file_size = 256M
innodb_flush_method = O_DIRECT

# Connection settings
max_connections = 200
max_connect_errors = 1000

# Query cache
query_cache_type = 1
query_cache_size = 64M
```

### Create Indexes for Performance
```sql
-- Additional indexes for better performance
CREATE INDEX idx_students_lrn ON students(lrn);
CREATE INDEX idx_users_email_active ON users(email, is_active);
CREATE INDEX idx_attendance_date_status ON attendance(date, status);
CREATE INDEX idx_payments_student_date ON payments(student_id, payment_date);
CREATE INDEX idx_academic_records_student_subject ON academic_records(student_id, subject_id);
```

## 🔒 Security Configuration

### SSL Certificate Setup (Let's Encrypt)
```bash
# Install Certbot
sudo apt install certbot python3-certbot-apache

# Get certificate
sudo certbot --apache -d your-domain.com

# Auto-renewal
sudo crontab -e
# Add: 0 12 * * * /usr/bin/certbot renew --quiet
```

### File Security
```bash
# Protect sensitive files
<Files "backend/config/*">
    Require all denied
</Files>

<Files "*.sql">
    Require all denied
</Files>

# Disable directory listing
Options -Indexes
```

### PHP Security Headers
Add to your PHP files or .htaccess:
```php
<?php
header("X-Frame-Options: DENY");
header("X-XSS-Protection: 1; mode=block");
header("X-Content-Type-Options: nosniff");
header("Referrer-Policy: strict-origin-when-cross-origin");
?>
```

## 📧 Email Configuration

### SMTP Setup (Optional)
Create `backend/config/email.php`:
```php
<?php
define('SMTP_HOST', 'smtp.gmail.com');
define('SMTP_PORT', 587);
define('SMTP_USERNAME', 'your-email@gmail.com');
define('SMTP_PASSWORD', 'your-app-password');
define('SMTP_ENCRYPTION', 'tls');
define('EMAIL_FROM', 'your-email@school.edu.ph');
define('EMAIL_FROM_NAME', 'School Management System');
?>
```

### Gmail SMTP Setup
1. Enable 2-factor authentication
2. Generate App Password
3. Use App Password in configuration

## 🔄 Backup Configuration

### Database Backup Script
Create `/usr/local/bin/backup-school-db.sh`:
```bash
#!/bin/bash
DB_NAME="school_management_system"
DB_USER="school_admin"
DB_PASS="your_password"
BACKUP_DIR="/var/backups/school-management"
DATE=$(date +%Y%m%d_%H%M%S)

mkdir -p $BACKUP_DIR
mysqldump -u $DB_USER -p$DB_PASS $DB_NAME > $BACKUP_DIR/backup_$DATE.sql
gzip $BACKUP_DIR/backup_$DATE.sql

# Keep only last 30 days
find $BACKUP_DIR -name "backup_*.sql.gz" -mtime +30 -delete
```

Make it executable and set up cron job:
```bash
chmod +x /usr/local/bin/backup-school-db.sh

# Add to crontab
crontab -e
# Add: 0 2 * * * /usr/local/bin/backup-school-db.sh
```

### File Backup Script
Create `/usr/local/bin/backup-school-files.sh`:
```bash
#!/bin/bash
BACKUP_DIR="/var/backups/school-management"
SOURCE_DIR="/var/www/html/school-management"
DATE=$(date +%Y%m%d_%H%M%S)

mkdir -p $BACKUP_DIR
tar -czf $BACKUP_DIR/files_backup_$DATE.tar.gz -C $SOURCE_DIR uploads/ documents/

# Keep only last 30 days
find $BACKUP_DIR -name "files_backup_*.tar.gz" -mtime +30 -delete
```

## 🐛 Common Issues & Solutions

### Issue: Blank Page
**Solution:** Check PHP error logs
```bash
tail -f /var/log/php_errors.log
```

### Issue: Database Connection Failed
**Solution:** Verify credentials and permissions
```bash
mysql -u school_admin -p school_management_system
```

### Issue: File Upload Not Working
**Solution:** Check permissions and PHP limits
```bash
# Check permissions
ls -la uploads/
ls -la documents/

# Check PHP limits
php -i | grep upload
```

### Issue: Session Problems
**Solution:** Check session path and permissions
```bash
# Check session directory
ls -la /var/lib/php/sessions/
```

## 📊 Performance Monitoring

### Monitor Database Performance
```sql
-- Show slow queries
SHOW VARIABLES LIKE 'slow_query_log';
SHOW VARIABLES LIKE 'long_query_time';

-- Check table sizes
SELECT 
    table_name,
    ROUND(((data_length + index_length) / 1024 / 1024), 2) AS 'Size (MB)'
FROM information_schema.tables 
WHERE table_schema = 'school_management_system'
ORDER BY (data_length + index_length) DESC;
```

### Monitor System Resources
```bash
# Check disk usage
df -h

# Check memory usage
free -h

# Check Apache status
sudo systemctl status apache2

# Check MySQL status
sudo systemctl status mysql
```

## 🔧 Maintenance Tasks

### Weekly Maintenance
```bash
#!/bin/bash
# weekly-maintenance.sh

# Clear old logs
find /var/log -name "*.log" -mtime +30 -delete

# Optimize database tables
mysql -u school_admin -p school_management_system -e "OPTIMIZE TABLE users, students, teachers, sections, subjects, attendance, academic_records, payments;"

# Clear temporary files
find /tmp -name "php_*" -mtime +7 -delete
```

### Monthly Maintenance
```bash
#!/bin/bash
# monthly-maintenance.sh

# Update system packages
sudo apt update && sudo apt upgrade -y

# Check disk space and clean up
sudo apt autoremove -y
sudo apt autoclean

# Backup configuration files
cp /etc/apache2/sites-available/school-management.conf /var/backups/
cp /etc/mysql/mysql.conf.d/mysqld.cnf /var/backups/
```

## 📱 Mobile Access

The system is fully responsive and works on mobile devices. For optimal mobile experience:

1. Ensure your web server supports HTTPS
2. Configure proper mobile viewport settings
3. Test on various mobile devices
4. Consider PWA implementation for offline access

## 🚀 Going Live

### Pre-Launch Checklist
- [ ] Test all functionality
- [ ] Verify backup systems
- [ ] Set up monitoring
- [ ] Configure SSL certificate
- [ ] Update default admin password
- [ ] Set up email notifications
- [ ] Test user roles and permissions
- [ ] Verify file upload functionality
- [ ] Check performance under load
- [ ] Document customizations

### Post-Launch
- Monitor system performance
- Regular security updates
- User training and support
- Backup verification
- Performance optimization
- Feature enhancements

## 📞 Support Resources

### Documentation
- README.md - Complete system documentation
- Code comments - Inline documentation
- Database schema - Structure documentation

### Troubleshooting Resources
- Error logs: `/var/log/php_errors.log`
- Apache logs: `/var/log/apache2/`
- MySQL logs: `/var/log/mysql/`

### Community Support
- GitHub issues (if available)
- System administrator documentation
- Web hosting support

---

**Need Help?** Check the troubleshooting section or consult your system administrator.

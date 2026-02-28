# SRM Audit Platform — NIST CSF

## Setup Instructions

### Requirements
- PHP 7.4+ or PHP 8.x
- MySQL 5.7+ or MariaDB 10+
- Apache/Nginx web server
- PHP extensions: mysqli, fileinfo, session

### Installation Steps

1. **Copy files** to your web server root (e.g., `/var/www/html/srm-audit/` or `htdocs/srm-audit/`)

2. **Import database:**
   ```bash
   mysql -u root -p < sql/schema.sql
   ```

3. **Configure database** in `config/database.php`:
   ```php
   define('DB_HOST', 'localhost');
   define('DB_USER', 'your_mysql_user');
   define('DB_PASS', 'your_mysql_password');
   define('DB_NAME', 'srm_audit');
   ```

4. **Set folder permissions:**
   ```bash
   chmod 755 uploads/
   ```

5. **Configure your web server** to point to the project root.
   - For Apache, enable `mod_rewrite`
   - For XAMPP: put project in `htdocs/srm-audit/`

6. **Access the application:**
   - URL: `http://localhost/srm-audit/`
   - Default credentials: `admin` / `password`

### Default Users
| Username  | Password | Role     |
|-----------|----------|----------|
| admin     | password | Admin    |
| auditor1  | password | Auditor  |
| auditee1  | password | Auditee  |

### Quick Start Workflow
1. Login as **admin**
2. Go to **Organizations** → Add your organization
3. Go to **Asset Inventory** → Register assets
4. Go to **Vulnerabilities** → Select asset, map vulnerabilities
5. Go to **Risk Assessment** → View risk matrix and scores
6. Go to **Audit Checklist** → Fill in NIST CSF controls
7. Go to **Evidence** → Upload screenshots/documents
8. Go to **Compliance Score** → View compliance percentage
9. Go to **Findings** → Review auto-generated findings
10. Go to **AI Assistant** → Ask questions about your risks
11. Go to **Reports** → Generate and print the full audit report

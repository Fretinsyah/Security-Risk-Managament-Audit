-- ============================================
-- SRM AUDIT PLATFORM - DATABASE SCHEMA
-- Framework: NIST CSF
-- ============================================

CREATE DATABASE IF NOT EXISTS srm_audit CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE srm_audit;

-- ============================================
-- MODULE 1: USER MANAGEMENT
-- ============================================
CREATE TABLE users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL,
    email VARCHAR(100) UNIQUE NOT NULL,
    password VARCHAR(255) NOT NULL,
    role ENUM('admin', 'auditor', 'auditee') NOT NULL DEFAULT 'auditee',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- ============================================
-- MODULE 2: ORGANIZATION PROFILE
-- ============================================
CREATE TABLE organizations (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    name VARCHAR(150) NOT NULL,
    sector VARCHAR(100) NOT NULL,
    employees INT NOT NULL,
    system_type SET('web','mobile','internal_network','cloud') NOT NULL,
    exposure_level ENUM('Low','Medium','High','Critical') DEFAULT 'Low',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
);

-- ============================================
-- MODULE 3: ASSET INVENTORY
-- ============================================
CREATE TABLE assets (
    id INT AUTO_INCREMENT PRIMARY KEY,
    org_id INT NOT NULL,
    name VARCHAR(150) NOT NULL,
    owner VARCHAR(100) NOT NULL,
    location VARCHAR(100) NOT NULL,
    type ENUM('Application','Server','Data','Network','Endpoint') NOT NULL,
    cia_confidentiality ENUM('Low','Medium','High') NOT NULL DEFAULT 'Medium',
    cia_integrity ENUM('Low','Medium','High') NOT NULL DEFAULT 'Medium',
    cia_availability ENUM('Low','Medium','High') NOT NULL DEFAULT 'Medium',
    criticality_score DECIMAL(4,2) DEFAULT 0,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (org_id) REFERENCES organizations(id) ON DELETE CASCADE
);

-- ============================================
-- MODULE 4: VULNERABILITY LIBRARY (OWASP Top 10)
-- ============================================
CREATE TABLE vulnerabilities (
    id INT AUTO_INCREMENT PRIMARY KEY,
    category VARCHAR(100) NOT NULL,
    name VARCHAR(150) NOT NULL,
    description TEXT,
    default_likelihood ENUM('Low','Medium','High') DEFAULT 'Medium',
    default_impact ENUM('Low','Medium','High') DEFAULT 'Medium',
    impact_description TEXT,
    recommendation TEXT,
    nist_function ENUM('Identify','Protect','Detect','Respond','Recover') DEFAULT 'Identify',
    audit_checklist_item TEXT
);

-- ============================================
-- MODULE 4: ASSET-VULNERABILITY MAPPING
-- ============================================
CREATE TABLE asset_vulnerabilities (
    id INT AUTO_INCREMENT PRIMARY KEY,
    asset_id INT NOT NULL,
    vuln_id INT NOT NULL,
    likelihood ENUM('Low','Medium','High') NOT NULL,
    impact ENUM('Low','Medium','High') NOT NULL,
    risk_score INT DEFAULT 0,
    risk_level ENUM('Low','Medium','High','Critical') DEFAULT 'Low',
    notes TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (asset_id) REFERENCES assets(id) ON DELETE CASCADE,
    FOREIGN KEY (vuln_id) REFERENCES vulnerabilities(id)
);

-- ============================================
-- MODULE 6: AUDIT CHECKLIST (NIST CSF)
-- ============================================
CREATE TABLE audit_controls (
    id INT AUTO_INCREMENT PRIMARY KEY,
    nist_function ENUM('Identify','Protect','Detect','Respond','Recover') NOT NULL,
    control_id VARCHAR(20) NOT NULL,
    control_name VARCHAR(200) NOT NULL,
    description TEXT,
    related_vuln_id INT DEFAULT NULL,
    FOREIGN KEY (related_vuln_id) REFERENCES vulnerabilities(id) ON DELETE SET NULL
);

CREATE TABLE audit_results (
    id INT AUTO_INCREMENT PRIMARY KEY,
    org_id INT NOT NULL,
    control_id INT NOT NULL,
    auditor_id INT NOT NULL,
    status ENUM('Compliant','Partially Compliant','Non-Compliant','Not Applicable') DEFAULT 'Non-Compliant',
    notes TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (org_id) REFERENCES organizations(id) ON DELETE CASCADE,
    FOREIGN KEY (control_id) REFERENCES audit_controls(id),
    FOREIGN KEY (auditor_id) REFERENCES users(id)
);

-- ============================================
-- MODULE 7: EVIDENCE COLLECTION
-- ============================================
CREATE TABLE evidence (
    id INT AUTO_INCREMENT PRIMARY KEY,
    audit_result_id INT NOT NULL,
    org_id INT NOT NULL,
    filename VARCHAR(255) NOT NULL,
    original_name VARCHAR(255) NOT NULL,
    file_type VARCHAR(50),
    file_size INT,
    description TEXT,
    uploaded_by INT NOT NULL,
    uploaded_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (audit_result_id) REFERENCES audit_results(id) ON DELETE CASCADE,
    FOREIGN KEY (org_id) REFERENCES organizations(id) ON DELETE CASCADE,
    FOREIGN KEY (uploaded_by) REFERENCES users(id)
);

-- ============================================
-- MODULE 9: AUDIT FINDINGS
-- ============================================
CREATE TABLE audit_findings (
    id INT AUTO_INCREMENT PRIMARY KEY,
    org_id INT NOT NULL,
    asset_id INT DEFAULT NULL,
    control_id INT DEFAULT NULL,
    issue TEXT NOT NULL,
    risk_description TEXT,
    recommendation TEXT,
    severity ENUM('Low','Medium','High','Critical') DEFAULT 'Medium',
    status ENUM('Open','In Progress','Closed') DEFAULT 'Open',
    created_by INT NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (org_id) REFERENCES organizations(id) ON DELETE CASCADE,
    FOREIGN KEY (asset_id) REFERENCES assets(id) ON DELETE SET NULL,
    FOREIGN KEY (control_id) REFERENCES audit_controls(id) ON DELETE SET NULL,
    FOREIGN KEY (created_by) REFERENCES users(id)
);

-- ============================================
-- SEED DATA: DEFAULT ADMIN USER
-- password: admin123
-- ============================================
INSERT INTO users (name, email, password, role) VALUES
('Administrator', 'admin@srm-audit.local', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'admin'),
('John Auditor', 'auditor@srm-audit.local', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'auditor'),
('Budi Auditee', 'auditee@srm-audit.local', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'auditee');

-- ============================================
-- SEED DATA: OWASP VULNERABILITY LIBRARY
-- ============================================
INSERT INTO vulnerabilities (category, name, description, default_likelihood, default_impact, impact_description, recommendation, nist_function, audit_checklist_item) VALUES
-- Injection
('Injection','SQL Injection','Attacker injects malicious SQL commands via input fields to manipulate the database.','High','High','Unauthorized access or theft of entire database; data manipulation or deletion.','Use parameterized queries/prepared statements; implement input validation and WAF.','Protect','Verify application uses parameterized queries and input validation for all database interactions.'),
('Injection','Command Injection','Attacker executes arbitrary OS commands through vulnerable application inputs.','Medium','High','Full server compromise; data exfiltration; system takeover.','Avoid executing OS commands from user input; use allow-list validation.','Protect','Verify no OS commands are constructed from user-supplied input.'),
('Injection','LDAP Injection','Malicious LDAP statements injected to bypass authentication or extract directory data.','Low','Medium','Authentication bypass; exposure of Active Directory/LDAP data.','Sanitize and escape all LDAP query inputs.','Protect','Verify LDAP queries are properly sanitized and escaped.'),
-- Broken Authentication
('Broken Authentication','Weak Password Policy','System allows weak or commonly used passwords.','High','High','Easy brute-force or dictionary attacks leading to account takeover.','Enforce minimum 8 characters with complexity requirements; implement breach detection.','Protect','Verify password policy enforces minimum 8 characters, uppercase, lowercase, number, and special character.'),
('Broken Authentication','No Account Lockout','System does not lock accounts after multiple failed login attempts.','High','High','Brute-force attacks can succeed without detection.','Implement account lockout after 5 failed attempts with CAPTCHA.','Protect','Verify account lockout is configured after 5 consecutive failed login attempts.'),
('Broken Authentication','Session Hijacking','Attacker steals or predicts session tokens to impersonate authenticated users.','Medium','High','Complete account takeover without knowing credentials.','Use secure, HttpOnly, SameSite cookies; regenerate session IDs after login.','Protect','Verify session tokens are random, HttpOnly, and regenerated after authentication.'),
-- Sensitive Data Exposure
('Sensitive Data Exposure','No HTTPS / TLS','Application transmits data over unencrypted HTTP connections.','High','High','All transmitted data (passwords, personal info) can be intercepted.','Install valid TLS certificate; enforce HTTPS via HSTS; redirect all HTTP to HTTPS.','Protect','Verify TLS certificate is installed, valid, and HTTPS is enforced across all pages.'),
('Sensitive Data Exposure','Weak Encryption','System uses outdated or weak cryptographic algorithms (MD5, SHA1, DES).','Medium','High','Sensitive data can be decrypted by attackers if stolen.','Use AES-256 for data at rest; bcrypt/Argon2 for passwords; TLS 1.2+ for transit.','Protect','Verify encryption uses current standards: AES-256, bcrypt/Argon2, TLS 1.2+.'),
('Sensitive Data Exposure','Exposed Database Backup','Database backup files are stored in publicly accessible web directories.','Low','Critical','Complete database dump accessible to anyone, exposing all data.','Store backups outside webroot; restrict access; encrypt backup files.','Protect','Verify database backups are stored outside public web directories and are encrypted.'),
-- Access Control Failures
('Access Control Failures','IDOR (Insecure Direct Object Reference)','Application exposes internal object references allowing unauthorized access.','Medium','High','Users can access other users private data by modifying IDs in URLs.','Implement server-side authorization checks for all resource access.','Protect','Verify all resource access validates user authorization server-side, not just client-side.'),
('Access Control Failures','Privilege Escalation','Regular users can gain elevated/admin privileges through application flaws.','Medium','Critical','Attacker gains admin access; can modify or delete critical data.','Implement role-based access control (RBAC); validate permissions on every request.','Protect','Verify role-based access control is implemented and tested for all privileged functions.'),
-- Security Misconfiguration
('Security Misconfiguration','Default Credentials','System uses default usernames/passwords (admin/admin, admin/password).','High','Critical','Instant unauthorized access to admin interfaces or systems.','Change all default credentials immediately; maintain credential inventory.','Identify','Verify all default credentials have been changed and documented.'),
('Security Misconfiguration','Directory Listing Enabled','Web server exposes directory contents allowing attackers to browse files.','Medium','Medium','Source code, config files, and backup files may be exposed.','Disable directory listing in web server configuration.','Protect','Verify directory listing is disabled in web server (Apache/Nginx) configuration.'),
('Security Misconfiguration','Exposed Admin Panel','Administrative interface is publicly accessible without IP restriction.','High','Critical','Attacker can attempt to compromise the admin interface.','Restrict admin panel access by IP whitelist or VPN; use MFA for admin accounts.','Protect','Verify admin panel is restricted to authorized IP addresses and requires MFA.'),
('Security Misconfiguration','Open Unnecessary Ports','Server has unnecessary network ports open and exposed to the internet.','Medium','High','Increases attack surface; services may be vulnerable to exploitation.','Close all unnecessary ports; implement firewall rules; document required open ports.','Identify','Verify only required ports are open and documented in the network security baseline.'),
-- Cross-Site Attacks
('Cross-Site Attacks','Cross-Site Scripting (XSS)','Attacker injects malicious scripts into web pages viewed by other users.','High','High','Session hijacking; credential theft; malware distribution.','Encode all output; implement Content Security Policy (CSP); validate input.','Protect','Verify output encoding is applied to all user-controlled data rendered in HTML.'),
('Cross-Site Attacks','Cross-Site Request Forgery (CSRF)','Attacker tricks authenticated users into performing unwanted actions.','Medium','Medium','Unauthorized transactions; data changes; account modifications.','Implement CSRF tokens on all state-changing requests; verify Origin/Referer headers.','Protect','Verify CSRF tokens are implemented on all forms and state-changing API endpoints.'),
-- Logging & Monitoring
('Logging & Monitoring Failure','No Audit Logs','System does not maintain logs of security-relevant events.','High','High','Security incidents cannot be detected, investigated, or proven.','Implement comprehensive logging for authentication, access, and data changes; use SIEM.','Detect','Verify audit logs are configured for all authentication events, admin actions, and data access.'),
-- Dependency & Software Issues
('Dependency & Software Issues','Outdated Server Software','Server runs unpatched or end-of-life software with known vulnerabilities.','High','High','Known exploits can be used to compromise the server remotely.','Implement patch management policy; update all software regularly; use vulnerability scanner.','Identify','Verify a patch management process exists and all software versions are current and supported.');

-- ============================================
-- SEED DATA: NIST CSF AUDIT CONTROLS
-- ============================================
INSERT INTO audit_controls (nist_function, control_id, control_name, description) VALUES
-- IDENTIFY
('Identify','ID.AM-1','Asset Inventory Maintained','An inventory of physical devices and systems is maintained and up-to-date.'),
('Identify','ID.AM-2','Software Inventory Maintained','An inventory of software platforms and applications is maintained.'),
('Identify','ID.AM-3','Network Data Flows Documented','Organizational communication and data flows are mapped and documented.'),
('Identify','ID.AM-5','Resources Prioritized by CIA','Resources (hardware, devices, data, software) are prioritized based on classification, criticality, and business value.'),
('Identify','ID.GV-1','Information Security Policy Exists','An organizational information security policy is established and communicated.'),
('Identify','ID.GV-3','Legal Requirements Understood','Legal and regulatory requirements regarding cybersecurity are understood and managed.'),
('Identify','ID.RA-1','Vulnerabilities Identified','Asset vulnerabilities are identified and documented regularly.'),
('Identify','ID.RA-2','Threat Intelligence Received','Cyber threat intelligence is received from information sharing forums and sources.'),
('Identify','ID.RA-5','Risk Register Maintained','Threats, vulnerabilities, likelihoods, and impacts are used to determine risk and documented.'),
-- PROTECT
('Protect','PR.AC-1','Identity Management & Authentication','Identities and credentials are managed for authorized devices, users, and processes.'),
('Protect','PR.AC-2','Physical Access Controlled','Physical access to assets is managed and protected.'),
('Protect','PR.AC-3','Remote Access Managed','Remote access is managed and controlled.'),
('Protect','PR.AC-4','Access Permissions Enforced','Access permissions and authorizations are managed, incorporating least privilege principles.'),
('Protect','PR.AC-5','Network Integrity Protected','Network integrity is protected (e.g., network segregation, network segmentation).'),
('Protect','PR.AT-1','Users Are Informed and Trained','All users are informed and trained about cybersecurity responsibilities.'),
('Protect','PR.DS-1','Data-at-Rest Protected','Data-at-rest is protected using appropriate encryption.'),
('Protect','PR.DS-2','Data-in-Transit Protected','Data-in-transit is protected using TLS/HTTPS.'),
('Protect','PR.DS-5','Protections Against Data Leaks','Protections against data leaks are implemented.'),
('Protect','PR.IP-1','Baseline Configuration Maintained','A baseline configuration of IT systems is created and maintained.'),
('Protect','PR.IP-3','Change Control Process Exists','Configuration change control processes are in place.'),
('Protect','PR.IP-4','Backups Conducted','Backups of information are conducted, maintained, and tested periodically.'),
('Protect','PR.IP-12','Vulnerabilities are Patched','A vulnerability management plan is developed and implemented.'),
('Protect','PR.PT-1','Audit Logs Are Protected','Audit/log records are determined, documented, implemented, and reviewed.'),
-- DETECT
('Detect','DE.AE-1','Network Operations Baseline Established','A baseline of network operations and expected data flows is established.'),
('Detect','DE.AE-3','Event Data Aggregated','Event data are aggregated and correlated from multiple sources and sensors.'),
('Detect','DE.CM-1','Network Monitoring Performed','The network is monitored to detect potential cybersecurity events.'),
('Detect','DE.CM-3','Personnel Activity Monitored','Personnel activity is monitored to detect potential cybersecurity events.'),
('Detect','DE.CM-7','Monitoring for Unauthorized Activity','Monitoring for unauthorized personnel, connections, devices, and software is performed.'),
('Detect','DE.DP-4','Event Detection Information Communicated','Event detection information is communicated to appropriate parties.'),
-- RESPOND
('Respond','RS.RP-1','Response Plan Exists','A response plan is executed during or after an incident.'),
('Respond','RS.CO-2','Incidents Are Reported','Incidents are reported consistent with established criteria.'),
('Respond','RS.CO-3','Information Is Shared','Information is shared consistent with response plans.'),
('Respond','RS.AN-1','Notifications Investigated','Notifications from detection systems are investigated.'),
('Respond','RS.MI-1','Incidents Are Contained','Incidents are contained.'),
('Respond','RS.MI-2','Incidents Are Mitigated','Incidents are mitigated.'),
-- RECOVER
('Recover','RC.RP-1','Recovery Plan Exists','A recovery plan is executed during or after a cybersecurity incident.'),
('Recover','RC.IM-1','Recovery Plans Incorporate Lessons Learned','Recovery plans incorporate lessons learned.'),
('Recover','RC.IM-2','Recovery Strategies Are Updated','Recovery strategies are updated based on lessons learned.'),
('Recover','RC.CO-3','Recovery Activities Communicated','Recovery activities are communicated to internal and external stakeholders.'),
('Recover','RC.CO-1','Public Relations Managed','Public relations are managed.'),
('Recover','RC.CO-2','Reputation Is Repaired','Reputation after an event is repaired.');

-- Link some audit controls to vulnerabilities
UPDATE audit_controls SET related_vuln_id = (SELECT id FROM vulnerabilities WHERE name = 'Weak Password Policy') WHERE control_id = 'PR.AC-1';
UPDATE audit_controls SET related_vuln_id = (SELECT id FROM vulnerabilities WHERE name = 'No HTTPS / TLS') WHERE control_id = 'PR.DS-2';
UPDATE audit_controls SET related_vuln_id = (SELECT id FROM vulnerabilities WHERE name = 'Weak Encryption') WHERE control_id = 'PR.DS-1';
UPDATE audit_controls SET related_vuln_id = (SELECT id FROM vulnerabilities WHERE name = 'No Audit Logs') WHERE control_id = 'PR.PT-1';
UPDATE audit_controls SET related_vuln_id = (SELECT id FROM vulnerabilities WHERE name = 'Outdated Server Software') WHERE control_id = 'PR.IP-12';
UPDATE audit_controls SET related_vuln_id = (SELECT id FROM vulnerabilities WHERE name = 'Default Credentials') WHERE control_id = 'ID.AM-1';

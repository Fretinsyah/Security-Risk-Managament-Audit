-- ============================================
-- SRM AUDIT PLATFORM - Database Schema
-- Framework: NIST CSF
-- ============================================

CREATE DATABASE IF NOT EXISTS srm_audit CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE srm_audit;

-- ============================================
-- MODULE 1: Users & Roles
-- ============================================
CREATE TABLE users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    username VARCHAR(100) NOT NULL UNIQUE,
    password VARCHAR(255) NOT NULL,
    full_name VARCHAR(150) NOT NULL,
    email VARCHAR(150) NOT NULL UNIQUE,
    role ENUM('admin', 'auditor', 'auditee') NOT NULL DEFAULT 'auditee',
    organization_id INT DEFAULT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    is_active TINYINT(1) DEFAULT 1
);

-- ============================================
-- MODULE 2: Organization Profile
-- ============================================
CREATE TABLE organizations (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(200) NOT NULL,
    sector VARCHAR(100) NOT NULL,
    num_employees INT NOT NULL,
    system_type SET('web','mobile','internal_network','cloud') NOT NULL,
    exposure_level ENUM('Low','Medium','High','Critical') DEFAULT NULL,
    created_by INT NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- ============================================
-- MODULE 3: Asset Inventory
-- ============================================
CREATE TABLE assets (
    id INT AUTO_INCREMENT PRIMARY KEY,
    organization_id INT NOT NULL,
    asset_name VARCHAR(200) NOT NULL,
    owner VARCHAR(150) NOT NULL,
    location VARCHAR(150) NOT NULL,
    asset_type ENUM('Application','Server','Data','Network','Endpoint','Cloud') NOT NULL,
    cia_confidentiality ENUM('Low','Medium','High') NOT NULL,
    cia_integrity ENUM('Low','Medium','High') NOT NULL,
    cia_availability ENUM('Low','Medium','High') NOT NULL,
    criticality_score DECIMAL(5,2) DEFAULT 0,
    created_by INT NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- ============================================
-- MODULE 4: Vulnerability Library (OWASP Top 10)
-- ============================================
CREATE TABLE vulnerabilities (
    id INT AUTO_INCREMENT PRIMARY KEY,
    category VARCHAR(100) NOT NULL,
    vuln_name VARCHAR(200) NOT NULL,
    description TEXT,
    default_likelihood ENUM('Low','Medium','High') NOT NULL DEFAULT 'Medium',
    default_impact ENUM('Low','Medium','High','Critical') NOT NULL DEFAULT 'Medium',
    business_impact TEXT,
    recommendation TEXT,
    audit_checklist_item TEXT
);

-- ============================================
-- MODULE 4: Asset-Vulnerability Mapping
-- ============================================
CREATE TABLE asset_vulnerabilities (
    id INT AUTO_INCREMENT PRIMARY KEY,
    asset_id INT NOT NULL,
    vuln_id INT NOT NULL,
    likelihood ENUM('Low','Medium','High') NOT NULL,
    impact ENUM('Low','Medium','High','Critical') NOT NULL,
    risk_score DECIMAL(5,2) DEFAULT 0,
    risk_level ENUM('Low','Medium','High','Critical') DEFAULT 'Low',
    notes TEXT,
    assessed_by INT NOT NULL,
    assessed_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- ============================================
-- MODULE 6: NIST CSF Audit Checklist
-- ============================================
CREATE TABLE audit_controls (
    id INT AUTO_INCREMENT PRIMARY KEY,
    function_area ENUM('Identify','Protect','Detect','Respond','Recover') NOT NULL,
    control_id VARCHAR(50) NOT NULL,
    control_name VARCHAR(200) NOT NULL,
    description TEXT,
    linked_vuln_id INT DEFAULT NULL
);

CREATE TABLE audit_results (
    id INT AUTO_INCREMENT PRIMARY KEY,
    organization_id INT NOT NULL,
    audit_control_id INT NOT NULL,
    status ENUM('Compliant','Partially Compliant','Non-Compliant','Not Applicable') NOT NULL DEFAULT 'Non-Compliant',
    auditor_notes TEXT,
    evidence_id INT DEFAULT NULL,
    audited_by INT NOT NULL,
    audited_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- ============================================
-- MODULE 7: Evidence Collection
-- ============================================
CREATE TABLE evidence (
    id INT AUTO_INCREMENT PRIMARY KEY,
    organization_id INT NOT NULL,
    audit_result_id INT DEFAULT NULL,
    file_name VARCHAR(255) NOT NULL,
    original_name VARCHAR(255) NOT NULL,
    file_type VARCHAR(50),
    file_size INT,
    description TEXT,
    uploaded_by INT NOT NULL,
    uploaded_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- ============================================
-- MODULE 9: Audit Findings
-- ============================================
CREATE TABLE audit_findings (
    id INT AUTO_INCREMENT PRIMARY KEY,
    organization_id INT NOT NULL,
    asset_id INT DEFAULT NULL,
    issue VARCHAR(255) NOT NULL,
    risk_description TEXT NOT NULL,
    recommendation TEXT NOT NULL,
    severity ENUM('Low','Medium','High','Critical') NOT NULL DEFAULT 'Medium',
    status ENUM('Open','In Progress','Resolved') DEFAULT 'Open',
    generated_by ENUM('system','manual','ai') DEFAULT 'system',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- ============================================
-- MODULE 10: AI Consultation History
-- ============================================
CREATE TABLE ai_consultations (
    id INT AUTO_INCREMENT PRIMARY KEY,
    organization_id INT DEFAULT NULL,
    user_id INT NOT NULL,
    query_text TEXT NOT NULL,
    response_text TEXT NOT NULL,
    query_type ENUM('vulnerability_explain','audit_advice','risk_analysis','report_write','control_recommendation') DEFAULT 'audit_advice',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- ============================================
-- AUDIT ASSIGNMENTS
-- ============================================
CREATE TABLE audit_assignments (
    id INT AUTO_INCREMENT PRIMARY KEY,
    organization_id INT NOT NULL,
    auditor_id INT NOT NULL,
    assigned_by INT NOT NULL,
    start_date DATE,
    end_date DATE,
    status ENUM('Pending','In Progress','Completed') DEFAULT 'Pending',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- ============================================
-- FOREIGN KEYS
-- ============================================
ALTER TABLE users ADD CONSTRAINT fk_user_org FOREIGN KEY (organization_id) REFERENCES organizations(id) ON DELETE SET NULL;
ALTER TABLE assets ADD CONSTRAINT fk_asset_org FOREIGN KEY (organization_id) REFERENCES organizations(id) ON DELETE CASCADE;
ALTER TABLE assets ADD CONSTRAINT fk_asset_user FOREIGN KEY (created_by) REFERENCES users(id);
ALTER TABLE asset_vulnerabilities ADD CONSTRAINT fk_av_asset FOREIGN KEY (asset_id) REFERENCES assets(id) ON DELETE CASCADE;
ALTER TABLE asset_vulnerabilities ADD CONSTRAINT fk_av_vuln FOREIGN KEY (vuln_id) REFERENCES vulnerabilities(id);
ALTER TABLE audit_results ADD CONSTRAINT fk_ar_org FOREIGN KEY (organization_id) REFERENCES organizations(id) ON DELETE CASCADE;
ALTER TABLE audit_results ADD CONSTRAINT fk_ar_control FOREIGN KEY (audit_control_id) REFERENCES audit_controls(id);
ALTER TABLE audit_findings ADD CONSTRAINT fk_af_org FOREIGN KEY (organization_id) REFERENCES organizations(id) ON DELETE CASCADE;
ALTER TABLE evidence ADD CONSTRAINT fk_ev_org FOREIGN KEY (organization_id) REFERENCES organizations(id) ON DELETE CASCADE;
ALTER TABLE audit_assignments ADD CONSTRAINT fk_aa_org FOREIGN KEY (organization_id) REFERENCES organizations(id) ON DELETE CASCADE;
ALTER TABLE audit_assignments ADD CONSTRAINT fk_aa_auditor FOREIGN KEY (auditor_id) REFERENCES users(id);

-- ============================================
-- SEED DATA: Default Admin User
-- password: admin123 (bcrypt-like via PHP password_hash)
-- ============================================
INSERT INTO users (username, password, full_name, email, role) VALUES
('admin', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'System Administrator', 'admin@srm-audit.local', 'admin'),
('auditor1', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'John Auditor', 'auditor@srm-audit.local', 'auditor'),
('auditee1', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'Jane Staff', 'staff@srm-audit.local', 'auditee');

-- ============================================
-- SEED DATA: OWASP Vulnerability Library
-- ============================================
INSERT INTO vulnerabilities (category, vuln_name, description, default_likelihood, default_impact, business_impact, recommendation, audit_checklist_item) VALUES
-- Injection
('Injection', 'SQL Injection', 'Attacker inserts malicious SQL code into input fields to manipulate the database.', 'High', 'Critical', 'An attacker can steal, modify, or delete all data in your database, including student records, financial data, and user credentials. This could lead to data breach, legal liability, and loss of trust.', 'Use parameterized queries / prepared statements. Validate all user inputs. Apply least-privilege to DB accounts.', 'Verify that all database queries use parameterized statements and input validation is implemented.'),
('Injection', 'Command Injection', 'Attacker executes arbitrary OS commands through vulnerable input fields.', 'Medium', 'Critical', 'An attacker can take full control of the server, install malware, or extract all data.', 'Never pass user input directly to OS commands. Use safe APIs instead.', 'Verify that application does not pass user input to system/shell command functions without sanitization.'),
('Injection', 'LDAP Injection', 'Malicious LDAP statements are inserted to manipulate directory queries.', 'Low', 'High', 'Authentication bypass and unauthorized access to directory information.', 'Validate and escape all LDAP query inputs.', 'Verify that LDAP queries are constructed using safe escaping methods.'),
-- Broken Authentication
('Broken Authentication', 'Weak Password Policy', 'System allows simple or short passwords without complexity requirements.', 'High', 'High', 'Accounts can be brute-forced. Even one compromised admin account can expose the entire system to attackers.', 'Enforce minimum 8 characters, uppercase, lowercase, number, and special character. Implement account lockout.', 'Verify password policy enforces minimum 8 characters and complexity requirements including numbers and special characters.'),
('Broken Authentication', 'No Account Lockout', 'System does not lock accounts after repeated failed login attempts.', 'High', 'High', 'Brute force and credential stuffing attacks are unrestricted, allowing attackers to guess passwords automatically.', 'Implement account lockout after 5 failed attempts. Add CAPTCHA and alert notifications.', 'Verify that account lockout mechanism is enabled after 5 or fewer consecutive failed login attempts.'),
('Broken Authentication', 'Session Hijacking', 'Session tokens are predictable, not expiring, or transmitted insecurely.', 'Medium', 'High', 'An attacker can steal a user session and act as that user without needing a password.', 'Use secure, random session tokens. Implement session expiration. Use HTTPS for all session cookies.', 'Verify that session tokens are random, expire after inactivity, and are transmitted only over HTTPS.'),
-- Sensitive Data Exposure
('Sensitive Data Exposure', 'No HTTPS / TLS', 'Application transmits data over unencrypted HTTP connection.', 'High', 'High', 'All data transmitted (including passwords and personal information) can be intercepted by anyone on the same network.', 'Install a valid TLS certificate. Force HTTPS redirect. Disable HTTP access.', 'Verify TLS certificate is installed and HTTPS is enforced across all pages, with HTTP redirecting to HTTPS.'),
('Sensitive Data Exposure', 'Weak Encryption', 'Sensitive data is encrypted with outdated or weak algorithms (MD5, SHA1, DES).', 'Medium', 'High', 'Encrypted data can be cracked relatively easily, exposing passwords and sensitive records.', 'Use AES-256 for data at rest. Use bcrypt/argon2 for passwords. Use TLS 1.2+ for data in transit.', 'Verify that strong encryption algorithms (AES-256, bcrypt) are used for sensitive data storage and transmission.'),
('Sensitive Data Exposure', 'Exposed Database Backup', 'Database backup files are accessible via web server or unsecured locations.', 'Medium', 'Critical', 'A complete copy of all organizational data including credentials can be downloaded by anyone.', 'Store backups outside web root. Encrypt backup files. Restrict backup file access with authentication.', 'Verify that database backup files are stored outside the web root and are not publicly accessible.'),
-- Access Control Failures
('Access Control Failures', 'IDOR (Insecure Direct Object Reference)', 'Users can access other users data by modifying object identifiers in requests.', 'High', 'High', 'Any user can view, modify, or delete data belonging to other users simply by changing an ID number in the URL.', 'Implement server-side authorization checks for every resource access. Use indirect reference maps.', 'Verify that access control checks are performed server-side for all resource requests, not just on client side.'),
('Access Control Failures', 'Privilege Escalation', 'Users can gain higher privileges than they are authorized for.', 'Medium', 'Critical', 'A regular user could gain administrator access and take full control of the system.', 'Enforce principle of least privilege. Validate user roles on every privileged action server-side.', 'Verify that role-based access control is implemented and enforced on all privileged operations.'),
-- Security Misconfiguration
('Security Misconfiguration', 'Default Credentials', 'Systems or applications still use factory default username/password combinations.', 'High', 'Critical', 'Attackers routinely scan for systems with default credentials. Compromising one gives full system access.', 'Change all default credentials immediately after installation. Document and audit all system credentials.', 'Verify that all systems and applications have had default credentials changed and a credential management policy exists.'),
('Security Misconfiguration', 'Directory Listing Enabled', 'Web server shows file directory contents when no index file is present.', 'Medium', 'Medium', 'Attackers can browse the server file structure and discover sensitive files, configuration files, and backups.', 'Disable directory listing in web server configuration. Ensure index files exist in all web directories.', 'Verify that web server directory listing is disabled in the server configuration.'),
('Security Misconfiguration', 'Exposed Admin Panel', 'Administrative interfaces are accessible from the public internet without restriction.', 'High', 'Critical', 'Admin panels exposed to the internet are prime targets. Compromise leads to total system takeover.', 'Restrict admin panel access by IP whitelist. Use VPN for admin access. Implement MFA for admin accounts.', 'Verify that administrative interfaces are not publicly accessible and are protected by additional authentication controls.'),
('Security Misconfiguration', 'Open Unnecessary Ports', 'Server has unnecessary network ports open and services running.', 'Medium', 'High', 'Each open port is an additional attack surface. Unpatched services on open ports can be exploited.', 'Conduct port scan audit. Close all non-essential ports. Use firewall rules to restrict access.', 'Verify that a firewall policy exists and only necessary ports are open, with regular port scan audits conducted.'),
-- Cross-Site Attacks
('Cross-Site Attacks', 'Cross-Site Scripting (XSS)', 'Attacker injects malicious scripts into web pages viewed by other users.', 'High', 'High', 'Attackers can steal session cookies, redirect users to phishing sites, or deface the website, affecting all users who visit infected pages.', 'Encode all output. Implement Content Security Policy (CSP). Validate and sanitize all user inputs.', 'Verify that all user-supplied data is encoded before output and a Content Security Policy header is implemented.'),
('Cross-Site Attacks', 'Cross-Site Request Forgery (CSRF)', 'Attacker tricks authenticated users into performing unintended actions.', 'Medium', 'High', 'An attacker can force logged-in users to perform actions they did not intend, such as changing passwords or making transactions.', 'Implement CSRF tokens on all state-changing requests. Verify Origin header. Use SameSite cookie attribute.', 'Verify that CSRF tokens are implemented and validated on all forms and state-changing operations.'),
-- Logging & Monitoring
('Logging & Monitoring Failure', 'No Audit Logs', 'System does not maintain logs of user actions, errors, or security events.', 'Medium', 'High', 'Security incidents cannot be detected or investigated. Attackers can operate undetected for long periods causing extensive damage.', 'Implement comprehensive audit logging. Include authentication events, data access, and admin actions. Set up log monitoring alerts.', 'Verify that audit logs are enabled, capturing authentication events, data modifications, and errors, and that logs are regularly reviewed.'),
-- Dependency Issues
('Dependency & Software Issues', 'Outdated Server Software', 'Web server, OS, or application frameworks have not been patched with security updates.', 'High', 'Critical', 'Known vulnerabilities with published exploits exist in the software. Attackers actively scan for unpatched systems and can exploit them within hours of a vulnerability being published.', 'Establish patch management policy. Apply security patches within 30 days of release. Use vulnerability scanning tools.', 'Verify that a patch management policy exists, software versions are inventoried, and critical patches are applied within the defined timeframe.');

-- ============================================
-- SEED DATA: NIST CSF Audit Controls
-- ============================================
INSERT INTO audit_controls (function_area, control_id, control_name, description) VALUES
-- IDENTIFY
('Identify', 'ID.AM-1', 'Asset Inventory Management', 'Physical devices and systems within the organization are inventoried.'),
('Identify', 'ID.AM-2', 'Software Asset Inventory', 'Software platforms and applications within the organization are inventoried.'),
('Identify', 'ID.AM-3', 'Data Flow Mapping', 'Organizational communication and data flows are mapped.'),
('Identify', 'ID.RA-1', 'Vulnerability Identification', 'Asset vulnerabilities are identified and documented.'),
('Identify', 'ID.RA-2', 'Threat Intelligence', 'Cyber threat intelligence is received from information sharing forums and sources.'),
('Identify', 'ID.RA-3', 'Risk Assessment Process', 'Threats, vulnerabilities, likelihoods, and impacts are identified and used to determine risk.'),
('Identify', 'ID.GV-1', 'Information Security Policy', 'Organizational information security policy is established and communicated.'),
('Identify', 'ID.GV-2', 'Roles & Responsibilities', 'Information security roles and responsibilities are coordinated and aligned with internal roles and external partners.'),
-- PROTECT
('Protect', 'PR.AC-1', 'Identity and Credential Management', 'Identities and credentials are issued, managed, verified, revoked, and audited for authorized devices, users, and processes.'),
('Protect', 'PR.AC-2', 'Physical Access Control', 'Physical access to assets is managed and protected.'),
('Protect', 'PR.AC-3', 'Remote Access Management', 'Remote access is managed.'),
('Protect', 'PR.AC-4', 'Access Permissions Management', 'Access permissions and authorizations are managed, incorporating the principles of least privilege and separation of duties.'),
('Protect', 'PR.AC-5', 'Network Integrity Protection', 'Network integrity is protected (e.g., network segregation, network segmentation).'),
('Protect', 'PR.AT-1', 'Security Awareness Training', 'All users are informed and trained about information security.'),
('Protect', 'PR.DS-1', 'Data-at-Rest Protection', 'Data-at-rest is protected.'),
('Protect', 'PR.DS-2', 'Data-in-Transit Protection', 'Data-in-transit is protected.'),
('Protect', 'PR.DS-5', 'Data Leakage Protection', 'Protections against data leaks are implemented.'),
('Protect', 'PR.IP-1', 'Baseline Configuration', 'A baseline configuration of information technology/industrial control systems is created and maintained.'),
('Protect', 'PR.IP-3', 'Configuration Change Control', 'Configuration change control processes are in place.'),
('Protect', 'PR.IP-4', 'Backup Policy', 'Backups of information are conducted, maintained, and tested.'),
('Protect', 'PR.IP-12', 'Vulnerability Management Plan', 'A vulnerability management plan is developed and implemented.'),
('Protect', 'PR.MA-1', 'Maintenance & Repair Policy', 'Maintenance and repair of organizational assets are performed and logged.'),
('Protect', 'PR.PT-1', 'Audit/Log Records', 'Audit/log records are determined, documented, implemented, and reviewed.'),
-- DETECT
('Detect', 'DE.AE-1', 'Network Baseline Established', 'A baseline of network operations and expected data flows for users and systems is established and managed.'),
('Detect', 'DE.AE-3', 'Event Data Aggregation', 'Event data are collected and correlated from multiple sources and sensors.'),
('Detect', 'DE.CM-1', 'Network Monitoring', 'The network is monitored to detect potential cybersecurity events.'),
('Detect', 'DE.CM-3', 'Personnel Activity Monitoring', 'Personnel activity is monitored to detect potential cybersecurity events.'),
('Detect', 'DE.CM-7', 'Unauthorized Activity Monitoring', 'Monitoring for unauthorized personnel, connections, devices, and software is performed.'),
('Detect', 'DE.DP-1', 'Detection Roles & Responsibilities', 'Roles and responsibilities for detection are well defined to ensure accountability.'),
-- RESPOND
('Respond', 'RS.RP-1', 'Incident Response Plan', 'Response plan is executed during or after an incident.'),
('Respond', 'RS.CO-1', 'Personnel Response Roles', 'Personnel know their roles and order of operations when a response is needed.'),
('Respond', 'RS.CO-2', 'Incident Reporting', 'Incidents are reported consistent with established criteria.'),
('Respond', 'RS.AN-1', 'Incident Investigation', 'Notifications from detection systems are investigated.'),
('Respond', 'RS.MI-1', 'Incident Containment', 'Incidents are contained.'),
('Respond', 'RS.MI-2', 'Incident Eradication', 'Incidents are mitigated.'),
-- RECOVER
('Recover', 'RC.RP-1', 'Recovery Plan Execution', 'Recovery plan is executed during or after a cybersecurity incident.'),
('Recover', 'RC.IM-1', 'Recovery Plan Improvement', 'Recovery plans incorporate lessons learned.'),
('Recover', 'RC.CO-1', 'Recovery Communications', 'Public relations are managed.'),
('Recover', 'RC.CO-3', 'Recovery Activities Communication', 'Recovery activities are communicated to internal and external stakeholders.');

-- ============================================
-- Link some controls to vulnerabilities
-- ============================================
UPDATE audit_controls SET linked_vuln_id = 4  WHERE control_id = 'PR.AC-1'; -- Weak Password Policy
UPDATE audit_controls SET linked_vuln_id = 7  WHERE control_id = 'PR.DS-2'; -- No HTTPS
UPDATE audit_controls SET linked_vuln_id = 15 WHERE control_id = 'PR.DS-1'; -- Exposed DB Backup
UPDATE audit_controls SET linked_vuln_id = 18 WHERE control_id = 'PR.PT-1'; -- No Audit Logs
UPDATE audit_controls SET linked_vuln_id = 19 WHERE control_id = 'PR.IP-12'; -- Outdated Software
UPDATE audit_controls SET linked_vuln_id = 11 WHERE control_id = 'PR.AC-4'; -- Privilege Escalation
UPDATE audit_controls SET linked_vuln_id = 12 WHERE control_id = 'PR.IP-1'; -- Default Credentials

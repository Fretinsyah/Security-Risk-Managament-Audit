<?php
require_once __DIR__ . '/../../includes/functions.php';
requireLogin();
$db = getDB();
$user = currentUser();
$pageTitle = 'AI Auditor Assistant';

// Mock AI knowledge base
function getMockAIResponse($query) {
    $query_lower = strtolower($query);

    // Keyword-based responses
    $responses = [
        'sql injection' => [
            'title' => '🛡️ SQL Injection Explained',
            'response' => "**What is SQL Injection?**\nSQL Injection is like someone sneaking extra instructions into a form on your website. Imagine you have a login form that checks your username in a database. A hacker can type special characters to 'trick' your system into revealing all passwords, deleting data, or granting admin access — without knowing the correct password.\n\n**Business Impact:**\n- Your entire customer database could be stolen and sold\n- Sensitive academic/financial records exposed\n- Regulatory fines (PDPA, GDPR violations)\n- Reputational damage and loss of trust\n\n**Recommendations:**\n1. Use parameterized queries (never build SQL with user input directly)\n2. Implement a Web Application Firewall (WAF)\n3. Apply principle of least privilege for database accounts\n4. Conduct regular penetration testing\n\n**NIST CSF Mapping:** Protect (PR.AC-4, PR.DS-1)"
        ],
        'xss' => [
            'title' => '🔒 Cross-Site Scripting (XSS) Explained',
            'response' => "**What is XSS?**\nImagine someone leaving a 'trap' on your website that activates when other users visit. XSS allows attackers to inject malicious scripts that run in visitors' browsers — stealing their login sessions, redirecting them to fake websites, or displaying fake login forms.\n\n**Business Impact:**\n- Users' accounts get hijacked without them knowing\n- Brand reputation damage when customers are attacked via your site\n- Potential for spreading malware to all visitors\n\n**Recommendations:**\n1. Always encode/escape output before displaying to users\n2. Implement Content Security Policy (CSP) headers\n3. Validate all user inputs server-side\n4. Use HttpOnly cookies to protect session tokens\n\n**NIST CSF Mapping:** Protect (PR.AC-1, PR.DS-2)"
        ],
        'xss' => [
            'title' => '🔒 Cross-Site Scripting (XSS) Explained',
            'response' => "**What is XSS?**\nImagine someone leaving a 'trap' on your website that activates when other users visit. XSS allows attackers to inject malicious scripts that run in visitors' browsers — stealing their login sessions, redirecting them to fake websites, or displaying fake login forms.\n\n**Business Impact:**\n- Users' accounts get hijacked without them knowing\n- Brand reputation damage when customers are attacked via your site\n- Potential for spreading malware to all visitors\n\n**Recommendations:**\n1. Always encode/escape output before displaying to users\n2. Implement Content Security Policy (CSP) headers\n3. Validate all user inputs server-side\n4. Use HttpOnly cookies to protect session tokens\n\n**NIST CSF Mapping:** Protect (PR.AC-1, PR.DS-2)"
        ],
        'backup' => [
            'title' => '💾 Backup Policy & Importance',
            'response' => "**Why is Backup Critical?**\nWithout backups, a ransomware attack, hardware failure, or accidental deletion can permanently destroy years of data. For organizations like universities, losing student records, research data, or financial records is catastrophic.\n\n**Business Impact Without Backup:**\n- Permanent loss of critical organizational data\n- Inability to recover from cyberattacks (ransomware)\n- Regulatory violations for failing to protect data\n- Days/weeks of downtime trying to reconstruct data\n\n**Recommendations:**\n1. Follow 3-2-1 Rule: 3 copies, 2 different media, 1 offsite\n2. Test restore procedures monthly\n3. Encrypt backup files\n4. Store backups outside the webroot directory\n5. Automate backup schedule\n\n**NIST CSF Mapping:** Protect (PR.IP-4), Recover (RC.RP-1)"
        ],
        'password' => [
            'title' => '🔑 Password Policy Best Practices',
            'response' => "**Why Password Policy Matters?**\nWeak passwords are like leaving the front door of your office unlocked. Attackers use automated tools that can try millions of password combinations per second.\n\n**Business Impact of Weak Passwords:**\n- Admin accounts compromised giving attacker full system access\n- Student/staff data breaches\n- Systems taken offline or data encrypted for ransom\n\n**Recommendations:**\n1. Enforce minimum 8 characters with uppercase, lowercase, numbers, and symbols\n2. Implement account lockout after 5 failed attempts\n3. Require password change every 90 days\n4. Prohibit common/dictionary passwords\n5. Implement Multi-Factor Authentication (MFA) for admin accounts\n\n**NIST CSF Mapping:** Protect (PR.AC-1)"
        ],
        'mfa' => [
            'title' => '🔐 Multi-Factor Authentication (MFA)',
            'response' => "**What is MFA?**\nMFA adds a second 'lock' to your accounts. Even if someone steals your password, they still can't log in without the second factor (usually a code from your phone).\n\n**Business Impact Without MFA:**\n- Stolen passwords = immediate account takeover\n- A single phishing email can compromise admin accounts\n- 80% of data breaches involve compromised credentials\n\n**Recommendations:**\n1. Implement MFA for all admin and privileged accounts immediately\n2. Use authenticator apps (not SMS, which can be intercepted)\n3. Require MFA for VPN and remote access\n4. Train staff on phishing awareness\n\n**NIST CSF Mapping:** Protect (PR.AC-1, PR.AC-3)"
        ],
        'https' => [
            'title' => '🌐 HTTPS / TLS Encryption',
            'response' => "**Why HTTPS Matters?**\nHTTP is like sending a postcard — anyone who handles it can read the message. HTTPS is like sending a sealed envelope — only the recipient can read it.\n\n**Business Impact Without HTTPS:**\n- All user credentials transmitted in plain text\n- Man-in-the-middle attacks can intercept transactions\n- Modern browsers warn users your site is 'Not Secure' — destroying trust\n- Search engines penalize non-HTTPS sites\n\n**Recommendations:**\n1. Install a valid SSL/TLS certificate (free via Let's Encrypt)\n2. Force HTTPS redirect for all HTTP traffic\n3. Implement HSTS (HTTP Strict Transport Security)\n4. Use TLS 1.2 or higher — disable TLS 1.0 and 1.1\n\n**NIST CSF Mapping:** Protect (PR.DS-2)"
        ],
        'phishing' => [
            'title' => '🎣 Phishing Attacks Explained',
            'response' => "**What is Phishing?**\nPhishing is a social engineering attack where criminals send emails pretending to be trusted entities (your IT department, bank, or management) to trick employees into revealing passwords or clicking malicious links.\n\n**Business Impact:**\n- One click can install ransomware encrypting all files\n- Credentials stolen leading to data breach\n- Wire fraud — employees tricked into transferring money\n\n**Recommendations:**\n1. Conduct regular phishing awareness training\n2. Implement email filtering and anti-spoofing (SPF, DKIM, DMARC)\n3. Enable MFA so stolen passwords alone don't work\n4. Create clear procedure for reporting suspicious emails\n\n**NIST CSF Mapping:** Protect (PR.AT-1), Detect (DE.CM-3)"
        ],
        'nist csf' => [
            'title' => '📋 NIST Cybersecurity Framework Overview',
            'response' => "**What is NIST CSF?**\nThe NIST Cybersecurity Framework (CSF) is a voluntary standard that helps organizations understand, manage, and reduce cybersecurity risk. It organizes security activities into 5 core functions:\n\n**1. IDENTIFY** — Know what you need to protect\nAsset inventory, risk assessment, governance policies\n\n**2. PROTECT** — Put safeguards in place\nAccess control, encryption, staff training, data protection\n\n**3. DETECT** — Monitor for incidents\nNetwork monitoring, log review, anomaly detection\n\n**4. RESPOND** — Have a response plan\nIncident response procedures, communication, containment\n\n**5. RECOVER** — Get back to normal\nDisaster recovery, business continuity, lessons learned\n\n**Why use NIST CSF?**\nIt's internationally recognized, flexible for any organization size, and maps to other frameworks like ISO 27001."
        ],
        'risk assessment' => [
            'title' => '⚖️ Risk Assessment Process',
            'response' => "**What is Risk Assessment?**\nRisk assessment is the process of identifying threats to your systems, evaluating how likely they are to occur, and determining the potential business damage.\n\n**Risk Formula Used in This System:**\n`Risk Score = Likelihood × Impact`\n- Low × Low = 1 (Low Risk)\n- High × High = 9 (Critical Risk)\n\n**Steps in Risk Assessment:**\n1. **Asset Identification** — What needs protecting?\n2. **Threat Identification** — What could go wrong?\n3. **Vulnerability Analysis** — What weaknesses exist?\n4. **Impact Analysis** — What's the business damage?\n5. **Risk Calculation** — Likelihood × Impact\n6. **Risk Treatment** — Mitigate, accept, transfer, or avoid\n\n**NIST CSF Mapping:** Identify (ID.RA-1 through ID.RA-5)"
        ],
        'compliance' => [
            'title' => '✅ Compliance & Audit Explained',
            'response' => "**What is Compliance?**\nCompliance means your organization actually implements the security controls it says it does. Many organizations claim to have security policies but can't provide evidence they're actually followed.\n\n**Compliance Score in This System:**\n`Compliance % = (Compliant Controls ÷ Total Controls) × 100`\n- 85%+ = Compliant ✅\n- 60-84% = Needs Improvement ⚠️\n- Below 60% = Non-Compliant ❌\n\n**How to Improve Compliance:**\n1. Complete all audit checklist items\n2. Upload evidence for each compliant control\n3. Create remediation plans for non-compliant controls\n4. Re-audit after implementing controls\n5. Regular internal audits (quarterly minimum)\n\n**Key Reminder:** A control is only 'Compliant' if you have EVIDENCE it exists and works!"
        ],
    ];

    // Find best matching response
    foreach ($responses as $keyword => $resp) {
        if (strpos($query_lower, $keyword) !== false) {
            return $resp;
        }
    }

    // Generic response
    return [
        'title' => '🤖 AI Security Advisor',
        'response' => "Thank you for your question about: **$query**\n\nAs your AI Security Advisor, here are some general cybersecurity best practices relevant to your query:\n\n**Immediate Actions:**\n1. Conduct a thorough risk assessment of all assets\n2. Ensure all software is patched and up-to-date\n3. Implement the principle of least privilege\n4. Enable comprehensive audit logging\n5. Train all staff on security awareness\n\n**NIST CSF Reminder:**\nThe 5 core functions are: Identify → Protect → Detect → Respond → Recover. Ensure your organization has controls in each function.\n\n**Try asking about:**\n- SQL Injection, XSS, phishing\n- Backup policy, password policy, HTTPS\n- NIST CSF, risk assessment, compliance\n\nFor specific technical questions, consult with a certified cybersecurity professional."
    ];
}

// Handle AJAX request
if (isset($_POST['ajax']) && $_POST['ajax'] === '1') {
    header('Content-Type: application/json');
    $query = trim($_POST['query'] ?? '');
    if (!$query) {
        echo json_encode(['error' => 'Please enter a question.']);
        exit;
    }
    $result = getMockAIResponse($query);
    echo json_encode([
        'title'    => $result['title'],
        'response' => $result['response'],
        'timestamp' => date('H:i'),
    ]);
    exit;
}

// Pre-built queries
$quickQueries = [
    "Explain SQL Injection risk to university management",
    "Is not having backup dangerous?",
    "Why is HTTPS important?",
    "What is phishing and how to prevent it?",
    "Explain NIST CSF framework",
    "How does risk assessment work?",
    "What is a strong password policy?",
    "Explain MFA to management",
    "What is XSS vulnerability?",
    "How to improve compliance score?",
];
?>
<?php include __DIR__ . '/../../includes/header.php'; ?>

<div class="page-header">
    <div>
        <h1><i class="fas fa-robot me-2 text-primary"></i>AI Auditor Assistant</h1>
        <p class="text-muted mb-0 small">Ask security questions in plain language — get expert answers</p>
    </div>
</div>

<div class="row g-4">
    <!-- Chat Interface -->
    <div class="col-lg-8">
        <div class="card h-100">
            <div class="card-header bg-primary text-white d-flex align-items-center gap-2">
                <div class="rounded-circle bg-white d-flex align-items-center justify-content-center" style="width:32px;height:32px">
                    <i class="fas fa-robot text-primary" style="font-size:16px"></i>
                </div>
                <div>
                    <div class="fw-bold">SecAudit AI Assistant</div>
                    <div style="font-size:11px;opacity:.8">NIST CSF Expert · Powered by Rule-Based AI</div>
                </div>
                <span class="badge bg-success ms-auto" style="font-size:10px">● Online</span>
            </div>
            <div class="card-body p-0 d-flex flex-column" style="height:500px">
                <div class="chat-container flex-grow-1" id="chatContainer">
                    <!-- Welcome message -->
                    <div class="d-flex gap-2 mb-3">
                        <div class="chat-bubble ai" style="max-width:90%">
                            <span class="ai-label">🤖 SecAudit AI</span>
                            <strong>Hello <?= e($user['name']) ?>!</strong> I'm your AI security audit assistant.<br><br>
                            I can help you understand:
                            <ul class="mb-0 mt-1">
                                <li>Cybersecurity vulnerabilities in non-technical language</li>
                                <li>NIST CSF framework controls</li>
                                <li>Risk assessment methodology</li>
                                <li>Compliance improvement recommendations</li>
                                <li>Audit findings and remediation steps</li>
                            </ul>
                            <div class="mt-2 text-muted" style="font-size:11px">Try one of the quick queries on the right, or type your own question below!</div>
                        </div>
                    </div>
                </div>
                <!-- Input -->
                <div class="border-top p-3">
                    <div class="d-flex gap-2">
                        <input type="text" id="chatInput" class="form-control" placeholder="Ask a security question... e.g. Explain SQL Injection risk" maxlength="300">
                        <button class="btn btn-primary px-3" onclick="sendMessage()" id="sendBtn">
                            <i class="fas fa-paper-plane"></i>
                        </button>
                    </div>
                    <div class="text-muted mt-1" style="font-size:11px">
                        <i class="fas fa-info-circle me-1"></i>Try: "sql injection", "xss", "backup", "password policy", "mfa", "phishing", "nist csf"
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Quick Queries + Options -->
    <div class="col-lg-4">
        <div class="card mb-3">
            <div class="card-header bg-white fw-bold">
                <i class="fas fa-bolt me-2 text-warning"></i>Quick Queries
            </div>
            <div class="card-body">
                <?php foreach ($quickQueries as $q): ?>
                <button class="btn btn-outline-secondary btn-sm w-100 text-start mb-1"
                    onclick="useQuery('<?= addslashes(e($q)) ?>')" style="font-size:12px">
                    <i class="fas fa-comment me-1 text-primary"></i><?= e($q) ?>
                </button>
                <?php endforeach; ?>
            </div>
        </div>

        <div class="card">
            <div class="card-header bg-white fw-bold"><i class="fas fa-list me-2 text-success"></i>AI Capabilities</div>
            <div class="card-body">
                <div class="d-flex gap-2 align-items-start mb-2">
                    <span class="badge bg-primary mt-1" style="font-size:10px">A</span>
                    <div class="small"><b>AI Audit Advisor</b> — Explains risks in business language for management</div>
                </div>
                <div class="d-flex gap-2 align-items-start mb-2">
                    <span class="badge bg-success mt-1" style="font-size:10px">B</span>
                    <div class="small"><b>Control Recommendations</b> — Suggests mitigation steps for each vulnerability</div>
                </div>
                <div class="d-flex gap-2 align-items-start mb-2">
                    <span class="badge bg-warning text-dark mt-1" style="font-size:10px">C</span>
                    <div class="small"><b>Vulnerability Explainer</b> — Explains technical issues in plain language</div>
                </div>
                <div class="d-flex gap-2 align-items-start">
                    <span class="badge bg-danger mt-1" style="font-size:10px">D</span>
                    <div class="small"><b>Framework Guide</b> — Helps navigate NIST CSF controls and compliance</div>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
const chatContainer = document.getElementById('chatContainer');

function scrollToBottom() {
    chatContainer.scrollTop = chatContainer.scrollHeight;
}

function useQuery(q) {
    document.getElementById('chatInput').value = q;
    sendMessage();
}

function addBubble(text, type, title = '') {
    const div = document.createElement('div');
    div.className = 'd-flex gap-2 mb-3 ' + (type === 'user' ? 'justify-content-end' : '');
    
    if (type === 'ai') {
        div.innerHTML = `
            <div class="chat-bubble ai">
                <span class="ai-label">🤖 ${title || 'SecAudit AI'}</span>
                ${markdownToHtml(text)}
                <div class="text-muted mt-1" style="font-size:10px">${new Date().toLocaleTimeString()}</div>
            </div>`;
    } else {
        div.innerHTML = `
            <div class="chat-bubble user">
                ${escapeHtml(text)}
            </div>`;
    }
    chatContainer.appendChild(div);
    scrollToBottom();
}

function markdownToHtml(text) {
    return text
        .replace(/\*\*(.*?)\*\*/g, '<strong>$1</strong>')
        .replace(/^(\d+)\. (.+)$/gm, '<li>$2</li>')
        .replace(/((<li>.*<\/li>\n?)+)/gs, '<ol>$1</ol>')
        .replace(/^- (.+)$/gm, '<li>$1</li>')
        .replace(/((<li>.*<\/li>\n?)+)/gs, function(m) { return m.includes('<ol>') ? m : '<ul>' + m + '</ul>'; })
        .replace(/\n\n/g, '</p><p>')
        .replace(/\n/g, '<br>');
}

function escapeHtml(str) {
    return str.replace(/&/g,'&amp;').replace(/</g,'&lt;').replace(/>/g,'&gt;');
}

async function sendMessage() {
    const input = document.getElementById('chatInput');
    const query = input.value.trim();
    if (!query) return;

    input.value = '';
    document.getElementById('sendBtn').disabled = true;
    addBubble(query, 'user');

    // Loading indicator
    const loading = document.createElement('div');
    loading.className = 'd-flex gap-2 mb-3';
    loading.id = 'aiLoading';
    loading.innerHTML = '<div class="chat-bubble ai"><span class="ai-label">🤖 SecAudit AI</span><span class="spinner-border spinner-border-sm text-primary"></span> Analyzing...</div>';
    chatContainer.appendChild(loading);
    scrollToBottom();

    try {
        const formData = new FormData();
        formData.append('ajax', '1');
        formData.append('query', query);

        const response = await fetch(window.location.href, { method: 'POST', body: formData });
        const data = await response.json();

        document.getElementById('aiLoading')?.remove();

        if (data.error) {
            addBubble('❌ ' + data.error, 'ai');
        } else {
            addBubble(data.response, 'ai', data.title);
        }
    } catch (e) {
        document.getElementById('aiLoading')?.remove();
        addBubble('❌ Error connecting to AI service. Please try again.', 'ai');
    }

    document.getElementById('sendBtn').disabled = false;
    input.focus();
}

// Enter key
document.getElementById('chatInput').addEventListener('keypress', function(e) {
    if (e.key === 'Enter') sendMessage();
});

scrollToBottom();
</script>

<?php include __DIR__ . '/../../includes/footer.php'; ?>

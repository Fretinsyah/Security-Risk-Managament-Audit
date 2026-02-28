<?php
$pageTitle = 'AI Auditor Assistant';
require_once __DIR__ . '/../includes/header.php';

$orgFilter = isset($_GET['org_id']) ? (int)$_GET['org_id'] : 0;
$orgs      = fetchAll("SELECT * FROM organizations ORDER BY name");
$msg       = '';

// AI response function using rule-based simulation
function getAIResponse($query, $queryType, $orgId = 0) {
    $query = strtolower(trim($query));

    // ---- Vulnerability Explainer ----
    $vulnKeywords = [
        'sql injection'  => ['SQL Injection (SQLi)', 'A SQL Injection attack happens when an attacker inserts malicious SQL code into an input field (like a login form or search box). The database then executes this code as if it were a legitimate query.', 'An attacker could steal ALL your data — student records, staff information, financial data. They can also delete your entire database or bypass login entirely without a password. Organizations face legal liability, financial loss, and reputational damage.', 'Use parameterized queries (prepared statements). Never build SQL queries by concatenating user input. Validate and sanitize all form inputs. Apply minimum privilege to database accounts.'],
        'xss'            => ['Cross-Site Scripting (XSS)', 'XSS allows attackers to inject malicious JavaScript code into web pages viewed by other users. When a victim visits an infected page, the script runs in their browser.', 'Attackers can steal session cookies (taking over user accounts), redirect users to phishing sites, show fake login forms to steal credentials, or deface your website. Every user who visits the infected page is a potential victim.', 'Encode all user-supplied output before rendering in HTML. Implement a Content Security Policy (CSP) header. Validate and sanitize all inputs. Use frameworks that auto-escape output.'],
        'csrf'           => ['Cross-Site Request Forgery (CSRF)', 'CSRF tricks an authenticated user into unknowingly submitting a request to your web application. The attacker crafts a malicious link or page that, when visited by a logged-in user, performs an action on your site.', 'A logged-in admin could be tricked into creating a new admin account for the attacker, changing system settings, or transferring funds — all without their knowledge.', 'Implement CSRF tokens on all state-changing forms. Validate the Origin/Referer header. Use SameSite=Strict cookie attribute. Require re-authentication for sensitive actions.'],
        'phishing'       => ['Phishing Attacks', 'Phishing is a social engineering attack where criminals send fraudulent emails or messages that appear to come from trusted sources (your IT department, a bank, etc.) to trick recipients into revealing credentials or installing malware.', 'Staff could unknowingly hand over passwords, install ransomware, or grant attackers access to systems. A single successful phish can compromise your entire network.', 'Train all staff on phishing awareness. Implement email filtering (SPF, DKIM, DMARC). Enable MFA so stolen passwords alone are insufficient. Conduct simulated phishing exercises.'],
        'brute force'    => ['Brute Force Attacks', 'Brute force attacks involve automated tools attempting thousands or millions of password combinations per second until they find the correct one.', 'Common passwords like "Password1" or "admin123" can be cracked in seconds. Even moderately strong passwords can be broken given enough time if there\'s no lockout.', 'Implement account lockout after 5 failed attempts. Use CAPTCHA. Enforce strong password policy. Enable Multi-Factor Authentication (MFA). Monitor for unusual login patterns.'],
        'ransomware'     => ['Ransomware', 'Ransomware is malware that encrypts all your files and demands payment (ransom) for the decryption key. It typically spreads through phishing emails or unpatched vulnerabilities.', 'Your entire organization could be shut down — student records, payroll, emails, all systems inaccessible. Recovery without backups can take weeks or months and cost millions.', 'Maintain regular offline backups and test recovery. Keep all software patched. Train staff on phishing. Segment your network. Implement endpoint detection and response (EDR).'],
        'backup'         => ['Backup & Recovery Risk', 'Not maintaining regular, tested backups is one of the most critical organizational risks. It\'s not just about ransomware — hardware failures, accidental deletion, and natural disasters also destroy data.', 'Without backups, a single incident could permanently destroy all organizational data. This includes years of student records, financial data, research, and operational data. The cost of reconstruction — if even possible — is immense.', 'Follow the 3-2-1 backup rule: 3 copies, 2 different media types, 1 offsite. Test restoration regularly — a backup you\'ve never tested may not work. Encrypt backup files. Define and document your Recovery Time Objective (RTO) and Recovery Point Objective (RPO).'],
        'password'       => ['Password Policy Risks', 'Weak password policies allow users to set easily guessable passwords like "123456" or "company2024", which attackers can crack quickly.', 'One compromised account — especially an admin account — can give attackers full access to systems. 80% of hacking-related breaches involve stolen or weak credentials.', 'Enforce: minimum 8 characters, uppercase + lowercase + numbers + special characters. Prevent password reuse (last 10 passwords). Set 90-day expiration. Implement MFA for all privileged accounts. Use a password manager.'],
    ];

    foreach ($vulnKeywords as $keyword => [$name, $what, $impact, $rec]) {
        if (strpos($query, $keyword) !== false) {
            return "**Understanding $name**\n\n" .
                "**What is it?**\n$what\n\n" .
                "**Business Impact for Your Organization:**\n$impact\n\n" .
                "**Recommended Actions:**\n$rec\n\n" .
                "_This explanation is generated by the AI Assistant to help management understand technical risks in plain language._";
        }
    }

    // ---- Audit Advice ----
    if (strpos($query,'audit') !== false || strpos($query,'compliance') !== false) {
        return "**Audit & Compliance Advisory**\n\n" .
            "Based on NIST Cybersecurity Framework (CSF) best practices:\n\n" .
            "**1. Identify Function** — Ensure all assets are inventoried and a risk assessment is conducted annually.\n\n" .
            "**2. Protect Function** — Verify that access controls, encryption, and security awareness training are in place.\n\n" .
            "**3. Detect Function** — Implement logging and monitoring to detect security events promptly.\n\n" .
            "**4. Respond Function** — Have a documented Incident Response Plan (IRP) and conduct tabletop exercises.\n\n" .
            "**5. Recover Function** — Test backup recovery procedures. Document and communicate recovery procedures to stakeholders.\n\n" .
            "**Quick Wins for Low Compliance Score:**\n" .
            "• Enable audit logging on all systems immediately (low cost, high impact)\n" .
            "• Enforce MFA for all admin and privileged accounts\n" .
            "• Conduct a staff security awareness training session\n" .
            "• Document your incident response procedure (even a 1-page flowchart counts)\n\n" .
            "_Consult with a certified CISO or cybersecurity consultant for organization-specific guidance._";
    }

    // ---- Risk Analysis ----
    if (strpos($query,'risk') !== false || strpos($query,'threat') !== false) {
        return "**Risk Analysis Guidance**\n\n" .
            "The NIST CSF risk assessment formula is: **Risk = Likelihood × Impact**\n\n" .
            "**Risk Levels:**\n" .
            "• **Critical (9-12):** Requires immediate action. Could cause organizational shutdown.\n" .
            "• **High (6-8):** Urgent attention needed within 30 days.\n" .
            "• **Medium (3-5):** Address within 90 days as part of security roadmap.\n" .
            "• **Low (1-2):** Monitor and address in next security review cycle.\n\n" .
            "**Top Risk Factors for Your Sector:**\n" .
            "1. Unpatched software and systems (most exploited attack vector)\n" .
            "2. Weak authentication (phishing + password attacks account for 80%+ of breaches)\n" .
            "3. Inadequate backup (ransomware impact multiplied without backups)\n" .
            "4. Insufficient access control (insider threats and privilege abuse)\n" .
            "5. Lack of security monitoring (average breach takes 207 days to detect)\n\n" .
            "_For a full risk treatment plan, prioritize Critical and High risks first._";
    }

    // ---- Control Recommendations ----
    if (strpos($query,'control') !== false || strpos($query,'recommend') !== false || strpos($query,'mitigat') !== false || strpos($query,'fix') !== false || strpos($query,'improve') !== false) {
        return "**Security Control Recommendations (NIST CSF)**\n\n" .
            "**Immediate Actions (Quick Wins):**\n" .
            "• Enable MFA (Multi-Factor Authentication) on all admin accounts\n" .
            "• Configure account lockout after 5 failed login attempts\n" .
            "• Enable audit logging on all critical systems\n" .
            "• Install and force HTTPS on all web applications\n\n" .
            "**Short-Term (30-90 days):**\n" .
            "• Conduct vulnerability scanning and patch critical issues\n" .
            "• Review and update password policy\n" .
            "• Implement network segmentation to limit breach impact\n" .
            "• Document and test incident response procedure\n\n" .
            "**Long-Term (90+ days):**\n" .
            "• Deploy Security Information and Event Management (SIEM)\n" .
            "• Implement a regular security awareness training program\n" .
            "• Establish a formal vulnerability management process\n" .
            "• Conduct annual penetration testing\n" .
            "• Achieve NIST CSF 80%+ compliance target\n\n" .
            "_Prioritize based on your current compliance score and risk register._";
    }

    // ---- Report Writing ----
    if ($orgId > 0 && (strpos($query,'report') !== false || strpos($query,'summary') !== false || strpos($query,'write') !== false)) {
        $org = fetchOne("SELECT * FROM organizations WHERE id=$orgId");
        $compRow = fetchOne("SELECT COUNT(*) as t, SUM(CASE WHEN status='Compliant' THEN 1 ELSE 0 END) as c FROM audit_results WHERE organization_id=$orgId");
        $pct  = $compRow['t'] > 0 ? round($compRow['c']/$compRow['t']*100,1) : 0;
        $openFindings = fetchOne("SELECT COUNT(*) as c FROM audit_findings WHERE organization_id=$orgId AND status='Open'")['c'];
        $critFindings = fetchOne("SELECT COUNT(*) as c FROM audit_findings WHERE organization_id=$orgId AND severity='Critical' AND status='Open'")['c'];
        $opinion = $pct >= 80 ? 'Secure' : ($pct >= 60 ? 'Acceptable Risk' : 'Needs Immediate Action');

        return "**Executive Summary — " . ($org['name'] ?? 'Organization') . "**\n\n" .
            "This cybersecurity audit was conducted in accordance with the NIST Cybersecurity Framework (CSF). The audit evaluated security controls across five functional areas: Identify, Protect, Detect, Respond, and Recover.\n\n" .
            "**Audit Conclusion:** The organization achieved an overall compliance score of **{$pct}%**. The final audit opinion is: **{$opinion}**.\n\n" .
            "**Key Findings:** {$openFindings} open findings were identified, of which {$critFindings} are rated Critical severity. These require immediate remediation attention.\n\n" .
            "**Primary Recommendations:**\n" .
            "1. Address all Critical and High severity findings within 30 days\n" .
            "2. Implement missing controls in the lowest-scoring NIST CSF function areas\n" .
            "3. Establish a continuous monitoring program\n" .
            "4. Conduct a follow-up audit in 6 months to verify remediation\n\n" .
            "**Management Note:** Cybersecurity is not a one-time exercise but a continuous process. We recommend establishing a formal Information Security Management program with dedicated resources.\n\n" .
            "_This executive summary was AI-generated based on current audit data. For the full report, use the Report Generator module._";
    }

    // ---- Default / General ----
    return "**AI Cybersecurity Assistant**\n\n" .
        "I can help you with the following topics. Please ask me about:\n\n" .
        "• **Vulnerability explanations** — e.g., 'Explain SQL Injection to management'\n" .
        "• **Audit advice** — e.g., 'How to improve our NIST CSF compliance?'\n" .
        "• **Risk analysis** — e.g., 'What are our biggest cyber risks?'\n" .
        "• **Control recommendations** — e.g., 'How to fix our weak password policy?'\n" .
        "• **Report writing** — e.g., 'Write an executive summary for our audit'\n" .
        "• **Specific threats** — e.g., 'Is not having backup dangerous?', 'Explain phishing'\n\n" .
        "Try one of these prompts to get started!";
}

// Handle chat
$response  = '';
$savedConv = [];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    if ($action === 'ask') {
        $query     = $_POST['query'] ?? '';
        $qType     = sanitize($_POST['query_type'] ?? 'audit_advice');
        $orgId     = (int)$_POST['org_id'];
        $response  = getAIResponse($query, $qType, $orgId);

        // Save to DB
        $qSafe = sanitize($query);
        $rSafe = sanitize($response);
        $uid   = $user['id'];
        $db    = getDB();
        $stmt  = $db->prepare("INSERT INTO ai_consultations (organization_id,user_id,query_text,response_text,query_type) VALUES (?,?,?,?,?)");
        $orgIdVal = $orgId ?: null;
        $stmt->bind_param('iisss', $orgIdVal, $uid, $qSafe, $rSafe, $qType);
        $stmt->execute();
    }
}

// Load history
$history = fetchAll("SELECT ac.*, u.full_name, o.name as org_name
    FROM ai_consultations ac
    LEFT JOIN users u ON ac.user_id=u.id
    LEFT JOIN organizations o ON ac.organization_id=o.id
    WHERE ac.user_id={$user['id']}
    ORDER BY ac.created_at DESC LIMIT 20");

// Quick prompt templates
$quickPrompts = [
    'Explain SQL Injection risk to management in non-technical language',
    'Explain XSS attack and its business impact',
    'Is not having backup dangerous for our organization?',
    'Explain phishing attacks to staff',
    'How to improve our NIST CSF compliance score?',
    'What are the biggest cyber risks we should prioritize?',
    'What security controls should we implement first?',
    'Write an executive summary for our audit',
    'How to fix weak password policy?',
    'What is brute force attack and how to prevent it?',
];
?>

<div class="row g-3">
    <!-- Chat Panel -->
    <div class="col-lg-8">
        <div class="card">
            <div class="card-header d-flex align-items-center gap-2">
                <div style="width:32px;height:32px;background:linear-gradient(135deg,#2563eb,#7c3aed);border-radius:8px;display:flex;align-items:center;justify-content:center">
                    <i class="bi bi-robot text-white"></i>
                </div>
                <span>AI Cybersecurity Assistant</span>
                <span class="badge bg-success ms-1 small">Online</span>
            </div>
            <div class="card-body">
                <?php if ($response): ?>
                <div style="background:#f0f7ff;border:1px solid #bfdbfe;border-radius:10px;padding:1rem;margin-bottom:1rem">
                    <div class="d-flex gap-2 mb-2">
                        <div style="width:28px;height:28px;background:linear-gradient(135deg,#2563eb,#7c3aed);border-radius:6px;display:flex;align-items:center;justify-content:center;flex-shrink:0">
                            <i class="bi bi-robot text-white small"></i>
                        </div>
                        <div class="fw-semibold small text-primary">AI Assistant Response</div>
                    </div>
                    <div class="ai-response-text" style="font-size:0.87rem;line-height:1.7;white-space:pre-wrap"><?= nl2br(htmlspecialchars($response)) ?></div>
                </div>
                <?php else: ?>
                <div class="text-center py-5">
                    <div style="width:60px;height:60px;background:linear-gradient(135deg,#dbeafe,#ede9fe);border-radius:50%;display:flex;align-items:center;justify-content:center;margin:0 auto 1rem">
                        <i class="bi bi-robot" style="font-size:1.8rem;color:#2563eb"></i>
                    </div>
                    <h6 class="text-muted">Ask me anything about cybersecurity</h6>
                    <p class="text-muted small">I can explain vulnerabilities, provide audit advice, recommend controls, and write executive summaries.</p>
                </div>
                <?php endif; ?>

                <!-- Input form -->
                <form method="POST" class="mt-3">
                    <input type="hidden" name="action" value="ask">
                    <div class="row g-2 mb-2">
                        <div class="col-md-4">
                            <select name="org_id" class="form-select form-select-sm">
                                <option value="">No specific org</option>
                                <?php foreach ($orgs as $o): ?>
                                <option value="<?= $o['id'] ?>" <?= $orgFilter == $o['id'] ? 'selected' : '' ?>><?= htmlspecialchars($o['name']) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-md-4">
                            <select name="query_type" class="form-select form-select-sm">
                                <option value="vulnerability_explain">Vulnerability Explain</option>
                                <option value="audit_advice">Audit Advice</option>
                                <option value="risk_analysis">Risk Analysis</option>
                                <option value="report_write">Report Writing</option>
                                <option value="control_recommendation">Control Recommendation</option>
                            </select>
                        </div>
                    </div>
                    <div class="input-group">
                        <textarea name="query" class="form-control" rows="2" id="queryInput"
                            placeholder="Ask me: 'Explain SQL Injection to management', 'Is not having backup dangerous?', 'Write an executive summary'..."
                            required><?= htmlspecialchars($_POST['query'] ?? '') ?></textarea>
                        <button type="submit" class="btn btn-primary px-3">
                            <i class="bi bi-send-fill"></i>
                        </button>
                    </div>
                </form>
            </div>
        </div>

        <!-- Quick Prompts -->
        <div class="card mt-3">
            <div class="card-header small fw-semibold"><i class="bi bi-lightning me-1"></i>Quick Prompts</div>
            <div class="card-body">
                <div class="d-flex flex-wrap gap-2">
                    <?php foreach ($quickPrompts as $p): ?>
                    <button class="btn btn-outline-secondary btn-sm quick-prompt" data-prompt="<?= htmlspecialchars($p) ?>">
                        <?= htmlspecialchars($p) ?>
                    </button>
                    <?php endforeach; ?>
                </div>
            </div>
        </div>
    </div>

    <!-- History Panel -->
    <div class="col-lg-4">
        <div class="card">
            <div class="card-header small fw-semibold"><i class="bi bi-clock-history me-1"></i>Query History</div>
            <div class="card-body p-0" style="max-height:600px;overflow-y:auto">
                <?php if (empty($history)): ?>
                <p class="text-muted small p-3">No history yet.</p>
                <?php else: foreach ($history as $h): ?>
                <div class="border-bottom p-3" style="font-size:0.8rem">
                    <div class="fw-semibold text-truncate mb-1" title="<?= htmlspecialchars($h['query_text']) ?>">
                        <?= htmlspecialchars(substr($h['query_text'],0,55)) ?>...
                    </div>
                    <div class="text-muted"><?= date('d M Y H:i', strtotime($h['created_at'])) ?></div>
                    <div>
                        <span class="badge bg-light text-dark border"><?= str_replace('_',' ',ucfirst($h['query_type'])) ?></span>
                        <?php if ($h['org_name']): ?>
                        <span class="badge bg-light text-dark border ms-1"><?= htmlspecialchars($h['org_name']) ?></span>
                        <?php endif; ?>
                    </div>
                    <div class="mt-1 text-muted" style="font-size:0.75rem">
                        <?= htmlspecialchars(substr($h['response_text'],0,80)) ?>...
                    </div>
                </div>
                <?php endforeach; endif; ?>
            </div>
        </div>
    </div>
</div>

<script>
document.querySelectorAll('.quick-prompt').forEach(btn => {
    btn.addEventListener('click', function() {
        document.getElementById('queryInput').value = this.dataset.prompt;
    });
});
</script>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>

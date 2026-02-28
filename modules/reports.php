<?php
$pageTitle = 'Security Audit Report';
require_once __DIR__ . '/../includes/header.php';

$orgFilter = isset($_GET['org_id']) ? (int)$_GET['org_id'] : 0;
$printMode = isset($_GET['print']) && $_GET['print'] == '1';
$orgs      = fetchAll("SELECT * FROM organizations ORDER BY name");

$org = null; $assets = []; $risks = []; $findings = [];
$compRow = ['t'=>0,'c'=>0]; $compPct = 0;
$fnData  = []; $riskDist = ['Low'=>0,'Medium'=>0,'High'=>0,'Critical'=>0];
$opinion = ['Needs Immediate Action','danger','#dc2626'];
$auditDate = date('d F Y');
$auditorName = $user['full_name'];

if ($orgFilter) {
    $org     = fetchOne("SELECT * FROM organizations WHERE id=$orgFilter");
    $assets  = fetchAll("SELECT * FROM assets WHERE organization_id=$orgFilter ORDER BY criticality_score DESC");
    $risks   = fetchAll("SELECT av.*, v.vuln_name, v.category, a.asset_name FROM asset_vulnerabilities av JOIN vulnerabilities v ON av.vuln_id=v.id JOIN assets a ON av.asset_id=a.id WHERE a.organization_id=$orgFilter ORDER BY av.risk_score DESC");
    $findings= fetchAll("SELECT af.*, a.asset_name FROM audit_findings af LEFT JOIN assets a ON af.asset_id=a.id WHERE af.organization_id=$orgFilter ORDER BY FIELD(af.severity,'Critical','High','Medium','Low')");

    $compRow = fetchOne("SELECT COUNT(*) as t, SUM(CASE WHEN status='Compliant' THEN 1 ELSE 0 END) as c FROM audit_results WHERE organization_id=$orgFilter");
    $compPct = ($compRow['t'] > 0) ? round($compRow['c'] / $compRow['t'] * 100, 1) : 0;

    if ($compPct >= 80)     $opinion = ['Secure','success','#16a34a'];
    elseif ($compPct >= 60) $opinion = ['Acceptable Risk','warning','#d97706'];

    foreach (['Identify','Protect','Detect','Respond','Recover'] as $fn) {
        $r = fetchOne("SELECT COUNT(ac.id) as t, SUM(CASE WHEN ar.status='Compliant' THEN 1 ELSE 0 END) as c FROM audit_controls ac LEFT JOIN audit_results ar ON ac.id=ar.audit_control_id AND ar.organization_id=$orgFilter WHERE ac.function_area='$fn'");
        $fnData[$fn] = ['total'=>(int)$r['t'], 'compliant'=>(int)$r['c'], 'pct'=>($r['t']>0 ? round($r['c']/$r['t']*100) : 0)];
    }

    foreach ($risks as $r) {
        if (isset($riskDist[$r['risk_level']])) $riskDist[$r['risk_level']]++;
    }
}
?>

<?php if (!$printMode): ?>
<!-- Normal page header with org selector -->
<div class="d-flex justify-content-between align-items-center mb-3 flex-wrap gap-2">
    <form method="GET" class="d-flex gap-2 align-items-center">
        <select name="org_id" class="form-select" style="max-width:280px" onchange="this.form.submit()">
            <option value="">— Select Organization —</option>
            <?php foreach ($orgs as $o): ?>
            <option value="<?= $o['id'] ?>" <?= ($orgFilter==$o['id']) ? 'selected':'' ?>><?= htmlspecialchars($o['name']) ?></option>
            <?php endforeach; ?>
        </select>
    </form>
    <?php if ($orgFilter): ?>
    <button onclick="window.open('<?= BASE_PATH ?>/modules/reports.php?org_id=<?= $orgFilter ?>&print=1','_blank','width=1000,height=800')" class="btn btn-outline-primary btn-sm">
        <i class="bi bi-printer me-1"></i> Print / Save PDF
    </button>
    <?php endif; ?>
</div>

<?php if (!$orgFilter): ?>
<div class="alert alert-info"><i class="bi bi-info-circle me-2"></i>Select an organization to generate its security audit report.</div>
<?php require_once __DIR__ . '/../includes/footer.php'; ?>
<?php return; ?>
<?php endif; ?>

<!-- Report preview inside normal layout -->
<div class="card">
<div class="card-body p-4">
<?php endif; // end !printMode ?>

<?php if ($printMode): ?>
<!DOCTYPE html><html lang="en"><head>
<meta charset="UTF-8">
<title>Security Audit Report — <?= htmlspecialchars($org['name'] ?? '') ?></title>
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
<style>
* { font-family: 'Segoe UI', Arial, sans-serif; font-size: 13px; }
body { padding: 20px; background: #fff; }
@media print { .no-print { display:none!important; } }
</style>
</head><body>
<div class="no-print mb-3 d-flex gap-2">
    <button onclick="window.print()" class="btn btn-primary btn-sm"><i class="bi bi-printer"></i> Print / Save PDF</button>
    <button onclick="window.close()" class="btn btn-secondary btn-sm">Close</button>
</div>
<link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
<?php endif; ?>

<!-- ===== REPORT CONTENT ===== -->

<!-- Cover -->
<div style="background:linear-gradient(135deg,#0f172a,#1e40af);color:#fff;padding:2rem;border-radius:10px;margin-bottom:1.5rem;text-align:center">
    <div style="font-size:2.5rem;margin-bottom:0.5rem">🛡️</div>
    <h2 style="font-size:1.5rem;font-weight:700;margin-bottom:0.3rem;color:#fff">SECURITY AUDIT REPORT</h2>
    <h3 style="font-size:1.1rem;font-weight:400;margin-bottom:1rem;color:#cbd5e1"><?= htmlspecialchars($org['name']) ?></h3>
    <div style="background:rgba(255,255,255,0.12);border-radius:8px;padding:0.8rem 1.5rem;display:inline-block;text-align:left">
        <div><strong style="color:#94a3b8">Framework:</strong> <span>NIST Cybersecurity Framework (CSF)</span></div>
        <div><strong style="color:#94a3b8">Audit Date:</strong> <span><?= $auditDate ?></span></div>
        <div><strong style="color:#94a3b8">Conducted by:</strong> <span><?= htmlspecialchars($auditorName) ?></span></div>
        <div><strong style="color:#94a3b8">Sector:</strong> <span><?= htmlspecialchars($org['sector']) ?></span></div>
    </div>
</div>

<!-- 1. Executive Summary -->
<div class="mb-4">
    <h4 style="color:#1e3a5f;border-bottom:2px solid #1e3a5f;padding-bottom:0.4rem">1. Executive Summary</h4>
    <p>A cybersecurity audit was conducted for <strong><?= htmlspecialchars($org['name']) ?></strong>
    (<?= htmlspecialchars($org['sector']) ?> sector, <?= number_format($org['num_employees']) ?> employees)
    in accordance with the <strong>NIST Cybersecurity Framework (CSF)</strong>.
    The audit assessed security controls across five functional areas: Identify, Protect, Detect, Respond, and Recover.</p>

    <div class="row g-3 my-3">
        <div class="col-3 text-center">
            <div style="font-size:2rem;font-weight:800;color:<?= $opinion[2] ?>"><?= $compPct ?>%</div>
            <div class="small text-muted">Overall Compliance</div>
        </div>
        <div class="col-3 text-center">
            <div style="font-size:2rem;font-weight:800;color:#1e3a5f"><?= count($assets) ?></div>
            <div class="small text-muted">Assets Assessed</div>
        </div>
        <div class="col-3 text-center">
            <div style="font-size:2rem;font-weight:800;color:#dc2626"><?= count(array_filter($findings, function($f){ return $f['status']==='Open'; })) ?></div>
            <div class="small text-muted">Open Findings</div>
        </div>
        <div class="col-3 text-center">
            <div style="font-size:1.5rem;font-weight:800;color:<?= $opinion[2] ?>"><?= $opinion[0] ?></div>
            <div class="small text-muted">Audit Opinion</div>
        </div>
    </div>

    <div style="background:<?= ['success'=>'#d1fae5','warning'=>'#fef3c7','danger'=>'#fee2e2'][$opinion[1]] ?>;border-left:4px solid <?= $opinion[2] ?>;padding:0.8rem 1rem;border-radius:4px">
        <strong>Final Audit Opinion: <?= $opinion[0] ?></strong><br>
        <?php if ($opinion[0]==='Secure'): ?>
        The organization demonstrates a strong security posture. Continue maintaining and improving controls.
        <?php elseif ($opinion[0]==='Acceptable Risk'): ?>
        The organization shows satisfactory controls but has areas requiring improvement. Priority remediation recommended within 90 days.
        <?php else: ?>
        The organization has significant security gaps requiring immediate attention. Critical and High findings must be addressed within 30 days.
        <?php endif; ?>
    </div>
</div>

<!-- 2. Scope -->
<div class="mb-4">
    <h4 style="color:#1e3a5f;border-bottom:2px solid #1e3a5f;padding-bottom:0.4rem">2. Scope of Audit</h4>
    <ul>
        <li>System Types: <strong><?= str_replace(',', ', ', $org['system_type']) ?></strong></li>
        <li>Number of Employees: <strong><?= number_format($org['num_employees']) ?></strong></li>
        <li>Business Sector: <strong><?= htmlspecialchars($org['sector']) ?></strong></li>
        <li>Exposure Level: <strong><?= $org['exposure_level'] ?></strong></li>
        <li>Total Assets Assessed: <strong><?= count($assets) ?></strong></li>
    </ul>
</div>

<!-- 3. Methodology -->
<div class="mb-4">
    <h4 style="color:#1e3a5f;border-bottom:2px solid #1e3a5f;padding-bottom:0.4rem">3. Methodology — NIST CSF</h4>
    <div class="row g-2">
        <?php
        $fnDesc = [
            'Identify'=>['#1e40af','#dbeafe','Develop organizational understanding to manage cybersecurity risk.'],
            'Protect' =>['#065f46','#d1fae5','Develop and implement appropriate safeguards.'],
            'Detect'  =>['#92400e','#fef3c7','Develop and implement activities to identify cybersecurity events.'],
            'Respond' =>['#991b1b','#fee2e2','Develop and implement activities to take action on detected incidents.'],
            'Recover' =>['#5b21b6','#ede9fe','Develop and implement plans for resilience and recovery.'],
        ];
        foreach ($fnDesc as $fn => $fd): list($c,$bg,$desc) = $fd; ?>
        <div class="col-sm-6 col-md" style="font-size:0.8rem">
            <div style="background:<?= $bg ?>;border-left:3px solid <?= $c ?>;padding:0.5rem 0.7rem;border-radius:4px">
                <strong style="color:<?= $c ?>"><?= $fn ?></strong><br><?= $desc ?>
            </div>
        </div>
        <?php endforeach; ?>
    </div>
</div>

<!-- 4. Asset List -->
<div class="mb-4">
    <h4 style="color:#1e3a5f;border-bottom:2px solid #1e3a5f;padding-bottom:0.4rem">4. Asset Inventory</h4>
    <table class="table table-bordered table-sm" style="font-size:0.82rem">
        <thead style="background:#1e3a5f;color:#fff">
            <tr><th>#</th><th>Asset Name</th><th>Type</th><th>Owner</th><th>Location</th><th>C</th><th>I</th><th>A</th><th>Criticality</th></tr>
        </thead>
        <tbody>
        <?php if (empty($assets)): ?>
        <tr><td colspan="9" class="text-center text-muted">No assets recorded.</td></tr>
        <?php else: ?>
        <?php foreach ($assets as $i => $a): ?>
        <tr>
            <td><?= $i+1 ?></td>
            <td><?= htmlspecialchars($a['asset_name']) ?></td>
            <td><?= $a['asset_type'] ?></td>
            <td><?= htmlspecialchars($a['owner']) ?></td>
            <td><?= htmlspecialchars($a['location']) ?></td>
            <td><?= $a['cia_confidentiality'][0] ?></td>
            <td><?= $a['cia_integrity'][0] ?></td>
            <td><?= $a['cia_availability'][0] ?></td>
            <td><strong><?= $a['criticality_score'] ?>%</strong></td>
        </tr>
        <?php endforeach; endif; ?>
        </tbody>
    </table>
</div>

<!-- 5. Risk Assessment -->
<div class="mb-4">
    <h4 style="color:#1e3a5f;border-bottom:2px solid #1e3a5f;padding-bottom:0.4rem">5. Risk Assessment Results</h4>
    <div class="row g-3 mb-3">
        <?php foreach (['Low'=>'#16a34a','Medium'=>'#d97706','High'=>'#dc2626','Critical'=>'#7c3aed'] as $lv => $clr): ?>
        <div class="col-3 text-center">
            <div style="font-size:1.8rem;font-weight:800;color:<?= $clr ?>"><?= $riskDist[$lv] ?></div>
            <div style="font-size:0.78rem;color:#666"><?= $lv ?> Risk</div>
        </div>
        <?php endforeach; ?>
    </div>
    <?php if (!empty($risks)): ?>
    <table class="table table-bordered table-sm" style="font-size:0.82rem">
        <thead style="background:#1e3a5f;color:#fff">
            <tr><th>Asset</th><th>Vulnerability</th><th>Likelihood</th><th>Impact</th><th>Score</th><th>Risk Level</th></tr>
        </thead>
        <tbody>
        <?php foreach (array_slice($risks, 0, 15) as $r):
            $rcMap = ['Low'=>'success','Medium'=>'warning','High'=>'danger','Critical'=>'dark'];
            $rc = isset($rcMap[$r['risk_level']]) ? $rcMap[$r['risk_level']] : 'secondary';
        ?>
        <tr>
            <td><?= htmlspecialchars($r['asset_name']) ?></td>
            <td><?= htmlspecialchars($r['vuln_name']) ?></td>
            <td><?= $r['likelihood'] ?></td>
            <td><?= $r['impact'] ?></td>
            <td class="fw-bold"><?= $r['risk_score'] ?></td>
            <td><span class="badge bg-<?= $rc ?>"><?= $r['risk_level'] ?></span></td>
        </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
    <?php else: ?><p class="text-muted">No risk data recorded.</p><?php endif; ?>
</div>

<!-- 6. Compliance -->
<div class="mb-4">
    <h4 style="color:#1e3a5f;border-bottom:2px solid #1e3a5f;padding-bottom:0.4rem">6. Compliance Results</h4>
    <table class="table table-bordered table-sm" style="font-size:0.82rem">
        <thead style="background:#1e3a5f;color:#fff">
            <tr><th>NIST CSF Function</th><th>Total Controls</th><th>Compliant</th><th>Compliance %</th><th>Status</th></tr>
        </thead>
        <tbody>
        <?php foreach ($fnData as $fn => $fd):
            $pct    = $fd['pct'];
            $status = $pct >= 80 ? 'Good' : ($pct >= 60 ? 'Needs Improvement' : 'Poor');
            $sc2    = $pct >= 80 ? 'success' : ($pct >= 60 ? 'warning' : 'danger');
            $barClr = $pct >= 80 ? '#16a34a' : ($pct >= 60 ? '#d97706' : '#dc2626');
        ?>
        <tr>
            <td><strong><?= $fn ?></strong></td>
            <td><?= $fd['total'] ?></td>
            <td><?= $fd['compliant'] ?></td>
            <td>
                <div style="display:flex;align-items:center;gap:6px">
                    <div style="width:80px;height:8px;background:#e2e8f0;border-radius:4px">
                        <div style="width:<?= $pct ?>%;height:8px;background:<?= $barClr ?>;border-radius:4px"></div>
                    </div>
                    <strong><?= $pct ?>%</strong>
                </div>
            </td>
            <td><span class="badge bg-<?= $sc2 ?>"><?= $status ?></span></td>
        </tr>
        <?php endforeach; ?>
        <tr style="background:#f8fafc;font-weight:bold">
            <td>OVERALL</td>
            <td><?= $compRow['t'] ?></td>
            <td><?= $compRow['c'] ?></td>
            <td><strong><?= $compPct ?>%</strong></td>
            <td><span class="badge bg-<?= $opinion[1] ?>"><?= $opinion[0] ?></span></td>
        </tr>
        </tbody>
    </table>
</div>

<!-- 7. Findings -->
<div class="mb-4">
    <h4 style="color:#1e3a5f;border-bottom:2px solid #1e3a5f;padding-bottom:0.4rem">7. Audit Findings</h4>
    <?php if (empty($findings)): ?>
    <p class="text-muted">No audit findings recorded.</p>
    <?php else: ?>
    <?php foreach ($findings as $i => $f):
        $scMap2 = ['Low'=>['#16a34a','#d1fae5'],'Medium'=>['#d97706','#fef3c7'],'High'=>['#dc2626','#fee2e2'],'Critical'=>['#7c3aed','#ede9fe']];
        $sc3 = isset($scMap2[$f['severity']]) ? $scMap2[$f['severity']] : ['#666','#f8fafc'];
    ?>
    <div style="border:1px solid #e2e8f0;border-left:4px solid <?= $sc3[0] ?>;border-radius:4px;padding:0.75rem;margin-bottom:0.75rem;background:<?= $sc3[1] ?>">
        <div class="d-flex justify-content-between align-items-start">
            <strong style="font-size:0.9rem">Finding <?= $i+1 ?>: <?= htmlspecialchars($f['issue']) ?></strong>
            <span class="badge" style="background:<?= $sc3[0] ?>"><?= $f['severity'] ?></span>
        </div>
        <?php if (!empty($f['asset_name'])): ?>
        <div style="font-size:0.78rem;color:#666;margin-top:0.2rem">Affected Asset: <?= htmlspecialchars($f['asset_name']) ?></div>
        <?php endif; ?>
        <div style="font-size:0.83rem;margin-top:0.4rem"><strong>Risk:</strong> <?= htmlspecialchars($f['risk_description']) ?></div>
        <div style="font-size:0.83rem;margin-top:0.2rem"><strong>Recommendation:</strong> <?= htmlspecialchars($f['recommendation']) ?></div>
        <div style="font-size:0.78rem;margin-top:0.2rem;color:#666"><strong>Status:</strong> <?= $f['status'] ?></div>
    </div>
    <?php endforeach; endif; ?>
</div>

<!-- 8. AI Recommendations -->
<div class="mb-4">
    <h4 style="color:#1e3a5f;border-bottom:2px solid #1e3a5f;padding-bottom:0.4rem">8. AI Recommendations</h4>
    <div style="background:#f0f7ff;border:1px solid #bfdbfe;border-radius:8px;padding:1rem">
        <div style="font-weight:600;margin-bottom:0.5rem;color:#1e40af">🤖 AI-Assisted Security Recommendations</div>
        <?php if ($compPct < 60): ?>
        <p class="mb-2"><strong>Priority Actions Required (Score: <?= $compPct ?>%):</strong></p>
        <ol style="font-size:0.88rem;margin-bottom:0">
            <li>Enable audit logging on ALL systems immediately</li>
            <li>Enforce MFA for all admin and privileged accounts</li>
            <li>Implement account lockout after 5 failed login attempts</li>
            <li>Install TLS/HTTPS on all web-facing applications</li>
            <li>Document and distribute an Incident Response procedure</li>
            <li>Schedule security awareness training for all staff</li>
            <li>Apply all critical patches within 30 days</li>
        </ol>
        <?php elseif ($compPct < 80): ?>
        <p class="mb-2"><strong>Improvement Needed (Score: <?= $compPct ?>%):</strong></p>
        <ol style="font-size:0.88rem;margin-bottom:0">
            <li>Address all High and Critical findings as priority</li>
            <li>Improve the lowest-performing NIST CSF function areas</li>
            <li>Test backup and recovery procedures</li>
            <li>Implement network segmentation</li>
            <li>Establish a vulnerability management calendar</li>
        </ol>
        <?php else: ?>
        <p class="mb-2"><strong>Maintain Excellence (Score: <?= $compPct ?>%):</strong></p>
        <ol style="font-size:0.88rem;margin-bottom:0">
            <li>Continue regular audits (recommended: semi-annual)</li>
            <li>Consider pursuing formal ISO 27001 certification</li>
            <li>Conduct annual penetration testing</li>
            <li>Expand security monitoring with SIEM tools</li>
        </ol>
        <?php endif; ?>
    </div>
</div>

<!-- 9. Final Opinion -->
<div class="mb-2">
    <h4 style="color:#1e3a5f;border-bottom:2px solid #1e3a5f;padding-bottom:0.4rem">9. Final Audit Opinion</h4>
    <div style="background:<?= ['success'=>'#d1fae5','warning'=>'#fef3c7','danger'=>'#fee2e2'][$opinion[1]] ?>;border:2px solid <?= $opinion[2] ?>;border-radius:8px;padding:1.2rem;text-align:center">
        <div style="font-size:2rem;margin-bottom:0.3rem"><?= $opinion[0]==='Secure' ? '✅' : ($opinion[0]==='Acceptable Risk' ? '⚠️' : '🚨') ?></div>
        <div style="font-size:1.4rem;font-weight:800;color:<?= $opinion[2] ?>"><?= $opinion[0] ?></div>
        <div style="font-size:0.9rem;color:#666;margin-top:0.3rem">Overall Compliance: <?= $compPct ?>% | Date: <?= $auditDate ?></div>
    </div>
    <div class="mt-3 small text-muted">
        <strong>Auditor:</strong> <?= htmlspecialchars($auditorName) ?> &nbsp;|&nbsp;
        <strong>Platform:</strong> SRM Audit Platform — NIST CSF Framework &nbsp;|&nbsp;
        <strong>Generated:</strong> <?= date('d F Y, H:i') ?>
    </div>
</div>

<?php if ($printMode): ?>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
</body></html>
<?php else: ?>
</div></div><!-- end card -->
<?php require_once __DIR__ . '/../includes/footer.php'; ?>
<?php endif; ?>

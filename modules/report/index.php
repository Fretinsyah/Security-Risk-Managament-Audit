<?php
require_once __DIR__ . '/../../includes/functions.php';
requireLogin();
$db = getDB();
$user = currentUser();
$pageTitle = 'Generate Report';

$orgsQuery = ($user['role'] === 'auditee')
    ? $db->prepare("SELECT * FROM organizations WHERE user_id = ? ORDER BY name")
    : $db->query("SELECT o.*, u.name as owner_name FROM organizations o JOIN users u ON o.user_id = u.id ORDER BY o.name");
if ($user['role'] === 'auditee') $orgsQuery->execute([$user['id']]);
$orgs = $orgsQuery->fetchAll();
$selectedOrg = (int)($_GET['org_id'] ?? ($orgs[0]['id'] ?? 0));

$reportData = null;
if ($selectedOrg) {
    // Org info
    $org = $db->prepare("SELECT o.*, u.name as owner_name FROM organizations o JOIN users u ON o.user_id = u.id WHERE o.id = ?");
    $org->execute([$selectedOrg]);
    $org = $org->fetch();

    // Assets
    $assets = $db->prepare("SELECT * FROM assets WHERE org_id = ? ORDER BY criticality_score DESC");
    $assets->execute([$selectedOrg]);
    $assets = $assets->fetchAll();

    // Risk data
    $risks = $db->prepare("
        SELECT av.*, a.name as asset_name, v.name as vuln_name, v.category
        FROM asset_vulnerabilities av
        JOIN assets a ON av.asset_id = a.id
        JOIN vulnerabilities v ON av.vuln_id = v.id
        WHERE a.org_id = ?
        ORDER BY av.risk_score DESC
    ");
    $risks->execute([$selectedOrg]);
    $risks = $risks->fetchAll();

    // Compliance
    $auditResults = $db->prepare("
        SELECT ar.*, ac.control_name, ac.nist_function, ac.control_id as ctrl_code
        FROM audit_results ar
        JOIN audit_controls ac ON ar.control_id = ac.id
        WHERE ar.org_id = ?
        ORDER BY ac.nist_function, ac.control_id
    ");
    $auditResults->execute([$selectedOrg]);
    $auditResults = $auditResults->fetchAll();

    $totalCtrl = count(array_filter($auditResults, fn($r) => $r['status'] !== 'Not Applicable'));
    $compliant  = count(array_filter($auditResults, fn($r) => $r['status'] === 'Compliant'));
    $compPct    = $totalCtrl > 0 ? round($compliant/$totalCtrl*100, 1) : 0;

    // Findings
    $findings = $db->prepare("
        SELECT f.*, a.name as asset_name, ac.control_name
        FROM audit_findings f
        LEFT JOIN assets a ON f.asset_id = a.id
        LEFT JOIN audit_controls ac ON f.control_id = ac.id
        WHERE f.org_id = ?
        ORDER BY FIELD(f.severity,'Critical','High','Medium','Low')
    ");
    $findings->execute([$selectedOrg]);
    $findings = $findings->fetchAll();

    // Evidence count
    $evidCount = $db->prepare("SELECT COUNT(*) FROM evidence WHERE org_id = ?");
    $evidCount->execute([$selectedOrg]);
    $evidCount = $evidCount->fetchColumn();

    // Final opinion
    $openCritical = count(array_filter($findings, fn($f) => $f['severity'] === 'Critical' && $f['status'] === 'Open'));
    $openHigh     = count(array_filter($findings, fn($f) => $f['severity'] === 'High' && $f['status'] === 'Open'));
    if ($compPct >= 85 && $openCritical === 0 && $openHigh <= 2) {
        $opinion = ['label' => 'Secure', 'color' => 'success', 'icon' => 'fa-check-circle', 'desc' => 'The organization demonstrates adequate cybersecurity posture aligned with NIST CSF requirements.'];
    } elseif ($compPct >= 60 && $openCritical === 0) {
        $opinion = ['label' => 'Acceptable Risk', 'color' => 'warning', 'icon' => 'fa-exclamation-circle', 'desc' => 'The organization has adequate controls but requires improvements in identified areas within 90 days.'];
    } else {
        $opinion = ['label' => 'Needs Immediate Action', 'color' => 'danger', 'icon' => 'fa-times-circle', 'desc' => 'Critical security deficiencies identified. Immediate remediation required before the system is considered adequately secured.'];
    }

    $reportData = compact('org','assets','risks','auditResults','totalCtrl','compliant','compPct','findings','evidCount','opinion');
}
?>
<?php include __DIR__ . '/../../includes/header.php'; ?>

<div class="page-header">
    <div>
        <h1><i class="fas fa-file-alt me-2 text-success"></i>Security Audit Report</h1>
        <p class="text-muted mb-0 small">NIST CSF Framework — Auto-Generated Report</p>
    </div>
    <?php if ($reportData): ?>
    <button class="btn btn-success btn-sm" onclick="window.print()">
        <i class="fas fa-print me-1"></i>Print / Save PDF
    </button>
    <?php endif; ?>
</div>

<!-- Org Selector -->
<div class="card mb-4 no-print">
    <div class="card-body">
        <form method="GET" class="row g-2">
            <div class="col-md-5">
                <select name="org_id" class="form-select" onchange="this.form.submit()">
                    <option value="">-- Select Organization --</option>
                    <?php foreach ($orgs as $o): ?>
                    <option value="<?= $o['id'] ?>" <?= $o['id'] == $selectedOrg ? 'selected':'' ?>><?= e($o['name']) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
        </form>
    </div>
</div>

<?php if (!$reportData): ?>
<div class="alert alert-info"><i class="fas fa-info-circle me-2"></i>Select an organization to generate the security audit report.</div>
<?php else:
extract($reportData); ?>

<!-- REPORT DOCUMENT -->
<div id="auditReport" class="bg-white rounded shadow p-5" style="max-width:900px;margin:0 auto;font-family:'Times New Roman',serif;line-height:1.6">

    <!-- Cover Page -->
    <div class="text-center mb-5 pb-4 border-bottom">
        <div style="font-size:3rem;color:#0d6efd;margin-bottom:10px"><i class="fas fa-shield-halved"></i></div>
        <h2 class="fw-bold" style="font-size:1.8rem;color:#1a1a2e">SECURITY AUDIT REPORT</h2>
        <h3 style="color:#4a5568;font-size:1.2rem"><?= e($org['name']) ?></h3>
        <p class="text-muted">NIST Cybersecurity Framework v1.1</p>
        <div class="d-flex justify-content-center gap-4 mt-3">
            <div class="text-center">
                <div class="small text-muted">Audit Date</div>
                <div class="fw-bold"><?= date('d F Y') ?></div>
            </div>
            <div class="text-center">
                <div class="small text-muted">Auditor</div>
                <div class="fw-bold"><?= e($user['name']) ?></div>
            </div>
            <div class="text-center">
                <div class="small text-muted">Classification</div>
                <div class="fw-bold text-danger">CONFIDENTIAL</div>
            </div>
        </div>
    </div>

    <!-- 1. Executive Summary -->
    <div class="mb-5">
        <h4 class="fw-bold border-bottom pb-2" style="color:#1a1a2e">1. Executive Summary</h4>
        <p>
            This security audit report presents the findings of a cybersecurity assessment conducted for 
            <strong><?= e($org['name']) ?></strong> (<?= e($org['sector']) ?> sector) using the 
            <strong>NIST Cybersecurity Framework (CSF)</strong>. The assessment covered <?= count($assets) ?> assets, 
            identified <?= count($risks) ?> vulnerabilities, evaluated <?= count($auditResults) ?> security controls, 
            and generated <?= count($findings) ?> audit findings.
        </p>
        <div class="row g-3 my-3">
            <div class="col-3 text-center">
                <div class="border rounded p-2">
                    <div class="fw-bold fs-4"><?= count($assets) ?></div>
                    <div class="small text-muted">Assets</div>
                </div>
            </div>
            <div class="col-3 text-center">
                <div class="border rounded p-2">
                    <div class="fw-bold fs-4"><?= count($risks) ?></div>
                    <div class="small text-muted">Vulnerabilities</div>
                </div>
            </div>
            <div class="col-3 text-center">
                <div class="border rounded p-2">
                    <div class="fw-bold fs-4"><?= $compPct ?>%</div>
                    <div class="small text-muted">Compliance</div>
                </div>
            </div>
            <div class="col-3 text-center">
                <div class="border rounded p-2">
                    <div class="fw-bold fs-4"><?= count($findings) ?></div>
                    <div class="small text-muted">Findings</div>
                </div>
            </div>
        </div>
        <div class="alert alert-<?= $opinion['color'] ?> d-flex align-items-center gap-3">
            <i class="fas <?= $opinion['icon'] ?> fa-2x"></i>
            <div>
                <strong>Final Audit Opinion: <?= $opinion['label'] ?></strong><br>
                <?= $opinion['desc'] ?>
            </div>
        </div>
    </div>

    <!-- 2. Scope -->
    <div class="mb-5">
        <h4 class="fw-bold border-bottom pb-2" style="color:#1a1a2e">2. Scope of Audit</h4>
        <table class="table table-bordered table-sm">
            <tr><th style="width:200px">Organization</th><td><?= e($org['name']) ?></td></tr>
            <tr><th>Business Sector</th><td><?= e($org['sector']) ?></td></tr>
            <tr><th>Number of Employees</th><td><?= number_format($org['employees']) ?></td></tr>
            <tr><th>System Types</th><td><?= implode(', ', array_map('ucfirst', explode(',', $org['system_type']))) ?></td></tr>
            <tr><th>Exposure Level</th><td><span class="badge bg-<?= ['Low'=>'success','Medium'=>'warning','High'=>'danger','Critical'=>'dark'][$org['exposure_level']] ?>"><?= $org['exposure_level'] ?></span></td></tr>
            <tr><th>Audit Date</th><td><?= date('d F Y') ?></td></tr>
            <tr><th>Conducted by</th><td><?= e($user['name']) ?></td></tr>
            <tr><th>Framework</th><td>NIST Cybersecurity Framework (CSF) v1.1</td></tr>
            <tr><th>Evidence Collected</th><td><?= $evidCount ?> files</td></tr>
        </table>
    </div>

    <!-- 3. Methodology -->
    <div class="mb-5">
        <h4 class="fw-bold border-bottom pb-2" style="color:#1a1a2e">3. Methodology</h4>
        <p>This audit followed the <strong>NIST Cybersecurity Framework (CSF)</strong> methodology, organized around five core functions:</p>
        <table class="table table-bordered table-sm">
            <thead class="table-dark"><tr><th>Function</th><th>Description</th><th>Controls</th></tr></thead>
            <tbody>
                <?php
                $functions = ['Identify','Protect','Detect','Respond','Recover'];
                $fnDesc = [
                    'Identify' => 'Asset management, risk assessment, governance',
                    'Protect'  => 'Access control, data security, staff training',
                    'Detect'   => 'Monitoring, anomaly detection, log review',
                    'Respond'  => 'Incident response, communication, mitigation',
                    'Recover'  => 'Recovery planning, improvements, communications',
                ];
                foreach ($functions as $fn):
                    $count = count(array_filter($auditResults, fn($r) => $r['nist_function'] === $fn));
                ?>
                <tr>
                    <td><strong><?= $fn ?></strong></td>
                    <td><?= $fnDesc[$fn] ?></td>
                    <td><?= $count ?></td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
        <p>Risk scoring used the formula: <strong>Risk Score = Likelihood × Impact</strong>, with scores ranging from 1 (Low) to 9 (Critical).</p>
    </div>

    <!-- 4. Asset List -->
    <div class="mb-5">
        <h4 class="fw-bold border-bottom pb-2" style="color:#1a1a2e">4. Asset Inventory</h4>
        <?php if (empty($assets)): ?>
        <p class="text-muted">No assets registered.</p>
        <?php else: ?>
        <table class="table table-bordered table-sm table-striped">
            <thead class="table-dark"><tr><th>Asset Name</th><th>Owner</th><th>Location</th><th>Type</th><th>C</th><th>I</th><th>A</th><th>Score</th></tr></thead>
            <tbody>
            <?php foreach ($assets as $a): ?>
            <tr>
                <td><?= e($a['name']) ?></td>
                <td><?= e($a['owner']) ?></td>
                <td><?= e($a['location']) ?></td>
                <td><?= $a['type'] ?></td>
                <td><?= $a['cia_confidentiality'] ?></td>
                <td><?= $a['cia_integrity'] ?></td>
                <td><?= $a['cia_availability'] ?></td>
                <td><strong><?= $a['criticality_score'] ?></strong></td>
            </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
        <?php endif; ?>
    </div>

    <!-- 5. Risk Assessment -->
    <div class="mb-5">
        <h4 class="fw-bold border-bottom pb-2" style="color:#1a1a2e">5. Risk Assessment Results</h4>
        <?php
        $riskCounts = ['Critical'=>0,'High'=>0,'Medium'=>0,'Low'=>0];
        foreach ($risks as $r) $riskCounts[$r['risk_level']]++;
        ?>
        <div class="row g-2 mb-3">
            <?php foreach ($riskCounts as $level => $cnt): $c=['Critical'=>'dark','High'=>'danger','Medium'=>'warning','Low'=>'success'][$level]; ?>
            <div class="col-3 text-center"><div class="border rounded p-2"><div class="fw-bold fs-5 text-<?= $c ?>"><?= $cnt ?></div><div class="small"><?= $level ?></div></div></div>
            <?php endforeach; ?>
        </div>
        <?php if (!empty($risks)): ?>
        <table class="table table-bordered table-sm" style="font-size:12px">
            <thead class="table-dark"><tr><th>#</th><th>Asset</th><th>Vulnerability</th><th>Likelihood</th><th>Impact</th><th>Score</th><th>Level</th></tr></thead>
            <tbody>
            <?php foreach (array_slice($risks, 0, 15) as $i => $r):
                $rl = riskLevel($r['risk_score']);
            ?>
            <tr>
                <td><?= $i+1 ?></td>
                <td><?= e($r['asset_name']) ?></td>
                <td><?= e($r['vuln_name']) ?></td>
                <td><?= $r['likelihood'] ?></td>
                <td><?= $r['impact'] ?></td>
                <td class="text-center fw-bold"><?= $r['risk_score'] ?></td>
                <td><span class="badge <?= $rl['badge'] ?>"><?= $rl['level'] ?></span></td>
            </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
        <?php if (count($risks) > 15): ?>
        <p class="small text-muted">* Showing top 15 of <?= count($risks) ?> total risks.</p>
        <?php endif; ?>
        <?php endif; ?>
    </div>

    <!-- 6. Compliance Result -->
    <div class="mb-5">
        <h4 class="fw-bold border-bottom pb-2" style="color:#1a1a2e">6. Compliance Results</h4>
        <div class="alert alert-<?= $compPct >= 85 ? 'success' : ($compPct >= 60 ? 'warning' : 'danger') ?>">
            <strong>Overall Compliance: <?= $compPct ?>%</strong> (<?= $compliant ?>/<?= $totalCtrl ?> controls compliant)
        </div>
        <?php if (!empty($auditResults)):
            $grouped = [];
            foreach ($auditResults as $r) $grouped[$r['nist_function']][] = $r;
        ?>
        <?php foreach ($grouped as $fn => $controls):
            $fnComp = count(array_filter($controls, fn($r) => $r['status'] === 'Compliant'));
            $fnTotal = count(array_filter($controls, fn($r) => $r['status'] !== 'Not Applicable'));
            $fnPct = $fnTotal > 0 ? round($fnComp/$fnTotal*100) : 0;
        ?>
        <div class="mb-2">
            <strong><?= $fn ?></strong> — <?= $fnPct ?>% (<?= $fnComp ?>/<?= $fnTotal ?>)
            <div class="progress" style="height:8px">
                <div class="progress-bar bg-<?= $fnPct >= 70 ? 'success' : ($fnPct >= 40 ? 'warning':'danger') ?>" style="width:<?= $fnPct ?>%"></div>
            </div>
        </div>
        <?php endforeach; ?>
        <?php endif; ?>
    </div>

    <!-- 7. Audit Findings -->
    <div class="mb-5">
        <h4 class="fw-bold border-bottom pb-2" style="color:#1a1a2e">7. Audit Findings</h4>
        <?php if (empty($findings)): ?>
        <p class="text-muted">No findings recorded.</p>
        <?php else: ?>
        <?php foreach ($findings as $i => $f):
            $sev = $f['severity'];
            $borderColors = ['Critical'=>'#1a1a2e','High'=>'#dc3545','Medium'=>'#ffc107','Low'=>'#198754'];
            $bc = $borderColors[$sev] ?? '#6c757d';
        ?>
        <div class="p-3 mb-3 border rounded" style="border-left:5px solid <?= $bc ?> !important">
            <div class="d-flex justify-content-between">
                <strong>Finding #<?= $i+1 ?>: <?= e(substr($f['issue'],0,80)) ?>...</strong>
                <span class="badge bg-<?= ['Critical'=>'dark','High'=>'danger','Medium'=>'warning','Low'=>'success'][$sev] ?>"><?= $sev ?></span>
            </div>
            <p class="small mb-1 mt-1"><b>Issue:</b> <?= e($f['issue']) ?></p>
            <p class="small mb-1"><b>Risk:</b> <?= e($f['risk_description']) ?></p>
            <p class="small mb-1"><b>Recommendation:</b> <?= e($f['recommendation']) ?></p>
            <p class="small mb-0 text-muted">Status: <?= $f['status'] ?> <?= $f['asset_name'] ? '| Asset: '.$f['asset_name'] : '' ?></p>
        </div>
        <?php endforeach; ?>
        <?php endif; ?>
    </div>

    <!-- 8. AI Recommendations -->
    <div class="mb-5">
        <h4 class="fw-bold border-bottom pb-2" style="color:#1a1a2e">8. AI-Generated Recommendations</h4>
        <?php $criticalHigh = array_filter($findings, fn($f) => in_array($f['severity'],['Critical','High']) && $f['status'] === 'Open'); ?>
        <?php if (empty($criticalHigh)): ?>
        <p>No critical or high severity open findings. Continue monitoring and maintain current security controls.</p>
        <?php else: ?>
        <p>The following immediate actions are recommended based on AI analysis of audit findings:</p>
        <ol>
            <?php $i=1; foreach ($criticalHigh as $f): ?>
            <li class="mb-2">
                <strong>[<?= $f['severity'] ?>]</strong> <?= e($f['recommendation']) ?>
                <?php if ($f['asset_name']): ?><em>(Asset: <?= e($f['asset_name']) ?>)</em><?php endif; ?>
            </li>
            <?php if ($i++ >= 10) break; ?>
            <?php endforeach; ?>
        </ol>
        <?php endif; ?>
        <div class="bg-light border rounded p-3 mt-3">
            <strong>General Security Roadmap (AI-Generated):</strong>
            <ol class="mb-0 mt-2 small">
                <li>Address all Critical findings within <strong>7 days</strong></li>
                <li>Address all High findings within <strong>30 days</strong></li>
                <li>Address Medium findings within <strong>90 days</strong></li>
                <li>Implement regular security training for all staff</li>
                <li>Schedule quarterly security assessments</li>
                <li>Establish a Security Operations Center (SOC) or MSSP engagement</li>
                <li>Develop and test an Incident Response Plan</li>
            </ol>
        </div>
    </div>

    <!-- 9. Final Opinion -->
    <div class="mb-5">
        <h4 class="fw-bold border-bottom pb-2" style="color:#1a1a2e">9. Final Audit Opinion</h4>
        <div class="p-4 border rounded text-center border-<?= $opinion['color'] ?>">
            <i class="fas <?= $opinion['icon'] ?> fa-3x text-<?= $opinion['color'] ?> mb-3"></i>
            <h3 class="fw-bold text-<?= $opinion['color'] ?>"><?= $opinion['label'] ?></h3>
            <p class="mb-0"><?= $opinion['desc'] ?></p>
        </div>
    </div>

    <!-- Signature -->
    <div class="mt-5 pt-4 border-top">
        <div class="row">
            <div class="col-6 text-center">
                <div class="border-top mt-5 pt-2">
                    <strong><?= e($user['name']) ?></strong><br>
                    <small>Auditor</small>
                </div>
            </div>
            <div class="col-6 text-center">
                <div class="border-top mt-5 pt-2">
                    <strong><?= e($org['owner_name'] ?? '________________') ?></strong><br>
                    <small>Organization Representative</small>
                </div>
            </div>
        </div>
        <p class="text-center text-muted small mt-4">
            Report generated on <?= date('d F Y H:i') ?> by <?= APP_NAME ?> v<?= APP_VERSION ?>
        </p>
    </div>
</div>

<?php endif; ?>

<style>
@media print {
    .no-print, nav.navbar, nav.sidebar, .page-header button, .sidebar { display: none !important; }
    main { padding: 0 !important; background: white !important; }
    #auditReport { box-shadow: none !important; margin: 0 !important; }
    .d-flex { display: block !important; }
}
</style>

<?php include __DIR__ . '/../../includes/footer.php'; ?>

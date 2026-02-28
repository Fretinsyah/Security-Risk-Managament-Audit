<?php
require_once __DIR__ . '/../../includes/functions.php';
requireLogin();
$db = getDB();
$user = currentUser();
$pageTitle = 'Compliance Score';

$orgsQuery = ($user['role'] === 'auditee')
    ? $db->prepare("SELECT * FROM organizations WHERE user_id = ? ORDER BY name")
    : $db->query("SELECT o.*, u.name as owner_name FROM organizations o JOIN users u ON o.user_id = u.id ORDER BY o.name");
if ($user['role'] === 'auditee') $orgsQuery->execute([$user['id']]);
$orgs = $orgsQuery->fetchAll();
$selectedOrg = (int)($_GET['org_id'] ?? ($orgs[0]['id'] ?? 0));

// Calculate compliance per function
$complianceData = [];
if ($selectedOrg) {
    $functions = ['Identify','Protect','Detect','Respond','Recover'];
    foreach ($functions as $fn) {
        $stmt = $db->prepare("
            SELECT ar.status
            FROM audit_results ar
            JOIN audit_controls ac ON ar.control_id = ac.id
            WHERE ar.org_id = ? AND ac.nist_function = ?
        ");
        $stmt->execute([$selectedOrg, $fn]);
        $rows = $stmt->fetchAll();
        $total   = count(array_filter($rows, fn($r) => $r['status'] !== 'Not Applicable'));
        $comp    = count(array_filter($rows, fn($r) => $r['status'] === 'Compliant'));
        $partial = count(array_filter($rows, fn($r) => $r['status'] === 'Partially Compliant'));
        $nonComp = count(array_filter($rows, fn($r) => $r['status'] === 'Non-Compliant'));
        $pct     = $total > 0 ? round($comp/$total*100,1) : 0;
        $complianceData[$fn] = ['total'=>$total,'comp'=>$comp,'partial'=>$partial,'nonComp'=>$nonComp,'pct'=>$pct];
    }

    // Overall
    $total   = array_sum(array_column($complianceData, 'total'));
    $comp    = array_sum(array_column($complianceData, 'comp'));
    $partial = array_sum(array_column($complianceData, 'partial'));
    $nonComp = array_sum(array_column($complianceData, 'nonComp'));
    $overallPct = $total > 0 ? round($comp/$total*100,1) : 0;
}

$overallStatus = $overallPct >= 85 ? ['label'=>'Compliant','color'=>'success','icon'=>'fa-check-circle']
    : ($overallPct >= 60 ? ['label'=>'Needs Improvement','color'=>'warning','icon'=>'fa-exclamation-circle']
    : ['label'=>'Non-Compliant','color'=>'danger','icon'=>'fa-times-circle']);
?>
<?php include __DIR__ . '/../../includes/header.php'; ?>

<div class="page-header">
    <div>
        <h1><i class="fas fa-percent me-2 text-success"></i>Compliance Score</h1>
        <p class="text-muted mb-0 small">Compliance % = (Compliant ÷ Total Controls) × 100</p>
    </div>
</div>

<!-- Org Selector -->
<div class="card mb-4">
    <div class="card-body">
        <form method="GET" class="row g-2">
            <div class="col-md-5">
                <label class="form-label fw-semibold mb-1">Organization</label>
                <select name="org_id" class="form-select" onchange="this.form.submit()">
                    <?php foreach ($orgs as $o): ?>
                    <option value="<?= $o['id'] ?>" <?= $o['id'] == $selectedOrg ? 'selected':'' ?>><?= e($o['name']) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
        </form>
    </div>
</div>

<?php if ($selectedOrg && !empty($complianceData)): ?>

<!-- Overall Score Banner -->
<div class="card mb-4 border-<?= $overallStatus['color'] ?>">
    <div class="card-body">
        <div class="row align-items-center">
            <div class="col-md-3 text-center">
                <div class="compliance-circle border-<?= $overallStatus['color'] ?>" style="color:<?= $overallStatus['color'] === 'success' ? '#198754' : ($overallStatus['color'] === 'warning' ? '#fd7e14' : '#dc3545') ?>">
                    <?= $overallPct ?>%
                </div>
            </div>
            <div class="col-md-5">
                <h3 class="fw-bold text-<?= $overallStatus['color'] ?>">
                    <i class="fas <?= $overallStatus['icon'] ?> me-2"></i>
                    <?= $overallStatus['label'] ?>
                </h3>
                <p class="text-muted mb-1">Overall NIST CSF Compliance</p>
                <div class="progress" style="height:12px">
                    <div class="progress-bar bg-<?= $overallStatus['color'] ?> progress-bar-striped" style="width:<?= $overallPct ?>%"></div>
                </div>
                <small class="text-muted"><?= $comp ?> of <?= $total ?> controls compliant</small>
            </div>
            <div class="col-md-4">
                <div class="row text-center g-2">
                    <div class="col-4">
                        <div class="fw-bold text-success fs-4"><?= $comp ?></div>
                        <div class="small text-muted">Compliant</div>
                    </div>
                    <div class="col-4">
                        <div class="fw-bold text-warning fs-4"><?= $partial ?></div>
                        <div class="small text-muted">Partial</div>
                    </div>
                    <div class="col-4">
                        <div class="fw-bold text-danger fs-4"><?= $nonComp ?></div>
                        <div class="small text-muted">Non-Comp.</div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Per Function Breakdown -->
<div class="row g-3 mb-4">
<?php
$fnColors = ['Identify'=>'primary','Protect'=>'success','Detect'=>'warning','Respond'=>'danger','Recover'=>'purple'];
foreach ($complianceData as $fn => $data):
    $c = $fnColors[$fn] ?? 'secondary';
    $statusLabel = $data['pct'] >= 85 ? 'Compliant' : ($data['pct'] >= 60 ? 'Needs Improvement' : 'Non-Compliant');
    $statusColor = $data['pct'] >= 85 ? 'success' : ($data['pct'] >= 60 ? 'warning' : 'danger');
?>
<div class="col-md-4 col-lg-2_4" style="flex:0 0 auto;width:20%">
    <div class="card h-100">
        <div class="card-header text-center py-2" style="background:<?= $c === 'purple' ? '#6f42c1' : '' ?>" class="bg-<?= $c === 'purple' ? '' : $c ?>">
            <span class="fw-bold small text-<?= $c === 'warning' ? 'dark' : 'white' ?>" style="<?= $c === 'purple' ? 'color:white' : '' ?>"><?= $fn ?></span>
        </div>
        <div class="card-body text-center py-3">
            <div class="fs-2 fw-bold text-<?= $statusColor ?>"><?= $data['pct'] ?>%</div>
            <div class="progress my-2" style="height:6px">
                <div class="progress-bar bg-<?= $statusColor ?>" style="width:<?= $data['pct'] ?>%"></div>
            </div>
            <div class="badge bg-<?= $statusColor ?> mb-2" style="font-size:10px"><?= $statusLabel ?></div>
            <div class="small text-muted"><?= $data['comp'] ?>/<?= $data['total'] ?> controls</div>
        </div>
    </div>
</div>
<?php endforeach; ?>
</div>

<!-- Chart -->
<div class="card mb-4">
    <div class="card-header bg-white fw-bold">Compliance Radar Chart</div>
    <div class="card-body d-flex justify-content-center">
        <canvas id="radarChart" style="max-width:400px;max-height:400px"></canvas>
    </div>
</div>

<!-- Improvement Tips -->
<div class="card">
    <div class="card-header bg-white fw-bold"><i class="fas fa-lightbulb me-2 text-warning"></i>Improvement Recommendations</div>
    <div class="card-body">
        <?php foreach ($complianceData as $fn => $data): if ($data['pct'] < 85): ?>
        <div class="alert alert-<?= $data['pct'] >= 60 ? 'warning' : 'danger' ?> d-flex gap-3 mb-2 py-2">
            <div><strong><?= $fn ?></strong> (<?= $data['pct'] ?>%)</div>
            <div class="small">
                <?= $data['nonComp'] ?> controls need attention. 
                <?php if ($fn === 'Identify'): ?>Review asset inventory and risk assessments.
                <?elseif ($fn === 'Protect'): ?>Implement access controls, encryption, and security training.
                <?elseif ($fn === 'Detect'): ?>Enable monitoring, logging, and anomaly detection.
                <?elseif ($fn === 'Respond'): ?>Develop incident response procedures and communication plans.
                <?elseif ($fn === 'Recover'): ?>Create and test disaster recovery and business continuity plans.
                <?endif; ?>
            </div>
        </div>
        <?php endif; endforeach; ?>
        <?php if ($overallPct >= 85): ?>
        <div class="alert alert-success"><i class="fas fa-trophy me-2"></i>Excellent! Your organization demonstrates strong NIST CSF compliance.</div>
        <?php endif; ?>
    </div>
</div>

<?php else: ?>
<div class="alert alert-info"><i class="fas fa-info-circle me-2"></i>Select an organization and complete audit controls to see compliance scores.</div>
<?php endif; ?>

<?php
$pcts = array_column($complianceData ?? [], 'pct');
$labels = array_keys($complianceData ?? []);
$extraScript = '<script>
const radar = document.getElementById("radarChart");
if (radar) {
    new Chart(radar, {
        type: "radar",
        data: {
            labels: ' . json_encode($labels) . ',
            datasets: [{
                label: "Compliance %",
                data: ' . json_encode($pcts) . ',
                fill: true,
                backgroundColor: "rgba(13,110,253,0.15)",
                borderColor: "rgba(13,110,253,1)",
                pointBackgroundColor: "rgba(13,110,253,1)"
            }]
        },
        options: {
            scales: { r: { beginAtZero: true, max: 100, ticks: { stepSize: 20 } } },
            plugins: { legend: { display: false } }
        }
    });
}
</script>';
?>
<?php include __DIR__ . '/../../includes/footer.php'; ?>

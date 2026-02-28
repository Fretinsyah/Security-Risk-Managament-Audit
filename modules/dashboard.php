<?php
$pageTitle = 'Dashboard';
require_once __DIR__ . '/../includes/header.php';

$orgCount     = fetchOne("SELECT COUNT(*) as c FROM organizations")['c'];
$assetCount   = fetchOne("SELECT COUNT(*) as c FROM assets")['c'];
$vulnMapped   = fetchOne("SELECT COUNT(*) as c FROM asset_vulnerabilities")['c'];
$findingCount = fetchOne("SELECT COUNT(*) as c FROM audit_findings WHERE status='Open'")['c'];

$compRow = fetchOne("SELECT COUNT(*) as total, SUM(CASE WHEN status='Compliant' THEN 1 ELSE 0 END) as compliant FROM audit_results");
$compPct = ($compRow['total'] > 0) ? round(($compRow['compliant'] / $compRow['total']) * 100, 1) : 0;

$riskDist = fetchAll("SELECT risk_level, COUNT(*) as cnt FROM asset_vulnerabilities GROUP BY risk_level");
$riskData = ['Low'=>0,'Medium'=>0,'High'=>0,'Critical'=>0];
foreach ($riskDist as $r) $riskData[$r['risk_level']] = (int)$r['cnt'];

$recentFindings = fetchAll("SELECT af.*, o.name as org_name FROM audit_findings af
    LEFT JOIN organizations o ON af.organization_id = o.id
    ORDER BY af.created_at DESC LIMIT 5");

$nistFunctions = ['Identify','Protect','Detect','Respond','Recover'];
$nistScores    = [];
foreach ($nistFunctions as $fn) {
    $row = fetchOne("SELECT COUNT(ar.id) as total, SUM(CASE WHEN ar.status='Compliant' THEN 1 ELSE 0 END) as comp
        FROM audit_controls ac LEFT JOIN audit_results ar ON ac.id = ar.audit_control_id
        WHERE ac.function_area = '$fn'");
    $nistScores[$fn] = ($row['total'] > 0) ? round(($row['comp'] / $row['total']) * 100) : 0;
}
?>

<!-- STAT CARDS -->
<div class="row g-3 mb-4">
    <div class="col-sm-6 col-xl-3">
        <div class="stat-card">
            <div class="stat-icon" style="background:#dbeafe;color:#2563eb"><i class="bi bi-building"></i></div>
            <div><h3><?= $orgCount ?></h3><p>Organizations</p></div>
        </div>
    </div>
    <div class="col-sm-6 col-xl-3">
        <div class="stat-card">
            <div class="stat-icon" style="background:#d1fae5;color:#16a34a"><i class="bi bi-server"></i></div>
            <div><h3><?= $assetCount ?></h3><p>Assets Registered</p></div>
        </div>
    </div>
    <div class="col-sm-6 col-xl-3">
        <div class="stat-card">
            <div class="stat-icon" style="background:#fef3c7;color:#d97706"><i class="bi bi-bug"></i></div>
            <div><h3><?= $vulnMapped ?></h3><p>Vulnerabilities Mapped</p></div>
        </div>
    </div>
    <div class="col-sm-6 col-xl-3">
        <div class="stat-card">
            <div class="stat-icon" style="background:#fee2e2;color:#dc2626"><i class="bi bi-exclamation-triangle"></i></div>
            <div><h3><?= $findingCount ?></h3><p>Open Findings</p></div>
        </div>
    </div>
</div>

<div class="row g-3 mb-4">
    <!-- Overall Compliance Donut -->
    <div class="col-lg-4">
        <div class="card h-100">
            <div class="card-header"><i class="bi bi-percent me-1"></i> Overall Compliance</div>
            <div class="card-body d-flex flex-column align-items-center justify-content-center py-3">
                <div style="position:relative;width:160px;height:160px">
                    <canvas id="complianceDonut"></canvas>
                    <div style="position:absolute;top:50%;left:50%;transform:translate(-50%,-50%);text-align:center;pointer-events:none">
                        <div style="font-size:1.8rem;font-weight:700;color:#1e293b"><?= $compPct ?>%</div>
                        <div style="font-size:0.68rem;color:#64748b">Compliance</div>
                    </div>
                </div>
                <div class="mt-2 text-center">
                    <?php
                    if ($compPct >= 80)     { $sl = 'Compliant';         $sc = 'success'; }
                    elseif ($compPct >= 60) { $sl = 'Needs Improvement'; $sc = 'warning'; }
                    else                   { $sl = 'Non-Compliant';      $sc = 'danger';  }
                    ?>
                    <span class="badge bg-<?= $sc ?> fs-6"><?= $sl ?></span>
                    <p class="text-muted small mt-1"><?= $compRow['compliant'] ?> / <?= $compRow['total'] ?> controls</p>
                </div>
            </div>
        </div>
    </div>

    <!-- Risk Distribution Bar -->
    <div class="col-lg-4">
        <div class="card h-100">
            <div class="card-header"><i class="bi bi-graph-up me-1"></i> Risk Distribution</div>
            <div class="card-body" style="position:relative;height:220px">
                <canvas id="riskChart"></canvas>
            </div>
        </div>
    </div>

    <!-- NIST CSF Functions -->
    <div class="col-lg-4">
        <div class="card h-100">
            <div class="card-header"><i class="bi bi-diagram-3 me-1"></i> NIST CSF Functions</div>
            <div class="card-body">
                <?php
                $fnColors = ['Identify'=>'#1e40af','Protect'=>'#065f46','Detect'=>'#92400e','Respond'=>'#991b1b','Recover'=>'#5b21b6'];
                foreach ($nistScores as $fn => $score):
                    $color = $fnColors[$fn];
                ?>
                <div class="mb-2">
                    <div class="d-flex justify-content-between align-items-center mb-1">
                        <small class="fw-semibold" style="color:<?= $color ?>"><?= $fn ?></small>
                        <small class="fw-bold"><?= $score ?>%</small>
                    </div>
                    <div class="progress" style="height:8px;border-radius:4px;background:#e2e8f0">
                        <div class="progress-bar" style="width:<?= $score ?>%;background:<?= $color ?>;border-radius:4px"></div>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>
        </div>
    </div>
</div>

<!-- Recent Findings -->
<div class="card">
    <div class="card-header d-flex justify-content-between align-items-center">
        <span><i class="bi bi-exclamation-triangle me-1"></i> Recent Open Findings</span>
        <a href="<?= BASE_PATH ?>/modules/findings.php" class="btn btn-sm btn-outline-primary">View All</a>
    </div>
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table table-hover mb-0">
                <thead><tr>
                    <th class="ps-3">Issue</th>
                    <th>Organization</th>
                    <th>Severity</th>
                    <th>Status</th>
                    <th>Date</th>
                </tr></thead>
                <tbody>
                <?php if (empty($recentFindings)): ?>
                <tr><td colspan="5" class="text-center text-muted py-3">No findings yet</td></tr>
                <?php else: ?>
                <?php foreach ($recentFindings as $f):
                    $sev    = $f['severity'];
                    $scMap  = ['Low'=>'success','Medium'=>'warning','High'=>'danger','Critical'=>'dark'];
                    $scClass = isset($scMap[$sev]) ? $scMap[$sev] : 'secondary';
                ?>
                <tr>
                    <td class="ps-3"><?= htmlspecialchars($f['issue']) ?></td>
                    <td><?= htmlspecialchars($f['org_name'] ?? '-') ?></td>
                    <td><span class="badge bg-<?= $scClass ?>"><?= $sev ?></span></td>
                    <td><span class="badge bg-warning text-dark"><?= $f['status'] ?></span></td>
                    <td class="text-muted"><?= date('d M Y', strtotime($f['created_at'])) ?></td>
                </tr>
                <?php endforeach; ?>
                <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<script>
window.addEventListener('load', function() {
    // Compliance Donut
    var donutCtx = document.getElementById('complianceDonut');
    if (donutCtx) {
        new Chart(donutCtx, {
            type: 'doughnut',
            data: {
                datasets: [{
                    data: [<?= $compPct ?>, <?= max(0, 100 - $compPct) ?>],
                    backgroundColor: ['#16a34a','#e2e8f0'],
                    borderWidth: 0
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                cutout: '72%',
                plugins: { legend: { display: false }, tooltip: { enabled: false } }
            }
        });
    }

    // Risk Bar Chart
    var riskCtx = document.getElementById('riskChart');
    if (riskCtx) {
        new Chart(riskCtx, {
            type: 'bar',
            data: {
                labels: ['Low','Medium','High','Critical'],
                datasets: [{
                    data: [<?= $riskData['Low'] ?>, <?= $riskData['Medium'] ?>, <?= $riskData['High'] ?>, <?= $riskData['Critical'] ?>],
                    backgroundColor: ['#16a34a','#d97706','#dc2626','#7c3aed'],
                    borderRadius: 6,
                    borderSkipped: false
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: { legend: { display: false } },
                scales: {
                    y: { beginAtZero: true, ticks: { stepSize: 1 }, grid: { color: '#f1f5f9' } },
                    x: { grid: { display: false } }
                }
            }
        });
    }
});
</script>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>

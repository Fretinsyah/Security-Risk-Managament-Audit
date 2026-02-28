<?php
$pageTitle = 'Compliance Scoring';
require_once __DIR__ . '/../includes/header.php';

$orgFilter = isset($_GET['org_id']) ? (int)$_GET['org_id'] : 0;
$orgs      = fetchAll("SELECT * FROM organizations ORDER BY name");

$fnColors = [
    'Identify' => ['#1e40af','#dbeafe'],
    'Protect'  => ['#065f46','#d1fae5'],
    'Detect'   => ['#92400e','#fef3c7'],
    'Respond'  => ['#991b1b','#fee2e2'],
    'Recover'  => ['#5b21b6','#ede9fe'],
];
$fnFunctions = ['Identify','Protect','Detect','Respond','Recover'];

$compData = [];
$ovTotal  = 0;
$ovComp   = 0;
$ovPart   = 0;
$ovNon    = 0;
$ovPct    = 0;
$opinion  = ['Needs Immediate Action','danger','#dc2626'];
$org      = null;

if ($orgFilter) {
    $org = fetchOne("SELECT * FROM organizations WHERE id=$orgFilter");

    foreach ($fnFunctions as $fn) {
        $totalCtrl = fetchOne("SELECT COUNT(*) as c FROM audit_controls WHERE function_area='$fn'")['c'];
        $audited   = fetchOne("SELECT COUNT(*) as c FROM audit_results ar JOIN audit_controls ac ON ar.audit_control_id=ac.id WHERE ar.organization_id=$orgFilter AND ac.function_area='$fn'")['c'];
        $comp      = fetchOne("SELECT COUNT(*) as c FROM audit_results ar JOIN audit_controls ac ON ar.audit_control_id=ac.id WHERE ar.organization_id=$orgFilter AND ac.function_area='$fn' AND ar.status='Compliant'")['c'];
        $part      = fetchOne("SELECT COUNT(*) as c FROM audit_results ar JOIN audit_controls ac ON ar.audit_control_id=ac.id WHERE ar.organization_id=$orgFilter AND ac.function_area='$fn' AND ar.status='Partially Compliant'")['c'];
        $nonc      = fetchOne("SELECT COUNT(*) as c FROM audit_results ar JOIN audit_controls ac ON ar.audit_control_id=ac.id WHERE ar.organization_id=$orgFilter AND ac.function_area='$fn' AND ar.status='Non-Compliant'")['c'];
        $pct       = ($audited > 0) ? round($comp / $audited * 100) : 0;
        $compData[$fn] = ['total'=>$totalCtrl,'audited'=>$audited,'compliant'=>$comp,'partial'=>$part,'noncompliant'=>$nonc,'pct'=>$pct];
    }

    $ovRow   = fetchOne("SELECT COUNT(*) as t, SUM(CASE WHEN status='Compliant' THEN 1 ELSE 0 END) as c, SUM(CASE WHEN status='Partially Compliant' THEN 1 ELSE 0 END) as p, SUM(CASE WHEN status='Non-Compliant' THEN 1 ELSE 0 END) as n FROM audit_results WHERE organization_id=$orgFilter");
    $ovTotal = (int)$ovRow['t'];
    $ovComp  = (int)$ovRow['c'];
    $ovPart  = (int)$ovRow['p'];
    $ovNon   = (int)$ovRow['n'];
    $ovPct   = $ovTotal > 0 ? round($ovComp / $ovTotal * 100, 1) : 0;

    if ($ovPct >= 80)     $opinion = ['Secure','success','#16a34a'];
    elseif ($ovPct >= 60) $opinion = ['Acceptable Risk','warning','#d97706'];
    else                  $opinion = ['Needs Immediate Action','danger','#dc2626'];
}
?>

<form method="GET" class="mb-3">
    <div class="d-flex gap-2 align-items-center">
        <label class="form-label mb-0 fw-semibold small">Organization:</label>
        <select name="org_id" class="form-select" style="max-width:300px" onchange="this.form.submit()">
            <option value="">— Select Organization —</option>
            <?php foreach ($orgs as $o): ?>
            <option value="<?= $o['id'] ?>" <?= ($orgFilter == $o['id']) ? 'selected' : '' ?>>
                <?= htmlspecialchars($o['name']) ?>
            </option>
            <?php endforeach; ?>
        </select>
    </div>
</form>

<?php if (!$orgFilter): ?>
<div class="alert alert-info"><i class="bi bi-info-circle me-2"></i>Select an organization to see compliance details.</div>
<?php else: ?>

<!-- Overall Score Banner -->
<?php
$opBgMap    = ['success'=>'#d1fae5','warning'=>'#fef3c7','danger'=>'#fee2e2'];
$opBorderMap= ['success'=>'#16a34a','warning'=>'#d97706','danger'=>'#dc2626'];
$opBg     = $opBgMap[$opinion[1]];
$opBorder = $opBorderMap[$opinion[1]];
?>
<div class="card mb-4" style="border-left:6px solid <?= $opBorder ?>">
    <div class="card-body">
        <div class="row align-items-center">
            <div class="col-md-6">
                <div class="d-flex align-items-center gap-3">
                    <div style="font-size:3.5rem;font-weight:800;color:<?= $opBorder ?>"><?= $ovPct ?>%</div>
                    <div>
                        <h5 class="mb-1 fw-bold"><?= htmlspecialchars($org['name']) ?></h5>
                        <span class="badge bg-<?= $opinion[1] ?> fs-6">
                            <i class="bi bi-shield-<?= $opinion[1]==='success'?'check':($opinion[1]==='warning'?'exclamation':'x') ?> me-1"></i>
                            <?= $opinion[0] ?>
                        </span>
                        <div class="text-muted small mt-1"><?= $ovComp ?> / <?= $ovTotal ?> controls compliant</div>
                    </div>
                </div>
            </div>
            <div class="col-md-6">
                <div class="row g-2 text-center">
                    <div class="col-4">
                        <div class="p-2 rounded" style="background:#d1fae5">
                            <div class="fw-bold fs-5 text-success"><?= $ovComp ?></div>
                            <div class="small text-success">Compliant</div>
                        </div>
                    </div>
                    <div class="col-4">
                        <div class="p-2 rounded" style="background:#fef3c7">
                            <div class="fw-bold fs-5" style="color:#d97706"><?= $ovPart ?></div>
                            <div class="small" style="color:#d97706">Partial</div>
                        </div>
                    </div>
                    <div class="col-4">
                        <div class="p-2 rounded" style="background:#fee2e2">
                            <div class="fw-bold fs-5 text-danger"><?= $ovNon ?></div>
                            <div class="small text-danger">Non-Comp.</div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Per-Function Cards -->
<div class="row g-3 mb-4">
    <?php foreach ($compData as $fn => $d):
        $fgColor  = $fnColors[$fn][0];
        $fgBg     = $fnColors[$fn][1];
        $barColor = $d['pct'] >= 80 ? '#16a34a' : ($d['pct'] >= 60 ? '#d97706' : '#dc2626');
    ?>
    <div class="col-sm-6 col-lg-4">
        <div class="card h-100" style="border-top:3px solid <?= $fgColor ?>">
            <div class="card-body">
                <div class="d-flex justify-content-between align-items-center mb-2">
                    <h6 class="fw-bold mb-0" style="color:<?= $fgColor ?>"><?= $fn ?></h6>
                    <span class="fw-bold fs-5" style="color:<?= $barColor ?>"><?= $d['pct'] ?>%</span>
                </div>
                <div class="progress mb-2" style="height:10px;border-radius:5px;background:#e2e8f0">
                    <div class="progress-bar" style="width:<?= $d['pct'] ?>%;background:<?= $barColor ?>;border-radius:5px"></div>
                </div>
                <div class="row text-center g-1 mt-1">
                    <div class="col-4"><div class="small" style="color:#16a34a"><strong><?= $d['compliant'] ?></strong><br>Compliant</div></div>
                    <div class="col-4"><div class="small" style="color:#d97706"><strong><?= $d['partial'] ?></strong><br>Partial</div></div>
                    <div class="col-4"><div class="small" style="color:#dc2626"><strong><?= $d['noncompliant'] ?></strong><br>Non-Comp.</div></div>
                </div>
                <div class="text-muted small mt-2"><?= $d['audited'] ?> / <?= $d['total'] ?> controls assessed</div>
            </div>
        </div>
    </div>
    <?php endforeach; ?>
</div>

<!-- Charts -->
<div class="row g-3 mb-4">
    <div class="col-md-5">
        <div class="card">
            <div class="card-header"><i class="bi bi-diagram-3 me-1"></i> NIST CSF Radar</div>
            <div class="card-body" style="position:relative;height:300px">
                <canvas id="radarChart"></canvas>
            </div>
        </div>
    </div>
    <div class="col-md-7">
        <div class="card">
            <div class="card-header"><i class="bi bi-bar-chart me-1"></i> Compliance by Function</div>
            <div class="card-body" style="position:relative;height:300px">
                <canvas id="fnBarChart"></canvas>
            </div>
        </div>
    </div>
</div>

<!-- Non-compliant table -->
<?php
$nonCompliantList = fetchAll("SELECT ar.*, ac.control_id, ac.control_name, ac.function_area
    FROM audit_results ar
    JOIN audit_controls ac ON ar.audit_control_id = ac.id
    WHERE ar.organization_id=$orgFilter AND ar.status IN ('Non-Compliant','Partially Compliant')
    ORDER BY FIELD(ar.status,'Non-Compliant','Partially Compliant'), ac.function_area");
?>
<?php if (!empty($nonCompliantList)): ?>
<div class="card">
    <div class="card-header"><i class="bi bi-x-circle text-danger me-1"></i> Non-Compliant / Partial Controls</div>
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table table-hover mb-0">
                <thead><tr>
                    <th class="ps-3">Function</th>
                    <th>Control ID</th>
                    <th>Control Name</th>
                    <th>Status</th>
                    <th>Notes</th>
                </tr></thead>
                <tbody>
                <?php foreach ($nonCompliantList as $nc):
                    $sc       = ($nc['status']==='Non-Compliant') ? 'danger' : 'warning';
                    $fgColor2 = $fnColors[$nc['function_area']][0];
                ?>
                <tr>
                    <td class="ps-3">
                        <span class="badge small" style="background:<?= $fgColor2 ?>"><?= $nc['function_area'] ?></span>
                    </td>
                    <td><code><?= htmlspecialchars($nc['control_id']) ?></code></td>
                    <td><?= htmlspecialchars($nc['control_name']) ?></td>
                    <td><span class="badge bg-<?= $sc ?>"><?= $nc['status'] ?></span></td>
                    <td class="small text-muted"><?= htmlspecialchars($nc['auditor_notes'] ?? '-') ?></td>
                </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>
<?php endif; ?>

<script>
window.addEventListener('load', function() {
    var fnLabels = <?= json_encode(array_keys($compData)) ?>;
    var fnScores = <?= json_encode(array_values(array_column($compData, 'pct'))) ?>;
    var fnComp   = <?= json_encode(array_values(array_column($compData, 'compliant'))) ?>;
    var fnPart   = <?= json_encode(array_values(array_column($compData, 'partial'))) ?>;
    var fnNon    = <?= json_encode(array_values(array_column($compData, 'noncompliant'))) ?>;

    // Radar Chart
    var radarCtx = document.getElementById('radarChart');
    if (radarCtx) {
        new Chart(radarCtx, {
            type: 'radar',
            data: {
                labels: fnLabels,
                datasets: [{
                    label: 'Compliance %',
                    data: fnScores,
                    backgroundColor: 'rgba(37,99,235,0.15)',
                    borderColor: '#2563eb',
                    pointBackgroundColor: '#2563eb',
                    pointRadius: 5,
                    borderWidth: 2
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                scales: {
                    r: {
                        beginAtZero: true,
                        max: 100,
                        ticks: { stepSize: 25, font: { size: 10 } },
                        pointLabels: { font: { size: 12, weight: 'bold' } }
                    }
                },
                plugins: { legend: { display: false } }
            }
        });
    }

    // Bar Chart
    var barCtx = document.getElementById('fnBarChart');
    if (barCtx) {
        new Chart(barCtx, {
            type: 'bar',
            data: {
                labels: fnLabels,
                datasets: [
                    { label: 'Compliant',  data: fnComp, backgroundColor: '#16a34a', borderRadius: 4 },
                    { label: 'Partial',    data: fnPart, backgroundColor: '#d97706', borderRadius: 4 },
                    { label: 'Non-Comp.', data: fnNon,  backgroundColor: '#dc2626', borderRadius: 4 },
                ]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                scales: {
                    x: { stacked: true, grid: { display: false } },
                    y: { stacked: true, beginAtZero: true, ticks: { stepSize: 1 } }
                },
                plugins: { legend: { position: 'top' } }
            }
        });
    }
});
</script>

<?php endif; ?>
<?php require_once __DIR__ . '/../includes/footer.php'; ?>

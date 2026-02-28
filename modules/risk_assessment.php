<?php
$pageTitle = 'Risk Assessment';
require_once __DIR__ . '/../includes/header.php';

$orgFilter = isset($_GET['org_id']) ? (int)$_GET['org_id'] : 0;
$orgs      = fetchAll("SELECT * FROM organizations ORDER BY name");
$whereStr  = $orgFilter ? "AND a.organization_id = $orgFilter" : "";

$risks = fetchAll("SELECT av.*, v.vuln_name, v.category, v.recommendation, a.asset_name, a.asset_type, o.name as org_name
    FROM asset_vulnerabilities av
    JOIN vulnerabilities v ON av.vuln_id = v.id
    JOIN assets a ON av.asset_id = a.id
    JOIN organizations o ON a.organization_id = o.id
    WHERE 1=1 $whereStr
    ORDER BY av.risk_score DESC");

$matrixData = ['Low'=>0,'Medium'=>0,'High'=>0,'Critical'=>0];
foreach ($risks as $r) {
    if (isset($matrixData[$r['risk_level']])) $matrixData[$r['risk_level']]++;
}

$catData = [];
foreach ($risks as $r) {
    $cat = $r['category'];
    if (!isset($catData[$cat])) $catData[$cat] = ['Low'=>0,'Medium'=>0,'High'=>0,'Critical'=>0];
    $catData[$cat][$r['risk_level']]++;
}
$catLabels = array_keys($catData);
$catLow    = array_values(array_map(function($c){ return $c['Low'];      }, $catData));
$catMed    = array_values(array_map(function($c){ return $c['Medium'];   }, $catData));
$catHigh   = array_values(array_map(function($c){ return $c['High'];     }, $catData));
$catCrit   = array_values(array_map(function($c){ return $c['Critical']; }, $catData));
?>

<!-- Filter -->
<div class="mb-3">
    <form method="GET" class="d-flex gap-2 align-items-center">
        <label class="form-label mb-0 small fw-semibold">Filter by Organization:</label>
        <select name="org_id" class="form-select form-select-sm" style="max-width:250px" onchange="this.form.submit()">
            <option value="">All Organizations</option>
            <?php foreach ($orgs as $o): ?>
            <option value="<?= $o['id'] ?>" <?= ($orgFilter == $o['id']) ? 'selected' : '' ?>>
                <?= htmlspecialchars($o['name']) ?>
            </option>
            <?php endforeach; ?>
        </select>
    </form>
</div>

<!-- Risk Level Cards -->
<div class="row g-3 mb-4">
    <?php
    $riskCfg = [
        'Low'      => ['#d1fae5','#065f46','bi-check-circle'],
        'Medium'   => ['#fef3c7','#92400e','bi-exclamation-circle'],
        'High'     => ['#fee2e2','#991b1b','bi-x-circle'],
        'Critical' => ['#ede9fe','#5b21b6','bi-radioactive'],
    ];
    foreach ($riskCfg as $level => $cfg):
        list($bg, $color, $icon) = $cfg;
    ?>
    <div class="col-sm-6 col-xl-3">
        <div class="stat-card" style="border-left:4px solid <?= $color ?>">
            <div class="stat-icon" style="background:<?= $bg ?>;color:<?= $color ?>">
                <i class="bi <?= $icon ?>"></i>
            </div>
            <div>
                <h3 style="color:<?= $color ?>"><?= $matrixData[$level] ?></h3>
                <p><?= $level ?> Risk</p>
            </div>
        </div>
    </div>
    <?php endforeach; ?>
</div>

<div class="row g-3 mb-4">
    <!-- Risk Matrix Heatmap -->
    <div class="col-lg-5">
        <div class="card h-100">
            <div class="card-header"><i class="bi bi-grid-3x3-gap me-1"></i> Risk Matrix</div>
            <div class="card-body">
                <table class="table table-bordered text-center mb-3" style="font-size:0.78rem">
                    <thead>
                        <tr>
                            <th class="text-start" style="font-size:0.7rem">Likelihood \ Impact</th>
                            <th style="background:#f0fdf4;color:#16a34a">Low</th>
                            <th style="background:#fef9c3;color:#ca8a04">Medium</th>
                            <th style="background:#fee2e2;color:#dc2626">High</th>
                            <th style="background:#f3e8ff;color:#9333ea">Critical</th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr>
                            <th class="text-start">High</th>
                            <td style="background:#fef9c3;font-weight:600">Medium</td>
                            <td style="background:#fee2e2;font-weight:600">High</td>
                            <td style="background:#fee2e2;font-weight:600">High</td>
                            <td style="background:#f3e8ff;font-weight:600">Critical</td>
                        </tr>
                        <tr>
                            <th class="text-start">Medium</th>
                            <td style="background:#f0fdf4;font-weight:600">Low</td>
                            <td style="background:#fef9c3;font-weight:600">Medium</td>
                            <td style="background:#fee2e2;font-weight:600">High</td>
                            <td style="background:#fee2e2;font-weight:600">High</td>
                        </tr>
                        <tr>
                            <th class="text-start">Low</th>
                            <td style="background:#f0fdf4;font-weight:600">Low</td>
                            <td style="background:#f0fdf4;font-weight:600">Low</td>
                            <td style="background:#fef9c3;font-weight:600">Medium</td>
                            <td style="background:#fef9c3;font-weight:600">Medium</td>
                        </tr>
                    </tbody>
                </table>
                <!-- Pie chart -->
                <div style="position:relative;height:180px">
                    <canvas id="riskPie"></canvas>
                </div>
            </div>
        </div>
    </div>

    <!-- Category Chart -->
    <div class="col-lg-7">
        <div class="card h-100">
            <div class="card-header"><i class="bi bi-bar-chart me-1"></i> Risk by Vulnerability Category</div>
            <div class="card-body" style="position:relative;height:320px">
                <canvas id="catChart"></canvas>
            </div>
        </div>
    </div>
</div>

<!-- Risk Register Table -->
<div class="card">
    <div class="card-header">
        <i class="bi bi-list-check me-1"></i> Risk Register (<?= count($risks) ?> items)
    </div>
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table table-hover mb-0">
                <thead><tr>
                    <th class="ps-3">Asset</th>
                    <th>Organization</th>
                    <th>Vulnerability</th>
                    <th>Category</th>
                    <th>Likelihood</th>
                    <th>Impact</th>
                    <th>Score</th>
                    <th>Risk Level</th>
                    <th>Recommendation</th>
                </tr></thead>
                <tbody>
                <?php if (empty($risks)): ?>
                <tr>
                    <td colspan="9" class="text-center text-muted py-4">
                        No risk data. Go to <a href="<?= BASE_PATH ?>/modules/vulnerabilities.php">Vulnerability Assessment</a> first.
                    </td>
                </tr>
                <?php else: ?>
                <?php foreach ($risks as $r):
                    $rcMap  = ['Low'=>'success','Medium'=>'warning','High'=>'danger','Critical'=>'dark'];
                    $rClass = isset($rcMap[$r['risk_level']]) ? $rcMap[$r['risk_level']] : 'secondary';
                ?>
                <tr>
                    <td class="ps-3">
                        <strong><?= htmlspecialchars($r['asset_name']) ?></strong>
                        <br><small class="text-muted"><?= $r['asset_type'] ?></small>
                    </td>
                    <td class="small text-muted"><?= htmlspecialchars($r['org_name']) ?></td>
                    <td><?= htmlspecialchars($r['vuln_name']) ?></td>
                    <td><span class="badge bg-light text-dark border" style="font-size:0.7rem"><?= htmlspecialchars($r['category']) ?></span></td>
                    <td><?= $r['likelihood'] ?></td>
                    <td><?= $r['impact'] ?></td>
                    <td class="fw-bold text-center"><?= $r['risk_score'] ?></td>
                    <td><span class="badge bg-<?= $rClass ?>"><?= $r['risk_level'] ?></span></td>
                    <td class="small text-muted" style="max-width:180px"><?= htmlspecialchars(substr($r['recommendation'], 0, 80)) ?>...</td>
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
    var pieData = [
        <?= $matrixData['Low'] ?>,
        <?= $matrixData['Medium'] ?>,
        <?= $matrixData['High'] ?>,
        <?= $matrixData['Critical'] ?>
    ];
    var totalPie = pieData.reduce(function(a,b){ return a+b; }, 0);

    var pieCtx = document.getElementById('riskPie');
    if (pieCtx && totalPie > 0) {
        new Chart(pieCtx, {
            type: 'doughnut',
            data: {
                labels: ['Low','Medium','High','Critical'],
                datasets: [{
                    data: pieData,
                    backgroundColor: ['#16a34a','#d97706','#dc2626','#7c3aed'],
                    borderWidth: 2,
                    borderColor: '#fff'
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: { legend: { position: 'right', labels: { font: { size: 11 } } } },
                cutout: '45%'
            }
        });
    } else if (pieCtx) {
        var ctx2 = pieCtx.getContext('2d');
        ctx2.fillStyle = '#94a3b8';
        ctx2.font = '13px Inter, sans-serif';
        ctx2.textAlign = 'center';
        ctx2.fillText('No data yet', pieCtx.width/2, pieCtx.height/2);
    }

    var catLabels = <?= json_encode($catLabels) ?>;
    var catCtx = document.getElementById('catChart');
    if (catCtx) {
        if (catLabels.length > 0) {
            new Chart(catCtx, {
                type: 'bar',
                data: {
                    labels: catLabels,
                    datasets: [
                        { label: 'Low',      data: <?= json_encode($catLow) ?>,  backgroundColor: '#16a34a', borderRadius: 4 },
                        { label: 'Medium',   data: <?= json_encode($catMed) ?>,  backgroundColor: '#d97706', borderRadius: 4 },
                        { label: 'High',     data: <?= json_encode($catHigh) ?>, backgroundColor: '#dc2626', borderRadius: 4 },
                        { label: 'Critical', data: <?= json_encode($catCrit) ?>, backgroundColor: '#7c3aed', borderRadius: 4 },
                    ]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    scales: {
                        x: { stacked: true, grid: { display: false }, ticks: { font: { size: 10 } } },
                        y: { stacked: true, beginAtZero: true, ticks: { stepSize: 1 } }
                    },
                    plugins: { legend: { position: 'top' } }
                }
            });
        } else {
            var ctx3 = catCtx.getContext('2d');
            ctx3.fillStyle = '#94a3b8';
            ctx3.font = '13px Inter, sans-serif';
            ctx3.textAlign = 'center';
            ctx3.fillText('No vulnerability data yet', catCtx.width/2, catCtx.height/2);
        }
    }
});
</script>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>

<?php
require_once __DIR__ . '/../../includes/functions.php';
requireLogin();
$db = getDB();
$user = currentUser();
$pageTitle = 'Risk Assessment';

$orgsQuery = ($user['role'] === 'auditee')
    ? $db->prepare("SELECT * FROM organizations WHERE user_id = ? ORDER BY name")
    : $db->query("SELECT o.*, u.name as owner_name FROM organizations o JOIN users u ON o.user_id = u.id ORDER BY o.name");
if ($user['role'] === 'auditee') $orgsQuery->execute([$user['id']]);
$orgs = $orgsQuery->fetchAll();
$selectedOrg = (int)($_GET['org_id'] ?? ($orgs[0]['id'] ?? 0));

// Fetch all risk data for this org
$riskData = [];
if ($selectedOrg) {
    $stmt = $db->prepare("
        SELECT av.*, a.name as asset_name, a.type as asset_type, v.name as vuln_name, v.category, v.recommendation
        FROM asset_vulnerabilities av
        JOIN assets a ON av.asset_id = a.id
        JOIN vulnerabilities v ON av.vuln_id = v.id
        WHERE a.org_id = ?
        ORDER BY av.risk_score DESC
    ");
    $stmt->execute([$selectedOrg]);
    $riskData = $stmt->fetchAll();
}

// Count by risk level
$countByLevel = ['Critical'=>0,'High'=>0,'Medium'=>0,'Low'=>0];
foreach ($riskData as $r) $countByLevel[$r['risk_level']]++;

// Matrix heatmap data
$matrixData = [
    'Low-Low'=>0, 'Low-Medium'=>0, 'Low-High'=>0,
    'Medium-Low'=>0, 'Medium-Medium'=>0, 'Medium-High'=>0,
    'High-Low'=>0, 'High-Medium'=>0, 'High-High'=>0,
];
foreach ($riskData as $r) {
    $key = $r['likelihood'] . '-' . $r['impact'];
    if (isset($matrixData[$key])) $matrixData[$key]++;
}
?>
<?php include __DIR__ . '/../../includes/header.php'; ?>

<div class="page-header">
    <div>
        <h1><i class="fas fa-chart-bar me-2 text-warning"></i>Risk Assessment Engine</h1>
        <p class="text-muted mb-0 small">Risk = Likelihood × Impact | NIST CSF Framework</p>
    </div>
</div>

<!-- Org Selector -->
<div class="card mb-4">
    <div class="card-body">
        <form method="GET" class="row g-2 align-items-end">
            <div class="col-md-5">
                <label class="form-label fw-semibold mb-1">Select Organization</label>
                <select name="org_id" class="form-select" onchange="this.form.submit()">
                    <?php foreach ($orgs as $o): ?>
                    <option value="<?= $o['id'] ?>" <?= $o['id'] == $selectedOrg ? 'selected':'' ?>>
                        <?= e($o['name']) ?>
                    </option>
                    <?php endforeach; ?>
                </select>
            </div>
        </form>
    </div>
</div>

<?php if (!$selectedOrg || empty($riskData)): ?>
<div class="alert alert-info"><i class="fas fa-info-circle me-2"></i>
    No risk data yet. Go to <a href="../threats/index.php?org_id=<?= $selectedOrg ?>">Threat & Vulnerability</a> to identify vulnerabilities first.
</div>
<?php else: ?>

<!-- Summary Stats -->
<div class="row g-3 mb-4">
    <div class="col-md-3">
        <div class="stat-card bg-dark">
            <div class="stat-value"><?= $countByLevel['Critical'] ?></div>
            <div class="stat-label">Critical Risks</div>
            <div class="stat-icon"><i class="fas fa-skull-crossbones"></i></div>
        </div>
    </div>
    <div class="col-md-3">
        <div class="stat-card bg-danger">
            <div class="stat-value"><?= $countByLevel['High'] ?></div>
            <div class="stat-label">High Risks</div>
            <div class="stat-icon"><i class="fas fa-fire"></i></div>
        </div>
    </div>
    <div class="col-md-3">
        <div class="stat-card bg-warning text-dark">
            <div class="stat-value"><?= $countByLevel['Medium'] ?></div>
            <div class="stat-label">Medium Risks</div>
            <div class="stat-icon"><i class="fas fa-exclamation-triangle"></i></div>
        </div>
    </div>
    <div class="col-md-3">
        <div class="stat-card bg-success">
            <div class="stat-value"><?= $countByLevel['Low'] ?></div>
            <div class="stat-label">Low Risks</div>
            <div class="stat-icon"><i class="fas fa-check-circle"></i></div>
        </div>
    </div>
</div>

<div class="row g-4 mb-4">
    <!-- Risk Matrix Heatmap -->
    <div class="col-md-5">
        <div class="card h-100">
            <div class="card-header bg-white fw-bold"><i class="fas fa-th me-2 text-warning"></i>Risk Matrix Heatmap</div>
            <div class="card-body">
                <table class="table table-bordered text-center risk-matrix-table mb-0">
                    <thead>
                        <tr>
                            <th class="bg-light" style="width:80px"></th>
                            <th class="bg-light">Low Impact</th>
                            <th class="bg-light">Med Impact</th>
                            <th class="bg-light">High Impact</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php
                        $rows = [
                            ['High Likelihood', 'High-Low', 'High-Medium', 'High-High'],
                            ['Med Likelihood',  'Medium-Low','Medium-Medium','Medium-High'],
                            ['Low Likelihood',  'Low-Low',  'Low-Medium',   'Low-High'],
                        ];
                        $colors = [
                            'Low-Low'=>'#d1fae5','Low-Medium'=>'#fef3c7','Low-High'=>'#fed7aa',
                            'Medium-Low'=>'#fef3c7','Medium-Medium'=>'#fed7aa','Medium-High'=>'#fecaca',
                            'High-Low'=>'#fed7aa','High-Medium'=>'#fecaca','High-High'=>'#fee2e2',
                        ];
                        foreach ($rows as $row):
                            echo '<tr><th class="bg-light small">' . $row[0] . '</th>';
                            for ($i=1; $i<=3; $i++) {
                                $key = $row[$i];
                                $cnt = $matrixData[$key] ?? 0;
                                $bg  = $colors[$key] ?? '#fff';
                                echo "<td style='background:$bg'>";
                                echo $cnt > 0 ? "<span class='badge bg-dark'>$cnt</span>" : '<span class="text-muted">0</span>';
                                echo "</td>";
                            }
                            echo '</tr>';
                        endforeach;
                        ?>
                    </tbody>
                </table>
                <div class="mt-2 text-muted small text-center">Numbers indicate count of vulnerabilities per cell</div>
            </div>
        </div>
    </div>

    <!-- Risk Distribution Chart -->
    <div class="col-md-7">
        <div class="card h-100">
            <div class="card-header bg-white fw-bold"><i class="fas fa-chart-pie me-2 text-warning"></i>Risk Distribution</div>
            <div class="card-body d-flex align-items-center justify-content-center">
                <canvas id="riskChart" style="max-height:250px"></canvas>
            </div>
        </div>
    </div>
</div>

<!-- Risk Register Table -->
<div class="card">
    <div class="card-header bg-white fw-bold">
        <i class="fas fa-list me-2 text-warning"></i>Risk Register
    </div>
    <div class="card-body p-0">
        <div class="table-responsive">
        <table class="table table-hover mb-0">
            <thead>
                <tr>
                    <th>#</th>
                    <th>Asset</th>
                    <th>Vulnerability</th>
                    <th>Category</th>
                    <th>Likelihood</th>
                    <th>Impact</th>
                    <th>Score</th>
                    <th>Risk Level</th>
                    <th>Recommendation</th>
                </tr>
            </thead>
            <tbody>
            <?php foreach ($riskData as $i => $r):
                $rl = riskLevel($r['risk_score']);
                $likColor = ['Low'=>'success','Medium'=>'warning','High'=>'danger'][$r['likelihood']];
                $impColor = ['Low'=>'success','Medium'=>'warning','High'=>'danger'][$r['impact']];
            ?>
            <tr>
                <td><?= $i+1 ?></td>
                <td>
                    <span class="fw-semibold"><?= e($r['asset_name']) ?></span><br>
                    <span class="badge bg-light text-dark border" style="font-size:10px"><?= $r['asset_type'] ?></span>
                </td>
                <td><?= e($r['vuln_name']) ?></td>
                <td class="small text-muted"><?= e($r['category']) ?></td>
                <td><span class="badge bg-<?= $likColor ?>"><?= $r['likelihood'] ?></span></td>
                <td><span class="badge bg-<?= $impColor ?>"><?= $r['impact'] ?></span></td>
                <td class="text-center fw-bold"><?= $r['risk_score'] ?></td>
                <td><span class="badge <?= $rl['badge'] ?>"><?= $rl['level'] ?></span></td>
                <td class="small" style="max-width:200px"><?= e(substr($r['recommendation'], 0, 100)) ?>...</td>
            </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
        </div>
    </div>
</div>

<?php endif; ?>

<?php
$extraScript = '<script>
const ctx = document.getElementById("riskChart");
if (ctx) {
    new Chart(ctx, {
        type: "doughnut",
        data: {
            labels: ["Critical", "High", "Medium", "Low"],
            datasets: [{
                data: [' . implode(',', array_values($countByLevel)) . '],
                backgroundColor: ["#212529","#dc3545","#ffc107","#198754"],
                borderWidth: 2,
                borderColor: "#fff"
            }]
        },
        options: {
            responsive:true,
            plugins: {
                legend: { position: "right" }
            }
        }
    });
}
</script>';
?>
<?php include __DIR__ . '/../../includes/footer.php'; ?>

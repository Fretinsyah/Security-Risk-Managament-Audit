<?php
require_once __DIR__ . '/../../includes/functions.php';
requireLogin();
$db = getDB();
$user = currentUser();
$pageTitle = 'Threat & Vulnerability';

// Get organizations
$orgsQuery = ($user['role'] === 'auditee')
    ? $db->prepare("SELECT * FROM organizations WHERE user_id = ? ORDER BY name")
    : $db->query("SELECT o.*, u.name as owner_name FROM organizations o JOIN users u ON o.user_id = u.id ORDER BY o.name");
if ($user['role'] === 'auditee') $orgsQuery->execute([$user['id']]);
$orgs = $orgsQuery->fetchAll();

$selectedOrg = (int)($_GET['org_id'] ?? ($orgs[0]['id'] ?? 0));
$selectedAsset = (int)($_GET['asset_id'] ?? 0);

// Handle form
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    $org_id = (int)$_POST['org_id'];
    $asset_id = (int)$_POST['asset_id'];

    if ($action === 'assign_vulns') {
        $vulnIds = $_POST['vuln_ids'] ?? [];
        $likelihoods = $_POST['likelihoods'] ?? [];
        $impacts = $_POST['impacts'] ?? [];

        // Remove old entries
        $db->prepare("DELETE FROM asset_vulnerabilities WHERE asset_id = ?")->execute([$asset_id]);

        foreach ($vulnIds as $idx => $vId) {
            $l = $likelihoods[$vId] ?? 'Medium';
            $i = $impacts[$vId] ?? 'Medium';
            $score = calcRiskScore($l, $i);
            $level = riskLevel($score)['level'];
            $stmt = $db->prepare("INSERT INTO asset_vulnerabilities (asset_id, vuln_id, likelihood, impact, risk_score, risk_level) VALUES (?,?,?,?,?,?)");
            $stmt->execute([$asset_id, $vId, $l, $i, $score, $level]);
        }

        // Auto-generate audit checklist items
        foreach ($vulnIds as $vId) {
            $vuln = $db->prepare("SELECT * FROM vulnerabilities WHERE id = ?");
            $vuln->execute([$vId]);
            $vuln = $vuln->fetch();
            if ($vuln && $vuln['audit_checklist_item']) {
                // Find matching control
                $ctrl = $db->prepare("SELECT id FROM audit_controls WHERE related_vuln_id = ? LIMIT 1");
                $ctrl->execute([$vId]);
                $ctrlRow = $ctrl->fetch();
                if ($ctrlRow) {
                    $exists = $db->prepare("SELECT id FROM audit_results WHERE org_id=? AND control_id=?");
                    $exists->execute([$org_id, $ctrlRow['id']]);
                    if (!$exists->fetch()) {
                        $db->prepare("INSERT INTO audit_results (org_id, control_id, auditor_id, status) VALUES (?,?,?,'Non-Compliant')")
                           ->execute([$org_id, $ctrlRow['id'], $user['id']]);
                    }
                }
            }
        }

        flashMessage("Vulnerabilities assigned and audit checklist auto-updated!");
        header("Location: index.php?org_id=$org_id&asset_id=$asset_id"); exit;
    }

    if ($action === 'delete_vuln') {
        $id = (int)$_POST['av_id'];
        $db->prepare("DELETE FROM asset_vulnerabilities WHERE id = ?")->execute([$id]);
        flashMessage("Vulnerability removed.", "warning");
        header("Location: index.php?org_id=$org_id&asset_id=$asset_id"); exit;
    }
}

// Fetch assets for selected org
$assets = [];
if ($selectedOrg) {
    $stmt = $db->prepare("SELECT * FROM assets WHERE org_id = ? ORDER BY name");
    $stmt->execute([$selectedOrg]);
    $assets = $stmt->fetchAll();
    if (!$selectedAsset && $assets) $selectedAsset = $assets[0]['id'];
}

// Fetch vulnerabilities library (grouped)
$allVulns = $db->query("SELECT * FROM vulnerabilities ORDER BY category, name")->fetchAll();
$vulnsByCategory = [];
foreach ($allVulns as $v) $vulnsByCategory[$v['category']][] = $v;

// Fetch already-assigned vulns for selected asset
$assignedVulns = [];
if ($selectedAsset) {
    $stmt = $db->prepare("
        SELECT av.*, v.name as vuln_name, v.category, v.impact_description, v.recommendation, v.nist_function
        FROM asset_vulnerabilities av
        JOIN vulnerabilities v ON av.vuln_id = v.id
        WHERE av.asset_id = ?
        ORDER BY av.risk_score DESC
    ");
    $stmt->execute([$selectedAsset]);
    $assignedVulns = $stmt->fetchAll();
}
$assignedVulnIds = array_column($assignedVulns, 'vuln_id');
?>
<?php include __DIR__ . '/../../includes/header.php'; ?>

<div class="page-header">
    <div>
        <h1><i class="fas fa-bug me-2 text-danger"></i>Threat & Vulnerability Identification</h1>
        <p class="text-muted mb-0 small">OWASP-Based Vulnerability Assessment</p>
    </div>
</div>

<!-- Filters -->
<div class="card mb-4">
    <div class="card-body">
        <form method="GET" class="row g-2">
            <div class="col-md-4">
                <label class="form-label fw-semibold mb-1">Organization</label>
                <select name="org_id" class="form-select" onchange="this.form.submit()">
                    <?php foreach ($orgs as $o): ?>
                    <option value="<?= $o['id'] ?>" <?= $o['id'] == $selectedOrg ? 'selected':'' ?>><?= e($o['name']) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-md-4">
                <label class="form-label fw-semibold mb-1">Asset</label>
                <select name="asset_id" class="form-select" onchange="this.form.submit()">
                    <option value="">-- Select Asset --</option>
                    <?php foreach ($assets as $a): ?>
                    <option value="<?= $a['id'] ?>" <?= $a['id'] == $selectedAsset ? 'selected':'' ?>><?= e($a['name']) ?> (<?= $a['type'] ?>)</option>
                    <?php endforeach; ?>
                </select>
                <input type="hidden" name="org_id" value="<?= $selectedOrg ?>">
            </div>
        </form>
    </div>
</div>

<?php if (!$selectedAsset): ?>
<div class="alert alert-info"><i class="fas fa-info-circle me-2"></i>Select an organization and asset to begin vulnerability identification.</div>
<?php else: ?>

<div class="row g-4">
    <!-- LEFT: Vulnerability Selector -->
    <div class="col-lg-6">
        <div class="card">
            <div class="card-header bg-danger text-white">
                <i class="fas fa-crosshairs me-2"></i>Select Detected/Suspected Vulnerabilities
            </div>
            <div class="card-body" style="max-height:600px;overflow-y:auto">
                <form method="POST" id="vulnForm">
                    <input type="hidden" name="action" value="assign_vulns">
                    <input type="hidden" name="org_id" value="<?= $selectedOrg ?>">
                    <input type="hidden" name="asset_id" value="<?= $selectedAsset ?>">

                    <?php foreach ($vulnsByCategory as $category => $vulns): ?>
                    <div class="mb-3">
                        <div class="fw-bold text-muted small text-uppercase border-bottom pb-1 mb-2">
                            <?= e($category) ?>
                        </div>
                        <?php foreach ($vulns as $v): ?>
                        <div class="vuln-item border rounded p-2 mb-2 <?= in_array($v['id'], $assignedVulnIds) ? 'border-danger bg-danger bg-opacity-10' : 'bg-white' ?>">
                            <div class="d-flex align-items-start gap-2">
                                <input type="checkbox" name="vuln_ids[]" value="<?= $v['id'] ?>"
                                    id="v<?= $v['id'] ?>"
                                    class="form-check-input mt-1 vuln-check"
                                    <?= in_array($v['id'], $assignedVulnIds) ? 'checked' : '' ?>
                                    onchange="toggleLikImp(this, <?= $v['id'] ?>)">
                                <div class="flex-grow-1">
                                    <label class="form-check-label fw-semibold small" for="v<?= $v['id'] ?>">
                                        <?= e($v['name']) ?>
                                    </label>
                                    <div class="text-muted small"><?= e(substr($v['impact_description'], 0, 80)) ?>...</div>
                                    <div class="vuln-controls mt-2 <?= in_array($v['id'], $assignedVulnIds) ? '' : 'd-none' ?>" id="ctrl<?= $v['id'] ?>">
                                        <div class="row g-1">
                                            <div class="col-6">
                                                <label class="small">Likelihood</label>
                                                <select name="likelihoods[<?= $v['id'] ?>]" class="form-select form-select-sm">
                                                    <?php foreach (['Low','Medium','High'] as $opt): ?>
                                                    <?php $sel = ''; foreach($assignedVulns as $av) if($av['vuln_id']==$v['id']) $sel=$av['likelihood']; ?>
                                                    <option <?= ($sel ?: $v['default_likelihood']) === $opt ? 'selected':'' ?>><?= $opt ?></option>
                                                    <?php endforeach; ?>
                                                </select>
                                            </div>
                                            <div class="col-6">
                                                <label class="small">Impact</label>
                                                <select name="impacts[<?= $v['id'] ?>]" class="form-select form-select-sm">
                                                    <?php foreach (['Low','Medium','High'] as $opt): ?>
                                                    <?php $sel2 = ''; foreach($assignedVulns as $av) if($av['vuln_id']==$v['id']) $sel2=$av['impact']; ?>
                                                    <option <?= ($sel2 ?: $v['default_impact']) === $opt ? 'selected':'' ?>><?= $opt ?></option>
                                                    <?php endforeach; ?>
                                                </select>
                                            </div>
                                        </div>
                                        <span class="badge badge-<?= strtolower($v['nist_function']) ?> mt-1" style="font-size:10px">
                                            NIST: <?= $v['nist_function'] ?>
                                        </span>
                                    </div>
                                </div>
                            </div>
                        </div>
                        <?php endforeach; ?>
                    </div>
                    <?php endforeach; ?>

                    <button type="submit" class="btn btn-danger w-100">
                        <i class="fas fa-save me-2"></i>Save Vulnerability Assessment
                        <small class="d-block">(Auto-updates Audit Checklist)</small>
                    </button>
                </form>
            </div>
        </div>
    </div>

    <!-- RIGHT: Risk Results -->
    <div class="col-lg-6">
        <div class="card">
            <div class="card-header bg-white fw-bold">
                <i class="fas fa-chart-bar me-2 text-danger"></i>
                Risk Results for Asset
            </div>
            <div class="card-body">
                <?php if (empty($assignedVulns)): ?>
                <div class="text-center text-muted py-5">
                    <i class="fas fa-check-circle fa-3x mb-3 text-success"></i>
                    <p>No vulnerabilities assigned yet.<br>Select from the left panel.</p>
                </div>
                <?php else: ?>
                <?php foreach ($assignedVulns as $av):
                    $rl = riskLevel($av['risk_score']);
                ?>
                <div class="finding-card <?= strtolower($rl['level']) ?> mb-3">
                    <div class="d-flex justify-content-between align-items-start">
                        <div>
                            <div class="fw-bold"><?= e($av['vuln_name']) ?></div>
                            <div class="small text-muted"><?= e($av['category']) ?></div>
                        </div>
                        <span class="badge <?= $rl['badge'] ?> ms-2">
                            Risk <?= $rl['level'] ?> (<?= $av['risk_score'] ?>)
                        </span>
                    </div>
                    <div class="mt-2 small">
                        <span class="me-3"><b>Likelihood:</b> <?= $av['likelihood'] ?></span>
                        <span><b>Impact:</b> <?= $av['impact'] ?></span>
                    </div>
                    <div class="text-muted small mt-1"><?= e($av['impact_description']) ?></div>
                    <div class="mt-2">
                        <span class="badge" style="background:#e0e7ff;color:#3730a3;font-size:10px">
                            NIST: <?= $av['nist_function'] ?>
                        </span>
                        <form method="POST" class="d-inline float-end">
                            <input type="hidden" name="action" value="delete_vuln">
                            <input type="hidden" name="av_id" value="<?= $av['id'] ?>">
                            <input type="hidden" name="org_id" value="<?= $selectedOrg ?>">
                            <input type="hidden" name="asset_id" value="<?= $selectedAsset ?>">
                            <button class="btn btn-xs btn-outline-danger" style="font-size:10px;padding:1px 6px" data-confirm="Remove this vulnerability?">
                                <i class="fas fa-times"></i>
                            </button>
                        </form>
                    </div>
                </div>
                <?php endforeach; ?>
                <?php endif; ?>
            </div>
        </div>

        <!-- Risk Formula Info -->
        <div class="card mt-3">
            <div class="card-body">
                <h6 class="fw-bold"><i class="fas fa-calculator me-1"></i>Risk Calculation Formula</h6>
                <div class="text-center my-2">
                    <span class="badge bg-primary fs-6 px-3 py-2">Risk Score = Likelihood × Impact</span>
                </div>
                <table class="table table-sm table-bordered text-center mt-2">
                    <thead class="table-light"><tr><th>Score</th><th>Level</th></tr></thead>
                    <tbody>
                        <tr><td>1–2</td><td><span class="badge bg-success">Low</span></td></tr>
                        <tr><td>3–4</td><td><span class="badge bg-warning text-dark">Medium</span></td></tr>
                        <tr><td>5–6</td><td><span class="badge bg-danger">High</span></td></tr>
                        <tr><td>7–9</td><td><span class="badge bg-dark">Critical</span></td></tr>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>
<?php endif; ?>

<script>
function toggleLikImp(checkbox, id) {
    const ctrl = document.getElementById('ctrl' + id);
    const item = checkbox.closest('.vuln-item');
    if (checkbox.checked) {
        ctrl.classList.remove('d-none');
        item.classList.add('border-danger','bg-danger','bg-opacity-10');
    } else {
        ctrl.classList.add('d-none');
        item.classList.remove('border-danger','bg-danger','bg-opacity-10');
    }
}
</script>

<?php include __DIR__ . '/../../includes/footer.php'; ?>

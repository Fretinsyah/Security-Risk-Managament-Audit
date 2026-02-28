<?php
require_once __DIR__ . '/../../includes/functions.php';
requireLogin();
$db = getDB();
$user = currentUser();
$pageTitle = 'Asset Inventory';

// Get organizations for filter
$orgsQuery = ($user['role'] === 'auditee')
    ? $db->prepare("SELECT * FROM organizations WHERE user_id = ? ORDER BY name")
    : $db->prepare("SELECT o.*, u.name as owner_name FROM organizations o JOIN users u ON o.user_id = u.id ORDER BY o.name");
if ($user['role'] === 'auditee') {
    $orgsQuery->execute([$user['id']]);
} else {
    $orgsQuery->execute();
}
$orgs = $orgsQuery->fetchAll();

$selectedOrg = (int)($_GET['org_id'] ?? ($orgs[0]['id'] ?? 0));

// Handle form actions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    $org_id = (int)$_POST['org_id'];

    if ($action === 'create' || $action === 'edit') {
        $name   = trim($_POST['name']);
        $owner  = trim($_POST['owner']);
        $loc    = trim($_POST['location']);
        $type   = $_POST['type'];
        $conf   = $_POST['cia_confidentiality'];
        $integ  = $_POST['cia_integrity'];
        $avail  = $_POST['cia_availability'];
        $score  = assetCriticalityScore($conf, $integ, $avail);

        if ($action === 'create') {
            $stmt = $db->prepare("INSERT INTO assets (org_id, name, owner, location, type, cia_confidentiality, cia_integrity, cia_availability, criticality_score) VALUES (?,?,?,?,?,?,?,?,?)");
            $stmt->execute([$org_id, $name, $owner, $loc, $type, $conf, $integ, $avail, $score]);
            flashMessage("Asset '$name' added. Criticality Score: $score");
        } else {
            $id = (int)$_POST['asset_id'];
            $stmt = $db->prepare("UPDATE assets SET name=?,owner=?,location=?,type=?,cia_confidentiality=?,cia_integrity=?,cia_availability=?,criticality_score=? WHERE id=?");
            $stmt->execute([$name, $owner, $loc, $type, $conf, $integ, $avail, $score, $id]);
            flashMessage("Asset updated.");
        }
        header("Location: index.php?org_id=$org_id"); exit;
    }

    if ($action === 'delete') {
        $id = (int)$_POST['asset_id'];
        $db->prepare("DELETE FROM assets WHERE id = ?")->execute([$id]);
        flashMessage("Asset deleted.", "warning");
        header("Location: index.php?org_id=$org_id"); exit;
    }
}

// Fetch assets
$assets = [];
if ($selectedOrg) {
    $stmt = $db->prepare("SELECT * FROM assets WHERE org_id = ? ORDER BY criticality_score DESC");
    $stmt->execute([$selectedOrg]);
    $assets = $stmt->fetchAll();
}

$selectedOrgData = null;
foreach ($orgs as $o) {
    if ($o['id'] == $selectedOrg) { $selectedOrgData = $o; break; }
}
?>
<?php include __DIR__ . '/../../includes/header.php'; ?>

<div class="page-header">
    <h1><i class="fas fa-server me-2 text-primary"></i>Asset Inventory</h1>
    <?php if ($selectedOrg): ?>
    <button class="btn btn-primary btn-sm" data-bs-toggle="modal" data-bs-target="#addAssetModal">
        <i class="fas fa-plus me-1"></i>Add Asset
    </button>
    <?php endif; ?>
</div>

<!-- Org Selector -->
<div class="card mb-4">
    <div class="card-body">
        <form method="GET" class="row g-2 align-items-end">
            <div class="col-md-5">
                <label class="form-label fw-semibold mb-1">Select Organization</label>
                <select name="org_id" class="form-select" onchange="this.form.submit()">
                    <option value="">-- Select Organization --</option>
                    <?php foreach ($orgs as $o): ?>
                    <option value="<?= $o['id'] ?>" <?= $o['id'] == $selectedOrg ? 'selected' : '' ?>>
                        <?= e($o['name']) ?> [<?= e($o['exposure_level']) ?>]
                    </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <?php if ($selectedOrgData): ?>
            <div class="col-md-7">
                <div class="d-flex gap-3 align-items-center">
                    <span class="badge bg-primary"><?= e($selectedOrgData['sector']) ?></span>
                    <span class="text-muted small"><?= number_format($selectedOrgData['employees']) ?> employees</span>
                    <span class="badge bg-<?= ['Low'=>'success','Medium'=>'warning','High'=>'danger','Critical'=>'dark'][$selectedOrgData['exposure_level']] ?>">
                        <?= $selectedOrgData['exposure_level'] ?> Exposure
                    </span>
                </div>
            </div>
            <?php endif; ?>
        </form>
    </div>
</div>

<?php if (!$selectedOrg): ?>
<div class="alert alert-info"><i class="fas fa-info-circle me-2"></i>Please select an organization above.</div>
<?php elseif (empty($assets)): ?>
<div class="card text-center p-5">
    <i class="fas fa-server fa-4x text-muted mb-3"></i>
    <h5>No Assets Registered</h5>
    <p class="text-muted">Register your organization's assets to begin risk assessment.</p>
    <button class="btn btn-primary mx-auto" style="max-width:200px" data-bs-toggle="modal" data-bs-target="#addAssetModal">Add Asset</button>
</div>
<?php else: ?>

<!-- Asset Summary Stats -->
<div class="row g-3 mb-4">
    <?php
    $totalAssets = count($assets);
    $highCrit = count(array_filter($assets, fn($a) => $a['criticality_score'] >= 2.5));
    $types = array_count_values(array_column($assets, 'type'));
    ?>
    <div class="col-md-3">
        <div class="stat-card bg-primary">
            <div class="stat-value"><?= $totalAssets ?></div>
            <div class="stat-label">Total Assets</div>
            <div class="stat-icon"><i class="fas fa-server"></i></div>
        </div>
    </div>
    <div class="col-md-3">
        <div class="stat-card bg-danger">
            <div class="stat-value"><?= $highCrit ?></div>
            <div class="stat-label">High Criticality</div>
            <div class="stat-icon"><i class="fas fa-exclamation-triangle"></i></div>
        </div>
    </div>
    <div class="col-md-6">
        <div class="card h-100">
            <div class="card-body py-2">
                <p class="small fw-bold text-muted mb-2">ASSET TYPES</p>
                <?php foreach ($types as $type => $cnt): ?>
                <div class="d-flex align-items-center gap-2 mb-1">
                    <span class="small text-muted" style="width:100px"><?= $type ?></span>
                    <div class="progress flex-grow-1" style="height:6px">
                        <div class="progress-bar" style="width:<?= ($cnt/$totalAssets)*100 ?>%"></div>
                    </div>
                    <span class="small"><?= $cnt ?></span>
                </div>
                <?php endforeach; ?>
            </div>
        </div>
    </div>
</div>

<div class="card">
    <div class="card-header bg-white">Asset Register — <?= e($selectedOrgData['name'] ?? '') ?></div>
    <div class="card-body p-0">
        <table class="table table-hover mb-0">
            <thead>
                <tr>
                    <th>Asset Name</th><th>Owner</th><th>Location</th><th>Type</th>
                    <th>C</th><th>I</th><th>A</th>
                    <th>Criticality</th><th>Actions</th>
                </tr>
            </thead>
            <tbody>
            <?php foreach ($assets as $a):
                $score = $a['criticality_score'];
                $sc = $score >= 2.5 ? 'danger' : ($score >= 1.5 ? 'warning' : 'success');
            ?>
            <tr>
                <td class="fw-semibold"><?= e($a['name']) ?></td>
                <td><?= e($a['owner']) ?></td>
                <td class="text-muted small"><?= e($a['location']) ?></td>
                <td><span class="badge bg-light text-dark border"><?= $a['type'] ?></span></td>
                <td><?php ciaCell($a['cia_confidentiality']); ?></td>
                <td><?php ciaCell($a['cia_integrity']); ?></td>
                <td><?php ciaCell($a['cia_availability']); ?></td>
                <td>
                    <span class="badge bg-<?= $sc ?>"><?= $score ?></span>
                </td>
                <td>
                    <button class="btn btn-xs btn-outline-primary" style="font-size:11px;padding:2px 8px"
                        onclick="editAsset(<?= htmlspecialchars(json_encode($a), ENT_QUOTES) ?>)">
                        <i class="fas fa-edit"></i>
                    </button>
                    <form method="POST" class="d-inline">
                        <input type="hidden" name="action" value="delete">
                        <input type="hidden" name="asset_id" value="<?= $a['id'] ?>">
                        <input type="hidden" name="org_id" value="<?= $selectedOrg ?>">
                        <button class="btn btn-xs btn-outline-danger" style="font-size:11px;padding:2px 8px"
                            data-confirm="Delete asset '<?= e($a['name']) ?>'?">
                            <i class="fas fa-trash"></i>
                        </button>
                    </form>
                </td>
            </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>
<?php endif; ?>

<!-- Add/Edit Asset Modal -->
<div class="modal fade" id="addAssetModal" tabindex="-1">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="assetModalTitle">Register Asset</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form method="POST">
                <input type="hidden" name="action" id="assetAction" value="create">
                <input type="hidden" name="asset_id" id="assetId" value="">
                <input type="hidden" name="org_id" value="<?= $selectedOrg ?>">
                <div class="modal-body">
                    <div class="row g-3">
                        <div class="col-md-6">
                            <label class="form-label fw-semibold">Asset Name *</label>
                            <input type="text" name="name" id="aName" class="form-control" placeholder="e.g. Student Database" required>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label fw-semibold">Owner *</label>
                            <input type="text" name="owner" id="aOwner" class="form-control" placeholder="e.g. IT Department" required>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label fw-semibold">Location *</label>
                            <input type="text" name="location" id="aLocation" class="form-control" placeholder="e.g. Cloud Server / Server Room A" required>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label fw-semibold">Asset Type *</label>
                            <select name="type" id="aType" class="form-select" required>
                                <option value="Application">Application</option>
                                <option value="Server">Server</option>
                                <option value="Data">Data</option>
                                <option value="Network">Network</option>
                                <option value="Endpoint">Endpoint</option>
                            </select>
                        </div>
                        <div class="col-12">
                            <label class="form-label fw-semibold">CIA Values</label>
                            <div class="row g-2">
                                <?php
                                $ciaFields = [
                                    ['cia_confidentiality','aC','Confidentiality','🔒'],
                                    ['cia_integrity','aI','Integrity','✅'],
                                    ['cia_availability','aA','Availability','⚡'],
                                ];
                                foreach ($ciaFields as [$field, $id, $label, $icon]):
                                ?>
                                <div class="col-md-4">
                                    <label class="form-label small"><?= $icon ?> <?= $label ?></label>
                                    <select name="<?= $field ?>" id="<?= $id ?>" class="form-select">
                                        <option value="Low">Low</option>
                                        <option value="Medium" selected>Medium</option>
                                        <option value="High">High</option>
                                    </select>
                                </div>
                                <?php endforeach; ?>
                            </div>
                            <div class="alert alert-light border mt-2 small mb-0">
                                <i class="fas fa-calculator me-1"></i>
                                Criticality Score = Average(C + I + A) — Low=1, Medium=2, High=3
                            </div>
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-primary">Save Asset</button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
function editAsset(a) {
    document.getElementById('assetAction').value = 'edit';
    document.getElementById('assetId').value = a.id;
    document.getElementById('aName').value = a.name;
    document.getElementById('aOwner').value = a.owner;
    document.getElementById('aLocation').value = a.location;
    document.getElementById('aType').value = a.type;
    document.getElementById('aC').value = a.cia_confidentiality;
    document.getElementById('aI').value = a.cia_integrity;
    document.getElementById('aA').value = a.cia_availability;
    document.getElementById('assetModalTitle').textContent = 'Edit Asset';
    new bootstrap.Modal(document.getElementById('addAssetModal')).show();
}
</script>

<?php include __DIR__ . '/../../includes/footer.php'; ?>

<?php
function ciaCell($val) {
    $c = $val === 'High' ? 'danger' : ($val === 'Medium' ? 'warning' : 'success');
    echo "<span class='badge bg-$c' style='font-size:10px'>$val</span>";
}
?>

<?php
$pageTitle = 'Asset Inventory';
require_once __DIR__ . '/../includes/header.php';

$orgFilter = isset($_GET['org_id']) ? (int)$_GET['org_id'] : 0;
$msg = '';

// Handle POST
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';

    if ($action === 'add') {
        $orgId   = (int)$_POST['organization_id'];
        $name    = sanitize($_POST['asset_name']);
        $owner   = sanitize($_POST['owner']);
        $loc     = sanitize($_POST['location']);
        $type    = sanitize($_POST['asset_type']);
        $ciaC    = sanitize($_POST['cia_c']);
        $ciaI    = sanitize($_POST['cia_i']);
        $ciaA    = sanitize($_POST['cia_a']);
        $uid     = $user['id'];

        // Calculate criticality score (CIA: High=3, Medium=2, Low=1)
        $map = ['Low'=>1,'Medium'=>2,'High'=>3];
        $score = (($map[$ciaC] + $map[$ciaI] + $map[$ciaA]) / 9) * 100;
        $score = round($score, 2);

        $db = getDB();
        $stmt = $db->prepare("INSERT INTO assets (organization_id,asset_name,owner,location,asset_type,cia_confidentiality,cia_integrity,cia_availability,criticality_score,created_by) VALUES (?,?,?,?,?,?,?,?,?,?)");
        $stmt->bind_param('isssssssdi', $orgId, $name, $owner, $loc, $type, $ciaC, $ciaI, $ciaA, $score, $uid);
        $stmt->execute();
        $msg = '<div class="alert alert-success">Asset added successfully! Criticality score: <strong>' . $score . '%</strong></div>';
    }

    if ($action === 'delete') {
        $id = (int)$_POST['id'];
        $db = getDB();
        $db->query("DELETE FROM assets WHERE id = $id");
        $msg = '<div class="alert alert-success">Asset deleted.</div>';
    }
}

$orgs   = fetchAll("SELECT * FROM organizations ORDER BY name");
$where  = $orgFilter ? "WHERE a.organization_id = $orgFilter" : "";
$assets = fetchAll("SELECT a.*, o.name as org_name FROM assets a LEFT JOIN organizations o ON a.organization_id = o.id $where ORDER BY a.criticality_score DESC");
?>

<?= $msg ?>

<div class="d-flex justify-content-between align-items-center mb-3">
    <div class="d-flex align-items-center gap-2">
        <form method="GET" class="d-flex gap-2 align-items-center">
            <select name="org_id" class="form-select form-select-sm" onchange="this.form.submit()">
                <option value="">All Organizations</option>
                <?php foreach ($orgs as $o): ?>
                <option value="<?= $o['id'] ?>" <?= $orgFilter == $o['id'] ? 'selected' : '' ?>><?= htmlspecialchars($o['name']) ?></option>
                <?php endforeach; ?>
            </select>
        </form>
        <span class="text-muted small"><?= count($assets) ?> assets</span>
    </div>
    <button class="btn btn-primary btn-sm" data-bs-toggle="modal" data-bs-target="#addAssetModal">
        <i class="bi bi-plus-lg me-1"></i> Add Asset
    </button>
</div>

<div class="card">
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table table-hover mb-0">
                <thead><tr>
                    <th class="ps-3">Asset Name</th>
                    <th>Organization</th>
                    <th>Type</th>
                    <th>Owner</th>
                    <th>Location</th>
                    <th>CIA (C/I/A)</th>
                    <th>Criticality</th>
                    <th>Actions</th>
                </tr></thead>
                <tbody>
                <?php if (empty($assets)): ?>
                <tr><td colspan="8" class="text-center text-muted py-4">No assets registered.</td></tr>
                <?php else: foreach ($assets as $a): ?>
                <tr>
                    <td class="ps-3"><strong><?= htmlspecialchars($a['asset_name']) ?></strong></td>
                    <td class="small text-muted"><?= htmlspecialchars($a['org_name']) ?></td>
                    <td><span class="badge bg-light text-dark border"><?= $a['asset_type'] ?></span></td>
                    <td><?= htmlspecialchars($a['owner']) ?></td>
                    <td class="small"><?= htmlspecialchars($a['location']) ?></td>
                    <td>
                        <?php
                        $cMap = ['Low'=>'success','Medium'=>'warning','High'=>'danger'];
                        foreach (['cia_confidentiality','cia_integrity','cia_availability'] as $cia):
                            echo '<span class="badge bg-' . ($cMap[$a[$cia]] ?? 'secondary') . ' me-1">' . substr($a[$cia],0,1) . '</span>';
                        endforeach;
                        ?>
                    </td>
                    <td>
                        <?php
                        $cs = $a['criticality_score'];
                        $cc = $cs >= 78 ? 'danger' : ($cs >= 56 ? 'warning' : 'success');
                        ?>
                        <div class="d-flex align-items-center gap-2">
                            <div class="progress flex-grow-1" style="height:6px;width:70px">
                                <div class="progress-bar bg-<?= $cc ?>" style="width:<?= $cs ?>%"></div>
                            </div>
                            <small class="fw-bold"><?= $cs ?>%</small>
                        </div>
                    </td>
                    <td>
                        <a href="<?= BASE_PATH ?>/modules/vulnerabilities.php?asset_id=<?= $a['id'] ?>" class="btn btn-sm btn-outline-warning me-1" title="Map Vulnerabilities">
                            <i class="bi bi-bug"></i>
                        </a>
                        <form method="POST" class="d-inline">
                            <input type="hidden" name="action" value="delete">
                            <input type="hidden" name="id" value="<?= $a['id'] ?>">
                            <?php if ($orgFilter): ?><input type="hidden" name="org_id" value="<?= $orgFilter ?>">
                            <?php endif; ?>
                            <button type="submit" class="btn btn-sm btn-outline-danger btn-delete"><i class="bi bi-trash"></i></button>
                        </form>
                    </td>
                </tr>
                <?php endforeach; endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<!-- Add Asset Modal -->
<div class="modal fade" id="addAssetModal" tabindex="-1">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title"><i class="bi bi-server me-2"></i>Add Asset</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form method="POST">
                <input type="hidden" name="action" value="add">
                <div class="modal-body">
                    <div class="row g-3">
                        <div class="col-md-6">
                            <label class="form-label">Organization *</label>
                            <select name="organization_id" class="form-select" required>
                                <option value="">— Select —</option>
                                <?php foreach ($orgs as $o): ?>
                                <option value="<?= $o['id'] ?>" <?= $orgFilter == $o['id'] ? 'selected' : '' ?>><?= htmlspecialchars($o['name']) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Asset Name *</label>
                            <input type="text" name="asset_name" class="form-control" required placeholder="e.g. Student Database Server">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Owner / Department *</label>
                            <input type="text" name="owner" class="form-control" required placeholder="e.g. IT Department">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Location *</label>
                            <input type="text" name="location" class="form-control" required placeholder="e.g. Cloud Server / Data Center">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Asset Type *</label>
                            <select name="asset_type" class="form-select" required>
                                <option value="">— Select —</option>
                                <option>Application</option>
                                <option>Server</option>
                                <option>Data</option>
                                <option>Network</option>
                                <option>Endpoint</option>
                                <option>Cloud</option>
                            </select>
                        </div>
                    </div>
                    <hr>
                    <p class="fw-semibold small mb-2">CIA Triad Values <small class="text-muted">(determines criticality score)</small></p>
                    <div class="row g-3">
                        <?php foreach (['cia_c'=>'Confidentiality','cia_i'=>'Integrity','cia_a'=>'Availability'] as $k => $label): ?>
                        <div class="col-md-4">
                            <label class="form-label"><?= $label ?> *</label>
                            <select name="<?= $k ?>" class="form-select" required>
                                <option value="">— Select —</option>
                                <option value="Low">Low</option>
                                <option value="Medium">Medium</option>
                                <option value="High">High</option>
                            </select>
                        </div>
                        <?php endforeach; ?>
                    </div>
                    <div class="alert alert-info small mt-3 py-2">
                        <i class="bi bi-info-circle me-1"></i> Criticality score = average of CIA values (High=3, Medium=2, Low=1). Higher score means more critical asset.
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-light" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-primary">Add Asset</button>
                </div>
            </form>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>

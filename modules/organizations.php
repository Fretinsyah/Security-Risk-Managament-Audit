<?php
$pageTitle = 'Organizations';
require_once __DIR__ . '/../includes/header.php';

$msg = '';

// Handle POST
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';

    if ($action === 'add') {
        $name     = sanitize($_POST['name']);
        $sector   = sanitize($_POST['sector']);
        $numEmp   = (int)$_POST['num_employees'];
        $sysType  = implode(',', array_map('sanitize', $_POST['system_type'] ?? []));
        $uid      = $user['id'];

        // Calculate exposure level
        $exposure = 'Low';
        if ($numEmp > 500) $exposure = 'High';
        elseif ($numEmp > 100) $exposure = 'Medium';
        if (strpos($sysType, 'cloud') !== false || strpos($sysType, 'web') !== false) {
            if ($exposure === 'Low') $exposure = 'Medium';
            elseif ($exposure === 'Medium') $exposure = 'High';
        }

        $db = getDB();
        $stmt = $db->prepare("INSERT INTO organizations (name, sector, num_employees, system_type, exposure_level, created_by) VALUES (?,?,?,?,?,?)");
        $stmt->bind_param('ssissi', $name, $sector, $numEmp, $sysType, $exposure, $uid);
        $stmt->execute();
        $newId = $db->insert_id;

        // If auditee, link to their account
        if (isAuditee()) {
            $db->query("UPDATE users SET organization_id = $newId WHERE id = {$user['id']}");
            $_SESSION['org_id'] = $newId;
        }
        $msg = '<div class="alert alert-success">Organization added successfully!</div>';
    }

    if ($action === 'delete' && isAdmin()) {
        $id = (int)$_POST['id'];
        $db = getDB();
        $db->query("DELETE FROM organizations WHERE id = $id");
        $msg = '<div class="alert alert-success">Organization deleted.</div>';
    }
}

$orgs = fetchAll("SELECT o.*, u.full_name as creator FROM organizations o LEFT JOIN users u ON o.created_by = u.id ORDER BY o.created_at DESC");
?>

<?= $msg ?>

<div class="d-flex justify-content-between align-items-center mb-3">
    <div class="text-muted small"><?= count($orgs) ?> organizations registered</div>
    <?php if (!isAuditee() || empty($orgs)): ?>
    <button class="btn btn-primary btn-sm" data-bs-toggle="modal" data-bs-target="#addOrgModal">
        <i class="bi bi-plus-lg me-1"></i> Add Organization
    </button>
    <?php endif; ?>
</div>

<!-- Organizations Table -->
<div class="card">
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table table-hover mb-0">
                <thead><tr>
                    <th class="ps-3">#</th>
                    <th>Organization</th>
                    <th>Sector</th>
                    <th>Employees</th>
                    <th>System Type</th>
                    <th>Exposure</th>
                    <th>Added By</th>
                    <th>Actions</th>
                </tr></thead>
                <tbody>
                <?php if (empty($orgs)): ?>
                <tr><td colspan="8" class="text-center text-muted py-4">No organizations yet. <a href="#" data-bs-toggle="modal" data-bs-target="#addOrgModal">Add one</a>.</td></tr>
                <?php else: foreach ($orgs as $i => $org): ?>
                <tr>
                    <td class="ps-3 text-muted"><?= $i + 1 ?></td>
                    <td><strong><?= htmlspecialchars($org['name']) ?></strong></td>
                    <td><?= htmlspecialchars($org['sector']) ?></td>
                    <td><?= number_format($org['num_employees']) ?></td>
                    <td>
                        <?php foreach (explode(',', $org['system_type']) as $st): ?>
                        <span class="badge bg-light text-dark border me-1"><?= ucfirst(trim($st)) ?></span>
                        <?php endforeach; ?>
                    </td>
                    <td>
                        <?php $ec = ['Low'=>'success','Medium'=>'warning','High'=>'danger','Critical'=>'dark'][$org['exposure_level']] ?? 'secondary'; ?>
                        <span class="badge bg-<?= $ec ?>"><?= $org['exposure_level'] ?></span>
                    </td>
                    <td class="text-muted small"><?= htmlspecialchars($org['creator'] ?? '-') ?></td>
                    <td>
                        <a href="<?= BASE_PATH ?>/modules/assets.php?org_id=<?= $org['id'] ?>" class="btn btn-sm btn-outline-primary me-1">
                            <i class="bi bi-server"></i> Assets
                        </a>
                        <?php if (isAdmin()): ?>
                        <form method="POST" class="d-inline">
                            <input type="hidden" name="action" value="delete">
                            <input type="hidden" name="id" value="<?= $org['id'] ?>">
                            <button type="submit" class="btn btn-sm btn-outline-danger btn-delete">
                                <i class="bi bi-trash"></i>
                            </button>
                        </form>
                        <?php endif; ?>
                    </td>
                </tr>
                <?php endforeach; endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<!-- Add Org Modal -->
<div class="modal fade" id="addOrgModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title"><i class="bi bi-building me-2"></i>Add Organization</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form method="POST">
                <input type="hidden" name="action" value="add">
                <div class="modal-body">
                    <div class="mb-3">
                        <label class="form-label">Organization Name *</label>
                        <input type="text" name="name" class="form-control" required placeholder="e.g. Universitas ABC">
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Business Sector *</label>
                        <select name="sector" class="form-select" required>
                            <option value="">— Select Sector —</option>
                            <option>Education</option>
                            <option>Healthcare</option>
                            <option>Finance / Banking</option>
                            <option>Government</option>
                            <option>Retail / E-Commerce</option>
                            <option>Manufacturing</option>
                            <option>Telecommunications</option>
                            <option>Technology</option>
                            <option>Others</option>
                        </select>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Number of Employees *</label>
                        <input type="number" name="num_employees" class="form-control" required min="1" placeholder="e.g. 500">
                    </div>
                    <div class="mb-3">
                        <label class="form-label">System Types (select all that apply) *</label>
                        <div class="d-flex flex-wrap gap-2">
                            <?php foreach (['web','mobile','internal_network','cloud'] as $st): ?>
                            <div class="form-check">
                                <input class="form-check-input" type="checkbox" name="system_type[]" value="<?= $st ?>" id="st_<?= $st ?>">
                                <label class="form-check-label" for="st_<?= $st ?>"><?= ucwords(str_replace('_',' ',$st)) ?></label>
                            </div>
                            <?php endforeach; ?>
                        </div>
                    </div>
                    <div class="alert alert-info small py-2">
                        <i class="bi bi-info-circle me-1"></i> Exposure level is automatically calculated based on employee count and system types.
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-light" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-primary">Add Organization</button>
                </div>
            </form>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>

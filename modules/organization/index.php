<?php
require_once __DIR__ . '/../../includes/functions.php';
requireLogin();
$db = getDB();
$user = currentUser();
$pageTitle = 'Organization Profile';

// Get current org for this user
$org = null;
if ($user['role'] === 'admin' || $user['role'] === 'auditor') {
    // Auditors/admins see all
    $orgs = $db->query("SELECT o.*, u.name as owner_name FROM organizations o JOIN users u ON o.user_id = u.id ORDER BY o.created_at DESC")->fetchAll();
} else {
    $orgs = $db->prepare("SELECT o.*, u.name as owner_name FROM organizations o JOIN users u ON o.user_id = u.id WHERE o.user_id = ?");
    $orgs->execute([$user['id']]);
    $orgs = $orgs->fetchAll();
}

// Handle form
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';

    if ($action === 'create' || $action === 'edit') {
        $name       = trim($_POST['name']);
        $sector     = trim($_POST['sector']);
        $employees  = (int)$_POST['employees'];
        $sysTypes   = isset($_POST['system_type']) ? implode(',', $_POST['system_type']) : '';
        $exposure   = exposureLevel($employees, $sysTypes);

        if ($action === 'create') {
            $stmt = $db->prepare("INSERT INTO organizations (user_id, name, sector, employees, system_type, exposure_level) VALUES (?,?,?,?,?,?)");
            $stmt->execute([$user['id'], $name, $sector, $employees, $sysTypes, $exposure]);
            flashMessage("Organization '$name' created! Exposure level: $exposure");
        } else {
            $id = (int)$_POST['org_id'];
            $stmt = $db->prepare("UPDATE organizations SET name=?, sector=?, employees=?, system_type=?, exposure_level=? WHERE id=?");
            $stmt->execute([$name, $sector, $employees, $sysTypes, $exposure, $id]);
            flashMessage("Organization updated. Exposure: $exposure");
        }
        header('Location: index.php'); exit;
    }

    if ($action === 'delete') {
        $id = (int)$_POST['org_id'];
        $db->prepare("DELETE FROM organizations WHERE id = ?")->execute([$id]);
        flashMessage("Organization deleted.", "warning");
        header('Location: index.php'); exit;
    }
}
?>
<?php include __DIR__ . '/../../includes/header.php'; ?>

<div class="page-header">
    <h1><i class="fas fa-building me-2 text-primary"></i>Organization Profile</h1>
    <button class="btn btn-primary btn-sm" data-bs-toggle="modal" data-bs-target="#addOrgModal">
        <i class="fas fa-plus me-1"></i>Add Organization
    </button>
</div>

<?php if (empty($orgs)): ?>
<div class="card text-center p-5">
    <i class="fas fa-building fa-4x text-muted mb-3"></i>
    <h5>No Organization Yet</h5>
    <p class="text-muted">Start by creating an organization profile to determine system exposure level.</p>
    <button class="btn btn-primary mx-auto" style="max-width:200px" data-bs-toggle="modal" data-bs-target="#addOrgModal">
        Create Organization
    </button>
</div>
<?php else: ?>
<div class="row g-3">
    <?php foreach ($orgs as $o): ?>
    <?php
        $expColor = ['Low'=>'success','Medium'=>'warning','High'=>'danger','Critical'=>'dark'][$o['exposure_level']] ?? 'secondary';
    ?>
    <div class="col-md-6 col-xl-4">
        <div class="card h-100">
            <div class="card-header bg-white d-flex align-items-center justify-content-between">
                <span class="fw-bold"><?= e($o['name']) ?></span>
                <span class="badge bg-<?= $expColor ?>">
                    Exposure: <?= e($o['exposure_level']) ?>
                </span>
            </div>
            <div class="card-body">
                <table class="table table-sm table-borderless mb-0">
                    <tr>
                        <td class="text-muted fw-semibold" style="width:130px">Sector</td>
                        <td><?= e($o['sector']) ?></td>
                    </tr>
                    <tr>
                        <td class="text-muted fw-semibold">Employees</td>
                        <td><?= number_format($o['employees']) ?></td>
                    </tr>
                    <tr>
                        <td class="text-muted fw-semibold">System Types</td>
                        <td>
                            <?php foreach (explode(',', $o['system_type']) as $st): ?>
                            <span class="badge bg-light text-dark border me-1"><?= ucfirst(trim($st)) ?></span>
                            <?php endforeach; ?>
                        </td>
                    </tr>
                    <tr>
                        <td class="text-muted fw-semibold">Owner</td>
                        <td><?= e($o['owner_name']) ?></td>
                    </tr>
                    <tr>
                        <td class="text-muted fw-semibold">Created</td>
                        <td class="small"><?= date('d M Y', strtotime($o['created_at'])) ?></td>
                    </tr>
                </table>
            </div>
            <div class="card-footer bg-white d-flex gap-2">
                <button class="btn btn-sm btn-outline-primary" 
                    onclick="editOrg(<?= htmlspecialchars(json_encode($o), ENT_QUOTES) ?>)">
                    <i class="fas fa-edit me-1"></i>Edit
                </button>
                <form method="POST" class="d-inline">
                    <input type="hidden" name="action" value="delete">
                    <input type="hidden" name="org_id" value="<?= $o['id'] ?>">
                    <button class="btn btn-sm btn-outline-danger" data-confirm="Delete this organization? All assets and audits will also be deleted.">
                        <i class="fas fa-trash me-1"></i>Delete
                    </button>
                </form>
            </div>
        </div>
    </div>
    <?php endforeach; ?>
</div>
<?php endif; ?>

<!-- Add/Edit Org Modal -->
<div class="modal fade" id="addOrgModal" tabindex="-1">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="orgModalTitle">Add Organization</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form method="POST">
                <input type="hidden" name="action" id="orgAction" value="create">
                <input type="hidden" name="org_id" id="orgId" value="">
                <div class="modal-body">
                    <div class="row g-3">
                        <div class="col-md-6">
                            <label class="form-label fw-semibold">Organization Name <span class="text-danger">*</span></label>
                            <input type="text" name="name" id="orgName" class="form-control" placeholder="e.g. Universitas ABC" required>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label fw-semibold">Business Sector <span class="text-danger">*</span></label>
                            <select name="sector" id="orgSector" class="form-select" required>
                                <option value="">Select sector...</option>
                                <option value="Education">Education</option>
                                <option value="Healthcare">Healthcare</option>
                                <option value="Finance & Banking">Finance & Banking</option>
                                <option value="Government">Government</option>
                                <option value="Retail & E-Commerce">Retail & E-Commerce</option>
                                <option value="Manufacturing">Manufacturing</option>
                                <option value="Technology">Technology</option>
                                <option value="Transportation">Transportation</option>
                                <option value="Other">Other</option>
                            </select>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label fw-semibold">Number of Employees <span class="text-danger">*</span></label>
                            <input type="number" name="employees" id="orgEmployees" class="form-control" min="1" placeholder="e.g. 500" required>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label fw-semibold">System Types <span class="text-danger">*</span></label>
                            <div class="border rounded p-2" id="orgSystemType">
                                <div class="form-check form-check-inline">
                                    <input class="form-check-input" type="checkbox" name="system_type[]" value="web" id="st_web">
                                    <label class="form-check-label" for="st_web">Web</label>
                                </div>
                                <div class="form-check form-check-inline">
                                    <input class="form-check-input" type="checkbox" name="system_type[]" value="mobile" id="st_mobile">
                                    <label class="form-check-label" for="st_mobile">Mobile</label>
                                </div>
                                <div class="form-check form-check-inline">
                                    <input class="form-check-input" type="checkbox" name="system_type[]" value="internal_network" id="st_net">
                                    <label class="form-check-label" for="st_net">Internal Network</label>
                                </div>
                                <div class="form-check form-check-inline">
                                    <input class="form-check-input" type="checkbox" name="system_type[]" value="cloud" id="st_cloud">
                                    <label class="form-check-label" for="st_cloud">Cloud</label>
                                </div>
                            </div>
                        </div>
                    </div>
                    <div class="alert alert-info mt-3 small mb-0">
                        <i class="fas fa-info-circle me-1"></i>
                        The system will automatically calculate <strong>Exposure Level</strong> based on employee count and system types.
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-primary">Save Organization</button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
function editOrg(org) {
    document.getElementById('orgAction').value = 'edit';
    document.getElementById('orgId').value = org.id;
    document.getElementById('orgName').value = org.name;
    document.getElementById('orgSector').value = org.sector;
    document.getElementById('orgEmployees').value = org.employees;
    document.getElementById('orgModalTitle').textContent = 'Edit Organization';
    // Set checkboxes
    ['web','mobile','internal_network','cloud'].forEach(t => {
        const cb = document.getElementById('st_' + (t === 'internal_network' ? 'net' : t));
        if (cb) cb.checked = org.system_type.includes(t);
    });
    new bootstrap.Modal(document.getElementById('addOrgModal')).show();
}
</script>

<?php include __DIR__ . '/../../includes/footer.php'; ?>

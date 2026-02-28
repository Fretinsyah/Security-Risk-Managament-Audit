<?php
require_once __DIR__ . '/../../includes/functions.php';
requireLogin();
$db = getDB();
$user = currentUser();
$pageTitle = 'Audit Checklist (NIST CSF)';

$orgsQuery = ($user['role'] === 'auditee')
    ? $db->prepare("SELECT * FROM organizations WHERE user_id = ? ORDER BY name")
    : $db->query("SELECT o.*, u.name as owner_name FROM organizations o JOIN users u ON o.user_id = u.id ORDER BY o.name");
if ($user['role'] === 'auditee') $orgsQuery->execute([$user['id']]);
$orgs = $orgsQuery->fetchAll();
$selectedOrg = (int)($_GET['org_id'] ?? ($orgs[0]['id'] ?? 0));
$filterFn    = $_GET['fn'] ?? 'all';

// Handle status update
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action  = $_POST['action'] ?? '';
    $org_id  = (int)$_POST['org_id'];

    if ($action === 'bulk_init') {
        // Initialize all controls for this org if not exist
        $allControls = $db->query("SELECT id FROM audit_controls")->fetchAll(PDO::FETCH_COLUMN);
        foreach ($allControls as $cid) {
            $exists = $db->prepare("SELECT id FROM audit_results WHERE org_id=? AND control_id=?");
            $exists->execute([$org_id, $cid]);
            if (!$exists->fetch()) {
                $db->prepare("INSERT INTO audit_results (org_id, control_id, auditor_id, status) VALUES (?,?,?,'Non-Compliant')")
                   ->execute([$org_id, $cid, $user['id']]);
            }
        }
        flashMessage("Audit checklist initialized with all NIST CSF controls.");
        header("Location: index.php?org_id=$org_id"); exit;
    }

    if ($action === 'update_status') {
        $result_id = (int)$_POST['result_id'];
        $status    = $_POST['status'];
        $notes     = trim($_POST['notes'] ?? '');
        $validStatuses = ['Compliant','Partially Compliant','Non-Compliant','Not Applicable'];
        if (in_array($status, $validStatuses)) {
            $stmt = $db->prepare("UPDATE audit_results SET status=?, notes=?, auditor_id=? WHERE id=?");
            $stmt->execute([$status, $notes, $user['id'], $result_id]);
            flashMessage("Control status updated to '$status'.");
        }
        header("Location: index.php?org_id=$org_id&fn=$filterFn"); exit;
    }
}

// Fetch controls with results for this org
$results = [];
if ($selectedOrg) {
    $query = "
        SELECT ac.*, ar.id as result_id, ar.status, ar.notes, ar.auditor_id,
               u.name as auditor_name
        FROM audit_controls ac
        LEFT JOIN audit_results ar ON ac.id = ar.control_id AND ar.org_id = ?
        LEFT JOIN users u ON ar.auditor_id = u.id
        " . ($filterFn !== 'all' ? "WHERE ac.nist_function = ?" : "") . "
        ORDER BY ac.nist_function, ac.control_id
    ";
    $stmt = $db->prepare($query);
    $filterFn !== 'all' ? $stmt->execute([$selectedOrg, $filterFn]) : $stmt->execute([$selectedOrg]);
    $results = $stmt->fetchAll();
}

// Group by NIST function
$grouped = [];
foreach ($results as $r) $grouped[$r['nist_function']][] = $r;

$fnColors = [
    'Identify' => ['color'=>'primary',  'icon'=>'fas fa-search',         'badge'=>'badge-identify'],
    'Protect'  => ['color'=>'success',  'icon'=>'fas fa-shield-alt',     'badge'=>'badge-protect'],
    'Detect'   => ['color'=>'warning',  'icon'=>'fas fa-eye',            'badge'=>'badge-detect'],
    'Respond'  => ['color'=>'danger',   'icon'=>'fas fa-fire-extinguisher','badge'=>'badge-respond'],
    'Recover'  => ['color'=>'purple',   'icon'=>'fas fa-undo',           'badge'=>'badge-recover'],
];
?>
<?php include __DIR__ . '/../../includes/header.php'; ?>

<div class="page-header">
    <div>
        <h1><i class="fas fa-clipboard-check me-2 text-primary"></i>Audit Checklist</h1>
        <p class="text-muted mb-0 small">NIST Cybersecurity Framework — Identify · Protect · Detect · Respond · Recover</p>
    </div>
</div>

<!-- Org Selector & Filters -->
<div class="card mb-4">
    <div class="card-body">
        <form method="GET" class="row g-2 align-items-end">
            <div class="col-md-4">
                <label class="form-label fw-semibold mb-1">Organization</label>
                <select name="org_id" class="form-select" onchange="this.form.submit()">
                    <?php foreach ($orgs as $o): ?>
                    <option value="<?= $o['id'] ?>" <?= $o['id'] == $selectedOrg ? 'selected':'' ?>><?= e($o['name']) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-md-5">
                <label class="form-label fw-semibold mb-1">Filter by NIST Function</label>
                <div class="d-flex flex-wrap gap-1">
                    <?php foreach (['all','Identify','Protect','Detect','Respond','Recover'] as $fn): ?>
                    <a href="?org_id=<?= $selectedOrg ?>&fn=<?= $fn ?>"
                       class="btn btn-sm <?= $filterFn === $fn ? 'btn-primary' : 'btn-outline-secondary' ?>">
                       <?= ucfirst($fn) ?>
                    </a>
                    <?php endforeach; ?>
                </div>
            </div>
            <?php if ($selectedOrg && empty($results)): ?>
            <div class="col-md-3">
                <form method="POST" class="d-inline">
                    <input type="hidden" name="action" value="bulk_init">
                    <input type="hidden" name="org_id" value="<?= $selectedOrg ?>">
                    <button class="btn btn-warning w-100">
                        <i class="fas fa-magic me-1"></i>Initialize All Controls
                    </button>
                </form>
            </div>
            <?php endif; ?>
        </form>
    </div>
</div>

<?php if ($selectedOrg && !empty($results)):
    // Compliance stats
    $total = count(array_filter($results, fn($r) => $r['status'] !== 'Not Applicable' && $r['status'] !== null));
    $compliant = count(array_filter($results, fn($r) => $r['status'] === 'Compliant'));
    $pct = $total > 0 ? round($compliant/$total*100,1) : 0;
?>

<!-- Quick Stats -->
<div class="row g-3 mb-4">
    <?php foreach ($grouped as $fn => $controls):
        $fnTotal = count(array_filter($controls, fn($r) => $r['status'] !== 'Not Applicable' && $r['status'] !== null));
        $fnComp  = count(array_filter($controls, fn($r) => $r['status'] === 'Compliant'));
        $fnPct   = $fnTotal > 0 ? round($fnComp/$fnTotal*100) : 0;
        $cfg = $fnColors[$fn] ?? ['color'=>'secondary','icon'=>'fas fa-circle','badge'=>''];
    ?>
    <div class="col-md-2 col-sm-4">
        <div class="card text-center py-3">
            <i class="<?= $cfg['icon'] ?> fa-lg text-<?= $cfg['color'] === 'purple' ? 'dark' : $cfg['color'] ?> mb-1"></i>
            <div class="fw-bold small"><?= $fn ?></div>
            <div class="fs-5 fw-bold <?= $fnPct >= 70 ? 'text-success' : ($fnPct >= 40 ? 'text-warning' : 'text-danger') ?>">
                <?= $fnPct ?>%
            </div>
            <div class="small text-muted"><?= $fnComp ?>/<?= $fnTotal ?></div>
        </div>
    </div>
    <?php endforeach; ?>
    <div class="col-md-2 col-sm-4">
        <div class="card text-center py-3 border-primary">
            <i class="fas fa-bullseye fa-lg text-primary mb-1"></i>
            <div class="fw-bold small">Overall</div>
            <div class="fs-5 fw-bold <?= $pct >= 70 ? 'text-success' : ($pct >= 40 ? 'text-warning' : 'text-danger') ?>">
                <?= $pct ?>%
            </div>
            <div class="small text-muted"><?= $compliant ?>/<?= $total ?></div>
        </div>
    </div>
</div>

<!-- Controls by Function -->
<?php foreach ($grouped as $fn => $controls):
    $cfg = $fnColors[$fn] ?? ['color'=>'secondary','icon'=>'fas fa-circle','badge'=>''];
?>
<div class="card mb-4">
    <div class="card-header bg-white d-flex align-items-center gap-2">
        <span class="badge <?= $cfg['badge'] ?> px-3 py-2">
            <i class="<?= $cfg['icon'] ?> me-1"></i><?= $fn ?>
        </span>
        <span class="text-muted small"><?= count($controls) ?> controls</span>
    </div>
    <div class="card-body p-0">
        <table class="table table-hover mb-0">
            <thead>
                <tr><th style="width:100px">Control ID</th><th>Control Name</th><th>Description</th><th style="width:160px">Status</th><th>Notes</th><th style="width:80px">Action</th></tr>
            </thead>
            <tbody>
            <?php foreach ($controls as $ctrl):
                $status = $ctrl['status'] ?? 'Not Started';
                $statusClass = [
                    'Compliant'          => 'status-compliant',
                    'Partially Compliant'=> 'status-partial',
                    'Non-Compliant'      => 'status-noncompliant',
                    'Not Applicable'     => 'status-na',
                ][$status] ?? '';
            ?>
            <tr class="nist-<?= strtolower($fn) ?>">
                <td><span class="badge bg-light text-dark border fw-bold"><?= e($ctrl['control_id']) ?></span></td>
                <td class="fw-semibold small"><?= e($ctrl['control_name']) ?></td>
                <td class="small text-muted"><?= e($ctrl['description']) ?></td>
                <td>
                    <?php if ($ctrl['result_id']): ?>
                    <span class="badge <?= $statusClass ?> small" style="font-size:10px"><?= $status ?></span>
                    <?php else: ?>
                    <span class="text-muted small">Not started</span>
                    <?php endif; ?>
                </td>
                <td class="small text-muted"><?= e(substr($ctrl['notes'] ?? '', 0, 50)) ?></td>
                <td>
                    <button class="btn btn-xs btn-outline-primary" style="font-size:11px;padding:2px 8px"
                        onclick="openAudit(<?= htmlspecialchars(json_encode([
                            'result_id' => $ctrl['result_id'],
                            'control_id'=> $ctrl['id'],
                            'org_id'    => $selectedOrg,
                            'name'      => $ctrl['control_name'],
                            'status'    => $ctrl['status'] ?? 'Non-Compliant',
                            'notes'     => $ctrl['notes'] ?? '',
                        ]), ENT_QUOTES) ?>)">
                        <i class="fas fa-edit"></i>
                    </button>
                </td>
            </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>
<?php endforeach; ?>

<?php else: ?>
<div class="alert alert-info">
    <i class="fas fa-info-circle me-2"></i>
    <?php if (!$selectedOrg): ?>
    Please select an organization.
    <?php else: ?>
    No audit controls initialized yet.
    <form method="POST" class="d-inline ms-2">
        <input type="hidden" name="action" value="bulk_init">
        <input type="hidden" name="org_id" value="<?= $selectedOrg ?>">
        <button class="btn btn-sm btn-warning"><i class="fas fa-magic me-1"></i>Initialize All Controls</button>
    </form>
    <?php endif; ?>
</div>
<?php endif; ?>

<!-- Edit Modal -->
<div class="modal fade" id="auditModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="auditModalTitle">Update Control Status</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form method="POST" id="auditForm">
                <input type="hidden" name="action" id="auditAction" value="update_status">
                <input type="hidden" name="org_id" value="<?= $selectedOrg ?>">
                <input type="hidden" name="result_id" id="auditResultId">
                <input type="hidden" name="control_id" id="auditControlId">
                <div class="modal-body">
                    <div class="mb-3">
                        <label class="form-label fw-semibold">Compliance Status</label>
                        <select name="status" id="auditStatus" class="form-select">
                            <option value="Compliant">✅ Compliant</option>
                            <option value="Partially Compliant">⚠️ Partially Compliant</option>
                            <option value="Non-Compliant" selected>❌ Non-Compliant</option>
                            <option value="Not Applicable">— Not Applicable</option>
                        </select>
                    </div>
                    <div class="mb-3">
                        <label class="form-label fw-semibold">Auditor Notes / Evidence Description</label>
                        <textarea name="notes" id="auditNotes" class="form-control" rows="3" placeholder="Describe the evidence found or reason for status..."></textarea>
                    </div>
                    <div class="alert alert-info small mb-0">
                        <i class="fas fa-paperclip me-1"></i>
                        After saving, go to <strong>Evidence</strong> module to upload supporting documents.
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-primary">Save Status</button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
function openAudit(data) {
    if (data.result_id) {
        document.getElementById('auditResultId').value = data.result_id;
        document.getElementById('auditAction').value = 'update_status';
    } else {
        // Need to init first
        document.getElementById('auditResultId').value = '';
        document.getElementById('auditAction').value = 'update_status';
    }
    document.getElementById('auditControlId').value = data.control_id;
    document.getElementById('auditModalTitle').textContent = data.name;
    document.getElementById('auditStatus').value = data.status || 'Non-Compliant';
    document.getElementById('auditNotes').value = data.notes || '';
    // If no result_id, init first
    if (!data.result_id) {
        // auto-init via hidden form
        const form = document.getElementById('auditForm');
        form.onsubmit = function(e) {
            if (!data.result_id) {
                // Do init via AJAX-like approach: append init action
                document.getElementById('auditAction').value = 'init_and_update';
            }
        };
    }
    new bootstrap.Modal(document.getElementById('auditModal')).show();
}
</script>

<?php include __DIR__ . '/../../includes/footer.php'; ?>

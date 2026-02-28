<?php
$pageTitle = 'Audit Findings';
require_once __DIR__ . '/../includes/header.php';

$msg = '';
$orgFilter = isset($_GET['org_id']) ? (int)$_GET['org_id'] : 0;

// Handle POST
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';

    if ($action === 'add') {
        $orgId = (int)$_POST['org_id'];
        $assetId = (int)($_POST['asset_id'] ?? 0);
        $issue = sanitize($_POST['issue']);
        $risk  = sanitize($_POST['risk_description']);
        $rec   = sanitize($_POST['recommendation']);
        $sev   = sanitize($_POST['severity']);
        $db = getDB();
        $stmt = $db->prepare("INSERT INTO audit_findings (organization_id,asset_id,issue,risk_description,recommendation,severity,generated_by) VALUES (?,?,?,?,?,?,'manual')");
        $stmt->bind_param('iissss', $orgId, $assetId, $issue, $risk, $rec, $sev);
        $stmt->execute();
        $msg = '<div class="alert alert-success">Finding added.</div>';
    }

    if ($action === 'update_status') {
        $id     = (int)$_POST['id'];
        $status = sanitize($_POST['status']);
        getDB()->query("UPDATE audit_findings SET status='$status' WHERE id=$id");
        $msg = '<div class="alert alert-success">Status updated.</div>';
    }

    if ($action === 'delete') {
        $id = (int)$_POST['id'];
        getDB()->query("DELETE FROM audit_findings WHERE id=$id");
        $msg = '<div class="alert alert-success">Finding deleted.</div>';
    }

    if ($action === 'generate') {
        $orgId = (int)$_POST['org_id'];
        $db    = getDB();

        // Generate from non-compliant audit results
        $nonComps = fetchAll("SELECT ar.*, ac.control_name, ac.description, ac.function_area
            FROM audit_results ar JOIN audit_controls ac ON ar.audit_control_id=ac.id
            WHERE ar.organization_id=$orgId AND ar.status='Non-Compliant'");

        $count = 0;
        foreach ($nonComps as $nc) {
            $issue = sanitize("Non-Compliant: {$nc['control_name']} ({$nc['function_area']})");
            $rec   = sanitize($nc['description']);
            $exists = fetchOne("SELECT id FROM audit_findings WHERE organization_id=$orgId AND issue='$issue'");
            if (!$exists) {
                $db->query("INSERT INTO audit_findings (organization_id,issue,risk_description,recommendation,severity,generated_by)
                    VALUES ($orgId,'$issue','Control not in place per NIST CSF audit','$rec','High','system')");
                $count++;
            }
        }
        $msg = "<div class='alert alert-success'><i class='bi bi-check-circle me-2'></i>Generated $count new findings from non-compliant controls.</div>";
    }
}

$orgs = fetchAll("SELECT * FROM organizations ORDER BY name");
$where = $orgFilter ? "WHERE af.organization_id=$orgFilter" : "";
$findings = fetchAll("SELECT af.*, o.name as org_name, a.asset_name
    FROM audit_findings af
    LEFT JOIN organizations o ON af.organization_id=o.id
    LEFT JOIN assets a ON af.asset_id=a.id
    $where ORDER BY FIELD(af.severity,'Critical','High','Medium','Low'), af.created_at DESC");

$stats = [
    'total'    => count($findings),
    'open'     => count(array_filter($findings, fn($f) => $f['status']==='Open')),
    'critical' => count(array_filter($findings, fn($f) => $f['severity']==='Critical')),
    'resolved' => count(array_filter($findings, fn($f) => $f['status']==='Resolved')),
];
$assets = $orgFilter ? fetchAll("SELECT * FROM assets WHERE organization_id=$orgFilter ORDER BY asset_name") : [];
?>

<?= $msg ?>

<div class="d-flex justify-content-between align-items-center mb-3 flex-wrap gap-2">
    <form method="GET" class="d-flex gap-2 align-items-center">
        <select name="org_id" class="form-select form-select-sm" onchange="this.form.submit()">
            <option value="">All Organizations</option>
            <?php foreach ($orgs as $o): ?>
            <option value="<?= $o['id'] ?>" <?= $orgFilter == $o['id'] ? 'selected' : '' ?>><?= htmlspecialchars($o['name']) ?></option>
            <?php endforeach; ?>
        </select>
    </form>
    <div class="d-flex gap-2">
        <?php if ($orgFilter): ?>
        <form method="POST">
            <input type="hidden" name="action" value="generate">
            <input type="hidden" name="org_id" value="<?= $orgFilter ?>">
            <button type="submit" class="btn btn-sm btn-outline-warning">
                <i class="bi bi-magic me-1"></i> Auto-Generate from Audit
            </button>
        </form>
        <?php endif; ?>
        <button class="btn btn-primary btn-sm" data-bs-toggle="modal" data-bs-target="#addFindingModal">
            <i class="bi bi-plus-lg me-1"></i> Add Finding
        </button>
    </div>
</div>

<!-- Stats -->
<div class="row g-3 mb-4">
    <div class="col-6 col-sm-3">
        <div class="stat-card">
            <div class="stat-icon" style="background:#dbeafe;color:#1e40af"><i class="bi bi-list-check"></i></div>
            <div><h3><?= $stats['total'] ?></h3><p>Total Findings</p></div>
        </div>
    </div>
    <div class="col-6 col-sm-3">
        <div class="stat-card">
            <div class="stat-icon" style="background:#fef3c7;color:#d97706"><i class="bi bi-exclamation-circle"></i></div>
            <div><h3><?= $stats['open'] ?></h3><p>Open</p></div>
        </div>
    </div>
    <div class="col-6 col-sm-3">
        <div class="stat-card">
            <div class="stat-icon" style="background:#f3e8ff;color:#9333ea"><i class="bi bi-radioactive"></i></div>
            <div><h3><?= $stats['critical'] ?></h3><p>Critical</p></div>
        </div>
    </div>
    <div class="col-6 col-sm-3">
        <div class="stat-card">
            <div class="stat-icon" style="background:#d1fae5;color:#16a34a"><i class="bi bi-check-circle"></i></div>
            <div><h3><?= $stats['resolved'] ?></h3><p>Resolved</p></div>
        </div>
    </div>
</div>

<!-- Findings Table -->
<div class="card">
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table table-hover mb-0">
                <thead><tr>
                    <th class="ps-3">Issue</th>
                    <th>Organization</th>
                    <th>Asset</th>
                    <th>Risk</th>
                    <th>Recommendation</th>
                    <th>Severity</th>
                    <th>Source</th>
                    <th>Status</th>
                    <th>Actions</th>
                </tr></thead>
                <tbody>
                <?php if (empty($findings)): ?>
                <tr><td colspan="9" class="text-center text-muted py-4">No findings yet.</td></tr>
                <?php else: foreach ($findings as $f):
                    $sc = ['Low'=>'success','Medium'=>'warning','High'=>'danger','Critical'=>'dark'][$f['severity']] ?? 'secondary';
                    $ss = ['Open'=>'warning text-dark','In Progress'=>'info','Resolved'=>'success'][$f['status']] ?? 'secondary';
                ?>
                <tr>
                    <td class="ps-3" style="max-width:180px"><strong class="small"><?= htmlspecialchars($f['issue']) ?></strong></td>
                    <td class="small text-muted"><?= htmlspecialchars($f['org_name'] ?? '-') ?></td>
                    <td class="small text-muted"><?= htmlspecialchars($f['asset_name'] ?? '-') ?></td>
                    <td class="small" style="max-width:150px"><?= htmlspecialchars(substr($f['risk_description'],0,60)) ?>...</td>
                    <td class="small" style="max-width:150px"><?= htmlspecialchars(substr($f['recommendation'],0,60)) ?>...</td>
                    <td><span class="badge bg-<?= $sc ?>"><?= $f['severity'] ?></span></td>
                    <td><span class="badge bg-light text-dark border"><?= ucfirst($f['generated_by']) ?></span></td>
                    <td>
                        <form method="POST" class="d-inline">
                            <input type="hidden" name="action" value="update_status">
                            <input type="hidden" name="id" value="<?= $f['id'] ?>">
                            <select name="status" class="form-select form-select-sm" onchange="this.form.submit()" style="width:130px">
                                <?php foreach (['Open','In Progress','Resolved'] as $st): ?>
                                <option <?= $f['status'] === $st ? 'selected' : '' ?>><?= $st ?></option>
                                <?php endforeach; ?>
                            </select>
                        </form>
                    </td>
                    <td>
                        <form method="POST" class="d-inline">
                            <input type="hidden" name="action" value="delete">
                            <input type="hidden" name="id" value="<?= $f['id'] ?>">
                            <button class="btn btn-sm btn-outline-danger btn-delete"><i class="bi bi-trash"></i></button>
                        </form>
                    </td>
                </tr>
                <?php endforeach; endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<!-- Add Finding Modal -->
<div class="modal fade" id="addFindingModal" tabindex="-1">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title"><i class="bi bi-exclamation-triangle me-2"></i>Add Audit Finding</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form method="POST">
                <input type="hidden" name="action" value="add">
                <div class="modal-body">
                    <div class="row g-3">
                        <div class="col-md-6">
                            <label class="form-label">Organization *</label>
                            <select name="org_id" class="form-select" required id="findingOrgSelect">
                                <option value="">— Select —</option>
                                <?php foreach ($orgs as $o): ?>
                                <option value="<?= $o['id'] ?>" <?= $orgFilter == $o['id'] ? 'selected' : '' ?>><?= htmlspecialchars($o['name']) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Affected Asset</label>
                            <select name="asset_id" class="form-select">
                                <option value="">— None / General —</option>
                                <?php foreach ($assets as $a): ?>
                                <option value="<?= $a['id'] ?>"><?= htmlspecialchars($a['asset_name']) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-12">
                            <label class="form-label">Issue *</label>
                            <input type="text" name="issue" class="form-control" required placeholder="e.g. Database server does not enforce strong password policy">
                        </div>
                        <div class="col-12">
                            <label class="form-label">Risk Description *</label>
                            <textarea name="risk_description" class="form-control" rows="2" required placeholder="e.g. Unauthorized access to academic records..."></textarea>
                        </div>
                        <div class="col-12">
                            <label class="form-label">Recommendation *</label>
                            <textarea name="recommendation" class="form-control" rows="2" required placeholder="e.g. Implement password policy enforcing minimum 8 characters..."></textarea>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label">Severity *</label>
                            <select name="severity" class="form-select" required>
                                <option>Low</option>
                                <option>Medium</option>
                                <option selected>High</option>
                                <option>Critical</option>
                            </select>
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-light" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-primary">Add Finding</button>
                </div>
            </form>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>

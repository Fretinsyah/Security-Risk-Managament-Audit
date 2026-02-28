<?php
require_once __DIR__ . '/../../includes/functions.php';
requireLogin();
$db = getDB();
$user = currentUser();
$pageTitle = 'Audit Findings';

$orgsQuery = ($user['role'] === 'auditee')
    ? $db->prepare("SELECT * FROM organizations WHERE user_id = ? ORDER BY name")
    : $db->query("SELECT o.*, u.name as owner_name FROM organizations o JOIN users u ON o.user_id = u.id ORDER BY o.name");
if ($user['role'] === 'auditee') $orgsQuery->execute([$user['id']]);
$orgs = $orgsQuery->fetchAll();
$selectedOrg = (int)($_GET['org_id'] ?? ($orgs[0]['id'] ?? 0));

// Handle actions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    $org_id = (int)$_POST['org_id'];

    if ($action === 'auto_generate') {
        // Auto-generate findings from non-compliant controls + high risks
        $generated = 0;

        // From non-compliant audit controls
        $stmt = $db->prepare("
            SELECT ar.*, ac.control_name, ac.nist_function, ac.description as ctrl_desc
            FROM audit_results ar
            JOIN audit_controls ac ON ar.control_id = ac.id
            WHERE ar.org_id = ? AND ar.status IN ('Non-Compliant','Partially Compliant')
        ");
        $stmt->execute([$org_id]);
        $nonComps = $stmt->fetchAll();

        foreach ($nonComps as $nc) {
            // Check if finding already exists for this control
            $exists = $db->prepare("SELECT id FROM audit_findings WHERE org_id=? AND control_id=?");
            $exists->execute([$org_id, $nc['control_id']]);
            if ($exists->fetch()) continue;

            $severity = $nc['status'] === 'Non-Compliant' ? 'High' : 'Medium';
            $issue = "Control '{$nc['control_name']}' [{$nc['nist_function']}] is {$nc['status']}.";
            $risk  = "Failure to implement this control increases cybersecurity risk in the {$nc['nist_function']} function. " . $nc['ctrl_desc'];
            $rec   = "Review and implement the control '{$nc['control_name']}'. Provide evidence of implementation to the auditor.";

            $db->prepare("INSERT INTO audit_findings (org_id, control_id, issue, risk_description, recommendation, severity, status, created_by) VALUES (?,?,?,?,?,?,?,?)")
               ->execute([$org_id, $nc['control_id'], $issue, $risk, $rec, $severity, 'Open', $user['id']]);
            $generated++;
        }

        // From high/critical asset vulnerabilities
        $stmt = $db->prepare("
            SELECT av.*, a.name as asset_name, v.name as vuln_name, v.recommendation, v.impact_description
            FROM asset_vulnerabilities av
            JOIN assets a ON av.asset_id = a.id
            JOIN vulnerabilities v ON av.vuln_id = v.id
            WHERE a.org_id = ? AND av.risk_level IN ('High','Critical')
        ");
        $stmt->execute([$org_id]);
        $highRisks = $stmt->fetchAll();

        foreach ($highRisks as $hr) {
            $exists = $db->prepare("SELECT id FROM audit_findings WHERE org_id=? AND asset_id=? AND issue LIKE ?");
            $exists->execute([$org_id, $hr['asset_id'], '%'.$hr['vuln_name'].'%']);
            if ($exists->fetch()) continue;

            $severity = $hr['risk_level'] === 'Critical' ? 'Critical' : 'High';
            $issue = "Asset '{$hr['asset_name']}' is vulnerable to {$hr['vuln_name']} (Risk: {$hr['risk_level']}).";
            $risk  = $hr['impact_description'];
            $rec   = $hr['recommendation'];

            $db->prepare("INSERT INTO audit_findings (org_id, asset_id, issue, risk_description, recommendation, severity, status, created_by) VALUES (?,?,?,?,?,?,?,?)")
               ->execute([$org_id, $hr['asset_id'], $issue, $risk, $rec, $severity, 'Open', $user['id']]);
            $generated++;
        }

        flashMessage("$generated audit findings generated automatically.");
        header("Location: index.php?org_id=$org_id"); exit;
    }

    if ($action === 'create') {
        $issue  = trim($_POST['issue']);
        $risk   = trim($_POST['risk_description']);
        $rec    = trim($_POST['recommendation']);
        $sev    = $_POST['severity'];
        $asset  = (int)($_POST['asset_id'] ?? 0) ?: null;
        $ctrl   = (int)($_POST['control_id'] ?? 0) ?: null;

        $db->prepare("INSERT INTO audit_findings (org_id, asset_id, control_id, issue, risk_description, recommendation, severity, status, created_by) VALUES (?,?,?,?,?,?,?,'Open',?)")
           ->execute([$org_id, $asset, $ctrl, $issue, $risk, $rec, $sev, $user['id']]);
        flashMessage("Finding added.");
        header("Location: index.php?org_id=$org_id"); exit;
    }

    if ($action === 'update_status') {
        $fid    = (int)$_POST['finding_id'];
        $status = $_POST['status'];
        $db->prepare("UPDATE audit_findings SET status=? WHERE id=?")->execute([$status, $fid]);
        flashMessage("Finding status updated.");
        header("Location: index.php?org_id=$org_id"); exit;
    }

    if ($action === 'delete') {
        $fid = (int)$_POST['finding_id'];
        $db->prepare("DELETE FROM audit_findings WHERE id=?")->execute([$fid]);
        flashMessage("Finding deleted.", "warning");
        header("Location: index.php?org_id=$org_id"); exit;
    }
}

// Fetch findings
$findings = [];
if ($selectedOrg) {
    $stmt = $db->prepare("
        SELECT f.*, a.name as asset_name, ac.control_name, ac.nist_function, u.name as creator_name
        FROM audit_findings f
        LEFT JOIN assets a ON f.asset_id = a.id
        LEFT JOIN audit_controls ac ON f.control_id = ac.id
        LEFT JOIN users u ON f.created_by = u.id
        WHERE f.org_id = ?
        ORDER BY FIELD(f.severity,'Critical','High','Medium','Low'), f.created_at DESC
    ");
    $stmt->execute([$selectedOrg]);
    $findings = $stmt->fetchAll();
}

// Assets for dropdown
$assets = $selectedOrg ? $db->prepare("SELECT * FROM assets WHERE org_id = ? ORDER BY name") : null;
if ($assets) { $assets->execute([$selectedOrg]); $assets = $assets->fetchAll(); }

// Controls for dropdown
$controls = $db->query("SELECT * FROM audit_controls ORDER BY nist_function, control_id")->fetchAll();
?>
<?php include __DIR__ . '/../../includes/header.php'; ?>

<div class="page-header">
    <div>
        <h1><i class="fas fa-exclamation-triangle me-2 text-warning"></i>Audit Findings</h1>
        <p class="text-muted mb-0 small">Issues, risks, and recommendations</p>
    </div>
    <div class="d-flex gap-2">
        <?php if ($selectedOrg): ?>
        <form method="POST" class="d-inline">
            <input type="hidden" name="action" value="auto_generate">
            <input type="hidden" name="org_id" value="<?= $selectedOrg ?>">
            <button class="btn btn-warning btn-sm">
                <i class="fas fa-magic me-1"></i>Auto-Generate Findings
            </button>
        </form>
        <button class="btn btn-primary btn-sm" data-bs-toggle="modal" data-bs-target="#addFindingModal">
            <i class="fas fa-plus me-1"></i>Add Finding
        </button>
        <?php endif; ?>
    </div>
</div>

<!-- Org Selector -->
<div class="card mb-4">
    <div class="card-body">
        <form method="GET" class="row g-2">
            <div class="col-md-5">
                <select name="org_id" class="form-select" onchange="this.form.submit()">
                    <?php foreach ($orgs as $o): ?>
                    <option value="<?= $o['id'] ?>" <?= $o['id'] == $selectedOrg ? 'selected':'' ?>><?= e($o['name']) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
        </form>
    </div>
</div>

<?php if (!$selectedOrg): ?>
<div class="alert alert-info"><i class="fas fa-info-circle me-2"></i>Please select an organization.</div>
<?php elseif (empty($findings)): ?>
<div class="card text-center p-5">
    <i class="fas fa-clipboard-check fa-4x text-muted mb-3"></i>
    <h5>No Findings Yet</h5>
    <p class="text-muted">Click <strong>Auto-Generate Findings</strong> to automatically create findings from non-compliant controls and high-risk vulnerabilities.</p>
</div>
<?php else: ?>

<!-- Summary -->
<?php
$bySeverity = ['Critical'=>0,'High'=>0,'Medium'=>0,'Low'=>0];
$byStatus = ['Open'=>0,'In Progress'=>0,'Closed'=>0];
foreach ($findings as $f) { $bySeverity[$f['severity']]++; $byStatus[$f['status']]++; }
?>
<div class="row g-3 mb-4">
    <div class="col-6 col-md-3"><div class="stat-card bg-dark"><div class="stat-value"><?= $bySeverity['Critical'] ?></div><div class="stat-label">Critical</div><div class="stat-icon"><i class="fas fa-skull"></i></div></div></div>
    <div class="col-6 col-md-3"><div class="stat-card bg-danger"><div class="stat-value"><?= $bySeverity['High'] ?></div><div class="stat-label">High</div><div class="stat-icon"><i class="fas fa-exclamation-triangle"></i></div></div></div>
    <div class="col-6 col-md-3"><div class="stat-card bg-warning text-dark"><div class="stat-value"><?= $bySeverity['Medium'] ?></div><div class="stat-label">Medium</div><div class="stat-icon"><i class="fas fa-minus-circle"></i></div></div></div>
    <div class="col-6 col-md-3"><div class="stat-card bg-success"><div class="stat-value"><?= $byStatus['Closed'] ?></div><div class="stat-label">Closed</div><div class="stat-icon"><i class="fas fa-check-circle"></i></div></div></div>
</div>

<!-- Findings List -->
<?php foreach ($findings as $f):
    $sevColor = ['Critical'=>'dark','High'=>'danger','Medium'=>'warning','Low'=>'success'][$f['severity']] ?? 'secondary';
    $stIcon   = ['Open'=>'fa-exclamation-circle text-danger','In Progress'=>'fa-spinner text-warning','Closed'=>'fa-check-circle text-success'][$f['status']] ?? '';
?>
<div class="finding-card <?= strtolower($f['severity']) ?>">
    <div class="d-flex justify-content-between align-items-start">
        <div class="flex-grow-1">
            <div class="d-flex align-items-center gap-2 mb-1">
                <span class="badge bg-<?= $sevColor ?>"><?= $f['severity'] ?></span>
                <i class="fas <?= $stIcon ?>"></i>
                <span class="small text-muted"><?= $f['status'] ?></span>
                <?php if ($f['nist_function']): ?>
                <span class="badge" style="background:#e0e7ff;color:#3730a3;font-size:10px"><?= $f['nist_function'] ?></span>
                <?php endif; ?>
            </div>
            <h6 class="fw-bold mb-1"><?= e($f['issue']) ?></h6>
            <?php if ($f['asset_name']): ?>
            <div class="small text-muted mb-1"><i class="fas fa-server me-1"></i>Asset: <?= e($f['asset_name']) ?></div>
            <?php endif; ?>
            <?php if ($f['control_name']): ?>
            <div class="small text-muted mb-1"><i class="fas fa-clipboard me-1"></i>Control: <?= e($f['control_name']) ?></div>
            <?php endif; ?>
            <div class="small text-muted"><b>Risk:</b> <?= e($f['risk_description']) ?></div>
            <div class="small mt-1 text-success"><i class="fas fa-lightbulb me-1"></i><b>Recommendation:</b> <?= e($f['recommendation']) ?></div>
        </div>
        <div class="d-flex flex-column gap-1 ms-3">
            <form method="POST">
                <input type="hidden" name="action" value="update_status">
                <input type="hidden" name="org_id" value="<?= $selectedOrg ?>">
                <input type="hidden" name="finding_id" value="<?= $f['id'] ?>">
                <select name="status" class="form-select form-select-sm" onchange="this.form.submit()" style="font-size:11px;width:130px">
                    <?php foreach (['Open','In Progress','Closed'] as $s): ?>
                    <option <?= $f['status'] === $s ? 'selected':'' ?>><?= $s ?></option>
                    <?php endforeach; ?>
                </select>
            </form>
            <form method="POST">
                <input type="hidden" name="action" value="delete">
                <input type="hidden" name="org_id" value="<?= $selectedOrg ?>">
                <input type="hidden" name="finding_id" value="<?= $f['id'] ?>">
                <button class="btn btn-xs btn-outline-danger w-100" style="font-size:11px" data-confirm="Delete this finding?">
                    <i class="fas fa-trash"></i>
                </button>
            </form>
        </div>
    </div>
    <div class="text-muted mt-1" style="font-size:10px">Created by <?= e($f['creator_name']) ?> · <?= date('d M Y H:i', strtotime($f['created_at'])) ?></div>
</div>
<?php endforeach; ?>

<?php endif; ?>

<!-- Add Finding Modal -->
<div class="modal fade" id="addFindingModal" tabindex="-1">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Add Audit Finding</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form method="POST">
                <input type="hidden" name="action" value="create">
                <input type="hidden" name="org_id" value="<?= $selectedOrg ?>">
                <div class="modal-body">
                    <div class="mb-3">
                        <label class="form-label fw-semibold">Issue / Finding *</label>
                        <textarea name="issue" class="form-control" rows="2" required placeholder="e.g. Database server does not enforce strong password policy."></textarea>
                    </div>
                    <div class="row g-3">
                        <div class="col-md-6">
                            <label class="form-label fw-semibold">Risk Description *</label>
                            <textarea name="risk_description" class="form-control" rows="2" required placeholder="Describe the business risk..."></textarea>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label fw-semibold">Recommendation *</label>
                            <textarea name="recommendation" class="form-control" rows="2" required placeholder="How to fix this..."></textarea>
                        </div>
                    </div>
                    <div class="row g-3 mt-1">
                        <div class="col-md-4">
                            <label class="form-label fw-semibold">Severity</label>
                            <select name="severity" class="form-select">
                                <option value="Critical">Critical</option>
                                <option value="High" selected>High</option>
                                <option value="Medium">Medium</option>
                                <option value="Low">Low</option>
                            </select>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label fw-semibold">Related Asset</label>
                            <select name="asset_id" class="form-select">
                                <option value="">None</option>
                                <?php foreach (($assets ?? []) as $a): ?>
                                <option value="<?= $a['id'] ?>"><?= e($a['name']) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label fw-semibold">Related Control</label>
                            <select name="control_id" class="form-select">
                                <option value="">None</option>
                                <?php foreach ($controls as $c): ?>
                                <option value="<?= $c['id'] ?>">[<?= $c['nist_function'] ?>] <?= e($c['control_id']) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-primary">Add Finding</button>
                </div>
            </form>
        </div>
    </div>
</div>

<?php include __DIR__ . '/../../includes/footer.php'; ?>

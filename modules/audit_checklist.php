<?php
$pageTitle = 'NIST CSF Audit Checklist';
require_once __DIR__ . '/../includes/header.php';

$orgFilter = isset($_GET['org_id']) ? (int)$_GET['org_id'] : 0;
$msg = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';

    if ($action === 'save') {
        $orgId  = (int)$_POST['org_id'];
        $db     = getDB();
        $audits = isset($_POST['audit']) ? $_POST['audit'] : [];

        foreach ($audits as $controlId => $data) {
            $controlId = (int)$controlId;
            $status    = isset($data['status']) ? sanitize($data['status']) : 'Not Applicable';
            $notes     = isset($data['notes'])  ? sanitize($data['notes'])  : '';

            $existing = fetchOne("SELECT id FROM audit_results WHERE organization_id=$orgId AND audit_control_id=$controlId");
            if ($existing) {
                $eid = (int)$existing['id'];
                $uid = (int)$user['id'];
                $db->query("UPDATE audit_results SET status='$status', auditor_notes='$notes', audited_by=$uid, audited_at=NOW() WHERE id=$eid");
            } else {
                $uid = (int)$user['id'];
                $stmt = $db->prepare("INSERT INTO audit_results (organization_id, audit_control_id, status, auditor_notes, audited_by) VALUES (?, ?, ?, ?, ?)");
                $stmt->bind_param('iissi', $orgId, $controlId, $status, $notes, $uid);
                $stmt->execute();
            }

            // Auto-generate finding for Non-Compliant
            if ($status === 'Non-Compliant') {
                $ctrl  = fetchOne("SELECT * FROM audit_controls WHERE id=$controlId");
                if ($ctrl) {
                    $issue = $db->real_escape_string("Non-compliance: {$ctrl['control_name']}");
                    $rec   = $db->real_escape_string($ctrl['description']);
                    $exists = fetchOne("SELECT id FROM audit_findings WHERE organization_id=$orgId AND issue='$issue'");
                    if (!$exists) {
                        $db->query("INSERT INTO audit_findings (organization_id, issue, risk_description, recommendation, severity, generated_by) VALUES ($orgId, '$issue', 'Control not implemented per NIST CSF', '$rec', 'High', 'system')");
                    }
                }
            }
        }
        $msg = '<div class="alert alert-success"><i class="bi bi-check-circle me-2"></i>Audit checklist saved successfully!</div>';
    }
}

$orgs     = fetchAll("SELECT * FROM organizations ORDER BY name");
$controls = fetchAll("SELECT * FROM audit_controls ORDER BY FIELD(function_area,'Identify','Protect','Detect','Respond','Recover'), control_id");
$fnGroups = [];
foreach ($controls as $c) {
    $fnGroups[$c['function_area']][] = $c;
}

$existingResults = [];
$compPct = 0;
if ($orgFilter) {
    $rows = fetchAll("SELECT * FROM audit_results WHERE organization_id=$orgFilter");
    foreach ($rows as $r) $existingResults[(int)$r['audit_control_id']] = $r;

    $total = count($existingResults);
    $comp  = 0;
    foreach ($existingResults as $r) {
        if ($r['status'] === 'Compliant') $comp++;
    }
    $compPct = $total > 0 ? round($comp / $total * 100) : 0;
}

$fnColors = [
    'Identify' => ['#1e40af','#dbeafe'],
    'Protect'  => ['#065f46','#d1fae5'],
    'Detect'   => ['#92400e','#fef3c7'],
    'Respond'  => ['#991b1b','#fee2e2'],
    'Recover'  => ['#5b21b6','#ede9fe'],
];
?>

<?= $msg ?>

<!-- Org selector -->
<div class="row g-3 mb-3">
    <div class="col-md-5">
        <form method="GET" class="d-flex gap-2 align-items-center">
            <label class="form-label mb-0 fw-semibold small text-nowrap">Organization:</label>
            <select name="org_id" class="form-select" onchange="this.form.submit()">
                <option value="">— Select Organization —</option>
                <?php foreach ($orgs as $o): ?>
                <option value="<?= $o['id'] ?>" <?= ($orgFilter == $o['id']) ? 'selected' : '' ?>>
                    <?= htmlspecialchars($o['name']) ?>
                </option>
                <?php endforeach; ?>
            </select>
        </form>
    </div>
    <?php if ($orgFilter && !empty($existingResults)): ?>
    <div class="col-auto d-flex align-items-center">
        <?php
        $cc = $compPct >= 80 ? 'success' : ($compPct >= 60 ? 'warning' : 'danger');
        ?>
        <span class="badge bg-<?= $cc ?> fs-6">
            <i class="bi bi-percent me-1"></i><?= $compPct ?>% Compliant
        </span>
    </div>
    <?php endif; ?>
</div>

<?php if (!$orgFilter): ?>
<div class="alert alert-info">
    <i class="bi bi-info-circle me-2"></i>Please select an organization to fill in the NIST CSF audit checklist.
</div>
<?php else: ?>

<form method="POST">
    <input type="hidden" name="action" value="save">
    <input type="hidden" name="org_id" value="<?= $orgFilter ?>">

    <?php foreach ($fnGroups as $fn => $fnControls):
        $fgColor = $fnColors[$fn][0];
        $fgBg    = $fnColors[$fn][1];

        // Calculate per-function score
        $fnComp  = 0;
        $fnTotal = 0;
        foreach ($fnControls as $fc) {
            $cid = (int)$fc['id'];
            if (isset($existingResults[$cid])) {
                $fnTotal++;
                if ($existingResults[$cid]['status'] === 'Compliant') $fnComp++;
            }
        }
        $fnPct = ($fnTotal > 0) ? round($fnComp / $fnTotal * 100) : 0;
    ?>
    <div class="card mb-3">
        <div class="card-header d-flex align-items-center justify-content-between"
             style="background:<?= $fgBg ?>;border-left:4px solid <?= $fgColor ?>">
            <div>
                <span class="fw-bold" style="color:<?= $fgColor ?>"><?= $fn ?></span>
                <small class="text-muted ms-2"><?= count($fnControls) ?> controls</small>
            </div>
            <?php if ($fnTotal > 0): ?>
            <span class="badge" style="background:<?= $fgColor ?>"><?= $fnPct ?>% (<?= $fnComp ?>/<?= $fnTotal ?>)</span>
            <?php endif; ?>
        </div>
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-hover mb-0">
                    <thead><tr>
                        <th class="ps-3" style="width:110px">Control ID</th>
                        <th>Control Name &amp; Description</th>
                        <th style="width:200px">Status</th>
                        <th style="width:220px">Auditor Notes</th>
                    </tr></thead>
                    <tbody>
                    <?php foreach ($fnControls as $c):
                        $cid       = (int)$c['id'];
                        $res       = isset($existingResults[$cid]) ? $existingResults[$cid] : null;
                        $curStatus = $res ? $res['status'] : 'Non-Compliant';
                        $curNotes  = $res ? $res['auditor_notes'] : '';
                        if ($curStatus === 'Compliant')          $rowBg = 'rgba(22,163,74,0.05)';
                        elseif ($curStatus === 'Partially Compliant') $rowBg = 'rgba(217,119,6,0.05)';
                        elseif ($curStatus === 'Non-Compliant')  $rowBg = 'rgba(220,38,38,0.05)';
                        else                                     $rowBg = '';
                    ?>
                    <tr style="background:<?= $rowBg ?>">
                        <td class="ps-3">
                            <span class="badge" style="background:<?= $fgColor ?>;font-size:0.72rem">
                                <?= htmlspecialchars($c['control_id']) ?>
                            </span>
                        </td>
                        <td>
                            <strong class="small"><?= htmlspecialchars($c['control_name']) ?></strong>
                            <div class="text-muted" style="font-size:0.75rem"><?= htmlspecialchars($c['description']) ?></div>
                        </td>
                        <td>
                            <select name="audit[<?= $cid ?>][status]" class="form-select form-select-sm" onchange="updateRow(this)">
                                <option value="Compliant"           <?= $curStatus==='Compliant'           ? 'selected':'' ?>>Compliant</option>
                                <option value="Partially Compliant" <?= $curStatus==='Partially Compliant' ? 'selected':'' ?>>Partially Compliant</option>
                                <option value="Non-Compliant"       <?= $curStatus==='Non-Compliant'       ? 'selected':'' ?>>Non-Compliant</option>
                                <option value="Not Applicable"      <?= $curStatus==='Not Applicable'      ? 'selected':'' ?>>Not Applicable</option>
                            </select>
                        </td>
                        <td>
                            <input type="text"
                                name="audit[<?= $cid ?>][notes]"
                                class="form-control form-control-sm"
                                value="<?= htmlspecialchars($curNotes) ?>"
                                placeholder="Notes...">
                        </td>
                    </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
    <?php endforeach; ?>

    <div class="d-flex gap-2 mb-4">
        <button type="submit" class="btn btn-primary">
            <i class="bi bi-save me-1"></i> Save Audit Results
        </button>
        <a href="<?= BASE_PATH ?>/modules/compliance.php?org_id=<?= $orgFilter ?>" class="btn btn-outline-success">
            <i class="bi bi-percent me-1"></i> View Compliance Score
        </a>
        <a href="<?= BASE_PATH ?>/modules/findings.php?org_id=<?= $orgFilter ?>" class="btn btn-outline-warning">
            <i class="bi bi-exclamation-triangle me-1"></i> View Findings
        </a>
    </div>
</form>
<?php endif; ?>

<script>
function updateRow(select) {
    var row = select.closest('tr');
    var colors = {
        'Compliant':           'rgba(22,163,74,0.05)',
        'Partially Compliant': 'rgba(217,119,6,0.05)',
        'Non-Compliant':       'rgba(220,38,38,0.05)',
        'Not Applicable':      ''
    };
    row.style.background = colors[select.value] || '';
}
</script>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>

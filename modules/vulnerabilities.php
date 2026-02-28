<?php
$pageTitle = 'Vulnerability Assessment';
require_once __DIR__ . '/../includes/header.php';

$assetFilter = isset($_GET['asset_id']) ? (int)$_GET['asset_id'] : 0;
$msg = '';

function calcRisk($likelihood, $impact) {
    $lMap = ['Low'=>1,'Medium'=>2,'High'=>3];
    $iMap = ['Low'=>1,'Medium'=>2,'High'=>3,'Critical'=>4];
    $score = ($lMap[$likelihood] ?? 1) * ($iMap[$impact] ?? 1);
    if ($score <= 2)  return [$score, 'Low'];
    if ($score <= 4)  return [$score, 'Medium'];
    if ($score <= 8)  return [$score, 'High'];
    return [$score, 'Critical'];
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';

    if ($action === 'map') {
        $assetId = (int)$_POST['asset_id'];
        $vulnIds = isset($_POST['vuln_ids']) ? $_POST['vuln_ids'] : [];
        $uid     = $user['id'];
        $db      = getDB();

        $db->query("DELETE FROM asset_vulnerabilities WHERE asset_id = $assetId");

        foreach ($vulnIds as $vid) {
            $vid        = (int)$vid;
            $likelihood = isset($_POST["likelihood_$vid"]) ? sanitize($_POST["likelihood_$vid"]) : 'Medium';
            $impact     = isset($_POST["impact_$vid"])     ? sanitize($_POST["impact_$vid"])     : 'Medium';
            $notes      = isset($_POST["notes_$vid"])      ? sanitize($_POST["notes_$vid"])      : '';
            list($score, $level) = calcRisk($likelihood, $impact);

            $stmt = $db->prepare("INSERT INTO asset_vulnerabilities (asset_id, vuln_id, likelihood, impact, risk_score, risk_level, notes, assessed_by) VALUES (?, ?, ?, ?, ?, ?, ?, ?)");
            $stmt->bind_param('iissdssi', $assetId, $vid, $likelihood, $impact, $score, $level, $notes, $uid);
            $stmt->execute();

            if (in_array($level, ['High','Critical'])) {
                $vuln  = fetchOne("SELECT * FROM vulnerabilities WHERE id = $vid");
                $asset = fetchOne("SELECT * FROM assets WHERE id = $assetId");
                if ($vuln && $asset) {
                    $issue   = $db->real_escape_string("Asset '{$asset['asset_name']}' is affected by {$vuln['vuln_name']}");
                    $bimpact = $db->real_escape_string($vuln['business_impact']);
                    $rec     = $db->real_escape_string($vuln['recommendation']);
                    $oid     = (int)$asset['organization_id'];
                    $exists  = fetchOne("SELECT id FROM audit_findings WHERE organization_id=$oid AND asset_id=$assetId AND issue='$issue'");
                    if (!$exists) {
                        $db->query("INSERT INTO audit_findings (organization_id, asset_id, issue, risk_description, recommendation, severity, generated_by) VALUES ($oid, $assetId, '$issue', '$bimpact', '$rec', '$level', 'system')");
                    }
                }
            }
        }

        $asset = fetchOne("SELECT * FROM assets WHERE id = $assetId");
        if ($asset) {
            $oid = (int)$asset['organization_id'];
            foreach ($vulnIds as $vid) {
                $vid     = (int)$vid;
                $control = fetchOne("SELECT * FROM audit_controls WHERE linked_vuln_id = $vid");
                if ($control) {
                    $cid    = (int)$control['id'];
                    $exists = fetchOne("SELECT id FROM audit_results WHERE organization_id=$oid AND audit_control_id=$cid");
                    if (!$exists) {
                        $db->query("INSERT INTO audit_results (organization_id, audit_control_id, status, auditor_notes, audited_by) VALUES ($oid, $cid, 'Non-Compliant', 'Auto-generated from vulnerability assessment', {$user['id']})");
                    }
                }
            }
        }

        $msg = '<div class="alert alert-success"><i class="bi bi-check-circle me-2"></i>Vulnerabilities mapped! Findings auto-generated for High/Critical risks.</div>';
    }

    if ($action === 'delete') {
        $id = (int)$_POST['id'];
        getDB()->query("DELETE FROM asset_vulnerabilities WHERE id = $id");
        $msg = '<div class="alert alert-success">Mapping removed.</div>';
    }
}

$assets  = fetchAll("SELECT a.*, o.name as org_name FROM assets a LEFT JOIN organizations o ON a.organization_id = o.id ORDER BY a.asset_name");
$vulnLib = fetchAll("SELECT * FROM vulnerabilities ORDER BY category, vuln_name");
$vulnByCategory = [];
foreach ($vulnLib as $v) {
    $vulnByCategory[$v['category']][] = $v;
}

$whereClause  = $assetFilter ? "WHERE av.asset_id = $assetFilter" : "";
$mapped       = fetchAll("SELECT av.*, v.vuln_name, v.category, a.asset_name
    FROM asset_vulnerabilities av
    JOIN vulnerabilities v ON av.vuln_id = v.id
    JOIN assets a ON av.asset_id = a.id
    $whereClause
    ORDER BY av.risk_score DESC");

$selectedAsset = null;
$mappedIds     = [];
if ($assetFilter) {
    $selectedAsset = fetchOne("SELECT a.*, o.name as org_name FROM assets a LEFT JOIN organizations o ON a.organization_id = o.id WHERE a.id = $assetFilter");
    $mappedRows    = fetchAll("SELECT vuln_id FROM asset_vulnerabilities WHERE asset_id = $assetFilter");
    foreach ($mappedRows as $mr) $mappedIds[] = (int)$mr['vuln_id'];
}
?>

<?= $msg ?>

<div class="row g-3 mb-3">
    <!-- Asset selector -->
    <div class="col-lg-4">
        <div class="card">
            <div class="card-header"><i class="bi bi-server me-1"></i> Select Asset to Assess</div>
            <div class="card-body">
                <form method="GET">
                    <select name="asset_id" class="form-select mb-2" onchange="this.form.submit()">
                        <option value="">— Select Asset —</option>
                        <?php foreach ($assets as $a): ?>
                        <option value="<?= $a['id'] ?>" <?= ($assetFilter == $a['id']) ? 'selected' : '' ?>>
                            <?= htmlspecialchars($a['asset_name']) ?> (<?= htmlspecialchars($a['org_name']) ?>)
                        </option>
                        <?php endforeach; ?>
                    </select>
                </form>
                <?php if ($selectedAsset): ?>
                <div class="mt-2 p-2 bg-light rounded small">
                    <strong><?= htmlspecialchars($selectedAsset['asset_name']) ?></strong><br>
                    <span class="text-muted"><?= $selectedAsset['asset_type'] ?> — <?= htmlspecialchars($selectedAsset['location']) ?></span><br>
                    Criticality: <strong><?= $selectedAsset['criticality_score'] ?>%</strong>
                </div>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <!-- Vulnerability mapping form -->
    <?php if ($selectedAsset): ?>
    <div class="col-lg-8">
        <div class="card">
            <div class="card-header">
                <i class="bi bi-bug me-1"></i> Map Vulnerabilities —
                <em><?= htmlspecialchars($selectedAsset['asset_name']) ?></em>
            </div>
            <form method="POST">
                <input type="hidden" name="action" value="map">
                <input type="hidden" name="asset_id" value="<?= $assetFilter ?>">
                <div class="card-body" style="max-height:500px;overflow-y:auto">
                    <p class="text-muted small mb-3">Centang semua vulnerability yang terdeteksi atau dicurigai. Sistem akan otomatis menghitung risk score.</p>
                    <?php foreach ($vulnByCategory as $cat => $vulns): ?>
                    <div class="mb-3">
                        <h6 class="text-primary fw-bold border-bottom pb-1"><?= htmlspecialchars($cat) ?></h6>
                        <?php foreach ($vulns as $v):
                            $isChecked = in_array((int)$v['id'], $mappedIds);
                        ?>
                        <div class="border rounded p-2 mb-2">
                            <div class="d-flex align-items-start gap-2">
                                <input type="checkbox" class="form-check-input mt-1"
                                    id="v<?= $v['id'] ?>"
                                    name="vuln_ids[]"
                                    value="<?= $v['id'] ?>"
                                    <?= $isChecked ? 'checked' : '' ?>
                                    onchange="toggleDetail(<?= $v['id'] ?>, this.checked)">
                                <label for="v<?= $v['id'] ?>" class="fw-semibold small mb-0" style="cursor:pointer">
                                    <?= htmlspecialchars($v['vuln_name']) ?>
                                </label>
                            </div>
                            <div id="detail_<?= $v['id'] ?>" class="mt-2 ps-4" <?= $isChecked ? '' : 'style="display:none"' ?>>
                                <div class="row g-2">
                                    <div class="col-5">
                                        <select name="likelihood_<?= $v['id'] ?>" class="form-select form-select-sm">
                                            <option value="Low"      <?= $v['default_likelihood']==='Low'      ? 'selected':'' ?>>Low Likelihood</option>
                                            <option value="Medium"   <?= $v['default_likelihood']==='Medium'   ? 'selected':'' ?>>Medium Likelihood</option>
                                            <option value="High"     <?= $v['default_likelihood']==='High'     ? 'selected':'' ?>>High Likelihood</option>
                                        </select>
                                    </div>
                                    <div class="col-5">
                                        <select name="impact_<?= $v['id'] ?>" class="form-select form-select-sm">
                                            <option value="Low"      <?= $v['default_impact']==='Low'      ? 'selected':'' ?>>Low Impact</option>
                                            <option value="Medium"   <?= $v['default_impact']==='Medium'   ? 'selected':'' ?>>Medium Impact</option>
                                            <option value="High"     <?= $v['default_impact']==='High'     ? 'selected':'' ?>>High Impact</option>
                                            <option value="Critical" <?= $v['default_impact']==='Critical' ? 'selected':'' ?>>Critical Impact</option>
                                        </select>
                                    </div>
                                    <div class="col-12">
                                        <input type="text" name="notes_<?= $v['id'] ?>" class="form-control form-control-sm" placeholder="Notes (optional)">
                                    </div>
                                </div>
                                <div class="mt-1 small text-muted">
                                    <i class="bi bi-info-circle me-1"></i><?= htmlspecialchars($v['business_impact']) ?>
                                </div>
                            </div>
                        </div>
                        <?php endforeach; ?>
                    </div>
                    <?php endforeach; ?>
                </div>
                <div class="card-footer">
                    <button type="submit" class="btn btn-primary">
                        <i class="bi bi-save me-1"></i> Save Vulnerability Assessment
                    </button>
                </div>
            </form>
        </div>
    </div>
    <?php endif; ?>
</div>

<!-- Results table -->
<?php if (!empty($mapped)): ?>
<div class="card">
    <div class="card-header">
        <i class="bi bi-table me-1"></i> Vulnerability Mappings
        <?php if ($selectedAsset): ?>— <?= htmlspecialchars($selectedAsset['asset_name']) ?><?php endif; ?>
    </div>
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table table-hover mb-0">
                <thead><tr>
                    <th class="ps-3">Asset</th>
                    <th>Vulnerability</th>
                    <th>Category</th>
                    <th>Likelihood</th>
                    <th>Impact</th>
                    <th>Score</th>
                    <th>Risk Level</th>
                    <th>Action</th>
                </tr></thead>
                <tbody>
                <?php foreach ($mapped as $m):
                    $rc = ['Low'=>'success','Medium'=>'warning','High'=>'danger','Critical'=>'dark'];
                    $rClass = isset($rc[$m['risk_level']]) ? $rc[$m['risk_level']] : 'secondary';
                ?>
                <tr>
                    <td class="ps-3 small"><?= htmlspecialchars($m['asset_name']) ?></td>
                    <td><strong><?= htmlspecialchars($m['vuln_name']) ?></strong></td>
                    <td><span class="badge bg-light text-dark border small"><?= htmlspecialchars($m['category']) ?></span></td>
                    <td><?= $m['likelihood'] ?></td>
                    <td><?= $m['impact'] ?></td>
                    <td class="fw-bold"><?= $m['risk_score'] ?>/12</td>
                    <td><span class="badge bg-<?= $rClass ?>"><?= $m['risk_level'] ?></span></td>
                    <td>
                        <form method="POST" class="d-inline">
                            <input type="hidden" name="action" value="delete">
                            <input type="hidden" name="id" value="<?= $m['id'] ?>">
                            <button type="submit" class="btn btn-sm btn-outline-danger btn-delete">
                                <i class="bi bi-trash"></i>
                            </button>
                        </form>
                    </td>
                </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>
<?php endif; ?>

<script>
function toggleDetail(id, show) {
    var el = document.getElementById('detail_' + id);
    if (el) el.style.display = show ? 'block' : 'none';
}
</script>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>

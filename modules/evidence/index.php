<?php
require_once __DIR__ . '/../../includes/functions.php';
requireLogin();
$db = getDB();
$user = currentUser();
$pageTitle = 'Evidence Collection';

$orgsQuery = ($user['role'] === 'auditee')
    ? $db->prepare("SELECT * FROM organizations WHERE user_id = ? ORDER BY name")
    : $db->query("SELECT o.*, u.name as owner_name FROM organizations o JOIN users u ON o.user_id = u.id ORDER BY o.name");
if ($user['role'] === 'auditee') $orgsQuery->execute([$user['id']]);
$orgs = $orgsQuery->fetchAll();
$selectedOrg = (int)($_GET['org_id'] ?? ($orgs[0]['id'] ?? 0));

// Handle upload
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    $org_id = (int)$_POST['org_id'];

    if ($action === 'upload') {
        $result_id  = (int)$_POST['result_id'];
        $desc       = trim($_POST['description'] ?? '');

        if (isset($_FILES['evidence_file']) && $_FILES['evidence_file']['error'] === 0) {
            $file     = $_FILES['evidence_file'];
            $origName = $file['name'];
            $size     = $file['size'];
            $tmpPath  = $file['tmp_name'];

            // Allowed types
            $allowedExts = ['jpg','jpeg','png','gif','pdf','docx','xlsx','txt','zip'];
            $ext = strtolower(pathinfo($origName, PATHINFO_EXTENSION));
            if (!in_array($ext, $allowedExts)) {
                flashMessage("File type .$ext not allowed.", "error");
                header("Location: index.php?org_id=$org_id"); exit;
            }

            $uploadDir = UPLOAD_DIR;
            if (!is_dir($uploadDir)) mkdir($uploadDir, 0777, true);

            $newName = 'evidence_' . time() . '_' . uniqid() . '.' . $ext;
            $destPath = $uploadDir . $newName;

            if (move_uploaded_file($tmpPath, $destPath)) {
                $stmt = $db->prepare("INSERT INTO evidence (audit_result_id, org_id, filename, original_name, file_type, file_size, description, uploaded_by) VALUES (?,?,?,?,?,?,?,?)");
                $stmt->execute([$result_id, $org_id, $newName, $origName, $ext, $size, $desc, $user['id']]);
                flashMessage("Evidence '$origName' uploaded successfully.");
            } else {
                flashMessage("Upload failed. Check server permissions.", "error");
            }
        } else {
            flashMessage("Please select a file to upload.", "error");
        }
        header("Location: index.php?org_id=$org_id"); exit;
    }

    if ($action === 'delete') {
        $eid = (int)$_POST['evidence_id'];
        $ev = $db->prepare("SELECT * FROM evidence WHERE id = ?");
        $ev->execute([$eid]);
        $ev = $ev->fetch();
        if ($ev) {
            $filePath = UPLOAD_DIR . $ev['filename'];
            if (file_exists($filePath)) unlink($filePath);
            $db->prepare("DELETE FROM evidence WHERE id = ?")->execute([$eid]);
            flashMessage("Evidence deleted.", "warning");
        }
        header("Location: index.php?org_id=$org_id"); exit;
    }
}

// Fetch audit results for dropdown
$auditResults = [];
if ($selectedOrg) {
    $stmt = $db->prepare("
        SELECT ar.id, ar.status, ac.control_name, ac.control_id, ac.nist_function
        FROM audit_results ar
        JOIN audit_controls ac ON ar.control_id = ac.id
        WHERE ar.org_id = ?
        ORDER BY ac.nist_function, ac.control_id
    ");
    $stmt->execute([$selectedOrg]);
    $auditResults = $stmt->fetchAll();
}

// Fetch existing evidence
$evidenceList = [];
if ($selectedOrg) {
    $stmt = $db->prepare("
        SELECT e.*, ac.control_name, ac.nist_function, u.name as uploader_name
        FROM evidence e
        JOIN audit_results ar ON e.audit_result_id = ar.id
        JOIN audit_controls ac ON ar.control_id = ac.id
        JOIN users u ON e.uploaded_by = u.id
        WHERE e.org_id = ?
        ORDER BY e.uploaded_at DESC
    ");
    $stmt->execute([$selectedOrg]);
    $evidenceList = $stmt->fetchAll();
}
?>
<?php include __DIR__ . '/../../includes/header.php'; ?>

<div class="page-header">
    <div>
        <h1><i class="fas fa-folder-open me-2 text-warning"></i>Evidence Collection</h1>
        <p class="text-muted mb-0 small">Upload screenshots, policy documents, and configuration exports</p>
    </div>
    <?php if ($selectedOrg): ?>
    <button class="btn btn-primary btn-sm" data-bs-toggle="modal" data-bs-target="#uploadModal">
        <i class="fas fa-upload me-1"></i>Upload Evidence
    </button>
    <?php endif; ?>
</div>

<!-- Org Selector -->
<div class="card mb-4">
    <div class="card-body">
        <form method="GET" class="row g-2">
            <div class="col-md-5">
                <label class="form-label fw-semibold mb-1">Organization</label>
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
<?php elseif (empty($evidenceList)): ?>
<div class="card text-center p-5">
    <i class="fas fa-folder-open fa-4x text-muted mb-3"></i>
    <h5>No Evidence Uploaded Yet</h5>
    <p class="text-muted">Upload screenshots, PDF policies, or configuration files as audit evidence.</p>
    <button class="btn btn-primary mx-auto" style="max-width:200px" data-bs-toggle="modal" data-bs-target="#uploadModal">
        Upload Evidence
    </button>
</div>
<?php else: ?>

<!-- Evidence Gallery -->
<div class="row g-3">
    <?php foreach ($evidenceList as $ev):
        $iconMap = [
            'pdf'  => ['fas fa-file-pdf', 'text-danger'],
            'docx' => ['fas fa-file-word', 'text-primary'],
            'xlsx' => ['fas fa-file-excel', 'text-success'],
            'jpg'  => ['fas fa-file-image', 'text-warning'],
            'jpeg' => ['fas fa-file-image', 'text-warning'],
            'png'  => ['fas fa-file-image', 'text-warning'],
            'zip'  => ['fas fa-file-archive', 'text-secondary'],
            'txt'  => ['fas fa-file-alt', 'text-muted'],
        ];
        [$icon, $iconColor] = $iconMap[$ev['file_type']] ?? ['fas fa-file', 'text-muted'];
        $fileExists = file_exists(UPLOAD_DIR . $ev['filename']);
    ?>
    <div class="col-md-4 col-lg-3">
        <div class="card h-100">
            <div class="card-body text-center py-4">
                <i class="<?= $icon ?> fa-3x <?= $iconColor ?> mb-2"></i>
                <div class="fw-semibold small"><?= e($ev['original_name']) ?></div>
                <div class="text-muted" style="font-size:11px"><?= round($ev['file_size']/1024, 1) ?> KB</div>
            </div>
            <div class="card-footer bg-white px-3 py-2">
                <div class="small fw-semibold"><?= e($ev['control_name']) ?></div>
                <div class="text-muted" style="font-size:11px"><?= $ev['nist_function'] ?></div>
                <div class="text-muted" style="font-size:11px"><?= e($ev['description']) ?></div>
                <div class="text-muted" style="font-size:10px mt-1">by <?= e($ev['uploader_name']) ?> · <?= date('d M Y', strtotime($ev['uploaded_at'])) ?></div>
                <div class="d-flex gap-1 mt-2">
                    <?php if ($fileExists): ?>
                    <a href="<?= BASE_URL ?>/assets/uploads/<?= urlencode($ev['filename']) ?>" target="_blank" class="btn btn-xs btn-outline-primary" style="font-size:11px;padding:2px 8px">
                        <i class="fas fa-eye"></i> View
                    </a>
                    <?php endif; ?>
                    <form method="POST" class="d-inline">
                        <input type="hidden" name="action" value="delete">
                        <input type="hidden" name="evidence_id" value="<?= $ev['id'] ?>">
                        <input type="hidden" name="org_id" value="<?= $selectedOrg ?>">
                        <button class="btn btn-xs btn-outline-danger" style="font-size:11px;padding:2px 8px" data-confirm="Delete this evidence?">
                            <i class="fas fa-trash"></i>
                        </button>
                    </form>
                </div>
            </div>
        </div>
    </div>
    <?php endforeach; ?>
</div>

<?php endif; ?>

<!-- Upload Modal -->
<div class="modal fade" id="uploadModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title"><i class="fas fa-upload me-2"></i>Upload Evidence</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form method="POST" enctype="multipart/form-data">
                <input type="hidden" name="action" value="upload">
                <input type="hidden" name="org_id" value="<?= $selectedOrg ?>">
                <div class="modal-body">
                    <div class="mb-3">
                        <label class="form-label fw-semibold">Related Audit Control *</label>
                        <select name="result_id" class="form-select" required>
                            <option value="">-- Select Audit Control --</option>
                            <?php foreach ($auditResults as $ar): ?>
                            <option value="<?= $ar['id'] ?>">
                                [<?= $ar['nist_function'] ?>] <?= e($ar['control_id']) ?> — <?= e($ar['control_name']) ?> (<?= $ar['status'] ?>)
                            </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="mb-3">
                        <label class="form-label fw-semibold">Evidence File *</label>
                        <input type="file" name="evidence_file" class="form-control" required accept=".jpg,.jpeg,.png,.gif,.pdf,.docx,.xlsx,.txt,.zip">
                        <small class="text-muted">Allowed: JPG, PNG, PDF, DOCX, XLSX, TXT, ZIP (max 10MB)</small>
                    </div>
                    <div class="mb-3">
                        <label class="form-label fw-semibold">Description</label>
                        <textarea name="description" class="form-control" rows="2" placeholder="e.g. Screenshot of password policy configuration..."></textarea>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-primary"><i class="fas fa-upload me-1"></i>Upload</button>
                </div>
            </form>
        </div>
    </div>
</div>

<?php include __DIR__ . '/../../includes/footer.php'; ?>

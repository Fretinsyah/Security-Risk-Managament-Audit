<?php
$pageTitle = 'Evidence Collection';
require_once __DIR__ . '/../includes/header.php';

$msg = '';
$uploadDir = __DIR__ . '/../uploads/';
if (!is_dir($uploadDir)) mkdir($uploadDir, 0755, true);

// Handle POST
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';

    if ($action === 'upload') {
        $orgId  = (int)$_POST['org_id'];
        $desc   = sanitize($_POST['description'] ?? '');
        $uid    = $user['id'];

        if (!empty($_FILES['evidence_file']['name'])) {
            $origName = $_FILES['evidence_file']['name'];
            $ext      = strtolower(pathinfo($origName, PATHINFO_EXTENSION));
            $allowed  = ['pdf','png','jpg','jpeg','gif','docx','xlsx','txt','zip'];

            if (in_array($ext, $allowed)) {
                $newName  = uniqid('ev_') . '_' . time() . '.' . $ext;
                $destPath = $uploadDir . $newName;

                if (move_uploaded_file($_FILES['evidence_file']['tmp_name'], $destPath)) {
                    $fileSize = filesize($destPath);
                    $fileType = $_FILES['evidence_file']['type'];
                    $oName    = sanitize($origName);
                    $fType    = sanitize($fileType);
                    $db = getDB();
                    $stmt = $db->prepare("INSERT INTO evidence (organization_id, file_name, original_name, file_type, file_size, description, uploaded_by) VALUES (?,?,?,?,?,?,?)");
                    $stmt->bind_param('isssssi', $orgId, $newName, $oName, $fType, $fileSize, $desc, $uid);
                    $stmt->execute();
                    $msg = '<div class="alert alert-success"><i class="bi bi-check-circle me-2"></i>Evidence uploaded successfully!</div>';
                } else {
                    $msg = '<div class="alert alert-danger">Upload failed. Check folder permissions.</div>';
                }
            } else {
                $msg = '<div class="alert alert-danger">File type not allowed. Allowed: ' . implode(', ', $allowed) . '</div>';
            }
        }
    }

    if ($action === 'delete') {
        $id  = (int)$_POST['id'];
        $ev  = fetchOne("SELECT * FROM evidence WHERE id=$id");
        if ($ev) {
            @unlink($uploadDir . $ev['file_name']);
            getDB()->query("DELETE FROM evidence WHERE id=$id");
        }
        $msg = '<div class="alert alert-success">Evidence deleted.</div>';
    }
}

$orgFilter = isset($_GET['org_id']) ? (int)$_GET['org_id'] : 0;
$orgs      = fetchAll("SELECT * FROM organizations ORDER BY name");
$where     = $orgFilter ? "WHERE e.organization_id=$orgFilter" : "";
$evidences = fetchAll("SELECT e.*, o.name as org_name, u.full_name as uploader
    FROM evidence e
    LEFT JOIN organizations o ON e.organization_id=o.id
    LEFT JOIN users u ON e.uploaded_by=u.id
    $where ORDER BY e.uploaded_at DESC");

function formatBytes($b) {
    if ($b > 1048576) return round($b/1048576,1) . ' MB';
    if ($b > 1024)    return round($b/1024,1) . ' KB';
    return $b . ' B';
}
function fileIcon($name) {
    $ext = strtolower(pathinfo($name, PATHINFO_EXTENSION));
    return match($ext) {
        'pdf'  => 'bi-file-pdf text-danger',
        'png','jpg','jpeg','gif' => 'bi-file-image text-success',
        'docx' => 'bi-file-word text-primary',
        'xlsx' => 'bi-file-excel text-success',
        'zip'  => 'bi-file-zip text-warning',
        default => 'bi-file-text text-secondary',
    };
}
?>

<?= $msg ?>

<div class="d-flex justify-content-between align-items-center mb-3">
    <form method="GET" class="d-flex gap-2 align-items-center">
        <select name="org_id" class="form-select form-select-sm" onchange="this.form.submit()">
            <option value="">All Organizations</option>
            <?php foreach ($orgs as $o): ?>
            <option value="<?= $o['id'] ?>" <?= $orgFilter == $o['id'] ? 'selected' : '' ?>><?= htmlspecialchars($o['name']) ?></option>
            <?php endforeach; ?>
        </select>
    </form>
    <button class="btn btn-primary btn-sm" data-bs-toggle="modal" data-bs-target="#uploadModal">
        <i class="bi bi-upload me-1"></i> Upload Evidence
    </button>
</div>

<!-- Evidence Grid -->
<?php if (empty($evidences)): ?>
<div class="alert alert-info"><i class="bi bi-folder2-open me-2"></i>No evidence uploaded yet. Upload screenshots, policy documents, or configuration exports.</div>
<?php else: ?>
<div class="row g-3">
    <?php foreach ($evidences as $ev): ?>
    <div class="col-sm-6 col-lg-4 col-xl-3">
        <div class="card h-100">
            <div class="card-body text-center p-3">
                <i class="bi <?= fileIcon($ev['original_name']) ?>" style="font-size:2.5rem"></i>
                <div class="mt-2 fw-semibold small" title="<?= htmlspecialchars($ev['original_name']) ?>">
                    <?= htmlspecialchars(strlen($ev['original_name']) > 25 ? substr($ev['original_name'],0,22).'...' : $ev['original_name']) ?>
                </div>
                <div class="text-muted small"><?= formatBytes($ev['file_size']) ?></div>
                <div class="text-muted small"><?= htmlspecialchars($ev['org_name'] ?? '-') ?></div>
                <?php if ($ev['description']): ?>
                <div class="small mt-1 text-muted fst-italic">"<?= htmlspecialchars(substr($ev['description'],0,50)) ?>"</div>
                <?php endif; ?>
            </div>
            <div class="card-footer d-flex justify-content-between align-items-center py-2">
                <small class="text-muted"><?= date('d M Y', strtotime($ev['uploaded_at'])) ?></small>
                <div class="d-flex gap-1">
                    <a href="<?= BASE_PATH ?>/uploads/<?= urlencode($ev['file_name']) ?>" target="_blank" class="btn btn-sm btn-outline-primary"><i class="bi bi-eye"></i></a>
                    <a href="<?= BASE_PATH ?>/uploads/<?= urlencode($ev['file_name']) ?>" download="<?= htmlspecialchars($ev['original_name']) ?>" class="btn btn-sm btn-outline-success"><i class="bi bi-download"></i></a>
                    <form method="POST" class="d-inline">
                        <input type="hidden" name="action" value="delete">
                        <input type="hidden" name="id" value="<?= $ev['id'] ?>">
                        <button class="btn btn-sm btn-outline-danger btn-delete"><i class="bi bi-trash"></i></button>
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
                <h5 class="modal-title"><i class="bi bi-upload me-2"></i>Upload Audit Evidence</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form method="POST" enctype="multipart/form-data">
                <input type="hidden" name="action" value="upload">
                <div class="modal-body">
                    <div class="mb-3">
                        <label class="form-label">Organization *</label>
                        <select name="org_id" class="form-select" required>
                            <option value="">— Select —</option>
                            <?php foreach ($orgs as $o): ?>
                            <option value="<?= $o['id'] ?>" <?= $orgFilter == $o['id'] ? 'selected' : '' ?>><?= htmlspecialchars($o['name']) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Evidence File *</label>
                        <input type="file" name="evidence_file" class="form-control" required accept=".pdf,.png,.jpg,.jpeg,.gif,.docx,.xlsx,.txt,.zip">
                        <div class="form-text">Allowed: PDF, images, Word, Excel, ZIP, TXT. Max 10MB.</div>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Description</label>
                        <textarea name="description" class="form-control" rows="2" placeholder="e.g. Screenshot of firewall configuration, Password policy document..."></textarea>
                    </div>
                    <div class="alert alert-info small py-2">
                        <i class="bi bi-info-circle me-1"></i> Evidence examples: screenshots of system settings, exported configuration files, policy PDFs, photos of server room.
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-light" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-primary"><i class="bi bi-upload me-1"></i>Upload</button>
                </div>
            </form>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>

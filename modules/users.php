<?php
$pageTitle = 'User Management';
require_once __DIR__ . '/../includes/header.php';
requireRole('admin');

$msg = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';

    if ($action === 'add') {
        $username  = sanitize($_POST['username']);
        $fullName  = sanitize($_POST['full_name']);
        $email     = sanitize($_POST['email']);
        $role      = sanitize($_POST['role']);
        $password  = password_hash($_POST['password'], PASSWORD_DEFAULT);
        $orgId     = (int)($_POST['organization_id'] ?? 0);

        $existing = fetchOne("SELECT id FROM users WHERE username='$username' OR email='$email'");
        if ($existing) {
            $msg = '<div class="alert alert-danger">Username or email already exists.</div>';
        } else {
            $db = getDB();
            $stmt = $db->prepare("INSERT INTO users (username,password,full_name,email,role,organization_id) VALUES (?,?,?,?,?,?)");
            $orgVal = $orgId ?: null;
            $stmt->bind_param('sssssi', $username, $password, $fullName, $email, $role, $orgVal);
            $stmt->execute();
            $msg = '<div class="alert alert-success">User created successfully!</div>';
        }
    }

    if ($action === 'toggle') {
        $id     = (int)$_POST['id'];
        $active = (int)$_POST['active'];
        getDB()->query("UPDATE users SET is_active=$active WHERE id=$id");
        $msg = '<div class="alert alert-success">User status updated.</div>';
    }

    if ($action === 'delete') {
        $id = (int)$_POST['id'];
        if ($id != $user['id']) {
            getDB()->query("DELETE FROM users WHERE id=$id");
        }
        $msg = '<div class="alert alert-success">User deleted.</div>';
    }
}

$users = fetchAll("SELECT u.*, o.name as org_name FROM users u LEFT JOIN organizations o ON u.organization_id=o.id ORDER BY u.role, u.full_name");
$orgs  = fetchAll("SELECT * FROM organizations ORDER BY name");
?>

<?= $msg ?>

<div class="d-flex justify-content-between align-items-center mb-3">
    <span class="text-muted small"><?= count($users) ?> users</span>
    <button class="btn btn-primary btn-sm" data-bs-toggle="modal" data-bs-target="#addUserModal">
        <i class="bi bi-person-plus me-1"></i> Add User
    </button>
</div>

<div class="card">
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table table-hover mb-0">
                <thead><tr>
                    <th class="ps-3">Full Name</th>
                    <th>Username</th>
                    <th>Email</th>
                    <th>Role</th>
                    <th>Organization</th>
                    <th>Status</th>
                    <th>Created</th>
                    <th>Actions</th>
                </tr></thead>
                <tbody>
                <?php foreach ($users as $u): ?>
                <tr>
                    <td class="ps-3"><strong><?= htmlspecialchars($u['full_name']) ?></strong></td>
                    <td><code><?= htmlspecialchars($u['username']) ?></code></td>
                    <td class="text-muted small"><?= htmlspecialchars($u['email']) ?></td>
                    <td><?= getRoleBadge($u['role']) ?></td>
                    <td class="small text-muted"><?= htmlspecialchars($u['org_name'] ?? '—') ?></td>
                    <td>
                        <span class="badge bg-<?= $u['is_active'] ? 'success' : 'secondary' ?>">
                            <?= $u['is_active'] ? 'Active' : 'Inactive' ?>
                        </span>
                    </td>
                    <td class="small text-muted"><?= date('d M Y', strtotime($u['created_at'])) ?></td>
                    <td>
                        <?php if ($u['id'] != $user['id']): ?>
                        <form method="POST" class="d-inline">
                            <input type="hidden" name="action" value="toggle">
                            <input type="hidden" name="id" value="<?= $u['id'] ?>">
                            <input type="hidden" name="active" value="<?= $u['is_active'] ? 0 : 1 ?>">
                            <button class="btn btn-sm btn-outline-<?= $u['is_active'] ? 'warning' : 'success' ?> me-1">
                                <i class="bi bi-<?= $u['is_active'] ? 'pause' : 'play' ?>"></i>
                            </button>
                        </form>
                        <form method="POST" class="d-inline">
                            <input type="hidden" name="action" value="delete">
                            <input type="hidden" name="id" value="<?= $u['id'] ?>">
                            <button class="btn btn-sm btn-outline-danger btn-delete"><i class="bi bi-trash"></i></button>
                        </form>
                        <?php else: ?>
                        <span class="text-muted small">Current User</span>
                        <?php endif; ?>
                    </td>
                </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<!-- Add User Modal -->
<div class="modal fade" id="addUserModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title"><i class="bi bi-person-plus me-2"></i>Add New User</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form method="POST">
                <input type="hidden" name="action" value="add">
                <div class="modal-body">
                    <div class="row g-3">
                        <div class="col-md-6">
                            <label class="form-label">Full Name *</label>
                            <input type="text" name="full_name" class="form-control" required>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Username *</label>
                            <input type="text" name="username" class="form-control" required>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Email *</label>
                            <input type="email" name="email" class="form-control" required>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Password *</label>
                            <input type="password" name="password" class="form-control" required minlength="6">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Role *</label>
                            <select name="role" class="form-select" required>
                                <option value="auditee">Auditee</option>
                                <option value="auditor">Auditor</option>
                                <option value="admin">Admin</option>
                            </select>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Organization</label>
                            <select name="organization_id" class="form-select">
                                <option value="">— None —</option>
                                <?php foreach ($orgs as $o): ?>
                                <option value="<?= $o['id'] ?>"><?= htmlspecialchars($o['name']) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-light" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-primary">Create User</button>
                </div>
            </form>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>

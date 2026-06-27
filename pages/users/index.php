<?php
/**
 * User Management — Admin only
 */
require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../includes/functions.php';
require_admin();

$pageTitle  = 'User Management';
$activePage = 'users';

$pdo    = db();
$search = clean($_GET['search'] ?? '');
$role   = clean($_GET['role']   ?? '');
$status = clean($_GET['status'] ?? '');

$where  = ['1=1']; $params = [];
if ($search) { $where[] = "(username LIKE ? OR first_name LIKE ? OR last_name LIKE ? OR email LIKE ?)"; $like="%$search%"; $params=array_merge($params,[$like,$like,$like,$like]); }
if ($role)   { $where[] = "role = ?";   $params[] = $role; }
if ($status) { $where[] = "status = ?"; $params[] = $status; }

$stmt = $pdo->prepare("SELECT * FROM users WHERE ".implode(' AND ',$where)." ORDER BY role, created_at DESC");
$stmt->execute($params);
$users = $stmt->fetchAll();

require_once __DIR__ . '/../../includes/header.php';
?>

<div class="page-header">
    <div class="page-header-left">
        <h2>User Management</h2>
        <p><?= count($users) ?> user<?= count($users)!==1?'s':'' ?> in the system</p>
    </div>
    <div class="page-header-right">
        <button class="btn btn-primary" onclick="openModal('addUserModal')">
            <i class="fas fa-user-plus"></i> Add User
        </button>
    </div>
</div>

<div class="card">
    <div class="table-toolbar">
        <form method="GET" style="display:flex;gap:10px;flex-wrap:wrap;flex:1;">
            <div class="table-search">
                <i class="fas fa-search"></i>
                <input type="text" name="search" placeholder="Search users…" value="<?= clean($search) ?>">
            </div>
            <select name="role" class="form-control" style="width:auto;padding:8px 12px;">
                <option value="">All Roles</option>
                <?php foreach(ROLES as $r): ?><option value="<?= $r ?>" <?= $role===$r?'selected':'' ?>><?= ucfirst($r) ?></option><?php endforeach; ?>
            </select>
            <select name="status" class="form-control" style="width:auto;padding:8px 12px;">
                <option value="">All Status</option>
                <?php foreach(['active','inactive','suspended'] as $s): ?><option value="<?= $s ?>" <?= $status===$s?'selected':'' ?>><?= ucfirst($s) ?></option><?php endforeach; ?>
            </select>
            <button type="submit" class="btn btn-secondary"><i class="fas fa-filter"></i> Filter</button>
            <?php if ($search||$role||$status): ?><a href="?" class="btn btn-ghost"><i class="fas fa-times"></i> Clear</a><?php endif; ?>
        </form>
    </div>

    <div class="table-wrapper">
        <table class="data-table" id="usersTable">
            <thead>
                <tr>
                    <th data-sort>User</th>
                    <th data-sort>Username</th>
                    <th data-sort>Role</th>
                    <th data-sort>Status</th>
                    <th data-sort>Last Login</th>
                    <th data-sort>Created</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody>
            <?php foreach ($users as $u): ?>
            <tr>
                <td>
                    <div style="display:flex;align-items:center;gap:10px;">
                        <div class="avatar"><?= strtoupper(substr($u['first_name'],0,1).substr($u['last_name'],0,1)) ?></div>
                        <div>
                            <div style="font-weight:600;"><?= clean($u['first_name'].' '.$u['last_name']) ?></div>
                            <div style="font-size:12px;color:var(--clr-text-muted);"><?= clean($u['email']) ?></div>
                        </div>
                    </div>
                </td>
                <td class="text-cyan fw-600">@<?= clean($u['username']) ?></td>
                <td><span class="badge role-<?= $u['role'] ?>"><?= ucfirst($u['role']) ?></span></td>
                <td><span class="badge badge-<?= $u['status'] ?>"><?= ucfirst($u['status']) ?></span></td>
                <td style="font-size:12px;color:var(--clr-text-muted);"><?= $u['last_login'] ? format_date($u['last_login'],'d M Y') : '—' ?></td>
                <td style="font-size:12px;color:var(--clr-text-muted);"><?= format_date($u['created_at'],'d M Y') ?></td>
                <td>
                    <?php if ($u['id'] !== current_user_id()): ?>
                    <div class="tbl-actions">
                        <button class="tbl-btn edit" title="Toggle Status" onclick="toggleUserStatus(<?= $u['id'] ?>, '<?= $u['status'] ?>', '<?= $u['role'] ?>')"><i class="fas fa-toggle-on"></i></button>
                        <button class="tbl-btn delete" title="Delete" onclick="deleteUser(<?= $u['id'] ?>, '<?= clean($u['first_name'].' '.$u['last_name']) ?>')"><i class="fas fa-trash"></i></button>
                    </div>
                    <?php else: ?>
                    <span style="font-size:11px;color:var(--clr-text-muted);">(you)</span>
                    <?php endif; ?>
                </td>
            </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>

<!-- Add User Modal -->
<div id="addUserModal" class="modal hidden" role="dialog">
    <div class="modal-box">
        <div class="modal-header">
            <h3>Add New User</h3>
            <button class="modal-close" onclick="closeModal('addUserModal')">&times;</button>
        </div>
        <div class="modal-body">
            <form id="addUserForm">
                <div class="form-grid">
                    <div class="form-group">
                        <label class="form-label">First Name <span class="required">*</span></label>
                        <input type="text" id="uFn" class="form-control" required>
                    </div>
                    <div class="form-group">
                        <label class="form-label">Last Name <span class="required">*</span></label>
                        <input type="text" id="uLn" class="form-control" required>
                    </div>
                </div>
                <div class="form-group">
                    <label class="form-label">Email <span class="required">*</span></label>
                    <input type="email" id="uEmail" class="form-control" required>
                </div>
                <div class="form-group">
                    <label class="form-label">Username <span class="required">*</span></label>
                    <input type="text" id="uUsername" class="form-control" required>
                </div>
                <div class="form-grid">
                    <div class="form-group">
                        <label class="form-label">Role</label>
                        <select id="uRole" class="form-control">
                            <?php foreach(ROLES as $r): ?><option value="<?= $r ?>"><?= ucfirst($r) ?></option><?php endforeach; ?>
                        </select>
                    </div>
                    <div class="form-group">
                        <label class="form-label">Password <span class="required">*</span></label>
                        <input type="password" id="uPwd" class="form-control" placeholder="Min 8 chars" required>
                    </div>
                </div>
            </form>
        </div>
        <div class="modal-footer">
            <button class="btn btn-ghost" onclick="closeModal('addUserModal')">Cancel</button>
            <button class="btn btn-primary" onclick="saveUser()"><i class="fas fa-save"></i> Create User</button>
        </div>
    </div>
</div>

<script>
async function saveUser() {
    const data = {
        first_name: document.getElementById('uFn').value.trim(),
        last_name:  document.getElementById('uLn').value.trim(),
        email:      document.getElementById('uEmail').value.trim(),
        username:   document.getElementById('uUsername').value.trim(),
        role:       document.getElementById('uRole').value,
        password:   document.getElementById('uPwd').value,
    };
    if (!data.first_name||!data.last_name||!data.email||!data.password) { Toast.error('Please fill all required fields.'); return; }
    const res = await API.post('/api/users.php', data);
    if (res.success) { closeModal('addUserModal'); Toast.success('User created!'); setTimeout(()=>location.reload(),800); }
    else Toast.error(res.error||'Failed to create user.');
}

async function toggleUserStatus(id, currentStatus, currentRole) {
    const newStatus = currentStatus === 'active' ? 'suspended' : 'active';
    const ok = await Confirm.show(`${newStatus === 'active' ? 'Activate' : 'Suspend'} this user?`);
    if (!ok) return;
    const res = await API.put(`/api/users.php?id=${id}`, { status: newStatus, role: currentRole });
    if (res.success) { Toast.success('User status updated.'); setTimeout(()=>location.reload(),800); }
    else Toast.error(res.error||'Failed to update.');
}

async function deleteUser(id, name) {
    const ok = await Confirm.show(`Delete user "${name}"? This is irreversible.`, 'Delete User');
    if (!ok) return;
    const res = await API.delete(`/api/users.php?id=${id}`);
    if (res.success) { Toast.success('User deleted.'); setTimeout(()=>location.reload(),800); }
    else Toast.error(res.error||'Failed to delete.');
}

bindTableSearch('globalSearch','usersTable');
</script>

<?php require_once __DIR__ . '/../../includes/footer.php'; ?>

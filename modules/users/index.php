<?php
declare(strict_types=1);
require_once __DIR__.'/../../includes/auth.php';
require_once __DIR__.'/../../config/db.php';

if (!isAdministrator()) { http_response_code(403); exit('Access denied.'); }

$users = $conn->query("SELECT u.id,u.full_name,u.username,COALESCE(r.role_name,u.role) role_name,u.is_super,u.status,u.last_login FROM users u LEFT JOIN roles r ON r.id=u.role_id ORDER BY u.id DESC")->fetchAll();
$roles = $conn->query("SELECT id,role_name FROM roles WHERE status='Active' ORDER BY role_name")->fetchAll();
$staffOptions = $conn->query("SELECT id,employee_number,full_name FROM staff WHERE status='Active' AND user_id IS NULL ORDER BY full_name")->fetchAll();
$flash = $_SESSION['user_flash'] ?? null;
unset($_SESSION['user_flash']);

require_once __DIR__.'/../../includes/header.php';
require_once __DIR__.'/../../includes/sidebar.php';
?>
<main class="content">


<nav class="breadcrumbs" aria-label="Breadcrumb"><a href="<?= BASE_URL ?>/index.php">Dashboard</a><span aria-hidden="true">/</span><span class="current">User Management</span></nav>
<div class="page-heading"><div><h1>User Management</h1><p>Create and manage staff accounts. Only Administrators can access this module.</p></div></div>

<?php if ($flash): ?>
<div class="flash <?=($flash['type'] ?? 'success') === 'error' ? 'error' : 'success'?>"><?=e($flash['message'] ?? '')?></div>
<?php endif; ?>

<section class="panel user-create-panel">
    <h3 style="margin-top:0">Create New User</h3>
    <form method="post" action="store.php" class="form">
        <input type="hidden" name="csrf_token" value="<?=e(csrf_token())?>">
        <input type="hidden" name="action" value="create">

        <div class="field">
            <label>Full Name</label>
            <input name="full_name" required maxlength="150" placeholder="e.g. John Kamau">
        </div>
        <div class="field">
            <label>Password</label>
            <input type="password" name="password" required minlength="8" autocomplete="new-password">
        </div>
        <div class="field">
            <label>Role</label>
            <select name="role_id" required>
                <?php foreach ($roles as $r): ?><option value="<?= (int)$r['id'] ?>"><?=e($r['role_name'])?></option><?php endforeach; ?>
            </select>
        </div>
        <div class="field"><label>Link Staff Profile (optional)</label><select name="staff_id"><option value="">No staff profile</option><?php foreach($staffOptions as $s):?><option value="<?= (int)$s['id'] ?>"><?=e($s['employee_number'].' — '.$s['full_name'])?></option><?php endforeach;?></select>
        </div>
        <div>
            <button class="btn"><i class="fas fa-user-plus"></i> Create User</button>
        </div>
    </form>
    <small class="user-help">
        Username is generated automatically from the user's name. Email and phone are not required.
    </small>
</section>

<section class="panel user-register-panel">
    <h3 style="margin-top:0">Existing Users</h3>
    <div class="table-wrap"><table class="table user-table">
        <thead><tr><th>Name</th><th>Username</th><th>Role</th><th>Super</th><th>Status</th><th>Last Login</th><th>Actions</th></tr></thead>
        <tbody>
        <?php if (!$users): ?>
            <tr><td colspan="7"><div class="empty-state">No user accounts found.</div></td></tr>
        <?php else: foreach ($users as $u): ?>
            <tr>
                <td><?=e($u['full_name'])?></td>
                <td><strong><?=e($u['username'])?></strong></td>
                <td><?=e($u['role_name'])?></td>
                <td><?=!empty($u['is_super']) ? 'Yes' : 'No'?></td>
                <td><span class="badge <?=strtolower($u['status']) === 'active' ? 'active' : 'inactive'?>"><?=e($u['status'])?></span></td>
                <td><?=e($u['last_login'] ?? 'Never')?></td>
                <td>
                    <?php if ((int)$u['id'] !== (int)$_SESSION['user_id']): ?>
                    <div class="actions">
                        <a class="btn btn-secondary" href="edit.php?id=<?=e($u['id'])?>">Manage</a>
                        <?php if (empty($u['is_super'])): ?>
                        <form method="post" action="store.php" onsubmit="return confirm('Change this user account status?')"><input type="hidden" name="csrf_token" value="<?=e(csrf_token())?>"><input type="hidden" name="action" value="set_status"><input type="hidden" name="id" value="<?=(int)$u['id']?>"><input type="hidden" name="status" value="<?=$u['status']==='Active'?'Inactive':'Active'?>"><button class="btn btn-secondary"><?=$u['status']==='Active'?'Deactivate':'Reactivate'?></button></form>
                        <form method="post" action="store.php" onsubmit="return confirm('Permanently delete this user account? This is allowed only when no business history is linked.')"><input type="hidden" name="csrf_token" value="<?=e(csrf_token())?>"><input type="hidden" name="action" value="delete"><input type="hidden" name="id" value="<?=(int)$u['id']?>"><button class="btn btn-danger">Delete</button></form>
                        <?php endif; ?>
                    </div>
                    <?php else: ?>
                        <span style="color:#64748b">Current user</span>
                    <?php endif; ?>
                </td>
            </tr>
        <?php endforeach; endif; ?>
        </tbody>
    </table></div>
</section>
</main>
<?php require_once __DIR__.'/../../includes/footer.php'; ?>
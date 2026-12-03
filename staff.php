<?php
require 'config.php'; require_login(['admin']);
$depts = $pdo->query('SELECT * FROM departments ORDER BY name')->fetchAll();
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    if (($_POST['action'] ?? '') === 'add') {
        $n = trim($_POST['name'] ?? ''); $e = strtolower(trim($_POST['email'] ?? '')); $p = $_POST['password'] ?? '';
        $dep = (int)($_POST['department_id'] ?? 0) ?: null;
        if ($n === '' || !filter_var($e, FILTER_VALIDATE_EMAIL) || strlen($p) < 6) flash('Enter a name, valid email and a password of 6+ characters.', 'err');
        else try {
            $pdo->prepare("INSERT INTO users (name,email,phone,password,role,department_id) VALUES (?,?,?,?,'staff',?)")
                ->execute([$n, $e, trim($_POST['phone'] ?? '') ?: null, password_hash($p, PASSWORD_DEFAULT), $dep]);
            flash('Staff member added.');
        } catch (PDOException $ex) { flash('That email is already registered.', 'err'); }
    }
    if (($_POST['action'] ?? '') === 'delete') {
        $pdo->prepare("DELETE FROM users WHERE id=? AND role='staff'")->execute([(int)$_POST['id']]);
        flash('Staff member removed. Their complaints are now unassigned.');
    }
    redirect('staff.php');
}
$rows = $pdo->query("SELECT u.*, d.name dept,
    (SELECT COUNT(*) FROM complaints WHERE assigned_to=u.id AND status IN ('Assigned','In Progress')) active,
    (SELECT COUNT(*) FROM complaints WHERE assigned_to=u.id AND status='Resolved') done
    FROM users u LEFT JOIN departments d ON d.id=u.department_id WHERE u.role='staff' ORDER BY u.name")->fetchAll();
$page_title = 'Staff'; $page_sub = 'Field officers who handle complaints.';
include 'includes/header.php'; ?>
<form class="card form" method="post"><?= csrf_field() ?><input type="hidden" name="action" value="add">
  <label>Full name<input name="name" required></label>
  <label>Email<input type="email" name="email" required></label>
  <label>Phone<input type="tel" name="phone"></label>
  <label>Department<select name="department_id"><option value="0">Any department</option><?php foreach ($depts as $d) echo '<option value="' . $d['id'] . '">' . e($d['name']) . '</option>'; ?></select></label>
  <label class="full">Password<input type="password" name="password" minlength="6" required></label>
  <div class="full"><button class="btn pri">Add staff</button></div>
</form>
<div class="card"><?php if (!$rows): ?><p class="empty">No staff yet. Add your first officer above.</p><?php else: ?>
<div class="tablewrap"><table><thead><tr><th>Name</th><th>Department</th><th>Phone</th><th>Active</th><th>Resolved</th><th></th></tr></thead><tbody>
<?php foreach ($rows as $r): ?><tr>
  <td><b><?= e($r['name']) ?></b><br><span class="muted"><?= e($r['email']) ?></span></td><td><?= e($r['dept'] ?? 'Any') ?></td><td><?= e($r['phone']) ?></td>
  <td><?= $r['active'] ?></td><td><?= $r['done'] ?></td>
  <td><form method="post" data-delete><?= csrf_field() ?><input type="hidden" name="action" value="delete"><input type="hidden" name="id" value="<?= $r['id'] ?>"><button class="btn">Delete</button></form></td></tr>
<?php endforeach; ?></tbody></table></div><?php endif; ?></div>
<?php include 'includes/footer.php'; ?>
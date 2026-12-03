<?php
require 'config.php'; require_login(['admin']);
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    if (($_POST['action'] ?? '') === 'add') {
        $n = trim($_POST['name'] ?? '');
        if ($n === '') flash('Enter a department name.', 'err');
        else try {
            $pdo->prepare('INSERT INTO departments (name,description) VALUES (?,?)')->execute([$n, trim($_POST['description'] ?? '') ?: null]);
            flash('Department added.');
        } catch (PDOException $ex) { flash('That department already exists.', 'err'); }
    }
    if (($_POST['action'] ?? '') === 'delete') {
        $id = (int)$_POST['id'];
        $st = $pdo->prepare('SELECT COUNT(*) FROM complaints WHERE department_id=?'); $st->execute([$id]);
        if ($st->fetchColumn() > 0) flash('This department has complaints and cannot be deleted.', 'err');
        else { $pdo->prepare('DELETE FROM departments WHERE id=?')->execute([$id]); flash('Department deleted.'); }
    }
    redirect('departments.php');
}
$rows = $pdo->query('SELECT d.*, (SELECT COUNT(*) FROM complaints WHERE department_id=d.id) total,
    (SELECT COUNT(*) FROM users WHERE department_id=d.id AND role="staff") staff FROM departments d ORDER BY d.name')->fetchAll();
$page_title = 'Departments'; $page_sub = 'Teams that complaints are routed to.';
include 'includes/header.php'; ?>
<form class="card form" method="post"><?= csrf_field() ?><input type="hidden" name="action" value="add">
  <label>Name<input name="name" required maxlength="100"></label>
  <label>Description<input name="description" maxlength="255"></label>
  <div class="full"><button class="btn pri">Add department</button></div>
</form>
<div class="card"><div class="tablewrap"><table><thead><tr><th>Department</th><th>Description</th><th>Staff</th><th>Complaints</th><th></th></tr></thead><tbody>
<?php foreach ($rows as $r): ?><tr>
  <td><b><?= e($r['name']) ?></b></td><td class="muted"><?= e($r['description']) ?></td><td><?= $r['staff'] ?></td><td><?= $r['total'] ?></td>
  <td><form method="post" data-delete><?= csrf_field() ?><input type="hidden" name="action" value="delete"><input type="hidden" name="id" value="<?= $r['id'] ?>"><button class="btn">Delete</button></form></td></tr>
<?php endforeach; ?></tbody></table></div></div>
<?php include 'includes/footer.php'; ?>
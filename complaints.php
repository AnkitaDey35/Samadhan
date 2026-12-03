<?php
require 'config.php'; require_login();
$u = user(); $role = $u['role']; $err = '';
$depts = $pdo->query('SELECT * FROM departments ORDER BY name')->fetchAll();
$deptIds = array_column($depts, 'id');
$staffList = $role === 'admin' ? $pdo->query("SELECT id,name,department_id FROM users WHERE role='staff' ORDER BY name")->fetchAll() : [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check(); $action = $_POST['action'] ?? '';

    // Citizen submits a complaint
    if ($action === 'add' && $role === 'citizen') {
        $t = trim($_POST['title'] ?? ''); $d = trim($_POST['description'] ?? ''); $l = trim($_POST['location'] ?? '');
        $dep = (int)($_POST['department_id'] ?? 0); $p = $_POST['priority'] ?? '';
        if ($t === '' || $d === '' || $l === '' || !in_array($dep, $deptIds) || !in_array($p, PRIORITIES)) $err = 'Fill in every field before submitting.';
        else {
            $pdo->prepare('INSERT INTO complaints (citizen_id,department_id,title,description,location,priority) VALUES (?,?,?,?,?,?)')
                ->execute([$u['id'], $dep, $t, $d, $l, $p]);
            log_update($pdo, $pdo->lastInsertId(), $u['id'], 'Pending', 'Complaint received');
            flash('Complaint submitted. You can track it here.');
            redirect('complaints.php');
        }
    }

    // Admin or staff updates a complaint
    if ($action === 'update' && in_array($role, ['admin', 'staff'])) {
        $id = (int)($_POST['id'] ?? 0); $status = $_POST['status'] ?? ''; $remark = trim($_POST['remark'] ?? '');
        $st = $pdo->prepare('SELECT * FROM complaints WHERE id = ?'); $st->execute([$id]); $c = $st->fetch();
        $allowed = $role === 'admin' ? STATUSES : ['In Progress', 'Resolved'];
        if (!$c || !in_array($status, $allowed, true)) { flash('Invalid update.', 'err'); redirect('complaints.php'); }
        if ($role === 'staff' && (int)$c['assigned_to'] !== (int)$u['id']) { http_response_code(403); die('Access denied.'); }

        $assigned = $c['assigned_to'];
        if ($role === 'admin') {
            $assigned = (int)($_POST['assigned_to'] ?? 0) ?: null;
            if ($assigned && $status === 'Pending') $status = 'Assigned';
            if (!$assigned && $status === 'Assigned') $status = 'Pending';
        }
        $pdo->prepare('UPDATE complaints SET status=?, assigned_to=?, resolved_at=? WHERE id=?')
            ->execute([$status, $assigned, $status === 'Resolved' ? date('Y-m-d H:i:s') : null, $id]);
        log_update($pdo, $id, $u['id'], $status, $remark ?: null);
        flash('Complaint #' . $id . ' updated.');
        redirect('complaints.php');
    }
}

// Listing with filters
$f = $_GET['status'] ?? ''; $q = trim($_GET['q'] ?? ''); $dp = (int)($_GET['dept'] ?? 0);
[$w, $args] = scope();
$sql = "SELECT c.*, d.name dept, cu.name citizen, cu.phone, st.name staff, fb.rating
        FROM complaints c JOIN departments d ON d.id=c.department_id JOIN users cu ON cu.id=c.citizen_id
        LEFT JOIN users st ON st.id=c.assigned_to LEFT JOIN feedback fb ON fb.complaint_id=c.id WHERE $w";
if (in_array($f, STATUSES)) { $sql .= ' AND c.status = ?'; $args[] = $f; }
if ($dp) { $sql .= ' AND c.department_id = ?'; $args[] = $dp; }
if ($q !== '') { $sql .= ' AND (c.title LIKE ? OR c.location LIKE ? OR cu.name LIKE ? OR c.id = ?)'; array_push($args, "%$q%", "%$q%", "%$q%", (int)ltrim($q, '#')); }
$st = $pdo->prepare($sql . ' ORDER BY c.created_at DESC'); $st->execute($args); $rows = $st->fetchAll();

// Activity timeline for all listed complaints (one query)
$timeline = [];
if ($rows) {
    $ids = array_column($rows, 'id');
    $st = $pdo->prepare('SELECT cu.*, u.name FROM complaint_updates cu JOIN users u ON u.id=cu.user_id WHERE cu.complaint_id IN (' . implode(',', array_fill(0, count($ids), '?')) . ') ORDER BY cu.id');
    $st->execute($ids);
    foreach ($st as $r) $timeline[$r['complaint_id']][] = $r;
}

$showForm = $role === 'citizen' && (isset($_GET['new']) || $err);
$page_title = ['admin' => 'Complaints', 'staff' => 'My assignments', 'citizen' => 'My complaints'][$role];
$page_sub = ['admin' => 'Assign, update and track every request.', 'staff' => 'Update the work assigned to you.', 'citizen' => 'Submit and track your requests.'][$role];
include 'includes/header.php'; ?>

<?php if ($showForm): ?>
<form class="card form" method="post">
  <?php if ($err): ?><p class="alert full"><?= e($err) ?></p><?php endif; ?>
  <?= csrf_field() ?><input type="hidden" name="action" value="add">
  <label class="full">Title<input name="title" maxlength="150" placeholder="Short summary of the problem" required value="<?= e($_POST['title'] ?? '') ?>"></label>
  <label>Department<select name="department_id"><?php foreach ($depts as $d) echo '<option value="' . $d['id'] . '">' . e($d['name']) . '</option>'; ?></select></label>
  <label>Priority<select name="priority"><?php foreach (PRIORITIES as $p) echo '<option>' . $p . '</option>'; ?></select></label>
  <label class="full">Location<input name="location" placeholder="Street, ward or landmark" required value="<?= e($_POST['location'] ?? '') ?>"></label>
  <label class="full">What happened?<textarea name="description" rows="4" placeholder="Describe the problem and when it started" required><?= e($_POST['description'] ?? '') ?></textarea></label>
  <div class="full"><button class="btn pri">Submit complaint</button> <a class="btn" href="complaints.php">Cancel</a></div>
</form>
<?php endif; ?>

<form class="filters" method="get">
  <input name="q" value="<?= e($q) ?>" placeholder="Search by ID, title, location or name" aria-label="Search">
  <select name="status" onchange="this.form.submit()" aria-label="Status"><option value="">All statuses</option>
    <?php foreach (STATUSES as $s) echo '<option' . ($f === $s ? ' selected' : '') . '>' . $s . '</option>'; ?></select>
  <select name="dept" onchange="this.form.submit()" aria-label="Department"><option value="0">All departments</option>
    <?php foreach ($depts as $d) echo '<option value="' . $d['id'] . '"' . ($dp == $d['id'] ? ' selected' : '') . '>' . e($d['name']) . '</option>'; ?></select>
  <button class="btn">Search</button>
</form>

<?php if (!$rows): ?><div class="card"><p class="empty">No complaints found.</p></div><?php endif; ?>
<?php foreach ($rows as $r): ?>
<div class="card">
  <div class="head">
    <div><span class="id">#<?= $r['id'] ?></span> <?= badge($r['status']) ?>
      <h3 style="margin:6px 0 2px"><?= e($r['title']) ?></h3>
      <span class="muted"><?= e($r['dept']) ?> · <?= e($r['location']) ?> · <?= date('d M Y', strtotime($r['created_at'])) ?></span></div>
    <?= priority_dot($r['priority']) ?>
  </div>
  <?= tracker($r['status']) ?>
  <p style="margin:14px 0 6px"><?= e($r['description']) ?></p>
  <p class="muted"><?php if ($role !== 'citizen'): ?>Reported by <b><?= e($r['citizen']) ?></b><?= $r['phone'] ? ' (' . e($r['phone']) . ')' : '' ?> · <?php endif; ?>Assigned to <b><?= $r['staff'] ? e($r['staff']) : 'nobody yet' ?></b></p>

  <details><summary>Activity (<?= count($timeline[$r['id']] ?? []) ?>)</summary>
    <ul class="tl"><?php foreach ($timeline[$r['id']] ?? [] as $t): ?>
      <li><b><?= e($t['status']) ?></b><?= $t['remark'] ? ' — ' . e($t['remark']) : '' ?><small><?= e($t['name']) ?> · <?= date('d M Y, h:i A', strtotime($t['created_at'])) ?></small></li>
    <?php endforeach; ?></ul></details>

  <?php if ($role === 'admin'): ?>
  <form class="inline" method="post" data-confirm><?= csrf_field() ?>
    <input type="hidden" name="action" value="update"><input type="hidden" name="id" value="<?= $r['id'] ?>">
    <select name="assigned_to" aria-label="Assign to"><option value="">Unassigned</option>
      <?php foreach ($staffList as $s) if (!$s['department_id'] || $s['department_id'] == $r['department_id'] || $s['id'] == $r['assigned_to'])
        echo '<option value="' . $s['id'] . '"' . ($s['id'] == $r['assigned_to'] ? ' selected' : '') . '>' . e($s['name']) . '</option>'; ?></select>
    <select name="status" aria-label="Status"><?php foreach (STATUSES as $s) echo '<option' . ($r['status'] === $s ? ' selected' : '') . '>' . $s . '</option>'; ?></select>
    <input name="remark" placeholder="Remark for the citizen" aria-label="Remark">
    <button class="btn pri">Save</button></form>
  <?php elseif ($role === 'staff' && !in_array($r['status'], ['Resolved', 'Rejected'])): ?>
  <form class="inline" method="post" data-confirm><?= csrf_field() ?>
    <input type="hidden" name="action" value="update"><input type="hidden" name="id" value="<?= $r['id'] ?>">
    <select name="status" aria-label="Status"><option<?= $r['status'] === 'In Progress' ? ' selected' : '' ?>>In Progress</option><option>Resolved</option></select>
    <input name="remark" placeholder="What was done?" aria-label="Remark">
    <button class="btn pri">Update</button></form>
  <?php elseif ($role === 'citizen' && $r['status'] === 'Resolved'): ?>
    <?php if ($r['rating']): ?><p class="remark">You rated this <b><?= $r['rating'] ?>/5</b>. Thank you for the feedback.</p>
    <?php else: ?>
    <form class="inline" method="post" action="feedback.php"><?= csrf_field() ?><input type="hidden" name="complaint_id" value="<?= $r['id'] ?>">
      <select name="rating" aria-label="Rating"><?php for ($i = 5; $i >= 1; $i--) echo "<option value=\"$i\">$i / 5</option>"; ?></select>
      <input name="comment" maxlength="255" placeholder="How was the service? (optional)">
      <button class="btn pri">Rate service</button></form>
    <?php endif; ?>
  <?php endif; ?>
</div>
<?php endforeach; ?>
<?php include 'includes/footer.php'; ?>
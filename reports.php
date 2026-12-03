<?php
require 'config.php'; require_login(['admin']);
$from = $_GET['from'] ?? date('Y-m-d', strtotime('-30 day')); $to = $_GET['to'] ?? date('Y-m-d');
if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $from)) $from = date('Y-m-d', strtotime('-30 day'));
if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $to)) $to = date('Y-m-d');
$range = [$from . ' 00:00:00', $to . ' 23:59:59'];

$st = $pdo->prepare('SELECT status, COUNT(*) n FROM complaints WHERE created_at BETWEEN ? AND ? GROUP BY status'); $st->execute($range);
$by = array_fill_keys(STATUSES, 0); foreach ($st as $r) $by[$r['status']] = (int)$r['n']; $total = array_sum($by);

$st = $pdo->prepare("SELECT d.name, COUNT(*) total, SUM(c.status='Resolved') resolved,
    ROUND(AVG(CASE WHEN c.status='Resolved' THEN TIMESTAMPDIFF(HOUR,c.created_at,c.resolved_at) END),1) hrs
    FROM complaints c JOIN departments d ON d.id=c.department_id WHERE c.created_at BETWEEN ? AND ? GROUP BY d.id ORDER BY total DESC");
$st->execute($range); $byDept = $st->fetchAll();

$st = $pdo->prepare("SELECT u.name, COUNT(*) assigned, SUM(c.status='Resolved') resolved
    FROM complaints c JOIN users u ON u.id=c.assigned_to WHERE c.created_at BETWEEN ? AND ? GROUP BY u.id ORDER BY resolved DESC");
$st->execute($range); $byStaff = $st->fetchAll();

$st = $pdo->prepare('SELECT ROUND(AVG(f.rating),1) FROM feedback f JOIN complaints c ON c.id=f.complaint_id WHERE c.created_at BETWEEN ? AND ?');
$st->execute($range); $rating = $st->fetchColumn();

$page_title = 'Reports'; $page_sub = 'Performance for the selected period.';
include 'includes/header.php'; ?>
<form class="filters" method="get">
  <label>From <input type="date" name="from" value="<?= e($from) ?>"></label>
  <label>To <input type="date" name="to" value="<?= e($to) ?>"></label>
  <button class="btn pri">Apply</button><button class="btn" type="button" onclick="window.print()">Print</button>
</form>
<div class="grid4">
  <div class="card stat"><small>Complaints received</small><div class="n"><?= $total ?></div></div>
  <div class="card stat"><small>Resolved</small><div class="n"><?= $by['Resolved'] ?></div><span class="delta up"><?= $total ? round($by['Resolved'] / $total * 100) : 0 ?>% of total</span></div>
  <div class="card stat"><small>Still open</small><div class="n"><?= $by['Pending'] + $by['Assigned'] + $by['In Progress'] ?></div></div>
  <div class="card stat"><small>Average rating</small><div class="n"><?= $rating ?: '–' ?></div></div>
</div>
<div class="card"><h3>By department</h3>
<?php if (!$byDept): ?><p class="empty">No complaints in this period.</p><?php else: ?>
<div class="tablewrap"><table><thead><tr><th>Department</th><th>Received</th><th>Resolved</th><th>Avg. resolution (hours)</th></tr></thead><tbody>
<?php foreach ($byDept as $r): ?><tr><td><b><?= e($r['name']) ?></b></td><td><?= $r['total'] ?></td><td><?= (int)$r['resolved'] ?></td><td><?= $r['hrs'] ?? '–' ?></td></tr><?php endforeach; ?>
</tbody></table></div><?php endif; ?></div>
<div class="card"><h3>By staff member</h3>
<?php if (!$byStaff): ?><p class="empty">No assigned complaints in this period.</p><?php else: ?>
<div class="tablewrap"><table><thead><tr><th>Staff</th><th>Assigned</th><th>Resolved</th></tr></thead><tbody>
<?php foreach ($byStaff as $r): ?><tr><td><b><?= e($r['name']) ?></b></td><td><?= $r['assigned'] ?></td><td><?= (int)$r['resolved'] ?></td></tr><?php endforeach; ?>
</tbody></table></div><?php endif; ?></div>
<?php include 'includes/footer.php'; ?>
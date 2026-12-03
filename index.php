<?php
require 'config.php'; require_login();
$u = user(); [$w, $a] = scope();
$c = status_counts($pdo);

$st = $pdo->prepare("SELECT COUNT(*) FROM complaints c WHERE $w AND c.created_at >= NOW() - INTERVAL 7 DAY");
$st->execute($a); $week = (int)$st->fetchColumn();
$rate = $c['Total'] ? round($c['Resolved'] / $c['Total'] * 100) : 0;

// Complaints per day, last 7 days
$st = $pdo->prepare("SELECT DATE(c.created_at) d, COUNT(*) n FROM complaints c WHERE $w AND c.created_at >= CURDATE() - INTERVAL 6 DAY GROUP BY d");
$st->execute($a); $perDay = [];
foreach ($st as $r) $perDay[$r['d']] = (int)$r['n'];
$days = [];
for ($i = 6; $i >= 0; $i--) { $d = date('Y-m-d', strtotime("-$i day")); $days[] = [date('D', strtotime($d)), $perDay[$d] ?? 0]; }
$dmax = max(array_column($days, 1)) ?: 1;

// By department
$st = $pdo->prepare("SELECT d.name, COUNT(*) n FROM complaints c JOIN departments d ON d.id=c.department_id WHERE $w GROUP BY d.id ORDER BY n DESC");
$st->execute($a); $depts = $st->fetchAll();
$cmax = max(array_column($depts, 'n') ?: [1]);

// Latest active complaints
$st = $pdo->prepare("SELECT c.*, d.name dept, cu.name citizen FROM complaints c
    JOIN departments d ON d.id=c.department_id JOIN users cu ON cu.id=c.citizen_id
    WHERE $w AND c.status IN ('Pending','Assigned','In Progress')
    ORDER BY FIELD(c.priority,'Urgent','High','Normal'), c.created_at DESC LIMIT 6");
$st->execute($a); $recent = $st->fetchAll();

$page_title = 'Overview';
$page_sub = ['admin' => 'Everything citizens reported, at a glance.', 'staff' => 'Your assigned work.', 'citizen' => 'Where your requests stand.'][$u['role']];
include 'includes/header.php'; ?>
<div class="grid4">
  <div class="card stat"><small>Total complaints</small><div class="n"><?= $c['Total'] ?></div><span class="delta"><?= $week ?> new this week</span></div>
  <div class="card stat"><small>Pending</small><div class="n"><?= $c['Pending'] + $c['Assigned'] ?></div><span class="delta dn">Awaiting action</span></div>
  <div class="card stat"><small>In progress</small><div class="n"><?= $c['In Progress'] ?></div><span class="delta">Being handled</span></div>
  <div class="card stat"><small>Resolved</small><div class="n"><?= $c['Resolved'] ?></div><span class="delta up"><?= $rate ?>% resolution rate</span></div>
</div>
<div class="row2">
  <div class="card"><h3>Complaints per day</h3>
    <div class="bars">
      <?php foreach ($days as $d): ?><div><b><?= $d[1] ?></b><span style="height:<?= max(6, round($d[1] / $dmax * 130)) ?>px"></span><em><?= $d[0] ?></em></div><?php endforeach; ?>
    </div></div>
  <div class="card"><h3>By department</h3>
    <?php if (!$depts) echo '<p class="empty">No data yet.</p>'; ?>
    <?php foreach ($depts as $k): ?><div class="cat"><span><?= e($k['name']) ?></span><div class="meter"><i style="width:<?= round($k['n'] / $cmax * 100) ?>%"></i></div><?= $k['n'] ?></div><?php endforeach; ?>
  </div>
</div>
<div class="card">
  <div class="head"><h3>Needs attention</h3>
    <a class="btn pri" href="<?= $u['role'] === 'citizen' ? 'complaints.php?new=1' : 'complaints.php' ?>"><?= $u['role'] === 'citizen' ? 'New complaint' : 'Manage all' ?></a></div>
  <?php if (!$recent): ?><p class="empty">Nothing waiting right now.</p><?php else: ?>
  <div class="tablewrap"><table><thead><tr><th>ID</th><th>Complaint</th><th>Department</th><th>Priority</th><th>Status</th></tr></thead><tbody>
  <?php foreach ($recent as $r): ?><tr>
    <td class="id">#<?= $r['id'] ?></td><td><b><?= e($r['title']) ?></b><br><span class="muted"><?= e($r['location']) ?></span></td>
    <td><?= e($r['dept']) ?></td><td><?= priority_dot($r['priority']) ?></td><td><?= badge($r['status']) ?></td></tr><?php endforeach; ?>
  </tbody></table></div><?php endif; ?>
</div>
<?php include 'includes/footer.php'; ?>
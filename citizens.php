<?php
require 'config.php'; require_login(['admin']);
$q = trim($_GET['q'] ?? '');
$sql = "SELECT u.*, (SELECT COUNT(*) FROM complaints WHERE citizen_id=u.id) total,
        (SELECT COUNT(*) FROM complaints WHERE citizen_id=u.id AND status='Resolved') resolved
        FROM users u WHERE u.role='citizen'"; $args = [];
if ($q !== '') { $sql .= ' AND (u.name LIKE ? OR u.email LIKE ? OR u.phone LIKE ?)'; $args = ["%$q%", "%$q%", "%$q%"]; }
$st = $pdo->prepare($sql . ' ORDER BY u.created_at DESC'); $st->execute($args); $rows = $st->fetchAll();
$page_title = 'Citizens'; $page_sub = 'Registered users and how many requests they have made.';
include 'includes/header.php'; ?>
<form class="filters" method="get"><input name="q" value="<?= e($q) ?>" placeholder="Search by name, email or phone" aria-label="Search"><button class="btn">Search</button></form>
<div class="card"><?php if (!$rows): ?><p class="empty">No citizens found.</p><?php else: ?>
<div class="tablewrap"><table><thead><tr><th>Name</th><th>Phone</th><th>Joined</th><th>Complaints</th><th>Resolved</th></tr></thead><tbody>
<?php foreach ($rows as $r): ?><tr>
  <td><b><?= e($r['name']) ?></b><br><span class="muted"><?= e($r['email']) ?></span></td><td><?= e($r['phone']) ?></td>
  <td><?= date('d M Y', strtotime($r['created_at'])) ?></td><td><?= $r['total'] ?></td><td><?= $r['resolved'] ?></td></tr>
<?php endforeach; ?></tbody></table></div><?php endif; ?></div>
<?php include 'includes/footer.php'; ?>
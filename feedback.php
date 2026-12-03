<?php
require 'config.php'; require_login(['admin', 'citizen']);
$u = user();

// Citizen submits a rating
if ($_SERVER['REQUEST_METHOD'] === 'POST' && $u['role'] === 'citizen') {
    csrf_check();
    $cid = (int)($_POST['complaint_id'] ?? 0); $rating = (int)($_POST['rating'] ?? 0);
    $st = $pdo->prepare("SELECT id FROM complaints WHERE id=? AND citizen_id=? AND status='Resolved'"); $st->execute([$cid, $u['id']]);
    if (!$st->fetch() || $rating < 1 || $rating > 5) flash('Could not save your feedback.', 'err');
    else try {
        $pdo->prepare('INSERT INTO feedback (complaint_id,citizen_id,rating,comment) VALUES (?,?,?,?)')
            ->execute([$cid, $u['id'], $rating, trim($_POST['comment'] ?? '') ?: null]);
        flash('Thank you for your feedback.');
    } catch (PDOException $ex) { flash('You have already rated this complaint.', 'err'); }
    redirect('complaints.php');
}
if ($u['role'] === 'citizen') redirect('complaints.php');

$avg = $pdo->query('SELECT ROUND(AVG(rating),1) FROM feedback')->fetchColumn();
$rows = $pdo->query('SELECT f.*, c.title, cu.name citizen, st.name staff FROM feedback f
    JOIN complaints c ON c.id=f.complaint_id JOIN users cu ON cu.id=f.citizen_id LEFT JOIN users st ON st.id=c.assigned_to
    ORDER BY f.created_at DESC')->fetchAll();
$page_title = 'Feedback'; $page_sub = 'How citizens rated resolved complaints.';
include 'includes/header.php'; ?>
<div class="grid4"><div class="card stat"><small>Average rating</small><div class="n"><?= $avg ?: '–' ?><?= $avg ? ' / 5' : '' ?></div></div>
<div class="card stat"><small>Total ratings</small><div class="n"><?= count($rows) ?></div></div></div>
<div class="card"><?php if (!$rows): ?><p class="empty">No feedback yet.</p><?php else: ?>
<div class="tablewrap"><table><thead><tr><th>Complaint</th><th>Citizen</th><th>Handled by</th><th>Rating</th><th>Comment</th></tr></thead><tbody>
<?php foreach ($rows as $r): ?><tr>
  <td><span class="id">#<?= $r['complaint_id'] ?></span> <?= e($r['title']) ?></td><td><?= e($r['citizen']) ?></td><td><?= e($r['staff'] ?? '–') ?></td>
  <td><b><?= $r['rating'] ?>/5</b></td><td class="muted"><?= e($r['comment']) ?></td></tr>
<?php endforeach; ?></tbody></table></div><?php endif; ?></div>
<?php include 'includes/footer.php'; ?>
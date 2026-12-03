<?php
// Set $page_title (and optionally $page_sub, $bare = true for login-type pages) before including
$bare = !empty($bare);
$u = user();
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title><?= e($page_title ?? 'Samadhan') ?> – Samadhan</title>
<script>try{var t=localStorage.getItem("theme");if(t)document.documentElement.dataset.theme=t}catch(e){}</script>
<link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
<link rel="stylesheet" href="assets/style.css">
</head>
<body>
<?php if ($bare || !$u): ?>
<main class="auth">
<?php else:
    $role = $u['role'];
    if ($role === 'admin') {
        $pending = (int)$pdo->query("SELECT COUNT(*) FROM complaints WHERE status='Pending'")->fetchColumn();
        $nav = ['index.php' => ['▦', 'Overview', 0], 'complaints.php' => ['☰', 'Complaints', $pending],
                'departments.php' => ['▣', 'Departments', 0], 'staff.php' => ['☺', 'Staff', 0],
                'citizens.php' => ['♟', 'Citizens', 0], 'feedback.php' => ['★', 'Feedback', 0], 'reports.php' => ['◔', 'Reports', 0]];
    } elseif ($role === 'staff') {
        $nav = ['index.php' => ['▦', 'Overview', 0], 'complaints.php' => ['☰', 'My assignments', 0]];
    } else {
        $nav = ['index.php' => ['▦', 'Overview', 0], 'complaints.php?new=1' => ['＋', 'New complaint', 0], 'complaints.php' => ['☰', 'My complaints', 0]];
    }
    $here = basename($_SERVER['PHP_SELF']) . (isset($_GET['new']) ? '?new=1' : '');
?>
<div class="app">
<aside>
  <div class="logo"><i>✦</i>Samadhan</div>
  <nav aria-label="Main">
    <?php foreach ($nav as $href => [$icon, $label, $badge]): ?>
      <a href="<?= $href ?>"<?= $href === $here ? ' aria-current="true"' : '' ?>><span><?= $icon ?></span><?= $label ?><?= $badge ? '<em class="badge">' . $badge . '</em>' : '' ?></a>
    <?php endforeach; ?>
  </nav>
  <div class="sidecard"><b><?= e($u['name']) ?></b><?= ucfirst($role) ?><br><a href="logout.php">Log out</a></div>
</aside>
<main>
<header class="top">
  <div><h1><?= e($page_title ?? '') ?></h1><?php if (!empty($page_sub)): ?><p class="sub"><?= e($page_sub) ?></p><?php endif; ?></div>
  <div class="tools"><button class="btn" id="theme" type="button" aria-label="Toggle dark mode">◐</button></div>
</header>
<?php endif; show_flash(); ?>

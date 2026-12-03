<?php
require 'config.php';
if (user()) redirect('index.php');
$err = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $st = $pdo->prepare('SELECT * FROM users WHERE email = ?');
    $st->execute([strtolower(trim($_POST['email'] ?? ''))]);
    $u = $st->fetch();
    if ($u && password_verify($_POST['password'] ?? '', $u['password'])) {
        session_regenerate_id(true);
        $_SESSION['user'] = ['id' => $u['id'], 'name' => $u['name'], 'role' => $u['role']];
        redirect('index.php');
    }
    $err = 'Email or password is incorrect.';
}
$page_title = 'Log in'; $bare = true;
include 'includes/header.php'; ?>
<form class="card authbox" method="post">
  <div class="logo dark"><i>✦</i>Samadhan</div><h1>Log in</h1>
  <?php if ($err): ?><p class="alert"><?= e($err) ?></p><?php endif; ?>
  <?= csrf_field() ?>
  <label>Email<input type="email" name="email" required></label>
  <label>Password<input type="password" name="password" required></label>
  <button class="btn pri">Log in</button>
  <p class="sub">New citizen? <a href="register.php">Create an account</a></p>
</form>
<?php include 'includes/footer.php'; ?>
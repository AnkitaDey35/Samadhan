<?php
// Run once to create the first admin, then DELETE this file.
require 'config.php';
$exists = (int)$pdo->query("SELECT COUNT(*) FROM users WHERE role='admin'")->fetchColumn() > 0;
$err = '';
if (!$exists && $_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $name = trim($_POST['name'] ?? ''); $email = strtolower(trim($_POST['email'] ?? '')); $pass = $_POST['password'] ?? '';
    if ($name === '' || !filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($pass) < 6) $err = 'Enter a name, a valid email and a password of 6+ characters.';
    else {
        try {
            $pdo->prepare("INSERT INTO users (name,email,password,role) VALUES (?,?,?,'admin')")
                ->execute([$name, $email, password_hash($pass, PASSWORD_DEFAULT)]);
            flash('Admin created. Log in, then delete setup_admin.php.');
            redirect('login.php');
        } catch (PDOException $ex) { $err = 'That email is already registered.'; }
    }
}
$page_title = 'Setup admin'; $bare = true;
include 'includes/header.php'; ?>
<form class="card authbox" method="post">
  <div class="logo dark"><i>✦</i>Samadhan</div><h1>Create admin</h1>
  <?php if ($exists): ?>
    <p class="alert">An admin already exists. Delete this file from the server.</p>
  <?php else: ?>
    <?php if ($err): ?><p class="alert"><?= e($err) ?></p><?php endif; ?>
    <?= csrf_field() ?>
    <label>Name<input name="name" required></label>
    <label>Email<input type="email" name="email" required></label>
    <label>Password<input type="password" name="password" minlength="6" required></label>
    <button class="btn pri">Create admin</button>
  <?php endif; ?>
</form>
<?php include 'includes/footer.php'; ?>
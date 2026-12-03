<?php
require 'config.php';
if (user()) redirect('index.php');
$err = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $name = trim($_POST['name'] ?? ''); $email = strtolower(trim($_POST['email'] ?? ''));
    $phone = trim($_POST['phone'] ?? ''); $pass = $_POST['password'] ?? '';
    if ($name === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) $err = 'Enter your name and a valid email address.';
    elseif ($phone !== '' && !preg_match('/^[0-9+\- ]{8,15}$/', $phone)) $err = 'Enter a valid phone number.';
    elseif (strlen($pass) < 6) $err = 'Password must be at least 6 characters.';
    else {
        $st = $pdo->prepare('SELECT id FROM users WHERE email = ?'); $st->execute([$email]);
        if ($st->fetch()) $err = 'An account with this email already exists. Log in instead.';
        else {
            $pdo->prepare("INSERT INTO users (name,email,phone,password,role) VALUES (?,?,?,?,'citizen')")
                ->execute([$name, $email, $phone ?: null, password_hash($pass, PASSWORD_DEFAULT)]);
            flash('Account created. Log in to continue.');
            redirect('login.php');
        }
    }
}
$page_title = 'Create account'; $bare = true;
include 'includes/header.php'; ?>
<form class="card authbox" method="post">
  <div class="logo dark"><i>✦</i>Samadhan</div><h1>Create account</h1>
  <?php if ($err): ?><p class="alert"><?= e($err) ?></p><?php endif; ?>
  <?= csrf_field() ?>
  <label>Full name<input name="name" required value="<?= e($_POST['name'] ?? '') ?>"></label>
  <label>Email<input type="email" name="email" required value="<?= e($_POST['email'] ?? '') ?>"></label>
  <label>Phone (optional)<input type="tel" name="phone" value="<?= e($_POST['phone'] ?? '') ?>"></label>
  <label>Password<input type="password" name="password" minlength="6" required></label>
  <button class="btn pri">Create account</button>
  <p class="sub">Already registered? <a href="login.php">Log in</a></p>
</form>
<?php include 'includes/footer.php'; ?>
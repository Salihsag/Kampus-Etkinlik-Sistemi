<?php
require_once __DIR__ . '/../../includes/bootstrap.php';
if (is_logged_in()) redirect('index.php');

$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';

    if (!csrf_check()) {
        $error = 'Oturum süresi doldu, lütfen tekrar deneyin.';
    } elseif ($email === '' || $password === '') {
        $error = 'Lütfen e-posta ve şifrenizi girin.';
    } else {
        $stmt = $conn->prepare('SELECT * FROM users WHERE email = ?');
        $stmt->execute([$email]);
        $user = $stmt->fetch();

        if ($user && password_verify($password, $user['password_hash'])) {
            session_regenerate_id(true);           // oturum sabitleme saldırısına karşı
            $_SESSION['user_id']   = (int) $user['id'];
            $_SESSION['user_name'] = $user['name'];
            $_SESSION['user_role'] = $user['role'];
            if ($user['role'] === 'admin') redirect('admin/index.php');
            $m = $conn->prepare('SELECT 1 FROM club_managers WHERE user_id = ? LIMIT 1');
            $m->execute([$user['id']]);
            redirect($m->fetchColumn() ? 'admin/etkinlikler.php' : 'index.php');
        }
        $error = 'E-posta veya şifre hatalı!';
    }
}
$pageTitle = 'Giriş Yap';
include __DIR__ . '/../../includes/header.php';
?>
<div class="auth card card-pad">
    <h1>Hoş geldin 👋</h1>
    <p class="sub" style="margin-bottom:22px">Hesabınla giriş yap, etkinliklere başvur.</p>
    <?php if ($error): ?><div class="alert alert-error"><?= e($error) ?></div><?php endif; ?>
    <form method="POST" data-validate novalidate>
        <?= csrf_field() ?>
        <div class="form-group"><label for="email">E-posta</label>
            <input class="input" type="email" id="email" name="email" value="<?= e($_POST['email'] ?? '') ?>" required autocomplete="email"></div>
        <div class="form-group"><label for="password">Şifre</label>
            <input class="input" type="password" id="password" name="password" required autocomplete="current-password"></div>
        <button class="btn btn-primary btn-block" type="submit">Giriş Yap</button>
    </form>
    <p class="sub" style="margin-top:18px;text-align:center">Hesabın yok mu? <a href="register.php">Kayıt ol</a></p>
</div>
<?php include __DIR__ . '/../../includes/footer.php'; ?>

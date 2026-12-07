<?php
require_once __DIR__ . '/../../includes/bootstrap.php';
if (is_logged_in()) redirect('index.php');

$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name  = trim($_POST['name'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $pass  = $_POST['password'] ?? '';
    $pass2 = $_POST['password_confirm'] ?? '';

    if (!csrf_check()) {
        $error = 'Oturum süresi doldu, lütfen tekrar deneyin.';
    } elseif ($name === '' || $email === '' || $pass === '' || $pass2 === '') {
        $error = 'Lütfen tüm alanları doldurun.';
    } elseif (mb_strlen($name) < 3 || mb_strlen($name) > 100) {
        $error = 'Ad soyad 3 ile 100 karakter arasında olmalıdır.';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($email) > 100) {
        $error = 'Geçerli bir e-posta adresi girin.';
    } elseif ($pass !== $pass2) {
        $error = 'Şifreler birbiriyle uyuşmuyor.';
    } elseif (strlen($pass) < 5) {
        $error = 'Şifreniz en az 5 karakter uzunluğunda olmalıdır.';
    } else {
        $stmt = $conn->prepare('SELECT id FROM users WHERE email = ?');
        $stmt->execute([$email]);
        if ($stmt->fetch()) {
            $error = 'Bu e-posta adresi zaten kayıtlı.';
        } else {
            $ins = $conn->prepare("INSERT INTO users (name, email, password_hash, role) VALUES (?, ?, ?, 'user')");
            $ins->execute([$name, $email, password_hash($pass, PASSWORD_DEFAULT)]);
            flash('success', 'Kayıt başarılı! Şimdi giriş yapabilirsiniz.');
            redirect('assets/php/login.php');
        }
    }
}
$pageTitle = 'Kayıt Ol';
include __DIR__ . '/../../includes/header.php';
?>
<div class="auth card card-pad">
    <h1>Hesap oluştur</h1>
    <p class="sub" style="margin-bottom:22px">Birkaç saniyede kayıt ol, etkinliklere katıl.</p>
    <?php if ($error): ?><div class="alert alert-error"><?= e($error) ?></div><?php endif; ?>
    <form method="POST" id="registerForm" data-validate data-register novalidate>
        <?= csrf_field() ?>
        <div class="form-group"><label for="name">Ad Soyad</label>
            <input class="input" type="text" id="name" name="name" value="<?= e($_POST['name'] ?? '') ?>" required maxlength="100" autocomplete="name"></div>
        <div class="form-group"><label for="email">Okul E-posta Adresi</label>
            <input class="input" type="email" id="email" name="email" value="<?= e($_POST['email'] ?? '') ?>" required maxlength="100" autocomplete="email"></div>
        <div class="form-group"><label for="password">Şifre</label>
            <input class="input" type="password" id="password" name="password" required autocomplete="new-password">
            <div class="hint">En az 5 karakter.</div></div>
        <div class="form-group"><label for="password_confirm">Şifre (Tekrar)</label>
            <input class="input" type="password" id="password_confirm" name="password_confirm" required autocomplete="new-password"></div>
        <button class="btn btn-ok btn-block" type="submit">Kaydı Tamamla</button>
    </form>
    <p class="sub" style="margin-top:18px;text-align:center">Zaten hesabın var mı? <a href="login.php">Giriş yap</a></p>
</div>
<?php include __DIR__ . '/../../includes/footer.php'; ?>

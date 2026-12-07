<?php
require_once __DIR__ . '/../../includes/bootstrap.php';
$pageTitle = 'İletişim';
$error = '';
$old = ['name' => $_SESSION['user_name'] ?? '', 'email' => '', 'message' => ''];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $old = [
        'name'    => trim($_POST['name'] ?? ''),
        'email'   => trim($_POST['email'] ?? ''),
        'message' => trim($_POST['message'] ?? ''),
    ];
    if (!csrf_check()) {
        $error = 'Oturum süresi doldu, lütfen tekrar deneyin.';
    } elseif (mb_strlen($old['name']) < 3 || mb_strlen($old['name']) > 100) {
        $error = 'Ad soyad 3 ile 100 karakter arasında olmalıdır.';
    } elseif (!filter_var($old['email'], FILTER_VALIDATE_EMAIL)) {
        $error = 'Geçerli bir e-posta adresi girin.';
    } elseif (mb_strlen($old['message']) < 10 || mb_strlen($old['message']) > 2000) {
        $error = 'Mesaj 10 ile 2000 karakter arasında olmalıdır.';
    } else {
        $conn->prepare('INSERT INTO messages (name, email, message) VALUES (?, ?, ?)')
             ->execute([$old['name'], $old['email'], $old['message']]);
        flash('success', 'Mesajınız bize ulaştı, teşekkürler!');
        redirect('assets/php/iletisim.php');
    }
}
include __DIR__ . '/../../includes/header.php';
?>
<div class="auth card card-pad" style="max-width:620px">
    <h1>Bize ulaşın</h1>
    <p class="sub" style="margin-bottom:22px">Öneri, şikâyet veya sorularınız için mesaj bırakın.</p>
    <?php if ($error): ?><div class="alert alert-error"><?= e($error) ?></div><?php endif; ?>
    <form method="POST" data-validate novalidate><?= csrf_field() ?>
        <div class="row">
            <div class="form-group"><label for="name">Ad Soyad</label>
                <input class="input" id="name" name="name" value="<?= e($old['name']) ?>" required maxlength="100"></div>
            <div class="form-group"><label for="email">E-posta</label>
                <input class="input" id="email" type="email" name="email" value="<?= e($old['email']) ?>" required maxlength="100"></div>
        </div>
        <div class="form-group"><label for="message">Mesajınız</label>
            <textarea class="input" id="message" name="message" rows="6" required maxlength="2000"><?= e($old['message']) ?></textarea></div>
        <button class="btn btn-primary btn-block" type="submit">Gönder</button>
    </form>
</div>
<?php include __DIR__ . '/../../includes/footer.php'; ?>

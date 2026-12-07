<?php
require_once __DIR__ . '/bootstrap.php';
$pageTitle = $pageTitle ?? 'Kampüs Etkinlik';
$current = basename($_SERVER['SCRIPT_NAME']);
function nav_active(string $file): string {
    global $current;
    return $current === $file ? ' aria-current="page" class="active"' : '';
}
?>
<!DOCTYPE html>
<html lang="tr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= e($pageTitle) ?> · Kampüs Etkinlik</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link href="<?= url('assets/css/style.css') ?>" rel="stylesheet">
</head>
<body>
<a class="skip-link" href="#icerik">İçeriğe geç</a>
<header class="topbar">
    <div class="container topbar-inner">
        <a class="brand" href="<?= url('index.php') ?>"><span class="brand-dot"></span>Kampüs<strong>Etkinlik</strong></a>
        <button class="nav-toggle" id="navToggle" aria-label="Menüyü aç/kapat" aria-expanded="false">☰</button>
        <nav class="nav" id="mainNav" aria-label="Ana menü">
            <a href="<?= url('index.php') ?>"<?= nav_active('index.php') ?>>Ana Sayfa</a>
            <a href="<?= url('assets/php/kulup-listesi.php') ?>"<?= nav_active('kulup-listesi.php') ?>>Kulüpler</a>
            <a href="<?= url('assets/php/etkinlik-listesi.php') ?>"<?= nav_active('etkinlik-listesi.php') ?>>Etkinlikler</a>
            <a href="<?= url('assets/php/takvim.php') ?>"<?= nav_active('takvim.php') ?>>Takvim</a>
            <a href="<?= url('assets/php/iletisim.php') ?>"<?= nav_active('iletisim.php') ?>>İletişim</a>
            <?php if (is_logged_in()): ?>
                <?php if (is_admin()): ?><a class="nav-admin" href="<?= url('admin/index.php') ?>">Yönetim</a>
                <?php elseif (is_manager()): ?><a class="nav-admin" href="<?= url('admin/etkinlikler.php') ?>">Kulüp Paneli</a><?php endif; ?>
                <a href="<?= url('assets/php/profilim.php') ?>"<?= nav_active('profilim.php') ?>>Profilim</a>
                <a class="btn btn-ghost btn-sm" href="<?= url('assets/php/logout.php') ?>">Çıkış</a>
            <?php else: ?>
                <a href="<?= url('assets/php/login.php') ?>"<?= nav_active('login.php') ?>>Giriş Yap</a>
                <a class="btn btn-primary btn-sm" href="<?= url('assets/php/register.php') ?>">Kayıt Ol</a>
            <?php endif; ?>
        </nav>
    </div>
</header>
<main class="container main" id="icerik">
<?= flash_render() ?>

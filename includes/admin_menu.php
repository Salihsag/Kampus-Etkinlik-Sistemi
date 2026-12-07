<?php $cur = basename($_SERVER['SCRIPT_NAME']); ?>
<aside class="admin-side card">
    <h3><?= is_admin() ? 'Yönetim' : 'Kulüp Paneli' ?></h3>
    <?php if (is_admin()): ?>
    <a class="side-link<?= $cur === 'index.php' ? ' on' : '' ?>" href="<?= url('admin/index.php') ?>">Özet</a>
    <a class="side-link<?= in_array($cur, ['kulupler.php','kulup-duzenle.php']) ? ' on' : '' ?>" href="<?= url('admin/kulupler.php') ?>">Kulüpler</a>
    <?php endif; ?>
    <a class="side-link<?= in_array($cur, ['etkinlikler.php','etkinlik-duzenle.php','basvuranlar.php']) ? ' on' : '' ?>" href="<?= url('admin/etkinlikler.php') ?>">Etkinlikler</a>
    <a class="side-link<?= $cur === 'yoklama.php' ? ' on' : '' ?>" href="<?= url('assets/php/yoklama.php') ?>">Yoklama (QR)</a>
    <?php if (is_admin()): ?>
    <a class="side-link<?= $cur === 'mesajlar.php' ? ' on' : '' ?>" href="<?= url('admin/mesajlar.php') ?>">Mesajlar</a>
    <?php endif; ?>
    <a class="side-link side-back" href="<?= url('index.php') ?>">← Siteye dön</a>
</aside>

<?php
require_once __DIR__ . '/../../includes/bootstrap.php';
require_login();
require_staff();

/**
 * Yoklama: QR kodundaki bağlantı (yoklama.php?t=TOKEN) görevli girişliyken açılınca
 * ilgili başvuruyu "katıldı" olarak işaretler. Token elle de girilebilir.
 */
$token = trim($_GET['t'] ?? ($_POST['t'] ?? ''));
$result = null;
if ($token !== '') {
    if ($_SERVER['REQUEST_METHOD'] === 'POST' && !csrf_check()) {
        $result = ['error', 'Oturum süresi doldu, lütfen tekrar deneyin.'];
    } elseif (!preg_match('/^[a-f0-9]{24}$/', $token)) {
        $result = ['error', 'Geçersiz kod.'];
    } else {
        $st = $conn->prepare("SELECT r.id, r.status, r.attended, u.name, e.title, e.club_id, e.event_date
                              FROM registrations r JOIN users u ON u.id = r.user_id JOIN events e ON e.id = r.event_id
                              WHERE r.qr_token = ?");
        $st->execute([$token]);
        $reg = $st->fetch();
        if (!$reg) $result = ['error', 'Bu koda ait başvuru bulunamadı.'];
        elseif (!can_manage_club((int) $reg['club_id'])) $result = ['error', 'Bu etkinliği yönetme yetkiniz yok.'];
        elseif ($reg['status'] !== 'approved') $result = ['error', $reg['name'] . ' bekleme listesinde, girişi onaylanmadı.'];
        elseif ($reg['attended']) $result = ['warn', $reg['name'] . ' zaten giriş yapmış. (' . $reg['title'] . ')'];
        else {
            $conn->prepare('UPDATE registrations SET attended = 1 WHERE id = ?')->execute([$reg['id']]);
            $result = ['success', '✅ ' . $reg['name'] . ' — giriş onaylandı. (' . $reg['title'] . ')'];
        }
    }
}
$pageTitle = 'Yoklama';
include __DIR__ . '/../../includes/header.php';
?>
<div class="auth card card-pad" style="max-width:560px">
    <h1>Yoklama</h1>
    <p class="sub" style="margin-bottom:18px">Öğrencinin QR kodunu telefon kamerasıyla okutun ya da kod bağlantısını buraya yapıştırın.</p>
    <?php if ($result): ?><div class="alert alert-<?= e($result[0]) ?>"><?= e($result[1]) ?></div><?php endif; ?>
    <form method="POST"><?= csrf_field() ?>
        <div class="form-group"><label for="t">QR kodu (24 karakter)</label>
            <input class="input" id="t" name="t" maxlength="24" placeholder="örn. 3fa9c1…" autocomplete="off"></div>
        <button class="btn btn-primary btn-block" type="submit">Girişi onayla</button>
    </form>
    <p style="margin-top:16px"><a href="<?= url(is_admin() ? 'admin/etkinlikler.php' : 'admin/etkinlikler.php') ?>">← Etkinlik yönetimine dön</a></p>
</div>
<?php include __DIR__ . '/../../includes/footer.php'; ?>

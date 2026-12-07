<?php
require_once __DIR__ . '/../../includes/bootstrap.php';
require_login();
$uid = (int) $_SESSION['user_id'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!csrf_check()) {
        flash('error', 'Oturum süresi doldu, lütfen tekrar deneyin.');
    } elseif (isset($_POST['cancel_id'])) {
        // İptal: POST + CSRF. Boşalan yere bekleme listesinden biri otomatik alınır.
        $ok = cancel_registration($conn, (int) $_POST['cancel_id'], $uid);
        flash($ok ? 'success' : 'error', $ok ? 'Başvurunuz iptal edildi.' : 'İptal edilemedi (başvuru bulunamadı veya etkinlik geçmiş).');
    } elseif (isset($_POST['change_password'])) {
        $cur = $_POST['current_password'] ?? ''; $new = $_POST['new_password'] ?? ''; $new2 = $_POST['new_password2'] ?? '';
        $row = $conn->prepare('SELECT password_hash FROM users WHERE id = ?');
        $row->execute([$uid]);
        if (!password_verify($cur, (string) $row->fetchColumn())) flash('error', 'Mevcut şifreniz hatalı.');
        elseif (strlen($new) < 5) flash('error', 'Yeni şifre en az 5 karakter olmalıdır.');
        elseif ($new !== $new2) flash('error', 'Yeni şifreler eşleşmiyor.');
        else {
            $conn->prepare('UPDATE users SET password_hash = ? WHERE id = ?')->execute([password_hash($new, PASSWORD_DEFAULT), $uid]);
            session_regenerate_id(true);
            flash('success', 'Şifreniz değiştirildi.');
        }
    }
    redirect('assets/php/profilim.php');
}

$stmt = $conn->prepare("
    SELECT r.id AS reg_id, r.status, r.attended, r.qr_token, r.created_at AS applied,
           e.id AS event_id, e.title, e.event_date, e.location, c.name AS club_name,
           (SELECT COUNT(*) FROM registrations w WHERE w.event_id = r.event_id AND w.status = 'waiting'
              AND (w.created_at < r.created_at OR (w.created_at = r.created_at AND w.id <= r.id))) AS pos
    FROM registrations r JOIN events e ON r.event_id = e.id JOIN clubs c ON e.club_id = c.id
    WHERE r.user_id = ? ORDER BY e.event_date DESC");
$stmt->execute([$uid]);
$mine = $stmt->fetchAll();

$scheme = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
$origin = $scheme . '://' . ($_SERVER['HTTP_HOST'] ?? 'localhost');

$pageTitle = 'Profilim';
include __DIR__ . '/../../includes/header.php';
?>
<div class="page-head"><div><h1 class="title">Merhaba, <?= e($_SESSION['user_name']) ?> 👋</h1>
    <p class="sub">Başvurduğun etkinlikler aşağıda.</p></div>
    <a class="btn btn-primary" href="etkinlik-listesi.php?date_filter=upcoming">Yeni etkinlik bul</a></div>
<div class="card">
<?php if ($mine): ?>
<div class="table-wrap"><table class="table">
    <thead><tr><th>Etkinlik</th><th>Kulüp</th><th>Tarih / Konum</th><th>Durum</th><th style="text-align:right">İşlem</th></tr></thead>
    <tbody>
    <?php foreach ($mine as $r): $past = strtotime($r['event_date']) <= time(); ?>
        <tr>
            <td><a href="etkinlik-detay.php?id=<?= (int) $r['event_id'] ?>"><b><?= e($r['title']) ?></b></a></td>
            <td><?= e($r['club_name']) ?></td>
            <td><?= fmt_date($r['event_date']) ?><br><small class="sub">📍 <?= e($r['location']) ?></small></td>
            <td><?php if ($r['status'] === 'waiting'): ?><span class="badge badge-wait">Bekleme listesi · sıra <?= (int) $r['pos'] ?></span>
                <?php elseif ($past): ?><span class="badge <?= $r['attended'] ? 'badge-ok' : 'badge-muted' ?>"><?= $r['attended'] ? 'Katıldın ✓' : 'Etkinlik geçti' ?></span>
                <?php else: ?><span class="badge badge-ok">Onaylandı</span><?php endif; ?></td>
            <td class="actions">
                <?php if ($past && $r['status'] === 'approved'): ?>
                    <a class="btn btn-ghost btn-sm" href="etkinlik-detay.php?id=<?= (int) $r['event_id'] ?>#icerik">Değerlendir</a>
                <?php elseif (!$past): ?>
                    <?php if ($r['status'] === 'approved'): ?>
                        <button class="btn btn-ghost btn-sm js-qr" type="button" data-url="<?= e($origin . url('assets/php/yoklama.php?t=' . $r['qr_token'])) ?>" data-title="<?= e($r['title']) ?>">QR kodum</button>
                    <?php endif; ?>
                    <form method="POST" data-confirm="Başvurunuzu iptal etmek istediğinize emin misiniz?">
                        <?= csrf_field() ?><input type="hidden" name="cancel_id" value="<?= (int) $r['reg_id'] ?>">
                        <button class="btn btn-danger btn-sm" type="submit">İptal et</button></form>
                <?php endif; ?>
            </td>
        </tr>
    <?php endforeach; ?>
    </tbody></table></div>
<?php else: ?>
<div class="empty" style="margin:20px">Henüz hiçbir etkinliğe başvuru yapmadınız.</div>
<?php endif; ?>
</div>

<dialog id="qrDialog" class="qr-dialog">
    <h3 id="qrTitle" style="margin-bottom:6px"></h3>
    <p class="sub" style="margin-bottom:14px">Etkinlik girişinde bu kodu görevliye okutun.</p>
    <div id="qrBox" class="qr-box"></div>
    <p class="hint" id="qrUrl" style="word-break:break-all"></p>
    <button class="btn btn-primary btn-block" type="button" id="qrClose" style="margin-top:14px">Kapat</button>
</dialog>

<section class="section">
    <h2 class="title" style="font-size:22px">Şifre değiştir</h2>
    <div class="card card-pad" style="max-width:480px;margin-top:14px">
        <form method="POST"><?= csrf_field() ?>
            <div class="form-group"><label for="current_password">Mevcut şifre</label><input class="input" type="password" id="current_password" name="current_password" required autocomplete="current-password"></div>
            <div class="form-group"><label for="new_password">Yeni şifre</label><input class="input" type="password" id="new_password" name="new_password" required minlength="5" autocomplete="new-password"></div>
            <div class="form-group"><label for="new_password2">Yeni şifre (tekrar)</label><input class="input" type="password" id="new_password2" name="new_password2" required minlength="5" autocomplete="new-password"></div>
            <button class="btn btn-primary" type="submit" name="change_password" value="1">Şifreyi güncelle</button>
        </form>
    </div>
</section>
<script src="https://cdnjs.cloudflare.com/ajax/libs/qrcodejs/1.0.0/qrcode.min.js"></script>
<?php include __DIR__ . '/../../includes/footer.php'; ?>

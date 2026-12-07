<?php
require_once __DIR__ . '/../../includes/bootstrap.php';

$id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);
if (!$id) redirect('assets/php/etkinlik-listesi.php');

$load = $conn->prepare('SELECT e.*, c.name AS club_name FROM events e JOIN clubs c ON c.id = e.club_id WHERE e.id = ?');
$load->execute([$id]);
$event = $load->fetch();
if (!$event) {
    http_response_code(404); $pageTitle = 'Bulunamadı';
    include __DIR__ . '/../../includes/header.php';
    echo '<div class="empty">Böyle bir etkinlik bulunamadı. <a href="etkinlik-listesi.php">Etkinliklere dön</a></div>';
    include __DIR__ . '/../../includes/footer.php'; exit;
}
$isPast = strtotime($event['event_date']) < time();

/* ---- Başvuru / bekleme listesi / yorum (POST + CSRF) ---- */
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!is_logged_in()) {
        flash('error', 'Bu işlem için giriş yapmalısınız.');
    } elseif (!csrf_check()) {
        flash('error', 'Oturum süresi doldu, lütfen tekrar deneyin.');
    } elseif (isset($_POST['join_event'])) {
        if ($isPast) {
            flash('error', 'Bu etkinlik sona erdiği için başvuru yapılamaz.');
        } else {
            try {
                $conn->beginTransaction();
                // Etkinlik satırını kilitle: aynı anda gelen başvurular sırayla işlenir, kontenjan aşılmaz.
                $lock = $conn->prepare('SELECT quota FROM events WHERE id = ? FOR UPDATE');
                $lock->execute([$id]);
                $quota = (int) $lock->fetchColumn();
                $full = approved_count($conn, $id) >= $quota;
                $ins = $conn->prepare('INSERT INTO registrations (event_id, user_id, status, qr_token) VALUES (?, ?, ?, ?)');
                $ins->execute([$id, $_SESSION['user_id'], $full ? 'waiting' : 'approved', new_qr_token()]);
                $conn->commit();
                flash('success', $full ? 'Kontenjan dolu olduğu için bekleme listesine alındınız. Yer açılırsa otomatik onaylanacaksınız.' : 'Başvurunuz başarıyla alındı! 🎉');
            } catch (PDOException $ex) {
                if ($conn->inTransaction()) $conn->rollBack();
                // 23000 = UNIQUE ihlali → kullanıcı zaten kayıtlı
                flash('error', $ex->getCode() === '23000' ? 'Bu etkinliğe zaten başvuru yaptınız.' : 'Başvuru sırasında bir hata oluştu.');
            }
        }
    } elseif (isset($_POST['send_review'])) {
        $rating = (int) ($_POST['rating'] ?? 0);
        $comment = trim($_POST['comment'] ?? '');
        $ok = $conn->prepare("SELECT 1 FROM registrations WHERE event_id = ? AND user_id = ? AND status = 'approved'");
        $ok->execute([$id, $_SESSION['user_id']]);
        if (!$isPast) flash('error', 'Yorum, etkinlik bittikten sonra yapılabilir.');
        elseif (!$ok->fetchColumn()) flash('error', 'Yalnızca etkinliğe katılan öğrenciler yorum yapabilir.');
        elseif ($rating < 1 || $rating > 5) flash('error', 'Lütfen 1 ile 5 arasında puan verin.');
        elseif (mb_strlen($comment) > 500) flash('error', 'Yorum en fazla 500 karakter olabilir.');
        else {
            $conn->prepare('INSERT INTO reviews (event_id, user_id, rating, comment) VALUES (?, ?, ?, ?)
                            ON DUPLICATE KEY UPDATE rating = VALUES(rating), comment = VALUES(comment)')
                 ->execute([$id, $_SESSION['user_id'], $rating, $comment]);
            flash('success', 'Değerlendirmeniz kaydedildi, teşekkürler!');
        }
    }
    redirect('assets/php/etkinlik-detay.php?id=' . $id);   // PRG: yenilemede çift işlem olmaz
}

$taken = approved_count($conn, $id);
$waitingCount = (int) $conn->query("SELECT COUNT(*) FROM registrations WHERE event_id = " . (int) $id . " AND status = 'waiting'")->fetchColumn();
$remaining = max(0, (int) $event['quota'] - $taken);
$percent = $event['quota'] > 0 ? min(100, round($taken * 100 / $event['quota'])) : 100;

$myReg = null; $myPos = 0; $myReview = null;
if (is_logged_in()) {
    $chk = $conn->prepare('SELECT id, status, created_at FROM registrations WHERE event_id = ? AND user_id = ?');
    $chk->execute([$id, $_SESSION['user_id']]);
    $myReg = $chk->fetch() ?: null;
    if ($myReg && $myReg['status'] === 'waiting') {
        $pos = $conn->prepare("SELECT COUNT(*) FROM registrations WHERE event_id = ? AND status = 'waiting' AND (created_at < ? OR (created_at = ? AND id <= ?))");
        $pos->execute([$id, $myReg['created_at'], $myReg['created_at'], $myReg['id']]);
        $myPos = (int) $pos->fetchColumn();
    }
    $rv = $conn->prepare('SELECT rating, comment FROM reviews WHERE event_id = ? AND user_id = ?');
    $rv->execute([$id, $_SESSION['user_id']]);
    $myReview = $rv->fetch() ?: null;
}
$isRegistered = $myReg && $myReg['status'] === 'approved';
$isWaiting = $myReg && $myReg['status'] === 'waiting';
$reviews = $conn->prepare('SELECT r.rating, r.comment, r.created_at, u.name FROM reviews r JOIN users u ON u.id = r.user_id WHERE r.event_id = ? ORDER BY r.created_at DESC');
$reviews->execute([$id]);
$reviews = $reviews->fetchAll();
$avg = $reviews ? array_sum(array_column($reviews, 'rating')) / count($reviews) : 0;

$pageTitle = $event['title'];
include __DIR__ . '/../../includes/header.php';
?>
<p style="margin-bottom:16px"><a href="etkinlik-listesi.php">← Tüm etkinlikler</a></p>
<div class="card detail">
    <div class="poster-big">
        <?php if (!empty($event['poster_path'])): ?>
            <img src="<?= url($event['poster_path']) ?>" alt="<?= e($event['title']) ?> afişi">
        <?php else: ?>
            <div class="poster-empty" style="height:100%"><span><?= e(mb_substr($event['title'], 0, 1)) ?></span></div>
        <?php endif; ?>
    </div>
    <div>
        <span class="tag"><?= e($event['club_name']) ?></span><?php if (!empty($event['category'])): ?> <span class="tag tag-cat"><?= e($event['category']) ?></span><?php endif; ?>
        <h1 class="title" style="margin-top:10px"><?= e($event['title']) ?></h1>
        <ul class="info-list">
            <li><span>📍 Konum</span><b><?= e($event['location'] ?: 'Belirtilmedi') ?></b></li>
            <li><span>🕒 Tarih</span><b><?= fmt_date($event['event_date']) ?></b></li>
            <li><span>👥 Kontenjan</span>
                <b><?= $taken ?> / <?= (int) $event['quota'] ?>
                <span class="badge <?= $remaining > 0 ? 'badge-ok' : 'badge-full' ?>" style="margin-left:6px"><?= $remaining > 0 ? $remaining . ' boş yer' : 'Dolu' ?></span></b></li>
            <?php if ($waitingCount): ?><li><span>⏳ Bekleme listesi</span><b><?= $waitingCount ?> kişi</b></li><?php endif; ?>
        </ul>
        <div class="progress" aria-hidden="true"><i style="width:<?= $percent ?>%"></i></div>

        <h3 style="margin:24px 0 8px">Etkinlik hakkında</h3>
        <p class="prose"><?= e($event['description'] ?: 'Açıklama eklenmemiş.') ?></p>

        <div style="margin-top:26px">
        <?php if ($isPast): ?>
            <div class="alert alert-warn">Bu etkinlik sona erdi, başvuru alınmıyor.</div>
        <?php elseif (!is_logged_in()): ?>
            <div class="alert alert-info">Başvuru yapabilmek için giriş yapmalısınız.</div>
            <a class="btn btn-primary btn-block" href="login.php">Giriş Yap</a>
        <?php elseif ($isRegistered): ?>
            <div class="alert alert-success">✅ Bu etkinliğe kayıtlısınız. QR kodunuz ve iptal seçeneği için <a href="profilim.php">Profilim</a> sayfasına gidin.</div>
        <?php elseif ($isWaiting): ?>
            <div class="alert alert-info">⏳ Bekleme listesindesiniz (sıra: <b><?= $myPos ?></b>). Yer açılırsa otomatik onaylanırsınız.</div>
        <?php elseif ($remaining <= 0): ?>
            <form method="POST"><?= csrf_field() ?>
                <button class="btn btn-warn btn-block" type="submit" name="join_event" value="1" style="padding:15px;font-size:17px">Bekleme Listesine Katıl</button>
            </form>
        <?php else: ?>
            <form method="POST"><?= csrf_field() ?>
                <button class="btn btn-ok btn-block" type="submit" name="join_event" value="1" style="padding:15px;font-size:17px">Hemen Başvur</button>
            </form>
        <?php endif; ?>
        <a class="btn btn-ghost btn-block" style="margin-top:10px" href="ics.php?id=<?= $id ?>">📅 Takvime ekle (.ics)</a>
        </div>
    </div>
</div>

<section class="section">
    <h2 class="title">Değerlendirmeler <?php if ($reviews): ?><span class="stars" title="Ortalama"><?= stars($avg) ?></span> <small class="sub"><?= number_format($avg, 1, ',', '') ?> / 5 · <?= count($reviews) ?> yorum</small><?php endif; ?></h2>
    <?php if ($isPast && $isRegistered): ?>
    <div class="card card-pad" style="margin:16px 0">
        <h3 style="margin-bottom:10px"><?= $myReview ? 'Değerlendirmeni güncelle' : 'Bu etkinliği değerlendir' ?></h3>
        <form method="POST"><?= csrf_field() ?>
            <div class="form-group"><label for="rating">Puan</label>
                <select class="input" id="rating" name="rating" style="max-width:220px">
                    <?php for ($i = 5; $i >= 1; $i--): ?><option value="<?= $i ?>" <?= ($myReview['rating'] ?? 5) == $i ? 'selected' : '' ?>><?= str_repeat('★', $i) ?> (<?= $i ?>)</option><?php endfor; ?>
                </select></div>
            <div class="form-group"><label for="comment">Yorumun (isteğe bağlı)</label>
                <textarea class="input" id="comment" name="comment" rows="3" maxlength="500"><?= e($myReview['comment'] ?? '') ?></textarea></div>
            <button class="btn btn-primary" type="submit" name="send_review" value="1">Gönder</button>
        </form>
    </div>
    <?php endif; ?>
    <?php foreach ($reviews as $r): ?>
        <div class="card card-pad" style="margin-top:12px">
            <b><?= e($r['name']) ?></b> <span class="stars"><?= stars($r['rating']) ?></span> <small class="sub"><?= fmt_date($r['created_at'], false) ?></small>
            <?php if ($r['comment']): ?><p class="prose" style="margin-top:6px"><?= e($r['comment']) ?></p><?php endif; ?>
        </div>
    <?php endforeach; if (!$reviews): ?><p class="sub" style="margin-top:8px">Henüz değerlendirme yok.</p><?php endif; ?>
</section>
<?php include __DIR__ . '/../../includes/footer.php'; ?>

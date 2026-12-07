<?php
require_once __DIR__ . '/../../includes/bootstrap.php';
require_once __DIR__ . '/../../includes/cards.php';

$id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);
if (!$id) redirect('assets/php/kulup-listesi.php');

$stmt = $conn->prepare('SELECT * FROM clubs WHERE id = ?');
$stmt->execute([$id]);
$club = $stmt->fetch();
if (!$club) { http_response_code(404); $pageTitle = 'Bulunamadı'; include __DIR__ . '/../../includes/header.php';
    echo '<div class="empty">Böyle bir kulüp bulunamadı. <a href="kulup-listesi.php">Kulüplere dön</a></div>'; include __DIR__ . '/../../includes/footer.php'; exit; }

$ev = $conn->prepare("
    SELECT e.*, c.name AS club_name, (SELECT COUNT(*) FROM registrations r WHERE r.event_id = e.id AND r.status = 'approved') AS reg_count
    FROM events e JOIN clubs c ON c.id = e.club_id
    WHERE e.club_id = ? AND e.event_date >= NOW() ORDER BY e.event_date ASC");
$ev->execute([$id]);
$events = $ev->fetchAll();

$pageTitle = $club['name'];
include __DIR__ . '/../../includes/header.php';
?>
<div class="card card-pad" style="display:flex;gap:28px;align-items:center;flex-wrap:wrap;margin-bottom:36px">
    <?php if (!empty($club['logo_path'])): ?>
        <img class="club-logo" src="<?= url($club['logo_path']) ?>" alt="<?= e($club['name']) ?> logosu" width="140" height="140">
    <?php else: ?>
        <div class="club-avatar" style="width:140px;height:140px;font-size:56px"><?= e(mb_strtoupper(mb_substr($club['name'], 0, 1))) ?></div>
    <?php endif; ?>
    <div style="flex:1;min-width:260px">
        <h1 class="title"><?= e($club['name']) ?></h1>
        <p class="prose" style="margin-top:10px"><?= e($club['description']) ?></p>
    </div>
</div>
<h2 class="title" style="margin-bottom:18px">Yaklaşan etkinlikler</h2>
<?php if ($events): ?><div class="grid"><?php foreach ($events as $e_) event_card($e_); ?></div>
<?php else: ?><div class="empty">Bu kulübün şu an planlanmış bir etkinliği bulunmuyor.</div><?php endif; ?>
<p style="margin-top:28px"><a href="kulup-listesi.php">← Tüm kulüpler</a></p>
<?php include __DIR__ . '/../../includes/footer.php'; ?>

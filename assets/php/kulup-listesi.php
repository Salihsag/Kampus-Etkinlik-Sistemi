<?php
require_once __DIR__ . '/../../includes/bootstrap.php';
$pageTitle = 'Kulüpler';
$clubs = $conn->query("
    SELECT c.*, (SELECT COUNT(*) FROM events e WHERE e.club_id = c.id AND e.event_date >= NOW()) AS upcoming
    FROM clubs c ORDER BY c.name ASC
")->fetchAll();
include __DIR__ . '/../../includes/header.php';
?>
<div class="page-head"><div><h1 class="title">Öğrenci Kulüpleri</h1>
    <p class="sub">Kampüsteki aktif kulüpleri keşfet ve etkinliklerini takip et.</p></div></div>
<?php if ($clubs): ?>
<div class="grid">
    <?php foreach ($clubs as $c): ?>
    <article class="card club-card">
        <?php if (!empty($c['logo_path'])): ?>
            <img class="club-logo" src="<?= url($c['logo_path']) ?>" alt="<?= e($c['name']) ?> logosu" width="96" height="96">
        <?php else: ?>
            <div class="club-avatar" style="width:96px;height:96px;font-size:38px"><?= e(mb_strtoupper(mb_substr($c['name'], 0, 1))) ?></div>
        <?php endif; ?>
        <h3><?= e($c['name']) ?></h3>
        <span class="badge <?= $c['upcoming'] ? 'badge-ok' : 'badge-muted' ?>"><?= (int) $c['upcoming'] ?> yaklaşan etkinlik</span>
        <p><?= e(mb_strimwidth((string) $c['description'], 0, 110, '…')) ?></p>
        <a class="btn btn-ghost btn-block" href="kulup-detay.php?id=<?= (int) $c['id'] ?>">Kulübü incele</a>
    </article>
    <?php endforeach; ?>
</div>
<?php else: ?><div class="empty">Sisteme henüz bir kulüp eklenmemiş.</div><?php endif; ?>
<?php include __DIR__ . '/../../includes/footer.php'; ?>

<?php
require_once __DIR__ . '/includes/bootstrap.php';
require_once __DIR__ . '/includes/cards.php';
$pageTitle = 'Ana Sayfa';

$upcoming = $conn->query("
    SELECT e.*, c.name AS club_name,
           (SELECT COUNT(*) FROM registrations r WHERE r.event_id = e.id AND r.status = 'approved') AS reg_count
    FROM events e JOIN clubs c ON e.club_id = c.id
    WHERE e.event_date >= NOW()
    ORDER BY e.event_date ASC LIMIT 6
")->fetchAll();

$stat = [
    'Kulüp'     => (int) $conn->query("SELECT COUNT(*) FROM clubs")->fetchColumn(),
    'Etkinlik'  => (int) $conn->query("SELECT COUNT(*) FROM events")->fetchColumn(),
    'Öğrenci'   => (int) $conn->query("SELECT COUNT(*) FROM users")->fetchColumn(),
    'Başvuru'   => (int) $conn->query("SELECT COUNT(*) FROM registrations WHERE status = 'approved'")->fetchColumn(),
];

$announcements = $conn->query("SELECT title, body, created_at FROM announcements ORDER BY created_at DESC LIMIT 3")->fetchAll();

include __DIR__ . '/includes/header.php';
?>
<section class="hero" style="background-image:url('<?= url('assets/img/kampus.jpg') ?>')">
    <h1>Kampüsün ritmini yakala.</h1>
    <p>İlgi alanına uygun öğrenci kulüplerini keşfet, etkinliklere tek tıkla başvur ve kampüs hayatının tadını çıkar. Hikâyen tam burada başlıyor.</p>
    <div class="hero-actions">
        <a class="btn btn-warn" href="<?= url('assets/php/etkinlik-listesi.php?date_filter=upcoming') ?>">Etkinlikleri keşfet</a>
        <a class="btn btn-ghost" href="<?= url('assets/php/kulup-listesi.php') ?>">Kulüplere göz at</a>
    </div>
</section>

<div class="stats">
    <?php foreach ($stat as $label => $n): ?>
        <div class="card stat"><b><?= $n ?></b><span><?= e($label) ?></span></div>
    <?php endforeach; ?>
</div>

<?php if ($announcements): ?>
<section class="section">
    <h2 class="title">Duyurular</h2>
    <div class="grid" style="margin-top:16px">
        <?php foreach ($announcements as $a): ?>
            <div class="card card-pad">
                <span class="tag"><?= fmt_date($a['created_at'], false) ?></span>
                <h3 style="margin:10px 0 6px"><?= e($a['title']) ?></h3>
                <p class="prose"><?= e($a['body']) ?></p>
            </div>
        <?php endforeach; ?>
    </div>
</section>
<?php endif; ?>

<section class="section">
    <div class="page-head">
        <div><h2 class="title">Yaklaşan etkinlikler</h2><p class="sub">Önümüzdeki günlerde kampüste olacaklar</p></div>
        <a class="btn btn-ghost" href="<?= url('assets/php/etkinlik-listesi.php') ?>">Tümünü gör →</a>
    </div>
    <?php if ($upcoming): ?>
        <div class="grid"><?php foreach ($upcoming as $ev) event_card($ev); ?></div>
    <?php else: ?>
        <div class="empty">Şu an planlanmış yaklaşan bir etkinlik bulunmuyor.</div>
    <?php endif; ?>
</section>
<?php include __DIR__ . '/includes/footer.php'; ?>

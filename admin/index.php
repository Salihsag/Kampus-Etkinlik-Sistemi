<?php
require_once __DIR__ . '/../includes/bootstrap.php';
require_admin();
$pageTitle = 'Yönetim Özeti';

$n = fn($sql) => (int) $conn->query($sql)->fetchColumn();
$kpi = [
    ['c1', $n('SELECT COUNT(*) FROM clubs'), 'Kulüp'],
    ['c2', $n('SELECT COUNT(*) FROM events'), 'Etkinlik'],
    ['c3', $n('SELECT COUNT(*) FROM users'), 'Kayıtlı öğrenci'],
    ['c4', $n("SELECT COUNT(*) FROM registrations WHERE status = 'approved'"), 'Onaylı başvuru'],
];
$upcomingCount = $n('SELECT COUNT(*) FROM events WHERE event_date >= NOW()');
$unread = $n('SELECT COUNT(*) FROM messages');
$waiting = $n("SELECT COUNT(*) FROM registrations WHERE status = 'waiting'");

$fill = $conn->query("
    SELECT e.id, e.title, e.quota, COUNT(r.id) AS taken
    FROM events e LEFT JOIN registrations r ON r.event_id = e.id AND r.status = 'approved'
    WHERE e.event_date >= NOW() GROUP BY e.id ORDER BY e.event_date ASC LIMIT 8")->fetchAll();

/* Son 6 ayın başvuru sayısı */
$monthly = [];
for ($i = 5; $i >= 0; $i--) $monthly[date('Y-m', strtotime("first day of -$i month"))] = 0;
foreach ($conn->query("SELECT DATE_FORMAT(created_at,'%Y-%m') ym, COUNT(*) c FROM registrations WHERE status='approved' GROUP BY ym")->fetchAll() as $r) {
    if (isset($monthly[$r['ym']])) $monthly[$r['ym']] = (int) $r['c'];
}
$maxM = max(1, max($monthly));

/* En popüler kulüpler ve katılım oranı */
$top = $conn->query("SELECT c.name, COUNT(r.id) AS c FROM clubs c LEFT JOIN events e ON e.club_id = c.id
                     LEFT JOIN registrations r ON r.event_id = e.id AND r.status = 'approved' GROUP BY c.id ORDER BY c DESC, c.name LIMIT 5")->fetchAll();
$maxT = max(1, ...array_column($top ?: [['c' => 1]], 'c'));
$pastApproved = $n("SELECT COUNT(*) FROM registrations r JOIN events e ON e.id = r.event_id WHERE r.status='approved' AND e.event_date < NOW()");
$pastCame = $n("SELECT COUNT(*) FROM registrations r JOIN events e ON e.id = r.event_id WHERE r.status='approved' AND r.attended=1 AND e.event_date < NOW()");
$rate = $pastApproved ? round($pastCame * 100 / $pastApproved) : 0;
$mn = ['', 'Oca', 'Şub', 'Mar', 'Nis', 'May', 'Haz', 'Tem', 'Ağu', 'Eyl', 'Eki', 'Kas', 'Ara'];

include __DIR__ . '/../includes/header.php';
?>
<div class="admin-layout">
<?php include __DIR__ . '/../includes/admin_menu.php'; ?>
<div>
    <h1 class="title" style="margin-bottom:20px">Sistem özeti</h1>
    <div class="kpi">
        <?php foreach ($kpi as [$cls, $val, $label]): ?>
            <div class="card <?= $cls ?>"><b><?= $val ?></b><span><?= e($label) ?></span></div>
        <?php endforeach; ?>
        <div class="card c3"><b><?= $rate ?>%</b><span>Katılım oranı (geçmiş etkinlikler)</span></div>
        <div class="card c4"><b><?= $waiting ?></b><span>Bekleme listesinde</span></div>
    </div>
    <div class="row" style="align-items:flex-start;margin-bottom:16px">
        <div class="card card-pad" style="flex:1;min-width:300px">
            <h3 style="margin-bottom:6px">Aylık başvuru</h3><p class="sub">Son 6 ay</p>
            <div class="mini-bars">
                <?php foreach ($monthly as $ym => $c): ?>
                    <div><b><?= $c ?></b><i style="height:<?= max(3, round($c * 100 / $maxM)) ?>%"></i><span><?= $mn[(int) substr($ym, 5)] ?></span></div>
                <?php endforeach; ?>
            </div>
        </div>
        <div class="card card-pad" style="flex:1;min-width:300px">
            <h3 style="margin-bottom:16px">En çok başvuru alan kulüpler</h3>
            <div class="bars">
                <?php foreach ($top as $t): ?>
                <div class="bar-row"><span><?= e(mb_strimwidth($t['name'], 0, 24, '…')) ?></span>
                    <div class="progress"><i style="width:<?= round($t['c'] * 100 / $maxT) ?>%"></i></div><em><?= (int) $t['c'] ?></em></div>
                <?php endforeach; ?>
            </div>
        </div>
    </div>
    <div class="row" style="align-items:flex-start">
        <div class="card card-pad" style="flex:3;min-width:300px">
            <h3 style="margin-bottom:16px">Yaklaşan etkinliklerde doluluk <span class="badge badge-muted"><?= $upcomingCount ?> etkinlik</span></h3>
            <?php if ($fill): ?><div class="bars">
                <?php foreach ($fill as $f): $p = $f['quota'] > 0 ? min(100, round($f['taken'] * 100 / $f['quota'])) : 0; ?>
                <div class="bar-row">
                    <a href="basvuranlar.php?id=<?= (int) $f['id'] ?>"><?= e(mb_strimwidth($f['title'], 0, 32, '…')) ?></a>
                    <div class="progress"><i style="width:<?= $p ?>%"></i></div>
                    <em><?= (int) $f['taken'] ?>/<?= (int) $f['quota'] ?></em>
                </div>
                <?php endforeach; ?></div>
            <?php else: ?><p class="sub">Yaklaşan etkinlik yok.</p><?php endif; ?>
        </div>
        <div class="card card-pad" style="flex:2;min-width:240px">
            <h3 style="margin-bottom:12px">Kısayollar</h3>
            <p style="margin-bottom:8px"><a href="mesajlar.php">📨 Gelen mesajlar (<?= $unread ?>)</a></p>
            <p style="margin-bottom:8px"><a href="<?= url('assets/php/yoklama.php') ?>">📷 Yoklama (QR)</a></p>
            <p><a href="<?= url('assets/php/takvim.php') ?>">📅 Etkinlik takvimi</a></p>
        </div>
    </div>
</div></div>
<?php include __DIR__ . '/../includes/footer.php'; ?>

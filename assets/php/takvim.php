<?php
require_once __DIR__ . '/../../includes/bootstrap.php';
$pageTitle = 'Takvim';

$ym = $_GET['ay'] ?? date('Y-m');
if (!preg_match('/^\d{4}-(0[1-9]|1[0-2])$/', $ym)) $ym = date('Y-m');
$first = new DateTime($ym . '-01');
$prev = (clone $first)->modify('-1 month')->format('Y-m');
$next = (clone $first)->modify('+1 month')->format('Y-m');
$months = ['', 'Ocak', 'Şubat', 'Mart', 'Nisan', 'Mayıs', 'Haziran', 'Temmuz', 'Ağustos', 'Eylül', 'Ekim', 'Kasım', 'Aralık'];

$st = $conn->prepare('SELECT e.id, e.title, e.event_date, c.name AS club FROM events e JOIN clubs c ON c.id = e.club_id
                      WHERE e.event_date >= ? AND e.event_date < ? ORDER BY e.event_date');
$st->execute([$first->format('Y-m-01 00:00:00'), (clone $first)->modify('+1 month')->format('Y-m-01 00:00:00')]);
$byDay = [];
foreach ($st->fetchAll() as $ev) $byDay[(int) date('j', strtotime($ev['event_date']))][] = $ev;

$offset = (int) $first->format('N') - 1;            // Pazartesi = 0
$days = (int) $first->format('t');
$today = date('Y-m-d');
include __DIR__ . '/../../includes/header.php';
?>
<div class="page-head"><div><h1 class="title">Etkinlik Takvimi</h1><p class="sub">Tüm kulüplerin etkinlikleri tek bakışta</p></div>
    <div style="display:flex;gap:8px;align-items:center;flex-wrap:wrap">
        <a class="btn btn-ghost btn-sm" href="takvim.php?ay=<?= $prev ?>">← Önceki</a>
        <b style="min-width:110px;text-align:center"><?= $months[(int) $first->format('n')] ?> <?= $first->format('Y') ?></b>
        <a class="btn btn-ghost btn-sm" href="takvim.php?ay=<?= $next ?>">Sonraki →</a>
        <a class="btn btn-primary btn-sm" href="takvim.php">Bugün</a></div></div>
<div class="cal card">
    <?php foreach (['Pzt', 'Sal', 'Çar', 'Per', 'Cum', 'Cmt', 'Paz'] as $d): ?><div class="cal-h"><?= $d ?></div><?php endforeach; ?>
    <?php for ($i = 0; $i < $offset; $i++): ?><div class="cal-c cal-empty"></div><?php endfor; ?>
    <?php for ($d = 1; $d <= $days; $d++): $isToday = $first->format('Y-m-') . str_pad($d, 2, '0', STR_PAD_LEFT) === $today; ?>
        <div class="cal-c<?= $isToday ? ' cal-today' : '' ?>">
            <span class="cal-n"><?= $d ?></span>
            <?php foreach ($byDay[$d] ?? [] as $ev): ?>
                <a class="cal-ev" href="etkinlik-detay.php?id=<?= (int) $ev['id'] ?>" title="<?= e($ev['club']) ?>"><?= date('H:i', strtotime($ev['event_date'])) ?> <?= e($ev['title']) ?></a>
            <?php endforeach; ?>
        </div>
    <?php endfor; ?>
</div>
<?php include __DIR__ . '/../../includes/footer.php'; ?>

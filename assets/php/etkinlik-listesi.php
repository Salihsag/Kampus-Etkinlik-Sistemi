<?php
require_once __DIR__ . '/../../includes/bootstrap.php';
require_once __DIR__ . '/../../includes/cards.php';
$pageTitle = 'Etkinlikler';

$clubs = $conn->query('SELECT id, name FROM clubs ORDER BY name ASC')->fetchAll();

$q       = trim($_GET['q'] ?? '');
$clubId  = filter_input(INPUT_GET, 'club_id', FILTER_VALIDATE_INT) ?: 0;
$dateF   = $_GET['date_filter'] ?? '';
$cat     = $_GET['category'] ?? '';
$quotaF  = $_GET['quota_filter'] ?? '';
$sort    = $_GET['sort'] ?? 'date_asc';
$from    = $_GET['date_from'] ?? '';
$to      = $_GET['date_to'] ?? '';
$validDate = fn($d) => (bool) preg_match('/^\d{4}-\d{2}-\d{2}$/', $d) && strtotime($d) !== false;

$where = []; $params = [];
if ($q !== '') {
    $where[] = '(e.title LIKE ? OR e.location LIKE ? OR e.description LIKE ?)';
    $like = '%' . str_replace(['%', '_'], ['\%', '\_'], $q) . '%';
    array_push($params, $like, $like, $like);
}
if ($clubId) { $where[] = 'e.club_id = ?'; $params[] = $clubId; }
if (in_array($cat, EVENT_CATEGORIES, true)) { $where[] = 'e.category = ?'; $params[] = $cat; }
if ($dateF === 'upcoming') $where[] = 'e.event_date >= NOW()';
elseif ($dateF === 'past') $where[] = 'e.event_date < NOW()';
if ($from !== '' && $validDate($from)) { $where[] = 'e.event_date >= ?'; $params[] = $from . ' 00:00:00'; }
if ($to !== '' && $validDate($to))     { $where[] = 'e.event_date <= ?'; $params[] = $to . ' 23:59:59'; }
if ($quotaF === 'bos')  $where[] = 'e.quota > (SELECT COUNT(*) FROM registrations r WHERE r.event_id = e.id AND r.status = \'approved\')';
elseif ($quotaF === 'dolu') $where[] = 'e.quota <= (SELECT COUNT(*) FROM registrations r WHERE r.event_id = e.id AND r.status = \'approved\')';

$orders = [
    'date_asc'  => 'e.event_date ASC',
    'date_desc' => 'e.event_date DESC',
    'title_asc' => 'e.title ASC',
    'popular'   => 'reg_count DESC, e.event_date ASC',
];
$orderBy = $orders[$sort] ?? $orders['date_asc'];

$sql = 'SELECT e.*, c.name AS club_name,
        (SELECT COUNT(*) FROM registrations r WHERE r.event_id = e.id AND r.status = \'approved\') AS reg_count
        FROM events e JOIN clubs c ON c.id = e.club_id'
     . ($where ? ' WHERE ' . implode(' AND ', $where) : '') . ' ORDER BY ' . $orderBy;
$stmt = $conn->prepare($sql);
$stmt->execute($params);
$events = $stmt->fetchAll();

$sel = fn($a, $b) => $a === $b ? 'selected' : '';
include __DIR__ . '/../../includes/header.php';
?>
<div class="page-head"><div><h1 class="title">Tüm Etkinlikler</h1>
    <p class="sub"><?= count($events) ?> etkinlik listeleniyor</p></div></div>

<div class="card filters">
<form method="GET" action="etkinlik-listesi.php">
    <div class="form-group" style="flex:2;min-width:200px"><label for="q">Ara</label>
        <input class="input" id="q" type="text" name="q" placeholder="Başlık, konum veya açıklama" value="<?= e($q) ?>"></div>
    <div class="form-group"><label for="club_id">Kulüp</label>
        <select class="input" id="club_id" name="club_id"><option value="">Tümü</option>
            <?php foreach ($clubs as $c): ?><option value="<?= (int) $c['id'] ?>" <?= $sel((int) $c['id'], $clubId) ?>><?= e($c['name']) ?></option><?php endforeach; ?>
        </select></div>
    <div class="form-group"><label for="category">Kategori</label>
        <select class="input" id="category" name="category"><option value="">Tümü</option>
            <?php foreach (EVENT_CATEGORIES as $k): ?><option value="<?= e($k) ?>" <?= $sel($k, $cat) ?>><?= e($k) ?></option><?php endforeach; ?>
        </select></div>
    <div class="form-group"><label for="date_filter">Zaman</label>
        <select class="input" id="date_filter" name="date_filter">
            <option value="">Tümü</option>
            <option value="upcoming" <?= $sel('upcoming', $dateF) ?>>Yaklaşanlar</option>
            <option value="past" <?= $sel('past', $dateF) ?>>Geçmiş</option></select></div>
    <div class="form-group"><label for="date_from">Başlangıç tarihi</label>
        <input class="input" id="date_from" type="date" name="date_from" value="<?= e($from) ?>"></div>
    <div class="form-group"><label for="date_to">Bitiş tarihi</label>
        <input class="input" id="date_to" type="date" name="date_to" value="<?= e($to) ?>"></div>
    <div class="form-group"><label for="quota_filter">Kontenjan</label>
        <select class="input" id="quota_filter" name="quota_filter">
            <option value="">Tümü</option>
            <option value="bos" <?= $sel('bos', $quotaF) ?>>Yer var</option>
            <option value="dolu" <?= $sel('dolu', $quotaF) ?>>Dolu</option></select></div>
    <div class="form-group"><label for="sort">Sırala</label>
        <select class="input" id="sort" name="sort">
            <option value="date_asc" <?= $sel('date_asc', $sort) ?>>Tarih (yakın)</option>
            <option value="date_desc" <?= $sel('date_desc', $sort) ?>>Tarih (uzak)</option>
            <option value="title_asc" <?= $sel('title_asc', $sort) ?>>A–Z</option>
            <option value="popular" <?= $sel('popular', $sort) ?>>En popüler</option></select></div>
    <div class="form-group" style="flex:0 0 auto;display:flex;gap:8px">
        <button class="btn btn-primary" type="submit">Filtrele</button>
        <a class="btn btn-ghost" href="etkinlik-listesi.php">Temizle</a></div>
</form>
</div>

<?php if ($events): ?><div class="grid"><?php foreach ($events as $ev) event_card($ev); ?></div>
<?php else: ?><div class="empty">Aradığınız kriterlere uygun etkinlik bulunamadı.</div><?php endif; ?>
<?php include __DIR__ . '/../../includes/footer.php'; ?>

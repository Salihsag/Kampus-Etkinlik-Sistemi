<?php
require_once __DIR__ . '/../includes/bootstrap.php';
require_staff();

$id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);
if (!$id) redirect('admin/etkinlikler.php');

$stmt = $conn->prepare('SELECT title, quota, club_id FROM events WHERE id = ?');
$stmt->execute([$id]);
$event = $stmt->fetch();
if (!$event || !can_manage_club((int) $event['club_id'])) { flash('error', 'Etkinlik bulunamadı veya yetkiniz yok.'); redirect('admin/etkinlikler.php'); }

/* Yoklama işaretleme / geri alma (POST + CSRF) */
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['toggle_attend'])) {
    if (csrf_check()) {
        $conn->prepare("UPDATE registrations SET attended = 1 - attended WHERE id = ? AND event_id = ? AND status = 'approved'")
             ->execute([(int) $_POST['toggle_attend'], $id]);
    } else flash('error', 'Oturum süresi doldu, lütfen tekrar deneyin.');
    redirect('admin/basvuranlar.php?id=' . $id);
}

$req = $conn->prepare("SELECT r.id, u.name, u.email, r.created_at, r.status, r.attended FROM registrations r JOIN users u ON u.id = r.user_id
                       WHERE r.event_id = ? ORDER BY FIELD(r.status,'approved','waiting'), r.created_at ASC, r.id ASC");
$req->execute([$id]);
$rows = $req->fetchAll();
$approved = count(array_filter($rows, fn($r) => $r['status'] === 'approved'));
$came = count(array_filter($rows, fn($r) => $r['attended']));
$label = ['approved' => 'Onaylı', 'waiting' => 'Bekleme listesi'];

if (($_GET['export'] ?? '') === 'csv') {
    // Excel'de Türkçe karakterler için UTF-8 BOM; "=" "+" "-" "@" ile başlayan hücreler formül enjeksiyonuna karşı etkisizleştirilir
    $safe = fn($v) => preg_match('/^[=+\-@\t\r]/', (string) $v) ? "'" . $v : $v;
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename="basvuranlar_' . $id . '.csv"');
    $out = fopen('php://output', 'w');
    fwrite($out, "\xEF\xBB\xBF");
    fputcsv($out, ['Sıra', 'Ad Soyad', 'E-posta', 'Durum', 'Katıldı', 'Başvuru Tarihi'], ';');
    foreach ($rows as $i => $r) fputcsv($out, [$i + 1, $safe($r['name']), $safe($r['email']), $label[$r['status']] ?? $r['status'], $r['attended'] ? 'Evet' : 'Hayır', $r['created_at']], ';');
    fclose($out);
    exit;
}
$pageTitle = 'Başvuranlar';
include __DIR__ . '/../includes/header.php';
?>
<div class="admin-layout">
<?php include __DIR__ . '/../includes/admin_menu.php'; ?>
<div>
    <div class="page-head"><div><h1 class="title">Başvuranlar</h1>
        <p class="sub"><?= e($event['title']) ?> · <?= $approved ?> / <?= (int) $event['quota'] ?> onaylı · <?= $came ?> kişi katıldı</p></div>
        <div style="display:flex;gap:8px;flex-wrap:wrap"><a class="btn btn-ok" href="basvuranlar.php?id=<?= $id ?>&export=csv">📥 CSV indir</a>
        <a class="btn btn-ghost" href="etkinlikler.php">← Geri</a></div></div>
    <div class="card"><div class="table-wrap"><table class="table">
        <thead><tr><th>#</th><th>Ad Soyad</th><th>E-posta</th><th>Durum</th><th>Başvuru zamanı</th><th style="text-align:right">Yoklama</th></tr></thead><tbody>
        <?php foreach ($rows as $i => $r): ?>
            <tr><td><?= $i + 1 ?></td><td><b><?= e($r['name']) ?></b></td><td><?= e($r['email']) ?></td>
                <td><span class="badge <?= $r['status'] === 'approved' ? 'badge-ok' : 'badge-wait' ?>"><?= e($label[$r['status']] ?? $r['status']) ?></span></td>
                <td><?= fmt_date($r['created_at']) ?></td>
                <td class="actions"><?php if ($r['status'] === 'approved'): ?>
                    <form method="POST"><?= csrf_field() ?><button class="btn btn-sm <?= $r['attended'] ? 'btn-ok' : 'btn-ghost' ?>" type="submit" name="toggle_attend" value="<?= (int) $r['id'] ?>"><?= $r['attended'] ? '✓ Katıldı' : 'Katıldı işaretle' ?></button></form>
                    <?php else: ?><span class="sub">—</span><?php endif; ?></td></tr>
        <?php endforeach; if (!$rows): ?><tr><td colspan="6" class="sub" style="text-align:center;padding:30px">Bu etkinliğe henüz başvuru yapılmamış.</td></tr><?php endif; ?>
        </tbody></table></div></div>
</div></div>
<?php include __DIR__ . '/../includes/footer.php'; ?>

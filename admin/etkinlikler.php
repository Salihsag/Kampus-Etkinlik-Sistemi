<?php
require_once __DIR__ . '/../includes/bootstrap.php';
require_once __DIR__ . '/_event_form.php';
require_staff();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!csrf_check()) {
        flash('error', 'Oturum süresi doldu, lütfen tekrar deneyin.');
    } elseif (isset($_POST['delete_id'])) {
        $own = $conn->prepare('SELECT club_id FROM events WHERE id = ?');
        $own->execute([(int) $_POST['delete_id']]);
        $cid = $own->fetchColumn();
        if ($cid === false || !can_manage_club((int) $cid)) flash('error', 'Bu etkinliği silme yetkiniz yok.');
        else { $conn->prepare('DELETE FROM events WHERE id = ?')->execute([(int) $_POST['delete_id']]); flash('success', 'Etkinlik silindi.'); }
    } elseif (isset($_POST['add_event'])) {
        [$d, $err] = validate_event_input();
        [$poster, $upErr] = handle_image_upload('poster');
        $chk = $conn->prepare('SELECT 1 FROM clubs WHERE id = ?'); $chk->execute([$d['club_id']]);
        if ($err) flash('error', $err);
        elseif (!can_manage_club($d['club_id'])) flash('error', 'Bu kulüp için etkinlik oluşturma yetkiniz yok.');
        elseif (!$chk->fetchColumn()) flash('error', 'Seçilen kulüp bulunamadı.');
        elseif ($upErr) flash('error', $upErr);
        else {
            $conn->prepare('INSERT INTO events (club_id, title, description, event_date, location, category, quota, poster_path) VALUES (?,?,?,?,?,?,?,?)')
                 ->execute([$d['club_id'], $d['title'], $d['description'], $d['event_date'], $d['location'], $d['category'], $d['quota'], $poster]);
            flash('success', 'Etkinlik oluşturuldu.');
        }
    }
    redirect('admin/etkinlikler.php');
}

$clubs = array_values(array_filter($conn->query('SELECT id, name FROM clubs ORDER BY name ASC')->fetchAll(), fn($c) => can_manage_club((int) $c['id'])));
$allowed = array_map(fn($c) => (int) $c['id'], $clubs);
$events = array_values(array_filter($conn->query('
    SELECT e.*, c.name AS club_name,
           (SELECT COUNT(*) FROM registrations r WHERE r.event_id = e.id AND r.status = \'approved\') AS reg_count,
           (SELECT COUNT(*) FROM registrations r WHERE r.event_id = e.id AND r.status = \'waiting\') AS wait_count,
           (SELECT ROUND(AVG(rating),1) FROM reviews v WHERE v.event_id = e.id) AS avg_rating
    FROM events e JOIN clubs c ON c.id = e.club_id ORDER BY e.event_date DESC')->fetchAll(), fn($ev) => in_array((int) $ev['club_id'], $allowed, true)));
$pageTitle = 'Etkinlik Yönetimi';
include __DIR__ . '/../includes/header.php';
?>
<div class="admin-layout">
<?php include __DIR__ . '/../includes/admin_menu.php'; ?>
<div>
    <h1 class="title" style="margin-bottom:20px">Etkinlik yönetimi</h1>
    <?php if (!$clubs): ?><div class="alert alert-warn">Yönetebileceğiniz kulüp yok.</div><?php endif; ?>
    <div class="card card-pad" style="margin-bottom:24px">
        <h3 style="margin-bottom:14px">Yeni etkinlik oluştur</h3>
        <form method="POST" enctype="multipart/form-data"><?= csrf_field() ?>
            <div class="row">
                <div class="form-group"><label for="title">Etkinlik adı *</label><input class="input" id="title" name="title" required maxlength="200"></div>
                <div class="form-group"><label for="club_id">Düzenleyen kulüp *</label>
                    <select class="input" id="club_id" name="club_id" required><option value="">— Seçin —</option>
                    <?php foreach ($clubs as $c): ?><option value="<?= (int) $c['id'] ?>"><?= e($c['name']) ?></option><?php endforeach; ?></select></div>
            </div>
            <div class="row">
                <div class="form-group"><label for="event_date">Tarih ve saat *</label><input class="input" id="event_date" type="datetime-local" name="event_date" required></div>
                <div class="form-group"><label for="location">Konum</label><input class="input" id="location" name="location" maxlength="150"></div>
                <div class="form-group"><label for="category">Kategori</label><select class="input" id="category" name="category"><option value="">—</option><?php foreach (EVENT_CATEGORIES as $k): ?><option><?= e($k) ?></option><?php endforeach; ?></select></div>
                <div class="form-group"><label for="quota">Kontenjan *</label><input class="input" id="quota" type="number" name="quota" min="1" required></div>
            </div>
            <div class="form-group"><label for="poster">Afiş (isteğe bağlı, en fazla 2 MB)</label><input class="input" id="poster" type="file" name="poster" accept="image/*"></div>
            <div class="form-group"><label for="description">Detaylar</label><textarea class="input" id="description" name="description" rows="3"></textarea></div>
            <button class="btn btn-ok" type="submit" name="add_event" value="1">Etkinliği yayınla</button>
        </form>
    </div>
    <div class="card card-pad">
        <h3 style="margin-bottom:10px">Tüm etkinlikler</h3>
        <div class="table-wrap"><table class="table">
            <thead><tr><th>Tarih</th><th>Başlık</th><th>Kulüp</th><th>Doluluk</th><th>Puan</th><th style="text-align:right">İşlemler</th></tr></thead><tbody>
            <?php foreach ($events as $ev): ?>
            <tr>
                <td><?= fmt_date($ev['event_date']) ?></td>
                <td><b><?= e($ev['title']) ?></b></td>
                <td><?= e($ev['club_name']) ?></td>
                <td><?= (int) $ev['reg_count'] ?> / <?= (int) $ev['quota'] ?><?php if ($ev['wait_count']): ?> <span class="badge badge-wait">+<?= (int) $ev['wait_count'] ?> bekleyen</span><?php endif; ?></td>
                <td><?= $ev['avg_rating'] !== null ? '<span class="stars">★</span> ' . e($ev['avg_rating']) : '<span class="sub">—</span>' ?></td>
                <td class="actions">
                    <a class="btn btn-primary btn-sm" href="basvuranlar.php?id=<?= (int) $ev['id'] ?>">Başvuranlar</a>
                    <a class="btn btn-warn btn-sm" href="etkinlik-duzenle.php?id=<?= (int) $ev['id'] ?>">Düzenle</a>
                    <form method="POST" data-confirm="Etkinlik ve tüm başvuruları silinecek. Emin misiniz?"><?= csrf_field() ?>
                        <input type="hidden" name="delete_id" value="<?= (int) $ev['id'] ?>"><button class="btn btn-danger btn-sm" type="submit">Sil</button></form>
                </td>
            </tr>
            <?php endforeach; if (!$events): ?><tr><td colspan="6" class="sub" style="text-align:center">Kayıtlı etkinlik yok.</td></tr><?php endif; ?>
            </tbody></table></div>
    </div>
</div></div>
<?php include __DIR__ . '/../includes/footer.php'; ?>

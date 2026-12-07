<?php
require_once __DIR__ . '/../includes/bootstrap.php';
require_once __DIR__ . '/_event_form.php';
require_staff();

$id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);
if (!$id) redirect('admin/etkinlikler.php');

$stmt = $conn->prepare("SELECT e.*, (SELECT COUNT(*) FROM registrations r WHERE r.event_id = e.id AND r.status = 'approved') AS reg_count FROM events e WHERE e.id = ?");
$stmt->execute([$id]);
$event = $stmt->fetch();
if (!$event || !can_manage_club((int) $event['club_id'])) { flash('error', 'Etkinlik bulunamadı veya yetkiniz yok.'); redirect('admin/etkinlikler.php'); }

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    [$d, $err] = validate_event_input();
    [$poster, $upErr] = handle_image_upload('poster');
    $chk = $conn->prepare('SELECT 1 FROM clubs WHERE id = ?'); $chk->execute([$d['club_id']]);
    if (!csrf_check()) flash('error', 'Oturum süresi doldu, lütfen tekrar deneyin.');
    elseif ($err) flash('error', $err);
    elseif (!$chk->fetchColumn() || !can_manage_club($d['club_id'])) flash('error', 'Seçilen kulüp bulunamadı veya yetkiniz yok.');
    elseif ($d['quota'] < (int) $event['reg_count']) flash('error', 'Kontenjan, mevcut başvuru sayısından (' . (int) $event['reg_count'] . ') az olamaz.');
    elseif ($upErr) flash('error', $upErr);
    else {
        $conn->beginTransaction();
        $conn->prepare('UPDATE events SET club_id=?, title=?, description=?, event_date=?, location=?, category=?, quota=?, poster_path=? WHERE id=?')
             ->execute([$d['club_id'], $d['title'], $d['description'], $d['event_date'], $d['location'], $d['category'], $d['quota'], $poster ?? $event['poster_path'], $id]);
        $moved = promote_waiting($conn, $id);   // kontenjan arttıysa bekleyenler onaylanır
        $conn->commit();
        flash('success', 'Etkinlik güncellendi.' . ($moved ? " Bekleme listesinden $moved kişi onaylandı." : ''));
    }
    redirect('admin/etkinlik-duzenle.php?id=' . $id);
}
$clubs = array_values(array_filter($conn->query('SELECT id, name FROM clubs ORDER BY name ASC')->fetchAll(), fn($c) => can_manage_club((int) $c['id'])));
$pageTitle = 'Etkinlik Düzenle';
include __DIR__ . '/../includes/header.php';
?>
<div class="admin-layout">
<?php include __DIR__ . '/../includes/admin_menu.php'; ?>
<div>
    <div class="page-head"><h1 class="title">Etkinlik düzenle</h1><a class="btn btn-ghost" href="etkinlikler.php">← Geri</a></div>
    <div class="card card-pad">
        <form method="POST" enctype="multipart/form-data"><?= csrf_field() ?>
            <div class="row">
                <div class="form-group"><label for="title">Başlık *</label><input class="input" id="title" name="title" value="<?= e($event['title']) ?>" required maxlength="200"></div>
                <div class="form-group"><label for="club_id">Kulüp *</label><select class="input" id="club_id" name="club_id" required>
                    <?php foreach ($clubs as $c): ?><option value="<?= (int) $c['id'] ?>" <?= (int) $c['id'] === (int) $event['club_id'] ? 'selected' : '' ?>><?= e($c['name']) ?></option><?php endforeach; ?></select></div>
            </div>
            <div class="row">
                <div class="form-group"><label for="event_date">Tarih ve saat *</label><input class="input" id="event_date" type="datetime-local" name="event_date" value="<?= e(date('Y-m-d\TH:i', strtotime($event['event_date']))) ?>" required></div>
                <div class="form-group"><label for="location">Konum</label><input class="input" id="location" name="location" value="<?= e($event['location']) ?>" maxlength="150"></div>
                <div class="form-group"><label for="category">Kategori</label><select class="input" id="category" name="category"><option value="">—</option><?php foreach (EVENT_CATEGORIES as $k): ?><option <?= $event['category'] === $k ? 'selected' : '' ?>><?= e($k) ?></option><?php endforeach; ?></select></div>
                <div class="form-group"><label for="quota">Kontenjan * <span class="hint">(şu an <?= (int) $event['reg_count'] ?> başvuru)</span></label><input class="input" id="quota" type="number" name="quota" min="<?= max(1, (int) $event['reg_count']) ?>" value="<?= (int) $event['quota'] ?>" required></div>
            </div>
            <div class="form-group"><label for="poster">Afişi güncelle (boş bırakırsanız değişmez)</label>
                <?php if (!empty($event['poster_path'])): ?><img src="<?= url($event['poster_path']) ?>" alt="Mevcut afiş" style="width:140px;border-radius:10px;margin-bottom:8px"><?php endif; ?>
                <input class="input" id="poster" type="file" name="poster" accept="image/*"></div>
            <div class="form-group"><label for="description">Detaylar</label><textarea class="input" id="description" name="description" rows="5"><?= e($event['description']) ?></textarea></div>
            <button class="btn btn-primary" type="submit">Değişiklikleri kaydet</button>
        </form>
    </div>
</div></div>
<?php include __DIR__ . '/../includes/footer.php'; ?>

<?php
require_once __DIR__ . '/../includes/bootstrap.php';
require_admin();

$id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);
if (!$id) redirect('admin/kulupler.php');

$stmt = $conn->prepare('SELECT * FROM clubs WHERE id = ?');
$stmt->execute([$id]);
$club = $stmt->fetch();
if (!$club) { flash('error', 'Kulüp bulunamadı.'); redirect('admin/kulupler.php'); }

/* Kulüp başkanları (yalnızca admin): e-posta ile ekle / kaldır */
if ($_SERVER['REQUEST_METHOD'] === 'POST' && (isset($_POST['add_manager']) || isset($_POST['remove_manager']))) {
    if (!csrf_check()) flash('error', 'Oturum süresi doldu, lütfen tekrar deneyin.');
    elseif (isset($_POST['add_manager'])) {
        $u = $conn->prepare('SELECT id FROM users WHERE email = ?');
        $u->execute([trim($_POST['manager_email'] ?? '')]);
        $uidm = $u->fetchColumn();
        if (!$uidm) flash('error', 'Bu e-postayla kayıtlı kullanıcı bulunamadı.');
        else { $conn->prepare('INSERT IGNORE INTO club_managers (club_id, user_id) VALUES (?, ?)')->execute([$id, $uidm]); flash('success', 'Kulüp başkanı eklendi.'); }
    } else {
        $conn->prepare('DELETE FROM club_managers WHERE club_id = ? AND user_id = ?')->execute([$id, (int) $_POST['remove_manager']]);
        flash('success', 'Kulüp başkanı kaldırıldı.');
    }
    redirect('admin/kulup-duzenle.php?id=' . $id);
}
$mgrs = $conn->prepare('SELECT u.id, u.name, u.email FROM club_managers m JOIN users u ON u.id = m.user_id WHERE m.club_id = ?');
$mgrs->execute([$id]);
$mgrs = $mgrs->fetchAll();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = trim($_POST['name'] ?? '');
    $desc = trim($_POST['description'] ?? '');
    [$logo, $upErr] = handle_image_upload('logo');
    if (!csrf_check()) {
        flash('error', 'Oturum süresi doldu, lütfen tekrar deneyin.');
    } elseif ($name === '' || mb_strlen($name) > 150) {
        flash('error', 'Kulüp adı boş olamaz ve en fazla 150 karakter olabilir.');
    } elseif ($upErr) {
        flash('error', $upErr);
    } else {
        $conn->prepare('UPDATE clubs SET name = ?, description = ?, logo_path = ? WHERE id = ?')
             ->execute([$name, $desc, $logo ?? $club['logo_path'], $id]);
        flash('success', 'Kulüp bilgileri güncellendi.');
    }
    redirect('admin/kulup-duzenle.php?id=' . $id);
}
$pageTitle = 'Kulüp Düzenle';
include __DIR__ . '/../includes/header.php';
?>
<div class="admin-layout">
<?php include __DIR__ . '/../includes/admin_menu.php'; ?>
<div>
    <div class="page-head"><h1 class="title">Kulüp düzenle</h1><a class="btn btn-ghost" href="kulupler.php">← Geri</a></div>
    <div class="card card-pad">
        <form method="POST" enctype="multipart/form-data"><?= csrf_field() ?>
            <div class="form-group"><label for="name">Kulüp adı *</label><input class="input" id="name" name="name" value="<?= e($club['name']) ?>" required maxlength="150"></div>
            <div class="form-group"><label for="description">Açıklama</label><textarea class="input" id="description" name="description" rows="5"><?= e($club['description']) ?></textarea></div>
            <div class="form-group"><label for="logo">Logo güncelle (boş bırakırsanız değişmez)</label>
                <?php if (!empty($club['logo_path'])): ?><img class="club-logo" src="<?= url($club['logo_path']) ?>" alt="Mevcut logo" width="64" height="64" style="margin-bottom:8px"><?php endif; ?>
                <input class="input" id="logo" type="file" name="logo" accept="image/*"></div>
            <button class="btn btn-primary" type="submit">Değişiklikleri kaydet</button>
        </form>
    </div>
    <div class="card card-pad" style="margin-top:24px">
        <h3 style="margin-bottom:6px">Kulüp başkanları</h3>
        <p class="sub" style="margin-bottom:14px">Başkanlar yalnızca bu kulübün etkinliklerini yönetir, başvuranları görür ve yoklama alır.</p>
        <?php foreach ($mgrs as $m): ?>
            <form method="POST" style="display:flex;justify-content:space-between;align-items:center;gap:10px;padding:8px 0;border-bottom:1px solid var(--line)"><?= csrf_field() ?>
                <span><b><?= e($m['name']) ?></b> <span class="sub"><?= e($m['email']) ?></span></span>
                <button class="btn btn-ghost btn-sm" type="submit" name="remove_manager" value="<?= (int) $m['id'] ?>">Kaldır</button></form>
        <?php endforeach; if (!$mgrs): ?><p class="sub">Henüz başkan atanmamış.</p><?php endif; ?>
        <form method="POST" style="display:flex;gap:10px;margin-top:14px;flex-wrap:wrap"><?= csrf_field() ?>
            <input class="input" style="flex:1;min-width:220px" type="email" name="manager_email" placeholder="Kayıtlı kullanıcının e-postası" required>
            <button class="btn btn-primary" type="submit" name="add_manager" value="1">Başkan ekle</button></form>
    </div>
</div></div>
<?php include __DIR__ . '/../includes/footer.php'; ?>

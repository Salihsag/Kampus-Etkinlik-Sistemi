<?php
require_once __DIR__ . '/../includes/bootstrap.php';
require_admin();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!csrf_check()) {
        flash('error', 'Oturum süresi doldu, lütfen tekrar deneyin.');
    } elseif (isset($_POST['delete_id'])) {
        $conn->prepare('DELETE FROM clubs WHERE id = ?')->execute([(int) $_POST['delete_id']]);
        flash('success', 'Kulüp ve ona ait etkinlikler silindi.');
    } elseif (isset($_POST['add_club'])) {
        $name = trim($_POST['name'] ?? '');
        $desc = trim($_POST['description'] ?? '');
        [$logo, $upErr] = handle_image_upload('logo');
        if ($name === '' || mb_strlen($name) > 150) {
            flash('error', 'Kulüp adı boş olamaz ve en fazla 150 karakter olabilir.');
        } elseif ($upErr) {
            flash('error', $upErr);
        } else {
            $conn->prepare('INSERT INTO clubs (name, description, logo_path) VALUES (?, ?, ?)')->execute([$name, $desc, $logo]);
            flash('success', 'Kulüp eklendi.');
        }
    }
    redirect('admin/kulupler.php');
}

$clubs = $conn->query('SELECT * FROM clubs ORDER BY created_at DESC, id DESC')->fetchAll();
$pageTitle = 'Kulüp Yönetimi';
include __DIR__ . '/../includes/header.php';
?>
<div class="admin-layout">
<?php include __DIR__ . '/../includes/admin_menu.php'; ?>
<div>
    <h1 class="title" style="margin-bottom:20px">Kulüp yönetimi</h1>
    <div class="card card-pad" style="margin-bottom:24px">
        <h3 style="margin-bottom:14px">Yeni kulüp ekle</h3>
        <form method="POST" enctype="multipart/form-data"><?= csrf_field() ?>
            <div class="row">
                <div class="form-group"><label for="name">Kulüp adı *</label><input class="input" id="name" name="name" required maxlength="150"></div>
                <div class="form-group"><label for="logo">Logo (isteğe bağlı, en fazla 2 MB)</label><input class="input" id="logo" type="file" name="logo" accept="image/*"></div>
            </div>
            <div class="form-group"><label for="description">Açıklama</label><textarea class="input" id="description" name="description" rows="3"></textarea></div>
            <button class="btn btn-ok" type="submit" name="add_club" value="1">Kulübü ekle</button>
        </form>
    </div>
    <div class="card card-pad">
        <h3 style="margin-bottom:10px">Mevcut kulüpler</h3>
        <div class="table-wrap"><table class="table">
            <thead><tr><th>Logo</th><th>Ad</th><th>Kayıt</th><th style="text-align:right">İşlemler</th></tr></thead><tbody>
            <?php foreach ($clubs as $c): ?>
            <tr>
                <td><?php if (!empty($c['logo_path'])): ?><img class="club-logo" src="<?= url($c['logo_path']) ?>" alt="" width="40" height="40">
                    <?php else: ?><div class="club-avatar" style="width:40px;height:40px"><?= e(mb_strtoupper(mb_substr($c['name'], 0, 1))) ?></div><?php endif; ?></td>
                <td><b><?= e($c['name']) ?></b></td>
                <td><?= fmt_date($c['created_at'], false) ?></td>
                <td class="actions">
                    <a class="btn btn-warn btn-sm" href="kulup-duzenle.php?id=<?= (int) $c['id'] ?>">Düzenle</a>
                    <form method="POST" data-confirm="Bu kulüp ve ona ait TÜM etkinlikler silinecek. Emin misiniz?"><?= csrf_field() ?>
                        <input type="hidden" name="delete_id" value="<?= (int) $c['id'] ?>"><button class="btn btn-danger btn-sm" type="submit">Sil</button></form>
                </td>
            </tr>
            <?php endforeach; if (!$clubs): ?><tr><td colspan="4" class="sub" style="text-align:center">Kayıtlı kulüp yok.</td></tr><?php endif; ?>
            </tbody></table></div>
    </div>
</div></div>
<?php include __DIR__ . '/../includes/footer.php'; ?>

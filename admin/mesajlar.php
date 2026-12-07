<?php
require_once __DIR__ . '/../includes/bootstrap.php';
require_admin();

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['delete_id'])) {
    if (csrf_check()) { $conn->prepare('DELETE FROM messages WHERE id = ?')->execute([(int) $_POST['delete_id']]); flash('success', 'Mesaj silindi.'); }
    else flash('error', 'Oturum süresi doldu, lütfen tekrar deneyin.');
    redirect('admin/mesajlar.php');
}
$msgs = $conn->query('SELECT * FROM messages ORDER BY created_at DESC, id DESC')->fetchAll();
$pageTitle = 'Mesajlar';
include __DIR__ . '/../includes/header.php';
?>
<div class="admin-layout">
<?php include __DIR__ . '/../includes/admin_menu.php'; ?>
<div>
    <h1 class="title" style="margin-bottom:20px">Gelen mesajlar</h1>
    <?php foreach ($msgs as $m): ?>
    <div class="card card-pad" style="margin-bottom:14px">
        <div style="display:flex;justify-content:space-between;gap:12px;flex-wrap:wrap">
            <div><b><?= e($m['name']) ?></b> · <a href="mailto:<?= e($m['email']) ?>"><?= e($m['email']) ?></a><br><span class="sub"><?= fmt_date($m['created_at']) ?></span></div>
            <form method="POST" data-confirm="Mesaj silinsin mi?"><?= csrf_field() ?><input type="hidden" name="delete_id" value="<?= (int) $m['id'] ?>"><button class="btn btn-ghost btn-sm" type="submit">Sil</button></form>
        </div>
        <p class="prose" style="margin-top:10px"><?= e($m['message']) ?></p>
    </div>
    <?php endforeach; if (!$msgs): ?><div class="empty">Henüz mesaj yok.</div><?php endif; ?>
</div></div>
<?php include __DIR__ . '/../includes/footer.php'; ?>

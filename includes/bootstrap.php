<?php
/**
 * Tüm sayfaların ortak başlangıcı: oturum, veritabanı, yardımcı fonksiyonlar.
 */
if (session_status() === PHP_SESSION_NONE) {
    session_set_cookie_params(['httponly' => true, 'samesite' => 'Lax']);
    session_start();
}

require_once __DIR__ . '/../config/db.php';

/* ---- Proje kök adresi (klasör adı ne olursa olsun çalışır) ---- */
$__root = str_replace('\\', '/', realpath(__DIR__ . '/..'));
$__doc  = str_replace('\\', '/', realpath($_SERVER['DOCUMENT_ROOT'] ?? '') ?: '');
$__base = ($__doc !== '' && strpos($__root, $__doc) === 0) ? substr($__root, strlen($__doc)) : '';
define('BASE_URL', rtrim($__base, '/'));
define('ROOT_PATH', $__root);
unset($__root, $__doc, $__base);

/* ---- Yardımcılar ---- */
function e($v): string { return htmlspecialchars((string) $v, ENT_QUOTES, 'UTF-8'); }
function url(string $path = ''): string { return BASE_URL . '/' . ltrim($path, '/'); }
function redirect(string $path): void { header('Location: ' . url($path)); exit; }
function is_logged_in(): bool { return isset($_SESSION['user_id']); }
function is_admin(): bool { return is_logged_in() && ($_SESSION['user_role'] ?? '') === 'admin'; }

function require_login(): void {
    if (!is_logged_in()) redirect('assets/php/login.php');
}
function require_admin(): void {
    if (!is_admin()) redirect('index.php');
}

/* ---- CSRF ---- */
function csrf_token(): string {
    if (empty($_SESSION['csrf'])) $_SESSION['csrf'] = bin2hex(random_bytes(32));
    return $_SESSION['csrf'];
}
function csrf_field(): string {
    return '<input type="hidden" name="csrf" value="' . e(csrf_token()) . '">';
}
function csrf_check(): bool {
    $sent = $_POST['csrf'] ?? ($_GET['csrf'] ?? '');
    return is_string($sent) && hash_equals($_SESSION['csrf'] ?? '', $sent);
}

/* ---- Tek seferlik mesajlar (flash) ---- */
function flash(string $type, string $msg): void { $_SESSION['flash'][] = [$type, $msg]; }
function flash_render(): string {
    $out = '';
    foreach ($_SESSION['flash'] ?? [] as [$type, $msg]) {
        $out .= '<div class="alert alert-' . e($type) . '" role="alert">' . e($msg) . '</div>';
    }
    unset($_SESSION['flash']);
    return $out;
}

/* ---- Güvenli resim yükleme ---- */
/**
 * @return array [yol|null, hata|null]  yol: "uploads/xxxx.jpg"
 */
function handle_image_upload(string $field): array {
    if (empty($_FILES[$field]) || $_FILES[$field]['error'] === UPLOAD_ERR_NO_FILE) return [null, null];
    $f = $_FILES[$field];
    if ($f['error'] !== UPLOAD_ERR_OK) return [null, 'Dosya yüklenemedi (hata kodu ' . (int) $f['error'] . ').'];
    if ($f['size'] > 2 * 1024 * 1024) return [null, 'Dosya en fazla 2 MB olabilir.'];
    $allowed = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp', 'image/gif' => 'gif'];
    $mime = (new finfo(FILEINFO_MIME_TYPE))->file($f['tmp_name']);
    if (!isset($allowed[$mime]) || @getimagesize($f['tmp_name']) === false) {
        return [null, 'Yalnızca JPG, PNG, WEBP veya GIF resim yükleyebilirsiniz.'];
    }
    $dir = ROOT_PATH . '/uploads/';
    if (!is_dir($dir)) @mkdir($dir, 0755, true);
    $name = bin2hex(random_bytes(10)) . '.' . $allowed[$mime];
    if (!move_uploaded_file($f['tmp_name'], $dir . $name)) return [null, 'Dosya kaydedilemedi.'];
    return ['uploads/' . $name, null];
}

/* ---- Tarih biçimi ---- */
function fmt_date(string $d, bool $time = true): string {
    return date($time ? 'd.m.Y H:i' : 'd.m.Y', strtotime($d));
}

/* ---- Kategoriler ---- */
const EVENT_CATEGORIES = ['Konferans', 'Turnuva', 'Atölye', 'Eğitim', 'Spor', 'Sosyal', 'Diğer'];

/* ---- Yetki: admin ve kulüp başkanı ---- */
function managed_club_ids(): array {
    global $conn;
    static $cache = null;
    if (!is_logged_in()) return [];
    if ($cache === null) {
        $st = $conn->prepare('SELECT club_id FROM club_managers WHERE user_id = ?');
        $st->execute([$_SESSION['user_id']]);
        $cache = array_map('intval', $st->fetchAll(PDO::FETCH_COLUMN));
    }
    return $cache;
}
function is_manager(): bool { return !is_admin() && managed_club_ids() !== []; }
function is_staff(): bool { return is_admin() || is_manager(); }
function can_manage_club(int $clubId): bool { return is_admin() || in_array($clubId, managed_club_ids(), true); }
function require_staff(): void { if (!is_staff()) redirect('index.php'); }

/* ---- Başvuru / bekleme listesi ---- */
function approved_count(PDO $c, int $eventId): int {
    $st = $c->prepare("SELECT COUNT(*) FROM registrations WHERE event_id = ? AND status = 'approved'");
    $st->execute([$eventId]);
    return (int) $st->fetchColumn();
}
function new_qr_token(): string { return bin2hex(random_bytes(12)); }

/** Boş yer varsa bekleme listesindekileri sırayla onaylar. Çağıran, transaction içinde olmalı. */
function promote_waiting(PDO $c, int $eventId): int {
    $quota = (int) $c->query('SELECT quota FROM events WHERE id = ' . (int) $eventId)->fetchColumn();
    $moved = 0;
    while (approved_count($c, $eventId) < $quota) {
        $st = $c->prepare("SELECT id FROM registrations WHERE event_id = ? AND status = 'waiting' ORDER BY created_at ASC, id ASC LIMIT 1");
        $st->execute([$eventId]);
        $id = $st->fetchColumn();
        if (!$id) break;
        $c->prepare("UPDATE registrations SET status = 'approved' WHERE id = ?")->execute([$id]);
        $moved++;
    }
    return $moved;
}

/** Başvuruyu iptal eder, boşalan yere bekleme listesinden birini alır. @return bool iptal edildi mi */
function cancel_registration(PDO $c, int $regId, int $userId): bool {
    $c->beginTransaction();
    $st = $c->prepare('SELECT r.event_id FROM registrations r JOIN events e ON e.id = r.event_id
                       WHERE r.id = ? AND r.user_id = ? AND e.event_date > NOW() FOR UPDATE');
    $st->execute([$regId, $userId]);
    $eventId = $st->fetchColumn();
    if (!$eventId) { $c->rollBack(); return false; }
    $c->query('SELECT id FROM events WHERE id = ' . (int) $eventId . ' FOR UPDATE')->fetchAll();
    $c->prepare('DELETE FROM registrations WHERE id = ?')->execute([$regId]);
    promote_waiting($c, (int) $eventId);
    $c->commit();
    return true;
}

function stars(float $v): string {
    $full = (int) round($v);
    return str_repeat('★', $full) . str_repeat('☆', 5 - $full);
}

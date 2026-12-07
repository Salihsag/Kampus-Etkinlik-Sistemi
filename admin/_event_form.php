<?php
/** Etkinlik ekle/düzenle formunda ortak doğrulama. @return array [veri, hata] */
function validate_event_input(): array {
    $d = [
        'title'       => trim($_POST['title'] ?? ''),
        'club_id'     => (int) ($_POST['club_id'] ?? 0),
        'event_date'  => str_replace('T', ' ', trim($_POST['event_date'] ?? '')),
        'location'    => trim($_POST['location'] ?? ''),
        'quota'       => (int) ($_POST['quota'] ?? 0),
        'description' => trim($_POST['description'] ?? ''),
        'category'    => trim($_POST['category'] ?? ''),
    ];
    if ($d['category'] !== '' && !in_array($d['category'], EVENT_CATEGORIES, true)) return [$d, 'Geçersiz kategori.'];
    if ($d['category'] === '') $d['category'] = null;
    if ($d['title'] === '' || mb_strlen($d['title']) > 200) return [$d, 'Etkinlik adı zorunludur (en fazla 200 karakter).'];
    if ($d['club_id'] <= 0) return [$d, 'Lütfen bir kulüp seçin.'];
    $dt = DateTime::createFromFormat('Y-m-d H:i', $d['event_date']);
    if (!$dt || $dt->format('Y-m-d H:i') !== $d['event_date']) return [$d, 'Geçerli bir tarih ve saat girin.'];
    $d['event_date'] .= ':00';
    if ($d['quota'] < 1 || $d['quota'] > 100000) return [$d, 'Kontenjan 1 veya daha büyük olmalıdır.'];
    if (mb_strlen($d['location']) > 150) return [$d, 'Konum en fazla 150 karakter olabilir.'];
    return [$d, null];
}

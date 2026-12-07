<?php
/** Etkinlik kartı. $prefix: resim yolu öneki (kök için url('')). */
function event_card(array $ev): void {
    $remaining = isset($ev['reg_count']) ? (int) $ev['quota'] - (int) $ev['reg_count'] : null;
    $past = strtotime($ev['event_date']) < time();
    ?>
    <article class="card event-card">
        <a class="poster" href="<?= url('assets/php/etkinlik-detay.php?id=' . (int) $ev['id']) ?>">
            <?php if (!empty($ev['poster_path'])): ?>
                <img src="<?= url($ev['poster_path']) ?>" alt="<?= e($ev['title']) ?> afişi" loading="lazy">
            <?php else: ?>
                <div class="poster-empty"><span><?= e(mb_substr($ev['title'], 0, 1)) ?></span></div>
            <?php endif; ?>
            <time class="date-chip"><b><?= date('d', strtotime($ev['event_date'])) ?></b><?= ['','Oca','Şub','Mar','Nis','May','Haz','Tem','Ağu','Eyl','Eki','Kas','Ara'][(int) date('n', strtotime($ev['event_date']))] ?></time>
        </a>
        <div class="card-body">
            <span class="tag"><?= e($ev['club_name']) ?></span><?php if (!empty($ev['category'])): ?> <span class="tag tag-cat"><?= e($ev['category']) ?></span><?php endif; ?>
            <h3><a href="<?= url('assets/php/etkinlik-detay.php?id=' . (int) $ev['id']) ?>"><?= e($ev['title']) ?></a></h3>
            <ul class="meta">
                <li>📍 <?= e($ev['location'] ?: 'Belirtilmedi') ?></li>
                <li>🕒 <?= fmt_date($ev['event_date']) ?></li>
                <li>👥 <?= $remaining === null ? (int) $ev['quota'] . ' kişilik kontenjan' : ($remaining > 0 ? $remaining . ' boş yer' : 'Kontenjan dolu') ?></li>
            </ul>
            <a class="btn <?= $past ? 'btn-ghost' : 'btn-primary' ?> btn-block" href="<?= url('assets/php/etkinlik-detay.php?id=' . (int) $ev['id']) ?>"><?= $past ? 'Detayları gör' : 'İncele ve katıl' ?></a>
        </div>
    </article>
    <?php
}

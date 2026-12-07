<?php
require_once __DIR__ . '/../../includes/bootstrap.php';
$id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);
$st = $conn->prepare('SELECT e.*, c.name AS club_name FROM events e JOIN clubs c ON c.id = e.club_id WHERE e.id = ?');
$st->execute([$id ?: 0]);
$ev = $st->fetch();
if (!$ev) { http_response_code(404); exit('Etkinlik bulunamadı.'); }

$esc = fn($t) => str_replace(["\\", ";", ",", "\r\n", "\n"], ["\\\\", "\;", "\\,", "\\n", "\\n"], (string) $t);
$start = new DateTime($ev['event_date']);
$end = (clone $start)->modify('+2 hours');
$fmt = fn(DateTime $d) => $d->format('Ymd\THis');

header('Content-Type: text/calendar; charset=utf-8');
header('Content-Disposition: attachment; filename="etkinlik-' . (int) $ev['id'] . '.ics"');
echo "BEGIN:VCALENDAR\r\nVERSION:2.0\r\nPRODID:-//Kampus Etkinlik//TR\r\nCALSCALE:GREGORIAN\r\nBEGIN:VEVENT\r\n";
echo "UID:etkinlik-" . (int) $ev['id'] . "@kampus-etkinlik\r\n";
echo "DTSTAMP:" . gmdate('Ymd\THis\Z') . "\r\n";
echo "DTSTART;TZID=Europe/Istanbul:" . $fmt($start) . "\r\nDTEND;TZID=Europe/Istanbul:" . $fmt($end) . "\r\n";
echo "SUMMARY:" . $esc($ev['title']) . "\r\n";
echo "LOCATION:" . $esc($ev['location']) . "\r\n";
echo "DESCRIPTION:" . $esc($ev['club_name'] . ' — ' . $ev['description']) . "\r\n";
echo "END:VEVENT\r\nEND:VCALENDAR\r\n";

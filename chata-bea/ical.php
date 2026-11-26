<?php
// Export obsadenosti vo formáte iCal – tento odkaz vlož do Megaubytovania / Bookingu,
// aby sa rezervácie z webu zablokovali aj tam: https://tvoja-domena.sk/ical.php?key=...
require __DIR__ . '/inc/bootstrap.php';

if (!hash_equals((string)cfg('ical_key'), (string)($_GET['key'] ?? ''))) { http_response_code(403); exit('Zlý kľúč.'); }

$rows = db()->query("SELECT id, date_from, date_to, status FROM bookings
    WHERE status IN ('pending','confirmed','blocked') AND date_to >= date('now','-30 day')")->fetchAll();

header('Content-Type: text/calendar; charset=utf-8');
header('Content-Disposition: inline; filename="chata-bea.ics"');
$host = parse_url((string)cfg('site_url'), PHP_URL_HOST) ?: 'chatabea.sk';
$out = ["BEGIN:VCALENDAR", "VERSION:2.0", "PRODID:-//Chata Bea//Rezervacie//SK", "CALSCALE:GREGORIAN"];
foreach ($rows as $r) {
    $out[] = "BEGIN:VEVENT";
    $out[] = "UID:booking-{$r['id']}@$host";
    $out[] = "DTSTAMP:" . gmdate('Ymd\THis\Z');
    $out[] = "DTSTART;VALUE=DATE:" . str_replace('-', '', $r['date_from']);
    $out[] = "DTEND;VALUE=DATE:" . str_replace('-', '', $r['date_to']);
    $out[] = "SUMMARY:Obsadené";
    $out[] = "END:VEVENT";
}
$out[] = "END:VCALENDAR";
echo implode("\r\n", $out) . "\r\n";

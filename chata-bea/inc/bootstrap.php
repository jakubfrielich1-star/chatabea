<?php
// Spoločný základ: nastavenia, databáza, pomocné funkcie.
declare(strict_types=1);

const ROOT = __DIR__ . '/..';
$CONFIG = require ROOT . '/config.php';
date_default_timezone_set('Europe/Bratislava');

function cfg(string $key) { global $CONFIG; return $CONFIG[$key] ?? null; }

function data_path(string $file): string {
    $dir = rtrim((string)(cfg('data_dir') ?: ROOT . '/data'), '/');
    if (!is_dir($dir)) @mkdir($dir, 0750, true);
    return $dir . '/' . $file;
}

function db(): PDO {
    static $pdo = null;
    if ($pdo) return $pdo;
    $file = data_path('rezervacie.sqlite');
    $pdo = new PDO('sqlite:' . $file);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    $pdo->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
    $pdo->exec('PRAGMA journal_mode = WAL');
    $pdo->exec("CREATE TABLE IF NOT EXISTS bookings (
        id INTEGER PRIMARY KEY AUTOINCREMENT,
        created_at TEXT NOT NULL,
        status TEXT NOT NULL,            -- pending | confirmed | rejected | blocked
        date_from TEXT NOT NULL,         -- deň príchodu (YYYY-MM-DD)
        date_to TEXT NOT NULL,           -- deň odchodu (YYYY-MM-DD)
        name TEXT, email TEXT, phone TEXT,
        guests INTEGER, pet INTEGER DEFAULT 0,
        note TEXT, price INTEGER, ip TEXT
    )");
    return $pdo;
}

function h(?string $s): string { return htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8'); }

function json_out(array $data, int $code = 200): void {
    http_response_code($code);
    header('Content-Type: application/json; charset=utf-8');
    header('Cache-Control: no-store');
    echo json_encode($data, JSON_UNESCAPED_UNICODE);
    exit;
}

function valid_date(string $d): bool {
    $dt = DateTime::createFromFormat('!Y-m-d', $d);
    return $dt && $dt->format('Y-m-d') === $d;
}

function nights(string $from, string $to): int {
    return (int)(new DateTime($from))->diff(new DateTime($to))->days;
}

// Cena pobytu: piatok a sobota = víkendová cena
function stay_price(string $from, string $to): int {
    $sum = 0;
    for ($d = new DateTime($from); $d < new DateTime($to); $d->modify('+1 day')) {
        $dow = (int)$d->format('N'); // 5 = piatok, 6 = sobota
        $sum += in_array($dow, [5, 6], true) ? cfg('price_weekend') : cfg('price_night');
    }
    return $sum;
}

function fmt_date(string $d): string { return (new DateTime($d))->format('j. n. Y'); }

// Všetky obsadené termíny: z databázy + z importovaných iCal kalendárov
function busy_ranges(): array {
    $rows = db()->query("SELECT date_from AS 'from', date_to AS 'to', status FROM bookings
        WHERE status IN ('pending','confirmed','blocked') AND date_to >= date('now')")->fetchAll();
    foreach (ical_ranges() as $r) $rows[] = $r + ['status' => 'blocked'];
    return $rows;
}

function is_free(string $from, string $to): bool {
    foreach (busy_ranges() as $r) {
        if ($r['from'] < $to && $r['to'] > $from) return false;
    }
    return true;
}

// ---------- iCal import (s vyrovnávacou pamäťou na 30 minút) ----------
function ical_ranges(): array {
    $urls = array_filter(cfg('ical_import') ?: []);
    if (!$urls) return [];
    $cache = data_path('ical_cache.json');
    if (is_file($cache) && filemtime($cache) > time() - 1800) {
        return json_decode((string)file_get_contents($cache), true) ?: [];
    }
    $ranges = [];
    $ctx = stream_context_create(['http' => ['timeout' => 8]]);
    foreach ($urls as $url) {
        $ics = @file_get_contents($url, false, $ctx);
        if (!$ics) continue;
        $ics = preg_replace("/\r?\n[ \t]/", '', $ics); // spojí zalomené riadky
        preg_match_all('/BEGIN:VEVENT(.*?)END:VEVENT/s', $ics, $events);
        foreach ($events[1] as $ev) {
            if (preg_match('/DTSTART[^:]*:(\d{8})/', $ev, $s) && preg_match('/DTEND[^:]*:(\d{8})/', $ev, $e)) {
                $ranges[] = [
                    'from' => substr($s[1], 0, 4) . '-' . substr($s[1], 4, 2) . '-' . substr($s[1], 6, 2),
                    'to'   => substr($e[1], 0, 4) . '-' . substr($e[1], 4, 2) . '-' . substr($e[1], 6, 2),
                ];
            }
        }
    }
    @file_put_contents($cache, json_encode($ranges));
    return $ranges;
}

// ---------- e-maily ----------
function send_mail(string $to, string $subject, string $body, ?string $replyTo = null): bool {
    $headers = [
        'MIME-Version: 1.0',
        'Content-Type: text/plain; charset=UTF-8',
        'Content-Transfer-Encoding: 8bit',
        'From: ' . mb_encode_mimeheader(cfg('site_name'), 'UTF-8') . ' <' . cfg('mail_from') . '>',
    ];
    if ($replyTo) $headers[] = 'Reply-To: ' . $replyTo;
    $ok = @mail($to, mb_encode_mimeheader($subject, 'UTF-8'), $body, implode("\r\n", $headers), '-f' . cfg('mail_from'));
    // Záloha: každý e-mail sa zapíše aj do denníka (data/mail.log)
    @file_put_contents(data_path('mail.log'), date('c') . " TO: $to | $subject | " . ($ok ? 'OK' : 'CHYBA') . "\n", FILE_APPEND);
    return $ok;
}

function booking_summary(array $b): string {
    return "Príchod:  " . fmt_date($b['date_from']) . " (od 14:00)\n"
         . "Odchod:   " . fmt_date($b['date_to']) . " (do 10:00)\n"
         . "Nocí:     " . nights($b['date_from'], $b['date_to']) . "\n"
         . ($b['pet'] ? "Psík:     áno\n" : "")
         . "Cena:     " . $b['price'] . " € (orientačne, bez miestneho poplatku a energií)\n";
}

<?php
// Prijme novú rezerváciu z webu, uloží ju a pošle e-maily.
require __DIR__ . '/../inc/bootstrap.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') json_out(['error' => 'Nepovolená metóda.'], 405);

$in = json_decode((string)file_get_contents('php://input'), true) ?: $_POST;
$t = fn($k, $max = 200) => mb_substr(trim((string)($in[$k] ?? '')), 0, $max);

// Ochrana proti robotom: skryté pole musí ostať prázdne
if ($t('website') !== '') json_out(['ok' => true]);

// Ochrana proti zahlteniu: max. 5 rezervácií z jednej IP za hodinu
$ip = $_SERVER['REMOTE_ADDR'] ?? '';
$recent = db()->prepare("SELECT COUNT(*) FROM bookings WHERE ip = ? AND created_at > datetime('now','-1 hour')");
$recent->execute([$ip]);
if ($recent->fetchColumn() >= 5) json_out(['error' => 'Príliš veľa pokusov. Skúste to neskôr alebo nám zavolajte.'], 429);

$b = [
    'date_from' => $t('from', 10),
    'date_to'   => $t('to', 10),
    'name'      => $t('name', 100),
    'email'     => $t('email', 150),
    'phone'     => $t('phone', 30),
    'pet'       => !empty($in['pet']) ? 1 : 0,
    'note'      => $t('note', 1500),
];

// Kontrola údajov
$err = [];
if (mb_strlen($b['name']) < 2) $err[] = 'Vyplňte meno.';
if (!filter_var($b['email'], FILTER_VALIDATE_EMAIL)) $err[] = 'Zadajte platný e-mail.';
if (!preg_match('/^[0-9 +()\/-]{6,30}$/', $b['phone'])) $err[] = 'Zadajte telefónne číslo.';
if (empty($in['consent'])) $err[] = 'Potvrďte súhlas so spracovaním údajov.';
if (!valid_date($b['date_from']) || !valid_date($b['date_to'])) {
    $err[] = 'Vyberte termín v kalendári.';
} else {
    if ($b['date_from'] < date('Y-m-d')) $err[] = 'Termín je v minulosti.';
    if ($b['date_to'] <= $b['date_from']) $err[] = 'Odchod musí byť po príchode.';
    elseif (nights($b['date_from'], $b['date_to']) < cfg('min_nights')) $err[] = 'Minimálny pobyt je ' . cfg('min_nights') . ' noci.';
    elseif (nights($b['date_from'], $b['date_to']) > 60) $err[] = 'Na dlhší pobyt nás prosím kontaktujte.';
}
if ($err) json_out(['error' => implode(' ', $err)], 422);

// Uloženie – v transakcii, aby dvaja ľudia nezarezervovali ten istý termín naraz
$pdo = db();
$pdo->exec('BEGIN IMMEDIATE');
if (!is_free($b['date_from'], $b['date_to'])) {
    $pdo->exec('ROLLBACK');
    json_out(['error' => 'Tento termín je už obsadený. Vyberte prosím iný.'], 409);
}
$b['price'] = stay_price($b['date_from'], $b['date_to']);
$st = $pdo->prepare("INSERT INTO bookings (created_at,status,date_from,date_to,name,email,phone,guests,pet,note,price,ip)
    VALUES (datetime('now'),'pending',?,?,?,?,?,0,?,?,?,?)");
$st->execute([$b['date_from'], $b['date_to'], $b['name'], $b['email'], $b['phone'], $b['pet'], $b['note'], $b['price'], $ip]);
$id = (int)$pdo->lastInsertId();
$pdo->exec('COMMIT');

// E-mail majiteľovi
send_mail(cfg('owner_email'), "Nová rezervácia #$id – " . $b['name'],
    "Nová rezervácia čaká na potvrdenie.\n\n"
    . booking_summary($b)
    . "\nMeno:     {$b['name']}\nE-mail:   {$b['email']}\nTelefón:  {$b['phone']}\n"
    . ($b['note'] ? "\nSpráva:\n{$b['note']}\n" : '')
    . "\nPotvrdiť alebo zamietnuť: " . rtrim(cfg('site_url'), '/') . "/admin/\n",
    $b['email']);

// E-mail hosťovi
send_mail($b['email'], 'Prijali sme vašu rezerváciu – ' . cfg('site_name'),
    "Dobrý deň, {$b['name']},\n\nďakujeme za rezerváciu chaty Bea. Termín máme pre vás zablokovaný.\n"
    . "Do 24 hodín vám ju potvrdíme a pošleme pokyny k platbe zálohy.\n\n"
    . booking_summary($b)
    . "\nAk máte otázky, volajte na " . cfg('owner_phone') . ".\n\nTešíme sa na vás!\n" . cfg('owner_name') . "\n" . cfg('site_name') . ", Prístav 217, Trstená\n",
    cfg('owner_email'));

json_out(['ok' => true, 'id' => $id, 'price' => $b['price'], 'nights' => nights($b['date_from'], $b['date_to'])]);

<?php
// =========================================================
// Chata Bea – administrácia rezervácií  (adresa: /admin/)
// =========================================================
require __DIR__ . '/../inc/bootstrap.php';

session_set_cookie_params(['httponly' => true, 'samesite' => 'Strict', 'secure' => !empty($_SERVER['HTTPS'])]);
session_start();
if (empty($_SESSION['csrf'])) $_SESSION['csrf'] = bin2hex(random_bytes(16));

$msg = '';
$action = $_POST['action'] ?? '';

// ---------- prihlásenie / odhlásenie ----------
if ($action === 'login') {
    usleep(400000); // spomalenie hádania hesla
    if (hash_equals((string)cfg('admin_password'), (string)($_POST['password'] ?? ''))) {
        session_regenerate_id(true);
        $_SESSION['admin'] = true;
        header('Location: ./'); exit;
    }
    $msg = 'Nesprávne heslo.';
}
if ($action === 'logout') { session_destroy(); header('Location: ./'); exit; }

$logged = !empty($_SESSION['admin']);

// ---------- akcie (len prihlásený + platný token) ----------
if ($logged && $action && hash_equals($_SESSION['csrf'], (string)($_POST['csrf'] ?? ''))) {
    $id = (int)($_POST['id'] ?? 0);
    $get = db()->prepare('SELECT * FROM bookings WHERE id = ?');
    $get->execute([$id]);
    $b = $get->fetch();
    $extra = trim((string)($_POST['message'] ?? ''));

    if ($action === 'confirm' && $b) {
        db()->prepare("UPDATE bookings SET status='confirmed' WHERE id=?")->execute([$id]);
        $sent = send_mail($b['email'], 'Rezervácia potvrdená – ' . cfg('site_name'),
            "Dobrý deň, {$b['name']},\n\nvaša rezervácia chaty Bea je potvrdená. Tešíme sa na vás!\n\n"
            . booking_summary($b)
            . ($extra ? "\n$extra\n" : '')
            . "\nAdresa: Prístav 217, 028 01 Trstená\nNavigácia: https://www.google.com/maps?q=49.378527,19.528020\n"
            . "Telefón: " . cfg('owner_phone') . "\n\n" . cfg('owner_name') . "\n", cfg('owner_email'));
        $msg = "Rezervácia #$id je potvrdená. " . ($sent ? 'Hosťovi odišiel e-mail.' : 'POZOR: e-mail hosťovi sa nepodarilo odoslať, ozvite sa mu telefonicky.');
    }
    if ($action === 'reject' && $b) {
        db()->prepare("UPDATE bookings SET status='rejected' WHERE id=?")->execute([$id]);
        $sent = send_mail($b['email'], 'Rezervácia – ' . cfg('site_name'),
            "Dobrý deň, {$b['name']},\n\nĽutujeme, ale termín " . fmt_date($b['date_from']) . " – " . fmt_date($b['date_to'])
            . " vám nemôžeme potvrdiť.\n" . ($extra ? "\n$extra\n" : '')
            . "\nRadi vám ponúkneme iný termín, stačí sa ozvať na " . cfg('owner_phone') . ".\n\n" . cfg('owner_name') . "\n", cfg('owner_email'));
        $msg = "Rezervácia #$id je zamietnutá, termín sa uvoľnil. " . ($sent ? 'Hosťovi odišiel e-mail.' : 'POZOR: e-mail hosťovi sa nepodarilo odoslať.');
    }
    if ($action === 'delete' && $b) {
        db()->prepare('DELETE FROM bookings WHERE id=?')->execute([$id]);
        $msg = "Záznam #$id je zmazaný.";
    }
    if ($action === 'block') {
        $f = (string)($_POST['from'] ?? ''); $t = (string)($_POST['to'] ?? '');
        if (valid_date($f) && valid_date($t) && $t > $f) {
            db()->prepare("INSERT INTO bookings (created_at,status,date_from,date_to,name,note,guests,price)
                VALUES (datetime('now'),'blocked',?,?,'Blokované',?,0,0)")->execute([$f, $t, mb_substr($extra, 0, 300)]);
            $msg = 'Termín ' . fmt_date($f) . ' – ' . fmt_date($t) . ' je zablokovaný.';
        } else $msg = 'Zadajte platný termín (odchod po príchode).';
    }
}

$labels = ['pending' => 'Čaká', 'confirmed' => 'Potvrdená', 'rejected' => 'Zamietnutá', 'blocked' => 'Blokované'];
$show = $_GET['show'] ?? 'upcoming';
$rows = $logged ? db()->query("SELECT * FROM bookings " .
    ($show === 'all' ? '' : "WHERE date_to >= date('now') AND status != 'rejected' ") .
    "ORDER BY CASE status WHEN 'pending' THEN 0 ELSE 1 END, date_from")->fetchAll() : [];
$pending = $logged ? (int)db()->query("SELECT COUNT(*) FROM bookings WHERE status='pending'")->fetchColumn() : 0;
$icalUrl = rtrim((string)cfg('site_url'), '/') . '/ical.php?key=' . urlencode((string)cfg('ical_key'));
$csrf = h($_SESSION['csrf']);
?><!DOCTYPE html>
<html lang="sk">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="robots" content="noindex">
<title>Rezervácie – Chata Bea</title>
<style>
*{box-sizing:border-box}
body{margin:0;font:15px/1.5 system-ui,sans-serif;background:#f4f1ec;color:#182425}
header{background:#0f2a2b;color:#fff;padding:14px 20px;display:flex;align-items:center;gap:16px;flex-wrap:wrap}
header b{font-size:18px;margin-right:auto}
main{max-width:1100px;margin:0 auto;padding:20px}
a{color:#b97a3f}
.card{background:#fff;border-radius:14px;padding:18px;margin-bottom:16px;box-shadow:0 4px 16px -8px rgb(0 0 0 / .2)}
.msg{background:#e7f4ea;border-left:4px solid #2e8b57;padding:12px 16px;border-radius:8px;margin-bottom:16px}
.msg.err{background:#fbeaea;border-color:#c0392b}
button,input,textarea{font:inherit}
button{min-height:40px;padding:0 16px;border-radius:10px;border:0;cursor:pointer;font-weight:600}
.ok{background:#2e8b57;color:#fff}.no{background:#eee;color:#222}.del{background:none;color:#c0392b}
.main{background:#eba340;color:#2a1a06}
input,textarea{padding:9px 11px;border:1px solid #d8d2c7;border-radius:10px;background:#fff}
textarea{width:100%;min-height:44px}
.bk{display:grid;grid-template-columns:200px 1fr auto;gap:14px 20px;align-items:start}
.bk .when b{font-size:17px;display:block}
.tag{display:inline-block;padding:2px 10px;border-radius:99px;font-size:13px;font-weight:700}
.t-pending{background:#fff1d6;color:#8a5a00}.t-confirmed{background:#dff3e6;color:#1d6b3f}
.t-rejected{background:#eee;color:#666}.t-blocked{background:#e3e9f3;color:#34507a}
.acts{display:flex;flex-direction:column;gap:6px;min-width:180px}
.acts form{display:flex;flex-direction:column;gap:6px}
.muted{color:#6b7472;font-size:14px}
.row{display:flex;gap:10px;flex-wrap:wrap;align-items:end}
.row label{display:flex;flex-direction:column;font-size:13px;font-weight:600;gap:4px}
code{background:#f1ede6;padding:4px 8px;border-radius:6px;word-break:break-all;display:inline-block}
nav a{margin-right:14px}
@media(max-width:760px){.bk{grid-template-columns:1fr}.acts{min-width:0}}
</style>
</head>
<body>
<header>
  <b>Chata Bea · rezervácie</b>
  <?php if ($logged): ?>
    <span><?= $pending ?> čaká na potvrdenie</span>
    <form method="post"><input type="hidden" name="action" value="logout"><button class="no">Odhlásiť</button></form>
  <?php endif; ?>
</header>
<main>
<?php if ($msg): ?><div class="msg<?= str_starts_with($msg, 'Nespr') || str_starts_with($msg, 'Zadajte') || str_contains($msg, 'POZOR') ? ' err' : '' ?>"><?= h($msg) ?></div><?php endif; ?>

<?php if (!$logged): ?>
  <div class="card" style="max-width:380px;margin:60px auto">
    <h2 style="margin-top:0">Prihlásenie</h2>
    <form method="post" class="row">
      <input type="hidden" name="action" value="login">
      <input type="password" name="password" placeholder="Heslo" required autofocus style="flex:1">
      <button class="main">Prihlásiť</button>
    </form>
  </div>
<?php else: ?>

  <nav style="margin-bottom:14px">
    <a href="?show=upcoming"<?= $show !== 'all' ? ' style="font-weight:700"' : '' ?>>Aktuálne</a>
    <a href="?show=all"<?= $show === 'all' ? ' style="font-weight:700"' : '' ?>>Všetky vrátane starých</a>
    <a href="../" target="_blank">Otvoriť web</a>
  </nav>

  <?php if (!$rows): ?><div class="card muted">Zatiaľ žiadne rezervácie.</div><?php endif; ?>

  <?php foreach ($rows as $r): ?>
  <div class="card bk">
    <div class="when">
      <b><?= fmt_date($r['date_from']) ?> – <?= fmt_date($r['date_to']) ?></b>
      <span class="muted"><?= nights($r['date_from'], $r['date_to']) ?> noci · #<?= (int)$r['id'] ?></span><br>
      <span class="tag t-<?= h($r['status']) ?>"><?= $labels[$r['status']] ?? h($r['status']) ?></span>
    </div>
    <div>
      <?php if ($r['status'] === 'blocked'): ?>
        <b>Blokovaný termín</b><?= $r['note'] ? '<br><span class="muted">' . h($r['note']) . '</span>' : '' ?>
      <?php else: ?>
        <b><?= h($r['name']) ?></b><?= $r['pet'] ? ' · so psíkom' : '' ?> · <b><?= (int)$r['price'] ?> €</b><br>
        <a href="mailto:<?= h($r['email']) ?>"><?= h($r['email']) ?></a> · <a href="tel:<?= h($r['phone']) ?>"><?= h($r['phone']) ?></a><br>
        <?php if ($r['note']): ?><span class="muted">„<?= nl2br(h($r['note'])) ?>“</span><br><?php endif; ?>
        <span class="muted">Prijaté <?= h((new DateTime($r['created_at'] . ' UTC'))->setTimezone(new DateTimeZone('Europe/Bratislava'))->format('j. n. Y H:i')) ?></span>
      <?php endif; ?>
    </div>
    <div class="acts">
      <?php if ($r['status'] === 'pending'): ?>
        <form method="post">
          <input type="hidden" name="csrf" value="<?= $csrf ?>"><input type="hidden" name="id" value="<?= (int)$r['id'] ?>">
          <textarea name="message" placeholder="Správa pre hosťa (napr. číslo účtu na zálohu)"></textarea>
          <button class="ok" name="action" value="confirm">Potvrdiť</button>
          <button class="no" name="action" value="reject" onclick="return confirm('Naozaj zamietnuť? Hosťovi príde e-mail.')">Zamietnuť</button>
        </form>
      <?php endif; ?>
      <form method="post" onsubmit="return confirm('Naozaj zmazať? Termín sa uvoľní a nedá sa to vrátiť.')">
        <input type="hidden" name="csrf" value="<?= $csrf ?>"><input type="hidden" name="id" value="<?= (int)$r['id'] ?>">
        <button class="del" name="action" value="delete">Zmazať</button>
      </form>
    </div>
  </div>
  <?php endforeach; ?>

  <div class="card">
    <h3 style="margin-top:0">Zablokovať termín</h3>
    <p class="muted">Napr. keď je chata obsadená cez telefón, Megaubytovanie alebo pre vlastnú potrebu.</p>
    <form method="post" class="row">
      <input type="hidden" name="csrf" value="<?= $csrf ?>"><input type="hidden" name="action" value="block">
      <label>Príchod<input type="date" name="from" required></label>
      <label>Odchod<input type="date" name="to" required></label>
      <label style="flex:1">Poznámka<input name="message" placeholder="napr. Megaubytovanie – Novák"></label>
      <button class="main">Zablokovať</button>
    </form>
  </div>

  <div class="card">
    <h3 style="margin-top:0">Prepojenie s Megaubytovanie / Booking</h3>
    <p class="muted">Tento odkaz vlož na Megaubytovaní do synchronizácie kalendára (iCal), aby sa rezervácie z webu zablokovali aj tam:</p>
    <code><?= h($icalUrl) ?></code>
    <p class="muted">Opačným smerom: odkaz na ich iCal kalendár vlož do <b>config.php</b> do <b>ical_import</b>.</p>
  </div>
<?php endif; ?>
</main>
</body>
</html>

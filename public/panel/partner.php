<?php
// Widok partnera SEO: własne logowanie, tylko zapytania ze źródła „Google (SEO)” i rozliczenie prowizji.
// Osobny plik, bez dostępu do tras panelu (index.php wymaga konta właściciela).
declare(strict_types=1);

require __DIR__ . '/lib/boot.php';
require_once __DIR__ . '/lib/leads.php';
require_once __DIR__ . '/lib/partner.php';

security_headers();
header('Cache-Control: no-store');
start_session();
partner_migrate();

const PP = '/panel/partner.php';
$a = (string)($_GET['a'] ?? '');
$post = ($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST';

function pp_page(string $title, string $body): never {
    echo '<!doctype html><html lang="pl"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><meta name="robots" content="noindex,nofollow"><title>' . e($title) . ' · Creative Vision</title>'
        . '<link rel="icon" href="/favicon.ico"><link rel="preload" href="/fonts/jost-latin.woff2" as="font" type="font/woff2" crossorigin><link rel="stylesheet" href="/fonts/fonts.css">'
        . '<style>*{box-sizing:border-box}body{margin:0;background:#F4F4F5;color:#0B0B0B;font:400 17px/1.5 Jost,system-ui,sans-serif}a{color:inherit}'
        . '.bar{height:3px;background:linear-gradient(90deg,#E9685F,#E03F3B 20%,#AC2069 40%,#88409F 60%,#3E63EF 80%,#51BAD4)}'
        . '.top{background:#0B0B0B;color:#fff;padding:16px 20px;display:flex;justify-content:space-between;align-items:center;gap:16px}.top b{font-weight:500;font-size:20px}.top button{background:none;border:0;color:#fff;font:inherit;font-size:15px;text-decoration:underline;cursor:pointer;padding:8px 0}'
        . '.w{max-width:1080px;margin:0 auto;padding:32px 20px 64px}h1{font-size:clamp(28px,5vw,40px);line-height:1.1;font-weight:500;letter-spacing:-.02em;margin:0 0 8px}h2{font-size:22px;font-weight:500;margin:36px 0 12px}p{margin:0 0 14px;color:#3F3F46}.mut{color:#52525B;font-size:15px}'
        . '.box{background:#fff;padding:28px;max-width:440px;margin:48px auto;display:grid;gap:16px}label{display:grid;gap:6px;font-size:15px;color:#3F3F46}input{font:400 17px Jost,system-ui,sans-serif;padding:14px;border:1px solid #A1A1AA;border-radius:0;background:#fff;width:100%}'
        . '.btn{font:400 17px Jost,system-ui,sans-serif;background:#0B0B0B;color:#fff;border:0;min-height:54px;cursor:pointer;padding:0 22px}.er{background:#FDECEC;color:#8A1F1B;padding:12px 14px;font-size:15px}.ok{background:#E9F7EE;color:#14532D;padding:12px 14px;font-size:15px}'
        . '.kpi{display:grid;grid-template-columns:repeat(4,1fr);gap:1px;background:#E4E4E7;margin:24px 0 8px}.kpi div{background:#fff;padding:18px}.kpi b{display:block;font-size:30px;font-weight:400;letter-spacing:-.02em}.kpi span{font-size:14px;color:#52525B}'
        . '.tw{background:#fff;overflow-x:auto}table{width:100%;border-collapse:collapse;min-width:720px}th,td{text-align:left;padding:14px 16px;border-bottom:1px solid #E4E4E7;vertical-align:top;font-size:16px}th{font-weight:500;font-size:14px;color:#52525B}'
        . '.chip{display:inline-block;padding:3px 10px;font-size:14px;background:#F4F4F5}.chip.due{background:#0B0B0B;color:#fff}.chip.wait{background:#FEF3C7}.chip.lost,.chip.low{color:#71717A}'
        . '@media (max-width:700px){.kpi{grid-template-columns:1fr 1fr}}</style></head><body><div class="bar"></div>' . $body . '</body></html>';
    exit;
}
function pp_msg(): string { $m = flash(); if (!$m) return ''; $er = $m[0] === '!'; return '<div class="' . ($er ? 'er' : 'ok') . '" role="status">' . e(ltrim($m, '!')) . '</div>'; }
function pp_partner(): ?array {
    $id = (int)($_SESSION['pid'] ?? 0); if (!$id) return null;
    if (time() - (int)($_SESSION['pseen'] ?? 0) > 43200) { unset($_SESSION['pid']); return null; }
    $s = db()->prepare('SELECT * FROM partners WHERE id = ?'); $s->execute([$id]); $p = $s->fetch();
    if (!$p || (int)$p['gen'] !== (int)($_SESSION['pgen'] ?? -1)) { unset($_SESSION['pid']); return null; }
    $_SESSION['pseen'] = time();
    return $p;
}
function pp_login(array $p): never {
    session_regenerate_id(true);
    $_SESSION['pid'] = (int)$p['id']; $_SESSION['pgen'] = (int)$p['gen']; $_SESSION['pseen'] = time();
    db()->prepare('UPDATE partners SET last_login = ? WHERE id = ?')->execute([now(), (int)$p['id']]);
    redirect(PP);
}

// ustawienie hasła z jednorazowego linku
if ($a === 'start') {
    $id = (int)($_GET['p'] ?? $_POST['p'] ?? 0); $t = (string)($_GET['t'] ?? $_POST['t'] ?? '');
    $s = db()->prepare('SELECT * FROM partners WHERE id = ?'); $s->execute([$id]); $p = $s->fetch();
    $ok = $p && $t !== '' && !empty($p['invite']) && hash_equals((string)$p['invite'], hash('sha256', $t)) && (int)$p['invite_exp'] > time();
    if (!$ok) { flash('!Link wygasł albo został już użyty. Poproś o nowy.'); redirect(PP); }
    if ($post) {
        check_csrf();
        $p1 = (string)($_POST['pass'] ?? '');
        if (mb_strlen($p1) < 10 || $p1 !== (string)($_POST['pass2'] ?? '')) { flash('!Hasło musi mieć co najmniej 10 znaków i oba pola muszą się zgadzać.'); redirect(PP . '?a=start&p=' . $id . '&t=' . $t); }
        db()->prepare('UPDATE partners SET pass = ?, invite = NULL, invite_exp = NULL WHERE id = ?')->execute([password_hash($p1, PASSWORD_DEFAULT), $id]);
        pp_login($p);
    }
    pp_page('Ustaw hasło', '<form class="box" method="post" action="' . PP . '?a=start">' . csrf_field() . '<h1>Ustaw hasło</h1><p>Konto partnera Creative Vision dla: ' . e($p['email']) . '.</p>' . pp_msg()
        . '<input type="hidden" name="p" value="' . $id . '"><input type="hidden" name="t" value="' . e($t) . '">'
        . '<label>Hasło (min. 10 znaków)<input type="password" name="pass" minlength="10" autocomplete="new-password" required></label>'
        . '<label>Powtórz hasło<input type="password" name="pass2" minlength="10" autocomplete="new-password" required></label><button class="btn">Zapisz i zaloguj</button></form>');
}

if ($a === 'logout' && $post) { check_csrf(); unset($_SESSION['pid'], $_SESSION['pgen'], $_SESSION['pseen']); session_regenerate_id(true); redirect(PP); }

$me = pp_partner();
if (!$me) {
    if ($post && $a === 'login') {
        check_csrf();
        if (too_many_attempts()) { flash('!Za dużo prób. Spróbuj za 15 minut.'); redirect(PP); }
        $s = db()->prepare('SELECT * FROM partners WHERE email = ?'); $s->execute([mb_strtolower(trim((string)($_POST['email'] ?? '')))]); $p = $s->fetch();
        if ($p && !empty($p['pass']) && password_verify((string)($_POST['pass'] ?? ''), (string)$p['pass'])) pp_login($p);
        note_attempt(); flash('!Nieprawidłowy e-mail lub hasło.'); redirect(PP);
    }
    pp_page('Logowanie partnera', '<form class="box" method="post" action="' . PP . '?a=login">' . csrf_field() . '<h1>Panel partnera</h1><p>Zapytania z Google i rozliczenie prowizji.</p>' . pp_msg()
        . '<label>E-mail<input type="email" name="email" autocomplete="username" required></label><label>Hasło<input type="password" name="pass" autocomplete="current-password" required></label>'
        . '<button class="btn">Zaloguj się</button><span class="mut">Nie masz hasła albo go nie pamiętasz? Poproś Creative Vision o nowy link.</span></form>');
}

// widok partnera
$rows = partner_rows((string)$me['since']);
$cnt = ['all' => count($rows), 'won' => 0, 'due' => 0, 'wait' => 0]; $sum = 0; $by = [];
foreach ($rows as $r) {
    if (in_array($r['st'], ['due', 'wait', 'low'], true)) $cnt['won']++;
    if ($r['st'] === 'wait') $cnt['wait']++;
    if ($r['st'] === 'due') { $cnt['due']++; $sum += $r['fee']; $m = substr((string)$r['paid'], 0, 7); $by[$m] = ($by[$m] ?? 0) + $r['fee']; }
}
krsort($by);
$tb = '';
foreach ($rows as $r) $tb .= '<tr><td>' . e(date('d.m.Y', strtotime($r['date']))) . '</td><td>' . e($r['client']) . '</td><td>' . e($r['chan']) . ($r['heard'] !== '' ? '<br><span class="mut">' . (str_starts_with($r['heard'], 'Zapisane automatycznie') ? e($r['heard']) : '„' . e($r['heard']) . '”') . '</span>' : '') . '</td><td>' . e($r['stage']) . '</td>'
    . '<td><span class="chip ' . $r['st'] . '">' . e($r['txt']) . '</span>' . ($r['st'] === 'due' ? '<br><span class="mut">' . money($r['fee'], false) . ' zł brutto · klient zapłacił ' . e(date('d.m.Y', strtotime((string)$r['paid']))) . '</span>' : '') . '</td></tr>';
$fm = '';
foreach (partner_form_msgs((string)$me['since']) as $f) $fm .= '<tr><td>' . e(date('d.m.Y H:i', strtotime($f['at']))) . '</td><td>' . e($f['who']) . ($f['site'] !== '' ? '<br><span class="mut">' . e($f['site']) . '</span>' : '') . '</td>'
    . '<td>' . ($f['kind'] !== '' ? '<b>' . e($f['kind']) . '</b><br>' : '') . ($f['msg'] !== '' ? nl2br(e($f['msg'])) : '<span class="mut">Bez treści</span>') . '</td>'
    . '<td>' . e(ucfirst($f['et'])) . '<br><span class="chip ' . ($f['seo'] ? 'due' : 'open') . '">' . e($f['as']) . '</span></td></tr>';
$mt = '';
foreach ($by as $m => $v) $mt .= '<tr><td>' . e(['styczeń', 'luty', 'marzec', 'kwiecień', 'maj', 'czerwiec', 'lipiec', 'sierpień', 'wrzesień', 'październik', 'listopad', 'grudzień'][(int)substr($m, 5, 2) - 1] . ' ' . substr($m, 0, 4)) . '</td><td>' . (int)($v / PARTNER_FEE) . '</td><td>' . money($v, false) . ' zł brutto</td></tr>';
pp_page('Panel partnera', '<div class="top"><b>creative vision · partner</b><form method="post" action="' . PP . '?a=logout">' . csrf_field() . '<button>Wyloguj (' . e($me['name']) . ')</button></form></div><main class="w">'
    . '<h1>Zapytania z Google</h1><p class="mut">Zapytania od ' . e(date('d.m.Y', strtotime((string)$me['since']))) . ', przy których klient wskazał wyszukiwarkę jako źródło. Prowizja: ' . money(PARTNER_FEE, false) . ' zł brutto za klienta, gdy pierwsza umowa ma co najmniej ' . money(PARTNER_MIN, false) . ' zł netto i klient zapłacił pierwszą fakturę.</p>'
    . '<div class="kpi"><div><b>' . $cnt['all'] . '</b><span>zapytań z Google</span></div><div><b>' . $cnt['won'] . '</b><span>zawartych umów</span></div><div><b>' . $cnt['wait'] . '</b><span>czeka na zapłatę klienta</span></div><div><b>' . money($sum, false) . ' zł</b><span>prowizji należnej łącznie (brutto)</span></div></div>'
    . ($mt !== '' ? '<h2>Prowizja według miesiąca zapłaty</h2><div class="tw"><table style="min-width:0"><tr><th>Miesiąc</th><th>Klienci</th><th>Do faktury</th></tr>' . $mt . '</table></div>' : '')
    . '<h2>Lista zapytań</h2>' . ($tb !== '' ? '<div class="tw"><table><tr><th>Data</th><th>Klient</th><th>Kanał i źródło</th><th>Etap</th><th>Rozliczenie</th></tr>' . $tb . '</table></div>' : '<p>Nie ma jeszcze zapytań z Google. Pojawią się tu, gdy tylko zostaną wpisane.</p>')
    . '<h2>Wszystkie wiadomości z formularza</h2><p class="mut">Każde zgłoszenie z formularza na stronie, także spoza Google. Źródło wejścia zapisuje strona automatycznie w chwili wysłania.</p>'
    . ($fm !== '' ? '<div class="tw"><table><tr><th>Data</th><th>Kto</th><th>Wiadomość</th><th>Źródło wejścia</th></tr>' . $fm . '</table></div>' : '<p>Nie ma jeszcze wiadomości z formularza.</p>')
    . '<p class="mut" style="margin-top:20px">Adresy e-mail, telefony i kwoty zleceń nie są tu pokazywane. Są objęte poufnością z umowy.</p></main>');

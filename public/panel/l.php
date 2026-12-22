<?php
// Publiczna strona z kodu QR (/p/{kod}): zgoda na kontakt i zgłoszenie po bezpłatną propozycję.
// Także: wypisanie z maili (?u=kod) i formularz wyceny ze strony (?a=form, POST).
declare(strict_types=1);

require __DIR__ . '/lib/boot.php';
require_once __DIR__ . '/lib/leads.php';
require_once __DIR__ . '/lib/outreach.php';
require_once __DIR__ . '/lib/partner.php';

security_headers();
header('Cache-Control: no-store');
header('X-Robots-Tag: noindex');

function lp_rate(): bool {
    $k = 'lp_rate_' . date('YmdH'); $n = (int)setting($k) + 1; set_setting($k, (string)$n); return $n <= 60;
}
function lp_page(string $title, string $body): never {
    echo '<!doctype html><html lang="pl"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><meta name="robots" content="noindex"><title>' . e($title) . ' | Creative Vision</title>'
        . '<link rel="preload" href="/fonts/jost-latin.woff2" as="font" type="font/woff2" crossorigin><link rel="stylesheet" href="/fonts/fonts.css">'
        . '<style>*{box-sizing:border-box}body{margin:0;background:#fff;color:#0B0B0B;font:400 17px/1.55 Jost,system-ui,sans-serif}a{color:inherit}.top{border-bottom:1px solid #E4E4E7;padding:18px 20px}.top a{font-size:21px;font-weight:500;text-decoration:none}'
        . '.w{max-width:640px;margin:0 auto;padding:40px 20px 64px}.k{color:#52525B;font-size:15px}h1{font-size:clamp(30px,6vw,44px);line-height:1.08;font-weight:500;letter-spacing:-.02em;margin:10px 0 16px}p{margin:0 0 14px;color:#3F3F46}'
        . 'ul{margin:6px 0 22px;padding:0;list-style:none;border-top:1px solid #E4E4E7}li{padding:12px 0 12px 26px;border-bottom:1px solid #E4E4E7;position:relative}li:before{content:"";position:absolute;left:0;top:21px;width:8px;height:8px;background:#1DB954}'
        . 'form{background:#F4F4F5;padding:24px;display:grid;gap:16px;margin-top:22px}label{display:grid;gap:6px;font-size:15px;color:#3F3F46}input[type=email],input[type=tel],input[type=text]{font:400 17px Jost,system-ui,sans-serif;padding:14px;border:1px solid #A1A1AA;border-radius:0;background:#fff;width:100%}'
        . '.ck{display:flex;gap:12px;align-items:flex-start;font-size:14px;line-height:1.45}.ck input{width:22px;height:22px;margin:0;flex:none;accent-color:#0B0B0B}button{font:400 17px Jost,system-ui,sans-serif;background:#0B0B0B;color:#fff;border:0;border-radius:0;min-height:56px;cursor:pointer}'
        . '.er{color:#B42A26;font-size:14px}.sm{font-size:13px;color:#71717A}.hp{position:absolute;left:-9999px}</style></head><body><div class="top"><a href="/">creative vision</a></div><main class="w">' . $body . '</main></body></html>';
    exit;
}

// wypisanie z maili
if (isset($_GET['u'])) {
    $l = lead_by_code((string)$_GET['u']);
    if ($l) { $c = $l['consent']; $c['revoked'] = now(); db()->prepare('UPDATE leads SET consent = ?, seq_at = NULL, updated = ? WHERE id = ?')->execute([json_encode($c, JSON_UNESCAPED_UNICODE), now(), $l['id']]); }
    lp_page('Wypisano', '<p class="k">Creative Vision</p><h1>Nie wyślemy więcej wiadomości.</h1><p>Zgoda na kontakt została wycofana. Jeśli to pomyłka, napisz na ' . e(setting('seller_email')) . '.</p>');
}

// formularz wyceny ze strony głównej i podstron (fetch, JSON)
if (($_GET['a'] ?? '') === 'form') {
    header('Content-Type: application/json; charset=utf-8');
    if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !lp_rate()) { echo '{"ok":false}'; exit; }
    $j = json_decode((string)file_get_contents('php://input'), true) ?: [];
    if (!empty($j['hp'])) { echo '{"ok":true}'; exit; }
    $em = trim((string)($j['email'] ?? '')); if (!filter_var($em, FILTER_VALIDATE_EMAIL)) { echo '{"ok":false}'; exit; }
    $kind = (string)($j['kind'] ?? '');
    $offer = ['Sklep' => 'przeglad', 'Przegląd sklepu' => 'przeglad', 'Strona' => 'start'][$kind] ?? '';
    $in = ['email' => $em, 'phone' => mb_substr(trim((string)($j['phone'] ?? '')), 0, 40), 'site' => normalize_domain((string)($j['site'] ?? '')), 'company' => '', 'name' => mb_substr(trim((string)($j['name'] ?? '')), 0, 80),
        'msg' => 'Formularz na ' . mb_substr((string)($j['page'] ?? ''), 0, 120) . ($kind ? ' · ' . $kind : '') . "\n" . mb_substr(trim((string)($j['msg'] ?? '')), 0, 3000), 'ce' => !empty($j['mk']), 'cp' => false, 'where' => 'formularz wyceny na ' . mb_substr((string)($j['page'] ?? ''), 0, 120), 'offer' => $offer];
    $ex = db()->prepare("SELECT id FROM leads WHERE lower(email) = lower(?) AND stage NOT IN ('won','work','done','paid','lost') ORDER BY id DESC LIMIT 1"); $ex->execute([$em]); $eid = (int)$ex->fetchColumn();
    $isNew = !$eid; [$ek, $et] = entry_source((string)($j['src'] ?? ''));
    $in['msg'] .= "\nŹródło wejścia: " . $et;
    if (!$in['ce'] && !$eid) { $eid = lead_save(['company' => $in['site'] ?: $em, 'name' => $in['name'], 'email' => $em, 'phone' => $in['phone'], 'website' => $in['site'], 'source' => 'formularz', 'stage' => 'new', 'notes' => $in['msg'], 'next_at' => today(), 'next_note' => 'Odpowiedz na zapytanie ze strony']); }
    elseif ($in['ce']) $eid = consent_save($eid ? lead_full($eid) : null, $in);
    partner_migrate();
    db()->prepare('INSERT INTO form_msgs (at, name, site, kind, page, msg, ek, et, lead_id) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)')->execute([now(), $in['name'], $in['site'], mb_substr($kind, 0, 40), mb_substr((string)($j['page'] ?? ''), 0, 120), mb_substr(trim((string)($j['msg'] ?? '')), 0, 3000), $ek, $et, $eid ?: null]);
    if ($eid) {
        if ($isNew) db()->prepare("UPDATE leads SET chan = 'formularz', heard = ?, source = CASE WHEN ? = 'seo' THEN 'seo' ELSE source END WHERE id = ?")->execute(['Zapisane automatycznie: ' . $et, $ek, $eid]);
        else db()->prepare("UPDATE leads SET notes = trim(coalesce(notes, '') || ?) WHERE id = ?")->execute(["\n" . date('d.m.Y') . ' ponowne zapytanie z formularza, źródło wejścia: ' . $et, $eid]); }
    if ($in['ce'] && $eid) { $l = lead_full($eid); if ($l && $l['seq'] === 0) lead_send($eid, 1); }
    if (function_exists('push_send')) push_send('Nowe zapytanie ze strony', ($in['name'] ?: $em) . ($kind ? ' · ' . $kind : ''), '/panel?a=lead&id=' . $eid, 'form-' . $eid);
    echo '{"ok":true}'; exit;
}

// strona z kodu QR
$code = (string)($_GET['k'] ?? '');
$l = $code !== '' ? lead_by_code($code) : null;
$offer = $l['offer'] ?? 'odswiez';
$dom = $l ? lead_domain($l) : '';
$err = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $em = trim((string)($_POST['email'] ?? ''));
    if (!empty($_POST['hp'])) lp_page('Dziękujemy', '<h1>Dziękujemy.</h1>');
    if (!lp_rate()) $err = 'Za dużo zgłoszeń. Spróbuj za godzinę albo napisz na ' . e(setting('seller_email')) . '.';
    elseif (!filter_var($em, FILTER_VALIDATE_EMAIL)) $err = 'Podaj poprawny adres e-mail, np. jan@firma.pl';
    elseif (empty($_POST['ce'])) $err = 'Zaznacz zgodę na e-mail, inaczej nie możemy wysłać propozycji.';
    else {
        $id = consent_save($l, ['email' => $em, 'phone' => mb_substr(trim((string)($_POST['phone'] ?? '')), 0, 40), 'site' => normalize_domain((string)($_POST['site'] ?? '')), 'company' => '', 'name' => '', 'msg' => 'Zgłoszenie ze strony z kodu QR.',
            'ce' => true, 'cp' => !empty($_POST['cp']), 'where' => 'strona /p/' . ($code ?: '-'), 'offer' => $l ? '' : 'odswiez']);
        $lf = lead_full($id);
        if ($lf && $lf['seq'] === 0) lead_send($id, 1);
        if (function_exists('push_send')) push_send($offer === 'start' ? 'Ktoś chce plan strony' : 'Ktoś chce przegląd wideo', lead_name($lf ?? []) . ' zostawił kontakt z listu. Masz 48 h.', '/panel?a=lead&id=' . $id, 'qr-' . $id);
        lp_page('Dziękujemy', '<p class="k">Zgłoszenie przyjęte</p><h1>Dziękujemy. Odezwiemy się w 48 godzin roboczych.</h1><p>Potwierdzenie wysłaliśmy na ' . e($em) . '. Jeśli nie ma go w skrzynce, sprawdź folder oferty albo spam.</p><p><a href="/realizacje">Zobacz nasze realizacje</a></p>');
    }
}
$h = ['start' => 'Bezpłatny plan strony dla Twojej firmy', 'przeglad' => 'Bezpłatny przegląd sklepu' . ($dom ? ' ' . $dom : '') . ' w 48 h', 'budzet' => 'Bezpłatny przegląd strony pod reklamy', 'odswiez' => 'Bezpłatny przegląd strony' . ($dom ? ' ' . $dom : '') . ' w 48 h'][$offer] ?? 'Bezpłatny przegląd strony w 48 h';
$what = $offer === 'start' ? ['Lista podstron dopasowana do branży.', 'Co napisać na stronie głównej, żeby klient zadzwonił.', 'Orientacyjna cena i termin.'] : ['Nagranie wideo z omówieniem na ekranie.', 'Co blokuje klientów, od najważniejszego.', 'Orientacyjna cena poprawek.'];
$body = '<p class="k">' . ($l ? e(lead_name($l)) : 'Creative Vision') . '</p><h1>' . e($h) . '</h1><p>Zostaw adres e-mail, a w 48 godzin roboczych prześlemy:</p><ul>' . implode('', array_map(fn($x) => '<li>' . e($x) . '</li>', $what)) . '</ul>'
    . '<form method="post" novalidate>' . ($err ? '<p class="er" role="alert">' . e($err) . '</p>' : '')
    . '<label>E-mail<input type="email" name="email" autocomplete="email" required value="' . e((string)($_POST['email'] ?? '')) . '"></label>'
    . '<label>Telefon (opcjonalnie)<input type="tel" name="phone" autocomplete="tel" value="' . e((string)($_POST['phone'] ?? '')) . '"></label>'
    . (!$dom && $offer !== 'start' ? '<label>Adres strony lub sklepu<input type="text" name="site" inputmode="url" placeholder="np. twojafirma.pl" value="' . e((string)($_POST['site'] ?? '')) . '"></label>' : '')
    . '<label class="ck"><input type="checkbox" name="ce" value="1"' . (!empty($_POST['ce']) ? ' checked' : '') . '><span>Zgadzam się na otrzymywanie od Creative Vision e-mailem propozycji i informacji handlowych dotyczących stron i sklepów internetowych. Zgodę mogę wycofać w każdej chwili jednym kliknięciem w mailu.</span></label>'
    . '<label class="ck"><input type="checkbox" name="cp" value="1"' . (!empty($_POST['cp']) ? ' checked' : '') . '><span>Zgadzam się też na kontakt telefoniczny w tej sprawie (opcjonalnie).</span></label>'
    . '<input class="hp" type="text" name="hp" tabindex="-1" autocomplete="off" aria-hidden="true">'
    . '<button type="submit">Wyślij zgłoszenie</button><p class="sm">Administratorem danych jest ' . e(seller()['seller_name'] ?? 'Creative Vision') . '. Dane wykorzystamy tylko do przygotowania propozycji i kontaktu w tej sprawie. Szczegóły: ' . e(setting('seller_email')) . '.</p></form>';
lp_page($h, $body);

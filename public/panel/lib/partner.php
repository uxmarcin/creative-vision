<?php
// Partner SEO: osobne konto z wglądem tylko w zapytania ze źródła „Google (SEO)” i w rozliczenie prowizji.
// Partner nie widzi maili, telefonów, kwot wycen ani faktur. Loguje się w /panel/partner.php, nie w panelu.
declare(strict_types=1);

const PARTNER_FEE = 200000;   // prowizja brutto za klienta, w groszach
const PARTNER_MIN = 490000;   // minimalna wartość pierwszej umowy netto, w groszach
const PARTNER_CHAN = ['' => 'Nie podano', 'formularz' => 'Formularz', 'mail' => 'E-mail', 'telefon' => 'Telefon'];

function partner_migrate(): void {
    static $d = false; if ($d) return; $d = true;
    leads_migrate();
    db()->exec('CREATE TABLE IF NOT EXISTS partners (id INTEGER PRIMARY KEY, name TEXT NOT NULL, email TEXT UNIQUE NOT NULL, pass TEXT, since TEXT NOT NULL, invite TEXT, invite_exp INTEGER, gen INTEGER NOT NULL DEFAULT 0, last_login TEXT, created TEXT NOT NULL)');
    $c = array_column(db()->query('PRAGMA table_info(leads)')->fetchAll(PDO::FETCH_ASSOC), 'name');
    db()->exec('CREATE TABLE IF NOT EXISTS form_msgs (id INTEGER PRIMARY KEY, at TEXT NOT NULL, name TEXT, site TEXT, kind TEXT, page TEXT, msg TEXT, ek TEXT, et TEXT, lead_id INTEGER)');
    if (!in_array('heard', $c, true)) { db()->exec('ALTER TABLE leads ADD COLUMN heard TEXT'); db()->exec('ALTER TABLE leads ADD COLUMN chan TEXT'); db()->exec('ALTER TABLE leads ADD COLUMN paid_at TEXT'); }
}

/** Data zapłaty pierwszej faktury: wpisana ręcznie w leadzie albo z faktury wystawionej z wyceny. */
function partner_paid_at(array $l): ?string {
    if (!empty($l['paid_at'])) return (string)$l['paid_at'];
    if (empty($l['quote_id'])) return null;
    $s = db()->prepare("SELECT i.paid_at FROM quotes q JOIN invoices i ON i.id = q.invoice_id WHERE q.id = ? AND i.status = 'paid'"); $s->execute([(int)$l['quote_id']]);
    $p = $s->fetchColumn();
    return $p ? substr((string)$p, 0, 10) : null;
}

/** Wiersze dla partnera: tylko pola, które wolno mu zobaczyć. */
function partner_rows(string $since): array {
    partner_migrate();
    $s = db()->prepare("SELECT * FROM leads WHERE source = 'seo' AND substr(created, 1, 10) >= ? ORDER BY created DESC"); $s->execute([$since]);
    $out = [];
    foreach ($s->fetchAll() as $l) {
        $paid = partner_paid_at($l); $val = (int)($l['value'] ?? 0);
        if ($l['stage'] === 'lost') { $st = 'lost'; $txt = 'Bez umowy'; }
        elseif (!in_array($l['stage'], LEAD_SOLD, true)) { $st = 'open'; $txt = 'W toku'; }
        elseif (!$paid) { $st = 'wait'; $txt = 'Umowa zawarta, czekamy na zapłatę klienta'; }
        elseif ($val < PARTNER_MIN) { $st = 'low'; $txt = 'Zlecenie poniżej ' . money(PARTNER_MIN, false) . ' zł netto'; }
        else { $st = 'due'; $txt = 'Prowizja należna'; }
        $out[] = ['date' => substr((string)$l['created'], 0, 10), 'client' => trim((string)$l['company']) !== '' ? (string)$l['company'] : 'Osoba prywatna',
            'chan' => PARTNER_CHAN[(string)($l['chan'] ?? '')] ?? 'Nie podano', 'heard' => (string)($l['heard'] ?? ''),
            'stage' => ['new' => 'Nowe', 'contact' => 'Rozmowa', 'offer' => 'Wycena wysłana', 'nego' => 'Rozmowa', 'won' => 'Wycena zaakceptowana', 'work' => 'Realizacja', 'done' => 'Zrealizowane', 'paid' => 'Zapłacone', 'lost' => 'Bez umowy'][$l['stage']] ?? 'Nowe',
            'st' => $st, 'txt' => $txt, 'paid' => $paid, 'fee' => $st === 'due' ? PARTNER_FEE : 0];
    }
    return $out;
}

/** Wszystkie wiadomości z formularza strony od daty startu partnera, najnowsze pierwsze. Bez e-maili i telefonów. */
function partner_form_msgs(string $since): array {
    partner_migrate();
    $s = db()->prepare('SELECT f.*, l.source AS lsrc, l.stage AS lstage FROM form_msgs f LEFT JOIN leads l ON l.id = f.lead_id WHERE substr(f.at, 1, 10) >= ? ORDER BY f.id DESC LIMIT 500'); $s->execute([$since]);
    $out = [];
    foreach ($s->fetchAll() as $f) {
        $seo = ($f['lsrc'] ?? '') === 'seo';
        $out[] = ['at' => (string)$f['at'], 'who' => trim((string)$f['name']) !== '' ? (string)$f['name'] : 'Bez imienia', 'site' => (string)$f['site'], 'kind' => (string)$f['kind'], 'page' => (string)$f['page'], 'msg' => (string)$f['msg'], 'et' => (string)$f['et'],
            'as' => $f['lead_id'] && $f['lsrc'] === null ? 'Projekt usunięty' : ($seo ? 'Liczy się jako zapytanie z Google' : 'Inne źródło: ' . (LEAD_SOURCES[(string)$f['lsrc']] ?? 'formularz')), 'seo' => $seo];
    }
    return $out;
}

/** Źródło wejścia zapisane przez stronę (sessionStorage cv-src) → [rodzaj, opis po polsku]. Rodzaje: seo, ads, ref, direct. */
function entry_source(string $src): array {
    $src = mb_substr(trim($src), 0, 400); $p = [];
    foreach (explode(' · ', $src) as $part) { $kv = explode('=', $part, 2); if (count($kv) === 2) $p[$kv[0]] = $kv[1]; }
    $first = isset($p['wejscie']) ? ', pierwsza strona ' . mb_substr($p['wejscie'], 0, 80) : '';
    $med = strtolower((string)($p['utm_medium'] ?? ''));
    if (!empty($p['gclid']) || in_array($med, ['cpc', 'ppc', 'paid', 'paidsearch', 'paid_social', 'display'], true)) return ['ads', 'płatna reklama' . (!empty($p['utm_campaign']) ? ' (kampania ' . mb_substr($p['utm_campaign'], 0, 60) . ')' : '') . $first];
    $ref = (string)($p['ref'] ?? ''); $host = strtolower((string)(parse_url($ref, PHP_URL_HOST) ?: ''));
    if (str_starts_with($ref, 'android-app://com.google.')) $host = 'google.com';
    $host = preg_replace('/^(www|m|l)\./', '', $host);
    if (!empty($p['utm_source']) && $med !== 'organic') return ['ref', 'link z oznaczeniem ' . mb_substr($p['utm_source'], 0, 40) . ($med !== '' ? ' / ' . $med : '') . $first];
    if ($host !== '' && preg_match('/(^|\.)(google\.[a-z.]+|bing\.com|duckduckgo\.com|yahoo\.com|ecosia\.org|search\.brave\.com|startpage\.com|qwant\.com|seznam\.cz|yandex\.[a-z]+)$/', $host)) return ['seo', 'wyszukiwarka ' . $host . $first];
    if ($host !== '') return ['ref', 'link ze strony ' . $host . $first];
    return ['direct', 'wejście bezpośrednie (wpisany adres, zakładka albo brak danych)' . $first];
}

// ---------- strona panelu: Ustawienia → Partner SEO ----------
function partner_settings_html(): string {
    partner_migrate();
    $h = '<section class="card pad sec" id="partner"><h2>Partner SEO</h2><span class="mut" style="font-size:14px">Osobne konto dla partnera. Widzi każdą wiadomość z formularza strony (treść i źródło wejścia, bez e-maili i telefonów) oraz zapytania ze źródłem „Google (SEO)”: datę, firmę, kanał, etap i rozliczenie prowizji. '
        . 'Nie widzi maili, telefonów, wycen ani faktur. Prowizja: ' . money(PARTNER_FEE, false) . ' zł brutto za klienta, gdy pierwsza umowa ma co najmniej ' . money(PARTNER_MIN, false) . ' zł netto i klient zapłacił.</span>';
    $link = $_SESSION['partner_link'] ?? null; unset($_SESSION['partner_link']);
    if ($link) $h .= '<div class="flash" role="status" style="margin-top:14px">Link do ustawienia hasła (działa 7 dni, jeden raz). Wyślij go partnerowi sam:<br><input class="in" readonly value="' . e($link) . '" onfocus="this.select()" style="margin-top:8px"></div>';
    foreach (db()->query('SELECT * FROM partners ORDER BY id')->fetchAll() as $p) {
        $n = count(partner_rows((string)$p['since']));
        $f = fn($a, $label, $cls = 'link', $conf = '') => '<form method="post" action="' . P . '?a=' . $a . '">' . csrf_field() . '<input type="hidden" name="id" value="' . (int)$p['id'] . '"><button class="' . $cls . '"' . ($conf ? ' data-confirm="' . e($conf) . '"' : '') . '>' . $label . '</button></form>';
        $h .= '<div class="hrow" style="justify-content:space-between;flex-wrap:wrap;border-top:1px solid var(--line,#E4E4E7);padding:14px 0;margin-top:14px"><span><b>' . e($p['name']) . '</b> · ' . e($p['email'])
            . '<br><span class="mut" style="font-size:14px">Zapytania od ' . e(date('d.m.Y', strtotime((string)$p['since']))) . ' · widzi ' . $n . ' · '
            . ($p['pass'] ? ($p['last_login'] ? 'ostatnie logowanie ' . e(date('d.m.Y H:i', strtotime((string)$p['last_login']))) : 'hasło ustawione, jeszcze się nie logował') : 'czeka na ustawienie hasła') . '</span></span>'
            . '<span class="hrow" style="gap:16px">' . $f('partner_invite', 'Nowy link do hasła') . $f('partner_delete', 'Usuń dostęp', 'link', 'Usunąć dostęp partnera ' . $p['name'] . '?') . '</span></div>';
    }
    return $h . '<form class="sec" method="post" action="' . P . '?a=partner_add">' . csrf_field()
        . '<div class="grid2"><label class="f">Imię i nazwisko partnera<input class="in" name="name" required></label><label class="f">E-mail partnera (login)<input class="in" type="email" name="email" required></label>'
        . '<label class="f">Widzi zapytania od dnia<input class="in" type="date" name="since" value="' . today() . '" required></label></div>'
        . '<button class="btn ghost">Dodaj partnera i pokaż link</button></form>'
        . '<span class="mut" style="font-size:14px">Adres logowania partnera: ' . e(CV_SITE) . '/panel/partner.php</span></section>';
}
function partner_new_invite(int $id): string {
    $t = bin2hex(random_bytes(20));
    db()->prepare('UPDATE partners SET invite = ?, invite_exp = ? WHERE id = ?')->execute([hash('sha256', $t), time() + 7 * 86400, $id]);
    return CV_SITE . '/panel/partner.php?a=start&p=' . $id . '&t=' . $t;
}
function partner_post(string $a): never {
    partner_migrate(); $id = (int)($_POST['id'] ?? 0);
    if ($a === 'partner_add') {
        $name = trim(mb_substr((string)($_POST['name'] ?? ''), 0, 120)); $email = mb_strtolower(trim((string)($_POST['email'] ?? '')));
        $since = preg_match('/^\d{4}-\d{2}-\d{2}$/', (string)($_POST['since'] ?? '')) ? (string)$_POST['since'] : today();
        if ($name === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) { flash('!Wpisz imię i poprawny e-mail partnera.'); redirect(P . '?a=settings#partner'); }
        $s = db()->prepare('SELECT id FROM partners WHERE email = ?'); $s->execute([$email]);
        if ($s->fetchColumn()) { flash('!Partner z tym adresem już istnieje.'); redirect(P . '?a=settings#partner'); }
        db()->prepare('INSERT INTO partners (name, email, since, created) VALUES (?, ?, ?, ?)')->execute([$name, $email, $since, now()]);
        $_SESSION['partner_link'] = partner_new_invite((int)db()->lastInsertId());
        flash('Partner dodany. Skopiuj link poniżej i wyślij mu go.');
    } elseif ($a === 'partner_invite' && $id) {
        db()->prepare('UPDATE partners SET gen = gen + 1 WHERE id = ?')->execute([$id]);
        $_SESSION['partner_link'] = partner_new_invite($id);
        flash('Nowy link gotowy. Dotychczasowe sesje partnera zostały wylogowane.');
    } elseif ($a === 'partner_delete' && $id) {
        db()->prepare('DELETE FROM partners WHERE id = ?')->execute([$id]);
        flash('Dostęp partnera usunięty.');
    }
    redirect(P . '?a=settings#partner');
}

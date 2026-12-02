<?php
// Pozyskiwanie klientów bez przetargów: nowe firmy z KRS, list z kodem QR, zgoda na stronie /p/{kod},
// potem automatyczne maile dopasowane do propozycji. Bez zgody nie wysyłamy maili ani nie dzwonimy (art. 398 PKE).
declare(strict_types=1);

require_once __DIR__ . '/mail.php';

const OFFERS = [
    'start'    => ['Strona dla nowej firmy', 'Plan strony w 48 h'],
    'odswiez'  => ['Nowa strona zamiast starej', 'Przegląd strony wideo w 48 h'],
    'przeglad' => ['Sklep, który traci klientów', 'Przegląd sklepu wideo w 48 h'],
    'budzet'   => ['Reklamy płacą, strona traci', 'Audyt strony pod reklamy'],
];
const PKD_FIT = [
    '47' => 30, '56' => 30, '55' => 30, '86' => 30, '96' => 25, '43' => 25, '41' => 25, '68' => 25, '69' => 20, '70' => 20, '71' => 20, '73' => 20,
    '74' => 20, '85' => 25, '93' => 25, '45' => 25, '79' => 25, '75' => 25, '95' => 20, '49' => 10, '62' => 5, '10' => 15, '11' => 15, '16' => 15,
    '25' => 15, '31' => 20, '32' => 20, '46' => 20, '77' => 15, '81' => 20, '82' => 10, '88' => 15, '90' => 15,
];

function outreach_migrate(): void {
    static $d = false; if ($d) return; $d = true; leads_migrate();
    $c = array_column(db()->query('PRAGMA table_info(leads)')->fetchAll(PDO::FETCH_ASSOC), 'name');
    foreach (['offer' => 'TEXT', 'code' => 'TEXT', 'consent' => 'TEXT', 'letter_at' => 'TEXT', 'seq' => 'INTEGER DEFAULT 0', 'seq_at' => 'TEXT', 'address' => 'TEXT', 'nip' => 'TEXT', 'krs' => 'TEXT'] as $k => $t)
        if (!in_array($k, $c, true)) db()->exec("ALTER TABLE leads ADD COLUMN $k $t");
    db()->exec('CREATE TABLE IF NOT EXISTS outreach_log (id INTEGER PRIMARY KEY, lead_id INTEGER, step INTEGER, kind TEXT, subject TEXT, ok INTEGER, at TEXT NOT NULL)');
    db()->exec('CREATE UNIQUE INDEX IF NOT EXISTS leads_code ON leads(code)');
}

function lead_code(int $id): string {
    outreach_migrate();
    $q = db()->prepare('SELECT code FROM leads WHERE id = ?'); $q->execute([$id]); $c = (string)$q->fetchColumn();
    if ($c !== '') return $c;
    $abc = 'abcdefghjkmnpqrstuvwxyz23456789';
    do { $c = ''; for ($i = 0; $i < 7; $i++) $c .= $abc[random_int(0, strlen($abc) - 1)]; $x = db()->prepare('SELECT 1 FROM leads WHERE code = ?'); $x->execute([$c]); } while ($x->fetchColumn());
    db()->prepare('UPDATE leads SET code = ? WHERE id = ?')->execute([$c, $id]);
    return $c;
}
function lead_by_code(string $c): ?array {
    outreach_migrate(); if (!preg_match('/^[a-z0-9]{5,16}$/', $c)) return null;
    $q = db()->prepare('SELECT id FROM leads WHERE code = ?'); $q->execute([$c]); $id = (int)$q->fetchColumn();
    return $id ? lead_full($id) : null;
}
function lead_full(int $id): ?array {
    outreach_migrate(); $l = lead_by_id($id); if (!$l) return null;
    $q = db()->prepare('SELECT offer, code, consent, letter_at, seq, seq_at, address, nip, krs FROM leads WHERE id = ?'); $q->execute([$id]); $x = $q->fetch() ?: [];
    foreach (['offer', 'code', 'letter_at', 'seq_at', 'address', 'nip', 'krs'] as $k) $l[$k] = (string)($x[$k] ?? '');
    $l['seq'] = (int)($x['seq'] ?? 0); $l['consent'] = json_decode((string)($x['consent'] ?? ''), true) ?: [];
    if ($l['offer'] === '' || !isset(OFFERS[$l['offer']])) $l['offer'] = offer_for($l);
    return $l;
}
/** Propozycja dopasowana do leada: nowa firma, słaba strona, sklep albo reklamy przy wolnej stronie. */
function offer_for(array $l): string {
    $a = $l['audit'] ?? [];
    if (($l['source'] ?? '') === 'krs' || (!$a && ($l['website'] ?? '') === '')) return 'start';
    if (!empty($a['ads']) && isset($a['psi']) && $a['psi'] !== null && $a['psi'] < 60) return 'budzet';
    if (!empty($a['shop'])) return 'przeglad';
    return 'odswiez';
}
function lead_domain(array $l): string { $a = $l['audit'] ?? []; return (string)($a['domain'] ?? normalize_domain((string)($l['website'] ?? ''))); }
function lead_points(array $l, int $n = 4): array { return array_slice(array_values(array_filter($l['audit']['points'] ?? [], fn($p) => !str_starts_with($p, 'Ma sklep') && !str_starts_with($p, 'Strona jest w niezłym'))), 0, $n); }
function lead_url(array $l): string { return CV_SITE . '/p/' . lead_code((int)$l['id']); }
function lead_name(array $l): string { return (string)($l['company'] ?: ($l['name'] ?: lead_domain($l))); }
function work_days(string $from, int $n): string { $t = strtotime($from); while ($n > 0) { $t = strtotime('+1 day', $t); if ((int)date('N', $t) < 6) $n--; } return date('Y-m-d 09:15:00', $t); }

/** Co zrobić teraz z leadem: [tytuł, opis, kod akcji]. Akcje: letter, wait, auto, reply, manual. */
function lead_todo(array $l): array {
    $c = $l['consent']; $name = lead_name($l);
    if (in_array($l['stage'], ['won', 'lost'], true)) return ['Zamknięty', 'Ten lead jest zamknięty.', 'none'];
    if ($l['stage'] === 'nego') return ['Klient odpisał', 'Odpowiedz osobiście i zaproponuj krótką rozmowę. Automat jest zatrzymany.', 'reply'];
    if (!empty($c['revoked'])) return ['Klient wycofał zgodę', 'Nie wysyłamy już maili. Kontakt tylko, jeśli klient sam się odezwie.', 'none'];
    if (!empty($c['email'])) {
        if ($l['seq'] >= 3) return ['Seria maili zakończona', !empty($c['phone']) ? 'Klient zgodził się na telefon: zadzwoń z propozycją krótkiej rozmowy.' : 'Trzy maile poszły bez odpowiedzi. Odłóż lead na 3 miesiące albo oznacz jako przegrany.', 'manual'];
        $first = in_array($l['offer'], ['start'], true) ? 'Przygotuj plan strony' : 'Nagraj przegląd wideo';
        return ['Maile idą same', 'Wysłano ' . $l['seq'] . ' z 3.' . ($l['seq_at'] ? ' Następny: ' . pl_date($l['seq_at']) . '.' : '') . ($l['seq'] <= 1 ? ' ' . $first . ' dla ' . $name . ' w 48 h i wyślij z kontakt@.' : ''), 'auto'];
    }
    if ($l['email'] !== '' && ($l['source'] ?? '') === 'formularz') return ['Odpisz na zapytanie', 'Klient sam napisał przez formularz. Odpowiedź poszła automatycznie, teraz zadzwoń albo wyślij wycenę.', 'manual'];
    if ($l['letter_at'] === '') {
        if (trim((string)$l['address']) === '') return ['Uzupełnij adres i wyślij list', 'Bez zgody nie wolno pisać maili ani dzwonić. Wpisz adres firmy (np. z Google albo KRS), pobierz list z kodem QR i wyślij pocztą.', 'letter'];
        return ['Wyślij list z kodem QR', 'Bez zgody nie wolno pisać maili ani dzwonić. Pobierz gotowy list, wydrukuj i wyślij. Gdy klient zeskanuje kod i zostawi e-mail, maile pójdą same.', 'letter'];
    }
    $d = (int)floor((time() - strtotime($l['letter_at'])) / 86400);
    return ['Czekamy na zgłoszenie z listu', 'List wysłany ' . pl_date($l['letter_at']) . ' (' . $d . ' dni temu). Gdy klient wejdzie na stronę z kodu i zostawi e-mail, dostaniesz powiadomienie.' . ($d >= 21 ? ' Minęły 3 tygodnie: możesz wysłać list przypominający albo zamknąć lead.' : ''), 'wait'];
}

// ---------- list PDF z kodem QR ----------
function letter_html(array $l): string {
    require_once __DIR__ . '/ksef.php';
    $s = seller(); $o = $l['offer']; $dom = lead_domain($l); $name = lead_name($l); $pts = lead_points($l); $url = lead_url($l);
    $a = $l['audit'] ?? [];
    switch ($o) {
        case 'start':
            $h = 'Gratulujemy założenia firmy.';
            $p = ['Zanim klient zadzwoni albo kupi, sprawdza firmę w internecie. Dlatego proponujemy prostą stronę na start: jasno pokazuje, czym się Państwo zajmują, i prowadzi do telefonu albo formularza.',
                'Projekt strony oglądają Państwo na telefonie, zanim zapłacą za wdrożenie. Teksty piszemy my. Stronę Start oddajemy do 2 tygodni od akceptacji projektu.'];
            $box = [['Strona Start', 'od 4 900 zł netto', 'do 10 podstron, teksty w cenie'], ['Sklep Start', 'od 9 900 zł netto', 'do 2 000 produktów, BLIK i InPost']];
            $qr = 'Zeskanuj kod i zostaw adres e-mail. W 48 godzin roboczych prześlemy bezpłatny plan strony dla Państwa branży: listę podstron i to, co powinno się na nich znaleźć.';
            break;
        case 'przeglad':
            $h = 'Sprawdziliśmy sklep ' . $dom . '.';
            $p = ['Przejrzeliśmy sklep tak, jak robi to klient na telefonie. Kilka rzeczy może sprawiać, że część osób rezygnuje przed zakupem:'];
            $box = [['Przegląd sklepu wideo', '0 zł', 'nagranie z omówieniem w 48 h'], ['Audyt UX sklepu', 'od 2 990 zł netto', 'pełny raport, kwota odliczana od projektu']];
            $qr = 'Zeskanuj kod i zostaw adres e-mail. W 48 godzin roboczych nagramy bezpłatne wideo: pokażemy na ekranie sklepu, co blokuje zakupy i co poprawić najpierw.';
            break;
        case 'budzet':
            $h = 'Płacą Państwo za reklamy, a strona ' . $dom . ' ładuje się wolno.';
            $p = ['Na stronie działa tag reklam' . (isset($a['psi']) && $a['psi'] !== null ? ', a test Google PageSpeed na telefonie daje ' . (int)$a['psi'] . '/100' : '') . '. Każda osoba, która nie doczeka się strony, to kliknięcie zapłacone bez efektu. Co zauważyliśmy:'];
            $box = [['Przegląd strony wideo', '0 zł', 'nagranie z omówieniem w 48 h'], ['Audyt UX pod reklamy', 'od 1 990 zł netto', 'strona; sklep od 2 990 zł netto']];
            $qr = 'Zeskanuj kod i zostaw adres e-mail. W 48 godzin roboczych nagramy bezpłatne wideo: co poprawić, żeby reklamy przynosiły więcej zapytań.';
            break;
        default:
            $h = 'Sprawdziliśmy stronę ' . ($dom ?: $name) . '.';
            $p = ['Przejrzeliśmy stronę tak, jak robi to klient na telefonie. Kilka rzeczy może sprawiać, że część osób wychodzi, zanim zadzwoni:'];
            $box = [['Przegląd strony wideo', '0 zł', 'nagranie z omówieniem w 48 h'], ['Nowa strona', 'od 4 900 zł netto', 'projekt przed kodem, teksty w cenie']];
            $qr = 'Zeskanuj kod i zostaw adres e-mail. W 48 godzin roboczych nagramy bezpłatne wideo z omówieniem strony i listą poprawek od najważniejszej.';
    }
    $li = ''; if ($o !== 'start') foreach ($pts as $x) $li .= '<li>' . e($x) . '</li>';
    $bx = ''; foreach ($box as $b) $bx .= '<td><div class="bl">' . e($b[0]) . '</div><div class="bp">' . e($b[1]) . '</div><div class="bd">' . e($b[2]) . '</div></td>';
    $addr = nl2br(e(trim($name . "\n" . (string)$l['address'])));
    $src = ($l['source'] ?? '') === 'krs' ? 'Krajowy Rejestr Sądowy' : 'publicznie dostępna strona internetowa firmy';
    $css = '@font-face{font-family:"Jost";font-weight:400;src:url("' . CV_ROOT . '/fonts/Jost-400.ttf") format("truetype")}@font-face{font-family:"Jost";font-weight:500;src:url("' . CV_ROOT . '/fonts/Jost-500.ttf") format("truetype")}'
        . '@page{margin:46px 56px 40px 56px}body{font-family:Jost,"DejaVu Sans",sans-serif;font-size:11pt;line-height:1.5;color:#0B0B0B}'
        . '.top{width:100%}.top td{vertical-align:top}.logo{font-size:20pt;font-weight:500;letter-spacing:-0.3px}.mut{color:#52525B}.to{margin:34px 0 0 0;font-size:11pt}'
        . 'h1{font-size:22pt;font-weight:500;line-height:1.15;margin:40px 0 14px 0;letter-spacing:-0.3px}p{margin:0 0 10px 0}ul{margin:4px 0 12px 18px;padding:0}li{margin:0 0 5px 0}'
        . '.box{width:100%;border-collapse:collapse;margin:16px 0 18px 0}.box td{width:50%;background:#F4F4F5;padding:12px 14px;vertical-align:top;border:4px solid #fff}.bl{font-size:9.5pt;color:#52525B}.bp{font-size:15pt;font-weight:500;margin:2px 0}.bd{font-size:9.5pt;color:#52525B}'
        . '.qr{width:100%;border-collapse:collapse;margin-top:6px}.qr td{vertical-align:middle}.qr img{width:118px;height:118px}.qt{padding-left:18px}.qh{font-size:13pt;font-weight:500;margin-bottom:4px}.url{font-size:12pt;font-weight:500;margin-top:6px}'
        . '.sign{margin-top:18px}.rodo{margin-top:22px;font-size:7.5pt;line-height:1.35;color:#71717A;border-top:1px solid #E4E4E7;padding-top:8px}';
    return '<!doctype html><html lang="pl"><head><meta charset="utf-8"><style>' . $css . '</style></head><body>'
        . '<table class="top"><tr><td><div class="logo">creative vision</div><div class="mut">Strony i sklepy internetowe · Rzeszów</div></td><td style="text-align:right" class="mut">Rzeszów, ' . e(pl_date(today())) . '</td></tr></table>'
        . '<div class="to">' . $addr . '</div>'
        . '<h1>' . e($h) . '</h1>' . implode('', array_map(fn($x) => '<p>' . e($x) . '</p>', $p)) . ($li ? '<ul>' . $li . '</ul>' : '')
        . '<table class="box"><tr>' . $bx . '</tr></table>'
        . '<table class="qr"><tr><td style="width:118px"><img src="' . qr_png_datauri($url, 6) . '" alt=""></td><td class="qt"><div class="qh">' . e(OFFERS[$o][1]) . ' za darmo</div><div>' . e($qr) . '</div><div class="url">' . e(preg_replace('#^https?://#', '', $url)) . '</div></td></tr></table>'
        . '<div class="sign">Pozdrawiamy,<br>zespół Creative Vision · ' . e(setting('seller_phone')) . ' · ' . e(setting('seller_email')) . ' · creative-vision.pl</div>'
        . '<div class="rodo">Administratorem danych jest ' . e($s['seller_name'] ?? 'Creative Vision') . ', ' . e(trim(($s['seller_addr1'] ?? '') . ', ' . ($s['seller_addr2'] ?? ''), ', ')) . '. Dane firmy (nazwa i adres) pochodzą z następującego źródła: ' . e($src) . '. Przetwarzamy je w celu jednorazowego przedstawienia oferty naszych usług na podstawie prawnie uzasadnionego interesu (art. 6 ust. 1 lit. f RODO), przez czas potrzebny do tego celu, nie dłużej niż 6 miesięcy. Przysługuje Państwu prawo sprzeciwu, dostępu do danych, ich sprostowania, usunięcia i ograniczenia przetwarzania oraz skargi do Prezesa UODO. Wystarczy napisać na ' . e(setting('seller_email')) . '. Nie wyślemy maila ani nie zadzwonimy bez Państwa zgody.</div>'
        . '</body></html>';
}
function letter_pdf(array $l): string { require_once __DIR__ . '/pdf.php'; return render_pdf(letter_html($l)); }

// ---------- maile po zgodzie ----------
function lm_layout(string $pre, string $rows, string $unsub): string {
    $phone = setting('seller_phone'); $mail = setting('seller_email');
    return '<!doctype html><html lang="pl"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><meta name="color-scheme" content="light"><title>Creative Vision</title>'
        . '<style>body{margin:0;padding:0;background:#F4F4F5}@media (max-width:620px){.w{width:100%!important}.p{padding-left:22px!important;padding-right:22px!important}.h{font-size:30px!important;line-height:36px!important}.c2 td{display:block!important;width:auto!important}}</style></head>'
        . '<body style="margin:0;padding:0;background:#F4F4F5"><div style="display:none;max-height:0;overflow:hidden;opacity:0">' . e($pre) . '</div>'
        . '<table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" bgcolor="#F4F4F5"><tr><td align="center" style="padding:28px 12px">'
        . '<table role="presentation" class="w" width="640" cellpadding="0" cellspacing="0" border="0" bgcolor="#FFFFFF" style="width:640px;max-width:640px;background:#FFFFFF">'
        . '<tr><td class="p" style="padding:36px 48px 0 48px"><a href="' . CV_SITE . '"><img src="' . CV_SITE . '/img/mail/logo-black.png" width="190" alt="creative vision" style="display:block;width:190px;height:auto;border:0"></a></td></tr>'
        . $rows
        . '<tr><td class="p" style="padding:40px 48px 36px 48px;' . MF . 'font-size:13px;line-height:21px;color:#71717A;border-top:1px solid #E4E4E7">'
        . 'Creative Vision · strony i sklepy internetowe · <a href="tel:+48' . e(preg_replace('/\D/', '', $phone)) . '" style="color:#0B0B0B;text-decoration:none">' . e($phone) . '</a> · <a href="mailto:' . e($mail) . '" style="color:#0B0B0B">' . e($mail) . '</a><br>'
        . 'Piszemy, bo zgodzili się Państwo na kontakt na stronie creative-vision.pl. <a href="' . e($unsub) . '" style="color:#71717A">Nie chcę więcej wiadomości</a>.</td></tr>'
        . '</table></td></tr></table></body></html>';
}
function lm_h(string $kick, string $h): string { return '<tr><td class="p" style="padding:40px 48px 0 48px;' . MF . 'font-size:15px;line-height:22px;color:#52525B">' . e($kick) . '</td></tr><tr><td class="p h" style="padding:10px 48px 0 48px;' . MF . 'font-size:36px;line-height:42px;font-weight:500;letter-spacing:-0.4px;color:#0B0B0B">' . e($h) . '</td></tr>'; }
function lm_p(string $html, int $top = 20): string { return '<tr><td class="p" style="padding:' . $top . 'px 48px 0 48px;' . MF . 'font-size:17px;line-height:28px;color:#27272A">' . $html . '</td></tr>'; }
function lm_list(string $title, array $items, bool $num = true): string {
    if (!$items) return ''; $h = ''; $i = 0;
    foreach ($items as $x) { $i++; $h .= '<tr><td valign="top" width="34" style="width:34px;padding:12px 0;border-top:1px solid #E4E4E7;' . MF . 'font-size:16px;line-height:24px;font-weight:500;color:#0B0B0B">' . ($num ? $i : '&#10003;') . '</td><td style="padding:12px 0;border-top:1px solid #E4E4E7;' . MF . 'font-size:16px;line-height:24px;color:#27272A">' . e($x) . '</td></tr>'; }
    return '<tr><td class="p" style="padding:30px 48px 0 48px;' . MF . 'font-size:16px;line-height:22px;font-weight:500;color:#0B0B0B">' . e($title) . '</td></tr><tr><td class="p" style="padding:10px 48px 0 48px"><table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" style="border-bottom:1px solid #E4E4E7">' . $h . '</table></td></tr>';
}
function lm_cards(array $cards): string {
    $td = ''; foreach ($cards as $c) $td .= '<td valign="top" width="' . (int)floor(100 / count($cards)) . '%" style="padding:4px"><table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" bgcolor="' . (!empty($c[3]) ? '#0B0B0B' : '#F4F4F5') . '"><tr><td style="padding:18px;' . MF . 'color:' . (!empty($c[3]) ? '#FFFFFF' : '#0B0B0B') . '"><div style="font-size:14px;line-height:20px;opacity:.75">' . e($c[0]) . '</div><div style="font-size:22px;line-height:28px;font-weight:500;margin:4px 0">' . e($c[1]) . '</div><div style="font-size:13px;line-height:19px;opacity:.75">' . e($c[2]) . '</div></td></tr></table></td>';
    return '<tr><td class="p" style="padding:28px 44px 0 44px"><table role="presentation" class="c2" width="100%" cellpadding="0" cellspacing="0" border="0"><tr>' . $td . '</tr></table></td></tr>';
}
function lm_btn(string $href, string $label, string $note = ''): string {
    return '<tr><td class="p" style="padding:32px 48px 0 48px"><table role="presentation" cellpadding="0" cellspacing="0" border="0"><tr><td bgcolor="#0B0B0B"><a href="' . e($href) . '" style="display:inline-block;padding:17px 30px;' . MF . 'font-size:16px;line-height:20px;color:#FFFFFF;text-decoration:none">' . e($label) . '</a></td></tr></table>'
        . ($note !== '' ? '<div style="' . MF . 'font-size:14px;line-height:22px;color:#52525B;padding-top:12px">' . $note . '</div>' : '') . '</td></tr>';
}

/** Mail z serii dla leada: krok 1, 2 albo 3. Zwraca [temat, html, tekst]. */
function lead_mail(array $l, int $step): array {
    $o = $l['offer']; $dom = lead_domain($l); $name = lead_name($l); $pts = lead_points($l); $phone = setting('seller_phone');
    $unsub = CV_SITE . '/panel/l.php?u=' . lead_code((int)$l['id']);
    $call = 'Wolisz porozmawiać? Zadzwoń: <a href="tel:+48' . e(preg_replace('/\D/', '', $phone)) . '" style="color:#0B0B0B">' . e($phone) . '</a>, pon. do pt., 9:00 do 18:00.';
    $quote = CV_SITE . '/#wycena';
    $pkgS = [['Strona Start', 'od 4 900 zł', 'do 10 podstron, teksty w cenie'], ['Strona Rozwój', 'od 7 900 zł', 'do 20 podstron', true], ['Strona Pro', 'od 11 900 zł', 'do 50 podstron']];
    $pkgK = [['Sklep Start', 'od 9 900 zł', 'do 2 000 produktów, 2 tygodnie'], ['Sklep Rozwój', 'od 16 900 zł', 'do 5 000 produktów, 1 integracja', true], ['Sklep Pro', 'od 22 900 zł', 'migracja, do 3 integracji']];
    $gg = ['BLIK był schowany, a raty zaznaczone domyślnie.', 'Przy cenie z VAT stał napis „Łącznie Netto”.', 'Koszyk na telefonie nie pokazywał produktów.'];
    $isShop = in_array($o, ['przeglad'], true) || !empty($l['audit']['shop']);
    if ($step === 1) {
        if ($o === 'start') {
            $subj = 'Plan strony dla ' . $name . ' w 48 h';
            $rows = lm_h('Dziękujemy za zgłoszenie', 'Plan Państwa strony prześlemy w 48 godzin.')
                . lm_p('Przygotujemy listę podstron i to, co powinno się na nich znaleźć, żeby klient od razu wiedział, czym się Państwo zajmują, i zadzwonił. Plan jest bezpłatny i do niczego nie zobowiązuje.')
                . lm_list('Jak pracujemy', ['Krótka rozmowa o firmie i klientach.', 'Projekt strony, który klikają Państwo na telefonie.', 'Akceptacja projektu i stała cena.', 'Wdrożenie: strona Start do 2 tygodni od akceptacji.'])
                . lm_cards($pkgS) . lm_p('Ceny netto. Teksty i integracje w cenie, 12 miesięcy gwarancji.', 14) . lm_btn($quote, 'Wyceń projekt', $call);
        } else {
            $what = $o === 'przeglad' ? 'sklepu' : 'strony';
            $subj = 'Przegląd ' . $what . ' ' . $dom . ' w 48 h';
            $rows = lm_h('Dziękujemy za zgłoszenie', 'Wideo z przeglądem ' . $what . ' ' . $dom . ' nagramy w 48 godzin.')
                . lm_p('Na nagraniu pokażemy na ekranie, co przeszkadza klientom i co warto poprawić najpierw. To jest bezpłatne i do niczego nie zobowiązuje.')
                . lm_list('Na start sprawdziliśmy automatycznie', $pts)
                . ($o === 'budzet' ? lm_cards([['Przegląd wideo', '0 zł', 'w 48 h'], ['Audyt UX strony', 'od 1 990 zł', 'kwota odliczana od projektu', true], ['Audyt UX sklepu', 'od 2 990 zł', 'raport w 5 dni roboczych']]) : lm_cards($isShop ? $pkgK : $pkgS))
                . lm_p('Ceny netto, stała cena po ustaleniu zakresu.', 14) . lm_btn($quote, 'Wyceń projekt', $call);
        }
    } elseif ($step === 2) {
        $subj = $o === 'start' ? 'Tak wyglądają nasze strony dla małych firm' : 'Co zwykle znajdujemy w ' . ($isShop ? 'sklepach' : 'stronach') . ' podobnych do ' . $dom;
        $rows = lm_h('Przykład z naszej pracy', $o === 'start' ? 'Strona, z której klienci dzwonią.' : 'GoldenGun: 52 rzeczy, które blokowały zakupy.')
            . ($o === 'start' ? lm_p('Przykłady stron, które zrobiliśmy dla firm z Rzeszowa: <a href="' . CV_SITE . '/realizacje/bzimny" style="color:#0B0B0B">bzimny.com</a> i <a href="' . CV_SITE . '/realizacje/jctp-academy" style="color:#0B0B0B">JCTP Academy</a>. Każdą najpierw klient przeklikał w projekcie, potem zbudowaliśmy ją według tego projektu.')
                : lm_p('W sklepie z biżuterią GoldenGun zaczęliśmy od audytu. Trzy z siedmiu krytycznych ustaleń:') . lm_list('', $gg))
            . lm_p('Za wdrożenie płacą Państwo dopiero po akceptacji projektu. Cena po ustaleniu zakresu jest stała.') . lm_btn(CV_SITE . '/realizacje', 'Zobacz realizacje', $call);
    } else {
        $subj = 'Ostatnia wiadomość od Creative Vision';
        $rows = lm_h('Nie będziemy więcej pisać', 'Jeśli temat wróci, wystarczy odpisać.')
            . lm_p('To nasza ostatnia wiadomość w tej sprawie. Jeśli ' . ($o === 'start' ? 'strona' : 'poprawki') . ' będą aktualne za kilka miesięcy, wystarczy odpisać na tego maila albo zadzwonić. Wycenę z harmonogramem wysyłamy po krótkiej rozmowie.')
            . lm_cards($isShop ? $pkgK : $pkgS) . lm_btn($quote, 'Wyceń projekt', $call);
    }
    $html = lm_layout($subj, $rows, $unsub);
    return [$subj, $html, html_to_text($html)];
}

function lead_send(int $id, int $step): bool {
    $l = lead_full($id); if (!$l || $l['email'] === '' || !filter_var($l['email'], FILTER_VALIDATE_EMAIL)) return false;
    [$subj, $html, $text] = lead_mail($l, $step);
    require_once __DIR__ . '/imap.php'; $cur = mail_acc(); mail_acc('k'); if (!inbox_enabled()) mail_acc('f');
    $ok = send_mail([$l['email']], $subj, $html, $text, [], false, ['List-Unsubscribe' => '<' . CV_SITE . '/panel/l.php?u=' . lead_code($id) . '>']);
    mail_acc($cur);
    db()->prepare('INSERT INTO outreach_log (lead_id, step, kind, subject, ok, at) VALUES (?, ?, ?, ?, ?, ?)')->execute([$id, $step, $l['offer'], $subj, $ok ? 1 : 0, now()]);
    if ($ok) {
        $next = $step === 1 ? work_days(today(), 3) : ($step === 2 ? work_days(today(), 4) : null);
        db()->prepare("UPDATE leads SET seq = ?, seq_at = ?, stage = CASE WHEN stage = 'new' THEN 'contact' ELSE stage END, updated = ? WHERE id = ?")->execute([$step, $next, now(), $id]);
        $l = lead_full($id); [$t, $d] = lead_todo($l);
        db()->prepare('UPDATE leads SET next_at = ?, next_note = ? WHERE id = ?')->execute([$step === 1 ? date('Y-m-d', strtotime(work_days(today(), 2))) : ($next ? substr($next, 0, 10) : date('Y-m-d', strtotime('+7 days'))), $step === 1 ? ($l['offer'] === 'start' ? 'Wyślij plan strony (obiecane w 48 h)' : 'Nagraj i wyślij przegląd wideo (obiecane w 48 h)') : $t, $id]);
    }
    return $ok;
}

/** Z crona: kolejne maile z serii, gdy minął termin, klient nie odpisał i nie wycofał zgody. */
function run_outreach(): int {
    outreach_migrate(); $n = 0;
    $rows = db()->query("SELECT id FROM leads WHERE seq BETWEEN 1 AND 2 AND seq_at IS NOT NULL AND seq_at <= datetime('now', 'localtime') AND stage IN ('new','contact','offer') AND email != '' ORDER BY seq_at LIMIT 10")->fetchAll(PDO::FETCH_COLUMN);
    foreach ($rows as $id) { $l = lead_full((int)$id); if (!$l || empty($l['consent']['email']) || !empty($l['consent']['revoked'])) { db()->prepare('UPDATE leads SET seq_at = NULL WHERE id = ?')->execute([$id]); continue; } if (lead_send((int)$id, $l['seq'] + 1)) $n++; }
    return $n;
}

// ---------- nowe firmy z KRS ----------
function krs_get(string $url): array { $r = http_get($url, 20, ['Accept: application/json']); return [$r['code'], json_decode((string)$r['body'], true)]; }
function krs_pkd_score(array $pkd): int { $d = substr(preg_replace('/\D/', '', (string)($pkd['kodDzial'] ?? '')), 0, 2); return PKD_FIT[$d] ?? 0; }
/** Raz dziennie biuletyn KRS z wczoraj, potem po trochę odpisów przy każdym uruchomieniu crona. */
function run_krs(): int {
    outreach_migrate(); if (setting('krs_on') === '0') return 0;
    $q = json_decode(setting('krs_q') ?: '[]', true) ?: [];
    $day = date('Y-m-d', strtotime('-1 day'));
    if (setting('krs_day') !== $day) {
        [$code, $list] = krs_get('https://api-krs.ms.gov.pl/api/Krs/Biuletyn/' . $day . '?godzinaOd=00&godzinaDo=23');
        if ($code === 200 && is_array($list)) {
            $nums = array_values(array_unique(array_map('intval', $list))); rsort($nums);
            $max = (int)setting('krs_max'); if ($max === 0) $max = ($nums[0] ?? 0) - 400;
            $new = array_values(array_filter($nums, fn($n) => $n > $max));
            $q = array_values(array_unique(array_merge($q, $new))); if ($nums) set_setting('krs_max', (string)max($max, $nums[0]));
            set_setting('krs_day', $day);
        }
    }
    if (!$q) { set_setting('krs_q', '[]'); return 0; }
    $woj = array_filter(array_map('trim', explode(',', mb_strtoupper(setting('krs_woj') ?: 'PODKARPACKIE'))));
    $t0 = time(); $added = 0; $min = (int)(setting('krs_min') ?: 40);
    while ($q && time() - $t0 < 40) {
        $n = array_shift($q);
        [$code, $j] = krs_get('https://api-krs.ms.gov.pl/api/krs/OdpisAktualny/' . str_pad((string)$n, 10, '0', STR_PAD_LEFT) . '?rejestr=P&format=json');
        if ($code !== 200 || empty($j['odpis'])) continue;
        $h = $j['odpis']['naglowekA'] ?? []; $d1 = $j['odpis']['dane']['dzial1'] ?? [];
        $reg = DateTime::createFromFormat('d.m.Y', (string)($h['dataRejestracjiWKRS'] ?? ''));
        if (!$reg || $reg->getTimestamp() < strtotime('-30 days')) continue;
        $sie = $d1['siedzibaIAdres']['siedziba'] ?? []; if ($woj && !in_array(mb_strtoupper((string)($sie['wojewodztwo'] ?? '')), $woj, true)) continue;
        $form = (string)($d1['danePodmiotu']['formaPrawna'] ?? '');
        $pkd = $j['odpis']['dane']['dzial3']['przedmiotDzialalnosci']['przedmiotPrzewazajacejDzialalnosci'][0] ?? [];
        $score = 30 + krs_pkd_score($pkd) + (str_contains($form, 'KOMANDYTOWA') || str_contains($form, 'AKCYJNA') ? 15 : 0) + (str_contains(mb_strtoupper((string)($sie['miejscowosc'] ?? '')), 'RZESZÓW') ? 10 : 0);
        if ($score < $min) continue;
        $krs = (string)($h['numerKRS'] ?? str_pad((string)$n, 10, '0', STR_PAD_LEFT));
        $ex = db()->prepare('SELECT 1 FROM leads WHERE krs = ?'); $ex->execute([$krs]); if ($ex->fetchColumn()) continue;
        $ad = $d1['siedzibaIAdres']['adres'] ?? [];
        $addr = trim(trim(($ad['ulica'] ?? '') . ' ' . ($ad['nrDomu'] ?? '') . (!empty($ad['nrLokalu']) ? '/' . $ad['nrLokalu'] : '')) . "\n" . ($ad['kodPocztowy'] ?? '') . ' ' . ($ad['miejscowosc'] ?? ''));
        $name = mb_convert_case(mb_strtolower((string)($d1['danePodmiotu']['nazwa'] ?? '')), MB_CASE_TITLE);
        $name = preg_replace(['/Spółka Z Ograniczoną Odpowiedzialnością/u', '/Spółka Komandytowa/u', '/Spółka Jawna/u', '/Spółka Akcyjna/u'], ['sp. z o.o.', 'sp.k.', 'sp.j.', 'S.A.'], $name);
        $lid = lead_save(['company' => $name, 'name' => '', 'source' => 'krs', 'stage' => 'new', 'score' => min(100, $score), 'next_at' => today(), 'next_note' => 'Wyślij list z kodem QR (nowa firma)',
            'notes' => 'Nowa firma w KRS (' . $reg->format('d.m.Y') . '). ' . $form . '. Działalność: ' . mb_strtolower((string)($pkd['opis'] ?? '')) . '.', 'src' => ['krs' => $krs]]);
        db()->prepare('UPDATE leads SET krs = ?, nip = ?, address = ?, offer = ? WHERE id = ?')->execute([$krs, (string)($d1['danePodmiotu']['identyfikatory']['nip'] ?? ''), $addr, 'start', $lid]);
        $added++;
    }
    set_setting('krs_q', json_encode(array_slice($q, 0, 2000)));
    if ($added && function_exists('push_send')) push_send($added === 1 ? 'Nowa firma do listu' : $added . ' nowe firmy do listu', 'Z KRS, ' . implode(', ', array_map(fn($w) => mb_convert_case(mb_strtolower($w), MB_CASE_TITLE), $woj)) . '. Pobierz listy w zakładce Leady.', '/panel?a=leads', 'krs');
    return $added;
}

// ---------- publiczny formularz zgody (l.php) ----------
/** Zapis zgody z formularza: zwraca id leada. */
function consent_save(?array $l, array $in): int {
    outreach_migrate();
    $c = ['email' => $in['ce'] ? now() : null, 'phone' => $in['cp'] ? now() : null, 'ip' => (string)($_SERVER['REMOTE_ADDR'] ?? ''), 'where' => $in['where'],
        'text' => 'Zgoda na informacje handlowe e-mailem' . ($in['cp'] ? ' i telefonicznie' : '') . ' od Creative Vision (art. 398 PKE).'];
    $f = ['email' => $in['email']] + ($in['phone'] !== '' ? ['phone' => $in['phone']] : []) + ($in['site'] !== '' ? ['website' => $in['site']] : []);
    if ($l) { $id = (int)$l['id']; lead_save($f, $id); }
    else $id = lead_save($f + ['company' => $in['company'] ?: ($in['site'] ?: $in['email']), 'name' => $in['name'], 'source' => 'formularz', 'stage' => 'new', 'notes' => $in['msg'], 'next_at' => today(), 'next_note' => 'Nowe zgłoszenie ze strony']);
    $old = $l['consent'] ?? [];
    db()->prepare('UPDATE leads SET consent = ? WHERE id = ?')->execute([json_encode(array_filter($c + $old, fn($v) => $v !== null), JSON_UNESCAPED_UNICODE), $id]);
    if ($in['offer'] !== '' && isset(OFFERS[$in['offer']])) db()->prepare('UPDATE leads SET offer = ? WHERE id = ?')->execute([$in['offer'], $id]);
    return $id;
}

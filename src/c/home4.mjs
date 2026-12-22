// Strona główna v4 (grudzień 2026): układ po audycie 8 krytyków.
// Kolejność: hero z ceną, 3 fakty, „Z czym przychodzisz”, GoldenGun, 4 kroki, realizacje, FAQ, formularz wyceny.
import { jsx as l, jsxs as c, Fragment as o } from 'react/jsx-runtime';
import { useState as s, useRef, useEffect } from 'react';

const MAKE = 'https://hook.eu1.make.com/ldtbd2r7xxo9uj5tlrbuqc34zvd3mio3';
const FSUB = 'https://formsubmit.co/ajax/kontakt@creative-vision.pl';
const MAIL = 'kontakt@creative-vision.pl';
const TEL = 'tel:+48534154230', TELT = '534 154 230';
const ARR = l('svg', { width: 20, height: 20, viewBox: '0 0 24 24', fill: 'none', stroke: 'currentColor', strokeWidth: 1.5, strokeLinecap: 'round', strokeLinejoin: 'round', 'aria-hidden': 'true', children: l('path', { d: 'M5 12h14M13 6l6 6-6 6' }) });

export const H4_FAQ = [
  ['Ile kosztuje strona internetowa, a ile sklep?', 'Strona firmowa kosztuje od 4 900 zł netto, sklep internetowy od 9 900 zł netto. Strony mają pakiety do 10, 20 i 50 podstron, sklepy pakiety Start, Rozwój i Pro (od 9 900 do 22 900 zł netto). Teksty piszemy my. Odpisujemy tego samego dnia roboczego, a stałą wycenę z harmonogramem wysyłamy po krótkiej rozmowie.'],
  ['Czy cena może wzrosnąć w trakcie projektu?', 'Po ustaleniu zakresu cena jest stała. Zmienia się tylko wtedy, gdy Ty zdecydujesz się rozszerzyć zakres.'],
  ['Kiedy zobaczę, jak będzie wyglądać moja strona lub sklep?', 'Zanim powstanie kod. Najpierw projektujemy układ i wygląd na komputer i telefon. Komentujesz projekt i akceptujesz każdy etap, a wdrożenie zaczynamy po Twojej akceptacji.'],
  ['Na jakiej platformie zbudujecie mój sklep?', 'Na PrestaShop. Mamy status PrestaShop Expert i na tej platformie wdrażamy sklepy. Jeśli z rozmowy wyjdzie, że lepiej pasuje Ci platforma abonamentowa, na przykład Shopify albo Shoper, powiemy to przed wyceną.'],
  ['Co dzieje się po publikacji?', 'Przez 12 miesięcy w ramach gwarancji naprawiamy błędy we wdrożonej stronie lub sklepie. Jeśli chcesz, zajmujemy się też aktualizacjami, kopiami zapasowymi i rozwojem w ramach opieki od 540 zł netto miesięcznie.'],
  ['Czy pracujecie z firmami spoza Rzeszowa?', 'Tak, z całej Polski. Rozmawiamy przez telefon albo wideo, a projekt oglądasz i komentujesz w przeglądarce.'],
];

const OFFER = [
  ['Potrzebuję sklepu', 'Sklep na PrestaShop z BLIK-iem i InPostem, gotowy do 2 tygodni od akceptacji projektu.', 'od 9 900 zł netto', '/uslugi/sklepy-internetowe'],
  ['Potrzebuję strony firmowej', 'Strona, po której klient dzwoni albo pisze. Stała cena i termin przed startem.', 'od 4 900 zł netto', '/uslugi/strony-firmowe'],
  ['Mam sklep, który słabo sprzedaje', 'Bezpłatny przegląd: w 48 h nagrywamy wideo o tym, co blokuje zakupy. Pełny audyt od 2 990 zł netto, odliczany od projektu.', 'przegląd za 0 zł', '/uslugi/audyt-ux'],
  ['Opieka po starcie', 'Aktualizacje sprawdzamy najpierw na kopii sklepu. Kopie zapasowe i rozwój, kiedy go potrzebujesz.', 'od 540 zł netto / mies.', '/uslugi/opieka'],
];

const STEPS = [
  ['Rozmowa', 'Przez telefon albo wideo. Pytamy o cel, budżet i termin.'],
  ['Prototyp do przeklikania', 'Projekt otwierasz na swoim telefonie i klikasz jak gotowy sklep.'],
  ['Akceptacja i stała cena', 'Zmieniamy, aż zaakceptujesz. Wtedy dostajesz stałą cenę i harmonogram.'],
  ['Wdrożenie i 12 miesięcy gwarancji', 'Budujemy według projektu, testujemy na telefonach i zostajemy po starcie.'],
];

const CASES = [
  ['GoldenGun', 'Sklep z biżuterią · PrestaShop 9', '/img/gg7-hero.webp', '/img/gg6-mobile-hero.webp', '/realizacje/goldengun', 'Audyt UX i nowy sklep'],
  ['bzimny.com', 'Strona firmowa · Rzeszów', '/img/bzimny-hero.webp', '/img/bzimny-mobile-hero.webp', '/realizacje/bzimny', 'Pakiety z płatnością online'],
  ['JCTP Academy', 'Strona szkoleniowa · Rzeszów', '/img/jctp-hero.webp', '/img/jctp-mobile-terminy.webp', '/realizacje/jctp-academy', 'Zapisy z zaliczką online'],
];

const KINDS = ['Sklep', 'Strona', 'Przegląd sklepu', 'Inne'];
const KMAP = { Sklep: 'Sklep internetowy', Strona: 'Strona firmowa', 'Przegląd sklepu': 'Bezpłatny przegląd sklepu', Inne: 'Inne' };

function Form() {
  const [st, setSt] = s('idle');
  const fref = useRef(null);
  useEffect(() => { try { const q = new URLSearchParams(location.search).get('usluga'); const m = { sklep: 'Sklep', strona: 'Strona', audyt: 'Przegląd sklepu', przeglad: 'Przegląd sklepu' }; const f = fref.current; if (m[q] && f) { const r = f.querySelector('input[name=u][value="' + m[q] + '"]'); if (r) r.checked = true; } } catch {} }, []);
  const [er, setEr] = s({});
  const field = (k) => (er[k] ? { 'aria-invalid': 'true', 'aria-describedby': 'h4e-' + k } : {});
  const msg = (k) => (er[k] ? l('span', { className: 'h4-er', id: 'h4e-' + k, children: er[k] }) : null);
  const onSubmit = async (ev) => {
    ev.preventDefault();
    const f = ev.currentTarget, d = new FormData(f);
    if (d.get('_honey')) return;
    const e = {};
    if (!String(d.get('n') || '').trim()) e.n = 'Podaj imię.';
    const em = String(d.get('e') || '').trim();
    if (!/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(em)) e.e = 'Podaj poprawny adres e-mail, np. jan@firma.pl';
    if (!d.get('c')) e.c = 'Zaznacz zgodę, żebyśmy mogli odpisać.';
    setEr(e);
    const first = ['n', 'e', 'c'].find((k) => e[k]);
    if (first) { f.elements[first] && f.elements[first].focus(); return; }
    setSt('sending');
    const kind = KMAP[d.get('u')] || 'Inne';
    const url = String(d.get('w') || '').trim();
    const text = (url ? 'Adres strony: ' + url + '\n' : '') + String(d.get('m') || '').trim();
    const src = (() => { try { return sessionStorage.getItem('cv-src') || 'bezpośrednio'; } catch { return ''; } })();
    const escv = (v) => JSON.stringify(String(v ?? '').trim().replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;').replace(/"/g, '&quot;').replace(/'/g, '&#39;')).slice(1, -1);
    const data = { imie: d.get('n'), email: em, telefon: d.get('t') || '–', usluga: kind, wiadomosc: text || '–', strona: location.host + location.pathname, zrodlo_ruchu: src, data: new Date().toLocaleString('pl-PL', { dateStyle: 'short', timeStyle: 'short' }) };
    const body = { typ: 'ocena', admin: true, zrodlo: 'creative-vision.pl' };
    for (const k in data) body[k] = escv(data[k]);
    try { fetch('/panel/l.php?a=form', { method: 'POST', headers: { 'Content-Type': 'application/json' }, body: JSON.stringify({ email: em, name: d.get('n'), phone: d.get('t'), site: url, kind: d.get('u') || '', msg: String(d.get('m') || ''), mk: !!d.get('mk'), page: location.pathname, src, hp: d.get('_honey') || '' }), keepalive: true }); } catch {}
    const done = () => {
      try { window.cvLead && window.cvLead({ email: em, phone: d.get('t') }); } catch {}
      try { window.gtag && window.gtag('event', 'generate_lead', { form_name: 'home_wycena', usluga: kind }); } catch {}
      setSt('ok'); f.reset();
    };
    try {
      const r = await fetch(MAKE, { method: 'POST', headers: { 'Content-Type': 'application/json' }, body: JSON.stringify(body) });
      if (r.ok) { done(); return; }
    } catch {}
    try {
      const r = await fetch(FSUB, { method: 'POST', headers: { 'Content-Type': 'application/json', Accept: 'application/json' }, body: JSON.stringify({ 'Imię': d.get('n'), 'E-mail': em, Telefon: d.get('t'), 'Usługa': kind, 'Wiadomość': text, Strona: location.href, 'Źródło': src, _subject: 'Nowe zapytanie ze strony: ' + kind, _replyto: em, _template: 'table', _captcha: 'false' }) });
      const j = await r.json().catch(() => ({}));
      if (!r.ok || j.success === 'false' || j.success === false) throw Error('fail');
      done();
    } catch { setSt('err'); }
  };
  if (st === 'ok') return l('div', { className: 'h4-form h4-ok', role: 'status', children: c(o, { children: [l('h3', { children: 'Dziękujemy, zapytanie dotarło.' }), l('p', { children: 'Odpiszemy tego samego dnia roboczego. Potem krótka rozmowa i stała wycena z harmonogramem.' })] }) });
  return c('form', {
    className: 'h4-form', noValidate: true, onSubmit, ref: fref,
    onFocus: () => { try { if (!window.__h4fs) { window.__h4fs = 1; window.gtag && window.gtag('event', 'form_start', { form_name: 'home_wycena' }); } } catch {} },
    children: [
      c('fieldset', { className: 'h4-kinds', children: [l('legend', { children: 'Czego potrzebujesz?' }), ...KINDS.map((k) => c('label', { children: [l('input', { type: 'radio', name: 'u', value: k }), l('span', { children: k })] }, k))] }),
      c('div', { className: 'h4-row', children: [
        c('label', { children: [l('span', { children: 'Imię' }), l('input', { name: 'n', autoComplete: 'given-name', ...field('n') }), msg('n')] }),
        c('label', { children: [l('span', { children: 'E-mail' }), l('input', { name: 'e', type: 'email', autoComplete: 'email', inputMode: 'email', ...field('e') }), msg('e')] }),
      ] }),
      c('div', { className: 'h4-row', children: [
        c('label', { children: [l('span', { children: 'Telefon (opcjonalnie)' }), l('input', { name: 't', type: 'tel', autoComplete: 'tel', inputMode: 'tel' })] }),
        c('label', { children: [l('span', { children: 'Adres obecnej strony (opcjonalnie)' }), l('input', { name: 'w', type: 'text', inputMode: 'url', placeholder: 'np. twojsklep.pl', autoComplete: 'url' })] }),
      ] }),
      c('label', { children: [l('span', { children: 'Wiadomość (opcjonalnie)' }), l('textarea', { name: 'm', rows: 4, placeholder: 'Co chcesz zbudować albo poprawić? Termin i budżet, jeśli wiesz.' })] }),
      c('label', { className: 'h4-ck', children: [l('input', { type: 'checkbox', name: 'c', ...field('c') }), l('span', { children: 'Zgadzam się na kontakt w sprawie mojego zapytania.' })] }), msg('c'),
      c('label', { className: 'h4-ck', children: [l('input', { type: 'checkbox', name: 'mk' }), l('span', { children: 'Chcę też dostawać e-mailem propozycje i informacje o ofercie Creative Vision (opcjonalnie, mogę zrezygnować w każdej chwili).' })] }),
      l('input', { type: 'text', name: '_honey', tabIndex: -1, autoComplete: 'off', 'aria-hidden': 'true', className: 'h4-hp' }),
      l('button', { className: 'h4-btn h4-full', type: 'submit', disabled: st === 'sending', children: st === 'sending' ? 'Wysyłanie…' : 'Wyślij zapytanie' }),
      st === 'err' ? c('p', { role: 'alert', className: 'h4-er', children: ['Nie udało się wysłać. Napisz bezpośrednio: ', l('a', { href: 'mailto:' + MAIL, children: MAIL })] }) : null,
      l('p', { className: 'h4-note', children: 'Dane z formularza wykorzystamy tylko do odpowiedzi na zapytanie.' }),
    ],
  });
}

const CL = ['GoldenGun', 'bzimny.com', 'JCTP Academy', 'Tekma', '4Clubbers', 'Bud-Mad', 'Sztuka Wykończeń'];
const PH = (src, alt, extra = {}) => l('div', { className: 'k-phone', children: l('img', { src, alt, width: 1170, height: 2532, ...extra }) });
const IX = (n, t) => c('p', { className: 'h4-ix', children: [l('b', { children: n }), t] });
const H2 = (a, b2) => c('h2', { className: 'h4-h2', children: [a, ' ', l('span', { className: 'mu', children: b2 })] });

export function Home4({ base = '' }) {
  const b = base;
  useEffect(() => {
    try {
      if (matchMedia('(prefers-reduced-motion: reduce)').matches || !('IntersectionObserver' in window)) return;
      const els = document.querySelectorAll('.h4 :is(.h4-ix,.h4-h2,.h4-rows li,.h4-facts-g>div,.h4-st li,.h4-cg li,.h4-gg-ph>*)');
      els.forEach((e, i) => { const r = e.getBoundingClientRect(); if (r.top < innerHeight) return; e.classList.add('k-rv'); e.style.transitionDelay = (i % 4) * 70 + 'ms'; });
      const io = new IntersectionObserver((en) => en.forEach((x) => { if (x.isIntersecting) { x.target.classList.add('is-in'); io.unobserve(x.target); } }), { rootMargin: '0px 0px -8% 0px' });
      els.forEach((e) => e.classList.contains('k-rv') && io.observe(e));
    } catch {}
  }, []);
  return c(o, { children: [
    c('section', { className: 'h4 h4-hero', children: c('div', { className: 'h4-w h4-hero-g', children: [
      c('div', { className: 'h4-hero-t', children: [
        c('p', { className: 'h4-av', children: [l('i', {}), 'Odpisujemy tego samego dnia roboczego'] }),
        l('p', { className: 'h4-eb', children: 'Sklepy na PrestaShop i strony firmowe · Rzeszów' }),
        l('h1', { children: 'Strona i sklep, które zobaczysz, zanim zapłacisz za kod.' }),
        l('p', { className: 'h4-lead', children: 'Strony firmowe od 4 900 zł netto, sklepy na PrestaShop od 9 900 zł netto. Projekt klikasz na telefonie, a za wdrożenie płacisz dopiero po jego akceptacji.' }),
        c('div', { className: 'h4-cta', children: [c('a', { className: 'h4-btn', href: '#wycena', children: ['Wyceń projekt', ARR] }), l('a', { className: 'h4-link', href: b + '/realizacje/goldengun', children: 'Zobacz sklep GoldenGun' })] }),
        l('ul', { className: 'h4-proof', children: [['5,0', 'ocena w Google'], ['13', 'lat projektowania'], ['52', 'ustalenia w audycie GoldenGun']].map(([n, t]) => c('li', { children: [l('b', { children: n }), l('span', { children: t })] }, t)) }),
      ] }),
      c('figure', { className: 'h4-hero-ph', children: [
        c('div', { className: 'h4-phones', children: [PH('/img/gg6-mobile-hero.webp', 'Sklep GoldenGun na telefonie: strona główna', { fetchPriority: 'high' }), PH('/img/gg6-mobile-produkt.webp', 'Sklep GoldenGun na telefonie: karta produktu'), PH('/img/gg6-m-koszyk.webp', 'Sklep GoldenGun na telefonie: koszyk')] }),
        l('figcaption', { children: 'Projekt sklepu GoldenGun na telefonie. Swój projekt przeklikasz tak samo, zanim zapłacisz za kod.' }),
      ] }),
    ] }) }),
    l('div', { className: 'h4-mq', 'aria-label': 'Nasi klienci', children: l('div', { className: 'h4-w', children: CL.map((n) => l('span', { children: n }, n)) }) }),
    l('section', { className: 'h4 h4-facts', 'aria-label': 'Jak rozliczamy projekt', children: l('div', { className: 'h4-w h4-facts-g', children: [
      ['0 zł', 'Za wdrożenie płacisz po akceptacji projektu', 'Najpierw przeklikujesz prototyp na swoim telefonie. Dopiero potem budujemy.'],
      ['1 cena', 'Stała cena po ustaleniu zakresu', 'Cenę i harmonogram dostajesz na piśmie. Bez dopłat w trakcie.'],
      ['12 mies.', 'Gwarancji po starcie', 'Błędy po starcie poprawiamy bez dodatkowych kosztów.'],
    ].map(([n, h, p]) => c('div', { children: [l('b', { className: 'h4-big', children: n }), l('h2', { children: h }), l('p', { children: p })] }, h)) }) }),
    l('section', { className: 'h4 h4-offer', children: c('div', { className: 'h4-w', children: [
      IX('01', 'Oferta'), H2('Z czym przychodzisz?', 'Cena od razu, bez ukrytych kosztów.'),
      l('ul', { className: 'h4-rows', children: OFFER.map(([h, p, pr, href], i) => l('li', { children: c('a', { href: b + href, children: [l('span', { className: 'n', children: '0' + (i + 1) }), c('span', { className: 't', children: [l('b', { children: h }), l('span', { children: p })] }), l('span', { className: 'pr', children: pr }), ARR] }) }, h)) }),
      l('p', { className: 'h4-mut', children: 'Jeśli lepszy dla Ciebie będzie Shopify albo Shoper, powiemy to przed wyceną.' }),
    ] }) }),
    l('section', { className: 'h4 h4-gg', children: c('div', { className: 'h4-w h4-gg-g', children: [
      c('div', { className: 'h4-gg-t', children: [
        IX('02', 'Realizacja · sklep z biżuterią · PrestaShop 9'),
        l('b', { className: 'h4-big h4-gg-n', 'aria-hidden': 'true', children: '52' }),
        l('h2', { className: 'h4-h2', children: 'GoldenGun: 52 rzeczy, które blokowały zakupy' }),
        l('p', { className: 'h4-lead', children: 'Tak wygląda nasz audyt. Trzy z 7 krytycznych ustaleń:' }),
        l('ol', { className: 'h4-find', children: ['BLIK był schowany, a raty zaznaczone domyślnie.', 'Przy cenie z VAT stał napis „Łącznie Netto”.', 'Koszyk na telefonie nie pokazywał produktów.'].map((t) => l('li', { children: t }, t)) }),
        l('dl', { className: 'h4-dl', children: c(o, { children: [l('dt', { children: 'Zakres' }), l('dd', { children: 'Audyt UX, projekt, wdrożenie, migracja z WooCommerce' }), l('dt', { children: 'Platforma' }), l('dd', { children: 'PrestaShop 9, BLIK, InPost' })] }) }),
        l('a', { className: 'h4-link', href: b + '/realizacje/goldengun', children: 'Zobacz całą realizację' }),
      ] }),
      c('div', { className: 'h4-gg-ph', children: [
        PH('/img/gg6-mobile-produkt.webp', 'GoldenGun na telefonie: produkt', { loading: 'lazy' }),
        PH('/img/gg6-m-koszyk.webp', 'GoldenGun na telefonie: koszyk', { loading: 'lazy' }),
        PH('/img/gg6-m-potwierdzenie.webp', 'GoldenGun na telefonie: potwierdzenie zamówienia', { loading: 'lazy' }),
      ] }),
    ] }) }),
    l('section', { className: 'h4 h4-steps', children: c('div', { className: 'h4-w', children: [
      IX('03', 'Proces'), H2('Najpierw klikasz,', 'potem płacisz.'),
      l('ol', { className: 'h4-st', children: STEPS.map(([h, p], i) => c('li', { children: [l('span', { className: 'n', children: '0' + (i + 1) }), l('h3', { children: h }), l('p', { children: p })] }, h)) }),
    ] }) }),
    l('section', { className: 'h4 h4-cases', children: c('div', { className: 'h4-w', children: [
      IX('04', 'Realizacje'),
      c('div', { className: 'h4-head', children: [H2('Nasze realizacje.', 'Prawdziwe ekrany, nie wizualizacje.'), l('a', { className: 'h4-link', href: b + '/realizacje', children: 'Wszystkie realizacje' })] }),
      l('ul', { className: 'h4-cg', children: CASES.map(([h, p, img, mob, href, tag]) => l('li', { children: c('a', { href: b + href, children: [
        c('div', { className: 'k-stage', children: [l('span', { className: 'k-tag', children: tag }), l('div', { className: 'k-browser', children: l('img', { src: img, alt: 'Strona ' + h + ' na komputerze', loading: 'lazy' }) }), PH(mob, 'Strona ' + h + ' na telefonie', { loading: 'lazy' })] }),
        l('b', { children: h }), l('span', { children: p })] }) }, h)) }),
    ] }) }),
    l('section', { className: 'h4 h4-faq', children: c('div', { className: 'h4-w h4-faq-g', children: [
      c('div', { children: [IX('05', 'Pytania'), l('h2', { className: 'h4-h2', children: 'Pytania przed decyzją' }), c('p', { className: 'h4-mut', children: ['Nie ma tu odpowiedzi? Zadzwoń: ', l('a', { href: TEL, children: TELT })] })] }),
      l('div', { className: 'h4-qa', children: H4_FAQ.map(([q, a]) => c('details', { children: [l('summary', { children: q }), l('p', { children: a })] }, q)) }),
    ] }) }),
    l(H4Quote, {}),
  ] });
}

export function H4Quote({ h, title } = {}) {
  return l('section', { className: 'h4 h4-quote', id: 'wycena', children: c('div', { className: 'h4-w h4-quote-g', children: [
      c('div', { className: 'h4-quote-t', children: [
        l(h === 1 ? 'h1' : 'h2', { className: 'h4-h2', children: title || 'Odpiszemy tego samego dnia roboczego' }),
        l('p', { children: 'Co dalej:' }),
        l('ol', { className: 'h4-next', children: ['Odpisujemy tego samego dnia roboczego.', 'Krótka rozmowa o celu i budżecie.', 'Stała wycena z harmonogramem.'].map((t) => l('li', { children: t }, t)) }),
        c('p', { className: 'h4-ct', children: [l('a', { href: TEL, children: TELT }), l('br', {}), l('a', { href: 'mailto:' + MAIL, children: MAIL }), l('br', {}), 'pon. do pt., 9:00 do 18:00', l('br', {}), 'Rozmawiamy przez telefon lub wideo.'] }),
      ] }),
      l(Form, {}),
    ] }) });
}

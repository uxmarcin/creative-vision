# Creative Vision · system wizualny (od 2.12.2026, wzorowany na tekma.app)

## Fonty
- Tekst: **Inter** 400/500/600, 16/1.5. Pliki w `public/fonts/inter/` (licencja OFL w katalogu).
- Nagłówki i liczby: **Inter Display** 600.
  - H1 `clamp(36px,5vw,60px)`, interlinia 1.06, odstęp liter -0.03em;
  - H2 `clamp(30px,3.4vw,44px)`, interlinia 1.1, odstęp liter -0.025em;
  - H3 20–24 px, odstęp liter -0.015em.

## Kolory
| Token | Wartość | Rola |
|---|---|---|
| ink | #0f0f12 | tekst, czarne CTA, sekcja formularza |
| sub | #5f5f6b | tekst akapitów |
| muted | #8b8b96 | etykiety, podpisy |
| faint | #b4b4bc | druga linia nagłówka, nazwy klientów |
| line | #e4e4e9 | ramki pól, linie |
| bg-2 | #f6f6f7 | tło sekcji i kart |
| bg-3 | #ececef | hover kart |
| ok | #16a34a / soft #e6f4ee | dostępność, potwierdzenia |

Mesh w hero: plamy niebieska, fioletowa, zielona i różowa, blur 64 px, krycie 0.55, maska do dołu.

## Kształt
- Zaokrąglenia:
  - przyciski i pola 10 px;
  - ramka przeglądarki 16 px;
  - karty cennika 20 px;
  - karty i sceny 24 px;
  - telefon 30 px;
  - plakietki 999 px.
- Cienie:
  - karta `0 1px 3px rgba(15,15,25,.05)`;
  - pływające zrzuty `0 30px 80px -20px rgba(15,15,25,.14), 0 2px 6px rgba(15,15,25,.06)`.

## Komponenty
- **CTA:** czarny przycisk, wysokość 48 px, padding 0 22 px, waga 500. Na hover unosi się o 1 px i dostaje cień.
- **Przycisk drugorzędny:** biały z ramką w kolorze line.
- **Nagłówek strony:** szklany (białe tło 72% + blur), wysokość 64 px. Linki 14 px, waga 500, z podkreśleniem rosnącym od lewej.
- **Karty:** biała karta na szarej sekcji albo szara karta na białej sekcji. Padding 28 px, ikona w kwadracie 44 px (radius 12) nad tytułem.
- **Polecany pakiet:** czarna karta z gradientową ramką (niebieski do zielonego).
- **Plakietka dostępności:** zielone tło soft z pulsującą kropką.
- **Ekrany:** prawdziwe zrzuty w ramce przeglądarki lub telefonu, nigdy rendery 3D.

## Zasady
- Ikony Lucide maks. 20 px. Ikona nigdy nie dotyka linii ani krawędzi karty (min. 20 px).
- Odstępy:
  - sekcje 96 px na desktopie, 56–72 px na telefonie;
  - karty 28 px;
  - przerwa między kartami 12 px.
- Teksty przycisków normalną literą.
- Kod: warstwa „SYSTEM TEKMA” na końcu `src/base.css`.

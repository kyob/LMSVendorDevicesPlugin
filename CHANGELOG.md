# Changelog

## [1.1.4] - 2026-11-26

### Zmieniono
- Krótsza nazwa w menu: „Producenci (OUI)”.

### Naprawiono
- Brakujące polskie tłumaczenia (lista OUI do wymiany, formularz, odznaki).

## [1.1.3] - 2026-11-25

### Naprawiono
- Wiersze i nagłówek tabeli DataTables: białe tło, zebra i szare ramki zamiast beżu i czarnej linii LMS.

## [1.1.2] - 2026-11-25

### Naprawiono
- Pasek DataTables (`.top`/`.bottom`): szare tło i ramka alfa-calm zamiast beżu i czarnej ramki LMS.

## [1.1.1] - 2026-11-25

### Naprawiono
- Widoki w kontenerze `lms-ui-box` (białe tło, tytuł) zamiast luźnych bloków wystających poza stronę.
- Podwójna strzałka w linku „Powrót do listy OUI”.
- Neutralne linki i pasek DataTables (beż motywu LMS zastąpiony szarością alfa-calm).

## [1.1.0] - 2026-11-25

### Zmieniono
- Interfejs w stylu „alfa-calm”: białe karty z ramką, tabele bez pastelowych teł, kolor stanu tylko na krawędzi, odznaki, przyciski secondary/primary.
- Style w `templates/vendordevices.css` (prefiks `vd-`, tokeny `--alfa-*`) zamiast stylów inline.

## [1.0.0] - 2026-11-25

### Dodano
- Widok producentów według OUI (zbiorczy i szczegółowy).
- Lista OUI „do wymiany” w tabeli `vendordevices_replace_oui` oraz ostrzeżenie w karcie noda.
- Token CSRF w formularzach POST.
- Nagłówki licencji GPL w plikach PHP.

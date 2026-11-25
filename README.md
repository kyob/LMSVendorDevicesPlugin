# LMSVendorDevicesPlugin

Plugin LMS-PLUS. Pokazuje urządzenia (nody) pogrupowane według producenta, ustalonego z prefiksu OUI adresu MAC.

Menu: **Komputery (nodes) → Vendor Devices (OUI)** (`?m=vendordevices`). Uprawnienie: `VENDORDEVICES_full_access`.

## Funkcje

- Widok zbiorczy: producenci, liczba urządzeń, rozwijana lista prefiksów OUI.
- Widok szczegółów OUI (`?m=vendordevices&oui=AABBCC`): klient, node, MAC, IP, ostatnia aktywność.
- Lista OUI „do wymiany”, zarządzana w interfejsie (tabela `vendordevices_replace_oui`).
- Ostrzeżenie w karcie noda, gdy jego OUI jest na liście „do wymiany”.
- Formularze POST chronione tokenem CSRF.

## Wymagania

- LMS-PLUS z PHP 8.1 lub nowszym.
- PostgreSQL.
- Plik `lib/ethercodes.txt` w LMS (nazwy producentów). Wtyczka go nie zawiera.

## Instalacja

1. Skopiuj katalog do `plugins/LMSVendorDevicesPlugin` w LMS.
2. Utwórz tabelę (jednorazowo):
   ```
   psql -U <user> -d <lms_db> -f plugins/LMSVendorDevicesPlugin/install.sql
   ```
3. Włącz wtyczkę w LMS: **Konfiguracja → Wtyczki**.
4. Nadaj uprawnienie `VENDORDEVICES_full_access` wybranym rolom.

## Konfiguracja

Opcjonalnie lista OUI „do wymiany” z `lms.ini` (tylko do odczytu w interfejsie):

```
[vendordevices]
replace_oui = AABBCC, 112233
```

Wpisy dodane w interfejsie trafiają do tabeli i można je usuwać z poziomu strony.

## Licencja

GNU GPL v2. Zobacz plik `LICENSE`.

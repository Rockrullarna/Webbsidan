# Agentinstruktioner for RR-Webbsidan

## Miljo

- Projektet utforts pa Windows. Anvand alltid Windows-sokvagar med bakatvag (`C:\GitHub\RR-Webbsidan`) i kommandon och svar.
- Anvand PowerShell for lokala kontroller och skript.
- Anvand Podman eller Docker/Desktop via projektets containermiljo nar PHP eller PHP-testverktyg saknas lokalt.
- Las `README.md` och `dev-scripts/ReadMe.md` innan du startar, bygger eller validerar projektet.
- Installera inte paket lokalt om uppgiften kan valideras i projektets container.

## Projektstruktur

- Websitekoden ligger under `src/`.
- Personer och deras uppdrag hanteras i `src/foreningen/organisation/personer/personer.json`.
- Organisationssidorna kan lasa uppdragen fran den gemensamma katalogen. Andra inte personer i flera separata manuella listor nar katalogen kan anvandas.
- Kom ihag att lagen om svenska tecken (`å`, `ä`, `ö`) och bildsokvagar.
- Tränarsidans sektionsankare ska vara direkta dansstilsnamn, exempelvis `#fox`, inte kommittéankare som `#fox-kommitte`.

## Personer och roller

- Ett uppdrag definieras i `availableAssignments` med en stabil `id`.
- Personen anges en gang i `people` och refererar uppdraget med uppdragets `id` i sin `assignments`-lista.
- Kontrollera att uppdrags-id finns i `availableAssignments` och att namn, kategori, sektion och roll stammer.
- Uppdatera `meta.senastUppdaterad` nar person- eller rollkatalogen andras.

## Bygg och validering

- Starta lokalt via:
  ```powershell
  .\dev-scripts\start.ps1
  ```
- Stoppa via:
  ```powershell
  .\dev-scripts\stop.ps1
  ```
- Visa status och loggar via:
  ```powershell
  .\dev-scripts\status.ps1
  .\dev-scripts\logs.ps1
  ```
- Starta eller kor PHP-kommandon via Podman nar PHP saknas lokalt:
  ```powershell
  podman compose up --build
  podman run --rm -v C:\GitHub\RR-Webbsidan:/workspace php:8.2-cli php -l /workspace/src/foreningen/organisation/tranare/index.php
  ```
- Validera JSON med Node.js eller i containern nar Node.js saknas lokalt:
  ```powershell
  node -e "JSON.parse(require('fs').readFileSync('src/foreningen/organisation/personer/personer.json','utf8')); console.log('JSON OK')"
  ```
- Gor ett riktat test eller PHP-syntaxkontroll for den pa verkande sidan. Undvik att anta att en JSON- eller visuell andring fungerar utan validering.
- Efter andringar kontrollera `git diff` och rapportera bara de filer som faktiskt andrades.

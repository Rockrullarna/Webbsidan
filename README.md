# Rockrullarna / Webbsidan
Kod-biblioteket [GitHub.com/Rockrullarna/Webbsidan](https://github.com/Rockrullarna/Webbsidan) för vår webbsida v14.x

## Vart finns källkoden?
Källkoden finns under [mappen src (SouRce Code, eller källkod på svenska)](https://github.com/Rockrullarna/Webbsidan/tree/main/src)

## Hur ser webbsidan ut?
Webbsidan finns uppladdad på vår domän: [rockrullarna.se](https://rockrullarna.se/)

## Utvecklingsmiljö

### Starta med GitHub Codespaces
Den enklaste vägen att komma igång med utveckling:

1. Öppna repot på GitHub
2. Klicka på **Code** > **Codespaces** > **Create codespace on main**
3. Vänta tills miljön är klar
4. Kör kommandot i terminalen:
   ```bash
   php -S 0.0.0.0:8080 -t src
   ```
5. Öppna webbsidan via **Ports**-fliken (port 8080) eller klicka på popup-notifikationen

### Starta med Docker eller Podman Desktop (lokalt)

**Alternativ 1: Docker Compose (rekommenderas)**
```bash
docker compose up
```
eller med Podman (kräver Podman 4.0+):
```bash
podman compose up
```

**Alternativ 2: Endast Docker**
```bash
docker build -t rockrullarna-web .
docker run -p 8080:8080 -v $(pwd)/src:/var/www/html rockrullarna-web
```
eller med Podman:
```bash
podman build -t rockrullarna-web .
podman run -p 8080:8080 -v src:/var/www/html rockrullarna-web
```

Öppna sedan webbläsaren på: [http://localhost:8080](http://localhost:8080)

### Lokal utveckling utan container
Om du har PHP installerat lokalt kan du köra:
```bash
cd src
php -S localhost:8080
```

### Instagram-flode pa sociala-media
Sidan [src/sociala-media/index.php](src/sociala-media/index.php) visar Instagram-flodet, medan [src/sociala-media/data.php](src/sociala-media/data.php) ar ett separat API som i forsta hand hamtar de fyra senaste inlaggen via Instagram Graph API och annars provar den aldre profil-endpointen som fallback innan cache visas.

For att aktivera stabilast mojliga flode, satt miljo-variabeln `RR_INSTAGRAM_ACCESS_TOKEN` innan du startar PHP-servern eller containern. Tokenen ska vara en giltig access token for kontot som publicerar inlaggen.

API:t skriver cachefilen i `src/sociala-media/cache/instagram-rockrullarna.json` nar det anropas. `index.php` visar den cachade JSON-datan och uppdaterar den via API:t.

Exempel i PowerShell:
```powershell
$env:RR_INSTAGRAM_ACCESS_TOKEN = "din-token-har"
php -S localhost:8080 -t src
```

Exempel med Docker Compose:
```powershell
$env:RR_INSTAGRAM_ACCESS_TOKEN = "din-token-har"
docker compose up
```

## Aktivitetskalender
Aktivitetskalendern använder en backend-proxy som hämtar både `schedule` och `api/public/events` från dans.se, slår ihop källorna och cachar resultatet lokalt.

Mer detaljer finns i [src/aktivitetskalender/README.md](src/aktivitetskalender/README.md).

Bra att känna till:

1. länkar till dans.se matchas per faktiskt tillfälle, inte bara per namn
2. om ingen säker match finns blir `url` `null` i stället för att återanvända fel event-id
3. du kan rensa och bygga om kalendercachen lokalt med:

```powershell
.\dev-scripts\clear-cache.ps1 -Rebuild
```

## Personer och roller
Personer och deras uppdrag hanteras i `src/foreningen/organisation/personer/personer.json`. Lägg till ett uppdrag i `availableAssignments` och referera dess `id` med `assignmentId` i personens `assignments`-lista. En person anges en gång och kan ha flera uppdragsreferenser. Organisationssidorna hämtar personerna och uppdragen från den gemensamma filen.

`/foreningen/organisation/personer/` visar personerna och deras uppdrag. JSON-API:t finns på `/foreningen/organisation/personer/data.php` och kan filtreras med `person`, `section` och `role`; upprepa parametrar eller ange kommaseparerade värden för flera val, till exempel `/foreningen/organisation/personer/data.php?section=Fox&role=Tränare`.

## Dokumentation / wiki

Samlad projektdokumentation finns i [wiki/ReadMe.md](wiki/ReadMe.md).

Där finns även:

- deploydokumentation: [wiki/Deploy.md](wiki/Deploy.md)
- versionshantering: [wiki/Versionsnummer.md](wiki/Versionsnummer.md)
- komplett index över alla markdownfiler: [wiki/Markdown-index.md](wiki/Markdown-index.md)

## Hur laddas hemsidan upp?
Som standard nu så laddas källkoden upp via SFTP via en GitHub-action när man gör en merge till main.  
Se filen ```.github\workflows\deploy.yml```.  
  
De som har access till GitHub-organisationen Rockrullarna, kan se en guide för uppladdning till vår domän via repot: 
[GitHub.com/Rockrullarna/Webbsidan-privat](https://github.com/Rockrullarna/Webbsidan-privat)
  
<br />
  
## Versionshistorik
Detta är generation/version 14 av hemsidan och hur den har sett ut genom åren.  
Historik kan hittas via exempelvis: Wayback machine. De som har tillgång till den privata koden under Rockrullarnas GitHub-organisation: https://github.com/orgs/Rockrullarna/repositories , kan hitta historiken för de olika sidorna via: https://github.com/Rockrullarna/Webbsidan-backup  

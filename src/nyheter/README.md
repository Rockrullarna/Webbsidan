# Nyheter

Publik visning av nyheter använder:

- `/nyheter/` för listning, filtrering, sökning och pagination
- `/nyheter/post.php?slug=<slug>` för enskild post
- `/api/posts.php` för JSON-data

Datakälla:

- Sätt `RR_POSTS_JSON_PATH` till en JSON-fil från admin-systemet
- Om ingen datakälla finns används fallback-poster för att hålla sidan fungerande

Rekommenderat JSON-format för enkel publicering:

```json
{
  "posts": [
    {
      "title": "Kursstart i januari",
      "slug": "kursstart-januari",
      "published_at": "2027-01-15 18:30",
      "status": "published",
      "is_featured": true,
      "category": "Kursstart",
      "excerpt": "Anmälan är öppen.",
      "content_markdown": "### Välkommen\nMer information här."
    }
  ]
}
```

Noteringar:

- `id` är valfritt (skapas automatiskt från slug/titel om det saknas).
- Publiceringstid kan anges som `published_at`, `publishedAt`, `publish_at`, `publishAt`, `published`, `datetime` eller `date`.
- Inlägg med framtida publiceringstid visas automatiskt först när tiden har passerat.
- För rik text kan inlägg använda `content_html`. Tillåtna format är bland annat rubriker (`h1`–`h6`), fetstil, kursiv, understrykning, listor, citat, tabeller, länkar och kodblock. Innehållet saneras före visning; HTML-attribut och osäkra länkar tas bort.

Administrationsgränssnittet för att skapa och redigera inlägg ligger i det separata privata projektet [Webbsidan-privat](https://github.com/Rockrullarna/Webbsidan-privat). Den här webbplatsen visar data därifrån och definierar det säkra format som rich-text-redigeraren kan spara.

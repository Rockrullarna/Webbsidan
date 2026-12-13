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

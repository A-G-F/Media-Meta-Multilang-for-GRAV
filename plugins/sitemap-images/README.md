# Sitemap Images Plugin for Grav

A custom extension plugin for **Grav CMS (1.7+)** that enriches the official **Grav Sitemap Plugin** with clean, duplicate-free image entries (`<image:image>`)—including images from modular subpages and full support for multilingual `.meta.yaml` arrays anchored to your site's configured default language.

---

## Why This Plugin Exists

By default, the Grav Sitemap plugin does not automatically index page media or modular subpage galleries into the XML image sitemap. Furthermore, on multilingual sites, localized sitemaps (`/en/sitemap.xml`, `/es/sitemap.xml`) often leak localized route prefixes or translated page slugs into image URLs, creating duplicate image entries for search engines.

**Sitemap Images** hooks into the `onSitemapProcessed` event and automatically:

1. **Indexes Page & Modular Media:** Collects all published images from routable pages as well as their published modular child pages (`_module`).
2. **Enforces Canonical Default-Language Image URLs:** Resolves the exact default-language route and page slugs (reading `<template>.<defaultLang>.md` frontmatter `slug` values even for modular subpages) and respects Grav's `include_default_lang` setting—ensuring `<image:loc>` always outputs the canonical default-language URL (e.g., `https://example.com`) without `/en/`, `/es/`, or unwanted `/de/` prefixes.
3. **Deduplicates Entries:** Prevents duplicate `<image:loc>` URLs within the same sitemap entry.
4. **Extracts Default-Language Metadata:** Reads nested language arrays (`title: { de: '...', en: '...' }`) from `.meta.yaml` files, prioritizing the site's default language entry before falling back to single-string metadata or the raw filename.

---

## Requirements

* **Grav CMS** `1.7+`
* **Sitemap Plugin** (`grav-plugin-sitemap`)

---

## Installation

1. Create the directory `user/plugins/sitemap-images/`.
2. Place the following three files inside the folder:
   * `blueprints.yaml`
   * `sitemap-images.yaml`
   * `sitemap-images.php`
3. Ensure image sitemap output is enabled in `user/config/plugins/sitemap.yaml` and clear the Grav cache (`bin/grav clear-cache`).

---

## How URL & Metadata Resolution Works

For each indexed image, the plugin resolves `<image:loc>`, `<image:title>`, and `<image:caption>` using your site's configured **default language** (`$defaultLang`, falling back to `de`):

### `<image:loc>` (Canonical Image URL)
1. **Base Domain & Prefix:** Uses the clean root URL (`$uri->rootUrl(true)`) without the active request's language prefix (`/en`, `/es`), and only prepends `/<defaultLang>` if `system.languages.include_default_lang` is set to `true` in `system.yaml`.
2. **Default-Language Slug Resolution:** Looks up the page's route in `$defaultLang` via `$page->translatedLanguages(true)`. For modular subpages (`_module`), it traverses the page hierarchy and reads the `slug` directly from `<template>.<defaultLang>.md` (or falls back to the folder name without numeric prefixes like `01.`).

### `<image:title>`
1. **Multilingual Array (`$defaultLang`):** Checks `title`, `alt_text` (Unite Gallery compatible), and `alt` in that order. If a nested language array is found, it extracts the default-language value (or the first available language key if missing).
2. **Flat String Entry:** If the metadata field is a plain string (not an array), it uses that string directly.
3. **Filename Fallback:** If no metadata exists at all, it falls back to the image filename without its extension (e.g., `sunset-mountains`).

### `<image:caption>` *(Optional)*
1. **Multilingual Array (`$defaultLang`):** Checks `caption` and `description` and extracts the default-language value (or first available language).
2. **Flat String Entry:** Uses the plain string value if no array is present.
3. **Omitted if Empty:** If neither field contains text, `<image:caption>` is omitted from the XML output.

---

## Example XML Output

Assuming German (`de`) is set as Grav's default language (`include_default_lang: false`) and an `image.jpg.meta.yaml` contains:

```yaml
alt_text:
  de: 'Sonnenuntergang in den Bergen'
  en: 'Sunset in the mountains'
description:
  de: 'Öl auf Leinwand, 80 x 60 cm'
  en: 'Oil on canvas, 80 x 60 cm'
```

The plugin adds the exact same canonical block to the corresponding `<url>` entry across `sitemap.xml`, `/en/sitemap.xml`, and `/es/sitemap.xml`:

```xml
<image:image>
  <image:loc>https://example.com</image:loc>
  <image:title>Sonnenuntergang in den Bergen</image:title>
  <image:caption>Öl auf Leinwand, 80 x 60 cm</image:caption>
</image:image>
```

---

## Troubleshooting

* **Localized slugs or prefixes still appear in `sitemap.xml`:**
  * Clear the Grav cache via **Admin Panel -> Clear Cache** or run `bin/grav clear-cache` in your terminal, as the Sitemap plugin caches generated XML output separately per language route.
* **Images from modular pages are missing:**
  * Verify that both the parent page and the modular subpage are set to `published: true` and that the parent page is routable.
* **Special characters (`&`, `<`, `>`) in titles:**
  * Ensure your Sitemap plugin's `sitemap.xml.twig` template uses Twig's default auto-escaping (`{{ image.title }}` without `|raw`) so XML entities are properly encoded.

---

## License

This project is open-source software licensed under the [MIT License](https://opensource.org).

# Media Meta Multilang Plugin for Grav

A lightweight, update-safe bridge plugin for **Grav CMS (1.7+)** that enables true nested multilingual YAML structures in media `.meta.yaml` files when using the **Admin Addon Media Metadata** plugin—while keeping the frontend, Markdown parser (Parsedown), and **SimpleSearch** completely compatible.

---

## Why This Plugin Exists

By default, the **Admin Addon Media Metadata** plugin only supports flat key-value pairs in `.meta.yaml` files (e.g., `title: My Title`) and does not support nested language arrays (`title: { de: '...', en: '...' }`). Conversely, if nested arrays are stored in `.meta.yaml`, Grav's frontend Markdown parser (**Parsedown**) and search plugins (**SimpleSearch**) throw a PHP `TypeError` (`htmlspecialchars(): Argument #1 ($string) must be of type string, array given`) when trying to render image attributes from cached or uncached pages.

**Media Meta Multilang** solves both sides cleanly:

### Admin Backend
1. **Read-Only Inline JS Patching (`onPagesInitialized`, priority `-10`):** When an Admin page loads, the plugin reads existing `.meta.yaml` files in read-only mode and injects a small inline script right after `var mediaListOnLoad`. It flattens nested language arrays (`title: { de: '...', en: '...' }`) into flat keys (`title_de`, `title_en`, `title_es`) inside the browser's `mediaListOnLoad` object—working reliably with large galleries (60+ images) and Grav `flex-objects` without modifying files on disk.
2. **Clean YAML Array Storage (`onAdminTaskExecute`, priority `-10`):** Immediately after `AdminAddonMediaMetadataPlugin` saves a metadata modal (`taskAdminAddonMediaMetadataEdit`), this plugin converts all flat language-suffixed fields (`*_de`, `*_en`, `*_es`, etc.) back into clean, nested YAML language arrays.

### Frontend & SimpleSearch Integration
1. **Active-Language Resolution (`onPagesInitialized` priority `100`, `onPageContentRaw`, `onMarkdownInitialized`):** Before Parsedown or SimpleSearch processes page content—whether freshly built or loaded from the Grav cache—the plugin resolves all nested language arrays in media metadata into strings matching the currently active language (with automatic fallback to Grav's configured default language).
2. **Performance-Optimized Filesystem Pre-Check:** Pages without `.meta.yaml` files are skipped immediately via `glob()` before initializing heavy Grav `Media` objects.
3. **Searchable Media Metadata for SimpleSearch:** Localized metadata strings (such as `alt`, `title`, and `caption`) are injected in-memory into `$page->header()->media_meta_search`, allowing **SimpleSearch** (`searchable_types.header: true`) to index and find pages by their image descriptions in the active language.

---

## Requirements

* **Grav CMS** `1.7+` (PHP `8.0+` compatible)
* **Admin Plugin**
* **Admin Addon Media Metadata Plugin**
* **SimpleSearch Plugin** *(optional, fully supported)*

---

## Installation

1. Create the directory `user/plugins/media-meta-multilang/`.
2. Place the following files inside the folder:
   * `blueprints.yaml`
   * `LICENSE`
   * `media-meta-multilang.php`
   * `media-meta-multilang.yaml`
   * `README.md`
3. Clear the Grav cache (`bin/grav clear-cache` or via **Admin Panel -> Clear Cache**).

---

## Configuration

### 1. Supported & Default Languages
No languages are hardcoded in the plugin. Instead, languages are detected dynamically in the following order:

1. **Plugin configuration (`user/config/plugins/media-meta-multilang.yaml`):** Optional `languages` list to explicitly override system languages.
2. **Grav system configuration (`user/config/system.yaml`):** Reads `system.languages.supported` and `system.languages.default`.
3. **Fallback:** Uses Grav's active/default language service (or `'en'` on single-language sites without language settings).

Optional override in `user/config/plugins/media-meta-multilang.yaml`:

```yaml
enabled: true
# Optional: Leave empty to automatically detect languages from system.languages.supported
languages:
  - de
  - en
  - es
```

### 2. Form Fields (`admin-addon-media-metadata.yaml`)
Define your metadata form fields using the naming convention `<fieldname>_<lang>` in `user/config/plugins/admin-addon-media-metadata.yaml`:

```yaml
enabled: true
metadata_form:
  fields:
    -
      type: hidden
      title: PLUGIN_ADMIN_ADDON_MEDIA_METADATA.FILENAME
      name: filename
      readonly: true
    -
      type: text
      label: 'Titel (DE)'
      name: title_de
    -
      type: text
      label: 'Title (EN)'
      name: title_en
    -
      type: text
      label: 'Título (ES)'
      name: title_es
    -
      type: text
      label: 'Alt-Text (DE)'
      name: alt_de
    -
      type: text
      label: 'Alt-Text (EN)'
      name: alt_en
    -
      type: text
      label: 'Texto Alt (ES)'
      name: alt_es
    -
      type: text
      label: 'Caption (DE)'
      name: caption_de
    -
      type: text
      label: 'Caption (EN)'
      name: caption_en
    -
      type: text
      label: 'Leyenda (ES)'
      name: caption_es
    -
      type: text
      label: 'alt_text (unitegallery DE)'
      name: alt_text_de
      placeholder: 'title (caption)'
    -
      type: text
      label: 'alt_text (unitegallery EN)'
      name: alt_text_en
      placeholder: 'title (caption)'
    -
      type: text
      label: 'alt_text (unitegallery ES)'
      name: alt_text_es
      placeholder: 'título (leyenda)'
    -
      type: text
      label: 'description (unitegallery DE)'
      name: description_de
      placeholder: 'gleich wie caption (Material, Maße, Jahr)'
    -
      type: text
      label: 'description (unitegallery EN)'
      name: description_en
      placeholder: 'same as caption (material, dimensions, year)'
    -
      type: text
      label: 'description (unitegallery ES)'
      name: description_es
      placeholder: 'igual que leyenda (material, dimensiones, año)'
```

> **Important:** Do **not** remove or rename `filename` or the first three field groups (`title`, `alt`, `caption`), as **Admin Addon Media Metadata** requires them. You can freely adjust the language codes, add more languages, or add/remove custom fields like `alt_text` and `description`.

### 3. SimpleSearch Configuration (`simplesearch.yaml`)
To ensure **SimpleSearch** finds terms stored inside your multilingual image metadata, verify that `header: true` is enabled under `searchable_types` in `user/config/plugins/simplesearch.yaml` (and that `media_meta_search` is not listed under `header_keys_ignored`):

```yaml
searchable_types:
  title: true
  content: true
  header: true
  taxonomy: true
```

---

## Output Format Example

When you fill out `title_de`, `title_en`, and `title_es` in the Admin Panel and click **Save**, the resulting `image.jpg.meta.yaml` file is written as:

```yaml
title:
  de: 'Ein schöner Sonnenuntergang'
  en: 'A beautiful sunset'
  es: 'Una hermosa puesta de sol'
alt_text:
  de: 'Sonnenuntergang in den Bergen'
  en: 'Sunset in the mountains'
  es: 'Atardecer en las montañas'
```

*(Empty fields are omitted automatically to prevent empty YAML blocks.)*

---

## Usage in Twig Templates

Because the plugin automatically resolves language arrays to the active language string on the frontend, you can access media metadata directly as strings in your Twig templates (while keeping backward compatibility if an array is accessed directly):

```twig
{% set image = page.media['image.jpg'] %}

{# Automatically resolved to the active language string by Media Meta Multilang #}
{% set title = image.meta.title ?? '' %}
{% set alt = image.meta.alt_text ?? image.meta.alt ?? '' %}

<img src="{{ image.url }}" title="{{ title|e }}" alt="{{ alt|e }}">
```

---

## Troubleshooting

* **Fields appear empty when opening the modal:**
  * Verify that your language codes are listed under `system.languages.supported` in `user/config/system.yaml` (or configured under `languages` in `user/config/plugins/media-meta-multilang.yaml`).
  * Ensure field names in `admin-addon-media-metadata.yaml` strictly follow the `<key>_<lang>` pattern (e.g., `title_es`, not `title-es`).
  * Hard-refresh the Admin page (`Ctrl+F5` / `Cmd+Shift+R`) after updating `admin-addon-media-metadata.yaml` so `mediaListOnLoad` is regenerated.
* **SimpleSearch does not return pages matching image metadata:**
  * Confirm `searchable_types.header: true` is set in `user/config/plugins/simplesearch.yaml`.
  * Clear the Grav cache after editing `.meta.yaml` files or plugin settings.
* **Changes do not show up on the frontend or in `sitemap.xml`:**
  * Clear the Grav cache via **Admin Panel -> Clear Cache** or run `bin/grav clear-cache` in your terminal.
* **Metadata is not saved at all:**
  * Check file and folder permissions in `user/pages/`. The web server user must have write permissions to create and modify `.meta.yaml` files alongside your media files.
  * Check `logs/grav.log` for any YAML syntax or permission errors.

---

## License

This project is open-source software licensed under the [MIT License](https://opensource.org).

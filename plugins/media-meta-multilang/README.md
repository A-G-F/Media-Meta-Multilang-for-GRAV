# Media Meta Multilang Plugin for Grav

A lightweight, update-safe bridge plugin for **Grav CMS (1.7+)** that enables true nested multilingual YAML structures in media `.meta.yaml` files when using the **Admin Addon Media Metadata** plugin.

---

## Why This Plugin Exists

By default, the [Admin Addon Media Metadata](https://github.com) plugin only supports flat key-value pairs in `.meta.yaml` files (e.g., `title: My Title`) and does not support nested language arrays (`title: { de: '...', en: '...' }`).

**Media Meta Multilang** solves this cleanly without touching `.meta.yaml` files on disk when viewing pages:

1. **Read-Only Inline JS Patching (`onPagesInitialized`, priority `-10`):** When an Admin page loads, the plugin reads existing `.meta.yaml` files in read-only mode and injects a small inline script right after `var mediaListOnLoad`. It flattens nested language arrays (e.g., `title: { de: '...', en: '...' }`) into flat keys (`title_de`, `title_en`, `title_es`) inside the browser's `mediaListOnLoad` object—working reliably with large galleries (60+ images) and Grav `flex-objects` without modifying files on disk.
2. **Clean YAML Array Storage (`onAdminTaskExecute`, priority `-10`):** Immediately after `AdminAddonMediaMetadataPlugin` saves a metadata modal (`taskAdminAddonMediaMetadataEdit`), this plugin converts all flat language-suffixed fields (`*_de`, `*_en`, `*_es`, etc.) back into clean, nested YAML language arrays.

---

## Requirements

* **Grav CMS** `1.7+`
* **Admin Plugin**
* **Admin Addon Media Metadata Plugin**

---

## Installation

1. Create the directory `user/plugins/media-meta-multilang/`.
2. Place the following files inside the folder:
   * `blueprints.yaml`
   * `LICENSE`
   * `media-meta-multilang.php`
   * `media-meta-multilang.yaml`
   * `README.md`
3. Clear the Grav cache (`bin/grav clear-cache` or via the Admin Panel).

---

## Configuration

### 1. Supported Languages
The plugin automatically reads your configured languages from `user/config/system.yaml` (`system.languages.supported`). If none are set, it defaults to `['de', 'en', 'es']`.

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

**!!!!!! Do not** remove or change `filename` nor remove the first three groups
for `title`, `alt`, and `caption`, as **admin-addon-media-metadata** needs them.
**!!!!!!**

You *may* change the languages to your needs though, or add more. You can change
or remove `alt_text` or `description` if you use another gallery than the **Grav
Unite Gallery Plugin**, and even add your own fields.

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

You can access the nested multilingual metadata directly in your theme's Twig templates using the active language:

```twig
{% set lang = grav.language.getActive ?: 'de' %}
{% set image = page.media['image.jpg'] %}

{% set title = image.meta.title[lang] ?? image.meta.title ?? '' %}
{% set alt = image.meta.alt_text[lang] ?? image.meta.alt_text ?? '' %}

<img src="{{ image.url }}" title="{{ title|e }}" alt="{{ alt|e }}">
```

---

## Troubleshooting

* **Fields appear empty when opening the modal:**
  * Verify that your language codes are listed under `system.languages.supported` in `user/config/system.yaml` (or inside `$languages` in `media-meta-multilang.php`).
  * Ensure field names in `admin-addon-media-metadata.yaml` strictly follow the `<key>_<lang>` pattern (e.g., `title_es`, not `title-es`).
  * Hard-refresh the Admin page (`Ctrl+F5` / `Cmd+Shift+R`) after updating `admin-addon-media-metadata.yaml` so `mediaListOnLoad` is regenerated.
* **Changes do not show up on the frontend or in `sitemap.xml`:**
  * Clear the Grav cache via **Admin Panel -> Clear Cache** or run `bin/grav clear-cache` in your terminal.
* **Metadata is not saved at all:**
  * Check file and folder permissions in `user/pages/`. The web server user must have write permissions to create and modify `.meta.yaml` files alongside your media files.
  * Check `logs/grav.log` for any YAML syntax or permission errors.

---

## License

This project is open-source software licensed under the [MIT License](https://opensource.org).

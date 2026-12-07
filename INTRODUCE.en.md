# Grav Multilingual Media & Sitemap Extensions

A lightweight suite of two custom, update-safe plugins for **Grav CMS (1.7+)** designed to streamline multilingual image metadata management in the Admin Panel and ensure clean, canonical XML image sitemaps.

---

## Included Plugins

### 1. Media Meta Multilang (`media-meta-multilang`)
A background bridge plugin for **Admin Addon Media Metadata** that enables true nested YAML language structures inside `.meta.yaml` sidecar files without modifying files on disk when viewing pages:
* **Read-Only Admin UI Compatibility:** Reads `.meta.yaml` files in read-only mode on Admin page load and injects a lightweight inline JS patch into `mediaListOnLoad`—flattening nested language arrays (e.g., `title: { de: '...', en: '...' }`) into flat form fields (`title_de`, `title_en`, `title_es`) even across large galleries (60+ images) and Grav `flex-objects`.
* **Clean YAML Storage:** Hooks into `onAdminTaskExecute` immediately after saving a metadata modal to convert flat language-suffixed inputs back into structured, standard-compliant multilingual YAML arrays.

### 2. Sitemap Images (`sitemap-images`)
An extension for the official **Grav Sitemap Plugin** that enriches XML sitemaps with duplicate-free `<image:image>` entries:
* **Full Media Indexing:** Automatically collects published images from both standard pages and modular subpages (`_module`).
* **Canonical Default-Language URLs & Metadata:** Strips active request language prefixes (`/en`, `/es`), respects Grav's `include_default_lang` setting, and resolves the exact default-language page slugs (even for modular subpages) alongside default-language metadata (`<image:title>`, `<image:caption>`). This prevents duplicate localized image URLs across multilingual sitemaps.

---

## How They Work Together

1. Editors enter translations per image directly in the Grav Admin Panel using simple language-suffixed fields (`title_de`, `title_en`, `title_es`).
2. **Media Meta Multilang** stores those translations as structured YAML arrays in `image.jpg.meta.yaml` for use in Twig templates and galleries (such as Unite Gallery).
3. **Sitemap Images** reads those structured `.meta.yaml` files and publishes clean, canonical image entries into `sitemap.xml` using the site's default language slugs and metadata.

---

## Patch for Unite Gallery

Instructions for using the generated `.meta.yaml` files in the **Grav Unite
Gallery Plugin** (`grav-plugin-unitegallery`):
[README_UNITEGALLERY.md](README_UNITEGALLERY.md)

---

## License

Both plugins are open-source software licensed under the [MIT License](https://opensource.org).

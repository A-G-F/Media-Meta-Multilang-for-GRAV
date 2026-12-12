# v1.1.1
## 12/12/2026

1. [](#new)
   * Added optional `languages` configuration setting in `media-meta-multilang.yaml` to override system languages when needed.
2. [](#improved)
   * Removed hardcoded language codes (`de`, `en`, `es`); supported languages and default fallback language are now detected dynamically from Grav's configuration (`system.languages.supported` and `system.languages.default`).
3. [](#bugfix)
   * Reassure that image titles output in sitemap.xml is only in default language.

# v1.1.0
## 12/12/2026

1. [](#new)
   * Added frontend active-language resolution for nested multilingual `.meta.yaml` arrays (`onPagesInitialized`, `onPageContentRaw`, and `onMarkdownInitialized`).
   * Added **SimpleSearch** integration by injecting localized image metadata strings into `$page->header()->media_meta_search` in memory (`searchable_types.header: true`).
2. [](#improved)
   * Added a fast filesystem pre-check (`glob('/*.meta.yaml')`) so pages without media metadata files are skipped without initializing `Media` objects.
3. [](#bugfix)
   * Fixed PHP 8+ `TypeError` (`htmlspecialchars(): Argument #1 ($string) must be of type string, array given`) in **Parsedown** when rendering cached or uncached pages with multilingual media metadata.

# v1.0.0
## 12/01/2026

1. [](#new)
   * Initial release with read-only inline JS patching for `mediaListOnLoad` and automatic nested YAML language array storage on save.

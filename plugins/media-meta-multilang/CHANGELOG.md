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

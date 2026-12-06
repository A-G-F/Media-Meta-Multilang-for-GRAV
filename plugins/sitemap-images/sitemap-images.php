<?php
namespace Grav\Plugin;

use Grav\Common\File\CompiledMarkdownFile;
use Grav\Common\Page\Interfaces\PageInterface;
use Grav\Common\Plugin;
use Grav\Common\Utils;
use RocketTheme\Toolbox\Event\Event;

class SitemapImagesPlugin extends Plugin
{
    public static function getSubscribedEvents(): array
    {
        return [
            'onSitemapProcessed' => ['onSitemapProcessed', 0],
        ];
    }

    public function onSitemapProcessed(Event $event): void
    {
        $sitemap = $event['sitemap'];
        $pages = $this->grav['pages'];
        $language = $this->grav['language'];
        $uri = $this->grav['uri'];

        // In Grav konfigurierte Standardsprache ermitteln (Fallback: 'de')
        $defaultLang = ($language && $language->enabled())
            ? ($language->getDefault() ?: 'de')
            : 'de';

        // Saubere Basis-URL ohne Sprachpräfix (/en oder /es) der aktuellen Anfrage
        $baseUrl = rtrim($uri->rootUrl(true), '/');

        // Prüfen, ob Grav für die Default-Language ein Präfix (/de) verlangt
        $includeDefaultLang = (bool)$this->config->get('system.languages.include_default_lang', false);
        $defaultPrefix = ($language && $language->enabled() && $includeDefaultLang)
            ? '/' . $defaultLang
            : '';

        foreach ($pages->all() as $page) {
            if (!$page->routable() || !$page->published()) {
                continue;
            }

            // 1. Bilder der Hauptseite inkl. zugehöriger Seite sammeln
            $mediaItems = [];
            foreach ($page->media()->images() as $media) {
                $mediaItems[] = [
                    'media' => $media,
                    'page'  => $page,
                ];
            }

            // 2. Bilder aus allen veröffentlichten modularen Unterseiten anhängen
            foreach ($page->children() as $child) {
                if ($child->isModule() && $child->published()) {
                    foreach ($child->media()->images() as $media) {
                        $mediaItems[] = [
                            'media' => $media,
                            'page'  => $child,
                        ];
                    }
                }
            }

            if (empty($mediaItems)) {
                continue;
            }

            // Passenden Eintrag in $sitemap suchen
            $candidates = array_unique(array_filter([
                $page->route(),
                $page->rawRoute(),
                $page->canonical(),
                $page->url(false, false, true),
                $page->url(true, false, true),
                $page->url(false, false, true, $defaultLang),
                $page->url(true, false, true, $defaultLang),
                Utils::url($page->route(), true),
            ]));

            $entry = null;
            foreach ($candidates as $key) {
                if (isset($sitemap[$key])) {
                    $entry = $sitemap[$key];
                    break;
                }
            }

            if (!$entry) {
                continue;
            }

            // Bestehende Bilder auslesen
            $existingImages = is_array($entry->images ?? null) ? $entry->images : [];
            $existingLocs = [];
            foreach ($existingImages as $img) {
                if (is_array($img) && isset($img['loc'])) {
                    $existingLocs[] = $img['loc'];
                } elseif (is_object($img) && isset($img->loc)) {
                    $existingLocs[] = $img->loc;
                }
            }

            foreach ($mediaItems as $item) {
                $media = $item['media'];
                $ownerPage = $item['page'];
                $filename = $media->filename;

                // Exakte Route (inkl. deutschem Slug) in der Default-Language ermitteln
                $route = $this->resolveDefaultLanguageRoute($ownerPage, $defaultLang);

                // Saubere kanonische URL bauen: Domain + (optional /de) + deutscher Seiten-Slug + Dateiname
                $cleanRoute = rtrim($defaultPrefix . '/' . ltrim($route, '/'), '/');
                $imageUrl = $baseUrl . $cleanRoute . '/' . rawurlencode($filename);

                // Nur echte Duplikate überspringen
                if (in_array($imageUrl, $existingLocs, true)) {
                    continue;
                }

                $meta = $media->meta();

                // Titel auslesen: 1. Default-Language aus Array -> 2. direkter Eintrag -> 3. Dateiname
                $title = $this->extractDefaultLangMeta($meta, ['title', 'alt_text', 'alt'], $defaultLang)
                    ?? pathinfo($filename, PATHINFO_FILENAME);

                // Beschreibung auslesen: 1. Default-Language aus Array -> 2. direkter Eintrag
                $caption = $this->extractDefaultLangMeta($meta, ['caption', 'description'], $defaultLang);

                $imageData = [
                    'loc'   => $imageUrl,
                    'title' => $title,
                ];

                if (!empty($caption)) {
                    $imageData['caption'] = $caption;
                }

                $existingImages[] = $imageData;
                $existingLocs[] = $imageUrl;
            }

            $entry->images = $existingImages;
        }

        $event['sitemap'] = $sitemap;
    }

    /**
     * Ermittelt die Route (mit Slugs) der Seite in der konfigurierten Standardsprache,
     * auch wenn die Sitemap gerade über /en/ oder /es/ aufgerufen wird.
     */
    protected function resolveDefaultLanguageRoute(PageInterface $page, string $defaultLang): string
    {
        // 1. Grav liefert bei translatedLanguages(true) direkt den Routen-String für jede Sprache
        $translations = $page->translatedLanguages(true);
        if (isset($translations[$defaultLang]) && is_string($translations[$defaultLang]) && $translations[$defaultLang] !== '') {
            return $translations[$defaultLang];
        }

        // 2. Fallback (v.a. für modulare Unterseiten): Pfad vom Root bis zur Seite ablaufen
        // und jeweils den Slug aus der .<defaultLang>.md (oder Ordnernamen) auslesen
        $segments = [];
        $current = $page;

        while ($current && !$current->root()) {
            $slug = null;
            $path = $current->path();

            if ($path) {
                $template = $current->template();
                $langFile = $path . '/' . $template . '.' . $defaultLang . '.md';
                $baseFile = $path . '/' . $template . '.md';

                $targetFile = is_file($langFile) ? $langFile : (is_file($baseFile) ? $baseFile : null);
                if ($targetFile) {
                    $header = CompiledMarkdownFile::instance($targetFile)->header();
                    if (!empty($header['slug']) && is_string($header['slug'])) {
                        $slug = $header['slug'];
                    }
                }
            }

            // Falls kein expliziter slug im Frontmatter steht: Ordnernamen ohne Nummernpräfix (01.) nutzen
            if (!$slug) {
                $slug = preg_replace('/^\d+\./', '', (string)$current->folder());
            }

            if ($slug !== '') {
                array_unshift($segments, $slug);
            }

            $current = $current->parent();
        }

        return '/' . implode('/', $segments);
    }

    /**
     * Liest das erste gültige Metadaten-Feld aus:
     * 1. Bevorzugt den Wert der Default-Language, falls ein mehrsprachiges Array vorliegt.
     * 2. Nutzt den direkten Text-Eintrag, falls kein Array vorliegt.
     */
    protected function extractDefaultLangMeta($meta, array $keys, string $defaultLang): ?string
    {
        foreach ($keys as $key) {
            if (!isset($meta[$key]) || $meta[$key] === '') {
                continue;
            }

            $value = $meta[$key];

            // Fall 1: Mehrsprachiges Array (oder iterierbares Data-Objekt)
            if (is_iterable($value)) {
                $arrayValue = is_array($value) ? $value : iterator_to_array($value);
                $selected = $arrayValue[$defaultLang] ?? reset($arrayValue);
                if (is_string($selected) && trim($selected) !== '') {
                    return trim($selected);
                }
            }
            // Fall 2: Kein Array -> direkten Eintrag verwenden
            elseif (is_scalar($value) && trim((string)$value) !== '') {
                return trim((string)$value);
            }
        }

        return null;
    }
}

<?php
namespace Grav\Plugin;

use Grav\Common\Plugin;
use Grav\Common\Page\Interfaces\PageInterface;
use Symfony\Component\Yaml\Yaml;

class MediaMetaMultilangPlugin extends Plugin
{
    /** Konfigurierte Sprachen (werden dynamisch aus Grav geladen) */
    protected array $languages = [];

    /** Standardsprache (wird dynamisch aus Grav geladen) */
    protected string $defaultLanguage = 'en';

    public static function getSubscribedEvents(): array
    {
        return [
            'onPluginsInitialized' => ['onPluginsInitialized', 0],
        ];
    }

    public function onPluginsInitialized(): void
    {
        $this->initLanguages();

        // 1. ADMIN-BEREICH
        if ($this->isAdmin()) {
            if (!$this->grav['user']->authenticated) {
                return;
            }

            $this->enable([
                'onPagesInitialized' => ['patchInlineJsMediaList', -10],
                'onAdminTaskExecute' => ['onAdminTaskExecute', -10],
            ]);
            return;
        }

        // 2. FRONTEND-BEREICH (inkl. SimpleSearch & Cache-Reloads)
        $this->enable([
            'onPagesInitialized' => ['localizeAllPagesMedia', 100],
            'onPageContentRaw' => ['onPageEvent', 1000],
            'onMarkdownInitialized' => ['onPageEvent', 1000],
        ]);
    }

    /**
     * Ermittelt unterstützte Sprachen und Standardsprache dynamisch aus:
     * 1. Plugin-Konfiguration (plugins.media-meta-multilang.languages)
     * 2. Grav System-Konfiguration (system.languages.supported & default)
     * 3. Grav Language-Service / Fallback ('en')
     */
    protected function initLanguages(): void
    {
        $pluginLangs = (array)$this->config->get('plugins.media-meta-multilang.languages', []);
        $systemLangs = (array)$this->config->get('system.languages.supported', []);

        $default = $this->config->get('system.languages.default');
        if (!$default && isset($this->grav['language'])) {
            $default = $this->grav['language']->getDefault();
        }
        $default = is_string($default) && $default !== '' ? $default : null;

        if (!empty($pluginLangs)) {
            $this->languages = array_values(array_unique(array_filter($pluginLangs, 'is_string')));
        } elseif (!empty($systemLangs)) {
            $this->languages = array_values(array_unique(array_filter($systemLangs, 'is_string')));
        } elseif ($default !== null) {
            $this->languages = [$default];
        } else {
            $this->languages = ['en'];
        }

        $this->defaultLanguage = $default ?? $this->languages[0] ?? 'en';

        if (!in_array($this->defaultLanguage, $this->languages, true)) {
            array_unshift($this->languages, $this->defaultLanguage);
        }
    }

    /**
     * Bereinigt die Medien-Metadaten aller Seiten, die .meta.yaml-Dateien besitzen,
     * bevor SimpleSearch oder Twig auf Seiteninhalte und Bilder zugreifen.
     */
    public function localizeAllPagesMedia(): void
    {
        $pages = $this->grav['pages'] ?? null;
        if (!$pages) {
            return;
        }

        foreach ($pages->all() as $page) {
            if ($page instanceof PageInterface) {
                $this->localizePageMedia($page);
            }
        }
    }

    /**
     * Fallback für dynamisch nachgeladene Seiten beim Markdown-Parsing.
     */
    public function onPageEvent($event): void
    {
        $page = $event['page'] ?? null;
        if ($page instanceof PageInterface) {
            $this->localizePageMedia($page);
        }
    }

    /**
     * Performance-optimierte Lokalisierung + SimpleSearch-Header-Injektion:
     * Erzwingt bei Sitemap-Aufrufen (z. B. sitemap-images.xml) immer die Default-Sprache.
     */
    protected function localizePageMedia(PageInterface $page): void
    {
        $path = $page->path();
        if (!$path || !is_dir($path)) {
            return;
        }

        $metaFiles = glob(rtrim($path, '/') . '/*.meta.yaml');
        if (empty($metaFiles)) {
            return;
        }

        // Prüfen, ob aktuell eine Sitemap (z. B. sitemap-images.xml) abgerufen wird
        $currentUri = isset($this->grav['uri']) ? (string)$this->grav['uri']->path() : '';
        $sitemapRoute = (string)$this->config->get('plugins.sitemap-images.route', '/sitemap-images');
        $isSitemapRequest = ($sitemapRoute !== '' && strpos($currentUri, $sitemapRoute) !== false)
            || strpos($currentUri, 'sitemap') !== false;

        if ($isSitemapRequest) {
            $targetLang = $this->defaultLanguage;
        } else {
            $activeLang = isset($this->grav['language']) ? $this->grav['language']->getActive() : null;
            $targetLang = (is_string($activeLang) && $activeLang !== '') ? $activeLang : $this->defaultLanguage;
        }

        $searchStrings = [];

        foreach ($page->media()->all() as $medium) {
            $meta = $medium->metadata();
            if (empty($meta) || !is_array($meta)) {
                continue;
            }

            $flattened = [];
            $changed = false;

            foreach ($meta as $key => $value) {
                if (is_array($value) && $this->isLanguageArray($value)) {
                    $resolved = $value[$targetLang]
                        ?? $value[$this->defaultLanguage]
                        ?? reset($value)
                        ?? '';

                    $resolvedStr = trim((string)$resolved);
                    $flattened[$key] = $resolvedStr;
                    $changed = true;

                    if ($resolvedStr !== '') {
                        $searchStrings[] = $resolvedStr;
                    }
                } elseif (is_string($value) && trim($value) !== '' && !in_array($key, ['mime', 'type', 'filepath'], true)) {
                    $searchStrings[] = trim($value);
                }
            }

            if ($changed) {
                if (method_exists($medium, 'merge')) {
                    $medium->merge($flattened);
                }
                foreach ($flattened as $k => $v) {
                    $medium->set($k, $v);
                }
                $medium->set('metadata', array_merge($meta, $flattened));
            }
        }

        if (!empty($searchStrings)) {
            $header = $page->header();
            if (is_object($header)) {
                $header->media_meta_search = implode(' ', array_unique($searchStrings));
            }
        }
    }

    /**
     * Liest die echten .meta.yaml-Dateien aus dem Seitenordner (rein lesend!)
     * und injiziert ein kleines Inline-JS direkt nach `var mediaListOnLoad = ...`.
     */
    public function patchInlineJsMediaList(): void
    {
        $admin = $this->grav['admin'] ?? null;
        if (!$admin) {
            return;
        }

        $page = $admin->page(true);
        if (!$page || !$page->path() || !is_dir($page->path())) {
            return;
        }

        $metaFiles = glob(rtrim($page->path(), '/') . '/*.meta.yaml');
        if (empty($metaFiles)) {
            return;
        }

        $flattenedByFile = [];
        foreach ($metaFiles as $filepath) {
            $raw = file_get_contents($filepath);
            if ($raw === false) {
                continue;
            }
            $data = Yaml::parse($raw);
            if (!is_array($data) || empty($data)) {
                continue;
            }

            // Dateiname ohne '.meta.yaml' ermitteln (z.B. 'blog-header.jpg')
            $mediaFilename = preg_replace('/\.meta\.yaml$/', '', basename($filepath));
            $flattened = $this->flattenMultilangData($data);

            if ($flattened !== $data) {
                $flattenedByFile[$mediaFilename] = $flattened;
            }
        }

        if (empty($flattenedByFile)) {
            return;
        }

        // Aktualisiert `mediaListOnLoad` direkt im Browser-JS, bevor das Modal geöffnet wird
        $jsonPatch = json_encode($flattenedByFile, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        $inlineJs = <<<JS
(function() {
    if (typeof mediaListOnLoad !== 'undefined' && mediaListOnLoad) {
        var multilangPatch = {$jsonPatch};
        Object.keys(multilangPatch).forEach(function(filename) {
            if (mediaListOnLoad[filename]) {
                Object.assign(mediaListOnLoad[filename], multilangPatch[filename]);
            }
        });
    }
})();
JS;

        $this->grav['assets']->addInlineJs($inlineJs, -1001);
    }

    /**
     * Wandelt die frisch gespeicherten flachen Felder (z. B. alt_de, alt_en, alt_es)
     * in der .meta.yaml sofort in saubere YAML-Arrays um.
     */
    public function onAdminTaskExecute($event): void
    {
        $method = $event['method'] ?? '';
        if ($method !== 'taskAdminAddonMediaMetadataEdit') {
            return;
        }

        $basePath = $_POST['filepath'] ?? '';
        $fileName = $_POST['filename'] ?? '';

        if ($basePath === '' || $fileName === '') {
            return;
        }

        $metaFilePath = rtrim($basePath, '/') . '/' . basename($fileName) . '.meta.yaml';
        if (!is_file($metaFilePath)) {
            return;
        }

        $rawContent = file_get_contents($metaFilePath);
        if ($rawContent === false) {
            return;
        }

        $data = Yaml::parse($rawContent);
        if (!is_array($data)) {
            return;
        }

        $nested = $this->nestMultilangData($data);
        if ($nested !== $data) {
            $yamlOutput = Yaml::dump($nested, 4, 2);
            file_put_contents($metaFilePath, $yamlOutput);
        }
    }

    protected function flattenMultilangData(array $data): array
    {
        $result = [];
        foreach ($data as $key => $value) {
            if (is_array($value) && $this->isLanguageArray($value)) {
                foreach ($this->languages as $lang) {
                    $result[$key . '_' . $lang] = $value[$lang] ?? '';
                }
            } else {
                $result[$key] = $value;
            }
        }
        return $result;
    }

    protected function nestMultilangData(array $data): array
    {
        $result = [];
        $pattern = '/^(.+)_(' . implode('|', array_map('preg_quote', $this->languages)) . ')$/';

        foreach ($data as $key => $value) {
            if (preg_match($pattern, (string)$key, $matches)) {
                $baseKey = $matches[1];
                $lang = $matches[2];

                if (!isset($result[$baseKey]) || !is_array($result[$baseKey])) {
                    $result[$baseKey] = [];
                }

                if ($value !== '' && $value !== null) {
                    $result[$baseKey][$lang] = $value;
                }
            } else {
                $result[$key] = $value;
            }
        }

        return array_filter($result, static fn($v) => !(is_array($v) && empty($v)));
    }

    protected function isLanguageArray(array $arr): bool
    {
        if (empty($arr)) {
            return false;
        }
        foreach (array_keys($arr) as $k) {
            if (!in_array((string)$k, $this->languages, true)) {
                return false;
            }
        }
        return true;
    }
}

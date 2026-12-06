<?php
namespace Grav\Plugin;

use Grav\Common\Plugin;
use Symfony\Component\Yaml\Yaml;

class MediaMetaMultilangPlugin extends Plugin
{
    /** Konfigurierte Sprachen (Fallback: de, en, es) */
    protected array $languages = ['de', 'en', 'es'];

    public static function getSubscribedEvents(): array
    {
        return [
            'onPluginsInitialized' => ['onPluginsInitialized', 0],
        ];
    }

    public function onPluginsInitialized(): void
    {
        if (!$this->isAdmin() || !$this->grav['user']->authenticated) {
            return;
        }

        $configLangs = $this->config->get('system.languages.supported', []);
        if (!empty($configLangs)) {
            $this->languages = $configLangs;
        }

        $this->enable([
            // Läuft direkt NACH AdminAddonMediaMetadataPlugin::onTwigExtensions (Prio 0 -> unsere Prio -10),
            // wenn var mediaListOnLoad = {...} bereits fertig als Inline-JS registriert wurde!
            'onPagesInitialized' => ['patchInlineJsMediaList', -10],
            // Läuft NACH AdminAddonMediaMetadataPlugin::editMetaDataFile (Prio 0 -> unsere Prio -10)
            // beim Speichern (task:AdminAddonMediaMetadataEdit)
            'onAdminTaskExecute' => ['onAdminTaskExecute', -10],
        ]);
    }

    /**
     * Liest die echten .meta.yaml-Dateien aus dem Seitenordner (rein lesend!)
     * und injiziert ein kleines Inline-JS direkt nach `var mediaListOnLoad = ...`,
     * das verschachtelte Sprach-Arrays (title.de) in flache Felder (title_de) im JS-Objekt überträgt.
     * Funktioniert sowohl mit Standard-Pages als auch mit Flex-Objects – ohne Disk-Write!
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
     * Wird direkt NACH AdminAddonMediaMetadataPlugin::editMetaDataFile() ausgeführt:
     * Wandelt die frisch gespeicherten flachen Felder (alt_de, alt_en, alt_es)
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

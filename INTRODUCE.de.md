# Grav Erweiterungen für mehrsprachige Medien & Image-Sitemaps

Eine schlanke Suite aus zwei maßgeschneiderten, updatesicheren Plugins für **Grav CMS (1.7+)**, die sowohl die Pflege mehrsprachiger Bild-Metadaten im Admin-Panel als auch die Generierung sauberer, kanonischer XML-Image-Sitemaps vereinfacht.

---

## Enthaltene Plugins

### 1. Media Meta Multilang (`media-meta-multilang`)
Ein Bridge-Plugin für **Admin Addon Media Metadata**, das echte verschachtelte YAML-Sprachstrukturen in `.meta.yaml`-Dateien ermöglicht – komplett ohne Schreibzugriffe auf die Festplatte beim Öffnen von Seiten:
* **Rein lesende Admin-UI-Kompatibilität:** Liest `.meta.yaml`-Dateien beim Laden einer Admin-Seite ausschließlich lesend aus und ergänzt das JS-Objekt `mediaListOnLoad` per Inline-Script um flache Sprachfelder (`title_de`, `title_en`, `title_es`) – zuverlässig auch bei großen Galerien (60+ Bildern) und Grav `flex-objects`.
* **Saubere YAML-Speicherung:** Greift direkt nach dem Speichern über `onAdminTaskExecute` ein und wandelt flache Formulareingaben mit Sprach-Suffix wieder in strukturierte, standardkonforme mehrsprachige YAML-Arrays um.

### 2. Sitemap Images (`sitemap-images`)
Eine Erweiterung für das offizielle **Grav Sitemap Plugin**, die XML-Sitemaps um duplikatfreie `<image:image>`-Einträge ergänzt:
* **Vollständige Medien-Indexierung:** Erfasst automatisch alle veröffentlichten Bilder sowohl von regulären Seiten als auch von modularen Unterseiten (`_module`).
* **Kanonische URLs & Metadaten in der Standardsprache:** Entfernt Sprachpräfixe der aktuellen Anfrage (`/en`, `/es`), berücksichtigt Gravs `include_default_lang`-Einstellung und löst exakt die Slugs der Standardsprache (auch bei modularen Unterseiten) sowie die Metadaten (`<image:title>`, `<image:caption>`) in der Standardsprache auf. Dadurch werden doppelte sprachspezifische Bild-URLs in mehrsprachigen Sitemaps vermieden.

---

## Zusammenspiel der beiden Plugins

1. Redakteure pflegen Übersetzungen pro Bild direkt im Grav Admin-Panel über einfache Felder mit Sprach-Suffix (`title_de`, `title_en`, `title_es`).
2. **Media Meta Multilang** speichert diese Übersetzungen als strukturierte YAML-Arrays in `bild.jpg.meta.yaml` zur direkten Nutzung in Twig-Templates und Galerien (wie z. B. Unite Gallery).
3. **Sitemap Images** liest diese strukturierten `.meta.yaml`-Dateien aus und veröffentlicht saubere, kanonische Bildeinträge mit den Slugs und Metadaten der Standardsprache in der `sitemap.xml`.

---

## Patch für Unite Gallery

Anleitung zur Nutzung der generierten `.meta.yaml`-Dateien im **Grav Unite
Gallery Plugin** (`grav-plugin-unitegallery`) :
[README_UNITEGALLERY.md](README_UNITEGALLERY.md)

Lizenz
------

Beide Plugins sind Open-Source-Software und stehen unter der
[MIT-Lizenz](https://opensource.org).

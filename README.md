<p align="center">
  <a href="#english">English</a> | <a href="#deutsch">Deutsch</a> | <a href="#espanol">Español</a>
</p>

---

<a name="english"></a>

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


---

<a name="deutsch"></a>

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


---

<a name="espanol"></a>

# Extensiones de Grav para Medios Multilingües y Sitemaps de Imágenes

Un conjunto ligero de dos plugins personalizados y seguros frente a actualizaciones para **Grav CMS (1.7+)**, diseñado para facilitar la gestión de metadatos multilingües de imágenes en el panel de administración y garantizar sitemaps XML de imágenes limpios y canónicos.

---

## Plugins incluidos

### 1. Media Meta Multilang (`media-meta-multilang`)
Un plugin puente para **Admin Addon Media Metadata** que permite utilizar estructuras YAML de idiomas anidadas en los archivos `.meta.yaml` sin modificar archivos en disco al visualizar páginas:
* **Compatibilidad de solo lectura con la interfaz de administración:** Lee los archivos `.meta.yaml` en modo de solo lectura al cargar una página en Grav Admin e inyecta un ligero parche JS en `mediaListOnLoad`, aplanando los arrays de idiomas anidados (p. ej., `title: { de: '...', en: '...' }`) en campos planos (`title_de`, `title_en`, `title_es`) incluso en galerías grandes (más de 60 imágenes) y con `flex-objects`.
* **Almacenamiento YAML limpio:** Se ejecuta mediante `onAdminTaskExecute` inmediatamente después de guardar el modal de metadatos para transformar los campos planos con sufijo de idioma de nuevo en arrays YAML multilingües estructurados y compatibles con el estándar.

### 2. Sitemap Images (`sitemap-images`)
Una extensión para el **plugin oficial Sitemap de Grav** que enriquece los sitemaps XML con entradas `<image:image>` sin duplicados:
* **Indexación completa de medios:** Recopila automáticamente todas las imágenes publicadas tanto de páginas estándar como de subpáginas modulares (`_module`).
* **URLs y metadatos canónicos en el idioma predeterminado:** Elimina los prefijos de idioma de la solicitud activa (`/en`, `/es`), respeta la configuración `include_default_lang` de Grav y resuelve los slugs exactos del idioma predeterminado (incluso en subpáginas modulares) junto con sus metadatos (`<image:title>`, `<image:caption>`). Esto evita URLs de imágenes duplicadas por idioma en sitemaps multilingües.

---

## Cómo funcionan en conjunto

1. Los editores introducen las traducciones de cada imagen directamente en el panel de administración de Grav mediante campos sencillos con sufijo de idioma (`title_de`, `title_en`, `title_es`).
2. **Media Meta Multilang** guarda esas traducciones como arrays YAML estructurados en `imagen.jpg.meta.yaml` para su uso en plantillas Twig y galerías (como Unite Gallery).
3. **Sitemap Images** lee esos archivos `.meta.yaml` estructurados y publica entradas de imágenes limpias y canónicas en `sitemap.xml` utilizando los slugs y metadatos del idioma predeterminado del sitio.

---

## Parche para Unite Gallery

Instrucciones para el uso de los archivos `.meta.yaml` generados en el **plugin Grav Unite Gallery** (`grav-plugin-unitegallery`):
[README_UNITEGALLERY.md](README_UNITEGALLERY.md)

---

## Licencia

Ambos plugins son software de código abierto bajo la [Licencia MIT](https://opensource.org).

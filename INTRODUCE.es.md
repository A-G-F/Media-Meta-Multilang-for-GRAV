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

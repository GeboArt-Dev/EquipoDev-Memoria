---
tags: [portal-institucional-lmd, ux]
estado: Pendiente de aprobación
fecha: 2026-12-07
rol: ux-designer
rama: Development
---
# UX - Plantilla base común y páginas internas faltantes (NORTIC A2:2023 y B2:2017)

Proyecto: [[Proyectos/Liga Municipal Dominicana/Portal Institucional/Portal Institucional]] · Spec: [[Spec - paginas-internas-faltantes]] · Base previa: [[UX - cabecera-pie-migas-y-herramientas]], [[UX - integridad-de-datos-sellos-y-directorio]], [[UX - seo-busqueda-y-mapa-del-sitio]], [[Propuesta de Contenido - Arquitectura y Plantilla de Pagina Interna]] · Normativa: [[Brechas - A2 2023 y B2 2017]] · Línea base visual: [[Fix - adaptar-diseno-inicial-a-normativa-y-contenido-editable]]

## 1. Principio visual y stack vigente (`Development`)

Esta especificación mantiene intacta la estética real de la rama `Development` sin rediseño D4, sin Tailwind por CDN y sin librerías externas nuevas:
- **Sistema de diseño y rejilla:** Bootstrap 5.2.1 (con SRI en `inc/assets.php`), clases propias `lmd-*` en `assets/css/main.css`, `components.css`, `header.css`, `footer.css` y `carta-compromiso.css`, dentro de la frontera padre/hijo (`AGENTS.md`).
- **Tipografía autoalojada:** `Poppins` (`assets/css/fonts.css`, pesos 200–700) en todas las páginas internas. (`DM Sans` y `Material Symbols` permanecen encapsulados en portada).
- **Iconografía local:** `Remix Icon 2.5.0` (`assets/vendor/remixicon/2.5.0/remixicon.css`), disponible en todas las páginas internas. Todos los iconos acompañados de texto llevan `aria-hidden="true"`.
- **Paleta institucional vigente en `Development`:**
  - Azul institucional primario: `#002d5d` (`main.css`, foco, titulares, `.card-link`) y `#003670` (`--color-blue-dark` en `components.css`).
  - Azul marino oscuro de gobierno: `#0A2540` / `#001938` (cabeceras de contraste alto o paneles oscuros como Directorio).
  - Rojo institucional: `#bb001e` (`header.css` activo, `.lmd-contact-channels .card-title i`) y `#dc052d` (`--color-red` en `components.css`, botones y acentos; `#e5243b` reservado exclusivamente para iconos decorativos >= 3:1, nunca para texto normal).
  - Lienzos y superficies: `#ffffff` (tarjetas y cuerpo), `#f4f6f9` (`.lmd-migas`, `.lmd-empty-state`), `#f8f9fa` (fondos secundarios de `estado.php` y `carta-compromiso.css`), `#e2e8f0` (bordes estructurales).
  - Tipografía sobre claro: `#111c2c` / `#212529` (cuerpo), `#43474f` / `#595959` (metadatos, resumen `.lead`, estados vacíos).
  - Avisos de estado/vigencia: `#fef3c7` fondo con `#92400e` texto (ratio 6,37:1), `#64748b` borde de controles interactivos (>= 4,40:1 sobre `#f4f6f9` y 4,76:1 sobre `#ffffff`).
  - Alto contraste (`html[data-lmd-contrast="alto"]`): fondo `#000000`, texto `#ffffff` (21:1), enlaces/foco/activos `#ffba00` (`--color-orange` de `components.css`, con texto `#000000` sobre `#ffba00` = 12,28:1), texto secundario `#d6e3ff` (16,29:1).

---

## 2. Familia 0 — Anatomía común de página interna (`Base Interna A2/B2`)

Aplica a todas las páginas internas publicadas (familias 1 a 5, plantillas temáticas existentes y resultados de búsqueda), excluyendo portada (`front-page.php`) y pantallas compactas de estado (`estado.php`).

### 2.1 Orden semántico exacto en el DOM

1. **Enlace "Saltar al contenido"**: `<a class="lmd-skip-link" href="#contenido">` justo tras `wp_body_open()`.
2. **Cabecera SDD**: `<official-header>` + `<header class="header-light">` (único `<header>` de página).
3. **Migas de pan** (`template-parts/components/migas.php`): `<nav class="lmd-migas" aria-label="Migas de pan"><ol class="breadcrumb">…`, con `aria-current="page"` en el último ítem sin enlace.
4. **Barra de herramientas** (`template-parts/components/toolbar.php`): fuera de la cabecera, inmediatamente debajo de las migas y antes de `<main>` (o como primera banda superior dentro del bloque de cabecera interna fuera de `<header>`), con `role="region" aria-label="Herramientas de la página"`.
5. **Contenedor principal único**: `<main id="contenido" tabindex="-1" class="lmd-page ...">` (abierto con `lmd_main_open()`, cerrado con `lmd_main_close()`).
6. **Cabecera de contenido (`<header class="page-header">`)**:
   - `<h1>` único en la página (coincide con el título de la página e ítem de menú).
   - **Resumen introductorio**: `<p class="lead lmd-page-summary">` de máximo 40 palabras en voz activa.
   - **Metadatos de vigencia y origen** (`.lmd-page-meta`): `Última actualización: <time datetime="AAAA-MM-DD">{d de mes de AAAA}</time>` (via `lmd_time()`) + `Fuente: {área responsable o documento}` (con enlace si aplica).
   - *Variante por familia:* Familia 1 añade bloque `Quién lo mantiene` al cierre de contenido; Familia 5 sustituye o complementa con bloque destacado `Versión, vigencia y unidad aprobadora`; Familia 4 (entrada individual) sustituye resumen/fuente genérica por fila `Fecha · Lugar · Fuente o autoría`.
7. **Cuerpo específico de la familia** (encabezados `<h2>` y `<h3>` en orden jerárquico estricto, sin saltos).
8. **Bloque `Documentos para descargar`** (`.lmd-downloads`, condicional): solo se renderiza si la página tiene archivos asociados. Cada ítem muestra enlace descriptivo con formato, peso y fecha: `Descargar {nombre} ({TIPO}, {tamaño}, publicado el {fecha})`.
9. **Bloque `Páginas relacionadas`** (`.lmd-related-pages`, condicional): 2 a 4 enlaces o tarjetas descriptivas (si hay < 2 válidas publicadas, se omite). Cero textos genéricos ("clic aquí", "leer más").
10. **Canal de corrección** (`.lmd-correction-banner`, condicional): enlace configurable desde WordPress que apunta por defecto a la página **`Contacto`** (o a `mailto:info@lmd.gob.do` si no hay página asignada): *"¿Hay algo incorrecto en esta página? Avísenos mediante la página de Contacto."* Se oculta únicamente si no existe página de Contacto ni correo configurado.
11. **Pie SDD** (`footer-light.php` del tema hijo / `footer.php`): la columna **`INFÓRMESE`** muestra todos los enlaces asignados y publicados de `enlaces_legales.*` en este orden exacto: `Términos de uso`, `Política de privacidad`, `Política de cookies`, `Preguntas frecuentes`, `Mapa del sitio`, `Accesibilidad` (`Declaración de accesibilidad`, solo cuando deje de estar en borrador tras pruebas reales) y `Cómo publicamos los datos`. Cualquier ítem sin página publicada/asignada se omite por completo (`0` `href="#"`). `Preferencias de privacidad` solo se muestra cuando el banner de consentimiento (ADR 007) esté activo.

### 2.2 Wireframes ASCII — Anatomía común

#### Escritorio (1280 px)
```text
┌───────────────────────────────────────────────────────────────────────────────────────┐
│ [Saltar al contenido] (visible solo con foco, esquina sup. izq.)                      │
│ ▣ Un sitio oficial del Gobierno de la República Dominicana · ¿Cómo saberlo? ▾        │
├───────────────────────────────────────────────────────────────────────────────────────┤
│ [Logo LMD]                         (Buscar en el portal…)[🔍]   [▦]  [🇩🇴 ▾]          │
├───────────────────────────────────────────────────────────────────────────────────────┤
│ Inicio   Sobre nosotros ⌄   Servicios ⌄   Transparencia ↗   Noticias   Contacto      │
└───────────────────────────────────────────────────────────────────────────────────────┘
┌───────────────────────────────────────────────────────────────────────────────────────┐
│ .lmd-migas:  Inicio  ›  Sobre nosotros  ›  {Página actual}                            │
├───────────────────────────────────────────────────────────────────────────────────────┤
│ .lmd-toolbar:  [🖨 Imprimir] [📄 PDF] [✉ Correo]   Texto: [A][A+][A++]  [◐ Contraste] │
└───────────────────────────────────────────────────────────────────────────────────────┘
<main id="contenido" tabindex="-1" class="lmd-page">
  .container (max-width: 1330px; lectura editorial max-width: 72ch cuando no hay grilla)
  ┌───────────────────────────────────────────────────────────────────────────────────┐
  │ H1  {Título único de la página}                                                   │
  │ .lead  {Resumen claro en voz activa, máximo 40 palabras.}                         │
  │ .lmd-page-meta  Última actualización: 21 de noviembre de 2026 · Fuente: {Área}    │
  ├───────────────────────────────────────────────────────────────────────────────────┤
  │                                                                                   │
  │   [ Cuerpo específico de la Familia 1 / 2 / 3 / 4 / 5 ]                           │
  │                                                                                   │
  ├───────────────────────────────────────────────────────────────────────────────────┤
  │ H2 Documentos para descargar  (solo si hay archivos)                              │
  │ ┌───────────────────────────────────────────────────────────────────────────────┐ │
  │ │ 📄 Descargar {Nombre del documento} (PDF, 1,2 MB, publicado el 21 nov. 2026)  │ │
  │ └───────────────────────────────────────────────────────────────────────────────┘ │
  ├───────────────────────────────────────────────────────────────────────────────────┤
  │ H2 Páginas relacionadas  (2 a 4 tarjetas en .row)                                 │
  │ ┌─────────────────────┐ ┌─────────────────────┐ ┌─────────────────────┐           │
  │ │ {Nombre página 1} → │ │ {Nombre página 2} → │ │ {Nombre página 3} → │           │
  │ └─────────────────────┘ └─────────────────────┘ └─────────────────────┘           │
  ├───────────────────────────────────────────────────────────────────────────────────┤
  │ ⓘ ¿Hay algo incorrecto en esta página? Avísenos mediante la página de Contacto.     │
  └───────────────────────────────────────────────────────────────────────────────────┘
</main>
[ Pie SDD: logo Gob. + Conócenos · Contáctenos · Búscanos · Infórmese + Sellos + Redes ]
```

#### Móvil (320 px)
```text
┌──────────────────────────────┐
│ [Saltar al contenido]        │
│ ▣ Sitio oficial Gob. RD… ▾   │
├──────────────────────────────┤
│ [Logo ≤116px]      [🔍] [≡]  │
└──────────────────────────────┘
┌──────────────────────────────┐
│ Inicio › Sobre nosotros ›    │ (migas envuelven en múltiples líneas,
│ {Título largo que envuelve}  │  min-width:0; overflow-wrap:anywhere)
├──────────────────────────────┤
│ .lmd-toolbar (flex-wrap)     │
│ [🖨 Imprimir] [📄 PDF]       │ (cada botón ≥ 44×44 px)
│ [✉ Correo]                   │
│ Tamaño del texto:            │
│ [A] [A+] [A++]               │ (aria-pressed="true/false")
│ [◐ Alto contraste]           │ (aria-pressed="true/false")
└──────────────────────────────┘
<main id="contenido">
  H1 {Título de la página}
  .lead {Resumen ≤ 40 palabras}
  Última actualización: {fecha}
  Fuente: {Área responsable}
  ────────────────────────────
  [ Cuerpo apilado a 1 columna ]
  ────────────────────────────
  H2 Documentos para descargar
  • 📄 Descargar {nombre}
    (PDF, 1,2 MB, 21 nov. 2026)
  ────────────────────────────
  H2 Páginas relacionadas
  [ Tarjeta 1 (100% ancho) ]
  [ Tarjeta 2 (100% ancho) ]
  ────────────────────────────
  ⓘ ¿Hay algo incorrecto en esta página?
    Avísenos mediante la página de Contacto.
</main>
```

### 2.3 Especificación de `toolbar.php`, escala de texto, alto contraste e impresión

- **Controles de `toolbar.php` (5 utilidades exactas):**
  1. `Imprimir` (`<button type="button">` con `<i class="ri-printer-line" aria-hidden="true"></i>` + texto `Imprimir`): invoca `window.print()`.
  2. `Guardar como PDF` (`<button type="button">` con `<i class="ri-file-pdf-line" aria-hidden="true"></i>` + texto `PDF` y `aria-label="Guardar como PDF"`): invoca `window.print()` (decisión DS-15, sin generación PDF en servidor).
  3. `Enviar por correo` (`<a href="mailto:?subject=…&body=…">` con `<i class="ri-mail-line" aria-hidden="true"></i>` + texto `Correo` y `aria-label="Enviar por correo"`): asunto = título de página, cuerpo = título + URL canónica.
  4. `Tamaño de texto` (`<div role="group" aria-label="Tamaño del texto">`): botones `A` (`aria-label="Texto normal"`, 100%), `A+` (`aria-label="Texto grande"`, 112.5%) y `A++` (`aria-label="Texto muy grande"`, 125%) con `aria-pressed="true|false"` e icono `<i class="ri-check-line" aria-hidden="true"></i>` en el botón activo.
  5. `Alto contraste` (`<button type="button" aria-pressed="false">` con `<i class="ri-contrast-line" aria-hidden="true"></i>` + texto `Alto contraste`).
- **Región viva y persistencia:** `<span class="visually-hidden" role="status" aria-live="polite">` anuncia `"Tamaño de texto: grande."`, `"Alto contraste activado."`, etc. Preferencias guardadas en `localStorage` bajo la clave `lmd.pref.v1` (sin cookies) y aplicadas mediante script en `<head>` antes del primer pintado vía `html[data-lmd-text-size="normal|grande|muy-grande"]` y `html[data-lmd-contrast="alto"]` para evitar parpadeo (FOUC).
- **Sin JS:** el enlace `Enviar por correo` permanece utilizable; los botones que dependen de JS (`Imprimir`, `PDF`, `A/A+/A++`, `Alto contraste`) se ocultan con clase `.lmd-js-only` controlada mediante `no-js` / `js` en `<html>` para no mostrar controles inertes.
- **Escala tipográfica sin rotura a 320 px ni zoom 200 %:**
  - `html[data-lmd-text-size="grande"] { font-size: 112.5%; }` (18 px base sobre unidades `rem` de contenido).
  - `html[data-lmd-text-size="muy-grande"] { font-size: 125%; }` (20 px base).
  - Todas las cajas internas de las familias 1–5 evitan `height` fijo, `white-space: nowrap` en párrafos/botones largos y usan `min-height`, `flex-wrap: wrap`, `overflow-wrap: anywhere` y `min-width: 0` en columnas flex/grid.
- **Modo alto contraste (`html[data-lmd-contrast="alto"]`):**
  - Lienzo y tarjetas: `background-color: #000000 !important; color: #ffffff !important; border-color: #ffffff !important;`
  - Enlaces, foco visible, botón activo de barra y acentos interactivos: `#ffba00` (`--color-orange` de `components.css`); texto sobre fondo `#ffba00` siempre `#000000` (ratio 12,28:1).
  - Resaltado `<mark>` y chips de estado: fondo `#ffba00`, texto `#000000`.
  - Títulos de error: `#ffffff` sobre `#000000` (21:1) con borde izquierdo `4px solid #dc052d` (4,10:1 sobre negro, cumple WCAG 1.4.11).
- **Hoja de impresión (`@media print`):**
  - Se ocultan (`.d-print-none` / reglas `@media print`): `official-header`, `header.header-light`, `.lmd-toolbar`, filtros de archivo/búsqueda, paginación, reproductores `<audio>`, botones de acción interactivos, banner de consentimiento, iconos sociales y pie extenso (`.footer-top`, `.footer-nortic`, `.follow-icons`).
  - Se conservan visibles y limpios: `.lmd-print-header` (logo LMD + nombre legal), `.lmd-migas` compacta, `<main>` en blanco y negro (`#000000` sobre `#ffffff`), tablas con `thead { display: table-header-group; }`, filas y tarjetas con `break-inside: avoid;`, URLs visibles tras enlaces externos/descargas (`a[href^="http"]::after { content: " (" attr(href) ")"; font-size: 0.85em; }`) y pie mínimo de impresión (`.lmd-print-footer` con nombre institucional, teléfono, correo y URL canónica).

### 2.4 Alineación de las 5 plantillas temáticas existentes, `search.php` y pantallas de estado

| Plantilla actual (`Development`) | Ajustes de alineación a Familia 0 |
|---|---|
| `page-templates/plantilla-contacto.php` | Ya llama `lmd_breadcrumbs()` y `lmd_toolbar()`. Añadir bajo `<h1>`: resumen `.lead` (ya usa `contact_intro`) y `.lmd-page-meta` (`Última actualización` + `Fuente`). En la grilla `.lmd-contact-channels`, añadir soporte para **apartado postal** y **línea de atención ciudadana** (ocultos si vacíos). Si el editor incluye mapa embebido, acompañar con bloque de **alternativa textual** (dirección exacta, referencias de acceso y enlace al mapa). Cerrar con `Páginas relacionadas` y `Canal de corrección`. |
| `page-templates/plantilla-transparencia.php` | Ya llama `lmd_breadcrumbs()` y `lmd_toolbar()`. Añadir `.lmd-page-meta` bajo `tp_intro`, mantener intactos los 4 pilares y el enlace externo anunciado a `/transparencia/` (Joomla, sin mutar URLs A3), añadir `Páginas relacionadas` y `Canal de corrección`. |
| `page-templates/plantilla-carta-compromiso.php` | Ya llama `lmd_breadcrumbs()` y `lmd_toolbar()`. Añadir `.lmd-page-meta`, bloque de **resumen textual de compromisos** editable antes del shortcode `[lmd_carta_compromiso]` y enlace destacado descriptivo hacia `/sobre-nosotros/carta-compromiso-al-ciudadano/reportes/` (Familia 3A) para evitar duplicidad de reportes. Cerrar con `Páginas relacionadas` y `Canal de corrección`. |
| `page-templates/plantilla-preguntas-frecuentes.php` | Ya llama `lmd_breadcrumbs()` y `lmd_toolbar()`. Añadir `.lmd-page-meta`, soporte visual para agrupación temática mediante `<h2>` previos a los bloques `.lmd-faq details`, `Páginas relacionadas` y `Canal de corrección`. |
| `page-templates/plantilla-mapa-del-sitio.php` | Ya llama `lmd_breadcrumbs()` y `lmd_toolbar()`. Añadir `.lmd-page-meta`, una columna/sección `Información del portal` listando las páginas legales publicadas configuradas en `enlaces_legales.*`, y verificar que omita categorías vacías/residuales (`hide_empty => true`) y páginas sin publicar. |
| `search.php` | Ya llama `lmd_breadcrumbs()` y `lmd_toolbar()`. Alinear con [[UX - seo-busqueda-y-mapa-del-sitio]]: `<form role="search">` con `required` y `maxlength="100"`, conteo `role="status"`, filtros por tipo como enlaces (`Todo`, `Páginas`, `Noticias`, `Servicios`) con `aria-current="page"`, resaltado `<mark>` compatible con alto contraste, estado de consulta vacía (`noindex`) y estado sin resultados con 2 sugerencias + enlaces a Directorio/Territorio y Mapa del sitio. |
| `404.php` + 4 plantillas de `estado.php` (`503`, `403`, `410`, `Gracias`) | Se mantienen intactas en diseño compacto centrado **sin** `toolbar.php`, **sin** bloques de descargas ni páginas relacionadas y conservando sus códigos HTTP y cabeceras `noindex, nofollow`. |
| Pie SDD (`child/footer.php` y pies del padre) y rutas comunitarias | La columna `INFÓRMESE` imprime los enlaces publicados/asignados de `enlaces_legales.*` en el orden: `Términos de uso`, `Política de privacidad`, `Política de cookies`, `Preguntas frecuentes`, `Mapa del sitio`, `Accesibilidad` (solo publicada) y `Cómo publicamos los datos` (omitiendo ítems sin publicar; `Preferencias de privacidad` solo con consentimiento ADR 007 activo). En navegación/rutas: `/extensiones/` se retira en producción (Nivel 3) y `/foro/` se mantiene (unificando `/Comunidad/Foro/` → `/foro/`). |

---

## 3. Familia 1 — Institucional ("Sobre nosotros", A2 4.02.a)

Todas las subvariantes de Familia 1 añaden, justo antes de `Páginas relacionadas`, el bloque común **Quién mantiene esta página** (`.lmd-page-maintainer`): caja ligera `#f4f6f9` con borde izquierdo `4px solid #002d5d`, icono `ri-shield-check-line`, nombre del área responsable y fecha de verificación en `<time>`.

### 3.1 Subvariante 1A — Página madre `Sobre nosotros` (`/sobre-nosotros/`)

- **Estructura:** Cabecera común (`H1` "Sobre nosotros", resumen ≤ 40 palabras, metadatos) + grilla Bootstrap de tarjetas (`.row .lmd-card-info`) listando automáticamente las subpáginas publicadas hijas de `Sobre nosotros` (excluye borradores/pendientes).
- **Cada tarjeta contiene:** icono temático decorativo (`aria-hidden="true"`), `<h2>` (estilo `.h5`) con título enlazado a la subpágina, frase descriptiva corta (extracto editorial) y pie de tarjeta con enlace descriptivo (ej. `Ir a ¿Quiénes somos?` o `Consultar el organigrama`).
- **Desktop (1280 px):** 3 columnas (`col-lg-4 col-md-6 mb-4`). **Móvil (320 px):** 1 columna (`col-12`).

```text
Desktop 1280px (Familia 1A)
H1 Sobre nosotros
.lead Conozca qué es la Liga Municipal Dominicana (LMD), cómo se organiza, qué leyes la rigen y quién la dirige.
Última actualización: 21 de noviembre de 2026 · Fuente: Dirección de Comunicaciones
┌──────────────────────┐ ┌──────────────────────┐ ┌──────────────────────┐
│ H2 ¿Quiénes somos?   │ │ H2 Historia          │ │ H2 Organigrama       │
│ Misión, visión,      │ │ Cómo nació la LMD y  │ │ Estructura orgánica  │
│ valores y funciones. │ │ los hitos clave.     │ │ en texto y PDF.      │
│ Ir a ¿Quiénes somos? │ │ Consultar Historia → │ │ Ver Organigrama →    │
└──────────────────────┘ └──────────────────────┘ └──────────────────────┘
┌──────────────────────┐ ┌──────────────────────┐ ┌──────────────────────┐
│ H2 Subsecretarías    │ │ H2 Conoce al Sec. Gral.│ │ H2 Marco legal       │
...
[ Quién mantiene esta página ] · [ Páginas relacionadas ] · [ Canal de corrección ]
```

### 3.2 Subvariante 1B — Institucional editorial (`¿Quiénes somos?`, `Historia`, `Subsecretarías`, `Himno`, `Dependencias` condicional)

Reemplaza a `page-quienes-somos.php` por una plantilla editorial común alimentada desde el editor/campos de WordPress (0 textos de "Contenido en Actualización" o relleno).

- **Patrones modulares dentro de 1B:**
  1. **`¿Quiénes somos?`**:
     - `H2 ¿Qué es la LMD?` + `H2 Qué hacemos por los gobiernos locales` (lista `.lmd-custom-list`).
     - Bloques de **Misión**, **Visión** y **Valores**: cada bloque oficial (`blockquote` o `.card` con borde izquierdo `#002d5d`) puede acompañarse inmediatamente debajo de un recuadro suave `#f4f6f9` titulado **"En pocas palabras"** para la versión de lectura fácil.
     - `H2 Dónde estamos`: dirección física + enlace descriptivo a Contacto.
     - **Fotografía oficial de la sede:** `<figure>` con `<img>` (`width`, `height`, `alt` descriptivo real) y `<figcaption>` (`Sede de la LMD, Santo Domingo. Foto: {autoría}, {fecha}`).
  2. **`Historia`**:
     - Línea de tiempo cronológica accesible en `<ol class="lmd-timeline list-unstyled">`: cada `<li>` muestra el año/período destacado en insignia `#002d5d` (texto `#ffffff`), `<h3>` con el hito, párrafo de 1–2 frases y nota `Fuente: {documento}`.
     - Sin líneas verticales posicionadas con píxeles fijos que rompan a 320 px: en móvil se apilan año → hito → fuente en una columna limpia con borde izquierdo `3px solid #002d5d`.
  3. **`Subsecretarías`**:
     - Lista vertical de fichas o tarjetas amplias (1 columna editorial o 2 en escritorio según extensión), cada una con `<h2>` nombre de la subsecretaría, objetivo, funciones (`<ul>`), titular/responsable, teléfono `tel:` / correo `mailto:` y fuente.
  4. **`Himno`**:
     - `H2 Letra oficial` en texto real estructurado por estrofas y coro (nunca solo imagen).
     - `H2 Audio oficial` (si existe archivo de audio): reproductor nativo `<audio controls preload="metadata">` (sin `autoplay`, sin bucle automático), acompañado de duración/intérprete y enlace `Descargar audio del himno ({MP3/OGG}, {tamaño}, publicado el {fecha})`. Si no hay audio aprobado, el bloque de reproductor se omite.
  5. **`Dependencias` (soporte condicional — omitida del menú actual):**
     - Decisión cerrada (2026-12-07): **`ICAM` es un servicio interno** (permanece en Familia 2B, `/servicios/icam/`), por lo que **`Dependencias` se omite del menú actual**. La plantilla `1B` conserva el soporte reutilizable únicamente para el caso futuro en que se confirmen organismos bajo supervisión y control (mostrando en `.card` nombre, descripción y funciones principales, dirección física, teléfono `tel:` y enlace externo anunciado).

```text
Móvil 320px (1B - Historia / Himno / Quiénes somos)
H1 ¿Quiénes somos?
.lead {resumen ≤ 40 palabras}
Última actualización: … · Fuente: …
────────────────────────────────
H2 Misión
┃ "{Texto oficial íntegro}"
┌ En pocas palabras ───────────┐
│ {Versión de lectura fácil}   │
└──────────────────────────────┘
H2 Sede principal
[ Foto sede (100% ancho, h:auto) ]
Pie: Sede de la LMD. Foto: …
────────────────────────────────
[ Quién mantiene esta página ]
```

### 3.3 Subvariante 1C — Perfil de Máxima Autoridad (`Conoce al Secretario General`)

- **Cargo oficial confirmado y título configurable:** Decisión cerrada (2026-12-07): el cargo oficial es **`Secretario General`** y existe una **página única** en `/sobre-nosotros/conoce-al-secretario-general/`. La plantilla conserva el campo de título configurable (valor confirmado por defecto: `Secretario General`), de modo que `<h1>` renderiza `"Conoce al Secretario General"` (o `"Conoce al {Título}"` si cambiara), sincronizado con el último ítem de `migas.php` (`Inicio › Sobre nosotros › Conoce al Secretario General`).
- **Bloque superior de perfil (`.lmd-authority-profile`):**
  - Desktop (1280 px): 2 columnas (`col-md-4` para `<figure>` de fotografía oficial vertical/cuadrada con `width`, `height`, `alt` y `<figcaption>` con nombre y pie; `col-md-8` para nombre completo, cargo oficial `Secretario General`, período vigente `2025-2029` y bloque destacado `<h2>Mensaje del Secretario General</h2>`).
  - Móvil (320 px): fotografía centrada arriba (máx. 260 px de ancho, `height: auto`) y mensaje debajo.
- **Semblanza estructurada:** `<h2>Semblanza</h2>` seguida de `<h3>` ordenados (`Formación`, `Cargo actual`, `Experiencia`, `Reconocimientos`), omitiendo cualquier `<h3>` cuyo campo esté vacío.
- **Cierre:** `Última actualización`, `Fuente` (Despacho / Comunicaciones), `Quién lo mantiene`, `Documentos` (si aplica), `Páginas relacionadas` y `Canal de corrección`.

### 3.4 Subvariante 1D — Organigrama accesible y descargable (`/sobre-nosotros/organigrama/`)

Combina obligatoriamente una representación textual semántica, descarga oficial verificada y el visor gráfico D3 existente como mejora progresiva (nunca al revés, eliminando los 49 `<h2>` planos y "Contenido en Actualización"):

1. **Bloque 1 — Descarga oficial del Organigrama (arriba o junto al resumen):**
   - Si existe PDF oficial cargado en WordPress: caja destacada `#f4f6f9` con borde `#002d5d`, botón primario `.btn.btn-blue` con enlace descriptivo completo: `Descargar el organigrama oficial (PDF, {tamaño}, aprobado el {fecha})` y texto de instancia aprobadora (`Aprobado por: {unidad/resolución}`).
   - Si no hay PDF cargado: se omite el botón (cero `href="#"`).
2. **Bloque 2 — Estructura jerárquica en texto accesible (siempre visible, sin JS):**
   - `<h2>Estructura jerárquica institucional</h2>`.
   - Lista HTML anidada `<ul class="lmd-org-tree">` (hasta 3 niveles de profundidad desde el CPT `lmd_organigrama` publicado).
   - Cada nodo `<li>` muestra el nombre de la unidad orgánica (en `<strong>`), cargo y titular si están publicados, y un `<details class="lmd-org-details">` nativo (`<summary>Ver funciones y dependencia de {Unidad}</summary>`) con objetivo, dependencia y funciones sin depender de JavaScript ni de offcanvas.
3. **Bloque 3 — Visor gráfico interactivo (`[lmd_organigrama]`, mejora progresiva):**
   - Se muestra dentro de `<section aria-labelledby="lmd-org-visual-title">` con `<h2>Visor gráfico del organigrama</h2>` y nota introductoria (`"Si utiliza teclado o lector de pantalla, puede consultar la estructura completa en la lista superior."`).
   - Envoltorio `.lmd-js-only`: si JS está deshabilitado, este bloque se oculta limpiamente y permanece la lista textual completa.
   - Botones de control (`Centrar`, `Acercar`, `Alejar`, `Pantalla completa`) con `aria-label` explícito y área táctil mínima `44 x 44 px`. Cualquier fotografía de titular en nodos/offcanvas usa `alt` descriptivo o `alt=""` si el nombre ya está en el texto inmediato.

---

## 4. Familia 2 — Servicios (A2 4.02.b)

### 4.1 Subvariante 2A — Catálogo de Servicios (`/servicios/`, `archive-service.php`)

- **Anatomía común:** `migas.php` (`Inicio › Servicios`), `toolbar.php`, `<h1>Servicios</h1>`, resumen ≤ 40 palabras, `.lmd-page-meta`.
- **Agrupación editorial:** secciones `<h2>` por categoría (`Sistemas para la gestión municipal`, `Capacitación` —donde permanece **`ICAM`** en `/servicios/icam/` como servicio interno—, `Asistencia técnica y legal`, `Trámites`). Solo se imprimen categorías que tengan al menos 1 ficha completa publicada.
- **Tarjeta de servicio en catálogo:**
  - `.card.h-100.lmd-card-info`: título `<h3>` con enlace al detalle (`single-service.php`), línea `Dirigido a: {público objetivo}`, resumen breve (≤ 22 palabras), fecha `Actualizado: <time>` y enlace inferior descriptivo `Ver requisitos y pasos de {Nombre}` (44 px alto mínimo).
  - **Regla de completitud (CA-22):** ninguna ficha con campos obligatorios vacíos (sin justificación `"No aplica porque {motivo}"`) se lista en el catálogo.
- **Accesos complementarios del ecosistema municipal:** sección `<h2>Herramientas y portales municipales</h2>` con enlaces descriptivos hacia `Directorio de ayuntamientos y juntas` (`/servicios/directorio/`), `Visor SIG municipal (se abre en una pestaña nueva)` y `Carta Compromiso al Ciudadano`.
- **Estado vacío:** si no hay servicios publicados completos, se muestra `.lmd-empty-state` sobrio (`"Actualmente no hay fichas de servicios publicadas para consulta pública. Puede comunicarse con Atención al Ciudadano en {correo/teléfono}."`).

### 4.2 Subvariante 2B — Ficha de Servicio NORTIC A5 (`single-service.php`)

Diseñada para que cualquier persona encuentre **requisitos y costo en ≤ 3 clics** (A2 5.04.1) y cubra los **15 campos oficiales de NORTIC A5 / A2 4.02.b.i** + Base legal, Fecha y Fuente:

```text
Desktop 1280px (Familia 2B - Ficha de Servicio NORTIC A5)
Inicio › Servicios › {Nombre formal del servicio}
[Imprimir] [PDF] [Correo]   Texto [A][A+][A++]   [Alto contraste]
┌─────────────────────────────────────────────────────────────────────────────────────┐
│ H1  {1. Nombre formal del servicio}                                                 │
│     También conocido como: {2. Nombre coloquial}  (solo si aplica)                  │
│ .lead  {3a. Descripción / Resumen ≤ 40 palabras}                                    │
│ Última actualización: <time> · Fuente: {Área responsable}                           │
└─────────────────────────────────────────────────────────────────────────────────────┘
┌ col-12 col-lg-8 ──────────────────────────┐ ┌ col-12 col-lg-4 (sticky opcional) ────┐
│ H2 Qué es                                 │ │ H2 Datos clave del servicio           │
│ {3b. Descripción ampliada}                │ │ <dl class="lmd-service-dl">           │
│                                           │ │  <dt>5. Área responsable</dt><dd>…</dd>│
│ H2 A quién va dirigido                    │ │  <dt>6. Contactos del área</dt>       │
│ {4. Público objetivo real}                │ │      <dd>Tel · Correo</dd>            │
│                                           │ │  <dt>9. Horario de prestación</dt>    │
│ H2 Requisitos                             │ │  <dd>…</dd>                           │
│ <ul>                                      │ │  <dt>10. Costo</dt><dd>Gratuito / RD$…│
│  <li>7. Requisito 1</li>                  │ │  <dt>11. Tiempo de respuesta</dt>     │
│  <li>7. Requisito 2</li>                  │ │  <dd>…</dd>                           │
│ </ul>                                     │ │  <dt>12. Tiempo de realización</dt>   │
│                                           │ │  <dd>…</dd>                           │
│ H2 Cómo se solicita                       │ │  <dt>13. Canales</dt><dd>…</dd>       │
│ <ol class="lmd-steps-list">               │ │ </dl>                                 │
│  <li>8. Paso 1 (acción concreta)</li>     │ │ ┌ 14. Acceder al servicio ──────────┐ │
│  <li>8. Paso 2 (acción concreta)</li>     │ │ │ [ Acceder a {Plataforma} ↗ ]      │ │
│ </ol>                                     │ │ │ (se abre en una pestaña nueva)    │ │
│                                           │ │ └───────────────────────────────────┘ │
│ H2 Base legal                             │ │  * Si NO está en línea: aviso claro   │
│ {Norma + enlace a Marco legal}            │ │    sin botón roto ni "Próximamente"   │
│                                           │ └───────────────────────────────────────┘
│ H2 Más información                        │
│ {15. Información adicional}               │
└───────────────────────────────────────────┘
[ Documentos para descargar ] · [ Páginas/Servicios relacionados ] · [ Canal corrección ]
```

- **Reglas visuales de 2B:**
  - En **móvil (320 px)** la columna `<dl class="lmd-service-dl">` (Datos clave + Acceso al servicio) se coloca en el orden natural del documento **o** inmediatamente tras `A quién va dirigido` / `Cómo se solicita` sin usar `order` CSS que rompa el orden de Tab (WCAG 1.3.2 / 2.4.3). En HTML: columna principal primero (`Qué es`, `A quién va dirigido`, `Requisitos`, `Cómo se solicita`, `Base legal`, `Más información`) y tarjeta lateral `Datos clave y acceso` en `col-lg-4` a la derecha en escritorio y debajo de los pasos en móvil; o bien colocar un bloque resumen superior `Costo · Tiempo · Canal` sin reordenar con CSS `order`. Se recomienda mantener el orden DOM = orden visual en móvil (`Requisitos` → `Cómo se solicita` → `Datos del servicio y Acceso`) y dos columnas `col-lg-8` / `col-lg-4` en escritorio (`>= 992px`), ya que el costo/tiempo/acceso queda visible arriba a la derecha en escritorio y justo tras los pasos en móvil.
  - Si un campo no tiene plataforma en línea (campo 14), se muestra un aviso `.lmd-notice-info` (`background: #fef3c7; color: #92400e; border-left: 4px solid #92400e`): `"Este servicio todavía no está disponible en línea. Puede solicitarlo en: {canal}."` (prohibido `"Próximamente"`).
  - Si campo 7 no exige documentos: `"Este servicio no requiere documentos."` en párrafo claro.

### 4.3 Subvariante 2C — Página dedicada `Directorio de ayuntamientos y juntas` (`/servicios/directorio/`)

Reutiliza exactamente el componente interactivo WAI-ARIA 1.2 de portada (`lmd/v1/directorio` + `home-portal.js` / módulo compartido de directorio) sin duplicar endpoints ni alterar su comportamiento validado:

- **Estructura en `<main>`:**
  1. Cabecera común: `H1 Directorio de ayuntamientos y juntas`, resumen ≤ 40 palabras, `.lmd-page-meta`.
  2. **Bloque instructivo breve** (A2 2.01.i.i): 2–3 líneas claras antes del formulario (`"1. Seleccione una provincia o deje 'Todas las provincias'. 2. Escriba al menos 2 letras del municipio o junta. 3. Elija una entidad de la lista para abrir su ficha oficial en Municipalidad en tus Manos."`).
  3. **Panel del buscador (`#003670` / `#002d5d` sobre fondo claro `#ffffff`):**
     - Selector `<select id="lmd-select-provincia">` (48 px alto).
     - Combobox `<input type="search" role="combobox">` (48 px alto, `16px` fuente para evitar zoom en iOS) + botón Limpiar `44 x 44 px` visible al escribir.
     - **Diferencia clave respecto a portada:** en la página dedicada `/servicios/directorio/`, el contenedor de resultados (`role="listbox"` + región de estado `role="status"` / `role="alert"` + botón `Ver más resultados`) se expande **en flujo normal** (`position: static`) debajo del formulario dentro de su tarjeta blanca, nunca flotando sobre texto inferior ni provocando recorte en 320 px.
  4. **Atribución y enlaces de respaldo debajo del buscador:**
     - `Fuente de los datos: Municipalidad en tus Manos (municipalidadentusmanos.gob.do)` con enlace externo anunciado.
     - Enlace descriptivo al `Visor SIG municipal (se abre en una pestaña nueva)` (si configurado).
     - Canal de corrección específico para datos territoriales erróneos.
- **Estados completos:** hereda exactamente los estados definidos en [[UX - integridad-de-datos-sellos-y-directorio]] §4.2 (vacío inicial, cargando con `aria-busy="true"` y esqueleto estático sin animación, resultados con conteo, sin resultados con botón `"Buscar en todas las provincias"`, copia guardada con chip `"Mostrando la última consulta guardada el {fecha}."`, error 503/429 con `role="alert"` + botón `Reintentar` + correo sin nombres ficticios, sin conexión, y fallback sin JS ocultando el combobox y dejando visible el enlace a METM).

---

## 5. Familia 3 — Catálogos documentales y Datos abiertos

### 5.1 Subvariante 3A — Catálogo tabular (`Marco legal` y `Reportes de Carta Compromiso`)

- **Controles de filtro accesible (sin cambio de contexto WCAG 3.2.2):**
  - Barra horizontal envolvente (`flex-wrap: wrap; gap: 8px`) de enlaces o botones (`min-height: 44px; padding: 8px 16px; border-radius: 50px` alineado a `.carta-years` de `carta-compromiso.css`):
    - En `Marco legal`: `Todos`, `Leyes`, `Decretos`, `Resoluciones`, `Reglamentos`, `Normas`, `Políticas`, `Acuerdos`, `Convenios` (ocultando tipos sin normas publicadas).
    - En `Reportes de Carta Compromiso`: `Todos` + años publicados (`2026`, `2025`, etc.).
  - Si funcionan por URL (`?tipo=ley` / `?anio=2026`), son `<a>` con `aria-current="page"` en el activo; si filtran en cliente sobre la tabla ya cargada, son `<button type="button" aria-pressed="true|false">` + región `role="status"` que anuncia `"Mostrando {n} documentos."`. Nunca `<select>` con `onchange` automático.
- **Tabla semántica (Desktop ≥ 641 px):**
  - `<table class="table lmd-data-table">` con `<caption>` visible o `visually-hidden` descriptivo y `<th scope="col">` en `<thead>` con fondo `#002d5d` y texto `#ffffff` (13,68:1).
  - **Columnas de `Marco legal`** (agrupado/ordenado de más reciente a más antiguo): `Tipo`, `Número y año`, `Título oficial`, `Promulgación`, `Resumen`, `Vigencia`, `Fuente`, `Descarga`.
  - **Columnas de `Reportes de Carta Compromiso`** (una sola fila por informe único, eliminando la duplicación actual): `Período`, `Informe`, `Fecha de publicación`, `Descripción`, `Descarga y anexos`.
  - Cada enlace de descarga incluye texto completo: `Descargar {nombre} ({TIPO}, {tamaño}, publicado el {fecha})` (y para anexos en la misma celda, cada anexo con su propio nombre, formato, tamaño y fecha).
- **Reflujo a tarjetas apiladas (`≤ 640 px` / `320 px`):**
  - La tabla **no** usa scroll horizontal forzado que corte celdas en 320 px: mediante CSS `@media (max-width: 640px)`, `thead` se oculta visualmente (`.visually-hidden` accesible), cada `<tr>` se convierte en tarjeta (`display: block; border: 1px solid #e2e8f0; border-radius: 8px; padding: 12px; margin-bottom: 12px; background: #ffffff;`), y cada `<td>` se muestra en bloque (`display: flex; flex-direction: column; gap: 2px; padding: 6px 0; border-bottom: 1px solid #f4f6f9;`) precedido por `td::before { content: attr(data-label); font-weight: 600; font-size: 0.75rem; color: #002d5d; text-transform: uppercase; }`. Resultado: **0 px de desborde horizontal** a 320 px.
- **Sección complementaria en `Marco legal` (CA-28):** bajo la tabla, bloque `"Base legal en el Portal de Transparencia"` con enlace externo anunciado en pestaña nueva hacia `/transparencia/index.php/base-legal` (sin alterar rutas de Joomla).

```text
Móvil 320px (3A - Tabla convertida a tarjetas apiladas)
H1 Marco legal
Filtros: [Todos] [Leyes] [Decretos] [Resoluciones]  (flex-wrap, ≥44px alto)
┌────────────────────────────────────┐
│ TIPO: Ley                          │
│ NÚMERO Y AÑO: Ley No. 176-07       │
│ TÍTULO: Ley del Distrito Nacional… │
│ PROMULGACIÓN: 17 de julio de 2007  │
│ RESUMEN: Regula la organización…   │
│ VIGENCIA: Vigente                  │
│ FUENTE: Consultoría Jurídica       │
│ DESCARGA:                          │
│ [ 📄 Descargar Ley 176-07          │
│   (PDF, 1,4 MB, pub. 17 jul 2007)] │
└────────────────────────────────────┘
```

### 5.2 Subvariante 3B — `Datos abiertos` y `Cómo publicamos los datos`

#### `Datos abiertos` (`/datos-abiertos/`)
- **Ubicación en navegación (decisión cerrada 2026-12-07):** bajo **`Servicios` (nivel II del menú principal)**, reforzado desde la tarjeta de portada y desde `plantilla-transparencia.php`, sin tocar `/transparencia/` (Joomla).
1. **Cabecera común:** `H1 Datos abiertos de la LMD`, resumen ≤ 40 palabras, `.lmd-page-meta`.
2. **H2 Conjuntos de datos publicados en datos.gob.do:**
   - Tabla responsiva `.lmd-data-table` (con conversión a tarjetas a `≤ 640 px`) con columnas: `Conjunto`, `Qué contiene`, `Período`, `Formatos` (CSV, XLSX, ODS), `Licencia` (ODbL), `Actualización` (`<time>`), `Fuente`, `Enlace` (anunciado como externo).
   - Botón destacado bajo la tabla: `Ver todos los conjuntos de datos de la LMD en datos.gob.do (se abre en una pestaña nueva)`.
3. **H2 Cómo usar y citar estos datos:** guía breve en lista numerada `<ol>` con ejemplo de cita y resumen de licencia.
4. **H2 Visor de indicadores (Power BI) y alternativa accesible:**
   - Texto introductorio con tema y fecha de corte + **aviso de contenido de terceros** (`"Este tablero interactivo se carga desde Microsoft Power BI y puede establecer cookies de terceros según su configuración."` + enlace a Política de cookies / botón de preferencias si aplica).
   - Contenedor responsivo `.lmd-embed-frame` (`width: 100%; aspect-ratio: 16 / 9; min-height: 360px; max-height: 680px; border: 1px solid #e2e8f0; border-radius: 8px; overflow: hidden;`) que envuelve el `<iframe>` con `title="Tablero de Power BI: {tema}, datos con corte al {fecha}"` (sin doble scroll). Enlace inmediato: `Abrir el tablero en una pestaña nueva`.
   - **Alternativa textual obligatoria inmediatamente debajo del `<iframe>`:**
     - `H3 Resumen de hallazgos del tablero` (2–4 frases con datos y fecha de corte).
     - `H3 Datos equivalentes del tablero` (tabla HTML semántica responsiva `.lmd-data-table` con Indicador, Valor, Unidad, Período, Fuente).
     - Botón/enlace de descarga CSV: `Descargar datos del tablero (CSV, {tamaño}, corte al {fecha})`.
5. **Enlace a metodología:** recuadro de apoyo hacia `/como-publicamos-los-datos/` + bloques transversales + canal de corrección.

#### `Cómo publicamos los datos` (`/como-publicamos-los-datos/`)
- Anatomía común (`H1 Cómo publicamos los datos`, resumen ≤ 40 palabras, `.lmd-page-meta`).
- Secciones editoriales claras (`max-width: 72ch`):
  1. `H2 Qué significa "fuente" y "fecha de corte"` (explicación ciudadana coherente con ADR 008 Fase 1: verificación manual antes de publicar cifras y avales).
  2. `H2 Cómo tratamos los datos sin verificar o ausentes` (regla editorial: omisión o etiqueta explícita, cero cifras inventadas).
  3. `H2 Canal de corrección de errores` (enlace configurable desde WordPress apuntando por defecto a la página **`Contacto`** —o a `mailto:info@lmd.gob.do` si no está asignada—; el plazo de respuesta es un campo **opcional** que se omite de la interfaz mientras el CIGETIC no fije un SLA oficial).
  4. `H2 Registro de correcciones` (**condicional**: solo se renderiza la tabla semántica `Fecha | Dato | Qué se corrigió | Motivo` si existe al menos 1 corrección documentada; si no hay correcciones registradas, el `H2` y la tabla se omiten del HTML).

---

## 6. Familia 4 — Noticias y Actualidad (A2 4.02.d)

Sustituye el hero rojo actual de `home.php` / `archive.php` (`#ea0029`) por la anatomía base común A2/B2 (`#f4f6f9` + `#002d5d`) para coherencia visual y jerárquica.

### 6.1 Listado (`/noticias/`, `home.php` y archivos de categoría `archive.php`)

- **Cabecera común:** `migas.php` (`Inicio › Noticias` o `Inicio › Noticias › {Categoría}`), `toolbar.php`, `<h1>Noticias</h1>` fijo en listado principal (o `<h1>{Nombre de la categoría}</h1>` en `archive.php`, nunca el titular de la primera noticia).
- **Resumen:** frase introductoria breve (`"Comunicados oficiales, actividades y novedades de la Liga Municipal Dominicana en todo el territorio."` o descripción de la categoría).
- **Navegación por categorías limpias** (`<nav aria-label="Categorías de noticias">`): enlaces en píldoras envolventes (`Todas`, `Institucional`, `Servicios`, `Región`, `Micronoticias`) con `aria-current="page"` en la activa. Oculta categorías vacías y excluye categorías residuales de plantilla.
- **Grilla de tarjetas** (`.row`, `col-12 col-md-6 col-lg-4 mb-4`):
  - Imagen superior en contenedor `aspect-ratio: 16 / 9`, enlazada a la noticia (`width`, `height`, `alt` descriptivo). Si no tiene imagen destacada, placeholder institucional `#002d5d` con `<i class="ri-newspaper-line" aria-hidden="true"></i>`.
  - Metadatos sobre tarjeta: `<time datetime="AAAA-MM-DD">` (fecha absoluta) + insignia de categoría real (omitida si no tiene).
  - Titular `<h2>` (estilo `.h5`, `color: #002d5d`) enlazado a la noticia.
  - Extracto (máx. 22 palabras, `#43474f`).
  - Pie de tarjeta: enlace descriptivo sin ambigüedad (`Leer noticia completa` + `<span class="visually-hidden">: {Título}</span>`), mínimo 44 px de alto.
- **Paginación accesible:** `<nav aria-label="Paginación de noticias">` con botones `>= 44 x 44 px`, `aria-current="page"` en página actual y extremos deshabilitados mostrados como texto no interactivo.

### 6.2 Entrada individual (`single.php`)

```text
Desktop 1280px (Familia 4 - Entrada individual A2 4.02.d)
Inicio › Noticias › {Titular corto ≤ 40 chars…}
[Imprimir] [PDF] [Correo]   Texto [A][A+][A++]   [Alto contraste]
<main id="contenido" class="lmd-page lmd-page-noticia">
  <article style="max-width: 780px; margin-inline: auto;">
    Categoría: {Insignia}
    H1  {Titular de la noticia}
    ┌ .lmd-news-meta (flex-wrap, gap 8px 20px) ─────────────────────────────┐
    │ 📅 Publicado: <time datetime="2026-11-21">21 de noviembre de 2026</time> │
    │ 📍 Lugar: {Municipio, Provincia}          (omitido si no existe)      │
    │ ✍ Fuente o autoría: {Unidad / Enlace}     (omitido si no existe)      │
    └───────────────────────────────────────────────────────────────────────┘
    <figure class="lmd-news-figure">
      [ Imagen destacada 16:9, width/height, alt descriptivo ]
      <figcaption>{Pie de foto: descripción. Lugar, fecha. Foto: autoría}</figcaption>
    </figure>
    <p class="lead">{Entradilla}</p>
    <div class="lmd-content-body">{Cuerpo de la noticia, H2/H3 ordenados}</div>
    [ Documentos adjuntos (si existen) ]
    [ Contacto de prensa (si está configurado) ]
    [ H2 Otras noticias (3 tarjetas con fecha absoluta y lugar si existe) ]
    [ Canal de corrección ]
  </article>
</main>
```

- **Regla para ~301 entradas históricas:** si `Lugar` o `Fuente/autoría` no están cargados en WordPress, el ítem de metadatos se omite del DOM sin mostrar etiquetas vacías ni inventar valores por defecto; toda noticia nueva validará los 5 campos antes de publicar.

---

## 7. Familia 5 — Páginas Legales

Cubre `Términos de uso` (`/terminos-de-uso/`), `Política de privacidad` (`/politica-de-privacidad/`), `Política de cookies` (`/politica-de-cookies/`) y `Declaración de accesibilidad` (`/declaracion-de-accesibilidad/`).

- **Estructura común legal:**
  1. Anatomía base (`migas.php`, `toolbar.php`, `<h1>`, resumen ≤ 40 palabras).
  2. **Bloque de control documental legal** (`.lmd-legal-meta-box`, fondo `#f4f6f9`, borde `1px solid #e2e8f0`, borde izquierdo `4px solid #002d5d`, `border-radius: 8px`, `padding: 16px 20px`):
     - `Versión:` `{ej. 1.0}`
     - `Fecha de vigencia:` `<time datetime="AAAA-MM-DD">{d de mes de AAAA}</time>`
     - `Última revisión:` `<time datetime="AAAA-MM-DD">{d de mes de AAAA}</time>`
     - `Unidad aprobadora:` `{ej. Dirección Jurídica / CIGETIC}`
  3. **Tabla de contenidos anclada** (`<nav class="lmd-toc" aria-label="Índice del documento">`): lista ordenada `<ol>` con enlaces `#seccion-1` a cada `<h2>` del cuerpo (cada `<h2>` destino tiene `scroll-margin-top` compensando la cabecera fija, WCAG 2.4.11).
  4. **Cuerpo legal** (`max-width: 72ch`, `line-height: 1.65`) con tipografía legible y listas numeradas claras.
  5. **Bloques específicos por página legal:**
     - `Política de cookies`: tabla semántica responsiva `.lmd-data-table` (convierte a tarjetas a `≤ 640 px`) con columnas `Cookie`, `Proveedor`, `Finalidad`, `Duración`, `Categoría`, más botón visible `<button type="button" class="btn btn-blue">Configurar preferencias de privacidad</button>` (enlazado al panel de consentimiento cuando exista) o estado informativo si aún no hay medición activa.
     - `Política de privacidad`: recuadro destacado de **Ejercicio de derechos (Ley 172-13)** con canal oficial (`correo`, `dirección física` y horario).
     - `Declaración de accesibilidad`: recuadro destacado de **Nivel de conformidad declarado (WCAG 2.2 AA / NORTIC B2:2017)** y **Canal de reporte de barreras de accesibilidad** (`correo` y `teléfono`). *Nota de publicación:* permanece en borrador hasta contar con resultados reales de auditoría sobre el portal publicado (CA-41).
  6. **Cierre:** `Páginas relacionadas` (enlazando entre las páginas legales publicadas y Contacto) + `Canal de corrección`.

---

## 8. Estados de UI (los 5 estados por familia)

| Familia / Sub-variante | Carga | Vacío | Error | Éxito | Deshabilitado / Sin JS |
|---|---|---|---|---|---|
| **0 · Anatomía común (`toolbar.php`, bloques)** | Render del servidor (sin spinner); preferencias aplicadas en `<head>` sin parpadeo | Sin documentos → bloque omitido; < 2 relacionadas → bloque omitido; sin canal → bloque omitido | `localStorage` bloqueado: barra funciona en la sesión actual sin guardar preferencia ni mostrar error | Migas con `aria-current`, barra operativa con `aria-pressed` y ✓, resumen, `<time>`, fuente | Sin JS: controles JS de `toolbar.php` ocultos (`.lmd-js-only`), enlace `Correo` sigue activo; página completa legible |
| **1 · Institucional (`1A`, `1B`, `1C`, `1D`)** | Render del servidor; visor D3 en `1D` carga bajo demanda | Subpágina en borrador → omitida de `1A` y menú; sin PDF en `1D` → sin botón; sin audio en Himno → solo letra; sin Dependencias → página no publicada | Sin datos en CPT `lmd_organigrama` → aviso sobrio `.lmd-empty-state`; fallo D3 → lista textual `<ul>` permanece visible | `1A` tarjetas; `1B` cronología/subsecretarías/himno; `1C` perfil dinámico; `1D` lista + PDF + visor | Sin JS: `<details>` de `1D` y `<audio>` funcionan de forma nativa; visor D3 se oculta limpiamente |
| **2 · Servicios (`2A`, `2B`, `2C`)** | `2A`/`2B`: servidor. `2C`: `"Cargando resultados…"` + `aria-busy="true"` + 3 filas esqueleto estático (sin animación) | `2A`: 0 fichas completas → `.lmd-empty-state` sobrio; `2B`: incompleta no se lista en catálogo; `2C`: instrucción inicial + sin resultados con `"Buscar en todas las provincias"` | `2C` 503/429 sin caché → `role="alert"` + `Reintentar` + correo sin entidades ficticias; `stale-cache` → chip con fecha; sin red → aviso persistente | `2A` catálogo agrupado; `2B` ficha de 15 campos; `2C` lista paginada + ficha METM avisada | `2B` sin plataforma → aviso `"Este servicio todavía no está disponible en línea…"`; `2C` sin JS → oculta combobox y muestra enlace a METM |
| **3 · Catálogos y Datos (`3A`, `3B`)** | Render del servidor; iframe Power BI con `loading="lazy"` | 0 normas/reportes/conjuntos → `.lmd-empty-state`; 0 correcciones → sección `Registro de correcciones` omitida; anexo vacío → oculto | URL malformada o archivo ausente → fila omitida o enlace no impreso (cero `href="#"`); fallo iframe Power BI → alternativa textual, tabla HTML y CSV siempre visibles debajo | Tablas con `caption`, filtros sin cambio de contexto, descarga con formato/peso/fecha, tarjetas en ≤ 640 px | Sin JS: filtros por URL (`<a>`) funcionan al 100 %; tabla responsiva en CSS puro; Power BI mantiene alternativa HTML + CSV |
| **4 · Noticias** | Render del servidor | Categoría vacía → no se lista; 0 noticias → `.lmd-empty-state`; históricas sin lugar/fuente → campos omitidos sin inventar | Entrada inexistente → 404 (`estado.php`) | Listado con H1 `"Noticias"`, categorías limpias, tarjetas accesibles; entrada con los 5 campos A2 4.02.d | Sin JS: navegación de categorías, paginación y lectura 100 % operables |
| **5 · Páginas Legales** | Render del servidor | Sin pruebas reales de accesibilidad → página en borrador; página legal sin publicar → enlace omitido del pie y mapa | Sin mecanismo de consentimiento activo → botón de preferencias oculto o sustituido por instrucción de contacto | Bloque versión/vigencia/aprobación, índice anclado, tabla de cookies responsiva | Sin JS: índice anclado `#seccion-n`, tabla de cookies y lectura 100 % funcionales |

---

## 9. Tokens visuales vigentes aplicados (sin inventar tokens)

| Elemento visual | Valor / Token real en `Development` | Archivo de origen en repo |
|---|---|---|
| Fuente de páginas internas | `"Poppins", sans-serif` (autoalojada) | `assets/css/fonts.css`, `main.css` |
| Iconos de interfaz | `Remix Icon 2.5.0` (`ri-*`) | `assets/vendor/remixicon/2.5.0/remixicon.css` |
| Color institucional primario (H1, enlaces, foco, cabeceras de tabla) | `#002d5d` / `--color-blue-dark` (`#003670`) | `main.css:103,122,126,168`, `components.css:7` |
| Rojo institucional (activos menú, acentos, iconos de sección) | `#bb001e` / `--color-red` (`#dc052d`) | `header.css:959,967`, `main.css:137`, `components.css:9` |
| Texto principal de lectura | `#111c2c` / `#212529` | `home-portal.css:22` / Bootstrap |
| Texto secundario, `.lead`, `.lmd-migas .active`, metadatos | `#43474f` / `#595959` | `main.css:123,127,134,163`, `estado.php:45` |
| Lienzo de migas, estados vacíos y cajas de apoyo | `#f4f6f9` / `#f8f9fa` | `main.css:117,131`, `carta-compromiso.css:17`, `estado.php:31` |
| Bordes estructurales / bordes de controles interactivos | `#e2e8f0` (estructural) / `#64748b` (controles) | `main.css:118,132,141`, `UX - cabecera-pie-migas-y-herramientas.md` |
| Chips de aviso / estado no en línea | Fondo `#fef3c7` / texto `#92400e` | `UX - integridad-de-datos-sellos-y-directorio.md` |
| Alto contraste (`html[data-lmd-contrast="alto"]`) | Fondo `#000000`, texto `#ffffff`, acento/foco `--color-orange` (`#ffba00`), texto sobre acento `#000000` | `components.css:14` + `UX - cabecera-pie-migas-y-herramientas.md` |
| Contenedor y rejilla | `.container`, `.row`, `.col-*`, `.card`, `.btn` | `main.css`, Bootstrap 5.2.1 |

---

## 10. Checklist WCAG 2.1 AA / 2.2 AA y NORTIC B2:2017

- [x] **Contraste de color (WCAG 1.4.3 / 1.4.11):**
  - `#002d5d` sobre `#ffffff` = **13,68:1** (sobre `#f4f6f9` = **12,64:1**).
  - `#003670` sobre `#ffffff` = **11,92:1**.
  - `#111c2c` sobre `#ffffff` = **17,12:1**.
  - `#43474f` sobre `#ffffff` = **9,32:1** (sobre `#f4f6f9` = **8,61:1**).
  - `#bb001e` sobre `#ffffff` = **6,32:1**; `#dc052d` sobre `#ffffff` = **5,12:1** (en alto contraste, nunca texto rojo sobre negro: títulos en `#ffffff` 21:1).
  - `#92400e` sobre `#fef3c7` = **6,37:1**.
  - Bordes de controles `#64748b` sobre `#ffffff` = **4,76:1** (sobre `#f4f6f9` = **4,40:1**, >= 3:1).
  - Alto contraste: `#ffffff` sobre `#000000` = **21:1**; `#000000` sobre `#ffba00` = **12,28:1**.
- [x] **Áreas táctiles (`>= 44 x 44 px`, WCAG 2.5.5 / 2.5.8):** todos los botones de `toolbar.php`, filtros por categoría/año, paginación, controles del visor de organigrama, `<summary>` de FAQ y organigrama, y enlaces CTA en tarjetas cumplen `min-width: 44px; min-height: 44px`.
- [x] **Foco visible (`>= 3:1`, WCAG 2.4.7 / 2.4.11):** anillo base `outline: 3px solid #002d5d; outline-offset: 2px;` (`main.css:96-106`), blanco `#ffffff` sobre superficies oscuras (`#002d5d` / `#003670`), y `#ffba00` en alto contraste; `scroll-padding-top` y `scroll-margin-top` compensan la cabecera fija para anclas de Familia 5 y skip-link.
- [x] **Teclado completo (WCAG 2.1.1 / 2.1.2 / 2.4.3):** Tab lineal siguiendo el orden visual (Skip-link → Cabecera → Migas → Toolbar → H1/Contenido → Descargas → Relacionadas → Corrección → Pie), Enter/Espacio en botones/enlaces/`<summary>`, flechas y Escape en combobox del Directorio (2C) y submenús. Cero trampas de teclado.
- [x] **Semántica y ARIA:** `<nav aria-label="Migas de pan">` con `aria-current="page"`; `aria-pressed` en `A/A+/A++` y `Alto contraste`; `<dl>` en Ficha de Servicio; `<table>` con `<caption>` y `<th scope="col">` en Familia 3 y 5; `role="status"` y `role="alert"` sin mover foco involuntariamente; cero cambios de contexto al recibir foco o seleccionar en `<select>` (WCAG 3.2.1 / 3.2.2).
- [x] **Sin contenido vacío ni relleno (A2 4.01.h):** cero ocurrencias de "Contenido en Actualización", "Próximamente" o `href="#"`.

---

## 11. Comportamiento Responsive (320 px, 768 px, 1280 px)

- **320 px (móvil estrecho):**
  - 0 px de desborde horizontal en todas las familias (`min-width: 0; overflow-wrap: anywhere` en `.lmd-migas`, encabezados, párrafos, tarjetas y enlaces).
  - `toolbar.php` se envuelve en 2–3 filas limpias (`flex-wrap: wrap; gap: 8px`).
  - Todas las rejillas pasan a 1 columna (`col-12`).
  - Tablas de Familias 3A, 3B y 5 se transforman en tarjetas apiladas con etiquetas `data-label` visibles.
  - Combobox del Directorio (2C) a 100 % de ancho, fuente 16 px en `<input>`, resultados en flujo normal.
  - Escala `A++` (125 %) y zoom 200 % sin alturas fijas ni solapamiento.
- **768 px (tableta):**
  - `toolbar.php` en 1–2 filas bajo migas.
  - Tarjetas de Familias 1A, 2A y 4 en 2 columnas (`col-md-6`).
  - Tablas de Familias 3A, 3B y 5 visibles en formato tabular con texto envolvente (`word-break: break-word` en URLs largas).
  - Perfil 1C y Ficha 2B apilados o en 2 columnas según densidad (`col-md-4` / `col-md-8` en 1C).
- **1280 px (escritorio):**
  - Contenedor `.container` (`max-width: 1330px`); columnas de lectura editorial continua (`1B`, `4` entrada individual, `5` legales) limitadas a `max-width: 72ch` (~780 px) para comodidad visual.
  - `toolbar.php` en una sola línea alineada bajo las migas.
  - Rejillas de tarjetas en 3 columnas (`col-lg-4`) en 1A, 2A y 4; Ficha 2B en 8/4 columnas; Directorio 2C con ancho cómodo y atribución debajo.

---

## 12. Decisiones visuales para README

1. **Estética conservada de `Development`:** Todas las páginas internas nuevas y alineadas reutilizan Bootstrap, `Poppins` autoalojada, `Remix Icon 2.5.0` y `#002d5d` / `#003670` / `#bb001e` sin introducir Tailwind CDN ni tokens D4.
2. **Anatomía común única (`Base Interna A2/B2`):** Migas, barra de herramientas operativa (`toolbar.php`), `H1` único, resumen ≤ 40 palabras, fecha absoluta `<time>` y fuente, descargas con metadatos, relacionadas y canal de corrección componen la base transversal de las 5 familias y plantillas temáticas.
3. **Accesibilidad sin JS como línea base:** Organigrama (lista `<ul>` + `<details>`), catálogos tabulares (filtros por enlace + tablas responsivas a tarjetas en CSS), Power BI (resumen + tabla HTML + CSV) y páginas legales (índice anclado) operan íntegramente sin depender de JavaScript.

---

## 13. Necesidades de datos para el arquitecto

*(Referencia funcional para diseño de contratos y bloques; sin definir implementación PHP ni endpoints)*:
- **Globales / Anatomía común (Familia 0):**
  - Por página/entrada/servicio: `resumen` (≤ 40 palabras), `fecha_actualizacion_verificada` (`AAAA-MM-DD`), `fuente_nombre` y `fuente_url` opcional, lista de `documentos_descargables` (`nombre`, `url`, `tipo`, `tamano_legible`, `fecha_publicacion`), lista de `paginas_relacionadas` (2–4 ítems manuales o automáticos validados), `canal_correccion` configurable desde opciones del tema apuntando por defecto a la página `Contacto` (respaldo `info@lmd.gob.do`).
  - Menú principal y pie: ítem `"Contacto"` en nivel I; `Datos abiertos` bajo `"Servicios"` (nivel II); `Dependencias` omitida del menú actual; columna `INFÓRMESE` del pie imprimiendo `enlaces_legales.*` en el orden definido (`Términos de uso`, `Política de privacidad`, `Política de cookies`, `Preguntas frecuentes`, `Mapa del sitio`, `Accesibilidad` cuando se publique, `Cómo publicamos los datos`), omitiendo ítems vacíos; rutas `/extensiones/` (retiro Nivel 3) y `/foro/` (mantenida, unificando `/Comunidad/Foro/` → `/foro/`).
  - En `toolbar.php`: preferencias sin cookies (`localStorage`) + script temprano en `<head>` antes de renderizado.
- **Familia 1:**
  - `1A`: consulta de páginas hijas publicadas de `Sobre nosotros` con título, URL y extracto/resumen.
  - `1B`: campos estructurados para `Misión`, `Visión`, `Valores` + `"En pocas palabras"`, foto oficial de sede (`attachment_id`, `alt`, `pie`), hitos cronológicos (`año`, `hito`, `fuente`), subsecretarías (`objetivo`, `funciones`, `responsable`, `telefono`, `correo`, `fuente`), letra + audio oficial del Himno, dependencias condicionales (desactivadas en menú actual) y campo `area_responsable_mantiene`.
  - `1C`: opción o campo `titulo_cargo_autoridad` con valor por defecto confirmado **`Secretario General`** (`/sobre-nosotros/conoce-al-secretario-general/`), nombre, período, foto oficial con pie, `mensaje_oficial`, secciones de `semblanza` (`formacion`, `cargo_actual`, `experiencia`, `reconocimientos`).
  - `1D`: CPT `lmd_organigrama` publicado en árbol jerárquico + opción `pdf_organigrama` (`url`, `tamano`, `fecha_aprobacion`, `instancia_aprobadora`).
- **Familia 2:**
  - `2A`/`2B`: taxonomía/categoría editorial de servicios (con `ICAM` confirmado en `/servicios/icam/` dentro de `Capacitación`) y los 15 campos A5 + `base_legal` + `fecha_actualizacion` + `fuente` + regla de validación que impida publicar/mostrar en catálogo fichas incompletas sin justificación `"No aplica porque {motivo}"`.
  - `2C`: reutilización de la configuración REST `lmd/v1/directorio` + campos de instrucción y atribución METM.
- **Familia 3:**
  - `3A`: CPT/estructura para `Marco legal` (`tipo_norma`, `numero_anio`, `titulo`, `fecha_promulgacion`, `resumen`, `vigencia`, `fuente`, `archivo`) y saneamiento de `lmd_carta_reporte` (`periodo`, `fecha_publicacion`, `descripcion`, `archivo_principal`, `anexos` con metadatos sin duplicar enlaces).
  - `3B`: catálogo de conjuntos `datos.gob.do`, URL de embed Power BI + campos de alternativa textual (`resumen_hallazgos`, `tabla_html`, `csv_descarga`), campo opcional de plazo SLA en `Cómo publicamos los datos` (oculto si está vacío) y registro condicional de correcciones.
- **Familia 4:**
  - Campos `lugar` (municipio/provincia) y `fuente_o_autoria` (+ `fuente_url` opcional) en entradas `post`, pie de foto en imagen destacada y lista de categorías limpias excluyendo residuales.
- **Familia 5:**
  - Campos `version`, `fecha_vigencia`, `unidad_aprobadora`, tabla de cookies (para `Política de cookies`), canales de derechos/accesibilidad y sincronización de `enlaces_legales.*` con `footer.php` del tema hijo y `plantilla-mapa-del-sitio.php`.

---

## 14. Preguntas abiertas visuales / editoriales (estado tras decisiones 2026-12-07)

### Decisiones cerradas incorporadas (2026-12-07)
- **Máxima autoridad (`1C`):** Cargo oficial **`Secretario General`**, página única **`Conoce al Secretario General`** (`/sobre-nosotros/conoce-al-secretario-general/`), manteniendo el título configurable.
- **`Dependencias` (`1B`) e `ICAM` (`2B`):** `ICAM` permanece como servicio interno (`/servicios/icam/`); `Dependencias` se omite del menú actual conservando soporte condicional en `1B`.
- **Etiqueta en menú principal:** **`Contacto`**.
- **Rutas `/extensiones/` y `/foro/`:** `/extensiones/` se retira en producción (Nivel 3); `/foro/` se mantiene (unificando `/Comunidad/Foro/` → `/foro/`).
- **Ubicación de `Datos abiertos` (`3B`):** Bajo **`Servicios` (nivel II del menú principal)**, reforzado desde portada y `plantilla-transparencia.php`, sin tocar `/transparencia/`.
- **Columna `INFÓRMESE` del pie (`child/footer.php` y padre):** Orden fijo `Términos de uso`, `Política de privacidad`, `Política de cookies`, `Preguntas frecuentes`, `Mapa del sitio`, `Accesibilidad` (solo publicada) y `Cómo publicamos los datos`, omitiendo elementos vacíos o en borrador; `Preferencias de privacidad` solo con consentimiento ADR 007 activo.
- **Canal de corrección y plazo (`0`, `3B`):** Por defecto enlaza a la página `Contacto` (o `info@lmd.gob.do`); plazo en `Cómo publicamos los datos` es opcional y se omite si no existe SLA oficial de CIGETIC.

### Única condición abierta de despliegue (no bloqueante para ADR)
1. **Cookies de terceros en Power BI (`3B`):** Auditoría técnica de TIC pendiente para confirmar si el `<iframe>` de Microsoft Power BI instala cookies de terceros y, en su caso, vincular el aviso sobre el tablero al mecanismo de consentimiento vigente antes de su publicación en producción.

---

## 15. Trazabilidad (Spec, Normativas y `search.py`)

| Elemento diseñado | Cobertura en Spec / Normativa |
|---|---|
| Orden DOM, migas, toolbar 5 utilidades, `<time>`, fuente, descargas, relacionadas, corrección | HU-PI.1 (CA-01 a CA-05) · A2 2.01.b.iii, 2.01.b.xiii, 2.01.e, 7.01.v |
| Alineación de 5 plantillas existentes, `search.php` y preservación de `estado.php` | HU-PI.2 (CA-06 a CA-08) · A2 4.02.e, 6.01.i |
| Familia 1 (`1A` madre, `1B` editorial, `1C` autoridad, `1D` organigrama accesible) | HU-PI.3, HU-PI.4, HU-PI.5 (CA-09 a CA-19) · A2 4.01.h, 4.02.a |
| Familia 2 (`2A` catálogo, `2B` ficha A5 15 campos, `2C` Directorio dedicado) | HU-PI.6, HU-PI.7 (CA-20 a CA-26) · A2 4.02.b.i, 5.04.1, 2.01.i.i |
| Familia 3 (`3A` Marco legal y Reportes sin duplicidad, `3B` Datos abiertos + Power BI alternativo + Cómo publicamos) | HU-PI.8, HU-PI.9 (CA-27 a CA-34) · A2 2.01.b.xiii, WCAG 3.2.2, ADR 008 Fase 1 |
| Familia 4 (Listado H1 `"Noticias"`, categorías limpias, entrada A2 4.02.d) | HU-PI.10 (CA-35 a CA-38) · A2 4.02.d, 7.01.n |
| Familia 5 (Legales con versión/vigencia/índice anclado, borrador accesibilidad) | HU-PI.11 (CA-39 a CA-41) · A2 3.02.f, 4.02.g, B2 1.04 |

**Consultas ejecutadas con `search.py`** (`C:/Users/geboa/.claude/plugins/synced/.../ui-ux-pro-max~g3/.claude/skills/ui-ux-pro-max/scripts/search.py`, intérprete `python`):
- `"accessible data table responsive" --domain ux` → Recomendación de tarjetas apiladas o contenedor sin desborde en móvil y `aria-label` en botones de solo icono; aplicado en Familias 3A, 3B, 5 y controles de 1D.
- `"print stylesheet accessibility" --domain ux` → Contraste mínimo 4,5:1, mensajes en `role="alert"`, `alt` descriptivo; aplicado en §2.3, §6 y §10.
- `"high contrast focus visible" --domain ux` → Anillo de foco mínimo 2 CSS px (usamos 3 px `#002d5d` vigente en `main.css`) y no ocultar componente enfocado tras UI fija; aplicado en §10 y anclas de Familia 5 (`scroll-margin-top`).
- `"keyboard navigation accordion" --domain ux` → Orden de Tab alineado al orden visual, skip-link y compensación de cabecera fija; aplicado en §2.1, §4.2 y §7.
- `"text zoom reflow" --domain ux` → Longitud de línea legible (`max-width: 72ch`), alturas fluidas sin recorte y `flex-wrap` en chips/filtros; aplicado en §2.3, §5.1, §6.1 y §11.

Diseño UX listo para el arquitecto

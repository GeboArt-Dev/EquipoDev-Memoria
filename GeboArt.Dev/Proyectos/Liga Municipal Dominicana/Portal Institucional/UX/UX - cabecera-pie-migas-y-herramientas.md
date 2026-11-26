---
tags: [portal-institucional-lmd, ux]
fecha: 2026-11-21
historia: HU-PR2
spec: "[[Spec - cabecera-pie-migas-y-herramientas]]"
estado: listo para ADR de feature
---
# UX - Cabecera, pie, migas y barra de herramientas

Proyecto: [[Proyectos/Liga Municipal Dominicana/Portal Institucional/Portal Institucional]] · Spec: [[Spec - cabecera-pie-migas-y-herramientas]] · Base: [[Narrativa-y-UX]] §4.2, §4.5, §5.1, §5.8 · Tokens: [[Direccion de Arte - Big Idea]] §2-3, §5.1, §5.2 · Datos: [[Datos Institucionales Oficiales]] · Decisiones: [[Decision - Aprobacion Estructura 2026-11-19]] (D6, logo provisional) · Marca: [[Solicitud a Comunicaciones - Marca Institucional]]

Alcance: cabecera (Identificador Oficial, logo + nombre, buscador, enlaces de interés, menú) en móvil y escritorio, pie con acordeones, sellos y redes, migas de pan, barra de herramientas (imprimir, PDF, correo, tamaño de texto, alto contraste) y hoja de impresión. Se diseña con el **logo provisional** (trazo monocromo del repo) hasta HU-20.4.

## 1. Historias cubiertas
| Historia | Qué diseña esta nota | Criterios |
|---|---|---|
| HU-20.2 | Cabecera y pie según Kit SDD; Escape; foco no tapado | A2 3.01.b.vii, 3.02.a-b, 3.02.f-g, 3.04.a, 3.04.c, 4.01.b, 4.02.f-h · WCAG 2.4.11, 2.5.8, 3.2.6 |
| HU-20.3 | Panel de enlaces de interés (3 secciones, 8 portales) y redes | A2 4.01.c, 3.02.f |
| HU-20.4 | Sustitución del logo (mismas cajas y medidas) | Manual de marca |
| HU-15.2 | Migas con `aria-current` y `BreadcrumbList` | A2 2.01.b.iii |
| HU-15.3 | Barra de herramientas y vista de impresión | CA-17 · A2 2.01.e, 7.01.v |
| HU-18.3 | Vistas a auditar con axe, validador, NVDA, zoom 200 % y 320 px | CA-05 |

## 2. Recomendación y justificación de stack visual
Kit SDD como base obligatoria (`header-light`, `topbar`, `menu-grid`, `search-bar`, `footer-light`, `footer-menu-list`, `nortic-seals`) + `<official-header>` con versión fijada y SRI + capa `--lmd-*`. Sin librería de menús ni de acordeones: `<button aria-expanded>` y JS mínimo del padre. Iconos del sprite lineal; redes con logotipos oficiales a color ≤ 16 px (excepción normativa).

## 3. Flujos
- **Navegar con teclado desde el inicio:** Tab 1 "Saltar al contenido" → Tab 2 Identificador Oficial ("¿Cómo saberlo?") → logo + nombre → buscador → botón de enlaces de interés → menú. "Saltar al contenido" mueve el foco a `<main id="contenido" tabindex="-1">`.
- **Menú móvil:** ≡ (aria-expanded=false) → abre el panel bajo la barra; el foco pasa al primer ítem; mientras está abierto, Tab circula solo entre la barra y el panel; Escape o ≡ cierran y el foco vuelve a ≡. Submenús: botón con flecha (`aria-expanded`) junto al enlace del ítem padre.
- **Enlaces de interés (escritorio):** ▦ → panel bajo la cabecera; Escape, clic fuera o el mismo botón cierran; el foco vuelve a ▦. Cada enlace anuncia pestaña nueva.
- **Buscador móvil:** ⌕ → despliega el campo bajo la barra y lo enfoca; Escape cierra y devuelve el foco a ⌕.
- **Barra de herramientas:** Imprimir y "Guardar como PDF" → `window.print()`; Correo → `mailto:` (asunto = título, cuerpo = URL canónica); A / A+ / A++ y Alto contraste → cambian `html[data-lmd-*]`, guardan en `localStorage` (`lmd.pref.v1`) y anuncian "Tamaño de texto: grande." / "Alto contraste activado.".
- **Pie móvil:** acordeones Conócenos, Contáctanos, Búscanos, Infórmate (cerrados); Sellos NORTIC vigentes (cerrado, despliega hacia arriba).
- **Caminos de error:** página legal sin asignar → su enlace no aparece; red sin URL → su icono no aparece; sin sellos vigentes → bloque ausente; `localStorage` no disponible → los botones funcionan en la página actual y no se conservan (sin mensaje de error); sin JS → menú móvil visible como lista bajo la barra (sin panel), acordeones abiertos, barra de herramientas oculta (sus funciones dependen de JS), enlaces de interés como lista en el pie del menú.

## 4. Wireframes

### 4.1 Cabecera móvil (≤ 400 px)
```
┌──────────────────────────────────────┐
│ [Saltar al contenido] (visible con foco, 44 px, arriba a la izq.)
│ ▣ Un sitio oficial del Gobierno de…▾ │ official-header; se oculta al bajar
├──────────────────────────────────────┤ sticky
│ [logo≤44] Liga Municipal    [⌕]  [≡] │ ⌕ icono 28 en área 44×44; ≡ 42×44
│           Dominicana · LMD           │ logo+nombre = 1 enlace
└──────────────────────────────────────┘
⌕ abierto:
│ Buscar en el portal (label oculto)   │
│ ( Buscar en el portal…     ) [Buscar]│ campo 44 alto; botón 44×44
≡ abierto:
│ Inicio                               │ ítems 48 px de alto
│ Sobre nosotros                    ⌄  │ ⌄ = botón 44×44 del submenú
│ Servicios                         ⌄  │
│ Transparencia (se abre en una pestaña nueva)
│ Noticias                             │
│ Contacto                             │
│ ── Enlaces de interés ────────────── │
│ Ventanillas                       ⌄  │
│ Portales                          ⌄  │
│ Instituciones                     ⌄  │
```

### 4.2 Cabecera escritorio (≥ 1024 px)
```
┌───────────────────────────────────────────────────────────────────────────────────────┐
│ ▣ Un sitio oficial del Gobierno de la República Dominicana   ¿Cómo saberlo? ▾          │
├───────────────────────────────────────────────────────────────────────────────────────┤
│ [logo≤40] Liga Municipal Dominicana        (Buscar en el portal…  246×40)[⌕]   [▦]32   │
│           LMD                                                                         │
├───────────────────────────────────────────────────────────────────────────────────────┤ 56 px
│ Inicio   Sobre nosotros ⌄   Servicios ⌄   Transparencia ↗   Noticias   Contacto       │
│ ═══ activo: subrayado 3 px --color-red + 600 + aria-current="page"                    │
└───────────────────────────────────────────────────────────────────────────────────────┘
Panel ▦:
┌ Ventanillas ──────────┬ Portales ─────────────────────────────────┬ Instituciones ──┐
│ {lista de             │ dominicana.gob.do · gob.do · 311 · 911    │ Presidencia     │
│  Comunicaciones}      │ Observatorio · Beca tu Futuro · IWF · CNCS│ {lista}         │
└───────────────────────┴───────────────────────────────────────────┴─────────────────┘
```
Sin selector de idioma. ↗ es icono decorativo; el texto oculto dice "(se abre en una pestaña nueva)".

### 4.3 Migas y barra, páginas internas
Móvil:
```
Inicio › Noticias › {título corto}        nav aria-label="Migas de pan"
[🖶 Imprimir] [⇩ PDF] [✉ Correo]           fila 1 (cada uno ≥ 44×44)
Tamaño del texto: [A] [A+] [A++]           fila 2 (aria-pressed)
[◐ Alto contraste]                         fila 3 (aria-pressed)
H1 {Título}
```
Escritorio:
```
Inicio › Noticias › {título corto}     [Imprimir][PDF][Correo]  Texto [A][A+][A++]  [Alto contraste]
H1 {Título}
```
Si no cabe, la barra pasa a la línea siguiente alineada a la derecha. En portada no hay migas y la barra va justo después de Territorio.

### 4.4 Pie móvil
```
┌──────────────── fondo --lmd-surface-strong ──────────┐
│ [isotipo≤56 sobre placa blanca]  [logo Gob. ≤75]     │
│ Conócenos                                       ⌄    │ h2 > button aria-expanded
│ Contáctanos                                     ⌄    │
│   Tel. +1 (809) 533-3686   (tel:+18095333686)        │
│   Correo info@lmd.gob.do                             │
│   Horario: lunes a viernes, 08:00 a.m. - 04:00 p.m.  │
│ Búscanos                                        ⌄    │
│   Ave. Enrique Jiménez Moya, esq. Ave. Dr. Bernardo  │
│   Correa y Cidrón, Santo Domingo, D. N. 10117        │
│ Infórmate                                       ⌄    │
│   → Términos de uso → Política de privacidad         │
│   → Preguntas frecuentes → Mapa del sitio            │
│   → Accesibilidad → [Preferencias de privacidad]     │
│ [f] [ig] [x] [yt]  (≤16 px, área 44×44)              │
│ [ Sellos NORTIC vigentes ▲ ]                         │
│ © 2026 Liga Municipal Dominicana.                    │
│ Todos los derechos reservados.                       │
└──────────────────────────────────────────────────────┘
```

### 4.5 Pie escritorio
```
┌─────────────────────────────────────── navy ──────────────────────────────────────────┐
│ [isotipo≤56][Gob.] │ Conócenos        │ Contáctanos       │ Búscanos       │ Infórmate │
│                    │ Liga Municipal   │ Tel. +1 (809)     │ Ave. Enrique   │ Términos  │
│                    │ Dominicana (LMD) │ 533-3686          │ Jiménez Moya,  │ Privacidad│
│                    │ → Sobre nosotros │ info@lmd.gob.do   │ esq. … 10117   │ FAQ · Mapa│
│                    │ → Servicios …    │ Lun-vie 8-4       │                │ Accesib.  │
├───────────────────────────────────────────────────────────────────────────────────────┤
│ Sellos vigentes: [100×100] NORTIC {x} · Vigente hasta … · Verificado el … → Verificar │
│ [f][ig][x][yt][threads]                     © 2026 Liga Municipal Dominicana. Todos…  │
└───────────────────────────────────────────────────────────────────────────────────────┘
```

### 4.6 Impresión
```
[logo] Liga Municipal Dominicana                       (sin Identificador, menú ni sticky)
Inicio › Noticias › {título}
H1 {Título}
{contenido; enlaces con su URL: "Datos abiertos (https://datos.gob.do/…)"}
─────────────────────────────────────────────
Liga Municipal Dominicana · info@lmd.gob.do · +1 (809) 533-3686 · {URL canónica}
```
Se ocultan barra de herramientas, menú, buscador, enlaces de interés, acordeones del pie, banner de consentimiento y redes.

## 5. Especificación de componentes
| Componente | Medidas | Tokens | Semántica y ARIA | Teclado |
|---|---|---|---|---|
| Saltar al contenido | 44 px alto, padding 8/16; fuera de vista hasta el foco | fondo `--lmd-action-primary`, texto `--lmd-action-primary-on` | `<a href="#contenido">` primer elemento del `body` | Tab 1 |
| Identificador Oficial | 27 px (kit) | tema claro (opción A del SDD) | `<official-header>` versión fija, SRI | El del componente |
| Logo + nombre | logo ≤ 40 / ≤ 44 px alto, `width`/`height`; nombre 16-18 px 600, siglas 14 px 500 | `--lmd-text`, `--lmd-text-muted` | 1 `<a>` con nombre "Liga Municipal Dominicana (LMD), inicio"; `<img alt="">` | Tab |
| Buscador | 246 × 40 escritorio; móvil campo 44 alto | borde `--lmd-control-border` | `<form role="search">`, `<label>`, `required`, `maxlength="100"` | Enter envía |
| Botón ⌕ móvil | icono 28 × 28, área 44 × 44 | `--lmd-action-primary` | `aria-expanded`, `aria-controls`, nombre "Buscar en el portal" | Escape cierra |
| Botón ▦ | 32 × 32 (A2 3.02.b; ≥ 24 de WCAG 2.5.8) | igual | `aria-expanded`, `aria-controls`, nombre "Enlaces de interés" | Escape cierra y devuelve foco |
| Panel de enlaces | 3 columnas en escritorio; acordeones en el menú móvil | `--lmd-surface`, borde `--lmd-control-border` | 3 `<h2>` (Ventanillas, Portales, Instituciones) + `<ul>`; logos con `width`/`height` y `alt` = nombre del portal | Tab lineal |
| Menú escritorio | 56 px; ítem padding 0/16 | texto `--lmd-text`; activo 600 + subrayado 3 px `--color-red` | `<nav aria-label="Menú principal">`; `aria-current="page"`; submenú con botón `aria-expanded` | Enter/Espacio abre submenú; flechas ↓/↑ dentro; Escape cierra |
| Hamburguesa | 42 × 44 | `--lmd-action-primary` | `aria-expanded`, `aria-controls`, nombre "Menú" | Escape cierra |
| Cabecera fija | alto real medido | — | `scroll-padding-top` = alto de la cabecera visible (WCAG 2.4.11) | — |
| Migas | small 14; enlaces 44 px de alto en móvil (`inline-flex`), 24 en escritorio | enlaces `--lmd-link` subrayados; actual `--lmd-text` 500; separador `›` `--lmd-text-muted` `aria-hidden` | `<nav aria-label="Migas de pan"><ol>`; actual `<span aria-current="page">`; JSON-LD `BreadcrumbList` | Tab |
| Título corto | ≤ 40 caracteres, corte en palabra + "…" | — | El título completo está en el H1 | — |
| Barra de herramientas | botones ≥ 44 × 44, icono 20 + texto 14/500, gap 8 | reposo: fondo `--lmd-surface`, texto `--lmd-action-primary`, borde `--lmd-control-border`; pulsado: fondo `--lmd-action-primary`, texto `--lmd-action-primary-on` + icono ✓ | `<div role="group" aria-label="Herramientas de la página">`; subgrupo `role="group" aria-label="Tamaño del texto"`; `aria-pressed` en A, A+, A++ y Alto contraste; región `role="status"` oculta para anuncios | Tab por botón; Enter/Espacio |
| Pie | padding 48/16 móvil, 64/32 escritorio | fondo `--lmd-surface-strong`, texto `--lmd-text-on-dark`, secundario `--lmd-color-on-dark-soft`, enlaces subrayados | `<footer>`; cada sección `<h2>` | Foco blanco |
| Acordeón del pie (móvil) | botón 48 px alto, ancho completo | igual | `<h2><button aria-expanded aria-controls>` | Enter/Espacio; ≥ 1024 px siempre abiertos y sin botón |
| Redes | icono ≤ 16 px, área 44 × 44 | logos oficiales a color | `<a>` con nombre "LMD en {red} (se abre en una pestaña nueva)" | Tab |
| Isotipo en el pie | ≤ 56 px; placa blanca 8 px de margen, radio 4 | `--lmd-surface` | `alt=""` (el nombre está en texto) | — |
| Preferencias de privacidad | como enlace del pie | igual que enlaces | `<button type="button">` (acción, no navegación) | Ver [[UX - medicion-ga4-y-consentimiento]] |

**Foco:** `outline 2px` + `offset 2px` con `--lmd-focus-color` en zonas claras, `--lmd-focus-color-on-dark` en pie e Identificador, naranja SDD en alto contraste. Nunca `outline: none` sin sustituto.

## 6. Estados de UI
| Componente | Reposo | Abierto / activo | Vacío | Error | Deshabilitado |
|---|---|---|---|---|---|
| Menú móvil | cerrado | panel abierto, foco contenido | No aplica | Sin JS: lista visible | No aplica |
| Panel enlaces de interés | cerrado | 3 columnas | Sección sin enlaces → no aparece | No aplica | No aplica |
| Migas | — | actual con `aria-current` | Portada: no existen | No aplica | No aplica |
| Barra | A pulsado (Normal), contraste sin pulsar | botón pulsado con ✓ | No aplica | `localStorage` bloqueado: funciona sin conservar | Sin JS: oculta (no se ofrecen controles inertes) |
| Pie | acordeones cerrados (móvil) | abierto | Enlace legal sin página → ausente; red sin URL → ausente; 0 sellos → bloque ausente | No aplica | No aplica |
| Carga | Sin estado de carga: todo se sirve del servidor; preferencias aplicadas en `<head>` antes del primer pintado (sin parpadeo) | | | | |

## 7. Microcopy
| Clave | Texto |
|---|---|
| Skip-link | "Saltar al contenido" |
| Logo | nombre accesible "Liga Municipal Dominicana (LMD), inicio" |
| Buscador | label "Buscar en el portal" · placeholder "Buscar en el portal…" · botón "Buscar" |
| Botones | "Menú" · "Enlaces de interés" · "Buscar en el portal" |
| Pestaña nueva | "(se abre en una pestaña nueva)" |
| Panel | "Ventanillas" · "Portales" · "Instituciones" |
| Migas | "Inicio" · "Noticias" · "Búsqueda" · "Página no encontrada" · "Mapa del sitio" |
| Barra | "Imprimir" · "PDF" (nombre "Guardar como PDF") · "Correo" (nombre "Enviar por correo") · grupo "Tamaño del texto" · "A" / "A+" / "A++" (nombres "Texto normal", "Texto grande", "Texto muy grande") · "Alto contraste" |
| Anuncios | "Tamaño de texto: normal." / "grande." / "muy grande." · "Alto contraste activado." / "Alto contraste desactivado." |
| Correo generado | asunto `{título de la página}` · cuerpo `{título}: {URL canónica}` |
| Pie | "Conócenos" · "Contáctanos" · "Búscanos" · "Infórmate" · "Tel." · "Correo" · "Horario: lunes a viernes, 08:00 a.m. - 04:00 p.m." · "Términos de uso" · "Política de privacidad" · "Preguntas frecuentes" · "Mapa del sitio" · "Accesibilidad" · "Preferencias de privacidad" · "© {año} Liga Municipal Dominicana. Todos los derechos reservados." |

Se retiran: selector de idioma, "Desarrollado por OGTIC", `info@ogtic.gob.do`, "No hay certificaciones registradas.", todo `href="#"`.

## 8. Design system aplicado
Contrato: [[Direccion de Arte - Big Idea]] §3 (no hay `design-system/<proyecto>/MASTER.md`). Tokens: `--lmd-text`, `--lmd-text-muted`, `--lmd-text-on-dark`, `--lmd-color-on-dark-soft`, `--lmd-link`, `--lmd-action-primary(-on)`, `--color-red`, `--lmd-surface`, `--lmd-surface-strong`, `--lmd-control-border`, `--lmd-focus-*`, dimensiones A2 (`--lmd-header-*`, `--lmd-footer-*`, `--lmd-seal-size`), `--lmd-target-min`, `--lmd-motion-duration-slow` (ocultar Identificador; 0,01 ms con reduced motion), `html[data-lmd-text-size]`, `html[data-lmd-contrast="alto"]`.

## 9. Contraste verificado
| Par | Ratio | Uso |
|---|---|---|
| `#111C2C` / `#FFFFFF` | 17,12:1 | nombre del organismo, menú |
| `#43474F` / `#FFFFFF` | 9,32:1 | siglas "LMD" |
| `#003670` / `#FFFFFF` | 11,92:1 | iconos de botones, enlaces, foco en claro |
| `#FFFFFF` / `#003670` | 11,92:1 | skip-link, botón pulsado de la barra |
| `#DC052D` / `#FFFFFF` | 5,12:1 | subrayado del ítem activo (no texto) |
| `#003670` / `#F4F6F9` | 11,01:1 | migas sobre lienzo |
| `#43474F` / `#F4F6F9` | 8,61:1 | separador y actual de migas |
| `#64748B` / `#F4F6F9` | 4,40:1 | borde de botones de la barra sobre lienzo (≥ 3:1, no texto) |
| `#FFFFFF` / `#001938` | 17,56:1 | texto, enlaces y foco del pie |
| `#D6E3FF` / `#001938` | 13,62:1 | texto secundario del pie |
| Alto contraste `#FFFFFF` / `#000000` | 21:1 | texto |
| Alto contraste `#FFBA00` / `#000000` | 12,28:1 | enlaces, foco, botón pulsado (texto negro sobre naranja: 12,28:1) |
| Alto contraste `#D6E3FF` / `#000000` | 16,29:1 | texto secundario del pie (no se sobrescribe; calculado aquí) |

## 10. Checklist WCAG 2.2 AA
- [x] Contraste (tabla 9).
- [x] Objetivos ≥ 44 × 44 px; excepciones normativas ▦ 32 × 32 y ≡ 42 × 44, ambas ≥ 24 × 24 (2.5.8).
- [x] Foco visible y no tapado por la cabecera fija (2.4.11, `scroll-padding-top`).
- [x] Teclado: Escape cierra menú, panel, buscador móvil y devuelve el foco; orden de Tab = orden visual.
- [x] `aria-pressed` en tamaño y contraste; estado también visible con ✓ (no solo color).
- [x] Etiqueta en el nombre (2.5.3): los nombres accesibles contienen el texto visible ("PDF" → "Guardar como PDF").
- [x] Ayuda consistente (3.2.6): Contacto y Preguntas frecuentes siempre en el pie.
- [x] Texto al 125 % y zoom 200 %: la barra y el pie se reacomodan en filas; sin alturas fijas.
- [x] Preferencias sin cookies y sin eventos de medición.
- [x] Impresión legible con URL visibles.

## 11. Responsive
≤ 639 px: cabecera de una fila con ⌕ y ≡; enlaces de interés dentro del menú; migas con salto de línea (sin scroll horizontal); barra en 3 filas; pie en acordeones. 640-1023 px: buscador visible en la barra (ancho flexible ≥ 200 px), menú todavía en ≡; barra en 1-2 filas bajo las migas; pie en 2 columnas abiertas. ≥ 1024 px: wireframes 4.2 y 4.5. Ningún dato de contacto se oculta en móvil.

## 12. Decisiones visuales para README
- **Cabecera y pie del Kit SDD:** Identificador Oficial primero, logo y nombre como un solo enlace, sin selector de idioma. El pie muestra los datos reales de la LMD y oculta los enlaces que no tienen página.
- **Barra de herramientas fuera de la cabecera:** va con las migas en páginas internas y tras Territorio en portada. Tamaño de texto y contraste se recuerdan sin cookies.
- **Logo provisional:** se usa el trazo monocromo actual; en el pie navy va sobre una placa blanca para no recolorearlo.

## 13. Necesidades de datos para el arquitecto
- `institucional.{nombre_legal, siglas, telefono, correo, direccion, horario, redes.*}`; `enlaces_legales.*_page_id` (incluida accesibilidad).
- Menú principal (ubicación registrada) con nivel II; listados de Ventanillas e Instituciones; los 8 portales del kit con logos renombrados sin espacios.
- Logo e isotipo (provisional y, luego, oficial) con dimensiones; logo del Gobierno.
- Sellos vigentes (ver [[UX - integridad-de-datos-sellos-y-directorio]]).
- Título y URL canónica de cada página; ancestros para migas.

## 14. Preguntas abiertas
1. **[RESUELTA 2026-11-21: se muestran las 5 en móvil; nada se oculta] Redes en móvil:** hay 5 redes oficiales (Facebook, Instagram, X, YouTube, Threads) y lo aprobado limita a 4 en móvil, mientras [[Narrativa-y-UX]] §5.9 dice que ningún dato se oculta en móvil. Se diseña con 4 en móvil (se omite Threads, la última) y 5 en escritorio. ¿Se confirma o se muestran las 5? Caben en 360 px (5 × 44 = 220 px).
2. **[RESUELTA 2026-11-21: placa blanca sobre el pie azul, sin recolorear] Logo provisional en el pie:** el SVG del repo es negro (`fill="#000000"`) y no se puede recolorear. Se propone una placa blanca detrás. ¿Aceptado hasta HU-20.4?
3. P-UX7: nombres exactos del menú según A2:2023 ("Contacto" o "Contáctanos").
4. Nombre del enlace de reapertura: la Spec de medición dice "Preferencias de privacidad"; el borrador legal dice "Preferencias de cookies". Se usa el de la Spec.
5. La política de cookies no tiene `*_page_id` en `enlaces_legales` del ADR. ¿Se añade para enlazarla desde el pie y el banner?
6. ¿Quién entrega Ventanillas e Instituciones?

## 15. Trazabilidad
| Elemento | Criterio |
|---|---|
| Identificador primero, logo+nombre 1 enlace, 0 selector de idioma, medidas | HU-20.2 · A2 3.02.a-b, 3.04.a, 4.01.b |
| Pie con 4 secciones, datos de configuración, 0 `href="#"`, enlaces ausentes sin página, acordeones | HU-20.2 · A2 3.02.f-g, 3.04.c, 4.02.f-h |
| Escape y retorno de foco; foco no tapado | HU-20.2 · WCAG 2.4.11 |
| Panel de 3 secciones con 8 portales y pestaña nueva; redes ≤ 16 px en 44 × 44 | HU-20.3 · A2 4.01.c |
| Logo sustituible en las mismas cajas | HU-20.4 |
| Migas con `aria-current`, `BreadcrumbList`, textos de noticia, búsqueda y 404, sin migas en portada | HU-15.2 · A2 2.01.b.iii |
| Imprimir/PDF/Correo, tamaños 112,5/125 %, contraste persistente sin parpadeo, ubicación, `aria-pressed`, impresión, sin cookies | CA-17 · HU-15.3 · A2 2.01.e, 7.01.v |
| Vistas a auditar | HU-18.3 (CA-05) |

**Comandos `search.py` de HU-PR2** (script `C:/Users/geboa/.claude/plugins/synced/…/ui-ux-pro-max~g3/src/ui-ux-pro-max/scripts/search.py`, intérprete `python`):
| Comando | Resultado | Uso |
|---|---|---|
| `"cookie consent banner" --domain ux` | 0 resultados | Reintento |
| `"privacy consent" --domain ux` (reintento) | 0 resultados | **Fallback sin coincidencia**: el banner sale del borrador legal, la Spec y WCAG |
| `"carousel accessibility" --domain ux` | Alt, errores anunciados, contraste 4,5:1 | Portada |
| `"auto play motion" --domain ux` | Anterior/Siguiente, detener con reduced motion | Carrusel sin autoplay |
| `"breadcrumb navigation" --domain ux` | Nav fija sin tapar contenido; teclado completo; migas en sitios de 3+ niveles | Migas y `scroll-padding-top` |
| `"accordion footer mobile" --domain ux` | Mobile-first (sin guía de acordeón) | Pie mobile-first |
| `"pagination search results" --domain ux` | "Sin resultados" con sugerencias; autocompletado con debounce | Búsqueda y directorio |
| `"loading skeleton" --domain ux` | Estado ocupado accesible; espacio reservado | Estados de carga |
| `"focus visible" --domain ux` | Anillo visible; foco no tapado (mínimo) con scroll-padding | Foco |
| `"accessible carousel" --stack html-tailwind` | `aria-label` en botones de solo icono | Botones ⌕, ▦, ≡ |
| `--design-system --persist` | No ejecutado | Escribiría `design-system/` en el repo; el contrato vive en [[Direccion de Arte - Big Idea]] |

Diseño UX listo para el arquitecto.

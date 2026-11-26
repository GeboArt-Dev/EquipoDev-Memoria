---
tags: [portal-institucional-lmd, implementacion]
sprint: S6
fecha: 2026-11-23
---
# Sprint 6 - Registro de Implementación

Proyecto: [[Proyectos/Liga Municipal Dominicana/Portal Institucional/Portal Institucional]] · ADR: [[ADR 003 - activos-base-y-portada-d4]], [[ADR 005 - cabecera-pie-migas-y-herramientas]], [[ADR 006 - seo-busqueda-y-mapa-del-sitio]], [[ADR 007 - medicion-ga4-y-consentimiento]] · Spec: [[Spec - cabecera-pie-migas-y-herramientas]] · Formato: [[Sprint 4 - Registro de Implementacion]] · Entorno: [[Decision - Entorno Aislado Local 2026-11-21]]

Registro reconstruido el 2026-11-23 a partir de `git log`, QA y revisión. Todo lo validado es WordPress local (lmd.local, Local en :10011), **no** producción. Rama `Development`, sin push.

## Historias y commits (locales)
| Hash | Historia | Contenido |
|---|---|---|
| d9cac13 | HU-16.2 | Actualizador del tema desde releases con SHA-256 verificado (apagado por defecto) |
| 9dc2000 | HU-14.1, HU-14.2 | Portada D4 con Actualidad destacada o carrusel manual (CA-11) |
| 0d18e7a | HU-14.4 | Lugar y fuente de las noticias con meta box |
| fcb4d0a | HU-15.1 | Metadatos, Open Graph y JSON-LD con `@graph` |
| 2271430 | H-1 | Pies del padre sobre `lmd_portal_options` |
| 4b00bb7 | HU-15.3 | Barra de herramientas: imprimir, PDF, correo, tamaño de texto y alto contraste (CA-17) |
| 84f9404 | HU-13.2 | Remix Icon 2.5.0 autoalojado |
| ef564db | HU-20.2 (parcial), HU-13.2 | Menú sin cortes a 768, pie en rejilla, CSS absorbido en `components.css` |
| 99fcefe | HU-17.1, HU-17.2 | Banner de consentimiento y GA4 solo tras aceptar (CA-12) |
| cff3df1 | HU-14.3 | Cuatro selectores de indicador destacado |
| 46e7f5c, 8c79d74, 36148ff | Fix | Contenido centrado, franja OGTIC y cabecera sin desbordes a 320 px, medición de reflujo por CDP |
| 0b260eb, 78e0b92 | Fix | Aspecto original de Servicios, Directorio y Noticias sin Tailwind y guardas de color |
| 22fb4ae | D-1 | La paleta original respeta el alto contraste |
| e21e51b | D-4, D-5 | Carrusel sin barra y directorio a ancho completo sin SIG |
| d915695 | D-2 | Franja oficial de la OGTIC sin peticiones a Google ni a GitHub |
| 8f87fa9 | D-6 | Caché de noticias invalidada al cambiar `lmd_lugar`; casos límite de QA |
| 10e618c | D-3 (HU-20.2) | Logo 40 px, menú 56, buscador 246x40, menú móvil, acordeones del pie y 0 `href="#"` |
| 683ec9a | D-10 | Shortcode de informes sin enlaces `#` |
| 7688f37 | D-8, D-9 | Nombre y foco legibles en alto contraste, botón de menú dentro de 320 px, borde del buscador >= 3:1 |
| cd03727 | Importante 1 | `page_view` por `window.gtag` (gtag.js ignoraba el Array) |
| a962ea1 | Importante 2 | Conmutador de submenú accesible (`aria-expanded`, `aria-controls`, Escape, foco) |

Detalle de cada defecto en [[Fix - correcciones-qa-portada-s6]].

## Decisiones
- Preferencias de lectura (tamaño y contraste) en `localStorage` y sin cookies ni eventos de medición (HU-15.3).
- Consentimiento por interruptor doble (proveedor `ga4` en Portal LMD y constante `LMD_GA4_MEASUREMENT_ID`); antes de decidir, solo el comando local `consent default denied` (0 peticiones).
- Alto contraste: los tokens de `tokens.css` prevalecen; la paleta original se redefine y la cabecera (clara por reglas heredadas) usa texto y foco negros.
- Menú móvil y submenús por `<button>` con `aria-expanded` y `aria-controls`; Bootstrap JS solo en los desplegables de enlaces de interés y de padres sin destino.

## Desviaciones
- **Clave de `localStorage`**: el ADR 005 §2.3 fija `localStorage['lmd.pref.v1']` (JSON con `v`, `texto`, `contraste`); se implementaron **dos claves** (`lmd-text-size`, `lmd-contrast`; el script del `<head>` lee `lmd-contrast`). Funcionalmente equivalente (sin cookies, sin red, sin parpadeo); desviación sin registrar hasta ahora (revisión, Menor 5).
- **N-1**: `official-header-guard.js` intercepta `ShadowRoot.appendChild` en lugar de autoalojar o modificar el script oficial; conserva el script pinneado y su SRI.
- **N-2**: 3 SVG de la franja oficial copiados de `ogticrd/official-header` (commit pinneado); el repositorio no declara licencia. Decisión de la CEO pendiente, no bloqueante.
- **N-3**: Bootstrap JS se mantiene hasta EP-35 (el ADR 005 pedía retirarlo).
- **13 desviaciones menores del diseño original** (10 documentadas + 3 observadas por QA: radio del panel 16 px vs 14, copia en minúsculas, título de 32 px a 768 px), con valor original, valor nuevo y razón en [[Fix - restaurar-diseno-original-portada]] y [[Fix - correcciones-qa-portada-s6]]; enmienda al ADR 003 en [[Decision - Restaurar diseno original portada 2026-11-23]].
- HU-20.2: sin `LMD_Menu_Walker` propio (se usa el navwalker heredado con conmutador); títulos del pie "CONTÁCTENOS/BÚSQUENOS/INFÓRMESE" (P-UX7 abierta); nombre visible junto al logo desde 640 px; "móvil" = menos de 1024 px.

## Pruebas (estado al HEAD a962ea1, entorno local)
- `php -l` sin errores en los PHP modificados. Runner PHP: 164 casos, 1911 aserciones, 0 fallos.
- Node: 15 suites con salida 0 (alto contraste 14/14, cabecera y pie 31/31, sin terceros 47/47, medición y consentimiento incluidos).
- `medir-reflujo.js` y `medir-portada-cdp.js [red|contraste|cabecera]` a 320/768/1280 en modo normal y alto contraste: sin desborde, 0 textos bajo 4,5:1, 0 peticiones a Google o `raw.githubusercontent.com`.
- QA: [[QA - restaurar-diseno-original-portada-y-sprints-5-6]] (RECHAZADO) y [[QA - reverificacion-correcciones-portada-s6]] (segunda ronda APROBADA). Revisión: [[Revision - portada-y-sprints-5-6]] (APROBADO CON OBSERVACIONES, 0 bloqueantes).

## Pendiente
- 10 observaciones menores de la revisión (guard, actualizador, nombres `metm-*`, README, `delete_post_meta_by_key`, `decodeURIComponent`, `mailto`, `aria-controls` en el respaldo de menú).
- HU-20.3 (panel de enlaces de interés con 3 secciones), foco no tapado con cabecera fija (WCAG 2.4.11), P-UX7 y decisión de la CEO sobre N-2.
- Nivel 3: activar GA4 con ID real o el actualizador; token de METM; excluir `tests/` del artefacto.
- Sin validar: otros navegadores, lectores de pantalla, flujo real de gtag.js contra GA4, producción.

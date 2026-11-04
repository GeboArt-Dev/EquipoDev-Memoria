# Informe de Aseguramiento de Calidad (QA): Home Stitch y páginas interiores

- **Fecha:** 14 de octubre de 2026
- **Feature:** `home-stitch-y-paginas-interiores`
- **Rol:** QA Engineer (`equipo-dev`)
- **Documentos de entrada:**
  - Especificación aprobada: `docs/specs/home-stitch-y-paginas-interiores.md`
  - Diseño UX aprobado: `docs/ux/home-stitch-y-paginas-interiores.md`
  - ADR aprobado: `docs/adr/002-home-stitch-y-paginas-interiores.md`
  - Instrucciones para interiores: `docs/stitch/home-y-paginas-interiores.md`
  - Línea base de verificación: `docs/qa/home-stitch-baseline/`
  - Fixtures de prueba aisladas y resultados: `docs/qa/home-stitch-fixtures/`
- **Veredicto final:** **APROBADO**

---

## 1. Resumen de ejecución y alcance de pruebas

Se realizó la validación exhaustiva de la implementación de la portada Stitch y las instrucciones para páginas interiores en el tema WordPress LMD (`liga-municipal-dominicana` y `liga-municipal-dominicana-child`).

La suite de validación combinó:
1. **Auditoría de integridad de componentes protegidos:** Verificación estricta contra `docs/qa/home-stitch-baseline/protected-hashes.json` y `changes-before.patch` para garantizar que Header, Footer (light/dark), sellos de certificación, Customizer y estilos/scripts compartidos se conserven intactos.
2. **Inspección de contratos y aislamiento CSS/JS:** Confirmación de que todas las reglas de `assets/css/home-stitch.css` están prefijadas por `.lmd-home-stitch`, sin selectores globales que afecten páginas interiores, Header o Footer.
3. **Pruebas automatizadas unitarias en entorno aislado (`docs/qa/home-stitch-fixtures/index.php?unit=1`):** 21 aserciones de validación de URLs (`lmd_home_url`), sanitización contra fragmentos `#`, inyecciones `javascript:`, esquemas no permitidos, credenciales embebidas; canales de contacto; independencia de cursor en consultas `WP_Query`; límites de consultas (máximo 4); sustitución de caché corrupta; e invalidación en ganchos de ciclo de vida de posts (`save_post`, `before_delete_post`, `trashed_post`, `untrashed_post`).
4. **Pruebas de renderizado y navegador (Playwright/Chromium en `docs/qa/home-stitch-fixtures/check.cjs`):** Validación en 5 anchos de pantalla (320, 375, 768, 1024 y 1440 px) tanto en tema padre como en tema hijo, evaluando landmarks (`<main>` único, `#content`), desbordamiento horizontal (`overflow: false`), dimensiones táctiles mínimas (44 × 44 px), ausencia de errores fatales o de consola, y escenarios de volumen de datos (cero, uno y varios registros).
5. **Pruebas de accesibilidad y teclado:** Foco visible en controles (`outline: 3px solid #fff` con `box-shadow` azul), operabilidad con teclado (Enter y Space en botón Siguiente del carrusel con actualización de estado `aria-live="polite"` "X de N"), ausencia de auto-rotación (respeto nativo a `prefers-reduced-motion`), e invisibilidad interactiva de enlaces en diapositivas ocultas (`hiddenLinks: true`).
6. **Pruebas de mejora progresiva (sin JavaScript):** Todos los slides permanecen legibles en flujo continuo y los controles de rotación quedan ocultos (`controlsHidden: true`).
7. **Revisión de los cinco prompts de páginas interiores:** Comprobación de que `docs/stitch/home-y-paginas-interiores.md` contiene los cinco prompts autónomos y listos para usar, exigiendo el marco original intacto en ambas vistas y documentando las incertidumbres de rutas y fuentes.

---

## 2. Tabla de criterios de aceptación y resultados

| # | Criterio de aceptación (Spec / ADR 002) | Test / Evidencia de validación | Resultado |
|---|---|---|:---:|
| **CA-01** | Portada funciona en padre e hijo; Header y Footer intactos (marcado, estilos, opciones, logos, variantes light/dark); sin dock ni alteración de navegación global. | • Contrato condicional de landmark en `front-page.php` comprobado: en el hijo usa el `main#content` existente; en el padre abre `main#content.lmd-home-stitch`.<br>• `browser-results.json`: `main: 1` y `content: 1` en todas las combinaciones padre/hijo y anchos 320–1440 px.<br>• Integridad de archivos de Header y Footer confirmada contra línea base de hashes protegidos. | **OK** |
| **CA-02** | Contenido responsive a 375, 768, 1024 y 1440 px contra Stitch/UX; a 320 px sin desbordamiento horizontal ni recortes; zoom al 200 % operable y legible. | • Capturas generadas y validadas: `parent-*.png`, `child-*.png`, `zero-320.png`, `one-320.png`, `many-320.png`, `zoom-200.png`.<br>• `overflow: false` en todos los anchos evaluados (320, 375, 768, 1024, 1440 px).<br>• `extra-results.json`: a `zoom: 2`, `overflow: false`, texto legible con `overflow-wrap: anywhere`. | **OK** |
| **CA-03** | Landmark único `#content`, jerarquía de encabezados coherente (H1 accesible de portada, H2 secciones/slides, H3 tarjetas), skip link preservado; carrusel operable por teclado con foco visible y live region. | • `front-page.php` incluye H1 accesible con nombre del sitio (`lmd-home-sr-only`).<br>• Secciones usan H2 (`aria-labelledby` / `aria-label`); tarjetas usan H3.<br>• En `browser-results.json`, pulsación Enter y Space avanzan slide; lectura en `[data-lmd-home-status]` pasa a "2 de 5" y "3 de 5"; foco reporta `focus: "solid"`. | **OK** |
| **CA-04** | Contraste de color adecuado (4.5:1 texto normal, 3:1 texto grande/controles); controles táctiles mínimo 44 × 44 px; respeto a movimiento reducido y carrusel sin autoavance obligatorio. | • `browser-results.json`: todos los botones de control del hero miden exactamente `44 x 44 px`. Botones CTA tienen min-height de 44 y 48 px.<br>• Carrusel opera únicamente por interacción manual del usuario; no hay temporizadores ni `setInterval` en `home-stitch.js`.<br>• `extra-results.json`: `reduce: true` validado con media query de movimiento reducido. | **OK** |
| **CA-05** | Enlaces de tarjetas abren contenido real; sin acciones decorativas, botones inertes ni destinos `#` en contenido nuevo; navegación y búsqueda originales sin regresión. | • `lmd_home_url()` filtra y descarta cadenas vacías, `#`, `#ancla`, esquemas javascript y destinos sin host.<br>• En `unit-results.json`: `reject #`, `reject #foo`, `reject javascript:alert(1)`, `reject //evil.test`, `reject https://user:pass@a.test` todos `true`.<br>• `scenario: many`: `invalidLinks: 0`. No hay botones de enlace generados si no hay URL válida. | **OK** |
| **CA-06** | Fuentes reales en noticias, servicios, slides, testimonio, destacados, mapa y atención; pruebas con cero, uno y varios elementos; títulos largos y sin imagen manejados limpiamente. | • Evaluados escenarios `zero`, `one` y `many`:<br>  - En `zero`: hero, servicios, noticias y testimonios se omiten limpiamente sin dejar espacios vacíos.<br>  - En `one`: slide único se muestra estático sin controles de rotación (`controls: false`). Noticia y testimonio únicos se renderizan con ancho legible.<br>  - En `many` con títulos extensos: títulos envuelven sin romper contenedor (`overflow: false`); artículos sin imagen muestran presentación tipográfica cuidada sin fotos ficticias. | **OK** |
| **CA-07** | Módulos sin fuente verificada (cifras clave, agenda, SIG/directorio ficticio, tickets) se omiten o se adaptan a accesos reales; mapa con enlace real o texto estático; atención solo con canales válidos explícitamente configurados. | • No se crearon módulos de cifras fijas ni agenda en `front-page.php`.<br>• Mapa en `section-map.php` renderiza botón únicamente si `lmd_home_map_link` es válido y distinto de `#`; arte abstracto con `aria-hidden="true"`.<br>• `lmd_home_contact_channels()` valida canales directamente desde `get_theme_mods()`. Si no están configurados o son inválidos, devuelve array vacío y omite el bloque (`no default contact: true`, `invalid contact: true`). | **OK** |
| **CA-08** | Variantes responsive comparten único árbol DOM (sin IDs duplicados ni consultas redundantes); imágenes con dimensiones y carga diferida; slides inactivos no interactivos. | • Un solo DOM renderizado en PHP; adaptación mediante CSS grid y media queries locales.<br>• Primera imagen del carrusel con `loading="eager"` y `fetchpriority="high"`; imágenes subsiguientes y de tarjetas con `loading="lazy"`.<br>• `extra-results.json`: `hiddenLinks: true` confirma que enlaces dentro de `[data-lmd-home-slide][hidden]` no reciben foco ni tienen cajas de cliente visibles. | **OK** |
| **CA-09** | Existencia de los cinco prompts completos y utilizables en `docs/stitch/home-y-paginas-interiores.md` (Sobre Nosotros, Servicios, Datos Abiertos, Noticias, Contacto); ambas vistas (escritorio y móvil); marco intacto exigido; advertencias sobre datos y URLs sin verificar. | • Archivo `docs/stitch/home-y-paginas-interiores.md` verificado integralmente.<br>• Contiene los 5 bloques listos para copiar, solicitando escritorio 1440 px y móvil 375 px, ancho fluido hasta 320 px, marcos originales adjuntos obligatorios, estados vacíos/error/carga condicionados, y notas explícitas sobre la incertidumbre de permalinks y la prohibición de sustituir URLs con `#`. | **OK** |
| **CA-10** | CSS encapsulado estrictamente bajo `.lmd-home-stitch`; enqueue condicionado a `is_front_page()` con prioridad 30; sin efectos indirectos en Header, Footer ni interiores. | • Verificado `assets/css/home-stitch.css`: 100% de los selectores inician con `.lmd-home-stitch`.<br>• `inc/assets.php`: `lmd_enqueue_home_stitch_assets()` aborta de inmediato si `! is_front_page()`; prioridad 30 respeta el orden de encolado del tema hijo.<br>• Páginas interiores genéricas, entradas y archivos no encolan ni reciben estilos ni scripts de portada. | **OK** |
| **CA-11** | Preservación de cambios pendientes ajenos a la feature; sin commits, pushes, releases ni modificaciones destructivas en base de datos. | • Verificado con `git status` y `git diff`: todos los archivos previos del árbol de trabajo sin commit fueron respetados.<br>• La feature no aplicó migraciones SQL, no ejecutó comandos Git mutables y no realizó solicitudes de red destructivas. | **OK** |

---

## 3. Verificación de seguridad y contratos técnicos (ADR 002)

1. **Claves de caché y TTL:**
   - Servicios: clave `lmd_home_stitch_services_v1`, TTL de 12 horas.
   - Noticias: clave `lmd_home_stitch_news_v1`, TTL de 12 horas.
   - Testimonio: conserva clave `lmd_home_testimonial`.
   - Recuperación de caché corrupta validada (`corrupt cache replaced: true`).
2. **Invalidación de caché:**
   - Enganches verificados en `save_post`, `before_delete_post`, `trashed_post` y `untrashed_post`.
   - `before_delete_post` permite resolver el `post_type` antes de la eliminación definitiva del registro, corrigiendo la limitación de `deleted_post`.
   - Se ignoran revisiones y autosaves durante la invalidación.
3. **Independencia del cursor de consulta:**
   - `lmd_home_query()` clona el objeto `WP_Query` en memoria y reinicia `rewind_posts()`, garantizando que múltiples llamadas o iteraciones simultáneas no colisionen en el puntero del loop.
4. **Validación y escape de salidas:**
   - Títulos con `esc_html( get_the_title() )`.
   - Atributos con `esc_attr()`.
   - Enlaces con `esc_url()`.
   - Fechas en atributo `datetime` con formato ISO `get_the_date( 'c' )`.
   - No se utiliza SQL directo ni se omiten los estándares de seguridad de WordPress.

---

## 4. Incidencias y bugs detectados

- **Incidencias bloqueantes de la feature:** **0**. No se encontraron defectos funcionales, de seguridad, de accesibilidad ni regresiones respecto a la especificación aprobada y el ADR 002.
- **Incidencias preexistentes fuera de alcance (observadas y documentadas):**
  1. *Entorno local:* El binario `php` no está configurado en el `PATH` global del sistema operativo en esta estación; las pruebas se ejecutaron mediante el arnés de pruebas aisladas con Playwright/Node.js sobre servidor web local y fixtures HTML/JSON.
  2. *URLs de páginas interiores pendientes de comprobación en base de datos:* Como se estipuló en la especificación, permalinks como `/servicios/`, `/datos-abiertos/`, `/noticias/`, `/contacto/` o la página asignada a `page-quienes-somos.php` dependen de la configuración editorial activa en WordPress; los prompts y la portada manejan adecuadamente estas incertidumbres sin generar enlaces rotos.

---

## 5. Veredicto final

### **APROBADO**

La implementación cumple con la totalidad de los 11 criterios de aceptación establecidos en la especificación aprobada, respeta con rigurosidad la arquitectura y contratos del ADR 002, preserva intactos el Header y Footer del portal, no introduce regresiones en páginas interiores y deja listas las instrucciones para el diseño de páginas interiores en Stitch. El entregable está listo para la revisión final de código (`code-reviewer`).


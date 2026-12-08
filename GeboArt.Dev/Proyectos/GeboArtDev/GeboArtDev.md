---
tipo: indice
proyecto: GeboArtDev
estado: vigente
fecha: 2026-10-30
tags: [geboartdev, indice]
---
# GeboArtDev
Sitio evaluado: https://geboartdev.com/. Proyecto creado para la prueba consultiva de Revelación solicitada por el dueño. No se vinculó repositorio de implementación.

- [[GeboArt.Dev/Proyectos/GeboArtDev/Perfil-Cliente|Perfil preliminar]]
- [[GeboArt.Dev/Proyectos/GeboArtDev/QA/QA - prueba de orquestacion Revelacion 2026-10-30|Prueba de orquestación]]
- [[GeboArt.Dev/Proyectos/GeboArtDev/Pendientes|Pendientes]]

- [[GeboArt.Dev/Proyectos/GeboArtDev/Contexto/Contexto - 2026-10-31 - modernizacion oferta IA|Propuesta inicial de modernización de oferta IA (2026-10-31)]]
- [[GeboArt.Dev/Proyectos/GeboArtDev/Contexto/Contexto - 2026-11-28 - inventario sitio para reposicionamiento FDE|Inventario del sitio para reposicionamiento FDE (2026-11-28)]]
- [[GeboArt.Dev/Proyectos/GeboArtDev/Estrategia/Estrategia - reposicionamiento FDE|Estrategia de reposicionamiento como Forward Deployed Engineer (2026-11-28, borrador para aprobación)]]

- [[Decision - aprobacion estrategia FDE 2026-11-28]]: el dueño aprueba la UVP FDE; SEO/SEM pasan a secundarios; se mantiene el blog; precios de la web vigentes
- [[GeboArt.Dev/Proyectos/GeboArtDev/Copy/Copy - sitio FDE|Copy - sitio FDE (2026-11-28, borrador para revisión del dueño)]]: portada, servicios, sobre mí, contratar, página FDE, metadatos, A/B y erratas
- [[GeboArt.Dev/Proyectos/GeboArtDev/Copy/Copy - sitio FDE v3 condensado|Copy - sitio FDE v3 condensado (2026-12-08)]]: presentación condensada y escaneable del copy v2.3 (mismo mensaje, -40/-60 % de texto visible)
- [[GeboArt.Dev/Proyectos/GeboArtDev/Creativo/Direccion de arte - rediseno visual tema FDE|Dirección de arte - rediseño visual tema FDE (2026-12-08)]]: concepto "Evidencia a la vista", patrón por sección, bandas de color, Lucide y diagramas propios
- [[GeboArt.Dev/Proyectos/GeboArtDev/UX/UX - rediseno visual tema FDE|UX - rediseño visual tema FDE (2026-12-08, listo para el arquitecto)]]: portada en 10 bandas con techo de altura (6.830 px escritorio, 11.914 px móvil), bloques núcleo, texto exacto de la copy v3, responsive 360-1440, estados, diagramas D1-D9 en HTML, unos 55 iconos Lucide y 10 puntos para el arquitecto; MASTER pasa a v1.1
- [[Decision - rediseno visual tema 2026-12-08]]: valores por defecto del rediseño visual (concepto, copy v3, WP 6.9, Lucide)
- [[GeboArt.Dev/Proyectos/GeboArtDev/UX/UX - rediseno sitio FDE|UX - rediseño sitio FDE (2026-11-28, borrador para aprobación)]]: Big Idea "Estado de producción: verificado", sistema de diseño para Elementor Free, wireframes de las 10 secciones, plantillas, servicios secundarios, convivencia con el blog y checklist de accesibilidad y CWV
- [[Decision - aprobacion copy y diseno FDE 2026-11-28]]: copy aprobado; se mantiene el diseño actual con mejoras; marca solo GeboArt.Dev; borradores primero
- [[GeboArt.Dev/Proyectos/GeboArtDev/ADR/ADR 001 - implementacion reposicionamiento FDE|ADR 001 - implementación reposicionamiento FDE (2026-11-29, pendiente de aprobación)]]: REST nativa de Elementor + mu-plugin puente temporal (Yoast, refresh CSS y purga atec/LiteSpeed), borradores con swap en sitio conservando id y slug, script Node de edición por id con validaciones, respaldos fuera del repo, compuertas G0-G3
- [[Decision - aprobacion ADR 001 FDE 2026-11-29]]: ADR y mu-plugin aprobados; el dueño sube el plugin y hace el respaldo completo antes de publicar
- [[GeboArt.Dev/Proyectos/GeboArtDev/Implementacion/Implementacion - borradores FDE|Implementación - borradores FDE (2026-11-29)]]: 7 borradores (4 duplicados y 3 páginas nuevas) con vista previa, respaldos, mu-plugin listo para subir y 31 pruebas en verde; nada publicado
- [[GeboArt.Dev/Proyectos/GeboArtDev/QA/QA - borradores FDE|QA - borradores FDE (2026-11-29)]]: RECHAZADO; 2 bloqueantes (contraste WEBSAFE en Servicios, timeline de Sobre mí con nombres y cifra), 1 mayor (cifra "13 sitios"), 10 menores; blog y 9 páginas publicadas intactos; 31 pruebas en verde; Lighthouse no disponible
- [[GeboArt.Dev/Proyectos/GeboArtDev/QA/Review - codigo FDE|Review - código FDE (2026-11-29)]]: CAMBIOS REQUERIDOS: 2 bloqueantes (swap/restore sin implementar; respaldo sin metas de Yoast) y 6 importantes
- [[GeboArt.Dev/Proyectos/GeboArtDev/Specs/Spec - tema WordPress FDE|Spec - tema WordPress FDE (2026-11-30, pendiente de aprobación)]]: convertir la plantilla Stitch (3 pantallas + design system) en tema propio; tokens 100 % del manual, contenido editable en wp-admin, blog completo, Yoast/GTranslate/Chatway, WCAG 2.1 AA, rendimiento, cero menciones a agentes de IA/auditoría y activación con vuelta atrás; 17 historias y 5 preguntas bloqueantes. Sustituye el punto 2 (diseño) de la decisión del 2026-11-28
- [[Decision - tema WordPress Stitch 2026-11-30]]: tema propio desde Stitch; sin agentes de IA; manual en la carpeta Logo GeboArt.Dev; 3 modos de color; se retira Elementor
- [[GeboArt.Dev/Proyectos/GeboArtDev/UX/UX - tema WordPress FDE|UX - tema WordPress FDE (2026-11-30, borrador para aprobación)]]: mapa de plantillas (portada, /portafolio/, /contratar/, página genérica, blog completo), cabecera y pie, selector de 3 modos accesible, wireframes, 5 estados, responsive, WCAG 2.1 AA y lista de piezas de Stitch que se cambian (agentes, datos ficticios, errata gebaort.dev, confirmaciones falsas); 8 preguntas abiertas
- [[GeboArt.Dev/Proyectos/GeboArtDev/design-system/MASTER|Design system MASTER (2026-11-30, borrador para aprobación)]]: tokens del manual (Orient, Blue Stone, Flush Orange, Gilroy) para los modos oscuro, medio y claro con contraste AA calculado, escala tipográfica, espaciado, radios, sombras, z-index, movimiento, uso del logo e iconografía; formato CSS custom properties y theme.json
- [[GeboArt.Dev/Proyectos/GeboArtDev/ADR/ADR 002 - tema WordPress FDE|ADR 002 - tema WordPress FDE (2026-11-30, pendiente de aprobación)]]: block theme `geboartdev` con theme.json como única fuente de tokens, 3 modos por `data-theme` sin parpadeo, Plus Jakarta Sans autoalojada (Gilroy con un solo token), patrones con el copy v2.2 y Block Bindings para contacto y precios, migración de Elementor a bloques en los mismos ids, blog intacto, pruebas con node --test + Playground + Playwright/axe, vista previa nativa, activación con vuelta atrás a Hello en 10 min o menos y retirada de Elementor en G3. Reemplaza al ADR 001
- [[GeboArt.Dev/Proyectos/GeboArtDev/Implementacion/Implementacion - tema WordPress FDE|Implementación - tema WordPress FDE (2026-12-01)]]: tema `geboartdev` 1.0.0 construido en local (no activado ni subido): theme.json con tokens de MASTER, 3 modos sin parpadeo, 13 plantillas, 51 patrones, 4 bloques, Ajustes y bindings; zip en tools/theme/dist; 251 unitarias y 92 de integración (axe 0 violaciones en 3 modos) en verde
- [[GeboArt.Dev/Proyectos/GeboArtDev/QA/QA - tema WordPress FDE|QA - tema WordPress FDE (2026-12-01)]]: revisión 2 APROBADO (revisión 1 RECHAZADO por el 404 sin enlace al blog; M1, M3, M4, M5 y V1-V4 corregidos; 265 unitarias y 110 de integración en frío); 0 bloqueantes, 1 mayor (404 sin enlace a /blog/), 7 menores; integración real 90 de 92 (2 falsos rojos por arranque en frío de Playground); 41 criterios OK, 17 pendientes de servidor (G1b); 0 cadenas prohibidas, tokens = MASTER, AA en 3 modos, zip limpio
- [[GeboArt.Dev/Proyectos/GeboArtDev/QA/Review - tema WordPress FDE|Review - tema WordPress FDE (2026-12-01)]]: APROBADO para G1; 7 Importantes antes de G1b/G2

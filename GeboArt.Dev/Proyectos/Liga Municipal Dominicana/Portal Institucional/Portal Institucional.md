---
tags: [portal-institucional-lmd, inicio]
---
# Portal Institucional LMD

Índice del proyecto. Organización: GeboArt.Dev. Cuenta: [[LMD]].
- [[GeboArt.Dev/Proyectos/Liga Municipal Dominicana/Portal Institucional/Perfil-Cliente]] (RESPIRA: Revelación, 2026-11-19)
- [[Brechas - A3 2018]] (Normativas OGTIC: NORTIC A3-2:2018 frente a repo y producción, 2026-11-19)
- [[Brechas - A4 2024 y E1 2026]] (Normativas OGTIC: interoperabilidad A4:2024 y medios sociales E1:2026 frente al repo, 2026-11-19)
- [[Brechas - A2 2023 y B2 2017]] (Normativas OGTIC: portal web A2:2023 y accesibilidad B2:2017 frente al repo, 129 requisitos, 2026-11-19)

## Estructura
- [[Narrativa-y-UX]] (RESPIRA: Estructura consolidada, UVP, Big Idea, flujos mobile-first, wireframes y trazabilidad A2/B2, 2026-11-19)
- [[Copy - UVP Voz y Pilares]] (RESPIRA: Estructura, copywriter, 2026-11-19)
- [[Direccion de Arte - Big Idea]] (RESPIRA: Estructura, creative-director, tokens, 2026-11-19)

## Sistema
- [[Proyectos/Liga Municipal Dominicana/Portal Institucional/Sistema/ADR-Hibrido|ADR-Hibrido]] (RESPIRA: Sistema, architect: frontera padre/hijo, lmd_portal_options, contratos lmd/v1 y METM, medición con consentimiento y SHA-256 (HMAC) para PII, backlog P0/P1/P2; estado propuesto, 2026-11-19)

## Planificación
- [[Backlog-y-Presupuesto]] (RESPIRA: Planificación consolidada, AI COO: 432 pts en 11 sprints 2026-11-23 a 2027-04-23, presupuesto no documentado; esperando aprobación CEO, 2026-11-19)
- [[Estimacion de Historias]] (RESPIRA: Planificación, product-owner: historias, sprints, camino crítico, 2026-11-19)
- [[Recursos y Presupuesto]] (RESPIRA: Planificación, account-lead: plantilla de presupuesto vacía, recursos, riesgos de costo, 2026-11-19)
- [[GeboArt.Dev/Proyectos/Liga Municipal Dominicana/Portal Institucional/Pendientes]] (compuertas y bloqueos abiertos: BLK-RESPIRA-PortalInstitucionalLMD-20261119)
- [[Decision - Aprobacion ADR Sistema 2026-11-19]] (insumo: ADR aprobado, GA4 con Consent Mode v2)

## Specs P1 (Sprint 1, HU-PR1; listas para UX y ADR, 2026-11-21)
- [[Indice de Specs P1]] (tabla Spec, épicas, HU, sprint, CA y si requiere UX; dudas críticas)
- [[Spec - frontera-padre-hijo-y-opciones-del-tema]] (EP-10; sin UX)
- [[Spec - integridad-de-datos-sellos-y-directorio]] (EP-11, EP-12, EP-19; requiere UX)
- [[Spec - activos-base-y-portada-d4]] (EP-13, EP-14; requiere UX)
- [[Spec - cabecera-pie-migas-y-herramientas]] (EP-20, HU-15.2, HU-15.3, HU-18.3; requiere UX)
- [[Spec - seo-busqueda-y-mapa-del-sitio]] (HU-15.1, HU-15.4, HU-15.5; requiere UX)
- [[Spec - medicion-ga4-y-consentimiento]] (EP-17; requiere UX; condicionada a HU-00.2)
- [[Spec - seguridad-pruebas-y-artefacto-de-release]] (EP-16, HU-11.5, HU-18.1, HU-18.2, HU-T8; sin UX)

## Specs sobre el diseño inicial (rama test-78ab576)
- [[Spec - portada-diseno-inicial-contenido-editable]] (EP-40, HU-40.0 a HU-40.27; portada de 58b2e4e sin rediseño, contenido editable desde el modo edición; decisión A/B/C pendiente de la CEO; requiere UX de las pantallas de edición; pendiente de aprobación, 2026-11-24)

## Specs del ADR 008 (actualización de datos)
- [[Spec - adr-008-fase-1-dato-gestionado]] (product-owner, rama Development: Fase 1 solo manual; registro de 6 datos, `lmd_dato()`, fuente, fecha de corte, autoría e historial de 10; etiquetas de aval solo con dato verificado; ajuste "mostrar sin verificar" con valores provisionales (P4 abierta); página "Fuentes de datos" de solo lectura; HU-08.1 a HU-08.11, 43 CA; sin UX; pendiente de aprobación, 2026-11-26)

## Specs de Páginas Internas (rama Development)
- [[Spec - paginas-internas-faltantes]] (product-owner, rama Development: anatomía base común NORTIC A2/B2 y 5 familias de plantillas reutilizables para páginas internas faltantes, alineación con plantillas existentes y reglas de editabilidad; HU-PI.1 a HU-PI.12, 44 CA; requiere UX; decisiones cerradas 2026-12-07 en [[Decision - Paginas Internas Faltantes 2026-12-07]]; lista para UX y ADR)

## UX P1 (HU-PR2, ux-designer, listas para ADR de feature, 2026-11-21)
- [[UX - integridad-de-datos-sellos-y-directorio]] (estados del directorio, ficha en METM avisada, chip de dato, sello en el pie, mantenimiento)
- [[UX - activos-base-y-portada-d4]] (portada D4 móvil y escritorio, estilos destacada y carrusel conmutables, estados vacío y sin JS)
- [[UX - cabecera-pie-migas-y-herramientas]] (cabecera SDD, enlaces de interés, pie con acordeones, migas, barra de herramientas, impresión; tabla común de comandos search.py)
- [[UX - seo-busqueda-y-mapa-del-sitio]] (resultados con conteo, filtros, estados y mapa del sitio)
- [[UX - medicion-ga4-y-consentimiento]] (banner Aceptar/Rechazar de igual peso, panel de preferencias, reapertura desde el pie)
- [[UX - paginas-internas-faltantes]] (ux-designer, rama Development: anatomía común A2/B2, barra de herramientas, impresión, alto contraste, familias 1 a 5, checklist WCAG 2.2 AA y necesidades de datos; 2026-12-07)

## Contenido Legal (Sprint 1, adelanto HU-04.1, HU-T5 y HU-T4; borradores, requieren revisión de Jurídica LMD)
- [[Politica de Privacidad]] (borrador completo: responsable, datos, GA4 y cookies, derechos Ley 172-13, 2026-11-19)
- [[Terminos de Uso]] (borrador, 2026-11-19)
- [[Politica de Cookies y Banner]] (borrador: categorías, tabla de cookies y texto del banner Aceptar/Rechazar, 2026-11-19)
- [[Declaracion de Accesibilidad]] (borrador: AA sobre WCAG 2.2, B2:2017, canal de reporte, 2026-11-19)
- [[Politica de Gestion de Portales Web]] (esqueleto A2 1.06, responsables por confirmar, 2026-11-19)
- [[Politica de Contrasenas y MFA]] (esqueleto A2 5.05.o, 2026-11-19)
- [[Checklist HU-T4 Paquete Documental A2]] (estado de cada documento exigido por A2:2023 y B2, 2026-11-19)

## Contenido de páginas internas (copywriter, 2026-11-21)
- [[Inventario de Paginas Internas]]
- [[Propuesta de Contenido - Arquitectura y Plantilla de Pagina Interna]]
- [[Propuesta de Contenido - Sobre Nosotros]]
- [[Propuesta de Contenido - Servicios]]
- [[Propuesta de Contenido - Datos Abiertos, Noticias, Reportes y Contacto]]
- [[Propuesta de Contenido - Plan de Migracion y Prioridades]]

## ADR de feature P1 (HU-PR3, architect, 2026-11-21)
- [[ADR 001 - frontera-padre-hijo-y-opciones-del-tema]]
- [[ADR 002 - integridad-de-datos-sellos-y-directorio]]
- [[ADR 003 - activos-base-y-portada-d4]]
- [[ADR 004 - seguridad-pruebas-y-artefacto-de-release]]
- [[ADR 005 - cabecera-pie-migas-y-herramientas]]
- [[ADR 006 - seo-busqueda-y-mapa-del-sitio]]
- [[ADR 007 - medicion-ga4-y-consentimiento]]
- [[Indice de ADR P1 - Parte 1]] · [[Indice de ADR P1 - Parte 2]]
- [[ADR - propuesta-actualizacion-automatica-de-datos]] (architect, rama test-78ab576: viabilidad de actualizar datos de la portada desde portales oficiales con respaldo manual; estado Propuesto, numeración provisional 008; fuentes METM, DIGEIG, DGCP; fases 0 a 4 y preguntas para la CEO, 2026-11-25)
- [[ADR 009 - paginas-internas-faltantes]] (architect, rama Development: anatomía base común A2/B2, familias 1 a 5, CPT `lmd_norma` + `lmd_service_category`, completitud 15 campos A5, `lmd_internal_settings` `autoload=no`, frontera padre/hijo, integración `lmd_dato()`, plan en 6 lotes para `2.3.0-dev`; estado Aprobado, 2026-12-07)
- [[ADR 010 - PHP 8 para WordPress con transparencia en PHP 74]] (architect, infraestructura srvadm01, SEC-11: `lmd.gob.do` a PHP 8.4 y solo `/transparencia` (Joomla 3.10) en un pool PHP 7.4 de un subdominio auxiliar gestionado por Plesk, enrutado con nginx `location ^~` + Apache `<Directory>`, misma URL; PoC aprobada técnicamente; plan en fases 0 a 4 con rollback y retirada futura de 7.4; estado Aceptado 2026-12-10, ejecución pendiente de autorizar la Fase 0)
- [[Analisis - migrar transparencia a WordPress]] (architect, 2026-12-10: comparativa ADR 010 / Joomla 4-5 / migración a WordPress con plugin `lmd-transparencia` + tema; recomendada ADR 010 ahora + migración a WordPress tras renovar la A3; estado Decidido 2026-12-10: opción (d))
- [[Ejecucion - ADR 010 Fase 0 parcial]] (backend-dev, 2026-12-10: Fase 0 cumplida con pendientes de navegador para qa-engineer; 0 errores fatales en PHP 8.4; producción intacta)
- [[QA - adr-010-php84-wordpress-transparencia-php74]] (qa-engineer, 2026-12-11: Fase 0 APROBADO; pendiente verificación visual del dueño en navegador; hallazgos H-1 a H-4 de severidad baja)
- [[Ejecucion - ADR 010 Fase 1]] (backend-dev + code-reviewer, 2026-12-11: Fase 1 en producción completada y APROBADA; copias y subdominio auxiliar php74-transparencia listos; siguiente compuerta G2)
- [[Ejecucion - ADR 010 Fase 2]] (backend-dev + code-reviewer, 2026-12-11: /transparencia ya en el pool auxiliar PHP 7.4; APROBADO; observación 24 h hasta 2026-12-12 09:24 AST)

## Implementación
- [[Sprint 4 - Registro de Implementacion]]
- [[Sprint 5 - Registro de Implementacion]] (commits, decisiones y pendientes de S5; reconstruido 2026-11-23)
- [[Sprint 6 - Registro de Implementacion]] (commits, decisiones, desviaciones N-1/N-2/N-3, las 13 menores y la clave de localStorage; 2026-11-23)
- [[ADR 008 Fase 1 - Registro de Implementacion]] (backend-dev, rama Development sin commit: capa de dato gestionado solo manual, `lmd_dato()`, página "Fuentes de datos", 43 de 43 CA, 113 casos PHP en verde, versión 2.2.0-dev; pendiente de QA y revisión, 2026-11-27)
- [[ADR 009 - Registro de Implementacion]] (backend-dev + frontend-dev, rama Development, commit local `1ece368` sin push: anatomía base común A2/B2, familias 1 a 5, CPT `lmd_norma`, taxonomías `lmd_norma_tipo` y `lmd_service_category`, `lmd_internal_settings` `autoload=no`, 15 campos A5, 5 meta-boxes, submenú en bandeja vertical, barra segmentada y tarjetas de noticias compactas; 79 files changed, 132 casos PHP / 2618 aserciones y 7/7 suites Node en verde, versión 2.3.0-dev; QA y Code Review: **APROBADO**, 2026-12-08)

## Fixes
- [[Fix - limpiar-municipio-al-cambiar-provincia]]
- [[Fix - restaurar-diseno-original-portada]] (frontend-dev: aspecto original de Servicios, Directorio y Noticias sin Tailwind, desviaciones y evidencia, 2026-11-23)
- [[Fix - correcciones-qa-portada-s6]] (frontend-dev: D-1 a D-6 del QA, alto contraste, franja OGTIC sin terceros, HU-20.2, 2026-11-23)
- [[Fix - adaptar-diseno-inicial-a-normativa-y-contenido-editable]] (frontend-dev, rama test-78ab576: normativa sin cambiar la estructura, 198 campos editables en Personalizar > Portal LMD, plantillas faltantes, guía para la persona editora, desviaciones y pendientes, 2026-11-24)
- [[Fix - limpieza-menciones-herramienta-plan]] (auditoría y plan de limpieza de menciones de la herramienta de IA; sin ejecutar, 2026-11-24)
- [[Fix - limpieza-menciones-herramienta-ejecucion]] (ejecución de la limpieza: tabla de hashes, respaldos y verificación, 2026-11-25)
- [[Fix - fase-0-conector-directorio-adr-008]] (backend-dev: Fase 0 del ADR 008; conector METM sin datos de prueba, token solo por constante, lista blanca https, limites, stale-if-error y avisos; vigencia de sellos; 70 casos PHP en verde, 2026-11-25)
- [[Fix - token-actualizador-solo-constante]] (backend-dev: el actualizador del tema lee el token de GitHub solo de la constante LMD_THEME_GITHUB_TOKEN; el de la BD se ignora y se avisa; sin formulario; 85 casos PHP en verde, 2026-11-26)
- [[Fix - submenu-bandeja-desplegable]] (frontend-dev, rama Development: submenú del menú principal en escritorio como bandeja vertical bajo el ítem padre `top: 100%`, ajuste derecho, alto contraste, `A++` y flujo móvil `<= 991 px`; QA Segunda ronda: **APROBADO**, 7/7 suites Node, 132 casos PHP y CDP en tema hijo y padre | Code Review: **APROBADO** [0 Bloqueantes · 0 Importantes · 0 Menores], 2026-12-07)
- [[Fix - barra-herramientas-y-tarjetas-noticias]] (frontend-dev, rama Development: barra de herramientas en dos clusters segmentados cohesivos y tarjetas de noticias compactas sin colisión `.p-5` en portada y `/noticias/`; QA: **APROBADO**, 132 casos PHP, 7/7 suites Node y CDP en tema hijo y padre | Code Review: **APROBADO** [0 Bloqueantes · 0 Importantes · 0 Menores], 2026-12-08)
- [[Fix - header-centrado-logo-y-foco-carrusel]] (frontend-dev, rama Development, commit local `9883b8b` sin push: menú principal centrado en `>= 992 px`, `.topbar .container` unificado `1280px` + `1.5rem` en `>= 768 px` con `0 px` de desfase entre portada e internas, y reemplazo autorizado de D-15 con `height: 100%`, `object-fit: cover` y `object-position: center 68%` en el carrusel; QA: **APROBADO**, 7/7 suites Node, 132 casos PHP y CDP en tema hijo y padre | Code Review: **APROBADO** [0 Bloqueantes · 0 Importantes · 0 Menores], 2026-12-08)
- [[Fix - linea-menu-fecha-paginas-y-herramientas-flotantes]] (frontend-dev, rama Development, commit local `9883b8b` sin push + ajuste FAB circular pendiente de commit: línea activa del menú próxima al texto (`::after` `bottom: 8px`), omisión de `"Última actualización"` en `page` preservando `post`/`service`/`legal-meta-box`, y FAB circular `52×52 px` solo con icono universal de accesibilidad ausente en Inicio; QA: **APROBADO**, `133` casos PHP / `2634` aserciones, `7/7` suites Node y Chrome CDP `366/366` en tema hijo y padre | Code Review: **APROBADO** [0 Bloqueantes], 2026-12-08)
- [[Fix - migas-de-pan-y-titulo-duplicado]] (frontend-dev, rama Development, pendiente de commit: alineación de `.lmd-migas .container` y `.lmd-page > .container` a `1280px` + `1.5rem`, icono `ri-home-4-line`, chevron CSS `#94a3b8` y pastilla `[aria-current="page"]`, retiro de `box-shadow` heredado en `.page-header`/`.lmd-page-header` y `lmd_strip_duplicate_leading_heading()` con `DOMDocument` seguro en `the_content`; QA Segunda ronda: **APROBADO**, `134` casos PHP / `2648` aserciones, `7/7` suites Node y Chrome CDP `204/204` en tema hijo y padre | Code Review: **APROBADO** [`0 Bloqueantes · 0 Importantes · 0 Menores`], 2026-12-08)

## QA
- [[QA - Fix limpiar-municipio-al-cambiar-provincia]]
- [[QA - restaurar-diseno-original-portada-y-sprints-5-6]] (qa-engineer: fix de diseño original, cierre S5, actualizador y Sprint 6; RECHAZADO por alto contraste roto, peticiones a Google y HU-20.2 incompleta, 2026-11-23)
- [[Decision - Aprobacion Revelacion 2026-11-19]]
- [[Decision - Aprobacion Estructura 2026-11-19]]
- [[Solicitud a Comunicaciones - Marca Institucional]]
- [[Datos Institucionales Oficiales]]
- [[Decision - Aprobacion ADR Sistema 2026-11-19]]
- [[Decision - Autonomia de Ejecucion 2026-11-19]]
- [[Decision - Entorno Aislado Local 2026-11-21]]
- [[Decision - Ajustes UX P1 2026-11-21]]
- [[Review - Sprint 4 ADR 001]]
- [[Decision - Token METM y Actualizador 2026-11-22]]
- [[Decision - Restaurar diseno original portada 2026-11-23]] (CEO: colores `--lmd-orig-*` permitidos solo en `tokens.css`; enmienda al ADR 003, 2026-11-23)
- [[Decision - Paginas Internas Faltantes 2026-12-07]] (dueño + investigación normativa: Secretario General, ICAM servicio interno, Dependencias no publicada, menú Contacto, retiro de /extensiones/ y permanencia de /foro/, Datos abiertos bajo Servicios, orden de 7 enlaces en INFÓRMESE y canal de corrección provisional en Contacto, 2026-12-07)
- [[QA - rama-test-78ab576-normativa-y-contenido-editable]] (qa-engineer: rama test-78ab576, normativa y contenido editable; RECHAZADO por titulo de mesa de ayuda ilegible, contraste en Transparencia, desborde en busqueda a 320 px y Espacio en submenu; 2026-11-24)
- [[Revision - rama-test-78ab576-normativa-y-contenido-editable]] (code-reviewer: APROBADO CON OBSERVACIONES, 0 bloqueantes, 2 importantes, 8 menores; HEAD d43b20b; 2026-11-24)
- [[QA - reverificacion-correcciones-portada-s6]] (qa-engineer: re-verificación de D-1 a D-6; RECHAZADO por D-8 nombre de cabecera 1,71:1 en alto contraste, D-9 botón de menú cortado a 320 px y D-10 href=# en shortcodes, 2026-11-23) | Segunda ronda: APROBADO (D-8, D-9, D-10 corregidos)
- [[QA - token-actualizador-solo-constante]] (qa-engineer: token del actualizador solo por constante; APROBADO por revisión estática, suite PHP no ejecutada por BD apagada; B-1 baja, 2026-11-26)
- [[QA - adr-008-fase-1-dato-gestionado]] (qa-engineer: ADR 008 Fase 1, capa de dato gestionado; RECHAZADO por CA-10.1: el Personalizador pasa `lmd_datos_manual_meta` y `lmd_datos_config` a autoload on desde el segundo guardado (B-1 media); B-2 baja guardia sin add_option; 42 de 43 CA OK, 113 casos dev en verde y caso de regresión QA en rojo, 2026-11-27). Segunda ronda: APROBADO, B-1 a B-4 cerrados, suite 117 casos y 2403 aserciones en verde, sin desborde a 320/375/480 px y 768/1280 iguales a HEAD (2026-11-27)
- [[Revision - portada-y-sprints-5-6]] (code-reviewer: cierre S5, HU-16.2, Sprint 6, fix de diseño y correcciones QA; APROBADO CON OBSERVACIONES, 0 bloqueantes, 4 importantes, 2026-11-23)
- [[Aprendizaje - inventario-diseno-inicial-78ab576]] (inventario del diseno inicial de la rama test-78ab576, 2026-11-23)

- [[QA - adr-009-paginas-internas-faltantes]] (qa-engineer: ADR 009, anatomía base común y páginas internas faltantes 2.3.0-dev en rama Development; RECHAZADO por B-1 fallo en `plantillas-catalogo.php` tras poblar `toolbar.php`, B-2 desborde horizontal a 320/768/1280 px en `home.php`/`archive.php`/`news-single.php` [CA-35, CA-37], B-3 filas huérfanas en `wp_postmeta` al borrar servicios y B-4 imprecisiones en `README.md`; 42 de 44 CA OK, 127 casos PHP / 2500 aserciones / 5 fallos, 7 suites Node en verde, 41/41 casos límite PHP en verde, 2026-12-07) | Segunda ronda: RECHAZADO; B-1, B-3 y B-4 cerrados (PHP 127 casos / 2503 aserciones / 0 fallos, `--grep="qa adr009"` 2 casos / 5 aserciones / 0 fallos, 7/7 suites Node en verde, `0 px` desborde en tema hijo y medida editorial `723 px <= 780 px`), pero Chrome CDP detectó **B-5 (Alta)** rejilla `row-cols-*` colapsada a tarjetas de `6–111 px` en `home.php`/`archive.php`/`news-single.php` por colisión con `ssd-lib` (Bootstrap 4) y **B-6 (Media)** desborde `+10 px` (`330 > 320`) en `.footer-bottom-right` de `footer-light.php` (tema padre) a `320 px` con `A++` (2026-12-08) | Tercera ronda: **APROBADO**; B-5 y B-6 cerrados (B-1 a B-6 cerrados, 44/44 CA); PHP **128 casos / 2583 aserciones / 0 fallos**, `--grep="qa adr009"` **2 casos / 5 aserciones / 0 fallos**, **7/7** suites Node en verde (`test-paginas-internas.js` **240/240**), Chrome CDP **54/54** mediciones en tema hijo y tema padre con **`0 px` desborde** en `320 / 768 / 1280 px`, `A++` y Alto contraste, grilla 1/2/3 cols legible (`290 / 330 / 392 px`) y `.footer-bottom-right` sin desborde en tema padre (`305 <= 320`), `0` advertencias PHP y BD restaurada a `liga-municipal-dominicana-child` (2026-12-08) | Cuarta ronda (cierre I-1 y M-1 a M-5): **APROBADO**; PHP **132 casos / 2618 aserciones / 0 fallos**, `--grep="qa adr009"` **2 casos / 5 aserciones / 0 fallos**, **7/7** suites Node en verde (`test-paginas-internas.js` **240/240**) y **9/9** comprobaciones HTTP/WP de I-1 en `http://lmd.local` (2026-12-08)
- [[Revision - adr-009-paginas-internas-faltantes]] (code-reviewer: ADR 009, anatomía base común y páginas internas faltantes 2.3.0-dev sobre Development base 29a1c7c; APROBADO CON OBSERVACIONES: 0 bloqueantes, 1 importante [I-1 campos editables de Contacto/Carta en meta-box], 5 menores, 2 sugerencias; PHP 128 casos / 2583 aserciones y 7/7 suites Node en verde, 2026-12-07) | Tanda de cierre (I-1 y M-1 a M-5): **APROBADO** (`0 Bloqueantes · 0 Importantes · 0 Menores`, conservando `S-1` y `S-2`); PHP **132 casos / 2618 aserciones / 0 fallos**, `--grep="qa adr009"` **2/2**, **7/7** suites Node en verde, `php -l` **5/5**, `node --check` **1/1** y `0` menciones de IA (2026-12-08)

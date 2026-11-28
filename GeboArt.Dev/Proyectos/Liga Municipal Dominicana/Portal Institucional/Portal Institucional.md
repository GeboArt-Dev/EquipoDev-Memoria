---
tags: [portal-institucional-lmd, inicio]
---
# Portal Institucional LMD

Índice del proyecto. Organización: GeboArt.Dev. Cuenta: [[LMD]].
- [[Perfil-Cliente]] (RESPIRA: Revelación, 2026-11-19)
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
- [[Pendientes]] (compuertas y bloqueos abiertos: BLK-RESPIRA-PortalInstitucionalLMD-20261119)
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

## UX P1 (HU-PR2, ux-designer, listas para ADR de feature, 2026-11-21)
- [[UX - integridad-de-datos-sellos-y-directorio]] (estados del directorio, ficha en METM avisada, chip de dato, sello en el pie, mantenimiento)
- [[UX - activos-base-y-portada-d4]] (portada D4 móvil y escritorio, estilos destacada y carrusel conmutables, estados vacío y sin JS)
- [[UX - cabecera-pie-migas-y-herramientas]] (cabecera SDD, enlaces de interés, pie con acordeones, migas, barra de herramientas, impresión; tabla común de comandos search.py)
- [[UX - seo-busqueda-y-mapa-del-sitio]] (resultados con conteo, filtros, estados y mapa del sitio)
- [[UX - medicion-ga4-y-consentimiento]] (banner Aceptar/Rechazar de igual peso, panel de preferencias, reapertura desde el pie)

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

## Implementación
- [[Sprint 4 - Registro de Implementacion]]
- [[Sprint 5 - Registro de Implementacion]] (commits, decisiones y pendientes de S5; reconstruido 2026-11-23)
- [[Sprint 6 - Registro de Implementacion]] (commits, decisiones, desviaciones N-1/N-2/N-3, las 13 menores y la clave de localStorage; 2026-11-23)
- [[ADR 008 Fase 1 - Registro de Implementacion]] (backend-dev, rama Development sin commit: capa de dato gestionado solo manual, `lmd_dato()`, página "Fuentes de datos", 43 de 43 CA, 113 casos PHP en verde, versión 2.2.0-dev; pendiente de QA y revisión, 2026-11-27)

## Fixes
- [[Fix - limpiar-municipio-al-cambiar-provincia]]
- [[Fix - restaurar-diseno-original-portada]] (frontend-dev: aspecto original de Servicios, Directorio y Noticias sin Tailwind, desviaciones y evidencia, 2026-11-23)
- [[Fix - correcciones-qa-portada-s6]] (frontend-dev: D-1 a D-6 del QA, alto contraste, franja OGTIC sin terceros, HU-20.2, 2026-11-23)
- [[Fix - adaptar-diseno-inicial-a-normativa-y-contenido-editable]] (frontend-dev, rama test-78ab576: normativa sin cambiar la estructura, 198 campos editables en Personalizar > Portal LMD, plantillas faltantes, guía para la persona editora, desviaciones y pendientes, 2026-11-24)
- [[Fix - limpieza-menciones-herramienta-plan]] (auditoría y plan de limpieza de menciones de la herramienta de IA; sin ejecutar, 2026-11-24)
- [[Fix - limpieza-menciones-herramienta-ejecucion]] (ejecución de la limpieza: tabla de hashes, respaldos y verificación, 2026-11-25)
- [[Fix - fase-0-conector-directorio-adr-008]] (backend-dev: Fase 0 del ADR 008; conector METM sin datos de prueba, token solo por constante, lista blanca https, limites, stale-if-error y avisos; vigencia de sellos; 70 casos PHP en verde, 2026-11-25)
- [[Fix - token-actualizador-solo-constante]] (backend-dev: el actualizador del tema lee el token de GitHub solo de la constante LMD_THEME_GITHUB_TOKEN; el de la BD se ignora y se avisa; sin formulario; 85 casos PHP en verde, 2026-11-26)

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
- [[QA - rama-test-78ab576-normativa-y-contenido-editable]] (qa-engineer: rama test-78ab576, normativa y contenido editable; RECHAZADO por titulo de mesa de ayuda ilegible, contraste en Transparencia, desborde en busqueda a 320 px y Espacio en submenu; 2026-11-24)
- [[Revision - rama-test-78ab576-normativa-y-contenido-editable]] (code-reviewer: APROBADO CON OBSERVACIONES, 0 bloqueantes, 2 importantes, 8 menores; HEAD d43b20b; 2026-11-24)
- [[QA - reverificacion-correcciones-portada-s6]] (qa-engineer: re-verificación de D-1 a D-6; RECHAZADO por D-8 nombre de cabecera 1,71:1 en alto contraste, D-9 botón de menú cortado a 320 px y D-10 href=# en shortcodes, 2026-11-23) | Segunda ronda: APROBADO (D-8, D-9, D-10 corregidos)
- [[QA - token-actualizador-solo-constante]] (qa-engineer: token del actualizador solo por constante; APROBADO por revisión estática, suite PHP no ejecutada por BD apagada; B-1 baja, 2026-11-26)
- [[QA - adr-008-fase-1-dato-gestionado]] (qa-engineer: ADR 008 Fase 1, capa de dato gestionado; RECHAZADO por CA-10.1: el Personalizador pasa `lmd_datos_manual_meta` y `lmd_datos_config` a autoload on desde el segundo guardado (B-1 media); B-2 baja guardia sin add_option; 42 de 43 CA OK, 113 casos dev en verde y caso de regresión QA en rojo, 2026-11-27). Segunda ronda: APROBADO, B-1 a B-4 cerrados, suite 117 casos y 2403 aserciones en verde, sin desborde a 320/375/480 px y 768/1280 iguales a HEAD (2026-11-27)
- [[Revision - portada-y-sprints-5-6]] (code-reviewer: cierre S5, HU-16.2, Sprint 6, fix de diseño y correcciones QA; APROBADO CON OBSERVACIONES, 0 bloqueantes, 4 importantes, 2026-11-23)
- [[Aprendizaje - inventario-diseno-inicial-78ab576]] (inventario del diseno inicial de la rama test-78ab576, 2026-11-23)

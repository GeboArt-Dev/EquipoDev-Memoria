---
tags: [portal-institucional-lmd, spec, indice]
fecha: 2026-11-21
estado: Specs listas para UX y ADR (HU-PR1)
---
# Índice de Specs P1: Portal Institucional LMD

Proyecto: [[Proyectos/Liga Municipal Dominicana/Portal Institucional/Portal Institucional]] · Plan: [[Estimacion de Historias]] · ADR de sistema: [[Proyectos/Liga Municipal Dominicana/Portal Institucional/Sistema/ADR-Hibrido|ADR-Hibrido]] · Autonomía: [[Decision - Autonomia de Ejecucion 2026-11-19]]

Las 7 Specs cubren las épicas EP-10 a EP-20 (HU-PR1: máximo 7 notas). Las historias de la bolsa B (dueño y externos) y las de Nivel 3 (HU-T9, HU-16.4) aparecen solo como dependencias.

| # | Spec | Épicas | Historias | Sprint | CA del ADR | Requiere UX |
|---|---|---|---|---|---|---|
| 1 | [[Spec - frontera-padre-hijo-y-opciones-del-tema]] | EP-10 | HU-10.1, HU-10.2, HU-10.3, HU-10.4, HU-18.5 | S4 (HU-18.5 en S8) | CA-03, CA-04, CA-05 | No (solo el Customizer nativo) |
| 2 | [[Spec - integridad-de-datos-sellos-y-directorio]] | EP-11, EP-12, EP-19 | HU-11.1 a HU-11.4, HU-12.1 a HU-12.3, HU-19.1, HU-19.2 | S4 a S8 | CA-01, CA-02, CA-06, CA-07, CA-08 | Sí (estados del directorio, chip, sello, ficha externa) |
| 3 | [[Spec - activos-base-y-portada-d4]] | EP-13, EP-14 | HU-13.1 a HU-13.3, HU-14.1 a HU-14.4, HU-18.4 | S4 a S6 (HU-14.3 y HU-18.4 en S8) | CA-10, CA-11, CA-18 | Sí (portada D4 y estilos de Actualidad) |
| 4 | [[Spec - cabecera-pie-migas-y-herramientas]] | EP-20, EP-15 (parcial), EP-18 (parcial) | HU-20.2, HU-20.3, HU-20.4, HU-15.2, HU-15.3, HU-18.3 | S5 a S7 (HU-20.4 en S9) | CA-17 (y CA-05 con axe) | Sí (cabecera, pie, migas, barra) |
| 5 | [[Spec - seo-busqueda-y-mapa-del-sitio]] | EP-15 (parcial) | HU-15.1, HU-15.4, HU-15.5 | S6 a S7 | CA-14, CA-15, CA-16 | Sí (resultados de búsqueda y mapa del sitio) |
| 6 | [[Spec - medicion-ga4-y-consentimiento]] | EP-17 | HU-17.1 a HU-17.4 | S6 a S7 (HU-17.4 en S9) | CA-12, CA-13 | Sí (banner de consentimiento) |
| 7 | [[Spec - seguridad-pruebas-y-artefacto-de-release]] | EP-16, EP-18 (parcial), EP-11 (parcial) | HU-16.1 a HU-16.3, HU-11.5, HU-18.1, HU-18.2, HU-T8 | S3 a S8 | CA-09, CA-19, CA-20 | No |

**Cobertura:** CA-01 a CA-20 asignados (20 de 20). Las historias de código de P1 de EP-10 a EP-20 están todas asignadas. HU-T7 (fix de provincia) sigue su flujo de fix y no tiene Spec.

**Entregables UX que se derivan (HU-PR2):** 5 notas `UX/UX - <feature>.md`, para las Specs 2 a 6.

## Dudas críticas para el dueño
1. **HU-00.2 no está hecha** `[Seguro]`: el ADR y la Matriz siguen describiendo Matomo y guardan el ID de GA4 en opciones. Bloquea el ADR de feature de la Spec 6.
2. **Q5, entorno aislado**: sin autorización antes del 2026-12-18, CA-18 y CA-19 quedan como no verificados.
3. **Q4**: falta el responsable de cargar los indicadores y de verificar los sellos (Specs 2 y 3).
4. **Comunicaciones**: falta confirmar que una noticia sin lugar queda fuera de la portada (HU-14.4).

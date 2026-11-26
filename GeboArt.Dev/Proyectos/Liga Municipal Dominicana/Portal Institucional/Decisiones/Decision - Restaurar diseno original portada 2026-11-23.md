---
tags: [portal-institucional-lmd, decision]
fecha: 2026-11-23
decide: CEO
---
# Decision - Restaurar diseno original de la portada (2026-11-23)

Proyecto: [[Proyectos/Liga Municipal Dominicana/Portal Institucional/Portal Institucional]] · ADR afectado: [[ADR 003 - activos-base-y-portada-d4]] (enmienda 2026-11-23) · Fix: [[Fix - restaurar-diseno-original-portada]], [[Fix - correcciones-qa-portada-s6]] · Revisión: [[Revision - portada-y-sprints-5-6]]

## Decisión
La CEO pidió que Servicios, Directorio y Noticias de la portada recuperen el aspecto del diseño "Stitch" (Tailwind, D2) que existió en `Development` entre 7460d82 y 82ac2bd y que el Sprint 5 retiró en 872b044. Se implementa **sin Tailwind ni terceros** (CSS propio `home-original.css`) sobre el código actual de `Development`; **no** se restaura 82ac2bd.

## Consecuencias
- Los colores `#BB001E` y `#002D5D` (retirados por el ADR 003 §5.1 y CA-10) vuelven **solo** como `--lmd-orig-*` en `tokens.css`; `#0A2540` sigue retirado. Responde la pregunta abierta "¿`#002D5D` es color de marca?" (sí, para esta portada, por decisión de la CEO).
- Se conservan Poppins autoalojada, sprite local, orden D4, hero, Dato, Rendición, barra de herramientas y la ausencia de contenido de relleno.
- El alto contraste prevalece sobre la paleta original (defecto D-1 del QA, corregido).
- 13 desviaciones menores registradas (valor original, valor nuevo y razón) en el Fix; la más relevante es el icono ámbar `#d97706` ajustado a `#d07005` por contraste 1.4.11.
- Línea base: la rama `Production` (3b9eea2, v1.1.2) no contiene el diseño con Tailwind; si la CEO se refería a la portada Bootstrap de Production, hay que repetir la comparación.

## Trazabilidad
Enmienda fechada en el ADR 003; pruebas `test-activos-portada.js`, `test-sin-terceros.js` y `test-alto-contraste.js`.

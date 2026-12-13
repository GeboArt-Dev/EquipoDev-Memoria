---
tags: [smart-logic-solutions, fix]
---
# Fix - Pausa bot motivo bloqueado

Índice: [[Proyectos/Smart Logic Solutions/Inicio]] · QA: [[QA - Hotfix pausa bot motivo]]

## Síntoma
En producción, "Pausar el bot" (ej. factura GE-D18854) abre el SweetAlert con el campo "Motivo de la pausa", pero no se puede escribir y "Sí, pausar" no responde.

## RCA
- `CapaPresentacionAdmin/Js/WhatsAppBot/WA_Listas_Ruta.js:150` abría `#waModalListas` con `getOrCreateInstance(el[0]).show()` (focus por defecto = true).
- Bootstrap 5.3.8 activa el FocusTrap (`_config.focus && _focustrap.activate()`), que en `focusin` fuera del modal devuelve el foco al modal. El Swal v1 cuelga de `<body>`, así que el input pierde el foco; con el motivo vacío `preConfirm` (l.176) llama a `showInputError`, que pide foco y lo vuelve a perder.
- Precedente: `WA_Panel.js:290` y `WA_Config_Panel.js:392` ya usan `{ focus: false }`.
- No verificado en navegador; la causa sale de leer el código y la fuente de Bootstrap.

## Parche
`WA_Listas_Ruta.js:150-151`: `getOrCreateInstance(el[0], { focus: false }).show()`. Novedad 2.12.3 (Interno) en `Notas_Version.js`, clave `NOVEDADES.Interno = '2026-12-v2123'` en `Tutor.js`, entrada en README. Rama `fix/pausa-bot-motivo` desde `origin/production`, sin commit ni push.

## Test de regresión
`Tests/WhatsAppBot/wa-listas-pausa-foco.test.js` (estático): falla con el código anterior (1 pasa, 1 falla) y pasa con el parche.

## Resultados QA
APROBADO: 544 JS y 2078 C# en verde; compilación Debug correcta.

## Veredicto del reviewer
APROBADO, 0 bloqueantes.
- M1: un PR directo a production requiere autorización del dueño.
- M2: portar el fix a development como 2.15.2 con clave Interno `'2026-12-v2152'`.
- m1 (a futuro): con `focus:false` el modal no atrapa Tab; mejor reactivar el trap y desactivarlo solo mientras el Swal está abierto.

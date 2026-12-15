---
tags: [Smart Logic Solutions, fix]
---
# Fix - Traza E37 ruta desconocida

Proyecto: [[Proyectos/Smart Logic Solutions/Inicio]]. Rama `fix/e37-ruta-traza` (sin commit). Entra como v2.23.3 (parche; lo sube el CI).

## Causa
- `PlanificadorOrden.PromesaIncumplida` emite E37 con `Detalle = "ruta X -> Y"`.
- `ProcesadorOrden` guardaba el payload genérico `{ detalle }`.
- `WA_Traza.js` (E37) lee `d.ruta` y `d.siguiente`; sin ellos `rutaTxt` devuelve "R?" y no muestra "Pasa a R...".
- `wa-traza.test.js` pasaba `{ruta, siguiente}` a mano, por eso no lo detectaba.

## Cambio
- Backend: payload E37 = `{ ruta (la incumplida), siguiente (la nueva), detalle }`.
- JS: `rutasPromesa` toma las rutas de `detalle` ("ruta X -> Y") cuando el evento histórico solo lo trae.
- Novedad interna 2.23.3 en `Notas_Version.js`; clave `2026-12-v2233` en `Tutor.js`; README.

## Pruebas
- C#: `Test_BotB9_Orden_E37_Payload_Ruta_Y_Siguiente` (2853 en verde).
- JS: payload real e histórico en `wa-traza.test.js` (1156 en verde).

## Mismo desajuste en otros eventos (sin arreglar)
Los eventos de `PlanificadorOrden` que pasan por el camino genérico `{ detalle }` no cuadran con lo que lee la traza:
- E31 (ruta ofrecida pasa a la siguiente): detalle "ruta X -> Y", la traza espera `de`/`a`; muestra el título genérico "Pasa a la siguiente ruta".
- E34 desde el planificador (plazo 48 h): detalle "PLAZO_48H/sub", la traza espera `motivo`/`submotivo`.
- E33 "Cierre aplazado": funciona (la traza busca "aplazado" en el JSON).

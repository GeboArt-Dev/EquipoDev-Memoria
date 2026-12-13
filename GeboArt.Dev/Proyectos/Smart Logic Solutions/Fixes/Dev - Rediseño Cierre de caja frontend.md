---
tags: [Smart Logic Solutions, dev]
---
# Dev - Rediseño Cierre de caja frontend (ADR 015, entrega 1)

Proyecto: [[Proyectos/Smart Logic Solutions/Inicio]]. Rama `feat/136-rediseno-cierre` en el worktree `SLS-wt-136b`. Sin commit ni push.

## Implementado
- Vista `Cierre_Caja.cshtml` de seis secciones con estado escrito por sección, resumen fijo y barra inferior móvil con hoja deslizable; carga automática con hoy, botón Actualizar; «—» cuando no hay dato.
- `Cierre_Caja_Contador.js`: contador por denominación (10 filas, − y + de 44 px, sin centavos); el efectivo es solo la suma.
- `Cierre_Caja_Transferencias.js`: lista precargada de solo lectura, chip con icono y texto por estado, modal «Verificar con el banco» con filtro, impresión y enlace a comprobantes.
- `Cierre_Caja.js` y `_Reglas.js`: flujo Confirmar/Corregir con `{fecha, denominaciones, efectivo}`, Rehacer con desglose, estados de sección, resumen único para sus tres ubicaciones.
- Ticket con desglose (solo cantidad > 0, total y aviso «Desglose no disponible»); Dashboard sin «Ganancia SLS hoy» a ciegas; ruta `Cierre_Caja_Transferencias_Verificar`.
- Novedades 2.17.0 (Interno) en `Notas_Version.js`, clave `2026-12-v2170` en `Tutor.js`, README (registro de cambios). `VERSION` y `Web.config` intactos.

## Pruebas
JS CI (Etiquetas, Notas, Liquidacion, WhatsAppBot, Mensajero, Recogida, Recepcion, CierreCaja): 744 en verde (697 antes). Nuevas: contador, transferencias, rediseno; reescritas las de pantalla, ciego, retiro y ticket.

## Pendiente
- Revisión manual de accesibilidad y viewports 360/768/1280 en navegador.
- Contrato real con backend sin verificar en vivo (se programó contra el ADR).
- Tests C# y migraciones: del backend-dev.

## Correcciones tras QA (entrega 1)
- B-1: montos null (por confirmar) y totales de grupo null se muestran «—» (usa `montoODash`; el 0 real sigue como RD$ 0.00).
- B-2: la lista de ③ indica «Con comprobante» / «Sin comprobante» con icono y texto (`comprobanteId`).
- B-4: `desgloseDisponible` se lee de la raíz de la respuesta (con respaldo en `vigente`).
- B-5: novedad 2.17.0 y Tutor ya no prometen «por confirmar» en ③.
- B-3: README con 2373 pruebas de C# y 752 de JS (CT7 y CT8 de QA pasan sin modificarlos). El README no usa secciones con emoji, no se añadieron.

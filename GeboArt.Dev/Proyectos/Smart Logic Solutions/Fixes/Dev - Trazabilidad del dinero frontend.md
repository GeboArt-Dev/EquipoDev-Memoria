---
tags: [Smart Logic Solutions, dev]
---
# Dev - Trazabilidad del dinero frontend (issue #124, ADR 013, v2.14.0)

Enlace: [[Proyectos/Smart Logic Solutions/Inicio]] · ADR [[ADR 013 - Trazabilidad del dinero]] · backend [[Dev - Trazabilidad del dinero backend]]

Worktree `D:\GeboArt.Dev\SLS-wt-124`, rama `feat/124-trazabilidad-dinero`. Sin commit ni push.

## Alcance entregado (F1 a F10)
- F1 Asignación: ventana única «Recibir dinero de {mensajero}» (`CajaRecepcion.abrirMasiva`) y recepción individual (`abrirIndividual`, pagada = confirmación simple). Transferencia informada, efectivo esperado de solo lectura, efectivo entregado prellenado, observación >= 10 y autorización si cambia, tabla plegable con fecha de cobro (`input type=date` solo sin fecha del celular, min = asignación, max = hoy; «(celular)» en texto), referencia y comprobante en pantalla. `ViewBag.PuedeRecibir` (más `FACTURA_DELIVERY_RECIBIR`) gobierna los botones. Sin llamadas a las 5 acciones antiguas; se eliminaron `_MD_Pago_Factura_Delivery*.cshtml` y sus rutas.
- F2 `Cierre_Caja_Autorizacion.js`: variantes `recepcion` y `anular-cobro` (la segunda en estilo de peligro) y ayuda de seguridad ampliada a recepciones.
- F3 «Recepciones de hoy», detalle, «Anular cobro» (reemplazo del mismo total) y «Anular cobro y rehacer el cierre» (`window.SLS_CierreCobroPendiente`, `cuerpo.cobro` en `Cierre_Caja_Rehacer`).
- F4 `Cierre_Caja.js` y vista: bloque «Dinero de los mensajeros» (cobros, ya pagadas, recepciones, diferencias), resumen por mensajero, lista de órdenes, esperado con diferencias, aviso «Pasarán al próximo cierre que se guarde» y pendientes de días anteriores que entran.
- F5 Ticket e impresión: tercera opción «Resumen con detalle de facturas» (`DETALLE_COMPLETO`, suma del detalle = total del resumen) y aviso 51148 para cierres anteriores.
- F6 Historial: columnas «Dif. mensajeros» y «Detalle» (colspan 16) y pestañas solo para administradores (`Cierre_Caja_Trazabilidad.js`). Conciliación: columna «Dif. mensajeros».
- F7 Vistas, `_ConfiguracionRutas.cshtml`, `.csproj` (3 JS nuevos, 2 vistas eliminadas), `Home_Administrador.cshtml` (scripts).
- F8 Pruebas: `Tests/CierreCaja/caja-recepcion.test.js` (nuevo, 14), `Tests/Recepcion/recibo-pago-parcial.test.js` migrado, pruebas de reglas/estático/retiro ajustadas, `Test_Recepcion008_Js_*` en C# apuntan a los archivos nuevos.
- F9/F10 Novedades 2.14.0 en `Notas_Version.js` (validador: válida, 0 infracciones), clave `NOVEDADES` Interno `2026-12-v2140`, README (registro, sección 17, conteo 2112). `modern-web-guidance` consultada («form validation»): errores solo tras enviar y `aria-invalid` sincronizado.

## Desviaciones y hallazgos de backend
1. `Home_Administrador` y `HomeController.CargarModulo` no tenían `ViewBag.PuedeRecibir` (solo `Factura_AsignacionController.Index`, que no tiene vista): se añadió en `HomeController` (corrección mínima).
2. `Factura_Reporte_Conciliacion_Pagos` (entidad) no mapeaba `DETALLE_COMPLETO` ni `DIF_MENSAJEROS` que el SP ya devuelve: se añadieron las dos propiedades.
3. `Tests/WhatsAppBot/wa-sin-traza.test.js` prohíbe «trazabilidad» visible en minúscula: se exceptuó únicamente el texto 51148 pedido por el dueño.
4. Pendiente ajeno: `031_cierre_caja_qa_migracion.ps1` falla 6 comprobaciones desde la 033 (según la nota de backend).

## Resultados
- MSBuild Debug `SLS_MVC.sln`: sin errores.
- `node --test` Etiquetas 31, Notas 26, Liquidacion 62, WhatsAppBot 293, Mensajero 15, Recogida 3, Recepcion 26, CierreCaja 130: todo en verde.
- Suite C# (csc del workflow): `RESULTADOS QA: 2112 APROBADOS, 0 FALLIDOS`.

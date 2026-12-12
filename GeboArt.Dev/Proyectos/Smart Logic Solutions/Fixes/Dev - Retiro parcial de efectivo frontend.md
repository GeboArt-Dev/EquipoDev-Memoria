---
tags: [Smart Logic Solutions, dev]
---

# Dev - Retiro parcial de efectivo (frontend, issue #130)

Proyecto: [[Proyectos/Smart Logic Solutions/Inicio]]. Worktree `D:\GeboArt.Dev\SLS-wt-130`, rama `feat/130-retiro-parcial-efectivo`, sin commit. Backend: [[Dev - Retiro parcial de efectivo backend]]. Insumos: UX - Retiro parcial de efectivo, ADR 012 (sección 12, F1 a F10).

## Archivos (CapaPresentacionAdmin)
- Nuevo: `Js/Cierre_Caja/Cierre_Caja_Retiro.js` (lista, formulario, impresión, anulación, reimpresión), `Tests/CierreCaja/cierre-caja-retiro.test.js`.
- Modificados: `Js/Cierre_Caja/Cierre_Caja.js`, `_Reglas.js`, `_Ticket.js`, `_Autorizacion.js`, `_Impresion.js`, `_Detalle.js`, `_Historial.js`; `Views/Cierre_Caja/Cierre_Caja.cshtml`, `Historial.cshtml`; `Views/Shared/_ConfiguracionRutas.cshtml`; `CapaPresentacionAdmin.csproj`; Conciliación (`Js/Factura_Reporte/Conciliacion_Pago.js`, `Views/Factura_Reporte/_Conciliacion_Pago.cshtml`); `Js/Dashboard/Dashboard.js`; `Js/Notas_Version.js` (2.13.0); `Js/Tutor.js` (clave `2026-12-v2130`); `README.md` (registro v2.13.0, sección 16, conteo 2099); `Tests/CierreCaja/entorno.js` y `cierre-caja-reglas.test.js` (etiqueta R14).

## Decisiones
- Modal único de autorización extendido (`variante`, `resumenSimple`, `alCancelar`, `accionesError`, `textoEnviando`); texto de seguridad "cierres ni retiros".
- Esperado neto = recibido − retiros válidos, función única `esperadoNeto`; con el cierre guardado, registrar o anular se hace dentro del rehecho con una sola autorización (`solicitud.retiro`).
- Comprobante lo decide el servidor (marca COPIA o ANULADO); sin monto en letras; documento completo solo en el comprobante.
- Descartar el formulario con confirmación en línea (swal no toma foco dentro de un modal de Bootstrap).
- Torre: `window.SLS_CierreRetiroPendiente = {fecha, retiroId}` abre el Cierre de caja en la fecha y resalta la fila.

## Desviaciones
- "Calculado a las" usa el reloj del navegador (el listado no devuelve hora de cálculo).
- Id del título de la lista: `ccRetListaTitulo` (el modal conserva `ccRetTitulo`).
- Nombres de destino tomados del servidor ("Depósito al banco", "Entrega a la oficina").
- Se bloquea en cliente entrega = recibe (D-R10).
- `VERSION` y `Web.config` (`AppVersion`) no se tocan: el CI hace el bump (igual que #122 y #134).
- No se pudo ejecutar `validar-nota.mjs` (rechaza el subcomando en este entorno); la nota se revisó a mano contra la regla editorial (máx. 120 caracteres, sin términos prohibidos).

## Verificación
- `node --test` de todas las suites del CI: 564 pass, 0 fail (CierreCaja 108).
- MSBuild Debug de `SLS_MVC.sln`: compila sin errores.
- Suite C# (csc con la lista del workflow): 2099 aprobados, 0 fallidos (incluye `VistasRazorTests` sobre todas las vistas).

## Pendiente
- Prueba manual en navegador (no hay entorno con base de datos con la migración 033 aplicada en esta sesión): formulario, impresión 80 mm, móvil < 576 px.

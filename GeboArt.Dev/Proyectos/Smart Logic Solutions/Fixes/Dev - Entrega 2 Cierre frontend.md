---
tags: [smart-logic-solutions, dev]
---
# Dev - Entrega 2 Cierre frontend (ADR 015, transferencia desde la entrega)

Proyecto: [[Proyectos/Smart Logic Solutions/Inicio]]. Rama `feat/136-entrega2-transferencias` en el worktree `SLS-wt-136e2` (desde development v2.18.0). Sin commit ni push. Backend en paralelo: contratos tomados del ADR 015 (§5.3, §5.5-5.7); pendiente cotejar con `Dev - Entrega 2 Cierre contratos`.

## Implementado
- **Mis entregas**: botón «El cliente pagó por transferencia» (hoja con «Todo (RD$ x)» / «Una parte» y efectivo restante), resumen de lo informado y chip `NO_RECIBIDA` con «Transferencia no recibida: se cobra en efectivo». `Mensajero_Pago.js` (puro) + `Mensajero.js` + modal `MJ_Transferencia`.
- **Pagos por confirmar** (`WA_Pagos.js`): monto, efectivo restante, origen, forma del bot, con/sin comprobante; Confirmar sin importe; «No recibida» con motivo 10-500 en línea.
- **Recepción**: `Caja_Recepcion_Transferencias.js` nuevo (bloque Confirmadas / Por confirmar / No recibidas, motivo en línea). `Caja_Recepcion.js`: sin campo de transferencia, confirmadas precargadas (R-REC-1), acciones con permiso `puedeConfirmar`, reconsulta conservando lo escrito, modo I con transferencia fija y efectivo = resto, vista «solo por confirmar». `Caja_Recepcion_Reglas.js`: sin `transferenciaInformada`.
- **Verificar con el banco**: acciones por fila (`acciones`, `puedeConfirmar`, `puedeAnular`), panel en línea, Anular → Rehacer con `transferencia: { operacion: "ANULAR", transferenciaId, motivo }` (`Cierre_Caja.js`).
- Rutas en `_ConfiguracionRutas.cshtml`; scripts en `Home_Administrador.cshtml` y `Mensajero.cshtml`; CSS del mensajero; csproj (solo `<Content Include>`).
- Novedades 2.19.0 (Interno y Delivery, validadas con `validar-nota.mjs --proyecto`: válida), claves `2026-12-v2190` (Interno y Delivery) en `Tutor.js`, README con v2.19.0.

## Pruebas
JS CI (Etiquetas, Notas, Liquidacion, WhatsAppBot, Mensajero, Recogida, Recepcion, CierreCaja): 849 en verde. Nuevas: `caja-recepcion-transferencias.test.js` (17), ampliadas `mensajero-pago`, `wa-pagos`, `notas-version`, `publicacion-js-csproj`; ajustadas `caja-recepcion` (sin transferencia escrita) y el fixture de contrato de Pagos_Por_Confirmar.

## Desviaciones y supuestos
- `MD_Pago_Factura_Delivery*.js` están vacíos: la recepción individual y masiva vive en `Caja_Recepcion.js`; no se tocaron.
- Se asume que `Mensajero/Facturas` devuelve `TRANSFERENCIA_MONTO` (columna de `sp_Mensajero_Facturas`) y que `Verificar` trae por ítem `transferenciaId`, `codigoId`, `asignacionId` y `cierreId` (los dos últimos no figuran en el JSON de ejemplo del ADR §5.3).
- Si la consulta devuelve error (no éxito) cuando todas las órdenes están por confirmar, la ventana muestra el error de «sin órdenes» en vez de la vista «solo por confirmar»; se espera éxito con `ordenes` vacío y `transferencias.porConfirmar`.
- El fixture `contrato_cliente_servidor.json` (compartido con C#) añade 6 nombres a `Pagos_Por_Confirmar` según ADR §5.7.
- Delivery también cambia su clave de novedades porque el mensajero recibe la nota 2.19.0.

## Pendiente
- Revisión manual de accesibilidad y viewports 360/768/1280.
- Contrato real con el backend sin verificar en vivo.

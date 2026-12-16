---
tags: [smart-logic-solutions, adr]
---
# ADR 020 - Notas de implementacion frontend

Proyecto: [[Proyectos/Smart Logic Solutions/Inicio]]. Rama `feat/287-pago-aplicado-devolucion`, version 2.32.0 (sin commit). Complementa [[ADR 020 - Pago aplicado en devolucion y reasignacion]] y [[ADR 020 - Notas de implementacion backend]].

## Archivos

Nuevo: `Js/WhatsAppBot/WA_Pago_Aplicado.js` (global `WAPagoAplicado`, mas `WAPagoAplicadoConsulta`, `WAPagoAplicadoPanel`, `WAPagoAplicadoAsignacion`).

Editados (CapaPresentacionAdmin): `WA_Chips.js`, `WA_Traza.js`, `Home_A/Devolucion_Reglas.js`, `Home_A/Home_A_Almacen_Accion.js`, `Home_A/Home_A_F_D_Consulta.js`, `Home_A/Home_A_F_D_Asignacion.js`, `Home_A/Home_Administrativo.js`, `Cierre_Caja/Caja_Recepcion*.js` (3), `Mensajero/Mensajero_Pago.js`, `Mensajero/Mensajero.js`, `Entrega_Liquidacion/Liquidacion_Resumen_Render.js`, `Entrega_Liquidacion/Entrega_Liquidacion_Registrar.js`, `CSS/Mensajero/Mensajero.css`, vistas `Home_Administrador.cshtml`, `_Home_A_Delivery_Consulta.cshtml`, `_Liquidacion_Estilos.cshtml`, `CapaPresentacionAdmin.csproj`, `Notas_Version.js`, `Tutor.js`, `README.md`.

Pruebas: `Tests/PagoAplicado/pago-aplicado-frontend.test.js` (22) y el fixture `contrato_cliente_servidor.json` (lecturas de `Pagos_Aplicados`).

## Desviaciones y decisiones
- Enmendado (ADR 020 Enmienda 1): F-1 se implementa como modal «Paquetes en el almacén» en Consulta, con endpoint POST `HomeController.Devoluciones_En_Almacen`; los archivos reales son `Devolucion_Reglas.js` y `Home_A_Almacen_Accion.js`. No hay controlador propio ni pestaña.
- `data-codigo` se agrega al final de los atributos del boton de almacen porque pruebas existentes fijan el orden de `data-nf` y `title`.
- `HA_Error_Asignar` distingue 403 `SIN_PERMISO` (aviso de permiso) de 403 de sesion (`Global.manejarError403`).
- Chips nuevos en cian y gris, sin rojo ni verde (RN-15).
- La fila de devueltas en la liquidacion solo informa; el total recolectado ya descuenta lo no cobrado. Al guardar se envia `NO_COBRADO_DEVOLUCION` con punto decimal.

## Pendiente / sugerencias
- Backend: el JSON del evento E66 no trae el nombre del mensajero; la traza muestra "al nuevo mensajero". Sugerencia: agregar `mensajero` al JSON de E66.
- Pruebas manuales en development (navegador) y concurrencia S-27 / S-29 quedan para QA.
- Linea para `Inicio.md`: `- [[ADR 020 - Notas de implementacion frontend]]`

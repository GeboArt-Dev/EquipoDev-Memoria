---
tags: [smart-logic-solutions, adr, frontend]
---
# ADR 021 - Notas de implementacion frontend

Proyecto: [[Proyectos/Smart Logic Solutions/Inicio]] · ADR: [[GeboArt.Dev/Proyectos/Smart Logic Solutions/ADR/ADR 021 - Transferencia si llego y asignacion con recepcion|ADR 021]]

## #295 La transferencia sí llegó
- Recibir dinero (`Caja_Recepcion_Transferencias.js`, `Caja_Recepcion.js`): botón `btn-success` de 44 px en cada fila de «No recibidas» (solo con `transferenciaId`) y formulario en línea con motivo (10 a 500); sin permiso, el texto «Pide a quien asigna delivery que lo registre». POST a `Caja_Transferencia_Si_Llego` con `donde: "RECEPCION"` y recarga de la consulta al terminar. Funciones puras: `htmlBotonSiLlego`, `htmlSiLlego`, `cuerpoSiLlego`, `buscarNoRecibida`.
- Historial de la factura (`WA_Pago_Metodo.js`, `WA_Panel.pintarPagoTraza`): `puedeSiLlego(p, permiso)` = N vigente, método T o M, corregible, sin pago aplicado y con `transferenciaId`; botón junto a «Corregir método» y modal `modal-lg` (800 px) con `donde: "HISTORIAL"`. El permiso es `window.puedeAsignar_Delivery`; el servidor lo vuelve a validar. Al terminar dispara `waMetodoCorregido`, que recarga el historial. `normalizar` ahora lee `TransferenciaId` y `PagoAplicado`.
- Verificar con el banco (`Cierre_Caja_Transferencias.js`): acción `siLlego` solo con `puedeSiLlego` del servidor en filas NO_RECIBIDA (`donde: "VERIFICAR"`) y chip «Llegó después» con `siLlegoTransferenciaId`.
- Pagos por confirmar: sin cambio (solo lista transferencias P).
- D-9: `TEXTOS_BLOQUEO.CONFIRMADA` ya no menciona «anular la confirmación»; ninguna vista ni script del repositorio conserva ese texto (prueba SL-13).
- Errores que recargan en vez de dejar el formulario: `SI_LLEGO_YA_REGISTRADO`, `ORDEN_RECIBIDA_CAJA`, `TRANSFERENCIA_ESTADO_INVALIDO`, `TRANSFERENCIA_NO_ENCONTRADA` (y, en el historial, `SI_LLEGO_NO_APLICA`, `ORDEN_NO_ENTREGADA`, `INCIDENCIA_ABIERTA`).

## #297 Asignación
- `Devolucion_Reglas.CODIGOS_BLOQUEO` suma `ORDEN_NO_RECIBIDA_RECEPCION` y `ORDEN_NO_ASIGNABLE`: aviso de regla «No se puede asignar» con el texto del servidor. Cubre asignación individual y escáner (ya pasaban por `HA_Avisar_Asignacion`).
- Envíos (`Home_A_F_E_Asignacion.js`) pasa a usar `HA_Avisar_Asignacion` en lugar de un error genérico.

## Novedades y versión
- `Notas_Version.js` 2.33.0 (Interno: Nuevo, Mejorado, Corregido), `Tutor.js` NOVEDADES Interno `2026-12-v2330`, README (2.33.0, 3305 pruebas). VERSION y Web.config sin tocar.

## Pruebas
- `Tests/CierreCaja/si-llego-295.test.js` (17, SL-1 a SL-17); ajustes en `wa-pago-metodo.test.js` (texto D-9), `caja-recepcion.test.js` (selector nuevo) y `contrato_cliente_servidor.json` (`PagoAplicado`).
- node --test (carpetas del CI): 1347 pass, 0 fail. WhatsAppUnitTests.exe: 3305 aprobados, 0 fallidos. MSBuild Debug: exit 0.

## Pendiente
- Prueba Q-5 en development.slsrd.com (flujo completo con el navegador); `puedeAsignar_Delivery` es el proxy del permiso en el historial.

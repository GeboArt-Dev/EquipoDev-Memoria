---
tags: [Smart Logic Solutions, dev]
---
# Dev - Conteo ciego frontend (#136, partes 1 y 4)

Proyecto: [[Proyectos/Smart Logic Solutions/Inicio]]. Contratos: [[Dev - Conteo ciego backend]].
Rama `feat/136-conteo-ciego` (worktree SLS-wt-124), sin commit. Version prevista 2.15.0 (`feat:`).

## Hecho
- Cierre de caja con `ciego:true`: solo cantidades y mensaje de conteo; ocultos SISTEMA, DIFERENCIA, lectura teorica en dinero, dinero de mensajeros y disponible de retiros.
- Confirmar conteo / Corregir conteo (SweetAlert con aviso de registro); Guardar espera a la correccion si los montos cambian.
- Guardar exige observacion (10) y autorizacion si hay faltante final o `primero.diferencia` distinto de 0.
- Primer conteo y correcciones en pantalla, ticket 80 mm, impresion de detalle y detalle guardado.
- Recibir todas: sin esperado ni pendiente en dinero, efectivo entregado vacio y obligatorio, 51175 muestra la diferencia y pide observacion y autorizacion.
- Recepciones de hoy y detalle: `oculto` y `totalesOculto`. Historial: pestana Intentos de recepcion (administradores).
- Novedad 2.15.0 en `Notas_Version.js`, clave `2026-12-v2150` en `Tutor.js`, README (registro, seccion 18, conteo de pruebas).

## Fallos de backend encontrados (corregidos con cambio minimo porque bloqueaban)
1. `Cierre_Caja_Retiro_Listar` emitia `disponible` = efectivo esperado de hoy mientras se contaba. `Listado(..., hoyRevelado)` ahora lo nulifica y emite `disponibleOculto`.
2. `Caja_Recepcion_Detalle` entregaba `intentos` (con `esperado`) a cajeros no administradores. `DetalleRecepcion(d, revelado, incluirIntentos)` los omite salvo administrador.
3. El contrato 3.6 no cubria Listar; conviene anotarlo.

## Pruebas
- node --test: Etiquetas 31, Notas 26, Liquidacion 62, WhatsAppBot 293, Mensajero 15, Recogida 3, Recepcion 26, CierreCaja 158 (total 614), 0 fallos.
- MSBuild Debug SLS_MVC.sln: correcto. Suite C#: RESULTADOS QA 2127 APROBADOS, 0 FALLIDOS.
- Pendiente: prueba manual en navegador con base de datos (no disponible aqui).

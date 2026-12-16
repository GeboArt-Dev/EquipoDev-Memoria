---
tags: [smart-logic-solutions, fix]
---
# Fix - «La transferencia sí llegó» enviaba Recibir pago (v2.33.1, issue #295)

Proyecto: [[Proyectos/Smart Logic Solutions/Inicio]] · Feature de origen: [[Proyectos/Smart Logic Solutions/ADR/ADR 021 - Transferencia si llego y asignacion con recepcion]]

## Problema (reproducido en development 2.33.0, 16/12/2026)
En Asignación › Recibir (cobro individual), la orden VF-D19753 tenía su transferencia en «No recibida». Al pulsar «La transferencia sí llegó», escribir el motivo y confirmar, no se llamó a `Caja_Transferencia_Si_Llego`: se llamó a `Caja_Recepcion_Registrar` y se registró la recepción (todo en efectivo).

## RCA
`#ccTransfSiLlegoForm` (y `#ccTransfMotivoForm` de «No recibida» con motivo) eran `<form>` dentro de `#ccRecForm` (modal individual y masiva). Al insertarse con `.html()` el parser HTML descarta la etiqueta `<form>` anidada, el botón `type="submit"` quedaba dentro de `#ccRecForm` y su envío disparaba el manejador `submit.ccrec` de `#ccRecForm`. Las pruebas existentes solo miraban el HTML generado, no el comportamiento del navegador.

## Cambio
- `Caja_Recepcion_Transferencias.js`: `htmlSiLlego` y `htmlMotivo` generan `div role="group" aria-labelledby` (sin `<form>`), con botones `type="button"` y `data-cc-transf="enviarsillego"` / `"enviarmotivo"`. Foco, `aria-invalid`, mensajes y estilo sin cambios. Los campos son `textarea` (Enter solo hace salto de línea; nunca envía).
- `Caja_Recepcion.js`: el clic delegado de `[data-cc-transf]` llama a `enviarSiLlego()` / `enviarNoRecibida()`; se quitaron los `submit.ccrec` de los sub-formularios. Defensa en `submit.ccrec` de `#ccRecForm` (`envioDeTransferencia`): no registra si el envío viene de un elemento dentro de `#ccRecTransfBloque`, hay una acción en curso o hay una acción abierta y el envío no lo hizo el botón `#ccRecContinuar`.
- Novedad 2.33.1 (Corregido, Interno) en `Notas_Version.js`, aviso `2026-12-v2331` en `Tutor.js`, README (entrada 2.33.1).

## Sitios revisados
- Con el defecto: `Caja_Recepcion_Transferencias.js` (sí llegó y motivo de No recibida) dentro de `#ccRecForm` en individual (`htmlIndividual`) y masiva (`htmlMasiva`); corregidos.
- Sin el defecto: `htmlSoloPorConfirmar` y el bloque de devoluciones (#257, `htmlDevolucionesSinForm`; el contenedor no es form), `htmlSoloDevoluciones` (sin bloque de transferencias), Verificar con el banco (`ccBancoAccionForm` en `#ccBancoCuerpo`, fuera de otro form), modal del historial `WA_Pago_Metodo.js` (`#waModalSiLlego`, botones type=button, modal en body), `WA_Sin_Coordinar_Vista.js` (su propio form de modal).

## Pruebas
- `Tests/CierreCaja/transferencia-form-anidado-295.test.js` (6): sin `<form>` ni submit; simula el modal individual con el código real (sí llegó llama a Si_Llego y no a Registrar; igual el motivo de No recibida); defensa del submit; novedad 2.33.1. Las 5 primeras fallan con el código anterior y pasan con el arreglo.
- Ajustadas: E2-5, SL-6, SL-17 (sin fijar versión) y TJ-REG1.
- Resultados: C# 3306 aprobados, 0 fallidos; node (carpetas del CI) 1355 de 1355.

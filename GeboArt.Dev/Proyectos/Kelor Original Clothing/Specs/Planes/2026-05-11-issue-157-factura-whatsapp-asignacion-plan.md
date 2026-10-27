---
tipo: spec
proyecto: "Kelor Original Clothing"
estado: no determinado
fecha: null
tags: [kelor-original-clothing, spec]
adaptado: 2026-10-26
---

# Plan issue 157 - Factura WhatsApp no reconocida en asignacion

## Contexto
- Pantalla afectada: `/Factura_Envios/Consulta` (asignacion)
- Factura ejemplo: `FRL2791`
- Sintoma: la UI muestra "Esta Factura no Existe en Envios" antes de asignar.

## Hallazgos de exploracion
1. La validacion UI usa `FACTURA_ENVIO_BUSCAR_WEB` (View `Factura_Envios/Consulta.cshtml`).
2. El SP `FACTURA_ENVIO_BUSCAR_WEB` hace `INNER JOIN CLIENTE` y `INNER JOIN PROVINCIA`.
3. Si la factura existe en `FACTURA_ENVIO` pero el `CLIENTE_ID` o `PROVINCIA` no matchea (caso frecuente en flujo WhatsApp), la consulta devuelve 0 filas.
4. Resultado: falso negativo "no existe" y nunca llega al SP de asignacion.

## Plan de implementacion
1. Ajustar `FACTURA_ENVIO_BUSCAR_WEB` para que la existencia dependa de `FACTURA_ENVIO.CODIGO` y no de joins fragiles.
2. Cambiar joins a `LEFT JOIN` para `CLIENTE` y `PROVINCIA`.
3. Endurecer filtros con `RTRIM/LTRIM` en `CODIGO`.
4. Crear migracion en `DataBaseMs/migrations` que altere el SP en ambiente.
5. Actualizar `README*` de `DataBaseMs` con entrada tecnica de cambio.
6. Validar por inspeccion: la consulta por `NFACTURA` debe retornar fila aunque cliente/provincia no resuelvan.

---
tipo: fix
proyecto: "Kelor Original Clothing"
estado: no determinado
fecha: null
tags: [kelor-original-clothing, fix]
adaptado: 2026-10-26
---

# Plan de Implementación: Fix Consulta de Asignación Delivery

## Problema Detectado
El stored procedure `DELIVERY_FACTURA_ENVIOS_CONSULTA_ESTADO_RANGO_FECHA_WEB` sufrió una regresión (probablemente sobrescrito por un script de sincronización reciente como `v20260614_SYNC...`). Actualmente, el SP contiene un `INNER JOIN PROVINCIA` en lugar de un `LEFT JOIN PROVINCIA`. Esto provoca que las facturas de envíos que no tienen una provincia asignada (por ejemplo, las del flujo de WhatsApp) sean excluidas del resultado y no se muestren al vendedor/mensajero en la vista de Asignación Delivery.

## Propuesta de Solución

1. **Modificar el Baseline del SP:**
   Modificar el archivo `D:\GeboArt.Dev\kelororiginalclothing.com\DataBaseMs\store procedure\dbo.DELIVERY_FACTURA_ENVIOS_CONSULTA_ESTADO_RANGO_FECHA_WEB.StoredProcedure.sql` para cambiar el `INNER JOIN PROVINCIA` por `LEFT JOIN PROVINCIA` en las dos consultas del SP (líneas 100 y 169).

2. **Crear Script de Migración:**
   Crear una nueva migración `D:\GeboArt.Dev\kelororiginalclothing.com\DataBaseMs\migrations\2026-06-25_fix_delivery_factura_envios_consulta_left_join.sql` que aplique el `ALTER PROCEDURE` con la corrección en la base de datos de producción/staging.

3. **Actualizar Documentación:**
   Actualizar el archivo `D:\GeboArt.Dev\kelororiginalclothing.com\DataBaseMs\README.md` registrando la nueva migración en la sección "Cambios recientes", detallando que se restauró el `LEFT JOIN` a `PROVINCIA`.

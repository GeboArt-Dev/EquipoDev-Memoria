---
tags: [smart-logic-solutions, fix]
fecha: 2026-12-07
estado: listo-para-desplegar
version-prevista: 2.4.6
---

# Fix - WhatsApp-Estados-Factura

Proyecto: [[Proyectos/Smart Logic Solutions/Inicio]] · QA: [[QA/QA - WhatsApp-Estados-Factura]]

## RCA
- `006_whatsapp.up.sql:207` y `:232` hacían `SET ESTADO_TEXTO = 'Ubicación Recibida'` / `'Confirmado por Cliente'`, que no existen en el catálogo de `Factura_Delivery` (PENDIENTE, ASIGNADA, E. CLIENTE, RECIBIDA, FACTURADA, DESPACHADA, ANULADA; `001_cambios_core.up.sql:462-469`).
- Filtro por lista negra (`NOT IN ('Entregado','Cancelado')`, también inexistentes) → podía pisar facturas RECIBIDA/ANULADA/FACTURADA o liquidadas y sacarlas de liquidación/recepción.
- Búsqueda `TOP (1)` por últimos 10 dígitos sobre `CELULAR NCHAR(20)` sin `RTRIM` ni orden determinista.

## Parche (migración nueva, la 006 no se edita)
- `mssql_database/migrations/015_whatsapp_ubicacion_confirmacion_segura.up.sql` / `.down.sql` (down restaura la 006 textualmente).
- Los SP ya no tocan `ESTADO`/`ESTADO_TEXTO`; dejan constancia solo en `NOTA` (VARCHAR(MAX), sin recorte; NOTA NULL tolerada).
- Lista blanca: ubicación PENDIENTE, ASIGNADA, DESPACHADA, E. CLIENTE; confirmación ASIGNADA, DESPACHADA, E. CLIENTE. `NLIQUIDACION IS NULL`. `ORDER BY CODIGO_ID DESC`.
- Teléfono normalizado en ambos lados (RTRIM, sin `+ - ( ) .` ni espacios, últimos 10 dígitos; <10 dígitos → 0 filas). Coordenadas NULL o fuera de rango → 0 filas. Confirmación idempotente.
- Firmas de los SP sin cambios (compatibles con `CD_WhatsApp.cs` y `CN_WhatsApp.cs`).

## Pruebas
- `Tests/WhatsAppUnitTests.cs`: 5 tests `Test_WhatsApp015_*`. Resultado: 112/112. `node --test Tests/Notas`: 22/22. MSBuild Debug OK.
- `mssql_database/tests/015_whatsapp_ubicacion_confirmacion_casos.sql`: casos C1-C8 en `BEGIN TRAN ... ROLLBACK`. **Ejecutado OK en BD de pruebas el 2026-12-07** (C1-C8 y ROLLBACK).

## Circuito
- QA: RECHAZADO 1/3 (recorte `RIGHT(...,300)` destruía notas; sin prueba de comportamiento) → APROBADO en revalidación.
- Code reviewer: APROBADO, sin bloqueantes.

## Pendiente antes de desplegar
1. ~~Ejecutar el script de casos~~ **Hecho 2026-12-07:** C1-C8 OK en BD de pruebas (tras quitar BOM y acentos, commit `3cd3b25`). Commit del fix: `1a3fa97`.
2. ~~Decisión del dueño~~ **Resuelto 2026-12-07:** el dueño confirma que, si la factura más reciente del celular ya no está activa, se anota la factura activa más antigua (comportamiento actual de la 015, comentario de cabecera actualizado).
3. Spec `Spec - integracion-whatsapp-backend` (l. 109, 120) y ADR 001 aún dicen que se cambia el estado: alinear.
4. README (versión, registro de cambios, 112 pruebas) tras el release del CI, en commit `docs(...)`.

## Menores (otra tarea)
- La constancia en NOTA se imprime en etiquetas de despacho (heredado de 006): valorar moverla a `SLS_WhatsApp_Mensajes`.
- Búsqueda por celular sin índice (scan completo): columna calculada persistida + índice si crece la tabla.
- Test `Test_WhatsApp015_Up_NotaSinRecorte_Y_ScriptDeCasos` frágil ante reformateo del script.

Commit sugerido: `fix(whatsapp): ubicación y confirmación del cliente ya no pisan el estado de la factura`

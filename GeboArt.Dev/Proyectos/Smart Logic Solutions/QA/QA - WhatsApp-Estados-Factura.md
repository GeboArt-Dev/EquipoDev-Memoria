---
tags: [smart-logic-solutions, qa]
---
# QA - WhatsApp-Estados-Factura (migración 015, parche v2.4.6)

Proyecto: [[Proyectos/Smart Logic Solutions/Inicio]]

## Ejecución (números reales)
- MSBuild Debug SLS_MVC.sln: OK, 0 errores (5 proyectos).
- WhatsAppUnitTests.exe (csc Roslyn, como el README): 111 APROBADOS, 0 FALLIDOS.
- node --test Tests/Notas: 22 pass, 0 fail.
- SQL contra BD: NO cubierto. La única cadena disponible (`_secrets/appSettings.secrets.config`) apunta a un servidor remoto (site4now), no a una BD local de desarrollo; no se ejecutó nada. Los 4 tests `Test_WhatsApp015_*` son análisis estático del texto SQL, no ejecutan los SP.

## Tabla de verificación
| Criterio | Test asociado | Resultado |
|---|---|---|
| No toca ESTADO/ESTADO_TEXTO, lista blanca del catálogo, sin liquidar, ORDER BY CODIGO_ID DESC, teléfono normalizado simétrico | Test_WhatsApp015_Up_SinEstadosInventados_ListaBlanca_Y_Deterministico (estático) | OK |
| Parámetros/@FilasAfectadas iguales a 006 (CD/CN sin cambios) | Test_WhatsApp015_Up_FirmasIgualesA006 | OK |
| Down restaura textualmente los SP de 006 | Test_WhatsApp015_Down_RestauraTextoDe006 | OK |
| Formato batches/GO válido para DbMigrator (2 batches up/down) | Test_WhatsApp015_Migraciones_ValidacionOffline_Y_Batches | OK |
| Estados exactos del catálogo ('PENDIENTE','ASIGNADA','DESPACHADA','E. CLIENTE') | revisión manual vs 001_cambios_core.up.sql:464-467,570,1054 | OK |
| Teléfono: <10 dígitos o CELULAR NULL → 0 filas; RTRIM de NCHAR(20) | revisión manual up.sql:22-25,30,50-53,58 | OK (sin ejecutar) |
| Coordenadas fuera de rango → 0 | revisión manual up.sql:24 (y CN_WhatsApp ya valida) | OK (sin ejecutar) |
| Confirmación idempotente | revisión manual up.sql:65 | OK (sin ejecutar) |
| NOTA conserva el contenido existente | ninguno | FALLA (B1) |
| Comportamiento real de los SP (facturas RECIBIDA/ANULADA/FACTURADA/liquidada intactas, varias facturas) | ninguno que ejecute SQL | FALLA (sin cobertura, B2) |

## Revisión del SQL
- T-SQL válido: `CREATE OR ALTER`, CTE actualizable con TOP+ORDER BY, `RETURN;` antes de `WITH`, `GO` en línea propia. Compila en 2 batches (confirmado por LectorBatchesSql).
- Compatibilidad: mismos nombres, `@Celular VARCHAR(50)`, `@Latitud/@Longitud DECIMAL(10,7)`, `@FilasAfectadas INT OUTPUT`, que es lo que usan CD_WhatsApp.cs:171-182 y 202-211. CN_WhatsApp.cs:174 y :200 ignoran el valor de retorno, por lo que la idempotencia (0 filas) no genera efectos.
- Ningún código lee 'Ubicación Recibida' / 'Confirmado por Cliente' (solo 006, 015 y tests; legado en Publish-Test/sql).
- Down simétrico: restaura 006 byte a byte (verificado por test). Observación menor: up/down de 015 van sin BOM y con CRLF, y 006 con BOM; MigradorSql lee con UTF-8, sin efecto (el up contiene 'vía').
- Observaciones menores: si la factura más reciente es RECIBIDA/liquidada pero existe una ASIGNADA más antigua, se actualiza la antigua (coherente con la lista blanca, pero conviene confirmarlo con el dueño). Con @Latitud NULL (inalcanzable: Dapper envía decimal no nulo) el UPDATE dejaría NOTA en NULL (up.sql:24,36).

## Bugs
### B1 (Media/Alta) RIGHT(...,300) destruye notas existentes
- Dónde: 015_...up.sql:36 y :64 (y la premisa del patch).
- Pasos: factura activa (ASIGNADA) con NOTA de más de ~250 caracteres; el cliente envía ubicación o pulsa CONFIRMA_ENTREGA_OK.
- Esperado: se agrega la constancia sin perder la nota.
- Obtenido: `RIGHT(<nota> | <constancia>, 300)` descarta el inicio de la nota. La premisa "NOTA VARCHAR(300)" es incorrecta: en `FACTURA_DELIVERY` NOTA es `VARCHAR(MAX)` (mssql_database/Tables/dbo.FACTURA_DELIVERY.Table.sql:24; sp_Factura_Insertar recibe `@NOTA VARCHAR(MAX)`, 001:185). El VARCHAR(300) pertenece a DELIVERY_DEVOLUCION (001:59). El recorte no hace falta y borra datos en silencio.
- Corrección sugerida: quitar RIGHT (o recortar solo la constancia) y confirmar el tipo real de la columna en la BD.

### B2 (Media) Sin prueba de comportamiento de los SP
- Los 4 tests solo hacen regex sobre el texto. No hay prueba que demuestre que RECIBIDA/ANULADA/FACTURADA/liquidada no se tocan ni de la elección con varias facturas. Pendiente ejecutar un script en BD de PRUEBA dentro de BEGIN TRAN/ROLLBACK (casos: 5 estados, NLIQUIDACION no nulo, CELULAR NULL/con formato "(809) 555-1234", 2 facturas, doble confirmación, NOTA larga).

## Veredicto: RECHAZADO
Vuelve a backend-dev por B1 (pérdida de datos introducida por el parche) y a entregar la prueba/script de comportamiento (B2). El resto de la migración, la compatibilidad con CapaDatos/CapaNegocio, el catálogo de estados y el down son correctos.

---
## Revalidación (reintento 2/3)
### Ejecución (números reales)
- MSBuild Debug SLS_MVC.sln: OK, 0 errores.
- WhatsAppUnitTests.exe: 112 APROBADOS, 0 FALLIDOS.
- node --test Tests/Notas: 22 pass, 0 fail.
- Nada se ejecutó contra la BD remota; el script de casos no se corrió (no hay BD de pruebas local).

### B1 corregido
- `015_...up.sql:39` y `:67` ya no usan RIGHT/300; la constancia se agrega con `ISNULL(NOTA + ' | ', '')` y NOTA NULL queda como vacía. Cabecera `:9-11` documenta NOTA VARCHAR(MAX) y la elección de la factura activa más reciente.
- Coordenadas NULL: `up.sql:27` (`@Latitud IS NULL OR @Longitud IS NULL` → RETURN, 0 filas).
- Firmas, lista blanca (`:34`, `:62`), `NLIQUIDACION IS NULL` y ORDER BY intactos.

### B2 corregido: `mssql_database/tests/015_whatsapp_ubicacion_confirmacion_casos.sql`
- T-SQL válido (THROW con `;` previo, DECLARE en el batch, `SET @i += 1`). Un solo batch, sin GO.
- Garantía de ROLLBACK: `SET XACT_ABORT ON` (:10) + `BEGIN TRAN` (:11); cualquier THROW 51015 o error de ejecución aborta el lote y revierte la transacción; si la conexión se cierra, SQL Server la revierte. No hace falta TRY/CATCH. Sin errores llega a `ROLLBACK` (:103).
- Coherencia con `dbo.FACTURA_DELIVERY` (Table.sql): todas las columnas excepto CODIGO_ID (IDENTITY) son NULL; ESTADO bit con default 0; los INSERT solo usan NFACTURA, CELULAR, ESTADO_TEXTO, ESTADO, NOTA, NLIQUIDACION. No hay UNIQUE/FK/NOT NULL añadidos por migraciones. Único trigger, `TR_FACTURA_DELIVERY_FECHA_D` (001:114): con FECHA no informada solo asigna FECHA_D NULL; inocuo.
- Los asserts detectan regresiones: C1 (:29-37) falla si cambia ESTADO/ESTADO_TEXTO o se toca un estado fuera de la lista blanca; C2 (:44-46) liquidada; C4 (:63,:66) elección más reciente / RECIBIDA tocada; C5 (:74) idempotencia; C6 (:82) falla si reaparece un recorte (compara los 500 caracteres); C7 (:88,:92) NOTA NULL; C8 (:97-101) coordenadas NULL/rango. Los celulares de prueba reciben CODIGO_ID más altos, así que ganan el TOP 1 aunque la BD tenga datos reales.
- Observaciones menores (no bloquean): `IF @txt <> @est` no detectaría un ESTADO_TEXTO que pasara a NULL (comparación unknown); el archivo tiene BOM y acentos ('vía'), por lo que con sqlcmd hay que usar `-f 65001`; requiere 006 y 015 ya aplicadas en esa BD de pruebas.
- Test C# `Test_WhatsApp015_Up_NotaSinRecorte_Y_ScriptDeCasos` verifica estáticamente la ausencia del recorte, ISNULL, coordenadas NULL y la existencia del script.

### Riesgo residual
El script de casos NO se ha ejecutado todavía: debe correrse en una BD de PRUEBAS (con 006 y 015 aplicadas) antes de desplegar la 015 en producción. Además, validar con el dueño la elección de la factura activa más antigua cuando la más reciente no está activa.

### Veredicto final: APROBADO

## Ejecución del script de casos en BD de pruebas (2026-12-07)
- Primer intento: `Msg 102 Incorrect syntax near '﻿'` en la línea 1. SSMS leyó el archivo como ANSI y el BOM UTF-8 quedó como texto. No se ejecutó ninguna prueba.
- Corrección (commit `3cd3b25`, `test(whatsapp)`): script sin BOM y solo ASCII ('vía' → comodín `v_a` con LIKE). El test C# 015 ahora rechaza BOM y bytes no ASCII. 112/112 en verde.
- Segundo intento, ejecutado por el dueño en la BD de pruebas con 006 y 015 aplicadas: `OK: 015_whatsapp_ubicacion_confirmacion_casos (C1..C8) y ROLLBACK ejecutado` (2026-12-07 09:54).
- Decisión del dueño (2026-12-07): si la factura más reciente no está activa, se anota la activa más antigua. Confirmado.

### Riesgo residual: cerrado. La 015 queda lista para desplegar.

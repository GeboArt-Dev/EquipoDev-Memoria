---
tags: [Smart Logic Solutions, fix]
---
Proyecto: [[Proyectos/Smart Logic Solutions/Inicio]]

# Fix - Facturas API: borrado al listar y facturas recibidas ocultas (v2.4.7)

## RCA
**A. Borrado.** `sp_Api_Factura_Listar_Admin` (volcado `mssql_database/Store Procedure/dbo.sp_Api_Factura_Listar_Admin.StoredProcedure.sql`, no está en ninguna migración 001-014) ejecutaba `DELETE FROM FACTURA_API WHERE DATEDIFF(day, FECHA_REGISTRO, @FECHA_ACTUAL) > 7` antes del SELECT. Lo llama `CapaDatos/CD_Api_Factura.cs` `Api_Factura_Listar_Admin` (comentario: "depuración de 7 días en el SP") desde `Home_AdministrativoController.Api_Factura_Listar_Admin`; cada apertura de la bandeja borraba.

**B. Visibilidad.** `sp_Api_Factura_Actualizar_Estado` (definición vigente en `001_cambios_core.up.sql` ~líneas 1968-2078) con `@NUEVO_ESTADO = 2` inserta en `FACTURA_ENVIOS` (tipo 1) / `FACTURA_DELIVERY` (tipo 2) con `ESTADO_TEXTO = 'PENDIENTE'` y `ESTADO = 0`. La pantalla Consulta usa `sp_Factura_Delivery_Consultar_H_A` / `sp_Factura_Envios_Consultar_H_A` (001, ~líneas 625 y 687), que filtran `F.ESTADO = 1`. Significado de ESTADO: las facturas creadas a mano (`sp_Factura_*_Guardar`) nacen con ESTADO=0 / 'FACTURADA' y pasan a ESTADO=1 / 'PENDIENTE' al recibirlas en SLS (`sp_Recepcion_Recibir`, migración 004; también `sp_Factura_Delivery_Envios_Sincronizar`). `sp_Factura_*_Estado` alterna 1/0 como visibilidad. Las listas generales (`sp_Factura_Delivery_Consultar`, `sp_Factura_Envios_Consultar`) no filtran ESTADO. Una factura de la API ya "recibida" (PENDIENTE) con ESTADO=0 es un estado inconsistente: nunca aparece en Consulta.

La pista previa "FacturaApi en 001, 004, 008 y CD_Usuario.cs" era inexacta: la tabla es `FACTURA_API`; 004 solo tiene `sp_Recepcion_Es_Api`, 008 lee `FACTURA_API` y `CD_Usuario.cs` solo trae los permisos `FACTURA_API`/`FACTURA_API_ELIMINAR`.

## Cambio
- Migración nueva **016_facturas_api_borrado_visibilidad** (up/down). Número provisional: la última existente en este worktree es 014 (la 015 está en el checkout principal); el ADR 005 la renumerará.
  - `sp_Api_Factura_Listar_Admin`: solo lectura (sin DELETE). Se conserva el parámetro `@FECHA_ACTUAL` (ya sin uso) para que el código funcione antes y después de aplicar la migración.
  - `sp_Api_Factura_Actualizar_Estado`: idéntico al de 001 salvo `ESTADO = 1` en ambos INSERT.
  - Cada INSERT lleva `NOT EXISTS` por NFACTURA y EMPRESA_ID: un `@NUEVO_ESTADO = 2` repetido ya no duplica (y las copias ya no se verían en Consulta). Caso C2b en `tests/016_facturas_api_casos.sql`.
  - El volcado de `Store Procedure` de Actualizar_Estado se regeneró desde la 016 (estaba con `E.COSTO_EMPRESA` en la rama Envíos; la 001/016 usan `ISNULL(E.COSTO_ENVIO_NACIONAL, 350)`); un test compara volcado y 016.
  - La migración NO toca datos (ver Decisión sobre filas ya ocultas).
  - Down: restaura ambos SP (el de listar vuelve a borrar).
- `CapaDatos/CD_Api_Factura.cs`: solo comentario; `@FECHA_ACTUAL` se sigue enviando únicamente en `Api_Factura_Listar_Admin` (no en `Api_Factura_Consultar`, cuyo SP no lo declara; un intento previo lo dejó ahí por error y QA lo rechazó, BUG-1).
- Volcados de `Store Procedure` de ambos SP actualizados a mano.
- Novedad 2.4.7 (Interno) en `Notas_Version.js`, `NOVEDADES.Interno = v247` en `Tutor.js`, README.

## Decisión sobre filas ya ocultas (BUG-2 de QA)
Las filas con ESTADO=0 y PENDIENTE cuyo NFACTURA está en FACTURA_API no se distinguen de las que un usuario ocultó a propósito (el toggle `sp_Factura_*_Estado` también las deja así). Por eso la 016 ya no las corrige. Queda `mssql_database/scripts/016_facturas_api_reactivar_ocultas.sql` (ASCII, sin BOM): una vista previa (SELECT con filas y conteo) y el UPDATE en transacción, comentado, para que el dueño lo ejecute a mano tras revisar. Casos de prueba en `mssql_database/tests/016_facturas_api_casos.sql` (C6 usa las mismas sentencias).

## Decisión del dueño: archivar, no borrar
Las facturas API antiguas se archivan y se pueden consultar. Se resolvió en la misma 016 (aún no está en producción; si ya se aplicó en development hay que reaplicar el up):
- `sp_Api_Factura_Listar_Admin` suma parámetros opcionales: `@DIAS_RECIENTES`, `@ARCHIVADAS`, `@FECHA_DESDE`, `@FECHA_HASTA` (sobre `FECHA_REGISTRO`). Sin ellos devuelve todo (compatible con el código anterior).
- Bandeja principal = Pendientes (ESTADO 1, sin importar la antigüedad) + registradas hace menos de N días. Archivadas = no pendientes y con más de N días. N sale de `FacturasApi_DiasRecientes` (Web.config, 7 por defecto).
- UI mínima: casilla «Ver archivadas» y rango Desde/Hasta en la bandeja; el contador de pendientes solo se actualiza con la bandeja principal.
- Casos: C1b en `tests/016_facturas_api_casos.sql` y `Test_FacturasApi016_Archivo_*` en C#.

## Ajustes tras la revalidación de QA
- BUG-3: `FECHA_REGISTRO` admite NULL; el SP la trata como `'19000101'` en las dos ramas, así que una no pendiente con NULL sale como archivada (caso en C1b).
- BUG-4: fechas validadas. El controlador (`ValidarRangoFechasApi`) rechaza formato distinto de AAAA-MM-DD o Desde > Hasta con `success=false` y mensaje; el JS avisa con SweetAlert antes de pedir la lista.
- BUG-5: README con el número real de pruebas (119).
- Orden de despliegue: el CI (`.github/workflows/backend-iis-deploy.yml`) ejecuta `DbMigrator up` ANTES de `Deploy package with Web Deploy` tanto en staging como en producción; por eso el C# nuevo no corre contra el SP viejo. Si se publica el binario a mano, aplicar primero la 016.

## Script de casos y orden de aplicación
Ejecutar el script de casos sin aplicar antes la 016 falla con Msg 241 (el SP viejo tiene `@FECHA_ACTUAL DATETIME = GETDATE`, un default que no es fecha). El script ahora comprueba al inicio la definición de los SP y lanza un THROW «Aplique primero la migración 016» y todas sus llamadas a `Listar_Admin` pasan `@FECHA_ACTUAL` explícito, como el C#.

## Volcados de Store Procedure
El dueño regenerará los volcados desde la BD. El volcado de `sp_Api_Factura_Actualizar_Estado` debe coincidir con el up de la 016 (rama Envíos con `ISNULL(E.COSTO_ENVIO_NACIONAL, 350)` y las guardas `NOT EXISTS`); un test C# los compara. Lo mismo para `sp_Api_Factura_Listar_Admin`.

## Filas ocultas candidatas
La vista previa del script de reactivación dio 2 candidatas en DELIVERY (CODIGO_ID 17506 y 17446). No se reactivan: decide el dueño.

## Pendiente
Política de retención definitiva de `FACTURA_API` (la tabla crece; ahora solo se archiva en pantalla).

## Pruebas
`Test_FacturasApi016_*` (9 métodos;  exigen `@FECHA_ACTUAL` dentro de Listar_Admin y lo prohíben en Consultar) en `Tests/WhatsAppUnitTests.cs`: suite C# 120/120; `Tests/Notas` (node) 24/24. Compilación Debug sin errores.

---
tags: [smart-logic-solutions, qa]
---
# QA - Token de empresa generado en servidor
Proyecto: [[smart-logic-solutions]] | [[Proyectos/Smart Logic Solutions/Inicio]] | Fix: [[Fixes/Fix - Token de empresa generado en servidor]] | Anterior: [[QA/QA - Formulario empresa y mojibake activacion]]

Build Debug OK. Suite C# 103/103. Node 107/107. `DbMigrator validate` lista la 013 sin errores.

| Criterio | Test / verificación | Resultado |
|---|---|---|
| Token de 32 bytes aleatorios en 64 hex, distintos entre llamadas | `Test_TokenEmpresa_Formato_64Hex_Y_Distintos` (usa `RandomNumberGenerator`) | OK |
| Guardar ignora el token del cliente: nueva genera, existente conserva el de BD | `Test_TokenEmpresa_Guardar_IgnoraElDelCliente` + `CN_Empresas.cs:62-73` | OK |
| Editar sin token en BD no genera uno en silencio (`ResolverTokenAlGuardar` devuelve null) | revisión de código | OK |
| Regenerar: POST, antiforgery, permiso `EMPRESAS_MODIFICAR`, valida id y existencia | `Test_TokenEmpresa_Endpoint_Y_Migracion013` + revisión | OK |
| Migración 013 sigue el patrón anterior | revisión y `DbMigrator validate` | OK |
| `sp_Empresas_Consulta(id)` filtra por id y devuelve `TOKEN_SEGURIDAD`; Api_Factura sin cambios | revisión (`CD_Empresas.cs`, `CN_Api_Factura.cs`, sin diff) | OK |
| Sin referencias residuales a `generarTokenSHA256` | búsqueda en `.js`, `.cshtml` y `.cs` | OK |

## Detalle
- Migración 013: numeración correlativa, `CREATE OR ALTER` en el up, `IF OBJECT_ID ... DROP` en el down (repetible), cabecera con reversión y sin tocar `sp_Empresas_Insertar_Modificar`.
- `sp_Empresas_Token_Guardar` actualiza solo `EMPRESAS.TOKEN_SEGURIDAD` y devuelve `@@ROWCOUNT`; el SP de insertar/modificar recibe el token resuelto (`CD_Empresas.cs:79`).
- JS: Regenerar se oculta en empresa nueva (`Empresas.js`). En edición pide confirmación si ya hay token, envía antiforgery y deshabilita el botón durante la llamada. En error muestra "la anterior sigue vigente". Copiar ya se había validado antes.

## Hallazgos
- H7 (baja): `CD_Empresas.Empresas_Consulta` traga las excepciones y devuelve lista vacía. Por eso una caída de BD en `CN_Empresas.Empresas_Insertar_Modificar` (`CN_Empresas.cs:67-69`) y en `Regenerar_Token` se reporta como "La empresa no existe". Es engañoso pero seguro (no se guarda nada).
- H8 (info): las empresas antiguas sin token siguen sin token hasta usar Regenerar; es el comportamiento pedido.
- Pendiente en PRUEBA: ejecutar la migración 013 en BD de staging.

**Veredicto: APROBADO**

## Vuelta 2: SP de producción, token oculto y diálogo único
Build Debug OK. Suite C# 104/104. Node 107/107. `DbMigrator validate`: 13 migraciones válidas.

- **Up y down frente al volcado:** tras normalizar espacios, el up de `sp_Empresas_Insertar_Modificar` es idéntico al volcado `mssql_database/Store Procedure/dbo.sp_Empresas_Insertar_Modificar.StoredProcedure.sql` actualizado. El down es idéntico al volcado de HEAD. Las únicas diferencias son `CREATE OR ALTER` frente a `CREATE` y la línea `TOKEN_SEGURIDAD=@TOKEN_SEGURIDAD,` frente al comentario en el UPDATE. El INSERT conserva el token.
- **Parámetros:** el SP tiene 18 parámetros y `CD_Empresas.cs:67-85` envía los mismos 18, sin ninguno de más ni de menos. `COSTO_ENVIO_NACIONAL` se guarda aparte con `sp_Empresas_Costo_Nacional_Guardar`, así que el SP no debe manejarlo.
- **Otras definiciones:** no hay otra definición ni `ALTER` de `sp_Empresas_Insertar_Modificar` en `mssql_database/migrations/*` ni en `docs/paquete/SQL_*.sql` (solo menciones en comentarios). No hay columnas de EMPRESAS añadidas después del volcado que el SP deba manejar.
- **Combo y listado:** `grep TOKEN_SEGURIDAD` en `Js` y `Views` solo encuentra `Empresas.js:190`, que ya usa `TIENE_TOKEN` y `TOKEN_ULTIMOS4`. Ningún consumidor del combo o listado dependía del token.
- **Guardar empresa nueva:** el diálogo `Mostrar_Token_Una_Vez` recibe el `resumen`, que incluye el mensaje de invitación o su fallo, así que el aviso no se pierde. Si la invitación falla, el mensaje del servidor llega en el mismo diálogo. Una empresa editada no trae `data.token` y muestra la notificación normal.

### Riesgos y hallazgos
- R1 (media, despliegue): con el SP antiguo, una edición enviaría `NULL` y borraría el token, porque `CN_Empresas.ResolverTokenAlGuardar` devuelve `null` en edición. El deploy del CI corre las migraciones antes de desplegar el paquete (staging `:384` frente a `:404`; producción `:725` frente a `:745`), por lo que es seguro. No se debe desplegar el código sin la 013.
- R2 (media, a confirmar por el dueño): el volcado de `Store Procedure` puede diferir del SP real de producción. Antes de aplicar en producción hay que comparar `OBJECT_DEFINITION` de `sp_Empresas_Insertar_Modificar` con el up de la 013, pues el up lo sobrescribe entero.
- H7 (se mantiene, baja): `CD_Empresas.Empresas_Consulta` traga las excepciones.
- Falta la revisión visual del diálogo y del modal en PRUEBA.

**Veredicto: APROBADO** (condicionado a R2 antes de producción)

---
tags: [smart-logic-solutions, fix]
---
# Fix - Token de empresa generado en servidor (v2.4.4)
Proyecto: [[Proyectos/Smart Logic Solutions/Inicio]]

## Problema
`TOKEN_SEGURIDAD` (clave de la API de facturas, validada por `sp_Api_Factura_*`) se generaba en el navegador (`crypto.subtle`, falla en HTTP) y el servidor aceptaba cualquier valor. Empresas nuevas quedaban sin token.

## Implementación
- `CapaNegocio/CN_Empresas.cs`: `GenerarTokenSeguridad()` (RandomNumberGenerator, 32 bytes -> 64 hex minúscula), `ResolverTokenAlGuardar(esNueva, tokenBD, generador)` (pura), `Regenerar_Token(id)`; `Empresas_Insertar_Modificar` ignora el token del cliente (nueva = genera; existente = conserva el de la BD, sin token se queda sin él; empresa inexistente = error).
- `CapaDatos/CD_Empresas.cs`: `Empresas_Token_Guardar` (SP).
- Migración `013_empresas_token_guardar` (up: `sp_Empresas_Token_Guardar`; down: DROP). `sp_Empresas_Insertar_Modificar` NO se modifica. DbMigrator validate OK.
- `EmpresasController.Regenerar_Token(int idEmpresa)`: POST, `[ValidarAntiForgeryAjax]`, permiso `EMPRESAS_MODIFICAR`, ruta `API_URLS.registro_empresas.api.regenerar_token`.
- Frontend: `Empresas.js` sin `generarTokenSHA256` ni envío de token; botón Regenerar (oculto en empresa nueva) con swal y POST; `_Empresas_Modal.cshtml` ayuda "Se genera automáticamente al guardar" (aria-describedby).
- Notas 2.4.4 (punto Mejorado), README (103 pruebas).

## Verificación
MSBuild OK; suite C# 103/103 (+3 `Test_TokenEmpresa_*`); node --test Tests/ completo en verde; `node --check` OK.
Pendiente de despliegue: aplicar migración 013 antes de usar Regenerar.

## Token oculto y SP
- `mssql_database/Store Procedure/` es un volcado de esquema (SSMS, UTF-16, `CREATE PROCEDURE`); las migraciones (`CREATE OR ALTER`) son las que cambian la BD. `sp_Empresas_Insertar_Modificar` no estaba en migraciones: la 013 lo redefine (mismos parámetros) y el volcado se actualizó a mano.
- Migración 013 (aún no publicada): `sp_Empresas_Token_Guardar` + SP de empresas cuya rama EDITAR ya no toca `TOKEN_SEGURIDAD` (INSERT sí lo recibe) -> sin condición de carrera con Regenerar. Down: DROP del SP nuevo y restaura el SP anterior exacto. `DbMigrator validate` OK.
- `CN_Empresas`: ya no lee el token al editar; `ResolverTokenAlGuardar(esNueva, generador)` solo genera en nueva.
- `RespuestaAccion.Token` (campo propio; el Mensaje es solo texto). Guardar devuelve `token` (solo empresa nueva); `Regenerar_Token` devuelve `token` y `ultimos4`.
- Al navegador: listado/consulta/combo pasan por `EmpresasController.Empresa_Para_Navegador`: sin `TOKEN_SEGURIDAD`, con `TIENE_TOKEN` y `TOKEN_ULTIMOS4`. Búsqueda en Js/Views/CSS: nada más dependía del token en el cliente.
- Modal: sin input; estado "Clave configurada ••••xxxx" / "Sin clave" / "Se genera al guardar" + Regenerar (solo edición). Diálogo swal "una sola vez" (Copiar, "no se volverá a mostrar") al crear y al regenerar; se borra el campo al cerrar, sin variables globales.
- Tests: C# 104/104 (`Test_TokenEmpresa_001..004`), node 107/107.

## Corrección de migraciones (013 restaurada, 014 nueva)
- Error: la 013 ya estaba aplicada (checksum `b27d84a9...` en `Migraciones_Historial`) y se editó para incluir el SP de empresas; el arranque fallaba por checksum. Regla: una migración aplicada en cualquier BD no se edita.
- `013_empresas_token_guardar` restaurada a su primera versión (solo `sp_Empresas_Token_Guardar`); checksum recalculado (SHA-256 sobre el texto normalizado, como `LectorBatchesSql.CalcularSha256`) = `b27d84a9437da84f5de2ada423d173bc70e0b63b6414e9106350686012ae1d45`, idéntico al registrado.
- Nueva `014_empresas_token_no_editar`: `CREATE OR ALTER` de `sp_Empresas_Insertar_Modificar` sin `TOKEN_SEGURIDAD` en EDITAR; el down restaura el SP anterior exacto (igual al volcado de HEAD).
- Tests `Test_TokenEmpresa_003` ajustados (013 solo Token_Guardar; 014 + volcado sin token en EDITAR y down que lo restaura). README actualizado.

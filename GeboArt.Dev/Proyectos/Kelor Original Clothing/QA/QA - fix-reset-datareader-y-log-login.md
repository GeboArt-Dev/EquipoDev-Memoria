---
tags: [kelor, qa]
tipo: qa
proyecto: "Kelor Original Clothing"
estado: APROBADO
fecha: 2026-11-03
---

# QA: fix reset con DataReader abierto y registro del login (backend 2.0.1)

Proyecto: [[KOC]] · Fix: [[GeboArt.Dev/Proyectos/Kelor Original Clothing/Fixes/Fix - login-tras-restablecer-clave|Fix - login-tras-restablecer-clave]] (Actualizaciones 2 a 4)

Rama `fix/reset-datareader-y-log-login` (desde origin/development da6e906), cambios sin commit: `CapaDatos/CD_Clientes.cs`, `README.md` (2.0.0 a 2.0.1) y `tests/KelorMVC.Tests/Services/ClientePasswordResetLecturaTokenTests.cs` (nuevo).

## Revisión del diff
- `LeerTokenReset` cierra el reader (`using`) antes de `transaction.Rollback()` y devuelve `null` con token inexistente; el llamador responde "Token invalido." y `return false`. Los demás caminos (usado, expirado, éxito) no cambian.
- `catch` final del reset: mensaje genérico, sin `ex.Message`; `Trace.TraceError("[RESET_CLAVE]")` solo con tipo de excepción y `SqlException.Number` (`DetalleSql` no incluye el mensaje).
- `CLIENTE_LOGIN_TIENDA_WEB`: mantiene la lista vacía (mismo contrato para `LoginJwt`) y registra `[LOGIN_TIENDA]` con tipo y número; sin correo, clave, hash ni cadena.
- README: SemVer 2.0.1 con historial, coherente (parche, sin cambios de endpoints, SPs ni BD). El backend no tiene otro manifiesto de versión.

## Verificación
| Criterio | Test asociado | Resultado |
|---|---|---|
| Token inexistente: el reader se cierra antes del Rollback y no hay excepción | `LeerTokenReset_TokenInexistente_CierraElReaderAntesDelRollbackYDevuelveNull` | OK |
| Token existente: devuelve la fila, sin Rollback, reader cerrado | `LeerTokenReset_TokenExistente_DevuelveLaFilaSinRollback` | OK |
| Fallo interno del reset no expone `ex.Message` y se registra `[RESET_CLAVE]` con el tipo | `PasswordResetConToken_FalloInterno_NoExponeElMensajeDeLaExcepcion` | OK |
| Fallo del login devuelve lista vacía y registra `[LOGIN_TIENDA]` sin correo, clave ni cadena | `LoginTienda_FalloInterno_DevuelveListaVaciaYRegistraSoloElTipoDeExcepcion` | OK |
| El frontend sigue mostrando el aviso de token inválido | Lectura de `frontend/src/lib/auth-store.ts` `resetPasswordWithToken` (líneas 810 a 814) | OK (ver nota) |

## Reproducción del defecto (test de regresión)
Se revirtió temporalmente solo el comportamiento (Rollback dentro del `using`, `Mensaje = ex.Message`, trazas comentadas), manteniendo el seam para que compile, y se ejecutó la clase de tests: **3 fallan, 1 pasa** (fallan Inexistente, FalloInterno del reset y LoginTienda; pasa TokenExistente, que es el camino sin defecto). Coincide con lo reportado por el dev. Se restauró el archivo y se comprobó: SHA-256 de `CD_Clientes.cs` idéntico al previo y `git diff --stat` idéntico; `git status` sin cambios respecto al inicio.

## Suite completa
- `dotnet test tests/KelorMVC.Tests/KelorMVC.Tests.csproj`: **Passed 792, Failed 0, Skipped 11, Total 803** (1 m 26 s). Compila CapaDatos, CapaNegocio, CapaPresentacionTienda y los tests, sin errores (solo advertencias previas CS0168/CS0219/CS0169, ninguna en líneas nuevas).
- Las 11 omitidas son los `Real_*` de `IdentidadDevRealQaTests.cs` (categoría `QA_DB_DEV_SOLO_LECTURA`, se omiten sin `KELOR_QA_DB_*`). Ese archivo existe con los mismos 11 `Real_` en `origin/development` y el diff no lo toca: ya estaban omitidas.
- Escáner de secretos local (`tools/secretos/escanear-secretos.ps1 -Modo arbol`): **0 hallazgos**.

## Límites
- No hay `msbuild` ni `nuget` en este equipo: no se reprodujo el paso "Build and package" (paquete Release de `admin` y `tienda`). `dotnet test` compiló en Debug lo que depende del cambio (CapaDatos); `CapaPresentacionAdmin` no se compiló. El cambio es interno a `CapaDatos` (sin cambios de firmas públicas), por lo que el riesgo es bajo.
- Los tests usan dobles (`IDbCommand`/`IDbTransaction`) que imitan la regla de `SqlTransaction`; no se ejecutó contra SQL Server (no se tocó la BD). El fallo interno se provoca con la configuración ausente (`ConfiguracionFaltanteException`), no con una `SqlException` real, por lo que la rama de `SqlException.Number` de `DetalleSql` no tiene prueba directa (revisada por lectura: solo concatena el número).
- La validación en la nube del reset con token inexistente ("Token invalido." en vez del mensaje del DataReader) y del `[LOGIN_TIENDA]` en el Trace de IIS queda para después del despliegue.

## Nota sobre el frontend
`resetPasswordWithToken` pone el mensaje en minúsculas y busca "expir" y luego "token". "Token invalido." contiene "token", así que devuelve `invalid_token` (aviso de token inválido). El mensaje genérico nuevo ("No se pudo restablecer la clave. Intenta de nuevo.") no contiene ninguna de las dos, por lo que cae en `reset_failed`, igual que el mensaje anterior del DataReader. Los mensajes "Token expirado." y similares no cambian.

## Bugs encontrados
Ninguno.

## Veredicto
**APROBADO**

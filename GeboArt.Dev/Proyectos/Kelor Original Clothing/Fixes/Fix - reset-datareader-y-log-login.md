---
tags: [kelor, fix]
tipo: fix
proyecto: "Kelor Original Clothing"
estado: cerrado (desplegado; flujo de reset y login verificado el 2026-11-03)
fecha: 2026-11-03
---

# Fix: reset con DataReader abierto y registro de errores del login (backend 2.0.1)

- **Tipo:** /devfix (Dev → QA → Reviewer, con subagentes)
- **Rama:** `fix/reset-datareader-y-log-login` (backend, desde `origin/development` da6e906). Commit 7e71cf3, PR [#240](https://github.com/Kelor-Original-Clothing/backend/pull/240) a `development`, fusionado el 2026-11-03 (b284158).
- **Origen:** hallazgos laterales de [[GeboArt.Dev/Proyectos/Kelor Original Clothing/Fixes/Fix - login-tras-restablecer-clave|Fix - login-tras-restablecer-clave]].

## RCA
- **Reset:** en `CD_Clientes.CLIENTE_PASSWORD_RESET_CON_TOKEN_WEB`, ante un token inexistente se llamaba a `transaction.Rollback()` dentro del `using` del `SqlDataReader` abierto. Eso lanza `InvalidOperationException` ("There is already an open DataReader..."), y el `catch` la devolvía al cliente con `ex.Message` en lugar de "Token invalido.". Se reprodujo 3/3 veces en la nube.
- **Login:** `CD_Clientes.CLIENTE_LOGIN_TIENDA_WEB` tenía un `catch {}` vacío. Cualquier fallo de BD quedaba como lista vacía, `LoginJwt` lo mostraba como "Invalid credentials." y no quedaba rastro en los logs.

## Parche (`CapaDatos/CD_Clientes.cs`)
- **Seam `internal static LeerTokenReset(IDbCommand, IDbTransaction)`:** cierra el reader antes del Rollback, y el método responde "Token invalido.".
- **`catch` final del reset:** devuelve un mensaje genérico ("No se pudo restablecer la clave. Intenta de nuevo.") y registra `Trace` `[RESET_CLAVE]` con el tipo de la excepción y `SqlException.Number`.
- **`catch` del login:** mantiene la lista vacía y registra `Trace` `[LOGIN_TIENDA]` con el tipo de la excepción y `SqlException.Number`, sin datos sensibles.
- **Versión:** README del backend de 2.0.0 a **2.0.1**. No cambian endpoints, SP ni BD.

## Test de regresión
- `tests/KelorMVC.Tests/Services/ClientePasswordResetLecturaTokenTests.cs`: 4 tests. Sin el parche fallan 3; el cuarto es de control. Lo verificaron el dev y QA.

## Verificación
- **Suite:** 792 pasan, 0 fallan y 11 omitidas, que ya se omitían antes (`IdentidadDevRealQaTests` `Real_*`, por falta de variables `KELOR_QA_DB_*`).
- **Escáner de secretos:** 0 hallazgos.
- **Informes:** [[GeboArt.Dev/Proyectos/Kelor Original Clothing/QA/QA - fix-reset-datareader-y-log-login|QA APROBADO]] · [[GeboArt.Dev/Proyectos/Kelor Original Clothing/Revisiones/Revisión - fix-reset-datareader-y-log-login|Revisión APROBADA]].
- **Límites:**
  - No se reprodujo el empaquetado Release con msbuild.
  - No se probó contra SQL Server real.
  - La rama `SqlException` no tiene test.
- **Tras el despliegue:**
  - Un token inexistente debe responder "Token invalido.".
  - `[LOGIN_TIENDA]` debe aparecer en el Trace de IIS.

## Verificación (2026-11-03)
- Con el despliegue de `development` (b284158), el dueño restableció la contraseña e inició sesión sin problemas. No se probaron por separado el token falso ni el Trace `[LOGIN_TIENDA]`.

Proyecto: [[KOC]]

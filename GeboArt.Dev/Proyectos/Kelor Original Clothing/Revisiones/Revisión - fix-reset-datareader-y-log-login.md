---
tags: [kelor, revision]
tipo: revision
proyecto: "Kelor Original Clothing"
estado: APROBADO
fecha: 2026-11-03
---

# Revisión: reset con DataReader abierto y registro del login (backend 2.0.1)

Proyecto: [[KOC]] · QA: [[GeboArt.Dev/Proyectos/Kelor Original Clothing/QA/QA - fix-reset-datareader-y-log-login|QA - fix-reset-datareader-y-log-login]] · Fix: [[GeboArt.Dev/Proyectos/Kelor Original Clothing/Fixes/Fix - reset-datareader-y-log-login|Fix - reset-datareader-y-log-login]]

**Veredicto: APROBADO, 0 bloqueantes.** El code-reviewer no ejecutó la suite; se basa en el informe de QA.

- **Seguridad:**
  - El `catch` del reset ya no devuelve `ex.Message`.
  - Las trazas `[RESET_CLAVE]` y `[LOGIN_TIENDA]` solo registran el tipo de la excepción y `SqlException.Number`, sin correo, clave, hash, token ni cadena de conexión.
  - La consulta del seam sigue parametrizada (`@tokenHash`).
- **Transacciones:**
  - El reader se cierra antes del `Rollback()` y se mantienen `UPDLOCK, ROWLOCK`.
  - Cada rama hace Commit o Rollback según corresponde, y el `using` deshace la transacción ante una excepción.
- **Contratos:** no cambian firmas públicas, endpoints, SP ni BD; los miembros nuevos son `internal` (`InternalsVisibleTo` ya existía). `CapaPresentacionAdmin` no se ve afectado.
- **Tests:** deterministas (dobles en memoria), y restauran `SecretosConfig.Fuente`, `Conexion` y los listeners de Trace.
- **Menor:** la rama `SqlException` de `DetalleSql` (`CD_Clientes.cs:2999`) no tiene test.
- **Sugerencia:** que `LeerTokenReset` solo lea y que el Rollback lo haga el método que lo llama.
- **Sugerencia:** tras el despliegue, comprobar a mano que un token inexistente responde "Token invalido." y que `[LOGIN_TIENDA]` aparece en el Trace de IIS.

---
tags: [smart-logic-solutions, review]
fecha: 2026-12-05
veredicto: CAMBIOS REQUERIDOS
---

# Review - Anticipo en liquidacion

[[GeboArt.Dev/Proyectos/Smart Logic Solutions/Inicio|Inicio]] · [[GeboArt.Dev/Proyectos/Smart Logic Solutions/ADR/ADR 004 - Anticipo en liquidacion|ADR 004]] · [[GeboArt.Dev/Proyectos/Smart Logic Solutions/QA/QA - Anticipo en liquidacion|QA]]

**Veredicto: CAMBIOS REQUERIDOS (2 bloqueantes).** Revisión de los cambios sin commit en `development` (code-reviewer, 05/12/2026). Pruebas: MSBuild 0 errores; C# 85/85; node 89/89; DbMigrator validate OK.

## Hallazgos

| # | Severidad | Hallazgo | Dónde | Corrección sugerida |
|---|---|---|---|---|
| 1 | Bloqueante | Doble cobro de deuda: la factura de una liquidación roja (formato 2) acepta efectivo/transferencia hasta "lo pendiente" (= deuda pendiente), pero la deuda sigue PENDIENTE y se vuelve a retener/cobrar en el siguiente corte. Pagos > total tras Sincronizar; 607 declara de más. Incumple HU-18. | 011.up.sql:1730-1732 (sp_Factura_Registrar_Pago), :1485-1487 (sp_Factura_Insertar), CN_Factura.cs:99, Factura.js:259, Factura_Registrar.js:272 | Decisión del dueño: bloquear pago en dinero con deuda abierta (THROW 51123/51124, deuda se paga con "Marcar pagada") o aceptarlo y marcar la deuda pagada. Requiere corregir ADR §15.4 y F10. |
| 2 | Bloqueante | `Entrega_Liquidacion_Anular` sin `EsInterno()`: cualquier usuario autenticado puede anular liquidaciones de cualquier empresa (OWASP A01); ahora anular mueve anticipo y deuda. | Entrega_LiquidacionController.cs:100 | `if (!EsInterno()) return AccesoDenegado();` + test de autorización. Cumple la decisión D-10 ("como hoy, cualquier Interno"). |
| 3 | Mayor | `_Resumida_Lista` y `_Detallada` sin `EsInterno()` (preexistente). | Entrega_LiquidacionController.cs:180, :202 | Añadir `EsInterno()`. |
| 4 | Menor | Doble BOM. | Js/Entrega_Liquidacion/Entrega_Liquidacion.js:1 | Un solo BOM. |
| 5 | Menor | Binding de decimales según cultura del hilo (B2/B10). | Empresa_AnticipoController.Cierre_Ejecutar, Insertar `ANTICIPO_*` | `<globalization culture="es-DO">` o texto + InvariantCulture. |
| 6 | Menor | Errores técnicos SQL (50000) llegan al usuario como REGLA. | TraductorErroresSql.cs; 011.up.sql:1671-1672 | Mensaje genérico salvo RAISERROR de negocio conocidos. |
| 7 | Menor | Vista previa del cierre ordena por ID; el cierre por FECHA_CORTE, ID. | 011.up.sql:1223 vs :1118 (y :459) | Mismo ORDER BY. |
| 8 | Menor | `down` no es repetible (compuerta 51190 consulta tablas que pueden no existir). | 011.down.sql:9-15 | Comprobar `OBJECT_ID` antes. |
| 9 | Menor | `NOVEDADES` cambia también para Cliente y Delivery sin texto nuevo. | Js/Tutor.js:8 | Dejar `2026-12-v230` en Cliente/Delivery. |

## Revisado sin hallazgos
SQL parametrizado sin dinámico; antiforgery en todos los POST; `EsAdministrador()` en escrituras de anticipo/deuda; XSS (`esc()` en textos libres, swal con `text`); bloqueo `UPDLOCK, HOLDLOCK` + `XACT_ABORT`; `CHECK (SALDO >= 0)`; reversiones exactas; fórmula C# = T-SQL; compuerta 51100; `up` idempotente; sin regresiones en emisión directa, formato 1 ni 607; reglas de AGENTS.md cumplidas.

## Siguiente paso
Volver a dev (bloqueantes 1 y 2, mayor 3 y menores) → re-QA → nueva revisión.

## Segunda revisión (06/12/2026) — CAMBIOS REQUERIDOS
- Los 9 hallazgos anteriores: corregidos (D-14 pago exacto salda deuda; anular solo admin; EsInterno en todo el controlador; menores 4–9). Bug de contadores en 0 (columnas sin nombre en sp Resumida) corregido con alias.
- Pruebas: MSBuild 0 errores; C# 91/91; node 104/104; DbMigrator validate OK.
- **Bloqueante nuevo:** la 011 ya está en HEAD y aplicada en staging (2026-12-06 00:06); editarla cambia su SHA-256 → `ChecksumModificado` rompe `deploy_staging`. Solución: restaurar la 011 de HEAD y mover el delta a `012_liquidacion_pago_factura`.
- Aviso: rama local 1 commit detrás de origin (`chore(release): v2.4.0`); `git pull --tags` antes del commit.

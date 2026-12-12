---
tags: [Smart Logic Solutions, review]
issue: 130
fecha: 2026-12-12
veredicto: APROBADO
---

# Review - Retiro parcial de efectivo

Proyecto: [[Proyectos/Smart Logic Solutions/Inicio]] · ADR: [[ADR/ADR 012 - Retiro parcial de efectivo]] · QA: [[QA/QA - Retiro parcial de efectivo]]

**Veredicto: APROBADO (listo para merge).** 0 bloqueantes, 3 importantes, 4 menores.

## Verificado por el reviewer
- MSBuild Debug sin errores; C#: `RESULTADOS QA: 2099 APROBADOS, 0 FALLIDOS`; JS: `tests 569, pass 569, fail 0`.
- Ningún test fija la versión; VERSION/AppVersion en 2.12.2 (los sube el CI con `feat:`).
- Migración 033 comparada con `Tests/Referencias/*.pre033.sql` (no ejecutada por el reviewer; ejecutada por QA).

## Importantes
1. **Aviso "los retiros superan el efectivo del sistema"** (ADR §4.3, §6.2, §7.6, R-R1) no implementado ni declarado: falta `retirosSuperanEfectivo = EFECTIVO_ESPERADO < 0` en Generar (`Cierre_CajaVista.cs:129`) y la línea de aviso en pantalla (`Cierre_Caja.js`) y ticket (`Cierre_Caja_Ticket.js`).
2. **Contrato de endpoints** (`Cierre_CajaVista.cs`: Retiro, Listado, CierreDeHoy) con nombres de campos distintos del ADR §6.2, sin declarar como desviación. Funciona (backend y pantalla coinciden); documentar el contrato real en el ADR.
3. **Nombres nulos**: `USUARIOS.NOMBRE` admite NULL y `ENTREGA_NOMBRE`/`RECIBE_NOMBRE` son NOT NULL → error 515 tras consumir la autorización (033 líneas 512, 514; `sp_Cierre_Caja_Retiro_Usuarios` línea 831). Usar `ISNULL(NULLIF(LTRIM(RTRIM(U.NOMBRE)), ''), U.USUARIO)` o rechazar antes.

## Menores
1. Sin protección CSRF en `Cierre_CajaController` (riesgo transversal R7 aceptado en el ADR; igual que #122). Comprobante podría gastar la marca de original desde otro sitio.
2. `sp_Cierre_Caja_Retiro_Comprobante` (033 líneas 889-906) lee `@ESTADO` antes del candado: releerlo tras `sp_getapplock`.
3. `mssql_database/tests/031_cierre_caja_autorizacion_casos.sql:485`: `RETIROS_MONTO` en `#LR2` mal posicionado (debe ir tras `TOTAL_RECOLECTADO`).
4. `README.md:287`: dice 564 pruebas JS; son 569.

## Sin hallazgos
Seguridad (permisos en servidor y en SP, hash en servidor, Dapper parametrizado, enmascarado del documento, `esc()` en HTML, mensajes sin detalles técnicos), integridad del dinero (doble comprobación del tope bajo candado, correlativo, triggers de inmutabilidad, sello con retiros, esperado neto coherente), migración (nueva, idempotente, compuertas), CI y reglas del proyecto.

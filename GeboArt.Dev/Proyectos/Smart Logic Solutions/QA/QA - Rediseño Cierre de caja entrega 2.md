---
tags: [smart-logic-solutions, qa]
veredicto: APROBADO
---
# QA - Rediseño Cierre de caja, entrega 2 (issue #136, ADR 015, migración 042, v2.19.0)

Proyecto: [[Proyectos/Smart Logic Solutions/Inicio]]
Fuentes: [[Spec - Rediseño Cierre de caja]] · [[ADR 015 - Rediseño Cierre de caja]] · [[Dev - Entrega 2 Cierre backend]] · [[Dev - Entrega 2 Cierre contratos]] · [[Dev - Entrega 2 Cierre frontend]] · formato de [[QA - Rediseño Cierre de caja entrega 1]]
Worktree `D:\GeboArt.Dev\SLS-wt-136e2`, rama `feat/136-entrega2-transferencias`, sin commit. Bases LocalDB desechables qa136_q*/qa135_*/qa130_*/qa124_*/qa122_*.

## Veredicto: APROBADO (revalidado; la primera ronda fue RECHAZADO)

Código de la 042 y contrato frontend-backend correctos; se rechaza por B-1 (regresión SQL y scripts sin adaptar, la spec §7 exige 100 % de regresión en verde) y B-2 (cobertura de contrato real no comprobada). Ver bloqueantes.

## Ejecución
| Verificación | Resultado |
|---|---|
| MSBuild `SLS_MVC.sln` Debug | OK, 0 errores |
| Tests C# (compilados como el CI) | 2553 aprobados, 0 fallidos |
| Tests JS (mismas carpetas que el CI) | 849 de 849 |
| Casos SQL 042 | 79 en verde |
| Migración 042: up, up otra vez (0 aplicadas), down, up | OK; el down restaura textualmente los 19 objetos (comparados con `Tests/Referencias/*.pre042.sql`: 0 diferencias); esquema tras el 3.er up idéntico al 1.º; down con datos se detiene en 51348 |
| Casos SQL 031 / 033 | 107 y 68 en verde |
| Casos SQL 034 / 035 / 041 | FALLAN (ver B-1) |
| `ejecutar.ps1` (retiros) | 27 OK, 0 fallas |
| `ejecutar_035.ps1` | 50 OK, 3 fallas (CAP35-14, 15, 23; ver B-1) |
| `031_qa_integracion` / `033_qa_integracion` | 106 y 62 comprobaciones, 0 fallidas |
| `035_qa_integracion` | 17 comprobaciones, 1 falla (C6) |
| `034_qa_integracion` | aborta con error de objeto nulo en el script |
| Nota 2.19.0 (`validar-nota.mjs validar --audiencia usuario --proyecto "Smart Logic Solutions"`, con las categorías en el orden Mejorado, Nuevo) | válida, 0 infracciones; 8 puntos, máximo 118 caracteres; clave Tutor `2026-12-v2190` (Interno y Delivery) |
| README | v2.19.0 en el registro; QA corrigió el recuento a 2553 (líneas 69 y 219) y añadió las secciones 📦 y 🔧 |

## Regresiones: ¿real o prueba desactualizada?
Todos los fallos tienen la misma causa y son **pruebas desactualizadas**, no regresiones del producto:
- Los casos 034/035/041 y los scripts calculan el sello con la fórmula anterior (`ASIGNACION|TOTAL|PAGO`); el servidor usa ahora `…|TR_CONFIRMADA` y excluye las órdenes por confirmar. Parcheando el sello en una copia, 035 y 041 siguen fallando por el motivo 2.
- Llaman a `sp_Caja_Recepcion_Registrar` con `@TRANSFERENCIA_INFORMADA` > 0 (034: 3 veces, 035: 2, 041: 1; CAP35-14 y C6 en los scripts). Desde la 042 eso devuelve 51419 (R-REC-4, «el receptor no reclasifica», correcto según la spec) y el resto de casos en cascada (034: 40 de 77) quedan sin ejecutar. Por eso **no se puede descartar una regresión escondida** detrás de esas fallas hasta reescribir el preparado (informar + confirmar la transferencia y esperar efectivo = pendiente − confirmada). El ADR §8 asigna esa reescritura a la entrega 2.
- `034_qa_integracion.ps1` aborta con «method on a null-valued expression»; causa no aislada (probable mismo preparado).

## Contrato frontend-backend (comprobado leyendo ambos lados; sin JSON real capturado)
| Contrato | Backend | Frontend | Estado |
|---|---|---|---|
| `Mensajero/Facturas` planas `TRANSFERENCIA_ID/MONTO/ESTADO`, `PAGO_ESTADO` (PENDIENTE, POR_CONFIRMAR, CONFIRMADO, NO_RECIBIDA) | `CapaEntidad/Mensajero.cs:41-46`, SP 042 | `Mensajero_Pago.js:13,65-78` | Coincide |
| `Pago_Transferencia_Informar` POST `{nfactura, monto?}` → `{resultado, data|codigo, mensaje}` | `MensajeroController.cs:92` | `Mensajero.js:169-182` | Coincide (códigos de error mapeados) |
| `Verificar` items `transferenciaId, codigoId, asignacionId, cierreId`, `acciones`, `puedeConfirmar/Anular` | `Cierre_CajaVista.cs:179-195` | `Cierre_Caja_Transferencias.js:109` | Coincide |
| `Caja_Recepcion_Consultar` `transferencias.{confirmadas{total,items},porConfirmar,noRecibidas}`, `puedeConfirmar` | `Cierre_CajaVista.cs:584-640` | `Caja_Recepcion_Transferencias.js:35-45`, `Caja_Recepcion.js:134-146,277` | Coincide; a ciegas `pendiente` null y no hay `efectivoOrden` |
| `Pagos_Por_Confirmar` `TransferenciaId, AsignacionId, MontoTransferencia, EfectivoRestante, Origen, FormaBot, ConComprobante` | `WhatsAppBot_V3_DTOs.cs:106-115` | `WA_Pagos.js:85-86` | Coincide (PascalCase) |
| Confirmar / No recibida / Anular (POST, ids + motivo; sin monto) | `Cierre_CajaController.cs:432-475` | `Caja_Recepcion.js:452-484`, rutas `_ConfiguracionRutas.cshtml:308-310` | Coincide |
| Rehacer con `transferencia{operacion:"ANULAR", transferenciaId}` | `Caja_Transferencia.cs:20-26` | `Cierre_Caja.js:1412` (campos extra ignorados; motivo y autorización son los del cierre) | Coincide |

Brecha conocida `donde`: el frontend no lo envía (ninguna referencia en `Js/Cierre_Caja`). Una confirmación hecha en la recepción queda auditada como VERIFICAR. **No rompe ningún criterio de la spec** (HU-12 pide quién, cuándo y que se recalcule el efectivo; no el lugar), pero contradice ADR §5.6/§2.5. Hallazgo Medio B-3, no bloqueante.

## Tabla de verificación (entrega 2)
| Criterio Gherkin | Test asociado | Resultado |
|---|---|---|
| HU-12 Cambio a transferencia en la entrega (queda por confirmar, E57 en historial) | SQL 042 E2/E7; `mensajero-pago.test.js` | OK |
| HU-12 Pago mixto en la entrega, monto > pendiente rechazado | SQL 042 E2; `mensajero-pago` (validarTransferencia) | OK |
| HU-12 Confirmación sin escribir monto | SQL 042 E4; `Entrega2Transferencia042Tests`; `wa-pagos` | OK |
| HU-12 Sin permiso para confirmar (403 con constancia, sin botón) | `Entrega2Transferencia042Tests` E5; `caja-recepcion-transferencias` | OK |
| HU-12 Recepción con transferencia confirmada precargada y efectivo = pendiente − confirmada | SQL 042 E5; `caja-recepcion` | OK |
| HU-12 Confirmar en la recepción y recalcular antes de contar | SQL 042 E3/E5; `caja-recepcion-transferencias` | OK |
| HU-12 Sigue sin confirmar: no entra en recepción ni cierre; «No recibida» con motivo ≥ 10 pasa a efectivo | SQL 042 E3/E6; `caja-recepcion-transferencias` | OK |
| HU-12 El receptor no reclasifica (51419) | SQL 042 E5; `caja-recepcion` | OK |
| HU-12 Confirmada pero no aparece en el banco con cierre guardado (Anular → 51418 → Rehacer ANULAR) | SQL 042 E9/E10 | OK |
| RN-16 «Transferencia por confirmar» visible en ① y a ciegas sin `pendiente` | SQL 042 E11c; `Entrega2Transferencia042Tests` | OK |
| HU-9 Comprobante: cualquier interno; mensajero, empresa o sin sesión 403 | `BotPagoComprobanteContratoTests`; `Entrega2Transferencia042Tests` | OK |
| HU-11 Novedades 2.19.0, «Dónde:», por tipo, validador | `Tests/Notas`; validador | OK |
| Métrica: regresión 031-035, 041 y scripts en verde (spec §7) | casos 034/035/041 y scripts | **FALLA** (B-1) |
| Contrato real frontend-backend con JSON capturado del controlador | no existe prueba | **FALLA** (B-2) |

## Seguridad
- 403 con constancia de acceso en Confirmar, No recibida y Anular; Anular solo administrador; Informar solo sesión Delivery; el SP repite el permiso (51136). OK.
- Motivo 10-500 validado en SQL (CK, `fn_Cierre_Caja_Largo_Texto`), en C# y en el frontend (`Caja_Recepcion_Transferencias.js:18`); casos 042 en verde. Sin secretos en el diff. Webhooks de Meta y `message_id`: sin cambios en esta entrega (el bot solo añade `Pago_No_Recibida` en el panel, con `[ValidarAntiForgeryAjax]`). OK.
- Observación: `Mensajero/Pago_Transferencia_Informar` y los tres POST de `Cierre_Caja` no llevan token antiforgery, igual que el resto de sus controladores.

## Bugs y bloqueantes
### B-1 (Bloqueante, backend-dev): casos SQL y scripts de regresión sin adaptar
- Pasos: restaurar una base con 031-042 y ejecutar `034_trazabilidad_dinero_casos.sql`, `035_conteo_ciego_casos.sql`, `041_cierre_caja_rediseno_casos.sql`, `Tests/CierreCaja/Integracion/ejecutar_035.ps1`, `mssql_database/tests/035_conteo_ciego_qa_integracion.ps1`, `034_trazabilidad_dinero_qa_integracion.ps1`.
- Esperado: verdes, con el sello `…|TR_CONFIRMADA` y sin `@TRANSFERENCIA_INFORMADA`.
- Obtenido: fallan (51172 por sello; 51419 por transferencia informada). Ubicación: sello en `034_trazabilidad_dinero_casos.sql:52,59`, `035_conteo_ciego_casos.sql:28`, `041_cierre_caja_rediseno_casos.sql:27`; llamadas con transferencia informada en `034…:135,162-169`, `041…:86`, y `035_conteo_ciego_qa_integracion.ps1:110-116` (C6, CAP35-14/15/23).
- Debe corregirlo el backend-dev (los casos usan informar + confirmar), y repetir sin cascada de fallas.

### B-2 (Bloqueante, backend-dev con frontend-dev): falta la prueba de contrato real
- La entrega 1 dejó `Tests/CierreCaja/cierre-caja-contrato-real.test.js` con JSON real del controlador; la entrega 2 no añade fixtures reales de `Mensajero/Facturas`, `Verificar`, `Caja_Recepcion_Consultar`, `Pagos_Por_Confirmar` ni de las acciones. En esta ronda solo pude cotejar leyendo el código (tabla anterior, sin discrepancias). Añadir un integrador C# (como `ConteoCiegoCapasIntegracion.cs`) que capture esas respuestas a `Tests/CierreCaja/contrato/` y una prueba JS que las pase por el JS real. Según la regla de la spec, un criterio sin test que lo cubra cuenta como FALLA.

### B-3 (Medio, frontend-dev, no bloqueante): no envía `donde`
- `Caja_Recepcion.js:452` (`confirmarTransferencia` usa `RT.cuerpoAccion(item)` sin `donde`). Añadir `donde: "RECEPCION"` en el cuerpo (el backend ya lo acepta, `Cierre_CajaController.cs:432`).

### B-4 (Bajo, QA): README
- Recuento 2547 → 2553 y secciones 📦/🔧: corregido por QA en esta ronda.

## Informativos
- Revisión visual y de accesibilidad (360/768/1280 px, contraste) no ejecutada en navegador; pendiente en development tras desplegar.
- El worktree parte de v2.18.0 (`VERSION`); development ya tiene v2.18.1: `git pull --tags` antes del PR.
- Pruebas añadidas por QA: ninguna en el repo (solo copias de trabajo en el scratchpad).

## Revalidación (segunda ronda) - VEREDICTO FINAL: APROBADO
- B-1 resuelto: MSBuild 0 errores; C# 2553/0; JS 862/862 (CierreCaja 250); casos SQL 031 (107), 033 (68), 034 (84), 035 (71), 041 (52), 042 (79) en verde; scripts `ejecutar_035.ps1` 53 OK/0 fallas, `ejecutar.ps1` 27 OK, qa 031 (106), 033 (62), 034 (103), 035 (17) sin fallas; captura de contrato `ejecutar_042_contrato.ps1` 20 OK; `entrega2-contrato-real.test.js` 12/12.
- B-2 resuelto: 22 fixtures reales y prueba JS que los pasa por el JS real. Al regenerarlos solo cambian marcas de hora (`ComprobanteUltimoUtc`); el JS sigue verde.
- B-3 resuelto: el frontend envía `donde:"RECEPCION"` (E2-18).
- Asserts cambiados (aprobados por el dueño) revisados contra el ADR 015: 034 TC1b/TC1c `REPARTO_AUTOMATICO` 1→0 (D6: sin cascada), TC3a (51176 con 300.00 tras informar+confirmar 700), TC6c 51170→51419 (R-REC-4, el receptor no escribe transferencias), CAP35-15/23 de 2 a 1 intento (el intento M ya no se puede producir; sigue cubierto por el caso SQL CB8e). Todos son consecuencia del diseño; no ocultan una regresión: los casos de efectivo, sello, ciego y rangos conservan sus valores originales y pasan.
- `Tests/CierreCaja/contrato/verificar.json` (entrega 1) sin cambios de contenido frente a HEAD (solo difiere el fin de línea CRLF/LF).
- Pendiente informativo: revisión visual/accesibilidad en navegador tras desplegar a development; `git pull --tags` antes del PR.

## Revalidación de la Enmienda 1 del ADR 015 (sin Anular, migración 043, v2.18.2 fusionada, HEAD 1ebc9a8) - VEREDICTO FINAL: APROBADO
- Suites: MSBuild 0 errores; C# 2557/0; JS 877/877. Casos SQL 031 (107), 033 (68), 034 (84), 035 (71), 041 (52), 043 (43) en verde sobre base con 043; 042 (79) en verde sobre base 042 sin 043 (por diseño el script rechaza una base con 043). Scripts `ejecutar_035.ps1` 53 OK, `ejecutar.ps1` 27 OK, qa 031 (106), 033 (62), 034 (103), 035 (17): 0 fallas. Captura de contrato `ejecutar_042_contrato.ps1`: 20 OK; `Tests/CierreCaja/*.test.js` 251/251.
- Migración 043: up, up otra vez (0 aplicadas), down, up OK. El down restaura los 11 objetos de la 042 con el mismo texto salvo los comentarios de cabecera (comparación sin comentarios: 0 diferencias); compuertas 51351/51352/51353.
- Anular inalcanzable: no existen `Caja_Transferencia_Anular` en controlador, rutas ni JS; `sp_Caja_Transferencia_Anular` y `_Interno` ya no existen tras la 043; Rehacer solo usa `NO_RECIBIDA` (`Cierre_Caja.js:770,1412`); en la UI «Marcar no recibida» depende de `puedeMarcarNoRecibida` (solo administradores, `Cierre_CajaVista.cs:196-205`).
- Nota 2.19.0 (solo Delivery en el primer punto de Nuevo): válida con `validar-nota.mjs`, 8 puntos, máximo 118 caracteres; clave Tutor `2026-12-v2190`. `verificar.json` de la entrega 1 igual a HEAD (solo cambia el fin de línea).
- README: recuento a 2557 y la tabla 🔧 sin Anular (corregido por QA). Sin bloqueantes. Pendiente informativo: revisión visual/accesibilidad en development.

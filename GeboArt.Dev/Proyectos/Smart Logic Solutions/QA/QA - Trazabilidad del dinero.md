---
tags: [Smart Logic Solutions, qa]
---
# QA - Trazabilidad del dinero (issue #124, SLS v2.14.0)

Proyecto: [[Proyectos/Smart Logic Solutions/Inicio]]
Spec: [[Spec - Trazabilidad del dinero]] · ADR: [[ADR 013 - Trazabilidad del dinero]]
Worktree: `D:\GeboArt.Dev\SLS-wt-124` (rama `feat/124-trazabilidad-dinero`, sin commit). Base de datos: LocalDB desechable restaurada pre-031 y migrada 031 a 034.

## Veredicto: APROBADO

0 bloqueantes, 0 altos. 1 hallazgo Bajo y 4 informativos (abajo). Quedan sin probar: verificación visual/WCAG en navegador, impresión física y 403 real de IIS (ver "No probado").

## Resultados literales

| Prueba | Resultado |
|---|---|
| MSBuild Debug `SLS_MVC.sln` | compila los 5 proyectos, 0 errores |
| Suite C# (csc con la lista del workflow) | `RESULTADOS QA: 2112 APROBADOS, 0 FALLIDOS` |
| `node --test` (Etiquetas, Notas, Liquidacion, WhatsAppBot, Mensajero, Recogida, Recepcion, CierreCaja) | tests 586, pass 586, fail 0 |
| Migraciones 031 a 034 en base nueva | Aplicadas 4; `validate` lista 034 |
| `down --steps 1` (034), `up`, `up` repetido | Revertidas 1; Aplicadas 1; luego Aplicadas 0 / Omitidas 34 |
| `down --to 030_cierre_fecha_recepcion` | revierte 034, 033, 032 y 031 sin error |
| SQL `031_cierre_caja_autorizacion_casos.sql` | `OK: casos 031 (107 comprobaciones).` |
| SQL `032_cierre_caja_torre_faltante_casos.sql` | `Casos 032: todos correctos.` |
| SQL `033_retiro_parcial_efectivo_casos.sql` | `OK: casos 033 (67 comprobaciones).` |
| SQL `034_trazabilidad_dinero_casos.sql` | `Casos: 72; fallidos: 0` |
| `031_cierre_caja_qa_integracion.ps1` (con 031-034) | `QA 031: 106 comprobaciones, 0 fallidas` |
| `033_retiro_parcial_efectivo_qa_integracion.ps1` (con 031-034) | `QA 033: 61 comprobaciones, 0 fallidas` |
| `034_trazabilidad_dinero_qa_integracion.ps1` (nuevo, 2 ejecuciones en bases nuevas) | `QA 034: 103 comprobaciones, 0 fallidas` (ambas) |
| `031_cierre_caja_qa_migracion.ps1` | antes `26 comprobaciones, 6 fallidas`; despues `26 comprobaciones, 0 fallidas` |
| Novedades 2.14.0 (`validar-nota.mjs`, audiencia usuario, categorias Mejorado, Nuevo) | `Resultado: válida` |

## Tabla de verificación (Criterio / Test / Resultado)

Prefijo de los tests: `QA124-` en `034_trazabilidad_dinero_qa_integracion.ps1` (I), `034_..._casos.sql` (S, TC1-TC17), `TrazabilidadDineroTests.cs` (C#) y `caja-recepcion.test.js` (JS).

| Criterio | Test asociado | Resultado |
|---|---|---|
| HU-1 recibir individual (caso A pagada y B contra entrega, mixta, varias recepciones el mismo dia) | I: C1, C2, C3, C5, B4; S: TC1-TC4 | OK |
| HU-1 "Recibir todas" cuadrada, efectivo primero, un movimiento por orden y medio | I: B1, B3, B5 | OK |
| HU-1 fecha/hora del servidor (P9), auditoria RECEPCION_REGISTRO | I: B2, B6 | OK |
| HU-2 diferencia exige observacion y autorizacion; faltante a nombre del mensajero; sobrante con autorizacion propia | I: A6, B8, B9, B10 | OK |
| HU-2 consulta de diferencias por mensajero suma las recepciones | I: J1, J3 | OK |
| HU-2 solo administradores ven diferencias | I: J6 (a nivel SP); controlador por revision de codigo | OK con hallazgo H-1 |
| HU-3 fecha del celular conservada, caja no la cambia, limites, sin fecha, futura, dias con el mensajero | I: C7-C14 | OK |
| HU-4 el cierre se arma con movimientos, un movimiento en un solo cierre valido, detalle completo | I: F1, F2, F8, F9, F11, I3; S: TC11-TC13 | OK |
| HU-4 esperado = cobrado - retiros +/- diferencias de mensajeros (D-T2) y retiros #130 | I: F4, F5, F6, F7 | OK |
| HU-4 datos cambiaron entre generar y guardar (51133) | I: K4 | OK |
| HU-5 rehacer/anular de otra fecha no toca cierres posteriores (P14) | I: G3, G4, G5, G6 | OK |
| HU-5 / D-T1 tardias pasan al siguiente cierre; el cierre guardado no cambia | I: F3, F10, G1, G2 | OK |
| HU-6 trazabilidad por orden (cronologica) y dinero por mensajero = movimientos validos | I: J2, J3, J4 | OK |
| HU-7 / D-T3 anular cobro solo con reemplazo del mismo total; plazos 5/31/32 dias; autorizacion unica; atomico | I: E1-E8, H1-H6 | OK |
| HU-7 cobro en un cierre solo se anula via Rehacer (51182), cobro + retiro (51185), reemplazo invalido (51183) | I: H1, H2, H3, H5 | OK |
| HU-8 cierres anteriores sin detalle: 51148 con el texto nuevo, resumen disponible, historial y conciliacion | I: I1, I2, I4, I5, L1, L2 | OK |
| HU-9 sin permiso / inactivo / inexistente: 6 SP x 4 casos = 24 llamadas, todas 51136 | I: J5, A1, A2 | OK |
| HU-9 acciones antiguas de recepcion devuelven "La recepcion cambio. Actualice la pagina (Ctrl+F5)." | JS: caja-recepcion.test.js (acciones antiguas ausentes); revision de `Factura_AsignacionController.cs:190-240` | OK |
| HU-10 novedades 2.14.0 validas, aviso `2026-12-v2140` en Tutor.js | `validar-nota.mjs`; `Notas_Version.js:19`, `Tutor.js:8` | OK |
| D-T1 tardias al siguiente cierre | I: F3, F10, G1, G2, G6 | OK |
| D-T2 esperado con diferencias de mensajeros y retiros | I: F4-F7, I4 | OK |
| D-T3 anular cobro solo con reemplazo (tambien via rehacer) | I: E1-E3, H1, H6 | OK |
| D-T4 individual sin diferencia | I: C4 | OK |
| D-T5 recibir exige "Cierre de caja" | I: A1, A2, J5 | OK |
| D-T6 orden recibida y quitada no se recibe otra vez (51173) | I: D1-D4 | OK |
| RN-3 inmutabilidad (triggers 51188) y RN-16 auditoria completa, sin clave en auditoria | I: D5, L3, L4 | OK |
| Concurrencia: dos recepciones de la misma orden (3 vueltas), dos "Recibir todas", guardar vs recepcion, rehacer vs recepcion, retiro vs recepcion, guardar vs retiro, guardar otra fecha vs rehacer hoy, anular vs rehacer | I: K1-K9 (+ invariantes INV-1 a INV-9 y FINAL) | OK |
| Migracion: up/down/up, `up` repetido, gate de bajada | corrida de migraciones (tabla de resultados) y `031_..._qa_migracion.ps1` | OK |
| Los 10 invariantes de la spec §10.6 tras cada bloque | I: INV-1 a INV-9, INV-FINAL | OK |
| Verificacion visual (Bento/App Shell, KPI, 5 estados, WCAG 2.1 AA) en navegador | sin prueba automatizada ejecutable; solo pruebas estaticas JS de accesibilidad y estados | NO PROBADO (ver abajo) |

## Hallazgos

| ID | Severidad | Descripcion |
|---|---|---|
| H-1 | Baja | La restriccion "solo administradores" de Trazabilidad_Orden, Diferencias_Mensajero y Listar por mensajero vive solo en el controlador. A nivel de SP basta "Cierre de caja" o administrador (I: J6). Ademas `Caja_Recepcion_Listar` acepta `fecha` pasada de un operador no administrador y devuelve las recepciones de otros dias (5 filas en la prueba). Repro: operador con "Cierre de caja" sin ser administrador, POST `Cierre_Caja/Caja_Recepcion_Listar` con `fecha=<ayer>` y `deliveryId=0` (`Cierre_CajaController.cs:190-196`, `CN_Caja_Recepcion.cs:58-68`). Esperado segun ADR: lista de hoy. Obtenido: lista del dia pedido. Impacto: solo lectura, de un usuario ya autorizado a operar caja. Sugerencia: forzar hoy en el controlador cuando no es administrador. |
| H-2 | Info | Los metodos antiguos `CN_Factura_Asignacion.Factura_Delivery_*` y `CD_Factura_Asignacion.*` (y sus SP) siguen en el codigo sin uso; el controlador solo expone stubs (`Factura_AsignacionController.cs:190-240`) y `PracticaFilter.cs:36` aun lista una accion antigua. Codigo muerto, sin riesgo. |
| H-3 | Info | La recepcion individual ignora `@EFECTIVO_ENTREGADO` (no guarda diferencia): consistente con D-T4. |
| H-4 | Info | El texto 51179 ("no tiene cobros registrados") se usa tanto para orden inexistente como para orden sin cobros. |
| H-5 | Info (de pruebas, corregido) | `031_cierre_caja_qa_migracion.ps1` fallaba 6 comprobaciones desde la 033 porque `down --steps 1` revertia la ultima migracion. Corregido copiando solo las migraciones <= 031 a una carpeta temporal. |

No hay bugs de produccion bloqueantes. El 51173 devuelve datos extra tras `||` en el mensaje crudo; el traductor de errores los quita (comprobado en H5: el texto llega limpio).

## Reglas del encargo (tarea 8)

- Migraciones 001-033 sin cambios (`git status` solo muestra 034 nuevas); no se edito ninguna migracion aplicada.
- Ninguna prueba fija el numero de version (`grep 2.14.0|2.13.0` en `Tests/` sin resultados); `VERSION` esta en 2.13.0 y lo sube el CI.
- Sin secretos: las claves de las pruebas son constantes de prueba locales; la auditoria no contiene claves ni hashes (I: L4).
- Mensajes al usuario sin detalles tecnicos (novedades validas; textos 51xxx revisados en las pruebas).
- README: seccion 17 con `### 📦 Nuevas Capacidades y Cambios (Trazabilidad del dinero)` (anadida por QA) y `### 🔧 Referencia Técnica de Funciones y Hooks` (completada con SP, CN/CD y script de integracion); conteo 2112 coincide con la suite.

## Archivos de prueba creados o modificados

- Nuevo: `mssql_database/tests/034_trazabilidad_dinero_qa_integracion.ps1` (103 comprobaciones; base `qa124_*`, solo LocalDB; concurrencia con dos conexiones).
- Corregido: `mssql_database/tests/031_cierre_caja_qa_migracion.ps1`.
- Modificado: `README.md` (seccion 17).

## No probado

- Navegador: layout, estados de carga/vacio/error/exito/deshabilitado y contraste WCAG de la ventana de recepcion, lista de hoy y pestañas del Historial (solo pruebas estaticas JS).
- Impresion fisica del ticket con detalle completo.
- Respuesta 403 real de IIS ante un no administrador (solo revision de codigo del controlador y SP).
- Cambio de dia a medianoche y el desbloqueo de 15 minutos.
- Migracion con datos reales de produccion (se uso la copia de prueba con cierres de legado sembrados).

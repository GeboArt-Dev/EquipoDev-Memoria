---
tags: [Smart Logic Solutions, qa]
---
# QA - Conteo ciego (issue #136, partes 1 y 4, SLS v2.15.0)

Proyecto: [[Proyectos/Smart Logic Solutions/Inicio]]
Diseño y contratos: [[Dev - Conteo ciego backend]] · [[Dev - Conteo ciego frontend]]
Worktree: `D:\GeboArt.Dev\SLS-wt-124` (rama `feat/136-conteo-ciego`, sin commit). Bases LocalDB desechables (qa122_/qa124_/qa130_/qa135_, restauradas pre-031 y migradas 031 a 035), eliminadas al terminar.

## Veredicto: RECHAZADO

0 bloqueantes, 2 hallazgos Medios (H-1 y H-2, ambos fugas del criterio 1), 1 Bajo corregido en pruebas, 3 informativos. Todo lo demás (criterios 2 a 6, migración, suites) pasa. Con H-1 y H-2 resueltos (cambios pequeños, ver abajo) o aceptados por escrito por el dueño como riesgo residual, queda APROBADO sin repetir el resto.

## Resultados literales

| Prueba | Resultado |
|---|---|
| MSBuild Debug `SLS_MVC.sln` | exit 0, 0 errores (compila los 5 proyectos) |
| Suite C# (csc con la lista del workflow; incluye `ConteoCiegoTests.cs`) | `RESULTADOS QA: 2127 APROBADOS, 0 FALLIDOS` |
| `node --test` (Etiquetas, Notas, Liquidacion, WhatsAppBot, Mensajero, Recogida, Recepcion, CierreCaja) | tests 614, pass 614, fail 0 |
| Migración 031 a 034 y luego 035 | `Aplicadas: 4` y `Aplicadas: 1 \| Omitidas: 34` |
| `up` repetido | `Aplicadas: 0 \| Omitidas: 35`, 120 objetos idénticos |
| `down --steps 1` | `Revertidas: 1`; 104 objetos, idéntico al esquema de la 034 |
| `up` otra vez | `Aplicadas: 1`; 120 objetos, idéntico al primer `up` (huella SHA-256 de definición, columnas, defaults, CHECK, índices y FK de cada objeto) |
| `down` con datos (compuerta) | `Error al revertir '035_conteo_ciego': Compuerta 035 (down): ya hay conteos o intentos de recepción registrados...` (no destruye datos) |
| SQL `031_..._casos.sql` | `OK: casos 031 (107 comprobaciones).` |
| SQL `032_..._casos.sql` | `Casos 032: todos correctos.` |
| SQL `033_..._casos.sql` | `OK: casos 033 (67 comprobaciones).` |
| SQL `034_..._casos.sql` | `Casos: 84; fallidos: 0` |
| SQL `035_conteo_ciego_casos.sql` | `Casos 035: 62 en verde.` |
| `031_cierre_caja_qa_integracion.ps1` | `QA 031: 106 comprobaciones, 0 fallidas` |
| `033_..._qa_integracion.ps1` | `QA 033: 61 comprobaciones, 0 fallidas` |
| `034_..._qa_integracion.ps1` | `QA 034: 103 comprobaciones, 0 fallidas` |
| `031_cierre_caja_qa_migracion.ps1` | `QA migracion 031: 26 comprobaciones, 0 fallidas` |
| **Nuevo** `035_conteo_ciego_qa_integracion.ps1` | `QA 035: 16 comprobaciones, 0 fallidas` (corrida final, base nueva) |
| **Nuevo** capas C# con el controlador real (`ejecutar_035.ps1`) | `RESULTADO INTEGRACION CAPAS 035: 39 OK, 1 FALLAS` (la falla es CAP35-22 = H-1) |
| Integración de capas #130 (`ejecutar.ps1`, `RetiroCapasIntegracion`) | antes de ajustarla: 7 OK, 3 FALLAS (prueba desfasada, H-3); después: `26 OK, 0 FALLAS` |
| Novedad 2.15.0 (`validar-nota.mjs`, audiencia usuario, `--proyecto "Smart Logic Solutions"`) | `Resultado: válida` |

## Matriz criterio, prueba, resultado

Prefijos: S = `035_conteo_ciego_casos.sql` (CB*), I = `035_conteo_ciego_qa_integracion.ps1` (QA135-*), C = `ConteoCiegoCapasIntegracion.cs` (CAP35-*, controlador real: `HttpContext` con ticket de formularios, `ViewBag.Permisos` de la base, JSON serializado), U = `ConteoCiegoTests.cs` y `cierre-caja-conteo-ciego.test.js` (estáticos, en el CI).

| Criterio | Test asociado | Resultado |
|---|---|---|
| 1. `Cierre_Caja_Generar` sin conteo: solo claves aprobadas, sin montos 7500/2500/10000 ni palabras de dinero; igual para administrador | C: CAP35-1, CAP35-2, CAP35-3; I: A1 (5 conjuntos de resultados sin columnas decimales fuera de retiros), A2, A3, A4; S: CB1b-CB1d | OK |
| 1. `Retiro_Formulario` / `Retiro_Disponible` / `Retiro_Listar` sin recibido ni disponible | C: CAP35-4, CAP35-5, CAP35-9 | OK |
| 1. `Retiro_Registrar` (OK y tope) y `Retiro_Anular` sin disponible; mensaje de tope sin montos ni `datos` | C: CAP35-6, CAP35-7, CAP35-8 | OK (con H-2) |
| 1. `Caja_Recepcion_Consultar` por rango sin pendiente ni total/pago/pendiente por orden | C: CAP35-10, CAP35-11 (por factura conserva el monto de esa orden: decisión documentada) | OK |
| 1. `Caja_Recepcion_Listar` y `Caja_Recepcion_Detalle` sin esperado ni diferencia (cajero y administrador) | C: CAP35-18, 19, 20, 21 | OK para la recepción; **FALLA** del detalle para administradores por `intentos` (H-1, CAP35-22) |
| 1. Ticket/impresión: no existe sin cierre válido (la fecha ya está revelada) | C: CAP35-33, CAP35-38 | OK |
| 2. Confirmar muestra todo; con diferencia, guardar exige observación (10 o más) y autorización | C: CAP35-25, 26, 27, 28, 31, 32; S: CB2h, CB4a-CB4g, CB10a-CB10d | OK |
| 3. Correcciones registradas (anterior, nuevo, quién, cuándo), inmutables, en ticket y detalle | C: CAP35-30, 33, 34, 36; S: CB2l, CB2m, CB3c, CB3f, CB6b-CB6e; I: invariantes `cadena-de-correcciones-rota`, `cierre-fisico-distinto-del-conteo-en-su-corte` | OK |
| 3. Primer conteo con diferencia: guardar exige supervisor aunque el final cuadre | C: CAP35-31 (faltante 50 corregido a cero: 51138 sin observación, 51141 sin autorización, clave mala rechazada, nada guardado), CAP35-32; S: CB4f, CB4g, CB10a-CB10d | OK |
| 4. «Recibir todas» ciego: efectivo obligatorio; con diferencia responde la diferencia y exige observación y autorización; el mensaje de monto no válido no trae el pendiente | C: CAP35-12, 13, 14, 16; S: CB1e, CB8a-CB8g | OK |
| 4. Cada intento con diferencia o monto no válido queda registrado, vinculado a la recepción y solo administradores lo consultan | C: CAP35-15, 17, 23 (403 al cajero, lista completa al administrador); S: CB8b-CB8l (no se borran, no guardan lo escrito sin firmar) | OK |
| 5. Fecha revelada (conteo o cierre): todo como antes | C: CAP35-26, 27, 28, 35, 37; I: A5 | OK |
| 5. Rehacer y cierres anteriores a la 035 | C: CAP35-37, 38, 39 (origen `L`); I: B1, B2, B3; S: CB6a, CB7a; U/031 casos (031 C30c4) | OK |
| 6. Dos confirmaciones del mismo día a la vez (iguales: ambas OK y un solo conteo; distintas: una gana y la otra 51191) | I: C1 (3 vueltas), C2 | OK |
| 6. Confirmar contra guardar | I: C3 (3 vueltas: sin bloqueos, un conteo, cierre enlazado) | OK (ver "No probado" sobre el orden) |
| 6. Corregir contra guardar, dos correcciones, rehacer contra corregir | I: C4, C5, C7 | OK |
| 6. Recepción («Recibir todas») contra confirmación | I: C6 (sin bloqueos; diferencia inicial igual a la de uno de los dos órdenes posibles) | OK |
| Invariantes del conteo (un conteo por fecha, cierre enlazado a su conteo, cadena de correcciones, auditoría del conteo) y las de la 034 | I: INV-FINAL | OK |
| Migración 031 a 035 up/down/up, `up` repetido, compuerta del down | tabla de resultados | OK |
| Novedad 2.15.0 válida, aviso `2026-12-v2150` | `validar-nota.mjs`; `Tutor.js` | OK |
| Reglas: migración nueva sin editar 001-034, tests sin fijar versión, sin secretos | `git status` (solo 035 nuevas), `grep 2.15.0\|2.14.0` en `Tests/` sin resultados, revisión del diff | OK |

## Hallazgos

| ID | Severidad | Descripción |
|---|---|---|
| H-1 | Media | `Caja_Recepcion_Detalle` entrega a los administradores `intentos[]` con `esperado` y `diferencia` mientras la fecha está a ciegas, contra el criterio 1 («ni administradores»). Archivos: `CapaPresentacionAdmin/Controllers/Cierre_CajaVista.cs:563-565` (`incluirIntentos` solo distingue administrador) y `Cierre_CajaController.cs:280`. Reproducción: con la base de la prueba C, cajero registra Recibir todas con 3000 de 3702 (autorizado); un administrador pide `Caja_Recepcion_Detalle(recepcionId)` sin conteo confirmado: `intentos` trae `esperado: 3702` y `diferencia: -702` (CAP35-22 falla). Esperado: sin esperado ni diferencia hasta revelar la fecha. Agrava el caso si quien cuenta es administrador (hay cajeros con ese permiso). Arreglo mínimo: en `DetalleRecepcion` omitir `intentos` (o su `esperado` y `diferencia`) mientras `revelado` sea falso; `Caja_Recepcion_Intentos` queda como la vista de auditoría. Si el dueño decide que los administradores deben ver esto, documentarlo y reclasificar. |
| H-2 | Media | El tope de retiro es un oráculo del efectivo disponible (= efectivo esperado neto de retiros) para quien cuenta. `sp_Cierre_Caja_Retiro_Registrar` valida el tope (THROW 51151, línea 72) ANTES de la autorización (51141, línea 76) y el rechazo no deja rastro; basta el permiso «Cierre de caja». Un cajero puede buscar por bisección el monto exacto con unas 20 solicitudes (aceptadas = «supera»/«no supera», sin clave ni retiro real) y así conocer el efectivo esperado sin contar, anulando el criterio 1. No reproducido en vivo tras limpiar las bases; evidencia: orden de las validaciones en el SP y la prueba CAP-4 de #130, que ya obtenía el rechazo por tope con una clave inválida. Esperado: sin conteo confirmado, el tope no debe poder sondearse. Opciones: validar primero la autorización y registrar como intento fallido el rechazo por tope mientras la fecha esté a ciegas, o limitar los intentos. El diseño solo aceptó el sondeo de «Recibir todas» (con registro de intentos, §4.5), no este. |
| H-3 | Baja (corregido en prueba) | `Tests/CierreCaja/Integracion/RetiroCapasIntegracion.cs` (#130, fuera del CI) quedó desfasado por la 035: CAP-4 esperaba el disponible en el mensaje, CAP-8 `Generar` ya no trae montos sin conteo y `Guardar` exige el conteo (7 OK, 3 FALLAS). Ajustado: CAP-4 espera el texto fijo y se confirma el conteo antes de CAP-8; ahora 26 OK, 0 FALLAS. |
| H-4 | Info | El contrato de errores de §3 habla de `mensaje` y `datos`, pero `BaseController.ErrorJson` devuelve `message` y aplana los datos al nivel superior (`diferencia`, no `datos.diferencia`). Es el comportamiento heredado y el frontend lo respeta; solo falta alinear el documento. |
| H-5 | Info | La novedad «Corregir el conteo hasta cuadrar requiere la autorización de un supervisor» es imprecisa: corregir no pide supervisor; lo pide Guardar cuando el primer conteo tuvo diferencia. La nota pasa el validador. |
| H-6 | Info (diseño aceptado, verificar con el dueño) | Siguen completos y solo de administrador `Caja_Recepcion_Intentos`, `Caja_Trazabilidad_Orden` y `Caja_Diferencias_Mensajero` (muestran diferencias del día a ciegas). La recepción por factura devuelve el monto de cada orden, por lo que sumarlas reconstruye el pendiente del mensajero (D-T4). El Dashboard administrativo y la Conciliación no se tocaron. |

## Archivos de prueba creados o modificados por QA

- Nuevo: `mssql_database/tests/035_conteo_ciego_qa_integracion.ps1` (16 comprobaciones; base `qa135_*`, solo LocalDB; concurrencia con dos conexiones).
- Nuevos: `Tests/CierreCaja/Integracion/ConteoCiegoCapasIntegracion.cs` y `ejecutar_035.ps1` (40 comprobaciones del controlador real y el JSON; base `qa135_*`; fuera del CI).
- Corregido: `Tests/CierreCaja/Integracion/RetiroCapasIntegracion.cs` (H-3).
- Modificado: `README.md` (secciones «Nuevas Capacidades y Cambios (Conteo ciego)» y «Referencia Técnica de Funciones y Hooks» bajo la sección 18).

## No probado

- Navegador: layout, los 5 estados de interfaz (carga, vacío, error, éxito, deshabilitado), contraste y teclado WCAG 2.1 AA de Cierre de caja, Recibir todas, Recepciones de hoy y la pestaña «Intentos de recepción». Solo pruebas estáticas de JS (614 en verde).
- Impresión física del ticket de 80 mm con el primer conteo y las correcciones.
- 403 real de IIS y `OnActionExecuting`/`ValidarSesion` (el controlador se invoca directo con `ViewBag.Permisos`; los 403 probados son los de `DenegarSiNoEsAdministrador`).
- Concurrencia: en C3 y C4 el orden de llegada fue siempre el mismo en las 3 vueltas (Confirmar y Corregir ganaron al Guardar), por lo que la rama «Guardar primero» (51190 y 51193) no se observó en vivo; solo se cubre por los casos secuenciales de S (CB2g, CB5a, CB5b). No se probó Rehacer contra Confirmar.
- Datos reales de producción (cierres con retiros y recepciones previas) y el despliegue con un cierre generado y no guardado antes de actualizar.
- H-2 no se reprodujo en vivo (ver arriba).

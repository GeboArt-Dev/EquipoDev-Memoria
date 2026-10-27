---
tags: [kelor, qa]
origen: "docs/qa/012-carrito-compartido-flag-volumen-y-token.md"
tipo: qa
proyecto: "Kelor Original Clothing"
estado: no determinado
fecha: null
adaptado: 2026-10-26
---

# QA ADR 012: carrito compartido, volumen y token

Fecha: 2026-10-22 (America/Santo_Domingo). **Veredicto: RECHAZADO**.

Las suites locales están verdes, pero no sustituyen Q-01, Q-03, Q-04 y Q-06 integrados. Hay además un incumplimiento estático del cierre ante error de lectura BD y límites de restauración SQL. No se modificó código de producción ni se desplegó, hizo commit o ejecutó SQL de escritura contra una base remota.

## Ejecución y evidencia

Desde la raíz del workspace:

| Comando ejecutado | Resultado | Evidencia |
|---|---|---|
| `npm --prefix frontend test` (script `jest`, equivalente a `npm test` en frontend) | 78 suites, 523 tests aprobados; 0 snapshots; 45.567 s | [npm-test.log](evidence/012/npm-test.log) |
| `dotnet test backend/tests/KelorMVC.Tests/KelorMVC.Tests.csproj` | 193 aprobados, 0 fallidos, 0 omitidos; net472; VSTest 18.0.2 | [dotnet-test.log](evidence/012/dotnet-test.log) |

No hubo colisión Jest con `.next` ni se necesitó fallback de compilación. PowerShell representó stderr de Jest como `NativeCommandError`, pero Jest concluyó con todas las suites aprobadas. Las advertencias C# de variables no usadas no impidieron compilar. `Adr012QaContractTests` contiene comprobaciones de texto fuente: no son pruebas HTTP, SQL ni del admin en ejecución.

Los dos scripts SQL se revisaron y completaron; el agente de desarrollo comprobó sintaxis mediante `sqlcmd -S localhost -E -C -l 5 -b`, anteponiendo `SET PARSEONLY ON; GO`: salida 0 para ambos. La ejecución aislada de las guardias no mutantes en `master` devolvió salida 1/Msg 50000 para ambos, como se esperaba. **PARSEONLY no ejecuta las aserciones ni demuestra que los objetos/fixtures funcionen.** La consulta local de `sys.databases` no encontró `db_aa1fe7_kelordevelopment`; no se ejecutaron fixtures ni migraciones en otra base. El coordinador comparó SHA256 contra el inicio de esta sesión: 3045 archivos de producción sin cambios atribuibles a esta validación; los cambios previos del usuario permanecen.

## Matriz Q-01 a Q-06

Un criterio obligatorio no ejecutado se registra como FALLA para el cierre, aunque no implique por sí mismo un defecto de producción.

| ID | Criterio Gherkin resumido | Test asociado / evidencia | Resultado |
|---|---|---|---|
| Q-01 | Dado cada estado G/L, al insertar, variar cantidad, eliminar y reemplazar, precios y totales coinciden con la regla y el rollback limpia fixtures | `DataBaseMs/tests/carrito_precios_toggles_matrix.sql`: completado y sintaxis válida; falta ejecución en TEST | **FALLA: no ejecutado** |
| Q-02 | Dadas las reglas, token y altas, al ejecutar las suites existentes no hay regresiones | Jest 523/523 y MSTest 193/193, incluidos checkout/pago y contratos de ADR012 | **OK en suites locales**, con brecha de integración descrita en QA012-01 |
| Q-03 | Dados invitado y usuario, al cambiar toggles desde admin se mantienen precios en carrito, comprobante, reenvío, Azul y delivery | Matriz manual ADR §8.3 pendiente; D-4 sustituye el estado 1/1 por rechazo/conflicto sin volumen | **FALLA: no ejecutado** |
| Q-04 | Dada una consulta de estado, el token no aparece en query/logs, GET responde 404 y no hay fetch SSR con token | Jest de API/proxy y revisión `[HttpPost]`; sin IIS, navegador ni trazas SSR del ambiente | **FALLA: no ejecutado en ambiente** |
| Q-05 | Dada la implementación, existe informe y documentación del contrato y comportamiento | Este informe, README backend/frontend y JSDoc de `addCartItemAndWait`, `readStoredPrices`, `useAddToCartGuard` inspeccionados | **OK documental**, no equivale a aprobación funcional |
| Q-06 | Dadas altas repetidas/concurrentes y existencia limitada, hay una línea con cantidad correcta sin bajar el contador | `carrito_insertar_doble.sql` completado y parseado; Jest de altas secuenciales/guardia aprobado; faltan dos sesiones SQL, navegador y checkout real cantidad 2 | **FALLA: integración no ejecutada** |

## Contrato frontend ↔ backend

- `frontend/src/services/api.ts:440` envía POST `{ CODIGO_CARRITO, TOKEN }`, sin alias `T`; coincide con `CarritoCompartidoEstadoSolicitud` y `CarritoController.cs:359`, marcado `[HttpPost]` en línea 358. La política unitaria cubre token inválido/inexistencia y ausencia de contacto sin token; la respuesta HTTP real y 404 de GET quedan pendientes.
- `api.ts:469` y `endpoints.ts:60` llaman POST `Carrito/TIENDA_CARRITO_PRECIOS_RECALCULAR_WEB` con `{ CLIENTE_ID }`; coincide con `CarritoController.cs:4145` y `{ respuesta, mensaje }`. Los nombres públicos `cartBulkPricingEnabled` y `cartGroupPricingEnabled` coinciden en backend, admin y frontend.
- `CarritoController.cs:498,3998,4020,4112,4170` delega el recálculo tras reemplazo, sincronización Azul, alta, eliminación y operación; `TiendaController.cs:1750` lo hace en delivery. Esto es evidencia de conexión en código, no una orden de pago/delivery ejecutada.
- Jest verifica precios persistidos en comprobante, limpieza del token en resultado terminal, token ajeno omitido, recálculo sin borrar/reinsertar, mensaje de sesión y limpieza del carrito solo con sesión previa. Los mocks no certifican persistencia real, IIS, correo ni pasarela.

## D-4 y D-5

**D-4:** `CartPricingFlags.Create` desactiva ambas reglas ante conflicto; `PlanSave` rechaza ambas activas y apaga la contraria al activar una. Los tests MSTest pasan. El admin tiene desactivación mutua en JS y guardado del plan; su comportamiento se inspeccionó mediante código y tests fuente, sin sesión real. SQL `2026-10-22_carrito_precios_toggles_volumen.sql:40` aplica base con G=1/L=1. La matriz completada espera base para 1/1; la columna P1 antigua del ADR §8.2 queda sustituida por D-4.

**D-5:** `2026-10-22_carrito_precios_toggles_volumen.sql:174` permite `P.CANTIDAD >= TC.CANTIDAD + 1`; la migración de inserción `2026-10-23_carrito_insertar_suma_unidad.sql:66` permite `@EXISTENCIA >= @CANTIDAD_ACTUAL + 1`. En reemplazo, `backend/CapaNegocio/SharedCartReplaceValidator.cs:158` rechaza solo cantidad superior a existencia, y `backend/CapaDatos/CD_Carrito.cs:470` exige `ISNULL(P.CANTIDAD,0)>=@q`, revirtiendo la inconsistencia en líneas 485-490. Permanece el límite previo de 99 unidades por línea (`SharedCartReplaceValidator.cs:36,113`): la igualdad se verifica dentro del rango admitido, no para cualquier existencia. Los scripts prueban alcanzar la existencia exacta y rechazar la siguiente unidad. Cumplimiento estático presente; la ejecución funcional SQL sigue pendiente.

## Hallazgos reproducibles

### QA012-01 — Alta: el adaptador real oculta el fallo BD y puede activar volumen

Ubicación: `backend/CapaDatos/CD_Configuracion.cs:273`, `CapaNegocio/CN_Configuracion.cs:34`, `CapaNegocio/CartPricingFlags.cs:103,126`.

Reproducción pendiente en ambiente controlado: configurar una sola regla On en `web.config`, hacer fallar la lectura BD y ejecutar una mutación con umbral de volumen. Esperado ADR §8.1: Off ante excepción BD. Obtenido por trazado estático: el DAL captura la excepción y devuelve vacío; CN lo propaga; `ResolveKey` interpreta vacío como ausencia y lee el valor On de configuración. El test con un delegado que lanza excepción pasa, pero no reproduce este adaptador real. No se provocó una caída de BD durante esta revisión.

### QA012-02 — Límite de restauración de datos pendiente de validar

`DataBaseMs/migrations/rollback_2026-10-24_carrito_precios_recalculo_inicial.sql:11` restaura solo cuando `CODIGO_ID`, `CODIGO` y `CANTIDAD` coinciden; `2026-10-24_carrito_precios_recalculo_inicial.sql:16` crea el respaldo solo si no existe. Validación pendiente: aplicar recálculo, cambiar cantidad o recrear línea, y revertir; repetir también con respaldo existente. La lectura estática indica que se conserva el primer respaldo y se omiten filas modificadas; esto evita sobrescribir determinados cambios posteriores. No se ejecutó esta secuencia ni se demuestra aquí un defecto: el rollback explícito del ADR exige restaurar procedimientos, no un estado de datos completo después de cualquier mutación. Debe documentarse y validarse el alcance operativo de este respaldo antes del despliegue.

### QA012-03 — Media: rollback puede borrar una clave previa

`DataBaseMs/migrations/rollback_2026-10-22_carrito_precios_toggles_volumen.sql:155`: el DELETE identifica la clave por valor `0` y `USUARIO_MODIFICA='MIGRATION'`, sin prueba de que esta aplicación la creó. Reproducción: tener previamente esa fila con esos valores, aplicar A (inserción condicional que la conserva) y revertir A. Esperado: conservar la fila previa; resultado estático: cumple el DELETE. No se ejecutó contra BD.

## Restauración de procedimientos y seguridad de los scripts de QA

La comparación normalizada reportada por desarrollo confirma que rollback 2026-10-23 restaura el INSERTAR de la migración A (2026-10-22), y rollback 2026-10-22 restaura OPERACION de `git HEAD`. INSERTAR del último rollback cambia CREATE por ALTER y corrige el literal con U+FFFD del HEAD a `á` mediante `NCHAR(225)`; no es restauración byte a byte del mensaje. No se hizo ciclo apply/rollback real ni comparación con una exportación del ambiente. Revertir backend antes del SQL y SQL en orden 24 → 23 → 22 si se aplicaron las tres migraciones.

Los tests SQL ahora usan un único TRY/CATCH transaccional, guardias de estado/transacción después de cada SP, rollback y THROW ante fallo, salidas reiniciadas y rechazo de códigos de fixture ocupados. La matriz verifica cardinalidad exacta e idempotencia con comparación exacta, no checksum. El reemplazo de Q-01 se simula en SQL y **no prueba el endpoint**; la concurrencia de Q-06 tiene protocolo manual separado y **no queda certificada por el veredicto secuencial**.

## Pendientes para aprobar

1. Resolver QA012-01/03 mediante el flujo de desarrollo y validar/documentar el límite operativo QA012-02, fuera de esta validación sin cambios de producción.
2. Ejecutar ambos scripts y el protocolo de dos sesiones en la base TEST autorizada, conservar resultados y probar apply/rollback con una copia previa verificable.
3. Completar Q-03/Q-04 y Q-06 manuales en TEST: admin, invitado/sesión, WhatsApp, correo, Azul/delivery, stock exacto, doble clic y logs IIS/proxy/SSR sin tokens en consultas ESTADO.

## Dictamen de revisión independiente

**CAMBIOS REQUERIDOS**, con tres bloqueantes:

1. QA012-01: el adaptador DAL convierte la excepción BD en vacío y puede activar el respaldo de configuración.
2. QA012-03: el rollback de la migración A puede borrar una clave previa con valor `0` y autor `MIGRATION`.
3. Faltan evidencias integradas de Q-01/Q-03/Q-04/Q-06; esta ausencia impide aprobar, sin demostrar por sí sola un defecto funcional.

QA012-02 se conserva como límite operativo de restauración de datos pendiente de validar, no como bug demostrado ni exigencia de restaurar todos los cambios posteriores.

**Veredicto final: RECHAZADO.** Las suites automatizadas locales aprobaron; quedan QA012-01/03 y la validación integrada exigida por el ADR, incluido el ciclo real de restauración de procedimientos.

## Revalidación de QA012-01 y QA012-03 (2026-10-22)

- **QA012-01: CORREGIDO.** `CartPricingFlags.Resolve()` usa la nueva `CD_Configuracion.TIENDA_PARAMETRO_OBTENER_ESTRICTO_WEB`, que propaga el error de BD en vez de devolver vacío. Con ese error, `ResolveKey` da Off sin consultar `web.config`. Los dos consumidores (`PublicController` y `CartPricingApplier`) pasan por `Resolve()`. Evidencia: test de contrato `QA012_01_ResolveUsaLecturaEstrictaQuePropagaErroresDeBd` y test de regla `Resolve_ExcepcionDeBd_DaOffAunqueWebConfigDiga1`, ambos en verde.
- **QA012-03: CORREGIDO.** La migración marca la clave con `USUARIO_MODIFICA = 'MIG_ADR012_20261022'` y el rollback solo borra la fila con esa marca y valor `0`. Evidencia: test de contrato `QA012_03_RollbackSoloBorraLaClaveConLaMarcaDeLaMigracion` y prueba en `db_aa1fe7_kelordevelopment` dentro de una transacción revertida. Una clave preexistente con la marca `'MIGRATION'` se conserva (1 fila) y la creada por la migración se borra (0 filas). El estado final quedó intacto.
- **Migraciones aplicadas en desarrollo:** 2026-10-22, 2026-10-23 y 2026-10-24 (con el respaldo `TIENDA_CARRITO_WEB_PRECIOS_BKP_20261022`). Se verificaron el SP de recálculo, B-08 (`UPDLOCK`) y D-5 (`>=`).
- `dotnet test`: 44 de 44 en los filtros de flags y QA012; antes de los tests nuevos, la suite completa daba 193 de 193.
- **Sigue pendiente (bloqueante 3):** la evidencia integrada de Q-03/Q-04/Q-06 (admin, doble clic contra el backend real, logs sin token, GET de ESTADO con 404) y los resultados de los scripts SQL de QA.

---
Proyecto: [[KOC]]

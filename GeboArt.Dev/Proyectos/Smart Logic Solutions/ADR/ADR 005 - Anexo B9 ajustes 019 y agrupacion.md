---
tipo: adr
proyecto: Smart Logic Solutions
feature: bot-whatsapp-coordinacion-entrega
fecha: 2026-12-08
estado: PROPUESTO (técnico; D-B9-1 decidida por el dueño el 08/12/2026, diseño en §BSUID)
tags: [Smart Logic Solutions, adr]
---

# ADR 005 - Anexo B9: ajustes de la 018/019 y agrupación por celular

Proyecto: [[Proyectos/Smart Logic Solutions/Inicio]] · ADR: [[GeboArt.Dev/Proyectos/Smart Logic Solutions/ADR/ADR 005 - Bot WhatsApp coordinacion de entrega|ADR 005 - Bot WhatsApp coordinacion de entrega]] (rev. 8, APROBADO) · [[ADR 005 - Anexo O4 resultados produccion]] · [[Decision - Bot WhatsApp elecciones de implementacion]] (decisiones 36–48)

> **Diagnóstico:** la 019 trata todo fallo de envío como un cierre definitivo del paso, porque la reserva solo reutiliza `FALLIDA` con 131026. Por eso no se pueden cumplir ni el reintento a los 5 min (§8.4) ni la reanudación tras un error de plantilla (§8.2 #5). La solución mínima es un **estado de paso reabrible** (`FALLIDA_REINTENTABLE`), un **contador de intentos** por paso y un **SP para liberar una reserva** que no llegó al HTTP. Todo se hace editando en su sitio la 018 y la 019, que no están aplicadas en ninguna base; **no hace falta una 020**. La agrupación HU-19 se hace en la pasada de la orden que envía primero, sobre el conjunto 8 del contexto corregido.

**Fuentes leídas:** ADR 005 §5.3, §7.2–§7.4, §8.1–§8.4, §9.2–§9.3, §14.3, §20. Anexo O4 §9–§10. Decisiones 36–48. Worktree `.claude/worktrees/bot` (rama `feature/whatsapp-bot-coordinacion`): `018_whatsapp_bot_modelo.up.sql` (líneas 199–231), `019_whatsapp_bot_procedimientos.up.sql` (`fn_SLS_WA_TelefonoE164`, `Alertas`, `Mensaje_Estado_Aplicar`, `Orden_Reclamar`, `Orden_Contexto`, `Orden_Reservar_Envio`, `Orden_Resultado_Envio`), `ProcesadorOrden.cs`, `ConstructorPlan.cs`, `AgrupadorCelular.cs`, `ClasificadorErroresMeta.cs`, `BotMigracion019Tests.cs`.

**Paso 0 (memoria):** [Seguro] `Hipotesis-Validadas.md` no tiene ningún patrón invalidado que aplique. Aplica la regla "no editar migraciones aplicadas": la 018 y la 019 no lo están (anexo O4 §9.5 y §10; development sin tablas del bot), así que se editan en su sitio.

---

## 1. Resumen de decisiones

| # | Contradicción reportada | Decisión | Dónde |
|---|---|---|---|
| 1 | Reintento temporal a los 5 min imposible | **Cambiar la 018 y la 019.** Nuevo estado de paso `FALLIDA_REINTENTABLE` y columna `INTENTOS`; la reserva reutiliza ese estado. Se retira el reintento de 5 s en la misma pasada (`ReintentosTemporales = 0` por defecto) | 018 + 019 + C# B9 |
| 2 | 132001 o un error definitivo cierran el paso y la orden queda sin próxima revisión | **Cambiar la 019 y el C#.** `PLANTILLA_INVALIDA` deja el paso en `FALLIDA_REINTENTABLE` y la orden se revisa cada `DATOS_REVISION_MIN` (§8.2 #5). El error definitivo sigue cerrando el paso, pero el planificador lo cuenta como consumido (se corrige el bucle) y se crea la alerta `ENVIO_FALLIDO` | 019 + C# B9 |
| 3 | La comprobación del margen va antes de reservar | **Se acepta la del dev y se añade una 2.ª comprobación** con el reloj real justo antes del HTTP. Si falla, se libra la reserva con el SP nuevo `sp_SLS_WA_Orden_Liberar_Reserva` | 019 + C# B9 |
| 4 | `AVISOS_LIBRES_RUTAS` como máscara de bits | **Se acepta** (decisión 37). Queda como contrato: bit `ruta − 1`, solo válido si `AVISOS_LIBRES_FECHA = hoy`. Sin cambio en la 018/019 | Solo pruebas |
| 5 | HU-19 sin conectar | **Cambiar la 019 (conjunto 8 del contexto) y el C# (B11).** Agrupa la orden que llega primero al envío; los candidatos se buscan por `fn_SLS_WA_TelefonoE164(FACTURA_DELIVERY.CELULAR)`; espera de agrupación de 60 s para T1 | 019 + C# B11 |
| 6 | Envío solo por BSUID | ~~Fuera del alcance de v2.5.0~~ → **Dentro de v2.5.0 (D-B9-1, dueño, 08/12/2026).** Relación teléfono ↔ BSUID y envío por `recipient` cuando no hay teléfono. Ver **§BSUID** | 018 + 019 + C# B10/B12 |

---

## 2. Estados del paso (`SLS_WA_ORDEN_PLANTILLA.ESTADO`), contrato nuevo

```mermaid
stateDiagram-v2
    [*] --> ENVIANDO: Reservar_Envio (INTENTOS + 1)
    FALLIDA_REINTENTABLE --> ENVIANDO: Reservar_Envio (INTENTOS + 1)
    ENVIANDO --> FALLIDA_REINTENTABLE: Liberar_Reserva (INTENTOS - 1, margen o reverificación)
    ENVIANDO --> ENVIADA: Resultado_Envio ENVIADA
    ENVIANDO --> FALLIDA_REINTENTABLE: TEMPORAL con INTENTOS < 3 / PLANTILLA_INVALIDA / 131026
    ENVIANDO --> FALLIDA: DEFINITIVO, 131047, 131049/131066, 131050, TEMPORAL con INTENTOS = 3
    ENVIANDO --> INCIERTA: timeout después de enviar / lease vencido (Reclamar)
    ENVIADA --> ENTREGADA: statuses delivered/read
    ENVIADA --> FALLIDA: statuses.failed (salvo 131026)
    ENVIADA --> FALLIDA_REINTENTABLE: statuses.failed 131026
```

| Estado | ¿La reserva lo reutiliza? | ¿El planificador lo cuenta como consumido? | ¿Cuenta en `PLANTILLAS_USADAS`? |
|---|---|---|---|
| `ENVIANDO` | No | **Sí** (en vuelo) | No |
| `ENVIADA`, `ENTREGADA` | No | Sí | Sí |
| `FALLIDA_REINTENTABLE` | **Sí** | **No** | No |
| `FALLIDA`, `INCIERTA` | No | **Sí** (corrige el bucle de §3.2) | No |

[Seguro] `FALLIDA_REINTENTABLE` tiene 20 caracteres y la columna es `VARCHAR(10)` (018:205). Se amplía a `VARCHAR(20)`. La tabla no tiene `CHECK`, así que no hay que tocar ninguna restricción.

---

## 3. Detalle por punto

### 3.1 Punto 1: reintento temporal (§8.4)

- [Seguro] La 019 (019:922–923) solo reutiliza `FALLIDA` con `ERROR_CODIGO = 131026`, así que el reintento a los 5 min del ADR no se puede hacer. La elección 40 del dev (5 s dentro de la misma pasada) no cumple el ADR. Además, alarga la pasada del worker y no ayuda con 429 ni 130429, que necesitan esperar minutos.
- **Regla (técnica, decidida aquí):**
  1. Intento 1 con error `TEMPORAL`: el paso queda en `FALLIDA_REINTENTABLE`, se libera el celular-día, E06 lleva `reintentoA` y la orden vuelve a revisarse en `ahora + REINTENTO_MIN` (5). En la pasada siguiente se repiten la reverificación y la comprobación de §5.3. Si la ruta ya no se puede ofrecer, se aplican T1 → `PROGRAMADA` y T2/T3 → siguiente apertura.
  2. Intento 2 con error `TEMPORAL`: el paso sigue en `FALLIDA_REINTENTABLE`, E38 `REINTENTO_SIGUIENTE_APERTURA` y la orden pasa a `SiguienteApertura` (08:00 del siguiente día hábil). [Probable] Así una caída de Meta de 15 min no deja órdenes paradas sin que nadie pueda reenviarlas: no hay acción manual de "reenviar".
  3. Intento 3 con error `TEMPORAL`: el paso pasa a `FALLIDA`, E06 y la alerta `ENVIO_FALLIDO`.
- `INTENTOS` cuenta reservas que llegaron al HTTP. `Liberar_Reserva` resta 1, porque la reserva no se usó.
- Se quita el reintento de la misma pasada: `OpcionesProcesadorOrden.ReintentosTemporales = 0` por defecto. El bucle puede quedarse para las pruebas.

### 3.2 Punto 2: error de plantilla, error definitivo y reanudación

- [Seguro] Hoy `RegistrarFalloPlantillaAsync` deja `ProximaUtc = null` en cualquier fallo (ProcesadorOrden.cs:693) y el paso queda en `FALLIDA`. Si se reanuda la plantilla, el paso no se reabre.
- [Probable, defecto nuevo] `ConstructorPlan.PasoEnviado` solo cuenta `ENVIADA`/`ENTREGADA` (ConstructorPlan.cs:27). Si el trigger vuelve a señalar una orden con un paso `FALLIDA`, por ejemplo por una edición de la factura, el planificador vuelve a pedir ese paso y la reserva responde `PASO_NO_DISPONIBLE`. Entonces `ProximaRd(+ReintentoMin)` (ProcesadorOrden.cs:605) la revisa cada 5 min sin fin y sin dejar evento. Hay que corregirlo con la regla de "consumido" de §2.
- **`PLANTILLA_INVALIDA` (132000, 132001, 132015, 132016):** el paso queda en `FALLIDA_REINTENTABLE` con el celular-día liberado, se registran `PAUSA_ERROR` y E06 (como ahora), y la orden vuelve a revisarse en `ahora + DATOS_REVISION_MIN`. Es la regla del §8.2 #5. Mientras la plantilla esté en pausa, `EnviarPlantillaAsync` sale antes de reservar con E38 `Tn_NO_DISPONIBLE`, con clave por día y sin aumentar `INTENTOS`. Cuando el administrador la reanuda (`Plantilla_Reanudar` ya levanta las 3 pausas), la orden la usa en la siguiente revisión, como mucho 10 min después. **No hace falta tocar `Plantilla_Reanudar`.**
- **`DEFINITIVO`, 131047, `LIMITE_MARKETING`, `OPTOUT_MARKETING`:** el paso queda en `FALLIDA`, como ahora. Siguiente revisión:
  - si el paso fallido es T1 y la orden no tiene plazo (`NUEVA`/`PROGRAMADA`): `PROXIMA_REVISION_UTC = NULL` y la alerta `ENVIO_FALLIDO` (§7.1 del ADR: "sin envío posible → el plazo no empieza, alerta");
  - si es T2 o T3: la orden sigue su cadencia (`ProximaRd(r.ProximaRevision)` del planificador). El paso cuenta como consumido, así que el planificador pasa al siguiente o espera al vencimiento del plazo.
- **`INCIERTA`:** igual que `FALLIDA` en la planificación; no se reintenta (§8.4).
- **`statuses.failed`** (webhook, después de que Meta aceptara el envío): 131026 → `FALLIDA_REINTENTABLE`; el resto → `FALLIDA`. Sin reintento temporal: Meta ya lo aceptó, el plazo empezó y la cadencia T2/T3 sigue. Con 131026, el C# que aplica el estado (B10/B12) debe llamar a `Orden_Aplicar` con `@PlantillasDelta = -1`. Así se mantiene la invariante `PLANTILLAS_USADAS = pasos ENVIADA/ENTREGADA` que usa `ReconciliarAsync`, y no se gasta el tope de 3 (§7.2: "131026 no cuenta como exitoso"). [Probable] Hoy no se hace; el dev debe comprobarlo.

### 3.3 Punto 3: margen de §5.3

- [Seguro] Comprobar el margen antes de reservar evita casi todos los casos, y `RutaOfrecida(ahora + 20 s)` cubre la latencia normal. Pero `p.Ahora` es la hora del **inicio** de la pasada. Entre ese momento y el HTTP hay 2 o 3 lecturas del contexto, la reserva y la reverificación; con la base lenta o en un arranque en frío, eso puede pasar de 20 s.
- **Decisión:** se acepta la comprobación antes de reservar (decisión 39) y se añade una **2.ª comprobación justo antes del HTTP con el reloj real** (`OpcionesProcesadorOrden.RelojUtc`, por defecto `() => DateTime.UtcNow`; las pruebas lo sustituyen). Si `RutaOfrecidaParaEnvio(ahoraReal)` es `null` o cambia de ruta:
  - `null`: se llama a `Liberar_Reserva(grupo, paso, 'MARGEN')`; T1 → `PROGRAMADA` (E40); T2/T3 → siguiente apertura;
  - otra ruta: se envía con la ruta nueva (§5.3: "si cambió de ruta, se envía con la nueva") y se recalculan las variables.
- La **reverificación** (factura API 5, borrada, baja, estado no elegible) también usa `Liberar_Reserva` en lugar de `ResultadoEnvio('FALLIDA')`. El paso no se intentó, así que no debe cerrarse. Con una baja retirada después, por ejemplo, la orden podría seguir.

### 3.4 Punto 4: `AVISOS_LIBRES_RUTAS`

Se acepta la decisión 37 y queda como contrato. `TINYINT`; el bit `(ruta − 1)` (rutas 1 a 4, bits 0 a 3) indica que esa ruta recibió B7 el día `AVISOS_LIBRES_FECHA`. Con `AVISOS_LIBRES_FECHA ≠ hoy`, la máscara y `AVISOS_LIBRES_HOY` se leen como 0. **Al escribir el primer aviso de un día nuevo, se escribe solo el bit nuevo**, sin hacer `OR` con la máscara anterior. Opcional: un comentario en la columna de la 018 (`-- bit (ruta-1) = B7 enviado ese dia`).

### 3.5 Punto 5: agrupación por celular (HU-19, §7.3)

**Problemas en la 019 actual:**
- [Seguro] El conjunto 8 de `Orden_Contexto` (019:796–798) busca las otras órdenes por `SLS_WA_CONVERSACION.TELEFONO_E164`, y la conversación solo existe tras un contacto. Dos órdenes nuevas del mismo celular no se encuentran entre sí.
- [Seguro] `Reservar_Envio` ya acepta una lista de hasta 20 ids, y `Resultado_Envio` liga el mensaje a todos los ids del grupo (`SLS_WA_MENSAJE_FACTURA`). La base de datos ya permite agrupar; lo que falta está en el C#.

**Diseño (la orden que llega primero al envío dirige el grupo):**
1. B11 reclama el lote y procesa **en serie** (sin `Parallel`), por `PROXIMA_REVISION_UTC`. Así, en un mismo tick, solo una orden dirige el grupo de cada celular.
2. **Espera de agrupación:** una orden `NUEVA` con `CREADA_UTC > ahora − 60 s` no envía T1. Se vuelve a revisar en `CREADA_UTC + 60 s`. Así las facturas que el comercio carga una tras otra por la API llegan juntas. Constante en código (`AgrupacionEsperaSeg = 60`), sin UI. [Probable] Cumple el "≤ 5 min" y la comprobación de §5.3 mantiene el margen.
3. En `EnviarPlantillaAsync` de la orden A (líder), **después** de la comprobación del margen y **antes** de reservar:
   1. se leen los candidatos del conjunto 8 corregido (§4.2): órdenes no finales cuyo `fn_SLS_WA_TelefonoE164(FACTURA_DELIVERY.CELULAR)` o cuya conversación coincide con `P`;
   2. para cada candidato B (máximo 19), `CoordinadorGrupoCelular.Evaluar(B)` lee su contexto y aplica, **sin escribir**, los mismos filtros de `ProcesarAsync`: cierre por factura, herencia, devolución, reacción de §6.2, datos, baja y `PlanificadorOrden`. B es candidato solo si su plan es `ENVIAR_PLANTILLA(Tn)` en esta pasada, es decir, tiene una plantilla debida hoy. Si B tiene una reacción o un cierre pendiente, se excluye sin evento: lo resuelve su propia pasada;
   3. `AgrupadorCelular.Agrupar([A] + candidatos)` devuelve el paso menor, las órdenes incluidas, las excluidas, `CompanyName` y `VenceMasTemprano`. **A puede quedar excluida** si su paso no es el menor: aun así envía el mensaje del grupo y A recibe E38 `AGRUPADA`;
   4. `Reservar_Envio(ids incluidas, paso, ...)`. Si responde `PASO_NO_DISPONIBLE` y el grupo tiene más de una orden, se reintenta **una vez solo con A** (si A está incluida). Si responde `CELULAR_DIA`, todo sigue como ahora (E38 `AGRUPADA` y siguiente apertura);
   5. 2.ª comprobación del margen y reverificación **de A** (las de los demás ya se hicieron en el paso 2, en la misma pasada) y después el HTTP con `company_name = CompanyName`, `customer_name` = nombre de la orden incluida con el menor `CODIGO_ID` [Probable], ruta común calculada en el envío y, en T3, `deadline_*` = `VenceMasTemprano`;
   6. si Meta lo acepta: `Mensaje_Registrar` con `CodigoIds` = **todas** las incluidas (hoy solo pasa la propia, ProcesadorOrden.cs:666) y `CodigoId` principal = A; `Resultado_Envio` devuelve la `VERSION` de cada una; **un `Orden_Aplicar` por orden incluida** con `PlantillasDelta = 1`, `ProactivosDelta = 1`, `UltimaPlantillaUtc`, ruta ofrecida, inicio del plazo si no lo tenía, `NUEVA`/`PROGRAMADA` → `CONTACTANDO`, E04 con `grupo[]` y E29, y próxima revisión en `+REINTENTO_MIN`. Si una `VERSION` no coincide, no pasa nada grave: la pasada siguiente de esa orden la reconcilia (decisión 42);
   7. para cada excluida: `Orden_Aplicar` con E38 `AGRUPADA` (clave por día), T1 → `PROGRAMADA` y próxima revisión = `SiguienteApertura`.
4. Un pin vale para todo el grupo (§7.3). Eso lo resuelve B10 con `SLS_WA_MENSAJE_FACTURA` del `context.id`; con el paso 3.6 de arriba, la tabla queda completa.
5. Una orden que entra después de que el grupo ya recibió su plantilla de hoy sigue la regla actual: B13 si la ventana está abierta (§7.4); si no, E38 `AGRUPADA` y siguiente día hábil.

### 3.6 Punto 6: solo BSUID — **sustituido por §BSUID (D-B9-1)**

> El dueño decidió el 08/12/2026 incluirlo en v2.5.0. La recomendación de abajo queda solo como antecedente; lo vigente está en **§BSUID**.

- [Seguro] T1–T3 siempre salen hacia `FACTURA_DELIVERY.CELULAR`: `DatosRequeridos` exige un celular válido y sin él la orden queda en `DATOS_INCOMPLETOS`. El BSUID solo hace falta para contestar a un entrante sin `from`/`wa_id`.
- [Probable] Ese caso se resuelve hoy con el celular de la conversación o de la factura, que existe en todas las órdenes coordinables.
- ~~Recomendación: dejarlo fuera del alcance de v2.5.0 (E13 `SIN_TELEFONO`).~~

---

## 4. Cambios exactos para `backend-dev` (B9 + B5, editar en su sitio)

### 4.1 Migración 018 (`018_whatsapp_bot_modelo.up.sql`)

| # | Objeto | Cambio |
|---|---|---|
| 018-1 | `SLS_WA_ORDEN_PLANTILLA.ESTADO` | `VARCHAR(10)` → **`VARCHAR(20)`** |
| 018-2 | `SLS_WA_ORDEN_PLANTILLA` | Columna nueva **`INTENTOS TINYINT NOT NULL CONSTRAINT DF_SLS_WA_ORDEN_PLANTILLA_INT DEFAULT (0)`** |
| 018-3 | `SLS_WA_ORDEN.AVISOS_LIBRES_RUTAS` | Solo el comentario del formato (opcional) |
| 018-4 | `BotMigracion018Tests` | Comprobar el `VARCHAR(20)` y `INTENTOS`; el `down` no cambia (elimina la tabla) |

### 4.2 Migración 019 (`019_whatsapp_bot_procedimientos.up.sql`)

**019-1 `sp_SLS_WA_Orden_Reservar_Envio`** (la firma no cambia; cambia el conjunto de salida):
- Condición de bloqueo del paso: `WHERE OP.PASO = @Paso AND OP.ESTADO <> 'FALLIDA_REINTENTABLE'`. Se quita la excepción `FALLIDA` + 131026.
- Reutilización: `UPDATE ... SET ESTADO = 'ENVIANDO', INTENTOS = INTENTOS + 1, ...`; inserción con `INTENTOS = 1`.
- Salida: `SELECT RESERVADO, MOTIVO, INTENTOS` (`INTENTOS` = `MAX(INTENTOS)` de los ids reservados; `NULL` en las salidas tempranas).

**019-2 `sp_SLS_WA_Orden_Resultado_Envio`**:
- `@Estado VARCHAR(20)`; se aceptan `'ENVIADA'`, `'FALLIDA'`, `'FALLIDA_REINTENTABLE'` e `'INCIERTA'`.
- Si `@Estado = 'FALLIDA_REINTENTABLE'`, se fuerza `@LiberarCelularDia = 1`: no salió ningún mensaje.

**019-3 SP NUEVO `sp_SLS_WA_Orden_Liberar_Reserva`**:

```sql
-- Contrato (ilustrativo): devuelve a FALLIDA_REINTENTABLE los pasos ENVIANDO de un grupo que no llego al HTTP
CREATE OR ALTER PROCEDURE dbo.sp_SLS_WA_Orden_Liberar_Reserva
    @GrupoId UNIQUEIDENTIFIER, @Paso VARCHAR(2), @Motivo NVARCHAR(300)
-- Efecto (misma transaccion, patron @propia/SAVE TRAN):
--   UPDATE SLS_WA_ORDEN_PLANTILLA SET ESTADO = 'FALLIDA_REINTENTABLE', INTENTOS = CASE WHEN INTENTOS > 0 THEN INTENTOS - 1 ELSE 0 END,
--          ERROR_CODIGO = NULL, ERROR_TEXTO = LEFT(@Motivo, 300), ERROR_UTC = SYSUTCDATETIME()
--    WHERE GRUPO_ID = @GrupoId AND PASO = @Paso AND ESTADO = 'ENVIANDO';
--   DELETE SLS_WA_CELULAR_DIA WHERE GRUPO_ID = @GrupoId AND MENSAJE_ID IS NULL;
-- Salida: CODIGO_ID, VERSION de cada orden afectada (igual que Resultado_Envio). Errores: 51204 VALIDACION:liberar si @Paso no es T1-T3 o @GrupoId es NULL.
```

Se añade al `down` (`DROP PROCEDURE IF EXISTS`) y a `ProcedimientosBot019` en las pruebas (de 43 SP a 44).

**019-4 `sp_SLS_WA_Mensaje_Estado_Aplicar`**: en `failed`, `ESTADO = CASE WHEN @nuevo IN (2,3) THEN 'ENTREGADA' WHEN @ErrorCodigo = 131026 THEN 'FALLIDA_REINTENTABLE' ELSE 'FALLIDA' END`.

**019-5 `sp_SLS_WA_Orden_Contexto`**:
- Conjunto 6 (pasos): se añaden `INTENTOS` y `ERROR_UTC` al final de la lista de columnas.
- Conjunto 8 (otras órdenes del mismo celular): se reescribe y mantiene su posición y sus columnas actuales, más `CREADA_UTC` y `FACTURA_EMPRESA` al final:

```sql
-- 8) otras ordenes activas del mismo celular: por el celular de la factura (normalizado) o por la conversacion
SELECT O2.CODIGO_ID, O2.ESTADO_ORDEN, O2.PLANTILLAS_USADAS, O2.ULTIMA_PLANTILLA_UTC, O2.PLAZO_VENCE_UTC, O2.RUTA_OFRECIDA,
       C2.ULTIMO_ENTRANTE_UTC, C2.UBICACION_UTC, O2.CREADA_UTC, E2.EMPRESA AS FACTURA_EMPRESA
  FROM dbo.SLS_WA_ORDEN O2
  LEFT JOIN dbo.FACTURA_DELIVERY F2 ON F2.CODIGO_ID = O2.CODIGO_ID
  LEFT JOIN dbo.EMPRESAS E2 ON E2.CODIGO_ID = F2.EMPRESA_ID
  LEFT JOIN dbo.SLS_WA_CONVERSACION C2 ON C2.CODIGO_ID = O2.CODIGO_ID
 WHERE @TelefonoE164 IS NOT NULL AND O2.CODIGO_ID <> @CodigoId
   AND O2.ESTADO_ORDEN NOT IN ('ENTREGADA', 'CANCELADA', 'SIN_COORDINACION')
   AND (C2.TELEFONO_E164 = @TelefonoE164 OR dbo.fn_SLS_WA_TelefonoE164(F2.CELULAR) = @TelefonoE164);
```

[Probable] El coste es bajo: se recorren solo las órdenes no finales (decenas o cientos) por `IX_SLS_WA_ORDEN_ESTADO`, con unión por PK. [Seguro] La función escalar con `WHILE` no se inserta en línea, pero se evalúa solo sobre esas filas. La agrupación usa como máximo 19 candidatos (tope de 20 en la reserva).

**019-6 `sp_SLS_WA_Alertas`**: rama nueva al final del `UNION ALL`:

```sql
SELECT 'ENVIO_FALLIDO', CONCAT(COUNT(DISTINCT O.CODIGO_ID), N' ordenes sin primer contacto por un envio fallido o incierto'), MIN(OP.ERROR_UTC)
  FROM dbo.SLS_WA_ORDEN O JOIN dbo.SLS_WA_ORDEN_PLANTILLA OP ON OP.CODIGO_ID = O.CODIGO_ID
 WHERE O.ESTADO_ORDEN IN ('NUEVA', 'PROGRAMADA') AND O.PLAZO_INICIO_UTC IS NULL AND OP.PASO = 'T1' AND OP.ESTADO IN ('FALLIDA', 'INCIERTA')
HAVING COUNT(*) > 0
```

(F5 muestra la alerta: texto en O9 de `ux-designer`. Mientras tanto, se muestra el `DETALLE`.)

**019-7 Sin cambios:** `Orden_Reclamar` (el paso de `ENVIANDO` a `INCIERTA` por lease vencido se queda), `Orden_Aplicar` (`@PlantillasDelta` ya admite valores negativos y se queda en 0–3), `Plantilla_Reanudar`.

### 4.3 Casos SQL (`mssql_database/tests/019_whatsapp_bot_procedimientos_casos.sql`, ASCII sin BOM, `BEGIN TRAN` / `ROLLBACK`)

| Caso | Escenario | Esperado |
|---|---|---|
| C17 | Reservar T1, `Resultado_Envio('FALLIDA_REINTENTABLE', 131000)` y reservar de nuevo el mismo día | 2.ª reserva `RESERVADO = 1`, `INTENTOS = 2`; el celular-día se liberó y se volvió a crear |
| C18 | `Resultado_Envio('FALLIDA', 131051)` y reservar de nuevo | `PASO_NO_DISPONIBLE` |
| C19 | `Resultado_Envio('FALLIDA_REINTENTABLE', 132001, @LiberarCelularDia = 0)` | El SP fuerza la liberación: 0 filas en `SLS_WA_CELULAR_DIA` del grupo |
| C20 | `Liberar_Reserva` sobre un paso `ENVIANDO` | `FALLIDA_REINTENTABLE`, `INTENTOS` vuelve a 0, celular-día borrado; un 2.º `Liberar_Reserva` no afecta a ninguna fila |
| C21 | `Liberar_Reserva` con un celular-día ya ligado a `MENSAJE_ID` | El celular-día **no** se borra |
| C22 | `Mensaje_Estado_Aplicar('failed', 131026)` sobre un paso `ENVIADA` | `FALLIDA_REINTENTABLE`; la reserva lo admite de nuevo |
| C23 | `Mensaje_Estado_Aplicar('failed', 131000)` sobre un paso `ENVIADA` | `FALLIDA` |
| C24 | Grupo de 2 ids con uno en `FALLIDA` | `PASO_NO_DISPONIBLE`, sin escrituras |
| C25 | `Orden_Contexto` conjunto 8: 2 órdenes `NUEVA` sin conversación, con celulares `809-555-0101` y `(809) 5550101` | Cada una ve a la otra (comprobación a mano del conjunto 8, como en C16) |
| C26 | `Alertas` con un T1 `FALLIDA` en una orden `NUEVA` | Fila `ENVIO_FALLIDO` con 1 orden |

Se ajustan las pruebas de `BotMigracion019Tests`:
- la línea 122 debe buscar `'FALLIDA_REINTENTABLE'` e `INTENTOS + 1` en lugar de `ERROR_CODIGO = 131026`;
- la línea 169 pasa a `Enumerable.Range(1, 26)` (con §BSUID, `Enumerable.Range(1, 34)`);
- se añade el SP 44 a la lista (con §BSUID, 46);
- prueba nueva: `Liberar_Reserva` solo borra el celular-día con `MENSAJE_ID IS NULL`.

### 4.4 C# de B9 (`ProcesadorOrden`, `ConstructorPlan`, adaptadores)

| # | Archivo | Cambio |
|---|---|---|
| C1 | `ConstructorPlan` | `PasoConsumido(pasos, paso)` = estado ∈ {`ENVIANDO`, `ENVIADA`, `ENTREGADA`, `FALLIDA`, `INCIERTA`}; `OrdenPlan.T1Enviada/T2Enviada/T3Enviada` lo usan. `PasoEnviado`, `PasosEnviados` y `T1oT2Entregada` no cambian |
| C2 | `ProcesadorOrden.PasoRecoordinacion` | Usa `PasoConsumido` en lugar de `PasoEnviado` |
| C3 | `ProcesadorOrden.ProcesarAsync` | Antes de `PlanificarAsync`: si la orden está `NUEVA`/`PROGRAMADA` sin plazo y T1 está en `FALLIDA`/`INCIERTA`, no se envía, `ProximaUtc = null` y no hay evento nuevo (lo cubre la alerta `ENVIO_FALLIDO`) |
| C4 | `ProcesadorOrden.RegistrarFalloPlantillaAsync` | `TEMPORAL`: `INTENTOS < 2` → `FALLIDA_REINTENTABLE` y `+REINTENTO_MIN`; `INTENTOS = 2` → `FALLIDA_REINTENTABLE`, E38 `REINTENTO_SIGUIENTE_APERTURA` y `SiguienteApertura`; `INTENTOS ≥ 3` → `FALLIDA` y E06. `PLANTILLA_INVALIDA`: `FALLIDA_REINTENTABLE`, pausa, E06 y `+DATOS_REVISION_MIN`. `NO_ENTREGABLE` (131026): `FALLIDA_REINTENTABLE`, `SIN_WHATSAPP` (como ahora), `ProximaUtc = null`. Resto: `FALLIDA` y próxima revisión según §3.2. E06 lleva `reintentoA` (UTC) cuando hay reintento |
| C5 | `ProcesadorOrden.EnviarPlantillaAsync` | (a) Espera de agrupación de 60 s para T1 (§3.5.2). (b) 2.ª comprobación del margen con `RelojUtc()` justo antes del HTTP y `Liberar_Reserva('MARGEN')` si falla. (c) `LiberarAsync` llama a `Liberar_Reserva` (ya no a `ResultadoEnvio('FALLIDA')`). (d) Punto de enganche de `CoordinadorGrupoCelular` (B11) |
| C6 | `OpcionesProcesadorOrden` | `ReintentosTemporales = 0` por defecto; nueva `Func<DateTime> RelojUtc`; nueva `AgrupacionEsperaSeg = 60` |
| C7 | `IRepositorioOrden` / `RepositorioBot` / `CD_WhatsAppBot` | `BotReserva.Intentos`; `LiberarReservaAsync(Guid grupoId, string paso, string motivo) : Task<IList<BotOrdenVersion>>`; `BotOrdenPaso.Intentos` y `ErrorUtc`; `BotOrdenOtra.CreadaUtc` y `FacturaEmpresa`; constante `EstadosPaso.FallidaReintentable` |
| C8 | Aplicación de `statuses.failed` (B10/B12) | Con 131026 → `Orden_Aplicar(@PlantillasDelta = -1)` para la orden del paso. Con `PLANTILLA_INVALIDA` → `Plantilla_Error_Pausar` (como §8.4) |
| C9 | Decisiones 39, 40 y 41 | Quedan **sustituidas** por este anexo; el coordinador anota "sustituida por el Anexo B9" en la nota de decisiones |

**Pruebas Q1 (C#, sin red ni base):**
1. `TEMPORAL` en el intento 1 → `FALLIDA_REINTENTABLE`, próxima revisión = `ahora + 5 min`, E06 con `reintentoA`.
2. Pasada siguiente con éxito → `ENVIADA`, `PLANTILLAS_USADAS = 1` y comienza el plazo.
3. `TEMPORAL` en los intentos 1 y 2 → siguiente apertura con E38; en el 3 → `FALLIDA`.
4. Reintento a los 5 min cuando ya pasó `salida − margen` → T1 `PROGRAMADA` (E40), sin HTTP.
5. 132001 → `FALLIDA_REINTENTABLE` y `PAUSA_ERROR`; con la plantilla en pausa, 0 reservas y E38 una sola vez por día; tras reanudar, se envía en la siguiente revisión.
6. Error definitivo en T1 y después una señal del trigger → **no** se vuelve a pedir el paso, `ProximaUtc = null` (regresión del bucle).
7. Error definitivo en T2 → al día siguiente se aplica la regla de T3, sin reintentar T2.
8. 2.ª comprobación del margen: con el reloj inyectado 30 s después de la 1.ª y cruzando `salida − margen` → `Liberar_Reserva` y 0 llamadas HTTP.
9. Reverificación con baja → `Liberar_Reserva`; el paso queda `FALLIDA_REINTENTABLE` con `INTENTOS = 0`.
10. `ReintentosTemporales = 0` → 1 sola llamada HTTP por pasada.
11. Máscara de B7: un aviso en la ruta 3 un día nuevo con la máscara anterior en 0b0011 → se escribe 0b0100.
12. `statuses.failed` 131026 → `PlantillasDelta = -1` y T1 se puede reservar tras "Completar datos".

---

## 5. Tareas de B11 (`BotDespachador` + agrupación)

| # | Tarea | Detalle |
|---|---|---|
| B11-1 | `BotDespachador` según §8.1 | `RegisterObject`, tick de 30 s con `QueueBackgroundWorkItem`, `sp_getapplock('SLS_WA_WORKER')` con conexión dedicada, guarda de `DB_NAME()`, orden del tick (bandeja → órdenes → encuestas → alertas → avisos `ESTADO_RUTA` → purga), `Despertar()` (sustituye el gancho vacío de la decisión 10) |
| B11-2 | Proceso del lote **en serie** | `Orden_Reclamar(@Lote = 20)` → `ProcesadorOrden.ProcesarAsync` uno a uno, por `PROXIMA_REVISION_UTC`. Prohibido `Parallel.ForEach`/`Task.WhenAll` sobre órdenes: dejaría dos líderes para el mismo celular |
| B11-3 | `CoordinadorGrupoCelular` (nuevo, `CapaNegocio/WhatsAppBot/`) | `Task<GrupoEnvio> FormarAsync(Pasada lider, string pasoLider, RutaCalendario ruta)`. Lee los candidatos del conjunto 8, los evalúa con `EvaluarCandidato(ctx)` **puro** (reutiliza `ReglasCierreOrden`, `ReaccionesFactura`, `DatosRequeridos` y `PlanificadorOrden` sin escribir) y aplica `AgrupadorCelular.Agrupar`. Tope de 19 candidatos |
| B11-4 | Integración en `EnviarPlantillaAsync` | Pasos 3.1–3.7 de §3.5: reserva del grupo, reintento solo con el líder, variables del grupo (`CompanyName`, `VenceMasTemprano`), `Mensaje_Registrar` con todos los `CodigoIds`, un `Orden_Aplicar` por orden incluida y E38 `AGRUPADA` para las excluidas |
| B11-5 | Espera de agrupación | `AgrupacionEsperaSeg = 60` solo para T1 de órdenes `NUEVA` (C5a de §4.4) |
| B11-6 | Publicación a "Listas por ruta" | Un aviso por orden del grupo que cambie algo visible (mejor esfuerzo, §8.1) |
| B11-7 | Alertas | Llamar a `sp_SLS_WA_Alertas` en el paso 4 del tick (incluye `ENVIO_FALLIDO`) |

**Pruebas de B11 (Q1/Q4):**
1. 2 órdenes `NUEVA` del mismo celular, 2 comercios, creadas con 10 s de diferencia → 1 llamada HTTP, `company_name` = "Tienda X y Tienda Y", 2 filas en `SLS_WA_MENSAJE_FACTURA`, las 2 en `CONTACTANDO` con plazo y E04 con `grupo[]` de 2.
2. Orden A con T1 pendiente y B con T2 debida hoy → T1 solo a A; B con E38 `AGRUPADA` y siguiente apertura.
3. Líder con T2 y candidato con T1 → se envía T1 al candidato; el líder queda excluido con E38.
4. 3 o más comercios → "{n} comercios"; nombre de más de 60 caracteres → regla de `VariablesPlantilla.EmpresaOGrupo`.
5. Candidato con una reacción pendiente (factura ASIGNADA) → excluido sin evento; su pasada lo pasa a `EN_RUTA`.
6. Reserva del grupo con `PASO_NO_DISPONIBLE` → reintento solo con el líder → 1 envío.
7. T3 de grupo → `deadline_*` = el vencimiento más temprano.
8. Orden creada 30 s antes → no envía; se revisa en `CREADA_UTC + 60 s`.
9. Pin recibido en respuesta al mensaje del grupo → las 2 órdenes pasan a `LISTA_PARA_RUTA` (depende de B10).
10. Conflicto de `VERSION` en el `Orden_Aplicar` de la 2.ª orden → la pasada siguiente reconcilia sin reenviar (decisión 42).
11. Lote de 20 órdenes con 2 del mismo celular procesado en serie → 1 solo mensaje a ese celular.

---

## 6. Alternativas descartadas

| Tema | Elegida | Descartada (motivo) |
|---|---|---|
| Reapertura del paso | Estado `FALLIDA_REINTENTABLE` + `INTENTOS` | Borrar la fila del paso al fallar: se pierde la traza del error y el número de intentos. Seguir con la regla de 131026 por código: no cubre 132xxx ni los temporales |
| Reintento temporal | 5 min → siguiente apertura → cierre (3 intentos) | 5 s en la pasada (dev): no cumple §8.4, no sirve para 429 y bloquea el tick. Cerrar tras el 2.º intento: una caída corta de Meta dejaría órdenes paradas sin acción manual |
| Reanudar tras 132001 | Revisión cada `DATOS_REVISION_MIN` (§8.2 #5) | Que `Plantilla_Reanudar` despierte las órdenes: más SQL en un SP de administración y otra regla que mantener; la espera máxima de 10 min es aceptable |
| Margen | Antes de reservar + antes del HTTP con el reloj real | Solo antes de reservar: depende de que la pasada dure menos de 20 s. Solo después de reservar: hace falta liberar en todos los casos |
| Teléfono de los candidatos | `fn_SLS_WA_TelefonoE164(F.CELULAR)` en el conjunto 8 | Columna `TELEFONO_E164` en la orden rellenada por el worker: las órdenes aún no procesadas no se encuentran. Normalizar en el trigger: lógica de negocio en el trigger |
| Quién agrupa | La orden que llega primero al envío, en serie | Agrupar el lote reclamado en B11: un hermano fuera del lote (otra `PROXIMA_REVISION_UTC`) queda fuera |
| Migración nueva | Editar 018/019 en su sitio | 020: no hay ninguna razón, porque ninguna base las tiene aplicadas |

## 7. Riesgos y consecuencias

- [Seguro] **Positivo:** se cumple el §8.4 (reintento a los 5 min) y el §8.2 #5 (reanudar tras pausa); desaparece el bucle de revisión cada 5 min; HU-19 envía 1 mensaje por celular y día con todas las facturas.
- [Probable] **Negativo:** la espera de 60 s retrasa T1 un minuto. Cerca de `salida − margen`, eso puede cambiar la ruta ofrecida (por ejemplo, 11:24 → R2). Se acepta: la regla del margen sigue cumpliéndose.
- [Probable] Cada orden con la plantilla en pausa se revisa cada 10 min. Es una lectura de contexto por orden, sin escrituras salvo el E38 diario.
- [Especulando] Un comercio con muchas facturas del mismo celular en un día (más de 20) superaría el tope de la reserva. Las que sobran pasan al día siguiente con E38 `AGRUPADA`.
- Al entrar en `development`, la 018/019 cambian su hash en `Migraciones_Historial` (decisión 31). No afecta, porque no están aplicadas.

## 8. Decisión del dueño (1) — **RESUELTA**

| # | Decisión | Resultado |
|---|---|---|
| **D-B9-1** | Enviar y responder solo por BSUID, sin teléfono | **Decidida el 08/12/2026** (dueño: "Inclúyelo ahora y guardar la relación de teléfono que tenemos y el código interno de Meta"). Entra en v2.5.0. Diseño en **§BSUID** |

Todo lo demás (puntos 1–5) es técnico y queda decidido en este anexo. Para el coordinador: este anexo **no** cambia ningún texto aprobado del ADR. Detalla §8.4, §8.2 #5, §5.3 y §7.3 dentro de lo que ya dicen. §BSUID detalla §9.5–§9.7, §10.1, §10.3 ("destino `to` o `recipient`"), §12 y §13.9 del ADR.

---

## §BSUID. Relación teléfono ↔ BSUID y envío por `recipient` (D-B9-1)

> **Diagnóstico:** la 018/019 ya tienen columnas `BSUID` en la bandeja, la conversación, las bajas y los mensajes, pero **no hay ninguna relación persistente entre el celular y el BSUID** que sobreviva a una factura, la columna mide `VARCHAR(100)` (Meta admite hasta ~131 caracteres) y `EnviadorLibreWhatsApp` descarta cualquier envío sin teléfono (AdaptadoresBot.cs:217–218). La solución mínima es **una tabla nueva `SLS_WA_CONTACTO_META`** en la 018, **2 SP nuevos** y **4 SP ajustados** en la 019, aprender la relación desde los **`statuses`** (llegan tras cada T1 enviada al celular) y desde los **entrantes**, y un tipo puro **`DestinoWhatsApp`** que elige `to` (teléfono, preferido) o `recipient` (BSUID, solo si no hay teléfono). Sin 020.

### B.0 Hechos de Meta (verificados el 08/12/2026)

| # | Hecho | Certeza | Fuente |
|---|---|---|---|
| M1 | El BSUID identifica a un usuario **dentro de un portafolio de negocio** (otro negocio ve otro BSUID). En los webhooks llega como `contacts[].user_id`, `messages[].from_user_id` y `statuses[].recipient_user_id` | [Seguro] | [Business-scoped user IDs](https://developers.facebook.com/documentation/business-messaging/whatsapp/business-scoped-user-ids/) |
| M2 | Si el teléfono no viene, **falta `wa_id`** (y `from` / `recipient_id`) y solo queda el BSUID en `user_id` | [Seguro] | Ídem M1 |
| M3 | Envío: se sustituye `to` por **`recipient`** con el BSUID. Se admite teléfono, BSUID o ambos. Sin `to` ni `recipient` → error **100** | [Seguro] | [Service messages](https://developers.facebook.com/documentation/business-messaging/whatsapp/messages/send-messages) · [Get started](https://developers.facebook.com/documentation/business-messaging/whatsapp/get-started) |
| M4 | Plantillas: se pueden enviar por BSUID **salvo las de autenticación** (error **131062**; también plantillas con `bid_spec`). Las del bot son UTILITY → admitidas | [Seguro] | [Service messages](https://developers.facebook.com/documentation/business-messaging/whatsapp/messages/send-messages) · [Send marketing messages](https://developers.facebook.com/documentation/business-messaging/whatsapp/marketing-messages/send-marketing-messages.md) |
| M5 | Meta **recomienda enviar al teléfono cuando se tiene**, para seguir recibiendo el teléfono en los webhooks | [Seguro] | Ídem M4 (marketing) |
| M6 | El teléfono solo se omite para usuarios que **adoptaron nombre de usuario**, y sigue llegando si el negocio le escribió o llamó a ese número en los **últimos 30 días** o si está en su libreta de contactos | [Probable] (Meta lo dice para llamadas; el criterio de 30 días viene de guías de terceros) | [User-initiated calls](https://developers.facebook.com/documentation/business-messaging/whatsapp/calling/user-initiated-calls.md) · [dualhook](https://dualhook.com/docs/contacts-bsuid-webhooks) · [Alibaba Cloud](https://www.alibabacloud.com/help/en/chatapp/use-cases/whatsapp-bsuid-integration-guide-tutorial) |
| M7 | Formato: `CC.` + hasta 128 alfanuméricos (ej. `US.13491208655302741918`); el BSUID padre (`parent_user_id`) lleva `CC.ENT.` y solo llega si se activa | [Probable] | [Meta changelog](https://developers.facebook.com/documentation/business-messaging/whatsapp/changelog) · [CM.com](https://developers.cm.com/messaging/docs/whatsapp-business-scoped-user-ids) |
| M8 | **El BSUID cambia si el usuario cambia de número.** Meta avisa con un mensaje de sistema `system.type = user_changed_user_id` en el campo `messages`, con el BSUID anterior y el nuevo, **sin teléfono**. `user_id_update` **no** es un campo suscribible | [Seguro] tipo y campo · [Probable] nombres exactos de las propiedades (`user_id`, `previous_user_id`) | [System messages webhook](https://developers.secure.facebook.com/documentation/business-messaging/whatsapp/webhooks/reference/messages/system) · [Changelog](https://developers.facebook.com/documentation/business-messaging/whatsapp/changelog) |
| M9 | Calendario: el BSUID llega en los webhooks desde ~abril de 2026; el envío por BSUID, desde ~mayo–julio de 2026; la omisión del teléfono, por oleadas desde ~julio de 2026. Las fuentes no coinciden | [Especulando] | [Medium](https://medium.com/@matthias_20536/meta-bsuid-is-live-in-whatsapp-cloud-api-what-to-change-in-your-webhooks-and-crm-9b6dc69058dd) · [useinvent](https://www.useinvent.com/blog/whatsapp-usernames-explained-what-businesses-need-to-know) · [gallabox](https://gallabox.com/blog/whatsapp-bsuid-business-guide-prepare-before-may-2026) |

**Consecuencia para SLS** [Probable]: el bot **siempre escribe primero al celular de la factura** (T1). Por M6, durante los 30 días siguientes el teléfono seguirá llegando en las respuestas. El entrante solo con BSUID será raro: respuestas tardías (encuesta o menú pasados 30 días) o un cliente que escribe por su cuenta con nombre de usuario. Aun así, el `statuses` de cada T1 trae `recipient_id` + `recipient_user_id`, así que **la relación se aprende antes de que el cliente conteste**.

### B.1 Tabla de relación (018, nueva)

[Seguro] Ninguna tabla existente sirve: `SLS_WA_CONVERSACION` es **1 fila por factura** (se crea tras el primer contacto y no enlaza órdenes futuras), `SLS_WA_BAJA` solo guarda bajas y `SLS_WA_ENTRANTE` se purga a los 8 días. Por eso se crea una tabla nueva en la **018** (editada en su sitio) y las columnas `BSUID` existentes se mantienen como copia por factura/mensaje.

```sql
-- Contrato (ilustrativo, 018): relacion entre el celular E.164 y el BSUID de Meta
CREATE TABLE dbo.SLS_WA_CONTACTO_META (
    ID               BIGINT IDENTITY(1,1) NOT NULL CONSTRAINT PK_SLS_WA_CONTACTO_META PRIMARY KEY,
    BSUID            VARCHAR(150) NOT NULL,          -- CC. + hasta 128 (M7), con holgura
    TELEFONO_E164    VARCHAR(20)  NULL,              -- NULL si Meta aun no lo ha enviado nunca con el BSUID
    WA_ID            VARCHAR(20)  NULL,              -- wa_id / recipient_id tal cual (solo digitos)
    ORIGEN           VARCHAR(12)  NOT NULL,          -- ENTRANTE | ESTADO | CAMBIO_ID
    VIGENTE          BIT          NOT NULL CONSTRAINT DF_SLS_WA_CONTACTO_META_VIG DEFAULT (1),
    REEMPLAZADO_POR  VARCHAR(150) NULL,              -- BSUID nuevo tras user_changed_user_id
    PRIMERA_VEZ_UTC  DATETIME2(3) NOT NULL CONSTRAINT DF_SLS_WA_CONTACTO_META_PRI DEFAULT (SYSUTCDATETIME()),
    ULTIMA_VEZ_UTC   DATETIME2(3) NOT NULL CONSTRAINT DF_SLS_WA_CONTACTO_META_ULT DEFAULT (SYSUTCDATETIME()),
    CONSTRAINT UQ_SLS_WA_CONTACTO_META_BSUID UNIQUE (BSUID)
);
CREATE INDEX IX_SLS_WA_CONTACTO_META_TELEFONO ON dbo.SLS_WA_CONTACTO_META (TELEFONO_E164, VIGENTE, ULTIMA_VEZ_UTC) INCLUDE (BSUID);
CREATE INDEX IX_SLS_WA_CONTACTO_META_ULTIMA ON dbo.SLS_WA_CONTACTO_META (ULTIMA_VEZ_UTC);
```

**Reglas de unicidad y cambios:**
- **1 fila por BSUID** (`UNIQUE`, sin filtro: `BSUID` es `NOT NULL`). [Probable] Un BSUID corresponde a un solo número, porque Meta lo regenera si cambia el número (M8).
- **Un teléfono puede tener varios BSUID en el tiempo** (el cliente cambió de número y otra persona heredó el suyo, o un cambio de BSUID). Solo uno es `VIGENTE = 1` por teléfono: **el último visto con ese teléfono**. Al registrar (BSUID B, teléfono P), las otras filas con `TELEFONO_E164 = P` pasan a `VIGENTE = 0`.
- **BSUID que llega con otro teléfono** distinto del guardado (no debería ocurrir): se actualiza el teléfono, se aplica la regla anterior y se emite `Trace` WARN **sin datos** (`"CONTACTO_META: cambio de telefono de un BSUID"`).
- **`user_changed_user_id`** (M8): la fila anterior pasa a `VIGENTE = 0` y `REEMPLAZADO_POR = nuevo`; se inserta o actualiza la fila nueva **copiando el teléfono de la anterior**, con `ORIGEN = 'CAMBIO_ID'`. Se propaga a `SLS_WA_CONVERSACION.BSUID` y a `SLS_WA_BAJA` (B.3).
- La tabla solo la escriben SP del bot (no el trigger): se podrían usar índices filtrados, pero no hacen falta.

**Otros cambios de la 018:**

| # | Objeto | Cambio |
|---|---|---|
| 018-B1 | `SLS_WA_CONTACTO_META` | Crear (contrato de arriba). Añadir al `down` (`DROP TABLE IF EXISTS`, antes de las demás tablas del bot) |
| 018-B2 | `SLS_WA_ENTRANTE.BSUID`, `SLS_WA_BAJA.BSUID`, `SLS_WA_CONVERSACION.BSUID`, `SLS_WhatsApp_Mensajes.Bsuid` | `VARCHAR(100)` → **`VARCHAR(150)`** (M7). Los índices `UX_SLS_WA_BAJA_BSUID` e `IX_SLS_WA_CONVERSACION_BSUID` no cambian (se crean en el mismo `CREATE TABLE`) |
| 018-B3 | `BotMigracion018Tests` | Tabla nueva, `UQ` por BSUID, los 2 índices y las 4 columnas de 150 |

### B.2 Webhook y bandeja (B10/B12)

```mermaid
sequenceDiagram
    autonumber
    participant META as Meta
    participant WH as WhatsAppWebhookController
    participant DB as SP del bot
    participant W as ProcesadorEntrada
    META->>WH: statuses[] (recipient_id + recipient_user_id)
    WH->>DB: sp_SLS_WA_Contacto_Registrar(BSUID, tel, ESTADO) inline e idempotente
    META->>WH: messages[] + contacts[] (wa_id? + user_id)
    WH->>DB: sp_SLS_WA_Entrante_Registrar(wamid, remitente = from o contacts.wa_id, bsuid = from_user_id o contacts.user_id)
    W->>DB: sp_SLS_WA_Contacto_Registrar(BSUID, tel?, ENTRANTE) → TELEFONO_E164 vigente
    W->>DB: sp_SLS_WA_Factura_Resolver(context.id, BSUID, tel o tel de la relación)
    alt system.type = user_changed_user_id
        W->>DB: sp_SLS_WA_Contacto_Cambiar_Id(anterior, nuevo) y PROCESADO sin decisión
    end
```

**Qué se guarda y cuándo:**
1. **`statuses`** (inline en el webhook, ya es idempotente por `wamid` + estado): si trae `recipient_user_id`, `Contacto_Registrar(bsuid, TelefonoE164.Normalizar(recipient_id), recipient_id, 'ESTADO')`. Con `recipient_id` ausente se registra solo el BSUID (o se actualiza `ULTIMA_VEZ_UTC`). Es la fuente principal: cada T1/T2/T3 al celular deja la relación hecha.
2. **`messages`** (en el worker, no inline, para que el webhook siga siendo rápido): `Entrante_Registrar` recibe `Remitente = from ?? contacts[i].wa_id` y `Bsuid = from_user_id ?? contacts[i].user_id` (el `contacts[i]` cuyo `wa_id` o `user_id` coincide con el mensaje). En `ProcesadorEntrada`, **antes** de resolver, si hay BSUID: `Contacto_Registrar(bsuid, telefono, waId, 'ENTRANTE')`, que devuelve el `TELEFONO_E164` vigente del BSUID.
3. **`system` con `user_changed_user_id`:** `Contacto_Cambiar_Id(anterior, nuevo)`; la bandeja lo marca `PROCESADO` sin pasar por `MaquinaBot` (sin respuesta y sin evento de orden).
4. `parent_user_id` y `username` **no se guardan** (no se usan; minimización de datos).

**Cómo se asocia un mensaje que llega solo con BSUID** (§10.1 del ADR, ampliado):
`context.id` → BSUID en `SLS_WA_CONVERSACION` → **teléfono** = `from`/`wa_id` o, si falta, **`SLS_WA_CONTACTO_META.TELEFONO_E164` del BSUID** → órdenes activas del teléfono. `Factura_Resolver` devuelve el teléfono que usó (`TELEFONO_E164`), y `ProcesadorEntrada` lo usa para la anotación, las bajas y la respuesta.
- Si se resuelve la factura (casi siempre por `context.id`) pero no hay teléfono en ninguna parte: se **abre o actualiza la conversación por BSUID** (`Factura_Anotar` con `@Bsuid` y `@TelefonoE164 = NULL`), y la respuesta sale por `recipient` (B.3).
- Si no se resuelve ninguna factura: prioridad 0 del §10.3 (WARN sin datos, sin respuesta), como hoy. No se crea conversación sin factura.

### B.3 Envío (B8/B9/B11)

**Regla de destino** (`DestinoWhatsApp.Elegir(telefonoE164, bsuid)`, pura):

| Caso | Destino | Campo JSON |
|---|---|---|
| Teléfono E.164 válido | Teléfono | `to` (solo dígitos, como hoy) |
| Sin teléfono y BSUID válido (`^[A-Z]{2}\.[A-Za-z0-9]{1,128}$`) | BSUID | `recipient` (sin `to`) |
| Ninguno | — | Sin HTTP; `ResultadoEnvioLibre { Exito = false }` y E06 con `error = "SIN_DESTINO"` |

- **Nunca se envían `to` y `recipient` a la vez.** [Probable] Meta lo admite (M3), pero un BSUID viejo con un teléfono nuevo podría dar un error sin necesidad. M5 recomienda el teléfono.
- **T1–T3 y `nps_post_delivery`: siempre por teléfono** (el celular de la factura; `DatosRequeridos` no cambia). El BSUID solo se usa en las **respuestas libres** (B1–B13, M9–M13) a un entrante sin teléfono. [Seguro] Si algún día se mandara una plantilla por BSUID, las del bot son UTILITY y no les afecta el 131062 (M4); hoy no hay ese camino.
- El BSUID nunca se envía como `parent_user_id`/padre.

**Cambios de código:**

| # | Archivo | Cambio |
|---|---|---|
| E1 | `CapaEntidad/WhatsApp_DTOs.cs` (salida) | En las 4 peticiones (`Template`, `Text`, `LocationRequest`, `Buttons`): `[JsonProperty("to", NullValueHandling = Ignore)] To` y nueva `[JsonProperty("recipient", NullValueHandling = Ignore)] Recipient` |
| E2 | `CapaEntidad/WhatsApp_DTOs.cs` (entrada) | `MetaContact.UserId` (`user_id`); `MetaStatus.RecipientUserId` (`recipient_user_id`); `MetaMessage.System` (`system`: `Type`, `UserId`, `PreviousUserId` [Probable: nombres a confirmar en Q2 con un payload real]) |
| E3 | `CapaNegocio/WhatsAppBot/DestinoWhatsApp.cs` (nueva, pura) | `sealed class DestinoWhatsApp { string Telefono; string Bsuid; bool EsBsuid; static DestinoWhatsApp Elegir(string telefonoE164, string bsuid); string Enmascarado() }` |
| E4 | `CapaNegocio/WhatsAppBot/Bsuid.cs` (nueva, pura) | `static bool EsValido(string)`; `static string Enmascarar(string)` → `"US.***"` (solo el prefijo de país) |
| E5 | `ConstructorMensajesBot` (`SolicitudPlantilla.cs`) | `Plantilla`, `SolicitudUbicacion`, `Botones` y uno nuevo `Texto` reciben `DestinoWhatsApp`; `ValidarDestino` rellena `To` **o** `Recipient` |
| E6 | `WhatsAppClientService` | Sobrecargas `EnviarSolicitudUbicacionAsync/EnviarBotonesAsync/EnviarTextoDirectoAsync(DestinoWhatsApp, ...)`; las de `string celular` delegan con `DestinoWhatsApp.Elegir(celular, null)` (compatibilidad). `EnviarHttpAsync` recibe `destino.Enmascarado()` para el log. `IntentarGuardarMensajeOutboundAsync`: `DestinatarioTelefono = destino.Telefono` (NULL si es BSUID) |
| E7 | `EnviadorLibreWhatsApp.EnviarAsync` | Quitar la salida temprana sin teléfono (AdaptadoresBot.cs:217–218) y usar `DestinoWhatsApp.Elegir(telefonoE164, bsuid)` |
| E8 | `ProcesadorEntrada.ProcesarAsync` | (a) `Contacto_Registrar` antes de resolver; `telefono = TelefonoDe(msg) ?? contacto.TelefonoE164 ?? resueltas.TelefonoE164`. (b) Rama `system/user_changed_user_id` → `CambiarIdContactoAsync` y salida sin decisión. (c) `RegistrarMensaje` INBOUND con `Remitente = telefono` (no `msg.From` crudo). (d) `UltimoPinCelularAsync` solo con teléfono, como hoy |
| E9 | `IRepositorioEntrada` / `RepositorioBot` / `CD_WhatsAppBot` / `LlamadasBot` | `Task<BotContactoMeta> RegistrarContactoAsync(string bsuid, string telefonoE164, string waId, string origen)`; `Task CambiarIdContactoAsync(string bsuidAnterior, string bsuidNuevo)`; `BotFacturaResuelta.TelefonoE164`; `BotContactoMeta { Bsuid, TelefonoE164, Vigente }` en `CapaEntidad/WhatsAppBot_DTOs.cs` |
| E10 | `WhatsAppWebhookController` (B10/B12) | `Entrante_Registrar` con `Remitente`/`Bsuid` de E2 (`contacts`); en `statuses`, `Contacto_Registrar(..., 'ESTADO')` inline cuando hay `recipient_user_id` |
| E11 | `ProcesadorOrden` | **Sin cambio de destino** (plantillas por teléfono). `ResolverTelefono` sigue tomando `p.Bsuid` de la conversación, solo para bajas y el registro |

**Idempotencia y agrupación:**
- [Seguro] La idempotencia de entrada es por `wamid` en `SLS_WA_ENTRANTE` y la de los eventos, por `CLAVE_IDEMP` con `wamid`: **sin cambios**. `Contacto_Registrar` es un *upsert* (repetirlo solo mueve `ULTIMA_VEZ_UTC`); `Contacto_Cambiar_Id` es repetible.
- [Seguro] `SLS_WA_CELULAR_DIA`, la reserva y `AgrupadorCelular` siguen **por `TELEFONO_E164`**: solo las plantillas cuentan como "1 por celular y día" y siempre salen por teléfono. No se añade el BSUID a ninguna clave de agrupación.
- Bajas: una baja que llega con BSUID y con teléfono resuelto por la relación se guarda con **los dos** (`Baja_Registrar` ya lo admite). Para cubrir una baja antigua guardada solo con BSUID, `Baja_Consultar` y el conjunto 5 de `Orden_Contexto` miran también los BSUID relacionados con el teléfono (B.5, 019-B4).

### B.4 Privacidad

- [Seguro] El BSUID es un **dato personal** (identifica a una persona ante el negocio). Mismo trato que el teléfono:
  - **Retención de 90 días** (`RETENCION_DIAS`): `sp_SLS_WA_Purga` **borra** las filas de `SLS_WA_CONTACTO_META` con `ULTIMA_VEZ_UTC < corte`; vacía `SLS_WhatsApp_Mensajes.Bsuid` junto con el cuerpo; y pone `SLS_WA_CONVERSACION.BSUID = NULL` en las órdenes cerradas, con la misma condición que las coordenadas. `SLS_WA_ENTRANTE` ya se borra a los 8 días.
  - **Excepción ya aprobada:** `SLS_WA_BAJA` no se purga (§9.7 del ADR): el BSUID de una baja se conserva para respetarla.
- **Nada en logs:** ni BSUID, ni teléfono, ni `wa_id` en `Trace`, en `ERROR_TEXTO` ni en `DATOS_JSON` de los eventos. Se usa `Bsuid.Enmascarar` (`"DO.***"`). El JSON completo del mensaje solo vive en `MENSAJE_JSON`/`PayloadJson`, que ya se purgan.
- La relación **no se muestra en ninguna pantalla** en v2.5.0 (sin contrato HTTP nuevo). Si un día se muestra, solo a usuarios internos.

### B.5 Cambios exactos en la 019 (editar en su sitio)

| # | SP | Cambio |
|---|---|---|
| 019-B1 | **NUEVO** `sp_SLS_WA_Contacto_Registrar` | Firma: `@Bsuid VARCHAR(150), @TelefonoE164 VARCHAR(20) = NULL, @WaId VARCHAR(20) = NULL, @Origen VARCHAR(12), @VistoUtc DATETIME2(3) = NULL`. Validación: `THROW 51204, N'VALIDACION:contacto'` si `@Bsuid` es NULL, no cumple `LIKE '[A-Z][A-Z].%'` o `@Origen NOT IN ('ENTRANTE','ESTADO')`. Patrón `@propia`/`SAVE TRAN` con `UPDLOCK, HOLDLOCK`: upsert por BSUID (`TELEFONO_E164 = ISNULL(@TelefonoE164, TELEFONO_E164)`, `WA_ID = ISNULL(...)`, `VIGENTE = 1`, `ULTIMA_VEZ_UTC = @VistoUtc o ahora`); si `@TelefonoE164` no es NULL: `UPDATE ... SET VIGENTE = 0 WHERE TELEFONO_E164 = @TelefonoE164 AND BSUID <> @Bsuid`. Salida: `BSUID, TELEFONO_E164, VIGENTE` |
| 019-B2 | **NUEVO** `sp_SLS_WA_Contacto_Cambiar_Id` | Firma: `@BsuidAnterior VARCHAR(150), @BsuidNuevo VARCHAR(150), @VistoUtc DATETIME2(3) = NULL`. Validación 51204 `VALIDACION:contacto` (nulos o iguales). Efecto en una transacción: anterior → `VIGENTE = 0, REEMPLAZADO_POR = @BsuidNuevo`; upsert del nuevo con el teléfono del anterior y `ORIGEN = 'CAMBIO_ID'`; `UPDATE SLS_WA_CONVERSACION SET BSUID = @BsuidNuevo WHERE BSUID = @BsuidAnterior`; `INSERT SLS_WA_BAJA (TELEFONO_E164, BSUID, ALCANCE, MOTIVO)` con `MOTIVO = 'CAMBIO_ID'` por cada baja del anterior que no exista ya para el nuevo. Repetible. Salida: `BSUID, TELEFONO_E164` |
| 019-B3 | `sp_SLS_WA_Factura_Resolver` | `@Bsuid VARCHAR(150)`. Paso nuevo **entre el BSUID y el teléfono**: `IF @TelefonoE164 IS NULL AND @Bsuid IS NOT NULL SELECT @TelefonoE164 = TELEFONO_E164 FROM dbo.SLS_WA_CONTACTO_META WHERE BSUID = @Bsuid`. Salida: se añade **`TELEFONO_E164`** (el usado) al final de las columnas actuales |
| 019-B4 | `sp_SLS_WA_Baja_Consultar` y conjunto 5 de `sp_SLS_WA_Orden_Contexto` | Además de lo actual: `OR BSUID IN (SELECT BSUID FROM dbo.SLS_WA_CONTACTO_META WHERE TELEFONO_E164 = @TelefonoE164)` y `OR TELEFONO_E164 = (SELECT TELEFONO_E164 FROM dbo.SLS_WA_CONTACTO_META WHERE BSUID = @Bsuid)` (sin cambio de columnas) |
| 019-B5 | `sp_SLS_WA_Purga` | `DELETE TOP (5000) FROM dbo.SLS_WA_CONTACTO_META WHERE ULTIMA_VEZ_UTC < @corte`; añadir `Bsuid = NULL` al `UPDATE` de `SLS_WhatsApp_Mensajes` (y `Bsuid IS NOT NULL` a su condición); añadir `BSUID = NULL` al `UPDATE` de coordenadas de la conversación (condición `UBICACION_LAT IS NOT NULL OR BSUID IS NOT NULL`). Salida: nueva columna **`CONTACTOS_BORRADOS`** al final |
| 019-B6 | Todos los `@Bsuid` | `VARCHAR(100)` → **`VARCHAR(150)`** en `Entrante_Registrar`, `Mensaje_Registrar`, `Factura_Anotar`, `Factura_Resolver`, `Baja_Registrar`, `Baja_Consultar`, `Preferencia_Marketing_Aplicar`, `Orden_Contexto` |
| 019-B7 | `down` | `DROP PROCEDURE IF EXISTS` de los 2 nuevos. `ProcedimientosBot019`: **44 → 46** |

**Casos SQL nuevos** (`019_whatsapp_bot_procedimientos_casos.sql`, ASCII sin BOM, `BEGIN TRAN`/`ROLLBACK`):

| Caso | Escenario | Esperado |
|---|---|---|
| C27 | `Contacto_Registrar('DO.111', '18095550101', 'ESTADO')` dos veces | 1 fila; `PRIMERA_VEZ_UTC` no cambia; `ULTIMA_VEZ_UTC` avanza |
| C28 | `Contacto_Registrar('DO.111', NULL, 'ENTRANTE')` tras C27 | Conserva el teléfono; salida con `TELEFONO_E164 = '18095550101'` |
| C29 | Mismo teléfono con `DO.222` | `DO.222` `VIGENTE = 1`; `DO.111` `VIGENTE = 0` |
| C30 | `Contacto_Cambiar_Id('DO.111', 'DO.333')` con una baja `TODO` de `DO.111` y una conversación con `DO.111` | `DO.333` con el teléfono de `DO.111`, `ORIGEN = 'CAMBIO_ID'`; baja copiada; conversación con `DO.333`; repetir no cambia nada |
| C31 | `Factura_Resolver(NULL, 'DO.111', NULL)` con la relación de C27, una orden activa con conversación por teléfono y sin BSUID en la conversación | Devuelve la orden con `ORIGEN = 'TELEFONO'` y `TELEFONO_E164 = '18095550101'` |
| C32 | `Baja_Consultar('18095550101', NULL)` con una baja guardada solo con `DO.111` relacionado | Devuelve `TODO` |
| C33 | `Contacto_Registrar` con `@Bsuid = 'xx'` u `@Origen = 'OTRO'` | Error 51204 |
| C34 | `Purga` con una fila de `ULTIMA_VEZ_UTC` de hace 91 días y otra de hace 10 | Borra 1; `CONTACTOS_BORRADOS = 1`; `Bsuid` vaciado en los mensajes viejos |

`BotMigracion019Tests`: `Enumerable.Range(1, 34)`; los 2 SP nuevos en la lista; comprobar que ningún `@Bsuid` queda en `VARCHAR(100)` (regex sobre el `up`).

### B.6 Pruebas C# (Q1, sin red ni base)

1. `DestinoWhatsApp.Elegir("18095550101", "DO.1")` → teléfono; JSON con `to` y **sin** `recipient`.
2. `Elegir(null, "DO.1")` → BSUID; JSON con `recipient` y **sin** `to` (las 4 peticiones: texto, botones, solicitud de ubicación, plantilla).
3. `Elegir(null, null)` y `Elegir(null, "invalido")` → null; `EnviadorLibreWhatsApp` devuelve `Exito = false` **sin** llamar al HTTP (doble de `WhatsAppClientService`).
4. `Bsuid.EsValido`: `DO.123`, `US.ENT.1` (false: el padre no se usa para enviar), 129 caracteres (false), `null` (false).
5. `Bsuid.Enmascarar("DO.13491208655302741918")` → `"DO.***"`; el log de `EnviarHttpAsync` con destino BSUID no contiene el BSUID (captura del `TraceListener`).
6. Deserialización: `contacts[].user_id`, `statuses[].recipient_user_id` y `system.type = user_changed_user_id` con sus BSUID (payload de ejemplo en `Tests/WhatsAppBot/Fixtures`).
7. `ProcesadorEntrada` con un entrante sin `from` ni `wa_id` y con `from_user_id`; la relación devuelve el teléfono → resuelve por teléfono, anota la conversación con teléfono y BSUID, y responde por **`to`**.
8. Mismo caso sin teléfono en la relación y con `context.id` válido → anota la conversación con BSUID y teléfono NULL y responde por **`recipient`**.
9. Mismo caso sin `context.id` y sin relación → 0 órdenes, WARN sin BSUID en el texto y sin HTTP.
10. `system/user_changed_user_id` → `CambiarIdContactoAsync` una vez, 0 decisiones, 0 envíos; reprocesar la bandeja no vuelve a llamar (idempotencia por `wamid`).
11. BAJA de un entrante solo con BSUID y teléfono resuelto por la relación → `RegistrarBajaAsync(telefono, bsuid, "TODO", ...)` con los dos.
12. `ProcesadorOrden`: T1 con `Conversacion.Bsuid` informado → la plantilla sale por **`to`** (regresión: nunca por BSUID).
13. `IntentarGuardarMensajeOutboundAsync` con destino BSUID → `DestinatarioTelefono = NULL` y `Bsuid` informado.

### B.7 Plan para `backend-dev` (orden)

1. **018:** B1–B3 (tabla, columnas de 150, pruebas de la 018).
2. **019:** B1–B7 + casos C27–C34 + ajustes de `BotMigracion019Tests`.
3. **Entidades y datos:** E1, E2, E9 (`LlamadasBot`, `CD_WhatsAppBot`, DTO `BotContactoMeta`).
4. **Negocio puro:** E3, E4, E5 + pruebas 1–6.
5. **Servicio y adaptador:** E6, E7 + pruebas 3, 5 y 13.
6. **Entrada (B10) y webhook (B12):** E8, E10 + pruebas 7–11.
7. **Regresión de órdenes:** prueba 12.
8. `qa-engineer`: Q2 con un payload real de `statuses` del número de pruebas para confirmar `recipient_user_id` y, si aparece, el de `user_changed_user_id`; README y novedades (la novedad visible es solo interna: "el bot reconoce a clientes que usan nombre de usuario en WhatsApp").

### B.8 Alternativas descartadas

| Tema | Elegida | Descartada (motivo) |
|---|---|---|
| Dónde guardar la relación | Tabla nueva `SLS_WA_CONTACTO_META` | Solo `SLS_WA_CONVERSACION.BSUID`: es por factura, no enlaza una orden nueva con un BSUID ya conocido y no recibe los `statuses` antes del primer entrante. Columna en `SLS_WA_ORDEN`: la escribe el trigger y es por factura |
| Clave | `UNIQUE (BSUID)` + `VIGENTE` por teléfono | `UNIQUE (TELEFONO_E164)`: rompe con números reasignados y con el cambio de BSUID. PK compuesta (teléfono, BSUID): permite el mismo BSUID con 2 teléfonos, que Meta no produce |
| Destino del envío | Teléfono si existe; `recipient` solo sin teléfono | Siempre BSUID: Meta recomienda el teléfono (M5) y el celular-día y la agrupación son por teléfono. Ambos campos: riesgo de error si el BSUID quedó viejo |
| Aprender la relación | `statuses` (inline) + entrantes (worker) | Solo entrantes: la relación faltaría justo cuando el primer entrante llega sin teléfono |
| `user_changed_user_id` | Mensaje de sistema en `messages` | Suscribirse a `user_id_update`: según el changelog de Meta no es un campo suscribible (M8) |

### B.9 Riesgos y consecuencias

- [Seguro] **Positivo:** el bot contesta a clientes con nombre de usuario aunque Meta oculte el teléfono; las bajas siguen vigentes aunque el cliente cambie de BSUID; ninguna regla de agrupación ni de tope cambia.
- [Probable] **Negativo:** 1 escritura más por cada `status` con `recipient_user_id` (unas 3 por mensaje). Es un *upsert* por clave única; el volumen del bot es bajo.
- [Probable] Los nombres exactos de las propiedades de `user_changed_user_id` pueden no coincidir con los del DTO; si no se deserializa, el mensaje queda como tipo desconocido (E13) y la relación se corrige con el siguiente `status`. Se confirma en Q2.
- [Especulando] El calendario de Meta para RD no está publicado (M9). El diseño no depende de una fecha: funciona igual con o sin teléfono.
- [Seguro] Al ampliar a `VARCHAR(150)` no se toca ninguna base aplicada (018/019 sin aplicar).

### B.10 Decisiones pendientes del dueño

Ninguna. D-B9-1 cubre el alcance. La regla "teléfono primero, BSUID solo sin teléfono" es técnica y sigue la recomendación de Meta (M5). Solo queda una verificación operativa en Q2 (payload real).

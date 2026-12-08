---
tipo: adr
proyecto: Smart Logic Solutions
feature: bot-whatsapp-coordinacion-entrega
fecha: 2026-12-08
estado: PROPUESTO (técnico; 1 confirmación del dueño en §8)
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
| 6 | Envío solo por BSUID | **Fuera del alcance de v2.5.0** (recomendación; lo confirma el dueño, §8) | — |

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

### 3.6 Punto 6: solo BSUID

- [Seguro] T1–T3 siempre salen hacia `FACTURA_DELIVERY.CELULAR`: `DatosRequeridos` exige un celular válido y sin él la orden queda en `DATOS_INCOMPLETOS`. El BSUID solo hace falta para contestar a un entrante sin `from`/`wa_id`.
- [Probable] Ese caso se resuelve hoy con el celular de la conversación o de la factura, que existe en todas las órdenes coordinables.
- [Especulando] Cuándo empezará Meta a quitar el teléfono de los entrantes de forma habitual (nombres de usuario) no está verificado para RD.
- **Recomendación:** dejarlo **fuera del alcance de v2.5.0**. Si un entrante llega sin teléfono y la conversación tampoco tiene uno, no se envía la respuesta y se registra E13 con la etiqueta `SIN_TELEFONO` (sin cambio de esquema: `SLS_WA_CONVERSACION.BSUID` ya existe). Se revisará cuando Meta documente el envío por BSUID para la Cloud API v27+. Se apunta en `Pendientes.md` del proyecto.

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
- la línea 169 pasa a `Enumerable.Range(1, 26)`;
- se añade el SP 44 a la lista;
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

## 8. Decisión del dueño (1)

| # | Decisión | Recomendación |
|---|---|---|
| **D-B9-1** | Enviar y responder solo por BSUID, sin teléfono | **Fuera del alcance de v2.5.0.** Un entrante sin teléfono y sin teléfono en la conversación no recibe respuesta (E13 `SIN_TELEFONO`). Se revisa cuando Meta documente el envío por BSUID. Se anota en `Pendientes.md` |

Todo lo demás (puntos 1–5) es técnico y queda decidido en este anexo. Para el coordinador: este anexo **no** cambia ningún texto aprobado del ADR. Detalla §8.4, §8.2 #5, §5.3 y §7.3 dentro de lo que ya dicen.

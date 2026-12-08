---
tipo: adr-anexo
proyecto: Smart Logic Solutions
adr: 005
fecha: 2026-12-08
estado: PROPUESTA (pendiente de decisión del dueño en D-O4-1 a D-O4-4)
tags: [Smart Logic Solutions, adr]
---

# ADR 005 - Anexo O4: resultados de producción

Proyecto: [[Proyectos/Smart Logic Solutions/Inicio]] · ADR: [[GeboArt.Dev/Proyectos/Smart Logic Solutions/ADR/ADR 005 - Bot WhatsApp coordinacion de entrega|ADR 005 - Bot WhatsApp coordinacion de entrega]] (rev. 8, APROBADO) · Consultas: §17.3 del ADR

> **Diagnóstico en una línea:** en producción la entrega no pasa por E. CLIENTE: los mensajeros no usan el celular y la oficina pasa la factura de ASIGNADA a RECIBIDA en la recepción (migración 008); con el diseño aprobado la encuesta NPS no saldría nunca y toda orden se cerraría como "entregada sin confirmar". El resto de O4 confirma el diseño (sin tablas del bot, sin devoluciones, datos casi completos). Este anexo no modifica el ADR: propone ajustes que el dueño debe aprobar en una rev. 9.

## 1. Resultados (producción, SQL Server 2022 Web Edition, 08/12/2026)

| # | Consulta | Resultado |
|---|---|---|
| 1 | Definición de `sp_SLS_Factura_Delivery_Asignacion_Entregar` | Con `@TIPO_FACTURA='DELIVERY'`: `UPDATE FACTURA_DELIVERY SET ESTADO = @EstadoFinal WHERE CODIGO = @NFACTURA` ('E. CLIENTE'; 'E. TERMINAL' para ENVIOS); además `DELIVERY_ASIGNACION.ESTADO`, `TIENDA_ORDEN_PEDIDO_WEB`, `DELIVERY_CONSULTA_IMAGEN` |
| 2 | Módulos con ANULADA y FACTURA_DELIVERY | 12: `sp_Entrega_Liquidacion_Anular`, `sp_SLS_Factura_Delivery_Consultar`, `sp_Facturas_Contar`, `sp_Dashboard_Administrativo`, `sp_Factura_Delivery_Consultar_H_A`, `sp_Factura_Delivery_Consultar`, `sp_SLS_Factura_Delivery_Consultar_Asignacion_Delivery`, `sp_SLS_Factura_Delivery_Consultar_Por_NFactura`, `sp_SLS_Factura_Delivery_Pagina_Consultar_Asignacion_Delivery`, `sp_SLS_Factura_Delivery_Pagina_Consultar_Por_NFactura`, `sp_Factura_Insertar`, `sp_Entrega_Liquidacion_Insertar` |
| 3 | `ESTADO_TEXTO` / `ESTADO` | ASIGNADA 0:35 / 1:61 · DESPACHADA 0:14 · FACTURADA 0:131 · PENDIENTE 0:49 / 1:238 · RECIBIDA 0:1325 / 1:16029 · **ninguna E. CLIENTE ni ANULADA** |
| 4 | Triggers en `FACTURA_DELIVERY` | 1: `TR_FACTURA_DELIVERY_FECHA_D` (activo) |
| 5 | Activas sin nombre | 0 |
| 6 | Activas sin dirección / sin celular | 0 / 2 |
| 7, 8 | `DELIVERY_DEVOLUCION` | Vacía (ninguna devolución registrada) |
| 9 | Módulos que tocan `DELIVERY_DEVOLUCION` | `sp_Mensajero_Facturas`, `sp_Mensajero_Devoluciones`, `sp_Mensajero_Entregar`, `sp_Mensajero_Devolver`, `sp_Factura_Delivery_Devoluciones`, `sp_Factura_Delivery_Devolucion_Revisar`, `sp_Mensajero_Ruta`, `sp_Dashboard_Administrativo`, `sp_Factura_Delivery_Consultar_H_A` |
| 10 | Devolución POR REVISAR/RECHAZADA con factura RECIBIDA | 0 |
| 11 | Celulares con varias facturas activas | 4 celulares con 2 facturas cada uno (números omitidos a propósito) |
| 12 | `COL_LENGTH(CLIENTE)` | 150 bytes (coincide con `varchar(150)`) |
| 13 | Tablas del bot | 0 (base limpia para 017–019) |

**Pendiente:** repetir O4 en development (no bloquea B1; sí Q4, porque los casos SQL corren ahí).

## 2. a) Camino real de entrega

### 2.1 Qué dice el código

- [Seguro] El portal del mensajero (`DeliveryController.Home/Historial` → vista `Mensajero`) entrega con `MensajeroController.Entregar` → `CD_Mensajero` (`CapaDatos/CD_Mensajero.cs:111`) → **`sp_Mensajero_Entregar`**, que exige `DELIVERY_ASIGNACION.ESTADO = 'ASIGNADA'` y pone `DELIVERY_ASIGNACION.ESTADO` y `FACTURA_DELIVERY.ESTADO_TEXTO` en **'E. CLIENTE'** (no RECIBIDA), `FACTURA_API.ESTADO = 4` y cancela la devolución POR REVISAR (`001_cambios_core.up.sql:1026-1070`; volcado de la rama del bot idéntico, `mssql_database/Store Procedure/dbo.sp_Mensajero_Entregar.StoredProcedure.sql`). La consulta 9 confirma que existe en producción.
- [Seguro] **RECIBIDA** solo la ponen la recepción de oficina (Recibir_Masivo, Recibir_Masivo_Pagada, Recibir_NFactura, Recibir_NFactura_Pagada) cuando cobran la factura. La **migración 008** las dejó aceptando `DA.ESTADO IN ('ASIGNADA','E. CLIENTE')` y su cabecera lo dice: *"Mientras los mensajeros no usen el celular, 'Recibir todas' decía 'no tiene facturas asignadas'"* (`008_recepcion_asignada.up.sql:5-8,49`).
- [Seguro] `sp_SLS_Factura_Delivery_Asignacion_Entregar` es código muerto y roto:
  - La única llamada es `Factura_EntregarController.EntregarFactura`, invocada solo desde `Views/Delivery/Index.cshtml` (líneas 1869, 2212, 2535, 2860); ninguna acción devuelve esa vista (`Home` e `Historial` devuelven `Mensajero`) y nada enlaza a `Delivery/Index` [Probable: vista huérfana].
  - `FACTURA_DELIVERY` no tiene columna `CODIGO` (solo `CODIGO_ID`) y `ESTADO` es `bit` (`Tables/dbo.FACTURA_DELIVERY.Table.sql:9,25`): el `UPDATE` falla siempre (error 207 de columna inválida; aunque existiera, convertir 'E. CLIENTE' a `bit` daría 245). [Seguro] sobre el volcado del repo; [Probable] sobre la tabla de producción.
  - Conclusión: no cambia estados en producción. **No se toca** (fuera del alcance; eliminarlo sería un /devfix aparte). Su `CD_` puede quedarse en la lista de `ConexionAutor` del §4 sin coste, o retirarse.

### 2.2 Qué dicen los datos

- [Seguro] 0 E. CLIENTE en producción con 61+35 ASIGNADA vivas: si los mensajeros marcaran entregas en el celular habría alguna en E. CLIENTE entre la entrega y la recepción. Con `DELIVERY_DEVOLUCION` vacía, el portal del mensajero **no se usa** en producción.
- [Seguro] Camino real hoy: **PENDIENTE → ASIGNADA → RECIBIDA** (recepción 008, el mismo día o días después, según el rango de fechas que cobre la oficina).
- [Probable] Las devoluciones físicas se resuelven con **"Quitar" en Asignación** (ASIGNADA → PENDIENTE sin fila de devolución) o la factura sigue ASIGNADA hasta que se recibe. No hay datos para distinguirlo (no hay historial hasta la 017).

### 2.3 Efecto en el diseño aprobado

| Pieza del ADR | Efecto con el camino real |
|---|---|
| Encuesta NPS (trigger rama 4, §4; `ESTADO_A = 'E. CLIENTE'`) | [Seguro] **No se envía nunca.** HU-03 queda sin cumplir |
| §6.2 `→ E. CLIENTE` → `ENTREGADA` | Nunca ocurre |
| §6.2 ASIGNADA → RECIBIDA → `ENTREGADA` + `SIN_ENTREGA_CONFIRMADA` | Pasa a ser **el caso normal (100 %)**: la etiqueta deja de ser una excepción y ensucia la Consulta |
| `EN_RUTA` | Dura desde ASIGNADA hasta la recepción, que puede llegar días después de la entrega real. Si el cliente escribe ya entregado, el bot responde "va en camino" (filas 8 y 11 de §10.3) [Probable: confuso pero inofensivo; no hay proactivos en `EN_RUTA`] |
| HU-18 recoordinación (§6.3) | No se activa nunca (no hay `DELIVERY_DEVOLUCION`). Si la devolución real es "Quitar", el bot pone la orden en `LISTA_PARA_RUTA` **en silencio** con el pin anterior: riesgo de un segundo viaje fallido sin preguntar al cliente |
| Alerta "Recibida con devolución por revisar" | No salta nunca (inofensivo) |
| Trigger | Sin cambio funcional (sigue registrando todo) |

### 2.4 Ajuste mínimo propuesto (requiere decisión del dueño, D-O4-1)

El dueño dijo antes que RECIBIDA "no lo utilizaremos por el momento". Interpretación del architect: no usar RECIBIDA como estado del flujo del bot. La propuesta respeta eso para la conversación y solo la usa como **señal de cierre** para la encuesta, detrás de un interruptor apagado:

- **Opción A (recomendada):** encuesta también en ASIGNADA → RECIBIDA, **decidida por el worker, no por el trigger**:
  - Trigger (018): **sin cambios**; la rama 4 sigue encolando en E. CLIENTE (correcto cuando los mensajeros adopten el celular).
  - Siembra (018): 2 parámetros nuevos en `SLS_WA_CONFIG`: `ENCUESTA_EN_RECIBIDA = 0` (apagado) y `ENCUESTA_RECIBIDA_MAX_H = 24`.
  - Worker (`ProcesadorOrden`, B9): al leer en el historial ASIGNADA → RECIBIDA de una orden, si `ENCUESTA_EN_RECIBIDA = 1`, sin `DELIVERY_DEVOLUCION` POR REVISAR/RECHAZADA para la factura, y `RECIBIDA − ASIGNADA ≤ ENCUESTA_RECIBIDA_MAX_H`, encola `ENCUESTA` (misma PK con `IGNORE_DUP_KEY`); si no, E05 con motivo (`RECIBIDA_TARDIA` / `DEVOLUCION_ABIERTA`). Solo facturas con orden del bot.
  - La etiqueta `SIN_ENTREGA_CONFIRMADA` se mantiene en datos, pero la UX la muestra como "Entregada (confirmada por recepción)" sin tono de alerta (O9).
  - Ventaja: la encuesta existe hoy sin tocar SP heredados; el dueño la enciende cuando quiera (N3: gasto en Utilidad). Riesgo: una factura que vuelve físicamente y se "recibe" sin devolución registrada recibiría la encuesta [Probable: bajo con el límite de 24 h].
- **Opción B:** no cambiar nada y comprometer a operaciones a que los mensajeros marquen la entrega en el celular (`sp_Mensajero_Entregar` → E. CLIENTE). Diseño intacto, pero HU-03 depende de una adopción que hoy es 0.
- **Descartada:** disparar la encuesta al asignar o desde `sp_SLS_Factura_Delivery_Asignacion_Entregar` (muerto); modificar `sp_Mensajero_Entregar` o las recepciones (el ADR prohíbe tocar SP existentes).

**Recomendación:** A con el interruptor apagado, más B como objetivo operativo (cuando haya E. CLIENTE, la rama 4 la cubre y la de RECIBIDA solo actúa si no hubo E. CLIENTE, por la PK).

## 3. b) `TR_FACTURA_DELIVERY_FECHA_D`

- [Seguro] Definición (`001_cambios_core.up.sql:113-123`): `AFTER INSERT, UPDATE`; si `UPDATE(FECHA)`, hace `UPDATE FACTURA_DELIVERY SET FECHA_D = TRY_CONVERT(DATE, FECHA, 103)` unido a `inserted` por `CODIGO_ID`. Mantiene la fecha tipada para filtros e índices. [Probable] La de producción es la misma (la 001 está aplicada; O4-bis 2 lo confirma).
- **Convivencia con `TR_FACTURA_DELIVERY_ESTADO_HIST`:**
  - [Seguro] Su `UPDATE` interno es una sentencia anidada sobre la misma tabla: con `nested triggers` del servidor activado (valor por defecto) **dispara otra vez los AFTER UPDATE de la tabla**, incluido el de historial. `RECURSIVE_TRIGGERS OFF` (defecto) solo impide que `FECHA_D` se dispare a sí mismo.
  - En esa segunda ejecución solo cambia `FECHA_D`: la rama 1 del §4 (`sale si el UPDATE no toca ESTADO_TEXTO, CLIENTE, DIRECCION ni CELULAR`) sale sin escribir. **Requisito:** la rama 1 debe usar `UPDATE(col)` / `COLUMNS_UPDATED()` de la sentencia, no solo comparar filas, y la comparación `inserted`/`deleted` de las ramas 2 y 5 garantiza que no haya filas dobles aunque fallara.
  - Orden de disparo: indiferente (cada trigger lee su propio `inserted`/`deleted`; el de historial solo escribe tablas nuevas). No hace falta `sp_settriggerorder`.
  - Recursión: el trigger de historial no escribe en `FACTURA_DELIVERY`, así que no hay ciclo; `@@NESTLEVEL` máximo 2.
  - Si la base tuviera `RECURSIVE_TRIGGERS ON`, `FECHA_D` volvería a dispararse, pero sale por `UPDATE(FECHA)` falso. O4-bis 3 lo comprueba.

## 4. c) Las 49 PENDIENTE con `ESTADO = 0`

- [Seguro] `ESTADO` es un bit de **visibilidad/recepción**, no de estado: las facturas manuales nacen `FACTURADA`/0 y pasan a `PENDIENTE`/1 al recibirse en SLS; `sp_Factura_*_Estado` lo alterna a mano; la API antes de la 016 insertaba `PENDIENTE`/0 (ver [[GeboArt.Dev/Proyectos/Smart Logic Solutions/Fixes/Fix - Facturas-API-Borrado-y-Visibilidad|Fix - Facturas API]]).
- [Probable] La mayoría de las 49 son facturas de la API ocultas antes de la 016; el resto, ocultadas a mano. Solo la vista previa del script lo separa (O4-bis 4).
- [Seguro] **Defecto en el script de reactivación** `mssql_database/scripts/016_facturas_api_reactivar_ocultas.sql` (rama del bot y worktree del devfix): la línea 14 contiene `3+` suelto dentro del primer `WHERE`; la vista previa falla con error de sintaxis. Corrección de una línea antes de que el dueño lo ejecute (lo hace `backend-dev` dentro de B1 o un /devfix).
- [Seguro] Los datos muestran que el bit no frena la operación: 35 ASIGNADA y 1325 RECIBIDA con `ESTADO = 0`, y todas las DESPACHADA (14) están en 0. La asignación masiva no filtra el bit.
- **Qué hace el bot:** el ADR no mira `ESTADO`. El trigger crea la orden en la transición a DESPACHADA/PENDIENTE, sea 0 o 1. Las 49 ya están en PENDIENTE: **no crean orden** al activar (no hay carga retroactiva); solo entrarían si cambian de estado (p. ej. "Quitar" tras asignarlas).
- **Propuesta (D-O4-3):** el bot **ignora el bit** (excluirlo dejaría fuera a todas las DESPACHADA, que es el disparo principal). Ocultar una factura no detiene el bot; para eso existen eliminarla (→ `CANCELADA`) o pausar la conversación. Antes de O3: corregir el script, ejecutar la vista previa y reactivar las de la API.

## 5. d) Cambios en las migraciones 017–019 y en el orden de tareas

| Pieza | Cambio | Condición |
|---|---|---|
| 017 | Ninguno de concepto. **Caso nuevo C9:** INSERT y UPDATE que tocan `FECHA` (con y sin `ESTADO_TEXTO`) → exactamente 1 fila de historial por cambio real de estado y 0 en la ejecución anidada que provoca `FECHA_D` | Siempre |
| 018 | Trigger sin cambios. Siembra + `ENCUESTA_EN_RECIBIDA = 0`, `ENCUESTA_RECIBIDA_MAX_H = 24`; caso C7b (ASIGNADA → RECIBIDA no encola desde el trigger) | Si D-O4-1 = A |
| 019 | `sp_SLS_WA_Config_*` y `ValidadorConfigBot` admiten los 2 parámetros (bit; entero 1–168). Encolado de encuesta desde el worker con la misma PK | Si D-O4-1 = A |
| C# | `ProcesadorOrden` (B9): regla de §2.4 A; Q1 con casos de RECIBIDA en plazo, tardía y con devolución abierta | Si D-O4-1 = A |
| UX (O9) | Texto de `SIN_ENTREGA_CONFIRMADA` como estado normal ("Entregada (confirmada por recepción)"); respuesta en `EN_RUTA` que no afirme "va en camino" si pasaron más de N horas de la asignación [PROPUESTA ARCH] | Siempre |
| Script 016 | Quitar `3+` de la línea 14 | Siempre, antes de O3 |
| §4 Autor | `CD_Factura_Delivery_Asignacion_Entregar` es opcional (código muerto) | Informativo |

**Orden de tareas:** O4 en producción ya no bloquea B1 (B1 puede empezar tras O0). Se añaden:
- **O4-dev:** repetir §17.3 en development antes de Q4.
- **O4-bis** (solo lectura, §6) antes de cerrar la rev. 9.
- **O14 (dueño):** corregido el script, vista previa y reactivación de las PENDIENTE ocultas de la API; antes de O3.
- **D-O4-1** antes de B4 (afecta a la siembra de la 018). D-O4-2 y D-O4-3 antes de B9.

## 6. Consultas O4-bis (solo lectura; producción)

```sql
-- O4-bis - SOLO LECTURA
SET NOCOUNT ON;
-- 1) Definicion real del SP de entrega del mensajero (comparar con 001)
SELECT OBJECT_DEFINITION(OBJECT_ID(N'dbo.sp_Mensajero_Entregar')) AS DEFINICION;
-- 2) Definicion real del trigger existente
SELECT OBJECT_DEFINITION(OBJECT_ID(N'dbo.TR_FACTURA_DELIVERY_FECHA_D')) AS DEFINICION;
-- 3) Recursividad y anidamiento de triggers
SELECT name, is_recursive_triggers_on FROM sys.databases WHERE name = DB_NAME();
SELECT name, value_in_use FROM sys.configurations WHERE name = 'nested triggers';
-- 4) Las 49 PENDIENTE ocultas: de la API o no
SELECT CASE WHEN EXISTS (SELECT 1 FROM dbo.FACTURA_API FA WHERE FA.NFACTURA = FD.NFACTURA AND FA.EMPRESA_ID = FD.EMPRESA_ID)
            THEN 'API' ELSE 'MANUAL' END AS ORIGEN,
       COUNT(*) AS N, MIN(FD.FECHA_D) AS DESDE, MAX(FD.FECHA_D) AS HASTA
  FROM dbo.FACTURA_DELIVERY FD
 WHERE FD.ESTADO = 0 AND RTRIM(FD.ESTADO_TEXTO) = 'PENDIENTE'
 GROUP BY CASE WHEN EXISTS (SELECT 1 FROM dbo.FACTURA_API FA WHERE FA.NFACTURA = FD.NFACTURA AND FA.EMPRESA_ID = FD.EMPRESA_ID)
            THEN 'API' ELSE 'MANUAL' END;
-- 5) Dias entre asignacion y recepcion (ultimos 60 dias): dimensiona ENCUESTA_RECIBIDA_MAX_H
SELECT DATEDIFF(DAY, TRY_CONVERT(DATE, DA.FECHA, 103), TRY_CONVERT(DATE, FD.ESTADO_FECHA, 103)) AS DIAS, COUNT(*) AS N
  FROM dbo.FACTURA_DELIVERY FD
  JOIN dbo.DELIVERY_ASIGNACION DA ON DA.NFACTURA = FD.NFACTURA AND DA.TIPO = 'DELIVERY'
 WHERE RTRIM(FD.ESTADO_TEXTO) = 'RECIBIDA'
   AND TRY_CONVERT(DATE, FD.ESTADO_FECHA, 103) >= DATEADD(DAY, -60, CAST(GETDATE() AS DATE))
 GROUP BY DATEDIFF(DAY, TRY_CONVERT(DATE, DA.FECHA, 103), TRY_CONVERT(DATE, FD.ESTADO_FECHA, 103))
 ORDER BY 1;
-- 6) Lineas con ANULADA en los 2 SP de alta (confirma que solo filtran)
SELECT OBJECT_NAME(object_id) AS OBJETO,
       SUBSTRING(definition, CHARINDEX('ANULADA', definition) - 150, 300) AS CONTEXTO
  FROM sys.sql_modules
 WHERE object_id IN (OBJECT_ID(N'dbo.sp_Factura_Insertar'), OBJECT_ID(N'dbo.sp_Entrega_Liquidacion_Insertar'));
```

## 7. Otros hallazgos (sin cambio de diseño)

- [Seguro] ANULADA: 0 filas y, en el repo, solo aparece en filtros (`<> 'ANULADA'`) y en el estado de liquidaciones (`ESTADO_FACTURACION`), no de facturas. La transición → ANULADA del §6.2 se mantiene por seguridad. O4-bis 6 lo cierra.
- [Seguro] Datos: 0 sin nombre, 0 sin dirección, 2 sin celular → `DATOS_INCOMPLETOS` marginal; agrupación por celular: 4 casos de 2 facturas (HU-19 se prueba con volumen bajo). `CLIENTE` = 150, como la validación de "Completar datos".
- [Seguro] 0 tablas del bot y 1 solo trigger: 017–019 se crean sin migraciones correctoras.

## 8. Decisiones que necesita el dueño

| # | Decisión | Recomendación del architect |
|---|---|---|
| **D-O4-1** | Encuesta NPS: (A) también al pasar ASIGNADA → RECIBIDA en ≤ 24 h, con interruptor apagado; (B) solo E. CLIENTE y exigir a los mensajeros marcar la entrega en el celular | **A + B como objetivo.** Precisa confirmar que "RECIBIDA no lo utilizaremos" no prohíbe usarla como señal de cierre |
| **D-O4-2** | Cómo se devuelve hoy un paquete que no se entregó (Quitar, se deja ASIGNADA, otro) y si los mensajeros usarán "Devolver" en el celular | Instruir el uso de "Devolver" (HU-18 depende de ello). Si la respuesta es "Quitar", valorar en la rev. 9 que "Quitar" de una orden `EN_RUTA` de un día anterior no vuelva a `LISTA_PARA_RUTA` en silencio, sino a `EN_CONVERSACION` con B11/T2 |
| **D-O4-3** | El bot ignora el bit `ESTADO` (ocultas incluidas) | **Sí** (excluirlas dejaría fuera todas las DESPACHADA) |
| **D-O4-4** | Corregir el script de reactivación 016 y ejecutar O14 antes de O3 | **Sí** |

## 9. Devolución: recorrido del dueño y facturas API

Fuente: código de la rama `feature/whatsapp-bot-coordinacion` (worktree `.claude/worktrees/bot`), volcados de development del 07/12/2026 en `mssql_database/Store Procedure/` y migraciones 001, 016, 017, 018 y 019. Recorrido del dueño del 08/12/2026: factura normal JS-D17684 y factura API CE-ORD-0121 (CELKRIN DOMINICANA SRL, Delivery, 1,600.00, 01/12/2026, "Devolucion").

### 9.1 Qué hace cada pieza

| Acción en pantalla | Código | Efecto en datos |
|---|---|---|
| Mensajero: "Devolver" (/Delivery/Home) | `sp_Mensajero_Devolver` | `INSERT DELIVERY_DEVOLUCION` con `ESTADO = 'POR REVISAR'` y `MOTIVO` fijo: `'CLIENTE NO RESPONDE'` o `'CLIENTE NO QUIERE EL PRODUCTO'` (`CN_Mensajero.MOTIVOS_DEVOLUCION`, `Views/Delivery/Mensajero.cshtml:183-184`). No toca `FACTURA_DELIVERY` ni `FACTURA_API` |
| SLS: "Aceptar: queda sin asignar" (Devoluciones del mensajero) | `sp_Factura_Delivery_Devolucion_Revisar` (`001_cambios_core.up.sql:1141-1200`) | `DELETE DELIVERY_ASIGNACION` (la asignación, no la factura); `UPDATE FACTURA_DELIVERY SET ESTADO_TEXTO='PENDIENTE', DELIVERY_ID=NULL, EFECTIVO=0, TRANSFERENCIA=0, CONFIRMACION=''`; `UPDATE FACTURA_API SET MENSAJERO_ID=NULL, ESTADO=2` (solo `TIPO_FACTURA = 2`). Mensaje: "Devolución aceptada. La factura X quedó sin asignar." |
| SLS: "Rechazar: sigue con el mensajero" | mismo SP | Solo actualiza `DELIVERY_DEVOLUCION` (nota obligatoria) |
| Facturas API: botón de la columna Acciones (icono de flecha de "responder", tooltip "Eliminar factura") | `Factura_API.js:155-259` → `Home_AdministrativoController.Api_Factura_Eliminar_Admin` → `sp_Api_Factura_Eliminar_Admin` | **Solo** `UPDATE FACTURA_API SET ESTADO = 5`. Confirmación "¿Deseas eliminar la factura de la API N° …?" / "Sí, eliminar"; éxito "La factura de la API fue Devuelta correctamente." No toca `FACTURA_DELIVERY`, `DELIVERY_ASIGNACION` ni `DELIVERY_DEVOLUCION` |
| Eliminar la factura en SLS | `sp_Factura_Delivery_Eliminar` (la copia a `FACTURA_DEVOLUCIONES` y la borra; bloqueada en ASIGNADA, E. CLIENTE y RECIBIDA) y `sp_SLS_Factura_Delivery_Eliminar_Con_Seguridad` | `DELETE FACTURA_DELIVERY` físico. Ninguno toca `FACTURA_API` |

Significado de `FACTURA_API.ESTADO` en la lista (`Factura_API.js:141-145`): 1 Pendiente, 2 Recepción, 3 Asignada, 4 Recibido, **5 "Devolucion"**. [Seguro] En el repo, el único que escribe 5 es `sp_Api_Factura_Eliminar_Admin`.

### 9.2 a) Qué le pasa a una factura API cuando se acepta la devolución

- [Seguro, sobre el código] **No se borra ni se oculta.** La fila de `FACTURA_DELIVERY` sigue con el mismo `CODIGO_ID`, en PENDIENTE, sin mensajero y con el bit `ESTADO` sin cambios; vuelve a "Sin asignar" en Asignación. En la lista de Facturas API pasa a **2 "Recepción"** (insignia naranja), **no** a "Devolucion".
- [Probable] Lo que vio el dueño en CE-ORD-0121 es la suma de dos acciones: aceptar la devolución (→ Recepción) y después pulsar el botón "Eliminar factura" de Facturas API (→ 5 "Devolucion"). Ese botón dice "eliminar" en la confirmación y "Devuelta" en el aviso de éxito, pero **no elimina nada en SLS**: la factura sigue PENDIENTE en Asignación y puede volver a asignarse; si se asigna, `sp_Factura_Funciones_Asignacion` pone la API en 3 "Asignada" y el "Devolucion" desaparece.
- [Especulando] Alternativa: que el SP de development difiera del volcado del 07/12. Lo cierra la consulta del §9.6.
- Defectos heredados, **fuera del bot** (SP existentes; /devfix aparte):
  1. [Seguro] "Devolucion" en la API deja la factura viva en SLS: estado incoherente entre `FACTURA_API` y `FACTURA_DELIVERY`.
  2. [Seguro] Textos contradictorios: "Eliminar factura" / "Sí, eliminar" frente a "fue Devuelta"; "Devolucion" sin tilde.
  3. [Seguro] `sp_Factura_Delivery_Devolucion_Revisar` y `sp_Factura_Funciones_Asignacion` actualizan `FACTURA_API`, `FACTURA_DELIVERY` y `DELIVERY_ASIGNACION` solo por `NFACTURA`, sin `EMPRESA_ID` [Probable: colisión entre comercios con el mismo número, poco frecuente].
  4. [Seguro] `PUT api/RFactura/ActualizarEstado` acepta cualquier `NUEVO_ESTADO`: el comercio puede poner 5 o 1 sin control.

### 9.3 b) Efecto en el bot

| Situación | Qué ocurre con la 018/019 actuales | Riesgo | Cambio propuesto |
|---|---|---|---|
| FK de `SLS_WA_ORDEN` | [Seguro] `CODIGO_ID` = `FACTURA_DELIVERY.CODIGO_ID` **sin FK** (018:138-188; `BotMigracion018Tests` lo exige). Un DELETE nunca falla por el bot; la orden queda huérfana | Ninguno en el borrado | Mantener sin FK |
| 1.ª devolución aceptada (factura API o normal) | [Seguro] ASIGNADA → PENDIENTE con el mismo `CODIGO_ID`: historial y `SENAL` (ramas 2 y 3b); el worker ve la `DELIVERY_DEVOLUCION` ACEPTADA → §6.3.4 (recoordinación). Igual para facturas API | Ninguno | Ninguno de diseño |
| Botón "Eliminar factura" de Facturas API (→ 5) | [Seguro] `FACTURA_DELIVERY` no cambia → el trigger no se dispara → el bot **sigue recoordinando** (B11/T2/T3) una factura que el comercio o SLS dieron por devuelta | **Alto:** mensaje al cliente de un pedido devuelto | El contexto lee `FACTURA_API.ESTADO` (LEFT JOIN por `NFACTURA` + `EMPRESA_ID`); con 5 → `CANCELADA`, etiqueta `DEVUELTA_AL_COMERCIO`, sin mensaje. La reverificación previa al HTTP (§8.2) lo comprueba siempre: 0 mensajes aunque la orden no se haya reclamado antes |
| Borrado físico (`DELETE`) | [Seguro] El trigger es `AFTER INSERT, UPDATE` (018:465-466): sin historial ni `SENAL`. La orden solo se cancela si el worker la reclama y ve `FACTURA_EXISTE = 0` (019:768). [Probable] En estados sin próxima revisión (`SIN_COORDINACION`, `LISTA_PARA_RUTA`, `EN_RUTA`), `sp_SLS_WA_Orden_Aplicar` deja `PROXIMA_REVISION_UTC` en NULL (019:859) y la orden **no se reclama nunca**: queda huérfana en "Listas por ruta" o "Sin coordinación". Contradice §6.2 ("eliminada → CANCELADA") | Medio | 018: trigger `AFTER INSERT, UPDATE, DELETE` con una **rama D** al principio (`IF NOT EXISTS (SELECT 1 FROM inserted)`): fila de historial `OPERACION = 'D'` (`ESTADO_DE` = estado borrado, `ESTADO_A` NULL; la tabla de la 017 lo admite: `CHAR(1)` sin CHECK y `ESTADO_A` NULL) y `SENAL = 1, PROXIMA_REVISION_UTC = ahora` en la orden. No depende de `UPDATE()` en un DELETE. El worker: `D` o `FACTURA_EXISTE = 0` → `CANCELADA`, etiqueta `ELIMINADA` |
| 2.ª devolución | [Seguro] La regla debe usar `DEVOLUCIONES_ACEPTADAS` de la orden. El contexto (019:778-779) une `DELIVERY_DEVOLUCION` solo por `NFACTURA`: trae devoluciones de otro comercio con el mismo número y de una vida anterior de la factura | Medio: falsa "2.ª devolución" o recoordinación espuria | 019: filtrar por `EMPRESA_ID` (o NULL) y por `CODIGO_ID > DEVOLUCION_BASE_ID` (columna nueva, §9.5) |
| El comercio vuelve a enviar la factura | [Seguro] `sp_Api_Factura_Registrar` rechaza el duplicado (`NFACTURA` + `EMPRESA_ID`, `Resultado = 0`); `ActualizarEstado(2)` repone la API en 2 y (016) solo inserta en `FACTURA_DELIVERY` si no existe. **(i) Fila viva:** nada cambia en `FACTURA_DELIVERY`; el bot no se entera. **(ii) Fila borrada:** fila nueva con `CODIGO_ID` nuevo en PENDIENTE → el trigger crea otra orden `NUEVA` → **T1 otra vez** al cliente que dijo "no quiero" o que ya gastó su recoordinación; además el contexto le traería la devolución vieja | Alto en (ii) | **Herencia:** la orden nueva busca la anterior por `NFACTURA` + `EMPRESA_ID`; si esa cerró por `RECHAZO_CLIENTE`, `SEGUNDA_DEVOLUCION`, `DEVUELTA_AL_COMERCIO` o `ELIMINADA` tras devolución → nace en `SIN_COORDINACION` con motivo heredado, sin T1; si tenía 1 devolución aceptada, hereda el contador. En (i), `CANCELADA` sigue siendo final aunque la API vuelva a 2 |

### 9.4 c) El motivo de la devolución

[Seguro] El §6.3.2 del ADR ya separa "no quiere el producto" (→ `SIN_COORDINACION`, `RECHAZO_CLIENTE`, sin mensaje), y el valor del ADR coincide con el que guarda la UI. Se precisa la regla para B9 (orden de evaluación):

1. **`'CLIENTE NO QUIERE EL PRODUCTO'`** (comparación exacta con la constante `CN_Mensajero.MOTIVOS_DEVOLUCION`, nunca con el texto visible) → `SIN_COORDINACION`, motivo `RECHAZO_CLIENTE`, E36 + E34, **sin mensaje**, se cancelan T2/T3 pendientes y no consume la recoordinación. Se evalúa **antes** del conteo: vale también para la 1.ª devolución. En la Consulta se muestra como "El cliente no quiere el producto: devolver al comercio" [PROPUESTA ARCH, O9].
2. **`'CLIENTE NO RESPONDE'`:** 1.ª aceptada → recoordinación §6.3.4; 2.ª → `SEGUNDA_DEVOLUCION`.
3. **Motivo desconocido** (un valor futuro) → `SIN_COORDINACION`, submotivo `MOTIVO_DESCONOCIDO`, sin mensaje. Si falla algo, la regla prefiere no escribir al cliente.
4. Tras `RECHAZO_CLIENTE`, si el despacho la vuelve a asignar → `EN_RUTA` (§6.1), sin proactivos; si el cliente escribe, el bot responde como en cualquier orden en ruta.
5. La regla se hereda si la factura se reenvía (§9.3).

### 9.5 d) Migraciones y tareas

[Seguro] La 018 y la 019 están commiteadas y **no aplicadas** en ninguna base: se editan en su sitio (no hace falta una 020). La 017 no se toca: la 018 redefine el trigger y la tabla de historial ya admite `'D'`.

| Pieza | Cambio |
|---|---|
| 018 | (1) Trigger `AFTER INSERT, UPDATE, DELETE` con la rama D (§9.3). (2) `SLS_WA_ORDEN` + `EMPRESA_ID INT NULL` y `DEVOLUCION_BASE_ID INT NULL`; la rama 3a los rellena (`i.EMPRESA_ID`; `ISNULL(MAX(DELIVERY_DEVOLUCION.CODIGO_ID), 0)` de la misma `NFACTURA` y empresa) e índice `(NFACTURA, EMPRESA_ID)` para la herencia. (3) Pruebas: DELETE → 1 fila `'D'` y orden señalada; DELETE sin orden → solo historial; base de devoluciones al crear la orden. Ajustar `BotMigracion018Tests` |
| 019 | `sp_SLS_WA_Orden_Contexto`: devoluciones con `EMPRESA_ID` y `CODIGO_ID > DEVOLUCION_BASE_ID`; columna `FACTURA_API_ESTADO`; **nuevo conjunto al final** (n.º 12, para no mover los índices que lee `CD_WhatsAppBot`) con la orden anterior de la misma `NFACTURA` + `EMPRESA_ID` (estado, etiqueta, motivo, `DEVOLUCIONES_ACEPTADAS`). `sp_SLS_WA_Orden_Aplicar` sin cambios (las etiquetas son texto libre) |
| C# B9 (`ProcesadorOrden`) | Reglas del §9.4; `CANCELADA` por `FACTURA_API.ESTADO = 5` y por la rama D o `FACTURA_EXISTE = 0`; herencia al tratar una orden `NUEVA`; `FACTURA_API_ESTADO` en la reverificación §8.2. Casos Q1 por cada fila de §9.3 |
| C# B10 (`ProcesadorEntrada`) | [Seguro] Sin cambio: no decide devoluciones; a un cliente con la orden `CANCELADA` le responde M13 (factura cerrada), como ya está |
| Fuera del bot (/devfix) | `sp_Api_Factura_Eliminar_Admin` y su pantalla, según D-O4-5 |

### 9.6 Comprobación (solo lectura, development)

```sql
-- 9.6 - SOLO LECTURA: estado real de las dos facturas del recorrido
SET NOCOUNT ON;
SELECT 'API' AS T, CODIGO_ID, NFACTURA, EMPRESA_ID, ESTADO, MENSAJERO_ID, FECHA_REGISTRO
  FROM dbo.FACTURA_API WHERE NFACTURA IN ('CE-ORD-0121', 'JS-D17684');
SELECT 'DELIVERY' AS T, CODIGO_ID, NFACTURA, EMPRESA_ID, ESTADO_TEXTO, ESTADO, DELIVERY_ID
  FROM dbo.FACTURA_DELIVERY WHERE RTRIM(NFACTURA) IN ('CE-ORD-0121', 'JS-D17684');
SELECT 'ARCHIVO' AS T, NFACTURA, FECHA, HORA, ESTADO_TEXTO
  FROM dbo.FACTURA_DEVOLUCIONES WHERE RTRIM(NFACTURA) IN ('CE-ORD-0121', 'JS-D17684');
SELECT 'DEVOLUCION' AS T, CODIGO_ID, NFACTURA, EMPRESA_ID, MOTIVO, ESTADO, REVISION_FECHA
  FROM dbo.DELIVERY_DEVOLUCION WHERE RTRIM(NFACTURA) IN ('CE-ORD-0121', 'JS-D17684');
SELECT 'ASIGNACION' AS T, NFACTURA, DELIVERY_ID, ESTADO
  FROM dbo.DELIVERY_ASIGNACION WHERE RTRIM(NFACTURA) IN ('CE-ORD-0121', 'JS-D17684');
SELECT OBJECT_DEFINITION(OBJECT_ID(N'dbo.sp_Api_Factura_Eliminar_Admin')) AS ELIMINAR_ADMIN;
```

Lectura esperada si el §9.2 es correcto: CE-ORD-0121 con API en 5, fila de `FACTURA_DELIVERY` viva en PENDIENTE, sin fila en `FACTURA_DEVOLUCIONES` y con su devolución ACEPTADA.

### 9.7 Decisiones que necesita el dueño

| # | Decisión | Recomendación del architect |
|---|---|---|
| **D-O4-5** | Qué significa el botón "Eliminar factura" de Facturas API | **/devfix aparte:** renombrarlo "Devolver al comercio" y que, si la factura no está asignada ni entregada, también la saque de SLS (mismo archivo en `FACTURA_DEVOLUCIONES` que `sp_Factura_Delivery_Eliminar`). Si está asignada, se bloquea. El bot, además, cancela por `ESTADO = 5` como defensa |
| **D-O4-6** | Regla del motivo (§9.4): "no quiere el producto" cierra sin mensaje y antes del conteo; motivo desconocido no escribe | **Sí** |
| **D-O4-7** | La misma factura reenviada tras devolución o eliminación: ¿hereda el cierre o empieza de cero con T1? | **Heredar** (sin T1 si el cliente la rechazó o ya gastó su recoordinación; `CANCELADA` es final aunque la API vuelva a 2) |

## 10. O4 en development (08/12/2026)

Base `db_ad1d1e_slsdevelopment001`, SQL Server 2022 CU15, **compatibilidad 160**, así que cumple la compuerta 51200 de la 019 (>= 130). Producción (`db_ad1d1e_slsproduction001`) también tiene **compatibilidad 160**, confirmado el 08/12/2026.

- **1) `sp_SLS_Factura_Delivery_Asignacion_Entregar`:** idéntico a producción (heredado y roto, no se usa).
- **2) Módulos con ANULADA + FACTURA_DELIVERY:** los mismos 12 de producción más `sp_SLS_WhatsApp_ActualizarUbicacionEntrega` (migración 015, aplicada solo en development). Solo nombra ANULADA en su tabla de estados que no se pisan (`'ANULADA', 0, 0`), no la escribe. Sin impacto en el bot.
- **3) Estados:** igual que en producción, salvo 3 facturas en `E. CLIENTE` (2 con ESTADO 0 y 1 con ESTADO 1), de las pruebas del portal del mensajero.
- **4) Triggers:** solo `TR_FACTURA_DELIVERY_FECHA_D`.
- **5) / 6) Datos de contacto:** 0 sin nombre, 0 sin dirección, 4 sin celular.
- **7) Devoluciones aceptadas:** 1 con `CLIENTE NO QUIERE EL PRODUCTO` y 2 con `CLIENTE NO RESPONDE`. **Comprobado:** los valores guardados coinciden exactamente con `ReglasCierreOrden.MotivoNoQuiere/MotivoNoResponde` y con `CN_Mensajero.MOTIVOS_DEVOLUCION`.
- **8) / 10):** 0 filas.
- **9) Módulos que tocan DELIVERY_DEVOLUCION:** los mismos 9 de producción.
- **11) Celulares con varias facturas activas:** 6 celulares con 2 facturas cada uno (los números no se guardan aquí).
- **12) `CLIENTE`:** 150 bytes.
- **13) Tablas del bot:** ninguna (0 filas), así que la 017–019 se pueden aplicar en limpio.

**Conclusión:** development sirve para las pruebas del bot (Q4). No cambia nada en el diseño ni en las migraciones.

---
tipo: adr
proyecto: Smart Logic Solutions
feature: modificar-cierre-de-caja-con-autorizacion
estado: APROBADO
revision: 2
fecha: 2026-12-12
issue: "#122"
rama: fix/122-cierre-caja-unico (rebasar o recrear desde development v2.11.11)
relacionados: ["#124", "#125", "#116"]
anexos: ["Anexo A - Duplicados historicos (12/12/2026)"]
tags: [Smart Logic Solutions, adr]
---

# ADR 011 - Modificar cierre de caja con autorización

Proyecto: [[Proyectos/Smart Logic Solutions/Inicio]] · Spec: [[GeboArt.Dev/Proyectos/Smart Logic Solutions/Specs/Spec - Modificar cierre de caja con autorizacion|Spec - Modificar cierre de caja con autorizacion]] (APROBADA 12/12/2026) · UX: [[GeboArt.Dev/Proyectos/Smart Logic Solutions/UX/UX - Modificar cierre de caja con autorizacion|UX - Modificar cierre de caja con autorizacion]] · Antecedentes: [[Fixes/Fix - Cierre de caja por fecha de recepcion]] (#125, migración 030), [[Fixes/Fix - Cobro pago parcial y cierre de caja]] (#116, migración 029) · Issue #122

> **Estado: APROBADO** (12/12/2026) por el dueño, con todos los supuestos de §12 (D-1, D-2, D-4, D-5, D-6, D-7, D-10, S-1 a S-5, HU-14, HU-15 y la opción (a) más (c)).
>
> **Anexo A (12/12/2026), APROBADO POR DECISIÓN DEL DUEÑO:** la 031 ya no anula ningún cierre (tampoco el 1231). Los duplicados históricos siguen VÁLIDOS y la regla de un solo cierre válido por fecha se aplica a los cierres creados desde la 2.12.0. Sustituye a P6, S-4, §3.6 y a C-PRE-1 como bloqueo. Ver Anexo A.
>
> **Solución**
> - **Estados y enlace.** Cada cierre queda como VÁLIDO o ANULADO, enlazado con el cierre que lo reemplaza. Un índice único filtrado garantiza un solo VÁLIDO por día (el filtro excluye los duplicados históricos: ver Anexo A).
> - **Operaciones autorizadas.** Rehacer, anular, guardar con faltante y crear el cierre de una fecha pasada se hacen en SP transaccionales que:
>   - recalculan los totales en el servidor;
>   - verifican al autorizador (activo, con permiso, dentro del plazo y sin bloqueo 5/15);
>   - escriben en una auditoría propia que no se puede modificar.
> - **Permisos.** El módulo se cierra en el servidor con dos permisos nuevos: «Cierre de caja» y «Autorizar cierres de caja».
> - **Requisitos nuevos del dueño**
>   - **HU-14:** el cierre separa las facturas asignadas **en días anteriores** que se reciben en el cierre del día, las desglosa **por fecha de asignación** y guarda su lista.
>   - **HU-15:** al imprimir o reimprimir se elige entre **solo el resumen** (por defecto) o el **resumen con el detalle de facturas**.
> - **Migración 031:** reúne todos los cambios de base de datos. Es el siguiente número libre, comprobado por el orquestador.
> - **Rama:** `fix/122-cierre-caja-unico`, rebasada o recreada desde `development`.

---

## 0. Paso 0 (memoria) y verificación del código

### 0.1 Memoria
- [Seguro] `Aprendizajes/Hipotesis-Validadas.md` solo contiene **HV-FE-001** (primitivas nativas en lugar de JS de terceros). Se aplica en §6: se usa Bootstrap 5, ya cargado, con collapse y radios nativos y sin dependencias nuevas. Ningún patrón invalidado coincide con este diseño.
- [Seguro] Rango de THROW: el ADR 004 usa 51100-51109, 51117, 51118 y 51120-51126. Las compuertas de las migraciones 011 y 012 usan 51190 y 51199. La 030 usa 51110 y 51127, más las compuertas 51300 y 51391. **Este ADR reserva 51130-51149**, que están libres.

### 0.2 Alcance de la verificación, estado de las ramas y rama de trabajo
- [Seguro] El arquitecto **no tuvo terminal** en esta sesión. Leyó el **árbol de trabajo** (rama `fix/114-avisos-plantillas-pausa`, VERSION 2.11.9, migraciones hasta la 029) y no modificó el repositorio.
- [Seguro] Lo que hace la 030 se tomó de [[Fixes/Fix - Cierre de caja por fecha de recepcion]]:
  - `sp_Cierre_Caja_Generar` filtra por `ESTADO_FECHA`;
  - THROW 51110 si la fecha no es válida;
  - THROW 51127 si ya hay un cierre, con `UPDLOCK, HOLDLOCK`;
  - existe `Cierre_Caja_Buscar_Id_Por_Fecha`.
- [Seguro] **Comprobado por el orquestador (12/12/2026):**
  - `production` y `development` están en la v2.11.11, y la última migración de las dos es la **030**. La **031 es el siguiente número libre.**
  - El **#124 no está implementado en ninguna rama**: no hay tablas de detalle del cierre, `FECHA_COBRO` ni cobros por mensajero. El modelo de detalle de este ADR (§3.4) no choca con nada existente.
- **Rama de trabajo:** existe la rama remota `fix/122-cierre-caja-unico`, sin commits propios y apuntando a la v2.11.9, por lo que está desactualizada. Hay dos opciones:
  - **rebasarla o recrearla desde `development`** (v2.11.11) antes del primer commit;
  - crear otra rama vinculada al #122.

  La PR va a `development`. A `production` solo llega mediante PR desde `development`.
- Las líneas citadas son del árbol leído. backend-dev debe localizarlas de nuevo en `development`.

### 0.3 Hechos verificados en el código

| # | Hecho | Evidencia |
|---|---|---|
| H1 | [Seguro] `Cierre_CajaController` solo tiene `[ValidarSesion]`. No comprueba el tipo de usuario ni el permiso, y lee `permisos` sin usarlos | `Controllers/Cierre_CajaController.cs:13-111` |
| H2 | [Seguro] `Factura_ReporteController` no comprueba el tipo de usuario ni el permiso | `Factura_ReporteController.cs:15-80`, `BaseController.cs:24-45` |
| H3 | [Seguro] El menú muestra «Cierre Caja» a cualquier usuario Interno | `Views/Shared/_Menu.cshtml:93-114` |
| H4 | [Seguro] Los permisos son bits nulos en `USUARIOS_RESTRINCIONES`, con una caché de 2 min por `id\|tipo` | Volcados, `BaseController.cs:21-36` |
| H5 | [Seguro] `EsAdministrador()` = Interno con `HOME_ADMINISTRATIVO` | `BaseController.cs:61-65` |
| H6 | [Seguro] Contraseñas en SHA-256 hex **sin sal**, comparadas en SQL, sin bloqueo por intentos | `CN_Recursos.cs:19-34`, `sp_ValidarAcceso` |
| H7 | [Seguro] `USUARIOS` no tiene clave primaria ni índice único en `USUARIO` | `Tables/dbo.USUARIOS.Table.sql` |
| H8 | [Seguro] La autorización al eliminar facturas no comprueba `ACTIVO`, acepta usuarios de empresa, no registra quién autoriza y decide el éxito buscando «ok» en el texto | `sp_Factura_Delivery_Eliminar:21-45`, `Factura_DeliveryController.cs:151-153` |
| H9 | [Seguro] `CIERRE_CAJA` no tiene estado ni índice por fecha | `Tables/dbo.CIERRE_CAJA.Table.sql` |
| H10 | [Seguro] `LOG_EVENTOS`: `ACCION varchar(20)` y `REGISTRO_ID varchar(20)`, con fecha y hora en texto | `Tables/dbo.LOG_EVENTOS.Table.sql` |
| H11 | [Seguro] Las observaciones nunca se guardan: el JS lee `#txtObservacionesCierre_Caja`, pero el campo se llama `#txtObservaciones_Cierre_Caja` | `Js/Cierre_Caja/Cierre_Caja.js:147, 254` |
| H12 | [Seguro] El ticket se dibuja en tres sitios (`Cierre_Caja.js:188`, `Cierre_Caja_Historial.js:197` y `Conciliacion_Pago.js:229`) sobre la vista estática `_Cierre_Caja_Imprimir` | Grep |
| H13 | [Seguro] `Global.marcarTodos` marca cualquier checkbox cuyo id empiece por `R.` | `Js/Global.js:13-19` |
| H14 | [Seguro] `CIERRE_AYER` cuenta cualquier fila | `sp_Dashboard_Administrativo:112` |
| H15 | [Seguro] La Conciliación y el Historial leen todas las filas, sin estado | Volcados |
| H16 | [Seguro] Los errores 51100-51199 se traducen con `CodigoDeNumero`, y un test exige que tengan rango y código | `ReglaNegocioException.cs:33-54`, `Tests/WhatsAppUnitTests.cs:1713-1741` |
| H17 | [Seguro] `DELIVERY_ASIGNACION` tiene `FECHA` (fecha de asignación), `ESTADO_FECHA` (fecha de recepción), `DELIVERY_ID` y `EMPRESA_ID` | Tabla |
| H18 | [Seguro] No hay volcado de datos de `USUARIOS` | Grep |
| H19 | [Seguro] El token antiforgery solo se usa en `InvitacionController` | Grep |

---

## 1. Contexto

| HU | Prioridad | Dónde |
|---|---|---|
| HU-1 Acceso restringido (P9) | Must | §2.4, §5, §8, §10 |
| HU-2 Ver el cierre existente | Must | §5.2, §6 |
| HU-3 Rehacer el mismo día (P1, P2, concurrencia, datos frescos, faltante) | Must | §4, §5 |
| HU-4 Día anterior y fecha pasada (P4, P5) | Must | §4 |
| HU-5 Anular | Must | §4, §5 |
| HU-6 Historial con estados e indicadores solo de válidos | Must | §5, §6 |
| HU-7 Auditoría visible (P12, D-5) | Must | §3.3, §5 |
| HU-8 Reimpresión con marcas (P14) | Should | §6 |
| HU-9 Bloqueo 5/15 (P10, D-3) | Must | §4.3 |
| HU-10 Duplicado 1230/1231 (P6) | Must | §3.6 (ver Anexo A: P6 queda sustituida por la decisión del dueño) |
| HU-11 Aviso de 24 h en la Torre (P8, D-6) | Should | §6 |
| HU-12 Notas de versión | Must | §11 F9 |
| HU-13 Faltante con autorización (P7, D-1, D-2) | Must | §4 |
| **HU-14 (nueva) Facturas de días anteriores, por fecha de asignación** | Must | §2.5, §3.1, §3.4, §5, §6 |
| **HU-15 (nueva) Imprimir solo el resumen o el resumen con detalle** | Must | §2.6, §5, §6 |

Redacción del arquitecto (la confirma el dueño al aprobar):

```gherkin
# HU-14: «Si facturas asignadas de días anteriores pasan al siguiente cierre, se debe indicar
#         que son facturas de días anteriores que se están recibiendo en el cierre de hoy.»
Escenario: Cierre con facturas de varios días anteriores
  Dado que el 12/12/2026 se recibieron 30 facturas:
    25 asignadas el 12/12, 4 asignadas el 11/12 por RD$ 5,000.00 y 1 asignada el 09/12 por RD$ 1,000.00
  Cuando genero el cierre del 12/12/2026
  Entonces veo «Incluye 5 facturas de días anteriores (RD$ 6,000.00)»
  Y una línea por fecha de asignación: «09/12/2026: 1 · RD$ 1,000.00» y «11/12/2026: 4 · RD$ 5,000.00»
  Y puedo desplegar la lista: N.º de factura, fecha de asignación, mensajero y monto cobrado
  Y al guardar, el cierre conserva los subtotales y la lista de esas facturas
  Y el Historial, la reimpresión y la auditoría lo muestran
Escenario: Rehacer
  Cuando se rehace el cierre, el desglose y la lista se recalculan con los datos actuales

# HU-15: elegir al imprimir
Escenario: Imprimir desde el cierre generado
  Cuando pulso Imprimir (o Guardar e imprimir)
  Entonces elijo «Solo el resumen» (marcado por defecto) o «Resumen con el detalle de facturas de días anteriores»
  Y con detalle, el ticket añade la lista de esas facturas agrupada por fecha de asignación
Escenario: Reimprimir un cierre guardado antes de esta versión
  Dado un cierre sin la lista de facturas guardada
  Entonces se avisa de que el detalle no está disponible para ese cierre y solo se ofrece imprimir el resumen
```

---

## 2. Decisión

### 2.1 Resumen de decisiones

| # | Decisión | Por qué |
|---|---|---|
| A1 | **Versionado sin edición en sitio.** Rehacer crea una fila nueva VÁLIDA y pasa la anterior a ANULADA, con enlace en los dos sentidos. No hay `UPDATE` de importes ni `DELETE` | RN-1 y RN-3 |
| A2 | **Índice único filtrado** `UX_CIERRE_CAJA_FECHA_VALIDO (FECHA_DIA) WHERE ESTADO='V'`, más `sp_getapplock` por fecha (el filtro pasa a `ESTADO='V' AND LEGADO=0`: ver Anexo A) | Garantiza un solo VÁLIDO por día en la base. El error 51127 pasa a significar «no puede haber dos VÁLIDOS» |
| A3 | **El servidor recalcula los totales** al guardar, con la misma función que Generar. El cliente solo envía lo contado, las observaciones, el motivo, `SELLO_TOTALES` y el vigente esperado | RN-8 y RN-10. Los totales no se pueden manipular desde el navegador |
| A4 | **Auditoría en una tabla propia** de solo inserción, con el antes y el después en JSON. **No se usa `LOG_EVENTOS`** | §2.3 C |
| A5 | **El autorizador se verifica en la base** (`sp_Cierre_Caja_Autorizacion_Verificar`), en una transacción propia que se confirma antes de la operación | El intento fallido y el bloqueo quedan registrados aunque la operación falle |
| A6 | **El contador de intentos es por el nombre de usuario escrito**, exista o no | Cumple P10 sin permitir enumerar usuarios |
| A7 | **D-3:** el bloqueo tiene un código propio (51131). Cualquier otro fallo devuelve el genérico 51130 | Con A6, el bloqueo no revela si el usuario existe ni si la contraseña era correcta |
| A8 | **D-9:** los modales de autorización y de impresión son de **Bootstrap 5** | Cumplen WCAG 2.1 AA (foco, Escape, `aria-*`) |
| A9 | **Permisos nuevos** `CIERRE_CAJA` y `CIERRE_CAJA_AUTORIZAR` | Reutiliza el mecanismo de permisos existente |
| A10 | **Control de acceso en dos niveles:** `OnActionExecuting` en el controlador y, además, el permiso actual leído de la base en cada SP de escritura | Evita que la caché de 2 min deje escribir a quien ya no tiene permiso |
| A11 | **El hash no cambia** (SHA-256 sin sal) | El dueño no quiere tocar el login global. Ver el riesgo R1 |
| A12 | **«Hoy» es el día de República Dominicana (UTC-4)** y se calcula en el servidor | P13 y P4 |
| A13 | **HU-14.** Se separan los grupos «asignadas en la fecha» y «de días anteriores» (`DA.FECHA < fecha del cierre`, cualquier fecha anterior), con el desglose **por fecha de asignación**. Los subtotales se guardan en `CIERRE_CAJA` y la **lista de facturas de días anteriores** en `CIERRE_CAJA_FACTURA` (§3.4) | Reimpresión, Historial y auditoría quedan exactos |
| A14 | **Un solo render del ticket** (`Cierre_Caja_Ticket.js`), alimentado por el servidor | Hoy se dibuja en tres sitios (H12) |
| A15 | **Duplicado 1230/1231.** La 031 anula el 1231 solo si se cumplen condiciones exactas. **Sustituida: ver Anexo A** (la 031 no anula ningún cierre) | P6 y HU-10 |
| A16 | **HU-15.** El contrato de impresión lleva el parámetro `modo` con tres valores: `RESUMEN` (por defecto), `DETALLE_ANTERIORES` y `DETALLE_COMPLETO` (reservado para el #124). **Se recomienda la alternativa (a)**: guardar ya la lista de días anteriores. Para los cierres sin lista guardada se aplica la propuesta del product owner (c): avisar y ofrecer solo el resumen | §2.3 I-K, §2.6 |

### 2.2 Flujo de rehacer

```mermaid
sequenceDiagram
    participant U as Operador (navegador)
    participant C as Cierre_CajaController
    participant N as CN_Cierre_Caja
    participant S as sp_Cierre_Caja_Rehacer
    participant V as sp_Cierre_Caja_Autorizacion_Verificar
    U->>C: POST Cierre_Caja_Generar {fecha}
    C->>C: OnActionExecuting (Interno + CIERRE_CAJA o administrador; si no, 403 + ACCESO_DENEGADO)
    C->>N: Generar
    N-->>U: totales por grupo, desglose por fecha de asignación, lista de anteriores, vigente, tardías, sello, capacidades
    U->>C: POST Cierre_Caja_Rehacer {CIERRE_ID, contado, obs, motivo, sello, autorización}
    C->>N: valida el formato (motivo de 10 o más caracteres tras quitar espacios); hash de la clave SIN quitar espacios
    N->>S: EXEC
    S->>S: prevalidación (existe, es VÁLIDO, está en plazo, ejecutor activo y con permiso)
    S->>V: verificar (transacción propia, COMMIT)
    V-->>S: OK / NO_VALIDA / BLOQUEADA
    S->>S: BEGIN TRAN + applock(fecha) + vigente = CIERRE_ID + sello = recalculado
    S->>S: anula el viejo, inserta el nuevo VÁLIDO, inserta CIERRE_CAJA_FACTURA, comprueba ANT_*, escribe la auditoría
    S-->>U: {CIERRE_ID nuevo, REEMPLAZA_A_ID}
    U->>U: diálogo Imprimir (RESUMEN por defecto)
    U->>C: POST Cierre_Caja_Detalle {id, modo}
```

### 2.3 Alternativas descartadas

| Alternativa | Motivo del descarte |
|---|---|
| **A. Editar el cierre en sitio** | Rompe RN-3, y el ticket impreso dejaría de coincidir con la fila |
| **B. Unicidad solo con `UPDLOCK, HOLDLOCK`** | Un script o una vía futura podría volver a duplicar cierres |
| **C. Auditoría en `LOG_EVENTOS`** | Sus columnas son demasiado cortas, la fecha está en texto y no tiene índices ni autorizador. Además, es compartida y se puede modificar. La tabla propia permite impedir cambios por trigger, validar con `ISJSON` e indexar para el aviso de 24 h |
| **D. Verificar la contraseña en C#** | Deja una carrera entre verificar y escribir, y el contador puede saltarse con peticiones en paralelo |
| **E. Bloqueo por `USUARIO_ID`** | Permite enumerar usuarios |
| **F. Calcular los días anteriores sobre la marcha al consultar** | Los datos de origen cambian después del cierre |
| **G. Rol «Supervisor» como entidad propia** | Fuera de alcance |
| **H. Modal `swal` v1** | Ver A8 |
| **I. HU-15 (b):** sin lista guardada. «Con detalle» solo funcionaría al generar, y en las reimpresiones la opción quedaría deshabilitada con una explicación hasta el #124 | El dueño quiere el desglose por fecha y el detalle también al reimprimir. Con (b), un cierre de hoy no se podría reimprimir con detalle mañana y se perdería el detalle de los ANULADOS. Con (a) solo se añade una tabla pequeña |
| **K. HU-15 (c), propuesta del product owner:** hasta el #124, al reimprimir se avisa de que el detalle no está disponible y solo se ofrece el resumen | Como regla general tiene el mismo problema que (b). **Se adopta solo para los cierres sin lista guardada** (anteriores a la 031 o creados por el SP de compatibilidad), porque es más claro que dejar una opción deshabilitada: el diálogo no muestra la opción de detalle, muestra el aviso y deja solo «Imprimir resumen» |
| **J. Guardar ya todas las facturas del cierre** | Corresponde al #124. Queda preparado con la columna `GRUPO` y el modo `DETALLE_COMPLETO` |

### 2.4 Control de acceso (servidor y menú)
- **`PuedeOperarCierre()`** = `EsInterno() && (permisos.CIERRE_CAJA || permisos.HOME_ADMINISTRATIVO)`, como método `protected` en `BaseController`.
- **`Cierre_CajaController.OnActionExecuting`:** primero ejecuta el `base`. Si no hay `Result` y no se cumple `PuedeOperarCierre()`:
  - registra `ACCESO_DENEGADO`, como mucho 1 vez por usuario y acción cada 60 s;
  - en las vistas devuelve `_SinPermiso`;
  - en las llamadas JSON devuelve 403.
- **`Factura_ReporteController`:** `EsInterno()` en todas las acciones. En la Conciliación exige además `PuedeOperarCierre()` (S-3).
- **`_Menu.cshtml:93-114`:** el grupo solo se muestra con `CIERRE_CAJA || HOME_ADMINISTRATIVO`.
- [Seguro] Los ID de Delivery y de Cliente pueden coincidir con un `USUARIOS.CODIGO_ID`, así que **el filtro de usuario Interno en el controlador es obligatorio**.
- En «Actuar como», el ejecutor es `GetID()` y la auditoría guarda además `GetIDReal()`.

### 2.5 Facturas de días anteriores (HU-14)
- **«De días anteriores»:** `TRY_CONVERT(DATE, DA.FECHA, 103) < @DIA`, aplicado sobre el filtro de la 030 (`RECIBIDA`, `DELIVERY`, `ESTADO_FECHA = @DIA`). Incluye **cualquier fecha anterior**.
- **«Asignadas en la fecha»:** el resto. Las fechas de asignación inválidas o nulas se cuentan aquí y también en `ASIGNACION_FECHA_INVALIDA`.
- **Invariante:** la suma de los dos grupos es igual al total.
- **Por grupo:** cantidad, TOTAL, PAGO, EFECTIVO, TRANSFERENCIA y COBRADO (EF + TR).
- **Desglose por fecha de asignación:** una fila por fecha (`FECHA_ASIGNACION`, `CANTIDAD`, `TOTAL`, `COBRADO`), ordenadas de la más antigua a la más reciente.
- **Lista de facturas:** `NFACTURA`, `EMPRESA_ID`, `FECHA_ASIGNACION`, `MENSAJERO`, `TOTAL`, `PAGO`, `EFECTIVO`, `TRANSFERENCIA`, `COBRADO`.
- **Qué se guarda:**
  - `ANT_*` en `CIERRE_CAJA`;
  - la lista en `CIERRE_CAJA_FACTURA` con `GRUPO='A'`;
  - el desglose por fecha de un cierre guardado se obtiene agrupando esa tabla.
- **Cierres anteriores a la 031:** `ANT_*` queda en NULL y se muestra «—». No tienen lista.
- **Coherencia:** el SP comprueba que la lista insertada cuadra con los `ANT_*` recalculados. Si no cuadra, devuelve 51133. El sello incluye los `ANT_*`.
- **Rehacer:** recalcula todo. La lista anterior queda con el cierre ANULADO.

### 2.6 Modo de impresión (HU-15)

| Modo | En vivo | Guardado con lista (`DETALLE_GUARDADO=1`) | Sin lista (antes de la 031 o del SP de compatibilidad) |
|---|---|---|---|
| `RESUMEN` (por defecto) | Sí | Sí | Sí (única opción) |
| `DETALLE_ANTERIORES` | Sí, con la lista de Generar | Sí, desde `CIERRE_CAJA_FACTURA` | **No se ofrece (propuesta del product owner).** El diálogo muestra el aviso «El detalle de facturas no está disponible para este cierre porque se guardó antes de que el sistema conservara la lista. Puede imprimir el resumen.» y un único botón, «Imprimir resumen» |
| `DETALLE_COMPLETO` (#124) | No se muestra | No se muestra | No se muestra |

- Con 0 facturas de días anteriores, la opción con detalle imprime «No incluye facturas de días anteriores.».
- Al imprimir en vivo sin haber guardado, el ticket lleva la marca «BORRADOR · NO GUARDADO». Después de «Guardar e imprimir» siempre se usa `Cierre_Caja_Detalle`.
- El ticket con detalle incluye la sección «FACTURAS DE DÍAS ANTERIORES»:
  - una cabecera por fecha: «Asignadas el dd/mm/yyyy · n · RD$ X»;
  - debajo, las facturas: N.º · mensajero (hasta 18 caracteres) · cobrado.
- Preparación para el #124:
  - `GRUPO` admite `'D'`;
  - `DETALLE_COMPLETO` devuelve `MODO_NO_DISPONIBLE`;
  - `detalleDisponible` informa de cada modo.

---

## 3. Modelo de datos y migración 031

Archivos: `mssql_database/migrations/031_cierre_caja_autorizacion.up.sql` y `.down.sql`, en batches separados por `GO` y con las compuertas siguiendo el patrón de la 030; casos SQL en `mssql_database/tests/031_cierre_caja_autorizacion_casos.sql`.

### 3.1 `CIERRE_CAJA` (columnas nuevas)

| Columna | Tipo | Nulo | Regla | Uso |
|---|---|---|---|---|
| `FECHA_DIA` | `date` | NOT NULL tras rellenarla | `COALESCE(TRY_CONVERT(DATE,FECHA_CIERRE,103), TRY_CONVERT(DATE,FECHA_CIERRE,120))`. Si alguna fila no se puede convertir: THROW con la lista | Clave del día |
| `ESTADO` | `char(1)` | NOT NULL | DEFAULT `'V'`, CHECK `IN ('V','A')` | |
| `REEMPLAZA_A_ID`, `REEMPLAZADO_POR_ID` | `int` | NULL | FK a `CIERRE_CAJA` | Enlaces |
| `MOTIVO` | `nvarchar(500)` | NULL | | |
| `AUTORIZADO_POR_ID` | `int` | NULL | | |
| `AUTORIZACION_PROPIA` | `bit` | NULL | | |
| `FALTANTE_AUTORIZADO` | `bit` | NOT NULL | DEFAULT 0 | |
| `CREADO_EN` | `datetime2(0)` | NULL | Hora de RD | |
| `ANULADO_EN` | `datetime2(0)` | NULL | | |
| `ANULADO_POR_ID` | `int` | NULL | `0` = «Sistema (migración 031)» | |
| `ANULACION_AUTORIZADA_POR_ID` | `int` | NULL | | |
| `ANULACION_PROPIA` | `bit` | NULL | | |
| `MOTIVO_ANULACION` | `nvarchar(500)` | NULL | | |
| `ANT_CANTIDAD` | `int` | NULL | NULL = no calculado | HU-14 |
| `ANT_TOTAL`, `ANT_PAGO`, `ANT_EFECTIVO`, `ANT_TRANSFERENCIA`, `ANT_COBRADO` | `decimal(18,2)` | NULL | | HU-14 |
| `ANT_FECHA_DESDE`, `ANT_FECHA_HASTA` | `date` | NULL | | |
| `DETALLE_GUARDADO` | `bit` | NOT NULL | DEFAULT 0. Vale 1 en todo cierre creado por los SP nuevos | HU-15 |

- CHECK `CK_CIERRE_CAJA_ANULADO` y `CK_CIERRE_CAJA_FALTANTE`. Este último exige autorizador y observación de 10 o más caracteres.
- Índices `UX_CIERRE_CAJA_FECHA_VALIDO` (único, filtrado `ESTADO='V'`; con el Anexo A, `ESTADO='V' AND LEGADO=0`, más la columna `LEGADO` y el CHECK `CK_CIERRE_CAJA_LEGADO`) e `IX_CIERRE_CAJA_FECHA_DIA (FECHA_DIA, ESTADO)`.
- Trigger `TR_CIERRE_CAJA_NO_BORRAR` (`INSTEAD OF DELETE`), que lanza 51146.
- [Probable] Los índices filtrados exigen `QUOTED_IDENTIFIER ON` y `ANSI_*` (prueba S8).

### 3.2 `USUARIOS_RESTRINCIONES`
- `CIERRE_CAJA` y `CIERRE_CAJA_AUTORIZAR`: `bit NOT NULL DEFAULT 0 WITH VALUES`.
- CHECK `CIERRE_CAJA_AUTORIZAR = 0 OR CIERRE_CAJA = 1`.

### 3.3 `CIERRE_CAJA_AUDITORIA` (nueva, solo inserción)

| Columna | Tipo | Notas |
|---|---|---|
| `AUDITORIA_ID` | `bigint IDENTITY` PK | |
| `FECHA_HORA` | `datetime2(0)` NOT NULL | Hora de RD |
| `ACCION` | `varchar(30)` NOT NULL | CHECK: `CREACION`, `CREACION_FALTANTE`, `CREACION_FECHA_PASADA`, `MODIFICACION`, `ANULACION`, `INTENTO_FALLIDO`, `BLOQUEO`, `ACCESO_DENEGADO`, `RECHAZO_CONCURRENCIA`, `RECHAZO_DATOS_CAMBIARON` |
| `CIERRE_ID`, `CIERRE_NUEVO_ID` | `int` NULL | |
| `FECHA_DIA` | `date` NULL | |
| `EJECUTOR_ID`, `EJECUTOR_REAL_ID` | `int` NULL | |
| `EJECUTOR_TIPO` | `varchar(10)` NULL | |
| `AUTORIZADOR_ID` | `int` NULL | |
| `AUTORIZACION_PROPIA` | `bit` NULL | |
| `USUARIO_INDICADO` | `nvarchar(50)` NULL | Solo en intentos y bloqueos. **Nunca la contraseña ni su hash** |
| `FALTANTE` | `bit` NOT NULL DEFAULT 0 | |
| `MOTIVO`, `OBSERVACION` | `nvarchar(500)` NULL | |
| `CAMBIOS` | `nvarchar(max)` NULL | CHECK `ISJSON`; `[{"campo","antes","despues"}]` solo con los campos que cambian, incluidos los `ANT_*` |
| `DETALLE` | `nvarchar(200)` NULL | |
| `ORIGEN` | `varchar(10)` NOT NULL DEFAULT `'APP'` | |
| `ES_SEGURIDAD` | Calculada persistida | 1 para intentos, bloqueos y accesos denegados |

- Índices: `(CIERRE_ID)`, `(CIERRE_NUEVO_ID)`, `(FECHA_HORA, ACCION)` y `(EJECUTOR_ID, FECHA_HORA) WHERE ACCION='INTENTO_FALLIDO'`.
- Trigger `TR_CIERRE_CAJA_AUDITORIA_INMUTABLE` (`INSTEAD OF UPDATE, DELETE`), que lanza 51147.

### 3.4 `CIERRE_CAJA_FACTURA` (nueva, hija; HU-14 y HU-15)

| Columna | Tipo | Notas |
|---|---|---|
| `CIERRE_ID` | `int` NOT NULL | FK |
| `GRUPO` | `char(1)` NOT NULL | CHECK `IN ('A','D')`. `'A'` = días anteriores (031). `'D'` = del día, reservado para el #124 |
| `NFACTURA` | `nchar(20)` NOT NULL | |
| `EMPRESA_ID` | `int` NOT NULL | |
| `FECHA_ASIGNACION` | `date` NOT NULL | |
| `DELIVERY_ID` | `int` NULL | |
| `MENSAJERO` | `nvarchar(150)` NULL | Copia del nombre en el momento de guardar |
| `TOTAL`, `PAGO`, `EFECTIVO`, `TRANSFERENCIA`, `COBRADO` | `decimal(18,2)` NOT NULL | |

- PK `(CIERRE_ID, GRUPO, NFACTURA, EMPRESA_ID)` e índice `(CIERRE_ID, GRUPO, FECHA_ASIGNACION)`.
- Trigger `TR_CIERRE_CAJA_FACTURA_INMUTABLE`, que lanza 51147.
- [Seguro] El #124 no existe en ninguna rama (§0.2), así que esta tabla es la base sobre la que el #124 añadirá `GRUPO='D'`.
- [Probable] Volumen: unas decenas de filas por día como máximo.

### 3.5 `CIERRE_CAJA_AUTORIZACION_INTENTOS` (nueva)
- `USUARIO_CLAVE nvarchar(50)` PK con `LOWER(LTRIM(RTRIM(usuario)))`. En «Autorizo yo» se toma el `USUARIO` del ejecutor desde la base.
- `FALLIDOS int`, `BLOQUEADO_HASTA datetime2(0) NULL`, `ACTUALIZADO_EN datetime2(0)`.
- Se limpia de forma oportunista. A diferencia de la auditoría, admite DELETE.

### 3.6 Duplicado 1230/1231 (P6, HU-10)

> **Sustituida por el Anexo A (12/12/2026), por decisión del dueño.** La 031 no anula el 1231 ni ningún otro cierre; los pasos 1 a 4 siguientes y las compuertas 51303 y 51304 de esta sección ya no se aplican. Ver Anexo A.

Orden dentro del `up`: columnas, relleno de `FECHA_DIA`, duplicado, comprobación e índice.

1. Si existen el 1230 y el 1231 con fecha 11/12/2026 e importes idénticos, el 1231 pasa a `'A'` con `ANULADO_POR_ID=0` y el motivo «Duplicado del cierre N.º 1230». Se registra en la auditoría como `ANULACION`, con `ORIGEN='MIGRACION'` y el detalle «Decisión del dueño P6 (12/12/2026)».
2. Si existen pero los importes no coinciden, THROW sin cambiar nada.
3. Si no existen, no se hace nada.
4. Si queda otra fecha con más de un `'V'`, THROW con la lista y no se crea el índice.

**Gobernanza:** requiere la aprobación de este ADR, la consulta C-PRE-1 y una copia de seguridad (§10). (Ver Anexo A: C-PRE-1 pasa a ser informativa; la copia de seguridad sigue siendo obligatoria.)

### 3.7 Programación de la 031 (up)

| Objeto | Cambio |
|---|---|
| `fn_Cierre_Caja_Hoy()`, `fn_Cierre_Caja_Ahora()` | Día y hora de RD |
| `fn_Cierre_Caja_Totales(@DIA)` | **Nueva** función de tabla en línea: el filtro y las sumas de la 030, los agregados por grupo, `ANT_FECHA_DESDE/HASTA`, `ASIGNACION_FECHA_INVALIDA` y `SELLO_TOTALES` (SHA2_256 en hex de la concatenación canónica de los totales y los `ANT_*`) |
| `fn_Cierre_Caja_Anteriores(@DIA)` | **Nueva** función de tabla en línea con la lista de anteriores |
| `sp_Cierre_Caja_Generar` | ALTER: 5 conjuntos de resultados |
| `sp_Cierre_Caja_Guardar`, `_Rehacer`, `_Anular` | **Nuevos.** Guardar y Rehacer escriben `CIERRE_CAJA_FACTURA` y ponen `DETALLE_GUARDADO=1` |
| `sp_Cierre_Caja_Autorizacion_Verificar` | **Nuevo**, de uso interno |
| `sp_Cierre_Caja_Detalle` | **Nuevo**, con `@MODO` |
| `sp_Cierre_Caja_Auditoria_Listar`, `_Acceso_Denegado` | **Nuevos** |
| `sp_Cierre_Caja_Insertar` | ALTER **de compatibilidad** para la ventana de despliegue: rellena `FECHA_DIA`, pone `ESTADO='V'` y `DETALLE_GUARDADO=0`, y aplica 51127 contando solo los VÁLIDOS. Se elimina más adelante (R9) |
| `sp_Cierre_Caja_Listar_Por_Rango` | ALTER: `@ESTADO='V'`, filtro por `FECHA_DIA`, columnas nuevas y un segundo conjunto con indicadores solo de VÁLIDOS |
| `sp_Factura_Reporte_Conciliacion_Pagos` | ALTER: solo VÁLIDOS, más campos nuevos y `DETALLE_GUARDADO` |
| `sp_Dashboard_Administrativo` | ALTER a partir de la versión de `development`: `CIERRE_AYER` solo con VÁLIDOS, más `CIERRES_CAMBIADOS_24H` y `FALTANTES_AUTORIZADOS_24H` |
| `sp_Usuarios_Restricciones`, `_Consultar`, `_Insertar`, `_Modificar` | Las 2 banderas. En Insertar y Modificar son opcionales (NULL = conservar el valor), se respeta la dependencia y se escribe en `LOG_EVENTOS` |

### 3.8 Down (031)
- **Compuerta de datos:** si hay auditoría `ORIGEN='APP'` de acciones de cambio, THROW; antes hay que exportarla y que el dueño decida.
- Se eliminan los triggers, los índices y restricciones, las 3 tablas nuevas, los SP y funciones nuevos y las columnas añadidas.
- Se restauran exactamente los `Tests/Referencias/<sp>.pre031.sql`.
- Riesgo aceptado: se pierde el estado ANULADO del 1231. (Ver Anexo A: la 031 ya no anula el 1231, así que este riesgo desaparece; el down quita además la columna `LEGADO`.)

---

## 4. Reglas de autorización (pseudocódigo)

### 4.1 Términos
```
HOY        = fn_Cierre_Caja_Hoy()          -- día de RD, nunca del cliente
DIAS       = DATEDIFF(day, FECHA_DIA, HOY)
FALTANTE   = ROUND(FISICO_TOTAL - TOTAL_RECOLECTADO, 2) < 0      -- con los totales recalculados
TEXTO_OK(t)= LEN(LTRIM(RTRIM(t))) BETWEEN 10 AND 500             -- P11 y D-2
ES_ADMIN(u)= u.ACTIVO = 1 AND r.HOME_ADMINISTRATIVO = 1
ES_SUP(u)  = u.ACTIVO = 1 AND (r.CIERRE_CAJA_AUTORIZAR = 1 OR r.HOME_ADMINISTRATIVO = 1)
PUEDE_OPERAR(e) = e.ACTIVO = 1 AND (r.CIERRE_CAJA = 1 OR r.HOME_ADMINISTRATIVO = 1)
NIVEL(DIAS) = DIAS = 0 ? 'SUPERVISOR' : 'ADMIN'                  -- P4, P5 y D-1
```

### 4.2 Por operación
```
PREVALIDAR(e, fecha):                     -- no bloquea ni consume intentos
  si no PUEDE_OPERAR(e) -> 51136
  si DIAS < 0 -> 51139
  si DIAS > 31 -> 51134

GUARDAR(e, fecha, contado, obs, motivo?, sello, aut?):
  PREVALIDAR
  t = fn_Cierre_Caja_Totales(fecha)
  si t.CANTIDAD = 0 -> 51140
  falt = FALTANTE(t, contado)
  requiere = DIAS > 0 OR falt
  si DIAS > 0 y no TEXTO_OK(motivo) -> 51137
  si falt y no TEXTO_OK(obs) -> 51138
  si requiere y no hay aut -> 51141
  si requiere: VERIFICAR(e, aut, NIVEL(DIAS))      -- 51130 / 51131; el intento ya quedó confirmado
  (si no requiere autorización, las credenciales recibidas se ignoran: no se verifican ni cuentan)
  TRAN:
    applock('CIERRE_CAJA|' + fecha)
    si hay un VÁLIDO -> RECHAZO_CONCURRENCIA; 51127
    si el sello recalculado <> sello -> RECHAZO_DATOS_CAMBIARON; 51133
    INSERT de la fila V (totales del servidor, ANT_*, DETALLE_GUARDADO = 1)
    INSERT de CIERRE_CAJA_FACTURA con fn_Cierre_Caja_Anteriores(fecha) y GRUPO = 'A'
    si COUNT o SUM(COBRADO) <> ANT_* -> 51133 (ROLLBACK)
    auditoría: CREACION_FECHA_PASADA | CREACION_FALTANTE | CREACION
  COMMIT

REHACER(e, cierreId, contado, obs, motivo, sello, aut, fechaCliente?):
  c = CIERRE(cierreId) (51143)
  si fechaCliente <> c.FECHA_DIA -> 51144
  PREVALIDAR
  si c.ESTADO = 'A': si tiene reemplazo -> 51132 (nombre y hora), si no -> 51135
  si hay más de un VÁLIDO en la fecha -> 51142
  si no TEXTO_OK(motivo) -> 51137
  t = recálculo
  si t.CANTIDAD = 0 -> 51140
  si falt y no TEXTO_OK(obs) -> 51138
  VERIFICAR(e, aut, NIVEL(DIAS))
  TRAN:
    applock
    si el vigente <> cierreId -> 51132 (+ auditoría)
    si el sello no coincide -> 51133 (+ auditoría)
    UPDATE de c a 'A'; INSERT del nuevo V con REEMPLAZA_A_ID; se enlaza REEMPLAZADO_POR_ID
    CIERRE_CAJA_FACTURA del nuevo + comprobación
    auditoría MODIFICACION (CAMBIOS, también de los ANT_*)
  COMMIT

ANULAR(e, cierreId, motivo, aut):
  c (51143); PREVALIDAR
  si c.ESTADO = 'A' -> 51135
  si no TEXTO_OK(motivo) -> 51137
  VERIFICAR(e, aut, NIVEL(DIAS))
  TRAN: applock; relectura con UPDLOCK (51135); 'A' sin reemplazo; auditoría ANULACION
  COMMIT
```

### 4.3 Verificación del autorizador
```
nombre = @PROPIA ? USUARIO del ejecutor (desde la base) : @USUARIO
clave  = LOWER(LTRIM(RTRIM(nombre)))       -- se normaliza el usuario, NUNCA la contraseña
si clave = '' -> RESULTADO 1, sin contar intento
[S-1] si el ejecutor acumula 10 o más INTENTO_FALLIDO en 15 min -> RESULTADO 2 (auditoría BLOQUEO, DETALLE 'ejecutor')
BEGIN TRAN
  fila = intentos[clave] WITH (UPDLOCK, HOLDLOCK)   -- se crea si no existe
  si el bloqueo venció -> FALLIDOS = 0
  si sigue bloqueado -> RESULTADO 2; auditoría; COMMIT; RETURN
  ok = exactamente 1 fila en USUARIOS con ese USUARIO
       Y CLAVE = hash Y ACTIVO = 1
       Y (@NIVEL = 'ADMIN' ? ES_ADMIN : ES_SUP)
  si ok: FALLIDOS = 0; RESULTADO 0
  si no: FALLIDOS += 1; auditoría INTENTO_FALLIDO
         si FALLIDOS >= 5: bloqueo de 15 min; auditoría BLOQUEO; RESULTADO 2
         si no: RESULTADO 1
COMMIT
```
- «Autorizo yo» equivale a escribir el propio usuario y solo es válido si el ejecutor tiene el nivel exigido. Stiven siempre recibe 51130.
- Un administrador puede autorizar sus propias operaciones (S-2).
- Nunca autorizan usuarios Delivery ni Empresa.
- Si hay usuarios duplicados (H7), se rechaza.
- Cualquier fallo suma al contador del nombre escrito.
- El hash se copia en una variable local.

---

## 5. Contratos

Se sigue la convención de `BaseController.ErrorJson`:
- éxito: `{ success:true, data }`;
- error de negocio: HTTP 200 con `{ success:false, codigo, message, ...datos }`;
- sin permiso: 403 sin cuerpo;
- error técnico: mensaje genérico.

### 5.1 Procedimientos almacenados

| SP | Parámetros | Devuelve |
|---|---|---|
| `sp_Cierre_Caja_Generar` | `@FECHA varchar(10)` | **RS1** totales actuales + `DIA_*`, `ANT_*` (CANTIDAD, TOTAL, PAGO, EFECTIVO, TRANSFERENCIA, COBRADO), `ANT_FECHA_DESDE/HASTA`, `ASIGNACION_FECHA_INVALIDA`, `SELLO_TOTALES`, `HOY`. **RS2** desglose por fecha de asignación. **RS3** lista de anteriores. **RS4** válidos de la fecha con nombres. **RS5** último anulado sin reemplazo. THROW 51110 |
| `sp_Cierre_Caja_Guardar` | `@FECHA`, `@FISICO_EFECTIVO`, `@FISICO_TRANSFERENCIA`, `@OBSERVACIONES = NULL`, `@MOTIVO = NULL`, `@SELLO_TOTALES char(64)`, `@EJECUTOR_ID`, `@EJECUTOR_REAL_ID`, `@AUT_PROPIA bit = 0`, `@AUT_USUARIO nvarchar(50) = NULL`, `@AUT_CLAVE_HASH char(64) = NULL` | `CIERRE_ID`, `FALTANTE_AUTORIZADO`. THROW 51110, 51127, 51130, 51131, 51133, 51134, 51136-51141 |
| `sp_Cierre_Caja_Rehacer` | `@CIERRE_ID`, `@FECHA = NULL`, contado, observaciones, `@MOTIVO`, `@SELLO_TOTALES`, ejecutor y autorización | `CIERRE_ID`, `REEMPLAZA_A_ID`. THROW 51130-51138, 51140, 51142-51144 |
| `sp_Cierre_Caja_Anular` | `@CIERRE_ID`, `@MOTIVO`, ejecutor y autorización | `CIERRE_ID`, `FECHA_CIERRE`. THROW 51130, 51131, 51134-51137, 51143 |
| `sp_Cierre_Caja_Listar_Por_Rango` | `@FECHA_DESDE`, `@FECHA_HASTA`, `@ESTADO char(1)='V'` | **RS1** filas (actuales + estado, enlaces, `FALTANTE_AUTORIZADO`, `AUTORIZO_NOMBRE`, anulación, `ANT_CANTIDAD`, `ANT_COBRADO`, `DETALLE_GUARDADO`, `DUPLICADO`, `FECHA_DIA`). **RS2** indicadores de VÁLIDOS |
| `sp_Cierre_Caja_Detalle` | `@CIERRE_ID`, `@MODO varchar(20)='RESUMEN'` | **RS1** fila + nombres + `DETALLE_GUARDADO`. **RS2** desglose por fecha (vacío sin lista). **RS3** lista, solo con `DETALLE_ANTERIORES`. `DETALLE_ANTERIORES` sin lista → 51149. `DETALLE_COMPLETO` → 51148. No existe → 51143 |
| `sp_Cierre_Caja_Auditoria_Listar` | `@CIERRE_ID`, `@INCLUIR_SEGURIDAD bit` | Cadena con CTE recursiva (`MAXRECURSION 100`) |
| `sp_Cierre_Caja_Auditoria_Acceso_Denegado` | `@USUARIO_ID`, `@TIPO`, `@ACCION_HTTP` | — |

### 5.2 Endpoints (`Cierre_CajaController`, detrás de §2.4)

| Método y ruta | Request | Response `data` |
|---|---|---|
| `GET Cierre_Caja`, `GET Historial` | — | Vista o `_SinPermiso` |
| `POST Cierre_Caja_Generar` | `{ fecha }` | `{ fecha, hoy, dias, dentroPlazo, totales, grupos:{delDia, anteriores}, anterioresPorFecha:[{fechaAsignacion,cantidad,total,cobrado}], anteriores:[{nfactura,fechaAsignacion,mensajero,cobrado}], selloTotales, vigente, validos, anuladoSinReemplazoId, tardias, capacidades }` |
| `POST Cierre_Caja_Guardar` | `{ fecha, fisicoEfectivo, fisicoTransferencia, observaciones, motivo?, selloTotales, autorizacion? }` | `{ cierreId, faltanteAutorizado }` |
| `POST Cierre_Caja_Rehacer` | `{ cierreId, fecha, fisicoEfectivo, fisicoTransferencia, observaciones, motivo, selloTotales, autorizacion }` | `{ cierreId, reemplazaA }` |
| `POST Cierre_Caja_Anular` | `{ cierreId, motivo, autorizacion }` | `{ cierreId, fecha }` |
| `GET Cierre_Caja_Historial` | `?desde&hasta&estado=V\|A\|T` | `{ filas, indicadores }` |
| `POST Cierre_Caja_Detalle` (**contrato de impresión**) | `{ cierreId, modo: "RESUMEN"\|"DETALLE_ANTERIORES"\|"DETALLE_COMPLETO" }`. Si no se envía `modo`, vale `RESUMEN` | `{ cierre, anterioresPorFecha, facturas\|null, modo, detalleDisponible:{resumen:true, anteriores:bool, completo:false}, motivoNoDisponible }`. Un modo desconocido devuelve `VALIDACION` |
| `POST Cierre_Caja_Auditoria` | `{ cierreId }` | Lista. 403 si el usuario no puede autorizar ni es administrador (D-5). La auditoría de seguridad solo para administradores (P12) |
| `POST Factura_Reporte/ObtenerReporteConciliacionPagos` | Igual que ahora | Solo válidos + campos nuevos |
| `GET Dashboard/Datos` | Igual que ahora | 2 contadores nuevos (0 si el usuario no es administrador) |

```json
{ "autorizacion": { "type": "object", "required": ["propia", "clave"],
    "properties": { "propia": {"type":"boolean"}, "usuario": {"type":"string","maxLength":50},
                    "clave": {"type":"string","minLength":1,"maxLength":128} },
    "if": {"properties":{"propia":{"const":false}}}, "then": {"required":["usuario"]} },
  "modoImpresion": { "type": "string", "enum": ["RESUMEN","DETALLE_ANTERIORES","DETALLE_COMPLETO"], "default": "RESUMEN" } }
```

Límites de los campos:
- `motivo` y `observaciones`: de 0 a 500 caracteres. El mínimo de 10 se cuenta sin espacios al principio ni al final.
- Montos: 0 o más, con 2 decimales.
- `fecha`: `dd/mm/yyyy`.

### 5.3 Códigos de error

| THROW | `codigo` | Texto para el usuario |
|---|---|---|
| 51110 | `VALIDACION` | «La fecha del cierre no es válida.» |
| 51127 | `REGLA` | «Ya existe un cierre válido para el dd/mm/yyyy. Vuelva a generarlo.» |
| 51130 | `AUTORIZACION_NO_VALIDA` | «Autorización no válida. Revise el usuario y la contraseña.» |
| 51131 | `AUTORIZACION_BLOQUEADA` | «Demasiados intentos fallidos con este usuario. Espere 15 minutos o pida a otra persona que autorice.» |
| 51132 | `CONCURRENCIA` | «Este cierre ya fue modificado por {nombre} a las {hh:mm}. Vuelva a generarlo.» |
| 51133 | `DATOS_CAMBIARON` | «Los datos cambiaron desde que generó el cierre. Vuelva a generarlo.» |
| 51134 | `FUERA_PLAZO` | «Este cierre tiene más de 31 días y ya no se puede cambiar.» Al crear: «Esta fecha tiene más de 31 días. Ya no se puede crear su cierre.» |
| 51135 | `YA_ANULADO` | «Este cierre ya está anulado. Vuelva a generar la fecha para ver el cierre vigente.» |
| 51136 | `SIN_PERMISO` | «No tiene permiso para hacer esto. Pida acceso a un administrador.» |
| 51137 | `MOTIVO_CORTO` | «El motivo debe tener al menos 10 caracteres.» |
| 51138 | `OBSERVACION_FALTANTE` | «Explique la causa del faltante en las observaciones (mínimo 10 caracteres).» |
| 51139 | `FECHA_FUTURA` | «No se puede generar el cierre de una fecha futura.» |
| 51140 | `SIN_FACTURAS` | «No se puede guardar un cierre sin facturas.» |
| 51141 | `REQUIERE_AUTORIZACION` | «Este cierre necesita autorización (faltante o día anterior).» |
| 51142 | `DUPLICADO_PENDIENTE` | «Hay más de un cierre válido para esta fecha. Anule el que sobra antes de rehacerlo.» |
| 51143 | `NO_ENCONTRADO` | «El cierre indicado no existe.» |
| 51144 | `FECHA_NO_EDITABLE` | «La fecha del cierre no se puede cambiar.» |
| 51145 | `MONTO_INVALIDO` | «Los montos contados no pueden ser negativos.» |
| 51146 | `REGLA` | «Los cierres de caja no se borran; se anulan.» |
| 51147 | `REGLA` | «La auditoría y el detalle de cierres no se pueden modificar ni borrar.» |
| 51148 | `MODO_NO_DISPONIBLE` | «La impresión con todas las facturas del cierre todavía no está disponible.» |
| 51149 | `DETALLE_NO_GUARDADO` | «El detalle de facturas no está disponible para este cierre porque se guardó antes de que el sistema conservara la lista. Puede imprimir el resumen.» |

`CodigoDeNumero` añade los códigos 51130-51145, 51148 y 51149. Los códigos 51127, 51146 y 51147 siguen como `REGLA`. Para 51132, el nombre y la hora se envían con un separador estable y la capa de datos los convierte en datos de la respuesta.

---

## 6. Interfaz

### Cierre de caja
- Avisos B-*, modo Rehacer y capacidades, según la UX §4.1.
- El calendario no permite fechas futuras (`maxDate: 0`).
- Con un cierre vigente, los datos guardados se muestran en `readonly` y Guardar queda deshabilitado.
- **HU-14:** un bloque `alert alert-info` con:
  - el texto «Incluye {n} factura(s) de días anteriores (RD$ {cobrado})»;
  - **una línea por fecha de asignación**: «Asignadas el {dd/mm/yyyy}: {n} · RD$ {cobrado}»;
  - el botón «Ver facturas», un collapse accesible que despliega una tabla `table-sm` con caption oculto y las columnas N.º, Asignada el, Mensajero y Cobrado;
  - en la Lectura Teórica, las líneas por grupo. En Rehacer, el valor anterior sale del vigente, o «—» si no lo hay.

### Diálogo «Imprimir cierre» (HU-15, Bootstrap)
- `fieldset` con la leyenda «¿Qué desea imprimir?» y dos opciones: «Solo el resumen» (**por defecto**) y «Resumen con el detalle de facturas de días anteriores».
- Si el cierre no tiene la lista guardada (`detalleDisponible.anteriores=false`), se aplica la propuesta del product owner: no se muestran las opciones, sino el aviso de 51149 y un único botón, «Imprimir resumen».
- Se abre desde:
  - Imprimir, Guardar e imprimir y Reimprimir (Cierre de caja);
  - N.º y Reimprimir (Historial);
  - el ticket de la Conciliación.
- La elección no se recuerda entre impresiones.
- `DETALLE_COMPLETO` no se muestra.

### Ticket
- Render único con:
  - marcas ANULADO, MODIFICADO y FALTANTE AUTORIZADO;
  - «CIERRE N.º»;
  - firmas con nombre (D-4);
  - bloque «DE DÍAS ANTERIORES: {n} factura(s) · RD$» con **una línea por fecha de asignación**;
  - la sección de detalle de §2.6, solo si se elige;
  - la marca BORRADOR en las impresiones en vivo.

### Otras pantallas
- **Modal de autorización:** según la UX §4.2. La contraseña no se recorta y usa `autocomplete="current-password"`. Con el error de bloqueo, el botón se deshabilita.
- **Historial:**
  - filtro de estado;
  - D-10 («Válido · Cerrado»);
  - columna «Días ant.»;
  - indicadores del servidor;
  - contraste;
  - detalle con pestañas (D-5).
- **Torre:** dos avisos (P8, D-6). `CIERRE_AYER` solo cuenta los válidos.
- **Permisos:**
  - `label for`;
  - dependencia entre los dos permisos;
  - `data-excluir-marcar-todo` (D-7);
  - el grupo solo es editable por un administrador (y lo comprueba el servidor).
- **Stack visual:** Bootstrap 5.3 y Font Awesome, que ya están cargados. **No se autoriza ninguna dependencia nueva.**

---

## 7. Seguridad

| Tema | Medida |
|---|---|
| Acceso | §2.4, en el controlador, el menú y los SP (con el permiso actual) |
| Autorizador | §4.3: solo `USUARIOS`, activo, único, con facultad según el plazo y bloqueo 5/15 por nombre, más [S-1] |
| Enumeración de usuarios | Un solo mensaje y un bloqueo idéntico para nombres que no existen |
| Contraseña | Solo por POST, sin recortar espacios. Solo se trata su hash. No aparece en logs, excepciones, `LOG_EVENTOS` ni la auditoría. En el SP se copia a una variable local. En la interfaz se borra tras usarla |
| Hash | Sin cambios (R1) |
| Entradas | Se validan en CN y otra vez en el SP. El servidor calcula los totales y la lista. `modo` solo admite los valores de la lista |
| Detalle de facturas | Detrás de §2.4. Solo contiene N.º, mensajero y montos |
| CSRF | [Probable] Sin token antiforgery (H19). Se abre un issue transversal (R7) |
| Integridad | Índice único filtrado, 3 triggers y restricciones CHECK |
| Gobernanza nivel 3 | La anulación del 1231 requiere aprobación, C-PRE-1 y copia de seguridad (ver Anexo A: la 031 ya no anula nada; sigue siendo obligatoria la copia de seguridad). P9 se aplica con un script con confirmación. Sin gastos |

---

## 8. Cambios por capa y archivo

**Base de datos:**
- migración 031 (up y down) y sus casos;
- script `031_permisos_cierre_iniciales.sql`;
- volcados UTF-16, incluidas las 3 tablas nuevas;
- `Tests/Referencias/*.pre031.sql`.

**CapaEntidad:**
- `Cierre_Caja` y su DTO;
- clases nuevas `Cierre_Caja_Generacion`, `Cierre_Caja_Anterior_Fecha`, `Cierre_Caja_Factura`, `Cierre_Caja_Autorizacion`, `Cierre_Caja_Solicitud`, `Cierre_Caja_Impresion` y `Cierre_Caja_Auditoria`, más `ModoImpresion`;
- permisos en `Usuario_Restricciones` y en la entidad de usuario;
- códigos de error en `ReglaNegocioException`;
- contadores en `Dashboard_Administrativo`.

**CapaDatos:**
- `CD_Cierre_Caja`:
  - Generar (5 conjuntos de resultados);
  - Guardar, Rehacer y Anular;
  - Detalle (id, modo);
  - auditoría;
  - acceso denegado;
  - listado (2 conjuntos);
  - traducción de errores.
- Se retira `Buscar_Id_Por_Fecha`.
- `CD_Usuario`: las nuevas banderas de permiso.

**CapaNegocio:**
- `ReglasCierre`: `DiasAtras`, `DentroPlazo`, `NivelRequerido`, `TextoValido`, `EsFaltante`, `PuedeAutorizarseASiMismo`, `Capacidades`, `HoyRD`, `ModoValido`, `DetalleDisponible` y `AgruparPorFechaAsignacion`.
- La contraseña se convierte a hash sin recortar espacios.
- En `CN_Usuarios`, las banderas van a NULL si quien guarda no es administrador.

**CapaPresentacionAdmin:**
- Controladores:
  - `Cierre_Caja`, `Factura_Reporte`, `Dashboard` y `Usuario`;
  - `BaseController.PuedeOperarCierre`.
- Vistas:
  - `_Menu`;
  - `_ConfiguracionRutas`;
  - `Cierre_Caja.cshtml`;
  - partials nuevos `_Cierre_Caja_Autorizacion.cshtml` y `_Cierre_Caja_Imprimir_Opciones.cshtml`;
  - Historial (dejar una sola copia);
  - `_Cierre_Caja_Imprimir.cshtml`;
  - `_Usuario_Procesos.cshtml`.
- JS:
  - `Cierre_Caja.js` y `Cierre_Caja_Historial.js`: corregir H11 y quitar las copias del ticket;
  - `Conciliacion_Pago.js`: render único, sin tocar las líneas 248-250;
  - `Dashboard.js`, `Global.js` y `Usuario.js`.
- **JS nuevos (UMD):**
  - `Cierre_Caja_Reglas.js`;
  - `Cierre_Caja_Ticket.js`: `armarModelo(datos, {modo, enVivo})` puro, más `imprimir`;
  - `Cierre_Caja_Autorizacion.js`;
  - `Cierre_Caja_Impresion.js`: diálogo de modo, con «Solo el resumen» por defecto y el aviso con «Imprimir resumen» cuando no hay lista.
- Novedades: `Notas_Version.js`, `Tutor.js`, README y tests.

**CI:** `Tests/CierreCaja` en `csc` y en `node --test`.

---

## 9. Plan de pruebas

### 9.1 Unitarias C# (`Tests/CierreCaja`)
- **U1** `NivelRequerido` en tabla: días 0, 1, 31, 32 y -1, con y sin faltante.
- **U2** `TextoValido`: 9 y 10 caracteres sin contar los espacios de los extremos, 501 y NULL.
- **U3** `EsFaltante` con redondeo: -0.004 no es faltante y -0.01 sí.
- **U4** `PuedeAutorizarseASiMismo` con los perfiles de Stiven, Kelvin y un administrador.
- **U5** La contraseña no se recorta.
- **U6** `CodigoDeNumero` para 51127 y del 51130 al 51149.
- **U7** `HoyRD`.
- **U8** Capacidades.
- **U9** `AgruparPorFechaAsignacion`: varias fechas ordenadas, suma igual a `ANT_*` y lista vacía.
- **U10** `DetalleDisponible`: sin lista → solo RESUMEN y mensaje 51149; con lista → los dos modos; `DETALLE_COMPLETO` → nunca; modo desconocido → VALIDACION.

### 9.2 Estructurales
- **S1-S3:** control de acceso en los dos controladores y en el menú.
- **S4:** migración 031 up: columnas, índice filtrado, 3 triggers, CHECK de `GRUPO`, compuertas, y THROW dentro del rango y con código.
- **S5:** down exacto, con compuerta.
- **S6:** `fn_Cierre_Caja_Totales` conserva el filtro de la 030 y usa `DA.FECHA < @DIA`, no el día anterior fijo.
- **S7:** los consumidores solo leen cierres VÁLIDOS.
- **S8:** SET options.
- **S9:** contraseña sin recortar, sin log y sin GET.
- **S10:** H11.
- **S11:** un solo render del ticket.
- **S12:** permisos.
- **S13:** toda impresión pasa por `Cierre_Caja_Impresion`.

### 9.3 Node
- **J1:** paridad de reglas entre C# y JS.
- **J2:** `armarModelo` en todos los casos:
  - original, ANULADO, MODIFICADO y FALTANTE AUTORIZADO;
  - D-4;
  - bloque con una línea por fecha;
  - `DETALLE_ANTERIORES` agrupado por fecha;
  - RESUMEN sin detalle;
  - BORRADOR;
  - 0 anteriores.
- **J3:** textos en singular y plural.
- **J4:** `marcarTodos` excluye «Autorizar».
- **J5:** modal de autorización.
- **J6:** diálogo de impresión: por defecto, resumen; sin lista, aviso y solo «Imprimir resumen»; el modo elegido llega a `Cierre_Caja_Detalle`.

### 9.4 Casos SQL (LocalDB, up/down/up)

| Caso | Resultado esperado |
|---|---|
| C1 | Crear hoy sin faltante: no pide autorización. Auditoría CREACION |
| C2 | Faltante sin autorización: 51141. Observación de 9 caracteres: 51138 |
| C3 | Faltante autorizado por un supervisor: `FALTANTE_AUTORIZADO=1` |
| C4 | Fecha pasada: un supervisor recibe 51130 y el intento queda registrado; un administrador puede |
| C5 | 32 días: 51134. Fecha futura: 51139 |
| C6 | Rehacer: un solo V, enlaces correctos y JSON con lo que cambió |
| C7 | Concurrencia: 51132 con nombre y hora; no cuenta como intento fallido |
| C8 | Sello antiguo: 51133 |
| C9 | Bloqueo 5/15: vencimiento y puesta a 0 tras un acierto |
| C10 | Usuario inexistente: también se bloquea |
| C11 | Usuario inactivo o duplicado: 51130 |
| C12 | Stiven se autoriza a sí mismo: 51130. Kelvin: OK |
| C13 | Anular. Anular de nuevo: 51135. Efecto en `CIERRE_AYER` |
| C14 | Triggers sobre `CIERRE_CAJA` y la auditoría |
| C15 | Índice único |
| **C16** | Facturas de D-3 (1) y D-1 (3), y de D (2):<br>• `ANT_CANTIDAD=4`, `DIA_CANTIDAD=2`;<br>• RS2 con 2 filas;<br>• RS3 con 4 filas y el mensajero.<br>Al guardar: `ANT_*`, 4 filas `GRUPO='A'` y `DETALLE_GUARDADO=1`.<br>Al rehacer tras una de D-5: 5 filas y `ANT_FECHA_DESDE=D-5`; el anulado conserva sus 4 |
| C17 | Duplicado en la migración: iguales, distintos y otra fecha (ver Anexo A: se sustituye por los casos L1-L6) |
| C18 | Conciliación e Historial solo con cierres válidos |
| C19 | Dashboard: ventana de 24 h |
| C20 | Permiso leído en el momento |
| C21 | Compatibilidad: `DETALLE_GUARDADO=0` |
| C22 | [S-1] |
| **C23** | `sp_Cierre_Caja_Detalle`: RESUMEN, DETALLE_ANTERIORES, sin lista → 51149, COMPLETO → 51148 |
| **C24** | `CIERRE_CAJA_FACTURA` no se puede modificar: 51147 |
| **C25** | La lista y `ANT_*` no cuadran (simulado): 51133 |

### 9.5 Integración manual
- **M1** Delivery y Cliente reciben 403 en todas las llamadas.
- **M2** Un Interno sin permiso no ve el módulo.
- **M3** Flujos con los perfiles de Stiven, Kelvin y un administrador, impresos en una térmica de 80 mm.
- **M4** Bloqueo de 15 min.
- **M5** Dos pestañas a la vez.
- **M6** HU-14 con 2 o más fechas reales.
- **M7** Torre.
- **M8** Permisos.
- **M9** Accesibilidad de los dos modales.
- **M10** HU-15:
  - los dos modos, en vivo y desde el Historial;
  - un cierre anterior a la 031 con el aviso y solo «Imprimir resumen»;
  - un ticket con unas 30 facturas.

---

## 10. Despliegue y asignación de permisos (P9)

### Consultas previas (solo lectura, en producción)
- **C-PRE-1:** fechas con más de un cierre. Se espera solo el 11/12, con 1230 y 1231 iguales. (Ver Anexo A: ya no es un bloqueo, solo información; el resultado real son 36 fechas.)
- **C-PRE-2:** fechas que no se pueden convertir. Se espera 0.
- **C-PRE-3:** candidatos de P9:
  ```sql
  SELECT U.CODIGO_ID, U.USUARIO, U.NOMBRE, U.ACTIVO, R.HOME_ADMINISTRATIVO
  FROM USUARIOS U LEFT JOIN USUARIOS_RESTRINCIONES R ON R.USUARIO_ID = U.CODIGO_ID
  WHERE UPPER(LTRIM(RTRIM(U.NOMBRE))) IN (N'JOSE STIVEN HERNANDEZ PEREZ', N'KELVIN DE LOS SANTOS', N'GEBOART DEV')
  ```
  El dueño confirma el inicio de sesión de cada uno. **No se fijan los ID a ciegas.**
- **C-PRE-4:** administradores activos.

### Script `031_permisos_cierre_iniciales.sql`
- Va fuera de las migraciones.
- Recibe `@USUARIO_STIVEN`, `@USUARIO_KELVIN`, `@USUARIO_GEBOART` y `@CONFIRMAR=0`. Con 0 solo muestra lo que haría.
- Con 1, en una sola transacción:
  - cada usuario debe corresponder a exactamente 1 fila activa con restricciones; si no, THROW;
  - **si Stiven es administrador, THROW**, porque contradice P9;
  - deja Stiven en 1/0 y Kelvin y GeboArt en 1/1;
  - escribe `LOG_EVENTOS`.
- Los cambios se ven en 2 minutos como máximo.

### Orden
1. Trabajar en `fix/122-cierre-caja-unico`, rebasada o recreada desde `development` (o en una rama nueva vinculada al #122). Hacer la PR a `development` con QA y revisión aprobados. Pasar a `production` solo desde `development`.
2. Ejecutar C-PRE-1 a C-PRE-4 y obtener la confirmación del dueño. (Ver Anexo A: C-PRE-1 es informativa y sirve de referencia para comprobar el marcado `LEGADO`.)
3. **Hacer una copia de seguridad completa.**
4. Desplegar **después de guardar el cierre del día**.
5. CI: migración 031 y luego la app. [Probable] El mismo flujo aplica la migración y publica; backend-dev lo confirma. Mientras tanto, la app anterior sigue funcionando gracias a la compatibilidad.
6. **Ejecutar en seguida** el script de P9: primero con 0 y después con 1.
7. Pruebas de humo:
   - Stiven no puede autorizarse a sí mismo; Kelvin sí autoriza;
   - Delivery recibe 403;
   - el 1231 aparece anulado y la Conciliación del 11/12 muestra un solo cierre (ver Anexo A: ahora el 1230 y el 1231 siguen VÁLIDOS, con la insignia de duplicado anterior, y la Conciliación del 11/12 muestra los dos como antes);
   - impresión en los dos modos;
   - un cierre antiguo muestra el aviso y solo el resumen.
8. Comprobar que quedan 0 fechas con más de un cierre válido. (Ver Anexo A: 0 fechas con más de un cierre válido **no legado**.)

### Reversión
- `down` de la 031 y volver a la app anterior, solo antes de usar las funciones nuevas.
- Después de usarlas, la compuerta lo impide y decide el dueño.

---

## 11. Tareas

### backend-dev
- **B0** Preparar la rama `fix/122-cierre-caja-unico`:
  - hacer `git fetch origin` y rebasarla o recrearla desde `origin/development` (v2.11.11), o crear una rama nueva vinculada al #122;
  - antes de crear el archivo, comprobar de nuevo que `031_` sigue libre en todas las ramas remotas (el orquestador lo confirmó el 12/12/2026).
- **B1** Guardar `Tests/Referencias/*.pre031.sql` a partir de `development`.
- **B2** Migración 031 up y down (§3).
- **B3** Funciones de hoy y ahora, Totales (grupos, `DA.FECHA < @DIA`, sello) y Anteriores.
- **B4** Guardar, Rehacer, Anular y Verificar (§4), con `CIERRE_CAJA_FACTURA` y la comprobación de los `ANT_*`.
- **B5** SP de lectura: Generar (5 conjuntos), Detalle con `@MODO`, auditoría, listado, conciliación, dashboard y usuarios.
- **B6** Script de P9.
- **B7** CapaEntidad y CapaDatos.
- **B8** CapaNegocio: `ReglasCierre`, modo de impresión y agrupación. La contraseña no se recorta ni se registra.
- **B9** Controladores (§2.4 y §5.2), con el contrato de impresión.
- **B10** Volcados.
- **B11** Pruebas U1-U10, S1-S9 y C1-C25, y el CI.

### frontend-dev
- **F1** Corregir H11, los datos guardados al generar y `maxDate`.
- **F2** `Cierre_Caja_Reglas.js`, los avisos B-* y el modo Rehacer.
- **F3** `Cierre_Caja_Ticket.js` (render único con marcas, D-4, líneas por fecha, detalle y BORRADOR) y eliminar las 3 copias.
- **F4** Modal de autorización.
- **F5** Historial.
- **F6** **HU-14:** bloque con líneas por fecha, lista desplegable y grupos, también en Rehacer.
- **F7** **HU-15:** `Cierre_Caja_Impresion.js` y `_Cierre_Caja_Imprimir_Opciones.cshtml` en las 3 pantallas:
  - por defecto, resumen;
  - si no hay lista guardada, el aviso y solo «Imprimir resumen» (propuesta del product owner);
  - `DETALLE_COMPLETO` no se muestra.
- **F8** Torre y permisos.
- **F9** Novedades: solo para Internos, que incluyan días anteriores e impresión con detalle, con commit `feat(...)` y sin fijar la versión en los tests.
- **F10** Pruebas J1-J6 y S10-S13.

### qa-engineer
- **Q1** Pruebas U, S, J y C, y la lista manual M1-M10, más las métricas de la spec §6.
- **Q2** README y documentación de `ReglasCierre`, `Cierre_Caja_Ticket`, `Cierre_Caja_Impresion` y los contratos.
- **Q3** `<proy>/QA/QA - Modificar cierre de caja con autorizacion.md`.

---

## 12. Supuestos que el dueño debe confirmar

| ID | Supuesto | Dónde se aplica |
|---|---|---|
| D-1 | El faltante del día lo autoriza un supervisor; el de días anteriores, un administrador | `NIVEL(DIAS)` |
| D-2 | La observación del faltante exige 10 caracteres | 51138 |
| D-3 | **Lo decide el arquitecto:** código de bloqueo propio, sin enumeración de usuarios | A6, A7 |
| D-4 | Con autorización propia, el mismo nombre en las dos firmas | Ticket |
| D-5 | La auditoría la ven Autorizar y los administradores; los intentos fallidos, solo los administradores | §5.2 |
| D-6 | El aviso de la Torre incluye los faltantes autorizados | Dashboard |
| D-7 | «Marcar todo» no marca «Autorizar» | Permisos |
| D-9 | **Lo decide el arquitecto:** modales de Bootstrap | A8 |
| D-10 | «Bloqueado» pasa a «Cerrado» | Historial |
| HU-14 | Redacción de la historia. Cubre **cualquier** fecha de asignación anterior, con una línea por fecha | §2.5 |
| HU-15 | Se recomienda **(a)**: guardar ya la lista de días anteriores en `CIERRE_CAJA_FACTURA`. Para los cierres sin lista se aplica **(c), la propuesta del product owner** (aviso y solo el resumen). Se descarta (b) como regla general. El detalle completo queda en el #124 con `modo=DETALLE_COMPLETO` | §2.3 I-K, §2.6 |
| S-1 | **Nuevo:** límite de 10 fallos por ejecutor cada 15 min | §4.3 (se puede quitar) |
| S-2 | Un administrador puede autorizar sus propias operaciones | §4.3 |
| S-3 | La Conciliación de pagos solo para quien tiene «Cierre de caja» o es administrador | §2.4, R8 |
| S-4 | La 031 anula el 1231 con el origen «Sistema (migración)» (**revocado: ver Anexo A**) | §3.6 |
| S-5 | «Hoy» = día de RD (UTC-4) | A12 |

---

## 13. Riesgos y consecuencias

| # | Riesgo / consecuencia | Mitigación |
|---|---|---|
| R1 | [Seguro] SHA-256 sin sal: si la base se filtra, se exponen las contraseñas débiles | Issue aparte para usar PBKDF2 |
| R2 | [Probable] Sin la asignación de P9, solo los administradores pueden cerrar la caja | Script inmediato y C-PRE-4 |
| R3 | [Probable] La migración se detiene si encuentra otro duplicado o una fecha ilegible | C-PRE-1 y C-PRE-2 (ver Anexo A: los duplicados ya no detienen la migración; solo la fecha ilegible, 51302) |
| R4 | [Seguro] Cambian los contratos del Historial y de Guardar | Cambiar los 3 JS a la vez y mantener la compatibilidad |
| R5 | [Probable] La caché de permisos de 2 minutos retrasa lo que se muestra | Avisar al desplegar |
| R6 | [Probable] `ESTADO_FECHA` sigue llegando del navegador | Fuera de alcance |
| R7 | [Probable] Riesgo de CSRF en el guardado normal | Issue transversal |
| R8 | [Probable] Quien no tenga «Cierre de caja» pierde el acceso a la Conciliación | C-PRE-4 y nota en las novedades |
| R9 | [Seguro] El SP de compatibilidad permite guardar un faltante sin autorización durante la ventana | Eliminarlo en la siguiente migración (Pendientes) |
| R10 | [Probable] Las recepciones tardías se estiman por la diferencia hasta el #124 | El aviso solo sale con diferencia positiva |
| R11 | [Probable] HU-14 depende de que `DA.FECHA` sea fiable | `ASIGNACION_FECHA_INVALIDA` |
| R12 | [Seguro] El down pierde la auditoría, los estados y las listas | Compuerta |
| R13 | [Seguro] El #124 no existe aún. Cuando se haga, debe reutilizar `CIERRE_CAJA_FACTURA` (con `GRUPO='D'`) y el modo `DETALLE_COMPLETO`, y definir el detalle de los cierres ANULADOS | Anotarlo en el #124 |
| R14 | [Probable] El ticket con detalle puede quedar largo | El resumen es la opción por defecto; se comprueba en M10 |
| R15 | [Seguro] Los cierres anteriores a la 031 solo se pueden reimprimir con el resumen | Aviso de 51149 (propuesta del product owner) |
| R16 | [Seguro] La rama `fix/122-cierre-caja-unico` está en la v2.11.9 | B0: rebasar o recrear desde `development` |
| Positivo | Un solo VÁLIDO por día garantizado en la base; totales y lista calculados en el servidor; historia completa que no se puede borrar; el hueco de acceso de Delivery y Cliente queda cerrado; un solo ticket; los días anteriores se ven por fecha y se pueden reimprimir con detalle | |
| Negativo | Más objetos SQL; cambio de contrato del Historial; más estados en la interfaz | Pruebas U, S, J y C |

---

## 14. Registro
- **12/12/2026:** el arquitecto lo deja en PROPUESTO. Durante la redacción se incorporaron los requisitos del dueño que trasladó el orquestador:
  - HU-14: días anteriores, cualquier fecha anterior y desglose por fecha de asignación;
  - HU-15: impresión con solo el resumen o con detalle. Se recomienda (a), y para los cierres sin lista se adopta (c), la propuesta del product owner.
- **Comprobación del orquestador:** 031 libre (`production` y `development` en la 030), #124 sin implementar, rama `fix/122-cierre-caja-unico` desactualizada en la v2.11.9.
- **12/12/2026:** el dueño lo APRUEBA con todos los supuestos. Pide registrar en pendientes reforzar el hash de contraseñas (SHA-256 sin sal → PBKDF2) como trabajo aparte.
- **12/12/2026 (revisión 2):** se añade el Anexo A (duplicados históricos) por decisión del dueño, tras conocer el resultado de C-PRE-1 en staging y producción. Se marcan con «ver Anexo A» las menciones de P6, S-4, la anulación del 1231 y C-PRE-1. El resto del cuerpo no cambia.

---

## Anexo A - Duplicados históricos (12/12/2026)

> **Estado: APROBADO POR DECISIÓN DEL DUEÑO** en lo que es su decisión (A.1). Lo marcado como **supuesto (SA-n)** es una propuesta del arquitecto que el dueño debe confirmar. Si no lo confirma, se aplica la alternativa indicada en cada supuesto.
>
> **Sustituye a:** P6, S-4, A15, §3.6 completa, las compuertas 51303 y 51304 tal como estaban, el riesgo del down sobre el 1231, el caso C17 y el uso de C-PRE-1 como bloqueo. **Ajusta:** A2 y §3.1 (filtro del índice), 51142, `sp_Cierre_Caja_Rehacer`, el contrato de Rehacer y las pruebas y el despliegue de la 031.
>
> **Por qué cambia:** sin este anexo, la 031 se detiene en producción con 51304 (o 51303) y no se puede desplegar.

### A.0 Hecho nuevo y diagnóstico

- [Seguro] **Resultado de C-PRE-1** en staging y producción, que son copias iguales (lo trasladó el orquestador):
  - 36 fechas tienen cierres duplicados, entre el 02/06/2026 y el 11/12/2026;
  - 30 fechas tienen 2 cierres y 6 tienen 3, es decir, **78 filas**;
  - C-PRE-2 da 0: **no hay fechas ilegibles**.
- [Seguro] **La 031 del worktree no se puede desplegar.** Leída en `D:\GeboArt.Dev\SLS-wt-122\mssql_database\Migrations\031_cierre_caja_autorizacion.up.sql`:
  - solo trata el 1230 y el 1231 (líneas 382-404);
  - con importes distintos lanza 51303;
  - con cualquier otra fecha duplicada lanza 51304 y no crea el índice (líneas 406-414).
- [Seguro] **Hay dos puntos del código que tampoco funcionan con duplicados:**
  - `sp_Cierre_Caja_Rehacer` rechaza con 51142 cualquier fecha con más de un VÁLIDO (líneas 767-768);
  - dentro del bloqueo, el vigente se calcula con `TOP 1 … ORDER BY CIERRE_ID DESC` (líneas 814-818). Si se rehace el más antiguo de una fecha duplicada, daría un 51132 falso.
- [Seguro] **El plazo de 31 días sigue vigente (51134).** Solo las fechas duplicadas de los últimos 31 días antes del despliegue (desde el 11/11/2026 si se despliega el 12/12/2026) se pueden rehacer o anular. Las demás quedarán duplicadas para siempre, que es lo que pide el dueño.
  - [Especulando] No se sabe cuántas de las 36 fechas caen dentro del plazo. Se obtiene con C-PRE-1b (A.9).

### A.1 Decisión del dueño (vinculante; reemplaza P6 y S-4)

> «Yo dejaría lo que está como está y considerar a partir de la implementación».

- **La 031 no anula ni modifica ningún cierre existente**, tampoco el 1231. No cambian importes, estado ni ningún otro dato de negocio. Solo se añaden columnas técnicas.
- **La regla de un solo cierre válido por fecha se aplica a los cierres creados desde la 2.12.0.**
- **Los históricos siguen VÁLIDOS** y los indicadores de esas fechas suman como hoy.
- **Consecuencia sobre HU-10.** El duplicado 1230/1231 deja de resolverse en la migración. Si el dueño quiere, se corrige desde la aplicación con Anular o Rehacer (A.3): es una acción explícita, autorizada y auditada, y está dentro del plazo porque la fecha es el 11/12.

### A.2 Unicidad: columna `LEGADO`

#### Decisión

| Elemento | Definición |
|---|---|
| Columna | `CIERRE_CAJA.LEGADO bit NOT NULL`, con `DF_CIERRE_CAJA_LEGADO DEFAULT ((0))` |
| Significado | 1 = cierre VÁLIDO que, al aplicar la 031, compartía fecha con otro VÁLIDO. Queda exento del índice único. 0 = el resto |
| Marcado (solo en la 031) | `LEGADO = 1` en las filas `ESTADO='V'` cuya `FECHA_DIA` tiene más de un `'V'`. Se esperan **78 filas** en 36 fechas. El resto, `LEGADO = 0` |
| Índice | `UX_CIERRE_CAJA_FECHA_VALIDO ON CIERRE_CAJA (FECHA_DIA) WHERE ESTADO = 'V' AND LEGADO = 0` |
| CHECK nuevo | `CK_CIERRE_CAJA_LEGADO CHECK (LEGADO = 0 OR CREADO_EN IS NULL)` |
| Escritura | Ningún SP escribe `LEGADO`. Los INSERT nuevos toman el DEFAULT 0 |

- **Por qué el CHECK.** [Seguro] La 031 añade `CREADO_EN` como NULL y no rellena las filas existentes; todos los SP nuevos y el de compatibilidad la rellenan. El CHECK hace que la exención sea un **conjunto cerrado**: ningún cierre creado desde la 2.12.0 puede marcarse como legado, ni por error ni por un script.
- **Por qué marcar solo las filas duplicadas** y no todas las existentes (la propuesta del orquestador):
  - el índice sigue protegiendo **todas las fechas históricas con un solo cierre**, que son la gran mayoría;
  - con «todas las existentes», el índice solo protegería las fechas nuevas. En una fecha antigua con un cierre, solo el SP impediría un segundo VÁLIDO;
  - el resultado para el usuario es idéntico: Guardar ya rechaza cualquier fecha con un VÁLIDO;
  - `LEGADO = 1` significa justo «duplicado anterior a la 2.12.0», así que la insignia de A.4 sale directamente de la columna.
- **Garantía resultante:** como mucho un VÁLIDO con `LEGADO=0` por fecha, garantizado por la base. Además, Guardar y el SP de compatibilidad garantizan que no se añade un VÁLIDO nuevo en una fecha con VÁLIDOS legados.

#### Pasos en el `up` (sustituyen a las líneas 382-414)

Van después del batch que pone `FECHA_DIA` como NOT NULL (líneas 74-76) y antes de las restricciones e índices. Se sigue el mismo patrón idempotente que `FECHA_DIA`:

```sql
-- batch 1
IF COL_LENGTH(N'dbo.CIERRE_CAJA', N'LEGADO') IS NULL ALTER TABLE dbo.CIERRE_CAJA ADD LEGADO BIT NULL;
GO
-- batch 2: solo toca filas aún sin marcar (NULL); al repetir la migración no cambia nada
UPDATE C SET LEGADO = CASE WHEN C.ESTADO = 'V' AND EXISTS (SELECT 1 FROM dbo.CIERRE_CAJA X
        WHERE X.FECHA_DIA = C.FECHA_DIA AND X.ESTADO = 'V' AND X.CIERRE_ID <> C.CIERRE_ID) THEN 1 ELSE 0 END
  FROM dbo.CIERRE_CAJA C WHERE C.LEGADO IS NULL;
GO
-- batch 3: ALTER COLUMN LEGADO BIT NOT NULL (si AllowsNull) + DF_CIERRE_CAJA_LEGADO DEFAULT ((0)) si no existe
```

- **Sección «3) Restricciones e índices»:**
  - se añade `CK_CIERRE_CAJA_LEGADO`;
  - el índice único se crea con el filtro nuevo;
  - **si el índice ya existe con el filtro anterior** (una base de pruebas con la 031 vieja), se borra y se vuelve a crear. Se comprueba con `sys.indexes.filter_definition`.
- **Informe:** un `PRINT` con el número de filas `LEGADO=1` y de fechas afectadas. Sirve para comparar con C-PRE-1 (78 y 36).
- **Cabecera del `up`:** quitar la línea del 1231 y la mención de 51303. Explicar `LEGADO`.

#### Comprobación «ya existe un cierre válido» en Guardar (decisión)

- **No cambia.** `sp_Cierre_Caja_Guardar` (línea 644) y `sp_Cierre_Caja_Insertar` de compatibilidad (línea 1196) siguen comprobando `EXISTS (… FECHA_DIA = @DIA AND ESTADO = 'V')` **sin filtrar por `LEGADO`**.
- Con uno o varios VÁLIDOS legados, Guardar devuelve **51127**, con el mismo texto y el mismo flujo: la pantalla muestra los cierres existentes y ofrece Rehacer o Anular.
- Si se anulan todos los VÁLIDOS de la fecha, Guardar vuelve a estar permitido, igual que en cualquier fecha.
- Prueba estructural: los dos `EXISTS` no deben contener `LEGADO`.

### A.3 Rehacer y Anular en una fecha con varios VÁLIDOS legados

#### Decisión del arquitecto (confirmable como SA-1)

**Rehacer anula el cierre elegido y también los demás VÁLIDOS legados de esa fecha, en la misma transacción.** Al terminar queda un único VÁLIDO, el nuevo, con `LEGADO=0`.

**Justificación:**
1. **Evita la doble suma.** Rehacer recalcula **todas** las facturas del día. Si quedaran otros VÁLIDOS legados, el cierre nuevo se sumaría con ellos en el Historial, la Conciliación y los indicadores. La duplicación seguiría igual o peor, y con un cierre creado desde la 2.12.0, lo que va contra la regla del dueño.
2. **No contradice la decisión del dueño.** El dueño prohíbe que la **migración** toque los históricos. Aquí es una persona quien decide rehacer esa fecha: escribe un motivo de 10 o más caracteres, lo autoriza un administrador (todas las fechas duplicadas son de días anteriores) y queda auditado fila por fila.
3. **Es explícito.** El cliente debe enviar `anularOtrosValidos: true`. Si no lo envía, se responde 51142 **antes** de verificar la autorización, así que no se consume ningún intento. La interfaz lo pide con una casilla obligatoria en el modal, que nombra los N.º que se anularán.
4. **Alternativa descartada:** mantener 51142 y obligar a anular los sobrantes uno a uno. Con 3 cierres son 2 autorizaciones de administrador más el Rehacer, y entre medias hay estados intermedios. No aporta más control que una sola operación auditada.

> **SA-1 (supuesto):** el dueño confirma que Rehacer en una fecha con duplicados históricos anula también los demás. **Si no lo confirma:** se mantiene 51142 tal como está y hay que anular los sobrantes uno a uno antes de rehacer. En ese caso solo se corrige el cálculo del vigente que se describe más abajo.

#### `sp_Cierre_Caja_Rehacer`: cambios exactos

- **Parámetro nuevo** `@ANULAR_OTROS_VALIDOS BIT = 0`. Es opcional, así que no rompe la firma.
- **Prevalidación** (sustituye a las líneas 767-768), antes de verificar al autorizador:
  ```
  OTROS = VÁLIDOS de @DIA con CIERRE_ID <> @CIERRE_ID
  si existe alguno de OTROS con LEGADO = 0 -> 51142 (inconsistencia; no debería ocurrir)
  si hay OTROS y @ANULAR_OTROS_VALIDOS = 0 -> 51142 con la lista de N.º
  ```
- **Dentro de la transacción, después del applock** (sustituye a las líneas 813-824, el `TOP 1 … ORDER BY CIERRE_ID DESC`):
  ```
  relectura WITH (UPDLOCK, HOLDLOCK) de @CIERRE_ID:
    si ya no es 'V' -> 51132 (con el nombre y la hora del que lo reemplazó; si no tiene reemplazo, «ya fue anulado por otra persona»)
  OTROS = VÁLIDOS de @DIA <> @CIERRE_ID, WITH (UPDLOCK, HOLDLOCK)
    si existe alguno con LEGADO = 0 -> 51132 (otra persona creó o rehízo un cierre de la fecha)
    si hay OTROS y @ANULAR_OTROS_VALIDOS = 0 -> 51142
  ```
- **Escritura:**
  1. El elegido pasa a `'A'` (sin cambios).
  2. Cada uno de OTROS pasa a `'A'`:
     - `ANULADO_EN`, `ANULADO_POR_ID = @EJECUTOR_ID`, `ANULACION_AUTORIZADA_POR_ID` y `ANULACION_PROPIA`, iguales que el elegido;
     - `MOTIVO_ANULACION` = el motivo escrito;
     - **`REEMPLAZADO_POR_ID = @NUEVO_ID`**. Con eso, el Historial muestra «Reemplazado por N.º X», y un Rehacer simultáneo sobre ellos recibe 51132 con el nombre y la hora.
  3. El nuevo cierre se inserta con `REEMPLAZA_A_ID = @CIERRE_ID` (el elegido) y `LEGADO` por defecto 0.
- **Auditoría:**
  - `MODIFICACION` del elegido, sin cambios;
  - **una fila `ANULACION` por cada uno de OTROS**, con `CIERRE_ID` = el anulado, `CIERRE_NUEVO_ID = @NUEVO_ID`, el mismo autorizador y el motivo, y `DETALLE = N'Duplicado anterior a 2.12.0 anulado al rehacer el N.º <elegido>'`.
  - [Seguro] `sp_Cierre_Caja_Auditoria_Listar` ya incluye las filas cuyo `CIERRE_NUEVO_ID` está en la cadena (línea 1095), así que la auditoría del cierre nuevo muestra esas anulaciones sin cambiar el SP.
- **Resultado:** `SELECT @NUEVO_ID AS CIERRE_ID, @CIERRE_ID AS REEMPLAZA_A_ID, <lista csv> AS ANULADOS_JUNTO`.
- **CATCH:** sin cambios. 51142 sale antes de la transacción y no se audita como rechazo de concurrencia.
- **Nivel de autorización:** el de siempre según los días. Una sola verificación cubre toda la operación.

#### `sp_Cierre_Caja_Anular` (decisión: sin cambios de lógica)

- Anula **solo** el cierre elegido. Es la herramienta para quitar el sobrante, por ejemplo el 1231, sin tocar el otro.
- Ya no contiene 51142 y no se añade.
- Si después queda un solo VÁLIDO legado en la fecha, ese pasa a ser el vigente normal y la insignia desaparece sola, porque `DUPLICADO` se calcula.
- Su `LEGADO` sigue en 1. Es un dato histórico y no impide nada.

#### 51142 redefinido

| THROW | `codigo` | Texto | Datos |
|---|---|---|---|
| 51142 | `DUPLICADO_PENDIENTE` (sin cambios) | «Esta fecha tiene varios cierres válidos guardados antes de que el sistema impidiera duplicarlos. Al rehacer este cierre se anularán también los cierres N.º {lista}. Confirme para continuar.» | El SP envía `texto\|\|id1,id2` con el mismo separador que 51132. CD lo convierte en `otrosValidos: [int]` |

- En la interfaz, 51142 solo debería aparecer si el cliente no envió la confirmación o si el conjunto cambió. `Cierre_Caja_Reglas.js` lo trata como hasta ahora (`REGENERAR`).

#### Contrato `POST Cierre_Caja_Rehacer` (ampliado, compatible)

```json
{ "request": { "type": "object",
    "required": ["cierreId","fisicoEfectivo","fisicoTransferencia","motivo","selloTotales","autorizacion"],
    "properties": { "anularOtrosValidos": { "type": "boolean", "default": false } } },
  "response.data": { "type": "object", "required": ["cierreId","reemplazaA","anuladosJunto"],
    "properties": { "cierreId": {"type":"integer"}, "reemplazaA": {"type":"integer"},
                    "anuladosJunto": { "type": "array", "items": {"type":"integer"} } } },
  "error.DUPLICADO_PENDIENTE": { "success": false, "codigo": "DUPLICADO_PENDIENTE", "message": "string",
                                 "otrosValidos": { "type": "array", "items": {"type":"integer"} } } }
```

Los demás campos de la petición no cambian (§5.2 y la Decisión de backend §4).

#### Cuál es el «vigente» en las fechas con varios VÁLIDOS legados (decisión)

| Lugar | Regla |
|---|---|
| `Generar` → `vigente` | **`null`** si la fecha tiene más de un VÁLIDO; el único VÁLIDO si tiene uno, sea legado o no. Ya lo hace `Cierre_CajaVista.Generacion`, línea 101: se mantiene. No se elige uno por ID, porque los indicadores suman todos y mostrar uno como «el vigente» sería engañoso |
| `Generar` → `validos` | Todos los VÁLIDOS de la fecha, ordenados por `CIERRE_ID` ascendente (el más antiguo primero; hoy están en descendente). Cada uno con `legado` y `duplicado` |
| `Generar` → **nuevo** `duplicadoLegado: bool` | `true` si `validos.length > 1` |
| Aviso B-EXISTE en Cierre de caja | Con `duplicadoLegado`: «Esta fecha tiene {n} cierres válidos guardados antes de la versión 2.12.0 (N.º a, b[, c]). Los indicadores los suman como siempre.» Por cada cierre: Ver, Reimprimir y, **solo dentro del plazo**, Rehacer (con el aviso de que anula los demás) y Anular. Fuera del plazo, solo Ver y Reimprimir, con el texto de 51134 |
| `tardias` | Sin vigente no se calcula, igual que ahora |
| `Cierre_Caja_Detalle` → `cierre` | Añade `legado` (la columna), `duplicado` (calculado igual que en `Listar_Por_Rango`) y `otrosValidos: [int]` (los demás VÁLIDOS de la fecha, vacío si no hay) |
| `cierre` en general (`vigente`, `validos`, `filas`, `Detalle`) | Añade `legado: bool`. Ya tenía `duplicado` |

- **Corrección necesaria en el frontend.** [Seguro] `accionesCierre` (`Cierre_Caja_Reglas.js:261-269`) devuelve `anularCada` con `duplicado` **sin mirar el plazo**, y nunca permite Rehacer. Hay que:
  - comprobar el plazo **antes** que el duplicado;
  - con duplicado y dentro del plazo: `rehacer: true` (con confirmación), `anularCada: true`;
  - fuera del plazo: `fuera: true`.

### A.4 Historial e indicadores

- **Insignia (decisión):** sí, en los VÁLIDOS con `duplicado = 1` aparece «**Duplicado anterior a 2.12.0**», con el texto secundario «Otro cierre válido el mismo día, guardado antes de esta versión. Los indicadores suman los dos como antes».
  - Sustituye a la insignia «Duplicado» de `Cierre_Caja_Historial.js:46`.
  - La misma insignia sale en el detalle del cierre, en el aviso B-EXISTE y en la Conciliación (A.5).
  - **El ticket no cambia**, para no alterar los comprobantes históricos.
- **Fuente del texto:** una sola constante en `Cierre_Caja_Reglas.js`, por ejemplo `TEXTO_DUPLICADO_LEGADO`. Si la versión publicada no es la 2.12.0, se corrige en un único sitio (riesgo RA-2).
- **`DUPLICADO` en `sp_Cierre_Caja_Listar_Por_Rango`:** se mantiene la expresión actual (línea 1327). Por construcción, solo puede valer 1 en fechas con legados. Se añade la columna `LEGADO`.
- **Indicadores (decisión del dueño):** **se mantienen como hoy**. El RS2 suma todos los VÁLIDOS del rango, incluidos los legados duplicados; no se cambia la línea 1347. Tras un Rehacer o un Anular sobre una fecha duplicada, la suma de esa fecha baja porque cambia el número de VÁLIDOS. Es el efecto esperado de una corrección explícita.
- **SA-2 (supuesto):** debajo de los indicadores del Historial, una nota informativa: «Incluye {n} fecha(s) con cierres duplicados anteriores a la 2.12.0». Para ello el RS2 añade `FECHAS_DUPLICADO_LEGADO`. No cambia ninguna suma. **Si no se confirma:** no se añade ni la nota ni la columna.

### A.5 Conciliación y Torre de control

- **Conciliación** (`sp_Factura_Reporte_Conciliacion_Pagos`):
  - [Seguro] ya devuelve una fila por cada cierre VÁLIDO (línea 1398). En una fecha con 2 o 3 legados salen 2 o 3 filas, **igual que antes de la 031** (la 030 devolvía todas las filas). No hay filas nuevas ni que falten;
  - [Seguro] la fila «SIN CIERRE» solo sale si la fecha no tiene ningún VÁLIDO (línea 1410), así que no se genera para fechas con legados;
  - cambio: añadir la columna `DUPLICADO` (la misma expresión que en Listar), para que `Conciliacion_Pago.js` muestre la insignia de A.4. Los indicadores, la impresión y el Excel no cambian;
  - [Probable] `Conciliacion_Pago.js` no agrupa por fecha. Lo debe confirmar frontend-dev, junto con que no use la fecha como clave única (la prueba J-A4 lo cubre).
- **Torre de control** (`sp_Dashboard_Administrativo`):
  - [Seguro] `CIERRE_AYER` es `CAST(CASE WHEN EXISTS (… ESTADO='V') …)` (línea 1519). Con varios legados devuelve 1, sin errores ni filas duplicadas. **Sin cambios**;
  - [Seguro] `CIERRES_CAMBIADOS_24H` cuenta filas de auditoría (línea 1521). Un Rehacer que anula 2 legados suma 3 (1 `MODIFICACION` y 2 `ANULACION`). Es correcto: se cambiaron 3 cierres, y el texto dice «Cierres de caja modificados o anulados: N». **Sin cambios**;
  - la condición `ORIGEN <> 'MIGRACION'` deja de tener efecto, porque la 031 ya no escribe auditoría. Se mantiene, porque no molesta.

### A.6 Compuertas de la 031

| Compuerta | Antes | Ahora |
|---|---|---|
| 51300 | Faltan objetos | Sin cambios |
| 51301 | Falta la 030 | Sin cambios |
| 51302 | Fechas ilegibles | **Se mantiene sin cambios** |
| 51303 | 1230 y 1231 con importes distintos | **Se elimina**, junto con todo el bloque del 1231 (líneas 382-404): no hay `UPDATE` de `ESTADO` ni `INSERT` de auditoría en la migración |
| 51304 | Otra fecha con más de un VÁLIDO: se detiene | **Se redefine como poscondición defensiva:** después del marcado, si existe una fecha con más de un `ESTADO='V' AND LEGADO=0`, THROW 51304 «Compuerta 031: quedan fechas con más de un cierre válido sin marcar como duplicado histórico: {lista}. Revise el marcado.» Por construcción no debería saltar; sustituye al error genérico 2601 del `CREATE UNIQUE INDEX` por un mensaje claro |
| 51392, 51393 (down) | | Sin cambios |

- El rango 51300-51304 que comprueba el test de números (`CierreCajaAutorizacionTests.cs:324`) sigue siendo válido. Si se quiere, se puede reducir a 51300-51302 más 51304.
- `ANULADO_POR_ID = 0` («Sistema (migración 031)»), el `ORIGEN 'MIGRACION'` del CHECK y los `CASE` de los SP de lectura se quedan sin uso. **Se mantienen** para no tocar más objetos. No tienen ningún efecto.

### A.7 Down

- Añadir `LEGADO` a la lista de `ALTER TABLE dbo.CIERRE_CAJA DROP COLUMN IF EXISTS …` (línea 744).
- Añadir, en el batch de restricciones (líneas 732-741):
  - `DROP CONSTRAINT IF EXISTS CK_CIERRE_CAJA_LEGADO`;
  - `DROP CONSTRAINT IF EXISTS DF_CIERRE_CAJA_LEGADO`.
- [Seguro] Ese batch ya borra `UX_CIERRE_CAJA_FECHA_VALIDO` **antes** del batch de columnas. Ese orden es obligatorio, porque el filtro del índice usa `LEGADO`.
- La restauración de los 9 SP desde `Tests/Referencias/*.pre031.sql` **no cambia**: sigue dejando exactamente la 030.
- La cabecera y el comentario de la línea 731 dejan de hablar del 1231. Texto nuevo: «se pierden los estados, la marca LEGADO, la auditoría y las listas».
- **Consecuencia positiva:** como la 031 ya no cambia datos, un `down` justo después del `up`, antes de usar la aplicación, devuelve la tabla exactamente a como estaba, sin pérdida.

### A.8 Pruebas que hay que cambiar o añadir

**Cambiar (asumían la anulación del 1231 o la parada por duplicados):**

| Prueba | Archivo | Expectativa nueva |
|---|---|---|
| `QA-HU10-up-iguales` | `mssql_database/tests/031_cierre_caja_qa_migracion.ps1` | El `up` termina bien. 1230 y 1231 en `V` con `LEGADO=1`. 1229 en `V` con `LEGADO=0`. 0 filas de auditoría |
| `QA-HU10-up-distintos` | Ídem | El `up` **termina bien** (ya no hay 51303). 1230 y 1231 en `V` con `LEGADO=1` y los importes sin tocar |
| `QA-HU10-up-otra-fecha` | Ídem | El `up` **termina bien** (ya no hay 51304 por duplicados). Las dos fechas con `LEGADO=1` |
| `QA-MIG-up-down-up` | Ídem | «0 cierres anulados y 0 filas de auditoría de migración». Después del `down`, `COL_LENGTH('CIERRE_CAJA','LEGADO')` es NULL |
| C17 | `mssql_database/tests/031_cierre_caja_autorizacion_casos.sql` (cabecera, línea 7) y §9.4 | Se sustituye por L1-L6 |
| `accionesCierre` con duplicado | `Tests/CierreCaja/cierre-caja-reglas.test.js:193-194` | Dentro del plazo: `rehacer=true`, `anularCada=true`, `duplicado=true`. Fuera del plazo: `fuera=true`, sin Rehacer ni Anular |
| Texto de la insignia | Prueba del Historial (JS) | «Duplicado anterior a 2.12.0», tomado de la constante |
| S4 y S5 (estructurales) | `Tests/CierreCaja/CierreCajaAutorizacionTests.cs` | El `up` no contiene `1231`, `51303` ni `UPDATE … SET ESTADO = 'A'` fuera de los SP. El filtro del índice contiene `LEGADO = 0`. Existe `CK_CIERRE_CAJA_LEGADO`. El `down` borra `LEGADO` y `CK/DF_CIERRE_CAJA_LEGADO` |

**Añadir: migración (ps1, base desechable)**
- **L1 — 3 legados en la misma fecha.** Cierres 1300, 1301 y 1302 del 05/12. El `up` termina bien, los 3 quedan en `V` con `LEGADO=1` y el índice existe.
- **L2 — índice con legados duplicados.** Tras el `up`:
  - un INSERT directo con `LEGADO=0` en una fecha que solo tiene legados se admite (comportamiento documentado; los SP lo impiden);
  - un segundo INSERT con `LEGADO=0` en la misma fecha falla con 2601;
  - un INSERT con `LEGADO=1` y `CREADO_EN` relleno falla por `CK_CIERRE_CAJA_LEGADO`.
- **L3 — idempotencia.** `up`, después una creación con el SP (`LEGADO=0`) y después otro `up`: no cambia ningún `LEGADO`.
- **L4 — fecha ilegible.** Sigue dando 51302 y la base queda sin cambios (se mantiene la M4 actual).
- **L5 — índice antiguo.** Una base con el índice de la 031 vieja (`WHERE ESTADO='V'`): el `up` nuevo lo vuelve a crear con el filtro nuevo.
- **L6 — informe.** El `PRINT` informa del número de filas y de fechas legadas.

**Añadir: casos SQL (`031_cierre_caja_autorizacion_casos.sql`)**
- **C30a** — Guardar en una fecha con 2 legados: 51127 y ninguna fila nueva.
- **C30b** — Rehacer sin `@ANULAR_OTROS_VALIDOS`: 51142 con la lista de N.º. No se ha llamado al verificador: 0 `INTENTO_FALLIDO` y el contador sin cambios.
- **C30c** — Rehacer **el más antiguo** de 3 legados con la confirmación:
  - los 3 quedan en `A`, todos con `REEMPLAZADO_POR_ID` = el nuevo;
  - el nuevo es `V` con `LEGADO=0` y `REEMPLAZA_A_ID` = el elegido;
  - hay 1 solo VÁLIDO en la fecha;
  - la auditoría tiene 1 `MODIFICACION` y 2 `ANULACION`, con `CIERRE_NUEVO_ID`;
  - `Auditoria_Listar` del nuevo devuelve las 3 filas.
  - Este caso falla con el `TOP 1 … DESC` actual.
- **C30d** — Anular 1 de 3 legados: quedan 2 en `V` con `DUPLICADO=1`. Anular otro: queda 1, con `DUPLICADO=0`, y se muestra como `vigente`.
- **C30e** — Concurrencia:
  - con la confirmación, si otra persona anuló uno de los otros mientras tanto, el Rehacer termina bien y anula solo los que siguen VÁLIDOS;
  - si otra persona rehízo el elegido, 51132 con el nombre y la hora.
- **C30f** — `Listar_Por_Rango`: el RS2 suma los 3 legados (los indicadores, como hoy) y las filas traen `LEGADO=1` y `DUPLICADO=1`.
- **C30g** — Conciliación: 3 filas para la fecha con 3 legados, sin fila «SIN CIERRE», y `DUPLICADO=1`. Dashboard: `CIERRE_AYER=1` con 2 legados ayer, sin errores.
- **C30h** — Rehacer fuera del plazo en una fecha duplicada: 51134 antes de verificar la autorización.

**Añadir: C# y JS**
- **U-A1:** `CodigoDeNumero(51142)` sigue siendo `DUPLICADO_PENDIENTE`. La capa de datos convierte `texto||1301,1302` en `otrosValidos = [1301, 1302]` y deja solo el texto en `message`.
- **U-A2:** `Cierre_CajaVista.Generacion`: con 2 VÁLIDOS, `vigente=null`, `duplicadoLegado=true` y `validos` en orden ascendente.
- **S-A1:** los `EXISTS` de Guardar y de Insertar no filtran por `LEGADO`.
- **J-A1:** modal de Rehacer en una fecha duplicada: la casilla «Entiendo que también se anularán los cierres N.º …» es obligatoria y envía `anularOtrosValidos: true`.
- **J-A2:** aviso B-EXISTE con `duplicadoLegado`, dentro y fuera del plazo.
- **J-A3:** la insignia sale en el Historial, en el detalle y en la Conciliación.
- **J-A4:** la Conciliación pinta 3 filas de la misma fecha sin perder ninguna.

**Integración QA:** `QA-HU10-*` se renombran a `QA-ANEXOA-*` con las expectativas anteriores, más un Rehacer real sobre 2 legados con dos conexiones (como `QA-HU3-concurrencia-anular`).

### A.9 Despliegue

- **C-PRE-1 pasa a ser informativa; ya no bloquea.** Se ejecuta y se guarda el resultado (36 fechas y 78 filas) para compararlo con el `PRINT` del `up` y con:
  ```sql
  SELECT COUNT(*) AS FILAS, COUNT(DISTINCT FECHA_DIA) AS FECHAS FROM dbo.CIERRE_CAJA WHERE LEGADO = 1;
  ```
- **C-PRE-1b (nueva, informativa):** cuántas fechas duplicadas caen dentro de los 31 días y, por tanto, se pueden corregir desde la aplicación:
  ```sql
  … HAVING COUNT(*) > 1 AND MIN(fecha) >= DATEADD(DAY, -31, <hoy RD>)
  ```
- **C-PRE-2 sigue siendo un bloqueo** (51302). Hoy da 0.
- **Antes del despliegue (nuevo):** se toma una foto de los indicadores del Historial de junio a diciembre de 2026 (RS2 de `Listar_Por_Rango` en la 030, o la suma equivalente). Después de desplegar deben dar **el mismo valor**.
- **Pruebas de humo nuevas** (sustituyen la línea del 1231 en §10.7):
  - `LEGADO=1` en 78 filas y 36 fechas;
  - 0 fechas con más de un `V` y `LEGADO=0`;
  - el 1230 y el 1231 en VÁLIDO con la insignia;
  - la Conciliación del 11/12 muestra 2 filas, como antes;
  - los indicadores coinciden con la foto;
  - Guardar el 11/12 da 51127.
- **Gobernanza nivel 3:** la migración ya no cambia datos de negocio, pero añade columnas, índices y CHECK. **La copia de seguridad completa sigue siendo obligatoria** (paso 3 de §10).
  - Rehacer y Anular sobre los legados son acciones de la aplicación, con autorización humana de un administrador y auditadas. No necesitan otra compuerta.

### A.10 Lista exacta de cambios

**backend-dev** (en `D:\GeboArt.Dev\SLS-wt-122`; la 031 sigue sin aplicar en ningún entorno, así que se edita en su sitio):
1. **`031_…up.sql`:**
   - 3 batches de `LEGADO` (añadir la columna, marcar, NOT NULL y DEFAULT 0);
   - borrar el bloque del 1230/1231 y 51303;
   - 51304 como poscondición (A.6);
   - `CK_CIERRE_CAJA_LEGADO`;
   - índice con `AND LEGADO = 0` y nueva creación si tenía el filtro viejo;
   - `PRINT` del informe;
   - cabecera.
2. **`sp_Cierre_Caja_Rehacer`:**
   - `@ANULAR_OTROS_VALIDOS`;
   - prevalidación de A.3;
   - relectura del elegido y de los otros, en lugar del `TOP 1 … DESC`;
   - anular los otros con `REEMPLAZADO_POR_ID`;
   - auditoría `ANULACION` por cada uno;
   - `ANULADOS_JUNTO` en el resultado;
   - 51142 con `||ids`.
3. **`sp_Cierre_Caja_Generar` RS4:** añadir `LEGADO` y ordenar por `CIERRE_ID ASC`.
4. **`sp_Cierre_Caja_Detalle` RS1:** añadir `LEGADO`, `DUPLICADO` y `OTROS_VALIDOS` (csv).
5. **`sp_Cierre_Caja_Listar_Por_Rango` RS1:** añadir `LEGADO`. RS2: añadir `FECHAS_DUPLICADO_LEGADO` solo si se confirma SA-2.
6. **`sp_Factura_Reporte_Conciliacion_Pagos`:**
   - añadir `DUPLICADO` en las dos ramas del `UNION ALL`;
   - en la rama «SIN CIERRE», `CAST(0 AS BIT)`.
7. **`031_…down.sql`:**
   - `CK/DF_CIERRE_CAJA_LEGADO`;
   - `LEGADO` en el `DROP COLUMN`;
   - textos de la cabecera y de la línea 731.
8. **Volcados UTF-16:**
   - `dbo.CIERRE_CAJA.Table.sql` (columna, DEFAULT, CHECK e índice);
   - los SP de los puntos 2 a 6.
9. **C#:**
   - `Cierre_Caja` con `LEGADO` y `OTROS_VALIDOS`;
   - la solicitud de Rehacer con `AnularOtrosValidos`;
   - `CD_Cierre_Caja`: el parámetro, `ANULADOS_JUNTO`, y la conversión de 51142 a `otrosValidos` con el mismo patrón que 51132 en `TraductorErroresSql`;
   - `Cierre_CajaVista`: `legado`, `duplicadoLegado`, `otrosValidos` y `anuladosJunto`;
   - el controlador lee `anularOtrosValidos`.
10. **Pruebas:**
    - cambiar las de la tabla «Cambiar» de A.8;
    - añadir L1-L6, C30a-h, U-A1, U-A2 y S-A1;
    - actualizar el recuento del README cuando QA lo indique.

**frontend-dev:**
- `accionesCierre`: el plazo va primero; con duplicado se permite Rehacer.
- Aviso B-EXISTE con `duplicadoLegado`.
- Casilla obligatoria en el modal de Rehacer, que envía `anularOtrosValidos`.
- Constante `TEXTO_DUPLICADO_LEGADO` e insignia en el Historial, el detalle y la Conciliación.
- J-A1 a J-A4.
- **Novedades de la 2.12.0:** añadir un punto solo para Internos. Por ejemplo, en «Mejorado»: «Las fechas con más de un cierre guardado antes de esta versión se marcan en el Historial y se pueden corregir rehaciendo o anulando.» con «Dónde: Historial de cierres». Pasar el validador `validar-nota.mjs` hasta tener 0 infracciones.

**qa-engineer:**
- Volver a ejecutar la migración QA con las expectativas nuevas y la integración `QA-ANEXOA-*`.
- Actualizar `QA - Modificar cierre de caja con autorizacion`.

### A.11 Supuestos del anexo (el dueño debe confirmarlos)

| ID | Supuesto | Si no se confirma |
|---|---|---|
| SA-1 | Rehacer en una fecha con duplicados históricos anula también los demás VÁLIDOS legados de esa fecha (con casilla de confirmación, la autorización de un administrador y auditoría por fila) | Se mantiene 51142: hay que anular los sobrantes uno a uno y después rehacer |
| SA-2 | Nota informativa en los indicadores del Historial: «Incluye {n} fecha(s) con cierres duplicados anteriores a la 2.12.0» | No se añade |
| SA-3 | La insignia aparece también en la Conciliación de pagos, no solo en el Historial y en Cierre de caja | Solo en el Historial y en Cierre de caja (sin columna `DUPLICADO` en la Conciliación) |

Decisiones técnicas del arquitecto, que no necesitan confirmación porque no cambian ningún resultado visible respecto a la decisión del dueño:
- marcar como `LEGADO` solo las filas duplicadas y no todas las existentes;
- el CHECK de conjunto cerrado;
- `vigente = null` cuando hay varios VÁLIDOS;
- 51304 como poscondición;
- mantener 51302.

### A.12 Riesgos del anexo

| # | Riesgo / consecuencia | Mitigación |
|---|---|---|
| RA-1 | [Seguro] Las fechas duplicadas con más de 31 días no se pueden corregir nunca desde la aplicación, por 51134 | Es lo que decidió el dueño. La insignia y SA-2 lo dejan a la vista. C-PRE-1b dice cuántas se pueden corregir |
| RA-2 | [Probable] El texto «anterior a 2.12.0» queda mal si la versión publicada es otra (por ejemplo, si otro `feat` se fusiona antes) | Una sola constante en JS. Los mensajes SQL no llevan el número de versión. Comprobar en la revisión de la PR |
| RA-3 | [Probable] Un INSERT directo fuera de los SP con `LEGADO=0` en una fecha que solo tiene legados no lo detiene el índice | Ningún SP lo permite (S-A1). Los triggers y CHECK no se saltan con la aplicación. Queda documentado en L2 |
| RA-4 | [Seguro] Los indicadores de las 36 fechas siguen incluyendo la doble suma histórica | Es la decisión del dueño. Se corrige caso a caso con Rehacer o Anular dentro del plazo |
| RA-5 | [Probable] Un Rehacer sobre una fecha duplicada suma más de 1 en `CIERRES_CAMBIADOS_24H` | Es correcto (se cambiaron varios cierres). Se explica en las novedades si el dueño lo pide |
| Positivo | La 031 se puede desplegar sobre los datos reales sin tocar datos de negocio. El `down` inmediato no pierde nada. Desde la 2.12.0, la unicidad está garantizada en la base | |
| Negativo | Una columna y un CHECK más. Rehacer gana una rama de lógica. La interfaz tiene que explicar la insignia | Pruebas L, C30, U-A, S-A y J-A |

### A.13 Registro del anexo
- **12/12/2026:** el orquestador traslada el resultado de C-PRE-1 en staging y producción (36 fechas; 30 con 2 cierres y 6 con 3; 0 ilegibles) y la decisión del dueño: «Yo dejaría lo que está como está y considerar a partir de la implementación».
- **12/12/2026:** el arquitecto redacta el anexo sin tener terminal. Leyó la 031 up y down del worktree `SLS-wt-122` y [[GeboArt.Dev/Proyectos/Smart Logic Solutions/Decisiones/Decision - Backend cierre con autorizacion|Decision - Backend cierre con autorizacion]], y no modificó el repositorio.
- **Estado:** A.1 está APROBADO POR DECISIÓN DEL DUEÑO. SA-1, SA-2 y SA-3 están pendientes de su confirmación.

- **12/12/2026 (Anexo A):** el dueño aprueba SA-1 (Rehacer una fecha duplicada anula también los otros legados, con casilla, administrador y auditoría por fila) y SA-2 (nota en los indicadores del Historial con el número de fechas duplicadas), pidiendo que la nota **no sea permanente**: solo debe mostrarse cuando el rango consultado incluye fechas con duplicados legados válidos, y desaparece sola cuando ya no los hay. SA-3 (insignia en la Conciliación) se aplica como supuesto (sin objeción del dueño). Acepta que las fechas duplicadas de más de 31 días no se corrijan desde la aplicación.

- **12/12/2026 (despliegue en staging):** el script `031_permisos_cierre_iniciales.sql` se detuvo con 51323 porque Stiven tiene HOME_ADMINISTRATIVO (es administrador). El dueño decide **dejarlo como está**: Stiven, como administrador, puede operar y autorizar cierres (incluida la autorización propia y hasta 31 días). Esto sustituye en la práctica a la P9 para Stiven. Kelvin, si no es administrador, necesita sus permisos asignados a mano o con el script ajustado.
- **12/12/2026 (prueba en staging, cierre 10/12):** al dueño no le gusta tener que desplazarse para escribir la contraseña. Pide que la ventana de autorización deje solo el resumen y el motivo, y que **al pulsar «Autorizar y guardar» se abra una ventana aparte con usuario y contraseña**; el usuario escrito define quién autoriza, sin la pregunta «¿Quién autoriza?». Pendiente de implementar como cambio pequeño (2.12.2) antes de producción.
- **12/12/2026:** en la prueba de staging, la Torre no avisó de faltantes en cierres rehechos (por diseño, solo cuenta cierres nuevos). El dueño elige la **opción B**: el aviso «Cierres de caja modificados o anulados: N» añade «(M con faltante)». Va en #134 / 2.12.2.

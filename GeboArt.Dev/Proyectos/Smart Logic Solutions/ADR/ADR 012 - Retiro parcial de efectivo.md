---
tipo: adr
proyecto: Smart Logic Solutions
feature: retiro-parcial-de-efectivo
estado: APROBADO
revision: 1
fecha: 2026-12-12
issue: "#130"
rama: feat/130-retiro-parcial-efectivo (existe en el remoto; rebasar o recrear desde development v2.12.1)
relacionados: ["#122", "#124"]
tags: [Smart Logic Solutions, adr]
---

# ADR 012 - Retiro parcial de efectivo

Proyecto: [[Proyectos/Smart Logic Solutions/Inicio]] · Spec: [[GeboArt.Dev/Proyectos/Smart Logic Solutions/Specs/Spec - Retiro parcial de efectivo|Spec - Retiro parcial de efectivo]] (APROBADA 12/12/2026) · UX: [[GeboArt.Dev/Proyectos/Smart Logic Solutions/UX/UX - Retiro parcial de efectivo|UX - Retiro parcial de efectivo]] · Base: [[GeboArt.Dev/Proyectos/Smart Logic Solutions/ADR/ADR 011 - Modificar cierre de caja con autorizacion|ADR 011]] (con su Anexo A) · Contratos reales: [[GeboArt.Dev/Proyectos/Smart Logic Solutions/Decisiones/Decision - Backend cierre con autorizacion|Decision - Backend cierre con autorizacion]] y [[GeboArt.Dev/Proyectos/Smart Logic Solutions/Decisiones/Decision - Frontend cierre con autorizacion|Decision - Frontend cierre con autorizacion]] · Issue #130

> **Estado: APROBADO (12/12/2026).** El dueño aprobó el ADR con los siete supuestos de §13 (D-R7, D-R10, D-R11, D-R12, D-R3, R11, R13). Ajustes posteriores: migración **033** (la 032 la usa #134) y la autorización usa el modal en dos pasos de la 2.12.2 (usuario prellenado + contraseña).
>
> **Solución en una línea.** Una tabla nueva de retiros (`CIERRE_CAJA_RETIRO`) y SP transaccionales que reutilizan el verificador de autorización, el candado por fecha y la auditoría del #122. El tope del efectivo disponible se comprueba dentro del mismo candado `CIERRE_CAJA|fecha` que usan Guardar, Rehacer y Anular. El cierre conserva una sola diferencia total y resta los retiros del esperado (D-R2). La migración es la **032**.

---

## 0. Paso 0 (memoria) y verificación del código

### 0.1 Memoria
- [Seguro] `Aprendizajes/Hipotesis-Validadas.md` solo contiene **HV-FE-001** (primitivas nativas antes que JS de terceros). Se aplica en §2.4: Bootstrap 5.3 ya cargado, sin dependencias nuevas. Ningún patrón invalidado coincide con este diseño.
- [Seguro] Se reutiliza sin cambios de regla todo lo aprobado en el ADR 011: permisos `CIERRE_CAJA` y `CIERRE_CAJA_AUTORIZAR`, `sp_Cierre_Caja_Autorizacion_Verificar` (bloqueo 5/15 por nombre escrito y S-1), auditoría de solo inserción, plazo de 31 días, candado `sp_getapplock` por fecha, sello de datos frescos, Rehacer y el índice único filtrado `ESTADO='V' AND LEGADO=0` (Anexo A).

### 0.2 Alcance de la verificación
- [Seguro] El arquitecto **no tuvo terminal** en esta sesión: no pudo ejecutar `git fetch` ni `git show origin/development:<ruta>`. Leyó el **árbol de trabajo**, que está en la rama `development`, limpio, en el commit `8058a62` (`chore(release): v2.12.1`). Ese commit es el mismo al que apunta `refs/remotes/origin/development` en la copia local, y `VERSION` vale `2.12.1`. No modificó el repositorio.
- [Seguro] En `development` las migraciones llegan hasta la **031** (`031_cierre_caja_autorizacion`).
- [Probable] **032 es el siguiente número libre.** Ramas remotas conocidas en la copia local: `development`, `production`, `feat/120-devolver-factura-empresa`, `feat/124-trazabilidad-dinero`, `feat/130-retiro-parcial-efectivo` y `fix/114-avisos-plantillas-pausa`. Sin terminal no se pudo listar el árbol de `feat/124-trazabilidad-dinero` ni de `feat/120-…`. En el vault no hay spec ni ADR del #124, lo que sugiere que esa rama no trae migración, pero **no está comprobado**. Tarea **B0**: comprobar con `git ls-tree -r --name-only origin/<rama> mssql_database/migrations` en todas las ramas remotas. Si alguna ya usa `032_`, se renumera esta migración al siguiente libre y se corrige este ADR (solo cambia el número).
- [Seguro] **Rango de THROW.** 51150-51169 no aparece en ningún `.cs`, `.sql` ni `.js` del repositorio. Las compuertas de migraciones usan 51300-51304, 51320-51324 (script de permisos) y 51391-51393. Este ADR usa **51150-51169** (negocio), **51330-51332** (compuertas del `up`) y **51394-51395** (compuertas del `down`).

### 0.3 Hechos verificados en el código (rutas relativas al repositorio)

| # | Hecho | Evidencia |
|---|---|---|
| H1 | [Seguro] El cierre compara **un solo total**: `DIF = ROUND(FISICO_EFECTIVO + FISICO_TRANSFERENCIA − TOTAL_RECOLECTADO, 2)`, y el faltante se decide con ese total | `mssql_database/migrations/031_…up.sql`, `sp_Cierre_Caja_Guardar` y `sp_Cierre_Caja_Rehacer` |
| H2 | [Seguro] `TOTAL_RECOLECTADO = SUM(EFECTIVO) + SUM(TRANSFERENCIA)` de las facturas `RECIBIDA`, `DELIVERY`, con `ESTADO_FECHA` = día; `EFECTIVO` es `SUM(FACTURA_DELIVERY.EFECTIVO)` con el mismo filtro | `fn_Cierre_Caja_Totales` |
| H3 | [Seguro] El sello `SELLO_TOTALES` solo incluye datos de facturas (totales y `ANT_*`) | `fn_Cierre_Caja_Totales` |
| H4 | [Seguro] Guardar, Rehacer y Anular toman `sp_getapplock 'CIERRE_CAJA|yyyy-mm-dd'` exclusivo de transacción, con 10 s de espera | Los 3 SP |
| H5 | [Seguro] El verificador corre **fuera** de la transacción de negocio y confirma su propia transacción; devuelve 0/1/2 | `sp_Cierre_Caja_Autorizacion_Verificar` |
| H6 | [Seguro] La auditoría tiene un CHECK de `ACCION` con 10 valores y un trigger que impide UPDATE y DELETE | `CIERRE_CAJA_AUDITORIA` |
| H7 | [Seguro] La Conciliación calcula `ESTADO_CUADRE` comparando `FISICO_TOTAL_RECIBIDO` con `TOTAL_RECOLECTADO`, no con `DIFERENCIA` | `sp_Factura_Reporte_Conciliacion_Pagos` |
| H8 | [Seguro] `USUARIOS` solo tiene `CODIGO_ID`, `USUARIO`, `CLAVE`, `NOMBRE varchar(170)`, `FECHA` y `ACTIVO`: es la tabla de usuarios **internos** | `mssql_database/Tables/dbo.USUARIOS.Table.sql` |
| H9 | [Seguro] `CierreCajaAutorizacion.abrir(cfg)` solo dibuja el resumen antes/después (`renderResumen`), no tiene `alCancelar` y trae `AYUDA_SEGURIDAD` con «autorizar cierres» | `CapaPresentacionAdmin/Js/Cierre_Caja/Cierre_Caja_Autorizacion.js:14, 69, 83-90` |
| H10 | [Seguro] La opción de impresión se llama «Resumen con el detalle de facturas de días anteriores» (`DETALLE_ANTERIORES`) y dos pruebas fijan el texto | `Cierre_Caja_Impresion.js:25`, `Tests/CierreCaja/cierre-caja-estatico.test.js:53`, `cierre-caja-reglas.test.js:205` |
| H11 | [Seguro] El aviso de la Torre sigue el patrón `if (a.CIERRES_CAMBIADOS_24H > 0) x.push({...})` y una prueba C# comprueba con una expresión regular la línea `ACCION IN (...) … AS CIERRES_CAMBIADOS_24H` | `Js/Dashboard/Dashboard.js:136`, `Tests/CierreCaja/CierreCajaAutorizacionTests.cs:563` |
| H12 | [Seguro] Ya existe el patrón de pendiente entre módulos `window.SLS_CierreRehacerPendiente` + `SLS_Abrir_Modulo` | Decision - Frontend, desviación 5 |
| H13 | [Seguro] No existe ningún conversor de número a letras en C# ni en JS | Grep sin resultados |
| H14 | [Seguro] El CI compila las pruebas C# con una lista explícita de archivos (`csc`) y ejecuta `node --test` sobre `Tests/CierreCaja/*.test.js`. Aplica las migraciones con `DbMigrator up` en staging y en producción | `.github/workflows/backend-iis-deploy.yml:165-222, 248, 466-483, 864-881` |
| H15 | [Seguro] `sp_Cierre_Caja_Insertar` (compatibilidad, R9 del ADR 011) ya no tiene llamadas desde C#, pero varias pruebas leen su volcado | Grep: solo `Tests/…` |
| H16 | [Seguro] La eliminación de facturas rechaza las que están `RECIBIDA` | `sp_Factura_Delivery_Eliminar.StoredProcedure.sql:59` |
| H17 | [Seguro] Hasta la 2.11.9 no se podía guardar un cierre con faltante: los `DIFERENCIA` históricos no reflejan el conteo real. Desde la 2.12.0 el servidor guarda lo contado y recalcula la diferencia | Contexto del orquestador; `sp_Cierre_Caja_Guardar` (`@DIF` recalculado) |

---

## 1. Contexto

| HU | Prioridad | Dónde |
|---|---|---|
| HU-1 Registrar con autorización | Must | §2, §4, §5.1, §6 |
| HU-2 Contraseña incorrecta y bloqueo compartido | Must | §5.1 (verificador sin cambios de regla) |
| HU-3 Montos y datos inválidos | Must | §5.1, §6.3 |
| HU-4 Bloqueo por superar el disponible | Must | §4 |
| HU-5 Comprobante y reimpresión | Must | §5.4, §7.6 |
| HU-6 El cierre descuenta los retiros | Must | §2.2 (D-R2), §7.1-7.2 |
| HU-7 Retiro con el cierre guardado | Must | §5.3 |
| HU-8 Anular | Must | §5.2, §5.3 |
| HU-9 Solo la fecha de hoy | Must | §4.4, §5.1 |
| HU-10 Concurrencia | Must | §4.2-4.3 |
| HU-11 Historial, ticket y Conciliación | Must | §7 |
| HU-12 Acceso restringido | Must | §8 |
| HU-13 Notas de versión | Must | §12 F10 |
| HU-14 Aviso en la Torre (solo anulaciones) | Should | §7.5 |

Decisiones del dueño aplicadas (vinculantes): el tope es el efectivo disponible y se bloquea sin opción de autorizar, validado dentro de la transacción; sin fondo de caja; solo efectivo; con el cierre guardado, el retiro se registra o se anula solo rehaciendo el cierre, con una sola autorización; motivo obligatorio solo al anular o rehacer; la Torre avisa solo de las anulaciones.

---

## 2. Decisión

### 2.1 Resumen

| # | Decisión | Por qué |
|---|---|---|
| R1 | **Tabla propia `CIERRE_CAJA_RETIRO`**, con número correlativo sin huecos, estado V/A y anulación en la misma fila. Ningún retiro se borra; la única modificación admitida es pasar de V a A (trigger) | RR-2, RR-8, RR-13 |
| R2 | **El tope se comprueba dentro de `sp_getapplock 'CIERRE_CAJA|fecha'`**, el mismo candado de Guardar, Rehacer y Anular del cierre | RR-6, HU-10: serializa retiros entre sí y con el cierre de la misma fecha |
| R3 | **Prevalidación del tope antes de verificar la autorización**, sin candado; si se supera, 51151 sin llamar al verificador | RR-6: «no se consume ningún intento» |
| R4 | **D-R2: una sola diferencia total.** Esperado total = `TOTAL_RECOLECTADO − RETIROS_MONTO`. Se muestra además, solo como información, el desglose del efectivo | §2.2 |
| R5 | **`TOTAL_RECOLECTADO` sigue siendo el bruto** en la base y en las pantallas, con la columna nueva «Retiros» (D-R4 de la UX, confirmada) | Los cierres antiguos no cambian; el Historial y la Conciliación cuadran sumando columnas |
| R6 | **Retiros guardados con el cierre**: `RETIROS_CANTIDAD` y `RETIROS_MONTO` en `CIERRE_CAJA`, y la lista en `CIERRE_CAJA_RETIRO_GUARDADO` (solo inserción) | RR-10: un cierre anulado conserva sus retiros |
| R7 | **El sello incluye los retiros válidos** (cantidad, monto y lista de números) | RR-11 y HU-10 esc. 1: un retiro hecho entre Generar y Guardar da 51133 |
| R8 | **Registrar o anular con el cierre guardado = parámetros nuevos de `sp_Cierre_Caja_Rehacer`**, que llama a dos SP internos compartidos con las operaciones sueltas | RR-9: una sola transacción y una sola autorización |
| R9 | **Auditoría: la misma tabla del #122**, con la columna `RETIRO_ID` y 4 acciones nuevas | RR-13: «auditoría del #122» |
| R10 | **El documento del receptor externo se guarda completo** y el servidor solo lo envía completo al comprobante; las listas reciben `••••` y los 4 últimos | D-R7 (supuesto) |
| R11 | **La marca COPIA la decide el servidor**: la primera impresión de un retiro VÁLIDO es el original; cualquier impresión posterior es COPIA; un ANULADO siempre lleva ANULADO | El cliente no puede imprimir dos originales |
| R12 | **Monto en letras calculado en C#** (`ReglasRetiro.MontoEnLetras`) y enviado en el comprobante | D-R12 (supuesto), H13 |
| R13 | **La fecha del retiro la pone el servidor al guardar** (hoy RD). El campo `fecha` es opcional: si llega y no es hoy, 51154. La pantalla no lo envía | RR-3, HU-9 esc. 1 y 2 |

### 2.2 D-R2: cómo se descuentan los retiros (decisión del arquitecto)

**Decisión:** se resta del **esperado total** y se mantiene **una sola diferencia**:

```
ESPERADO_TOTAL    = TOTAL_RECOLECTADO − RETIROS_MONTO
DIFERENCIA        = ROUND(FISICO_TOTAL_RECIBIDO − ESPERADO_TOTAL, 2)     -- negativa = faltante
EFECTIVO_ESPERADO = EFECTIVO − RETIROS_MONTO                              -- solo informativo
DIF_EFECTIVO      = ROUND(FISICO_EFECTIVO − EFECTIVO_ESPERADO, 2)        -- solo informativo
```

- [Seguro] Cumple RR-7 por álgebra: `DIFERENCIA = DIF_EFECTIVO + (FISICO_TRANSFERENCIA − TRANSFERENCIA)`. Las transferencias no cambian (P6) y los retiros solo restan efectivo.
- [Seguro] No cambia el significado de `DIFERENCIA`, `FALTANTE_AUTORIZADO`, `CK_CIERRE_CAJA_FALTANTE`, los indicadores del Historial ni la suma de la Conciliación. Solo cambia el esperado contra el que se compara.
- [Seguro] Los cierres anteriores a la 032 tienen `RETIROS_MONTO = 0`, así que su diferencia y su estado de cuadre son idénticos.
- **Alternativa descartada: dos diferencias (efectivo y transferencias).** Cambia la regla de faltante del #122 (¿se autoriza un faltante de efectivo compensado por un sobrante de transferencias?), añade columnas y obliga a reescribir el Historial, la Conciliación, el ticket y la Torre. Esa compensación ya existe hoy y es independiente de los retiros. [Probable] Conviene tratarla en un issue aparte si el dueño lo pide (§11, R-R8).

### 2.3 Flujos

```mermaid
sequenceDiagram
    participant U as Operador (navegador)
    participant C as Cierre_CajaController
    participant N as CN_Cierre_Caja_Retiro
    participant S as sp_Cierre_Caja_Retiro_Registrar
    participant V as sp_Cierre_Caja_Autorizacion_Verificar
    participant I as sp_Cierre_Caja_Retiro_Insertar_Interno
    U->>C: POST Cierre_Caja_Retiro_Formulario
    C-->>U: disponible, usuarios, destinos, cierreHoy, capacidades
    U->>U: valida en pantalla; si monto > disponible, no abre la autorización
    U->>C: POST Cierre_Caja_Retiro_Registrar {monto, entrega, recibe, destino, ref, motivo, autorizacion}
    C->>N: formato, monto (> 0, 2 decimales), hash de la clave sin recortar
    N->>S: EXEC
    S->>S: prevalidación sin candado: permiso, datos, cierre de hoy, tope (51151 sin consumir intento)
    S->>V: verificar SUPERVISOR (transacción propia, COMMIT)
    V-->>S: 0 / 1 / 2
    S->>S: BEGIN TRAN + applock CIERRE_CAJA|hoy
    S->>I: hay cierre V hoy? (51152) · disponible bajo candado (51151) · número · INSERT · auditoría
    S-->>U: {retiroId, monto, fechaHora, disponible}
    U->>C: POST Cierre_Caja_Retiro_Comprobante {retiroId}
    C-->>U: datos completos + marca (ninguna / COPIA / ANULADO) + monto en letras
```

```mermaid
flowchart TD
    A[Retiro de efectivo] --> B{Cierre VÁLIDO de hoy?}
    B -- No --> C[R-FORM · Continuar] --> D[Autorización variante retiro] --> E[sp_Cierre_Caja_Retiro_Registrar]
    B -- Sí --> F[R-FORM · Registrar retiro y rehacer el cierre] --> G[Modo Rehacer con retiro pendiente] --> H[Autorización variante rehacer, motivo obligatorio] --> I[sp_Cierre_Caja_Rehacer con @RETIRO_OPERACION = REGISTRAR]
    J[Anular en R-LISTA] --> K{Cierre VÁLIDO de esa fecha?}
    K -- No --> L[Autorización variante anular-retiro, motivo obligatorio] --> M[sp_Cierre_Caja_Retiro_Anular]
    K -- Sí --> N[Anular retiro y rehacer el cierre] --> O[sp_Cierre_Caja_Rehacer con @RETIRO_OPERACION = ANULAR]
```

### 2.4 Decisión de stack visual y UI
- **Librería de componentes:** Bootstrap 5.3 ya cargado (modales, `form-check`, `invalid-feedback`, `table`, `list-group`). No se añade ninguna librería: el proyecto ya tiene su sistema visual y el cierre de la 2.12.x lo usa (HV-FE-001).
- **Iconografía:** Font Awesome 6 ya cargado (`fa-money-bill-transfer`, `fa-vault`, `fa-building-columns`, `fa-building`, `fa-user-tie`, `fa-print`, `fa-ban`, `fa-shield-halved`, `fa-rotate`, `fa-hourglass-half`), con `aria-hidden="true"` y siempre acompañados de texto.
- **Gráficos:** ninguno. Es un registro de control de dinero; se lee mejor en cifras y tablas.
- **Layout:** se integra en la pantalla existente de Cierre de caja (botón en la barra superior y tarjeta R-LISTA a ancho completo, según la UX §4.1). No hay shell nuevo.
- **Primitivas nativas:** `form novalidate` con validación propia, `fieldset`/`legend` para quién recibe, `role="status"` para el disponible, `table` con `caption`. Los modales siguen siendo de Bootstrap (decisión A8 del ADR 011, aprobada), no `<dialog>`, para no tener dos sistemas de modal en la misma pantalla.
- **Dependencias autorizadas:** **ninguna nueva.** `frontend-dev` no debe instalar paquetes. `frontend-dev` consulta `npx modern-web-guidance@latest search "form validation"` y `"live region"` antes de maquetar, y `qa-engineer` ejecuta `legacy-scan` (Q4).

### 2.5 D-R1: extensiones del modal único de autorización (decisión del arquitecto)

Se **extiende** `CierreCajaAutorizacion.abrir(cfg)`; no se crea otro modal. Todas las opciones nuevas son opcionales, así que las llamadas actuales no cambian.

| Opción nueva de `cfg` | Uso |
|---|---|
| `variante: "retiro" \| "anular-retiro"` | Icono y colores (anular-retiro = peligro, como `anular`) |
| `resumenSimple: [{ dato, valor }]` | Tabla Dato/Valor con `caption` visualmente oculto. Excluye a `resumen` (antes/después) |
| `alCancelar()` | Se llama en `hidden.bs.modal` si no hubo éxito ni regeneración: permite volver a R-FORM con sus datos |
| `accionesError: { CODIGO: { texto, alPulsar(resp) } }` | Sustituye el botón principal cuando el servidor devuelve ese código. Se usa para `RETIRO_SUPERA_DISPONIBLE` («Corregir el monto»), `RETIRO_CIERRE_GUARDADO` («Ir al cierre de hoy»), `RETIRO_FECHA_NO_HOY` y los errores de datos («Volver al formulario») y `RETIRO_YA_ANULADO` («Actualizar la lista») |
| `textoEnviando` | «Registrando…» o «Anulando…» |

- **`AYUDA_SEGURIDAD` (D-R3, supuesto):** pasa a «Por seguridad, si la contraseña falla 5 veces seguidas, ese usuario no podrá autorizar cierres ni retiros durante 15 minutos.» en todas las variantes. La prueba `cierre-caja-estatico.test.js:38` sigue en verde (comprueba `5 veces seguidas.*15 minutos`).
- **`Cierre_Caja_Reglas.js`:** `interpretarError` añade las acciones de los códigos nuevos: `RETIRO_SUPERA_DISPONIBLE → CORREGIR_MONTO`, `RETIRO_CIERRE_GUARDADO → IR_CIERRE`, `RETIRO_FECHA_NO_HOY`, `RETIRO_*` de datos `→ VOLVER_FORMULARIO`, `RETIRO_YA_ANULADO → ACTUALIZAR_LISTA`, `RETIRO_OCUPADO → CLAVE` (reintentar). Ninguno de ellos borra el contador ni deshabilita por bloqueo.
- **Alternativa descartada:** un modal de autorización propio del retiro. Duplicaría el manejo de la contraseña (no recortar, borrar al fallar, nunca a consola), del bloqueo y de los errores, que es la parte más sensible y ya está probada (J5).

### 2.6 D-R5: nombres de las opciones de impresión (decisión del arquitecto)

| Valor (`modo`, sin cambios) | Etiqueta actual | Etiqueta nueva |
|---|---|---|
| `RESUMEN` (por defecto) | «Solo el resumen» | **«Solo el resumen»** (sin cambios). Ya incluye «Retiros del día: N — RD$ X» con hora, n.º y monto de cada retiro |
| `DETALLE_ANTERIORES` | «Resumen con el detalle de facturas de días anteriores» | **«Resumen con el detalle de facturas de días anteriores y de los retiros»** |

- El contrato no cambia: `modo` sigue siendo `RESUMEN | DETALLE_ANTERIORES | DETALLE_COMPLETO`.
- Con el detalle, cada retiro añade destino, referencia, entrega y recibe (sin documento: el ticket del cierre no es el comprobante del retiro).
- Para un cierre sin lista guardada (anterior a la 031) sigue el aviso de 51149 y solo «Imprimir resumen». Esos cierres no tienen retiros.
- Se actualizan las dos pruebas que fijan el texto (H10).

### 2.7 Otras dudas de la UX resueltas por el arquitecto

| Duda | Decisión |
|---|---|
| D-R4 | «Recolectado» sigue siendo el **bruto** y se añade la columna «Retiros» (R5). El Detalle muestra además «Efectivo esperado (neto)» y «Esperado total (neto)» |
| D-R6 | Un ANULADO reimpreso lleva solo ANULADO, nunca COPIA (R11) |
| D-R8 | **Sí.** `SLS_Abrir_Modulo` ya admite el patrón de pendiente (H12). Se añade `window.SLS_CierreRetiroPendiente = { fecha, retiroId }`; la Torre recibe la fecha y el número de la última anulación |
| D-R9 | Tras un retiro registrado desde la misma pantalla con un cierre de hoy generado y sin guardar, la pantalla marca el cierre generado como desactualizado (no hace falta otra llamada). Los retiros de otros usuarios los cubre el sello (51133) |

### 2.8 Alternativas descartadas

| Alternativa | Motivo del descarte |
|---|---|
| **A. Varios cierres por día (cierre parcial)** | Rompe RN-1 y el índice único del #122; el dueño aceptó el retiro (spec, base) |
| **B. Tope comprobado solo en C# o solo en pantalla** | Dos retiros simultáneos podrían superar el disponible (HU-10 esc. 3). Solo el candado en la base lo garantiza |
| **C. Candado propio del retiro (`CIERRE_CAJA_RETIRO|fecha`) distinto del cierre** | No serializa el retiro con Guardar: un retiro podría entrar entre la relectura del sello y el INSERT del cierre |
| **D. Bloqueo de filas de facturas (`HOLDLOCK` sobre `DELIVERY_ASIGNACION`)** | Bloquearía la recepción de facturas en toda la empresa. Las recepciones solo **suben** el efectivo, así que no hace falta bloquearlas (§4.3) |
| **E. Retiros como filas de `CIERRE_CAJA_AUDITORIA` o de `LOG_EVENTOS`** | La auditoría no se puede modificar (la anulación necesita cambiar el estado) y `LOG_EVENTOS` no tiene tipos ni índices (alternativa C del ADR 011) |
| **F. `RETIRO_ID IDENTITY`** | Deja huecos tras un ROLLBACK o un reinicio (caché de identidad). El número correlativo se asigna con `MAX + 1` bajo candado (§3.2) |
| **G. Recalcular los retiros de un cierre guardado al consultarlo** | Un cierre ANULADO debe conservar sus retiros originales (RR-10) |
| **H. Dos diferencias (efectivo y transferencias)** | Ver §2.2 |
| **I. Modal de autorización propio del retiro** | Ver §2.5 |

---

## 3. Modelo de datos y migración 032

Archivos: `mssql_database/migrations/032_retiro_parcial_efectivo.up.sql` y `.down.sql`, en batches separados por `GO`, con el mismo encabezado de `SET` que la 031 (índices filtrados y columnas calculadas). Casos: `mssql_database/tests/032_retiro_parcial_efectivo_casos.sql`. Referencias para el `down`: `Tests/Referencias/<objeto>.pre032.sql`.

### 3.1 Compuertas del `up`
- **51330:** faltan objetos de la 031 (`CIERRE_CAJA.LEGADO`, `CIERRE_CAJA_AUDITORIA`, `sp_Cierre_Caja_Autorizacion_Verificar`, `fn_Cierre_Caja_Totales`). Texto: «Compuerta 032: aplique primero la migración 031.»
- **51331:** el índice `UX_CIERRE_CAJA_FECHA_VALIDO` no existe o su filtro no contiene `LEGADO`. Texto: «Compuerta 032: el índice único de cierres no tiene el filtro de la 031 (Anexo A).»
- **51332 (poscondición):** tras crear todo, debe seguir existiendo como máximo un `ESTADO='V' AND LEGADO=0` por fecha. Defensiva; no debería saltar.
- [Seguro] La 032 **no modifica ningún dato de negocio** existente: no toca `LEGADO`, estados ni importes. Solo añade columnas con valor 0, tablas vacías y objetos.

### 3.2 `CIERRE_CAJA_RETIRO` (nueva)

| Columna | Tipo | Nulo | Regla |
|---|---|---|---|
| `RETIRO_ID` | `int` | NOT NULL | PK. Número correlativo «N.º». `MAX + 1` dentro de la transacción, con `sp_getapplock 'CIERRE_CAJA_RETIRO|NUMERO'` exclusivo (se toma siempre **después** del candado de la fecha, para no crear interbloqueos) |
| `FECHA_DIA` | `date` | NOT NULL | `fn_Cierre_Caja_Hoy()` al guardar |
| `FECHA_HORA` | `datetime2(0)` | NOT NULL | `fn_Cierre_Caja_Ahora()` |
| `MONTO` | `decimal(18,2)` | NOT NULL | CHECK `> 0` |
| `ENTREGA_USUARIO_ID` | `int` | NOT NULL | Usuario interno activo al guardar |
| `ENTREGA_NOMBRE` | `nvarchar(170)` | NOT NULL | Copia de `USUARIOS.NOMBRE` |
| `RECIBE_TIPO` | `char(1)` | NOT NULL | CHECK `IN ('I','E')` |
| `RECIBE_USUARIO_ID` | `int` | NULL | Solo con `'I'` |
| `RECIBE_NOMBRE` | `nvarchar(170)` | NOT NULL | Copia del nombre interno, o el nombre completo del externo (máx. 100) |
| `RECIBE_DOCUMENTO` | `nvarchar(20)` | NULL | Solo con `'E'` |
| `DESTINO` | `varchar(12)` | NOT NULL | CHECK `IN ('CAJA_FUERTE','DEPOSITO','OFICINA')` |
| `REFERENCIA` | `nvarchar(50)` | NULL | |
| `MOTIVO` | `nvarchar(500)` | NULL | Opcional en el registro |
| `EJECUTOR_ID`, `EJECUTOR_REAL_ID` | `int` | NOT NULL / NULL | Como en el cierre («Actuar como») |
| `AUTORIZADO_POR_ID` | `int` | NOT NULL | |
| `AUTORIZACION_PROPIA` | `bit` | NOT NULL | |
| `CIERRE_REHECHO_ID` | `int` | NULL | FK a `CIERRE_CAJA`: cierre nuevo creado en la misma operación («Registrar retiro y rehacer el cierre») |
| `ESTADO` | `char(1)` | NOT NULL | DEFAULT `'V'`, CHECK `IN ('V','A')` |
| `ANULADO_EN`, `ANULADO_POR_ID`, `ANULACION_AUTORIZADA_POR_ID`, `ANULACION_PROPIA`, `MOTIVO_ANULACION nvarchar(500)` | | NULL | Igual que en `CIERRE_CAJA` |
| `ANULACION_CIERRE_ID` | `int` | NULL | FK: cierre nuevo creado al «Anular retiro y rehacer el cierre» |

Restricciones:
- `CK_CIERRE_CAJA_RETIRO_RECIBE`: `(RECIBE_TIPO='I' AND RECIBE_USUARIO_ID IS NOT NULL AND RECIBE_DOCUMENTO IS NULL) OR (RECIBE_TIPO='E' AND RECIBE_USUARIO_ID IS NULL AND LEN(LTRIM(RTRIM(RECIBE_DOCUMENTO))) > 0 AND LEN(LTRIM(RTRIM(RECIBE_NOMBRE))) > 0)`.
- `CK_CIERRE_CAJA_RETIRO_PERSONAS` (D-R10, supuesto): `RECIBE_USUARIO_ID IS NULL OR RECIBE_USUARIO_ID <> ENTREGA_USUARIO_ID`.
- `CK_CIERRE_CAJA_RETIRO_ANULADO`: como `CK_CIERRE_CAJA_ANULADO` (V sin datos de anulación; A con `ANULADO_EN`, `ANULADO_POR_ID` y `MOTIVO_ANULACION` de 10 o más caracteres medidos con la misma expresión de blancos que `CK_CIERRE_CAJA_FALTANTE`).
- Índice `IX_CIERRE_CAJA_RETIRO_FECHA (FECHA_DIA, ESTADO) INCLUDE (MONTO, FECHA_HORA)`.
- Trigger `TR_CIERRE_CAJA_RETIRO_NO_BORRAR` (`INSTEAD OF DELETE`) → **51168**.
- Trigger `TR_CIERRE_CAJA_RETIRO_SOLO_ANULAR` (`AFTER UPDATE`): si alguna fila de `deleted` no estaba en `'V'`, o si cambia cualquier columna distinta de `ESTADO` y de las 6 columnas de anulación → **51168** (y se revierte la sentencia). Solo admite la transición V → A.

### 3.3 `CIERRE_CAJA_RETIRO_GUARDADO` (nueva, solo inserción; RR-10)

| Columna | Tipo | Notas |
|---|---|---|
| `CIERRE_ID` | `int` NOT NULL | FK a `CIERRE_CAJA` |
| `RETIRO_ID` | `int` NOT NULL | FK a `CIERRE_CAJA_RETIRO` |
| `FECHA_HORA` | `datetime2(0)` NOT NULL | Copia |
| `MONTO` | `decimal(18,2)` NOT NULL | Copia |

- PK `(CIERRE_ID, RETIRO_ID)`.
- Trigger `TR_CIERRE_CAJA_RETIRO_GUARDADO_INMUTABLE` (`INSTEAD OF UPDATE, DELETE`) → **51168**.
- Destino, referencia, entrega y recibe se leen de `CIERRE_CAJA_RETIRO` por la FK: esos campos no cambian nunca (trigger de §3.2).

### 3.4 `CIERRE_CAJA` (columnas nuevas)

| Columna | Tipo | Regla |
|---|---|---|
| `RETIROS_CANTIDAD` | `int NOT NULL` | `DEFAULT 0 WITH VALUES`. Los cierres anteriores quedan en 0, que es lo que había (la funcionalidad no existía) |
| `RETIROS_MONTO` | `decimal(18,2) NOT NULL` | `DEFAULT 0 WITH VALUES` |

- `CK_CIERRE_CAJA_RETIROS`: `RETIROS_CANTIDAD >= 0 AND RETIROS_MONTO >= 0 AND (RETIROS_CANTIDAD > 0 OR RETIROS_MONTO = 0)`.
- [Seguro] `TOTAL_RECOLECTADO` no cambia de significado (bruto). [Seguro] Los `DIFERENCIA` históricos no se recalculan (H17).
- [Probable] `CIERRE_CAJA` tiene unos cientos de filas: añadir columnas `NOT NULL` con valor por defecto es inmediato.

### 3.5 `CIERRE_CAJA_AUDITORIA` (cambios)
- Columna nueva `RETIRO_ID int NULL` e índice `IX_CIERRE_CAJA_AUDITORIA_RETIRO (RETIRO_ID)`.
- `CK_CIERRE_CAJA_AUDITORIA_ACCION` se borra y se vuelve a crear con 4 acciones más: `RETIRO_REGISTRO`, `RETIRO_ANULACION`, `RETIRO_IMPRESION` y `RETIRO_RECHAZO`. Los rechazos por cierre ya guardado o por candado usan `RECHAZO_CONCURRENCIA` (spec HU-10 esc. 2).
- `ES_SEGURIDAD` no cambia: los intentos fallidos y bloqueos de un retiro siguen siendo `INTENTO_FALLIDO` y `BLOQUEO`, con `DETALLE` = `Retiro` y, cuando ya existe, `RETIRO_ID`.
- El trigger de inmutabilidad no cambia.

### 3.6 Programación de la 032 (up)

| Objeto | Cambio |
|---|---|
| `fn_Cierre_Caja_Retiros(@DIA)` | **Nueva**, tabla en línea: `RET_CANTIDAD`, `RET_MONTO` y `RET_FIRMA` (números de los retiros `'V'` de la fecha en orden ascendente, separados por coma, con `FOR XML PATH`; no se usa `STRING_AGG` para no depender de la versión de SQL Server) |
| `fn_Cierre_Caja_Totales(@DIA)` | ALTER: añade `RET_CANTIDAD`, `RET_MONTO`, `EFECTIVO_ESPERADO = EFECTIVO − RET_MONTO` y `TOTAL_ESPERADO = TOTAL_RECOLECTADO − RET_MONTO` (con `CROSS APPLY` a la función anterior). El `SELLO_TOTALES` añade al final `'|' + RET_CANTIDAD + '|' + RET_MONTO + '|' + RET_FIRMA`. El resto de columnas, el filtro de la 030 y el orden no cambian |
| `sp_Cierre_Caja_Auditoria_Registrar` | ALTER: parámetro opcional `@RETIRO_ID INT = NULL` |
| `sp_Cierre_Caja_Autorizacion_Verificar` | ALTER: parámetros opcionales `@RETIRO_ID INT = NULL` y `@CONTEXTO NVARCHAR(40) = NULL` (se copia a `DETALLE` en `INTENTO_FALLIDO` cuando no hay otro). **La lógica de verificación, bloqueo y S-1 no cambia** |
| `sp_Cierre_Caja_Retiro_Insertar_Interno` | **Nuevo, uso interno** (§5.1) |
| `sp_Cierre_Caja_Retiro_Anular_Interno` | **Nuevo, uso interno** (§5.2) |
| `sp_Cierre_Caja_Retiro_Registrar` | **Nuevo** |
| `sp_Cierre_Caja_Retiro_Anular` | **Nuevo** |
| `sp_Cierre_Caja_Retiro_Disponible` | **Nuevo**, solo lectura |
| `sp_Cierre_Caja_Retiro_Listar` | **Nuevo**, solo lectura |
| `sp_Cierre_Caja_Retiro_Comprobante` | **Nuevo** (registra la impresión) |
| `sp_Cierre_Caja_Retiro_Usuarios` | **Nuevo**, solo lectura: internos activos (`CODIGO_ID`, `NOMBRE`) ordenados por nombre |
| `sp_Cierre_Caja_Generar` | ALTER: RS1 con las columnas nuevas de Totales; RS4 con `RETIROS_CANTIDAD`, `RETIROS_MONTO`; **RS6** retiros VÁLIDOS de la fecha; **RS7** retiros guardados con los cierres VÁLIDOS de la fecha |
| `sp_Cierre_Caja_Guardar` | ALTER (§7.1) |
| `sp_Cierre_Caja_Rehacer` | ALTER (§5.3 y §7.2) |
| `sp_Cierre_Caja_Detalle` | ALTER: RS1 con `RETIROS_*`; **RS4** retiros guardados del cierre (siempre; con `DETALLE_ANTERIORES` añade destino, referencia, entrega y recibe) |
| `sp_Cierre_Caja_Listar_Por_Rango` | ALTER: RS1 con `RETIROS_CANTIDAD`, `RETIROS_MONTO`; RS2 con `RETIROS_MONTO` (suma de VÁLIDOS) |
| `sp_Factura_Reporte_Conciliacion_Pagos` | ALTER: columnas `RETIROS_CANTIDAD`, `RETIROS_MONTO`; `ESTADO_CUADRE` compara `FISICO_TOTAL_RECIBIDO` con `TOTAL_RECOLECTADO − RETIROS_MONTO`; la rama «SIN CIERRE» añade dos ceros |
| `sp_Dashboard_Administrativo` | ALTER: `RETIROS_ANULADOS_24H`, `RETIRO_ANULADO_ULTIMO_ID` y `RETIRO_ANULADO_ULTIMO_FECHA` en el conjunto 7 (ATENCIÓN). **Las líneas de `CIERRES_CAMBIADOS_24H` y `FALTANTES_AUTORIZADOS_24H` se copian sin tocar** (la prueba de H11 las lee con una expresión regular) |
| `sp_Cierre_Caja_Insertar` (compatibilidad) | **Sin cambios** en la 032 (H15). Sigue sin descontar retiros; no tiene llamadas desde la aplicación. Se retira en otra migración junto con sus pruebas (riesgo R-R6) |

### 3.7 Down (032)
1. **Compuerta 51394:** si no existe `CIERRE_CAJA_RETIRO`, «Compuerta 032 (down): la migración 032 no está aplicada.» y no cambia nada.
2. **Compuerta 51395:** si `CIERRE_CAJA_RETIRO` tiene filas, o la auditoría tiene acciones `RETIRO_*`, o algún cierre tiene `RETIROS_CANTIDAD > 0`: «Compuerta 032 (down): ya hay retiros registrados. Exporte los datos y decida con el dueño antes de revertir.» Gobernanza nivel 3: revertir con datos borra información de dinero.
3. Restaura **textualmente** desde `Tests/Referencias/*.pre032.sql`: `fn_Cierre_Caja_Totales`, `sp_Cierre_Caja_Auditoria_Registrar`, `sp_Cierre_Caja_Autorizacion_Verificar`, `sp_Cierre_Caja_Generar`, `sp_Cierre_Caja_Guardar`, `sp_Cierre_Caja_Rehacer`, `sp_Cierre_Caja_Detalle`, `sp_Cierre_Caja_Listar_Por_Rango`, `sp_Factura_Reporte_Conciliacion_Pagos` y `sp_Dashboard_Administrativo` (10 objetos, en el orden inverso de dependencia: primero los SP, luego la función).
4. Borra los 8 SP nuevos y `fn_Cierre_Caja_Retiros`.
5. Borra los 3 triggers nuevos, `CIERRE_CAJA_RETIRO_GUARDADO` y `CIERRE_CAJA_RETIRO`.
6. Borra `CK_CIERRE_CAJA_RETIROS`, los `DEFAULT` y las columnas `RETIROS_CANTIDAD` y `RETIROS_MONTO`.
7. Borra `IX_CIERRE_CAJA_AUDITORIA_RETIRO` y la columna `RETIRO_ID`; vuelve a crear `CK_CIERRE_CAJA_AUDITORIA_ACCION` con los 10 valores de la 031 (la compuerta 51395 garantiza que no hay filas con los valores nuevos).
- [Seguro] Un `down` inmediatamente después del `up` devuelve la base exactamente a la 031, sin pérdida.
- [Seguro] El `down` de la 031 exige haber hecho antes el `down` de la 032 (dependencias de columnas y SP). No se edita la 031: está aplicada (regla del proyecto).

---

## 4. Cálculo del disponible y su concurrencia

### 4.1 Definición
```
HOY        = fn_Cierre_Caja_Hoy()                        -- día RD, nunca el del cliente
RECIBIDO   = fn_Cierre_Caja_Totales(HOY).EFECTIVO          -- efectivo de las facturas RECIBIDAS hoy hasta este instante
RETIRADO   = fn_Cierre_Caja_Retiros(HOY).RET_MONTO        -- solo retiros 'V' de HOY
DISPONIBLE = RECIBIDO − RETIRADO
BLOQUEA(m) = m > DISPONIBLE                                -- m = DISPONIBLE se permite (HU-4)
```
- [Seguro] «Hasta el instante» no necesita una hora de recepción: el conjunto de facturas con `ESTADO='RECIBIDA'` y `ESTADO_FECHA = HOY` en un momento dado es exactamente lo recibido hasta ese momento (HU-4 esc. «Disponible al instante del retiro»).
- [Seguro] Sin fondo de caja (P4): el disponible no suma ningún saldo inicial.
- [Seguro] Montos en `decimal(18,2)`; la comparación es exacta (sin flotantes). En JS, `R.redondear2` en las dos partes antes de comparar.

### 4.2 Dónde se comprueba
1. **Pantalla:** R-FORM pide el disponible al abrir y con «Actualizar»; bloquea «Continuar» si `monto > disponible`. No abre la autorización.
2. **Servidor, prevalidación (sin candado):** antes de llamar al verificador. Si `monto > disponible` → **51151** con el disponible, auditoría `RETIRO_RECHAZO` (`DETALLE='TOPE'`) y **sin consumir intento** (HU-4 esc. 2: aunque lleguen credenciales válidas de un administrador).
3. **Servidor, dentro de la transacción:** después de `sp_getapplock 'CIERRE_CAJA|HOY'`, se vuelve a calcular `DISPONIBLE` leyendo los retiros con `WITH (UPDLOCK, HOLDLOCK)`. Si `monto > disponible` → ROLLBACK y **51151** con el disponible nuevo. Este es el control que garantiza el tope.

### 4.3 Por qué no se puede superar el disponible (argumento de corrección)
- [Seguro] **Toda** escritura que cambia los retiros VÁLIDOS de una fecha (registrar, anular, registrar o anular rehaciendo) y toda escritura de un cierre de esa fecha (Guardar, Rehacer, Anular) se hace con el candado exclusivo `CIERRE_CAJA|fecha` tomado **antes** de leer. Dos operaciones de la misma fecha se ejecutan una detrás de otra.
- [Seguro] Por eso, en HU-10 esc. 3 (dos retiros de RD$ 6,000.00 con RD$ 10,000.00 disponibles), la segunda transacción lee el retiro ya confirmado de la primera, calcula RD$ 4,000.00 y lanza 51151 «Disponible: RD$ 4,000.00». La suma queda en RD$ 6,000.00.
- [Seguro] En HU-10 esc. 4 (dos de RD$ 4,000.00) las dos pasan, con números consecutivos (el `MAX + 1` se calcula también bajo candado).
- [Probable] Las recepciones de facturas no toman el candado. Una recepción que se confirma entre la lectura y el INSERT solo **sube** `RECIBIDO`, así que el tope comprobado sigue siendo conservador.
- [Probable] **Lo único que puede bajar `RECIBIDO` después de un retiro** es una corrección posterior de una factura ya recibida (cambio de su `EFECTIVO`, de su estado o de su `ESTADO_FECHA`). La eliminación de facturas `RECIBIDA` ya está bloqueada (H16). Ese caso no es un retiro mayor que el disponible en su instante (métrica de la spec), pero sí puede dejar `RETIRADO > RECIBIDO` en el día. Mitigación: Generar devuelve `retirosSuperanEfectivo = EFECTIVO_ESPERADO < 0`, la pantalla y el ticket lo muestran, y la consulta de solo lectura de la métrica §6 lo detecta (riesgo R-R1).

### 4.4 Cambio de día
- [Seguro] La fecha la fija el servidor al guardar (R13). Un formulario abierto a las 23:58 y confirmado a las 00:01 guarda el retiro con la fecha nueva y el tope se calcula con el efectivo del día nuevo (HU-9 esc. 2): si lo supera, 51151 con el disponible del día nuevo y el botón «Corregir el monto».
- La pantalla **no envía** `fecha`. Si una llamada directa la envía y no es hoy → **51154**, auditada como `RETIRO_RECHAZO` (`DETALLE='FECHA'`) (HU-9 esc. 1).

---

## 5. Reglas por operación (pseudocódigo)

Términos del ADR 011 §4.1 (`PUEDE_OPERAR`, `ES_SUP`, `ES_ADMIN`, `TEXTO_OK`, `fn_Cierre_Caja_Largo_Texto`). `NIVEL(DIAS) = DIAS = 0 ? 'SUPERVISOR' : 'ADMIN'`.

### 5.1 Registrar (sin cierre guardado)
```
REGISTRAR(e, monto, entrega, recibe, destino, ref?, motivo?, fecha?, aut):
  si no PUEDE_OPERAR(e) -> 51136
  si fecha llega y fecha <> HOY -> auditoría RETIRO_RECHAZO 'FECHA'; 51154
  VALIDAR_DATOS:                                   -- también en C#; el SP es la última palabra
    monto nulo, <= 0 o con más de 2 decimales -> 51150    (parámetro decimal(19,4): detecta el tercer decimal)
    entrega no es un USUARIO activo -> 51158
    recibe.tipo = 'I' y no es un USUARIO activo -> 51159
    recibe.tipo = 'I' y recibe.usuarioId = entrega -> 51160        (D-R10)
    recibe.tipo = 'E' y nombre vacío o > 100 -> 51161
    recibe.tipo = 'E' y documento vacío o > 20 -> 51162
    recibe.tipo no es I ni E -> 51159
    destino fuera de la lista -> 51163
    referencia > 50 o motivo > 500 -> 51164
  si hay un cierre 'V' de HOY -> auditoría RECHAZO_CONCURRENCIA 'Retiro'; 51152 (nombre y hora de quien lo guardó, id)
  si monto > DISPONIBLE (sin candado) -> auditoría RETIRO_RECHAZO 'TOPE'; 51151 (disponible)
  si no hay aut -> 51141
  VERIFICAR(e, aut, 'SUPERVISOR', contexto 'Retiro')   -- 51130 / 51131; el intento queda confirmado
  TRAN:
    applock('CIERRE_CAJA|' + HOY)  (falla -> 51167)
    EXEC sp_Cierre_Caja_Retiro_Insertar_Interno(...)  -> @RETIRO_ID
  COMMIT
  CATCH: 51152/51167 -> RECHAZO_CONCURRENCIA; 51151 -> RETIRO_RECHAZO 'TOPE'; THROW

INSERTAR_INTERNO(...):                             -- exige @@TRANCOUNT > 0 y el applock de la fecha; si no, 51169
  si hay un cierre 'V' de HOY (UPDLOCK, HOLDLOCK) -> 51152
  DISPONIBLE con retiros leídos WITH (UPDLOCK, HOLDLOCK)
  si monto > DISPONIBLE -> 51151
  applock('CIERRE_CAJA_RETIRO|NUMERO'); id = ISNULL(MAX(RETIRO_ID), 0) + 1
  INSERT (nombres copiados de USUARIOS, FECHA_DIA = HOY, FECHA_HORA = ahora RD, ESTADO 'V', autorizador, CIERRE_REHECHO_ID si viene)
  auditoría RETIRO_REGISTRO (RETIRO_ID, FECHA_DIA, ejecutor, autorizador, propia, MOTIVO, DETALLE 'Monto RD$ X; destino Y; recibe interno|externo')
```
- En la auditoría **nunca** se escribe el documento del externo (privacidad); el monto va en `DETALLE`.
- `INSERTAR_INTERNO` recibe el parámetro `@COMPROBAR_CIERRE BIT`: vale 1 en la operación suelta y 0 cuando lo llama Rehacer (que acaba de anular el cierre vigente dentro de la misma transacción).

### 5.2 Anular (fecha sin cierre guardado)
```
ANULAR_RETIRO(e, retiroId, motivo, aut):
  r = RETIRO(retiroId) (51155)
  si no PUEDE_OPERAR(e) -> 51136
  DIAS = DATEDIFF(day, r.FECHA_DIA, HOY); si DIAS > 31 -> 51157
  si r.ESTADO = 'A' -> auditoría RECHAZO_CONCURRENCIA; 51156 (nombre y hora de quien anuló)
  si no TEXTO_OK(motivo) -> 51137
  si hay un cierre 'V' de r.FECHA_DIA -> 51153 (id del cierre)
  si no hay aut -> 51141
  VERIFICAR(e, aut, NIVEL(DIAS), retiroId)          -- hoy supervisor; 1-31 días, administrador
  TRAN:
    applock('CIERRE_CAJA|' + r.FECHA_DIA) (51167)
    EXEC sp_Cierre_Caja_Retiro_Anular_Interno(...)
  COMMIT

ANULAR_INTERNO(...):                               -- exige transacción y applock (51169)
  relectura WITH (UPDLOCK, HOLDLOCK): si 'A' -> 51156
  si @COMPROBAR_CIERRE = 1 y hay un cierre 'V' de la fecha -> 51153
  UPDATE a 'A' (ANULADO_EN, ANULADO_POR_ID, ANULACION_AUTORIZADA_POR_ID, ANULACION_PROPIA, MOTIVO_ANULACION, ANULACION_CIERRE_ID si viene)
  auditoría RETIRO_ANULACION (RETIRO_ID, motivo, autorizador)
```

### 5.3 Con el cierre guardado: `sp_Cierre_Caja_Rehacer` ampliado (RR-9, HU-7, HU-8)

Parámetros nuevos, todos opcionales (la firma actual sigue funcionando):

| Parámetro | Tipo | Uso |
|---|---|---|
| `@RETIRO_OPERACION` | `varchar(10) = NULL` | `NULL` (rehacer normal), `'REGISTRAR'` o `'ANULAR'` |
| `@RETIRO_MONTO` | `decimal(19,4) = NULL` | REGISTRAR |
| `@RETIRO_ENTREGA_ID` | `int = NULL` | REGISTRAR |
| `@RETIRO_RECIBE_TIPO` | `char(1) = NULL` | REGISTRAR |
| `@RETIRO_RECIBE_ID` | `int = NULL` | REGISTRAR, interno |
| `@RETIRO_RECIBE_NOMBRE` | `nvarchar(100) = NULL` | REGISTRAR, externo |
| `@RETIRO_RECIBE_DOCUMENTO` | `nvarchar(20) = NULL` | REGISTRAR, externo |
| `@RETIRO_DESTINO` | `varchar(12) = NULL` | REGISTRAR |
| `@RETIRO_REFERENCIA` | `nvarchar(50) = NULL` | REGISTRAR |
| `@RETIRO_MOTIVO` | `nvarchar(500) = NULL` | REGISTRAR (opcional) |
| `@RETIRO_ANULAR_ID` | `int = NULL` | ANULAR |

Orden dentro del SP (los pasos nuevos en negrita):
```
REHACER(e, cierreId, ..., motivo, sello, aut, anularOtros, retiroOp?):
  (prevalidación actual del ADR 011 y del Anexo A, sin cambios: 51143, 51144, 51136, 51139, 51134, 51132/51135, 51142, 51145, 51110, 51137)
  **si retiroOp no es NULL, REGISTRAR ni ANULAR, o llegan datos de las dos -> 51165**
  **si retiroOp = 'REGISTRAR':**
     **c.FECHA_DIA <> HOY -> 51154**                  (los retiros solo son de hoy)
     **VALIDAR_DATOS (§5.1) -> 51150, 51158-51164**
     **monto > DISPONIBLE (sin candado) -> auditoría RETIRO_RECHAZO 'TOPE'; 51151**
  **si retiroOp = 'ANULAR':**
     **r = RETIRO (51155); r.FECHA_DIA <> c.FECHA_DIA -> 51166; r.ESTADO = 'A' -> 51156**
  RET_NUEVO = RET_MONTO(fecha) + (REGISTRAR ? monto : 0) − (ANULAR ? r.MONTO : 0)
  DIF = ROUND(FISICO_TOTAL − (TOTAL_RECOLECTADO − RET_NUEVO), 2); faltante y observación (51138) con esa DIF
  51141 si no hay aut
  VERIFICAR(e, aut, NIVEL(DIAS del cierre))        -- una sola autorización
  TRAN:
    applock('CIERRE_CAJA|fecha'); relecturas del Anexo A sin cambios (51132, 51142)
    sello recalculado <> sello -> 51133              -- el sello es el del estado ANTES del cambio del retiro
    **REGISTRAR: Insertar_Interno(@COMPROBAR_CIERRE = 0) -> nuevo retiro (51151 bajo candado)**
    **ANULAR: Anular_Interno(@COMPROBAR_CIERRE = 0, motivo de la anulación = motivo del rehecho) (51156)**
    t = fn_Cierre_Caja_Totales(fecha)                -- ya incluye el cambio del retiro
    DIF con t.TOTAL_ESPERADO; si el faltante cambió respecto a la prevalidación -> 51133
    anula el viejo, inserta el nuevo con RETIROS_CANTIDAD/MONTO = t.RET_*, enlaces y CIERRE_CAJA_FACTURA (sin cambios)
    **INSERT CIERRE_CAJA_RETIRO_GUARDADO del nuevo cierre (retiros 'V' de la fecha)**
    **UPDATE del retiro: CIERRE_REHECHO_ID o ANULACION_CIERRE_ID = nuevo cierre** (columnas permitidas por el trigger solo en la misma transacción del INSERT o de la anulación; ver nota)
    auditoría MODIFICACION con CAMBIOS que incluye RETIROS_CANTIDAD y RETIROS_MONTO; la fila RETIRO_* lleva CIERRE_NUEVO_ID
  COMMIT
  SELECT CIERRE_ID, REEMPLAZA_A_ID, ANULADOS_JUNTO, RETIRO_ID
```
- **Nota de implementación:** para no abrir una excepción en el trigger, `Insertar_Interno` y `Anular_Interno` reciben el id del cierre nuevo como parámetro. Por eso, dentro de la transacción de Rehacer el orden real es: insertar el cierre nuevo con `RETIROS_*` calculados con `RET_NUEVO`, **después** llamar al SP interno del retiro con ese id, y por último volver a leer `fn_Cierre_Caja_Retiros(fecha)` y comprobar que `RET_CANTIDAD`/`RET_MONTO` coinciden con lo insertado en el cierre (si no, 51133 y ROLLBACK). El resultado es el mismo y el trigger de §3.2 queda sin excepciones.
- El CATCH de Rehacer añade 51151 y 51167 a la auditoría (`RETIRO_RECHAZO` y `RECHAZO_CONCURRENCIA`). La prueba existente que exige que todo `THROW 51127|51132|51135` del TRY esté en la lista del CATCH sigue cumpliéndose.
- Un fallo en cualquier punto revierte el retiro y el cierre (HU-7 esc. 2 y 3).
- Un cierre «Anulado sin reemplazo» no es `'V'`: el retiro se registra como en un día sin cierre (HU-7 esc. 4).

### 5.4 Comprobante e impresión
```
COMPROBANTE(e, retiroId):
  si no PUEDE_OPERAR(e) -> 51136
  r = RETIRO (51155)
  previas = COUNT(auditoría RETIRO_IMPRESION de r)
  marca = r.ESTADO = 'A' ? 'ANULADO' : (previas > 0 ? 'COPIA' : NULL)
  auditoría RETIRO_IMPRESION (RETIRO_ID, ejecutor, DETALLE = marca ?? 'ORIGINAL')
  devuelve todos los datos de RR-12 (documento completo), marca, quién imprime y cuándo, y los datos de la anulación
```
- La auditoría se registra **antes** de devolver los datos: «la reimpresión queda registrada (quién y cuándo)» (HU-5).

---

## 6. Contratos

Convención de `BaseController.ErrorJson` (ADR 011 §5): éxito `{ success:true, data }`; error de negocio HTTP 200 `{ success:false, codigo, message, ...datos }`; sin permiso 403 sin cuerpo; error técnico, mensaje genérico. Fechas `dd/mm/yyyy`, fecha y hora `dd/mm/yyyy HH:mm`, montos como número.

### 6.1 Procedimientos almacenados

| SP | Parámetros | Devuelve |
|---|---|---|
| `sp_Cierre_Caja_Retiro_Disponible` | `@EJECUTOR_ID` | `HOY`, `AHORA`, `RECIBIDO`, `RET_CANTIDAD`, `RET_MONTO`, `DISPONIBLE`, `CIERRE_HOY_ID`, `CIERRE_HOY_USUARIO`, `CIERRE_HOY_HORA`. 51136 |
| `sp_Cierre_Caja_Retiro_Usuarios` | — | `CODIGO_ID`, `NOMBRE` de internos activos |
| `sp_Cierre_Caja_Retiro_Listar` | `@FECHA varchar(10)` | **RS1** retiros de la fecha (V y A) con `RECIBE_DOCUMENTO_MASCARA` (nunca el documento completo), nombres de ejecutor, autorizador y anulación, y `PUEDE_ANULAR_PLAZO` (0-31 días). **RS2** `RET_CANTIDAD`, `RET_MONTO`, `DISPONIBLE` (NULL si no es hoy), cierre VÁLIDO de la fecha (id, usuario, hora) o NULL. 51110 |
| `sp_Cierre_Caja_Retiro_Registrar` | `@MONTO decimal(19,4)`, `@ENTREGA_ID`, `@RECIBE_TIPO char(1)`, `@RECIBE_ID = NULL`, `@RECIBE_NOMBRE nvarchar(100) = NULL`, `@RECIBE_DOCUMENTO nvarchar(20) = NULL`, `@DESTINO varchar(12)`, `@REFERENCIA nvarchar(50) = NULL`, `@MOTIVO nvarchar(500) = NULL`, `@FECHA varchar(10) = NULL`, `@EJECUTOR_ID`, `@EJECUTOR_REAL_ID`, `@AUT_PROPIA`, `@AUT_USUARIO`, `@AUT_CLAVE_HASH char(64)` | `RETIRO_ID`, `MONTO`, `FECHA_HORA`, `DISPONIBLE`. THROW 51130, 51131, 51136, 51141, 51150-51154, 51158-51164, 51167 |
| `sp_Cierre_Caja_Retiro_Anular` | `@RETIRO_ID`, `@MOTIVO`, ejecutor y autorización | `RETIRO_ID`, `FECHA_DIA`, `DISPONIBLE` (NULL si no es hoy). THROW 51130, 51131, 51136, 51137, 51141, 51153, 51155-51157, 51167 |
| `sp_Cierre_Caja_Retiro_Comprobante` | `@RETIRO_ID`, `@EJECUTOR_ID`, `@EJECUTOR_REAL_ID` | Fila con todos los campos, `MARCA`, `IMPRESO_POR`, `IMPRESO_EN`. THROW 51136, 51155 |
| `sp_Cierre_Caja_Retiro_Insertar_Interno` / `_Anular_Interno` | Internos | Solo los llaman los SP anteriores y Rehacer. 51169 si se llaman sin transacción ni candado |
| `sp_Cierre_Caja_Rehacer` | Los actuales + los 11 de §5.3 | `CIERRE_ID`, `REEMPLAZA_A_ID`, `ANULADOS_JUNTO`, **`RETIRO_ID`** (NULL sin operación de retiro) |

[Seguro] Los SP nuevos de escritura vuelven a comprobar el permiso en la base en cada llamada (A10 del ADR 011): la caché de 2 minutos no abre la puerta.

### 6.2 Endpoints (`Cierre_CajaController`, detrás de `OnActionExecuting` §2.4 del ADR 011)

> **Sustituido como referencia por el [[#Anexo A - Contrato implementado (12/12/2026)|Anexo A - Contrato implementado (12/12/2026)]]** (desviación 8 de §15). La tabla y los esquemas siguientes se conservan como diseño aprobado; los nombres de campos reales son los del anexo.

| Método y ruta | Request | Response `data` |
|---|---|---|
| `POST Cierre_Caja_Retiro_Formulario` | `{}` | `{ hoy, disponible:{recibido, retirosCantidad, retirosMonto, disponible, calculadoEn}, cierreHoy:{cierreId, guardadoPor, guardadoA}\|null, usuarios:[{id, nombre}], actual:{id, nombre}, destinos:[{codigo, texto}], capacidades }` |
| `POST Cierre_Caja_Retiro_Disponible` | `{}` | `{ hoy, recibido, retirosCantidad, retirosMonto, disponible, calculadoEn, cierreHoy }` |
| `POST Cierre_Caja_Retiro_Listar` | `{ fecha }` | `{ fecha, esHoy, retiros:[retiro], totalValido:{cantidad, monto}, disponible\|null, cierreValido:{cierreId, guardadoPor, guardadoA}\|null }` |
| `POST Cierre_Caja_Retiro_Registrar` | `RetiroSolicitud` (abajo) | `{ retiroId, monto, fechaHora, disponible }` |
| `POST Cierre_Caja_Retiro_Anular` | `{ retiroId, motivo, autorizacion }` | `{ retiroId, fecha, disponible\|null }` |
| `POST Cierre_Caja_Retiro_Comprobante` | `{ retiroId }` | `comprobante` (abajo) |
| `POST Cierre_Caja_Rehacer` (ampliado) | Lo actual + `retiro?: { operacion:"REGISTRAR", ...RetiroSolicitud sin autorizacion } \| { operacion:"ANULAR", retiroId }` | Lo actual + `retiroId\|null` |
| `POST Cierre_Caja_Generar` (ampliado) | Igual | Lo actual + `totales.{retirosCantidad, retirosMonto, efectivoEsperado, totalEsperado}`, `retiros:[{retiroId, hora, monto, destino, referencia, entrega, recibe, externo}]`, `retirosSuperanEfectivo`, `vigente.retirosGuardados:[{retiroId, hora, monto}]`. Cada `cierre` añade `retirosCantidad`, `retirosMonto` |
| `POST Cierre_Caja_Detalle` (ampliado) | Igual | Lo actual + `retiros:[{retiroId, hora, monto, destino?, referencia?, entrega?, recibe?}]` (los 4 últimos solo con `DETALLE_ANTERIORES`) |
| `GET Cierre_Caja_Historial` (ampliado) | Igual | `filas[].retirosCantidad`, `filas[].retirosMonto`, `indicadores.retirosMonto` |
| `POST Factura_Reporte/ObtenerReporteConciliacionPagos` | Igual | Filas con `RETIROS_CANTIDAD`, `RETIROS_MONTO`; `ESTADO_CUADRE` neto |
| `GET Dashboard/Datos` | Igual | `ATENCION.RETIROS_ANULADOS_24H`, `RETIRO_ANULADO_ULTIMO_ID`, `RETIRO_ANULADO_ULTIMO_FECHA` (el panel ya es solo de administradores) |

```json
{
  "RetiroSolicitud": {
    "type": "object", "additionalProperties": false,
    "required": ["monto", "entregaId", "recibe", "destino", "autorizacion"],
    "properties": {
      "monto": { "type": "number", "exclusiveMinimum": 0, "multipleOf": 0.01 },
      "entregaId": { "type": "integer", "minimum": 1 },
      "recibe": {
        "type": "object", "required": ["tipo"],
        "properties": {
          "tipo": { "enum": ["I", "E"] },
          "usuarioId": { "type": "integer", "minimum": 1 },
          "nombre": { "type": "string", "minLength": 1, "maxLength": 100 },
          "documento": { "type": "string", "minLength": 1, "maxLength": 20 }
        },
        "if": { "properties": { "tipo": { "const": "I" } } },
        "then": { "required": ["usuarioId"] },
        "else": { "required": ["nombre", "documento"] }
      },
      "destino": { "enum": ["CAJA_FUERTE", "DEPOSITO", "OFICINA"] },
      "referencia": { "type": ["string", "null"], "maxLength": 50 },
      "motivo": { "type": ["string", "null"], "maxLength": 500 },
      "fecha": { "type": "string", "pattern": "^\\d{2}/\\d{2}/\\d{4}$", "description": "Opcional; la pantalla no la envía" },
      "autorizacion": { "$ref": "ADR 011 §5.2 autorizacion" }
    }
  },
  "retiro": {
    "retiroId": "integer", "fechaDia": "dd/mm/yyyy", "hora": "HH:mm", "monto": "number",
    "destino": "CAJA_FUERTE|DEPOSITO|OFICINA", "destinoTexto": "string", "referencia": "string|null", "motivo": "string|null",
    "entrega": "string", "recibe": "string", "recibeExterno": "boolean", "documentoMascara": "string|null (••••5678)",
    "ejecutor": "string", "autorizo": "string", "autorizacionPropia": "boolean", "estado": "V|A",
    "anuladoEn": "string|null", "anuladoPor": "string|null", "anulacionAutorizo": "string|null", "motivoAnulacion": "string|null",
    "puedeAnular": "boolean (VÁLIDO y dentro de 31 días)", "cierreRehechoId": "integer|null", "anulacionCierreId": "integer|null"
  },
  "comprobante": {
    "retiro": "retiro + documento (completo, solo aquí) + montoEnLetras",
    "marca": "null|COPIA|ANULADO", "impresoPor": "string", "impresoEn": "dd/mm/yyyy HH:mm:ss"
  }
}
```

- Destinos: `CAJA_FUERTE` = «Caja fuerte», `DEPOSITO` = «Depósito bancario», `OFICINA` = «Oficina». La lista la envía el servidor; el texto se repite en `Cierre_Caja_Reglas.js` y una prueba exige que coincidan.
- El controlador ignora cualquier `ejecutorId`, `claveHash` o `documento` de otra persona que envíe el cliente (`Identificar`, como en el #122).

### 6.3 Códigos de error (51150-51169)

| THROW | `codigo` | Texto para el usuario | Datos extra |
|---|---|---|---|
| 51150 | `RETIRO_MONTO_INVALIDO` | «Ingrese un monto mayor que RD$ 0.00 con hasta 2 decimales.» | — |
| 51151 | `RETIRO_SUPERA_DISPONIBLE` | «El retiro supera el efectivo disponible. Disponible: RD$ {X}» | `disponible` (el SP envía `texto\|\|disponible`) |
| 51152 | `RETIRO_CIERRE_GUARDADO` | «El cierre del día ya fue guardado por {usuario} a las {HH:mm}; para registrar un retiro, rehaga el cierre.» | `guardadoPor`, `guardadoA`, `cierreId` |
| 51153 | `RETIRO_REHACER_CIERRE` | «El cierre N.º {id} del {fecha} ya está guardado. Para anular este retiro hay que rehacer el cierre con autorización.» | `cierreId` |
| 51154 | `RETIRO_FECHA_NO_HOY` | «Los retiros solo se registran con la fecha de hoy.» | — |
| 51155 | `RETIRO_NO_ENCONTRADO` | «El retiro indicado no existe.» | — |
| 51156 | `RETIRO_YA_ANULADO` | «Este retiro ya fue anulado por {usuario} a las {HH:mm}.» | `anuladoPor`, `anuladoA` |
| 51157 | `RETIRO_FUERA_PLAZO` | «Los retiros de más de 31 días ya no se pueden anular.» | — |
| 51158 | `RETIRO_ENTREGA_INVALIDA` | «Elija quién entrega el efectivo.» | `campo: "entrega"` |
| 51159 | `RETIRO_RECIBE_INVALIDO` | «Elija quién recibe el efectivo.» | `campo: "recibe"` |
| 51160 | `RETIRO_MISMA_PERSONA` | «Quien entrega y quien recibe no pueden ser la misma persona.» | `campo: "recibe"` |
| 51161 | `RETIRO_EXTERNO_NOMBRE` | «Escriba el nombre completo de quien recibe.» | `campo: "nombre"` |
| 51162 | `RETIRO_EXTERNO_DOCUMENTO` | «Escriba el número de documento de quien recibe.» | `campo: "documento"` |
| 51163 | `RETIRO_DESTINO_INVALIDO` | «Elija el destino del efectivo.» | `campo: "destino"` |
| 51164 | `RETIRO_TEXTO_LARGO` | «La referencia admite hasta 50 caracteres y el motivo hasta 500.» | — |
| 51165 | `RETIRO_OPERACION_INVALIDA` | «Indique un solo cambio de retiro al rehacer el cierre.» | — |
| 51166 | `RETIRO_FECHA_DISTINTA` | «El retiro no pertenece a la fecha de este cierre.» | — |
| 51167 | `RETIRO_OCUPADO` | «Otra persona está registrando un retiro o guardando el cierre en este momento. Intente de nuevo.» | — |
| 51168 | `REGLA` | «Los retiros no se borran ni se modifican; se anulan.» | — |
| 51169 | `REGLA` | «No se pudo completar la operación del retiro. Intente de nuevo.» (uso interno; no debería verse) | — |

- Se reutilizan sin cambios: 51130, 51131, 51133, 51136, 51137, 51141 (y en Rehacer, todos los del ADR 011).
- `CodigoDeNumero` añade 51150-51167. 51168 y 51169 caen en el rango `REGLA`, como 51146 y 51147.
- `TraductorErroresSql` convierte, con el separador `||` existente: 51151 → `disponible` (número), 51152 → `guardadoPor`, `guardadoA`, `cierreId`, 51153 → `cierreId`, 51156 → `anuladoPor`, `anuladoA`. El texto visible queda solo en `message`.
- Los textos de 51150, 51151, 51152, 51154, 51156, 51157, 51161 y 51162 son los de la spec y la UX, sin cambios.

---

## 7. Integración con el cierre y el resto de pantallas

### 7.1 Generar y Guardar
- **Generar** devuelve el esperado neto (`totalEsperado`) y la lista de retiros VÁLIDOS. La pantalla compara lo contado contra `totalEsperado` y muestra la leyenda «Recibido RD$ X − retiros RD$ Y» y el bloque «Retiros del día: N — RD$ X» (UX §4.3). Con un vigente, la vista usa los retiros **guardados** (`vigente.retirosGuardados`, `vigente.retirosMonto`).
- **Guardar** (cambios en el SP):
  - prevalidación: `@DIF = ROUND(@FISICO_TOTAL − (@REC − @RET), 2)` con `@RET` de `fn_Cierre_Caja_Totales`;
  - dentro del candado: `@SELLO` ya incluye los retiros (§3.6); si cambiaron → 51133 (HU-10 esc. 1);
  - INSERT con `RETIROS_CANTIDAD`, `RETIROS_MONTO` y `DIFERENCIA` neta;
  - INSERT de `CIERRE_CAJA_RETIRO_GUARDADO` con los retiros VÁLIDOS de la fecha y comprobación de que su número y su suma coinciden con `RETIROS_*` (si no, 51133);
  - la auditoría de la creación añade `; retiros: N (RD$ X)` en `DETALLE`.
- El cierre de una **fecha pasada** también descuenta los retiros VÁLIDOS de esa fecha.

### 7.2 Rehacer
- Sin operación de retiro: recalcula los retiros VÁLIDOS de la fecha (RR-9), guarda `RETIROS_*` y la lista en el cierre nuevo. El cierre anulado conserva los suyos (HU-7 esc. 2: el 1240 sigue con «0 — RD$ 0.00»).
- Con operación de retiro: §5.3.
- `CAMBIOS` de la auditoría añade `RETIROS_CANTIDAD` y `RETIROS_MONTO` cuando cambian. `R.nombreCampoCambio` añade «Retiros del día (cantidad)» y «Retiros del día (monto)».

### 7.3 Historial y Detalle
- Columna «Retiros» después de «Recolectado»: «2 · RD$ 70,000.00»; «0 · RD$ 0.00» en `text-body-secondary`.
- Detalle → Datos: «Retiros del día: 2 — RD$ 70,000.00», «Efectivo esperado (neto)», «Esperado total (neto)» y la tabla Hora / N.º / Monto con `caption`.
- Indicadores: se añade «Retiros» (suma de VÁLIDOS del rango). Las demás sumas no cambian.

### 7.4 Conciliación de pagos
- Columna «Retiros» después de «Recolectado» (DataTables, `text-end`); «—» en la fila «SIN CIERRE».
- Indicador «Retiros: RD$ X» (solo filas con `ESTADO <> 'S'`), en `CalcularKPIs`, el reporte impreso y el Excel.
- `ESTADO_CUADRE` viene del SP con el esperado neto (§3.6). La `DIFERENCIA` ya viene guardada neta. Con RD$ 20,000.00 contados de un esperado neto de RD$ 20,000.00 se ve CUADRADO y 0.00.
- Nota fija: «El esperado ya descuenta los retiros de efectivo del día.»

### 7.5 Torre de control (HU-14)
- `Dashboard.js`, junto a los avisos actuales:
  `if (a.RETIROS_ANULADOS_24H > 0) x.push({ ico:'caja', c:'ambar', cls:'text-warning-emphasis', t:'Retiros de efectivo anulados: ' + a.RETIROS_ANULADOS_24H, s:'Cierre de caja → Retiros de efectivo → revisa quién autorizó y por qué (últimas 24 horas)', ir:'Cierre_Caja/Cierre_Caja' })`.
- Al pulsar, `window.SLS_CierreRetiroPendiente = { fecha: RETIRO_ANULADO_ULTIMO_FECHA, retiroId: RETIRO_ANULADO_ULTIMO_ID }` y `Cierre_Caja.js` abre R-LISTA de esa fecha con la fila resaltada (`cc-resaltada`) (D-R8).
- Los retiros registrados no avisan. `CIERRES_CAMBIADOS_24H` no cuenta acciones `RETIRO_*`; un «anular retiro y rehacer» suma 1 en cierres (la `MODIFICACION`) y 1 en retiros anulados, que es correcto.

### 7.6 Ticket del cierre y comprobante del retiro
- **Ticket del cierre** (`Cierre_Caja_Ticket.armarModelo`): sección «RETIROS DEL DÍA» entre «Totales de Entregas» y «Monto del Cierre de Caja», con «Retiros del día: N — RD$ X», una línea por retiro (hora, n.º, monto), «T. Recolectar», «− Retiros» y «ESPERADO EN CAJA» (`.tk-hl`). `DIFERENCIA FINAL` = `diferencia` guardada (o la calculada contra el esperado neto en el borrador). Con detalle, una línea `tk-fact` por retiro con destino, referencia, entrega y recibe (D-R5). Borrador: retiros actuales; reimpresión: retiros guardados (RR-10). Con `retirosSuperanEfectivo`, línea «Atención: los retiros superan el efectivo del sistema».
- **Comprobante** (función nueva `armarComprobanteRetiro(datos)`, pura, más su render con el CSS `.tk-*`): todos los campos de RR-12 y de la UX §4.4.1, el monto en letras (D-R12) bajo la cifra, el documento completo (D-R7), las firmas ENTREGA/RECIBE con `.tk-fh`, y la marca que envía el servidor (COPIA o ANULADO; nunca las dos).

### 7.7 Texto «Retiros del día»
Una sola función `R.textoRetirosDelDia(cantidad, monto)` en `Cierre_Caja_Reglas.js` produce «Retiros del día: N — RD$ X» para la pantalla, el ticket, el Historial y la Conciliación (métrica de la spec).

---

## 8. Seguridad

| Tema | Medida |
|---|---|
| Acceso | Las acciones nuevas están en `Cierre_CajaController`, así que pasan por `OnActionExecuting` (Interno + «Cierre de caja» o administrador; 403 y `ACCESO_DENEGADO` auditado). Los SP vuelven a leer el permiso actual (51136). La Conciliación sigue con S-3 del ADR 011 |
| Autorizador | `sp_Cierre_Caja_Autorizacion_Verificar` sin cambios de regla: activo, único, con facultad según el plazo, bloqueo 5/15 por nombre compartido con los cierres, S-1. Stiven no se autoriza a sí mismo (51130) |
| Tope | Comprobado en el servidor dentro del candado (§4.3). Ninguna autorización ni permiso lo salta, ni siquiera un administrador |
| Contraseña | Igual que en el #122: solo POST, sin recortar, hash en C#, variable local en el SP, nunca en logs, auditoría ni respuesta |
| Documento del externo (D-R7) | Guardado completo; solo `Cierre_Caja_Retiro_Comprobante` lo devuelve completo. Las listas devuelven `••••` + 4 últimos calculado en el SP. Nunca en `DETALLE` de la auditoría ni en `LOG_EVENTOS`. El comprobante se imprime en papel y se custodia como cualquier recibo |
| Entradas | Validadas en CN (`ReglasRetiro`) y otra vez en el SP: monto con `decimal(19,4)` para detectar el tercer decimal, listas cerradas para destino y tipo, largos máximos, usuarios activos de `USUARIOS`. Dapper con parámetros (sin SQL dinámico) |
| Fecha y hora | Siempre del servidor (`fn_Cierre_Caja_Ahora`, UTC-4) |
| Integridad | Triggers: no se borra ningún retiro; solo V → A; la lista guardada con el cierre no cambia. CHECK de receptor, de personas distintas y de anulación |
| Escritura de cierres | Sin cambios: índice único filtrado `ESTADO='V' AND LEGADO=0`; ningún SP nuevo escribe `LEGADO` |
| CSRF | [Probable] Igual que el #122 (R7 del ADR 011, issue transversal). El riesgo se limita porque toda escritura pide usuario y contraseña de un autorizador |
| Gobernanza nivel 3 | Sin gastos. La 032 no cambia datos existentes; copia de seguridad completa antes de desplegar (§11). El `down` con retiros registrados lo decide el dueño (51395) |

---

## 9. Cambios por capa y archivo (rutas relativas al repositorio)

**Base de datos**
- `mssql_database/migrations/032_retiro_parcial_efectivo.up.sql` y `.down.sql` (§3).
- `mssql_database/tests/032_retiro_parcial_efectivo_casos.sql` y `mssql_database/tests/032_retiro_qa_migracion.ps1` (base desechable, con la guarda `$(BD_PRUEBAS)` del 031).
- `Tests/Referencias/<objeto>.pre032.sql` de los 10 objetos de §3.7 paso 3, sacados de `development`.
- Volcados UTF-16 con BOM: tablas `dbo.CIERRE_CAJA_RETIRO`, `dbo.CIERRE_CAJA_RETIRO_GUARDADO`, `dbo.CIERRE_CAJA` y `dbo.CIERRE_CAJA_AUDITORIA`; `fn_Cierre_Caja_Retiros` y `fn_Cierre_Caja_Totales`; los 8 SP nuevos y los 9 SP modificados.

**CapaEntidad**
- `Cierre_Caja_Retiro.cs` (nuevo): `Cierre_Caja_Retiro`, `Cierre_Caja_Retiro_Solicitud`, `Cierre_Caja_Retiro_Recibe`, `Cierre_Caja_Retiro_Disponible`, `Cierre_Caja_Retiro_Listado`, `Cierre_Caja_Retiro_Comprobante`, `Cierre_Caja_Retiro_Guardado`, `DestinoRetiro` (constantes).
- `Cierre_Caja.cs`: `RETIROS_CANTIDAD`, `RETIROS_MONTO` en `Cierre_Caja`; `RET_CANTIDAD`, `RET_MONTO`, `EFECTIVO_ESPERADO`, `TOTAL_ESPERADO` en `Cierre_Caja_Consulta_DTO`; `RETIRO_ID` en `Cierre_Caja_Resultado`; `Retiro` en `Cierre_Caja_Solicitud`; `Retiros`/`RetirosGuardados` en `Cierre_Caja_Generacion` e `Cierre_Caja_Impresion`; `RETIROS_MONTO` en `Cierre_Caja_Indicadores`.
- `ReglaNegocioException.cs`: 51150-51167 en `CodigoDeNumero`.
- `Dashboard_Administrativo.cs`: 3 propiedades.

**CapaDatos**
- `CD_Cierre_Caja_Retiro.cs` (nuevo): Disponible, Usuarios, Listar, Registrar, Anular, Comprobante.
- `CD_Cierre_Caja.cs`: RS6/RS7 de Generar, RS4 de Detalle y los 11 parámetros de Rehacer (`ParametrosRetiro`).
- `TraductorErroresSql.cs`: datos de 51151, 51152, 51153 y 51156.

**CapaNegocio**
- `ReglasRetiro.cs` (nuevo, puro): `MontoValido` (> 0 y 2 decimales), `Disponible`, `SuperaDisponible`, `DestinoValido`, `TextoDestino`, `ValidarDatos` (devuelve el código y el campo), `MascaraDocumento`, `MontoEnLetras` (D-R12), `NivelAnulacion(dias)`, `DentroPlazoAnulacion(dias)`.
- `CN_Cierre_Caja_Retiro.cs` (nuevo): valida con `ReglasRetiro`, convierte la contraseña con `ReglasCierre.HashClave` sin recortar, nunca pasa `fecha` si viene vacía.
- `CN_Cierre_Caja.cs`: `Cierre_Caja_Rehacer` valida `solicitud.Retiro` con `ReglasRetiro` y rechaza las dos operaciones a la vez (51165).

**CapaPresentacionAdmin**
- `Controllers/Cierre_CajaController.cs`: 6 acciones nuevas (§6.2) y `Rehacer` con `retiroId`.
- `Controllers/Cierre_CajaVista.cs`: `Retiro`, `Comprobante`, `Disponible`, campos nuevos en `Cierre`, `Generacion`, `Impresion` e `Indicadores`.
- `Controllers/DashboardController.cs` (si proyecta los campos; si serializa la entidad, solo la entidad).
- Vistas (sin `@` dentro de bloques de código; deben pasar `Tests/Vistas/VistasRazorTests.cs`):
  - `Views/Cierre_Caja/Cierre_Caja.cshtml`: botón «Retiro de efectivo», contenedor de R-LISTA y el `<script>` de `Cierre_Caja_Retiro.js`. Los modales se construyen desde JS (desviación 1 aprobada en el #122).
  - `Views/Shared/_ConfiguracionRutas.cshtml`: 6 URL nuevas en `cierre_caja.api`.
  - `Views/Cierre_Caja/Cierre_Caja_Historial.cshtml` y `Views/Factura_Reporte/_Cierre_Caja_Historial.cshtml`: cabecera «Retiros» (comprobar cuál se usa; la otra solo si sigue cargándose).
  - Vista de la Conciliación (`Views/Factura_Reporte/…`): cabecera, indicador y nota.
- JS:
  - `Js/Cierre_Caja/Cierre_Caja_Retiro.js` (**nuevo**, UMD como los demás): R-FORM, R-LISTA, R-IMPRIMIR, R-ANULAR-CERRADO y el pendiente de la Torre.
  - `Cierre_Caja_Reglas.js`: `validarRetiro`, `superaDisponible`, `textoRetirosDelDia`, `esperadoNeto`, `DESTINOS`, acciones de error nuevas, etiquetas de impresión (D-R5), `nombreCampoCambio`.
  - `Cierre_Caja_Autorizacion.js`: D-R1 y D-R3 (§2.5).
  - `Cierre_Caja_Ticket.js`: sección de retiros y `armarComprobanteRetiro`.
  - `Cierre_Caja_Impresion.js`: etiqueta nueva de `DETALLE_ANTERIORES`.
  - `Cierre_Caja.js`: esperado neto, bloque «Retiros del día», modo Rehacer con retiro pendiente, aviso de D-R9.
  - `Cierre_Caja_Detalle.js`, `Cierre_Caja_Historial.js`, `Js/Factura_Reporte/Conciliacion_Pago.js`, `Js/Dashboard/Dashboard.js`.
  - `Js/Notas_Version.js` (solo Internos) y `Js/Tutor.js` (clave `NOVEDADES`).
- `README.md`: versión, registro de cambios y número de pruebas.

**CI**
- `.github/workflows/backend-iis-deploy.yml`: añadir `Tests/CierreCaja/RetiroEfectivoTests.cs` a la lista de `csc`. Los `.test.js` nuevos de `Tests/CierreCaja` ya entran por el patrón.

---

## 10. Plan de pruebas

### 10.1 Unitarias C# (`Tests/CierreCaja/RetiroEfectivoTests.cs`)
- **RU1** `ReglasRetiro.MontoValido`: vacío/0/−500/100.555 rechazados; 0.01 y 10,000.00 aceptados.
- **RU2** `SuperaDisponible`: igual permitido; +0.01 bloqueado; disponible 0.
- **RU3** `ValidarDatos`: cada código 51158-51164 con su campo; interno = entrega → 51160.
- **RU4** `MascaraDocumento`: «001-1234567-8» → «••••67-8»; documentos de 4 o menos caracteres → «••••».
- **RU5** `MontoEnLetras`: 0.01, 1.00, 21.50, 100.00, 1,000,000.00, 30,000.00 → «Treinta mil pesos con 00/100».
- **RU6** `NivelAnulacion`: 0 → supervisor; 1 y 31 → administrador; 32 → no permitido.
- **RU7** `CodigoDeNumero` de 51150 a 51167 y `REGLA` para 51168-51169; prueba existente de rango y código en verde.
- **RU8** `TraductorErroresSql`: 51151 → `disponible` decimal; 51152 → `guardadoPor`, `guardadoA`, `cierreId`; 51156 → `anuladoPor`, `anuladoA`; el `message` sin `||`.
- **RU9** `Cierre_CajaVista.Retiro`: nunca expone el documento completo; `Comprobante` sí.
- **RU10** Controlador: la solicitud ignora `ejecutorId`, `claveHash`; la contraseña no se recorta.

### 10.2 Estructurales (C# y JS sobre el texto de la migración y los volcados)
- **RS1** El `up` de la 032 no contiene `UPDATE … LEGADO`, `UPDATE … ESTADO` sobre `CIERRE_CAJA` fuera de SP ni `DELETE`.
- **RS2** Todo SP que inserta o anula retiros toma `sp_getapplock` con `'CIERRE_CAJA|'` antes de leer retiros, y la lectura usa `UPDLOCK, HOLDLOCK`.
- **RS3** En `_Registrar` y en Rehacer, la comprobación del tope sin candado aparece **antes** de `EXEC dbo.sp_Cierre_Caja_Autorizacion_Verificar`.
- **RS4** `fn_Cierre_Caja_Totales` conserva el filtro de la 030 (`ESTADO_FECHA`, `RECIBIDA`, `DELIVERY`) y el sello incluye `RET_FIRMA`.
- **RS5** Las líneas de `CIERRES_CAMBIADOS_24H` y `FALTANTES_AUTORIZADOS_24H` no cambian; existe `RETIROS_ANULADOS_24H` con `'RETIRO_ANULACION'`.
- **RS6** `down`: compuertas 51394/51395, orden (SP antes que la función; índice y CHECK antes que las columnas), restauración textual de los 10 `pre032`.
- **RS7** Ningún `.cshtml` tocado tiene `@` dentro de un bloque de código; `VistasRazorTests` en verde.
- **RS8** Ningún SP nuevo escribe el documento en `CIERRE_CAJA_AUDITORIA` ni en `LOG_EVENTOS`.
- **RS9** Pruebas existentes que comparan un volcado con la 031 (por ejemplo `fn_Cierre_Caja_Totales`, `sp_Dashboard_Administrativo`) pasan a compararlo con la **última** migración que define el objeto (032).

### 10.3 Node (`Tests/CierreCaja/cierre-caja-retiro.test.js` y ajustes)
- **RJ1** `validarRetiro`: textos exactos de la UX §4.2.3 y orden del foco.
- **RJ2** Bloqueo en vivo: monto > disponible deshabilita «Continuar» con la causa visible; igual lo permite; no se llama a `abrir` de la autorización.
- **RJ3** `CierreCajaAutorizacion.abrir`: `resumenSimple`, `alCancelar` (vuelve a R-FORM con los datos), `accionesError` para cada código y `AYUDA_SEGURIDAD` «cierres ni retiros».
- **RJ4** `textoRetirosDelDia` idéntico en pantalla, ticket, Historial y Conciliación (singular y plural).
- **RJ5** `armarModelo`: sección de retiros, ESPERADO EN CAJA, `DIFERENCIA FINAL` contra el esperado neto, detalle con destino/referencia/entrega/recibe, borrador frente a guardado, aviso de retiros mayores que el efectivo.
- **RJ6** `armarComprobanteRetiro`: original sin marca, COPIA, ANULADO sin COPIA, documento completo, monto en letras, firmas ENTREGA/RECIBE.
- **RJ7** Modo Rehacer con retiro pendiente (insignias «Pendiente» y «Se anulará», esperado recalculado, cuerpo de `Cierre_Caja_Rehacer` con `retiro`).
- **RJ8** Etiqueta nueva de `DETALLE_ANTERIORES` (ajustar `cierre-caja-estatico.test.js:53` y `cierre-caja-reglas.test.js:205`).
- **RJ9** Conciliación: columna, indicador sin filas «SIN CIERRE», impresión y Excel.
- **RJ10** Torre: aviso solo con `RETIROS_ANULADOS_24H > 0` y pendiente `SLS_CierreRetiroPendiente`.

### 10.4 Casos SQL (`032_retiro_parcial_efectivo_casos.sql`, LocalDB, up/down/up)

| Caso | Resultado esperado |
|---|---|
| RC1 | Registrar dentro del disponible (supervisor): N.º 1 `'V'`, `FECHA_DIA` = hoy RD, auditoría `RETIRO_REGISTRO` con ejecutor y autorizador |
| RC2 | Stiven se autoriza a sí mismo: 51130 e `INTENTO_FALLIDO`; Kelvin propio: OK con `AUTORIZACION_PROPIA=1` |
| RC3 | 4 fallos en un cierre + 1 en un retiro: bloqueo 15 min para cierres y retiros (contador compartido) |
| RC4 | Tope: 30,000 recibidos, retiro V de 20,000, intento de 15,000 con credenciales de administrador: 51151 «Disponible: RD$ 10,000.00», **0 filas nuevas en `CIERRE_CAJA_AUTORIZACION_INTENTOS`/`INTENTO_FALLIDO`**, `RETIRO_RECHAZO` |
| RC5 | Igual al disponible: OK y disponible 0.00. +0.01: 51151. Sin efectivo: 51151 con 0.00 |
| RC6 | 100.555 → 51150; 0 y negativo → 51150 |
| RC7 | `@FECHA` de ayer → 51154 y `RETIRO_RECHAZO 'FECHA'` |
| RC8 | Con cierre `'V'` hoy: 51152 con nombre y hora; `RECHAZO_CONCURRENCIA`; no cuenta como intento fallido |
| RC9 | Cierre «Anulado sin reemplazo» hoy: el retiro se registra |
| RC10 | Externo sin documento → 51162; interno = entrega → 51160; destino libre → 51163 |
| RC11 | Anular hoy: `'A'`, motivo de 9 caracteres → 51137, de nuevo → 51156 con nombre y hora; el disponible vuelve |
| RC12 | Anular un retiro de hace 2 días: supervisor → 51130; administrador → OK. 32 días → 51157 |
| RC13 | Anular con cierre `'V'` en la fecha → 51153 |
| RC14 | Guardar: esperado neto, `RETIROS_*`, `CIERRE_CAJA_RETIRO_GUARDADO`, `DIFERENCIA` 0.00 con 20,000 contados de 90,000 − 70,000; −500 → faltante autorizado |
| RC15 | Sello: Generar, registrar un retiro, Guardar con el sello viejo → 51133 |
| RC16 | Rehacer + REGISTRAR: retiro `'V'` con `CIERRE_REHECHO_ID`, cierre nuevo con `RETIROS_CANTIDAD=1`, el viejo conserva 0; autorización mala → ni retiro ni cierre; tope → 51151 y nada guardado |
| RC17 | Rehacer + ANULAR (día anterior, administrador): retiro `'A'` con `ANULACION_CIERRE_ID`, cierre nuevo sin restarlo |
| RC18 | Rehacer + REGISTRAR en un cierre de ayer → 51154; retiro de otra fecha → 51166; las dos operaciones → 51165 |
| RC19 | Triggers: DELETE de retiro → 51168; UPDATE de `MONTO` → 51168; A → V → 51168; UPDATE de `CIERRE_CAJA_RETIRO_GUARDADO` → 51168 |
| RC20 | Comprobante: primera llamada sin marca, segunda COPIA, anulado ANULADO; 3 filas `RETIRO_IMPRESION` |
| RC21 | Listar: documento solo enmascarado; `PUEDE_ANULAR_PLAZO` correcto |
| RC22 | Conciliación: `RETIROS_MONTO` y `ESTADO_CUADRE` neto; cierres anteriores sin cambios de estado |
| RC23 | Dashboard: `RETIROS_ANULADOS_24H` cuenta solo anulaciones de 24 h; registros no |
| RC24 | Historial: RS2 `RETIROS_MONTO` solo de VÁLIDOS; un cierre ANULADO muestra sus retiros guardados |
| RC25 | Migración: up sobre la 031 con legados (patrón real 78/36) no cambia `LEGADO`, estados ni importes; down inmediato deja la 031 exacta; down con retiros → 51395 |

### 10.5 Concurrencia (integración QA, dos conexiones reales, como `QA-HU3-concurrencia-anular`)
- **RQ1** Dos retiros de 6,000 con 10,000 disponibles: uno OK, el otro 51151 «Disponible: RD$ 4,000.00»; suma 6,000.
- **RQ2** Dos de 4,000: los dos OK con números consecutivos; disponible 2,000.
- **RQ3** Retiro con el candado de la fecha retenido por un Guardar: espera; tras el COMMIT del cierre, 51152.
- **RQ4** Dos anulaciones del mismo retiro: una OK, la otra 51156 con nombre y hora.
- **RQ5** Generar, retiro de otra conexión, Guardar → 51133.

### 10.6 Integración manual (qa-engineer)
- **RM1** Delivery, Cliente, Interno sin permiso, inactivo y sin sesión: 403 en las 6 acciones nuevas y `ACCESO_DENEGADO`.
- **RM2** Flujos HU-1, HU-7 y HU-8 con los perfiles de Stiven, Kelvin y un administrador.
- **RM3** Comprobante y ticket impresos en térmica de 80 mm (original, COPIA, ANULADO, monto en letras, ticket con 3 retiros y con detalle).
- **RM4** Teclado y lector de pantalla en R-FORM, autorización y R-LISTA (UX §8); móvil < 576 px.
- **RM5** Cambio de día con el formulario abierto (HU-9 esc. 2).
- **RM6** Torre: aviso y apertura en la fecha con la fila resaltada.

---

## 11. Despliegue y riesgos

### 11.1 Orden
1. **B0:** `git fetch --all`; confirmar que `032_` está libre en todas las ramas remotas (§0.2); rebasar o recrear `feat/130-retiro-parcial-efectivo` desde `origin/development` (v2.12.1 o posterior, tras `git pull --tags`).
2. PR a `development` con QA APROBADO y revisión sin bloqueantes. A `production` solo por PR desde `development`.
3. **Copia de seguridad completa** de la base (gobernanza nivel 3).
4. Desplegar **después de guardar el cierre del día**: el sello cambia de fórmula y un cierre generado y no guardado durante el despliegue recibiría 51133 («vuelva a generarlo»).
5. El CI aplica la 032 con `DbMigrator up` en staging y en producción (H14) y publica la app.
6. Humo: un retiro pequeño autorizado en staging, su comprobante, su anulación, la Torre, el Historial y la Conciliación de la fecha; `SELECT COUNT(*) FROM CIERRE_CAJA WHERE LEGADO = 1` igual que antes (78 filas en 36 fechas); los indicadores del Historial de junio a diciembre iguales a la foto previa.
7. Commit `feat(cierre): …` → el CI sube a la **2.13.0**. Novedades, README y pruebas de novedades sin fijar la versión.

### 11.2 Línea base de la métrica de uso (spec §6)
- [Seguro] Los cierres hasta la 2.11.9 no podían guardar faltante (H17): la «cantidad de cierres con faltante cuya observación menciona dinero sacado» solo se puede medir con cierres creados desde la 2.12.0 (`CREADO_EN IS NOT NULL AND LEGADO = 0`). qa-engineer la toma antes del despliegue con esa condición.

### 11.3 Reversión
- Antes de registrar retiros: `down` de la 032 y volver a la app anterior (sin pérdida).
- Con retiros registrados: la compuerta 51395 lo impide; decide el dueño tras exportar.

### 11.4 Riesgos y consecuencias

| # | Riesgo / consecuencia | Mitigación |
|---|---|---|
| R-R1 | [Probable] Una corrección posterior de una factura recibida puede bajar el efectivo del día por debajo de los retiros ya hechos | `retirosSuperanEfectivo` en Generar, en pantalla y en el ticket; consulta de la métrica §6. No se bloquea el cierre: el dinero ya salió |
| R-R2 | [Probable] El candado común serializa retiros y cierres de la misma fecha (espera de hasta 10 s) | Operaciones cortas; 51167 con «Intente de nuevo» |
| R-R3 | [Seguro] El sello cambia de fórmula al desplegar | Desplegar tras guardar el cierre del día (§11.1) |
| R-R4 | [Seguro] Cambian los contratos de Generar, Detalle, Historial, Conciliación y Rehacer (solo añaden campos) | Los campos nuevos son opcionales para el cliente antiguo; los 3 JS se cambian a la vez |
| R-R5 | [Probable] Pruebas existentes que comparan volcados con la 031 fallan al regenerar los volcados | RS9: compararlos con la última migración que define cada objeto |
| R-R6 | [Seguro] `sp_Cierre_Caja_Insertar` (compatibilidad, R9 del ADR 011) sigue existiendo y no descuenta retiros | No tiene llamadas (H15). Retirarlo en una migración aparte junto con sus pruebas (pendiente) |
| R-R7 | [Probable] El documento del externo queda en la base en claro | Solo lo lee el comprobante, detrás del permiso; enmascarado en listas; nunca en auditoría ni logs |
| R-R8 | [Seguro] La diferencia total puede compensar un faltante de efectivo con un sobrante de transferencias (comportamiento ya existente) | Se muestra la diferencia de efectivo informativa; issue aparte si el dueño lo pide |
| R-R9 | [Probable] La primera impresión desde la lista, si no se imprimió al registrar, sale como original | Es intencional: un solo original por retiro, todo lo demás COPIA, todo auditado |
| R-R10 | [Especulando] `feat/124-trazabilidad-dinero` podría traer una migración 032 | B0 lo comprueba; si ocurre, se renumera |
| Positivo | Tope garantizado en la base; un solo candado para retiros y cierres; auditoría y bloqueo compartidos; el cierre deja de mostrar como faltante el dinero retirado; los cierres antiguos no cambian | |
| Negativo | 2 tablas, 1 función, 8 SP nuevos y 9 SP modificados; Rehacer gana una rama de lógica; más estados en la pantalla | Pruebas RU, RS, RJ, RC y RQ |

---

## 12. Tareas

### backend-dev
- **B0** Rama y número de migración (§11.1 paso 1).
- **B1** `Tests/Referencias/*.pre032.sql` de los 10 objetos desde `development`.
- **B2** Migración 032 `up`: compuertas, `CIERRE_CAJA_RETIRO`, `CIERRE_CAJA_RETIRO_GUARDADO`, columnas `RETIROS_*`, auditoría (`RETIRO_ID`, CHECK de acciones), triggers, índices.
- **B3** `fn_Cierre_Caja_Retiros` y ALTER de `fn_Cierre_Caja_Totales` (sello con retiros).
- **B4** ALTER de `Auditoria_Registrar` y `Autorizacion_Verificar` (solo parámetros opcionales).
- **B5** SP internos `Insertar_Interno` y `Anular_Interno` (§5.1-5.2) y SP `Registrar`, `Anular`, `Disponible`, `Listar`, `Comprobante`, `Usuarios`.
- **B6** ALTER de `Guardar` (§7.1), `Rehacer` (§5.3), `Generar`, `Detalle`, `Listar_Por_Rango`, `Conciliacion_Pagos` y `Dashboard_Administrativo`.
- **B7** Migración 032 `down` (§3.7).
- **B8** CapaEntidad, CapaDatos (`CD_Cierre_Caja_Retiro`, `TraductorErroresSql`), CapaNegocio (`ReglasRetiro` con `MontoEnLetras`, `CN_Cierre_Caja_Retiro`, Rehacer).
- **B9** Controlador y `Cierre_CajaVista` (§6.2); el documento completo solo en el comprobante.
- **B10** Volcados UTF-16 con BOM.
- **B11** Pruebas RU1-RU10, RS1-RS9 (las de C#), RC1-RC25 y registro en el `csc` del CI. MSBuild Debug sin errores.

### frontend-dev
- **F1** `Cierre_Caja_Reglas.js`: reglas puras del retiro, `textoRetirosDelDia`, `DESTINOS`, acciones de error, etiqueta D-R5, `nombreCampoCambio`.
- **F2** `Cierre_Caja_Autorizacion.js`: D-R1 y D-R3 (§2.5), sin romper las variantes existentes.
- **F3** `Cierre_Caja_Retiro.js` (nuevo): R-FORM (UX §4.2), R-LISTA (§4.1), R-IMPRIMIR, R-ANULAR-CERRADO, D-R9, pendiente de la Torre; responsive y WCAG 2.1 AA (UX §8-9).
- **F4** `Cierre_Caja.js`: esperado neto, bloque «Retiros del día», modo Rehacer con retiro pendiente (UX §3.6).
- **F5** `Cierre_Caja_Ticket.js`: sección de retiros y `armarComprobanteRetiro`; `Cierre_Caja_Impresion.js`: etiqueta.
- **F6** Historial y Detalle (§7.3); Conciliación (§7.4); Torre (§7.5).
- **F7** Vistas `.cshtml` y `_ConfiguracionRutas.cshtml` (sin `@` en bloques de código).
- **F8** Pruebas RJ1-RJ10 y RS7; ajustar las 2 pruebas de la etiqueta.
- **F9** Consultar `npx modern-web-guidance@latest search` para validación de formularios y regiones vivas antes de maquetar.
- **F10** Novedades solo para Internos con «Dónde:» (UX §10), clave de `NOVEDADES` en `Tutor.js`, validador `validar-nota.mjs` con 0 infracciones, commit `feat(...)`.

### qa-engineer
- **Q1** Pruebas RU, RS, RJ, RC, RQ1-RQ5 y la lista RM1-RM6, más las métricas de la spec §6 (con la línea base de §11.2).
- **Q2** README (versión, registro de cambios, número de pruebas) y documentación de `ReglasRetiro`, `Cierre_Caja_Retiro.js`, `armarComprobanteRetiro` y los contratos.
- **Q3** `<proy>/QA/QA - Retiro parcial de efectivo.md`.
- **Q4** `npx modern-web-guidance@latest legacy-scan .` sobre los JS tocados.

---

## 13. Supuestos que el dueño debe confirmar

| ID    | Supuesto                                                                                                                                                                  | Dónde se aplica                         | Si no se confirma                                                    | Respuestas del dueño               |
| ----- | ------------------------------------------------------------------------------------------------------------------------------------------------------------------------- | --------------------------------------- | -------------------------------------------------------------------- | ---------------------------------- |
| D-R7  | El documento del receptor externo se ve enmascarado en pantalla (últimos 4) y completo en el comprobante impreso                                                          | R10, §8                                 | Completo también en pantalla (solo cambia `Cierre_CajaVista.Retiro`) | De acuerdo con la sugerencia       |
| D-R10 | Quien entrega no puede ser la misma persona que recibe                                                                                                                    | `CK_CIERRE_CAJA_RETIRO_PERSONAS`, 51160 | Se quita el CHECK y el código                                        | De acuerdo con el supuesto         |
| D-R11 | Una persona externa puede recibir con cualquier destino                                                                                                                   | §5.1 (sin regla de destino)             | Externo solo con «Depósito bancario» (código nuevo dentro del rango) | De acuerdo con el supuesto         |
| D-R12 | El comprobante lleva el monto en letras                                                                                                                                   | R12, §7.6                               | Se omite la línea                                                    | No es necesario ponerlo en letras. |
| D-R3  | La ayuda de seguridad dice «cierres ni retiros»                                                                                                                           | §2.5                                    | Se mantiene «cierres»                                                | De acuerdo con la sugerencia       |
| R11   | Solo la primera impresión es original; todas las demás salen COPIA (también la primera desde la lista si no se imprimió al registrar)                                     | §5.4                                    | La pantalla decide (original al registrar, COPIA desde la lista)     | De acuerdo con el supuesto         |
| R13   | La fecha la pone el servidor al confirmar: un formulario abierto a las 23:58 y confirmado a las 00:01 registra el retiro en el día nuevo, con el disponible del día nuevo | §4.4                                    | La pantalla envía su fecha y el cambio de día se rechaza con 51154   | De acuerdo con la sugerencia       |

Decisiones del arquitecto que no necesitan confirmación (no cambian ninguna regla del dueño): D-R1 (§2.5), D-R2 (§2.2), D-R4, D-R5 (§2.6), D-R6, D-R8, D-R9 (§2.7), el candado común, la numeración sin huecos y la auditoría en la tabla del #122.

---

## 14. Registro
- **12/12/2026:** el arquitecto deja el ADR en PROPUESTO. Leyó la spec aprobada, la UX con D-R1 a D-R12, el ADR 011 con su Anexo A, las dos notas de decisión y el código del árbol de trabajo de `development` en v2.12.1 (`8058a62`). Sin terminal: no pudo hacer `git fetch` ni inspeccionar las ramas remotas `feat/124-trazabilidad-dinero` y `feat/120-devolver-factura-empresa`, por lo que el número 032 queda [Probable] hasta B0. No modificó el repositorio ni `Inicio.md`.

> **12/12/2026:** la migración 032 la ocupa el issue #134 (aviso de la Torre «con faltante», que también modifica `sp_Dashboard_Administrativo`). El retiro parcial usará la **033** y debe partir del SP del dashboard de la 032.

- **12/12/2026:** APROBADO por el dueño con los siete supuestos. Desarrollo tras publicar la 2.12.2; saldrá como 2.13.0.
- **12/12/2026:** alineación documental con la implementación (hallazgo Importante 2 de [[GeboArt.Dev/Proyectos/Smart Logic Solutions/QA/Review - Retiro parcial de efectivo|Review - Retiro parcial de efectivo]]). Se añaden §15 «Desviaciones de la implementación» y el Anexo A con el contrato real, verificado contra `Cierre_CajaController.cs`, `Cierre_CajaVista.cs`, `Cierre_Caja_Retiro.cs` y `TraductorErroresSql.cs` del worktree `SLS-wt-130` (solo lectura). No cambia ninguna decisión aprobada ni el código.

---

## 15. Desviaciones de la implementación

Fuente: [[GeboArt.Dev/Proyectos/Smart Logic Solutions/Fixes/Dev - Retiro parcial de efectivo backend|Dev - Retiro parcial de efectivo backend]] (desviaciones declaradas por `backend-dev`) y Review, hallazgo Importante 2. Ninguna cambia una regla del dueño ni una decisión de §2.

| # | Desviación | Dónde se aparta del ADR | Motivo |
|---|---|---|---|
| 1 | **Migración 033** en lugar de 032 (`033_retiro_parcial_efectivo.up.sql`/`.down.sql`, casos `033_retiro_parcial_efectivo_casos.sql`, referencias `Tests/Referencias/*.pre033.sql`). La compuerta 51330 exige además la 032, y el `down` restaura los 10 objetos con el texto de la 031/032 | §3, §3.7, §9, §11, §12 (todas las menciones a «032» de este ADR se leen como «033») | [Seguro] La 032 la ocupa #134 (`032_cierre_caja_torre_faltante`), que también modifica `sp_Dashboard_Administrativo` |
| 2 | **Sin monto en letras**: no existen `ReglasRetiro.MontoEnLetras` ni el campo `montoEnLetras` del comprobante; se omite RU5 y una prueba comprueba que no existe | R12, §6.2 (`comprobante`), §7.6, §9, §10.1 RU5, RJ6, RM3 | [Seguro] Decisión del dueño en §13 D-R12: «No es necesario ponerlo en letras.» |
| 3 | **Parámetros de texto `NVARCHAR(4000)` y monto `DECIMAL(19,4)`** en los SP (en lugar de 100/50/500 y 18,2) | §5.3 (tabla de parámetros), §6.1 | [Seguro] El SP detecta el exceso o el tercer decimal y rechaza (51150, 51161, 51162, 51164) en vez de truncar en silencio. Las columnas de las tablas conservan los tipos de §3.2 |
| 4 | **SP interno extra `sp_Cierre_Caja_Retiro_Validar_Interno`**, con la validación de datos compartida por Registrar y Rehacer: **9 SP nuevos** en lugar de 8 | §3.6, §3.7 paso 4, §9, §11.4 (Negativo) | [Seguro] Una sola implementación de VALIDAR_DATOS (§5.1) para las dos rutas |
| 5 | **Permiso antes de buscar el retiro**: Registrar, Anular y Comprobante comprueban 51136 antes de 51155. **Candado por retiro en Comprobante**: `CIERRE_CAJA_RETIRO|IMPRESION|<id>` | §5.2 (orden `RETIRO` → `PUEDE_OPERAR`), §5.4 | [Seguro] No revela si un retiro existe a quien no tiene permiso; el candado garantiza un solo original aunque dos personas impriman a la vez (R11) |
| 6 | **Ajuste de las pruebas de volcados de la 030/031**: `CierreCajaAutorizacionTests.cs` y `CierreFechaRecepcionTests.cs` comparan los volcados con la 033 para los objetos que ella redefine | §10.2 RS9 (decía «032»), R-R5 | [Seguro] Mitigación prevista en R-R5, aplicada con el número real de migración |
| 7 | **Aclaraciones declaradas sin cambio de diseño**: `MOTIVO_ANULACION` usa la misma expresión de blancos Unicode que el CHECK del faltante de la 031; el tope también se comprueba dentro de la transacción de Rehacer, que inserta primero el cierre nuevo y después el retiro (para enlazar `CIERRE_REHECHO_ID`/`ANULACION_CIERRE_ID`) | §3.2 (`CK_CIERRE_CAJA_RETIRO_ANULADO`), §5.3 (nota de implementación) | [Seguro] Coinciden con lo ya previsto; se registran para trazabilidad |
| 8 | **Nombres de campos del contrato de endpoints** distintos de §6.2 (Retiro, Listado, CierreDeHoy, Disponible y Comprobante en `Cierre_CajaVista.cs`) | §6.2 completo | [Seguro] Backend y pantalla usan los mismos nombres; el contrato vigente es el **Anexo A**, que sustituye a §6.2 como referencia |

Hallazgo Importante 1 de la Review (`retirosSuperanEfectivo`, §4.3, §6.2, §7.6, R-R1): **corregido el 12/12/2026**. `Cierre_CajaVista.Generacion` devuelve `totales.retirosSuperanEfectivo = EFECTIVO_ESPERADO < 0`; la pantalla y el ticket muestran el aviso. No es una desviación.

---

## Anexo A - Contrato implementado (12/12/2026)

**Sustituye a §6.2 como referencia.** Verificado leyendo `CapaPresentacionAdmin/Controllers/Cierre_CajaController.cs`, `CapaPresentacionAdmin/Controllers/Cierre_CajaVista.cs`, `CapaEntidad/Cierre_Caja_Retiro.cs` y `CapaDatos/TraductorErroresSql.cs` en el worktree de `feat/130-retiro-parcial-efectivo`.

### A.1 Convenciones
- [Seguro] Todas las acciones nuevas son `POST` en `Cierre_Caja/` y pasan por `OnActionExecuting` (Interno con «Cierre de caja» o administrador). Sin permiso: **HTTP 403 sin cuerpo** (`AccesoDenegado()`) y `ACCESO_DENEGADO` auditado.
- [Seguro] Éxito: `{ success: true, data }`. Error de negocio: HTTP 200 `{ success: false, codigo, message, ...datos }` (`BaseController.ErrorJson`). Error técnico: mensaje genérico, sin detalle.
- [Seguro] JSON en camelCase. Fechas `dd/mm/yyyy`; fecha y hora `dd/mm/yyyy HH:mm` (sin segundos). Montos como número.
- [Seguro] El ejecutor sale de la sesión (`IdentificarRetiro`): el servidor sobrescribe `EjecutorId` y `EjecutorRealId` y anula `autorizacion.claveHash`. El hash lo calcula solo el servidor.
- [Seguro] El enlace de parámetros de MVC no distingue mayúsculas: el cliente envía camelCase y se lee en `Cierre_Caja_Retiro_Solicitud` (`Monto`, `EntregaId`, `Recibe{Tipo, UsuarioId, Nombre, Documento}`, `Destino`, `Referencia`, `Motivo`, `Fecha`, `RetiroId`, `Operacion`, `Autorizacion`).

### A.2 Objetos comunes

```json
{
  "disponible": {
    "hoy": "dd/mm/yyyy", "recibido": "number", "retirosCantidad": "integer",
    "retirosMonto": "number", "disponible": "number", "calculadoEn": "dd/mm/yyyy HH:mm"
  },
  "cierreHoy": "{ cierreId: integer, usuario: string, hora: string } | null",
  "retiro": {
    "retiroId": "integer", "fechaDia": "dd/mm/yyyy", "fechaHora": "dd/mm/yyyy HH:mm", "monto": "number",
    "destino": "CAJA_FUERTE|DEPOSITO|OFICINA", "destinoTexto": "string", "referencia": "string|null", "motivo": "string|null",
    "entrega": "string", "recibeTipo": "I|E", "recibe": "string",
    "recibeDocumento": "string|null (enmascarado: •••• + 4 últimos; nunca completo)",
    "registradoPor": "string", "autorizo": "string", "autorizacionPropia": "boolean", "estado": "V|A",
    "anuladoEn": "dd/mm/yyyy HH:mm|null", "anuladoPor": "string|null", "anulacionAutorizo": "string|null", "motivoAnulacion": "string|null",
    "puedeAnularPlazo": "boolean (dentro de 0-31 días; el estado se evalúa aparte con 'estado')",
    "cierreRehechoId": "integer|null", "anulacionCierreId": "integer|null"
  },
  "retiroGuardado": {
    "cierreId": "integer|null", "retiroId": "integer", "fechaHora": "dd/mm/yyyy HH:mm", "monto": "number",
    "destino": "string|null", "destinoTexto": "string|null", "referencia": "string|null",
    "entrega": "string|null", "recibeTipo": "I|E|null", "recibe": "string|null"
  },
  "capacidades": {
    "operar": "boolean", "autorizaPropioFaltante": "boolean", "autorizaPropioFechaPasada": "boolean",
    "verAuditoria": "boolean", "verSeguridad": "boolean"
  }
}
```

### A.3 Endpoints nuevos

| Acción | Parámetros | `data` de éxito | Errores (`codigo`) |
|---|---|---|---|
| `POST Cierre_Caja/Cierre_Caja_Retiro_Formulario` | Ninguno | `{ hoy, disponible: disponible, cierreHoy: cierreHoy, usuarios: [{ id, nombre }], actual: { id, nombre }, destinos: [{ codigo, texto }], capacidades }` | `SIN_PERMISO` (51136); 403 |
| `POST Cierre_Caja/Cierre_Caja_Retiro_Disponible` | Ninguno | `{ disponible: disponible, cierreHoy: cierreHoy }` | `SIN_PERMISO` (51136); 403 |
| `POST Cierre_Caja/Cierre_Caja_Retiro_Listar` | `fecha?` (`dd/mm/yyyy`; vacío = hoy RD) | `{ fecha, hoy, retiros: [retiro], retirosCantidad, retirosMonto, disponible: number\|null (solo si la fecha es hoy), cierre: { cierreId, usuario, hora }\|null, anulacion: { dentroPlazo: boolean, nivel: "SUPERVISOR"\|"ADMIN"\|"NINGUNO", autorizaPropia: boolean } }` | Fecha inválida (51110); 403 |
| `POST Cierre_Caja/Cierre_Caja_Retiro_Registrar` | `{ monto, entregaId, recibe: { tipo: "I"\|"E", usuarioId?, nombre?, documento? }, destino, referencia?, motivo?, fecha?, autorizacion: { propia, usuario?, clave } }` (esquema `RetiroSolicitud` de §6.2, vigente) | `{ retiroId, monto, fechaHora, disponible }` (`disponible` = lo que queda tras el retiro) | `RETIRO_MONTO_INVALIDO`, `RETIRO_SUPERA_DISPONIBLE` (`disponible`), `RETIRO_CIERRE_GUARDADO` (`guardadoPor`, `guardadoA`, `cierreId`), `RETIRO_FECHA_NO_HOY`, `RETIRO_ENTREGA_INVALIDA`, `RETIRO_RECIBE_INVALIDO`, `RETIRO_MISMA_PERSONA`, `RETIRO_EXTERNO_NOMBRE`, `RETIRO_EXTERNO_DOCUMENTO`, `RETIRO_DESTINO_INVALIDO`, `RETIRO_TEXTO_LARGO`, `RETIRO_OCUPADO`, `REQUIERE_AUTORIZACION`, `AUTORIZACION_NO_VALIDA`, `AUTORIZACION_BLOQUEADA`, `SIN_PERMISO`; 403 |
| `POST Cierre_Caja/Cierre_Caja_Retiro_Anular` | `{ retiroId, motivo (10 a 500), autorizacion }` | `{ retiroId, fecha, disponible: number\|null }` | `RETIRO_NO_ENCONTRADO`, `RETIRO_YA_ANULADO` (`anuladoPor`, `anuladoA`), `RETIRO_FUERA_PLAZO`, `RETIRO_REHACER_CIERRE` (`cierreId`), `MOTIVO_CORTO`, `RETIRO_OCUPADO`, `REQUIERE_AUTORIZACION`, `AUTORIZACION_NO_VALIDA`, `AUTORIZACION_BLOQUEADA`, `SIN_PERMISO`; 403 |
| `POST Cierre_Caja/Cierre_Caja_Retiro_Comprobante` | `retiroId` (entero) | Objeto plano: todos los campos de `retiro` salvo `puedeAnularPlazo`, con `recibeDocumento` **completo**, más `marca: null\|"COPIA"\|"ANULADO"`, `impresoPor`, `impresoEn` (`dd/mm/yyyy HH:mm`). Sin `montoEnLetras` (desviación 2) | `SIN_PERMISO` (51136, antes de buscar), `RETIRO_NO_ENCONTRADO`; 403 |

- [Seguro] `marca` la decide el servidor y cada llamada audita `RETIRO_IMPRESION` antes de responder; el cliente no debe cachear el comprobante ni imprimir sin llamar.
- [Seguro] El monto que supera el disponible se rechaza antes de llamar al verificador: no cuenta como intento fallido.

### A.4 Endpoints existentes ampliados

| Acción | Cambio real en `data` |
|---|---|
| `POST Cierre_Caja/Cierre_Caja_Generar` | `totales` añade `retirosCantidad`, `retirosMonto`, `efectivoEsperado`, `totalEsperado` (`totalRecolectado` sigue bruto). Listas **en la raíz**: `retiros: [retiroGuardado]` (VÁLIDOS de la fecha) y `retirosGuardados: [retiroGuardado]` (los del cierre vigente). Cada `cierre` (`vigente`, `validos[]`) añade `retirosCantidad`, `retirosMonto`. `totales.retirosSuperanEfectivo` (`EFECTIVO_ESPERADO < 0`; corregido tras la Review, ver §15) |
| `POST Cierre_Caja/Cierre_Caja_Detalle` (`cierreId`, `modo?`) | Añade `retiros: [retiroGuardado]`. [Probable] `destino`, `destinoTexto`, `referencia`, `entrega`, `recibeTipo` y `recibe` solo llegan con valor en `DETALLE_ANTERIORES` (lo declara `backend-dev`; la vista siempre proyecta las claves) |
| `GET Cierre_Caja/Cierre_Caja_Historial` (`desde`, `hasta`, `estado = "V"`) | `filas[].retirosCantidad`, `filas[].retirosMonto`, `indicadores.retirosMonto` |
| `POST Cierre_Caja/Cierre_Caja_Rehacer` | Solicitud: `retiro?` = `{ operacion: "REGISTRAR", ...campos de Registrar sin autorizacion }` o `{ operacion: "ANULAR", retiroId }`; usa la autorización y el motivo del cierre. Respuesta: `{ cierreId, reemplazaA, anuladosJunto, retiroId: integer\|null }`. Errores añadidos: `RETIRO_OPERACION_INVALIDA`, `RETIRO_FECHA_DISTINTA` y los de Registrar/Anular |
| `Factura_Reporte` Conciliación | Filas con `RETIROS_CANTIDAD`, `RETIROS_MONTO`; `ESTADO_CUADRE` neto (sin cambio respecto a §6.2) |
| Torre (`Dashboard`, conjunto ATENCIÓN) | `RETIROS_ANULADOS_24H`, `RETIRO_ANULADO_ULTIMO_ID`, `RETIRO_ANULADO_ULTIMO_FECHA` (`dd/mm/yyyy`) (sin cambio respecto a §6.2) |

### A.5 Equivalencia de nombres (§6.2 → implementado)

| Objeto | Diseño §6.2 | Implementado |
|---|---|---|
| Formulario / Disponible | `cierreHoy.{guardadoPor, guardadoA}` | `cierreHoy.{usuario, hora}` |
| Disponible | campos planos en `data` | `data.disponible.{hoy, recibido, retirosCantidad, retirosMonto, disponible, calculadoEn}` + `data.cierreHoy` |
| Listar | `esHoy` (boolean) | `hoy` (fecha de hoy `dd/mm/yyyy`; se compara con `fecha`) |
| Listar | `totalValido.{cantidad, monto}` | `retirosCantidad`, `retirosMonto` |
| Listar | `cierreValido.{cierreId, guardadoPor, guardadoA}` | `cierre.{cierreId, usuario, hora}` |
| Listar | — | `anulacion.{dentroPlazo, nivel, autorizaPropia}` (añadido) |
| `retiro` | `hora` (`HH:mm`) | `fechaHora` (`dd/mm/yyyy HH:mm`) |
| `retiro` | `recibeExterno` (boolean) | `recibeTipo` (`"I"`/`"E"`) |
| `retiro` | `documentoMascara` | `recibeDocumento` (enmascarado) |
| `retiro` | `ejecutor` | `registradoPor` |
| `retiro` | `puedeAnular` (VÁLIDO y en plazo) | `puedeAnularPlazo` (solo plazo; el estado se lee de `estado`) |
| Comprobante | `{ retiro: {...}, documento, montoEnLetras, marca, impresoPor, impresoEn (HH:mm:ss) }` | Objeto plano con `recibeDocumento` completo, `marca`, `impresoPor`, `impresoEn` (`HH:mm`); sin `montoEnLetras` |
| Generar | `retiros[].{hora, externo}`, `vigente.retirosGuardados` | `retiros[].{fechaHora, recibeTipo}` (+ `cierreId`, `destinoTexto`), `retirosGuardados` en la raíz |
| Detalle | `retiros[].hora` | `retiros[].fechaHora` (forma `retiroGuardado`) |

- [Seguro] Los datos extra de los errores coinciden con §6.3: 51152 → `guardadoPor`, `guardadoA`, `cierreId`; 51156 → `anuladoPor`, `anuladoA`; 51151 → `disponible`; 51153 → `cierreId`. Solo cambian los nombres en las respuestas de éxito.

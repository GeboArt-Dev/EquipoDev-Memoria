---
tipo: adr
proyecto: Smart Logic Solutions
feature: cierre-de-caja-diseno-stitch
estado: PROPUESTO
fecha: 2026-12-13
issue: pendiente (continúa el #136)
relacionados: ["#122", "#124", "#130", "#136"]
tags: [smart-logic-solutions, adr]
---

# ADR 017 - Cierre de caja diseño Stitch

Proyecto: [[Proyectos/Smart Logic Solutions/Inicio]] · Spec: [[Spec - Cierre de caja diseño Stitch]] (APROBADA 13/12/2026) · UX: [[UX - Cierre de caja diseño Stitch]] (manda en la maquetación) · Base: [[ADR 015 - Rediseño Cierre de caja]], [[Dev - Entrega 2 Cierre frontend]], [[Fix - Resumen y aviso de novedades del cierre]], [[Fix - Publicar JS de Cierre de caja]].

> **Estado: PROPUESTO 13/12/2026.**
>
> **En una línea.** Solo cambian la vista `Cierre_Caja.cshtml` (incluido su bloque `<style>`), cinco JS del cierre y las pruebas. **Sin backend, sin migración y sin cambios de contrato.** La pantalla pasa a tres pasos en pestañas de Bootstrap, con un resumen fijo que lleva las notas y el botón final. Ese botón encadena el «Confirmar conteo» actual con una ventana «Validación del cierre». La ventana se cierra **antes** de cualquier SweetAlert o de la autorización, así que nunca hay dos modales abiertos a la vez. Los ids `ccSecN` se conservan.

## Registro
- 13/12/2026 rev. 1: PROPUESTO, con las decisiones del dueño del 13/12/2026 (§9).

---

## 0. Paso 0 y verificación del código

### 0.1 Memoria
- [Seguro] `Aprendizajes/Hipotesis-Validadas.md` solo contiene **HV-FE-001**: usar primitivas nativas antes que JS de terceros. Se aplica en §3: no se añade ninguna dependencia y se usan CSS Grid y `tabular-nums` nativos. Se usan además las pestañas y el modal de Bootstrap que ya están cargados; en §4 se justifica por qué no se usa `<dialog>`. Ningún patrón invalidado coincide.
- [Seguro] Decisiones compartidas aplicables: SemVer global (README y versión en cada entrega), español, sin atribución a Claude en git y uso de subagentes. Del proyecto: no se editan migraciones aplicadas (aquí no hay migración); todo archivo nuevo servido por el sitio debe registrarse en el `.csproj` ([[Fix - Publicar JS de Cierre de caja]]); aquí **no se crean archivos servidos**.
- [Seguro] El pre-flight se hizo leyendo los archivos directamente. El arquitecto no ejecutó `npx modern-web-guidance` porque este rol no tiene terminal; queda asignado a `frontend-dev` (F0) y a `qa-engineer` (Q3).

### 0.2 Hechos verificados (rutas relativas al repositorio)

| # | Hecho | Evidencia |
|---|---|---|
| H1 | [Seguro] La vista tiene 6 `section.cc-sec` (`#ccSec1`…`#ccSec6`) con insignia `#ccSecNEstado`, `#ccSecNTitulo` y `#ccSecNBloqueo`. El resumen fijo es `aside.col-xl-4.d-none.d-xl-block`. El resumen mediano va dentro de `#ccSecciones26` | `CapaPresentacionAdmin/Views/Cierre_Caja/Cierre_Caja.cshtml:95-335` |
| H2 | [Seguro] El CSS de la pantalla está en el bloque `<style>` de la propia vista (con `@@media` escapado para Razor). No hay hoja `.css` propia del cierre | `Cierre_Caja.cshtml:19-42` |
| H3 | [Seguro] `Conteo_Confirmar` valida, muestra el SweetAlert (incluido «¿No hay efectivo?») y llama a `Enviar_Conteo` → POST `Cierre_Caja_Conteo_Confirmar`. Si sale bien, `Despues_De_Conteo` aplica la generación y enfoca `#ccSec5Titulo`. Tras una corrección enfoca `#ccConteoTitulo`, **que no existe en la vista** (foco perdido hoy) | `Js/Cierre_Caja/Cierre_Caja.js:773-844` |
| H4 | [Seguro] `Cierre_Caja_Guardar` valida (fecha, vista, ciego, desactualizado, conteo cambiado, sin facturas y observación) y abre la autorización con `boton = #btnGuardarCierre`, o hace el POST directo. Sus avisos usan `Global.notificar_*`, que son **SweetAlert** | `Cierre_Caja.js:1239-1291`; `Js/Global.js:65-67` |
| H5 | [Seguro] El modal de autorización es un modal de Bootstrap (`backdrop: "static"`, `keyboard: true`) y devuelve el foco a `cfg.disparador` al cerrarse | `Js/Cierre_Caja/Cierre_Caja_Autorizacion.js:316-379` |
| H6 | [Seguro] `textoValido` mide `String(t).replace(BLANCOS_EXTREMOS, "").length` (10-500). Es la misma lista de blancos que `ReglasCierre.EsBlanco` (C#) y `fn_Cierre_Caja_Largo_Texto` (SQL). `contadorMotivo` mide **sin** recortar | `Js/Cierre_Caja/Cierre_Caja_Reglas.js:56-80` |
| H7 | [Seguro] `estadosSecciones(ctx)` devuelve `s1`…`s6` con las claves PENDIENTE / EN_CURSO / HECHO / BLOQUEADO | `Cierre_Caja_Reglas.js:791-813` |
| H8 | [Seguro] `Retiros_Actuales()` devuelve `{0, 0}` a ciegas. La lista de retiros ya trae `retirosCantidad` y `retirosMonto` (válidos) y el módulo los expone con `datosLista()` | `Cierre_Caja.js:236-239`; `Js/Cierre_Caja/Cierre_Caja_Retiro.js:121,130,272-279,782` |
| H9 | [Seguro] El contador pinta tablas (`filaHtml`/`tablaHtml`/`htmlTabla`) y su clic usa `closest("tr")`. `htmlTabla` solo se usa en el módulo y en sus pruebas | `Js/Cierre_Caja/Cierre_Caja_Contador.js:77-100,142-152`; `Tests/CierreCaja/cierre-caja-contador.test.js:70-85` |
| H10 | [Seguro] «Limpiar conteo» **no pide confirmación** hoy | `Cierre_Caja.js:748-751` |
| H11 | [Seguro] `Html_Resumen` se pinta en todos los `.cc-resumen-cuerpo` (aside, mediano, `#ccComparativaCuerpo` y hoja móvil). Una prueba cuenta 4 | `Cierre_Caja.js:1074-1104`; `Tests/CierreCaja/cierre-caja-rediseno.test.js:134` |
| H12 | [Seguro] El doble de jQuery de las pruebas guarda el estado **por el texto literal del selector** (`clave`): cambiar un selector rompe las pruebas que lo citan | `Tests/CierreCaja/entorno.js:22-27` |
| H13 | [Seguro] `#ccSecciones26` se muestra y oculta en 4 puntos de `Cierre_Caja.js` junto con `#ccBarraMovil`, y las pruebas lo citan con ese selector literal | `Cierre_Caja.js:87,315,379,420,686`; `cierre-caja-pantalla.test.js:36,228`; `cierre-caja-conteo-ciego.test.js:147` |
| H14 | [Seguro] Novedades vigentes: `Notas_Version.js` 2.18.1 (tuteo, «Dónde:»); `Tutor.js` `NOVEDADES.Interno = '2026-12-v2181'` | `Js/Notas_Version.js:17-39`; `Js/Tutor.js:8` |
| H15 | [Seguro] La entrega 2 del #136 (rama `feat/136-entrega2-transferencias`, prevista como 2.19.0, QA RECHAZADO) también toca `Cierre_Caja.js`, `Notas_Version.js`, `Tutor.js` y README | [[Dev - Entrega 2 Cierre frontend]], [[QA - Rediseño Cierre de caja entrega 2]] |
| H16 | [Seguro] El valor revelado de `#valAnteriores_Cierre_Caja` es «N · RD$ X» (cantidad y cobrado); a ciegas es solo N | `Cierre_Caja.js:560-566,690` |

### 0.3 Contradicciones de la spec resueltas aquí (sin bloqueo)
- [Seguro] HU-S4 dice «Limpiar con la confirmación actual», pero hoy no hay confirmación (H10). Se conserva el comportamiento actual, sin confirmación, porque añadirla sería una función nueva (RS-1).
- [Seguro] HU-S5 pedía una 4.ª tarjeta y HU-S6 la insignia «Arqueo ciego». Ambas quedan sustituidas por las decisiones del dueño del 13/12/2026 (§9).

---

## 1. Contexto

### 1.1 Historias cubiertas

| HU | Prioridad | Dónde |
|---|---|---|
| HU-S1 Encabezado en una fila | Must | §2.2, F2 |
| HU-S2 Aviso con el aspecto de Stitch | Must | §2.9, F6 |
| HU-S3 Tres pasos con un panel a la vez | Must | §2.3, §2.4, F2, F5 |
| HU-S4 Contador en tarjetas | Must | §2.6, F3 |
| HU-S5 Desglose de operaciones (3 tarjetas) | Must | §2.7, F2 |
| HU-S6 Resumen con retiros, total declarado y notas | Must | §2.8, F4, F5 |
| HU-S7 Botón único con ventana de validación | Must (se cumple la condición: no cambia ninguna regla) | §2.5, F7 |
| HU-S8 Sin pérdida en otros anchos | Must | §2.2, F9 |
| HU-S9 Accesibilidad | Should | §3, F9 |
| HU-S10 Novedades | Must | §7.3, Q2 |

### 1.2 Diagnóstico
[Seguro] La pantalla ya tiene todos los datos y acciones (spec §0). El problema es de recorrido: hay seis tarjetas en vertical, el botón final queda lejos y la comparativa está en el paso 5. [Seguro] El encadenado de HU-S7 es posible **sin tocar reglas**. Las dos llamadas actuales (`Enviar_Conteo` y `Cierre_Caja_Guardar`) no cambian: solo cambia desde dónde se disparan y qué recibe el foco después.

---

## 2. Decisión

### 2.1 Resumen

| # | Decisión | Por qué |
|---|---|---|
| D1 | **Solo frontend.** Archivos: `Cierre_Caja.cshtml` (marcado + `<style>`), `Cierre_Caja.js`, `Cierre_Caja_Reglas.js`, `Cierre_Caja_Contador.js`, `Cierre_Caja_Retiro.js` (un gancho), `Notas_Version.js`, `Tutor.js`, `README.md` y pruebas. **Sin archivos nuevos servidos**, por eso no cambia el `.csproj` | RS-1, RS-2; H2 |
| D2 | **Se conservan los ids `ccSec1`…`ccSec6`** como contenedores del contenido movido, con `class="cc-sec"`, `data-estado` y `aria-disabled` que sigue pintando `Pintar_Secciones`. Las insignias de los pasos **reutilizan** `#ccSec2Estado`, `#ccSec3Estado` y `#ccSec5Estado`. Se retiran del DOM `#ccSec1Estado`, `#ccSec4Estado` y `#ccSec6Estado` (§2.4) | Menos cambios en las pruebas (H12) y ningún gancho perdido |
| D3 | `#ccSecciones26` pasa a ser **la propia `div.row.g-3`** (las dos columnas). Así sus 4 llamadas y sus pruebas no cambian, y sin facturas o con error se ocultan pasos, paneles, resumen y bloque de acción, como pide UX §9 | H13 |
| D4 | Tres pasos con el componente **Tab de Bootstrap 5.3** (ya cargado), **sin `fade`**. Los tres paneles quedan en el DOM. Ningún paso se deshabilita | UX §5; HU-S3 |
| D5 | **Encadenado sin apilar modales**: `#btnConfirmarConteo` («Confirmar y guardar cierre») ejecuta el `Conteo_Confirmar` actual. Solo si el servidor responde con éxito, `Despues_De_Conteo` abre `#ccValidacionModal` en lugar de enfocar `#ccSec5Titulo`. Desde la ventana, «Guardar…» **cierra la ventana y, en `hidden.bs.modal`, llama a `Cierre_Caja_Guardar()` sin cambios** | H3-H5; HU-S7 |
| D6 | **Notas: campo espejo** `#ccValObs` en la ventana. La única fuente de verdad sigue siendo `#txtObservaciones_Cierre_Caja` (la lee `leerCampos`). La sincronización va en los dos sentidos con el evento `input` | UX §8.1 (recomendado) |
| D7 | **Contador «n / 500»** = `R.largoObservacion(t)`, una función nueva que extrae la medida que ya usa `textoValido`. `textoValido` pasa a usarla, con el mismo resultado | H6; UX §6.4 |
| D8 | Desglose de operaciones con **solo 3 tarjetas** (Total órdenes, Órdenes del día, Días anteriores). **No existe `#ccOpCuarta`**. Sin cobro, mensajeros, recepciones y por confirmar van en «Ver desglose» | Decisión del dueño |
| D9 | **Retiros del día** en el resumen y en el subtítulo del paso 3. A ciegas salen de la lista ya cargada (`datosLista().retirosCantidad/retirosMonto` de la misma fecha); tras revelar, de `Retiros_Actuales()`. Para repintar cuando llega la lista se añade el gancho `alCargarLista` del anfitrión en `Cierre_Caja_Retiro.js` | H8; HU-S6 «cantidad y monto de la lista actual» |
| D10 | La comparativa de la ventana (`#ccComparativaCuerpo`) **deja de llevar la clase `.cc-resumen-cuerpo`**: se pinta aparte con `Html_Resumen(m, { enVentana: true })` (sin el enlace «Retiros del día» al paso 3). Quedan 3 `.cc-resumen-cuerpo` | H11; evita un enlace a un panel tapado por el modal |
| D11 | Textos del dueño: botón tras revelar «**Revisar y guardar cierre**»; insignia del resumen «**Conteo pendiente**» (a ciegas, **provisional, por confirmar con el dueño**), «**Desglose confirmado**» (revelado), «**Cierre guardado**» y «**Rehaciendo**» | §9 |
| D12 | «Total contado» → «**Total declarado**» solo en el resumen a ciegas. En la tabla revelada la fila sigue con su etiqueta actual: «Total declarado» quedaría mal en la columna «Sistema» | HU-S6; claridad |
| D13 | El bloque de acción (notas, mensajes del conteo y botones) existe **una sola vez** en el DOM, dentro del `aside` (`col-12 col-xl-4`). Por debajo de 1200 px baja después del panel sin mover nada con JS. La tarjeta del resumen dentro del `aside` sigue siendo `d-none d-xl-block` | UX §4; Fix 2.17.2 |
| D14 | Sin cambios de comportamiento fuera del recorrido. Única excepción: tras registrar una corrección, el foco va a `#btnGuardarCierre` en vez de al id inexistente `#ccConteoTitulo` (H3) | Corrección del foco perdido, sin regla nueva |

### 2.2 Estructura de la página (orden del DOM = orden visual)

```
#VISTA_CIERRE_CAJA
├─ Encabezado: h1 + subtítulo de la spec | fecha · Actualizar · Retiro (btn-success) · Imprimir · «Más» (< 576)
├─ #ccEstado · #ccDesactualizado · #ccAviso (con etiqueta) · #ccRehacerFranja (+ etiqueta «Rehaciendo»)
├─ Zona de estado: #ccCarga · #ccErrorCarga · #ccSinFacturas        ← salen de ①
└─ div.row.g-3#ccSecciones26.d-none                                 ← D3
   ├─ div.col-12.col-xl-8
   │  ├─ tarjeta de resumen mediano (d-none d-sm-block d-xl-none) + insignia de modo
   │  ├─ ul#ccPasos[role=tablist]  → #ccPaso1 · #ccPaso2 · #ccPaso3 (insignias #ccSec2Estado/#ccSec3Estado/#ccSec5Estado)
   │  └─ div.tab-content
   │     ├─ #ccPanel1  → section#ccSec2 «Conteo físico de efectivo» + section#ccSec1 «Desglose de operaciones del cierre»
   │     ├─ #ccPanel2  → section#ccSec3 «Transferencias» (contenido actual íntegro)
   │     └─ #ccPanel3  → section#ccSec5 «Retiros y mensajeros» (#ccResultadoCiego, #ccRetCard, #ccTraza, lectura .cc-dinero, guía a «Retiro de efectivo»)
   └─ aside.col-12.col-xl-4 [aria-label="Resumen y cierre"]
      └─ .cc-resumen-sticky
         ├─ tarjeta «Resumen del cierre» (d-none d-xl-block) + insignia .cc-insignia-modo + .cc-resumen-cuerpo
         └─ #ccAccion (bloque de acción, siempre visible con datos)
            ├─ div#ccSec6.cc-sec: #ccGuardadoFranja · #ccSec6Bloqueo «Las notas se escriben después de confirmar el conteo.» · #ccObsBloque (etiqueta + #ccObsContador + textarea rows=3 + #ccObsAyuda + #ccObsError)
            └─ div#ccSec4.cc-sec: #ccSec4Bloqueo · #ccConteoIntro · #ccConteoAyuda · #ccConteoError · [#btnConfirmarConteo | #btnGuardarCierre] · #btnCorregirConteo · #btnCancelarCorreccion · #btnVerValidacion
#ccBarraMovil + #ccResumenMovil (sin cambios; + insignia en la cabecera de la hoja)
#ccValidacionModal (estático, dentro de #VISTA_CIERRE_CAJA, como el offcanvas actual)
```

- [Seguro] `#ccSec6Bloqueo` reutiliza la regla CSS existente `.cc-sec[aria-disabled="true"] .cc-sec-bloqueo { display:block }`. `s6` está BLOQUEADO mientras no se confirma el conteo, así que la línea guía de las notas aparece sin JS nuevo. `#ccObsBloque` sigue oculto a ciegas por `Modo_Ciego_UI`.
- Encabezado: `flex-xl-nowrap` en la fila; `#btnRetiroEfectivo` pasa de `btn-outline-success` a `btn-success`. Subtítulo: «Cuadre el efectivo físico, valide las transferencias bancarias, registre retiros y guarde el cierre del día.»
- Fijo del resumen solo con espacio: `@@media (min-width:1200px) and (min-height:800px) { .cc-resumen-sticky { position:sticky; top:1rem } }` (Razor exige `@@`). Si la ventana es más baja, la columna no queda fija y no se recorta nada (UX §12). [Probable] 800 px es suficiente para el resumen más el bloque de acción; QA lo ajusta en el navegador.
- CSS que se retira: los bordes `border-left` por `data-estado` de `.cc-sec` (el estado lo muestran ahora los pasos). Se conservan las reglas de `.cc-sec-bloqueo`.

### 2.3 Pasos (HU-S3)
- `ul#ccPasos.nav[role=tablist][aria-label="Pasos del cierre"]` en CSS Grid de 3 columnas. `li[role=presentation] > button.nav-link#ccPasoN[role=tab][data-bs-toggle=tab][data-bs-target="#ccPanelN"][aria-controls="ccPanelN"][aria-describedby="ccPasoNSub ccSecXEstado"]`. Contenido: número en círculo, título, `span#ccPasoNSub` e insignia.
- Correspondencia de estados (H7, RS-4): paso 1 = `s2`, paso 2 = `s3`, paso 3 = `s5`. Insignias en `#ccSec2Estado`, `#ccSec3Estado` y `#ccSec5Estado` con `ESTADOS_SECCION` (texto + icono).
- Subtítulos con `R.modeloPasos(ctx)` (§5.2): «N órdenes · Conteo físico» · «N transferencias · RD$ X» / «Sin transferencias · RD$ 0.00» / «No se pudo cargar» · «N retiros del día» / «—». **Ningún monto a ciegas salvo transferencias** (ya visibles desde el ADR 015) y retiros (escritos por personas, ya visibles en la lista).
- Por debajo de 576 px el subtítulo se oculta solo a la vista (regla CSS equivalente a `visually-hidden` dentro de `@@media (max-width:575.98px)`) y sigue en el nombre accesible.
- Cambio de paso por programa con `G.Mostrar_Paso(n)` = `bootstrap.Tab.getOrCreateInstance('#ccPasoN').show()`, solo si existe `window.bootstrap`, para no romper el doble de pruebas. Se llama en estos eventos (UX §5.3):

| Evento existente | Paso | Foco (sin cambios salvo indicación) |
|---|---|---|
| `Cierre_Caja_Generar` por fecha nueva o carga inicial (no con `conservarEstado`) | 1 | Se queda en la fecha |
| `Leer_Conteo_Validado` falla por cantidad | 1 (antes de `c.enfocar()`) | Campo con error |
| `Iniciar_Correccion` | 1 | Primer campo (`c.enfocar()`) |
| `Leer_Conteo_Validado` falla por transferencias | 2 | `#ccTransfError` |
| `Iniciar_Rehacer` con retiro o cobro pendiente | 3 | `#ccRehacerTitulo` (como hoy) |
| Clic en «Retiros del día» del resumen (`[data-cc-paso="3"]`) | 3 | `#ccRetListaTitulo` |

### 2.4 Ids conservados, movidos y retirados

| Id | Destino |
|---|---|
| `ccSec1`…`ccSec6`, `ccSec2Bloqueo`…`ccSec6Bloqueo` | **Se conservan** (D2). `ccSec1Titulo`, `ccSec2Titulo`, `ccSec3Titulo` y `ccSec5Titulo` se conservan como `h2/h3` de su tarjeta con texto nuevo; desaparecen `ccSec4Titulo` y `ccSec6Titulo` |
| `ccSec2Estado`, `ccSec3Estado`, `ccSec5Estado` | Insignias de los pasos 1, 2 y 3 |
| `ccSec1Estado`, `ccSec4Estado`, `ccSec6Estado` | **Se retiran**. `Pintar_Secciones` sigue poniendo `data-estado`/`aria-disabled` en los 6 contenedores, pero solo pinta insignias de `[2, 3, 5]` |
| `btnVerDesglose` (contador) | Se conserva el id; el texto pasa a «Ver conteo» / «Ocultar conteo» (nombre distinto del «Ver desglose» de operaciones, WCAG 2.4.6) |
| `ccComparativa`, `ccComparativaCuerpo`, `ccLeySistema/Caja/Dif`, `ccConteoInfo` | Se mueven a `#ccValidacionModal` |
| Todos los demás ids actuales | Se mueven sin cambiar de id |
| Nuevos | `ccPasos`, `ccPaso1..3`, `ccPaso1Sub..3Sub`, `ccPanel1..3`, `ccAccion`, `ccObsContador`, `ccOpDesglose`, `btnVerDesgloseOp`, `ccOpAnteriores`, `btnVerValidacion`, `ccValidacionModal`, `ccValTitulo`, `ccValSub`, `ccValResultado`, `ccValObsBloque`, `ccValObs`, `ccValObsContador`, `ccValObsAyuda`, `ccValObsError`, `btnValCorregir`, `ccValCorregirAyuda`, `btnValGuardar` |

### 2.5 Botón principal y encadenado (HU-S7)

| Estado (derivado, sin cambios) | Visible en el hueco | Texto | Acción |
|---|---|---|---|
| A ciegas | `#btnConfirmarConteo` | «Confirmar y guardar cierre» («Confirmando…» al enviar) | `Conteo_Confirmar()` **sin cambios** (incluye el SweetAlert y sus botones «Confirmar conteo» / «Seguir contando») |
| Revelado (`nuevo`) | `#btnGuardarCierre` | «Revisar y guardar cierre» | `G.Abrir_Validacion(this)` |
| Rehacer | `#btnGuardarCierre` | «Guardar cambios» | `G.Abrir_Validacion(this)` |
| Guardado (`vista`) | ninguno; secundario `#btnVerValidacion` | «Ver validación» | `G.Abrir_Validacion(this, { soloLectura: true })` |

- El atributo `disabled` de `#btnGuardarCierre` lo sigue calculando `Actualizar_Boton_Guardar` con la misma condición. La función escribe ahora **dos** textos: el del resumen (tabla de arriba) y el de `#btnValGuardar` («Guardar e imprimir», «Guardar con autorización» o «Guardar cambios», la lógica actual), y copia el `disabled` a `#btnValGuardar`.
- Se quita el `onclick="Cierre_Caja_Guardar()"` en línea de `#btnGuardarCierre`. El clic se enlaza en `Enlazar_Conteo` (`click.ccconteo`).
- `Despues_De_Conteo(tipo, data)`: tras `Aplicar_Generacion` y `Mostrar_Estado`, si `tipo === "confirmar"` **y** `G.modo === "nuevo"` **y** `!G.datos.ciego`, abre la ventana con `G.Abrir_Validacion(#btnGuardarCierre)`. Esto incluye `yaConfirmado`. Si la generación llega en `vista` (otra persona guardó entretanto), no se abre la ventana y vale el aviso actual. En la corrección, el foco va a `#btnGuardarCierre` (D14). **Si falla, nada cambia**: `Error_Conteo` y `#ccConteoError` actuales, sin ventana.

```mermaid
sequenceDiagram
    actor C as Cajero
    participant B as Botón del resumen
    participant G as GestionCierre_Caja
    participant S as SweetAlert
    participant API as Cierre_Caja (servidor, sin cambios)
    participant V as #ccValidacionModal
    participant A as Modal de autorización
    C->>B: «Confirmar y guardar cierre» (#btnConfirmarConteo)
    B->>G: Conteo_Confirmar() — sin cambios
    G->>S: ¿Confirmar el conteo? / ¿No hay efectivo?
    S-->>G: «Confirmar conteo»
    G->>API: POST Cierre_Caja_Conteo_Confirmar {fecha, denominaciones, efectivo}
    alt success
        API-->>G: {yaConfirmado, generacion}
        G->>G: Aplicar_Generacion → revelado
        G->>V: Abrir_Validacion(#btnGuardarCierre) · foco #ccValTitulo
    else error
        API-->>G: {success:false, codigo, message}
        G->>B: #ccConteoError (no se abre la ventana)
    end
    C->>V: «Guardar e imprimir» / «Guardar con autorización» / «Guardar cambios»
    V->>G: Observacion_Valida() (misma regla)
    alt observación no válida
        G-->>V: #ccValObsError + foco #ccValObs (la ventana sigue abierta)
    else válida
        V->>V: hide()
        V-->>G: hidden.bs.modal → Cierre_Caja_Guardar() — sin cambios
        opt requiere autorización (hoy igual)
            G->>A: Abrir_Autorizacion_Guardar/_Rehacer (disparador #btnGuardarCierre)
        end
        G->>API: POST Cierre_Caja_Guardar / _Rehacer (cuerpo idéntico)
    end
```

### 2.6 Ventana «Validación del cierre»
- Marcado estático: `div.modal#ccValidacionModal[tabindex=-1][role=dialog][aria-modal=true][aria-labelledby=ccValTitulo][aria-describedby=ccValResultado][data-bs-backdrop=static]`, `modal-dialog modal-lg modal-dialog-centered modal-dialog-scrollable modal-fullscreen-sm-down`, **sin `fade`** cuando `prefers-reduced-motion` (regla CSS existente ampliada).
- Contenido: `h2#ccValTitulo[tabindex=-1]` «Validación del cierre»; `#ccValSub` = `Config_Base().subtitulo`; «Resultado» = chip del total de `R.modeloResumen` (Cuadrado / Faltante / Sobrante, con texto y signo; se usan los textos actuales de `chipDiferencia`); `#ccComparativa` con `#ccComparativaCuerpo` (D10) y leyendas; `#ccConteoInfo`; bloque de notas espejo `#ccValObsBloque`; `#ccValCorregirAyuda` (= `M.CORREGIR_AVISO`).
- Pie: `#btnValCorregir` (solo `nuevo` con conteo y sin cierre; oculto en `rehacer` y `vista`) · «Cerrar» (`data-bs-dismiss`) · `#btnValGuardar` (`btn-success`, oculto en `vista`).
- `G.Abrir_Validacion(disparador, op)`: repinta (resumen, chip, espejo, textos y `disabled`), guarda `G.valDisparador` y `G.valPendiente = null`, y muestra con `bootstrap.Modal.getOrCreateInstance(el, { backdrop: "static", keyboard: true })`. En `shown.bs.modal` enfoca `#ccValTitulo`. En `hidden.bs.modal` ejecuta `G.valPendiente` si existe; si no, devuelve el foco al disparador si sigue en el documento. Es el mismo patrón que `accionPendiente` en `Cierre_Caja_Detalle.js:212-221`.
- `#btnValGuardar` → si `!G.Observacion_Valida().ok`, marca el error en la ventana y no cierra. Si es válida, `G.valPendiente = Cierre_Caja_Guardar` y `hide()`.
- `#btnValCorregir` → `G.valPendiente = function () { G.Mostrar_Paso(1); G.Conteo_Corregir(); }` y `hide()`. `Conteo_Corregir` (sin cambios) llama a `Iniciar_Correccion`, que habilita y enfoca el contador.
- **Regla de no apilado**: ningún SweetAlert ni modal de Bootstrap se abre con `#ccValidacionModal` visible. Todo lo que puede abrir uno (`Cierre_Caja_Guardar`, autorización, impresión en `Despues_De_Guardar`, `Error_Operacion`) se ejecuta en `hidden.bs.modal`. [Seguro] Es necesario: el `focustrap` de Bootstrap 5.3 retiene el foco dentro del modal abierto, y el proyecto ya sufrió ese fallo ([[Fix - Pausa bot motivo bloqueado]]).

### 2.7 Notas: espejo y contador (D6, D7)
- `R.largoObservacion(t)` = `t == null ? 0 : String(t).replace(BLANCOS_EXTREMOS, "").length`. `textoValido(t)` pasa a ser `n = largoObservacion(t); n >= 10 && n <= 500` (mismo resultado, H6). `contadorMotivo` no se toca (es de otro campo).
- `#ccObsContador` y `#ccValObsContador`: `"n / 500"` con `small`, `tabular-nums`, enlazados con `aria-describedby` y **sin** `aria-live`. Se actualizan en el `input` de cualquiera de los dos campos y al pintar.
- [Seguro] La medida del contador coincide con la de la regla en el navegador. [Probable] También con la del servidor (`fn_Cierre_Caja_Largo_Texto` y `ReglasCierre.EsBlanco` usan la misma lista de blancos y cuentan unidades UTF-16). El contador nunca pasa de 500, porque recortar no alarga el texto y `maxlength=500` limita el texto completo.
- Espejo: al abrir, `#ccValObs.value = #txtObservaciones_Cierre_Caja.value`. En `input` de `#ccValObs` se copia al campo del resumen y se llama a `Calcular_Diferencia_Cierre_Caja()`, la misma función que hoy llama su `oninput`. En `input` del resumen (si la ventana está abierta) se copia al espejo. `#ccValObsBloque` se muestra solo si `modo` es `nuevo` o `rehacer`. `#ccValObsAyuda` toma el texto y la visibilidad de `#ccObsAyuda` en el mismo punto de `Calcular_Diferencia_Cierre_Caja` (con una sentencia aparte, sin cambiar el selector existente, H12).
- `G.Observacion_Valida()` se extrae de `Cierre_Caja_Guardar` y devuelve lo mismo que hoy calcula esa función: `R.validarObservacionFaltante(f.obs, f.total, Esperado_Actual(), modo === "nuevo" && primerConteoConDiferencia(conteo))`. `Cierre_Caja_Guardar` la usa sin cambiar el orden de las validaciones ni los mensajes. Marca `is-invalid` y `aria-invalid` y escribe el mensaje en los dos campos (`#ccObsError` y `#ccValObsError`).

### 2.8 Contador en tarjetas (HU-S4)
- `Cierre_Caja_Contador.js`: `filaHtml`/`tablaHtml`/`htmlTabla` se sustituyen por `tarjetaHtml`/`htmlTarjetas(cant, opciones)` (export `htmlTarjetas`; se retira `htmlTabla`). Tarjeta `div[data-cc-den]` con denominación «RD$ 2,000», tipo «Billete»/«Moneda» y el mismo grupo − / campo / + (mismos `id="ccCantN"`, `aria-label`, `inputmode`, `maxlength="5"`, `cc-t44 cc-w44`). El subtotal `[data-cc-sub]` va debajo y lleva `fw-bold text-body-emphasis` si la cantidad es mayor que 0.
- El clic pasa de `closest("tr")` a `closest("[data-cc-den]")`. La lógica pura, la API de la instancia, Enter (orden `TODAS`), las validaciones y `bloquear` **no cambian**. Cuadrícula: `grid-template-columns: repeat(auto-fill, minmax(10.5rem, 1fr))`. Por debajo de 576 px, cada tarjeta pasa a una fila horizontal (CSS).
- La caja del total va arriba: etiqueta «Total efectivo contado», ayuda «Suma automática del desglose por denominación» y `#txtEfectivoFisico_Cierre_Caja` sin cambios. «Limpiar»: texto visible «Limpiar» y `aria-label="Limpiar conteo"`, con el comportamiento actual (sin confirmación, §0.3).

### 2.9 Desglose de operaciones, resumen, insignias y avisos
- **`#ccSec1`** «Desglose de operaciones del cierre»: 3 mini tarjetas con `#valCantFacturas_Cierre_Caja` + `#ccNotaCant`, `#valDelDia_Cierre_Caja` y `div#ccOpAnteriores` > `#valAnteriores_Cierre_Caja`. Rejilla `repeat(auto-fit, minmax(8.5rem, 1fr))`. Revelado, «Días anteriores» muestra «N · RD$ X» (H16); el CSS permite el salto de línea. `#ccOpAnteriores` alterna `bg-info-subtle text-info-emphasis` si la cantidad es mayor que 0; se hace en los puntos que ya pintan ese valor (`Pintar_Ciego`, `Pintar_Datos`), con la cantidad ya disponible.
- `button#btnVerDesgloseOp` «Ver desglose» (`aria-label="Ver desglose de operaciones"`, `aria-controls="ccOpDesglose"`) abre `div.collapse#ccOpDesglose`, que contiene `dl#ccDatos` con las filas restantes (`#valOrdenesPagadasC`, `#valMensajerosC`, `#valRecepcionesC`, `#ccFilaPorConfirmarEt`/`#valPorConfirmarC` con su lógica actual de ocultar) y `#ccAnteriores` completo.
- **Resumen**: `R.modeloResumen(valores)` acepta `valores.retiros` (`{cantidad, monto}` o `null`) y lo devuelve en `m.retiros`. `Html_Resumen(m, op)` añade la fila «Retiros del día · N · RD$ X» como `button.btn.btn-link.p-0.cc-t44[data-cc-paso="3"]`, o texto plano si `op.enVentana`. A ciegas «Total contado» → «Total declarado» (D12).
- **Insignia de modo**: `R.insigniaModo(ctx)` (§5.2) pintada en `.cc-insignia-modo` (aside, tarjeta mediana y cabecera de la hoja móvil) desde `Pintar_Resumen`.
- **Avisos**: `Html_Avisos` conserva textos, clases de alerta y botones. Añade icono a la izquierda y una `span.badge.rounded-pill.bg-body.text-body-emphasis.border` con la etiqueta del caso (UX §3.4: `R.insigniaEstado`, `R.insigniaDuplicado`, «Día anterior», «Anulado sin reemplazo», «Fuera de plazo»). `#ccRehacerFranja` lleva la etiqueta fija «Rehaciendo». Por debajo de 576 px la etiqueta baja (`flex-wrap`).
- Panel 3: texto fijo «Para registrar una salida de caja use «Retiro de efectivo», arriba.» (en < 576 px añade «en el menú «Más»» con `d-sm-none`). No hay botón de registrar.

---

## 3. Decisión de stack visual y UI

- **Librería de componentes**: la existente, **Bootstrap 5.3.8** (`nav`/`tab`, `card`, `badge`, `collapse`, `modal`, `offcanvas`), con **jQuery**, **SweetAlert** (el actual de confirmar conteo) y **Font Awesome**. No se evalúa otra librería: el proyecto tiene sistema propio, el dueño decidió conservar colores y tipografía y la spec prohíbe funciones nuevas. **No se usa la paleta ni las fuentes de Stitch** (decisión del dueño, §9).
- **Primitivas nativas Baseline (HV-FE-001)**: CSS Grid para pasos, tarjetas del contador y de operaciones; `font-variant-numeric: tabular-nums`; `position: sticky` dentro de `@@media`; `prefers-reduced-motion`. No hace falta JS para la disposición.
- **Iconografía**: Font Awesome ya cargado (`fa-scale-balanced`, `fa-eye-slash`, `fa-clipboard-check`, `fa-circle-check`, `fa-rotate`, `fa-circle`, `fa-pen`, `fa-lock`, `fa-coins`, `fa-building-columns`, `fa-money-bill-transfer`), siempre con `aria-hidden="true"` y texto visible.
- **Gráficos**: ninguno. La pantalla es operativa y la comparativa es una tabla de 3 filas.
- **Layout**: dentro del layout de SLS (sin shell nuevo). ≥ 1200 px: `col-xl-8` (pasos y panel) + `col-xl-4` (resumen y acción, fijo si cabe). 576-1199: resumen mediano encima de los pasos y bloque de acción después del panel. < 576: barra inferior y hoja sin cambios. Modo claro u oscuro: el del layout.
- **Dependencias autorizadas**: **ninguna nueva**. `frontend-dev` no instala paquetes.
- **Accesibilidad (WCAG 2.1 AA)**: pestañas con `aria-selected` y teclado de Bootstrap (← → Inicio Fin; [Probable] Inicio y Fin desde Bootstrap 5.3, F0 lo verifica); foco visible de 3 px ampliado a `#ccPasos .nav-link`, `#ccValidacionModal` y las tarjetas; la ventana retiene el foco y lo devuelve; estados siempre con texto; objetivos de 44 × 44; contraste con `text-body-secondary` y `*-emphasis` sobre `*-subtle` (nunca `text-muted` sobre `bg-body-tertiary`); reflow a 320 px.

---

## 4. Alternativas descartadas

| Alternativa | Motivo |
|---|---|
| A. `<dialog>` nativo para la ventana de validación | [Seguro] `showModal()` pone el diálogo en la *top layer*, por encima de cualquier `z-index`. Los SweetAlert del flujo (`Global.notificar_*`, H4) y el modal de autorización de Bootstrap quedarían **debajo** del diálogo. Además rompería la coherencia con los otros 6 modales del cierre. Bootstrap ya está cargado (HV-FE-001 no aplica: no es una dependencia nueva) |
| B. Abrir la autorización encima de la ventana de validación (modales apilados) | Bootstrap 5 no admite modales apilados y su `focustrap` bloquea la escritura en el segundo ([Seguro] ya ocurrió en [[Fix - Pausa bot motivo bloqueado]]). Se cierra antes (D5) |
| C. Notas en solo lectura en la ventana + «Escribir la observación» que la cierra | Funciona, pero obliga a cerrar la ventana justo donde se ve el faltante y a volver a abrirla. El espejo mantiene una sola fuente de verdad (`#txtObservaciones_Cierre_Caja`) y no cambia la regla |
| D. Mover físicamente el `textarea` dentro de la ventana mientras está abierta | Mover nodos con manejadores y `aria-describedby` es frágil; si el cierre de la ventana falla, el campo queda en el modal |
| E. Renombrar los contenedores a `ccPanelN` y retirar `ccSecN` | Rompe más de 15 afirmaciones de pruebas que citan selectores literales (H12) sin ganar nada para el usuario |
| F. Llamar a `Cierre_Caja_Guardar` desde la ventana abierta y cerrarla después | Sus avisos son SweetAlert y la autorización es otro modal: habría apilado. Además, una validación fallida dejaría la ventana abierta con el foco fuera |
| G. Hoja de estilos nueva `CSS/Cierre_Caja.css` | Habría que registrarla en el `.csproj` (riesgo ya sufrido en [[Fix - Publicar JS de Cierre de caja]]) y el patrón del proyecto es el `<style>` de la vista |
| H. Endpoint o campo nuevo para «Retiros del día» a ciegas | Viola RS-2. La lista de retiros ya trae `retirosCantidad` y `retirosMonto` (H8) |
| I. 4.ª tarjeta «Sin cobro» (`#ccOpCuarta`) | El dueño eligió 3 tarjetas (§9) |

---

## 5. Contratos

### 5.1 Servidor: sin cambios (RS-2)
[Seguro] No se crea, modifica ni elimina ningún endpoint, SP, tabla, migración, permiso ni texto de error del servidor. La pantalla sigue consumiendo exactamente estos contratos, ya documentados en [[ADR 011 - Modificar cierre de caja con autorizacion]], [[ADR 012 - Retiro parcial de efectivo]] y [[ADR 015 - Rediseño Cierre de caja]] §5:

| Endpoint (POST, JSON) | Request (sin cambios) | Response OK | Errores (sin cambios) |
|---|---|---|---|
| `Cierre_Caja/Cierre_Caja_Generar` | `{ fecha }` | `{ success:true, data:<generación ciega/revelada/guardada> }` | HTTP 200 `{ success:false, codigo, message }`; 403 sin permiso |
| `Cierre_Caja/Cierre_Caja_Conteo_Confirmar` | `{ fecha, denominaciones:[{valor,cantidad}], efectivo }` | `{ success:true, data:{ yaConfirmado, generacion } }` | 200 `success:false` (`DESGLOSE_*`, `REGLA`…); 403 |
| `Cierre_Caja/Cierre_Caja_Conteo_Corregir` | ídem | `{ success:true, data:{ cambioId, generacion } }` | ídem |
| `Cierre_Caja/Cierre_Caja_Guardar` | `{ fecha, fisicoEfectivo, fisicoTransferencia, observaciones, motivo, selloTotales, autorizacion? }` | `{ success:true, data:{ cierreId } }` | 200 `success:false`; 403 |
| `Cierre_Caja/Cierre_Caja_Rehacer` | `Cuerpo_Guardar` + `cierreId` + `denominaciones?` + operación | `{ success:true, data:{ cierreId } }` | ídem |
| `Cierre_Caja/Cierre_Caja_Retiro_Listar` | `{ fecha }` | `{ success:true, data:{ fecha, hoy, retiros[], retirosCantidad, retirosMonto, disponible?, disponibleOculto? } }` | ídem |

**Contrato de equivalencia (HU-S7):** para un mismo estado de pantalla, el cuerpo que envía `Cierre_Caja_Guardar`/`_Rehacer` y la configuración que recibe `CierreCajaAutorizacion.abrir` son **idénticos** con el flujo nuevo y con el actual. Lo garantiza que `Cuerpo_Guardar`, `Abrir_Autorizacion_*` y `Cierre_Caja_Guardar` no cambian; solo se extrae `Observacion_Valida`. Se prueba en Q1 (T-EQ).

### 5.2 Contratos de los módulos JS (puros, en `Cierre_Caja_Reglas.js`)

```json
{
  "$schema": "http://json-schema.org/draft-07/schema#",
  "definitions": {
    "largoObservacion": { "description": "R.largoObservacion(t: string|null) → entero ≥ 0; misma medida que textoValido", "type": "integer", "minimum": 0 },
    "insigniaModo": {
      "description": "R.insigniaModo({ hayDatos, sinFacturas, ciego, modo: 'nuevo'|'vista'|'rehacer'|'vacio', guardado }) → null | objeto",
      "oneOf": [ { "type": "null" }, {
        "type": "object", "required": ["clave", "texto", "clase", "icono"],
        "properties": {
          "clave": { "enum": ["CIEGO", "REVELADO", "GUARDADO", "REHACER"] },
          "texto": { "enum": ["Conteo pendiente", "Desglose confirmado", "Cierre guardado", "Rehaciendo"] },
          "clase": { "type": "string" }, "icono": { "type": "string" } } } ]
    },
    "modeloPasos": {
      "description": "R.modeloPasos({ estados: salida de estadosSecciones, facturas: int|null, transferencias: {cantidad,total,error}|null, retiros: {cantidad}|null })",
      "type": "array", "minItems": 3, "maxItems": 3,
      "items": { "type": "object", "required": ["numero", "titulo", "subtitulo", "estado"],
        "properties": {
          "numero": { "enum": [1, 2, 3] },
          "titulo": { "enum": ["Arqueo de efectivo", "Transferencias", "Retiros y mensajeros"] },
          "subtitulo": { "type": "string", "description": "Nunca contiene montos de efectivo esperado ni diferencias" },
          "estado": { "enum": ["PENDIENTE", "EN_CURSO", "HECHO", "BLOQUEADO"], "description": "paso1=s2, paso2=s3, paso3=s5" } } }
    },
    "retirosResumen": {
      "description": "R.retirosResumen({ ciego, fecha, actuales:{cantidad,monto}|null, lista:{fecha,retirosCantidad,retirosMonto}|null }) → a ciegas usa lista solo si lista.fecha === fecha; revelado usa actuales",
      "oneOf": [ { "type": "null" }, { "type": "object", "required": ["cantidad", "monto"],
        "properties": { "cantidad": { "type": "integer", "minimum": 0 }, "monto": { "type": "number", "minimum": 0 } } } ]
    }
  }
}
```

Tabla de `insigniaModo` (clases de UX §6.3): `ciego` → «Conteo pendiente» (`bg-secondary-subtle text-secondary-emphasis`, `fa-eye-slash`) · `nuevo` revelado → «Desglose confirmado» (`bg-primary-subtle text-primary-emphasis`, `fa-clipboard-check`) · `vista` con cierre VÁLIDO → «Cierre guardado» (`bg-success-subtle text-success-emphasis`, `fa-circle-check`) · `rehacer` → «Rehaciendo» (`bg-warning-subtle text-warning-emphasis`, `fa-rotate`) · sin datos o sin facturas → `null`. Los textos viven en una constante `TEXTOS_MODO` para que el texto provisional «Conteo pendiente» se cambie en un solo sitio.

Gancho nuevo del anfitrión de retiros (`Cierre_Caja_Retiro.js`): `host.alCargarLista(datos|null)`, llamado tras `pintarLista()` en el éxito de `cargarLista` y con `null` en `errorLista`. Es opcional: si no existe, no hace nada. `Cierre_Caja.js` lo implementa con `G.Pintar_Resumen(); G.Pintar_Pasos();`.

### 5.3 Datos
Sin esquema ni migración. **Gobernanza nivel 3**: no aplica, porque no hay gasto, mutación destructiva ni cambio de datos.

---

## 6. Seguridad

- **Conteo a ciegas (regla central)**: [Seguro] no cambia qué viaja ni qué se oculta (`Modo_Ciego_UI`, `.cc-dinero`, `#ccObsBloque`, disponible de retiros). Elementos nuevos que se ven a ciegas: subtítulos de los pasos (facturas, transferencias y retiros, todos ya visibles hoy), la fila «Retiros del día» (montos escritos por personas, ya visibles en la lista) y la insignia (solo texto del modo). La ventana **no se abre a ciegas** (D5). La prueba de «nada deducible a ciegas» se amplía a estos elementos (T-CIEGO).
- **Autorización**: el modal de usuario y contraseña, el bloqueo de 5 intentos en 15 minutos, los permisos «Cierre de caja» / «Autorizar cierres» y la auditoría no cambian. `disparador` sigue siendo `#btnGuardarCierre`.
- **Validación de entradas**: las mismas en el cliente y en el servidor. El espejo no envía nada: `leerCampos` lee siempre `#txtObservaciones_Cierre_Caja`. Ambos campos tienen `maxlength="500"`.
- **XSS**: todo texto dinámico nuevo (subtítulos, etiquetas de aviso, insignia, retiros) se escapa con `esc()` o se asigna con `.text()`, igual que el código actual. No se usa `innerHTML` con datos sin escapar.
- **Secretos**: ninguno. Antiforgery: `postJson` actual, sin cambios.

---

## 7. Plan de implementación

### 7.1 Tareas (una rama desde `development`, PR a `development`)

`backend-dev`: **sin tareas**. No hay cambios en C#, SQL ni contratos; solo revisa que el PR no toque `CapaNegocio`, `CapaDatos`, `CapaEntidad`, controladores ni `mssql_database`.

| # | Tarea | Archivos | Responsable | Depende de |
|---|---|---|---|---|
| F0 | `git pull --tags`; comprobar el estado de la entrega 2 (R1). `npx modern-web-guidance@latest search "tabs keyboard"` y `search "modal dialog focus"`; dejar el resultado en la nota Dev | — | frontend-dev | — |
| F1 | Funciones puras nuevas y ajustadas: `largoObservacion` (y `textoValido` sobre ella), `insigniaModo` + `TEXTOS_MODO`, `modeloPasos`, `retirosResumen`; `modeloResumen` acepta `valores.retiros`. Exportarlas | `CapaPresentacionAdmin/Js/Cierre_Caja/Cierre_Caja_Reglas.js` | frontend-dev | F0 |
| F2 | Reescritura del marcado según §2.2-§2.4 y §2.9: encabezado, zona de estado, `#ccSecciones26` como fila, pasos, paneles, desglose de operaciones con 3 tarjetas (sin `#ccOpCuarta`), `aside` `col-12 col-xl-4` con resumen + `#ccAccion`, `#ccValidacionModal`, insignias `.cc-insignia-modo`, quitar el `onclick` en línea de `#btnGuardarCierre`, textarea `rows="3"` | `CapaPresentacionAdmin/Views/Cierre_Caja/Cierre_Caja.cshtml` | frontend-dev | F1 |
| F3 | Contador en tarjetas: `htmlTarjetas`/`tarjetaHtml`, `closest("[data-cc-den]")`, retirar `htmlTabla` | `CapaPresentacionAdmin/Js/Cierre_Caja/Cierre_Caja_Contador.js` | frontend-dev | F2 |
| F4 | CSS en el `<style>` de la vista: rejillas (pasos, contador, operaciones), tarjeta horizontal < 576, subtítulo de paso oculto < 576, `sticky` con `@@media` (min-width y min-height), foco de 3 px ampliado, `prefers-reduced-motion` ampliado a `#ccPasos` y `#ccValidacionModal`, quitar los bordes por `data-estado`, `tabular-nums` | `Cierre_Caja.cshtml` | frontend-dev | F2 |
| F5 | Orquestación: `Pintar_Pasos` (desde `Pintar_Secciones`, insignias solo [2,3,5]), `Mostrar_Paso(n)` y sus llamadas (§2.3), insignia en `Pintar_Resumen`, `Html_Resumen(m, op)` con «Retiros del día» y «Total declarado», `#ccComparativaCuerpo` pintado aparte (D10), clic `[data-cc-paso]`, texto «Ver conteo/Ocultar conteo», clases de `#ccOpAnteriores`, etiquetas de `Html_Avisos`, `Anfitrion().alCargarLista` | `CapaPresentacionAdmin/Js/Cierre_Caja/Cierre_Caja.js` | frontend-dev | F1, F2 |
| F6 | Gancho `host.alCargarLista` (éxito y error de la lista) | `CapaPresentacionAdmin/Js/Cierre_Caja/Cierre_Caja_Retiro.js` | frontend-dev | F5 |
| F7 | Encadenado y ventana (§2.5-§2.7): textos de `Actualizar_Conteo_UI` y `Actualizar_Boton_Guardar` (+ `#btnValGuardar`), `Abrir_Validacion`, `valPendiente`, `Observacion_Valida` extraída, espejo y contadores, `Despues_De_Conteo` (ventana y foco D14), `#btnValCorregir`, `#btnVerValidacion`; enlaces en `Enlazar_Conteo` | `Cierre_Caja.js` | frontend-dev | F5 |
| F8 | Documentar con comentarios breves las funciones nuevas o cambiadas (estilo del archivo) | `Cierre_Caja.js`, `Cierre_Caja_Reglas.js`, `Cierre_Caja_Contador.js` | frontend-dev | F7 |
| F9 | Revisión manual en el navegador local a 360, 768 y 1280 px; teclado en pasos y ventana; lector de pantalla (nombre de paso, título de la ventana); que la ventana quede por encima del layout (R4) | — | frontend-dev | F8 |
| Q1 | Pruebas: ajustar las existentes y crear `Tests/CierreCaja/cierre-caja-stitch.test.js` (§7.2); stub mínimo de `bootstrap.Tab/Modal` en `entorno.js` si hace falta | `Tests/CierreCaja/*` | qa-engineer | F8 |
| Q2 | Novedades, README y versión (§7.3); `validar-nota.mjs --proyecto` hasta 0 infracciones | `CapaPresentacionAdmin/Js/Notas_Version.js`, `CapaPresentacionAdmin/Js/Tutor.js`, `README.md`, `Tests/Notas/*`, `Test_Notas*` en `Tests/WhatsAppUnitTests.cs` (solo si alguna afirmación lo exige; sin fijar el número de versión) | qa-engineer | Q1 |
| Q3 | `npx modern-web-guidance@latest legacy-scan` sobre los JS tocados; suites JS del CI (`Tests/CierreCaja`, `Tests/Notas`, …) y MSBuild + suite C# en verde (la prueba que analiza las vistas Razor debe aceptar la vista nueva); informe `QA - Cierre de caja diseño Stitch` | — | qa-engineer | Q2 |
| Q4 | Tras desplegar en development: pasada en el navegador del recorrido completo (ciego → ventana → guardar con y sin autorización, corregir, cerrar y reabrir, Rehacer, vista, impresión) | — | qa-engineer | Q3 |
| R | Revisión de código | — | code-reviewer | Q4 |

Orden: F0 → F1 → F2 → (F3 ‖ F4 ‖ F5) → F6 → F7 → F8 → F9 → Q1 → Q2 → Q3 → Q4 → code-reviewer. El issue del requerimiento (continúa el #136) lo crea el orquestador con todas sus propiedades, sin mencionar la memoria del proyecto.

### 7.2 Plan de pruebas

**Ajustes de las suites existentes (expectativas, no reglas):**

| Suite | Cambio |
|---|---|
| `cierre-caja-estatico.test.js`, `cierre-caja-rediseno.test.js` | Ids nuevos y retirados (§2.4); `ccSec4Bloqueo`/`ccSec6Bloqueo` siguen; 3 `.cc-resumen-cuerpo` (D10); sin `onclick` en `#btnGuardarCierre`; RD12: «Ver conteo» |
| `cierre-caja-resumen-ancho.test.js` | `aside` = `col-12 col-xl-4`; la tarjeta interna lleva `d-none d-xl-block`; el resumen mediano conserva `d-none d-sm-block d-xl-none` |
| `cierre-caja-pantalla.test.js`, `cierre-caja-conteo-ciego.test.js` | `#ccSec4Estado`/`#ccSec6Estado` → afirmar sobre `data-estado` de `#ccSec4`/`#ccSec6`; CC6: texto «Confirmar y guardar cierre»; foco `#ccSec5Titulo` → ventana abierta y foco `#ccValTitulo` |
| `cierre-caja-contador.test.js` | `htmlTabla` → `htmlTarjetas`; se mantiene «30 `disabled` con bloqueado» |
| `cierre-caja-reglas.test.js` | Casos de `textoValido` sin cambios (deben seguir verdes tal cual) |

**Pruebas nuevas (`cierre-caja-stitch.test.js`):**
- T-ESTR: ids únicos en la vista; `#ccPasos` con `role=tablist`, 3 `role=tab` con `aria-controls` válidos; 3 `tab-pane` en el DOM; no existe `ccOpCuarta`; exactamente 3 mini tarjetas de operaciones; `#ccValidacionModal` con `aria-modal`, `aria-labelledby`, `data-bs-backdrop="static"`; textos del dueño («Revisar y guardar cierre», «Desglose confirmado», «Conteo pendiente», «Cierre guardado», «Rehaciendo»); subtítulo de la spec.
- T-PASOS: `modeloPasos` → correspondencia s2/s3/s5; subtítulos con dato, vacío, error y «—».
- T-INS: `insigniaModo` para ciego / revelado / vista / rehacer / sin datos.
- T-LARGO: `largoObservacion` = la medida de `textoValido` en los bordes 9/10/500/501, con blancos en los extremos (espacio, NBSP, U+3000, U+FEFF) y en medio; el contador nunca supera 500 con `maxlength`.
- T-ENC: confirmar con éxito → POST de confirmar con el **mismo cuerpo** que hoy y luego ventana abierta; `yaConfirmado` → ventana; error → sin ventana y `#ccConteoError`; generación en `vista` → sin ventana.
- T-NOAPILA: «Guardar» con autorización requerida → `hide` de la ventana **antes** de `CierreCajaAutorizacion.abrir`; sin autorización → `hide` antes del POST y de la impresión; un aviso de `Cierre_Caja_Guardar` (desactualizado) nunca se muestra con la ventana abierta.
- T-OBS: observación inválida desde la ventana → sin POST, error en `#ccValObsError`, ventana abierta; espejo en los dos sentidos; `leerCampos().obs` siempre del campo del resumen.
- T-EQ (equivalencia): para 4 escenarios (hoy sin diferencia, hoy con faltante, día anterior, Rehacer con retiro), el cuerpo de Guardar/Rehacer y la `cfg` de autorización del flujo nuevo son iguales, campo por campo, a los del flujo actual (llamada directa a `Cierre_Caja_Guardar`).
- T-CORR: `#btnValCorregir` → ventana oculta, paso 1, `Iniciar_Correccion` y aviso «El cambio queda registrado».
- T-CIEGO: a ciegas, ni los pasos, ni el resumen (incluida la fila de retiros), ni la insignia, ni la ventana contienen esperado, diferencia ni lectura teórica (se amplía la prueba existente de «nada deducible a ciegas»).
- T-RET: a ciegas «Retiros del día» = `retirosCantidad/retirosMonto` de la lista solo si la fecha coincide; con otra fecha, «—»; revelado = `Retiros_Actuales()`.
- T-AVISO: cada caso de `Html_Avisos` lleva su etiqueta de texto y conserva sus botones.

**Regresión obligatoria:** suites del #122, #124, #130 y #136 en verde sin tocar sus reglas; publicación (`Tests/Notas/publicacion-js-csproj.test.js`) en verde (no hay archivos nuevos); prueba de análisis Razor de las 75 vistas en verde.

**Manual (F9/Q4):** 360 / 768 / 1280 px sin desplazamiento horizontal (y reflow a 320); teclado ← → Inicio Fin en los pasos; foco en la ventana y su devolución; autorización tras la ventana; impresión tras guardar; Rehacer con retiro (abre el paso 3); vista con «Ver validación».

### 7.3 Novedades, README y versión
- **Tipo de commit**: `feat(cierre): …` → **menor**. Versión = siguiente menor de `VERSION` en `development` **en el momento del merge**: **2.19.0** si entra antes que la entrega 2 del #136, o **2.20.0** si entra después (R1). No se fija a mano en `VERSION` ni en `Web.config` (lo hace el CI).
- `Notas_Version.js`: entrada nueva al inicio con esa versión y la fecha, puntos `{ para: ["Interno"], texto }`, en tuteo y con «Dónde:». Propuesta (QA la valida con `validar-nota.mjs --proyecto`):
  - Nuevo: «El cierre se ordena en tres pasos: Arqueo de efectivo, Transferencias y Retiros y mensajeros. Dónde: Cierre de caja.»
  - Nuevo: «Un solo botón, «Confirmar y guardar cierre», confirma tu conteo y abre la Validación del cierre. Dónde: Cierre de caja › Resumen del cierre.»
  - Mejorado: «Cuentas cada billete y moneda en su tarjeta, con el subtotal debajo y el total arriba. Dónde: Cierre de caja › Arqueo de efectivo.»
  - Mejorado: «El resumen reúne los retiros del día, el total declarado y tus notas con su contador. Dónde: Cierre de caja › Resumen del cierre.»
  - Mejorado: «Las reglas del cierre no cambian: el conteo a ciegas, las notas y la autorización siguen igual. Dónde: Cierre de caja.»
- `Tutor.js`: `NOVEDADES.Interno` = `'2026-12-v2190'` o `'2026-12-v2200'` según la versión final. `Cliente` y `Delivery` sin cambios.
- `README.md`: versión actual, entrada del registro de cambios (resumen técnico: tres pasos, ventana de validación, sin cambios de servidor) y número de pruebas actualizado.

---

## 8. Riesgos y consecuencias

| # | Riesgo / consecuencia | Mitigación |
|---|---|---|
| R1 | [Seguro] La entrega 2 del #136 (QA RECHAZADO) toca los mismos archivos (`Cierre_Caja.js`, `Notas_Version.js`, `Tutor.js`, README, pruebas). Si las dos ramas avanzan en paralelo habrá conflictos y una de las dos versiones se renumerará | **Recomendación**: empezar F0 después de fusionar la entrega 2 en `development`, o rebasar antes del PR. El dueño decide el orden (§9, punto 2) |
| R2 | [Probable] Cambiar el `aside` de `d-none d-xl-block` a `col-12 col-xl-4` puede reintroducir el desborde de 768-1279 px que corrigió la 2.17.2 | La tarjeta de montos del `aside` sigue `d-none d-xl-block`; por debajo de 1200 px solo baja `#ccAccion` (sin tablas). La prueba `resumen-ancho` se reescribe para fijarlo |
| R3 | [Probable] El espejo de notas puede desincronizarse si otro código escribe `#txtObservaciones_Cierre_Caja` con `.val()` (por ejemplo `Pintar_Ciego` o `Limpiar_Cierre_Caja`) | El espejo se vuelve a copiar **siempre** al abrir la ventana y solo es editable con ella abierta; `leerCampos` nunca lee el espejo (T-OBS) |
| R4 | [Especulando] La ventana estática dentro de `#VISTA_CIERRE_CAJA` podría quedar bajo algún contexto de apilamiento del layout cargado por AJAX | El offcanvas `#ccResumenMovil` ya funciona así; F9/Q4 lo comprueban. Si falla, se mueve el nodo a `body` al abrir y se devuelve en `hidden`, sin cambiar ids |
| R5 | [Probable] Las pestañas ocultan paneles: un error en un panel no visible pasaría desapercibido | `Mostrar_Paso` en los eventos de §2.3; el estado de cada paso tiene texto siempre visible; los mensajes de `#ccEstado` siguen fuera de los paneles |
| R6 | [Seguro] Muchas pruebas de expectativas cambian a la vez (las de la vista y del orquestador) | §7.2 detalla cada ajuste; ninguna prueba de reglas cambia; T-EQ prueba la equivalencia del guardado |
| R7 | [Seguro] «Conteo pendiente» es un texto provisional | Constante `TEXTOS_MODO` en un solo sitio; el dueño lo confirma antes del merge |
| R8 | [Probable] «Total declarado» (resumen a ciegas) y «Total contado» (barra móvil, sin cambios por HU-S8) conviven | Mismo valor; se deja así para no tocar la barra. Se puede unificar en una iteración posterior si el dueño lo pide |
| R9 | [Seguro] El árbol de trabajo de `development` tiene cambios ajenos sin confirmar (`CapaPresentacionAdmin/Startup.cs`, `scripts/sql/recuperar-envios-no-permitidos.sql`) | La rama de esta feature no los incluye |
| + | [Seguro] Positivo: pantalla más corta, botón final siempre a mano, comparativa donde se decide, cero cambios de servidor (despliegue sin migración y reversible con un revert) | — |

---

## 9. Decisiones del dueño (13/12/2026) y puntos abiertos

**Registradas:**
1. Colores y tipografía del sistema actual de SLS, no los de Stitch.
2. El desglose de operaciones queda en **solo 3 tarjetas**: se elimina la 4.ª (`#ccOpCuarta`) y sus cifras (sin cobro, mensajeros, recepciones y por confirmar) siguen en «Ver desglose».
3. Botón tras confirmar el conteo: «**Revisar y guardar cierre**».
4. Insignia del resumen: «Conteo confirmado» → «**Desglose confirmado**».
5. «Arqueo ciego» no se usa: provisionalmente «**Conteo pendiente**» (**texto por confirmar con el dueño**).
6. «**Cierre guardado**» y «**Rehaciendo**» se mantienen.

**Necesitan al dueño (no bloquean empezar):**
1. Confirmar el texto definitivo de «Conteo pendiente» (R7).
2. Orden respecto de la entrega 2 del #136 (R1): de él depende que la versión sea 2.19.0 o 2.20.0.
3. Conformidad con D12: «Total declarado» solo en el resumen a ciegas; la tabla revelada y la barra móvil conservan sus etiquetas.

ADR listo para la aprobación del dueño.

## Adenda v2.19.1 (#197, 14/12/2026)
- Reparto de columnas desde xl: aside `col-xl-5`, principal `col-xl-7` (antes `col-xl-4`/`col-xl-8`), para que la tabla del resumen quepa sin scroll horizontal entre 1200 y 1440 px.
- En el aside desde xl, el prefijo «RD$» de las celdas se oculta y la tarjeta muestra «Montos en RD$»; el caption accesible incluye la moneda.
- Ver [[Fix - Cierre de caja ajustes visuales Stitch]] y [[Review - Cierre de caja ajustes visuales Stitch]].

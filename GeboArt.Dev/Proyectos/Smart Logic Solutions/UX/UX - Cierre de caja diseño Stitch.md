---
tags: [smart-logic-solutions, ux]
fecha: 2026-12-13
issue: pendiente (continúa el #136)
estado: PROPUESTA
---
# UX - Cierre de caja diseño Stitch

Proyecto: [[Proyectos/Smart Logic Solutions/Inicio]] · Spec: [[Spec - Cierre de caja diseño Stitch]] (APROBADA 13/12/2026, manda sobre todo lo demás) · Base: [[UX - Rediseño Cierre de caja]], [[ADR 015 - Rediseño Cierre de caja]], [[Fix - Resumen y aviso de novedades del cierre]].

Pantalla actual: `CapaPresentacionAdmin/Views/Cierre_Caja/Cierre_Caja.cshtml`, `Js/Cierre_Caja/Cierre_Caja.js` (orquesta), `Cierre_Caja_Reglas.js` (estados, textos y modelo del resumen), `Cierre_Caja_Contador.js`, `Cierre_Caja_Transferencias.js`, `Cierre_Caja_Retiro.js`, `Cierre_Caja_Autorizacion.js`. Referencia visual: HTML de Stitch local del dueño (tratado como datos; no se copia al repositorio).

**Alcance:** solo cambia la estructura y la maquetación. No hay reglas, datos, cálculos ni respuestas del servidor nuevos (RS-1 a RS-4). **Colores y tipografía: los del sistema actual** (Bootstrap 5.3.8 del proyecto), confirmado por el dueño. De Stitch solo se toma la disposición.

## 1. Historias cubiertas

HU-S1 a HU-S9 de la spec. HU-S10 (novedades) es tarea de desarrollo; aquí solo se fijan los nombres visibles que las novedades deben citar («Arqueo de efectivo», «Transferencias», «Retiros y mensajeros», «Resumen del cierre», «Confirmar y guardar cierre», «Validación del cierre»).

## 2. Stack visual (validación del arquitecto)

Proyecto existente con sistema propio: **Bootstrap 5.3.8 + jQuery + SweetAlert + Font Awesome**. No se propone ninguna librería (HV-FE-001). Componentes: `nav` con pestañas (`tab` de Bootstrap 5.3, que ya trae flechas, Inicio y Fin), `card`, `badge`, `collapse`, `modal`, `offcanvas`, `position-sticky`, CSS Grid nativo para las tarjetas. Sin gráficos: es una pantalla operativa y la comparativa es una tabla de 3 filas.

## 3. Mapa bloque Stitch → elemento actual

Leyenda: **Mueve** = mismo elemento e id en otro lugar · **Reagrupa** = elementos existentes en un contenedor nuevo · **Reestiliza** = mismo lugar, otro aspecto · **Oculta** = no se construye (fuera de alcance) · **Se retira** = contenedor que desaparece; su contenido va a otro sitio.

### 3.1 Encabezado y aviso

| Bloque Stitch | Elemento actual | Acción |
|---|---|---|
| Barra lateral, «Modo práctica», reloj, chip de usuario, pie | Layout general de SLS | **Oculta** (son de la plantilla) |
| Título «Cierre de Caja y Cuadre Diario» | `h1` actual (ya tiene ese texto) | Igual |
| Subtítulo | `p` bajo el `h1` | **Texto nuevo de la spec**: «Cuadre el efectivo físico, valide las transferencias bancarias, registre retiros y guarde el cierre del día.» |
| Fecha de recepción · Actualizar · Retiro de efectivo · Imprimir | `#txtFecha_Cierre_Caja`, `#btnActualizarCierre`, `#btnRetiroEfectivo`, `#btnImprimirCierre`, menú `#btnMasAcciones` | **Reestiliza**: mismo orden; `#btnRetiroEfectivo` pasa de `btn-outline-success` a `btn-success` (único botón lleno del encabezado). A partir de 1200 px, título a la izquierda y controles a la derecha en una sola fila (`flex-xl-nowrap`) |
| Aviso informativo con etiqueta a la derecha | `#ccAviso` (salida de `Html_Avisos`), `#ccRehacerFranja`, `#ccEstado`, `#ccDesactualizado` | **Reestiliza**: misma estructura de alerta Bootstrap con icono a la izquierda, texto y acciones actuales, y una **etiqueta de texto** a la derecha (tabla 3.4). Textos y botones (Ver, Rehacer, Anular, Reimprimir) sin cambios |

### 3.2 Pasos y paneles

| Bloque Stitch | Elemento actual | Acción |
|---|---|---|
| Barra de 3 pasos | Insignias `#ccSec2Estado`, `#ccSec3Estado`, `#ccSec5Estado` (estados de `R.estadosSecciones`) | **Reagrupa** en un `nav` con pestañas nuevo `#ccPasos` (sección 5) |
| Panel 1 · tarjeta «Conteo físico de efectivo» | Sección ② `#ccSec2`: `#ccContador`, `#ccContadorError`, `#btnLimpiarConteo`, `#txtEfectivoFisico_Cierre_Caja`, `#ccContadorVivo`, `#btnVerDesglose`, `#ccSec2Cuerpo` | **Mueve** al panel 1. El total sube encima de la cuadrícula; las tablas Billetes/Monedas pasan a tarjetas (6.1) |
| Panel 1 · «Desglose de operaciones del cierre» | Sección ① `#ccSec1`: `#ccDatos` (cantidades), `#ccAnteriores` (líneas por fecha, `#btnVerFacturasAnteriores`, `#ccAnterioresLista`) | **Reagrupa**: tarjetas de cantidades arriba, el resto dentro de «Ver desglose» (6.2) |
| Panel 2 · Transferencias | Sección ③ `#ccSec3` completa: `#txtTransferenciaFisica_Cierre_Caja`, insignia «Precargado», `#btnVerificarBanco`, `#ccLeyendaTransf`, `#ccTransfResumen`, `#ccTransfVacia`, `#ccTransfError`, `#btnVerTransf`, `#ccTransfLista` | **Mueve** al panel 2 sin cambios de contenido; el total pasa a una caja destacada como en Stitch |
| Panel 2 · columnas «Referencia» y «Banco», píldora «Conciliado con sistema», «Mostrando 3 recientes» | — | **Oculta** (spec §6). La lista sigue siendo la de `TR.htmlLista`, con su chip por fila |
| Panel 3 · Retiros y mensajeros | De la sección ⑤: `#ccResultadoCiego`, `#ccRetCard` (`#ccRetListaCuerpo`), `#ccTraza`, bloque `.cc-dinero` «Ver cómo se calcula» (`#ccLectura`) | **Mueve** al panel 3 |
| Panel 3 · botón «Registrar retiro» | — | **Oculta**. En su lugar, el texto: «Para registrar una salida de caja use «Retiro de efectivo», arriba.» |
| Columna «Resumen del cierre» | `aside` con `.cc-resumen-cuerpo` (salida de `Html_Resumen`) | **Reestiliza** el contenido (6.3) y se le añade el bloque de acción |
| Notas u observaciones del cuadre | Sección ⑥: `#ccObsBloque`, `#txtObservaciones_Cierre_Caja`, `#ccObsError`, `#ccObsAyuda` | **Mueve** al bloque de acción del resumen; se añade el contador «n / 500» |
| Botón «Confirmar y guardar cierre» | `#btnConfirmarConteo` (④) y `#btnGuardarCierre` (⑥) | **Reagrupa**: los dos botones conservan su id y comparten un mismo hueco; solo se ve uno a la vez (sección 7) |
| Mensajes del paso de confirmar | Sección ④: `#ccConteoIntro`, `#ccConteoError`, `#ccConteoAyuda`, `#btnCorregirConteo`, `#btnCancelarCorreccion` | **Mueve** al bloque de acción del resumen |
| Ventana «Validación del cierre» | Sección ⑤: `#ccComparativa` (`#ccComparativaCuerpo`, `#ccLeySistema`, `#ccLeyCaja`, `#ccLeyDif`), `#ccConteoInfo`; sección ⑥: `#ccGuardadoFranja` (solo en la ventana de lectura) | **Mueve** a un modal nuevo `#ccValidacionModal` (sección 8) |
| «Código de autorización de supervisor (PIN)» y «0 / 250» | — | **Oculta**. Se usa el modal actual de usuario y contraseña (`Cierre_Caja_Autorizacion.js`) y el límite de 500 |

### 3.3 Contenedores que se retiran

| Actual | Qué pasa con su contenido |
|---|---|
| Tarjeta ① «Fecha y datos del cierre» | Cantidades → desglose de operaciones (panel 1). Carga, error y «sin facturas» (`#ccCarga`, `#ccErrorCarga`, `#ccSinFacturas`) → **zona de estado** entre el aviso y los pasos (sección 9) |
| Tarjeta ④ «Confirmar el conteo» | Al bloque de acción del resumen |
| Tarjeta ⑤ «Resultado y retiros» | Comparativa e info del conteo → ventana de validación; retiros, mensajeros y lectura → panel 3 |
| Tarjeta ⑥ «Guardar el cierre» | Notas y botón → bloque de acción; franja de guardado → resumen y ventana |
| Insignias `#ccSec1Estado`, `#ccSec4Estado`, `#ccSec6Estado` | Ya no se muestran. El cálculo de `R.estadosSecciones` no cambia; los pasos usan s2, s3 y s5 (sección 5.2) |

El arquitecto decide si los `id` `ccSecN` se conservan en los nuevos contenedores para no romper pruebas; desde el diseño no hace falta que se vean.

### 3.4 Etiqueta del aviso por caso (HU-S2)

Se derivan de los casos que ya distingue `Html_Avisos`; texto siempre visible y nunca solo color.

| Caso actual | Alerta (sin cambios) | Etiqueta |
|---|---|---|
| Cierre VÁLIDO de la fecha | `alert-info` | La insignia actual `R.insigniaEstado` (p. ej. «Válido», «Modificado») |
| Varios VÁLIDOS anteriores (legado) | `alert-warning` | La insignia actual `R.insigniaDuplicado` |
| Día anterior sin cierre | `alert-info` | «Día anterior» |
| Anulado sin reemplazo (hoy) | `alert-info` | «Anulado sin reemplazo» |
| Más de 31 días | `alert-secondary` | «Fuera de plazo» |
| Modo Rehacer (`#ccRehacerFranja`) | `alert-warning` | «Rehaciendo» |

La etiqueta es una `badge rounded-pill` con `bg-body text-body-emphasis border` dentro de la alerta. En pantallas menores de 576 px baja debajo del texto. No se crea ningún aviso de «nuevo cuadre diario».

## 4. Arquitectura de pantalla

```
≥ 1200 px
┌───────────────────────────────────────────────────────────────────────────────┐
│ Cierre de Caja y Cuadre Diario          [📅 Fecha] [⟳ Actualizar] [■ Retiro] [Imprimir] │
│ Cuadre el efectivo físico, valide…                                            │
├───────────────────────────────────────────────────────────────────────────────┤
│ ⓘ Texto del aviso actual · [Ver] [Rehacer] [Anular] [Reimprimir]   (Etiqueta) │
│ (zona de estado: carga / error / sin facturas)                                │
├──────────────────────────┬──────────────────────────┬─────────────────────────┤
│ ① Arqueo de efectivo     │ ② Transferencias         │ ③ Retiros y mensajeros  │
│ 158 órdenes · Conteo     │ 9 transf. · RD$ 8,450.00 │ 1 retiro del día        │
│ físico      ● En curso   │            ✔ Hecho       │           🔒 Bloqueado  │
├──────────────────────────┴──────────────────┬───────┴─────────────────────────┤
│ PANEL ACTIVO (col-xl-8)                     │ RESUMEN DEL CIERRE (col-xl-4,   │
│                                             │ fijo)              [Arqueo ciego]│
│                                             │ Efectivo · Transferencias ·      │
│                                             │ Retiros del día · Total declarado│
│                                             │ Diferencia 🔒                     │
│                                             │ ─────────────────────────────── │
│                                             │ Notas u observaciones   n / 500 │
│                                             │ [ Confirmar y guardar cierre ]  │
└─────────────────────────────────────────────┴─────────────────────────────────┘
```

- Se mantiene la grilla actual: `row g-3` con `col-12 col-xl-8` (pasos y panel) y `col-xl-4` (resumen).
- Orden del DOM = orden visual: encabezado → aviso → zona de estado → pasos → panel → resumen → bloque de acción. Así el orden del foco coincide con lo que se ve (WCAG 2.4.3).
- **El bloque de acción existe una sola vez en el DOM** (tiene ids). Va dentro de la columna `col-xl-4`, debajo del resumen. Por debajo de 1200 px esa columna baja a ancho completo después del panel, de forma natural en Bootstrap, sin moverla con JavaScript.
- El resumen (solo cifras, sin ids) se sigue pintando por clase `.cc-resumen-cuerpo` en sus tres lugares actuales: columna ≥ 1200, tarjeta de 576-1199 y hoja móvil.

## 5. Pasos (HU-S3)

### 5.1 Estructura

- `#ccPasos`: `ul.nav` con `role="tablist"` y `aria-label="Pasos del cierre"`, en CSS Grid de 3 columnas iguales (`gap` 0.5rem). Cada paso es un `button.nav-link` con `role="tab"`, `aria-selected`, `aria-controls="ccPanel1|2|3"` y `id="ccPaso1|2|3"`.
- Contenido de cada paso: número en círculo (`2rem`, `rounded-circle`), título (`fw-bold`), subtítulo (`small text-body-secondary`) y la insignia de estado con icono y texto.
- Paso activo: borde `border-primary` de 2 px, fondo `bg-body`; inactivo: `border` normal y fondo `bg-body-tertiary`. Además del color, el activo se distingue por el número en círculo lleno (`bg-primary text-white`) frente al contorneado de los inactivos, y por `aria-selected="true"`.
- Paneles `#ccPanel1..3`: `div.tab-pane` con `role="tabpanel"`, `aria-labelledby="ccPasoN"` y `tabindex="0"` (Bootstrap). **Los tres paneles quedan en el DOM**, así los ids, los manejadores y las regiones `aria-live` actuales siguen funcionando aunque el panel esté oculto.
- El paso 1 se abre al cargar y al cambiar la fecha. Ningún paso se deshabilita: todos se pueden abrir siempre que haya facturas, para que no se pierda nada (RS-3). Un estado «Bloqueado» indica que falta algo; no impide entrar.

### 5.2 Texto y estado de cada paso (derivados, RS-4)

| Paso | Subtítulo (dato existente) | Estado = | Textos posibles |
|---|---|---|---|
| 1 Arqueo de efectivo | «N órdenes · Conteo físico»; N = `valCantFacturas_Cierre_Caja` (`cantidades.facturas` a ciegas, `totales.cantidadFacturas` revelado) | `e.s2` (contador) | Pendiente · En curso · Hecho · Bloqueado |
| 2 Transferencias | «N transferencias · RD$ X» con `datos.transferencias.cantidad` y `.total`; vacía: «Sin transferencias · RD$ 0.00»; error: «No se pudo cargar» | `e.s3` | Hecho · Bloqueado |
| 3 Retiros y mensajeros | «N retiros del día» con `Retiros_Actuales().cantidad` (la lista actual); sin dato: «—» | `e.s5` | Bloqueado (a ciegas) · En curso · Hecho |

- Las insignias usan las clases y los iconos de `ESTADOS_SECCION` (`Cierre_Caja_Reglas.js`): Pendiente `bg-secondary-subtle text-secondary-emphasis fa-circle`, En curso `bg-primary-subtle text-primary-emphasis fa-pen`, Hecho `bg-success-subtle text-success-emphasis fa-circle-check`, Bloqueado `bg-warning-subtle text-warning-emphasis fa-lock`. No se usan las etiquetas de Stitch «Contado» ni «Al día».
- Ningún subtítulo lleva un monto oculto a ciegas: las transferencias ya son visibles (decisión del #136) y los retiros son montos escritos por personas que hoy ya muestra la lista.
- Nombre accesible del paso: «Paso 1 de 3, Arqueo de efectivo, 158 órdenes, Pendiente» (el subtítulo y el estado entran con `aria-describedby`).

### 5.3 Cambios de paso automáticos

| Evento actual | Paso que se abre | Foco |
|---|---|---|
| Carga o cambio de fecha | 1 | Sin moverlo (sigue en la fecha) |
| `Leer_Conteo_Validado` falla por una cantidad | 1 | Al campo con error (`c.enfocar()`) |
| «Corregir conteo» (desde la ventana o desde el resumen) | 1 | Primer campo del contador |
| Error de la lista de transferencias al confirmar | 2 | Al mensaje `#ccTransfError` |
| Rehacer iniciado con un retiro o un cobro pendiente | 3 | `#ccRehacerTitulo` (como hoy) |
| Pulsar la etiqueta «Retiros del día» del resumen | 3 | Título de la lista de retiros |

## 6. Componentes

### 6.1 Contador en tarjetas (HU-S4)

```
Total efectivo contado                                RD$ 21,623.00
Suma automática del desglose por denominación          [Limpiar]
┌───────────┐┌───────────┐┌───────────┐┌───────────┐
│RD$ 2,000  ││RD$ 1,000  ││RD$ 500    ││RD$ 200    │
│Billete    ││Billete    ││Billete    ││Billete    │
│[−][ 3 ][+]││[−][12 ][+]││[−][ 7 ][+]││[−][ 0 ][+]│
│RD$ 6,000  ││RD$ 12,000 ││RD$ 3,500  ││RD$ 0.00   │
└───────────┘└───────────┘└───────────┘└───────────┘
```

- **Caja del total** arriba: `#txtEfectivoFisico_Cierre_Caja` (solo lectura, como hoy) con la etiqueta visible «Total efectivo contado» y el texto de ayuda «Suma automática del desglose por denominación». Fondo `bg-body-tertiary`, `rounded-3`, `p-3`, monto `fs-4 fw-bold` con números tabulares. Muestra «—» sin datos y RD$ 0.00 solo con un cero real (como hoy).
- **Cuadrícula** de 10 tarjetas en el orden 2000, 1000, 500, 200, 100, 50, 25, 10, 5 y 1: `display:grid; grid-template-columns: repeat(auto-fill, minmax(10.5rem, 1fr)); gap: .5rem`. El ancho mínimo garantiza − / cantidad / + de 44 px sin desbordar, con o sin la barra lateral del layout.
- **Tarjeta**: `border rounded-3 p-2 bg-body`; denominación `fw-bold` («RD$ 2,000»); tipo «Billete» o «Moneda» en `small text-body-secondary` (conserva la información de los dos grupos actuales); grupo − / campo / + de `Cierre_Caja_Contador.js` sin cambios (`cc-t44 cc-w44`, `inputmode="numeric"`, `maxlength="5"`, `aria-label` actuales); subtotal debajo, `small` con números tabulares.
- Cantidad en 0: tarjeta con el subtotal en `text-body-secondary`; cantidad mayor que 0: subtotal `fw-bold text-body-emphasis`. No es solo color: el número lo dice.
- Error de una tarjeta: `is-invalid` en el campo y el mensaje actual en `#ccContadorError` (`role="alert"`), sin cambios.
- Teclado, flechas, Enter (pasa a la tarjeta siguiente en el orden de la cuadrícula), validaciones 0 a 99,999 y solo lectura tras confirmar: **sin cambios**.
- «Limpiar»: `#btnLimpiarConteo` con el texto visible «Limpiar» y nombre accesible «Limpiar conteo» (el visible está contenido en el accesible, WCAG 2.5.3). El comportamiento es el actual.
- Tras confirmar: el contador se pliega como hoy. Para no repetir «Ver desglose» (que la spec reserva al desglose de operaciones), `#btnVerDesglose` muestra «Ver conteo» / «Ocultar conteo» con el mismo `collapse`.
- La capa visual del contador (`tablaHtml` / `filaHtml`) produce tarjetas en lugar de filas; la lógica pura y la API del módulo no cambian. Esto lo decide el arquitecto.
- **Menos de 576 px**: la tarjeta pasa a una fila horizontal (denominación y subtotal a la izquierda; − / cantidad / + a la derecha) en una sola columna. Así no hacen falta 10 tarjetas altas y se conservan los 44 px.

### 6.2 Desglose de operaciones del cierre (HU-S5)

```
Desglose de operaciones del cierre                          [Ver desglose]
Resumen de las órdenes de esta fecha de recepción.
┌──────────────┐┌──────────────┐┌──────────────┐┌──────────────┐
│Total órdenes ││Órdenes del día││Días anteriores││ (4.ª tarjeta,│
│     158      ││     123      ││   35         ││  opcional)   │
└──────────────┘└──────────────┘└──────────────┘└──────────────┘
```

- Tarjeta `card border-0 shadow-sm`; título `h3.h6 fw-bold`; descripción `small text-body-secondary`.
- Mini tarjetas: `rounded-3 p-3 bg-body-tertiary border`, etiqueta `small fw-bold text-body-secondary` y número `fs-4 fw-bold` con números tabulares. «Días anteriores» lleva `bg-info-subtle text-info-emphasis` cuando es mayor que 0 (como el aviso actual de anteriores), y siempre con su número.
- Cuadrícula `repeat(auto-fit, minmax(8.5rem, 1fr))`: con 3 o con 4 tarjetas la fila se llena sola. **La 4.ª tarjeta es un elemento propio (`#ccOpCuarta`) que se puede rellenar o quitar sin tocar las otras tres ni la grilla** (decisión pendiente del dueño, sección 15).

| Tarjeta | Elemento actual que la alimenta |
|---|---|
| Total órdenes | `#valCantFacturas_Cierre_Caja` (con su nota `#ccNotaCant` «(ahora N)» / «(antes N)») |
| Órdenes del día | `#valDelDia_Cierre_Caja` |
| Días anteriores | `#valAnteriores_Cierre_Caja` |
| 4.ª tarjeta | Pendiente del dueño (sección 15) |

- **«Ver desglose»** (`button`, `aria-expanded`, `aria-controls="ccOpDesglose"`, nombre accesible «Ver desglose de operaciones») abre un `collapse` con:
  1. Las filas de `#ccDatos` que no tengan tarjeta: «Órdenes ya pagadas (sin cobro)» `#valOrdenesPagadasC`, «Mensajeros» `#valMensajerosC`, «Recepciones de dinero» `#valRecepcionesC` y, cuando el servidor lo manda, «Transferencias por confirmar» `#valPorConfirmarC` (hoy oculta si es nula; sigue igual).
  2. El bloque `#ccAnteriores` completo: resumen, líneas por fecha de asignación, aviso de inválidas y «Ver facturas» con su tabla.
- Así mensajeros y recepciones siguen visibles (HU-S5 «Sin pérdida»). Si una cifra ya está en una tarjeta, no se repite en el desglose.
- A ciegas solo hay cantidades, como hoy: ninguna tarjeta ni línea muestra dinero, salvo la columna «Cobrado» de la lista de anteriores, que sigue la regla actual (`Mostrar_Anteriores_Ciego`).

### 6.3 Resumen del cierre (HU-S6)

Cabecera: icono `fa-scale-balanced`, «Resumen del cierre» y la **insignia de modo**:

| Modo actual | Insignia |
|---|---|
| `datos.ciego` | «Arqueo ciego» · `bg-secondary-subtle text-secondary-emphasis` · `fa-eye-slash` |
| Revelado (`modo = nuevo`, `!ciego`) | «Conteo confirmado» · `bg-primary-subtle text-primary-emphasis` · `fa-clipboard-check` |
| `modo = vista` con cierre VÁLIDO | «Cierre guardado» · `bg-success-subtle text-success-emphasis` · `fa-circle-check` |
| `modo = rehacer` | «Rehaciendo» · `bg-warning-subtle text-warning-emphasis` · `fa-rotate` |
| Sin datos / sin facturas | Sin insignia |

**A ciegas** (lista `dl` como hoy, ampliada):

| Fila | Valor | Línea secundaria |
|---|---|---|
| Efectivo | Contado en vivo (`contador.total()`) | «Sistema: 🔒 Se verá al confirmar el conteo» |
| Transferencias | `transferencias.total` | «Precargado · N transferencias» |
| Retiros del día | Monto de la lista actual | «N retiros» |
| **Total declarado** | Efectivo + transferencias (el «Total contado» de hoy, renombrado) | — |
| Diferencia | 🔒 «Se verá al confirmar el conteo» | — |

**Revelado, guardado y Rehacer**: la tabla actual Contado / Sistema / Diferencia (efectivo, transferencias y total, con el chip de texto y signo en el total). La fila del total se llama «Total declarado» en la columna Contado. Debajo, la fila «Retiros del día · N · RD$ X». Si el retiro ya está restado en «Sistema», se aclara con la leyenda actual de `R.leyendaEsperado`, que hoy aparece en `#ccLeySistema`.

- Los montos ocultos usan el patrón aprobado: `<span aria-hidden="true">🔒 —</span><span class="visually-hidden">Se verá al confirmar el conteo del cierre</span>`.
- «Retiros del día» es un botón de texto (`btn btn-link p-0 cc-t44`) que abre el paso 3.

### 6.4 Bloque de acción (debajo del resumen; una sola vez en el DOM)

Orden:
1. `#ccGuardadoFranja` «Cierre guardado por X el dd/mm hh:mm» (solo en `vista`).
2. **Notas**: `#ccObsBloque` con la etiqueta «Notas u observaciones del cuadre», el contador «n / 500» (`#ccObsContador`, `small` con números tabulares, enlazado con `aria-describedby`, sin `aria-live`), `#txtObservaciones_Cierre_Caja` (`rows=3`, `maxlength=500`), `#ccObsAyuda` y `#ccObsError`. Igual que hoy, **no se muestra a ciegas** (`Modo_Ciego_UI`). En su lugar va una línea `small text-body-secondary`: «Las notas se escriben después de confirmar el conteo.» Esto evita perder lo escrito, porque hoy el campo se vacía al revelar.
3. `#ccConteoIntro` (a ciegas), `#ccConteoAyuda` y `#ccConteoError` (`role="alert"`).
4. **Botón principal** (ancho completo, `cc-t44`, sección 7).
5. Secundarios: `#btnCorregirConteo` y `#btnCancelarCorreccion` (como hoy), y «Ver validación» en modo guardado (sección 8.4).

El contador «n / 500» cuenta caracteres con la misma medida que usa la validación actual (`R.validarObservacionFaltante`), para que nunca diga «10 / 500» si la regla cuenta otra cosa. El arquitecto lo confirma.

## 7. Botón principal y flujo encadenado (HU-S7)

**Se puede encadenar sin cambiar reglas:** el botón ejecuta el «Confirmar conteo» actual y, solo si el servidor lo registra, abre la ventana. Guardar sigue siendo `Cierre_Caja_Guardar` con sus validaciones y la autorización actual. Las dos acciones y sus llamadas no cambian; solo cambia desde dónde se disparan.

| Estado (derivado) | Botón visible | Texto | Al pulsar |
|---|---|---|---|
| A ciegas | `#btnConfirmarConteo` (`btn-primary`) | «Confirmar y guardar cierre» | `Conteo_Confirmar()` actual: validación → SweetAlert actual (con «¿No hay efectivo?» si el total es 0; botones «Confirmar conteo» / «Seguir contando») → POST. Si sale bien, `Despues_De_Conteo` abre `#ccValidacionModal` en lugar de enfocar `#ccSec5Titulo`. Si sale mal, el error va en `#ccConteoError` y no se abre la ventana |
| A ciegas, enviando | ídem, deshabilitado | «Confirmando…» | — |
| A ciegas, sin poder confirmar (cantidad inválida o lista de transferencias con error) | ídem, deshabilitado | «Confirmar y guardar cierre» | El motivo se ve en `#ccConteoError` / `#ccConteoIntro` |
| Revelado (`nuevo`) | `#btnGuardarCierre` (`btn-success`) | «Revisar y guardar cierre» | Abre `#ccValidacionModal` |
| Revelado, corrigiendo | `#btnGuardarCierre` deshabilitado; `#btnCorregirConteo` muestra «Registrar corrección» | — | Igual que hoy (`M.CORREGIR_ANTES` en `#ccConteoAyuda`) |
| Revelado, desactualizado, fuera de plazo o sin facturas | `#btnGuardarCierre` deshabilitado | «Revisar y guardar cierre» | Motivo visible con el mensaje actual |
| Rehacer | `#btnGuardarCierre` | «Guardar cambios» | Abre la ventana; su botón «Guardar cambios» llama a `Cierre_Caja_Guardar` → `Abrir_Autorizacion_Rehacer` |
| Guardado (`vista`) | Ninguno principal | — | Secundario «Ver validación» (8.4) |

- El texto «Guardar e imprimir» / «Guardar con autorización» que hoy calcula `Actualizar_Boton_Guardar` pasa al **botón de la ventana**. El botón del resumen lleva el texto de la tabla.
- Barra móvil (< 576 px): **sin cambios** (total, diferencia y «Ver resumen»), como pide HU-S8.

## 8. Ventana «Validación del cierre»

### 8.1 Estructura

`#ccValidacionModal`: `modal fade` con `modal-dialog-centered modal-dialog-scrollable modal-fullscreen-sm-down`, ancho `modal-lg` (≈ 800 px) para que la comparativa de 4 columnas quepa sin desplazamiento horizontal. `role="dialog"`, `aria-modal="true"`, `aria-labelledby="ccValTitulo"`, `aria-describedby="ccValResultado"`, `data-bs-backdrop="static"` (no se cierra al pulsar fuera, como el modal de autorización).

```
┌ Validación del cierre ─────────────────────────────── [×] ┐
│ Fecha del cierre: 13/12/2026 · Hoy                        │
│ Resultado  [▲ Faltante −RD$ 50.00]                        │
│ ┌──────────────┬─────────┬─────────┬────────────┐         │
│ │              │ Contado │ Sistema │ Diferencia │         │
│ │ Efectivo     │ …       │ …       │ …          │         │
│ │ Transferenc. │ …       │ …       │ Cuadra     │         │
│ │ Total        │ …       │ …       │ −50.00     │         │
│ └──────────────┴─────────┴─────────┴────────────┘         │
│ Leyendas (Sistema / Caja / Diferencia)                    │
│ Primer conteo y correcciones (#ccConteoInfo)              │
│ ⚠ Hay un faltante. Explique la causa… (#ccObsAyuda)       │
│ Notas u observaciones del cuadre            12 / 500      │
│ [ textarea espejo ]                                       │
├───────────────────────────────────────────────────────────┤
│ [Corregir conteo]  [Cerrar]  [■ Guardar con autorización] │
└───────────────────────────────────────────────────────────┘
```

- Cabecera: icono `fa-clipboard-check` en `bg-primary-subtle text-primary-emphasis rounded-3 p-2`, título `h2.h5 fw-bold` «Validación del cierre», subtítulo con el texto actual de `Config_Base().subtitulo`.
- «Resultado»: el chip del total de `R.modeloResumen` (Cuadra / Faltante / Sobrante, con icono, texto y signo). No se usan «Cuadre exacto» ni «Faltante detectado» de Stitch.
- Comparativa: `#ccComparativa` movido aquí, con el mismo HTML de `Html_Resumen` en su versión revelada; leyendas `#ccLeySistema/Caja/Dif`; `#ccConteoInfo` (primer conteo, correcciones y desglose plegable) debajo.
- **Notas en la ventana (recomendado)**: un campo espejo `#ccValObs`, sincronizado en los dos sentidos con `#txtObservaciones_Cierre_Caja`. El valor que vale y se valida es el del resumen. Solo se muestra si las notas se pueden editar (`nuevo` o `rehacer`). Así el cajero explica el faltante donde lo ve, sin cerrar la ventana. Alternativa, si el arquitecto prefiere no duplicar el campo: mostrar el texto de las notas en solo lectura con un botón «Escribir la observación» que cierra la ventana y enfoca el campo del resumen.
- Errores de validación de notas: los mensajes actuales de `R.validarObservacionFaltante`, en la ventana bajo el campo espejo (`is-invalid` + `invalid-feedback`), con el foco en el campo.

### 8.2 Botones del pie

| Botón | Cuándo | Acción |
|---|---|---|
| «Corregir conteo» (`btn-outline-primary`, id nuevo `#btnValCorregir`) | `nuevo`, conteo confirmado, sin cierre | Cierra la ventana, abre el paso 1 y llama a `Iniciar_Correccion()`. El aviso actual «El cambio queda registrado» aparece en `#ccConteoAyuda` y también debajo del botón dentro de la ventana |
| «Cerrar» (`btn-outline-secondary`) | Siempre | Cierra sin guardar. La pantalla queda en el estado revelado y el foco vuelve al botón principal del resumen |
| Principal (`btn-success`) | `nuevo` / `rehacer` | Texto de `Actualizar_Boton_Guardar`: «Guardar e imprimir», «Guardar con autorización» o «Guardar cambios». Llama a `Cierre_Caja_Guardar()` tal cual |

### 8.3 Paso a la autorización

Bootstrap no apila bien dos modales. Si `Cierre_Caja_Guardar` necesita autorización (`Abrir_Autorizacion_Guardar` o `_Rehacer`), primero **se oculta la ventana de validación** y después se abre el modal de autorización actual, con `disparador` = el botón principal del resumen. Si se cancela la autorización, el foco vuelve a ese botón y la ventana se puede reabrir. Si el guardado no pide autorización, `Despues_De_Guardar` sigue igual (impresión y franja). La ventana se cierra antes de imprimir.

Equivalencia: los cuerpos que se envían (`Cuerpo_Guardar`) y la autorización no cambian. El cierre guardado es idéntico al del flujo actual.

### 8.4 Ventana de solo lectura (modo guardado)

En `vista`, el secundario «Ver validación» abre la misma ventana sin notas editables ni botón principal. Muestra la comparativa guardada, `#ccConteoInfo` y `#ccGuardadoFranja`. Así el primer conteo y las correcciones siguen a la vista (RS-3).

## 9. Estados de UI

**Zona de estado** (entre el aviso y los pasos): `#ccCarga`, `#ccErrorCarga` y `#ccSinFacturas`, movidos sin cambios.

| Pantalla / bloque | Carga | Vacío | Error | Éxito | Deshabilitado |
|---|---|---|---|---|---|
| Encabezado | «Actualizar» con el texto actual de carga | — | — | — | Fecha y Actualizar en Rehacer (como hoy) |
| Zona de estado | `#ccCarga` (esqueleto `placeholder-glow`); pasos y resumen con «—» | `#ccSinFacturas` con el texto actual; **pasos, paneles, resumen y barra móvil ocultos** (como hoy `#ccSecciones26`) | `#ccErrorCarga` + «Reintentar»; pasos ocultos | Se ocultan los mensajes; se muestran los pasos con el paso 1 abierto | — |
| Pasos | Insignia «En curso» del paso 1 (`e.s1` mientras carga) y subtítulos «—» | Ocultos | Ocultos | Estados de 5.2 | Nunca deshabilitados |
| Panel 1 · contador | — | Total «—» | Tarjeta `is-invalid` + `#ccContadorError` | Total en vivo | Solo lectura tras confirmar o con cierre guardado (como hoy) |
| Panel 1 · operaciones | Esqueleto en las tarjetas | «—» en cada tarjeta | Lo cubre la zona de estado | Cantidades | — |
| Panel 2 | Esqueleto del total | `#ccTransfVacia` y RD$ 0.00 real | `#ccTransfError` + «Reintentar»; paso 2 «Bloqueado»; botón principal deshabilitado | Total, resumen por estado y lista | «Verificar con el banco» sin fecha (como hoy) |
| Panel 3 | «Cargando retiros…» (actual) | Texto actual de la lista sin retiros + guía a «Retiro de efectivo» | Mensaje actual de `Cierre_Caja_Retiro.js` | Lista y, tras revelar, disponible | Disponible oculto a ciegas (`#ccResultadoCiego`) |
| Resumen | «—» en todas las filas | «—» | — | Valores y chip | — |
| Bloque de acción | «Confirmando…» / estado del modal de autorización | Notas ocultas a ciegas con su línea guía | `#ccConteoError` / `#ccObsError` | `#ccEstado` con los mensajes actuales + ventana abierta | Tabla de la sección 7 |
| Ventana de validación | — | — | Errores de notas o de guardado en la ventana (`role="alert"`) | Se cierra y sigue `Despues_De_Guardar` | Principal deshabilitado si está desactualizado o el conteo cambió |

## 10. Design system aplicado

- No existe `design-system/smart-logic-solutions/MASTER.md`. Se respeta el sistema de hecho (Bootstrap 5.3.8 + estilos de la vista). **No se usa** la paleta de Stitch (verde `#005D42`, superficies `#F6FBF5`) ni sus fuentes (Wix Madefor Display, Instrument Sans, Red Hat Mono), según la decisión del dueño.
- **Color** (variables de Bootstrap): `--bs-primary` (paso activo, foco, confirmar), `success` (Retiro de efectivo, Guardar, Hecho, Cuadra), `warning-*` (Bloqueado, Rehacer, Sobrante), `danger-*` (Faltante, errores), `info-*` (avisos, días anteriores), `--bs-secondary-color` (`text-body-secondary`), `bg-body-tertiary` (cajas de total y mini tarjetas).
- **Tipografía**: la pila del sistema de Bootstrap. Título `h4 fw-bold` (actual); paso `fw-bold` + `small`; montos `fw-bold` con números tabulares (`font-variant-numeric: tabular-nums`); totales `fs-4`.
- **Espaciado**: `g-3` entre columnas; `gap` 0.5rem en las cuadrículas; `p-3` en las tarjetas; `mb-3` entre bloques.
- **Radios y sombras**: `card border-0 shadow-sm` (actual); mini tarjetas y pasos `rounded-3`; píldoras `rounded-pill`.
- **Foco**: la regla actual `outline: 3px solid #0d6efd; outline-offset: 2px` en `:focus-visible`, ampliada a `#ccPasos .nav-link`, `#ccValidacionModal` y las tarjetas del contador.
- **Clases existentes reutilizadas**: `cc-t44`, `cc-w44`, `cc-cant`, `cc-resumen-sticky`, `cc-con-barra`.

## 11. Accesibilidad WCAG 2.1 AA

- [ ] **Contraste ≥ 4.5:1**: `text-body-secondary` de 5.3.8 (`rgba(33,37,41,.75)`) da ≈ 7:1 sobre blanco y > 6:1 sobre `bg-body-tertiary`. **No usar** `text-secondary` / `text-muted` (#6c757d) sobre `bg-body-tertiary` (≈ 4.4:1, no llega). `*-text-emphasis` sobre `*-subtle` > 4.5:1. Blanco sobre `btn-success` (#198754) 4.53:1 y sobre `btn-primary` 4.5:1. Borde del paso activo (`--bs-primary`) ≥ 3:1 frente al fondo (1.4.11).
- [ ] **Áreas táctiles ≥ 44 × 44 px**: pasos (altura mínima 64 px), − / +, campos de cantidad, «Limpiar», «Ver desglose», botones del resumen, de la ventana y de la barra móvil (`cc-t44`).
- [ ] **Foco visible** de 3 px en todo control, incluidos los pasos y la ventana.
- [ ] **Teclado en los pasos** (patrón de pestañas): Tab entra en el paso activo y la siguiente pulsación pasa al panel. ← / → cambian de paso y lo abren (activación automática; el cambio es instantáneo). Inicio / Fin van al primero o al último. Enter / Espacio abren el paso enfocado. Bootstrap 5.3.8 ya lo trae; no hace falta código propio.
- [ ] **Anuncio del paso activo**: `aria-selected` + nombre accesible con número, título, subtítulo y estado («Paso 2 de 3, Transferencias, 9 transferencias, Hecho»).
- [ ] **Ventana**: retiene el foco (Bootstrap). Al abrirse, el foco va al título `#ccValTitulo` (`tabindex="-1"`) para que se lea el resultado. Escape cierra (con el fondo estático Escape sigue funcionando: `keyboard: true`). Al cerrarse, el foco vuelve al botón principal del resumen. El paso a la autorización conserva ese disparador.
- [ ] **Estado nunca solo por color**: insignias de paso, del resumen y del aviso, y chips de diferencia, siempre con texto (y con icono `aria-hidden`).
- [ ] **Montos ocultos** con el patrón `aria-hidden` + `visually-hidden` aprobado en el #136.
- [ ] **Regiones vivas**: `#ccEstado` y `#ccContadorVivo` (`polite`, como hoy); errores con `role="alert"`. El contador «n / 500» no es región viva.
- [ ] **Nombres repetidos**: «Ver desglose» (operaciones) y «Ver conteo» (contador) tienen nombres accesibles distintos (2.4.6).
- [ ] **Reflow** a 320 px sin desplazamiento horizontal (1.4.10), comprobado también a 360.
- [ ] `prefers-reduced-motion`: la regla actual se extiende a `#ccPasos` y `#ccValidacionModal` (sin `fade`).

## 12. Responsive (360 / 768 / 1280)

| Bloque | 360 px (< 576) | 768 px (576-1199) | 1280 px (≥ 1200) |
|---|---|---|---|
| Encabezado | Título y subtítulo; debajo, fecha (ancho completo), «Actualizar» y «Más» (Retiro e Imprimir dentro, como hoy) | Título arriba; controles en una fila que salta de línea si no cabe | Título a la izquierda y los 4 controles en una sola fila a la derecha |
| Aviso | Etiqueta debajo del texto; acciones en varias líneas | Etiqueta a la derecha | Ídem |
| Pasos | 3 columnas compactas: número, título corto en 2 líneas y estado (icono + texto `small`). El subtítulo queda oculto a la vista pero entra en el nombre accesible; su dato está en el panel correspondiente | 3 columnas con subtítulo | 3 columnas con subtítulo |
| Resumen | Barra inferior fija y hoja actuales (sin cambios) | Tarjeta de resumen a ancho completo **encima de los pasos**, como hoy (Fix 2.17.2) | Columna derecha fija (`col-xl-4`) |
| Panel 1 · contador | Una columna de tarjetas horizontales | `auto-fill` ≈ 4 por fila | `auto-fill` ≈ 3 o 4 por fila, según el layout |
| Panel 1 · operaciones | 2 × 2 (o 2 + 1 con 3 tarjetas) | 3 o 4 en una fila | 3 o 4 en una fila |
| Panel 2 · lista | `list-group` (como hoy en móvil) | Tabla | Tabla |
| Bloque de acción | Después del panel, a ancho completo | Después del panel, a ancho completo | Bajo el resumen, en la columna fija. Si no cabe en la altura de la ventana, la columna deja de ser fija (no se recorta: nada queda tapado) |
| Ventana | Pantalla completa (`modal-fullscreen-sm-down`); la tabla puede desplazarse dentro de su `table-responsive` | `modal-lg` centrada | `modal-lg` centrada |

Ningún dato ni acción desaparece en ningún ancho (RS-3, HU-S8).

## 13. Lo que NO cambia

- Ninguna regla, dato, cálculo, contrato ni respuesta del servidor; ningún SP, migración ni permiso.
- Carga automática con hoy, antirrebote de 300 ms, «Actualizar», «—» sin datos y RD$ 0.00 solo con un cero real.
- El contador: denominaciones, límites, validación, mensajes, teclado, − / +, solo lectura tras confirmar, «Corregir conteo» con «El cambio queda registrado», «Cancelar corrección».
- Las transferencias: total precargado de solo lectura, leyenda aprobada, resumen por estado, chip por fila, filtro por mensajero, «Verificar con el banco» y su modal.
- El efectivo a ciegas: qué se oculta y cuándo (`Modo_Ciego_UI`, `.cc-dinero`, disponible de retiros, lectura teórica).
- El SweetAlert de confirmar (incluido «¿No hay efectivo?»), `Enviar_Conteo`, `Cierre_Caja_Guardar`, `Cuerpo_Guardar`, las validaciones de notas (máximo 500; de 10 a 500 cuando se exigen) y el modal de autorización con usuario y contraseña, su bloqueo de 5 intentos y los textos.
- Los avisos (textos y acciones Ver / Rehacer / Anular / Reimprimir), la franja de Rehacer y «Cancelar», y el aviso de tardías.
- El formulario de retiro, su comprobante, la impresión («Solo resumen» por defecto), el ticket, el Historial, la Torre de control, la recepción y la Conciliación.
- La barra inferior y la hoja de resumen en menos de 576 px; el resumen a ancho completo entre 576 y 1199 px.
- Los colores, la tipografía y el layout general de SLS.

## 14. Decisiones visuales para README

- **Tres pasos**: el cierre se organiza en Arqueo de efectivo, Transferencias y Retiros y mensajeros, con un panel a la vista y el estado de cada paso escrito. Ningún paso se bloquea: todos se pueden abrir.
- **Conteo en tarjetas**: cada billete y moneda tiene su tarjeta con la cantidad y el subtotal, y el total contado queda arriba. Las reglas del conteo no cambian.
- **Resumen con notas y botón final**: la columna del resumen reúne cifras, retiros del día, total declarado, notas (n / 500) y un único botón «Confirmar y guardar cierre». El botón ejecuta el confirmar actual y abre la validación.
- **Ventana de validación**: muestra Contado / Sistema / Diferencia y guarda con la autorización actual cuando hace falta. Cerrarla no guarda nada y se puede reabrir.
- **Identidad visual**: se adopta la estructura de Stitch con los colores y la tipografía del sistema actual de SLS.

## 15. Decisión pendiente del dueño: 4.ª tarjeta del desglose de operaciones

La spec la llamó «Pendientes / Sin cobro» con el supuesto «Transferencias por confirmar», que **no está aprobado**. El diseño la deja como elemento independiente `#ccOpCuarta` en una cuadrícula `auto-fit`: se rellena o se quita sin tocar el resto.

| Opción | Etiqueta | Dato actual (vista / JS) | Qué le dice al cajero |
|---|---|---|---|
| **A (recomendada)** | «Sin cobro» | `#valOrdenesPagadasC` ← `cantidades.ordenesPagadas` a ciegas o `totales.ordenesPagadas` revelado (`Pintar_Datos`). Hoy es la fila «Órdenes ya pagadas (sin cobro)» | «De estas órdenes, N ya estaban pagadas: no traen dinero a la caja.» Explica por qué el total de órdenes no se corresponde con el dinero que cuenta. Siempre tiene valor y es visible a ciegas |
| B | «Por confirmar» | `#valPorConfirmarC` ← `cantidades.transferenciasPorConfirmar` (hoy la fila se oculta si llega nula, `Pintar_Datos`) | «N transferencias todavía no las ha confirmado un administrador y no suman en este cierre.» Útil, pero **a menudo no tiene dato** (depende de la entrega 2 del ADR 015). La tarjeta quedaría vacía u oculta |
| C | «Mensajeros» | `#valMensajerosC` ← `datos.porMensajero.length` | «N mensajeros entregaron dinero de esta fecha.» Siempre tiene dato, pero no ayuda a cuadrar las órdenes |
| D | Sin 4.ª tarjeta (3 tarjetas) | — | Total órdenes, Órdenes del día y Días anteriores ocupan la fila. «Sin cobro», mensajeros, recepciones y por confirmar quedan en «Ver desglose» |

**Recomendación: A.** Es el único dato que siempre existe, se entiende sin explicación y completa la lectura «total = del día + anteriores, y de ellas N sin cobro». Si el dueño prefiere no decidir ahora, **D** no pierde nada: todo sigue en «Ver desglose».

## 16. Necesidades de datos para el arquitecto

Ninguna nueva. Cada pantalla usa solo lo que `Cierre_Caja_Generar` y los módulos actuales ya entregan:
- Pasos: `cantidades.facturas` / `totales.cantidadFacturas`; `transferencias.cantidad`, `.total` y estado de la lista; cantidad de retiros de la lista actual; `R.estadosSecciones`.
- Panel 1: cantidades de ① (`delDia`, `anteriores`, `ordenesPagadas`, `recepciones`, `porMensajero`, `transferenciasPorConfirmar`, `anterioresPorFecha`) y el contador.
- Panel 2: bloque `transferencias` (sin cambios).
- Panel 3: lista y disponible de retiros (`Cierre_Caja_Retiro.js`), traza de mensajeros y lectura teórica (solo revelado).
- Resumen y ventana: `R.modeloResumen`, `Retiros_Actuales`, `Esperado_Actual`, `conteo`, `vigente`, `modo`, `desactualizado`, `dias`, `dentroPlazo`.

Para el arquitecto:
1. Confirmar que `Despues_De_Conteo` puede abrir la ventana en lugar de enfocar `#ccSec5Titulo` sin otros efectos.
2. Decidir si se conservan los ids `ccSecN` por las pruebas.
3. Decidir entre el campo espejo de notas (recomendado) y la alternativa de solo lectura.
4. Confirmar que la medida del contador «n / 500» coincide con la de la regla.

## Preguntas abiertas

1. **4.ª tarjeta del desglose de operaciones**: A (Sin cobro, recomendada), B, C o D (sección 15).
2. Texto del botón principal tras revelar: se propone «Revisar y guardar cierre» (Stitch no lo define; «Confirmar…» ya no aplica). ¿Lo aprueba el dueño?
3. Etiquetas de la insignia del resumen («Arqueo ciego», «Conteo confirmado», «Cierre guardado», «Rehaciendo») y del aviso (3.4): ¿se aprueban esos textos?

## Trazabilidad

Buscador ui-ux-pro-max (`search.py`; sin `--persist`, el design system es el Bootstrap existente):
- `"tabs stepper keyboard" --domain ux` → «Keyboard Navigation» (orden de foco = orden visual, todo operable sin puntero). Aplicado: DOM en orden visual, pestañas con flechas, Inicio y Fin.
- `"modal dialog focus trap" --domain ux` → «Focus States» (foco visible también dentro del modal), «Focus Not Obscured» (no tapar el foco con elementos fijos). Aplicado: foco de 3 px en la ventana; la columna fija deja de serlo si no cabe.
- `"status color only" --domain ux` → «Color Only», «Submit Feedback». Aplicado: estados con texto e icono; botón con estado «Confirmando…» y resultado.
- `"tabs accessibility" --domain ux` → «Error Messages» (`role=alert`). Aplicado a `#ccConteoError` y a los errores de la ventana.
- `"bootstrap tabs nav pills" --stack html-tailwind` → **fallback sin coincidencia** (el buscador no tiene stack Bootstrap). Se usa el componente `tab` de Bootstrap 5.3.8 ya cargado.

Diseño UX listo para el arquitecto.

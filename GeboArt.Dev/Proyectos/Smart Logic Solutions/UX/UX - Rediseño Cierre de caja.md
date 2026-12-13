---
tags: [Smart Logic Solutions, ux]
fecha: 2026-12-13
issue: 136
estado: PROPUESTA (rev. 2, con la decisión del dueño sobre transferencias)
---
# UX - Rediseño Cierre de caja

Proyecto: [[Proyectos/Smart Logic Solutions/Inicio]] · Contexto: [[Dev - Conteo ciego backend]], [[Dev - Conteo ciego frontend]], [[Review - Conteo ciego]], [[Spec - Trazabilidad del dinero]] (sección 5, pendientes del #136), [[UX - Retiro parcial de efectivo]], [[UX - Modificar cierre de caja con autorizacion]].

Pantalla actual: `CapaPresentacionAdmin/Views/Cierre_Caja/Cierre_Caja.cshtml`, `Js/Cierre_Caja/Cierre_Caja.js`, `Cierre_Caja_Reglas.js`.

## Registro
- rev. 1 (13/12/2026): propuesta con 3 alternativas y 3 opciones para transferencias (T-A, T-B, T-C).
- rev. 2 (13/12/2026): **decisión del dueño**: las transferencias NO van a ciegas. Al generar, el total de transferencias llega precargado con lo cobrado por transferencia, porque ese pago lo valida un administrador (el personal interno no es juez y parte). Solo el efectivo sigue en conteo ciego. Se ajustan las secciones 1, 4, 5, 6.2, 6.3, 7, 11, 12 y las preguntas abiertas.

## 1. Historias cubiertas (comentarios del dueño)

| # | Problema | Causa en la pantalla actual |
|---|---|---|
| D1 | Antes de Generar, SISTEMA y CAJA muestran «RD$ 0.00» | Las tarjetas `#lblTotalSistema/Entregado/Diferencia` traen `RD$ 0.00` fijo en el HTML; el modo `vacio` no tiene presentación propia |
| D2 | No hay dónde contar por denominación | Solo existe el campo libre `txtEfectivoFisico_Cierre_Caja`; el desglose quedó fuera del #136 parte 1 |
| D3 | El flujo no es evidente | Fecha, Generar, Retiro, Imprimir y Guardar en la misma fila; el conteo está a media página; la «Lectura Teórica» compite con el conteo |
| D4 | «Transferencias Validadas» se escribe a mano | Hoy el servidor no envía las transferencias antes de confirmar (regla 1 del #136). **Resuelto por el dueño (rev. 2): el total llega precargado; solo el efectivo es ciego** |

Sin spec formal: propuesta de rediseño. Las reglas del conteo ciego (#136 partes 1 y 4, v2.15.x) se mantienen para el **efectivo**; para transferencias cambian según la sección 4.

## 2. Recomendación y justificación de stack visual

Proyecto existente con design system de hecho: **Bootstrap 5 + jQuery + SweetAlert + Font Awesome** (Razor). Se respeta; no se proponen librerías nuevas.

- Componentes: `card`, `list-group`, `badge`, `collapse`, `table-sm`, `input-group`, `btn`, `position-sticky`, `offcanvas`. Clase existente `cc-t44` para 44 px.
- Iconos Font Awesome ya cargados (`fa-calendar-alt`, `fa-coins`, `fa-building-columns`, `fa-clipboard-check`, `fa-eye-slash`, `fa-lock`, `fa-scale-balanced`, `fa-money-bill-transfer`, `fa-save`, `fa-circle-check`, `fa-user-shield`).
- Gráficos: no hacen falta (pantalla operativa). La comparación Contado / Sistema es una tabla de 3 filas con chips de diferencia.

## 3. Flujo de usuario y arquitectura de pantalla

Flujo objetivo: **1 Fecha → 2 Contar efectivo → 3 Revisar transferencias (precargadas) → 4 Confirmar conteo → 5 Resultado y retiros → 6 Guardar cierre**.

| Estado | Condición | Qué se ve |
|---|---|---|
| E0 Antes de generar | `modo = vacio` | Guía de pasos; montos con «—» y «Elija la fecha». Nunca «RD$ 0.00» |
| E0b Sin facturas | Generar con 0 facturas | «No hay facturas recibidas el dd/mm/aaaa. No hay nada que cerrar.» + «Elegir otra fecha» |
| E1 Conteo pendiente | `ciego = true` | Efectivo a ciegas (contador); **transferencias ya con su total precargado y su lista**; efectivo del sistema y diferencia con candado |
| E2 Revelado | `ciego = false`, sin cierre válido | Comparativa Contado / Sistema / Diferencia; Corregir conteo; retiros con disponible; Guardar |
| E3 Guardado | `vigente` (modo `vista`) | Resumen de solo lectura + aviso del cierre existente (#122) |
| E4 Rehacer | `modo = rehacer` | Franja amarilla existente; efectivo editable con «los cambios quedan registrados» |

### Paso 1 automático (resuelve D1)
- La fecha abre con **hoy** y **genera sola** al cargar y al elegir otra fecha (antirrebote 300 ms). «Generar» pasa a **«Actualizar»** (`fa-rotate`) para recalcular tras una recepción tardía o un retiro.
- Mientras carga: esqueleto (`placeholder-glow`), no cifras.

### Camino de error por paso
- Fecha futura / más de 31 días / sin permiso: mensaje del servidor en `#ccEstado` y pasos 2-6 bloqueados.
- Paso 2: cantidad no entera o negativa → `is-invalid` y «Escriba una cantidad entera (0 o más)».
- Paso 3: si la lista no carga → «No se pudo cargar la lista de transferencias» + Reintentar; Confirmar queda bloqueado (sin total de transferencias no se confirma).
- Paso 4: `CONTEO_YA_CONFIRMADO`, `MONTO_INVALIDO`, sin facturas → `#ccConteoError` (role=alert).
- Paso 6: faltante de efectivo o primer conteo con diferencia → observación (10-500) y modal de autorización existente.

## 4. Transferencias frente al conteo ciego — DECIDIDO por el dueño (rev. 2)

**Decisión:** las transferencias **no** van a ciegas. Al generar, el campo de transferencias llega **precargado** con la suma de lo cobrado por transferencia en la fecha. Motivo del dueño: en ese medio de pago el personal interno no es juez y parte; la validación la hace un administrador contra el banco. **Solo el efectivo** sigue en conteo ciego.

Consecuencias de diseño:
1. **Campo de transferencias en solo lectura** para el cajero (icono `fa-lock` + «Lo valida un administrador»). Se descartan las opciones T-A (marcar vouchers) y T-B (teclear cada voucher) de la rev. 1 como mecanismo de conteo.
2. **Lista una a una como detalle** (se mantiene porque aporta trazabilidad sin costo para el cajero): plegable «Ver las N transferencias» con orden, mensajero, hora y monto. Sin casillas en esta versión. Si más adelante el administrador quiere dejar constancia por voucher, se añade un estado «Validada por administrador» por fila (pregunta abierta 1).
3. **Qué se revela y qué no.** Antes de confirmar el cajero ve: cantidades (como hoy), total de transferencias y su lista. **Sigue oculto**: efectivo esperado, total cobrado del sistema, total esperado (efectivo + transferencia), diferencia, lectura teórica en dinero, «Dinero de los mensajeros» en dinero y disponible de retiros. El servidor no debe enviar el total cobrado ni el total esperado mientras la fecha esté a ciegas: con ese total y el de transferencias el efectivo esperado sería una resta.
4. **Diferencia.** Como lo contado en transferencias = lo esperado, la diferencia del primer conteo pasa a ser, en la práctica, la del efectivo. La regla v2 (primer conteo con diferencia → supervisor) no cambia.
5. **Integridad.** El servidor toma su propio total de transferencias al confirmar, corregir y guardar; no confía en el valor enviado por el navegador (si difiere, se usa el del servidor).
6. **Riesgo a aceptar.** El monto de cada transferencia, sumado al «efectivo entregado» de las recepciones (ya visible y aceptado el 13/12/2026), da algo más de información del día; no revela por sí solo el efectivo esperado mientras el total cobrado siga oculto.
7. **Torre de control.** Por coherencia, `TRANSFERENCIA_HOY` podría dejar de ocultarse; `EFECTIVO_HOY` y `RECIBIDO_AYER` siguen ocultos (pregunta abierta 2).

## 5. Alternativas de estructura

Comunes a las tres: **Contador de denominaciones** (6.1), **Transferencias precargadas con su lista** (6.2), **Resumen** (6.3), retiros del #130 y avisos del #122 sin cambios funcionales. Encabezado común: título + fecha + «Actualizar» + Retiro e Imprimir (en «Más» en móvil).

### Alternativa A — Asistente por pasos (wizard)

Un paso visible a la vez, «Paso N de 6», Atrás / Siguiente al pie.

Escritorio:
```
┌──────────────────────────────────────────────────────────────────────────┐
│ Cierre de caja · [📅 13/12/2026 ▾] [⟳ Actualizar]              [Más ▾]   │
│ (1 Fecha)─(2 Efectivo)─(3 Transferencias)─(4 Confirmar)─(5 Resultado)─(6 Guardar) │
├──────────────────────────────────────────────────────────────────────────┤
│ PASO 2 · Cuente el efectivo                                              │
│ ┌ Billetes ─────────────────────┐ ┌ Monedas ─────────────────┐           │
│ │ 2,000 × [  3 ] =  6,000.00    │ │ 25 × [ 4 ] = 100.00      │           │
│ │ 1,000 × [ 12 ] = 12,000.00    │ │ 10 × [ 0 ] =   0.00      │           │
│ │   500 × [  7 ] =  3,500.00    │ │  5 × [ 3 ] =  15.00      │           │
│ │   200 · 100 · 50 …            │ │  1 × [ 8 ] =   8.00      │           │
│ └───────────────────────────────┘ └──────────────────────────┘           │
│ Efectivo contado: RD$ 21,623.00                                          │
│                                            [← Atrás]  [Siguiente →]      │
└──────────────────────────────────────────────────────────────────────────┘
PASO 3 · Transferencias
  Total de transferencias  RD$ 8,450.00  🔒 Lo valida un administrador
  [Ver las 9 transferencias ▾]  (orden · mensajero · hora · monto)
```
- E0: solo Paso 1 («Generando…»); con facturas avanza solo al Paso 2.
- E1: Paso 2 contador; Paso 3 informativo (se pasa con «Siguiente»); Paso 4 resumen (efectivo contado, transferencias precargadas, total) + «Confirmar conteo».
- E2: Paso 5 comparativa y retiros; Paso 6 observación y «Guardar e imprimir».
- E3: resumen del cierre guardado.
- Móvil: «Paso 2 de 6 · Efectivo» con barra de progreso; Atrás/Siguiente fijos al pie (44 px).

Pros: guía máxima. Contras: el Paso 3 queda casi vacío (ya no hay acción del cajero), oculta contexto, encaja mal con Ver/Rehacer, más reescritura.

### Alternativa B — Página única con secciones numeradas + resumen fijo (RECOMENDADA)

Secciones apiladas en orden con número y estado (Pendiente / Hecho / Bloqueado); se desbloquean al completar la anterior. Panel de resumen siempre visible.

Escritorio (≥ 992 px), `col-lg-8` secciones + `col-lg-4` resumen `position-sticky`:
```
┌──────────────────────────────────────────────┬──────────────────────────────┐
│ Cierre de caja y cuadre diario               │                              │
│ [📅 Fecha de recepción 13/12/2026 ▾] [⟳ Actualizar]    [Retiro] [Imprimir]   │
├──────────────────────────────────────────────┼──────────────────────────────┤
│ ① Fecha                         ✔ Hecho      │ RESUMEN DEL CIERRE           │
│   42 facturas · 3 mensajeros · 5 recepciones │ ──────────────────────────── │
│   2 de días anteriores [Ver]                 │ Efectivo                     │
├──────────────────────────────────────────────┤  Contado   RD$ 21,623.00     │
│ ② Contar efectivo               ● En curso   │  Sistema   🔒 al confirmar    │
│   [Por denominación] [Escribir total]        │ Transferencias               │
│   Contador de denominaciones (6.1)           │  RD$ 8,450.00 (9) 🔒 admin    │
│   Efectivo contado  RD$ 21,623.00            │ ──────────────────────────── │
├──────────────────────────────────────────────┤ Total contado RD$ 30,073.00  │
│ ③ Transferencias                ✔ Precargado │ Diferencia  🔒 al confirmar   │
│   Total RD$ 8,450.00 · 9 cobros              │ ──────────────────────────── │
│   🔒 Lo valida un administrador               │ Retiros del día: 1           │
│   [Ver las 9 transferencias ▾]               │  RD$ 5,000.00 (registrados)  │
├──────────────────────────────────────────────┤                              │
│ ④ Confirmar conteo de efectivo  ○ Listo      │ [Confirmar conteo]           │
│   [Confirmar conteo]                         │                              │
├──────────────────────────────────────────────┤                              │
│ ⑤ Resultado y retiros           🔒 Bloqueado  │                              │
├──────────────────────────────────────────────┤                              │
│ ⑥ Guardar cierre                🔒 Bloqueado  │                              │
└──────────────────────────────────────────────┴──────────────────────────────┘
```

Estados:
- **E0 Antes de generar** (lo que tarda la carga automática): esqueletos; resumen con «—» y «Elija la fecha de recepción para empezar». Si falla: «No se pudo cargar la fecha» + «Reintentar».
- **E0b Sin facturas**: ① con estado vacío; ②-⑥ ocultas; resumen «Nada que cerrar».
- **E1 Conteo pendiente**: ② editable; ③ ya «Precargado» con total, cantidad y lista plegable (solo lectura); ④ se habilita cuando ② tiene total (0 pide confirmación «¿No hay efectivo?»). Resumen: efectivo contado en vivo, efectivo del sistema y diferencia con candado, transferencias con su monto.
- **E2 Revelado**: ② pasa a «Hecho» con «Corregir conteo» (abre el contador con el aviso «el cambio queda registrado»). ⑤ comparativa (6.4), primer conteo y correcciones, «Dinero de los mensajeros» plegable, retiros con disponible. ⑥ observación (obligatoria con faltante o primer conteo con diferencia) y «Guardar e imprimir» / «Guardar con autorización». Resumen: Contado / Sistema / Diferencia con chip.
- **E3 Guardado**: franja verde «Cierre guardado por X el dd/mm hh:mm» + aviso del #122. Secciones plegadas en solo lectura.
- **E4 Rehacer**: franja amarilla; ② editable; ③ recalculada con los datos actuales; ⑥ «Guardar cambios».

Móvil (< 576 px): una columna; barra inferior fija (64 px) con «Efectivo RD$ 21,623.00 · Transf. RD$ 8,450.00» y el botón del paso actual; al tocarla abre el resumen completo en `offcanvas-bottom`.
```
┌──────────────────────────────┐
│ Cierre de caja               │
│ [📅 13/12/2026 ▾]  [⟳]  [⋯]  │
│ ① Fecha ✔  42 facturas       │
│ ② Contar efectivo ●          │
│  2,000  [−][ 3 ][+]  6,000   │
│  1,000  [−][12 ][+] 12,000   │
│  …                           │
│ ③ Transferencias ✔           │
│  RD$ 8,450.00 · 9  🔒 admin   │
│  [Ver las 9 ▾]               │
│ ④ ⑤ ⑥                         │
├──────────────────────────────┤
│ Efectivo 21,623 · Transf 8,450│
│           [Confirmar conteo] │
└──────────────────────────────┘
```
Tablet (576-991 px): una columna; resumen como tarjeta arriba de ②.

Pros: flujo visible de principio a fin, contexto permanente, conserva los bloques actuales reordenados, encaja con Ver/Rehacer, menor reescritura. Con la decisión del dueño, ③ es una sección corta que no frena. Contras: página larga en móvil (mitigado con plegables y barra inferior).

### Alternativa C — Comparativo de dos columnas «Mi conteo | Sistema»

Izquierda: el conteo (contador de efectivo). Derecha: el sistema, con **transferencias visibles** y efectivo con candado; al confirmar se abre el efectivo frente a lo contado.

```
┌───────────────────────────────────────────────────────────────────────┐
│ [📅 13/12/2026 ▾] [⟳ Actualizar]                     [Retiro][Imprimir] │
├───────────────────────────────────┬───────────────────────────────────┤
│ MI CONTEO DE EFECTIVO             │ SISTEMA                           │
│  … contador de denominaciones …   │ Efectivo esperado   🔒             │
│  Efectivo contado RD$ 21,623.00   │  Se revela al confirmar            │
│                                   │ Transferencias  RD$ 8,450.00  (9)  │
│ [Confirmar conteo]                │  🔒 admin  [Ver detalle ▾]          │
├───────────────────────────────────┴───────────────────────────────────┤
│ Retiros del día · Observación · [Guardar e imprimir] (bloqueado)       │
└───────────────────────────────────────────────────────────────────────┘
```
E2: la derecha muestra el efectivo esperado y, entre columnas, el chip de diferencia. Móvil: pestañas «Mi conteo / Sistema».

Pros: comparación muy clara; cambio pequeño respecto a hoy. Contras: el orden de pasos no queda explícito (D3 a medias); en móvil se pierde la comparación.

### Recomendación

**Alternativa B**, con la comparativa fila a fila de C en la sección ⑤ y en el resumen de E2. Transferencias: **total precargado de solo lectura + lista una a una plegable como detalle** (decisión del dueño).

## 6. Especificación de componentes ricos

### 6.1 Contador de denominaciones (sección ②)
- Conmutador `btn-group`: «Por denominación» (por defecto) / «Escribir total» (campo actual, para conteo con máquina; pregunta abierta 3).
- Tabla `table-sm` en dos grupos: **Billetes** 2,000 · 1,000 · 500 · 200 · 100 · 50; **Monedas** 25 · 10 · 5 · 1.
- Fila: `<th scope="row">RD$ 2,000</th>`, botones − / + de 44×44 (`btn-outline-secondary cc-t44`, `aria-label="Quitar un billete de 2,000"`), cantidad `inputmode="numeric"` entera 0-99,999 con etiqueta `visually-hidden`, subtotal a la derecha con `tabular-nums`.
- Filas en 0 atenuadas (`text-body-secondary`); con valor en `fw-bold`.
- Pie: «Efectivo contado RD$ 21,623.00» (`fs-5 fw-bold`, `aria-live="polite"` con antirrebote). Alimenta `txtEfectivoFisico_Cierre_Caja` (readonly en modo denominación).
- Teclado: Enter pasa a la fila siguiente; flechas ±1 con el foco en el campo. «Limpiar conteo» con confirmación.
- Tras confirmar: solo lectura y plegada («Ver desglose»); se reabre con «Corregir conteo».
- Ticket 80 mm: líneas «2,000 x 3 = 6,000.00» solo de denominaciones con cantidad (si se persiste).

### 6.2 Transferencias precargadas (sección ③)
- Cabecera de la sección: «Transferencias · RD$ 8,450.00 · 9 cobros», insignia `bg-success-subtle text-success-emphasis` «Precargado», texto `small` con `fa-user-shield` «Lo valida un administrador».
- Campo `txtTransferenciaFisica_Cierre_Caja` en **solo lectura** (`readonly`, `aria-readonly="true"`, fondo `bg-light`), con el total del servidor; se recalcula con «Actualizar».
- Plegable «Ver las 9 transferencias»: `table-sm` (escritorio) / `list-group` (móvil). Columnas: N.º de orden (`fw-bold`), mensajero, hora de recepción (`small text-body-secondary`), monto (`tabular-nums`, derecha). Pie con el total. Filtro por mensajero si hay más de 10.
- Sin transferencias: «No hay cobros por transferencia en esta fecha.» y total RD$ 0.00 (aquí el cero es real, no un marcador).
- Opcional futuro: columna «Validada por administrador» (casilla solo para administradores) si el dueño quiere constancia por voucher.

### 6.3 Resumen del cierre (panel fijo / barra inferior)
- E1: Efectivo (Contado en vivo · Sistema 🔒), Transferencias (monto, cantidad, 🔒 admin), Total contado, Diferencia 🔒, Retiros del día (cantidad y monto escritos por personas).
- E2: tabla Efectivo / Transferencias / Total × Contado / Sistema / Diferencia. Transferencias muestra «Cuadra» por construcción.
- Chips: `bg-success-subtle text-success-emphasis` «Cuadra», `bg-danger-subtle text-danger-emphasis` «Faltante −RD$ 50.00», `bg-warning-subtle text-warning-emphasis` «Sobrante +RD$ 20.00»; siempre con texto y signo.
- Sustituye a las tarjetas SISTEMA / CAJA / DIFERENCIA y a `ccColCiego`.

### 6.4 Sección ⑤ Resultado y retiros
- Comparativa 6.3 en grande + «Primer conteo» y «Correcciones» (ya existen en `ccConteoInfo`).
- «Lectura del sistema» actual dentro de un `collapse` «Ver cómo se calcula».
- «Dinero de los mensajeros» y «Facturas de días anteriores» plegables.
- Lista de retiros del #130 con el disponible.

## 7. Estados de UI

| Elemento | Carga | Vacío | Error | Éxito | Deshabilitado |
|---|---|---|---|---|---|
| Fecha / Actualizar | «Actualizando…» + esqueleto | «No hay facturas recibidas el …» + «Elegir otra fecha» | Mensaje del servidor + Reintentar | ① «Hecho» con cantidades | En Rehacer (fecha fija) |
| ② Efectivo | — | Total 0 pide confirmación | Fila `is-invalid` + texto | Total en vivo | Readonly tras confirmar (hasta «Corregir») o con cierre guardado |
| ③ Transferencias | Esqueleto del total y 3 filas | «No hay cobros por transferencia» (RD$ 0.00) | «No se pudo cargar…» + Reintentar | «Precargado» con total y cantidad | Siempre solo lectura para el cajero |
| ④ Confirmar | «Confirmando…» | — | `#ccConteoError` role=alert | Pasa a E2, foco al título de ⑤ | Hasta que ② tenga total y ③ haya cargado |
| ⑤ Resultado | Esqueleto | — | Reintentar | Chip Cuadra / Faltante / Sobrante | 🔒 en E1 |
| ⑥ Guardar | «Guardando…» | — | 51138/51141/51190 con foco | Franja verde + impresión | 🔒 en E1; deshabilitado con conteo escrito distinto del vigente, desactualizado o fuera de plazo |

## 8. Design system aplicado

- No existe `design-system/<proyecto>/MASTER.md`. Se respeta el sistema de hecho (Bootstrap 5). La recomendación genérica del buscador (paleta oscura dorada, IBM Plex Sans) se descarta por contradecir la UI existente; no se persistió.
- Color (variables Bootstrap 5): `--bs-primary` #0d6efd (acción del paso actual), `success` / `-subtle` / `-text-emphasis` (hecho, cuadra, precargado), `danger-*` (faltante), `warning-*` (sobrante, Rehacer), `--bs-secondary-color` (atenuado), `bg-light` (sección bloqueada y campos de solo lectura).
- Tipografía: pila del sistema de Bootstrap; títulos `h2.h6 fw-bold`; montos `fw-bold tabular-nums`; total principal `fs-5`.
- Espaciado: `g-3` entre tarjetas, `p-3` en secciones, `mb-3` entre secciones.
- Radios y sombras: `card border-0 shadow-sm rounded`; borde de estado `border-start border-4` (primary en curso, success hecho, secondary bloqueado), patrón ya usado.
- Foco: `outline: 3px solid #0d6efd; outline-offset: 2px` en `:focus-visible`, extendido a − / +, plegables y casillas.

## 9. Checklist de accesibilidad WCAG 2.1 AA

- [ ] Contraste: `text-body-secondary` (#6c757d) sobre blanco 4.69:1; `*-text-emphasis` sobre `*-subtle` ≥ 4.5:1; blanco sobre `btn-primary` ≥ 4.5:1. Chips con texto.
- [ ] Áreas táctiles ≥ 44×44: `cc-t44` en botones, − / +, plegables.
- [ ] Foco visible en campos, botones y cabeceras de sección.
- [ ] Teclado: Tab en orden de pasos; Enter avanza de fila en el contador; Espacio/Enter abre plegables; Escape cierra offcanvas y modales; tras Confirmar el foco va al título de ⑤ (`tabindex="-1"`).
- [ ] Secciones anunciadas («Paso 3 de 6, Transferencias, precargado»); bloqueadas con `aria-disabled="true"` y texto.
- [ ] Campo de transferencias con `aria-readonly="true"` y `aria-describedby` hacia «Lo valida un administrador».
- [ ] Montos ocultos del efectivo: `<span aria-hidden="true">—</span><span class="visually-hidden">Se verá al confirmar el conteo</span>` (patrón aprobado en el #136).
- [ ] Totales en vivo `aria-live="polite"` con antirrebote; errores `role="alert"`.
- [ ] `prefers-reduced-motion` respetado.

## 10. Responsive

| Ancho | Estructura (Alt. B) |
|---|---|
| ≥ 1200 | 8/4; resumen fijo; contador con Billetes y Monedas lado a lado |
| 992-1199 | 8/4; contador en una tabla con dos grupos |
| 576-991 | Una columna; resumen como tarjeta arriba de ② |
| < 576 | Una columna; barra inferior fija con totales y botón del paso; Retiro e Imprimir en «Más»; tablas como `list-group` |

Nada se elimina en móvil.

## 11. Decisiones visuales para README

- **Pasos numerados**: el cierre se presenta en seis pasos que se desbloquean en orden, con un resumen siempre visible. Tras confirmar el conteo, el resumen muestra lo esperado y la diferencia.
- **Sin ceros engañosos**: la fecha se carga sola al abrir o cambiarla y, sin datos, los montos muestran «—» con su explicación. El efectivo del sistema aparece con candado hasta confirmar el conteo.
- **Conteo por denominación**: el efectivo se cuenta por billetes y monedas (2,000 a 1) y su suma es el efectivo contado.
- **Transferencias precargadas**: el total de transferencias llega ya calculado y en solo lectura porque lo valida un administrador. Su detalle una a una se puede desplegar.

## 12. Necesidades de datos para el arquitecto (y qué requiere backend o migración)

| Cambio | Solo frontend | Backend | Migración nueva |
|---|---|---|---|
| Auto-generar, «—» en E0, secciones numeradas, resumen fijo | Sí | No | No |
| Contador de denominaciones como calculadora (solo se envía el total) | Sí | No | No |
| **Transferencias precargadas (decisión del dueño)** | — | Generar a ciegas devuelve el total de transferencias de la fecha y su lista `[{orden, mensajero, horaRecepcion, monto}]`, **sin** total cobrado ni total esperado. Confirmar/Corregir/Guardar usan el total de transferencias del servidor (ignoran o rechazan uno distinto del navegador). Actualizar las pruebas del #136 que exigen que no viaje ningún monto a ciegas | Sí: `sp_Cierre_Caja_Generar_Ciego` y los SP de conteo se redefinen (en este proyecto los SP viven en migraciones), con referencia `.pre0NN.sql` y down |
| Torre de control con `TRANSFERENCIA_HOY` visible (si el dueño lo quiere) | — | `sp_Dashboard_Administrativo` | Sí (misma migración) |
| Persistir el desglose por denominación | — | Confirmar/Corregir/Guardar/Rehacer aceptan `denominaciones[{valor, cantidad}]`; el servidor valida suma = efectivo; Detalle e impresión lo devuelven | Sí: tabla inmutable ligada al conteo y a cada corrección |
| «Validada por administrador» por transferencia (opcional futuro) | — | Acción solo de administradores | Sí |

Datos por pantalla (sin contratos): estado de la fecha (ciego/revelado/guardado/rehacer); cantidades; retiros del día; total y lista de transferencias; conteo vigente, primer conteo y correcciones; desglose guardado (si se persiste); efectivo esperado y diferencia solo tras revelar.

La migración nueva debe tomar el siguiente número libre (la 039 ya está usada).

## Preguntas abiertas

1. ¿Se quiere constancia por voucher («Validada por administrador» por fila) o basta el total precargado con la lista informativa?
2. ¿La Torre de control muestra ya las transferencias de hoy (coherente con la decisión) manteniendo oculto el efectivo?
3. ¿Se permite «Escribir total» del efectivo o el conteo por denominación es obligatorio?
4. ¿Se guarda el desglose por denominación (ticket y auditoría, requiere migración) o es solo calculadora?
5. Retiros: un retiro registrado después de contar cambia el esperado y obliga a «Actualizar». ¿La sección ⑤ solo **revisa** los retiros del día (recomendado) y registrar uno nuevo sigue en «Retiro de efectivo»?
6. ¿Qué cobros entran en las transferencias precargadas: los recibidos en caja con medio transferencia de la fecha de recepción? En pagos mixtos, ¿solo la parte de transferencia? (Los pagos adelantados al comercio no son dinero de SLS.)
7. Si una transferencia precargada no aparece en el banco, ¿cómo se corrige? (¿anulando el cobro con el flujo existente, por el administrador, antes de guardar el cierre?)
8. ¿Se crea un `design-system/<proyecto>/MASTER.md` que formalice el Bootstrap actual?

## Trazabilidad

Buscador ui-ux-pro-max (`search.py`):
- `"stepper wizard progress steps" --domain ux` → «Progress Indicators: Step 2 of 4». Aplicado: secciones numeradas con estado y «Paso N de 6».
- `"empty state placeholder" --domain ux` → «Empty States»; «Active State». Aplicado: E0/E0b con mensaje y acción, «—» en lugar de 0.00, sección en curso destacada.
- `"fintech cash register reconciliation back office" --design-system -p "Cierre caja"` (sin `--persist`) → Minimalism & Swiss Style, paleta oscura dorada, IBM Plex Sans. Elegido solo el estilo; paleta y tipografía descartadas por el Bootstrap 5 existente.
- `"number input keyboard numeric" --domain ux` → «Mobile Keyboards: inputmode». Aplicado en las cantidades.
- `"checklist checkbox list form" --domain ux` → «Submit Feedback», «Form Labels». Aplicado: etiquetas reales y Confirmar con estado de carga y resultado.

Diseño UX listo para el arquitecto.

---
tipo: ux
proyecto: Smart Logic Solutions
feature: retiro-parcial-de-efectivo
estado: listo-para-arquitecto
fecha: 2026-12-12
issue: "#130"
tags: [Smart Logic Solutions, ux]
---

# UX - Retiro parcial de efectivo

Proyecto: [[Proyectos/Smart Logic Solutions/Inicio]] · Spec: [[GeboArt.Dev/Proyectos/Smart Logic Solutions/Specs/Spec - Retiro parcial de efectivo|Spec - Retiro parcial de efectivo]] (APROBADA) · Base: [[GeboArt.Dev/Proyectos/Smart Logic Solutions/UX/UX - Modificar cierre de caja con autorizacion|UX - Modificar cierre de caja con autorizacion]] · Issue #130

Código revisado (solo lectura, rama `development` en v2.12.0, árbol limpio): `Views/Cierre_Caja/Cierre_Caja.cshtml`, `Views/Cierre_Caja/Historial.cshtml`, `Js/Cierre_Caja/Cierre_Caja.js`, `Cierre_Caja_Autorizacion.js`, `Cierre_Caja_Ticket.js`, `Cierre_Caja_Impresion.js`, `Cierre_Caja_Historial.js`, `Cierre_Caja_Detalle.js`, `Cierre_Caja_Reglas.js`, `Js/Factura_Reporte/Conciliacion_Pago.js` y `Js/Dashboard/Dashboard.js` (`TC_Alertas`).

## 0. Decisiones del dueño aplicadas

| Decisión | Efecto en la UX |
|---|---|
| Tope = efectivo disponible (recibido hasta ahora − retiros VÁLIDOS de hoy) | El modal muestra «Efectivo disponible: RD$ X» antes de pedir nada. Si el monto lo supera, el error aparece en el campo Monto y **no hay botón para seguir**: el modal de autorización nunca se abre y no se gasta ningún intento |
| Sin fondo de caja | Ayuda fija bajo el disponible: «Solo cuenta el efectivo de las facturas recibidas hoy, menos los retiros ya hechos.» |
| Solo efectivo | Las transferencias del cierre no cambian. Los retiros solo restan del efectivo esperado |
| Destino variable | `select` con 3 opciones fijas, sin texto libre |
| Recibe interno o externo | Opción «Usuario interno / Persona externa». Externo pide nombre completo y documento, con cualquier destino |
| Cierre ya guardado | El retiro o la anulación pasan por el modo Rehacer existente y una sola autorización |
| Motivo | Opcional al registrar. Obligatorio (mínimo 10 caracteres) al anular y al rehacer |
| Torre de control | Solo un aviso por anulaciones, para administradores, durante 24 horas |

## 1. Historias cubiertas

| HU | Prioridad | Dónde |
|---|---|---|
| HU-1 Registrar con autorización | Must | §3.1, §3.3, §4.2 |
| HU-2 Contraseña incorrecta y bloqueo | Must | §3.3 (se reutiliza el modal único) |
| HU-3 Montos y datos inválidos | Must | §4.2.3 |
| HU-4 Bloqueo por superar el disponible | Must | §3.2 |
| HU-5 Comprobante y reimpresión | Must | §3.4, §4.4 |
| HU-6 El cierre descuenta los retiros | Must | §4.3 |
| HU-7 Retiro con el cierre guardado | Must | §3.6 |
| HU-8 Anular | Must | §3.5, §3.6 |
| HU-9 Solo fecha de hoy | Must | §4.2 (fecha no editable), §4.1 (sin botón en fechas pasadas) |
| HU-10 Concurrencia | Must | §3.3 (errores del servidor) |
| HU-11 Historial, ticket y Conciliación | Must | §3.7, §4.3, §4.5, §4.6 |
| HU-12 Acceso restringido | Must | §6 |
| HU-13 Notas de versión | Must | §10 |
| HU-14 Aviso en la Torre | Should | §4.7 |

## 2. Stack visual: recomendación y justificación

- **Se respeta el sistema visual ya adoptado, sin librerías nuevas.** Bootstrap 5.3, jQuery, Font Awesome 6, SweetAlert v1 (solo para «¿Descartar los cambios?», como ya hace el modo Rehacer) y los componentes del cierre de la 2.12.x.
- **Reutilización obligatoria:**
  - `CierreCajaAutorizacion.abrir(cfg)` para registrar, anular y rehacer. Se añaden dos variantes: `retiro` y `anular-retiro`.
  - `CierreCajaTicket` para el ticket del cierre y un render nuevo del comprobante del retiro con el mismo CSS (`.tk-*`).
  - `CierreCajaImpresion.elegir` para el ticket del cierre, sin cambios en sus opciones.
  - El modo Rehacer (`#ccRehacerFranja`, `Iniciar_Rehacer`, `Abrir_Autorizacion_Rehacer`) para el retiro o la anulación con el cierre guardado.
  - `CierreCajaDetalle` (pestaña Datos) para mostrar los retiros de un cierre guardado.
- **Formulario del retiro:** un modal de Bootstrap nuevo (`#ccRetModal`) con la misma estructura que `#ccAutModal`: `form` + `novalidate`, `invalid-feedback`, `cc-t44` y `cc-radio`. No se usa `swal` porque no atrapa el foco.
- **Lista de retiros:** una tabla HTML simple (`table table-sm`) dentro de una tarjeta, no DataTables. Son pocas filas al día; la paginación y el buscador de DataTables solo añadirían ruido.
- **Gráficos:** ninguno. Es un registro de control de dinero, y la información se lee mejor en cifras y en una tabla.
- **Iconos (FA6, ya cargado):**
  - `fa-money-bill-transfer`: retiro de efectivo (botón, tarjeta y aviso).
  - `fa-vault`: caja fuerte. `fa-building-columns`: depósito bancario. `fa-building`: oficina.
  - `fa-user-tie`: persona externa. `fa-print`: imprimir. `fa-ban`: anular. `fa-shield-halved`: autorización. `fa-rotate`: actualizar el disponible.

## 3. Flujos de usuario

Glosario: «hoy» es la fecha de República Dominicana que da el servidor. «Disponible» = efectivo de las facturas recibidas hoy hasta este momento − retiros VÁLIDOS de hoy.

### 3.1 Registrar un retiro (hoy, sin cierre guardado)

1. **Cierre de caja** → botón **«Retiro de efectivo»** de la barra superior. El botón siempre registra en la fecha de hoy, sea cual sea la fecha generada.
2. Se abre el modal R-FORM (§4.2) con el disponible ya calculado por el servidor. Mientras carga: «Calculando el efectivo disponible…».
3. El usuario completa:
   - Monto.
   - Entrega: viene con el usuario actual y se puede cambiar.
   - Recibe: Usuario interno con lista, o Persona externa con nombre y documento.
   - Destino.
   - Referencia y motivo, los dos opcionales.
4. **«Continuar»**: se valida en pantalla (§4.2.3).
   - Con errores: se marcan los campos, el foco va al primero y el modal sigue abierto.
   - Si el monto supera el disponible: se aplica el flujo §3.2.
5. Sin errores: R-FORM se oculta, conservando sus datos, y se abre el **modal único de autorización** en la variante `retiro` (§4.2.4), con el resumen del retiro.
6. **«Autorizar y registrar»**:
   - **Éxito:** se cierra el modal y aparece en `#ccEstado` el mensaje «Retiro N.º {n} registrado por RD$ {monto}.». La lista R-LISTA y el disponible se recargan, y se abre el diálogo R-IMPRIMIR (§3.4).
   - **Error:** se siguen las reglas de §3.3.
7. **Cancelar en la autorización** vuelve a R-FORM con todos los datos y el foco en «Continuar». **Cancelar en R-FORM** pide confirmación solo si se escribió algo: «¿Descartar el retiro? No se guardará nada.», con los botones [Seguir editando] y [Descartar].

### 3.2 Bloqueo por superar el disponible

- **Validación en vivo:** al escribir el monto (con 300 ms de espera) y al salir del campo, si el monto es mayor que el disponible mostrado:
  - el campo pasa a `is-invalid` y debajo aparece **«El retiro supera el efectivo disponible. Disponible: RD$ {disponible}»**;
  - el botón **«Continuar» se deshabilita** y lleva `aria-describedby` apuntando al error. No es un deshabilitado silencioso: la causa se lee junto al campo.
- Un monto **igual** al disponible se acepta.
- Con disponible RD$ 0.00, el bloque del disponible muestra además: «No hay efectivo disponible para retirar en este momento.». El formulario se puede llenar, pero cualquier monto mayor que 0 se bloquea.
- **Botón «Actualizar»** (`fa-rotate`, 44 px) junto al disponible: vuelve a pedirlo al servidor. Después de una recepción nueva, el bloqueo puede desaparecer sin cerrar el modal. Mientras se actualiza: «Actualizando…». Si falla: «No se pudo actualizar el disponible. Intente de nuevo.».
- **Bloqueo detectado por el servidor al guardar** (otro retiro simultáneo, HU-10): la autorización muestra en `role="alert"` el texto «El retiro supera el efectivo disponible. Disponible: RD$ {nuevo}».
  - El botón principal se sustituye por **«Corregir el monto»**. Ese botón cierra la autorización y vuelve a R-FORM con el disponible nuevo, el error ya marcado en Monto y el foco en ese campo.
  - En pantalla no se cuenta como intento fallido, igual que en el servidor.
- No existe ningún control para autorizar un retiro bloqueado, ni siquiera para administradores.

### 3.3 Autorización propia o de otra persona

Se reutiliza el modal único sin cambios de comportamiento.

- **Puede autorizarse a sí mismo** (permiso «Autorizar cierres de caja» o administrador, retiro de hoy): aparece «¿Quién autoriza?» con la opción **«Autorizo yo ({nombre})»** marcada. Solo se pide su contraseña.
- **No puede** (por ejemplo, Stiven): solo aparecen Usuario y Contraseña de quien autoriza, con la ayuda «Debe autorizar una persona con el permiso "Autorizar cierres de caja".».
- La ayuda de seguridad cambia a: «Por seguridad, si la contraseña falla 5 veces seguidas, ese usuario no podrá autorizar cierres ni retiros durante 15 minutos.» El contador se comparte. Ver D-R3.
- **Errores del servidor**, en la caja `role="alert"` del modal. Al fallar se borra solo la contraseña.

| Caso | Texto | Acción en el modal |
|---|---|---|
| Credenciales, permiso o usuario inactivo | «Autorización no válida. Revise el usuario y la contraseña.» | Foco en la contraseña |
| Bloqueo | «Demasiados intentos fallidos con este usuario. Espere 15 minutos o pida a otra persona que autorice.» | Botón deshabilitado mientras no cambie de autorizador |
| Supera el disponible | «El retiro supera el efectivo disponible. Disponible: RD$ {X}» | Botón «Corregir el monto» (§3.2) |
| El cierre se guardó mientras tanto | «El cierre del día ya fue guardado por {usuario} a las {HH:mm}; para registrar un retiro, rehaga el cierre.» | Botón «Ir al cierre de hoy»: cierra el modal, genera hoy y pone el foco en el aviso B-EXISTE |
| Fecha distinta de hoy (cambio de día o llamada directa) | «Los retiros solo se registran con la fecha de hoy.» | Botón «Volver al formulario»: recarga el disponible del día nuevo |
| Monto o datos inválidos (servidor) | «Ingrese un monto mayor que RD$ 0.00 con hasta 2 decimales.» o el dato que falte | Botón «Volver al formulario» |
| Sin permiso | «No tiene permiso para hacer esto. Pida acceso a un administrador.» | Final, foco en Cancelar |
| Red | «No se pudo conectar con el servidor. Intente de nuevo.» | Reintentar con el mismo botón |

### 3.4 Comprobante de 80 mm y reimpresión

- **Tras registrar**, se abre el diálogo R-IMPRIMIR (Bootstrap, pequeño):
  - Título «Retiro N.º {n} registrado» y el texto «Imprima el comprobante para que lo firmen quien entrega y quien recibe.»
  - Botones [Ahora no] y [🖨 Imprimir comprobante]. El foco inicial va a «Imprimir comprobante».
  - Es el original: sin marca.
- **Reimpresión** desde R-LISTA (botón «Reimprimir» de cada fila):
  - Retiro VÁLIDO: sale con la marca **COPIA** (recuadro de 1 px, 16 px, negrita) arriba y la línea «Reimpreso el {fecha} {hora} por {usuario}».
  - Retiro ANULADO: sale con la marca **ANULADO** (recuadro de 3 px, 22 px, la misma que en el cierre), arriba y repetida al pie, con «Anulado el {fecha} {hora}», «Anuló: {nombre} · Autorizó: {nombre}» y «Motivo: {motivo}». Si un anulado se reimprime, lleva solo ANULADO, no COPIA. Ver D-R6.
  - Cada reimpresión queda registrada: se avisa al servidor antes de abrir la ventana de impresión.
- Errores: «No se pudo preparar el comprobante. Intente de nuevo.» (`Global.notificar_error`, título «No se pudo imprimir»).

### 3.5 Anular un retiro (fecha sin cierre guardado)

1. R-LISTA → **«Anular»** en la fila. Solo aparece si el retiro es VÁLIDO, está dentro del plazo y el usuario tiene «Cierre de caja».
2. Se abre el modal único en la variante `anular-retiro` (peligro, icono y botón rojos):
   - Título: «Anular el retiro N.º {n}».
   - Subtítulo: «Retiro del {fecha} · {Hoy | Día anterior}».
   - Advertencia: «El retiro N.º {n} de RD$ {monto} quedará ANULADO y su monto vuelve al efectivo disponible. Esta acción no se puede deshacer.»
   - Motivo obligatorio: etiqueta «Motivo de la anulación», marcador «Ej.: Monto digitado con un cero de más», contador «Mínimo 10 caracteres · n / 500».
   - Botón «Anular retiro».
   - Ayuda en un día anterior: «Para un día anterior autoriza un administrador.». «Autorizo yo» solo aparece para administradores.
3. **Éxito:**
   - Mensaje «Retiro N.º {n} anulado. Su monto vuelve al efectivo disponible.»
   - R-LISTA se recarga y la fila queda con la insignia «Anulado».
   - El foco va al título de R-LISTA.
4. **Errores:** los de §3.3, más «Este retiro ya fue anulado por {usuario} a las {HH:mm}.», con el botón «Actualizar la lista».
5. **Fuera de plazo** (más de 31 días): no hay botón Anular, y bajo la tabla aparece la nota «Los retiros de más de 31 días ya no se pueden anular.».

### 3.6 Con el cierre ya guardado: rehacer en la misma operación

Se reutiliza el modo Rehacer de la 2.12.x. El retiro nuevo, o la anulación, viaja como **cambio pendiente** del rehecho.

**Registrar (HU-7)**
1. «Retiro de efectivo» con cierre VÁLIDO hoy. R-FORM se abre con el aviso superior `alert-warning` (R-CERRADO): «El cierre de hoy ya está guardado. Para registrar un retiro, rehaga el cierre con autorización.» y «Cierre N.º {id} · guardado por {usuario} a las {HH:mm}.».
2. El botón principal pasa a **«Registrar retiro y rehacer el cierre»**. El tope de §3.2 se aplica igual.
3. Al pulsarlo:
   - se valida;
   - R-FORM se cierra;
   - la pantalla entra en **modo Rehacer** del cierre de hoy, con la franja R-MODO, cuyo texto añade: «Incluye un retiro nuevo de RD$ {monto} que se guardará junto con el cierre.»;
   - R-LISTA muestra una fila provisional con la insignia «Pendiente · se guarda con el cierre» (`bg-warning-subtle text-warning-emphasis`, icono `fa-hourglass-half`) y sin acciones;
   - el efectivo esperado se recalcula con ese retiro;
   - el foco va al título de la franja.
4. El usuario ajusta lo contado → **«Guardar cambios»** → modal único en la variante `rehacer`:
   - Título: «Autorizar retiro y cambio del cierre N.º {id}».
   - Resumen antes/después: añade la fila «Retiros del día», por ejemplo «0 — RD$ 0.00» → «1 — RD$ 25,000.00», y la fila «Efectivo esperado».
   - Motivo obligatorio: «Motivo del cambio».
   - Botón «Autorizar y guardar».
5. **Éxito:**
   - Mensaje «Retiro N.º {n} registrado y cierre N.º {nuevo} guardado. Reemplaza al N.º {viejo}.»
   - Diálogo R-IMPRIMIR con dos botones: [🖨 Comprobante del retiro] y [🖨 Cierre N.º {nuevo}]. El segundo abre el diálogo «Imprimir cierre» existente. Cada botón queda marcado «Impreso ✓» después de usarse, y el diálogo se cierra con [Listo].
6. **Fallos:** no se guarda nada. Errores de §3.3 y de la UX del #122 (datos cambiados → «Volver a generar»).
   - Si se supera el disponible, el botón «Corregir el monto» sale del modo Rehacer y vuelve a abrir R-FORM con los datos del retiro.
7. **«Cancelar»** en la franja: «¿Descartar los cambios? El cierre N.º {id} queda como estaba y el retiro no se registra.» Se descartan el cierre y el retiro pendiente.

**Anular (HU-8)**
1. «Anular» en un retiro de una fecha con cierre VÁLIDO → diálogo breve R-ANULAR-CERRADO (Bootstrap):
   - Título: «Anular el retiro N.º {n}».
   - Texto: «El cierre N.º {id} del {fecha} ya está guardado. Para anular este retiro hay que rehacer el cierre con autorización.»
   - Botones [Cancelar] y [⊘ Anular retiro y rehacer el cierre] (`btn-danger`).
2. Se entra en el modo Rehacer de esa fecha:
   - La franja dice «Rehaciendo el cierre N.º {id} del {fecha} · Se anulará el retiro N.º {n} de RD$ {monto}.».
   - La fila del retiro en R-LISTA lleva la insignia «Se anulará» (`bg-danger-subtle text-danger-emphasis`, `fa-ban`).
   - El esperado se recalcula sin ese retiro.
3. **«Guardar cambios»** → modal `rehacer`:
   - Título: «Autorizar anulación del retiro N.º {n} y cambio del cierre N.º {id}».
   - Advertencia: «El retiro N.º {n} quedará ANULADO.»
   - Motivo obligatorio: «Motivo de la anulación y del cambio».
   - Una sola autorización. En un día anterior, autoriza un administrador.
4. **Éxito:** «Retiro N.º {n} anulado y cierre N.º {nuevo} guardado. Reemplaza al N.º {viejo}.», y luego R-IMPRIMIR con el ticket del cierre nuevo.

**Cierre anulado sin reemplazo:** se comporta como un día sin cierre (§3.1 y §3.5).

### 3.7 Ver los retiros en el resto de pantallas

| Dónde | Qué ve el usuario |
|---|---|
| Cierre de caja: R-LISTA | Lista de la fecha del campo «Fecha de recepción». Al entrar se carga la de hoy, sin pulsar Generar. Muestra los VÁLIDOS y los ANULADOS (§4.1) |
| Cierre de caja: indicadores y Lectura Teórica | Bloque «Retiros del día» y el efectivo esperado neto (§4.3) |
| Historial: tabla | Columna nueva «Retiros»: «2 · RD$ 70,000.00»; «0 · RD$ 0.00» en cierres anteriores a esta versión |
| Historial: Detalle → Datos | «Retiros del día: 2 — RD$ 70,000.00» y la tabla Hora / N.º / Monto con los datos guardados con el cierre (§4.5) |
| Ticket del cierre | Sección «Retiros del día» (§4.4.2) |
| Conciliación de pagos | Columna e indicador «Retiros» (§4.6) |
| Torre de control | Solo el aviso de anulaciones (§4.7) |

## 4. Pantallas y componentes

### 4.1 Cierre de caja: barra superior y lista de retiros (R-LISTA)

**Barra superior (escritorio ≥ 992 px).** Se añade un botón antes de Imprimir:

```
┌───────────────────────────────────────────────────────────────────────────────────────────────┐
│ [Fecha de recepción 12/12/2026 📅] [⟳ Generar]   [💸 Retiro de efectivo] [🖨 Imprimir] [💾 Guardar e imprimir] │
└───────────────────────────────────────────────────────────────────────────────────────────────┘
```

- Clase: `btn btn-outline-success fw-bold cc-t44`, icono `fa-money-bill-transfer`. Solo se muestra si el usuario tiene «Cierre de caja». Si no lo tiene, nunca llega a la pantalla.
- Se deshabilita durante el modo Rehacer (con `title`: «Termine o cancele el rehecho del cierre antes de registrar otro retiro.»). En los demás casos siempre está habilitado.

**Tarjeta R-LISTA.** Va entre los indicadores y la fila «Desglose / Lectura Teórica», a ancho completo:

```
┌ 💸 Retiros de efectivo · Hoy 12/12/2026 ─────────────────────────────────────────────────────────┐
│ Retiros del día: 2 — RD$ 70,000.00          Efectivo disponible: RD$ 4,500.00  [⟳ Actualizar]   │
│                                             Calculado a las 3:42 p. m.                            │
│ ─────────────────────────────────────────────────────────────────────────────────────────────── │
│ N.º  Hora      Monto           Destino            Entrega   Recibe                Autorizó  Estado    Acciones          │
│ 1    10:15 am  RD$ 40,000.00   🔒 Caja fuerte      Stiven    Kelvin                Kelvin    [Válido]  [🖨 Reimprimir] [⊘ Anular] │
│ 2    2:30 pm   RD$ 30,000.00   🏛 Depósito banc.   Kelvin    Juan Pérez (externo)  Kelvin    [Válido]  [🖨 Reimprimir] [⊘ Anular] │
│                                 Ref.: 88812                  Doc. ••••5678                                                      │
│ 3    3:05 pm   RD$ 5,000.00    🏢 Oficina          Stiven    GeboArt               GeboArt   [Anulado] [🖨 Reimprimir]          │
│      (gris)    Anulado por GeboArt a las 3:20 pm · Motivo: «Monto digitado con un cero de más»                                   │
│ ─────────────────────────────────────────────────────────────────────────────────────────────── │
│ Total válido: 2 retiros · RD$ 70,000.00          (los anulados no se suman)                      │
└────────────────────────────────────────────────────────────────────────────────────────────────┘
```

- **Título:** `h2.h6 fw-bold`, con `id="ccRetTitulo"` y `tabindex="-1"` para recibir el foco.
  - Fecha de hoy: «Retiros de efectivo · Hoy {fecha}».
  - Otra fecha: «Retiros de efectivo · {fecha}».
- **El disponible solo se muestra con la fecha de hoy.**
  - En un día anterior, en su lugar va `small text-body-secondary`: «Los retiros solo se registran con la fecha de hoy.»
  - El valor va en `span role="status" aria-atomic="true"`. Al actualizarlo se anuncia «Efectivo disponible: RD$ X».
- **Fila:**
  - Montos alineados a la derecha.
  - Destino con icono decorativo y texto. Referencia en `small` debajo, si existe.
  - Externo: «{nombre} (externo)» y, debajo, «Doc. ••••{últimos 4}». Ver D-R7.
- **Fila anulada:**
  - Fondo blanco y montos en `text-body-secondary` (sin tachado).
  - Insignia `bg-danger-subtle text-danger-emphasis` «Anulado».
  - Línea de detalle con quién anuló, la hora y el motivo.
- **Insignia de un retiro válido:** `bg-success-subtle text-success-emphasis` «Válido».
- **Acciones:**
  - `btn btn-outline-dark cc-t44` «Reimprimir».
  - `btn btn-outline-danger cc-t44` «Anular». Solo en retiros VÁLIDOS dentro del plazo. En días anteriores lo ven todos (pueden pedir la autorización a un administrador), igual que en el #122.
- **Total válido:** pie de la tarjeta, en negrita.
- **Estados (textos exactos):**

| Estado | Texto |
|---|---|
| Cargando | «Cargando retiros…» con un spinner (`role="status"`) |
| Vacío (hoy) | «Todavía no hay retiros hoy. Use «Retiro de efectivo» para sacar dinero de la caja.» |
| Vacío (otra fecha) | «No hubo retiros el {fecha}.» |
| Error | «No se pudieron cargar los retiros. Intente de nuevo.» + [Reintentar] |
| Sin permiso | «No tiene permiso para hacer esto. Pida acceso a un administrador.» |

### 4.2 Modal «Retiro de efectivo» (R-FORM)

#### 4.2.1 Mockup

```
┌──────────────────────────────────────────────────────────────────┐
│               ┌────┐                                           ✕ │
│               │ 💸 │  (bg-success-subtle text-success-emphasis)  │
│               └────┘                                             │
│               Retiro de efectivo                                 │ ← h5#ccRetTitulo
│        Fecha: hoy, 12/12/2026 · la hora se registra al guardar   │
│ ┌ R-CERRADO (solo con cierre guardado, alert-warning) ─────────┐ │
│ │ ⚠ El cierre de hoy ya está guardado. Para registrar un        │ │
│ │   retiro, rehaga el cierre con autorización.                  │ │
│ │   Cierre N.º 1240 · guardado por Stiven a las 6:05 p. m.      │ │
│ └───────────────────────────────────────────────────────────────┘ │
│ ┌ Disponible (bg-body-tertiary, borde 1px) ─────────────────────┐ │
│ │ EFECTIVO DISPONIBLE                                [⟳ Actualizar]│
│ │ RD$ 10,000.00                       (h4 fw-bold)              │ │
│ │ Calculado a las 3:42 p. m. Solo cuenta el efectivo de las     │ │
│ │ facturas recibidas hoy, menos los retiros ya hechos.          │ │
│ └───────────────────────────────────────────────────────────────┘ │
│ MONTO A RETIRAR *                                                │
│ [RD$][ 15,000.00                                            ]    │
│ ⚠ El retiro supera el efectivo disponible. Disponible: RD$ 10,000.00│
│                                                                  │
│ ENTREGA *                                                        │
│ [ Stiven (usted)                                         ▾ ]     │
│ ¿QUIÉN RECIBE? *                                                 │
│ (•) Usuario interno   ( ) Persona externa                        │
│ [ Elija un usuario                                       ▾ ]     │
│   — con «Persona externa»: —                                     │
│ NOMBRE COMPLETO *            NÚMERO DE DOCUMENTO *               │
│ [ Juan Pérez Gómez       ]   [ 001-1234567-8          ]          │
│                                                                  │
│ DESTINO *                                                        │
│ [ Elija el destino                                       ▾ ]     │
│   (Caja fuerte | Depósito bancario | Oficina)                    │
│ REFERENCIA (opcional)                                            │
│ [ Ej.: número del depósito                               ]       │
│ MOTIVO (opcional)                                                │
│ [ Ej.: Mucho efectivo acumulado en la tarde              ]       │
│ 0 / 500                                                          │
│                                                                  │
│                        [Cancelar]  [Continuar →] (deshabilitado) │
└──────────────────────────────────────────────────────────────────┘
```

- `modal-dialog-centered`, `data-bs-backdrop="static"`, `modal-dialog-scrollable` (en pantallas bajas el pie queda visible).
- Etiquetas en `x-small fw-bold text-uppercase` con `for`, como en `#ccAutModal`. El asterisco va con `aria-hidden="true"` y el campo lleva `aria-required="true"`.
- **Monto:**
  - `type="text" inputmode="decimal"` con la clase `solo-decimales` existente, prefijo `RD$` y alineado a la derecha.
  - Al salir del campo se formatea con `Global.formatoNumeroATexto_Sin_RD`.
  - `aria-describedby="ccRetMontoError ccRetDisponible"`.
- **Entrega:** `select` con los usuarios internos activos ordenados por nombre. El actual viene primero y marcado «(usted)».
- **Recibe:**
  - `fieldset` con dos `radio` (`cc-radio`).
  - Con «Usuario interno»: un `select` con los internos activos.
  - Con «Persona externa»: Nombre completo (máximo 100) y Número de documento (máximo 20). Se pasa de una opción a otra sin perder lo escrito.
- **Destino:** `select` con un primer elemento vacío, «Elija el destino», y las tres opciones fijas.
- **Referencia:** máximo 50. **Motivo:** máximo 500, con contador sin `aria-live`.
- **Botón principal:**
  - Sin cierre guardado: «Continuar» (`btn-success`, icono `fa-shield-halved`, porque el siguiente paso es la autorización).
  - Con cierre guardado: «Registrar retiro y rehacer el cierre» (`btn-warning`, texto `text-dark`).

#### 4.2.2 Estados

| Estado | Comportamiento |
|---|---|
| Cargando | Cuerpo con «Calculando el efectivo disponible…» y spinner. Campos y «Continuar» deshabilitados |
| Listo | Foco en Monto |
| Error al cargar | `alert-danger` «No se pudo calcular el efectivo disponible. Intente de nuevo.» + [Reintentar]. No se permite continuar sin disponible |
| Bloqueado por tope | Error en Monto y «Continuar» deshabilitado (§3.2) |
| Disponible 0.00 | Nota «No hay efectivo disponible para retirar en este momento.» |
| Volver desde la autorización | Los datos se conservan. Foco en «Continuar» o en el campo indicado por el servidor |

#### 4.2.3 Validaciones (en línea, `invalid-feedback` + `aria-invalid="true"`)

| Caso | Texto |
|---|---|
| Monto vacío, 0, negativo, con más de 2 decimales o no numérico | «Ingrese un monto mayor que RD$ 0.00 con hasta 2 decimales.» |
| Monto mayor que el disponible | «El retiro supera el efectivo disponible. Disponible: RD$ {X}» |
| Sin entrega | «Elija quién entrega el efectivo.» |
| Sin receptor interno | «Elija quién recibe el efectivo.» |
| Externo sin nombre | «Escriba el nombre completo de quien recibe.» |
| Externo sin documento | «Escriba el número de documento de quien recibe.» |
| Sin destino | «Elija el destino del efectivo.» |

- Al pulsar «Continuar» con errores, se marcan todos y el foco va al primero, en el orden visual. Con más de dos errores, encima del formulario aparece el resumen `role="alert"` «Revise los datos marcados.», con enlaces a cada campo (patrón de error summary).

#### 4.2.4 Autorización del retiro (modal único, variante `retiro`)

```
┌──────────────────────────────────────────────────────────────┐
│                         ┌────┐                               │
│                         │ 🛡 │ (bg-warning-subtle)            │
│                         └────┘                               │
│             Autorizar retiro de RD$ 40,000.00                │
│             Retiro de hoy, 12/12/2026                        │
│ ┌ Resumen del retiro ───────────────────────────────────────┐ │
│ │ Monto          RD$ 40,000.00                              │ │
│ │ Destino        Caja fuerte                                │ │
│ │ Entrega        Stiven                                     │ │
│ │ Recibe         Kelvin                                     │ │
│ │ Referencia     —                                          │ │
│ │ Disponible     RD$ 60,000.00 → queda RD$ 20,000.00        │ │
│ └───────────────────────────────────────────────────────────┘ │
│ ¿QUIÉN AUTORIZA?  (•) Autorizo yo (Kelvin) ( ) Otra persona  │
│ USUARIO DE QUIEN AUTORIZA * / CONTRASEÑA * [👁 Mostrar]      │
│ Debe autorizar una persona con el permiso                    │
│ "Autorizar cierres de caja". Por seguridad, si la contraseña │
│ falla 5 veces seguidas, ese usuario no podrá autorizar       │
│ cierres ni retiros durante 15 minutos.                       │
│ [role=alert para errores]                                    │
│                  [Cancelar] [🛡 Autorizar y registrar]       │
└──────────────────────────────────────────────────────────────┘
```

- **Sin campo Motivo**: es opcional y ya se escribió en R-FORM.
- **Resumen:** tabla de dos columnas, Dato / Valor (`caption` visualmente oculto «Resumen del retiro»), no la tabla antes/después. Ver D-R1.
- **Foco inicial:** la contraseña con «Autorizo yo», y el usuario en el resto de casos (`R.campoInicial` actual).
- Mientras se envía, el botón muestra «Registrando…».

### 4.3 Bloque «Retiros del día» en el cierre y efectivo esperado neto

**Indicador SISTEMA (ESPERADO).** El valor grande pasa a ser el **esperado neto** = total recolectado del sistema − retiros VÁLIDOS. La leyenda bajo la cifra (`#ccLeySistema`) muestra el cálculo:

```
┌ SISTEMA (ESPERADO) ──────────────────────┐
│ RD$ 20,000.00                            │
│ Recibido RD$ 90,000.00 − retiros         │
│ RD$ 70,000.00                            │
└──────────────────────────────────────────┘
```

- Sin retiros: no se muestra leyenda, como hoy.
- Con un cierre guardado (vista): la leyenda usa los retiros **guardados** con el cierre y dice «Guardado · recibido RD$ X − retiros RD$ Y».
- En modo Rehacer: «antes RD$ X (±Y) · retiros {antes} → {después}».

**Lectura Teórica de Sistema.** Las filas ocultas `ESPERADO EN EFECTIVO / EN TRANSF.` se reemplazan por un bloque visible:

```
 ─────────────────────────────────────────────
 Efectivo del sistema:               RD$ 90,000.00
 Retiros del día: 2 — RD$ 70,000.00   − RD$ 70,000.00
    10:15 am · N.º 1 · RD$ 40,000.00
    2:30 pm  · N.º 2 · RD$ 30,000.00
 EFECTIVO ESPERADO:                  RD$ 20,000.00   (fw-bold, 1rem)
 Transferencias esperadas:           RD$ 0.00
 ─────────────────────────────────────────────
```

- Sin retiros: «Retiros del día: 0 — RD$ 0.00» y el efectivo esperado igual al del sistema (HU-6).
- Las líneas de cada retiro van en `ul.list-unstyled small`, con signo y texto. Nunca se distinguen solo por color.
- El texto «Retiros del día: N — RD$ X» es idéntico en la pantalla, el ticket, el Historial y la Conciliación (métrica de la spec).
- **Diferencia (cuadre):** se calcula contra el esperado neto. Con contado RD$ 20,000.00 → «RD$ 0.00 (Cuadrado)». Con RD$ 19,500.00 → «RD$ 500.00 (Faltante)», y se aplican la ayuda y la autorización de faltante del #122.
- **Cierre generado y luego un retiro nuevo:** si el usuario registra un retiro mientras tiene un cierre generado sin guardar de hoy, al terminar aparece en `#ccEstado` el aviso `alert-warning`: «Se registró un retiro después de generar el cierre. Vuelva a generarlo antes de guardar.», con el botón [⟳ Volver a generar]. «Guardar» se deshabilita hasta volver a generar, para no esperar al rechazo RN-10 del servidor.

### 4.4 Comprobante y ticket (80 mm, blanco y negro)

#### 4.4.1 Comprobante de retiro (nuevo)

```
            [LOGO]
   SMART LOGISTIC SOLUTIONS
 COMPROBANTE DE RETIRO DE EFECTIVO
┌──────────────────────────────┐  ← solo reimpresión de un VÁLIDO: borde 1px, 16px
│            COPIA             │
│ Reimpreso el 12/12/2026      │
│ 4:10 PM por Kelvin           │
└──────────────────────────────┘
╔══════════════════════════════╗  ← solo ANULADO: borde 3px, 22px (arriba y al pie)
║           ANULADO            ║
║ Anulado el 12/12/2026 3:20 PM║
║ Anuló: GeboArt               ║
║ Autorizó: GeboArt            ║
║ Motivo: Monto digitado con…  ║
╚══════════════════════════════╝
 RETIRO N.º: 2
 FECHA: 12/12/2026
 HORA: 02:30:11 PM
-------- MONTO RETIRADO --------
        RD$ 30,000.00            ← 18px, negrita, centrado
--------- DATOS DEL RETIRO ------
 Destino:      Depósito bancario
 Referencia:   88812             (— si no hay)
 Motivo:       —
 Entrega:      Kelvin
 Recibe:       Juan Pérez Gómez
               (persona externa)
               Doc.: 001-1234567-8
 Autorizó:     Kelvin (el mismo usuario)
 Registró:     Kelvin
┌ ENTREGA ────────┐┌ RECIBE ─────────┐
│                 ││                 │
│─────────────────││─────────────────│
│ Kelvin          ││ Juan Pérez Gómez│
│ Firma           ││ Firma · Doc.    │
└─────────────────┘└─────────────────┘
 Smart Logistic Solutions - SLS
 Comprobante de salida de efectivo
 de la caja. Consérvelo firmado.
╔═══════════ ANULADO ═══════════╗ (repetido al pie, solo anulados)
```

- Las cabeceras de las firmas usan el estilo existente `.tk-fh` (fondo negro, texto blanco) con «ENTREGA» y «RECIBE», tal como pide la RR-12.
- En los anulados se añade, encima del pie: «Este retiro no es válido. No se descuenta en el cierre.».
- El documento sale completo solo en el comprobante, porque hace falta para verificar la firma. En pantalla va enmascarado (D-R7).

#### 4.4.2 Ticket del cierre: sección «Retiros del día»

Se coloca entre «Totales de Entregas» y «Monto del Cierre de Caja»:

```
-------- RETIROS DEL DÍA --------
 Retiros del día: 2 — RD$ 70,000.00
 10:15 AM · N.º 1        RD$ 40,000.00
 02:30 PM · N.º 2        RD$ 30,000.00
 T. Recolectar:          RD$ 90,000.00
 − Retiros:              RD$ 70,000.00
 ESPERADO EN CAJA:       RD$ 20,000.00  (fila resaltada .tk-hl)
```

- **«Solo el resumen»:** muestra lo anterior.
- **«Resumen con el detalle…»:** cada retiro añade una línea `tk-fact` con el destino, la referencia, quién entrega y quién recibe. Ver D-R5 sobre el nombre de esta opción.
- **Sin retiros:** «Retiros del día: 0 — RD$ 0.00». La fila ESPERADO EN CAJA es igual a T. Recolectar.
- **DIFERENCIA FINAL:** se calcula contra el ESPERADO EN CAJA.
- **Borrador** (impresión en vivo): usa los retiros actuales. **Reimpresión:** usa los guardados con el cierre (RR-10).

### 4.5 Historial de cierres

- **Columna nueva «Retiros»** después de «Recolectado», alineada a la derecha: «2 · RD$ 70,000.00». Con 0 retiros: «0 · RD$ 0.00» en `text-body-secondary`.
- La columna **«Recolectado»** sigue mostrando lo guardado. Ver D-R4 para saber si muestra el esperado bruto o el neto.
- **Detalle → Datos:** debajo de «Sistema (esperado)» se añaden:
  - «Retiros del día»: «2 — RD$ 70,000.00»;
  - «Efectivo esperado (neto)»;
  - una `table table-sm small` con `caption` «Retiros del cierre N.º {id}» y las columnas Hora / N.º / Monto, con los valores guardados.
- Un cierre ANULADO muestra los retiros que guardó (RR-10).
- **Historial de cambios:** el antes/después de una Modificación incluye el campo «Retiros del día» cuando cambia (`R.nombreCampoCambio`).

### 4.6 Conciliación de pagos

- **Columna nueva «Retiros»** después de «Recolectado» (DataTables, `text-end`). En la fila «SIN CIERRE», «—».
- **Indicador nuevo «Retiros»** junto a los actuales: «Retiros: RD$ 70,000.00», con suma solo de los cierres válidos.
- La Diferencia y el estado CUADRADO / FALTANTE / SOBRANTE ya vienen guardados con el esperado neto. Para RD$ 20,000.00 contados, se ve CUADRADO y 0.00, igual que en el cierre.
- El reporte impreso general y el Excel añaden la misma columna «Retiros».
- Nota fija bajo los indicadores (`small text-body-secondary`): «El esperado ya descuenta los retiros de efectivo del día.».

### 4.7 Aviso en la Torre de control

Es un elemento nuevo de `TC_Alertas`, que solo ven los administradores durante las 24 horas siguientes a cada anulación (el servidor envía 0 al resto):

```
[🗄 ámbar] Retiros de efectivo anulados: 1
           Cierre de caja → Retiros de efectivo → revisa quién autorizó y por qué (últimas 24 horas)
```

- Objeto: `{ ico: 'caja', c: 'ambar', cls: 'text-warning-emphasis', t: 'Retiros de efectivo anulados: ' + a.RETIROS_ANULADOS_24H, s: 'Cierre de caja → Retiros de efectivo → revisa quién autorizó y por qué (últimas 24 horas)', ir: 'Cierre_Caja/Cierre_Caja' }`. Sigue el formato de «Cierres de caja modificados o anulados: N».
- Los retiros registrados no generan aviso.
- **Ideal:** abrir el Cierre de caja con la fecha de la anulación más reciente cargada en R-LISTA y la fila resaltada (`cc-resaltada`), con un pendiente del tipo `SLS_CierreRehacerPendiente`. Ver D-R8.

## 5. Especificación de componentes

| Componente | Base reutilizada | Novedad |
|---|---|---|
| Botón «Retiro de efectivo» | `.btn ... cc-t44` de la barra | Icono `fa-money-bill-transfer` |
| R-LISTA | `card shadow-sm border-0` + `table table-sm` | Insignias Válido / Anulado / Pendiente / Se anulará, siempre con texto e icono |
| R-FORM | Estructura de `#ccAutModal` (`form novalidate`, `invalid-feedback`, `cc-radio`) | Bloque del disponible con `role="status"` y botón Actualizar |
| Autorización | `CierreCajaAutorizacion.abrir` | Variantes `retiro` (resumen Dato/Valor) y `anular-retiro`. Acciones nuevas para los errores: «Corregir el monto», «Ir al cierre de hoy», «Volver al formulario», «Actualizar la lista» |
| R-IMPRIMIR | Patrón de `#ccImpModal` | Uno o dos botones de impresión con el estado «Impreso ✓» |
| Comprobante | CSS `.tk-*` de `Cierre_Caja_Ticket.js` | Marca COPIA (`.tk-copia`: borde 1px, 16px) y bloque del monto a 18px |
| Ticket del cierre | `armarModelo` / `renderHtml` | Sección «Retiros del día» y fila ESPERADO EN CAJA |
| Insignia de destino | — | Icono decorativo con `aria-hidden` + texto. El destino nunca se indica solo con el icono |

**Formato:** los montos usan siempre `R.formatoMonto` («RD$ 40,000.00»). Las horas en pantalla tienen el formato «2:30 p. m.»; en el ticket, «02:30:11 PM», como el cierre actual.

## 6. Estados de UI por pantalla

| Pantalla | Carga | Vacío | Error | Éxito | Deshabilitado / sin acceso |
|---|---|---|---|---|---|
| R-LISTA | «Cargando retiros…» | §4.1 | «No se pudieron cargar los retiros. Intente de nuevo.» + Reintentar | Recarga tras registrar o anular; foco en el título | Sin «Anular» en anulados, fuera de plazo o en el modo Rehacer |
| R-FORM | «Calculando el efectivo disponible…» | Disponible 0.00 (nota) | «No se pudo calcular el efectivo disponible. Intente de nuevo.» | Pasa a la autorización | «Continuar» deshabilitado por el tope (con la causa visible) |
| Autorización | «Registrando…» / «Anulando…» | — | §3.3 | «Retiro N.º {n} registrado por RD$ {monto}.» / «Retiro N.º {n} anulado. Su monto vuelve al efectivo disponible.» | Bloqueo por intentos; envío en curso |
| R-IMPRIMIR | — | — | «No se pudo preparar el comprobante. Intente de nuevo.» | «Impreso ✓» en el botón | — |
| Bloque del cierre | El de Generar | «Retiros del día: 0 — RD$ 0.00» | El de Generar | — | Guardar deshabilitado tras un retiro nuevo, hasta volver a generar |
| Historial / Conciliación / Torre | Los existentes | «0 · RD$ 0.00» en cierres antiguos | Los existentes | — | — |
| Sin permiso | — | — | Vista `_SinPermiso` o «No tiene permiso para hacer esto. Pida acceso a un administrador.» en las llamadas AJAX | — | El botón y la tarjeta no se dibujan |

## 7. Design system aplicado

- **No existe `design-system/<proyecto>/MASTER.md`.** Igual que en el #122, no se generó con `--persist` porque escribe en el repositorio. Se usan los tokens de Bootstrap 5.3 que ya están en el cierre:
  - **Color:**
    - `success #198754`, `danger #dc3545`, `warning-emphasis`, `--bs-*-subtle` / `--bs-*-emphasis`;
    - enlace `#1a606c` (7.2:1);
    - `text-body-secondary #6c757d` (4.69:1 sobre blanco; no se usa sobre `bg-light`).
  - **Tipografía:**
    - Etiquetas en `x-small fw-bold text-uppercase` y cifras en `h3`/`h4 fw-bold`.
    - Ticket: Arial de 9 a 13 px; monto de 18 px; COPIA de 16 px; ANULADO de 22 px.
  - **Espaciado y forma:** `card shadow-sm border-0`, `rounded-4` en el icono del modal, `g-3` en las grillas y `cc-t44` (44 px) en todos los controles nuevos.
  - **Sombras:** `shadow-sm`.

## 8. Accesibilidad WCAG 2.1 AA

**R-FORM**
- [ ] `role="dialog"`, `aria-modal="true"`, `aria-labelledby="ccRetTitulo"` y `aria-describedby` apuntando al bloque del disponible (y a R-CERRADO si aparece).
- [ ] Foco inicial en Monto. Tab recorre: Actualizar → Monto → Entrega → Interno/Externo → receptor → Destino → Referencia → Motivo → Cancelar → Continuar. El foco queda atrapado (Bootstrap).
- [ ] **Enter** en cualquier campo de una línea envía el formulario (`type="submit"`). **Escape** cancela, con la confirmación si hay datos. **Espacio** activa los radios y los botones. Las flechas mueven la selección dentro del grupo de radios.
- [ ] El error del tope va en `invalid-feedback` asociado al Monto, y «Continuar» lleva `aria-describedby` hacia ese error. No se anuncia en cada tecla: con 300 ms de espera solo cambia el texto asociado, y el lector lo lee al enfocar.
- [ ] El disponible se actualiza en `role="status" aria-atomic="true"` con un texto completo («Efectivo disponible: RD$ 10,000.00»), nunca solo la cifra.
- [ ] Al cambiar entre Interno y Externo, el foco no salta. Los campos que aparecen quedan a continuación en el orden de tabulación.
- [ ] Al cerrar, el foco vuelve al botón «Retiro de efectivo». Tras un éxito, va al título de R-LISTA.

**Autorización y anulación:** el checklist del #122 (§8 de su UX) aplica sin cambios. La contraseña no se recorta ni se guarda.

**R-LISTA**
- [ ] `table` con `caption` visualmente oculto «Retiros de efectivo del {fecha}» y `th scope="col"`.
- [ ] Los botones de fila llevan texto visible y un `aria-label` con contexto: «Reimprimir el retiro N.º 2» / «Anular el retiro N.º 2».
- [ ] Los estados (Válido, Anulado, Pendiente, Se anulará) se indican con texto, no solo con color.

**Contraste (Bootstrap 5.3)**
- [ ] Blanco sobre `#198754` / `#dc3545`: 4.53:1. Pasa.
- [ ] `*-emphasis` sobre `*-subtle`: 7:1 o más. Pasa.
- [ ] `btn-warning` con `text-dark` (#212529 sobre #ffc107): 11.4:1. Pasa.
- [ ] `text-body-secondary` en el bloque del disponible: el fondo es `bg-body-tertiary #f8f9fa` (4.48:1, no pasa). **Dentro de ese bloque el texto de ayuda va en `text-body` (#212529)**.
- [ ] Ticket y comprobante: negro sobre blanco.

**Objetivos táctiles:** todos los botones nuevos (Retiro, Actualizar, Reimprimir, Anular, Continuar, las opciones de R-IMPRIMIR) y los radios miden 44 px de alto mínimo (`cc-t44`, `cc-radio`).

**Foco visible:** el `outline` de 3 px `#0d6efd` de `#VISTA_CIERRE_CAJA` se extiende a `.form-select` y `.form-check-input` dentro de `#ccRetModal`.

## 9. Responsive

- **≥ 992 px:** barra en una fila. R-LISTA como tabla completa. El resumen y el disponible en la misma línea.
- **576–991 px:** los botones de la barra pasan a dos filas (Generar / Retiro, Imprimir / Guardar). R-LISTA mantiene la tabla con `table-responsive`, y las columnas N.º, Hora, Monto y Estado van primero para verse sin desplazar.
- **< 576 px:**
  - El botón «Retiro de efectivo» va a ancho completo, justo debajo de Generar.
  - R-LISTA cambia a tarjetas apiladas (`list-group`), una por retiro, sin perder ningún dato:
    - Línea 1: «N.º 2 · 2:30 p. m.» y la insignia de estado.
    - Línea 2: el monto en negrita.
    - Línea 3: «Destino · Ref.».
    - Línea 4: «Entrega: Kelvin → Recibe: Juan Pérez (externo)».
    - Línea 5: «Autorizó: Kelvin».
    - Botones Reimprimir y Anular al 50 % cada uno.
  - R-FORM ocupa toda la pantalla (`modal-fullscreen-sm-down`) y «Nombre completo / Documento» se apilan.
  - En el modal, el resumen Dato/Valor pasa a una lista.
- Ningún dato se oculta en móvil.

## 10. Textos para las notas de versión (HU-13, solo Internos)

Se proponen para `Notas_Version.js`, con `para: ["Interno"]`. Los redacta el desarrollador.

- **Nuevo:** «Retiro de efectivo: saque dinero de la caja durante el día con autorización y un comprobante firmado. Dónde: Cierre de caja → Retiro de efectivo.»
- **Nuevo:** «No se puede retirar más efectivo del que hay disponible; la pantalla le muestra cuánto puede retirar. Dónde: Cierre de caja → Retiro de efectivo.»
- **Nuevo:** «Anule un retiro hecho por error con autorización y motivo, y reimprima su comprobante. Dónde: Cierre de caja → Retiros de efectivo.»
- **Mejorado:** «El cierre descuenta los retiros del día del efectivo esperado y los muestra en el ticket, el Historial y la Conciliación. Dónde: Cierre de caja.»

## 11. Necesidades de datos para el arquitecto

- **Disponible:** efectivo recibido hoy hasta ahora, retiros VÁLIDOS de hoy, disponible, hora del cálculo, y si hoy tiene cierre VÁLIDO (id, quién lo guardó y hora).
- **Capacidades** del usuario para el retiro de hoy y para anular en una fecha dada: puede operar, puede autorizarse a sí mismo y su nombre. Se reutiliza `capacidades` del cierre.
- **Listas:** usuarios internos activos (id y nombre visible) para Entrega y Recibe, y la lista fija de destinos.
- **Lista de retiros de una fecha:** número, hora, monto, destino, referencia, motivo, entrega, recibe (interno o externo, nombre y documento enmascarado), ejecutor, autorizador, autorización propia, estado, y en los anulados quién anuló, quién autorizó, cuándo y el motivo. También si se puede anular (plazo), el total válido y el disponible (solo hoy).
- **Respuesta al registrar o anular:** éxito (n.º de retiro), no válida, bloqueo, supera el disponible (con el disponible nuevo), cierre ya guardado (usuario y hora), fecha distinta de hoy, ya anulado (usuario y hora), datos inválidos (campo), sin permiso y red. Hacen falta códigos distintos para elegir la acción del modal (§3.3).
- **Generar el cierre:** retiros VÁLIDOS de la fecha (cantidad, monto y lista con hora, n.º y monto; con detalle, también destino, referencia, entrega y recibe), el esperado neto y los retiros guardados con el cierre vigente (RR-10). El sello de totales (`selloTotales`) debe cambiar si cambian los retiros.
- **Rehacer con un retiro o una anulación pendiente:** el cuerpo del rehecho acepta el retiro nuevo o el n.º del retiro a anular. La respuesta trae el n.º de retiro y los ids del cierre nuevo y del reemplazado.
- **Comprobante:** todos los campos de RR-12 y, en una reimpresión, la marca (COPIA o ANULADO), quién reimprime y cuándo. La reimpresión queda registrada.
- **Historial, Detalle y Conciliación:** cantidad y monto de los retiros por cierre (guardados), y la lista de hora / n.º / monto.
- **Torre:** `RETIROS_ANULADOS_24H` (0 para quien no es administrador) y, si se aprueba D-R8, la fecha de la última anulación.

## 12. Dudas

**Para el arquitecto**
- **D-R1:** el modal único solo dibuja el resumen antes/después (`renderResumen`). Para el retiro hace falta un resumen Dato/Valor (`cfg.resumenSimple`) y acciones nuevas para los botones de error («Corregir el monto», «Ir al cierre de hoy», «Volver al formulario», «Actualizar la lista»). Además, R-FORM y la autorización son dos modales seguidos, y Cancelar en la autorización debe volver a R-FORM. ¿Se extiende `CierreCajaAutorizacion.abrir` con `alCancelar` y acciones configurables, o se prefiere otro enfoque?
- **D-R2:** hoy el cierre compara un solo total (efectivo + transferencia, `totalRecolectado`) contra el total contado. La UX resta los retiros de ese total esperado y muestra el desglose del efectivo solo como información. ¿Se mantiene una sola diferencia, o se pasa a dos diferencias (efectivo y transferencias), como sugiere la RR-7?
- **D-R3:** `AYUDA_SEGURIDAD` dice «autorizar cierres». Como el contador se comparte, se propone cambiarlo a «cierres ni retiros» en todas las variantes.
- **D-R4:** en el Historial y la Conciliación, ¿«Recolectado» sigue siendo el bruto del sistema y se añade la columna «Retiros», o se guarda y se muestra el neto? La UX asume el bruto más la columna, que es lo más claro para cuadrar.
- **D-R5:** la spec llama a la opción del ticket «Resumen con detalle de facturas», pero en producción es «Resumen con el detalle de facturas de días anteriores» (`DETALLE_ANTERIORES`). La UX añade el detalle de los retiros a esa opción sin cambiarle el nombre. ¿Se confirma?
- **D-R6:** si un anulado se reimprime, ¿lleva también COPIA? Propuesta: solo ANULADO, para no mezclar marcas.
- **D-R8:** ¿`SLS_Abrir_Modulo` acepta un pendiente (como `SLS_CierreRehacerPendiente`) para abrir el Cierre de caja en la fecha de la anulación desde la Torre?
- **D-R9:** el aviso «Se registró un retiro después de generar el cierre» (§4.3) necesita que la pantalla sepa que el sello cambió. Basta con compararlo tras un retiro hecho desde la misma pantalla; los hechos por otros usuarios los sigue cubriendo el rechazo RN-10.

**Para el dueño (no se inventan reglas)**
- **D-R7:** ¿el documento del receptor externo se enmascara en pantalla (últimos 4 dígitos) y se muestra completo solo en el comprobante? Propuesta: sí.
- **D-R10:** ¿se permite que quien entrega y quien recibe sean la misma persona? La spec no lo dice. La UX no lo bloquea.
- **D-R11:** pendiente de la spec: la persona externa puede recibir con cualquier destino. La UX lo permite.
- **D-R12:** ¿el comprobante debe llevar el monto en letras («Treinta mil pesos con 00/100»), como es costumbre en los recibos de efectivo? No está en la spec y no se incluye.

## 13. Decisiones visuales para el README

1. **Retiro con el disponible a la vista:** el modal muestra el efectivo disponible antes de pedir nada. Si el monto lo supera, se bloquea en el mismo campo y no se llega a pedir la autorización.
2. **Una sola autorización, el mismo modal:** registrar, anular y rehacer usan el modal de autorización del cierre. Con el cierre ya guardado, el retiro se registra dentro del rehecho, con una sola contraseña.
3. **Lista de retiros en el Cierre de caja:** cada retiro muestra quién entrega, quién recibe, quién autorizó y su estado. Los anulados quedan visibles con su motivo, pero no se suman.
4. **El cierre descuenta los retiros:** el esperado muestra «recibido − retiros», y el bloque «Retiros del día» es idéntico en la pantalla, el ticket, el Historial y la Conciliación.
5. **Comprobante firmado de 80 mm:** cada retiro imprime un comprobante con las firmas ENTREGA y RECIBE. Las reimpresiones salen con COPIA y los anulados con ANULADO.

## 14. Trazabilidad (ui-ux-pro-max)

Script: `~/.claude/plugins/synced/…/ui-ux-pro-max~g3/src/ui-ux-pro-max/scripts/search.py` (intérprete `python`).

| Comando | Resultado usado |
|---|---|
| `search.py "currency amount input" --domain ux` | Etiqueta visible en cada campo; `inputmode="decimal"` para el monto |
| `search.py "destructive confirmation" --domain ux` | Confirmación antes de anular; mensaje de éxito breve |
| `search.py "inline validation limit" --domain ux` | Validar al salir del campo y en vivo para el tope; error en línea con `aria-describedby`; resumen de errores enfocable |
| `search.py "live region status" --domain ux` | Disponible en `role="status" aria-atomic="true"` con un texto completo, no solo la cifra |
| `search.py "radio conditional fields" --domain ux` | Indicador de campo obligatorio (asterisco + `aria-required`) |
| `search.py "receipt print" --domain ux` y reintento `"print document"` | **Fallback sin coincidencia**: el comprobante sigue el patrón del ticket del cierre ya en producción (`Cierre_Caja_Ticket.js`) |
| `--design-system --persist` | **No ejecutado**: escribe en el repo y el proyecto ya tiene un sistema visual propio |

Diseño UX listo para el arquitecto.

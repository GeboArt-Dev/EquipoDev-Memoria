---
tipo: ux
proyecto: Smart Logic Solutions
feature: modificar-cierre-de-caja-con-autorizacion
estado: listo-para-arquitecto
fecha: 2026-12-12
issue: "#122"
tags: [Smart Logic Solutions, ux]
---

# UX - Modificar cierre de caja con autorización

Proyecto: [[Proyectos/Smart Logic Solutions/Inicio]] · Spec: [[GeboArt.Dev/Proyectos/Smart Logic Solutions/Specs/Spec - Modificar cierre de caja con autorizacion|Spec - Modificar cierre de caja con autorizacion]] · Issue #122

Pantallas revisadas en `origin/development` (solo lectura): `Views/Cierre_Caja/Cierre_Caja.cshtml`, `Js/Cierre_Caja/Cierre_Caja.js`, `Views/Cierre_Caja/Historial.cshtml`, `Js/Cierre_Caja/Cierre_Caja_Historial.js`, `Views/Cierre_Caja/_Cierre_Caja_Imprimir.cshtml`, `Js/Factura_Reporte/Conciliacion_Pago.js`, `Js/Dashboard/Dashboard.js` (`TC_Alertas`), `Js/Home_A/Home_A_F_D_Consulta.js:198-265` (modal de autorización para eliminar facturas), `Views/Usuario/_Usuario_Procesos.cshtml` (permisos) y `Views/Shared/_SinPermiso.cshtml`.

## 0. Decisiones del dueño aplicadas (12/12/2026)

En el momento de redactar este documento, la spec todavía no tenía la sección «Decisiones del dueño». Por eso se aplican las decisiones que el orquestador trasladó. Donde contradicen la spec, mandan estas decisiones.

| Tema | Decisión | Efecto en la UX |
|---|---|---|
| P1 Mismo día | También se pide contraseña | El modal de autorización aparece siempre en Rehacer y en Anular |
| P2 Autorización propia | Si quien hace el cierre tiene el permiso «Autorizar cierres de caja» (o es administrador, en días anteriores), se autoriza él mismo con su contraseña. Si no lo tiene, autoriza otra persona que sí lo tenga | El modal tiene la opción «Autorizo yo / Autoriza otra persona». **Se elimina** el mensaje de la spec «La autorización debe darla otra persona» |
| P3 Qué cambia | Se recalculan los totales del sistema y se pueden cambiar lo contado y las observaciones. La fecha nunca cambia | En Rehacer, la fecha queda bloqueada y los totales se regeneran |
| P4 Plazos | Supervisor: solo el mismo día. Administrador: hasta 31 días atrás | Los botones se muestran según la antigüedad. Con más de 31 días, solo se puede ver y reimprimir |
| P5 Fecha pasada sin cierre | El administrador puede crearlo | Guardar en una fecha pasada abre el modal (autoriza un administrador) |
| P7 Faltante | Se puede guardar con autorización y la observación es obligatoria | Ya no se bloquea: se exige la observación y se abre el modal |
| P8 Aviso | 24 horas en la Torre de control, para administradores | Aviso nuevo en «Para atender» |
| P10 Intentos | 5 intentos fallidos y 15 minutos de bloqueo | Texto de ayuda y mensaje de bloqueo en el modal |
| P11 Motivo | Mínimo 10 caracteres | Contador y validación en el modal |
| P14 Reimpresión | Los anulados se reimprimen con la marca «ANULADO» | Marca en el ticket |

---

## 1. Historias cubiertas

| HU | Prioridad | Dónde |
|---|---|---|
| HU-1 Acceso restringido | Must | §4.6 (permisos), §6 (sin permiso) |
| HU-2 Ver el cierre existente | Must | §4.1 |
| HU-3 Rehacer el mismo día | Must | §3.2, §4.1, §4.2 |
| HU-4 Día anterior y fecha pasada | Must | §3.3, §3.4 |
| HU-5 Anular | Must | §3.5 |
| HU-6 Historial con estados | Must | §4.3 |
| HU-7 Auditoría visible | Must | §4.3.3 |
| HU-8 Reimpresión con marcas | Should | §4.4 |
| HU-9 Bloqueo por intentos | Must | §3.8, §4.2 |
| HU-10 Duplicado 1230/1231 | Must | §3.10 (con la misma pantalla de Anular) |
| HU-11 Aviso al administrador | Could, con el canal ya decidido | §4.5 |
| HU-12 Notas de versión | Must | §8 (textos propuestos) |

## 2. Stack visual: recomendación y justificación

- **Proyecto con un sistema visual propio. Se respeta sin añadir librerías.** Se usan Bootstrap 5.3 (ya se usan `bg-danger-subtle` y `rounded-4`), jQuery, DataTables, SweetAlert v1 (`swal`), Font Awesome y el datepicker de jQuery UI ya cargados.
- **Modal de autorización: se recomienda un modal de Bootstrap 5, no `swal` v1.** El modal de Bootstrap ya atrapa el foco, cierra con Escape, devuelve el foco al botón que lo abrió y admite `aria-labelledby`. `swal` v1 con `html:true` (patrón de «Eliminar factura») no cumple esto de forma fiable. Se mantiene la misma estética: un icono de escudo en un recuadro pastel y etiquetas `x-small fw-bold text-uppercase`. La decisión técnica final es del arquitecto.
- **Detalle y auditoría en el Historial:** un modal `modal-lg` de Bootstrap con dos pestañas (`nav-tabs`).
- **Gráficos:** ninguno. Es una pantalla de cuadre y auditoría, y la tabla «antes / después» transmite el cambio mejor que un gráfico.
- **Iconos (Font Awesome ya cargado):** `fa-vault` (módulo), `fa-shield-halved` (autorización), `fa-rotate` (Rehacer), `fa-ban` (Anular), `fa-eye` (Ver), `fa-print` (Reimprimir), `fa-lock` (Bloqueado), `fa-clock-rotate-left` (Historial de cambios), `fa-triangle-exclamation` (faltante o error), `fa-user-check` (autorizó). En la Torre se usa el helper existente `SLS_Ico('caja', …)`.

## 3. Flujos de usuario

Glosario de pantalla: «hoy» es la fecha calendario del servidor. «Día anterior» es cualquier fecha anterior a hoy. «Plazo» son 31 días: la fecha del cierre es mayor o igual que hoy − 31.

### 3.1 Generar el cierre (con o sin cierre existente)
1. Cierre de caja → elige la **Fecha de recepción** → **Generar**.
2. **Sin cierre válido para esa fecha:**
   - **Hoy:** pantalla igual que ahora. Escribe lo contado → **Guardar e imprimir** (sin autorización, salvo con faltante, §3.6).
   - **Día anterior dentro del plazo:** aparece el aviso informativo B-PASADA (§4.1). El botón pasa a **Guardar con autorización** y abre el modal, donde autoriza un administrador (§3.4).
   - **Fuera del plazo:** aviso B-FUERA. Guardar queda deshabilitado.
3. **Con cierre válido:** aparece el aviso B-EXISTE con los datos **guardados** en modo solo lectura y los botones **Ver cierre guardado**, **Rehacer cierre**, **Anular cierre** y **Reimprimir** (según el plazo y el permiso, §4.1.3). Guardar queda deshabilitado.
   - Si hay recepciones posteriores al cierre, se muestra el aviso B-TARDIAS.
4. Errores:
   - Fecha vacía: «Elija una fecha para generar el cierre.»
   - Fecha futura: no se puede elegir en el calendario. Si se escribe a mano: «No se puede generar el cierre de una fecha futura.»
   - Fallo del servidor: «No se pudieron calcular los totales. Intente de nuevo.» La pantalla queda vacía y Guardar deshabilitado.
   - Sin facturas y sin cierre: «No hay facturas recibidas el {fecha}. No hay nada que cerrar.» (aviso, no error).

### 3.2 Rehacer el cierre de hoy
1. Con el aviso B-EXISTE visible → **Rehacer cierre**.
2. La pantalla entra en **modo Rehacer** (franja R-MODO, §4.1). El sistema regenera los totales con los datos actuales y muestra junto a cada total el valor guardado («antes»). Lo contado y las observaciones se cargan con lo **guardado** y se pueden editar. La fecha queda bloqueada.
3. Ajusta lo contado y las observaciones → **Guardar cambios**.
4. Validaciones en pantalla, antes de abrir el modal:
   - Sin facturas: «No se puede guardar un cierre sin facturas.»
   - Con faltante y observaciones vacías o con menos de 10 caracteres: error en línea en Observaciones (§3.6).
5. Se abre el **modal de autorización** (§4.2) con el título «Autorizar cambio del cierre N.º {id}» y el resumen antes → después.
6. Escribe el **motivo** (10 caracteres o más) y elige **Autorizo yo** (si tiene el permiso) o **Autoriza otra persona** (usuario y contraseña) → **Autorizar y guardar**.
7. Éxito: se cierra el modal, se imprime el ticket nuevo (con la marca MODIFICADO) y aparece el mensaje «Cierre N.º {nuevo} guardado. Reemplaza al N.º {viejo}.». La pantalla vuelve al modo vista con el aviso B-EXISTE del cierre nuevo.
8. Caminos de error (el modal sigue abierto, se borra solo la contraseña y el foco va al campo que corresponda):
   - Autorización inválida (contraseña, usuario inactivo, sin permiso o en bloqueo): «Autorización no válida. Revise el usuario y la contraseña.»
   - Quinto fallo con el mismo usuario: mensaje de bloqueo (§3.8).
   - Otro usuario rehízo el cierre antes: «Este cierre ya fue modificado por {nombre} a las {hh:mm}. Vuelva a generarlo.» El botón Autorizar se sustituye por **Volver a generar**, que cierra el modal y ejecuta Generar.
   - Los datos cambiaron (llegó otra recepción): «Los datos cambiaron desde que generó el cierre. Vuelva a generarlo.» Se ofrece el mismo botón **Volver a generar**.
   - Sin conexión: «No se pudo conectar con el servidor. Intente de nuevo.» No se cuenta como intento fallido en pantalla.
9. **Cancelar** (en la franja R-MODO): pide confirmación solo si se editó algo («¿Descartar los cambios? El cierre N.º {id} queda como estaba.» con los botones [Seguir editando] [Descartar]) y vuelve al modo vista.

### 3.3 Modificar un día anterior
Es igual que §3.2, con tres diferencias:
- Rehacer y Anular solo se muestran si la fecha está **dentro del plazo de 31 días**. Fuera del plazo solo aparecen **Ver** y **Reimprimir**, con el texto B-FUERA.
- En el modal, la ayuda dice «Para un día anterior autoriza un administrador.». La opción **Autorizo yo** solo aparece si el usuario actual es administrador.
- Un supervisor que no es administrador ve los botones (puede pedir la autorización a un administrador), pero no ve «Autorizo yo».

### 3.4 Crear el cierre de una fecha pasada sin cierre
1. Genera una fecha anterior sin cierre válido (nunca se hizo o se anuló sin reemplazo).
2. Aviso B-PASADA. Cuando la fecha quedó sin cierre por una anulación, el aviso añade «El cierre N.º {id} de esta fecha fue anulado sin reemplazo.».
3. Escribe lo contado → **Guardar con autorización** → modal con el título «Autorizar cierre del {fecha}», motivo obligatorio y autorización de un administrador.
4. Éxito: «Cierre N.º {id} guardado para el {fecha}.» y se imprime. En el ticket no aparece la marca MODIFICADO, pero sí la firma con el nombre de quien autorizó (§4.4).

### 3.5 Anular
1. Desde el aviso B-EXISTE (Cierre de caja) o desde el detalle del Historial → **Anular cierre**.
2. Se abre el modal en variante peligro: «Anular el cierre N.º {id} del {fecha}». Advertencia: «La fecha {fecha} quedará sin cierre válido. Esta acción no se puede deshacer; para volver a tener cierre habrá que crearlo de nuevo.».
3. Motivo, autorización y **Anular cierre** (botón rojo).
4. Éxito: «Cierre N.º {id} anulado. El {fecha} queda sin cierre.». En el Cierre de caja se vuelve a generar la fecha y se muestra B-PASADA o la pantalla de hoy sin cierre. En el Historial se recarga la tabla.
5. Un cierre ANULADO nunca muestra Rehacer ni Anular, solo Ver y Reimprimir.

### 3.6 Guardar con faltante
1. Cuando lo contado es menor que lo esperado, la tarjeta DIFERENCIA se pone roja («RD$ X (Faltante)», como ahora) y debajo de Observaciones aparece la ayuda: «Hay un faltante. Explique la causa en las observaciones (mínimo 10 caracteres). Para guardar hará falta autorización.».
2. **Guardar** (o **Guardar cambios**) con observaciones vacías o cortas: error en línea en el textarea, «Explique la causa del faltante en las observaciones (mínimo 10 caracteres).», y el foco va al textarea. No se abre el modal.
3. Con las observaciones válidas se abre el modal con el título «Autorizar cierre con faltante de RD$ {monto}».
   - Cierre nuevo de hoy: sin campo Motivo (la observación cumple esa función), solo autorización (supervisor o administrador).
   - Rehacer, fecha pasada o anulación con faltante: un solo modal con Motivo y la línea «Incluye un faltante de RD$ {monto}». Una sola autorización cubre las dos cosas.
4. En el ticket, el estado del cuadre es «FALTANTE AUTORIZADO» y la firma lleva el nombre de quien autorizó.

### 3.7 Autorización propia o de otra persona
- **El usuario actual puede autorizar este caso** (supervisor con fecha de hoy, o administrador dentro del plazo): el grupo «¿Quién autoriza?» aparece con **Autorizo yo ({nombre})** marcado por defecto. El campo Usuario se oculta y solo se pide **su contraseña**. Puede cambiar a **Autoriza otra persona**.
- **No puede autorizar este caso:** no aparece el grupo, solo los campos **Usuario** y **Contraseña** de quien autoriza, con la ayuda «Debe autorizar una persona con el permiso "Autorizar cierres de caja".» o, en días anteriores, «Para un día anterior autoriza un administrador.».
- En la auditoría y en el ticket, la autorización propia se muestra como «Autorizó: {nombre} (el mismo usuario)».

### 3.8 Bloqueo por intentos fallidos
- Bajo los campos aparece la ayuda fija: «Por seguridad, si la contraseña falla 5 veces seguidas, ese usuario no podrá autorizar cierres durante 15 minutos.».
- Del 1.º al 4.º fallo, el mensaje es el genérico (§3.2 paso 8). No se informa cuántos intentos quedan, para no revelar si el usuario existe.
- **Quinto fallo con el mismo usuario autorizador en esta pantalla, o respuesta de bloqueo del servidor:** «Demasiados intentos fallidos con este usuario. Espere 15 minutos o pida a otra persona que autorice.». El botón Autorizar se deshabilita mientras el campo Usuario conserve ese valor. Si cambia de usuario o elige «Autoriza otra persona», se rehabilita.
- El bloqueo no afecta al inicio de sesión ni a otras pantallas.
- Ver la duda D-3: el servidor responde con el mismo mensaje genérico (RN-6). Para que el aviso de bloqueo sea fiable hace falta saber si el servidor puede devolver una señal de «bloqueado».

### 3.9 Reimpresión
- Desde el Historial (botón con el N.º, como ahora, o **Reimprimir** en el detalle), desde Conciliación de pagos y desde el aviso B-EXISTE.
- El ticket sale siempre con los **datos guardados** del cierre, nunca con los valores de la pantalla.
  - VÁLIDO original: igual que ahora, añadiendo los nombres en las firmas.
  - VÁLIDO que reemplaza a otro: marca MODIFICADO.
  - ANULADO: marca ANULADO (§4.4).

### 3.10 Duplicado 1230/1231 (HU-10)
- Mientras una fecha tenga dos cierres válidos, al generarla aparece el aviso B-DUPLICADO en lugar de B-EXISTE: «Hay 2 cierres válidos para el {fecha} (N.º 1230 y N.º 1231). Anule el que sobra para que los totales no se cuenten dos veces.», con los botones **Anular N.º 1230** y **Anular N.º 1231**. Rehacer no está disponible hasta resolverlo.
- En el Historial, las dos filas llevan la insignia «Duplicado» (`bg-warning-subtle text-warning-emphasis`).
- El motivo sugerido no se rellena solo. El administrador escribe «Duplicado del cierre N.º 1230».

---

## 4. Pantallas y componentes

### 4.1 Cierre de caja

#### 4.1.1 Estructura (escritorio ≥ 992 px)

```
┌ Cierre de Caja y Cuadre Diario ─────────────────────────────────────────────────┐
│ [Fecha de recepción: 12/12/2026 📅]  [⟳ Generar]          [🖨 Imprimir] [💾 Guardar e imprimir] │
└─────────────────────────────────────────────────────────────────────────────────┘
┌ B-EXISTE  (alert-info, role="status") ──────────────────────────────────────────┐
│ ⓘ Ya existe el cierre N.º 1240 para el 12/12/2026            [Válido]           │
│   Guardado por Ana Pérez el 12/12/2026 a las 6:15 p. m.                          │
│   [👁 Ver cierre guardado] [⟳ Rehacer cierre] [⊘ Anular cierre] [🖨 Reimprimir] │
│ ┌ B-TARDIAS (alert-warning dentro del aviso) ──────────────────────────────────┐ │
│ │ ⚠ 3 facturas recibidas después del cierre · RD$ 4,500.00                     │ │
│ │   No están en el cierre N.º 1240. Rehaga el cierre para incluirlas.          │ │
│ └──────────────────────────────────────────────────────────────────────────────┘ │
└─────────────────────────────────────────────────────────────────────────────────┘
┌ SISTEMA (ESPERADO) ─┐ ┌ CAJA (FÍSICO DIGITAL) ┐ ┌ DIFERENCIA (CUADRE) ──┐
│ RD$ 40,000.00       │ │ RD$ 40,000.00         │ │ RD$ 0.00 (Cuadrado)   │
│ Guardado            │ │ Guardado              │ │ Guardado              │
└─────────────────────┘ └───────────────────────┘ └───────────────────────┘
┌ Desglose de Valores Recibidos (7/12) ───────┐ ┌ Lectura Teórica de Sistema (5/12) ─┐
│ Efectivo [ 30,000.00 ] (solo lectura)       │ │ Cant. Facturas   30   (ahora 33)   │
│ Transf.  [ 10,000.00 ] (solo lectura)       │ │ Subtotal  …          (ahora …)    │
│ Observaciones [ … ] (solo lectura)          │ │ Total     …          (ahora …)    │
└─────────────────────────────────────────────┘ └────────────────────────────────────┘
```

- En **modo vista** (cierre existente), los campos de lo contado y las observaciones son `readonly` (no `disabled`, para que se puedan leer y copiar) y muestran lo **guardado**. Hoy `Cierre_Caja_Generar` los pone en 0.00 aunque exista un cierre, lo que no cumple la HU-2.
- La leyenda «Guardado» bajo cada indicador usa `small text-body-secondary`.
- La columna «(ahora X)» de la Lectura Teórica solo aparece cuando el valor actual difiere del guardado: `small text-warning-emphasis` con el icono `fa-arrow-trend-up`.

#### 4.1.2 Franja de modo Rehacer (R-MODO)

```
┌ R-MODO (alert-warning, borde izquierdo 4px) ────────────────────────────────────┐
│ ⟳ Rehaciendo el cierre N.º 1240 del 12/12/2026                     [✕ Cancelar] │
│   Los totales del sistema se recalcularon con los datos actuales.               │
│   La fecha no se puede cambiar.                                                 │
└─────────────────────────────────────────────────────────────────────────────────┘
 SISTEMA (ESPERADO) RD$ 44,500.00      ← antes RD$ 40,000.00 (+RD$ 4,500.00)
 ...
 Botón principal: [💾 Guardar cambios]  (btn-success, sustituye a «Guardar e imprimir»)
```

- El campo de fecha y Generar quedan deshabilitados mientras dure el modo Rehacer.
- La primera vez que se pulsa Guardar se valida en pantalla (§3.2 paso 4) y luego se abre el modal.

#### 4.1.3 Botones del aviso B-EXISTE según el caso

| Caso | Ver | Rehacer | Anular | Reimprimir |
|---|---|---|---|---|
| Válido de hoy (usuario con «Cierre de caja») | Sí | Sí | Sí | Sí |
| Válido de un día anterior dentro del plazo | Sí | Sí (autoriza un administrador) | Sí (autoriza un administrador) | Sí |
| Válido fuera del plazo (más de 31 días) | Sí | No | No | Sí |
| Dos válidos en la fecha | B-DUPLICADO | No | Anular cada uno | Sí |

Los botones no disponibles **no se muestran**: no se dejan deshabilitados sin explicación. Fuera del plazo se muestra el texto B-FUERA.

#### 4.1.4 Avisos de la pantalla (textos exactos)

| Código | Clase | Texto |
|---|---|---|
| B-EXISTE | `alert alert-info` | «Ya existe el cierre N.º {id} para el {fecha}» + «Guardado por {nombre} el {fecha} a las {hora}.» + insignia de estado. Si reemplaza a otro, añade «Reemplaza al N.º {id_anterior}.» |
| B-TARDIAS | `alert alert-warning` | «{n} factura(s) recibida(s) después del cierre · RD$ {monto}» + «No están en el cierre N.º {id}. Rehaga el cierre para incluirlas.» |
| B-PASADA | `alert alert-info` | «El {fecha} no tiene cierre. Como es un día anterior, para guardarlo hace falta un motivo y la autorización de un administrador.» |
| B-FUERA | `alert alert-secondary` | «Este cierre tiene más de 31 días y ya no se puede cambiar. Puede verlo y reimprimirlo.» Sin cierre: «Esta fecha tiene más de 31 días. Ya no se puede crear su cierre.» |
| B-DUPLICADO | `alert alert-danger` | Texto de §3.10 |
| Sin facturas | Notificación de aviso | «No hay facturas recibidas el {fecha}. No hay nada que cerrar.» |

### 4.2 Modal de autorización (componente reutilizable)

Un solo componente con variantes: Rehacer, Anular, Fecha pasada y Faltante. Usa `modal-dialog-centered`; `modal-lg` solo cuando muestra el resumen antes y después.

```
┌──────────────────────────────────────────────────────────────┐
│                    ┌────┐                                     │
│                    │ 🛡 │  (bg-warning-subtle / bg-danger-subtle en Anular)
│                    └────┘                                     │
│        Autorizar cambio del cierre N.º 1240                   │  ← h5 id="authTitulo"
│        Fecha del cierre: 12/12/2026 · Hoy                     │
│ ┌ Resumen (solo Rehacer) ───────────────────────────────────┐ │
│ │ Campo                 Antes           Después            │ │
│ │ Facturas              30              33                 │ │
│ │ Sistema (esperado)    RD$ 40,000.00   RD$ 44,500.00      │ │
│ │ Efectivo contado      RD$ 30,000.00   RD$ 34,500.00      │ │
│ │ Diferencia            RD$ 0.00        RD$ 0.00           │ │
│ └───────────────────────────────────────────────────────────┘ │
│ ⚠ Incluye un faltante de RD$ 200.00   (solo si aplica)       │
│                                                              │
│ MOTIVO DEL CAMBIO *                                          │
│ [ Faltaban 3 recepciones tardías                         ]   │
│ Mínimo 10 caracteres · 31 / 500                              │
│                                                              │
│ ¿QUIÉN AUTORIZA?  (solo si el usuario puede autorizar)       │
│ (•) Autorizo yo (Ana Pérez)   ( ) Autoriza otra persona      │
│                                                              │
│ USUARIO DE QUIEN AUTORIZA *   (oculto si «Autorizo yo»)      │
│ [ jperez                                                 ]   │
│ CONTRASEÑA *                                                 │
│ [ ••••••••                                   ] [👁 Mostrar]  │
│ Debe autorizar una persona con el permiso                    │
│ "Autorizar cierres de caja".                                 │
│ Por seguridad, si la contraseña falla 5 veces seguidas,      │
│ ese usuario no podrá autorizar cierres durante 15 minutos.   │
│                                                              │
│ ┌ role="alert" ─────────────────────────────────────────────┐ │
│ │ ⚠ Autorización no válida. Revise el usuario y la contraseña.│
│ └───────────────────────────────────────────────────────────┘ │
│                         [Cancelar]  [🛡 Autorizar y guardar] │
└──────────────────────────────────────────────────────────────┘
```

**Títulos y botón principal por variante**

| Variante | Título | Botón principal | Color |
|---|---|---|---|
| Rehacer | «Autorizar cambio del cierre N.º {id}» | «Autorizar y guardar» | `btn-success` |
| Anular | «Anular el cierre N.º {id} del {fecha}» | «Anular cierre» | `btn-danger` |
| Fecha pasada | «Autorizar cierre del {fecha}» | «Autorizar y guardar» | `btn-success` |
| Faltante (cierre nuevo de hoy) | «Autorizar cierre con faltante de RD$ {monto}» | «Autorizar y guardar» | `btn-success` |

**Etiquetas del motivo:** «Motivo del cambio» en Rehacer y Fecha pasada, y «Motivo de la anulación» en Anular. Marcador de posición en Rehacer: «Ej.: Faltaban 3 recepciones de la tarde». En Anular: «Ej.: Duplicado del cierre N.º 1230».

**Mensajes de validación (en línea, bajo el campo, `invalid-feedback` + `aria-invalid="true"`)**

| Caso | Texto |
|---|---|
| Motivo vacío o corto | «Escriba un motivo de al menos 10 caracteres.» |
| Usuario vacío | «Escriba el usuario de quien autoriza.» |
| Contraseña vacía | «Escriba la contraseña.» |

**Mensajes del servidor (caja `alert alert-danger` con `role="alert"` encima de los botones)**

| Caso | Texto |
|---|---|
| Credenciales o permiso no válidos | «Autorización no válida. Revise el usuario y la contraseña.» |
| Bloqueo | «Demasiados intentos fallidos con este usuario. Espere 15 minutos o pida a otra persona que autorice.» |
| Concurrencia | «Este cierre ya fue modificado por {nombre} a las {hh:mm}. Vuelva a generarlo.» + botón [Volver a generar] |
| Datos cambiados | «Los datos cambiaron desde que generó el cierre. Vuelva a generarlo.» + botón [Volver a generar] |
| Fuera de plazo (el servidor lo rechaza) | «Este cierre tiene más de 31 días y ya no se puede cambiar.» |
| Cierre ya anulado | «Este cierre ya está anulado. Vuelva a generar la fecha para ver el cierre vigente.» |
| Sin permiso para la acción | «No tiene permiso para hacer esto. Pida acceso a un administrador.» |
| Red | «No se pudo conectar con el servidor. Intente de nuevo.» |

**Estados**

- **Inicial:** el botón principal está habilitado. La validación se hace al pulsar; no se deshabilita en silencio.
- **Enviando:** botón con spinner y el texto «Autorizando…» (o «Anulando…»). Cancelar, Escape y el clic fuera del modal se desactivan (`data-bs-backdrop="static"`, `keyboard:false` temporal). Los campos pasan a `readonly`.
- **Error:** se borra **solo la contraseña**. El motivo, el usuario y la opción elegida se conservan. El foco va a la contraseña, o al campo inválido si el error es de validación.
- **Éxito:** se cierra el modal, aparece el mensaje de éxito (`Global.notificar_succes`) y el foco vuelve al botón principal de la pantalla.
- **Bloqueado:** botón principal deshabilitado, con el mensaje de bloqueo visible.
- La contraseña **no se recorta con trim**. El modal actual de Eliminar factura hace `.trim()` sobre la contraseña.

**Mensajes de éxito**

| Acción | Título | Texto |
|---|---|---|
| Cierre nuevo | «Cierre guardado» | «Cierre N.º {id} guardado e impreso.» |
| Rehacer | «Cierre modificado» | «Cierre N.º {nuevo} guardado. Reemplaza al N.º {viejo}.» |
| Fecha pasada | «Cierre guardado» | «Cierre N.º {id} guardado para el {fecha}.» |
| Anular | «Cierre anulado» | «Cierre N.º {id} anulado. El {fecha} queda sin cierre.» |

### 4.3 Historial de cierres

#### 4.3.1 Filtros e indicadores

```
[Fecha Inicial 📅] [Fecha Final 📅] [Mostrar: Válidos ▾] [⟳ Consultar]
                                     (Válidos | Anulados | Todos)
┌ TOTAL CIERRES ┐┌ EFECTIVO ENTREGADO ┐┌ TRANSF. VALIDADAS ┐┌ BALANCE DIFERENCIAS ┐
│ 5             ││ RD$ …              ││ RD$ …             ││ RD$ …               │
└───────────────┘└────────────────────┘└───────────────────┘└─────────────────────┘
ⓘ Los indicadores suman solo los cierres válidos. (small text-body-secondary, siempre visible)
```

- El filtro `Mostrar` es un `select` con la etiqueta visible «Mostrar». El valor por defecto es **Válidos**.
- Con «Anulados» o «Todos», los indicadores **siguen sumando solo los válidos** del rango y la nota lo dice: «Los indicadores suman solo los cierres válidos ({n}). Los anulados mostrados no se suman.».

#### 4.3.2 Tabla

Columnas: `ID (🖨) | Fecha/Hora | Cajero | Estado | Facturas | Subtotal | Envío | Total | Pagada | Recolectado | Cuadre | Acciones`

Celda **Estado** (insignia más una línea de detalle):

| Estado | Insignia | Línea de detalle (`small`) |
|---|---|---|
| Válido de hoy | `bg-success-subtle text-success-emphasis` «Válido» | «Reemplaza al N.º {id}» si aplica |
| Válido de un día anterior | `bg-success-subtle text-success-emphasis` «Válido · Bloqueado» con el icono `fa-lock` y un `title`: «Día anterior: para cambiarlo hace falta un administrador» | «Reemplaza al N.º {id}» si aplica |
| Anulado con reemplazo | `bg-danger-subtle text-danger-emphasis` «Anulado» | «Reemplazado por N.º {id}» (enlace que filtra o resalta ese cierre) |
| Anulado sin reemplazo | `bg-danger-subtle text-danger-emphasis` «Anulado» | «Anulado sin reemplazo» |
| Duplicado (transitorio) | Se añade `bg-warning-subtle text-warning-emphasis` «Duplicado» | «Otro cierre válido el mismo día» |

- Las filas anuladas mantienen el fondo blanco y los montos en `text-body-secondary` (4.69:1). No se usa tachado ni opacidad, porque bajan el contraste. La insignia es la que comunica el estado.
- La celda **Cuadre** añade «AUTORIZADO» debajo de FALTANTE cuando aplica.
- **Acciones:** botón `btn btn-outline-secondary btn-sm` con `fa-eye` y el texto visible «Detalle» (no solo el icono), que abre el modal 4.3.3.

**Estados de la tabla (textos exactos):**
- Cargando: «Cargando cierres…» con spinner (sustituye a «Procesando registros históricos en el servidor…»).
- Vacío con Válidos: «No hay cierres válidos entre el {desde} y el {hasta}.»
- Vacío con Anulados: «No hay cierres anulados entre el {desde} y el {hasta}.»
- Vacío con Todos: «No hay cierres entre el {desde} y el {hasta}.»
- Error: «No se pudieron cargar los cierres. Intente de nuevo.» + [Reintentar] (sustituye a «Fallo crítico de red…»).
- Rango inválido: «Elija una fecha inicial y una final.» / «La fecha inicial no puede ser posterior a la final.»

#### 4.3.3 Modal de detalle y auditoría

```
┌ Cierre N.º 1241 · 12/12/2026                 [Válido] ✕ ┐
│ [ Datos ] [ Historial de cambios (2) ]                  │
│─────────────────────────────────────────────────────────│
│ Pestaña Datos: totales del sistema, contado, diferencia,│
│ observaciones, Guardó: Ana Pérez · 12/12 6:15 p. m.,    │
│ Autorizó: Juan Rosa (si aplica), enlace de reemplazo.   │
│─────────────────────────────────────────────────────────│
│ Pestaña Historial de cambios (más reciente arriba):     │
│                                                         │
│ ⟳ Modificación · 12/12/2026 8:40 p. m.                  │
│   Ejecutó: Ana Pérez · Autorizó: Juan Rosa              │
│   Motivo: «Faltaban 3 recepciones tardías»              │
│   ┌ Campo               Antes          Después ┐        │
│   │ Facturas            30             33      │        │
│   │ Sistema (esperado)  RD$ 40,000.00  RD$ 44,500.00 │  │
│   │ Efectivo contado    RD$ 30,000.00  RD$ 34,500.00 │  │
│   │ Observaciones       —              «Incluye …»   │  │
│   └──────────────────────────────────────────────┘      │
│   Cierre N.º 1240 → reemplazado por N.º 1241            │
│                                                         │
│ ✕ Intento fallido · 12/12/2026 8:38 p. m.  (solo admin) │
│   Intentó: Ana Pérez · Usuario indicado: jrosa          │
│                                                         │
│ ＋ Creación · 12/12/2026 6:15 p. m.                     │
│   Guardó: Ana Pérez (cierre N.º 1240)                   │
│─────────────────────────────────────────────────────────│
│ [🖨 Reimprimir] [⟳ Rehacer] [⊘ Anular]        [Cerrar]  │
└─────────────────────────────────────────────────────────┘
```

- Hay una entrada por acción de toda la **cadena** (1240 → 1241): «Creación», «Modificación», «Anulación», «Cierre de fecha pasada», «Guardado con faltante», «Intento fallido», «Bloqueo de 15 minutos» y «Acceso denegado».
- La tabla antes/después muestra **solo los campos que cambiaron**, con «—» para los valores vacíos. «Después» va en negrita y sin color, para no depender del color.
- Las entradas de intentos fallidos y bloqueos solo las ven los administradores (duda D-5).
- **Rehacer** desde el Historial lleva al Cierre de caja con la fecha cargada y el modo Rehacer activo. **Anular** abre el modal §4.2 encima de este. Solo se muestran si el cierre es válido y está dentro del plazo.
- Estados de la pestaña:
  - Cargando: «Cargando historial de cambios…».
  - Vacío: «Este cierre no tiene cambios. Se guardó una sola vez.».
  - Error: «No se pudo cargar el historial de cambios. Intente de nuevo.» + [Reintentar].
- No hay botones para editar ni borrar registros.

### 4.4 Ticket impreso (80 mm, blanco y negro)

Las marcas solo usan negro, bordes y peso de letra. La impresora térmica no reproduce grises ni marcas de agua.

```
        [LOGO]
 SMART LOGISTIC SOLUTIONS
 COMPROBANTE DE CIERRE DIARIO
╔══════════════════════════════╗   ← solo ANULADO: borde 3px, 22px, negrita,
║          ANULADO             ║     arriba y repetido al pie
║ Anulado el 12/12/2026 8:40 pm║
║ Reemplazado por N.º 1241     ║     (o «Sin reemplazo»)
║ Motivo: Duplicado del …      ║
╚══════════════════════════════╝
┌──────────────────────────────┐   ← solo un cierre que reemplaza a otro: borde 1px, 13px
│ MODIFICADO · Reemplaza al    │
│ N.º 1240                     │
│ Motivo: Faltaban 3 recep…    │
│ Autorizó: Juan Rosa          │
└──────────────────────────────┘
 CIERRE N.º: 1241                  ← nuevo: el ticket actual no muestra el número
 FECHA CIERRE: 12/12/2026
 HORA CIERRE: 08:40:12 PM
 … (secciones actuales sin cambios) …
 ESTADO DEL CUADRE: FALTANTE AUTORIZADO   (si aplica)
 Notas / Observaciones: …
┌ CAJERO EN TURNO ┐┌ AUDITOR / SUPERVISOR ┐
│                 ││                      │
│─────────────────││──────────────────────│
│ Ana Pérez       ││ Juan Rosa            │  ← nombre de quien guardó / autorizó
│ Firma / Entrega ││ Firma / Verifica     │
└─────────────────┘└──────────────────────┘
╔══════════ ANULADO ═══════════╗  (repetido al pie, solo anulados)
```

- Si el cierre no tuvo autorización (cierre normal de hoy), la casilla «AUDITOR / SUPERVISOR» queda con la línea en blanco, como ahora, para firmar a mano.
- Si hubo autorización propia, la firma muestra el nombre de esa persona en las dos casillas. Ver la duda D-4.
- El pie «Este documento representa un histórico de cierre inmutable…» se mantiene. En los anulados, se añade encima «Este cierre no es válido. Consulte el cierre vigente.».
- Para que el texto «Ninguna anotación registrada.» de la vista coincida con el de los JS, se propone unificarlo en «Sin observaciones.».

### 4.5 Aviso en la Torre de control

Es un elemento nuevo de «Para atender» (`TC_Alertas`), **solo para administradores** y durante las 24 horas siguientes a cada cambio:

```
[🗄 ámbar] 2 cierre(s) de caja modificado(s) o anulado(s) en las últimas 24 horas
           Historial de cierres → revisa quién autorizó y por qué
```

- Objeto: `{ ico: 'caja', c: 'ambar', cls: 'text-warning', t: '{n} cierre(s) de caja modificado(s) o anulado(s) en las últimas 24 horas', s: 'Historial de cierres → revisa quién autorizó y por qué', ir: 'Cierre_Caja/Historial' }`. Sigue el formato «factura(s)» de los avisos vecinos.
- Si en esas 24 horas hubo un cierre **con faltante autorizado**, aparece una segunda línea con el mismo formato: «{n} cierre(s) guardado(s) con faltante en las últimas 24 horas». Ver la duda D-6.
- El aviso existente «No hay cierre de caja de ayer» debe contar **solo cierres válidos**. Si se anula sin reemplazo el cierre de ayer, el aviso vuelve a aparecer.
- Ideal: abrir el Historial con el filtro «Todos» y el rango de las últimas 24 horas. Si `SLS_Abrir_Modulo` no admite parámetros, basta con abrir el Historial.

### 4.6 Pantalla de permisos (Usuarios → Configuración de Accesos)

Nuevo grupo en la tarjeta inferior (borde `border-info`), en la columna «Reportes/Otros» o en una columna propia «Caja», con el mismo formato `h6 small fw-bold border-bottom`:

```
🗄 Cierre de caja
[ ] Cierre de caja
    Ver, generar, guardar e imprimir cierres; pedir cambios.
[ ] Autorizar cierres de caja        (text-danger, como los permisos sensibles)
    Autoriza con su contraseña cambios, anulaciones y
    faltantes del mismo día.
```

- Los dos checkboxes **llevan `<label for>`**. Hoy la mayoría de las etiquetas de esta pantalla no tienen `for`, así que pulsar el texto no marca la casilla y el lector de pantalla no las asocia.
- **Dependencia:** al marcar «Autorizar cierres de caja» se marca también «Cierre de caja». Al desmarcar «Cierre de caja» se desmarca también «Autorizar». Debajo aparece el texto `small text-body-secondary`: «Autorizar requiere también el permiso Cierre de caja.».
- Para los administradores, una nota fija en el grupo: «Los administradores pueden autorizar días anteriores (hasta 31 días) aunque no tengan esta casilla.».
- **Riesgo:** el botón «Marcar Todo» también marca «Autorizar cierres de caja». Ver la duda D-7.

---

## 5. Especificación de componentes

- **Insignias de estado:** siempre texto e icono; nunca solo color. Pastel de Bootstrap 5.3: `*-subtle` de fondo y `*-emphasis` de texto.
- **Indicadores del Cierre de caja:** se conserva el diseño actual (borde izquierdo de 4 px de color con el valor grande). Solo se añade la leyenda «Guardado» o «antes RD$ X (+RD$ Y)».
- **Tabla antes/después:** `table table-sm` con `<caption class="visually-hidden">Cambios del cierre N.º {id}</caption>`, `th scope="col"` y los montos alineados a la derecha con el formato `Global.formatoNumeroATexto`.
- **Línea de tiempo de la auditoría:** `list-group` donde cada entrada es un `article` con `h6` (acción) y el icono decorativo con `aria-hidden="true"`.

## 6. Estados de UI por pantalla

| Pantalla | Carga | Vacío | Error | Éxito | Deshabilitado |
|---|---|---|---|---|---|
| Cierre de caja | Generar muestra spinner y el texto «Calculando…». Guardar queda deshabilitado | «No hay facturas recibidas el {fecha}. No hay nada que cerrar.» | «No se pudieron calcular los totales. Intente de nuevo.» | Mensaje de §4.2 + impresión | Guardar sin Generar o con cierre existente. Fecha y Generar en el modo Rehacer |
| Sin permiso | — | — | Vista `_SinPermiso` actual: «No tienes permisos suficientes para realizar esta acción.» | — | La opción no aparece en el menú |
| Modal de autorización | «Autorizando…» / «Anulando…» | — | §4.2 | Se cierra y aparece el mensaje | Bloqueo, envío en curso |
| Historial | «Cargando cierres…» | Textos de §4.3.2 | «No se pudieron cargar los cierres. Intente de nuevo.» | — | — |
| Detalle y auditoría | «Cargando historial de cambios…» | «Este cierre no tiene cambios. Se guardó una sola vez.» | «No se pudo cargar el historial de cambios. Intente de nuevo.» | — | Rehacer y Anular no aparecen si el cierre está anulado o fuera del plazo |
| Torre de control | La existente | «Todo al día. No hay nada pendiente.» | La existente | — | — |
| Conciliación de pagos | La existente | Una fecha cuyo único cierre está anulado aparece como «sin cierre» | La existente | — | — |

Conciliación de pagos: solo lista y suma cierres válidos. Debajo de los indicadores se añade la nota «Solo cierres válidos.». El ticket que reimprime desde ahí usa el mismo componente con marcas (§4.4).

## 7. Design system aplicado

- **No existe `design-system/<proyecto>/MASTER.md`.** No se generó con `--persist` porque eso escribe en el repositorio y la tarea prohíbe modificarlo. Además, el proyecto ya tiene un lenguaje visual consolidado. Se usan como tokens los de Bootstrap 5.3 y los que ya aparecen en las pantallas revisadas:
  - **Color:** `success #198754`, `danger #dc3545`, `primary`, `--bs-*-subtle` / `--bs-*-emphasis`, enlace corporativo `#1a606c` (7.2:1 sobre blanco) y `text-body-secondary #6c757d` (4.69:1 sobre blanco).
  - **Tipografía:** la del layout. Etiquetas en `x-small fw-bold text-uppercase text-muted`, cifras en `h3/h4 fw-bold`, tablas a `0.82rem`. Ticket: Arial de 9 a 13 px, con la marca ANULADO a 22 px.
  - **Espaciado y forma:** `card shadow-sm border-0`, borde izquierdo de 4 px en los indicadores, `rounded-4` en el icono del modal y `g-3` / `g-4` en las grillas.
- Si el dueño quiere un MASTER, se puede generar más adelante con autorización: `search.py "logistics admin panel cash closing" --design-system --persist -p "SLS" --output-dir "<repo>"`.

## 8. Accesibilidad WCAG 2.1 AA

**Modal de autorización**
- [ ] `role="dialog"`, `aria-modal="true"`, `aria-labelledby="authTitulo"` y `aria-describedby` apuntando al resumen o a la advertencia.
- [ ] **Foco inicial:** el Motivo si existe. Si no, la Contraseña cuando está elegido «Autorizo yo», y el Usuario en el resto de casos.
- [ ] **Foco atrapado** dentro del modal (Bootstrap). Tab y Shift+Tab recorren: motivo → opciones → usuario → contraseña → Mostrar → Cancelar → botón principal.
- [ ] **Enter** en Usuario o Contraseña envía el formulario (`<form>` con `type="submit"`). **Escape** cancela, salvo durante el envío. **Espacio** activa los botones y opciones.
- [ ] Al cerrar, el foco **vuelve al botón** que abrió el modal. Tras un éxito que cambia la pantalla, va al título del aviso B-EXISTE (`tabindex="-1"`).
- [ ] Los errores del servidor van en `role="alert"`. Los de campo, en `aria-invalid="true"` con `aria-describedby` apuntando al texto del error.
- [ ] Contador del motivo asociado con `aria-describedby`, sin `aria-live`, para no anunciar cada tecla.
- [ ] Botón Mostrar/Ocultar contraseña con `aria-pressed` y la etiqueta «Mostrar contraseña» / «Ocultar contraseña».
- [ ] Contraseña con `autocomplete="current-password"`. En «Autoriza otra persona», el usuario lleva `autocomplete="off"` para que el navegador no rellene la sesión actual.

**Contraste (verificado con los valores de Bootstrap 5.3)**
- [ ] Texto blanco sobre `#198754` y `#dc3545`: 4.53:1. **Pasa**.
- [ ] `*-emphasis` sobre `*-subtle` (insignias y avisos): 7:1 o más. **Pasa**.
- [ ] `#6c757d` sobre blanco: 4.69:1. **Pasa**. Sobre `bg-light #f8f9fa`: 4.48:1. **No pasa**: no se usa `text-muted` para texto informativo dentro de `bg-light` en los componentes nuevos.
- [ ] **Hallazgos en pantallas existentes:** en los indicadores del Historial, `text-info #0dcaf0` (≈1.9:1) en «Transf. validadas» y `text-warning #ffc107` (≈1.6:1) en el balance con sobrante **no pasan**. Se recomienda `text-info-emphasis` / `text-warning-emphasis` aprovechando que se toca la pantalla.
- [ ] Ticket: negro sobre blanco.

**Tamaño de los objetivos**
- [ ] Los botones nuevos del modal y del aviso B-EXISTE tienen 44 px de alto mínimo (`btn` normal + `min-height:44px`). Los `btn-sm` actuales miden unos 31 px. Se mantienen en la barra existente por coherencia, pero los nuevos usan 44 px.
- [ ] Las opciones «Autorizo yo / Otra persona» usan `form-check` con la etiqueta completa clicable y 44 px de alto.

**Foco visible y teclado**
- [ ] `:focus-visible` de Bootstrap (anillo de 0.25 rem) en todos los controles. No se quita el `outline` en `.btn-link` (el botón del N.º en el Historial).
- [ ] Las insignias de estado no son interactivas. El enlace «Reemplazado por N.º X» es un `<button>` alcanzable con Tab.
- [ ] El estado nunca se comunica solo por color: siempre lleva el texto «Válido», «Anulado» o «FALTANTE».

## 9. Responsive

- **≥ 992 px:** la distribución de 4.1.1. Los botones del aviso B-EXISTE van en una sola fila.
- **576–991 px:** los indicadores pasan a 1 columna por debajo de 576 px (como ahora). El aviso apila el texto y los botones en dos filas de dos. El modal ocupa todo el ancho útil.
- **< 576 px:** los botones del aviso van a ancho completo y en este orden: Ver, Rehacer, Anular, Reimprimir. La tabla antes/después del modal pasa a pares «Campo: antes → después» en lista. La tabla del Historial conserva `table-responsive` con desplazamiento horizontal, y la columna Estado va justo después de Fecha, para que se vea sin desplazar.
- No se oculta ningún dato en móvil.

## 10. Decisiones visuales para el README

1. **Autorización en un solo modal:** rehacer, anular, crear un cierre pasado o guardar con faltante usan el mismo modal con motivo, la opción «Autorizo yo / otra persona» y contraseña. Una sola autorización cubre todo.
2. **Cierre existente visible:** al generar una fecha que ya tiene cierre, se muestran sus datos guardados en modo lectura y las recepciones que llegaron después.
3. **Estados en el Historial:** cada cierre lleva la insignia «Válido», «Válido · Bloqueado» o «Anulado» con su enlace de reemplazo. Los indicadores suman solo los válidos.
4. **Auditoría a la vista:** el detalle de cada cierre muestra quién guardó, quién autorizó, el motivo y una tabla antes/después con los campos cambiados.
5. **Ticket con marcas:** los anulados se reimprimen con «ANULADO» grande arriba y abajo, y los rehechos con «MODIFICADO». Las firmas llevan el nombre de quien guardó y de quien autorizó.

## 11. Necesidades de datos para el arquitecto

- **Generar:** totales actuales; cierre válido de la fecha (id, estado, contado, observaciones, quién lo guardó, fecha y hora, id reemplazado); cantidad y monto de facturas recibidas después del cierre; lista de cierres válidos si hay más de uno; si la fecha está dentro del plazo; si la fecha quedó sin cierre por una anulación (id).
- **Capacidades del usuario actual para esa fecha:** si puede operar, si puede autorizarse a sí mismo en este caso y su nombre. Los dos datos van al modal.
- **Una marca de versión o sello** del cierre y de los totales para detectar la concurrencia y los datos cambiados (RN-10).
- **Respuesta de autorización:** distinguir, al menos para la UX, entre éxito, no válida, bloqueo (ver D-3), concurrencia (nombre y hora), datos cambiados, fuera de plazo, ya anulado y sin permiso.
- **Historial:** estado, «Bloqueado» (fecha < hoy), id reemplaza / reemplazado por, si está duplicado, si tiene faltante autorizado y nombres de quien guardó y quien autorizó. Indicadores calculados solo con válidos, sea cual sea el filtro.
- **Auditoría:** las entradas de la cadena con acción, fecha y hora, quién ejecutó, quién autorizó, si fue autorización propia, motivo y la lista campo/antes/después. Los intentos fallidos solo se devuelven a los administradores.
- **Ticket:** número de cierre, estado, fecha y hora de anulación, motivo, reemplazos, nombre de quien guardó y nombre de quien autorizó, siempre desde los datos guardados.
- **Torre de control:** el conteo de cierres modificados o anulados en las últimas 24 horas (y, si se aprueba, el de faltantes autorizados), y `CIERRE_AYER` contando solo válidos.
- **Permisos:** dos campos nuevos en las restricciones del usuario.

## 12. Hallazgos en el código actual (para el arquitecto, sin corregir aquí)

1. **Las observaciones no se guardan:** `Cierre_Caja_Insertar` lee `#txtObservacionesCierre_Caja`, pero el textarea es `#txtObservaciones_Cierre_Caja`. Esto bloquea la observación obligatoria del faltante.
2. **La impresión desde el Cierre de caja no envía `OBSERVACIONES`** (`Imprimir_Cierre_Caja` no lo incluye en `dataParaImprimir`).
3. **Generar con un cierre existente pone lo contado en 0.00** y no muestra los datos guardados (no cumple la HU-2).
4. **`window.Imprimir_Cierre_Caja_Tiket` se define en `Cierre_Caja.js` y en `Cierre_Caja_Historial.js`.** Con la carga por AJAX, el último cargado gana. Además, hay copias del render del ticket en `Conciliacion_Pago.js`. Las marcas nuevas tendrían que hacerse tres veces: se recomienda una sola función de render.
5. **El modal de «Eliminar factura» recorta la contraseña con `.trim()`** y no atrapa el foco. No se debe copiar tal cual.
6. **Pantalla de permisos:** la mayoría de las etiquetas de los checkboxes no tienen `for`.
7. **Contraste de los indicadores del Historial:** `text-info` / `text-warning` no pasan AA (§8).
8. **Falta verificar** si el datepicker del Cierre de caja permite fechas futuras (no tiene `maxDate`).

## 13. Dudas abiertas

- **D-1 (dueño):** ¿El faltante en un cierre nuevo de **hoy** lo autoriza un supervisor, o solo un administrador? Propuesta UX: la misma regla que Rehacer (supervisor el mismo día; administrador en días anteriores).
- **D-2 (dueño):** ¿La observación obligatoria del faltante tiene también un mínimo de 10 caracteres? Propuesta: sí, para que sea coherente con el motivo.
- **D-3 (arquitecto):** la RN-6 exige el mismo mensaje genérico para todo fallo, pero la UX necesita saber cuándo hay bloqueo. Propuesta: el servidor devuelve una señal de «bloqueado» solo después del 5.º fallo o mientras dure el bloqueo, con el texto de §3.8, y un contador en pantalla como respaldo. Si no se acepta, el usuario solo verá «Autorización no válida» durante 15 minutos.
- **D-4 (dueño):** con autorización propia, ¿el ticket pone el mismo nombre en «CAJERO EN TURNO» y en «AUDITOR / SUPERVISOR», o deja la casilla del auditor en blanco para firmar a mano?
- **D-5 (dueño, P12 de la spec, sin decidir):** ¿Quién ve la auditoría? Propuesta: todos los usuarios con «Cierre de caja» ven las acciones, y solo los administradores ven los intentos fallidos y los bloqueos.
- **D-6 (dueño):** ¿El aviso de la Torre incluye los cierres con faltante autorizado?
- **D-7 (dueño):** ¿«Marcar Todo» en Permisos debe excluir «Autorizar cierres de caja»?
- **D-8 (dueño, P9, sin decidir):** la lista de usuarios con los permisos nuevos el día del despliegue.
- **D-9 (arquitecto):** ¿El modal de autorización se hace con Bootstrap (recomendado) en lugar de `swal` v1?
- **D-10 (dueño):** la etiqueta «Válido · Bloqueado» puede confundirse con el bloqueo por intentos. ¿Se cambia a «Válido · Día cerrado»? Por ahora se mantiene el texto de la spec.

## 14. Trazabilidad (ui-ux-pro-max)

Script: `~/.claude/plugins/synced/…/ui-ux-pro-max~g3/src/ui-ux-pro-max/scripts/search.py` (intérprete `python`).

| Comando | Resultado usado |
|---|---|
| `search.py "password confirmation modal" --domain ux` | Mostrar u ocultar la contraseña. Confirmar antes de acciones irreversibles (Anular). Mensaje de éxito breve |
| `search.py "audit log diff" --domain ux` | 0 resultados; se reintentó (abajo) |
| `search.py "history table status" --domain ux` | Desplazamiento horizontal de la tabla en móvil. Carga, éxito o error al enviar. Estado anunciado sin mover el foco |
| `search.py "modal focus keyboard" --domain ux` | Anillo de foco visible en todos los controles del modal. El foco no queda oculto |
| `search.py "error message form" --domain ux` | `role="alert"` en los errores. Etiquetas con `for` (hallazgo 6) |
| `--design-system --persist` | **No ejecutado**: escribe en el repo (prohibido en esta tarea) y el proyecto ya tiene un sistema visual propio |

La línea de tiempo de la auditoría y la tabla antes/después son un **fallback sin coincidencia** en la base: se basan en el patrón de traza cronológica de [[GeboArt.Dev/Proyectos/Smart Logic Solutions/UX/UX - Bot WhatsApp y trazabilidad por factura|UX - Bot WhatsApp y trazabilidad por factura]].

Diseño UX listo para el arquitecto.

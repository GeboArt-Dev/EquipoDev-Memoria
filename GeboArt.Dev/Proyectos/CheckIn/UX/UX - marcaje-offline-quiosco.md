---
tipo: ux
proyecto: CheckIn
backlog: "#24 (relacionadas #19 y #20)"
estado: aprobado (dueño, 2026-12-10, con todas las recomendaciones)
fecha: 2026-12-10
autor: ux-designer
tags: [CheckIn, ux]
---
# UX - Marcaje sin conexión en el quiosco (offline seguro)

Proyecto: [[GeboArt.Dev/Proyectos/CheckIn/CheckIn]] · Spec: [[GeboArt.Dev/Proyectos/CheckIn/Specs/Spec - marcaje-offline-quiosco|Spec - Marcaje sin conexión en el quiosco (aprobada 2026-12-10)]] · Decisión: [[GeboArt.Dev/Proyectos/CheckIn/Decisiones/Decision - revocar-adr034-cola-offline-quiosco|Revocar ADR 034 §4.3 (solo quioscos)]] · Design system: [[GeboArt.Dev/Proyectos/CheckIn/MASTER|MASTER.md]] · Formato de referencia: [[GeboArt.Dev/Proyectos/CheckIn/UX/UX - solicitudes-permiso-colaborador|UX - solicitudes-permiso-colaborador]]

> **Decisiones del dueño que este diseño da por cerradas (2026-12-10):** todas las recomendaciones P-1..P-16 de la spec. Las que mueven la interfaz: **P-4** (sin red, PIN + selfie obligatoria siempre), **P-5** (padrón mínimo: el quiosco puede mostrar el primer nombre), **P-6** (sin red el quiosco no pide el tipo de evento; lo asigna el sistema y, si es ambiguo, queda «Tipo por confirmar»), **P-7** (marcas limpias aprobadas solas con rótulo; duplicado = 2 min en el mismo quiosco), **P-8** (quiosco revocado), **P-10** (cierre de nómina: advertir y exigir motivo, sin bloquear), **P-11** (hora elegida por el supervisor con nota; ante duda, la más favorable), **P-14** (alerta a las 4 h, configurable).
>
> Este documento no define endpoints, almacenamiento, cifrado ni rutas definitivas: las rutas son propuestas para que el architect las confirme. No introduce tokens ni librerías.
>
> **Adenda 1 (2026-12-10):** K3.3, el camino «sin consentimiento» de §3.1, el texto bajo la cámara de K1 y el escenario HU-8 quedan sustituidos por la sección [Adenda 1 (2026-12-10)](#adenda-1-2026-12-10) al final de este documento.
>
> **Adenda 2 (2026-12-11):** los textos de equipo mínimo (aviso tras vincular, detalle de K0 y nota de compatibilidad de D1) son los de la sección [Adenda 2 (2026-12-11): textos de equipo mínimo](#adenda-2-2026-12-11-textos-de-equipo-mínimo) al final de este documento.

---

## 1. Historias cubiertas

| HU | Prioridad | Pantallas |
|---|---|---|
| HU-1 Marcar sin conexión | Must | K1 (estación), K2 (confirmación offline), K3 (errores) |
| HU-2 Estado de conexión visible | Must | K0 (indicador de 5 estados) |
| HU-3 Sincronización automática | Must | K0 estado «Enviando marcas» |
| HU-4 Datos protegidos y borrados | Must | K0 (sin vista de la cola), K4 (desvinculación con cola) |
| HU-5 Revisión «Registrada sin conexión» | Must | A1 (filtro y filas), A2 (detalle) |
| HU-6 Reloj no fiable | Must | A2 bloque de horas, A3 elección de hora con nota |
| HU-7 Quiosco revocado o suspendido | Must | K3.4-K3.6, A2 banderas, D2 (descartar lote) |
| HU-8 Baja, sin consentimiento, PIN incorrecto | Must | K3.3 (sin consentimiento; ver Adenda 1), A3b (identidad no verificada), A4 (intentos rechazados) |
| HU-9 Duplicadas | Must | A1/A2 «Duplicada» y «Posible duplicado» |
| HU-10 Almacenamiento y ventana | Must | K0 estados 4 y 5, K3.1, K3.2 |
| HU-11 Corte diario y nómina | Must | N1 (corte), N2 (cierre de nómina) |
| HU-12 Activación por sucursal | Must | S1 (sucursal), S2 (diálogo de confirmación) |
| HU-13 Supervisión de quioscos y alertas | Should | D1 (Gestión de dispositivos), §5.5 notificaciones |
| HU-14 Comprobante de 6 caracteres | Could | K2 (muestra), A1 (búsqueda en ≤ 2 clics) |
| HU-15 Portal del colaborador | Could | P1 (Mis marcajes en `/marcar`) |

---

## 2. Recomendación y justificación de stack visual

- **Stack detectado** (`package.json` y `MASTER.md`): Next.js 16 App Router, React 19, Tailwind CSS v4 con tokens `@theme inline`, `lucide-react`, `recharts`. **Proyecto existente con design system**: manda `MASTER.md` y `src/components/ui/`. No se propone FlyonUI, DaisyUI, Shadcn ni Mantine. La guía `Design-System-FlyonUI-CheckIn.md` usa hex sueltos que `MASTER.md` prohíbe (§9): se toma solo como inspiración de jerarquía, no de tokens.
- **Componentes reutilizados (sin librería nueva):**
  - Quiosco (`/kiosk`): `KioskTerminalView` (estación cámara + teclado), `KioskConfirmation` (variante offline), `KioskBranchInactive` (bloqueo reversible: suspendido), `KioskActivationView` (revocado), `KioskDeactivationModal`, `Alert`, `Button lg`, `Spinner`, `PwaInstallBanner`; constantes `PUNCH_TYPE_LABEL`, `REVIEW_TEXT`, `parseCaptureRetry` (patrón de reintento de foto, ADR 038).
  - Panel, Asistencia (`/admin/asistencia`): `ViewTabs`, `BentoCard`, `ReviewList` (tabla ≥ 640 px y tarjetas debajo, casillas, lote, `Announcer`, foco a la fila siguiente), `PunchTable`, `PunchDetailDialog` + `DetailBody` + `ApproveBox` + `RejectForm` + `ChangeForm`, `FlagList`, `OriginLine`, `BiometricAuditSection` + `ReferencePhoto` (selfie y foto de enrolamiento lado a lado), `BulkConfirm`, `Pagination`, `LoadError`, `AsistenciaSkeleton`; funciones `flagLabel`, `flagIcon`, `flagEvidence`, `deferredView`, `decisionLine`, `charCounter`, `isReasonValid`.
  - Dispositivos (`/admin/dispositivos`): `DeviceTable` (tabla + tarjetas), `statusView` del dispositivo, `PageHeader`, `BentoCard`, `Dialog`.
  - Cortes (`/admin/cortes`): `DailyCutTable`, `DailyCutBreakdownDrawer`, `Badge`, `Alert`.
  - Nómina: `ClosePeriodDialog` (mismo patrón que «Avisos de marcajes faltantes»: sección `warning` + casilla + `NoteField`).
  - Sucursales: `BranchForm` / `branch-lifecycle-dialogs.tsx` (patrón de diálogo de confirmación).
  - Portal (`/marcar`): `RecentPunchesAccordion`, `punchStatusView`.
- **Iconos (solo `lucide-react`):** `Wifi` (en línea), `CloudOff` (sin conexión; ya es el icono de «Diferido» y «Sin conexión»), `RefreshCw` (enviando; sin giro con movimiento reducido), `HardDrive` (espacio casi lleno), `Ban` (marcaje offline no disponible), `CloudUpload` (marca guardada para enviar), `ReceiptText` (comprobante), `ClockAlert` (hora no fiable, ya usado por las banderas de hora), `UserRoundSearch` (identidad no verificada), `CopyX` (duplicada), `Copy` (posible duplicado), `CircleHelp` (tipo por confirmar), `PauseCircle` (quiosco suspendido, ya usado), `CircleSlash` (quiosco revocado, ya usado), `ShieldOff` (sin consentimiento biométrico), `Tablet` (origen quiosco, ya usado), `CalendarSync` (requiere recálculo).
- **Gráficos:** no aplican. Las decisiones son por marca y por quiosco; un gráfico de marcas offline por día no ayuda a decidir. Las cifras van en `BentoCard` sin sparklines. Se documenta como decisión, no como omisión.

---

## 3. Flujos de usuario y arquitectura de pantalla

### 3.0 Mapa

```mermaid
flowchart LR
  subgraph Quiosco["/kiosk (tablet)"]
    I[K1 Estación en espera] -->|código + PIN + Marcar| F{¿Hay rostro en la foto?}
    F -->|sí| G[Guardar en el equipo]
    F -->|no, intento 1| R[Reintento de foto]
    R --> F
    F -->|no, intento 2| EF[K3 «No se pudo tomar la foto»]
    G --> K2[K2 Confirmación offline 3 s + comprobante]
    K2 --> I
    I -.->|vuelve la red| S[K0 «Enviando marcas (x de N)»]
    S -->|revocado| RV[K3.5 Desvinculado → vinculación]
    S -->|suspendido| SU[K3.4 Suspendido]
    S -->|ok| I
  end
  subgraph Panel["/admin"]
    A1[A1 Asistencia · filtro «Registradas sin conexión»] --> A2[A2 Detalle]
    A2 --> A3[A3 Aprobar con hora elegida y nota]
    A2 --> RJ[Rechazar con nota]
    A2 --> A3b[A3b Asignar a colaborador / Descartar]
    A1 --> A4[A4 Intentos rechazados]
    D1[D1 Dispositivos · estado de quioscos] --> D2[D2 Descartar marcas de quiosco revocado]
    D1 -->|N por revisar| A1
    S1[S1 Sucursal · Marcaje sin conexión] --> S2[S2 Confirmación]
    N1[N1 Corte diario · aviso / requiere recálculo]
    N2[N2 Cierre de nómina · quioscos sin sincronizar]
  end
  subgraph Portal["/marcar"]
    P1[P1 Mis marcajes con rótulo y estado]
  end
```

### 3.1 Colaborador: marca sin conexión (HU-1, P-4, P-5, P-6)

1. Llega al quiosco. Ve el indicador **K0** «Sin conexión · 3 marcas por enviar» y la estación de siempre (cámara a la izquierda, teclado a la derecha). Sin red, **no aparece el selector Entrada/Salida/Descanso**: en su lugar hay una línea informativa (P-6).
2. Escribe su **código** y su **PIN** con el teclado de siempre (también con teclado físico: dígitos, Tab, Enter, Retroceso).
3. Pulsa **Marcar** (`Button lg`, ancho completo). El quiosco comprueba en el equipo solo que **haya un rostro** en la foto (P-2: no compara caras).
4. Se guarda la marca en ≤ 3,5 s (botón en `loading`, «Guardando…»).
5. **K2**: «Marca guardada sin conexión · 08:02 a. m. · Se enviará al volver la red», saludo con el primer nombre (P-5) y el **comprobante** de 6 caracteres (HU-14). A los 3.000 ms vuelve a la espera (H4).

Caminos de error (detalle en §4 K3):
- Código que no está en el padrón de la sucursal (P-5): «Revise su código. No aparece en esta sucursal.» El campo Código queda activo; el PIN se borra. Se muestra **después de pulsar Marcar**, nunca al teclear (no se confirma qué códigos existen mientras se escribe; ver P-UX-2).
- ~~Colaborador del padrón sin consentimiento biométrico vigente (HU-8): no se enciende la captura; mensaje «Sin conexión no podemos registrar su marca en este equipo. Debe marcar con su supervisor.»~~ **Sustituido por la Adenda 1 (AD1.1):** la marca se guarda sin foto y la pantalla es idéntica a la de cualquier colaborador.
- Sin rostro en la foto, intento 1: `Alert` `warning` «No vemos bien su rostro. Mire a la cámara dentro del óvalo y toque Marcar otra vez (intento 2 de 2).» Código y PIN se conservan (mismo patrón que `parseCaptureRetry`).
- Sin rostro tras 2 intentos o cámara no disponible: «No se pudo tomar la foto. Avise a su supervisor para registrar la marca.» No se guarda nada.
- Almacenamiento lleno, ventana de 72 h vencida, vinculación vencida o modo offline desactivado: la estación se sustituye por el panel K3.1/K3.2 antes de que la persona teclee (ver §4).
- El PIN **nunca** se valida sin red: un PIN mal escrito se guarda igual y se resuelve en el panel (A3b). El quiosco no dice «PIN correcto» ni «PIN incorrecto» sin red (P-4).

### 3.2 Quiosco: cambio de estado y sincronización (HU-2, HU-3)

1. Se cae la red → en ≤ 3 s el indicador pasa de «En línea» a «Sin conexión · Las marcas se guardan en este equipo» (cola vacía) o «Sin conexión · N marcas por enviar». La cámara sigue encendida y no se recarga la pantalla.
2. Vuelve la red → «Enviando marcas (12 de 40)» con barra de progreso. Se puede seguir marcando durante el envío.
3. Termina → «En línea». Anuncio único en `role="status"`: «Se enviaron las 40 marcas guardadas sin conexión.»
4. Corte a mitad del envío → vuelve a «Sin conexión · 15 marcas por enviar».

### 3.3 Quiosco: revocado, suspendido o vinculación vencida (HU-7)

1. Al reconectar, el servidor responde «revocado» → pantalla de transición K3.5 «Este quiosco fue desvinculado. Enviando las marcas guardadas (5 de 8)…» → «Listo. Se borraron los datos de este equipo.» → `KioskActivationView` (vinculación) en ≤ 60 s.
2. «Suspendido» → se envían las marcas y se muestra `KioskBranchInactive` con el texto de la spec «Este quiosco está suspendido temporalmente» (K3.4). Vuelve solo al marcaje cuando lo reactiven (sondeo existente de 20 s).
3. Vinculación de 90 días vencida durante el apagón → deja de aceptar marcas al vencer (K3.6) y, al reconectar, se comporta como revocado salvo que un ADMIN lo vincule de nuevo.

### 3.4 Supervisor: revisar marcas «Registrada sin conexión» (HU-5, HU-6, HU-8, HU-9)

1. Entra a **Asistencia**. La pestaña **Pendientes** muestra las marcas con banderas; las limpias ya están aprobadas (P-7).
2. Activa el filtro **Registradas sin conexión** (casilla-botón con contador, combinable con la vista y los filtros de sucursal y fecha).
3. Abre una fila → **A2**: horas (según el quiosco, estimada, intervalo posible, recepción y retraso), quiosco, comprobante, PIN, comparación facial con fotos lado a lado, banderas.
4. Decide:
   - Sin «Hora no fiable» ni «Tipo por confirmar»: **Aprobar** o **Rechazar** con nota obligatoria (`ApproveBox`/`RejectForm` existentes, 5-500).
   - Con «Hora no fiable»: **A3** elige la hora (declarada, estimada u otra) + nota.
   - Con «Tipo por confirmar»: **A3** elige el tipo + nota.
   - «Identidad no verificada»: **A3b** asigna a un colaborador o descarta, con nota.
5. Tras decidir: anuncio en `role="status"`, la fila sale de Pendientes y el foco pasa a la siguiente (patrón `review-list.tsx`).

Caminos de error: marca de un periodo cerrado (pie «El periodo de este marcaje ya está cerrado en la pre-nómina; no se puede cambiar» + badge «Cambio posterior al cierre»), marca propia («Es tu marcaje; lo revisa otra persona»), conflicto concurrente (`Alert` error + **Entendido**), hora «otra» fuera del intervalo posible (aviso, no bloqueo; ver A3).

### 3.5 Supervisor: encontrar una marca por comprobante (HU-14, ≤ 2 clics)

1. En Asistencia, campo **Comprobante** en la cabecera (siempre visible, también en móvil).
2. Escribe `K7P4QX` y pulsa **Buscar** (o Enter) → **clic 1**. Si hay una coincidencia en su alcance, se abre directamente A2 (o A4 si es un intento rechazado). Si no hay: «No encontramos ese comprobante en tus sucursales. Revisa los 6 caracteres.»

### 3.6 ADMIN: activar el modo offline de una sucursal (HU-12)

1. **Sucursales** → editar sucursal → bloque **Marcaje sin conexión en el quiosco** con interruptor (estado actual «Desactivado»).
2. Al activarlo, **S2** explica qué cambia y pide confirmar. **Activar**.
3. `Alert` `success` «Marcaje sin conexión activado en Sucursal Piantini. Los quioscos lo aplicarán en su próxima conexión.»
4. Desactivar: S2 con «Los quioscos dejarán de guardar marcas sin internet en su próxima conexión. Las marcas que ya tengan guardadas se enviarán igual.»

Caminos de error: rol no ADMIN (interruptor en solo lectura con «Solo un administrador puede cambiar esto»), consentimiento biométrico sin actualizar (interruptor deshabilitado con motivo, P-UX-5), error al guardar (`Alert` error, el interruptor vuelve a su valor).

### 3.7 ADMIN: supervisar quioscos (HU-13)

1. **Gestión de dispositivos** → `BentoCard` arriba: «Quioscos sin conexión», «Marcas sin enviar (reportadas)», «Quioscos con avisos».
2. Tabla con columnas nuevas **Conexión** y **Marcas sin enviar**, y badges de aviso (reloj desajustado, marca alterada).
3. Desde una fila: **Ver marcas por revisar** (A1 filtrado por ese quiosco) o, en un quiosco revocado, **Descartar marcas pendientes** (D2, con nota).

### 3.8 RRHH: corte diario y cierre de nómina (HU-11)

- Corte generado con un quiosco sin contacto → badge «Puede estar incompleto» en la fila y aviso completo en el detalle, el PDF y el correo.
- Llega una marca de una fecha ya cortada → badge «Requiere recálculo» y acción **Recalcular** con la compuerta existente.
- Cierre de nómina con quiosco sin contacto → sección de aviso en `ClosePeriodDialog`, casilla y motivo escrito obligatorios (P-10). No bloquea.

### 3.9 Colaborador: ver su marca en el portal (HU-15)

En `/marcar`, **Mis marcajes recientes** muestra la marca con el rótulo «Registrada sin conexión», su estado y, si fue rechazada, la nota. Un texto fijo explica que las marcas aún guardadas en el quiosco aparecerán al conectarse.

---

## 4. Pantallas y componentes

### K0. Indicador de estado del quiosco (HU-2)

**Ubicación:** dos piezas que siempre dicen lo mismo:
- **Chip permanente** en la cabecera, a la izquierda del reloj (visible también «En línea»).
- **Banda** de ancho completo bajo la cabecera, solo cuando no está «En línea» (sustituye a la banda actual «Modo sin conexión temporal — Reconectando...»).

```
┌───────────────────────────────────────────────────────────────────────────┐
│ EMPRESA DEMO                       [CloudOff Sin conexión · 3 por enviar]  │
│ Sucursal Piantini · Modo Quiosco    08:02:15 a. m. · martes, 10 de dic. [☾][🔒]│
├───────────────────────────────────────────────────────────────────────────┤
│ [CloudOff] Sin conexión · 3 marcas por enviar                              │  ← banda, tono info
└───────────────────────────────────────────────────────────────────────────┘
```

| # | Estado | Texto de la banda (exacto) | Chip de cabecera | Tono | Icono |
|---|---|---|---|---|---|
| 1 | En línea | (sin banda) | «En línea» | `success` | `Wifi` |
| 2 | Sin conexión, cola vacía | «Sin conexión · Las marcas se guardan en este equipo» | «Sin conexión» | `info` | `CloudOff` |
| 2 | Sin conexión, cola ≥ 1 | «Sin conexión · N marcas por enviar» (1: «1 marca por enviar») | «Sin conexión · N por enviar» | `info` | `CloudOff` |
| 3 | Sincronizando | «Enviando marcas (x de N)» + barra de progreso | «Enviando (x de N)» | `info` | `RefreshCw` |
| 4 | Almacenamiento casi lleno (≥ 80 %) | «Sin conexión · Espacio casi lleno · Avise al supervisor» | «Espacio casi lleno» | `warning` | `HardDrive` |
| 5 | Marcaje offline no disponible (lleno, ventana de 72 h vencida o vinculación vencida) | «Sin conexión · No se pueden guardar más marcas · Avise al supervisor» | «Marcaje offline no disponible» | `error` | `Ban` |
| — | Sucursal **sin** modo offline (HU-12, comportamiento de hoy) | «Sin conexión · Reconectando… · Las marcas no se pueden registrar hasta que vuelva la red» | «Sin conexión» | `warning` | `CloudOff` |

- **Línea adicional** (debajo, misma banda) si alguna marca lleva ≥ 7 días sin enviar (§4.3 spec): «Marcas sin enviar: contacte al administrador.» Se mantiene también en «En línea» si el envío sigue fallando.
- Nunca muestra nombres, códigos ni horas de marcas pendientes. Solo cantidades.
- **Sin acceso a la cola:** ni el chip ni la banda son interactivos (no son botones, no abren nada). El botón del candado (opciones del quiosco) no lista ni exporta marcas (HU-2).
- Tipografía: banda `text-base font-semibold` (16 px, el quiosco se lee a 50-70 cm), chip `text-sm font-semibold`, `tabular-nums` en contadores. `Badge` existente para el chip; la banda usa `Alert` sin botón de cierre.
- **Barra de progreso** (estado 3): `role="progressbar"`, `aria-valuemin=0`, `aria-valuemax=N`, `aria-valuenow=x`, `aria-valuetext="12 de 40 marcas enviadas"`; con `prefers-reduced-motion` sin transición.
- **Anuncios** (`role="status"`, uno solo): al cambiar de estado, no en cada marca enviada. «Sin conexión. Las marcas se guardan en este equipo.» / «Conexión recuperada. Enviando 40 marcas.» / «Se enviaron las 40 marcas guardadas sin conexión.» / «Espacio casi lleno. Avise al supervisor.» / «No se pueden guardar más marcas. Avise al supervisor.»

### K1. Estación de marcaje sin conexión (HU-1)

Misma rejilla que hoy (`grid-cols-1 md:grid-cols-2`, cámara + teclado). Cambios solo en modo sin conexión:

```
┌ Cámara ───────────────────────┐ ┌ Marcar ────────────────────────────────┐
│ ┌───────────────────────────┐ │ │ [CloudUpload] Sin conexión: el sistema  │
│ │        (  óvalo  )        │ │ │ asigna si es entrada, salida o descanso │
│ │ [● Cámara activa]         │ │ │ cuando se envíe la marca.               │  ← sustituye al selector de 4 tipos
│ └───────────────────────────┘ │ │ ┌ CÓDIGO DE EMPLEADO ┐┌ PIN SECRETO ──┐ │
│ Sin conexión la foto es       │ │ │ 1042               ││ ••••          │ │
│ obligatoria. Se guarda        │ │ └────────────────────┘└───────────────┘ │
│ protegida en este equipo y se │ │ [ 1 ][ 2 ][ 3 ]                         │
│ borra al enviarla.            │ │ [ 4 ][ 5 ][ 6 ]                         │
└───────────────────────────────┘ │ [ 7 ][ 8 ][ 9 ]                         │
                                  │ [ ⌫ ][ 0 ][Limpiar]                     │
                                  │ [ UserCheck  Marcar ]  (lg, ancho total)│
                                  └─────────────────────────────────────────┘
```

- **Selector de tipo oculto sin red (P-6).** El botón dice **Marcar** (no «Marcar Entrada»). En línea el quiosco se comporta como hoy; la determinación automática en línea es otra spec (ver P-UX-1).
- **Texto bajo la cámara sin red** (exacto): «Sin conexión la foto es obligatoria. Se guarda protegida en este equipo y se borra al enviarla.» Sustituye a «La selfie se captura automáticamente al presionar Marcar.» (P-4: obligatoria aunque la sucursal la tenga opcional en línea). En `text-sm` como mínimo (hoy es `text-xs`). **Sustituido por la Adenda 1 (AD1.1).**
- **Botón Marcar** deshabilitado (tokens, no `opacity`) mientras falte código o PIN, como hoy; en `loading`: «Guardando…».
- El quiosco **no** muestra el nombre al teclear el código (P-UX-2).

### K2. Confirmación de marca sin conexión (HU-1, HU-14)

Variante de `KioskConfirmation` con tono `info` (borde `border-info`, icono en `bg-info-bg text-info`). No usa el verde de «Registrada» porque la marca todavía no llegó al servidor.

```
┌──────────────────────────────────────────────────┐
│                 ( CloudUpload )                   │
│        [Badge info: Guardada sin conexión]        │
│                                                   │
│              ¡Gracias, María!                     │  ← sin padrón: «Código 1042»
│   Marca guardada sin conexión · 08:02 a. m. ·     │
│          Se enviará al volver la red              │
│                                                   │
│   COMPROBANTE                                     │
│   ┌───────────────┐                               │
│   │  K7P  4QX     │  ← text-4xl font-bold tabular-nums tracking-widest
│   └───────────────┘                               │
│   Anótelo si quiere consultar su marca después.   │
│                                                   │
│   [ Mostrar 10 segundos más ]   (secundario, md)  │  ← P-UX-3
│   ▬▬▬▬▬▬▬▬▬▬▬  Listo para el siguiente en 3 s     │
└──────────────────────────────────────────────────┘
```

- Textos exactos: badge «Guardada sin conexión»; saludo «¡Gracias, {primer nombre}!» o, sin padrón, «Código {código}»; línea principal «Marca guardada sin conexión · {hh:mm a. m.} · Se enviará al volver la red»; etiqueta «Comprobante»; ayuda «Anótelo si quiere consultar su marca después.»; pie «Listo para el siguiente colaborador en 3 segundos…».
- **Nunca** muestra apellido, salario, historial, estado laboral ni el tipo de marca (no se conoce sin red).
- **Comprobante:** 6 caracteres agrupados 3 + 3 visualmente («K7P 4QX»); se escribe y busca sin espacio. Alfabeto sin caracteres ambiguos (sin 0/O, 1/I/L; propuesta al architect). Nombre accesible: «Comprobante: K, 7, P, 4, Q, X».
- `role="status"` `aria-live="assertive"` como hoy, con el mensaje completo: «Marca guardada sin conexión a las 8:02 a. m. Se enviará al volver la red. Comprobante K 7 P 4 Q X.»
- Mismo sonido de confirmación que hoy (la marca sí quedó guardada).
- **Temporizador de 3.000 ms** (H4). La opción «Mostrar 10 segundos más» depende de P-UX-3.

### K3. Errores y bloqueos del quiosco

Todos van en la columna del teclado como `Alert` (los puntuales) o sustituyen la estación completa (los que impiden marcar), para que nadie teclee su PIN en vano.

**K3.0 Foto (HU-1)**
- Intento 1 sin rostro: `Alert` `warning` con foco: «No vemos bien su rostro. Mire a la cámara dentro del óvalo y toque Marcar otra vez (intento 2 de 2).»
- Intento 2 sin rostro: `Alert` `error`: «No se pudo tomar la foto. Avise a su supervisor para registrar la marca.» Se limpian código y PIN a los 4 s (comportamiento actual de los errores).
- **Cámara no disponible** sin red: el visor muestra «Cámara no disponible» y en la columna del teclado, fijo: «No se pudo tomar la foto. Avise a su supervisor para registrar la marca.» **Marcar** deshabilitado con ese texto como motivo (`aria-describedby`). El teclado sigue visible pero sin efecto (o se oculta; decide frontend).

**K3.1 Almacenamiento lleno (HU-10)** — sustituye la estación:
```
┌──────────────────────────────────────────────┐
│ [Ban]  No se pueden guardar más marcas.       │
│        Avise a su supervisor.                 │
│ Este equipo no tiene espacio para más marcas  │
│ sin conexión. Las marcas ya guardadas están   │
│ seguras y se enviarán al volver la red.       │
└──────────────────────────────────────────────┘
```
Ninguna marca anterior se borra. Vuelve sola a la estación al bajar del 100 % (al enviar).

**K3.2 Ventana de 72 h vencida (HU-10)** — mismo panel, título «Marcaje offline no disponible.» y texto: «Este equipo lleva más de 72 horas sin conectarse. Avise a su supervisor para registrar su marca. Las marcas ya guardadas se enviarán al volver la red.»

**K3.3 Sin consentimiento biométrico (HU-8, con padrón)** — `Alert` `info` tras pulsar Marcar: «Sin conexión no podemos registrar su marca en este equipo. Debe marcar con su supervisor.» No se toma foto ni se guarda nada.

> **Sustituida por la Adenda 1 (AD1.1):** sin el aviso vigente aceptado, la marca se guarda solo con código y PIN, sin foto, y la pantalla es idéntica a la de cualquier colaborador. El texto anterior se retira.

**K3.4 Quiosco suspendido (HU-7)** — `KioskBranchInactive` con `reason="DEVICE_SUSPENDED"`. Título «Equipo suspendido», texto «Este quiosco está suspendido temporalmente.» + (si había cola) «Las marcas guardadas sin conexión se enviaron para revisión.» + texto actual «No se pueden registrar marcajes aquí. Si es un error, contacta al administrador de tu empresa.» (ver P-UX-4 sobre tú/usted).

**K3.5 Quiosco revocado (HU-7)** — pantalla de transición sin cámara ni teclado:
```
┌──────────────────────────────────────────────┐
│ [CircleSlash]  Este quiosco fue desvinculado  │
│ Enviando las marcas guardadas (5 de 8)…       │  ← progressbar
└──────────────────────────────────────────────┘
→ «Listo. Se borraron los datos de este equipo.» (2 s) → pantalla de vinculación
```
Si la red cae durante el envío: «Este quiosco fue desvinculado. Quedan 3 marcas por enviar; se enviarán al volver la red.» No acepta marcas.

**K3.6 Vinculación vencida (90 días) sin red** — estado 5 del indicador y panel: «La vinculación de este quiosco venció. No se pueden guardar marcas. Avise a su supervisor.»

**K3.7 Sucursal sin modo offline** — banda del estado «—» de K0; al pulsar Marcar sin red: `Alert` `error` «Sin conexión. Este quiosco no guarda marcas sin internet. Inténtelo cuando vuelva la red o avise a su supervisor.» (sustituye a «Error al procesar el marcaje.»).

### K4. Desvincular un quiosco con marcas sin enviar (HU-4)

`KioskDeactivationModal` existente. Si la cola tiene marcas, antes de pedir la clave de sucursal muestra `Alert` `warning`: «Este quiosco tiene N marcas sin enviar. Conéctelo a internet para enviarlas antes de desvincularlo.» y el botón **Desvincular** queda deshabilitado con ese motivo. Ver P-UX-6 (forzar el borrado solo desde el panel por un ADMIN, §4.3 spec).

### A1. Asistencia: filtro, filas y búsqueda por comprobante (HU-5, HU-14)

```
Asistencia                                     [ReceiptText Comprobante [______] [Buscar]]
Marcajes que necesitan revisión, del más antiguo al más reciente.

┌BentoCard─────────┐┌BentoCard────────┐┌BentoCard──────────────────────┐
│Marcajes (24h) 312││Pendientes    18 ││Registradas sin conexión (7 d)  │
│                  ││                 ││64 · 9 por revisar              │  ← enlace que aplica el filtro
└──────────────────┘└─────────────────┘└────────────────────────────────┘

[Todos] [Pendientes 18] [Revisados]          ← ViewTabs existente
[CloudOff Registradas sin conexión (9)] [Sucursal ▾] [Desde–Hasta]   ← fila de filtros
Intentos rechazados (3) ›                    ← enlace a A4, solo si hay

┌☐┬Colaborador───────┬Marca──────────────────┬Origen─────────────────────┬Motivos de revisión──────┬Acciones──────┐
│☐│[Av] María Gómez  │Por confirmar          │[Tablet] Kiosco · Tablet 1 │[ClockAlert Hora no      │[Revisar]     │
│ │Sucursal Piantini │mar 09/12 · 08:02 a. m.│[CloudOff Registrada sin   │ fiable]                 │              │
│ │                  │(según el quiosco)     │ conexión] llegó 6 h 12 min│[CircleHelp Tipo por     │              │
│ │                  │                       │ después                   │ confirmar]              │              │
└─┴──────────────────┴───────────────────────┴───────────────────────────┴─────────────────────────┴──────────────┘
```

- **Filtro «Registradas sin conexión»:** botón conmutable (`aria-pressed`) con icono `CloudOff` y contador del total en la vista actual; vive en la URL (`?origen=sin-conexion`, propuesta) y se combina con la pestaña (Todos/Pendientes/Revisados), la sucursal y el rango de fechas. Al activarlo, el encabezado de la lista dice «9 pendientes registradas sin conexión en Piantini». Si los filtros de sucursal y fecha aún no existen en Asistencia, ver P-UX-9.
- **Rótulo:** `Badge` `info` `CloudOff` «Registrada sin conexión» en la columna Origen (`OriginLine`), **en lugar de** «Diferido» para estas marcas (P-UX-7). Debajo, `text-sm text-muted tabular-nums`: «llegó 6 h 12 min después». El rótulo aparece en las tres vistas, en tarjetas móviles, en el detalle y en exportaciones.
- **Hora de la fila:** la hora según el quiosco con la ayuda «(según el quiosco)» cuando hay «Hora no fiable»; si ya se eligió otra, la elegida con «(elegida por el supervisor)».
- **Tipo:** si el sistema lo asignó, el tipo normal («Entrada»); si es ambiguo, «Por confirmar».
- **Nuevas banderas** (`FlagList`, tono `warning`, texto siempre visible):

| Código propuesto | Texto | Icono | Evidencia bajo el badge |
|---|---|---|---|
| `OFFLINE_CLOCK_UNTRUSTED` | Hora no fiable | `ClockAlert` | «Quiosco: 08:02 a. m. · Posible: 07:41 a. m. – 2:14 p. m.» |
| `OFFLINE_TYPE_UNKNOWN` | Tipo por confirmar | `CircleHelp` | «No se pudo saber si es entrada o salida» |
| `OFFLINE_IDENTITY_UNVERIFIED` | Identidad no verificada | `UserRoundSearch` | «El PIN no corresponde al código 1042» |
| `POSSIBLE_DUPLICATE` | Posible duplicado | `Copy` | «Hay otra marca a las 08:02 a. m. (Celular)» |
| `KIOSK_REVOKED` | Quiosco revocado | `CircleSlash` | «Revocado el 09/12 a las 10:00 a. m.» |
| `KIOSK_SUSPENDED` | Quiosco suspendido | `PauseCircle` | — |
| `NO_BIOMETRIC_CONSENT` | Sin consentimiento biométrico | `ShieldOff` | «La foto se borró» |
| `DEFERRED_TOO_OLD` (existe) | Marcaje diferido demasiado antiguo → propuesta: «Llegó después de 72 horas» | `ClockAlert` | evidencia existente |

- **«Duplicada»** no es bandera sino estado: `Badge` `neutral` `CopyX` «Duplicada · no cuenta» con enlace «Ver la marca original (08:01 a. m.)». Sin casilla de selección ni acciones de aprobar.
- **«Cambio posterior al cierre»:** `Badge` `neutral` `Lock` en marcas de periodos cerrados (Spec nómina HU-6).
- **Lote (`BulkConfirm`):** la casilla queda deshabilitada, con `aria-label` explicativo, en marcas con «Hora no fiable», «Tipo por confirmar» o «Identidad no verificada» («Necesita revisión individual: elija la hora»). El resto se puede aprobar en lote con nota.
- **Búsqueda por comprobante:** `Input` con etiqueta visible «Comprobante», `maxLength=7` (admite espacio), `autocapitalize="characters"`, sin distinguir mayúsculas, ≥ 44 px. Busca en marcas e intentos rechazados del alcance del rol. Una coincidencia abre A2 o A4 directamente. Error junto al campo: «Escribe los 6 caracteres del comprobante.» / «No encontramos ese comprobante en tus sucursales. Revisa los 6 caracteres.»
- **Alcance (HU-5):** el supervisor solo ve marcas y comprobantes de quioscos de su sucursal; un comprobante de otra sucursal responde igual que uno inexistente.

### A2. Detalle de una marca registrada sin conexión (HU-5, HU-6)

`PunchDetailDialog` existente (`sm:max-w-[560px]` con fotos; pantalla completa en móvil). Se añade el bloque **Registrada sin conexión** entre los datos y los motivos:

```
┌ Detalle del marcaje ────────────────────────────────────── [X] ┐
│ [Clock Pendiente de aprobación] [CloudOff Registrada sin conexión]│
│ María Gómez · Sucursal Piantini                                 │
│ Tipo          Por confirmar                                     │
│ Origen        Kiosco · Tablet entrada                           │
│                                                                 │
│ REGISTRADA SIN CONEXIÓN                                         │
│ Hora según el quiosco   mar 09/12 · 08:02 a. m.                 │
│ Hora estimada           mar 09/12 · 08:04 a. m.                 │
│                         (por el tiempo transcurrido desde la    │
│                          última hora confiable)                 │
│ Intervalo posible       09/12 7:41 a. m. – 09/12 2:14 p. m.     │
│ Recibida                mar 09/12 · 2:14 p. m. · llegó 6 h 12   │
│                         min después                             │
│ Comprobante             K7P 4QX                                 │
│ PIN                     [CheckCircle2 Correcto]                 │
│                                                                 │
│ MOTIVOS DE REVISIÓN                                             │
│ [ClockAlert Hora no fiable]                                     │
│   Quiosco: 08:02 a. m. · Posible: 7:41 a. m. – 2:14 p. m.       │
│ [CircleHelp Tipo por confirmar]                                 │
│                                                                 │
│ VERIFICACIÓN FACIAL  (BiometricAuditSection existente)          │
│ [Selfie de la marca] [Foto de enrolamiento]   Coincidencia 0,91 │
│                                                                 │
│ [A3: formulario de decisión]                                    │
└─────────────────────────────────────────────────────────────────┘
```

- Etiquetas exactas del bloque: «Hora según el quiosco», «Hora estimada», «Intervalo posible», «Recibida», «Comprobante», «PIN». Fila «Hora estimada» solo si existe; «Intervalo posible» solo con «Hora no fiable».
- Retraso: «llegó 6 h 12 min después»; < 1 min: «llegó al momento»; ≥ 24 h: «llegó 1 d 3 h después».
- **PIN:** `Badge` `success` «Correcto» o `Badge` `warning` `UserRoundSearch` «No corresponde al código 1042» (nunca «incorrecto» en rojo: puede ser un error de tecleo).
- **Fila «Diferido»** del `dl` actual: se sustituye por el bloque anterior para estas marcas.
- Marca limpia aprobada sola: sección Decisión con el texto existente «Aprobado automáticamente al recibirlo (sin alertas)» + «Registrada sin conexión» en el encabezado. Sigue pudiendo «Cambiar a Rechazado» (patrón `ChangeForm`).
- **Quiosco revocado / suspendido:** `Alert` `warning` arriba: «Esta marca viene de un quiosco revocado el 09/12 a las 10:00 a. m. Revísela antes de aprobarla.»
- **Selfie borrada** (sin consentimiento o plazo vencido): texto existente `SELFIE_PURGED_TEXT`.
- **Hora favorable:** dato que A3 usa para marcar la opción más favorable (entrada: la más temprana; salida: la más tardía).

### A3. Aprobar con hora elegida y tipo (HU-6, P-6, P-11)

Extiende `ApproveBox` solo cuando hay «Hora no fiable» y/o «Tipo por confirmar». Sin estas banderas, `ApproveBox` queda igual.

```
¿Qué hora vale para esta marca? *
( ) 08:02 a. m. · Hora según el quiosco
( ) 08:04 a. m. · Hora estimada          [Badge success: Más favorable al colaborador]
( ) Otra hora   [ --:-- ] [fecha 09/12 ▾]
Si hay duda razonable, elija la más favorable al colaborador
(Principio VIII del Código de Trabajo).

¿Qué tipo de marca es? *                ← solo con «Tipo por confirmar»
( ) Entrada  ( ) Salida  ( ) Inicio de descanso  ( ) Fin de descanso
Marcas de ese día: Salida 5:02 p. m. (Celular)

Motivos rápidos: [Hora confirmada con el colaborador] [Coincide con la cámara de seguridad] [Elegida la más favorable]
Nota de aprobación (obligatoria, 5–500 caracteres) *
[..............................................]   0 / 500
Visible para quienes revisan marcajes y registrada en auditoría.

                                   [X Rechazar]  [Check Aprobar marcaje]
```

- `radiogroup` **sin valor por defecto**: la decisión es deliberada (mismo criterio que el salario en permisos). Error al enviar sin elegir: «Elige qué hora vale para esta marca.» / «Elige el tipo de marca.» (junto al grupo, `role="alert"`, foco al primer radio).
- **Otra hora:** `input type="time"` + fecha; si queda fuera del intervalo posible, aviso `warning` no bloqueante: «Esa hora está fuera del intervalo posible (7:41 a. m. – 2:14 p. m.). Explíquelo en la nota.»
- **«Más favorable al colaborador»** aparece junto a una sola opción (la declarada o la estimada) solo cuando el tipo es conocido o ya elegido; se recalcula al elegir el tipo.
- Nota obligatoria con las reglas existentes (5-500, `charCounter`). Los motivos rápidos se añaden a `APPROVE_QUICK_CHIPS` solo en este caso.
- El sistema nunca reescribe la hora: el historial registra «Hora elegida: 08:04 a. m. (estimada) · antes 08:02 a. m. (quiosco)».
- **Rechazar** usa `RejectForm` existente. Texto fijo bajo el botón: «Rechazar esta marca no genera descuentos ni amonestaciones automáticas.»

### A3b. Identidad no verificada: asignar o descartar (HU-8)

Pie de A2 cuando la bandera es «Identidad no verificada» (sustituye a Aprobar/Rechazar):

```
El PIN no corresponde al código 1042. Mire la foto y decida.
[ UserRoundSearch Asignar a un colaborador ]   [ Descartar marca ]
```
- **Asignar:** combobox accesible «Colaborador *» (`role="combobox"`, limitado al alcance; muestra avatar de iniciales, sucursal y código) + foto de enrolamiento del elegido junto a la selfie para comparar + nota obligatoria. Botón **Asignar y aprobar** / **Asignar y dejar pendiente**. Resultado: «Marca asignada a Juan Rodríguez.»
- **Descartar:** nota obligatoria + texto «La marca no contará para nadie. La foto se borra según el plazo de la empresa.» Botón `secondary` **Descartar marca**.
- Sin nombres sugeridos por el sistema (no hay búsqueda facial 1:N, fuera de alcance).

### A4. Intentos rechazados (HU-7, HU-8, HU-14)

Lista aparte, enlazada desde A1 («Intentos rechazados (N) ›») y desde D1. Ruta propuesta `/admin/asistencia?vista=intentos`. No se mezclan con marcas porque nunca cuentan para la jornada.

```
Intentos rechazados · últimos 30 días
┌Comprobante┬Cuándo (según el quiosco)┬Quiosco───────────┬Motivo─────────────────────────────┬Foto──────┐
│K7P 4QX    │09/12 10:14 a. m.        │Tablet entrada    │Quiosco revocado antes de la marca │[Ver foto]│
│M2R 8TD    │07/12 8:01 a. m.         │Tablet almacén    │Sin relación laboral en la fecha   │Borrada   │
│           │                         │                  │de la marca                        │          │
└───────────┴─────────────────────────┴──────────────────┴───────────────────────────────────┴──────────┘
```
- Motivo con `Badge` `neutral` (no rojo): «Quiosco revocado antes de la marca», «Sin relación laboral en la fecha de la marca», «Sin consentimiento biométrico», «Marca alterada» (esta última con `Badge` `warning` `ShieldAlert`, solo para ADMIN).
- **Ver foto:** se carga al pulsar (no al cargar la página), con «Disponible hasta el 08/01/2027» y aviso «Úsela solo para identificar a quien marcó.» Foto borrada: texto «Borrada».
- Acción única para revocados: **Asignar a un colaborador** (A3b) si el ADMIN lo decide; nunca «Aprobar».

### D1. Gestión de dispositivos: estado de los quioscos (HU-13)

```
Gestión de Dispositivos                                      [QrCode Vincular quiosco]

┌BentoCard──────────────┐┌BentoCard──────────────────┐┌BentoCard──────────────┐
│Quioscos sin conexión 2 ││Marcas sin enviar          ││Quioscos con avisos  1 │
│1 hace más de 4 h       ││(reportadas)            47 ││Reloj desajustado      │
└────────────────────────┘└───────────────────────────┘└───────────────────────┘

┌Dispositivo──────┬Sucursal─┬Conexión─────────────────────┬Marcas sin enviar─┬Estado──────┬Acción─────────┐
│[Monitor] Tablet │Piantini │[CloudOff Sin conexión desde │40 · espacio 32 % │[Activo]    │[Ver marcas]   │
│entrada          │[Sin     │ 8:41 p. m.] hace 5 h        │reportado 8:41 p.m│[ClockAlert │[Revocar]      │
│                 │conexión:│                             │                  │Reloj desaju│               │
│                 │activado]│                             │                  │stado]      │               │
│[Monitor] Tablet │Naco     │[Wifi En línea] hace 1 min   │0                 │[Activo]    │[Revocar]      │
│[Monitor] Tablet │Bella V. │[CircleSlash Revocado]       │8 recibidas para  │[Revocado]  │[Descartar     │
│vieja            │         │                             │revisión          │            │marcas]        │
└─────────────────┴─────────┴─────────────────────────────┴──────────────────┴────────────┴───────────────┘
```

- **Columna Conexión** (sustituye a «Última Conexión», sin perder el dato): «En línea» (`success`, `Wifi`) + «hace 1 min»; «Sin conexión desde 8:41 p. m.» (`info`, `CloudOff`) + «hace 5 h»; si supera el umbral (4 h, P-14) el tono pasa a `warning` y se añade «Más de 4 h sin conexión». Fecha si no es hoy: «desde el 14/12 8:41 p. m.». «Nunca» si no hay contacto.
- **Columna Marcas sin enviar:** «40 · espacio 32 %» + `text-sm text-muted` «reportado 8:41 p. m.»; «—» con «Sin reporte» si el quiosco no lo informó; espacio ≥ 80 % en `warning` con `HardDrive` «Espacio casi lleno».
- **Badge de sucursal** bajo el nombre: «Sin conexión: activado» (`info`) o nada si está desactivado (evita ruido).
- **Avisos** (`Badge` `warning` en la columna Estado): «Reloj desajustado» (`ClockAlert`), «Marca alterada» (`ShieldAlert`, solo ADMIN), «Marcas sin enviar hace 7 días» (`Hourglass`).
- **Ver marcas:** enlace a A1 con `?origen=sin-conexion&quiosco=<id>`. Texto accesible: «Ver marcas registradas sin conexión de Tablet entrada».
- **Tarjetas < 640 px:** las mismas filas en tarjeta (patrón actual), con Conexión y Marcas sin enviar como líneas propias; ningún dato se oculta.

### D2. Descartar las marcas de un quiosco revocado (P-8)

`Dialog` desde «Descartar marcas» (solo ADMIN, solo quioscos revocados con marcas pendientes o intentos):
- Texto: «Se descartarán las 8 marcas pendientes de Tablet vieja. No contarán para nadie y quedará registrado quién lo hizo y por qué.»
- `Select` «Motivo *»: «Equipo robado o extraviado», «Equipo dado de baja», «Otro».
- `NoteField` obligatorio 10-500.
- Botón `danger` **Descartar 8 marcas** / **Cancelar**. Resultado: `Alert` `success` «Se descartaron 8 marcas de Tablet vieja.»

### S1. Sucursal: activar el marcaje sin conexión (HU-12)

Bloque nuevo dentro del formulario de edición de sucursal (`BranchForm`), visible para ADMIN; los demás roles lo ven en solo lectura.

```
┌ Marcaje sin conexión en el quiosco ──────────────────────────────────┐
│ Si se va el internet, los quioscos de esta sucursal guardan las     │
│ marcas con foto en el equipo, protegidas, y las envían al volver la │
│ red. Las marcas sin alertas se aprueban solas con el rótulo         │
│ «Registrada sin conexión»; las demás quedan para revisión.          │
│                                                                      │
│ [■■□ Desactivado]  Marcaje sin conexión                              │  ← role="switch", ≥ 44 px
│                                                                      │
│ Máximo sin conexión: 72 horas · Foto obligatoria sin red             │
│ Último cambio: 02/12/2026 · Ana Pérez (ADMIN) · Desactivado → Activado│
└──────────────────────────────────────────────────────────────────────┘
```
- El cambio no se aplica al tocar: abre **S2**. El interruptor refleja el valor guardado.
- Deshabilitado (P-UX-5) con motivo visible: «Antes de activarlo hay que actualizar el texto del consentimiento biométrico (revisión legal pendiente).»
- En la lista de sucursales: `Badge` `info` `CloudOff` «Sin conexión: activado» en la fila.

### S2. Confirmación de activación o desactivación

`Dialog`:
- **Activar:** título «¿Activar el marcaje sin conexión en Sucursal Piantini?». Lista breve: «Los quioscos guardarán marcas y fotos protegidas hasta por 72 horas sin internet.» / «Sin red se pide siempre la foto.» / «Las marcas se borran del equipo en cuanto llegan.» / «Se aplica en la próxima conexión de cada quiosco.» Botones **Activar** (primario) / **Cancelar**.
- **Desactivar:** título «¿Desactivar el marcaje sin conexión en Sucursal Piantini?». Texto: «Los quioscos dejarán de guardar marcas sin internet en su próxima conexión. Las marcas que ya tengan guardadas se enviarán igual.» Botones **Desactivar** (`secondary`, no destructivo) / **Cancelar**.
- Resultado en `role="status"`: «Marcaje sin conexión activado en Sucursal Piantini. Los quioscos lo aplicarán en su próxima conexión.» / «… desactivado …».
- Auditoría (usuario, fecha, valor anterior y nuevo) visible en «Último cambio».

### N1. Corte diario (HU-11)

- **Tabla de cortes (`DailyCutTable`)**, columna «Estado de Despacho» o una nueva «Avisos»: `Badge` `warning` `CloudOff` «Puede estar incompleto» y `Badge` `warning` `CalendarSync` «Requiere recálculo». Texto completo en `text-sm text-muted` bajo el badge (no en tooltip).
- **Detalle (`DailyCutBreakdownDrawer`), PDF y correo**, `Alert` `warning` arriba (texto exacto, hora en 12 h): «Puede estar incompleto: 1 quiosco sin sincronizar desde las 8:41 p. m.» (plural: «2 quioscos sin sincronizar; el más antiguo desde las 8:41 p. m.»).
- **Requiere recálculo:** `Alert` `warning`: «Llegaron 3 marcas registradas sin conexión de este día después de generar el corte. Requiere recálculo.» + **Recalcular** (compuerta existente con justificación y auditoría).
- Las filas del desglose con marcas offline muestran el rótulo «Registrada sin conexión» junto a la hora.

### N2. Cierre de nómina (HU-11, P-10)

Nueva sección en `ClosePeriodDialog`, mismo patrón que «Avisos de marcajes faltantes»:

```
┌ Quioscos sin sincronizar ─────────────────────────────────────┐
│ [CloudOff] 1 quiosco sin sincronizar desde el 14/12 8:41 p. m.;│
│ puede haber marcas que falten.                                │
│ Tablet entrada · Sucursal Piantini                            │
│ Lo que llegue después del cierre aparecerá como «Cambio        │
│ posterior al cierre».                                         │
│ [ ] Entiendo que pueden faltar marcas y cierro igual.          │
│ Motivo del cierre * [..............................] 0/500     │
└───────────────────────────────────────────────────────────────┘
```
- Casilla y motivo (10-500, `NoteField`) obligatorios para habilitar **Aprobar y Cerrar Definitivamente**; el botón deshabilitado lleva el motivo visible («Confirma el aviso de quioscos sin sincronizar»).
- No bloquea el cierre (P-10). Texto en `text-sm` como mínimo (el diálogo actual usa `text-xs`: ver §8).
- En el detalle del periodo, las marcas offline aprobadas después del cálculo muestran el motivo MAR-APR de la Spec nómina; no se diseña aquí.

### P1. Portal del colaborador: Mis marcajes (HU-15)

En `RecentPunchesAccordion` (`/marcar`):

```
Mis marcajes recientes
[LogIn] Entrada                    [CloudOff Registrada sin conexión]
        mar 09/12 · 08:02 a. m.     [Clock Pendiente de aprobación]
        Comprobante K7P 4QX
[LogOut] Salida                     (aprobada: sin badge, como hoy)
        mar 09/12 · 05:02 p. m.
[LogIn] Entrada                    [CloudOff Registrada sin conexión]
        lun 08/12 · 08:10 a. m.     [XCircle Rechazado]
        Nota: «La hora no coincide con el turno. Habla con tu supervisor.»
──────────────────────────────────────────────────────
Si marcaste en un quiosco sin conexión, tu marca aparecerá aquí
cuando el quiosco vuelva a conectarse.
```
- Rótulo siempre visible para estas marcas, también aprobadas (texto + icono).
- Estado con `punchStatusView` (texto real). Si se eligió otra hora: «Hora ajustada por tu supervisor: 08:04 a. m.».
- Comprobante visible para que el colaborador lo relacione con lo que anotó.
- No se muestran intentos rechazados ni marcas «Identidad no verificada» (no están asociadas a la persona).
- Respeta el fondo actual del portal (P-UX-10 de la UX de permisos, pendiente).

---

## 5. Especificación de componentes ricos

### 5.1 Indicador de estado del quiosco (`KioskConnectionStatus`, composición nueva)
Chip (`Badge`) + banda (`Alert` sin cierre) + barra de progreso, alimentados por un único estado (1-5 o «sin modo offline»). Se construye con tokens existentes; no es librería nueva. Mismo componente se puede reutilizar en la #19.

### 5.2 Tarjetas KPI (`BentoCard` existente)
| Pantalla | KPI | Icono (recuadro `bg-*-bg`) | Tono | Enlace |
|---|---|---|---|---|
| Asistencia | Registradas sin conexión (7 d) · «N por revisar» | `CloudOff` | `info` | aplica el filtro |
| Dispositivos | Quioscos sin conexión · «N hace más de 4 h» | `CloudOff` | `info` (o `warning` si hay alguno > 4 h) | filtra la tabla |
| Dispositivos | Marcas sin enviar (reportadas) | `CloudUpload` | `info` | — |
| Dispositivos | Quioscos con avisos · motivo principal | `ClockAlert` | `warning` | filtra la tabla |

Sin sparklines ni deltas: no ayudan a decidir y un «+12 vs ayer» de marcas offline se lee como un problema del colaborador. Cifras `text-3xl font-semibold tabular-nums`.

### 5.3 Fila de marca offline (alta fidelidad)
Avatar de iniciales (`DenseAvatar`), nombre `font-semibold`, sucursal `text-sm text-muted`; hora con `tabular-nums` y la aclaración «(según el quiosco)»; origen con icono `Tablet` + nombre del quiosco; rótulo `info` y retraso; banderas que envuelven (regla «Chip Collection Reflow»).

### 5.4 Bloque de horas offline (`OfflineTimeBlock`, composición)
`dl` de dos columnas (`grid-cols-[auto_1fr]`), una fila por hora, `tabular-nums`, fecha siempre presente cuando difiere del día de la marca. Se usa en A2 y en el historial.

### 5.5 Textos de notificación (centro de notificaciones, HU-13)
- «El quiosco Tablet entrada (Piantini) lleva más de 4 horas sin conexión.»
- «El reloj del quiosco Tablet entrada está desajustado. Sus marcas sin conexión quedaron para revisión.»
- «El quiosco Tablet entrada envió una marca que no pasó la verificación de integridad.» (solo ADMIN; en la auditoría queda «Marca offline alterada»).
- «Varios PIN que no corresponden al código 1042 en el quiosco Tablet entrada. Revise las marcas con identidad no verificada.» (sin la palabra «adivinar», sin acusar).
- «Llegaron 40 marcas registradas sin conexión de Sucursal Piantini; 6 necesitan revisión.»
- «El quiosco Tablet entrada tiene marcas sin enviar desde hace 7 días. Contacte al equipo o decida qué hacer con ellas.»
- «El corte del 10/12 de Sucursal Piantini requiere recálculo: llegaron marcas registradas sin conexión.»

---

## 6. Estados de UI

| Pantalla | Carga | Vacío | Error | Éxito | Deshabilitado | Sin conexión |
|---|---|---|---|---|---|---|
| K0 Indicador | Al iniciar: «Comprobando conexión…» (≤ 3 s) | — | — | «En línea» y anuncio de envío completo | — | Estados 2-5 |
| K1 Estación | Arranque tras corte de luz: `Spinner` «Iniciando quiosco…» y vuelve con la cola intacta | Cola vacía: estado 2 con «Las marcas se guardan en este equipo» | Código fuera del padrón, sin rostro, sin consentimiento (K3) | → K2 | **Marcar** sin código/PIN, sin cámara (con motivo); estación sustituida en lleno/ventana vencida | Es el caso principal |
| K2 Confirmación | — | — | — | Mensaje + comprobante 3 s | — | — |
| K3.4/K3.5 Bloqueos | Barra «Enviando… (x de N)» | — | Red cae durante el envío: «Quedan N marcas por enviar» | «Listo. Se borraron los datos de este equipo.» | Sin cámara ni teclado | Reintenta solo |
| K4 Desvincular | — | — | Clave errónea (existente) | Existente | **Desvincular** con cola > 0 (motivo visible) | No se puede desvincular sin red |
| A1 Asistencia | `AsistenciaSkeleton` | Filtro sin resultados: `EmptyState` `CloudOff` «No hay marcas registradas sin conexión con estos filtros» + **Quitar filtro**; sin pendientes: existente | `LoadError` + **Reintentar**; comprobante no encontrado junto al campo | Anuncio «Marcaje de María Gómez aprobado (Entrada, mar 09/12, 08:04 a. m.). Quedan 8 pendientes.» | Casilla de lote deshabilitada con motivo | Banda existente del panel; decisiones pausadas |
| A2 Detalle | «Cargando detalle…» (existente) | — | Existente + conflicto concurrente | Cierra y anuncia | Pie según rol, propio, periodo cerrado | Igual que A1 |
| A3 / A3b | **Aprobar** con `loading` «Aprobando…» | Combobox: «No hay colaboradores con ese nombre en tu sucursal» | Hora o tipo sin elegir, nota corta: junto al campo | «Marca asignada a Juan Rodríguez.» | — | Igual que A1 |
| A4 Intentos | Esqueleto de tabla | `EmptyState` `ShieldCheck` «No hay intentos rechazados en los últimos 30 días» | `LoadError` | — | Foto borrada: «Borrada» | Igual que A1 |
| D1 Dispositivos | Esqueleto de tabla y KPIs | Existente «No hay dispositivos vinculados»; sin quioscos offline: KPI «0» con «Todos los quioscos en línea» | `LoadError` | — | «Descartar marcas» solo ADMIN y quiosco revocado | Igual que A1 |
| D2 Descartar | **Descartar** con `loading` | — | Motivo o nota vacíos | `Alert` `success` | — | — |
| S1/S2 Sucursal | Interruptor con `aria-busy` al guardar | — | `Alert` error y el interruptor vuelve | `role="status"` con texto completo | No ADMIN (solo lectura); consentimiento pendiente (P-UX-5) | Guardar deshabilitado con motivo |
| N1 Corte | Existente | Sin avisos: no se muestra nada | Recalcular fallido: `Alert` existente | «Corte recalculado» (existente) | **Recalcular** según rol | — |
| N2 Cierre | Existente | Sin quioscos offline: la sección no aparece | Motivo corto junto al campo | Existente | Botón de cierre hasta confirmar | — |
| P1 Portal | Existente | Texto fijo sobre marcas aún en el quiosco | Existente | — | — | Última lista cargada (existente) |

---

## 7. Design system aplicado

- **Fuente:** `D:/EquipoDev-Memoria/GeboArt.Dev/Proyectos/CheckIn/MASTER.md`. Sin override de página. Diales: densidad 8 en `/admin`, 4 en `/kiosk` y `/marcar`; variance 3; motion 2.
- **Color:** `bg-bg`, `bg-surface`, `bg-surface-muted`, `text-fg`, `text-muted`, `border-border`, `border-input`, `bg-brand`/`text-brand-contrast`, `bg-brand-soft`, `outline-ring`; tonos `success`, `warning`, `error`, `info`, `neutral` de `tones.ts`. **`info` = sin conexión / registrada sin conexión** (ya es su significado en `MASTER.md` §1 y en `deferredView`). Sin hex ni `dark:`. **Ningún par de color nuevo**: los pares `info`/`warning`/`error`/`success` ya están en `contrast.test.ts`.
- **Tipografía:** Hanken Grotesk. Quiosco: banda `text-base font-semibold`, título de confirmación `text-3xl font-extrabold`, comprobante `text-4xl font-bold tabular-nums tracking-widest`, mensajes de error `text-base`. Panel: título `text-2xl font-extrabold`, cuerpo `text-base`, secundario `text-sm`, etiqueta KPI `text-xs uppercase tracking-wide` (mínimo absoluto). `tabular-nums` en horas, retrasos, contadores, porcentajes y comprobantes. Hora 12 h «a. m./p. m.», fecha `DD/MM`, zona `America/Santo_Domingo` (la spec escribe «20:41»; se presenta «8:41 p. m.» por `MASTER.md` §2).
- **Forma:** botones y campos `rounded-md`; tarjetas, diálogos y paneles de bloqueo `rounded-lg`; botón Marcar `rounded-xl`; badges `rounded-full`.
- **Sombra:** `shadow-card` en tarjetas; `shadow-raised` solo en el botón Marcar y la confirmación (como hoy). En oscuro, borde.
- **Espaciado:** quiosco `p-4 md:p-6`, `gap-6` entre columnas; panel `space-y-6` entre bloques, `gap-4` entre KPIs, `p-4`/`p-5` en tarjetas.

---

## 8. Checklist de accesibilidad WCAG 2.1 AA

- [ ] **Contraste ≥ 4.5:1** en todo texto con los pares de `MASTER.md` §1 (verificados por `contrast.test.ts`); bordes de campos, interruptor, barra de progreso y foco ≥ 3:1 (`--input`, `--ring`). El quiosco funciona en claro y oscuro (`ThemeToggle` existente).
- [ ] **Estado nunca solo por color:** cada estado del indicador lleva texto + icono; los 5 estados difieren en el texto, no solo en el tono. Banderas, rótulo, «Duplicada», «Requiere recálculo» y conexión de dispositivos con texto visible.
- [ ] **Objetivos ≥ 44 × 44 px:** teclado del quiosco ≥ 52 px (existente) con 8 px de separación; Marcar `lg` (≥ 72 px); «Mostrar 10 segundos más» `md`; filtro, campo de comprobante, radios de A3 (en `label` de 44 px), interruptor de S1 y casillas de N2 ≥ 44 px.
- [ ] **Foco visible** (`:focus-visible`, 2 px `--ring`) en teclado, campos Código/PIN, Marcar, filtro, búsqueda, radios, combobox, interruptor y botones de diálogo; `scroll-padding` para que la cabecera, la banda del quiosco y la barra inferior del panel no lo tapen.
- [ ] **Teclado:** en el quiosco, dígitos, Tab entre Código y PIN, Enter para avanzar/marcar, Retroceso (existente); el botón «Mostrar 10 segundos más» recibe el foco en K2. En el panel, Tab en orden visual, flechas en `radiogroup`, Espacio en el interruptor, Enter en la búsqueda, Escape cierra diálogos y devuelve el foco al control que los abrió.
- [ ] **Anuncios:** un único `role="status"` por zona con mensaje completo («Enviando 40 marcas», no «40»); en el quiosco solo cambios de estado, no cada marca enviada; la confirmación K2 con `aria-live="assertive"` (existente).
- [ ] **Tiempo (2.2.1):** la confirmación de 3 s es un requisito de privacidad (H4); el comprobante es la única información que el usuario podría necesitar más tiempo: se ofrece «Mostrar 10 segundos más» (P-UX-3) y queda además en el portal (P1). Ningún formulario del panel tiene límite de tiempo.
- [ ] **Formularios:** etiqueta visible en Comprobante, hora, tipo, colaborador, motivo y nota; `aria-describedby` para ayudas y contadores; `aria-invalid` + error junto al campo con `role="alert"`.
- [ ] **Interruptor S1:** `role="switch"` + `aria-checked`, etiqueta «Marcaje sin conexión», estado también en texto («Activado»/«Desactivado»).
- [ ] **Movimiento reducido:** sin giro del icono `RefreshCw`, sin pulso del punto de estado ni transición de la barra con `prefers-reduced-motion`.
- [ ] **Texto mínimo:** nada nuevo por debajo de 14 px de cuerpo / 12 px de etiqueta. Observación: el quiosco usa hoy etiquetas de 10 px («Código de Empleado», «PIN Secreto») y `ClosePeriodDialog` usa `text-xs` en avisos; las piezas nuevas no heredan esos tamaños (ver P-UX-11).
- [ ] **360 px y zoom 200 %:** sin desplazamiento horizontal de página en el panel; tabla de dispositivos e intentos pasan a tarjetas < 640 px; los badges envuelven.

---

## 9. Responsive

| Ancho | Quiosco (K0-K4) | Panel (A1-A4, D1-D2, S1-S2, N1-N2) |
|---|---|---|
| 360-639 px (móvil usado como quiosco) | Una columna: cámara arriba (`aspect-4/3`), teclado debajo; banda de estado a ancho completo y chip abreviado («Sin conexión · 3»); confirmación a ancho completo | Topbar 56 px + barra inferior; KPIs en 1 columna; campo Comprobante a ancho completo arriba de los filtros; filtros en hoja «Filtros (N)»; lista de tarjetas con rótulo, retraso y banderas; A2 a pantalla completa; tabla de dispositivos e intentos en tarjetas |
| 640-1023 px (tablet vertical) | Dos columnas desde `md` (768 px), una por debajo | KPIs en 3 columnas; tabla con desplazamiento interno si hace falta; A2 diálogo `sm:max-w-[560px]` |
| ≥ 1024 px (tablet horizontal / PC) | Dos columnas `max-w-4xl` (existente) | Sidebar 240 px; filtros en línea; tabla completa |

Nunca se esconde un dato al bajar de ancho: en tarjetas aparecen la hora según el quiosco, el rótulo, el retraso, el quiosco, las banderas, el comprobante y la conexión.

---

## 10. Decisiones visuales para README

1. **«Sin conexión» se pinta en azul informativo, no en rojo.** Marcar sin red no es una falta; el rojo solo aparece cuando el quiosco ya no puede guardar más marcas.
2. **Indicador de conexión doble y siempre con texto.** Un chip fijo en la cabecera y una banda cuando no hay red, con 5 estados que se distinguen por texto e icono y que nunca muestran nombres ni horas.
3. **Sin red el quiosco no pregunta el tipo de marca.** El colaborador escribe código y PIN y se toma la foto; el sistema asigna entrada, salida o descanso al enviarla.
4. **Confirmación offline con comprobante.** La pantalla dice «Marca guardada sin conexión», muestra el primer nombre y un comprobante de 6 caracteres que el supervisor encuentra en 2 clics.
5. **Rótulo «Registrada sin conexión» permanente.** Se ve en Asistencia, el detalle, el corte, el portal y las exportaciones, y sustituye a «Diferido» para estas marcas.
6. **La hora dudosa la decide una persona, a la vista.** Con «Hora no fiable» el supervisor elige entre la hora del quiosco, la estimada u otra, sin opción preseleccionada, con nota y con la más favorable al colaborador señalada.

---

## 11. Necesidades de datos para el arquitecto (sin contratos)

- **Quiosco, indicador:** estado de red, si el modo offline está activo para la sucursal (último valor recibido), tamaño de la cola, progreso del envío (x de N), porcentaje de espacio usado frente a la capacidad, hora de la última confirmación del servidor (para la ventana de 72 h), fecha de vencimiento de la vinculación, marca más antigua sin enviar (regla de 7 días).
- **Quiosco, marca offline:** padrón mínimo de la sucursal (código, primer nombre, consentimiento vigente; P-5), detección local de presencia de rostro, hora del dispositivo, generador del comprobante de 6 caracteres sin ambigüedades; resultado del envío por marca (aceptada, rechazada, revocado, suspendido) para la transición K3.4/K3.5.
- **Quiosco, arranque sin red:** que la pantalla y la sesión del quiosco puedan cargarse sin red tras un reinicio (hoy `page.tsx` se resuelve en el servidor) — necesidad, no solución.
- **A1/A2:** por marca: indicador offline, hora según el quiosco, hora estimada, última hora confiable, hora de recepción, retraso calculado, quiosco de origen (nombre), comprobante, resultado del PIN, tipo asignado o desconocido, banderas nuevas, hora elegida y su origen (declarada/estimada/otra), marca original de una duplicada, si el periodo está cerrado; contadores por filtro; búsqueda por comprobante en marcas e intentos dentro del alcance; filtros por sucursal, fecha y quiosco.
- **A3:** marcas del mismo colaborador ese día (para elegir tipo), cuál opción es más favorable según el tipo, catálogo de motivos rápidos.
- **A3b:** colaboradores del alcance con código y foto de enrolamiento.
- **A4:** intentos rechazados de 30 días con motivo, quiosco, hora, comprobante y disponibilidad de la selfie (plazo de borrado).
- **D1/D2:** por quiosco: último contacto, estado (en línea / sin conexión desde), cola reportada y hora del reporte, espacio usado, avisos (reloj desajustado, marca alterada, 7 días), modo offline de su sucursal, umbral de alerta de la empresa (P-14); cantidad de marcas pendientes de un quiosco revocado.
- **S1/S2:** valor actual del modo offline por sucursal, último cambio (usuario, fecha, valor anterior y nuevo), si el consentimiento vigente ya menciona el almacenamiento temporal (P-9), rol del usuario.
- **N1:** por corte: quioscos de la sucursal sin contacto en el momento de generarlo y desde cuándo; marcas offline llegadas después con fecha del corte.
- **N2:** quioscos de la empresa sin contacto desde antes del fin del periodo, con nombre, sucursal y hora del último contacto.
- **P1:** marcas propias con indicador offline, comprobante, estado, nota de decisión y hora ajustada.
- **Notificaciones:** eventos de desconexión prolongada, reloj, integridad, PIN repetido, lote recibido, 7 días y recálculo.

---

## 12. Trazabilidad

| Comando `search.py` (ui-ux-pro-max) | Resultado elegido |
|---|---|
| `"offline status indicator" --domain ux -n 2` | Submit Feedback (carga → éxito/error) y Focus States → estados de K1/K2 y foco visible. Sin regla específica de indicador de red: **fallback sin coincidencia** para el indicador; se usa el significado de `info` de `MASTER.md` y `deferredView` |
| `"sync progress" --domain ux -n 2` | Progress Indicators → «Enviando marcas (x de N)» con barra |
| `"kiosk touch" --domain ux -n 2` | Touch Spacing (8 px) y Touch Target Size → §8 |
| `"status color only" --domain ux -n 2` | Color Only → 5 estados con texto e icono; Submit Feedback |
| `"live region announcement" --domain ux -n 2` | Contextual Live Badge Updates → un `role="status"` con mensaje completo, solo en cambios de estado |
| `"timeout auto dismiss" --domain ux -n 2` | Auto-Rotating Content Controls (control para detener lo automático) → «Mostrar 10 segundos más» (P-UX-3) |
| `"image comparison side" --domain ux -n 2` | Image Optimization / Image Scaling → se reutiliza `BiometricAuditSection`; **fallback sin coincidencia** para la comparación lado a lado |
| `"filter chips combine" --domain ux -n 2` | Chip Collection Reflow y Compact Label Semantics → banderas que envuelven; el filtro es botón con `aria-pressed`, los badges son estáticos |
| `"toggle setting confirm" --domain ux -n 2` | Confirmation Messages y Success Feedback → S2 y su mensaje de resultado |
| `"time format relative" --domain ux -n 2` | Number Formatting / Consistent Help → retraso «6 h 12 min»; ayuda en el mismo sitio. **Fallback** para el formato relativo |
| `"offline service worker" --stack nextjs -n 2` | 0 resultados → reintento `"caching data fetching"`: cacheTag / cacheLife (no aplican a la cola offline; nota para el architect sobre el arranque sin red) |

No se ejecutó `--design-system --persist`: `MASTER.md` ya existe. Memoria consultada por sistema de archivos (guía, CheckIn.md, Pendientes, spec, decisión, MASTER.md, UX de referencia); no se usó el MCP de grafo en esta sesión.

---

## 13. Preguntas abiertas

**Para el dueño (con recomendación)**
- **P-UX-1. Selector de tipo en línea.** Sin red el quiosco ya no pide Entrada/Salida (P-6), pero en línea lo sigue pidiendo hasta que se haga la spec de tu objeción del 2026-11-11. El colaborador verá dos pantallas distintas según haya red. **Recomendación:** aceptar la diferencia en esta feature y priorizar la spec de tipo automático en línea justo después, para que ambos modos queden iguales.
- **P-UX-2. Nombre al teclear el código.** Con el padrón se podría saludar («Hola, María») en cuanto se escribe el código, pero cualquiera podría descubrir qué nombre corresponde a cada código. **Recomendación:** mostrar el primer nombre solo en la confirmación (como dice la spec) y avisar «Revise su código» solo después de pulsar Marcar.
- **P-UX-3. Tiempo para anotar el comprobante.** 3 segundos son poco para anotar 6 caracteres. **Recomendación:** mantener los 3 s y añadir un botón «Mostrar 10 segundos más» (una sola vez); el comprobante también queda en el portal del colaborador.
- **P-UX-4. Tú o usted en el quiosco.** La spec escribe en usted («Avise a su supervisor») y el quiosco actual usa tú («Ingresa tu código»). **Recomendación:** usted en todo el quiosco (pantalla compartida, en público) y tú en el portal personal; unificar los textos actuales del quiosco en el mismo cambio.
- **P-UX-5. Activar antes del consentimiento nuevo.** P-9 exige el texto revisado por el abogado antes de producción. **Recomendación:** el interruptor de la sucursal queda deshabilitado, con el motivo visible, hasta que exista la versión nueva del consentimiento.
- **P-UX-6. Desvincular con marcas sin enviar.** **Recomendación:** desde el quiosco no se puede desvincular mientras haya marcas en cola; solo un ADMIN, desde el panel y pasados 7 días, decide forzar la entrega o borrarlas con registro firmado (§4.3 spec).
- **P-UX-7. «Registrada sin conexión» en lugar de «Diferido».** **Recomendación:** para las marcas del quiosco offline mostrar solo «Registrada sin conexión»; «Diferido» queda para la cola del celular.
- **P-UX-8. Rótulo «Llegó después de 72 horas».** **Recomendación:** renombrar el texto de `DEFERRED_TOO_OLD` («Marcaje diferido demasiado antiguo») por «Llegó después de 72 horas», más claro y sin juicio.

**Para el arquitecto**
- **P-UX-9.** Asistencia no tiene hoy filtros de sucursal ni de fecha en pantalla (solo las vistas). La spec pide combinar «Registradas sin conexión» con ellos: ¿se crean ahora o el filtro se combina solo con las vistas?
- **P-UX-10.** ¿Cómo sabe el panel que un quiosco está «En línea» sin la telemetría de la #19? Se necesita al menos un último contacto fiable y la cola/espacio reportados en cada contacto.
- **P-UX-11.** El quiosco usa etiquetas de 10 px y `ClosePeriodDialog` avisos en `text-xs`, por debajo del mínimo de `MASTER.md`. ¿Se corrigen dentro de esta feature (los toca de todos modos) o en un fix aparte?
- **P-UX-12.** Rutas propuestas: `/admin/asistencia?origen=sin-conexion`, `&quiosco=<id>`, `?vista=intentos`, búsqueda `?comprobante=`. Alfabeto del comprobante sin 0/O/1/I/L.
- **P-UX-13.** Arranque del quiosco sin red tras un corte de luz: hoy la página se resuelve en el servidor. ¿Cómo se garantiza que vuelva a la estación con la cola intacta (HU-10)?
- **P-UX-14.** Ubicación del umbral de 4 h (P-14, por empresa): propongo Configuración → «Asistencia y Tolerancia», bloque «Quioscos sin conexión». ¿Confirmas?

---

## Adenda 1 (2026-12-10)

> **Origen:** [[GeboArt.Dev/Proyectos/CheckIn/ADR/ADR 040 - Marcaje Sin Conexion en el Quiosco|ADR 040]], sección «Adenda 1 (2026-12-10)», punto A2, aprobada por el dueño el 2026-12-10. Criterio legal: [[GeboArt.Dev/Proyectos/CheckIn/Legal/Legal - consulta-cuaderno-adr-040-042|cuaderno legal]], pregunta 1 (pendiente del abogado).
>
> **Alcance:** sustituye K3.3, el camino «sin consentimiento» de §3.1, el texto bajo la cámara de K1, la fila HU-8 de §1 y el escenario «Colaborador sin consentimiento biométrico» de HU-8. Añade el rótulo de `OFFLINE_SELFIE_OMITTED`, el bloque «Sin foto» de A2 y la nota de aprobación una a una. El resto del documento no cambia. Tokens y componentes: los de §7; ningún par de color nuevo.
>
> **Principio:** sin conexión, el quiosco se comporta igual con todas las personas. Quien mire la pantalla o la fila no puede saber si a alguien se le tomó foto ni si aceptó el aviso.

### AD1.1 K3.3 rediseñada: marca sin foto para quien no aceptó el aviso vigente (HU-8)

**Flujo** (quiosco sin conexión, con padrón cargado). Código + PIN → **Marcar** → el quiosco busca el código en el padrón:

| Caso | Qué hace el quiosco | Qué ve la persona |
|---|---|---|
| Fuera del padrón | Sin cambios | «Revise su código. No aparece en esta sucursal.» |
| `consent = true` | Sin cambios: detección de rostro, 2 intentos, selfie | K3.0 si no hay rostro; si no, K2 |
| `consent = false` (en gracia, pospuso, rechazó o retiró; el quiosco no distingue) | No lee ningún fotograma, no llama al detector y no escribe ninguna imagen. Sella la marca solo con código y PIN | **Lo mismo que cualquier persona:** «Guardando…» y después K2 idéntica |
| Sin padrón cargado | No guarda nada; la estación se sustituye antes de teclear (AD1.1.3) | Panel «Marcaje sin conexión no disponible.» |

**AD1.1.1 Reglas para no revelar el consentimiento**
1. **Misma pantalla.** La vista previa de la cámara y el chip «Cámara activa» siguen como están: la cámara está encendida aunque no se lea ningún fotograma.
2. **Sin efecto de captura.** En modo sin conexión, ninguna marca muestra destello, fotograma congelado ni sonido de obturador. El único sonido es el de confirmación de K2 (el existente).
3. **Mismo tiempo.** «Guardando…» dura lo mismo para todas las marcas sin conexión: un mínimo fijo igual para todos que no baje de la mediana observada de la detección de rostro (dentro del límite de 3,5 s de §3.1). Si no, una marca rápida delataría que no se tomó foto. El valor lo fija `frontend-dev` midiendo en las tablets del piloto.
4. **K2 idéntica**, carácter por carácter, incluido el anuncio para lectores de pantalla: badge «Guardada sin conexión», «¡Gracias, {primer nombre}!», «Marca guardada sin conexión · {hh:mm a. m.} · Se enviará al volver la red», «Comprobante», «Anótelo si quiere consultar su marca después.», «Mostrar 10 segundos más» y «Listo para el siguiente colaborador en 3 segundos…». Anuncio: «Marca guardada sin conexión a las {h:mm a. m.}. Se enviará al volver la red. Comprobante {caracteres separados}.»
5. **Antiinundación igual** (5 por código y hora), con el mismo mensaje para todos.
6. **Riesgo residual aceptado:** el reintento por falta de rostro (K3.0) solo puede aparecerle a quien sí aceptó el aviso. Muestra que a esa persona se le toma foto, que es el caso común, y nunca señala a quien no aceptó.

**AD1.1.2 Texto bajo la cámara (K1, sin red, igual para todos)**
- Nuevo texto exacto: «Sin conexión, la foto se guarda protegida en este equipo y se borra al enviarla. Solo se toma si usted aceptó el aviso de privacidad vigente.»
- Sustituye a «Sin conexión la foto es obligatoria. Se guarda protegida en este equipo y se borra al enviarla.», que ya no es cierto para todos. Tamaño `text-sm`, `text-muted` sobre `bg-surface` (par ya verificado en `contrast.test.ts`).
- Es la única información que el quiosco da sobre la omisión. Se dirige a todos y no señala a nadie.

**AD1.1.3 Sin padrón cargado (K3.8, nuevo; sustituye la estación como K3.1)**
- Indicador K0 en estado 5 («Sin conexión · No se pueden guardar más marcas · Avise al supervisor» / chip «Marcaje offline no disponible»).
- Panel, texto exacto: título «Marcaje sin conexión no disponible.» y texto «Este equipo no tiene la lista de colaboradores de la sucursal. Avise a su supervisor para registrar su marca. Las marcas ya guardadas se enviarán al volver la red.»
- Nunca se supone el consentimiento. Consecuencia: el saludo de K2 «Código {código}» (sin padrón) ya no puede darse sin conexión y se retira (ver P-UX-16).

**Textos retirados:** «Sin conexión no podemos registrar su marca en este equipo. Debe marcar con su supervisor.» (K3.3 y §3.1).

### AD1.2 Rótulo de `OFFLINE_SELFIE_OMITTED` en el panel de revisión

| Código | Rótulo (exacto) | Icono | Tono en `FlagList` | Evidencia bajo el badge | Bloquea | Solo revisor | `manualOnly` |
|---|---|---|---|---|---|---|---|
| `OFFLINE_SELFIE_OMITTED` (nueva) | **Sin foto por aviso de privacidad sin aceptar: identidad no verificada** | `UserRoundSearch` | `warning` | «Se guardó con código y PIN, sin foto» | Sí | Sí | Sí |
| `OFFLINE_NO_BIOMETRIC_CONSENT` (existe) | Sin consentimiento biométrico (sin cambios) | `ShieldOff` | `warning` | «La foto se borró» | Sí | Sí | **Sí** (antes, no) |

**Por qué este rótulo y no el que propuso el ADR («Sin foto: aviso de privacidad no aceptado»)**
- Sigue el patrón de las banderas `manualOnly` de la 0.5.1 en `src/lib/punch/flag-catalog.ts`: «Marca diferida sin foto: identidad no verificada» y «Marca enviada como diferida sin retraso real: identidad no verificada». Comparte el mismo icono, `UserRoundSearch`.
- Su final coincide con el motivo del lote que ya existe en `review-errors.ts`: «excluido (decídelo una a una: identidad no verificada)».
- «Sin aceptar» es neutro: vale para quien está en la gracia, quien pospuso, quien rechazó y quien retiró la aceptación, sin revelar cuál de los casos es. «No aceptado» se lee como un rechazo.
- No empieza por «Marca diferida»: ese prefijo describe una posible evasión en `/marcar`, y aquí la falta de foto la impone la ley (ADR A2.5).
- Longitud de 68 caracteres, parecida a `DEFERRED_NO_DELAY` (70). `FlagList` envuelve el texto en tarjetas de 360 px.

**Coherencia con la 0.5.1**
- La etiqueta sale solo del catálogo (`FLAG_LABELS` → `FLAG_LABEL` en `src/lib/ui/punch-labels.ts`). B6 debe añadir el código al catálogo: sin él, la interfaz mostraría el respaldo genérico «Alerta de verificación».
- Las filas de la tabla «Nuevas banderas» de A1 que usan códigos sin prefijo (`POSSIBLE_DUPLICATE`, `KIOSK_REVOKED`, `NO_BIOMETRIC_CONSENT`…) se leen con los códigos `OFFLINE_` del catálogo, que es la fuente.

**Lote (A1).** En las marcas con `OFFLINE_SELFIE_OMITTED` u `OFFLINE_NO_BIOMETRIC_CONSENT`, la casilla de selección queda deshabilitada con tokens, no con `opacity`. Debajo se muestra el motivo, visible y en `text-sm text-muted`, enlazado con `aria-describedby`: «Revisión individual: confirme la identidad». El resumen del lote no cambia (texto existente de `review-errors.ts`).

**Detalle (A2): bloque «Sin foto».** Sustituye a `BiometricAuditSection`, sin miniaturas ni cifra de coincidencia.
- Recuadro `bg-surface-muted` `rounded-lg` `p-4` con el icono `ImageOff` (`aria-hidden`) y el título «Sin foto».
- Texto fijo: «Se guardó sin foto porque la persona no había aceptado el aviso de privacidad vigente. Confirme la identidad por otro medio.»
- Tono `neutral`, no `warning`: la falta de foto es una obligación legal, no una sospecha.
- **Omisión incoherente** (`selfieOmissionConsistent = false`): encima del bloque, `Alert` `warning`: «La persona ya había aceptado el aviso; el equipo debía tomar la foto. Revise el quiosco.» Con `true` o `null` no se muestra nada.
- **A3b sin foto:** donde iría la miniatura de la selfie, el texto «Sin foto».

**Portal (P1).** La persona ve su marca con «Registrada sin conexión» y «Pendiente de revisión», como cualquier pendiente. La bandera es solo para el revisor y nunca aparece en el portal.

### AD1.3 Nota obligatoria al aprobar una a una

`ApproveBox` existente (y A3 si además hay «Hora no fiable» o «Tipo por confirmar»), con las reglas actuales de la nota (5-500, `charCounter`, `isReasonValid`). Cuando la marca lleva `OFFLINE_SELFIE_OMITTED`, se añaden estos textos exactos:

| Elemento | Texto exacto |
|---|---|
| Texto fijo sobre el campo (`text-sm`) | «Esta marca no tiene foto. Apruébela si confirmó que la hizo esta persona; no la rechace solo por no tener foto.» |
| Etiqueta del campo (existente) | «Nota de aprobación (obligatoria, 5–500 caracteres) *» |
| Ayuda (`aria-describedby`) | «Indique cómo confirmó la identidad. No hace falta explicar por qué no hay foto. Visible para quienes revisan marcajes y registrada en auditoría.» |
| Motivos rápidos (solo en este caso) | «Identidad confirmada en persona» · «Confirmada con el colaborador» · «Coincide con la cámara de seguridad» |
| Error (existente) | El mensaje actual de `isReasonValid` junto al campo, `role="alert"`, con el foco en el campo |
| Éxito (existente) | «Marcaje de {nombre} aprobado ({tipo}, {fecha}, {hora}). Quedan {N} pendientes.» |

- La ayuda pide no explicar la falta de foto para que la nota, que queda en auditoría, no recoja el motivo por el que alguien no aceptó el aviso.
- Ningún motivo rápido menciona el aviso ni el consentimiento.
- **Rechazar** (`RejectForm`) no cambia: el texto fijo «Rechazar esta marca no genera descuentos ni amonestaciones automáticas.» sigue debajo del botón (I-NP).
- Para `OFFLINE_NO_BIOMETRIC_CONSENT`, ahora `manualOnly`, la nota es la existente, sin el texto fijo de arriba: la marca sí trajo foto, que se borra.

### AD1.4 Escenario HU-8 actualizado

Sustituye al escenario «Colaborador sin consentimiento biométrico» de la spec. Los escenarios de baja anterior, baja posterior y PIN incorrecto no cambian.

```gherkin
Escenario: Colaborador sin el aviso de privacidad vigente aceptado marca sin conexión
  Dado un quiosco sin conexión con el padrón de la sucursal cargado
  Y un colaborador cuyo registro en el padrón tiene el consentimiento sin cubrir (en la gracia, pospuesto, rechazado o retirado)
  Cuando escribe su código y su PIN y pulsa "Marcar"
  Entonces el quiosco no lee ningún fotograma, no llama al detector de rostro y no guarda ninguna imagen
  Y guarda la marca solo con código y PIN
  Y muestra "Guardando…" el mismo tiempo mínimo que a cualquier colaborador
  Y muestra la misma confirmación que a cualquier colaborador, con su comprobante, sin mencionar la foto ni el aviso
  Cuando la marca se sincroniza
  Entonces queda pendiente con la bandera "Sin foto por aviso de privacidad sin aceptar: identidad no verificada"
  Y no lleva banderas de verificación facial ni de prueba de vida
  Y no se sube ninguna imagen
  Y queda fuera de la aprobación en lote, con el motivo "Revisión individual: confirme la identidad"
  Y el supervisor la aprueba o la rechaza una a una con nota obligatoria
  Y no se rechaza solo por no tener foto; una vez aprobada cuenta para la nómina igual que cualquier otra marca
  Y el colaborador la ve en su portal como "Pendiente de revisión", sin la bandera

Escenario: Omisión que no cuadra con el consentimiento del servidor
  Dado un colaborador que ya había aceptado el aviso cubierto antes de la hora de la marca
  Cuando llega una marca suya guardada sin foto
  Entonces el detalle muestra "La persona ya había aceptado el aviso; el equipo debía tomar la foto. Revise el quiosco."
  Y la marca exige la misma decisión una a una

Escenario: Marca con foto de alguien sin consentimiento en el servidor
  Dado un colaborador sin consentimiento cubierto en el servidor
  Cuando se sincroniza una marca offline suya con selfie (padrón desactualizado o retirada posterior)
  Entonces la selfie no llega al motor facial y se borra en ≤ 24 h
  Y la marca queda pendiente con la bandera "Sin consentimiento biométrico", fuera de la aprobación en lote

Escenario: Quiosco sin padrón cargado
  Dado un quiosco sin conexión que no tiene el padrón de la sucursal
  Entonces la estación se sustituye por "Marcaje sin conexión no disponible." antes de que nadie teclee
  Y no se guarda ninguna marca
```

### AD1.5 Estados de UI añadidos

| Pantalla | Carga | Vacío | Error | Éxito | Deshabilitado |
|---|---|---|---|---|---|
| K3.3 marca sin foto | «Guardando…» con la duración mínima común | — | Fuera del padrón y antiinundación: los mismos textos para todos | K2 idéntica | **Marcar** sin código o PIN (existente). Cámara no disponible: K3.0 para todos (ver P-UX-15) |
| K3.8 sin padrón | «Iniciando quiosco…» (existente) | — | Panel «Marcaje sin conexión no disponible.» | Vuelve sola a la estación al recibir el padrón | Estación sustituida |
| A1 casilla de lote | — | — | — | — | Deshabilitada con «Revisión individual: confirme la identidad» |
| A2 bloque «Sin foto» | «Cargando detalle…» (existente) | — | `Alert` `warning` si la omisión es incoherente | — | — |
| ApproveBox con nota | «Aprobando…» (existente) | — | Nota corta: mensaje existente junto al campo | Anuncio existente y foco a la fila siguiente | **Aprobar** hasta que la nota sea válida (existente) |

### AD1.6 Checklist WCAG 2.1 AA (Adenda)

- [ ] **Contraste ≥ 4.5:1:** el texto bajo la cámara, el motivo de la casilla, el bloque «Sin foto» y la ayuda de la nota usan `text-muted` o `text-fg` sobre `bg-surface` o `bg-surface-muted`, pares ya verificados. El badge `warning` de la bandera usa el par existente de `tones.ts`. No hay colores nuevos.
- [ ] **Información no solo por color:** la bandera lleva icono y texto; el bloque «Sin foto» tiene título visible; la casilla deshabilitada explica el motivo en texto visible, no solo en un tooltip.
- [ ] **Objetivos ≥ 44 × 44 px:** no hay controles nuevos en el quiosco. En el panel, los tres motivos rápidos y la casilla (área de la `label`) miden al menos 44 px.
- [ ] **Foco visible y teclado:** el foco de la casilla deshabilitada sigue en el orden (`aria-disabled` con el motivo leído) para que quien usa teclado o lector conozca la razón. Los motivos rápidos son botones alcanzables con Tab y se activan con Enter o Espacio. El error de la nota mueve el foco al campo. Escape cierra A2 (existente).
- [ ] **Lectores de pantalla:** el anuncio de K2 es idéntico para todos (no revela la omisión). La bandera se lee con su texto completo.
- [ ] **Tiempo (2.2.1):** la duración mínima de «Guardando…» no supera los 3,5 s; no se añaden límites de tiempo.

### AD1.7 Decisiones visuales para README (Adenda)

1. **Sin conexión, quien no aceptó el aviso de privacidad marca igual, sin foto y sin que nadie lo note.** El quiosco muestra la misma pantalla, el mismo tiempo y la misma confirmación a todos; el texto bajo la cámara explica a todos que la foto solo se toma con el aviso aceptado.
2. **Las marcas sin foto se deciden una a una y no se rechazan por eso.** El panel las rotula «Sin foto por aviso de privacidad sin aceptar: identidad no verificada», las excluye del lote y pide una nota que diga cómo se confirmó la identidad.

### AD1.8 Necesidades de datos para el arquitecto (Adenda)

- **Quiosco:** el booleano `consent` del padrón (ya existe) y la duración mínima común de «Guardando…» (constante de interfaz).
- **A1/A2:** la bandera `OFFLINE_SELFIE_OMITTED`, el motivo de omisión y la coherencia de la omisión (`true`, `false` o `null`), y que el listado sepa que la marca es `manualOnly` para deshabilitar la casilla.
- **ApproveBox:** catálogo de motivos rápidos con los tres nuevos, activos solo con esta bandera.

### AD1.9 Trazabilidad (Adenda)

| Comando `search.py` (ui-ux-pro-max) | Resultado elegido |
|---|---|
| `"privacy sensitive information disclosure" --domain ux -n 2` | Color Only → bandera, casilla y bloque con texto e icono. **Fallback sin coincidencia** para no revelar el consentimiento; se aplica el principio del ADR A2.2 (pantalla idéntica para todos) |
| `"required note form" --domain ux -n 2` | Required Indicators y Submit Feedback → asterisco y «(obligatoria)» en la nota; «Aprobando…» y anuncio de éxito |
| `"missing image placeholder" --domain ux -n 2` | Placeholder Content / Image Optimization → **fallback sin coincidencia** para la ausencia de foto; se usa el bloque con texto «Sin foto», no una silueta, porque una silueta se confundiría con una foto real |

Memoria consultada por sistema de archivos (ADR 040 con su Adenda 1, la spec HU-8, `flag-catalog.ts`, `punch-labels.ts`, `review.ts`, `review-errors.ts`); el MCP de grafo no estaba disponible en esta sesión.

### AD1.10 Preguntas abiertas (Adenda)

**Para el dueño (con recomendación)**
- **P-UX-15. Cámara no disponible sin conexión.** Hoy bloquea **Marcar** para todos (K3.0). Quien no aceptó el aviso podría marcar sin cámara, pero habilitarlo solo para esas personas obligaría a buscar el código antes de pulsar Marcar y revelaría su situación. **Recomendación:** mantener el bloqueo para todos.
- **P-UX-16. Saludo «Código {código}» de K2.** Sin padrón ya no se guarda nada, así que ese saludo no puede aparecer sin conexión. **Recomendación:** retirarlo de K2 offline.

**Para el arquitecto**
- **P-UX-17.** Confirmar que la duración mínima común de «Guardando…» (AD1.1.1, regla 3) cabe en el presupuesto de ≤ 3,5 s y que `frontend-dev` la mide en las tablets del piloto.

---

Diseño UX listo para el arquitecto

## Adenda 2 (2026-12-11): textos de equipo mínimo

> **Origen:** [[GeboArt.Dev/Proyectos/CheckIn/ADR/ADR 040 - Marcaje Sin Conexion en el Quiosco|ADR 040]], sección «Adenda 2 (2026-12-11)», punto B6, aprobada por el dueño el 2026-12-11. Proyecto: [[GeboArt.Dev/Proyectos/CheckIn/CheckIn]]. Textos revisados en `src/lib/kiosk-offline/station-texts.ts` (B6 del quiosco, en «usted»), `src/lib/kiosk-offline/panel/connectivity-view.ts` y `src/app/admin/dispositivos/device-capability-note.tsx` (D1), rama `development` sin confirmar. Design system: [[GeboArt.Dev/Proyectos/CheckIn/MASTER|MASTER.md]], sin tokens nuevos.

### AD2.1 Criterios aplicados

1. **El marcaje con internet nunca parece bloqueado.** Todo texto de «no compatible» dice qué sigue funcionando antes o junto a lo que no funciona.
2. **Causa y luego acción.** La etiqueta «Motivo:» precede hoy a instrucciones («Motivo: Abra CheckIn en Safari…»), lo que no se lee bien. Cada motivo pasa a decir primero qué ocurre y después qué hacer.
3. **El aviso de «no probado» no alarma.** Como ningún equipo es nivel A, todo equipo compatible lo verá una vez por vinculación. Empieza con la buena noticia («puede marcar sin conexión»), dice que no hace falta hacer nada y solo pide avisar si nota lentitud. Se retira «lista de equipos probados» porque da a entender que existe una lista de la que el equipo queda fuera.
4. **Sin jerga.** Se evitan «compatible con el marcaje sin conexión», «certificar», «garantiza conservar» y «demasiado antiguo», que suenan a fallo grave o a certificación legal.
5. **Estilo del proyecto:** «usted», comillas latinas «», punto final en títulos como en K3.

### AD2.2 Tabla de textos finales

**Quiosco: aviso tras vincular y K0 (personas no técnicas, «usted»)**

| Clave | Texto actual | Texto final | Motivo |
|---|---|---|---|
| `UNSUPPORTED_TITLE` | «Este equipo no puede marcar sin conexión» | «Este equipo no puede marcar sin conexión.» | Punto final, como los títulos de K3. |
| `UNSUPPORTED_BODY` | «Puede usarlo para marcar con internet, como siempre. Si se va la conexión, este equipo no guardará marcas.» | «Puede seguir usándolo para marcar con internet, como siempre. Si se va la conexión, no guardará marcas hasta que vuelva la red.» | «Seguir» refuerza que nada cambia con internet; «hasta que vuelva la red» muestra que es temporal y coincide con K3.7. |
| `UNSUPPORTED_REASON_LABEL` | «Motivo:» | Sin cambios: «Motivo:» | Vale porque los motivos pasan a empezar por la causa (criterio 2). |
| `UNSUPPORTED_FOOTER` | «Pida a su administrador la lista de equipos compatibles.» | «Si necesita marcar sin conexión, pida a su administrador la lista de equipos compatibles.» | Deja claro que cambiar de equipo es opcional y que no hace falta para marcar con internet. |
| `DEVICE_NOTICE_BUTTON` | «Entendido» | Sin cambios: «Entendido» | Claro y breve. |
| `UNCERTIFIED_NOTICE` | «Este equipo puede marcar sin conexión, pero aún no está en la lista de equipos probados.» | «Este equipo puede marcar sin conexión.» | Primera línea y nombre accesible del diálogo: solo la buena noticia. El «pero» y la «lista» de la que queda fuera generaban alarma. |
| `UNCERTIFIED_NOTE` (nueva, segundo párrafo del aviso nivel B) | — | «Todavía no hemos probado este modelo de equipo. No tiene que hacer nada: si nota que las marcas sin conexión tardan en guardarse, avise a su administrador.» | Informa sin alarmar, dice que no hace falta hacer nada y da una sola acción condicional. Al certificar una clase de equipo, solo desaparece este párrafo. |
| `NO_WAKE_LOCK_TEXT` (aviso y motivo) | «Configure el bloqueo automático de la pantalla en "Nunca".» | «Para que la pantalla no se apague sola, en los ajustes del equipo ponga el bloqueo automático de la pantalla en «Nunca».» | Explica para qué sirve y dónde se cambia; comillas latinas. |
| `LOW_MEMORY_TEXT` (aviso y motivo) | «Este equipo tiene poca memoria; las marcas sin conexión pueden tardar más.» | «Este equipo tiene poca memoria: sin conexión, cada marca puede tardar unos segundos más en guardarse.» | «Tardar más» era ambiguo (guardarse o enviarse) y sonaba indefinido; se acota la consecuencia. |
| `DEVICE_REASON_TEXT` de `NO_STORAGE_API`, `NO_WASM_SIMD`, `NO_WEBCRYPTO_P256`, `NO_INDEXEDDB`, `NO_SERVICE_WORKER` (constante `OUTDATED`) | «El sistema o el navegador de este equipo es demasiado antiguo. Actualícelo a iPadOS 17 o Android 10, o a una versión posterior.» | «El sistema o el navegador de este equipo está desactualizado. Actualícelo: en iPad, a iPadOS 17 o posterior; en Android, a Android 10 o posterior con Chrome al día; en computadora, deje Chrome o Edge al día.» | «Demasiado antiguo» suena a equipo inservible. Se añade la computadora (nivel B de la ficha B2, prueba del dueño con portátiles) y Chrome al día en Android (piso de B1). |
| `DEVICE_REASON_TEXT.INSECURE_CONTEXT` (hoy comparte `OUTDATED`) | Igual que la fila anterior | «CheckIn no se abrió por una conexión segura. Ábralo desde su icono en la pantalla de inicio; si sigue igual, avise a su administrador.» | No es un problema de antigüedad: pedir que actualice el equipo lo confunde. Exige separar este código de la constante compartida. |
| `DEVICE_REASON_TEXT.UNSUPPORTED_BROWSER` | «Abra CheckIn en Safari (iPad) o en Chrome (Android) y añádalo a la pantalla de inicio.» | «CheckIn está abierto en un navegador que no sirve para marcar sin conexión. Ábralo en Safari (iPad), en Chrome (Android) o en Chrome o Edge (computadora) y añádalo a la pantalla de inicio.» | Empieza por la causa (criterio 2) y cubre la computadora. Cubre también las apps integradas (WhatsApp, Instagram…) sin nombrarlas. |
| `DEVICE_REASON_TEXT.NOT_INSTALLED` | «Abra CheckIn desde su icono en la pantalla de inicio, no desde el navegador.» | «CheckIn está abierto como página web. Añádalo a la pantalla de inicio (en iPad, con el botón Compartir) y ábralo desde su icono.» | El texto actual daba por hecho que el icono ya existe. Se evita citar el nombre exacto del menú de iPadOS, que cambia según la región. |
| `DEVICE_REASON_TEXT.NO_CAMERA` | «Este equipo no tiene una cámara frontal disponible.» | «Este equipo no tiene una cámara frontal que CheckIn pueda usar. Compruebe que CheckIn tenga permiso para usar la cámara o use otro equipo.» | La comprobación también falla por permiso o por resolución menor de 640×480; ahora hay una acción. |
| `DEVICE_REASON_TEXT.LOW_QUOTA` | «Este equipo tiene poco espacio libre. Libere al menos 2 GB y vuelva a abrir CheckIn.» | «Este equipo tiene poco espacio libre. Borre fotos, videos o apps que no use hasta dejar al menos 2 GB libres y vuelva a abrir CheckIn.» | «Libere» es abstracto; se dice cómo. |
| `DEVICE_REASON_TEXT.NOT_PERSISTED` | «Este equipo no garantiza conservar las marcas guardadas. Abra CheckIn desde la pantalla de inicio y vuelva a intentarlo.» | «Este equipo no deja a CheckIn guardar marcas de forma permanente. Cierre CheckIn y ábralo desde su icono en la pantalla de inicio, no en una ventana privada.» | «No garantiza conservar las marcas guardadas» hace pensar que se perdieron marcas, cuando aún no hay ninguna. Se nombra la causa frecuente (ventana privada). |
| `UNSUPPORTED_DETAIL` (línea de detalle de K0, estado 5) | «Este equipo no es compatible con el marcaje sin conexión.» | «Este equipo no puede guardar marcas sin internet.» | Lo leen los colaboradores: habla del efecto y no del término técnico. |
| Banda de K0, estado 5, cuando la causa es `UNSUPPORTED` (**recomendación**: cambia un texto aprobado de K0) | «Sin conexión · No se pueden guardar más marcas · Avise al supervisor» | «Sin conexión · Este equipo no guarda marcas sin internet · Avise al supervisor» | «Más marcas» es falso en un equipo que nunca pudo guardar ninguna. Si se adopta, `UNSUPPORTED_DETAIL` deja de mostrarse porque repetiría la banda. Ver P-UX-18. |
| Panel de la estación para un equipo `UNSUPPORTED` (**nuevo**, hallazgo H-1) | Hoy aparece el de `NOT_READY`: «Marcaje sin conexión no disponible.» / «Este equipo no tiene la lista de colaboradores de la sucursal. Avise a su supervisor…» | Título: «Marcaje sin conexión no disponible.» Cuerpo: «Este equipo no puede guardar marcas sin internet. Inténtelo cuando vuelva la red o avise a su supervisor para registrar su marca.» | El texto actual da una causa falsa (la lista de colaboradores). El nuevo coincide con K3.7. |

**Panel D1 (administrador)**

| Clave | Texto actual | Texto final | Motivo |
|---|---|---|---|
| `capabilityView`, nivel `UNSUPPORTED` | «No compatible con el marcaje sin conexión: {motivos}» (sin códigos: «…: equipo no soportado») | «No puede marcar sin conexión (con internet marca con normalidad). Motivo: {motivos}» («Motivos:» si hay más de uno; sin códigos, sin la parte «Motivo:») | En negrita y con «No compatible» al principio, se podía leer como un quiosco inservible. El paréntesis descarta que el marcaje con internet esté bloqueado. «Equipo no soportado» no aportaba nada. |
| `capabilityView`, nivel `OK` o `WARN` («Compatible sin certificar») | «Compatible sin certificar» o «Compatible sin certificar: {motivos}» | «Puede marcar sin conexión · modelo aún no probado» o «Puede marcar sin conexión · modelo aún no probado. Revise: {avisos}» | «Certificar» suena a certificación legal o de seguridad y saldrá en todos los quioscos. «Aún no probado» es lo que significa el nivel B. «Revise:» separa los avisos que piden una acción. Se mantiene el estilo `text-muted` sin negrita: es información, no alerta. |
| `CAPABILITY_REASON_TEXT` de `NO_STORAGE_API`, `NO_WASM_SIMD`, `NO_WEBCRYPTO_P256`, `NO_INDEXEDDB`, `NO_SERVICE_WORKER` | «el sistema o el navegador es demasiado antiguo» | «el sistema o el navegador está desactualizado» | El mismo criterio que en el quiosco. |
| `CAPABILITY_REASON_TEXT.INSECURE_CONTEXT` | «el sistema o el navegador es demasiado antiguo» | «CheckIn no se abrió por una conexión segura» | Es la causa real. |
| `CAPABILITY_REASON_TEXT.NO_CAMERA` | «no tiene una cámara frontal disponible» | «no tiene una cámara frontal que CheckIn pueda usar» | Cubre permiso y resolución. |
| `CAPABILITY_REASON_TEXT.NOT_INSTALLED` | «CheckIn no está abierto desde la pantalla de inicio» | «CheckIn está abierto como página web, no desde la pantalla de inicio» | Dice qué hay que corregir. |
| `CAPABILITY_REASON_TEXT.UNSUPPORTED_BROWSER` | «el navegador no es compatible» | «se abrió en un navegador no compatible (use Safari en iPad o Chrome)» | El administrador necesita la acción, no solo el diagnóstico. |
| `CAPABILITY_REASON_TEXT.LOW_QUOTA` | «tiene poco espacio libre» | «tiene poco espacio libre (menos de 2 GB)» | Da el umbral que el quiosco pide liberar. |
| `CAPABILITY_REASON_TEXT.NOT_PERSISTED` | «no garantiza conservar las marcas guardadas» | «no deja a CheckIn guardar marcas de forma permanente» | El mismo criterio que en el quiosco. |
| `CAPABILITY_REASON_TEXT.NO_WAKE_LOCK` | «no puede evitar el bloqueo de pantalla» | «la pantalla puede bloquearse sola (ponga el bloqueo automático en «Nunca»)» | Lenguaje llano y acción. |
| `CAPABILITY_REASON_TEXT.LOW_MEMORY` | «tiene poca memoria» | Sin cambios: «tiene poca memoria» | Claro. |

**Comprobación del aviso «no probado».** Con los textos finales, un equipo compatible ve una vez por vinculación: «Este equipo puede marcar sin conexión.» / «Todavía no hemos probado este modelo de equipo. No tiene que hacer nada: si nota que las marcas sin conexión tardan en guardarse, avise a su administrador.» / [Entendido]. No usa palabras de riesgo («pero», «lista», «certificar», «no garantiza»), no pide decidir nada y su tono visual es informativo (AD2.3).

**Comprobación del marcaje con internet.** Ningún texto final dice ni insinúa que no se pueda marcar con internet: el quiosco lo afirma en `UNSUPPORTED_BODY` y D1 en el paréntesis. Los textos de K0 y del panel de la estación solo aparecen sin red.

### AD2.3 Ajustes visuales y de accesibilidad (para `frontend-dev`, sin tokens nuevos)

- **Tono del aviso de nivel B.** Hoy usa borde y círculo `warning` con el icono `Info`. Propuesta: tono `info` (borde `border-info`, círculo `bg-info-bg text-info`) cuando el nivel es `OK`, y `warning` solo cuando hay avisos `WARN` que piden actuar (`NO_WAKE_LOCK`, `LOW_MEMORY`). El ámbar en todos los equipos contradice el criterio 3.
- **Diálogo** (`DeviceCheckNotice`): añadir `aria-describedby` con los párrafos y los motivos, para que el lector de pantalla lea el contenido al abrirse y no solo el título. Escape debe cerrar el diálogo igual que «Entendido» (checklist §8: «Escape cierra diálogos»). Con un solo control enfocable, el foco ya queda dentro.
- **Varios motivos:** una línea «Motivo:» por motivo distinto (comportamiento actual de `deviceReasonLines`); como mucho 3 líneas visibles. Si hubiera más, se ven todas con desplazamiento dentro del diálogo, sin cortar texto.

### AD2.4 Checklist WCAG 2.1 AA (Adenda 2)

- [x] **Contraste ≥ 4.5:1:** quiosco con `text-fg` y `text-muted` sobre `bg-surface` (pares verificados en `contrast.test.ts`); D1 con `text-fg` (`UNSUPPORTED`) y `text-muted` (nivel B) en `text-sm`. Los bordes `error`, `warning` e `info` del diálogo superan 3:1 con los pares ya existentes.
- [x] **Información no solo por color:** el diálogo lleva título o primera línea con texto e icono (`Ban` / `Info`); en D1, icono `AlertTriangle` o `Info` más texto completo.
- [x] **Objetivos ≥ 44 × 44 px:** «Entendido» con `min-h-11` (44 px) y relleno horizontal de sobra. No hay controles nuevos.
- [x] **Foco visible:** «Entendido» con `focus-visible:outline-2 outline-ring`; recibe el foco al abrirse.
- [ ] **Teclado:** falta Escape para cerrar (AD2.3). Tab y Enter ya funcionan.
- [ ] **Lectores de pantalla:** falta `aria-describedby` (AD2.3). Nombre accesible correcto: título (`UNSUPPORTED`) o primera línea (nivel B).
- [x] **Texto mínimo:** quiosco `text-lg` (cuerpo) y `text-base` (pie); D1 `text-sm` (14 px).
- [x] **Idioma y lectura:** frases de 1 o 2 oraciones, sin siglas salvo nombres de sistemas (iPadOS, Android) y navegadores.

### AD2.5 Responsive

El diálogo (`max-w-lg`) y los textos finales envuelven sin desbordarse a 360 px y con zoom al 200 %. El texto más largo (`OUTDATED`, unos 200 caracteres) ocupa 4 o 5 líneas en `text-lg` en una tableta de 8″. En D1, la nota de compatibilidad ocupa su propia línea en la tabla y en las tarjetas de menos de 640 px, sin ocultar datos.

### AD2.6 Decisiones visuales para README (Adenda 2)

1. **Un equipo que no puede marcar sin conexión lo dice sin asustar.** El quiosco explica la causa y qué hacer, y recuerda que con internet se marca como siempre.
2. **Los equipos compatibles aún no probados reciben un aviso tranquilo y único.** Empieza con «puede marcar sin conexión» y solo pide avisar si nota lentitud; en el panel se muestra como «modelo aún no probado».

### AD2.7 Necesidades de datos para el arquitecto (Adenda 2)

- El panel de la estación necesita saber que la causa del bloqueo es «equipo no compatible», distinta de `NOT_READY` (H-1).
- La banda de K0 necesita la misma causa si se adopta P-UX-18.
- `INSECURE_CONTEXT` necesita su propio texto: hay que separarlo de la constante compartida `OUTDATED`.
- El aviso de nivel B necesita el nivel (`OK` o `WARN`) para elegir el tono (ya disponible en `DeviceAssessment`).

### AD2.8 Hallazgos

- **H-1 (Importante).** En un equipo `UNSUPPORTED`, `bootstrapOffline` no crea identidad y `blockReason()` devuelve `NOT_READY`. Sin red, la estación muestra «Este equipo no tiene la lista de colaboradores de la sucursal», que es una causa falsa. Evidencia: `src/app/kiosk/kiosk-offline-host.tsx:186-189`, `src/lib/kiosk-offline/punch-service.ts:110` y `src/lib/kiosk-offline/station-texts.ts:47-52`. Corrección propuesta: el panel nuevo de AD2.2.

### AD2.9 Trazabilidad (Adenda 2)

| Comando `search.py` (ui-ux-pro-max) | Resultado elegido |
|---|---|
| `"error message plain language" --domain ux -n 2` | Error Messages / Error Placement → motivos específicos con causa y acción; anuncio por el diálogo (`aria-describedby`) |
| `"warning dialog tone" --domain ux -n 2` | Sin resultados; reintento `"dialogs alert severity" --domain ux -n 2` → solo Confirmation Dialogs (no aplica). **Fallback sin coincidencia** para el tono del aviso: se usa la semántica de `MASTER.md` §1 (`info` = sin conexión e informativo; `warning` = requiere acción) |
| `"modal dialog keyboard escape" --domain ux -n 2` | Focus States / Keyboard Navigation → foco visible en «Entendido», Escape y orden de Tab |
| `"status color only" --domain ux -n 2` | Color Only → icono y texto en el diálogo y en D1 |

Memoria consultada por sistema de archivos: ADR 040 (Adenda 2, B0-B11), esta nota UX (K0, K3, D1, §7, §8) y el código citado. El MCP de grafo no estaba disponible en esta sesión.

### AD2.10 Preguntas abiertas (Adenda 2)

- **P-UX-18 (dueño).** ¿Se cambia la banda aprobada de K0 (estado 5) cuando la causa es un equipo no compatible? **Recomendación:** sí, porque «No se pueden guardar más marcas» es falso en ese caso.
- **P-UX-19 (dueño).** Sustituir la etiqueta «Compatible sin certificar» de B2/B6 por «Puede marcar sin conexión · modelo aún no probado» en D1. **Recomendación:** sí. «Nivel B» sigue siendo el término interno en la documentación.

Diseño UX listo para el arquitecto

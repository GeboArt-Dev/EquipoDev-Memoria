---
tipo: ux
proyecto: CheckIn
backlog: "#25c"
estado: propuesto (pendiente del architect)
fecha: 2026-12-09
autor: ux-designer
tags: [CheckIn, ux]
---
# UX - Solicitudes de permiso del colaborador y avisos de emergencia

Proyecto: [[GeboArt.Dev/Proyectos/CheckIn/CheckIn]] · Spec: [[GeboArt.Dev/Proyectos/CheckIn/Specs/Spec - solicitudes-permiso-colaborador|Spec #25c (aprobada 2026-12-09)]] · Base legal: [[GeboArt.Dev/Proyectos/CheckIn/Aprendizaje/Aprendizaje - permisos-y-licencias-codigo-trabajo|Aprendizaje - Permisos y licencias CT]] · Design system: [[GeboArt.Dev/Proyectos/CheckIn/MASTER|MASTER.md]] · Coherencia con: [[GeboArt.Dev/Proyectos/CheckIn/UX/aprobacion-marcajes|aprobacion-marcajes]], [[GeboArt.Dev/Proyectos/CheckIn/UX/configuracion|configuracion]], [[GeboArt.Dev/Proyectos/CheckIn/UX/UX - etapa-3a-novedades-contratos-sucursales|UX Etapa 3A]]

> **Regla de precedencia.** La sección «Decisión del dueño 2026-12-09: rediseño de la emergencia» de la spec prevalece sobre HU-4, CA-7.5 y P-14. En este diseño la emergencia es un **aviso con efecto inmediato**, no una solicitud que espera aprobación: se registra, surte efecto al instante y Gestión Humana la **revisa** después.
>
> Este documento no define endpoints, modelo de datos ni rutas definitivas: las rutas que aparecen son propuestas para que el architect las confirme. No introduce tokens ni librerías.

---

## 1. Historias cubiertas

| HU | Prioridad | Pantallas |
|---|---|---|
| HU-1 Solicitud programada por horas o días | Must | C2 (asistente de 3 pasos) |
| HU-2 Tipo: licencia legal o permiso ordinario | Must / Should | C2 paso 1 |
| HU-3 Anticipación configurable | Must | A5 (Configuración), C2 paso 3 (avisos de plazo) |
| HU-4 + Decisión del dueño: aviso de emergencia | Must | C1 (acceso), C3 (flujo corto), A4 (registro por tercero) |
| HU-5 Justificante adjunto | Must | C2 paso 3, C5 (añadir después) |
| HU-6 Registro en nombre de un colaborador | Should (Must para emergencias por la decisión del dueño) | A4 |
| HU-7 Aprobar o rechazar con nota; revisión de emergencias | Must | A1 (bandeja), A2 (detalle), A3 (formularios de decisión) |
| HU-8 Cancelar o terminar antes | Must | C4, C5 |
| HU-9 Mis solicitudes | Must | C4 |
| HU-10/11/13 Efectos (etiquetas visibles) | Must | §5.4 (etiquetas en Asistencia, alertas y expediente) |
| HU-14 Notificaciones | Must | §5.5 (textos) |
| HU-16 Privacidad de justificantes de salud | Must | C2 paso 3, C5, A2 (bloque reservado) |
| HU-17 Reporte de permisos | Should | A6 (esbozo) |

---

## 2. Recomendación y justificación de stack visual

- **Stack detectado** (`package.json` y `MASTER.md`): Next.js 16 App Router, React 19, Tailwind CSS v4 con tokens `@theme inline`, `lucide-react` y `recharts`. Es un **proyecto existente con design system**: se respeta `MASTER.md` y `src/components/ui/`. **No se propone FlyonUI, Shadcn ni Mantine**; la guía `Design-System-FlyonUI-CheckIn.md` usa hex sueltos que `MASTER.md` prohíbe, así que manda `MASTER.md`.
- **Componentes reutilizados (sin crear librería nueva):**
  - Portal (`/marcar`): `Card`, `Button` (`md` ≥ 44 px, `lg` ≥ 72 px), `Badge`, `Alert`, `Field`/`Input`/`Select`/`Textarea`, `NoteField` (parametrizado a 10-500), `SegmentedFilter`, `StepIndicator`, `EmptyState`, `Spinner`, `Dialog` nativo (patrón de hoja inferior de `bottom-nav.tsx`), patrón de consentimiento de `biometric-consent-dialog.tsx` y la cola de `offline-queue.ts` como referencia.
  - Panel (`/admin`): `PageHeader`, `Tabs`, `KpiCard`, la estructura de `review-list.tsx` (tabla ≥ 640 px y tarjetas por debajo, casillas, barra fija de lote, `Announcer`, foco a la fila siguiente tras decidir), `SlideDrawer` (`xl`), `Dialog`, `BulkConfirm`, `Pagination`, `skeleton-loaders`, `error-alert`.
  - Configuración: nueva pestaña dentro del `TabNav` de `configuracion-dashboard.tsx`, con el patrón de tarjetas de radio y «Nota del cambio» de la UX 3A (P1).
- **Iconos (solo `lucide-react`):** `CalendarCheck2` (módulo Solicitudes, propuesta), `CalendarPlus` (nueva solicitud), `LifeBuoy` (emergencia), `Scale` (licencia legal), `Clock` (por horas), `CalendarRange` (por días), `Paperclip` (justificante), `ShieldCheck`/`Lock` (dato de salud reservado), `History` (historial), `Hourglass` (sin resolver), `CircleCheck`, `CircleSlash`, `Undo2` (cancelar o revocar), `LogIn` (terminar antes / regreso), `UserRound` (registrada por otra persona), `WifiOff`, `Camera`, `FileUp`.
- **Gráficos:** el flujo es transaccional y legal; los gráficos no aportan a la decisión. Solo el reporte HU-17 (Should) usa `recharts` con una barra apilada por tipo (§4 A6). No se fuerza un gráfico en la bandeja.
- **Emergencia sin rojo:** el aviso de emergencia usa el tono `warning` (ámbar) e icono `LifeBuoy`, no `error`. El rojo en CheckIn significa «ausente / rechazado / error», y asociarlo a quien avisa contradice I-PE-4.

---

## 3. Flujos de usuario y arquitectura de pantalla

### 3.0 Mapa

```mermaid
flowchart LR
  subgraph Portal["/marcar (móvil)"]
    P[Inicio del portal] --> TP[Tarjeta «Permisos»]
    TP -->|Avisar una emergencia| E1[C3 Emergencia: 3 pasos]
    TP -->|Solicitar permiso| S1[C2 Nueva solicitud: 3 pasos]
    TP -->|Mis solicitudes (N)| L[C4 Mis solicitudes]
    L --> D[C5 Detalle]
    D -->|Cancelar / Terminar antes| CX[Hoja de confirmación]
    D -->|Agregar justificante| J[Hoja de adjunto + consentimiento salud]
    D -->|Aceptar sin salario / No aceptar| AC[Hoja de aceptación]
    S1 -->|Modo Exigido fuera de plazo| E1
  end
  subgraph Panel["/admin/solicitudes (escritorio y móvil)"]
    B[A1 Bandeja] --> DT[A2 Detalle en drawer]
    DT --> AP[A3 Aprobar / Revisar]
    DT --> RJ[A3 Rechazar]
    DT --> PH[Pasar a Gestión Humana]
    DT --> RV[Revocar]
    B -->|Registrar emergencia| RE[A4 Registro por tercero]
    B -->|Selección| LT[Lote: aprobar]
  end
  subgraph Config["/admin/configuracion · Permisos y licencias"]
    CF[A5 Anticipación, modo, Reglamento, tipos, máximos]
  end
```

### 3.1 Colaborador: solicitud programada (HU-1, HU-2, HU-3)

1. En el portal pulsa **Solicitar permiso** (tarjeta «Permisos»).
2. **Paso 1 · Tipo.** Elige un tipo de la lista. Si es «Fallecimiento», elige el parentesco. Si es «Alumbramiento», ve el aviso del Art. 54.
3. **Paso 2 · Cuándo.** Elige *Por horas* o *Días completos* (en licencias de días se preselecciona *Días completos* y la fecha final se calcula sola). Ve debajo, en vivo, los turnos que toca.
4. **Paso 3 · Motivo y envío.** Escribe la nota (10-500), marca «Es un tema de salud» si aplica, adjunta (opcional) y revisa el resumen. Pulsa **Enviar solicitud**.
5. Pantalla de resultado: «Solicitud enviada» con número, fecha y hora; botones **Ver mis solicitudes** y **Volver al inicio**.

Caminos de error:
- Nota corta o vacía: error junto al campo «Explica el motivo del permiso (mínimo 10 caracteres)», foco al campo.
- Rango inválido (fin antes del inicio, > 24 h, > máximo de días): error junto al campo correspondiente en el paso 2; no se avanza.
- Sin turno en todo el tramo (permiso ordinario): aviso en el paso 2 «No tienes turno en ese horario» y botón **Siguiente** deshabilitado con el motivo visible. Licencia legal: se permite avanzar (§7 spec).
- Solape con otra solicitud propia: «Ya tienes una solicitud para ese horario (nº N)» con enlace **Ver solicitud N**.
- Solape con vacaciones: «Ese día estás de vacaciones».
- Modo **Informativo** fuera de plazo: aviso `warning` en el paso 3 «Fuera del plazo del Reglamento Interior (N h). Puedes enviarla; quien la revise lo verá». Se envía.
- Modo **Exigido** fuera de plazo (solo permiso ordinario programado): `Alert` en el paso 2 «Tu empresa pide N horas de anticipación (Reglamento Interior, art. X). Si se trata de un imprevisto, avísalo como emergencia» con botón **Avisar una emergencia**, que abre C3 con fecha y tramo ya cargados.
- Error de red al enviar: `Alert` error «No pudimos enviar tu solicitud. Revisa tu conexión e inténtalo de nuevo»; el formulario conserva todo lo escrito.
- Más días que los legales (CA-2.2): el resumen del paso 3 muestra dos bloques: «Licencia legal: 3 días (con salario)» y «Permiso ordinario por el excedente: 2 días».

### 3.2 Colaborador: aviso de emergencia (Decisión del dueño, máximo 3 pasos)

Diseñado para una persona bajo estrés: una decisión por pantalla, valores por defecto correctos, botones grandes y sin jerga legal en primer plano.

1. **Paso 1 · ¿Qué pasa?** Tres tarjetas grandes (radio, `lg` ≥ 72 px):
   - «Hoy no voy a poder ir» (preselecciona hoy, hecho = ahora, tramo = turno de hoy completo).
   - «Tengo que salir ahora» (solo si está dentro del turno: hecho = ahora, tramo = desde ahora hasta el fin del turno).
   - «Ya pasó: no pude ir otro día» (pide la fecha; hecho = esa fecha).
   La elección avanza sola al paso 2.
2. **Paso 2 · ¿Cuánto tiempo?** Muestra el tramo propuesto como frase legible («Hoy, turno de 8:00 a. m. a 5:00 p. m.») con dos opciones: **Así está bien** (primario) o **Cambiar** (despliega *Por horas / Días completos*, fechas y horas, y la hora del hecho, que por defecto es «ahora»).
3. **Paso 3 · Cuéntanos brevemente.** Nota obligatoria 10-500 con 4 atajos opcionales que escriben una frase editable (ver P-UX-2): «Me siento mal», «Un familiar necesita atención», «Accidente o percance», «Problema de transporte». Casilla «Es un tema de salud (solo lo verá Gestión Humana)». Enlace secundario «Adjuntar justificante (puedes hacerlo después)». Si el hecho fue hace más de 24 h, aparece el campo obligatorio «¿Qué te impidió avisar antes?» (10-500). Botón **Enviar aviso**.
4. **Resultado inmediato** (no es un paso): «Aviso enviado. Tu supervisor ya lo ve como "Emergencia avisada". Gestión Humana lo revisará después; no tienes que hacer nada más ahora». Muestra la etiqueta de plazo y el botón **Agregar justificante** (opcional) y **Volver al inicio**.

Caminos de error:
- Sin conexión: el aviso se guarda en el teléfono y se envía solo al volver la red (ver §6 y P-UX-4). Mensaje: «Sin conexión. Guardamos tu aviso en este teléfono y lo enviaremos en cuanto vuelva la señal. No cierres sesión».
- Hecho a más de 30 días (P-12): «Para un hecho de hace más de 30 días, pide a Gestión Humana que lo registre». No se envía; ofrece **Volver**.
- Solape con un permiso aprobado en el mismo tramo: aviso informativo «Ya tienes un permiso aprobado en ese horario»; se puede enviar si cubre otra parte.
- Nunca aparece un mensaje de bloqueo por anticipación ni por llegar tarde (I-PE-3).

### 3.3 Colaborador: mis solicitudes, cancelar, terminar antes, adjuntar, aceptar sin salario (HU-5, HU-8, HU-9, CA-7.3)

1. **Mis solicitudes** → lista de tarjetas → toca una → **Detalle**.
2. Desde el detalle, según estado: **Cancelar solicitud**, **Terminar antes**, **Agregar justificante**, **Aceptar sin salario / No aceptar**.
3. Cada acción abre una hoja inferior (`<dialog>`) con confirmación y resultado en `role="status"`.

Caminos de error: nómina cerrada (acciones ocultas y texto «Este periodo de nómina ya cerró. Si necesitas un cambio, habla con Gestión Humana»), archivo inválido o grande, conflicto (otra persona la resolvió mientras tanto: «Esta solicitud cambió mientras la veías. Te mostramos su estado actual»).

### 3.4 Supervisor, Gestión Humana y ADMIN: bandeja y decisión (HU-7)

1. Entra a **Solicitudes** (sidebar, con contador). La pestaña por defecto es **Por resolver**; arriba, una banda fija **Emergencias sin revisar** si hay alguna.
2. Filtra o busca; abre una fila → **drawer de detalle** (A2).
3. **Aprobar** (permiso ordinario o licencia) o **Revisar** (emergencia): formulario A3 con «Con salario / Sin salario», nota y aprobación parcial.
4. **Rechazar**: motivo de lista cerrada según el tipo + nota 10-500.
5. Tras decidir: anuncio en `role="status"`, la fila sale de la lista y el foco pasa a la fila siguiente (igual que `review-list.tsx`).

Caminos de error: solicitud propia (acciones deshabilitadas con «No puedes resolver tu propia solicitud»), registrada por mí (ídem con «La registraste tú; la resuelve otra persona», salvo P-13), licencia legal para supervisor (solo **Aprobar** o **Pasar a Gestión Humana**), nómina cerrada (solo HR/ADMIN, nota obligatoria y aviso de ajuste manual), conflicto concurrente (`Alert` error + **Entendido**, patrón existente).

### 3.5 Registro de emergencia por un tercero (HU-6 + Decisión del dueño)

1. Botón **Registrar emergencia** en el `PageHeader` de la bandeja, y acción **Registrar emergencia** en el menú de la fila del colaborador (Colaboradores y ficha).
2. Hoja/drawer con 3 bloques: **Colaborador** (combobox con búsqueda, limitado al alcance del rol) → **Aviso** («¿Cómo avisó?»: Teléfono, Mensaje, En persona, Otra persona; si es otra persona, «Nombre y relación»; «Hora del aviso», por defecto ahora; «Hora del hecho») → **Tramo y nota** (igual que C3 paso 2 y 3, más «¿Por qué lo registras tú?» si el canal no lo explica; ver P-UX-6).
3. **Registrar aviso** → resultado «Aviso registrado para [nombre]. Su supervisor ya lo ve como "Emergencia avisada". Lo revisará otra persona de Gestión Humana».

Caminos de error: colaborador fuera de alcance (no aparece en el buscador), hecho > 30 días para un supervisor (solo HR/ADMIN, P-12), colaborador dado de baja con fecha anterior al tramo.

---

## 4. Pantallas y componentes

### C1. Tarjeta «Permisos» en el inicio del portal (`/marcar`)

Ubicación: en `PortalShell`, justo **debajo de `LivePunchCard`** y antes de las burbujas semanales, para que el botón de emergencia se vea sin desplazar en un móvil de 360 × 640.

```
┌ Permisos ───────────────────────────────────────┐
│ ┌─────────────────────────────────────────────┐ │
│ │ [LifeBuoy]  Avisar una emergencia           │ │  ← Button lg (≥72 px), secundario,
│ │             Si hoy no puedes ir o debes salir│ │     icono en recuadro bg-warning-soft
│ └─────────────────────────────────────────────┘ │
│ ┌──────────────────────┐ ┌────────────────────┐ │
│ │ [CalendarPlus]       │ │ [ListChecks]       │ │  ← Button md (≥44 px)
│ │ Solicitar permiso    │ │ Mis solicitudes (2)│ │
│ └──────────────────────┘ └────────────────────┘ │
│ (si hay) [Badge warning] 1 solicitud espera tu  │
│          respuesta  → Ver                       │
└─────────────────────────────────────────────────┘
```

- `Card` con tokens (`bg-surface`, `border-border`, `shadow-card`), igual que `MyShiftCard`.
- La línea de «espera tu respuesta» solo aparece con una solicitud «Pendiente de tu aceptación».
- En «Ver mis turnos» (`MyShiftList`) cada día cubierto muestra `Badge` «Permiso aprobado» (`success`), «Permiso pendiente» (`warning`) o «Emergencia avisada» (`warning`) (CA-9.3).

### C2. Nueva solicitud (asistente de 3 pasos)

Contenedor: página completa en móvil (`max-w-md`, `space-y-5`), `StepIndicator` con «Tipo · Cuándo · Motivo». Botonera fija al pie con **Atrás** (secundario) y **Siguiente / Enviar solicitud** (primario), respetando `env(safe-area-inset-bottom)`. Enlace «Cancelar» arriba a la izquierda con confirmación si hay datos.

**Paso 1 · Tipo** (`radiogroup` de tarjetas, ≥ 56 px cada una):

```
LICENCIAS QUE DA LA LEY
( ) Matrimonio                   5 días laborables   [Con salario]
( ) Fallecimiento de un familiar 3 días laborables   [Con salario]
( ) Nacimiento de tu hijo/a      2 días laborables   [Con salario]
( ) Atención pediátrica          ½ día al mes        [Con salario]   (Should)
( ) Lactancia                    3 pausas de 20 min  [Con salario]   (Should)
( ) Maternidad                   12 semanas mínimo                   (Should)
( ) Licencia durante el preaviso 2 medias jornadas   [Con salario]   (Should, solo con desahucio vigente)
PERMISOS DE LA EMPRESA
( ) Permiso personal             Lo que necesites
( ) [Tipos propios de la empresa]
```

- `Badge` `success` con icono `Scale`: «Con salario (licencia legal)». Debajo de cada licencia, en `text-sm text-muted`, la base: «Art. 54 del Código de Trabajo».
- Fallecimiento → `Select` «¿De quién?»: Abuelo o abuela, Padre, Madre, Hijo o hija, Esposa, esposo o pareja. Texto de ayuda: «Para hermanos, tíos o suegros usa "Permiso personal"».
- Nacimiento → `Alert` `info`: «La ley pide que tu pareja esté registrada en la empresa (Art. 54). Gestión Humana lo verifica».
- Maternidad: sin etiqueta de salario hasta resolver P-6; texto «Gestión Humana te confirmará cómo se paga».
- Permiso personal: radio «¿Lo pides con salario o sin salario?» con «Con salario» preseleccionado (ver P-UX-1) y ayuda «La empresa decide; si lo aprueban sin salario, te pediremos tu acuerdo».

**Paso 2 · Cuándo**

- `SegmentedFilter` «Por horas / Días completos» (oculto en licencias de días, que van a días).
- Por horas: «Fecha» (`input type="date"`), «Desde» y «Hasta» (`input type="time"`), atajo **Desde ahora** si está en turno (CA-1.7). Ayuda «Hasta 24 horas».
- Días completos: «Primer día» y «Último día». En licencias, el último día se calcula en días laborables según su turno y se muestra «Calculado: 3 días laborables. Puedes cambiarlo».
- **Vista previa en vivo** (región `aria-live="polite"`, se actualiza al soltar el campo):

```
┌ Turnos que cubre ────────────────────────────┐
│ Lun 15/12  8:00 a. m. – 5:00 p. m.   9 h     │
│ Mar 16/12  8:00 a. m. – 5:00 p. m.   9 h     │
│ Mié 17/12  Libre · no cuenta                 │
│ Total: 2 turnos · 18 h                       │
└──────────────────────────────────────────────┘
```

  Turno nocturno: la fila muestra la fecha de inicio del turno «Lun 15/12 10:00 p. m. – Mar 6:00 a. m.». Feriado sin turno: «Feriado · no cuenta».

**Paso 3 · Motivo y envío**

- `NoteField` con etiqueta «Motivo del permiso *», ayuda «Entre 10 y 500 caracteres. Lo verá quien apruebe tu solicitud» y contador `0/500`.
- Casilla «Es un tema de salud». Ayuda: «Tu motivo y tus documentos solo los verá Gestión Humana. Tu supervisor verá "Motivo reservado"».
- **Justificante (opcional)**: dos botones `md` «Tomar foto» (`Camera`, `capture`) y «Elegir archivo» (`FileUp`); ayuda «JPG, PNG o PDF, hasta 5 MB. Máximo 3». Si el tipo lo exige: `Badge` `warning` «Justificante requerido: puedes enviarlo después».
- Lista de adjuntos con nombre, tamaño, barra de progreso y botón «Quitar» (`aria-label="Quitar [nombre]"`).
- **Resumen** (tarjeta `bg-surface-muted`): tipo, tramo, turnos y horas, salario pedido, etiquetas que llevará («Fuera del plazo del Reglamento Interior (48 h)»).
- Botón **Enviar solicitud** (`loading` con «Enviando…»).

**Consentimiento de salud (primera vez, CA-16.2):** al adjuntar con la casilla de salud marcada se abre un `Dialog` con el texto versionado, casilla «Acepto que CheckIn trate mis datos de salud para gestionar este permiso» y botones **Aceptar y adjuntar** / **Enviar sin adjuntar**. Patrón de `biometric-consent-dialog.tsx`.

### C3. Aviso de emergencia

Ruta propuesta `/marcar/emergencia`. Mismo contenedor que C2, `StepIndicator` «Qué pasa · Cuánto tiempo · Motivo». Título de página «Avisar una emergencia» y subtítulo fijo «Avisar a tiempo te protege. Tu supervisor lo verá al instante».

- Paso 1: tres tarjetas `lg` (radio) con icono y una línea de ayuda. La opción «Tengo que salir ahora» solo aparece si hay un turno en curso.
- Paso 2: frase del tramo en `text-lg font-semibold tabular-nums` + **Así está bien** / **Cambiar**. La hora del hecho se muestra como «Pasó: hoy, 7:40 a. m. (ahora)» con enlace «Cambiar hora».
- Paso 3: `NoteField` («¿Qué pasó? *», 10-500) con 4 chips de atajo (botones `md`, `aria-pressed`); casilla de salud; enlace al justificante; campo condicional de fuerza mayor.
- Etiqueta de plazo visible antes de enviar, en lenguaje claro: «Estás avisando dentro de las 24 horas» (`success`) o «Han pasado más de 24 horas: cuéntanos qué te impidió avisar antes» (`warning`). La cita legal (Art. 58 / Art. 8 Regl.) va en `text-sm text-muted` debajo.

### C4. Mis solicitudes

```
Mis solicitudes                          [Solicitar permiso]
[Todas | En curso | Resueltas | Canceladas]   Año [2026 ▾]

┌───────────────────────────────────────────────────┐
│ [Badge warning: Emergencia avisada · en revisión] │
│ Emergencia · Lun 08/12 · turno completo           │
│ Enviada 08/12 7:42 a. m. · nº 1042                │
│ [Badge: Dentro de 24 h] [Badge: Justificante pendiente] │
│ [Agregar justificante]                   Ver ›   │
└───────────────────────────────────────────────────┘
┌───────────────────────────────────────────────────┐
│ [Badge success: Aprobada con salario]             │
│ Fallecimiento de un familiar · 15/12 – 17/12      │
│ Resolvió: Ana Pérez · 10/12 9:15 a. m.            │
│ «Lamentamos tu pérdida.»                          │
└───────────────────────────────────────────────────┘
```

- Lista de tarjetas (`DataList`), sin tabla: el colaborador está en móvil. En ≥ 640 px se mantiene la lista con `max-w-2xl`.
- **Estados y tono** (texto siempre visible, nunca solo color):

| Estado | Tono | Icono |
|---|---|---|
| Pendiente | `warning` | `Hourglass` |
| Espera tu respuesta (pendiente de aceptación) | `warning` | `MessageCircleQuestion` |
| Aprobada con salario | `success` | `CircleCheck` |
| Aprobada sin salario | `success` | `CircleCheck` |
| Aprobada en parte | `success` | `CircleCheck` |
| No aprobada (rechazada) | `neutral` | `CircleSlash` |
| Cancelada | `neutral` | `Undo2` |
| Emergencia avisada · en revisión | `warning` | `LifeBuoy` |
| Emergencia revisada (con / sin salario) | `success` | `LifeBuoy` |
| Emergencia revisada · no justificada | `neutral` | `LifeBuoy` |

  «No aprobada» usa `neutral`, no `error`, para no asociar la decisión a una falta (I-PE-4). Pendiente de validar con el dueño (P-UX-3).
- Etiquetas secundarias (`Badge` `neutral` o `info`, envolviendo en varias líneas, nunca cortadas): «Registrada por [nombre]», «Fuera del plazo del Reglamento Interior», «Dentro de 24 h», «Registrado después de 24 h», «Justificante pendiente», «Motivo reservado (salud)».

### C5. Detalle de mi solicitud

Página con: estado grande, tipo, tramo y turnos, mi nota, nota de resolución y quién resolvió, adjuntos, **historial** (`History`, línea de tiempo: Enviada, Vista, Aprobada…). Acciones al pie según estado:

| Estado | Acciones |
|---|---|
| Pendiente / Emergencia en revisión | Cancelar · Agregar justificante |
| Aprobada, no empezada | Cancelar · Agregar justificante |
| Aprobada, en curso | Terminar antes · Agregar justificante |
| Espera tu respuesta | Aceptar sin salario · No acepto |
| Rechazada / terminada / nómina cerrada | Ninguna (texto explicativo) |

- **Cancelar** (hoja): «¿Cancelar tu solicitud del 15/12?» + motivo opcional + «Tu turno vuelve a esperarse con normalidad». Botones **Sí, cancelar** (`danger` no; usar `secondary` con texto explícito, porque no es destructivo para el colaborador) / **No, mantenerla**. Ver P-UX-5.
- **Terminar antes** (hoja): «¿A qué hora regresas?» (`time`, por defecto ahora) + «El tiempo ya pasado sigue cubierto».
- **Aceptar sin salario** (hoja): texto «[Nombre] aprobó tu permiso **sin salario**. Si aceptas, esas horas no se pagan. Si no aceptas, la solicitud queda como no aprobada». Botones **Acepto sin salario** / **No acepto**. Nota de quien aprobó visible.
- **Agregar justificante**: misma hoja de adjuntos que C2 paso 3, con el consentimiento de salud si aplica. Los adjuntos de una solicitud resuelta no muestran «Quitar».

### A1. Bandeja de solicitudes (`/admin/solicitudes`, propuesta)

App Shell existente (sidebar 240 px + topbar). Nuevo ítem **Solicitudes** en el grupo de operaciones, icono `CalendarCheck2`, contador de pendientes del alcance del usuario.

```
Solicitudes de permiso                     [LifeBuoy Registrar emergencia]
Sucursal Piantini (supervisor) / Toda la empresa (HR, ADMIN)

┌KPI──────────────┐┌KPI──────────────────┐┌KPI──────────────────┐
│Por resolver   12 ││Emergencias sin      ││Sin resolver > 24 h  │
│                  ││revisar           3  ││                  2  │
└──────────────────┘└─────────────────────┘└─────────────────────┘
(cada KpiCard es un enlace que aplica el filtro)

┌ Emergencias sin revisar (3) ─────────────────────────────────────┐
│ [LifeBuoy] María Gómez · Hoy, turno completo · avisó 7:42 a. m.   │
│            [Dentro de 24 h] [Motivo reservado (salud)]   [Revisar]│
│ ...                                                              │
└──────────────────────────────────────────────────────────────────┘

[Por resolver (12)] [Emergencias] [Resueltas] [Todas]     ← Tabs
[Buscar colaborador…] [Sucursal ▾] [Tipo ▾] [Estado ▾] [Desde–Hasta] [Más filtros ▾]
Etiquetas: [ ] Sin resolver  [ ] Fuera de plazo  [ ] Después de 24 h  [ ] Justificante pendiente

┌☐┬Colaborador────────┬Tipo y tramo───────────┬Etiquetas──────────┬Antigüedad┬Acciones────────┐
│☐│[Av] Juan Rodríguez│Permiso personal       │[Fuera de plazo]   │ 26 h     │[Aprobar][Rechazar]
│ │Almacén · Cajero   │Lun 15/12 2:00–4:00 p.m│[Sin resolver]     │          │[Ver]           │
│ │                   │1 turno · 2 h          │                   │          │                │
└─┴───────────────────┴───────────────────────┴───────────────────┴──────────┴────────────────┘
                                    Mostrando 1–20 de 12 · [‹ Anterior] [Siguiente ›]
```

- **Orden:** de la más antigua a la más reciente (CA-7.1). Las emergencias sin revisar se destacan **en la banda superior** (no se reordena la tabla), con borde izquierdo de 4 px en tono `warning` e icono `LifeBuoy`; también aparecen en la tabla con la etiqueta.
- **«Sin resolver»:** `Badge` `warning` con `Hourglass`, «Sin resolver · 26 h». Para HR y ADMIN aparecen también las de sucursales cuyo supervisor no resolvió en 24 h (CA-7.9).
- **Columnas:** casilla, colaborador (avatar de iniciales, sucursal y puesto), tipo y tramo (con turnos y horas, `tabular-nums`), etiquetas (envuelven), antigüedad, acciones. En < 640 px: tarjetas con el mismo contenido y acciones a ancho completo (patrón `review-list.tsx`).
- **Filtros:** sucursal (solo HR/ADMIN), tipo (licencias, permisos, emergencias, tipos propios), estado, rango de fechas del tramo, búsqueda por nombre o cédula, etiquetas como casillas. Los filtros viven en la URL (enlazables y con «Atrás» del navegador). En móvil, los filtros van en una hoja «Filtros (3)».
- **Lote (CA-7.8):** casillas + barra fija «N seleccionadas · Quitar selección · Aprobar N». Solo **aprobar** en lote; las emergencias y licencias no tienen casilla de rechazo en lote. Las filas propias o registradas por mí tienen la casilla deshabilitada con `aria-label` explicativo.
- **Supervisor sin sucursal (PR-1):** `EmptyState` «No tienes una sucursal asignada. Pide a un administrador que te asigne una para ver solicitudes».

### A2. Detalle (drawer `xl` en escritorio, pantalla completa en móvil)

```
┌ Solicitud nº 1042 · Emergencia avisada ───────────────────── [X] ┐
│ [Av] María Gómez · Sucursal Piantini · Cajera                    │
│ [LifeBuoy Emergencia avisada · en revisión] [Dentro de 24 h]     │
│                                                                  │
│ TRAMO                                                            │
│ Lun 08/12 · turno completo 8:00 a. m. – 5:00 p. m. (9 h)         │
│ Hecho: 08/12 7:30 a. m. · Avisó: 08/12 7:42 a. m. (12 min después)│
│ Registrada por: Pedro Díaz (supervisor) · Avisó por teléfono     │
│                                                                  │
│ MOTIVO                                                           │
│ [Lock] Motivo reservado (salud). Solo lo ve Gestión Humana.      │  ← supervisor
│ ─ o ─ «Me siento mal, voy al médico…» (HR, ADMIN con concesión)  │
│                                                                  │
│ JUSTIFICANTES                                                    │
│ Entregado: Sí (1 archivo)                                        │  ← supervisor
│ [ShieldCheck] Datos de salud protegidos (Ley 172-13). Cada vez   │  ← HR
│ que abres un justificante queda registrado.                      │
│ [FileText] receta.pdf · 340 KB   [Ver (enlace de 5 min)]         │
│                                                                  │
│ EN ASISTENCIA                                                    │
│ El supervisor ve «Emergencia avisada». Sin alerta de ausencia.   │
│ No cuenta como inasistencia mientras esté en revisión.           │
│                                                                  │
│ HISTORIAL (History)                                              │
│ 08/12 7:42 a. m. Registrada por Pedro Díaz                       │
│ 08/12 9:10 a. m. Justificante añadido por María Gómez            │
├──────────────────────────────────────────────────────────────────┤
│ [Revisar y decidir salario]  [Marcar como no justificada]        │  ← HR/ADMIN
└──────────────────────────────────────────────────────────────────┘
```

- Para permisos y licencias el pie muestra **Aprobar**, **Rechazar** y, para el supervisor ante una licencia legal, **Pasar a Gestión Humana** en lugar de Rechazar.
- Para solicitudes resueltas y no empezadas, HR/ADMIN ven **Revocar** (nota obligatoria; en licencias, solo con el motivo «No corresponde el supuesto legal»).
- Avisos contextuales (`Alert`): «Esta fecha está en una nómina cerrada: el cambio requerirá un ajuste manual en la próxima nómina», «El turno cambió después de aprobar el permiso», «Hay marcajes en ese horario: las horas trabajadas cuentan como trabajadas», «Trabajó durante un permiso aprobado».
- El supervisor ante una emergencia: el pie dice «La revisión de emergencias la hace Gestión Humana» y no muestra botones de decisión (ver P-UX-7).

### A3. Formularios de decisión (`Dialog`)

**Aprobar (permiso ordinario)**
- Resumen de la solicitud (`PunchSummary`-like).
- `radiogroup` obligatorio **sin valor por defecto** (P-3): «Con salario» / «Sin salario». Si el colaborador pidió con salario y se elige «Sin salario»: `Alert` `info` «El colaborador debe aceptarlo. Hasta entonces quedará "Pendiente de aceptación"».
- Casilla «Aprobar solo una parte» → lista de turnos con casillas; la parte no marcada se marca como no aprobada y la nota pasa a obligatoria (10-500).
- `NoteField` «Nota (opcional)», hasta 500.
- **Aprobar** / **Cancelar**.

**Aprobar (licencia legal):** salario fijo en solo lectura «Con salario (licencia legal, Art. 54)». Mismo bloque de aprobación parcial.

**Revisar emergencia (HR/ADMIN):** «¿Cómo se trata este tiempo?» Con salario / Sin salario (sin valor por defecto) + nota opcional. Botón **Guardar revisión**.

**Rechazar / Marcar como no justificada**
- `Select` de motivo según tipo:
  - Permiso ordinario: «Necesidades del servicio», «Fechas no disponibles», «Otro» (ver P-UX-8).
  - Licencia legal (solo HR): «No corresponde el supuesto legal (parentesco, hijo menor de 1 año, etc.)», «Duplicada», «Otro».
  - Emergencia: «El hecho no justifica la ausencia», «Información falsa o incompleta». No existen «fuera de plazo» ni «registrada tarde».
- `NoteField` obligatorio 10-500.
- Texto fijo bajo el botón: «Esta decisión no genera descuentos ni amonestaciones automáticas».
- Botón `danger` **Rechazar** (o **Marcar como no justificada** en emergencias) / **Cancelar**.

**Lote:** `BulkConfirm` existente con «Aprobar N solicitudes», nota opcional y, si alguna es permiso ordinario, el `radiogroup` de salario aplicado a todas con el aviso «Se aplicará a las N solicitudes de permiso personal».

### A4. Registrar emergencia en nombre de un colaborador

`SlideDrawer` `lg` (móvil: pantalla completa) con `StepIndicator` «Colaborador · Aviso · Tramo y motivo».
- Colaborador: combobox accesible (`role="combobox"`, lista con flechas), con avatar, sucursal y puesto. Muestra el turno de hoy del elegido.
- Aviso: `radiogroup` «¿Cómo avisó?» (Teléfono, Mensaje, En persona, Otra persona); «Nombre y relación de quien avisó» si es otra persona; «Hora del aviso» (por defecto ahora); «Hora del hecho».
- Tramo y motivo: igual que C3; casilla de salud con el texto «Si el motivo es de salud, solo Gestión Humana verá la nota y los documentos».
- Aviso de alcance: «Quedará registrado que tú hiciste este aviso. Lo revisará otra persona».
- **Registrar aviso**.

### A5. Configuración → «Permisos y licencias»

Nueva pestaña en el `TabNav` de `/admin/configuracion`, icono `CalendarCheck2`, tras «Asistencia y Tolerancia». Editable por **HR y ADMIN** (CA-3.7); SUPERVISOR no ve la pestaña.

```
┌ Anticipación de los permisos personales ──────────────────────────┐
│ La ley no fija un plazo. Tu empresa puede fijarlo en su Reglamento │
│ Interior. Nunca aplica a licencias legales ni a emergencias.       │
│ Plazo  [ 0 ] [horas ▾]      (0 = Sin plazo)                        │
│                                                                    │
│ ┌ (•) Informativo  [Actual] ──┐ ┌ ( ) Exigido ──────────────────┐  │
│ │ Se puede enviar fuera de    │ │ Fuera de plazo no se envía como│  │
│ │ plazo; quien revisa lo ve.  │ │ programada; se ofrece avisar   │  │
│ └─────────────────────────────┘ │ una emergencia.                │  │
│                                 └────────────────────────────────┘  │
│ [Lock] Para exigir un plazo, el Reglamento Interior debe estar     │
│ depositado en el Ministerio de Trabajo (Art. 133).                 │  ← si no hay depósito
├ Reglamento Interior ───────────────────────────────────────────────┤
│ [ ] Está depositado en el Ministerio de Trabajo                    │
│ Fecha de depósito [dd/mm/aaaa]   Artículo sobre permisos [ art. 12 ]│
│ Documento (opcional) [Subir PDF]                                   │
├ Duración máxima ───────────────────────────────────────────────────┤
│ Un permiso personal puede durar hasta [15] días por solicitud.     │
├ Justificantes por tipo ────────────────────────────────────────────┤
│ Tipo                       Justificante          Plazo (opcional)  │
│ Matrimonio                 [Opcional|Requerido]  [  ] días         │
│ ...                                                                │
│ Nota: un justificante requerido nunca impide enviar la solicitud.  │
├ Tipos propios de la empresa ───────────────────────────────────────┤
│ Diligencia personal · Activo · [Editar] [Desactivar]               │
│ [+ Agregar tipo]   (nombre, descripción, justificante)             │
├ Licencias de la ley (solo lectura) ────────────────────────────────┤
│ [Scale] Matrimonio · 5 días laborables · Con salario · Art. 54     │
│ ... Catálogo v2026-12 · Las licencias legales no se pueden reducir.│
├ Recordatorios ─────────────────────────────────────────────────────┤
│ Las solicitudes y avisos sin resolver se recuerdan a Gestión       │
│ Humana y a los administradores a las 24 h.                         │
├────────────────────────────────────────────────────────────────────┤
│ Nota del cambio * [............................] 0/500             │
│                                       [ Guardar configuración ]    │
│ Último cambio: 02/12/2026 · Ana Pérez (HR) · "Ajuste por RI"       │
└────────────────────────────────────────────────────────────────────┘
```

- La tarjeta «Exigido» queda deshabilitada (tokens de deshabilitado, sin `opacity`) con el motivo visible y `aria-describedby`, hasta marcar el depósito con fecha.
- Si existe el dato `HAS_HOMOLOGATED_INTERNAL_REGULATIONS` de la spec de plantillas legales, la casilla aparece ya marcada y en solo lectura con «Tomado de Plantillas legales» (D-11; ver P-UX-9).
- Al pasar de Exigido a Informativo o cambiar el plazo: texto «Las solicitudes ya enviadas conservan el plazo con que se enviaron».

### A6. Reporte de permisos (HU-17, Should, esbozo)

Categoría nueva en `/admin/reportes`. Filtros de CA-17.1, tabla de CA-17.2 sin motivo de salud y **Exportar CSV**. Arriba, una `BentoCard` con barra apilada de `recharts` (eje X: semanas o meses; series: licencias legales, permisos personales, emergencias), con tabla equivalente accesible debajo («Ver datos en tabla»), siguiendo la UX de Recharts del proyecto.

---

## 5. Especificación de componentes ricos

### 5.1 Tarjetas KPI de la bandeja (`KpiCard` existente)
| KPI | Icono (recuadro `rounded-md bg-*-soft`) | Tono | Enlace |
|---|---|---|---|
| Por resolver | `Hourglass` | `warning` | pestaña Por resolver |
| Emergencias sin revisar | `LifeBuoy` | `warning` | pestaña Emergencias |
| Sin resolver > 24 h | `Hourglass` | `warning` (sin delta) | filtro Sin resolver |
| Con permiso hoy (opcional) | `CalendarCheck2` | `success` | Asistencia filtrada «Con permiso» |

Sin sparklines ni deltas: un delta «+3 vs ayer» en solicitudes no ayuda a decidir y puede leerse como presión al colaborador. La cifra va en `text-3xl font-semibold tabular-nums`.

### 5.2 Fila de solicitud de alta fidelidad
Avatar de iniciales (`rounded-full bg-brand-soft text-brand`), nombre `font-semibold`, subtítulo `text-sm text-muted` (sucursal · puesto), tramo con `tabular-nums`, «1 turno · 2 h», etiquetas que envuelven (regla de ui-ux-pro-max «Chip Collection Reflow»), antigüedad `tabular-nums`.

### 5.3 Vista previa de turnos (`ShiftCoveragePreview`, componente nuevo de composición)
Lista con fecha, horario y horas; filas «Libre / Feriado · no cuenta» en `text-muted`; total en negrita. Se reutiliza en C2, C3, A2 y A4. Lo construye frontend con `Card` y tokens; no es librería nueva.

### 5.4 Etiquetas en otras pantallas (efectos HU-10, HU-11, HU-13)
| Lugar | Texto | Tono |
|---|---|---|
| Asistencia, turno cubierto completo | «Permiso» o nombre de la licencia | `info` |
| Asistencia, permiso parcial | «Permiso: 2 h» | `info` |
| Asistencia, permiso pendiente | «Solicitud de permiso pendiente» | `warning` |
| Asistencia / presentes, emergencia | «Emergencia avisada» | `warning` |
| Alertas (#25), presentes | «No esperados hoy: Permiso» / «Emergencia avisada» | `info` / `warning` |
| Asistencia, marcó durante permiso | «Trabajó durante un permiso aprobado» | `info` |
| Expediente / ADR 035 | «Con aviso pendiente de resolución» | `warning` |
| Diálogo de amonestación | «Esta fecha tiene un permiso [estado]» | `warning` (`Alert`) |
| Cierre de nómina | «N solicitudes de permiso sin resolver en este periodo» + enlace | `warning` (`Alert`) |

Ninguna muestra el motivo ni la nota.

### 5.5 Textos de notificación (HU-14)
- «Nueva solicitud de permiso de [nombre] para el [fecha]».
- «Emergencia avisada: [nombre] no podrá asistir [tramo]» (prioritaria: icono `LifeBuoy`, se fija arriba en el centro de notificaciones).
- «Tu solicitud del [fecha] fue aprobada con salario» / «… aprobada sin salario: necesitamos tu respuesta» / «… no fue aprobada. Nota: [nota]» / «… fue revocada».
- «[nombre] canceló su permiso del [fecha]» / «[nombre] terminó antes su permiso y regresa a las [hora]».
- «Solicitud sin resolver desde hace N h» / «Aviso de emergencia sin revisar desde hace N h».
- «Justificante pendiente de [nombre]».

---

## 6. Estados de UI

| Pantalla | Carga | Vacío | Error | Éxito | Deshabilitado | Sin conexión |
|---|---|---|---|---|---|---|
| C1 Tarjeta Permisos | Esqueleto de alto fijo (sin saltos, como `MyShiftCardFallback`) | Sin contador; botones activos | «No pudimos cargar tus solicitudes»; los botones siguen activos | — | Colaborador dado de baja: tarjeta oculta | Botones activos; ver C3 |
| C2 Nueva solicitud | Vista previa: `Spinner` «Calculando tus turnos…» | Sin tipos propios: solo los de ley y «Permiso personal» | Junto al campo + resumen de errores enfocable; red: `Alert` y datos conservados | Pantalla «Solicitud enviada», nº, fecha y hora, foco en el título | **Siguiente** deshabilitado con motivo visible (sin turno, rango inválido) | `Alert` `info` «Sin conexión. Puedes completar el formulario; lo enviaremos cuando vuelva la señal» y **Enviar** queda como «Enviar cuando haya conexión» (ver P-UX-4) |
| C3 Emergencia | Igual que C2 | — | Igual que C2; nunca un error por plazo | «Aviso enviado…» | Solo >30 días | Se guarda en el teléfono, `Badge` `info` «Pendiente de envío», se envía solo al volver la red y avisa «Tu aviso se envió a las HH:MM» |
| C4 Mis solicitudes | 3 tarjetas esqueleto | `EmptyState` `CalendarCheck2` «Aún no tienes solicitudes» + **Solicitar permiso**; con filtro: «No hay solicitudes con este filtro» + **Quitar filtro** | `error-alert` «No pudimos cargar tus solicitudes» + **Reintentar** | — | — | Muestra la última lista cargada con «Sin conexión: datos de las HH:MM» |
| C5 Detalle | Esqueleto | — | «No encontramos esta solicitud» + volver | Hoja con `role="status"` | Acciones ocultas con texto explicativo (nómina cerrada, ya terminada) | Acciones deshabilitadas con «Necesitas conexión para esto» |
| A1 Bandeja | `skeleton-loaders` de tabla/tarjetas | Sin pendientes: `EmptyState` `ListChecks` «No hay solicitudes por resolver» + **Ver resueltas**; con filtros: «Ninguna solicitud coincide» + **Limpiar filtros**; supervisor sin sucursal (PR-1) | `error-alert` + **Reintentar** | Anuncio «Solicitud de [nombre] aprobada. Quedan N» y foco a la fila siguiente | Casillas deshabilitadas en propias o registradas por mí | Banda `info` «Sin conexión. Las decisiones se pausan hasta recuperar la señal» y botones de decisión deshabilitados |
| A2 Detalle | Esqueleto en el drawer | — | Conflicto concurrente: `Alert` error + **Entendido** | Cierra y anuncia | Botones según rol con motivo visible | Igual que A1 |
| A3 Decisión | **Aprobar** con `loading` | — | Junto al campo (nota, salario obligatorio) | — | Sin salario elegido: botón activo, error al enviar «Elige con o sin salario» (no deshabilitar sin explicación) | Igual que A1 |
| A4 Registro por tercero | Combobox «Buscando…» | «No hay colaboradores con ese nombre en tu sucursal» | Junto al campo | «Aviso registrado para [nombre]…» | — | Bloqueado con mensaje (no hay cola offline en el panel) |
| A5 Configuración | Esqueleto del formulario | Sin tipos propios: «Aún no hay tipos propios» + **Agregar tipo** | Junto al campo; guardado fallido con `Alert` | `Alert` `success` «Configuración guardada» | Exigido sin depósito; SUPERVISOR sin acceso | Guardar deshabilitado con motivo |

---

## 7. Design system aplicado

- **Fuente:** `D:/EquipoDev-Memoria/GeboArt.Dev/Proyectos/CheckIn/MASTER.md`. No hay override de página (`pages/*.md` no existe). Diales: densidad 4 en `/marcar`, 8 en `/admin`; variance 3; motion 2.
- **Color:** `bg-bg`, `bg-surface`, `bg-surface-muted`, `text-fg`, `text-muted`, `border-border`, `border-input`, `bg-brand`/`text-brand-contrast`, `bg-brand-soft`, `outline-ring`; tonos `success`, `warning`, `error`, `info`, `neutral` de `tones.ts`. Sin hex, sin `dark:`. **Ningún par de color nuevo**: no hace falta tocar `contrast.test.ts`.
- **Tipografía:** Hanken Grotesk; título de página `text-2xl font-extrabold`; título de tarjeta `text-lg font-bold`; cuerpo `text-base`; secundario `text-sm`; etiqueta KPI `text-xs uppercase tracking-wide`; cifras `text-3xl font-semibold`; `tabular-nums` en fechas, horas, contadores y antigüedad. Hora en 12 h con «a. m. / p. m.» y fecha `DD/MM` o `DD/MM/AAAA`, zona `America/Santo_Domingo`.
- **Forma:** campos y botones `rounded-md` (10 px); tarjetas, drawer y hojas `rounded-lg` (16 px); tarjetas de opción grandes de emergencia `rounded-xl` (24 px, como los botones de marcaje); badges `rounded-full`.
- **Sombra:** `shadow-card` en tarjetas; en oscuro, borde.
- **Espaciado:** `/marcar` `space-y-5`, `max-w-md` (el portal ya usa `max-w-md`); panel `space-y-6` entre bloques, `gap-4` entre KPIs, `p-4`/`p-5` dentro de tarjetas.
- **Nota de coherencia:** el portal `/marcar` usa hoy `bg-slate-950` y clases `emerald-*` y `white/10` fijas en `page.tsx`, `employee-header.tsx` y `live-punch-card.tsx`, fuera de los tokens de `MASTER.md`. Las pantallas nuevas siguen el patrón de `my-shifts.tsx` (tarjetas con tokens sobre ese fondo). Ver P-UX-10.

---

## 8. Checklist de accesibilidad WCAG 2.1 AA

- [ ] **Contraste ≥ 4.5:1** en todo el texto (pares de `MASTER.md` §1 ya verificados por `contrast.test.ts`, incluido `warning` `#8A4B00` sobre `#FDF1DC`); bordes de campos y foco ≥ 3:1 (`--input`, `--ring`).
- [ ] **Objetivos ≥ 44 × 44 px** en móvil: botones `md`; tarjetas de opción ≥ 56 px; opciones de emergencia ≥ 72 px; casillas dentro de `label` de 44 px (como `review-list.tsx`); chips de atajo ≥ 44 px con 8 px de separación.
- [ ] **Foco visible** `:focus-visible` (2 px `--ring`, separación 2 px) en tarjetas de radio, chips, segmentados, combobox, botones de adjunto y filas; `scroll-padding` para que la botonera fija y la barra inferior no lo tapen (2.4.11).
- [ ] **Teclado:** Tab en orden visual; flechas dentro de `radiogroup` y `SegmentedFilter`; Enter/Espacio para activar; Escape cierra hojas, diálogos y el drawer, y el foco vuelve al control que los abrió. Al cambiar de paso, el foco va al título del paso y `StepIndicator` anuncia «Paso 2 de 3: Cuándo».
- [ ] **Formularios:** etiqueta visible en cada campo, `aria-describedby` para ayudas y contadores, `aria-invalid` y error junto al campo con `role="alert"`; resumen de errores enfocable al enviar el paso 3.
- [ ] **Estado nunca solo por color:** cada `Badge` lleva texto e icono; la banda de emergencias lleva título y no solo el borde ámbar.
- [ ] **Anuncios asíncronos:** un único `role="status"` por zona (vista previa de turnos, decisiones de la bandeja, envío offline).
- [ ] **Tiempo:** ningún paso tiene límite de tiempo; los enlaces temporales de justificantes (5 min) se generan al pulsar **Ver**, no al cargar la página.
- [ ] **Archivos:** el `input type="file"` tiene etiqueta visible; los errores de tipo o tamaño se anuncian con el nombre del archivo.
- [ ] **Zoom 200 % y 360 px:** sin desplazamiento horizontal de página; las etiquetas envuelven.
- [ ] **Movimiento reducido:** sin animaciones en el paso automático del paso 1 al 2 de la emergencia; con `prefers-reduced-motion` el cambio es inmediato.
- [ ] **Lectura en estrés:** frases de una idea, verbos en imperativo amable, cita legal en segundo plano.

---

## 9. Responsive

| Ancho | Portal (C1-C5) | Panel (A1-A5) |
|---|---|---|
| 360-639 px | Una columna `max-w-md`; botonera fija al pie con safe-area; hojas inferiores `max-h-[85dvh]` | Topbar 56 px + barra inferior; KPIs apilados en 1 columna; banda de emergencias en tarjetas; lista de tarjetas; filtros en hoja «Filtros (N)»; drawer a pantalla completa; barra de lote encima de la barra inferior |
| 640-1023 px | Igual, centrado | KPIs en 3 columnas; tabla con desplazamiento interno si hace falta; drawer `lg` |
| ≥ 1024 px | Igual, centrado (el colaborador puede usar PC) | Sidebar 240 px; KPIs `grid-cols-3`/`grid-cols-4`; filtros en línea; drawer `xl` lateral |

Nunca se esconde un dato al bajar de ancho: en tarjetas aparecen las mismas etiquetas, turnos y antigüedad que en la tabla.

---

## 10. Decisiones visuales para README

1. **Emergencia en ámbar, no en rojo.** El aviso de emergencia usa el tono de aviso e icono de salvavidas, porque el rojo en CheckIn significa ausencia o error y quien avisa está cumpliendo la ley.
2. **Emergencia en 3 pasos con valores por defecto.** El colaborador elige qué pasa, confirma el tramo propuesto y escribe una nota breve; el aviso surte efecto al instante y Gestión Humana lo revisa después.
3. **Solicitud en asistente de 3 pasos con vista previa de turnos.** Tipo, cuándo y motivo, con los turnos y horas afectados visibles antes de enviar.
4. **Bandeja con el patrón de Aprobación de marcajes.** Misma tabla y tarjetas, selección por lote y foco a la siguiente fila, con las emergencias sin revisar en una banda superior.
5. **Salud reservada a la vista.** El supervisor ve «Motivo reservado (salud)» y si hay justificante; solo Gestión Humana abre el documento, con aviso de que cada apertura queda registrada.
6. **Decisiones sin lenguaje de sanción.** «No aprobada» va en tono neutro y todo rechazo recuerda que no genera descuentos ni amonestaciones automáticas.

---

## 11. Necesidades de datos para el arquitecto (sin contratos)

- **Portal, tarjeta C1:** número de solicitudes en curso, si hay alguna pendiente de aceptación, si hay turno en curso ahora (para «Tengo que salir ahora»).
- **C2/C3 vista previa:** turnos efectivos del colaborador en el rango (con nocturnos atribuidos a su fecha de inicio), feriados, días libres, horas cubiertas por turno, días laborables calculados para cada licencia, solapes con solicitudes propias y vacaciones, plazo y modo de la empresa vigentes, máximo de días, catálogo legal con versión, tipos propios activos, si el tipo exige justificante, si hay desahucio vigente (preaviso) y flag de novedades, si el periodo está cerrado, hora del servidor.
- **C3:** hora del servidor para calcular «dentro/fuera de 24 h» y el límite de 30 días; posibilidad de guardar en el dispositivo y enviar después (P-UX-4).
- **C4/C5:** solicitudes de 12 meses con estado, etiquetas, nota de resolución, quién resolvió y cuándo, quién registró, historial de eventos, adjuntos (nombre, tamaño, tipo, si es salud), si el periodo está cerrado, si está en curso.
- **A1:** solicitudes en el alcance del rol (sucursal del supervisor; toda la empresa para HR/ADMIN), antigüedad en horas, etiquetas, contadores por pestaña y KPI, si es propia o registrada por el usuario actual, sucursal y puesto, búsqueda por nombre o cédula, paginación.
- **A2:** lo anterior más hora del hecho y del aviso, canal del aviso, nota visible o reservada según rol y concesión HR, existencia de justificante, enlace temporal bajo demanda, efectos en asistencia, marcajes en el tramo, cambio de turno posterior, estado de la nómina del tramo.
- **A3:** catálogos de motivos de rechazo por tipo, salario pedido por el colaborador, turnos del tramo para la aprobación parcial.
- **A4:** colaboradores del alcance con turno de hoy; fecha de baja si existe.
- **A5:** configuración vigente, historial del último cambio, dato de Reglamento depositado de la spec de plantillas legales, catálogo legal y tipos propios.
- **Notificaciones:** contador de no leídas por usuario (depende de D-4 / P-16).

---

## 12. Trazabilidad

| Comando `search.py` (ui-ux-pro-max) | Resultado elegido |
|---|---|
| `"mobile form stress emergency" --domain ux -n 3` | Submit Feedback (carga → éxito/error), Form Labels (etiqueta visible), Mobile Keyboards (`inputmode`) → aplicados en C2/C3 |
| `"leave request approval inbox" --domain ux` | 0 resultados → reintento con `"approval list filter"` |
| `"approval list filter" --domain ux -n 2` | Chip Collection Reflow → etiquetas que envuelven en A1 y C4 |
| `"file upload attachment" --domain ux` / `"upload file"` | 0 resultados → reintento `"file input"`: Input Types, Input Labels → etiqueta visible del adjunto. **Fallback sin coincidencia** para la mecánica de subida: se aplica el patrón de documentos de Puestos (ADR 024) y la spec CA-5.2 |
| `"offline network"` / `"connection lost" --domain ux` | 0 resultados ambos. **Fallback sin coincidencia**: se usa el patrón propio de `offline-queue.ts` del portal |
| `"confirmation destructive" --domain ux -n 2` | Confirmation Dialogs + Confirmation Messages → hojas de cancelar, revocar y rechazar con mensaje de éxito breve |
| `"error message form" --domain ux -n 2` | Error Messages (`role=alert`/`aria-live`) → §8 |
| `"touch target mobile" --domain ux -n 2` | Touch Target Size + Touch Spacing (8 px) → §8 |
| `"date picker" --domain ux` | Date Formatting (fechas locales sin ambigüedad) → `DD/MM` y día de la semana en la vista previa |
| `"form validation mobile" --stack nextjs -n 3` | Server Actions con validación y autorización en servidor → nota para el architect (los límites 10-500, 5 MB, alcance de rol se validan también en servidor) |

No se ejecutó `--design-system --persist` porque ya existe `MASTER.md`.

---

## 13. Preguntas abiertas

**Para el dueño**
- **P-UX-1.** En un permiso personal, ¿el colaborador elige «con o sin salario» al pedirlo, con «Con salario» preseleccionado (glosario §5), o no se le pregunta y lo decide solo quien aprueba?
- **P-UX-2.** ¿Se permiten los atajos de nota en la emergencia («Me siento mal», etc.), que escriben una frase editable y cumplen el mínimo de 10 caracteres? Facilitan el aviso bajo estrés, pero la nota deja de ser escrita a mano.
- **P-UX-3.** ¿«No aprobada» en tono neutro (gris) en vez de rojo? Recomendación: sí, por I-PE-4.
- **P-UX-5.** Cancelar es reversible para el colaborador (puede volver a pedir): ¿confirmación en botón secundario y no `danger`?
- **P-UX-7.** ¿El supervisor puede revisar emergencias o solo Gestión Humana, como dice la decisión del dueño? El diseño asume solo HR y ADMIN.
- **P-UX-8.** ¿La lista de motivos de rechazo del permiso personal es cerrada («Necesidades del servicio», «Fechas no disponibles», «Otro») o solo nota libre?
- **P-UX-11.** Emergencia marcada «no justificada»: ¿ese tramo vuelve a mostrarse como «Sin permiso registrado» en Asistencia y cuenta para el ADR 035, o sigue como «Emergencia avisada · no justificada» sin efecto? La decisión dice «sin efecto automático, queda como información».
- **P-UX-12.** Emergencia revisada «sin salario»: ¿requiere la aceptación del colaborador como el permiso personal (CA-7.3), o es la suspensión del Art. 58 y no hay mutuo acuerdo?

**Para el arquitecto**
- **P-UX-4.** Aviso de emergencia sin conexión: si se guarda en el teléfono y se envía después, ¿qué hora cuenta para las 24 h? La spec fija la hora del servidor como hora de registro; propongo guardar también la hora del dispositivo como dato declarado. ¿Se extiende `offline-queue.ts` o se descarta el envío diferido?
- **P-UX-6.** En el registro por tercero, ¿basta «¿Cómo avisó?» + nota para cumplir «quién lo registró y por qué», o se añade un campo «Motivo del registro en su nombre»?
- **P-UX-9.** ¿Existe ya en el código el dato de Reglamento Interior depositado (`HAS_HOMOLOGATED_INTERNAL_REGULATIONS`) o la configuración de permisos lo guarda por su cuenta?
- **P-UX-10.** El portal `/marcar` usa colores fijos (`slate-950`, `emerald-*`) fuera de `MASTER.md`. ¿Las pantallas nuevas del portal heredan ese fondo oscuro o se crea una ruta con el fondo de tokens (`bg-bg`)?
- **P-UX-13.** Rutas propuestas: `/marcar/permisos`, `/marcar/permisos/nueva`, `/marcar/emergencia`, `/admin/solicitudes`. Nuevo icono de módulo `CalendarCheck2` en `icons.ts` y nueva pestaña en Configuración.
- **P-UX-14.** Las referencias del proyecto a `Documentacion/design-system/checkin/MASTER.md` no existen en la bóveda: el único `MASTER.md` está en la raíz del proyecto. Conviene unificar la ruta.

---

Diseño UX listo para el arquitecto

## Decisiones del dueño (2026-12-09), prevalecen sobre las preguntas abiertas
1. **P-UX-7, revisión de emergencias:** las resuelven Gestión Humana y el administrador. El supervisor las ve, pero no las resuelve.
2. **P-UX-11, emergencia no justificada:** queda solo como información para Gestión Humana. No cuenta como falta automática en el régimen disciplinario (ADR 035) y no genera sanciones ni descuentos.
3. **P-UX-12, emergencia revisada «sin salario»:** no requiere aceptación del colaborador, porque la ausencia ya ocurrió. Se le notifica y puede responder con una nota.
4. **P-UX-1, permiso personal:** el colaborador no elige si es con o sin salario; lo decide quien aprueba (spec P-3).
5. **P-UX-2:** sí a las frases rápidas editables en el aviso de emergencia.
6. **P-UX-3 y P-UX-5:** «No aprobada» se muestra en gris, y cancelar es un botón secundario no rojo.
7. **P-UX-8:** los motivos de rechazo del permiso personal son una lista cerrada con nota obligatoria.

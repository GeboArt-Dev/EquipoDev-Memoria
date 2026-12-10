---
tipo: ux
proyecto: CheckIn
backlog: "#25"
estado: aprobado (dueño, 2026-12-10, con todas las recomendaciones)
fecha: 2026-12-10
autor: ux-designer
tags: [CheckIn, ux]
---
# UX - Alertas de ausencia, presentes en vivo y pase de lista de evacuación

Proyecto: [[GeboArt.Dev/Proyectos/CheckIn/CheckIn]] · Spec: [[GeboArt.Dev/Proyectos/CheckIn/Specs/Spec - alertas-ausencia-presentes-evacuacion|Spec #25 (aprobada 2026-12-10)]] · Centro de notificaciones y permisos: [[GeboArt.Dev/Proyectos/CheckIn/ADR/ADR 039 - Solicitudes de Permiso y Avisos de Emergencia|ADR 039]] · Coherencia con: [[GeboArt.Dev/Proyectos/CheckIn/UX/UX - solicitudes-permiso-colaborador|UX #25c]] · Design system: [[GeboArt.Dev/Proyectos/CheckIn/MASTER|MASTER.md]] (manda sobre [[Design-System-FlyonUI-CheckIn]])

> **Correcciones a la spec (D-8 y D-11), verificadas en el repo el 2026-12-10, rama `development` v0.5.0:**
> - **D-11 ya no aplica.** El centro de notificaciones es real (`src/lib/notifications/service.ts`, `src/components/leave/notification-center.tsx` y `notification-bell.tsx`, montados en `src/app/admin/shell/topbar.tsx` con el flag `leaveEnabled`). Tiene lista, contador, prioridad alta arriba, «Marcar todas como leídas» y sondeo de 30 s con la pestaña visible. El ADR 039 §2.6 reserva el `kind` `ABSENCE_ALERT` para esta feature. **P-15 queda resuelta:** las alertas viven en ese centro y no se crea un buzón propio.
> - **D-8 ya no aplica.** Existe el flujo completo de solicitudes (`src/lib/leave/`, `/admin/solicitudes`). La exclusión «No esperados hoy» sale de la función pura `alertEligibility` del ADR 039 §2.5.1. Un permiso aprobado y **una emergencia avisada en cualquier estado salvo cancelada** suprimen la alerta (decisión del dueño de #25c). Un permiso ordinario pendiente no la suprime y lleva la etiqueta «Solicitud de permiso pendiente».
>
> Este documento no define endpoints ni modelo de datos. Las rutas son propuestas para que el architect las confirme. No introduce tokens ni librerías.

---

## 1. Historias cubiertas

| HU | Prioridad | Pantallas |
|---|---|---|
| HU-1 Detectar sin entrada a los X min | Must | N1 (notificación), P2 (Alertas de hoy) |
| HU-2 Umbral X (empresa; por sucursal Could) | Must | K1 (Configuración, tarjeta nueva) |
| HU-3 Alertas dentro de la app | Must | T1 (campana + indicador «Sin entrada»), N1, P2 |
| HU-4 Registrar la acción por persona | Should | P3 (hoja de acción) |
| HU-5 Canales externos | Could (depende de #14) | Solo textos (§5.6) |
| HU-6 Escalado de alertas no vistas | Could | N1 con etiqueta «Escalada», K1 |
| HU-7 Presentes en vivo (móvil) | Must | P1 (Presentes ahora) |
| HU-8 Pantalla de sucursal | Should | S1 |
| HU-9 Salidas no registradas | Must | P1 §«Salidas no registradas», E2 §«Posible salida sin marcar» |
| HU-10 Iniciar pase | Must | E1 (diálogo de inicio, ≤ 2 toques) |
| HU-11 Marcar en el punto de reunión | Must (sin conexión: Should) | E2 (pase abierto), E3 (añadir persona) |
| HU-12 Cerrar y conservar | Must | E4 (cierre), E5 (registro e impresión) |
| HU-13 Historial de simulacros | Could | E6 |
| HU-14 Auditoría y privacidad | Must | Transversal (§6, §8) |

---

## 2. Recomendación y justificación de stack visual

- **Stack detectado** (`package.json`, `MASTER.md`): Next.js 16 App Router, React 19, Tailwind CSS v4 con tokens `@theme inline`, `lucide-react` 1.55 y `recharts`. Es un **proyecto existente con design system**. Se respetan `MASTER.md` y `src/components/ui/`. **No se propone FlyonUI como librería, ni Shadcn ni Mantine.** «FlyonUI» en CheckIn es la referencia visual (ADR 016), no una dependencia. La guía `Design-System-FlyonUI-CheckIn.md` usa hex sueltos que `MASTER.md` prohíbe, así que manda `MASTER.md`, igual que en la UX #25c.
- **Componentes que se reutilizan, sin crear librería:**
  - Shell: `Topbar` (`src/app/admin/shell/topbar.tsx`), `NotificationBell` + `NotificationCenter` + `useUnreadCount` (ADR 039), `Sidebar`/`BottomNav` con un módulo nuevo.
  - Panel: `PageHeader`, `Tabs`, `KpiCard` (`src/app/admin/dashboard/kpi-card.tsx`), `Card`, `Badge`, `Alert`, `ErrorAlert`, `EmptyState`, `DataList`/`DenseTable`, `SegmentedFilter`, `SlideDrawer`, `Dialog` nativo (hoja inferior de `bottom-nav.tsx`), `NoteField` (parametrizado a 0-300), `Field`/`Input`/`Select`, `skeleton-loaders`, `Spinner`.
  - Estado de trabajo: `deriveWorkStatus` y `workStatusView` («En turno desde…», «En descanso desde…») de `src/lib/ui/status-presentation.ts`; `deferredView` («Diferido») para marcas sin conexión.
  - Fila con avatar de iniciales de `live-table.tsx` («Marcajes en vivo» del Dashboard), pasada a tokens.
  - Cola sin conexión: el mismo mecanismo de `src/app/marcar/offline-queue.ts` y `leave-queue.ts` (ADR 039) para el pase de lista (P-11).
- **Iconos (solo `lucide-react`, verificados en la versión instalada 1.55):** `UserRoundSearch` (alerta «sin marcar entrada» y su indicador), `UsersRound` (módulo «Presentes», propuesta), `Coffee` (en descanso), `CloudOff` (registrada sin conexión), `HardHat` (personal de campo), `MapPin` (marcó en otra sucursal), `DoorOpen` (salida no registrada), `CalendarCheck2` (permiso o vacaciones), `LifeBuoy` (emergencia avisada, como en #25c), `Siren` (pase de evacuación), `ClipboardCheck` (simulacro), `UserPlus` (añadir persona), `Undo2` (deshacer), `Printer` (imprimir), `TvMinimal` (pantalla de sucursal), `ClockAlert` (alerta escalada), `ShieldCheck` (a salvo).
- **Gráficos:** las pantallas son operativas y en tiempo real, y un gráfico no ayuda a decidir a quién llamar ni a quién buscar. Las cifras van en `KpiCard` sin sparkline ni delta: un «+3 vs ayer» en personas sin entrada se leería como presión sobre el equipo (I-AL-2). Solo el historial de simulacros (HU-13, Could) lleva una barra de `recharts` con la duración por simulacro y su tabla equivalente (§4 E6).
- **Tono de la alerta en ámbar, no en rojo.** «Sin marcar entrada» usa `warning` e icono `UserRoundSearch`. En CheckIn el rojo (`error`) significa «rechazado, ausente o error», y la alerta no prueba una inasistencia (I-AL-2). Es la misma lógica que la emergencia en ámbar de la UX #25c. Ver P-UX-2.

---

## 3. Flujos de usuario y arquitectura de pantalla

### 3.0 Mapa

```mermaid
flowchart LR
  subgraph Shell["Barra superior (todas las pantallas del panel)"]
    B[Campana: centro de notificaciones] -->|Alerta de entrada| P2
    C[Indicador «Sin entrada · N»] --> P2
    BN[Banda «Pase de lista abierto»] --> E2
  end
  subgraph Presentes["/admin/presentes (módulo nuevo)"]
    P1[Pestaña Ahora: cifras + secciones] -->|Iniciar pase de lista| E1[Diálogo: Emergencia real / Simulacro]
    P2[Pestaña Alertas de hoy] --> P3[Hoja: Registrar qué se hizo]
    P1 --> P2
    P1 -->|Salidas no registradas: Corregir| AS[/admin/asistencia existente/]
    P1 --> E6[Pestaña Pases de lista: historial]
  end
  E1 --> E2[Pase abierto: marcar, buscar]
  E2 --> E3[Añadir persona]
  E2 --> E4[Cerrar pase]
  E4 --> E5[Registro cerrado: imprimir / PDF]
  E6 --> E5
  subgraph Config["/admin/configuracion · Asistencia y Tolerancia"]
    K1[Tarjeta «Alertas de personas sin entrada»]
  end
  subgraph Pantalla["Dispositivo de la sucursal"]
    S1[Pantalla de presentes, solo lectura]
  end
```

**Arquitectura del módulo.** Un módulo nuevo **Presentes** (sidebar, grupo de operaciones, icono `UsersRound`, contador ámbar con las personas sin entrada pendientes del alcance). En móvil entra en la barra inferior como uno de los 4 módulos principales para SUPERVISOR (P-UX-12). La página `/admin/presentes` tiene 3 pestañas (`Tabs`):

| Pestaña | URL propuesta | Contenido |
|---|---|---|
| **Ahora** (por defecto) | `/admin/presentes` | 4 cifras, presentes, secciones aparte y el botón del pase |
| **Alertas de hoy (N)** | `/admin/presentes?vista=alertas` | Alertas del día, de la más reciente a la más antigua |
| **Pases de lista** | `/admin/presentes?vista=pases` | Pase abierto (si hay) e historial (HU-12, HU-13) |

El pase abierto es una pantalla de foco: `/admin/presentes/pase/[id]`, sin sidebar en móvil y sin barra inferior.

### 3.1 Supervisor: recibe la alerta y actúa (HU-1, HU-3, HU-4)

1. A las `inicio + X` (≤ 2 min, CA-1.2) llega una notificación al centro existente: prioridad alta, fijada arriba, icono `UserRoundSearch`. El contador de la campana sube (no leídas) y aparece el indicador **«Sin entrada · 3»** junto a la campana (personas pendientes, CA-3.1).
2. Toca la notificación o el indicador y llega a **Alertas de hoy** con la alerta abierta (ancla `#alerta-<id>`). La notificación queda leída solo para él (CA-3.3).
3. Ve a cada persona con su estado en vivo: «Sin marcar entrada», «Llegó 8:40 a. m.», «Marcó en otra sucursal: Naco», «Atendida: Contactado, llega tarde».
4. Pulsa **Registrar qué se hizo** junto a una persona. En la hoja elige una acción, añade una nota opcional y pulsa **Guardar**. Se anuncia «Acción guardada para María Gómez» y el foco vuelve al botón, que ahora dice «Cambiar acción».
5. Si alguien llega después, su fila cambia a «Llegó 8:40 a. m.» en ≤ 2 min, sin aviso nuevo (CA-1.5), y el indicador baja a «Sin entrada · 2».

Caminos de error:
- Sin conexión al abrir: se muestra la última lista cargada con «Sin conexión: datos de las 8:16 a. m.». **Registrar qué se hizo** queda deshabilitado con el texto visible «Necesitas conexión para guardar».
- Conflicto (otro supervisor cambió la acción de esa persona): `Alert` «Esta acción cambió mientras la veías. Te mostramos la última» + **Entendido**.
- Alerta de una sucursal que ya no es la suya (cambio de sucursal del supervisor): la notificación lleva a un `EmptyState` «Esta alerta ya no está en tu alcance».
- Alertas apagadas para la empresa: la pestaña muestra el estado de §6.

### 3.2 ADMIN o HR: configura el umbral (HU-2, HU-6, P-3)

1. **Configuración → Asistencia y Tolerancia** → tarjeta nueva **«Alertas de personas sin entrada»** (debajo de la tolerancia, porque X se compara con ella).
2. Interruptor **Alertas activadas**, campo **Avisar a los __ minutos del inicio del turno** (15 por defecto) y, como Could, el escalado y el valor por sucursal.
3. Pulsa **Guardar cambios** y ve `Alert` `success` «Guardado. Se aplica a los turnos que empiecen desde ahora».

Caminos de error: valor fuera de rango («Indica un valor entre 5 y 120 minutos», CA-2.2, junto al campo y sin guardar); X menor que la tolerancia (aviso `warning` que no bloquea, P-1); SUPERVISOR no ve la tarjeta y por URL o petición directa recibe «Sin permiso» (CA-2.6).

### 3.3 Supervisor: mira quién está dentro (HU-7, HU-9)

1. **Presentes** → pestaña **Ahora**. Arriba están las 4 cifras y debajo la lista «En la sucursal».
2. Busca por nombre o filtra con las cifras (cada `KpiCard` lleva a su sección).
3. En **Salidas no registradas** pulsa **Corregir en Asistencia** y llega al flujo vigente con la persona y la fecha ya filtradas (CA-9.4). No hay ningún botón para marcar una salida (I-AL-4).
4. ADMIN y HR cambian de sucursal con el selector del `PageHeader` o eligen «Toda la empresa» (CA-7.6). En esa vista el pase de lista exige elegir una sucursal antes.

### 3.4 Pase de lista de evacuación (HU-10, HU-11, HU-12)

Diseñado para una persona bajo estrés, de pie, con el móvil en una mano: una decisión por toque, botones de 44 a 72 px, nada que se mueva bajo el dedo y la acción destructiva (cerrar) lejos de la zona de marcado.

1. **Inicio (≤ 2 toques desde Presentes, CA-10.1).** Toque 1: botón fijo al pie **Pase de lista de evacuación** (`Siren`). Se abre un diálogo con dos botones grandes, que hacen a la vez de elección y de confirmación. Toque 2: **Emergencia real** o **Simulacro**. El pase se abre con la lista congelada (≤ 5 s con 200 personas, CA-10.2).
2. **Marcar (1 toque por persona, CA-11.1).** Cada fila tiene un control segmentado de 3 opciones: **A salvo** · **No localizado** · **Salió antes**. La fila no se mueve al marcar. Los contadores de arriba cambian al instante y un mensaje de estado ofrece **Deshacer** durante 10 s.
3. **Buscar.** Campo fijo arriba: «Buscar por nombre». Filtra mientras se escribe (≤ 1 s con 200 personas, CA-11.3).
4. **Añadir persona** (CA-11.4) y **Entró después de iniciar** (CA-10.3) desde la lista; personal de campo y posibles salidas sin marcar en secciones plegables al final.
5. **Cerrar.** El botón **Cerrar pase** está al final de la lista, no fijo. La confirmación muestra cuántas personas quedan sin confirmar o no localizadas y sus nombres (CA-12.1). El botón por defecto es **Seguir marcando**.
6. **Registro.** Tras cerrar, se ve el registro de solo lectura con **Imprimir** y **Descargar PDF** (CA-12.4).

Caminos de error:
- Ya hay un pase abierto en la sucursal (CA-10.4): el botón del pie dice **Continuar pase de lista abierto** y abre el existente sin diálogo. Si dos personas lo inician a la vez, la segunda entra al pase ya creado con el mensaje «Ana Pérez ya inició este pase a las 10:42 a. m.».
- 0 presentes al iniciar: el diálogo lo advierte («Ahora no hay nadie presente según las marcas. Podrás añadir personas a mano») y deja iniciar.
- Sin conexión durante el pase: se sigue marcando. Una banda `info` muestra «Sin conexión. 3 cambios guardados en este teléfono; se enviarán al volver la señal» y cada fila pendiente lleva `CloudOff` + «Pendiente de envío» (P-11, Should).
- Sin conexión al iniciar: ver P-UX-7.
- Cambio simultáneo de otra persona (CA-11.5): la fila se actualiza en ≤ 10 s con «Cambiado por Ana P. a las 10:46 a. m.». Gana el último cambio y los dos quedan en el historial.
- Cierre automático a las 12 h (CA-12.5): el registro muestra la etiqueta «Cerrado automáticamente».

### 3.5 Pantalla de sucursal (HU-8)

1. Un ADMIN empareja un dispositivo de la sucursal con el flujo existente (QR u OTP) y le asigna el uso **Pantalla de presentes** (P-UX-13).
2. El dispositivo abre la pantalla S1 a pantalla completa. Se actualiza sola y no tiene acciones.
3. Si pasan más de 3 minutos sin actualizar, aparece «Sin conexión: datos de las 10:42 a. m.» (CA-8.3).

Caminos de error: dispositivo no registrado para esa sucursal → «Esta pantalla no está registrada para mostrar presentes. Pide a un administrador que la vincule»; sucursal desactivada → mensaje de `kiosk-branch-inactive.tsx`.

---

## 4. Pantallas y componentes

### T1. Barra superior: campana e indicador «Sin entrada»

```
┌──────────────────────────────────────────────────────────────────────────┐
│ Empresa › Presentes   [Buscar…  Ctrl K]   [UserRoundSearch Sin entrada · 3] [Bell 4] [Tema] [AV] │
└──────────────────────────────────────────────────────────────────────────┘
Móvil 360 px:  [Logo]                 [Buscar] [UserRoundSearch 3] [Bell 4] [Tema] [AV]
```

- **Campana (sin cambios de comportamiento):** su contador sigue siendo de **notificaciones sin leer** (ADR 039, CA-14.2 de #25c). Una alerta de entrada es **una** notificación por grupo, aunque incluya a 3 personas (CA-1.3).
- **Indicador «Sin entrada · N» (nuevo, CA-3.1):** botón `ghost` de 44 × 44 px como mínimo, `Badge` `warning` con icono `UserRoundSearch`. Cuenta **personas** con estado «Sin marcar entrada» pendiente en alertas de hoy del alcance del usuario. Solo aparece si N > 0 y las alertas están activadas. Lleva a `/admin/presentes?vista=alertas`. Etiqueta accesible: «3 personas sin marcar entrada hoy. Ver alertas». En móvil se muestran el icono y la cifra; el texto queda en `aria-label`.
  - La cifra sale del mismo cálculo que la lista de P2 (CA-3.4: 0 diferencias). Se refresca con el mismo sondeo de 30 s de `useUnreadCount` (una segunda cifra en la misma respuesta o una llamada hermana; lo decide el architect).
  - Hueco estable: el indicador ocupa un espacio reservado para que la barra no salte al aparecer (regla «Content Jumping»).
- **Banda de pase abierto:** si hay un pase de lista abierto en el alcance del usuario, debajo de la barra superior y en todas las pantallas del panel aparece un `Alert` `warning` no descartable: «[Siren] Pase de lista de evacuación abierto · Sucursal Piantini · 12 sin confirmar» + **Continuar pase**.
- **Nota de coherencia:** el indicador «En vivo» actual de la barra superior es decorativo (siempre verde, con hex `#28C76F`), lo que `MASTER.md` §9 prohíbe. Ver P-UX-11.

### N1. Notificación de alerta en el centro existente

Se muestra con el mismo componente de `notification-center.tsx`. Solo se añade la presentación del `kind`: `ABSENCE_ALERT` → icono `UserRoundSearch`, tono `warning`, prioridad `HIGH` (fijada arriba, borde ámbar mientras no se lea, como `LEAVE_EMERGENCY`).

```
┌ Centro de notificaciones ───────────────────────────────── [X] ┐
│ ┌──────────────────────────────────────────────────────────┐ │
│ │ [UserRoundSearch]  3 personas sin marcar entrada    hace 1 min │
│ │  Sucursal Piantini · turno de 8:00 a. m. · aviso de 8:15 a. m.   │
│ │  Sin leer   Prioridad alta                               │ │
│ └──────────────────────────────────────────────────────────┘ │
│ ┌──────────────────────────────────────────────────────────┐ │
│ │ [LifeBuoy] Emergencia avisada: Juan R. no podrá …  hace 20 min │ │
│ └──────────────────────────────────────────────────────────┘ │
│ 2 notificaciones sin leer          [Marcar todas como leídas]  │
└────────────────────────────────────────────────────────────────┘
```

- **Título:** «1 persona sin marcar entrada» / «N personas sin marcar entrada».
- **Cuerpo:** «[Sucursal] · turno de [hora de inicio] · aviso de [hora de evaluación]». Si los turnos del grupo empiezan a horas distintas: «turnos desde [primera hora]».
- **Sin nombres en el cuerpo de la notificación.** El texto se guarda fijo (el modelo `Notification` no se actualiza), así que nunca diría «Llegó». El estado en vivo de cada persona está en P2. Esto también prepara HU-5 (P-14: sin nombres fuera de la app).
- **Escalada (HU-6, Could):** `kind` `ABSENCE_ALERT_ESCALATED` para ADMIN y HR, icono `ClockAlert`, título «Alerta escalada: 3 personas sin marcar entrada», cuerpo «[Sucursal] · nadie la abrió en 15 min». En P2 la alerta lleva el `Badge` `warning` «Escalada».
- **Enlace:** `/admin/presentes?vista=alertas#alerta-<id>` (cumple el patrón de `safeHref`).
- Una sola notificación por grupo y destinatario. La resolución de destinatarios (SUPERVISOR de la sucursal; si no hay, ADMIN y HR; más los ADMIN y HR suscritos, P-3) la decide el architect con el patrón de `resolveLeaveRecipients`.

### P1. Presentes · pestaña «Ahora» (móvil 360 px primero)

```
Presentes ahora                       (ADMIN/HR: [Sucursal Piantini ▾])
Sucursal Piantini · Actualizado hace 12 s  [Actualizar]
[Ahora] [Alertas de hoy (3)] [Pases de lista]

┌KPI─────────────┐┌KPI──────────────────┐
│[UsersRound]     ││[UserRoundSearch]    │
│PRESENTES     24 ││ESPERADOS SIN        │
│3 en descanso    ││ENTRADA            3 │
│                 ││2 con aviso enviado  │
└─────────────────┘└─────────────────────┘
┌KPI─────────────┐┌KPI──────────────────┐
│[CalendarCheck2] ││[DoorOpen]           │
│NO ESPERADOS     ││SALIDAS NO           │
│HOY            5 ││REGISTRADAS        2 │
└─────────────────┘└─────────────────────┘

[Buscar por nombre…                          ]

EN LA SUCURSAL (24)
┌──────────────────────────────────────────────┐
│ (MG) María Gómez                    7:58 a. m.│
│      Cajera                                   │
│      [Coffee En descanso desde 10:15 a. m.]   │
├──────────────────────────────────────────────┤
│ (JR) Juan Rodríguez                 8:02 a. m.│
│      Almacén                                  │
│      [Clock Entrada pendiente de aprobación]  │
├──────────────────────────────────────────────┤
│ (LP) Luis Peña                      7:40 a. m.│
│      Seguridad · [MapPin De otra sucursal: Naco] │
│      [CloudOff Registrada sin conexión]       │
└──────────────────────────────────────────────┘

▸ ESPERADOS SIN ENTRADA (3)           → Ver alertas
▸ PERSONAL DE CAMPO CON JORNADA ABIERTA (2)
▸ EN OTRA SUCURSAL (1)
▸ SALIDAS NO REGISTRADAS (2)
▸ NO ESPERADOS HOY (5)

┌─────────────────────────────────────────────┐   ← fijo al pie, encima de
│ [Siren]  Pase de lista de evacuación        │     la barra inferior (móvil)
└─────────────────────────────────────────────┘
```

- **Cifras (CA-7.2)** con `KpiCard` existente, `grid-cols-2` en móvil y `grid-cols-4` desde `lg`. Cada una es un enlace a su sección (ancla) y no un filtro oculto. Texto de cifra `text-3xl font-semibold tabular-nums`. Sin sparkline ni delta.
  - **Presentes:** presentes en la sucursal del marcaje, incluidos los que están en descanso (glosario de la spec); hint «N en descanso». No cuenta al personal de campo (P-6) ni las salidas no registradas (HU-9). Debe coincidir con el Dashboard (CA-7.5, ver P-UX-10).
  - **Esperados sin entrada:** colaboradores esperados cuyo turno ya empezó y no tienen entrada válida; hint «N con aviso enviado». Ver P-UX-6.
  - **No esperados hoy:** permiso aprobado, vacaciones, día libre o emergencia avisada.
  - **Salidas no registradas:** según P-7 (fin de turno + 4 h; sin turno, 12 h).
- **Fila de presente** (patrón de `live-table.tsx` con tokens): avatar de iniciales `rounded-full bg-brand-soft text-brand` (con foto de perfil si existe, PR-3), nombre `font-semibold`, puesto `text-sm text-muted`, hora de entrada `tabular-nums` a la derecha, etiquetas debajo que pasan a otra línea si no caben. **Nunca** selfie, GPS ni distancia (PR-3).
- **Etiquetas de fila (CA-7.1)**, siempre con texto e icono:

| Etiqueta | Tono | Icono |
|---|---|---|
| «En descanso desde 10:15 a. m.» | `warning` | `Coffee` |
| «Entrada pendiente de aprobación» | `warning` | `Clock` |
| «Sin turno hoy» | `neutral` | `CalendarClock` |
| «Registrada sin conexión» | `info` | `CloudOff` |
| «De otra sucursal: Naco» | `info` | `MapPin` |

- **Orden:** alfabético por nombre (estable: la lista no salta cuando alguien marca). Un control `SegmentedFilter` «Nombre / Hora de entrada» permite cambiarlo.
- **Secciones plegables** (`<details>` con `<summary>` de ≥ 44 px, cerradas por defecto salvo «Esperados sin entrada» si N > 0):
  - **Esperados sin entrada:** nombre, puesto, «Turno de 8:00 a. m.», estado («Sin marcar entrada», o «Su turno empezó hace 6 min» antes de X), etiquetas «Solicitud de permiso pendiente» o «Personal de campo». Enlace **Ver alertas**.
  - **Personal de campo con jornada abierta (P-6):** igual que la fila de presente, con `HardHat` «Personal de campo». Fuera de la cifra «Presentes».
  - **En otra sucursal (PR-4):** personas de mi sucursal que marcaron en otra: «Marcó en otra sucursal: Naco · 7:59 a. m.». No se muestra nada más de esa sucursal.
  - **Salidas no registradas (HU-9):** «Entró 10:00 p. m. del 09/12 · su turno terminó 6:00 a. m.», `Badge` `neutral` `DoorOpen` «Salida no registrada». Enlace **Corregir en Asistencia** (`/admin/asistencia` filtrado). Nota fija de la sección: «Estas personas no cuentan como presentes ni entran en un pase de lista. La salida se corrige en Asistencia».
  - **No esperados hoy:** «Permiso aprobado», «Vacaciones», «Día libre» (`neutral`, `CalendarCheck2`) o «Emergencia avisada» (`warning`, `LifeBuoy`, igual que #25c). **Nunca** el motivo (PR-3).
- **Botón del pase:** `Button` `primary` `lg` (≥ 72 px), de ancho completo en móvil y fijo al pie, encima de la barra inferior y con safe-area; en escritorio, en el `PageHeader`. Variantes: con un pase abierto, «Continuar pase de lista abierto · 12 sin confirmar» (`Alert` `warning` encima); en «Toda la empresa», «Elige una sucursal para iniciar un pase» (deshabilitado con texto visible); SUPER_ADMIN no lo ve.
- **Frescura:** «Actualizado hace N s» (`tabular-nums`, `aria-live="off"`) + **Actualizar**. Si pasan más de 3 min sin actualizar: `Alert` `info` «Sin conexión: datos de las 10:42 a. m.».
- **Supervisor sin sucursal (PR-1):** `EmptyState` `UsersRound` «No tienes una sucursal asignada» y «Pide a un administrador que te asigne una para ver presentes y alertas». No muestra ninguna cifra.

### P2. Presentes · pestaña «Alertas de hoy»

```
Alertas de hoy · Sucursal Piantini            [Solo pendientes ☐]
Las alertas son informativas: no registran inasistencias ni cambian la nómina.

┌ [UserRoundSearch] Aviso de 8:15 a. m. · turnos de 8:00 a. m. ─── [Escalada] ┐
│ 3 personas · 1 llegó · 1 atendida · 1 sin marcar entrada                     │
│ ────────────────────────────────────────────────────────────────────────── │
│ (MG) María Gómez · Cajera · turno 8:00 a. m.                                 │
│      [UserRoundSearch Sin marcar entrada] [Solicitud de permiso pendiente]   │
│      [Registrar qué se hizo]                                                 │
│ ────────────────────────────────────────────────────────────────────────── │
│ (JR) Juan Rodríguez · Almacén · turno 8:00 a. m.                             │
│      [CircleCheck Llegó 8:40 a. m.]                                          │
│ ────────────────────────────────────────────────────────────────────────── │
│ (AP) Ana Pérez · Caja · turno 8:00 a. m.                                     │
│      [CircleCheck Atendida: Contactado, llega tarde] · Pedro D. 8:20 a. m.   │
│      «Viene en camino, tranque en la 27»                [Cambiar acción]     │
└──────────────────────────────────────────────────────────────────────────────┘
┌ [UserRoundSearch] Aviso de 7:15 a. m. · turnos de 7:00 a. m. ───────────────┐
│ 1 persona · 1 marcó 6:58 a. m. (registrada sin conexión)                     │
└──────────────────────────────────────────────────────────────────────────────┘
```

- Una tarjeta (`Card`) por alerta, de la más reciente a la más antigua (CA-3.1). Encabezado `h2` con sucursal (si es ADMIN/HR en «Toda la empresa»), hora de evaluación y hora de inicio de los turnos; resumen en una línea con los recuentos por estado (texto, no solo color).
- **Estados por persona (CA-3.2), siempre con texto e icono:**

| Estado | Tono | Icono | Texto |
|---|---|---|---|
| Pendiente | `warning` | `UserRoundSearch` | «Sin marcar entrada» |
| Llegó | `success` | `CircleCheck` | «Llegó 8:40 a. m.» |
| Marca a tiempo sincronizada tarde | `success` + `info` | `CircleCheck` + `CloudOff` | «Marcó 7:58 a. m.» + «Registrada sin conexión» |
| Otra sucursal | `info` | `MapPin` | «Marcó en otra sucursal: Naco» |
| Atendida | `neutral` | `CircleCheck` | «Atendida: [acción]» + quién y cuándo |
| Entrada pendiente de aprobación | `warning` | `Clock` | «Entrada pendiente de aprobación» |

- **Etiquetas secundarias:** «Solicitud de permiso pendiente» (`warning`), «Personal de campo» (`neutral`, `HardHat`), «Turno modificado después del aviso» (`info`), «Escalada» (`warning`, `ClockAlert`), «El quiosco de la sucursal está sin conexión desde las 7:40 a. m.; puede haber marcas sin enviar» (`Alert` `info` dentro de la tarjeta; solo si existen #19 o #24).
- Una persona que llegó o fue atendida deja de contar en el indicador «Sin entrada · N». La alerta **nunca** desaparece de la lista del día (queda el historial).
- **Filtro «Solo pendientes»** (casilla de 44 px): oculta las alertas sin personas pendientes. En la URL (`&pendientes=1`).
- **Texto fijo bajo el título:** «Las alertas son informativas: no registran inasistencias ni cambian la nómina» (I-AL-2).
- **Días anteriores:** fuera de alcance de la pantalla; un enlace discreto «Ver alertas de otro día» con un selector de fecha (12 meses, P-10). Ver P-UX-15.

### P3. Hoja «Registrar qué se hizo» (HU-4)

`<dialog>` como hoja inferior en móvil (`max-h-[85dvh]`, safe-area) y `Dialog` centrado en escritorio.

```
┌ Registrar qué se hizo ──────────────────────────────── [X] ┐
│ María Gómez · turno 8:00 a. m. · Sin marcar entrada          │
│                                                              │
│ ¿Qué pasó? *                                                 │
│ ( ) Contactado, llega tarde                                  │
│ ( ) Puesto cubierto por otro colaborador                     │
│ ( ) Avisó ausencia                                           │
│ ( ) No se pudo contactar                                     │
│ ( ) No correspondía la alerta                                │
│     └ ¿Por qué? * [Tenía día libre ▾]                        │
│       (Tenía día libre · Tenía permiso · Turno mal asignado ·│
│        Marcó y no se reflejó · Otro)                         │
│                                                              │
│ Nota (opcional)                                     0/300    │
│ [..........................................................] │
│                                                              │
│ Queda solo como constancia: no crea marcajes, permisos ni    │
│ cambios de nómina.                                           │
│                                 [Cancelar]  [Guardar]        │
└──────────────────────────────────────────────────────────────┘
```

- `radiogroup` con opciones de ≥ 44 px, sin valor por defecto. Si no se elige, al pulsar **Guardar** aparece junto al grupo el error «Elige qué pasó».
- «No correspondía la alerta» muestra el `Select` obligatorio de motivo (CA-4.4); el error es «Elige el motivo».
- Bajo «Avisó ausencia», ayuda: «Esto no aprueba un permiso. Si la persona quiere justificarlo, puede avisar una emergencia o pedir un permiso». Si el usuario puede hacerlo, un enlace **Registrar emergencia en su nombre** abre el flujo A4 de #25c (no lo crea esta hoja: CA-4.3, I-AL-1).
- «Cambiar acción» abre la misma hoja con la acción vigente y muestra debajo el historial: «20/12 8:20 a. m. · Pedro Díaz · Contactado, llega tarde» (CA-4.2).
- Éxito: se cierra, `role="status"` «Acción guardada para María Gómez» y el foco vuelve al botón de la fila.

### K1. Configuración → Asistencia y Tolerancia → tarjeta «Alertas de personas sin entrada» (HU-2)

Editable por ADMIN y HR (y SUPER_ADMIN dentro de una empresa); SUPERVISOR no la ve.

```
┌ Alertas de personas sin entrada ──────────────────────────────────┐
│ Avisa al supervisor de la sucursal si alguien no marcó entrada.    │
│ Si la sucursal no tiene supervisor, avisa a administración y       │
│ Gestión Humana. Es informativo: no cambia la asistencia ni la      │
│ nómina.                                                            │
│                                                                    │
│ Alertas activadas                                    [■■■ Sí ]     │
│                                                                    │
│ Avisar a los [ 15 ] minutos del inicio del turno                   │
│ Entre 5 y 120 minutos. Los turnos que ya empezaron conservan el    │
│ valor anterior.                                                    │
│ [!] La tolerancia de tardanza es de 20 min: el aviso llegará antes │  ← solo si X < tolerancia
│     de que termine. Puedes guardarlo así.                          │
│                                                                    │
│ ── Escalado (opcional) ──────────────────────────────────────────  │
│ [ ] Si nadie abre la alerta en [ 15 ] min, avisar también a        │
│     administración y Gestión Humana                                │
│                                                                    │
│ ── Por sucursal (opcional) ──────────────────────────────────────  │
│ Sucursal          Minutos                                          │
│ Piantini          [Igual que la empresa ▾]                         │
│ Naco              [ 30 ]   [Quitar]                                │
│                                                                    │
│ ── Tus avisos ───────────────────────────────────────────────────  │
│ Recibir también las alertas de: [Piantini ×] [Naco ×] [+ Sucursal] │
│                                                                    │
│ Último cambio: 02/12/2026 · Ana Pérez (HR) · de 10 a 15 min         │
│                                          [ Guardar cambios ]        │
└────────────────────────────────────────────────────────────────────┘
```

- Campo numérico con `inputmode="numeric"`, etiqueta visible y error junto al campo (CA-2.2). No se usa un control deslizante: el valor exacto importa y en móvil se escribe más rápido.
- **Alertas apagadas:** los campos siguen visibles pero deshabilitados (tokens de deshabilitado, sin `opacity`), con el texto «Con las alertas apagadas, la vista de presentes sigue funcionando» (CA-2.4). Apagarlas pide confirmación: «¿Apagar las alertas? Los supervisores dejarán de recibir avisos de personas sin entrada» + **Apagar alertas** / **Cancelar**.
- **Escalado** (Could, P-13) y **Por sucursal** (Could, CA-2.5): se ocultan por completo si no se construyen en esta iteración. Nunca se muestran controles sin backend (`MASTER.md` §9).
- **Tus avisos** (P-3): preferencia personal de ADMIN/HR, independiente de la configuración de empresa. Se guarda con su propio botón o con el botón general (a decidir por el architect).
- Bitácora: la línea «Último cambio» con valor anterior y nuevo (CA-2.1, CA-14.1).

### S1. Pantalla de presentes de la sucursal (HU-8, Should)

Pantalla horizontal (televisor o tableta), a distancia de 2-4 m, sin interacción.

```
┌──────────────────────────────────────────────────────────────────────────┐
│ Sucursal Piantini                              Presentes en la sucursal   │
│ Martes 10/12 · 10:47 a. m.                                         24     │
├──────────────────────────────────────────────────────────────────────────┤
│ Ana P.          Caja       │ Juan R.        Almacén   │ Luis P.   Seguridad │
│ Carla M.        Caja       │ Karla S.       Cocina    │ María G.  Caja      │
│ …                          │ …                        │ …                   │
├──────────────────────────────────────────────────────────────────────────┤
│ Actualizado hace 20 s                         Página 1 de 2  [Pausar]     │
└──────────────────────────────────────────────────────────────────────────┘
```

- **Datos (P-8):** nombre + inicial del apellido, puesto y total. Sin horas, etiquetas, fotos ni secciones aparte (el personal de campo y las salidas no registradas no aparecen).
- Tipografía grande: nombres `text-2xl font-semibold`, total `text-3xl`→ hasta `6xl` en pantallas anchas, columnas por `@container` (1 a 4). Orden alfabético.
- Más personas de las que caben: páginas que avanzan cada 15 s, con «Página 1 de 2» y el botón **Pausar** (WCAG 2.2.2). Ver P-UX-5.
- **Frescura (CA-8.3):** «Actualizado hace N s»; si pasan más de 3 min, la barra inferior cambia a `Alert` `warning` «Sin conexión: datos de las 10:42 a. m.» y el total se muestra con el sufijo «(10:42 a. m.)».
- Tema: sigue los tokens; recomendado el tema oscuro fijo para pantallas encendidas todo el día (contraste ya verificado en `contrast.test.ts`).
- No muestra el pase de lista. Si hay uno abierto, solo una línea: «Pase de lista de evacuación en curso: acude al punto de reunión».

### E1. Diálogo de inicio del pase (CA-10.1, ≤ 2 toques)

```
┌ Pase de lista de evacuación ───────────────────────── [X] ┐
│ Sucursal Piantini · 24 personas presentes ahora            │
│ La lista se congela al empezar. Las marcas posteriores     │
│ no la cambian.                                             │
│ ┌────────────────────────────────────────────────────────┐ │
│ │ [Siren]  Emergencia real                               │ │  ← Button primary lg (≥72 px)
│ └────────────────────────────────────────────────────────┘ │
│ ┌────────────────────────────────────────────────────────┐ │
│ │ [ClipboardCheck]  Simulacro                            │ │  ← Button secondary lg
│ └────────────────────────────────────────────────────────┘ │
│                                         [Cancelar]         │
└────────────────────────────────────────────────────────────┘
```

- Cada botón inicia el pase al tocarlo: la elección es la confirmación. El foco inicial va al título del diálogo, no a un botón, para que un Enter accidental no inicie nada.
- Durante la creación, el botón pulsado muestra `loading` «Preparando la lista…»; los demás quedan deshabilitados.
- Resultado: se abre E2 y se anuncia «Pase de lista iniciado: 24 personas por confirmar».

### E2. Pase abierto (pantalla de foco, móvil una mano)

```
┌──────────────────────────────────────────────┐ ← fijo arriba
│ [‹ Salir]  Emergencia real · Piantini        │
│ Iniciado 10:42 a. m. · 6 min   [CloudOff Sin conexión] │
│ ┌─────────┐┌─────────┐┌────────┐┌─────────┐  │
│ │Sin conf.││No local.││A salvo ││Salió    │  │ ← botones-filtro (aria-pressed)
│ │   12    ││    1    ││   10   ││antes  1 │  │
│ └─────────┘└─────────┘└────────┘└─────────┘  │
│ [Buscar por nombre…                       ]  │
└──────────────────────────────────────────────┘
[Info] Entró después de iniciar el pase: 2 personas   [Ver y añadir]

┌──────────────────────────────────────────────┐
│ (MG) María Gómez                 Sin confirmar│
│      Cajera · [Coffee En descanso]           │
│ ┌────────────┬──────────────┬─────────────┐  │
│ │[ShieldCheck]│ No localizado│ Salió antes │  │ ← radiogroup segmentado,
│ │  A salvo   │              │             │  │   cada opción ≥ 48 px de alto
│ └────────────┴──────────────┴─────────────┘  │
├──────────────────────────────────────────────┤
│ (JR) Juan Rodríguez                   A salvo │
│      Almacén · 10:44 a. m. · Ana P.          │
│ ┌────────────┬──────────────┬─────────────┐  │
│ │ ● A salvo  │ No localizado│ Salió antes │  │
│ └────────────┴──────────────┴─────────────┘  │
└──────────────────────────────────────────────┘
…
[UserPlus Añadir persona que no está en la lista]
▸ PERSONAL DE CAMPO CON JORNADA ABIERTA (2)   (cada uno con [Añadir al pase])
▸ POSIBLE SALIDA SIN MARCAR (2)               (consultable; [Añadir al pase])
──────────────────────────────────────────────
[Cerrar pase]                                  ← al final, no fijo
```

- **Encabezado fijo**, con 4 contadores que funcionan como filtros (`aria-pressed`, ≥ 44 px). El orden es fijo: Sin confirmar, No localizado, A salvo, Salió antes (CA-11.2). Por defecto no hay filtro activo y la lista se ordena con «Sin confirmar» y «No localizado» primero, y dentro de cada grupo por nombre.
- **La fila no se mueve al marcar.** El orden se recalcula solo al cambiar de filtro, al buscar o al pulsar **Reordenar** (aparece cuando el orden quedó desfasado). Así el dedo no toca a otra persona por un salto de la lista.
- **Control por fila:** `radiogroup` con `aria-label="Estado de María Gómez"`, 3 opciones de ancho igual. Cada una mide al menos 48 px de alto y hay 8 px entre filas. Texto siempre visible e icono en la opción elegida (`ShieldCheck` A salvo, `UserRoundSearch` No localizado, `DoorOpen` Salió antes). Estado de la fila como texto a la derecha del nombre.
  - **Deshacer:** tras cada cambio, una barra de estado (`role="status"`, encima del borde inferior) con «María Gómez: A salvo» + **Deshacer** durante 10 s. Deshacer devuelve al estado anterior y también queda en el historial.
  - **Volver a «Sin confirmar»:** pulsar de nuevo la opción elegida no hace nada (para evitar toques dobles). Para corregir se usa **Deshacer** o otra opción. Ver P-UX-16.
- **Tonos de estado:** Sin confirmar `neutral`; No localizado `error` (es el único caso donde se necesita la máxima atención: hay que buscar a una persona, y no tiene efecto laboral, CA-12.6); A salvo `success`; Salió antes `info`; Añadido en el punto de reunión `info` (`UserPlus`).
- **Etiquetas de fila heredadas del momento del inicio:** «En descanso», «Entrada pendiente de aprobación», «De otra sucursal: Naco». Sin horas de entrada para no cargar la lectura.
- **Búsqueda:** `type="search"`, `enterkeyhint="search"`, filtra por nombre y apellidos sin tildes ni mayúsculas. Sin resultados: «No hay nadie con "Jos" en esta lista» + **Añadir persona que no está en la lista**.
- **Aviso «Entró después de iniciar el pase» (CA-10.3):** `Alert` `info` actualizado en vivo; **Ver y añadir** abre una hoja con esas personas y un botón **Añadir** por cada una (y **Añadir todas**).
- **Otros marcadores:** junto al encabezado, «También marcando: Ana P.» si hay otro usuario activo en el pase. Las filas cambiadas por otra persona muestran «Ana P. · 10:46 a. m.».
- **Salir:** **‹ Salir** vuelve a Presentes; el pase sigue abierto (no se cierra al salir) y la banda de T1 lo recuerda.
- **Pantalla encendida:** mientras el pase está abierto en primer plano, la pantalla no debe apagarse (ver P-UX-14).

### E3. Añadir persona (CA-11.4)

Hoja con combobox accesible (`role="combobox"`, flechas, Enter): «Buscar en la sucursal». Debajo, un enlace **Buscar en toda la empresa**: el resultado muestra solo nombre y puesto (ver P-UX-9). Al elegir:

- Queda en la lista con el estado «Añadido en el punto de reunión» y las 3 opciones disponibles para marcarlo.
- Texto fijo en la hoja: «Añadirla aquí no registra su entrada».
- Si ya está en la lista: «María Gómez ya está en la lista» + **Ir a su fila**.

### E4. Cerrar el pase (CA-12.1)

```
┌ ¿Cerrar el pase de lista? ──────────────────────────────┐
│ Quedan 3 personas sin confirmar y 1 no localizada:       │
│ • María Gómez (sin confirmar)                            │
│ • Pedro Díaz (no localizado)                             │
│ • …                                                      │
│ Al cerrarlo, el registro queda tal como está y no se     │
│ podrá cambiar.                                           │
│                       [Seguir marcando] [Cerrar pase]    │
└──────────────────────────────────────────────────────────┘
```

- **Seguir marcando** es primario y recibe el foco; **Cerrar pase** es `secondary`. Si todas las personas tienen estado: «Todas las personas tienen estado. ¿Cerrar el pase?».
- Con cambios pendientes de envío sin conexión, **Cerrar pase** queda deshabilitado con el texto «Espera a que se envíen 3 cambios guardados en este teléfono».

### E5. Registro cerrado e impresión (CA-12.2 a CA-12.4)

Pantalla de solo lectura `/admin/presentes/pases/[id]`:

```
Pase de lista · Simulacro · Sucursal Piantini        [Printer Imprimir] [Descargar PDF]
[Badge neutral: Cerrado]  o  [Badge info: Cerrado automáticamente]
Inicio 10:42 a. m. · Cierre 10:58 a. m. · Duración 16 min
Hasta la última confirmación: 9 min
Inició: Pedro Díaz (supervisor) · Cerró: Ana Pérez (HR)
A salvo 30 · No localizado 0 · Salió antes 1 · Añadidos 1 · Sin confirmar 0

┌Nombre──────────┬Puesto───┬Estado final───┬Hora──────┬Marcó──────┐
│ María Gómez    │ Cajera  │ A salvo       │10:44 a.m.│ Ana P.     │ [▸ Historial]
└────────────────┴─────────┴───────────────┴──────────┴────────────┘
```

- `DenseTable` desde 640 px y tarjetas por debajo. **Historial** se despliega por persona: cada cambio con hora y usuario, incluidos los conflictos («Ana P. 10:46 → No localizado; Pedro D. 10:47 → A salvo»).
- Sin botones de editar ni borrar (CA-12.3).
- **Formato imprimible / PDF** (carta vertical, 1 página por cada 50 personas): encabezado con empresa, sucursal, tipo, inicio, cierre, duración, quién inició y cerró, y los totales. Tabla `#`, Nombre, Puesto, Estado final, Hora, Marcado por. El estado va en texto y no en color (impresión en blanco y negro). Pie: «Registro nº N · Generado el DD/MM/AAAA h:mm a. m. por [usuario] · Página 1 de 2». Opcional: línea «Responsable: ____» (P-UX-8). La consulta y la descarga quedan en la bitácora (PR-6).

### E6. Pestaña «Pases de lista» e historial (HU-13, Could)

```
[Pase abierto: Emergencia real · Piantini · 10:42 a. m. · 12 sin confirmar → Continuar]
Filtros: [Sucursal ▾] [Tipo: Todos | Emergencia real | Simulacro] [Desde – Hasta]

┌Fecha──────┬Sucursal─┬Tipo──────────┬Personas┬Hasta última confirmación┬Resultado──────────────┐
│10/12 10:42│Piantini │[Simulacro]   │ 32     │ 9 min                    │31 a salvo · 1 salió   │ [Ver]
│02/12 15:10│Naco     │[Emergencia]  │ 18     │ 6 min                    │17 a salvo · 1 no loc. │ [Ver]
└───────────┴─────────┴──────────────┴────────┴──────────────────────────┴───────────────────────┘
```

- Duración según CA-13.1. En simulacros, `BentoCard` opcional con barras de `recharts` (eje X: fecha; Y: minutos hasta la última confirmación; línea de referencia en 10 min de M-8) y **Ver datos en tabla** debajo.
- SUPERVISOR: solo su sucursal, sin selector.

---

## 5. Especificación de componentes ricos y textos exactos

### 5.1 Tarjetas de cifra (`KpiCard` existente, sin delta)

| Cifra | Icono (recuadro `rounded-md bg-*-soft`) | Tono | Hint | Enlace |
|---|---|---|---|---|
| Presentes | `UsersRound` | `success` | «N en descanso» | `#en-la-sucursal` |
| Esperados sin entrada | `UserRoundSearch` | `warning` | «N con aviso enviado» | `#esperados` |
| No esperados hoy | `CalendarCheck2` | `neutral` | «Permisos, vacaciones y libres» | `#no-esperados` |
| Salidas no registradas | `DoorOpen` | `neutral` | «Se corrigen en Asistencia» | `#salidas` |

Nota: `KpiCard` del Dashboard usa nombres de tono propios (`emerald`, `amber`…). El architect decide si se mapean a los tonos de `tones.ts`; esta pantalla no introduce tonos nuevos.

### 5.2 Fila de persona (presentes, alertas y pase)

Avatar de iniciales `size-10 rounded-full bg-brand-soft text-brand` (foto de perfil si existe), nombre `text-base font-semibold` (`text-lg` en el pase), subtítulo `text-sm text-muted` (puesto · turno), hora `tabular-nums`, etiquetas `Badge` que pasan a otra línea si no caben (regla «Chip Collection Reflow») y no se cortan («Compact Label Overflow»). Un solo componente con 3 variantes (`presente`, `alerta`, `pase`); lo compone frontend con `Card` y tokens.

### 5.3 Control segmentado de estado del pase

`radiogroup` de 3 opciones, ancho completo, alto ≥ 48 px. La opción elegida tiene fondo del tono, borde de 2 px e icono. Las otras: `bg-surface`, borde `--input` (≥ 3:1). Las flechas mueven entre opciones; Espacio elige. Es un componente nuevo de composición, no una librería.

### 5.4 Textos de la interfaz (exactos)

| Lugar | Texto |
|---|---|
| Módulo (sidebar) | «Presentes» |
| Título de página | «Presentes ahora» |
| Pestañas | «Ahora» · «Alertas de hoy» · «Pases de lista» |
| Indicador barra superior | «Sin entrada · N»; `aria-label` «N personas sin marcar entrada hoy. Ver alertas» |
| Estado pendiente | «Sin marcar entrada» |
| Antes de X | «Su turno empezó hace N min» |
| Llegó | «Llegó 8:40 a. m.» |
| Marca diferida | «Marcó 7:58 a. m.» + «Registrada sin conexión» |
| Otra sucursal (para A) | «Marcó en otra sucursal: Naco» |
| Otra sucursal (para B) | «De otra sucursal: Piantini» |
| Salida olvidada | «Salida no registrada» |
| Sección del pase | «Posible salida sin marcar» |
| No esperados | «Permiso aprobado» · «Vacaciones» · «Día libre» · «Emergencia avisada» |
| Turno cambiado | «Turno modificado después del aviso» |
| Nota de alertas | «Las alertas son informativas: no registran inasistencias ni cambian la nómina» |
| Hoja de acción | «Queda solo como constancia: no crea marcajes, permisos ni cambios de nómina» |
| Añadir en el pase | «Añadirla aquí no registra su entrada» |
| Estados del pase | «Sin confirmar» · «A salvo» · «No localizado» · «Salió antes (confirmado)» · «Añadido en el punto de reunión» |
| Banda de pase abierto | «Pase de lista de evacuación abierto · [Sucursal] · N sin confirmar» |

**Control de I-AL-3:** ningún texto de este documento usa «falta», «penalización», «descuento», «sanción» ni «amonestación». QA puede comprobarlo con una búsqueda sobre los textos de la feature (incluido el texto de Asistencia «Falta la salida», que **no** se reutiliza aquí; ver P-UX-17).

### 5.5 Notificaciones dentro de la app

| `kind` (propuesta) | Título | Cuerpo | Icono / tono / prioridad |
|---|---|---|---|
| `ABSENCE_ALERT` | «N personas sin marcar entrada» | «[Sucursal] · turno de [hora] · aviso de [hora]» | `UserRoundSearch` / `warning` / `HIGH` |
| `ABSENCE_ALERT_ESCALATED` (Could) | «Alerta escalada: N personas sin marcar entrada» | «[Sucursal] · nadie la abrió en [Y] min» | `ClockAlert` / `warning` / `HIGH` |
| `EVACUATION_STARTED` (P-UX-4) | «Pase de lista de evacuación iniciado» o «Simulacro de evacuación iniciado» | «[Sucursal] · lo inició [nombre] a las [hora]» | `Siren` / `warning` / `HIGH` |

### 5.6 Canales externos (HU-5, Could, solo textos para #14)

«CheckIn: 3 personas sin marcar entrada en [Sucursal]. Ábrelo en el panel.» Sin nombres (P-14) y con un enlace al panel con sesión.

---

## 6. Estados de UI

| Pantalla | Carga | Vacío | Error | Éxito | Deshabilitado | Sin conexión |
|---|---|---|---|---|---|---|
| T1 Indicador y campana | Hueco reservado; sin cifra hasta la primera respuesta | Indicador oculto con N = 0 | Conserva el último valor (como `useUnreadCount`) | — | Oculto si las alertas están apagadas o el rol no recibe alertas | Último valor |
| N1 Notificación | `Spinner` del centro | «Todo al día» (existente) | `ErrorAlert` existente + **Reintentar** | Marcada como leída al abrir | — | — |
| P1 Ahora | Esqueleto de 4 cifras + 6 filas (alto fijo, sin saltos) | «Nadie ha marcado entrada todavía en esta sucursal» (`UsersRound`); con búsqueda: «No hay nadie con "[texto]" entre los presentes» + **Limpiar búsqueda**; supervisor sin sucursal: §P1 | `ErrorAlert` «No pudimos cargar los presentes» + **Reintentar** | `role="status"` solo al cambiar una cifra: «Presentes: 25» | Botón del pase en «Toda la empresa» o sin permiso, con el motivo visible | Lista de las HH:MM con `Alert` `info`; el botón del pase sigue activo (P-UX-7) |
| P2 Alertas de hoy | Esqueleto de 2 tarjetas | «Hoy no hay alertas. Todas las personas esperadas marcaron entrada a tiempo» (`CircleCheck`); alertas apagadas: «Las alertas están apagadas para tu empresa» + (ADMIN/HR) **Ir a configuración** | `ErrorAlert` + **Reintentar** | «Acción guardada para [nombre]» | **Registrar qué se hizo** deshabilitado sin conexión, con el texto visible | Última lista + aviso; acciones en pausa |
| P3 Hoja de acción | **Guardar** con `loading` «Guardando…» | — | Junto al campo; conflicto con `Alert` + **Entendido** | Cierra y anuncia | — | No se abre (botón deshabilitado) |
| K1 Configuración | Esqueleto del formulario | — | Junto al campo; guardado fallido con `Alert` `error` | «Guardado. Se aplica a los turnos que empiecen desde ahora» | Campos deshabilitados con las alertas apagadas; SUPERVISOR sin tarjeta | **Guardar** deshabilitado con «Necesitas conexión para guardar» |
| S1 Pantalla de sucursal | Logo + «Cargando presentes…» | «Ahora no hay nadie presente en la sucursal» | Tras 3 min sin datos: «Sin conexión: datos de las HH:MM» | — | Dispositivo no registrado: mensaje de §3.5 | Igual que error |
| E1 Inicio | Botón con `loading` «Preparando la lista…» | 0 presentes: aviso que deja iniciar | «No pudimos iniciar el pase. Inténtalo de nuevo» + **Reintentar** (el diálogo no se cierra) | Abre E2 y anuncia | Sin permiso o sin sucursal elegida | P-UX-7 |
| E2 Pase abierto | Esqueleto de 8 filas (≤ 5 s) | Búsqueda sin resultados con **Añadir persona**; lista vacía: «La lista empezó vacía. Añade a las personas que lleguen al punto de reunión» | Fallo al enviar un cambio: la fila muestra «No se envió» + **Reintentar**; nunca se pierde el cambio | Barra «[Nombre]: A salvo» + **Deshacer** | Pase cerrado por otra persona: todo en solo lectura + `Alert` «Ana Pérez cerró este pase a las 10:58 a. m.» + **Ver registro** | Banda `info` con el número de cambios guardados; `CloudOff` «Pendiente de envío» por fila |
| E3 Añadir persona | «Buscando…» | «No hay nadie con ese nombre en tu sucursal» + **Buscar en toda la empresa** | Junto al campo | «[Nombre] añadida al pase» | — | Solo personas de la última lista cargada de la sucursal |
| E4 Cierre | **Cerrar pase** con `loading` | — | «No pudimos cerrar el pase» + **Reintentar** | Abre E5 y anuncia «Pase cerrado» | Con cambios sin enviar (§E4) | Deshabilitado con el motivo |
| E5 Registro | Esqueleto | — | «No encontramos este registro» + volver | Descarga iniciada (`role="status"`) | — | Imprimir funciona con lo cargado; PDF deshabilitado con motivo |
| E6 Historial | Esqueleto de tabla | «Aún no hay pases de lista en esta sucursal» + (si puede) **Iniciar un simulacro**; con filtros: «Ningún pase coincide» + **Limpiar filtros** | `ErrorAlert` + **Reintentar** | — | — | Última lista + aviso |

---

## 7. Design system aplicado

- **Fuente:** `D:/EquipoDev-Memoria/GeboArt.Dev/Proyectos/CheckIn/MASTER.md`. No hay override de página. Diales: densidad 8 en `/admin/presentes`, 5 en el pase (E2, filas más altas para uso bajo estrés) y 3 en la pantalla de sucursal; variance 3; motion 2.
- **Color:** `bg-bg`, `bg-surface`, `bg-surface-muted`, `text-fg`, `text-muted`, `border-border`, `border-input`, `bg-brand`/`text-brand-contrast`, `bg-brand-soft`, `outline-ring`; tonos `success`, `warning`, `error`, `info`, `neutral` de `tones.ts`. Sin hex ni `dark:`. **Ningún par de color nuevo**: no hace falta tocar `contrast.test.ts`.
- **Tipografía:** Hanken Grotesk; título de página `text-2xl font-extrabold`; título de tarjeta `text-lg font-bold`; cuerpo `text-base`; secundario `text-sm`; etiqueta de cifra `text-xs uppercase tracking-wide`; cifras `text-3xl font-semibold`; nombres en el pase `text-lg font-semibold`; pantalla de sucursal `text-2xl` a `text-6xl`. `tabular-nums` en horas, cifras, contadores y duraciones. Hora con `formatTime` (12 h, «a. m. / p. m.») y zona `America/Santo_Domingo`.
- **Forma:** campos y botones `rounded-md`; tarjetas, hojas y diálogos `rounded-lg`; botones grandes del inicio del pase `rounded-xl` (como los de marcaje); badges y avatares `rounded-full`.
- **Sombra:** `shadow-card` en tarjetas; en oscuro, borde.
- **Espaciado:** panel `space-y-6` entre bloques, `gap-4` entre cifras, `p-4`/`p-5` en tarjetas; filas del pase `py-3` con 8 px entre filas y entre opciones.
- **Nota:** la barra superior, `live-table.tsx` y `KpiCard` del Dashboard aún usan hex (`#28C76F`) y clases fuera de tokens (`text-[10px]`, `text-[11px]`) que `MASTER.md` prohíbe (texto < 12 px). Las piezas nuevas no los copian.

---

## 8. Checklist de accesibilidad WCAG 2.1 AA

- [ ] **Contraste ≥ 4.5:1** en todo el texto con los pares de `MASTER.md` §1, ya verificados por `contrast.test.ts` (incluido `warning` `#8A4B00` sobre `#FDF1DC`); bordes de controles y foco ≥ 3:1 (`--input`, `--ring`). Pantalla de sucursal verificada en el tema que se fije.
- [ ] **Objetivos ≥ 44 × 44 px**: indicador de la barra superior, filtros, casillas, `<summary>` de las secciones, botones de fila. En el pase, opciones de ≥ 48 px de alto con 8 px entre ellas; inicio del pase con botones `lg` (≥ 72 px).
- [ ] **Foco visible** `:focus-visible` (2 px `--ring`, separación de 2 px) en filas, opciones del `radiogroup`, contadores-filtro y botones. `scroll-padding-top` y `scroll-padding-bottom` para que el encabezado fijo del pase, la barra del deshacer, el botón fijo del pase y la barra inferior no tapen el foco (2.4.11).
- [ ] **Teclado:** Tab en orden visual; flechas dentro de cada `radiogroup` y de los `Tabs`; Enter/Espacio para activar; Escape cierra hojas y diálogos y devuelve el foco al control que los abrió. En E1 el foco inicial va al título y no a un botón. En E4 el foco inicial va a **Seguir marcando**.
- [ ] **Estado nunca solo por color:** cada estado lleva texto e icono, la fila del pase muestra su estado como texto y el impreso funciona en blanco y negro.
- [ ] **Anuncios asíncronos (regla «Contextual Live Badge Updates»):** un único `role="status"` por zona con frases completas («Presentes: 25», «María Gómez: A salvo»). La lista en vivo no anuncia cada marca y «Actualizado hace N s» no es región viva. El indicador de la barra superior cambia su `aria-label`, sin anunciar números sueltos.
- [ ] **Sin saltos de contenido:** hueco reservado para el indicador; las filas del pase no se reordenan al marcar; esqueletos de alto fijo.
- [ ] **Tiempo:** el **Deshacer** de 10 s es una ayuda; corregir también se puede con las otras opciones de la fila sin límite de tiempo (2.2.1). En la pantalla de sucursal, las páginas que avanzan tienen **Pausar** (2.2.2).
- [ ] **Formularios:** etiqueta visible, `aria-describedby` para ayudas y contador, `aria-invalid` y error junto al campo con `role="alert"`.
- [ ] **Zoom 200 % y 360 px:** sin desplazamiento horizontal de página; las etiquetas pasan a otra línea; el encabezado fijo del pase no supera el 40 % del alto de la pantalla (si lo supera, deja de ser fijo).
- [ ] **Movimiento reducido:** sin animaciones de pulso en «En vivo» ni en los contadores; con `prefers-reduced-motion` las páginas de S1 cambian sin transición.
- [ ] **Uso con una mano bajo estrés:** acciones frecuentes en la mitad inferior (botón del pase, opciones de fila); la acción irreversible (cerrar) lejos de la zona de marcado y con confirmación.
- [ ] **Estructura:** `h1` por página, `h2` por sección y por alerta; listas como `<ul>`; la tabla del registro con `<caption>` y `scope`.

---

## 9. Responsive

| Ancho | Presentes (P1-P3) | Pase (E1-E5) | Configuración (K1) | Pantalla (S1) |
|---|---|---|---|---|
| 360-639 px | Barra superior de 56 px + barra inferior; cifras en `grid-cols-2`; lista de tarjetas; botón del pase fijo al pie; hojas inferiores `max-h-[85dvh]` | Pantalla de foco sin barra inferior; encabezado fijo compacto (contadores en una fila de 4, con texto de 2 líneas); filas de una columna | Una columna; tabla por sucursal en tarjetas | No aplica (horizontal) |
| 640-1023 px | Cifras en `grid-cols-4`; lista en `DenseTable` si cabe | Igual, centrado `max-w-2xl` | Dos columnas en los campos | 2 columnas de nombres |
| ≥ 1024 px | Sidebar de 240 px; botón del pase en el `PageHeader`; alertas en una columna `max-w-4xl` | Igual, centrado; sidebar visible | Como la pestaña actual | 3-4 columnas por `@container` |

Nunca se esconde un dato al bajar de ancho: en tarjetas aparecen las mismas etiquetas, horas y estados que en la tabla.

---

## 10. Decisiones visuales para README

1. **Alertas dentro del centro de notificaciones.** Las alertas de personas sin entrada llegan a la campana existente como avisos prioritarios, y un indicador «Sin entrada · N» junto a ella muestra cuántas personas siguen pendientes.
2. **Ámbar, no rojo, para «Sin marcar entrada».** La alerta es informativa y no prueba una inasistencia, así que usa el tono de aviso; el rojo queda para errores y para «No localizado» en una evacuación.
3. **Presentes con 4 cifras y secciones aparte.** Presentes, esperados sin entrada, no esperados hoy y salidas no registradas; el personal de campo y las salidas olvidadas nunca inflan la cifra de presentes.
4. **Pase de evacuación en 2 toques y para una mano.** Un botón fijo y la elección «Emergencia real» o «Simulacro» abren la lista congelada; cada persona se marca con un toque y la lista no se mueve bajo el dedo.
5. **Registro cerrado imprimible.** El pase cerrado no se edita y se imprime en carta, 50 personas por página, con los estados en texto.
6. **Sin lenguaje de sanción.** Ningún texto usa «falta», «descuento», «sanción» ni «amonestación», y las acciones dejan constancia sin tocar marcajes ni nómina.

---

## 11. Necesidades de datos para el arquitecto (sin contratos)

- **T1:** número de personas con estado «Sin marcar entrada» pendiente hoy en el alcance del usuario (mismo cálculo que P2) y si hay un pase abierto en su alcance (sucursal, tipo, sin confirmar). Mejor en la misma cadencia de 30 s que el contador de no leídas.
- **N1:** notificaciones `ABSENCE_ALERT` con sucursal, hora de evaluación, hora de inicio de los turnos y número de personas; destinatarios según §5 de la spec y las suscripciones de ADMIN/HR; `entityId` de la alerta para el enlace.
- **P1:** por sucursal y momento: presentes (incluidos los que están en descanso), con nombre, foto de perfil si existe, puesto, hora de entrada, si la entrada está pendiente de aprobación, si fue diferida, sucursal del marcaje frente a la sucursal del colaborador, si tiene turno hoy y si es personal de campo; esperados sin entrada con turno, minutos desde el inicio, si ya tienen alerta y etiquetas (`alertEligibility`); no esperados hoy con categoría (permiso, vacaciones, libre, emergencia), sin motivo; salidas no registradas con hora de entrada y fin de turno; hora del servidor de la última actualización. ADMIN/HR: lista de sucursales y total de empresa.
- **P2:** alertas del día (y de una fecha elegida, 12 meses) con personas, estado vivo de cada una (llegó a las…, diferida, otra sucursal, entrada pendiente, atendida), acción vigente e historial (usuario, hora, motivo, nota), etiquetas (permiso pendiente, campo, turno modificado, escalada, quiosco sin conexión si existe #19/#24).
- **P3:** catálogo de acciones y motivos (P-12, CA-4.4); versión de la acción para detectar conflictos.
- **K1:** valor vigente de X, activación, tolerancia de tardanza vigente (para el aviso), Y y su activación (Could), valores por sucursal (Could), suscripciones del usuario y último cambio de la bitácora.
- **S1:** sucursal del dispositivo registrado, lista de nombre + inicial + puesto de los presentes y total, hora de la última actualización.
- **E1/E2:** presentes congelados al inicio con etiquetas; estado, hora y usuario de cada persona; quién más está marcando; personas que entraron después del inicio; personal de campo con jornada abierta y posibles salidas sin marcar (consultables); búsqueda de personas de la sucursal y, si se aprueba, de la empresa (solo nombre y puesto); versión por fila para la regla «gana el último».
- **E5/E6:** registro completo con totales, duración, tiempo hasta la última confirmación, historial por persona, quién inició y cerró, cierre automático; lista filtrable por sucursal, tipo y fechas.

---

## 12. Trazabilidad

| Comando `search.py` (ui-ux-pro-max) | Resultado elegido |
|---|---|
| `"emergency checklist mobile" --domain ux -n 3` | Mobile Keyboards (`inputmode`) → campos numéricos de K1; Mobile First → P1 y E2 se diseñan desde 360 px; Pull to Refresh (`overscroll-behavior: contain`) → en E2, para evitar una recarga accidental del pase |
| `"notification badge count" --domain ux -n 3` | Contextual Live Badge Updates → `aria-label` del indicador y un solo `role="status"` con frases completas; Compact Label Overflow → badges que no se cortan |
| `"real-time live update" --domain ux -n 3` | Content Jumping → hueco reservado en la barra superior, esqueletos de alto fijo y filas del pase que no se reordenan al marcar |
| `"one-handed thumb reach" --domain ux -n 3` | Sin coincidencia directa (devolvió Bulk Actions, Redundant Entry, Compact Label Overflow). **Fallback sin coincidencia** para el alcance del pulgar: se aplica la directiva de uso con una mano del encargo (acciones en la mitad inferior, cierre lejos de la zona de marcado) |
| `"touch target spacing" --domain ux -n 2` | Touch Spacing (8 px) + Touch Target Size → §8 |
| `"search filter list" --domain ux -n 2` | No Results (mensaje con sugerencia) → búsqueda del pase con **Añadir persona**; Autocomplete → filtrado mientras se escribe |
| `"confirmation dialog" --domain ux -n 2` | Confirmation Dialogs + Confirmation Messages → E4 y apagar alertas; mensaje breve de éxito |
| `"offline sync status" --domain ux -n 2` | Submit Feedback → estados «Pendiente de envío» y «No se envió» por fila |
| `"print layout" --domain ux -n 2` y reintento `"print stylesheet"` | Sin resultados útiles (Fixed Positioning, Stacking Context) y 0 en el reintento. **Fallback sin coincidencia**: formato de E5 a partir de CA-12.4 y del patrón PDF carta de los ADR 030-032 |
| `"kiosk display wall" --domain ux -n 2` y reintento `"large display distance"` | 0 resultados y luego resultados no relacionados. **Fallback sin coincidencia**: S1 se basa en CA-8.x, P-8 y WCAG 2.2.2 |
| `"screen wake lock" --domain ux -n 2` | Sin coincidencia relevante. **Fallback sin coincidencia**: se deja como pregunta P-UX-14 |
| `"reduced motion animation" --domain ux -n 1` | Reduced Motion → §8 |
| `"realtime polling list" --stack nextjs -n 2` y reintento `"data fetching" --stack nextjs` | 0 resultados ambos. **Fallback sin coincidencia**: la actualización en vivo la decide el architect; la UX solo fija los umbrales visibles (60 s, 10 s, 3 min) |

No se ejecutó `--design-system --persist` porque ya existe `MASTER.md`. Memoria consultada por el sistema de archivos (guía §1.4): guía de agentes, `CheckIn.md`, `Pendientes.md`, `MASTER.md`, `Design-System-FlyonUI-CheckIn.md`, la UX #25c, la spec #25 y el ADR 039. En esta sesión no hubo herramienta MCP de grafo, así que no se ejecutó `graph_query_related`.

---

## 13. Preguntas abiertas (con recomendación)

**Para el dueño**
- **P-UX-1. Dos cifras en la barra superior.** La campana cuenta notificaciones sin leer (ADR 039), mientras que CA-3.1 pide contar personas sin entrada. *Recomendación:* mantener la campana como está y añadir el indicador «Sin entrada · N» junto a ella, visible solo cuando N > 0.
- **P-UX-2. Tono de «Sin marcar entrada».** *Recomendación:* ámbar (`warning`), no rojo, por I-AL-2 y por coherencia con «Emergencia avisada» en ámbar.
- **P-UX-3. Color del botón del pase.** *Recomendación:* primario de marca (no `danger` rojo, que en CheckIn significa «acción destructiva»), fijo al pie en móvil y con el icono `Siren`.
- **P-UX-4. Avisar cuando empieza un pase.** La spec no lo pide, pero CA-11.5 supone que pueden marcar 2 personas. *Recomendación:* notificación prioritaria a los demás usuarios autorizados de la sucursal y a ADMIN y HR, con enlace para sumarse a marcar.
- **P-UX-5. Pantalla de sucursal con más personas de las que caben.** *Recomendación:* páginas que avanzan cada 15 s con «Página 1 de N» y **Pausar**, en lugar de reducir la letra hasta que no se lea a distancia.
- **P-UX-6. «Esperados sin entrada» antes de X.** *Recomendación:* la cifra incluye a quien ya debía haber empezado aunque no se haya llegado a X, con el texto «Su turno empezó hace N min» y sin tono de alerta; el hint indica cuántos ya tienen aviso enviado. El indicador de la barra superior cuenta solo los que tienen alerta.
- **P-UX-7. Iniciar un pase sin conexión.** *Recomendación:* permitirlo con la última lista cargada, con el aviso «Lista de presentes de las 10:40 a. m. (sin conexión)», porque en un incendio no se puede esperar a la señal. Se sincroniza al volver la red (depende del architect).
- **P-UX-8. Línea de firma en el impreso.** *Recomendación:* añadir «Responsable: ____», sin afirmar valor legal hasta la revisión del abogado (P-17).
- **P-UX-9. Añadir en el pase a una persona de otra sucursal.** CA-11.4 dice «persona de la empresa», mientras que PR-1 limita al supervisor a su sucursal. *Recomendación:* buscar primero en la sucursal y ofrecer «Buscar en toda la empresa» mostrando solo nombre y puesto, con registro en la bitácora.
- **P-UX-16. Volver a «Sin confirmar».** *Recomendación:* no ofrecerlo como opción de fila (evita toques dobles); corregir con **Deshacer** o eligiendo otro estado.

**Para el arquitecto**
- **P-UX-10. Coherencia con el Dashboard (CA-7.5).** Hoy la tarjeta «Presentes Hoy» de `src/app/admin/page.tsx` cuenta solo `ON_SHIFT`: excluye a los que están en descanso, usa una ventana fija de 16 h (`STATUS_WINDOW_H`) en lugar del límite de P-7 y agrega toda la empresa. *Recomendación:* una sola función de presentes para las dos vistas, renombrar la tarjeta a «Presentes ahora» con «N en descanso» como hint y enlazarla a `/admin/presentes`.
- **P-UX-11. Indicador «En vivo» decorativo** en `topbar.tsx` (siempre verde, hex `#28C76F`, animación `ping`). *Recomendación:* que refleje la frescura real o se retire; en Presentes se usa «Actualizado hace N s».
- **P-UX-12. Rutas, módulo e iconos.** Propuestas: `/admin/presentes` (`?vista=alertas`, `?vista=pases`), `/admin/presentes/pase/[id]`, `/admin/presentes/pases/[id]`, icono de módulo `UsersRound`, `kind` `ABSENCE_ALERT`, `ABSENCE_ALERT_ESCALATED` y `EVACUATION_STARTED` en `notificationPresentation`. ¿«Presentes» entra en los 4 módulos móviles principales del SUPERVISOR?
- **P-UX-13. Dispositivo de la pantalla de sucursal.** ¿Nuevo uso «Pantalla de presentes» en el emparejamiento existente (QR/OTP, ADR 015) o una vista dentro del quiosco de marcaje (`/kiosk`)? *Recomendación:* uso aparte, porque el quiosco de marcaje no puede mostrar la lista mientras alguien marca.
- **P-UX-14. Pantalla encendida y cola sin conexión del pase.** ¿Se usa la Screen Wake Lock API durante el pase abierto y se extiende el patrón de `offline-queue.ts` para los cambios de estado?
- **P-UX-15. Alertas de otros días.** Se conservan 12 meses (P-10). ¿Basta un selector de fecha en P2 o hace falta un reporte aparte?
- **P-UX-17. Etiquetas compartidas.** El ADR 039 devuelve `label: "Avisó emergencia"` y la UX #25c usa «Emergencia avisada». *Recomendación:* unificar en «Emergencia avisada». Además, Asistencia muestra «Falta la salida» (`shift-presentation.ts`). Esta feature no lo reutiliza, pero CA-9.5 compara conteos con esa vista: conviene confirmar que el criterio es el mismo.

---

Diseño UX listo para el arquitecto

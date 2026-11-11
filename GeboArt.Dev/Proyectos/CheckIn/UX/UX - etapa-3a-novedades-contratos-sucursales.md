---
tipo: ux
proyecto: CheckIn
etapa: 3A
estado: propuesto
fecha: 2026-11-10
tags: [checkin, ux, etapa-3a]
---

# UX — Etapa 3A: Novedades de terminación, contratos versionados y desactivación de sucursales

Proyecto: [[GeboArt.Dev/Proyectos/CheckIn/CheckIn|CheckIn (índice)]] · Spec: [[GeboArt.Dev/Proyectos/CheckIn/Specs/Spec - etapa-3-multiempresa-notificaciones-novedades-contratos-sucursales|Spec Etapa 3 (aprobada)]] · Decisiones: [[GeboArt.Dev/Proyectos/CheckIn/Decisiones/Decision - baja-colaborador-solo-por-novedad|Baja solo por Novedad]] · [[GeboArt.Dev/Proyectos/CheckIn/Decisiones/Decision - desactivacion-sucursales-y-limites-por-plan|Desactivación de sucursales]] · Design system: `Documentacion/design-system/checkin/MASTER.md` (+ override `pages/configuracion.md`, `pages/turnos.md`, `pages/reportes.md`)

> Alcance: solo la sub-etapa **3A** (HU-3.1 a 3.9 y HU-3.20). No define endpoints ni modelo de datos (eso es del ADR 3A). No introduce tokens ni librerías nuevas.
> Microcopy en español dominicano profesional, con tuteo (igual que el resto del panel: "Inténtalo de nuevo", "Haz clic").

---

## 1. Historias cubiertas

| HU | Prioridad | Pantallas de este documento |
|---|---|---|
| HU-3.1 Modo de contrato por empresa | Must | P1 |
| HU-3.2 Contratos y horario base versionados | Must | P2, P3, P10 |
| HU-3.3 Novedad individual | Must | P4 |
| HU-3.4 Novedad en lote | Must | P5 |
| HU-3.5 Reingreso (individual y lote) | Must | P6 |
| HU-3.20 Anulación | Must | P7 |
| HU-3.6 Reporte de Novedades | Should | P8 |
| HU-3.7 Bajas previas | Must | P9 |
| HU-3.8 / HU-3.9 Desactivar y reactivar sucursal | Must | P11, P12, P13 |
| CA-3.3.1, CA-3.2.2 en Turnos | Must | P10 |

---

## 2. Recomendación y justificación de stack visual

- **Stack detectado** (`package.json` del repo): Next.js 16 App Router + React 19 + Tailwind CSS v4 + `lucide-react` + `recharts`. Es un **proyecto existente con design system**: se respeta estrictamente `MASTER.md` y los componentes de `src/components/ui/`. No se propone FlyonUI/Shadcn/Mantine adicionales (ADR 019 §3.5 prohíbe librerías nuevas).
- **Componentes**: `Dialog` nativo (`<dialog>` + `showModal`), `SlideDrawer`, `Badge`, `Alert`, `Field/Input/Select`, `Button`, `EmptyState`, `BentoCard`, `DenseAvatar`, `PageHeader`, `skeleton-loaders`, `error-alert`.
- **Iconos**: solo `lucide-react` (`UserMinus`, `UserCheck`, `FileText`, `FileX2`, `History`, `CalendarClock`, `Scale`, `ShieldAlert`, `Timer`, `Ban`, `Building2`, `Power`, `PowerOff`, `MonitorSmartphone`, `Undo2`, `Lock`, `AlertTriangle`, `CircleCheck`, `CircleSlash`, `Download`).
- **Gráficos**: esta etapa es transaccional y legal; no hay analítica que justifique gráficos. El único elemento cuantitativo (Reporte de Novedades) usa `BentoCard` de conteos, sin gráfico. Decisión deliberada: no se fuerza un chart donde no aporta.

---

## 3. Arquitectura de pantalla y flujos

### 3.0 Mapa general

```mermaid
flowchart LR
  subgraph Colaboradores["/admin/empleados"]
    T[Tabla de colaboradores] -->|Ver ficha / nombre| F[Ficha /admin/empleados/:id]
    T -->|Registrar novedad| N[Modal Registrar Novedad]
    T -->|Selección + Registrar novedad en lote| L[Modal Novedad en lote]
    T -->|Selección inactivos + Reingreso en lote| RL[Modal Reingreso en lote]
    T -->|Reingresar| R[Modal Reingreso]
  end
  F -->|Registrar novedad de terminación| N
  F -->|Reingresar| R
  F -->|Ver novedad| DN[Drawer Detalle de novedad]
  DN -->|Registrar comunicación / depósito| EC[Modal Datos complementarios]
  DN -->|Anular| AN[Modal Anular novedad]
  DN -->|Completar causa| BP[Modal Completar baja previa]
  F -->|Nuevo contrato| C[Modal Contrato nuevo]
  F -->|Cambiar horario base| HB[Modal Cambiar horario base]
  subgraph Config["/admin/configuracion · pestaña Personal y contratos"]
    MC[Modo de contrato] -->|Opcional→Obligatorio con N sin contrato| W[Diálogo advertencia + lista]
  end
  subgraph Reportes["/admin/reportes · categoría Novedades"]
    RN[Reporte de Novedades] --> DN
    RN -->|Selección del mismo lote| AN
    RN -->|Exportar CSV| CSV[(CSV)]
  end
  subgraph Sucursales["/admin/sucursales"]
    S[Tabla sucursales] -->|Desactivar| SD[Modal Desactivar]
    SD -->|Bloqueo: colaboradores activos| RA[Reasignar en lote]
    S -->|Reactivar| SR[Modal Reactivar]
  end
  subgraph Turnos["/admin/turnos"]
    TT[Tabla + grilla] -->|Editar: Dar de baja| N
  end
```

### 3.1 Puntos de baja existentes que cambian (CA-3.3.1)

| Punto actual | Comportamiento 3A |
|---|---|
| Botón `Desactivar` (Power) en `collaborators-table.tsx` | Se sustituye por **`Registrar novedad`** (`UserMinus`, `secondary`). Abre P4. En inactivos se sustituye `Activar` por **`Reingresar`** (`UserCheck`). |
| `Eliminar` con baja lógica | El diálogo de eliminar se mantiene para quien **no tiene historial** (borrado físico). Si tiene historial, el diálogo cambia de contenido: "Este colaborador tiene historial laboral y no se puede eliminar. Para darlo de baja, registra una novedad de terminación." con CTA primario **Registrar novedad de terminación** (abre P4, el diálogo de eliminar se cierra). No existe ruta que desactive sin Novedad. |
| Casilla "Colaborador activo" en `collaborator-shift-modal.tsx` | Se elimina la casilla. Se muestra el estado en solo lectura y, para ADMIN/HR, el botón **Dar de baja (registrar novedad)**. Al pulsarlo se cierra el modal de Turnos y se abre P4 (no se apilan dos `<dialog>`). Al cancelar P4, el foco vuelve al botón `Editar` de la fila. |

---

## 4. Pantallas y componentes

### P1. Configuración → Modo de contrato (HU-3.1)

**Ubicación:** `/admin/configuracion`, nueva pestaña **"Personal y contratos"** (icono `FileText`) en el `TabNav` existente, tras "Asistencia y Tolerancia". Visible para ADMIN y HR; editable solo por ADMIN (HR ve el banner de solo lectura existente con `Lock`).

```
┌ Personal y contratos ─────────────────────────────────────────────┐
│ Vínculo colaborador ↔ contrato                                    │
│ Define si cada colaborador debe tener un contrato registrado.     │
│                                                                   │
│ ┌───────────────────────────┐ ┌───────────────────────────┐       │
│ │ (•) Opcional  [Actual]     │ │ ( ) Obligatorio           │       │
│ │ Puedes registrar          │ │ No se podrá crear ni      │       │
│ │ colaboradores sin         │ │ reingresar a nadie sin    │       │
│ │ contrato. La relación     │ │ un contrato vigente.      │       │
│ │ laboral existe igual.     │ │                           │       │
│ └───────────────────────────┘ └───────────────────────────┘       │
│                                                                   │
│ Nota del cambio *                                                 │
│ ┌───────────────────────────────────────────────────────────────┐ │
│ │                                                               │ │
│ └───────────────────────────────────────────────────────── 0/500┘ │
│ Mínimo 5 caracteres. Queda en la auditoría.                       │
│                                   [ Guardar cambio de modo ]      │
│ Último cambio: 02/11/2026 · Ana Pérez (ADMIN) · "Política RRHH"   │
└───────────────────────────────────────────────────────────────────┘
```

- Selector: dos **tarjetas radio** (patrón "Tarjetas de Esquema ISR DGII" del override de configuración: `role="radiogroup"`, `role="radio"`, `aria-checked`, flechas ↑↓←→).
- El botón Guardar solo se habilita si el valor cambió y la nota es válida (deshabilitado con tokens, nunca `opacity-50`; texto de motivo en `aria-describedby`: "Elige un modo distinto al actual y escribe la nota").
- **Opcional → Obligatorio con N ≥ 1 sin contrato (CA-3.1.5):** al pulsar Guardar se abre el diálogo de advertencia:

```
┌ ¿Exigir contrato a partir de ahora? ────────────────────── [X] ┐
│ ⚠ 12 colaboradores activos no tienen contrato vigente.          │
│ El cambio no los desactiva ni crea contratos automáticos.       │
│ Seguirán activos con la alerta «Sin contrato (la empresa exige  │
│ contrato)» hasta que registres su contrato.                     │
│ ┌─────────────────────────────────────────────────────────────┐ │
│ │ (AV) María Gómez · Cód 0012 · Sucursal Naco                 │ │
│ │ (AV) Luis Reyes  · Cód 0031 · Sucursal Santiago             │ │
│ │ … (lista con scroll interno, max-h-64, <ul>)                │ │
│ └─────────────────────────────────────────────────────────────┘ │
│ Después podrás verlos con el filtro «Sin contrato» en           │
│ Colaboradores.                                                  │
│                [ Cancelar ]  [ Guardar y exigir contrato ]      │
└─────────────────────────────────────────────────────────────────┘
```

- Éxito: `Alert success` inline (patrón "Feedback de Guardado Inline"): "Modo de contrato actualizado a «Obligatorio». 12 colaboradores quedaron con la alerta «Sin contrato»." + enlace "Ver colaboradores sin contrato" (`/admin/empleados?contrato=sin`).
- Obligatorio → Opcional (CA-3.1.6): sin diálogo extra; ayuda bajo la tarjeta: "Los contratos existentes no cambian."
- Sin permiso (CA-3.1.7): HR ve las tarjetas deshabilitadas y el banner de solo lectura. Si el servidor responde "Sin permiso", `Alert error`: "Sin permiso. Solo un administrador puede cambiar el modo de contrato."

### P2. Ficha del colaborador `/admin/empleados/[id]` (HU-3.2, HU-3.3, HU-3.5, HU-3.7)

**Decisión:** página dedicada (no drawer), para que sea enlazable desde Asistencia, el Reporte de Novedades y las notificaciones de 3B. Se abre desde el nombre del colaborador en la tabla (enlace) y desde un nuevo botón `Ver ficha`.

**Desktop (≥ 1024 px):**

```
Colaboradores › María Gómez
┌──────────────────────────────────────────────────────────────────────────────┐
│ (AV) María Gómez Rodríguez                [Editar] [Registrar novedad ▸]      │
│ Cód 0012 · 001-1234567-8 · Sucursal Naco                                     │
│ [● Activo] [⏱ En preaviso hasta 30/11] [⚠ Comunicación pendiente]            │
└──────────────────────────────────────────────────────────────────────────────┘
┌ Alerta (si aplica) ──────────────────────────────────────────────────────────┐
│ ⚠ Contrato vencido con colaborador en servicio (Art. 73: se reputa por        │
│   tiempo indefinido). Venció el 31/10/2026 y sigue marcando.                  │
│   [Registrar novedad de vencimiento]  [Registrar contrato indefinido desde    │
│   01/11/2026]                                                                 │
└──────────────────────────────────────────────────────────────────────────────┘
┌ Bento (grid-cols-4) ─────────────────────────────────────────────────────────┐
│ [Periodo vigente   ] [Contrato vigente    ] [Horario base       ] [Novedades ]│
│ [desde 05/03/2025  ] [Tiempo determinado  ] [Mañana 8–5 L–V     ] [1 vigente ]│
│ [Antigüedad 1a 8m  ] [Vence 31/12/2026    ] [desde 01/09/2026   ] [0 anuladas]│
└──────────────────────────────────────────────────────────────────────────────┘
[ Historial laboral ] [ Horario base ] [ Novedades ] [ Datos ]   ← tablist
┌ panel ───────────────────────────────────────────────────────────────────────┐
│ …                                                                            │
└──────────────────────────────────────────────────────────────────────────────┘
```

**Mobile (< 640 px):** cabecera apilada; botones a ancho completo (≥ 44 px); Bento en 1 columna (2 en `sm`); `tablist` con scroll horizontal (patrón TabNav móvil del override de configuración). La acción primaria se mantiene arriba (no en barra flotante, para no tapar la barra inferior del shell).

**Estado actual (cabecera) — badges posibles** (texto + icono, nunca solo color):

| Estado | Badge | Tono |
|---|---|---|
| Activo | `Activo` (`CircleCheck`) | success |
| Novedad futura (CA-3.3.11) | `En preaviso hasta dd/mm` (`Timer`) | warning |
| Inactivo | `Inactivo desde dd/mm/aaaa` (`CircleSlash`) | neutral |
| Sin contrato, modo Opcional (CA-3.1.4) | `Sin contrato` (`FileText`) | neutral |
| Sin contrato, modo Obligatorio (CA-3.1.5) | `Sin contrato (la empresa exige contrato)` (`AlertTriangle`) | warning |
| Contrato vencido en servicio (CA-3.2.6) | `Contrato vencido en servicio (Art. 73)` (`AlertTriangle`) | warning |
| Comunicación pendiente (CA-3.3.4) | `Comunicación pendiente` (`Timer`) | warning; `Vencida` → error |
| Baja previa (CA-3.7.1) | `Baja previa sin causa registrada` (`History`) | neutral |
| Biometría (tras reingreso, CA-3.5.6) | `Requiere re-enrolamiento biométrico` (`ScanFace`) | warning |

**Acción principal según estado:**
- Activo sin Novedad pendiente → `Registrar novedad de terminación` (`danger` outline → usar `secondary` con icono `UserMinus`; el `danger` se reserva para la confirmación final).
- Activo con Novedad futura → el botón se mantiene, pero P4 se abre con el aviso de CA-3.3.16.
- Inactivo → `Reingresar` (`primary`, `UserCheck`).
- SUPERVISOR → no ve ninguna de estas acciones (CA-3.3.15); la ficha es de solo lectura.

#### P2.a Pestaña "Historial laboral" (línea de tiempo, CA-3.2.4)

Lista vertical semántica (`<ol aria-label="Historial laboral, del más reciente al más antiguo">`), un `<li>` por **periodo de servicio**, más reciente primero. Dentro, dos sub-listas: Contratos y Horario base.

```
● Periodo 2 · Vigente                                   05/03/2026 → hoy
│ Antigüedad: 8 meses (se cuenta desde el reingreso)
│ ┌ Contratos ────────────────────────────────────────────────────────────┐
│ │ [Tiempo determinado]  05/03/2026 → 31/12/2026   Vigente               │
│ └───────────────────────────────────────────────────────────────────────┘
│ ┌ Horario base ─────────────────────────────────────────────────────────┐
│ │ Mañana 8:00 a. m.–5:00 p. m. · L–V    01/09/2026 → —   Vigente        │
│ │ Mixto 7:00 a. m.–4:00 p. m. · L–S     05/03/2026 → 31/08/2026         │
│ └───────────────────────────────────────────────────────────────────────┘
│ ⓘ 1 novedad anulada en este periodo · Ver en Novedades
│
○ Periodo 1 · Cerrado                                   10/01/2023 → 15/12/2025
│ Cierre: Mutuo consentimiento (Art. 68.1) · Novedad #N-0042 · Ver
│ ┌ Contratos ────────────────────────────────────────────────────────────┐
│ │ [Tiempo indefinido]   10/01/2023 → 15/12/2025   Cerrado: Mutuo        │
│ │                                                  consentimiento       │
│ └───────────────────────────────────────────────────────────────────────┘
│ ┌ Horario base ─────────────────────────────────────────────────────────┐
│ │ Mañana 8:00 a. m.–5:00 p. m. · L–V    10/01/2023 → 15/12/2025         │
│ └───────────────────────────────────────────────────────────────────────┘
```

- Periodo sin contrato (empresa Opcional, CB-6): la sub-lista Contratos muestra "Sin contrato en este periodo".
- Modalidad: `Badge` neutral con texto (`Tiempo indefinido`, `Tiempo determinado`, `Obra o servicio: <descripción>`).
- Tramos cerrados: **sin acciones** (CA-3.2.3). No hay botón editar, extender ni "marcar indefinido". Un icono `Lock` + `sr-only` "Cerrado, no editable" en cada fila cerrada.
- **Anulaciones (CA-3.20.3):** el periodo y el contrato se muestran como si el cierre nunca hubiese existido (sin evento de "reapertura"). Solo aparece la línea informativa "1 novedad anulada en este periodo · Ver en Novedades" para trazabilidad.
- Baja previa (HU-3.7): el cierre se muestra "Cierre: Baja previa sin causa registrada · Completar causa" (enlace a P9, solo ADMIN/HR, mientras no se haya completado).
- Marcador del punto: `●` relleno `bg-brand` para vigente, `○` borde `border-input` para cerrado; acompañado siempre del texto "Vigente"/"Cerrado".
- Fechas: `DD/MM/AAAA`, `tabular-nums`. Fin abierto: "→ —" con `sr-only` "sin fecha de fin".

#### P2.b Pestaña "Horario base" (CA-3.2.2)

Tabla densa de tramos (más reciente arriba): Plantilla · Días · Horario · Desde · Hasta · Estado. CTA `Cambiar horario base` (ADMIN/HR/quien hoy gestiona plantillas en Turnos) abre:

```
┌ Cambiar horario base ─────────────────────────────── [X] ┐
│ Plantilla nueva *         [ Tarde 1–9 p. m. · L–V    ▾ ] │
│ Vigente desde *           [ 18/11/2026 ]                 │
│ ┌ Lo que va a pasar ────────────────────────────────────┐│
│ │ • El tramo «Mañana 8–5» se cierra el 17/11/2026.      ││
│ │ • El tramo «Tarde 1–9» empieza el 18/11/2026.         ││
│ │ • Los reportes de fechas anteriores al 18/11/2026 no  ││
│ │   cambian.                                            ││
│ └───────────────────────────────────────────────────────┘│
│                       [ Cancelar ] [ Cambiar horario ]   │
└──────────────────────────────────────────────────────────┘
```

- "Vigente desde" tiene `min` = día siguiente al inicio del tramo vigente.
- Error de solape (CA-3.2.1) junto al campo: "Las fechas se solapan con horario base del 01/09/2026 al 17/11/2026".

#### P2.c Pestaña "Novedades"

Lista de tarjetas (más reciente primero), incluidas las **Anuladas** y **Sin efecto** (CA-3.20.2), cada una abre el **Drawer Detalle de novedad** (`SlideDrawer size="lg"`).

```
┌ Desahucio del empleador · Art. 75-80          [⚠ Comunicación pendiente] ┐
│ Fecha efectiva 30/11/2026 · Inicia: Empleador · Registrada 10/11 por Ana │
│ ⏱ Comunicar al Ministerio de Trabajo antes de 12/11/2026 3:30 p. m.      │
│                                                         [Ver detalle ›]  │
└──────────────────────────────────────────────────────────────────────────┘
┌ Despido · Art. 88 ord. 3                                    [Anulada]    ┐
│ ~~Fecha efectiva 02/10/2026~~  (tachado visual + texto "Anulada")        │
│ Anulada el 03/10/2026 por Ana Pérez: "Se registró al colaborador         │
│ equivocado".                                            [Ver detalle ›]  │
└──────────────────────────────────────────────────────────────────────────┘
```

- Anulada: `Badge neutral` "Anulada" (`Undo2`) + línea con usuario, fecha y nota. El tachado es solo refuerzo; el estado se comunica por texto.
- Sin efecto (CA-3.3.16): `Badge neutral` "Sin efecto por novedad posterior" + enlace a la Novedad que prevaleció.

**Drawer Detalle de novedad:**

```
Desahucio del empleador                                         [X]
Novedad #N-0057 · Registrada 10/11/2026 9:12 a. m. por Ana Pérez (HR)
──────────────────────────────────────────────────────────────────
Estado            [Vigente]  [⚠ Comunicación pendiente]
Fecha efectiva    30/11/2026 (en preaviso hasta esa fecha)
Quién inicia      Empleador
Preaviso          Mínimo legal 28 días (Art. 76) · Otorgado 28 días · Trabajado
Comunicación      Al trabajador: 10/11/2026 3:30 p. m.
Plazo MT          ⏱ Antes de 12/11/2026 3:30 p. m. · faltan 30 h
Depósito MT       — (pendiente)
Fechas a tener en cuenta   Pago de preaviso y cesantía: antes de 10/12/2026 (Art. 86)
                           Salario de Navidad: antes del 20/12 (Art. 220)
Nota              "Reestructuración del área de despacho"
Lote              — / Lote L-0009 (12 novedades) · Ver lote
Auditoría         3 eventos · Ver en Auditoría
──────────────────────────────────────────────────────────────────
[ Registrar comunicación o depósito ]        [ Anular novedad ]
 Disponible hasta 12/11/2026 9:12 a. m. o mientras no registres el depósito.
```

- `Registrar comunicación o depósito` abre P4.e (datos complementarios).
- `Anular novedad` solo se renderiza si CA-3.20.1 se cumple; la línea bajo el botón explica la condición. Si no se cumple, no hay botón y se muestra "La novedad ya fue comunicada y no puede anularse." en texto muted.
- Fechas de pago y Navidad: **informativas, sin montos** (cálculo de prestaciones fuera de alcance).

### P3. Modal "Contrato nuevo" (CA-3.2.6, CA-3.2.7, CA-3.1.3, CA-3.5.2)

Se usa desde: la ficha (colaborador "Sin contrato"), la alerta Art. 73 y, embebido, el reingreso.

```
┌ Registrar contrato ─────────────────────────────────── [X] ┐
│ Modalidad *                                                │
│ (•) Tiempo indefinido                                      │
│ ( ) Tiempo determinado     → Fecha de término *            │
│ ( ) Obra o servicio        → Descripción de la obra *      │
│ Inicio *                  [ 01/11/2026 ]                   │
│ ⓘ Los contratos cerrados no se reabren. Si el colaborador  │
│   sigue, registra un contrato nuevo.                       │
│                      [ Cancelar ] [ Registrar contrato ]   │
└────────────────────────────────────────────────────────────┘
```

- Solo las 3 modalidades de CA-3.2.7, como `radiogroup`; los campos condicionales aparecen debajo de su opción (no se ocultan otros campos ya llenos, se conservan).
- Desde la alerta Art. 73: modalidad fijada en "Tiempo indefinido" e inicio fijado en T + 1 (solo lectura con `Lock`).
- Error de solape (CA-3.2.1) junto a "Inicio".

### P4. Modal "Registrar Novedad" individual (HU-3.3)

`Dialog` `sm:max-w-2xl`, asistente de **3 pasos** con indicador "Paso 2 de 3 · Datos de la novedad" (`aria-current="step"` en una `<ol>` de pasos). Pie con botones **fijo dentro del diálogo** (`sticky bottom-0 bg-surface border-t border-border`) para que en la hoja inferior móvil (85 dvh) los botones siempre estén visibles.

```mermaid
flowchart TD
  A[Abrir Registrar novedad] --> P{¿Hay novedad pendiente con fecha futura?}
  P -- No --> T[Paso 1: Tipo]
  P -- Sí --> PX[Aviso CA-3.3.16: solo Muerte o Incapacidad habilitadas]
  PX --> T
  T --> D[Paso 2: Datos comunes + específicos]
  D --> V{Validación cliente}
  V -- campos faltan --> D
  V -- protección Art. 75 = Sí --> BL[Bloqueo: El desahucio no surte efecto] --> D
  V -- OK --> R[Paso 3: Revisar y confirmar]
  R --> M{¿Marcajes posteriores a E?}
  M -- Sí --> MW[Aviso: quedarán en revisión, no se borran]
  M -- No --> C
  MW --> C[Registrar novedad]
  C --> S{Servidor}
  S -- OK --> OK[Cierra modal · banner éxito · ficha actualizada]
  S -- Error --> ER[Alert error en Paso 3 · datos conservados · foco en alerta]
  ER --> R
```

#### P4.a Paso 1 — Tipo de novedad

`radiogroup` de tarjetas compactas agrupadas por clase (`<fieldset>` + `<legend>` por grupo). Cada tarjeta: nombre, artículo y una línea de ayuda. Solo tipos del Anexo A (CA-3.3.2); "Baja previa sin causa registrada" **no** aparece (es solo de migración).

```
┌ Registrar novedad de terminación · María Gómez ──────────────── [X] ┐
│ ① Tipo  ─  ② Datos  ─  ③ Revisar                                     │
│                                                                      │
│ Fin del contrato (sin responsabilidad)                               │
│ ( ) Vencimiento del término · Art. 68.2, 73                          │
│ ( ) Conclusión de la obra o servicio · Art. 68.2, 72                 │
│ ( ) Mutuo consentimiento · Art. 68.1, 71                             │
│ ( ) Caso fortuito o fuerza mayor · Art. 74                           │
│ ( ) Quiebra, cierre o reducción definitiva de personal · Art. 82.4   │
│                                                                      │
│ Terminación con responsabilidad                                      │
│ ( ) Desahucio del empleador · Art. 75-80                             │
│ ( ) Desahucio del trabajador (renuncia) · Art. 75-76                 │
│ ( ) Despido · Art. 87-95                                             │
│ ( ) Dimisión · Art. 96-102                                           │
│                                                                      │
│ Imposibilidad de ejecución                                           │
│ ( ) Muerte del trabajador · Art. 82.2                                │
│ ( ) Incapacidad o inhabilitación del trabajador · Art. 82.2          │
│ ( ) Enfermedad o ausencia justificada por 1 año · Art. 82.3          │
│ ( ) Muerte o incapacidad del empleador con fin de la empresa · 82.1  │
│                                                                      │
│ ⓘ Esta guía no sustituye la asesoría de un abogado laboral.          │
│ ──────────────────────────────────────────────────────────────────── │
│                                   [ Cancelar ]  [ Continuar → ]      │
└──────────────────────────────────────────────────────────────────────┘
```

- Con Novedad pendiente (CA-3.3.16): `Alert warning` arriba: "Ya existe una novedad pendiente (Desahucio del empleador, efectiva 30/11/2026). Anúlala o espera su fecha efectiva. Solo puedes registrar ahora una muerte o incapacidad del trabajador con fecha anterior." Las demás tarjetas quedan deshabilitadas (`aria-disabled`, texto del motivo enlazado). Al elegir Muerte/Incapacidad aparece: "La novedad pendiente quedará «Sin efecto por novedad posterior»."
- Mobile: lista a ancho completo, cada opción ≥ 44 px.

#### P4.b Paso 2 — Datos

**Bloque común (CA-3.3.3)**, siempre primero:

| Campo | Control | Notas |
|---|---|---|
| Fecha efectiva * | `Input type=date` | Ayuda dinámica: si es futura → "El colaborador seguirá activo y podrá marcar hasta el dd/mm/aaaa inclusive." Si es pasada → "El colaborador quedará inactivo desde el dd/mm/aaaa." |
| Quién inicia * | `radiogroup` Empleador / Trabajador / Ambos / No aplica | Se **precarga** según el tipo (desahucio del empleador → Empleador; dimisión y renuncia → Trabajador; mutuo → Ambos; muerte → No aplica) y queda editable (ver pregunta abierta Q3). |
| Nota * | `NoteField` (textarea + contador "0 / 500", mínimo 5) | Reutiliza `charCounter` de `src/lib/ui/review-presentation.ts`. |

**Bloque específico por tipo** (`<fieldset>` con `<legend>` "Datos del <tipo>"):

| Tipo | Campos (* obligatorio) | Avisos / bloqueos |
|---|---|---|
| Vencimiento del término | Fecha de término pactada (precargada del contrato, solo lectura) · ☐ "Confirmo que el colaborador no continúa prestando servicio" * | Si no hay contrato determinado: aviso "El colaborador no tiene contrato de tiempo determinado vigente" (ver Q4). |
| Conclusión de obra o servicio | Obra o servicio * (precargada de la descripción del contrato) · Fecha de conclusión * | — |
| Mutuo consentimiento | Fecha del acuerdo * · Ante quién se formalizó * (Departamento o Ministerio de Trabajo / Notario) · Referencia del acta * | Ayuda: "Solo es válido ante esas autoridades (Art. 71)." |
| Caso fortuito o fuerza mayor | Descripción * · Fecha * | — |
| Quiebra, cierre o reducción | Motivo * · Autorización del Departamento de Trabajo: número * y fecha * | — |
| Desahucio del empleador | Fecha y hora de comunicación al trabajador * · Preaviso otorgado (días) * · Modalidad del preaviso * (Trabajado / Pagado) · **Declaración de protecciones** * | Panel **Preaviso** y **Plazo 48 h** (ver abajo). Bloqueo Art. 75. |
| Desahucio del trabajador | Fecha de recepción * · Preaviso dado por el trabajador (días) * | — |
| Despido | Causa Art. 88 * (`Select` con los 19 ordinales) · Fecha en que se conoció la falta * · Fecha y hora del despido * · **Protecciones** (embarazo o posparto ≤ 6 meses / fuero sindical) * | Caducidad > 15 días: `Alert warning` "Posible caducidad (Art. 90)". Si alguna protección = Sí: aparecen obligatorios "Autorización previa: autoridad (precargada: Departamento de Trabajo, Art. 233 / Corte de Trabajo, Art. 391), número y fecha". Plazo 48 h. |
| Dimisión | Causa Art. 97 * (14 ordinales) · Fecha y hora de recepción por el empleador * · ¿Se presentó ante la autoridad? * | Plazo 48 h con ayuda: "En la dimisión, la comunicación al Ministerio le corresponde al trabajador (Art. 100). Registra el depósito cuando lo recibas." (ver Q5). |
| Muerte del trabajador | Fecha de defunción * · Beneficiario: (•) Designado → nombre * / ( ) Orden legal | Ayuda con el orden legal (cónyuge e hijos menores, luego padres o abuelos, luego herederos). |
| Incapacidad o inhabilitación | Tipo * (Física / Mental / Inhabilitación) · Fecha * · Referencia del soporte * | Ayuda fija: "No escribas diagnósticos ni datos médicos. Solo la referencia del documento." |
| Enfermedad o ausencia 1 año | Primer día de ausencia * · Fecha en que se cumple el año (calculada, solo lectura) | — |
| Muerte o incapacidad del empleador | Fecha * · Constancia de terminación * | — |

**Panel Preaviso (desahucio del empleador, CA-3.3.5):**

```
┌ Preaviso (Art. 76) ─────────────────────────────────────────────┐
│ Antigüedad del periodo vigente: 1 año y 8 meses (desde 05/03/2025)│
│ Preaviso mínimo legal: 28 días                                   │
│ Preaviso otorgado *  [ 14 ] días   Modalidad * (•)Trabajado ( )Pagado │
│ ⚠ Preaviso omitido o insuficiente (Art. 79). El mínimo es 28 días.│
└──────────────────────────────────────────────────────────────────┘
```
- Advertencia **no bloqueante** (`Alert warning`, `role="status"`).
- Tabla de referencia plegable (`<details>`): "< 3 meses: 0 · 3 a 6 meses: 7 · > 6 meses a 1 año: 14 · > 1 año: 28 días".

**Declaración de protecciones (desahucio del empleador, CA-3.3.6):**

```
┌ Declaración obligatoria (Arts. 75, 232 y 392) ──────────────────┐
│ ¿El colaborador está de vacaciones?                ( )Sí (•)No   │
│ ¿Está suspendido por una causa inherente a él?     ( )Sí (•)No   │
│ ¿Está embarazada o en los 3 meses posteriores al parto? ( )Sí ( )No │
│ ¿Tiene fuero sindical?                             ( )Sí ( )No   │
└──────────────────────────────────────────────────────────────────┘
```
- Cada pregunta es un `radiogroup` Sí/No **sin valor por defecto** (la declaración debe ser explícita). Pregunta sin responder → error junto a ella: "Responde esta pregunta".
- Si alguna es "Sí": `Alert error` dentro del fieldset: "**El desahucio no surte efecto (Arts. 75, 232 y 392).** No puedes registrar el desahucio mientras se mantenga esta situación." y el botón `Continuar` se deshabilita con ese motivo en `aria-describedby`.

**Componente Plazo 48 h — `LegalDeadlineChip` (CA-3.3.4, CA-3.6.3):**

| Situación | Presentación |
|---|---|
| > 24 h | `Badge info` (`Timer`): "Comunicar al Ministerio de Trabajo antes de 12/11/2026 3:30 p. m." + texto muted "Faltan 41 h" |
| ≤ 24 h | `Badge warning`: "Por vencer · antes de 12/11/2026 3:30 p. m." + "Faltan 5 h" |
| Vencido sin depósito | `Badge error` (`AlertTriangle`): "Vencida (Art. 93/100: se reputa sin justa causa)" |
| Vence en sábado, domingo o feriado | Además: `Alert warning` compacto "Plazo en día no laborable: validar con asesor legal." |
| Depósito registrado | `Badge success` (`CircleCheck`): "Depositada el dd/mm/aaaa" |

- **No es un contador animado**: el texto "Faltan N h" se recalcula por minuto sin `aria-live` (evita ruido en lectores de pantalla y respeta motion 2). Los feriados vienen del módulo de Feriados existente.
- En el paso 2 el chip se calcula en vivo al llenar la hora de comunicación, del despido o de la recepción.

#### P4.c Paso 3 — Revisar y confirmar

```
┌ Registrar novedad de terminación · María Gómez ──────────────── [X] ┐
│ ① Tipo  ─  ② Datos  ─  ③ Revisar                                     │
│ ┌ Resumen ─────────────────────────────────────────────────────────┐ │
│ │ Tipo            Desahucio del empleador (Art. 75-80)  [Editar]   │ │
│ │ Fecha efectiva  30/11/2026                            [Editar]   │ │
│ │ Quién inicia    Empleador                                        │ │
│ │ Preaviso        14 de 28 días · Trabajado  ⚠ insuficiente        │ │
│ │ Plazo MT        Antes de 12/11/2026 3:30 p. m.                   │ │
│ │ Nota            "Reestructuración del área de despacho"          │ │
│ └──────────────────────────────────────────────────────────────────┘ │
│ ┌ Qué va a pasar ──────────────────────────────────────────────────┐ │
│ │ • Se cierran el periodo de servicio, el contrato vigente y el    │ │
│ │   horario base el 30/11/2026.                                    │ │
│ │ • Se eliminan 18 turnos y 2 excepciones posteriores al 30/11.    │ │
│ │ • María seguirá activa y podrá marcar hasta el 30/11/2026.       │ │
│ │   Desde el 01/12/2026 quedará inactiva automáticamente.          │ │
│ │ • Los reportes hasta el 30/11/2026 no cambian.                   │ │
│ └──────────────────────────────────────────────────────────────────┘ │
│ ⚠ Hay 3 marcajes posteriores al 30/11/2026. No se borrarán: quedarán │
│   como «Requiere revisión: posterior a la baja» en Asistencia, y     │
│   aprobarlos o rechazarlos exigirá una nota.                         │
│ ⓘ Solo podrás anular esta novedad antes de registrar el depósito en  │
│   el Ministerio o dentro de las 48 h siguientes a su registro.       │
│ ──────────────────────────────────────────────────────────────────── │
│                         [ ← Atrás ]  [ Registrar novedad ]  (danger) │
└──────────────────────────────────────────────────────────────────────┘
```

- Resumen como `<dl>`; "Editar" lleva al paso correspondiente con el foco en el campo.
- Conteos de turnos y marcajes: vista previa del servidor (ver §11). Mientras carga: skeleton de 3 líneas dentro de "Qué va a pasar"; el botón queda deshabilitado con "Calculando efectos…".
- Marcajes posteriores (CA-3.3.12): aviso `warning`, **no bloquea**.
- Error del servidor (p. ej. "Ya existe una novedad pendiente…", "La causa no puede modificarse después de comunicada (Art. 92)", "Sin permiso"): `Alert error` con `focusOnMount` arriba del resumen; los datos se conservan.
- Éxito: el modal se cierra y aparece banner `success` en la ficha o la tabla: "Novedad registrada para María Gómez. Comunica al Ministerio de Trabajo antes de 12/11/2026 3:30 p. m." (o "…quedó inactiva desde el dd/mm/aaaa." si E ya pasó).

#### P4.d Validación y foco (aplica a P4–P7)

- Al pulsar `Continuar`/`Registrar` con errores: resumen de errores enfocable arriba (`Alert error`, `tabindex=-1`) "Revisa 2 campos: Fecha efectiva, Nota" con enlaces a cada campo; error junto a cada campo con `aria-describedby` y `aria-invalid`.
- Cambio de paso: el foco va al encabezado del paso (`h3`, `tabindex=-1`) y un `role="status"` anuncia "Paso 2 de 3: Datos de la novedad".
- `Escape` o `[X]` con datos llenos: se cierra sin confirmación (coherente con `Dialog` actual); ver Q8.

#### P4.e Modal "Registrar comunicación o depósito" (edición de datos complementarios, CA-3.3.8, CA-3.3.9)

```
┌ Datos complementarios · Novedad #N-0057 ──────────────── [X] ┐
│ Editables                                                    │
│ Fecha y hora de comunicación al trabajador [10/11 3:30 p. m.]│
│ Fecha de depósito en el Ministerio         [            ]    │
│ Referencia del documento                   [            ]    │
│ Preaviso otorgado (días)                   [ 28 ]            │
│ No editables  🔒                                             │
│ Tipo · Causa · Fecha efectiva · Colaborador                  │
│ Para corregirlos, anula esta novedad (si aún procede) y      │
│ registra una nueva.                                          │
│ Nota del cambio *  [______________________________] 0/500    │
│                              [ Cancelar ] [ Guardar ]        │
└──────────────────────────────────────────────────────────────┘
```

### P5. Novedad en lote (HU-3.4)

**Entrada:** nueva columna de selección en la tabla de Colaboradores (mismo patrón de `collaborators-shifts-table.tsx`: checkbox en celda de 44 × 44, "Seleccionar todos los visibles", barra `role="region"` "Acciones de procesamiento por lote"). Botones de la barra: `Registrar novedad en lote` (si todos los seleccionados están activos), `Reingreso en lote` (si todos están inactivos), `Limpiar selección`. Selección mixta: ambos botones deshabilitados con el motivo "La selección mezcla activos e inactivos; filtra por estado".

- Límite: más de 200 seleccionados → barra muestra `Alert warning` "Máximo 200 colaboradores por lote. Quita 14 de la selección." y los botones se deshabilitan.

```mermaid
flowchart TD
  S[Seleccionar 1–200 activos] --> O[Modal: tipo, fecha efectiva, nota]
  O --> RV[Revisar: vista previa por colaborador]
  RV --> B{¿Algún Bloqueado?}
  B -- Sí --> Q[Quitar de la selección] --> RV
  B -- No --> C[Confirmar N novedades]
  C --> SV{Servidor todo-o-nada}
  SV -- OK --> OK[Banner: N novedades registradas · ver en Reporte, filtro Lote]
  SV -- Falla 1 --> ER[0 novedades · error identifica al colaborador · vuelve a Revisar]
```

**Paso 1 — Datos comunes** (`Dialog sm:max-w-3xl`):

```
┌ Novedad de terminación en lote · 48 colaboradores ──────────── [X] ┐
│ Tipo *                                                              │
│ (•) Vencimiento del término · Art. 73                               │
│ ( ) Conclusión de la obra o servicio · Art. 72                      │
│ ( ) Mutuo consentimiento · Art. 71                                  │
│ ( ) Quiebra, cierre o reducción definitiva de personal · Art. 82.4  │
│ ┌ ⓘ No disponibles en lote ─────────────────────────────────────┐  │
│ │ Despido, desahucio, dimisión, muerte, incapacidad y los demás  │  │
│ │ tipos se registran uno por uno, porque cada caso exige datos y │  │
│ │ plazos propios.                                                │  │
│ └────────────────────────────────────────────────────────────────┘  │
│ Fecha efectiva *  [ 31/12/2026 ]   Quién inicia * [Empleador ▾]     │
│ Datos del tipo (comunes): p. ej. Autorización DT nº y fecha         │
│ Nota *  [____________________________________________] 0/500        │
│                                   [ Cancelar ] [ Revisar → ]        │
└─────────────────────────────────────────────────────────────────────┘
```

- **Decisión:** los tipos no permitidos **no se muestran como opciones deshabilitadas** dentro del radiogroup (una opción deshabilitada no es enfocable y su motivo se pierde para lectores de pantalla); se listan en un recuadro informativo con la explicación. Cumple "se deshabilitan con una explicación" de forma accesible (ver Q6 si el dueño prefiere verlos atenuados).

**Paso 2 — Vista previa (CA-3.4.4, CA-3.4.5):**

```
┌ Revisar lote · 48 colaboradores ────────────────────────────── [X] ┐
│ [46 Aptos] [2 Bloqueados] [3 con marcajes que irán a revisión]      │
│ Filtro: (•) Todos ( ) Solo bloqueados                                │
│ ┌──────────────────────────────────────────────────────────────────┐│
│ │ Colaborador        Contrato              Resultado        Acta*   ││
│ │ María Gómez 0012   Determinado →31/12    ● Apto           [____]  ││
│ │ Luis Reyes 0031    Indefinido            ⛔ Bloqueado: el   [Quitar]││
│ │                                          contrato no es de        ││
│ │                                          tiempo determinado       ││
│ │ Ana Soto 0044      Determinado →31/12    ● Apto · ⚠ 2 marcajes    ││
│ │                                          se marcarán para revisión││
│ │ Pedro Cruz 0050    Determinado →31/12    ⛔ Bloqueado: ya tiene    ││
│ │                                          una novedad pendiente    ││
│ └──────────────────────────────────────────────────────────────────┘│
│ ⛔ Quita los 2 colaboradores bloqueados para confirmar.  [Quitar todos│
│    los bloqueados]                                                   │
│                    [ ← Atrás ]  [ Registrar 48 novedades ] (disabled)│
└──────────────────────────────────────────────────────────────────────┘
```

- Resultado por fila: `Badge success` "Apto" o `Badge error` "Bloqueado: <motivo>"; marcajes posteriores como `Badge warning` "Se marcarán para revisión" (no bloquea).
- Mutuo consentimiento (CA-3.4.3): en el paso 1, "Referencia del acta" con `radiogroup` "Una referencia común" / "Una por colaborador"; si es por colaborador, aparece la columna **Acta** editable en la vista previa (input por fila con `aria-label="Referencia del acta de <nombre>"`).
- El botón confirmar dice el número exacto ("Registrar 46 novedades") y se habilita solo con 0 bloqueados; motivo en `aria-describedby`.
- Tabla con scroll interno (`max-h-[50dvh] overflow-y-auto`), encabezado `sticky`. Mobile: cada fila pasa a tarjeta (patrón `DataList`).
- Carga de vista previa: skeleton de filas; texto `role="status"` "Revisando 48 colaboradores…".
- Envío (≤ 15 s para 200, CA-3.4.7): botón `loading` + texto "Registrando 48 novedades. No cierres esta ventana." El cierre del diálogo se inhabilita mientras está en vuelo.
- Error todo-o-nada (CA-3.4.6, CB-3): `Alert error` "No se registró ninguna novedad. Falló Pedro Cruz (Cód 0050): <motivo>. Corrige o quítalo y vuelve a intentar." y la fila resaltada con `Badge error`.
- Éxito: "Se registraron 46 novedades de Vencimiento del término (lote L-0010)." con enlace "Ver lote en el Reporte de Novedades".

### P6. Reingreso (HU-3.5)

`Dialog sm:max-w-2xl`, un solo paso con secciones y un bloque final de resumen.

```
┌ Reingresar a María Gómez ────────────────────────────────── [X] ┐
│ Último periodo: 10/01/2023 → 15/12/2025 (Mutuo consentimiento)  │
│ Fecha de reingreso *  [ 05/03/2026 ]  (mínimo 16/12/2025)        │
│ Sucursal *            [ Naco ▾ ]                                 │
│   ⚠ Su sucursal anterior (Zona Oriental) está inactiva. Elige    │
│     una sucursal activa.                                         │
│ Horario base          [ Mañana 8–5 · L–V ▾ ] (opcional)          │
│ ┌ Contrato ─────────────────────────────────────────────────────┐│
│ │ Modo Obligatorio: Contrato nuevo * (inicio = fecha de reingreso)│
│ │ Modo Opcional:  ☐ Registrar contrato ahora                     ││
│ │ (campos de P3 embebidos)                                       ││
│ └────────────────────────────────────────────────────────────────┘│
│ ┌ Lo que se conserva y lo que no ───────────────────────────────┐│
│ │ ✓ Código interno 0012 y cédula 001-1234567-8.                 ││
│ │ ✓ PIN: se conserva; puede marcar con su PIN de siempre.       ││
│ │ ✓ Biometría vigente: salida hace 2 meses y consentimiento     ││
│ │   vigente. No necesita re-enrolarse.                          ││
│ │   — o —                                                       ││
│ │ ⚠ Biometría: requiere re-enrolamiento con nuevo consentimiento││
│ │   (salida hace 13 meses / consentimiento revocado). No podrá  ││
│ │   marcar con rostro hasta hacerlo.                            ││
│ │ ⚠ Dispositivos personales: los vínculos se revocaron con la   ││
│ │   baja. Deberá volver a vincular su celular.                  ││
│ │ ⓘ Antigüedad: empieza de cero desde el 05/03/2026. Su historial││
│ │   anterior sigue visible en la ficha.                         ││
│ └────────────────────────────────────────────────────────────────┘│
│ Nota *  [_______________________________________________] 0/500  │
│                                  [ Cancelar ] [ Reingresar ]     │
└──────────────────────────────────────────────────────────────────┘
```

- Fecha `min` = E + 1; si se escribe una anterior: "La fecha de reingreso debe ser posterior al 15/12/2025" (CA-3.5.4, CB-4).
- Sucursal: el selector solo lista activas (CA-3.8.5); si la anterior está inactiva, no se preselecciona (CA-3.5.9).
- Modo Obligatorio sin contrato: botón deshabilitado con motivo "Esta empresa exige contrato" (CA-3.1.3).
- El bloque biometría se calcula con la fecha de reingreso escrita (se actualiza al cambiarla: 12 meses desde E).
- Éxito: banner "María Gómez reingresó el 05/03/2026. [Enviar invitación para vincular su celular]" (reutiliza `handleSendInvite`); si requiere re-enrolamiento, se añade "Debe re-enrolar su biometría antes del primer marcaje facial."

**Reingreso en lote (CA-3.5.8):** mismo patrón de P5: paso 1 (fecha I, modalidad de contrato, horario base opcional, sucursal destino si alguna anterior está inactiva, nota), paso 2 vista previa por fila con "Apto" / "Bloqueado: la fecha debe ser posterior al dd/mm/aaaa" / "Bloqueado: su sucursal está inactiva; elige destino" y columnas **Biometría** ("Vigente" / "Re-enrolar") y **Dispositivos** ("Re-vincular"). Todo-o-nada.

### P7. Anulación de Novedad (HU-3.20)

```mermaid
flowchart TD
  D[Drawer Detalle de novedad] --> C{¿Sin depósito MT o < 48 h desde el registro?}
  C -- No --> X[Sin botón · texto: ya fue comunicada y no puede anularse]
  C -- Sí --> A[Modal Anular: efectos + nota]
  A --> S{Servidor}
  S -- OK --> OK[Novedad «Anulada» visible · colaborador restaurado · banner]
  S -- Rechazo --> E[Alert error · p. ej. ya comunicada]
```

```
┌ ¿Anular esta novedad? ──────────────────────────────────── [X] ┐
│ Desahucio del empleador · María Gómez · efectiva 30/11/2026     │
│ Puedes anularla porque: aún no se registró el depósito en el    │
│ Ministerio de Trabajo (o: faltan 31 h para cumplir 48 h).       │
│ ┌ Qué va a pasar ─────────────────────────────────────────────┐ │
│ │ • El cierre se deja sin efecto como si nunca hubiera         │ │
│ │   existido. No es una reapertura.                            │ │
│ │ • El periodo, el contrato y el horario base vuelven a su     │ │
│ │   estado anterior.                                           │ │
│ │ • (si E pasó) María vuelve a activo y se restauran 18 turnos │ │
│ │   y 2 excepciones.                                           │ │
│ │ • 3 marcajes «Requiere revisión: posterior a la baja» vuelven│ │
│ │   a su estado anterior.                                      │ │
│ │ ⚠ 4 intentos de marcaje rechazados en ese intervalo no se    │ │
│ │   recrean.                                                   │ │
│ └──────────────────────────────────────────────────────────────┘ │
│ Motivo de la anulación *  [____________________________] 0/500   │
│ La novedad seguirá visible como «Anulada» con tu nombre, la      │
│ fecha y este motivo.                                             │
│                          [ Cancelar ]  [ Anular novedad ] danger │
└──────────────────────────────────────────────────────────────────┘
```

- **Anulación múltiple del mismo lote (CA-3.20.5):** en el Reporte (P8) con filtro "Lote L-0010", selección de filas → `Anular N seleccionadas`. El modal muestra la lista, una sola nota, y avisa "Se creará una anulación y una auditoría por cada novedad". Filas no anulables: checkbox deshabilitado + motivo visible en la fila ("Ya depositada").
- **Baja previa:** nunca muestra `Anular` (CA-3.7.1).
- SUPERVISOR: no ve la acción (CA-3.20.6).
- Vista posterior: ver P2.c (tarjeta "Anulada").

### P8. Reporte de Novedades (HU-3.6, Should)

**Ubicación:** `/admin/reportes`, quinta categoría **"Novedades"** en el `tablist` existente (tras Auditoría). Reutiliza la barra de filtros, el botón `Exportar CSV (Excel)` y el patrón de tabla de reportes.

```
Reportes  [Asistencia][Horas][Nómina][Auditoría][Novedades]
┌ Bento ───────────────────────────────────────────────────────────────┐
│ [Vigentes 37] [Comunicación pendiente 4] [Por vencer 1] [Vencidas 0] │
└──────────────────────────────────────────────────────────────────────┘
┌ Filtros ─────────────────────────────────────────────────────────────┐
│ Desde [01/11] Hasta [30/11]  Tipo [Todos ▾]  Sucursal [Todas ▾]       │
│ ☐ Incluir sucursales inactivas  Estado [Todos ▾] Comunicación [Todas▾]│
│ Lote [Todos ▾]                                   [⤓ Exportar CSV]     │
└──────────────────────────────────────────────────────────────────────┘
┌ Tabla ───────────────────────────────────────────────────────────────┐
│☐│Colaborador │Cédula │Tipo │Causa │F. efectiva│Inicia│Límite com.│   │
│ │            │       │     │      │           │      │           │   │
│  … │Depósito │Estado │Nota │Usuario │ (Ver)                           │
└──────────────────────────────────────────────────────────────────────┘
```

- **Columnas (CA-3.6.1, mismo orden que el CSV):** Colaborador, Cédula, Tipo, Causa, Fecha efectiva, Quién inicia, Fecha límite de comunicación, Fecha de depósito, Estado, Nota, Usuario. Columna extra de interfaz (no exportada): selección y `Ver`. La nota se trunca a 1 línea con el texto completo en el drawer (no en tooltip).
- **Estado:** Vigente (success) / Anulada (neutral) / Sin efecto (neutral). **Comunicación:** chip `LegalDeadlineChip` (Pendiente, Por vencer, Vencida (Art. 93/100: se reputa sin justa causa), Depositada, No aplica).
- **Filtros:** fechas, tipo, sucursal (con "Incluir sucursales inactivas", CA-3.8.5), estado, estado de comunicación y lote (para CA-3.20.5).
- **Exportar CSV (CA-3.6.2):** exporta exactamente las filas filtradas; el botón muestra el conteo "Exportar 100 filas". Nombre sugerido `checkin_novedades_AAAA-MM-DD.csv`.
- Mobile: tabla con scroll horizontal dentro del contenedor y primera columna `sticky` (como los demás reportes); el CSV sigue disponible.
- Permisos: ADMIN y HR. SUPERVISOR: la categoría no aparece (ver Q7).

### P9. Bajas previas (HU-3.7)

- **Cómo se ven:** en la ficha (badge `Baja previa sin causa registrada`, `History`, neutral), en la tabla de Colaboradores (badge junto a `Inactivo`) y en el Reporte (Tipo "Baja previa sin causa registrada"; Comunicación "No aplica"). Fecha efectiva con la marca "Fecha estimada" y su procedencia ("Última desactivación auditada" o "Fecha de migración").
- Filtro en Colaboradores: estado → "Baja previa sin causa".
- **Completar causa (una sola vez):** botón `Completar causa` en la tarjeta/drawer (ADMIN/HR). Abre P4 en modo "completar": paso 1 sin "Baja previa"; fecha efectiva precargada (editable, ver Q9); en el paso 3, aviso: "Solo puedes completar la causa una vez. Después no podrás cambiarla ni anularla." Botón final: `Completar causa`.
- Tras completar: el badge desaparece; la tarjeta muestra el tipo real y la línea "Completada el dd/mm por <usuario> · era Baja previa sin causa registrada". El botón `Completar causa` ya no aparece.
- Nunca se muestra `Anular`.

### P10. Turnos `/admin/turnos` (CA-3.3.1, CA-3.2.2, CA-3.3.11)

**Tabla de colaboradores (`collaborators-shifts-table.tsx`):**
- Columna Estado: `Activo` / `En preaviso hasta dd/mm` (warning) / `Inactivo desde dd/mm/aaaa` (neutral).
- Columna Horario o Turno: "Horario base: Mañana 8–5 · desde 01/09/2026"; para inactivos "Horario cerrado el dd/mm/aaaa" (ya existe la cadena "Horario cerrado").
- Filtro Estado: añade "En preaviso". Por defecto se mantiene "Todos los estados" (sin cambio de comportamiento).
- Selección por lote: los **inactivos** tienen la casilla deshabilitada con `aria-describedby` "Inactivo: no admite turnos ni cambios por lote". "Seleccionar todos" ignora inactivos.
- Modal `collaborator-shift-modal.tsx`: sección renombrada a **"Horario base"**; muestra "Vigente desde dd/mm/aaaa" y el enlace "Ver historial de horario base" (a la ficha, pestaña Horario base). Asignar otra plantilla pide "Vigente desde" (por defecto el lunes de la semana visible) y muestra el mismo bloque "Lo que va a pasar" de P2.b. Casilla "Colaborador activo" sustituida según §3.1.

**Grilla semanal (`week-grid.tsx` / `day-view.tsx`):**
- Días > E de un colaborador con Novedad: celda no interactiva con texto muted "Sin relación laboral" (icono `Ban`, `aria-label` "Sin relación laboral desde el dd/mm"). Sin menú de celda.
- Días ≤ E en preaviso: la fila lleva el badge "En preaviso hasta dd/mm"; la celda de E muestra un marcador de texto "Último día".
- Colaboradores inactivos toda la semana: no aparecen por defecto en la grilla; con el filtro "Inactivos" se muestran con sus turnos históricos en solo lectura.
- Cambio de horario base a mitad de semana: las celdas anteriores a F2 conservan la plantilla anterior y las siguientes la nueva (sin estilo especial; la leyenda explica "El horario base cambió el dd/mm").

### P11. Sucursales: tabla, filtro y badge (HU-3.8, HU-3.9)

```
Sucursales                                   [+ Agregar sucursal]
┌ [🔍 Buscar sucursal…]   Estado: (•) Activas ( ) Inactivas ( ) Todas ┐
└──────────────────────────────────────────────────────────────────────┘
│Sucursal          │Dirección │Geocerca │Estado               │Acciones           │
│Naco · 24 activos │…         │…        │[Activa][Con geocerca]│[Editar][Desactivar]│
│Zona Oriental     │…         │…        │[Inactiva desde 02/11]│[Editar][Reactivar] │
│ 0 activos · 3 dispositivos suspendidos                                        │
```

- Filtro de estado como **segmented control** (`radiogroup`, patrón de Redondeo del override de configuración), por defecto "Activas".
- Badge `Activa` (success, `CircleCheck`) / `Inactiva desde dd/mm/aaaa` (neutral, `CircleSlash`). La geocerca se sigue mostrando como segundo badge.
- Acciones: `Desactivar` (`PowerOff`, `secondary`) y `Reactivar` (`Power`, `secondary`): **solo ADMIN** (CA-3.8.10). `Eliminar` se mantiene para sucursales sin historial.
- Sucursal inactiva: fila con texto en `text-muted` para nombre secundario y subtítulo "0 colaboradores activos · N dispositivos suspendidos".
- EmptyState del filtro "Inactivas": "No hay sucursales inactivas".

**Selectores de sucursal en todo el panel (CA-3.8.5):** Colaboradores, Turnos, Asistencia, Reportes, Dispositivos, alta y lotes. Por defecto solo activas; donde es filtro (no asignación), se añade la casilla "Incluir inactivas" y las opciones inactivas se muestran como "Zona Oriental (Inactiva)" (en `<option>` el texto es la única señal posible). En **selectores de asignación** (alta, reingreso, reasignar, cambiar sucursal en lote) las inactivas **nunca** aparecen.

### P12. Desactivar sucursal (HU-3.8)

```mermaid
flowchart TD
  A[Desactivar] --> U{¿Es la única activa?}
  U -- Sí --> X1[Diálogo informativo: la empresa debe tener al menos una sucursal activa]
  U -- No --> E{¿Colaboradores activos N>0 o supervisores M>0?}
  E -- Sí --> B[Diálogo bloqueado: listas + Reasignar todos / Gestionar supervisores]
  B -->|Reasignar todos a X| RL[Lote Etapa 2 CHANGE_BRANCH] --> E
  E -- No --> C[Diálogo confirmar: efectos en dispositivos + nota]
  C --> S{Servidor}
  S -- OK --> OK[Badge Inactiva · banner con N dispositivos suspendidos]
  S -- Error --> ER[Alert error en el diálogo]
```

**Estado bloqueado (CA-3.8.2, CA-3.8.3):**

```
┌ No se puede desactivar «Zona Oriental» todavía ────────────── [X] ┐
│ ⛔ Tiene 5 colaboradores activos y 1 supervisor con ámbito en ella.│
│ Colaboradores activos (5)                                          │
│  (AV) María Gómez · 0012   (AV) Luis Reyes · 0031   …              │
│ Reasignar todos a  [ Naco ▾ ]   [ Reasignar 5 colaboradores ]      │
│ ⓘ Se registra una auditoría por colaborador.                       │
│ Supervisores con este ámbito (1)                                   │
│  Carlos Díaz (SUPERVISOR)            [ Gestionar en Usuarios ↗ ]   │
│ Los colaboradores inactivos conservan esta sucursal como dato      │
│ histórico y no impiden la desactivación.                           │
│                                                   [ Cerrar ]       │
└────────────────────────────────────────────────────────────────────┘
```

- Tras reasignar con éxito, el mismo diálogo se recalcula y, si N = 0 y M = 0, pasa al estado de confirmación sin cerrar (`role="status"`: "5 colaboradores reasignados a Naco. Ya puedes desactivar la sucursal.").
- Supervisores: enlace a `/admin/configuracion?tab=users` (se abre en la misma pestaña; ver Q10).

**Única sucursal activa (CA-3.8.4):** diálogo informativo: "La empresa debe tener al menos una sucursal activa. Crea o reactiva otra sucursal antes de desactivar esta." con `[+ Agregar sucursal]` y `[Cerrar]`. En la tabla, el botón `Desactivar` de la única activa sigue visible (para que el motivo sea descubrible) y abre este diálogo.

**Confirmación (CA-3.8.1, CA-3.8.7):**

```
┌ ¿Desactivar «Zona Oriental»? ───────────────────────────────── [X] ┐
│ • Desaparece de los selectores; su historial se conserva intacto.  │
│ • 3 dispositivos quedarán suspendidos: no marcan, no se emparejan  │
│   y muestran «Sucursal inactiva». No se revocan.                   │
│ • No se podrán generar ni completar códigos QR u OTP para ella.    │
│ • Los marcajes pendientes de revisión siguen visibles en Asistencia│
│ Nota *  [__________________________________________________] 0/500 │
│                         [ Cancelar ] [ Desactivar sucursal ] danger│
└────────────────────────────────────────────────────────────────────┘
```

### P13. Reactivar sucursal, dispositivos y quiosco (HU-3.9, CA-3.8.6, CA-3.8.7)

**Reactivar:**
```
┌ ¿Reactivar «Zona Oriental»? ──────────────────────────────── [X] ┐
│ • Vuelve a los selectores y acepta marcajes.                      │
│ • 3 dispositivos suspendidos se reactivan sin re-emparejar.       │
│ • 1 dispositivo revocado durante la suspensión sigue revocado.    │
│ • Los colaboradores reasignados no vuelven automáticamente.       │
│ Nota *  [________________________________________________] 0/500  │
│                            [ Cancelar ] [ Reactivar sucursal ]    │
└───────────────────────────────────────────────────────────────────┘
```

**Dispositivos (`/admin/dispositivos`, `device-table.tsx`):** tercer estado **`Suspendido`** (warning, `PauseCircle`) además de `Activo` y `Revocado`, con subtítulo "Sucursal inactiva: Zona Oriental". Sobre un suspendido: `Revocar` sigue disponible (CB-16); `Emparejar`/QR/OTP deshabilitados con motivo "La sucursal está inactiva". En el modal de emparejamiento (`pair-qr-modal.tsx`) la sucursal inactiva no aparece en el selector.

**Quiosco (`/kiosk`) en sucursal inactiva (CB-15):** pantalla de bloqueo a pantalla completa, tema claro cálido por defecto, sin cámara ni teclado de PIN:

```
┌──────────────────────────────────────────────┐
│                 [Building2]                  │
│            Sucursal inactiva                 │
│   Este equipo está suspendido porque la      │
│   sucursal «Zona Oriental» fue desactivada.  │
│   No se pueden registrar marcajes aquí.      │
│   Si es un error, contacta al administrador  │
│   de tu empresa.                             │
│            10:42 a. m. · 10/11/2026          │
└──────────────────────────────────────────────┘
```
- Si había sesión abierta, el siguiente intento de marcaje recibe "Sucursal inactiva" y el quiosco pasa a esta pantalla. `role="alert"` al entrar; texto ≥ 18 px.
- Al reactivar la sucursal, el quiosco vuelve a la pantalla de marcaje sin re-emparejar (en su siguiente comprobación de estado).
- BYOD (`/marcar`) en sucursal inactiva: `Alert error` en el portal "Sucursal inactiva. No se pueden registrar marcajes en esta sucursal."
- Colaborador dado de baja (CA-3.3.13), en `/marcar`, `/login` y quiosco: "Colaborador sin relación laboral vigente. Si crees que es un error, comunícate con Recursos Humanos." 0 marcajes.

---

## 5. Especificación de componentes ricos

- **Bento de la ficha (4 tarjetas `BentoCard`):** Periodo vigente (tone `brand`, `History`, cifra = antigüedad "1 a 8 m"); Contrato vigente (tone `info`, `FileText`, modalidad + vence); Horario base (tone `neutral`, `CalendarClock`); Novedades (tone `warning` si hay comunicación pendiente, si no `neutral`, `Scale`). Sin deltas porcentuales (no aplican a datos legales).
- **Bento del Reporte:** Vigentes (success), Comunicación pendiente (warning), Por vencer (warning), Vencidas (error). Cada tarjeta es un filtro rápido (`href` con query) para no duplicar controles.
- **Listados de alta fidelidad:** filas con `DenseAvatar`, nombre en `font-bold`, subtítulo `text-xs text-muted tabular-nums` "Cód · Cédula"; fechas y horas `tabular-nums`.
- **Sin gráficos** en 3A (justificado en §2).

### Componentes: reutilizados frente a nuevos

| Componente | Estado | Dónde | Notas |
|---|---|---|---|
| `Dialog` (`src/components/ui/dialog.tsx`) | Reutilizado | P1, P3–P7, P12, P13 | Hoja inferior < 640 px; usar `maxWidthClass` `sm:max-w-2xl`/`3xl`. |
| `SlideDrawer` | Reutilizado | Detalle de novedad | Corregir el `id` fijo `slide-drawer-title` (usar `useId`) si se abren dos instancias (aviso al arquitecto). |
| `Badge`, `Alert`, `Button`, `Field/Input/Select`, `EmptyState`, `PageHeader`, `DenseAvatar`, `BentoCard`, `skeleton-loaders`, `error-alert` | Reutilizados | Todas | Sin tokens nuevos. |
| Barra de lote + checkbox 44 × 44 (`collaborators-shifts-table.tsx`) | Reutilizado (patrón) | P5, tabla de Colaboradores | Se replica en `collaborators-table.tsx`. |
| `BulkShiftDialog` `CHANGE_BRANCH` | Reutilizado (acción) | P12 "Reasignar todos" | Misma acción del servidor de la Etapa 2. |
| `TabNav` de Configuración / tablist de Reportes | Reutilizados | P1, P8, P2 (pestañas de ficha) | Teclado ←/→, Home/End. |
| Exportar CSV de Reportes | Reutilizado | P8 | Nueva categoría. |
| `charCounter` (`src/lib/ui/review-presentation.ts`) | Reutilizado | `NoteField` | — |
| **`NoteField`** | Nuevo (extracción) | P1, P4–P7, P9, P12, P13 | Textarea 5–500 con contador; hoy duplicado en `reject-form.tsx`, `bulk-confirm.tsx`, `punch-detail.tsx`. |
| **`NovedadDialog`** (asistente 3 pasos) | Nuevo | P4, P9 | Modo `registrar` y `completar-baja-previa`. |
| **`NovedadTypePicker`** | Nuevo | P4, P5 | `radiogroup` agrupado por clase; prop `allowedTypes`. |
| **`StepIndicator`** | Nuevo | P4, P5 | `<ol>` con `aria-current="step"`. |
| **`LegalDeadlineChip`** | Nuevo | P2, P4, P8 | Estados de la tabla de §4 P4.b. |
| **`ProtectionDeclaration`** | Nuevo | P4 (desahucio, despido) | Fieldset de preguntas Sí/No sin valor por defecto. |
| **`NoticePanel`** (preaviso Art. 76) | Nuevo | P4 | — |
| **`EffectsSummary`** ("Qué va a pasar") | Nuevo | P2.b, P4, P6, P7, P12, P13 | Lista de efectos con conteos; skeleton mientras calcula. |
| **`BulkPreviewTable`** | Nuevo | P5, reingreso en lote | Apto/Bloqueado por fila, "Quitar", "Quitar todos los bloqueados". |
| **`EmploymentTimeline`** | Nuevo | P2.a | `<ol>` de periodos con contratos y tramos. |
| **`NovedadCard`** + **`NovedadDetailDrawer`** | Nuevos | P2.c, P8 | — |
| **`ContractDialog`** | Nuevo | P3, P6 (embebido) | — |
| **`ReingresoDialog`** | Nuevo | P6 | Bloque "Lo que se conserva y lo que no". |
| **`BranchDeactivateDialog`** / **`BranchReactivateDialog`** | Nuevos | P12, P13 | Estados: única activa, bloqueado, confirmar. |
| **`SegmentedFilter`** | Nuevo (extracción) | P11 | Del patrón "Selector segmentado de Redondeo". |
| **`KioskBranchInactive`** | Nuevo | Quiosco | Pantalla de bloqueo. |

---

## 6. Estados de UI por pantalla

| Pantalla | Cargando | Vacío | Error | Éxito | Deshabilitado / sin permiso |
|---|---|---|---|---|---|
| P1 Modo contrato | Skeleton de 2 tarjetas + textarea | — | `Alert error` "No se pudo guardar el modo de contrato. Inténtalo de nuevo." (conserva nota) | Inline "Guardado a las 3:42 p. m." + resumen | Guardar deshabilitado hasta cambio + nota; HR: solo lectura con `Lock` |
| P2 Ficha | Skeleton de cabecera, 4 Bento y lista | Historial: "Sin periodos registrados" (no debería ocurrir; texto de resguardo). Novedades: `EmptyState` "Sin novedades registradas" | `error-alert` con "Reintentar" | Banners tras cada acción | SUPERVISOR: sin botones de acción; 404 si es de otra empresa: "El colaborador no existe o no pertenece a esta empresa" |
| P3 Contrato | — | — | Solape junto al campo; servidor en `Alert` | "Contrato registrado desde dd/mm/aaaa." | Registrar deshabilitado hasta completar |
| P4 Novedad | Paso 3: skeleton en "Qué va a pasar" | — | Resumen de errores + por campo; servidor en paso 3 | Banner con plazo MT | `Continuar` deshabilitado por bloqueo Art. 75; tipos deshabilitados por novedad pendiente; SUPERVISOR: no ve acción, servidor "Sin permiso" |
| P5 Lote | Skeleton de filas en vista previa; botón `loading` al enviar | Selección vacía: barra oculta | Todo-o-nada con colaborador identificado | "Se registraron N novedades (lote L-…)" | Confirmar deshabilitado con ≥ 1 bloqueado; > 200 o selección mixta |
| P6 Reingreso | Skeleton del bloque "Lo que se conserva" | — | Fecha ≤ E, sucursal inactiva, "Esta empresa exige contrato" | Banner + CTA invitación | Reingresar deshabilitado sin contrato en modo Obligatorio |
| P7 Anulación | Skeleton de efectos | — | "La novedad ya fue comunicada y no puede anularse" | "Novedad anulada. María Gómez vuelve a estar activa." | Botón ausente si no procede; SUPERVISOR sin acción |
| P8 Reporte | Skeleton de Bento + tabla | `EmptyState` "No hay novedades con estos filtros" + "Limpiar filtros" | `error-alert`; CSV: "No se pudo generar el archivo CSV." | Descarga + `role="status"` "Se exportaron 100 filas" | Exportar deshabilitado con 0 filas; categoría oculta a SUPERVISOR |
| P9 Baja previa | — | — | Servidor en paso 3 | "Causa completada." | `Completar causa` ausente tras completarla |
| P10 Turnos | Skeleton existente (`skeleton.tsx`) | Existentes | Existentes (`action-error.tsx`) | Banner existente | Casillas de inactivos deshabilitadas; celdas "Sin relación laboral" |
| P11 Sucursales | Skeleton de filas | "No hay sucursales inactivas" | `Alert error` | Banner | `Desactivar`/`Reactivar` solo ADMIN |
| P12/P13 | Skeleton de listas del diálogo | — | `Alert error` en el diálogo | "Sucursal desactivada. 3 dispositivos quedaron suspendidos." / "Sucursal reactivada. 3 dispositivos se reactivaron." | Confirmar deshabilitado sin nota; bloqueado con N o M > 0 |
| Quiosco | — | — | — | — | Pantalla "Sucursal inactiva" |

---

## 7. Design system aplicado

- **Fuente:** `D:/EquipoDev-Memoria/GeboArt.Dev/Proyectos/CheckIn/Documentacion/design-system/checkin/MASTER.md` + overrides `pages/configuracion.md` (P1), `pages/reportes.md` (P8), `pages/turnos.md` (P10). **Sin override nuevo** y **sin tokens nuevos**.
- **Color:** `bg-bg`, `bg-surface`, `bg-surface-muted`, `bg-brand-soft`, `text-fg`, `text-muted`, `text-brand`, `border-border`, `border-input`, `outline-ring`; tonos `success`/`warning`/`error`/`info`/`neutral` de `tones.ts`. Mapeo semántico fijo: Vigente/Apto/Activa/Depositada → success; Pendiente/Por vencer/En preaviso/Suspendido/advertencias legales → warning; Bloqueado/Vencida/bloqueo legal → error; plazo > 24 h → info; Inactivo/Anulada/Sin efecto/Baja previa → neutral.
- **Tipografía:** Hanken Grotesk; títulos de diálogo `text-lg font-bold`; cuerpo `text-sm`/`text-base`; etiquetas de grupo `text-xs uppercase tracking-wider` (12 px mínimo); `tabular-nums` en fechas, horas, conteos, cédula y código.
- **Formatos:** fecha `DD/MM/AAAA` (`DD/MM` en badges compactos), hora 12 h "3:30 p. m.", zona `America/Santo_Domingo`.
- **Forma y sombra:** tarjetas `rounded-2xl border border-border/80 shadow-card` (como las tablas de la Etapa 2); campos y botones `rounded-md`; badges `rounded-full`.
- **Espaciado:** `space-y-6` entre bloques de página, `space-y-4` dentro de diálogos, `p-3.5`/`p-4` en fieldsets.
- **Deshabilitado:** con tokens (`bg-surface-muted text-muted`), **no** `opacity-50`. Nota: ui-ux-pro-max y ADR 019 §5.2 sugieren `opacity-50`; prevalece MASTER §9 (anti-patrón).

---

## 8. Checklist de accesibilidad WCAG 2.1 AA

- [x] **Contraste ≥ 4.5:1:** solo pares ya verificados en `src/lib/ui/contrast.test.ts` (texto de tono sobre fondo de tono, `text-muted` sobre `bg-surface`). No hay pares nuevos.
- [x] **Elementos gráficos ≥ 3:1:** marcador de periodo cerrado con `border-input`; bordes de radio y checkbox con `border-input`/`accent-brand`.
- [x] **Objetivos ≥ 44 × 44 px:** checkboxes de selección envueltos en `label` `min-h-11 min-w-11`; radios de tarjetas y Sí/No con fila ≥ 44 px; botones `size="md"`.
- [x] **Foco visible:** `:focus-visible` global (2 px `--ring`, offset 2 px); `scroll-padding` para el pie fijo del diálogo y la barra inferior.
- [x] **Teclado:** Tab/Shift+Tab en orden visual; ↑↓←→ dentro de cada `radiogroup`; Espacio marca checkbox/radio; Enter envía el paso; Escape cierra diálogo o drawer y el foco vuelve al disparador; tablists con ←/→/Home/End.
- [x] **Gestión de foco:** al abrir un diálogo, foco en el título o en `data-autofocus` (primer radio del tipo); al cambiar de paso, foco en el encabezado del paso; al error del servidor, foco en el `Alert`.
- [x] **Anuncios:** un único `role="status"` por zona (paso actual, "Revisando N colaboradores…", resultado del lote, exportación); errores con `role="alert"`. El plazo 48 h **no** usa `aria-live` (evita anuncios por minuto).
- [x] **Estado nunca solo por color:** todos los badges con texto e icono; Anulada además de tachado lleva texto.
- [x] **Deshabilitados con motivo:** `aria-disabled` + `aria-describedby` al texto del motivo visible (no tooltip).
- [x] **Formularios:** etiqueta visible, `aria-required`, error junto al campo con `aria-describedby`, resumen de errores enfocable en el asistente.
- [x] **Tablas:** `<caption class="sr-only">`, `th scope="col"`, botones con `sr-only` del nombre del colaborador ("Registrar novedad de María Gómez").
- [x] **Línea de tiempo:** `<ol>` con `aria-label`; cada periodo con `h3`; fechas abiertas con `sr-only` "sin fecha de fin".
- [x] **Movimiento:** sin animaciones nuevas; respeta `prefers-reduced-motion`.

---

## 9. Responsive

| Ancho | Comportamiento |
|---|---|
| ≥ 1024 px | Shell con sidebar; ficha con Bento de 4 columnas; diálogos centrados (`sm:max-w-2xl`/`3xl`); drawer lateral `lg`. |
| 640–1023 px | Topbar + barra inferior; Bento de 2 columnas; tablas con scroll interno; diálogos centrados. |
| < 640 px | Diálogos como hoja inferior (85 dvh) con pie de botones fijo; asistente con un paso por pantalla; tablas de vista previa y reporte como tarjetas (`DataList`) o scroll interno con primera columna fija; botones a ancho completo; tablist con scroll horizontal. Sin scroll horizontal de página a 360 px. |

Sin pérdida de datos: las tarjetas móviles de la vista previa del lote muestran nombre, código, contrato, resultado y acción "Quitar"; la línea de tiempo es la misma lista vertical en todos los anchos.

---

## 10. Decisiones visuales para README

1. **Baja solo por Novedad.** El interruptor Activar/Desactivar se sustituye por "Registrar novedad" y "Reingresar"; ninguna pantalla desactiva a un colaborador sin Novedad.
2. **Ficha del colaborador como página.** `/admin/empleados/[id]` concentra estado, historial laboral, horario base y novedades, y es enlazable desde reportes y notificaciones.
3. **Asistente de Novedad en 3 pasos.** Tipo, datos según la causa de la Ley 16-92 y revisión con "Qué va a pasar"; los bloqueos legales (Art. 75) impiden avanzar y las advertencias (Arts. 79, 90) no.
4. **Plazo de 48 h como chip de estado.** Muestra la fecha límite y las horas restantes con tono por urgencia, sin contador animado.
5. **Lote todo-o-nada con vista previa.** Cada colaborador se valida como Apto o Bloqueado y la confirmación solo se habilita sin bloqueados.
6. **Anulación sin reapertura.** La Novedad anulada queda visible con su nota; la línea de tiempo muestra el estado como si el cierre nunca hubiera existido.
7. **Sucursal inactiva, no borrada.** Filtro Activas/Inactivas, badge "Inactiva desde", bloqueo con reasignación en lote y dispositivos "Suspendido".
8. **Sin tokens ni librerías nuevas.** Todo se construye con los componentes de `src/components/ui/` y el `MASTER.md` vigente.

---

## 11. Necesidades de datos para el arquitecto (sin endpoints)

- **Colaboradores (tabla):** estado derivado (Activo, En preaviso hasta, Inactivo desde, Baja previa), contrato vigente (modalidad, fin) o "Sin contrato", bandera "empresa exige contrato", ¿tiene historial? (para decidir el contenido del diálogo Eliminar).
- **Ficha:** periodos de servicio (inicio, fin, Novedad de cierre), contratos por periodo (modalidad, inicio, fin, descripción de obra, causa de cierre), tramos de horario base (plantilla, días, horario, desde, hasta), novedades (todas, con estado y datos de anulación), antigüedad del periodo vigente, alerta Art. 73 (fecha T y si hay marcajes posteriores), estado biométrico y de consentimiento.
- **Novedad (vista previa del paso 3):** número de turnos y excepciones que se eliminarán, número de marcajes con fecha > E, novedad pendiente existente, mínimo legal de preaviso, fecha límite de comunicación y si cae en día no laborable (con el calendario de Feriados), fecha límite de pago (+10 días).
- **Catálogos:** tipos del Anexo A con clase, artículos, campos requeridos y si admiten lote; ordinales del Art. 88 (19) y del Art. 97 (14) con su texto.
- **Lote:** resultado por colaborador (Apto/Bloqueado + motivo, marcajes que irán a revisión), identificador de lote.
- **Reingreso:** fecha E del último periodo, sucursal anterior y si está activa, elegibilidad biométrica (meses desde E, consentimiento vigente), número de dispositivos BYOD revocados.
- **Anulación:** si procede y por qué condición (sin depósito / dentro de 48 h y hasta cuándo), turnos y excepciones a restaurar, marcajes en revisión que vuelven, intentos rechazados en el intervalo.
- **Reporte:** las 11 columnas de CA-3.6.1 + lote + sucursal (incluidas inactivas) + estado de comunicación calculado; conteos para el Bento.
- **Sucursales:** estado y fecha de desactivación, colaboradores activos asignados (lista), supervisores con ámbito (lista), dispositivos por estado (activos, suspendidos, revocados durante la suspensión), si es la única activa.
- **Quiosco/BYOD:** estado de la sucursal del dispositivo y motivo de rechazo ("Sucursal inactiva", "Colaborador sin relación laboral vigente").

---

## 12. Trazabilidad

### 12.1 Pantallas ↔ criterios de aceptación

| Pantalla | CA cubiertos |
|---|---|
| P1 Modo de contrato | CA-3.1.1, 3.1.2 (valor inicial "Opcional" marcado como actual), 3.1.5, 3.1.6, 3.1.7 |
| P2 Ficha (estado, alertas) | CA-3.1.4, 3.1.5, 3.2.6, 3.3.11, 3.5.6, 3.7.1 |
| P2.a Historial laboral | CA-3.2.3, 3.2.4, 3.5.5, 3.20.3 |
| P2.b Horario base | CA-3.2.1, 3.2.2, 3.2.3 |
| P2.c Novedades + drawer | CA-3.3.4, 3.3.9, 3.3.16, 3.20.1, 3.20.2 |
| P3 Contrato nuevo | CA-3.1.3, 3.2.1, 3.2.6, 3.2.7, 3.5.2 |
| P4 Novedad individual | CA-3.3.1 a 3.3.16 |
| P4.e Datos complementarios | CA-3.3.8, 3.3.9 |
| P5 Lote | CA-3.4.1 a 3.4.7; CB-1, CB-2, CB-3 |
| P6 Reingreso (individual y lote) | CA-3.1.3, 3.5.1 a 3.5.9; CB-4, CB-5 |
| P7 Anulación | CA-3.20.1 a 3.20.6; CB-10, CB-11 |
| P8 Reporte | CA-3.6.1, 3.6.2, 3.6.3, 3.20.5 |
| P9 Bajas previas | CA-3.7.1, 3.7.2 (filtro "Baja previa sin causa" permite verificar) |
| P10 Turnos | CA-3.2.2, 3.3.1, 3.3.10, 3.3.11 |
| P11 Sucursales tabla y selectores | CA-3.8.5, 3.8.8, 3.8.10 |
| P12 Desactivar | CA-3.8.1, 3.8.2, 3.8.3, 3.8.4, 3.8.7, 3.8.9; CB-13, CB-14 |
| P13 Reactivar, dispositivos, quiosco | CA-3.3.13, 3.8.6, 3.8.7, 3.9.1, 3.9.2; CB-15, CB-16 |

### 12.2 Comandos `search.py` ejecutados

Script: `C:/Users/geboa/.claude/plugins/synced/…/ui-ux-pro-max~g3/.claude/skills/ui-ux-pro-max/scripts/search.py` (intérprete `python`). No se ejecutó `--design-system --persist` porque `MASTER.md` ya existe.

| Consulta | Resultado | Aplicado |
|---|---|---|
| `"timeline history audit" --domain ux` | 0 resultados | Reintento abajo |
| `"timeline" --domain ux` | 0 resultados | **Fallback sin coincidencia**: lista vertical semántica `<ol>` (criterio propio + MASTER §8) |
| `"multi-step form validation" --domain ux` | Progress Indicators; Submit Feedback; Form Labels | `StepIndicator` "Paso 2 de 3", loading→éxito/error, etiquetas visibles |
| `"bulk actions preview" --domain ux` | Bulk Actions (checkbox + barra); Confirmation Messages | Barra de lote de la Etapa 2 + banner de éxito |
| `"destructive confirmation" --domain ux` | Confirmation Dialogs | Paso 3 de revisión y diálogos de anulación y desactivación |
| `"error messages inline" --domain ux` | Error Messages (`role=alert`); Error Placement (`aria-describedby`) | Resumen de errores + error por campo |
| `"disabled state explanation" --domain ux` | Disabled States (opacity-50) | **Descartado** por MASTER §9; se usa token + motivo visible |
| `"countdown deadline" --domain ux` | 0 resultados | Reintento abajo |
| `"time limit" --domain ux` | 0 resultados | **Fallback sin coincidencia**: `LegalDeadlineChip` estático sin `aria-live` |
| `"table filters" --stack nextjs` | 0 resultados | Reintento abajo |
| `"data table" --domain ux` | Table Handling (scroll o tarjetas); Bulk Actions | Scroll interno / `DataList` < 640 px |
| `"progressive disclosure" --domain ux` | 1 resultado no pertinente (tipografía) | No aplicado; campos condicionales por tipo según la Spec |

---

## Preguntas abiertas

- **Q1 (C2 de la Spec, afecta microcopy de P7):** ¿la anulación procede con **cualquiera** de las condiciones (sin depósito **o** < 48 h) o con **ambas**? El diseño muestra la condición vigente en texto; cambia solo esa línea.
- **Q2:** ¿la ficha `/admin/empleados/[id]` es visible para SUPERVISOR en solo lectura (limitada a su ámbito) o no la ve?
- **Q3:** "Quién inicia" se precarga por tipo. ¿Debe quedar bloqueado en los tipos donde es inherente (desahucio del empleador, dimisión, muerte) o siempre editable?
- **Q4:** ¿se permite "Vencimiento del término" a un colaborador sin contrato de tiempo determinado (empresa Opcional, CB-6)? Propuesta: bloquear en individual igual que en lote ("modalidad de contrato compatible", CA-3.4.4).
- **Q5:** en la dimisión, la comunicación al Ministerio la hace el trabajador (Art. 100). ¿Se mantiene el texto de CA-3.3.4 "Comunicar al Ministerio de Trabajo antes de…" o se cambia a "El trabajador debe comunicarla antes de…"? ¿Se avisa la caducidad de 15 días del Art. 98 como en el despido?
- **Q6:** en el lote, ¿los tipos no permitidos se muestran atenuados dentro del selector o basta el recuadro explicativo (propuesta actual, más accesible)?
- **Q7:** ¿el Reporte de Novedades es visible para SUPERVISOR (solo su ámbito) o solo para ADMIN y HR?
- **Q8:** ¿cerrar el asistente de Novedad con datos llenos debe pedir confirmación ("¿Descartar los datos?")? Hoy `Dialog` cierra directo con Escape o clic en el fondo.
- **Q9:** al completar una baja previa, ¿la fecha efectiva estimada se puede corregir o solo se completa la causa?
- **Q10:** "quitar el ámbito" a un supervisor (CA-3.8.3): ¿se hace desde el diálogo de desactivación o se enlaza a Usuarios administrativos (propuesta actual)?
- **Q11:** ¿el horario base conserva una fecha de fin propia (el "Por tiempo indefinido / fecha de término" del modal de Turnos actual) o su fin lo determinan solo el cambio de plantilla y la Novedad?
- **Q12:** ¿registrar un contrato nuevo (P3) exige nota obligatoria como el resto de acciones auditadas?
- **Q13 (legal, Anexo A):** textos oficiales de los 19 ordinales del Art. 88 y los 14 del Art. 97 para los selectores, validados por el abogado laboral antes de implementar.

---

Diseño UX listo para el arquitecto.

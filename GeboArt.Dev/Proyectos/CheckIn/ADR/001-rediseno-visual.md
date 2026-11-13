# ADR 001: Rediseño visual (sistema de diseño propio con Agendrix como referencia)

- Fecha: 2026-10-12
- Estado: propuesto (pendiente de aprobación del dueño)
- Spec: `docs/specs/rediseno-visual-agendrix.md` (APROBADA; la sección 9 manda sobre la sección 8)
- Autor: Arquitecto

## 1. Contexto

Historias cubiertas, con las decisiones de la sección 9 de la spec ya aplicadas:

| Historia | Cobertura en este ADR |
|---|---|
| H1 Tablero de referencia | La sección 2.1 (paleta, tipografía y componentes con notas de diferencia frente a Agendrix) sirve de propuesta. El dueño la valida en el preview del PR (P8). |
| H2 Sistema visual consistente | Tokens en `globals.css` y componentes en `src/components/ui/`. |
| H3 Marcaje en celular | Rediseño de `/marcar`, estado actual (P9), reloj y botones de al menos 44×44 px (P10). |
| H4 Login con identidad | Logotipo tipográfico (P6), etiquetas visibles y errores accesibles. |
| H5 Panel ordenado | Navegación según el rol, tablas o tarjetas, badges de estado y estados vacíos. |
| H6 Responsive 360 px | Patrón tabla en escritorio y lista de tarjetas en móvil. Ancho máximo de lectura. |
| H7 WCAG 2.2 AA | Contrastes verificados (abajo), foco visible y `prefers-reduced-motion`. |
| H8 Modo oscuro (Must por P1) | Tokens con variante `prefers-color-scheme: dark`. |
| H9 Landing / H10 Ilustraciones | **Fuera** (P4, P5). `/` sigue redirigiendo a `/login`. |

Estado actual que se revisó: `globals.css` fuerza `Arial` en `body` y carga Geist sin usarla. Las clases se repiten a mano en `src/app/admin/ui.ts` y `src/app/login/forms.tsx` con `zinc-*` y `dark:`. `/admin` muestra el tipo de marcaje crudo (`CLOCK_IN`) y las banderas en inglés. Los estados se comunican solo con color (`text-amber-600`). La navegación muestra "Sucursales" y "Empleados" a `SUPERVISOR` aunque luego lo redirige (H5 pide que no las vea). Los botones deshabilitados usan `opacity-50`, que no garantiza 3:1 (H3). `next.config.ts` tiene `cacheComponents: true`.

## 2. Decisión

### 2.1 Sistema de tokens (Tailwind v4, `src/app/globals.css`)

- Variables semánticas en `:root` y su versión oscura en `@media (prefers-color-scheme: dark) { :root { ... } }`. Se exponen a Tailwind con `@theme inline` (por ejemplo `--color-brand: var(--brand)`), de modo que las clases (`bg-brand`, `text-muted`, `border-input`...) cambian solas con el tema. **Los componentes no usan `dark:` ni `zinc-*`**: todo pasa por tokens.
- `color-scheme: light dark` en `:root` para controles nativos (select, date y scrollbar).
- Marca reemplazable (P7): todo lo de marca sale de 4 variables (`--brand`, `--brand-hover`, `--brand-contrast` y `--brand-soft`). Para la futura marca blanca bastará con sobrescribirlas por empresa (`Company.brandColor` ya existe en el schema y **no se usa en esta entrega**).
- Base global: `body` usa `var(--font-sans)` (se elimina Arial). `:focus-visible` lleva un contorno de 2 px `--ring` con separación de 2 px. `@media (prefers-reduced-motion: reduce)` anula transiciones y animaciones. `font-variant-numeric: tabular-nums` se aplica en horas y cifras mediante la utilidad `tabular-nums`.
- `layout.tsx` exporta `viewport.themeColor` con dos valores (claro `#4C3BCF` y oscuro `#101218`) según `media`.

#### Paleta

Color de marca **"Añil CheckIn" `#4C3BCF`**: un violeta azulado, en el lado opuesto del círculo cromático respecto del teal de Agendrix `#0f6973` (P2). Contrastes calculados con la fórmula de luminancia relativa de WCAG 2.x:

| Token | Claro | Oscuro | Uso |
|---|---|---|---|
| `--bg` | `#F7F7FA` | `#101218` | Fondo de página |
| `--surface` | `#FFFFFF` | `#1A1D26` | Tarjetas, tablas, campos |
| `--surface-muted` | `#EEF0F4` | `#232733` | Encabezado de tabla, botón deshabilitado |
| `--fg` | `#16181D` | `#ECEDF2` | Texto principal |
| `--muted` | `#5B6070` | `#A3A8B8` | Texto secundario |
| `--border` | `#E3E5EB` | `#2C3040` | Separadores decorativos (sin requisito 3:1) |
| `--input` | `#7D8294` | `#6B7085` | Borde de campos y botón secundario (no texto, al menos 3:1) |
| `--brand` | `#4C3BCF` | `#9D8FFF` | Acción principal, enlace activo, logotipo |
| `--brand-hover` | `#3D2EB0` | `#B3A8FF` | Hover y pulsado |
| `--brand-contrast` | `#FFFFFF` | `#101218` | Texto sobre `--brand` |
| `--brand-soft` | `#EDEBFB` | `#262145` | Fondo de la sección activa del menú |
| `--ring` | `= --brand` | `= --brand` | Indicador de foco |

Contrastes verificados (relación calculada):

| Par | Claro | Oscuro | Requisito |
|---|---|---|---|
| `--brand` / blanco (texto del botón) | **7.41:1** | n/a | 4.5 |
| `--brand` / `--bg` | 6.93:1 | 6.96:1 | 4.5 (texto) / 3 (foco) |
| `--brand` / `--surface` | 7.41:1 | 6.26:1 | 4.5 |
| `--brand-contrast` / `--brand` (oscuro) | n/a | 6.96:1 | 4.5 |
| `--muted` / `--surface` | 6.26:1 | 7.09:1 | 4.5 |
| `--muted` / `--bg` | 5.86:1 | 7.89:1 | 4.5 |
| `--input` / `--surface` | 3.82:1 | 3.43:1 | 3 |
| `--input` / `--bg` | 3.58:1 | 3.82:1 | 3 |

Estados: el mismo significado y el mismo texto en `/marcar` y `/admin` (H2). Cada estado tiene un color de texto o ícono y un fondo suave para el badge.

| Estado | Claro texto / fondo | Ratio | Oscuro texto / fondo | Ratio | Se usa para |
|---|---|---|---|---|---|
| `success` | `#146C3A` / `#E6F4EA` | 5.71 (6.49 sobre blanco) | `#6EDB95` / `#10301D` | >8 (9.8 sobre surface) | Aprobado, activo, registrado, en turno |
| `warning` | `#8A4B00` / `#FDF1DC` | 6.09 (6.80 sobre blanco) | `#F5B84A` / `#3A2A0C` | >8 | Pendiente de aprobación, en descanso |
| `error` | `#B42318` / `#FDECEA` | 5.75 (6.57 sobre blanco) | `#FF8A80` / `#3D1715` | 6.91 (7.37 sobre surface) | Error, rechazado |
| `info` | `#1F5FA8` / `#E8F1FB` | 5.64 (6.44 sobre blanco) | `#7CB8FF` / `#0F2740` | >8 (8.14 sobre surface) | Guardado sin conexión (diferido) |
| `neutral` | `--muted` / `--surface-muted` | >5 | `--muted` / `--surface-muted` | >5 | Fuera de turno, inactivo |

Los ratios de la tabla son cálculos del arquitecto. La tarea T2 los convierte en una prueba automática, que es la fuente de verdad: si algún par baja del umbral, la prueba falla.

Radios, sombras y espaciado:
- `--radius-sm: 6px` (badge), `--radius-md: 10px` (campos y botones), `--radius-lg: 16px` (tarjetas) y `--radius-xl: 24px` (botones de marcaje). Son esquinas amables, como en la referencia.
- `--shadow-card: 0 1px 2px rgb(16 18 24 / .06), 0 1px 3px rgb(16 18 24 / .10)` y `--shadow-raised` (para el botón Entrada). En oscuro las sombras se sustituyen por el borde `--border`, porque una sombra no se percibe sobre fondo oscuro.
- Alturas: botón de formulario de 44 px como mínimo (`min-h-11`), botón de marcaje de 72 px como mínimo (mayor que el umbral de 44 de P10) y control secundario de 32 px como mínimo (más que los 24 que exige 2.5.8).
- Ancho de lectura: `max-w-sm` en `/login` y `/marcar`, y `max-w-5xl` en `/admin`.

#### Tipografía

- **Figtree** (Google Fonts, licencia SIL Open Font License 1.1, uso comercial libre) vía `next/font/google`, variable con `--font-figtree` mapeada a `--font-sans`. Es una sans geométrica amable, con buena legibilidad en pantallas pequeñas y pesos del 300 al 900. Encaja con el "moderna y redondeada" de la referencia **sin ser la fuente de Agendrix**.
- Pesos que se usan: 400 (texto), 600 (etiquetas y botones) y 700/800 (títulos y logotipo).
- Se eliminan Geist y Geist Mono de `layout.tsx`.
- `next/font` aloja la fuente en el propio sitio en el build, sin peticiones a Google en tiempo de ejecución y sin cambios en la CSP o las cabeceras.

#### Diferencias con Agendrix (requisito H1)

| Rasgo tomado | En qué se diferencia CheckIn |
|---|---|
| Un color de marca protagonista | Añil violeta `#4C3BCF` frente al teal `#0f6973`: tono opuesto y no confundible. |
| Sans moderna y redondeada | Figtree (OFL), no la fuente de Agendrix. |
| Fondos claros y tarjetas redondeadas | Composición propia: logotipo tipográfico "CheckIn" y botonera 2×2. Sin ilustraciones (P5). |
| Reloj con estado visible | Estados propios ("En turno", "En descanso", "Fuera de turno") y sin hardware. |
| Estados con color y texto | Paleta de estados propia. Textos en español dominicano propios. |

### 2.2 Íconos: `lucide-react`

Se añade **`lucide-react`** como dependencia (licencia ISC). Justificación:
- La spec exige ícono con etiqueta en los mensajes de estado (H3, H4) y P5 elige "solo íconos": hace falta un set coherente de unos 15 íconos (check, reloj, café o pausa, salida, alerta, nube sin conexión, cargando, usuarios, edificio, lista, cerrar sesión, lápiz, más).
- Cada ícono es un componente SVG independiente que se puede descartar en el bundle, así que solo se empaquetan los importados (unos 0.5–1 KB cada uno). Next ya optimiza las importaciones de este paquete (`optimizePackageImports`).
- La alternativa (SVG copiados a mano) evita la dependencia pero obliga a mantener tamaños, trazos y accesibilidad a mano.

Regla de uso: íconos decorativos con `aria-hidden="true"`, siempre junto a texto visible. Un ícono sin texto (por ejemplo "Salir" en móvil) lleva `aria-label`. El tamaño se fija en el componente, no en cada uso.

### 2.3 Componentes UI base (`src/components/ui/`)

Son componentes de presentación sin datos ni Prisma. Los interactivos llevan `"use client"` solo cuando lo necesitan.

| Archivo | Componente | Contrato (props principales) |
|---|---|---|
| `button.tsx` | `Button` | `variant: "primary" \| "secondary" \| "ghost" \| "danger"`, `size: "md" \| "lg"`, `loading?: boolean` (muestra un spinner y un texto accesible "Enviando…", y pone `aria-busy`), más las props nativas de `<button>`. Estado deshabilitado con tokens (`--surface-muted` y `--muted` con borde `--input`), **no** con `opacity`. |
| `card.tsx` | `Card`, `CardHeader` | `as?: "section" \| "div" \| "li"`, `title?`, `description?` |
| `badge.tsx` | `Badge` | `tone: "success" \| "warning" \| "error" \| "info" \| "neutral"`, `icon?`, `children` (texto obligatorio) |
| `field.tsx` | `Field`, `Input`, `Select` | `Field({ label, hint?, error?, children })` asocia `label`, `aria-describedby` y `aria-invalid`. Estados normal, foco, error y deshabilitado definidos una sola vez. |
| `alert.tsx` | `Alert` | `tone`, `children`. `role="alert"` para `error` y `role="status"` para el resto. Ícono por tono. `focusOnMount?: boolean` (lo usa login, H4). |
| `page-header.tsx` | `PageHeader` | `title`, `description?`, `actions?: ReactNode` |
| `empty-state.tsx` | `EmptyState` | `icon`, `title`, `description`, `action?: ReactNode` (solo si el rol lo permite, H5) |
| `logo.tsx` | `Logo` | `size?`. Logotipo tipográfico "CheckIn" en `--brand`, peso 800 (P6). |
| `spinner.tsx` | `Spinner` | `label` (texto `sr-only`). Animación anulada con reduced-motion. |
| `data-list.tsx` | `DataTable` / `DataList` | Patrón responsive (H6): `<table>` con `<th scope="col">` desde `sm:`, y lista de tarjetas por debajo de 640 px con la primera columna como título. |

Mapeos de presentación puros y testeables en `src/lib/ui/`:
- `status-presentation.ts`: `punchStatusView(status: PunchStatus, opts?: { deferred?: boolean })` y `workStatusView(s: WorkStatus, pending: boolean, since?: Date | null)` devuelven `{ tone, label, icon }`. Es la **única** fuente de texto y color de cada estado, de modo que `/marcar` y `/admin` muestran lo mismo (H2).
- `punch-labels.ts`: `PUNCH_TYPE_LABEL` ("Entrada", "Salida", "Inicio de descanso", "Fin de descanso") y `FLAG_LABEL` (`OUT_OF_GEOFENCE` → "Fuera de la geocerca", `NO_LOCATION` → "Sin ubicación", `CLOCK_SKEW` → "Hora del dispositivo desfasada", etc., con un respaldo genérico para banderas desconocidas). Hoy esto está duplicado en `marcar/page.tsx` y `punch-pad.tsx`.
- `contrast.ts`: `contrastRatio(hexA, hexB): number` (WCAG 2.x), usado por la prueba de tokens.

`src/app/admin/ui.ts` conserva solo el tipo `FormState`. Las constantes de clases (`input`, `btn`, `btnGhost`, `card` y `label`) se eliminan cuando la última pantalla migra (T12).

### 2.4 Estado actual del empleado en `/marcar` (P9)

Función pura de dominio en **`src/lib/domain/work-status.ts`**, sin Prisma ni Next, igual que `evaluate.ts`:

```ts
// Contrato ilustrativo (no es la implementación)
export type WorkStatus = "ON_SHIFT" | "ON_BREAK" | "OFF";
export const STATUS_WINDOW_H = 16;        // P9: último marcaje de las últimas 16 h
export const FUTURE_TOLERANCE_MS = 5 * 60_000; // igual que FUTURE_TIMESTAMP en evaluate.ts

export interface StatusPunch {
  type: "CLOCK_IN" | "CLOCK_OUT" | "BREAK_START" | "BREAK_END"; // enum PunchType del schema
  status: "APPROVED" | "PENDING" | "REJECTED";                   // enum PunchStatus
  occurredAt: Date;
  deferred?: boolean; // true para marcajes aún en la cola offline del dispositivo
}

export interface WorkStatusResult {
  status: WorkStatus;
  since: Date | null;          // occurredAt del marcaje que determina el estado; null si OFF por ausencia
  pending: boolean;            // ese marcaje está PENDING o diferido (aún no confirmado)
  basis: StatusPunch | null;
}

export function deriveWorkStatus(punches: readonly StatusPunch[], now: Date): WorkStatusResult;
```

Reglas, en orden:
1. Se descartan los `REJECTED`: un marcaje rechazado no cambia el estado. Hoy ningún flujo produce `REJECTED`, pero el enum existe.
2. Se consideran solo los marcajes con `now − 16 h ≤ occurredAt ≤ now + 5 min`. El límite de 16 h es **inclusivo**. Lo que esté más en el futuro se ignora por desfase de reloj.
3. Se toma el de mayor `occurredAt`. Si empatan, gana el que aparece **último** en el arreglo, y quien llama lo pasa ordenado ascendente por `occurredAt` y luego por `receivedAt`. La función no depende del orden de entrada salvo para el empate.
4. El tipo de ese marcaje determina el estado: `CLOCK_IN` → `ON_SHIFT`, `BREAK_END` → `ON_SHIFT`, `BREAK_START` → `ON_BREAK` y `CLOCK_OUT` → `OFF`.
5. Si no hay ningún marcaje válido en la ventana, el resultado es `{ status: "OFF", since: null, pending: false, basis: null }`.
6. `pending = basis.status === "PENDING" || basis.deferred === true`. La UI muestra el estado igualmente, con el badge de aviso "pendiente de aprobación" o el de información "sin conexión".
7. Turnos que cruzan medianoche: la ventana móvil de 16 h los cubre sin lógica de día calendario. Por ejemplo, una entrada a las 22:00 sigue en turno a las 03:00. El estado no valida secuencias (una "Salida" sin "Entrada" previa da `OFF`), porque esa validación es de reglas de negocio y queda fuera de alcance.

Textos (vía `workStatusView`): `ON_SHIFT` → "En turno desde 08:02" (success), `ON_BREAK` → "En descanso desde 12:30" (warning) y `OFF` → "Fuera de turno" (neutral). La hora se muestra en es-DO y `America/Santo_Domingo`.

Obtención del dato:
- En `src/app/marcar/page.tsx` (`EmployeeView`, server component dentro del `Suspense` existente, después de `requireRole("EMPLOYEE")`) se hace una consulta adicional filtrada **por `companyId` y `employeeId` de la sesión**: `punch.findMany({ where: { companyId, employeeId, occurredAt: { gte: now − 16 h } }, orderBy: [{ occurredAt: "asc" }, { receivedAt: "asc" }], select: { type, status, occurredAt }, take: 50 })`. Usa el índice `[employeeId, occurredAt]`.
- `now` se obtiene después del acceso a cookies (dinámico), compatible con `cacheComponents`. El desarrollador debe confirmarlo en `node_modules/next/dist/docs/` (no se pudo leer: `node_modules` no está instalado en este entorno).
- El servidor calcula el estado inicial y pasa al componente cliente los marcajes de la ventana (`occurredAt` en ISO) y `now` en ISO.
- En el cliente, `StatusCard` vuelve a llamar a `deriveWorkStatus` tras el montaje con los marcajes del servidor más los de la cola offline (`readQueue()`, con `status: "PENDING"` y `deferred: true`). Así, un marcaje sin conexión cambia el estado al instante. Después de un envío correcto ya existe `router.refresh()`.
- **Sin endpoints nuevos ni cambios en `POST /api/punches`.**

## 3. Alternativas descartadas

1. **Librería de componentes (shadcn/ui + Radix, o Headless UI)**: aporta accesibilidad lista, pero añade varias dependencias, un generador de código y estilos que habría que reescribir a los tokens. Las pantallas actuales solo necesitan unos 10 componentes simples sin diálogos ni menús complejos. Descartada por simplicidad; se reconsiderará cuando lleguen calendario o diálogos (spec de turnos).
2. **Modo oscuro con clase `.dark` y variantes `dark:` en cada componente**: obliga a duplicar colores en cada clase (el problema actual) y el selector manual de tema está en Won't. Se elige el cambio de variables CSS por `prefers-color-scheme`.
3. **Color cercano a Agendrix (teal o verde azulado)**: descartado por P2.
4. **Inter / Geist** como fuente: Geist ya estaba y transmite "herramienta técnica" (estilo Linear/Stripe, sustituido por P3). Inter es muy neutra. Figtree está más cerca del tono amable de la referencia. **Plus Jakarta Sans** (OFL) queda como reserva si el dueño no aprueba Figtree en el preview.
5. **Calcular el estado en una API (`GET /api/me/status`)**: es una petición extra y un contrato nuevo. El server component ya tiene la sesión y la base, y la función pura puede reutilizarse en el cliente para la cola offline.
6. **Estado por "día calendario"**: falla con turnos nocturnos. La sección 9 eligió la ventana de 16 h.
7. **Pruebas de componentes con jsdom + Testing Library**: añaden dependencias y configuración a Vitest (hoy en entorno node). El riesgo de regresión visual se cubre con la revisión del preview y las pruebas puras de mapeo y contraste.

## 4. Contratos

### 4.1 Endpoints

**No hay endpoints nuevos ni cambios en los existentes.** `POST /api/punches` mantiene request, response (`{ id, status, flags, occurredAt }`) y códigos (201, 200 idempotente, 400, 401 y 403). Las server actions de `/admin` y `/login` mantienen sus firmas y el tipo `FormState` / `LoginState`.

### 4.2 Modelo de datos y migraciones

**Sin migraciones.** Solo lectura de `Punch.type`, `Punch.status`, `Punch.occurredAt` y `Punch.receivedAt` (orden). `Company.brandColor` y `Company.logoUrl` existen pero no se usan (P7).

### 4.3 Contratos internos nuevos

| Módulo | Exporta |
|---|---|
| `src/lib/domain/work-status.ts` | `deriveWorkStatus`, `WorkStatus`, `StatusPunch`, `WorkStatusResult`, `STATUS_WINDOW_H` y `FUTURE_TOLERANCE_MS` |
| `src/lib/ui/status-presentation.ts` | `punchStatusView` y `workStatusView` → `{ tone, label, icon }` |
| `src/lib/ui/punch-labels.ts` | `PUNCH_TYPE_LABEL`, `FLAG_LABEL` y `flagLabel(code)` |
| `src/lib/ui/contrast.ts` | `contrastRatio(a, b)` |
| `src/lib/admin/nav.ts` | `navLinksFor(role: Role)`: `SUPERVISOR` → solo "Marcajes". `MANAGER_ROLES` → las tres secciones. |
| `src/components/ui/*` | Componentes de la sección 2.3 |

## 5. Seguridad

- **Autenticación y autorización sin cambios**: `requireRole` y `requireManager` siguen en cada página y acción, y `src/proxy.ts` no se toca. Ocultar enlaces del menú a `SUPERVISOR` es solo de presentación. La barrera sigue siendo `requireManager()` en las páginas y acciones de sucursales y empleados.
- **Aislamiento multi-tenant**: la nueva consulta de `/marcar` filtra por `companyId` **y** `employeeId` de la sesión, nunca por datos del cliente. El layout de `/admin` lee el rol de la sesión del servidor (dentro de `Suspense`, por `cacheComponents`) y no del cliente.
- **Datos que llegan al cliente**: `StatusCard` recibe solo `type`, `status` y `occurredAt` de los marcajes propios de las últimas 16 h. No se envían coordenadas, `flags`, `distanceM` ni `selfieKey`. La cola offline de `localStorage` no cambia de formato.
- **Validación de entradas**: sin entradas nuevas. Los campos solo cambian de presentación y conservan sus atributos (`required`, `pattern`, `inputMode`, `minLength` y `autoComplete`). La validación del servidor (`zod`, `validation.ts`) no se toca.
- **Datos sensibles**: los PIN y contraseñas siguen como `type="password"` y no se repueblan. Los mensajes de error de login conservan su texto genérico (no revelan si existe la empresa o el usuario).
- **Dependencias y recursos externos**: `lucide-react` (ISC, sin código en tiempo de ejecución más allá de SVG). La fuente se aloja en el propio sitio con `next/font`, sin peticiones a terceros en el navegador ni cambios en las cabeceras de `next.config.ts`.

## 6. Plan de implementación

Convenciones: cada tarea es un commit o PR pequeño que debe pasar la secuencia de CI (`prisma generate` → `next typegen` → `tsc --noEmit` → `lint` → `test` → `build`). Pruebas con Vitest junto al código (`*.test.ts`). Antes de tocar `next/font`, `viewport` o `cacheComponents`, leer la guía en `node_modules/next/dist/docs/`.

| # | Tarea | Rol | Depende de | Archivos | Pruebas (Vitest) |
|---|---|---|---|---|---|
| T1 | Tokens y tipografía: variables claro/oscuro, `@theme inline`, radios, sombras, `color-scheme`, `:focus-visible`, reduced-motion y `body` con `--font-sans`. Figtree en `layout.tsx` (quitar Geist). `viewport.themeColor` claro/oscuro. | frontend-dev | — | `src/app/globals.css`, `src/app/layout.tsx` | Cubiertas en T2 |
| T2 | `contrastRatio` y prueba que lee `globals.css`, extrae los tokens de cada tema y verifica los pares de la sección 2.1 (texto ≥ 4.5, `--input` y `--ring` ≥ 3). | frontend-dev | T1 | `src/lib/ui/contrast.ts`, `src/lib/ui/contrast.test.ts` | Valores conocidos (negro/blanco = 21, mismo color = 1) y todos los pares de las dos tablas en claro y oscuro |
| T3 | Función de dominio `deriveWorkStatus` según la sección 2.4. | backend-dev | — | `src/lib/domain/work-status.ts`, `src/lib/domain/work-status.test.ts` | Sin marcajes → OFF. Mapeo de los 4 tipos. Límite de 16 h exacto incluido y 16 h + 1 ms excluido. Futuro de más de 5 min ignorado. REJECTED ignorado (el anterior manda). PENDING → `pending: true`. `deferred` → `pending: true`. Turno que cruza medianoche (22:00 → 03:00 = ON_SHIFT). Desempate por posición. Entrada desordenada. |
| T4 | Mapeos de presentación: etiquetas de tipo y bandera, `punchStatusView` y `workStatusView`. | frontend-dev | T3 (tipos) | `src/lib/ui/punch-labels.ts`, `src/lib/ui/status-presentation.ts`, `src/lib/ui/status-presentation.test.ts` | Cada `PunchStatus` y `WorkStatus` tiene `label` no vacío y `tone` esperado. Diferido → info "Sin conexión". Bandera desconocida → texto genérico. Ningún estado depende solo del color (siempre tiene label). |
| T5 | Instalar `lucide-react` y crear los componentes UI base de la sección 2.3. | frontend-dev | T1, T4 | `package.json`, `src/components/ui/*.tsx` | Sin pruebas de componente (ver alternativa 7). Revisión con `tsc` y `lint`. |
| T6 | Datos de estado en `/marcar`: consulta de la ventana de 16 h (filtro `companyId` + `employeeId`), cálculo inicial y props serializables para `StatusCard`. | backend-dev | T3 | `src/app/marcar/page.tsx` | Lógica cubierta por T3. Verificar en local con seed: entrada → "En turno". |
| T7 | Rediseño de `/marcar`: cabecera (empresa, nombre y Salir con 44 px), `Clock` (hora actual es-DO, actualizada cada 30 s y renderizada tras el montaje para evitar desajustes de hidratación), `StatusCard` (recalcula con la cola offline), `PunchPad` (botones de 72 px o más, "Entrada" primario, spinner con texto accesible, deshabilitados con 3:1 o más y `Alert` distinto para registrado, pendiente, sin conexión y error) y la lista "Últimos marcajes" con `Badge`. Todo visible sin desplazarse a 360 × 640. | frontend-dev | T5, T6 | `src/app/marcar/page.tsx`, `punch-pad.tsx`, nuevos `status-card.tsx` y `clock.tsx` | Mapeos cubiertos por T4. Checklist manual H3. |
| T8 | Rediseño de `/login`: `Logo`, selector Empleado / Administración accesible (`role="tablist"`/`tab` con `aria-selected`, o dos botones con `aria-pressed`), `Field` con etiqueta visible en cada campo (el placeholder solo como ejemplo) y `Alert` de error con foco o anuncio. | frontend-dev | T5 | `src/app/login/page.tsx`, `src/app/login/forms.tsx` | Checklist manual H4 |
| T9 | Navegación según el rol: `navLinksFor(role)`. El layout de `/admin` lee la sesión dentro de `Suspense` y pasa los enlaces permitidos a `AdminNav`. | backend-dev | — | `src/lib/admin/nav.ts`, `src/lib/admin/nav.test.ts`, `src/app/admin/layout.tsx` | SUPERVISOR → solo `/admin`. ADMIN, HR y SUPER_ADMIN → las 3 secciones. EMPLOYEE → vacío. |
| T10 | Estructura visual del panel: cabecera con `Logo`, nav con `aria-current="page"` y marcador visible (subrayado de 2 px o más y peso 600, no solo color), Salir con ícono y texto, y nav con desplazamiento horizontal contenido en 360 px. | frontend-dev | T5, T9 | `src/app/admin/layout.tsx`, `src/app/admin/nav.tsx` | Checklist manual H5 y H6 |
| T11 | `/admin` (marcajes 24 h): `PageHeader` y `DataTable`/`DataList` con columnas Empleado, Tipo (etiqueta en español), Hora (es-DO) y Estado (`Badge`), con banderas en texto legible y `EmptyState`. | frontend-dev | T4, T5, T10 | `src/app/admin/page.tsx` | Mapeos cubiertos por T4 |
| T12 | `/admin/sucursales` y `/admin/empleados`: `PageHeader`, `Card` para "Nueva …", formularios con `Field`, `Button` y `Alert`, filas con `Badge` (Activo/Inactivo, "Sin geocerca" como aviso), acciones de 32 px o más y `EmptyState` con acción. Eliminar las constantes de clases de `src/app/admin/ui.ts` (dejar solo `FormState`). | frontend-dev | T5, T10 | `src/app/admin/sucursales/*.tsx`, `src/app/admin/empleados/*.tsx`, `src/app/admin/ui.ts` | Las pruebas existentes de `validation.test.ts` siguen en verde |
| T13 | Verificación final: búsqueda sin resultados de `zinc-`, `dark:`, `Arial` y `opacity-50` en `src/app` y `src/components`. Revisión con axe DevTools / Lighthouse de las 6 pantallas en claro y oscuro a 360, 768 y 1280 px y con zoom al 200 %, con los resultados en el PR. Actualizar "Estructura" y "Estado" del `README.md` y la decisión de marca en `requisitos/decisiones.md` (P3). | frontend-dev | T7, T8, T10–T12 | `README.md`, `requisitos/decisiones.md` | `npm test` completo en verde |

Orden sugerido: T1 → T2. T3 y T9 en paralelo (backend) mientras corre T4 → T5 (frontend). Después T6 → T7, T8, T10 → T11 → T12 y por último T13.

## 7. Riesgos y consecuencias

| Riesgo | Impacto | Mitigación |
|---|---|---|
| La referencia no se pudo ver (P8): el resultado puede no "parecerse" a lo que el dueño imagina. | Iteraciones extra | El dueño revisa el preview del PR tras T7 (pantalla más visible) antes de migrar el panel. Los tokens permiten cambiar color o fuente en un solo archivo. |
| Figtree podría no tener cifras tabulares (`tnum`) en la versión servida por `next/font`. | El reloj "baila" al cambiar los dígitos | Verificar en T1. Si falta, usar ancho fijo en el reloj (`min-w` en `ch`) o cambiar a Plus Jakarta Sans (reserva). |
| `cacheComponents: true` y el uso de `new Date()` o de la sesión en el layout | Error de build ("dynamic data outside Suspense") | Leer la sesión y `now` solo dentro de `Suspense` y tras `cookies()`, igual que las páginas actuales. Consultar `node_modules/next/dist/docs/`. |
| El estado de `/marcar` se vuelve obsoleto si la pantalla queda abierta horas (la ventana de 16 h avanza). | "En turno" visible de más | `StatusCard` recalcula con `now` del cliente en cada tic del reloj (cada 30 s), sin pedir datos nuevos. |
| Desfase entre la hora del dispositivo y la del servidor al recalcular en el cliente | Estado incorrecto cerca del límite de 16 h | Impacto bajo, porque es un caso de borde. La tolerancia de 5 min al futuro está alineada con `evaluate.ts`. |
| Marcajes `PENDING` mostrados como estado efectivo | Un gerente podría rechazarlo después | Se indica "pendiente de aprobación" junto al estado. Si el marcaje se rechaza, la regla 1 lo descarta. |
| Contraste en oscuro de combinaciones no listadas (por ejemplo, texto de estado sobre `--surface-muted`) | Fallo de AA | La prueba de T2 incluye todos los pares que usan los componentes. Un par nuevo exige añadirlo a la prueba. |
| Sin pruebas de componentes ni e2e | Regresiones visuales no detectadas por CI | Revisión del preview, checklist por historia en el PR y búsqueda de patrones en T13. |
| Nueva dependencia `lucide-react` | Superficie de la cadena de suministro | Una sola dependencia con licencia ISC y muy usada. Versión fijada por el lockfile. |
| Retirar las constantes de `admin/ui.ts` a mitad de camino | Pantallas a medio estilo | Se retiran solo en T12, cuando no quedan usos. |

Consecuencias: el equipo pasa a tener un sistema de diseño único. Las pantallas futuras (turnos, kiosco, reportes) deben usar `src/components/ui` y los tokens. La marca blanca (P7) queda a un paso: sobrescribir 4 variables por empresa. La referencia "Linear/Stripe" de `requisitos/decisiones.md` queda sustituida (P3).

---

ADR listo para aprobación del dueño.

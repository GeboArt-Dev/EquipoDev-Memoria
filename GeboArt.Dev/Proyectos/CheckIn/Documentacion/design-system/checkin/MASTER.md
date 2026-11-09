# Design System Master: CheckIn

> **Lógica:** al construir una pantalla, revisa primero `design-system/checkin/pages/<pantalla>.md`. Si existe, sus reglas **mandan** sobre este archivo. Si no, aplica este archivo.
>
> **Este archivo documenta el sistema que YA existe en el código** (`src/app/globals.css`, `src/components/ui/`, `src/app/admin/shell/`) y en ADR 001/002. No introduce tokens nuevos. Si una pantalla necesita un token nuevo, lo decide el arquitecto y se añade aquí y a `src/lib/ui/contrast.test.ts`.

- **Proyecto:** CheckIn (PWA de asistencia, turnos y pre-nómina para pymes dominicanas). UI en español.
- **Stack:** Next.js 16 (App Router) + React 19 + Tailwind CSS v4 (`@theme inline`) + `lucide-react`.
- **Referencia visual:** Google Stitch "CheckIn WorkOS" (`stitch_checkin_workforce_saas/checkin_workos/DESIGN_*.md`), adaptada a los tokens propios.
- **Estilo (ui-ux-pro-max):** Minimalism & Swiss Style, que coincide con el "Modern Corporate Utility" de Stitch: estructurado, sereno, sin gradientes ni gráficos decorativos, datos densos pero escaneables.
- **Diales:** variance 3 (sobrio), motion 2 (sutil), density 8 en el panel (`/admin`) y 4 en `/marcar` y `/login`.
- Generado: 2026-10-12 con `search.py ... --design-system --persist` y reescrito a mano para reflejar el código. La paleta (IoT oscuro), la tipografía (Fira) y el patrón de landing que sugirió la herramienta **se descartaron** porque contradicen el sistema existente.

---

## 1. Color (tokens semánticos)

Los componentes usan **solo** estas variables vía clases Tailwind (`bg-surface`, `text-muted`, `border-input`...). Prohibido: hex en componentes, `dark:`, `zinc-*`.

| Token | Clase | Claro | Oscuro | Uso |
|---|---|---|---|---|
| `--bg` | `bg-bg` | `#F7F7FA` | `#101218` | Fondo de página |
| `--surface` | `bg-surface` | `#FFFFFF` | `#1A1D26` | Tarjetas, tablas, campos, hojas |
| `--surface-muted` | `bg-surface-muted` | `#EEF0F4` | `#232733` | Encabezado de tabla, deshabilitado, neutral |
| `--fg` | `text-fg` | `#16181D` | `#ECEDF2` | Texto principal |
| `--muted` | `text-muted` | `#5B6070` | `#A3A8B8` | Texto secundario |
| `--border` | `border-border` | `#E3E5EB` | `#2C3040` | Separadores decorativos (sin requisito 3:1) |
| `--input` | `border-input` | `#7D8294` | `#6B7085` | Borde de campos y botón secundario (≥ 3:1) |
| `--brand` | `bg-brand` / `text-brand` | `#4C3BCF` | `#9D8FFF` | Acción principal, activo, logotipo |
| `--brand-hover` | `bg-brand-hover` | `#3D2EB0` | `#B3A8FF` | Hover / pulsado |
| `--brand-contrast` | `text-brand-contrast` | `#FFFFFF` | `#101218` | Texto sobre `--brand` |
| `--brand-soft` | `bg-brand-soft` | `#EDEBFB` | `#262145` | Ítem de menú activo, resaltes suaves |
| `--ring` | `outline-ring` | `= --brand` | `= --brand` | Indicador de foco |

### Estados (texto / fondo)

Fuente única de texto, tono e ícono: `src/lib/ui/status-presentation.ts`. Clases en `src/components/ui/tones.ts`.

| Tono | Claro | Oscuro | Significado |
|---|---|---|---|
| `success` | `#146C3A` / `#E6F4EA` | `#6EDB95` / `#10301D` | Aprobado, en turno, puntual |
| `warning` | `#8A4B00` / `#FDF1DC` | `#F5B84A` / `#3A2A0C` | Pendiente, en descanso, tardanza, aviso |
| `error` | `#B42318` / `#FDECEA` | `#FF8A80` / `#3D1715` | Error, rechazado, ausente |
| `info` | `#1F5FA8` / `#E8F1FB` | `#7CB8FF` / `#0F2740` | Sin conexión / diferido |
| `neutral` | `--muted` / `--surface-muted` | `--muted` / `--surface-muted` | Fuera de turno, inactivo, programado |

Todos los pares de texto ≥ 4.5:1 y `--input`/`--ring` ≥ 3:1 en ambos temas. **La fuente de verdad es `src/lib/ui/contrast.test.ts`**: todo par nuevo que use una pantalla se añade ahí.

### Temas

- Automático por `prefers-color-scheme` y manual Sistema / Claro / Oscuro (`data-theme` en `<html>`, `ThemeToggle`, `ThemeScript` anti-parpadeo).
- En oscuro las sombras se sustituyen por un borde `--border` (`--shadow-card`, `--shadow-raised`).
- `color-scheme: light dark` para controles nativos (`<select>`, `<input type="time">`, scrollbars).

## 2. Tipografía

- **Hanken Grotesk** (`next/font/google`, variable `--font-hanken` mapeada a `--font-sans`). Nota: ADR 001 proponía Figtree; el código y el dueño fijaron Hanken Grotesk (igual que Stitch).
- Pesos: 400 texto · 500 etiquetas de navegación · 600 botones, etiquetas y cifras · 700/800 títulos y logotipo.
- Escala usada en el código: título de página `text-2xl font-extrabold` (h1 de `PageHeader`) · título de tarjeta `text-lg font-bold` · cuerpo `text-base` (16 px) · secundario `text-sm` (14 px) · etiqueta de KPI `text-xs uppercase tracking-wide` (12 px, mínimo absoluto) · cifra de KPI `text-3xl font-semibold`.
- **`tabular-nums` obligatorio** en horas, fechas, cifras y totales.
- Formatos: fecha `DD/MM` o `DD/MM/AAAA`; hora en 12 h con a. m. / p. m. (ver la pregunta abierta de formato en `docs/ux/turnos.md`); zona `America/Santo_Domingo`; moneda `RD$ 24,500.00`.

## 3. Forma, sombra y espaciado

| Token | Valor | Uso |
|---|---|---|
| `--radius-sm` | 6 px | Badge cuadrado, chips pequeños |
| `--radius-md` | 10 px | Campos y botones (`rounded-md`) |
| `--radius-lg` | 16 px | Tarjetas, contenedores de tabla, hojas (`rounded-lg`) |
| `--radius-xl` | 24 px | Botones de marcaje (`rounded-xl`) |
| `rounded-full` | — | Badges de estado, avatares |
| `--shadow-card` | `0 1px 2px rgb(16 18 24/.06), 0 1px 3px rgb(16 18 24/.1)` | Tarjetas (en oscuro: borde) |
| `--shadow-raised` | `0 4px 12px rgb(76 59 207/.3)` | Botón Entrada (en oscuro: borde) |

Espaciado: escala de Tailwind (4 px). Panel (densidad 8): `gap-3`/`gap-4` entre tarjetas, `p-4`/`p-5` dentro de tarjetas, `space-y-6` entre bloques de página. `/marcar` (densidad 4): `space-y-5`, `max-w-sm`.

## 4. Íconos

- **Solo `lucide-react`** (ADR 001). El buscador sugirió Phosphor/Heroicons: descartado.
- Decorativo junto a texto: `aria-hidden="true"`. Sin texto visible: el control lleva `aria-label`.
- Tamaños: `size-4` en badges y texto pequeño, `size-5` en botones y navegación, `size-8` en estados vacíos.
- Nunca emojis como íconos.
- Íconos de módulo en `src/app/admin/shell/icons.ts` (Turnos = `CalendarClock`).

## 5. Componentes existentes (`src/components/ui/`)

| Componente | Contrato | Notas |
|---|---|---|
| `Button` | `variant: primary \| secondary \| ghost \| danger`, `size: md (≥44 px) \| lg (≥72 px)`, `loading` | Deshabilitado con tokens (no `opacity`). `loading` → spinner + "Enviando…" `sr-only` + `aria-busy`. |
| `Card`, `CardHeader` | `as`, `title`, `description` | `rounded-lg border bg-surface p-4 shadow-card` |
| `Badge` | `tone`, `icon?`, `children` (texto obligatorio) | Píldora `rounded-full text-sm font-semibold`, `whitespace-nowrap`, anillo del mismo tono |
| `Field`, `Input`, `Select` | `label`, `hint?`, `error?` | Etiqueta visible, `aria-describedby`, `aria-invalid`, control ≥ 44 px |
| `Alert` | `tone`, `focusOnMount?` | `role="alert"` (error) o `role="status"` (resto), ícono por tono |
| `PageHeader` | `title`, `description?`, `actions?` | h1 + acciones a la derecha, envuelve en móvil |
| `EmptyState` | `icon`, `title`, `description`, `action?` | Borde discontinuo; `action` solo si el rol lo permite |
| `DataTable` / `DataList` | `columns`, `rows`, `caption` | Tabla desde 640 px, tarjetas por debajo |
| `Spinner` | `label` | Texto `sr-only`; sin animación con reduced-motion |
| `Logo`, `ThemeToggle`, `ThemeScript` | — | — |
| `KpiCard` (`src/app/admin/dashboard/`) | `label`, `value`, `icon`, `tone`, `hint?`, `progress?`, `href?` | Patrón de KPI del Dashboard (Stitch) |

Patrón de hoja/diálogo existente: `<dialog>` nativo con `showModal()` (hoja inferior "Más" en `bottom-nav.tsx`): foco atrapado y Escape gratis, `backdrop:bg-black/50`, `max-h-[85dvh]`, `pb-[env(safe-area-inset-bottom)]`.

## 6. Layout y navegación (ADR 002)

- **≥ 1024 px (`lg`)**: sidebar fija de 240 px + topbar de 64 px (empresa › sección, "Hoy, DD/MM/AAAA", tema, avatar). Contenido con `px-8`.
- **< 1024 px**: topbar de 56 px con logo + barra inferior fija (4 módulos `mobilePrimary` + "Más"), ítems ≥ 56 px de alto. El contenido reserva el alto de la barra y el safe-area inferior.
- **640 px (`sm`)**: corte tabla ↔ tarjetas en listas.
- Sin scroll horizontal de página en ningún ancho (360 px mínimo). Una tabla ancha puede desplazarse **dentro** de su contenedor.
- Ítem activo: `bg-brand-soft text-brand font-semibold` + `aria-current="page"`.
- La autorización real está en cada página y acción; ocultar un ítem o un botón es solo presentación.

## 7. Movimiento

- `transition-colors` (150-200 ms) en hover y foco. Sin desplazamientos que muevan el layout.
- `prefers-reduced-motion: reduce` anula animaciones y transiciones de forma global (`globals.css`).
- No se usa GSAP ni librerías de animación (la sugerencia de la herramienta se descarta).

## 8. Accesibilidad (WCAG 2.2 AA)

- Contraste según la sección 1, verificado por prueba.
- Foco: `:focus-visible` global con contorno de 2 px `--ring` y separación de 2 px. Nunca `outline-none` sin reemplazo. Con barras fijas, `scroll-padding` para que el foco no quede tapado (2.4.11).
- Objetivos táctiles ≥ 44 × 44 px en móvil; controles secundarios ≥ 32 px en escritorio (WCAG pide 24 px).
- El estado nunca se comunica solo con color: siempre texto y, si cabe, ícono.
- Formularios: etiqueta visible, error junto al campo (`Field`), resumen de errores enfocable en formularios largos.
- Toda acción de arrastre tiene alternativa con un solo puntero y con teclado (2.5.7).
- Cambios asíncronos: un único `role="status"` con mensaje completo por zona (no números sueltos).

## 9. Anti-patrones (no usar)

- Hex o `dark:` en componentes; `zinc-*`; `opacity-50` para deshabilitado.
- Información solo por color o solo en hover/tooltip.
- Datos ficticios en estados vacíos o en módulos "Próximamente".
- Controles decorativos sin backend (búsqueda global, notificaciones, selector de rango).
- Emojis como íconos. Glassmorphism, gradientes de fondo, sombras grandes.
- Texto de cuerpo < 14 px; etiquetas < 12 px.

## 10. Checklist antes de entregar

- [ ] Solo tokens; probado en claro, oscuro automático y oscuro manual.
- [ ] axe sin fallos críticos ni serios a 360 y 1280 px en ambos temas.
- [ ] Sin scroll horizontal de página a 360 px y con zoom al 200 %.
- [ ] Foco visible y no tapado por topbar, barra inferior o columnas fijas.
- [ ] Objetivos ≥ 44 px en móvil.
- [ ] Estados con texto; íconos lucide con `aria-hidden` o etiqueta.
- [ ] `tabular-nums` en horas y cifras.
- [ ] Estados vacío, cargando, error, éxito y deshabilitado diseñados.
- [ ] Pares de color nuevos añadidos a `contrast.test.ts`.

# Design System Master File

> **LOGIC:** When building a specific page, first check `design-system/liga-municipal-dominicana/pages/[page-name].md`.
> If that file exists, its rules **override** this Master file.
> If not, strictly follow the rules below.

---

**Project:** Liga Municipal Dominicana (LMD)
**Category:** Government Portal / Civic Services
**Reference Standard:** OGTIC NORTIC A2/A3, gob.do, WCAG 2.1 AA
**Density Dial:** 4/10 (Standard / Form & Civic Services)
**Motion Dial:** 2/10 (Subtle / Accessible, respects prefers-reduced-motion)

---

## Global Rules

### Color Palette

| Role | Hex | CSS Variable | Usage |
|------|-----|--------------|-------|
| Primary | `#001938` | `--lmd-color-primary` / `--lmd-home-primary` | Cabeceras, identidad institucional soberana |
| Primary Container | `#002D5D` | `--lmd-color-primary-container` / `--lmd-home-primary-container` | Navegación institucional, tarjetas principales |
| Dark Blue Accent | `#003660` | `--lmd-color-gov-blue` | Fondo de la tarjeta del Directorio Nacional |
| On Primary | `#FFFFFF` | `--lmd-color-on-primary` | Texto sobre fondos primarios oscuros (contraste > 10:1) |
| Secondary / CTA | `#BB001E` | `--lmd-color-secondary` / `--lmd-home-secondary` | Botón Buscar, badges de alerta y acción prioritaria (contraste 4.6:1) |
| Secondary Hover | `#A50E1E` | `--lmd-color-secondary-hover` / `--lmd-home-secondary-hover` | Estado hover / active del botón de acción (contraste 5.8:1) |
| On Secondary | `#FFFFFF` | `--lmd-color-on-secondary` | Texto en botones y acentos rojos |
| Tertiary / Valid | `#15803D` | `--lmd-color-tertiary` / `--lmd-home-nortic-green` | Sellos NORTIC, estados de sincronización exitosa |
| Canvas Background | `#F4F6F9` | `--lmd-color-canvas` / `--lmd-home-canvas` | Fondo base de la portada cívica |
| Card Surface | `#FFFFFF` | `--lmd-color-surface` / `--lmd-home-surface` | Fondo de contenedor general, modales y popovers |
| Foreground / Ink | `#111C2C` | `--lmd-color-ink` / `--lmd-home-ink` | Texto de lectura principal en superficies claras (contraste > 14:1) |
| Muted Foreground | `#43474F` | `--lmd-color-muted` / `--lmd-home-muted` | Textos secundarios, descripciones y subtítulos (contraste > 7:1) |
| Border | `#E2E8F0` | `--lmd-color-border` / `--lmd-home-border` | Bordes perimetrales y separadores de lista |
| Destructive / Error | `#BA1A1A` | `--lmd-color-destructive` | Banners de error de conexión, alertas de indisponibilidad |
| On Destructive | `#FFFFFF` | `--lmd-color-on-destructive` | Texto sobre avisos críticos |
| Focus Ring Light | `#002D5D` | `--lmd-color-ring-light` | Anillo de foco `:focus-visible` sobre fondos claros (2px, offset 2px) |
| Focus Ring Dark | `#FFFFFF` | `--lmd-color-ring-dark` | Anillo de foco `:focus-visible` sobre fondo azul marino (2px, offset 2px) |

### Typography

- **Heading Font:** DM Sans, sans-serif
- **Body Font:** DM Sans, sans-serif
- **Mood:** Institucional, moderno, cívico, accesible y de alta legibilidad
- **Google Fonts:** [DM Sans](https://fonts.googleapis.com/css2?family=DM+Sans:ital,opsz,wght@0,9..40,100..1000;1,9..40,100..1000&display=swap)

```css
@import url('https://fonts.googleapis.com/css2?family=DM+Sans:ital,opsz,wght@0,9..40,400;0,9..40,500;0,9..40,600;0,9..40,700;1,9..40,400&display=swap');
```

| Nivel | Tamaño | Peso | Line Height | Tracking | Uso |
|-------|--------|------|-------------|----------|-----|
| `headline-lg` | 24px (1.5rem) | 700 | 1.25 | -0.01em | Título de sección Directorio en escritorio |
| `headline-md` | 20px (1.25rem) | 700 | 1.3 | -0.01em | Título de tarjeta Directorio en móvil |
| `headline-sm` | 16px (1rem) | 700 | 1.35 | 0 | Títulos de sugerencias y cabecera de estados |
| `body-md` | 14px (0.875rem) | 400 | 1.5 | 0 | Texto de inputs, descripciones y sugerencias |
| `body-sm` | 12px (0.75rem) | 400 | 1.45 | 0 | Metadatos territoriales, estados de caché |
| `label-caps` | 11px (0.6875rem) | 700 | 1.4 | +0.06em | Etiquetas de campos ("1. SELECCIONA PROVINCIA") |
| `label-badge` | 10px (0.625rem) | 700 | 1.2 | +0.04em | Chips de clasificación ("Ayuntamiento", "Junta D.M.") |

### Spacing Variables (Density 4/10 - Standard Civic)

| Token | Valor px / rem | Uso principal |
|-------|----------------|---------------|
| `--space-xs` | `4px` / `0.25rem` | Separación interna entre chip y texto, micro-gaps |
| `--space-sm` | `8px` / `0.5rem` | Espaciado entre elementos de fila, iconos y etiquetas |
| `--space-md` | `16px` / `1rem` | Padding estándar de inputs, padding móvil de tarjeta |
| `--space-lg` | `24px` / `1.5rem` | Gutter de cuadrícula tablet/desktop, padding de tarjetas |
| `--space-xl` | `32px` / `2rem` | Separación vertical entre bloques principales |
| `--space-2xl` | `48px` / `3rem` | Margen de sección de portada |
| `--space-3xl` | `64px` / `4rem` | Separación mayor de secciones globales |

### Shadow Depths & Borders

| Nivel | Valor | Uso |
|-------|-------|-----|
| `--shadow-sm` | `0 1px 3px rgba(0, 45, 93, 0.08)` | Inputs, selectores, botones base |
| `--shadow-md` | `0 4px 12px rgba(0, 45, 93, 0.12)` | Tarjeta principal del Directorio |
| `--shadow-lg` | `0 12px 28px rgba(0, 25, 56, 0.22)` | Popover de sugerencias de autocompletado |
| `--radius-sm` | `4px` | Badges, chips territoriales |
| `--radius-md` | `8px` | Botones secundarios, inputs compactos |
| `--radius-lg` | `12px` | Inputs principales, selector de provincia, popover |
| `--radius-xl` | `16px` | Contenedor de la tarjeta del Directorio y Visor SIG |

---

## Component Specs

### Inputs & Selectores
- Altura mínima táctil: `44px` (cumplimiento estricto WCAG 2.5.5 / 2.5.8).
- Fondo blanco `#FFFFFF`, texto `#111C2C`, borde sutil `1px solid #CBD5E1`.
- Foco visible: `ring-2 ring-[#002D5D]` con fondo blanco y borde primario.

### Botón de Búsqueda Primario
- Fondo: `#BB001E` (Rojo Patrio), texto: `#FFFFFF` negrita, altura mínima `44px`.
- Hover: `#A50E1E` con transición fluida de `150ms`.
- Focus-visible: outline `2px solid #FFFFFF` con offset `2px`.

### Popover de Autocompletado (Listbox)
- Superficie `#FFFFFF`, borde perimetral `1px solid #CBD5E1`, elevación `--shadow-lg`.
- Máxima altura contenida: `280px` con scroll vertical suave y sin desbordamiento horizontal.
- Cada opción (`role="option"`): altura mínima `44px`, padding `10px 14px`, cursor pointer.
- Opción activa con teclado: fondo `#F0F3FF`, borde izquierdo `3px solid #002D5D`.
- Opción hover de ratón: fondo `#F4F6F9`.

---

## Anti-Patterns (Prohibido)

- ❌ Iconos tipo emoji en la interfaz (usar Google Material Symbols o Remix Icons existentes en LMD).
- ❌ Modificar contratos o inventar rutas de navegación externas no oficiales.
- ❌ Ocultar el indicador de foco (`outline: none` sin sustituto accesible).
- ❌ Tamaños táctiles inferiores a 44x44px en controles interactivos o filas de resultados.
- ❌ Autocompletado que capture el foco del teclado e impida continuar navegando con Tab.
- ❌ Apertura automática de fichas sin acción explícita del usuario.
- ❌ Mostrar errores como si fuesen "búsquedas sin resultados".

---

## Pre-Delivery Checklist WCAG 2.1 AA

- [ ] Contraste de texto regular ≥ 4.5:1 (validado en fondos azul, rojo y blanco).
- [ ] Objetivos táctiles interactivos ≥ 44x44px.
- [ ] `:focus-visible` con anillo de 2px claramente diferenciado en todos los controles.
- [ ] Navegación completa por teclado (Tab, Shift+Tab, Flechas Arriba/Abajo, Enter, Escape).
- [ ] Región `aria-live="polite"` para anuncios de estado a tecnologías asistivas.
- [ ] Sin scroll horizontal a 320px de ancho de viewport.
- [ ] Respeto estricto a `prefers-reduced-motion`.

# Override de pantalla: Nómina y Pre-nómina (`/admin/nomina`, `/admin/nomina/[id]`, Volante de Pago)

> Proyecto: CheckIn · Pantallas: `/admin/nomina`, `/admin/nomina/[id]`, `/admin/nomina/[id]/volante/[empId]` y portal móvil `/empleado/volantes/[id]`.
> Las reglas de este archivo mandan sobre `design-system/checkin/MASTER.md` **solo** en lo que se detalla aquí. Todo lo demás: MASTER.
> **No introduce tokens nuevos ni pares de color nuevos.** Se mantiene el estilo Minimalism & Swiss Style / Modern Corporate Utility, diales: variance 3 (sobrio), motion 2 (sutil), density 8 en panel administrativo y density 4 en portal móvil.
> Tipografía: Hanken Grotesk, `tabular-nums` obligatorio en importes, horas y cálculos.

---

## 1. Layout y Navegación

- **Dashboard `/admin/nomina`**:
  - Contenido integrado en el shell estándar (`sidebar` de 240 px en ≥ 1024 px, `bottom-nav` en < 1024 px).
  - Área útil en 1280 px: ~976 px (`px-8 py-6`).
  - Corte tabla ↔ tarjetas de periodos en 640 px (`sm`).
- **Detalle de Periodo `/admin/nomina/[id]`**:
  - Ancho completo del área de trabajo para acomodar sábanas de pre-nómina con múltiples columnas financieras.
  - Tabla consolidada con contenedor de desplazamiento horizontal interno (`overflow-x-auto`) desde 640 px; la página principal **nunca** tiene scroll horizontal.
  - Por debajo de 640 px (`sm`), la sábana muta fluidamente a tarjetas de colaborador estructuradas verticalmente.
- **Volante de Pago (Admin y Portal Móvil)**:
  - En pantalla: Contenedor centrado `max-w-2xl mx-auto p-4 sm:p-6 bg-surface border border-border rounded-lg shadow-card`.
  - En móvil: Se adapta a 360 px con tipografía escaneable y botones de acción fijos al pie (`pb-[calc(4rem+env(safe-area-inset-bottom))]`).
  - Al imprimir (`@media print`): Elimina shell, barras de navegación, botones, bordes exteriores y sombras. Ancho al 100%, márgenes de hoja estándar (Carta / A4), texto `#000000` sobre `#FFFFFF`.

---

## 2. Componentes Propios de la Pantalla (Guía para Frontend)

| Pieza | Regla Visual y Contrato de Diseño |
|---|---|
| **KPI de Nómina (`KpiCard`)** | Variante de `KpiCard`: `rounded-lg border bg-surface p-4 shadow-card`. Cifra en `text-2xl sm:text-3xl font-bold tabular-nums text-fg`. Etiqueta en `text-xs uppercase tracking-wide text-muted`. Ícono temático `lucide-react` en `size-5`. |
| **Alerta Preventiva de Asistencia** | `Alert` con tono `warning`: Borde y fondo semánticos (`--warning-bg`), ícono `AlertTriangle` o `ClockAlert`. Incluye texto explicativo claro y botón interno secundario de acción (`Button secondary size-sm`) para resolver marcajes en `/admin/asistencia`. |
| **Fila de Sábana (Tabla ≥ 640 px)** | Alto mínimo de fila: 64 px; alineación vertical `align-middle`. Celdas monetarias alineadas a la derecha con `tabular-nums text-right font-medium`. Celda de neto a pagar en `text-base font-bold text-fg`. |
| **Tarjeta de Colaborador (< 640 px)** | `rounded-lg border border-border bg-surface p-4 shadow-card space-y-3`. Fila superior: Nombre del empleado (`font-semibold`) y neto grande a la derecha (`tabular-nums font-bold text-brand`). Centro: Horas y desglose condensado. Pie: Botón `Ver Volante` (`secondary`, min-h-11, ancho completo). |
| **Badge de Estado de Periodo** | Píldora `rounded-full text-xs font-semibold px-2.5 py-0.5`: `Borrador` (`warning`), `En Revisión` (`info`), `Cerrado` (`success`, con ícono `Lock`), `Reabierto` (`error`). |
| **Caja de Neto en Volante** | `rounded-lg bg-brand-soft border border-brand/20 p-4 sm:p-5 flex flex-col sm:flex-row items-start sm:items-center justify-between gap-2`. Etiqueta: `text-xs font-bold uppercase tracking-wider text-brand`. Cifra: `text-2xl sm:text-3xl font-black text-brand tabular-nums`. |
| **Línea de Deducción por Tardanza** | En volante y detalle: Texto explícito con minutos y tarifa unitaria: `"Tardanza aprobada (45 min @ RD$ 4.17/min)"` + importe en `text-muted tabular-nums`. Prohibido mostrar solo el monto sin los minutos imputados. |
| **Feriado Trabajado Autorizado** | En ingresos del volante: Badge compacto `info` `"Feriado Trabajado (Recargo 100% Art. 205)"` + importe total remunerado (día regular + recargo doble). |
| **Barra de Opciones de Exportación** | En diálogo D4: Lista vertical de botones (`Button secondary`, min-h-12) ordenados estrictamente por prioridad (1. Banreservas, 2. BHD, 3. Popular, 4. SUIR TSS, 5. Excel). Cada opción cuenta con su badge de prioridad e ícono `Download`. |

---

## 3. Diálogos y Modales

Implementación sobre el componente `Dialog` nativo (`<dialog>` con `showModal()`):
- **≥ 640 px**: Centrado en pantalla, ancho máximo de 480 px (o 600 px para D2 Gestión de Novedades), `rounded-lg`, `shadow-raised`.
- **< 640 px**: Hoja inferior automática a ancho completo, `rounded-t-xl`, `max-h-[85dvh]`, con espacio de seguridad inferior `pb-[calc(1rem+env(safe-area-inset-bottom))]`.
- **Foco**: Atrapado de foco nativo con retorno al disparador al cerrar. Primer foco automático en control `[data-autofocus]` o en el encabezado `h2` (`tabindex="-1"`).
- **Escape**: Tecla Escape y clic en el backdrop cierran el diálogo de forma nativa.

---

## 4. Reglas de Impresión (@media print)

```css
@media print {
  /* Ocultar elementos de navegacion y utilidades */
  nav,
  aside,
  header,
  footer,
  button,
  .no-print,
  [data-theme-toggle],
  [role="navigation"] {
    display: none !important;
  }

  /* Reset de fondo y textos para tinta limpia */
  body,
  main,
  #root,
  .print-container {
    background: #ffffff !important;
    color: #000000 !important;
    margin: 0 !important;
    padding: 0 !important;
    box-shadow: none !important;
    border: none !important;
    max-width: 100% !important;
  }

  /* Volante en hoja Carta / A4 */
  .payslip-sheet {
    border: 1px solid #cccccc !important;
    border-radius: 4px !important;
    padding: 20mm !important;
    page-break-inside: avoid !important;
    box-shadow: none !important;
  }

  /* Tipografia y tablas legibles */
  table {
    width: 100% !important;
    border-collapse: collapse !important;
  }

  th, td {
    border-bottom: 1px solid #e5e5e5 !important;
    padding: 6px 8px !important;
    color: #000000 !important;
  }

  .tabular-nums {
    font-variant-numeric: tabular-nums !important;
  }
}
```

---

## 5. Tokens Utilizados (Todos Existentes en MASTER)

- **Fondos**: `bg-bg`, `bg-surface`, `bg-surface-muted`, `bg-brand-soft`.
- **Textos**: `text-fg`, `text-muted`, `text-brand`, `text-brand-contrast`, `text-error`.
- **Bordes e interactivos**: `border-border`, `border-input`, `border-error`, `outline-ring`.
- **Tonos semánticos**:
  - `success`: `#146C3A` / `#E6F4EA` (claro), `#6EDB95` / `#10301D` (oscuro).
  - `warning`: `#8A4B00` / `#FDF1DC` (claro), `#F5B84A` / `#3A2A0C` (oscuro).
  - `error`: `#B42318` / `#FDECEA` (claro), `#FF8A80` / `#3D1715` (oscuro).
  - `info`: `#1F5FA8` / `#E8F1FB` (claro), `#7CB8FF` / `#0F2740` (oscuro).
  - `neutral`: `--muted` / `--surface-muted`.

---

## 6. Pares de Color para `contrast.test.ts`

| Par de Color | Fondo | Texto / Borde | Ratio Claro | Ratio Oscuro | Mínimo WCAG |
|---|---|---|:---:|:---:|:---:|
| Importe Neto en Caja | `bg-brand-soft` (`#EDEBFB` / `#262145`) | `text-brand` (`#4C3BCF` / `#9D8FFF`) | ≈ 7.0:1 | ≈ 5.6:1 | 4.5:1 |
| Texto en Caja de Neto | `bg-brand-soft` (`#EDEBFB` / `#262145`) | `text-fg` (`#16181D` / `#ECEDF2`) | > 15:1 | > 12:1 | 4.5:1 |
| Importe regular en tabla | `bg-surface` (`#FFFFFF` / `#1A1D26`) | `text-fg` (`#16181D` / `#ECEDF2`) | > 16:1 | > 13:1 | 4.5:1 |
| Cédula y subtexto | `bg-surface` (`#FFFFFF` / `#1A1D26`) | `text-muted` (`#5B6070` / `#A3A8B8`) | ≈ 5.5:1 | ≈ 6.5:1 | 4.5:1 |
| Encabezado de tabla | `bg-surface-muted` (`#EEF0F4` / `#232733`) | `text-muted` (`#5B6070` / `#A3A8B8`) | ≈ 5.7:1 | ≈ 6.3:1 | 4.5:1 |
| Badge de Estado Cerrado | `bg-success-bg` (`#E6F4EA` / `#10301D`) | `text-success` (`#146C3A` / `#6EDB95`) | > 6:1 | > 7:1 | 4.5:1 |
| Badge Estado Borrador | `bg-warning-bg` (`#FDF1DC` / `#3A2A0C`) | `text-warning` (`#8A4B00` / `#F5B84A`) | > 5:1 | > 6:1 | 4.5:1 |
| Borde de control interactivo | `bg-surface` | `border-input` (`#7D8294` / `#6B7085`) | ≥ 3:1 | ≥ 3:1 | 3.0:1 |

Todos los pares cumplen estrictamente WCAG 2.1 AA sin excepciones ni dependencias de librerías adicionales.

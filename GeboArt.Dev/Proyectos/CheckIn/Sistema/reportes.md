# Override de pantalla: Reportes y Analítica (`/admin/reportes`)

> Proyecto: CheckIn · Pantalla: `/admin/reportes`  
> Las reglas de este archivo mandan sobre `design-system/checkin/MASTER.md` **solo** en lo que se detalla aquí. Todo lo demás: MASTER.  
> **No introduce tokens nuevos ni pares de color nuevos.** Se mantiene estrictamente el estilo Minimalism & Swiss Style / Modern Corporate Utility, diales: variance 3 (sobrio), motion 2 (sutil), density 8 en panel administrativo.  
> Tipografía: Hanken Grotesk (`--font-sans`), `tabular-nums` obligatorio en fechas, horas, métricas, porcentajes e importes en RD$.  
> Cero dependencias pesadas de gráficos o animación: comparativas visuales por sucursal implementadas en HTML/CSS semántico accesible.

---

## 1. Layout y Navegación

- **Shell Estándar**: Integrado en el layout administrativo (`sidebar` fija de 240 px en $\ge 1024\text{ px}$, `bottom-nav` en $< 1024\text{ px}$).
- **Ancho Útil**: Contenido a ancho completo dentro del shell (`px-4 sm:px-6 lg:px-8 py-6`), acomodando tablas de reportes con múltiples columnas operacionales y financieras sin compresión excesiva.
- **Contenedores de Datos**: Tarjeta principal `Card` con contenedor de desplazamiento horizontal interno (`overflow-x-auto`) desde $640\text{ px}$ (`sm`); la página principal **nunca** experimenta scroll horizontal en ningún breakpoint.
- **Corte Móvil**: Por debajo de $640\text{ px}$ (`sm`), la vista conmuta fluidamente de tabla tabular a tarjetas estructuradas verticalmente por colaborador o por evento de auditoría.
- **Scroll Padding**: Compensación `scroll-padding-top` y `scroll-padding-bottom` de al menos $64\text{ px}$ para evitar solapamientos con la barra superior o inferior al navegar con foco secuencial.

---

## 2. Componentes Propios de la Pantalla (Guía para Frontend)

| Pieza | Regla Visual y Contrato de Diseño |
|---|---|
| **Selector de Categorías (`Tabs`)** | Barra de pestañas táctiles con `role="tablist"` y `aria-label="Categorías de reporte"`. Pestaña inactiva: `text-muted hover:text-fg hover:bg-surface-muted px-4 py-2.5 rounded-md font-medium text-sm transition-colors min-h-11`. Pestaña activa: `bg-brand-soft text-brand font-semibold shadow-xs` con `aria-selected="true"`. En móvil ($< 640\text{ px}$): carrusel deslizable con `overflow-x-auto no-scrollbar` o grilla compacta de 2x2. |
| **Barra de Filtros Unificados** | `Card p-4 bg-surface border border-border rounded-lg shadow-card space-y-4`. Fila 1: Presets rápidos de fecha ("Esta semana", "Esta quincena", "Este mes", "Mes anterior", "Personalizado") en píldoras o botones segmentados (`Button secondary size-sm min-h-11`). Fila 2: Selectores `<input type="date">` (`from`, `to`), selector de Sucursal (`Select`) y selector reactivo de Colaborador (`Select`). |
| **Barra de Acciones de Exportación** | Bloque alineado a la derecha en escritorio y apilado en móvil: Botón `"Exportar CSV (Excel)"` (`Button secondary`, ícono `Download` / `FileSpreadsheet`, `min-h-11`) + Botón `"Imprimir / Guardar PDF"` (`Button secondary`, ícono `Printer`, `min-h-11`). Ambos con micro-tooltip explicativo accesible. |
| **Tarjetas KPI Ejecutivas (`KpiCard`)** | Grilla de 4 tarjetas (`grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4`). Contenedor `rounded-lg border bg-surface p-4 shadow-card`. Etiqueta: `text-xs uppercase tracking-wide text-muted`. Cifra principal: `text-2xl sm:text-3xl font-bold tabular-nums text-fg`. Subtexto o comparativa: `text-xs text-muted tabular-nums flex items-center gap-1`. |
| **Barra Comparativa por Sucursal** | Bloque visual sin librerías externas: contenedor `bg-surface border border-border rounded-lg p-4 space-y-3`. Cada sucursal presenta una fila con: Nombre de sucursal (`text-sm font-medium text-fg min-w-[120px]`), barra de progreso `bg-surface-muted rounded-full h-3 flex-1 overflow-hidden`, relleno activo `bg-brand rounded-full transition-all duration-300` con `role="progressbar"`, y valor porcentual/horas a la derecha (`text-sm font-semibold tabular-nums text-fg min-w-[64px] text-right`). |
| **Tabla Densa de Reporte ($\ge 640\text{ px}$)** | Alto de fila estándar: 52 px (`h-13`), alineación vertical `align-middle`. Encabezados `thead`: `bg-surface-muted text-xs uppercase tracking-wider text-muted font-bold text-left px-4 py-3`. Celdas de texto: `text-sm text-fg px-4 py-3`. Celdas numéricas y monetarias: `text-sm tabular-nums text-right font-medium text-fg px-4 py-3`. Fila de totales `tfoot`: `bg-surface-muted font-bold border-t-2 border-border text-fg`. |
| **Tarjeta Móvil de Colaborador ($< 640\text{ px}$)** | Contenedor `rounded-lg border border-border bg-surface p-4 shadow-card space-y-2.5`. Fila 1: Nombre del colaborador (`font-bold text-base text-fg`) y sucursal (`Badge neutral text-xs`). Fila 2: Grilla de métricas clave 2x2 con etiquetas pequeñas `text-xs text-muted` y cifras en `text-base font-semibold tabular-nums text-fg`. |
| **Tarjeta Móvil de Auditoría ($< 640\text{ px}$)** | Contenedor `rounded-lg border border-border bg-surface p-4 shadow-card space-y-2`. Fila 1: Timestamp formateado `text-xs text-muted tabular-nums` y badge de acción (`info`, `warning` o `neutral`). Fila 2: Actor responsable y entidad afectada. Fila 3: Botón de ancho completo `"Ver Detalles / Diff"` (`Button ghost size-sm min-h-11`). |
| **Badge de Marcaje Fuera de Geocerca** | Píldora `Badge` con tono `warning` e ícono `AlertTriangle`: `"Pendiente (Fuera de geocerca · 320 m)"`. En tabla compacta: `AlertTriangle` `size-4 text-warning` + tooltip nativo accesible con la distancia en metros. |
| **Banner de Periodo Borrador en Costos** | `Alert` con tono `info` e ícono `Info`: *"Este reporte incluye periodos de nómina en estado Borrador (cifras proyectadas no cerradas)."* Incluye checkbox accesible para alternar `"Incluir periodos en borrador"`. |

---

## 3. Diálogos y Modales (Diálogo de Auditoría D1)

Implementado sobre el componente `Dialog` nativo (`<dialog>` con `showModal()`):
- **Escritorio ($\ge 640\text{ px}$)**: Centrado en pantalla, ancho máximo de 680 px (`max-w-2xl`), `rounded-lg`, `shadow-raised`.
- **Móvil ($< 640\text{ px}$)**: Hoja inferior a ancho completo (`rounded-t-xl`, `max-h-[85dvh]`, `pb-[calc(1rem+env(safe-area-inset-bottom))]`).
- **Visor de Diff Sanitizado**:
  - Tabla comparativa de dos columnas: `"Campo / Propiedad"`, `"Valor Anterior"`, `"Valor Nuevo"`.
  - Valores modificados resaltados con fondos semánticos sutiles: cambios borrados con `bg-error-bg text-error` y valores nuevos con `bg-success-bg text-success`.
  - Se garantiza por diseño la exclusión absoluta de secretos (`passwordHash`, `pinHash`, `faceTemplateEnc`, `kioskSecret`) mostrando la leyenda `"Metadatos sanitizados bajo Ley 172-13"`.
- **Accesibilidad**: Atrapado de foco nativo, cierre con tecla Escape o backdrop, retorno del foco al elemento disparador.

---

## 4. Reglas de Impresión (@media print)

```css
@media print {
  /* Ocultar elementos de navegacion interactiva y controles de pantalla */
  nav,
  aside,
  header,
  footer,
  button,
  .no-print,
  [data-theme-toggle],
  [role="navigation"],
  [role="tablist"],
  form,
  .filter-bar {
    display: none !important;
  }

  /* Reset de página a fondo blanco puro y texto negro institucional */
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

  /* Membrete formal institucional en la primera página */
  .print-header {
    display: block !important;
    border-bottom: 2px solid #16181d !important;
    padding-bottom: 12px !important;
    margin-bottom: 16px !important;
  }

  /* Tablas de datos optimizadas para papel Carta / A4 */
  table {
    width: 100% !important;
    border-collapse: collapse !important;
    font-size: 9pt !important;
  }

  thead {
    display: table-header-group !important; /* Repite encabezados en cada página */
  }

  tr {
    page-break-inside: avoid !important; /* Previene quiebres de página dentro de una fila */
  }

  th {
    border-bottom: 1.5pt solid #000000 !important;
    color: #000000 !important;
    font-weight: 700 !important;
    text-transform: uppercase !important;
    font-size: 8pt !important;
    padding: 6px 4px !important;
  }

  td {
    border-bottom: 0.5pt solid #cccccc !important;
    padding: 5px 4px !important;
    color: #000000 !important;
  }

  tfoot {
    display: table-footer-group !important;
    font-weight: bold !important;
    border-top: 1.5pt solid #000000 !important;
  }

  .tabular-nums {
    font-variant-numeric: tabular-nums !important;
  }

  /* Bloque de firmas al pie de la última página */
  .print-footer-signatures {
    display: flex !important;
    justify-content: space-between !important;
    margin-top: 40px !important;
    page-break-inside: avoid !important;
  }
}
```

---

## 5. Tokens Utilizados (Todos Existentes en MASTER)

- **Fondos**: `bg-bg`, `bg-surface`, `bg-surface-muted`, `bg-brand-soft`.
- **Textos**: `text-fg`, `text-muted`, `text-brand`, `text-brand-contrast`, `text-error`, `text-success`, `text-warning`.
- **Bordes e interactivos**: `border-border`, `border-input`, `border-error`, `outline-ring`.
- **Tonos semánticos**:
  - `success`: `#146C3A` / `#E6F4EA` (claro), `#6EDB95` / `#10301D` (oscuro).
  - `warning`: `#8A4B00` / `#FDF1DC` (claro), `#F5B84A` / `#3A2A0C` (oscuro).
  - `error`: `#B42318` / `#FDECEA` (claro), `#FF8A80` / `#3D1715` (oscuro).
  - `info`: `#1F5FA8` / `#E8F1FB` (claro), `#7CB8FF` / `#0F2740` (oscuro).
  - `neutral`: `--muted` / `--surface-muted`.

---

## 6. Pares de Color para `contrast.test.ts`

| Par de Color | Fondo | Texto / Elemento | Ratio Claro | Ratio Oscuro | Mínimo WCAG |
|---|---|---|:---:|:---:|:---:|
| Pestaña de Reporte Activa | `bg-brand-soft` (`#EDEBFB` / `#262145`) | `text-brand` (`#4C3BCF` / `#9D8FFF`) | ≈ 7.0:1 | ≈ 5.6:1 | 4.5:1 |
| Pestaña Inactiva | `bg-surface` (`#FFFFFF` / `#1A1D26`) | `text-muted` (`#5B6070` / `#A3A8B8`) | ≈ 5.5:1 | ≈ 6.5:1 | 4.5:1 |
| Cifra KPI Ejecutiva | `bg-surface` (`#FFFFFF` / `#1A1D26`) | `text-fg` (`#16181D` / `#ECEDF2`) | > 16:1 | > 13:1 | 4.5:1 |
| Etiqueta KPI Ejecutiva | `bg-surface` (`#FFFFFF` / `#1A1D26`) | `text-muted` (`#5B6070` / `#A3A8B8`) | ≈ 5.5:1 | ≈ 6.5:1 | 4.5:1 |
| Encabezado de Tabla | `bg-surface-muted` (`#EEF0F4` / `#232733`) | `text-muted` (`#5B6070` / `#A3A8B8`) | ≈ 5.7:1 | ≈ 6.3:1 | 4.5:1 |
| Celda Numérica Tabular | `bg-surface` (`#FFFFFF` / `#1A1D26`) | `text-fg` (`#16181D` / `#ECEDF2`) | > 16:1 | > 13:1 | 4.5:1 |
| Totales de Consolidado (`tfoot`) | `bg-surface-muted` (`#EEF0F4` / `#232733`) | `text-fg` (`#16181D` / `#ECEDF2`) | > 15:1 | > 12:1 | 4.5:1 |
| Barra de Progreso Activa | `bg-surface-muted` (`#EEF0F4` / `#232733`) | `bg-brand` (`#4C3BCF` / `#9D8FFF`) | > 6.0:1 | > 4.5:1 | 3.0:1 (gráfico) |
| Badge Fuera de Geocerca | `bg-warning-bg` (`#FDF1DC` / `#3A2A0C`) | `text-warning` (`#8A4B00` / `#F5B84A`) | > 5:1 | > 6:1 | 4.5:1 |
| Borde de Selector Fecha | `bg-surface` (`#FFFFFF` / `#1A1D26`) | `border-input` (`#7D8294` / `#6B7085`) | ≥ 3:1 | ≥ 3:1 | 3.0:1 |

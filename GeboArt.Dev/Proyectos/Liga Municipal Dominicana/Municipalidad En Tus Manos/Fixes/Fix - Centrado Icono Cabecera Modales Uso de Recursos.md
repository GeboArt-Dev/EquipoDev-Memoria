---
tags:
  - devfix
  - rca
  - code-review
  - css
  - fontawesome
  - municipalidad-en-tus-manos
proyecto: "[[Municipalidad En Tus Manos]]"
fecha: 2026-11-19
estado: LISTO PARA MERGE
---

# Fix: Centrado del Ícono Institucional en Cabeceras de Modales de Uso de Recursos (`.modal-header .fa-stack`)

## 1. Análisis de Causa Raíz (RCA)
En las cabeceras de los modales de la sección **USO DE RECURSOS** (`.modal-header .fa-stack`), el glifo blanco (`.fa-stack-1x` / `.fa-inverse`) aparecía desplazado hacia la esquina superior izquierda del círculo azul institucional (`.fa-circle.fa-stack-2x`):
- En `assets/css/victor.css:4873-4908`, la regla previa aplicaba `position: absolute !important; inset: 0 !important;` sobre `.modal-header .fa-stack .fa-stack-1x` tratando de centrarlo con Flexbox.
- Sin embargo, el plugin oficial de FontAwesome inyecta offsets geométricos nativos (`top`, `left`, `transform: translate(...)`, `width: 100%`) tanto en modo **Webfonts (`::before`)** como en modo **SVG+JS (`<svg class="svg-inline--fa">`)**. La colisión entre `position: absolute; inset: 0;` y las transformaciones/dimensiones de FontAwesome empujaba la caja del glifo al cuadrante superior izquierdo.

## 2. Parche Mínimo Aplicado
- **`assets/css/victor.css:4869-4943`**:
  1. Se transformó directamente el contenedor `.modal-header .fa-stack` en el círculo azul institucional (`48x48px`, `background-color: var(--color-lmd-blue, #17315c) !important`, `border-radius: 50% !important`, `display: inline-flex !important`, `align-items: center !important`, `justify-content: center !important`).
  2. Se ocultó la capa intermedia redundante `.modal-header .fa-stack .fa-circle.fa-stack-2x` (`display: none !important`), eliminando discrepancias de línea base de fuente o viewBox SVG.
  3. Se neutralizaron todos los posicionamientos absolutos y transformaciones en `.fa-stack-1x`, `.fa-inverse`, `.icon-wrapper` y sus hijos `<svg>` (`position: static !important`, `inset: auto !important`, `top/left/right/bottom: auto !important`, `transform: none !important`, `width: auto !important`, `height: auto !important`), delegando el centrado 100% al Flexbox del contenedor padre `.fa-stack`.
- **`assets/function/enqueue-scripts.php:4`**:
  - Bump de versión de caché (`$asset_version = '2026.05.11.0.14'`) para forzar la recarga inmediata de `victor.css` en navegadores y proxies.

## 3. Cobertura de Test de Regresión
- **`tests/test-resource-modals-transparency.php:100-113`**:
  - Aserciones unitarias que verifican que `.modal-header .fa-stack` posea `background-color: var(--color-lmd-blue, #17315c) !important` y `border-radius: 50% !important`, que `.fa-circle.fa-stack-2x` tenga `display: none !important`, y que `.fa-stack-1x` declare `position: static !important`, `transform: none !important`, `width: auto !important` y `height: auto !important`.

## 4. Auditoría de Code Review
- **Seguridad y Contratos**: 0 vulnerabilidades; sin impacto en lógica PHP ni endpoints.
- **Suite de Tests**: `Test_METM_Resource_Modals_Transparency` ejecutada en verde (`[OK]`, exit code `0`).
- **Veredicto**: **LISTO PARA MERGE**.

---
tipo: adr-hibrido
proyecto: "Municipalidad En Tus Manos"
etapa_respira: "Sistema"
estado: "aprobado"
fecha: "2026-11-18"
referencia_estructura: "[[Estructura/Narrativa-y-UX]]"
referencia_adr: "[[ADR/ADR 009 - Homologacion Modales Uso de Recursos y Ficha Imprimible Peatonal]]"
seguridad_pii: "SHA-256"
tags: ["Municipalidad-En-Tus-Manos", "METM", "LMD", "sistema", "adr-hibrido", "uso-de-recursos", "infraestructura-peatonal"]
---

# ADR Híbrido: Sistema Visual `.metm-tm-*`, Contratos ACF y Motor de Impresión Determinista — Municipalidad En Tus Manos (METM)

> **Nota Madre**: [[Municipalidad En Tus Manos]] | **Estructura UX**: [[Estructura/Narrativa-y-UX]] | **ADR de Ingeniería**: [[ADR/ADR 009 - Homologacion Modales Uso de Recursos y Ficha Imprimible Peatonal]]

---

## 1. Contexto y Diagnóstico Epistémico del Sistema Híbrido

- **`[Seguro]` Grounding en Memoria (`[HV-FE-001]`)**: En cumplimiento del aprendizaje validado `HV-FE-001` (*Integración Modular de Google Chrome Modern Web Guidance*), se descarta el uso de popovers posicionados absolutamente vía jQuery, carruseles OwlCarousel de 1 ítem para datos tabulares y manipulaciones de visibilidad con `hide('fast')`, adoptando primitivas **Baseline (Widely Available)** nativas: CSS Grid (`auto-fill`, `minmax`), CSS Custom Properties (`--metm-tm-*`), elementos semánticos colapsables (`<details>` / `<summary>` o paneles en flujo sin colisión de viewport) y reglas nativas `@media print` con control de paginación (`break-inside: avoid`).
- **`[Seguro]` Restricción Inviolable CA-02**: El bloque `parts/shared/block_infraestructura_peatonal.php` conserva **100% intacta su interfaz en pantalla (desktop y mobile)**; toda intervención sobre dicho archivo se limita a:
  1. Reparar el punto y coma faltante en la declaración CSS `--ip-orange: #f58221; --ip-bg: #f2f2f2;` (`#L127`).
  2. Incorporar el membrete exclusivo de impresión `.ip-print-header` (`display: none` en pantalla, `display: flex !important` en `@media print`).
  3. Expandir determinísticamente los 4 paneles `.ip-pc` en `@media print` y en `ip_print_content(uid)` esperando la carga completa de imágenes (`img.complete` / `onload` con timeout de seguridad) antes de invocar `printWindow.print()`.
- **`[Probable]` Impacto en Rendimiento y UX Ciudadana**: La sustitución de carruseles de 1 ítem y el renderizado diferido de gráficos radiales ApexCharts mediante el evento `shown.bs.modal` en `assets/js/metm-footer-charts.js` eliminará los errores de cálculo de dimensiones en modales ocultos (`width: 0`) y reducirá el tiempo de inspección ciudadana de las evidencias en más de un 60%.

---

## 2. Arquitectura de Software y Sistema de Diseño CSS `.metm-tm-*`

### 2.1 Diagrama de Arquitectura de Componentes

```mermaid
flowchart TB
    subgraph CoreCSS ["Hoja de Estilos Institucional (assets/css/victor.css)"]
        TOKENS["Variables CSS :root\n(--metm-tm-navy, --metm-tm-primary, --metm-tm-orange, --metm-tm-green)"]
        LAYOUT["Sistema de Layout .metm-tm-*\n(.metm-tm-header, .metm-tm-kpis, .metm-tm-grid, .metm-tm-card)"]
        COLLAPSE["Paneles en Flujo y Evidencias\n(.metm-tm-details, .metm-tm-work-card, .metm-tm-gallery)"]
    end

    subgraph BlocksPHP ["Plantillas Modales USO DE RECURSOS (parts/shared/)"]
        ARQ1["Arquetipo 1: Obra y Finanzas\nblock_aceras_contenes.php\nblock_obras_infraestructura.php\nblock_programa_asfalto.php\nblock_ppm.php"]
        ARQ2["Arquetipo 2: Equipamiento\nblock_inversion_servicios.php"]
        ARQ3["Arquetipo 3: Capacidad Técnica\nblock_capacitacion.php\nblock_asistencias_asesorias.php"]
        ARQ4["Arquetipo 4: Mérito Municipal\nblock_reconocimientos_incentivos.php"]
        PEAT["Ficha Oficial Imprimible (CA-02)\nblock_infraestructura_peatonal.php"]
    end

    subgraph RuntimeJS ["Motor de Gráficos e Interacción (assets/js/metm-footer-charts.js)"]
        MODAL_EVT["Listener shown.bs.modal\nRender / Resize Determinista de ApexCharts"]
        PRINT_FN["ip_print_content(uid)\nClonación DOM + Expansión .ip-pc + Wait Images + print()"]
    end

    TOKENS --> LAYOUT --> COLLAPSE
    COLLAPSE --> ARQ1 & ARQ2 & ARQ3 & ARQ4
    MODAL_EVT --> ARQ1
    PRINT_FN --> PEAT
```

### 2.2 Especificación de Clases del Sistema `.metm-tm-*` en `assets/css/victor.css`
- **`.metm-tm-modal-body`**: Contenedor raíz interior de los modales homologados con fondo `--metm-tm-bg` (`#f4f6f9`), tipografía `Montserrat` y padding responsivo (`16px` en mobile, `24px` en desktop).
- **`.metm-tm-header`**: Cabecera ejecutiva con degradado institucional azul marino (`#17315c` a `#002d5d`), contenedor de ícono circular blanco, título del bloque, subtítulo descriptivo y badge de estado o período.
- **`.metm-tm-kpis`**: Bento Grid superior de indicadores totalizadores (`display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 14px;`).
- **`.metm-tm-kpi-card`**: Tarjeta individual de KPI con borde izquierdo semántico (`4px solid`), etiqueta superior en mayúsculas compactas (`.metm-tm-kpi-label`), cifra principal destacada (`.metm-tm-kpi-value`, `1.35rem`, `font-weight: 700`) y nota auxiliar (`.metm-tm-kpi-sub`).
- **`.metm-tm-summary-grid`**: Grilla de 2 columnas en desktop (`7fr 5fr`) y 1 columna en mobile (`< 992px`) para alinear las tarjetas financieras/acordeones junto al tarjeta del gráfico radial ApexCharts (`.metm-tm-chart-card`) sin márgenes negativos.
- **`.metm-tm-details`**: Componente desplegable nativo (`<details>` / `<summary>`) para *«Concepto de los Fondos»* y *«Tabla de Transferencias»*, con tabla financiera `.metm-tm-table` desplazable horizontalmente (`overflow-x: auto`) en viewports móviles.
- **`.metm-tm-grid`**: Grilla multi-tarjeta (`grid-template-columns: repeat(auto-fill, minmax(280px, 1fr)); gap: 16px;`) que reemplaza los carruseles OwlCarousel de 1 ítem en *Inversión en Servicios*, *Capacitación ICAM*, *Asistencias y Asesorías* y *Reconocimientos o Incentivos*.
- **`.metm-tm-work-card`**: Tarjeta de obra física con cabecera de título/monto, barra de 4 estados de progreso (`.metm-tm-steps`) y galería de miniaturas Fancybox (`.metm-tm-thumbs`) visible de forma nativa.

---

## 3. Contratos de Datos ACF, Remediación de los 6 Bugs de Integridad y Esquemas JSON

### 3.1 Matriz de Remediación de los 6 Defectos de Integridad en `parts/shared/block_*.php`

| # | Archivo Afectado | Defecto Detectado en Código | Solución Arquitectónica Determinista |
| :-: | :--- | :--- | :--- |
| **1** | `parts/shared/block_capacitacion.php` | Hardcode literal `<span>2</span>` en el contador de cursos impartidos (`#L59`). | Calcular dinámicamente `$total_cursos = is_array($cursos_impartidos) ? count($cursos_impartidos) : 0;` e imprimir `esc_html($total_cursos)`. |
| **2** | `parts/shared/block_programa_asfalto.php` | Condición muerta `if ('dejarVerLasTransferencias' === 'si')` (`#L74`, comparación entre dos strings constantes siempre `false`). | Evaluar el campo/variable real `!empty($tabla_de_transferencias)` (o flag ACF correspondiente) dentro de un bloque `<details class="metm-tm-details">` accesible. |
| **3** | `parts/shared/block_obras_infraestructura.php` y `parts/shared/block_programa_asfalto.php` | Typo en índice de array ACF `$image['cation']` (`#L204` y `#L160`), provocando `Undefined array key "cation"` y pérdida del pie de foto. | Normalizar acceso seguro: `$caption = isset($image['caption']) ? esc_attr($image['caption']) : '';`. |
| **4** | `parts/shared/block_aceras_contenes.php` | Etiqueta HTML malformada `</>` (`#L279`) que corrompe el árbol DOM del modal. | Eliminar el token inválido `</>` y cerrar semánticamente el contenedor del bloque. |
| **5** | `parts/shared/block_infraestructura_peatonal.php` | Falta de punto y coma en `:root` (`#L127`): `--ip-orange: #f58221 --ip-bg: #f2f2f2;`. | Separar correctamente `--ip-orange: #f58221; --ip-bg: #f2f2f2;`. |
| **6** | `parts/shared/block_inversion_servicios.php` | Colisión global de galerías Fancybox: todas las filas iteradas comparten `data-fancybox="gallery"` (`#L67-L84`). | Aislar el atributo por índice de fila y post: `data-fancybox="gallery-inv-<?php echo esc_attr($post_id . '-' . $row_index); ?>"`. |

### 3.2 Contrato JSON-Schema de Payloads de Gráficos y Datos ACF (`window.metmFooterChartsData`)

Aunque los bloques modales se renderizan server-side en PHP consumiendo ACF, el puente de datos hacia `assets/js/metm-footer-charts.js` y la estructura normalizada de cada bloque cumplen el siguiente contrato formal JSON-Schema:

#### Request / Input Contract (Contexto de Renderizado de Bloque Compartido):
```json
{
  "$schema": "http://json-schema.org/draft-07/schema#",
  "title": "METMSharedBlockRenderContext",
  "type": "object",
  "required": ["post_id", "block_slug"],
  "properties": {
    "post_id": {
      "type": "integer",
      "minimum": 1,
      "description": "ID del post del Ayuntamiento o Distrito Municipal en WordPress."
    },
    "block_slug": {
      "type": "string",
      "enum": [
        "block_infraestructura_peatonal",
        "block_aceras_contenes",
        "block_obras_infraestructura",
        "block_programa_asfalto",
        "block_ppm",
        "block_inversion_servicios",
        "block_capacitacion",
        "block_asistencias_asesorias",
        "block_reconocimientos_incentivos"
      ]
    }
  }
}
```

#### Response / Client Data Contract (`window.metmFooterChartsData` + Estado de Bloque):
```json
{
  "$schema": "http://json-schema.org/draft-07/schema#",
  "title": "METMFooterChartsAndModalContract",
  "type": "object",
  "required": ["colorForCharts"],
  "properties": {
    "colorForCharts": {
      "type": "string",
      "pattern": "^#([A-Fa-f0-9]{6}|[A-Fa-f0-9]{3})$"
    },
    "acerasPorcentaje": {
      "type": "number",
      "minimum": 0,
      "maximum": 100
    },
    "asfaltoPorcentaje": {
      "type": "number",
      "minimum": 0,
      "maximum": 100
    },
    "ppmPorcentaje": {
      "type": "number",
      "minimum": 0,
      "maximum": 100
    },
    "obrasPorcentajes": {
      "type": "array",
      "items": {
        "type": "object",
        "required": ["selector", "percent"],
        "properties": {
          "selector": { "type": "string" },
          "percent": { "type": "number", "minimum": 0, "maximum": 100 }
        }
      }
    }
  }
}
```

#### Error / Fallback State Contract (Sin Datos ACF o Cero Registros):
```json
{
  "status": "empty_state",
  "error": {
    "code": "ACF_DATA_EMPTY",
    "http_equivalent": 204,
    "message": "No existen registros cargados para este programa en la entidad municipal consultada.",
    "ui_fallback": ".metm-tm-empty-state"
  }
}
```

---

## 4. Rediseño Determinista de Impresión en `block_infraestructura_peatonal.php` y Listener `shown.bs.modal`

### 4.1 Motor de Impresión Determinista (`ip_print_content(uid)` y `@media print`)
- **`[Seguro]` Cabecera Exclusiva de Impresión (`.ip-print-header`)**:
  - Se inserta dentro de `#<?php echo esc_attr($ip_UID); ?>` con `display: none;` en pantalla.
  - En `@media print`, `.ip-print-header` pasa a `display: flex !important; justify-content: space-between; align-items: center; border-bottom: 2px solid #002d5d; padding-bottom: 12px; margin-bottom: 16px;`.
  - Muestra: Logo institucional LMD / METM, título *«Programa de Infraestructura Peatonal — Ficha Oficial de Rendición de Cuentas»*, nombre del Ayuntamiento/Distrito Municipal (`get_the_title($POST_ID)`), estado del proyecto y fecha de actualización/impresión.
- **`[Seguro]` Reglas `@media print` de Despliegue Total**:
  - `.ip-grid-2 { display: block !important; }` y `.ip-sticky { position: static !important; margin-top: 16px !important; }` para evitar solapamientos o recortes de columnas sticky en papel A4/Carta.
  - `.ip-panel { margin-bottom: 14px !important; break-inside: avoid; page-break-inside: avoid; }`.
  - `.ip-pc { height: auto !important; opacity: 1 !important; overflow: visible !important; display: block !important; }` y `.ip-pi { padding: 14px 16px !important; }`, garantizando que las **4 etapas** (*Plan de Acción*, *Capacitación Técnica*, *Transferencia de Fondos 1ra y 2da Fase*, y *Ejecución Física 1ra y 2da Etapa*) se impriman completas independientemente de qué acordeón estuviera abierto en pantalla.
  - `.ip-btn, .ip-participa-card, .ip-chevron, .ip-doc-filters { display: none !important; }` para suprimir controles interactivos.
- **`[Seguro]` Función `ip_print_content(uid)` con Sincronización de Activos**:
  - Clona el nodo `#uid`, fuerza en el árbol clonado `aria-expanded="true"` en todos los `.ip-panel` y remueve estilos inline `height: 0px` / `opacity: 0` puestos por `noUiSlider`/JS en `.ip-pc`.
  - Inyecta una hoja `<style>` dedicada de impresión en `printWindow`, espera la carga de todas las hojas de estilo e imágenes (`Promise.all` sobre `img.complete` / `onload` / `onerror` con timeout máximo de `1200ms`) y ejecuta `printWindow.focus(); printWindow.print();`.

### 4.2 Sincronización de ApexCharts en Modales Bootstrap (`assets/js/metm-footer-charts.js`)
- **`[Seguro]` Problema Resuelto**: Cuando ApexCharts se inicializa mientras un modal Bootstrap tiene `display: none`, el contenedor SVG calcula dimensiones nulas o desalineadas, y los contenedores antiguos dependían de `hide('fast')` sobre `#general-container-progreso-evidencias`, `#general-container-progreso-evidencias-ppm` y `.progress_evidences_work_container`.
- **`[Seguro]` Decisión Técnica**:
  1. Eliminar las llamadas automáticas a `.hide('fast')` en `assets/js/metm-footer-charts.js` (`#L442`, `#L456`, `#L470`) para que las tarjetas de progreso y evidencias del nuevo diseño `.metm-tm-*` sean visibles por defecto, manteniendo compatibilidad hacia atrás con los botones de toggle si existen en DOM.
  2. Registrar un listener delegado `$(document).on('shown.bs.modal', '.modal', function () { ... })` que invoque la función de inicialización/actualización de gráficos radiales ApexCharts (`chart_construccion_aceras`, `chart_programa_asfalto`, `chart_ppm`, `.chart_obras_infraestructura`) y dispare `window.dispatchEvent(new Event('resize'))` para asegurar un renderizado geométrico exacto al abrir cada modal.

---

## 5. Seguridad, Protección PII (SHA-256) y Telemetría Institucional

1. **`[Seguro]` Escapado y Sanitización en Plantillas WordPress**:
   - Todo dato proveniente de ACF se sanitiza estrictamente con `esc_html()`, `esc_attr()`, `esc_url()` y `wp_kses_post()` según su contexto semántico.
2. **`[Seguro]` Protección de PII y Hashing SHA-256 en Eventos de Participación Ciudadana**:
   - Los bloques de participación ciudadana (`participa_recibe_informacion` y `participa_expresa_ideas`) no exponen PII en URLs, DOM público ni `dataLayer`. Cualquier evento analítico de conversión institucional que procese identificadores de contacto normaliza (`trim().toLowerCase()`) y aplica hash criptográfico **SHA-256** antes de su transmisión server-side.
3. **`[Seguro]` Gobernanza de Despliegue**:
   - Cero dependencias externas nuevas en `package.json` ni `composer.json` (costo recurrente `$0.00 USD`), operando íntegramente sobre el stack autorizado del tema WordPress `municipalidad`.

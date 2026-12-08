---
tipo: hipotesis-validadas
etapa_respira: "Alineacion"
proyecto: "Municipalidad En Tus Manos"
cliente: "Liga Municipal Dominicana"
version: "v4.3.42"
estado: "validado"
fecha: "2026-11-18"
tags:
  - geboart-dev
  - metm
  - lmd
  - respira
  - alineacion
  - aprendizajes
---

# Hipótesis Validadas y Capitalización Institucional — Etapa A (Alineación)

> **Cuenta:** [[LMD]] ➔ [[Municipalidad En Tus Manos]]
> **Ciclo RESPIRA®:** Mejora Visual de Modales de USO DE RECURSOS (`.metm-tm-*`) y Ficha Oficial Imprimible de Infraestructura Peatonal (`v4.3.42`).

---

## 1. Aprendizajes Arquitectónicos y Patrones Reutilizables

### 1.1 Hipótesis H-01: Impresión Determinista de Componentes con Paneles Colapsados (Bootstrap Accordion / Collapse)
- **Problema Detectado:** En componentes interactivos con acordeones Bootstrap (`.collapse:not(.show)` con `height: 0px; overflow: hidden`), invocar `window.print()` o copiar el `innerHTML` crudo hacia una ventana emergente trunca el 75% de la información porque los paneles cerrados conservan su estado colapsado o estilos inline de altura cero.
- **Solución Validada (`[Seguro]`):**
  1. **Inmutabilidad del DOM en Pantalla (CA-02):** Nunca mutar destructivamente el modal activo en la vista principal del usuario.
  2. **Clonación DOM y Expansión Explícita:** Clonar el árbol del componente (`cloneNode(true)`), eliminar atributos restrictivos de altura inline y forzar en todos los nodos `.collapse` / `.panel-collapse` las reglas `display: block !important; height: auto !important; max-height: none !important; overflow: visible !important; visibility: visible !important; opacity: 1 !important`.
  3. **Sincronización con Ciclo de Carga (`onload`):** Envolver la llamada a `printWindow.focus(); printWindow.print();` dentro del evento `printWindow.onload` (con fallback temporizado seguro) para garantizar que hojas de estilo, tipografías e imágenes del membrete institucional estén completamente renderizadas antes de abrir el diálogo nativo de impresión A4.
- **Estandarización:** Este patrón (`ip_print_content(uid)` + bloque `@media print` A4 con `page-break-inside: avoid`) queda establecido como el estándar oficial de TÊTE 360 / Equipo-Dev para todas las fichas imprimibles de portales gubernamentales.

### 1.2 Hipótesis H-02: Sistema de Diseño por Arquetipos de Transparencia (`.metm-tm-*`)
- **Problema Detectado:** La proliferación de estilos ad-hoc por cada bloque presupuestario generaba deuda visual, tablas rotas en pantallas móviles y dificultad para comparar indicadores entre municipios.
- **Solución Validada (`[Seguro]`):** Agrupar cualquier modal de transparencia fiscal en **4 Arquetipos Canónicos** bajo el namespace `.metm-tm-*`:
  - **Arquetipo A (Inversión y Planificación — Hero + Tabla + Documento):** Presupuesto Participativo y Plan Municipal de Desarrollo.
  - **Arquetipo B (Flujos Financieros y Series — Tabs/KPIs + Gráfica + Tabla):** Transferencias del Gobierno Central, Ejecución Presupuestaria y Nómina.
  - **Arquetipo C (Ingresos y Cápita — Comparativa + Tabla Detallada):** Recaudaciones Propias.
  - **Arquetipo D (Contratación Pública — Bento Grid Multi-KPI):** Compras y Contrataciones (Mipymes, Mujeres, Procesos).
- **Impacto:** Reducción del tiempo de desarrollo e inspección QA de nuevos bloques municipales en más de un 60%, garantizando accesibilidad y diseño Mobile-First uniforme.

### 1.3 Hipótesis H-03: Redimensionamiento Reactivo de Gráficos en Contenedores Ocultos (`shown.bs.modal`)
- **Problema Detectado:** Las librerías de visualización (ECharts, Chart.js, Google Charts) inicializadas mientras un modal o pestaña Bootstrap tiene `display: none` calculan un ancho de `0px` o desbordan su contenedor al abrirse.
- **Solución Validada (`[Seguro]`):** Centralizar en `assets/js/metm-footer-charts.js` un listener delegado global sobre `jQuery(document).on('shown.bs.modal shown.bs.tab', ...)` que dispare `window.dispatchEvent(new Event('resize'))` y el método `.resize()` de las instancias activas tras la transición CSS del modal.

---

## 2. Estado de Cierre del Ciclo RESPIRA® (`v4.3.42`)
- **Revelación (R):** Completada en [[GeboArt.Dev/Proyectos/Smart Logic Solutions/Perfil-Cliente]].
- **Estructura (E):** Completada en [[Estructura/Narrativa-y-UX]].
- **Sistema (S):** Completada en [[Sistema/ADR-Hibrido]] y [[ADR/ADR 009 - Homologacion Modales Uso de Recursos y Ficha Imprimible Peatonal]].
- **Planificación (P):** Completada y aprobada en [[Planificacion/Backlog-y-Presupuesto]].
- **Implementación (I):** Certificada con Doble QA (`18/18 PASS`) en [[Implementacion/Certificado-Doble-QA]].
- **Resultados (R):** Medidos y desplegados en Beta (`HTTP 200 OK`) en [[Resultados/Reporte-Telemetria-Dual]].
- **Alineación (A):** Capitalizada en el presente documento.

[[Resultados/Reporte-Telemetria-Dual|⬅ Etapa Anterior: Resultados]] | [[Municipalidad En Tus Manos|🏠 Volver al Índice del Proyecto]]

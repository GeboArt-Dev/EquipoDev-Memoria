---
tags: [municipalidad-en-tus-manos, metm, lmd, adr]
tipo: adr
proyecto: "Municipalidad En Tus Manos"
numero: "009"
estado: aprobado
aprobado_por: "Dueño / CEO (Nivel 1 Autónomo en Beta / --no-pause)"
fecha: 2026-11-18
referencia: "[[Municipalidad En Tus Manos]]"
spec_origen: "[[Estructura/Narrativa-y-UX]]"
---

# ADR 009: Homologación Visual de Modales de USO DE RECURSOS (`.metm-tm-*`) y Ficha Oficial Imprimible de Infraestructura Peatonal

- **Estado**: Aprobado
- **Fecha**: 2026-11-18
- **Proyecto**: [[Municipalidad En Tus Manos]]
- **Dominio**: Frontend Architecture, WordPress PHP Templates, Print CSS Engine & Data Integrity

---

## 1. Contexto y Diagnóstico Epistémico

- **`[Seguro]` Asimetría Visual y Funcional en USO DE RECURSOS**: El bloque `parts/shared/block_infraestructura_peatonal.php` cuenta con un diseño moderno en pantalla, pero los otros 8 bloques compartidos en `parts/shared/` (`block_aceras_contenes.php`, `block_obras_infraestructura.php`, `block_programa_asfalto.php`, `block_ppm.php`, `block_inversion_servicios.php`, `block_capacitacion.php`, `block_asistencias_asesorias.php`, `block_reconocimientos_incentivos.php`) presentan maquetación legacy con márgenes negativos (`-175px` y `-125px`), popovers absolutos que colapsan en pantallas móviles, carruseles OwlCarousel de 1 ítem sin totalizadores y evidencias ocultas por `hide('fast')`.
- **`[Seguro]` Pérdida del 75% de Datos al Imprimir en Infraestructura Peatonal**: En `parts/shared/block_infraestructura_peatonal.php`, los paneles colapsables `.ip-pc` son controlados por JS (`noUiSlider`) con `height: 0px; opacity: 0; overflow: hidden`. Al ejecutar `ip_print_content(uid)` o `Ctrl+P`, solo se imprime el panel activo en ese instante y se omiten las demás etapas del proyecto, además de carecer de un membrete oficial que identifique al Ayuntamiento o Distrito Municipal.
- **`[Seguro]` Restricción Inviolable CA-02**: La interfaz en pantalla (desktop y mobile) de *Infraestructura Peatonal* **NO debe ser alterada bajo ninguna circunstancia**; solo se interviene su motor de impresión (`@media print` + `ip_print_content(uid)`) y el typo de sintaxis CSS en `:root` (`#L127`).
- **`[Probable]` Reducción de Fricción en Auditoría Ciudadana**: La homologación bajo el sistema `.metm-tm-*` y la remediación de los 6 bugs de integridad eliminarán el 100% de los errores de visualización en móviles (`360px` a `1440px`) y permitirán exportar a PDF/papel la ficha completa de *Infraestructura Peatonal* en un solo clic.

---

## 2. Decisión Arquitectónica

Se decide implementar un sistema de diseño modular con namespace `.metm-tm-*` en `assets/css/victor.css` organizado en **4 Arquetipos de Transparencia Municipal**, refactorizar las 8 plantillas PHP de **USO DE RECURSOS** corrigiendo los 6 defectos de integridad de datos/marcado, actualizar el ciclo de vida de gráficos radiales ApexCharts en `assets/js/metm-footer-charts.js` mediante `shown.bs.modal`, y rediseñar de forma determinista el motor de impresión de `parts/shared/block_infraestructura_peatonal.php` respetando estrictamente la restricción CA-02.

```mermaid
flowchart LR
    subgraph SharedTemplates ["Plantillas PHP (parts/shared/)"]
        T1["Arquetipo 1: Obra y Finanzas\naceras, obras_mmf, asfalto, ppm"]
        T2["Arquetipo 2: Equipamiento\ninversion_servicios"]
        T3["Arquetipo 3: Capacidad Técnica\ncapacitacion, asistencias"]
        T4["Arquetipo 4: Mérito Municipal\nreconocimientos_incentivos"]
        TP["Ficha Imprimible (CA-02)\ninfraestructura_peatonal"]
    end

    subgraph DesignSystem ["Estilos (assets/css/victor.css)"]
        CSS[".metm-tm-* Design System\nBento KPIs + CSS Grid + Details"]
        PRT["@media print + .ip-print-header\nExpansión forzada .ip-pc"]
    end

    subgraph ClientRuntime ["JS (assets/js/metm-footer-charts.js)"]
        CH["Listener shown.bs.modal\nApexCharts Radial Render"]
        PR["ip_print_content(uid)\nWait Images + Full Print"]
    end

    T1 & T2 & T3 & T4 --> CSS
    T1 --> CH
    TP --> PRT & PR
```

---

## 3. Decisión de Stack Visual y UI (Primitivas Baseline `[HV-FE-001]`)

- **`[Seguro]` Grounding en Memoria (`[HV-FE-001]`)**: Se priorizan especificaciones nativas **Baseline (Widely Available)** sobre plugins jQuery o carruseles innecesarios:
  1. **Librería UI Base**: Bootstrap 5 (ya integrado en el tema `municipalidad`) combinado con el sistema propietario ligero `.metm-tm-*` basado en **CSS Grid Layout** (`repeat(auto-fill, minmax(280px, 1fr))`) y **CSS Custom Properties**.
  2. **Componentes Colapsables en Flujo**: Uso de elementos nativos `<details class="metm-tm-details">` y `<summary>` para *«Concepto de los Fondos»* y *«Tabla de Transferencias»*, eliminando popovers JS absolutos.
  3. **Suite de Iconografía**: Font Awesome 6 Free (`fa-solid`, `fa-regular`) ya cargada en el tema.
  4. **Suite de Visualización de Datos**: **ApexCharts** (gráficos `radialBar` existentes en el tema), sincronizados al evento `shown.bs.modal` de Bootstrap 5.
  5. **Lightbox de Evidencias**: **Fancybox** (`data-fancybox`) con aislamiento de grupos por entidad y fila.
  6. **Autorización de Dependencias**: Cero paquetes externos adicionales requeridos (`$0.00` y `0 KB` de peso extra en bundle de terceros).

---

## 4. Alternativas Descartadas

### 4.1. Mantener OwlCarousel de 1 Ítem con Paginación Mejorada
- **Motivo de Descarte**: `[Grounding Memoria]: Se descarta mantener carruseles JS para datos tabulares/patrimoniales debido al aprendizaje histórico HV-FE-001 registrado el 2026-11-18 (reducción de bloqueo del Main Thread y eliminación de componentes JS sobredimensionados en favor de CSS Grid nativo Baseline).` Además, un carrusel de 1 ítem impide comparar adquisiciones de distintos años de un vistazo.

### 4.2. Generar el PDF de Infraestructura Peatonal en Servidor con DOMPDF / TCPDF
- **Motivo de Descarte**: Introduce carga innecesaria de CPU/memoria en el servidor `srvadm01.lmd.gob.do`, requiere mantener una plantilla duplicada en el backend y añade dependencias Composer externas, mientras que un motor nativo `@media print` + `ip_print_content(uid)` en el navegador produce impresión directa y exportación a PDF con fidelidad tipográfica exacta y latencia cero en servidor.

---

## 5. Contratos Técnicos y Esquemas de Datos

### 5.1. Contrato de Contexto de Plantilla PHP (`get_template_part`)

#### Request Schema (Argumentos de Invocación de Bloque):
```json
{
  "$schema": "http://json-schema.org/draft-07/schema#",
  "title": "BlockTemplateArgs",
  "type": "object",
  "required": ["post_id"],
  "properties": {
    "post_id": {
      "type": "integer",
      "minimum": 1
    }
  }
}
```

#### Response Schema (Payload JS `window.metmFooterChartsData`):
```json
{
  "$schema": "http://json-schema.org/draft-07/schema#",
  "title": "MetmFooterChartsPayload",
  "type": "object",
  "required": ["colorForCharts"],
  "properties": {
    "colorForCharts": { "type": "string" },
    "acerasPorcentaje": { "type": "number", "minimum": 0, "maximum": 100 },
    "asfaltoPorcentaje": { "type": "number", "minimum": 0, "maximum": 100 },
    "ppmPorcentaje": { "type": "number", "minimum": 0, "maximum": 100 },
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

#### Error / Empty Data Schema:
```json
{
  "status": "error",
  "error": {
    "code": "EMPTY_ACF_COLLECTION",
    "message": "La colección ACF solicitada no contiene filas registradas para el post_id actual.",
    "fallback_component": ".metm-tm-empty"
  }
}
```

---

## 6. Seguridad y Gobernanza

1. **`[Seguro]` Prevención de XSS en Plantillas PHP**: Escapado estricto de salidas con `esc_html()`, `esc_attr()`, `esc_url()` y `number_format()` en todos los campos ACF iterados.
2. **`[Seguro]` Sanitización en Clonación DOM de Impresión**: `ip_print_content(uid)` opera exclusivamente sobre el nodo existente validado por `document.getElementById(uid)` dentro del mismo origen, sin evaluar strings externos arbitrarios.
3. **`[Seguro]` Gobernanza**: Iteración aprobada para ejecución continua (`--no-pause`) sin gasto adicional de infraestructura (`$0.00`).

---

## 7. Plan de Implementación Técnica

### Tareas Asignadas a `frontend-dev` / `backend-dev`:
- [ ] **Tarea 1**: Implementar el sistema de estilos `.metm-tm-*` en `assets/css/victor.css` (cabeceras, Bento KPIs, grillas responsivas, paneles `<details>`, tarjetas de obra, barras de progreso y galerías).
- [ ] **Tarea 2**: Perfeccionar exclusivamente el motor de impresión y `@media print` en `parts/shared/block_infraestructura_peatonal.php` (corregir `;` en `--ip-orange`, agregar `.ip-print-header` oculto en pantalla, expandir las 4 etapas `.ip-pc` en impresión y actualizar `ip_print_content(uid)` con espera de imágenes), respetando CA-02 al 100%.
- [ ] **Tarea 3**: Refactorizar las plantillas del **Arquetipo 1** (`parts/shared/block_aceras_contenes.php`, `parts/shared/block_obras_infraestructura.php`, `parts/shared/block_programa_asfalto.php`, `parts/shared/block_ppm.php`) aplicando `.metm-tm-*` y corrigiendo los bugs de `</>`, condición muerta de transferencias en asfalto y `$image['caption']`.
- [ ] **Tarea 4**: Refactorizar las plantillas de los **Arquetipos 2, 3 y 4** (`parts/shared/block_inversion_servicios.php`, `parts/shared/block_capacitacion.php`, `parts/shared/block_asistencias_asesorias.php`, `parts/shared/block_reconocimientos_incentivos.php`) reemplazando carruseles de 1 ítem por grillas con KPIs totalizadores, aislando `data-fancybox` por fila y calculando dinámicamente `count($cursos_impartidos)`.
- [ ] **Tarea 5**: Actualizar `assets/js/metm-footer-charts.js` eliminando los `.hide('fast')` forzados sobre contenedores de evidencias y añadiendo soporte de renderizado/redimensionamiento de ApexCharts en `shown.bs.modal`.

### Tareas Asignadas a `qa-engineer`:
- [ ] **Tarea 6**: Crear y ejecutar tests unitarios/integración para verificar la presencia de `.metm-tm-*`, la corrección de los 6 bugs de integridad y la preservación intacta de la vista en pantalla de `block_infraestructura_peatonal.php` (CA-02).
- [ ] **Tarea 7**: Ejecutar `npm test` verificando que el 100% de las suites del repositorio pasen sin regresiones.

---

## 8. Riesgos y Consecuencias

| Riesgo Técnico Identificado | Impacto | Mitigación Arquitectónica |
| :--- | :---: | :--- |
| Gráficos radiales ApexCharts con ancho 0 al abrir modales ocultos | Medio | Listener delegado en `shown.bs.modal` que invoca el renderizado/resize cuando el modal ya tiene dimensiones visibles en el viewport. |
| Imágenes de evidencia aún no descargadas al disparar `window.print()` | Medio | Espera asíncrona sobre la colección `printWindow.document.images` con timeout de seguridad de `1200ms` antes de invocar `printWindow.print()`. |
| Regresión involuntaria en la vista en pantalla de *Infraestructura Peatonal* | Alto | Aislamiento estricto: `.ip-print-header` tiene `display: none` fuera de `@media print` y cero selectores de pantalla de `block_infraestructura_peatonal.php` son modificados (CA-02). |

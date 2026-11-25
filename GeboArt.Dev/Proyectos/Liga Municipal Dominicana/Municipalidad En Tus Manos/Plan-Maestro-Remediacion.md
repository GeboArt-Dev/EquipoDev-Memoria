# 🚀 PLAN MAESTRO DE REMEDIACIÓN TÉCNICA Y NORMATIVA
## Proyecto: Municipalidad En Tus Manos (METM) — Liga Municipal Dominicana
**Fecha de Emisión:** 23 de Noviembre de 2026  
**Autoría Colegiada:** Operations Director (AI COO), Product Owner, Software Architect  
**Estado:** PROPUESTA CONSOLIDADA LISTA PARA APROBACIÓN DE LA CEO / DUEÑO  
**Rama de Trabajo Planificada:** `refactor/metm-audit-remediation`  

---

## 🎯 OBJETIVO DEL PLAN
Resolver de forma definitiva las 7 vulnerabilidades técnicas, normativas y de usabilidad detectadas en la plataforma **Municipalidad En Tus Manos (METM)**, garantizando:
1. **Fidelidad Institucional:** Eliminación total de datos ficticios en portada y cálculo en tiempo real.
2. **Cumplimiento Legal:** Adecuación plena a la Ley Orgánica núm. 345-22 de Regiones Únicas de Planificación.
3. **Resiliencia Operativa:** Sincronización dinámica de ejercicios fiscales (eliminando anclaje estático a 2023).
4. **Accesibilidad Universal:** Interacción fluida en dispositivos móviles/táctiles y soporte para teclado WAI-ARIA.
5. **Fiscalización Compartible:** Deep Linking con `window.history.pushState` para trazabilidad ciudadana.
6. **Optimización y Limpieza:** Deprecación de módulos redundantes y erradicación de scripts CDN externos.
7. **Trazabilidad Geoespacial:** Preparación de campos de coordenadas puntuales para obras públicas físicas.

---

## 🗺️ ESTRUCTURA Y FASES DEL PLAN DE REMEDIACIÓN

```mermaid
flowchart LR
    subgraph FASE_1["FASE 1: P0 Errores Críticos (Must Have)"]
        direction TB
        F1_1["METM-001: Erradicar Dummy Data en Home"]
        F1_2["METM-002: Adecuación Territorial Ley 345-22"]
        F1_3["METM-003: Dinamización Fiscal PPM y Home"]
    end

    subgraph FASE_2["FASE 2: P1 UX Móvil y Consolidación (Should Have)"]
        direction TB
        F2_1["METM-004: Navegación Táctil Resiliente SVG"]
        F2_2["METM-005: Deep Linking con History API"]
        F2_3["METM-006: Deprecación Aceras y Confetti Local"]
    end

    subgraph FASE_3["FASE 3: P2 Trazabilidad Geoespacial (Could Have)"]
        direction TB
        F3_1["METM-007: Campos Geoespaciales en Obras"]
    end

    FASE_1 --> FASE_2 --> FASE_3
```

---

## 📋 DETALLE DE FASES Y ESPECIFICACIÓN TÉCNICA

### FASE 1: P0 Errores Críticos y Datos Normativos (Must Have)

#### 1. METM-001: Erradicación de Dummy Data y Enlace a Métricas Reales en Home
* **Problema:** En `page-el-home.php:707-773`, el DOM estático expone 500M de habitantes, RD$ 4 mil millones de presupuesto y texto de Jarabacoa para El Valle.
* **Solución Arquitectónica:**
  - Implementar el helper canónico `metm_get_region_summary(?int $region_id = null)` en `inc/api/services/class-territorio-service.php` con almacenamiento en caché vía Transients API de WordPress (TTL 12 horas).
  - Si no hay región seleccionada, `#card_detailed_info` renderizará los **Totales Nacionales Consolidados** (~10.7M habitantes según Censo X ONE 2022 y presupuesto consolidado activo).
  - Invalidación automática del transient en hooks `save_post` de CPTs `ayuntamiento` y `junta-municipal`.
* **Criterios de Aceptación:**
  - `page-el-home.php` no contiene literales numéricos hardcodeados (`500454376`, `4000000000`, `2000000000`).
  - El HTML inicial renderiza totales reales o skeletons accesibles.

#### 2. METM-002: Adecuación Normativa Territorial según Ley 345-22
* **Problema:** En `page-regiones-landing.php:57-153`, Azua aparece adscrita a El Valle, en contradicción con la Ley Orgánica núm. 345-22.
* **Solución Arquitectónica:**
  - Reconfigurar la matriz territorial canónica:
    - **Región Valdesia (RUP 05):** San Cristóbal, Peravia y San José de Ocoa.
    - **Región El Valle (RUP 06):** San Juan, Elías Piña y Azua.
  - Corregir el error tipográfico en `page-regiones-landing.php:148` (`'key' => 'mapRegionCibaoSur'` asignado a Valdesia).
  - Actualizar polígonos vectoriales en `page-el-home.php` vinculando cada path a su atributo canónico `data-rup="RUP-XX"`.
* **Criterios de Aceptación:**
  - El selector y mapa agrupan las provincias con estricto apego a las 10 Regiones Únicas de Planificación.
  - La descripción textual y conteo demográfico reflejan la asignación oficial.

#### 3. METM-003: Dinamización Temporal y Manejo de Ejercicios Fiscales
* **Problema:** La etiqueta `"Presupuesto 2023"` está fija en `page-el-home.php:725` y `parts/shared/block_ppm.php:4-7` forza ciegamente `$presupuestoParticipativoMunicipal[0]`.
* **Solución Arquitectónica:**
  - Implementar el helper `metm_get_latest_fiscal_year(int $post_id, string $field_name, string $year_key)` con ordenamiento cronológico descendente (`usort()`).
  - Dinamizar el modal de PPM para incluir un selector de año fiscal (ej. 2022..2026) que permita consultar series temporales históricas.
  - En la portada, sustituir la etiqueta estática por `"Presupuesto " . date('Y')` o el año del último ejercicio cargado en la base de datos.
* **Criterios de Aceptación:**
  - La plataforma no muestra etiquetas rígidas de 2023.
  - Fichas municipales con presupuestos multianuales presentan por defecto el ejercicio más reciente.

---

### FASE 2: P1 UX Móvil y Consolidación de Interfaz (Should Have)

#### 4. METM-004: Navegación Táctil Resiliente en Mapa SVG Territorial
* **Problema:** `assets/js/metm-footer-home.js` depende de `$.hover()`. En móviles, el click redirige forzosamente a `/mapa/?region_id=X` sin permitir ver los datos en la pantalla actual.
* **Solución Arquitectónica:**
  - Desacoplar jQuery y migrar a Pointer Events API nativa con discriminación de `window.matchMedia('(pointer: coarse)').matches`.
  - Flujo en escritorio: `pointerenter` previsualiza en `#card_detailed_info`; `click` navega.
  - Flujo en táctil/móvil: Primer tap selecciona la región, aplica foco visual (`stroke-width: 3px`) e hidrata la tarjeta inferior; segundo tap o botón explícito ("Explorar Región") realiza la navegación.
  - Accesibilidad WAI-ARIA: Cada path recibe `role="button"`, `tabindex="0"`, `aria-label="Región [Nombre]"` y eventos de teclado (`Enter` / `Space`).
* **Criterios de Aceptación:**
  - Usuarios en pantallas táctiles exploran métricas regionales sin redirecciones imprevistas.
  - El mapa es completamente operable con teclado para personas con discapacidad visual o motriz.

#### 5. METM-005: Enlaces Profundos y Sincronización de Estado (Deep Linking)
* **Problema:** Cambiar de pestaña (`#gestion`, `#recursos`) o abrir modales no actualiza la URL en el navegador.
* **Solución Arquitectónica:**
  - Desarrollar `assets/js/metm-router.js` escuchando eventos de Bootstrap (`shown.bs.tab`, `shown.bs.modal`, `hidden.bs.modal`).
  - Sincronizar parámetros vía `window.history.pushState` y `replaceState`:
    - `/ayuntamientos/[slug]/?tab=recursos`
    - `?tab=recursos&modal=ppm&year=2025`
  - Hidratación bidireccional en carga de página y captura del evento `popstate` para que el botón "Atrás" cierre el modal antes de salir.
* **Criterios de Aceptación:**
  - Cualquier ciudadano o periodista puede compartir la URL directa de una pestaña o modal de rendición de cuentas.
  - El botón "Atrás" del navegador opera de forma intuitiva sin recargas completas de página.

#### 6. METM-006: Consolidación de Bloques de Infraestructura y Depuración de Ruido
* **Problema:** En `parts/single-ayuntamiento.php:1705` se renderizan simultáneamente `block_infraestructura_peatonal.php` y `block_aceras_contenes.php`. Además, se carga confeti desde un CDN externo en perfiles de alcaldes.
* **Solución Arquitectónica:**
  - **Deprecación limpia:** Retirar la inclusión de `block_aceras_contenes.php` en los templates de detalle y convertirlo en un archivo shim con `_deprecated_file()`.
  - **Optimización de consultas:** Eliminar la query costosa `posts_per_page => -1` sobre cumpleaños en las primeras 35 líneas de `page-el-home.php`.
  - **Seguridad CSP y Assets Locales:** Alojar `canvas-confetti.min.js` en `assets/libs/js/`, eliminando la dependencia de `cdn.skypack.dev` y encolándolo solo cuando la autoridad cumple años hoy.
* **Criterios de Aceptación:**
  - La ficha municipal no duplica bloques de inversión en aceras y contenes.
  - Cero peticiones salientes a dominios externos no autorizados por la política de seguridad (CSP).

---

### FASE 3: P2 Trazabilidad Geoespacial y Datos Abiertos (Could Have)

#### 7. METM-007: Georreferenciación Precisa de Obras Físicas Individuales
* **Problema:** Obras de mataderos, mercados y aceras carecen de coordenadas espaciales puntuales.
* **Solución Arquitectónica:**
  - Extender los repeaters ACF de obras con los subcampos `latitud` y `longitud` (formato decimal WGS84, 6 decimales) y validación de rango perimetral dominicano (Lat: 17.5 a 19.9, Lng: -72.0 a -68.3).
  - Exponer estas coordenadas en el endpoint REST `/wp-json/metm/v1/markers/` para habilitar una capa de "Obras Públicas" en el visor cartográfico.
* **Criterios de Aceptación:**
  - Cada intervención física puede ser localizada exactamente en Google Maps o visualizadores GIS.

---

## 🛡️ GOBERNANZA, RIESGOS Y PLAN DE ROLLBACK

### Gobernanza TÊTE 360
- **Fase de Planificación:** Nivel 1 (Autónomo — $0 USD).
- **Fase de Despliegue a Producción:** Nivel 3 (Compuerta Bloqueante Estricta — Requiere visto bueno de la CEO / Dueño del proyecto).

### Estrategia de Pruebas y QA
1. **Pruebas Unitarias y de Integración (PHPUnit):** Cobertura al 100% en los nuevos helpers `metm_get_region_summary` y `metm_get_latest_fiscal_year`.
2. **Pruebas End-to-End (Playwright/Puppeteer):** Validación del flujo táctil en emulación móvil y verificación de navegación en el mapa.
3. **Auditoría de Seguridad y CSP:** Inspección de cabeceras de red para asegurar 0 peticiones salientes a Skypack CDN.

### Estrategia de Rollback
- Todas las tareas se desarrollarán en la rama aislada `refactor/metm-audit-remediation`.
- Commits atómicos y semánticos por cada frente técnico.
- Compatibilidad hacia atrás: Los nuevos campos ACF son no destructivos y los shims de código garantizan que plugins legados no disparen errores fatales (`Fatal Error`).
- Rollback inmediato mediante `git checkout main` o reversión del commit identificado.

---
*Documento registrado en la Memoria Colectiva de Obsidian:*  
`D:/EquipoDev-Memoria/GeboArt.Dev/Proyectos/Liga Municipal Dominicana/Municipalidad En Tus Manos/Plan-Maestro-Remediacion.md`

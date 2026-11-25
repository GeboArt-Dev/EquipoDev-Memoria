# 🏛️ INFORME CONSOLIDADO DE AUDITORÍA TÉCNICA Y NORMATIVA
## Proyecto: Municipalidad En Tus Manos (METM) — Liga Municipal Dominicana
**Fecha de Ejecución:** 23 de Noviembre de 2026  
**Orquestador:** Operations Director (AI COO) & Tech Lead  
**Especialistas Auditores:** Backend Developer, Software Architect, Data Analyst  
**Estado General:** AUDITORÍA CONCLUIDA — HALLAZGOS VERIFICADOS CON EVIDENCIA EN CÓDIGO  

---

## 📊 MATRIZ GENERAL DE VERIFICACIÓN Y DICTÁMENES

| # | Señalamiento Auditado | Dictamen Técnico | Severidad | Estado en Código Fuente |
|---|---|---|---|---|
| **1.1** | Hardcoded Dummy Data en DOM inicial (El Valle: 500M hab, 4MM prep) | **CONFIRMADO** | 🔴 ALTA | `page-el-home.php:707-773` |
| **1.2** | Desactualización normativa división regional (Ley 345-22 / Azua) | **CONFIRMADO** | 🔴 ALTA | `page-regiones-landing.php:57-153` |
| **1.3** | Desfase temporal en indicadores financieros (Presupuesto 2023 fijo) | **CONFIRMADO** | 🟡 MEDIA-ALTA | `page-el-home.php:725`, `block_ppm.php:4-7` |
| **2.1** | Dependencia de eventos Mouse Over (Falla táctil / móvil) | **CONFIRMADO** | 🔴 ALTA | `assets/js/metm-footer-home.js:268-335` |
| **2.2** | Falta de enrutamiento profundo (Deep Linking / History API) | **PARCIALMENTE CONFIRMADO** | 🟡 MEDIA | `single-ayuntamiento.php:8-10`, `page-mapa.php` |
| **2.3** | Duplicidad de bloques de inversión y ruido visual (Cumpleaños) | **CONFIRMADO** | 🟡 MEDIA-ALTA | `single-ayuntamiento.php:1704`, `footer.php:174` |
| **3.1** | Ausencia de exportación de datos (CSV / XLSX / JSON) | **DESMENTIDO** (Sí existe) | 🟢 BAJA | `assets/js/app.js:467-535`, `inc/api/` |
| **3.2** | Falta de geolocalización de obras (latitud / longitud puntual) | **CONFIRMADO** (Ausente) | 🟡 MEDIA | `block_obras_infraestructura.php`, `block_aceras_contenes.php` |
| **3.3** | Ausencia de evidencia fotográfica de avance en obras | **DESMENTIDO** (Sí existe) | 🟢 BAJA | Galerías Fancybox en repeaters ACF |

---

## 🔍 DETALLE TÉCNICO Y EVIDENCIA FORENSE POR COMPONENTE

### 1. Errores Críticos (Datos y Renderizado)

#### 1.1. Hardcoded Dummy Data en el DOM Inicial
- **Veredicto:** **REAL Y CONFIRMADO.**
- **Evidencia en Código:**
  En `page-el-home.php` (L707–773), el bloque `#card_detailed_info` contiene valores literales estáticos impresos directamente desde PHP antes de cualquier interacción JS:
  - Población: `<?= number_format(500454376); ?>` (**500,454,376 habitantes**, una cifra absurda para una región de República Dominicana cuya población nacional ronda los 10.8 millones).
  - Presupuesto: `<?= number_format(4000000000, 2); ?>` (**RD$ 4,000,000,000.00**).
  - Inversiones fijas: `<?= number_format(2000000000); ?>` (**RD$ 2,000,000,000.00** en aceras e infraestructura MMF).
  - Descripción: Contiene un texto sobre el Pico Duarte y Jarabacoa (provincia La Vega, Región Cibao Sur), completamente ajeno a la Región El Valle.
- **Impacto:** Los bots de búsqueda (SEO) y lectores de pantalla indexan y leen 500 millones de habitantes y presupuestos ficticios antes de que se ejecute el JavaScript del mapa.

#### 1.2. Desactualización Normativa en la División Regional (Ley 345-22)
- **Veredicto:** **REAL Y CONFIRMADO.**
- **Evidencia en Código:**
  - En `page-regiones-landing.php` (L57–73):
    `'description' => 'Integrada por las provincias San Juan, Azua y Elías Piña'`
  - En `page-regiones-landing.php` (L147–153):
    `'description' => 'Integrada por las provincias San Cristóbal, Peravia y San José de Ocoa'`
  - En el mapa SVG (`page-el-home.php:538`), el polígono `#mapRegionElValle` engloba a Azua.
  - La Ley Orgánica núm. 345-22 de Regiones Únicas de Planificación (promulgada en agosto de 2022) reagrupó formalmente a **Azua dentro de la Región Valdesia (Región X)**, dejando a **El Valle (Región IX) conformada únicamente por San Juan y Elías Piña**.
  - No existe ninguna referencia a la Ley 345-22 en todo el repositorio (`git grep = 0`).
- **Impacto:** Distorsión estadística de más de 240,000 habitantes entre regiones y vulneración del marco legal vigente de planificación territorial.

#### 1.3. Desfase Temporal en Indicadores Financieros (Presupuesto 2023)
- **Veredicto:** **REAL Y CONFIRMADO.**
- **Evidencia en Código:**
  - En `page-el-home.php` (L725): La etiqueta `<span>Presupuesto 2023</span>` está quemada en el HTML como texto plano.
  - En `page-regiones-landing.php` (L63, 81, etc.): Los datos se estructuran con la clave estática `'budget2022' => 'RD$' . number_format('1823711773.08', 2)`.
  - En `assets/js/metm-footer-home.js` (L468, 476): El script consume `$data.budget2022` y lo asocia a la etiqueta de "Presupuesto 2023".
  - En `parts/shared/block_ppm.php` (L4–7): Se extrae fijamente el primer elemento del array: `$ppm = $presupuestoParticipativoMunicipal[0];`, forzando el año 2023.

---

### 2. Usabilidad y Experiencia de Usuario (UX/UI)

#### 2.1. Dependencia de Eventos Mouse Over en el Mapa
- **Veredicto:** **REAL Y CONFIRMADO.**
- **Evidencia en Código:**
  - En `assets/js/metm-footer-home.js` (L298–324): La carga de datos detallados regionales (`enable_card_detailed`) depende exclusivamente del evento `hover` de jQuery sobre los paths del SVG.
  - En dispositivos móviles (`$deviceType == 'phone'`, L272–285): El hover no existe y el click ejecuta directamente una redirección de página:
    `window.location.href = ((homeConfig.urlMap || '/mapa/') + '?region_id=' + $regionID);`
  - Las funciones para mostrar la tarjeta en móvil (`generate_detailed_content_by_id_for_phones` y apertura de overlay) están **comentadas en el código fuente** (L278, 280). En tablets no se registran eventos táctiles (`touchstart`/`pointerdown`).

#### 2.2. Falta de Enrutamiento Profundo (Deep Linking)
- **Veredicto:** **PARCIALMENTE REAL.**
- **Evidencia en Código:**
  - Soporte inicial parcial: El backend sí reconoce parámetros GET (`$_GET['region_id']` y `$_GET['tab_active']` en `single-ayuntamiento.php:8-10`).
  - Deficiencia cliente: **No existe sincronización con `window.history.pushState` ni `replaceState`**. Al cambiar de pestaña, filtrar o interactuar con modales, la URL en la barra de direcciones permanece inmóvil.
  - Al compartir el enlace o pulsar "Atrás" en el navegador, se pierde el contexto y se reinicia la vista por defecto.

#### 2.3. Duplicidad y Ruido Visual
- **Veredicto:** **REAL Y CONFIRMADO.**
- **Evidencia en Código:**
  - **Duplicidad de Inversión Peatonal:** En `parts/single-ayuntamiento.php` (L1704–1715) y `parts/single-junta-municipal.php` (L2038–2049), el contenedor `#uso_recursos_icons_container` incluye dos módulos para la misma función:
    1. `parts/shared/block_infraestructura_peatonal.php` (con badge "Nuevo").
    2. `parts/shared/block_aceras_contenes.php` (bloque heredado previo).
  - **Widget de Cumpleaños:** En `footer.php` (L174), se ejecuta incondicionalmente `parts/shared/birthday-authorities-panel.php`. En `parts/single-ayuntamiento.php` (L893–1001), se inyecta la librería externa `canvas-confetti` desde CDN Skypack para disparar confeti sobre los datos de gestión municipal, generando ruido visual innecesario en un portal de rendición de cuentas.

---

### 3. Oportunidades de Mejora en Transparencia (Datos Abiertos)

#### 3.1. Ausencia de Exportación de Datos
- **Veredicto:** **FALSO / DESMENTIDO (Sí existe implementación en el tema).**
- **Evidencia en Código:**
  - `assets/js/app.js` (L467–535): Implementa la función global `window.metm_export_csv` que genera archivos CSV con codificación UTF-8 y prefijo BOM (`\uFEFF`) para compatibilidad directa con Microsoft Excel.
  - Botones de exportación activos en modales:
    - `parts/shared/block_aceras_contenes.php:196`
    - `parts/shared/block_obras_infraestructura.php:151`
    - `parts/shared/block_programa_asfalto.php:56, 160`
    - `parts/shared/block_ppm.php:162`
  - Exportación de resultados en el mapa: `assets/js/maps-result-search-filters.js`.
  - Auditoría de descargas: `inc/export-consent-log.php` registra cada exportación en base de datos con hash IP (`sha256`).
  - Endpoints REST JSON: `/wp-json/metm/v1/entidades` y `/wp-json/metm/v1/provincias`.
  - *Matiz Técnico:* Aunque la exportación existe funcionalmente, no cumple formalmente con el estándar NORTIC A3 de la OGTIC/DIGEIG (falta catálogo OGD estructurado con metadatos Dublin Core y descarga masiva).

#### 3.2. Geolocalización Puntual de Obras
- **Veredicto:** **REAL Y CONFIRMADO (Ausente).**
- **Evidencia en Código:**
  - En `parts/shared/block_obras_infraestructura.php` y `block_aceras_contenes.php`, las obras poseen presupuesto, montos asignados y avance porcentual, pero **ningún campo para latitud, longitud ni coordenadas geográficas puntuales**.
  - La única geolocalización registrada corresponde al edificio de la sede del Ayuntamiento (`localizacion`).

#### 3.3. Falta de Evidencia Fotográfica de Avance
- **Veredicto:** **FALSO / DESMENTIDO (Sí existen fotos de avance).**
- **Evidencia en Código:**
  - `block_aceras_contenes.php` (L130–146, 168–175): Repeater `fotografica_aceras` y `construccion_aceras_cierre_del_proyecto_fotos` con lightbox Fancybox.
  - `block_obras_infraestructura.php` (L114–116): Galerías `evidencias_desarrollo['fotos']` y `evidencias_cierre['fotos']`.

---

## 🛠️ PLAN DE ACCIÓN Y REMEDIACIÓN TÉCNICA RECOMENDADO

1. **Saneamiento Inmediato de `page-el-home.php`:**
   - Reemplazar los valores quemados (`500454376`, `4000000000`, `2000000000`) por estados neutros (`—`) o precargar mediante llamada PHP a `metm_get_region_summary()`.
   - Corregir el texto descriptivo de El Valle eliminando la referencia a Jarabacoa/Pico Duarte.
2. **Actualización de Regionalización a Ley 345-22:**
   - Modificar `page-regiones-landing.php` para transferir Azua a la Región Valdesia y actualizar los textos descriptivos.
   - Reconfigurar el polígono SVG `#mapRegionElValle` y `#mapRegionValdesia`.
3. **Dinamización Presupuestaria y Selector Multianual:**
   - Reemplazar la etiqueta fija `"Presupuesto 2023"` por la variable del ejercicio fiscal más reciente disponible (`date('Y')`).
   - Habilitar selector multianual en `block_ppm.php` en sustitución del forzado `[0]`.
4. **Accesibilidad Móvil en Mapa Vectorial:**
   - Implementar soporte para eventos `click` / `pointerdown` en tablets y móviles, permitiendo visualizar la tarjeta detallada antes de decidir la navegación.
   - Habilitar selector `<select>` accesible como alternativa accesible al SVG.
5. **Depuración de Componentes Duplicados y Ruido Visual:**
   - Desactivar o retirar el componente legado `block_aceras_contenes.php` en favor de `block_infraestructura_peatonal.php`.
   - Desactivar el panel global de cumpleaños y la carga externa de confeti en entornos de producción institucional.
6. **Georreferenciación de Infraestructura Municipal:**
   - Añadir subcampos ACF `latitud` y `longitud` (WGS84) en los repeaters de obras para habilitar visualización satelital ciudadana.

# 📝 INFORME DE CALIBRACIÓN: UI/UX, AÑO FISCAL, LEY 345-22 Y GEOLOCALIZACIÓN
## Proyecto: Municipalidad En Tus Manos (METM) — Liga Municipal Dominicana
**Fecha:** 24 de Noviembre de 2026  
**Equipo Técnico:** AI COO, Frontend Developer, Backend Developer  

---

## 1. RESOLUCIÓN DE PUNTOS DE INTERFAZ Y MAQUETACIÓN

### A. Reubicación del SVG Flotante (`animation_floating`)
- Desacoplado del encabezado principal en `page-el-home.php`. Ya no compite con el título.
- Se posicionó centrado bajo el texto descriptivo en desktop (`.hero_scroll_indicator`, 28px) con animación sutil hacia abajo (`d-none d-lg-block`), guiando la lectura hacia el mapa.

### B. Visibilidad del Botón "Explorar Región" (`#btnExploreRegion`)
- **Desktop (>= 992px):** Oculto al 100% mediante regla CSS `@media (min-width: 992px) { #btnExploreRegion { display: none !important; } }` y validación en JS.
- **Mobile/Tablet (< 992px):** Visible como botón táctil de confirmación con ancho completo y altura táctil accesible WCAG (44px).

### C. Corrección del Layout Responsive en Mobile
- En `assets/js/metm-footer-home.js` se erradicó el recálculo inline que comprimía la tarjeta a 20px-30px en móviles.
- En `assets/css/victor.css` se garantizó `width: 100% !important; max-width: 100% !important; transform: translateX(0) !important;` para `#card_detailed_info`, `.region_name` y `.region_description`, eliminando el quiebre de texto palabra por palabra.

### D. Restauración del Bloque "Aceras y Contenes"
- Se confirmó que "Aceras y Contenes" e "Infraestructura Peatonal" son dos programas institucionales distintos de la LMD.
- `parts/shared/block_aceras_contenes.php` fue restaurado íntegramente a su versión funcional sin advertencias de deprecación.
- Ambos programas coexisten en `parts/single-ayuntamiento.php` y `parts/single-junta-municipal.php`.

---

## 2. RESPUESTAS A CONSULTAS TÉCNICAS Y DE GESTIÓN

### A. Año Fiscal Dinámico: ¿Dónde se Determina?
1. **En la Portada y Mapa:**
   - Anteriormente, el JS (`metm-footer-home.js`) inyectaba el monto pero dejaba estático el span `"Presupuesto 2023"`.
   - Se implementó la clase `.region_data_budget_year_label` y se sincronizó con el campo dinámico `budget_year` en `page-regiones-landing.php` y `METM_Territorio_Service`. Ahora, al interactuar con el mapa, tanto el monto como la etiqueta del año se actualizan en sincronía.
2. **En las Fichas de Ayuntamientos y Juntas:**
   - Se gestiona en el **Repeater ACF `presupuestos`** del CPT correspondiente.
   - Cada fila contiene `anio` (ej: 2024, 2023, 2022) y `presupuesto` (monto RD$). El sistema aplica `krsort()` y renderiza primero el año más reciente.

### B. Ley 345-22 y Municipios de El Valle
- **Diagnóstico:** En la base de datos y en `page-regiones-landing.php`, los 10 ayuntamientos y 22 juntas de Azua seguían asignados al ID 15 (El Valle histórico).
- **Ajuste aplicado:**
  - Se implementó un remapeo normativo en `page-regiones-landing.php` y en `class-territorio-service.php`: toda demarcación perteneciente a la provincia de Azua se reasigna a la **Región Valdesia (RUP 05)**.
  - **Región El Valle (RUP 06):** Queda conformada estrictamente por **San Juan y Elías Piña** (12 ayuntamientos y 25 juntas municipales).
  - **Región Valdesia (RUP 05):** Queda conformada por **San Cristóbal, Peravia, San José de Ocoa y Azua** (24 ayuntamientos y 40 juntas municipales).
  - La sumatoria nacional se preserva exacta en 158 ayuntamientos y 235 juntas.

### C. ¿Dónde Define el Usuario la Ubicación de las Obras en WordPress?
- **Dónde ingresar:** En WP-Admin ➔ Menú lateral **Ayuntamientos** o **Juntas de Distritos Municipales** ➔ Editar la entidad deseada.
- **Pestañas y Repeaters ACF:**
  1. *Obras de Infraestructura MMF* ➔ Repeater `obras_de_infraestructuras_mmf` ➔ Subcampos `latitud` y `longitud`.
  2. *Aceras y Contenes* ➔ Repeater `verifica_cambio_comunidad` ➔ Subgrupo `ubicacion_geografica` (`latitud` y `longitud`).
  3. *Presupuesto Participativo Municipal (PPM)* ➔ Repeater `presupuesto_participativo_municipal` ➔ Sub-repeater `proyectos` ➔ Subcampos `latitud` y `longitud`.
  4. *Programa de Asfaltado* ➔ Repeater `repeater_asfaltado` ➔ Subcampos `latitud` y `longitud`.
- **Formato:**
  - **Latitud:** Decimal positivo WGS84 entre `17.300000` y `20.100000` (Ej: `18.486058`).
  - **Longitud:** Decimal negativo WGS84 entre `-72.200000` y `-68.200000` (Ej: `-69.931212`).
- El sistema valida automáticamente el rango de RD mediante `metm_validate_coordinates()` y genera el botón a Google Maps.

# 📊 RESTAURACIÓN E INTEGRACIÓN DE PANELES DE DATOS EN /transparencia/
## Proyecto: Municipalidad En Tus Manos (METM) — Liga Municipal Dominicana
**Fecha:** 25 de Noviembre de 2026  
**Equipo Técnico:** Frontend Developer, QA Engineer, AI COO  

---

### 1. Diagnóstico de la Causa
En el rediseño inicial de la página `/transparencia/`, se había sustituido la visualización directa de los tableros analíticos de Power BI provenientes del Custom Post Type `panel-de-datos` por una estructura exclusivamente documental y de cuadrícula Bento. El usuario/CEO indicó correctamente que la visualización inicial de los paneles de datos es una pieza obligatoria que debe mantenerse como elemento central.

---

### 2. Solución Implementada en Local

#### A. Ubicación Central y de Primer Nivel
- Se ubicó la sección `#seccion-paneles-de-datos` como el primer gran bloque operativo inmediatamente después de la cabecera institucional y los indicadores KPI.
- Al ingresar a `/transparencia/`, el usuario se encuentra directamente con el visor analítico interactivo de Power BI.

#### B. Arquitectura del Visor de Paneles de Datos
- **Barra Lateral de Selección (`.metm-tp-paneles-sidebar`):**
  - Consulta nativa del CPT `panel-de-datos` con sus campos ACF (`titulo_paneldatos`, `externalurl_paneldatos`, `descripcion_paneldatos`, cálculo de badge *"Nuevo"*).
  - Selector accesible con lista vertical para alternar fácilmente entre los distintos tableros institucionales disponibles.
  - En móviles (< 992px), se convierte en un botón desplegable offcanvas accesible sin ocupar espacio vertical.
- **Visor Interactivo Power BI (`.metm-tp-powerbi-wrapper`):**
  - Contenedor con marco moderno (`border-radius: 14px`), sombra sutil y loader visual animado mientras el tablero de Power BI carga.
  - Cabecera con título dinámico, descripción del tablero y botón para abrir en pantalla completa en una nueva pestaña.
  - Soporte de enrutamiento profundo vía URL (`?panel-de-datos=slug`) para enlazar directamente a un tablero específico.

#### C. Coexistencia con la Información Normativa y Documental
- Debajo del visor de datos de Power BI se despliega de forma armónica la cuadrícula Bento de los 8 pilares de transparencia (Presupuesto, Compras, Nóminas, Marco Legal, etc.) y el repositorio de documentos descargables con buscador en vivo.

---

### 3. Validación y Pruebas
- Sintaxis PHP: 0 errores (`php -l page-transparencia.php`).
- Suites automatizadas: 29/29 suites en verde (100% OK) en `tests/run-tests.php`.
- Todo el código se mantiene exclusivamente en local sin operaciones remotas de Git.

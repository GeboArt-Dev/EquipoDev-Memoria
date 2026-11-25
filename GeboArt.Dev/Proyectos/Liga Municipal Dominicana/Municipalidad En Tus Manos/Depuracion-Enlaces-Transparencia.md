# 🎯 DEPURACIÓN DE ENLACES Y FOCALIZACIÓN EN /transparencia/
## Proyecto: Municipalidad En Tus Manos (METM) — Liga Municipal Dominicana
**Fecha:** 25 de Noviembre de 2026  
**Equipo Técnico:** Frontend Developer, QA Engineer, AI COO  

---

### 1. Diagnóstico y Decisión
Al no disponerse en este momento de los documentos oficiales para cargar en el repositorio documental, mantener una tabla con archivos simulados y múltiples enlaces ancla (`#repo-documental`) generaba confusión y callejones sin salida para los ciudadanos. Se instruyó limitar la página exclusivamente a los **Paneles de Datos analíticos** y a los **recursos institucionales que sí se pueden enlazar legítimamente**.

---

### 2. Cambios Implementados en Local

#### A. Retiro del Repositorio Documental sin Datos
- Se eliminó por completo la sección `#repo-documental` (tabla con documentos simulados) de `page-transparencia.php`.

#### B. Erradicación de Enlaces Ancla Muertos
- Se eliminaron todos los enlaces que apuntaban a `#repo-documental`.
- Los llamados a la acción y botones se reconfiguraron hacia recursos 100% operativos:
  1. **Paneles de Datos Analíticos (Power BI):** Botones hacia `#seccion-paneles-de-datos` para interactuar con los tableros analíticos de presupuesto y compras.
  2. **Portal Transaccional DGCP:** Enlace oficial directo (`https://comunidad.comprasdominicana.gob.do/`) para licitaciones y compras públicas.
  3. **SISMAP Municipal:** Enlace oficial directo (`https://sismap.gob.do/municipal/`) para el monitoreo de gestión pública municipal.
  4. **Portal SAIP:** Enlace oficial directo (`https://saip.gob.do/`) en las áreas de nóminas, presupuestos detallados y memorias, permitiendo a la ciudadanía ejercer su derecho de acceso a la información pública de forma formal.
  5. **API REST de Datos Abiertos de METM:** Enlaces funcionales directos hacia `/wp-json/metm/v1/entidades` y `/wp-json/metm/v1/obras`.
  6. **Portal Oficial LMD:** Enlace a `https://lmd.gob.do/`.

#### C. Llamados a la Acción en el Hero
- En la cabecera principal se establecieron dos acciones reales y claras:
  - **"Explorar Paneles de Datos"**: Desplazamiento suave directo hacia el visor de Power BI.
  - **"Solicitar Información vía SAIP"**: Acceso directo al portal de solicitudes públicas.

---

### 3. Validación y Pruebas
- Sintaxis PHP: 0 errores (`php -l page-transparencia.php`).
- Tests automatizados: 29/29 suites en verde (100% OK) en `tests/run-tests.php`.
- Todo el código se mantiene estrictamente en el entorno local.

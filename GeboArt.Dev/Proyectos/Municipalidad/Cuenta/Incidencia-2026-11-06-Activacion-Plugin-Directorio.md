---
tipo: incidencia-cuenta
cliente: "Liga Municipal Dominicana (LMD)"
cuenta: "LMD"
proyecto: "Municipalidad En Tus Manos (METM)"
fecha: "2026-11-06"
estado: "en-gestion"
severidad: "Media"
impacto_comercial: "Bloqueo temporal de pruebas de integracion en produccion por parte del equipo tecnico de LMD"
tags: [cuenta-lmd, metm, api-directorio, soporte-cliente, incidencia]
---

# Registro de Incidencia de Cuenta: LMD — Activación API Directorio Municipal

## 1. Diagnóstico del Estado de la Cuenta
[Seguro] La relación técnica con LMD se encuentra actualmente en fase de validación de entrega de endpoints para el formulario institucional, registrándose un bloqueo temporal en producción debido a que el plugin `metm-api-directorio` no ha sido activado en el entorno productivo de WordPress, provocando un error HTTP 404 (`rest_no_route`) ante las peticiones del cliente.

## 2. Detalle de la Incidencia Reportada por el Cliente
- **Cliente:** Liga Municipal Dominicana (LMD) — Equipo Técnico de Integración.
- **Canal de reporte:** Comunicación técnica de integración.
- **Fecha y Hora:** 2026-11-06.
- **Endpoints afectados:**
  - `GET /wp-json/municipalidades/v1/provincias`
  - `GET /wp-json/municipalidades/v1/entidades`
- **Respuesta obtenida por LMD:** HTTP 404 (`code: "rest_no_route"`, message: "No route was found matching the URL and request method").
- **Métrica técnica destacada:** LMD registró un tiempo de respuesta de red/servidor de **412 ms**, confirmando una latencia de infraestructura óptima previa a la resolución del enrutamiento.

## 3. Calibración Epistémica y Causa Raíz
- `[Seguro]` El código del componente `metm-api-directorio` y sus suites de prueba unitarias existen físicamente en el entorno, pero las rutas REST de WordPress devuelven `rest_no_route` porque el plugin no se encuentra en estado ACTIVO en el panel de plugins de producción (`wp-admin/plugins.php` o WP-CLI).
- `[Seguro]` El contrato acordado de lectura de provincias y entidades se mantiene idéntico y sin variaciones de esquema técnico ni de campos.
- `[Probable]` La activación del plugin en producción y la posterior ejecución de `flush_rewrite_rules` resolverán el error de enrutamiento de forma inmediata y sin requerir refactorizaciones de código.
- `[Especulando]` El equipo técnico de LMD reejecutará su suite de pruebas de integración de inmediato en cuanto se les confirme la activación, logrando una certificación de pase a producción el mismo día.

## 4. Compromisos y Acuerdos Comerciales
- **Compromiso Tête Creative Agency:**
  1. Activación formal del plugin `metm-api-directorio` en el entorno de producción de METM.
  2. Verificación interna de código HTTP 200 en los endpoints antes de devolver el pase a LMD.
  3. Notificación inmediata a LMD para que su equipo de ingeniería reejecute la suite de verificación en un lapso estimado de 15 a 30 minutos.
- **Expectativa de LMD:** Reejecutar su suite de integración automatizada sin bloqueos en el formulario de selección territorial.

## 5. Historial de Comunicaciones
- **2026-11-06 (Recepción):** LMD remite reporte de 404 en endpoints de provincias y entidades, con telemetría de 412 ms.
- **2026-11-06 (Respuesta Oficial):** Emisión de acuse de recibo formal agradeciendo la medición de 412 ms y notificando despliegue/activación en curso.

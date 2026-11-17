# Auditoría Técnica y Opciones de Integración: Control de Asistencia RD (Portal Kelor)

- **Fecha:** 2026-11-17
- **Origen:** `/origen https://controldeasistenciard.com/panel/kelor`
- **Proyecto Destino:** CheckIn (`GeboArt.Dev/Proyectos/CheckIn`)
- **Estado:** Evaluado y documentado para arquitectura de integración

---

## 1. Visión General del Sistema Evaluado

La plataforma auditada (`https://controldeasistenciard.com`) es un SaaS moderno de gestión de personal, control de asistencia en tiempo real y pre-nómina adaptado formalmente al **Código de Trabajo de la República Dominicana** y la **Tesorería de la Seguridad Social (TSS)**.

La ruta específica `/panel/kelor` constituye el **portal oficial de especificación técnica, gestión de API keys y configuración de webhooks** diseñado específicamente para la integración de Kelor / CheckIn.

---

## 2. Inventario de Módulos del Panel Funcional

| Módulo en Panel | Identificador Técnico | Funcionalidad Clave |
| :--- | :--- | :--- |
| **Kelor Integration** | `panel.kelor` | Documentación viva de endpoints, API Key (`x-api-key`), URL de Webhook y pruebas. |
| **Kioscos / Dispositivos** | `panel.dispositivos` | Gestión de tablets/móviles como terminales de reconocimiento facial con activación por QR y PIN de administración de 6 dígitos. |
| **Marcas en Vivo** | `panel.marcas` | Log en tiempo real de entradas/salidas con método (`facial`, `manual`), coordenadas GPS y estados de aprobación. |
| **Cortes Diarios** | `panel.cortes` | Generación y envío diario automático de reportes de asistencia en PDF por sucursal a administración y contabilidad. |
| **Empleados** | `panel.empleados` | Catálogo de trabajadores, vinculación con `codigo_kelor`, asignación de sucursal, sueldo mensual y días libres. |
| **Períodos** | `panel.periodos` | Ciclos de nómina (quincenal, semanal, mensual) con estados `abierto` y `cerrado`. |
| **Nómina y Parámetros** | `panel.nomina` | Cálculo de horas extras (35%, 100%), nocturnidad (15%), deducciones AFP, SFS, ISR y neto a pagar. |
| **Inscripción TSS** | `panel.tss` | Control de empleados en período de prueba (3 meses) y gestión de la bandera «No cotiza TSS». |
| **Prestaciones y Liquidación** | `panel.prestaciones`, `panel.liquidacion._id` | Cálculo automatizado de derechos laborales adquiridos y desahucios bajo la legislación dominicana. |
| **Novedades y Disciplina** | `panel.novedades`, `panel.disciplina` | Justificaciones de ausencias y registro de amonestaciones formales por impuntualidad reiterada. |

---

## 3. Especificación Técnica de la API REST (`/api/public/kelor`)

- **URL Base:** `https://controldeasistenciard.com/api/public/kelor`
- **Autenticación:** Header obligatorio `x-api-key: kel_xxxxxxxx...`
- **Zona Horaria:** `America/Santo_Domingo` (UTC-4)
- **Formato:** JSON (UTF-8). Fechas en formato `YYYY-MM-DD`, horas en ISO 8601 UTC.

### Endpoints Disponibles:

#### 1. `GET /api/public/kelor/empleados`
Obtiene la lista sincronizada de empleados activos.
- **Campos clave:** `id`, `codigo_kelor`, `nombre`, `cedula`, `negocio_id`, `negocio`, `cargo`, `sueldo_mensual`, `valor_hora`, `dias_libres` (ej. `[0]` para domingo), `activo`.

#### 2. `GET /api/public/kelor/periodos`
Lista los períodos de corte configurados.
- **Campos clave:** `id`, `tipo` (`quincenal`), `desde`, `hasta`, `estado` (`abierto` | `cerrado`), `cerrado_en`.

#### 3. `GET /api/public/kelor/periodos/{id}/resumen`
**Endpoint central de pre-nómina.** Solo disponible para períodos `cerrados` (error 409 si está abierto).
- Genera una foto fija inmutable con las métricas consolidadas:
  - `horas_trabajadas`, `horas_normales`
  - `horas_extra_35` (primeras 44 h a 68 h semanales, factor 1.35)
  - `horas_extra_100` (exceso sobre 68 h semanales, factor 2.0)
  - `horas_nocturnas` (jornada entre 9:00 PM y 7:00 AM, recargo 15%)
  - `valor_hora` (`sueldo_mensual / 23.83 / 8`)
  - `monto_horas_extra` (acumulado calculado según Código de Trabajo RD)
  - `minutos_tardanza`, `minutos_exceso_almuerzo`, `minutos_salida_temprano`
  - `dias_trabajados`, `ausencias`, `marcas_incompletas`.

#### 4. `GET /api/public/kelor/marcas?desde=YYYY-MM-DD&hasta=YYYY-MM-DD&negocio={id}`
Historial granular de ponches (máximo 92 días por consulta).
- **Campos clave:** `id`, `empleado_id`, `codigo_kelor`, `fecha_hora`, `tipo` (`entrada` | `salida`), `metodo` (`facial` | `manual`), `anulada` (boolean), `aprobacion` (`approved`), `marcada_por`, `latitud`, `longitud`.

#### 5. `GET /api/public/kelor/nominas` y `GET /api/public/kelor/nominas/{id}`
Consulta de nóminas cerradas calculadas desde el sistema con desglose de retenciones dominicanas (AFP, SFS, ISR, descuentos por ausencias y neto pagado).

---

## 4. Arquitectura de Webhooks (Event-Driven Push)

Cuando el administrador o supervisor cierra un período en Control de Asistencia RD, el servidor despacha un webhook inmediato:

- **Método y URL:** `POST <URL_CONFIGURADA_EN_CHECKIN>`
- **Headers:**
  - `content-type: application/json`
  - `x-asistencia-timestamp: <unix_timestamp>`
  - `x-asistencia-firma: sha256=<hex_hash>`
- **Payload:**
  ```json
  {
    "evento": "periodo.cerrado",
    "periodo": { "id": "uuid", "tipo": "quincenal", "desde": "...", "hasta": "...", "cerrado_en": "..." },
    "empleados": [ /* Resumen completo idéntico al endpoint de resumen */ ]
  }
  ```
- **Mecanismo de Verificación:**
  Firma HMAC-SHA256 con el secreto compartido calculado sobre `${timestamp}.${rawBody}`. Validación estricta con tolerancia máxima de 5 minutos anti-replay.

---

## 5. Arquitectura de Dispositivos (Kioscos Biométricos Faciales)

Un hallazgo técnico fundamental es que la solución **no requiere dispositivos biométricos de hardware cerrado (como terminales ZKTeco tradicionales por socket TCP/IP)**.

- **Tecnología:** Tablets y smartphones convertidos en **Kioscos Web/PWA**.
- **Autenticación en Kiosco:** Reconocimiento facial en el navegador con soporte para cámara frontal.
- **Enrolamiento:** Se genera un código QR temporal desde el panel central; la tablet escanea el QR y queda vinculada a la sucursal de inmediato.
- **Modo Seguro:** La sesión de usuario se cierra automáticamente y la tablet entra en modo quiosco a pantalla completa, bloqueada con un **PIN de administrador de 6 dígitos**.
- **Telemetría:** El panel reporta el estado en vivo de cada kiosco (`Listo (cámara en espera)`, `Marcando ahora`, `Falló la última vez`, `Cortes de internet reportados`).

---

## 6. Opciones de Integración Recomendadas para CheckIn

### Alternativa 1: Integración Completa Bidireccional (Recomendada)
1. **Identificadores Homólogos:** CheckIn almacena el `codigo_kelor` en la entidad `Employee` / `User`.
2. **Recepción Pasiva vía Webhook:** CheckIn expone la ruta `POST /api/webhooks/asistencia-rd` para procesar el evento `periodo.cerrado`. Al llegar, liquida automáticamente las incidencias y horas extras sin requerir intervención humana.
3. **Consulta de Marcas en Tiempo Real:** CheckIn consume `GET /api/public/kelor/marcas` para mostrar dashboards de puntualidad diaria y presencia en sucursales.

### Alternativa 2: Importador Bajo Demanda (Polling / ETL Quincenal)
1. CheckIn consulta periódicamente `GET /api/public/kelor/periodos`.
2. Cuando detecta un período cerrado que no ha sido procesado, solicita el resumen (`/resumen`) y alimenta las tablas de nómina y asistencia.

### Alternativa 3: Adopción del Modelo de Kiosco Facial en CheckIn
Si CheckIn busca prescindir de hardware biométrico externo costoso, puede adoptar el mismo patrón arquitectónico: kioscos móviles basados en PWA con cámara y reconocimiento facial vinculados por QR.

# Especificación Funcional: Novedades de Asistencia RD, Cortes Diarios, Período de Prueba TSS y API Pública

- **Proyecto:** CheckIn (`GeboArt.Dev/Proyectos/CheckIn`)
- **Tipo:** Especificación Funcional (Spec)
- **Estado:** Aprobado por el dueño (2026-11-17)
- **Origen:** Benchmarking y auditoría de `controldeasistenciard.com/panel/kelor`

---

## 1. Resumen Ejecutivo y Objetivos

Esta especificación formaliza la adopción en **CheckIn** de las 5 capacidades y novedades de alto valor operativo y legal descubiertas en la plataforma *Control de Asistencia RD*, complementadas con la arquitectura de interoperabilidad (API pública y Webhooks) para conectar con ERPs, Kelor y sistemas de nómina externos posterior a producción.

---

## 2. Alcance Funcional Dividido en Fases

### Fase 1: Pre-Producción (Novedades Core para CheckIn)

#### HU-1: Corte General Diario Automatizado por Sucursal con Generación de PDF y Envío por Correo
- **Como:** Gerente de Sucursal, Administrador o Contador.
- **Quiero:** Que al terminar la jornada de cada sucursal (ej. 23:59 AST o a la hora de cierre configurada), el sistema compile automáticamente el "Corte del Día".
- **Para:** Tener una foto fija auditada de asistencia (entradas, salidas, horas normales, extras, tardanzas, ausencias y colaboradores programados vs. reales) sin tener que ingresar a la plataforma cada noche.
- **Criterios de Aceptación:**
  1. Se genera un registro inmutable en base de datos (`DailyBranchCut`) por sucursal y fecha.
  2. Generación automática del PDF estructurado del corte con membrete de la empresa.
  3. Despacho por correo electrónico a la lista de destinatarios configurada (Admin, RRHH, Contabilidad).
  4. Vista administrativa en `/admin/cortes` con tabla histórica y botón de descarga directa de PDF.

#### HU-2: Control de Período de Prueba TSS (3 Meses) y Alerta de Cotización
- **Como:** Encargado de Recursos Humanos / Oficial de Cumplimiento.
- **Quiero:** Que los colaboradores de nuevo ingreso cuenten con la bandera `noCotizaTss` durante sus primeros 90 días (3 meses de prueba según el Código de Trabajo RD).
- **Para:** Cumplir estrictamente la normativa de la Tesorería de la Seguridad Social (TSS) y evitar multas fiscales o retenciones indebidas.
- **Criterios de Aceptación:**
  1. Campo `noCotizaTss: Boolean` (default: `true` en altas con antigüedad < 90 días).
  2. Alerta visual en `/admin/colaboradores` y `/admin/configuracion` cuando un colaborador alcanza los 90 días de servicio para formalizar su inscripción en TSS.
  3. Al desmarcar `noCotizaTss`, la nómina abierta recalcula inmediatamente los descuentos de AFP y SFS. Las nóminas cerradas pasadas no sufren modificaciones.

#### HU-3: Régimen Disciplinario Progresivo (Amonestaciones Formales por Tardanza / Ausencia)
- **Como:** Director de RRHH / Abogado Laboral.
- **Quiero:** Que el sistema detecte patrones reiterados de impuntualidad o inasistencia injustificada y permita emitir llamados de atención y amonestaciones formales fundamentadas en los Arts. 42 y 47 del Código de Trabajo RD.
- **Para:** Construir el expediente legal probatorio del colaborador ante el Ministerio de Trabajo sin aplicar multas monetarias ilegales.
- **Criterios de Aceptación:**
  1. Generación de advertencia documental (Amonestación Escrita) ante umbrales parametrizables (ej. 3 tardanzas en el mes o 2 ausencias consecutivas).
  2. Descarga del acta de amonestación en PDF con firma del supervisor y colaborador.
  3. Invariante legal estricto: El sistema **solo mide tiempo**; queda prohibido deducir multas económicas de la nómina.

#### HU-4: Motor de Reglas Laborales RD de "Semanas Partidas" (Week-Spanning)
- **Como:** Encargado de Nómina.
- **Quiero:** Que las semanas que cruzan dos quincenas (ej. quincena que cierra un miércoles 15) se liquiden de forma semanal íntegra (lunes a domingo).
- **Para:** Que las 44 horas ordinarias semanales se cumplan con precisión matemática y las horas extras (35% y 100%) se imputen al período donde culmina el domingo de corte, erradicando duplicidades o cálculos incorrectos.
- **Criterios de Aceptación:**
  1. Evaluación semanal estricta (L-D).
  2. Imputación determinista: la semana pertenece al período donde cae su domingo.
  3. Paridad con la fórmula legal: `valor_hora = sueldo_mensual / 23.83 / 8`.

#### HU-5: Telemetría de Red y Desbloqueo Seguro por PIN en Quiosco
- **Como:** Supervisor de Operaciones.
- **Quiero:** Que las tablets quiosco supervisen su estado de enlace ("Sin cortes de internet reportados" o alerta de desconexión) y requieran un PIN maestro de 6 dígitos tras mantener presionado el logo por 5 segundos.
- **Para:** Asegurar la integridad del quiosco físico en la sucursal y evitar manipulaciones no autorizadas.

---

### Fase 2: Posterior a Producción (Roadmap de Interoperabilidad y API Pública)

#### HU-6: API REST Pública Versionada (`/api/v1/...`)
- Autenticación mediante API Key por empresa (`x-api-key: chk_live_xxxxxxxx`).
- Endpoints:
  - `GET /api/v1/colaboradores`
  - `GET /api/v1/periodos`
  - `GET /api/v1/periodos/{id}/resumen` (inmutable para períodos cerrados)
  - `GET /api/v1/marcas` (filtrado por rango de fechas y sucursales)

#### HU-7: Webhooks Salientes con Firma Criptográfica HMAC-SHA256
- Disparo del evento `periodo.cerrado` hacia los ERPs / Kelor configurados.
- Headers de seguridad: `x-checkin-firma: sha256=<hex>` y `x-checkin-timestamp` con expiración a los 5 minutos.

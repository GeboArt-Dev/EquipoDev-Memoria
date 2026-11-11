---
tags: [CheckIn, spec]
tipo: spec
proyecto: CheckIn
estado: borrador
fecha: 2026-11-09
---

# Spec - Gestión de Personal por Turnos y Asistencia (Workforce Management)

Enlace al proyecto: [[GeboArt.Dev/Proyectos/CheckIn/CheckIn|CheckIn]]

---

## 1. Objetivo

Las empresas del sector gastronómico, retail y servicios en República Dominicana sufren desajustes críticos entre la demanda operativa y la asignación horaria de su plantilla, generando costos imprevistos por horas extras no autorizadas y desabastecimiento de personal en horas pico [Seguro]. Esta funcionalidad dota a administradores y supervisores de sucursal de un entorno integral de planificación de turnos (*Shift Scheduling*) en grilla modular Bento y supervisión de asistencia en tiempo real (*Live Attendance*), sincronizando la demanda proyectada con el cumplimiento de la jornada laboral bajo el Código de Trabajo dominicano [Seguro].

---

## 2. Historias de Usuario

| ID | MoSCoW | Historia de Usuario |
|:---|:---:|:---|
| **HU-01** | **Must** | Como supervisor de sucursal o administrador de RRHH, quiero visualizar la planificación semanal en un tablero Bento Grid modular con tarjetas de turno autónomas e información de roles, horarios tabulares y estados de confirmación, para organizar eficientemente la jornada de los colaboradores sin fatiga visual. |
| **HU-02** | **Must** | Como administrador operativo o gerente de tienda, quiero disponer de una barra superior de cobertura inteligente (*Smart Coverage Bar*) que contraste en tiempo real las horas planificadas frente a las requeridas con alertas semánticas de déficit o sobretiempo, para evitar costos laborales no presupuestados y garantizar la dotación mínima requerida. |
| **HU-03** | **Must** | Como encargado de turno en sucursal, quiero supervisar la asistencia en vivo mediante un panel lateral (*Live Clock-In Panel*) con pulso visual activo y registro cronológico de fichajes, retrasos y pausas, para responder de inmediato ante ausencias o desvíos operativos en el local. |
| **HU-04** | **Must** | Como planificador de cuadrantes, quiero que en semanas sin turnos programados el sistema ofrezca un asistente de generación predictiva asistida por IA (o plantillas base) con cálculo de horas sugeridas según demanda y previsualización interactiva en menos de 1.5 segundos, para reducir el tiempo de creación del horario semanal a menos de 2 minutos. |
| **HU-05** | **Must** | Como operador intensivo de escritorio, quiero interactuar con el tablero mediante un sistema ergonómico de navegación por teclado (atajos `J`/`K`, `H`/`L`, `C`, `E`, `S`, `Del`, `⌘+G`), foco visible y contraste estricto WCAG 2.1 AA, para gestionar cuadrantes rápidamente sin depender exclusivamente del ratón. |
| **HU-06** | **Should** | Como supervisor de turno, quiero poder ejecutar microacciones directas al pasar el cursor o enfocar una tarjeta de turno (intercambio rápido *Swap*, duplicación y eliminación contextual), para resolver contingencias de turnos con un solo clic. |
| **HU-07** | **Should** | Como supervisor en movilidad mediante teléfono inteligente o tablet vertical (<768px), quiero que el tablero colapse automáticamente a una vista de día único con carrusel horizontal de fechas y panel de asistencia desplegable (*Bottom Sheet* táctil), para operar fluidamente en el piso de venta. |
| **HU-08** | **Could** | Como auditor de RRHH, quiero exportar el flujo consolidado de fichajes del día o semana a formato PDF o CSV tabular con tipografía monoespaciada para conciliación de nómina externa. |
| **HU-09** | **Won't** | Negociación y subasta de turnos abierta entre colaboradores mediante app móvil en esta iteración; integración con motores de nómina de terceros fuera de la base local de CheckIn; geo-cercas dinámicas variables por minuto. |

---

## 3. Criterios de Aceptación (Gherkin)

### HU-01: Tablero Bento Grid de Turnos y Tarjetas Autónomas (Must)

```gherkin
Escenario: Renderizado del tablero modular Bento por días de la semana
  Dado que el supervisor accede a la vista de planificación de turnos de una sucursal activa
  Cuando la pantalla carga los datos de la semana seleccionada
  Entonces el sistema presenta un layout Bento Grid estructurado en 7 columnas independientes (Lunes a Domingo)
  Y cada columna exhibe en su cabecera la fecha, el día y la relación de horas programadas vs. requeridas del día (ej. "52h / 50h")
  Y cada tarjeta de turno (`ShiftCard`) renderiza con radio de 12px, borde sutil slate-200 y tipografía numérica tabular
  Y muestra el bloque horario monoespaciado (ej. "08:00 - 16:30"), las horas netas calculadas (ej. "8.0h") y el badge de rol con contraste superior a 5.2:1
  Y muestra el avatar o iniciales del empleado, nombre completo y estado del turno ("Confirmado" en esmeralda o "Pendiente firma" en ámbar)

Escenario: Detección visual de proximidad de horas extras / sobretiempo en tarjeta
  Dado un colaborador asignado a un turno semanal
  Cuando sus horas acumuladas en la semana superan las 38 horas reglamentarias
  Entonces la tarjeta de turno despliega un micro-badge de advertencia en ámbar: "Proximidad Overtime (>38h)"
  Y no bloquea la asignación pero alerta al planificador sobre el riesgo de recargo legal por jornada extraordinaria
```

---

### HU-02: Smart Coverage Bar y Alertas de Dotación (Must)

```gherkin
Escenario: Cobertura dentro del rango óptimo (98% a 103%)
  Dado un horario semanal con 400 horas requeridas por presupuesto operativo
  Cuando el total de horas planificadas suma 392 horas (98%) y no existen turnos críticos vacíos
  Entonces la barra `SmartCoverageBar` proyecta un indicador de progreso en color verde esmeralda (#059669)
  Y el badge de estado muestra el texto "Cobertura Óptima" con fondo esmeralda sutil
  Y refleja el porcentaje exacto y el balance numérico "392h / 400h requeridas (98%)"

Escenario: Déficit crítico de cobertura (<95% o turnos críticos sin asignar)
  Dado un horario semanal con turnos sin cubrir en horarios pico de servicio (13:00-16:00 o 20:00-23:30)
  O cuando el porcentaje total de cobertura sea inferior al 95%
  Entonces la barra de cobertura cambia su barra y badge a color rojo alerta (#DC2626)
  Y despliega el texto: "<N> Turnos Críticos Vacíos" o "Déficit Crítico de Personal"
  Y destaca las columnas de los días afectados con un borde contenedor de atención

Escenario: Exceso de horas planificadas / Sobretiempo (>104%)
  Dado un horario semanal donde las horas planificadas exceden el 104% del presupuesto
  Cuando no hay vacíos críticos pero se superan las horas asignadas
  Entonces la barra de cobertura conmuta a color ámbar radiante (#D97706)
  Y proyecta el tag: "Alerta: Sobretiempo Detectado"
```

---

### HU-03: Live Clock-In Panel de Asistencia en Tiempo Real (Must)

```gherkin
Escenario: Supervisión activa de colaboradores en turno en el local
  Dado que el encargado de turno tiene abierto el panel lateral de asistencia en vivo
  Cuando el panel se conecta al servicio de eventos en tiempo real
  Entonces exhibe en la cabecera un micro-faro con animación de pulso verde esmeralda (pulsing beacon)
  Y muestra el contador consolidado de personal en piso (ej. "18 / 22 En Turno")
  Y lista cronológicamente las últimas transacciones de entrada, salida y colación

Escenario: Notificación de fichaje con desvío o retraso operativo
  Dado que un colaborador registrado para ingresar a las 08:00 AM registra su entrada a las 08:14 AM
  Cuando el evento de fichaje impacta en el sistema
  Entonces el elemento en el feed del panel lateral destaca un badge en tono carmesí/rosa: "+14m Tarde"
  Y especifica el canal de captura ("Kiosco Sucursal" o "GPS Móvil")
  Y actualiza instantáneamente el conteo de personal presente sin recargar la página

Escenario: Registro de colaborador en pausa o colación reglamentaria
  Dado un empleado que registra el inicio de su pausa legal de almuerzo
  Cuando se procesa el evento
  Entonces el ítem del colaborador en el panel conmuta a estado ámbar: "Colación (<N>m)"
  Y descuenta temporalmente al operador de la dotación activa de puestos de atención
```

---

### HU-04: Empty State & Generación Asistida con IA (Must)

```gherkin
Escenario: Despliegue de estado vacío autogenerativo sin distracción infantil
  Dado que el usuario navega a una semana en el calendario que carece de turnos creados
  Cuando la vista finaliza la consulta sin registros
  Entonces el sistema renderiza un contenedor Bento limpio con icono sutil de IA y título "Semana sin programación de turnos"
  Y exhibe la estimación de demanda calculada (ej. "Previsión calculada: 380h requeridas según historial")
  Y expone dos acciones primarias: "[✦ Autogenerar Turnos con IA (⌘ + G)]" e "[Importar Plantilla Base]"

Escenario: Disparo de previsualización de autogeneración inteligente
  Dado que el planificador pulsa "Autogenerar Turnos con IA" o presiona la combinación "⌘ + G" / "Ctrl + G"
  Cuando el modal de configuración de parámetros se confirma (nivel de tráfico: Normal/Peak, límite de horas extras: máx 2h)
  Entonces el motor genera la propuesta de cuadrante en un tiempo ≤ 1.5 segundos
  Y presenta una vista previa con el desglose de cobertura por rol (Cocinero, Cajero, Camarero, Supervisor)
  Y al pulsar "Aplicar Horario Definitivo", persiste los turnos en estado "Borrador" o "Publicado" reflejándolos de inmediato en el tablero
```

---

### HU-05: Navegación por Teclado y Accesibilidad WCAG AA (Must)

```gherkin
Escenario: Navegación y manipulación de tarjetas sin uso del ratón
  Dado que el planificador se encuentra posicionado sobre el tablero Bento de turnos
  Cuando utiliza los comandos de teclado estándar:
    | Tecla | Acción esperada |
    | J | Desplaza el foco a la siguiente tarjeta inferior en la columna activa |
    | K | Desplaza el foco a la tarjeta superior en la columna activa |
    | H o Flecha Izquierda | Mueve el foco a la columna del día anterior |
    | L o Flecha Derecha | Mueve el foco a la columna del día siguiente |
    | C | Abre el modal de creación de turno preseleccionando el día y columna activa |
    | E o Enter | Abre el drawer o diálogo de edición de la tarjeta enfocada |
    | S | Dispara el flujo de intercambio rápido (Swap) de la tarjeta |
    | Del o Backspace | Solicita confirmación modal accesible para eliminar el turno |
  Entonces la interfaz responde en ≤ 50 milisegundos sin perder el foco ni desbordar el scroll

Escenario: Cumplimiento de contraste y foco visible WCAG 2.1 AA
  Dado cualquier elemento interactivo del tablero (tarjetas, botones, inputs, tags)
  Cuando el usuario navega con tecla Tab o inspecciona la paleta de colores
  Entonces el anillo de enfoque muestra un contorno de alto contraste (focus-visible:ring-2 ring-blue-600)
  Y ningún texto informativo o badge de rol presenta un ratio de contraste inferior a 4.5:1 frente a su fondo correspondiente
```

---

### HU-06: Microacciones Contextuales en Tarjetas (Should)

```gherkin
Escenario: Intercambio rápido de turno (Swap) entre colaboradores
  Dado un turno asignado al colaborador "A" que no puede asistir
  Cuando el supervisor activa la microacción de Swap (icono o tecla "S")
  Entonces el sistema despliega un selector emergente filtrando exclusivamente colaboradores disponibles con el mismo rol
  Y advierte si algún candidato excedería las 44 horas semanales de límite laboral
  Y al seleccionar el reemplazante, actualiza la tarjeta conservando el horario y recalculando la cobertura
```

---

### HU-07: Adaptación Responsive Mobile-First (Should)

```gherkin
Escenario: Visualización en dispositivos móviles (<768px de ancho)
  Dado un supervisor accediendo a la herramienta desde un navegador móvil
  Cuando la resolución de pantalla es inferior a 768 píxeles
  Entonces el tablero conmuta de 7 columnas a una vista de Día Único
  Y presenta en la parte superior un selector de días tipo "pills" con desplazamiento horizontal
  Y el panel de asistencia en vivo se transforma en una hoja inferior deslizable (Bottom Sheet Drawer táctil)
  Y permite abrir y cerrar el panel de fichajes deslizando verticalmente sobre el tirador visual
```

---

## 4. Prioridad MoSCoW

- **Must have:**
  - HU-01: Tablero Bento Grid de Turnos con tarjetas autónomas y horario tabular mono.
  - HU-02: Smart Coverage Bar con cálculo porcentual dinámico y tres estados (óptimo, sobretiempo, déficit).
  - HU-03: Live Clock-In Panel con pulso activo, conteo en tiempo real y flujo cronológico de eventos.
  - HU-04: Empty State autogenerativo con previsión de horas y atajo `⌘+G`.
  - HU-05: Navegación por teclado completa (atajos estilo Linear) y accesibilidad WCAG 2.1 AA.
- **Should have:**
  - HU-06: Microacciones en tarjeta (Swap, Duplicar, Eliminar contextual).
  - HU-07: Vista móvil adaptativa de Día Único y Bottom Sheet táctil.
- **Could have:**
  - HU-08: Exportación directa a PDF y CSV del registro de asistencia y turnos.
- **Won't have (esta iteración):**
  - HU-09: App nativa de intercambio voluntario entre empleados con subasta de turnos; nómina bancaria automatizada externa; marcaje con balizas Bluetooth en tienda.

---

## 5. Fuera de Alcance

1. Negociación entre pares o portal autoservicio de cambio de turno por parte del empleado (se gestiona exclusivamente por supervisor).
2. Cálculo de dispersión o liquidación de transferencias bancarias ACH para pago de nómina.
3. Creación de contratos laborales nuevos desde la pantalla de turnos.
4. Soporte para esquemas de más de 4 turnos rotativos solapados simultáneamente en un mismo puesto de trabajo dentro de una misma hora.

---

## 6. Métricas de Éxito

| Métrica | Situación Actual | Objetivo con la Feature | Método de Medición |
| :--- | :--- | :--- | :--- |
| **Tiempo de armado de horario semanal** | ~45 minutos por sucursal | **< 3 minutos** con autogeneración IA | Telemetría de sesión administrativa |
| **Horas extras imprevistas no autorizadas** | 8.5% sobre la nómina base | **< 1.5%** por alertas preventivas | Reporte consolidado de nómina CheckIn |
| **Tiempo de respuesta a ausencias en tienda** | 35 minutos promedio | **< 2 minutos** (detección en Live Panel) | Tiempo entre retraso >10m y Swap de turno |
| **Cumulative Layout Shift (CLS)** | Variable (>0.15) | **0.00** estricto con skeletons idénticos | Auditoría Lighthouse / Web Vitals |
| **Cumplimiento de Accesibilidad** | Parcial | **100% WCAG 2.1 AA** en componentes | Axe Core & Pa11y Automated Checks |

---

## 7. Restricciones No Funcionales

1. **Rendimiento:** El renderizado inicial del tablero semanal con hasta 150 tarjetas de turnos debe completarse en un tiempo **LCP < 1.2 segundos** sobre conexiones 4G estándar.
2. **Estabilidad Visual (CLS = 0):** Los estados de carga utilizan esqueletos (*Skeleton Shimmer*) con dimensiones y radios idénticos a los componentes reales, garantizando cero salto de layout.
3. **Tipografía Tabular Obligatoria:** Todas las marcas de tiempo y contadores deben aplicar `font-variant-numeric: tabular-nums` y `font-feature-settings: "tnum"` para prevenir micro-saltos horizontales.
4. **Cumplimiento Normativo:** Los topes de advertencia deben ajustarse al Código de Trabajo dominicano (jornada ordinaria máxima de 44 horas semanales diurnas y descanso ininterrumpido mínimo de 36 horas semanales) [Seguro].
5. **Aislamiento Multi-Tenant:** Todas las consultas y suscripciones a eventos de turnos y asistencia deben estar estrictamente particionadas por `companyId` y `branchId` [Seguro].

---

## 8. Preguntas Abiertas

1. *[Especulando]* ¿Se requiere permitir a los supervisores publicar turnos en modo "Borrador privado" visible solo para administración antes de notificarlos a los colaboradores?
2. *[Probable]* ¿El umbral de tolerancia para marcar un fichaje como "Retraso" en el Live Panel debe ser configurable por sucursal (ej. 5 min vs 15 min de gracia) o estándar a 10 minutos para toda la empresa?
3. *[Especulando]* En caso de corte de conexión en el dispositivo de quiosco, ¿los fichajes offline deben sincronizarse con timestamp de captura local con sello criptográfico antes de reflejarse en el Live Clock-In Panel?

---

Spec lista para aprobación del dueño.

---
tags:
  - CheckIn
  - spec
tipo: spec
proyecto: CheckIn
estado: propuesto
fecha: 2026-11-18
p1_backlog: 1
modulo: "Cartel Oficial de Horario de Trabajo (Art. 159 CT y Art. 27 Regl. 258-93)"
---

# Spec - Cartel Oficial de Horario de Trabajo en Sucursal (Art. 159 del Código de Trabajo y Art. 27 del Reglamento 258-93)

Enlace al proyecto: [[CheckIn]] · [[GeboArt.Dev/Proyectos/CheckIn/CheckIn|Inicio]] · [[GeboArt.Dev/Proyectos/CheckIn/Pendientes|Backlog Maestro]]

## 1. Objetivo
Automatizar la generación, previsualización interactiva y emisión en formato oficial descargable del Cartel Oficial de Horario de Trabajo por sucursal en cumplimiento estricto del Art. 159 del Código de Trabajo dominicano (Ley 16-92) y el Art. 27 del Reglamento 258-93 `[Seguro]`. Resuelve el riesgo legal de multas de 1 a 3 salarios mínimos impuestas por la Inspección del Ministerio de Trabajo al consolidar en un solo documento imprimible de doble ejemplar (Original de fijación y Duplicado de registro ministerial) los turnos vigentes, pausas de descanso, descansos semanales y la nómina de colaboradores adscritos a cada sucursal a partir de la configuración operativa viva del sistema `[Seguro]`. Beneficia a Gerentes de Sucursal, Encargados de Recursos Humanos, Auditores Laborales y Representantes Legales.

## 2. Historias de Usuario

- **HU-01 (Acceso y Disparador de Emisión del Cartel por Sucursal y Turnos)**: Como Administrador o Encargado de Recursos Humanos, quiero disponer de una acción directa "Descargar Cartel de Horario (Art. 159 CT)" tanto en la gestión de sucursales (`/admin/sucursales`) como en la gestión de turnos (`/admin/turnos`), para iniciar la confección del cartel regulatorio correspondiente a cualquier establecimiento físico sin navegar por menús dispersos `[Seguro]`.
- **HU-02 (Modal de Configuración y Verificación Previa a la Emisión)**: Como Encargado de RRHH o Supervisor, quiero visualizar un modal interactivo que presente el resumen de la sucursal seleccionada (dirección física, total de colaboradores asignados, plantillas de turnos activas, alertas de cobertura y datos del representante patronal firmante), para validar la integridad de la información antes de generar los documentos legales `[Seguro]`.
- **HU-03 (Generación de Documento Oficial de 2 Ejemplares con Casillas de Legalización DGT)**: Como Representante Legal patronal, quiero emitir un documento PDF estandarizado en formato formal (Carta u Oficio) que contenga exactamente dos (2) ejemplares diferenciados ("ORIGINAL — PARA FIJAR EN LUGAR VISIBLE DEL ESTABLECIMIENTO" y "DUPLICADO — PARA DEPÓSITO Y SELLADO EN LA DIRECCIÓN GENERAL DE TRABAJO"), dotados de matriz horaria completa, relación de colaboradores por turno, casillas de firma patronal, espacio formal para sello de la DGT y huella criptográfica SHA-256, para formalizar el depósito ministerial y exhibición física obligatoria `[Seguro]`.
- **HU-04 (Auditoría Preventiva de Límites Legales de Jornada Dominicana)**: Como Auditor Laboral o Encargado de RRHH, quiero que el sistema detecte y alerte preventivamente si alguna plantilla de turno en la sucursal supera los topes legales ordinarios (8 horas diarias o 44 horas semanales diurnas según Art. 147 CT, o 10 horas en jornadas mixtas/nocturnas según Art. 149 CT) o si carece de descanso intermedio o descanso semanal de 36 horas continuas (Art. 155 CT), para evitar remitir un cartel con infracciones laborales flagrantes a la DGT `[Seguro]`.

## 3. Criterios de Aceptación (Gherkin)

### HU-01: Acceso y Disparador de Emisión del Cartel por Sucursal y Turnos

```gherkin
Escenario: Botón de acción en la vista administrativa de Sucursales
  Dado que el usuario autenticado posee rol "ADMIN" o "HR"
  Cuando ingresa a la vista "/admin/sucursales"
  Entonces cada tarjeta o fila de sucursal activa presenta en su menú de acciones la opción: "Cartel de Horario (Art. 159 CT)"
  Y al hacer clic sobre dicha acción se abre el modal de configuración preseleccionando automáticamente dicha sucursal.

Escenario: Disparador en la vista de Plantillas de Turnos
  Dado que el usuario autenticado posee rol "ADMIN" o "HR"
  Cuando ingresa a la vista "/admin/turnos"
  Entonces la cabecera operativa muestra un botón de acción secundaria: "Cartel Oficial de Horario"
  Y al hacer clic, el modal interactivo solicita seleccionar cuál sucursal activa se desea certificar.

Escenario: Restricción de acceso a roles operativos no autorizados
  Dado que un usuario con rol "EMPLOYEE" o "SUPERVISOR" sin concesión de Recursos Humanos intenta acceder a la funcionalidad de emisión de carteles
  Cuando el sistema evalúa los permisos de sesión
  Entonces la opción de cartel no se visualiza en la interfaz
  Y cualquier intento de consulta a los endpoints de emisión responde con código HTTP 403.
```

### HU-02: Modal de Configuración y Verificación Previa a la Emisión

```gherkin
Escenario: Presentación de datos consolidados en el modal de configuración
  Dado que se abre el modal de emisión del Cartel Oficial para la sucursal "Sucursal Naco"
  Cuando se renderiza el diálogo accesible
  Entonces el sistema muestra los siguientes datos obligatorios de validación:
    | Campo de Control | Origen / Regla |
    | Razón Social y RNC | Datos institucionales de la empresa empleadora |
    | Sucursal y Dirección | Nombre de la sucursal y dirección física registrada |
    | Plantillas de Turno | Listado de plantillas activas asociadas a la sucursal |
    | Colaboradores Vinculados | Cantidad de colaboradores activos asignados a la sucursal |
    | Representante Patronal | Campo editable con el nombre y cargo de quien firma por la empresa |
    | Formato de Hoja | Selector excluyente: "Carta (Letter)" u "Oficio (Legal)" |
    | Fecha de Emisión | Selector de fecha (por defecto fecha actual del sistema) |

Escenario: Detección de sucursal sin dirección física registrada
  Dado que la sucursal seleccionada no posee registrada su dirección física exacta
  Cuando se despliega el modal de configuración
  Entonces el sistema muestra un campo de texto obligatorio: "Dirección física del establecimiento"
  Y el botón "Generar Cartel de Horario" permanece inhabilitado hasta que el usuario complete una dirección válida de al menos 10 caracteres.

Escenario: Sucursal sin colaboradores activos asignados
  Dado que la sucursal elegida no cuenta con colaboradores activos vinculados
  Cuando el usuario revisa el modal
  Entonces el sistema emite una advertencia informativa: "La sucursal no registra colaboradores asignados. El cartel listará los turnos operativos con puestos cubiertos, pero sin padrón nominal de colaboradores."
  Y permite continuar la emisión si el usuario confirma la advertencia.
```

### HU-03: Generación de Documento Oficial de 2 Ejemplares con Casillas de Legalización DGT

```gherkin
Escenario: Estructura del documento de 2 ejemplares legales (Art. 27 Regl. 258-93)
  Dado que el usuario pulsa "Generar y Descargar Cartel (PDF)" en el modal
  Cuando el servicio procesa la solicitud
  Entonces se genera un archivo descargable con formato MIME "application/pdf"
  Y el archivo contiene exactamente dos páginas o secciones principales debidamente rotuladas:
    - Ejemplar 1 (Pág 1): "EJEMPLAR No. 1: ORIGINAL — PARA FIJAR EN LUGAR VISIBLE DEL ESTABLECIMIENTO (ART. 159 CÓDIGO DE TRABAJO)"
    - Ejemplar 2 (Pág 2): "EJEMPLAR No. 2: DUPLICADO — PARA DEPÓSITO Y SELLADO EN LA DIRECCIÓN GENERAL DE TRABAJO (ART. 27 REGL. 258-93)"

Escenario: Contenido técnico y desglose de jornada por cada turno
  Dado el cartel oficial generado para la sucursal
  Cuando se inspecciona la matriz de horarios de cada ejemplar
  Entonces cada turno desglosa los siguientes componentes mandatorios:
    | Componente | Formato Exigido |
    | Denominación del Turno | Nombre de la plantilla (ej: "Turno Matutino Regular") |
    | Tipo de Jornada | "Diurna", "Nocturna" o "Mixta" según Art. 148-150 CT |
    | Hora de Entrada | Formato 12 horas o 24 horas con indicador AM/PM (ej: 08:00 AM) |
    | Hora de Salida | Formato con indicador AM/PM (ej: 05:00 PM) |
    | Período de Descanso | Duración en minutos y rango horario aproximado (ej: "60 min / 12:00 PM a 01:00 PM") |
    | Días Laborables | Días exactos de trabajo (ej: "Lunes a Viernes de 8:00 AM a 5:00 PM y Sábados de 8:00 AM a 12:00 PM") |
    | Descanso Semanal Legal | Día(s) de descanso ininterrumpido concedido (ej: "Domingo" o "36 horas de descanso") |
    | Total Horas Semanales | Suma de horas efectivas regulares computadas por semana (ej: 44.00 horas) |
    | Nómina o Puestos | Lista nominal de colaboradores asignados (Nombre, Cédula y Cargo) o puestos cubiertos por el turno |

Escenario: Casillas de firma patronal e Inspección de Trabajo (DGT)
  Dado el pie del cartel oficial en ambos ejemplares
  Cuando se visualiza la sección de formalización legal
  Entonces contiene dos casillas simétricas claramente delimitadas:
    - Casilla Izquierda: "POR EL EMPLEADOR" con Nombre del Representante, Cargo, Línea para Firma, RNC y espacio "Sello de la Empresa".
    - Casilla Derecha: "POR LA DIRECCIÓN GENERAL DE TRABAJO (DGT)" con campos: "Fecha de Recepción", "No. de Expediente / Registro", "Inspector Actuante", "Firma y Sello Oficial DGT".
  Y en el borde inferior se imprime la huella SHA-256 de 64 caracteres hexadecimales con la marca temporal en zona horaria America/Santo_Domingo.
```

### HU-04: Auditoría Preventiva de Límites Legales de Jornada Dominicana

```gherkin
Escenario: Alerta por turno diurno que excede las 44 horas semanales ordinarias
  Dado que una plantilla de turno asignada a la sucursal totaliza 48 horas ordinarias de lunes a sábado sin contemplar recargo
  Cuando el usuario visualiza el modal previo a la descarga
  Entonces el sistema despliega una alerta preventiva destacada: "Advertencia Legal: El turno [Nombre] excede las 44 horas semanales de jornada ordinaria fijadas por el Art. 147 del Código de Trabajo. El exceso de 4 horas deberá reportarse como horas extraordinarias en el Formulario DGT-2."
  Y el usuario debe marcar la casilla de conocimiento "Entiendo la observación legal y deseo emitir el cartel con esta configuración" para habilitar la descarga.

Escenario: Alerta por turno sin descanso intermedio configurado
  Dado que una plantilla de turno posee una duración continua superior a 5 horas y registra "breakMin = 0"
  Cuando se evalúa la plantilla en el modal
  Entonces el sistema emite una alerta bloqueante: "Infracción Art. 157 CT: La jornada continua que exceda de cinco horas debe interrumpirse con un período de descanso no menor a una hora y media (o lo pactado legalmente). Configure el período de descanso antes de emitir el cartel oficial."
```

## 4. Prioridad MoSCoW por Historia

- **HU-01 (Acceso y Disparador desde Sucursales y Turnos)**: `Must` `[Seguro]`. Punto de entrada operativo esencial sin el cual los encargados no pueden generar el requerimiento de inspección.
- **HU-02 (Modal de Configuración y Verificación Previa)**: `Must` `[Seguro]`. Garantiza que la dirección física, los nombres de los representantes legales y las asignaciones de colaboradores estén completos y conformes antes de emitir el documento.
- **HU-03 (Generación de Documento Oficial de 2 Ejemplares con Casillas DGT y SHA-256)**: `Must` `[Seguro]`. Núcleo regulatorio indispensable para satisfacer los Artículos 159 CT y 27 del Reglamento 258-93.
- **HU-04 (Auditoría Preventiva de Límites Legales de Jornada Dominicana)**: `Should` `[Probable]`. Protege a la empresa de presentar autoinculpaciones ante los inspectores de la DGT por jornadas mal configuradas.
- **HU-05 (Historial de Versiones y Acuses de Recibo DGT en Sucursal)**: `Could` `[Probable]`. Registro cronológico de cuándo se emitió cada cartel y carga del escaneo del documento sellado por el inspector para evidencia digital.
- **HU-06 (Exportación de Archivo XML / JSON para Integración Futura SIRLA)**: `Won't` `[Seguro]`. La DGT no dispone actualmente de API ni módulo de carga masiva electrónica de carteles de horario en SIRLA; el procedimiento formal es enteramente físico e impreso.

## 5. Fuera de Alcance

- Transmisión telemática automatizada directa a los servidores del Ministerio de Trabajo (el trámite de sellado del Art. 27 del Reglamento 258-93 es presencial ante la Representación Local de Trabajo correspondiente) `[Seguro]`.
- Modificación masiva de horarios o reasignación de plantillas desde el visor del cartel (cualquier ajuste de horarios debe realizarse en `/admin/turnos`) `[Seguro]`.
- Generación de carteles de horarios móviles para empresas de transporte terrestre o navegación aérea marítima, sujetos a normativas especiales ajenas a establecimientos fijos `[Seguro]`.

## 6. Métricas de Éxito

1. **Tiempo de Generación del Cartel Oficial**: $\le 15$ segundos desde el clic en la sucursal hasta la descarga del PDF completo de doble ejemplar `[Seguro]`.
2. **Cumplimiento Normativo del Documento**: $100\%$ de los carteles generados contienen los 7 elementos mandatorios del Art. 159 CT y Art. 27 Reglamento 258-93 (Razón Social/RNC, Dirección exacta de sucursal, Turnos con entrada/salida, descansos intermedios, días libres, doble ejemplar original/duplicado, y casillas DGT) `[Seguro]`.
3. **Tasa de Aprobación en Inspecciones Laborales**: $0$ actas de infracción o multas impuestas a las empresas cliente por vicio de forma o ausencia del cartel de horario en sucursales donde CheckIn opera `[Probable]`.
4. **Verificación Criptográfica**: $100\%$ de los carteles emitidos cuentan con huella digital SHA-256 única y trazable en la bitácora del sistema `[Seguro]`.

## 7. Preguntas Abiertas

1. **Capacidad de Turnos y Paginación**: En sucursales grandes con más de 6 turnos rotativos distintos y más de 50 colaboradores, ¿debe el cartel extenderse a múltiples páginas por ejemplar o condensarse en tamaño Oficio (Legal) en orientación horizontal (Landscape)? `[Probable]`
2. **Nombre Nominal vs Puestos**: Cuando la rotación de personal es semanal o quincenal muy dinámica, el Ministerio admite que el cartel mencione la "Cantidad de Empleados y Puestos Asignados" en vez de listar cada nombre y cédula individual, actualizándose la lista nominal vía la planilla DGT-3/DGT-4. ¿Debe el modal permitir alternar entre "Desglose Nominal (Nombres y Cédulas)" y "Desglose por Puestos/Cargos"? `[Probable]`
3. **Dirección de la Sucursal en Modelo de Datos**: La tabla `Branch` actual cuenta con geolocalización (latitud, longitud y radio), pero la dirección de texto física formateada proviene frecuentemente de `Company.address`. ¿Debe persistirse un campo opcional específico `address` a nivel de `Branch` en el modelo relacional si no existe en la entrega actual? `[Probable]`

---
Spec lista para aprobación del dueño.

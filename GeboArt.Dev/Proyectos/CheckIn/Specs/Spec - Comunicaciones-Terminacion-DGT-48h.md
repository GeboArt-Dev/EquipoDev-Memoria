---
tags:
  - CheckIn
  - spec
tipo: spec
proyecto: CheckIn
estado: propuesto
fecha: 2026-11-18
p0_backlog: 1
modulo: "Comunicaciones de Terminación DGT 48h"
---

# Spec - Comunicaciones Formales de Terminación Laboral DGT en Plazo Fatal de 48h (Arts. 77, 91, 92 y 100 CT)

Enlace al proyecto: [[CheckIn]] · [[GeboArt.Dev/Proyectos/CheckIn/CheckIn|Inicio]] · [[GeboArt.Dev/Proyectos/CheckIn/Pendientes|Backlog Maestro P0]]

## 1. Objetivo
Automatizar el cálculo y control del plazo fatal de 48 horas laborales para notificaciones ante el Departamento de Trabajo (DGT) y generar instantáneamente las cartas oficiales en PDF bajo los Artículos 77, 91, 92 y 100 del Código de Trabajo dominicano `[Seguro]`, blindando jurídicamente a la empresa contra la presunción de despido injustificado (Art. 93 CT) y asegurando la inmutabilidad de la causa disciplinaria `[Seguro]`. Beneficia a directores generales, gerentes de RRHH, asesores legales corporativos y encargados de relaciones laborales.

## 2. Historias de Usuario

- **HU-01 (Cálculo Automatizado y Monitoreo del Plazo Fatal de 48h Hábiles DGT)**: Como Encargado de RRHH o Administrador, quiero que al registrar una novedad de terminación (desahucio, despido o dimisión) el sistema calcule automáticamente la fecha y hora exacta de vencimiento legal de 48 horas considerando días no laborables y feriados oficiales de RD, para evitar la caducidad del plazo ante el Ministerio de Trabajo `[Seguro]`.
- **HU-02 (Semáforo Visual y Alertas de Caducidad de Notificación Ministerial)**: Como Gerente de Operaciones o RRHH, quiero visualizar en el listado y detalle de novedades de terminación un semáforo de criticidad temporal (Verde >24h, Amarillo ≤24h, Rojo Vencido) con contador regresivo en tiempo real, para priorizar el depósito físico inmediato en la Representación Local de Trabajo `[Seguro]`.
- **HU-03 (Generador de Carta Oficial de Desahucio Patronal - Art. 77 CT)**: Como Encargado de RRHH, quiero generar e imprimir la carta formal de desahucio dirigida al Departamento de Trabajo con los datos patronales, del colaborador y la especificación de preaviso otorgado u omitido, para cumplir con el depósito formal en 48 horas `[Seguro]`.
- **HU-04 (Generador de Carta Oficial de Despido Justificado e Inmutabilidad Causal - Arts. 91 y 92 CT)**: Como Representante Legal o Gerente de RRHH, quiero seleccionar la(s) causa(s) legal(es) del Art. 88 CT (19 ordinales) y redactar la relación circunstanciada de hechos con advertencia expresa de inmutabilidad procesal, para emitir la comunicación ministerial fehaciente que desvirtúa reclamaciones de prestaciones laborales `[Seguro]`.
- **HU-05 (Constancia Formal de Recepción y Remisión de Dimisión - Art. 100 CT)**: Como Administrador de RRHH, quiero registrar la fecha y hora fehaciente de recepción de una dimisión formulada por un trabajador y generar la constancia oficial de traslado a la DGT, para salvaguardar el plazo patronal y fijar los motivos invocados por el dependiente `[Seguro]`.
- **HU-06 (Auditoría de Radicación Ministerial y Depósito con Sello DGT)**: Como Oficial de Cumplimiento o Abogado Laboral, quiero registrar en el sistema el número de expediente asignado por la DGT, la fecha/hora de depósito real y adjuntar el escaneo del documento sellado, para cerrar formalmente el ciclo de la novedad y deshabilitar las alarmas de plazo fatal `[Seguro]`.

## 3. Criterios de Aceptación (Gherkin)

### HU-01: Cálculo Automatizado y Monitoreo del Plazo Fatal de 48h Hábiles DGT

```gherkin
Escenario: Registro de terminación en día hábil normal sin cruce de fin de semana ni feriado
  Dado que el usuario registra una novedad de terminación con fecha y hora de comunicación al colaborador "Martes 10:00 AM"
  Cuando el sistema calcula el campo "communicationDeadlineAt"
  Entonces el vencimiento fatal se establece exactamente en "Jueves 10:00 AM" (48 horas corridas de días hábiles)
  Y el estado de notificación inicial se fija en "PENDIENTE_DEPOSITO".

Escenario: Extensión del plazo fatal por fin de semana según jurisprudencia laboral SCJ
  Dado que la comunicación al colaborador se realiza un "Jueves a las 03:00 PM"
  Y la jornada ordinaria administrativa culmina el Viernes y la Representación Local de Trabajo permanece cerrada sábado y domingo
  Cuando el sistema calcula el vencimiento de 48 horas hábiles
  Entonces las primeras 24 horas vencen el "Viernes a las 03:00 PM"
  Y las siguientes 24 horas se reanudan el "Lunes hábil siguiente" venciendo exactamente el "Lunes a las 03:00 PM" (o 12:00 m según configuración de sede DGT)
  Y el sistema marca en la vista el aviso: "Plazo extendido por inhabilidad de fin de semana (Criterio Jurisprudencial SCJ)".

Escenario: Interrupción por día feriado nacional dominicano oficial
  Dado que la comunicación al trabajador ocurre un día antes de un feriado nacional oficial (ej: 26 de enero, Día de Duarte)
  Cuando el motor de cálculo evalúa la fecha límite
  Entonces excluye las 24 horas correspondientes al feriado oficial registrado en el calendario nacional de CheckIn
  Y traslada el vencimiento en 24 horas hábiles adicionales hacia el siguiente día laborable ministerial.
```

### HU-02: Semáforo Visual y Alertas de Caducidad de Notificación Ministerial

```gherkin
Escenario: Despliegue de semáforo verde cuando el plazo restante es superior a 24 horas
  Dado que una novedad de terminación tiene un plazo restante de "36 horas hábiles"
  Cuando el usuario visualiza la tarjeta de la novedad o el listado general en "/admin/novedades"
  Entonces el sistema muestra un badge verde esmeralda con el texto "DGT: 36h restantes" y estado "A tiempo".

Escenario: Despliegue de semáforo amarillo de advertencia cuando restan 24 horas o menos
  Dado que el tiempo hábil restante para radicar la comunicación ante la DGT es de "18 horas"
  Cuando el usuario visualiza la novedad
  Entonces el sistema muestra un badge amarillo ámbar con icono de alerta y texto "Urgente: 18h para depósito DGT"
  Y emite una notificación de advertencia en el centro de notificaciones administrativas.

Escenario: Despliegue de semáforo rojo crítico cuando el plazo fatal ha expirado
  Dado que han transcurrido más de 48 horas hábiles desde "communicatedToWorkerAt" sin registrar el depósito ministerial
  Cuando cualquier administrador accede a la sección de novedades o colaboradores
  Entonces el sistema muestra un banner rojo de riesgo legal severo: "Plazo fatal DGT de 48h vencido (Riesgo Art. 93 CT)"
  Y el badge de estado cambia a "CADUCADO_FUERA_DE_PLAZO" en rojo con advertencia de inoponibilidad judicial.
```

### HU-03: Generador de Carta Oficial de Desahucio Patronal (Art. 77 CT)

```gherkin
Escenario: Generación de PDF oficial de desahucio con preaviso omitido (pago en dinero)
  Dado que se registra una terminación de tipo "DESAHUCIO_PATRONAL" para el colaborador "Juan Pérez"
  Y el empleador seleccionó "Preaviso: Omitido (a pagar en liquidación)"
  Cuando el usuario presiona el botón "Descargar Carta DGT (Art. 77 CT)"
  Entonces el sistema compila un archivo PDF descargable en tamaño carta (8.5 x 11 pulgadas)
  Y el PDF contiene de forma estructurada:
    | Sección | Contenido Requerido |
    | Encabezado | "Al: Representante Local de Trabajo / Director General de Trabajo (DGT)" |
    | Datos Empleador | Razón Social, RNC, Domicilio Legal, Teléfono y Nombre del Representante Legal con Cédula |
    | Datos Trabajador | Nombre completo, Cédula de Identidad y Electoral, Cargo, Fecha de Ingreso, Salario Mensual Ordinario |
    | Declaración Legal | Mención explícita del ejercicio del derecho de desahucio conforme al Art. 75 y notificación en 48 horas bajo Art. 77 CT |
    | Modalidad Preaviso | Declaración de que el preaviso fue omitido y será compensado económicamente conforme al Art. 76 del Código de Trabajo |
    | Pie y Firmas | Bloque para firma del empleador, firma de acuse del trabajador y casilla formal "Sello y Fecha de Recepción DGT / Inspectoría de Trabajo" |
  Y el tiempo de generación y descarga del PDF no supera los 1,500 ms.

Escenario: Generación de PDF oficial de desahucio con preaviso trabajado
  Dado que el empleador otorga el preaviso legal de 28 días laborados según la antigüedad del colaborador
  Cuando se genera la carta ministerial
  Entonces el cuerpo del documento consigna la fecha de inicio del preaviso, la fecha pactada de terminación definitiva y el compromiso de pago del auxilio de cesantía al término del plazo.
```

### HU-04: Generador de Carta Oficial de Despido Justificado e Inmutabilidad Causal (Arts. 91 y 92 CT)

```gherkin
Escenario: Selección obligatoria de ordinales del Art. 88 CT y advertencia de inmutabilidad procesal
  Dado que el usuario inicia la redacción de la comunicación de "DESPIDO_JUSTIFICADO"
  Cuando ingresa al formulario de comunicación ministerial
  Entonces el sistema despliega un selector múltiple obligatorio con los 19 ordinales taxativos del Art. 88 del Código de Trabajo
  Y muestra un cuadro de advertencia legal permanente: "ADVERTENCIA LEGAL ART. 92 CT: La causa comunicada en esta carta es inmutable en juicio. El empleador no podrá alegar hechos distintos a los expresados aquí."
  Y el botón "Generar Carta de Despido" permanece deshabilitado hasta que:
    1. Se seleccione al menos 1 ordinal del Art. 88 CT.
    2. El campo "Descripción fáctica y circunstanciada de los hechos" contenga al menos 50 caracteres.
    3. El usuario marque el checkbox obligatorio: "Reconozco la inmutabilidad de la causa invocada según el Art. 92 CT".

Escenario: Generación de PDF de despido justificado con transcripción textual de ordinales y hechos
  Dado que el usuario completó el formulario seleccionando el "Ordinal 2 (Falta de probidad/violencia)" y el "Ordinal 11 (Desobediencia grave)"
  Y describió detalladamente los hechos con fecha, hora y lugar de comisión
  Cuando presiona "Descargar Comunicación de Despido DGT (Arts. 91 y 92 CT)"
  Entonces el sistema emite el PDF oficial conteniendo el texto íntegro de los ordinales seleccionados
  Y el relato pormenorizado de los hechos imputados al colaborador
  Y la declaración formal de depósito dentro del plazo de 48 horas que exige el Art. 91 del Código de Trabajo
  Y un bloque para sello ministerial que preconstituye la prueba procesal de descargo.
```

### HU-05: Constancia Formal de Recepción y Remisión de Dimisión (Art. 100 CT)

```gherkin
Escenario: Registro de dimisión comunicada por el trabajador y fijación de fecha fehaciente
  Dado que un colaborador deposita o notifica una carta de dimisión en la empresa
  Cuando el encargado de RRHH registra la novedad como "DIMISION_TRABAJADOR"
  E introduce:
    | Campo | Requisito |
    | Fecha y hora de recepción en empresa | Selector de fecha y hora exactas |
    | Persona o representante que recibió la carta | Texto obligatorio |
    | Causas alegadas por el trabajador | Selector de causales Art. 97 CT o texto libre descriptivo |
  Entonces el sistema calcula el plazo patronal de 48 horas para remitir la constancia a la DGT según el Art. 100 CT
  Y habilita la descarga de la "Constancia Patronal de Recepción y Remisión de Dimisión a la DGT"
  Y la constancia certifica fehacientemente la fecha en que la empresa fue notificada para prevenir acusaciones de ocultamiento.
```

### HU-06: Auditoría de Radicación Ministerial y Depósito con Sello DGT

```gherkin
Escenario: Registro exitoso del depósito físico ministerial con sello de la DGT
  Dado que una novedad de terminación se encuentra en estado "PENDIENTE_DEPOSITO" con semáforo activo
  Cuando el usuario accede a la novedad y presiona "Registrar Depósito DGT"
  E ingresa:
    | Campo | Valor | Requerido |
    | Fecha y hora de depósito formal | "2026-11-19 10:15 AM" | Sí |
    | Representación Local de Trabajo | "Distrito Nacional - Centro de los Héroes" | Sí |
    | Número de radicación / Recibo DGT | "DGT-2026-84920" | No |
    | Comprobante con sello escaneado (PDF/JPG/PNG) | Archivo ≤ 10 MB | Sí |
  Y presiona "Confirmar Radicación Ministerial"
  Entonces el sistema valida que la fecha de depósito sea igual o posterior a "communicatedToWorkerAt"
  Y evalúa si el depósito ocurrió antes o después de "communicationDeadlineAt"
  Y si fue depositado dentro del plazo:
    - Fija el estado final en "DEPOSITADO_A_TIEMPO"
    - Desactiva los contadores de urgencia
    - Almacena el escaneo en el expediente digital del colaborador
  Y si fue depositado extemporáneamente:
    - Fija el estado en "DEPOSITADO_TARDIO"
    - Registra en el log de auditoría los minutos de retraso incurridos.
```

## 4. Prioridad MoSCoW

| Componente / Historia | Prioridad | Justificación Legal y de Negocio |
| :--- | :---: | :--- |
| **HU-01**: Cálculo y control del plazo fatal de 48h hábiles DGT | **Must** | Requisito sine qua non para el cumplimiento de los Arts. 77, 91 y 100 CT `[Seguro]`. |
| **HU-03**: Carta oficial de desahucio patronal (Art. 77 CT) en PDF | **Must** | Documento mandatorio de depósito para validar el desahucio ante el Ministerio de Trabajo `[Seguro]`. |
| **HU-04**: Carta de despido justificado con los 19 ordinales del Art. 88 CT (Arts. 91-92 CT) | **Must** | Invariante crítica: previene la pérdida de juicios laborales por causa injustificada o variación causal `[Seguro]`. |
| **HU-02**: Semáforo visual y cuenta regresiva de 48h con alertas | **Must** | Evita olvidos operativos de RRHH que conllevan sanciones legales y pagos millonarios `[Seguro]`. |
| **HU-05**: Constancia de recepción y remisión de dimisión (Art. 100 CT) | **Should** | Fija la fecha fehaciente de recepción patronal y prepara el descargo de la empresa `[Probable]`. |
| **HU-06**: Registro de radicación ministerial, número de recibo y archivo escaneado con sello | **Should** | Evidencia digital indispensable para inspecciones del Ministerio y auditorías laborales `[Probable]`. |
| Notificación proactiva por correo / WhatsApp al encargado legal a las 24h del vencimiento | **Could** | Mejora la experiencia preventiva de cumplimiento sin bloquear el flujo principal `[Especulando]`. |
| Integración por API directa con el sistema SIRLA del Ministerio de Trabajo | **Won't** | Fuera de alcance: la DGT no dispone de API pública documentada para recepción electrónica de cartas de terminación `[Seguro]`. |

## 5. Fuera de Alcance

1. **Envío telemático automático a sistemas del Ministerio de Trabajo (SIRLA)**: No existe una interfaz de programación de aplicaciones (API) homologada por la DGT para la recepción electrónica formal de estas comunicaciones con fe pública `[Seguro]`. La radicación física o vía ventanilla presencial continúa siendo el estándar legal de validez plena.
2. **Cálculo de la liquidación económica y prestaciones laborales (DGT-3)**: Esta especificación se limita a las **comunicaciones formales de terminación y plazo de 48h**. El cálculo de valores monetarios (cesantía, preaviso, vacaciones, regalía pascual) corresponde al submódulo de liquidaciones laborales de CheckIn.
3. **Representación o asistencia legal en litigios**: El software genera el soporte documental oficial y audita plazos, pero no sustituye la representación legal ante los juzgados de trabajo dominicanos.

## 6. Métricas de Éxito

1. **Cero (0%) despidos justificados reputados injustificados por omisión de causa o falta de comunicación en 48 horas** entre las empresas que gestionan sus despidos mediante CheckIn `[Seguro]`.
2. **Tiempo de generación de la carta oficial en PDF ≤ 1.5 segundos** desde el clic del usuario hasta la disponibilidad de impresión o descarga `[Seguro]`.
3. **100% de cumplimiento en la inclusión de los 19 ordinales taxativos del Art. 88 CT** en el formulario de despido justificado `[Seguro]`.
4. **100% de trazabilidad auditable**: todo documento de terminación almacena sello de tiempo inmutable (`timestamp`), usuario generador y versión de los hechos alegados `[Seguro]`.

## 7. Preguntas Abiertas

1. **Criterio de corte horario en Representaciones Locales de Trabajo**: ¿Debe el sistema parametrizar por defecto la hora límite de depósito a las 12:00 meridiano o a las 04:00 PM (hora de cierre de ventanilla física ministerial) en aquellos casos donde el cómputo vence en jornada ordinaria? `[Especulando]`.
2. **Firma digital vs. firma manuscrita**: ¿Se contempla en una fase posterior permitir la incrustación de la firma digital cualificada (Ley 126-02) del representante legal en el PDF para evitar la firma autógrafa previa a la impresión? `[Probable]`.

---

Spec lista para aprobación del dueño.

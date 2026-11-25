---
tags:
  - CheckIn
  - spec
tipo: spec
proyecto: CheckIn
estado: propuesto
fecha: 2026-11-19
p1_backlog: 1
modulo: "Régimen Disciplinario Progresivo (Amonestaciones Escritas - Arts. 42 y 47 CT)"
---

# Spec - Régimen Disciplinario Progresivo y Amonestaciones Escritas (Arts. 42 y 47 CT)

Enlace al proyecto: [[CheckIn]] · [[GeboArt.Dev/Proyectos/CheckIn/CheckIn|Inicio]] · [[GeboArt.Dev/Proyectos/CheckIn/Pendientes|Backlog Maestro]]

## 1. Objetivo
Estructurar y estandarizar el Régimen Disciplinario Progresivo ante impuntualidad reiterada e inasistencias injustificadas bajo el amparo de los Artículos 42, 47 y 88 (Ord. 11 y 12) del Código de Trabajo de la República Dominicana (Ley 16-92) `[Seguro]`. Resuelve el riesgo legal crítico patronal de despidos disciplinarios revocados por los tribunales laborales y la Suprema Corte de Justicia (SCJ) debido a la ausencia de prueba documental fehaciente de amonestaciones previas, salvaguardando a su vez el principio de inalterabilidad salarial que prohíbe taxativamente la imposición de multas o deducciones salariales punitivas bajo los Artículos 196 y 211 del CT `[Seguro]`. Beneficia a Encargados de Recursos Humanos, Gerentes de Sucursal, Asesores Legales Laborales y Colaboradores al transparentar las causales fácticas y el debido proceso sancionatorio `[Seguro]`.

## 2. Historias de Usuario

- **HU-01 (Detección y Sugerencia Asistida de Amonestación en Asistencia y Tardanzas)**: Como Encargado de Recursos Humanos o Administrador, quiero que el sistema detecte y sugiera automáticamente la emisión de una amonestación disciplinaria en `/admin/asistencia` y `/admin/reportes/tardanzas` cuando un colaborador acumule umbrales críticos de tardanzas (3 o más tardanzas en un período móvil de 30 días) o inasistencias injustificadas (2 o más ausencias en el mes o 2 días consecutivos sin justificación), para activar de forma oportuna y consistente el debido proceso patronal `[Seguro]`.
- **HU-02 (Modal Accesible de Emisión y Tipificación Disciplinaria Baseline)**: Como Encargado de RRHH o Supervisor Autorizado, quiero disponer de un modal interactivo accesible `<dialog>` que precargue el nivel de amonestación sugerido según el historial del empleado, liste las incidencias fácticas con fecha y hora exacta, y permita ajustar la redacción y los testigos patronales antes de emitir, para asegurar una formalización rigurosa y sin errores fácticos `[Seguro]`.
- **HU-03 (Generación y Compilación Vectorial de Amonestación Escrita en PDF Oficial)**: Como Encargado de RRHH y Representante Patronal, quiero generar y descargar un documento oficial en PDF tamaño Carta (Letter) con membrete, RNC institucional, tipificación jurídica expresa bajo Arts. 42 y 47 CT, relación cronológica fáctica de faltas, apercibimiento del Art. 88 Ord. 11/12 CT, casillas para firma del colaborador y casillas para 2 testigos patronales en caso de negativa de firma, para contar con sustento probatorio irrefutable en sede judicial o ministerial `[Seguro]`.
- **HU-04 (Expediente Disciplinario Inmutable del Colaborador en Ficha de Personal)**: Como Administrador o Auditor de Cumplimiento, quiero consultar el historial disciplinario inmutable en `/admin/colaboradores/[id]` (sección "Régimen Disciplinario") con detalle de nivel sancionatorio, fecha de emisión, estado de acuse (firmado / con testigos), documento PDF original y huella SHA-256, para evaluar la reincidencia objetiva del colaborador y respaldar decisiones de personal `[Seguro]`.
- **HU-05 (Comunicación Opcional de Constancia a la Dirección General de Trabajo - DGT)**: Como Encargado de RRHH y Abogado Laboral, quiero tener la opción de exportar una carta adicional de comunicación de la amonestación dirigida a la Dirección General de Trabajo (DGT / Ministerio de Trabajo) con casillas de recibido ministerial, para depositar constancia formal en el expediente del trabajador cuando la empresa decida robustecer la fe pública de la sanción previa al despido justificado `[Probable]`.

## 3. Criterios de Aceptación (Gherkin)

### HU-01: Detección y Sugerencia Asistida de Amonestación

```gherkin
Escenario: Detección automática por acumulación de 3 tardanzas en 30 días
  Dado que el colaborador "Juan Pérez" acumula 3 registros de tardanza no justificada en los últimos 30 días calendario
  Y no tiene amonestaciones previas activas registradas en los últimos 6 meses
  Cuando el Administrador o Encargado de RRHH visualiza "/admin/asistencia" o "/admin/reportes/tardanzas"
  Entonces la fila del colaborador exhibe una insignia de advertencia disciplinaria "Sugerir Amonestación"
  Y al interactuar con el indicador se muestra el tooltip: "3 tardanzas en 30 días acumuladas. Nivel sugerido: Primera Amonestación Escrita (Art. 42/47 CT)".

Escenario: Detección automática por ausencias injustificadas (Art. 88 Ord. 11 CT)
  Dado que el colaborador "María Gómez" registra 2 inasistencias consecutivas sin justificación aprobada o 2 ausencias en el mes calendario
  Cuando el usuario con rol "ADMIN" o "HR" accede a la auditoría de asistencia diaria en "/admin/asistencia"
  Entonces el sistema resalta el registro en rojo con la alerta "Falta Grave en Potencia (Art. 88 Ord. 11 CT)"
  Y habilita la acción directa "Emitir Amonestación Escrita" para dicho colaborador.

Escenario: Escalado progresivo de nivel sugerido ante reincidencia
  Dado que el colaborador ya cuenta con una "Primera Amonestación Escrita" registrada hace 45 días
  Cuando incurre en 3 nuevas tardanzas injustificadas dentro del período de evaluación
  Entonces el sistema sugiere automáticamente el siguiente escalón disciplinario: "Nivel 3: Segunda Amonestación Escrita (Advertencia Severa con Apercibimiento de Despido Justificado)".
```

### HU-02: Modal Accesible de Emisión y Tipificación Disciplinaria

```gherkin
Escenario: Apertura y precarga de datos en modal nativo Baseline
  Dado que el usuario pulsa "Emitir Amonestación" para un colaborador detectado
  Cuando el navegador renderiza el modal "<dialog>"
  Entonces el diálogo abre de manera accesible con foco atrapado y soporte de tecla "Escape"
  Y presenta precargados los siguientes campos:
    | Campo | Origen de Datos / Valor |
    | Colaborador | Nombre completo, Cédula JCE formateada y Puesto oficial |
    | Sucursal | Sucursal de adscripción y Departamento |
    | Nivel Disciplinario | Selector con 4 niveles (1: Amonestación Verbal con Constancia, 2: Primera Escrita, 3: Segunda Escrita, 4: Notificación Previa Art. 88) |
    | Faltas Fácticas | Grilla con checkboxes de las fechas, horas programadas, horas reales de marcaje y minutos de retraso o estatus de inasistencia |
    | Base Legal | Texto no editable citando "Arts. 42, 47 y 88 Ord. 11/12 del Código de Trabajo RD" |
    | Motivo / Descripción | Área de texto editable precargada con descripción estandarizada sin juicios injuriosos |
    | Testigos Patronales | 2 campos opcionales para Nombre y Cédula de testigos en caso de negativa a firmar |

Escenario: Validación obligatoria de al menos una falta fáctica asociada
  Dado que el usuario intenta emitir una amonestación sin seleccionar ninguna fecha de falta fáctica en la grilla
  Cuando pulsa el botón "Generar Amonestación"
  Entonces el sistema bloquea el envío con un mensaje accesible: "Debe asociar al menos una (1) fecha u ocurrencia fáctica comprobada para sustentar la amonestación".
```

### HU-03: Compilación Vectorial de Amonestación Escrita en PDF Oficial

```gherkin
Escenario: Estructura y especificaciones legales del PDF de Amonestación
  Dado que se confirma la emisión de una Amonestación Escrita
  Cuando el servidor compila el documento PDF vectorial
  Entonces el archivo se genera en 1 página tamaño Carta (Letter: 8.5 x 11 pulgadas) con orientación vertical
  Y el encabezado incluye: Razón Social, Nombre Comercial, RNC patronal y Dirección de la Sucursal
  Y el título destaca en mayúsculas: "COMUNICACIÓN DISCIPLINARIA — [NIVEL SELECCIONADO EN MAYÚSCULAS]"
  Y el cuerpo contiene la identificación legal del trabajador, la cita de los Arts. 42 y 47 CT y la tabla cronológica de las faltas
  Y se incluye la advertencia formal de que futuras reincidencias facultarán al empleador a ejercer el despido justificado bajo el Art. 88 del Código de Trabajo sin responsabilidad patronal
  Y contiene dos bloques de firma inferiores:
    | Bloque 1: Entrega y Recepción | Líneas para Firma del Representante Patronal y Firma de Recepción del Colaborador (con fecha y hora) |
    | Bloque 2: Constancia de Testigos por Negativa | Líneas para Firma, Nombre y Cédula de 2 Testigos Patronales que certifiquen: "El trabajador se negó a firmar la presente comunicación en la fecha indicada" |
  Y el pie de página incluye la huella criptográfica SHA-256 calculada sobre los metadatos y la fecha de expedición en hora legal dominicana (UTC-4).

Escenario: Prohibición absoluta de cláusulas de multa o descuento salarial
  Dado que se genera el texto del documento PDF
  Cuando se evalúa el contenido generado
  Entonces el documento NO contiene mención a descuentos salariales punitivos, multas económicas ni retenciones de sueldo no autorizadas por la Ley 16-92 (Arts. 196 y 211 CT)
  Y únicamente hace constar la no remuneración estricta de las horas o jornadas efectivamente no laboradas.
```

### HU-04: Expediente Disciplinario Inmutable en `/admin/colaboradores/[id]`

```gherkin
Escenario: Registro y visualización en la ficha del colaborador
  Dado que una amonestación fue emitida satisfactoriamente
  Cuando un usuario con rol "ADMIN" o "HR" accede a "/admin/colaboradores/[id]"
  Entonces la pestaña o sección "Régimen Disciplinario" muestra el registro ordenado cronológicamente
  Y lista: Fecha de emisión, Tipo/Nivel de sanción, Faltas imputadas (fechas/horas), Usuario emisor, Estado del acuse ("Pendiente de Firma", "Firmado por Colaborador", "Firmado con Testigos") y Botón de descarga del PDF original
  Y el registro queda protegido contra edición o borrado arbitrario (inmutabilidad probatoria).

Escenario: Actualización del estado de acuse con testigos patronales
  Dado un registro disciplinario con estado "Pendiente de Firma"
  Cuando el colaborador se niega a firmar el documento físico en la empresa
  Y el encargado de RRHH marca la opción "Notificado con Testigos" adjuntando o confirmando los datos de los dos testigos
  Entonces el estado del registro cambia a "Notificado con Testigos (Negativa de Firma)"
  Y el evento queda registrado de forma indeleble en el "AuditLog" del sistema.
```

### HU-05: Comunicación Opcional a la Dirección General de Trabajo (DGT)

```gherkin
Escenario: Descarga de carta complementaria para depósito en DGT
  Dado que se emite una Segunda Amonestación Escrita o Notificación Previa de Falta Grave
  Cuando el usuario activa el switch opcional "Generar copia para depósito en DGT / Ministerio de Trabajo"
  Entonces el sistema compila un PDF adicional titulado: "COMUNICACIÓN DE FALTA DISCIPLINARIA A LA DIRECCIÓN GENERAL DE TRABAJO (DGT)"
  Y dicho documento va dirigido formalmente al "Director General de Trabajo, Ministerio de Trabajo de la República Dominicana"
  Y contiene el espacio formal en la esquina superior derecha para el "Sello de Acuse de Recibo DGT / Representación Local de Trabajo".
```

## 4. Prioridad MoSCoW por Historia

| Historia | Descripción | Prioridad MoSCoW | Justificación de Negocio |
|---|---|:---:|---|
| **HU-01** | Detección automática por tardanzas (3 en 30 días) y ausencias (2 en mes / 2 consecutivas) | **Must Have** | Automatiza la vigilancia disciplinaria sin depender de revisiones manuales dispersas. |
| **HU-02** | Modal interactivo accesible `<dialog>` con precarga fáctica y selector de nivel | **Must Have** | Permite formalizar la amonestación en segundos garantizando el debido proceso y la tipificación legal. |
| **HU-03** | Generación de PDF oficial tamaño Carta con Arts. 42/47, casillas de firma, testigos y SHA-256 | **Must Have** | Formato documental indispensable exigido por la SCJ y juzgados de trabajo RD para validez probatoria. |
| **HU-04** | Registro inmutable en expediente del colaborador (`/admin/colaboradores/[id]`) y trazabilidad de acuse | **Must Have** | Evidencia acumulativa requerida para fundamentar un despido justificado bajo Art. 88 CT sin contingencias. |
| **HU-05** | Copia complementaria para depósito y sellado en DGT / Ministerio de Trabajo | **Should Have** | Eleva la fe pública patronal ante empleados conflictivos o reincidentes antes de desvinculación definitiva. |

## 5. Fuera de Alcance

- **Multas y Descuentos Salariales Disciplinarios**: El sistema NO ejecutará deducciones ni sanciones económicas sobre el salario del colaborador; los Artículos 196 y 211 del Código de Trabajo sancionan penal y civilmente las retenciones salariales punitivas no contempladas por la ley `[Seguro]`.
- **Firma Electrónica Avanzada Cualificada (PKI Ley 126-02)**: La iteración provee el documento imprimible para firma manuscrita y testigos presenciales; no integra certificados digitales criptográficos en esta etapa `[Seguro]`.
- **Integración Telemática por API con el Ministerio de Trabajo (SIRLA)**: El depósito de amonestaciones ante la DGT no cuenta con endpoint público oficial en SIRLA; se genera la comunicación física formal para depósito presencial `[Seguro]`.
- **Sanciones de Suspensión Laboral sin Goce de Salario**: No se contempla en este módulo la suspensión temporal de los efectos del contrato (Arts. 48 y sigs. CT), limitándose estrictamente al régimen de amonestaciones y advertencias previas `[Seguro]`.

## 6. Métricas de Éxito

1. **Apego Normativo Estricto (100%)**: Cero (0%) menciones de multas, retenciones indebidas o términos injuriosos en las plantillas y documentos generados `[Seguro]`.
2. **Eficiencia en Detección Disciplinaria**: Detección del 100% de colaboradores que superen los umbrales de 3 tardanzas en 30 días o 2 ausencias injustificadas en el período evaluado `[Seguro]`.
3. **Desempeño de Compilación Vectorial**: Generación y entrega del archivo PDF en $\le 800\text{ ms}$ en percentil 95 (p95) `[Seguro]`.
4. **Respaldo Probatorio Inmutable**: 100% de las amonestaciones emitidas cuentan con hash criptográfico SHA-256 y registro en `AuditLog` `[Seguro]`.
5. **Reducción de Tiempo Administrativo**: Disminución del tiempo de redacción y formalización de amonestaciones de 35 minutos manuales a $\le 60\text{ segundos}$ en 1 clic asistido `[Probable]`.

## 7. Preguntas Abiertas

1. **¿Qué período de caducidad interna debe tener una amonestación para efectos de reincidencia?** `[Probable]`: Si bien las acciones de despido bajo el Art. 88 caducan a los quince (15) días de la última falta (Art. 703 CT), la jurisprudencia de la SCJ admite amonestaciones de los últimos 6 a 12 meses como prueba de conducta reincidente. Se plantea un umbral por defecto de 6 meses para sugerir el escalado de nivel sancionatorio.
2. **¿Debe restringirse la emisión de amonestaciones exclusivamente al rol `ADMIN` y `HR`, o permitirse a supervisores de sucursal con rol `MANAGER`?** `[Especulando]`: Se propone que los `MANAGER` puedan generar borradores o solicitudes de amonestación, pero que la emisión y descarga del PDF oficial requiera ratificación de `HR` o `ADMIN` para evitar extralimitaciones de mando local.

---
Spec lista para aprobación del dueño.

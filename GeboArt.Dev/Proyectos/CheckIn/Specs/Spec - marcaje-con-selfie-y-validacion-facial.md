---
tags: [CheckIn, spec]
tipo: spec
proyecto: CheckIn
estado: borrador
fecha: 2026-11-08
---
# Spec - Marcaje con Selfie y Validación Facial Antisuplantación

Enlace al proyecto: [[GeboArt.Dev/Proyectos/CheckIn/CheckIn|CheckIn]]

## 1. Objetivo
Las pymes dominicanas sufren pérdidas por suplantación de identidad ("buddy punching") en registros móviles o remotos cuando el marcaje solo valida geolocalización [Seguro]. Esta funcionalidad exige la captura de una fotografía instantánea (selfie) del colaborador y su verificación biométrica facial con consentimiento legal (Ley 172-13 de Protección de Datos en República Dominicana), garantizando a directores de RRHH y gerentes de operaciones que la persona que registra la jornada laboral es física y efectivamente el colaborador contratado [Seguro].

## 2. Historias de usuario

| # | MoSCoW | Historia |
|---|---|---|
| H1 | Must | Como colaborador, quiero otorgar mi consentimiento formal e informado sobre el uso de mis datos biométricos antes del primer marcaje con cámara, para cumplir con el marco de privacidad de la Ley 172-13 en República Dominicana. |
| H2 | Must | Como colaborador, quiero capturar una selfie directamente desde la pantalla de marcaje al registrar una entrada o salida, para validar mi identidad de forma visual y auténtica ante la empresa. |
| H3 | Must | Como administrador de RRHH o supervisor, quiero visualizar la fotografía capturada junto al marcaje en el panel de revisión de asistencia, para verificar visualmente incidentes, discrepancias o sospechas de fraude. |
| H4 | Must | Como administrador de RRHH, quiero que el sistema compare automáticamente el rostro del marcaje contra la plantilla fotográfica de enrolamiento del empleado y clasifique el marcaje como Pendiente si el umbral de similitud es inferior al 80% o no detecta rostro humano, para evitar pagos por horas no trabajadas. |
| H5 | Should | Como colaborador, quiero recibir retroalimentación visual clara e inmediata si la iluminación es insuficiente o si la cámara no detecta un rostro centrado antes de enviar el marcaje, para evitar rechazos innecesarios. |
| H6 | Should | Como administrador de la empresa, quiero configurar si la captura de selfie es obligatoria, opcional o desactivada por sucursal o por colaborador (ej. empleados de campo vs personal de oficina), para adaptar la exigencia a cada contexto laboral. |
| H7 | Could | Como oficial de cumplimiento o auditor, quiero que las imágenes de selfie se purguen automáticamente después del periodo de retención configurado por la empresa (30, 60 o 90 días), conservando únicamente el historial de auditoría y resultado de validación, para reducir riesgos de almacenamiento de datos sensibles. |
| H8 | Won't | Detección activa de vivacidad compleja mediante micro-gestos en 3D (parpadeo guiado o giro cefálico en esta primera versión); re-enrolamiento facial masivo por importación de fotos de archivo; reconocimiento facial 1:N en modo quiosco sin identificación previa de PIN o código. |

## 3. Criterios de aceptación (Gherkin)

### H1. Consentimiento de datos biométricos (Ley 172-13) (Must)
```gherkin
Escenario: Colaborador sin consentimiento previo intenta marcar
  Dado que el empleado "1001" inicia sesión en el portal de marcaje
  Y su registro indica que no ha firmado el consentimiento biométrico ("biometricConsentAt" es nulo)
  Y la empresa tiene activada la política de verificación facial obligatoria
  Cuando el empleado accede a la interfaz de marcaje
  Entonces el sistema bloquea los botones de marcaje y presenta una modal informativa con los términos legales de la Ley 172-13
  Y exige pulsar "Acepto y autorizo el tratamiento de mis datos biométricos para control de asistencia"
  Y una vez aceptado, se almacena la fecha, hora exacta y versión del texto legal, desbloqueando el pad de marcaje

Escenario: Rechazo de consentimiento biométrico
  Dado que el empleado visualiza la pantalla de consentimiento biométrico
  Cuando pulsa "Rechazar"
  Entonces el sistema impide el registro con cámara
  Y notifica al colaborador que debe coordinar su esquema de marcaje con el departamento de RRHH
```

### H2. Captura de selfie en marcaje móvil/PWA (Must)
```gherkin
Escenario: Marcaje exitoso con captura de selfie
  Dado un empleado con consentimiento biométrico aprobado
  Y la empresa requiere selfie en la sucursal asignada
  Cuando pulsa el botón "Entrada" (CLOCK_IN)
  Entonces el sistema activa la cámara frontal del dispositivo
  Y muestra un marco guía ovalado para encuadre del rostro
  Y captura la imagen en un tiempo menor o igual a 1.5 segundos tras detectar el rostro encuadrado
  Y envía el marcaje incluyendo la imagen comprimida y las coordenadas GPS
  Y el sistema confirma: "Entrada registrada satisfactoriamente"

Escenario: Dispositivo sin cámara o permiso revocado
  Dado que el colaborador tiene bloqueado el acceso a la cámara en el navegador
  Cuando intenta registrar un marcaje
  Entonces el sistema muestra un mensaje de alerta: "Se requiere acceso a la cámara frontal para validar tu asistencia"
  Y no genera un marcaje ficticio ni permite saltar la validación si la regla de la empresa es mandatoria
```

### H3. Visualización y auditoría en panel de supervisión (Must)
```gherkin
Escenario: Supervisor revisa marcaje pendiente con alerta facial
  Dado un marcaje registrado con bandera "FACE_MISMATCH" o "LOW_CONFIDENCE"
  Cuando el supervisor o gestor de RRHH abre el detalle del marcaje en "/admin/aprobacion-marcajes"
  Entonces la vista presenta en paralelo:
    | Imagen de referencia de enrolamiento | Selfie capturada en el momento del marcaje |
  Y muestra el porcentaje numérico de coincidencia facial (ej. "Similitud: 64%")
  Y permite al supervisor pulsar "Aprobar marcaje" o "Rechazar ponche" con justificación escrita obligatoria (mínimo 5 caracteres)
```

### H4. Clasificación automática antifraude por puntaje de similitud (Must)
```gherkin
Escenario: Coincidencia facial superior al umbral mínimo
  Dado que la empresa establece un umbral de similitud facial del 80% (0.80)
  Cuando el motor de evaluación compara la selfie contra el patrón biométrico del empleado y obtiene un puntaje de 0.88 (88%)
  Y la geolocalización es válida dentro de la geocerca
  Entonces el marcaje se guarda con estado "APPROVED"
  Y no requiere intervención manual del gestor de RRHH

Escenario: Coincidencia facial insuficiente (sospecha de suplantación)
  Dado un marcaje recibido donde el puntaje de similitud facial es de 0.52 (52%)
  Cuando el sistema evalúa el marcaje
  Entonces el marcaje se guarda automáticamente con estado "PENDING"
  Y se asigna la bandera "FACE_MISMATCH"
  Y se emite una alerta en el KPI "Pendientes de aprobación" del Dashboard administrativo
```

### H5. Validación visual de entorno e iluminación (Should)
```gherkin
Escenario: Advertencia de baja luminosidad o rostro no detectado
  Dado que el colaborador se encuentra en un entorno oscuro o con contraluz severa
  Cuando el encuadre no detecta puntos biométricos clave
  Entonces la interfaz de la cámara presenta un indicador ámbar: "Iluminación insuficiente o rostro no detectado. Ubícate en un área iluminada"
  Y desactiva temporalmente el disparador hasta que el rostro sea visible en el óvalo
```

### H6. Política configurable por sucursal y empleado (Should)
```gherkin
Escenario: Empleado de campo con política diferenciada
  Dado un empleado marcado con "fieldWorker = true" en la base de datos
  Y la configuración de empresa exige selfie pero excluye restricción de geocerca física
  Cuando el empleado marca desde su móvil fuera de cualquier sucursal
  Entonces el marcaje captura la selfie y las coordenadas GPS
  Y si el rostro es validado con más del 80% de similitud, el marcaje queda "APPROVED" sin bandera de geocerca
```

### H7. Depuración automática por política de retención (Could)
```gherkin
Escenario: Purgado de imágenes de selfie cumplido el plazo legal
  Dado que la empresa tiene configurado "selfieRetentionDays = 90"
  Cuando se ejecuta el proceso periódico de limpieza de evidencias
  Entonces todas las imágenes de selfies asociadas a marcajes con más de 90 días de antigüedad son eliminadas físicamente del almacenamiento
  Y el registro del marcaje mantiene su estado, fecha, hora, bandera, revisor y porcentaje de coincidencia sin alteración
```

## 4. Prioridad MoSCoW por historia

- **Must**:
  - H1: Consentimiento informado de datos biométricos conforme a la Ley 172-13 [Seguro].
  - H2: Captura fluida de selfie móvil/PWA con encuadre guiado [Seguro].
  - H3: Comparativa visual foto enrolamiento vs selfie en panel de aprobación [Seguro].
  - H4: Evaluación automática de similitud y asignación de estado Pendiente / Aprobado según umbral del 80% [Seguro].
- **Should**:
  - H5: Asistente visual de encuadre e iluminación en cliente [Probable].
  - H6: Flexibilidad de configuración de obligatoriedad por sucursal y perfil de colaborador [Probable].
- **Could**:
  - H7: Purgado programado y retención configurable de imágenes para optimización de almacenamiento y cumplimiento normativo [Probable].
- **Won't**:
  - H8: Detección activa de liveness 3D mediante microgestos dinámicos; enrolamiento masivo externo; modo quiosco 1:N sin credenciales previas [Seguro].

## 5. Fuera de alcance
- No incluye compra ni provisión de hardware biométrico propietario dedicado.
- No incluye integración directa con el padrón electoral biométrico de la Junta Central Electoral (JCE).
- No incluye reconocimiento facial pasivo en video continuo o streaming de circuito cerrado (CCTV).
- No altera las fórmulas de cálculo de horas ordinarias, nocturnidad ni horas extras de la nómina.

## 6. Métricas de éxito
1. **Reducción a cero de marcajes suplantados**: 0 reclamos de supervisores por sospecha de marcajes realizados por terceros durante el periodo de prueba piloto [Probable].
2. **Tasa de falsos rechazos en condiciones óptimas**: Menor al 2.5% de marcajes legítimos enviados a estado Pendiente por variaciones tolerables de ángulo o luz [Probable].
3. **Tiempo de registro promedio por marcaje**: Menor a 4.0 segundos en redes móviles 4G dominicanas (desde que el empleado pulsa el tipo de marcaje hasta la confirmación en pantalla) [Probable].
4. **Tasa de adopción de consentimiento**: 100% de los colaboradores activos que registran marcaje cuentan con consentimiento biométrico documentado en base de datos antes de su primera captura [Seguro].

## 7. Preguntas abiertas
1. ¿Cuál es el proveedor o biblioteca de referencia para la extracción de vectores biométricos en cliente vs servidor que preserve la privacidad requerida por el dueño? [Especulando].
2. En caso de fallas de conexión prolongadas (marcajes offline), ¿la selfie debe comprimirse y almacenarse cifrada en el almacenamiento local del dispositivo (IndexedDB) hasta la sincronización, o se degrada temporalmente a marcaje sin foto con bandera obligatoria de auditoría? [Especulando].
3. ¿Se otorgará a los supervisores de sucursal la potestad de actualizar la fotografía de referencia de un empleado desde su teléfono, o esta facultad quedará estrictamente reservada a usuarios con rol ADMIN y HR? [Especulando].

---
Spec lista para aprobación del dueño.

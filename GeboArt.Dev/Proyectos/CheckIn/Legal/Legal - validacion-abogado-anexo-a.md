Tras revisar detalladamente la ficha técnica **«Legal - inventario-datos-novedades-para-abogado.pdf»** y contrastarla con el marco del **Código de Trabajo (Ley 16-92)**, el **Reglamento 258-93** y la **Ley 172-13 de Protección de Datos Personales**, se valida legalmente el anexo y el tratamiento del módulo de Novedades de terminación.

El diseño del sistema cumple rigurosamente con el principio de que **solo mide tiempo y registra hechos fácticos, sin aplicar deducciones salariales ni sanciones automáticas** (respetando los artículos 42, 132 y 201).

A continuación se presenta el dictamen legal y validación de cada figura requerida:

---

### 1. Validación de Novedades de Terminación

#### A. Fin de Contrato (Vencimiento de Término y Obra/Servicio)

- **Marco Legal**: Arts. 68 ordinal 2, 72 y 73 del Código de Trabajo.
- **Validación de campos**:
    - Es correcto solicitar la **fecha pactada de término** o la **descripción y fecha de conclusión de la obra**.
    - **Punto crítico validado**: La casilla de _«confirmación de que no continúa prestando servicios»_ es fundamental; si el trabajador continúa laborando con conocimiento del empleador, el contrato se convierte de pleno derecho en uno por **tiempo indefinido** desde el inicio de la relación laboral (Art. 73).
- **Calificación**: **Aprobado sin objeciones**.

#### B. Desahucio (Empleador y Trabajador)

- **Marco Legal**: Arts. 69 ordinal 1, 75 a 86, 232 y 392 del Código de Trabajo.
- **Validación de bloqueos legales preventivos**:
    - Es excelente y legalmente impecable que el sistema **bloquee el registro de desahucio patronal** si el empleado está en vacaciones, suspendido por causa inherente a su persona, con fuero sindical o en estado de embarazo/posparto de 3 meses. El desahucio en tales circunstancias es **radicalmente nulo** (Arts. 75 y 232).
- **Gestión de plazos**:
    - El cálculo de días de preaviso frente al mínimo legal (Art. 76) y el recordatorio de las **48 horas** para la comunicación formal al Departamento de Trabajo (Art. 77) aseguran la validez probatoria ante litigios.
- **Calificación**: **Aprobado con máxima conformidad jurídica**.

#### C. Dimisión del Trabajador

- **Marco Legal**: Arts. 69 ordinal 3 y 96 a 102 del Código de Trabajo.
- **Validación de campos**:
    - Se valida que el catálogo de motivos se limite taxativamente a los **14 ordinales del Art. 97**.
    - La captura de la fecha y hora de recepción y el aviso del cómputo de **48 horas para su comunicación al Departamento de Trabajo** (Art. 100) son correctos, ya que la falta de notificación oportuna hace que la dimisión se repute injustificada de pleno derecho.
- **Inmutabilidad de la causa**: El sistema bloquea modificaciones tras el depósito ministerial, lo cual resguarda la empresa frente a incidentes procesales (Art. 92 aplicable por analogía).
- **Calificación**: **Aprobado**.

#### D. Fallecimiento (Muerte del Trabajador)

- **Marco Legal**: Arts. 68 ordinal 3, 82 ordinal 2 y 212 del Código de Trabajo.
- **Minimización de datos**: Es correcto que el sistema **no solicite la causa médica del fallecimiento** (dato sensible innecesario), registrando únicamente la fecha de defunción.
- **Beneficiario legal**: Solicitar si existe un beneficiario formalmente designado o remitir al _«orden legal»_ se ajusta al Art. 82.2 y Art. 212, los cuales facultan el cobro de la asistencia económica y salarios pendientes a favor del cónyuge, hijos menores o ascendientes directos sin necesidad de agotar el juicio sucesoral de derecho común.
- **Calificación**: **Aprobado**.

---

### 2. Validación de Datos de Salud y Régimen de la Ley 172-13

El tratamiento diseñado en la ficha para los datos de salud cumple con los más altos estándares de privacidad y minimización exigidos por la Ley 172-13 sobre Protección de Datos Personales:

1. **Circunscripción taxativa**:
    - Los datos de salud quedan limitados a solo dos causales de terminación con asistencia económica: **incapacidad física o mental / inhabilitación** (Art. 82.2) y **enfermedad o ausencia justificada por un año** (Art. 82.3).
2. **Minimización estricta (Art. 6 Ley 172-13)**:
    - El sistema **no solicita ni almacena diagnósticos clínicos**, historiales médicos ni certificados adjuntos en esta etapa. Únicamente pide el tipo general y la referencia del soporte legal/médico.
    - La condición de maternidad/embarazo se captura solo como una bandera booleana (_sí / no_) con el único fin de activar las garantías de inamovilidad legal de los Arts. 75 y 232.
3. **Segregación de roles (_Need-to-know_)**:
    - Se aprueba que los datos de salud estén **restringidos exclusivamente a Gestión Humana**. Ocultar estos datos al Administrador de la empresa, supervisores y personal de soporte bajo la etiqueta de _«Terminación con datos reservados a Gestión Humana»_ cumple con el principio de finalidad y confidencialidad.
4. **Seguridad técnica**:
    - Cifrado en reposo específico para datos de salud (AES-256), inmutabilidad de los registros de auditoría y destrucción de la llave criptográfica al vencer el plazo de conservación.

---

### 3. Recomendaciones Legales a las Preguntas Abiertas de la Ficha

Para afinar la ficha y cerrar el ADR 020:

- **Cómputo de las 48 horas (Pregunta 3)**: Legalmente, el plazo de 48 horas de los artículos 77, 91 y 100 se computa en **horas naturales**; no obstante, si el vencimiento coincide con un día no laborable (domingo o feriado) o fuera del horario administrativo del Ministerio de Trabajo, **el plazo se prorroga hasta la primera hora hábil del día siguiente** conforme al derecho común y la jurisprudencia constitucional dominicana. La alerta preventiva que emite el software es adecuada.
- **Plazo de conservación de novedades (Pregunta 7)**:
    - Las acciones laborales ordinarias prescriben a los **tres meses** (Art. 703) y las de despido/desahucio a los **dos meses** (Art. 702).
    - Sin embargo, debido a las facultades de fiscalización de la **Seguridad Social (TSS, Ley 87-01)** y de la **DGII (Código Tributario)**, la propuesta de conservar el registro por **5 años** es la jurídicamente prudente y recomendada para fines probatorios.
- **Biometría facial tras 12 meses (Pregunta 5)**: **Aprobado**. Borrar la plantilla cifrada en lugar de solo inhabilitarla cumple a cabalidad con el principio de caducidad y minimización de la Ley 172-13.

---

### Conclusión

El anexo legal y el diseño funcional del módulo de Novedades de terminación quedan **plenamente validados y homologados** desde la perspectiva del Derecho Laboral dominicano y la Ley 172-13. El módulo puede ser autorizado para su paso a producción una vez completada la auditoría de código correspondiente.

---

⚖️ Si requieres que redactemos el texto exacto del **Formulario de Consentimiento Expreso de Datos Sensibles** bajo la Ley 172-13 para los trabajadores, indícalo y lo formulamos de inmediato.
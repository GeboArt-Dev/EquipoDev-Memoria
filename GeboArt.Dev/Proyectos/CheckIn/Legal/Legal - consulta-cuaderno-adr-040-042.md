---
tags: [CheckIn, legal]
fecha: 2026-12-10
fuente: Cuaderno NotebookLM «Código de Trabajo» (Ley 16-92, Reglamento 258-93, Ley 172-13 y notas del proyecto)
estado: orientación del cuaderno; pendiente de validación por el abogado
---

# Legal - Consulta al cuaderno sobre los ADR 040, 041 y 042

Proyecto: [[GeboArt.Dev/Proyectos/CheckIn/CheckIn]]. ADR afectados: [[GeboArt.Dev/Proyectos/CheckIn/ADR/ADR 040 - Marcaje Sin Conexion en el Quiosco|ADR 040]], [[GeboArt.Dev/Proyectos/CheckIn/ADR/ADR 041 - Alertas de Ausencia, Presentes en Vivo y Pase de Evacuacion|ADR 041]] y [[GeboArt.Dev/Proyectos/CheckIn/ADR/ADR 042 - Antifraude Reforzado del Marcaje|ADR 042]].

Consulta hecha el 2026-12-10 por pedido del dueño. El cuaderno es una herramienta de orientación: puede equivocarse y no sustituye al abogado. Cada respuesta indica qué resuelven las fuentes y qué no.

## Respuestas

### 1. Quiosco sin conexión: aceptación con código y PIN, gracia de 7 días y alcance del consentimiento (ADR 040, P-9)
- **Aceptar el aviso en el quiosco con código y PIN es válido** si antes se muestra la información del Art. 5.3 de la Ley 172-13 (finalidad, destinatarios, archivo, responsable y derechos). El consentimiento tiene que ser expreso y destacado (Art. 5.4: «por escrito o por otro medio que permita que se le equipare»).
- **Gracia de 7 días: ninguna norma la regula.** Mientras el colaborador no acepte, no se puede tratar nada que dependa del consentimiento (selfie ni biometría). Solo cabe la marca básica necesaria para la relación laboral, con código y PIN, al amparo del Art. 27.4. **Efecto en el ADR:** durante la gracia, el quiosco sin conexión no debe guardar la selfie de quien no ha aceptado.
- **El consentimiento actual no cubre con claridad la cola cifrada de 7 días.** Las fuentes no tienen el texto vigente. Guardar es tratamiento (Art. 6.21) y amplía el alcance frente al envío inmediato. **Lo prudente** es actualizar el aviso, informar expresamente del almacenamiento temporal cifrado y pedir una nueva aceptación versionada.
- **Obligación laboral añadida:** todo sistema de control personal debe respetar la dignidad del trabajador (Art. 43 CT). Además, se comunica por escrito al Departamento de Trabajo dentro de los 30 días de empezar a aplicarlo (Art. 6 del Reglamento 258-93).

### 2. Hash perceptual de la selfie (ADR 042)
- **No es dato sensible.** La lista del Art. 6.8 y 6.31 es cerrada y no incluye biometría ni fotos.
- **La Ley 172-13 no define «dato biométrico».** El hash vinculado a un colaborador **es dato personal** (Art. 6.9 y 6.16). Solo deja de serlo si se disocia (Art. 6.17 y 27.9).
- **Puede guardarse sin cifrado de columna.** La ley no exige cifrado concreto; pide medidas de seguridad adecuadas (Art. 5.5, 13.2 y 42). Bastan el cifrado de disco, el aislamiento por empresa (RLS) y el control por rol.

### 3. Alertas antifraude tras retirar el consentimiento (ADR 042)
- La ley no regula con carácter general la revocación en bases privadas.
- **Las alertas ya generadas pueden conservarse, bloqueadas.** Se cesa el tratamiento biométrico futuro y se borra la plantilla.
- El Art. 15 manda bloquear los datos durante el plazo de prescripción y suprimirlos después. El Art. 8 y el 15 impiden suprimir lo que deba conservarse por obligación legal o por derechos de terceros.
- **Plazo:**
  - Prescripción laboral: 1 mes para horas extras (Art. 701), 2 meses para despido, dimisión y prestaciones (Art. 702) y 3 meses para las demás acciones (Art. 703), todos contados tras la terminación.
  - Las notas del proyecto adoptan 5 años tras la terminación cuando la alerta sustenta una medida disciplinaria o un litigio.

### 4. Plazos de conservación (ADR 041 y 042)
- **Ninguna norma fija plazos para estas alertas.**
- **Antifraude confirmadas, 5 años: adecuado.** Contar los 5 años desde la terminación cuando la alerta sostuvo una medida del Art. 42 o un despido del Art. 88. Si el colaborador sigue activo, el plazo no debe vencer antes de la prescripción posterior a la terminación.
- **Antifraude descartadas, 12 meses: adecuado** (finalidad y minimización: Art. 5.8 y 15).
- **Alertas de ausencia, 12 meses: adecuado, con una salvedad.** Hay que separarlas de dos registros que se conservan más tiempo, hasta la terminación más 5 años:
  - el registro de horas e interrupciones del Art. 161 CT;
  - las faltas o amonestaciones que imponga Gestión Humana en el expediente (Art. 42).

### 5. Pase de lista de evacuación sin borrado (ADR 041, Q-4/Q-5)
- **No es compatible conservarlo para siempre de forma identificable** (Art. 15 y 5.8). No hay plazo específico.
- **Recomendación:** conservar el registro identificable **5 años**, o 5 años tras la terminación si hubo accidente o incidente (Arts. 725-727 CT), y después **suprimirlo o disociarlo**.
- Las estadísticas disociadas se pueden guardar sin plazo (Art. 6.17, 27.9 y 72).
- Referencias:
  - la acción pública por infracciones de seguridad e higiene prescribe al año (Art. 720 y 724 CT);
  - el Libro de Visitas agotado se guarda 5 años (Art. 89 del Reglamento 258-93).
- **Efecto en el ADR 041:** cambiar «nunca se borra» por retención de 5 años con disociación.

### 6. Bloquear el marcaje móvil a quien rechaza el aviso (ADR 042)
- **Base legal:**
  - sin consentimiento, el tratamiento biométrico es ilícito (Art. 5.4), así que bloquear ese canal lo evita;
  - el empleador puede dirigir el uso de la plataforma, pero la biometría mantiene su régimen propio;
  - el canal alternativo sin biometría cumple el Art. 161 CT y la libertad probatoria (Principio IX y Arts. 16 y 541).
- **Riesgos:**
  - Dignidad y control personal: Art. 43 CT y Art. 6 del Reglamento 258-93, con criterios objetivos. El quiosco alternativo no debe capturar selfie sin consentimiento.
  - Trato desigual: hay riesgo si el bloqueo impone una carga desproporcionada, por ejemplo al personal de campo sin quiosco cerca (Principio VII).
  - No penalización: si no puede marcar, nunca debe haber descuento ni sanción automática (Arts. 42, 46.7 y 201; invariantes I-NP del ADR 020).
- Ninguna norma regula expresamente el bloqueo selectivo del canal móvil.

### 7. Vista de presentes y registro de evacuación frente al consentimiento actual (ADR 041)
- Las fuentes no tienen el texto del consentimiento vigente (ADR 014).
- **Vista en vivo:** se apoya en la ejecución del contrato (Art. 27.4; Arts. 39, 43 y 161 CT). Si el aviso no dice que los supervisores verán la presencia en tiempo real, **hay que actualizar el aviso** (Art. 5.3: finalidad y destinatarios). La vista se limita a la sucursal o al ámbito del supervisor.
- **Registro de evacuación:** se apoya en obligación legal y en la ejecución del contrato (Art. 27.2 y 27.4), en relación con los deberes de seguridad (Principio XII y Arts. 44.5 y 46.3 CT). **Aun así, se informa como finalidad nueva** (Art. 5.3 y 5.8).

### 8. El registro de evacuación como prueba de seguridad y salud (ADR 041)
- **El Reglamento 522-06 no está en el cuaderno.** No se pudo contrastar.
- **Sirve como prueba complementaria:** hay libertad probatoria (Art. 541 CT) y los inspectores pueden examinar registros (Art. 434.2 CT y Convenio 81 OIT).
- **No sustituye** las actas del Comité Mixto, los programas preventivos ni los registros de capacitación.
- Normas relacionadas en las fuentes: Art. 46.1, 46.3 y 46.4; Art. 44.3 a 44.5; Art. 720; Art. 436 CT; Art. 7 del Reglamento 258-93; Convenio 167 OIT (evacuación, Arts. 12.2, 29.1.3 y 31).

## Consecuencias para el proyecto

**Aviso de privacidad (versión 2027.1)**
- Integrar en un único aviso versionado la cola cifrada de 7 días del quiosco, la vista de presentes en vivo, el registro de evacuación y el hash perceptual.
- El aviso pasa por el abogado antes de activar los flags. La compuerta `CONSENT_VERSIONS_COVERING_KIOSK_OFFLINE` sigue vacía hasta entonces.

**ADR 040 (gracia de 7 días)**
- El quiosco sin conexión no guarda la selfie de quien todavía no ha aceptado el aviso.
- Hay que confirmarlo con el architect antes de la oleada 2.

**ADR 041 (retención)**
- El pase de lista de evacuación pasa de «nunca se borra» a 5 años y luego se disocia (o 5 años tras la terminación si hubo un incidente).
- Las alertas de ausencia se conservan 12 meses, separadas del registro del Art. 161.

**ADR 042 (alertas antifraude)**
- Confirmadas: 5 años, contados desde la terminación si sustentaron una medida disciplinaria.
- Descartadas: 12 meses.
- Se conservan bloqueadas aunque el colaborador retire el consentimiento.
- El hash perceptual va sin cifrado de columna.

**Bloqueo del marcaje móvil a quien rechaza el aviso**
- Se puede bloquear siempre que quede un canal alternativo sin biometría y nunca haya sanción automática.
- Hay que revisar el caso del personal de campo.

**Comunicación al Departamento de Trabajo**
- Comunicar los nuevos controles por escrito en los 30 días siguientes a su aplicación (Art. 6 del Reglamento 258-93). Lo hace el dueño o RRHH.

**Para el abogado**
- Validar el texto del aviso.
- Confirmar el criterio de la gracia de 7 días.
- Contrastar el registro de evacuación con el Reglamento 522-06.

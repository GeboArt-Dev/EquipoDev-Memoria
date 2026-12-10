---
tags: [CheckIn, aprendizaje, legal]
fecha: 2026-12-09
fuente: Cuaderno NotebookLM «Código de Trabajo» (https://notebook.google.com/notebook/465d0730-7990-44fe-b620-65bc2b033321) con la fuente oficial «Ley No. 172-13 Protección de los Datos.pdf», publicada por la Superintendencia de Bancos; consulta del orquestador del 2026-12-09. El dueño decide (2026-12-09) que la validación legal se mantiene en el cuaderno por ahora.
---
# Aprendizaje - Ley 172-13 de protección de datos aplicada a CheckIn

Proyecto: [[GeboArt.Dev/Proyectos/CheckIn/CheckIn]]. Resuelve los puntos L1-L10 del [[GeboArt.Dev/Proyectos/CheckIn/ADR/ADR 038 - Motor de Validacion Facial Real y Prueba de Vida|ADR 038]] y la privacidad de salud del [[GeboArt.Dev/Proyectos/CheckIn/ADR/ADR 039 - Solicitudes de Permiso y Avisos de Emergencia|ADR 039]].

> Las respuestas las da la IA del cuaderno y cita los artículos. Hay que verificarlas contra el texto oficial.

## 1. Datos sensibles (L1)
- **Salud: sí es dato sensible** y especialmente protegido (Art. 6, numerales 8, 10 y 31).
  - Requiere **consentimiento expreso y por escrito** (Art. 76).
  - Nadie puede ser obligado a dar datos sensibles (Art. 75).
  - Esto aplica a los justificantes médicos y a la maternidad (#25c).
- **Biometría: la ley no la incluye entre los datos sensibles.** La foto, las selfies y el vector sí son datos personales (Art. 6, numerales 9 y 16).
  - Decisión prudente que se mantiene: tratarlos con consentimiento expreso y versionado.
- **Antes de recabar datos hay que informar** (Art. 5.3): la finalidad, los destinatarios, la existencia del archivo, el responsable y su domicilio, y los derechos del titular.
- **Código de Trabajo, Art. 43, y Reglamento 258-93, Art. 6:** los controles personales del empleador deben ser discretos, objetivos y respetar la dignidad del trabajador. **Hay que comunicarlos por escrito al Departamento de Trabajo dentro de los 30 días** de empezar a aplicarlos. Es una obligación de cada empresa cliente; CheckIn puede ayudarle con una plantilla.

## 2. Transferencia internacional (L2)
- Alojar los datos en EE. UU. **es una transferencia internacional** (Art. 6.20).
- **Basta el consentimiento libre y consciente del titular** (Art. 80.1). También valen la ejecución del contrato (Art. 80.6) y los tratados (Art. 80.4).
- **No hay obligación de residencia en RD.** Tampoco se exige un nivel adecuado de protección en el país de destino ni autorización previa.

## 3. Consentimiento (L5)
- Debe ser libre, expreso y consciente, **por escrito o por un medio equiparable**, y figurar destacado (Arts. 5.4 y 6.7).
- **Excepción laboral:** los datos necesarios para cumplir la relación laboral no requieren consentimiento (Art. 27.4). Sí lo requieren la salud (Art. 76) y, por prudencia, la biometría.
- **La ley no regula la revocación en general.** El titular puede oponerse, pedir la cancelación o la supresión (Arts. 8, 14 y 17).
- Como nadie puede ser obligado a dar datos sensibles (Art. 75), se mantiene el método alternativo para quien no consiente (Spec #25b H5).

## 4. Conservación y supresión (L3, L4 y Q-10 del ADR 039)
- **Los datos deben ser adecuados, pertinentes y no excesivos** (Art. 5.8).
- **Cancelación y bloqueo** (Art. 15): los datos se conservan bloqueados durante el plazo de prescripción de las responsabilidades y después se suprimen.
- **La ley no fija plazos en años.** Se usa la prescripción laboral (Arts. 701-704 CT) más el criterio prudencial de 5 años desde la terminación del contrato.

## 5. Derechos del titular
- **Acceso:** 5 días hábiles (Arts. 10 y 12).
- **Rectificación, actualización o supresión:** 10 días hábiles, gratis (Art. 8). Si se cedieron los datos, se avisa al cesionario en 5 días hábiles.
- **Acción judicial de hábeas data** (Arts. 17-24).
- **Implicación para CheckIn:** hace falta un flujo de solicitudes del titular que controle estos plazos.

## 6. Encargado del tratamiento (L7)
- **El encargado tiene deberes directos:** seguridad (Art. 5.5) y secreto (Art. 5.6).
- **La ley no exige un contenido mínimo para el contrato** con el encargado. Por buena práctica conviene firmar un DPA con Supabase, Netlify y el host del contenedor.

## 7. Seguridad y brechas (L8)
- **Medidas técnicas y organizativas obligatorias** (Arts. 5.5 y 42).
- **Manual interno de políticas** (Art. 13.5).
- **Acceso solo a quien tenga derecho** (Art. 13.6).
- **Notificación de brechas:** la ley no la regula. No hay plazo ni obligación legal de notificar. Por buena práctica se mantiene un protocolo interno.

## 8. Decisiones automatizadas (L6)
- **La ley no las regula.**
- El Código de Trabajo solo permite amonestación y anotación como sanciones (Art. 42) y prohíbe los descuentos no autorizados (Arts. 132 y 201).
- Por eso es correcto el modelo actual: la marca queda PENDING, la revisa una persona y no tiene efecto en el salario.

## 9. Autoridad y registro
- **No hay autoridad de control** para las bases de datos privadas no crediticias. La protección se reclama por hábeas data ante los tribunales.
- **No hay un registro obligatorio** de bases de datos fuera de las de información crediticia.

## 10. Sanciones
- **Daños y perjuicios** por la vía civil (Art. 16).
- **Acceso ilegítimo o revelación de datos:** multa de 10 a 50 salarios mínimos (Art. 84).
- **Infracción general de la ley:** prisión de 6 meses a 2 años y multa de 100 a 150 salarios mínimos (Art. 88).

## Pendientes derivados
- **L9:** para el piloto con voluntarios, consentimiento escrito, por el Art. 5.4.
- **L10:** redactar el nuevo texto de consentimiento. El cuaderno se ofreció a hacer el borrador para tres usos: vector facial, selfies y justificantes médicos.
- **Plantilla de comunicación al Departamento de Trabajo** (Art. 43 CT y Art. 6 del Reglamento) para los clientes.
- **Flujo de derechos del titular** con plazos de 5 y 10 días hábiles.
- **DPA** con los proveedores.

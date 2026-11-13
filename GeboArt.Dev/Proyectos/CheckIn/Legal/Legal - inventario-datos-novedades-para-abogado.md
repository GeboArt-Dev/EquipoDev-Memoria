---
tipo: legal
proyecto: CheckIn
estado: enviado-para-revision
fecha: 2026-11-11
autor: architect
destinatario: abogado laboral
tags: [checkin, legal]
---

# Ficha para el abogado laboral: datos del módulo de Novedades de terminación (CheckIn)

Proyecto: [[GeboArt.Dev/Proyectos/CheckIn/CheckIn|Inicio CheckIn]] · Diseño técnico de referencia: [[GeboArt.Dev/Proyectos/CheckIn/ADR/ADR 020 - Etapa 3A Novedades de Terminacion, Contratos Versionados y Desactivacion de Sucursales|ADR 020]] · Catálogo de causas: Anexo A de la [[GeboArt.Dev/Proyectos/CheckIn/Specs/Spec - etapa-3-multiempresa-notificaciones-novedades-contratos-sucursales|Spec Etapa 3]]

> **Para qué sirve esta ficha.** Responde a sus dos preguntas: (1) qué datos recoge el módulo de Novedades y (2) en qué jurisdicción opera. Está escrita para un abogado, no para un técnico. Donde ponemos "propuesta" o "a confirmar", necesitamos su criterio. No es asesoría legal: es la descripción de lo que hace el sistema para que usted la valide.

---

## 1. Qué es el módulo, en pocas palabras

CheckIn es un sistema de control de asistencia, turnos y nómina preliminar para empresas en la República Dominicana. El módulo de **Novedades de terminación** es el único lugar del sistema donde se registra el fin de una relación laboral (renuncia, despido, desahucio, fin de contrato, fallecimiento, etc.).

Lo que el módulo **hace**:
- deja constancia de la terminación, su fecha y su causa legal;
- deja de aceptar marcajes del trabajador después de esa fecha;
- incluye en la última nómina los días trabajados;
- recuerda los plazos legales (por ejemplo, las 48 horas para comunicar un despido).

Lo que el módulo **no hace**:
- no calcula prestaciones (preaviso, cesantía, vacaciones, salario de Navidad);
- no redacta cartas;
- no envía nada al Ministerio de Trabajo;
- **no aplica multas ni descuentos**;
- no toma decisiones disciplinarias por su cuenta.

Hoy el módulo está **apagado en producción**. Solo se activará cuando usted valide el anexo legal y una auditoría interna del código confirme que el sistema solo mide tiempo.

---

## 2. Jurisdicción y normas aplicables

- **Jurisdicción:** República Dominicana. Todas las empresas usuarias operan en el país, con la hora oficial de Santo Domingo.
- **Normas que tomamos como marco** (a confirmar por usted si falta alguna):
  - **Código de Trabajo, Ley 16-92.** Terminación del contrato (Arts. 68 a 102), desahucio (Arts. 75 a 86), despido (Arts. 87 a 95), dimisión (Arts. 96 a 102), salario (Arts. 192 y siguientes) y los Arts. 42, 132 y 201 que usted citó sobre sanciones y descuentos.
  - **Reglamento 258-93** para la aplicación del Código de Trabajo.
  - **Ley 172-13** sobre protección integral de los datos personales. Aplica a los datos de salud, a la biometría facial que el sistema ya usa con consentimiento y al derecho de acceso del trabajador.
- **Reforma del Código de Trabajo:** a la fecha de esta ficha **no está promulgada**. El sistema guarda con cada registro la versión del catálogo legal que se usó, para poder adaptarse si cambia la ley sin alterar los registros anteriores.

---

## 3. Datos que se registran en toda Novedad (todos los tipos)

| Dato | Para qué se usa | ¿Es sensible? |
|---|---|---|
| Trabajador (nombre, código interno y cédula, que ya constan en su ficha) | Identificar a quién afecta | Dato personal ordinario |
| Número de la Novedad (por ejemplo, N-0057) | Referencia interna y orden | No |
| Tipo de terminación (lista cerrada, sección 4) | Clasificar la causa legal | Depende del tipo: dos tipos revelan datos de salud (sección 6) |
| Fecha efectiva (el último día de la relación laboral) | Desde el día siguiente se rechazan los marcajes y se cierra el horario | No |
| Quién inicia: empleador, trabajador, ambos o no aplica | Clasificación legal. El sistema lo fija solo cuando es obvio (en un despido, el empleador) | No |
| Nota obligatoria (de 5 a 500 caracteres) | Explicación libre del responsable | Puede serlo si alguien escribe de más. El sistema avisa "no escribas diagnósticos" |
| Sucursal del trabajador en esa fecha | Reportes por sucursal | No |
| Usuario que la registró, con fecha y hora | Trazabilidad y responsabilidad | No |
| Estado: Vigente, Anulada o Sin efecto | Una Novedad se puede anular solo antes de su depósito ante el Ministerio de Trabajo o dentro de las 48 horas desde que se registró | No |
| Si se anuló: quién la anuló, cuándo y por qué (nota obligatoria) | Trazabilidad | No |
| Versión del catálogo legal usado | Saber con qué reglas se registró | No |

**Datos de comunicación al Ministerio de Trabajo** (solo en desahucio del empleador, despido y dimisión):

| Dato | Para qué se usa |
|---|---|
| Fecha y hora de la comunicación al trabajador (o de recepción, en la dimisión) | Base para calcular el plazo |
| Fecha límite de la comunicación (base + 48 horas naturales; se avisa si vence en un día no laborable) | Recordatorio del plazo (Arts. 77, 91 y 100) |
| Fecha y hora del depósito ante el Ministerio de Trabajo | Constancia; a partir de ahí la causa no se puede modificar (Art. 92) |
| Referencia del documento (texto de hasta 120 caracteres, por ejemplo un número de expediente) | Localizar el papel físico. **No es un archivo adjunto** |

---

## 4. Datos específicos según el tipo de terminación

| Tipo | Artículos | Datos que se piden | Clasificación del dato |
|---|---|---|---|
| Mutuo consentimiento | 68.1 y 71 | Fecha del acuerdo; ante quién se formalizó (Departamento o Ministerio de Trabajo, o Notario); referencia del acta | Ordinario |
| Conclusión de la obra o servicio | 68.2 y 72 | Descripción de la obra; fecha de conclusión | Ordinario |
| Vencimiento del término | 68.2 y 73 | Fecha de término pactada (tomada del contrato); confirmación de que no continúa | Ordinario |
| Caso fortuito o fuerza mayor | 74 | Descripción y fecha | Ordinario |
| Cierre o reducción definitiva de personal | 82.4 y 56 | Motivo; número y fecha de la autorización del Departamento de Trabajo | Ordinario |
| Desahucio del empleador | 69.1 y 75 a 86 | Fecha de la notificación escrita; días de preaviso otorgados frente al mínimo legal; preaviso trabajado o pagado; **declaración (sí o no)** de si el trabajador está de vacaciones, suspendido, embarazada o en los 3 meses posteriores al parto, o con fuero sindical. Si alguna es "sí", el sistema **no permite** registrarlo | Contiene un dato sensible en forma de **sí o no** (embarazo o posparto). No se pide ningún documento |
| Desahucio del trabajador (renuncia) | 69.1, 75 y 76 | Fecha de recepción; días de preaviso que dio el trabajador | Ordinario |
| Despido | 69.2 y 87 a 95 | **Causa del Art. 88** (uno de los 19 ordinales); fecha en que se conoció la falta (aviso de caducidad a los 15 días, Art. 90); fecha y hora del despido; **declaración (sí o no)** de embarazo o posparto (6 meses) o fuero sindical; si aplica, la autorización previa (autoridad, número y fecha) | **Disciplinario.** El embarazo es un dato sensible en forma de sí o no |
| Dimisión | 69.3 y 96 a 102 | **Causa del Art. 97** (uno de los 14 ordinales); fecha y hora de recepción; si se presentó ante la autoridad | **Disciplinario** (se refiere a faltas atribuidas al empleador) |
| Muerte del trabajador | 68.3, 82.2 y 212 | Fecha de defunción; beneficiario designado (nombre) o "orden legal". **No se pide la causa de la muerte** | Ordinario. El nombre del beneficiario es un dato personal de un tercero |
| Incapacidad física o mental, o inhabilitación | 82.2 | Tipo (física, mental o inhabilitación); fecha; referencia del soporte (texto breve, **sin diagnóstico**) | **Dato de salud** (sección 6) |
| Enfermedad o ausencia justificada por un año | 82.3 | Primer día de ausencia (el sistema calcula la fecha en que se cumple el año) | **Dato de salud** (sección 6) |
| Muerte o incapacidad del empleador con fin de la empresa | 82.1 | Fecha; constancia de terminación | Ordinario (se refiere al empleador persona física) |
| Baja previa sin causa registrada | — | Solo para las bajas hechas antes de este módulo: fecha estimada y origen del dato | Ordinario |
| Baja sin causa clasificada (*propuesta, pendiente de aprobación del dueño*) | — | Solo fecha y nota. Se usaría **mientras el módulo esté apagado**, para poder cerrar la relación laboral en el sistema sin recoger causas legales todavía no validadas. Se podría clasificar una sola vez cuando se active el módulo | Ordinario |

**Lo que el módulo NO recoge en ningún caso:**
- archivos adjuntos (cartas, certificados médicos, actas): en esta etapa no se puede subir ningún archivo;
- diagnósticos, historiales clínicos ni la causa de una muerte;
- montos de prestaciones, multas ni descuentos;
- licencias o incapacidades temporales que no terminan la relación laboral (quedan para otra etapa; ver la sección 9).

---

## 5. Otros datos que el módulo modifica al registrar una terminación

- **Marcajes:** desde el día siguiente a la fecha efectiva se rechazan. Los que ya existían con fecha posterior quedan "pendientes de revisión", y nunca se borran.
- **Turnos futuros:** se retiran, pero se guarda una copia para poder restaurarlos si la Novedad se anula.
- **Dispositivos personales autorizados para marcar:** se revocan.
- **Biometría facial** (ya existente, con consentimiento según la Ley 172-13):
  - si el trabajador reingresa antes de 12 meses y su consentimiento sigue vigente, se conserva;
  - si no, **se borra** la plantilla facial cifrada y se le pide un consentimiento nuevo.
  - Preferimos borrar a "inhabilitar" por minimización de datos. Le pedimos que lo confirme.
- **Nómina:** el trabajador se incluye en la nómina del periodo en que termina, por los días que trabajó.

---

## 6. Datos médicos y disciplinarios: cómo se tratan

**Datos de salud** (Ley 172-13). Solo dos tipos de terminación los contienen: "incapacidad física o mental, o inhabilitación" y "enfermedad o ausencia justificada por un año".
- Solo los puede registrar y ver el rol de **Gestión Humana**.
- **No** los ve el administrador de la empresa, ni el supervisor, ni el personal técnico de la plataforma (está pendiente la confirmación del dueño; ver la pregunta 6 de la sección 10).
- Para los demás roles, la terminación aparece como "Terminación (datos reservados a Gestión Humana)", solo con su fecha, porque el resto del sistema necesita saber que la relación terminó.
- El tipo de incapacidad, la referencia del soporte y la fecha de la primera ausencia se guardan **cifrados**.
- El historial de auditoría registra que hubo una terminación "reservada", pero no su tipo ni su detalle.
- La declaración de embarazo o posparto en el desahucio y el despido es un **sí o no** que solo sirve para impedir un registro que la ley no permite. No se guarda ningún documento.

**Datos disciplinarios** (causas de despido, Art. 88, y de dimisión, Art. 97):
- los ven el administrador de la empresa y Gestión Humana;
- el supervisor solo ve el tipo y la fecha, sin la causa ni la nota.

**Garantía de no penalización** (requisito que usted fijó y que el sistema incorpora como regla de diseño):
- el sistema **no calcula, sugiere ni aplica** descuentos, multas ni multiplicadores por tardanzas o faltas;
- una falta sin justificar se registra como **0 horas laboradas**, y la nómina paga el tiempo servido;
- las tardanzas se miden en minutos, solo a título informativo;
- el sistema **nunca** propone ni registra un despido a partir de las faltas: toda terminación la registra una persona.
- Encontramos que la nómina actual sí proponía un descuento automático por tardanza. Su eliminación forma parte de esta etapa y es una condición para activar el módulo.

---

## 7. Quién ve qué (por rol)

| Dato | Gestión Humana | Administrador de la empresa | Supervisor de sucursal | Personal técnico de la plataforma | Trabajador afectado |
|---|---|---|---|---|---|
| Existencia de la terminación y fecha efectiva | Sí | Sí | Sí, solo de su sucursal | Solo para soporte técnico (a confirmar) | No la ve en el sistema en esta etapa; recibe las comunicaciones por las vías legales |
| Tipo de terminación (tipos ordinarios) | Sí | Sí | Sí | Igual que arriba | No |
| Causa del despido o la dimisión (Arts. 88 y 97) y nota | Sí | Sí | **No** | Igual que arriba | No |
| Datos de comunicación al Ministerio de Trabajo | Sí | Sí | No | Igual que arriba | No |
| Tipos con datos de salud y su detalle | **Sí (solo este rol)** | **No** (lo ve como "reservado") | **No** ("fin de relación laboral") | **No** | No |
| Reporte y exportación CSV de Novedades | Sí | Sí, con los datos de salud reservados | No | No | No |

Todos los permisos se comprueban en el servidor en cada consulta; ocultar un botón en la pantalla no basta. Cada empresa solo ve a sus propios trabajadores.

---

## 8. Plazo de conservación (propuesta a validar por usted)

| Información                                                 | Propuesta                                                                                                                                          | Razonamiento                                                                                                                                                                              |
| ----------------------------------------------------------- | -------------------------------------------------------------------------------------------------------------------------------------------------- | ----------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------- |
| Registro de la Novedad (todos los datos salvo los de salud) | Durante la relación laboral y **5 años** después de la fecha efectiva                                                                              | `[Especulando]` Cubre con margen la prescripción de las acciones laborales y los plazos de revisión tributaria y de la seguridad social. **Necesitamos que usted fije el plazo correcto** |
| Datos de salud cifrados                                     | El plazo mínimo que usted indique. Después, se destruye la clave del dato (queda ilegible) y se conserva solo "terminación reservada" con su fecha | Minimización (Ley 172-13)                                                                                                                                                                 |
| Historial de auditoría                                      | El mismo plazo que la Novedad                                                                                                                      | Prueba de quién hizo qué y cuándo                                                                                                                                                         |
| Plantilla biométrica de un trabajador que salió             | Se borra si no reingresa en 12 meses (o antes, si revoca el consentimiento)                                                                        | Ya aplicado según la Ley 172-13; le pedimos que lo confirme                                                                                                                               |

Hoy el sistema **no borra nada automáticamente**. Cuando usted fije los plazos, se programará la depuración.

---

## 9. Medidas de seguridad

- **Separación por empresa:** cada empresa solo accede a sus datos, con un control a nivel de base de datos.
- **Acceso por rol**, comprobado en el servidor en cada operación (sección 7).
- **Cifrado:**
  - los datos de salud se cifran de forma individual (AES-256);
  - todo viaja cifrado por internet (HTTPS);
  - `[Probable]` la base de datos del proveedor (Supabase) está cifrada en disco.
- **Trazabilidad:** cada alta, cambio o anulación queda registrada con su usuario, fecha y nota obligatoria. Los registros de auditoría no se pueden modificar.
- **Inmutabilidad:**
  - una terminación registrada no se edita (para corregirla hay que anularla y registrarla de nuevo, dentro de los plazos de anulación);
  - la causa del despido o la dimisión queda bloqueada después de comunicarla (Art. 92).
- **Minimización:** no se suben archivos, no se piden diagnósticos y la información sensible se pide como sí o no.
- **Exportaciones:** el CSV solo contiene las columnas necesarias y viene protegido contra la inyección de fórmulas en hojas de cálculo.
- **Secretos:** las claves y contraseñas nunca se guardan en el código ni en documentos.

---

## 10. Documentos que usted propuso y qué datos del sistema alimenta cada uno

| Documento propuesto | Para qué sirve (según su propuesta) | Datos del sistema que lo alimentan o que conviene mencionar |
|---|---|---|
| **Anexo de modificación de condiciones** | Formalizar que la empresa adopta CheckIn como herramienta de control de asistencia. **Por la decisión de ius variandi, su firma no condiciona el uso general de la plataforma** | Qué se mide (marcajes de entrada y salida, geolocalización al marcar, selfie y biometría facial si la empresa la activa), cómo se calcula el tiempo trabajado, que el sistema **no aplica multas ni descuentos** (las faltas cuentan como 0 horas y se paga el tiempo servido), el horario base asignado y sus cambios con fecha, y la modalidad del contrato (indefinido, por tiempo determinado o por obra) |
| **Cláusula suspensiva** | Que ciertos efectos (el módulo de Novedades) no se apliquen hasta que se cumpla una condición | Las dos condiciones de activación: su validación legal y la auditoría de no penalización. Mientras no se cumplan, el sistema solo registra "baja sin causa clasificada", sin causas ni plazos legales |
| **Anexo de privacidad y tratamiento de datos** (Ley 172-13) | Informar al trabajador y obtener su consentimiento donde haga falta | Los datos de las secciones 3 a 5; quién los ve (sección 7); los plazos de conservación (sección 8); las medidas de seguridad (sección 9); el consentimiento biométrico que ya existe (versionado y con fecha); el futuro consentimiento para datos de salud (sección 11); y los derechos de acceso, rectificación y cancelación |

---

## 11. Requisitos que usted fijó para una etapa futura (no incluidos en esta)

- **Adjuntos médicos** (licencias e incapacidades temporales):
  - solo los ven Gestión Humana y un futuro rol de médico ocupacional;
  - la **primera vez** que el trabajador sube una incapacidad, se le muestra una casilla de **consentimiento explícito para datos de salud**, con la versión del texto y la fecha guardadas;
  - los archivos se guardan cifrados y se sirven con enlaces temporales.
- **Alertas por faltas o tardanzas repetidas:**
  - solo un aviso o reporte para Gestión Humana, que decide por la vía del Art. 42 (amonestación escrita o anotación en el expediente);
  - **sin ninguna acción automática sobre el salario**;
  - necesita su propio documento de requisitos antes de diseñarse.

---

## 12. Preguntas abiertas para usted

1. ¿Están bien los 19 ordinales del Art. 88 y los 14 del Art. 97, tal como se transcribirán del texto oficial del Ministerio de Trabajo?
2. Plazos de comunicación de las causas sin responsabilidad (obra, término, fuerza mayor, cierre): ¿hay plazo legal? ¿Cuál es el procedimiento del Art. 56?
3. Cómputo de las 48 horas: ¿naturales, o se extienden si vencen en un día no laborable (TC/1695/25)? Hoy el sistema calcula 48 horas naturales y avisa si el plazo vence en fin de semana o feriado.
4. ¿Basta con registrar el embarazo o posparto y el fuero sindical como un sí o no, sin documento?
5. ¿Es correcto **borrar** (y no solo inhabilitar) la biometría facial de quien reingresa después de 12 meses?
6. ¿Puede el administrador de la empresa (normalmente su dueño) ver los tipos de terminación con datos de salud, o solo Gestión Humana? Hoy el diseño los reserva a Gestión Humana.
7. ¿Qué plazo de conservación corresponde a las Novedades, a los datos de salud y a la auditoría (sección 8)?
8. ¿Debe el trabajador poder consultar en el sistema su propia Novedad (derecho de acceso de la Ley 172-13), o basta con atender la solicitud por escrito?
9. ¿La jubilación o pensión (Ley 87-01) debe ser un tipo de terminación propio?
10. Mientras el módulo está apagado, ¿ve algún riesgo en registrar las bajas como "baja sin causa clasificada" y clasificarlas más tarde?

---

Cuando llegue la respuesta, se registrará en `Legal/Legal - validacion-abogado-anexo-a` y se actualizará el ADR 020.

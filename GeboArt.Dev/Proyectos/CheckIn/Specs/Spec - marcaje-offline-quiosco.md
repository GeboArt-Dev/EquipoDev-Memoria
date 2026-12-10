---
tipo: spec
proyecto: CheckIn
estado: aprobada
fecha: 2026-12-09
autor: product-owner
backlog: "Pendientes #24 (relacionadas #19 y #20)"
tags: [CheckIn, spec]
---
# Spec - Marcaje sin conexión en el quiosco (offline seguro)

Proyecto: [[GeboArt.Dev/Proyectos/CheckIn/CheckIn]] · Estado: **aprobada por el dueño (2026-12-10)**; P-1 aprobada: se revoca el ADR 034 §4.3 para quioscos vinculados con modo offline ([[GeboArt.Dev/Proyectos/CheckIn/Decisiones/Decision - revocar-adr034-cola-offline-quiosco|Decisión]]) · Backlog: [[GeboArt.Dev/Proyectos/CheckIn/Pendientes|Pendientes]] (#24; relacionadas #19 telemetría y PIN maestro del quiosco, #20 portal del colaborador offline)
Antecedentes: [[GeboArt.Dev/Proyectos/CheckIn/ADR/ADR 011 - Marcaje con Selfie y Validacion Facial Antisuplantacion|ADR 011]] · [[GeboArt.Dev/Proyectos/CheckIn/ADR/ADR 012 - Modo Quiosco Fisico y Terminal de Sucursal|ADR 012]] · [[GeboArt.Dev/Proyectos/CheckIn/ADR/ADR 029 - Auto-Onboarding OCR Cedula y Enrolamiento OTP Quiosco|ADR 029]] · [[GeboArt.Dev/Proyectos/CheckIn/ADR/ADR 034 - Estandarizacion PWA Modo Quiosco Fullscreen|ADR 034]] · [[GeboArt.Dev/Proyectos/CheckIn/ADR/ADR 021 - Integracion Novedades Asistencia RD Cortes Diarios TSS y API Publica|ADR 021 (cortes diarios)]] · [[GeboArt.Dev/Proyectos/CheckIn/Specs/Spec - nomina-deteccion-cambios-posteriores-y-recalculo-con-motivo|Spec nómina: cambios posteriores]] · [[GeboArt.Dev/Proyectos/CheckIn/Decisiones/Decision - baja-colaborador-solo-por-novedad|Decisión baja por Novedad]]

---

## 0. Diagnóstico del estado actual (verificado en memoria y código, 2026-12-09)

| # | Hallazgo | Certeza | Impacto en esta spec |
|---|---|---|---|
| D-1 | El ADR 034 §4.3 **descartó** la cola de marcas y selfies en el dispositivo, y su §6.1 fija como invariante que ninguna selfie, código de empleado ni credencial se guarde en el navegador; `/api/*` es Network-Only. | [Seguro] | Esta feature **contradice una decisión vigente**. Sin la aprobación explícita del dueño (P-1) y un ADR nuevo que sustituya el §4.3 del ADR 034, no se puede implementar. |
| D-2 | El ADR 012 §7.2 (riesgo 1) sí proponía una cola local con sincronización diferida, pero nunca se implementó: el quiosco hoy siempre registra `deferred: false` y toma como hora de la marca la hora del servidor. | [Seguro] (código `api/kiosk/punch`) | Hoy, sin red, el quiosco no registra nada: la marca se pierde o se corrige a mano. |
| D-3 | El dominio ya tiene piezas para las marcas diferidas: hora de ocurrencia y hora de recepción por separado, identificador único de cliente por colaborador (idempotencia), ventana máxima de 72 h (`DEFERRED_TOO_OLD`), y las banderas `FUTURE_TIMESTAMP` y `CLOCK_SKEW` con una tolerancia de 5 min. | [Seguro] (`evaluate.ts`) | Las reglas de esta spec reutilizan esos umbrales como valores por defecto; no se inventan otros. |
| D-4 | El PIN se valida solo en el servidor, con un límite de 3 intentos fallidos por colaborador cada 60 s. | [Seguro] | Sin red no hay servidor que limite los intentos (ver P-4). |
| D-5 | La comparación facial 1:1 se hace en el servidor contra la plantilla cifrada; el ADR 011 descartó la inferencia en el dispositivo. | [Seguro] | Ver P-2 (dónde ocurre la validación facial). |
| D-6 | La relación laboral se comprueba en la **fecha de hoy** al recibir la marca. | [Seguro] | Una marca offline que llega tarde debe evaluarse en la fecha **de la marca**, no en la de la recepción (HU-8). |
| D-7 | La validación del dispositivo distingue entre la **suspensión** (reversible) y la **revocación** (irreversible, borra la sesión del quiosco). | [Seguro] | HU-7 trata los dos casos. |
| D-8 | Hoy el quiosco envía el tipo de evento (entrada, salida, inicio o fin de descanso); el dueño pidió (objeción 2026-11-11) que lo determine el sistema. | [Seguro] para el contrato de la API; [Probable] que la interfaz todavía lo pida | Sin red, el quiosco no conoce la última marca del colaborador (pudo marcar en otro quiosco o en el móvil). Ver P-6. |
| D-9 | El ADR 021 (riesgo 2) prevé marcar un corte diario como "Requiere recálculo" si llega una marca diferida de una fecha ya cortada. | [Seguro] la decisión; [Probable] que no esté implementada | HU-11 lo convierte en criterio verificable. |
| D-10 | La spec de nómina "cambios posteriores" (pendiente de aprobación) bloquea el cierre con motivos pendientes y trata los cambios posteriores al cierre como propuesta, nunca como recálculo silencioso. | [Seguro] | Las marcas offline que lleguen tarde entran por esa vía (motivo `MAR-APR`). Dependencia en P-10. |
| D-11 | Las selfies se conservan en el servidor según la retención configurada por la empresa (`selfieRetentionDays`, 90 días por defecto). | [Seguro] en el ADR 011; [Probable] que la purga esté activa | La retención en el servidor no cambia; esta spec solo regula la copia temporal en el dispositivo. |
| D-12 | El texto vigente del consentimiento biométrico tiene inexactitudes pendientes (Pendientes §3.3) y [Especulando] no menciona el almacenamiento temporal en el dispositivo. | [Seguro] / [Especulando] | Ver P-9 (revisión legal). |

## 1. Objetivo

En República Dominicana los cortes de luz y de internet en las sucursales son frecuentes. Hoy, si el quiosco no tiene red, el colaborador no puede marcar y RRHH tiene que reconstruir las horas a mano, con riesgo de pagar mal y sin evidencia. Esta feature permite que el quiosco **siga registrando marcas sin conexión**, las guarde protegidas en el dispositivo (hora, colaborador y selfie) y las entregue al volver la red, rotuladas **"Registrada sin conexión"** para que el supervisor las revise.

**Valor de negocio.** Es la principal objeción de los clientes con varias sucursales (Pendientes #24). [Probable] Reduce las correcciones manuales de asistencia tras cada apagón y protege el pago del tiempo trabajado (primacía de la realidad, Art. 192 CT; principio de no penalización I-NP del ADR 020). Beneficiarios: el colaborador (su marca no se pierde), el supervisor (evidencia con selfie en lugar de una declaración verbal) y el administrador o RRHH (nómina y cortes completos).

## 2. Conceptos de negocio

- **Marca offline**: marca capturada por el quiosco cuando no puede confirmarla con el servidor. Se guarda en el dispositivo hasta que el servidor confirma que la recibió.
- **Cola local**: el conjunto de marcas offline guardadas en un quiosco y aún no confirmadas.
- **Sincronización**: entrega de la cola al servidor al volver la red. Termina para cada marca cuando el servidor confirma que la recibió (o la rechazó y dejó constancia).
- **Rótulo "Registrada sin conexión"**: atributo permanente de la marca, visible en revisión, reportes, cortes y auditoría. No se puede quitar.
- **Ventana offline máxima (V)**: tiempo máximo desde la última confirmación del servidor durante el cual el quiosco acepta marcas offline. Valor por defecto: **72 h** (igual a `MAX_DEFERRED_H`, D-3; ajustable según P-3).
- **Última hora confiable**: última hora del servidor que el quiosco recibió antes de perder la red. Junto con la hora de recepción, acota la hora real posible de cada marca offline.

## 3. Historias de usuario, criterios de aceptación y prioridad

Resumen MoSCoW:

| HU | Historia | MoSCoW |
|---|---|---|
| HU-1 | Colaborador marca sin conexión | **Must** |
| HU-2 | Estado de conexión visible en el quiosco | **Must** |
| HU-3 | Sincronización automática sin pérdidas ni duplicados | **Must** |
| HU-4 | Datos del dispositivo firmados, cifrados y borrados a tiempo | **Must** |
| HU-5 | Supervisor revisa las marcas "Registrada sin conexión" | **Must** |
| HU-6 | Reloj del dispositivo manipulado o desajustado | **Must** |
| HU-7 | Quiosco revocado o suspendido mientras estaba sin red | **Must** |
| HU-8 | Colaborador dado de baja o sin consentimiento | **Must** |
| HU-9 | Marcas duplicadas | **Must** |
| HU-10 | Almacenamiento lleno y horas o días sin red | **Must** |
| HU-11 | Corte diario y nómina con marcas pendientes | **Must** |
| HU-12 | Administrador activa el modo offline por sucursal | **Must** |
| HU-13 | Administrador supervisa los quioscos sin sincronizar y recibe alertas | **Should** |
| HU-14 | Comprobante de la marca offline para el colaborador | **Could** |
| HU-15 | Colaborador ve sus marcas offline en su portal | **Could** |
| — | Marcaje offline en el móvil del colaborador (`/marcar`) y validación facial en el dispositivo | **Won't** (§5) |

### HU-1 · Marcar sin conexión (Must)
Como colaborador, quiero marcar en el quiosco aunque no haya internet, para que mi entrada o salida quede registrada con su hora real y no tenga que justificarla después.

```gherkin
Escenario: Marca offline con código, PIN y selfie
  Dado un quiosco activo de una sucursal con el modo offline habilitado (HU-12)
  Y el quiosco lleva 10 minutos sin conexión, dentro de la ventana offline V
  Cuando un colaborador introduce su código y su PIN y el quiosco captura su selfie
  Entonces la marca queda guardada en el dispositivo en ≤ 3,5 s desde la confirmación
  Y la pantalla muestra "Marca guardada sin conexión · 08:02 · Se enviará al volver la red"
  Y la pantalla vuelve al estado de espera en 3.000 ms, igual que una marca en línea (ADR 012, H4)

Escenario: Sin selfie no hay marca offline
  Dado un quiosco sin conexión
  Cuando la cámara no está disponible o no detecta un rostro tras 2 intentos
  Entonces no se guarda la marca
  Y la pantalla indica "No se pudo tomar la foto. Avise a su supervisor para registrar la marca"

Escenario: La pantalla no confirma la identidad antes de verificarla
  Dado un quiosco sin conexión
  Cuando un colaborador completa la marca
  Entonces la confirmación no muestra un nombre completo, el salario, el historial ni el estado laboral
  Y solo muestra el primer nombre si P-5 se aprueba con el padrón mínimo; si no, muestra "Código 1042"
```

### HU-2 · Estado de conexión visible en el quiosco (Must)
Como colaborador y como supervisor, quiero ver claramente si el quiosco está en línea o sin conexión y cuántas marcas faltan por enviar, para saber si mi marca ya llegó y cuándo hay que avisar.

```gherkin
Escenario: Cambio de estado visible
  Dado un quiosco en línea
  Cuando se pierde la conexión
  Entonces en ≤ 3 s aparece el indicador "Sin conexión · Las marcas se guardan en este equipo"
  Y al volver la red aparece "Enviando marcas (12 de 40)" y después "En línea", sin recargar la pantalla ni apagar la cámara

Escenario: Estados posibles del indicador
  Entonces el quiosco muestra exactamente uno de estos estados, con texto e icono (no solo color):
    | Estado                       | Texto visible                                                     |
    | En línea                     | "En línea"                                                        |
    | Sin conexión                 | "Sin conexión · N marcas por enviar"                              |
    | Sincronizando                | "Enviando marcas (x de N)"                                        |
    | Almacenamiento casi lleno    | "Sin conexión · Espacio casi lleno · Avise al supervisor"          |
    | Marcaje offline no disponible| "Sin conexión · No se pueden guardar más marcas · Avise al supervisor" |
  Y el contraste cumple WCAG 2.1 AA (≥ 4,5:1)
  Y el indicador nunca muestra nombres, códigos ni horas de las marcas pendientes

Escenario: Sin acceso a la cola desde la pantalla
  Dado un quiosco con marcas pendientes
  Cuando cualquier persona usa la pantalla sin credenciales de supervisor
  Entonces no existe ninguna vista que liste, abra, exporte o borre las marcas pendientes
```

### HU-3 · Sincronización automática sin pérdidas ni duplicados (Must)
Como administrador, quiero que las marcas guardadas lleguen solas al volver la red, sin que nadie tenga que hacer nada y sin perder ni duplicar ninguna, para que la asistencia quede completa.

```gherkin
Escenario: Envío automático al volver la red
  Dado un quiosco con 40 marcas en cola
  Cuando vuelve la conexión
  Entonces la sincronización empieza en ≤ 60 s sin intervención humana
  Y las 40 marcas quedan en el servidor con el rótulo "Registrada sin conexión", la hora de la marca, la hora de recepción y el quiosco de origen
  Y la cola local queda en 0

Escenario: Corte de red a mitad de la sincronización
  Dado que se enviaron 25 de 40 marcas y la red vuelve a caer
  Cuando la conexión regresa
  Entonces se envían solo las 15 restantes
  Y en el servidor hay exactamente 40 marcas de esa cola, ni una más ni una menos

Escenario: Reenvío de una marca ya recibida
  Dado que el servidor recibió una marca pero el quiosco no llegó a recibir la confirmación
  Cuando el quiosco la reenvía
  Entonces el servidor no crea una segunda marca y confirma la existente

Escenario: Orden de las marcas
  Dado un colaborador con una entrada offline a las 08:02 y una salida en línea a las 17:00 del mismo día
  Cuando la entrada se sincroniza a las 17:30
  Entonces la jornada del colaborador queda ordenada por la hora de la marca (08:02 → 17:00), no por la hora de recepción

Escenario: Volumen
  Dado un quiosco con 1.000 marcas en cola y una conexión de 1 Mbps
  Cuando vuelve la red
  Entonces la cola completa se entrega en ≤ 30 min y el quiosco sigue aceptando marcas nuevas durante el envío
```

### HU-4 · Datos del dispositivo firmados, cifrados y borrados a tiempo (Must)
Como administrador y como colaborador, quiero que lo que el quiosco guarda sin conexión no pueda leerse, alterarse ni fabricarse, y que se borre en cuanto llega al servidor, para cumplir la Ley 172-13 y que la marca sirva como evidencia.

```gherkin
Escenario: Datos ilegibles fuera de CheckIn
  Dado un quiosco con marcas en cola
  Cuando alguien con acceso físico al equipo examina el almacenamiento del navegador o del sistema
  Entonces no puede ver la selfie, el código, el PIN ni la hora de ninguna marca

Escenario: Marca alterada en el dispositivo
  Dada una marca en cola a la que se le modifica la hora, el colaborador o la selfie
  Cuando se sincroniza
  Entonces el servidor la detecta como alterada, no la registra como marca válida
  Y deja una entrada de auditoría "Marca offline alterada" con el quiosco de origen
  Y alerta al administrador de la empresa

Escenario: Marca fabricada fuera de un quiosco vinculado
  Dado un envío que dice venir de un quiosco pero no fue generado por un quiosco vinculado a esa sucursal
  Cuando llega al servidor
  Entonces se rechaza, no crea marca y queda auditado

Escenario: Borrado tras la confirmación
  Dado que el servidor confirmó la recepción de una marca
  Entonces el quiosco borra la marca y su selfie de su almacenamiento en ≤ 60 s

Escenario: Borrado al desvincular el quiosco
  Dado un quiosco con la cola vacía
  Cuando se desvincula con la clave de la sucursal o lo revoca el administrador (HU-7)
  Entonces no queda en el dispositivo ninguna marca, selfie, padrón (si P-5) ni dato de colaboradores
```

### HU-5 · Revisión de marcas "Registrada sin conexión" (Must)
Como supervisor, quiero ver y filtrar las marcas registradas sin conexión con toda su evidencia, para aprobarlas o rechazarlas con criterio.

```gherkin
Escenario: Rótulo y evidencia en revisión
  Dado que se sincronizaron marcas offline de mi sucursal
  Cuando abro la revisión de asistencia
  Entonces cada una muestra el rótulo "Registrada sin conexión"
  Y el detalle muestra la hora según el quiosco, la hora de recepción, el retraso (p. ej. "llegó 6 h 12 min después"), el quiosco de origen, el resultado de la verificación del PIN y de la comparación facial, y las banderas
  Y la selfie y la foto de enrolamiento se ven lado a lado (ADR 011)

Escenario: Filtro
  Cuando aplico el filtro "Registradas sin conexión"
  Entonces veo solo esas marcas, con su número total
  Y puedo combinarlo con los filtros de estado, sucursal y fecha existentes

Escenario: Marca offline sin banderas
  Dada una marca offline con PIN correcto, comparación facial ≥ 0,80, hora coherente (HU-6), dentro de la ventana V y colaborador vinculado en esa fecha
  Entonces su estado sigue la decisión P-7 (recomendado: aprobada automáticamente y con el rótulo visible)

Escenario: Marca offline con banderas
  Dada una marca offline con al menos 1 bandera
  Entonces queda pendiente de revisión y no cuenta para la nómina hasta que se apruebe
  Y aprobarla o rechazarla exige una nota obligatoria, como cualquier marca (decisión del dueño 2026-11-10, punto 3)

Escenario: Alcance del supervisor
  Dado un supervisor de la sucursal A
  Entonces no ve marcas offline de quioscos de la sucursal B
```

### HU-6 · Reloj del dispositivo manipulado o desajustado (Must)
Como supervisor, quiero que el sistema detecte cuando la hora del quiosco no es fiable, para que nadie adelante o atrase el reloj del equipo para cambiar su hora de entrada o salida.

```gherkin
Escenario: Hora fuera del intervalo posible
  Dada una marca offline cuya hora según el quiosco es anterior a la última hora confiable o posterior a la hora de recepción en más de 5 min
  Cuando se sincroniza
  Entonces queda pendiente con la bandera "Hora no fiable"
  Y el supervisor ve la hora declarada por el quiosco y el intervalo posible [última hora confiable, recepción]

Escenario: Reloj cambiado durante el apagón
  Dado que el reloj del quiosco se modificó mientras estaba sin red
  Cuando se sincroniza
  Entonces todas las marcas capturadas después del cambio quedan pendientes con la bandera "Hora no fiable"
  Y se muestra la hora estimada según el tiempo transcurrido desde la última hora confiable

Escenario: Desfase al reconectar
  Dado que al reconectar la hora del quiosco difiere de la del servidor en más de 5 min (tolerancia actual, D-3)
  Entonces todas las marcas de ese periodo sin red quedan pendientes con la bandera "Hora no fiable"
  Y el administrador recibe el aviso "El reloj del quiosco <nombre> está desajustado"

Escenario: Orden imposible
  Dadas 2 marcas del mismo quiosco cuyo orden de captura no coincide con el orden de sus horas
  Entonces ambas quedan pendientes con la bandera "Hora no fiable"

Escenario: Ninguna corrección automática de la hora
  Dada una marca con la bandera "Hora no fiable"
  Entonces el sistema no reescribe la hora por su cuenta
  Y el supervisor elige entre la hora declarada y la estimada, o escribe otra, con nota obligatoria (P-11)
```

### HU-7 · Quiosco revocado o suspendido mientras estaba sin red (Must)
Como administrador, quiero que un quiosco revocado deje de aceptar marcas y que lo que guardó no entre en la asistencia sin revisión, para que un equipo robado o desvinculado no sirva para fabricar marcas.

```gherkin
Escenario: Revocación durante el apagón
  Dado un quiosco revocado por el administrador a las 10:00 mientras estaba sin red
  Y con 8 marcas en cola: 5 con hora anterior a las 10:00 y 3 posteriores
  Cuando el quiosco recupera la red
  Entonces el quiosco deja de aceptar marcas en ≤ 60 s y vuelve a la pantalla de vinculación
  Y las 8 marcas se tratan según P-8 (recomendado: las 5 anteriores entran pendientes con la bandera "Quiosco revocado"; las 3 posteriores se registran como intentos rechazados, con su selfie disponible para el supervisor solo para identificar al colaborador)
  Y ninguna marca de ese quiosco se aprueba automáticamente
  Y el dispositivo borra todos sus datos locales cuando el servidor confirma la recepción

Escenario: Suspensión temporal
  Dado un quiosco suspendido (reversible, D-7) mientras estaba sin red
  Cuando recupera la red
  Entonces sus marcas entran pendientes con la bandera "Quiosco suspendido"
  Y el quiosco muestra "Este quiosco está suspendido temporalmente" y no acepta marcas nuevas hasta que lo reactiven

Escenario: Sesión del quiosco vencida durante el apagón
  Dado que la sesión de 90 días del quiosco venció mientras estaba sin red
  Entonces el quiosco deja de aceptar marcas offline al vencer
  Y su cola se entrega con el mismo tratamiento que la revocación, salvo que el administrador lo vuelva a vincular
```

### HU-8 · Colaborador dado de baja o sin consentimiento (Must)
Como RRHH, quiero que una marca offline de alguien que ya no trabaja en la empresa, o que no dio su consentimiento biométrico, no se registre como válida, para evitar pagos indebidos y tratamientos de datos sin base legal.

```gherkin
Escenario: Baja anterior a la marca
  Dado un colaborador cuya baja (por Novedad) es efectiva el día 5
  Cuando se sincroniza una marca offline suya del día 7
  Entonces no se crea una marca válida
  Y queda un intento rechazado auditado con el motivo "Sin relación laboral en la fecha de la marca"
  Y la selfie se borra del servidor en ≤ 24 h (P-12)

Escenario: Baja posterior a la marca
  Dado un colaborador que marcó offline el día 4 y cuya baja es efectiva el día 5
  Cuando la marca se sincroniza el día 6
  Entonces la marca se evalúa con la relación laboral del día 4 y se registra con normalidad (D-6)

Escenario: Código o PIN incorrectos
  Dada una marca offline cuyo PIN no corresponde al código al verificarlo en el servidor
  Entonces no se crea una marca válida
  Y queda pendiente como "Identidad no verificada", con la selfie visible para el supervisor, que puede asignarla al colaborador correcto con nota obligatoria o descartarla
  Y si un mismo código acumula ≥ 3 PIN incorrectos en una misma cola, el administrador recibe una alerta de posible intento de adivinar el PIN

Escenario: Colaborador sin consentimiento biométrico
  Dado un colaborador sin consentimiento biométrico vigente
  Cuando se sincroniza una marca offline suya con selfie
  Entonces la selfie no se conserva (se borra en ≤ 24 h) y la marca queda pendiente con la bandera "Sin consentimiento biométrico"
  Y si P-5 se aprueba, el quiosco no captura su selfie offline y le indica "Debe marcar con su supervisor"
```

### HU-9 · Marcas duplicadas (Must)
Como supervisor, quiero que el sistema detecte las marcas repetidas, para no contar dos veces la misma entrada o salida.

```gherkin
Escenario: Doble pulsación sin red
  Dado un colaborador que marca 2 veces en el mismo quiosco con ≤ 2 min de diferencia (ventana de duplicado, P-7)
  Entonces se registra 1 marca y la segunda queda como "Duplicada" vinculada a la primera, sin contar para la jornada

Escenario: Marca offline y marca en línea en otro dispositivo
  Dado un colaborador con una marca offline en el quiosco A a las 08:01 y una marca en línea en su móvil a las 08:02
  Cuando se sincroniza la del quiosco A
  Entonces ambas quedan visibles y la posterior queda pendiente con la bandera "Posible duplicado", sin descartar ninguna automáticamente

Escenario: Reenvío técnico
  Entonces el reenvío de la misma marca por el mismo quiosco nunca se considera duplicado: no crea un registro nuevo (HU-3)
```

### HU-10 · Almacenamiento lleno y horas o días sin red (Must)
Como supervisor, quiero saber con tiempo cuándo el quiosco se va a quedar sin espacio o sin margen de tiempo, para organizar un registro alternativo antes de que alguien no pueda marcar.

```gherkin
Escenario: Capacidad mínima
  Dado un quiosco compatible con el modo offline
  Entonces puede guardar al menos 1.000 marcas con selfie (P-13)

Escenario: Aviso al 80 %
  Dado un quiosco sin red cuya cola llega al 80 % de su capacidad
  Entonces el indicador cambia a "Espacio casi lleno · Avise al supervisor"

Escenario: Almacenamiento lleno
  Dado un quiosco sin red con la capacidad agotada
  Cuando un colaborador intenta marcar
  Entonces la marca no se guarda y la pantalla indica "No se pueden guardar más marcas. Avise a su supervisor"
  Y ninguna marca anterior se borra ni se sobrescribe para hacer espacio

Escenario: Fin de la ventana offline
  Dado un quiosco que lleva más de V horas sin confirmación del servidor (72 h por defecto)
  Cuando un colaborador intenta marcar
  Entonces no se guarda la marca y el indicador muestra "Marcaje offline no disponible"
  Y las marcas ya guardadas se conservan hasta poder enviarlas (P-3)

Escenario: Marca que llega fuera de plazo
  Dada una marca cuya recepción supera en más de V horas su hora de captura
  Entonces queda pendiente con la bandera existente DEFERRED_TOO_OLD y se revisa como cualquier otra (D-3)

Escenario: Apagado o reinicio del equipo
  Dado un quiosco con 30 marcas en cola que se apaga por un corte de luz
  Cuando vuelve a encender, todavía sin red
  Entonces las 30 marcas siguen en la cola y el quiosco vuelve a aceptar marcas sin que haya que vincularlo de nuevo
```

### HU-11 · Corte diario y nómina con marcas pendientes (Must)
Como RRHH, quiero saber si un corte o una nómina pueden estar incompletos por quioscos sin sincronizar, para no cerrar con datos que faltan y para que lo que llegue tarde no se pierda.

```gherkin
Escenario: Corte diario con quioscos sin sincronizar
  Dado que el corte diario de una sucursal se genera mientras 1 de sus quioscos lleva 3 h sin contacto
  Entonces el corte (en pantalla, PDF y correo) muestra el aviso "Puede estar incompleto: 1 quiosco sin sincronizar desde las 20:41"

Escenario: Marca offline de una fecha ya cortada
  Dado un corte del día 10 ya generado
  Cuando llega una marca offline del día 10
  Entonces el corte queda marcado "Requiere recálculo" (ADR 021, riesgo 2)
  Y el recálculo sigue la compuerta existente (justificación y auditoría)

Escenario: Cierre de nómina con quioscos sin sincronizar
  Dado un periodo de nómina abierto
  Y un quiosco de la empresa sin contacto desde antes del fin del periodo
  Cuando RRHH intenta cerrar el periodo
  Entonces el sistema lo advierte: "1 quiosco sin sincronizar desde el 14/12 20:41; puede haber marcas que falten"
  Y el cierre exige confirmación con motivo escrito (P-10)

Escenario: Marca offline de un periodo abierto
  Dado un periodo abierto ya calculado
  Cuando se aprueba una marca offline de ese periodo
  Entonces el periodo queda desactualizado con el motivo MAR-APR (Spec nómina, HU-1)

Escenario: Marca offline de un periodo cerrado
  Dado un periodo cerrado
  Cuando llega una marca offline con fecha dentro de ese periodo
  Entonces el periodo cerrado no cambia (0 diferencias)
  Y la marca aparece como "Cambio posterior al cierre" según la Spec nómina (HU-6)
  Y no se puede aprobar sin reabrir el periodo (regla vigente)
```

### HU-12 · Activación del modo offline por sucursal (Must)
Como administrador, quiero decidir en qué sucursales el quiosco puede marcar sin conexión, para usarlo solo donde lo necesito y con las reglas de mi empresa.

```gherkin
Escenario: Desactivado por defecto
  Dada una empresa nueva o existente
  Entonces el modo offline está desactivado en todas sus sucursales hasta que un ADMIN lo active

Escenario: Activación auditada
  Cuando un ADMIN activa o desactiva el modo offline de una sucursal
  Entonces el cambio queda en la auditoría con el usuario, la fecha y el valor anterior y el nuevo
  Y los quioscos de esa sucursal aplican el cambio en su siguiente contacto con el servidor

Escenario: Desactivación con cola pendiente
  Dado un quiosco con marcas en cola
  Cuando se desactiva el modo offline de su sucursal
  Entonces deja de aceptar marcas nuevas sin red, pero entrega las que ya tenía guardadas

Escenario: Quiosco sin modo offline
  Dado un quiosco de una sucursal sin modo offline
  Cuando pierde la red
  Entonces se comporta como hoy (ADR 034): muestra "Sin conexión" y no guarda marcas
```

### HU-13 · Supervisión de quioscos sin sincronizar y alertas (Should)
Como administrador, quiero ver qué quioscos llevan tiempo sin conectarse y cuántas marcas tienen sin enviar, para actuar antes del corte o de la nómina.

```gherkin
Escenario: Panel de estado
  Cuando abro la gestión de dispositivos
  Entonces cada quiosco muestra el último contacto, el estado (en línea o sin conexión desde hh:mm) y, si lo reportó, el número de marcas en cola y el porcentaje de espacio usado

Escenario: Alerta por desconexión prolongada
  Dado un quiosco con el modo offline activo sin contacto durante más de 4 h en horario de la sucursal (umbral configurable, P-14)
  Entonces el administrador y el supervisor de la sucursal reciben una notificación en el centro de notificaciones

Escenario: Alerta por reloj o integridad
  Cuando un quiosco reporta un reloj desajustado (HU-6) o una marca alterada (HU-4)
  Entonces el administrador recibe una notificación con el nombre del quiosco y la sucursal
```

### HU-14 · Comprobante de la marca offline (Could)
Como colaborador, quiero un comprobante corto de mi marca sin conexión, para reclamar si después no aparece.

```gherkin
Escenario: Código de comprobante
  Cuando completo una marca offline
  Entonces la pantalla muestra durante los 3 s de confirmación un código de comprobante de 6 caracteres
  Y con ese código el supervisor encuentra la marca en ≤ 2 clics, aunque esté rechazada o sea un intento fallido
  Y el código no revela mi identidad ni la hora a quien no tenga acceso a la revisión
```

### HU-15 · Marcas offline en el portal del colaborador (Could)
Como colaborador, quiero ver en mi portal que mi marca llegó y su estado, para quedarme tranquilo sin preguntar a RRHH.

```gherkin
Escenario: Estado visible
  Dada una marca offline mía ya sincronizada
  Cuando entro a mi portal de marcaje
  Entonces la veo con el rótulo "Registrada sin conexión" y su estado (aprobada, pendiente o rechazada con la nota)
```

## 4. Requisitos de privacidad (Ley 172-13)

Requisitos de negocio. La forma técnica de cumplirlos la decide el arquitecto. Los plazos marcados con P-n quedan sujetos a la decisión del dueño y a la revisión del abogado (P-9).

### 4.1 Qué se guarda en el dispositivo (solo mientras está pendiente)

| Dato | Se guarda | Motivo |
|---|---|---|
| Identificador único de la marca | Sí | Evitar duplicados al reenviar (HU-3) |
| Código de colaborador tecleado | Sí | Identificar a quién pertenece la marca |
| Prueba del PIN | Solo en una forma que no permita recuperarlo ni probar PIN sin conexión (P-4) | Verificarlo en el servidor |
| Hora según el quiosco y la referencia de la última hora confiable | Sí | Hora de la marca y detección de manipulación (HU-6) |
| Tipo de evento, si el quiosco lo conoce | Según P-6 | Jornada |
| Selfie comprimida | Sí | Evidencia y comparación facial en el servidor |
| Identificador del quiosco y de la sucursal | Sí | Origen y validez (HU-7) |
| Evidencia de integridad (firma) | Sí | Detectar alteraciones y fabricación (HU-4) |
| Padrón mínimo: código, primer nombre y si tiene consentimiento biométrico vigente | Solo si P-5 se aprueba | Detectar errores de código y no fotografiar a quien no consintió |

### 4.2 Qué no se guarda nunca en el dispositivo

- El PIN legible ni nada que permita probar PIN sin conexión (D-4).
- Plantillas biométricas, fotos de enrolamiento ni resultados de comparación facial (D-5).
- Cédula, salario, datos bancarios, datos de salud, dirección, teléfono ni correo.
- La lista completa de colaboradores con datos personales más allá del padrón mínimo de P-5.
- Las sesiones o credenciales de usuarios administrativos.

### 4.3 Cuánto tiempo se conserva

| Dato | Plazo máximo en el dispositivo |
|---|---|
| Marca y selfie ya confirmadas por el servidor | ≤ 60 s después de la confirmación (HU-4) |
| Marca y selfie aún no confirmadas | Hasta su entrega. Si no se entregan en 7 días desde la captura, el quiosco muestra "Marcas sin enviar: contacte al administrador" y solo el administrador decide entre forzar la entrega o borrarlas con un registro firmado del borrado (P-3) |
| Padrón mínimo (si P-5) | Se actualiza en cada contacto; un colaborador dado de baja sale del padrón en el siguiente contacto |
| Todo lo anterior al desvincular, revocar o desactivar el quiosco | Borrado total tras entregar lo pendiente (HU-4, HU-7) |

En el servidor, la selfie de una marca offline sigue la retención vigente de la empresa (`selfieRetentionDays`, D-11). Las selfies de intentos rechazados por falta de relación laboral o de consentimiento se borran en ≤ 24 h (P-12) y se conservan solo los metadatos de auditoría.

### 4.4 Cómo se borra y se audita

- El borrado local es completo: la marca no queda recuperable desde el dispositivo (verificable en QA examinando el almacenamiento tras el borrado).
- Cada sincronización, rechazo, borrado forzado, revocación y desvinculación deja una entrada de auditoría con el quiosco, la sucursal, la cantidad de marcas y el usuario o "Sistema".
- Los datos guardados offline solo se usan para el registro de asistencia; no alimentan analítica, entrenamiento de modelos ni ningún otro fin (principio de finalidad).
- El texto del consentimiento biométrico debe informar del almacenamiento temporal en el dispositivo (P-9).

## 5. Fuera de alcance

- Marcaje offline en el móvil del colaborador (`/marcar`, BYOD): va con la #20, en una spec aparte.
- Validación facial, prueba de vida o búsqueda 1:N en el dispositivo (ADR 011, D-5; antifraude reforzado en la #25b).
- Desbloqueo por PIN maestro y telemetría completa del quiosco (batería, red, etc.) de la #19; esta spec solo exige el estado mínimo de la HU-13.
- Vincular, enrolar o hacer el onboarding de colaboradores sin conexión (ADR 029).
- Uso offline del panel de administración, de la revisión de marcas o de la nómina.
- Hardware de respaldo (UPS, módem 4G) y su gestión.
- Comprobante impreso.
- La determinación automática del tipo de evento **en línea** (objeción del dueño del 2026-11-11). Aquí solo se especifica su comportamiento offline (P-6).
- Cambiar las reglas de horas, recargos o nómina; esta spec solo garantiza que la marca llegue y se rotule.

## 6. Métricas de éxito

| Métrica | Umbral | Cómo se verifica |
|---|---|---|
| Marcas offline perdidas (capturadas en el dispositivo y no presentes en el servidor como marca o intento auditado) | **0** | Conciliación de los contadores del quiosco frente al servidor en QA y en piloto |
| Marcas duplicadas creadas por reenvío | **0** | Test de reenvío y consulta |
| Marcas offline entregadas ≤ 15 min después de volver la red (colas ≤ 200 marcas) | ≥ 99 % | Hora de recepción frente a la hora de reconexión |
| Tiempo de marca offline, desde la confirmación hasta el mensaje en pantalla | ≤ 3,5 s (igual que en línea) | Medición en una tablet de gama baja de referencia |
| Marcas confirmadas borradas del dispositivo en ≤ 60 s | 100 % | Inspección del almacenamiento en QA |
| Marcas alteradas, fabricadas o con el reloj manipulado aceptadas como válidas sin revisión | **0** | Suite de casos límite HU-4 y HU-6 |
| Marcas de quiosco revocado aprobadas automáticamente | **0** | Test HU-7 |
| Marcas offline de colaboradores sin relación laboral en la fecha de la marca aceptadas como válidas | **0** | Test HU-8 |
| Marcas offline que requieren revisión manual (con alguna bandera) | ≤ 20 % en el piloto | Reporte del filtro "Registradas sin conexión" |
| Correcciones manuales de asistencia por apagones en las sucursales piloto | −80 % frente a la línea base (P-15) | Comparar 30 días antes y 30 días después |
| Indicador de estado actualizado tras perder o recuperar la red | ≤ 3 s | Test de interfaz |

## 7. Riesgos

- [Seguro] **Conflicto con decisiones vigentes** (D-1): sin una decisión explícita del dueño, el equipo estaría violando el invariante del ADR 034. Mitigación: P-1 y un ADR nuevo antes de implementar.
- [Probable] **PIN adivinado sin conexión**: sin servidor no hay límite de intentos. Mitigación: selfie obligatoria, verificación en el servidor y alerta por ≥ 3 PIN incorrectos (HU-8, P-4).
- [Probable] **Un empleado que adelanta o atrasa el reloj de la tablet** para cambiar su hora. Mitigación: HU-6; nada se aprueba automáticamente con "Hora no fiable".
- [Probable] **Robo del equipo con marcas en cola**: exposición de selfies. Mitigación: cifrado, sin vista de la cola, borrado al revocar (HU-4, HU-7).
- [Especulando] **Navegadores que borran el almacenamiento del sitio** cuando falta espacio o tras un tiempo sin uso, lo que perdería marcas. El arquitecto debe verificarlo en iPadOS y Android y, si no puede garantizar la métrica "0 marcas perdidas", proponer alternativas al dueño.
- [Probable] **Carga del supervisor tras un apagón largo**: cientos de marcas a revisar. Mitigación: P-7 (aprobación automática de las marcas limpias, con rótulo).
- [Especulando] **Consentimiento insuficiente** para guardar la selfie temporalmente en el dispositivo (D-12). Mitigación: P-9 antes de activar en producción.

## 8. Preguntas abiertas para el dueño (con recomendación)

1. **P-1 · ¿Se revierte la decisión del ADR 034 §4.3?** Hoy está prohibido guardar marcas y selfies en el dispositivo. **Recomendación:** sí, sustituirla con un ADR nuevo limitado a quioscos vinculados, con el modo offline activable por sucursal y los requisitos del §4. Sin esta aprobación, la spec no avanza.
2. **P-2 · ¿La validación facial ocurre en el dispositivo o al sincronizar?** **Recomendación:** al sincronizar, en el servidor, como hoy. No llevar plantillas biométricas al dispositivo (ADR 011 y ADR 034). El quiosco solo exige que haya un rostro en la foto.
3. **P-3 · ¿Cuánto tiempo máximo se aceptan marcas offline?** **Recomendación:** V = 72 h desde la última confirmación del servidor (ya es la regla del sistema, D-3). Las marcas guardadas no se borran al vencer V: el quiosco deja de aceptar marcas nuevas, y a los 7 días el administrador decide su destino con registro firmado.
4. **P-4 · ¿Basta con el PIN cuando no hay red?** **Recomendación:** no. Sin red, PIN + selfie obligatoria siempre, aunque la sucursal tenga la selfie como opcional en línea. El PIN se verifica en el servidor al sincronizar y el dispositivo no guarda nada que permita probar PIN localmente.
5. **P-5 · ¿Se guarda en el quiosco un padrón mínimo (código, primer nombre, consentimiento vigente)?** Permite detectar códigos mal tecleados, saludar por el nombre y no fotografiar a quien no consintió, a cambio de guardar más datos personales. **Recomendación:** sí, con solo esos 3 campos, por sucursal y actualizado en cada contacto.
6. **P-6 · ¿Cómo se determina el tipo de evento sin red?** El quiosco no conoce la última marca del colaborador. **Recomendación:** el quiosco guarda la marca sin tipo y el sistema lo asigna al sincronizar, según el orden cronológico de las marcas del día y el turno. Si es ambiguo, queda pendiente con la bandera "Tipo por confirmar". Es coherente con la objeción del dueño del 2026-11-11.
7. **P-7 · ¿Las marcas offline sin ninguna bandera se aprueban solas o todas pasan por el supervisor?** ¿Y cuál es la ventana de duplicado? **Recomendación:** aprobación automática de las marcas limpias, con el rótulo permanente y visible en el filtro, para no retrasar el pago (no penalización); las marcas con alguna bandera quedan pendientes. Ventana de duplicado: 2 min, en el mismo quiosco.
8. **P-8 · ¿Qué se hace con las marcas de un quiosco revocado?** **Recomendación:** las capturadas antes de la revocación (según una hora coherente) entran pendientes con la bandera "Quiosco revocado". Las posteriores, o con "Hora no fiable", se registran como intentos rechazados y su selfie queda disponible para el supervisor durante 30 días. Nunca se aprueban automáticamente. Si la revocación fue por robo, el administrador puede descartarlas todas con nota.
9. **P-9 · ¿Hay que actualizar el consentimiento biométrico?** **Recomendación:** sí. Nueva versión del texto que mencione el almacenamiento temporal y cifrado en el quiosco y su borrado tras el envío, revisada por un abogado colegiado antes de activar el modo offline en producción (junto con las correcciones ya pendientes del texto, Pendientes §3.3).
10. **P-10 · ¿Se bloquea el cierre de nómina si hay quioscos sin sincronizar?** El servidor no puede saber cuántas marcas faltan, solo que hay un quiosco sin contacto. **Recomendación:** no bloquear. Advertir y exigir una confirmación con motivo; lo que llegue después entra por "Cambios posteriores al cierre" de la Spec nómina, que debe aprobarse antes o junto con esta.
11. **P-11 · Con "Hora no fiable", ¿qué hora vale para pagar?** **Recomendación:** la que elija el supervisor con nota obligatoria, entre la declarada y la estimada. En caso de duda razonable, la más favorable al colaborador (Principio VIII CT), a confirmar con el abogado.
12. **P-12 · Plazo de borrado de las selfies de intentos rechazados** (sin relación laboral o sin consentimiento). **Recomendación:** ≤ 24 h, salvo la excepción de P-8 (30 días para identificar intentos de un quiosco revocado).
13. **P-13 · Capacidad mínima del quiosco.** **Recomendación:** 1.000 marcas con selfie, con aviso al 80 %. El arquitecto debe confirmar si es alcanzable en tablets de gama baja.
14. **P-14 · Umbral de la alerta por desconexión prolongada.** **Recomendación:** 4 h en horario de la sucursal, configurable por empresa.
15. **P-15 · Línea base de la métrica de correcciones manuales.** Hoy no se mide cuántas correcciones se deben a apagones. **Recomendación:** elegir 2 o 3 sucursales piloto y contar durante 30 días antes de activar las correcciones manuales con el motivo "sin conexión".
16. **P-16 · Prioridad en el backlog.** La #24 está como Should. **Recomendación:** mantenerla como Should, pero ejecutarla antes de la #25b (antifraude reforzado), porque es la principal objeción comercial; la Spec nómina "cambios posteriores" es un requisito previo para la HU-11.

---

**Aprobada por el dueño el 2026-12-10**, con todas las recomendaciones del product-owner en las preguntas abiertas.

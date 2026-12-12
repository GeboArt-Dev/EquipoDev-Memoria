---
tipo: spec
proyecto: Smart Logic Solutions
feature: modificar-cierre-de-caja-con-autorizacion
estado: APROBADA
fecha: 2026-12-12
aprobada: 2026-12-12
solicitado-por: dueño (12/12/2026)
issue: "#122"
tags: [Smart Logic Solutions, spec]
---

# Spec - Modificar cierre de caja con autorización

Proyecto: [[Proyectos/Smart Logic Solutions/Inicio]] · Issue base: **#122** (se completa con esta spec) · Relacionados: #124, #125 · Antecedentes: [[Fixes/Fix - Cierre de caja por fecha de recepcion]], [[Fixes/Fix - Cobro pago parcial y cierre de caja]]

Estado: **APROBADA** por el dueño el 12/12/2026, con las decisiones de la sección 7 incorporadas (P9 confirmada; HU-14, P16, P17 y P18 añadidas por el dueño el 12/12/2026; P18 reemplaza a la P6).

Pedido literal del dueño: «Con respecto al cierre de caja, se debe permitir la posibilidad de modificarlo con una contraseña de un supervisor o administrador.»

## 0. Contexto actual (lo que ya existe)

- [Seguro] Los mensajeros entregan el dinero a la mañana siguiente. Desde la 2.11.11 (#125) el cierre de un día toma las facturas RECIBIDAS ese día (fecha de recepción) y el sistema rechaza un segundo cierre para la misma fecha.
- [Seguro] Un cierre guardado no se puede modificar ni anular. Las recepciones registradas después de guardar el cierre del día quedan fuera de todo cierre.
- [Seguro] En producción hay **36 fechas con 2 o 3 cierres**, de junio a diciembre de 2026 (entre ellas el 11/12/2026, con los N.º 1230 y N.º 1231). El Historial suma todos en sus indicadores.
- [Seguro] El cierre guarda: totales del sistema, lo contado físicamente (efectivo y transferencias), la diferencia, las observaciones y quién lo guardó. No guarda la lista de sus facturas (eso es el #124). El guardado con faltante está bloqueado en pantalla.
- [Seguro] No existe rol "Supervisor" ni "Cajero": los usuarios internos tienen permisos individuales. "Administrador" = usuario interno con permiso de panel administrativo. No existe un permiso específico de cierre de caja: cualquier usuario interno ve el módulo.
- [Seguro] **Hallazgo de seguridad:** el servidor del Cierre de caja no comprueba quién llama. Cualquier usuario con sesión iniciada (incluidos mensajeros y clientes) podría generar o guardar un cierre llamando directamente al servidor.
- [Seguro] Existe un patrón de autorización con usuario y contraseña de otra persona (eliminar facturas), pero no registra quién autorizó ni comprueba que esa persona esté activa. No hay bloqueo por intentos fallidos.
- [Seguro] Existe una bitácora general de eventos que no se muestra en ninguna pantalla.
- [Seguro] El ticket impreso ya tiene las firmas "CAJERO EN TURNO" y "AUDITOR / SUPERVISOR".
- [Seguro] Los cierres se leen en: Historial (con indicadores), Conciliación de pagos (cuadrado/faltante/sobrante), impresión del ticket y el aviso de la Torre de control "No hay cierre de caja de ayer".
- [Seguro] Hoy la pantalla, el ticket y el Historial no distinguen las facturas asignadas en días anteriores que se reciben en el cierre del día.

## 1. Objetivo

Hoy un cierre mal hecho o incompleto (por recepciones tardías, conteo erróneo o duplicado) no se puede corregir, y cualquier usuario con sesión podría crear cierres. Esta feature permite rehacer, modificar o anular un cierre solo con la autorización de un supervisor o administrador y un motivo, mantiene **un único cierre válido por día a partir de la versión 2.12.0**, deja la historia completa y visible (quién, quién autorizó, cuándo, por qué y qué cambió), cierra el acceso al módulo a quien no tenga permiso y señala qué parte del cierre corresponde a facturas asignadas en días anteriores. Beneficiarios: administración y supervisión de SLS (control del dinero y auditoría) y el personal de caja (corrige sin pedir intervención técnica).

## 2. Actores y permisos

| Actor | Definición | Puede |
|---|---|---|
| Operador de cierre ("cajero") | Usuario interno activo con el **permiso nuevo "Cierre de caja"** | Ver el módulo, generar y guardar el cierre del día sin faltante, ver Historial, imprimir, **solicitar** modificación, anulación o guardado con faltante (requiere que autorice otra persona con permiso) |
| Supervisor de cierre | Usuario interno activo con el **permiso nuevo "Autorizar cierres de caja"** | Todo lo anterior y **autorizar** con su usuario y contraseña, incluso sus propias operaciones, modificaciones, anulaciones y guardados con faltante **solo del mismo día** |
| Administrador | Usuario interno activo con permiso de panel administrativo | Autorizar cualquier operación del mismo día y de **hasta 31 días atrás**; autorizar la creación del cierre de una fecha pasada sin cierre; asignar los permisos de cierre; ver la auditoría completa, incluidos intentos fallidos y bloqueos |
| Sin acceso | Mensajeros (Delivery), clientes (empresas), internos sin el permiso "Cierre de caja", usuarios inactivos | Nada: ni ver el módulo ni generar, guardar, modificar, anular, consultar o imprimir cierres, tampoco llamando al servidor directamente |

- "Supervisor" y "Cajero" no son roles nuevos: son **permisos asignables** a usuarios internos.
- Un administrador puede autorizar aunque no tenga marcado "Autorizar cierres de caja" y, como tiene facultad de autorizar, también puede autorizar sus propias operaciones (aplicación de la decisión P2). [Probable]
- **Permisos el día del despliegue (P9, decisión definitiva del dueño):**

| Usuario | "Cierre de caja" | "Autorizar cierres de caja" |
|---|---|---|
| Stiven (JOSE STIVEN HERNANDEZ PEREZ) | Sí | No |
| Kelvin (kelvin de los santos) | Sí | Sí |
| GeboArt (GeboArt Dev) | Sí | Sí |

- Consecuencia: cuando Stiven necesite modificar, rehacer o anular un cierre, o guardarlo con faltante, la autorización la da Kelvin o GeboArt (o un administrador, dentro del alcance de RN-5).

## 3. Reglas de negocio

- **RN-1 Un solo cierre válido por fecha, desde la 2.12.0 (P18).** Desde la versión 2.12.0, el sistema no deja guardar un cierre para una fecha que ya tiene al menos un cierre VÁLIDO; para cambiarla se usa Rehacer o Anular. Nunca se borra un cierre.
- **RN-1b Cierres históricos (P18).** Los cierres guardados antes de la 2.12.0 se dejan como están: la actualización no anula, no modifica y no borra ninguno (tampoco el N.º 1231). Las fechas históricas que tienen 2 o 3 cierres siguen así y todos ellos quedan VÁLIDOS. Solo se corrigen a mano con Rehacer o Anular, con autorización y dentro de los plazos de RN-5.
- **RN-2 Estados.** Un cierre está VÁLIDO o ANULADO. Un VÁLIDO de una fecha anterior a hoy se muestra además como **Bloqueado** (no se cambia sin la autorización de RN-5). Un ANULADO indica si fue "Reemplazado por N.º X" (rehecho/modificado) o "Anulado sin reemplazo". Al desplegar, todos los cierres existentes quedan VÁLIDOS.
- **RN-3 Modificar = rehacer con versión nueva.** Modificar o rehacer un cierre crea un cierre nuevo VÁLIDO para la misma fecha; el anterior pasa a ANULADO, enlazado al nuevo ("Reemplazado por N.º X" / "Reemplaza al N.º Y"). Ambos quedan consultables.
- **RN-4 Autorización y motivo obligatorios, también el mismo día (P1).** Toda modificación, rehecho o anulación exige: (a) usuario y contraseña de un autorizador válido (RN-6) y (b) motivo escrito de al menos 10 caracteres sin contar espacios al inicio y al final (P11). Sin ambos, nada cambia.
- **RN-5 Alcance en el tiempo (P4, P5).**
  - Mismo día (la fecha del cierre es hoy): autoriza un supervisor o un administrador.
  - De 1 a 31 días atrás: solo autoriza un administrador.
  - Más de 31 días atrás: no se modifica, no se anula ni se crea; el servidor lo rechaza. Esto incluye los cierres históricos duplicados de más de 31 días, que quedan como están.
  - Crear el cierre de una fecha pasada (1 a 31 días) que no tiene cierre VÁLIDO (nunca se hizo o quedó "Anulado sin reemplazo") exige motivo y autorización de un administrador.
- **RN-6 Autorizador válido (P2).** Es válido solo si: el usuario existe, está **activo**, la contraseña es correcta, no está bloqueado (RN-7) y tiene facultad de autorizar para ese caso (RN-5).
  - Si quien ejecuta la operación tiene "Autorizar cierres de caja" (o es administrador) y tiene facultad para ese caso, puede autorizarse a sí mismo ingresando **su propia contraseña**.
  - Si quien ejecuta no tiene esa facultad, debe autorizar otra persona que sí la tenga.
  - En todos los casos se registra quién autorizó, aunque sea el mismo usuario que ejecuta.
  - Cualquier fallo produce el mismo mensaje genérico ("Autorización no válida"), sin indicar qué dato falló.
- **RN-7 Protección por intentos (P10).** Tras 5 intentos fallidos consecutivos de autorización con un mismo usuario autorizador, ese usuario queda bloqueado para autorizar cierres durante 15 minutos. El bloqueo solo afecta la autorización de cierres (no el inicio de sesión ni el resto del sistema). Cada intento fallido y cada bloqueo quedan registrados.
- **RN-8 Qué se puede cambiar (P3).** Al rehacer se recalculan los totales del sistema con los datos actuales de esa fecha (incluye recepciones tardías) y se pueden cambiar lo contado (efectivo y transferencias) y las observaciones. La fecha del cierre no se cambia nunca.
- **RN-9 Faltante (P7).** Un cierre con faltante (nuevo, rehecho o de fecha pasada) solo se guarda con autorización válida (RN-6, con el alcance de RN-5) y con **observación obligatoria**. Sin autorización o sin observación, no se guarda. Un cierre sin faltante del día, guardado por primera vez, no requiere autorización (comportamiento actual).
- **RN-10 Datos frescos.** Si entre generar el cierre en pantalla y guardarlo cambiaron los totales del sistema de esa fecha o el cierre vigente de la fecha, el guardado se rechaza con "Los datos cambiaron desde que generó el cierre; vuelva a generarlo" y nada cambia.
- **RN-11 Auditoría.** Cada acción (crear, crear con faltante, crear fecha pasada, modificar/rehacer, anular, intento fallido, bloqueo, acceso denegado) queda registrada con: acción, cierre afectado, usuario que la ejecutó, usuario que autorizó, fecha y hora, motivo, observación (si hubo faltante) y, para modificaciones, valores antes y después de cada campo que cambió. El registro no se puede editar ni borrar desde el sistema. Intentos fallidos y bloqueos solo los ven los administradores (P12).
- **RN-12 Lecturas solo de válidos.** Indicadores del Historial, Conciliación de pagos y aviso de la Torre de control usan solo cierres VÁLIDOS. Como los cierres históricos quedan VÁLIDOS (RN-1b), los indicadores de las fechas antiguas con 2 o 3 cierres **siguen sumando como hoy**, salvo que un autorizado anule alguno dentro de los plazos de RN-5 (P18).
- **RN-13 Control en el servidor.** Todas las reglas de acceso y autorización se aplican en el servidor, no solo en pantalla.
- **RN-14 Día del cierre (P13).** El día es el día calendario (00:00 a 23:59) según la fecha de recepción de las facturas. "Mismo día" significa que la fecha del cierre es la fecha de hoy.
- **RN-15 Aviso al administrador (P8).** Toda modificación, anulación, guardado con faltante o creación de fecha pasada genera un aviso visible para administradores en la Torre de control durante 24 horas.
- **RN-16 Desglose por fecha de asignación (P15, P16).** Las facturas de un cierre se separan en dos grupos según su fecha de asignación comparada con la fecha del cierre: "Asignadas el día del cierre" (fecha de asignación = fecha del cierre) y "de días anteriores" (fecha de asignación anterior a la fecha del cierre, **cualquiera que sea**, no solo el día anterior). El grupo "de días anteriores" muestra un total y **una línea por cada fecha de asignación** con su cantidad y monto. La suma de las líneas es igual al total del grupo y la suma de ambos grupos es igual al total del cierre. El desglose no cambia qué facturas entran en el cierre (sigue siendo por fecha de recepción). El desglose que se muestra de un cierre guardado es el vigente al guardarlo; al rehacerlo se recalcula.
- **RN-17 Opciones de impresión (P17).** Al imprimir o reimprimir, el usuario elige "Solo resumen" (opción por defecto) o "Resumen con detalle de facturas". El detalle completo de todas las facturas del cierre depende del #124. En esta iteración el detalle de las facturas de días anteriores está disponible, como mínimo, al imprimir el cierre recién generado.

## 4. Historias de usuario, criterios de aceptación y prioridad

### HU-1 Restringir el acceso al módulo — **Must**

Como administrador, quiero que solo los usuarios con permiso puedan ver y operar el Cierre de caja, para que nadie más genere, cambie o consulte cierres.

```gherkin
Escenario: Interno sin permiso
  Dado un usuario interno activo sin el permiso "Cierre de caja" ni permiso de panel administrativo
  Cuando abre el menú
  Entonces no ve la opción "Cierre de caja"
  Y si abre la dirección del módulo directamente, recibe el aviso estándar de acceso denegado

Escenario: Mensajero o cliente llamando al servidor (hallazgo de seguridad)
  Dado un usuario Delivery o Cliente con sesión iniciada
  Cuando llama directamente al servidor para generar, guardar, modificar, anular, listar o imprimir un cierre
  Entonces el 100 % de las llamadas se rechazan con acceso denegado
  Y no se crea, modifica ni devuelve ningún cierre
  Y queda registrado el intento (usuario, acción, fecha y hora)

Escenario: Sin sesión
  Dado una llamada sin sesión iniciada
  Cuando intenta cualquier acción del cierre
  Entonces se rechaza y nada cambia

Escenario: Usuario con permiso
  Dado un usuario interno activo con el permiso "Cierre de caja"
  Cuando abre el módulo
  Entonces puede generar, guardar, ver el Historial e imprimir

Escenario: Asignar el permiso
  Dado un administrador en la ficha de un usuario interno
  Cuando marca "Cierre de caja" o "Autorizar cierres de caja" y guarda
  Entonces el permiso se aplica con el mismo comportamiento que los demás permisos actuales

Escenario: Permisos iniciales al desplegar (P9)
  Dado el despliegue de esta funcionalidad
  Entonces Stiven (JOSE STIVEN HERNANDEZ PEREZ) tiene "Cierre de caja" y no tiene "Autorizar cierres de caja"
  Y Kelvin (kelvin de los santos) y GeboArt (GeboArt Dev) tienen "Cierre de caja" y "Autorizar cierres de caja"
  Y ningún otro usuario no administrador tiene acceso al módulo hasta que un administrador se lo asigne

Escenario: Stiven necesita autorización de otra persona (P9)
  Dado Stiven con el cierre VÁLIDO de hoy
  Cuando lo modifica, rehace, anula o guarda con faltante y se autoriza con su propio usuario y contraseña
  Entonces se rechaza con "Autorización no válida" y nada cambia
  Cuando autoriza Kelvin o GeboArt con sus credenciales válidas y un motivo válido
  Entonces la operación se guarda y la auditoría registra ejecutó Stiven y autorizó Kelvin o GeboArt
```

### HU-2 Ver el cierre existente del día — **Must**

Como operador de cierre, quiero ver el cierre ya guardado de una fecha cuando la genero, para saber que existe y decidir si hay que rehacerlo.

```gherkin
Escenario: Fecha con cierre válido
  Dado que la fecha 12/12/2026 tiene el cierre VÁLIDO N.º 1240
  Cuando genero el cierre de esa fecha
  Entonces veo el aviso "Ya existe el cierre N.º 1240 para el 12/12/2026"
  Y veo sus datos guardados (totales del sistema, contado, diferencia, observaciones, quién lo guardó y cuándo)
  Y el botón Guardar está deshabilitado
  Y está disponible la acción "Modificar / rehacer" (y "Anular")

Escenario: Fecha histórica con varios cierres válidos (P18)
  Dado que la fecha 11/12/2026 tiene los cierres VÁLIDOS N.º 1230 y N.º 1231, guardados antes de la 2.12.0
  Cuando genero el cierre de esa fecha
  Entonces veo el aviso "Ya existen 2 cierres para el 11/12/2026: N.º 1230 y N.º 1231"
  Y el botón Guardar está deshabilitado
  Y cada cierre ofrece sus acciones "Modificar / rehacer" y "Anular" según RN-5

Escenario: Totales actuales distintos de los guardados (recepciones tardías)
  Dado el cierre N.º 1240 del 12/12/2026 con 30 facturas y RD$ 40,000.00
  Y después de guardarlo se recibieron 3 facturas más con fecha de recepción 12/12/2026 por RD$ 4,500.00
  Cuando genero el cierre de esa fecha
  Entonces veo junto al cierre guardado la diferencia: "3 facturas recibidas después del cierre · RD$ 4,500.00"

Escenario: Fecha de hoy sin cierre
  Dado que hoy no tiene cierre VÁLIDO
  Cuando lo genero
  Entonces se comporta como hoy y puedo guardar sin autorización si no hay faltante
```

### HU-3 Modificar o rehacer el cierre del día con autorización y motivo — **Must**

Como operador de cierre, quiero rehacer el cierre de hoy con la autorización de un supervisor o administrador y un motivo, para corregir errores o incluir recepciones tardías sin duplicar el cierre.

```gherkin
Escenario: Rehacer con autorización de otra persona
  Dado el cierre VÁLIDO N.º 1240 de hoy y el usuario A sin "Autorizar cierres de caja"
  Cuando A pulsa "Modificar / rehacer", el sistema recalcula los totales, A ajusta lo contado y las observaciones,
    escribe el motivo "Faltaban 3 recepciones tardías" e ingresa usuario y contraseña del supervisor B
  Entonces se guarda el cierre N.º 1241 VÁLIDO para hoy, marcado "Reemplaza al N.º 1240"
  Y el N.º 1240 pasa a ANULADO, marcado "Reemplazado por N.º 1241", sin borrarse
  Y queda en la auditoría: acción "Modificación", ejecutó A, autorizó B, fecha y hora, motivo y valores antes y después
  Y hoy sigue habiendo exactamente 1 cierre VÁLIDO

Escenario: Autorización propia (P2)
  Dado el usuario B con "Autorizar cierres de caja" y el cierre VÁLIDO N.º 1240 de hoy
  Cuando B lo rehace, escribe un motivo válido y se autoriza con su propio usuario y contraseña
  Entonces se guarda el cierre nuevo
  Y la auditoría registra ejecutó B y autorizó B

Escenario: Sin permiso no se autoriza a sí mismo
  Dado el usuario A sin "Autorizar cierres de caja" ni panel administrativo
  Cuando A intenta autorizar su propia modificación con su usuario y contraseña
  Entonces ve "Autorización no válida" y nada cambia
  Y el intento queda registrado como fallido

Escenario: Modificación después de recepciones tardías
  Dado el cierre N.º 1240 de hoy y 3 facturas recibidas hoy después de guardarlo por RD$ 4,500.00
  Cuando se rehace con autorización
  Entonces el cierre nuevo incluye esas 3 facturas y sus totales del sistema aumentan en RD$ 4,500.00
  Y ninguna factura recibida hoy queda fuera del cierre válido de hoy

Escenario: Fecha no editable
  Dado el formulario de modificación
  Entonces la fecha del cierre se muestra y no se puede cambiar
  Y el servidor rechaza cualquier intento de cambiarla

Escenario: Contraseña incorrecta
  Dado la pantalla de autorización
  Cuando ingreso el usuario del supervisor B con una contraseña incorrecta
  Entonces veo "Autorización no válida"
  Y el cierre N.º 1240 sigue VÁLIDO y sin cambios
  Y el intento fallido queda registrado con el usuario que lo intentó, el usuario autorizador indicado, fecha y hora

Escenario: Autorizador inactivo o sin permiso
  Dado un usuario autorizador inactivo, o activo sin "Autorizar cierres de caja" ni panel administrativo
  Cuando se usan sus credenciales correctas
  Entonces veo el mismo mensaje "Autorización no válida" y nada cambia
  Y el intento queda registrado

Escenario: Motivo insuficiente (P11)
  Dado una autorización válida
  Cuando el motivo está vacío o tiene menos de 10 caracteres sin contar espacios al inicio y al final
  Entonces no se guarda y se indica "El motivo debe tener al menos 10 caracteres"

Escenario: Modificación con faltante (P7)
  Dado un rehecho cuyo contado es menor que el esperado
  Cuando guardo con autorización válida y con observación escrita
  Entonces se guarda el cierre nuevo con la diferencia negativa (faltante)
  Y la auditoría registra la acción, el autorizador y la observación
  Cuando guardo con autorización válida y la observación vacía
  Entonces no se guarda y se indica "La observación es obligatoria cuando hay faltante"

Escenario: Concurrencia, dos personas modificando a la vez
  Dado que los usuarios A y C abren "Modificar / rehacer" del cierre N.º 1240 al mismo tiempo
  Cuando A guarda primero con autorización válida (se crea el N.º 1241)
  Y C guarda después con autorización válida
  Entonces el guardado de C se rechaza con "Este cierre ya fue modificado por A a las HH:mm; vuelva a generarlo"
  Y hoy hay exactamente 1 cierre VÁLIDO (N.º 1241)
  Y el intento de C queda registrado como rechazo por concurrencia, no como intento fallido de contraseña

Escenario: Datos cambiaron entre generar y guardar
  Dado que generé el rehecho y antes de guardar se recibió otra factura de hoy
  Cuando guardo
  Entonces se rechaza con "Los datos cambiaron desde que generó el cierre; vuelva a generarlo" y nada cambia
```

### HU-4 Modificar el cierre de un día anterior con autorización — **Must**

Como administrador, quiero autorizar la corrección del cierre de un día anterior, para arreglar errores detectados después sin perder el rastro.

```gherkin
Escenario: Día anterior autorizado por administrador
  Dado el cierre VÁLIDO N.º 1235 del 10/12/2026 (Bloqueado) y hoy 12/12/2026
  Cuando un operador lo rehace con motivo y credenciales de un administrador activo
  Entonces se crea un cierre VÁLIDO nuevo para el 10/12/2026 y el N.º 1235 pasa a ANULADO enlazado
  Y la auditoría registra ejecutor, administrador que autorizó, fecha y hora, motivo y antes/después

Escenario: Administrador que se autoriza a sí mismo
  Dado un administrador que rehace el cierre del 10/12/2026
  Cuando se autoriza con su propio usuario y contraseña y un motivo válido
  Entonces se guarda y la auditoría registra ejecutó y autorizó el mismo administrador

Escenario: Día anterior con credenciales de supervisor no administrador (P4)
  Dado el mismo cierre del 10/12/2026
  Cuando se intenta autorizar con un supervisor que no es administrador
  Entonces se rechaza con "Autorización no válida" y nada cambia

Escenario: Límite de 31 días (P4)
  Dado hoy 12/12/2026
  Cuando un administrador intenta modificar o anular el cierre del 11/11/2026 (31 días atrás)
  Entonces se permite con motivo y autorización
  Cuando intenta modificar o anular el cierre del 10/11/2026 (32 días atrás)
  Entonces la acción no está disponible y el servidor la rechaza

Escenario: Fecha pasada sin cierre (P5)
  Dado el 09/12/2026 sin cierre VÁLIDO (nunca se hizo o se anuló sin reemplazo)
  Cuando un operador genera y guarda el cierre de esa fecha
  Entonces se exige motivo y autorización de un administrador
  Y con credenciales de un supervisor no administrador se rechaza con "Autorización no válida"
  Y una fecha pasada de más de 31 días no se puede crear
```

### HU-5 Anular un cierre — **Must**

Como administrador, quiero anular un cierre sin reemplazarlo, para eliminar de los totales un cierre que no debió existir (por ejemplo, un duplicado).

```gherkin
Escenario: Anular con autorización
  Dado el cierre VÁLIDO N.º 1240
  Cuando un usuario con permiso pulsa "Anular", escribe el motivo y un autorizador válido (RN-5, RN-6) ingresa sus credenciales
  Entonces el N.º 1240 pasa a ANULADO, marcado "Anulado sin reemplazo", sin borrarse
  Y la auditoría registra ejecutor, autorizador, fecha y hora y motivo
  Y si era el único cierre VÁLIDO de la fecha, la fecha queda sin cierre VÁLIDO

Escenario: Efecto en la Torre de control
  Dado que se anula sin reemplazo el único cierre de ayer
  Cuando se abre la Torre de control
  Entonces aparece el aviso "No hay cierre de caja de ayer"

Escenario: Cierre ya anulado
  Dado un cierre ANULADO
  Cuando se intenta anular o modificar
  Entonces la acción no está disponible y el servidor la rechaza
```

### HU-6 Historial con estados e indicadores solo de válidos — **Must**

Como administrador, quiero ver el estado de cada cierre y que los indicadores sumen solo los válidos, para que los totales reflejen el dinero real.

```gherkin
Escenario: Columna de estado
  Dado el Historial de cierres
  Entonces cada cierre muestra su estado: "Válido", "Válido · Bloqueado" (fecha anterior a hoy) o "Anulado"
  Y los anulados indican "Reemplazado por N.º X" o "Anulado sin reemplazo"
  Y los que reemplazan a otro indican "Reemplaza al N.º Y"

Escenario: Indicadores solo con válidos
  Dado un rango con 5 cierres VÁLIDOS y 2 ANULADOS
  Cuando veo los indicadores del Historial
  Entonces cantidad y montos suman exactamente los 5 VÁLIDOS (diferencia 0.00 contra la suma manual)

Escenario: Fechas históricas con varios cierres (P18)
  Dado un rango que incluye fechas anteriores a la 2.12.0 con 2 o 3 cierres VÁLIDOS
  Cuando veo los indicadores del Historial
  Entonces esas fechas suman todos sus cierres, igual que antes de la actualización (diferencia 0.00 contra los indicadores previos al despliegue)

Escenario: Filtro de anulados
  Dado el Historial
  Entonces por defecto se muestran solo los VÁLIDOS
  Y un filtro permite ver "Válidos", "Anulados" o "Todos"
  Y los anulados mostrados nunca entran en los indicadores

Escenario: Conciliación de pagos
  Dado una fecha con un cierre ANULADO y uno VÁLIDO
  Cuando abro la Conciliación de pagos de esa fecha
  Entonces el resultado (cuadrado / faltante / sobrante) se calcula solo con el VÁLIDO
  Y una fecha cuyo único cierre está ANULADO aparece como "sin cierre"
```

### HU-7 Registro de auditoría visible — **Must**

Como administrador, quiero ver el historial de cambios de cada cierre, para saber quién lo guardó, quién autorizó, cuándo, por qué y qué cambió.

```gherkin
Escenario: Ver la auditoría de un cierre
  Dado el cierre N.º 1241 que reemplazó al N.º 1240
  Cuando abro "Ver historial de cambios" desde el Historial
  Entonces veo, de más reciente a más antiguo, cada acción de la cadena 1240 → 1241:
    creación (quién guardó, fecha y hora), modificación (ejecutó, autorizó, fecha y hora, motivo)
  Y para la modificación, una tabla campo | antes | después con los campos que cambiaron
    (cantidad de facturas, totales del sistema, desglose de días anteriores, efectivo contado, transferencias contadas, diferencia, observaciones)
  Y si el ejecutor y el autorizador son la misma persona, ambos campos muestran su nombre

Escenario: Intentos fallidos y bloqueos solo para administradores (P12)
  Dado intentos fallidos de autorización sobre un cierre
  Cuando un administrador abre su historial de cambios
  Entonces ve cada intento fallido (quién intentó, autorizador indicado, fecha y hora) y los bloqueos aplicados
  Cuando lo abre un usuario con "Cierre de caja" o "Autorizar cierres de caja" que no es administrador
  Entonces ve las acciones realizadas, pero no los intentos fallidos ni los bloqueos
  Y el servidor tampoco se los devuelve

Escenario: Inalterable
  Dado cualquier registro de auditoría
  Entonces no existe opción en el sistema para editarlo ni borrarlo
```

### HU-8 Impresión y reimpresión: marcas y opciones de detalle — **Must** (sube de Should por la decisión P17)

Como supervisor, quiero que el ticket indique si el cierre fue anulado o es una modificación y poder elegir si imprimo solo el resumen o también el detalle de facturas, para que no circule un papel con datos que ya no valen y para cuadrar con los mensajeros cuando haga falta.

```gherkin
Escenario: Reimprimir un anulado (P14)
  Dado el cierre ANULADO N.º 1240
  Cuando lo reimprimo
  Entonces el ticket muestra en grande la marca "ANULADO", la fecha y hora de anulación y "Reemplazado por N.º 1241" (o "Sin reemplazo")

Escenario: Imprimir un cierre que reemplaza a otro
  Dado el cierre VÁLIDO N.º 1241 que reemplaza al N.º 1240
  Cuando lo imprimo
  Entonces el ticket muestra "MODIFICADO · Reemplaza al N.º 1240", el motivo y el nombre de quien autorizó
  Y conserva las firmas "CAJERO EN TURNO" y "AUDITOR / SUPERVISOR"

Escenario: Cierre con faltante autorizado
  Dado un cierre VÁLIDO guardado con faltante
  Cuando lo imprimo
  Entonces el ticket muestra "FALTANTE AUTORIZADO", el nombre de quien autorizó y la observación

Escenario: Cierre válido original
  Dado un cierre VÁLIDO sin faltante que no reemplaza a ninguno
  Cuando lo imprimo con "Solo resumen"
  Entonces el ticket es igual al actual, más el desglose de HU-14

Escenario: Elegir el tipo de impresión (P17)
  Dado cualquier cierre, recién generado o guardado
  Cuando pulso Imprimir o Reimprimir
  Entonces el sistema me deja elegir "Solo resumen" o "Resumen con detalle de facturas"
  Y "Solo resumen" viene seleccionado por defecto
  Y si confirmo sin cambiar la elección, se imprime solo el resumen

Escenario: Detalle de días anteriores al imprimir el cierre recién generado (P17)
  Dado el cierre del 12/12/2026 recién generado en pantalla con 25 facturas de días anteriores
  Cuando imprimo con "Resumen con detalle de facturas"
  Entonces el ticket incluye, después del resumen, la lista de las 25 facturas de días anteriores
    con número de factura, fecha de asignación, mensajero y monto
  Y la suma de la lista es igual al total "de días anteriores" del resumen (diferencia 0.00)

Escenario: Detalle completo de todas las facturas depende del #124 (P17)
  Dado que el #124 aún no está entregado
  Cuando reimprimo un cierre guardado con "Resumen con detalle de facturas"
  Entonces el sistema informa "El detalle de facturas de cierres guardados estará disponible próximamente" y ofrece imprimir solo el resumen
  Y cuando el #124 se entregue, la opción imprimirá el detalle de todas las facturas del cierre
  [Probable: el comportamiento exacto en reimpresiones antes del #124 se deduce de que el cierre guardado no conserva hoy la lista de sus facturas]
```

### HU-9 Protección ante intentos repetidos de contraseña — **Must**

Como administrador, quiero que se bloqueen las autorizaciones tras varios intentos fallidos, para impedir que se adivine la contraseña de un supervisor.

```gherkin
Escenario: Bloqueo al 5.º intento (P10)
  Dado que se han hecho 4 intentos fallidos consecutivos con el autorizador B
  Cuando se hace el 5.º intento fallido
  Entonces B queda bloqueado para autorizar cierres durante 15 minutos
  Y durante ese tiempo cualquier intento con B, aun con la contraseña correcta, se rechaza con "Autorización no válida"
  Y el bloqueo queda registrado

Escenario: Fin del bloqueo
  Dado que pasaron 15 minutos desde el bloqueo de B
  Cuando se autoriza con las credenciales correctas de B
  Entonces la autorización se acepta y el contador de fallidos vuelve a 0

Escenario: Éxito reinicia el contador
  Dado 3 intentos fallidos con B
  Cuando el siguiente intento es correcto
  Entonces el contador de B vuelve a 0

Escenario: Autorización propia también cuenta
  Dado que B intenta autorizarse a sí mismo con su contraseña incorrecta
  Entonces cada fallo cuenta para el mismo contador de B

Escenario: El bloqueo no afecta el resto del sistema
  Dado B bloqueado para autorizar cierres
  Entonces B puede seguir iniciando sesión y usando el resto del sistema
```

### HU-10 Cierres históricos con varios cierres por fecha — **Must** (redefinida por la decisión P18, que reemplaza a la P6)

Como dueño, quiero que los cierres guardados antes de esta versión se queden como están y que la regla de un cierre por día rija desde la implementación, para no alterar datos históricos sin una revisión caso por caso.

Decisión literal del dueño: «Yo dejaría lo que está como está y considerar a partir de la implementación».

```gherkin
Escenario: La actualización no toca los cierres existentes
  Dado que en producción hay 36 fechas con 2 o 3 cierres, de junio a diciembre de 2026
  Cuando se instala la versión 2.12.0
  Entonces ningún cierre existente se anula, se modifica ni se borra (tampoco el N.º 1231)
  Y todos los cierres existentes quedan en estado VÁLIDO
  Y la cantidad de cierres y sus montos son idénticos antes y después de la actualización (diferencia 0)

Escenario: Indicadores de fechas antiguas sin cambios
  Dado una fecha anterior a la 2.12.0 con 2 o 3 cierres VÁLIDOS
  Cuando se consulta el Historial o la Conciliación de pagos de esa fecha
  Entonces suman como hoy, con todos sus cierres

Escenario: La regla de un cierre por día rige desde la 2.12.0
  Dado la versión 2.12.0 instalada
  Cuando alguien intenta guardar un segundo cierre para una fecha que ya tiene al menos un cierre VÁLIDO
  Entonces se rechaza y se le indica usar "Modificar / rehacer" o "Anular"
  Y toda fecha cerrada desde la 2.12.0 tiene como máximo 1 cierre VÁLIDO

Escenario: Corrección manual dentro del plazo (ejemplo del N.º 1231)
  Dado los cierres VÁLIDOS N.º 1230 y N.º 1231 del 11/12/2026 y hoy dentro de los 31 días siguientes
  Cuando un administrador anula el N.º 1231 desde la pantalla con el motivo "Duplicado del cierre N.º 1230" y su autorización
  Entonces el N.º 1231 queda ANULADO "Anulado sin reemplazo", sin borrarse, y el N.º 1230 sigue VÁLIDO
  Y desde ese momento los indicadores del 11/12/2026 cuentan solo el N.º 1230
  Y la acción queda en la auditoría

Escenario: Fechas históricas fuera de plazo
  Dado una fecha histórica con 2 cierres VÁLIDOS de hace más de 31 días
  Cuando un administrador intenta anular o rehacer alguno
  Entonces la acción no está disponible y el servidor la rechaza (RN-5)
  Y esa fecha sigue sumando sus 2 cierres
```

### HU-11 Aviso al administrador de modificaciones — **Should** (incluida por decisión del dueño, P8)

Como administrador, quiero enterarme cuando se modifica o anula un cierre, para revisarlo sin buscarlo.

```gherkin
Escenario: Aviso en la Torre de control
  Dado que se modificó, anuló, guardó con faltante o creó en fecha pasada un cierre
  Cuando un administrador abre la Torre de control dentro de las 24 horas siguientes
  Entonces ve el aviso "Cierres de caja modificados o anulados: N" con enlace al historial de cambios

Escenario: Vencimiento del aviso
  Dado que pasaron más de 24 horas desde la última de esas acciones
  Entonces el aviso ya no se muestra

Escenario: Solo administradores
  Dado un usuario que no es administrador
  Cuando abre la Torre de control
  Entonces no ve el aviso
```

### HU-12 Notas de versión — **Must** (regla del proyecto)

```gherkin
Escenario: Novedades
  Dado que la entrega cambia algo visible
  Entonces las novedades de la versión explican en lenguaje sencillo, con "Dónde:", la modificación y anulación con autorización, el faltante autorizado, los estados del Historial, los nuevos permisos, el desglose de facturas de días anteriores y las opciones de impresión
  Y el aviso de novedades se limita a usuarios Internos
```

### HU-13 Guardar un cierre con faltante con autorización — **Must** (nueva, por decisión del dueño, P7)

Como operador de cierre, quiero guardar un cierre con faltante cuando un supervisor o administrador lo autoriza y explico la causa, para no dejar el día sin cierre.

```gherkin
Escenario: Primer cierre del día con faltante autorizado
  Dado que hoy no tiene cierre y el contado es RD$ 500.00 menor que el esperado
  Cuando guardo con observación "Mensajero X entrega RD$ 500.00 mañana" y autorización válida de un supervisor o administrador
  Entonces se guarda el cierre VÁLIDO con diferencia −500.00
  Y la auditoría registra "Guardado con faltante", ejecutor, autorizador, fecha y hora y la observación

Escenario: Faltante sin autorización
  Dado un cierre con faltante
  Cuando intento guardarlo sin autorización o con autorización no válida
  Entonces no se guarda y se indica que el faltante requiere autorización

Escenario: Faltante sin observación
  Dado un cierre con faltante y autorización válida
  Cuando la observación está vacía o solo tiene espacios
  Entonces no se guarda y se indica "La observación es obligatoria cuando hay faltante"

Escenario: Faltante de un día anterior
  Dado un cierre con faltante de una fecha de 1 a 31 días atrás
  Entonces solo lo autoriza un administrador (RN-5)

Escenario: Sin faltante no cambia nada
  Dado un cierre cuadrado o con sobrante, guardado por primera vez para hoy
  Cuando lo guardo
  Entonces no se pide autorización (comportamiento actual)

Escenario: Impacto en la Conciliación
  Dado un cierre VÁLIDO guardado con faltante autorizado
  Cuando abro la Conciliación de pagos de esa fecha
  Entonces aparece como "Faltante" con el monto guardado
```

### HU-14 Señalar las facturas de días anteriores recibidas en el cierre de hoy — **Must** (nueva, por decisión del dueño, P15 y P16)

Como operador de cierre, quiero ver qué facturas y cuánto dinero del cierre corresponden a facturas asignadas en días anteriores, para saber que se están recibiendo hoy facturas de días pasados y cuadrar con los mensajeros.

Requisito literal del dueño: «Si facturas asignadas del día anterior pasan al siguiente cierre, se debe indicar que son facturas del día anterior que se están recibiendo en el cierre de hoy.»

```gherkin
Escenario: Desglose en la pantalla de cierre
  Dado el cierre del 12/12/2026 con 40 facturas recibidas ese día por RD$ 52,000.00
  Y 25 de ellas por RD$ 30,000.00 fueron asignadas antes del 12/12/2026
  Y 15 por RD$ 22,000.00 fueron asignadas el 12/12/2026
  Cuando el cajero genera el cierre
  Entonces ve el bloque "De días anteriores (recibidas hoy): 25 facturas · RD$ 30,000.00"
  Y ve separado "Asignadas hoy: 15 facturas · RD$ 22,000.00"
  Y la suma de ambos bloques es igual al total del cierre (40 facturas · RD$ 52,000.00, diferencia 0.00)

Escenario: Cualquier fecha anterior, una línea por fecha (P16)
  Dado que las 25 facturas de días anteriores del cierre del 12/12/2026 tienen estas fechas de asignación:
    | fecha de asignación | facturas | monto         |
    | 11/12/2026          | 20       | RD$ 24,000.00 |
    | 09/12/2026          | 4        | RD$ 5,000.00  |
    | 03/12/2026          | 1        | RD$ 1,000.00  |
  Cuando el cajero genera el cierre
  Entonces las tres fechas aparecen dentro del bloque "de días anteriores", no solo la del día anterior
  Y el bloque muestra una línea por fecha: "11/12/2026: 20 facturas · RD$ 24,000.00", "09/12/2026: 4 facturas · RD$ 5,000.00" y "03/12/2026: 1 factura · RD$ 1,000.00"
  Y la suma de las líneas es igual al total del bloque (25 facturas · RD$ 30,000.00, diferencia 0.00)

Escenario: Lista de las facturas de días anteriores
  Dado el bloque "de días anteriores" con 25 facturas
  Cuando el cajero abre su detalle
  Entonces ve una lista de las 25 facturas con número de factura, fecha de asignación, mensajero y monto
  Y la suma de los montos de la lista es RD$ 30,000.00

Escenario: Sin facturas de días anteriores
  Dado un cierre en el que todas las facturas fueron asignadas el mismo día del cierre
  Cuando se genera
  Entonces el bloque "de días anteriores" muestra "0 facturas · RD$ 0.00" y ninguna línea por fecha

Escenario: Ticket impreso
  Dado un cierre guardado con 25 facturas de días anteriores por RD$ 30,000.00 y 15 asignadas el día del cierre por RD$ 22,000.00
  Cuando se imprime o se reimprime (incluso con "Solo resumen")
  Entonces el ticket muestra "De días anteriores: 25 facturas · RD$ 30,000.00" con una línea por fecha de asignación
  Y "Asignadas el día del cierre: 15 facturas · RD$ 22,000.00"

Escenario: Historial
  Dado el mismo cierre guardado
  Cuando se consulta en el Historial
  Entonces la fila del cierre muestra la cantidad y el monto de días anteriores separados de los asignados el día del cierre
  Y al abrirla se ven las líneas por fecha de asignación
  Y los valores son los guardados con el cierre, aunque después cambien los datos de las facturas

Escenario: Al rehacer se recalcula el desglose
  Dado el cierre N.º 1240 del 12/12/2026 con 25 facturas de días anteriores por RD$ 30,000.00
  Y después de guardarlo se recibieron 2 facturas más asignadas el 11/12/2026 por RD$ 3,000.00
  Cuando se rehace con autorización
  Entonces el cierre nuevo muestra "De días anteriores: 27 facturas · RD$ 33,000.00" y la línea del 11/12/2026 sube a 22 facturas · RD$ 27,000.00
  Y la auditoría muestra el desglose antes y después
  Y el cierre anulado conserva su desglose original (25 facturas · RD$ 30,000.00)

Escenario: El desglose no cambia qué facturas entran
  Dado cualquier cierre
  Entonces las facturas incluidas siguen siendo las recibidas en la fecha del cierre (#125)
  Y el desglose solo las clasifica por fecha de asignación
```

## 5. Fuera de alcance

- Detalle de facturas por cierre y que el cierre siguiente tome lo recibido y aún no cerrado (#124). Esta spec solo permite rehacer el cierre de la fecha para incluir recepciones tardías.
- Imprimir el detalle completo de todas las facturas de un cierre, y el detalle de facturas en reimpresiones de cierres guardados: depende del #124 (P17). En esta iteración solo se garantiza el detalle de días anteriores al imprimir el cierre recién generado.
- Anular, modificar o depurar de forma automática los cierres históricos duplicados (36 fechas): se dejan como están (P18). Las fechas históricas de más de 31 días no se pueden corregir.
- Cambiar el criterio de fecha de recepción ni el cálculo de los totales del sistema (#125, ya entregado en 2.11.11).
- Borrar cierres o registros de auditoría.
- Cambiar la fecha de un cierre existente.
- Modificar, anular o crear cierres de más de 31 días atrás.
- Crear roles "Supervisor" o "Cajero" como entidades nuevas: se usan permisos asignables.
- Corregir el patrón de autorización de "Eliminar facturas" (registrar autorizador, comprobar activo, bloqueo por intentos). Se recomienda un issue aparte que reutilice estas mismas reglas.
- Mostrar en pantalla la bitácora general de eventos del sistema (solo se muestra la auditoría de cierres).
- Bloqueo de inicio de sesión por intentos fallidos (solo se bloquea la autorización de cierres).
- Notificaciones por correo, WhatsApp o push (el aviso es solo en la Torre de control).
- Recalcular el desglose de HU-14 en cierres guardados antes de esta versión.
- `Conciliacion_Pago.js` líneas 248-250 (fix aparte ya registrado en el #116).

## 6. Métricas de éxito

- 0 fechas con más de un cierre VÁLIDO entre las cerradas desde la 2.12.0, verificable con consulta de solo lectura.
- 0 cierres existentes anulados, modificados o borrados por la actualización: cantidad de cierres, estados y montos idénticos antes y después de instalar la 2.12.0 (las 36 fechas históricas con 2 o 3 cierres siguen igual).
- Indicadores del Historial de fechas anteriores a la 2.12.0 sin anulaciones manuales: diferencia 0.00 contra los mismos indicadores antes del despliegue.
- 100 % de las llamadas al servidor del cierre hechas por Delivery, Cliente, internos sin permiso o sin sesión son rechazadas (prueba con al menos 1 usuario de cada tipo y todas las acciones).
- 100 % de las modificaciones, anulaciones, guardados con faltante y creaciones de fecha pasada tienen ejecutor, autorizador registrado (aunque sea el mismo), fecha y hora y motivo de al menos 10 caracteres; en modificaciones, antes/después.
- 100 % de los cierres VÁLIDOS con faltante tienen autorización y observación no vacía.
- 0 operaciones aceptadas con contraseña incorrecta, autorizador inactivo, sin facultad para el caso, bloqueado o fuera del límite de 31 días.
- 0 operaciones de Stiven autorizadas por él mismo; 100 % autorizadas por Kelvin, GeboArt o un administrador.
- 0 autorizaciones de días anteriores dadas por un supervisor no administrador.
- Indicadores del Historial y resultado de la Conciliación: diferencia 0.00 contra la suma manual de solo los cierres VÁLIDOS del rango.
- Tras rehacer un cierre, 0 facturas RECIBIDAS de esa fecha fuera del cierre VÁLIDO.
- 100 % de los cierres guardados desde esta versión cumplen: días anteriores + asignadas el día del cierre = total, y suma de las líneas por fecha = total de días anteriores (cantidad y monto, diferencia 0.00), igual en pantalla, ticket e Historial.
- 100 % de las impresiones usan "Solo resumen" salvo que el usuario elija otra opción; 100 % de las impresiones con detalle del cierre recién generado listan todas sus facturas de días anteriores (diferencia 0.00 contra el resumen).
- Bloqueo efectivo en el 5.º intento fallido en el 100 % de las pruebas, con duración de 15 minutos ± 1 minuto.
- 0 intentos fallidos o bloqueos devueltos a usuarios no administradores.
- 0 cierres ni registros de auditoría borrados.

## 7. Decisiones del dueño (12/12/2026)

1. **P1 Mismo día:** también exige contraseña de autorización, además del motivo (RN-4, HU-3).
2. **P2 Autorización propia:** si quien hace o modifica el cierre tiene "Autorizar cierres de caja", puede autorizarse con su propia contraseña; si no lo tiene, autoriza otra persona que sí lo tenga. Siempre se registra quién autorizó (RN-6, HU-3, HU-7). Cambia la recomendación inicial (otra persona siempre).
3. **P3 Qué se cambia:** se recalculan los totales del sistema y se pueden cambiar lo contado y las observaciones; la fecha nunca (RN-8).
4. **P4 Hasta cuándo:** supervisor solo el mismo día; administrador hasta 31 días atrás (RN-5, HU-4).
5. **P5 Fecha pasada sin cierre:** crearla requiere autorización de un administrador (RN-5, HU-4).
6. **P6 Duplicado del 11/12:** ~~se anula el N.º 1231 con un motivo, sin borrarlo~~. **Reemplazada por la P18 (12/12/2026).**
7. **P7 Faltante:** con autorización sí se puede guardar un cierre con faltante, y en ese caso la observación es obligatoria (RN-9, HU-3, HU-13). Cambia la recomendación inicial (mantener el bloqueo).
8. **P8 Aviso:** sí, aviso de 24 horas en la Torre de control para administradores (RN-15, HU-11, que pasa de Could a Should).
9. **P9 Permisos al desplegar (confirmada):** Stiven (JOSE STIVEN HERNANDEZ PEREZ) recibe solo "Cierre de caja", sin "Autorizar cierres de caja"; Kelvin (kelvin de los santos) y GeboArt (GeboArt Dev) reciben los dos permisos. Cuando Stiven necesite modificar, rehacer, anular o guardar con faltante, autoriza Kelvin o GeboArt (sección 2, HU-1).
10. **P10 Intentos:** 5 intentos fallidos y 15 minutos de bloqueo, solo para la autorización de cierres (RN-7, HU-9).
11. **P11 Motivo:** mínimo 10 caracteres (RN-4, HU-3).
12. **P12 Intentos fallidos visibles:** solo para administradores (RN-11, HU-7).
13. **P13 Día del cierre:** día calendario según la fecha de recepción (RN-14).
14. **P14 Reimpresión de anulados:** sí, con la marca "ANULADO" (HU-8).
15. **P15 Facturas de días anteriores (requisito añadido el 12/12/2026):** «Si facturas asignadas del día anterior pasan al siguiente cierre, se debe indicar que son facturas del día anterior que se están recibiendo en el cierre de hoy.» En la pantalla de cierre se muestran cantidad y monto de días anteriores separados de los asignados hoy, con la lista de esas facturas (fecha de asignación y mensajero); el ticket y el Historial muestran el desglose; al rehacer se recalcula (RN-16, HU-14, Must).
16. **P16 Cualquier fecha anterior (12/12/2026):** el desglose "de días anteriores" agrupa cualquier fecha de asignación anterior a la del cierre, no solo el día anterior, con una línea por fecha (cantidad y monto). El texto es "de días anteriores" (RN-16, HU-14).
17. **P17 Opciones de impresión (12/12/2026):** al imprimir o reimprimir, el usuario elige "Solo resumen" (por defecto) o "Resumen con detalle de facturas". El detalle completo de todas las facturas del cierre depende del #124; el detalle de días anteriores debe estar disponible al menos al imprimir el cierre recién generado (RN-17, HU-8, que pasa de Should a Must).
18. **P18 Cierres históricos (12/12/2026, reemplaza a la P6):** en producción hay 36 fechas con 2 o 3 cierres, de junio a diciembre de 2026. Decisión literal: «Yo dejaría lo que está como está y considerar a partir de la implementación». La actualización no anula ni modifica ningún cierre existente, tampoco el N.º 1231. La regla de un solo cierre válido por fecha se aplica a los cierres guardados desde la versión 2.12.0. Una fecha histórica solo se corrige con Rehacer o Anular, con autorización y dentro de los plazos de P4 (31 días para el administrador); por ejemplo, un administrador puede anular el N.º 1231 desde la pantalla. Los indicadores del Historial de esas fechas antiguas siguen sumando como hoy (RN-1, RN-1b, RN-2, RN-5, RN-12, HU-2, HU-6, HU-10).

### Pendiente de confirmar

- [Probable] Un administrador puede autorizar sus propias operaciones (aplicación de P2 a quien ya tiene facultad de autorizar). Confirmar si el dueño opina distinto.
- [Probable] Antes del #124, al reimprimir un cierre guardado con "Resumen con detalle de facturas" el sistema avisa que el detalle no está disponible y ofrece imprimir solo el resumen (HU-8). Confirmar si el dueño prefiere otra salida.
- [Especulando] Rehacer en una fecha histórica que tiene 2 o 3 cierres VÁLIDOS: la decisión P18 no precisa si el cierre nuevo reemplaza solo al cierre elegido o a todos los VÁLIDOS de esa fecha. Recomendación: que reemplace a todos los VÁLIDOS de la fecha (todos pasan a ANULADO "Reemplazado por N.º X"), para que la fecha quede con un solo cierre. Pendiente de decisión del dueño.

## 8. Relación con issues

- **#122 (abierto):** issue de trabajo de esta spec; se completa con ella. Esta spec concilia su propuesta (rehacer con motivo, días anteriores solo administrador, estados y filtros) con el pedido del dueño (autorización de supervisor o administrador), y añade el control de acceso del servidor (hallazgo de seguridad), la protección por intentos, el faltante autorizado, la auditoría visible, el desglose de facturas de días anteriores y las opciones de impresión. Los duplicados históricos no se depuran (P18).
- **#125 (entregado, 2.11.11):** cierre por fecha de recepción y rechazo de un segundo cierre por fecha. Esta spec mantiene la regla de un solo cierre válido y abre la vía controlada para rehacerlo. HU-14 hace visible el efecto de ese criterio (facturas de días anteriores recibidas hoy).
- **#124 (priorizado):** detalle de facturas por cierre y arrastre de lo pendiente. Queda fuera; mientras tanto, rehacer con autorización es el remedio para las recepciones tardías. Cuando se haga #124, deberá definir cómo se comporta el detalle de un cierre ANULADO y de su reemplazo, habilitar el detalle completo de facturas en la impresión y la reimpresión (P17) y podrá apoyar la lista de HU-14 en el detalle guardado.

Spec aprobada por el dueño el 12/12/2026; lista para el ADR.

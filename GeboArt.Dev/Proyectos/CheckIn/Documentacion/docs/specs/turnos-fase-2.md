# Spec: Turnos, fase 2 (publicación, salida anticipada, feriados y redondeo)

Fecha: 2026-10-13 · Estado: aprobada por el dueño el 2026-10-13 (todas las ★)
Fuentes: `docs/specs/turnos.md` (aprobada el 2026-10-12; H14-H17 quedaron como Could y P11, P12 y P13), `docs/qa/turnos.md` (QA aprobado en la vuelta 3), decisión del dueño del 2026-10-13 de incluir las cuatro historias Could, diseño Stitch `checkin_turnos/` ("Semana 43 (Borrador sin publicar)", "Publicar turnos · 3 nuevos") y `checkin_configuraci_n/` ("Regla de redondeo de ponches": Sin redondeo, 5, 10 y 15 min), solo como referencia visual.
Esta spec **amplía** `docs/specs/turnos.md` y no la modifica. Todo lo que no se cambia aquí (glosario, H1-H13, permisos, casos borde) sigue vigente. Para H14 se deja sin efecto la ★ de P11 ("fuera de esta entrega"): el dueño pide incluirlo.

## 1. Objetivo
Con la primera entrega de Turnos, administración, RRHH y supervisores programan la semana y ven tardanzas y ausencias. Faltan cuatro piezas que piden las pymes de retail y restaurantes antes de pasar a pre-nómina: armar la semana sin que el empleado vea cambios a medias, ver quién se fue antes de terminar su turno, marcar los feriados de la empresa en el calendario y aplicar su política de redondeo al calcular las horas trabajadas.

## 2. Glosario (nuevo o ampliado; el resto es el de `docs/specs/turnos.md`)
- **Versión publicada**: los turnos que ve el empleado en `/marcar` (H12) y con los que se calculan el estado de asistencia (H6), los KPIs del Dashboard y la columna "Turno" de Asistencia (H13) (ver P18).
- **Borrador**: la versión que ven y editan ADMIN, HR y SUPERVISOR en el calendario. Incluye los cambios todavía no publicados.
- **Cambio sin publicar**: un empleado y día cuyo turno en el borrador es distinto del publicado (turno nuevo, turno quitado o turno con otra plantilla u horario). Se cuenta **uno por empleado y día**, sin importar cuántas veces se editó; si el borrador vuelve a quedar igual a lo publicado, deja de contar.
- **Publicar**: copiar a la versión publicada todos los cambios sin publicar de la semana y sucursal que se está viendo (ver P17).
- **Salida asociada**: la última salida (aprobada o pendiente; las rechazadas no cuentan) del empleado posterior a la entrada asociada, hasta 4 h después del fin del turno y sin pasar del inicio de su siguiente turno (ver P23). Se usa la hora del marcaje, también en los diferidos.
- **Salida anticipada**: hay salida asociada y fue antes del fin del turno. **N** = minutos completos entre la salida y la hora de fin. Se muestra "Salió N min antes" solo si N es mayor que la tolerancia del turno (ver P24). No es un estado nuevo: es una marca adicional que convive con el estado de H6 ("Puntual", "Tardanza N min").
- **Feriado**: una fecha y un nombre registrados por la empresa. Uno por fecha y empresa. Solo informativo (ver P26).
- **Redondeo**: 0 (sin redondeo), 5, 10 o 15 minutos, uno por empresa. Cada marcaje (entrada, salida, inicio y fin de descanso) se lleva al múltiplo más cercano del valor elegido; en el empate exacto, hacia arriba (ver P28). Ejemplo con 15 min: 07:07:29 → 07:00 y 07:07:30 → 07:15.
- **Horas trabajadas de un turno**: tiempo entre la entrada asociada y la salida asociada, ya redondeadas, menos los descansos marcados entre ellas, también redondeados (ver P30), y menos los tramos fuera entre una salida intermedia y la siguiente entrada (decisión del dueño 2026-10-13: sin permiso aprobado, ese tramo es tiempo no trabajado; con permiso aprobado se tratará en la spec de Permisos). Solo existen si hay entrada y salida asociadas. Se muestran en horas y minutos completos ("7 h 14 min"; "7 h" si no hay minutos).
- **El redondeo nunca cambia**: el estado de asistencia, los minutos de tardanza, la salida anticipada, la asociación de marcajes ni la fecha a la que pertenece un marcaje. Todo eso usa la hora real (ver P13 de la spec original y P28).

## 3. Historias de usuario

| # | MoSCoW | Historia |
|---|---|---|
| H14 | Must | Como admin, RRHH o supervisor, quiero armar la semana como borrador y publicarla con un botón que muestre cuántos cambios faltan por publicar, para que los empleados no vean cambios a medias. |
| H15 | Must | Como admin o RRHH, quiero ver en el calendario las salidas anticipadas respecto al fin del turno, con la misma tolerancia que la entrada, para revisarlas antes de la nómina. |
| H16 | Must | Como admin o RRHH, quiero registrar, editar y eliminar los feriados de mi empresa y verlos en la cabecera del día en el calendario, para planificar esos días. |
| H17 | Must | Como admin o RRHH, quiero configurar el redondeo de marcajes (0, 5, 10 o 15 min) y ver las horas trabajadas de cada turno ya redondeadas, para aplicar mi política al cálculo de horas sin afectar la tardanza. |
| H19 | Should | Como empleado, quiero ver en "Ver mis turnos" los feriados de mis dos semanas, para saber qué días son feriado en mi empresa. |
| H20 | Should | Como admin, RRHH o supervisor, quiero ver la salida anticipada también en la lista de marcajes, para no tener que abrir el calendario. |
| H21 | Could | Como admin, RRHH o supervisor, quiero descartar los cambios sin publicar de la semana, para volver a lo que ya ven los empleados. |
| H22 | Could | Como admin, RRHH o supervisor, quiero un aviso cuando otra semana de la sucursal tenga cambios sin publicar, para no olvidar publicarla. |
| H23 | Won't (esta entrega) | Notificaciones de publicación (correo, push, WhatsApp), publicación programada, precarga de feriados oficiales RD (ver P25), recargo o pago de feriados, KPI de salidas anticipadas en el Dashboard y estado "Sin salida". |

(H18 queda reservada: es la historia Won't de `docs/specs/turnos.md`.)

## 4. Criterios de aceptación (Gherkin)

### H14 Borrador y publicación (Must)
```gherkin
Escenario: Un cambio queda en borrador
  Dado que la semana del 19/10 de "Piantini" está publicada y Ana no tiene turno el martes 20/10
  Cuando le asigno "Matutino" el martes 20/10
  Entonces su celda muestra "Matutino", su horario y la marca de texto "Sin publicar"
  Y el botón muestra "Publicar (1)"
  Y la cabecera de la semana muestra "Borrador: 1 cambio sin publicar"
  Y la empleada Ana, en /marcar, sigue viendo el martes 20/10 como "Libre"

Escenario: Conteo por empleado y día
  Dado que la semana del 19/10 de "Piantini" no tiene cambios sin publicar
  Cuando asigno "Matutino" a Ana el martes, lo cambio a "Vespertino", asigno "Cierre" a Luis el viernes y quito el turno publicado de Carlos el lunes
  Entonces el botón muestra "Publicar (3)"
  Y la celda de Carlos el lunes muestra "Libre", "Sin publicar" y el turno que se quitará ("Antes: Matutino 07:00 a. m. - 03:00 p. m.")

Escenario: Deshacer a mano
  Dado que asigné "Matutino" a Ana el martes y el botón muestra "Publicar (1)"
  Cuando quito ese turno
  Entonces la celda queda "Libre" sin la marca "Sin publicar" y el botón muestra "Publicar" sin número y deshabilitado, con el texto "No hay cambios sin publicar"

Escenario: Publicar
  Dado que la semana del 19/10 de "Piantini" tiene 3 cambios sin publicar
  Cuando pulso "Publicar (3)" y confirmo en el diálogo "Se publicarán 3 cambios de la semana del 19 al 25/10 en Piantini"
  Entonces desaparecen las marcas "Sin publicar", el botón muestra "Publicar" deshabilitado y veo "3 cambios publicados"
  Y Ana, al recargar /marcar, ve "Vespertino" el martes 20/10
  Y la publicación queda en la bitácora (ver H14 Bitácora)

Escenario: Lo que ve el empleado
  Dado que el turno publicado de Ana el lunes 19/10 es "Matutino 07:00 a. m. - 03:00 p. m." y en el borrador es "Vespertino 03:00 p. m. - 11:00 p. m."
  Entonces en /marcar Ana ve "Tu turno de hoy: 07:00 a. m. - 03:00 p. m." y en "Ver mis turnos" el lunes con "Matutino"
  Y ni la tarjeta ni la lista muestran que existe un borrador

Escenario: La asistencia usa lo publicado (ver P18)
  Dado que el turno publicado de Ana hoy es "Matutino 07:00 a. m. - 03:00 p. m.", el borrador lo cambia a "Vespertino 03:00 p. m. - 11:00 p. m." y Ana marca entrada a las 07:05 a. m.
  Entonces hasta que se publique, su estado es "Puntual" (calculado con "Matutino"), igual en el calendario, en el Dashboard y en Asistencia
  Y la celda indica además "Sin publicar: Vespertino 03:00 p. m. - 11:00 p. m."
  Y una asignación nueva sin publicar no genera "Sin entrada" ni "Ausente"

Escenario: Validaciones contra el borrador
  Entonces "un turno por día" y el solape con el día anterior o siguiente (H3) se validan contra el borrador
  Y las horas programadas de la fila y del pie (H11) suman el borrador

Escenario: Acciones masivas
  Cuando uso "Copiar semana anterior" (H8), "Aplicar plantilla" (H9) o muevo o copio un turno (H10)
  Entonces cada turno creado, movido o quitado cuenta como cambio sin publicar
  Y "Copiar semana anterior" copia lo que muestra el calendario de la semana de origen (el borrador)

Escenario: Cambios que se publican al instante (ver P20)
  Entonces no pasan por borrador y no suman al botón:
    - los cambios de ADMIN o HR en fechas anteriores a hoy,
    - la propagación de una plantilla editada (H1, de hoy en adelante),
    - la eliminación de turnos al dar de baja a un empleado (P14 de la spec original)

Escenario: Otro usuario cambió la semana (concurrencia)
  Dado que abrí la semana con "Publicar (3)" y otro usuario hizo 1 cambio más en esa semana y sucursal
  Cuando confirmo la publicación
  Entonces no se publica nada, veo "La semana cambió: ahora hay 4 cambios sin publicar. Revisa y vuelve a publicar." y el calendario se actualiza

Escenario: Permisos de publicación (ver P19)
  Dado que soy SUPERVISOR de "Piantini"
  Entonces puedo publicar solo semanas de "Piantini"
  Y si envío una publicación de otra sucursal o de otra empresa de forma directa, se rechaza y no se publica nada

Escenario: Sin cambios de días pasados para el supervisor (ver P22)
  Dado que el lunes 19/10 quedó con un cambio sin publicar y hoy es miércoles 21/10
  Cuando un SUPERVISOR publica la semana
  Entonces se publican solo los cambios de hoy en adelante, el del lunes sigue "Sin publicar" y el mensaje dice "2 cambios publicados; 1 de un día pasado solo lo puede publicar administración o RRHH"
  Y si lo publica ADMIN o HR, se publican los 3

Escenario: Bitácora
  Entonces cada cambio de turno sigue generando su entrada como en H7, indicando que quedó sin publicar
  Y cada publicación genera exactamente una entrada con autor, fecha, sucursal, semana y número de cambios publicados (ver P33)

Escenario: Accesibilidad
  Entonces "Sin publicar" y "Antes: …" son texto visible (no solo color ni borde punteado), forman parte del nombre accesible de la celda y axe no reporta fallos críticos ni serios a 360 px y 1280 px, en tema claro y oscuro
```

### H15 Salida anticipada (Must)
```gherkin
Escenario: Salida anticipada en el calendario
  Dado que Ana tiene "Matutino 07:00 a. m. - 03:00 p. m.", la tolerancia del turno es 10 min y marcó entrada a las 06:55 a. m.
  Cuando marca salida a las 02:30 p. m.
  Entonces su celda muestra "Puntual" y además "Salió 30 min antes"

Escenario: Tolerancia en el borde (misma regla que la entrada, P24)
  Dado el mismo turno con tolerancia 10 min
  Cuando la salida asociada es a las 02:50:00 p. m. o a las 02:49:01 p. m. (N = 10)
  Entonces no se muestra salida anticipada
  Y si es a las 02:49:00 p. m. (N = 11) muestra "Salió 11 min antes"

Escenario: Convive con la tardanza
  Dado que Ana entró a las 07:20 a. m. y salió a las 02:00 p. m.
  Entonces la celda muestra "Tardanza 20 min" y "Salió 60 min antes"

Escenario: Última salida
  Dado que Ana marcó salida a las 11:00 a. m., entrada a las 11:30 a. m. y salida a las 03:05 p. m.
  Entonces la salida asociada es la de las 03:05 p. m. y no se muestra salida anticipada
  Y mientras solo exista la salida de las 11:00 a. m. la celda muestra "Salió 240 min antes"; al marcar entrada de nuevo la marca desaparece

Escenario: Turno nocturno
  Dado que Luis tiene "Cierre 10:00 p. m. - 06:00 a. m." el viernes 16/10 con tolerancia 10 min
  Cuando marca salida el sábado 17/10 a las 05:30 a. m.
  Entonces la celda del viernes muestra "Salió 30 min antes"
  Y el sábado no muestra nada por esa salida

Escenario: Sin salida o sin entrada
  Dado un turno sin salida asociada, o un turno "Sin entrada" o "Ausente"
  Entonces no se muestra salida anticipada ni ningún otro texto de salida (ver H23)

Escenario: Salida pendiente, diferida o rechazada
  Entonces una salida pendiente o diferida cuenta, con su marca "Pendiente" o "Diferido" como en H6
  Y si se rechaza, deja de contar y la marca se recalcula con la salida anterior válida, si existe

Escenario: Salida fuera de la ventana (P23)
  Dado que Ana tiene "Matutino" hasta las 03:00 p. m. y su única salida es a las 07:30 p. m. (más de 4 h después del fin)
  Entonces esa salida no se asocia al turno y no se muestra salida anticipada

Escenario: Coherencia
  Dado un conjunto de 20 casos de prueba documentados (borde de tolerancia, varias salidas, nocturno, pendiente, rechazado, diferido, sin entrada, salida fuera de ventana), de los que 5 son nocturnos
  Entonces la marca mostrada coincide con la esperada en los 20 casos
```

### H16 Feriados (Must)
```gherkin
Escenario: Registrar feriado
  Dado que soy ADMIN o HR (ver P27)
  Cuando registro el feriado "Navidad" el 25/12/2026 en la sección "Feriados" de Turnos
  Entonces aparece en la lista de feriados de 2026, ordenada por fecha, como "VIE 25/12/2026 · Navidad"
  Y se registra en la bitácora con autor y valores

Escenario: Validaciones
  Cuando guardo un feriado sin fecha, con fecha inválida, con nombre vacío o con nombre de más de 60 caracteres
  Entonces no se guarda y cada campo con error muestra un mensaje en español junto al campo

Escenario: Una fecha, un feriado
  Dado que existe el feriado del 25/12/2026
  Cuando registro otro feriado en la misma fecha
  Entonces no se guarda y veo "Ya hay un feriado registrado el 25/12/2026"

Escenario: Editar y eliminar
  Cuando cambio el nombre o la fecha de un feriado, o lo elimino después de confirmar
  Entonces el cambio se ve en la lista y en el calendario al recargar, y queda en la bitácora con el valor anterior y el nuevo (o el eliminado)

Escenario: Lista por año
  Entonces la lista muestra por defecto los feriados del año en curso y permite ver el año anterior y el siguiente
  Y si un año no tiene feriados muestra "No hay feriados registrados en 2027" y el botón "Agregar feriado" (según el rol)

Escenario: Cabecera del calendario
  Dado que el 25/12/2026 es feriado "Navidad"
  Cuando abro la semana del 21/12 de cualquier sucursal
  Entonces la cabecera del viernes muestra "VIE 25/12" y debajo "Feriado: Navidad" con un ícono y texto (no solo color)
  Y en el celular la pestaña del viernes indica "Feriado" y el encabezado del día muestra "Feriado: Navidad"
  Y si hoy es feriado se ven tanto "Hoy" como "Feriado: Navidad"

Escenario: Solo informativo (ver P26)
  Dado que Ana tiene turno el 25/12 y no marca entrada
  Entonces se puede asignar ese turno sin aviso ni bloqueo, y su estado es "Ausente" igual que cualquier otro día
  Y las horas programadas (H11) y las horas trabajadas (H17) no cambian por ser feriado

Escenario: Feriados y turno nocturno
  Dado que el 01/01/2027 es feriado "Año Nuevo" y Luis tiene "Cierre 10:00 p. m. - 06:00 a. m." el jueves 31/12/2026
  Entonces "Feriado: Año Nuevo" aparece solo en la cabecera del viernes 01/01
  Y el turno de Luis sigue en la celda del jueves 31/12, sin marca de feriado

Escenario: Permisos
  Dado que soy SUPERVISOR
  Entonces veo los feriados en el calendario, pero no veo la sección para registrarlos
  Y si intento crear, editar o eliminar un feriado por URL o con una petición directa se rechaza
  Y nunca veo ni cambio feriados de otra empresa, aunque envíe a mano su identificador
```

### H17 Redondeo y horas trabajadas (Must)
```gherkin
Escenario: Configurar redondeo
  Dado que soy ADMIN o HR (ver P32)
  Cuando en "Ajustes de turnos" elijo "15 min" entre "Sin redondeo", "5 min", "10 min" y "15 min"
  Entonces se guarda, queda en la bitácora con el valor anterior y el nuevo, y se aplica a los turnos que aún no empiezan (ver P31)
  Y si envío de forma directa otro valor (por ejemplo 7 o 30) se rechaza

Escenario: Horas trabajadas en el detalle del turno (ver P29)
  Dado que el redondeo es 15 min y Ana tiene "Matutino 07:00 a. m. - 03:00 p. m." con descanso marcado de 12:00 p. m. a 01:00 p. m.
  Cuando marca entrada a las 06:53 a. m. y salida a las 03:07 p. m.
  Entonces el detalle de su turno muestra "Trabajó 7 h (redondeo 15 min)"
  Y con "Sin redondeo" mostraría "Trabajó 7 h 14 min"

Escenario: El redondeo no cambia la tardanza
  Dado que el redondeo es 15 min y la tolerancia 10 min
  Cuando Ana marca entrada a las 07:08 a. m.
  Entonces su estado es "Puntual" (aunque 07:08 se redondee a 07:15 para las horas)
  Y si marca a las 07:12 a. m. su estado es "Tardanza 12 min" (no 15)

Escenario: El redondeo no cambia la salida anticipada
  Dado que el redondeo es 15 min y la tolerancia 10 min
  Cuando Ana sale a las 02:48 p. m. de un turno que termina a las 03:00 p. m.
  Entonces la celda muestra "Salió 12 min antes" (aunque 02:48 se redondee a 02:45 para las horas)

Escenario: Empate
  Dado el redondeo de 15 min
  Entonces una entrada a las 07:07:29 a. m. cuenta como 07:00 a. m. y una a las 07:07:30 a. m. como 07:15 a. m. para las horas trabajadas

Escenario: Turno nocturno
  Dado que el redondeo es 15 min y Luis tiene "Cierre 10:00 p. m. - 06:00 a. m." el viernes 16/10, sin descansos marcados
  Cuando marca entrada el viernes a las 09:53 p. m. y salida el sábado a las 06:07 a. m.
  Entonces el detalle del viernes muestra "Trabajó 8 h (redondeo 15 min)"
  Y si marca entrada el viernes a las 11:53 p. m. (que se redondea a las 12:00 a. m. del sábado), el turno sigue siendo del viernes, muestra "Tardanza 113 min" y sus horas cuentan para el viernes

Escenario: Sin entrada o sin salida
  Dado un turno sin entrada asociada o sin salida asociada
  Entonces el detalle muestra "Horas trabajadas: —" con el motivo "Falta la salida" o "Falta la entrada"

Escenario: Sin permiso
  Dado que soy SUPERVISOR o EMPLOYEE
  Entonces no veo la configuración de redondeo, y si intento cambiarla por URL o con una petición directa se rechaza
  Y el SUPERVISOR sí ve las horas trabajadas en el detalle de los turnos de su sucursal

Escenario: Coherencia
  Dado un conjunto de 20 casos de prueba documentados (0, 5, 10 y 15 min; empates; descansos marcados; nocturnos; sin salida), de los que 5 son nocturnos
  Entonces las horas trabajadas mostradas coinciden con las esperadas en los 20 casos y ningún estado ni tardanza cambia al cambiar el redondeo
```

### H19 Feriados en /marcar (Should)
```gherkin
Escenario: Ver feriados en mis turnos
  Dado que soy EMPLOYEE y el viernes 25/12 es feriado "Navidad" en mi empresa
  Cuando abro "Ver mis turnos" en la semana que incluye ese día
  Entonces la línea del viernes muestra "Feriado: Navidad" además de mi turno publicado o "Libre"
  Y nunca veo feriados de otra empresa
```

### H20 Salida anticipada en Asistencia (Should)
```gherkin
Escenario: Columna Turno en las salidas
  Dado que la salida de Ana de las 02:30 p. m. es la salida asociada de un turno que termina a las 03:00 p. m., con tolerancia 10 min
  Entonces en /admin/asistencia esa fila muestra "Salió 30 min antes" en la columna "Turno"
  Y las demás salidas siguen mostrando "—"
  Y para el supervisor solo aparecen salidas de su sucursal, como hoy
```

### H21 Descartar cambios sin publicar (Could)
```gherkin
Escenario: Descartar
  Dado que la semana del 19/10 de "Piantini" tiene 3 cambios sin publicar
  Cuando elijo "Descartar cambios" y confirmo en "Se descartarán 3 cambios y la semana volverá a lo publicado"
  Entonces el calendario muestra lo publicado, el botón muestra "Publicar" deshabilitado
  Y cada turno restaurado o quitado genera una entrada en la bitácora
  Y el SUPERVISOR solo descarta cambios de hoy en adelante de su sucursal
```

### H22 Aviso de otras semanas sin publicar (Could)
```gherkin
Escenario: Aviso
  Dado que estoy viendo la semana del 19/10 de "Piantini" y la del 26/10 tiene 2 cambios sin publicar
  Entonces veo "La semana del 26/10 tiene 2 cambios sin publicar" con un enlace que abre esa semana
  Y solo se avisa de semanas de hoy en adelante, de la sucursal que estoy viendo
```

### Permisos (amplía la tabla de H7)
| Acción | SUPER_ADMIN / ADMIN | HR | SUPERVISOR | EMPLOYEE |
|---|---|---|---|---|
| Ver marcas "Sin publicar" y el botón Publicar | Sí | Sí | Solo su sucursal | No |
| Publicar y descartar (hoy y futuro) | Sí | Sí | Solo su sucursal (P19) | No |
| Publicar o descartar cambios de días pasados | Sí | Sí | No (P22) | No |
| Ver salida anticipada y horas trabajadas | Sí | Sí | Solo su sucursal | No (solo sus turnos publicados, sin salida anticipada ni horas) |
| Ver feriados | Sí | Sí | Sí | Sí, en sus dos semanas (H19) |
| Registrar, editar y eliminar feriados | Sí | Sí (P27) | No | No |
| Configurar redondeo | Sí | Sí (P32) | No | No |

## 5. Casos borde (resumen verificable)
| Caso | Comportamiento esperado |
|---|---|
| Cambios después de publicar | Todo cambio posterior vuelve a quedar "Sin publicar" y el contador empieza desde ese cambio; el empleado sigue viendo lo último publicado y la asistencia se sigue calculando con eso (P18). |
| Turno de hoy cambiado sin publicar | La asistencia de hoy usa el turno publicado hasta que se publique; la celda muestra los dos ("Sin publicar: …"). Al publicar, el estado se recalcula con el turno nuevo. |
| Turno nuevo sin publicar que ya empezó | No genera "Sin entrada" ni "Ausente" ni cuenta en los KPIs mientras no se publique. |
| Publicación parcial por sucursal | Publicar en "Piantini" no publica cambios de "Principal" ni de "Sin sucursal" de la misma semana (P17). Cada sucursal y semana tiene su propio contador. |
| Empleado que cambia de sucursal con cambios sin publicar | Sus cambios pasan a contar en la sucursal nueva (la grilla se arma por sucursal actual, P15) y se publican desde allí. |
| Cambios de días pasados sin publicar | Siguen "Sin publicar" después de que pasa el día; solo ADMIN o HR los publican o descartan (P22). |
| Turno nocturno y feriado | El feriado se muestra solo en la cabecera de su fecha; el turno pertenece a su fecha de inicio y no se marca como feriado (H16). |
| Turno nocturno y salida anticipada | La salida del día siguiente se compara con el fin del turno nocturno y la marca aparece en la celda del día de inicio (H15). |
| Redondeo y turno nocturno | Redondear nunca mueve un marcaje a otro turno ni a otro día: una entrada a las 11:53 p. m. que se redondea a las 12:00 a. m. sigue siendo del turno del viernes (H17). Las horas trabajadas cuentan completas para la fecha de inicio, como las programadas. |
| Redondeo y estado | Estado, tardanza, salida anticipada y asociación usan siempre la hora real. |
| Cambio de redondeo | Aplica a los turnos que aún no empiezan; los empezados y pasados conservan el redondeo con que se calcularon (P31), igual que la tolerancia (A1 del ADR 003). |
| Salida anticipada y tolerancia cambiada | Se usa la tolerancia guardada en el turno, la misma con la que se evaluó su entrada. |
| Varias salidas | Cuenta la última dentro de la ventana; una entrada posterior dentro del turno hace que la marca se recalcule (H15). |
| Feriado eliminado o movido | Desaparece de la cabecera de la fecha anterior y aparece en la nueva al recargar; no cambia turnos ni estados. |
| Permisos del supervisor | Publica y descarta solo su sucursal y solo de hoy en adelante; ve feriados, salidas anticipadas y horas trabajadas de su sucursal; no gestiona feriados ni redondeo. Toda petición directa fuera de ese alcance se rechaza sin guardar nada. |
| Empresas existentes al migrar | Todos los turnos que existen al salir esta entrega se toman como publicados: el contador empieza en 0 en todas las semanas y cada empleado sigue viendo en `/marcar` exactamente lo que ve hoy. El redondeo queda en "Sin redondeo" (el valor actual de todas las empresas); si alguna tuviera un valor distinto de 0, 5, 10 o 15, se trata como "Sin redondeo" hasta que un ADMIN o HR lo cambie. Los feriados que ya existan se muestran sin cambios. |
| Bitácora | Una entrada por cada cambio de turno (como en H7, con indicación de "sin publicar"), una por publicación (P33), una por cada feriado creado, editado o eliminado, una por cambio de redondeo y una por turno en "Descartar cambios" (H21). La salida anticipada y las horas trabajadas no generan entradas porque no se guardan, se calculan. |
| Zona horaria | Igual que la spec original: todo en America/Santo_Domingo (UTC-4). |

## 6. Fuera de alcance
- Notificaciones al publicar (correo, push, WhatsApp) y aviso al empleado de que su horario cambió.
- Publicación programada o automática, y deshacer una publicación.
- Precarga de feriados oficiales RD y traslado automático de feriados al lunes (Ley 139-97) (ver P25).
- Recargo, pago doble o cualquier efecto económico del feriado, horas extra en RD$ y descuentos por salida anticipada (van en pre-nómina).
- Estado "Sin salida" y KPI de salidas anticipadas en el Dashboard.
- Horas trabajadas en reportes, exportaciones o totales semanales por empleado (solo en el detalle del turno en esta entrega).
- Redondeo distinto por sucursal, por empleado o por tipo de marcaje, y valores distintos de 0, 5, 10 y 15.
- Corrección manual de marcajes desde el calendario.
- Todo lo que ya estaba fuera de alcance en `docs/specs/turnos.md`.

## 7. Métrica de éxito
- **Exactitud**: 100 % de acierto en los 20 casos de salida anticipada (5 nocturnos) y en los 20 de horas trabajadas con redondeo (5 nocturnos); los 50 casos de H6 siguen dando 100 % con cualquier redondeo.
- **Aislamiento del borrador**: en las pruebas, 0 casos en que un empleado vea en `/marcar`, o la asistencia calcule, un turno sin publicar; 0 publicaciones de otra sucursal o empresa en las pruebas de permisos.
- **Esfuerzo**: en una prueba con 3 personas que no conocen el sistema, registrar los 12 feriados de un año toma 5 min o menos, y publicar una semana ya armada toma 30 s o menos.
- **Rendimiento**: el calendario de 50 empleados con borrador, feriados y salidas sigue mostrándose en 2 s o menos (p95, staging); publicar una semana de 50 empleados con 350 cambios termina en 5 s o menos.
- **Adopción** (a 30 días de estar en producción): al menos el 80 % de las semanas con turnos de las empresas activas se publica antes de las 00:00 de su lunes; al menos el 50 % de las empresas con turnos registra el feriado de Navidad (25/12/2026) antes del 18/12/2026.
- **Accesibilidad**: 0 fallos críticos o serios de axe en el calendario, la sección de feriados y los ajustes, a 360 px y 1280 px, en claro y oscuro.

## 8. Preguntas abiertas para el dueño
La ★ marca nuestra recomendación. Los criterios de arriba usan la opción ★. La numeración sigue a la de `docs/specs/turnos.md` (P1-P16).

17. **Alcance de "Publicar"**: ★ la semana y la sucursal que se están viendo · toda la empresa en esa semana · turno por turno.
18. **Con qué se calcula la asistencia mientras hay borrador**: ★ con lo publicado (nadie es tardanza o ausencia por un turno que no conoce) · con el borrador.
19. **Quién publica**: ★ ADMIN, HR y el SUPERVISOR en su sucursal (ya puede asignar allí) · solo ADMIN y HR.
20. **Cambios que no pasan por borrador**: ★ se publican al instante los cambios de ADMIN/HR en fechas pasadas, la propagación de una plantilla editada y la baja de un empleado · todos pasan por borrador.
21. **¿Borrador para todas las empresas?**: ★ siempre activo, sin interruptor · interruptor por empresa (apagado = los cambios se ven al momento, como hoy).
22. **Cambios sin publicar de días que ya pasaron**: ★ siguen pendientes y solo ADMIN/HR los publican o descartan · se descartan solos al terminar el día · se publican solos.
23. **Qué salida se compara con el fin del turno**: ★ la última salida aprobada o pendiente desde la entrada asociada hasta 4 h después del fin, sin pasar del inicio del siguiente turno · la primera salida tras la entrada · otra ventana (indicar horas).
24. **Cómo se cuentan los minutos de salida anticipada** (la tolerancia ya la decidió el dueño: la misma que la entrada): ★ desde la hora de fin, mostrando la marca si N es mayor que la tolerancia (simétrico a P4: salir a las 02:49 p. m. de un turno de 03:00 p. m. = "Salió 11 min antes") · solo los minutos que pasan de la tolerancia (= 1 min).
25. **Precarga de feriados RD**: ★ no en esta entrega; cada empresa registra los suyos (la lista oficial cambia y la Ley 139-97 traslada algunos al lunes, lo que conviene validar con el contador) · botón "Agregar feriados oficiales de {año}" con una lista que el equipo revisa cada año.
26. **Efecto del feriado**: ★ solo informativo: no bloquea asignaciones ni cambia estados, horas ni pagos (el recargo va en pre-nómina) · un turno en feriado sin entrada no cuenta como "Ausente" · avisar al asignar un turno en feriado.
27. **Quién gestiona feriados**: ★ ADMIN y HR; el supervisor solo los ve · también el supervisor · solo ADMIN.
28. **Método de redondeo**: ★ al múltiplo más cercano, con el empate hacia arriba · siempre a favor del empleado (entrada hacia abajo, salida hacia arriba) · siempre a favor de la empresa. En los tres casos, validar con el contador o el abogado laboral que la política es aceptable bajo la Ley 16-92.
29. **Dónde se ven las horas trabajadas en esta entrega** (hoy ninguna pantalla las muestra: Pre-nómina y Reportes están en "Próximamente"): ★ en el detalle de cada turno del calendario, y pre-nómina las usará cuando exista · solo guardar la configuración hasta que exista pre-nómina (el redondeo no se podría verificar en pantalla) · también como total semanal por empleado.
30. **Descansos en las horas trabajadas**: ★ se descuentan los descansos marcados (inicio y fin de descanso); si no se marcó ninguno, no se descuenta nada · si no se marcó ninguno, se descuenta el descanso programado del turno.
31. **Cambio de redondeo y turnos ya empezados**: ★ aplica a los turnos que aún no empiezan; los demás conservan el redondeo con que se calcularon (igual que la tolerancia) · se recalculan todos con el valor vigente.
32. **Quién configura el redondeo**: ★ ADMIN y HR (igual que la tolerancia) · solo ADMIN.
33. **Bitácora de la publicación**: ★ una entrada por publicación con semana, sucursal y número de cambios (cada cambio ya quedó registrado al hacerse) · una entrada por cada turno publicado.

Spec lista para aprobación del dueño

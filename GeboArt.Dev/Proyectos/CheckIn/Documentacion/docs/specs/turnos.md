# Spec: Turnos y calendario

Fecha: 2026-10-12 · Estado: aprobada por el dueño el 2026-10-12 (todas las ★)
Fuentes: `requisitos/decisiones.md` (sección "Turnos", D1-D9 del cuestionario), diseño Stitch `checkin_turnos/` (solo como referencia visual), `docs/specs/panel-modular.md` (shell y roles).
Sustituye la página "Próximamente" de `/admin/turnos`.

## 1. Objetivo
Las pymes de retail y restaurantes (10-200 empleados, turnos rotativos) arman hoy los horarios en papel o por WhatsApp. CheckIn registra los marcajes, pero no sabe a qué hora debía llegar cada persona, así que no puede decir quién llegó tarde o faltó. Con esta feature, administración, RRHH y supervisores programan la semana por sucursal con plantillas de turno y ven, contra esa programación, las tardanzas y ausencias calculadas con la tolerancia de la empresa. También deja la base para la pre-nómina (descuentos revisados antes del cierre, horas extra).

## 2. Glosario (reglas de negocio de esta spec)
- **Plantilla de turno**: nombre, hora de inicio, hora de fin, minutos de descanso y días de la semana sugeridos. Es de toda la empresa (ver P2).
- **Turno asignado**: una plantilla aplicada a un empleado en una fecha. La **fecha del turno es la fecha local de inicio**. Máximo un turno por empleado y día (ver P6).
- **Turno que cruza medianoche**: el que termina a una hora igual o menor que la de inicio (p. ej. 22:00-06:00). Termina el día siguiente y cuenta completo para la fecha de inicio.
- **Horas programadas** = duración del turno − minutos de descanso.
- **Hora local**: todas las horas y fechas se interpretan en America/Santo_Domingo (UTC-4 todo el año, sin horario de verano).
- **Semana**: de lunes a domingo (ver P1).
- **Tolerancia**: minutos después del inicio en que una entrada todavía cuenta como puntual. Una por empresa; hoy vale 10 por defecto.
- **Estado del turno** (solo para turnos de hoy o pasados; los criterios usan la recomendación de P3, P4 y P5):
  - *Puntual*: hay entrada asociada y llegó a la hora de inicio + tolerancia o antes.
  - *Tardanza N min*: hay entrada asociada después de la hora de inicio + tolerancia. N = minutos desde la hora de inicio (P4).
  - *Sin entrada*: el turno ya empezó, pasó la tolerancia, todavía no termina y no hay entrada asociada.
  - *Ausente*: el turno terminó sin entrada asociada.
  - *Programado*: el turno todavía no empieza, o empezó y está dentro de la tolerancia.
- **Entrada asociada**: el primer marcaje de ENTRADA del empleado entre 2 h antes del inicio y el fin del turno (P3), con estado aprobado o pendiente (P5). Los rechazados no cuentan. Se usa la hora del marcaje, también en los marcajes diferidos (offline).

## 3. Historias de usuario

| # | MoSCoW | Historia |
|---|---|---|
| H1 | Must | Como admin o RRHH, quiero crear, editar y archivar plantillas de turno, para no escribir horarios a mano cada semana. |
| H2 | Must | Como admin, RRHH o supervisor, quiero ver un calendario semanal por sucursal con los turnos de cada empleado, para saber quién trabaja cada día. |
| H3 | Must | Como admin, RRHH o supervisor, quiero asignar, cambiar o quitar el turno de un empleado en un día, para armar y ajustar la semana. |
| H4 | Must | Como admin de un restaurante o negocio con cierre nocturno, quiero programar turnos que cruzan la medianoche, para cubrir horarios como 22:00-06:00. |
| H5 | Must | Como admin, quiero configurar la tolerancia de tardanza de mi empresa, para que las tardanzas reflejen mi política interna. |
| H6 | Must | Como admin, RRHH o supervisor, quiero ver en el calendario si cada turno de hoy o de días pasados fue puntual, con tardanza, sin entrada o ausente, para actuar el mismo día. |
| H7 | Must | Como dueño de la empresa, quiero que cada rol solo vea y cambie lo que le toca y que todo cambio quede en la bitácora, para evitar abusos y tener trazabilidad. |
| H8 | Should | Como supervisor, quiero copiar la semana anterior en la semana que estoy viendo, para programar turnos rotativos en minutos. |
| H9 | Should | Como admin, RRHH o supervisor, quiero aplicar de una vez una plantilla a varios empleados en sus días sugeridos, para no asignar celda por celda. |
| H10 | Should | Como admin, RRHH o supervisor, quiero arrastrar un turno a otra celda para moverlo o copiarlo, para reorganizar la semana rápido. |
| H11 | Should | Como admin o RRHH, quiero ver las horas programadas por empleado en la semana y un aviso si pasan de 44 h, para prever horas extra. |
| H12 | Should | Como empleado, quiero ver al entrar a marcar mi turno de hoy y los de esta semana y la próxima, para saber cuándo me toca. |
| H13 | Should | Como admin, RRHH o supervisor, quiero ver las tardanzas y ausencias del día en el Dashboard y la tardanza en la lista de marcajes, para no tener que abrir el calendario. |
| H14 | Could | Como admin, quiero guardar la semana como borrador y publicarla, para que los empleados no vean cambios a medias. |
| H15 | Could | Como admin o RRHH, quiero ver las salidas anticipadas respecto al turno, para revisarlas antes de la nómina. |
| H16 | Could | Como admin, quiero ver en el calendario los feriados que registró la empresa, para planificar esos días. |
| H17 | Could | Como admin, quiero configurar el redondeo de marcajes (0/5/10/15 min), para aplicar mi política al cálculo de horas. |
| H18 | Won't (esta entrega) | Intercambio de turnos entre empleados, turnos vacantes ("arrastrables"), notificaciones de turno, horarios flexibles por banda y turnos partidos (dos turnos el mismo día). |

## 4. Criterios de aceptación (Gherkin)

### H1 Plantillas de turno (Must)
```gherkin
Escenario: Crear plantilla válida
  Dado que soy ADMIN o HR de la empresa "demo"
  Cuando creo la plantilla "Matutino" con inicio 07:00, fin 15:00, descanso 60 min y días lun-sáb
  Entonces la plantilla aparece en la lista de plantillas de "demo" con "7 h programadas"
  Y se registra una entrada en la bitácora con la acción de creación, el autor y los valores

Escenario: Validaciones de la plantilla
  Cuando guardo una plantilla con nombre vacío, o con inicio igual al fin, o con horas que no son HH:mm entre 00:00 y 23:59,
       o con descanso negativo o mayor o igual que la duración del turno
  Entonces no se guarda y cada campo con error muestra un mensaje en español junto al campo

Escenario: Nombre único
  Dado que existe la plantilla activa "Matutino" en mi empresa
  Cuando creo otra plantilla llamada "matutino"
  Entonces no se guarda y veo "Ya existe una plantilla con ese nombre"

Escenario: Archivar plantilla
  Dado que la plantilla "Vespertino" tiene turnos asignados
  Cuando la archivo
  Entonces deja de aparecer al asignar turnos nuevos
  Y los turnos ya asignados siguen visibles en el calendario con su horario (ver P7)

Escenario: Editar plantilla con turnos asignados
  Dado que la plantilla "Matutino" tiene turnos asignados en fechas pasadas y futuras
  Cuando cambio su inicio a 08:00
  Entonces los turnos de hoy en adelante muestran 08:00
  Y los turnos de fechas pasadas conservan 07:00 y su tardanza no cambia (ver P7)

Escenario: Aislamiento entre empresas
  Dado que soy ADMIN de "demo"
  Entonces nunca veo, asigno ni edito plantillas de otra empresa, aunque envíe a mano su identificador
```

### H2 Calendario semanal por sucursal (Must)
```gherkin
Escenario: Ver la semana actual
  Dado que soy ADMIN o HR y entro a /admin/turnos
  Entonces veo la semana actual (lunes a domingo) de la primera sucursal en orden alfabético
  Y veo una fila por empleado activo de esa sucursal, ordenada por apellido, y una columna por día con su fecha ("LUN 12/10")
  Y la columna de hoy está resaltada con el texto "Hoy" (no solo con color)
  Y cada turno muestra el nombre de la plantilla, el horario en formato 12 h ("07:00 a. m. - 03:00 p. m.") y las horas programadas
  Y un día sin turno muestra "Libre"

Escenario: Navegar
  Cuando uso "Semana anterior", "Semana siguiente", "Hoy" o el selector de sucursal
  Entonces el calendario muestra la semana o la sucursal elegida
  Y la semana y la sucursal quedan en la dirección de la página, para poder compartir el enlace o recargar

Escenario: Estados vacíos
  Dado que la empresa no tiene sucursales, o la sucursal no tiene empleados activos, o no hay plantillas
  Entonces veo un mensaje que explica la causa y, según el rol, un enlace a Sucursales, a Empleados o a "Crear plantilla"
  Y no se muestra ningún dato de ejemplo

Escenario: Empleados sin sucursal
  Dado que hay empleados activos sin sucursal
  Entonces ADMIN y HR los ven en la opción "Sin sucursal" del selector; el supervisor no

Escenario: Celular
  Dado que la pantalla mide menos de 1024 px
  Entonces el calendario se muestra por día, con un selector de día de la semana, y permite sin arrastrar las mismas acciones que en escritorio
  Y los objetivos táctiles miden 44 px o más

Escenario: Tiempo de carga
  Dado que la sucursal tiene 50 empleados con turnos toda la semana
  Entonces el calendario completo se muestra en 2 s o menos (p95, medido en el ambiente de staging)

Escenario: Accesibilidad
  Entonces el calendario no tiene fallos críticos ni serios en axe a 360 px y a 1280 px, en tema claro y oscuro
  Y todos los estados se distinguen con texto además de color
```

### H3 Asignar, cambiar y quitar turnos (Must)
```gherkin
Escenario: Asignar
  Dado que la empleada Ana no tiene turno el martes
  Cuando abro su celda del martes y elijo la plantilla "Matutino"
  Entonces la celda muestra "Matutino" con su horario y la asignación queda en la bitácora

Escenario: Cambiar o quitar
  Dado que Ana tiene "Matutino" el martes
  Cuando lo cambio a "Vespertino" o lo quito
  Entonces la celda muestra el nuevo turno o "Libre" y el cambio queda en la bitácora con el valor anterior y el nuevo

Escenario: Un turno por día
  Dado que, mientras yo tenía la página abierta, otro usuario le asignó un turno a Ana el martes
  Cuando intento asignarle otro turno ese martes
  Entonces no se guarda, veo "Ana ya tiene turno ese día" y el calendario se actualiza

Escenario: Solape con el turno del día anterior
  Dado que Ana tiene el lunes un turno 22:00-06:00
  Cuando le asigno el martes un turno que empieza antes de las 06:00
  Entonces no se guarda y veo "Se cruza con el turno del lunes (termina 06:00 a. m.)"

Escenario: Fechas pasadas para el supervisor
  Dado que soy SUPERVISOR
  Cuando quiero asignar, cambiar o quitar un turno de una fecha anterior a hoy
  Entonces la acción no está disponible, y si la envío de forma directa se rechaza (ver P8)

Escenario: Fechas pasadas para ADMIN o HR
  Dado que soy ADMIN o HR
  Cuando cambio un turno de una fecha anterior a hoy
  Entonces se guarda, queda en la bitácora y el estado de asistencia de ese turno se recalcula

Escenario: Empleado inactivo
  Cuando intento asignar un turno a un empleado dado de baja
  Entonces no se guarda y veo "El empleado está inactivo"
```

### H4 Turnos que cruzan medianoche (Must)
```gherkin
Escenario: Programar turno nocturno
  Cuando creo la plantilla "Cierre" de 22:00 a 06:00 con 30 min de descanso
  Entonces se guarda como turno que cruza medianoche, con 7.5 h programadas
  Y en el calendario aparece en la celda del día de inicio, con la marca "+1 día" en la hora de fin

Escenario: Tardanza en turno nocturno
  Dado que Luis tiene "Cierre" el viernes 16/10 y la tolerancia es 10 min
  Cuando marca entrada el sábado 17/10 a las 00:15 hora local
  Entonces el turno del viernes muestra "Tardanza 135 min"
  Y esa entrada no genera ninguna ausencia ni tardanza el sábado

Escenario: Ausencia en turno nocturno
  Dado que Luis tiene "Cierre" el viernes y no marca entrada
  Entonces el viernes muestra "Sin entrada" desde las 22:11 hasta las 06:00 del sábado y "Ausente" a partir de las 06:00 del sábado

Escenario: Horas en la semana
  Dado que Luis tiene "Cierre" el domingo 18/10 (último día de la semana)
  Entonces sus 7.5 h cuentan completas en las horas programadas de la semana del 12 al 18/10 (H11), aunque la salida sea el lunes 19/10
```

### H5 Tolerancia de tardanza por empresa (Must)
```gherkin
Escenario: Configurar tolerancia
  Dado que soy ADMIN o HR (ver P9)
  Cuando cambio la tolerancia de 10 a 5 minutos en la configuración de turnos
  Entonces se guarda, queda en la bitácora con el valor anterior y el nuevo, y se aplica a los estados calculados desde ese momento

Escenario: Rango permitido
  Cuando ingreso una tolerancia que no es un número entero entre 0 y 60 (ver P10)
  Entonces no se guarda y veo el rango permitido

Escenario: Tolerancia en el borde
  Dado que la tolerancia es 10 min y el turno empieza a las 07:00
  Cuando el empleado marca entrada a las 07:10:59
  Entonces el turno muestra "Puntual"
  Y si marca a las 07:11:00 muestra "Tardanza 11 min" (minutos desde la hora de inicio, ver P4)

Escenario: Sin permiso
  Dado que soy SUPERVISOR o EMPLOYEE
  Entonces no veo la configuración de tolerancia, y si intento cambiarla por URL o con una petición directa se rechaza
```

### H6 Estado de asistencia contra el turno (Must)
```gherkin
Escenario: Estados en el calendario
  Dado un turno de hoy o de una fecha pasada
  Entonces su celda muestra exactamente uno de estos estados: "Programado", "Puntual", "Tardanza N min", "Sin entrada" o "Ausente", según el glosario
  Y los turnos futuros no muestran estado de asistencia

Escenario: Entrada asociada
  Dado que el turno es 07:00-15:00
  Cuando el empleado marca entrada a las 04:30 y luego a las 06:50
  Entonces se usa la de 06:50 (la de 04:30 queda fuera de la ventana de 2 h antes del inicio) y el estado es "Puntual"

Escenario: Marcaje pendiente o diferido
  Dado que la entrada asociada está pendiente de aprobación o fue diferida (offline)
  Entonces el estado se calcula con la hora del marcaje y la celda muestra además "Pendiente" o "Diferido"
  Y si después se rechaza el marcaje, deja de contar y el estado se recalcula

Escenario: Empleado sin turno
  Dado que Ana no tiene turno el miércoles y marca entrada ese día
  Entonces no se le calcula tardanza ni ausencia
  Y su celda muestra "Libre · marcó 09:02 a. m."

Escenario: Coherencia con el motor de reglas
  Dado un conjunto de 50 casos de prueba documentados (puntual, borde de tolerancia, tardanza, ausencia, nocturno, sin turno, pendiente, rechazado, diferido)
  Entonces el estado mostrado coincide con el esperado en los 50 casos
```

### H7 Permisos por rol y bitácora (Must)
| Acción | SUPER_ADMIN / ADMIN | HR | SUPERVISOR | EMPLOYEE |
|---|---|---|---|---|
| Ver calendario | Todas las sucursales | Todas las sucursales | Solo su sucursal | No (solo sus turnos, H12) |
| Crear, editar y archivar plantillas | Sí | Sí | No (P2) | No |
| Asignar, cambiar y quitar turnos (hoy y futuro) | Sí | Sí | Solo empleados de su sucursal | No |
| Cambiar turnos de fechas pasadas | Sí | Sí | No (P8) | No |
| Configurar tolerancia | Sí | Sí (P9) | No | No |

```gherkin
Escenario: Supervisor limitado a su sucursal
  Dado que soy SUPERVISOR de "Piantini"
  Entonces no aparece el selector de sucursal y solo veo "Piantini"
  Y si pido otra sucursal por URL, o envío una asignación para un empleado de otra sucursal, se rechaza y no se guarda nada

Escenario: Supervisor sin sucursal
  Dado que soy SUPERVISOR sin sucursal asignada
  Entonces veo el estado vacío "No tienes sucursal asignada; pide a un administrador que te asigne una"

Escenario: Menú
  Entonces "Turnos" deja de tener el badge "Pronto" y aparece en el menú de ADMIN, HR, SUPER_ADMIN y SUPERVISOR

Escenario: Bitácora
  Entonces cada creación, edición o archivo de una plantilla, cada asignación, cambio o eliminación de un turno y cada cambio de tolerancia
       genera exactamente una entrada en la bitácora con autor, fecha, entidad, valor anterior y valor nuevo
  Y una acción masiva (H8, H9) genera una entrada por cada turno afectado
```

### H8 Copiar semana anterior (Should)
```gherkin
Escenario: Copiar
  Dado que estoy en la semana del 19/10 de "Piantini" y la semana del 12/10 tiene turnos
  Cuando elijo "Copiar semana anterior" y confirmo
  Entonces cada turno del 12 al 18/10 se crea el mismo día de la semana entre el 19 y el 25/10, para el mismo empleado y con la misma plantilla
  Y veo un resumen "N turnos copiados, M omitidos" con el motivo de cada omisión

Escenario: No sobrescribir
  Dado que un empleado ya tiene turno el martes 20/10
  Entonces ese día se omite con el motivo "ya tenía turno" y no se cambia

Escenario: Omisiones
  Entonces también se omiten los empleados inactivos o que ya no son de la sucursal, las plantillas archivadas y los turnos que se solaparían (H3)
  Y no se puede copiar sobre una semana que ya pasó
```

### H9 Aplicar plantilla a varios empleados (Should)
```gherkin
Escenario: Asignación masiva
  Dado que la plantilla "Matutino" tiene como días sugeridos de lunes a viernes
  Cuando la aplico a Ana y a Luis en la semana del 19/10
  Entonces los dos quedan con "Matutino" de lunes a viernes
  Y los días en que ya tenían turno se omiten y aparecen en el resumen
```

### H10 Arrastrar y soltar (Should)
```gherkin
Escenario: Mover
  Cuando arrastro el turno del martes de Ana a la celda del jueves de Luis
  Entonces el turno queda en Luis el jueves y Ana queda "Libre" el martes, con las mismas validaciones de H3

Escenario: Copiar
  Cuando arrastro manteniendo la tecla de copia, o elijo "Copiar a..." en el menú del turno
  Entonces el turno se duplica en la celda de destino y el original no cambia

Escenario: Alternativa sin arrastrar
  Entonces mover y copiar también se pueden hacer con el teclado y con el menú del turno ("Mover a...", "Copiar a..."), también en el celular
```

### H11 Horas programadas y aviso de 44 h (Should)
```gherkin
Escenario: Total semanal
  Entonces cada fila muestra las horas programadas del empleado en la semana (suma de horas programadas, ya sin descansos)
  Y el pie del calendario muestra, por día, cuántas personas tienen turno y cuántas horas suman

Escenario: Aviso
  Dado que el límite semanal es 44 h (valor provisional de la Ley 16-92, a validar con el contador)
  Cuando un empleado suma 46 h programadas
  Entonces su fila muestra "46 h · 2 h sobre el límite" con un ícono y texto de advertencia
  Y la asignación no se bloquea (ver P16)
```

### H12 El empleado ve sus turnos (Should)
```gherkin
Escenario: Ver mis turnos
  Dado que soy EMPLOYEE y entro a la pantalla de marcar
  Entonces veo "Tu turno de hoy: 07:00 a. m. - 03:00 p. m." o "Hoy no tienes turno"
  Y puedo ver mis turnos de la semana actual y de la siguiente, sin ver los de otros empleados

Escenario: Turno nocturno en curso
  Dado que mi turno empezó ayer a las 22:00 y son las 02:00
  Entonces "Tu turno" muestra el turno de ayer con "termina hoy 06:00 a. m."
```

### H13 Tardanzas y ausencias en Dashboard y Marcajes (Should)
```gherkin
Escenario: Dashboard
  Entonces el Dashboard muestra los KPIs "Tardanzas hoy" y "Ausencias hoy", calculados igual que en H6 y filtrados por sucursal para el supervisor
  Y si no hay turnos asignados hoy, en lugar de 0 muestran "Sin turnos programados hoy"

Escenario: Marcajes
  Entonces cada entrada en /admin/asistencia muestra "Puntual", "Tardanza N min" o "Sin turno"
```

### H14-H17 (Could)
- **H14 Borrador y publicación**: el empleado no ve los cambios de una semana (H12) hasta que se pulsa "Publicar"; el botón muestra cuántos cambios están sin publicar. Sujeto a P11.
- **H15 Salida anticipada**: si la última salida es antes del fin del turno, la celda muestra "Salió N min antes". Falta definir si se aplica tolerancia (P12).
- **H16 Feriados**: la cabecera de la columna muestra el nombre del feriado en los días que la empresa registró como feriados. No se precargan feriados en esta entrega.
- **H17 Redondeo**: el admin elige 0, 5, 10 o 15 min; se aplica solo al cálculo de horas trabajadas, no a la tardanza (P13).

## 5. Casos borde (resumen verificable)
| Caso | Comportamiento esperado |
|---|---|
| Zona horaria | Toda fecha y hora se muestra y se calcula en America/Santo_Domingo (UTC-4). Un marcaje a las 23:30 hora local del lunes cuenta para el lunes aunque en UTC ya sea martes. |
| Turno que cruza medianoche | Pertenece al día de inicio y su fin lleva "+1 día". No puede solaparse con el turno del día siguiente (H3). La tardanza y la ausencia se evalúan hasta la hora de fin del día siguiente (H4). |
| Turno nocturno el último día de la semana | El turno del domingo de 22:00 a 06:00 cuenta en la semana de ese domingo (H4). |
| Empleado sin turno | No genera tardanza ni ausencia; sus marcajes se muestran como "Sin turno" (H6, H13). |
| Baja lógica | El empleado inactivo no aparece en semanas futuras ni recibe turnos. Al darlo de baja se quitan sus turnos desde mañana (con bitácora); los pasados se conservan y se ven en semanas pasadas con la etiqueta "Inactivo" (P14). Si se reactiva, los turnos quitados no vuelven. |
| Cambio de sucursal | El empleado aparece en la sucursal nueva; sus turnos ya asignados se mantienen (P15). |
| Plantilla archivada o editada | Ver H1 y P7. |
| Varias entradas en la ventana | Cuenta la primera aprobada o pendiente; las demás no cambian el estado. |
| Marcaje rechazado | No cuenta; el estado se recalcula. |
| Empresa sin turnos | Los KPIs de tardanzas y ausencias no muestran un 0 engañoso (H13). |

## 6. Fuera de alcance
- Intercambio de turnos entre empleados y aprobación de cambios de turno.
- Turnos vacantes o abiertos para que alguien los tome (panel "Turnos Vacantes" de Stitch).
- Notificaciones (correo, push, WhatsApp) de turnos, tardanzas o ausencias.
- Horarios flexibles por banda y turnos partidos (dos turnos el mismo día).
- Solicitudes de permisos y vacaciones y cómo se ven en el calendario (tendrán spec propia; Stitch muestra "Permiso médico" y "Vacaciones").
- Agrupar empleados por área (Salón, Cocina) y mostrar su puesto ("Capitán de Salón"): hoy no se registran esos datos.
- Panel "Cumplimiento legal" (descanso semanal de 36 h, recargo nocturno), montos en RD$ de horas extra y validaciones legales que bloqueen asignaciones.
- Aprobación de horas extra y descuentos por tardanza o ausencia en la nómina (van en pre-nómina).
- Precarga de feriados RD.
- Vista por día en escritorio, vista por mes, imprimir, exportar a Excel o PDF, búsqueda global y rango de fechas libre.
- Zonas horarias distintas de America/Santo_Domingo.

## 7. Métrica de éxito
Todavía no hay empresas piloto, así que hay métricas para antes y para después del lanzamiento:
- **Exactitud**: 100 % de acierto en los 50 casos de prueba de estado de asistencia (H6), de los que 10 son nocturnos.
- **Esfuerzo**: en una prueba con 3 personas que no conocen el sistema, programar una semana de 20 empleados con 3 plantillas toma 10 min o menos la primera vez, y 2 min o menos con "Copiar semana anterior".
- **Adopción** (a 30 días de estar en producción): al menos el 70 % de las empresas con 5 empleados activos o más tiene turnos asignados en 3 de las últimas 4 semanas.
- **Uso del dato**: al menos el 80 % de las entradas de esas empresas queda asociado a un turno (no "Sin turno").
- **Seguridad**: 0 accesos a datos de otra empresa, o de otra sucursal en el caso del supervisor, en las pruebas de permisos y en la bitácora.

## 8. Preguntas abiertas para el dueño
La ★ marca nuestra recomendación. Los criterios de arriba usan la opción ★.

1. **Inicio de la semana laboral**: ★ lunes a domingo (como en Stitch y en el cómputo de 44 h semanales) · domingo a sábado · configurable por empresa.
2. **Quién crea plantillas y si son por sucursal**: ★ solo ADMIN/HR, con plantillas de toda la empresa · también el supervisor · plantillas propias de cada sucursal.
3. **Ventana para asociar la entrada al turno**: ★ desde 2 h antes del inicio hasta el fin del turno · otra ventana (indicar horas).
4. **Cómo se cuentan los minutos de tardanza**: ★ desde la hora de inicio (llegar a las 07:15 con 10 min de tolerancia = 15 min de tardanza; es lo que calcula hoy el motor de reglas) · solo los minutos después de la tolerancia (= 5 min).
5. **Marcajes pendientes de aprobación**: ★ cuentan para el estado, con la marca "Pendiente", y dejan de contar si se rechazan · solo cuentan los aprobados (el empleado figura "Sin entrada" hasta que se aprueba).
6. **Turnos partidos (dos turnos el mismo día, comunes en restaurantes)**: ★ fuera de esta entrega, un turno por empleado y día · incluirlos ahora (agranda bastante el alcance).
7. **Editar una plantilla con turnos ya asignados**: ★ el cambio aplica de hoy en adelante y los turnos pasados conservan su horario · el cambio aplica a todos, también a los pasados (cambian tardanzas que ya se vieron). Eliminar: ★ solo archivar, nunca borrar plantillas con turnos · permitir borrarlas si no tienen turnos.
8. **Cambiar turnos de fechas pasadas**: ★ solo ADMIN/HR, con bitácora (hasta que exista el cierre de pre-nómina) · nadie · también el supervisor.
9. **Quién configura la tolerancia**: ★ ADMIN y HR · solo ADMIN.
10. **Rango de tolerancia**: ★ de 0 a 60 min, en minutos enteros · otro rango.
11. **Borrador y publicación (H14)**: ★ fuera de esta entrega, los cambios se ven al momento (sin notificaciones no hay a quién avisar) · incluirlo ahora como en Stitch ("Publicar turnos").
12. **Salida anticipada (H15)**: ★ Could en la siguiente entrega, con la misma tolerancia que la entrada · sin tolerancia · no se necesita.
13. **Redondeo (H17)**: ★ solo afecta las horas trabajadas, nunca la tardanza · también afecta la tardanza.
14. **Turnos al dar de baja a un empleado**: ★ se quitan los turnos desde mañana y se conservan los pasados · se conservan todos · se pregunta en cada baja.
15. **Turnos ya asignados cuando un empleado cambia de sucursal**: ★ se mantienen y el admin los ajusta · se quitan los futuros.
16. **Aviso de 44 h (H11)**: ★ solo aviso, nunca bloquea · se bloquea salvo que ADMIN/HR lo confirme. El límite de 44 h sigue pendiente de validar con el contador (Ley 16-92).

Spec aprobada por el dueño el 2026-10-12 con todas las recomendaciones ★.

# Spec: Aprobar o rechazar marcajes pendientes

Fecha: 2026-10-13 · Estado: aprobada por el dueño (2026-10-13, todas las ★ + regla de periodo cerrado inmutable)
Fuentes: `requisitos/decisiones.md` (C9, F6, F7, D6), `docs/specs/panel-modular.md` (pregunta 4: "aprobar/rechazar en el PR siguiente"), diseño Stitch `checkin_marcajes/` (panel "Detalle de Marcaje" con botones "Rechazar ponche" / "Aprobar marcaje", pestaña "Pendientes"; solo referencia visual), `specs/turnos/turnos.md` (solo contexto: los marcajes rechazados dejan de contar para tardanzas).

## 1. Objetivo
Hoy un marcaje fuera de la geocerca, sin ubicación, con QR no válido, con hora desfasada o diferido demasiado antiguo queda como **Pendiente**, pero nadie puede resolverlo: el Dashboard los cuenta y se acumulan. Esta feature permite a administración, RRHH y supervisores (de su sucursal) revisar cada pendiente con su motivo y aprobarlo o rechazarlo, con trazabilidad completa, para que la asistencia y la futura pre-nómina se basen en marcajes validados.

## 2. Glosario (reglas de negocio de esta spec)
- **Marcaje pendiente**: marcaje con estado Pendiente y al menos una bandera (motivo) asignada al recibirlo.
- **Revisor**: usuario que aprueba o rechaza. Roles con permiso: SUPER_ADMIN, ADMIN, HR (toda la empresa) y SUPERVISOR (solo marcajes de su sucursal, ver P1).
- **Sucursal del marcaje**: la sucursal registrada en el marcaje (no la sucursal actual del empleado), ver P8.
- **Decisión**: Aprobado o Rechazado, con revisor, fecha y hora de la decisión y motivo (obligatorio al rechazar, ver P3).
- **Marcaje que cuenta**: para asistencia y tardanzas cuentan aprobados y pendientes (regla ya decidida en Turnos P5); para la pre-nómina futura **solo los aprobados**. Los rechazados no cuentan en ningún cálculo.
- Horas en America/Santo_Domingo, formato 12 h, como el resto del panel.

## 3. Historias de usuario

| # | MoSCoW | Historia |
|---|---|---|
| H1 | Must | Como admin, RRHH o supervisor, quiero ver la lista de marcajes pendientes con su motivo y los datos que lo explican, para decidir sin tener que preguntar al empleado. |
| H2 | Must | Como admin, RRHH o supervisor, quiero aprobar un marcaje pendiente, para que cuente como válido en la asistencia y en la pre-nómina. |
| H3 | Must | Como admin, RRHH o supervisor, quiero rechazar un marcaje pendiente indicando el motivo, para que no se pague ni cuente un marcaje dudoso. |
| H4 | Must | Como dueño de la empresa, quiero que solo los roles autorizados decidan, cada uno en su alcance, y que toda decisión quede en la bitácora, para evitar abusos y tener trazabilidad. |
| H5 | Must | Como admin, RRHH o supervisor, quiero ver quién decidió cada marcaje, cuándo y por qué, para responder reclamos del empleado. |
| H6 | Should | Como admin, RRHH o supervisor, quiero aprobar varios pendientes de una vez, para no revisar uno por uno los casos obvios (p. ej. 15 entradas diferidas de un día sin internet). |
| H7 | Should | Como admin o RRHH, quiero cambiar una decisión tomada por error, para corregirla antes de que afecte la nómina. |
| H8 | Could | Como admin, RRHH o supervisor, quiero filtrar los pendientes por sucursal, motivo y rango de fechas, para revisar por lotes. |
| H9 | Could | Como empleado, quiero ver en mis marcajes si fueron aprobados o rechazados y el motivo del rechazo, para saber si debo reclamar. |
| H10 | Won't (esta entrega) | Ver selfie, comparación facial o mapa en la revisión; editar la hora de un marcaje; disputas iniciadas por el empleado; notificaciones; reglas de aprobación automática. |

## 4. Criterios de aceptación (Gherkin)

### H1 Lista de pendientes (Must)
```gherkin
Escenario: Ver pendientes
  Dado que soy ADMIN o HR de la empresa "demo" y hay 3 marcajes pendientes de hace 2 h, 3 días y 20 días
  Cuando entro a Asistencia y elijo la vista "Pendientes"
  Entonces veo los 3 marcajes, del más antiguo al más reciente, sin límite de 24 h
  Y la vista muestra el total "3 pendientes"
  Y no aparece ningún marcaje aprobado ni rechazado

Escenario: Datos de cada pendiente
  Entonces cada fila muestra: nombre del empleado, sucursal del marcaje, tipo (Entrada, Salida, Inicio de descanso, Fin de descanso),
       fecha y hora del marcaje, origen (Celular o Kiosco), "Diferido" si se sincronizó luego sin internet,
       y cada motivo con su texto en español (p. ej. "Fuera de la geocerca", "Sin ubicación")
  Y si el motivo es "Fuera de la geocerca", muestra la distancia a la sucursal en metros y la precisión del GPS ("a 450 m · precisión ±30 m")
  Y si el motivo es "Hora del dispositivo desfasada", "Hora en el futuro" o "Marcaje diferido demasiado antiguo", muestra la hora del dispositivo y la hora en que se recibió
  Y un motivo no reconocido se muestra como "Alerta de verificación", nunca como código interno

Escenario: Acceso desde el Dashboard
  Dado que el Dashboard muestra "Pendientes de aprobación: 3"
  Cuando pulso el KPI o un elemento de "Requieren atención"
  Entonces llego a la vista "Pendientes" de Asistencia
  Y el número del KPI coincide con el total de la vista para el mismo usuario (ver P6)

Escenario: Sin pendientes
  Dado que no hay marcajes pendientes en mi alcance
  Entonces veo el mensaje "No hay marcajes pendientes de revisión" y ningún dato de ejemplo

Escenario: Volumen y rendimiento
  Dado que hay 200 marcajes pendientes en mi alcance
  Entonces la vista muestra los primeros 50 y permite ver el resto por páginas
  Y la primera página se muestra en 2 s o menos (p95, medido en staging)

Escenario: Celular y accesibilidad
  Dado una pantalla de 360 px
  Entonces cada pendiente se ve como tarjeta con todos sus datos y con los botones "Aprobar" y "Rechazar" de 44 px o más
  Y la vista no tiene fallos críticos ni serios en axe a 360 y 1280 px, en tema claro y oscuro
  Y los estados se distinguen con texto además de color
```

### H2 Aprobar (Must)
```gherkin
Escenario: Aprobar un pendiente
  Dado un marcaje pendiente de Ana con motivo "Fuera de la geocerca"
  Cuando pulso "Aprobar" (con nota opcional, ver P3)
  Entonces su estado pasa a "Aprobado" y desaparece de la vista "Pendientes"
  Y en la lista general sigue mostrando el motivo original ("Fuera de la geocerca"), que nunca se borra
  Y el contador de pendientes del Dashboard baja en 1
  Y se registra la decisión con revisor, fecha y hora, y nota si la hubo

Escenario: La hora no cambia
  Cuando apruebo un marcaje
  Entonces su fecha y hora, tipo, sucursal y ubicación quedan exactamente iguales (ver P5)
```

### H3 Rechazar (Must)
```gherkin
Escenario: Rechazar con motivo
  Dado un marcaje pendiente de Luis con motivo "Sin ubicación"
  Cuando pulso "Rechazar", escribo "No estaba en la tienda según cámaras" y confirmo
  Entonces su estado pasa a "Rechazado" y desaparece de la vista "Pendientes"
  Y se registra la decisión con revisor, fecha y hora y el motivo escrito

Escenario: Motivo obligatorio
  Cuando intento rechazar sin motivo, o con menos de 5 o más de 500 caracteres
  Entonces no se guarda y veo "Escribe el motivo del rechazo (5 a 500 caracteres)" junto al campo

Escenario: Efecto del rechazo
  Dado que rechacé una Entrada de Luis
  Entonces deja de contar en "Presentes ahora", "En vivo" y en la serie "Asistencia últimos 14 días" del Dashboard
  Y deja de contar como entrada asociada al turno, y su estado de asistencia se recalcula (regla de Turnos, si esa feature está activa)
  Y nunca se borra: sigue visible en la lista general con estado "Rechazado"
```

### H4 Permisos, alcance y bitácora (Must)
| Acción | SUPER_ADMIN / ADMIN | HR | SUPERVISOR | EMPLOYEE |
|---|---|---|---|---|
| Ver pendientes | Toda la empresa | Toda la empresa | Solo marcajes de su sucursal | No |
| Aprobar / rechazar | Sí | Sí | Solo marcajes de su sucursal (P1) | No |
| Decidir sobre un marcaje propio | No (P2) | No (P2) | No (P2) | No |
| Cambiar una decisión (H7) | Sí | Sí | No | No |

```gherkin
Escenario: Supervisor limitado a su sucursal
  Dado que soy SUPERVISOR de "Piantini"
  Entonces solo veo y decido pendientes cuya sucursal del marcaje es "Piantini"
  Y si envío de forma directa una decisión sobre un marcaje de otra sucursal, se rechaza y no cambia nada

Escenario: Supervisor sin sucursal
  Dado que soy SUPERVISOR sin sucursal asignada
  Entonces veo "No tienes sucursal asignada; pide a un administrador que te asigne una" y no puedo decidir

Escenario: Aislamiento entre empresas
  Dado que soy ADMIN de "demo"
  Cuando envío una decisión con el identificador de un marcaje de otra empresa
  Entonces se rechaza con el mismo mensaje que un marcaje inexistente y no cambia nada

Escenario: Marcaje propio
  Dado que mi usuario también es empleado y tengo un marcaje pendiente
  Entonces no veo los botones de decisión en ese marcaje y una decisión enviada de forma directa se rechaza

Escenario: Solo pendientes
  Cuando envío "aprobar" o "rechazar" sobre un marcaje que ya no está pendiente
  Entonces no cambia nada y veo "Este marcaje ya fue revisado por <nombre> el <fecha y hora>"

Escenario: Dos revisores a la vez
  Dado que dos revisores tienen abierto el mismo pendiente
  Cuando el primero lo aprueba y luego el segundo lo rechaza
  Entonces queda la decisión del primero y el segundo ve el mensaje del escenario anterior

Escenario: Bitácora
  Entonces cada aprobación, rechazo o cambio de decisión genera exactamente una entrada en la bitácora
       con autor, fecha, marcaje, estado anterior, estado nuevo y motivo o nota
  Y una aprobación masiva (H6) genera una entrada por cada marcaje
  Y la bitácora no incluye PIN ni datos biométricos
```

### H5 Trazabilidad visible (Must)
```gherkin
Escenario: Ver la decisión
  Dado un marcaje aprobado o rechazado
  Entonces en la lista general de Asistencia muestra "Aprobado por Carlos Méndez · 13/10 3:42 p. m." o "Rechazado por ... · <fecha>"
  Y al abrirlo veo el motivo del rechazo o la nota de aprobación

Escenario: Marcajes aprobados al recibirlos
  Dado un marcaje sin banderas que se aprobó solo al recibirlo
  Entonces se muestra "Aprobado" sin revisor, y se distingue de uno aprobado por una persona
```

### H6 Aprobación masiva (Should)
```gherkin
Escenario: Aprobar varios
  Dado que selecciono 15 pendientes en la vista "Pendientes"
  Cuando pulso "Aprobar 15" y confirmo
  Entonces se aprueban los 15 y veo "15 aprobados"
  Y si alguno ya había sido revisado por otra persona, se omite y el resumen dice "14 aprobados, 1 omitido (ya revisado)"

Escenario: Límite y rechazo
  Entonces se pueden seleccionar como máximo 50 a la vez (una página)
  Y el rechazo no es masivo: se hace uno por uno con su motivo (ver P4)
```

### H7 Cambiar una decisión (Should)
```gherkin
Escenario: Corregir
  Dado que soy ADMIN o HR y un marcaje fue rechazado por error
  Cuando elijo "Cambiar a Aprobado" y escribo el motivo del cambio (5 a 500 caracteres)
  Entonces queda Aprobado, la bitácora guarda ambas decisiones y la lista muestra la última
  Y lo mismo aplica de Aprobado a Rechazado

Escenario: Sin permiso
  Dado que soy SUPERVISOR
  Entonces no veo "Cambiar decisión" y una petición directa se rechaza
```

### H8 Filtros (Could)
- En la vista "Pendientes", filtros por sucursal (solo ADMIN/HR), motivo y rango de fechas del marcaje; quedan en la dirección de la página. El total se actualiza con el filtro.

### H9 El empleado ve la decisión (Could)
- En su historial de marcajes, el empleado ve "Pendiente de revisión", "Aprobado" o "Rechazado: <motivo>". No ve el nombre del revisor (ver P7).

## 5. Casos borde
| Caso | Comportamiento esperado |
|---|---|
| Empleado dado de baja con pendientes | Sus pendientes siguen en la vista y se pueden decidir. |
| Empleado cambió de sucursal | El pendiente lo revisa el supervisor de la sucursal del marcaje (P8). |
| Marcaje sin sucursal registrada | Solo lo ven y deciden ADMIN/HR. |
| Pendiente muy antiguo | Se puede decidir sin límite de antigüedad en esta entrega (P9). |
| Marcaje reenviado por la cola offline (mismo marcaje) | No crea un segundo pendiente ni cambia la decisión ya tomada. |
| Decisión sobre marcaje ya revisado | No cambia nada; mensaje con revisor y fecha (H4). |

## 6. Fuera de alcance
- Selfie, comparación facial, prueba de vida y mapa en el detalle (la selfie y la verificación facial aún no existen; el mapa de Stitch queda para después).
- Editar la hora, el tipo o la sucursal de un marcaje, y crear marcajes en nombre del empleado.
- Disputas iniciadas por el empleado (solicitud "Ajuste de marcaje" de Stitch / tipo de solicitud de disputa): tendrá spec propia, aunque reutilizará estas decisiones.
- Notificaciones al revisor o al empleado (correo, push, WhatsApp).
- Aprobación automática por reglas (p. ej. "aprobar si está a menos de 200 m").
- Aprobación de horas extra y descuentos por tardanza (van en pre-nómina).
- Implementar el bloqueo por cierre de pre-nómina (la pre-nómina aún no existe). **Regla decidida por el dueño (2026-10-13):** una vez cerrada la pre-nómina de un periodo, ningún marcaje de ese periodo puede aprobarse, rechazarse ni corregirse; la spec de pre-nómina debe imponerlo en servidor.
- Exportar a Excel o PDF, búsqueda global, pestañas "Diferidos" y "Rechazados" de Stitch.

## 7. Métrica de éxito
- **Seguridad**: 0 decisiones posibles fuera del alcance (otra empresa, otra sucursal para el supervisor, marcaje propio, rol EMPLOYEE) en las pruebas de permisos.
- **Trazabilidad**: 100 % de las decisiones tienen entrada en la bitácora con autor, estados y motivo (verificable cruzando decisiones y bitácora en staging).
- **Esfuerzo**: en una prueba con 3 personas que no conocen el sistema, revisar 10 pendientes (8 aprobaciones y 2 rechazos) toma 3 min o menos.
- **Uso** (a 30 días en producción): al menos el 90 % de los marcajes pendientes se decide en 72 h o menos, y ninguna empresa activa tiene pendientes con más de 14 días.

## 8. Preguntas abiertas para el dueño
La ★ marca nuestra recomendación. Los criterios de arriba usan la opción ★.

1. **¿El supervisor puede decidir?** ★ Sí, solo marcajes de su sucursal · solo puede ver; deciden ADMIN/HR.
2. **Decidir sobre un marcaje propio** (un usuario que también es empleado): ★ nadie decide sus propios marcajes; los decide otro revisor · se permite a ADMIN.
3. **Motivo**: ★ obligatorio al rechazar (5-500 caracteres) y opcional al aprobar · obligatorio en ambos · opcional en ambos · lista fija de motivos.
4. **Aprobación masiva (H6)**: ★ Should, solo para aprobar, hasta 50 por vez; el rechazo es uno por uno · también rechazo masivo con un motivo común · no incluirla.
5. **Corregir la hora al aprobar** (p. ej. "Hora del dispositivo desfasada"): ★ no; se aprueba o se rechaza tal cual (editar marcajes es otra feature) · permitir ajustar la hora con motivo.
6. **Contador de pendientes del Dashboard**: hoy cuenta solo los de los últimos 7 días. ★ contar todos los pendientes sin límite de fecha, para que coincida con la vista "Pendientes" · mantener 7 días y que la vista también muestre 7 días.
7. **¿Qué ve el empleado (H9)?**: ★ Could en esta entrega: estado y motivo del rechazo, sin nombre del revisor · también el nombre del revisor · nada hasta que exista el flujo de disputas.
8. **Supervisor cuando el empleado cambió de sucursal**: ★ decide el supervisor de la sucursal donde se hizo el marcaje · el de la sucursal actual del empleado.
9. **Antigüedad máxima para decidir** (✔ confirmada por el dueño 2026-10-13, con periodo cerrado = inmutable): ★ sin límite hasta que exista el cierre de pre-nómina; luego, solo marcajes de periodos abiertos · límite fijo (indicar días).
10. **Cambiar una decisión (H7)**: ★ Should, solo ADMIN/HR, con motivo obligatorio · las decisiones son definitivas · también el supervisor.
11. **Pendientes sin decidir al cerrar la pre-nómina** (para la spec de pre-nómina, no bloquea esta): ★ el cierre se bloquea hasta decidirlos todos · se tratan como rechazados · se tratan como aprobados.

Spec lista para aprobación del dueño.

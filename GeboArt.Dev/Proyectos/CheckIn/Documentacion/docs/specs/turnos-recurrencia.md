# Spec: Asignación de turnos por contrato y horario base del colaborador

Fecha: 2026-10-16  
Estado: Propuesta para aprobación del dueño  
Relacionada con: `docs/specs/turnos.md` (H2, H3, H9, H12) y `docs/specs/turnos-fase-2.md`

---

## 1. Objetivo
La programación manual de turnos semana a semana genera sobrecarga operativa en supervisores y administradores, así como desprotección en el marcaje de colaboradores con jornadas fijas si se omite duplicar el calendario. Esta funcionalidad vincula una plantilla de turno al contrato del empleado con vigencia configurable (indefinida o con fecha de término), proyectando automáticamente su horario en el calendario y en el módulo de marcaje a partir de la semana seleccionada, permitiendo registrar excepciones puntuales que prevalecen sobre el horario base sin duplicar registros vacíos en la base de datos.

---

## 2. Historias de usuario

| # | MoSCoW | Historia |
|---|---|---|
| **H1** | Must | Como admin, RRHH o supervisor, quiero asignar una plantilla de turno base al contrato de uno o varios colaboradores desde el diálogo "Aplicar plantilla" a partir de la semana seleccionada, indicando si es por tiempo indefinido o con fecha de término de contrato, para establecer su horario regular continuo sin repetir la asignación manual cada semana. |
| **H2** | Must | Como supervisor o admin, quiero ver automáticamente en el calendario de cualquier semana futura los turnos correspondientes a los días sugeridos de la plantilla contratada del colaborador, para tener visibilidad inmediata de la cobertura de personal sin necesidad de generar registros por adelantado. |
| **H3** | Must | Como supervisor o admin, quiero realizar modificaciones o asignar días libres en una celda diaria específica del calendario sobre un horario proyectado por contrato, para registrar excepciones operativas puntuales que tengan prioridad absoluta sobre el horario base. |
| **H4** | Must | Como colaborador, quiero que la pantalla `/marcar` y el indicador "Tu turno de hoy" reconozcan el turno de mi contrato vigente (o la excepción puntual si fue modificada), para validar mi asistencia, puntualidad y tolerancia de marcaje en tiempo y forma. |
| **H5** | Must | Como admin o RRHH, quiero visualizar en `/admin/empleados` la plantilla de turno base asignada a cada colaborador y su vigencia (indefinida o fecha de término), para auditar y consultar las condiciones de horario contractual del personal en su ficha. |
| **H6** | Should | Como supervisor, quiero que la lista de colaboradores en el diálogo "Aplicar plantilla" se restrinja únicamente a los empleados activos de mi sucursal asignada, para mantener la segregación de responsabilidades operativas. |
| **H7** | Could | Como supervisor o admin, quiero revertir una excepción puntual en el calendario para restaurar el turno original sugerido por el contrato base, para corregir cambios accidentales sin reconfigurar el contrato del colaborador. |
| **H8** | Won't (esta iteración) | Ciclos rotativos dinámicos 4x2 o 6x1 sin días fijos semanales, esquemas quincenales alternos (semana A / semana B), y asignación de múltiples turnos base simultáneos para un mismo colaborador. |

---

## 3. Criterios de aceptación (Gherkin)

### H1: Diálogo "Aplicar plantilla" y asignación al contrato (Must)

```gherkin
Escenario: Asignar plantilla por tiempo indefinido a un colaborador
  Dado que soy ADMIN, HR o SUPERVISOR en el calendario de la semana del lunes 19/10/2026
  Cuando abro el diálogo "Aplicar plantilla" (D3)
  Y elijo la plantilla "Matutino" (días sugeridos: lunes a viernes, 08:00 - 17:00)
  Y selecciono al colaborador "Ana Gómez"
  Y verifico que la casilla "Por tiempo indefinido" está marcada por defecto
  Y confirmo la acción
  Entonces se asocia la plantilla "Matutino" al perfil contractual de Ana Gómez
  Y la fecha de inicio de vigencia queda fijada en el lunes 19/10/2026
  Y la fecha de término de contrato queda sin valor (indefinida)
  Y el resumen de confirmación reporta la asignación exitosa del horario base

Escenario: Asignar plantilla con fecha de término de contrato
  Dado que estoy en el diálogo "Aplicar plantilla" en la semana del lunes 19/10/2026
  Cuando desmarco la casilla "Por tiempo indefinido"
  Entonces se habilita el selector "Fecha de término de contrato"
  Y cuando ingreso la fecha "2026-12-31" y confirmo
  Entonces el contrato de Ana Gómez registra inicio de vigencia el 19/10/2026 y término el 31/12/2026 inclusive

Escenario: Validación de fecha de término anterior al inicio de vigencia
  Dado que estoy en el diálogo "Aplicar plantilla" en la semana del lunes 19/10/2026
  Cuando desmarco "Por tiempo indefinido"
  E ingreso una fecha de término anterior al lunes 19/10/2026 (por ejemplo "2026-10-15")
  Entonces el sistema impide confirmar la acción
  Y muestra el mensaje de error "La fecha de término de contrato debe ser igual o posterior al inicio de la semana seleccionada"

Escenario: Aplicación masiva a todos los colaboradores de la sucursal
  Dado que soy SUPERVISOR de la sucursal "Piantini" con 15 colaboradores activos
  Cuando abro "Aplicar plantilla", selecciono "Operativo General" e indico "Seleccionar todos"
  Y mantengo marcada la casilla "Por tiempo indefinido" y confirmo
  Entonces los 15 colaboradores de "Piantini" quedan asociados a la plantilla "Operativo General" con vigencia desde la semana seleccionada
```

---

### H2: Proyección automática en el calendario (Must)

```gherkin
Escenario: Visualización automática en semanas futuras sin registros manuales
  Dado que Ana Gómez tiene asignada la plantilla "Matutino" (lunes a viernes) con vigencia indefinida desde el 19/10/2026
  Cuando un supervisor navega en el calendario a cualquier semana posterior (ej. semana del 23/11/2026 o en 3 meses)
  Entonces en la fila de Ana Gómez se visualiza automáticamente el turno "Matutino" en cada celda de lunes a viernes
  Y las celdas de sábado y domingo muestran "Libre"
  Y no se requieren registros preexistentes en la base de datos para mostrar dicha proyección

Escenario: Finalización de proyección por vencimiento de contrato
  Dado que Carlos Peña tiene asignada una plantilla con vigencia desde el 19/10/2026 hasta el 15/11/2026 inclusive (domingo)
  Cuando se consulta la semana del lunes 16/11/2026
  Entonces las celdas de Carlos Peña no muestran ningún turno proyectado y aparecen como "Libre"
  Y se muestra un indicador visual informativo en su fila que indica "Contrato finalizado el 15/11/2026"

Escenario: Consulta de semana previa al inicio de vigencia del contrato
  Dado que Ana Gómez inició vigencia de horario base el lunes 19/10/2026
  Cuando se navega a la semana previa (lunes 12/10/2026)
  Entonces las celdas de Ana Gómez no proyectan la plantilla "Matutino"
  Y muestran únicamente los turnos o estados que hayan sido asignados específicamente para esa semana anterior
```

---

### H3: Excepciones operativas prioritarias en el calendario (Must)

```gherkin
Escenario: Cambio puntual de turno en un día específico (excepción manual)
  Dado que Ana Gómez tiene turno proyectado "Matutino" (08:00 - 17:00) el miércoles 28/10/2026 según su contrato
  Cuando el supervisor hace clic en la celda del miércoles 28/10/2026 y selecciona la plantilla "Vespertino" (14:00 - 22:00)
  Entonces la celda del miércoles 28/10/2026 muestra el turno "Vespertino" identificado como excepción puntual
  Y los demás días de esa semana (lunes, martes, jueves, viernes) continúan proyectando "Matutino"
  Y la configuración contractual base de Ana Gómez permanece inalterada

Escenario: Asignación de día libre puntual sobre horario base
  Dado que Ana Gómez tiene turno proyectado el viernes 30/10/2026
  Cuando el supervisor selecciona la opción "Dar libre / Quitar turno" en esa celda
  Entonces la celda del viernes 30/10/2026 muestra el estado "Libre" como excepción manual
  Y el sistema no evalúa ausencia ni requiere marcaje para Ana Gómez en esa fecha

Escenario: Reversión de una excepción manual al horario base contractual (Could)
  Dado que la celda del miércoles 28/10/2026 tiene una excepción puntual ("Vespertino")
  Cuando el supervisor abre el menú contextual de la celda y elige "Restablecer a turno contractual"
  Entonces se elimina la excepción manual
  Y la celda vuelve a proyectar de inmediato el turno base "Matutino" correspondiente a su contrato
```

---

### H4: Coherencia en marcaje y "Tu turno de hoy" (Must)

```gherkin
Escenario: Colaborador consulta su turno del día bajo horario proyectado por contrato
  Dado que hoy es martes 27/10/2026 y no existe ninguna excepción manual registrada para Ana Gómez en esta fecha
  Y Ana Gómez tiene contrato base vigente con la plantilla "Matutino" (inicio 08:00, tolerancia 10 min)
  Cuando Ana Gómez accede a la pantalla `/marcar`
  Entonces la tarjeta "Tu turno de hoy" muestra el horario "08:00 a. m. - 05:00 p. m." (Matutino)
  Y si Ana marca su entrada a las 08:08 a. m., el marcaje se clasifica como puntual dentro de la tolerancia

Escenario: Colaborador consulta su turno del día con excepción manual registrada
  Dado que hoy es miércoles 28/10/2026 y existe una excepción puntual registrada con el turno "Vespertino" (inicio 14:00)
  Cuando Ana Gómez accede a `/marcar`
  Entonces "Tu turno de hoy" muestra el horario "02:00 p. m. - 10:00 p. m." (Vespertino)
  Y las reglas de tolerancia y cálculo de tardanza se evalúan contra las 14:00 y no contra el contrato base

Escenario: Marcaje en fecha posterior al término de contrato
  Dado que el contrato de Carlos Peña venció el 15/11/2026
  Cuando Carlos accede a `/marcar` el lunes 16/11/2026 y no tiene excepción manual
  Entonces el sistema indica "Sin turno programado para hoy"
  Y el marcaje de entrada (si se autoriza) no genera cálculo de tardanza
```

---

### H5: Visualización del turno contractual en `/admin/empleados` (Must)

```gherkin
Escenario: Ficha de colaborador con contrato indefinido
  Dado que visito la ficha del colaborador "Ana Gómez" en `/admin/empleados`
  Entonces en el bloque de información laboral se muestra la sección "Horario contractual"
  Y se visualiza: Plantilla "Matutino", Vigencia "Desde 19/10/2026 (Tiempo indefinido)" y Días "Lun, Mar, Mié, Jue, Vie"

Escenario: Ficha de colaborador con término de contrato programado
  Dado que visito la ficha del colaborador "Carlos Peña" en `/admin/empleados`
  Entonces en la sección "Horario contractual" se visualiza:
    Plantilla "Operativo General", Vigencia "19/10/2026 hasta 15/11/2026"
```

---

### H6: Segregación por rol y sucursales (Should)

```gherkin
Escenario: Supervisor limitado a su sucursal asignada
  Dado que soy SUPERVISOR de la sucursal "Bella Vista"
  Cuando abro el diálogo "Aplicar plantilla"
  Entonces en la lista de colaboradores únicamente se muestran empleados activos con sede en "Bella Vista"
  Y no es posible seleccionar ni asignar plantillas a colaboradores pertenecientes a otras sucursales
```

---

## 4. Prioridad MoSCoW
- **Must**:
  - H1: Diálogo "Aplicar plantilla" con asignación al contrato, checkbox "Por tiempo indefinido", selector de fecha de término y fecha de inicio de vigencia.
  - H2: Proyección automática en el calendario para semanas futuras según días sugeridos (`weekdays`) sin duplicar filas vacías.
  - H3: Registro de excepciones operativas prioritarias (cambio de turno o día libre) por celda diaria.
  - H4: Coherencia de lectura en `/marcar` y "Tu turno de hoy" (prioridad: excepción puntual > contrato base).
  - H5: Visualización del horario contractual y vigencia en `/admin/empleados`.
- **Should**:
  - H6: Segregación estricta de empleados en diálogo "Aplicar plantilla" por sucursal según el rol del usuario.
- **Could**:
  - H7: Acción explícita para revertir una excepción puntual y restaurar el horario contractual base.
- **Won't (esta iteración)**:
  - H8: Reglas de rotación cíclica 4x2 / 6x1, esquemas bisemanales alternos, y asignación de múltiples contratos horarios simultáneos.

---

## 5. Fuera de alcance
- Configuración de turnos partidos (doble jornada en un mismo día).
- Suspensión automática del contrato por licencias médicas o vacaciones prolongadas (se gestionan como excepciones puntuales o mediante el módulo de solicitudes).
- Ajuste automático de turnos contractuales por días feriados (los días feriados en CheckIn son informativos y no suprimen la programación salvo que el supervisor asigne libre manualmente).
- Disparadores de notificaciones salientes externas (WhatsApp / SMS) al actualizar el turno del contrato.

---

## 6. Métrica de éxito
- **Eficiencia en base de datos**: **0 filas redundantes** creadas para turnos futuros regulares no modificados.
- **Reducción de carga administrativa**: Reducción del tiempo de configuración horaria para personal regular de 20 minutos por sucursal a menos de **1 minuto** (**disminución >= 95%**).
- **Exactitud operativa**: **100% de coherencia** entre el horario base contractual vigente (o su excepción puntual) y la evaluación de tardanzas en `/marcar`.
- **Velocidad de carga**: Despliegue de cualquier semana futura en el calendario (hasta 52 semanas en el futuro) con tiempo de respuesta de grilla **menor a 250 ms**.

---

## 7. Preguntas abiertas y calibración epistémica
- **[Seguro] Vigencia de inicio**: La fecha de inicio de vigencia del horario base (`scheduleStartDate`) corresponde al lunes de la semana seleccionada en el calendario al momento de ejecutar la acción.
- **[Seguro] Regla de precedencia**: Toda excepción registrada en una celda diaria específica tiene prioridad estricta sobre la proyección del contrato base tanto en el calendario como en la pantalla `/marcar`.
- **[Probable] Actualización de horario base preexistente**: Si un colaborador ya cuenta con una plantilla de contrato asignada y se le aplica una nueva plantilla desde una fecha determinada, la nueva plantilla reemplaza la vigencia del contrato anterior a partir de esa fecha, conservando la historia pasada inalterada.
- **[Especulando] Excepciones previas al cambiar contrato**: Si un colaborador tiene excepciones manuales registradas en fechas futuras y se le reasigna un nuevo contrato base, ¿deben conservarse dichas excepciones o deben eliminarse para adoptar íntegramente el nuevo horario? *(Adoptado provisionalmente: Se conservan las excepciones manuales preexistentes salvo que el usuario las modifique celda por celda)*.
- **[Especulando] Desvinculación de horario base**: ¿Se requerirá un botón explícito de "Desvincular horario contractual" en `/admin/empleados` para dejar a un colaborador sin plantilla base indefinida sin darlo de baja? *(Pendiente de validación de negocio; actualmente puede asignarse término de contrato con fecha pasada o presente)*.

---

Spec lista para aprobación del dueño.

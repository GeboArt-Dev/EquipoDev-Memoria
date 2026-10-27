---
tags: [kelor, spec]
origen: "docs/specs/checkout-whatsapp-distribucion-equitativa.md"
tipo: spec
proyecto: "Kelor Original Clothing"
estado: no determinado
fecha: null
adaptado: 2026-10-26
---

# Especificación de Requerimiento: Checkout por WhatsApp con Distribución Equitativa (Balanceo de Carga)

## Diagnóstico y Calibración Epistémica
- `[Seguro]` En la implementación actual de la tienda (`frontend/components/cart/CartCheckoutView.tsx`), la opción de compra por WhatsApp está condicionada a la existencia previa de un asesor resuelto (`resolvedWhatsappAgent`), lo que restringe el canal únicamente a visitantes que ingresan mediante enlaces de vendedores con alias (`/w/[alias]` o parámetros `wa`/`wa_alias` con fuente de agente).
- `[Seguro]` El backend (`ClienteController.cs`) ya dispone de configuración parametrizada de asesores (`WHATSAPP_AGENTES`) con atributos de identidad (`vendedorId`, `vendedor`, `alias`, `telefono`, `activo`), horarios personalizados por día y tabla de contactos registrados (`Cliente_Whatsapp_Contacto`), pero carece de un servicio de asignación dinámica y balanceo en tiempo real.
- `[Seguro]` Los visitantes orgánicos (sin referido) actualmente no pueden continuar su compra por WhatsApp o son forzados exclusivamente al checkout web, desaprovechando la alta tasa de conversión que ofrece la atención asistida por mensajería en el mercado local.
- `[Probable]` La asignación equitativa en tiempo real requiere consultar el volumen de contactos asignados en el día calendario en curso bajo la zona horaria comercial oficial (`America/Santo_Domingo`) para evitar disparidad en la carga de trabajo entre vendedores.
- `[Especulando]` En escenarios donde ningún asesor esté disponible por encontrarse fuera de jornada comercial, el negocio requiere definir si se permite generar el contacto y abrir WhatsApp mostrando un aviso de horario, o si se inhabilita temporalmente el canal invitando a finalizar vía pasarela web.

---

## 1. Objetivo
Habilitar en el Checkout de la tienda la opción de finalizar o continuar la compra vía WhatsApp para todos los clientes (tanto referidos como orgánicos), implementando un algoritmo de distribución equitativa en tiempo real que balancee automáticamente los contactos orgánicos entre los asesores comerciales activos y disponibles según su carga diaria de atención, maximizando la conversión sin sobrecargar al equipo de ventas.

---

## 2. Historias de Usuario

### HU-01: Selección del canal WhatsApp para clientes orgánicos y referidos (Must)
**Como** cliente de la tienda online con productos en mi carrito,  
**quiero** elegir libremente entre finalizar mi compra en línea o continuarla vía WhatsApp,  
**para** recibir asesoría personalizada y coordinar los detalles de mi pedido por el canal de mi preferencia sin importar cómo llegué a la tienda.

### HU-02: Respeto y fidelización del asesor asignado en tráfico referido (Must)
**Como** asesor comercial de Kelor que comparte su enlace personalizado (`/w/[alias]`),  
**quiero** que los clientes que ingresen por mi enlace mantengan su asignación conmigo durante todo el proceso de checkout,  
**para** garantizar el seguimiento de mis ventas referidas y la comisión correspondiente.

### HU-03: Asignación equitativa inteligente para tráfico orgánico en tiempo real (Must)
**Como** gerente de ventas de la tienda,  
**quiero** que el sistema asigne automáticamente las solicitudes de compra de clientes orgánicos al asesor activo y disponible que tenga la menor cantidad de contactos recibidos en el día,  
**para** distribuir equitativamente las oportunidades comerciales y equilibrar la carga de atención del equipo.

### HU-04: Criterio de desempate determinístico en la asignación diaria (Must)
**Como** sistema de despacho y balanceo,  
**quiero** aplicar una regla clara de desempate cuando dos o más asesores disponibles tengan el mismo número mínimo de contactos en el día,  
**para** garantizar una rotación imparcial y predecible (round-robin por tiempo desde la última asignación).

### HU-05: Gestión de contingencia y atención fuera de horario comercial (Must)
**Como** cliente que compra fuera del horario comercial habitual,  
**quiero** conocer con claridad el estado de disponibilidad del equipo de atención y la hora de reapertura antes de enviar mi pedido,  
**para** saber cuándo recibiré respuesta sin generar falsas expectativas de inmediatez.

### HU-06: Registro, trazabilidad y conteo diario de asignaciones (Must)
**Como** administrador del sistema comercial,  
**quiero** que cada asignación de carrito/contacto a un asesor quede registrada con fecha, hora local, carrito asociado y tipo de tráfico (orgánico o referido),  
**para** alimentar el historial de auditoría y mantener exacto el conteo diario del balanceador.

### HU-07: Consistencia y fijación de asesor durante la sesión de checkout (Should)
**Como** cliente orgánico en proceso de checkout,  
**quiero** que el asesor asignado para mi carrito se mantenga idéntico si edito datos o recargo la página durante la misma sesión de compra,  
**para** no ser atendido por diferentes vendedores para un mismo pedido.

### HU-08: Indicador informativo del asesor de ventas en el checkout (Could)
**Como** comprador que elige continuar por WhatsApp,  
**quiero** ver en el resumen del checkout el nombre comercial del asesor que me atenderá,  
**para** tener una experiencia humana y personalizada antes de abrir la aplicación.

---

## 3. Criterios de Aceptación (Gherkin)

### HU-01: Selección del canal WhatsApp para clientes orgánicos y referidos
```gherkin
Escenario: Visualización del canal WhatsApp para cliente orgánico
  Dado que un cliente ingresa a la tienda sin enlace de vendedor ni cookies previas
  Y tiene al menos 1 producto agregado al carrito
  Cuando navega a la pantalla de checkout
  Entonces la opción de canal "Continuar compra por WhatsApp" está visible y seleccionable
  Y se muestra junto a la opción de "Pago en línea".

Escenario: Alternancia entre canales de compra
  Dado que el usuario está en la pantalla de checkout
  Cuando selecciona el canal "WhatsApp"
  Entonces se despliega el formulario simplificado de contacto (nombre, teléfono, correo, modalidad de entrega)
  Y no se le exige contraseña ni registro de cuenta previo.
```

### HU-02: Respeto y fidelización del asesor asignado en tráfico referido
```gherkin
Escenario: Cliente ingresa con enlace directo de asesor
  Dado que un cliente ingresa a la tienda mediante la URL "/es/w/lorena"
  Y el asesor "lorena" está configurado y activo en el sistema
  Cuando el cliente agrega productos y selecciona continuar compra por WhatsApp
  Entonces el sistema asigna el contacto directamente a "lorena"
  Y el enlace final de WhatsApp se genera con el número telefónico de "lorena"
  Y el tipo de asignación se registra como "REFERIDO".

Escenario: Asesor referido inactivo o inexistente
  Dado que un cliente ingresa con un alias de asesor "carlos-antiguo" que está inactivo o no existe
  Cuando el cliente procede a checkout por WhatsApp
  Entonces el sistema trata al cliente bajo el flujo de tráfico orgánico
  Y ejecuta el algoritmo de distribución equitativa entre los asesores activos disponibles.
```

### HU-03: Asignación equitativa inteligente para tráfico orgánico en tiempo real
```gherkin
Escenario: Asignación al asesor con menor carga en el día
  Dado que el cliente es de tráfico orgánico
  Y los asesores activos y disponibles en horario comercial tienen las siguientes asignaciones hoy:
    | Asesor | Activo | En Horario | Contactos Hoy |
    | Juan   | Sí     | Sí         | 5             |
    | Maria  | Sí     | Sí         | 3             |
    | Pedro  | Sí     | Sí         | 4             |
  Cuando el cliente confirma la solicitud de compra por WhatsApp
  Entonces el sistema asigna el contacto y carrito al asesor "Maria"
  Y el contador de contactos de "Maria" para el día actual se incrementa a 4
  Y se abre la conversación de WhatsApp dirigida al teléfono de "Maria".

Escenario: Exclusión de asesores fuera de horario o inactivos
  Dado que existen asesores en el sistema con diferente estado:
    | Asesor | Activo | En Horario | Contactos Hoy |
    | Luis   | No     | Sí         | 0             |
    | Ana    | Sí     | No         | 1             |
    | Sofia  | Sí     | Sí         | 6             |
  Cuando un cliente orgánico solicita checkout por WhatsApp
  Entonces el sistema excluye a "Luis" (por inactivo) y a "Ana" (por fuera de horario)
  Y asigna el contacto a "Sofia" por ser la única disponible en horario laboral.
```

### HU-04: Criterio de desempate determinístico en la asignación diaria
```gherkin
Escenario: Desempate por última asignación más antigua (LRU / Round-Robin)
  Dado que dos asesores disponibles tienen el mismo conteo mínimo del día:
    | Asesor | Contactos Hoy | Última Asignación Hoy |
    | Laura  | 2             | 10:15 AM              |
    | David  | 2             | 09:30 AM              |
  Cuando entra una nueva solicitud de cliente orgánico
  Entonces el sistema desempata a favor de "David" por tener la asignación más antigua
  Y se registra la nueva asignación para "David" actualizando su marca temporal.

Escenario: Desempate al inicio del día laboral con cero contactos
  Dado que es inicio de jornada comercial y todos los asesores disponibles tienen 0 contactos hoy
  Cuando entra la primera solicitud orgánica del día
  Entonces el sistema asigna según la fecha/hora de asignación del día anterior más antigua
  O en su defecto por orden determinístico de identificador (vendedorId ascendente)
  Garantizando que no se asigne siempre al mismo asesor en el primer turno.
```

### HU-05: Gestión de contingencia y atención fuera de horario comercial
```gherkin
Escenario: Solicitud orgánica cuando ningún asesor está en horario comercial
  Dado que la hora actual del negocio está fuera del horario comercial general y personalizado
  Y ningún asesor se encuentra en horario operativo
  Cuando el cliente se encuentra en el checkout
  Entonces el sistema muestra un banner informativo con el horario de atención (ej. "Atención disponible de lunes a sábado de 8:30 AM a 6:00 PM")
  Y permite al cliente continuar enviando el carrito por WhatsApp con la advertencia de que será atendido a primera hora del siguiente día hábil
  Y balancea la asignación al asesor con menor carga acumulada
  O le ofrece como alternativa destacada completar el pedido en línea con pasarela de pago.
```

### HU-06: Registro, trazabilidad y conteo diario de asignaciones
```gherkin
Escenario: Registro completo de trazabilidad tras asignación exitosa
  Dado que se asignó un cliente y carrito al asesor "Maria"
  Cuando finaliza la llamada de registro
  Entonces se almacena en base de datos el registro con:
    | Campo              | Valor Requerido                       |
    | CODIGO_CARRITO     | Código secuencial del carrito (CT...) |
    | CLIENTE_CODIGO     | Identificador único del cliente       |
    | VENDEDOR_ID        | Identificador numérico del vendedor   |
    | AGENTE_ALIAS       | Alias del asesor comercial            |
    | TIPO_ORIGEN        | "ORGANICO" o "REFERIDO"               |
    | FECHA_REGISTRO_UTC | Marca de tiempo UTC                   |
    | FECHA_REGISTRO_RD  | Fecha y hora local Santo Domingo      |
  Y dicho registro es contabilizado de inmediato para las siguientes solicitudes del día.
```

### HU-07: Consistencia y fijación de asesor durante la sesión de checkout
```gherkin
Escenario: Reingreso o recarga del cliente dentro de la misma sesión
  Dado que un cliente orgánico ya recibió la asignación del asesor "Pedro" para el carrito "CT1001"
  Cuando el cliente recarga la página o edita un producto de su carrito durante la misma sesión de compra
  Entonces el sistema mantiene asignado al asesor "Pedro" para ese carrito
  Y no recalcula un nuevo asesor hasta que el carrito sea finalizado o descartado.
```

---

## 4. Reglas de Negocio Detalladas

### RN-01: Criterios de Elegibilidad de Asesores
1. Un asesor es elegible para balanceo orgánico si y solo si:
   - Su flag `activo` en la configuración `WHATSAPP_AGENTES` es igual a `true`.
   - Posee un número de `telefono` válido (formato internacional sin signos, entre 10 y 15 dígitos numéricos).
   - Posee un `vendedorId` válido (> 0) y un `alias` único normalizado (alfanumérico y guiones, en minúsculas).
2. Si un asesor está deshabilitado temporalmente o marcado como inactivo por administración, queda automáticamente excluido de la bolsa de balanceo.

### RN-02: Disponibilidad Horaria en Tiempo Real
1. La zona horaria oficial del negocio es la configurada en `WHATSAPP_BUSINESS_HOURS_TIME_ZONE` (por defecto `America/Santo_Domingo`, UTC-4).
2. Si el asesor tiene habilitado horario personalizado (`customScheduleEnabled == true`), su disponibilidad se evalúa contra su matriz de rangos horarios del día de la semana (`customScheduleByDay`).
3. Si el asesor no tiene horario personalizado, su disponibilidad se rige por el horario comercial general de la tienda (`WHATSAPP_BUSINESS_HOURS_SCHEDULE` o `WHATSAPP_BUSINESS_HOURS_START`/`END`/`DAYS`).
4. Si el parámetro `WHATSAPP_BUSINESS_HOURS_ENABLED` está en `0` o `false`, se considera que el negocio opera sin restricción de horario (24/7) y todos los asesores activos son elegibles en todo momento.

### RN-03: Conteo Diario de Asignaciones
1. El conteo diario abarca desde las 00:00:00 hasta las 23:59:59 de la fecha actual en la zona horaria del negocio (`America/Santo_Domingo`).
2. Cada solicitud completada a través de WhatsApp (con carrito materializado y registrado) cuenta como una (1) unidad de carga para el asesor receptor.
3. Se contabilizan tanto los contactos referidos como los orgánicos asignados en el día, ya que ambos consumen tiempo real de atención del asesor.

### RN-04: Algoritmo de Asignación por Menor Carga (Least Assigned)
1. El balanceador selecciona el conjunto de asesores **Elegibles y Disponibles en el Minuto Actual**.
2. De dicho conjunto, se calcula el número total de asignaciones registradas en el día en curso.
3. Se selecciona el asesor con el menor valor de asignaciones (`MIN(contactos_hoy)`).

### RN-05: Regla Determinística de Desempate
1. Si dos o más asesores comparten la misma carga mínima del día, se selecciona aquel cuya última asignación registrada sea la más antigua en el tiempo (criterio Least Recently Used / LRU).
2. Si los asesores empatados tienen cero (0) asignaciones en el día actual, se evalúa la fecha/hora de su última asignación histórica.
3. Si persiste el empate (por ejemplo, asesores nuevos sin historial), se desempata por orden ascendente de `vendedorId`.

### RN-06: Contingencia y Operación Fuera de Horario
1. Si ningún asesor cumple los criterios de horario disponible en el momento de la consulta:
   - El sistema no debe mostrar error crítico de sistema.
   - Se debe desplegar un mensaje amigable indicando el horario comercial de atención y la hora estimada de reapertura.
   - Se debe mantener activa la opción de enviar el pedido por WhatsApp con la etiqueta `FUERA_DE_HORARIO`, asignándolo con el algoritmo de menor carga al asesor correspondiente para su atención al inicio de la siguiente jornada.
   - Se debe destacar visualmente como opción recomendada continuar la compra mediante la pasarela de pago web en línea.

### RN-07: Persistencia y Afinidad de Sesión
1. Cuando un cliente ingresa por tráfico referido (`wa_src=agent` con alias válido), su preferencia se guarda en cookie/sesión (`KELOR_WA_ALIAS`) con vigencia durante su sesión de compra.
2. Si un cliente orgánico solicita continuar por WhatsApp y el sistema le asigna un asesor, esa asignación queda vinculada al código secuencial del carrito (`CODIGO_CARRITO`) para evitar que recargas o modificaciones reasignen a otro vendedor.

### RN-08: Formato del Enlace y Mensaje de WhatsApp
1. El enlace de salida debe construirse según el dispositivo del usuario:
   - Móvil: `https://wa.me/{telefono}?text={mensaje}`
   - Escritorio / Web: `https://web.whatsapp.com/send?phone={telefono}&text={mensaje}`
2. El mensaje prellenado debe contener:
   - Encabezado con código único de carrito (`CT...`).
   - Lista detallada de productos con cantidad, modelo, color, talla y subtotales.
   - Modalidad de entrega seleccionada (Envío nacional, Entrega a domicilio o Retiro en tienda) y costo asociado.
   - Total estimado de la compra.
   - Enlace directo al carrito compartido (`tokenizado`) con expiración configurada para que el asesor pueda consultar y procesar el pedido.

---

## 5. Impacto en Checkout y Endpoints Requeridos (Visión de Negocio)

### 5.1 Ajustes Funcionales en Frontend (`CartCheckoutView.tsx`)
- Habilitar la visibilidad y selección del canal `WHATSAPP` independientemente de si el visitante tiene alias previo o es orgánico.
- Si el cliente es referido, mostrar el asesor asignado; si es orgánico, indicar que será atendido por el próximo asesor disponible.
- Solicitar la asignación al momento de avanzar al paso de WhatsApp o al confirmar el envío.
- Manejar adecuadamente los avisos de fuera de horario sin bloquear el deseo de compra del usuario.

### 5.2 Necesidades de Contrato y Endpoints en Backend (Concepto Funcional)
1. **Consulta de Disponibilidad y Asesor Asignado (`GET /api/whatsapp/assigned-agent` o extensión de `/api/public/config`)**:
   - Entrada: `aliasReferido` (opcional), `codigoCarrito` (opcional).
   - Salida: Asesor resuelto (`alias`, `vendedorId`, `nombre`, `telefono`), estado horario (`disponibleAhora`, `horarioInicio`, `horarioFin`, `mensajeFueraDeHorario`), y tipo de asignación (`REFERIDO`, `ORGANICO_BALANCEADO`, `PREVIO_SESION`).
2. **Registro de Pedido WhatsApp con Balanceo Automático (`POST Cliente/CLIENTE_WHATSAPP_REGISTRO_PEDIDO_WEB`)**:
   - Ajustar el endpoint existente para que, en caso de recibir `AGENTE_ALIAS` vacío o nulo (tráfico orgánico), ejecute en backend la asignación equitativa en tiempo real de forma transaccional.
   - Devolver en la respuesta el asesor finalmente asignado (`AGENTE_ALIAS`, `VENDEDOR_ID`, `TELEFONO`) para que el frontend abra la conversación con el destinatario exacto.
   - Registrar la asignación en la tabla de trazabilidad `Cliente_Whatsapp_Contacto` marcando si fue `ORGANICO` o `REFERIDO`.

---

## 6. Prioridad MoSCoW

### Must Have (Obligatorio en esta iteración)
- Desbloqueo del canal WhatsApp en Checkout para tráfico orgánico sin depender de parámetros URL obligatorios.
- Algoritmo de asignación orgánica en tiempo real considerando: asesores activos, horario disponible del día/hora actual y menor conteo de contactos hoy.
- Criterio de desempate determinístico (LRU por última asignación o round-robin).
- Respeto incondicional del asesor en tráfico referido válido.
- Registro de trazabilidad con fecha/hora local RD, carrito y tipo de tráfico (orgánico vs referido).
- Apertura automática de WhatsApp dirigida al teléfono del asesor asignado con el mensaje completo del carrito.

### Should Have (Deseable de alto impacto)
- Afinidad de sesión: persistir el asesor asignado a nivel de carrito/sesión para evitar reasignaciones en reintentos.
- Mensaje y estado visual claro cuando el usuario compre fuera de horario laboral (con hora de apertura).
- Sugerencia de finalizar por pasarela de pago web si todos los asesores están fuera de línea.

### Could Have (Opcional si hay holgura)
- Tarjeta visual en checkout con avatar/nombre del asesor que atenderá la orden.
- Límite máximo de capacidad diaria de contactos por asesor (contingencia de sobrecarga).

### Won't Have (Fuera de esta iteración)
- Chat en vivo integrado directamente en la página web sin salir a la aplicación de WhatsApp.
- Bot de inteligencia artificial que responda automáticamente los mensajes de WhatsApp.
- Módulo administrativo de reasignación manual de chats en tiempo real.
- Notificaciones automáticas por webhook desde WhatsApp Business API (se mantiene el flujo estándar por enlaces `wa.me`).

---

## 7. Fuera de Alcance
- Modificación del flujo de pasarela de pago AZUL o pagos con tarjeta.
- Cambios en las reglas de cálculo de impuestos, cupones o costos de envío.
- Alteración de la estructura de tablas maestras de clientes y productos que no guarde relación directa con la trazabilidad del contacto por WhatsApp.
- Integración de proveedores de mensajería externos no oficiales.

---

## 8. Métricas de Éxito
- **Apertura de canal**: 100% de los visitantes en checkout (tanto referidos como orgánicos) tienen la posibilidad de seleccionar compra por WhatsApp.
- **Equidad de distribución**: Desviación estándar menor al 15% en el número de contactos diarios asignados entre asesores con el mismo horario de trabajo disponible al final de la jornada.
- **Tasa de conversión en Checkout**: Incremento proyectado de al menos 18% en órdenes iniciadas desde el checkout al abrir el canal de WhatsApp al tráfico orgánico.
- **Latencia de asignación**: El tiempo de cálculo y respuesta de asignación del asesor en el checkout debe ser inferior a 350 milisegundos.
- **Trazabilidad comprobable**: 100% de los carritos continuados por WhatsApp cuentan con registro en base de datos con asesor, fecha/hora y origen.

---

## 9. Preguntas Abiertas

1. `[Probable]` **Capacidad o pausa de asesor**: Si un vendedor activo toma su descanso o almuerzo dentro de su turno habitual, ¿se contemplará en una fase posterior una opción en el panel de administración para marcarse temporalmente en "Pausa / No disponible" sin desactivar toda su cuenta?
2. `[Probable]` **Asignación fuera de horario**: Cuando el cliente compra a las 11:00 PM (fuera de horario comercial), el requerimiento propone balancearlo al asesor con menor carga acumulada y advertirle al usuario la hora de respuesta. ¿El negocio aprueba que se le envíe el mensaje de WhatsApp al vendedor en ese horario no laboral para que lo responda a primera hora del día siguiente, o prefiere no permitir la apertura de WhatsApp hasta las 8:30 AM?
3. `[Especulando]` **Pesos o cuotas por asesor**: ¿Todos los asesores activos tienen la misma prioridad de atención (1 a 1), o existen asesores senior/principales que deban recibir una proporción mayor de tráfico (ej. distribución ponderada)? *Se asume paridad 1:1 para este MVP.*
4. `[Probable]` **Duración de la afinidad de sesión**: Si un cliente orgánico regresa 3 días después con un nuevo carrito sin enlace referido, ¿se le vuelve a balancear equitativamente o se le debe recordar y mantener el mismo asesor que lo atendió en su compra anterior? *Se asume nuevo balanceo equitativo si no hay cookie de referido activa.*

---
*Spec lista para aprobación del dueño.*

---
Proyecto: [[KOC]]

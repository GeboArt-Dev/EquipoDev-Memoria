---
tipo: spec
proyecto: Smart Logic Solutions
feature: rediseno-cierre-de-caja
estado: APROBADA
fecha: 2026-12-13
aprobada: 2026-12-13
issue: 136
tags: [Smart Logic Solutions, spec]
---

# Spec - Rediseño Cierre de caja

Proyecto: [[Proyectos/Smart Logic Solutions/Inicio]] · Issue base: **#136** (cuadre ciego y desglosado, parte de interfaz y desglose) · UX: [[UX - Rediseño Cierre de caja]] (rev. 2, **Alternativa B elegida por el dueño**) · Base: [[Dev - Conteo ciego backend]], [[Dev - Conteo ciego frontend]], [[QA - Conteo ciego]], [[Review - Conteo ciego]], [[Spec - Trazabilidad del dinero]] (#124), [[Spec - Retiro parcial de efectivo]] (#130), [[Spec - Modificar cierre de caja con autorizacion]] (#122), [[ADR 014 - Rediseno mensajes de coordinacion v3]] (cola «Pagos por confirmar»).

Estado: **APROBADA 13/12/2026** por el dueño, con los ajustes de la rev. 3. Decisiones en la sección 9. Los valores marcados «(por defecto, el dueño puede cambiarlo)» son recomendaciones del Product Owner vigentes mientras el dueño no diga otra cosa.

## Registro
- rev. 1 (13/12/2026): propuesta con HU-12 en tres opciones y 11 preguntas abiertas.
- rev. 2 (13/12/2026): Opción A para HU-12, confirmación sin monto, corrección de una transferencia que no aparece en el banco, valores por defecto.
- rev. 3 (13/12/2026, **APROBADA**): el permiso de confirmar transferencias se queda como hoy (administradores e internos con asignar delivery); en la recepción se ven y se pueden confirmar las transferencias pendientes; el comprobante lo envía el cliente por el bot y lo ve el personal interno; la Torre de control no muestra transferencias de hoy y oculta «Dinero recibido hoy» y «Ganancia SLS hoy» mientras el día está a ciegas (HU-13).

## 0. Contexto verificado

- [Seguro] El conteo ciego (#136 partes 1 y 4, v2.15.x) oculta hoy **efectivo y transferencias** esperados hasta confirmar el conteo; el cajero escribe a mano el efectivo y las transferencias contados. Reglas vigentes: un conteo por fecha; primer conteo con diferencia → observación (10-500) y supervisor al guardar aunque luego cuadre; «Corregir conteo» registra antes/después; Torre de control oculta efectivo y transferencias de hoy y lo recibido ayer sin conteo.
- [Seguro] Antes de «Generar» la pantalla muestra «RD$ 0.00» fijo en SISTEMA, CAJA y DIFERENCIA (UX D1).
- [Seguro] En la recepción del mensajero (#124), el medio de pago de cada cobro lo decide **la caja al recibir**: en «Recibir todas» el receptor escribe la transferencia que **informa el mensajero** y el resto se toma como efectivo, repartido en cascada; en la recepción individual el receptor indica efectivo y transferencia de la orden (`CapaNegocio/ReglasRecepcion.cs`, `ValidarMontos` y `Repartir`).
- [Seguro] El bot (v3, #162) pregunta Efectivo/Transferencia en el aviso «en ruta»; con Transferencia el cliente envía comprobante, la orden queda «Por confirmar» y la confirma un interno con permiso de asignar delivery o un administrador en «Pagos por confirmar»; el mensajero ve «Pago confirmado» al momento. La confirmación es por orden y sin monto; la cola muestra total, pago adelantado y por cobrar.
- [Probable] Hoy no hay vínculo entre esa confirmación y el monto de transferencia que la caja escribe al recibir. Esta spec lo crea (HU-12).

## 1. Objetivo

El cierre de caja actual muestra ceros engañosos, no tiene orden de pasos y obliga a escribir a mano montos que no se cuentan físicamente (transferencias). Se rediseña como una página única con seis secciones numeradas y resumen fijo, con efectivo contado por denominación (guardado para ticket y auditoría) y transferencias precargadas que solo suman si están confirmadas. Beneficiarios: el personal de caja (flujo claro) y el dueño y la administración (control del efectivo sin juez y parte).

## 2. Actores

| Actor | Definición |
|---|---|
| Cajero / receptor | Usuario interno con «Cierre de caja» (hoy Stiven, Kelvin, GeboArt) |
| Supervisor | Usuario interno con «Autorizar cierres de caja» |
| Confirmador de transferencias | Administrador o usuario interno con permiso de asignar delivery (como hoy en «Pagos por confirmar») |
| Administrador | Usuario interno con panel administrativo; además anula confirmaciones (RN-17) |
| Mensajero | Usuario Delivery; informa en la entrega que el cliente pagó por transferencia |
| Cliente final | Envía el comprobante de la transferencia por el bot de WhatsApp (opcional) |

## 3. Reglas de negocio

- **RN-1** Al abrir la pantalla se carga sola la fecha de hoy. Cambiar la fecha recarga sola. El botón «Generar» pasa a llamarse «Actualizar».
- **RN-2** Mientras no hay datos (carga, error o fecha sin elegir) los montos se muestran «—» con su explicación; nunca «RD$ 0.00» como marcador. «RD$ 0.00» solo aparece cuando el valor real es cero.
- **RN-3** Secciones en orden: ① Fecha, ② Contar efectivo, ③ Transferencias, ④ Confirmar conteo, ⑤ Resultado y retiros, ⑥ Guardar cierre. Cada sección muestra su estado (Pendiente / En curso / Hecho / Bloqueado) y se desbloquea al completar la anterior. Resumen del cierre siempre visible.
- **RN-4 Efectivo a ciegas.** Antes de confirmar el conteo no se muestra ni se envía al navegador: efectivo esperado, total cobrado, total esperado (efectivo + transferencias), diferencia, lectura teórica en dinero, «Dinero de los mensajeros» en dinero ni disponible de retiros. Aplica a todos, también administradores.
- **RN-5 Desglose obligatorio.** El efectivo contado se obtiene **solo** del contador por denominación: billetes 2000, 1000, 500, 200, 100, 50; monedas 25, 10, 5, 1. No se puede escribir el total a mano. Efectivo contado = Σ (denominación × cantidad). Cantidad por fila: entero de 0 a 99,999 (por defecto, el dueño puede cambiarlo).
- **RN-6 El desglose se guarda** con el conteo confirmado, con cada corrección (antes y después por denominación) y con el cierre guardado o rehecho; aparece en el ticket y en la auditoría. Es inmutable como el resto del conteo.
- **RN-7 Transferencias no van a ciegas.** Al generar, la sección ③ trae precargado el total de las transferencias **confirmadas** de las órdenes recibidas en la fecha, en solo lectura, con la leyenda «Lo valida un administrador» (texto aprobado por el dueño) y una lista desplegable. El cajero no puede modificarlo.
- **RN-8** Todo lo que suma como transferencia en el cierre está confirmado; no se exige anular transferencias antes de guardar.
- **RN-9 Pagos mixtos.** De una orden pagada en parte en efectivo y en parte por transferencia, solo la parte por transferencia ya registrada suma en ③; la parte en efectivo suma al efectivo esperado.
- **RN-10** El total de transferencias que usan Confirmar, Corregir, Guardar y Rehacer es siempre el calculado por el servidor, nunca el enviado por la pantalla.
- **RN-11 Comprobante opcional.** El comprobante lo envía el cliente por el bot de WhatsApp; no es obligatorio para confirmar, sumar ni guardar. Lo puede ver cualquier usuario interno.
- **RN-12** Se mantienen sin cambios: primer conteo con diferencia → observación (10-500) + supervisor al guardar; «Corregir conteo» registra antes/después; retiros (#130); Ver/Rehacer/Anular con autorización (#122); plazos, bloqueo por intentos y auditoría.
- **RN-13 Quién confirma transferencias:** sin cambios respecto a hoy (administradores e internos con permiso de asignar delivery), en «Pagos por confirmar» y en la recepción (RN-16).
- **RN-14 Monto de la transferencia.** La confirmación no pide ni registra un monto: confirma el monto de transferencia **ya registrado** en la orden (el pendiente de la orden si se pagó toda por transferencia; en pago mixto, la parte por transferencia registrada al informar el pago en la entrega). Se muestra ese monto antes de confirmar.
- **RN-15 Efectivo exigido al mensajero.** Al recibir, efectivo exigido = pendiente de las órdenes recibidas − transferencias confirmadas de esas órdenes. La transferencia de la recepción llega precargada desde lo confirmado y el receptor no la escribe ni la cambia.
- **RN-16 Transferencias pendientes en la recepción.**
  - Al recibir a un mensajero se listan sus transferencias **informadas y pendientes de confirmar** (orden, monto registrado, si tiene comprobante).
  - Quien tenga permiso de confirmar (RN-13) puede confirmarlas ahí mismo; el servidor recalcula la transferencia precargada y el efectivo exigido **antes** de que se cuente el efectivo del mensajero.
  - Lo que siga sin confirmar al registrar la recepción (por defecto, el dueño puede cambiarlo): esa orden **no entra en la recepción**. Queda «Transferencia por confirmar» a cargo del mensajero, no se exige su monto en efectivo y no entra en ningún cierre. Cuando se confirme, se recibe en una recepción posterior y entra en el cierre del día de esa recepción. Si se determina que la transferencia no existe, el confirmador la marca «No recibida» con motivo y el monto pasa a efectivo exigido al mensajero en su siguiente recepción. La sección ① del cierre muestra la cantidad de órdenes en esta situación.
- **RN-17 Transferencia confirmada que no aparece en el banco** (decisión del dueño): un administrador anula la confirmación con motivo; si el cierre de esa fecha ya está guardado, se rehace con autorización (flujo del #122) y el monto pasa a efectivo exigido al mensajero de esa orden.
- **RN-18 Torre de control a ciegas.** Mientras la fecha de hoy no tenga conteo confirmado ni cierre válido, la Torre de control no muestra transferencias de hoy y oculta también las tarjetas «Dinero recibido hoy» y «Ganancia SLS hoy» (revelan lo recolectado).

## 4. Historias de usuario

### HU-1 Carga automática y sin ceros engañosos — **Must**

Como cajero, quiero que al abrir el cierre se cargue sola la fecha de hoy y que sin datos se vea «—», para no confundir un cero de marcador con un cierre en cero.

```gherkin
Escenario: Apertura con la fecha de hoy
  Dado que hoy es 13/12/2026 y hay 42 facturas recibidas
  Cuando abro «Cierre de caja»
  Entonces la fecha es 13/12/2026 y los datos se cargan sin pulsar ningún botón
  Y la sección ① muestra 42 facturas, la cantidad de mensajeros y de recepciones
  Y la cantidad de órdenes con «Transferencia por confirmar» fuera de recepción

Escenario: Cambio de fecha
  Cuando elijo otra fecha
  Entonces los datos se recargan solos con esa fecha sin pulsar ningún botón

Escenario: Actualizar
  Dado la fecha cargada
  Entonces existe el botón «Actualizar» y no existe ningún botón «Generar»
  Cuando entra una recepción nueva y pulso «Actualizar»
  Entonces las cantidades y la lista de transferencias incluyen la recepción nueva

Escenario: Sin datos todavía
  Dado que la carga no ha terminado, falló o no hay fecha elegida
  Entonces todos los montos del resumen y de las secciones muestran «—» con un texto explicativo
  Y el texto «RD$ 0.00» aparece 0 veces

Escenario: Error de carga
  Cuando la carga falla
  Entonces se muestra el mensaje del servidor y «Reintentar», y las secciones ② a ⑥ quedan bloqueadas

Escenario: Fecha sin facturas
  Dado una fecha sin facturas recibidas
  Entonces se muestra «No hay facturas recibidas el dd/mm/aaaa. No hay nada que cerrar.» y las secciones ② a ⑥ no se muestran
```

### HU-2 Página única con secciones numeradas y resumen fijo — **Must**

Como cajero, quiero ver el cierre como seis pasos en orden con un resumen siempre visible, para saber qué me falta sin buscar en la pantalla.

```gherkin
Escenario: Orden y desbloqueo
  Dado la fecha cargada con facturas
  Entonces veo las secciones ① a ⑥ en ese orden, cada una con su estado
  Y ④ está bloqueada hasta que ② tenga un efectivo contado y ③ haya cargado
  Y ⑤ y ⑥ están bloqueadas hasta confirmar el conteo

Escenario: Resumen antes de confirmar
  Dado el conteo sin confirmar
  Entonces el resumen muestra efectivo contado (en vivo), transferencias (monto y cantidad) y total contado
  Y el efectivo del sistema y la diferencia muestran candado con «Se verá al confirmar el conteo»

Escenario: Resumen después de confirmar
  Dado el conteo confirmado
  Entonces el resumen muestra Contado / Sistema / Diferencia para efectivo, transferencias y total
  Y la diferencia se indica con texto y signo: «Cuadra», «Faltante −RD$ x» o «Sobrante +RD$ x»

Escenario: Pantalla pequeña
  Dado un ancho menor de 576 px
  Entonces se ve una columna con una barra inferior fija con el efectivo contado, las transferencias y el botón del paso actual
  Y ninguna sección ni dato del escritorio desaparece
```

### HU-3 Contar el efectivo por denominación — **Must**

Como cajero, quiero contar el efectivo por billetes y monedas y que el sistema sume, para no cometer errores de suma y que mi conteo sea verificable.

```gherkin
Escenario: Suma del contador
  Dado la sección ② en curso
  Cuando escribo 3 billetes de 2000, 12 de 1000, 7 de 500, 4 monedas de 25, 3 de 5 y 8 de 1
  Entonces cada fila muestra su subtotal y el efectivo contado es RD$ 21,623.00

Escenario: Denominaciones disponibles
  Entonces el contador tiene exactamente: billetes 2000, 1000, 500, 200, 100, 50 y monedas 25, 10, 5, 1

Escenario: Sin total a mano
  Entonces no hay ningún campo para escribir el efectivo total
  Y si se envía al servidor un efectivo que no es igual a la suma del desglose, se rechaza y no se registra nada

Escenario: Cantidad no válida
  Cuando escribo una cantidad negativa, con decimales, no numérica o mayor de 99,999
  Entonces la fila se marca con «Escriba una cantidad entera de 0 a 99,999» y no se puede confirmar

Escenario: Efectivo cero
  Dado todas las cantidades en 0
  Cuando pulso «Confirmar conteo»
  Entonces se pide confirmar «¿No hay efectivo?» antes de registrar
```

### HU-4 Guardar el desglose — **Must**

Como dueño, quiero que el desglose por denominación quede guardado con el conteo, sus correcciones y el cierre, para auditar cómo se llegó al efectivo contado.

```gherkin
Escenario: Desglose del primer conteo
  Cuando confirmo el conteo con el desglose de HU-3
  Entonces queda registrado el desglose con usuario y hora del servidor y la suma es igual al efectivo del conteo (diferencia 0.00)

Escenario: Corrección
  Dado el conteo confirmado
  Cuando corrijo 1 billete de 500 más
  Entonces queda registrada la corrección con el desglose anterior y el nuevo, quién y cuándo
  Y el desglose anterior no se modifica ni se borra

Escenario: Ticket del cierre
  Cuando guardo el cierre y se imprime
  Entonces el ticket muestra las denominaciones con cantidad (ej. «2,000 x 3 = 6,000.00»), el total, el primer conteo y las correcciones
  Y la suma de las líneas es igual al efectivo contado del cierre (diferencia 0.00)

Escenario: Rehacer
  Dado un cierre guardado que se rehace con autorización
  Entonces el desglose del cierre nuevo queda guardado y el del anulado se conserva para consulta

Escenario: Cierres anteriores
  Dado un cierre guardado antes de esta versión
  Entonces se muestra e imprime sin desglose, con el aviso «Desglose no disponible: cierre anterior al conteo por denominación»
```

### HU-5 Transferencias precargadas en solo lectura — **Must**

Como dueño, quiero que el total de transferencias llegue precargado y no lo escriba el cajero, para que quien maneja el dinero no valide sus propias transferencias.

```gherkin
Escenario: Precarga al generar
  Dado 9 transferencias confirmadas de órdenes recibidas en la fecha por RD$ 8,450.00
  Cuando se carga la fecha, antes de confirmar el conteo
  Entonces ③ muestra «RD$ 8,450.00 · 9 cobros», insignia «Precargado» y «Lo valida un administrador»
  Y el campo no se puede editar

Escenario: Lista desplegable
  Cuando despliego «Ver las 9 transferencias»
  Entonces veo por cobro: N.º de orden, mensajero, hora de recepción, monto, quién la confirmó y si tiene comprobante
  Y la suma de la lista es igual al total de ③ (diferencia 0.00)

Escenario: Pago mixto
  Dado la orden F-110 con pendiente RD$ 1,500.00 con RD$ 500.00 registrados por transferencia y confirmados
  Entonces ③ suma solo RD$ 500.00 de esa orden y la lista la muestra con RD$ 500.00
  Y los RD$ 1,000.00 restantes forman parte del efectivo esperado (oculto hasta confirmar)

Escenario: Transferencia no confirmada
  Dado una orden con transferencia informada y no confirmada
  Entonces no suma en ③ ni en el efectivo esperado, porque no entró en ninguna recepción (RN-16)

Escenario: Sin transferencias
  Dado una fecha sin transferencias confirmadas
  Entonces ③ muestra «No hay cobros por transferencia en esta fecha.» y RD$ 0.00 (cero real)

Escenario: El servidor manda
  Cuando se envía al confirmar, corregir, guardar o rehacer un total de transferencias distinto del calculado
  Entonces se usa el calculado por el servidor y el valor enviado se ignora

Escenario: Fallo de la lista
  Cuando la lista de transferencias no carga
  Entonces se muestra «No se pudo cargar la lista de transferencias» + «Reintentar» y «Confirmar conteo» queda bloqueado
```

### HU-6 El efectivo sigue a ciegas — **Must**

Como dueño, quiero que mostrar las transferencias no permita deducir el efectivo esperado, para conservar el conteo ciego.

```gherkin
Escenario: Nada deducible antes de confirmar
  Dado una fecha sin conteo confirmado ni cierre válido
  Cuando un cajero o un administrador carga la fecha, en pantalla o llamando al servidor
  Entonces la respuesta no contiene efectivo esperado, total cobrado, total esperado, diferencia, lectura teórica en dinero, dinero de los mensajeros ni disponible de retiros
  Y sí contiene cantidades, retiros escritos por personas y el total y la lista de transferencias

Escenario: Revelado al confirmar
  Cuando confirmo el conteo
  Entonces se muestran efectivo esperado, total esperado y diferencia, y ⑤ se desbloquea

Escenario: Diferencia del primer conteo
  Dado que lo contado en transferencias es igual a lo calculado
  Entonces la diferencia del primer conteo es la del efectivo
  Y si es distinta de 0.00, guardar exige observación (10-500) y supervisor aunque el conteo corregido cuadre
```

### HU-7 Resultado, retiros y guardado — **Must**

Como cajero, quiero revisar el resultado y los retiros del día y guardar el cierre en las dos últimas secciones, para terminar sin salir de la página.

```gherkin
Escenario: Resultado
  Dado el conteo confirmado
  Entonces ⑤ muestra la comparativa Contado / Sistema / Diferencia, el primer conteo, las correcciones, los retiros del día con el disponible y, plegados, «Ver cómo se calcula», «Dinero de los mensajeros» y «Facturas de días anteriores»

Escenario: Retiros solo se revisan en ⑤ (por defecto, el dueño puede cambiarlo)
  Entonces ⑤ lista los retiros del día sin botón para registrar uno nuevo
  Y registrar un retiro sigue en «Retiro de efectivo»; después hay que pulsar «Actualizar»

Escenario: Corregir conteo
  Cuando pulso «Corregir conteo»
  Entonces se reabre el contador con el aviso «El cambio queda registrado»

Escenario: Guardar
  Dado ⑥ desbloqueada
  Cuando hay faltante o el primer conteo tuvo diferencia
  Entonces se exige observación de 10 a 500 caracteres y autorización de supervisor antes de guardar
  Cuando no hay diferencia en el primer conteo ni faltante
  Entonces «Guardar e imprimir» guarda sin autorización

Escenario: Guardado
  Cuando el cierre se guarda
  Entonces aparece «Cierre guardado por X el dd/mm hh:mm» y las secciones quedan plegadas en solo lectura
```

### HU-8 Compatibilidad con Ver / Rehacer / Anular — **Must**

Como supervisor, quiero que el cierre existente se vea, rehaga y anule como hoy dentro del nuevo diseño, para no perder controles del #122.

```gherkin
Escenario: Fecha con cierre guardado
  Dado una fecha con cierre válido
  Cuando la abro
  Entonces veo el resumen en solo lectura y el aviso del cierre existente con Ver, Rehacer, Anular y Reimprimir según mis permisos

Escenario: Rehacer
  Cuando rehago con autorización
  Entonces la fecha no se puede cambiar, ② es editable con el aviso de registro, ③ se recalcula con las transferencias confirmadas vigentes y ⑥ dice «Guardar cambios»
```

### HU-9 Comprobante opcional de una transferencia — **Could**

Como personal interno, quiero ver el comprobante que envió el cliente por WhatsApp cuando exista, para respaldar la transferencia, sin que sea obligatorio.

```gherkin
Escenario: Sin comprobante
  Dado una transferencia confirmada sin comprobante
  Entonces suma en ③ y el cierre se puede guardar

Escenario: Con comprobante enviado por el cliente
  Dado que el cliente envió el comprobante por el bot de WhatsApp
  Entonces la lista de ③, la recepción y «Pagos por confirmar» indican «Con comprobante»
  Y cualquier usuario interno lo puede abrir
  Y un mensajero, un cliente (empresa) o una llamada sin sesión no lo pueden abrir
```

### HU-10 Accesibilidad — **Should**

```gherkin
Escenario: Teclado y lector
  Entonces todo el flujo se completa solo con teclado en el orden ① a ⑥
  Y los montos ocultos se anuncian «Se verá al confirmar el conteo»
  Y el campo de transferencias se anuncia de solo lectura con «Lo valida un administrador»
  Y botones, − / + y plegables miden al menos 44 × 44 px
  Y el contraste de texto es al menos 4.5:1
```

### HU-11 Novedades — **Must** (regla del proyecto)

```gherkin
Escenario: Novedades
  Dado que la entrega cambia lo visible
  Entonces las novedades explican, en lenguaje sencillo y con «Dónde:», los pasos numerados, la carga automática, el conteo por denominación, las transferencias precargadas, el pago por transferencia informado en la entrega, la confirmación en la recepción y las tarjetas ocultas de la Torre de control
  Y cada aviso se limita a los tipos de usuario afectados (Interno; Delivery para «Mis entregas») y pasa el validador de notas
```

### HU-12 Cliente que eligió efectivo y paga por transferencia — **Must** (Opción A, decisión del dueño)

Como dueño, quiero que cuando el cliente elige efectivo en el bot pero al llegar el mensajero paga por transferencia, el cambio se registre en la entrega y se confirme antes de exigir el efectivo, para que al mensajero solo se le exija el efectivo restante y no pueda declarar como transferencia un efectivo que cobró.

Opción elegida: **A, se corrige en la entrega**. Las opciones B (en la recepción sin confirmación) y C (en el cierre) quedan descartadas (Won't).

- [Seguro] Efectivo exigido al mensajero = pendiente de las órdenes recibidas − transferencias confirmadas (RN-15).
- [Seguro] Total de ③ = suma de las transferencias confirmadas de las órdenes del cierre (RN-7, RN-9).
- [Probable] El monto que se confirma es el ya registrado (RN-14). En un pago mixto ese monto lo registra el mensajero al informar el pago; quien confirma lo ve y lo confirma o no, sin escribirlo.
- Transferencias que no pasan por el bot (por defecto, el dueño puede cambiarlo): siguen el mismo camino. El mensajero informa el pago en «Mis entregas» y la orden entra en «Pagos por confirmar». El receptor no registra transferencias no confirmadas.

```gherkin
Escenario: Cambio a transferencia en la entrega
  Dado la orden F-200 con pendiente RD$ 2,000.00 y forma elegida en el bot «Efectivo»
  Cuando el mensajero marca en «Mis entregas» «El cliente pagó por transferencia»
  Entonces la orden queda «Transferencia por confirmar» con RD$ 2,000.00 por transferencia y aparece en «Pagos por confirmar»
  Y el Historial conserva la forma elegida en el bot y registra el cambio, quién y cuándo

Escenario: Pago mixto informado en la entrega
  Dado la misma orden
  Cuando el mensajero indica que RD$ 500.00 se pagaron por transferencia
  Entonces se muestran RD$ 500.00 por transferencia y RD$ 1,500.00 en efectivo para esa orden
  Y la suma de ambos es igual al pendiente (diferencia 0.00); un monto mayor al pendiente se rechaza

Escenario: Confirmación sin escribir monto
  Cuando un administrador o un interno con permiso de asignar delivery pulsa «Confirmar»
  Entonces se confirma el monto ya registrado sin pedir ningún importe
  Y el mensajero ve «Pago confirmado»

Escenario: Sin permiso para confirmar
  Dado un usuario sin rol de administrador ni permiso de asignar delivery
  Cuando intenta confirmar, en pantalla o llamando al servidor
  Entonces no ve el botón «Confirmar» y el servidor rechaza la llamada con acceso denegado

Escenario: Recepción con transferencia confirmada
  Dado F-200 confirmada por RD$ 500.00 y otra orden del mismo mensajero en efectivo con pendiente RD$ 1,000.00
  Cuando el receptor pulsa «Recibir todas»
  Entonces la transferencia llega precargada con RD$ 500.00 y no se puede editar
  Y el efectivo exigido es RD$ 2,500.00 (oculto mientras la fecha esté a ciegas)

Escenario: Confirmar en la recepción
  Dado F-200 con RD$ 2,000.00 informados por transferencia y sin confirmar
  Cuando el receptor abre la recepción del mensajero
  Entonces ve F-200 en «Transferencias por confirmar» con su monto y si tiene comprobante
  Cuando alguien con permiso de confirmar la confirma ahí mismo
  Entonces la transferencia precargada sube RD$ 2,000.00 y el efectivo exigido se recalcula antes de contar el efectivo del mensajero
  Y un receptor sin ese permiso no ve el botón «Confirmar» y el servidor lo rechaza

Escenario: Sigue sin confirmar al registrar la recepción (por defecto, el dueño puede cambiarlo)
  Dado F-200 sin confirmar al registrar la recepción del mensajero
  Entonces F-200 no entra en la recepción, no se exige su monto en efectivo y no entra en ningún cierre
  Y queda «Transferencia por confirmar» a cargo del mensajero
  Cuando se confirma más tarde
  Entonces F-200 se recibe en una recepción posterior y entra en el cierre del día de esa recepción
  Cuando quien confirma la marca «No recibida» con motivo de al menos 10 caracteres
  Entonces su monto pasa a efectivo exigido al mensajero en su siguiente recepción y la marca queda registrada con quién y cuándo

Escenario: El receptor no reclasifica
  Dado un usuario con «Cierre de caja»
  Cuando intenta registrar como transferencia un monto no confirmado, en pantalla o llamando al servidor
  Entonces se rechaza y no se registra nada

Escenario: Confirmada pero no aparece en el banco, con el cierre guardado
  Dado la transferencia de F-200 confirmada e incluida en el cierre VÁLIDO del 13/12/2026
  Cuando un administrador anula la confirmación con motivo de al menos 10 caracteres
  Entonces la anulación queda registrada con quién, cuándo y motivo
  Y el cierre del 13/12/2026 solo se ajusta rehaciéndolo con autorización (#122)
  Y en el cierre rehecho el monto deja de sumar en ③ y pasa a efectivo exigido al mensajero de F-200
```

### HU-13 Torre de control sin revelar lo recolectado de hoy — **Must**

Como dueño, quiero que la Torre de control no muestre lo recolectado de hoy mientras el día está a ciegas, para que nadie deduzca el efectivo esperado desde otra pantalla.

```gherkin
Escenario: Día a ciegas
  Dado la fecha de hoy sin conteo confirmado ni cierre válido
  Cuando cualquier usuario abre la Torre de control, en pantalla o llamando al servidor
  Entonces «Dinero recibido hoy» y «Ganancia SLS hoy» muestran «Se verá al confirmar el conteo» sin montos
  Y no se muestran las transferencias de hoy
  Y la respuesta del servidor no contiene esos montos

Escenario: Día revelado
  Dado la fecha de hoy con conteo confirmado o cierre válido
  Entonces «Dinero recibido hoy» y «Ganancia SLS hoy» muestran sus montos como hasta ahora

Escenario: Ayer sin conteo
  Dado ayer sin conteo confirmado
  Entonces lo recibido ayer sigue oculto como hoy
```

## 5. Prioridad MoSCoW (resumen)

| Historia | Prioridad |
|---|---|
| HU-1 Carga automática y sin ceros | Must |
| HU-2 Secciones numeradas y resumen fijo | Must |
| HU-3 Contador por denominación obligatorio | Must |
| HU-4 Guardar el desglose | Must |
| HU-5 Transferencias precargadas en solo lectura | Must |
| HU-6 Efectivo a ciegas | Must |
| HU-7 Resultado, retiros y guardado | Must |
| HU-8 Ver / Rehacer / Anular | Must |
| HU-9 Comprobante opcional | Could |
| HU-10 Accesibilidad | Should |
| HU-11 Novedades | Must |
| HU-12 Cambio a transferencia en la entrega (Opción A) | Must |
| HU-13 Torre de control sin revelar lo recolectado de hoy | Must |
| «Escribir total» del efectivo | Won't (decisión del dueño) |
| Monto escrito al confirmar | Won't (decisión del dueño) |
| Cambiar quién confirma transferencias | Won't (decisión del dueño) |
| Transferencias de hoy en la Torre de control | Won't (decisión del dueño) |
| Corregir el método de pago en la recepción sin confirmación o en el cierre (opciones B y C) | Won't (decisión del dueño) |
| Marca «Validada por administrador» por fila en el cierre | Won't (todo lo que suma ya está confirmado, RN-8) |
| Asistente por pasos (Alt. A) y comparativo (Alt. C) | Won't (el dueño eligió la Alt. B) |

## 6. Fuera de alcance

- Conciliación automática con el banco.
- Cambios de reglas del conteo ciego, retiros (#130), Ver/Rehacer/Anular (#122), plazos, permisos o bloqueo por intentos.
- Anular transferencias antes de guardar el cierre (RN-8).
- Cambios en la liquidación a empresas.
- Fondo de caja inicial.
- Rehacer el desglose de cierres anteriores a esta versión.
- Mensajes nuevos del bot al cliente.
- Comprobante subido por el mensajero o el personal (solo lo envía el cliente por el bot).
- Meta numérica de tiempo de cierre en esta iteración (por defecto, el dueño puede cambiarlo): se mide como línea base (sección 7).
- Envíos nacionales (no traen dinero a SLS).

## 7. Métricas de éxito

- 0 respuestas de la pantalla de cierre, a cajeros o administradores, con efectivo esperado, total cobrado o total esperado antes de confirmar el conteo (prueba automática sobre el 100 % de las llamadas de carga a ciegas).
- 0 respuestas de la Torre de control con «Dinero recibido hoy», «Ganancia SLS hoy» o transferencias de hoy mientras el día está a ciegas.
- 0 apariciones de «RD$ 0.00» como marcador en los estados de carga, error o sin fecha.
- 100 % de los conteos confirmados, correcciones y cierres guardados desde esta versión con desglose, y Σ desglose = efectivo contado (diferencia 0.00).
- 0 conteos registrados con un efectivo distinto de la suma de su desglose.
- 100 % de los cierres guardados con total de transferencias = suma de su lista = suma de transferencias confirmadas de sus órdenes (diferencia 0.00).
- 0 ediciones del total de transferencias por el cajero o el receptor.
- 100 % de las transferencias sumadas en ③ y en recepciones con una confirmación registrada (quién y cuándo); 0 confirmaciones hechas por usuarios sin permiso.
- 100 % de las recepciones con efectivo exigido = pendiente − transferencias confirmadas de sus órdenes (diferencia 0.00).
- 0 órdenes con transferencia sin confirmar incluidas en una recepción o en un cierre.
- 100 % de las anulaciones de confirmación y marcas «No recibida» con motivo, autor y fecha; 0 cierres guardados que incluyan una transferencia con la confirmación anulada sin haberse rehecho.
- Línea base: tiempo desde abrir la pantalla hasta guardar el cierre, medido en los primeros 30 cierres tras la puesta en marcha.
- 100 % de las pruebas de regresión del conteo ciego (#136), retiros (#130), trazabilidad (#124), cierre con autorización (#122) y pagos por confirmar (#162) en verde.

## 8. Preguntas abiertas

Ninguna bloqueante. Valores por defecto vigentes (el dueño puede cambiarlos):
- RN-5: cantidades de 0 a 99,999 por denominación.
- RN-16: la orden con transferencia sin confirmar al registrar la recepción no entra en ella; se recibe al confirmarse o, si se marca «No recibida», se exige en efectivo en la siguiente recepción.
- HU-7: ⑤ solo revisa los retiros; se registran en «Retiro de efectivo».
- HU-12: transferencias fuera del bot por el mismo camino (el mensajero informa y se confirma en «Pagos por confirmar» o en la recepción).
- Sección 6: sin meta de tiempo en esta iteración; se mide la línea base.
- El receptor ve en la recepción las transferencias del mensajero (confirmadas y pendientes) antes de que se cuente el efectivo (las transferencias no van a ciegas).

## 9. Decisiones del dueño (13/12/2026)

- Alternativa B del UX. Al abrir carga la fecha de hoy; «Generar» pasa a «Actualizar»; sin datos «—», nunca «RD$ 0.00».
- Transferencias no van a ciegas: precargadas, solo lectura, «Lo valida un administrador», lista desplegable; todo lo que suma está confirmado; no se anulan antes de guardar.
- Pagos mixtos: solo la parte por transferencia.
- Efectivo a ciegas; desglose por denominación obligatorio, sin total a mano, guardado en ticket y auditoría (incluidas las correcciones).
- Se mantienen el conteo ciego, los retiros (#130) y Ver/Rehacer/Anular (#122).
- HU-12: Opción A. Se corrige en la entrega; al recibir se exige solo el efectivo restante.
- La confirmación no registra monto: usa el ya registrado en la orden o cobro.
- Transferencia confirmada que no aparece en el banco con el cierre guardado: un administrador anula la confirmación y se rehace el cierre de esa fecha con autorización (#122).
- **Aprobación (rev. 3):**
  - Quién confirma transferencias: se deja como hoy (administradores e internos con permiso de asignar delivery).
  - Una transferencia puede confirmarse cuando el mensajero llega a SLS: en la recepción se ven las pendientes y se confirman ahí, recalculando el efectivo exigido antes de contar.
  - Comprobante: lo envía el cliente por el bot de WhatsApp, lo ve el personal interno y sigue siendo opcional.
  - Torre de control: no muestra transferencias de hoy; mientras el día está a ciegas oculta «Dinero recibido hoy» y «Ganancia SLS hoy».

Spec aprobada por el dueño el 13/12/2026; lista para el ADR.

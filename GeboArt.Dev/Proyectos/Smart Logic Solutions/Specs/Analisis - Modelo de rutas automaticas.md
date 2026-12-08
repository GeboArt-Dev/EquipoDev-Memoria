---
tags: [Smart Logic Solutions, analisis]
tipo: analisis
fecha: 2026-12-08
estado: aceptado-modelo-base
aprobacion: "ACEPTADO (modelo base) por el dueño el 08/12/2026: «Sí, acepto el modelo»"
autor: product-owner
---

# Análisis - Modelo de rutas automáticas ("primera ruta disponible")

> **Estado: ACEPTADO (modelo base), 08/12/2026.** El dueño respondió textualmente: "Sí, acepto el modelo". Quedan aceptados:
> - el cliente no elige ruta;
> - máximo 3 plantillas por orden;
> - el paso de ruta no envía mensajes;
> - el retorno a las 48 h se cuenta desde el primer contacto aceptado por Meta.
>
> El modelo está incorporado en la [[GeboArt.Dev/Proyectos/Smart Logic Solutions/Specs/Spec - WhatsApp-Envio-Automatico|Spec v4]] (pendiente de aprobación). Las decisiones que siguen abiertas están en la sección 10 de esa spec, que sustituye a la §14 de este análisis.

Proyecto: [[Proyectos/Smart Logic Solutions/Inicio]] · Base: [[GeboArt.Dev/Proyectos/Smart Logic Solutions/Specs/Spec - WhatsApp-Envio-Automatico|Spec - Bot WhatsApp de coordinación de entrega]] · [[GeboArt.Dev/Proyectos/Smart Logic Solutions/UX/UX - Bot WhatsApp y trazabilidad por factura|UX rev. 4]] · [[GeboArt.Dev/Proyectos/Smart Logic Solutions/ADR/ADR 005 - Bot WhatsApp coordinacion de entrega|ADR 005 rev. 7]] (no se edita)

**Diagnóstico:** el objetivo de la propuesta del dueño (08/12/2026) es correcto: "ninguna orden espera una acción manual". Pero aplicada al pie de la letra ("contactar antes de cada ruta, repetir el ciclo") produce hasta 4 plantillas por día y de 8 a 9 por orden en 48 h. Eso choca con:
- las reglas de Meta (plantillas de pago fuera de la ventana de 24 h y calidad del número);
- la experiencia del cliente;
- el modelo aprobado en la rev. 7 (1 primer contacto por factura, botón "Reprogramar" y rutas elegidas por el cliente).

La recomendación es **separar el contacto de la asignación de ruta**:
- la orden pasa sola a la siguiente ruta **sin enviar mensajes**;
- el contacto de pago se limita a **3 plantillas en 48 h**;
- la ruta se fija **cuando el cliente completa la coordinación** (confirmación + pin): es la primera cuyo corte no ha pasado.

Taxonomía: `[Seguro]` verificado en requisitos, código o documentación oficial · `[Probable]` deducción con alta confianza · `[Especulando]` hipótesis no contrastada.

> Memoria: las herramientas del grafo (`graph_query_related`) no estaban disponibles en esta sesión. La memoria se consultó leyendo el vault directamente (Spec v3.1, UX rev. 4 y ADR 005 rev. 7, §20-§24).

---

## 0. Hechos de partida

| # | Hecho | Certeza |
|---|---|---|
| H1 | Estados de factura: FACTURADA → DESPACHADA → PENDIENTE (las de API nacen en PENDIENTE) → ASIGNADA → E. CLIENTE → RECIBIDA. ANULADA existe, pero ningún SP la pone | [Seguro] |
| H2 | **No existe el estado DEVUELTA.** La devolución actual es una solicitud aparte del mensajero: POR REVISAR → ACEPTADA (devuelve la factura a **PENDIENTE**, es decir, al almacén y no al comercio) / RECHAZADA / CANCELADA | [Seguro] |
| H3 | El sistema no gestiona rutas: cada mensajero conoce su salida fuera del sistema. El dueño ya aceptó el riesgo de que operaciones no cumpla la ruta prometida (ADR 005 §22.10) | [Seguro] |
| H4 | Fuera de la ventana de 24 h desde el último mensaje del cliente solo se pueden enviar plantillas aprobadas, que se cobran por mensaje. Dentro de la ventana, el texto y los interactivos son libres | [Seguro] |
| H5 | Desde julio de 2025 Meta no cobra las plantillas de **Utilidad** enviadas dentro de una ventana de 24 h abierta. Fuentes de terceros anuncian cambios desde octubre de 2026 | [Probable] (verificar en la tarifa oficial vigente) |
| H6 | República Dominicana se factura en la región "Rest of Latin America". Referencia de terceros: Marketing ≈ US$0,074 y Utilidad ≈ US$0,011 por mensaje, es decir, **Marketing ≈ 6,5 veces Utilidad** | [Probable] (cifras sin confirmar en la tarifa oficial) |
| H7 | Muchas plantillas sin respuesta, bloqueos o reportes bajan la calidad del número y pueden traer restricciones. El cliente puede escribir STOP/BAJA | [Seguro] |
| H8 | Plantillas existentes: `delivery_coordination_route1..4` (Utilidad, es_DO), con botón índice 0 "Confirmar y enviar ubicación" e índice 1 "Reprogramar". Sus cuerpos prometen **rangos**: R1 11:30-2:00 PM, R2 2:00-5:00 PM, R3 4:00-7:00 PM y R4 6:00-9:00 PM | [Seguro] |
| H9 | Las nuevas rutas se definen por **hora de salida**: 11:30 AM, 1:30 PM, 3:30 PM y 6:00 PM. **R2 y R3 ya no cuadran** con sus plantillas (2:00 y 4:00 frente a 1:30 y 3:30) ni con `RUTAS_INICIO` del ADR (14:00 y 16:00) | [Seguro] |
| H10 | El primer contacto aprobado sale al pasar a DESPACHADA o PENDIENTE (lo primero), una sola vez. Ventana de envío desde las 08:00. Domingo no hábil; sábado sin confirmar | [Seguro] |
| H11 | El cliente debe enviar un **pin** por WhatsApp; la dirección escrita no basta. La ubicación en tiempo real (live location) probablemente no llega por la Cloud API | [Seguro] / [Probable] |
| H12 | "Pedir ayuda" solo existe en los mensajes interactivos, dentro de la ventana de 24 h | [Seguro] |
| H13 | La rev. 7 hace caducar a las 48 h el **mensaje** que espera en cola (§20.5). La nueva regla de 48 h hace volver la **orden** al comercio. Son dos relojes distintos e incompatibles (ver §13) | [Seguro] |

---

## 1. Ventajas y desventajas de la propuesta

| Ventajas | Desventajas (si se aplica al pie de la letra) |
|---|---|
| Promesa simple y diferenciadora: "primera ruta disponible" | Contactar antes de **cada** ruta = 4 plantillas al día por orden sin respuesta, hasta **8-9 en 48 h** |
| El cliente no elige: menos fricción y menos opciones que gestionar | Cada plantilla sin respuesta cuesta dinero (H5-H6) y suma riesgo de bloqueos o reportes (H7) |
| Ninguna orden espera a un despachador: la cola se vacía sola | Sin capacidad por ruta, R1 concentra las órdenes de la noche y del fin de semana; la promesa puede romperse en operaciones (H3) |
| El cierre a las 48 h libera almacén y da un final claro a cada orden | El retorno al comercio no existe en el sistema (H2): hace falta un concepto nuevo, con costo y transporte |
| Reduce las llamadas del despacho | El cliente que trabaja de 8 a 5 no tiene salida si no puede elegir: más "No estaré disponible" y más retornos |
| Menos estados manuales y menos excepciones | Contar 48 h desde la entrada castiga a las órdenes que entran de noche, en sábado o antes de un feriado |

[Probable] Casi todas las desventajas desaparecen si se separan el **intento de contacto** (de pago y limitado) y el **paso a la siguiente ruta** (silencioso y gratis).

---

## 2. Riesgos operativos

| # | Riesgo | Prob. | Impacto | Mitigación propuesta |
|---|---|---|---|---|
| RO1 | **Picos en R1**: lo confirmado de noche, en domingo o en feriado sale todo a las 11:30 | Alta | Alto | Corte por ruta y vista de "órdenes listas por ruta" para el despacho. Medir el % por ruta. Capacidad por ruta como trabajo futuro (fuera de alcance) |
| RO2 | **El paquete aún no está en el almacén.** Se contacta en DESPACHADA (el mensajero viene del comercio), el cliente confirma en 5 min y el paquete llega después del corte | Alta | Alto | Una orden solo entra en una ruta si está **PENDIENTE (en almacén) antes del corte**. Si confirma en DESPACHADA, el bot dice "sale en la primera ruta disponible cuando llegue a nuestro almacén" |
| RO3 | Operaciones no respeta la ruta prometida (H3, riesgo aceptado) | Media | Alto | Ruta visible para el despacho. Métrica "% de órdenes listas que salieron en su ruta" |
| RO4 | **Caída de Meta o del bot**: con el reloj de 48 h corriendo, se devuelven órdenes en masa sin que nadie haya podido contactar | Baja | Muy alto | El reloj **solo corre si hubo un contacto aceptado por Meta**. Con el bot caído o sin envíos posibles, se congela |
| RO5 | **Costo y logística del retorno**: quién paga, quién lo lleva y cuándo | Alta | Alto | Decisión del dueño (Spec v4, §10, decisión 6). Retornos agrupados por comercio |
| RO6 | El retorno automático choca con el flujo actual de devolución (ACEPTADA → PENDIENTE) | Seguro | Medio | Concepto nuevo de "retorno al comercio", distinto de la devolución del mensajero (§5.3) |
| RO7 | Órdenes "sin WhatsApp" (131026) o con datos incompletos: el bot no puede contactar y a las 48 h se devolverían sin un solo intento | Alta | Alto | Aviso inmediato al comercio y plazo propio para corregir |
| RO8 | El corte de ruta lo marca el reloj, no la salida real. Si el mensajero sale tarde, quedan fuera órdenes que llegaron a tiempo; si sale antes, una orden "lista" se queda | Media | Medio | Corte configurable (30 min por defecto). La salida real como evento queda como trabajo futuro |
| RO9 | La entrega falla en la puerta aunque el cliente confirmó: viaje perdido | Media | Medio | 1 reintento automático y, al 2.º fallo, retorno (§3) |
| RO10 | Feriados no configurados: se promete R1 un día sin rutas | Media | Alto | Calendario de días no hábiles, además de los días de la semana |

---

## 3. Confirmar disponibilidad frente a entrega fallida en la puerta

| | Confirmar disponibilidad | Entrega fallida en la puerta |
|---|---|---|
| Cuándo | Antes del corte de la ruta, por WhatsApp | Con la orden en ruta (ASIGNADA), cuando llega el mensajero |
| Quién lo registra | El cliente (botón + pin) | El mensajero (solicitud de devolución con motivo "cliente ausente") |
| Estado de la factura | Sigue en PENDIENTE (o DESPACHADA) | ASIGNADA → (solicitud) → ACEPTADA → PENDIENTE (H2) |
| Estado de la orden en el bot | `LISTA_PARA_RUTA` | `ENTREGA_FALLIDA` → `EN_CONVERSACION` |
| Costo | 0 viajes | 1 viaje perdido |
| Qué hace el bot | Asigna la primera ruta cuyo corte no ha pasado | Escribe al cliente (mensaje libre si la ventana sigue abierta; si no, 1 plantilla) y vuelve a coordinar |
| Límite | 3 plantillas en 48 h | **1 reintento** de entrega; al 2.º fallo, retorno al comercio |
| Reloj | 48 h desde el primer contacto | Vencimiento = el vigente o el fallo + 24 h, lo que llegue después |

[Seguro] Hoy la vuelta a PENDIENTE no repite el primer contacto (D13 de la spec). Con el modelo nuevo, D13 cambia **solo** para el motivo "cliente ausente".

---

## 4. Riesgos de UX

| # | Riesgo | Mitigación |
|---|---|---|
| UX1 | **Sensación de acoso** (mensajes cada 2 horas) | Máximo 1 plantilla al día y 3 por orden. Los avisos libres solo van a quien ya respondió (§7) |
| UX2 | **Promesa que caduca**: la plantilla dice "ruta de las 11:30" y el cliente la lee a las 12:15 | La plantilla dice el **corte** ("confirma antes de las 11:00 AM") y "si confirmas más tarde, sale en la siguiente ruta". El bot confirma la ruta real en ese momento |
| UX3 | **Rango de entrega engañoso**: las plantillas prometen "entre 2:00 y 5:00 PM" con salida a la 1:30 | Comunicar la **hora de salida**. Si se da un rango, que sea "a partir de" |
| UX4 | El pin de "ubicación actual" sale del trabajo cuando el cliente quiere recibir en casa | Pedir "la ubicación **donde vas a recibir**" y aceptar el pin actual o uno elegido en el mapa de WhatsApp |
| UX5 | El cliente no puede decir "mañana en la tarde" | "No estaré disponible" saca la orden del resto del día y el bot retoma a la mañana siguiente. Medir cuántos lo repiten (§8) |
| UX6 | Retorno sin aviso: "¿por qué devolvieron mi pedido?" | Aviso explícito en la 3.ª plantilla, con fecha y hora límite. Aviso al comercio a las 24 h |
| UX7 | El botón "Reprogramar" de las plantillas vigentes promete una elección que ya no existe | Sustituirlo por "No estaré disponible" (§10) |
| UX8 | Marca y tratamiento distintos: "Smart Logistic Solution" con "usted" en las plantillas y "Smart Logic Solutions" con tuteo en el bot (UX P-R3-5, abierta) | Unificar en las plantillas nuevas |
| UX9 | Varias órdenes del mismo cliente: 3 plantillas iguales el mismo día | Agrupar por celular (§6) |
| UX10 | El cliente responde con texto ("sí, a la 1") y no pulsa el botón | El menú interactivo libre lleva "Confirmar entrega" y el texto se guarda en la traza |

---

## 5. Flujo ideal de estados

### 5.1 Horario de rutas (configurable)

| Ruta | Salida | **Corte** (salida − 30 min) | Último momento para ofrecerla en una plantilla (corte − 30 min) | Aviso libre a clientes que ya respondieron (corte − 45 min) |
|---|---|---|---|---|
| R1 | 11:30 AM | 11:00 AM | 10:30 AM | 10:15 AM |
| R2 | 1:30 PM | 1:00 PM | 12:30 PM | 12:15 PM |
| R3 | 3:30 PM | 3:00 PM | 2:30 PM | 2:15 PM |
| R4 | 6:00 PM | 5:30 PM | 5:00 PM | 4:45 PM |

- **Ruta ofrecida en una plantilla** = la primera cuyo corte esté a ≥ 30 min del envío. Después de las 5:00 PM se ofrece R1 del siguiente día hábil.
- **Ruta asignada** = la primera cuyo corte no haya pasado **cuando la orden queda lista** (confirmación + pin + paquete en almacén). La promesa queda anclada a la confirmación, así que siempre se cumple.
- `[Probable]` Se conserva el espíritu del margen de 60 min de la rev. 7: la plantilla sale al menos 60 min antes de la salida. Operaciones debe validar el corte de 30 min y el tiempo mínimo de respuesta de 30 min.

### 5.2 Máquina de estados de la ORDEN en el bot (distinta del estado de la factura)

| Estado | Significado | Estado de factura típico |
|---|---|---|
| `NUEVA` | Entró (DESPACHADA o PENDIENTE, lo primero) | DESPACHADA / PENDIENTE |
| `DATOS_INCOMPLETOS` | Falta nombre, dirección o celular válido | ídem |
| `PROGRAMADA` | Espera la próxima hora de envío (08:00, víspera o intento siguiente) | ídem |
| `CONTACTANDO` | Plantilla enviada, sin respuesta | ídem |
| `EN_CONVERSACION` | El cliente respondió y falta la confirmación o el pin | ídem |
| `NO_DISPONIBLE_HOY` | El cliente pulsó "No estaré disponible": fuera de las rutas de hoy | ídem |
| `LISTA_PARA_RUTA` | Confirmación + pin + en almacén; tiene ruta y fecha asignadas | PENDIENTE |
| `EN_RUTA` | Asignada a un mensajero | ASIGNADA |
| `ENTREGADA` | Final | E. CLIENTE / RECIBIDA |
| `ENTREGA_FALLIDA` | Cliente ausente en la puerta | ASIGNADA → (solicitud) → PENDIENTE |
| `PAUSA_AYUDA` | Pidió ayuda: el bot no responde, pero anota | cualquiera activa |
| `SIN_WHATSAPP` | Meta 131026 | ídem |
| `POR_RETORNAR` | Venció el plazo sin coordinar: retorno decidido | **nuevo** |
| `RETORNADA` | Entregada físicamente al comercio | **nuevo** |
| `CANCELADA` | Anulada o eliminada | ANULADA |

**Eventos y transiciones**

| De | Evento | A | Efecto |
|---|---|---|---|
| — | La factura pasa a DESPACHADA/PENDIENTE (la primera vez) | `NUEVA` | — |
| `NUEVA` | Faltan datos | `DATOS_INCOMPLETOS` | Aviso al comercio y al despacho. Sin mensaje al cliente |
| `DATOS_INCOMPLETOS` | Datos completados | `NUEVA` | — |
| `DATOS_INCOMPLETOS` | Vence el plazo de corrección | `POR_RETORNAR` | Aviso al comercio |
| `NUEVA` | Fuera de horario, o la siguiente ruta es mañana y aún no es hora de la víspera | `PROGRAMADA` | Se fija la hora de envío |
| `NUEVA` / `PROGRAMADA` | Llega la hora de envío y la orden es elegible | `CONTACTANDO` | Plantilla T1. **Arranca el reloj de 48 h** |
| `CONTACTANDO` | 131026 | `SIN_WHATSAPP` | Aviso al comercio |
| `CONTACTANDO` | Respuesta del cliente (cualquiera) | `EN_CONVERSACION` | Se abre la ventana de 24 h; el bot pide lo que falta |
| `CONTACTANDO` | Llega el corte de la ruta ofrecida | `CONTACTANDO` | **Paso silencioso** a la siguiente ruta (sin mensaje) |
| `CONTACTANDO` | Hora de T2 o T3 | `CONTACTANDO` | Plantilla siguiente (máx. 3) |
| `EN_CONVERSACION` | Confirmación + pin válidos y paquete en almacén | `LISTA_PARA_RUTA` | Se asigna la primera ruta con corte abierto y el bot la comunica (texto libre) |
| `EN_CONVERSACION` | Confirmación + pin con el paquete aún en DESPACHADA | `EN_CONVERSACION` (coordinada) | "Sale en la primera ruta disponible cuando llegue al almacén". Al pasar a PENDIENTE → `LISTA_PARA_RUTA` y aviso libre si la ventana sigue abierta |
| `EN_CONVERSACION` | "No estaré disponible" | `NO_DISPONIBLE_HOY` | Sin más mensajes hoy |
| `NO_DISPONIBLE_HOY` | 08:00 del siguiente día hábil | `CONTACTANDO` o `EN_CONVERSACION` | Mensaje libre si la ventana sigue abierta; si no, plantilla (cuenta en el máximo) |
| `NO_DISPONIBLE_HOY` | El cliente escribe "Ya puedo recibir" o confirma | `EN_CONVERSACION` / `LISTA_PARA_RUTA` | Primera ruta con corte abierto |
| `LISTA_PARA_RUTA` | Pasa el corte sin que la orden se asigne | `LISTA_PARA_RUTA` (ruta siguiente) | Aviso libre al cliente si la ventana está abierta; alerta al despacho (promesa incumplida) |
| `LISTA_PARA_RUTA` | La factura pasa a ASIGNADA | `EN_RUTA` | — |
| `EN_RUTA` | E. CLIENTE / RECIBIDA | `ENTREGADA` | Encuesta (sin cambios) |
| `EN_RUTA` | Devolución "cliente ausente" aceptada | `ENTREGA_FALLIDA` → `EN_CONVERSACION` | Recoordinación (1 vez). Plazo = el vigente o el fallo + 24 h, lo que llegue después |
| `ENTREGA_FALLIDA` | 2.º fallo | `POR_RETORNAR` | — |
| cualquiera activa | "Pedir ayuda" | `PAUSA_AYUDA` | Retorno congelado mientras la atención esté abierta (máx. +24 h) |
| `PAUSA_AYUDA` | Atención resuelta | estado anterior | — |
| `CONTACTANDO` / `EN_CONVERSACION` / `NO_DISPONIBLE_HOY` / `SIN_WHATSAPP` | **Vence el plazo** sin `LISTA_PARA_RUTA` | `POR_RETORNAR` | Aviso al comercio; mensaje libre al cliente solo si la ventana está abierta |
| `POR_RETORNAR` | El cliente confirma con pin y el paquete sigue en el almacén | `LISTA_PARA_RUTA` | "Rescate"; aviso al comercio |
| `POR_RETORNAR` | Entrega física al comercio | `RETORNADA` | Final |
| cualquiera | Anulación o eliminación | `CANCELADA` | Sin mensajes |
| cualquiera | BAJA/STOP | (sin cambio de estado) | Sin más plantillas; el reloj sigue; aviso al comercio |

### 5.3 Encaje con los estados de la factura

```text
FACTURADA → DESPACHADA → PENDIENTE ──(orden LISTA_PARA_RUTA, ruta Rn)──→ ASIGNADA → E. CLIENTE → RECIBIDA
                              │                                            │
                              │                                            └─ cliente ausente: solicitud → ACEPTADA → PENDIENTE (recoordinación, 1 vez)
                              └─(vence el plazo)──→ POR RETORNAR (nuevo) ──→ RETORNADA (nuevo, final)
```

- [Probable] **Recomendado: dos estados nuevos en la factura** (`POR RETORNAR` y `RETORNADA`), no una solicitud automática de devolución. La solicitud actual significa "el mensajero trae el paquete al almacén", y su ACEPTADA lo devuelve a PENDIENTE. Reutilizarla para "llevarlo al comercio" mezcla dos procesos y rompe los reportes de devoluciones.
- `LISTA_PARA_RUTA` **no** es un estado de factura: vive en el bot y se muestra al despacho. No se toca el catálogo para eso.
- [Seguro] Hoy las respuestas del cliente no cambian el estado de la factura (migración 015). `POR RETORNAR` lo pondría un **plazo** (el sistema), no una respuesta, así que el principio se mantiene.

---

## 6. Casos borde

| # | Caso | Comportamiento recomendado |
|---|---|---|
| C1 | **Confirma pero no envía el pin** | Sigue en `EN_CONVERSACION`, sin ruta. Aviso libre a corte − 45 min ("solo falta tu ubicación para salir en la ruta de la 1:30 PM"), máx. 2 al día. Sin pin no hay ruta (exigencia del dueño). Al vencer el plazo, retorno |
| C2 | **Envía el pin y no pulsa Confirmar** | El bot pide la confirmación (M3c). [Especulando] El pin podría tomarse como confirmación implícita (decisión abierta) |
| C3 | **Responde fuera de horario** (22:00) con confirmación + pin | El bot responde al instante, porque las respuestas no esperan al horario: "Listo, sale mañana en la ruta de las 11:30 AM". "Te contactaremos a partir de las 08:00 AM" solo aplica a "Pedir ayuda" |
| C4 | **Responde tarde, con la ruta ofrecida ya cerrada** | Se asigna la primera ruta con corte abierto y el bot lo dice: "La ruta de las 11:30 AM ya cerró; tu paquete sale hoy a la 1:30 PM" |
| C5 | Responde después del corte de R4 (5:30 PM) | R1 del siguiente día hábil, comunicada con la fecha ("el lunes 14/12 a las 11:30 AM") |
| C6 | **Entra de noche** (20:00-08:00) | `PROGRAMADA` hasta las 08:00 del siguiente día hábil. T1 ofrece R1 (corte 11:00). El reloj arranca con T1 |
| C7 | Entra entre las 5:00 PM y las 8:00 PM | T1 de víspera, de inmediato, para R1 del siguiente día hábil (con fecha; el texto nunca dice "mañana" de forma fija) |
| C8 | **Fin de semana / domingo** | Domingo: nada. Sábado: según la decisión sobre días hábiles. La víspera del sábado ofrece el lunes con fecha explícita. El reloj se pausa en los días no hábiles |
| C9 | **Feriado** | Igual que el domingo: sin rutas, sin plantillas y sin reloj. Requiere un calendario |
| C10 | **Varias órdenes del mismo cliente el mismo día** | Se agrupan por celular: 1 plantilla ("tus paquetes de Tienda X y Tienda Y", o "de 2 comercios" si no cabe). 1 confirmación y 1 pin valen para todas las que estén en almacén. Si entra otra con la ventana abierta: mensaje libre "Llegó otro paquete de Tienda Y. ¿Lo enviamos junto a la misma ubicación?" |
| C11 | Mismo cliente, órdenes con plazos distintos | Cada orden conserva su plazo. El tope de plantillas se cuenta **por celular** (máx. 1 al día) |
| C12 | **Número sin WhatsApp** (131026) | `SIN_WHATSAPP`. Aviso inmediato al comercio para que corrija el celular. Si lo corrige, se vuelve a contactar; si no, retorno a las 24 h |
| C13 | **Pide hablar con una persona** | `PAUSA_AYUDA`, M9 o M9b según el horario. El retorno se congela mientras la atención esté abierta (máx. +24 h) |
| C14 | **BAJA/STOP** | Sin más plantillas. El bot responde solo si el cliente escribe. Aviso al comercio. El plazo sigue: si no se coordina, retorno |
| C15 | Confirma con el paquete aún en DESPACHADA | Ver RO2: la ruta se asigna al llegar a PENDIENTE |
| C16 | Orden lista que el despacho no carga en su ruta | Pasa a la ruta siguiente, alerta al despacho y aviso libre al cliente si la ventana está abierta. Cuenta como promesa incumplida |
| C17 | Confirma después del vencimiento, con el paquete aún en almacén | "Rescate": vuelve a `LISTA_PARA_RUTA` y se avisa al comercio |
| C18 | Confirma después de que el paquete salió hacia el comercio | El bot responde: "Tu paquete ya fue devuelto a {empresa}; comunícate con ellos" |
| C19 | Pin fuera de rango o lejos de la dirección escrita | Fuera de rango: se pide de nuevo (M4). Lejos de la dirección: [Especulando] alerta al despacho (Could) |
| C20 | El cliente envía su ubicación en tiempo real | [Probable] No llega por la Cloud API (tipo no soportado). El bot pide "envía tu ubicación (no en tiempo real)". Pendiente de verificar |
| C21 | Plantilla en pausa o recategorizada por Meta | No se envía y el reloj **no** corre (RO4). Alerta al administrador |
| C22 | 131049 / límite de Marketing | No aplica: todas las plantillas de coordinación son de Utilidad. Si Meta las recategoriza, se aplica C21 |
| C23 | La factura se anula durante el ciclo | `CANCELADA`. Se cancelan los envíos programados |

---

## 7. Intentos de contacto y reglas antispam

### 7.1 Máximo recomendado (aceptado: 3 plantillas)

| Concepto | Máximo | Justificación |
|---|---|---|
| **Plantillas de pago por orden** (T1, T2 y T3) | **3 en todo el plazo** | 1 por día hábil cubre las 2 mañanas siguientes; la 3.ª es el aviso de retorno, necesario por UX6 |
| Plantillas por celular y día (todas sus órdenes) | **1** | Agrupación (C10). Protege la calidad del número |
| Separación mínima entre plantillas | **12 h** | Evita 2 plantillas el mismo día (p. ej., víspera a las 6:30 PM y recordatorio a las 08:00) |
| Avisos libres a clientes que ya respondieron (ventana abierta) | **2 al día**, 1 por ruta, solo si falta la confirmación o el pin | Son gratis, pero insistir de más también molesta |
| Mensajes proactivos por orden en 48 h (de pago + libres) | **≤ 7** | Tope duro |

**Calendario de plantillas**
- **T1:** al entrar la orden, dentro del horario (08:00-20:00). Si hoy no queda ruta, víspera desde las 5:00 PM; si no, a las 08:00 del siguiente día hábil.
- **T2:** a las 08:00 del siguiente día hábil, si no hubo **ninguna** respuesta y pasaron al menos 12 h desde T1.
- **T3 (último aviso):** a las 08:00 del día hábil en que vence el plazo, con la fecha y la hora del retorno.
- Si el cliente respondió y la ventana sigue abierta, T2 y T3 se sustituyen por mensajes libres (gratis).

**Costo relativo** [Probable]:
- Peor caso: 3 plantillas de Utilidad por orden ≈ 3 × US$0,011 ≈ US$0,034, frente a ≈ US$0,011 hoy.
- Una sola plantilla de Marketing (la encuesta) cuesta ≈ 2 veces el ciclo completo de coordinación.
- Las respuestas del bot dentro de la ventana son gratis (H5; verificar el cambio anunciado para octubre de 2026).

### 7.2 Reglas antispam de WhatsApp (obligatorias)

1. **Nunca más de 3 plantillas por orden ni más de 1 por celular y día.**
2. **Nunca plantillas fuera de 08:00-20:00** ni en días no hábiles (domingo, feriado y el sábado según se decida).
3. **El paso a la siguiente ruta es silencioso**: no genera mensaje si el cliente no ha respondido.
4. **Parada inmediata y definitiva** de las plantillas ante BAJA/STOP (o `user_preferences` de Meta), 131026, factura anulada o cerrada, y orden lista o entregada.
5. **Parada por falta de entrega**: si T1 y T2 quedan sin estado "delivered", no se envía T3 (el teléfono probablemente no está activo). Aviso al comercio.
6. **Pausa por calidad del número** [Probable]: con calidad "media" (amarilla) se suspenden los T2 (T1 y T3 siguen); con calidad "baja" (roja), solo T1. Alerta al administrador.
7. **Umbrales propios semanales**: tasa de BAJA > 2 % de los contactados, o respuestas a T1 < 30 %. Revisar los textos y el horario antes de seguir.
8. **Toda plantilla es de Utilidad y transaccional**: sin ofertas ni enlaces promocionales, con el nombre del comercio y una acción concreta.
9. **Los mensajes libres llevan la línea de baja** (como en la UX aprobada).
10. **Agrupación por celular** antes de enviar (C10).

---

## 8. Mejoras que respetan la filosofía (el cliente no elige ruta)

| # | Mejora | Prioridad sugerida |
|---|---|---|
| M1 | **Promesa anclada a la confirmación**: la ruta se asigna cuando la orden queda lista, no al enviar la plantilla. "Primera ruta disponible" siempre se cumple | Must |
| M2 | **Plantilla con el corte explícito**: "Confirma antes de las 11:00 AM y sale hoy a las 11:30 AM" (urgencia honesta) | Must |
| M3 | **Paso de ruta silencioso** (sin mensajes) | Must |
| M4 | Botón **"No estaré disponible"** en lugar de "Reprogramar": no elige ruta, solo descarta el resto del día | Must |
| M5 | **Agrupación por celular** (C10) | Must |
| M6 | **Aviso al comercio a las 24 h** sin coordinación: el comercio conoce a su cliente y puede desbloquear la orden | Must |
| M7 | Vista de despacho **"Listas para R1/R2/R3/R4"** con el corte de cada ruta | Must |
| M8 | Aprovechar la ventana de 24 h: si el cliente respondió por la tarde, se le puede escribir gratis a las 08:00 del día siguiente | Should |
| M9 | Botón "Ya puedo recibir" en el menú libre, para salir de `NO_DISPONIBLE_HOY` | Should |
| M10 | Rescate de órdenes vencidas que siguen en el almacén (C17) | Should |
| M11 | Alerta cuando el pin queda lejos de la dirección escrita | Could |
| M12 | "Disponible a partir del día…": elige un **día**, nunca una ruta. Justificación de negocio: evitar el costo de un retorno cuando el cliente está de viaje. Activar solo si el "No estaré disponible" repetido supera el 10 % de las órdenes | Won't (esta iteración) |

---

## 9. Modelo definitivo recomendado (ACEPTADO como modelo base el 08/12/2026)

**"Primera ruta disponible desde tu confirmación"**
1. **Entrada:** la orden entra al pasar a DESPACHADA o PENDIENTE (lo primero). Si faltan datos o el número no tiene WhatsApp, se avisa al comercio, que tiene **24 h** para corregir; si no corrige, retorno.
2. **Contacto (T1):** 1 plantilla de Utilidad dentro del horario. Ofrece la próxima ruta cuyo corte esté a 30 min o más e indica ese corte. Desde las 5:00 PM, víspera con fecha; de noche, a las 08:00.
3. **Sin respuesta:** la orden pasa sola y en silencio de ruta en ruta. T2 sale a las 08:00 del siguiente día hábil y T3 (último aviso, con la fecha del retorno) a las 08:00 del día del vencimiento. **Máximo 3 plantillas.**
4. **Con respuesta:** conversación libre (gratis) que pide lo que falta. Con **confirmación + pin + paquete en almacén**, la orden pasa a `LISTA_PARA_RUTA` en la **primera ruta cuyo corte no haya pasado** y el bot lo confirma con la hora de salida.
5. **"No estaré disponible":** la orden sale de las rutas de hoy y se retoma a las 08:00 del siguiente día hábil.
6. **Plazo:** **48 h desde el primer contacto aceptado por Meta**, con pausa en días no hábiles y redondeado al **siguiente corte de ruta**. Si vence sin `LISTA_PARA_RUTA`, la factura pasa a `POR RETORNAR` (estado nuevo) y se avisa al comercio; pasa a `RETORNADA` al entregarla físicamente.
7. **Puerta:** con "cliente ausente", 1 recoordinación; al 2.º fallo, retorno.
8. **Antispam:** reglas de §7.2.

**Por qué 48 h desde el primer contacto y no desde la entrada** [Probable]
- Contado desde la entrada, una orden que entra el sábado a las 9:00 PM vence el lunes a las 9:00 PM: el cliente tiene **un solo día hábil**, y T1 sale el lunes a las 08:00. Contado desde el primer contacto, tiene 2 mañanas completas (R1 del lunes, el martes y el miércoles hasta las 11:00).
- Contado desde la entrada, los fallos de SLS (bot caído, plantilla en pausa, datos que el comercio no completó) consumen el plazo del cliente.
- Contado desde el primer contacto, **todas las órdenes reciben las mismas oportunidades**, sea cual sea su hora de entrada, y la métrica de entrega es comparable.
- Costo: una orden que entra a las 10:00 PM pasa unas 10 h más en el almacén. Es aceptable frente a un retorno injusto.

**Ejemplos (sábado no hábil a efectos del ejemplo; corte de 30 min)**

| Entrada | T1 | T2 | T3 | Vence (48 h desde T1 + redondeo al corte) |
|---|---|---|---|---|
| Lun 09:40 | Lun 09:40 (R1, corte 11:00) | Mar 08:00 | Mié 08:00 | Mié 09:40 → **Mié 11:00** (corte de R1) |
| Lun 16:10 | Lun 16:10 (R4, corte 5:30 PM) | Mar 08:00 | Mié 08:00 | Mié 16:10 → **Mié 5:30 PM** |
| Lun 18:30 | Lun 18:30, víspera (R1 del martes) | Mar 08:00 (13,5 h, más de 12 h) | Mié 08:00 | Mié 18:30 → **Jue 11:00** |
| Lun 22:00 (API) | Mar 08:00 | Mié 08:00 | Jue 08:00 | Jue 08:00 → **Jue 11:00** |
| Vie 21:00 | Lun 08:00 (sáb y dom no hábiles) | Mar 08:00 | Mié 08:00 | Mié 08:00 → **Mié 11:00** (contado desde la entrada, vencería el domingo o el lunes sin una oportunidad real) |

**Avisos al comercio**

| Momento | Contenido |
|---|---|
| Al detectar datos incompletos o sin WhatsApp | "Factura {N} de {cliente}: falta {dato} / el número no tiene WhatsApp. Corrígelo antes de {fecha hora} o se devolverá" |
| 24 h sin coordinación | "Tu cliente {cliente} no ha coordinado la entrega de {N} (2 intentos). Si no se coordina antes de {fecha hora}, se devolverá" |
| Al pasar a POR RETORNAR | "La factura {N} se devolverá. Motivo: {sin respuesta / no disponible / ausente 2 veces / sin WhatsApp}" |
| Al entregarla físicamente | Constancia de RETORNADA |

El canal (panel del comercio, correo o WhatsApp al comercio con su propia plantilla) sigue abierto (Spec v4, §10, decisión 6).

---

## 10. Plantillas propuestas (es_DO, Utilidad)

[Seguro] Las plantillas `route1..4` actuales no sirven tal cual: R2 y R3 prometen rangos que no cuadran con las salidas de 1:30 y 3:30 (H9), y su botón "Reprogramar" contradice que "el cliente no elige".

**Recomendación: sustituir las 5 plantillas de coordinación (route1..4 + next_day) por 3 plantillas con variables.** Si Meta rechaza las variables de hora, la alternativa es reescribir las 4 plantillas de ruta y crear 1 de víspera, 1 de recordatorio y 1 de último aviso [Especulando].

**Encabezado común:** "Hola {{customer_name}}, somos Smart Logistic Solution."
**Botones comunes (respuesta rápida):** índice 0 **"Confirmar entrega"** (payload de confirmación) e índice 1 **"No estaré disponible"** (20 caracteres, payload nuevo).
- [Probable] El texto de un botón de respuesta rápida de plantilla admite como máximo 25 caracteres, y "Confirmar y enviar ubicación" tiene 28.
- Además, el pin no se envía desde el botón: llega con la solicitud de ubicación que se manda justo después.
- Si el dueño prefiere su texto, hay que verificar el límite en el Administrador de WhatsApp.

| Plantilla | Cuerpo propuesto | Variables (ejemplo) |
|---|---|---|
| `delivery_coordination_first` (T1) | "Tenemos tu paquete de {{company_name}} listo para entregar. Confirma y envíanos tu ubicación antes de las {{cutoff_time}} y sale {{delivery_day}} en la ruta de las {{route_time}}. Si confirmas más tarde, sale en la siguiente ruta disponible." | `cutoff_time` "11:00 AM", `delivery_day` "hoy" / "el lunes 14/12", `route_time` "11:30 AM" |
| `delivery_coordination_reminder` (T2) | "Aún no hemos coordinado la entrega de tu paquete de {{company_name}}. Confirma y envíanos tu ubicación antes de las {{cutoff_time}} y sale {{delivery_day}} en la ruta de las {{route_time}}." | ídem |
| `delivery_coordination_last_notice` (T3) | "Tu paquete de {{company_name}} sigue en nuestro almacén. Si no coordinamos la entrega antes de las {{deadline_time}} del {{deadline_date}}, lo devolveremos a {{company_name}}. Confirma ahora y sale en la primera ruta disponible." | `deadline_time` "11:00 AM", `deadline_date` "miércoles 16/12" |

- `delivery_day` nunca dice "mañana": dice "hoy" o el día con fecha. Así sirve para la víspera, el fin de semana y los feriados.
- No se promete un rango de entrega fijo. Si el dueño lo quiere, debe salir de datos reales por ruta.
- `nps_post_delivery` (Marketing) no cambia.

**Mensajes libres clave (ventana abierta, sin aprobación)**
- Confirmó sin pin: "Gracias, {cliente}. Para que salga en la ruta de las {hora}, comparte la ubicación **donde vas a recibir** el paquete con el botón de abajo."
- Lista: "Listo, {cliente}. Tu paquete sale {hoy / el lunes 14/12} en la ruta de las {hora} hacia la ubicación que enviaste."
- Ruta cerrada: "La ruta de las {hora1} ya salió. Tu paquete sale en la siguiente: {hoy} a las {hora2}."
- No disponible: "Entendido. Te escribimos {mañana / el lunes} a las 8:00 AM para enviarlo en la primera ruta. Si puedes recibirlo antes, escríbenos aquí."
- Menú libre: "Confirmar entrega" / "No estaré disponible" / "Pedir ayuda" (sustituye a "Otra fecha u hora").

---

## 11. Diagrama de flujo completo

### 11.1 Ciclo de vida de la orden

```mermaid
flowchart TD
    A["Factura pasa a DESPACHADA o PENDIENTE (lo primero)"] --> B{"¿Nombre, dirección y celular válido?"}
    B -- "No" --> B1["DATOS_INCOMPLETOS: aviso al comercio y al despacho"]
    B1 --> B2{"¿Corregido en 24 h?"}
    B2 -- "Sí" --> C
    B2 -- "No" --> R1["POR RETORNAR + aviso al comercio"]
    B -- "Sí" --> C{"¿Dentro de 08:00-20:00 y día hábil?"}
    C -- "No" --> P["PROGRAMADA: 08:00 del siguiente día hábil"] --> T1
    C -- "Sí" --> D{"¿Queda hoy una ruta con corte a 30 min o más?"}
    D -- "Sí" --> T1["T1 plantilla: corte y ruta de hoy. Arranca el plazo de 48 h"]
    D -- "No" --> V["T1 de víspera: R1 del siguiente día hábil con fecha"] --> T1b["Arranca el plazo de 48 h"]
    T1 --> M{"Respuesta de Meta"}
    T1b --> M
    M -- "131026" --> SW["SIN_WHATSAPP: aviso al comercio, 24 h para corregir"]
    SW -- "Corregido" --> C
    SW -- "Sin corregir" --> R1
    M -- "Plantilla en pausa o bot caído" --> FZ["El plazo no corre. Alerta al administrador"]
    M -- "Aceptado" --> W["CONTACTANDO"]
    W --> E{"¿El cliente responde?"}
    E -- "No, llega el corte" --> S["Paso silencioso a la siguiente ruta, sin mensaje"] --> E
    E -- "No, 08:00 del siguiente día hábil" --> T2{"¿Menos de 3 plantillas enviadas y sin BAJA?"}
    T2 -- "Sí" --> TX["T2 recordatorio o T3 último aviso con fecha de retorno"] --> E
    T2 -- "No" --> E
    E -- "Sí" --> CV["EN_CONVERSACION: ventana de 24 h abierta, mensajes libres"]
    CV --> Q{"¿Qué responde?"}
    Q -- "No estaré disponible" --> ND["NO_DISPONIBLE_HOY: sin mensajes hoy"] --> ND2["08:00 del siguiente día hábil: mensaje libre o plantilla"] --> E
    Q -- "Pedir ayuda" --> AY["PAUSA_AYUDA: M9 o M9b, retorno congelado máx. 24 h"] --> AY2["Atención resuelta"] --> CV
    Q -- "BAJA o STOP" --> BJ["Sin más plantillas. Aviso al comercio. El plazo sigue"] --> E
    Q -- "Confirma sin pin" --> PIN["Pedir la ubicación donde recibirá. Máx. 2 avisos al día"] --> Q
    Q -- "Pin sin confirmar" --> CF["Pedir confirmación"] --> Q
    Q -- "Confirma y envía pin" --> AL{"¿Paquete en almacén (PENDIENTE)?"}
    AL -- "No, aún DESPACHADA" --> AL2["Coordinada: sale en la primera ruta cuando llegue"] --> AL3["Pasa a PENDIENTE"] --> LR
    AL -- "Sí" --> LR["LISTA_PARA_RUTA: primera ruta con corte abierto. El bot confirma la hora de salida"]
    LR --> AS{"¿Asignada antes del corte?"}
    AS -- "No" --> AS2["Pasa a la ruta siguiente + alerta al despacho + aviso libre"] --> AS
    AS -- "Sí" --> ER["EN_RUTA: factura ASIGNADA"]
    ER --> EN{"Resultado en la puerta"}
    EN -- "Entregado" --> OK["ENTREGADA: E. CLIENTE, encuesta"]
    EN -- "Cliente ausente, 1.er fallo" --> FA["ENTREGA_FALLIDA: solicitud aceptada, vuelve a PENDIENTE. Plazo: el vigente o el fallo + 24 h"] --> CV
    EN -- "Cliente ausente, 2.º fallo" --> R1
    E -- "Vence el plazo sin LISTA_PARA_RUTA" --> R1
    R1 --> RS{"¿El cliente confirma con pin y el paquete sigue en el almacén?"}
    RS -- "Sí" --> LR
    RS -- "No" --> RT["RETORNADA: entregada al comercio"]
```

### 11.2 Máquina de estados de la orden

```mermaid
stateDiagram-v2
    [*] --> NUEVA: factura DESPACHADA o PENDIENTE
    NUEVA --> DATOS_INCOMPLETOS: faltan datos
    DATOS_INCOMPLETOS --> NUEVA: datos completados
    DATOS_INCOMPLETOS --> POR_RETORNAR: 24 h sin corregir
    NUEVA --> PROGRAMADA: fuera de horario
    NUEVA --> CONTACTANDO: T1 aceptada
    PROGRAMADA --> CONTACTANDO: T1 aceptada
    CONTACTANDO --> SIN_WHATSAPP: 131026
    SIN_WHATSAPP --> NUEVA: celular corregido
    SIN_WHATSAPP --> POR_RETORNAR: 24 h sin corregir
    CONTACTANDO --> CONTACTANDO: corte de ruta o T2 y T3
    CONTACTANDO --> EN_CONVERSACION: responde
    EN_CONVERSACION --> NO_DISPONIBLE_HOY: no estare disponible
    NO_DISPONIBLE_HOY --> EN_CONVERSACION: 08:00 siguiente dia habil o escribe
    EN_CONVERSACION --> PAUSA_AYUDA: pedir ayuda
    PAUSA_AYUDA --> EN_CONVERSACION: atencion resuelta
    EN_CONVERSACION --> LISTA_PARA_RUTA: confirmacion, pin y en almacen
    LISTA_PARA_RUTA --> LISTA_PARA_RUTA: corte sin asignar, ruta siguiente
    LISTA_PARA_RUTA --> EN_RUTA: factura ASIGNADA
    EN_RUTA --> ENTREGADA: E. CLIENTE o RECIBIDA
    EN_RUTA --> ENTREGA_FALLIDA: cliente ausente
    ENTREGA_FALLIDA --> EN_CONVERSACION: primer fallo
    ENTREGA_FALLIDA --> POR_RETORNAR: segundo fallo
    CONTACTANDO --> POR_RETORNAR: vence el plazo
    EN_CONVERSACION --> POR_RETORNAR: vence el plazo
    NO_DISPONIBLE_HOY --> POR_RETORNAR: vence el plazo
    POR_RETORNAR --> LISTA_PARA_RUTA: rescate con pin y en almacen
    POR_RETORNAR --> RETORNADA: entregada al comercio
    ENTREGADA --> [*]
    RETORNADA --> [*]
```

---

## 12. Métricas de éxito propuestas

- **Tasa de entrega en 48 h** (E. CLIENTE / órdenes contactadas): línea base en las 4 primeras semanas. Objetivo inicial [Especulando] ≥ 85 %.
- **% de órdenes listas que salen en la ruta asignada** (cumplimiento de la promesa): ≥ 95 %.
- **% de órdenes que necesitan una acción manual del despacho para avanzar** (sin contar la asignación de mensajero ni "Pedir ayuda"): 0 %.
- **Plantillas por orden entregada**: ≤ 1,6 de media. 0 órdenes con más de 3 plantillas y 0 celulares con más de 1 plantilla al día.
- **Tasa de BAJA** ≤ 2 % semanal. **Respuesta a T1** ≥ 60 % [Especulando]. Calidad del número en verde el 100 % de las semanas.
- **% de retornos** por motivo (sin respuesta, no disponible, ausente 2 veces, sin WhatsApp, datos incompletos) y **% de rescates**.
- **% de entregas fallidas en la puerta** con la orden confirmada: ≤ 5 % [Especulando].
- **Distribución por ruta** (R1-R4), para dimensionar la capacidad (RO1).

---

## 13. Impacto en lo ya aprobado

> Aplicado en la Spec v4 (08/12/2026). La UX y el ADR 005 están pendientes de actualizar.

| Documento | Qué cambia |
|---|---|
| **Spec v3.1** D5 / HU-02 "Otra fecha u hora" (Must) | **Se retira.** El cliente no elige fecha ni ruta. Botón "No estaré disponible" |
| Spec D13 (no se repite el contacto al volver a PENDIENTE) | Se mantiene, **salvo** la vuelta por "cliente ausente": 1 recoordinación |
| Spec D20 (franjas mañana/tarde) y P1 | Se sustituyen por 4 rutas por hora de salida + corte |
| Spec D21 / HU-12 (1 plantilla, sin recordatorios) | Pasan a 3 plantillas: T1, T2 y T3 |
| Spec HU-13 "Recordatorio por plantilla" (Could) | **Pasa a Must** (T2 y T3), con las reglas de §7 |
| Spec, métrica "exactamente 1 intento de primer contacto" | Pasa a "≤ 3 plantillas por orden y ≤ 1 por celular y día" |
| Spec, fuera de alcance: "cambiar el estado de la factura por respuestas del cliente" | Se mantiene. **Nuevo:** el plazo cambia el estado (POR RETORNAR), lo que requiere una HU y un estado nuevo |
| Spec: historias nuevas necesarias | Retorno automático al comercio, avisos al comercio, corte y asignación por ruta, vista "listas por ruta", agrupación por celular, recoordinación tras el fallo en la puerta y calendario de feriados |
| **UX rev. 4** §6.4, M0-b, M5, M5b, M6, M6b, M6c, chip "Reprogramada" y E12 | **Se retiran** (lista de rutas y reprogramación) |
| UX §6.8 "Sin recordatorios proactivos" | Se invierte: T2/T3 y avisos libres limitados |
| UX §6.10 / E03b / chip "Ruta" | La ruta se fija cuando la orden queda lista, no al enviar. Chip "Lista · R2 hoy". Chips nuevos: "Por retornar", "Sin coordinar 24 h" y "No disponible hoy" |
| UX §4.5.3, configuración de rutas | Inicio → **salida** (11:30, 13:30, 15:30, 18:00) + **corte** (30 min) + tiempo mínimo de respuesta (30 min) + calendario de feriados |
| UX §4.5.1 "caduca a las 48 h en cola" | Incompatible con el retorno: un mensaje que nunca salió no puede consumir el plazo de la orden (RO4). Se sustituye por el plazo de la orden, que arranca con T1 |
| UX, menú M1/M1b | "Otra fecha u hora" → "No estaré disponible" |
| **ADR 005 rev. 7** §23.1 `RutasEntrega.Elegir` (margen de 60 min sobre el inicio, víspera de 17:00 a 20:00 con `next_day`, regla de la mañana con `route1`) | Lo revisa el architect. La ruta se asigna **cuando la orden queda lista** y el envío de plantillas tiene su propio calendario (T1/T2/T3). La víspera empieza a las 5:00 PM, después de la última plantilla que puede ofrecer R4 |
| ADR §23.2 Reprogramar = elegir ruta, `REPROGRAMA_ENTREGA`, `RUTA_ORIGEN = CLIENTE` | **Se retira.** Payload nuevo "No disponible"; la ruta la decide siempre el sistema |
| ADR §5.2, unicidad "1 primer contacto por factura" | Debe admitir hasta 3 envíos de coordinación por orden y el tope por celular y día |
| ADR §20.2, siembra de `route1..4` con `FRANJA_RUTA` (rangos) y de `next_day` | Plantillas nuevas (§10). `RUTAS_INICIO` 14:00/16:00 → salidas 13:30/15:30 |
| ADR §20.5, caducidad de la cola a las 48 h | Se sustituye por el plazo de la orden (ver UX §4.5.1) |
| ADR §22.12, recordatorio de reprogramación | Desaparece: ya no hay reprogramación |
| ADR §23.4, encuesta `nps_post_delivery` | Sin cambios |

---

## 14. Decisiones que necesita el dueño

> **Sustituida por la Spec v4, §10 (08/12/2026).** Al aceptarse el modelo base quedan resueltas D1 (48 h desde el primer contacto), D2 (3 plantillas), D18 (víspera, incluida en el calendario) y D19 (la spec se enmendó a v4). Las demás se agruparon en 6 decisiones en la spec. Esta tabla se conserva como registro del análisis original.

| # | Decisión | Opciones | Recomendación |
|---|---|---|---|
| D1 | Desde cuándo cuentan las 48 h | (a) desde la entrada · (b) desde el primer contacto aceptado por Meta, con pausa en días no hábiles y redondeo al siguiente corte | **RESUELTA: (b)**, aceptada el 08/12/2026 |
| D2 | Máximo de plantillas por orden | 1 / **3** / 1 por ruta (hasta 8-9) | **RESUELTA: 3**, aceptada el 08/12/2026 |
| D3 | ¿Sale a ruta una orden **sin** confirmación ni pin? | (a) solo las listas · (b) también sin confirmar, con la dirección escrita | **(a)**. Ahora en la Spec v4, decisión 2 |
| D4 | Corte por ruta y tiempo mínimo de respuesta | 30/30 min · otros | 30/30. Spec v4, decisión 1 |
| D5 | Cómo se modela el retorno | (a) estados nuevos · (b) solicitud automática | **(a)**. Spec v4, decisión 3 |
| D6 | Costo, transporte y canal del aviso al comercio | — | Regla comercial. Spec v4, decisión 6 |
| D7 | Rescate tras el vencimiento | Sí / No | **Sí**. Spec v4, decisión 3 |
| D8 | Sábado y feriados | — | Spec v4, decisión 1 |
| D9 | Plazo del comercio para datos incompletos o sin WhatsApp | 24 h / 48 h | **24 h**. Spec v4, decisión 4 |
| D10 | ¿"Pedir ayuda" congela el retorno? | — | **Sí, máx. +24 h**. Spec v4, decisión 4 |
| D11 | Entrega fallida en la puerta | 0 / 1 / 2 | **1**. Spec v4, decisión 4 |
| D12 | ¿Qué hora promete la plantilla? | Salida / rango | **Salida + corte**. Spec v4, decisión 5 |
| D13 | ¿Pin actual o cualquier pin? | — | **Cualquier pin**, "donde vas a recibir". Spec v4, decisión 2 |
| D14 | ¿El pin sin "Confirmar" cuenta como confirmación? | — | **No**. Spec v4, decisión 2 |
| D15 | Plantillas | (a) 3 nuevas · (b) reescribir | **(a)**. Spec v4, decisión 5 |
| D16 | Texto de los botones | — | **"Confirmar entrega" + "No estaré disponible"**. Spec v4, decisión 5 |
| D17 | Marca y tratamiento | — | Unificar. Spec v4, decisión 5 |
| D18 | Contacto de víspera | — | **RESUELTA** (forma parte del modelo base; la hora se ajusta en la decisión 1) |
| D19 | ¿Se reabre la spec? | — | **RESUELTA**: Spec v4 (08/12/2026) |

## 15. Preguntas abiertas

Trasladadas a la Spec v4, §11.

---
Análisis ACEPTADO (modelo base) por el dueño el 08/12/2026. Incorporado en la Spec v4, pendiente de aprobación. Spec lista para aprobación del dueño.

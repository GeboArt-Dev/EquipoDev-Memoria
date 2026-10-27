---
tags: [kelor, spec]
tipo: spec
proyecto: "Kelor Original Clothing"
estado: no determinado
fecha: null
adaptado: 2026-10-26
---

# Spec: precio por nivel del cliente autenticado en el carrito

- Fecha: 2026-10-22 (revisión 2: decisiones del dueño sobre la política de ofertas y cierre de las preguntas abiertas)
- Tipo: bug de negocio confirmado por el dueño
- Enfoque decidido por el dueño (opción A): el carrito conserva su código de invitado `CT…`. El servidor calcula el precio de las líneas con el nivel del **cliente autenticado de la sesión**. Sin sesión, se usa PRECIO1.
- Antecedentes: [[GeboArt.Dev/Proyectos/Kelor Original Clothing/ADR/ADR 011 - carrito-checkout-whatsapp]] y [[GeboArt.Dev/Proyectos/Kelor Original Clothing/ADR/ADR 012 - carrito-compartido-flag-volumen-y-token]]

## Diagnóstico

- `[Seguro]` (lo confirmó el dueño) Con sesión de un cliente de nivel PRECIO3, la tarjeta y el detalle muestran RD$440, pero el carrito muestra PRECIO1 (RD$590).
- `[Seguro]` El carrito vive bajo un código de invitado `CT…`, que no es un cliente. Por eso el servidor calcula el precio de nivel con ese código y obtiene PRECIO1. Ver [[GeboArt.Dev/Proyectos/Kelor Original Clothing/ADR/ADR 012 - carrito-compartido-flag-volumen-y-token]] §A.3: la función de precio usa `CLIENTE.PRECIO` y, si no existe, el nivel 1.
- `[Probable]` Si el checkout con pago o el pedido de WhatsApp toman el precio guardado en el carrito, a un cliente de nivel 2 a 4 se le cobra o se le cotiza de más.
- `[Seguro]` Hay un antecedente: un entorno tenía una versión antigua de la función de precio que devolvía PRECIO4 a los invitados (memoria "regla de precios por cliente"). Cualquier precio distinto de PRECIO1 sin una de las causas válidas es un defecto.
- `[Seguro]` Hoy el servidor combina la oferta con `MAX(nivel, oferta)` y el frontend con `MIN(nivel, oferta)` (hallazgo C-3 del ADR 012). Por eso la tarjeta y el carrito pueden diferir aunque se corrija el nivel. El dueño lo resuelve con una política configurable (HU-13).

## 1. Objetivo

Que el precio unitario, los totales y el monto cobrado o cotizado en el carrito sean **siempre** iguales a los de la tarjeta y el detalle del producto. Ese precio se calcula con el nivel del cliente con sesión iniciada (PRECIO1 para invitados) y la política de ofertas configurada en el admin. Las reglas de volumen se aplican encima y nunca suben el precio. Beneficia a los clientes mayoristas y de nivel especial (que hoy ven y podrían pagar PRECIO1) y al negocio (evita reclamos y devoluciones y da control explícito sobre las ofertas).

## Regla de negocio (del dueño, vinculante)

- R-1. Cada cliente tiene asignado un nivel: PRECIO1, PRECIO2, PRECIO3 o PRECIO4. PRECIO1 es el precio público (detalle) para todos, incluidos los invitados y los clientes sin nivel asignado.
- R-2. El precio que ve el cliente solo cambia respecto de PRECIO1 si:
  - (a) una regla de volumen está activa y se cumple (las dos reglas son excluyentes y se activan desde el admin);
  - (b) hay una sesión iniciada cuyo cliente tiene un nivel distinto de 1;
  - (c) hay una oferta vigente y la política de ofertas configurada la aplica (R-6).
- R-3. `precioNivel` = precio del nivel del cliente autenticado. Sin sesión, sin nivel asignado o con un nivel no reconocido, `precioNivel = PRECIO1`.
- R-4. Una regla de volumen se aplica sobre el precio que resulta de R-6 y nunca lo sube: `precio de línea = MIN(precioFinal, precio de la regla activa)` (ADR 012, D-4).
- R-5. El código `CT…` del carrito **no** determina el nivel de precio. Lo determina únicamente la sesión autenticada de la petición.
- R-6. **Política de aplicación de ofertas** (configuración global del admin, una sola opción activa):
  - (a) "Oferta = precio más bajo": `precioFinal = MIN(precioNivel, precioOferta)`. **Es el valor por defecto.**
  - (b) "Oferta = precio mínimo permitido": `precioFinal = MAX(precioNivel, precioOferta)` (comportamiento actual del servidor).
  - (c) "Oferta reemplaza todos los precios": `precioFinal = precioOferta`.
  - Regla común: sin oferta vigente (`precioOferta <= 0` o fuera de vigencia), `precioFinal = precioNivel` con cualquier política.
  - La política se aplica por igual en la tarjeta, el detalle, la vista rápida, el carrito, WhatsApp y el checkout: lo mostrado es lo cobrado.

Datos de ejemplo:
- "Camiseta X": PRECIO1 = RD$590, PRECIO2 = RD$500, PRECIO3 = RD$440 y PRECIO4 = RD$400, sin oferta salvo que se indique.
- "COBLEQAZ-OS": PRECIO1 = RD$600, PRECIO3 = RD$450 y oferta vigente de RD$400.

## 2. Historias de usuario, criterios de aceptación y prioridad

### HU-01. Carrito con el precio del nivel del cliente autenticado (Must)

Como cliente con sesión iniciada y nivel distinto de 1, quiero que el carrito muestre y guarde mi precio de nivel, para pagar lo mismo que vi en la tarjeta del producto.

```gherkin
Escenario: Agregar un producto con sesión de nivel 3
  Dado que inicié sesión como cliente de nivel PRECIO3
  Y mi carrito tiene el código de invitado "CT…"
  Cuando agrego 1 unidad de "Camiseta X" desde la tarjeta, el detalle o la vista rápida
  Entonces la línea muestra un precio unitario de RD$440
  Y el subtotal de la línea es RD$440
  Y el precio guardado en el servidor para esa línea es RD$440

Escenario: Cambiar la cantidad
  Dado que tengo 1 unidad de "Camiseta X" a RD$440 con sesión de nivel PRECIO3
  Y no hay ninguna regla de volumen activa
  Cuando aumento la cantidad a 2
  Entonces el precio unitario sigue en RD$440 y el subtotal de la línea es RD$880
  Y el total guardado en el servidor para la línea es exactamente precio x cantidad (RD$880)

Escenario: Eliminar una línea
  Dado que tengo "Camiseta X" (2 x RD$440) y "Pantalón Y" (1 x su PRECIO3) con sesión de nivel PRECIO3
  Cuando elimino la línea de "Pantalón Y"
  Entonces el total del carrito es RD$880
  Y "Camiseta X" conserva RD$440

Escenario: Coherencia entre catálogo y carrito
  Dado que inicié sesión con cualquier nivel N de 1 a 4
  Cuando comparo, producto por producto, el precio de la tarjeta o del detalle con el precio unitario del carrito
  Entonces ambos son idénticos en el 100 % de las líneas sin regla de volumen aplicada

Escenario: Recálculo al recargar o abrir otro dispositivo
  Dado que tengo líneas en el carrito con sesión de nivel PRECIO3
  Cuando recargo la página o abro el carrito en otro dispositivo con la misma sesión
  Entonces todas las líneas muestran el precio de PRECIO3
  Y en ningún momento después de la carga completa se muestra PRECIO1 en una línea
```

### HU-02. Contador y totales coherentes (Must)

Como cliente, quiero que el contador, el subtotal y el total del carrito coincidan con la suma de mis líneas, para confiar en el importe.

```gherkin
Escenario: Totales con nivel 3
  Dado que tengo 3 unidades de "Camiseta X" con sesión de nivel PRECIO3 y sin regla de volumen activa
  Cuando abro el carrito, el carrito flotante o el cajón
  Entonces el contador muestra 3
  Y el subtotal y el total (antes de envío) muestran RD$1.320
  Y el total guardado en el servidor es RD$1.320

Escenario: Invariante de total
  Dado cualquier carrito, con o sin sesión
  Cuando se completa cualquier operación (agregar, cambiar cantidad, eliminar, iniciar o cerrar sesión)
  Entonces para cada línea se cumple total = precio unitario x cantidad
  Y el total del carrito es la suma de los totales de línea
```

### HU-03. Invitado paga PRECIO1 (Must)

Como visitante sin sesión, quiero ver el precio público, para saber cuánto pago sin registrarme.

```gherkin
Escenario: Invitado
  Dado que no tengo sesión iniciada
  Y no hay ninguna regla de volumen activa ni oferta vigente
  Cuando agrego 1 unidad de "Camiseta X"
  Entonces el precio unitario en el carrito y en el servidor es RD$590 (PRECIO1)

Escenario: Ningún otro nivel sin causa válida
  Dado que no tengo sesión iniciada
  Cuando recorro cualquier carrito de invitado sin regla de volumen cumplida ni oferta vigente
  Entonces el 0 % de las líneas tiene un precio distinto de PRECIO1

Escenario: Cliente sin nivel asignado
  Dado que inicié sesión como un cliente sin nivel asignado o con nivel PRECIO1
  Cuando agrego "Camiseta X"
  Entonces el precio unitario es RD$590
```

### HU-04. Iniciar sesión con un carrito de invitado existente (Must)

Como cliente que armó un carrito antes de iniciar sesión, quiero que al iniciarla las líneas pasen a mi nivel, para no tener que vaciar y volver a agregar.

```gherkin
Escenario: Las líneas pasan al nivel del cliente
  Dado que como invitado tengo 2 unidades de "Camiseta X" a RD$590 bajo el código "CT…"
  Cuando inicio sesión como cliente de nivel PRECIO3
  Entonces el carrito conserva las mismas líneas, cantidades y código "CT…"
  Y el precio unitario de "Camiseta X" pasa a RD$440 y el subtotal a RD$880
  Y el cambio queda guardado en el servidor en un máximo de 2 s tras completarse el inicio de sesión

Escenario: Ninguna línea se pierde ni se duplica
  Dado un carrito de invitado con N líneas y U unidades
  Cuando inicio sesión
  Entonces el carrito tiene exactamente N líneas y U unidades
```

### HU-05. Cerrar sesión o perderla vuelve a PRECIO1 (Must)

Como negocio, quiero que un carrito sin sesión válida use PRECIO1, para que nadie conserve un precio de nivel sin estar autenticado.

```gherkin
Escenario: Cerrar sesión
  Dado que tengo "Camiseta X" a RD$440 con sesión de nivel PRECIO3
  Cuando cierro sesión
  Entonces el carrito se conserva en el dispositivo con las mismas líneas y cantidades
  Y muestra y guarda "Camiseta X" a RD$590
  Y el total se recalcula con PRECIO1

Escenario: Sesión vencida o inválida
  Dado que tengo "Camiseta X" a RD$440 con sesión de nivel PRECIO3
  Cuando mi sesión vence o se invalida
  Y realizo cualquier operación en el carrito o recargo
  Entonces las líneas se calculan con PRECIO1
  Y veo el aviso "Tu sesión expiró. Los precios se muestran con la tarifa general. Inicia sesión para ver tus precios." con un acceso a "Iniciar sesión"

Escenario: Volver a iniciar sesión
  Dado que mi carrito pasó a PRECIO1 por pérdida de sesión
  Cuando vuelvo a iniciar sesión con la misma cuenta de nivel PRECIO3
  Entonces las líneas vuelven a RD$440
```

### HU-06. Combinación con las reglas de volumen (Must)

Como cliente de cualquier nivel, quiero que una regla de volumen solo me baje el precio, para que comprar más nunca me cueste más por unidad.

```gherkin
Escenario: Cliente de nivel 3 con regla de volumen cumplida
  Dado que inicié sesión como cliente de nivel PRECIO3
  Y la regla de volumen por línea está activa
  Cuando tengo 3 unidades de "Camiseta X"
  Entonces el precio unitario es RD$440 (MIN(RD$440, PRECIO2 RD$500))

Escenario: Cliente de nivel 1 con regla de volumen cumplida
  Dado que inicié sesión como cliente de nivel PRECIO1, o soy invitado
  Y la regla de volumen por línea está activa
  Cuando tengo 3 unidades de "Camiseta X"
  Entonces el precio unitario es RD$500

Escenario: Bajar del umbral
  Dado que soy cliente de nivel PRECIO1 con 3 unidades a RD$500 por la regla de volumen
  Cuando bajo a 2 unidades
  Entonces el precio unitario vuelve a mi base, RD$590

Escenario: Regla por grupos activa
  Dado que la regla por grupos está activa y se cumple en el carrito
  Cuando el carrito pertenece a un cliente autenticado de nivel N
  Entonces cada línea afectada tiene el precio MIN(precioFinal según la política de ofertas, precio de la regla)

Escenario: La regla no sube un precio de oferta
  Dado que la política de ofertas es (a) y "COBLEQAZ-OS" tiene un precioFinal de RD$400
  Y la regla de volumen por línea está activa y se cumple
  Cuando la regla daría un precio mayor que RD$400
  Entonces el precio unitario sigue en RD$400

Escenario: Reglas apagadas
  Dado que las dos reglas de volumen están apagadas en el admin
  Cuando tengo cualquier cantidad de unidades
  Entonces todas las líneas tienen exactamente el precioFinal de R-6

Escenario: Cambio de nivel por sesión con una regla cumplida
  Dado que como invitado tengo 3 unidades a RD$500 por la regla por línea
  Cuando inicio sesión como cliente de nivel PRECIO4
  Entonces el precio unitario pasa a RD$400
```

### HU-07. Checkout con pago cobra el precio de mi nivel (Must)

Como cliente con sesión, quiero que el monto cobrado (contra entrega o con tarjeta) sea el de mi nivel, para no pagar de más.

```gherkin
Escenario: Pago con tarjeta
  Dado que tengo 2 unidades de "Camiseta X" a RD$440 con sesión de nivel PRECIO3
  Cuando completo el pago con tarjeta
  Entonces el monto enviado a la pasarela es RD$880 más el envío mostrado
  Y el pedido registra un precio unitario de RD$440 y un total de línea de RD$880

Escenario: Pago contra entrega
  Dado el mismo carrito
  Cuando confirmo el pedido contra entrega
  Entonces el pedido registrado tiene un precio unitario de RD$440 y el mismo total que vi en el resumen

Escenario: Monto mostrado igual a monto cobrado
  Dado cualquier carrito, con o sin sesión y con cualquier política de ofertas
  Cuando confirmo el pago
  Entonces la diferencia entre el total mostrado en el resumen y el monto cobrado o registrado es RD$0,00
```

### HU-08. Oferta vigente según la política configurada (Must)

Como cliente, quiero que la oferta vigente se refleje en el carrito igual que en la tarjeta, según la política del negocio, para no ver dos precios distintos para el mismo producto.

```gherkin
Escenario: Paridad con la tarjeta cuando hay oferta
  Dado que "COBLEQAZ-OS" tiene una oferta vigente
  Y está configurada cualquiera de las tres políticas de ofertas
  Y estoy como invitado o con sesión de cualquier nivel
  Cuando comparo el precio de la tarjeta, el detalle y la vista rápida con el precio unitario del carrito, del comprobante de WhatsApp y del resumen del checkout (sin regla de volumen cumplida)
  Entonces todos son idénticos e iguales al precioFinal de R-6

Escenario: Sin oferta vigente
  Dado que "Camiseta X" no tiene oferta o su oferta es menor o igual a 0
  Cuando está configurada cualquiera de las tres políticas
  Entonces el precio unitario es el precioNivel del cliente (PRECIO1 para un invitado)

Escenario: Fin de la oferta
  Dado que tengo "COBLEQAZ-OS" en el carrito con un precio afectado por la oferta
  Cuando la oferta deja de estar vigente
  Y realizo cualquier operación en el carrito o recargo
  Entonces el precio unitario pasa al precioNivel del cliente
```

### HU-09. Flujo WhatsApp: compartir, editar y reenviar con mi nivel (Must)

Como cliente con sesión que pide por WhatsApp, quiero que el pedido que recibe el asesor tenga mis precios de nivel, para que me coticen lo correcto.

```gherkin
Escenario: Compartir por primera vez
  Dado que tengo 2 unidades de "Camiseta X" a RD$440 con sesión de nivel PRECIO3
  Cuando continúo por WhatsApp y comparto
  Entonces el mensaje al asesor, el comprobante y las líneas guardadas del pedido compartido muestran RD$440 por unidad y RD$880 de total de línea
  Y el mensaje al asesor no indica la tarifa ni el nivel del cliente

Escenario: Editar desde el comprobante
  Dado que compartí un pedido con sesión de nivel PRECIO3
  Cuando pulso "Editar" con la sesión todavía activa
  Entonces la copia de edición muestra "Camiseta X" a RD$440

Escenario: Reenviar
  Dado que edito el pedido compartido con sesión de nivel PRECIO3 y cambio la cantidad a 3
  Cuando reenvío
  Entonces el pedido compartido guardado en el servidor tiene 3 x RD$440 = RD$1.320
  Y el nuevo comprobante muestra los mismos importes

Escenario: Reenviar sin cambios no sube el precio
  Dado un pedido compartido con sesión de nivel PRECIO3
  Cuando lo edito sin cambios y lo reenvío con la sesión activa
  Entonces ningún precio unitario cambia respecto del envío anterior

Escenario: Reenvía otra cuenta desde un enlace
  Dado un pedido compartido abierto desde un enlace "/c/" por una cuenta con sesión de nivel PRECIO4
  Cuando esa cuenta lo reenvía
  Entonces las líneas se calculan con PRECIO4, porque quien reenvía es el comprador de ese pedido

Escenario: Invitado comparte
  Dado que no tengo sesión
  Cuando comparto por WhatsApp
  Entonces todas las líneas tienen el precioFinal de PRECIO1 según la política de ofertas (salvo una regla de volumen cumplida)
```

### HU-10. Sesión caducada a mitad del flujo (Must)

Como cliente, quiero que, si mi sesión caduca durante el checkout, se me avise antes de cobrar o enviar, para no aceptar un importe distinto del que vi.

```gherkin
Escenario: Caduca antes de pagar
  Dado que estoy en el resumen del checkout con pago, con "Camiseta X" a RD$440 (nivel PRECIO3)
  Y mi sesión caduca
  Cuando pulso "Pagar" o "Confirmar pedido"
  Entonces no se cobra ni se registra el pedido
  Y veo el mensaje "Tu sesión expiró. Vuelve a iniciar sesión para conservar tus precios." con un acceso a "Iniciar sesión" que me devuelve al carrito
  Y el formulario del checkout conserva los datos ya escritos

Escenario: Retomar tras iniciar sesión
  Dado el caso anterior
  Cuando inicio sesión de nuevo con la misma cuenta
  Entonces el resumen vuelve a mostrar RD$440 y puedo completar el pago por ese importe

Escenario: Caduca durante la edición de WhatsApp
  Dado que edito un pedido compartido con sesión de nivel PRECIO3
  Y mi sesión caduca
  Cuando pulso "Reenviar"
  Entonces el pedido no se reenvía con PRECIO1 sin mi confirmación
  Y veo el mismo mensaje y el acceso a "Iniciar sesión", y se conserva la copia de edición

Escenario: El precio cambió entre la vista y la confirmación
  Dado que el total mostrado en el resumen es T1
  Cuando el total que se cobraría o enviaría es T2, distinto de T1, por cualquier causa (sesión, oferta, política de ofertas o regla de volumen)
  Entonces no se cobra ni se envía
  Y se muestra el total actualizado T2 con las líneas que cambiaron, y se pide una confirmación explícita
```

### HU-11. Aviso visual del precio de nivel en el carrito (Could)

Como cliente de nivel distinto de 1, quiero ver en el carrito que se me aplica mi tarifa, para entender por qué el precio difiere del público.

```gherkin
Escenario: Etiqueta de tarifa
  Dado que inicié sesión con nivel distinto de PRECIO1
  Cuando abro el carrito
  Entonces veo una indicación de que se aplica mi tarifa de cliente, con contraste WCAG 2.1 AA
```

### HU-12. Corrección retroactiva de pedidos ya cobrados de más (Won't en esta iteración)

Como dueño, quiero identificar los pedidos cobrados con PRECIO1 a clientes de otro nivel, para compensarlos. Queda fuera de esta iteración (ver "Fuera de alcance").

### HU-13. Política de aplicación de ofertas configurable en el admin (Must)

Como dueño, quiero elegir en el admin cómo se combina una oferta con el precio de nivel del cliente, para controlar el margen sin cambiar código.

```gherkin
Escenario: Configuración disponible
  Dado que soy administrador con sesión en el admin
  Cuando abro E-commerce › Configuración
  Entonces veo la configuración "Política de aplicación de ofertas" con 3 opciones excluyentes:
    | (a) Oferta = precio más bajo           |
    | (b) Oferta = precio mínimo permitido   |
    | (c) Oferta reemplaza todos los precios |
  Y solo puedo seleccionar una a la vez
  Y cada opción muestra su fórmula o un ejemplo explicativo

Escenario: Valor por defecto
  Dado que la configuración nunca se ha guardado o no se puede leer
  Cuando se calcula cualquier precio
  Entonces se aplica la política (a)

Escenario: Valor no válido
  Dado que el admin envía un valor de política distinto de (a), (b) o (c)
  Cuando guarda la configuración
  Entonces el guardado se rechaza con un mensaje de error
  Y la política vigente no cambia

Esquema del escenario: Efecto de cada política con COBLEQAZ-OS (PRECIO1 600, PRECIO3 450, oferta vigente 400)
  Dado que la política de ofertas configurada es <politica>
  Y no hay ninguna regla de volumen cumplida
  Cuando un <cliente> ve "COBLEQAZ-OS" en la tarjeta, el detalle, la vista rápida, el carrito, el comprobante de WhatsApp y el resumen del checkout
  Entonces el precio unitario en todos ellos es RD$<precio>
  Y el monto cobrado o enviado por 1 unidad, antes de envío, es RD$<precio>

  Ejemplos:
    | politica | cliente          | precio |
    | (a)      | invitado         | 400    |
    | (a)      | cliente nivel 3  | 400    |
    | (b)      | invitado         | 600    |
    | (b)      | cliente nivel 3  | 450    |
    | (c)      | invitado         | 400    |
    | (c)      | cliente nivel 3  | 400    |

Escenario: Cambio de política recalcula los carritos abiertos
  Dado que hay carritos abiertos que contienen "COBLEQAZ-OS" con la política (b)
  Cuando el administrador cambia la política a (a) y guarda
  Entonces todos los carritos abiertos se recalculan con la política (a), igual que al cambiar un toggle de volumen (ADR 012)
  Y al abrir cualquiera de esos carritos, "COBLEQAZ-OS" muestra el precio de la política (a) sin que el cliente tenga que hacer ninguna operación
  Y los pedidos ya pagados o registrados no cambian

Escenario: Cambio de política entre la vista y el pago
  Dado que un cliente está en el resumen del checkout cuando cambia la política
  Cuando confirma el pago
  Entonces aplica HU-10, "El precio cambió entre la vista y la confirmación"
```

## 3. Resumen MoSCoW

| Historia | Prioridad |
|---|---|
| HU-01 Carrito con precio de nivel | Must |
| HU-02 Contador y totales | Must |
| HU-03 Invitado a PRECIO1 | Must |
| HU-04 Iniciar sesión con carrito existente | Must |
| HU-05 Cerrar o perder la sesión a PRECIO1 | Must |
| HU-06 Combinación con las reglas de volumen | Must |
| HU-07 Checkout con pago | Must |
| HU-08 Oferta vigente según la política | Must |
| HU-09 Flujo WhatsApp | Must |
| HU-10 Sesión caducada a mitad del flujo | Must |
| HU-13 Política de ofertas configurable | Must |
| HU-11 Aviso visual de tarifa | Could |
| HU-12 Corrección retroactiva | Won't |

## 4. Fuera de alcance

- Cambiar el modelo de códigos del carrito: el carrito sigue con su código `CT…` (decisión del dueño, opción A).
- Cambiar las definiciones de las reglas de volumen, sus toggles o su exclusión mutua (ADR 012, D-1 a D-4).
- Cambiar la asignación de niveles a clientes o la gestión de ofertas por producto en el backoffice. Solo se añade la política global de HU-13.
- Políticas de ofertas por producto, categoría o nivel de cliente: la política es global.
- Corregir, identificar o compensar pedidos ya cobrados antes del despliegue (HU-12).
- Indicar la tarifa o el nivel del cliente en el mensaje al asesor.
- Rediseño visual del carrito o del checkout.
- Endurecimiento de la lectura de carritos sin token (hallazgo C-2 del ADR 012).
- Tienda MVC antigua (jQuery), salvo que comparta el cálculo de precio del servidor y herede el comportamiento.

## 5. Métricas de éxito

- M-1. 0 líneas de carrito con sesión de nivel N (2 a 4) cuyo precio guardado sea distinto del precio esperado (precioFinal de R-6 o, si se cumple una regla, MIN con la regla de volumen activa), medido con una consulta de auditoría diaria durante 14 días después del despliegue.
- M-2. 100 % de los pedidos pagados (tarjeta y contra entrega) y de los pedidos de WhatsApp creados con sesión cuyo precio unitario coincide con el precio esperado, en los 30 días posteriores al despliegue.
- M-3. Diferencia de RD$0,00 entre el total mostrado en el resumen y el monto cobrado en el 100 % de los pagos con tarjeta.
- M-4. 0 líneas de carrito de invitado con un precio distinto de PRECIO1 sin una regla de volumen cumplida ni una oferta vigente aplicable según la política.
- M-5. 0 reclamos de clientes por "precio del carrito distinto al del catálogo" en los 30 días posteriores al despliegue. No hay línea base: se mide desde el despliegue.
- M-6. Tras iniciar sesión, el 100 % de las líneas muestran el precio de nivel en un máximo de 2 s (umbral ya aceptado por el dueño en el ADR 011, P-10).
- M-7. Para cada una de las 3 políticas, los 6 casos de la tabla de HU-13 dan el precio esperado en la tarjeta, el carrito, WhatsApp y el checkout (100 % de los casos de la matriz de QA en verde).
- M-8. Tras cambiar la política en el admin, el 100 % de los carritos abiertos reflejan la nueva política la siguiente vez que se abren.

## 6. Supuestos adoptados (modo continuo)

- S-01. "Sesión iniciada" significa una sesión autenticada y vigente verificada por el servidor en la petición. Un dato del navegador no basta para obtener un precio de nivel.
- S-02. Un cliente sin nivel asignado, o con un nivel no reconocido, recibe PRECIO1.
- S-03. Oferta vigente: se aplica la política configurada en HU-13 (por defecto la (a)), igual en todos los puntos de venta. Esto sustituye el supuesto anterior de paridad con el comportamiento actual de la tarjeta.
- S-04. En el flujo WhatsApp, el nivel aplicado al compartir y al reenviar es el de la sesión autenticada en ese momento. Si otra cuenta reenvía desde un enlace, para ese pedido es el comprador y se usa su nivel; no se considera abuso. Si la sesión caducó, se avisa antes de reenviar (HU-10) en lugar de reenviar en silencio a PRECIO1.
- S-05. Al cerrar sesión, el carrito se conserva en el dispositivo a PRECIO1 (no se vacía).
- S-06. Los pedidos ya pagados o registrados no se recalculan al cambiar la sesión, la oferta, el nivel o la política. Los carritos abiertos, incluidos los pedidos de WhatsApp sin pedido vinculado, reciben el mismo tratamiento que ante un cambio de toggle de volumen (ADR 012 §3.1.4.6).
- S-07. Los textos nuevos tienen versión en español e inglés, como el resto del sitio.
- S-08. Si la política de ofertas no se puede leer o tiene un valor no reconocido, la tienda aplica la política (a), que es el valor por defecto.
- S-09. `[Seguro]` La política (a) por defecto cambia el comportamiento actual del servidor, que equivale a la (b). Tras el despliegue, un cliente de nivel 2 a 4 con un precio de nivel mayor que la oferta pagará la oferta. Este efecto lo ha aceptado el dueño al elegir (a) como valor por defecto.

## 7. Preguntas abiertas (todas resueltas)

| ID | Pregunta | Resolución |
|---|---|---|
| P-01 | Con oferta vigente y un cliente de nivel 2 a 4, ¿qué prevalece? | **Decidida por el dueño:** política configurable con 3 opciones, por defecto la (a). Ver R-6, HU-08 y HU-13. |
| P-02 | Si otra cuenta reenvía un enlace `/c/`, ¿con qué nivel se calcula? | **Resuelta (supuesto del orquestador):** con el nivel de la sesión que comparte o reenvía. Quien reenvía es el comprador de ese pedido; no se considera abuso (S-04, HU-09). |
| P-03 | Al cerrar sesión, ¿se vacía el carrito o se conserva a PRECIO1? | **Resuelta:** se conserva a PRECIO1 (S-05, HU-05). |
| P-04 | ¿Hay pedidos ya cobrados de más que deban compensarse? | **Resuelta:** fuera de alcance (HU-12, Won't). |
| P-05 | ¿Producción tiene la función de precio corregida para invitados? | **Resuelta como nota de despliegue:** aplicar en producción la migración `2026-10-25_precio_cliente_tienda_invitado_precio1` **antes** de desplegar esta feature. |
| P-06 | ¿Hay una línea base de reclamos para M-5? | **Resuelta:** no hay línea base; M-5 se mide desde el despliegue. |
| P-07 | ¿El mensaje al asesor indica la tarifa del cliente? | **Resuelta:** no (HU-09 y "Fuera de alcance"). |

## 8. Notas de despliegue

- Aplicar en producción la migración `2026-10-25_precio_cliente_tienda_invitado_precio1` antes de esta feature (P-05).
- Al desplegar, la política de ofertas vale (a) y los carritos abiertos se recalculan con ella (S-09).

Spec lista para aprobación del dueño.

Proyecto: [[KOC]]

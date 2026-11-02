---
tags: [kelor, spec]
tipo: spec
proyecto: "Kelor Original Clothing"
estado: pendiente de aprobación (revisión 3 con decisiones del dueño)
fecha: 2026-10-29
---

# Spec: identidad del cliente por CODIGO = teléfono, con filas anuladas o duplicadas (WhatsApp, registro, OTP y login)

Proyecto: [[GeboArt.Dev/Proyectos/Kelor Original Clothing/KOC|KOC]] · Origen: [[GeboArt.Dev/Proyectos/Kelor Original Clothing/Pendientes|Pendientes]] (sección "Bloqueo en el flujo CONTINUAR POR WHATSAPP con cliente existen")

Relacionadas: [[GeboArt.Dev/Proyectos/Kelor Original Clothing/Specs/Spec - carrito-checkout-whatsapp|Spec - carrito-checkout-whatsapp]], [[GeboArt.Dev/Proyectos/Kelor Original Clothing/Specs/Spec - checkout-registro-cliente-existente-estado|Spec - checkout-registro-cliente-existente-estado]], [[GeboArt.Dev/Proyectos/Kelor Original Clothing/Fixes/Fix - registro-web-cliente-duplicado|Fix - registro-web-cliente-duplicado]], [[GeboArt.Dev/Proyectos/Kelor Original Clothing/Aprendizajes/Aprendizaje - deteccion de cliente existente|Aprendizaje - deteccion de cliente existente]].

## Diagnóstico y calibración epistémica

Un cliente activo y legítimo no puede enviar su pedido por WhatsApp. El sistema decide su identidad con la fila más reciente que coincide por correo, celular o contacto, y esa fila es un duplicado ANULADO. No usa la fila cuyo CODIGO es su teléfono, que según la regla de Kelor es la que identifica al cliente.

- `[Seguro]` Regla de negocio de Kelor (dueño, 2026-10-29): el CODIGO del cliente es su número de teléfono, aunque CELULAR y CONTACTO tengan el mismo valor. La existencia del cliente debe validarse por el CODIGO en los 4 flujos.
- `[Seguro]` Para el dueño, "ANULADO" es un cliente que no está en uso o que está dado de baja.
- `[Seguro]` Filas reales del caso 8097053899 que pegó el dueño:
  - CODIGO_ID 15379: CODIGO 17, NOMBRE ANULADO, CORREO kelvinsax2031@gmail.com, CELULAR 8097053899, ACTIVO 0.
  - CODIGO_ID 15653: CODIGO 17, NOMBRE y CORREO ANULADO, CELULAR vacío; el teléfono está en CONTACTO o en RNC (falta confirmarlo en la BD), ACTIVO 0.
  - La ficha activa tiene CODIGO 8097053899 y CORREO `,.`.
- `[Probable]` Los números 201, 220 y 454 de la primera captura son números de fila de la consulta, no CODIGO_ID. La spec usa como referencia "la ficha con CODIGO 8097053899".
- `[Seguro]` (investigación del orquestador) Hoy hay dos bloqueos seguidos en WhatsApp:
  1. "Cuenta restringida", porque toma la fila más reciente que coincide y esa fila está ANULADA.
  2. "El correo o el teléfono ya están asociados a otro cliente", porque la ficha activa no tiene correo válido.
- `[Seguro]` La regla de cuenta restringida se comparte con el registro web, el OTP y el login.
- `[Probable]` Con la regla nueva, el sitio exacto de CONTACTO o RNC donde está el teléfono en la fila 15653 deja de influir. Esa fila tiene CODIGO 17, así que no identifica a nadie por ese teléfono.
- `[Probable]` Las comprobaciones actuales contra duplicados del alta web comparan el celular y el correo con todas las filas. Podrían impedir el alta normal que exige D-13 cuando el teléfono solo aparece en filas ANULADO. El criterio de HU-09 obliga a que el alta se complete.
- `[Especulando]` Puede haber clientes activos cuyo CODIGO no es un teléfono de 10 dígitos (códigos antiguos). D-11 los protege: conservan el comportamiento actual, y una consulta previa al ADR dará la cifra.

## 1. Objetivo

Resolver la identidad del cliente por la ficha cuyo CODIGO es el teléfono escrito, en los 4 flujos: pedido por WhatsApp, registro web / "He comprado antes en KELOR", OTP y login.
- Las filas cuyo CODIGO no es ese teléfono, como las ANULADO con CODIGO 17, no bloquean ni cuentan como coincidencia.
- La ficha dada de baja sigue bloqueada.

Beneficiarios: los clientes con historial duplicado, que hoy no pueden comprar ni registrarse, y el negocio, que recupera esos pedidos sin abrir una puerta a cuentas dadas de baja.

## 2. Definiciones (según las decisiones del dueño)

- **Teléfono válido**: exactamente 10 dígitos, sin espacios, guiones, paréntesis ni prefijo (D-07).
- **Ficha del teléfono T**: la fila de CLIENTE con CODIGO = T. Es la única que representa al cliente de ese teléfono (D-01).
- **Fila no identitaria para T**: cualquier fila con CODIGO distinto de T, aunque su CELULAR, CONTACTO, RNC o CORREO coincidan. Por ejemplo, las ANULADO con CODIGO 17. No bloquea ni cuenta como coincidencia para T (D-01).
- **Baja real**: la ficha del teléfono T cuando está inactiva o marcada como ANULADO en NOMBRE o CORREO (D-01).
- **Correo válido de la ficha**: tiene formato de correo, con texto, "@" y dominio. Un correo vacío, `,.`, sin "@" o sin dominio cuenta como "sin correo" (D-02).
- **Marca para validación del asesor** (solo en el pedido por WhatsApp): el pedido se envía, pero queda señalado para que un asesor confirme la identidad, y no se crea ficha (D-05, D-13).
- **Cliente con CODIGO no telefónico**: cliente activo cuyo CODIGO no es un teléfono de 10 dígitos. En esta iteración conserva el comportamiento actual en los 4 flujos (D-11).

## 3. Historias de usuario y prioridad MoSCoW

| ID | Historia | Prioridad |
|---|---|---|
| HU-01 | Como cliente con ficha activa cuyo CODIGO es mi teléfono, quiero enviar mi pedido por WhatsApp aunque existan filas ANULADO o duplicadas con mi celular o mi correo, para no quedar bloqueado por registros que no me representan. | Must |
| HU-02 | Como cliente cuya ficha no tiene correo válido, quiero que me identifiquen solo por mi teléfono, para enviar mi pedido aunque la ficha no tenga mi correo. | Must |
| HU-03 | Como cliente que escribe un correo que solo aparece en filas no identitarias, quiero que ese correo no se trate como "de otro cliente", para no recibir un conflicto falso. | Must |
| HU-04 | Como negocio, quiero que la ficha dada de baja (inactiva o ANULADO con CODIGO = teléfono) siga bloqueada con el mensaje de cuenta restringida, para no dejar comprar a cuentas dadas de baja. | Must |
| HU-05 | Como persona que envía un pedido por WhatsApp con un teléfono sin ficha (CODIGO = teléfono) que aparece en filas no identitarias, quiero poder enviar mi pedido, para que un asesor confirme mi identidad sin que se cree una ficha automáticamente. | Must |
| HU-06 | Como cliente cuyo teléfono aparece como CELULAR en varias filas activas, quiero que mi pedido se asocie siempre a la ficha con CODIGO = mi teléfono, para que el asesor no lo reciba a nombre de otra persona. | Must |
| HU-07 | Como negocio, quiero que si la ficha del teléfono tiene un correo válido distinto del escrito, no se trate a la persona como ese cliente y se mantenga el mensaje de conflicto actual, para que nadie use un teléfono ajeno. | Must |
| HU-08 | Como asesor, quiero ver el correo que escribió el cliente cuando su ficha no tenía correo válido, y ver qué pedidos llegan marcados para validación, para confirmar la identidad antes de actualizar datos. | Should |
| HU-09 | Como cliente, quiero que el registro web, "He comprado antes en KELOR", el OTP y el login usen la misma regla de identidad por CODIGO = teléfono, para no estar bloqueado en un canal y habilitado en otro, ni bloqueado al registrarme por filas que no me representan. | Must |
| HU-10 | Como cliente que escribe su teléfono, quiero que el campo solo acepte 10 dígitos, para que mi teléfono coincida con mi CODIGO. | Must |
| HU-11 | Como negocio, quiero consolidar o limpiar automáticamente los duplicados en la base de datos. | Won't (esta iteración) |

## 4. Criterios de aceptación (Gherkin)

Salvo que se indique otra cosa, los escenarios de HU-01 a HU-08 son del flujo "Enviar pedido por WhatsApp" sin sesión, con retiro en tienda.

### HU-01: ficha activa y filas ANULADO o duplicadas
```gherkin
Escenario: Caso real 8097053899
  Dado la ficha activa con CODIGO "8097053899" y CORREO ",."
  Y la fila 15379 (CODIGO "17", NOMBRE "ANULADO", CORREO "kelvinsax2031@gmail.com", CELULAR "8097053899", ACTIVO 0)
  Y la fila 15653 (CODIGO "17", NOMBRE "ANULADO", CORREO "ANULADO", con "8097053899" en CONTACTO o RNC, ACTIVO 0)
  Cuando el cliente envía el pedido con teléfono "8097053899" y correo "kelvinsax2031@gmail.com"
  Entonces el pedido se registra y se muestra el comprobante de WhatsApp
  Y el pedido queda asociado a la ficha con CODIGO "8097053899"
  Y no se muestra el mensaje de cuenta restringida
  Y no se muestra el mensaje "El correo o el teléfono ya están asociados a otro cliente…"
  Y no se crea ninguna fila nueva en CLIENTE

Escenario: Filas no identitarias más recientes que la ficha
  Dado una ficha activa con CODIGO = T y correo válido C
  Y N filas (N = 1, 2 y 5) con CODIGO distinto de T y CELULAR, CONTACTO o CORREO iguales a T o C, creadas después de la ficha
  Cuando el cliente envía el pedido con teléfono T y correo C
  Entonces el pedido se registra asociado a la ficha, con el mismo resultado para N = 1, 2 y 5

Escenario: No se modifican las filas no identitarias
  Dado el caso real 8097053899
  Cuando el pedido se registra
  Entonces las filas 15379 y 15653 conservan sin cambios su ACTIVO, NOMBRE, CORREO, CELULAR y CONTACTO
```

### HU-02: ficha sin correo válido
```gherkin
Escenario: Se identifica al cliente solo por el teléfono
  Dado una ficha activa con CODIGO = T y CORREO = <correo_ficha>
  Cuando el cliente envía el pedido con teléfono T y cualquier correo con formato válido
  Entonces el pedido se registra asociado a la ficha
  Y la ficha conserva su CORREO sin cambios (D-12)

  Ejemplos:
    | correo_ficha     |
    | (vacío)          |
    | ,.               |
    | sin-arroba       |
    | nombre@          |

Escenario: Ficha con correo válido igual al escrito (sin regresión)
  Dado una ficha activa con CODIGO = T y CORREO "cliente@dominio.com"
  Cuando el cliente envía el pedido con teléfono T y correo "cliente@dominio.com"
  Entonces el pedido se registra asociado a la ficha, igual que antes de este cambio
```

### HU-03: correo que solo aparece en filas no identitarias
```gherkin
Escenario: El correo solo aparece en filas ANULADO con CODIGO distinto del teléfono
  Dado un correo C que solo aparece en filas con CODIGO distinto de T
  Y una ficha activa con CODIGO = T sin correo válido
  Cuando el cliente envía el pedido con teléfono T y correo C
  Entonces el pedido se registra asociado a la ficha
  Y no se responde que el correo está asociado a otro cliente
  Y no se muestra el mensaje de cuenta restringida
```

### HU-04: ficha dada de baja
```gherkin
Escenario: La ficha del teléfono está dada de baja
  Dado una ficha con CODIGO = T que está <estado_ficha>
  Cuando alguien envía el pedido con teléfono T y cualquier correo
  Entonces se muestra el mensaje de cuenta restringida que existe hoy
  Y no se registra el pedido
  Y no se crea ninguna fila en CLIENTE

  Ejemplos:
    | estado_ficha                          |
    | inactiva                              |
    | activa con NOMBRE "ANULADO"           |
    | activa con CORREO "ANULADO"           |

Escenario: Las filas de otros CODIGO no desbloquean una baja
  Dado una ficha con CODIGO = T dada de baja
  Y otra fila activa con CODIGO distinto y CELULAR = T
  Cuando alguien envía el pedido con teléfono T
  Entonces se muestra el mensaje de cuenta restringida y no se registra el pedido
```

### HU-05: pedido por WhatsApp con teléfono sin ficha que aparece en filas no identitarias
```gherkin
Escenario: Teléfono solo en filas ANULADO o con otro CODIGO
  Dado que no existe ninguna fila con CODIGO = T
  Y que T aparece como CELULAR o CONTACTO en 1 o más filas con CODIGO distinto (activas o inactivas)
  Cuando la persona envía el pedido por WhatsApp con teléfono T
  Entonces el pedido se registra y se muestra el comprobante igual que en un envío normal
  Y el pedido queda marcado para validación del asesor
  Y no se crea ninguna fila en CLIENTE
  Y no se reactiva ni se modifica ninguna fila existente
  Y no se muestra el mensaje de cuenta restringida
```
Esta regla aplica solo al pedido por WhatsApp. En el registro web y en "He comprado antes" se sigue el alta normal (HU-09, D-13).

### HU-06: varias filas activas con el mismo teléfono
```gherkin
Escenario: Una de ellas es la ficha del teléfono
  Dado una ficha activa con CODIGO = T
  Y 1 o más filas activas con CODIGO distinto y CELULAR = T
  Cuando el cliente envía el pedido con teléfono T
  Entonces el pedido queda asociado a la ficha con CODIGO = T en 10 de 10 envíos repetidos

Escenario: Ninguna es la ficha del teléfono
  Dado 2 o más filas activas con CELULAR = T y ninguna con CODIGO = T
  Cuando el cliente envía el pedido con teléfono T
  Entonces se aplica HU-05: el pedido se envía marcado para validación del asesor, sin crear ficha
```

### HU-07: correo válido distinto del de la ficha (no es el cliente real)
```gherkin
Escenario: La ficha tiene otro correo válido
  Dado una ficha activa con CODIGO = T y CORREO válido "real@dominio.com"
  Cuando alguien envía el pedido con teléfono T y correo "otro@dominio.com"
  Entonces se muestra el mensaje "El correo o el teléfono ya están asociados a otro cliente…", con el mismo texto de hoy
  Y no se registra el pedido
  Y la ficha no se modifica

Escenario: Cliente nuevo sin coincidencias (sin regresión)
  Dado que T no aparece en ninguna fila y el correo tampoco
  Cuando la persona envía el pedido
  Entonces el flujo de cliente nuevo funciona igual que antes de este cambio
```

### HU-08: información para el asesor
```gherkin
Escenario: Ficha sin correo válido
  Dado un pedido de HU-02 asociado a una ficha sin correo válido
  Cuando el asesor abre el pedido o el enlace del carrito compartido
  Entonces ve el correo que escribió el cliente
  Y ve que la ficha no tenía correo válido

Escenario: Pedido marcado para validación
  Dado un pedido de HU-05 o del segundo escenario de HU-06
  Cuando el asesor abre el pedido
  Entonces ve que está marcado para validación de identidad
  Y ve el teléfono, el nombre y el correo escritos por el cliente
  Y el cliente ve el mismo comprobante que en un envío normal (D-09)
```

### HU-09: la misma regla en los 4 flujos
```gherkin
Escenario: Paridad en el caso real
  Dado el caso real 8097053899
  Cuando el cliente usa <flujo> con teléfono "8097053899"
  Entonces no recibe el mensaje de cuenta restringida por las filas 15379 ni 15653
  Y el resultado sigue las reglas propias de ese flujo (OTP, validación de asesor o inicio de sesión) aplicadas a la ficha con CODIGO "8097053899"

  Ejemplos:
    | flujo                          |
    | registro web                   |
    | "He comprado antes en KELOR"   |
    | verificación OTP               |
    | inicio de sesión               |

Escenario: Baja real en los 4 flujos
  Dado una ficha con CODIGO = T dada de baja
  Cuando alguien usa cualquiera de los 4 flujos con el teléfono T
  Entonces recibe el mensaje de cuenta restringida en los 4

Escenario: Registro con un teléfono que solo aparece en filas ANULADO
  Dado que no existe ninguna fila con CODIGO = T
  Y que T solo aparece como CELULAR o CONTACTO en filas ANULADO con CODIGO distinto (por ejemplo, CODIGO "17")
  Cuando la persona se registra en <flujo_alta> con teléfono T y un correo que no pertenece a ninguna ficha
  Entonces el alta se completa igual que la de un cliente nuevo de hoy
  Y no recibe el mensaje de cuenta restringida
  Y no recibe "El correo o el teléfono ya están asociados a otro cliente…"
  Y no se le pide validación de asesor
  Y las filas ANULADO no se modifican

  Ejemplos:
    | flujo_alta                     |
    | registro web                   |
    | "He comprado antes en KELOR"   |

Escenario: Registro con un teléfono que aparece en filas activas con otro CODIGO
  Dado que no existe ninguna fila con CODIGO = T
  Y que T aparece como CELULAR en 1 o más filas activas con CODIGO distinto
  Cuando la persona se registra en el registro web con teléfono T
  Entonces esas filas se ignoran para decidir si existe y el alta sigue el proceso normal de cliente nuevo de hoy (D-13)

Escenario: Cliente activo con CODIGO no telefónico (sin regresión)
  Dado un cliente activo cuyo CODIGO no es un teléfono de 10 dígitos
  Cuando usa cualquiera de los 4 flujos
  Entonces obtiene el mismo resultado que antes de este cambio (D-11)
```

### HU-10: el teléfono solo admite 10 dígitos
```gherkin
Escenario: Formatos rechazados
  Dado el campo de teléfono de cualquiera de los 4 flujos
  Cuando la persona escribe <entrada>
  Entonces no puede continuar y se le indica que escriba 10 dígitos sin espacios ni símbolos

  Ejemplos:
    | entrada          |
    | 809-705-3899     |
    | (809) 705 3899   |
    | +18097053899     |
    | 18097053899      |
    | 809705389        |

Escenario: Formato aceptado
  Cuando la persona escribe "8097053899"
  Entonces el teléfono se acepta y se compara con el CODIGO exactamente con esos 10 dígitos
```

## 5. Datos que quedan en el pedido y en el cliente

- `[Seguro]` (D-03) Si la ficha tiene un correo válido distinto del escrito, no hay pedido y la ficha no cambia (HU-07).
- `[Seguro]` (D-05) En el pedido por WhatsApp sin ficha, el pedido se envía marcado para el asesor y no se crea ficha (HU-05).
- `[Seguro]` (D-12) Si la ficha no tiene correo válido, el correo escrito no se guarda automáticamente en ella. Queda como dato de contacto del pedido, visible para el asesor (HU-08), y el asesor actualiza la ficha tras validarlo.
- `[Seguro]` (D-13) En el registro web y en "He comprado antes", un teléfono sin ficha da lugar al alta normal de un cliente nuevo, igual que hoy.

## 6. Fuera de alcance

- Limpiar, consolidar o fusionar duplicados en la base de datos, y reasignar pedidos, puntos o nivel de precio de filas ANULADO a la ficha (HU-11).
- Reactivar o modificar filas ANULADO o inactivas.
- Normalizar los CODIGO que no son un teléfono de 10 dígitos. Si la consulta de D-11 encuentra alguno, se abre un pendiente aparte.
- Cambiar el texto del mensaje de cuenta restringida o del de conflicto.
- Cambiar el proceso del administrador para dar de baja o anular clientes.
- Cambiar el correo o el teléfono de una cuenta web (pendiente aparte en [[GeboArt.Dev/Proyectos/Kelor Original Clothing/Pendientes|Pendientes]], sección "Calidad").
- Limitar la frecuencia de envíos y la enumeración de clientes (pendiente aparte en "Registro de clientes").
- Checkout web con tarjeta o contra entrega, salvo no romperlo.

## 7. Métricas de éxito

- El caso real 8097053899 completa los 4 flujos de HU-09 en el entorno de pruebas: 4 de 4. El de WhatsApp termina con el pedido enviado.
- 100 % de los escenarios de HU-01 a HU-10 en verde en la suite automatizada y en la validación de QA.
- Ficha dada de baja bloqueada en los 3 casos de HU-04 y en los 4 flujos: 12 de 12.
- Con un teléfono que solo aparece en filas ANULADO, el alta se completa en 2 de 2 flujos de alta, con 0 bloqueos.
- En la matriz de QA de pedidos por WhatsApp: 0 filas nuevas en CLIENTE y 0 filas existentes modificadas (conteo antes y después). En la matriz de alta solo se crea 1 fila por alta y 0 filas existentes cambian.
- Línea base, con consultas de solo lectura en producción:
  - (a) antes del despliegue: número de fichas activas con CODIGO = teléfono que tienen al menos una fila con otro CODIGO y el mismo CELULAR, CONTACTO o CORREO;
  - (b) antes del ADR: número de clientes activos cuyo CODIGO no es un teléfono de 10 dígitos (D-11).
- Los asesores cuentan los reportes de "cuenta restringida" durante 30 días tras el despliegue. Meta: 0 reportes de clientes de la población (a) (D-08).

## 8. Decisiones del dueño (2026-10-29)

### Primera ronda
- **D-01 (P-01): baja real y filas ANULADO.**
  - Respuesta del dueño: "ANULADO" es un cliente que no está en uso o que está dado de baja. El CODIGO debe contener el teléfono del cliente, aunque CELULAR y CONTACTO tengan el mismo valor, y hay que usarlo para validar la existencia del cliente en los 4 flujos.
  - Interpretación del orquestador, recogida en la spec: la identidad se resuelve por la fila con CODIGO = teléfono. Las filas con otro CODIGO (por ejemplo, ANULADO con CODIGO 17) no bloquean ni cuentan como coincidencia. Baja real = la fila con CODIGO = teléfono que está inactiva o marcada ANULADO.
- **D-02 (P-02): correo inservible.** Propuesta del orquestador, **aprobada por el dueño tal cual** en la segunda ronda: un correo de la ficha sin formato válido (vacío, `,.`, sin "@" o sin dominio) se trata como "sin correo", y el cliente se identifica solo por el teléfono.
- **D-03 (P-03): correo escrito distinto.**
  - Respuesta del dueño: "Si no coincide simplemente no es el cliente real".
  - Si la ficha tiene un correo válido distinto del escrito, se mantiene el bloqueo de conflicto actual, con los mismos textos (HU-07).
  - Si la ficha no tiene correo válido, el cliente pasa por el teléfono (HU-02).
- **D-04 (P-04): alcance.** Los 4 flujos: WhatsApp, registro web / "He comprado antes en KELOR", OTP y login. HU-09 es Must.
- **D-05 (P-05): teléfono sin ficha en el pedido por WhatsApp.** De acuerdo con la recomendación: dejar enviar el pedido, marcarlo para validación del asesor y no crear ficha. Aplica solo a WhatsApp (D-13).
- **D-06 (P-06): varias filas activas.** *Interpretación del orquestador a partir de D-01.* Gana la fila con CODIGO = teléfono. Si ninguna fila activa tiene CODIGO = teléfono, se aplica D-05.
- **D-07 (P-07): formato del teléfono.** Solo se permiten números: 10 dígitos, sin separadores.
- **D-08 (P-08): medición.** De acuerdo con la recomendación: los asesores cuentan los reportes 30 días tras el despliegue, y la línea base es la consulta de la población afectada.
- **D-09 (P-09): aviso al cliente.** De acuerdo con la recomendación: el comprobante no cambia cuando el pedido queda marcado para el asesor; el asesor lo gestiona por WhatsApp.

### Segunda ronda
- **D-11 (P-11): clientes con CODIGO no telefónico.** De acuerdo con la recomendación:
  - Antes del ADR se hace una consulta de solo lectura que cuenta los clientes activos cuyo CODIGO no es un teléfono de 10 dígitos.
  - Si hay alguno, conserva el comportamiento actual en esta iteración y se abre un pendiente para normalizar su CODIGO.
- **D-12 (P-12): correo de la ficha.** De acuerdo con la recomendación: el correo escrito no se guarda automáticamente en la ficha; lo actualiza el asesor tras validarlo.
- **D-13 (P-13): teléfono sin ficha en el registro.** El dueño **rechaza la recomendación del PO** (validación del asesor) y adopta la del orquestador:
  - En el registro web y en "He comprado antes", un teléfono sin ficha con CODIGO = teléfono es un cliente nuevo y sigue el alta normal de hoy.
  - La única diferencia con hoy es que las filas con otro CODIGO (por ejemplo, ANULADO con CODIGO 17) se ignoran para decidir si el cliente existe.
  - La validación del asesor sin crear ficha (D-05, HU-05) aplica solo al pedido por WhatsApp.

### Tercera ronda
- **D-10 (P-10): el correo escrito pertenece a otra ficha, con otro teléfono.** El dueño decide **bloquear**, como hoy, en el pedido por WhatsApp y en el alta de D-13:
  - Si la ficha dueña del correo (CODIGO = T1, distinto del teléfono escrito T2) está activa, se muestra el mensaje de conflicto actual.
  - Si esa ficha está dada de baja, se muestra el mensaje de cuenta restringida.
  - Las filas ANULADO con CODIGO no telefónico (como el 17) quedan fuera, porque no son la ficha de nadie.
  - *Ejemplo:* Ana tiene ficha con CODIGO 8091111111 y correo ana@x.com. Alguien escribe el teléfono 8292222222 y el correo ana@x.com → bloqueado.
- **D-11 (consulta):** se ejecuta en la BD de **desarrollo** (decisión del dueño), no en producción.
  - **Resultado (2026-10-29, `db_aa1fe7_kelordevelopment`, solo `SELECT`):**
    - Hay 3501 clientes activos. **100 tienen un CODIGO que no es un teléfono de 10 dígitos**, y 16 de ellos tienen clave web, así que les afecta el login.
    - Formatos de esos 100 CODIGO:
      - 11 dígitos (56; ej. `12645829964`);
      - 9 dígitos (12);
      - `+1…` (12) y `+44…` (5);
      - con paréntesis y guiones (3; ej. `(829) 979-6586`);
      - otros sueltos (`OFERTA`, `2345`, `001`, `1`, `85*4746745`…).
    - Según D-11, conservan el comportamiento actual en esta iteración, y queda abierto un pendiente para normalizarlos.
    - Línea base (a) en dev: **20 fichas activas con CODIGO = teléfono que tienen otra fila (otro CODIGO) con el mismo CELULAR, CONTACTO o CORREO.**
    - Caso real en dev: 15672 (CODIGO 8097053899, activo, correo `,.`) y 15379 (CODIGO 17, ANULADO, inactivo, kelvinsax2031@gmail.com, CELULAR 8097053899). En dev no aparece la 15653.

## 9. Preguntas abiertas

Ninguna.

**Spec APROBADA por el dueño (2026-10-29).**

---
Proyecto: [[GeboArt.Dev/Proyectos/Kelor Original Clothing/KOC|KOC]]

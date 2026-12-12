---
tipo: spec
proyecto: Smart Logic Solutions
feature: retiro-parcial-de-efectivo
estado: APROBADA
fecha: 2026-12-12
aprobada: 2026-12-12
solicitado-por: dueño (12/12/2026)
issue: pendiente
tags: [Smart Logic Solutions, spec]
---

# Spec - Retiro parcial de efectivo

Proyecto: [[Proyectos/Smart Logic Solutions/Inicio]] · Depende de: [[Specs/Spec - Modificar cierre de caja con autorizacion]] (#122) · Relacionado: #124

Estado: **APROBADA** por el dueño el 12/12/2026, con las decisiones de la sección 8 incorporadas (P3 cambia: un retiro mayor que el efectivo disponible se bloquea; P4: sin fondo de caja por ahora; resto aprobado según las recomendaciones).

Pedido literal del dueño: «Si durante el día en el negocio hay mucho efectivo, por seguridad física es lógico hacer un descargo de ese dinero. Podría ser hacer un cierre hasta ese momento y continuar.»

Base aceptada por el dueño: un **retiro parcial de efectivo** registrado y autorizado, no varios cierres por día. Varios cierres chocan con la regla de un solo cierre VÁLIDO por fecha del #122 (RN-1).

## 0. Contexto actual (lo que ya existe o existirá con el #122)

- [Seguro] Los mensajeros entregan el efectivo a la mañana siguiente. El cierre de un día toma las facturas RECIBIDAS ese día (fecha de recepción, #125).
- [Seguro] Con el #122 (se publica antes que esta funcionalidad): un solo cierre VÁLIDO por fecha, Rehacer o Anular con autorización y motivo, permisos «Cierre de caja» y «Autorizar cierres de caja», bloqueo de 5 intentos y 15 minutos, auditoría, datos frescos (RN-10), plazos (RN-5) y opciones de impresión (RN-17).
- [Seguro] Permisos al desplegar el #122: Stiven tiene «Cierre de caja»; Kelvin y GeboArt tienen «Cierre de caja» y «Autorizar cierres de caja».
- [Seguro] Hoy no existe en el sistema ningún registro de efectivo que sale de la caja durante el día, ni un fondo de caja inicial (cambio). Por decisión del dueño (P4), el fondo de caja no se incorpora por ahora.
- [Probable] Hoy, si se saca efectivo durante el día, el conteo del cierre muestra ese dinero como faltante, y con el #122 guardar un cierre con faltante exige autorización y observación.

## 1. Objetivo

Cuando se acumula mucho efectivo durante el día, la caja necesita sacar parte del dinero a un lugar seguro (caja fuerte, depósito bancario u oficina) sin cerrar el día. Esta funcionalidad registra cada retiro con autorización y comprobante firmado, impide retirar más efectivo del que hay disponible y descuenta los retiros en el cierre del día para que el dinero retirado no aparezca como faltante. Beneficiarios: el dueño y la administración (seguridad física y control del dinero) y el personal de caja (cuadra el cierre sin justificar faltantes falsos).

## 2. Actores y permisos

| Actor | Definición | Puede |
|---|---|---|
| Operador de cierre | Usuario interno activo con «Cierre de caja» (hoy: Stiven, Kelvin, GeboArt) | Ver los retiros, **solicitar** el registro o la anulación de un retiro (requiere autorizador), imprimir y reimprimir comprobantes |
| Supervisor de cierre | Usuario interno activo con «Autorizar cierres de caja» (hoy: Kelvin, GeboArt) | Todo lo anterior y **autorizar** retiros y anulaciones del mismo día, incluidos los suyos (P2 del #122) |
| Administrador | Usuario interno activo con permiso de panel administrativo | Autorizar como el supervisor; autorizar la anulación de retiros de 1 a 31 días atrás (RN-5 del #122); ver el aviso de anulaciones en la Torre de control |
| Sin acceso | Mensajeros, clientes, internos sin «Cierre de caja», usuarios inactivos, llamadas sin sesión | Nada: ni ver, ni registrar, anular o imprimir retiros, tampoco llamando al servidor directamente |

- Consecuencia: cuando Stiven registre un retiro, la autorización la da Kelvin, GeboArt o un administrador (igual que en el #122).
- «Quién entrega» y «quién recibe» son datos del retiro, distintos de quien ejecuta y quien autoriza (P2, P11).
- Ninguna autorización, ni siquiera de un administrador, permite un retiro mayor que el efectivo disponible (RR-6).

## 3. Reglas de negocio

- **RR-1 Retiro, no cierre.** Un retiro de efectivo no es un cierre: no cambia el número de cierres del día ni la regla de un solo cierre VÁLIDO por fecha (RN-1 del #122).
- **RR-2 Datos del retiro.** Cada retiro registra:
  - número correlativo único (no se reutiliza, tampoco si se anula);
  - fecha y hora puestas por el sistema en hora de República Dominicana (el usuario no puede escribirlas ni cambiarlas);
  - monto en RD$;
  - quién entrega: por defecto el usuario que registra el retiro, con opción de elegir otro usuario interno activo (P11);
  - quién recibe: un usuario interno activo elegido de una lista, o una persona externa (por ejemplo, el transportador de valores) con nombre completo y número de documento obligatorios (P2);
  - destino, elegido en cada retiro entre una lista fija: «Caja fuerte», «Depósito bancario» u «Oficina» (P1);
  - referencia opcional (por ejemplo, número de depósito);
  - motivo opcional (RR-5);
  - quién lo ejecutó y quién lo autorizó.
- **RR-3 Fecha del retiro = hoy (P7).** Un retiro siempre pertenece a la fecha de hoy (00:00 a 23:59, hora de República Dominicana, igual que el día del cierre en RN-14 del #122). No se registran retiros en fechas pasadas ni futuras; el servidor lo rechaza. Un retiro olvidado de un día anterior se refleja en el cierre de ese día como faltante autorizado con observación (RN-9 del #122) o con el rehecho de un administrador dentro de 31 días.
- **RR-4 Monto válido (P5).** El monto es obligatorio, numérico, mayor que RD$ 0.00 y con un máximo de 2 decimales. No hay mínimo ni máximo fijo; el único tope es el efectivo disponible (RR-6).
- **RR-5 Autorización y motivo (P10).** Registrar un retiro exige la autorización del modal del #122: usuario y contraseña de un autorizador válido (RN-6 del #122), con autorización propia si tiene la facultad (P2 del #122). Aplican el mismo bloqueo por intentos (RN-7 del #122, compartido con las autorizaciones de cierre) y el mismo mensaje genérico «Autorización no válida». El motivo es opcional en el registro de un retiro y obligatorio (al menos 10 caracteres sin contar espacios al inicio y al final) en toda anulación y en toda operación que rehace el cierre (RR-9).
- **RR-6 Tope: efectivo disponible (P3, decisión del dueño).** Decisión literal: «Si tengo 10,000 no debo poder retirar 15,000».
  - Efectivo disponible = efectivo de las facturas recibidas hoy hasta el instante del retiro − suma de los retiros VÁLIDOS ya registrados hoy.
  - Un retiro cuyo monto supera el efectivo disponible se **bloquea**: no se guarda y no existe opción de autorizarlo, para ningún usuario ni permiso.
  - Un retiro igual al efectivo disponible se permite.
  - El mensaje muestra el disponible: «El retiro supera el efectivo disponible. Disponible: RD$ X».
  - El servidor comprueba el tope en el mismo momento en que guarda el retiro, contando los retiros que otros usuarios guardan al mismo tiempo, de modo que la suma de retiros VÁLIDOS de un día nunca supere el efectivo recibido.
  - La pantalla muestra el efectivo disponible antes de pedir la autorización. Si el monto lo supera, no se pide la autorización y no se consume ningún intento del contador de RN-7.
  - [Probable] Como no existe fondo de caja (P4), el cambio inicial no se puede retirar con esta funcionalidad.
- **RR-7 Efecto en el cierre.** El efectivo esperado en el cierre del día = efectivo del sistema − suma de los retiros VÁLIDOS del día. La diferencia de efectivo = efectivo contado − efectivo esperado. Las transferencias no cambian (P6: solo efectivo). Los retiros ANULADOS no restan.
- **RR-8 Anulación.** Un retiro VÁLIDO se anula con autorización (RR-5) y motivo obligatorio; pasa a ANULADO, no se borra y queda en la auditoría. Alcance en el tiempo: retiros de hoy, supervisor o administrador; de 1 a 31 días atrás, solo administrador; más de 31 días, no se anulan (RN-5 del #122). Un retiro ANULADO no se puede anular de nuevo. Al anular un retiro, su monto vuelve al efectivo disponible del día.
- **RR-9 Cierre ya guardado (aprobada).** Si la fecha ya tiene un cierre VÁLIDO, no se pueden registrar ni anular retiros de esa fecha por separado. Solo se hace en la misma operación que rehace el cierre: «Registrar retiro y rehacer el cierre» o «Anular retiro y rehacer el cierre», con una sola autorización y el motivo del rehecho (RN-3, RN-4 y RN-5 del #122). El tope de RR-6 también se aplica en «Registrar retiro y rehacer el cierre». Si cualquier parte falla, no se guarda nada. Al rehacer, el cierre nuevo recalcula los retiros VÁLIDOS de la fecha.
- **RR-10 Retiros guardados con el cierre.** Al guardar un cierre se guardan con él la cantidad y el monto de los retiros VÁLIDOS de la fecha y la lista de sus números. Lo que se muestra de un cierre guardado es lo vigente al guardarlo; un cierre ANULADO conserva sus retiros originales.
- **RR-11 Datos frescos.** Si entre generar el cierre en pantalla y guardarlo se registra o se anula un retiro de esa fecha, el guardado se rechaza con «Los datos cambiaron desde que generó el cierre; vuelva a generarlo» (RN-10 del #122). Si al confirmar un retiro el cierre del día ya se guardó, el retiro se rechaza con «El cierre del día ya fue guardado por <usuario> a las HH:mm; para registrar un retiro, rehaga el cierre».
- **RR-12 Comprobante.** Cada retiro VÁLIDO tiene un comprobante de 80 mm con: número, fecha y hora, monto, destino, referencia, quién entrega, quién recibe (con documento si es externo), quién autorizó y dos líneas de firma, «ENTREGA» y «RECIBE». Las reimpresiones se marcan «COPIA»; las de un retiro ANULADO se marcan «ANULADO» con la fecha, la hora y el motivo de la anulación.
- **RR-13 Auditoría.** Se registran en la auditoría del #122 (RN-11): retiro registrado, retiro anulado, intento fallido, bloqueo, rechazo por concurrencia y acceso denegado, con ejecutor, autorizador, fecha y hora, monto y motivo. Intentos fallidos y bloqueos solo los ven los administradores (P12 del #122). Nada se borra ni se edita.
- **RR-14 Control en el servidor.** Todas las reglas de acceso, autorización, fecha, monto, tope de efectivo disponible y cierre guardado se aplican en el servidor, no solo en pantalla.
- **RR-15 Aviso de anulaciones (P9).** Toda anulación de un retiro genera un aviso visible para administradores en la Torre de control durante 24 horas. Los retiros registrados no generan aviso.

## 4. Historias de usuario, criterios de aceptación y prioridad

### HU-1 Registrar un retiro de efectivo con autorización — **Must**

Como operador de cierre, quiero registrar un retiro de efectivo durante el día con la autorización de un supervisor, para sacar dinero de la caja por seguridad sin cerrar el día.

```gherkin
Escenario: Retiro autorizado por otra persona
  Dado Stiven en Cierre de caja, hoy 12/12/2026 sin cierre VÁLIDO
  Y RD$ 60,000.00 de efectivo recibido hoy y 0 retiros (disponible RD$ 60,000.00)
  Cuando pulsa «Retiro de efectivo», escribe RD$ 40,000.00, entrega Stiven, recibe Kelvin, destino «Caja fuerte»
  Y Kelvin ingresa su usuario y contraseña válidos
  Entonces se guarda el retiro N.º 1 VÁLIDO con fecha 12/12/2026 y la hora de República Dominicana puesta por el sistema
  Y la auditoría registra «Retiro registrado», ejecutó Stiven, autorizó Kelvin, monto y hora
  Y se ofrece imprimir el comprobante

Escenario: Autorización propia del supervisor
  Dado Kelvin con «Autorizar cierres de caja»
  Cuando registra un retiro dentro del disponible y se autoriza con su propia contraseña
  Entonces se guarda y la auditoría registra ejecutó Kelvin y autorizó Kelvin

Escenario: Stiven no se autoriza a sí mismo
  Dado Stiven sin «Autorizar cierres de caja»
  Cuando registra un retiro con su propio usuario y contraseña como autorizador
  Entonces ve «Autorización no válida», no se guarda nada y el intento queda registrado

Escenario: Quién entrega por defecto (P11)
  Dado Stiven abre el formulario de retiro
  Entonces «Entrega» viene con Stiven y puede cambiarse por otro usuario interno activo

Escenario: Receptor externo (P2)
  Dado un retiro con destino «Depósito bancario» que recibe el transportador de valores
  Cuando elijo «Persona externa» y escribo nombre completo y número de documento
  Entonces se guarda con esos datos y el comprobante los muestra

Escenario: Destino de una lista fija (P1)
  Dado el formulario de retiro
  Entonces el destino se elige entre «Caja fuerte», «Depósito bancario» y «Oficina», sin texto libre

Escenario: Fecha y hora no editables
  Dado el formulario de retiro
  Entonces la fecha y la hora se muestran y no se pueden cambiar
  Y el servidor rechaza cualquier retiro con una fecha distinta de hoy

Escenario: Referencia y motivo opcionales
  Dado un retiro dentro del disponible con destino «Depósito bancario», sin número de depósito y sin motivo
  Cuando se autoriza
  Entonces se guarda con la referencia y el motivo vacíos
```

### HU-2 Contraseña incorrecta y bloqueo — **Must**

Como administrador, quiero que el retiro use la misma protección por intentos que los cierres, para que nadie adivine la contraseña de un supervisor.

```gherkin
Escenario: Contraseña incorrecta
  Dado el modal de autorización de un retiro
  Cuando se ingresa el usuario de Kelvin con una contraseña incorrecta
  Entonces se ve «Autorización no válida», no se guarda el retiro y el intento queda registrado

Escenario: Contador compartido con los cierres
  Dado 4 intentos fallidos consecutivos con Kelvin en autorizaciones de cierre
  Cuando el 5.º intento fallido ocurre en un retiro
  Entonces Kelvin queda bloqueado para autorizar cierres y retiros durante 15 minutos
  Y durante ese tiempo se rechaza aun con la contraseña correcta

Escenario: Autorizador inactivo o sin facultad
  Dado credenciales correctas de un usuario inactivo, o activo sin «Autorizar cierres de caja» ni panel administrativo
  Cuando autoriza un retiro
  Entonces se ve el mismo «Autorización no válida» y nada se guarda
```

### HU-3 Montos y datos inválidos — **Must**

Como supervisor, quiero que el sistema rechace montos y datos sin sentido, para que no queden retiros erróneos.

```gherkin
Esquema del escenario: Monto rechazado
  Dado el formulario de retiro
  Cuando el monto es <monto>
  Entonces no se guarda y se indica «Ingrese un monto mayor que RD$ 0.00 con hasta 2 decimales»
  Y el servidor también lo rechaza si se envía directamente

  Ejemplos:
    | monto      |
    | vacío      |
    | 0.00       |
    | -500.00    |
    | 100.555    |
    | abc        |

Escenario: Campos obligatorios
  Dado un retiro sin quién entrega, sin quién recibe o sin destino
  Cuando se intenta autorizar
  Entonces no se guarda y se indica el campo que falta

Escenario: Receptor externo incompleto
  Dado un retiro con «Persona externa» sin nombre completo o sin número de documento
  Cuando se intenta autorizar
  Entonces no se guarda y se indica el dato que falta
```

### HU-4 Bloqueo de un retiro mayor que el efectivo disponible — **Must** (redefinida por la decisión P3)

Como dueño, quiero que no se pueda retirar más efectivo del que hay disponible, para que el registro refleje solo dinero que realmente existe en la caja.

Decisión literal del dueño: «Si tengo 10,000 no debo poder retirar 15,000».

```gherkin
Escenario: Retiro mayor que el disponible
  Dado hoy RD$ 30,000.00 de efectivo recibido hasta este momento y un retiro VÁLIDO de RD$ 20,000.00
  Cuando registro un retiro de RD$ 15,000.00
  Entonces veo «El retiro supera el efectivo disponible. Disponible: RD$ 10,000.00»
  Y no se pide la autorización y no hay ninguna opción para autorizarlo
  Y no se guarda nada y no se suma ningún intento al contador de autorizaciones

Escenario: Ni siquiera un administrador puede autorizarlo
  Dado el mismo caso
  Cuando se envía el retiro de RD$ 15,000.00 al servidor directamente con credenciales válidas de un administrador
  Entonces el servidor lo rechaza con el mismo mensaje y el disponible RD$ 10,000.00

Escenario: Retiro igual al disponible
  Dado un efectivo disponible de RD$ 10,000.00
  Cuando registro RD$ 10,000.00 con autorización válida
  Entonces se guarda y el disponible queda en RD$ 0.00

Escenario: Un centavo por encima
  Dado un efectivo disponible de RD$ 10,000.00
  Cuando registro RD$ 10,000.01
  Entonces se bloquea con «Disponible: RD$ 10,000.00»

Escenario: Sin efectivo recibido
  Dado hoy sin facturas recibidas en efectivo hasta este momento
  Cuando registro cualquier monto mayor que RD$ 0.00
  Entonces se bloquea con «Disponible: RD$ 0.00»

Escenario: Disponible al instante del retiro
  Dado RD$ 10,000.00 recibidos hasta las 11:00 y RD$ 8,000.00 más recibidos a las 13:00
  Cuando registro a las 12:00 un retiro de RD$ 15,000.00
  Entonces se bloquea con «Disponible: RD$ 10,000.00»
  Cuando lo registro a las 13:30
  Entonces se permite, porque el disponible es RD$ 18,000.00

Escenario: Una anulación devuelve el disponible
  Dado un disponible de RD$ 0.00 tras un retiro VÁLIDO de RD$ 10,000.00
  Cuando ese retiro se anula con autorización y motivo
  Entonces el disponible vuelve a RD$ 10,000.00

Escenario: El disponible se muestra antes de autorizar
  Dado el formulario de retiro
  Entonces muestra «Efectivo disponible: RD$ X» calculado al abrirlo
  Y el servidor lo vuelve a calcular al guardar
```

### HU-5 Comprobante de 80 mm y reimpresión — **Must**

Como supervisor, quiero un comprobante firmado por quien entrega y quien recibe, para tener constancia física de cada salida de dinero.

```gherkin
Escenario: Imprimir el comprobante
  Dado el retiro N.º 1 recién guardado
  Cuando imprimo el comprobante
  Entonces el papel de 80 mm muestra número, fecha y hora, monto, destino, referencia, quién entrega, quién recibe (con documento si es externo), quién autorizó
  Y dos líneas de firma: «ENTREGA» y «RECIBE»

Escenario: Reimpresión
  Dado el retiro VÁLIDO N.º 1
  Cuando lo reimprimo desde la lista de retiros
  Entonces el comprobante sale con los mismos datos y la marca «COPIA»
  Y la reimpresión queda registrada (quién y cuándo)

Escenario: Reimprimir un anulado
  Dado el retiro ANULADO N.º 1
  Cuando lo reimprimo
  Entonces sale con la marca «ANULADO», la fecha y la hora de la anulación y el motivo

Escenario: Sin permiso
  Dado un usuario sin «Cierre de caja»
  Cuando intenta imprimir un comprobante, también llamando al servidor directamente
  Entonces se rechaza con acceso denegado
```

### HU-6 El cierre del día descuenta los retiros — **Must**

Como operador de cierre, quiero que el cierre compare lo contado con lo esperado menos lo retirado, para que el dinero retirado no aparezca como faltante.

```gherkin
Escenario: Cierre cuadrado con retiros
  Dado hoy efectivo del sistema RD$ 90,000.00
  Y los retiros VÁLIDOS N.º 1 (10:15, RD$ 40,000.00) y N.º 2 (14:30, RD$ 30,000.00), cada uno dentro del disponible de su momento
  Cuando genero el cierre
  Entonces veo «Retiros del día: 2 — RD$ 70,000.00» con una línea por retiro (hora, número, monto)
  Y el efectivo esperado es RD$ 20,000.00
  Y si cuento RD$ 20,000.00 la diferencia de efectivo es 0.00 y se guarda sin autorización (RN-9 del #122)

Escenario: Faltante real después de los retiros
  Dado el mismo caso y efectivo contado RD$ 19,500.00
  Cuando guardo
  Entonces la diferencia es −500.00 y se aplica el faltante autorizado del #122 (autorización y observación)

Escenario: Retiros anulados no restan
  Dado un retiro VÁLIDO de RD$ 40,000.00 y uno ANULADO de RD$ 5,000.00
  Cuando genero el cierre
  Entonces «Retiros del día: 1 — RD$ 40,000.00» y el esperado solo descuenta RD$ 40,000.00

Escenario: Sin retiros
  Dado un día sin retiros VÁLIDOS
  Cuando genero el cierre
  Entonces veo «Retiros del día: 0 — RD$ 0.00» y el cálculo es igual al actual

Escenario: Transferencias sin cambios (P6)
  Dado un día con retiros de efectivo
  Entonces las transferencias esperadas y su diferencia no cambian
```

### HU-7 Retiro después de guardar el cierre — **Must**

Como supervisor, quiero que no se puedan añadir retiros a un día ya cerrado sin rehacer el cierre, para que el cierre guardado no quede descuadrado en silencio.

```gherkin
Escenario: Retiro rechazado con cierre guardado
  Dado el cierre VÁLIDO N.º 1240 de hoy
  Cuando pulso «Retiro de efectivo»
  Entonces veo «El cierre de hoy ya está guardado. Para registrar un retiro, rehaga el cierre con autorización»
  Y solo está disponible «Registrar retiro y rehacer el cierre»
  Y el servidor rechaza cualquier retiro suelto para esa fecha

Escenario: Registrar retiro y rehacer el cierre
  Dado el cierre VÁLIDO N.º 1240 de hoy sin retiros y un disponible de RD$ 30,000.00
  Cuando registro un retiro de RD$ 25,000.00 con «Registrar retiro y rehacer el cierre», ajusto lo contado, escribo el motivo del rehecho y un supervisor autoriza
  Entonces se guardan en la misma operación el retiro VÁLIDO y el cierre N.º 1241 «Reemplaza al N.º 1240» con «Retiros del día: 1 — RD$ 25,000.00»
  Y el N.º 1240 pasa a ANULADO «Reemplazado por N.º 1241» y conserva «Retiros del día: 0 — RD$ 0.00»
  Y si la autorización falla, no se guarda ni el retiro ni el cierre nuevo

Escenario: Rehacer con un retiro mayor que el disponible
  Dado el mismo cierre y un disponible de RD$ 30,000.00
  Cuando intento «Registrar retiro y rehacer el cierre» con RD$ 35,000.00
  Entonces se bloquea con «Disponible: RD$ 30,000.00» y no se guarda ni el retiro ni el cierre nuevo

Escenario: Cierre anulado sin reemplazo
  Dado que el único cierre de hoy fue «Anulado sin reemplazo»
  Cuando registro un retiro
  Entonces se comporta como un día sin cierre (HU-1)
```

### HU-8 Anular un retiro — **Must**

Como supervisor, quiero anular un retiro registrado por error con autorización y motivo, para corregirlo sin borrar el rastro.

```gherkin
Escenario: Anular un retiro de hoy sin cierre guardado
  Dado el retiro VÁLIDO N.º 2 de hoy y hoy sin cierre VÁLIDO
  Cuando pulso «Anular», escribo el motivo «Monto digitado con un cero de más» y un supervisor autoriza
  Entonces el N.º 2 pasa a ANULADO, no se borra y deja de restar en el cierre del día
  Y la auditoría registra ejecutor, autorizador, fecha y hora, monto y motivo

Escenario: Motivo insuficiente
  Dado la anulación de un retiro
  Cuando el motivo tiene menos de 10 caracteres sin contar espacios al inicio y al final
  Entonces no se anula y se indica «El motivo debe tener al menos 10 caracteres»

Escenario: Anular con cierre guardado
  Dado el retiro VÁLIDO N.º 2 de hoy y el cierre VÁLIDO N.º 1241 de hoy
  Cuando intento anular el retiro
  Entonces solo está disponible «Anular retiro y rehacer el cierre»
  Y al confirmarlo con autorización, el N.º 2 pasa a ANULADO y se crea un cierre nuevo que ya no lo resta

Escenario: Retiro de un día anterior
  Dado un retiro VÁLIDO del 10/12/2026 y hoy 12/12/2026
  Cuando se intenta anular con un supervisor que no es administrador
  Entonces se rechaza con «Autorización no válida»
  Cuando lo autoriza un administrador con motivo
  Entonces se anula, y si la fecha tiene cierre VÁLIDO se hace con «Anular retiro y rehacer el cierre»

Escenario: Más de 31 días
  Dado un retiro de hace 32 días
  Entonces la anulación no está disponible y el servidor la rechaza

Escenario: Ya anulado
  Dado un retiro ANULADO
  Cuando se intenta anular
  Entonces la acción no está disponible y el servidor la rechaza
```

### HU-9 Retiro en una fecha pasada — **Must** (P7)

Como administrador, quiero que los retiros solo se registren en la fecha de hoy, para que nadie altere el cuadre de días anteriores con retiros cargados después.

```gherkin
Escenario: Fecha pasada rechazada
  Dado hoy 12/12/2026
  Cuando se intenta registrar un retiro con fecha 11/12/2026, en pantalla o llamando al servidor directamente
  Entonces se rechaza con «Los retiros solo se registran con la fecha de hoy» y nada se guarda
  Y el intento queda en la auditoría

Escenario: Cambio de día
  Dado que el formulario de retiro se abrió a las 23:58 del 12/12/2026
  Cuando se confirma a las 00:01 del 13/12/2026 (hora de República Dominicana)
  Entonces el retiro queda con fecha 13/12/2026 y hora 00:01
  Y el disponible se calcula con el efectivo recibido el 13/12/2026
  [Probable: la fecha la fija el sistema al guardar, no al abrir el formulario]
```

### HU-10 Concurrencia entre retiros y cierre — **Must**

Como supervisor, quiero que retiros y cierres hechos al mismo tiempo no dejen el día descuadrado ni permitan retirar más de lo disponible, para que el cierre siempre refleje los retiros reales.

```gherkin
Escenario: Retiro registrado mientras se genera el cierre
  Dado que Stiven generó el cierre de hoy en pantalla con «Retiros del día: 1 — RD$ 40,000.00»
  Y antes de que lo guarde Kelvin registra el retiro N.º 2
  Cuando Stiven guarda el cierre
  Entonces se rechaza con «Los datos cambiaron desde que generó el cierre; vuelva a generarlo» y nada cambia

Escenario: Cierre guardado mientras se registra un retiro
  Dado que Kelvin tiene abierto el formulario de retiro
  Y Stiven guarda el cierre de hoy a las 18:05
  Cuando Kelvin confirma el retiro
  Entonces se rechaza con «El cierre del día ya fue guardado por Stiven a las 18:05; para registrar un retiro, rehaga el cierre»
  Y queda registrado como rechazo por concurrencia, no como intento fallido de contraseña

Escenario: Dos retiros a la vez que juntos superan el disponible (P3)
  Dado un efectivo disponible de RD$ 10,000.00
  Y dos usuarios que confirman al mismo tiempo un retiro de RD$ 6,000.00 cada uno, con autorización válida
  Entonces solo uno se guarda
  Y el otro se rechaza con «El retiro supera el efectivo disponible. Disponible: RD$ 4,000.00»
  Y la suma de retiros VÁLIDOS del día es RD$ 6,000.00, nunca RD$ 12,000.00

Escenario: Dos retiros a la vez dentro del disponible
  Dado un efectivo disponible de RD$ 10,000.00
  Y dos retiros simultáneos de RD$ 4,000.00
  Entonces ambos se guardan con números distintos y consecutivos y el disponible queda en RD$ 2,000.00

Escenario: Dos anulaciones del mismo retiro
  Dado dos usuarios que anulan el retiro N.º 2 al mismo tiempo
  Entonces solo una anulación se guarda y la otra se rechaza con «Este retiro ya fue anulado por <usuario> a las HH:mm»
```

### HU-11 Retiros en el Historial, el ticket del cierre y la Conciliación — **Must**

Como administrador, quiero ver los retiros en todos los lugares donde se lee el cierre, para cuadrar el dinero sin buscar papeles.

```gherkin
Escenario: Lista de retiros del día en Cierre de caja
  Dado hoy con retiros VÁLIDOS y ANULADOS
  Cuando abro la lista de retiros
  Entonces veo cada retiro con número, hora, monto, destino, entrega, recibe, autorizó y estado
  Y el total suma solo los VÁLIDOS
  Y veo el efectivo disponible actual

Escenario: Historial
  Dado un cierre guardado con 2 retiros por RD$ 70,000.00
  Cuando lo consulto en el Historial
  Entonces la fila muestra «Retiros: 2 — RD$ 70,000.00» y al abrirla se ven número, hora y monto de cada uno
  Y los valores son los guardados con el cierre (RR-10)

Escenario: Ticket del cierre con «Solo resumen»
  Dado el mismo cierre
  Cuando lo imprimo con «Solo resumen»
  Entonces el ticket muestra «Retiros del día: 2 — RD$ 70,000.00» con hora, número y monto de cada retiro
  Y el efectivo esperado ya descontado

Escenario: Ticket con «Resumen con detalle de facturas»
  Dado el mismo cierre
  Cuando lo imprimo con detalle
  Entonces además de lo anterior cada retiro muestra destino, referencia, entrega y recibe

Escenario: Conciliación de pagos
  Dado una fecha con cierre VÁLIDO y retiros VÁLIDOS por RD$ 70,000.00
  Cuando abro la Conciliación de esa fecha
  Entonces veo «Retiros: RD$ 70,000.00» y el resultado (cuadrado / faltante / sobrante) usa el efectivo esperado menos los retiros
  Y la diferencia coincide con la del cierre (0.00)

Escenario: Cierres anteriores a esta versión
  Dado un cierre guardado antes de esta versión
  Entonces muestra «Retiros del día: 0 — RD$ 0.00» y sus montos no cambian
```

### HU-12 Acceso restringido — **Must**

Como administrador, quiero que solo los usuarios con «Cierre de caja» vean y operen los retiros, para proteger los datos del dinero.

```gherkin
Escenario: Sin permiso
  Dado un mensajero, un cliente, un interno sin «Cierre de caja», un usuario inactivo o una llamada sin sesión
  Cuando intenta ver, registrar, anular o imprimir un retiro, también llamando al servidor directamente
  Entonces el 100 % de las llamadas se rechazan con acceso denegado y queda registrado el intento
```

### HU-13 Notas de versión — **Must** (regla del proyecto)

```gherkin
Escenario: Novedades
  Dado que la entrega cambia algo visible
  Entonces las novedades explican en lenguaje sencillo, con «Dónde:», el retiro de efectivo, el tope del efectivo disponible, su comprobante, la anulación y cómo se descuenta en el cierre
  Y el aviso se limita a usuarios Internos
```

### HU-14 Aviso de anulaciones de retiros en la Torre de control — **Should** (P9)

Como administrador, quiero enterarme cuando se anula un retiro, para revisarlo sin buscarlo.

```gherkin
Escenario: Aviso tras una anulación
  Dado que se anuló un retiro
  Cuando un administrador abre la Torre de control dentro de las 24 horas siguientes
  Entonces ve el aviso «Retiros de efectivo anulados: N» con enlace a la lista de retiros

Escenario: Retiros registrados no avisan
  Dado que hoy solo se registraron retiros, sin anulaciones
  Entonces la Torre de control no muestra aviso de retiros

Escenario: Vencimiento y alcance
  Dado que pasaron más de 24 horas desde la última anulación
  Entonces el aviso ya no se muestra
  Y un usuario que no es administrador nunca lo ve
```

### HU-15 Foto del comprobante de depósito — **Won't** (P8)

Como administrador, quiero adjuntar la foto del comprobante bancario a un retiro con destino «Depósito bancario», para probar que el dinero llegó al banco.

### HU-16 Fondo de caja inicial — **Won't** (P4, sin seguimiento)

Como operador de cierre, quiero registrar el fondo de caja (cambio) al empezar el día, para que el efectivo disponible y el cierre lo tengan en cuenta. El dueño decidió que no es necesario por ahora y no se abre issue.

## 5. Fuera de alcance

- Varios cierres por día o cierres parciales: se usa el retiro (RR-1).
- Autorizar un retiro mayor que el efectivo disponible: está bloqueado para todos (RR-6, P3).
- Fondo de caja inicial (HU-16, P4): fuera de alcance, sin issue ni seguimiento. Mientras no exista, el cambio inicial no se puede retirar con esta funcionalidad.
- Foto del comprobante de depósito (HU-15, P8).
- Retiros de transferencias u otros medios distintos del efectivo (P6).
- Registrar retiros en fechas pasadas o futuras (RR-3, P7).
- Montos mínimo o máximo fijos y un aviso de «efectivo acumulado alto» a partir de un umbral (P5): se puede evaluar en otra iteración si el dueño indica un monto.
- Modificar un retiro: un error se corrige anulándolo y registrando uno nuevo.
- Conciliación con el banco o seguimiento de que el depósito llegó a la cuenta.
- Detalle de facturas por cierre y cobros por mensajero (#124).
- Avisos por correo, WhatsApp o push, y avisos en la Torre de control por retiros registrados (P9).
- Cambiar los permisos, plazos, bloqueo o auditoría definidos en el #122: se reutilizan tal como están.

## 6. Métricas de éxito

- 0 días con suma de retiros VÁLIDOS mayor que el efectivo recibido ese día, y 0 retiros VÁLIDOS cuyo monto superara el efectivo disponible en el instante de su registro (verificable con consulta de solo lectura).
- 100 % de las pruebas de retiro mayor que el disponible bloqueadas, incluidas las hechas con credenciales de administrador y las enviadas directamente al servidor, con el mensaje que muestra el disponible correcto (diferencia 0.00).
- 100 % de las pruebas de concurrencia (HU-10) terminan con la suma de retiros VÁLIDOS ≤ efectivo recibido y con el cierre VÁLIDO de la fecha igual a la suma real de sus retiros VÁLIDOS.
- 0 cierres guardados desde esta versión que muestren como faltante dinero retirado con un retiro VÁLIDO: en el 100 % de los cierres, efectivo esperado = efectivo del sistema − suma de retiros VÁLIDOS de la fecha (diferencia 0.00).
- 100 % de los retiros VÁLIDOS con número único, fecha y hora del sistema, monto > 0.00, entrega, recibe (con nombre y documento si es externo), destino de la lista, ejecutor y autorizador registrados.
- 0 retiros aceptados con contraseña incorrecta, autorizador inactivo o sin facultad, bloqueado, monto inválido, fecha distinta de hoy o con el cierre del día ya guardado fuera de «rehacer el cierre».
- 0 retiros de Stiven autorizados por él mismo.
- 100 % de las anulaciones con autorizador y motivo de al menos 10 caracteres; 0 retiros borrados.
- 100 % de las anulaciones de retiros generan el aviso de 24 horas para administradores; 0 avisos por retiros registrados.
- «Retiros del día» idéntico (cantidad y monto, diferencia 0.00) en la pantalla de cierre, el ticket, el Historial y la Conciliación de la misma fecha.
- 100 % de las llamadas sin permiso rechazadas (al menos 1 usuario de cada tipo y todas las acciones).
- Indicador de uso a 30 días del despliegue: cantidad de cierres guardados con faltante cuya observación menciona dinero sacado de la caja = 0 (línea base a medir antes del despliegue). [Especulando] Requiere confirmar si hoy se registran así los descargos.

## 7. Relación con #122 y #124

- **#122 (Modificar cierre de caja con autorización, se publica antes):** esta funcionalidad reutiliza sin cambios sus permisos, el modal de autorización, la autorización propia, el bloqueo por intentos, la auditoría, los plazos (RN-5), los datos frescos (RN-10), Rehacer y las opciones de impresión. Respeta un solo cierre VÁLIDO por fecha. Añade al cierre el dato «Retiros del día» y cambia el cálculo del efectivo esperado (RR-7).
- **#124 (trazabilidad del dinero: detalle del cierre y cobros por mensajero):** relacionado, sin solaparse. Esta spec registra el dinero que **sale** de la caja durante el día; el #124 registra el detalle del dinero que **entra** (facturas y cobros por mensajero). Esta spec no guarda la lista de facturas del cierre.

## 8. Decisiones del dueño (12/12/2026)

1. **P1 Destino:** puede variar; se elige en cada retiro entre una lista fija: «Caja fuerte», «Depósito bancario» u «Oficina» (RR-2, HU-1).
2. **P2 Quién recibe:** cualquier usuario interno activo elegido de una lista, o una persona externa (por ejemplo, el transportador de valores) con nombre completo y número de documento; no se limita a quien autoriza (RR-2, HU-1, HU-3).
3. **P3 Retiro mayor que el disponible (cambia la recomendación):** decisión literal «Si tengo 10,000 no debo poder retirar 15,000». Un retiro no puede superar el efectivo disponible (efectivo recibido hoy hasta ese instante − retiros VÁLIDOS ya registrados hoy). Si lo supera, se bloquea, sin opción de autorizarlo. El servidor lo comprueba en el mismo momento de guardar, teniendo en cuenta los retiros simultáneos, y el mensaje muestra el disponible (RR-6, HU-4, HU-7, HU-10). Se descarta la propuesta de advertir y permitir con motivo.
4. **P4 Fondo de caja:** no es necesario por ahora. No se abre issue; queda fuera de alcance sin seguimiento (HU-16, sección 5).
5. **P5 Montos:** sin mínimo (solo > RD$ 0.00) y sin máximo fijo; el tope es el efectivo disponible (RR-4, RR-6). El aviso por umbral de seguridad queda para otra iteración si el dueño indica un monto.
6. **P6 Medios:** solo efectivo; las transferencias no cambian (RR-7, HU-6).
7. **P7 Fechas pasadas:** no se registran retiros en fechas pasadas; un retiro olvidado se refleja con faltante autorizado u observación, o con rehecho de un administrador dentro de 31 días (RR-3, HU-9).
8. **P8 Foto del comprobante de depósito:** no en esta iteración (HU-15).
9. **P9 Aviso en la Torre de control:** solo por anulaciones de retiros, durante 24 horas, para administradores; los retiros registrados no avisan (RR-15, HU-14). Se elimina el aviso por «retiro mayor que lo recibido», que ya no puede existir.
10. **P10 Motivo:** opcional en el registro de un retiro; obligatorio (mínimo 10 caracteres) en la anulación y en toda operación que rehace el cierre (RR-5). Se elimina el motivo obligatorio por «retiro mayor que lo recibido».
11. **P11 Quién entrega:** por defecto el usuario que registra el retiro, con opción de elegir otro usuario interno activo (RR-2, HU-1).
12. **RR-9 Cierre guardado (confirmada):** con el cierre del día guardado, un retiro se registra o se anula solo en la misma operación que rehace el cierre, con una sola autorización (HU-7, HU-8).

### Pendiente de confirmar

- [Probable] La persona externa (P2) puede recibir con cualquier destino, no solo con «Depósito bancario». Se aplicó así porque la decisión no restringe el destino; confirmar si el dueño prefiere limitarla a depósitos bancarios.
- [Probable] La fecha de un retiro la fija el sistema al guardarlo, no al abrir el formulario (HU-9).

Spec aprobada por el dueño el 12/12/2026; lista para el ADR.

---
tipo: spec
proyecto: Smart Logic Solutions
feature: retiro-parcial-de-efectivo
estado: PROPUESTA
fecha: 2026-12-12
solicitado-por: dueño (12/12/2026)
issue: pendiente
tags: [Smart Logic Solutions, spec]
---

# Spec - Retiro parcial de efectivo

Proyecto: [[Proyectos/Smart Logic Solutions/Inicio]] · Depende de: [[Specs/Spec - Modificar cierre de caja con autorizacion]] (#122) · Relacionado: #124

Estado: **PROPUESTA**, pendiente de aprobación del dueño.

Pedido literal del dueño: «Si durante el día en el negocio hay mucho efectivo, por seguridad física es lógico hacer un descargo de ese dinero. Podría ser hacer un cierre hasta ese momento y continuar.»

Base aceptada por el dueño: un **retiro parcial de efectivo** registrado y autorizado, no varios cierres por día. Varios cierres chocan con la regla de un solo cierre VÁLIDO por fecha del #122 (RN-1).

## 0. Contexto actual (lo que ya existe o existirá con el #122)

- [Seguro] Los mensajeros entregan el efectivo a la mañana siguiente. El cierre de un día toma las facturas RECIBIDAS ese día (fecha de recepción, #125).
- [Seguro] Con el #122 (se publica antes que esta funcionalidad): un solo cierre VÁLIDO por fecha, Rehacer o Anular con autorización y motivo, permisos «Cierre de caja» y «Autorizar cierres de caja», bloqueo de 5 intentos y 15 minutos, auditoría, datos frescos (RN-10), plazos (RN-5) y opciones de impresión (RN-17).
- [Seguro] Permisos al desplegar el #122: Stiven tiene «Cierre de caja»; Kelvin y GeboArt tienen «Cierre de caja» y «Autorizar cierres de caja».
- [Seguro] Hoy no existe en el sistema ningún registro de efectivo que sale de la caja durante el día, ni un fondo de caja inicial (cambio).
- [Probable] Hoy, si se saca efectivo durante el día, el conteo del cierre muestra ese dinero como faltante, y con el #122 guardar un cierre con faltante exige autorización y observación.

## 1. Objetivo

Cuando se acumula mucho efectivo durante el día, la caja necesita sacar parte del dinero a un lugar seguro (caja fuerte, depósito bancario u oficina) sin cerrar el día. Esta funcionalidad registra cada retiro con autorización y comprobante firmado, y lo descuenta en el cierre del día para que el dinero retirado no aparezca como faltante. Beneficiarios: el dueño y la administración (seguridad física y control del dinero) y el personal de caja (cuadra el cierre sin justificar faltantes falsos).

## 2. Actores y permisos

| Actor | Definición | Puede |
|---|---|---|
| Operador de cierre | Usuario interno activo con «Cierre de caja» (hoy: Stiven, Kelvin, GeboArt) | Ver los retiros, **solicitar** el registro o la anulación de un retiro (requiere autorizador), imprimir y reimprimir comprobantes |
| Supervisor de cierre | Usuario interno activo con «Autorizar cierres de caja» (hoy: Kelvin, GeboArt) | Todo lo anterior y **autorizar** retiros y anulaciones del mismo día, incluidos los suyos (P2 del #122) |
| Administrador | Usuario interno activo con permiso de panel administrativo | Autorizar como el supervisor; autorizar la anulación de retiros de 1 a 31 días atrás (RN-5 del #122) |
| Sin acceso | Mensajeros, clientes, internos sin «Cierre de caja», usuarios inactivos, llamadas sin sesión | Nada: ni ver, ni registrar, anular o imprimir retiros, tampoco llamando al servidor directamente |

- Consecuencia: cuando Stiven registre un retiro, la autorización la da Kelvin, GeboArt o un administrador (igual que en el #122).
- «Quién entrega» y «quién recibe» son datos del retiro, distintos de quien ejecuta y quien autoriza. Quién puede recibir depende de la pregunta P2.

## 3. Reglas de negocio

- **RR-1 Retiro, no cierre.** Un retiro de efectivo no es un cierre: no cambia el número de cierres del día ni la regla de un solo cierre VÁLIDO por fecha (RN-1 del #122).
- **RR-2 Datos del retiro.** Cada retiro registra: número correlativo único (no se reutiliza, tampoco si se anula), fecha y hora puestas por el sistema en hora de República Dominicana, monto en RD$, quién entrega, quién recibe, destino (caja fuerte, depósito bancario u oficina; ver P1), referencia opcional (por ejemplo, número de depósito), motivo (ver RR-5), quién lo ejecutó y quién lo autorizó. El usuario no puede escribir ni cambiar la fecha ni la hora.
- **RR-3 Fecha del retiro = hoy.** Un retiro siempre pertenece a la fecha de hoy (00:00 a 23:59, hora de República Dominicana, igual que el día del cierre en RN-14 del #122). No se registran retiros en fechas pasadas ni futuras; el servidor lo rechaza (ver P7).
- **RR-4 Monto válido.** El monto es obligatorio, numérico, mayor que RD$ 0.00 y con un máximo de 2 decimales. Los límites mínimo y máximo, si los hay, dependen de P5.
- **RR-5 Autorización.** Registrar un retiro exige la autorización del modal del #122: usuario y contraseña de un autorizador válido (RN-6 del #122), con autorización propia si tiene la facultad (P2 del #122). Aplican el mismo bloqueo por intentos (RN-7 del #122, compartido con las autorizaciones de cierre) y el mismo mensaje genérico «Autorización no válida». El motivo es opcional en un retiro normal y obligatorio (al menos 10 caracteres sin contar espacios al inicio y al final) cuando el retiro supera el efectivo recibido (RR-6) y en toda anulación (RR-8).
- **RR-6 Retiro mayor que el efectivo recibido (propuesta pendiente de P3 y P4).** El sistema muestra antes de autorizar el «efectivo disponible estimado» = efectivo de las facturas recibidas hoy hasta ese momento − retiros VÁLIDOS de hoy. Si el monto lo supera, el sistema advierte «El retiro supera en RD$ X el efectivo recibido hoy» y exige motivo obligatorio; con autorización válida se permite, porque puede existir un fondo de caja que el sistema no conoce. [Especulando] Esta regla es la recomendación de P3; no está confirmada por el dueño.
- **RR-7 Efecto en el cierre.** El efectivo esperado en el cierre del día = efectivo del sistema − suma de los retiros VÁLIDOS del día. La diferencia de efectivo = efectivo contado − efectivo esperado. Las transferencias no cambian (ver P6). Los retiros ANULADOS no restan.
- **RR-8 Anulación.** Un retiro VÁLIDO se anula con autorización (RR-5) y motivo obligatorio; pasa a ANULADO, no se borra y queda en la auditoría. Alcance en el tiempo: retiros de hoy, supervisor o administrador; de 1 a 31 días atrás, solo administrador; más de 31 días, no se anulan (RN-5 del #122). Un retiro ANULADO no se puede anular de nuevo.
- **RR-9 Cierre ya guardado.** Si la fecha de hoy ya tiene un cierre VÁLIDO, no se pueden registrar ni anular retiros de esa fecha por separado. Solo se hace en la misma operación que rehace el cierre: «Registrar retiro y rehacer el cierre» o «Anular retiro y rehacer el cierre», con una sola autorización y el motivo del rehecho (RN-3, RN-4 y RN-5 del #122). Al rehacer, el cierre nuevo recalcula los retiros VÁLIDOS de la fecha.
- **RR-10 Retiros guardados con el cierre.** Al guardar un cierre se guardan con él la cantidad y el monto de los retiros VÁLIDOS de la fecha y la lista de sus números. Lo que se muestra de un cierre guardado es lo vigente al guardarlo; un cierre ANULADO conserva sus retiros originales.
- **RR-11 Datos frescos.** Si entre generar el cierre en pantalla y guardarlo se registra o se anula un retiro de esa fecha, el guardado se rechaza con «Los datos cambiaron desde que generó el cierre; vuelva a generarlo» (RN-10 del #122). Si al confirmar un retiro el cierre del día ya se guardó, el retiro se rechaza con «El cierre del día ya fue guardado por <usuario> a las HH:mm; para registrar un retiro, rehaga el cierre».
- **RR-12 Comprobante.** Cada retiro VÁLIDO tiene un comprobante de 80 mm con: número, fecha y hora, monto, destino, referencia, quién entrega, quién recibe, quién autorizó y dos líneas de firma, «ENTREGA» y «RECIBE». Las reimpresiones se marcan «COPIA»; las de un retiro ANULADO se marcan «ANULADO» con la fecha, la hora y el motivo de la anulación.
- **RR-13 Auditoría.** Se registran en la auditoría del #122 (RN-11): retiro registrado, retiro anulado, retiro mayor que el efectivo recibido, intento fallido, bloqueo, rechazo por concurrencia y acceso denegado, con ejecutor, autorizador, fecha y hora, monto y motivo. Intentos fallidos y bloqueos solo los ven los administradores (P12 del #122). Nada se borra ni se edita.
- **RR-14 Control en el servidor.** Todas las reglas de acceso, autorización, fecha, monto y cierre guardado se aplican en el servidor, no solo en pantalla.

## 4. Historias de usuario, criterios de aceptación y prioridad

### HU-1 Registrar un retiro de efectivo con autorización — **Must**

Como operador de cierre, quiero registrar un retiro de efectivo durante el día con la autorización de un supervisor, para sacar dinero de la caja por seguridad sin cerrar el día.

```gherkin
Escenario: Retiro autorizado por otra persona
  Dado Stiven en Cierre de caja, hoy 12/12/2026 sin cierre VÁLIDO
  Y RD$ 60,000.00 de efectivo recibido hoy y 0 retiros
  Cuando pulsa «Retiro de efectivo», escribe RD$ 40,000.00, entrega Stiven, recibe Kelvin, destino «Caja fuerte»
  Y Kelvin ingresa su usuario y contraseña válidos
  Entonces se guarda el retiro N.º 1 VÁLIDO con fecha 12/12/2026 y la hora de República Dominicana puesta por el sistema
  Y la auditoría registra «Retiro registrado», ejecutó Stiven, autorizó Kelvin, monto y hora
  Y se ofrece imprimir el comprobante

Escenario: Autorización propia del supervisor
  Dado Kelvin con «Autorizar cierres de caja»
  Cuando registra un retiro y se autoriza con su propia contraseña
  Entonces se guarda y la auditoría registra ejecutó Kelvin y autorizó Kelvin

Escenario: Stiven no se autoriza a sí mismo
  Dado Stiven sin «Autorizar cierres de caja»
  Cuando registra un retiro con su propio usuario y contraseña como autorizador
  Entonces ve «Autorización no válida», no se guarda nada y el intento queda registrado

Escenario: Fecha y hora no editables
  Dado el formulario de retiro
  Entonces la fecha y la hora se muestran y no se pueden cambiar
  Y el servidor rechaza cualquier retiro con una fecha distinta de hoy

Escenario: Referencia opcional
  Dado un retiro con destino «Depósito bancario» sin número de depósito
  Cuando se autoriza
  Entonces se guarda con la referencia vacía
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

### HU-3 Montos inválidos — **Must**

Como supervisor, quiero que el sistema rechace montos sin sentido, para que no queden retiros erróneos.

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
```

### HU-4 Retiro mayor que el efectivo recibido — **Must** (regla pendiente de P3)

Como operador de cierre, quiero que el sistema me avise si retiro más efectivo del recibido hoy, para no registrar por error un monto imposible y, a la vez, poder retirar dinero del fondo de caja si existe.

```gherkin
Escenario: Aviso y motivo obligatorio
  Dado hoy RD$ 30,000.00 de efectivo recibido y un retiro VÁLIDO de RD$ 20,000.00
  Cuando registro un retiro de RD$ 15,000.00
  Entonces veo «Efectivo disponible estimado: RD$ 10,000.00» y «El retiro supera en RD$ 5,000.00 el efectivo recibido hoy»
  Y el motivo pasa a ser obligatorio (mínimo 10 caracteres)
  Cuando escribo el motivo y la autorización es válida
  Entonces se guarda y la auditoría lo marca «Retiro mayor que el efectivo recibido»

Escenario: Sin motivo
  Dado el mismo caso
  Cuando el motivo está vacío o tiene menos de 10 caracteres
  Entonces no se guarda

Escenario: Retiro dentro del disponible
  Dado RD$ 30,000.00 de efectivo disponible estimado
  Cuando registro RD$ 30,000.00
  Entonces no aparece el aviso y el motivo sigue siendo opcional
```

### HU-5 Comprobante de 80 mm y reimpresión — **Must**

Como supervisor, quiero un comprobante firmado por quien entrega y quien recibe, para tener constancia física de cada salida de dinero.

```gherkin
Escenario: Imprimir el comprobante
  Dado el retiro N.º 1 recién guardado
  Cuando imprimo el comprobante
  Entonces el papel de 80 mm muestra número, fecha y hora, monto, destino, referencia, quién entrega, quién recibe, quién autorizó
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
  Dado hoy efectivo del sistema RD$ 90,000.00 y los retiros VÁLIDOS N.º 1 (10:15, RD$ 40,000.00) y N.º 2 (14:30, RD$ 30,000.00)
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

Escenario: Transferencias sin cambios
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
  Dado el cierre VÁLIDO N.º 1240 de hoy sin retiros
  Cuando registro un retiro de RD$ 25,000.00 con «Registrar retiro y rehacer el cierre», ajusto lo contado, escribo el motivo del rehecho y un supervisor autoriza
  Entonces se guardan en la misma operación el retiro VÁLIDO y el cierre N.º 1241 «Reemplaza al N.º 1240» con «Retiros del día: 1 — RD$ 25,000.00»
  Y el N.º 1240 pasa a ANULADO «Reemplazado por N.º 1241» y conserva «Retiros del día: 0 — RD$ 0.00»
  Y si la autorización falla, no se guarda ni el retiro ni el cierre nuevo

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

### HU-9 Retiro en una fecha pasada — **Must**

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
  [Probable: la fecha la fija el sistema al guardar, no al abrir el formulario]
```

### HU-10 Concurrencia entre retiros y cierre — **Must**

Como supervisor, quiero que un retiro y un cierre hechos al mismo tiempo no dejen el día descuadrado, para que el cierre siempre refleje los retiros reales.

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

Escenario: Dos retiros a la vez
  Dado dos usuarios que confirman un retiro al mismo tiempo
  Entonces ambos se guardan con números distintos y consecutivos y los dos restan en el cierre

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
  Entonces las novedades explican en lenguaje sencillo, con «Dónde:», el retiro de efectivo, su comprobante, la anulación y cómo se descuenta en el cierre
  Y el aviso se limita a usuarios Internos
```

### HU-14 Foto del comprobante de depósito — **Won't** (esta iteración; depende de P8)

Como administrador, quiero adjuntar la foto del comprobante bancario a un retiro con destino «Depósito bancario», para probar que el dinero llegó al banco.

### HU-15 Fondo de caja inicial — **Won't** (esta iteración; depende de P4)

Como operador de cierre, quiero registrar el fondo de caja (cambio) al empezar el día, para que el efectivo disponible y el cierre lo tengan en cuenta.

## 5. Fuera de alcance

- Varios cierres por día o cierres parciales: se usa el retiro (RR-1).
- Fondo de caja inicial (HU-15, P4) y foto del comprobante de depósito (HU-14, P8).
- Retiros de transferencias u otros medios distintos del efectivo (P6).
- Registrar retiros en fechas pasadas o futuras (RR-3, P7).
- Modificar un retiro: un error se corrige anulándolo y registrando uno nuevo.
- Conciliación con el banco o seguimiento de que el depósito llegó a la cuenta.
- Detalle de facturas por cierre y cobros por mensajero (#124).
- Límites de monto por usuario o por día mientras P5 no se decida.
- Avisos por correo, WhatsApp o push. El aviso en la Torre de control depende de P9.
- Cambiar los permisos, plazos, bloqueo o auditoría definidos en el #122: se reutilizan tal como están.

## 6. Métricas de éxito

- 0 cierres guardados desde esta versión que muestren como faltante dinero retirado con un retiro VÁLIDO: en el 100 % de los cierres, efectivo esperado = efectivo del sistema − suma de retiros VÁLIDOS de la fecha (diferencia 0.00 contra consulta de solo lectura).
- 100 % de los retiros VÁLIDOS con número único, fecha y hora del sistema, monto > 0.00, entrega, recibe, destino, ejecutor y autorizador registrados.
- 0 retiros aceptados con contraseña incorrecta, autorizador inactivo o sin facultad, bloqueado, monto inválido, fecha distinta de hoy o con el cierre del día ya guardado fuera de «rehacer el cierre».
- 0 retiros de Stiven autorizados por él mismo.
- 100 % de los retiros mayores que el efectivo disponible estimado con motivo de al menos 10 caracteres.
- 100 % de las anulaciones con autorizador y motivo de al menos 10 caracteres; 0 retiros borrados.
- «Retiros del día» idéntico (cantidad y monto, diferencia 0.00) en la pantalla de cierre, el ticket, el Historial y la Conciliación de la misma fecha.
- 100 % de las pruebas de concurrencia (HU-10) terminan con el cierre VÁLIDO de la fecha igual a la suma real de sus retiros VÁLIDOS.
- 100 % de las llamadas sin permiso rechazadas (al menos 1 usuario de cada tipo y todas las acciones).
- Indicador de uso a 30 días del despliegue: cantidad de cierres guardados con faltante cuya observación menciona dinero sacado de la caja = 0 (línea base a medir antes del despliegue). [Especulando] Requiere que el dueño confirme si hoy se registran así los descargos.

## 7. Relación con #122 y #124

- **#122 (Modificar cierre de caja con autorización, se publica antes):** esta funcionalidad reutiliza sin cambios sus permisos, el modal de autorización, la autorización propia, el bloqueo por intentos, la auditoría, los plazos (RN-5), los datos frescos (RN-10), Rehacer y las opciones de impresión. Respeta un solo cierre VÁLIDO por fecha. Añade al cierre el dato «Retiros del día» y cambia el cálculo del efectivo esperado (RR-7).
- **#124 (trazabilidad del dinero: detalle del cierre y cobros por mensajero):** relacionado, sin solaparse. Esta spec registra el dinero que **sale** de la caja durante el día; el #124 registra el detalle del dinero que **entra** (facturas y cobros por mensajero). Esta spec no guarda la lista de facturas del cierre.

## 8. Preguntas abiertas (con recomendación)

1. **P1 (dueño) ¿El dinero va siempre al mismo destino o puede variar?** Recomendación: que pueda variar entre una lista fija de tres destinos (caja fuerte, depósito bancario, oficina) que el operador elige en cada retiro; si el dueño confirma que siempre va al mismo, se deja ese destino por defecto y se puede cambiar.
2. **P2 (dueño) ¿Quién puede recibirlo: solo quien autoriza, cualquier interno o una persona externa (transportador de valores)?** Recomendación: cualquier usuario interno activo, elegido de una lista, o una persona externa con nombre completo y número de documento escritos a mano, obligatoria solo si el destino es «Depósito bancario». No limitarlo a quien autoriza, porque el autorizador puede no estar en el local.
3. **P3 Retiro mayor que el efectivo recibido: ¿bloquear, advertir o permitir?** Recomendación: advertir y permitir con autorización y motivo obligatorio (RR-6), porque puede haber fondo de caja que el sistema no conoce. Si el fondo de caja se registra en el futuro (P4), bloquear cuando el retiro supere efectivo recibido + fondo − retiros.
4. **P4 Fondo de caja inicial (cambio): hoy no existe. ¿Se maneja un monto fijo diario, quién lo pone y debe entrar en el cierre?** Recomendación: tratarlo en un issue aparte (HU-15, Won't en esta iteración); mientras tanto el retiro mayor que lo recibido se cubre con el aviso de P3.
5. **P5 ¿Hay monto mínimo o máximo por retiro, o un umbral a partir del cual se sugiere hacer un retiro?** Recomendación: sin mínimo (solo > RD$ 0.00) y sin máximo en esta iteración; si el dueño indica un monto de seguridad (por ejemplo, «a partir de RD$ X en caja»), añadir en otra iteración un aviso en Cierre de caja cuando el efectivo disponible estimado lo supere.
6. **P6 ¿Solo efectivo o también transferencias?** Recomendación: solo efectivo; las transferencias no están físicamente en la caja y no tienen riesgo de seguridad física.
7. **P7 Retiro olvidado de un día anterior: ¿se permite registrarlo después?** Recomendación: no (RR-3). Si se olvidó, el cierre de ese día lo refleja como faltante autorizado con observación (RN-9 del #122) que cite el retiro, o un administrador lo rehace dentro de 31 días con ese motivo. Confirmar si el dueño prefiere que un administrador pueda registrar retiros en fechas pasadas.
8. **P8 ¿Hace falta adjuntar foto del comprobante de depósito?** Recomendación: no en esta iteración (HU-14, Won't); la referencia escrita y el comprobante firmado cubren el control inicial. Reevaluar si los depósitos bancarios se vuelven frecuentes.
9. **P9 ¿Los retiros generan aviso en la Torre de control para administradores, como las modificaciones del #122?** Recomendación: solo las anulaciones de retiros y los retiros mayores que el efectivo recibido, durante 24 horas; los retiros normales no, porque serían rutinarios.
10. **P10 ¿El motivo debe ser obligatorio en todo retiro?** Recomendación: opcional en un retiro normal y obligatorio en la anulación y en el retiro mayor que lo recibido (RR-5); la propuesta base dice «un motivo si hace falta».
11. **P11 ¿«Quién entrega» es siempre el usuario que registra el retiro?** Recomendación: por defecto el usuario que lo registra, con opción de elegir otro usuario interno activo.

Spec lista para aprobación del dueño.

---
tipo: spec
proyecto: Smart Logic Solutions
feature: anticipo-en-liquidacion
estado: APROBADA
fecha: 2026-12-05
aprobada: 2026-12-05
solicitado-por: cliente SLS (05/12/2026)
tags: [smart-logic-solutions, spec]
---

# Spec - Anticipo en liquidación

Proyecto: [[GeboArt.Dev/Proyectos/Smart Logic Solutions/Inicio]] · ADR: [[GeboArt.Dev/Proyectos/Smart Logic Solutions/ADR/ADR 004 - Anticipo en liquidacion|ADR 004 - Anticipo en liquidacion]]

Estado: **APROBADA** por el dueño el 05/12/2026, con las decisiones de la sección 8 incorporadas (incluidas las del 05/12/2026 posteriores al code review: puntos 16 y 17).

## 0. Contexto actual (lo que ya existe)

- [Seguro] Hoy la liquidación de entregas a empresas (módulo "Entrega Liquidación") calcula: Total de las facturas, Facturas ya pagadas, Total recolectado por SLS, Entregas a domicilio SLS, Envíos nacionales SLS y un neto (`recolectado − envíos domicilio − envíos nacionales`) que se imprime como "NETO A ENTREGAR A LA EMPRESA".
- [Seguro] Ya existe el interruptor "No cobrar envíos" por tipo (Domicilio / Nacionales): si se activa para un tipo, ese cargo vale 0 en la liquidación.
- [Seguro] Hoy solo existe **Anular** (y solo para liquidaciones en estado PENDIENTE). No existe "borrar" ni "editar" una liquidación guardada.
- [Seguro] Al guardar, el sistema ya rechaza la liquidación si los montos cambiaron desde que se mostró ("Los montos han cambiado en el sistema...").
- [Seguro] El neto ya puede ser negativo y se guarda así; hoy **no** existe arrastre de deuda: cada liquidación solo suma facturas aún no liquidadas y nunca lee liquidaciones anteriores.
- [Seguro] Estados de la liquidación: PENDIENTE, ANULADA y FACTURADO; no hay estado "pagada" en la liquidación (el pago vive en la factura asociada).
- [Seguro] Una liquidación guardada se puede volver a imprimir.

## 1. Objetivo

Las empresas nuevas pagan a SLS un anticipo que hoy no queda registrado ni se refleja en la liquidación, y cuando una liquidación sale en contra de la empresa esa deuda no se arrastra al siguiente corte. Esta feature guarda el saldo de anticipo de cada empresa, lo aplica automáticamente a los cargos de servicio y a la deuda anterior, arrastra la deuda de liquidaciones en rojo y deja claro en el PDF y en pantalla quién le transfiere a quién. Beneficiarios: el personal de SLS que liquida (cero cálculo manual) y la empresa cliente (documento sin ambigüedad).

## 2. Reglas de cálculo

```
recolectado          = lo que SLS cobró a los clientes (igual que hoy)
cargos               = entregas a domicilio + envíos nacionales (solo los efectivamente cobrados)
deuda_anterior       = suma de |RESULTADO| de liquidaciones en rojo de la empresa con deuda PENDIENTE
neto_antes_anticipo  = recolectado − deuda_anterior − cargos
anticipo_aplicado    = MENOR(anticipo_disponible, cargos + deuda_anterior)
anticipo_restante    = anticipo_disponible − anticipo_aplicado
RESULTADO            = neto_antes_anticipo + anticipo_aplicado
```

- El anticipo NO se resta de lo recolectado; cubre los cargos de servicio y la deuda anterior (extensión del dueño sobre el pedido original del cliente, que solo hablaba de cargos).
- Los envíos nacionales de facturas ya despachadas PAGADAS también son cargo (se cobra el envío).
- Si "No cobrar envíos" está activo para un tipo, ese cargo vale 0 y no consume anticipo.
- Al guardar la liquidación, el saldo de la empresa pasa a ser `anticipo_restante`; el siguiente corte lo toma automáticamente (nadie lo digita).
- Una liquidación con RESULTADO < 0 genera deuda PENDIENTE de la empresa por |RESULTADO|.
- Al guardar una liquidación que arrastra deuda, las liquidaciones en rojo incluidas quedan "cobradas en la liquidación N.º X" y no se vuelven a cobrar.
- Una deuda pagada en efectivo o transferencia en la factura de su liquidación queda pagada y no se arrastra (sección 8, punto 16).
- Si se anula una liquidación, su `anticipo_aplicado` vuelve al saldo de la empresa y la deuda que había arrastrado vuelve a PENDIENTE.
- Las liquidaciones se aplican en orden de fecha de corte; no se puede generar una con fecha de corte anterior a la última liquidación vigente (no anulada) de la empresa.
- El saldo de anticipo nunca puede quedar negativo.
- Todos los montos en RD$ con 2 decimales.
- Los cargos de envío no llevan ITBIS (decisión del dueño 05/12/2026, sección 8, punto 16).
- [Probable] Un resultado rojo solo ocurre con el anticipo agotado, así que el anticipo solo paga deuda anterior después de una nueva recarga. Con deuda_anterior = 0 los 6 casos originales del cliente dan el mismo resultado.

## 3. Historias de usuario, criterios de aceptación y prioridad

### HU-1 Registrar recargas de anticipo — **Must**

Como administrador de SLS, quiero registrar una recarga de anticipo en la ficha de la empresa, para que su saldo quede disponible en las próximas liquidaciones.

```gherkin
Escenario: Empresa sin anticipo
  Dado una empresa sin recargas registradas
  Cuando abro su ficha
  Entonces veo "Saldo de anticipo" = RD$ 0.00

Escenario: Registrar una recarga válida
  Dado una empresa con saldo de anticipo RD$ 500.00
  Cuando registro una recarga de RD$ 2,500.00 con fecha de depósito 04/12/2026, nota "Pago inicial" y comprobante "TRX-001"
  Entonces el saldo de anticipo de la empresa pasa a RD$ 3,000.00
  Y queda en el historial la recarga con fecha de depósito, monto, nota, número de comprobante, usuario que la registró y fecha y hora del registro

Escenario: Valores por defecto y opcionales
  Dado el formulario de recarga
  Cuando lo abro
  Entonces la fecha de depósito viene con la fecha de hoy y se puede cambiar
  Y la nota y el número de comprobante son opcionales

Escenario: Monto inválido
  Dado la ficha de una empresa
  Cuando intento registrar una recarga con monto 0, negativo, vacío, no numérico o con más de 2 decimales
  Entonces la recarga no se guarda, el saldo no cambia y se muestra un mensaje que indica el motivo

Escenario: Usuario sin permiso
  Dado un usuario que no es administrador
  Cuando intenta registrar una recarga
  Entonces la acción no está disponible o se rechaza y el saldo no cambia
```

El "número de comprobante" de la recarga es una referencia interna del depósito; la recarga no genera comprobante fiscal (decisión del dueño 05/12/2026, sección 8, punto 16).

### HU-2 Anular una recarga registrada por error — **Must**

Como administrador, quiero anular una recarga mal registrada, para corregir el saldo sin recargas negativas.

```gherkin
Escenario: Anular recarga
  Dado una empresa con saldo RD$ 3,000.00 y una recarga vigente de RD$ 2,500.00
  Cuando la anulo
  Entonces el saldo pasa a RD$ 500.00
  Y la recarga queda marcada como anulada con el usuario que la anuló y la fecha y hora
  Y sigue visible en el historial

Escenario: Anulación que dejaría saldo negativo
  Dado una empresa con saldo RD$ 300.00 y una recarga vigente de RD$ 2,500.00 (el resto ya se aplicó)
  Cuando intento anular la recarga
  Entonces la anulación se rechaza con un mensaje y el saldo no cambia
```

[Probable] El rechazo del segundo escenario se deduce de la regla "el saldo nunca puede quedar negativo".

### HU-3 Ver historial de anticipo — **Must**

Como administrador, quiero ver el historial de anticipo de una empresa, para auditar de dónde sale su saldo.

```gherkin
Escenario: Historial ordenado
  Dado una empresa con recargas, recargas anuladas y un cierre de anticipo
  Cuando abro su historial de anticipo
  Entonces veo cada movimiento (recarga, recarga anulada, cierre: deuda pagada y devolución a la empresa) con fecha, monto, usuario y nota
  Y ordenados del más reciente al más antiguo

Escenario: Saldo cuadra con movimientos
  Dado cualquier empresa
  Cuando consulto su saldo de anticipo
  Entonces saldo = Σ recargas vigentes − Σ anticipo_aplicado de liquidaciones no anuladas − Σ montos del cierre de anticipo
  Y el saldo es >= 0
```

### HU-4 Ver la liquidación con anticipo antes de guardar — **Must**

Como usuario que liquida, quiero que al generar la liquidación de una empresa se tome su saldo de anticipo y su deuda anterior y se calcule lo aplicado, lo restante y el resultado, para no hacer cálculos a mano.

```gherkin
Escenario: Disponible tomado del saldo
  Dado una empresa con saldo de anticipo RD$ 3,000.00
  Cuando genero su liquidación para una fecha de corte
  Entonces anticipo_disponible = RD$ 3,000.00 y no es un campo editable

Esquema del escenario: Casos de prueba (deben dar exactos)
  Dado una liquidación con recolectado <recolectado>, deuda anterior <deuda>, cargos <cargos> y anticipo disponible <disponible>
  Cuando se calcula la liquidación
  Entonces neto antes de anticipo = <neto>
  Y anticipo aplicado = <aplicado>
  Y anticipo restante = <restante>
  Y el resultado es <cuadro> con monto mostrado <monto>

  Ejemplos:
    | caso | recolectado | deuda  | cargos   | disponible | neto      | aplicado | restante | cuadro                    | monto    |
    | 1    | 7,200.00    | 0.00   | 1,900.00 | 3,000.00   | 5,300.00  | 1,900.00 | 1,100.00 | VERDE · SLS transfiere    | 7,200.00 |
    | 2    | 0.00        | 0.00   | 1,900.00 | 500.00     | −1,900.00 | 500.00   | 0.00     | ROJO · Empresa transfiere | 1,400.00 |
    | 3    | 7,200.00    | 0.00   | 1,900.00 | 0.00       | 5,300.00  | 0.00     | 0.00     | VERDE · SLS transfiere    | 5,300.00 |
    | 4    | 1,900.00    | 0.00   | 1,900.00 | 0.00       | 0.00      | 0.00     | 0.00     | GRIS · Cuenta saldada     | 0.00     |
    | 5    | 1,000.00    | 0.00   | 1,900.00 | 2,000.00   | −900.00   | 1,900.00 | 100.00   | VERDE · SLS transfiere    | 1,000.00 |
    | 6    | 500.00      | 0.00   | 1,900.00 | 1,000.00   | −1,400.00 | 1,000.00 | 0.00     | ROJO · Empresa transfiere | 400.00   |
    | 7    | 1,000.00    | 400.00 | 1,900.00 | 3,000.00   | −1,300.00 | 2,300.00 | 700.00   | VERDE · SLS transfiere    | 1,000.00 |

Escenario: "No cobrar envíos" no consume anticipo
  Dado "No cobrar envíos" activo para Nacionales y envíos nacionales por RD$ 700.00
  Y entregas a domicilio cobradas por RD$ 1,200.00 y anticipo disponible RD$ 3,000.00
  Cuando se calcula la liquidación
  Entonces cargos = RD$ 1,200.00 y anticipo aplicado = RD$ 1,200.00
```

El caso 7 corresponde a: deuda anterior 400 (de una liquidación en rojo) y una recarga de 3,000 que deja disponible 3,000.

### HU-5 Guardar la liquidación y actualizar el saldo — **Must**

Como usuario que liquida, quiero que al guardar la liquidación el saldo de la empresa quede igual al anticipo restante, para que el próximo corte arranque solo con el saldo correcto.

```gherkin
Escenario: Prueba de saldo del cliente
  Dado la empresa del caso 1 con saldo RD$ 3,000.00
  Cuando guardo la liquidación del caso 1 (aplicado 1,900.00, restante 1,100.00)
  Entonces el saldo de anticipo de la empresa queda en RD$ 1,100.00
  Y la liquidación guardada conserva anticipo_disponible 3,000.00, anticipo_aplicado 1,900.00 y anticipo_restante 1,100.00
  Y al generar la siguiente liquidación de esa empresa el anticipo disponible es RD$ 1,100.00

Escenario: Reimpresión fiel
  Dado una liquidación guardada con anticipo
  Cuando la vuelvo a imprimir días después, aunque el saldo de la empresa haya cambiado
  Entonces el PDF muestra los valores de anticipo y de deuda anterior guardados en esa liquidación, no los actuales

Escenario: El saldo o la deuda cambiaron entre generar y guardar
  Dado que generé la liquidación con anticipo disponible RD$ 3,000.00 y deuda anterior RD$ 0.00
  Y antes de guardar cambió el saldo (otra liquidación, recarga o anulación de recarga) o la deuda pendiente (por ejemplo, se pagó la factura de la liquidación roja)
  Cuando intento guardar
  Entonces la liquidación no se guarda, el saldo no cambia y se pide recargar la pantalla (mismo comportamiento que hoy cuando cambian los montos)

Escenario: Fecha de corte anterior a la última vigente
  Dado una empresa cuya última liquidación vigente tiene fecha de corte 06/12/2026
  Cuando intento generar una liquidación con fecha de corte 05/12/2026
  Entonces el sistema lo impide con un mensaje que indica la fecha de corte de la última liquidación vigente

Escenario: Saldo nunca negativo
  Dado cualquier secuencia de recargas, anulaciones, liquidaciones y cierres
  Cuando se completa cada operación
  Entonces el saldo de anticipo de la empresa es >= 0.00

Escenario: Liquidación guardada no se edita
  Dado una liquidación guardada
  Cuando necesito corregirla
  Entonces la única vía es que un administrador la anule (HU-8) y generarla de nuevo
```

### HU-6 Arrastre automático de deuda anterior — **Must**

Como usuario que liquida, quiero que la deuda de una liquidación en rojo aparezca sola en el siguiente corte de la empresa, para cobrarla sin cálculos manuales y sin cobrarla dos veces.

```gherkin
Escenario: Liquidación roja genera deuda
  Dado que guardo la liquidación N.º 684 con RESULTADO = −1,400.00
  Entonces la empresa queda con deuda PENDIENTE de RD$ 1,400.00 originada en la N.º 684

Escenario: El siguiente corte muestra la deuda
  Dado una empresa con deuda PENDIENTE de RD$ 1,400.00 de la liquidación N.º 684
  Cuando genero su siguiente liquidación
  Entonces aparece la fila "− Deuda anterior" por RD$ 1,400.00 antes de "= Neto antes de anticipo"
  Y su subtexto indica la(s) liquidación(es) de origen (N.º 684)
  Y deuda_anterior entra en el cálculo de la sección 2

Escenario: Varias liquidaciones rojas
  Dado deudas PENDIENTES de RD$ 400.00 (N.º 690) y RD$ 1,400.00 (N.º 684)
  Cuando genero la siguiente liquidación
  Entonces deuda anterior = RD$ 1,800.00 y el subtexto menciona N.º 684 y N.º 690

Escenario: No se cobra dos veces
  Dado que guardé la liquidación N.º 700 que arrastró la deuda de la N.º 684
  Entonces la N.º 684 queda "cobrada en la liquidación N.º 700"
  Y la siguiente liquidación de la empresa no incluye deuda de la N.º 684

Escenario: Sin deuda no hay fila
  Dado una empresa sin deuda PENDIENTE
  Cuando genero su liquidación
  Entonces la fila "− Deuda anterior" no se muestra
```

[Probable] Ocultar la fila cuando la deuda es 0 mantiene idénticos los modelos del cliente (que no tienen esa fila).

### HU-7 Marcar una liquidación roja como pagada por transferencia — **Must**

Como administrador, quiero marcar como pagada una liquidación en rojo cuando la empresa ya transfirió, para que no se arrastre al siguiente corte.

```gherkin
Escenario: Pago antes del siguiente corte
  Dado la liquidación N.º 684 con deuda PENDIENTE de RD$ 1,400.00
  Cuando un administrador la marca como pagada por transferencia
  Entonces su deuda deja de estar PENDIENTE y queda registrado quién la marcó y cuándo
  Y la siguiente liquidación de la empresa no muestra deuda de la N.º 684

Escenario: Solo administradores
  Dado un usuario que no es administrador
  Cuando intenta marcar una liquidación roja como pagada
  Entonces la acción no está disponible o se rechaza

Escenario: Deuda ya cobrada
  Dado una liquidación roja ya cobrada en otra liquidación
  Cuando intento marcarla como pagada
  Entonces la acción se rechaza con un mensaje

Escenario: Deuda pagada en la factura (decisión del dueño 05/12/2026, punto 16)
  Dado la deuda de la N.º 684 pagada en efectivo o transferencia en la factura N.º X
  Cuando un administrador intenta desmarcarla
  Entonces se rechaza con el mensaje "El pago de esta deuda está registrado en la factura N.º X"
```

[Probable] Registrar quién la marcó y cuándo sigue el mismo criterio de auditoría que el dueño fijó para las recargas.

### HU-8 Anular devolviendo anticipo y deuda — **Must**

Como administrador, quiero que al anular una liquidación su anticipo aplicado vuelva al saldo y la deuda que arrastró vuelva a pendiente, para no perder dinero ni deuda. Solo los administradores pueden anular (sección 8, punto 17).

```gherkin
Escenario: Anular devuelve lo aplicado
  Dado una empresa con saldo RD$ 1,100.00
  Y su última liquidación vigente, PENDIENTE, con anticipo_aplicado RD$ 1,900.00
  Cuando un administrador la anula
  Entonces el saldo de la empresa pasa a RD$ 3,000.00
  Y la liquidación queda ANULADA

Escenario: Anular devuelve la deuda a pendiente
  Dado que la liquidación N.º 700 arrastró la deuda de la N.º 684
  Cuando un administrador anula la N.º 700
  Entonces la deuda de la N.º 684 vuelve a PENDIENTE

Escenario: Solo la última vigente
  Dado una empresa con liquidaciones vigentes N.º 690 (corte 05/12) y N.º 700 (corte 06/12)
  Cuando intento anular la N.º 690
  Entonces la anulación se rechaza con un mensaje que indica que solo se puede anular la última liquidación vigente
  Y no se recalcula ninguna liquidación posterior

Escenario: Anulación rechazada por estado
  Dado una liquidación que no está en estado PENDIENTE
  Cuando intento anularla
  Entonces se rechaza y el saldo y la deuda no cambian

Escenario: Solo administradores (decisión del dueño 05/12/2026, punto 17)
  Dado un usuario Interno que no es administrador
  Cuando abre la gestión de liquidaciones
  Entonces ve el botón Anular deshabilitado con el aviso "Solo un administrador puede anular liquidaciones"
  Y si intenta anular por otra vía, se rechaza y nada cambia
  Dado un usuario Cliente o Delivery
  Cuando intenta anular una liquidación
  Entonces se rechaza el acceso y nada cambia
```

No se crea la acción "Borrar".

### HU-9 Resumen del PDF con filas de anticipo y deuda — **Must**

Como empresa cliente, quiero ver en el PDF la deuda anterior, cuánto anticipo se aplicó y cuánto me queda, para entender el resultado del corte.

```gherkin
Escenario: Orden de filas
  Dado una liquidación guardada a partir de esta versión
  Cuando se imprime
  Entonces el resumen muestra, en este orden: Total de las facturas, − Facturas ya pagadas, = Total recolectado por SLS,
    − Entregas a domicilio SLS, − Envíos nacionales SLS, − Deuda anterior (solo si es > 0), = Neto antes de anticipo,
    + Anticipo aplicado, Anticipo restante
  Y luego el cuadro del resultado, y debajo la nota del anticipo
  Y ya no aparece el cuadro "NETO A ENTREGAR A LA EMPRESA"

Escenario: Neto negativo con signo
  Dado neto_antes_anticipo = −1,900.00
  Cuando se imprime
  Entonces la fila "Neto antes de anticipo" muestra "− RD$ 1,900.00"

Escenario: Subtexto del neto sin deuda
  Dado deuda anterior 0
  Entonces el subtexto de "Neto antes de anticipo" es "Recolectado menos los cargos de servicio"

Escenario: Subtexto del neto con deuda (ADR 004, decisión D-8)
  Dado deuda anterior RD$ 400.00
  Entonces el subtexto de "Neto antes de anticipo" es "Recolectado menos la deuda anterior y los cargos de servicio"

Escenario: Subtexto de anticipo aplicado sin deuda
  Dado anticipo disponible RD$ 3,000.00 y deuda anterior 0
  Entonces el subtexto es "Disponible RD$ 3,000.00 · cubre cargos de servicio"

Escenario: Subtexto de anticipo aplicado con deuda
  Dado anticipo disponible RD$ 3,000.00 y deuda anterior RD$ 400.00
  Entonces el subtexto es "Disponible RD$ 3,000.00 · cubre cargos de servicio y deuda anterior"
```

### HU-10 Cuadro del resultado según el signo — **Must**

Como empresa cliente, quiero un cuadro que diga claramente quién transfiere a quién, para pagar o cobrar sin interpretar números.

```gherkin
Escenario: Resultado positivo (casos 1, 3, 5, 7)
  Dado RESULTADO > 0 y empresa "Valery Fashion Dreams"
  Entonces el cuadro es verde con flecha a la derecha
  Y el título es "SMART LOGISTIC SOLUTIONS DEBE TRANSFERIR A VALERY FASHION DREAMS"
  Y el subtexto es "Monto que SLS le entrega a la empresa por lo recolectado en este corte"
  Y el monto es "RD$ <RESULTADO>"

Escenario: Resultado negativo (casos 2, 6)
  Dado RESULTADO = −1,400.00
  Entonces el cuadro es rojo con flecha a la izquierda
  Y el título es "VALERY FASHION DREAMS DEBE TRANSFERIR A SMART LOGISTIC SOLUTIONS"
  Y el subtexto es "El cobro del servicio fue mayor que lo recolectado en este corte"
  Y aparece el recuadro "Transferir a: Smart Logistic Solutions M&D SRL · RNC 133-64566-1 · Enviar comprobante al 849-571-0999"
  Y el monto es "RD$ 1,400.00" (sin signo menos)

Escenario: Datos del recuadro rojo configurables
  Dado que cambia la razón social, el RNC o el teléfono de comprobantes
  Cuando se actualiza la configuración del servidor (Web.config, decisión del dueño)
  Entonces el recuadro muestra los datos nuevos sin cambiar el sistema

Escenario: Resultado cero (caso 4)
  Dado RESULTADO = 0.00
  Entonces el cuadro es gris con ícono de check
  Y el título es "CUENTA SALDADA"
  Y el subtexto es "Nadie debe nada en este corte"
  Y el monto es "RD$ 0.00"
```

### HU-11 Nota del anticipo — **Must**

```gherkin
Escenario: Cubrió todos los cargos y queda saldo (casos 1, 5)
  Dado deuda 0, cargos 1,900.00, aplicado 1,900.00, restante 1,100.00
  Entonces la nota dice "Los cargos de servicio (RD$ 1,900.00) se cubrieron completos con su anticipo. Le queda RD$ 1,100.00 disponible."

Escenario: Cubrió todos los cargos y se agotó
  Dado deuda 0, cargos 1,900.00, disponible 1,900.00, aplicado 1,900.00, restante 0.00
  Entonces la nota dice "Los cargos de servicio (RD$ 1,900.00) se cubrieron completos con su anticipo. Le queda RD$ 0.00 disponible. Su anticipo se agotó."

Escenario: Cubrió una parte de los cargos (casos 2, 6)
  Dado deuda 0, disponible 500.00 y cargos 1,900.00
  Entonces la nota dice "Su anticipo cubrió RD$ 500.00 de RD$ 1,900.00 en cargos de servicio. Su anticipo se agotó."

Escenario: Sin anticipo y sin deuda (casos 3, 4)
  Dado disponible 0.00 y deuda 0.00
  Entonces la nota dice "No tiene anticipo disponible. Los cargos de servicio se descontaron de lo recolectado."

Escenario: Sin anticipo y con deuda (ADR 004, decisión D-7)
  Dado disponible 0.00, cargos 1,900.00 y deuda 400.00
  Entonces la nota dice "No tiene anticipo disponible. Los cargos de servicio y la deuda anterior (RD$ 400.00) se descontaron de lo recolectado."

Escenario: Sin cargos ni deuda, con anticipo
  Dado cargos 0.00, deuda 0.00 y disponible 3,000.00
  Entonces la nota dice "No hubo cargos de servicio en este corte. Le queda RD$ 3,000.00 disponible."

Escenario: Cubrió cargos y deuda (caso 7)
  Dado cargos 1,900.00, deuda 400.00, aplicado 2,300.00, restante 700.00
  Entonces la nota dice "Su anticipo cubrió los cargos de servicio (RD$ 1,900.00) y la deuda anterior (RD$ 400.00). Le queda RD$ 700.00 disponible."
  Y si el restante es 0.00 se añade "Su anticipo se agotó."

Escenario: Cubrió una parte de cargos y deuda
  Dado cargos 1,900.00, deuda 400.00 y disponible 1,000.00
  Entonces la nota usa la versión parcial con el monto aplicado (1,000.00) y el total a cubrir (2,300.00) y termina en "Su anticipo se agotó."
```

[Probable] Texto exacto de la versión parcial con deuda: el dueño pidió "la versión parcial" sin dar la redacción. Propuesta para UX: "Su anticipo cubrió RD$ 1,000.00 de RD$ 2,300.00 en cargos de servicio y deuda anterior. Su anticipo se agotó." (ver sección 9).

### HU-12 Página 2: barra TOTAL GENERAL y nota final — **Must**

```gherkin
Escenario: Barra de totales
  Dado la liquidación del caso 1 con 6 paquetes
  Entonces la barra muestra "TOTAL GENERAL · 6 paquetes | Envíos 1,900.00 | Anticipo aplicado 1,900.00 | Recolectado 7,200.00"

Escenario: Envíos con "No cobrar envíos"
  Dado "No cobrar envíos" activo para Nacionales (700.00) y domicilio cobrado 1,200.00
  Entonces la barra muestra "Envíos 1,200.00" (lo efectivamente cobrado)

Escenario: Nota final
  Entonces la nota final dice exactamente:
    "Este documento resume los valores recolectados por SLS, los cargos por servicio de envío y el anticipo aplicado en la fecha de corte indicada. Las facturas marcadas como PAGADA fueron cobradas directamente por la empresa y no forman parte del monto recolectado. El anticipo se usa para cubrir los cargos de servicio de SLS y el saldo restante queda para los próximos cortes."
```

### HU-13 Pantalla web de liquidación con las mismas líneas — **Must**

Como usuario que liquida, quiero ver en pantalla, antes de guardar, las mismas filas nuevas, el cuadro del resultado y la nota del anticipo que tendrá el PDF, para detectar errores antes de imprimir.

```gherkin
Escenario: Pantalla y PDF coinciden
  Dado una liquidación generada en pantalla
  Cuando la guardo e imprimo
  Entonces deuda anterior, neto antes de anticipo, anticipo disponible, aplicado, restante, resultado, color y texto del cuadro y nota del anticipo son idénticos en pantalla y PDF
```

### HU-14 Reimpresión de liquidaciones anteriores a esta versión — **Must**

```gherkin
Escenario: Formato antiguo
  Dado una liquidación guardada antes de esta versión
  Cuando se reimprime
  Entonces se imprime con el formato anterior ("NETO A ENTREGAR A LA EMPRESA"), sin filas de anticipo ni de deuda
```

### HU-15 Cierre de anticipo cuando la empresa sale de SLS — **Should**

Como administrador, quiero cerrar el anticipo de una empresa que deja SLS, para cobrar su deuda pendiente con el saldo y devolverle el resto.

```gherkin
Escenario: Cierre con deuda y remanente
  Dado una empresa con saldo RD$ 2,000.00 y deuda PENDIENTE de RD$ 400.00 (N.º 684)
  Cuando un administrador ejecuta el cierre de anticipo con nota "Fin de contrato"
  Entonces RD$ 400.00 se aplican a la deuda y la N.º 684 deja de estar PENDIENTE
  Y se registra una "devolución a la empresa" de RD$ 1,600.00 con fecha, monto, usuario y nota
  Y el saldo de anticipo queda en RD$ 0.00
  Y ambos movimientos aparecen en el historial de la empresa

Escenario: Cierre sin deuda
  Dado saldo RD$ 700.00 y sin deuda PENDIENTE
  Cuando se ejecuta el cierre
  Entonces se registra una devolución de RD$ 700.00 y el saldo queda en 0.00

Escenario: Solo administradores
  Dado un usuario que no es administrador
  Cuando intenta ejecutar el cierre
  Entonces la acción no está disponible o se rechaza
```

Prioridad Should porque el dueño la añadió como nueva y no bloquea el cálculo de la liquidación; el dueño puede subirla a Must. (El ADR 004, decisión D-13, la incluye en esta entrega.)

### HU-16 Anticipo en la lista de liquidaciones — **Could**

```gherkin
Escenario: Columnas visibles
  Dado la consulta de liquidaciones de una empresa
  Entonces cada fila muestra su anticipo_aplicado y su deuda anterior con 2 decimales (0.00 en anuladas)
  Y las liquidaciones en rojo muestran el estado de su deuda (PENDIENTE / cobrada en N.º X / pagada por transferencia / pagada en factura N.º X)
```

### HU-17 Notas de versión — **Must** (regla del proyecto)

```gherkin
Escenario: Novedades
  Dado que la entrega cambia algo visible
  Entonces existe una entrada "Nuevo" en las novedades de la versión que explica el anticipo y el arrastre de deuda en lenguaje sencillo, con "Dónde:" (ficha de empresa y liquidación)
  Y el aviso de novedades solo cambia para los usuarios Internos
```

## 4. Modelo visual del PDF (referencia obligatoria)

Modelos: `Liquidacion 683 Valery Fashion con anticipo.pdf` (caso verde) y `Ejemplo liquidacion empresa debe pagar.pdf` (caso rojo), entregados por el cliente el 05/12/2026. El encabezado, tarjetas, filas existentes y tablas de detalle **no cambian** respecto al PDF actual. La pantalla web (HU-13) reproduce las mismas filas, el cuadro y la nota.

### Página 1

1. **Encabezado** (sin cambios): logo SLS, "Servicios Logísticos Especializados", etiqueta "LIQUIDACIÓN DE ENTREGAS", "N.º 683".
2. **Tarjetas** (sin cambios): EMPRESA / TIENDA, FECHA DE CORTE, GENERADO POR, FECHA DE REGISTRO; PAQUETES, ENTREGAS A DOMICILIO, ENVÍOS NACIONALES.
3. **RESUMEN DE LA LIQUIDACIÓN**: cada fila lleva signo a la izquierda, ícono, título en negrita, subtexto gris, contador en píldora gris (si aplica) y monto a la derecha.

| # | Signo | Título | Subtexto | Contador | Fondo | Color del monto |
|---|---|---|---|---|---|---|
| 1 | (ninguno) | Total de las facturas | Valor de todos los paquetes incluidos | sí | blanco | negro |
| 2 | − (rojo) | Facturas ya pagadas | Cobradas directamente por la empresa | sí | blanco | rojo |
| 3 | = (verde) | Total recolectado por SLS | Cobrado a los clientes en la entrega | sí | verde claro | verde |
| 4 | − (rojo) | Entregas a domicilio SLS | "4 entregas × RD$ 300.00" | sí | blanco | rojo |
| 5 | − (rojo) | Envíos nacionales SLS | Según tarifa de cada destino | sí | blanco | rojo |
| 5b **NUEVA, solo si deuda > 0** | − (rojo) | Deuda anterior | Indica la(s) liquidación(es) de origen (redacción: UX) | no | blanco (UX, mismo estilo que el resto) | rojo |
| 6 **NUEVA** | = (verde) | Neto antes de anticipo | "Recolectado menos los cargos de servicio"; con deuda > 0, "Recolectado menos la deuda anterior y los cargos de servicio" (ADR 004, D-8) | no | verde-azulado claro (color primario suave) | verde-azulado (primario); si es negativo, "− RD$ 1,900.00" |
| 7 **NUEVA** | + (verde) | Anticipo aplicado | "Disponible RD$ X · cubre cargos de servicio" o, con deuda, "… · cubre cargos de servicio y deuda anterior" | no | lila claro; ícono alcancía lila | morado |
| 8 **NUEVA** | (ninguno, sin ícono) | Anticipo restante (título en lila/morado suave, no negrita) | Saldo para próximos cortes · solo informa, no entra en la suma | no | misma franja lila que la fila 7 (comparten bloque) | gris-morado, más suave |

[Seguro] Los modelos del cliente no tienen la fila "Deuda anterior"; UX la define con el mismo estilo que las demás filas del resumen.

4. **Cuadro del resultado** (reemplaza a "NETO A ENTREGAR A LA EMPRESA"), ancho completo, pegado debajo de la franja lila:
   - **Verde** (RESULTADO > 0): fondo verde intenso, a la izquierda cuadro blanco redondeado con flecha → verde; título en mayúsculas y blanco, con el nombre de la empresa en mayúsculas (puede ocupar 2 líneas); subtexto blanco pequeño; monto grande en blanco a la derecha, "RD$ 7,200.00".
   - **Rojo** (RESULTADO < 0): fondo rojo intenso, cuadro blanco con flecha ← roja; título y subtexto en blanco; debajo del subtexto, una píldora rojo oscuro con "Transferir a: <razón social> · RNC <RNC> · Enviar comprobante al <teléfono>" (valores de configuración); monto grande en blanco, "RD$ 1,400.00", sin signo.
   - **Gris** (RESULTADO = 0): fondo gris, ícono check, "CUENTA SALDADA", "Nadie debe nada en este corte", "RD$ 0.00". [Especulando] No hay modelo visual del gris; UX lo define con la misma estructura.
5. **Nota del anticipo**: recuadro separado, fondo lila claro con borde lila, ícono alcancía lila a la izquierda y texto gris oscuro. En las variantes "Le queda RD$ X disponible", el monto restante va en negrita.

### Página 2

1. **DETALLE · Entregas a domicilio** (sin cambios): píldora "4 entregas"; columnas # · FACTURA · CLIENTE · DESTINO / TERMINAL O CIUDAD · ENVÍO · RECOLECTADO; las facturas pagadas muestran la píldora azul "PAGADA"; fila "SUBTOTAL ENTREGAS A DOMICILIO".
2. **DETALLE · Envíos nacionales** (sin cambios): píldora "2 envíos"; mismas columnas; fila "SUBTOTAL ENVÍOS NACIONALES".
3. **Barra TOTAL GENERAL** (cambia): fondo verde-azulado claro, texto primario en negrita: "TOTAL GENERAL · 6 paquetes" — "Envíos 1,900.00" (cargo efectivamente cobrado) — "Anticipo aplicado 1,900.00" — "Recolectado 7,200.00".
4. **Nota final** (texto nuevo, ver HU-12) en recuadro gris claro con ícono; "PAGADA" en negrita.
5. **Firmas** (sin cambios): "Entregado por (SLS)" y "Recibido por (Empresa)", cada una con "Nombre · Cédula · Fecha".

Notas sobre los modelos:
- [Seguro] El texto "EJEMPLO DE PRUEBA · NO VÁLIDO" del modelo rojo es una marca de la muestra; **no** debe aparecer en las liquidaciones reales.
- [Seguro] RNC y teléfono se muestran con guiones: "133-64566-1" y "849-571-0999".
- [Seguro] Formato de montos: "RD$ 1,900.00" (separador de miles coma, 2 decimales); en la barra de la página 2 van sin "RD$".

## 5. Fuera de alcance

- Cambios en cómo se calcula hoy el recolectado, las facturas pagadas, las tarifas de envío o el interruptor "No cobrar envíos".
- Editar o borrar liquidaciones (una liquidación guardada solo se anula y se genera de nuevo).
- Anular liquidaciones que no sean la última vigente de la empresa o que no estén en PENDIENTE; recalcular liquidaciones posteriores.
- Recargas negativas o ajustes manuales del saldo (las correcciones se hacen anulando la recarga).
- Devoluciones de anticipo fuera del cierre de anticipo (HU-15).
- Carga del anticipo de empresas que ya pagaron antes de esta versión: es un paso operativo del administrador (recarga inicial), no una migración del sistema.
- Recalcular o reformatear liquidaciones guardadas antes de esta versión.
- Cambios en el reporte "Liquidación de costos" de empresas y en la facturación. (Excepción por decisión del dueño del 05/12/2026: el ajuste de la factura SLS de una liquidación, ver sección 8, punto 16.)
- Pagos parciales de la deuda desde la factura y corrección de un pago de factura que ya saldó una deuda.
- Envío automático del PDF a la empresa (correo/WhatsApp).

## 6. Métrica de éxito

- 7 de 7 casos de prueba (los 6 del cliente y el caso 7 con deuda) y la prueba de saldo dan exactos al centavo (verificable en QA).
- 0 empresas con saldo de anticipo negativo.
- 100 % de las empresas cumplen: saldo = Σ recargas vigentes − Σ anticipo_aplicado de liquidaciones no anuladas − Σ cierre (diferencia 0.00).
- 0 liquidaciones en rojo cobradas dos veces (cada deuda queda en un solo estado: PENDIENTE, cobrada en una liquidación, pagada por transferencia o pagada en su factura).
- 100 % de los PDF reimpresos muestran los mismos valores que tenían al guardarse.
- 100 % de coincidencia de montos, color del cuadro y nota entre pantalla y PDF.
- 0 liquidaciones guardadas en las que se haya digitado a mano el anticipo disponible o la deuda anterior.
- 0 facturas de liquidación con pagos ficticios de efectivo o transferencia para cubrir lo pagado con anticipo o compensado.
- 0 facturas de liquidación cuya suma de pagos supere su total.

## 7. Hallazgos técnicos para el arquitecto

- [Seguro] Estado inconsistente: el procedimiento que factura (`sp_Factura_Insertar`) escribe `'FACTURADO'`, pero el filtro de `sp_Entrega_Liquidacion_Consultar` y la vista usan `'FACTURADA'`. Afecta la regla "solo PENDIENTE se anula" y la consulta por estado.
- [Seguro] El volcado `mssql_database\Store Procedure\dbo.sp_Entrega_Liquidacion_Insertar.StoredProcedure.sql:94` todavía usa `ABS(...)` (versión anterior a la migración 007), mientras que la migración 010 compara el neto con signo. Hay que confirmar qué versión corre en producción antes de modificarlo.
- [Seguro] Hoy no existe arrastre de deuda: cada liquidación solo suma facturas no liquidadas y no lee liquidaciones anteriores; TOTAL_NETO negativo se guarda tal cual. El pago vive en `FACTURAS.ESTADO_PAGO` a través de `ENTREGA_LIQUIDACION.NFACTURA`, no en la liquidación.

## 8. Decisiones del dueño (05/12/2026)

1. **Editar liquidación guardada**: no se edita. Se anula y se genera de nuevo.
2. **Borrar**: no se crea. Basta con Anular, que sigue limitado a PENDIENTE.
3. **Anulación intermedia**: solo se puede anular la última liquidación vigente de cada empresa. No se recalculan liquidaciones posteriores.
4. **Fecha de corte anterior**: se bloquea generar una liquidación con fecha de corte anterior a la última vigente de la empresa.
5. **Recargas**: solo las registran administradores.
6. **Ajustes**: no hay recargas negativas. Una recarga errónea se corrige anulándola, y queda registrado quién la anuló.
7. **Datos de la recarga**: fecha de depósito (digitada, por defecto hoy), nota opcional y número de comprobante opcional, más quién la registró y cuándo.
8. **Pantalla web**: muestra las mismas filas nuevas, el cuadro del resultado y la nota del anticipo que el PDF (HU-13 pasa a Must).
9. **"No cobrar envíos"**: ese cargo vale 0 y no consume anticipo. La barra "Envíos X" muestra lo efectivamente cobrado.
10. **Cargos = 0 (sin deuda anterior) con anticipo**: la nota dice "No hubo cargos de servicio en este corte. Le queda RD$ X disponible."
11. **Liquidaciones anteriores a esta versión**: se reimprimen con el formato antiguo, sin anticipo.
12. **Empresas que ya pagaron anticipo**: un administrador lo carga como recarga inicial (paso operativo, fuera del alcance del sistema).
13. **Cierre de anticipo** (nuevo): el administrador ejecuta el "cierre de anticipo". El saldo paga primero la deuda pendiente con SLS y el remanente se registra como "devolución a la empresa" (fecha, monto, usuario, nota). El saldo queda en 0 y el movimiento aparece en el historial (HU-15).
14. **Datos del recuadro rojo**: razón social "Smart Logistic Solutions M&D SRL", RNC "133-64566-1" y teléfono de comprobantes "849-571-0999" se configuran en el Web.config del servidor, no se escriben en el código.
15. **Arrastre automático de deuda** (nuevo): una liquidación en rojo genera deuda pendiente. La siguiente liquidación la muestra como "− Deuda anterior" antes de "= Neto antes de anticipo" y, al guardarse, marca las rojas como cobradas. Un administrador puede marcar una roja como pagada por transferencia para que no se arrastre. Si se anula la liquidación que arrastró la deuda, esta vuelve a pendiente. El anticipo cubre cargos y deuda anterior (fórmulas de la sección 2, caso 7, HU-6, HU-7 y HU-11).
16. **Factura SLS de la liquidación sin doble cobro** (HU-18 del ADR; agregado por decisión del dueño 05/12/2026; diseño aprobado en ADR 004 §15, con las validaciones V-1 a V-5 y la decisión D-14 del 05/12/2026):
    - **V-1 ITBIS:** los cargos de envío **no llevan ITBIS**. La factura de una liquidación sale con ITBIS 0 sobre esos cargos, calculado en el servidor, y la liquidación los descuenta sin ITBIS. Las fórmulas de la sección 2 y los 7 casos no cambian.
    - **V-2 Anticipo:** el anticipo es una **forma de pago, no un descuento**. El depósito del anticipo no lleva comprobante fiscal propio.
    - **D-14 Pago en dinero al facturar** (decisión del dueño 05/12/2026, tras el code review): "por lo general, la administración aplica el pago por transferencia o en efectivo al momento de facturar la liquidación". Si la factura de una liquidación roja recibe un pago en efectivo o transferencia, al emitirla o después, ese pago marca la deuda de esa liquidación como pagada (igual que "Marcar pagada"), con usuario, fecha y hora y la referencia "Pago en factura N.º X", y el siguiente corte ya no la arrastra. El pago debe cubrir **exactamente** lo pendiente: no se aceptan pagos parciales ni de más. Si la deuda ya se cobró en un corte siguiente, ya se marcó pagada o se cerró con anticipo, no se acepta dinero en la factura. Una deuda pagada en la factura no se puede desmarcar ni anular desde la liquidación.

    Criterio de aceptación:

```gherkin
Escenario: La factura no vuelve a cobrar lo que pagó el anticipo o el corte
  Dado una liquidación guardada con esta versión y facturada
  Entonces la factura conserva su valor fiscal: subtotal = cargos cobrados del corte, ITBIS = 0.00 y total = subtotal, calculados en el servidor y sin descuentos por anticipo
  Y registra automáticamente como pagado lo cubierto con anticipo ("Pagado con anticipo") y lo descontado de lo recolectado ("Compensado en liquidación")
  Y queda PAGADA si esos pagos cubren el total, o pendiente solo por la diferencia (por ejemplo, la deuda de una liquidación roja)
  Y cuando esa deuda se cobra en el corte siguiente, se marca pagada por transferencia ("Transferencia de deuda") o se cubre con el cierre de anticipo, la factura refleja el pago sin digitar efectivo ni transferencia
  Y si se anula la liquidación que cobró la deuda o se desmarca el pago, la factura vuelve a mostrar el pendiente
  Y el servidor rechaza una factura de liquidación con montos distintos de los cargos de esa liquidación, con ITBIS distinto de 0, o una segunda factura para la misma liquidación

Escenario: Caso 1 facturado
  Dado la liquidación del caso 1 (cargos 1,900.00 cubiertos con anticipo)
  Cuando se factura
  Entonces subtotal 1,900.00, ITBIS 0.00, total 1,900.00, "Pagado con anticipo" 1,900.00 y estado PAGADA

Escenario: Pago en dinero al facturar una liquidación roja salda la deuda (D-14)
  Dado la liquidación N.º 684 del caso 6, con deuda PENDIENTE de RD$ 400.00
  Cuando se emite su factura con transferencia de RD$ 400.00
  Entonces la factura queda PAGADA (anticipo 1,000.00 + compensado 500.00 + transferencia 400.00 = total 1,900.00)
  Y la deuda de la N.º 684 queda pagada con la referencia "Pago en factura N.º X", el usuario y la fecha y hora
  Y la siguiente liquidación de la empresa no muestra deuda anterior

Escenario: Pago en dinero después de facturar (D-14)
  Dado la factura de la N.º 684 emitida con RD$ 400.00 pendientes
  Cuando se registra su pago en efectivo por RD$ 400.00
  Entonces la factura queda PAGADA y la deuda de la N.º 684 queda pagada en la misma operación

Escenario: Pago parcial o de más (D-14)
  Dado una factura de liquidación con RD$ 400.00 pendientes
  Cuando se intenta registrar un pago de RD$ 300.00 o de RD$ 500.00
  Entonces se rechaza con un mensaje que indica el monto exacto a pagar y ni la factura ni la deuda cambian

Escenario: Deuda ya cobrada (D-14)
  Dado que la deuda de la N.º 684 ya se cobró en la liquidación N.º 700 (o se marcó pagada, o se cerró con anticipo)
  Cuando se intenta registrar dinero en la factura de la N.º 684
  Entonces se rechaza con un mensaje que indica dónde se cobró

Escenario: Deuda pagada en factura no se desmarca ni se anula (D-14)
  Dado la deuda de la N.º 684 pagada en la factura N.º X
  Cuando un administrador intenta desmarcarla o anular la liquidación
  Entonces se rechaza con el mensaje "El pago de esta deuda está registrado en la factura N.º X"

Escenario: Los pagos nunca superan el total
  Dado cualquier factura de liquidación
  Entonces la suma de efectivo, transferencia, pagado con anticipo, compensado y transferencia de deuda es menor o igual que su total
  Y el reporte 607 nunca declara más que el total facturado

Escenario: Registrar una recarga no emite comprobante fiscal
  Dado un administrador que registra una recarga de anticipo
  Entonces no se crea ninguna factura ni NCF por esa recarga
```

17. **Anular liquidación solo para administradores** (decisión del dueño 05/12/2026, tras el code review; ADR 004, D-15): solo un administrador (Interno con permiso administrativo) puede anular una liquidación, igual que las demás acciones que mueven dinero. Un Interno que no es administrador ve el botón Anular deshabilitado con un aviso. Cliente y Delivery no tienen acceso. Ver HU-8.

## 9. Puntos menores para cerrar en UX (no bloquean el ADR)

- Redacción exacta del subtexto de "− Deuda anterior" (propuesta: "De la liquidación N.º 684" / "De las liquidaciones N.º 684 y 690").
- Redacción exacta de la nota parcial con deuda (propuesta en HU-11).
- [Especulando] Cierre de anticipo con saldo menor que la deuda pendiente: cómo queda la deuda no cubierta (parcialmente pendiente). (El ADR 004, decisión D-6, la resolvió con la opción A.)

Resueltos y retirados de esta lista: el subtexto de "Neto antes de anticipo" con deuda y la nota con deuda y sin anticipo quedaron fijados por el dueño en el ADR 004, decisiones D-8 y D-7 (05/12/2026). Ver HU-9 y HU-11.

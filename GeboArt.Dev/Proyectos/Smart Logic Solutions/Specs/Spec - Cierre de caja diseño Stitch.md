---
tipo: spec
proyecto: Smart Logic Solutions
feature: cierre-de-caja-diseno-stitch
estado: APROBADA
fecha: 2026-12-13
aprobada: 2026-12-13
issue: pendiente (continúa el #136)
tags: [smart-logic-solutions, spec]
---

# Spec - Cierre de caja diseño Stitch

Proyecto: [[Proyectos/Smart Logic Solutions/Inicio]] · Base (lo ya entregado, no se repite): [[Spec - Rediseño Cierre de caja]] (#136), [[UX - Rediseño Cierre de caja]], [[ADR 015 - Rediseño Cierre de caja]], [[Dev - Entrega 2 Cierre frontend]], [[Fix - Resumen y aviso de novedades del cierre]], [[Spec - Modificar cierre de caja con autorizacion]] (#122), [[Spec - Retiro parcial de efectivo]] (#130), [[Fix - Cierre de caja por fecha de recepcion]] (#125).

Estado: **APROBADA 13/12/2026** por el dueño con alcance acotado: **solo adaptar la estructura y la maquetación de la pantalla actual al diseño de Stitch, usando lo que ya existe. Nada de reglas, datos ni funciones nuevas.** Referencia visual: archivo HTML exportado de Stitch (local del dueño, tratado como datos; no se copia al repositorio).

## Registro
- rev. 1 (13/12/2026): propuesta con 11 historias y 12 preguntas abiertas.
- rev. 2 (13/12/2026, **APROBADA**): alcance reducido a reorganización visual; preguntas resueltas (sección 8); se retiran el código de supervisor, «Modo práctica», el «nuevo cuadre diario» como función, las definiciones nuevas del desglose de operaciones y el rediseño de Retiro e Historial.

## 0. Contexto verificado

- [Seguro] La pantalla actual ya tiene todo lo funcional que muestra Stitch: carga automática con hoy, «Actualizar», «—» sin datos, contador obligatorio por denominación (2000 a 1, sin centavos, 0 a 99,999), «Limpiar conteo», transferencias precargadas en solo lectura con leyenda, lista, chip por fila y «Verificar con el banco», efectivo a ciegas hasta confirmar el conteo, «Confirmar conteo» / «Corregir conteo», comparativa Contado / Sistema / Diferencia, retiros del día con disponible tras revelar, «Dinero de los mensajeros», «Ver cómo se calcula», notas (máximo 500), «Guardar e imprimir» con autorización de usuario y contraseña (#122, #134), avisos de cierre existente, anulado sin reemplazo y franja de Rehacer.
- [Seguro] La sección ① ya calcula: facturas recibidas, asignadas en la fecha, de días anteriores (con líneas por fecha y lista «Ver facturas»), órdenes ya pagadas (sin cobro), mensajeros, recepciones de dinero y transferencias por confirmar.
- [Seguro] El diseño Stitch organiza lo mismo en: barra de título con acciones, aviso, tres pasos tipo pestaña (1 Arqueo de efectivo, 2 Transferencias, 3 Retiros y mensajeros) con un panel visible a la vez, tarjetas por denominación con subtotal, tarjeta «Desglose de operaciones del cierre» con cuatro cifras, columna derecha «Resumen del cierre» con notas y botón «Confirmar y guardar cierre», y una ventana «Validación del cierre».
- [Seguro] Elementos de Stitch sin equivalente en SLS: «Modo práctica», reloj y chip de usuario en una barra global, columnas «Referencia» y «Banco» en transferencias, píldora «Conciliado con sistema», «Código de autorización de supervisor (PIN)», contador «0 / 250», botón «Registrar retiro» dentro del paso 3. Quedan fuera (sección 6).

## 1. Objetivo

Hacer la pantalla de cierre más corta y fácil de seguir adoptando la estructura del diseño de Stitch (tres pasos, resumen con el botón final, ventana de resultado), sin tocar ninguna regla aprobada. Beneficiario: el personal de caja; el dueño conserva todos los controles vigentes.

## 2. Alcance y correspondencia

| Elemento Stitch | Se construye con (ya existe) |
|---|---|
| Título, subtítulo, Fecha de recepción, Actualizar, Retiro de efectivo (principal), Imprimir | Encabezado actual; solo cambian el subtítulo, el orden y el estilo principal de «Retiro de efectivo» |
| Aviso informativo con etiqueta | Avisos actuales (cierre VÁLIDO con Ver/Rehacer/Anular/Reimprimir; anulado sin reemplazo; franja de Rehacer), con su texto actual y el aspecto del aviso de Stitch |
| Paso 1 Arqueo de efectivo | Sección ② (contador) + tarjeta de desglose de operaciones con los datos de ① |
| Paso 2 Transferencias | Sección ③ completa |
| Paso 3 Retiros y mensajeros | Bloques de ⑤: retiros del día, disponible (tras revelar), «Dinero de los mensajeros», «Ver cómo se calcula» |
| Resumen del cierre | Resumen actual + notas de ⑥ + botón de acción del paso actual |
| Validación del cierre | Comparativa de ⑤ + guardado de ⑥ + autorización actual |

## 3. Reglas

- **RS-1 Sin cambios de reglas.** Se mantienen íntegras RN-1 a RN-18 de [[Spec - Rediseño Cierre de caja]], las reglas del #122 (un cierre VÁLIDO por fecha, plazos, autorizador válido, bloqueo de 5 intentos y 15 minutos, auditoría, datos frescos) y del #130 (retiros).
- **RS-2 Sin datos nuevos.** Toda cifra, estado o texto mostrado sale de lo que la pantalla ya recibe o calcula hoy. Ninguna respuesta del servidor cambia por esta iteración.
- **RS-3 Nada se pierde.** Todo dato y toda acción visibles hoy siguen disponibles en algún paso, en el resumen o en la ventana de validación, en todos los anchos.
- **RS-4 Etiquetas derivadas.** Los estados de los pasos y la insignia del resumen usan los estados que la pantalla ya calcula (Pendiente / En curso / Hecho / Bloqueado y los modos a ciegas, revelado, guardado y Rehacer); las etiquetas de Stitch se ajustan a ellos.

## 4. Historias de usuario

### HU-S1 Encabezado en una fila — **Must**

Como cajero, quiero las acciones del cierre en una sola fila bajo el título, para operar sin buscar botones.

```gherkin
Escenario: Encabezado en escritorio
  Dado un ancho de 1280 px o más
  Cuando abro «Cierre de caja»
  Entonces veo el título «Cierre de Caja y Cuadre Diario» y el subtítulo «Cuadre el efectivo físico, valide las transferencias bancarias, registre retiros y guarde el cierre del día»
  Y en la misma fila: «Fecha de recepción», «Actualizar», «Retiro de efectivo» e «Imprimir»
  Y «Retiro de efectivo» es el único botón con estilo principal del encabezado

Escenario: Comportamiento sin cambios
  Cuando uso cualquiera de esos controles
  Entonces hace exactamente lo mismo que hoy (carga automática, recarga, formulario de retiro del #130, impresión con «Solo resumen» por defecto)

Escenario: Pantalla pequeña
  Dado un ancho menor de 576 px
  Entonces «Retiro de efectivo» e «Imprimir» siguen en el menú «Más», como hoy
```

### HU-S2 Aviso con el aspecto de Stitch — **Must**

Como cajero, quiero ver el estado de la fecha en un aviso destacado, para saber si ya hay un cierre.

```gherkin
Escenario: Mismos casos y textos que hoy
  Dado una fecha con cierre VÁLIDO, una fecha cuyo cierre fue anulado sin reemplazo o el modo Rehacer
  Entonces se muestra el aviso actual de ese caso, con sus textos y acciones actuales (Ver, Rehacer, Anular, Reimprimir según permisos)
  Y con el aspecto de aviso informativo del diseño, con una etiqueta de texto del caso
  Y no existe ninguna acción para crear un segundo cierre VÁLIDO de la fecha
```

### HU-S3 Tres pasos con un panel a la vez — **Must**

Como cajero, quiero ver el cierre en tres pasos y abrir uno a la vez, para centrarme en lo que estoy haciendo.

```gherkin
Escenario: Pasos y contenido
  Dado la fecha cargada con facturas
  Entonces veo los pasos «1. Arqueo de efectivo», «2. Transferencias» y «3. Retiros y mensajeros»
  Y el paso 1 está abierto al cargar
  Cuando pulso un paso
  Entonces se muestra solo su panel y el paso queda marcado como activo
  Y el panel 1 contiene el contador y el desglose de operaciones
  Y el panel 2 contiene todo lo de la sección «Transferencias» actual, incluido «Verificar con el banco»
  Y el panel 3 contiene los retiros del día, el disponible (tras confirmar el conteo), «Dinero de los mensajeros» y «Ver cómo se calcula»

Escenario: Texto de cada paso con datos existentes
  Entonces el paso 1 muestra la cantidad de facturas recibidas («158 órdenes · Conteo físico»)
  Y el paso 2 la cantidad y el total de transferencias que ya muestra la sección actual
  Y el paso 3 la cantidad de retiros del día que ya muestra la lista actual

Escenario: Estado de cada paso
  Entonces cada paso muestra, con texto, el estado que hoy tiene su sección: paso 1 = sección del contador, paso 2 = sección de transferencias, paso 3 = sección de resultado y retiros
  Y ningún paso muestra un monto que hoy esté oculto a ciegas

Escenario: Retiros
  Dado el panel 3
  Entonces no hay botón propio para registrar retiros; el texto indica usar «Retiro de efectivo» (regla vigente)
```

### HU-S4 Contador en tarjetas — **Must**

Como cajero, quiero contar cada denominación en su tarjeta con el subtotal debajo, para revisar el conteo de un vistazo.

```gherkin
Escenario: Tarjetas
  Entonces veo «Total efectivo contado» sobre una cuadrícula de 10 tarjetas: RD$ 2,000, 1,000, 500, 200, 100, 50, 25, 10, 5 y 1
  Y cada tarjeta tiene su cantidad y, debajo, su subtotal, que se actualizan al escribir como hoy
  Y existe «Limpiar» con la confirmación actual

Escenario: Reglas iguales
  Entonces valen las mismas validaciones, mensajes, teclado, botones − / + y solo lectura tras confirmar que hoy
  Y el total sigue mostrando «—» mientras no hay datos y RD$ 0.00 solo si el valor real es cero
```

### HU-S5 Desglose de operaciones con datos existentes — **Must**

Como cajero, quiero ver en el paso 1 cuántas órdenes tiene el cierre y de dónde vienen, para saber qué estoy cuadrando.

```gherkin
Escenario: Tarjetas con datos actuales
  Entonces la tarjeta «Desglose de operaciones del cierre» muestra:
    | Etiqueta               | Dato actual                                                   |
    | Total órdenes          | Facturas recibidas                                            |
    | Órdenes del día        | Asignadas en la fecha                                         |
    | Días anteriores        | De días anteriores                                            |
    | Pendientes / Sin cobro | Transferencias por confirmar / Órdenes ya pagadas (sin cobro) |
  Y las cantidades coinciden con las que hoy muestra la sección ① (diferencia 0)

Escenario: Ver desglose
  Cuando pulso «Ver desglose»
  Entonces veo las líneas por fecha de asignación y la lista de facturas de días anteriores que hoy abre «Ver facturas»

Escenario: Sin pérdida
  Entonces mensajeros y recepciones de dinero siguen visibles en esta tarjeta o en su desglose

Escenario: A ciegas
  Entonces la tarjeta solo muestra cantidades antes de confirmar el conteo, como hoy
```

### HU-S6 Resumen con retiros, total declarado y notas — **Must**

Como cajero, quiero en la columna del resumen las cifras, las notas y el botón final, para cerrar sin desplazarme.

```gherkin
Escenario: Filas
  Entonces el resumen muestra Efectivo, Transferencias, «Retiros del día» (cantidad y monto de la lista actual) y «Total declarado»
  Y «Total declarado» es el mismo valor que hoy se muestra como total contado
  Y antes de confirmar el conteo, lo del sistema y la diferencia muestran «Se verá al confirmar el conteo» como hoy

Escenario: Insignia del resumen
  Entonces la insignia indica con texto el modo actual de la fecha («Arqueo ciego», revelado, guardado o Rehacer)

Escenario: Notas
  Entonces «Notas u observaciones del cuadre» está en el resumen con un contador «n / 500»
  Y valen las reglas actuales (máximo 500; de 10 a 500 cuando se exigen)
```

### HU-S7 Botón «Confirmar y guardar cierre» con ventana de validación — **Must** (condicionada)

Como cajero, quiero un solo botón final que me muestre el resultado y me deje guardar, para terminar en menos pasos.

Condición del dueño: solo si se logra encadenando las acciones actuales (Confirmar conteo + Guardar) sin cambiar reglas. Si no, se mantiene el flujo actual de dos acciones con el aspecto nuevo (botón en el resumen y comparativa en ventana).

```gherkin
Escenario: Encadenado de las acciones actuales
  Cuando pulso «Confirmar y guardar cierre» con el conteo sin confirmar
  Entonces se ejecuta el «Confirmar conteo» actual (con su pregunta «¿No hay efectivo?» si el total es 0, su registro y sus errores)
  Y solo si se registra, se abre la ventana «Validación del cierre» con la comparativa actual (Contado / Sistema / Diferencia de efectivo, transferencias y total)

Escenario: Guardar desde la ventana
  Entonces la ventana ofrece el «Guardar e imprimir» actual
  Y si hoy se exigen observación y autorización (faltante o primer conteo con diferencia), se exigen igual con el flujo de usuario y contraseña actual
  Y si hoy no se exigen, no se piden

Escenario: Corregir
  Entonces la ventana ofrece «Corregir conteo» con el aviso actual «El cambio queda registrado»

Escenario: Cerrar sin guardar
  Cuando cierro la ventana
  Entonces la pantalla queda en el estado revelado actual y el botón reabre la ventana para guardar

Escenario: Rehacer
  Dado el modo Rehacer
  Entonces el botón y la ventana usan el «Guardar cambios» y la autorización actuales

Escenario: Equivalencia
  Entonces para un mismo conteo el cierre guardado (montos, desglose, observación, autorizador, auditoría) es idéntico al que produce el flujo actual
```

### HU-S8 Sin pérdida de funciones en otros anchos — **Must**

```gherkin
Escenario: Responsive
  Dado anchos de 360, 768 y 1280 px
  Entonces están disponibles todos los datos y acciones de hoy
  Y en menos de 576 px se conservan la barra inferior y la hoja de resumen actuales
  Y entre 576 y 1199 px el resumen se mantiene a ancho completo como hoy (Fix 2.17.2)
  Y no aparece desplazamiento horizontal en ninguno de los tres anchos
```

### HU-S9 Accesibilidad — **Should**

```gherkin
Escenario: Teclado y lector
  Entonces los pasos se recorren y abren con teclado y anuncian cuál está activo
  Y la ventana de validación retiene el foco y lo devuelve al botón al cerrarse
  Y todo estado se indica con texto, no solo con color
  Y botones y campos miden al menos 44 × 44 px y el contraste es al menos 4.5:1
```

### HU-S10 Novedades — **Must** (regla del proyecto)

```gherkin
Escenario: Novedades
  Entonces las novedades explican en lenguaje sencillo, con «Dónde:», la nueva organización en tres pasos, las tarjetas del conteo, el resumen con notas y el botón final
  Y aclaran que no cambian las reglas del cierre
  Y se limitan a usuarios Internos y pasan el validador de notas
```

## 5. Prioridad MoSCoW

| Historia | Prioridad |
|---|---|
| HU-S1 Encabezado en una fila | Must |
| HU-S2 Aviso con el aspecto de Stitch | Must |
| HU-S3 Tres pasos con un panel a la vez | Must |
| HU-S4 Contador en tarjetas | Must |
| HU-S5 Desglose de operaciones con datos existentes | Must |
| HU-S6 Resumen con retiros, total declarado y notas | Must |
| HU-S7 Botón único con ventana de validación | Must si no cambia reglas; si no, flujo actual con aspecto nuevo |
| HU-S8 Sin pérdida en otros anchos | Must |
| HU-S9 Accesibilidad | Should |
| HU-S10 Novedades | Must |
| Todo lo de la sección 6 | Won't |

## 6. Fuera de alcance

- Cualquier regla, dato, cálculo o función nueva, y cualquier cambio en las respuestas del servidor.
- «Modo práctica», reloj y chip de usuario de la barra global de Stitch (son de la plantilla).
- Código o PIN de supervisor: se mantiene usuario y contraseña.
- Contador de 250 caracteres: se mantiene 500.
- «Nuevo cuadre diario» como función: solo se usan los avisos y el Rehacer actuales.
- Columnas «Referencia» y «Banco» y la píldora «Conciliado con sistema» en transferencias.
- Botón «Registrar retiro» dentro del paso 3.
- Rediseño del formulario de retiro y de la pantalla Historial.
- Tipografías y paleta de Stitch: se adopta la estructura, no una identidad visual nueva [Probable, deducido de «solo estructura/maquetación»].
- Cambios en el ticket, la Torre de control, la recepción y la Conciliación de pagos.

## 7. Métricas de éxito

- 0 cambios en las respuestas del servidor del cierre (comparación de contratos antes y después).
- 100 % de los datos y acciones de la pantalla actual presentes en la nueva (lista de comprobación de la sección 0 en 360, 768 y 1280 px).
- 100 % de las pruebas de regresión del #122, #124, #130 y #136 en verde, incluida la de «nada deducible a ciegas».
- Para un mismo conteo, 0 diferencias entre el cierre guardado con el flujo nuevo y con el actual (montos, desglose, observación, autorizador y auditoría).
- Las cantidades del desglose de operaciones coinciden al 100 % con las de la sección ① actual.

## 8. Decisiones del dueño (13/12/2026)

| # | Pregunta | Decisión |
|---|---|---|
| P1 | Largo de las notas | 500 caracteres (regla actual) |
| P2 | Código de supervisor | Usuario y contraseña (actual) |
| P3 | «Nuevo cuadre diario» | No existe como función; el aviso refleja el comportamiento actual con Rehacer / Reimprimir |
| P4 | Desglose de operaciones | Solo con datos que la pantalla ya tiene (HU-S5); lo demás fuera |
| P5, P6, P7, P11, P12 | Estados y etiquetas de los pasos, «N billetes», total declarado, insignia | Se derivan de lo que la pantalla ya calcula; «Total declarado» = el total que hoy se muestra |
| P8 | Guardado al cuadrar | Igual que hoy |
| P9 | «Modo práctica» | Fuera (es de la plantilla) |
| P10 | Retiro e Historial | Fuera de alcance |
| HU-S7 | Botón único | Solo reorganizando el flujo actual sin cambiar reglas; si no, flujo actual con aspecto nuevo |

Supuesto vigente [Probable]: «Pendientes» en el desglose de operaciones se lee como «Transferencias por confirmar», el único dato pendiente que ya muestra la sección ①.

Sin preguntas abiertas.

Spec aprobada por el dueño el 13/12/2026; lista para UX y ADR.

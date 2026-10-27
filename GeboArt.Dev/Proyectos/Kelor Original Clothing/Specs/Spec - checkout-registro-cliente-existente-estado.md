---
tags: [kelor, spec]
origen: "docs/specs/checkout-registro-cliente-existente-estado.md"
tipo: spec
proyecto: "Kelor Original Clothing"
estado: no determinado
fecha: null
adaptado: 2026-10-26
---

# Especificación de Requerimiento: Manejo de ESTADO de Cliente Existente en el Modal de Autenticación del Checkout

## Diagnóstico y Calibración Epistémica
- `[Seguro]` (según requisito del orquestador) El backend clasifica el correo y el teléfono introducidos y responde con un campo `ESTADO` con siete valores posibles: `NO_ENCONTRADO`, `OTP_REQUERIDO`, `VALIDACION_ASESOR_REQUERIDA`, `CUENTA_WEB_EXISTENTE`, `CORREO_EN_OTRA_CUENTA`, `ACTIVAR_CUENTA_EXISTENTE` y `SOLICITUD_REGISTRADA`.
- `[Seguro]` (según requisito del orquestador) La página `/registro` ya ofrece la acción correspondiente a cada `ESTADO` ("Solicitar validación", "Activar mi cuenta", "Iniciar sesión / Recuperar contraseña").
- `[Seguro]` (según requisito del orquestador) El modal de autenticación del checkout del carrito no ofrece esas acciones: ante `VALIDACION_ASESOR_REQUERIDA` solo muestra un error y la persona queda bloqueada en medio de la compra; ante `CUENTA_WEB_EXISTENTE` y `ACTIVAR_CUENTA_EXISTENTE` solo muestra el texto del mensaje.
- `[Seguro]` (según requisito del orquestador) Hoy el checkout decide qué mostrar interpretando el texto del mensaje en lugar del `ESTADO`, lo que hace que cualquier cambio de redacción en el backend rompa el flujo.
- `[Probable]` Cada cliente de tienda física bloqueado en el modal es una venta en riesgo de abandono, porque la única salida actual es abandonar el checkout e ir a `/registro`.
- `[Especulando]` Que el carrito "siga guardado" mientras un asesor valida la identidad (puede tardar horas o días) depende de cuánto tiempo y en qué dispositivo se conserva hoy el carrito; no está confirmado (ver Preguntas abiertas).

---

## 1. Objetivo
Que el modal de autenticación del checkout reaccione a cada `ESTADO` del backend con la misma acción que ofrece la página `/registro`, sin que el cliente salga del checkout ni pierda su carrito. Beneficiarios: clientes que compraron en la tienda física y quieren terminar su primera compra web conservando puntos y pedidos, y el negocio, que deja de perder ventas en este punto.

---

## 2. Historias de Usuario

### HU-01: Decisión por ESTADO y no por texto del mensaje (Must)
**Como** cliente que se registra o identifica en el checkout,
**quiero** que el modal me muestre siempre la acción correcta según la respuesta del sistema,
**para** no quedarme bloqueado si cambia la redacción de un mensaje.

### HU-02: Solicitar validación por asesor desde el checkout (Must)
**Como** cliente con historial en tienda física cuyo correo y teléfono no están vinculados,
**quiero** poder pulsar "Solicitar validación" dentro del modal del checkout,
**para** que un asesor confirme mi identidad sin tener que abandonar mi compra.

### HU-03: Confirmación de solicitud registrada con carrito conservado (Must)
**Como** cliente que acaba de solicitar la validación por asesor,
**quiero** ver un mensaje que me diga que un asesor me escribirá al correo y que mi carrito sigue guardado,
**para** saber qué pasará después y cómo retomar mi compra.

### HU-04: Pasar a iniciar sesión o recuperar contraseña dentro del modal (Must)
**Como** cliente que ya tiene cuenta web pero lo olvidó,
**quiero** que el modal me lleve a "Iniciar sesión" con mi correo ya rellenado, o a "Recuperar contraseña",
**para** terminar mi compra sin salir del checkout ni volver a escribir mis datos.

### HU-05: Activar cuenta existente desde el registro normal del checkout (Must)
**Como** cliente de tienda física que, por error, usó "Crear cuenta" en el checkout,
**quiero** que el modal me ofrezca "Activar mi cuenta" cuando el sistema detecte mi historial,
**para** conservar mis puntos y pedidos en vez de crear una cuenta duplicada.

### HU-06: Orientación cuando el correo pertenece a otro cliente (Should)
**Como** cliente cuyo correo está registrado a nombre de otra persona,
**quiero** que el modal me indique que use el correo con el que compré o que contacte a Servicio al Cliente,
**para** saber cómo seguir sin intentar a ciegas.

### HU-07: Flujos de OTP y cuenta nueva sin regresión (Must)
**Como** cliente sin historial o con correo y teléfono vinculados,
**quiero** que la creación de cuenta y la activación por código OTP sigan funcionando igual dentro del checkout,
**para** no verme afectado por este cambio.

### HU-08: Mensajes en el idioma del sitio (Must)
**Como** cliente que navega en español o en inglés,
**quiero** que todos los textos y acciones nuevos del modal aparezcan en el idioma que elegí,
**para** entender qué debo hacer.

---

## 3. Criterios de Aceptación (Gherkin)

### HU-01: Decisión por ESTADO y no por texto del mensaje
```gherkin
Escenario: La acción depende del ESTADO aunque cambie el mensaje
  Dado que el backend responde con ESTADO "CUENTA_WEB_EXISTENTE"
  Y un texto de mensaje distinto a cualquier texto conocido hoy
  Cuando el modal del checkout procesa la respuesta
  Entonces muestra las acciones "Iniciar sesión" y "Recuperar contraseña"
  Y la acción mostrada es la misma que con el texto de mensaje actual.

Escenario: Equivalencia con la página de registro
  Dado cada uno de los 7 valores de ESTADO definidos
  Cuando se envía el mismo correo y teléfono desde /registro y desde el modal del checkout
  Entonces en ambos lugares se ofrece la misma acción siguiente para el 100% de los 7 valores.

Escenario: ESTADO ausente o no reconocido
  Dado que el backend responde sin ESTADO o con un valor fuera de los 7 definidos
  Cuando el modal procesa la respuesta
  Entonces muestra el mensaje recibido del backend
  Y el cliente puede corregir sus datos y reintentar sin cerrar el modal
  Y el carrito no se modifica.
```

### HU-02: Solicitar validación por asesor desde el checkout
```gherkin
Escenario: Ofrecer la solicitud de validación
  Dado que el cliente está en la opción "He comprado antes en KELOR" del modal del checkout
  Y escribió un correo y un teléfono
  Cuando el backend responde con ESTADO "VALIDACION_ASESOR_REQUERIDA"
  Entonces el modal muestra el mensaje del backend explicando que se requiere validación de un asesor
  Y muestra el botón "Solicitar validación"
  Y no se presenta como un error que bloquee la compra
  Y no se envía ningún código OTP.

Escenario: Enviar la solicitud sin volver a escribir datos
  Dado que el modal muestra el botón "Solicitar validación"
  Cuando el cliente lo pulsa
  Entonces la solicitud se envía con el mismo correo y teléfono que escribió
  Y no se le pide escribirlos de nuevo
  Y el botón queda deshabilitado mientras la solicitud está en curso, evitando envíos duplicados.

Escenario: Fallo al registrar la solicitud
  Dado que el cliente pulsó "Solicitar validación"
  Cuando el backend no responde con ESTADO "SOLICITUD_REGISTRADA"
  Entonces el modal muestra el mensaje recibido
  Y el botón "Solicitar validación" vuelve a estar disponible para reintentar
  Y el cliente permanece en el checkout con su carrito intacto.
```

### HU-03: Confirmación de solicitud registrada con carrito conservado
```gherkin
Escenario: Confirmación tras registrar la solicitud
  Dado que el cliente pulsó "Solicitar validación"
  Cuando el backend responde con ESTADO "SOLICITUD_REGISTRADA"
  Entonces el modal muestra una confirmación que indica:
    | Contenido obligatorio                                                  |
    | Que la solicitud fue recibida                                          |
    | Que un asesor confirmará su identidad y le escribirá al correo indicado |
    | El correo al que se le escribirá                                       |
    | Que su carrito sigue guardado                                          |
  Y el botón "Solicitar validación" deja de mostrarse.

Escenario: El carrito se conserva tras la solicitud
  Dado que el carrito tenía N productos con sus cantidades, tallas y colores antes de solicitar la validación
  Cuando el cliente cierra el modal tras la confirmación
  Entonces el carrito sigue teniendo exactamente los mismos N productos, cantidades, tallas y colores
  Y el cliente sigue en la pantalla de checkout.
```

### HU-04: Pasar a iniciar sesión o recuperar contraseña dentro del modal
```gherkin
Escenario: Cuenta web existente en "He comprado antes en KELOR"
  Dado que el cliente está en la opción "He comprado antes en KELOR" del modal del checkout
  Cuando el backend responde con ESTADO "CUENTA_WEB_EXISTENTE"
  Entonces el modal muestra el mensaje del backend
  Y muestra las acciones "Iniciar sesión" y "Recuperar contraseña".

Escenario: Cuenta web existente en el registro normal
  Dado que el cliente está en la opción "Crear cuenta" del modal del checkout
  Cuando el backend responde con ESTADO "CUENTA_WEB_EXISTENTE"
  Entonces el modal muestra el mensaje del backend
  Y muestra las acciones "Iniciar sesión" y "Recuperar contraseña".

Escenario: Pasar a iniciar sesión con el correo rellenado
  Dado que el modal muestra la acción "Iniciar sesión"
  Cuando el cliente la pulsa
  Entonces el mismo modal cambia a la vista de inicio de sesión
  Y el campo de correo contiene exactamente el correo que el cliente había escrito
  Y el cliente no sale de la pantalla de checkout.

Escenario: Tras iniciar sesión vuelve a la compra
  Dado que el cliente inició sesión correctamente desde el modal del checkout
  Cuando el modal se cierra
  Entonces el cliente continúa en el checkout con el mismo carrito que tenía antes de abrir el modal.

Escenario: Pasar a recuperar contraseña
  Dado que el modal muestra la acción "Recuperar contraseña"
  Cuando el cliente la pulsa
  Entonces se le presenta la recuperación de contraseña con su correo ya rellenado
  Y su carrito se conserva sin cambios.
```

### HU-05: Activar cuenta existente desde el registro normal del checkout
```gherkin
Escenario: Ofrecer activación en lugar de cuenta duplicada
  Dado que el cliente está en la opción "Crear cuenta" del modal del checkout
  Cuando el backend responde con ESTADO "ACTIVAR_CUENTA_EXISTENTE"
  Entonces el modal muestra el mensaje del backend
  Y muestra la acción "Activar mi cuenta"
  Y no se crea una cuenta nueva.

Escenario: Iniciar la activación con los datos ya escritos
  Dado que el modal muestra la acción "Activar mi cuenta"
  Cuando el cliente la pulsa
  Entonces el modal pasa al flujo de "He comprado antes en KELOR" con el correo y el teléfono que había escrito ya rellenados
  Y se continúa según el ESTADO que devuelva el backend para esos datos (OTP_REQUERIDO, VALIDACION_ASESOR_REQUERIDA, CUENTA_WEB_EXISTENTE o CORREO_EN_OTRA_CUENTA)
  Y el cliente no sale de la pantalla de checkout.
```

### HU-06: Orientación cuando el correo pertenece a otro cliente
```gherkin
Escenario: Correo registrado a otro cliente
  Dado que el cliente está en la opción "He comprado antes en KELOR" del modal del checkout
  Cuando el backend responde con ESTADO "CORREO_EN_OTRA_CUENTA"
  Entonces el modal muestra el mensaje del backend indicando usar el correo con el que compró o contactar a Servicio al Cliente
  Y el campo de correo queda editable para corregirlo y reintentar sin cerrar el modal
  Y no se ofrecen las acciones "Solicitar validación" ni "Activar mi cuenta"
  Y el carrito se conserva sin cambios.
```

### HU-07: Flujos de OTP y cuenta nueva sin regresión
```gherkin
Escenario: Activación por OTP
  Dado que el cliente está en la opción "He comprado antes en KELOR" del modal del checkout
  Cuando el backend responde con ESTADO "OTP_REQUERIDO"
  Entonces el modal pide el código enviado al correo, igual que antes de este cambio
  Y al validarlo y crear la contraseña el cliente continúa en el checkout con su carrito intacto.

Escenario: Cliente no encontrado
  Dado que el cliente está en la opción "He comprado antes en KELOR" del modal del checkout
  Cuando el backend responde con ESTADO "NO_ENCONTRADO"
  Entonces el modal le indica que debe crear una cuenta nueva y le ofrece pasar a "Crear cuenta"
  Y el carrito se conserva sin cambios.

Escenario: Se mantiene el bloqueo de alias "+"
  Dado que el cliente escribe un correo que contiene "+" en la parte local (ej. "nombre+tienda@dominio.com")
  Cuando intenta continuar en cualquiera de las opciones del modal
  Entonces el correo se rechaza con el mismo comportamiento que antes de este cambio.
```

### HU-08: Mensajes en el idioma del sitio
```gherkin
Escenario: Textos nuevos en ambos idiomas
  Dado que el sitio está en idioma <idioma>
  Cuando el modal del checkout muestra cualquiera de las acciones o confirmaciones nuevas
  Entonces los textos de los botones "Solicitar validación", "Activar mi cuenta", "Iniciar sesión", "Recuperar contraseña" y la confirmación de solicitud aparecen en <idioma>
  Y no aparece ningún texto nuevo en el otro idioma.

  Ejemplos:
    | idioma  |
    | español |
    | inglés  |
```

---

## 4. Prioridad MoSCoW

### Must Have
- HU-01: decisión por `ESTADO`, equivalencia con `/registro` y respuesta de reserva ante `ESTADO` desconocido.
- HU-02: "Solicitar validación" dentro del modal.
- HU-03: confirmación de solicitud con carrito conservado.
- HU-04: "Iniciar sesión" (correo rellenado) y "Recuperar contraseña" dentro del modal.
- HU-05: "Activar mi cuenta" ante `ACTIVAR_CUENTA_EXISTENTE`.
- HU-07: sin regresión en OTP, cuenta nueva y bloqueo de alias "+".
- HU-08: textos en español e inglés.

### Should Have
- HU-06: orientación ante `CORREO_EN_OTRA_CUENTA` con corrección del correo sin cerrar el modal.

### Could Have
- Mostrar un medio de contacto directo con Servicio al Cliente dentro del modal (pendiente de definir cuál; ver Preguntas abiertas).

### Won't Have (esta iteración)
- Nuevos valores de `ESTADO` o cambios en los mensajes del backend.
- Seguimiento del estado de la solicitud de validación por parte del cliente desde la web.

---

## 5. Fuera de Alcance
- Cambios en el backend: sus estados y mensajes son la fuente de verdad.
- Cambios en el admin de asesores o en el proceso de validación del asesor.
- Nuevos estados de clasificación.
- Rediseño visual del checkout o del modal (solo se agregan las acciones y mensajes descritos).
- Cambios en la página `/registro`, salvo los necesarios para mantener la equivalencia de comportamiento.
- Modificación de la regla de bloqueo de correos con alias "+".
- Cambios en pagos, envío, cupones o en el checkout por WhatsApp.

---

## 6. Métricas de Éxito
- **Cobertura de estados**: 7 de 7 valores de `ESTADO` producen en el modal del checkout la misma acción siguiente que en `/registro` (verificable con una matriz de pruebas por estado e idioma: 14 casos, 14 en verde).
- **Cero decisiones por texto**: 0 comportamientos del modal dependen del contenido textual del mensaje del backend (verificable cambiando el texto del mensaje en pruebas sin que cambie la acción ofrecida).
- **Conservación del carrito**: en el 100% de los casos de prueba de HU-02 a HU-07, el carrito tiene los mismos productos, cantidades, tallas y colores antes y después de la interacción con el modal.
- **Solicitudes desde checkout**: al menos 1 solicitud de validación registrada desde el checkout en los primeros 30 días tras el despliegue (hoy es 0 por imposibilidad funcional).
- **Conversión de clientes existentes**: `[Especulando]` reducción de abandonos del checkout tras recibir `VALIDACION_ASESOR_REQUERIDA`, `CUENTA_WEB_EXISTENTE` o `ACTIVAR_CUENTA_EXISTENTE`; el umbral numérico queda pendiente de una línea base (ver Preguntas abiertas).

---

## 7. Decisiones del dueño (2026-10-22)

Spec aprobada por el dueño. Las preguntas abiertas quedan resueltas así:

1. **Carrito guardado** (verificado en código): el carrito vive solo en el navegador/dispositivo (`localStorage`, `src/lib/cart-store.ts`) y caduca por defecto a los 2 días (configurable 1-30). La confirmación de HU-03 debe decir que el carrito se conserva **en este dispositivo** y no prometer que dure hasta que responda el asesor.
2. **Alternativa mientras espera**: tras `SOLICITUD_REGISTRADA` se ofrece terminar la compra por el canal de WhatsApp que ya existe en el checkout.
3. **Plazo del asesor**: no se promete un plazo concreto.
4. **Recuperar contraseña**: basta con abrir la página de recuperación en otra pestaña, con el correo prellenado; el checkout queda abierto.
5. **Solicitudes repetidas** (verificado en `CLIENTE_VINCULACION_SOLICITUD_INSERTAR_WEB`): el backend reutiliza la solicitud pendiente ("Ya tienes una solicitud pendiente...") y limita a 3 pendientes por cliente. El frontend muestra ese resultado como confirmación, sin error.
6. **Idioma**: textos propios del frontend por `ESTADO` en español e inglés; el mensaje del backend no se muestra tal cual en el sitio en inglés.
7. **Servicio al Cliente** para `CORREO_EN_OTRA_CUENTA`: se orienta a WhatsApp (el canal existente del checkout); no se inventan datos de contacto.
8. **Métrica**: sin línea base de abandono; la métrica de éxito es la paridad con `/registro` (7/7 estados, ES/EN) y ninguna decisión basada en el texto del mensaje.

---
*Spec aprobada por el dueño.*

---
Proyecto: [[KOC]]

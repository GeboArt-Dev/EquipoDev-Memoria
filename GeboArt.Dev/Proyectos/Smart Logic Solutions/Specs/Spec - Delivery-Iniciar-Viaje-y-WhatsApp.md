---
tipo: spec
proyecto: Smart Logic Solutions
estado: APROBADA (10/12/2026; D1 revisada por el dueño el 10/12/2026)
fecha: 2026-12-10
issue: https://github.com/Kelor-Original-Clothing/SLS/issues/89
tags: [smart-logic-solutions, spec]
---

# Spec - Delivery: Iniciar viaje y mensaje de WhatsApp predefinido

[[Proyectos/Smart Logic Solutions/Inicio]] · Issue GitHub #89 · **Estado: APROBADA por el dueño el 10/12/2026** (8 decisiones en la sección 6; D1 revisada el mismo día)

## 0. Estado actual (diagnóstico del código)

- [Seguro] `/Delivery/Home` (`CapaPresentacionAdmin/Controllers/DeliveryController.cs`, acción `Home`) muestra la vista `CapaPresentacionAdmin/Views/Delivery/Mensajero.cshtml`. Las tarjetas de "Por entregar" se pintan en `CapaPresentacionAdmin/Js/Mensajero/Mensajero.js` (`MJ_Cargar_Facturas`) con los datos de `MensajeroController.Facturas` → `sp_Mensajero_Facturas`.
- [Seguro] Cada tarjeta trae: `NFACTURA`, `CLIENTE`, `CELULAR`, `DIRECCION`, `ZONA`, `DESCRIPCION`, `NOTA`, `EMPRESA` (nombre del comercio), montos y estado de devolución. La lista solo contiene facturas `DELIVERY` en estado `ASIGNADA` del mensajero (incluye las que tienen devolución "POR REVISAR" o "RECHAZADA").
- [Seguro] Botones actuales de la tarjeta: Llamar, WhatsApp, Devolver, Entregar y QR. Llamar y WhatsApp solo aparecen si `CELULAR` tiene algún dígito. El botón WhatsApp abre `wa.me/1` + los últimos 10 dígitos del celular, **sin texto inicial**.
- [Seguro] No existe botón de navegación ni la tarjeta recibe coordenadas: `sp_Mensajero_Facturas` no devuelve latitud ni longitud.
- [Seguro] Las coordenadas del cliente sí existen en la base cuando el cliente envió su pin por el bot: `SLS_WA_CONVERSACION.UBICACION_LAT` / `UBICACION_LNG` / `UBICACION_UTC` por factura (`CODIGO_ID`, migración 018). Además, el flujo heredado de la migración 015 agregaba el texto "Coordenadas WhatsApp: Lat x, Lng y" al final de `NOTA`.
- [Probable] Una parte de las facturas asignadas no tendrá coordenadas (cliente que no envió pin, factura creada fuera del bot o comercio que no usa el bot).
- [Seguro] Nombre del mensajero disponible: el de la sesión (`SessionHelper.GetNombre()`) y `Mensajero_Resumen.NOMBRE`; la cabecera solo muestra el primer nombre. Un usuario Interno administrativo puede ver la pantalla de otro mensajero con el selector `mjVerMensajero`.

## 1. Objetivo

El mensajero pierde tiempo copiando direcciones en el mapa y redactando el primer mensaje al cliente. Esta feature le permite abrir la navegación hacia la ubicación del cliente con un toque y contactar por WhatsApp con un saludo estándar que identifica a Smart Logistic Solution y al comercio. Beneficiarios: mensajeros (tiempo), clientes (contacto claro) y comercios (imagen de marca).

## 2. Historias de usuario

### HU-1 Iniciar viaje hacia la ubicación del cliente — **Must**
Como mensajero, quiero un botón "Iniciar viaje" en cada entrega por entregar, para abrir la navegación hacia las coordenadas del cliente con un solo toque y sin copiar la dirección.

```gherkin
Escenario: Entrega con coordenadas del cliente (D1)
  Dado una factura asignada al mensajero con coordenadas del cliente registradas
  Cuando el mensajero abre /Delivery/Home en la pestaña "Por entregar"
  Entonces la tarjeta de esa factura muestra el botón "Iniciar viaje" habilitado
  Y con 1 solo toque se abre la navegación hacia las coordenadas exactas (mismos 7 decimales guardados)
  Y SLS no muestra ninguna pantalla intermedia propia (ni elección de app ni confirmación)
  Y la pantalla del mensajero sigue abierta (no se pierde la lista al volver)

Escenario: Varias ubicaciones enviadas por el cliente
  Dado un cliente que envió más de un pin para la misma factura
  Cuando el mensajero pulsa "Iniciar viaje"
  Entonces el destino es el pin más reciente registrado para esa factura

Escenario: Entrega sin coordenadas (D2)
  Dado una factura asignada sin coordenadas del cliente
  Cuando se pinta la tarjeta
  Entonces el botón se muestra deshabilitado con el texto "Sin ubicación"
  Y al tocarlo no se abre ninguna app

Escenario: Coordenadas fuera de rango
  Dado una factura con latitud fuera de [-90, 90] o longitud fuera de [-180, 180]
  Cuando se pinta la tarjeta
  Entonces se trata igual que "Entrega sin coordenadas" (botón deshabilitado "Sin ubicación")

Escenario: Android con app de mapas predeterminada (D1)
  Dado un celular Android con una app de mapas predeterminada (por ejemplo Google Maps o Waze)
  Cuando el mensajero pulsa "Iniciar viaje"
  Entonces se abre esa app con el destino del cliente

Escenario: Android sin app predeterminada (D1)
  Dado un celular Android con varias apps de mapas y ninguna predeterminada
  Cuando el mensajero pulsa "Iniciar viaje"
  Entonces aparece el selector del sistema Android con las apps de mapas instaladas (incluye Waze si está instalada)
  Y al elegir una se abre con el destino del cliente

Escenario: iPhone (iOS) (D1)
  Dado un iPhone
  Cuando el mensajero pulsa "Iniciar viaje"
  Entonces se abre la app de mapas del sistema (Apple Maps) con el destino del cliente

Escenario: Escritorio (D1)
  Dado un usuario en un navegador de computadora
  Cuando pulsa "Iniciar viaje"
  Entonces se abre una pestaña nueva con Google Maps web y el destino marcado
  Y la pestaña de /Delivery/Home permanece abierta

Escenario: Devolución por revisar (D8)
  Dado una factura con devolución "POR REVISAR" y coordenadas
  Cuando se pinta la tarjeta
  Entonces "Iniciar viaje" se muestra con el mismo comportamiento que en una factura asignada sin devolución
```

### HU-2 WhatsApp con mensaje predefinido — **Must**
Como mensajero, quiero que al pulsar "WhatsApp" la conversación se abra con un mensaje ya escrito, para confirmar la ubicación del cliente sin redactarlo cada vez.

Texto aprobado por el dueño (emojis, mayúsculas, puntuación y saltos de línea incluidos; los marcadores se sustituyen). Corrección aprobada en D7: "compartio" → "compartió". La marca "Smart Logistic Solution" se mantiene tal cual.

```text
📦🚚 Hola [NOMBRE DEL CLIENTE],

Soy [NOMBRE DEL MENSAJERO] de Smart Logistic Solution, el mensajero que te entregará el paquete de [NOMBRE DEL COMERCIO].

📍 Por favor, confirme si se encuentra en la ubicación que nos compartió para realizar la entrega.

📱 Quedo atento a su respuesta. Gracias. 🙏
```

```gherkin
Escenario: Mensaje completo (D4)
  Dado un mensajero en sesión con nombre completo "Juan Rodríguez Pérez"
  Y una factura con cliente "Ana Pérez" y comercio "Kelor"
  Cuando el mensajero pulsa "WhatsApp" en esa tarjeta
  Entonces se abre la conversación con el celular del cliente
  Y la caja de texto contiene exactamente el texto aprobado con "Ana Pérez", "Juan Rodríguez Pérez" y "Kelor"
  Y se conservan los 4 bloques separados por una línea en blanco y los 6 emojis (📦 🚚 📍 📱 🙏)
  Y el texto dice "Smart Logistic Solution" y "compartió"
  Y el mensaje NO se envía solo: el mensajero lo revisa y pulsa enviar en WhatsApp

Escenario: Caracteres especiales en los nombres
  Dado un cliente o comercio con tildes, ñ, "&", "#", "+" o comillas en el nombre
  Cuando el mensajero pulsa "WhatsApp"
  Entonces el nombre aparece en el mensaje igual que en la factura, sin cortes ni símbolos extraños

Escenario: Falta el nombre del cliente (D3)
  Dado una factura con CLIENTE vacío o solo espacios
  Cuando el mensajero pulsa "WhatsApp"
  Entonces la primera línea es exactamente "📦🚚 Hola,"
  Y el texto nunca muestra "[NOMBRE DEL CLIENTE]", "null" ni "undefined"

Escenario: Falta el nombre del comercio (D3)
  Dado una factura con EMPRESA vacío o solo espacios
  Cuando el mensajero pulsa "WhatsApp"
  Entonces la segunda línea es exactamente "Soy <nombre del mensajero> de Smart Logistic Solution."
  Y el texto nunca muestra "[NOMBRE DEL COMERCIO]", "null" ni "undefined"

Escenario: Interno viendo a otro mensajero (D5)
  Dado un usuario Interno que eligió al mensajero "Pedro Gómez" en el selector de /Delivery/Home
  Cuando pulsa "WhatsApp" en una tarjeta
  Entonces el texto dice "Soy Pedro Gómez de Smart Logistic Solution…" (nombre completo del mensajero asignado, no el del usuario Interno)

Escenario: Devolución por revisar (D8)
  Dado una factura con devolución "POR REVISAR" y teléfono válido
  Cuando el mensajero pulsa "WhatsApp"
  Entonces se abre el chat con el mismo mensaje predefinido

Escenario: Android, iPhone y escritorio
  Dado WhatsApp instalado en el celular (Android o iPhone) o WhatsApp Web/Escritorio en computadora
  Cuando el mensajero pulsa "WhatsApp"
  Entonces se abre el chat del cliente con el texto prellenado idéntico en los 3 entornos
```

### HU-3 Teléfono ausente o no válido — **Should**
Como mensajero, quiero que el botón WhatsApp no me lleve a un chat equivocado, para no escribir a un número incorrecto.

```gherkin
Escenario: Sin teléfono
  Dado una factura con CELULAR vacío o sin dígitos
  Cuando se pinta la tarjeta
  Entonces no se muestran los botones "Llamar" ni "WhatsApp" (comportamiento actual que se conserva)
  Y el botón "Iniciar viaje" no depende del teléfono

Escenario: Teléfono con menos de 10 dígitos (D6)
  Dado una factura con CELULAR de 1 a 9 dígitos
  Cuando se pinta la tarjeta
  Entonces el botón "WhatsApp" no se muestra

Escenario: Teléfono con formato variado
  Dado un CELULAR "(809) 555-1234", "+1 809 555 1234" o "8095551234"
  Cuando el mensajero pulsa "WhatsApp"
  Entonces en los 3 casos se abre el chat del mismo número 1-809-555-1234
```

### HU-4 Novedades de versión — **Must**
Como usuario de SLS, quiero ver en las novedades qué cambió en la pantalla del mensajero, para saber que existen los botones nuevos.

```gherkin
Escenario: Nota de versión publicada
  Dado la entrega de esta feature
  Cuando se revisa CapaPresentacionAdmin/Js/Notas_Version.js
  Entonces hay una entrada nueva al inicio de NOTAS con la versión de la entrega (feature = versión menor)
  Y incluye en "nuevo" un punto para "Iniciar viaje" y en "mejorado" un punto para el mensaje de WhatsApp, ambos con "Dónde: Mis entregas"
  Y cada punto indica `para` con los tipos de usuario que usan la pantalla (Delivery e Interno)

Escenario: Aviso de novedades se vuelve a mostrar
  Dado que cambia el texto del aviso de novedades
  Cuando se revisa CapaPresentacionAdmin/Js/Tutor.js
  Entonces la clave de NOVEDADES cambió respecto a la versión 2.10.3, para que el aviso se muestre otra vez a cada usuario
  Y README.md (versión actual, registro de cambios y número de pruebas) y los tests de novedades quedan coherentes sin fijar el número de versión
```

### HU-5 Iniciar viaje desde Historial o Recoger — **Won't (esta iteración)**
Solo aplica a la pestaña "Por entregar".

## 3. Prioridad MoSCoW (resumen)

| Historia | Prioridad |
|---|---|
| HU-1 Iniciar viaje | Must |
| HU-2 WhatsApp con mensaje predefinido | Must |
| HU-3 Teléfono ausente o no válido | Should |
| HU-4 Novedades de versión | Must |
| HU-5 Iniciar viaje en Historial/Recoger | Won't |

## 4. Fuera de alcance

- Envío automático del mensaje por la API de WhatsApp del bot: el mensaje sale del WhatsApp personal del mensajero y lo envía él.
- Cálculo de rutas, orden óptimo de entregas o seguimiento en vivo del mensajero.
- Geocodificar la dirección escrita para obtener coordenadas.
- Elegir o recordar la app de mapas dentro de SLS: se usa la app predeterminada del dispositivo (D1).
- Pedir la ubicación al cliente desde esta pantalla (lo hace el bot).
- Editar el texto del mensaje desde Opciones (queda fijo en esta iteración).
- Registrar en el Historial de la factura que el mensajero pulsó "Iniciar viaje" o "WhatsApp".
- Pestañas Historial, Mi dinero y Recoger; pantallas internas de asignación y consulta.

## 5. Métrica de éxito

- 100 % de las tarjetas "Por entregar" con coordenadas válidas muestran "Iniciar viaje" y, con 1 toque, abren el destino correcto en la app de mapas predeterminada (verificado con al menos 5 facturas de prueba en Android, iPhone y escritorio).
- 0 pantallas intermedias propias de SLS entre el toque en "Iniciar viaje" y la app de mapas.
- 100 % de las tarjetas sin coordenadas o con coordenadas fuera de rango muestran "Sin ubicación" deshabilitado.
- 100 % de las pruebas del mensaje producen el texto aprobado carácter por carácter (incluye emojis y 3 líneas en blanco) con datos completos, con caracteres especiales y con datos faltantes.
- 0 marcadores literales ("[NOMBRE…]", "null", "undefined") en el texto en cualquier caso de prueba.
- 0 botones "WhatsApp" visibles en tarjetas con teléfono de menos de 10 dígitos.
- [Especulando] Reducción de devoluciones con motivo "El cliente no responde": medir la línea base de las 4 semanas previas al despliegue y comparar con las 4 semanas posteriores (seguimiento informativo, sin objetivo fijado).

## 6. Decisiones del dueño (10/12/2026)

- **D1. App de mapas (revisada 10/12/2026):** "Necesito que sea en el menor paso posible. Cuando lo toque que abra la app que esté por defecto en el móvil." Un solo toque en "Iniciar viaje" abre la navegación en la app de mapas predeterminada del dispositivo, sin elección dentro de SLS. Android: la app predeterminada o, si no hay, el selector del sistema (incluye Waze si está instalada). iOS: la app de mapas del sistema. Escritorio: Google Maps web. Sustituye a la versión anterior (el mensajero elegía entre Google Maps y Waze).
- **D2. Sin coordenadas:** botón deshabilitado con el texto "Sin ubicación".
- **D3. Datos faltantes en el mensaje:** sin nombre del cliente, el saludo es "📦🚚 Hola," sin nombre; sin comercio, la línea termina en "el paquete."; sin nombre del mensajero: "Soy el mensajero de Smart Logistic Solution que te entregará el paquete de [COMERCIO]." (rev. 10/12/2026, v2.11.2).
- **D4. Nombre del mensajero:** nombre completo del usuario en sesión.
- **D5. Interno viendo a otro mensajero:** el mensaje usa el nombre completo del mensajero asignado (el elegido en el selector).
- **D6. Teléfono con menos de 10 dígitos:** se oculta el botón WhatsApp.
- **D7. Redacción:** se corrige "compartio" → "compartió". La marca correcta es "Smart Logistic Solution" y se mantiene tal cual (no cambiar a "Smart Logic Solutions"); el resto del texto conserva la escritura original.
- **D8. Devolución "POR REVISAR":** se muestran los botones "Iniciar viaje" y "WhatsApp".

Sin preguntas abiertas.

Spec aprobada por el dueño el 10/12/2026


## Revisión 10/12/2026 (v2.11.2, issue #92)
El dueño cambió la línea de presentación: de "…, en nombre de [COMERCIO]." a "…, el mensajero que te entregará el paquete de [COMERCIO].". El resto del mensaje no cambia.

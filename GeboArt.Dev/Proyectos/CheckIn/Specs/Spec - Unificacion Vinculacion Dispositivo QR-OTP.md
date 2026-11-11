---
tags: [CheckIn, spec]
tipo: spec
proyecto: CheckIn
estado: borrador
fecha: 2026-11-09
---

# Spec - Unificación de Vinculación de Dispositivos (QR + OTP de Doble Factor)

Enlace al proyecto: [[GeboArt.Dev/Proyectos/CheckIn/CheckIn|CheckIn]]

---

## 1. Objetivo

La coexistencia de dos pestañas desconectadas en el modal de vinculación administrativo ("Código QR" y "Código OTP") genera confusión operativa entre supervisores de sucursal y carece de un mecanismo de validación de doble factor (2FA) que certifique la posesión física de la terminal y la autorización del administrador de la empresa [Seguro]. Esta funcionalidad unifica ambos métodos en un flujo secuencial obligatorio donde el escaneo del código QR dinámico de sucursal detona automáticamente el envío de un código OTP numérico al correo institucional de la empresa, requiriendo su ingreso en la terminal para completar el anclaje seguro en menos de 60 segundos [Seguro].

---

## 2. Historias de usuario y Prioridad MoSCoW

| ID | MoSCoW | Historia de Usuario |
|:---|:---:|:---|
| **HU-01** | **Must** | Como administrador de empresa o supervisor de sucursal, quiero visualizar en `/admin/dispositivos` un modal simplificado sin pestañas que genere un Código QR dinámico efímero vinculado a la sucursal seleccionada, para iniciar el proceso de emparejamiento con un único punto de entrada claro. |
| **HU-02** | **Must** | Como sistema CheckIn, quiero disparar el envío automático de un correo electrónico con un código OTP de 6 dígitos a la dirección institucional registrada de la empresa tan pronto como la tablet escanee el código QR y cargue la solicitud de vinculación, para garantizar que solo personal corporativo autorizado pueda anclar terminales de quiosco. |
| **HU-03** | **Must** | Como operador o supervisor en sucursal que configura la terminal, quiero visualizar en la pantalla `/pair` el nombre de la sucursal de anclaje, un campo para bautizar la terminal (ej. "Tablet Recepción") y una interfaz para ingresar el código OTP de 6 dígitos recibido por correo, para validar y completar el registro del dispositivo. |
| **HU-04** | **Must** | Como operador que no recibió o demoró en consultar el correo electrónico, quiero disponer de una opción visible de "Reenviar código por correo" en la pantalla de la terminal con un temporizador de espera (cooldown) de 60 segundos, para solicitar un nuevo OTP sin tener que reiniciar todo el flujo administrativo. |
| **HU-05** | **Must** | Como responsable de seguridad de la empresa, quiero que el sistema bloquee el proceso de emparejamiento y descarte el token tras 3 intentos fallidos consecutivos de introducción de OTP o al expirar su vigencia (5 minutos), para mitigar ataques de fuerza bruta sobre terminales corporativas. |
| **HU-06** | **Should** | Como administrador en el modal de vinculación, quiero ver un indicador visual en tiempo real del progreso de vinculación (QR generado → QR escaneado / OTP enviado → Esperando código en terminal → Vinculación exitosa), para asistir al personal en sitio sin salir del panel administrativo. |
| **HU-07** | **Could** | Como auditor de seguridad, quiero que el correo que contiene el código OTP detalle metadatos del dispositivo solicitante (navegador detectado, sistema operativo y fecha/hora exacta), para alertar al administrador si la vinculación no fue iniciada por personal legítimo. |
| **HU-08** | **Won't** | Envío de códigos OTP por mensajería SMS comercial o WhatsApp Business en esta iteración; vinculación de quioscos sin verificación de doble factor; emparejamiento manual sin cámara ni escaneo QR. |

---

## 3. Criterios de Aceptación (Gherkin)

### HU-01. Modal Administrativo Unificado con QR Dinámico (Must)
```gherkin
Escenario: Apertura del modal de vinculación sin pestañas divididas
  Dado que un administrador o gestor de RRHH se encuentra en la pantalla "/admin/dispositivos"
  Cuando pulsa el botón "Vincular Nuevo Dispositivo"
  Entonces el sistema despliega el modal interactivo con un único flujo unificado
  Y oculta de forma permanente las pestañas separadas "Código QR" y "Código OTP (6 dígitos)"
  Y muestra un selector de "Sucursal de anclaje" con la sucursal activa preseleccionada
  Y proyecta de forma inmediata un código QR dinámico de alta definición con un temporizador de 120 segundos
  Y muestra la instrucción textual: "1. Escanea este código con la tablet que deseas vincular. 2. Enviaremos un código de seguridad al correo de la empresa para autorizarla."

Escenario: Caducidad del código QR en el panel administrativo
  Dado que el modal de vinculación permanece abierto sin que ningún dispositivo lo escanee
  Cuando el contador de 120 segundos llega a 0
  Entonces el código QR se oscurece con una capa visual de expiración
  Y muestra el mensaje: "El código QR ha caducado por motivos de seguridad."
  Y presenta el botón interactivo "Generar nuevo código" para reiniciar la vigencia
```

### HU-02. Detonación y Despacho del Código OTP por Correo (Must)
```gherkin
Escenario: Escaneo exitoso del QR y despacho automático de OTP
  Dado un código QR generado y activo para la sucursal "Sucursal Naco"
  Cuando la tablet escanea el código y carga la URL "/pair?token=<TOKEN_VALIDO>"
  Entonces el sistema genera un código OTP numérico de 6 dígitos aleatorio
  Y asocia el OTP al token de emparejamiento en curso con una caducidad estricta de 300 segundos (5 minutos)
  Y despacha en un tiempo ≤ 2.5 segundos un correo electrónico a la dirección institucional de la empresa
  Y el asunto del correo indica: "Código de Autorización para Nuevo Dispositivo - CheckIn"
  Y el cuerpo del correo incluye el código OTP en tipografía destacada y la advertencia: "Válido por 5 minutos"
```

### HU-03. Verificación de OTP y Anclaje de Terminal en `/pair` (Must)
```gherkin
Escenario: Ingreso satisfactorio de OTP y confirmación de Quiosco
  Dado que la tablet abrió la pantalla "/pair" tras escanear el QR válido
  Y el sistema ha enviado el código OTP al correo de la empresa
  Cuando la pantalla presenta el mensaje: "Ingresa el código de 6 dígitos enviado a <correo-enmascarado>"
  Y el operador ingresa un nombre para la terminal (ej. "Tablet Recepción Principal")
  Y digita el código OTP correcto de 6 dígitos
  Y pulsa "Validar y Activar Terminal"
  Entonces el sistema verifica la validez del token y la coincidencia del OTP
  Y registra el dispositivo en la base de datos con tipo "KIOSK", estado "ACTIVE" y sucursal "Sucursal Naco"
  Y emite la sesión de quiosco persistente en la terminal
  Y muestra la pantalla de confirmación exitosa con redirección automática hacia "/kiosk" en ≤ 2 segundos

Escenario: Ingreso de OTP incorrecto
  Dado que la tablet se encuentra en la pantalla de validación de OTP
  Cuando el operador ingresa un código que no coincide con el OTP emitido
  Entonces el sistema muestra el mensaje de error: "Código de verificación incorrecto. Te quedan <N> intentos."
  Y limpia los campos del código permitiendo reintentar de inmediato
```

### HU-04. Reenvío de OTP con Cooldown (Must)
```gherkin
Escenario: Solicitud de reenvío de código por correo
  Dado que han transcurrido más de 60 segundos desde el primer envío de OTP
  Y la terminal aún no ha completado la vinculación
  Cuando el operador pulsa el botón "Reenviar código por correo"
  Entonces el sistema invalida el OTP anterior y genera un nuevo OTP de 6 dígitos
  Y envía el nuevo correo al buzón corporativo de la empresa
  Y reinicia el temporizador de expiración a 300 segundos
  Y desactiva el botón de reenvío durante 60 segundos mostrando una cuenta regresiva: "Reenviar en <SS>s"
```

### HU-05. Control de Intentos Fallidos y Bloqueo por Fuerza Bruta (Must)
```gherkin
Escenario: Bloqueo tras 3 intentos fallidos de OTP
  Dado que el operador ha ingresado erróneamente el código OTP en 2 ocasiones previas
  Cuando comete un 3er intento erróneo
  Entonces el sistema invalida permanentemente el token de emparejamiento y el desafío OTP
  Y bloquea la interfaz mostrando el mensaje: "Has superado el número máximo de intentos permitidos (3). Por seguridad, debes generar un nuevo código QR en el panel administrativo."
  Y no permite realizar más intentos de validación con dicho token
```

---

## 4. Definición del Flujo Unificado Paso a Paso

1. **Paso 1 (Administración - Generación)**:
   - El administrador o supervisor entra a `/admin/dispositivos` y hace clic en "Vincular Nuevo Dispositivo".
   - Se abre el modal unificado sin pestañas mostrando la sucursal seleccionada y un código QR dinámico con TTL de 120s.

2. **Paso 2 (Terminal - Escaneo y Carga)**:
   - La tablet física enfoca y lee el código QR con su cámara nativa o lector del sistema operativo.
   - El navegador de la tablet abre `/pair?token=<TOKEN_EFIMERO>`.

3. **Paso 3 (Backend - Despacho 2FA)**:
   - Al registrar la carga del token en el cliente de la terminal, el backend emite un código OTP de 6 dígitos con vigencia de 5 minutos y lo envía de inmediato al correo institucional de la empresa registrada.

4. **Paso 4 (Terminal - Identificación y Entrada de OTP)**:
   - La tablet muestra el nombre de la sucursal anclada, solicita ingresar el nombre identificador del quiosco y presenta la caja de entrada para el código OTP de 6 dígitos, indicando visualmente que el código fue enviado al correo institucional (ej. `ad***@empresa.com`).

5. **Paso 5 (Backend - Validación y Activación)**:
   - El operador teclea el código OTP recibido en el correo y pulsa "Validar y Activar Terminal".
   - El backend comprueba la integridad del token, su vigencia y la exactitud del OTP. Si es válido, consume el token de forma no reutilizable, crea el registro en base de datos (`Device` con tipo `KIOSK` y estado `ACTIVE`), emite la cookie criptográfica de sesión de quiosco y transfiere a la tablet hacia `/kiosk`.

---

## 5. Casos Borde y Reglas de Seguridad

1. **Expiración del Código QR (120 segundos)**: Si el código QR expira en el panel administrativo antes de ser escaneado, la URL deja de ser válida en el servidor. Si una tablet intenta acceder a un token expirado, el sistema rechaza la carga con código HTTP 410 y mensaje explícito [Seguro].
2. **Expiración del Código OTP (300 segundos / 5 minutos)**: Si el operador no introduce el código dentro de los 5 minutos posteriores a su emisión, el OTP se invalida. La terminal muestra la alerta correspondiente y habilita el botón "Reenviar código" si el token base continúa vigente [Seguro].
3. **Control de Abuso en Reenvío (Cooldown 60 segundos)**: Para evitar bombardeo de correos a la cuenta institucional y costos de proveedor SMTP, el botón "Reenviar código" queda inhabilitado por 60 segundos tras cada emisión [Seguro].
4. **Protección contra Fuerza Bruta (Máximo 3 intentos)**: El intento de adivinar el código de 6 dígitos está acotado a un máximo de 3 fallos. Al 3er fallo, el token y el OTP quedan irrevocablemente anulados en base de datos [Seguro].
5. **Aislamiento Multi-Tenant y Anclaje Estricto de Sucursal**: El dispositivo únicamente puede quedar vinculado a la empresa autenticada del administrador y a la sucursal seleccionada en el modal, quedando registrada la auditoría de fecha, usuario emisor y huella digital del navegador del dispositivo [Seguro].
6. **Manejo de Correo Corporativo Inaccesible o Desactualizado**: Si la empresa no tiene configurada una dirección de correo institucional válida o el servidor SMTP falla, la interfaz de la tablet debe informar que no fue posible enviar el código de seguridad e instruir contactar al administrador para revisar la configuración de la empresa [Seguro].

---

## 6. Fuera de Alcance

- Vinculación de dispositivos personales de colaboradores (BYOD) dentro de este modal unificado (los colaboradores se enrolan mediante su flujo específico de invitación por correo individual) [Seguro].
- Canales alternativos de entrega de OTP (SMS, WhatsApp, llamadas telefónicas automáticas) [Seguro].
- Instalación de aplicaciones nativas compiladas (APK/IPA); el flujo opera íntegramente sobre navegadores web modernos estándar (Chrome, Safari, Edge) [Seguro].
- Reutilización de un mismo código QR para vincular múltiples terminales simultáneas; cada código es de uso único [Seguro].

---

## 7. Métricas de Éxito

| Métrica | Valor Meta | Método de Medición |
|:---|:---:|:---|
| **Tasa de éxito de vinculación en primer intento** | ≥ 92% | Dispositivos registrados exitosamente sin agotar intentos de OTP [Probable] |
| **Tiempo total de vinculación (QR + OTP)** | ≤ 60 segundos | Telemetría desde la proyección del QR hasta la redirección a `/kiosk` [Probable] |
| **Reducción de tickets o dudas de configuración** | 100% | Eliminación de consultas sobre "cuál pestaña usar (QR vs OTP)" [Seguro] |
| **Tiempo de entrega de correo OTP** | ≤ 3 segundos (p95) | Telemetría del servicio de mensajería transaccional [Probable] |
| **Tasa de falsos bloqueos por expiración** | ≤ 3% | Registros de auditoría de tokens invalidados sin canje [Probable] |

---

## 8. Preguntas Abiertas

1. **Buzón de recepción del OTP**: ¿El correo de verificación debe enviarse siempre a la dirección de correo general de la empresa (`company.email`), a la dirección personal del administrador que tiene abierta la sesión en ese momento (`session.email`), o a ambas? [Especulando].
2. **Rol del operador en sucursal**: En empresas con sucursales remotas donde el administrador genera el QR en la sede central y lo comparte por pantalla/videollamada al encargado de sucursal: ¿el encargado de sucursal tiene acceso al correo institucional de la empresa para leer el OTP, o el administrador central es quien debe dictarle el código por teléfono? [Especulando].
3. **Política ante falla de SMTP**: Si el servicio de correo transaccional experimenta un fallo temporal de entrega, ¿se permitirá excepcionalmente al administrador visualizar el código OTP directamente en el modal administrativo mediante confirmación de su contraseña, o se mantendrá el bloqueo estricto sin excepciones? [Especulando].

---

Spec lista para aprobación del dueño

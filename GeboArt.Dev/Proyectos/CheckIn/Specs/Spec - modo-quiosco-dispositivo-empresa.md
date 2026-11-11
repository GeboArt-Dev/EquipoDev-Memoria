---
tags: [CheckIn, spec]
tipo: spec
proyecto: CheckIn
estado: borrador
fecha: 2026-11-08
---
# Spec - Modo Quiosco y Marcaje Compartido en Dispositivo de Empresa

Enlace al proyecto: [[GeboArt.Dev/Proyectos/CheckIn/CheckIn|CheckIn]]

## 1. Objetivo
Las pymes dominicanas asumen costos elevados (RD$ 5,000 a RD$ 15,000+ por terminal) al comprar relojes checadores dedicados (tipo ZKTeco), mientras que el marcaje BYOD excluye a empleados sin smartphone o sin consentimiento para usar su teléfono personal [Seguro]. Esta funcionalidad transforma cualquier dispositivo con navegador y cámara frontal (tablet, iPad, laptop o smartphone corporativo) en una estación de marcaje compartida para sucursales y centros de trabajo, permitiendo a los colaboradores registrar su asistencia en menos de 3 segundos mediante código/PIN o QR con captura de selfie antifraude, con costo cero de hardware propietario [Seguro].

## 2. Historias de usuario

| # | MoSCoW | Historia |
|---|---|---|
| H1 | Must | Como administrador de empresa o sucursal, quiero activar y anclar una estación de quiosco en cualquier dispositivo con navegador y cámara frontal mediante una clave de activación de sucursal (`kioskSecret`), para operar como punto de marcaje colectivo sin exponer sesiones administrativas ni credenciales de colaboradores. |
| H2 | Must | Como colaborador de sucursal, quiero ingresar mi código de empleado y PIN de 4 dígitos en el teclado numérico de la pantalla compartida del quiosco, para identificarme rápidamente sin necesidad de contar con un smartphone propio ni abrir una cuenta en el dispositivo. |
| H3 | Must | Como colaborador de sucursal, quiero que la cámara frontal del quiosco capture mi selfie de validación al momento de confirmar el marcaje (Entrada, Salida, Almuerzo), para autenticar mi presencia física de forma no repudiable y eliminar el fraude por préstamo de PIN. |
| H4 | Must | Como colaborador de sucursal, quiero que el quiosco muestre una confirmación visual inmediata (nombre, tipo de evento y hora) y restablezca la pantalla al estado inicial en máximo 3 segundos, para garantizar agilidad en filas de cambio de turno y proteger la privacidad de mis datos frente a compañeros de trabajo. |
| H5 | Must | Como gestor de RRHH o supervisor, quiero que los marcajes realizados en la estación se registren con origen `Punch.source = KIOSK` y asociados obligatoriamente a la sucursal del quiosco, para diferenciar operativamente la asistencia en punto fijo del marcaje móvil BYOD (`Punch.source = MOBILE`). |
| H6 | Should | Como colaborador de sucursal, quiero escanear una credencial QR personal frente a la cámara frontal del quiosco para cargar automáticamente mi identificación sin digitar código en pantalla, agilizando el flujo a un solo toque de PIN o confirmación. |
| H7 | Should | Como supervisor de sucursal, quiero que el quiosco bloquee la pantalla tras 3 intentos consecutivos de PIN incorrecto por empleado durante un periodo de enfriamiento de 60 segundos, para impedir ataques de fuerza bruta al PIN numérico. |
| H8 | Could | Como administrador de sucursal, quiero visualizar el estado operativo del quiosco (en línea, última conexión, nivel de batería si es tablet) desde el panel administrativo, para verificar la operatividad de los puntos de marcaje. |
| H9 | Won't | Reconocimiento facial pasivo 1:N continuo sin identificación previa (cámara escaneando rostros masivamente); integración con torniquetes o electrocerraduras de acceso físico; soporte de lectores biométricos de huella USB o protocolos propietarios ZKTeco/RS485. |

---

## 3. Criterios de aceptación (Gherkin)

### H1. Activación y anclaje de estación de quiosco (Must)
```gherkin
Escenario: Activación exitosa de terminal quiosco en sucursal
  Dado que un administrador o supervisor accede a la ruta pública "/kiosk" en un dispositivo con cámara frontal
  Y el dispositivo no tiene sesión activa de empleado ni de administrador
  Cuando ingresa el código de empresa y la clave de activación de sucursal ("kioskSecret")
  Entonces el sistema valida la pertenencia de la sucursal a la empresa
  Y almacena un token de sesión de quiosco de larga duración en almacenamiento seguro local
  Y la pantalla entra en modo quiosco mostrando el nombre de la empresa, sucursal, fecha/hora oficial de RD y el visor de cámara frontal activo

Escenario: Intento de activación con credenciales inválidas
  Dado que se intenta activar el quiosco con una clave incorrecta
  Cuando se envía el formulario de vinculación
  Entonces el sistema rechaza la activación con estado HTTP 401
  Y muestra el mensaje: "Clave de activación de sucursal inválida"
  Y no almacena credenciales ni activa el flujo de marcaje
```

### H2 y H3. Identificación por Código + PIN y captura de selfie (Must)
```gherkin
Escenario: Marcaje exitoso de entrada mediante Código y PIN con selfie
  Dado que el quiosco de la sucursal "Sucursal Piantini" está activo en pantalla de espera
  Cuando el empleado teclea su código "1042" y su PIN de 4 dígitos en el pad numérico
  Y selecciona el evento "Entrada" (CLOCK_IN)
  Entonces el sistema verifica que el código y PIN correspondan a un empleado activo de la empresa
  Y la cámara frontal captura la fotografía selfie del colaborador en un tiempo ≤ 800 milisegundos
  Y se emite la solicitud de marcaje con:
    | employeeId | branchId | source | type | selfie |
    | emp_1042 | branch_piantini | KIOSK | CLOCK_IN | <base64> |
  Y el servidor registra el marcaje con Punch.source = "KIOSK"
  Y el quiosco reproduce un indicador sonoro y visual: "¡Bienvenido, Juan Pérez! Entrada registrada"

Escenario: PIN incorrecto en quiosco
  Dado que el empleado ingresa el código "1042" pero digita un PIN erróneo
  Cuando pulsa confirmar
  Entonces el sistema no registra ningún marcaje
  Y muestra en pantalla: "Código o PIN incorrecto"
  Y limpia el campo de PIN manteniendo el foco en el pad numérico
```

### H4. Reseteo y privacidad en fila de cambio de turno (Must)
```gherkin
Escenario: Limpieza automática de pantalla y retorno a espera
  Dado que el colaborador completó un marcaje satisfactorio en el quiosco
  Y se muestra la pantalla de confirmación con su nombre y hora
  Cuando transcurren exactamente 3 segundos (3,000 ms) sin interacción táctil
  Entonces el sistema oculta el nombre y foto del empleado
  Y limpia completamente los campos de código y PIN de la memoria en pantalla
  Y retorna a la pantalla de espera neutral ("Listo para el siguiente colaborador")
  Y deja la cámara y el teclado listos para una nueva interacción
```

### H5. Trazabilidad y diferenciación BYOD vs KIOSK (Must)
```gherkin
Escenario: Registro de trazabilidad y auditoría de asistencia
  Dado un marcaje generado desde una estación de quiosco
  Cuando el supervisor consulta el reporte de asistencia o la pantalla de aprobación
  Entonces el registro detalla:
    | Origen | KIOSK |
    | Dispositivo / Estación | Quiosco Sucursal Piantini |
    | Ubicación GPS | Coordenadas fijas de la sucursal (no GPS del navegador del quiosco) |
    | Evidencia | Fotografía selfie capturada en el quiosco |
  Y no exige validación de geocerca GPS móvil individual ya que el dispositivo está anclado físicamente
```

### H6. Marcaje rápido con credencial QR personal (Should)
```gherkin
Escenario: Identificación por escaneo de QR personal
  Dado que el quiosco está en pantalla de espera con la cámara frontal escaneando
  Cuando el colaborador muestra su credencial QR personal frente a la cámara a una distancia de 15 a 30 cm
  Entonces el sistema decodifica el token de empleado en un tiempo ≤ 500 ms
  Y precarga la identidad del colaborador solicitando únicamente la confirmación con su PIN de 4 dígitos o botón de evento
  Y procede con la captura de selfie y registro de asistencia
```

### H7. Protección contra fuerza bruta en PIN (Should)
```gherkin
Escenario: Bloqueo temporal por reintentos fallidos
  Dado que se ingresa un PIN erróneo 3 veces consecutivas para el mismo código de empleado
  Cuando ocurre el tercer fallo
  Entonces el sistema bloquea el ingreso para ese código durante 60 segundos
  Y muestra una alerta en pantalla: "Demasiados intentos. Espera 60 segundos o contacta a tu supervisor"
  Y registra un evento en la bitácora de seguridad con la sucursal y hora
```

---

## 4. Prioridad MoSCoW por historia

- **Must**: H1 (Activación y anclaje con `kioskSecret`), H2 (Identificación por Código + PIN), H3 (Captura obligatoria de selfie frontal antifraude), H4 (Transición automática de privacidad en ≤ 3s), H5 (Trazabilidad en base de datos con `Punch.source = KIOSK`).
- **Should**: H6 (Identificación acelerada por lectura de credencial QR del empleado), H7 (Protección de fuerza bruta y rate-limiting en PIN).
- **Could**: H8 (Telemetría de estado y conexión del quiosco en panel de administración).
- **Won't**: H9 (Reconocimiento facial biométrico 1:N pasivo continuo; cerraduras magnéticas; periféricos USB ZKTeco).

---

## 5. Fuera de alcance
1. Apertura de puertas, barreras vehiculares o torniquetes mediante relevadores eléctricos.
2. Integración con hardware biométrico propietario de huellas dactilares o tarjetas RFID físicas externas.
3. Reconocimiento facial 1:N sin paso de identificación (la cámara no debe identificar a un sujeto desconocido en un grupo sin que este ingrese primero su código o presente su QR).
4. Administración o gestión de turnos desde la interfaz del quiosco (el quiosco es una terminal de captura de asistencia exclusiva).

---

## 6. Métricas de éxito
1. **Velocidad de marcaje por colaborador**: Tiempo total de marcaje (desde tecleo de PIN o QR hasta confirmación en pantalla) ≤ 3.5 segundos promedio [Seguro].
2. **Tasa de éxito en captura de selfie**: ≥ 98% de marcajes en quiosco con fotografía válida capturada y almacenada [Probable].
3. **Cero costo de hardware adicional**: 100% de despliegues operativos viables sobre cualquier tablet comercial (Android/iPad) o laptop económica con cámara web, sin compra de terminales biométricas dedicadas [Seguro].
4. **Tasa de incidentes por suplantación**: Reducción a 0 reportes de "buddy punching" en sucursales con quiosco activado gracias a la selfie obligatoria en cada ponche [Probable].

---

## 7. Preguntas abiertas
1. *¿Consentimiento Ley 172-13 en quiosco*: Si un colaborador nuevo aún no ha firmado el consentimiento biométrico en su portal personal, ¿debe el quiosco presentar la pantalla de aceptación en su primer marcaje o debe bloquearse hasta que RRHH registre su consentimiento firmado físicamente? [Probable: debe permitir aceptación rápida en pantalla con resumen legal antes de su primer ponche].
2. *¿Modo Offline en Quiosco*: En caso de caída de internet en la sucursal, ¿se debe permitir el almacenamiento local cifrado de marcajes (IndexedDB) para sincronización posterior cuando regrese la conexión, aplicando el flag `deferred = true`? [Probable: sí, utilizando la misma lógica de cola offline ya modelada en `evaluatePunch`].
3. *¿Selección automática de evento*: Si el colaborador no pulsa Entrada o Salida, ¿debe el quiosco inferir inteligentemente el evento basándose en su turno asignado o en su último marcaje registrado del día? [Especulando: requiere confirmación de negocio para evitar errores de marcajes duplicados].

---

Spec lista para aprobación del dueño.

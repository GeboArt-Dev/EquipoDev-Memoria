---
tags: [checkin, spec]
tipo: spec
proyecto: CheckIn
estado: borrador
fecha: 2026-11-08
---
# Spec - Gestión de Dispositivos y Onboarding QR de Fricción Cero

Enlace al proyecto: [[GeboArt.Dev/Proyectos/CheckIn/CheckIn|CheckIn]]

## 1. Objetivo
La falta de un inventario unificado de dispositivos y la necesidad de digitar credenciales maestras en terminales públicas o configurar manualmente teléfonos personales generan riesgos de seguridad y alta fricción operativa en pymes [Seguro]. Esta funcionalidad habilita un panel administrativo centralizado (`/admin/dispositivos`) para gobernar el parque de terminales (quioscos compartidos y móviles BYOD), un flujo de emparejamiento mediante códigos QR dinámicos con expiración para anclar quioscos de sucursal en menos de 45 segundos, y un sistema de invitaciones individuales por correo electrónico con enlaces de uso único (48h) que permite a los colaboradores enrolar su smartphone, firmar el consentimiento de la Ley 172-13 y capturar su selfie de referencia de forma autónoma [Seguro].

---

## 2. Historias de usuario

| # | MoSCoW | Historia |
|---|---|---|
| H1 | Must | Como administrador de empresa o gestor de RRHH, quiero visualizar en `/admin/dispositivos` un inventario consolidado de todos los dispositivos registrados (nombre, sucursal, tipo [Quiosco Empresa / BYOD Empleado], empleado vinculado si aplica, estado [Activo / Revocado], fecha de alta y última conexión/marcaje), para mantener control y auditoría en tiempo real del parque tecnológico autorizado. |
| H2 | Must | Como administrador de empresa o gestor de RRHH, quiero desvincular o revocar inmediatamente cualquier dispositivo registrado con un solo clic desde el panel administrativo, para invalidar de forma inmediata el acceso y marcaje desde terminales extraviadas, móviles reemplazados o empleados cesanteados, preservando íntegro el historial de marcajes anteriores. |
| H3 | Must | Como administrador o supervisor de sucursal, quiero abrir en el panel administrativo un modal de "Vincular Nuevo Dispositivo" que proyecte un código QR dinámico con cuenta regresiva de expiración (10 minutos) asociado a una sucursal específica, para iniciar el emparejamiento seguro en sitio sin exponer contraseñas ni credenciales de usuario. |
| H4 | Must | Como encargado o supervisor en sucursal, quiero escanear el QR dinámico desde una tablet, laptop o smartphone corporativo para acceder a `/pair?token=...`, seleccionar la modalidad "Quiosco de Empresa", ingresar un nombre representativo (ej. "Tablet Recepción") y anclar la terminal a la sucursal de forma automática sin teclear credenciales complejas. |
| H5 | Must | Como colaborador en sitio, quiero escanear el QR dinámico de sucursal con mi smartphone personal, seleccionar "Dispositivo Personal de Empleado", validar mi identidad con mi código y PIN, firmar el consentimiento de datos biométricos (Ley 172-13) y capturar mi selfie de referencia inicial, para dejar mi dispositivo autorizado para marcar asistencia móvil. |
| H6 | Must | Como gestor de RRHH o administrador, quiero pulsar el botón "Enviar Invitación de Marcaje" en la ficha individual de un colaborador en el panel de empleados, para remitirle un correo electrónico con un enlace seguro de uso único con caducidad de 48 horas pre-vinculado a su sucursal de adscripción. |
| H7 | Must | Como colaborador que recibe la invitación de marcaje por correo, quiero acceder desde el navegador de mi smartphone al enlace de uso único para verificar mis datos de empleado, autorizar formalmente el consentimiento biométrico bajo la Ley 172-13, capturar mi primera selfie de enrolamiento facial y dejar mi teléfono autorizado para registrar asistencia geocercada. |
| H8 | Should | Como administrador de empresa, quiero filtrar y buscar en el inventario de dispositivos por sucursal, tipo de terminal (Quiosco vs BYOD) y estado de actividad (activo en últimas 24h, inactivo > 7 días, revocado), para agilizar la supervisión operativa en empresas con múltiples sedes. |
| H9 | Could | Como gestor de RRHH, quiero visualizar el estatus de las invitaciones por correo enviadas (Pendiente, Abierta, Enrolada, Expirada) y disponer de un botón de "Reenviar Invitación" para asistir a colaboradores que no recibieron el correo original o dejaron vencer el plazo. |
| H10 | Won't | Instalación obligatoria de agentes MDM (Mobile Device Management) invasivos en teléfonos de empleados; geolocalización continua o en segundo plano fuera del instante puntual del marcaje; emparejamiento de hardware mediante cables USB o protocolos propietarios RFID/Bluetooth. |

---

## 3. Criterios de aceptación (Gherkin)

### H1. Inventario de dispositivos en `/admin/dispositivos` (Must)
```gherkin
Escenario: Consulta exitosa del inventario de dispositivos por administrador
  Dado que un usuario con rol "ADMIN" o "HR" inicia sesión en la empresa "Ferretería Central"
  Cuando navega a la sección "/admin/dispositivos"
  Entonces el sistema presenta la tabla de dispositivos con las siguientes columnas:
    | Identificador / Nombre | Tipo | Sucursal | Colaborador Asignado | Última Conexión | Estado | Acciones |
  Y muestra contadores resumen: Total de Dispositivos, Quioscos Activos y Dispositivos BYOD
  Y cada fila refleja el estado visual claro mediante badges: "Activo" (verde) o "Revocado" (rojo)
```

### H2. Desvinculación y revocación inmediata de terminales (Must)
```gherkin
Escenario: Revocación exitosa de un dispositivo activo
  Dado que existe un dispositivo activo "Tablet Almacén" vinculado a la sucursal "Sucursal Herrera"
  Cuando el administrador pulsa "Desvincular" en la fila correspondiente y confirma en el diálogo de alerta
  Entonces el sistema cambia el estado del dispositivo a "REVOKED" en un tiempo ≤ 500 ms
  Y registra un evento en la bitácora de auditoría con el usuario administrador, fecha y motivo
  Y cualquier solicitud posterior de marcaje o sincronización desde ese dispositivo es rechazada con código HTTP 401 ("Dispositivo revocado o desvinculado")
  Y los registros históricos de marcajes previos (`Punch`) de ese dispositivo se conservan inalterados
```

### H3. Modal de emparejamiento con QR dinámico efímero (Must)
```gherkin
Escenario: Generación de QR dinámico para vinculación de sucursal
  Dado que el administrador está en "/admin/dispositivos" y pulsa "Vincular Nuevo Dispositivo"
  Cuando selecciona la sucursal "Sucursal Piantini" en el selector del modal
  Entonces el sistema genera un token de emparejamiento efímero criptográficamente seguro
  Y proyecta en pantalla un código QR con la URL "/pair?token=<TOKEN_EFIMERO>"
  Y muestra un contador regresivo visible de 10 minutos (600 segundos)
  Y al llegar a 0 segundos, el QR se oscurece y muestra el botón "Generar nuevo código"

Escenario: Escaneo de token de emparejamiento expirado o ya consumido
  Dado un token efímero de emparejamiento cuya vigencia superó los 10 minutos o que ya fue utilizado
  Cuando un dispositivo abre la URL "/pair?token=<TOKEN_EXPIRADO>"
  Entonces la pantalla muestra: "El código de vinculación ha caducado o ya ha sido utilizado. Solicita un nuevo código a tu administrador."
  Y no permite continuar con ninguna selección de tipo de dispositivo
```

### H4. Flujo de vinculación de Quiosco de Empresa en `/pair` (Must)
```gherkin
Escenario: Alta exitosa de tablet o estación como Quiosco de Empresa
  Dado que un dispositivo corporativo escanea un QR válido de emparejamiento de la sucursal "Sucursal Naco"
  Y la pantalla carga la ruta "/pair?token=..." mostrando la sucursal preseleccionada
  Cuando el operador selecciona la opción "Quiosco de Empresa"
  Y escribe el nombre identificatorio "Tablet Mostrador 1"
  Y pulsa "Confirmar y Activar Quiosco"
  Entonces el sistema invalida el token efímero para prevenir reusos
  Y registra el dispositivo en la base de datos con tipo "KIOSK", estado "ACTIVE" y sucursal "Sucursal Naco"
  Y almacena localmente en la terminal un token de dispositivo seguro de larga duración
  Y redirige automáticamente a la pantalla de marcaje "/kiosk" con la interfaz de asistencia activa
```

### H5. Flujo de vinculación en sitio para Dispositivo de Empleado (BYOD) (Must)
```gherkin
Escenario: Enrolamiento en sitio de smartphone de colaborador mediante QR de sucursal
  Dado que el empleado escanea con su smartphone el QR de emparejamiento en sitio
  Y en la pantalla "/pair" selecciona la opción "Dispositivo Personal de Empleado"
  Cuando ingresa su código de empleado "1055" y su PIN de 4 dígitos
  Entonces el sistema valida que el colaborador pertenezca a la empresa y a la sucursal del token
  Y presenta la pantalla mandatoria de "Consentimiento de Datos Biométricos - Ley 172-13" con casilla de aceptación
  Y una vez marcada la aceptación, activa la cámara frontal y solicita la captura de su "Selfie de Referencia"
  Cuando el empleado captura una selfie nítida con rostro centrado y pulsa "Finalizar Enrolamiento"
  Entonces el sistema almacena la plantilla facial de referencia y el registro de consentimiento (versión y fecha)
  Y registra el dispositivo con tipo "EMPLOYEE_BYOD" asociado al colaborador
  Y redirige al colaborador a su pantalla principal de marcaje móvil con confirmación de alta exitosa
```

### H6. Emisión de invitación individual por correo para colaboradores (Must)
```gherkin
Escenario: Envío de enlace de invitación desde la ficha de empleado
  Dado que un gestor de RRHH se encuentra en la vista de detalle del empleado "Carlos Rosario"
  Y el empleado tiene registrado el correo "carlos.rosario@empresa.do" y sucursal "Santiago Centro"
  Cuando el gestor pulsa el botón "Enviar Invitación de Marcaje"
  Entonces el sistema genera un token de invitación de uso único con vigencia de 48 horas
  Y despacha un correo con asunto "Configura tu acceso de marcaje móvil - CheckIn"
  Y el correo contiene el botón de acceso único "Activar mi Dispositivo Móvil"
  Y la ficha del empleado muestra el estado: "Invitación enviada - Expira en 48h"
```

### H7. Activación autónoma vía enlace de invitación por correo (Must)
```gherkin
Escenario: Colaborador completa onboarding desde enlace de correo
  Dado que el colaborador abre en el navegador de su smartphone el enlace recibido por correo
  Y el token no ha expirado y no ha sido utilizado
  Cuando la página carga mostrando: "Hola Carlos Rosario, activa tu marcaje para Sucursal Santiago Centro"
  Y el colaborador ingresa su PIN numérico para confirmar titularidad
  Y acepta el consentimiento biométrico bajo la Ley 172-13
  Y captura su selfie frontal de referencia validada con rostro visible
  Entonces el sistema consume y anula el token de invitación de un solo uso
  Y asocia el identificador de su navegador móvil como dispositivo autorizado del empleado
  Y guarda la selfie de referencia y la marca de tiempo del consentimiento legal
  Y muestra la pantalla: "¡Dispositivo vinculado con éxito! Ya puedes registrar tu asistencia desde este teléfono"
```

### H8. Filtros y búsqueda en inventario administrativo (Should)
```gherkin
Escenario: Filtrado de terminales por tipo y estado
  Dado que el administrador está en "/admin/dispositivos" con 35 dispositivos listados
  Cuando selecciona el filtro de Tipo "Quiosco Empresa" y Estado "Activo"
  Entonces la tabla filtra en tiempo real mostrando únicamente los quioscos activos
  Y permite buscar por texto en el nombre de la terminal o sucursal
```

---

## 4. Prioridad MoSCoW por historia
- **Must**:
  - H1: Inventario y vista consolidada en `/admin/dispositivos`.
  - H2: Desvinculación y revocación con un clic con efecto inmediato.
  - H3: Modal de emparejamiento con QR dinámico efímero (10 min) por sucursal.
  - H4: Flujo de vinculación para Quiosco de Empresa en `/pair` sin contraseñas manuales.
  - H5: Flujo de emparejamiento en sitio para móvil de empleado (BYOD) con PIN, Ley 172-13 y selfie.
  - H6: Botón de envío de invitación individual por correo desde ficha del colaborador (48h).
  - H7: Flujo de activación remota desde correo con confirmación, Ley 172-13 y selfie de referencia.
- **Should**:
  - H8: Búsqueda y filtros avanzados por sucursal, tipo y estado de actividad.
- **Could**:
  - H9: Reenvío y cancelación manual de invitaciones por correo pendientes.
- **Won't**:
  - H10: Agentes de software MDM para control de dispositivos personales; rastreo continuo GPS; hardware propietario por cable o RFID.

---

## 5. Fuera de alcance
1. Gestión o borrado remoto de archivos privados en teléfonos personales de los colaboradores (MDM corporativo).
2. Lectura continua de ubicación geográfica fuera del momento en que el usuario ejecuta una acción de marcaje (`Punch`).
3. Enrolamiento facial masivo a partir de fotos preexistentes de cédula o documentos de identidad sin captura de selfie en vivo.
4. Soporte para múltiples empresas en un solo dispositivo quiosco (el quiosco se ancla estrictamente a una única empresa y sucursal).

---

## 6. Métricas de éxito
1. **Tiempo de enrolamiento de un Quiosco**: Vinculación completa de una terminal de sucursal desde el escaneo de QR hasta el modo quiosco operativo ≤ 45 segundos [Seguro].
2. **Efectividad de onboarding autónomo de empleados**: ≥ 92% de colaboradores completan exitosamente su activación BYOD y selfie de referencia mediante el enlace de correo sin requerir soporte presencial de RRHH [Probable].
3. **Inmediatez de revocación de seguridad**: Tiempo de corte de acceso tras desvincular un dispositivo ≤ 1 segundo en el servidor para impedir cualquier nuevo marcaje [Seguro].
4. **Cumplimiento legal Ley 172-13**: 100% de dispositivos enrolados cuentan con constancia auditable de versión de consentimiento, estampa de tiempo y selfie de referencia asociada [Seguro].

---

## 7. Preguntas abiertas
1. *¿Límite de dispositivos personales por empleado?*: ¿Debe restringirse a exactamente 1 smartphone personal activo por colaborador (revocando el anterior al enrolar uno nuevo), o se permite que un colaborador tenga 2 dispositivos autorizados simultáneos? [Probable: 1 único dispositivo BYOD activo por empleado para prevenir préstamos de aparatos].
2. *¿Captura de correo no registrado al invitar?*: Si la ficha de un empleado no posee correo electrónico registrado al hacer clic en "Enviar Invitación de Marcaje", ¿el sistema debe solicitar el correo en un modal emergente y actualizar la ficha, o exigir ir primero al formulario de edición de empleado? [Probable: solicitar el correo en el mismo modal y persistirlo en la ficha para agilidad de RRHH].
3. *¿Comportamiento ante limpieza de caché/cookies en Quiosco?*: Si el personal de sucursal limpia el almacenamiento local del navegador en la tablet quiosco, ¿la pantalla debe mostrar un código de error orientando a llamar al supervisor para re-escanear el QR administrativo? [Seguro: al perderse el token local, la terminal debe solicitar nueva vinculación autorizada].
4. *¿Canal alternativo de envío de invitación (WhatsApp/SMS)?*: ¿Debe incluirse en una fase inmediata la opción de "Copiar enlace de invitación" o "Enviar por WhatsApp" para empleados que no revisan correo corporativo o personal frecuentemente? [Especulando: deseable para pymes dominicanas donde WhatsApp es el canal predominante, pendiente de validación con el dueño].

---

Spec lista para aprobación del dueño.

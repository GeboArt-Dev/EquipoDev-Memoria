---
tipo: spec
proyecto: tabulatum-system
estado: propuesta
fecha: 2026-11-27
tags: [tabulatum-system, spec]
---

# Spec - Mejoras del Sistema

Enlace al índice del proyecto: [[GeboArt.Dev/Proyectos/tabulatum-system/Inicio|Tabulatum System]]

## 1. Diagnóstico y Calibración Epistémica

- `[Seguro]`: Los endpoints de la API administrativa (`/api/v1/admin/applications`, `/users`, `/plans`, `/subscriptions`) se encuentran completamente expuestos y sin ningún mecanismo de autenticación o autorización en el código base.
- `[Seguro]`: No existe protección contra ataques de fuerza bruta o saturación (rate limiting) en el endpoint de autenticación (`/api/v1/auth/login`) ni en la ingesta de telemetría (`/api/v1/telemetry/logs`), existiendo un límite estricto de 10,000 elementos en el buffer en memoria que retorna error 503 ante ráfagas.
- `[Seguro]`: La sesión emite un único JWT con validez fija de 8 horas sin mecanismo de refresco ni revocación activa; si un usuario o aplicación es desactivado en base de datos, el token emitido continúa siendo validado positivamente hasta su expiración temporal.
- `[Seguro]`: El sistema almacena métricas de salud (`heartbeats`) y registros de eventos (`system_logs`), pero carece de endpoints de lectura para consultar métricas consolidadas, estado de la flota de aplicaciones o histórico de incidentes.
- `[Probable]`: La ausencia de un procedimiento de apagado controlado (graceful shutdown) ocasiona la pérdida de logs acumulados en el buffer en memoria al detenerse el servicio.
- `[Especulando]`: Las aplicaciones cliente consumirán un volumen superior a 100 eventos de telemetría por segundo en picos de tráfico comercial.

---

## 2. Objetivo

Resolver las brechas críticas de seguridad en la administración del sistema, dotar de resiliencia al flujo de autenticación/sesiones y habilitar capacidades de consulta para la telemetría almacenada, beneficiando a los administradores de la plataforma GeboArt.Dev y a los desarrolladores de aplicaciones integradas.

---

## 3. Historias de Usuario y Criterios de Aceptación (Gherkin)

### Historia 1: Protección y Control de Acceso a la API de Administración (Prioridad: Must)

**Como** Administrador Central de la Plataforma GeboArt.Dev,  
**quiero** que todas las operaciones de aprovisionamiento (crear aplicaciones, usuarios, planes y suscripciones) requieran autenticación administrativa estricta,  
**para** evitar el aprovisionamiento no autorizado de accesos y membresías.

#### Criterios de Aceptación
- **Escenario 1.1: Intento de acceso administrativo sin credencial**
  - **Dado** que un cliente HTTP envía una petición a cualquier ruta bajo `/api/v1/admin/*`
  - **Cuando** la petición no incluye una cabecera de autenticación de superadministrador válida
  - **Entonces** el sistema rechaza la petición con código de respuesta HTTP 401 Unauthorized y cuerpo JSON indicando credencial ausente o inválida.

- **Escenario 1.2: Aprovisionamiento con credencial administrativa válida**
  - **Dado** que el Administrador Central envía una petición con la cabecera administrativa configurada
  - **Cuando** los parámetros del payload sean válidos según el contrato de la entidad solicitada
  - **Entonces** el sistema procesa la solicitud retornando código HTTP 201 Created o 200 OK con los identificadores generados.

---

### Historia 2: Limitación de Tasa (Rate Limiting) y Mitigación de DoS (Prioridad: Must)

**Como** Operador del Sistema,  
**quiero** limitar la frecuencia de peticiones en los endpoints críticos de login y de ingesta de telemetría,  
**para** proteger la infraestructura contra ataques de fuerza bruta sobre contraseñas y prevenir la saturación del buffer en memoria.

#### Criterios de Aceptación
- **Escenario 2.1: Límite de intentos de login por IP y cuenta**
  - **Dado** que una dirección IP o cuenta de usuario realiza 5 intentos fallidos consecutivos de login en un intervalo menor a 60 segundos
  - **Cuando** se realiza el intento número 6 dentro del mismo intervalo
  - **Entonces** el sistema bloquea temporalmente las peticiones con código HTTP 429 Too Many Requests y cabecera `Retry-After` que indique el tiempo de espera restante en segundos (umbral: 60 segundos).

- **Escenario 2.2: Protección de sobrecarga en ingesta de logs**
  - **Dado** que una aplicación cliente envía peticiones de logs que exceden el cupo asignado por minuto (umbral base: 60 peticiones/minuto por API Key)
  - **Cuando** se supere dicho cupo
  - **Entonces** el sistema responde con código HTTP 429 Too Many Requests sin perder los logs ya aceptados previamente en el buffer.

---

### Historia 3: Ciclo de Vida de Sesión con Tokens de Refresco y Revocación (Prioridad: Should)

**Como** Administrador de Seguridad,  
**quiero** que la autenticación emita tokens de acceso de corta duración acompañados de tokens de refresco revocables,  
**para** garantizar que los permisos y la vigencia de la suscripción se verifiquen frecuentemente y permitir invalidar sesiones comprometidas de inmediato.

#### Criterios de Aceptación
- **Escenario 3.1: Emisión inicial con access token y refresh token**
  - **Dado** un usuario activo con suscripción vigente para la aplicación solicitada
  - **Cuando** se autentica satisfactoriamente en `/api/v1/auth/login`
  - **Entonces** el sistema retorna un `access_token` (vida útil: 15 minutos) y un `refresh_token` opaco persistido con fecha límite de caducidad (vida útil: 7 días).

- **Escenario 3.2: Renovación de acceso con verificación de suscripción**
  - **Dado** un `refresh_token` válido y vigente
  - **Cuando** el cliente solicita un nuevo `access_token` en `/api/v1/auth/refresh`
  - **Y** la suscripción del usuario sigue activa y vigente
  - **Entonces** el sistema emite un nuevo `access_token` y rota el `refresh_token`.

- **Escenario 3.3: Rechazo de renovación ante suspensión de usuario o suscripción expirada**
  - **Dado** que la cuenta del usuario fue desactivada o su suscripción expiró tras la emisión del `refresh_token`
  - **Cuando** el cliente solicita renovación en `/api/v1/auth/refresh`
  - **Entonces** el sistema rechaza la solicitud con código HTTP 403 Forbidden y revoca inmediatamente el token de refresco.

- **Escenario 3.4: Revocación explícita (Logout)**
  - **Dado** una sesión activa
  - **Cuando** el usuario envía una petición de cierre de sesión a `/api/v1/auth/logout`
  - **Entonces** el sistema marca el `refresh_token` como revocado y no permite renovaciones posteriores con dicho identificador.

---

### Historia 4: Consulta y Reporte del Estado de Salud y Telemetría de Aplicaciones (Prioridad: Should)

**Como** Desarrollador / Responsable Técnico de una Aplicación Cliente,  
**quiero** consultar mediante la API el estado operativo, últimas métricas de salud y resumen de errores de mis aplicaciones,  
**para** supervisar el funcionamiento en producción sin requerir acceso de lectura a la base de datos PostgreSQL.

#### Criterios de Aceptación
- **Escenario 4.1: Consulta del estado consolidado de la flota de aplicaciones**
  - **Dado** un cliente administrativo autenticado
  - **Cuando** solicita el listado en `/api/v1/admin/applications/status`
  - **Entonces** el sistema retorna la lista de aplicaciones con su estado (`online`/`offline`), marca de tiempo del último heartbeat y métricas promedio registradas en los últimos 15 minutos (uso de CPU y memoria).

- **Escenario 4.2: Consulta de logs de error por aplicación**
  - **Dado** un cliente autenticado con el API Key de una aplicación
  - **Cuando** consulta `/api/v1/telemetry/logs?level=ERROR&limit=50`
  - **Entonces** el sistema responde con código HTTP 200 OK y la lista cronológica descendente de los últimos 50 eventos que coincidan con los filtros aplicados.

---

### Historia 5: Autoservicio de Restablecimiento de Contraseña (Prioridad: Could)

**Como** Usuario registrado en el ecosistema,  
**quiero** solicitar la recuperación de mi clave de acceso a través de un enlace de restablecimiento seguro,  
**para** recuperar el acceso a mis herramientas de forma autónoma.

#### Criterios de Aceptación
- **Escenario 5.1: Solicitud de restablecimiento**
  - **Dado** un correo registrado y activo
  - **Cuando** el usuario solicita restablecimiento en `/api/v1/auth/forgot-password`
  - **Entonces** el sistema genera un token seguro de un solo uso con caducidad de 1 hora y retorna confirmación genérica HTTP 200 OK (sin revelar si el correo existe o no).

- **Escenario 5.2: Consumo de token y cambio de contraseña**
  - **Dado** un token de restablecimiento válido y no expirado
  - **Cuando** el usuario envía la nueva contraseña a `/api/v1/auth/reset-password` cumpliendo las políticas mínimas de seguridad
  - **Entonces** el sistema actualiza el hash de la contraseña, invalida el token de restablecimiento y revoca todas las sesiones previas.

---

## 4. Prioridad MoSCoW

| Código | Historia / Capacidad | Prioridad MoSCoW | Justificación de Negocio |
| :--- | :--- | :--- | :--- |
| **H1** | Protección de la API Administrativa | **Must** | Vulnerabilidad crítica: exposición pública de creación de cuentas y licencias. |
| **H2** | Rate Limiting y Protección DoS | **Must** | Estabilidad de infraestructura y prevención de ataques de fuerza bruta en logins. |
| **H3** | Sesiones Seguras (Refresh Token + Revocación) | **Should** | Cierre de brecha de seguridad de tokens huérfanos de 8 horas de duración. |
| **H4** | Consulta de Telemetría y Salud de Aplicaciones | **Should** | Transforma la telemetría de un pozo ciego a un servicio de observabilidad útil. |
| **H5** | Autoservicio de Restablecimiento de Contraseña | **Could** | Reduce fricción operativa manual en soporte de usuarios. |
| **H6** | Facturación y Pasarela de Pago Integrada | **Won't** | Fuera de alcance de esta fase (la asignación sigue siendo por backoffice/API). |

---

## 5. Fuera de Alcance (Exclusiones de esta Fase)

- Implementación de pasarelas de pago o cobro recurrente (Stripe, Mercado Pago, etc.).
- Interfaz gráfica de usuario web (dashboard UI); el alcance se restringe exclusivamente a los contratos de la API REST.
- Soporte para autenticación federada (OAuth2 / OpenID Connect con Google, GitHub u otros proveedores externos).
- Migración de base de datos a clústeres distribuidos o almacenamiento en la nube de logs (se mantiene PostgreSQL con SQLx).

---

## 6. Métricas de Éxito

1. **Vulnerabilidad de acceso administrativo**: 0 endpoints administrativos accesibles sin credencial válida (100% de peticiones anónimas a `/api/v1/admin/*` rechazadas con HTTP 401).
2. **Resiliencia ante fuerza bruta**: Tiempo de bloqueo efectivo tras 5 intentos fallidos activado en menos de 100 ms, bloqueando el 100% de los intentos subsiguientes durante la ventana de penalización.
3. **Tiempo de revocación de acceso no autorizado**: El tiempo máximo transcurrido entre la suspensión de una cuenta/suscripción y la invalidación del acceso pasa de 8 horas a un máximo de 15 minutos (duración máxima del `access_token`).
4. **Disponibilidad del servicio de telemetría**: Tasa de éxito en la ingesta de telemetría superior al 99.9% para clientes legítimos dentro de su cuota.

---

## 7. Preguntas Abiertas

1. **Gestión de la credencial maestra de administración**: ¿Se utilizará una clave estática preconfigurada en variables de entorno (`ADMIN_API_KEY`) o se requiere un rol formal de usuario `superadmin` autenticado con usuario y contraseña?
2. **Políticas de tasa para telemetría**: ¿Cuál es el volumen esperado de logs por minuto por cada aplicación registrada para calibrar el umbral del limitador sin falsos positivos?
3. **Proveedor de correo para restablecimiento (H5)**: En caso de priorizar el autoservicio de contraseña, ¿cuál será el servicio de envío de correos transaccionales (SMTP interno, SendGrid, Amazon SES, Resend)?
4. **Estrategia de retención de telemetría**: ¿Por cuántos días se mantendrán los registros de `system_logs` y `heartbeats` en PostgreSQL antes de su purga automática?

---
*Spec lista para aprobación del dueño.*

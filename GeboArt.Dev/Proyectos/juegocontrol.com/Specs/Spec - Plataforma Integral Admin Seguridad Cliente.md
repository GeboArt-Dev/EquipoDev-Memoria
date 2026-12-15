---
tags: [juegocontrol-com, spec, admin, seguridad, cliente]
proyecto: juegocontrol.com
fecha: 2026-12-14
estado: propuesta-consenso
---

# Spec — Plataforma Integral: Sitio Seguro, Interfaz Cliente y Panel Administrativo

> **Proyecto:** [[juegocontrol.com]] (`JuegoControl`)  
> **Etapa RESPIRA®:** Transición de Revelación (R) ➔ Estructura (E) / Sistema (S)  
> **Referencias:** [[Perfil-Cliente]] · [[Revelacion/Auditoria-Tecnica]] · [[Historial-Decisiones]] · [[Pendientes]]

## Diagnóstico Inicial

`[Seguro]` `juegocontrol.com` (**JuegoControl**) presenta una base funcional desacoplada para análisis de Power Lotto (6+2), pero no es apta para operación pública multiusuario porque carece de control de acceso administrativo (RBAC), expone rutas críticas sin autenticación (`/sync/*`, `/config*`, `/backtest/prizes`, `/payments/paypal/mock-trigger`), permite el bypass de cuotas y suscripción en cliente (`localStorage`), ejecuta migraciones destructivas (`DROP TABLE`), incumple la prohibición de jerga criptográfica (`DEC-20261104-05`) y de marca única (`DEC-20261104-01`), desalinea precios en base de datos frente a `$3.99 USD/mes` (`DEC-20261104-02`) y omite tanto el Centro de Confianza público como el Centro de Cuenta del cliente y la consola de administración.

---

## 1. Objetivo

Consolidar el Trinomio Estratégico de **JuegoControl (`juegocontrol.com`)** —**(1) Sitio Web Seguro y de Confianza**, **(2) Interfaz para el Usuario Cliente** y **(3) Panel Administrativo**— para proteger la integridad de datos y finanzas de los usuarios bajo la Ley No. 172-13, erradicar brechas críticas de seguridad y gobernanza de marca, habilitar la gestión self-service de cuentas/suscripciones reales (`$3.99 USD/mes`) con contexto multi-juego (+15 loterías) y dotar al operador de un panel administrativo auditable con segregación estricta de privilegios (`role === 'admin'`).

---

## 2. Historias de Usuario, Prioridad MoSCoW y Criterios de Aceptación

### Pilar 1 — Sitio Web Seguro y de Confianza (*Trust Center* y Hardening)

#### `HU-SEG-01` — Centro de Confianza (*Trust Center*) en Lenguaje *Quiet Luxury Fintech*
- **Prioridad MoSCoW:** `Must`
- **Historia:** Como visitante o usuario potencial, quiero consultar un Centro de Confianza transparente con sellos de privacidad, exención ante el Ministerio de Hacienda, cumplimiento de la Ley No. 172-13 y estado operativo en vivo en lenguaje humano, para validar que la plataforma es legítima y segura antes de registrarme.
- **Criterios de Aceptación (Gherkin):**
  - **Escenario 1: Cumplimiento estricto de `DEC-20261104-05` en portal público y endpoints públicos**
    - **Dado** que un visitante navega por el portal público, el Centro de Confianza, los modales legales (`LegalTermsModal`) o consulta los endpoints públicos de información del sistema
    - **Cuando** se renderiza cualquier texto visible o se inspecciona la respuesta JSON pública
    - **Entonces** el contenido muestra exclusivamente lenguaje humano *Quiet Luxury Fintech* ("Cifrado de Grado Bancario", "Privacidad y Bóveda Personal", "Confidencialidad Absoluta — Ley No. 172-13", "Plataforma Analítica Independiente")
    - **Y** contiene **0 ocurrencias** de siglas técnicas o criptográficas prohibidas (`PBKDF2`, `HMAC`, `SHA256`, `Zero-IDOR`, `HS256`, `JWT`, `100,000 iteraciones`).
  - **Escenario 2: Transparencia regulatoria y ausencia de promesas mágicas (`DEC-20261104-03`)**
    - **Dado** que un visitante abre la sección del Centro de Confianza o el pie institucional
    - **Cuando** revisa los sellos de cumplimiento
    - **Entonces** visualiza explícitamente: (a) declaración de exención ante el Ministerio de Hacienda como software analítico que no capta ni intermedia apuestas, (b) compromiso de no venta ni cesión de datos bajo Ley No. 172-13, (c) aviso matemático de ausencia de promesas de ganancia garantizada, y (d) indicador de estado operativo del servicio (Operativo / En mantenimiento / Degradado y fecha de última actualización de sorteos) sin detalles técnicos internos.

#### `HU-SEG-02` — Unificación Canónica de Identidad de Marca (`DEC-20261104-01`)
- **Prioridad MoSCoW:** `Must`
- **Historia:** Como dueño de `juegocontrol.com`, quiero que todas las pantallas públicas, metadatos del navegador, documentos legales, notificaciones y respuestas de servicio utilicen exclusivamente la marca `JuegoControl` (`juegocontrol.com`), para eliminar inconsistencias heredadas como `Lotto Analyzer` y reforzar la confianza institucional.
- **Criterios de Aceptación (Gherkin):**
  - **Escenario 1: Erradicación de denominaciones heredadas**
    - **Dado** cualquier vista pública, cabecera de aplicación, título de pestaña del navegador, modal de precios/términos o correo/descripción de pago
    - **Cuando** se carga la aplicación o se ejecuta una inspección textual sobre la interfaz y textos públicos
    - **Entonces** aparece la identidad canónica `JuegoControl` / `juegocontrol.com`
    - **Y** se registran **0 ocurrencias** visibles de `Lotto Analyzer`, `LOTTOANALYZER PRO` o dominios ajenos al proyecto.

#### `HU-SEG-03` — Blindaje de Cabeceras HTTP, Limitación de Tasa (HTTP 429) y Bloqueo por Fuerza Bruta
- **Prioridad MoSCoW:** `Must`
- **Historia:** Como visitante o usuario registrado, quiero que el acceso a mi cuenta y los servicios públicos estén protegidos contra ataques automatizados, robo de sesión y abuso de peticiones, para resguardar mis credenciales y la estabilidad de la plataforma.
- **Criterios de Aceptación (Gherkin):**
  - **Escenario 1: Cabeceras de seguridad OWASP y política CORS estricta**
    - **Dado** cualquier respuesta HTTP emitida por la API o el portal web en entorno productivo
    - **Cuando** se inspeccionan las cabeceras de respuesta
    - **Entonces** están presentes `Content-Security-Policy`, `Strict-Transport-Security`, `X-Content-Type-Options: nosniff`, `X-Frame-Options: DENY`, `Referrer-Policy` y `Permissions-Policy`
    - **Y** CORS autoriza únicamente los orígenes configurados (incluyendo `https://juegocontrol.com`) sin comodines abiertos en métodos o cabeceras sensibles.
  - **Escenario 2: Limitación de tasa (`Rate Limiting`) en rutas críticas**
    - **Dado** un cliente que excede el umbral permitido de solicitudes por minuto en rutas de autenticación, registro, sincronización o ejecución de backtesting
    - **Cuando** realiza una petición adicional dentro de la ventana activa
    - **Entonces** el servidor responde con código HTTP `429` (Too Many Requests), cabecera `Retry-After` y mensaje claro en español sin trazas internas.
  - **Escenario 3: Bloqueo temporal por intentos fallidos de inicio de sesión**
    - **Dado** una cuenta registrada en `juegocontrol.com`
    - **Cuando** se registran **5 intentos consecutivos fallidos** de contraseña dentro de una ventana de **15 minutos**
    - **Entonces** la cuenta queda bloqueada temporalmente durante **15 minutos**
    - **Y** cualquier intento posterior dentro de ese lapso es rechazado sin revelar si el correo existe o no, ni permitir el acceso incluso con la contraseña correcta hasta vencer el bloqueo o ser desbloqueada por un administrador.
  - **Escenario 4: Eliminación de acceso demo simulado y secretos por defecto**
    - **Dado** el entorno de producción o fallo de conectividad con el servidor
    - **Cuando** un usuario intenta iniciar sesión
    - **Entonces** el sistema nunca permite ingresar al espacio autenticado con un usuario simulado de respaldo (`fallbackDemoUser`) ni expone credenciales demo prellenadas en el cliente, y el servidor rehúsa iniciar en producción si las claves secretas obligatorias no están configuradas externamente.

#### `HU-SEG-04` — Protección de Rutas Sensibles, Cierre de Bypass de Cuotas/Suscripción y Migraciones Seguras
- **Prioridad MoSCoW:** `Must`
- **Historia:** Como dueño de la plataforma, quiero que todas las rutas administrativas, cuotas de uso, activaciones de pago y actualizaciones de esquema de base de datos estén gobernadas exclusivamente en el servidor sin pérdida de datos, para impedir fraude, abuso de recursos o borrado de historiales de clientes.
- **Criterios de Aceptación (Gherkin):**
  - **Escenario 1: Cierre de endpoints administrativos y de prueba de pagos**
    - **Dado** un usuario anónimo o un cliente con rol estándar (`role !== 'admin'`)
    - **Cuando** intenta invocar `/api/v1/sync/*`, `/api/v1/config*` o `PUT /api/v1/backtest/prizes`
    - **Entonces** recibe HTTP `401` si no tiene sesión válida o HTTP `403` si su rol no es `admin`
    - **Y** el endpoint `/api/v1/payments/paypal/mock-trigger` permanece completamente deshabilitado en producción (respondiendo HTTP `403` o `404`), mientras las pruebas de conexión salientes validan únicamente orígenes autorizados (prevención de SSRF).
  - **Escenario 2: Cumplimiento real de cuotas y eliminación de suscripción falsa en `localStorage`**
    - **Dado** un usuario autenticado con Plan Básico Gratis (`$0/mes`)
    - **Cuando** consume cálculos de proyección de tendencias, recomendaciones, ruedas reducidas o backtesting, o selecciona actualizar a Analista Pro
    - **Entonces** todas las solicitudes envían la credencial de sesión válida al servidor, las cuotas se calculan y aplican estrictamente en el servidor, y el estado Pro solo se activa tras confirmación real del flujo de suscripción en servidor (nunca mediante claves manipulables en `localStorage`).
  - **Escenario 3: Preservación íntegra de datos ante actualizaciones de esquema**
    - **Dado** una base de datos con usuarios, boletos (`user_tickets`), presupuestos (`user_budgets`), preferencias y suscripciones existentes
    - **Cuando** la aplicación se actualiza e inicia con una nueva versión de esquema
    - **Entonces** se ejecutan migraciones versionadas no destructivas (0 sentencias `DROP TABLE` automáticas al arranque) y se conserva el **100%** de los registros previos de los usuarios.

---

### Pilar 2 — Interfaz para el Usuario Cliente

#### `HU-CLI-01` — App Shell Limpio, Navegación Estructurada y Aislamiento de Controles Técnicos
- **Prioridad MoSCoW:** `Must`
- **Historia:** Como usuario cliente autenticado, quiero navegar de forma clara y directa por URL entre Dashboard, Historial, Analítica, Generador/Ruedas Reducidas, Mis Jugadas/Finanzas Personales, Backtesting y Mi Cuenta sin ver controles técnicos de operador, para usar la plataforma con fluidez y sin confusión.
- **Criterios de Aceptación (Gherkin):**
  - **Escenario 1: Ocultamiento de controles técnicos de operador**
    - **Dado** que inicio sesión como usuario cliente (`role === 'user'`)
    - **Cuando** observo la barra superior y el menú de navegación del App Shell
    - **Entonces** no aparece ningún acceso a configuración de scraper, `security_nonce` de Loteka, endpoints de proveedor ni disparo manual de ingesta (`SettingsDrawer`)
    - **Y** puedo acceder únicamente a las vistas de cliente: Dashboard, Historial, Analítica, Generador/Ruedas Reducidas, Mis Jugadas, Backtesting y `Mi Cuenta`.
  - **Escenario 2: Navegación por rutas URL reales**
    - **Dado** que estoy dentro del espacio autenticado
    - **Cuando** selecciono una sección (por ejemplo `Mis Jugadas` o `Mi Cuenta`) o uso los botones Atrás/Adelante del navegador
    - **Entonces** la URL en la barra de direcciones refleja la ruta correspondiente, mantiene la vista activa al recargar la página y responde en **< 100 ms** en cambios locales de vista sin perder mi sesión.

#### `HU-CLI-02` — Centro de Cuenta y Seguridad del Cliente (`Mi Cuenta`)
- **Prioridad MoSCoW:** `Must`
- **Historia:** Como usuario cliente, quiero gestionar mi perfil, cambiar mi contraseña de forma segura, revisar el resumen de protección y actividad reciente de mi cuenta y ejercer mis derechos de privacidad de la Ley No. 172-13 desde `Mi Cuenta`, para tener control total sobre mis datos personales.
- **Criterios de Aceptación (Gherkin):**
  - **Escenario 1: Edición de perfil**
    - **Dado** que estoy en `Mi Cuenta`
    - **Cuando** actualizo mi nombre visible (`display_name`) dentro de los límites válidos (2 a 60 caracteres) y guardo los cambios
    - **Entonces** el sistema persiste el cambio en el servidor, muestra confirmación inmediata y actualiza mi nombre en el encabezado en menos de **1 segundo**.
  - **Escenario 2: Cambio seguro de contraseña**
    - **Dado** que estoy en la sección de seguridad de `Mi Cuenta`
    - **Cuando** ingreso mi contraseña actual correcta y una nueva contraseña válida (mínimo 8 caracteres, incluyendo mayúscula, minúscula y número o símbolo, distinta a la actual)
    - **Entonces** el sistema actualiza la contraseña, invalida sesiones previas en otros dispositivos y muestra confirmación sin exponer jerga criptográfica (`DEC-20261104-05`)
    - **Y** si la contraseña actual es incorrecta o la nueva no cumple los requisitos, rechaza el cambio con un mensaje claro indicando la corrección necesaria.
  - **Escenario 3: Resumen de actividad y protección sin tecnicismos**
    - **Dado** que accedo a `Mi Cuenta`
    - **Cuando** consulto el bloque "Protección y Actividad"
    - **Entonces** visualizo la fecha/hora de mi último acceso exitoso y el estado de protección de mi bóveda personal redactado en lenguaje humano *Quiet Luxury Fintech*.
  - **Escenario 4: Derechos de privacidad Ley No. 172-13 (Exportación y Eliminación)**
    - **Dado** que accedo al apartado de privacidad en `Mi Cuenta`
    - **Cuando** solicito descargar mis datos personales o eliminar definitivamente mi cuenta
    - **Entonces** puedo descargar un archivo estructurado (JSON) con mis datos de perfil, boletos y presupuestos en **< 5 segundos**, o confirmar con verificación explícita la eliminación irreversible de mi cuenta y bóveda personal.

#### `HU-CLI-03` — Visibilidad Real del Plan y Suscripción (`$0` vs Analista Pro `$3.99 USD/mes`)
- **Prioridad MoSCoW:** `Must`
- **Historia:** Como usuario cliente, quiero consultar en `Mi Cuenta` mi plan actual real, mi consumo de cuotas o estado de suscripción Analista Pro (`$3.99 USD/mes`) y mi historial de pagos verificados, para entender mis beneficios y administrar mi suscripción con transparencia.
- **Criterios de Aceptación (Gherkin):**
  - **Escenario 1: Estado de suscripción sincronizado con servidor**
    - **Dado** un usuario en Plan Básico Gratis (`$0/mes`) o Analista Pro (`$3.99 USD/mes`)
    - **Cuando** abre la pestaña de Plan y Facturación en `Mi Cuenta`
    - **Entonces** la interfaz consulta al servidor y muestra el nombre del plan, el precio oficial (`$0.00/mes` o `$3.99 USD/mes`), la fecha de próxima renovación o estado de cancelación y el historial real de transacciones de pago (o estado vacío si nunca ha pagado).
  - **Escenario 2: Flujo de actualización sin simulación local**
    - **Dado** un usuario Básico que hace clic en "Actualizar a Analista Pro ($3.99 USD/mes)"
    - **Cuando** completa o cancela el proceso de checkout
    - **Entonces** la activación de beneficios Pro ocurre únicamente tras validación confirmada por el servidor, y el usuario puede solicitar la cancelación de renovación desde `Mi Cuenta` sin penalizaciones.

#### `HU-CLI-04` — Contexto Multi-Juego Visible (`DEC-20261104-04`)
- **Prioridad MoSCoW:** `Should`
- **Historia:** Como usuario cliente, quiero ver claramente qué juego está activo actualmente (Power Lotto — Loteka 6+2) y explorar el catálogo transparente de próximas loterías nacionales e internacionales, para saber qué sorteos están disponibles hoy y cuáles llegarán en las siguientes fases.
- **Criterios de Aceptación (Gherkin):**
  - **Escenario 1: Selector/Indicador global de juego activo y catálogo roadmap**
    - **Dado** que estoy en el App Shell del cliente
    - **Cuando** observo el indicador multi-juego o abro el selector de loterías
    - **Entonces** veo **Power Lotto (Loteka 6+2)** marcado como **Activo** con su matriz y horario de sorteo, junto al catálogo estructurado de próximas loterías (Fase 2: ecosistema RD — Leidsa, Lotería Nacional, Loteka, Lotería Real, La Primera, La Suerte; Fase 3: diáspora EE.UU. — NY, Florida, Powerball, Mega Millions) identificadas claramente con etiqueta **Próximamente**.
  - **Escenario 2: Coherencia de contexto en vistas analíticas**
    - **Dado** que Power Lotto está seleccionado como juego activo
    - **Cuando** navego entre Dashboard, Historial, Analítica, Generador/Ruedas Reducidas y Backtesting
    - **Entonces** todas las vistas muestran el contexto del juego activo seleccionado y bloquean de forma informativa (sin errores rotos) la ejecución analítica sobre juegos marcados como `Próximamente`.

#### `HU-CLI-05` — Finanzas Personales Multi-Juego ("Mis Jugadas") y Pausa Consciente
- **Prioridad MoSCoW:** `Should`
- **Historia:** Como usuario cliente, quiero registrar mis boletos y presupuesto personal asociados al juego activo con alertas preventivas al 80% y 100% y opción de Pausa Consciente, para mantener el control de mi gasto y evitar decisiones impulsivas.
- **Criterios de Aceptación (Gherkin):**
  - **Escenario 1: Alertas de presupuesto y activación de Pausa Consciente**
    - **Dado** que tengo configurado un presupuesto mensual en mi moneda seleccionada (`DOP`, `USD` o `EUR`)
    - **Cuando** mis jugadas registradas alcanzan el **80%** o el **100%** del límite, o cuando activo voluntariamente la **Pausa Consciente de 7 días**
    - **Entonces** la interfaz muestra la alerta visual correspondiente (Ámbar al 80%, Coral al 100%) y, durante la Pausa Consciente activa, bloquea en el generador y registro de nuevas jugadas cualquier acción de apuesta nueva mientras preserva la consulta de historial y `Mi Cuenta`.

#### `HU-CLI-06` — Gestión de Sesiones Activas desde `Mi Cuenta`
- **Prioridad MoSCoW:** `Could`
- **Historia:** Como usuario cliente, quiero cerrar todas mis demás sesiones activas con un clic desde `Mi Cuenta`, para proteger mi cuenta si inicié sesión en un equipo compartido o perdido.
- **Criterios de Aceptación (Gherkin):**
  - **Escenario 1: Cierre global de otras sesiones**
    - **Dado** que tengo sesiones abiertas en dos dispositivos
    - **Cuando** pulso "Cerrar sesión en todos los demás dispositivos" desde `Mi Cuenta`
    - **Entonces** el servidor invalida los tokens emitidos con versiones anteriores y cualquier petición desde el otro dispositivo recibe HTTP `401` exigiendo nuevo inicio de sesión.

---

### Pilar 3 — Panel Administrativo (`role === 'admin'`)

#### `HU-ADM-01` — Segregación Estricta RBAC en API y UI
- **Prioridad MoSCoW:** `Must`
- **Historia:** Como administrador de `juegocontrol.com`, quiero que el Panel Administrativo y todos sus endpoints estén protegidos estrictamente por rol `admin`, para garantizar que ningún visitante anónimo ni usuario cliente estándar pueda descubrir ni ejecutar operaciones privilegiadas.
- **Criterios de Aceptación (Gherkin):**
  - **Escenario 1: Rechazo estricto en API para no administradores**
    - **Dado** cualquier endpoint bajo `/api/v1/admin/*` y los endpoints operativos protegidos (`/sync/*`, `/config*`, `PUT /backtest/prizes`)
    - **Cuando** se invoca sin token de sesión, recibe HTTP `401`
    - **Y** cuando se invoca con un usuario autenticado cuyo `role !== 'admin'`, recibe HTTP `403` sin filtrar estructura interna.
  - **Escenario 2: Invisibilidad y bloqueo de rutas administrativas en Frontend**
    - **Dado** un usuario cliente con `role === 'user'`
    - **Cuando** navega por la aplicación o intenta ingresar manualmente a la URL `/admin`
    - **Entonces** no visualiza ningún enlace ni elemento del menú administrativo y es redirigido o bloqueado con una vista de acceso denegado sin cargar datos administrativos.

#### `HU-ADM-02` — Gestión Segura de Usuarios y Protección del Último Administrador
- **Prioridad MoSCoW:** `Must`
- **Historia:** Como administrador, quiero buscar usuarios, filtrarlos por rol o estado, activar o suspender cuentas, desbloquear cuentas bloqueadas por fuerza bruta y cambiar roles con protección anti auto-bloqueo, para administrar el acceso de forma segura y dar soporte operativo.
- **Criterios de Aceptación (Gherkin):**
  - **Escenario 1: Búsqueda y filtrado paginado de usuarios**
    - **Dado** que estoy autenticado en el módulo de Usuarios del Panel Administrativo
    - **Cuando** busco por correo o nombre y filtro por rol (`user`, `admin`) o estado (`activo`, `suspendido`, `bloqueado`)
    - **Entonces** se muestra la tabla paginada con correo, nombre, rol, plan, estado, último acceso e indicador de bloqueo temporal en **< 500 ms**, sin exponer nunca contraseñas ni hashes.
  - **Escenario 2: Suspensión, reactivación y desbloqueo de cuenta**
    - **Dado** un usuario estándar seleccionado en la consola
    - **Cuando** el administrador suspende su cuenta, la reactiva o limpia un bloqueo por intentos fallidos
    - **Entonces** el cambio surte efecto inmediato (una cuenta suspendida pierde acceso a API protegida con HTTP `403` en su siguiente petición) y genera un registro en la bitácora de auditoría.
  - **Escenario 3: Protección contra auto-degradación o auto-desactivación del último `admin`**
    - **Dado** que solo existe **1** administrador activo en la plataforma (o el administrador intenta operar sobre su propia cuenta)
    - **Cuando** intenta cambiar su propio rol a `user` o suspender su propia cuenta administrativa
    - **Entonces** el servidor rechaza la operación con HTTP `409` (Conflict) o `400` y la UI muestra un aviso explícito impidiendo dejar el sistema sin administradores activos.

#### `HU-ADM-03` — Operación de Sorteos, Monitor `SyncLog` y Catálogo Multi-Juego (`LotteryMatrixConfig`)
- **Prioridad MoSCoW:** `Must`
- **Historia:** Como administrador, quiero monitorear el historial de sincronizaciones (`SyncLog`), disparar manualmente de forma controlada la sincronización de Loteka y consultar el catálogo multi-juego (`LotteryMatrixConfig`), para asegurar la continuidad y exactitud de los sorteos publicados.
- **Criterios de Aceptación (Gherkin):**
  - **Escenario 1: Visualización de `SyncLog` y disparo controlado de sincronización**
    - **Dado** que accedo a la sección de Operación de Sorteos del Panel Administrativo
    - **Cuando** consulto el estado de sincronización o ejecuto un disparo manual para Power Lotto (Loteka)
    - **Entonces** visualizo el listado cronológico de ejecuciones de `SyncLog` (fecha, estado éxito/error, cantidad de sorteos procesados, detalle resumido sin secretos)
    - **Y** el disparo manual respeta límites de frecuencia (evitando ejecuciones paralelas duplicadas), registra quién lo ejecutó en `AdminAuditLog` y actualiza el estado en pantalla al finalizar.
  - **Escenario 2: Consulta del catálogo `LotteryMatrixConfig` (Power Lotto + Roadmap 15+)**
    - **Dado** que abro la pestaña de Catálogo Multi-Juego en el Panel Administrativo
    - **Cuando** inspecciono el listado de juegos configurados
    - **Entonces** visualizo **Power Lotto (Loteka 6+2)** como `Activo` junto con los parámetros matriciales de referencia y los **15+ juegos** del roadmap (`DEC-20261104-04`) con su fase y estado de disponibilidad.

#### `HU-ADM-04` — Gestión de Suscripciones, Transacciones y Coherencia Comercial (`$3.99 USD/mes`)
- **Prioridad MoSCoW:** `Must`
- **Historia:** Como administrador, quiero consultar el listado global de suscripciones y transacciones de pago y verificar que el catálogo de planes esté alineado con `$3.99 USD/mes` (`DEC-20261104-02`), para conciliar ingresos y resolver incidencias de clientes sin incongruencias comerciales.
- **Criterios de Aceptación (Gherkin):**
  - **Escenario 1: Coherencia del catálogo de planes con `DEC-20261104-02`**
    - **Dado** el catálogo de planes almacenado en el sistema y mostrado en el Panel Administrativo y el portal público
    - **Cuando** se consulta el catálogo oficial de planes
    - **Entonces** existen exactamente los planes alineados a negocio: **Plan Básico Gratis (`$0.00/mes`)** y **Plan Analista Pro (`$3.99 USD/mes`)** (sin planes obsoletos de `$9.99` o `$19.99` activos para venta).
  - **Escenario 2: Consulta de suscripciones y transacciones**
    - **Dado** que accedo a la sección Suscripciones y Pagos del Panel Administrativo
    - **Cuando** filtro por estado de suscripción (`active`, `cancelled`, `past_due`, `trial`) o estado de pago
    - **Entonces** visualizo usuario, plan, monto, moneda, estado, proveedor y fecha de creación/renovación en tabla paginada.

#### `HU-ADM-05` — Bitácora Inmutable de Auditoría Administrativa (`AdminAuditLog`)
- **Prioridad MoSCoW:** `Must`
- **Historia:** Como administrador y auditor de cumplimiento, quiero que cada acción administrativa sensible quede registrada en una bitácora inmutable y consultable, para garantizar trazabilidad completa ante incidentes operativos o auditorías de Ley No. 172-13.
- **Criterios de Aceptación (Gherkin):**
  - **Escenario 1: Registro automático e inmutable de acciones sensibles**
    - **Dado** que un administrador ejecuta un cambio de rol, activación/suspensión o desbloqueo de usuario, disparo de sincronización, cambio de configuración de conector o ajuste de tabla de premios
    - **Cuando** la operación se completa en el servidor
    - **Entonces** se inserta automáticamente un registro en `AdminAuditLog` con: identificador del actor admin, acción ejecutada, tipo e identificador de entidad afectada, resumen de estado anterior/nuevo, dirección IP origen y marca temporal UTC
    - **Y** no existe ningún endpoint ni control en la interfaz que permita editar o eliminar registros de `AdminAuditLog`.

#### `HU-ADM-06` — Dashboard Ejecutivo Administrativo con KPIs y Visualización en Apache ECharts
- **Prioridad MoSCoW:** `Should`
- **Historia:** Como administrador, quiero visualizar un Dashboard Ejecutivo al ingresar a `/admin` con KPIs clave de negocio, salud operativa y seguridad junto con gráficos interactivos en Apache ECharts, para diagnosticar en segundos el estado integral de la plataforma.
- **Criterios de Aceptación (Gherkin):**
  - **Escenario 1: Renderizado de KPIs consolidados y gráficos reales**
    - **Dado** que ingreso al Dashboard Ejecutivo del Panel Administrativo como `role === 'admin'`
    - **Cuando** finaliza la carga inicial (en **< 1.5 segundos**)
    - **Entonces** se muestran al menos los KPIs reales calculados desde base de datos: (1) Usuarios totales y activos, (2) Suscriptores Analista Pro activos y MRR estimado en USD, (3) Total de sorteos sincronizados y estado del último sync, y (4) Alertas de seguridad (cuentas bloqueadas/suspendidas e intentos fallidos recientes)
    - **Y** se renderizan gráficos reales en Apache ECharts (evolución de usuarios/suscripciones o distribución por plan, y estado/volumen de sincronizaciones recientes) con estados vacíos claros si no hay datos históricos suficientes.

---

## 3. Resumen de Priorización MoSCoW

| ID | Pilar | Historia | Prioridad |
|---|---|---|---|
| `HU-SEG-01` | Seguridad y Confianza | Centro de Confianza y copy *Quiet Luxury Fintech* (`DEC-20261104-05`) | **Must** |
| `HU-SEG-02` | Seguridad y Confianza | Unificación canónica de marca `JuegoControl` (`DEC-20261104-01`) | **Must** |
| `HU-SEG-03` | Seguridad y Confianza | Cabeceras OWASP, rate limiting `429`, lockout fuerza bruta y cierre demo auth | **Must** |
| `HU-SEG-04` | Seguridad y Confianza | Protección de endpoints sensibles, cierre bypass cuotas/Pro y migraciones seguras | **Must** |
| `HU-CLI-01` | Interfaz Cliente | App Shell limpio, rutas URL reales y ocultamiento de controles de operador | **Must** |
| `HU-CLI-02` | Interfaz Cliente | `Mi Cuenta`: perfil, cambio de contraseña, actividad y derechos Ley 172-13 | **Must** |
| `HU-CLI-03` | Interfaz Cliente | Visibilidad real de suscripción `$0` vs `$3.99 USD/mes` y transacciones | **Must** |
| `HU-ADM-01` | Panel Administrativo | Segregación estricta RBAC (`401`/`403` en API, oculto/bloqueado en UI) | **Must** |
| `HU-ADM-02` | Panel Administrativo | Gestión de usuarios, desbloqueo y protección del último `admin` | **Must** |
| `HU-ADM-03` | Panel Administrativo | Monitor `SyncLog`, disparo Loteka controlado y catálogo `LotteryMatrixConfig` | **Must** |
| `HU-ADM-04` | Panel Administrativo | Consola de suscripciones/transacciones y coherencia de plan `$3.99 USD/mes` | **Must** |
| `HU-ADM-05` | Panel Administrativo | Bitácora inmutable de auditoría (`AdminAuditLog`) | **Must** |
| `HU-CLI-04` | Interfaz Cliente | Contexto Multi-Juego visible (Power Lotto activo + roadmap 15+ juegos) | **Should** |
| `HU-CLI-05` | Interfaz Cliente | Finanzas personales ("Mis Jugadas") por juego y Pausa Consciente | **Should** |
| `HU-ADM-06` | Panel Administrativo | Dashboard Ejecutivo con KPIs y gráficos Apache ECharts | **Should** |
| `HU-CLI-06` | Interfaz Cliente | Cierre remoto de todas las demás sesiones activas desde `Mi Cuenta` | **Could** |

---

## 4. Fuera de Alcance (*Won't Have* en esta Iteración)

1. **Ingesta productiva en vivo de los 14+ juegos de Fase 2 y Fase 3**: En esta iteración solo opera en vivo Power Lotto (Loteka 6+2); el resto del catálogo multi-juego se muestra como roadmap transparente (`Próximamente`) y estructura preparada.
2. **Pasarela de pago local dominicana (Azul / CardNet) o Stripe**: La iteración consolida la coherencia comercial y operativa sobre el flujo actual (PayPal en modo productivo controlado) sin incorporar nuevos procesadores.
3. **Intermediación, venta o reserva de boletos de lotería**: Excluido de forma permanente por `DEC-20261104-03` (exención ante el Ministerio de Hacienda).
4. **Roles administrativos granulares múltiples (`OPERADOR_SORTEOS`, `SOPORTE_SOLO_LECTURA`)**: En esta iteración se implementa la separación binaria estricta `user` vs `admin` (`role === 'admin'`).
5. **Autenticación multifactor (MFA por TOTP/SMS) y OAuth social (Google/Apple)**: Diferido para una iteración posterior de seguridad avanzada.

---

## 5. Métricas de Éxito (KPIs Verificables)

| Dimensión | Indicador | Meta Verificable | Certeza |
|---|---|---|---|
| **Seguridad y Cumplimiento** | Endpoints sensibles sin control RBAC o expuestos públicamente | **0** endpoints expuestos (`100%` retornan `401`/`403` sin `admin`) | `[Seguro]` |
| **Gobernanza de Copy y Marca** | Ocurrencias de siglas criptográficas prohibidas (`DEC-20261104-05`) o marca `Lotto Analyzer` (`DEC-20261104-01`) en UI/API pública | **0** ocurrencias detectadas en QA | `[Seguro]` |
| **Integridad de Datos** | Pérdida de registros de usuarios/boletos tras actualización de esquema | **0%** pérdida (0 `DROP TABLE` automáticos) | `[Seguro]` |
| **Seguridad de Acceso** | Protección efectiva ante fuerza bruta | Bloqueo activo al **5.º** intento fallido en 15 min y HTTP `429` ante exceso de tasa | `[Seguro]` |
| **Coherencia Comercial** | Alineación de precio oficial en BD, API, Admin y UI Cliente | **100%** consistencia en `$3.99 USD/mes` para Analista Pro | `[Seguro]` |
| **Experiencia Cliente** | Conversión en Auth Gate / adopción de `Mi Cuenta` tras Trust Center | Aumento **$\ge 20\%$** en tasa de registro frente a línea base sin Trust Center | `[Probable]` |
| **Observabilidad Admin** | Cobertura de auditoría sobre mutaciones administrativas críticas | **100%** de cambios de rol/estado, sync y config registrados en `AdminAuditLog` | `[Seguro]` |

---

## 6. Supuestos Técnicos, Preguntas Abiertas y Bifurcaciones para Etapa S

### Supuestos Documentados
1. `[Seguro]` La validación de RBAC para esta entrega se basa en el rol binario `user` vs `admin` (`role === 'admin'`), dejando extensible la estructura para futuros sub-roles (`operator`, `support`).
2. `[Probable]` El registro inicial del primer usuario administrador (`bootstrap` inicial) se realizará mediante mecanismo controlado de despliegue/entorno y nunca mediante registro público abierto.
3. `[Probable]` La publicación del catálogo de 15+ juegos en `LotteryMatrixConfig` se apoyará inicialmente en definiciones estructuradas de solo lectura para juegos futuros (`Próximamente`) hasta habilitar sus conectores oficiales en Fase 2.

### Preguntas Abiertas y Bifurcaciones para Etapa S (Arquitectura / Negocio)
1. **Almacenamiento de Sesión en Cliente (Bifurcación Técnica):** ¿Se migrará la sesión inmediatamente a cookies `HttpOnly; Secure; SameSite=Lax` (recomendado en auditoría contra XSS) o se mantendrá token de acceso corto en memoria + refresh cookie en Etapa S?
2. **Motor de Base de Datos y Migraciones:** Para el despliegue productivo del Panel Admin y la concurrencia multiusuario, ¿se ejecuta la migración completa a **PostgreSQL + Alembic** en Etapa S o se inicia con **Alembic sobre SQLite** con ruta de corte a PostgreSQL?
3. **Política de Cancelación/Eliminación de Cuenta (Ley No. 172-13):** Cuando un usuario con suscripción Analista Pro activa solicita eliminar definitivamente su cuenta, ¿el sistema cancela automáticamente la suscripción recurrente en la pasarela antes de purgar/anonimizar sus datos financieros fiscales mínimos?
4. **Periodicidad de Plan Anual:** El `Perfil-Cliente.md` menciona `$39.90 USD/año` junto al `$3.99 USD/mes` de `DEC-20261104-02`; ¿se incluye el plan anual en el catálogo visible desde esta iteración o únicamente el mensual de `$3.99 USD/mes`?
5. **Provisionamiento de Administradores:** ¿Qué cuentas o correos institucionales serán autorizados como administradores iniciales en producción?

---

**Spec lista para aprobación del dueño** · [[juegocontrol.com|Volver al MOC]] · [[Pendientes|Ir al Backlog]]


## Decisiones por consenso
- [[Acta de Consenso - plataforma-integral-admin-seguridad-cliente#D-1|D-1: Estrategia de Persistencia y Migración de Base de Datos]] — Migración SQLite no destructiva (`PRAGMA table_info` + `ALTER TABLE ADD COLUMN`, cero `DROP TABLE`) ahora + roadmap PostgreSQL/Alembic en Fase 2.
- [[Acta de Consenso - plataforma-integral-admin-seguridad-cliente#D-2|D-2: Estrategia de Sesión y Autenticación]] — JWT Bearer endurecido con `token_version` + lockout 5/15 min + cabeceras OWASP ahora; diferir cookie `HttpOnly`+CSRF al corte productivo HTTPS.
- [[Acta de Consenso - plataforma-integral-admin-seguridad-cliente#D-3|D-3: Protección RBAC y Pruebas Legacy]] — Cierre RBAC (`require_admin_user`) en `/sync/*`, `/config*`, `PUT /backtest/prizes` y `mock-trigger` (`404` en prod/`mock=false`) + actualización controlada de las 4 pruebas legacy afectadas.
- [[Acta de Consenso - plataforma-integral-admin-seguridad-cliente#D-4|D-4: Coherencia Comercial y Seguridad Cliente]] — `DEFAULT_PLANS` a `$0` y `$3.99 USD/mes` (`$39.90/año`), erradicación de `DemoQuant2026`/`fallbackDemoUser`/fake Pro en `localStorage` y adjunto obligatorio de `getAuthHeaders()` en `api.ts`.
- [[Acta de Consenso - plataforma-integral-admin-seguridad-cliente#D-5|D-5: Aprobación Etapa P ($0.00) y Compuertas Nivel 3]] — Etapa P aprobada por consenso a `$0.00 USD` para ejecución local; `git commit`/`push`, producción/secretos reales y pauta `> $0` retenidos bajo Nivel 3.

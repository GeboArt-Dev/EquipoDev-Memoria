# CheckIn (checkin.com.do)

PWA de asistencia, turnos y pre-nómina para pymes dominicanas.

La documentación canónica está en la memoria colectiva: [Inicio](D:/EquipoDev-Memoria/GeboArt.Dev/Proyectos/CheckIn/CheckIn.md), [README completo](D:/EquipoDev-Memoria/GeboArt.Dev/Proyectos/CheckIn/README.md) y [pendientes](D:/EquipoDev-Memoria/GeboArt.Dev/Proyectos/CheckIn/Pendientes.md).

Versión del proyecto: **0.6.1**, fuente canónica `package.json`. La migración documental del 2026-11-07 no cambia la versión del software. Aplicar SemVer según el contrato público y registrar cambios del proyecto en el README canónico.

## Estructura

Código: `src/`. Datos y migraciones: `prisma/`. Pruebas: junto al código y en `tests/`. Documentación, ADR, specs, UX, QA y diseño: bóveda, bajo `Documentacion/` con la jerarquía original.

## Estado

Documentación trasladada y verificada por SHA-256 el 2026-11-07. El diagnóstico actual y las limitaciones de validación se registran en la bóveda.
El rediseño integral estilo FlyonUI (ADR 016) provee un shell administrativo moderno de 260px con navegación categorizada en mayúsculas, topbar flotante con buscador ⌘K e indicador en vivo, 6 tarjetas squircle de KPIs con acentos pasteles, gráfico bicolor Recharts de asistencia vs tardanzas, medidor radial de puntualidad y tabla de marcajes en tiempo real con accesibilidad WCAG 2.1 AA.
La autenticación adopta una arquitectura split-screen estilo Payoneer a pantalla completa sin letterboxing ni barras de desplazamiento, con mockup interactivo en SVG/CSS, aros orbitales y badge de la Ley 16-92 en el panel de autoridad, junto a un formulario en píldora con degradado dinámico y registro autónomo de empresas (ADR 017). Se implementa mitigación de timing attacks en el backend mediante un hash constante para consultas sin usuario existente.
El marcaje con selfie implementa captura frontal comprimida a WebP en cliente con análisis reactivo de luminancia y consentimiento bloqueante conforme a la Ley 172-13. La supervisión en panel audita comparativas lado a lado con badges de score de similitud y banderas de vivacidad.
La terminal de quiosco físico en `/kiosk` habilita marcaje compartido por código y PIN con visor de cámara continuo y temporizador determinista de 3,000 ms para purga automática de memoria. La estación se ancla a la sucursal mediante sesión criptográfica HttpOnly de 90 días con desvinculación protegida.
La gestión de dispositivos y onboarding (ADR 013) implementa emparejamiento por QR con cuenta regresiva circular visible de 120 segundos y enrolamiento BYOD mobile-first con consentimiento Ley 172-13. El inventario en `/admin/dispositivos` permite supervisar y revocar quioscos o smartphones en tiempo real, mientras `/admin/empleados` facilita emitir invitaciones mágicas de enrolamiento.

### 📦 Nuevas Capacidades y Cambios (Almacenamiento de PDF y documentos en Supabase Storage, v0.6.2)
El PDF del corte diario y los documentos de Puestos se guardan en buckets privados de Supabase Storage (`daily-cuts`, `company-documents`) en lugar del disco efímero de Netlify, con driver local para desarrollo. Los cortes antiguos con ruta de disco regeneran su PDF al descargarlo.

### 📦 Nuevas Capacidades y Cambios (Equipo mínimo y lector QR del quiosco - ADR 040 Adenda 2, v0.6.1)
El quiosco comprueba por capacidades si el equipo puede marcar sin conexión (sin generar clave si no puede), lo informa en el latido para que el administrador lo vea en Dispositivos y exige 512 MiB libres. El borrado por QR funciona en iPad y Windows con un lector de respaldo (`jsqr`) precargado en el shell sin conexión.

Los avisos de equipo usan los textos finales de la UX (solo P-UX-18 y P-UX-19 son recomendaciones provisionales del orquestador). Un equipo compatible ve una vez por vinculación un aviso descartable que no tapa el marcaje; solo el no compatible usa diálogo modal y Escape cierra ambos. Un equipo no compatible sin red muestra su causa real, y la estación y el sondeo comparten una sola cámara abierta.

### 🔧 Referencia Técnica de Funciones y Hooks
| Identificador | Ubicación | Descripción |
|---|---|---|
| `getObjectStore` | `src/lib/domain/storage/object-store.ts` | Devuelve el almacén del driver activo (supabase o local). |
| `resolveStorageDriver` | `src/lib/domain/storage/object-store.ts` | Elige el driver según `CHECKIN_STORAGE_DRIVER` y `NODE_ENV`. |
| `assertSafeObjectPath` | `src/lib/domain/storage/object-store.ts` | Rechaza buckets y claves con traversal o caracteres inseguros. |
| `saveDailyCutPdf` | `src/lib/domain/daily-cut/daily-cut-storage.ts` | Guarda o sobrescribe el PDF del corte en `daily-cuts`. |
| `readDailyCutPdf` | `src/lib/domain/daily-cut/daily-cut-storage.ts` | Lee el PDF del corte o devuelve null si la clave es heredada o ajena. |
| `dailyCutPdfKey` | `src/lib/domain/daily-cut/daily-cut-storage.ts` | Construye la clave `{companyId}/cortes/{branchId}/{fecha}.pdf`. |
| `resolveDocumentStorageKey` | `src/lib/domain/storage/documents-storage.ts` | Construye la clave del documento de un puesto con la empresa incluida. |
| `deletePositionDocumentFiles` | `src/lib/domain/storage/documents-storage.ts` | Borra del almacén los archivos de varios documentos y cuenta los fallos. |
| `assessKioskDevice` | `src/lib/kiosk-offline/device-check.ts` | Decide OK, WARN o UNSUPPORTED a partir de las capacidades del equipo. |
| `toCapabilityReport` | `src/lib/kiosk-offline/device-check.ts` | Convierte el resultado en el informe `capability` que viaja en el latido. |
| `probeKioskDevice` | `src/lib/kiosk-offline/device-probe.ts` | Sondea WebCrypto, IndexedDB, SIMD, cámara, instalación y cuota del equipo real. |
| `runDeviceAssessment` | `src/lib/kiosk-offline/device-probe.ts` | Sondea, evalúa y guarda el resultado en `meta` con el hash del agente. |
| `createQrReader` | `src/lib/kiosk-offline/qr-reader.ts` | Elige `BarcodeDetector` nativo o el respaldo `jsqr` cargado de forma diferida. |
| `QrScanLoop` | `src/lib/kiosk-offline/qr-reader.ts` | Sondea la cámara cada 500 ms y entrega una sola vez cada texto con forma de JWS. |
| `preloadQrReader` | `src/lib/kiosk-offline/qr-reader.ts` | Carga el fragmento de `jsqr` con red para que quede en el shell sin conexión. |
| `openStationCamera` | `src/lib/kiosk-offline/camera-session.ts` | Abre la cámara de la estación esperando a que termine un sondeo propio en curso. |
| `probeCameraSettings` | `src/lib/kiosk-offline/camera-session.ts` | Lee los ajustes de la pista de la estación o abre y cierra una cámara propia si no hay ninguna. |
| `closeOnEscape` | `src/app/kiosk/kiosk-offline-views.tsx` | Manejador de teclado que cierra el aviso de compatibilidad solo con Escape. |
| `prepareAndWarmShell` | `src/lib/kiosk-offline/shell-warmup.ts` | Carga detector y `jsqr` antes de pedir al service worker que guarde el shell. |
| `capabilitySchema` | `src/lib/kiosk-offline/schemas.ts` | Valida el informe del latido: catálogo cerrado, máximo 12 códigos y sin repetidos. |
| `capabilityView` | `src/lib/kiosk-offline/panel/connectivity-view.ts` | Traduce el JSON guardado a «No compatible» o «Compatible sin certificar» para D1. |
| `CapabilityNote` | `src/app/admin/dispositivos/device-capability-note.tsx` | Pinta la compatibilidad del equipo en la tabla y tarjetas de Dispositivos. |
| `DeviceCheckNotice` | `src/app/kiosk/kiosk-offline-views.tsx` | Muestra una vez por vinculación el aviso de compatibilidad del equipo. |
| `useQrScan` | `src/app/kiosk/kiosk-offline-views.tsx` | Hook de K4 que arranca y detiene el lector QR según esté abierto. |
| `useKioskConnection` (`assessment`) | `src/app/kiosk/use-kiosk-connection.ts` | Añade `capability` a cada latido y el detalle de K0 si el equipo no es compatible. |

### 📦 Nuevas Capacidades y Cambios (Marcaje sin conexión en el quiosco - ADR 040, v0.6.0)
El quiosco vinculado puede registrar marcas sin internet: las sella y firma en el equipo, las guarda en IndexedDB y las entrega solas al volver la red con el rótulo «Registrada sin conexión», sin perder ni duplicar ninguna. QA: **APROBADO CON OBSERVACIONES** ([[GeboArt.Dev/Proyectos/CheckIn/QA/QA - marcaje-offline-quiosco|QA]]); la activación sigue cerrada hasta que el abogado valide el aviso de privacidad y el dueño añada su versión a `CONSENT_VERSIONS_COVERING_KIOSK_OFFLINE`.
- **Flag y compuerta.** `CHECKIN_FLAG_KIOSK_OFFLINE` apagado por defecto en producción; el modo se activa por sucursal solo con el flag encendido y el aviso cubierto (hoy ninguna sucursal puede activarlo).
- **Seguridad.** Sobre ECDH-ES + AES-256-GCM firmado con ECDSA P-256 del equipo (clave no exportable); el PIN solo se verifica en el servidor y nunca se guarda ni se registra; sin aviso aceptado no se toma ni se guarda selfie (`selfieOmitted`).
- **Servidor.** Rutas `config`, `device-key`, `roster`, `sync`, `wipe-receipt` y latido; bandeja `KioskOfflineSubmission` idempotente por `(deviceId, clientId)` y `(deviceId, seq)`; procesador con hora no fiable, tipo inferido, duplicados y estado del quiosco (P-8); trabajo `kiosk-offline` en `biometrics-jobs.yml`.
- **Panel.** Asistencia filtra «Registradas sin conexión», busca por comprobante y asigna marcas sin colaborador; Dispositivos muestra conexión y cola; Cortes avisa «Puede estar incompleto» y «Requiere recálculo»; el cierre de nómina pide confirmar quioscos sin sincronizar.
- **Migraciones** `20261210000500_kiosk_offline_queue` y `20261210000600_kiosk_offline_selfie_omission` (aditivas, con RLS), pendientes de aplicar por el dueño; claves y orden de despliegue en `DESPLIEGUE.md`.
- **Observaciones de QA abiertas.** `/marcar` pinta el pie sobre quioscos sin conexión aunque el flag esté apagado (H-1) y las dos copias de filtros y comprobante deben unificarse (H-2 a H-4).

### 🛠️ Parche 0.5.1 (hallazgos de los ADR 040 a 042)
- **Selfies fuera de la cola del móvil.** La cola sin conexión de `/marcar` ya no guarda fotos (Ley 172-13) y limpia las heredadas. Una marca diferida sin foto se acepta, queda en revisión con la bandera interna `SELFIE_MISSING_OFFLINE` («Marca diferida sin foto: identidad no verificada») y nunca se aprueba sola.
- **Service worker sin páginas privadas.** Versión `checkin-pwa-v3`: solo se guardan las rutas de marcaje y quiosco; el panel y las pantallas con datos personales no se cachean y se borran las ya guardadas. Al cerrar sesión se purgan también las páginas cacheadas (solo quedan estáticos y la página sin conexión).
- **Cola de marcas ligada al colaborador.** Cada marca encolada guarda su dueño; lo ajeno y lo heredado sin dueño se descarta, solo se reenvía lo propio y el cierre de sesión primero envía las marcas propias y solo bloquea si siguen pendientes por falta de red o error transitorio («Tienes N marcas sin enviar; conéctate antes de cerrar sesión», con «Salir de todos modos»); con consentimiento biométrico pendiente o sesión caducada avisa y deja salir («Entrar de nuevo»), y en todos los casos la cola se conserva hasta que otro colaborador entre en el mismo navegador (se descartan sus marcas con un aviso único) y luego pide al service worker borrar las páginas cacheadas (`PURGE_PRIVATE_CACHE`). Si el cierre de sesión falla sin conexión, la sesión sigue abierta y se avisa («No se pudo cerrar la sesión sin conexión…») en todos los botones de salida. Las marcas heredadas sin dueño se descartan con un aviso único, y sin dueño ni red se informa que no se pudo guardar. Al reenviar, 401 (sesión caducada), 408, 429 y 5xx conservan la marca (con aviso «Tu sesión caducó…»), un 403 por falta de consentimiento biométrico la conserva con su aviso y se reenvía al aceptarlo, un 2xx con JSON con `id` la da por enviada (un 2xx sin `id`, como el HTML de un portal cautivo, se guarda sin conexión), un 409 solo aparece si la marca original ya no existe, otros códigos (404, 413) se conservan con aviso y solo 400 y 403 definitivos la descartan con aviso; cada envío tiene límite de 10 s (con respaldo para Safari < 16) y un envío sin respuesta corta el resto del reenvío.
- **Cierre de nómina con marcas en revisión.** El servidor exige confirmar con una nota (5 a 500 caracteres) cuando hay marcas `PENDING` de los colaboradores del periodo y lo deja en la bitácora (`payroll.close.pending_ack`). El total de pendientes que muestra el periodo es el real. No cambia ningún cálculo.
- **Última conexión del quiosco.** `Device.lastSeenAt` se actualiza en cada contacto autenticado, como máximo una vez por minuto, sin retrasar la respuesta (escritura de mejor esfuerzo).
- **Tendencia falsa retirada** de la tarjeta Puntualidad del panel.
- **Ronda 2 de revisión.** Nueva bandera interna `DEFERRED_NO_DELAY` (marca «diferida» con menos de 2 minutos de retraso): siempre a revisión. La aprobación masiva excluye estas marcas y las de `SELFIE_MISSING_OFFLINE` (se deciden una a una) e informa cuántas quedaron fuera.
- Sin migración. Límite conocido: una marca en revisión que llega después del cierre del periodo no se puede decidir; el aviso posterior al cierre está en pendientes.

### 📦 Nuevas Capacidades y Cambios (Solicitudes de Permiso y Avisos de Emergencia - ADR 039, v0.5.0)
El colaborador solicita permisos y licencias legales (Art. 54 CT: matrimonio, fallecimiento de un familiar, alumbramiento) y avisa emergencias desde su portal; el supervisor, Gestión Humana o el administrador los resuelven en el panel. Detrás del flag `CHECKIN_FLAG_LEAVE_REQUESTS` (apagado en producción por defecto; encenderlo lo decide el dueño). Política de no penalización: nada descuenta, sanciona ni crea Novedades de forma automática.
- **Reglas.** La licencia legal empieza el día laborable siguiente si el hecho ocurre en la jornada y ese día se paga completo; siempre es con salario. El permiso ordinario sin salario exige la aceptación del colaborador (Art. 51.1; estado `AWAITING_EMPLOYEE`). La emergencia es un aviso con efecto inmediato (ventana de 24 h, Art. 58 CT y fuerza mayor): sin revisar o no justificada aparece como «Emergencia avisada», nunca como falta automática. Un aviso tardío sin fuerza mayor se informa a Gestión Humana sin efecto automático.
- **Una sola cobertura.** `RequestSegment` es la unidad de cobertura; `shiftLeaveCoverage` y `leaveDayStatus` (`src/lib/domain/leave/`) alimentan el corte diario, Asistencia, el Dashboard («Con permiso hoy»), la sugerencia disciplinaria y la nómina. El corte distingue permiso parcial (`PARTIAL_LEAVE_ABSENT`), tardanza ajustada, turno nocturno y `EMERGENCY_NOTICE`, y usa el horario base desde su activación sin recalcular el pasado. En nómina, HOURLY suma horas pagadas y DAILY suma días; el permiso sin salario aceptado y la emergencia sin revisar solo generan avisos (`UNPAID_LEAVE`, `LEAVE_PENDING_REVIEW`).
- **Salud (Ley 172-13).** Datos y justificantes de salud cifrados con AES-256-GCM (`HEALTH_DATA_ENCRYPTION_KEY`, 64 hexadecimales, sin valor por defecto; sin clave, 503 `HEALTH_KEY_MISSING`), consentimiento expreso y escrito (`POST /api/employee/health-consent`), bucket privado `leave-attachments`, enlaces firmados de 5 minutos ligados a la sesión y auditados. Justificante opcional por defecto; la empresa puede exigirlo por tipo. Conservación: 5 años desde la terminación del contrato (en esta iteración no se purga nada).
- **Centro de notificaciones** (`/api/notifications`, sondeo cada 30 s), recordatorio de 24 h y de justificante vencido (`/api/internal/leave/reminders`, job `leave-reminders` de `biometrics-jobs.yml`), cancelación automática de pendientes tras una baja laboral, y corrección del ADR 035 (sugerencia disciplinaria por empresa, sin `PUNCH_DISPUTE` y con fechas en la zona de la empresa).
- **Migración** aditiva en 4 archivos (`20261210000000` a `20261210000300`, con RLS en cada tabla nueva), ensayada en una base desechable y pendiente de aplicar. Pendiente para la segunda entrega: tipos legales con `offered: false` (maternidad, lactancia, atención pediátrica, preaviso, trabajo doméstico y menores). Formalizado en el ADR 039; detalle en la nota de implementación de la bóveda.
- **Interfaz (portal).** Tarjeta «Permisos» en `/marcar` con «Avisar una emergencia» visible sin desplazar en 360 px; asistente de 3 pasos para solicitar (`/marcar/permisos/nueva`) y para avisar (`/marcar/emergencia`), listado y detalle con cancelar, terminar antes, adjuntar, responder y aceptar o no un permiso sin salario. La emergencia usa ámbar y nunca rojo, y «No aprobada» va en gris, para que ninguna pantalla se lea como sanción. Solo las emergencias se encolan sin conexión (`deferred` y `deviceNoticeAt`); la solicitud regular exige red, porque la vista previa de turnos y el plazo dependen del servidor.
- **Interfaz (panel).** `/admin/solicitudes` con KPIs que filtran, banda de emergencias sin revisar, filtros guardados en la URL, etiqueta «Sin resolver · N h», aprobación por lote (máximo 50) y detalle lateral con decisión «Con salario / Sin salario» sin valor por defecto, aprobación parcial y motivos de lista cerrada. El motivo y los justificantes de salud solo los ve Gestión Humana, con aviso de privacidad y enlace de 5 minutos bajo demanda. El registro por un tercero exige «¿Por qué lo registras tú?» y la revisión de una emergencia siempre la hace otra persona.
- **Interfaz (configuración y transversales).** Pestaña «Permisos y licencias» (anticipación, modo Informativo o Exigido —bloqueado sin Reglamento depositado—, duración máxima, justificantes por tipo, tipos propios y catálogo legal de solo lectura). Centro de notificaciones real en panel y portal con contador y prioridad alta arriba; estados «Con permiso», «Emergencia avisada» (ámbar) y «Permiso parcial sin entrada» en Turnos, corte y Dashboard; avisos de emergencia pendiente en el cierre de nómina y de coincidencias al emitir una amonestación (solo informan).

### 🔒 Parche 0.4.1 (devfix Q-13, ADR 039)
Migración aditiva `20261209000001_enable_rls_missing_tables`: habilita RLS (sin políticas, mismo patrón de `20261012030000_enable_rls`) en `DailyBranchCut`, `JobPosition`, `PositionDocument`, `KioskOtp`, `DisciplinaryNotice` y `BiometricRecheck`; nuevo test de guarda `tests/rls-guard.test.ts`. Pendiente de aplicar.

### 📦 Nuevas Capacidades y Cambios (Motor de Validación Facial Real y Prueba de Vida - ADR 038, v0.4.0)
La validación facial deja de ser simulada. El servicio propio `services/face` (Node 22, ONNX Runtime, imagen distroless no-root, modelos de licencia permisiva montados por volumen; ver `services/face/MODELOS.md`) detecta el rostro, extrae un vector y clasifica la prueba de vida pasiva sobre la foto fija. La app lo consume desde `src/lib/domain/biometrics` con `FACE_ENGINE=selfhosted`, timeout de 1,500 ms y circuito (5 fallos, 30 s). Fallo seguro: si el motor cae, falta la referencia, esta es ilegible o la selfie no se sube, la marca queda en `PENDING` con su bandera (`FACE_ENGINE_UNAVAILABLE`, `FACE_NO_REFERENCE`, `FACE_REFERENCE_UNREADABLE`, `SELFIE_UPLOAD_FAILED`); nunca se rechaza ni se aprueba en silencio. Sin rostro o con poca calidad se devuelve 422 `FACE_CAPTURE_RETRY` hasta 2 veces (`captureAttempt`); el tercer intento registra la marca en revisión. El guard `assertBiometricConfig` (en `src/instrumentation.ts`) impide arrancar en producción con `FACE_ENGINE` vacío o `mock`, URL `http://`, token menor de 32 caracteres o sin `BIOMETRIC_ENCRYPTION_KEY` (ya no hay respaldo con `SESSION_SECRET` ni clave por defecto), y `/api/health` informa `faceEngine` y `faceConfig`. Se conserva la foto de referencia cifrada junto al vector versionado por modelo; el re-enrolamiento es supervisado (invitación `REENROL`). Nuevos: foto de referencia para el revisor (`GET /api/admin/punches/{id}/reference-photo`, con bitácora), estado y re-enrolamiento (`/api/admin/biometrics/enrollment-status`, `/api/admin/employees/{id}/face/reenroll`), purga de selfies por `selfieRetentionDays`, reintento de verificaciones (`BiometricRecheck`) y backfill con recifrado (`scripts/biometrics/backfill-face.ts`, ensayo por defecto). La versión del consentimiento la fija el servidor. La migración `20261209000000_add_face_engine_adr038` es aditiva y está pendiente de aplicar. Formalizado en el ADR 038.

**Interfaz del ADR 038 (Bloque 2, frontend).**
- Marcaje (`/marcar` y quiosco): una marca con `review: true` muestra «Marca registrada, en revisión» sin motivos faciales, y el 422 `FACE_CAPTURE_RETRY` reabre la cámara con un aviso guiado enviando `captureAttempt` 2 y 3. El quiosco conserva código y PIN durante el reintento y el reintento se reinicia al editarlos.
- Marcas diferidas: la cola offline las reenvía con `captureAttempt: 3` porque nadie puede repetir la foto al sincronizar. Así un rostro dudoso queda en revisión y no se pierde la marca por un 422.
- Revisión: la foto de referencia se carga desde `/api/admin/punches/{id}/reference-photo` con estados de carga y error por código HTTP, y `faceStatus`/`livenessStatus` se etiquetan en lenguaje no técnico con puntaje, umbral (80 %), motor y latencia. La selfie purgada dice «Imagen eliminada por política de retención» y el reintento del motor se muestra como evidencia que no cambia el estado.
- Colaboradores: la tabla y la ficha muestran «Enrolado», «Requiere re-enrolamiento» o «Sin enrolar», y «Re-enrolar» (solo ADMIN, HR y SUPER_ADMIN) genera la invitación supervisada. El estado se lee de la base en el servidor, por lo que la interfaz no consume `enrollment-status`.
- Onboarding: cada error `FACE_*` tiene su mensaje y vuelve a la cámara con el foco en el aviso, y si el motor no está disponible conserva la foto para reenviarla.
- Accesibilidad: los avisos usan `role="status"` con foco programático (sin `role="alert"`, para no sonar a sanción), objetivos táctiles de 44 px y diseño mobile-first sin cambios de maquetación.

### 📦 Nuevas Capacidades y Cambios (devfix-ui-overflow-movil-y-copy-tour, v0.3.2)
El contenedor de contenido de `src/app/admin/layout.tsx` usa `relative overflow-x-clip` para contener los `.sr-only` absolutos de las tablas, que ensanchaban el documento en móvil (375 px). El tour de Turnos pasa a titularse «Asignar un turno a un colaborador» y los textos de todos los tours nombran los botones tal como se ven en pantalla.

### 📦 Nuevas Capacidades y Cambios (devfix-guided-tour-interactividad-turnos, v0.3.1)
`GuidedTourSpotlight` y `GuidedTourOverlay` soportan interacciones reales con listas blancas (`SAFE_NAVIGATION_SELECTORS`), detección de `translate` en Tailwind CSS v4, `scrollIntoView` único por paso y filtrado `data-tour-internal="true"` en `MutationObserver`. Además, `GuidedTourPracticeBanner` blinda `window.fetch` en modo práctica contra mutaciones HTTP, `CollaboratorsShiftsTable` abre el modal de detalle al pulsar una fila y `seedMinimalResilience` aprovisiona datos demo mínimos solo fuera de producción; en producción es obligatoria la variable `INITIAL_ADMIN_PASSWORD` (documentada con `INITIAL_ADMIN_EMAIL` en `.env.example`) y no se siembran colaborador ni plantillas demo.

### 📦 Nuevas Capacidades y Cambios (devfix-prisma-init-login-resilience)
Se implementa resiliencia contra fallos de inicialización y conexión de base de datos (`PrismaClientInitializationError`) en las Server Actions de autenticación `loginAdmin` y `loginEmployee`, retornando un mensaje amigable y preservando los valores ingresados. Se configura la fuente de datos explícita en `src/lib/db.ts` y se asegura la invocación de `redirect()` fuera de bloques `try/catch` para preservar el control de flujo nativo de Next.js.

### 📦 Nuevas Capacidades y Cambios (Régimen Disciplinario Progresivo y Amonestaciones Escritas - ADR 035)
Se implementan el modal nativo `<dialog>` accesible `DisciplinaryModal` y el drawer `@container` `DisciplinaryNoticeDrawer` para la formalización asistida de amonestaciones y registro de acuse bajo los Arts. 42 y 47 del Código de Trabajo RD. La interfaz incorpora validación bloqueante anti-multas (Arts. 196 y 211 CT), registro de fe pública con dos testigos patronales ante negativa de firma según doctrina SCJ, y puntos de acceso directo en la ficha del colaborador bajo WCAG 2.1 AA.

### 📦 Nuevas Capacidades y Cambios (Auto-Onboarding con OCR y Enrolamiento OTP Quiosco - ADR 029)
El wizard de onboarding en `/onboarding/[token]` integra captura y compresión en Canvas HTML5 con verificación asistida de cédula y validación algorítmica Módulo 10 JCE bajo WCAG 2.1 AA. Para terminales empotradas en pared, `/admin/dispositivos` y `/pair` habilitan vinculación por código OTP criptográfico de 6 dígitos mediante `<dialog>` nativo y casillas segmentadas con autofoco y pegado inteligente.

### 📦 Nuevas Capacidades y Cambios (Control de Período de Prueba TSS y Alerta noCotizaTss - ADR 027)
El sistema incorpora el semáforo reactivo `TssProbationBadge` con CSS Container Queries (`@container`) y el modal accesible nativo `<dialog>` `TssFormalizeDialog` para la formalización en 1 clic de la cotización ante el SUIR/TSS tras 90 días (Art. 32 CT). El formulario de colaboradores y el desglose de pre-nómina integran el switch asistido `noCotizaTss` y píldoras `Exento TSS (Prueba)` con recálculo atómico de nóminas abiertas bajo WCAG 2.1 AA.

### 📦 Nuevas Capacidades y Cambios (Planillas Oficiales DGT-3 y DGT-4 para SIRLA)
El módulo administrativo de Planillas Oficiales DGT / SIRLA (`/admin/reportes/dgt`) implementa pre-flight validation algorítmica con semáforo de integridad, modal nativo accesible `<dialog>` y Bento Grid responsive `@container` para formularios DGT-3 y DGT-4 (ADR 026). La descarga de archivos CSV delimitados RFC 4180 con neutralización de inyección de fórmulas y resúmenes ejecutivos en PDF con hash SHA-256 garantiza interoperabilidad estricta con el Ministerio de Trabajo bajo WCAG 2.1 AA.

### 📦 Nuevas Capacidades y Cambios (comunicaciones-terminacion-dgt-48h)
Se implementa el subsistema integral de comunicaciones formales de terminación laboral ante el Ministerio de Trabajo (DGT) bajo el plazo fatal de 48 horas hábiles normado por los Arts. 77, 91, 92 y 100 del Código de Trabajo de la República Dominicana. Incorpora motor determinista de cálculo de plazos hábiles con exclusión de fines de semana y feriados oficiales, semáforo reactivo con CSS Container Queries `DgtDeadlineBadge`, generación de cartas oficiales vectoriales en PDFKit con casilla para sello y hash SHA-256, modales nativos `<dialog>` accesibles con ordinales legales y radicación ministerial fehaciente (ADR 025).

### 📦 Nuevas Capacidades y Cambios (gestion-de-puestos-y-documentacion-operativa)
El módulo de Puestos (`/admin/puestos`) incorpora catálogo de cargos con Bento Grid de 4 KPIs, modales accesibles basados en `<dialog>` nativo y drawer para gestión de manuales operativos con streaming seguro (ADR 024). Integra selector de puesto en la ficha del colaborador y navegación formal bajo la sección «PERSONAL & RRHH» cumpliendo WCAG 2.1 AA.

### 📦 Nuevas Capacidades y Cambios (tutorial-interactivo-contextual-como-se-hace)
El subsistema de tours interactivos contextuales (`(?) ¿Cómo se hace?`) asiste paso a paso en pantallas administrativas clave (`/admin/turnos`, `/admin/colaboradores`, `/admin/sucursales`, `/admin/nomina`, `/admin/cortes`, `/admin/dispositivos`) mediante un modal con botón superior **X** accesible, sin botones textuales redundantes y con selección dual entre práctica simulada sin mutaciones y asistencia guiada en vivo (ADR 023). Integra resalte visual de DOM mediante SVG spotlight, banner informativo de práctica y persistencia en `localStorage` bajo WCAG 2.1 AA.

### 📦 Nuevas Capacidades y Cambios (recibo-de-pago-oficial-dominicano-2-copias)
Se implementa el diálogo accesible `PrintPayslipsDialog` para la emisión y descarga en lote de recibos de pago quincenales en modo 2 copias (Copia Empresa + Copia Colaborador conforme al Art. 222 del Código de Trabajo RD). La vista de nómina (`/admin/nomina/[id]`) incorpora selección de colaboradores, descarga individual directa y acceso destacado en el volante y drawer de pre-nómina bajo WCAG 2.1 AA.

### 📦 Nuevas Capacidades y Cambios (etapa-1-cimientos-colaborador-cedula-auditoria)
Se incorpora el validador algorítmico oficial de Cédula Dominicana (Módulo 10 JCE con vector de pesos `[1, 2, 1, 2, 1, 2, 1, 2, 1, 2]` y filtro numérico en vivo) y se amplía la ficha del colaborador con correo electrónico opcional, fecha de nacimiento, sexo (`M`/`F`) y soporte integral de periodicidades salariales (`MONTHLY`, `BIWEEKLY`, `WEEKLY`, `HOURLY`). Además, se exige nota obligatoria de 5 a 500 caracteres al aprobar marcajes (individual o masivamente) y se expone directamente la columna `Nota / Justificación` en la vista y exportación CSV de la bitácora de auditoría.

### 📦 Nuevas Capacidades y Cambios (devfix-emparejar-dispositivo-cta)
Se restituye `allowedDevOrigins` dinámico en `next.config.ts` y la sincronización reactiva de tokens en `PairClient` sin `setState` sincrónico en efectos, garantizando la hidratación completa de los botones CTA tras escanear el QR desde dispositivos en red LAN. Se unifican los manejadores de teclado `Enter`, el payload BYOD y los tokens semánticos de alto contraste en temas claro y oscuro conforme a WCAG 2.1 AA.

### 📦 Nuevas Capacidades y Cambios (devfix-tema-oscuro-dashboard)
Se corrige la tematización en el App Shell y Dashboard administrativo sustituyendo fondos duros fijos (`bg-white` y `bg-[#F8F7FA]`) por tokens semánticos adaptativos (`bg-bg`, `bg-surface`, `bg-surface-muted`, `shadow-card`), garantizando un lienzo `#101218` con tarjetas `#1a1d26` en tema oscuro y `#f8f7fa` con tarjetas blancas en tema claro. Las gráficas de Recharts y micro-contenedores pasteles adaptan automáticamente sus ejes, grillas y contrastes sin desincronización visual bajo WCAG 2.1 AA.

### 📦 Nuevas Capacidades y Cambios (modernizacion-interfaz-grafica)
Se modernizan integralmente las interfaces administrativas y el quiosco físico bajo el sistema FlyonUI con Bento Grids modulares, paleta pastel y cobertura sistemática de los 5 estados de UI (ADR 019). Incorpora planificación semanal de turnos con detección visual preventiva de jornadas mayores a 44h semanales (Art. 147 CT dominicano) y desglose individual de nómina en SlideDrawer accesible.

### 📦 Nuevas Capacidades y Cambios (portal-colaborador-marcar-moderno)
El portal de autoservicio del colaborador en `/marcar` adopta una arquitectura dark-mode inmersiva con reloj digital en vivo, radar de geocerca en tiempo real por Haversine y botón contextual inteligente (ADR 018). Incorpora visualización de 6 burbujas de asistencia semanal (L a S) con cálculo de puntualidad y contador de horas acumuladas con barra de avance hacia la jornada legal de 44h (Código de Trabajo RD).

### 📦 Nuevas Capacidades y Cambios (devfix-auth-viewport-adaptive-scaling)
Se incorpora escalado adaptativo vertical y contención elástica en `PhoneMockup` y `AuthHeroPanel` (`max-h-[38vh]`, `shrink-0` y padding proporcional) para garantizar visibilidad total al 100% de zoom del badge legal y controles en pantallas de 768p a 1080p. Se añaden salvaguardas anti-recorte con `min-h-0` y scroll vertical de respaldo en el panel derecho para viewports ultrabajos.

### 📦 Nuevas Capacidades y Cambios (devfix-auth-fullwidth-layout)
Se optimizan las vistas de autenticación (`/login` y `/registro`) eliminando el encajonamiento tipo carta (*letterboxing*) y barras de scroll no deseadas mediante un layout full-width de borde a borde (`w-full min-w-full m-0 p-0`, `lg:h-dvh`, `overflow-hidden` en desktop y `overflow-x-hidden` en móvil).

### 📦 Nuevas Capacidades y Cambios (auth-split-screen-payoneer)
La autenticación adopta una arquitectura split-screen flotante inspirada en Payoneer con chasis de smartphone interactivo en SVG/CSS puro, aros orbitales y badge legal Ley 16-92 en el panel hero, junto a formularios ergonómicos en tarjeta derecha con medidor de fortaleza de contraseña, consentimiento Ley 172-13 y registro corporativo autónomo (ADR 017).

### 📦 Nuevas Capacidades y Cambios (rediseño-visual-flyonui)
El rediseño integral estilo FlyonUI (ADR 016) moderniza la experiencia de administración con un sidebar fijo de 260px organizado en grupos semánticos en mayúsculas, estados de selección en cápsula suave y topbar flotante con buscador global ⌘K, reloj de Santo Domingo e indicador reactivo en vivo. El dashboard operativo incorpora 6 tarjetas squircle de KPIs en paleta pastel, gráficos bicolores con Recharts, medidor radial de puntualidad y tabla interactiva de marcajes en vivo con tabla oculta para lectores de pantalla conforme a WCAG 2.1 AA.

### 📦 Nuevas Capacidades y Cambios (gestion-dispositivos-y-onboarding-qr)
El módulo de Gestión de Dispositivos y Onboarding QR (ADR 013) centraliza la administración y auditoría de terminales quiosco y teléfonos móviles BYOD con kill-switch de revocación inmediata en un clic. Permite el emparejamiento de estaciones mediante códigos QR dinámicos con cuenta regresiva circular de 120 segundos y habilita el autoservicio de enrolamiento para colaboradores vía invitaciones por correo electrónico (Magic Links con TTL de 48h) con configuración de PIN, firma digital bajo la Ley 172-13 y cifrado simétrico AES-256-GCM para la selfie de referencia base.

### 📦 Nuevas Capacidades y Cambios (modo-quiosco-dispositivo-empresa)
El Modo Quiosco Físico y Terminal de Sucursal (ADR 012) convierte cualquier tablet, laptop o smartphone corporativo con cámara frontal en un reloj checador colectivo para sucursales sin costos de hardware propietario. Permite a los colaboradores identificarse en menos de 3.5 segundos con su código y PIN protegido con máscara, capturando selfie frontal obligatoria con georreferencia fija a la sucursal (`distanceM = 0`), purga total de datos de memoria en pantalla a los 3,000 ms exactos y protección anti-fuerza bruta de 60 segundos tras 3 fallos de PIN.

### 📦 Nuevas Capacidades y Cambios (marcaje-con-selfie-y-validacion-facial)
El Marcaje con Selfie y Validación Facial Antisuplantación (ADR 011) erradica el buddy punching exigiendo captura fotográfica frontal comprimida en cliente (WebP $\le 300\text{ KB}$) con retroalimentación reactiva de luminancia y consentimiento previo mandatorio bajo la Ley 172-13. El motor antifraude clasifica automáticamente marcajes con score $\ge 80\%$ como aprobados y desvía coincidencias inferiores a revisión humana en `/admin/asistencia` con comparativa visual lado a lado y signed URLs efímeras de 15 minutos.

### 🔧 Referencia Técnica de Funciones y Hooks
| Identificador | Ubicación | Descripción |
|---|---|---|
| `receiveOfflineItems` | `src/lib/kiosk-offline/receive.ts` | Verifica la firma, abre el sobre, comprueba el PIN y guarda cada marca en la bandeja sin duplicar. |
| `buildClockEvidence` | `src/lib/kiosk-offline/receive.ts` | Arma la evidencia de hora de una marca sin incluir PIN ni imagen. |
| `openEnvelope` | `src/lib/kiosk-offline/crypto.ts` | Abre el sobre con ECDH-ES, HKDF y AES-GCM usando la cabecera como dato autenticado. |
| `verifyEnvelopeSignature` | `src/lib/kiosk-offline/crypto.ts` | Verifica la firma ECDSA P-256 del equipo sobre el resumen del sobre. |
| `signTimeAnchor` | `src/lib/kiosk-offline/crypto.ts` | Emite el ancla de hora del servidor firmada con HMAC y ligada al equipo. |
| `verifyTimeAnchor` | `src/lib/kiosk-offline/crypto.ts` | Comprueba en tiempo constante que el ancla es válida y pertenece al equipo. |
| `signWipeAuthorization` | `src/lib/kiosk-offline/crypto.ts` | Firma con ES256 la autorización de borrado que vale 30 minutos. |
| `loadSealingKeys` | `src/lib/kiosk-offline/crypto.ts` | Carga las claves de sellado del entorno sin valores por defecto y sin revelar su valor al fallar. |
| `registerDeviceKey` | `src/lib/kiosk-offline/service.ts` | Registra la clave del equipo, calcula su elegibilidad y devuelve el siguiente `seq`. |
| `recordContact` | `src/lib/kiosk-offline/service.ts` | Registra el contacto del quiosco con su cola, desfase de reloj y huecos de secuencia. |
| `applyWipeReceipt` | `src/lib/kiosk-offline/service.ts` | Aplica el recibo de borrado y retira la clave del equipo con 30 días de gracia. |
| `consumeDeviceRate` | `src/lib/kiosk-offline/rate-limit.ts` | Limita a 30 peticiones por minuto y equipo con una sola sentencia atómica. |
| `authenticateSignedRequest` | `src/lib/kiosk-offline/request-auth.ts` | Autentica una petición por la firma del equipo y su contador anti-repetición. |
| `processSubmission` | `src/lib/punch/offline/process.ts` | Evalúa una marca recibida con la fecha de la marca y crea el `Punch` o el intento rechazado. |
| `processPendingSubmissions` | `src/lib/punch/offline/process.ts` | Procesa la bandeja por equipo y `seq` dentro de un presupuesto de tiempo. |
| `createOfflinePunch` | `src/lib/punch/offline/process.ts` | Aplica duplicados, tipo, periodo cerrado y evaluación para crear el `Punch` en una transacción. |
| `evaluateOfflineClock` | `src/lib/punch/offline/clock.ts` | Juzga si la hora declarada por el quiosco es fiable sin corregirla nunca. |
| `detectOrderViolations` | `src/lib/punch/offline/clock.ts` | Detecta marcas cuyo orden de captura contradice el de sus horas. |
| `inferOfflinePunchType` | `src/lib/punch/offline/infer-type.ts` | Asigna el tipo de evento según el turno y las marcas del día o lo deja por confirmar. |
| `classifyOfflineDuplicate` | `src/lib/punch/offline/duplicates.ts` | Distingue el duplicado exacto del mismo quiosco de un posible duplicado de otro origen. |
| `evaluateKioskState` | `src/lib/punch/offline/kiosk-state.ts` | Decide si una marca entra pendiente o rechazada según el quiosco esté revocado, suspendido o vencido. |
| `resolveApprovalChoice` | `src/lib/punch/offline/approval-choice.ts` | Resuelve la hora y el tipo que el revisor elige al aprobar una marca sin conexión. |
| `favorableTimeSource` | `src/lib/punch/offline/approval-choice.ts` | Señala la hora más favorable al colaborador según el tipo de marca. |
| `assignSubmission` | `src/lib/punch/offline/assign.ts` | Asigna una marca sin colaborador verificado a una persona con nota y la deja aprobada o pendiente. |
| `discardRevokedBatch` | `src/lib/punch/offline/assign.ts` | Descarta por lote las marcas de un quiosco revocado con motivo y nota. |
| `markCutRecalcRequired` | `src/lib/punch/offline/approval-handlers.ts` | Marca «requiere recálculo» el corte del día cuando se aprueba una marca sin conexión. |
| `notifyPeriodStale` | `src/lib/punch/offline/approval-handlers.ts` | Avisa que un periodo abierto y ya calculado recibió una marca sin conexión aprobada. |
| `setBranchOffline` | `src/lib/kiosk-offline/admin-settings.ts` | Activa o desactiva el modo por sucursal con compuerta de consentimiento y auditoría. |
| `issueWipeAuthorization` | `src/lib/kiosk-offline/admin-settings.ts` | Emite el QR de borrado solo para quioscos con marcas de 7 días o más. |
| `runKioskOfflineJobs` | `src/lib/kiosk-offline/jobs.ts` | Procesa la bandeja, deriva alertas con `dedupeKey` y purga las fotos vencidas. |
| `computeSyncWarnings` | `src/lib/kiosk-offline/cut-warnings.ts` | Calcula los quioscos que dejan un corte «Puede estar incompleto». |
| `loadUnsyncedKiosks` | `src/lib/payroll/unsynced-kiosks.ts` | Lista los quioscos posiblemente sin sincronizar al cerrar un periodo de nómina. |
| `getFlagDefinition` | `src/lib/punch/flag-catalog.ts` | Entrega la definición única de una bandera de marca (etiqueta, icono, bloqueante, solo revisor). |
| `sanitizeOfflineFlags` | `src/lib/punch/flag-catalog.ts` | Filtra las banderas `OFFLINE_*` válidas y sin repetir. |
| `kioskOfflineConsentReady` | `src/lib/domain/biometrics/consent.ts` | Compuerta de activación: falsa mientras ninguna versión del aviso cubra el modo sin conexión. |
| `hasKioskOfflineConsent` | `src/lib/domain/biometrics/consent.ts` | Indica si el colaborador aceptó una versión del aviso que cubre el modo sin conexión. |
| `loadKioskOfflineMode` | `src/app/kiosk/offline-mode.ts` | Decide en el servidor si el quiosco monta el modo sin conexión. |
| `useKioskConnection` | `src/app/kiosk/use-kiosk-connection.ts` | Hook que une sonda, latido y cola para el indicador de conexión del quiosco. |
| `deriveConnectionView` | `src/lib/kiosk-offline/connection-view.ts` | Traduce el estado de red y de cola al texto e icono de uno de los estados del indicador. |
| `KioskClock` | `src/lib/kiosk-offline/time.ts` | Guarda el ancla de hora y detecta saltos del reloj con el reloj monotónico. |
| `HeartbeatScheduler` | `src/lib/kiosk-offline/heartbeat.ts` | Programa el latido cada 5 minutos, al reconectar y a demanda. |
| `appendEnvelope` | `src/lib/kiosk-offline/store.ts` | Escribe un sobre y sus contadores en una transacción duradera con límites de capacidad. |
| `deleteConfirmed` | `src/lib/kiosk-offline/store.ts` | Borra de la cola los sobres que el servidor confirmó. |
| `wipeAll` | `src/lib/kiosk-offline/store.ts` | Borra la base local y las cachés del shell del modo sin conexión. |
| `generateReceipt` | `src/lib/kiosk-offline/crypto-client.ts` | Genera el comprobante de 6 símbolos con muestreo por rechazo sin sesgo. |
| `shiftLeaveCoverage` | `src/lib/domain/leave/coverage.ts` | Calcula qué parte de un turno cubren los permisos aprobados, pendientes y las emergencias (única fuente de cobertura). |
| `leaveDayStatus` | `src/lib/domain/leave/day-status.ts` | Traduce la cobertura a un estado de día neutro (`ON_LEAVE`, `PARTIAL_LEAVE_ABSENT`, emergencia avisada). |
| `countsAsOnLeave` | `src/lib/domain/leave/day-status.ts` | Define en un solo lugar qué estados cuentan como «con permiso» para el Dashboard y el corte diario. |
| `alertEligibility` | `src/lib/domain/leave/alert-eligibility.ts` | Indica si un turno debe esperar marcaje según su cobertura, para la futura alerta de ausencia (#25). |
| `canPerform` | `src/lib/domain/leave/permissions.ts` | Aplica la matriz de permisos por rol, sucursal, propiedad y registro por tercero. |
| `nextState` | `src/lib/domain/leave/transitions.ts` | Resuelve la transición de estado de una solicitud y las operaciones sobre sus tramos. |
| `projectLeaveForViewer` | `src/lib/domain/leave/projection.ts` | Devuelve la vista de una solicitud ocultando el contenido de salud a quien no está autorizado. |
| `sanitizeLeaveForAudit` | `src/lib/domain/leave/projection.ts` | Quita de la bitácora todo texto de una solicitud de salud. |
| `computeLegalLeaveSpan` | `src/lib/domain/leave/working-days.ts` | Calcula los días laborables de una licencia legal desde el día siguiente al hecho. |
| `classifyEmergencyNotice` | `src/lib/domain/leave/emergency-window.ts` | Clasifica un aviso de emergencia dentro o fuera de las 24 h del Art. 58. |
| `evaluateAdvance` | `src/lib/domain/leave/advance.ts` | Evalúa la anticipación pedida por el Reglamento Interior en modo informativo o exigido. |
| `detectOverlaps` | `src/lib/domain/leave/overlaps.ts` | Detecta solapes entre tramos y acepta una emergencia repetida como aviso duplicado informativo. |
| `payrollLeaveEffect` | `src/lib/domain/leave/payroll-effect.ts` | Calcula horas y días de permiso para nómina sin descontar nunca. |
| `myDayLeave` | `src/lib/domain/leave/my-day.ts` | Clasifica la insignia de permiso de un día en «Ver mis turnos». |
| `listLeaveInbox` | `src/app/admin/solicitudes/actions.ts` | Lista la bandeja de solicitudes con filtros, orden y cursor aplicados en el servidor. |
| `getLeaveInboxCounts` | `src/app/admin/solicitudes/actions.ts` | Cuenta KPIs y pestañas sobre todo el alcance del rol. |
| `buildInboxWhere` | `src/lib/leave/inbox.ts` | Construye el filtro de Prisma de la bandeja atando al supervisor a su sucursal. |
| `removeAttachment` | `src/lib/leave/attachments.ts` | Oculta un justificante con borrado lógico sin destruir el objeto cifrado. |
| `enqueueEmergency` | `src/lib/leave-ui/emergency-queue.ts` | Encola un aviso sin conexión ligado al colaborador y sin texto de salud. |
| `flushEmergencyQueue` | `src/lib/leave-ui/emergency-queue.ts` | Reenvía solo los avisos vigentes del colaborador de la sesión. |
| `clearEmergencyQueue` | `src/lib/leave-ui/emergency-queue.ts` | Vacía la cola sin conexión al cerrar sesión. |
| `useEmergencyQueue` | `src/components/leave/use-emergency-queue.ts` | Hook que reenvía la cola al volver la red y avisa lo enviado o vencido. |
| `useUnreadCount` | `src/components/leave/use-unread-count.ts` | Hook que sondea cada 30 s el contador de notificaciones sin leer. |
| `useOnline` | `src/components/leave/use-online.ts` | Hook que informa si el navegador tiene conexión. |
| `loginAdmin` | `src/app/login/actions.ts` | Server Action para login administrativo con envoltorio resiliente de excepciones de base de datos y redirección a `/admin`. |
| `loginEmployee` | `src/app/login/actions.ts` | Server Action para login de colaboradores por código y PIN con manejo de fallos de conexión y redirección a `/marcar`. |
| `DeviceOtpModal` | `src/app/admin/dispositivos/device-otp-modal.tsx` | Modal nativo `<dialog>` accesible para generación y cuenta regresiva de código OTP de quiosco (TTL 600s). |
| `PairClient` | `src/app/pair/pair-client.tsx` | Vista unificada de enrolamiento con selector segmentado (QR o 6 casillas OTP con avance y pegado inteligente). |
| `OnboardingWizardView` | `src/app/onboarding/[token]/page.tsx` | Wizard de onboarding de 4 pasos con OCR de Cédula Dominicana, compresión Canvas y validación Módulo 10 JCE. |
| `generateKioskOtp` | `src/lib/devices/kiosk-otp.ts` | Genera código OTP de 6 dígitos criptoseguro con TTL de 10 min e invalida tokens previos de la sucursal. |
| `verifyKioskOtp` | `src/lib/devices/kiosk-otp.ts` | Valida código OTP con tasa límite de 5 intentos fallidos y enrola el dispositivo KIOSK en la base de datos. |
| `parseCedulaOcrText` | `src/lib/domain/ocr/cedula-ocr.ts` | Extrae y normaliza datos de identidad dominicana desde texto OCR evaluando el algoritmo Módulo 10 JCE. |
| `processCedulaOcrImage` | `src/lib/domain/ocr/cedula-ocr.ts` | Procesa imagen en base64 de cédula extrayendo campos biográficos y validando su consistencia matemática. |
| `TSS_2026` | `src/lib/domain/rd-rules.ts` | Tabla canónica de parámetros y topes de la Seguridad Social según Resolución CNSS/TSS 01-2025. |
| `ISR_2026` | `src/lib/domain/rd-rules.ts` | Escala anual oficial de retención de Impuesto Sobre la Renta asalariados según Ley 11-92 (DGII). |
| `calculateTss` | `src/lib/domain/payroll-engine.ts` | Calcula los aportes y retenciones de TSS aplicando topes legales según la periodicidad laboral. |
| `calculateAnnualIsr` | `src/lib/domain/payroll-engine.ts` | Calcula el ISR anual acumulativo aplicando progresivamente los 4 tramos de la escala DGII. |
| `getTssProbationStatus` | `src/lib/domain/payroll/tss-probation.ts` | Evalúa el estado del período de prueba de 90 días naturales y vigencia de la exención de TSS conforme al Art. 32 CT. |
| `toggleEmployeeTssCotizacionAction` | `src/app/admin/empleados/actions.ts` | Server Action para formalizar la cotización TSS recalculando atómicamente nóminas abiertas e ignorando cerradas. |
| `TssProbationBadge` | `src/components/payroll/tss-probation-badge.tsx` | Semáforo reactivo con CSS Container Queries para seguimiento del plazo de prueba y alerta crítica de vencimiento. |
| `TssFormalizeDialog` | `src/components/payroll/tss-formalize-dialog.tsx` | Modal nativo `<dialog>` accesible para confirmación en 1 clic del alta formal del colaborador ante la TSS. |
| `SirlaDashboard` | `src/app/admin/reportes/dgt/sirla-dashboard.tsx` | Dashboard interactivo de planillas ministeriales DGT-3 y DGT-4 con pre-flight validation Módulo 10 y exportación SIRLA. |
| `getSirlaPreviewDataAction` | `src/app/admin/reportes/dgt/actions.ts` | Server Action para compilar en memoria la vista previa y auditoría de integridad para planillas ministeriales. |
| `validateSirlaPreflight` | `src/lib/domain/dgt/sirla-validator.ts` | Valida integridad de datos (Módulo 10, salarios y puestos) y emite diagnósticos bloqueantes. |
| `formatDgt3Csv` | `src/lib/domain/dgt/sirla-engine.ts` | Formatea el archivo plano delimitado RFC 4180 para la planilla anual DGT-3 con neutralización anti-inyección. |
| `formatDgt4Csv` | `src/lib/domain/dgt/sirla-engine.ts` | Formatea el archivo plano delimitado RFC 4180 para novedades mensuales DGT-4 con causas legales y clasificaciones. |
| `generateSirlaSummaryPdf` | `src/lib/domain/dgt/sirla-summary-pdf.ts` | Compila el comprobante patronal ejecutivo en PDF con metadatos de empresa, desglose de masa salarial y hash SHA-256. |
| `calculateDgt48hDeadline` | `src/lib/domain/dgt/dgt-deadline-calculator.ts` | Calcula deterministamente el vencimiento fatal de 48 horas hábiles excluyendo feriados dominicanos y fines de semana con prórroga a las 12:00 meridiano. |
| `generateDgtTerminationPdf` | `src/lib/domain/dgt/dgt-termination-pdf.ts` | Genera la carta formal vectorial DGT en PDFKit según el Art. CT con casilla para sello ministerial y hash SHA-256. |
| `registerDgtFilingAction` | `src/app/admin/novedades/dgt-actions.ts` | Server Action para asentar fehacientemente el número de recibo, sede y fecha de radicación formal ministerial. |
| `lockTerminationCauseAction` | `src/app/admin/novedades/dgt-actions.ts` | Server Action para blindar con inmutabilidad procesal (Art. 92 CT) los ordinales y causa de despido invocados. |
| `DgtDeadlineBadge` | `src/components/dgt/dgt-deadline-badge.tsx` | Semáforo reactivo con CSS Container Queries para monitoreo del plazo fatal DGT de 48 horas con tooltip accesible. |
| `DgtLegalCauseDialog` | `src/components/dgt/dgt-legal-cause-dialog.tsx` | Modal nativo `<dialog>` accesible para selección de ordinales del Art. 88 CT y narración fáctica con inmutabilidad Art. 92. |
| `DgtFilingDialog` | `src/components/dgt/dgt-filing-dialog.tsx` | Modal nativo `<dialog>` accesible para captura del número de radicación y depósito ministerial con sello. |
| `listPositionsAction` | `src/app/admin/puestos/actions.ts` | Server Action para listar puestos organizacionales con contadores de empleados activos y manuales adjuntos. |
| `createPositionAction` | `src/app/admin/puestos/actions.ts` | Server Action para crear un nuevo puesto con validación de unicidad por empresa y registro inmutable en auditoría. |
| `updatePositionAction` | `src/app/admin/puestos/actions.ts` | Server Action para actualizar los datos y perfil de un puesto garantizando no colisión de denominación. |
| `deletePositionAction` | `src/app/admin/puestos/actions.ts` | Server Action para eliminar un puesto con bloqueo estricto si mantiene colaboradores activos asignados. |
| `uploadPositionDocumentAction` | `src/app/admin/puestos/actions.ts` | Server Action para subir manuales operativos con validación de Magic Bytes y cuota máxima de 15 MB. |
| `getPositionsForSelectAction` | `src/app/admin/puestos/actions.ts` | Server Action que retorna el catálogo de puestos activos para selectores en formularios de colaboradores. |
| `validateMagicBytes` | `src/lib/domain/storage/documents-storage.ts` | Valida firmas binarias de archivos (PDF, Word, PNG, JPEG) para neutralizar malware y extensiones falsificadas. |
| `PositionsView` | `src/app/admin/puestos/positions-view.tsx` | Vista principal del catálogo de puestos con Bento Grid de 4 KPIs, filtros reactivos y tabla accesible. |
| `PositionDialog` | `src/app/admin/puestos/position-dialog.tsx` | Diálogo modal accesible basado en la primitiva nativa `<dialog>` para alta y edición de puestos. |
| `PositionDocumentsDrawer` | `src/app/admin/puestos/position-documents-drawer.tsx` | Panel lateral para visualización, subida y administración de manuales y documentación operativa adjunta. |
| `useGuidedTour` | `src/lib/guided-tour/tour-store.tsx` | Hook consumidor del contexto de tutorial interactivo para controlar apertura, modo y avance de pasos. |
| `getTourForPathname` | `src/lib/guided-tour/tour-catalog.ts` | Resuelve la definición canónica del tutorial correspondiente a una ruta administrativa activa. |
| `GuidedTourModal` | `src/components/ui/guided-tour/guided-tour-modal.tsx` | Diálogo modal accesible con botón superior X y opciones de práctica o ejecución en vivo. |
| `GuidedTourTrigger` | `src/components/ui/guided-tour/guided-tour-trigger.tsx` | Botón contextual integrado en cabeceras para invocar la asistencia interactiva de la pantalla. |
| `GuidedTourSpotlight` | `src/components/ui/guided-tour/guided-tour-spotlight.tsx` | Resalte perimetral y tooltip flotante interactivo para guiar al usuario sobre el DOM real. |
| `GuidedTourPracticeBanner` | `src/components/ui/guided-tour/guided-tour-practice-banner.tsx` | Banner superior que previene mutaciones en base de datos y notifica el modo práctica activo. |
| `AdminGuidedTourWrapper` | `src/components/ui/guided-tour/admin-tour-wrapper.tsx` | Contenedor proveedor de contexto e inyección de modales de asistencia en el App Shell. |
| `formatMontoEnLetrasRD` | `src/lib/domain/payroll/number-to-words-do.ts` | Convierte deterministamente un importe numérico a letras en mayúsculas con centavos y desglose oficial en pesos dominicanos. |
| `computeSalaryParameters` | `src/lib/domain/payroll/payslip-data-engine.ts` | Calcula parámetros salariales dominicanos (Valor Día con divisor 23.83, VHN, horas extras 35% y feriado 100%) bajo Art. 34 Regl. 258-93. |
| `getPayslipData` | `src/lib/domain/payroll/payslip-data-engine.ts` | Consolida la grilla diaria de 15 días, haberes, retenciones TSS/ISR y aportes patronales informativos para un colaborador. |
| `getPayslipBatchData` | `src/lib/domain/payroll/payslip-data-engine.ts` | Extrae y consolida en lote los datos de comprobantes de pago de múltiples colaboradores para un período de nómina. |
| `generatePayslipPdf` | `src/lib/domain/payroll/payslip-pdf.ts` | Genera el documento PDF vectorial Letter de comprobante de pago quincenal en modo 1 o 2 copias con hash criptográfico SHA-256. |
| `PrintPayslipsDialog` | `src/app/admin/nomina/components/print-payslips-dialog.tsx` | Diálogo modal accesible para configurar e iniciar la descarga en lote o individual de recibos oficiales en PDF. |
| `calculateDailyCut` | `src/lib/domain/daily-cut/daily-cut-engine.ts` | Calcula métricas consolidadas, tardanzas, horas ordinarias y extras a partir de marcajes y turnos en fecha AST. |
| `generateBranchDailyCut` | `src/lib/domain/daily-cut/daily-cut-engine.ts` | Orquesta la extracción de datos, ejecución del motor, persistencia transaccional y despacho de notificación. |
| `generateDailyCutPdf` | `src/lib/domain/daily-cut/daily-cut-pdf.ts` | Genera el documento PDF formal vectorizado con membrete corporativo, Bento KPIs y hash SHA-256. |
| `maskCedula` | `src/lib/domain/daily-cut/daily-cut-pdf.ts` | Anonimiza la cédula dominicana al formato `***-****123-4` conforme a la Ley 172-13. |
| `sendDailyCutEmail` | `src/lib/domain/daily-cut/daily-cut-mailer.ts` | Despacha el correo transaccional con la plantilla HTML y el documento PDF adjunto. |
| `generateDailyCutAction` | `src/app/admin/cortes/actions.ts` | Server Action para solicitar la generación o recálculo manual del corte de una sucursal. |
| `resendDailyCutEmailAction` | `src/app/admin/cortes/actions.ts` | Server Action para reintentar el despacho del informe por correo recuperando o regenerando el PDF. |
| `updateBranchCutConfigAction` | `src/app/admin/cortes/actions.ts` | Server Action para actualizar la lista de correos destinatarios, horario y estado activo del corte diario. |
| `verifyCronSecret` | `src/app/api/cron/daily-cut/route.ts` | Valida la cabecera Bearer del cron mediante comparación en tiempo constante para mitigar timing attacks. |
| `validateDominicanCedula` | `src/lib/domain/cedula-rd.ts` | Valida una Cédula de Identidad y Electoral Dominicana de 11 dígitos según el algoritmo oficial Módulo 10 de la JCE. |
| `computeDominicanCedulaCheckDigit` | `src/lib/domain/cedula-rd.ts` | Calcula el dígito verificador esperado para los primeros 10 dígitos de una cédula aplicando los pesos `[1,2,1,2,1,2,1,2,1,2]`. |
| `formatDominicanCedula` | `src/lib/domain/cedula-rd.ts` | Formatea una cadena de 11 dígitos numéricos al patrón estándar dominicano `XXX-XXXXXXX-X`. |
| `soloNumeros` | `src/lib/domain/cedula-rd.ts` | Elimina cualquier carácter no numérico de una cadena y la recorta al límite máximo de dígitos especificado. |
| `onlyDigitsKeyFilter` | `src/lib/domain/cedula-rd.ts` | Filtra eventos de teclado permitiendo únicamente dígitos numéricos, teclas de control y atajos del sistema. |
| `extractAuditNote` | `src/lib/domain/reports-engine.ts` | Extrae la nota, motivo o justificación registrada en los metadatos `before`/`after` de un evento de `AuditLog`. |
| `ApproveForm` | `src/app/admin/asistencia/reject-form.tsx` | Formulario modal accesible para aprobar un marcaje individual con nota obligatoria de 5 a 500 caracteres y chips rápidos. |
| `BentoCard` | `src/components/ui/bento-card.tsx` | Tarjeta modular Bento con contenedor squircle pastel, cifras tabular-nums, badges delta y barra de capacidad. |
| `SlideDrawer` | `src/components/ui/slide-drawer.tsx` | Panel lateral deslizable accesible con trampa de foco y bloqueo de scroll para desglose analítico sin perder contexto. |
| `CommandPalette` | `src/components/admin/command-palette.tsx` | Buscador y paleta de comandos reactiva accesible activable con atajo global ⌘K o Ctrl+K. |
| `DenseTable` | `src/components/ui/dense-table.tsx` | Contenedor de tabla de alta densidad con filas de 52px, avatares deterministas y tipografía tabular-nums. |
| `DenseAvatar` | `src/components/ui/dense-table.tsx` | Avatar determinista con iniciales sobre fondo pastel que garantiza contraste accesible en listas masivas. |
| `CollaboratorBreakdownDrawer` | `src/components/payroll/collaborator-breakdown-drawer.tsx` | Desglose individual de prenómina con horas ordinarias, extras (35%/100%), TSS (AFP 2.87%, SFS 3.04%) e ISR DGII. |
| `WeekAuditDrawer` | `src/components/payroll/week-audit-drawer.tsx` | Drawer interactivo nativo `<dialog>` con container queries y tokens semánticos que audita la descomposición de semanas partidas ($W_1$ vs $W_2$) y certifica la identidad matemática de horas extras RD. |
| `NotificationsDrawer` | `src/components/admin/notifications-drawer.tsx` | Panel lateral de alertas operativas en tiempo real para supervisión sin recarga del App Shell. |
| `EmptyState` | `src/components/ui/empty-state.tsx` | Componente estándar para vistas sin datos con icono temático, descripción clara y llamada a la acción. |
| `ErrorAlert` | `src/components/ui/error-alert.tsx` | Alerta accesible para el estado de error de interfaz con acción de reintento idempotente no destructiva. |
| `BentoCardSkeleton` | `src/components/ui/skeleton-loaders.tsx` | Esqueleto de carga con dimensiones fijas para tarjetas Bento que garantiza CLS ≤ 0.05. |
| `DenseTableSkeleton` | `src/components/ui/skeleton-loaders.tsx` | Esqueleto pre-renderizado de filas de 52px para prevenir parpadeos en tablas operativas. |
| `ShiftGridSkeleton` | `src/components/ui/skeleton-loaders.tsx` | Esqueleto estructural de 7 columnas diarias para el planificador semanal de turnos. |
| `PayrollBentoSkeleton` | `src/components/ui/skeleton-loaders.tsx` | Esqueleto de 5 columnas para el bloque financiero superior de pre-nómina. |
| `PhoneMockup` | `src/components/auth/phone-mockup.tsx` | Mockup interactivo en SVG/CSS de smartphone que simula la interfaz móvil activa de CheckIn con geocerca y asistencia semanal. |
| `AuthHeroPanel` | `src/components/auth/auth-hero-panel.tsx` | Panel institucional izquierdo con degradado atmosférico, aros orbitales SVG, mockup y badge de cumplimiento Ley 16-92. |
| `AuthHeader` | `src/components/auth/auth-header.tsx` | Cabecera del formulario de autenticación con logo responsivo y botón píldora alternador entre login y registro. |
| `AuthFooter` | `src/components/auth/auth-footer.tsx` | Pie de página con copyright institucional 2026, enlace de soporte y selector de huso horario oficial GMT-4. |
| `AuthShell` | `src/components/auth/auth-shell.tsx` | Contenedor principal split-screen responsivo full-width edge-to-edge de 12 columnas sin scroll horizontal ni vertical en desktop. |
| `LoginForm` | `src/components/auth/login-form.tsx` | Formulario dual accesible de inicio de sesión para administradores y colaboradores con tabs y toggle interactivo de contraseña. |
| `RegisterForm` | `src/components/auth/register-form.tsx` | Formulario de alta corporativa con medidor dinámico de robustez de contraseña y aceptación mandatoria de Ley 172-13. |
| `registerCompany` | `src/app/registro/actions.ts` | Server Action que provisiona atómicamente la empresa, sucursal principal, usuario administrador y sesión activa. |
| `generateCompanySlug` | `src/lib/auth/slug.ts` | Genera y normaliza un slug único y seguro a partir del nombre comercial de la empresa. |
| `Sidebar` | `src/app/admin/shell/sidebar.tsx` | Menú lateral administrativo de 260px con navegación agrupada en categorías mayúsculas, badges vivos y perfil de usuario. |
| `Topbar` | `src/app/admin/shell/topbar.tsx` | Barra superior flotante con buscador global ⌘K, indicador reactivo en vivo, fecha local y selector de usuario. |
| `NavItem` | `src/app/admin/shell/nav-item.tsx` | Enlace de navegación con estado activo en cápsula suave, badge de contador y soporte accesible aria-current. |
| `KpiCard` | `src/app/admin/dashboard/kpi-card.tsx` | Tarjeta squircle de métricas operativas con acento pastel, indicador de tendencia, progreso y micro-interacciones hover. |

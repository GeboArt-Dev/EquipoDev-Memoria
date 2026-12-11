---
tags: [CheckIn, adr]
tipo: adr
proyecto: CheckIn
numero: "040"
estado: aprobado (dueño, 2026-12-10, con todas las recomendaciones del architect)
adenda_1: "aprobada por el dueño 2026-12-10 (cambia §5.1, §5.5, §5.12 y UX K3.3)"
adenda_2: "aprobada por el dueño 2026-12-11 (niveles A/B, 512 MiB, jsqr y qrcode; sin compra de equipos)"
fecha: 2026-12-10
autor: architect
backlog: "#24 (relacionadas #19, #20, #25, #25b)"
sustituye: "ADR 034 §4.3; ajusta ADR 034 §6.1 solo para quioscos vinculados con modo offline activo"
---
# ADR 040 - Marcaje sin conexión en el quiosco (offline seguro)

Proyecto: [[GeboArt.Dev/Proyectos/CheckIn/CheckIn]] · Spec: [[GeboArt.Dev/Proyectos/CheckIn/Specs/Spec - marcaje-offline-quiosco|Spec - Marcaje sin conexión en el quiosco (aprobada 2026-12-10)]] · UX: [[GeboArt.Dev/Proyectos/CheckIn/UX/UX - marcaje-offline-quiosco|UX - Marcaje sin conexión en el quiosco (aprobada 2026-12-10)]] · Decisión: [[GeboArt.Dev/Proyectos/CheckIn/Decisiones/Decision - revocar-adr034-cola-offline-quiosco|Revocar ADR 034 §4.3 (solo quioscos)]] · ADR sustituido en parte: [[GeboArt.Dev/Proyectos/CheckIn/ADR/ADR 034 - Estandarizacion PWA Modo Quiosco Fullscreen|ADR 034]]
Antecedentes: [[GeboArt.Dev/Proyectos/CheckIn/ADR/ADR 011 - Marcaje con Selfie y Validacion Facial Antisuplantacion|ADR 011]] · [[GeboArt.Dev/Proyectos/CheckIn/ADR/ADR 012 - Modo Quiosco Fisico y Terminal de Sucursal|ADR 012]] · [[GeboArt.Dev/Proyectos/CheckIn/ADR/ADR 021 - Integracion Novedades Asistencia RD Cortes Diarios TSS y API Publica|ADR 021]] · [[GeboArt.Dev/Proyectos/CheckIn/ADR/ADR 029 - Auto-Onboarding OCR Cedula y Enrolamiento OTP Quiosco|ADR 029]] · [[GeboArt.Dev/Proyectos/CheckIn/ADR/ADR 038 - Motor de Validacion Facial Real y Prueba de Vida|ADR 038]] · [[GeboArt.Dev/Proyectos/CheckIn/ADR/ADR 039 - Solicitudes de Permiso y Avisos de Emergencia|ADR 039]] · Dependencia: [[GeboArt.Dev/Proyectos/CheckIn/Specs/Spec - nomina-deteccion-cambios-posteriores-y-recalculo-con-motivo|Spec nómina: cambios posteriores (pendiente)]] · Coordinación: ADR 041 (alertas de ausencia, #25) y ADR 042 (antifraude, #25b), en redacción paralela.

> **Resumen.** El quiosco vinculado de una sucursal con el modo offline activo guarda cada marca sin red en IndexedDB **sellada con la clave pública del servidor** (el propio equipo no puede leerla) y **firmada con una clave del equipo no exportable**. El PIN viaja dentro del sobre sellado y solo el servidor lo verifica. Al volver la red, el quiosco entrega la cola por lotes idempotentes (`deviceId + clientId` y `deviceId + seq`), el servidor la guarda de forma duradera **antes** de confirmar y después la evalúa con la fecha de la marca, la hora acotada por anclas firmadas del servidor y el tipo de evento inferido. No se puede garantizar «0 marcas perdidas» en sentido absoluto en una PWA; sí se garantiza **0 pérdidas silenciosas** (toda pérdida se detecta y se audita) y se proponen alternativas (§8.2, D-1).

---

## 0. Grounding, pre-flight y diagnóstico

### 0.1 Memoria consultada
- Guía de trabajo, `CheckIn.md`, `Pendientes.md`, spec, UX, decisión, ADR 011, 012, 021, 034, 038 y 039 (por secciones), y `Aprendizajes/Hipotesis-Validadas.md`. Consulta por sistema de archivos; no se usó el MCP de grafo.
- [Grounding Memoria]: se aplica `[HV-FE-001]` (primitivas nativas antes que dependencias JS): IndexedDB y WebCrypto nativos, sin Dexie, `idb`, Workbox ni `next-pwa`. La única dependencia nueva es un detector de rostro (§3), porque la plataforma no ofrece uno nativo en Safari ni en Chrome estable.
- [Grounding Memoria]: se descarta de nuevo la verificación facial en el dispositivo (ADR 011, ADR 034 §4.3, spec P-2). El equipo solo detecta que **hay** un rostro; no compara ni guarda plantillas.

### 0.2 Hechos verificados en el código (rama `development`, v0.5.0)

| # | Hecho | Evidencia | Certeza |
|---|---|---|---|
| C-1 | El quiosco marca solo en línea: `deferred: false`, `occurredAt = receivedAt = new Date()` del servidor. | `src/app/api/kiosk/punch/route.ts:165-167, 209` | [Seguro] |
| C-2 | Idempotencia actual: `Punch.clientId` único por `(employeeId, clientId)`. Una marca offline con PIN erróneo no tiene `employeeId` fiable, así que esta clave no basta. | `prisma/schema.prisma:589, 599` | [Seguro] |
| C-3 | `evaluatePunch` ya tiene `MAX_DEFERRED_H = 72`, `FUTURE_TIMESTAMP`, `CLOCK_SKEW` (5 min) y `DEFERRED_TOO_OLD`. | `src/lib/punch/evaluate.ts:6, 68-71` | [Seguro] |
| C-4 | La relación laboral se comprueba con `todayInSantoDomingo()`, no con la fecha de la marca. | `api/kiosk/punch/route.ts:111` | [Seguro] |
| C-5 | El límite de intentos de PIN vive en memoria del proceso (`Map`). En funciones serverless es por instancia. | `src/lib/auth/kiosk-rate-limit.ts:14` | [Seguro] el código; [Probable] que en Netlify no limite entre instancias |
| C-6 | La sesión del quiosco es un JWT HS256 de 90 días en cookie `HttpOnly`; no hay vencimiento guardado en `Device`. | `src/lib/auth/kiosk-session.ts:6, 26-31` | [Seguro] |
| C-7 | `Device.lastSeenAt` solo se escribe al vincular; ninguna ruta lo actualiza después. La columna «Última conexión» del panel no refleja el contacto real. | `grep lastSeenAt`: solo `activate`, `enrollment`, `invitations`, `kiosk-otp` | [Seguro] |
| C-8 | `Device` distingue revocación (`status = REVOKED`) y suspensión (`suspendedAt`). Cada vinculación crea un `Device` nuevo. | `schema.prisma:1007-1032`; `kiosk-device.ts:20-22` | [Seguro] |
| C-9 | `Punch` no guarda el dispositivo de origen (`deviceId`) ni de qué fuente viene el tipo de evento. | `schema.prisma:558-606` | [Seguro] |
| C-10 | `DailyBranchCut` no tiene campo «requiere recálculo»; el recálculo existe con `forceRecalculate` y justificación auditada. | `schema.prisma:1278-1314`; `admin/cortes/actions.ts:45` | [Seguro] |
| C-11 | El cierre de nómina ya tiene el patrón «aviso + casilla + nota» (`acknowledgeAttendanceWarnings`, `warningsNote`) y bloqueo consultivo `payroll:{companyId}`. | `admin/nomina/actions.ts:953-1032` | [Seguro] |
| C-12 | El centro de notificaciones (`createNotification`, `kind` de catálogo, `dedupeKey`) se escribe en la misma transacción del evento. | `src/lib/notifications/service.ts:43-70` | [Seguro] |
| C-13 | Los trabajos programados se disparan por GitHub Actions cada hora con `x-cron-secret` y un presupuesto de 7 s por ejecución. | `.github/workflows/biometrics-jobs.yml:8`; `selfie-purge.ts:8-9`; `recheck.ts:12` | [Seguro] |
| C-14 | El consentimiento biométrico tiene versión (`BIOMETRIC_CONSENT_VERSION = "2026.1"`) y `hasCurrentBiometricConsent`. | `src/lib/domain/biometrics/consent.ts:2-6` | [Seguro] |
| C-15 | Las banderas de flag de funcionalidad se resuelven en servidor: apagadas en producción salvo `CHECKIN_FLAG_*=on`. | `src/lib/flags.ts` | [Seguro] |
| C-16 | La selfie del quiosco se captura a 640×480 en WebP 0,82 o, si el navegador no codifica WebP (Safari), en JPEG 0,85. | `src/app/kiosk/terminal-view.tsx:231, 273-274` | [Seguro] |
| C-17 | `/kiosk` se resuelve en el servidor con la cookie dentro de `<Suspense>` (cacheComponents). Una recarga sin red no puede reconstruirlo. | `src/app/kiosk/page.tsx:27-37`; guía local `node_modules/next/dist/docs/01-app/02-guides/offline-support.md` («A full page reload while offline still fails… would need a service worker») | [Seguro] |
| C-18 | `navigator.onLine` no detecta un Wi-Fi sin salida a internet. | Guía local de Next (`offline-support.md`, sección `useOffline`) | [Seguro] |

### 0.3 Hallazgos fuera del alcance (informados, no se corrigen aquí sin decisión)
- **F-1 [Seguro] `/marcar` guarda la selfie en claro en `localStorage`** cuando no hay red: `QueuedPunch.selfie` (`src/app/marcar/offline-queue.ts:7, 32-35`) se encola desde `live-punch-card.tsx:179-185` y `punch-pad.tsx:101-103`. Contradice el invariante del ADR 034 §6.1, que **sigue vigente para `/marcar`**. Ver D-7.
- **F-2 [Seguro] El service worker guarda en Cache Storage toda navegación del mismo origen con respuesta 200**, incluidas `/admin/*` y `/marcar` (`public/sw.js:66-72`). La matriz del ADR 034 §5.3 solo prevé `/kiosk` y `/pair`. Ver D-6.
- **F-3 [Seguro]** `Device.lastSeenAt` no se actualiza (C-7). Este ADR lo corrige porque lo necesita (HU-13, P-UX-10).

---

## 1. Contexto

Historias cubiertas (spec aprobada con todas las recomendaciones P-1..P-16): HU-1 a HU-12 (Must), HU-13 (Should), HU-14 y HU-15 (Could). Pantallas UX K0-K4, A1-A4, D1-D2, S1-S2, N1-N2 y P1 (P-UX-1..8 aprobadas por el dueño; P-UX-9..14 se resuelven en §11).

Restricciones de partida:
- **Alcance de la revocación (Decisión 2026-12-10):** solo quioscos vinculados de sucursales con modo offline activado por un ADMIN. `/marcar` y el resto de la PWA siguen bajo el ADR 034.
- **Privacidad (spec §4):** nada legible en el dispositivo; sin PIN recuperable ni nada que permita probar un PIN sin red; sin plantillas; borrado ≤ 60 s tras la confirmación; borrado total al revocar o desvincular.
- **No penalización (ADR 020, I-NP):** una marca dudosa nunca se reescribe sola; la decide una persona con nota.
- **Plataforma:** Next.js 16.4.5 (cacheComponents), React 19, Prisma 6.19, PostgreSQL (Supabase), Netlify (funciones con ~10 s y cuerpo limitado), PWA en iPadOS (Safari, app de pantalla de inicio) y Android (Chrome).

---

## 2. Decisión

### 2.1 Vista general

```mermaid
flowchart LR
  subgraph Tablet["Quiosco /kiosk (PWA)"]
    UI[KioskTerminalView<br/>K0-K4] --> CAP[Captura offline<br/>código + PIN + selfie]
    CAP --> FD[Detector de rostro local<br/>solo presencia]
    CAP --> SEAL[Sellado ECDH-ES P-256 + AES-256-GCM<br/>con clave pública del servidor]
    SEAL --> SIG[Firma ECDSA P-256<br/>clave del equipo no exportable]
    SIG --> IDB[(IndexedDB<br/>checkin-kiosk-offline)]
    CONN[Gestor de conectividad<br/>sonda estática + latido] --> SYNC[Motor de sincronización<br/>lotes ≤ 20, ack → borrado ≤ 60 s]
    IDB --> SYNC
    SW[Service worker<br/>shell /kiosk/sin-conexion] -.arranque sin red.-> UI
  end
  subgraph Server["Next.js (Netlify) + PostgreSQL"]
    CFG[GET config / roster<br/>POST device-key / heartbeat]
    RCV[POST /api/kiosk/offline/sync<br/>verifica firma, abre sobre,<br/>verifica PIN, sube selfie]
    INBOX[(KioskOfflineSubmission)]
    PROC[Procesador offline<br/>reloj, empleo en la fecha, tipo,<br/>duplicados, rostro ADR 038, banderas]
    PUNCH[(Punch)]
    NOTIF[Centro de notificaciones ADR 039]
    CUT[Corte diario / Nómina]
  end
  SYNC --> RCV --> INBOX --> PROC --> PUNCH
  PROC --> NOTIF
  PROC --> CUT
  CONN --> CFG
```

Decisiones estructurales:
1. **Bandeja de entrada duradera** `KioskOfflineSubmission`: toda marca recibida queda registrada (aceptada, sin identidad verificada o rechazada). Es la base de la métrica «0 pérdidas silenciosas» y de la idempotencia por dispositivo.
2. **Recepción y procesamiento separados**: el servidor confirma al quiosco cuando la marca está guardada (fila + selfie en Storage), no cuando terminó la evaluación. La evaluación (motor facial, reglas) corre en la misma petición si queda presupuesto y, si no, en el siguiente latido o en el trabajo horario. Así un motor facial lento no retiene datos en el dispositivo.
3. **El rótulo «Registrada sin conexión» es un dato, no una bandera**: `Punch.offlineSubmissionId` no nulo. Es permanente (no hay acción que lo borre) y no compite con las banderas de los ADR 041 y 042.

### 2.2 Almacenamiento en el dispositivo y riesgo de desalojo (spec §7)

**Hechos de plataforma** (fuentes al final):
- [Seguro] Chrome/Android: el almacenamiento es «best-effort» salvo que el origen obtenga persistencia (`navigator.storage.persist()`); Chrome la concede sin preguntar según heurísticas (app instalada o en marcadores, permiso de notificaciones, interacción). Lo persistente no se borra por falta de espacio; solo si el usuario borra los datos del sitio.
- [Seguro] Safari 17+ (iPadOS 17+): cuota por origen ≈ 60 % del disco y 80 % global; una app de pantalla de inicio usa las mismas cuotas que Safari; un origen en modo persistente está exento de desalojo; la concesión depende de heurísticas, entre ellas abrirse como app de pantalla de inicio. Las apps de pantalla de inicio están exentas del límite de 7 días de ITP.
- [Probable] Hay un error reportado en WebKit (bug 271401) en el que `persist()` devuelve `false` en Safari 17; no consta si está corregido. Se verifica en el spike S-1.
- [Seguro] Borrar la app de la pantalla de inicio, borrar los datos del sitio, restablecer el equipo, romperlo o perderlo elimina la cola. Ningún mecanismo web lo impide.
- [Seguro] Background Sync no existe en Safari; la sincronización la conduce la página, que en un quiosco siempre está abierta.

**Decisión:**
- Base de datos IndexedDB `checkin-kiosk-offline` (API nativa) con almacenes `meta`, `keys`, `queue`, `roster` y `receipts`. Cada marca se escribe en **una sola transacción** `readwrite` que añade el registro y actualiza los contadores; se pide `durability: "strict"` (Chrome lo respeta; en Safari se valida con la prueba de corte de energía S-3, [Especulando] hasta medirlo). La confirmación K2 se muestra **solo** después del evento `complete` de la transacción.
- **Elegibilidad del equipo** (la reporta el quiosco y se guarda en `Device`): `persist()` concedido **y** cuota disponible ≥ 150 MB. Si no se cumple, el modo offline queda «no disponible en este equipo» (D1 lo muestra) y el quiosco se comporta como hoy. Excepción a decidir para iPadOS si `persist()` sigue fallando (D-2).
- **Capacidad** (P-13): presupuesto de bytes = mín(25 % de la cuota disponible, 250 MB); capacidad en marcas = presupuesto ÷ tamaño medio observado, con piso exigido de 1.000. Con selfies de 640×480 (C-16) un sobre pesa [Probable] 60-110 KB (JPEG en Safari, WebP en Chrome): 1.000 marcas ≈ 60-110 MB. Aviso al 80 % de la capacidad (el menor de bytes o marcas).
- **Endurecimiento operativo obligatorio para activar el modo** (sin coste): iPad con Acceso Guiado, Android con fijación de pantalla, ambos como app de pantalla de inicio. Impide salir de la app o borrarla por accidente [Seguro] (función del sistema). Se documenta en `DESPLIEGUE` y en la ayuda de S1.
- **Detección de pérdidas (0 pérdidas silenciosas):** cada marca lleva `seq` monotónico por dispositivo y un hash encadenado (`prev`). En cada latido el quiosco reporta `lastSeq` y `chainHash`. El servidor compara con lo recibido: un `seq` reportado como enviado o ausente de la cola sin fila en la bandeja, o un reinicio de `seq` sin re-registro de clave, genera `kiosk.offline.gapDetected` en auditoría y la notificación `KIOSK_OFFLINE_GAP` al ADMIN con el número de marcas perdidas y el rango de horas posible.

**Conclusión sobre la métrica «0 marcas perdidas»:** [Seguro] no se puede garantizar en sentido absoluto con una PWA, porque el usuario o el sistema pueden borrar el almacenamiento del origen. Se garantiza: (a) 0 pérdidas por fallos de la sincronización (idempotencia y confirmación tras escritura duradera); (b) 0 pérdidas por desalojo en equipos elegibles (persistencia concedida); (c) 0 pérdidas sin detectar (huecos de `seq`). Alternativas para el riesgo residual en §8.2 y D-1.

### 2.3 Cifrado y firma de la cola (HU-4)

```mermaid
sequenceDiagram
  autonumber
  participant K as Quiosco
  participant I as IndexedDB
  participant S as Servidor
  Note over K,S: Al activar el modo (con red)
  K->>K: genera par ECDSA P-256 (no exportable)
  K->>S: POST device-key {publicKeyJwk, storage}
  S-->>K: {kid, eligible}
  K->>S: GET config {sealingKey (pública), ancla firmada}
  Note over K: Sin red: marca
  K->>K: payload = {código, PIN, comprobante, horas, ancla, rostro, selfie}
  K->>K: ECDH efímero + HKDF → clave AES-256-GCM (AAD = cabecera)
  K->>K: firma ECDSA(SHA-256(cabecera‖epk‖iv‖SHA-256(ct)‖prev))
  K->>I: put(sobre) + contadores (1 transacción)
  I-->>K: complete → K2
  Note over K,S: Vuelve la red
  K->>S: POST sync {≤ 20 sobres}
  S->>S: firma ok → abre sobre → verifica PIN → sube selfie → inserta fila
  S-->>K: {STORED | ALREADY_STORED | REJECTED_INTEGRITY | RETRY_LATER}
  K->>I: borra los confirmados (≤ 60 s)
```

- **Confidencialidad:** cada marca se sella con ECDH-ES (P-256, par efímero por marca) + HKDF-SHA-256 (`salt = clientId`, `info = "checkin-kiosk-offline-v1"`) + AES-256-GCM. La cabecera (`v, deviceId, kid, clientId, seq, prev`) es el AAD. **El quiosco no tiene la clave privada**: ni CheckIn en el equipo, ni quien examine el almacenamiento, ni quien robe la tablet puede leer código, PIN, hora ni selfie [Seguro] (propiedad del esquema). El borrado lógico de IndexedDB no garantiza el borrado físico [Seguro], pero los restos son texto cifrado sin clave en el equipo.
- **Integridad y origen:** firma ECDSA P-256/SHA-256 con la clave privada del equipo, generada con WebCrypto como **no exportable** y guardada como `CryptoKey` en IndexedDB. La clave pública se registra en `Device`. El servidor verifica la firma **antes** de abrir el sobre. Una marca alterada rompe la firma o la etiqueta GCM; una marca fabricada fuera de un quiosco vinculado no tiene clave registrada.
- **Límite honesto:** [Seguro] una clave no exportable impide copiarla, pero no impide que código que se ejecute en el origen (consola de desarrollo con el equipo en la mano) firme marcas falsas. Mitigación: Acceso Guiado / fijación (la consola exige un Mac con Web Inspector o depuración USB activada), selfie obligatoria comparada en el servidor, cadena de hashes y `seq`, y la regla de que nada con anomalías se aprueba solo. Fabricar una marca válida exige además el PIN correcto y un rostro que el motor acepte: el mismo riesgo que en línea.
- **Contenido en claro permitido en el equipo:** `clientId` (UUID aleatorio), `seq`, tamaño en bytes, estado de envío y, a nivel de cola (no por marca), el día de la marca más antigua sin enviar (para la regla de 7 días). Ningún nombre, código, PIN, hora por marca ni imagen.
- **Padrón mínimo (P-5):** se descarga por TLS y **se transforma antes de escribirlo**: clave de búsqueda `HMAC-SHA-256(código)` con una clave HMAC del equipo no exportable; primer nombre cifrado con una clave AES-GCM del equipo no exportable; consentimiento como booleano. El texto plano del padrón nunca toca el disco. [Probable] Esto protege frente a la inspección del almacenamiento, no frente a quien use el propio navegador para consultar códigos uno a uno; el riesgo se acota porque solo hay 3 campos (P-5) y ningún dato sensible.
- **Claves del servidor** (variables de entorno, nunca en el repositorio ni en notas):
  - `KIOSK_OFFLINE_SEALING_KEYS`: lista JSON `[{kid, pkcs8}]` de claves privadas P-256; la primera es la activa; las anteriores se conservan solo para abrir colas pendientes (rotación).
  - `KIOSK_TIME_ANCHOR_SECRET`: ≥ 32 bytes, HMAC de las anclas de hora.
  - `KIOSK_SERVER_SIGNING_KEY`: P-256 PKCS8 para firmar (ES256) las autorizaciones de borrado por QR (§2.10).
  - Ninguna cae en `SESSION_SECRET` ni en un valor por defecto (lección del ADR 038, crypto con clave fija).

### 2.4 Prueba del PIN sin permitir adivinarlo sin red (HU-1, HU-8, P-4)

- El PIN viaja **dentro del sobre sellado** (§2.3). Como el equipo no puede abrirlo, no existe ningún dato local contra el que probar un PIN: no hay oráculo sin red [Seguro].
- Se descarta guardar un hash del PIN en el equipo: con 4-6 dígitos, cualquier función calculable en el equipo se rompe por fuerza bruta en segundos [Seguro].
- Sin red el quiosco **nunca** dice si el PIN es correcto (UX §3.1). Un PIN erróneo se guarda igual.
- El servidor abre el sobre en memoria, verifica con `verifySecret` contra `Employee.pinHash`, guarda solo `pinVerified` y descarta el PIN. El PIN no se escribe en base de datos, auditoría ni registros (test de QA sobre los logs).
- Antiinundación local: un mismo código admite como máximo 5 marcas offline por hora en un quiosco; después el quiosco responde «Avise a su supervisor» durante 60 min (D-9). No revela nada sobre el PIN.
- Al sincronizar, ≥ 3 PIN que no corresponden al mismo código en la misma cola → notificación `KIOSK_OFFLINE_PIN_MISMATCH` al ADMIN (texto UX §5.5, sin la palabra «adivinar»).

### 2.5 Hora confiable y manipulación del reloj (HU-6, P-11)

Fuentes de tiempo:
- **Ancla firmada:** en cada contacto el servidor entrega `{serverMs, token = HMAC(KIOSK_TIME_ANCHOR_SECRET, deviceId‖serverMs‖nonce)}`. El quiosco no puede fabricar anclas. La última ancla es la «última hora confiable».
- **Reloj monotónico:** el quiosco guarda junto al ancla `performance.now()` y un `pageSessionId` aleatorio por carga de página. Mientras la página no se recargue, `horaEstimada = ancla.serverMs + (perf_captura − perf_ancla)`.
- **Muestreo del reloj** cada 30 s (`Date.now()` frente a `performance.now()` y visibilidad de la página): si el reloj de pared retrocede > 2 min respecto del monotónico, o avanza > 2 min con la página visible todo el intervalo, se registra un **salto de reloj**; si la página estuvo oculta o el equipo dormido, se registra una **pausa** (rompe la estimación, no es sospecha). El último instante de pared visto se guarda cada 5 min para detectar al arrancar un reloj que retrocedió.

Regla del servidor (función pura `evaluateOfflineClock`, tabla de casos en QA):

| Condición | Resultado |
|---|---|
| `horaQuiosco < ancla − 1 min` o `horaQuiosco > recepción + 5 min` | `OFFLINE_CLOCK_UNTRUSTED` |
| Salto de reloj detectado antes de la marca en la misma sesión sin ancla nueva | `OFFLINE_CLOCK_UNTRUSTED` para todas las marcas posteriores |
| `|horaQuiosco − horaEstimada| > 5 min` (hay estimación) | `OFFLINE_CLOCK_UNTRUSTED` |
| Desfase del reloj al reconectar > 5 min (latido) | `OFFLINE_CLOCK_UNTRUSTED` para todas las marcas desde la última ancla + aviso `KIOSK_CLOCK_SKEW` al ADMIN |
| Orden de `seq` distinto del orden de horas (tolerancia 60 s) | `OFFLINE_CLOCK_UNTRUSTED` en ambas |
| Reloj que retrocede al arrancar | `OFFLINE_CLOCK_UNTRUSTED` para lo posterior |
| Reinicio sin ancla nueva y nada de lo anterior | bandera **informativa** `OFFLINE_REBOOT_NO_ANCHOR` (D-5) |

- El intervalo posible siempre es `[última ancla, recepción]`; se guarda en la bandeja y lo muestra A2.
- **Nunca se corrige la hora sola:** `Punch.occurredAt` = hora declarada por el quiosco y `occurredAtSource = DEVICE_DECLARED`. Con «Hora no fiable» la marca queda pendiente; el supervisor elige declarada, estimada u otra con nota (A3). Se calcula y se señala la más favorable al colaborador (entrada: la más temprana; salida: la más tardía; inicio de descanso: la más tardía; fin de descanso: la más temprana).
- Límite [Probable]: tras un reinicio sin red, adelantar el reloj no se distingue del tiempo apagado. Lo acotan el intervalo posible, el orden respecto de las marcas de otras personas en el mismo quiosco y la revisión. Se acepta como riesgo residual (§8).
- La ventana V = 72 h se aplica en el quiosco desde la última ancla (deja de aceptar marcas) y en el servidor con `DEFERRED_TOO_OLD` (recepción − hora de la marca > 72 h), sin cambiar el umbral existente.

### 2.6 Idempotencia, orden y duplicados (HU-3, HU-9)

- `clientId` = UUID v4 generado al capturar. Restricciones únicas en la bandeja: `(deviceId, clientId)` y `(deviceId, seq)`.
- Reenvío del mismo sobre (mismo hash) → `ALREADY_STORED`, sin fila nueva. Mismo `(deviceId, seq)` con otro hash → `REJECTED_INTEGRITY` + auditoría «Marca offline alterada» + notificación `KIOSK_OFFLINE_TAMPER` (solo ADMIN).
- El `Punch` creado lleva `clientId` (mantiene también la unicidad existente por empleado).
- El quiosco envía por orden de `seq`, en lotes de ≤ 20 sobres y ≤ 4 MB; sigue aceptando marcas durante el envío (HU-3). Borra cada sobre confirmado en ≤ 60 s (en la práctica, en la misma transacción que procesa la respuesta).
- La jornada se ordena por `occurredAt`, nunca por recepción (los consumidores ya ordenan por `occurredAt`).
- **Duplicado (P-7):** mismo quiosco, mismo colaborador resuelto, |Δ| ≤ 120 s → la posterior se crea como `Punch` `REJECTED` con `duplicateOfId` y nota de sistema «Duplicada automática»; no cuenta para nada y la UI muestra «Duplicada · no cuenta» (no «Rechazado»). **Posible duplicado:** otra marca no rechazada del mismo colaborador en otro origen a ≤ 120 s → la posterior queda `PENDING` con `OFFLINE_POSSIBLE_DUPLICATE`; ninguna se descarta sola.

### 2.7 Asignación del tipo de evento al sincronizar (P-6)

Función pura `inferOfflinePunchType({ dayPunches, shift, at })` (en `src/lib/punch/offline/`):
1. Jornada de referencia: el `PublishedShift` cuyo intervalo `[startAt − 4 h, endAt + 4 h]` contiene `at` (cubre turnos nocturnos); si no hay, el día local de `at`.
2. Se toman las marcas no rechazadas del colaborador en esa jornada (todas las fuentes) y se inserta la candidata por `occurredAt`.
3. Secuencia válida: `CLOCK_IN (BREAK_START BREAK_END)* CLOCK_OUT`. Si la posición solo admite un tipo, se asigna (`typeSource = INFERRED`).
4. Si admite dos (tras una entrada o un fin de descanso: inicio de descanso o salida): con turno, `CLOCK_OUT` si `at ≥ endAt − 60 min`, `BREAK_START` si cae en el tercio central del turno y el turno tiene descanso; en cualquier otro caso es ambigua.
5. Ambigua, inconsistente con la marca siguiente, o con otra marca del día aún «Tipo por confirmar» → tipo provisional (el más probable) con `typeSource = PROVISIONAL` y bandera `OFFLINE_TYPE_UNKNOWN` (bloqueante).
6. Nunca cambia el tipo de marcas existentes. El supervisor fija el tipo en A3 (`typeSource = REVIEWER`).
- **Contrato para consumidores (ADR 041 y otros):** una marca con `typeSource = PROVISIONAL` no tiene tipo conocido; no debe usarse para presencia, alertas ni horas hasta su revisión. Ya no cuenta para nómina porque está `PENDING` [Seguro] (la nómina solo lee `APPROVED`, `admin/nomina/actions.ts:129-132`).
- En línea el quiosco sigue pidiendo el tipo (P-UX-1 aprobada).

### 2.8 Procesamiento en el servidor (evaluación con la fecha de la marca)

```mermaid
stateDiagram-v2
  [*] --> RECEIVED: sobre guardado (firma ok, PIN verificado, selfie subida)
  [*] --> REJECTED: firma o cifrado inválido (INTEGRITY_FAILED)
  RECEIVED --> ACCEPTED: colaborador resuelto → Punch creado
  RECEIVED --> UNVERIFIED: código inexistente o PIN que no corresponde
  RECEIVED --> REJECTED: sin relación laboral en la fecha / revocado antes de la marca
  UNVERIFIED --> ACCEPTED: supervisor asigna (A3b)
  UNVERIFIED --> DISCARDED: supervisor descarta
  ACCEPTED --> [*]
  REJECTED --> [*]
  DISCARDED --> [*]
```

Orden de evaluación de cada fila `RECEIVED` (por dispositivo y `seq`), en una transacción por fila con el bloqueo compartido de nómina (`assertPeriodOpen` lo reutiliza):
1. **Identidad:** `pinVerified = false` o código inexistente → `UNVERIFIED` (selfie conservada según `selfieRetentionDays`).
2. **Estado del quiosco:** revocado (`revokedAt`) o vinculación vencida (`sessionExpiresAt`) → si la hora es coherente y anterior al hecho: `Punch PENDING` + `OFFLINE_KIOSK_REVOKED`; si es posterior o con «Hora no fiable»: `REJECTED` (`KIOSK_REVOKED_AFTER`), selfie 30 días (P-8). Suspendido en la recepción → `OFFLINE_KIOSK_SUSPENDED`. Si el quiosco se volvió a vincular desde el mismo navegador (`Device.previousDeviceId`), la cola del equipo anterior se trata con normalidad.
3. **Relación laboral en la fecha de la marca:** `employedOn(db, companyId, employeeId, fechaLocal(horaQuiosco), active)` (sustituye el uso de `todayInSantoDomingo()` para estas marcas). Sin relación → `REJECTED` (`NO_EMPLOYMENT`), auditoría con `auditPunchRejection`, selfie borrada ≤ 24 h (P-12). Si la hora no es fiable se usa la fecha declarada y la aprobación vuelve a comprobar la fecha elegida (§5.4).
4. **Consentimiento:** sin consentimiento vigente → **no se procesa la selfie** (no se llama al motor), selfie borrada ≤ 24 h, `Punch PENDING` + `OFFLINE_NO_BIOMETRIC_CONSENT`.
5. **Rostro (ADR 038):** `checkFace` con `captureAttempt = MAX_CAPTURE_ATTEMPTS` (no se puede pedir reintento); su resultado da las banderas `FACE_*`/`LIVENESS_*` de siempre. Motor caído → `FACE_ENGINE_UNAVAILABLE` y `BiometricRecheck` como hoy.
6. **Reloj** (§2.5), **duplicados** (§2.6), **tipo** (§2.7).
7. **Periodo cerrado:** si la fecha cae en un periodo `CLOSED` → `OFFLINE_PERIOD_CLOSED` (bloqueante, provisional hasta la spec de nómina; §2.11).
8. `evaluatePunch` con `capture.mode = "KIOSK_OFFLINE"` combina todo. Sin banderas bloqueantes → `APPROVED` (P-7) con el rótulo; con alguna → `PENDING`.
9. Efectos en la misma transacción: `Punch` + vínculo en la bandeja, marca de corte «Requiere recálculo» (§2.11), notificaciones (§2.12).

Presupuesto: la recepción procesa en línea mientras quede tiempo (7 s por petición, patrón de C-13); lo pendiente se procesa en el siguiente `sync`/latido de cualquier quiosco de la empresa y en el trabajo horario. [Probable] Con el motor facial en ≤ 3 s por marca, un lote de 40 queda evaluado en pocos minutos tras la reconexión.

### 2.9 Arranque sin red tras un apagón (HU-10, P-UX-13)

- Nueva ruta **estática** `/kiosk/sin-conexion` (sin cookies ni datos de sesión; se prerenderiza en el build). Monta la misma estación en modo «arranque sin red», que lee de IndexedDB la configuración guardada (nombre de empresa y sucursal, política, ancla, vencimiento de la vinculación, `deviceId`).
- Service worker:
  - Caché separada `checkin-kiosk-offline-shell` con el HTML de `/kiosk/sin-conexion`, sus scripts y estilos, las fuentes y los archivos del detector de rostro. **Solo se llena** cuando la estación, en línea y con el modo activo y listo, se lo pide por `postMessage` (con la lista de recursos de `performance.getEntriesByType("resource")`). Se refresca cuando cambia el build; conserva como mucho 2 generaciones.
  - Navegación a `/kiosk` con fallo de red: si existe la caché del shell → sirve `/kiosk/sin-conexion`; si no → `offline-kiosk.html` (comportamiento actual).
  - `/connectivity.txt` (archivo estático) y `/api/*` nunca se interceptan.
- Al volver la red, la estación recarga `/kiosk` (la ruta dinámica vuelve a validar la cookie y el dispositivo en el servidor).
- La sesión no hace falta sin red: el origen de la marca lo prueba la firma del equipo. La vinculación vencida se aplica localmente con `sessionExpiresAt` guardado.
- Revocar, desvincular o desactivar el modo borra esta caché junto con IndexedDB.

### 2.10 Revocación, suspensión, desvinculación y borrado (HU-4, HU-7, §4.3 spec)

| Evento | Quiosco | Servidor |
|---|---|---|
| Revocado (panel) | Al reconectar recibe `state = REVOKED`: deja de aceptar marcas (≤ 60 s), entrega la cola (K3.5), envía `wipe-receipt` firmado y borra IndexedDB, claves y caché del shell; vuelve a la vinculación | Acepta sobres firmados con la clave del equipo revocado durante 30 días desde `revokedAt` (vaciado); después responde `KEY_RETIRED` |
| Suspendido / sucursal inactiva | Entrega la cola, muestra K3.4, no acepta marcas, conserva claves (es reversible) | Marcas con `OFFLINE_KIOSK_SUSPENDED` |
| Vinculación vencida (90 días) | Deja de aceptar al vencer `sessionExpiresAt` (K3.6); entrega con firma aunque la cookie haya caducado | Trato de revocación salvo re-vinculación desde el mismo navegador (`previousDeviceId`) |
| Desvincular desde el quiosco (clave de sucursal) | Bloqueado con cola > 0 (P-UX-6); con cola 0 borra todo | `POST /api/kiosk/deactivate` rechaza con `OFFLINE_QUEUE_NOT_EMPTY` si el último reporte tiene cola > 0, salvo autorización de borrado |
| Modo offline desactivado | No acepta marcas nuevas sin red; entrega lo guardado; con cola 0 borra padrón, claves y shell | Auditoría `kiosk.offline.disabled` |
| ≥ 7 días sin enviar | Línea «Marcas sin enviar: contacte al administrador» | Notificación `KIOSK_OFFLINE_STALE_7D` |

**Borrado forzado por el ADMIN (§4.3 spec, P-UX-6):** como el equipo puede no tener red, el ADMIN emite en D1 una **autorización de borrado** (JWS ES256 firmado con `KIOSK_SERVER_SIGNING_KEY`, 30 min de vigencia, ligado a `deviceId`) que se muestra como QR. El quiosco la escanea con su cámara en el modal K4, la verifica **sin red** con la clave pública de verificación que guardó en la configuración, borra la cola y guarda un **recibo de borrado firmado** (cantidad, rango de `seq`, `chainHash`, id de la autorización), que envía en el siguiente contacto (auditoría `kiosk.offline.adminWipe`). «Forzar la entrega» es conectar el equipo a cualquier red (por ejemplo, un hotspot): la cola está sellada para el servidor, así que cualquier red es segura.

**Retención en el servidor:** selfies de marcas aceptadas: `selfieRetentionDays` (sin cambios). Intentos rechazados por falta de relación laboral o de consentimiento: ≤ 24 h. Intentos de quiosco revocado: 30 días. Identidad no verificada: retención de la empresa hasta asignar o descartar; al descartar, ≤ 24 h. Rechazos por integridad: no se guarda selfie. Los metadatos de auditoría se conservan. El texto plano abierto del sobre no se persiste salvo los campos de la bandeja (§5.5).

### 2.11 Corte diario y nómina (HU-11)

- **Corte «Puede estar incompleto»:** al generar un corte, se listan los quioscos de la sucursal con modo offline activo y `lastSeenAt` anterior a la hora del corte menos 15 min, o con cola reportada > 0 de esa fecha o anterior. Se guarda en `DailyBranchCut.syncWarningsJson` y se muestra en tabla, detalle, PDF y correo (N1).
- **«Requiere recálculo»** (ADR 021, riesgo 2): al crear un `Punch` offline cuya fecha local tiene corte generado antes de la recepción, la misma transacción pone `requiresRecalcAt` y suma `lateOfflinePunches`; notificación `DAILY_CUT_RECALC_REQUIRED`. El recálculo usa la compuerta existente (`forceRecalculate` + justificación + `DAILY_CUT_RECALCULATED`) y limpia la marca.
- **Cierre de nómina con quioscos sin sincronizar (P-10):** `closePayrollPeriodAction` calcula los quioscos de la empresa con modo offline y `lastSeenAt` < fin del periodo (23:59:59 local) o con cola reportada que incluya días del periodo. Si hay alguno, exige `acknowledgeOfflineKiosks` + `offlineNote` (10-500) y audita `payroll.close.offline_ack`. **No bloquea.**
- **Lo que funciona sin la spec de nómina (pendiente de aprobación):**
  - Periodo **cerrado**: la marca offline se crea `PENDING` con `OFFLINE_PERIOD_CLOSED`; el periodo no cambia (0 diferencias); aprobarla exige reabrir (regla vigente, `assertPeriodOpen`).
  - Periodo **abierto ya calculado**: al aprobarse una marca offline de ese periodo se envía `KIOSK_OFFLINE_PERIOD_STALE` a HR («Llegaron marcas sin conexión del periodo X ya calculado; recalcule antes de cerrar»), con `dedupeKey` por periodo y día.
- **Lo que espera a la spec de nómina:** el motivo `MAR-APR` y el estado «desactualizado» del periodo; el rótulo y el flujo «Cambio posterior al cierre» (HU-6 de esa spec), que sustituirá a `OFFLINE_PERIOD_CLOSED` y a la notificación provisional. Cuando se apruebe, el ADR de nómina se engancha en el punto único `onOfflinePunchApproved` (§5.6).

### 2.12 Notificaciones (centro del ADR 039)

`kind` nuevos del catálogo cerrado (textos de la UX §5.5; nunca nombres de colaboradores salvo el código en el aviso de PIN para ADMIN):

| `kind` | Destinatarios | Prioridad | `dedupeKey` |
|---|---|---|---|
| `KIOSK_OFFLINE_LONG` (> umbral, P-14) | ADMIN + SUPERVISOR de la sucursal | HIGH | `kofl-long:{deviceId}:{desde}` |
| `KIOSK_CLOCK_SKEW` | ADMIN | NORMAL | `kofl-clock:{deviceId}:{día}` |
| `KIOSK_OFFLINE_TAMPER` | ADMIN | HIGH | `kofl-tamper:{deviceId}:{seq}` |
| `KIOSK_OFFLINE_PIN_MISMATCH` | ADMIN | NORMAL | `kofl-pin:{deviceId}:{código}:{día}` |
| `KIOSK_OFFLINE_BATCH` («Llegaron N…; M necesitan revisión») | SUPERVISOR de la sucursal; si no hay, HR y ADMIN | NORMAL | `kofl-batch:{deviceId}:{primer seq del vaciado}` |
| `KIOSK_OFFLINE_STALE_7D` | ADMIN | HIGH | `kofl-7d:{deviceId}:{día más antiguo}` |
| `KIOSK_OFFLINE_GAP` | ADMIN | HIGH | `kofl-gap:{deviceId}:{rango seq}` |
| `DAILY_CUT_RECALC_REQUIRED` | HR + ADMIN + SUPERVISOR de la sucursal | NORMAL | `cut-recalc:{cutId}` |
| `KIOSK_OFFLINE_PERIOD_STALE` (provisional) | HR | NORMAL | `kofl-period:{periodId}:{día}` |

La alerta de 4 h la evalúa el trabajo horario (C-13): llega entre las 4 y las 5 h [Seguro], más el retraso de GitHub Actions. «En horario de la sucursal» = existe al menos un `PublishedShift` de colaboradores de esa sucursal que se solapa con el periodo sin conexión.

### 2.13 Conectividad del quiosco (HU-2, HU-13, P-UX-10)

- **Sonda estática** `GET /connectivity.txt?t=<n>` (archivo público, `no-store`, servido por la CDN sin invocar funciones [Probable]): cada 30 s en línea y cada 10 s sin conexión. Determina el estado real (C-18) y el regreso de la red en ≤ 10 s.
- Eventos `online`/`offline` y fallos de cualquier `fetch` cambian el estado al instante; el indicador K0 se actualiza en ≤ 3 s desde la detección. [Seguro] Una caída solo del enlace externo (Wi-Fi activo sin internet) se detecta con la sonda (≤ 30 s) o con el primer intento de marcar; en un apagón el router se apaga, el Wi-Fi cae y el evento es inmediato [Probable].
- **Marcar con estado incierto:** si el estado es «en línea», se intenta la ruta en línea con tiempo límite de 6 s; ante error de red o tiempo agotado, y con el modo activo, se guarda offline sin volver a pedir datos (la selfie ya está capturada). Ese caso raro puede superar los 3,5 s; se documenta.
- **Latido** `POST /api/kiosk/heartbeat` cada 5 min en línea, al reconectar y tras cada lote: actualiza `Device.lastSeenAt` (escritura como mucho 1 vez por minuto), telemetría de la cola, elegibilidad y desfase de reloj; devuelve ancla, estado del dispositivo, versión de política y del padrón. «En línea» en el panel = `lastSeenAt ≥ ahora − 12 min`; si no, «Sin conexión desde…». El latido corre en **todos** los quioscos cuando el flag está encendido (lo aprovecha la #25 para «el quiosco está sin conexión desde HH:MM»).
- Coste: ver D-4.

### 2.14 Activación por sucursal y compuertas (HU-12, P-9, P-UX-5)

El modo offline de un quiosco está activo solo si se cumplen **todas**:
1. Flag de servidor `CHECKIN_FLAG_KIOSK_OFFLINE` encendido (apagado por defecto en producción, C-15; encenderlo es una compuerta de Nivel 3 del dueño).
2. `Branch.kioskOfflineEnabled = true`, que solo un ADMIN cambia (S1/S2), auditado con valor anterior y nuevo.
3. El texto de consentimiento vigente cubre el almacenamiento temporal en el quiosco: `BIOMETRIC_CONSENT_VERSION` pertenece a `CONSENT_VERSIONS_COVERING_KIOSK_OFFLINE` (lista vacía hasta que el abogado apruebe el texto nuevo, P-9). Mientras esté vacía, el interruptor S1 está deshabilitado con el motivo visible.
4. El equipo es elegible (§2.2) y tiene clave registrada.

Apagar el flag o el interruptor **no** apaga la entrega: `sync`, `heartbeat` y `wipe-receipt` siguen aceptando colas firmadas para que nada quede atrapado (modo vaciado).

---

## 3. Decisión de stack visual y UI

- **Librería de componentes:** la del proyecto (`src/components/ui/`, tokens de `MASTER.md`, Tailwind v4). No se incorpora FlyonUI, DaisyUI, Shadcn ni Mantine: la UX reutiliza `Badge`, `Alert`, `Button`, `Dialog`, `BentoCard`, `ReviewList`, `PunchDetailDialog`, `DeviceTable`, `ClosePeriodDialog`, `BranchForm` y `RecentPunchesAccordion`. Composiciones nuevas: `KioskConnectionStatus` (K0), `OfflineTimeBlock` (A2) y `KioskOfflineQueueHost` (sin interfaz: dueño del ciclo de vida de la cola).
- **Iconografía:** `lucide-react` (ya instalada); iconos de la UX §2.
- **Gráficos:** no aplican (decisión de la UX §2, ratificada: las decisiones son por marca y por quiosco). No se usa `recharts` aquí.
- **Layout shell:** sin cambios. Panel con sidebar fija, topbar con selector claro/oscuro y Bento Grid responsivo (ADR 016/019). Quiosco con su cabecera; el chip y la banda K0 van bajo ella.
- **Rendimiento y compatibilidad (Baseline):** IndexedDB, WebCrypto (ECDH, ECDSA, HKDF, AES-GCM en P-256), Storage API (`persist`, `estimate`), Screen Wake Lock (ya usado) y `<dialog>`: Baseline en Safari 17+ y Chrome. Presupuesto en una tablet de gama baja de referencia: sellado + firma + escritura ≤ 400 ms; detección de rostro ≤ 300 ms por intento; marca offline completa ≤ 3,5 s (spec §6).
- **Autorización explícita de dependencias para `frontend-dev`:**
  - `@mediapipe/tasks-vision` (Apache-2.0), **versión exacta fijada**, solo el `FaceDetector` (modelo BlazeFace de rango corto), con el `.wasm` y el modelo **servidos desde `public/`** (sin CDN, para que funcionen sin red y no salgan datos). Uso: contar rostros y su recuadro; prohibido extraer puntos faciales, vectores o guardar resultados fuera del sobre sellado. Sujeto al spike S-2 y a D-3. Se carga solo en quioscos con el modo activo.
  - `fake-indexeddb` como `devDependency` para las pruebas del almacén.
  - Ninguna otra. Prohibidos `idb`, `dexie`, `workbox`, `next-pwa` y librerías de criptografía en el cliente (WebCrypto nativo). En el servidor, `node:crypto` (Node 22) sin dependencias nuevas.

---

## 4. Alternativas descartadas

1. **Mantener el ADR 034 §4.3 (sin cola offline).** Descartada por decisión del dueño (2026-12-10): no resuelve la objeción comercial principal ni la pérdida de marcas en apagones.
2. **Cifrar la cola con una clave simétrica guardada en el equipo (AES no exportable).** Descartada: protege frente a la inspección casual, pero el equipo puede descifrar, de modo que quien controle el navegador lee las selfies y los PIN. El sellado a la clave pública del servidor elimina esa capacidad [Seguro].
3. **Guardar un hash del PIN (o del PIN con sal) para validarlo sin red.** Descartada: un espacio de 10⁴-10⁶ se rompe por fuerza bruta en el equipo [Seguro]; incumple spec §4.2.
4. **Verificación facial 1:1 en el dispositivo.** Descartada (ADR 011, spec P-2): exige llevar plantillas al equipo.
5. **Background Sync / Periodic Background Sync en el service worker.** Descartada: no existe en Safari [Seguro]; la página del quiosco está siempre abierta y conduce la sincronización.
6. **Cachear el HTML dinámico de `/kiosk` para arrancar sin red.** Descartada: incrusta datos de sesión y depende de la versión del servidor; una ruta estática dedicada es determinista (§2.9).
7. **Procesar cada marca completa (motor facial incluido) antes de confirmar al quiosco.** Descartada: con el motor en ≤ 3 s por marca y funciones de ~10 s, retendría datos en el equipo y alargaría el vaciado; se confirma tras guardar y se evalúa después.
8. **Envoltorio nativo (Capacitor) o navegador de quiosco gestionado** para garantizar el almacenamiento. Descartadas **como solución base** (ADR 034 §4.2: coste de tiendas, firmas y mantenimiento); quedan como escalado si el piloto muestra pérdidas (D-1, §8.2).
9. **Hacer `Punch.type` y `Punch.employeeId` opcionales** para marcas sin tipo o sin identidad. Descartada: rompe decenas de consumidores tipados; se usan la bandeja (`UNVERIFIED`) y `typeSource = PROVISIONAL`.
10. **`PunchStatus.DUPLICATE` nuevo.** Descartada: ampliar el enum obliga a revisar todos los `switch` de estado y choca con los ADR 041/042 en paralelo; basta `REJECTED` + `duplicateOfId`.

---

## 5. Contratos

Convenciones: JSON en UTF-8; instantes en ISO 8601 UTC; fechas locales `YYYY-MM-DD` (America/Santo_Domingo); binarios en base64url sin relleno. Todas las rutas del quiosco responden `Cache-Control: no-store`. Validación con zod 4 en el servidor (rechazo de campos desconocidos con `.strict()`).

### 5.1 Autenticación de las rutas del quiosco

| Ruta | Cookie `checkin_kiosk_session` | Firma del equipo |
|---|---|---|
| `GET /api/kiosk/offline/config`, `GET /api/kiosk/offline/roster`, `POST /api/kiosk/offline/device-key` | Obligatoria | — |
| `POST /api/kiosk/heartbeat`, `POST /api/kiosk/offline/sync`, `POST /api/kiosk/offline/wipe-receipt` | Opcional (si viene, debe coincidir con `deviceId`) | Obligatoria |

Cabeceras de firma de petición: `X-Kiosk-Device` (cuid), `X-Kiosk-Key-Id` (`kid`), `X-Kiosk-Request-Seq` (entero monotónico por equipo), `X-Kiosk-Signature` = base64url(ECDSA P-256 SHA-256, formato IEEE P1363 de 64 bytes) sobre `SHA-256("POST\n" + ruta + "\n" + requestSeq + "\n" + hex(SHA-256(cuerpo)))`. Un `requestSeq` menor o igual que el último aceptado se procesa (los sobres son idempotentes) pero su telemetría se ignora.

### 5.2 `GET /api/kiosk/offline/config`

Respuesta 200:
```json
{
  "type": "object", "additionalProperties": false,
  "required": ["enabled", "policy", "anchor", "session", "deviceKey"],
  "properties": {
    "enabled": { "type": "boolean" },
    "reason": { "enum": ["FLAG_OFF", "BRANCH_DISABLED", "CONSENT_NOT_READY", "DEVICE_NOT_ELIGIBLE", "KEY_NOT_REGISTERED"] },
    "policy": {
      "type": "object", "additionalProperties": false,
      "required": ["version", "maxOfflineHours", "staleDays", "warnPct", "minItems", "perCodeHourlyCap", "duplicateWindowSec", "selfie"],
      "properties": {
        "version": { "type": "string" },
        "maxOfflineHours": { "const": 72 },
        "staleDays": { "const": 7 },
        "warnPct": { "const": 80 },
        "minItems": { "const": 1000 },
        "perCodeHourlyCap": { "type": "integer", "minimum": 1, "maximum": 20 },
        "duplicateWindowSec": { "const": 120 },
        "selfie": { "type": "object", "required": ["maxWidth", "maxHeight", "maxBytes"], "properties": { "maxWidth": { "const": 640 }, "maxHeight": { "const": 480 }, "maxBytes": { "const": 250000 } } }
      }
    },
    "sealingKey": { "$ref": "#/$defs/serverKey" },
    "verifyKey": { "$ref": "#/$defs/serverKey" },
    "anchor": { "$ref": "#/$defs/anchor" },
    "session": {
      "type": "object", "required": ["deviceId", "companyName", "branchName", "expiresAt", "requireSelfie"],
      "properties": { "deviceId": { "type": "string" }, "companyName": { "type": "string" }, "branchName": { "type": "string" }, "expiresAt": { "type": "string", "format": "date-time" }, "requireSelfie": { "type": "boolean" } }
    },
    "rosterVersion": { "type": ["string", "null"] },
    "deviceKey": { "type": "object", "required": ["registered"], "properties": { "registered": { "type": "boolean" }, "kid": { "type": "string" } } }
  },
  "$defs": {
    "serverKey": { "type": "object", "required": ["kid", "jwk"], "properties": { "kid": { "type": "string" }, "jwk": { "type": "object", "required": ["kty", "crv", "x", "y"], "properties": { "kty": { "const": "EC" }, "crv": { "const": "P-256" }, "x": { "type": "string" }, "y": { "type": "string" } } } } },
    "anchor": { "type": "object", "required": ["serverMs", "nonce", "token"], "properties": { "serverMs": { "type": "integer" }, "nonce": { "type": "string" }, "token": { "type": "string" } } }
  }
}
```
Errores: 401 `KIOSK_UNAUTHORIZED` / `KIOSK_DEVICE_REVOKED` / `KIOSK_DEVICE_INVALID`; 403 `BRANCH_INACTIVE` / `DEVICE_SUSPENDED` (reversibles, patrón actual).

### 5.3 `POST /api/kiosk/offline/device-key`

Petición:
```json
{
  "type": "object", "additionalProperties": false,
  "required": ["publicKeyJwk", "storage", "platform"],
  "properties": {
    "publicKeyJwk": { "type": "object", "required": ["kty", "crv", "x", "y"], "properties": { "kty": { "const": "EC" }, "crv": { "const": "P-256" }, "x": { "type": "string", "maxLength": 64 }, "y": { "type": "string", "maxLength": 64 } } },
    "previousDeviceId": { "type": "string", "maxLength": 40 },
    "storage": { "type": "object", "required": ["persisted", "quotaBytes", "usageBytes"], "properties": { "persisted": { "type": "boolean" }, "quotaBytes": { "type": "integer", "minimum": 0 }, "usageBytes": { "type": "integer", "minimum": 0 } } },
    "platform": { "enum": ["IPADOS", "ANDROID", "OTHER"] }
  }
}
```
Respuesta 201: `{ "kid": "string", "eligible": true }` o `{ "kid": "string", "eligible": false, "ineligibleReason": "NOT_PERSISTED" | "LOW_QUOTA" }`.
Errores: 400 `INVALID_INPUT` / `INVALID_KEY` (punto fuera de la curva); 401 como §5.2; 409 `PREVIOUS_DEVICE_MISMATCH` (`previousDeviceId` de otra empresa o sucursal). Registrar una clave nueva retira la anterior (`offlineRetiredKeys`, válida 30 días para vaciar). Auditoría `kiosk.offline.keyRegistered`.

### 5.4 `GET /api/kiosk/offline/roster`

Respuesta 200 (`no-store`; 409 `OFFLINE_DISABLED` si el modo no está activo):
```json
{
  "type": "object", "required": ["version", "entries"],
  "properties": {
    "version": { "type": "string" },
    "entries": { "type": "array", "maxItems": 2000, "items": { "type": "object", "additionalProperties": false, "required": ["code", "firstName", "consent"], "properties": { "code": { "type": "string", "maxLength": 32 }, "firstName": { "type": "string", "maxLength": 60 }, "consent": { "type": "boolean" } } } }
  }
}
```
Alcance: `Employee.branchId` = sucursal del quiosco y relación laboral vigente hoy o con inicio en los próximos 7 días; `firstName` = primera palabra; `consent` = consentimiento vigente con versión de `CONSENT_VERSIONS_COVERING_KIOSK_OFFLINE` y sin revocar. `version` = hash del contenido.

### 5.5 Sobre sellado (formato en la cola y en `sync`)

```json
{
  "type": "object", "additionalProperties": false,
  "required": ["h", "epk", "iv", "ct", "sig"],
  "properties": {
    "h": {
      "type": "object", "additionalProperties": false,
      "required": ["v", "deviceId", "kid", "sealKid", "clientId", "seq", "prev"],
      "properties": {
        "v": { "const": 1 },
        "deviceId": { "type": "string", "maxLength": 40 },
        "kid": { "type": "string", "maxLength": 64, "description": "clave de firma del equipo" },
        "sealKid": { "type": "string", "maxLength": 64, "description": "clave de sellado del servidor" },
        "clientId": { "type": "string", "format": "uuid" },
        "seq": { "type": "integer", "minimum": 1 },
        "prev": { "type": "string", "description": "base64url(SHA-256 de la entrada firmada anterior); 43 caracteres" }
      }
    },
    "epk": { "type": "object", "required": ["kty", "crv", "x", "y"] },
    "iv": { "type": "string", "description": "base64url, 12 bytes" },
    "ct": { "type": "string", "maxLength": 540000, "description": "base64url de AES-256-GCM (incluye etiqueta)" },
    "sig": { "type": "string", "description": "base64url, 64 bytes" }
  }
}
```

Contenido abierto (solo existe en memoria del servidor):
```json
{
  "type": "object", "additionalProperties": false,
  "required": ["code", "pin", "receipt", "capture", "clock", "face", "selfie"],
  "properties": {
    "code": { "type": "string", "minLength": 1, "maxLength": 32 },
    "pin": { "type": "string", "minLength": 4, "maxLength": 32 },
    "receipt": { "type": "string", "pattern": "^[23456789ABCDEFGHJKMNPQRSTUVWXYZ]{6}$" },
    "capture": { "type": "object", "required": ["wallMs", "perfMs", "pageSessionId"], "properties": { "wallMs": { "type": "integer" }, "perfMs": { "type": "number" }, "pageSessionId": { "type": "string" } } },
    "anchor": { "type": ["object", "null"], "required": ["serverMs", "nonce", "token", "perfMs", "pageSessionId"] },
    "clock": { "type": "object", "required": ["jumpDetected", "bootBackwards", "rebootSinceAnchor"], "properties": { "jumpDetected": { "type": "boolean" }, "jumpDeltaMs": { "type": "integer" }, "bootBackwards": { "type": "boolean" }, "rebootSinceAnchor": { "type": "boolean" } } },
    "face": { "type": "object", "required": ["faces"], "properties": { "faces": { "type": "integer", "minimum": 0, "maximum": 5 }, "score": { "type": "number" } } },
    "selfie": { "type": "object", "required": ["mime", "data"], "properties": { "mime": { "enum": ["image/jpeg", "image/webp"] }, "data": { "type": "string", "description": "base64url, ≤ 250000 bytes decodificados" } } }
  }
}
```
Comprobante (HU-14): 6 símbolos al azar (`crypto.getRandomValues`) del alfabeto `23456789ABCDEFGHJKMNPQRSTUVWXYZ` (31 símbolos, sin 0/O/1/I/L), ≈ 8,9 × 10⁸ combinaciones; no codifica identidad ni hora. Se busca sin distinguir mayúsculas y sin espacios.

### 5.6 `POST /api/kiosk/offline/sync`

Petición (≤ 4 MB):
```json
{
  "type": "object", "additionalProperties": false,
  "required": ["items", "queue"],
  "properties": {
    "items": { "type": "array", "minItems": 1, "maxItems": 20, "items": { "$ref": "#sobre-5.5" } },
    "queue": { "$ref": "#queueReport" }
  }
}
```
`queueReport`: `{ count: int ≥ 0, bytes: int ≥ 0, capacityItems: int ≥ 0, oldestPendingDay: "YYYY-MM-DD" | null, lastSeq: int ≥ 0, chainHash: string, storage: { persisted: bool, quotaBytes: int, usageBytes: int } }`.

Respuesta 200:
```json
{
  "type": "object", "required": ["serverMs", "anchor", "device", "results"],
  "properties": {
    "serverMs": { "type": "integer" },
    "anchor": { "$ref": "#/$defs/anchor" },
    "device": { "type": "object", "required": ["state", "offlineEnabled"], "properties": { "state": { "enum": ["ACTIVE", "SUSPENDED", "BRANCH_INACTIVE", "REVOKED", "SESSION_EXPIRED"] }, "offlineEnabled": { "type": "boolean" }, "wipe": { "type": "boolean" } } },
    "results": { "type": "array", "items": { "type": "object", "required": ["clientId", "seq", "outcome", "deleteLocal"], "properties": {
      "clientId": { "type": "string" }, "seq": { "type": "integer" },
      "outcome": { "enum": ["STORED", "ALREADY_STORED", "REJECTED_INTEGRITY", "RETRY_LATER"] },
      "deleteLocal": { "type": "boolean" }
    } } }
  }
}
```
Reglas: `deleteLocal = true` para `STORED`, `ALREADY_STORED` y `REJECTED_INTEGRITY` (en los tres casos existe una fila en la bandeja). `RETRY_LATER` (Storage caído, presupuesto agotado) conserva el sobre; el quiosco reintenta con retroceso exponencial (5 s, 15 s, 60 s, 5 min, tope 5 min).
Errores (ningún sobre se guarda): 400 `INVALID_BATCH`; 401 `UNKNOWN_DEVICE_KEY` / `BAD_REQUEST_SIGNATURE`; 403 `KEY_RETIRED` (equipo revocado hace > 30 días: K3.5 con «No se pudieron enviar N marcas; avise al administrador»); 413 `PAYLOAD_TOO_LARGE`; 429 `RATE_LIMITED` (> 30 peticiones por minuto y equipo); 503 `STORAGE_UNAVAILABLE`.
Punto único de extensión del lado servidor: `onOfflinePunchApproved(tx, punch)` (corte, nómina provisional y, en el futuro, `MAR-APR`).

### 5.7 `POST /api/kiosk/heartbeat`

Petición: `{ queue: queueReport | null, clock: { deviceWallMs: int }, ready: { offline: bool, shellBuild: string | null } }`. Respuesta 200: `{ serverMs, anchor, device: { state, offlineEnabled, rosterVersion, policyVersion, sessionExpiresAt }, clockSkewMs: int }`. Errores como `sync` (sin 413). Efectos: `lastSeenAt` (≤ 1 escritura por minuto), telemetría, `clockSkewMs` y aviso si |desfase| > 5 min, detección de huecos de `seq`.

### 5.8 `POST /api/kiosk/offline/wipe-receipt`

Petición: `{ reason: "REVOKED" | "UNLINKED" | "OFFLINE_DISABLED" | "ADMIN_QR", deletedItems: int ≥ 0, seqFrom: int | null, seqTo: int | null, chainHash: string, authorizationId?: string }`. Respuesta 204. Errores 401 como `sync`; 409 `AUTHORIZATION_UNKNOWN`. Auditoría `kiosk.offline.wipe`; si `deletedItems > 0` y la razón no es `ADMIN_QR`, además `KIOSK_OFFLINE_GAP`.

### 5.9 Cambio en `POST /api/kiosk/deactivate`

Nuevo error 409 `OFFLINE_QUEUE_NOT_EMPTY` si el último reporte del equipo tiene `count > 0` (`Device.offlineQueueCount`). El quiosco ya lo bloquea en la interfaz (K4); el servidor lo garantiza.

### 5.10 Acciones del panel (Server Actions, patrón de `asistencia/actions.ts`: alcance desde la base, zod, transacción, auditoría, `refresh()`)

| Acción | Entrada | Salida / errores | Rol |
|---|---|---|---|
| `setBranchKioskOffline` | `{ branchId, enabled, expectedChangedAt? }` | `{ ok }` · `FORBIDDEN`, `NOT_FOUND`, `FEATURE_DISABLED`, `CONSENT_NOT_READY`, `STALE` | ADMIN, SUPER_ADMIN |
| `updateKioskOfflineAlertHours` | `{ hours: 1..48 }` | `{ ok }` · `FORBIDDEN` | ADMIN, SUPER_ADMIN |
| `approvePunch` (extendida) | `{ punchId, note (5-500), expectedReviewedAt?, chosenTime?: { source: "DEVICE_DECLARED" \| "ESTIMATED" \| "OTHER", at }, chosenType?: PunchType }` | `{ ok }` · existentes + `TIME_CHOICE_REQUIRED`, `TYPE_CHOICE_REQUIRED`, `NO_EMPLOYMENT_AT_CHOSEN_TIME`, `PERIOD_CLOSED` (con fecha original o elegida) | Revisores actuales |
| `assignOfflineSubmission` | `{ submissionId, employeeId, then: "APPROVE" \| "PENDING", note (5-500) }` | `{ ok, punchId }` · `NOT_FOUND`, `FORBIDDEN`, `ALREADY_RESOLVED`, `EMPLOYEE_OUT_OF_SCOPE`, `NO_EMPLOYMENT`, `PERIOD_CLOSED` | Revisores (supervisor solo su sucursal) |
| `discardOfflineSubmission` | `{ submissionId, note (5-500) }` | `{ ok }` · `NOT_FOUND`, `FORBIDDEN`, `ALREADY_RESOLVED` | Revisores |
| `discardRevokedKioskBatch` (D2) | `{ deviceId, reason: "STOLEN" \| "DECOMMISSIONED" \| "OTHER", note (10-500) }` | `{ ok, discarded }` · `FORBIDDEN`, `DEVICE_NOT_REVOKED`, `NOTHING_TO_DISCARD` | ADMIN, SUPER_ADMIN |
| `issueKioskWipeAuthorization` | `{ deviceId, note (10-500) }` | `{ qr: string (JWS compacto), expiresAt }` · `FORBIDDEN`, `NOT_STALE_7D` | ADMIN, SUPER_ADMIN |
| `closePayrollPeriodAction` (extendida) | FormData + `acknowledgeOfflineKiosks`, `offlineNote` (10-500) | Error «Confirma el aviso de quioscos sin sincronizar» | Actual (`requireManager`) |

Lecturas (en `review-queries.ts` y nuevas consultas acotadas por `scopeWhere`): `listPending/listReviewed` con filtros `{ origen?: "sin-conexion", quiosco?, sucursal?, desde?, hasta? }`; `listUnverifiedSubmissions`; `listRejectedAttempts` (30 días); `findByReceipt(code)` sobre marcas y bandeja; `kioskConnectivity(devices, now)`. Selfie de intentos: `GET /api/admin/kiosk-offline/submissions/{id}/selfie` (alcance + auditoría `biometrics.selfieView`; 404 si fuera de alcance o borrada).

### 5.11 Esquema de datos (Prisma) y migración

Migración única aditiva `YYYYMMDDHHMMSS_kiosk_offline_queue` (sin `DROP` ni reescritura de datos; la aplica el dueño).

```prisma
enum OfflineSubmissionStatus { RECEIVED ACCEPTED UNVERIFIED REJECTED DISCARDED }
enum OfflineOutcomeReason { INTEGRITY_FAILED UNKNOWN_CODE PIN_MISMATCH NO_EMPLOYMENT NO_BIOMETRIC_CONSENT KIOSK_REVOKED_AFTER }
enum PunchTypeSource { DECLARED INFERRED PROVISIONAL REVIEWER }
enum OccurredAtSource { SERVER DEVICE_DECLARED ESTIMATED REVIEWER }

model KioskOfflineSubmission {
  id                   String   @id @default(cuid())
  companyId            String
  branchId             String
  deviceId             String
  keyId                String
  clientId             String
  seq                  Int
  envelopeHash         String   // SHA-256 hex del sobre recibido
  chainHash            String
  receiptCode          String?  // null si INTEGRITY_FAILED
  status               OfflineSubmissionStatus
  outcomeReason        OfflineOutcomeReason?
  claimedCode          String?
  resolvedEmployeeId   String?
  pinVerified          Boolean?
  deviceCapturedAt     DateTime?
  anchorAt             DateTime?
  estimatedAt          DateTime?
  intervalFrom         DateTime?
  intervalTo           DateTime?
  clockTrusted         Boolean?
  clockEvidence        Json?    // salto, reinicio, desfase, orden
  onDeviceFaces        Int?
  selfieKey            String?
  selfieDeleteAfter    DateTime?
  selfiePurgedAt       DateTime?
  flags                String[]
  punchId              String?  @unique
  receivedAt           DateTime @default(now())
  processedAt          DateTime?
  attempts             Int      @default(0)
  nextAttemptAt        DateTime?
  lastError            String?
  reviewedById         String?
  reviewedAt           DateTime?
  reviewNote           String?
  // relaciones: Company (Cascade), Branch, Device, Employee? (SetNull), Punch? (SetNull), User? (SetNull)
  @@unique([deviceId, clientId])
  @@unique([deviceId, seq])
  @@index([companyId, status, receivedAt])
  @@index([companyId, receiptCode])
  @@index([companyId, branchId, deviceCapturedAt])
  @@index([nextAttemptAt])
  @@index([selfieDeleteAfter])
}
```

Columnas nuevas (todas opcionales o con valor por defecto):
- `Punch`: `offlineSubmissionId String? @unique` (rótulo), `deviceId String?` (FK `Device`, `SetNull`), `typeSource PunchTypeSource @default(DECLARED)`, `occurredAtSource OccurredAtSource @default(SERVER)`, `duplicateOfId String?` (autorrelación, `SetNull`). Índice `@@index([companyId, deviceId, occurredAt])`.
- `Device`: `sessionExpiresAt DateTime?`, `previousDeviceId String?`, `offlineKeyId String? @unique`, `offlinePublicKeyJwk Json?`, `offlineKeyRegisteredAt DateTime?`, `offlineRetiredKeys Json?`, `offlineEligible Boolean @default(false)`, `offlineIneligibleReason String?`, `offlinePlatform String?`, `offlineQueueCount Int?`, `offlineQueueBytes Int?`, `offlineCapacityItems Int?`, `offlineOldestPendingDay DateTime? @db.Date`, `offlineLastSeq Int @default(0)`, `offlineChainHash String?`, `offlineReportedAt DateTime?`, `offlineRequestSeq Int @default(0)`, `clockSkewMs Int?`, `clockSkewAt DateTime?`. `lastSeenAt` pasa a significar «último contacto».
- `Branch`: `kioskOfflineEnabled Boolean @default(false)`, `kioskOfflineChangedAt DateTime?`, `kioskOfflineChangedById String?`.
- `Company`: `kioskOfflineAlertHours Int @default(4)` (CHECK 1-48 en SQL).
- `DailyBranchCut`: `syncWarningsJson Json?`, `requiresRecalcAt DateTime?`, `lateOfflinePunches Int @default(0)`.

SQL adicional en la misma migración:
- `ALTER TABLE "KioskOfflineSubmission" ENABLE ROW LEVEL SECURITY;` — **sin** `FORCE` y **sin** políticas (patrón del proyecto; lo verifica `tests/rls-guard.test.ts`, que fallará si falta).
- `CHECK ("kioskOfflineAlertHours" BETWEEN 1 AND 48)` en `Company`; `CHECK (seq >= 1)` en la bandeja.
- Las columnas añadidas a tablas existentes no requieren RLS nuevo (las tablas ya lo tienen).
- Backfill: `Device.sessionExpiresAt = createdAt + 90 días` para quioscos `ACTIVE` (dato aproximado: el JWT real puede haberse emitido después; [Probable] suficiente porque solo se usa para el modo offline, que arranca apagado).
- Ensayo en `checkin_staging` con `DATABASE_URL` y `DIRECT_URL` fijados (memoria del proyecto) y diff vacío tras `migrate deploy`.

### 5.12 Catálogo de banderas y rótulo (coordinación con ADR 041 y 042)

Se crea (o amplía, si el ADR 042 llega antes) `src/lib/punch/flag-catalog.ts`: registro `{ code, ownerAdr, blocking, label, icon, reviewerOnly }`. `INFORMATIONAL_FLAGS` y `publicFlags` se derivan de él. **Este ADR posee el prefijo `OFFLINE_`**; el ADR 042 usa otro prefijo; ninguno reutiliza códigos ajenos.

| Código | Etiqueta (UX) | Bloquea | Solo revisor |
|---|---|---|---|
| `OFFLINE_CLOCK_UNTRUSTED` | Hora no fiable | Sí (exige elegir hora) | Sí |
| `OFFLINE_TYPE_UNKNOWN` | Tipo por confirmar | Sí (exige elegir tipo) | Sí |
| `OFFLINE_POSSIBLE_DUPLICATE` | Posible duplicado | Sí | Sí |
| `OFFLINE_KIOSK_REVOKED` | Quiosco revocado (evidencia: revocado o vinculación vencida) | Sí, nunca aprobación automática | Sí |
| `OFFLINE_KIOSK_SUSPENDED` | Quiosco suspendido | Sí | Sí |
| `OFFLINE_NO_BIOMETRIC_CONSENT` | Sin consentimiento biométrico | Sí | Sí |
| `OFFLINE_PERIOD_CLOSED` | Periodo cerrado (provisional hasta la spec de nómina) | Sí | Sí |
| `OFFLINE_REBOOT_NO_ANCHOR` | Reinicio sin hora confiable | No (informativa; D-5) | Sí |
| `DEFERRED_TOO_OLD` (existe) | «Llegó después de 72 horas» (P-UX-8) | Sí (sin cambios) | No |

- La identidad no verificada (`OFFLINE_IDENTITY_UNVERIFIED` en la UX) es el estado `UNVERIFIED` de la bandeja, no una bandera de `Punch`.
- `evaluatePunch` recibe `capture: { mode: "ONLINE" | "MOBILE_DEFERRED" | "KIOSK_OFFLINE" }`. Con `KIOSK_OFFLINE`: no añade `CLOCK_SKEW` ni `FUTURE_TIMESTAMP` (los sustituye `OFFLINE_CLOCK_UNTRUSTED`), conserva `DEFERRED_TOO_OLD` y acepta `offlineFlags` del procesador. **Para el ADR 042:** las señales que dependen del momento de la marca (Wi-Fi, GPS, huella del dispositivo en ese instante) devuelven «no disponible» cuando `mode ≠ "ONLINE"` y no producen bandera (spec #25b P-11, PR-4). La prueba de vida pasiva sobre la selfie sí se evalúa al sincronizar (§2.8 paso 5).
- **Rótulo:** `isOfflineCaptured(punch) = punch.offlineSubmissionId != null`. La UI muestra «Registrada sin conexión» en lugar de «Diferido» (P-UX-7); «Diferido» queda para `/marcar`. Se puede mostrar a la vez que cualquier bandera del 041/042.
- **Para el ADR 041:** presencia y alertas ignoran `typeSource = PROVISIONAL` y `duplicateOfId != null`; «quiosco sin conexión desde HH:MM» = `kioskConnectivity(device)` sobre `lastSeenAt` (§2.13); las marcas offline llegan con su `occurredAt` y retiran alertas al sincronizarse.
- Si el ADR 042 también necesita `Punch.deviceId`, se usa **una sola** columna: la migración que llegue primero la crea y la otra la reutiliza.

---

## 6. Seguridad

- **Autenticación:** rutas del quiosco con cookie existente y/o firma ECDSA del equipo (§5.1). El panel usa la sesión actual y `reviewScope()` desde la base. El cron usa `cronAuthorized` (`x-cron-secret`).
- **Autorización:** activar el modo, cambiar el umbral, descartar lotes y emitir autorizaciones de borrado: ADMIN/SUPER_ADMIN. Revisar, asignar y descartar marcas: revisores actuales con su alcance (supervisor solo su sucursal; un comprobante de otra sucursal responde igual que uno inexistente). Nadie revisa su propia marca (regla existente).
- **Validación de entradas:** zod estricto en todos los cuerpos; tamaños máximos (lote 20, 4 MB, `ct` ≤ 540.000 caracteres, selfie ≤ 250 KB tras decodificar, verificación de cabecera mágica JPEG/WebP); claves JWK validadas como punto de P-256; `seq` y `clientId` con formato; fechas dentro de ±400 días.
- **Secretos:** `KIOSK_OFFLINE_SEALING_KEYS`, `KIOSK_TIME_ANCHOR_SECRET`, `KIOSK_SERVER_SIGNING_KEY` solo en variables de entorno; nombres (sin valores) en `.env.example` y en `DESPLIEGUE`; arranque con error claro si faltan y el flag está encendido. Procedimiento de rotación documentado (nuevo `kid` primero; la anterior solo descifra hasta vaciar las colas).
- **Datos sensibles:** el PIN y el contenido abierto del sobre nunca se registran (prohibido `console.*` con el cuerpo; test). La selfie sin consentimiento no llega al motor. El texto de las notificaciones no incluye nombres de colaboradores (salvo el código en el aviso de PIN, solo ADMIN).
- **Limitación de tasa persistente:** el antiinundación del servidor para `sync`/`heartbeat` usa la tabla de dispositivo (`offlineRequestSeq`, marca de tiempo) y no el `Map` en memoria (C-5).
- **Ley 172-13:** finalidad única (asistencia), minimización (3 campos de padrón, sin plantillas), cifrado de extremo a extremo de la cola, borrado ≤ 60 s y por revocación, retenciones de §2.10, compuerta de consentimiento (§2.14). Requiere el texto nuevo revisado por abogado (P-9) antes de activar en producción.
- **Gobernanza Nivel 3:** encender `CHECKIN_FLAG_KIOSK_OFFLINE` en producción, añadir el consentimiento a `CONSENT_VERSIONS_COVERING_KIOSK_OFFLINE`, aplicar la migración y cualquier gasto de plataforma (D-4) son decisiones del dueño. Sin mutaciones destructivas.

---

## 7. Plan de implementación

Orden: spikes → BD → servidor → cliente → panel → QA. Cada tarea con sus tests. Sin commits, push ni migraciones aplicadas sin autorización del dueño.

### 7.0 Spikes previos (bloquean F2, F7 y la activación)
- **S-1 (frontend-dev + qa-engineer):** en iPad de referencia (iPadOS 17 y 18, app de pantalla de inicio) y tablet Android de gama baja (Chrome estable): resultado de `persist()`, `estimate()`, escritura de 1.000 sobres de 110 KB, tiempos y comportamiento con poco espacio libre. Resultado en el vault (`QA/QA - spike-almacenamiento-quiosco-offline.md`). Decide D-2.
- **S-2 (frontend-dev):** `FaceDetector` de MediaPipe autoalojado: tamaño descargado, tiempo de inicio, latencia por intento y tasa de falsos negativos con 30 capturas por equipo. Si no cumple ≤ 300 ms o falla en Safari, se aplica el plan B de D-3.
- **S-3 (qa-engineer):** corte de energía (desenchufar con batería retirada o apagado forzado) justo después de K2 en ambos equipos: la marca debe seguir en la cola al encender.

### 7.1 `backend-dev` (incluye DevOps)
1. **B1 · Flag y migración:** `KIOSK_OFFLINE` en `src/lib/flags.ts` (+ test); migración §5.11 con RLS; backfill de `sessionExpiresAt`; ensayo en `checkin_staging`; `sessionExpiresAt` y `previousDeviceId` en los tres flujos de vinculación (`activate`, `enrollment`, `kiosk-otp`).
2. **B2 · Criptografía de servidor** (`src/lib/kiosk-offline/crypto.ts`): verificación ECDSA P1363, apertura ECDH-ES/HKDF/AES-GCM, HMAC de anclas, firma ES256 de autorizaciones, carga y rotación de claves. **Vectores de prueba compartidos** con el cliente (`tests/fixtures/kiosk-offline-vectors.json`).
3. **B3 · Rutas del quiosco:** `config`, `roster`, `device-key`, `heartbeat`, `wipe-receipt`, guarda de `deactivate` (§5.2-5.9); actualización de `lastSeenAt` con límite de escritura; detección de huecos y de desfase.
4. **B4 · Recepción `sync`:** verificación, idempotencia, verificación de PIN, subida de selfie (clave `offline/{companyId}/{deviceId}/{submissionId}`), inserción y respuesta por sobre; presupuesto de 7 s; `RETRY_LATER`.
5. **B5 · Procesador** (`src/lib/punch/offline/`): `evaluateOfflineClock`, `inferOfflinePunchType`, duplicados, estado del quiosco (P-8), relación laboral en la fecha, consentimiento, `checkFace`, `OFFLINE_PERIOD_CLOSED`; creación de `Punch` con `typeSource`, `occurredAtSource`, `deviceId`, `offlineSubmissionId`; `onOfflinePunchApproved`. Funciones puras con tablas de casos.
6. **B6 · `evaluatePunch` y catálogo de banderas:** `capture.mode`, `offlineFlags`, `flag-catalog.ts`, `publicFlags`/`INFORMATIONAL_FLAGS` derivados; texto de `DEFERRED_TOO_OLD` (P-UX-8). Coordinar el archivo con el ADR 042.
7. **B7 · Revisión:** `approvePunch` con hora y tipo elegidos (y nueva comprobación de relación laboral y periodo), lote que excluye marcas con hora o tipo por elegir, `assignOfflineSubmission`, `discardOfflineSubmission`, `discardRevokedKioskBatch`, filtros y búsqueda por comprobante, lista de intentos, ruta de selfie de intentos; historial en `AuditLog` («Hora elegida: … · antes …»).
8. **B8 · Sucursal y configuración:** `setBranchKioskOffline` con compuerta de consentimiento (`CONSENT_VERSIONS_COVERING_KIOSK_OFFLINE` en `consent.ts`, vacía), `updateKioskOfflineAlertHours`, `issueKioskWipeAuthorization`.
9. **B9 · Cortes y nómina:** `syncWarningsJson` al generar; `requiresRecalcAt` y su limpieza al recalcular; PDF y correo con el aviso; `closePayrollPeriodAction` con `acknowledgeOfflineKiosks`; notificación provisional `KIOSK_OFFLINE_PERIOD_STALE`.
10. **B10 · Trabajo programado:** `POST /api/internal/kiosk-offline/jobs` (procesar pendientes, alerta de desconexión según umbral y horario, 7 días, huecos, purga de selfies de la bandeja por `selfieDeleteAfter`) como **un paso más** del trabajo horario de `biometrics-jobs.yml` (sin workflow nuevo).
11. **B11 · Notificaciones:** `kind` de §2.12 con destinatarios (función pura de resolución) y test de que los textos no contienen nombres ni el PIN.
12. **B12 · Despliegue:** variables en `.env.example` (sin valores) y `DESPLIEGUE` (generación de claves, rotación, orden BD → backend → frontend, Acceso Guiado / fijación de pantalla, elegibilidad).

### 7.2 `frontend-dev`
1. **F1 · Almacén offline** (`src/lib/kiosk-offline/store.ts`, IndexedDB nativo): esquema versionado, transacción única por marca con `durability: "strict"`, contadores, capacidad (§2.2), borrado por confirmación, borrado total (BD + claves + caché del shell). Pruebas con `fake-indexeddb`.
2. **F2 · Criptografía de cliente** (`src/lib/kiosk-offline/crypto-client.ts`): generación de claves no exportables, sellado, firma, cadena `prev`, HMAC/AES del padrón, verificación de la autorización de borrado; mismos vectores que B2.
3. **F3 · Tiempo:** anclas, `pageSessionId`, muestreo cada 30 s, saltos y pausas, comprobación al arrancar.
4. **F4 · Conectividad y latido:** sonda `/connectivity.txt` (archivo nuevo en `public/`), eventos, latido cada 5 min, estados del indicador.
5. **F5 · Motor de sincronización** (`KioskOfflineQueueHost`): inicio ≤ 60 s tras volver la red, lotes ≤ 20 / 4 MB, retroceso, borrado ≤ 60 s, marcas nuevas durante el envío, flujos de revocado/suspendido/vencido y `wipe-receipt`.
6. **F6 · K0 `KioskConnectionStatus`:** chip + banda + barra (`role="progressbar"`), 5 estados + «sin modo offline», anuncios únicos en `role="status"`, movimiento reducido.
7. **F7 · Estación offline (K1, K2, K3.0-K3.7):** selector de tipo oculto sin red, texto bajo la cámara, detección de rostro (2 intentos), padrón (aviso tras pulsar Marcar), sin consentimiento, lleno, 72 h, vinculación vencida, antiinundación; K2 con comprobante y «Mostrar 10 segundos más» (una vez); textos del quiosco en «usted» (P-UX-4) también en los existentes.
8. **F8 · Arranque sin red:** ruta estática `src/app/kiosk/sin-conexion/page.tsx`; cambios en `public/sw.js` (caché del shell, fallback de `/kiosk`, exclusión de `/connectivity.txt` y `/api/*`, límite de generaciones); mensaje de calentamiento desde la estación.
9. **F9 · K4:** bloqueo de desvincular con cola; lector QR de la autorización de borrado con la cámara del quiosco.
10. **F10 · A1:** filtros de sucursal (ADMIN/HR) y fechas (≤ 31 días) más «Registradas sin conexión» y quiosco en la URL (§11), KPI, rótulo y retraso, «Duplicada · no cuenta», búsqueda por comprobante, bloque «Sin colaborador asignado» en Pendientes, casilla de lote deshabilitada con motivo.
11. **F11 · A2, A3, A3b, A4:** `OfflineTimeBlock`, elección de hora y tipo sin valor por defecto con la opción más favorable señalada, asignar/descartar con combobox accesible y foto de enrolamiento, lista de intentos con foto bajo demanda.
12. **F12 · D1/D2:** columnas Conexión y Marcas sin enviar, avisos, KPI, «Ver marcas», descartar lote, emisión del QR de borrado (solo con 7 días).
13. **F13 · S1/S2 y Configuración:** interruptor con diálogo, «Último cambio», deshabilitado con motivo por consentimiento; umbral en «Asistencia y Tolerancia» → «Quioscos sin conexión».
14. **F14 · N1/N2:** badges y avisos del corte (tabla, detalle; el PDF lo hace B9), sección de quioscos sin sincronizar en `ClosePeriodDialog`.
15. **F15 · P1:** rótulo, estado, comprobante, hora ajustada y texto fijo en «Mis marcajes recientes»; ocultar duplicadas.
16. **F16 · Accesibilidad:** checklist UX §8 (WCAG 2.1 AA), objetivos ≥ 44 px, foco, 360 px y zoom 200 %; corrección de las etiquetas de 10 px del quiosco y del `text-xs` de `ClosePeriodDialog` (P-UX-11).

### 7.3 `qa-engineer`
1. **Unitarias:** vectores criptográficos (cliente ↔ servidor), sobre alterado en cada campo, firma de otro equipo, `evaluateOfflineClock` (≥ 20 casos de la tabla §2.5), `inferOfflinePunchType` (≥ 25 casos: diurno, nocturno, descansos, ambiguo, inserción entre marcas, sin turno), duplicados, más favorable, `evaluatePunch` por modo, catálogo de banderas, compuerta de activación, comprobante (alfabeto y aleatoriedad).
2. **Integración (BD de pruebas):** HU-3 (40 marcas; corte tras 25 → exactamente 40; reenvío sin duplicar; orden por `occurredAt`), HU-4 (alterada, fabricada, borrado tras confirmación), HU-7 (P-8 con 5 antes y 3 después de las 10:00; suspendido; vencido; re-vinculado), HU-8 (baja anterior y posterior, PIN erróneo, ≥ 3 PIN, sin consentimiento sin llamada al motor), HU-9, HU-10 (`DEFERRED_TOO_OLD`), HU-11 (corte incompleto, requiere recálculo, cierre con aviso y nota, periodo cerrado sin diferencias, periodo abierto con aviso provisional), HU-12 (apagado por defecto, auditoría, vaciado con flag apagado), notificaciones con `dedupeKey`, PIN ausente de logs y BD.
3. **RLS:** `tests/rls-guard.test.ts` en verde con la tabla nueva.
4. **En equipo real (manuales con evidencia):** S-1 a S-3; arranque sin red tras reinicio con 30 marcas; reloj adelantado/atrasado durante el apagón; 1.000 marcas y red limitada a 1 Mbps (≤ 30 min, marcas nuevas durante el envío); inspección del almacenamiento antes y después del borrado (nada legible; nada tras confirmar ≤ 60 s; nada tras revocar); QR de borrado sin red; indicador ≤ 3 s; marca offline ≤ 3,5 s.
5. **Conciliación (métrica spec §6):** contadores del quiosco frente a la bandeja: 0 perdidas sin detectar, 0 duplicadas.
6. **Accesibilidad y `legacy-scan`** (`npx modern-web-guidance@latest legacy-scan .`).
7. **Documentación:** README (cambio y versión menor, propuesta 0.6.0, coordinar con 041/042) y `package.json`; tabla de funciones y hooks del README con las funciones nuevas; `QA/QA - marcaje-offline-quiosco.md` en el vault.

---

## 8. Riesgos y consecuencias

### 8.1 Riesgos

| Riesgo | Certeza | Impacto | Mitigación |
|---|---|---|---|
| Borrado del almacenamiento del origen (usuario, restablecimiento, robo, rotura, desalojo sin persistencia) | [Seguro] posible | Marcas perdidas | Elegibilidad con `persist()`, Acceso Guiado / fijación, detección de huecos y aviso; alternativas §8.2 |
| `persist()` falla en Safari 17 (bug 271401) | [Probable] | iPads no elegibles | S-1 y D-2 |
| Firma de marcas falsas desde la consola con el equipo en la mano | [Seguro] posible | Marcas fabricadas | Acceso Guiado, PIN + rostro en servidor, nada anómalo se aprueba solo, cadena `seq` |
| Reloj adelantado tras reinicio sin red | [Probable] | Salida más tardía no detectada | Intervalo posible, orden frente a otras marcas, bandera informativa, revisión |
| Motor facial ADR 038 no lanzado o caído | [Probable] hoy (Pendientes) | Todas las marcas offline quedan pendientes (`FACE_ENGINE_UNAVAILABLE`) y crece la carga del supervisor | Dependencia declarada: la aprobación automática (P-7) solo es efectiva con el motor en producción |
| Detector de rostro pesado o lento en gama baja | [Especulando] | > 3,5 s o falsos negativos | S-2; plan B de D-3 |
| Coste de peticiones (latido y sonda) | [Especulando] según el plan de Netlify | Gasto | D-4; intervalos configurables |
| Colaboradores de otra sucursal no están en el padrón | [Seguro] | No pueden marcar sin red en ese quiosco | D-8 |
| `durability: "strict"` no respetado en Safari | [Especulando] | Pérdida de la última marca en un corte de energía | S-3; la batería de la tablet cubre el caso habitual |
| Desfase entre build y shell cacheado | [Probable] | Arranque sin red con scripts ausentes | Calentamiento explícito, 2 generaciones, prueba tras despliegue |
| Carga de revisión tras apagones largos | [Probable] | Retraso de aprobaciones | P-7, lote, filtros; `OFFLINE_REBOOT_NO_ANCHOR` informativa |

### 8.2 Alternativas para el riesgo residual de pérdida (para D-1)
1. **MDM** (Apple Business Manager + MDM / Android Enterprise): impide borrar la app y los datos; coste por equipo y gestión.
2. **Navegador de quiosco gestionado en Android** (licencia por equipo): bloquea ajustes y borrado de datos.
3. **Envoltorio nativo** (Capacitor) con almacenamiento privado de la app: reabre el ADR 034 §4.2 (tiendas, firmas, mantenimiento).
4. **Hardware de respaldo** (UPS + módem 4G): elimina la mayoría de las desconexiones; fuera de alcance de la spec.
5. **Procedimiento en papel firmado** por el supervisor cuando el indicador muestre «Marcaje offline no disponible».

### 8.3 Consecuencias
- **Positivas:** las marcas sobreviven a apagones con evidencia (selfie, hora acotada, origen firmado); el panel conoce el último contacto real de cada quiosco (corrige C-7); la #25 obtiene conectividad y rótulo sin construirlos; la bandeja da trazabilidad completa (recibida, aceptada, rechazada, descartada).
- **Negativas:** más superficie criptográfica y de claves que custodiar y rotar; una tabla nueva y varias columnas; más estados en la revisión; un trabajo programado más; dependencia de un detector de rostro de varios MB en el quiosco; el quiosco y `/marcar` se comportan distinto sin red y el selector de tipo difiere entre en línea y sin red (P-UX-1).
- **Sobre el ADR 034:** §4.3 queda sustituido (ver §9); el resto del ADR 034 sigue vigente.

---

## 9. Sustitución formal del ADR 034

1. **§4.3 «Cola de marcajes y fotos biométricas fuera de línea en IndexedDB» queda SUSTITUIDO** por este ADR para los quioscos vinculados de sucursales con `kioskOfflineEnabled = true`, con el flag de servidor encendido y la compuerta de consentimiento cumplida (§2.14). Para cualquier otro caso la decisión del §4.3 se mantiene.
2. **§6.1 se ajusta** así: «Ninguna fotografía de marcaje, vector biométrico, cédula, código de empleado, credencial o cálculo salarial podrá almacenarse en CacheStorage o IndexedDB, **salvo** en el almacén `checkin-kiosk-offline` de un quiosco vinculado con modo offline activo, y solo: (a) sellado con la clave pública del servidor de modo que el equipo no pueda leerlo; (b) firmado con la clave del equipo; (c) sin plantillas biométricas ni nada que permita probar un PIN; (d) borrado ≤ 60 s tras la confirmación y por completo al revocar, desvincular o desactivar; (e) padrón mínimo de 3 campos protegido con claves no exportables (ADR 040 §2.3)». El service worker **sigue sin cachear** `/api/*` (la cola la escribe la página, no el service worker).
3. **§5.3 (matriz del service worker)** añade la fila `/kiosk/sin-conexion` (shell estático cacheado solo con el modo activo) y la exclusión de `/connectivity.txt`.
4. `/marcar` y el resto de la PWA siguen bajo el ADR 034 sin cambios (ver F-1, D-7).

---

## 10. Plan de pruebas (resumen de aceptación)

| Métrica de la spec §6 | Prueba | Umbral |
|---|---|---|
| Marcas offline perdidas | Conciliación §7.3.5 + S-3 | 0 sin detectar; 0 en equipos elegibles en QA |
| Duplicadas por reenvío | Integración HU-3 | 0 |
| Entrega ≤ 15 min (colas ≤ 200) | Reconexión medida | ≥ 99 % |
| Marca offline ≤ 3,5 s | Equipo de referencia | p95 ≤ 3,5 s |
| Borrado ≤ 60 s | Inspección del almacenamiento | 100 % |
| Alteradas/fabricadas/reloj manipulado aceptadas sin revisión | Suite HU-4/HU-6 | 0 |
| Quiosco revocado aprobado solo | HU-7 | 0 |
| Sin relación laboral aceptadas | HU-8 | 0 |
| Indicador tras perder/recuperar red | Interfaz | ≤ 3 s desde la detección |

---

## 11. Respuestas a P-UX-9..14 (para el arquitecto)

- **P-UX-9 · Filtros de Asistencia.** Se crean ahora, porque HU-5 exige combinarlos: `sucursal` (ADMIN/HR/SUPER_ADMIN; el supervisor queda fijo en la suya), `desde` y `hasta` (fechas locales, rango ≤ 31 días, por defecto sin filtro), además de `origen=sin-conexion` y `quiosco`. Se aplican a las tres vistas y a los contadores.
- **P-UX-10 · «En línea» sin la #19.** Latido cada 5 min + escritura de `lastSeenAt` + telemetría de la cola (§2.13, §5.7). En línea = contacto en los últimos 12 min. La #19 podrá refinarlo sin cambiar el contrato.
- **P-UX-11 · Tamaños de texto.** Se corrigen dentro de esta feature solo en los componentes que se tocan (etiquetas del quiosco y avisos de `ClosePeriodDialog`); el resto, en un fix aparte si aparece.
- **P-UX-12 · Rutas y alfabeto.** Confirmadas: `/admin/asistencia?origen=sin-conexion`, `&quiosco=<deviceId>`, `&sucursal=<branchId>`, `&desde=YYYY-MM-DD&hasta=YYYY-MM-DD`, `?vista=intentos`, `?comprobante=K7P4QX`. Alfabeto `23456789ABCDEFGHJKMNPQRSTUVWXYZ`. Una coincidencia abre A2 o A4; varias (colisión, improbable) muestran la lista filtrada.
- **P-UX-13 · Arranque sin red.** Ruta estática `/kiosk/sin-conexion` + caché del shell en el service worker + configuración en IndexedDB (§2.9). La cola sigue intacta porque vive en IndexedDB, no en memoria.
- **P-UX-14 · Umbral de 4 h.** Confirmado en Configuración → «Asistencia y Tolerancia» → bloque «Quioscos sin conexión»; `Company.kioskOfflineAlertHours` (1-48, por defecto 4), solo ADMIN.
- **Ajuste a la UX:** las marcas «Identidad no verificada» no son filas de `Punch`; en Pendientes aparecen en un bloque propio «Sin colaborador asignado (N)» encima de la lista, con el mismo detalle A2 → A3b.

---

## 12. Decisiones que necesitan al dueño (con recomendación)

- **D-1 · Garantía de «0 marcas perdidas».** No es alcanzable en absoluto con una PWA. **Recomendación:** aceptar «0 pérdidas silenciosas» + elegibilidad con persistencia + Acceso Guiado / fijación + detección de huecos, medirlo en el piloto (P-15) y escalar a MDM o navegador gestionado (§8.2) solo si aparecen pérdidas.
- **D-2 · iPads sin `persist()` concedido.** **Recomendación:** decidir con el resultado de S-1. Si el bug persiste, permitir el modo en el piloto con ≥ 2 GB libres y el aviso «almacenamiento no garantizado» en D1; no en clientes generales hasta resolverlo.
- **D-3 · Detector de rostro en el equipo (`@mediapipe/tasks-vision`, varios MB autoalojados).** **Recomendación:** aprobarlo sujeto a S-2. Plan B si falla: guardar la marca sin comprobación local de rostro y dejar que el servidor la marque `FACE_CAPTURE_INCONCLUSIVE` (pendiente), aceptando que la HU-1 «sin rostro, no se guarda» no se cumpla en ese equipo.
- **D-4 · Coste de conectividad.** Latido (función) cada 5 min ≈ 8.640 peticiones/mes por quiosco y sonda estática cada 30 s/10 s. **Recomendación:** aprobar tras comprobar el plan de Netlify vigente; si genera gasto > $0, es compuerta de Nivel 3.
- **D-5 · Marcas tras un reinicio sin red.** **Recomendación:** bandera informativa `OFFLINE_REBOOT_NO_ANCHOR` (no bloquea), para no mandar a revisión todas las marcas posteriores a cada apagón.
- **D-6 · Hallazgo F-2 (service worker cachea `/admin/*` y `/marcar`).** **Recomendación:** en este mismo cambio, dejar de cachear `/admin/*` (sin pérdida funcional); decidir `/marcar` con la #20.
- **D-7 · Hallazgo F-1 (`/marcar` guarda selfies en claro en `localStorage`).** **Recomendación:** devfix inmediato e independiente de esta feature: no guardar la selfie en la cola del móvil (la marca diferida llega sin selfie y queda pendiente) o aplicarle el mismo sellado de este ADR; hoy incumple el ADR 034 §6.1.
- **D-8 · Padrón por sucursal.** Quien pertenece a otra sucursal no puede marcar sin red en este quiosco. **Recomendación:** aceptarlo en esta versión y revisarlo con datos del piloto.
- **D-9 · Antiinundación local:** 5 marcas por código y hora. **Recomendación:** aprobar.
- **D-10 · Provisional de nómina:** hasta aprobar la spec de nómina, notificación a HR y bandera `OFFLINE_PERIOD_CLOSED` en lugar de `MAR-APR` / «Cambio posterior al cierre». **Recomendación:** aprobar y priorizar esa spec antes del piloto.
- **D-11 · Versión.** Propuesta 0.6.0; si el ADR 041 o 042 se publica antes, el orquestador asigna el número.

---

## 13. Fuentes externas

- [WebKit — Updates to Storage Policy](https://webkit.org/?p=14403)
- [MDN — Storage quotas and eviction criteria](https://developer.mozilla.org/docs/Web/API/Storage_API/Storage_quotas_and_eviction_criteria)
- [web.dev — Persistent storage](https://web.dev/articles/persistent-storage)
- [web.dev — Storage for the web](https://web.dev/articles/storage-for-the-web)
- [WebKit Bugzilla 271401 — navigator.storage.persist() always return false](https://bugs.webkit.org/show_bug.cgi?id=271401)
- Guía local de Next.js 16: `node_modules/next/dist/docs/01-app/02-guides/offline-support.md`

## Adenda legal (2026-12-10)

Respuestas del cuaderno legal y su efecto en este ADR: [[GeboArt.Dev/Proyectos/CheckIn/Legal/Legal - consulta-cuaderno-adr-040-042]] (sección «Consecuencias para el proyecto»). Pendiente de validación por el abogado; manda sobre lo anterior cuando la contradiga.

## Adenda 1 (2026-12-10)

> **Aprobada por el dueño el 2026-12-10.**

**Estado:** propuesta del architect antes de la oleada 2. A1 y A2 cambian contratos ya aprobados (§5.1, §5.5, §5.12 y UX K3.3) y **necesitan la aprobación del dueño** (ver A3). Origen: hallazgo de `frontend-dev` en la oleada 1 ([[GeboArt.Dev/Proyectos/CheckIn/Implementacion/Impl - ADR040-marcaje-offline-quiosco|Impl ADR 040]], «Puntos de integración») y la pregunta 1 del [[GeboArt.Dev/Proyectos/CheckIn/Legal/Legal - consulta-cuaderno-adr-040-042|cuaderno legal]]. Una vez aprobada, esta adenda manda sobre §2.8, §2.13, §5.1, §5.5, §5.7, §5.11, §5.12 y §7 donde los contradiga.

### A1 · Autenticación del latido en quioscos sin clave registrada

**Hechos**
- [Seguro] Sin firmante, `sendHeartbeat` devuelve `NO_SIGNER` y no envía nada (`src/lib/kiosk-offline/heartbeat.ts:49`; prueba en `connectivity.test.ts:187`). Con la regla del §5.1, un quiosco de una sucursal sin modo offline nunca actualizaría `lastSeenAt`, y la #25 (ADR 041) lo necesita.
- [Seguro] La clave del equipo solo existe con el modo activo (§2.3) y se borra al desactivarlo con la cola vacía (§2.10).
- [Seguro] El §2.13 ya preveía el latido en todos los quioscos con el flag encendido. El volumen de D-4 (≈ 8.640 peticiones al mes por quiosco) ya se calculó así.

**Decisión: autenticación dual. La elige el servidor según el estado del `Device`, nunca el cliente.**

| Estado del `Device` | Cookie `checkin_kiosk_session` | Firma del equipo |
|---|---|---|
| Con clave: `offlineKeyId` no nulo | Opcional (si viene, debe coincidir con `deviceId`) | **Obligatoria** (sin cambios) |
| Sin clave: `offlineKeyId` nulo | **Obligatoria** | No se admite: si llegan cabeceras `X-Kiosk-*` → 401 `UNKNOWN_DEVICE_KEY` |

Reglas del modo sin clave:
1. **Sin degradación.** Si el equipo tiene clave y la petición no trae firma → 401 `BAD_REQUEST_SIGNATURE`, aunque la cookie sea válida. Así, una cookie robada no sirve para falsear la telemetría de cola de un quiosco offline.
2. **Sin telemetría de cola.** `queue` debe ser `null` y `ready.offline` debe ser `false`; si no → 400 `INVALID_INPUT`. No hay detección de huecos ni de `seq`. Sí se registran `lastSeenAt` (≤ 1 escritura por minuto), `clockSkewMs` y el estado.
3. **Errores.** Se usa la guarda de cookie existente: 401 `KIOSK_UNAUTHORIZED`, `KIOSK_DEVICE_INVALID` o `KIOSK_DEVICE_REVOKED`. Un equipo suspendido o de sucursal inactiva recibe **200** con `device.state` (no 403), para que el panel siga viendo su último contacto.
4. **Mismo origen.** Exige `Content-Type: application/json` y `Sec-Fetch-Site: same-origin` (o un `Origin` igual al host); si no → 403 `CROSS_SITE`.
5. **Misma respuesta en los dos modos** (esquema del §5.7, que el cliente F4 ya valida). En el modo sin clave, `anchor` se entrega igual (cuesta un HMAC) y `rosterVersion = null`.
6. **Límite de tasa persistente por `deviceId`** en los dos modos (§6): más de 30 por minuto → 429 `RATE_LIMITED`.
7. **Cambio de modo.**
   - Cuando el servidor recibe `wipe-receipt` con razón `OFFLINE_DISABLED` o `UNLINKED`, mueve `offlineKeyId` a `offlineRetiredKeys` (30 días para vaciar) y lo deja en `null`. Desde ese momento el equipo vuelve al modo con cookie.
   - Registrar una clave (`device-key`) lo pasa al modo con firma.
8. **Todo contacto autenticado cuenta como latido.**
   - Una marca en línea correcta (`POST /api/kiosk/punch`) también actualiza `lastSeenAt`, con el mismo límite de 1 escritura por minuto.
   - El cliente aplaza el siguiente latido 5 min con `HeartbeatScheduler.notifyContact()`.

**Coste.**
- [Seguro] El número de latidos por quiosco no cambia frente a D-4.
- [Probable] La regla 8 los reduce en las horas de marcaje.
- [Especulando] El efecto en la factura depende del plan de Netlify vigente. D-4 sigue siendo la compuerta de Nivel 3 antes de encender el flag en producción.

**Alternativas descartadas**
- **Registrar la clave siempre.**
  - No ahorra ninguna petición: el latido es el mismo.
  - Suma un `device-key` por quiosco y deja claves en equipos de sucursales que no activaron el modo.
  - Contradice el §2.10, que borra las claves al desactivar el modo.
- **Latido solo con `deviceId`, sin autenticar.** Cualquiera podría mostrar como en línea un quiosco caído y anular la alerta de la #25.
- **Siempre cookie y nunca firma.** Se pierde el vaciado con la cookie vencida (§2.10) y la integridad de la telemetría de cola.

**Contrato modificado.**
- Fila del §5.1 para `POST /api/kiosk/heartbeat`: «firma obligatoria si el equipo tiene clave; si no, cookie obligatoria».
- §5.7: nuevos errores 400 `INVALID_INPUT` (cola sin clave) y 403 `CROSS_SITE`.
- `sync` y `wipe-receipt` no cambian: siguen exigiendo la firma.

**Tareas afectadas**
- **B3:** guarda `authenticateKioskHeartbeat` (dual, con las reglas 1 a 7); paso de `offlineKeyId` a retiradas en `wipe-receipt`; `lastSeenAt` con límite de escritura también en `POST /api/kiosk/punch`.
- **F4:** el `signer` pasa a ser opcional. Sin firmante, el latido se envía sin cabeceras `X-Kiosk-*` y con `queue: null`; desaparece `NO_SIGNER`; se añade `notifyContact()`.
- **F2:** inyecta el firmante solo cuando hay clave registrada.
- **F7:** llama a `notifyContact()` después de cada marca en línea correcta.

**Pruebas**
- B3, en la ruta:
  - Matriz con clave o sin clave × firma válida, sin firma o firma inválida × cookie válida, ausente, vencida o revocada.
  - Degradación rechazada (401).
  - `queue` no nulo sin clave → 400.
  - Petición de otro sitio → 403.
  - Suspendido → 200 con `state`.
  - `lastSeenAt` con ≤ 1 escritura por minuto.
  - 429 con más de 30 por minuto.
  - Después de `wipe-receipt OFFLINE_DISABLED`, la cookie sola vuelve a valer.
- B3, en la marca en línea: `POST /api/kiosk/punch` actualiza `lastSeenAt` con el mismo límite de escritura.
- F4, en `connectivity.test.ts`:
  - Sin firmante, la petición sale sin cabeceras `X-Kiosk-*`. Sustituye a la prueba `NO_SIGNER`.
  - `notifyContact()` aplaza el temporizador.
  - La respuesta con `rosterVersion: null` se acepta.

### A2 · Selfie de quien no ha aceptado el aviso (gracia de 7 días)

**Hechos**
- [Seguro] Según el cuaderno legal (pregunta 1, pendiente del abogado), sin aceptación no se trata la selfie. Solo cabe la marca básica con código y PIN (Art. 27.4 de la Ley 172-13), y el quiosco sin conexión no debe guardar la selfie de quien no ha aceptado.
- [Seguro] La UX K3.3 aprobada dice hoy: sin consentimiento en el padrón, no se toma foto **ni se guarda nada** («Debe marcar con su supervisor»).
- [Seguro] El padrón (§5.4) ya trae `consent: boolean`, definido como «versión aceptada dentro de `CONSENT_VERSIONS_COVERING_KIOSK_OFFLINE` y sin revocar». F1 ya lo guarda (`RosterRecord.consent` en `src/lib/kiosk-offline/store.ts`).
- [Seguro] `SELFIE_MISSING_OFFLINE` y `DEFERRED_NO_DELAY` (v0.5.1) son bloqueantes, solo para el revisor y `manualOnly` (`src/lib/punch/flag-catalog.ts:46-47`).
  - `evaluatePunch` no genera `DEFERRED_NO_DELAY` con `KIOSK_OFFLINE` (`evaluate.ts:88`).
  - Sí genera `SELFIE_MISSING_OFFLINE` si quien la llama pasa `selfieMissingOffline`, sin importar el modo (`evaluate.ts:77`; prueba en `evaluate.test.ts:157-158`).
- [Seguro] `CONSENT_VERSIONS_COVERING_KIOSK_OFFLINE` **todavía no existe** en `src/` (la búsqueda no da resultados; B8 está pendiente). `BIOMETRIC_CONSENT_VERSION = "2026.1"` (`src/lib/domain/biometrics/consent.ts:2`).

**Decisión**

1. **Cómo lo sabe el quiosco sin red.** Usa el booleano `consent` del padrón cifrado. El contrato del §5.4 no cambia.
   - El quiosco no guarda un estado de «gracia»: la gracia (ADR 042 D-5; ADR 021) es asunto del canal en línea.
   - Sin red, todos los que tienen `consent = false` reciben el mismo trato: los que están en la gracia, los que pospusieron, los que rechazaron la biometría y los que la retiraron. Es la opción mínima y no expone la decisión de nadie.
   - Una aceptación hecha en línea llega en el siguiente contacto, porque el latido devuelve un `rosterVersion` nuevo y el quiosco vuelve a descargar el padrón (ya previsto).
2. **Flujo del quiosco** (sustituye a la UX K3.3). Código + PIN → Marcar → búsqueda del HMAC del código en el padrón:
   - **Fuera del padrón:** sin cambios («Revise su código…»).
   - **`consent = true`:** sin cambios (detección de rostro, 2 intentos, selfie).
   - **`consent = false`:**
     - No se lee ningún fotograma del `<video>`, no se llama al detector y no se escribe ninguna imagen. La vista previa en vivo puede seguir en pantalla: no se almacena.
     - Se sella un sobre con `selfie: null`, `face: null` y `selfieOmitted: "CONSENT_NOT_COVERED"`.
     - **K2 es idéntica a la normal** (con comprobante), sin mencionar la foto ni el consentimiento delante de la fila.
     - La antiinundación (5 por código y hora) se aplica igual.
   - **Sin padrón cargado:** no se guarda nada (estado «no disponible»). Nunca se supone el consentimiento.
3. **Contrato del sobre (§5.5, contenido abierto).**
   - `selfie` y `face` pasan a admitir `null`.
   - Nuevo campo **obligatorio** `selfieOmitted`, con valores `null` o `"CONSENT_NOT_COVERED"`.
   - Invariantes, validadas con zod `superRefine` en el cliente y en el servidor:
     - `selfie === null` ⇔ `selfieOmitted !== null`;
     - `face === null` ⇔ `selfie === null`.
   - `h.v` sigue en 1, porque no hay ningún sobre en producción.
   - Se regeneran los vectores (`scripts/gen-kiosk-offline-vectors.ts`, `tests/fixtures/kiosk-offline-vectors.json`) con un caso sin selfie.
   - [Probable] Un sobre sin selfie pesa alrededor de 1 KB; el cálculo de capacidad (§2.2) usa el tamaño medio observado y no cambia.
4. **Servidor** (§2.8, pasos 4 y 5).
   - **Sobre con `selfieOmitted = CONSENT_NOT_COVERED`:**
     - No se sube nada a Storage (`selfieKey = null`) y no se llama a `checkFace`, así que no hay banderas `FACE_*` ni `LIVENESS_*`.
     - Se añade `OFFLINE_SELFIE_OMITTED`.
     - Identidad por PIN, relación laboral, reloj, tipo, duplicados y periodo se evalúan igual.
     - El resultado es siempre `PENDING`.
   - **Coherencia con el padrón.**
     - Si en el servidor el colaborador tenía un consentimiento cubierto **antes** del ancla de la marca (versión dentro de la lista, `biometricConsentAt ≤ anchorAt`, sin revocar), la omisión no cuadra con el padrón que el equipo debía tener.
     - En ese caso: `selfieOmissionConsistent = false`, auditoría `kiosk.offline.selfieOmittedInconsistent` y aviso en A2.
     - Sin ancla, el valor es `null`. No se añade otra bandera: la marca ya exige una decisión una a una.
   - **Sobre que incumple las invariantes:** la firma es válida pero el contenido no. Se trata como `REJECTED` con `INTEGRITY_FAILED` y auditoría «Marca offline alterada».
   - **Sobre con selfie de alguien sin consentimiento cubierto en el servidor** (padrón desactualizado o revocación posterior): sin cambios. Lleva `OFFLINE_NO_BIOMETRIC_CONSENT`, la selfie no llega al motor y se borra en ≤ 24 h.
   - **`UNVERIFIED` sin selfie:** queda en la bandeja. A3b permite asignarla con nota y muestra «Sin foto» en lugar de la miniatura.
   - **Separación de banderas.** El procesador **nunca** pasa `selfieMissingOffline` a `evaluatePunch` con `KIOSK_OFFLINE`. `SELFIE_MISSING_OFFLINE` y `DEFERRED_NO_DELAY` quedan exclusivas de `/marcar` (`MOBILE_DEFERRED`), porque señalan una posible evasión. Aquí la falta de foto es una obligación legal, no una sospecha.
5. **Catálogo (§5.12).**

   | Código | Etiqueta (la valida `ux-designer`) | Bloquea | Solo revisor | `manualOnly` |
   |---|---|---|---|---|
   | `OFFLINE_SELFIE_OMITTED` (nueva) | Sin foto: aviso de privacidad no aceptado | Sí | Sí | **Sí** |
   | `OFFLINE_NO_BIOMETRIC_CONSENT` (existe) | Sin consentimiento biométrico | Sí | Sí | **Sí** (antes, no) |

   - `MANUAL_ONLY_FLAGS` queda `[SELFIE_MISSING_OFFLINE, DEFERRED_NO_DELAY, OFFLINE_NO_BIOMETRIC_CONSENT, OFFLINE_SELFIE_OMITTED]`, en el orden del catálogo.
   - Las dos de la familia `OFFLINE_` tienen la misma razón que la regla M-1 de la 0.5.1: la identidad se queda sin verificación facial.
6. **Revisión en el panel.**
   - **Lote:** queda excluida de la aprobación en lote, con la casilla deshabilitada y el motivo visible, igual que las de la 0.5.1.
   - **A2:** bloque «Sin foto» con el texto fijo «Se guardó sin foto porque la persona no había aceptado el aviso de privacidad vigente. Confirme la identidad por otro medio.»
   - **Omisión incoherente:** además, un `Alert warning`: «La persona ya había aceptado el aviso; el equipo debía tomar la foto. Revise el quiosco.»
   - **Aprobación:**
     - Exige la nota (5-500) existente.
     - Nunca se rechaza sola por no tener foto (I-NP): cuenta para nómina una vez aprobada.
   - **Avisos:**
     - P1 (colaborador): la bandera es solo para el revisor y la persona ve «Pendiente de revisión» como cualquier pendiente.
     - `KIOSK_OFFLINE_BATCH` la cuenta entre las que «necesitan revisión», sin nombres.
7. **Datos (§5.11).**
   - `KioskOfflineSubmission` suma `selfieOmittedReason String?` (`CONSENT_NOT_COVERED`) y `selfieOmissionConsistent Boolean?`. Es un cambio aditivo.
   - Si `20261210000500_kiosk_offline_queue` todavía no está aplicada en `checkin_staging`, se amplía esa migración; si ya lo está, se crea una migración aditiva nueva.
   - La aplica el dueño.
8. **Compuerta `CONSENT_VERSIONS_COVERING_KIOSK_OFFLINE`.**
   - [Seguro] Hoy no existe en el código. No hay riesgo de que esté llena, pero tampoco hay guarda.
   - **Forma:** B8 la crea en `src/lib/domain/biometrics/consent.ts` como lista congelada **vacía**.
     - Sin variable de entorno ni ajuste en la BD que la amplíe.
     - Las funciones que la consultan la reciben como parámetro, con esa constante por defecto. Las pruebas inyectan su propia lista y no tocan la constante.
   - **Consumidores:**
     - `setBranchKioskOffline` (`CONSENT_NOT_READY`);
     - `GET config` (`enabled: false`, `reason: "CONSENT_NOT_READY"`);
     - `GET roster` (`consent`);
     - el procesador (coherencia y `OFFLINE_NO_BIOMETRIC_CONSENT`);
     - **además** `loadKioskOfflineMode` (`src/app/kiosk/offline-mode.ts`), que hoy solo comprueba el flag y la sucursal. Es defensa en profundidad frente a un `kioskOfflineEnabled` escrito directamente en la BD.
   - **Para añadir `"2027.1"`, en este orden:**
     1. el abogado valida el aviso 2027.1;
     2. se publica `BIOMETRIC_CONSENT_VERSION = "2027.1"`;
     3. el dueño lo aprueba (Nivel 3).
   - **Efecto al publicarla:** quien siga en la 2026.1 marcará sin conexión sin foto hasta que acepte.

**Alternativas descartadas**
- **Mantener la K3.3 (no guardar nada).** Cumple la ley, pero al publicarse la 2027.1 casi toda la plantilla tendría `consent = false` y el modo offline no serviría durante la gracia. El cuaderno admite la marca con código y PIN.
- **Reutilizar `SELFIE_MISSING_OFFLINE`.** Su etiqueta («Marca diferida…») y su sentido (posible evasión en `/marcar`) no corresponden a una omisión obligada por la ley. Además, el ADR 040 posee el prefijo `OFFLINE_`.
- **Estado de gracia con fecha en el padrón** (aceptado, en gracia o vencido). Añade datos al equipo y no cambia el trato sin red, que es el mismo en los tres casos.

**Tareas afectadas**
- **F7:** nueva K3.3 (marca sin cámara), K2 sin cambios.
- **F2 y B2:** campos que admiten `null`, `selfieOmitted`, invariantes y vectores.
- **B4:** sin subida a Storage cuando no hay selfie.
- **B5:** omisión, coherencia, rechazo por invariantes; nunca `selfieMissingOffline`.
- **B6:** catálogo con la bandera nueva y `manualOnly`.
- **B7:** lote y asignación sin foto.
- **B8:** compuerta y `loadKioskOfflineMode`.
- **B1:** columnas nuevas.
- **F10 y F11:** casilla de lote y bloque «Sin foto» en A2/A3b.
- **qa-engineer:** HU-8 actualizada.

**Pruebas**
- F7:
  - Con `consent = false` no se lee ningún fotograma (espía sobre `drawImage`/`toBlob`), no se llama al detector, el sobre lleva `selfie: null` y K2 es idéntica.
  - Con `consent = true` y fuera del padrón, sin cambios.
  - Inspección de IndexedDB: un sobre de menos de 2 KB y sin ninguna imagen.
- F2 y B2: las 4 combinaciones de las invariantes (2 válidas, 2 rechazadas) y vectores cliente ↔ servidor con selfie `null`.
- B5:
  - Una omisión produce `PENDING` con `OFFLINE_SELFIE_OMITTED` y **sin** `SELFIE_MISSING_OFFLINE`, `DEFERRED_NO_DELAY`, `FACE_*` ni `LIVENESS_*`.
  - `checkFace` y la subida a Storage no se llaman.
  - Coherencia `true`, `false` y `null`.
  - Un sobre que incumple las invariantes termina en `REJECTED` con `INTEGRITY_FAILED`.
- B6:
  - `flag-catalog.test.ts`: etiqueta nueva y `MANUAL_ONLY_FLAGS` con 4 códigos (actualiza la línea 59).
  - `evaluatePunch` con `offlineFlags: ["OFFLINE_SELFIE_OMITTED"]` → `PENDING`.
- B7: `run-review` excluye del lote `OFFLINE_SELFIE_OMITTED` y `OFFLINE_NO_BIOMETRIC_CONSENT`.
- B8:
  - `CONSENT_VERSIONS_COVERING_KIOSK_OFFLINE` igual a `[]` y congelada.
  - Ningún `process.env` la alimenta (prueba de búsqueda en el código).
  - `setBranchKioskOffline` devuelve `CONSENT_NOT_READY`, `config` devuelve el motivo y `loadKioskOfflineMode` devuelve `null` con la lista vacía.
  - Con una lista inyectada, el comportamiento es el esperado.
- QA, integración HU-8:
  - Colaborador en la gracia sin conexión: marca guardada sin selfie, pendiente y fuera del lote.
  - Ningún objeto en Storage.
  - Nómina idéntica una vez aprobada.

### A3 · Qué necesita al dueño

| Punto | ¿Cambia lo aprobado? | Qué se pide |
|---|---|---|
| A1 · Latido dual | Sí: fila del §5.1 y errores del §5.7 | Aprobar. No añade coste a D-4, que sigue siendo compuerta de Nivel 3 antes de encender el flag |
| A2.2 · K3.3 | Sí: UX K3.3 y escenario HU-8 («no se guarda nada» → «se guarda sin foto, pendiente») | Aprobar; `ux-designer` valida los textos; el abogado confirma el criterio de la gracia (ya está en «Para el abogado» del cuaderno) |
| A2.3-A2.7 · Sobre, bandera y columnas | Sí: §5.5, §5.12 y §5.11 (aditivo) | Aprobar junto con A2.2; la migración la aplica el dueño |
| A2.8 · Compuerta vacía | No: confirma el §2.14 | Nada. Llenarla sigue siendo una decisión de Nivel 3 tras validar el aviso 2027.1 |

Mientras no haya aprobación, la oleada 2 puede avanzar en todo lo demás. Quedan **en espera**:
- la guarda dual de B3;
- el cambio de F4 sin firmante;
- la K3.3 de F7;
- la omisión en B5;
- la bandera nueva de B6.

## Adenda 2 (2026-12-11): equipo mínimo del quiosco y lector QR

> **Aprobada por el dueño el 2026-12-11.** Decisiones: (1) ficha con niveles A «certificado» y B «compatible con aviso», según la recomendación del architect («toma lo que más conviene»); (2) umbral de cuota a 512 MiB; (3) dependencias `jsqr` (app) y `qrcode` (solo pruebas); (4) **no se compran equipos**: el dueño hará la prueba con un iPhone y portátiles. Consecuencia: el piloto inicial no certifica la clase de tablet de referencia (B4); el iPhone sirve para validar WebKit/Safari (S-1, S-3, S-4) y los portátiles el camino Windows/macOS con Chrome o Edge (nivel B). Ningún equipo queda en nivel A hasta probar una tablet real.

> **Estado: propuesta del architect, pendiente de aprobación del dueño.** Origen: decisión del dueño del 2026-12-11 («Pueden ser cualquier dispositivo con cámara. Sin embargo, debemos tener claro cuál es el dispositivo de gama más baja que se puede utilizar.»), el límite F9 de la [[GeboArt.Dev/Proyectos/CheckIn/Implementacion/Impl - ADR040-marcaje-offline-quiosco|Impl ADR 040]] (Safari de iPadOS sin `BarcodeDetector`) y el plan de piloto del [[GeboArt.Dev/Proyectos/CheckIn/QA/QA - marcaje-offline-quiosco|QA]] §9. Una vez aprobada, manda sobre §2.2 (elegibilidad), §3 (dependencias), §5.3, §5.7 y §7.0 donde los contradiga. Código revisado: `development`, commit `ef1d6a3` (v0.6.0), sin cambios.

### B0 · Hechos verificados en el código (v0.6.0)

| # | Hecho | Evidencia | Certeza |
|---|---|---|---|
| E-1 | Claves con WebCrypto, todas **no exportables**: ECDSA P-256 del equipo, ECDH P-256 efímera por sobre, HMAC-SHA-256 y AES-GCM-256 del padrón; se guardan como `CryptoKey` en IndexedDB. | `src/lib/kiosk-offline/crypto-client.ts:87, 107, 200-201` | [Seguro] |
| E-2 | Toda transacción `readwrite` pide `durability: "strict"`. `persist()`, `persisted()` y `estimate()` se usan con respaldo silencioso: sin `estimate()` la cuota es 0. | `src/lib/kiosk-offline/store.ts:225, 549-563` | [Seguro] |
| E-3 | Detector `@mediapipe/tasks-vision` **1.3.0**, `delegate: "CPU"`, modo `IMAGE`, BlazeFace de rango corto servido desde `/kiosk-face/`. El script copia solo `vision_wasm_internal.{js,wasm}` y el paquete 1.3.0 **no trae variante sin SIMD** (solo `vision_wasm_internal` y `vision_wasm_module_internal`). `FilesetResolver` carga los archivos SIMD solo si detecta soporte. Sin SIMD el detector no carga y la estación responde «No se pudo tomar la foto» (P-UX-15): no hay marca sin conexión. | `src/lib/kiosk-offline/face-detector.ts:22-26`; `scripts/copy-kiosk-face-assets.mjs:9-19`; `node_modules/@mediapipe/tasks-vision/wasm/`; documentación de `FilesetResolver` | [Seguro] |
| E-4 | Cámara: `getUserMedia({ video: { facingMode: "user", width: { ideal: 640 }, height: { ideal: 480 } } })`. `facingMode` es preferencia, no exigencia (una webcam sin orientación también sirve). Selfie de 640×480 en WebP 0,82 o JPEG 0,85 (C-16). | `src/app/kiosk/terminal-view.tsx:280-286` | [Seguro] |
| E-5 | Elegibilidad del servidor: `persisted` y cuota libre ≥ **150 MiB**. | `src/lib/kiosk-offline/telemetry.ts:7-8`; `policy.ts:17` | [Seguro] |
| E-6 | Capacidad = mín(25 % del disponible, 250 MiB) ÷ tamaño medio (110 KiB por defecto). `meetsMinimum` (≥ 1.000) se calcula pero **ningún código de producción lo usa**. Con 150 MiB libres salen 37,5 MiB ÷ 110 KiB ≈ **349 marcas**: la elegibilidad no garantiza el piso de 1.000 del §2.2. | `store.ts:105-116`; `constants.ts:14-20`; búsqueda de `meetsMinimum` (solo en `store.test.ts`) | [Seguro] |
| E-7 | `bootstrapOffline` no comprueba capacidades. Cualquier excepción (WebCrypto o IndexedDB ausentes, curva no soportada) acaba en `status: "NETWORK"`, que no se distingue de «sin red». `detectPlatform` solo lee el agente de usuario. | `src/lib/kiosk-offline/bootstrap.ts:49-52, 97-148` | [Seguro] |
| E-8 | Lector QR de K4: solo `BarcodeDetector` (sondeo cada 500 ms); sin él, campo para pegar el código. | `src/app/kiosk/kiosk-offline-views.tsx:125-160`; `deactivation-modal.tsx:39, 53, 132-139` | [Seguro] |
| E-9 | Service worker `checkin-pwa-v4`. El shell sin conexión se llena con los recursos **ya cargados** que la estación envía por `postMessage`: un fragmento JS diferido que nunca se cargó con red no estará en el shell. | `public/sw.js:7`; §2.9; Impl F8 | [Seguro] |
| E-10 | Tiempos: «Guardando…» mínimo 1,2 s y máximo 3,5 s; 2 intentos de detección; intento en línea con límite de 6 s. | `constants.ts:59, 65-72` | [Seguro] |
| E-11 | Screen Wake Lock se usa si existe; si no, no pasa nada. | `terminal-view.tsx:256-269` | [Seguro] |
| E-12 | La autorización de borrado es un JWS ES256 compacto (`kid`, `purpose`, `sub`, `jti`, `iat`, `exp`): unos 300-350 caracteres, es decir, un QR denso en modo byte (versión 12-15, ≈ 65-77 módulos por lado). | `src/lib/kiosk-offline/crypto.ts:267-275`; fixture `wipeAuthorization.jws` | [Seguro] la forma; [Probable] la versión del QR |

### B1 · Qué exige la implementación a la plataforma

| Capacidad | La exige | Safari / iPadOS | Chrome | Certeza de la versión |
|---|---|---|---|---|
| WebCrypto ECDSA/ECDH P-256, HKDF, AES-GCM y `CryptoKey` no exportable en IndexedDB | E-1 | Baseline desde hace años | Baseline | [Seguro] (Baseline, §3) |
| IndexedDB con `durability` | E-2 | 15 | 83 | [Seguro] MDN y caniuse; que Safari **respete** `strict` ante un corte de energía: [Especulando] hasta S-3 |
| `persist()` / `persisted()` | E-2, E-5 | 15.2 | 55 | [Seguro] caniuse |
| `estimate()` | E-2, E-5, E-6 | **17.0** | 61 | [Seguro] caniuse y WebKit («Storage API» completa en Safari 17). Sin ella la cuota es 0 y el equipo sale `LOW_QUOTA` |
| WebAssembly SIMD (detector) | E-3 | **16.4** | 91 | [Seguro] caniuse |
| `getUserMedia` en app de pantalla de inicio / PWA | E-4 | iPadOS 13.4+ | Baseline | [Probable] la versión exacta en iPadOS; irrelevante con el piso de 17 |
| Service worker y Cache Storage (shell v4) | E-9 | Baseline | Baseline | [Seguro] |
| Screen Wake Lock | E-11 | 16.4 en Safari; **en apps de pantalla de inicio solo desde 18.4** | 84 | [Seguro] notas de Safari 18.4 |
| `BarcodeDetector` | E-8 | **No**: desactivado por defecto hasta iOS 27.2 (detrás de un ajuste experimental que, según reportes, falla desde iOS 18) | Android y ChromeOS: sí (83+). Windows y Linux de escritorio: no | [Seguro] Safari (caniuse); [Probable] Windows (notas de MDN) |
| Actualizaciones de Chrome en Android | — | — | Chrome 139+ exige **Android 10** | [Seguro] anuncio de Chromium |
| Modo kiosco | §2.2 | Acceso Guiado (todas las versiones) | Fijación de pantalla (Android 5+); en Windows, Acceso asignado | [Seguro] |

**Conclusión.** El piso técnico real lo fijan `estimate()` en iPadOS (17.0) y la política de Chrome en Android (Android 10). Todo lo demás queda por debajo de esos dos pisos. La **detección de capacidades** de B6, no la versión declarada por el agente de usuario, decide si un equipo concreto puede activar el modo.

### B2 · Ficha del equipo mínimo soportado

| Rasgo | Mínimo (por debajo: modo offline no disponible) | Recomendado | Certeza |
|---|---|---|---|
| iPad | **iPadOS 17.0** con Safari, CheckIn añadido a la pantalla de inicio. Entre 17.0 y 18.3, sin Wake Lock en la app: «Bloqueo automático» en «Nunca» (aviso, no bloqueo) | iPadOS 18.4 o posterior, con parches de seguridad vigentes | [Seguro] piso (B1); [Probable] la política de aviso |
| Android | **Android 10** con Chrome estable actualizado, servicios de Google Play (instalación como app, WebAPK) y CheckIn instalado | Android 13 o posterior, con al menos 2 años de parches por delante | [Seguro] Android 10; [Probable] la necesidad de Play para la instalación |
| Windows | Windows 10 22H2 u 11 **Pro** (Acceso asignado) con Chrome o Edge estable, PWA instalada y webcam. Nivel B (compatible, no pilotado) | Windows 11 Pro | [Probable] |
| ChromeOS | Chromebook dentro de su fecha de fin de actualizaciones. Nivel B. El modo kiosco gestionado exige licencia de administración (gasto, Nivel 3) | — | [Probable] |
| RAM | **3 GB** | 4 GB | [Probable], pendiente de S-2 (WASM + modelo + vídeo + página abierta todo el día) |
| Almacenamiento | Cuota libre del origen ≥ **512 MiB** (B3) y ≥ **2 GB libres** en el equipo | 64 GB en total, ≥ 4 GB libres | [Seguro] la aritmética de B3; [Probable] el margen de disco |
| Cámara | Una cámara orientada a la persona (frontal o webcam) que entregue **640×480 a 15 fps o más**. Sin ella, no hay marca sin conexión (P-UX-15) | Frontal de 2 MP o más; en tabletas, frontal en el borde horizontal si el soporte es horizontal | [Seguro] el mínimo (E-4); [Probable] lo recomendado |
| Pantalla | 8″ y 1280×800, táctil | 10-11″ | [Probable] (objetivos de 44 px, K0-K4 pensadas para tableta) |
| Procesador | 64 bits, 4 núcleos o más | Chip de gama baja de 2022 o posterior, 8 núcleos | [Probable], lo confirma S-2 |
| Alimentación | Batería propia (cubre la mayoría de los cortes, §8.1) | Cargador fijo y soporte antirrobo | [Seguro] (ADR §8.1) |
| Rendimiento exigido en el equipo | Detección ≤ 300 ms (p95); sellado + firma + escritura ≤ 400 ms; marca completa ≤ 3,5 s (p95); 1.000 sobres de ≈ 110 KiB escritos sin `STORAGE_FULL` | — | [Seguro] los umbrales (ADR §3, spec §6); [Probable] que el equipo de B4 los cumpla, pendiente de S-1 y S-2 |

**Teléfonos.** Cumplen los mismos mínimos y la app no los bloquea, pero no se recomiendan como quiosco (pantalla < 8″, cámara y soporte poco estables). [Probable]

**Niveles de soporte** (requieren aprobación, B10):
- **Nivel A · certificado:** clase de equipo que pasó S-1, S-2, S-3 y S-4 en el piloto. Se puede activar sin aviso.
- **Nivel B · compatible:** pasa la detección de B6, pero esa clase de equipo no se ha medido. Se puede activar; D1 muestra «Compatible sin certificar».
- **No soportado:** no pasa B6. El modo offline no está disponible; el marcaje con internet funciona como hoy.

### B3 · Ajuste de elegibilidad (cambia el §2.2; requiere aprobación)

- [Seguro] 1.000 sobres × 110 KiB = 107,4 MiB. Con la regla del 25 % hacen falta 429,7 MiB disponibles para el piso de 1.000. El umbral actual de 150 MiB da unas 349 marcas (E-6).
- **Propuesta:** `MIN_FREE_QUOTA_BYTES` = **512 MiB** (`policy.ts`) y, en el cliente, `meetsMinimum = false` también produce `LOW_QUOTA`. Se mantiene la excepción de D-2 para iPads sin `persist()` (≥ 2 GB libres, solo piloto).
- [Probable] En los equipos de B2 la cuota por origen supera con holgura 512 MiB (Chrome y Safari 17+ asignan cerca del 60 % del disco). Lo confirma S-1.

### B4 · Equipo de referencia de gama baja para el piloto

Es la clase de equipo que se compra para certificar el piso (nivel A). No hace falta fijar una marca; sí estas características.

| Equipo | Características | Presupuesto orientativo por unidad |
|---|---|---|
| **Tableta Android de referencia (piso)** | 10-11″, Android 14 o posterior con servicios de Google Play y al menos 2 años de parches por delante, 4 GB de RAM, 64 GB, cámara frontal ≥ 5 MP, chip de 8 núcleos de gama baja de 2022 o posterior, Wi-Fi 5 GHz | USD 150-220, más USD 30-60 de soporte antirrobo y cargador [Especulando: precios no verificados en el mercado dominicano] |
| **iPad de referencia** | iPad de entrada de la generación vigente o la anterior, que reciba la versión actual de iPadOS; 64 GB o más | USD 350-450, más el soporte [Especulando: precio orientativo] |

- El ADR §7.0 ya preveía un iPad y una tableta Android de gama baja: esta adenda solo concreta la clase.
- **No comprar** para el piloto: tabletas de 2 GB o con Android Go, tabletas sin Google Play ni Chrome (sistemas derivados de Android), equipos con Android 9 o anterior, iPads que no lleguen a iPadOS 17.
- Comprar es un gasto mayor que cero: **compuerta de Nivel 3 del dueño**.

### B5 · Lo que no se soporta (modo offline no disponible; con internet sigue funcionando)

- iPadOS anterior a 17 y Android anterior a 10.
- En iPad, cualquier navegador que no sea Safari añadido a la pantalla de inicio (Chrome, Edge o Firefox para iOS usan WebKit, pero con almacenamiento propio y sin el endurecimiento probado).
- **Navegadores integrados en otras apps** (WhatsApp, Instagram, Facebook, TikTok, Gmail, Telegram) y WebView de Android.
- **Firefox para Android**, Samsung Internet, Opera, Mi Browser y Huawei Browser: no validados. Su política de persistencia e instalación difiere de la de Chrome.
- Navegación privada o de incógnito (el almacenamiento se borra al cerrar).
- Equipos sin cámara orientada a la persona, o cuya cámara no entregue 640×480.
- Equipos con menos de 512 MiB de cuota libre o sin persistencia concedida (salvo D-2 en el piloto).
- Ejecutar CheckIn en una pestaña normal en lugar de la app instalada (§2.2 exige app de pantalla de inicio).

### B6 · Qué hace la app con un equipo por debajo del mínimo

**Detección por capacidades** (nueva función pura `assessKioskDevice(probe)` en `src/lib/kiosk-offline/device-check.ts`; el sondeo real va en un adaptador aparte para poder probarla):

| Código | Comprobación | Resultado |
|---|---|---|
| `INSECURE_CONTEXT` | `isSecureContext` falso | No soportado |
| `NO_WEBCRYPTO_P256` | Generar un par ECDSA P-256 y una clave ECDH no exportables y guardar/leer una `CryptoKey` en un almacén de prueba de IndexedDB | No soportado |
| `NO_INDEXEDDB` | Abrir y borrar una base de prueba | No soportado |
| `NO_STORAGE_API` | Faltan `persist` o `estimate` | No soportado |
| `NO_WASM_SIMD` | `WebAssembly.validate` sobre un módulo SIMD mínimo (mismo criterio que `FilesetResolver`) | No soportado |
| `NO_CAMERA` | Sin `getUserMedia`, sin `videoinput` o pista por debajo de 640×480 | No soportado |
| `NO_SERVICE_WORKER` | Sin `serviceWorker` | No soportado |
| `NOT_INSTALLED` | Ni `display-mode: standalone` ni `navigator.standalone` | No soportado (con instrucción) |
| `UNSUPPORTED_BROWSER` | Agente de usuario de app integrada, WebView, Firefox, Samsung Internet o iPad fuera de Safari (solo para casos que las capacidades no delatan) | No soportado |
| `LOW_QUOTA` / `NOT_PERSISTED` | Reglas de B3 y §2.2 | No elegible (ya existe) |
| `NO_WAKE_LOCK` | Sin `navigator.wakeLock` | Aviso |
| `LOW_MEMORY` | `navigator.deviceMemory` < 3 (solo Chrome lo expone) | Aviso |
| — | Sin `BarcodeDetector` | Nada: usa el lector de respaldo (B7) |

**Cuándo se ejecuta:**
- Al terminar la vinculación (`activation-view`, `/pair` y OTP).
- En cada `bootstrapOffline`, **antes** de generar la clave.
- El resultado se guarda en `meta`, junto con un hash del agente de usuario, para repetir el sondeo si cambia el navegador o el sistema.

**Efectos:**
1. Si el equipo **no está soportado**, no se genera clave ni se pide `device-key`. `bootstrapOffline` devuelve `UNSUPPORTED` (deja de confundirse con `NETWORK`, E-7). K0 muestra el estado 5 «Marcaje offline no disponible» con una línea de detalle.
2. **Telemetría al servidor (cambio aditivo de contrato):** el latido (§5.7, también en modo cookie de la Adenda 1) admite el campo opcional `capability: { level: "OK" | "WARN" | "UNSUPPORTED", reasons: string[] ≤ 12 }`. El servidor guarda `offlineEligible = false` y `offlineIneligibleReason = "UNSUPPORTED_DEVICE"` con los códigos; el enum de §5.3 suma `UNSUPPORTED_DEVICE`. D1 lo muestra al ADMIN.
3. **Equipo con aviso:** puede activar el modo. D1 muestra «Compatible sin certificar» y el motivo.
4. El quiosco con internet **nunca** se bloquea por esta comprobación.

**Textos** (en «usted»; los valida `ux-designer` antes de implementarlos):

*Vinculación, solo si la sucursal tiene el modo offline activo:*
- Título: «Este equipo no puede marcar sin conexión».
- Cuerpo: «Puede usarlo para marcar con internet, como siempre. Si se va la conexión, este equipo no guardará marcas.»
- Línea «Motivo:» con uno de estos textos:
  - `UNSUPPORTED_BROWSER`: «Abra CheckIn en Safari (iPad) o en Chrome (Android) y añádalo a la pantalla de inicio.»
  - `NOT_INSTALLED`: «Abra CheckIn desde su icono en la pantalla de inicio, no desde el navegador.»
  - `NO_STORAGE_API`, `NO_WASM_SIMD`, `NO_WEBCRYPTO_P256`, `NO_INDEXEDDB`, `NO_SERVICE_WORKER`, `INSECURE_CONTEXT`: «El sistema o el navegador de este equipo es demasiado antiguo. Actualícelo a iPadOS 17 o Android 10, o a una versión posterior.»
  - `NO_CAMERA`: «Este equipo no tiene una cámara frontal disponible.»
  - `LOW_QUOTA`: «Este equipo tiene poco espacio libre. Libere al menos 2 GB y vuelva a abrir CheckIn.»
  - `NOT_PERSISTED`: «Este equipo no garantiza conservar las marcas guardadas. Abra CheckIn desde la pantalla de inicio y vuelva a intentarlo.»
- Pie: «Pida a su administrador la lista de equipos compatibles.» Botón: «Entendido».

*Aviso (nivel B o `WARN`):*
- «Este equipo puede marcar sin conexión, pero aún no está en la lista de equipos probados.»
- `NO_WAKE_LOCK`: «Configure el bloqueo automático de la pantalla en "Nunca".»
- `LOW_MEMORY`: «Este equipo tiene poca memoria; las marcas sin conexión pueden tardar más.»

*Línea de detalle en K0 (estado 5):* «Este equipo no es compatible con el marcaje sin conexión.»

*D1 (ADMIN):* «No compatible con el marcaje sin conexión: {motivo}» o «Compatible sin certificar».

### B7 · Lector QR multiplataforma (K4)

**Opciones evaluadas**

| Opción | Licencia | Tamaño | Mantenimiento | Red | Juicio |
|---|---|---|---|---|---|
| **`jsqr` 1.4.0** | Apache-2.0 [Seguro] | ≈ 127 KB minificado, ≈ 45 KB gzip, 0 dependencias [Probable] | Sin versiones desde 2021 [Seguro]; muy usado (≈ 1 M descargas semanales) | Ninguna: JS puro, sin WASM | **Elegida** |
| `barcode-detector` 3.x (polyfill de ZXing en WASM) | MIT, con `zxing-wasm` Apache-2.0 [Seguro] | 264 KB de JS sin empaquetar más un `.wasm` de ZXing de tamaño no medido (por encima de 1 MB) [Probable] | Activo [Seguro] | **Descarga el `.wasm` de jsDelivr por defecto** [Seguro]: habría que autoalojarlo y fijar su SHA-256 | Plan B |
| `qr-scanner` (Nimiq) | MIT | ≈ 13 KB gzip más un worker | Poca actividad reciente [Probable] | Worker que hay que autoalojar | Descartada: su motor es un derivado de jsQR con más piezas que servir |

**Decisión**
1. **Primero el nativo:** si `"BarcodeDetector" in window` y `BarcodeDetector.getSupportedFormats()` incluye `qr_code`, se usa `BarcodeDetector` (Android y ChromeOS). Si el constructor falla, se pasa al respaldo.
2. **Respaldo `jsqr`** (iPadOS, Windows y cualquier otro): `import("jsqr")` **dinámico, solo dentro de K4**, con la cola > 0 y la autorización de borrado disponible (la misma condición que hoy activa `useQrScan`). Cada 500 ms se dibuja un fotograma del `<video>` existente en un `canvas` de 640 px de ancho como mucho y se decodifica con `inversionAttempts: "dontInvert"`. Se reutiliza la cámara de la estación: no se pide otra.
3. **Funcionamiento sin red (crítico):** K4 con QR se usa precisamente sin red. Por E-9, el fragmento de `jsqr` debe entrar en el shell: al calentar el shell con red (F8), la estación precarga ese fragmento (sin ejecutar el lector) y lo incluye en la lista que envía al service worker. Sin esto, el QR fallaría en un iPad sin conexión [Seguro] (E-9).
4. **Entrada no confiable:** antes de verificar, el texto leído debe medir ≤ 2.048 caracteres y tener forma de JWS compacto (`^[A-Za-z0-9_-]+\.[A-Za-z0-9_-]+\.[A-Za-z0-9_-]+$`). Después se aplica la verificación sin red existente (`verifyJwsEs256`, un solo uso). Si el mismo texto se lee varias veces seguidas, solo se procesa una vez.
5. **Resolución:** [Probable] un QR de 65-77 módulos (E-12) se lee a 640×480 con el código ocupando la mitad del encuadre. Si S-4 falla, al abrir K4 se pide `applyConstraints({ width: { ideal: 1280 }, height: { ideal: 720 } })` y al cerrarlo se vuelve a 640×480.
6. **Interfaz:** un puerto `QrReaderPort` (`detect(video) → string | null`, `close()`) en `src/lib/kiosk-offline/qr-reader.ts` aísla la librería. Pasar a `barcode-detector` cambiaría un solo archivo.
7. Se mantiene «pegar el código» como alternativa accesible y ante un fallo de la cámara.

**Autorización explícita de dependencias para `frontend-dev`** (sujeta a la aprobación del dueño):
- `jsqr`, versión exacta `1.4.0`, en `dependencies`, cargada solo por `import()` dinámico desde `qr-reader.ts`.
- `qrcode` (MIT), versión exacta, solo en `devDependencies`, para generar en las pruebas el QR de la autorización del fixture.
- Sigue prohibida cualquier otra (§3).

**Alternativas descartadas**
- **Solo pegar el código en iPad** (lo actual): obliga a llevar el JWS al iPad sin red (por ejemplo, con AirDrop o escribiéndolo a mano). No es viable en la operación.
- **Polyfill de ZXing como solución principal:** más peso, otro WASM que autoalojar y verificar, y por defecto descarga de un CDN. Queda como plan B si `jsqr` no lee el QR en S-4.
- **Activar el `BarcodeDetector` experimental de Safari:** está desactivado por defecto, hay reportes de que falla desde iOS 18 y el usuario no puede activarlo bajo Acceso Guiado.

### B8 · Tareas

**`frontend-dev`**
1. **F17 · Comprobación del equipo:** `device-check.ts` (función pura + adaptador de sondeo); integrarla en `bootstrapOffline` (nuevo estado `UNSUPPORTED`, sin generar clave), en `activation-view` y en los flujos `/pair` y OTP; detalle en K0 estado 5; campo `capability` en `sendHeartbeat`; `meetsMinimum` falso → `LOW_QUOTA` en el cliente.
2. **F18 · Lector QR:** `qr-reader.ts` (`QrReaderPort`, nativo primero y `jsqr` diferido); `useQrScan` lo usa; validación de forma y longitud; una sola lectura por texto; `applyConstraints` si S-4 lo exige.
3. **F19 · Shell:** incluir el fragmento de `jsqr` en el calentamiento del shell (F8) y comprobar que el service worker lo sirve sin red.
4. **F20 · Textos y D1:** textos de B6 (tras validarlos `ux-designer`) en `station-texts.ts`, en la vinculación y en `device-offline-parts` («No compatible…», «Compatible sin certificar»).

**`backend-dev`**
1. **B13 · Contratos:** `MIN_FREE_QUOTA_BYTES` = 512 MiB; esquema del latido con `capability` opcional y estricto (≤ 12 códigos de un catálogo cerrado); `ineligibleReason` con `UNSUPPORTED_DEVICE`; persistencia en `offlineIneligibleReason` y en un nuevo `offlineCapabilityJson Json?` (migración aditiva que aplica el dueño, o, si se prefiere sin migración, codificado en `offlineIneligibleReason`); D1 lo lee.
2. **B14 · Despliegue:** en `DESPLIEGUE`, la ficha de B2, la lista de B5 y la preparación del equipo (instalar como app, Acceso Guiado o fijación de pantalla, bloqueo automático en «Nunca» si no hay Wake Lock).

**`qa-engineer`**
1. Pruebas de B9.
2. **Spikes en el equipo de referencia de B4:** S-1 (con el umbral de 512 MiB), S-2 (detector ≤ 300 ms p95, 30 capturas, tiempo de carga del WASM, memoria), S-3, y **S-4 nuevo**: QR de borrado sin red, en modo avión, desde la pantalla de D1 a 20-40 cm; ≥ 9 lecturas correctas de 10 en ≤ 5 s cada una, en el iPad (`jsqr`) y en la tableta Android (nativo). Resultado en `QA/QA - spike-almacenamiento-quiosco-offline.md`, con la ficha de B2 confirmada o corregida.
3. README y `package.json` con la versión que asigne el orquestador (propuesta: 0.7.0, por ser comportamiento nuevo).

### B9 · Pruebas

- `device-check.test.ts`: tabla con cada código de B6 (presente o ausente), niveles OK, WARN y UNSUPPORTED; agentes de usuario de apps integradas, Firefox, Samsung Internet, Chrome para iOS y Safari de iPadOS en modo escritorio (`Macintosh` con pantalla táctil); un equipo que solo carece de `BarcodeDetector` sale OK.
- `bootstrap.test.ts`: con capacidades insuficientes devuelve `UNSUPPORTED`, no llama a `device-key` ni a `generateKey`; un error de red sigue dando `NETWORK`.
- `store.test.ts` / `telemetry.test.ts`: 511 MiB → `LOW_QUOTA`, 512 MiB → elegible; `meetsMinimum = false` → `LOW_QUOTA`.
- Rutas: latido con `capability` válido (con firma y con cookie), con código desconocido (400) y con más de 12 códigos (400); `device-key` y `config` con `UNSUPPORTED_DEVICE`.
- `qr-reader.test.ts`: elige el nativo si existe y anuncia `qr_code`; usa el respaldo si falta, si no anuncia `qr_code` o si el constructor lanza; `jsqr` decodifica el QR (generado con `qrcode`) del JWS del fixture en un fotograma de 640×480, también girado 90°; devuelve null con un fotograma vacío; rechaza un texto de más de 2.048 caracteres o con otra forma sin llamar a la verificación.
- Carga diferida: prueba estática de que `jsqr` solo se importa con `import()` en `qr-reader.ts`, y de que ningún módulo de la estación lo importa de forma estática.
- `shell-warmup.test.ts`: la lista de calentamiento incluye el fragmento de `jsqr`; `kiosk-offline-sw-shell.test.ts`: se sirve desde la caché sin red.
- `useQrScan` (lógica): un solo `applyToken` por texto repetido; el sondeo se detiene al cerrar K4.
- `kiosk-offline-station.test.tsx` y vinculación: textos de B6 exactos y en «usted»; el campo para pegar el código sigue presente.
- Manuales (S-1, S-2, S-4) en el equipo de B4, con evidencia.

### B10 · Qué necesita al dueño

| Punto | ¿Cambia lo aprobado? | Qué se pide |
|---|---|---|
| B2 · Ficha del equipo mínimo y niveles A/B | Concreta el §2.2 y el §7.0 | Aprobar; en particular, que un equipo de nivel B se pueda activar con el aviso «Compatible sin certificar» |
| B3 · Umbral de 512 MiB | Sí: §2.2 (150 MiB) | Aprobar |
| B4 · Compra de una tableta Android y un iPad de referencia | Gasto > $0 | **Nivel 3**: aprobar el presupuesto |
| B6 · `capability` en el latido y `UNSUPPORTED_DEVICE` | Sí: §5.3 y §5.7 (aditivo) y, si se elige, una columna nueva | Aprobar; la migración la aplica el dueño. Textos: los valida `ux-designer` |
| B7 · `jsqr` 1.4.0 y `qrcode` (solo pruebas) | Sí: §3 (dependencias autorizadas) | Aprobar las dos dependencias |
| ChromeOS en modo kiosco gestionado | Solo si se usa | **Nivel 3** (licencia) |

Mientras no haya aprobación, nada de esta adenda se implementa. El piloto no debe empezar en iPad sin B7 ni en ningún equipo sin S-1 y S-2 hechos en el equipo de B4.

### B11 · Riesgos y consecuencias

| Riesgo | Certeza | Mitigación |
|---|---|---|
| `jsqr` sin mantenimiento | [Seguro] | Versión exacta, puerto `QrReaderPort`, plan B `barcode-detector`; superficie pequeña (solo píxeles de la propia cámara, sin red) |
| QR denso ilegible a 640×480 | [Probable] que se lea; sin medir | S-4 y `applyConstraints` a 1280×720 solo en K4 |
| Las heurísticas por agente de usuario fallan con navegadores nuevos | [Probable] | Las capacidades deciden; el agente solo cubre apps integradas y navegadores no validados |
| `deviceMemory` solo existe en Chrome | [Seguro] | Solo genera aviso; S-2 mide la memoria real |
| `persist()` en iPadOS (D-2) | [Probable] | Sin cambios: S-1 y D-2 |
| Un equipo de nivel B rinde por debajo de 3,5 s por marca | [Probable] en gama muy baja | Aviso «Compatible sin certificar» y telemetría; certificar la clase en el piloto |

- **Positivas:** criterio verificable de «gama más baja» (por capacidades, no por marca); un equipo por debajo del mínimo deja de fallar en silencio como «sin red»; el borrado por QR funciona en iPad y en Windows; la capacidad mínima de 1.000 marcas queda garantizada por la elegibilidad.
- **Negativas:** una dependencia más en el cliente (≈ 45 KB gzip, cargada solo en K4); una comprobación más en la vinculación; más estados en D1; el piloto necesita comprar dos equipos.

### Fuentes (Adenda 2)
- [caniuse — BarcodeDetector](https://caniuse.com/mdn-api_barcodedetector_barcodedetector) · [MDN — Barcode Detection API](https://developer.mozilla.org/docs/Web/API/Barcode_Detection_API) · [Apple Developer Forums — Shape Detection API en Safari 18](https://developer.apple.com/forums/thread/767761)
- [MDN — IDBTransaction.durability](https://developer.mozilla.org/docs/Web/API/IDBTransaction/durability) · [Chrome — IndexedDB durability ahora relaxed por defecto](https://developer.chrome.com/blog/indexeddb-durability-mode-now-defaults-to-relaxed.md.txt)
- [caniuse — StorageManager.persist](https://caniuse.com/mdn-api_storagemanager_persist) · [caniuse — StorageManager.estimate](https://caniuse.com/mdn-api_storagemanager_estimate) · [WebKit — Updates to Storage Policy](https://webkit.org/?p=14403)
- [caniuse — WebAssembly SIMD](https://caniuse.com/wasm-simd) · [MediaPipe — FilesetResolver](https://developers.google.com/edge/api/mediapipe/js/tasks-vision.filesetresolver)
- [Notas de Safari 18.4 (Wake Lock en apps de pantalla de inicio)](https://developer.apple.com/documentation/safari-release-notes/safari-18_4-release-notes.md) · [WebKit Bug 254545](https://bugs.webkit.org/show_bug.cgi?id=254545)
- [Chromium — Android 8 y 9 obsoletos; Chrome 139 exige Android 10](https://groups.google.com/a/chromium.org/g/chromium-dev/c/vEZz0721rUY)
- [MacRumors — iPadOS 27 y modelos retirados](https://www.macrumors.com/2026/06/08/ipados-27-drops-support-for-a-wave-of-ipads/)
- [jsQR (GitHub)](https://GitHub.com/cozmo/jsQR) · [Snyk — jsqr](https://snyk.io/advisor/npm-package/jsqr) · [barcode-detector (npm)](https://npmjs.com/package/barcode-detector)

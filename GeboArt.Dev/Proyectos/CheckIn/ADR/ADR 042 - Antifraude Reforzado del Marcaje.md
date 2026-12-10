---
tipo: adr
proyecto: CheckIn
numero: 042
backlog: "#25b"
estado: aprobado (dueño, 2026-12-10, con todas las recomendaciones del architect)
fecha: 2026-12-10
autor: architect
tags: [CheckIn, adr]
---
# ADR 042 - Antifraude Reforzado del Marcaje

Proyecto: [[GeboArt.Dev/Proyectos/CheckIn/CheckIn]] · Spec: [[GeboArt.Dev/Proyectos/CheckIn/Specs/Spec - antifraude-marcaje|Spec - Antifraude reforzado del marcaje (#25b, aprobada 2026-12-10)]] · UX: [[GeboArt.Dev/Proyectos/CheckIn/UX/UX - antifraude-marcaje|UX - Antifraude reforzado del marcaje (aprobado 2026-12-10)]] · Base técnica: [[GeboArt.Dev/Proyectos/CheckIn/ADR/ADR 038 - Motor de Validacion Facial Real y Prueba de Vida|ADR 038]] · [[GeboArt.Dev/Proyectos/CheckIn/Decisiones/Decision - integrar-motor-facial-real|Decisión - Integrar motor facial real]] · Notificaciones: [[GeboArt.Dev/Proyectos/CheckIn/ADR/ADR 039 - Solicitudes de Permiso y Avisos de Emergencia|ADR 039]] · Antecedentes: [[GeboArt.Dev/Proyectos/CheckIn/ADR/ADR 011 - Marcaje con Selfie y Validacion Facial Antisuplantacion|ADR 011]], [[GeboArt.Dev/Proyectos/CheckIn/ADR/ADR 012 - Modo Quiosco Fisico y Terminal de Sucursal|ADR 012]], [[GeboArt.Dev/Proyectos/CheckIn/ADR/ADR 013 - Gestion de Dispositivos Onboarding por QR e Invitacion Magica|ADR 013]], [[GeboArt.Dev/Proyectos/CheckIn/ADR/ADR 015 - Unificacion Vinculacion Dispositivo QR-OTP|ADR 015]], [[GeboArt.Dev/Proyectos/CheckIn/ADR/ADR 018 - Rediseño del Portal de Marcaje del Colaborador|ADR 018]], [[GeboArt.Dev/Proyectos/CheckIn/ADR/ADR 019 - Modernizacion Integral de Interfaz Grafica y Experiencia de Usuario|ADR 019]], [[GeboArt.Dev/Proyectos/CheckIn/ADR/ADR 020 - Etapa 3A Novedades de Terminacion, Contratos Versionados y Desactivacion de Sucursales|ADR 020 (§2.5 no penalización)]] · Coordinación: ADR 040 (marcaje sin conexión en el quiosco, #24) y ADR 041 (alertas de ausencia, #25), en redacción paralela.

> **Resumen de la decisión.** Las señales antifraude se calculan en el servidor dentro de la ruta de marcaje (prueba de vida, indicios de ubicación simulada, selfie repetida e identificador del teléfono) y nunca rechazan una marca: en modo «Revisión» la dejan `PENDING` y en modo «Informativo» solo la anotan. Las alertas de patrones (H8-H11) se calculan fuera de la ruta de marcaje, en un barrido horario disparado por el workflow de GitHub Actions que ya existe. Todo queda detrás de la bandera `CHECKIN_FLAG_ANTIFRAUD` y, con la bandera encendida, cada control arranca apagado hasta que un ADMIN lo active. **Tres hallazgos cambian el alcance aprobado:** (1) el Wi-Fi de la sucursal (H7) no es viable sin app nativa y pasa a Won't, como fijó P-2; (2) la detección de GPS simulado desde un navegador es débil y la meta §9.3 de la spec no se puede prometer; (3) hoy la nómina **excluye** las marcas `PENDING` al cerrar el periodo y no avisa de forma bloqueante (P-12, verificado en código).

---

## 1. Contexto y diagnóstico

### 1.1 Historias cubiertas

| HU | Prioridad | Cobertura en este ADR |
|---|---|---|
| H1 Prueba de vida | Must | Control configurable sobre el motor del ADR 038; modo, exención y umbrales expuestos al revisor (§2.4, §2.7) |
| H2 Sin rechazo silencioso | Must | Invariante del evaluador; lista blanca de banderas públicas (§2.9) |
| H3 Revisión con evidencia | Must | Instantánea de señales por marca (`Punch.antifraud`) y `SignalView` por rol (§2.10) |
| H4 GPS simulado | Must | Catálogo de indicios **débiles**, con fiabilidad declarada (§2.5). Meta §9.3 a recalibrar (D-2) |
| H5 Exención por discapacidad | Must | `LivenessExemption` y aviso de apoyo por 3 «no concluyente» en 7 días (§2.7) |
| H6 Consentimiento versionado | Must | `ConsentRecord` con versión y categorías; móvil y quiosco (§2.8) |
| H7 Wi-Fi de la sucursal | Should | **Won't en esta iteración** (§2.6, P-2) |
| H8-H11 Alertas de patrones | Should | Barrido horario `/api/internal/antifraud/scan` (§2.11) |
| H12 Bandeja de alertas | Should | `/admin/antifraude` (§3, §5) |
| H13 Configuración | Should | `AntifraudSettings` y `BranchAntifraudOverride` (§2.3) |
| H14 Reporte mensual | Could | `/admin/reportes/antifraude`, tercera entrega (§7) |
| H15 | Won't | Se respeta: sin bloqueo ni sanción automática, sin app nativa, sin MDM, sin 1:N |

### 1.2 Estado real del código (verificado el 2026-12-10, rama `development`, v0.5.0)

La spec §2 quedó desactualizada: desde la v0.4.0 existen el motor facial real y la prueba de vida pasiva.

| Pieza | Evidencia | Certeza |
|---|---|---|
| Motor facial propio y prueba de vida pasiva de tres estados (`PASSED`, `FAILED`, `INCONCLUSIVE`) más `NOT_EVALUATED` y `EXEMPT` | `src/lib/domain/biometrics/types.ts:13`, `selfhosted.ts`, `services/face/src/engine.mjs:95-99` | [Seguro] |
| Umbrales de vida en el contenedor, no en Next: `FACE_PAD_THRESHOLD_FAIL = 0.30`, `FACE_PAD_THRESHOLD_PASS = 0.70`; se calibraron para otro modelo y hay que recalibrarlos | `services/face/MODELOS.md:50-51,63` | [Seguro] |
| El contenedor no devuelve los umbrales en `/v1/verify`; Next solo recibe `livenessScore` | `selfhosted.ts:30-38` | [Seguro] |
| `evaluatePunch` ya tiene `livenessMode` (`REVIEW`/`INFORMATIVE`) y banderas informativas `LIVENESS_INCONCLUSIVE`, `LIVENESS_FAILED_INFO` | `src/lib/punch/evaluate.ts:22,36,62-63` | [Seguro] |
| **Ninguna ruta pasa `livenessMode`**: hoy la prueba de vida se pide siempre que hay selfie y `FAILED` manda a revisión | `src/app/api/punches/route.ts:149-162`, `src/app/api/kiosk/punch/route.ts:205-216`, `face-check.ts:58-61` | [Seguro] |
| `publicFlags()` filtra por la expresión `^(FACE_\|LIVENESS_\|SELFIE_UPLOAD_FAILED$)`: cualquier bandera nueva sin ese prefijo **se mostraría al colaborador** | `src/lib/punch/face-check.ts:93-98` | [Seguro] |
| Las rutas comprueban solo `biometricConsentAt`, no la versión, aunque existe `hasCurrentBiometricConsent` y `BIOMETRIC_CONSENT_VERSION = "2026.1"` | `punches/route.ts:88`, `kiosk/punch/route.ts:141`, `src/lib/domain/biometrics/consent.ts` | [Seguro] |
| `Punch` no guarda ningún identificador de dispositivo en marcas móviles; la sesión del colaborador no lleva `deviceId` (solo la del quiosco) | `prisma/schema.prisma:558-606`, `src/lib/auth/kiosk-session.ts:13` | [Seguro] |
| `Device.deviceFingerprint` se rellena con el `userAgent` (`pair-client.tsx:221`): no sirve como identificador | `src/app/pair/pair-client.tsx:221` | [Seguro] |
| El cliente envía solo `lat`, `lng` y `accuracyM` de una lectura | `src/app/marcar/live-punch-card.tsx:56-61`, `punch-pad.tsx:22-23` | [Seguro] |
| La aprobación en lote existe y no distingue banderas | `src/lib/punch/run-review.ts:119-154` | [Seguro] |
| La bitácora de una decisión no guarda las banderas que tenía la marca (H3 lo exige) | `run-review.ts:95-98` | [Seguro] |
| Trabajos programados: GitHub Actions llama por `curl` a rutas `/api/internal/*` con `x-cron-secret`; cada hora (`recheck`, `leave-reminders`) y a diario a las 05:30 UTC (`purge`); presupuesto por ejecución de ~7 s porque la función serverless corta cerca de 10 s | `.github/workflows/biometrics-jobs.yml`, `src/lib/auth/cron-header.ts`, `src/lib/punch/selfie-purge.ts:9` | [Seguro] |
| Notificaciones del ADR 039: `Notification.kind` es un catálogo cerrado en código con prefijo `LEAVE_` | `prisma/schema.prisma:786-818`, `src/lib/domain/leave/notification-text.ts` | [Seguro] |
| Banderas de funcionalidad de servidor: `NOVEDADES`, `PAYROLL_PRORATION`, `LEAVE_REQUESTS` | `src/lib/flags.ts` | [Seguro] |
| Guarda RLS: toda tabla del schema y de las migraciones necesita `ENABLE ROW LEVEL SECURITY`; prohíbe `DISABLE` o `NO FORCE` posteriores | `tests/rls-guard.test.ts` | [Seguro] |
| El contenedor facial ya usa `sharp` (puede calcular la huella de la imagen sin dependencias nuevas en Next) | `services/face/package.json` | [Seguro] |
| El motor real todavía no está desplegado en producción (host del contenedor pendiente, Q1 del ADR 038) | `Pendientes.md` §1 P0 | [Probable] |

### 1.3 P-12 respondida: qué hace hoy la nómina con una marca `PENDING` al cerrar el periodo

[Seguro] Verificado en código:

1. **El cálculo solo cuenta marcas `APPROVED`.** `generatePayrollCalculation` y el recálculo leen `status: "APPROVED"` (`src/app/admin/nomina/actions.ts:129-133` y `405-409`). Igual el volante (`src/lib/domain/payroll/payslip-data-engine.ts:294-298`) y la auditoría semanal (`src/app/api/admin/nomina/periodos/[id]/items/[itemId]/week-audit/route.ts:128-132`). Una marca `PENDING` no aporta horas.
2. **El cierre no las tiene en cuenta.** `getPeriodAlerts` lista las `PENDING` del periodo (`src/lib/payroll/payroll-queries.ts:376-390`, como máximo 50) pero devuelve `hasBlockingAlerts: false` (línea 454). `closePayrollPeriodAction` (`actions.ts:953-1032`) solo exige confirmación por los avisos de marcas faltantes de colaboradores por hora; no mira las marcas pendientes.
3. **Después del cierre ya no se pueden decidir.** `assertPeriodOpen` (`src/lib/punch/period-lock.ts`) devuelve `PERIOD_CLOSED` para cualquier marca dentro de un periodo cerrado, así que la marca queda pendiente para siempre salvo reapertura excepcional (ADMIN o SUPER_ADMIN).

**Consecuencia.** Cerrar un periodo con marcas en revisión **resta horas sin decisión humana sobre esas marcas**: el salario base de quien cobra por hora y, en los salarios fijos, los recargos de horas extra, nocturnas y feriados que dependen de las marcas ([Seguro] para `HOURLY`; [Probable] para el alcance exacto en `DAILY`). Esto contradice PR-2 y la recomendación aprobada de P-12. Con esta feature el riesgo crece, porque habrá más marcas en revisión.

**Decisión (§2.12):** el cierre del periodo pasa a exigir una confirmación explícita, con nota y registro en la bitácora, cuando hay marcas `PENDING` en la ventana del periodo; la lista deja de truncarse en 50 y se muestra el total. La alternativa de bloquear el cierre queda para el dueño (D-1).

---

## 2. Decisión arquitectónica

### 2.1 Vista general

```mermaid
flowchart TD
  subgraph Cliente["/marcar y /kiosk (navegador o PWA)"]
    C1[Cámara + aviso de luz ADR 038] --> C2[Lecturas de ubicación en paralelo a la cámara, hasta 5]
    C2 --> C3[POST /api/punches o /api/kiosk/punch]
  end
  C3 --> G{¿CHECKIN_FLAG_ANTIFRAUD?}
  G -->|apagada| L[Ruta actual v0.5.0 sin cambios]
  G -->|encendida| S[Ajustes efectivos: sucursal o empresa]
  S --> N{¿Aviso de datos vigente y con las categorías activas?}
  N -->|móvil: no| E403[403 ANTIFRAUD_NOTICE_REQUIRED o _DECLINED]
  N -->|quiosco: no, dentro de la gracia| K[Marca sin controles nuevos + ANTIFRAUD_NOTICE_PENDING informativa]
  N -->|sí| X[Exención de vida]
  X --> F[checkFace: liveness = activo y no exento]
  F -->|422 reintento 1 y 2| C1
  F --> H[Huella de la imagen devuelta por el contenedor]
  H --> R[Búsqueda de selfie repetida en la empresa]
  F --> Loc[assessLocation: indicios de ubicación simulada]
  F --> D[deviceRef: cookie de primera parte + HMAC por empresa]
  R --> EV[evaluatePunch + evaluateSignals]
  Loc --> EV
  D --> EV
  K --> EV
  EV --> P[(Punch + antifraud JSON + SelfieFingerprint en una transacción)]
  P --> Resp[201: «Marca registrada» o «Marca registrada, en revisión» + hora]
  P -.después del commit, sin bloquear.-> SN[Aviso de apoyo si hay 3 «no concluyente» en 7 días]
  subgraph Cron["GitHub Actions (workflows existentes)"]
    J1[Cada hora: POST /api/internal/antifraud/scan] --> AL[(AntifraudAlert y AntifraudAlertPunch)]
    J2[Diario 05:30 UTC: POST /api/internal/antifraud/retention] --> RET[Borra alertas vencidas y huellas; caduca teléfonos autorizados]
  end
  AL --> NT[Notification ANTIFRAUD_* a HR y ADMIN]
```

### 2.2 Principios técnicos (invariantes verificables)

1. **I-1 Nunca `REJECTED` automático.** Ninguna función de antifraude produce `REJECTED` ni cambia el estado de una marca ya creada. El único cambio de estado de una marca sigue siendo `runReview` con nota humana [Seguro: es el contrato vigente de `run-review.ts`].
2. **I-2 «No disponible» no es sospecha.** Una señal que no se pudo medir no añade bandera bloqueante (PR-4).
3. **I-3 Las alertas no tocan marcas, nómina, disciplina ni estado laboral.** El barrido y las decisiones sobre alertas solo escriben en sus propias tablas, en `Notification` y en `AuditLog`.
4. **I-4 Instantánea por marca.** El modo, los umbrales y los indicios usados se guardan en la marca (`Punch.antifraud`); cambiar la configuración después no reescribe la evidencia.
5. **I-5 Bandera apagada = v0.5.0.** Con `CHECKIN_FLAG_ANTIFRAUD` apagada, el comportamiento es idéntico al actual, incluida la prueba de vida del ADR 038.

Los tests de §7.3 convierten I-1, I-3 e I-5 en pruebas automáticas.

### 2.3 Configuración por empresa y sucursal (H13, P-4, P-UX-8, P-UX-10, P-UX-11)

- `AntifraudSettings` (1:1 con `Company`). Controles por marca: prueba de vida, ubicación simulada y selfie repetida, cada uno con `enabled` y `mode` (`REVIEW` | `INFORMATIVE`). Alertas: mismo teléfono, hora idéntica, desplazamiento imposible y selfie repetida, con sus umbrales.
- `BranchAntifraudOverride`: solo para los tres controles por marca. Un campo `null` significa «usa el de la empresa».
- **Valores tras el despliegue:** todo `enabled = false`. `mode` por defecto `REVIEW`, de modo que al activar un control queda preseleccionado «Revisión» (P-4 y P-UX-11, aprobados). No hay Wi-Fi, así que P-UX-10 no aplica.
- **Solo ADMIN y SUPER_ADMIN editan; HR solo lee** (P-UX-8, aprobado). Cada guardado exige nota (5-500), usa concurrencia optimista (`version`) y deja en `AuditLog` el antes y el después completos (`antifraud.settings.update`).
- **Efecto inmediato y solo hacia adelante:** se lee en cada marca y no se guarda en caché entre peticiones.
- La prueba de vida no se puede activar sin selfie obligatoria (A7): validación de servidor `LIVENESS_REQUIRES_SELFIE`.

**Prueba de vida existente (ADR 038) al encender la bandera.** Con la bandera encendida, la prueba de vida pasa a depender del ajuste, que arranca apagado. El resultado de la prueba de vida es un «dato nuevo» de la spec §7.1 y exige el aviso H6. Mientras el control esté apagado, la ruta llama al motor con `liveness: false` y la marca guarda `livenessStatus = null`, mostrado como «No aplica (control desactivado)». `EXEMPT` queda reservado para la exención de H5. Esto apaga en desarrollo y staging un comportamiento de la v0.4.0: decisión D-4.

### 2.4 Prueba de vida (H1) y umbrales expuestos al revisor (P-UX-14)

- Sin cambios de captura: óvalo, aviso de luz y 2 reintentos (422 `FACE_CAPTURE_RETRY`) del ADR 038.
- Matriz de resultado con el control activo:

| `livenessStatus` | Modo Revisión | Modo Informativo |
|---|---|---|
| `PASSED` | sin bandera | sin bandera |
| `FAILED` | `LIVENESS_FAILED` → `PENDING` | `LIVENESS_FAILED_INFO` (no cambia estado) |
| `INCONCLUSIVE` | `LIVENESS_INCONCLUSIVE` (informativa en ambos modos, PR-4) | igual |
| `NOT_EVALUATED` con `MATCH` | `LIVENESS_NOT_EVALUATED` → `PENDING` (contrato del ADR 038) | igual |
| `EXEMPT` (exención H5) | sin bandera | sin bandera |

- **P-UX-14 resuelta: sí se exponen valor y umbrales al revisor,** porque H3 exige «valor medido y umbral». El contenedor `checkin-face` añade a la respuesta de `/v1/verify` los umbrales vigentes (`thresholds.padFail`, `thresholds.padPass`, `thresholds.match`). Son configuración, no secretos. Next los copia en `Punch.antifraud.liveness` en el momento de la marca, para que una recalibración posterior no cambie la explicación de marcas antiguas (I-4). Texto para el revisor: «Resultado 0.21 (por debajo de 0.30 se considera sospechoso; desde 0.70, superado)».
  - **Corrección a la UX:** el ejemplo de A2 usa 0.50; los valores reales iniciales son 0.30 y 0.70 y se recalibran antes del lanzamiento (MODELOS.md). El texto se arma siempre desde la instantánea, nunca con números fijos en la interfaz.
  - Los umbrales no se muestran nunca al colaborador ni en el quiosco.
  - El puntaje bruto, el motor y la latencia siguen en «Detalles técnicos» (UX G6).

### 2.5 Ubicación simulada (H4): qué se puede detectar desde un navegador y con qué fiabilidad

**Diagnóstico de viabilidad.**

- [Seguro] La API de geolocalización del navegador (`GeolocationPosition`) solo entrega `latitude`, `longitude`, `accuracy`, `altitude`, `altitudeAccuracy`, `heading`, `speed` y `timestamp`. **No expone si la ubicación viene de un proveedor simulado.** El indicador `isFromMockProvider` / `isMock` de Android solo existe para apps nativas.
- [Seguro] Todo lo que calcula el cliente lo puede falsificar quien modifique las peticiones. Los indicios solo encarecen el fraude para quien usa una app de GPS falso sin conocimientos técnicos.
- [Probable] Una app Android de ubicación simulada configurada con movimiento realista (variación aleatoria, precisión creíble) **no deja ningún indicio** medible desde el navegador.
- [Probable] Sí se detectan con fiabilidad media: la simulación de sensores de las DevTools en un equipo de escritorio, las apps que «teletransportan» entre lecturas y las que informan precisiones irreales.

**Conclusión:** [Seguro] con navegador o PWA, la detección de GPS falso es **débil**. La meta de la spec §9.3 («al menos el 90 % de 50 intentos con simulación») **no se puede prometer** frente a apps Android bien configuradas. [Especulando] Frente a una mezcla de herramientas comunes, el acierto podría quedar entre el 30 % y el 60 %, y solo las pruebas internas darán la cifra. La prueba de presencia fuerte que ya existe es el **QR dinámico de la sucursal** (ADR 012): un QR válido exime de geocerca porque prueba presencia física. Decisión D-2.

**Diseño.** El cliente toma lecturas con `watchPosition` (`enableHighAccuracy: true`, `maximumAge: 0`) **mientras la cámara está abierta**, sin añadir espera: entre 1 y 5 lecturas en una ventana de hasta 10 s. Las envía en `geoSamples` junto con `clientEnv` (`touch`, `coarsePointer`, `uaMobile`). La lectura principal sigue siendo `geo` y la geocerca no cambia. El servidor aplica la función pura `assessLocation()`:

| Código del indicio | Regla | Fuerza | Texto para el revisor |
|---|---|---|---|
| `DESKTOP_CLIENT` | `touch = false`, `coarsePointer = false` y `uaMobile ≠ true` | Media | «La marca se hizo desde un equipo de escritorio, donde la ubicación se puede simular.» |
| `READINGS_JUMP` | Dos lecturas separadas ≤ 10 s cuya distancia supera `accA + accB + 50 m` y exige más de 200 km/h | Media | «La ubicación saltó de forma imposible entre lecturas.» |
| `ACCURACY_IMPLAUSIBLE` | Alguna lectura con `accuracy < 1 m` | Media [Especulando: calibrar] | «La precisión informada no es realista.» |
| `FROZEN_READINGS` | ≥ 3 lecturas en ≥ 2 s con latitud, longitud y precisión idénticas en todos los decimales | Débil (un teléfono quieto puede repetir la lectura en caché) | «Las lecturas de ubicación no variaron nada.» |
| `STALE_FIX` | `timestamp` de la lectura más de 120 s anterior al momento de captura | Débil | «La ubicación enviada era antigua.» |
| `IP_COUNTRY_MISMATCH` | El país de la IP (cabecera de geolocalización de Netlify, ver T-B07) no coincide con el de las coordenadas (caja de RD) | Débil (VPN e itinerancia legítimas) | «La conexión a internet salía de otro país.» |

- **Regla de sospecha:** `SUSPECT` si hay ≥ 1 indicio medio o ≥ 2 débiles. Un indicio débil aislado queda en la evidencia **sin bandera**.
- **Estados:** `PASSED`, `SUSPECT`, `UNAVAILABLE` (sin lecturas, o marca diferida, P-11) y `NOT_APPLICABLE` (quiosco, H4).
- **Banderas:** `LOCATION_SPOOF_SUSPECTED` (Revisión, pasa a `PENDING`) o `LOCATION_SPOOF_SUSPECTED_INFO` (Informativo).
- **Personal de campo:** se evalúa (H4).
- **Sin lecturas de ubicación:** rigen `NO_LOCATION` y la geocerca actual; nunca se trata como ubicación simulada.
- **Minimización:** solo se guardan el estado y los códigos de indicio. Las lecturas adicionales y la IP **no se guardan**. Las coordenadas de la marca ya se guardaban.

### 2.6 Wi-Fi de la sucursal (H7, P-2, P-UX-15): no viable, pasa a Won't

- [Seguro] Ningún navegador (Chrome, Safari, Firefox) expone el nombre de la red (SSID) ni el BSSID del Wi-Fi. `navigator.connection.type` solo existe en Chrome para Android, informa «wifi» sin decir cuál y no existe en Safari de iOS.
- La alternativa de P-2, «comprobar que la marca llega por la conexión a internet de la sucursal» (IP pública), se evaluó y se descarta para esta iteración:
  - [Probable] Los planes de pyme en RD suelen tener IP dinámica, o detrás de CGNAT compartida con otros clientes del proveedor. La IP cambia sin aviso (falsos «fuera de la red») o la comparten terceros (falsos «superado»).
  - [Seguro] Desde el navegador de iOS no se puede distinguir «conectado a otra red» de «con datos móviles». Por PR-4, `WIFI_MISMATCH` casi nunca se podría afirmar, así que el factor solo serviría como prueba positiva.
  - Exigiría guardar IP de sucursal y procesar la IP del colaborador, un dato nuevo, por un beneficio que el QR dinámico ya cubre mejor.
- **Decisión:** H7 pasa a **Won't**, aplicando la regla aprobada en P-2. **Sale del diseño:**
  - bloque «Red Wi-Fi de la sucursal» de A8 (la sección «Antifraude de esta sucursal» se queda solo con el modo propio);
  - fila «Red de la sucursal» de `SignalList` (A2);
  - línea de Wi-Fi del aviso C4;
  - filtro «Fuera de la red de la sucursal» de A1;
  - bandera `WIFI_MISMATCH`;
  - casilla «Wi-Fi fuera de servicio hoy»;
  - fila Wi-Fi de A7;
  - cualquier campo de red en `Branch`.
  
  Queda como idea de backlog «conexión de la sucursal por IP como prueba positiva» (D-3).

### 2.7 Exención por discapacidad (H5) y «parecido conocido» (H1 gemelos)

- `LivenessExemption`: motivo general de lista cerrada (`FACE_CONDITION`, `REDUCED_MOBILITY`, `VISUAL_DISABILITY`, `OTHER`) y nota opcional de 0 a 500 caracteres, sin diagnóstico. Una sola exención activa por colaborador (índice único parcial `WHERE "revokedAt" IS NULL`). Retirarla exige nota de 5 a 500.
- Con exención activa: `checkFace` con `liveness: false`, `livenessStatus = EXEMPT` y ninguna bandera de vida. La selfie, el rostro y las demás señales siguen igual.
- **Visibilidad:** solo HR y ADMIN. En el DTO de revisión, el servidor convierte «Exento» en «No aplica» para SUPERVISOR. No basta con ocultarlo en la interfaz.
- **Bitácora mínima:** `antifraud.exemption.grant` y `antifraud.exemption.revoke` guardan el código de motivo y `hasNote`, **no el texto de la nota**. La nota vive solo en la tabla.
- **Aviso de apoyo (H5):** después del commit de una marca `INCONCLUSIVE`, la ruta cuenta las `INCONCLUSIVE` del colaborador en 7 días, sin exención y con índice `(employeeId, occurredAt)`. Con 3 o más, crea un `AntifraudSupportNotice` `LIVENESS_INCONCLUSIVE_REPEATED`, deduplicado mientras haya uno abierto, y la notificación `ANTIFRAUD_SUPPORT_LIVENESS`. Si ese paso falla, no afecta a la marca y el barrido horario lo recupera. El aviso no es una alerta de fraude y no cuenta en métricas de fraude.
- **Exentos en métricas y alertas:** sus marcas nunca cuentan como «prueba de vida no superada» (H5, A9).
- `LookalikePair`: par recíproco con IDs ordenados y un par activo único. Lo usa el barrido de H8 (§2.11).

### 2.8 Consentimiento versionado (H6, P-8) y quiosco (P-UX-4)

- **Aviso propio, separado del consentimiento biométrico 2026.1.** Constante de servidor `ANTIFRAUD_NOTICE_VERSION = "2027.1"`. Subir la versión biométrica global obligaría a todas las empresas a pedir de nuevo el consentimiento aunque no usen ningún control nuevo.
- **Categorías:** cada control activo aporta una categoría de dato:

| Control activo | Categoría |
|---|---|
| Prueba de vida | `LIVENESS_RESULT` |
| Ubicación simulada | `LOCATION_CHECK` |
| Alerta de mismo teléfono | `DEVICE_REF` |
| Selfie repetida (señal o alerta) | `SELFIE_FINGERPRINT` |
| Hora idéntica o desplazamiento imposible | `PATTERN_ALERTS` |

  Las categorías exigidas son la **unión** de las de la empresa y de todas sus sucursales: el colaborador puede marcar en otra sucursal, y la unión es la opción legalmente más segura.
- **El aviso está vigente** si el último `ConsentRecord` `ACCEPTED` tiene la versión vigente y sus categorías incluyen todas las exigidas. Si un ADMIN activa un control con una categoría nueva, se vuelve a pedir el aviso.
- `ConsentRecord` es de solo inserción y guarda versión, categorías, decisión (`ACCEPTED`, `DECLINED`, `POSTPONED`, `REVOKED`), canal (`MOBILE`, `KIOSK`), `textHash` (SHA-256 del texto exacto mostrado, que arma el servidor) y la fecha. La retención de selfie mostrada en el texto sale de `selfieRetentionDays`.
- **Móvil (spec H6, aprobado):**
  - Sin decisión: 403 `ANTIFRAUD_NOTICE_REQUIRED`, y la interfaz abre C4 antes de la cámara.
  - Con `DECLINED`: 403 `ANTIFRAUD_NOTICE_DECLINED`. La interfaz muestra C5 y HR recibe un aviso (`ANTIFRAUD_NOTICE_DECLINED` y aviso de apoyo `NOTICE_DECLINED`).
  - No se recoge ningún dato nuevo.
- **Quiosco (P-UX-4, resuelta por el architect, con revisión legal):**
  1. Tras un código y PIN válidos, si el aviso no está vigente, el quiosco responde 409 `ANTIFRAUD_NOTICE_PENDING` con la versión corta del texto. La interfaz muestra el aviso a pantalla completa con **Acepto** / **Ahora no**, conservando código y PIN como en el reintento facial.
  2. **Acepto:** `ConsentRecord` `ACCEPTED` con canal `KIOSK` y la marca continúa con todos los controles. La identidad la prueba el mismo código y PIN que valida la marca.
  3. **Ahora no:** `ConsentRecord` `POSTPONED` y la marca **se registra sin los controles nuevos** (vida no evaluada, sin huella), con la bandera informativa `ANTIFRAUD_NOTICE_PENDING`. HR recibe un aviso de apoyo `NOTICE_POSTPONED_KIOSK`, uno por colaborador y versión. Nadie en la fila ve una decisión personal ni un bloqueo.
  4. **Gracia de 7 días** desde el primer `POSTPONED`. Después, el quiosco se comporta como el móvil y devuelve 403 `ANTIFRAUD_NOTICE_DECLINED` con el texto neutro «Coordina con Gestión Humana tu forma de marcar.». Es el mismo patrón que el quiosco ya aplica hoy con `BIOMETRIC_CONSENT_REQUIRED`.
  5. Riesgo aceptado: durante la gracia, quien conozca código y PIN puede saltarse la prueba de vida con «Ahora no». Se mitiga con la ventana acotada, el aviso inmediato a HR y la verificación facial, que sigue activa. Decisión D-5.
- **Retiro (derecho ARCO):** HR o ADMIN registran el retiro (`REVOKED`, nota obligatoria) desde la tarjeta A3. Desde ese momento rige como `DECLINED` y se borran en la misma transacción las `SelfieFingerprint` del colaborador. Los resultados ya guardados en marcas se conservan como evidencia de esas marcas (pendiente de confirmación legal, L4).
- **Marcas diferidas (ADR 040):** una marca capturada sin conexión nunca se bloquea por el aviso al sincronizar. Si el aviso no está vigente en ese momento, se registra sin controles nuevos y con `ANTIFRAUD_NOTICE_PENDING`.

### 2.9 Banderas públicas: lista blanca (P-UX-12, P-UX-1, P-5)

- `publicFlags()` pasa de filtrar por prefijo a una **lista blanca explícita**: `PUBLIC_FLAGS = ["OUT_OF_GEOFENCE", "NO_LOCATION", "QR_INVALID", "CLOCK_SKEW", "FUTURE_TIMESTAMP", "DEFERRED_TOO_OLD"]`. Se mueve de `face-check.ts` a un módulo neutral, `src/lib/punch/public-flags.ts`.
- **Regla P-UX-1 (aprobada):** si la marca tiene **cualquier** bandera bloqueante fuera de la lista blanca, `publicFlags()` devuelve `[]` y el colaborador solo ve «Marca registrada, en revisión».
- Toda bandera desconocida o futura queda oculta por defecto. **Punto de integración con el ADR 040:** si su rótulo «Registrada sin conexión» se muestra al colaborador, el ADR 040 debe añadir su bandera **explícitamente** a `PUBLIC_FLAGS`.
- La respuesta de marcaje ya incluye `occurredAt`; el frontend la usa para «Tu hora quedó guardada: 8:02 a. m.» (C2, K1).
- Historial del portal (C3, P-UX-2 aprobada): la consulta del portal devuelve `reviewNote` **solo** si la marca está `REJECTED`.

### 2.10 Evidencia para el revisor (H3) y aprobación en lote

- **`Punch.antifraud`** (JSON con `schemaVersion: 1`): instantánea por señal con estado, modo, valor, umbrales, códigos de indicio, `matchPunchId`, distancia de Hamming, `exact` y versión del aviso aplicada. Es la única fuente del bloque «Señales de verificación».
- **`SignalView`** (función pura `buildSignalViews(punch, role, ctx)` en `src/lib/antifraud/signal-view.ts`): devuelve, en este orden fijo, **Rostro, Prueba de vida, Ubicación, Teléfono**, cada una con estado (`PASSED`, `SUSPECT`, `UNAVAILABLE`, `NOT_APPLICABLE`, `EXEMPT`), modo, valor, umbral y texto llano. El enmascarado por rol se hace aquí, en el servidor:
  - Supervisor: `EXEMPT` → `NOT_APPLICABLE`.
  - Supervisor: sin `alertIds` ni la etiqueta «En una alerta».
  - Supervisor (P-UX-6, aprobada): la selfie anterior parecida solo se incluye si esa marca está en su alcance; si no, ve el texto «La selfie se parece a otra anterior de la empresa» sin imagen.
- **Fila «Teléfono»:** se calcula al leer: otras personas en el mismo `deviceRef` y día local, si es teléfono compartido autorizado y quién es su titular habitual. No hace falta guardar esto en la marca.
- **Bitácora de la decisión (H3):** `runReview` y `runBulk` añaden `flags` (las banderas de la marca) al `before` de `punch.approve`, `punch.reject` y `punch.change`. **Hoy no se guardan** (§1.2).
- **Prohibición de aprobación en lote (P-UX-5, aprobada):** `INDIVIDUAL_REVIEW_FLAGS = ["FACE_MISMATCH", "LIVENESS_FAILED", "LOCATION_SPOOF_SUSPECTED", "SELFIE_REUSED"]`.
  - Las variantes `_INFO` y los estados «no disponible» o de motor caído sí admiten lote.
  - El DTO de fila expone `bulkEligible`.
  - `runBulk` valida en el servidor: si algún id lleva una de esas banderas, lanza `ReviewError("INDIVIDUAL_REVIEW_REQUIRED")` y revierte toda la transacción. Que llegue un id así solo es posible con una petición manipulada o una vista antigua; la interfaz no ofrece la casilla.
- Etiquetas en `src/lib/ui/punch-labels.ts`: textos de UX §5.1. `LIVENESS_FAILED` pasa a «Posible foto o pantalla (prueba de vida)».
- **P-UX-13 resuelta:** variante de contexto `portal` / `panel` en `src/lib/ui/status-presentation.ts` («En revisión» frente a «Pendiente de aprobación»), con una sola fuente de textos.

### 2.11 Identificador del teléfono (H8, ADR 013 H8), huella de selfie (H11) y alertas de patrones

**Identificador del teléfono sin datos de hardware.**

- Cookie de primera parte `ci_did`: valor aleatorio de 128 bits generado por el servidor.
  - Atributos: `HttpOnly`, `Secure`, `SameSite=Lax`, `Path=/`, `Max-Age` de 400 días (tope de Chrome).
  - Se fija en la respuesta de `/api/punches` y de `GET /api/employee/antifraud-notice` si falta. Si una marca llega sin cookie, el token se crea en esa misma petición y se usa para esa marca.
  - Sobrevive al cierre de sesión: no se borra en el logout.
- En la marca se guarda `Punch.deviceRef = base64url(HMAC-SHA256(DEVICE_REF_SECRET, companyId + ":" + token))` truncado a 22 caracteres. **El token nunca se guarda.** El HMAC por empresa impide cruzar teléfonos entre empresas.
- Se muestra como «Teléfono 4F2A» (primeros 4 caracteres en mayúsculas).
- Sin IMEI, MAC, número de teléfono ni huella de navegador (canvas, WebGL o fuentes): cumple el ADR 013 H8 [Seguro].
- Solo se calcula si la alerta H8 está activa y el aviso cubre `DEVICE_REF`. No aplica en el quiosco.
- **Fiabilidad:**
  - [Seguro] Se rompe al borrar los datos del sitio o en modo incógnito.
  - [Probable] En iOS, la PWA instalada y Safari tienen almacenes de cookies separados, lo que da 2 identificadores para un mismo teléfono (falso negativo, nunca falso positivo).
  - [Probable] Detecta el caso más común: un compañero que inicia sesión con su propio usuario en el teléfono de otro sin borrar nada.

**Huella de la selfie (H11), tratada como dato biométrico.**

- El contenedor `checkin-face` calcula, con `sharp`, una **huella perceptual de 64 bits** (pHash por DCT de la imagen completa reducida a 32×32 en grises) y la devuelve en `/v1/verify` como `imageHash.phash`. Next calcula además `sha256` de los bytes. Si el motor no responde, la señal queda «no disponible» y el job de reintento del ADR 038, al completar, calcula la huella y solo crea alerta (sin cambiar el estado, igual que la Q6 del ADR 038).
- Tabla `SelfieFingerprint` (PK `punchId`): `phash` (bigint), cinco bandas de 13 bits (`band0..band4`, indexadas por empresa), `sha256` y `capturedAt`.
- **Búsqueda síncrona** al marcar, dentro de la empresa, en la ventana de retención:
  - candidatos con alguna banda igual, más `bit_count((phash # $1)::bit(64)) ≤ D`, con `D = 4` inicial (constante de servidor, no por empresa);
  - con 5 bandas y `D ≤ 4`, por el principio del palomar, cualquier par a distancia ≤ 4 comparte al menos una banda, así que la búsqueda es exacta y usa índices [Seguro];
  - `sha256` igual equivale a «idéntica»;
  - presupuesto de 150 ms; si se supera, «no disponible» y el barrido horario la retoma solo para alerta.
- **Resultado:** `SELFIE_REUSED` → `PENDING` en Revisión, o `SELFIE_REUSED_INFO`; la evidencia guarda `matchPunchId`, distancia y `exact`.
- **Riesgo de quiosco** [Probable]: con cámara fija, fondo idéntico y la misma persona en pose parecida, dos capturas legítimas pueden quedar a distancia baja. Si la calibración (T-Q09) supera el 0,5 % de falsos positivos en quiosco, para `source = KIOSK` solo se acepta la coincidencia exacta (`sha256`).
- **Trato de dato biométrico:**
  - tabla aparte con RLS y sin API que la exponga;
  - [Probable] 64 bits de una imagen completa no permiten reconstruir el rostro ni identificar a una persona por sí solos, pero se tratan como biométricos (spec §7.1);
  - se guarda sin cifrar a nivel de columna porque la comparación de Hamming se hace en SQL; queda el cifrado en reposo de Supabase. Decisión D-7;
  - **se borra con la selfie:** la purga diaria borra las huellas con `capturedAt` anterior al corte de `selfieRetentionDays`, aunque la subida de la selfie hubiera fallado; también se borran al retirar el aviso.
- La alerta H11 conserva el porcentaje de parecido (un número, no biométrico) y las referencias a las marcas. Las imágenes se muestran mientras no estén purgadas.

**Alertas de patrones: cuándo y dónde corren en Netlify.**

- **Dónde:** ruta `POST /api/internal/antifraud/scan` (función serverless de Netlify, protegida con `x-cron-secret`). Reanudable, con presupuesto de 7 s y bucle `limitReached`, mismo patrón que la purga.
- **Cuándo:** cada hora, como **paso adicional del job `leave-reminders`** del workflow existente, no como job nuevo:
  - [Seguro] Cada job de GitHub Actions factura al menos 1 minuto. Los dos jobs horarios actuales suman 2 × 720 = 1.440 min/mes. Un tercero llevaría a 2.160, por encima de los 2.000 minutos gratis de un repositorio privado: **gasto > $0, compuerta de Nivel 3**.
  - Como paso del mismo job, el costo adicional es $0.
- **Por qué no en la ruta de marcaje:** H8-H10 cruzan varias personas y días. Hacerlo al marcar añade latencia y escrituras concurrentes al camino crítico, y una espera de hasta una hora es aceptable para una bandeja de Gestión Humana [Probable].
- **Cursor:** `AntifraudSettings.lastScanAt`. Cada ejecución revisa desde `lastScanAt − 2 h` (solape) hasta ahora; la primera vez, como máximo 7 días. La idempotencia la da un índice único parcial `(companyId, type, subjectKey) WHERE status = 'OPEN'`: si ya hay una alerta abierta del mismo sujeto, se le **añaden** las marcas nuevas en lugar de crear otra.

| Alerta | Regla (umbrales por defecto, P-3 aprobada) | `subjectKey` |
|---|---|---|
| H8 Mismo teléfono, varias personas | Marcas `MOBILE` con `deviceRef`, sin autorización vigente de teléfono compartido: ≥ 2 colaboradores distintos en un día local, o ≥ 3 en 7 días. Además, con `LookalikePair(A, B)`: una marca de A desde el teléfono cuyo titular habitual es B (más marcas en 30 días) crea alerta sin umbral | `SHARED_DEVICE:<deviceRef>` |
| H9 Hora idéntica | Mismo colaborador y tipo: misma hora local al segundo en ≥ 4 de sus últimos 5 días con ese tipo de marca (ventana de 14 días). La evidencia incluye `source` y quién cargó las marcas `SUPERVISOR` | `IDENTICAL_TIME:<employeeId>:<type>` |
| H10 Desplazamiento imposible | Marcas consecutivas con coordenadas (el quiosco usa las de su sucursal); se usa `occurredAt`, también en marcas diferidas; `v = max(0, d − accA − accB) / Δt > 150 km/h`. Se descuenta siempre la precisión, lo que es más conservador que la spec. Si falta una ubicación, no se evalúa | `IMPOSSIBLE_TRAVEL:<punchA>:<punchB>` |
| H11 Selfie repetida | Coincidencias registradas en `Punch.antifraud.selfieReuse` o halladas por el barrido | `SELFIE_REUSED:<punchMin>:<punchMax>` |

- El barrido además recupera los avisos de apoyo H5 pendientes y avisa 5 días antes del vencimiento de los teléfonos autorizados (`ANTIFRAUD_SHARED_DEVICE_EXPIRING`).
- **Notificaciones** (ADR 039, recipientes: usuarios HR y ADMIN de la empresa, nunca SUPERVISOR). Tipos nuevos, sin choque con `LEAVE_*` ni con los del ADR 041:
  - `ANTIFRAUD_ALERT_NEW`
  - `ANTIFRAUD_SUPPORT_LIVENESS`
  - `ANTIFRAUD_NOTICE_DECLINED`
  - `ANTIFRAUD_NOTICE_POSTPONED`
  - `ANTIFRAUD_SHARED_DEVICE_EXPIRING`
  
  Los textos son los de UX §5.4, sin «fraude», «sospechoso» ni motivos.

**Retención (P-7, aprobada).**

- Al decidir una alerta se fija `purgeAfter`: confirmada = `decidedAt + 5 años`; descartada = `decidedAt + 12 meses`. Las abiertas no caducan.
- `POST /api/internal/antifraud/retention` (diario, **paso adicional del job `purge`**, costo $0) borra las alertas vencidas (con sus `AntifraudAlertPunch` en cascada) y las huellas fuera de retención, y marca como vencidas las autorizaciones de teléfono.
- **Las descartadas no dejan rastro nominal:** la entrada de bitácora `antifraud.alert.dismiss` guarda solo `alertId`, tipo y decisión, sin nota ni IDs de colaboradores, porque `AuditLog` es de solo inserción y sobreviviría a la alerta. La confirmación sí guarda la nota.
- Exenciones y `LookalikePair`: mientras dure la relación laboral más 5 años (plazo de la marca).
- `ConsentRecord`: el mismo plazo, como prueba del consentimiento.

### 2.12 Cierre de nómina con marcas pendientes (P-12)

- `getPeriodAlerts` devuelve `pendingPunchesCount` como total real (`count`, sin el `take: 50`) y la lista paginada.
- `closePayrollPeriodAction`: si hay marcas `PENDING` en la ventana del periodo, exige `acknowledgePendingPunches = true` y `pendingNote` (5-500). Sin eso devuelve el error «Decide o confirma las N marcas en revisión antes de cerrar».
  - Registra `payroll.close.pending_ack` con el total, los IDs (hasta 500) y la nota.
  - El texto de confirmación dice literalmente: «Las horas de estas marcas no se pagarán en este periodo mientras sigan en revisión. Puedes decidirlas antes de cerrar».
- No cambia ningún cálculo (spec §8). La decisión de marcas tras el cierre queda para la spec pendiente «Nómina: detección de cambios posteriores y recálculo con motivo».

### 2.13 Bandera de funcionalidad

- `ANTIFRAUD` → `CHECKIN_FLAG_ANTIFRAUD` en `src/lib/flags.ts`: apagada en producción y encendida en desarrollo, pruebas y staging. Encenderla en producción es una **compuerta de Nivel 3 del dueño** (patrón del ADR 020 §8.5).
- `FeatureDisabledError` hoy tiene un mensaje de Novedades: se generaliza para que el mensaje dependa de la bandera.
- **Con la bandera apagada:**
  - las rutas `/admin/antifraude`, `/admin/reportes/antifraude` y la pestaña de configuración responden 404;
  - las acciones devuelven `FEATURE_DISABLED`;
  - los crons devuelven `{ enabled: false, limitReached: false }`;
  - `evaluatePunch` y las rutas de marcaje se comportan exactamente como en la v0.5.0 (I-5).
- La lista blanca de `publicFlags` (§2.9) y la etiqueta «En revisión» del portal **no** dependen de la bandera: corrigen una fuga latente (G1) y se activan siempre.

### 2.14 Integración con el ADR 040 (marcaje sin conexión) y el ADR 041

- **`evaluatePunch` cambia de forma aditiva:** `opts` gana `antifraud?: AntifraudSignalsResult` (salida de la función pura `evaluateSignals()` en `src/lib/antifraud/evaluate-signals.ts`). El ADR 040 añade sus propios campos a `opts` o `input` sin tocar estos. Quien integre segundo hace el rebase de `evaluate.ts`, `evaluate.test.ts` y `schema.prisma`.
- **Nombres reservados por este ADR:** banderas `LOCATION_SPOOF_SUSPECTED[_INFO]`, `SELFIE_REUSED[_INFO]` y `ANTIFRAUD_NOTICE_PENDING`; prefijo de notificaciones `ANTIFRAUD_`; modelos `Antifraud*`, `BranchAntifraudOverride`, `ConsentRecord`, `LivenessExemption`, `LookalikePair`, `SelfieFingerprint` y `AuthorizedSharedDevice`; columnas `Punch.deviceRef` y `Punch.antifraud`; ruta `/admin/antifraude`. `FACE_*` y `LIVENESS_*` siguen siendo del ADR 038.
- **Señales en marcas diferidas (P-11):**

| Señal | Marca diferida del quiosco (ADR 040) | Marca diferida del móvil (cola actual) |
|---|---|---|
| Prueba de vida | **Se mide** al sincronizar sobre la selfie guardada (ADR 038 §5.4) | Se mide |
| Ubicación simulada | No aplica (quiosco) | «No disponible» (P-11) |
| Selfie repetida | Se mide | Se mide |
| Teléfono | No aplica | Se mide (la cookie viaja al sincronizar) |
| Aviso no vigente | Sin controles nuevos + `ANTIFRAUD_NOTICE_PENDING`, nunca bloquea | Igual |

- **ADR 041:** la ruta de alertas antifraude es `/admin/antifraude`, para no ocupar `/admin/alertas`, que el ADR 041 puede necesitar (P-UX-16). Las marcas `PENDING` por antifraude cuentan como presencia para las alertas de ausencia: la marca existe aunque esté en revisión [Probable; a confirmar por el ADR 041].

---

## 3. Decisión de stack visual y UI

- **Librería de componentes:** ninguna nueva. Manda `MASTER.md` con los componentes propios de `src/components/ui/` (`Alert`, `Badge`, `Button`, `Dialog`, `SlideDrawer`, `Tabs`, `KpiCard`, `NoteField`, `EmptyState`, `Pagination`, `DenseAvatar`, `NotificationBell`). Introducir FlyonUI, Shadcn o Mantine en una pantalla aislada rompería la coherencia del design system ya certificado; la UX tampoco lo pide.
- **Iconos:** `lucide-react`, con los iconos listados en UX §2. Las filas de Wi-Fi se retiran (`Wifi`/`WifiOff` solo se mantienen para el estado sin conexión que ya existe).
- **Gráficos:** `recharts` (ya instalado) solo para A9, en la tercera entrega, con tabla equivalente.
- **Mapas:** no (P-UX-9 aprobada).
- **Layout shell:** sin cambios. Sidebar existente con el ítem nuevo «Alertas antifraude» (`ShieldCheck`, contador de abiertas, roles HR y ADMIN) en `src/lib/admin/modules.ts`. Topbar con el selector claro u oscuro actual. KPI de A4 en rejilla Bento de 2 columnas en móvil y 4 en escritorio.
- **Diálogo sobre drawer (P-UX-17, resuelta):** se permite apilar. Ambos son `<dialog>` nativos con `showModal()`. [Seguro] La especificación HTML apila varios diálogos modales en la capa superior y Escape cierra solo el de arriba. El foco vuelve al enlace «Abrir revisión».
- **Primitivas nativas Baseline:** `<dialog>`, `<details>` para «Detalles técnicos», `role="switch"` sobre `<button>` y `:focus-visible`, como ya hace el proyecto [HV-FE-001].
- **Dependencias autorizadas:** **ninguna nueva** para `frontend-dev` ni para la app Next. `backend-dev` solo modifica el contenedor `services/face`, sin dependencias nuevas (`sharp` ya está).

---

## 4. Alternativas descartadas

| Alternativa | Por qué se descarta |
|---|---|
| App nativa o MDM para leer `isMock` y el SSID | Won't por la spec (H15, §8). Es la única vía fiable para GPS falso y Wi-Fi, y se documenta como límite |
| Wi-Fi por IP pública de la sucursal | IP dinámica y CGNAT en RD [Probable]; en iOS no se distingue datos móviles de otra red [Seguro]; añade tratamiento de IP. Ver §2.6 |
| Huella de navegador (canvas, WebGL, fuentes) como identificador del teléfono | Invasiva, inestable entre actualizaciones, contraria al ADR 013 H8 y a la minimización de la Ley 172-13 |
| Guardar el vector facial de cada selfie para detectar repetidas | Multiplica los datos biométricos y exigiría descifrar en memoria para comparar; la huella perceptual basta para detectar reutilización de imagen |
| Pasar a `PENDING` una marca ya creada cuando el barrido encuentra una selfie repetida | El colaborador ya vio «registrada»; cambiar el estado después es una consecuencia automática diferida. Fuera de la ruta de marcaje solo se crean alertas |
| Calcular H8-H10 dentro de la ruta de marcaje | Latencia y contención en el camino crítico (+1 s p95 de presupuesto) por un beneficio que no necesita inmediatez |
| Netlify Scheduled Functions para el barrido | Viable y sin costo, pero introduce un segundo mecanismo de programación; el proyecto ya estandarizó GitHub Actions con `x-cron-secret`. Queda como plan B si se mueve el costo de Actions |
| Job nuevo de GitHub Actions para el barrido | Supera los 2.000 min/mes gratuitos: gasto > $0 (Nivel 3). Se usa un paso dentro de un job existente |
| Subir `BIOMETRIC_CONSENT_VERSION` en lugar de un aviso propio | Obligaría a pedir de nuevo el consentimiento a todos, aunque su empresa no active nada |
| Bloquear el quiosco en cuanto se rechaza el aviso (sin gracia) | Expone una decisión personal ante la fila; se elige gracia de 7 días con aviso a HR (D-5) |

---

## 5. Contratos

### 5.1 Datos (migración Prisma aditiva, sin pérdida)

Migración `<timestamp>_antifraud_model` (nombre definitivo al integrar, tras las del ADR 040 y el ADR 041 si llegan antes).

**Enums nuevos:**

- `AntifraudMode`: `REVIEW | INFORMATIVE`
- `AntifraudAlertType`: `SHARED_DEVICE | IDENTICAL_TIME | IMPOSSIBLE_TRAVEL | SELFIE_REUSED`
- `AntifraudAlertStatus`: `OPEN | CONFIRMED | DISMISSED`
- `AntifraudSupportKind`: `LIVENESS_INCONCLUSIVE_REPEATED | NOTICE_DECLINED | NOTICE_POSTPONED_KIOSK`
- `AntifraudSupportStatus`: `OPEN | ATTENDED`
- `ConsentKind`: `ANTIFRAUD_NOTICE`
- `ConsentDecision`: `ACCEPTED | DECLINED | POSTPONED | REVOKED`
- `ConsentChannel`: `MOBILE | KIOSK | PANEL`
- `LivenessExemptionReason`: `FACE_CONDITION | REDUCED_MOBILITY | VISUAL_DISABILITY | OTHER`

**Modelos:**

| Modelo | Campos principales | Índices y restricciones |
|---|---|---|
| `AntifraudSettings` | `companyId` (único), `livenessEnabled` y `livenessMode`, `locationSpoofEnabled` y `locationSpoofMode`, `selfieReuseEnabled` y `selfieReuseMode`, `sharedDeviceAlertEnabled`, `sharedDevicePerDay` (2, rango 2-20), `sharedDevicePerWindow` (3, rango 2-50), `sharedDeviceWindowDays` (7, rango 2-30), `identicalTimeAlertEnabled`, `identicalTimeMinDays` (4), `identicalTimeWindowDays` (5; min ≤ window, rango 3-10), `impossibleTravelAlertEnabled`, `impossibleTravelKmh` (150, rango 60-1000), `selfieReuseAlertEnabled`, `lastScanAt?`, `version`, `updatedById?`, `updatedAt` | Booleanos con valor por defecto `false`; modos con `REVIEW` |
| `BranchAntifraudOverride` | `branchId` (único), `companyId`, `livenessEnabled?`, `livenessMode?`, `locationSpoofEnabled?`, `locationSpoofMode?`, `selfieReuseEnabled?`, `selfieReuseMode?`, `version`, `updatedById?` | `(companyId)` |
| `ConsentRecord` | `id`, `companyId`, `employeeId`, `kind`, `version`, `categories String[]`, `decision`, `channel`, `textHash`, `recordedById?` (`PANEL` = retiro registrado por HR), `note?`, `createdAt` | `(companyId, employeeId, kind, createdAt)`; solo inserción |
| `LivenessExemption` | `id`, `companyId`, `employeeId`, `reason`, `note?` (≤ 500), `grantedById`, `grantedAt`, `revokedById?`, `revokedAt?`, `revokeNote?` | Único parcial `(employeeId) WHERE "revokedAt" IS NULL` (SQL en la migración) |
| `LookalikePair` | `id`, `companyId`, `employeeLowId`, `employeeHighId`, `note?`, `createdById`, `createdAt`, `removedAt?`, `removedById?` | `CHECK (employeeLowId < employeeHighId)`; único parcial del par activo |
| `SelfieFingerprint` | `punchId` (PK, FK `Punch` en cascada), `companyId`, `employeeId`, `source`, `phash BigInt`, `band0..band4 Int`, `sha256 Char(64)`, `capturedAt` | `(companyId, capturedAt)`, `(companyId, bandN)` ×5, `(companyId, sha256)` |
| `AuthorizedSharedDevice` | `id`, `companyId`, `deviceRef`, `label` (3-60), `reason` (5-500), `validUntil` (≤ creación + 90 días, `CHECK`), `createdById`, `createdAt`, `revokedAt?`, `revokedById?`, `revokeNote?` | `(companyId, deviceRef)` |
| `AntifraudAlert` | `id`, `companyId`, `type`, `status`, `subjectKey`, `employeeIds String[]`, `branchIds String[]`, `evidence Json`, `createdAt`, `updatedAt`, `decidedById?`, `decidedAt?`, `decisionNote?`, `purgeAfter?`, `version` | Único parcial `(companyId, type, subjectKey) WHERE status = 'OPEN'`; `(companyId, status, createdAt)`; `(purgeAfter)` |
| `AntifraudAlertPunch` | `alertId`, `punchId`, `employeeId`, `companyId` | PK `(alertId, punchId)`; `(punchId)`; cascada desde la alerta y desde la marca |
| `AntifraudSupportNotice` | `id`, `companyId`, `employeeId`, `kind`, `status`, `subjectKey`, `createdAt`, `attendedById?`, `attendedAt?`, `note?` | Único parcial `(companyId, kind, subjectKey) WHERE status = 'OPEN'` |

- **`Punch` gana dos columnas:** `deviceRef String?` (índice `(companyId, deviceRef, occurredAt)`) y `antifraud Json?`. Ninguna marca existente cambia.
- **RLS:** la misma migración incluye `ALTER TABLE "<Tabla>" ENABLE ROW LEVEL SECURITY;` para las **10 tablas nuevas**, sin `FORCE` ni políticas, que es el patrón de la v0.4.1. `tests/rls-guard.test.ts` las comprueba solo.
- **Ensayo de migración:** fijar `DATABASE_URL` y `DIRECT_URL` (aprendizaje del proyecto). La aplica el dueño.
- **Sin backfill de datos:** los ajustes se crean bajo demanda (`upsert` al leer, con valores por defecto).

Instantánea `Punch.antifraud` (contrato JSON ilustrativo):

```json
{
  "schemaVersion": 1,
  "noticeVersion": "2027.1",
  "liveness": { "status": "SUSPECT", "mode": "REVIEW", "score": 0.21, "padFail": 0.30, "padPass": 0.70 },
  "location": { "status": "SUSPECT", "mode": "REVIEW", "indicators": ["READINGS_JUMP"] },
  "selfieReuse": { "status": "PASSED", "mode": "REVIEW", "matchPunchId": null, "distance": null, "exact": false },
  "device": { "status": "PASSED" }
}
```

Los estados posibles por señal son `PASSED | SUSPECT | UNAVAILABLE | NOT_APPLICABLE | EXEMPT`. Además, `unavailableReason` y `notApplicableReason` toman valores de un catálogo cerrado: `ENGINE_DOWN`, `NO_SAMPLES`, `DEFERRED`, `KIOSK`, `CONTROL_OFF`, `NOTICE_PENDING`, `TIMEOUT`.

### 5.2 Servicio interno `checkin-face` (versión 1.1.0, aditivo)

`POST /v1/verify`, respuesta 200, campos nuevos opcionales. La validación zod de `selfhosted.ts` los acepta como opcionales; sin ellos, la huella y los umbrales quedan «no disponible»:

```json
{
  "imageHash": { "type": "object", "required": ["phash"], "properties": { "phash": { "type": "string", "pattern": "^[0-9a-f]{16}$" } } },
  "thresholds": { "type": "object", "required": ["padFail", "padPass", "match"],
    "properties": { "padFail": { "type": "number" }, "padPass": { "type": "number" }, "match": { "type": "number" } } }
}
```

- `imageHash` se devuelve siempre que la imagen se pudo decodificar, también con `NO_FACE`.
- Con `liveness: false`, la respuesta trae `livenessStatus: "EXEMPT"`, como hoy.

### 5.3 Rutas HTTP

**`POST /api/punches`** (modificada). Cuerpo actual más:

```json
{
  "geoSamples": { "type": "array", "maxItems": 5, "items": { "type": "object", "required": ["lat", "lng", "accuracyM", "ts"],
    "properties": { "lat": { "type": "number", "minimum": -90, "maximum": 90 }, "lng": { "type": "number", "minimum": -180, "maximum": 180 },
      "accuracyM": { "type": "number", "minimum": 0, "maximum": 100000 }, "ts": { "type": "integer" },
      "capturedAt": { "type": "integer" } }, "additionalProperties": false } },
  "clientEnv": { "type": "object", "properties": { "touch": { "type": "boolean" }, "coarsePointer": { "type": "boolean" },
    "uaMobile": { "type": ["boolean", "null"] } }, "additionalProperties": false }
}
```

| Respuesta | Cuerpo |
|---|---|
| 201 / 200 (idempotente) | Igual que hoy: `{ id, status, flags: PUBLIC_FLAGS filtradas, occurredAt, review }` |
| 403 `ANTIFRAUD_NOTICE_REQUIRED` | `{ error, message: "Antes de marcar, lee y acepta el aviso de datos.", noticeVersion }` |
| 403 `ANTIFRAUD_NOTICE_DECLINED` | `{ error, message: "Coordina con Gestión Humana tu forma de marcar." }` |
| 422 `FACE_CAPTURE_RETRY` | Sin cambios (ADR 038) |
| 400, 401, 403 actuales | Sin cambios |

Cabecera `Set-Cookie: ci_did=...` solo si faltaba la cookie y la alerta H8 está activa.

**`POST /api/kiosk/punch`** (modificada). Cuerpo actual más `noticeDecision?: "ACCEPT" | "POSTPONE"` y `noticeVersion?: string`.

| Respuesta | Cuerpo |
|---|---|
| 409 `ANTIFRAUD_NOTICE_PENDING` | `{ error, notice: { version, categories[], shortText, selfieRetentionDays } }`; se devuelve tras validar código y PIN, sin crear la marca |
| 403 `ANTIFRAUD_NOTICE_DECLINED` | Gracia vencida o retiro: `{ error, message: "Coordina con Gestión Humana tu forma de marcar." }` |
| 400 `NOTICE_VERSION_STALE` | La versión enviada no es la vigente; el quiosco vuelve a pedir el aviso |
| 201 | Sin cambios en la forma; `flags` filtradas por la lista blanca |

**`GET /api/employee/antifraud-notice`** (sesión `EMPLOYEE`):

```json
{ "required": true, "status": "PENDING | ACCEPTED | DECLINED | POSTPONED",
  "version": "2027.1", "categories": ["LIVENESS_RESULT", "LOCATION_CHECK"], "selfieRetentionDays": 90,
  "text": "texto completo armado por el servidor", "decidedAt": "ISO-8601 | null", "hrNotifiedAt": "ISO-8601 | null" }
```

Errores: 401 sin sesión; 404 `FEATURE_DISABLED`.

**`POST /api/employee/antifraud-notice`** (sesión `EMPLOYEE`).

- Request: `{ "decision": "ACCEPT" | "DECLINE", "version": "2027.1" }` (zod, sin campos extra).
- 200: `{ "decision": "ACCEPTED" | "DECLINED", "recordedAt": "ISO-8601" }`.
- Errores: 400 `NOTICE_VERSION_STALE`, 400 `INVALID_INPUT`, 401, 404 `FEATURE_DISABLED`.
- `textHash` lo calcula el servidor sobre el texto que él mismo armó; el cliente no lo envía.

**`POST /api/internal/antifraud/scan`** y **`POST /api/internal/antifraud/retention`**: cabecera `x-cron-secret` (`cronAuthorized`).

- 200: `{ "enabled": true, "companies": 3, "alertsCreated": 1, "alertsUpdated": 2, "supportCreated": 0, "limitReached": false }`. Retención: `{ "enabled": true, "alertsDeleted": 0, "fingerprintsDeleted": 120, "devicesExpired": 1, "limitReached": false }`.
- 401 `UNAUTHORIZED`; 500 `SCAN_FAILED` o `RETENTION_FAILED`, sin detalles.

**`GET /api/admin/antifraude/evidencia/[punchId]/pdf`** (P-UX-7 aprobada, HR o ADMIN): PDF de una página (PDFKit) con las señales y la selfie del propio colaborador, sin foto de registro ni datos de terceros.

- 200 `application/pdf` con `Cache-Control: no-store`.
- 403 por rol, 404 si la marca es de otra empresa (sin revelar existencia), 410 `SELFIE_PURGED` (el PDF sale con el texto de purga).
- Bitácora `antifraud.evidence.export`.

### 5.4 Acciones de servidor del panel

Todas validan con zod, leen el rol en la base (patrón de `reviewScope`) y devuelven `{ ok } | { error, code, fieldErrors? }`.

| Acción | Roles | Entrada | Códigos de error |
|---|---|---|---|
| `saveAntifraudSettings` | ADMIN, SUPER_ADMIN | ajustes completos, `expectedVersion`, `note` 5-500 | `FORBIDDEN`, `STALE`, `OUT_OF_RANGE`, `LIVENESS_REQUIRES_SELFIE`, `FEATURE_DISABLED` |
| `saveBranchAntifraudOverride` | ADMIN, SUPER_ADMIN | `branchId`, `useCompany` o campos, `expectedVersion`, `note` | además `NOT_FOUND` |
| `decideAntifraudAlert` | HR, ADMIN, SUPER_ADMIN | `alertId`, `decision: CONFIRM \| DISMISS`, `note` 5-500, `expectedVersion` | `ALERT_ALREADY_DECIDED` (con quién y cuándo), `NOT_FOUND`, `FORBIDDEN` |
| `authorizeSharedDevice` / `renewSharedDevice` / `revokeSharedDevice` | HR, ADMIN | `deviceRef` o `id`, `label`, `validUntil` (≤ hoy + 90 días), `reason` | `MAX_90_DAYS`, `NOT_FOUND` |
| `grantLivenessExemption` / `revokeLivenessExemption` | HR, ADMIN | `employeeId`, `reason`, `note?`; retirar: `note` 5-500 | `ALREADY_EXEMPT`, `EMPLOYEE_INACTIVE`, `STALE` |
| `addLookalikePair` / `removeLookalikePair` | HR, ADMIN | `employeeId`, `otherEmployeeId`, `note?` | `SAME_EMPLOYEE`, `PAIR_EXISTS`, `NOT_FOUND` |
| `attendSupportNotice` | HR, ADMIN | `noticeId`, `note` 5-500 | `ALREADY_ATTENDED` |
| `revokeAntifraudNotice` | HR, ADMIN | `employeeId`, `note` 5-500 | `NOT_ACCEPTED` |
| `closePayrollPeriodAction` (modificada) | los de hoy | además `acknowledgePendingPunches`, `pendingNote` | `PENDING_PUNCHES_UNACKNOWLEDGED` |
| `approvePunches` (lote, modificada) | los de hoy | sin cambios | además `INDIVIDUAL_REVIEW_REQUIRED` |

**Consultas (lectura en el servidor):**

- `listAntifraudAlerts({ tab, type?, branchId?, q?, from?, to?, page })`.
- `getAntifraudAlert(id)`.
- `listSupportNotices`.
- `listSharedDevices`.
- `getAntifraudSettings`.
- `getEmployeeVerificationCard(employeeId)` (A3).
- Ampliación de `review-queries.ts` con `signals: SignalView[]`, `bulkEligible`, `alertIds` (solo HR y ADMIN) y `purgedAt`.

### 5.5 Rutas de interfaz (P-UX-16 resuelta)

- `/admin/antifraude`: pestañas Abiertas, Confirmadas, Descartadas, Avisos de apoyo y Teléfonos autorizados. Ítem de sidebar «Alertas antifraude».
- `/admin/configuracion?tab=antifraude`: pestaña A7.
- `/admin/sucursales`: sección A8, sin Wi-Fi.
- `/admin/reportes/antifraude`: A9, en la tercera entrega.
- `/admin/empleados/[id]`: tarjeta A3 en la pestaña Datos.

---

## 6. Seguridad y privacidad

### 6.1 Permisos por rol (P-6)

| Acción | EMPLOYEE | SUPERVISOR | HR | ADMIN / SUPER_ADMIN |
|---|---|---|---|---|
| Ver y aceptar su aviso | Sí | — | — | — |
| Revisar marcas con señales (A1, A2) | — | Sí, en su sucursal, con enmascarado | Sí | Sí |
| Ver «Exento», «En una alerta», selfie de otra sucursal | — | No | Sí | Sí |
| Bandeja de alertas y avisos de apoyo (A4, A5) | — | No (403) | Sí | Sí |
| Teléfonos autorizados, exenciones, parecido conocido, retiro del aviso | — | No | Sí | Sí |
| Evidencia en PDF por derecho de acceso | — | No | Sí | Sí |
| Editar configuración antifraude (A7, A8) | — | No | Solo lectura | Sí |
| Reporte mensual (A9) | — | No | Sí | Sí |
| Confirmar el cierre de nómina con pendientes | — | — | según `requireManager()` actual | según `requireManager()` actual |

El rol se lee siempre en la base (el JWT dura 12 h). Ocultar algo en la interfaz no sustituye la comprobación en el servidor.

### 6.2 Medidas

- **Validación de entrada:**
  - zod estricto en `geoSamples` (máximo 5, rangos), `clientEnv` (solo booleanos), decisiones y notas (5-500, texto plano, se escapa al renderizar y al generar el PDF);
  - umbrales con rangos de servidor;
  - `validUntil` con tope de 90 días también como `CHECK` en la base.
- **Multiempresa:** toda consulta filtra por `companyId`; RLS en las 10 tablas; `deviceRef` con HMAC por empresa.
- **Secretos:**
  - nuevo `DEVICE_REF_SECRET` (≥ 32 bytes aleatorios) en Netlify (production y staging) y en `.env.example` sin valor;
  - el guard de arranque falla en producción si falta y la bandera está encendida;
  - no se reutiliza `SESSION_SECRET`;
  - `CRON_SECRET` sin cambios.
- **Cookie `ci_did`:** `HttpOnly`, `Secure`, `SameSite=Lax`. El token no se registra en logs ni en la base.
- **Minimización (Ley 172-13):**
  - no se guardan las lecturas extra de ubicación, la IP, el país de la IP, la lista de redes ni el token del teléfono;
  - la huella de la selfie se borra con la selfie;
  - las alertas descartadas se borran a los 12 meses y no dejan nota en la bitácora;
  - las exenciones no guardan diagnóstico.
- **Bitácora (`AuditLog`):**
  - `antifraud.settings.update`
  - `antifraud.branch_override.update`
  - `antifraud.alert.confirm`
  - `antifraud.alert.dismiss` (mínima)
  - `antifraud.exemption.grant` y `antifraud.exemption.revoke` (sin nota)
  - `antifraud.lookalike.add` y `antifraud.lookalike.remove`
  - `antifraud.shared_device.authorize`, `.renew` y `.revoke`
  - `antifraud.notice.accept`, `.decline`, `.postpone` y `.revoke`
  - `antifraud.support.attend`
  - `antifraud.evidence.export`
  - `payroll.close.pending_ack`
  - `punch.*` con `flags` en `before`
- **Mensajes al colaborador:** nunca «fraude», «sospechoso», «suplantación» ni el motivo (P-5).
- **Gobernanza:** sin gasto nuevo si el barrido y la retención van como pasos de jobs existentes. Encender la bandera en producción y crear el secreto son acciones del dueño (Nivel 3).

---

## 7. Plan de implementación

**Entregas.**

| Entrega | Contenido | Versión |
|---|---|---|
| E1 (Must) | H1-H6, lista blanca de banderas, revisión con evidencia, prohibición de lote, gate de cierre P-12, configuración de los tres controles por marca | Siguiente versión menor (por ejemplo 0.6.0 si es la primera entre 040, 041 y 042) |
| E2 (Should) | Identificador del teléfono, selfie repetida (señal y alerta), barrido H8-H11, bandeja, teléfonos autorizados, parecido conocido, retención | Siguiente versión menor |
| E3 (Could) | Reporte H14 | Siguiente versión menor |

Orden de despliegue: BD → backend → frontend.

### 7.1 `backend-dev` (incluye contenedor, CI y workflows)

| # | Tarea | Entrega |
|---|---|---|
| B-01 | Bandera `ANTIFRAUD` en `src/lib/flags.ts` + `FeatureDisabledError` con mensaje por bandera; `DEVICE_REF_SECRET` en `.env.example` y en el guard de arranque | E1 |
| B-02 | Migración `antifraud_model`: enums, 10 tablas, columnas de `Punch`, índices únicos parciales y `CHECK` por SQL, `ENABLE ROW LEVEL SECURITY` ×10; ensayo con `DATABASE_URL` y `DIRECT_URL` (sin aplicar) | E1 (tablas de E2 incluidas para una sola migración) |
| B-03 | `src/lib/punch/public-flags.ts`: lista blanca + regla P-UX-1; sustituir los usos en ambas rutas; eliminar `INTERNAL_FLAG` | E1 |
| B-04 | `src/lib/antifraud/settings.ts`: lectura efectiva sucursal/empresa, `upsert` con valores por defecto, categorías del aviso | E1 |
| B-05 | `src/lib/antifraud/notice.ts`: texto versionado armado en el servidor, `textHash`, vigencia por versión y categorías, gracia de quiosco de 7 días; rutas `GET/POST /api/employee/antifraud-notice` | E1 |
| B-06 | Contenedor `services/face` 1.1.0: `imageHash.phash` (sharp, DCT 32×32) y `thresholds` en `/v1/verify`; tests del servicio; `selfhosted.ts` acepta los campos opcionales | E1 (umbrales) / E2 (huella) |
| B-07 | `src/lib/antifraud/location.ts`: `assessLocation()` puro con el catálogo de §2.5; verificar en staging qué cabecera de geolocalización entrega Netlify (`x-nf-geo` [Probable]) y, si no existe, `IP_COUNTRY_MISMATCH` queda «no disponible» | E1 |
| B-08 | `src/lib/antifraud/evaluate-signals.ts` + ampliación aditiva de `evaluatePunch` (`opts.antifraud`); banderas `_INFO` en `INFORMATIONAL_FLAGS`; `ANTIFRAUD_NOTICE_PENDING` informativa | E1 |
| B-09 | Rutas `/api/punches` y `/api/kiosk/punch`: bandera, aviso (403/409), exención, `liveness` según ajuste, `geoSamples`/`clientEnv`, instantánea `Punch.antifraud`, aviso de apoyo tras el commit | E1 |
| B-10 | `LivenessExemption`: acciones de concesión y retiro + `getEmployeeVerificationCard` | E1 |
| B-11 | Revisión: `buildSignalViews` con enmascarado por rol, `bulkEligible`, `INDIVIDUAL_REVIEW_REQUIRED` en `runBulk`, `flags` en la bitácora de `runReview`/`runBulk`; portal: `reviewNote` solo si `REJECTED` | E1 |
| B-12 | Nómina P-12: total real de pendientes en `getPeriodAlerts` y gate `acknowledgePendingPunches` + `payroll.close.pending_ack` | E1 |
| B-13 | `saveAntifraudSettings` y `saveBranchAntifraudOverride` (concurrencia optimista, bitácora con antes y después) | E1 |
| B-14 | Cookie `ci_did` + `deviceRef` con HMAC por empresa en `/api/punches` | E2 |
| B-15 | `SelfieFingerprint`: bandas, búsqueda síncrona con presupuesto de 150 ms, `SELFIE_REUSED`; integración con el job de reintento del ADR 038 (huella y alerta sin cambio de estado) | E2 |
| B-16 | `/api/internal/antifraud/scan`: H8-H11, avisos de apoyo, aviso de vencimiento, cursor, `subjectKey`, presupuesto de 7 s; notificaciones `ANTIFRAUD_*` (catálogo y textos) | E2 |
| B-17 | `/api/internal/antifraud/retention` + borrado de huellas en la purga y en el retiro del aviso | E2 |
| B-18 | Workflow `.github/workflows/biometrics-jobs.yml`: **pasos** nuevos dentro de `leave-reminders` (scan, con bucle `limitReached`) y de `purge` (retention); sin jobs nuevos | E2 |
| B-19 | Acciones de alertas, teléfonos autorizados, parecido conocido, avisos de apoyo y retiro del aviso; consultas de A4, A5 y A6 | E2 |
| B-20 | `GET /api/admin/antifraude/evidencia/[punchId]/pdf` (PDFKit) | E2 |
| B-21 | Consultas agregadas del reporte H14 | E3 |

### 7.2 `frontend-dev`

| # | Tarea | Entrega |
|---|---|---|
| F-01 | `/marcar`: lecturas de ubicación con `watchPosition` en paralelo a la cámara (sin espera extra), `clientEnv`, texto de ayuda C1 y foco en **Tomar foto** al reintentar | E1 |
| F-02 | C2: «Marca registrada, en revisión. Tu hora quedó guardada: h:mm a. m.» con la hora del servidor; sin motivos si el servidor no los envía | E1 |
| F-03 | C3: badge «En revisión» con variante `portal` en `status-presentation.ts`, `text-xs` mínimo y tokens de `tones.ts`; nota solo si fue rechazada; enlace de derecho de acceso | E1 |
| F-04 | C4 y C5: diálogo del aviso (patrón `biometric-consent-dialog.tsx`), hoja de confirmación al no aceptar, pausa del pad con texto visible, estados de error | E1 |
| F-05 | K1: pantalla del aviso en el quiosco tras el 409 (Acepto / Ahora no, conservando código y PIN, `text-lg`), nota «Tu hora quedó guardada.» | E1 |
| F-06 | A2: `SignalList` (4 filas, sin Wi-Fi), «Detalles técnicos» en `<details>`, títulos y etiquetas de la UX, selfie purgada con fecha, chips nuevos ≥ 44 px, texto de pie | E1 |
| F-07 | A1: filtro «Señales» (sin Wi-Fi), badge «Ubicación posiblemente no fiable», casilla de lote oculta con `aria-label` si `bulkEligible = false` | E1 |
| F-08 | A3: tarjeta «Verificación facial» (aviso, exención, diálogo de exención y de retiro) | E1 |
| F-09 | A7: pestaña Antifraude (interruptores `role="switch"` con «Sí/No», `radiogroup` de modo con «Revisión» preseleccionado al activar, umbrales, resumen de cambios, nota, aviso de colaboradores pendientes, solo lectura para HR) | E1 (controles por marca) / E2 (alertas) |
| F-10 | A8: «Antifraude de esta sucursal» (usar la de la empresa o personalizar), sin bloque Wi-Fi | E1 |
| F-11 | Nómina: diálogo de cierre con confirmación de pendientes, total y nota | E1 |
| F-12 | A4 y A5: `/admin/antifraude`, KPI, pestañas, tabla y tarjetas, drawer por tipo, diálogo de revisión apilado, decisión con nota, anuncios y foco | E2 |
| F-13 | A6: teléfonos autorizados; «parecido conocido» en A3; «Preparar evidencia» con descarga del PDF | E2 |
| F-14 | Sidebar «Alertas antifraude» (HR y ADMIN, contador) y `NotificationBell` con los tipos `ANTIFRAUD_*` | E2 |
| F-15 | A9: reporte con `recharts` y tabla equivalente | E3 |

Accesibilidad WCAG 2.1 AA según la checklist de UX §8 en todas las pantallas: contraste, estado nunca solo por color, objetivos de 44 px, teclado, `role="status"` y `role="alert"`, zoom al 200 % y 360 px.

### 7.3 `qa-engineer`: plan de pruebas

**Invariante de no penalización (verificable por test):**

| ID | Tipo | Comprueba |
|---|---|---|
| T-INV-1 | Propiedad (vitest, combinatoria exhaustiva de estados de señal × modo × origen × diferida) | `evaluatePunch` nunca devuelve `REJECTED`; una señal `UNAVAILABLE` o `NOT_APPLICABLE` nunca añade bandera bloqueante; en modo `INFORMATIVE` el estado es igual al de referencia sin la señal |
| T-INV-2 | Estático (patrón de `tests/qa-3a-architecture.test.ts`) | Los archivos de `src/lib/antifraud/**`, `src/app/api/internal/antifraud/**` y `src/app/admin/antifraude/**` no contienen `punch.update`, `payrollAdjustment`, `payrollItem`, `disciplinaryNotice`, `terminationNovedad` ni `employee.update`; ningún módulo fuera de `run-review.ts` escribe `status: "REJECTED"` en `Punch` |
| T-INV-3 | Integración (BD de prueba) | `decideAntifraudAlert` CONFIRM y DISMISS: estados, `reviewedAt` y notas de las marcas implicadas idénticos antes y después; 0 filas nuevas en `PayrollAdjustment`, `DisciplinaryNotice` y `TerminationNovedad` |
| T-INV-4 | Integración | Una ejecución completa de `scan` y `retention` no cambia ningún `Punch.status` (instantánea antes y después) |
| T-INV-5 | Estático | `payroll-engine`, `src/lib/payroll/**` y el motor disciplinario no importan `src/lib/antifraud/**` |
| T-INV-6 | Regresión | Con la bandera apagada, `evaluate.test.ts` y las pruebas de rutas de la v0.5.0 pasan sin cambios (I-5) |

**Funcionales y de seguridad:**

| ID | Comprueba |
|---|---|
| T-Q01 | `publicFlags`: lista blanca; una bandera inventada queda oculta; con `LOCATION_SPOOF_SUSPECTED` + `OUT_OF_GEOFENCE` devuelve `[]`; con solo `OUT_OF_GEOFENCE` la muestra; misma salida en móvil y quiosco |
| T-Q02 | `assessLocation`: un caso por indicio, combinaciones (1 medio = sospecha; 1 débil = no; 2 débiles = sí), sin lecturas → `UNAVAILABLE`, diferida → `UNAVAILABLE`, quiosco → `NOT_APPLICABLE`, personal de campo evaluado |
| T-Q03 | Aviso: vigencia por versión y categorías (subconjunto o superconjunto), activar un control nuevo exige otra vez el aviso, 403 en móvil, 409 → ACCEPT/POSTPONE en quiosco, gracia de 7 días con reloj fijo, retiro borra huellas, `textHash` estable |
| T-Q04 | Exención: `EXEMPT` sin bandera; enmascarado `NOT_APPLICABLE` para SUPERVISOR en el DTO; la bitácora no contiene la nota |
| T-Q05 | Lote: `INDIVIDUAL_REVIEW_REQUIRED` revierte toda la transacción; `_INFO` y motor caído sí admiten lote; la bitácora incluye `flags` |
| T-Q06 | P-12: el cierre sin confirmación con pendientes falla; con confirmación registra `payroll.close.pending_ack`; total real > 50; ningún importe cambia (instantánea de `PayrollItem`) |
| T-Q07 | Huella: banda y palomar (propiedad: todo par con Hamming ≤ 4 comparte una banda); exacta por `sha256`; presupuesto agotado → `UNAVAILABLE`; purga y retención borran huellas por fecha también sin `selfieKey` |
| T-Q08 | Barrido: H8 (umbrales 2/día y 3/7 días; quiosco excluido; autorizado excluido; caducidad de 90 días; parecido conocido), H9 (07:58-08:01 no alerta; 4 de 5 al segundo sí; origen SUPERVISOR en la evidencia), H10 (descuento de precisión; quiosco con coordenadas de sucursal; sin ubicación no evalúa), idempotencia con solape de 2 h, `limitReached` |
| T-Q09 | Calibración interna con voluntarios con consentimiento, antes de activar en clientes: 200 ataques de vida (100 impresos y 100 en pantalla); ubicación simulada con DevTools, 2 apps Android de GPS falso con y sin variación, y lecturas reales quietas y en movimiento; falsos positivos de selfie repetida en pares legítimos de quiosco y de móvil (meta ≤ 0,5 %). Se publica la tabla real de acierto por herramienta (D-2) |
| T-Q10 | Rendimiento: marcaje con todos los controles activos ≤ +1 s p95 frente a la v0.5.0 y confirmación < 4 s; búsqueda de huella < 150 ms p95 con 200.000 filas por empresa (seed de rendimiento) |
| T-Q11 | Roles: SUPERVISOR recibe 403 en `/admin/antifraude`, en las acciones de alertas y en el PDF; HR solo lectura en A7; aislamiento entre empresas en todas las consultas nuevas |
| T-Q12 | RLS: `tests/rls-guard.test.ts` en verde con las 10 tablas |
| T-Q13 | Cookie y `deviceRef`: atributos, HMAC distinto por empresa, el token nunca aparece en la base ni en los logs |
| T-Q14 | Interfaz (Testing Library): `SignalList` con 5 estados y textos llanos, ningún texto acusatorio en el portal ni en el quiosco, casilla de lote oculta, C4/C5/K1, A4 y A5 con conflicto concurrente, foco y anuncios |
| T-Q15 | Accesibilidad (checklist UX §8) y `npx modern-web-guidance@latest legacy-scan .` sobre los componentes nuevos |
| T-Q16 | Documentación: README (versión, cambio, bandera, secreto nuevo) y JSDoc de `assessLocation`, `evaluateSignals`, `buildSignalViews` y `publicFlags` |

Responsable de T-INV-*, T-Q01 a T-Q16, README y documentación de funciones: `qa-engineer`. Las pruebas unitarias de cada módulo las escribe `backend-dev` o `frontend-dev` con su tarea.

---

## 8. Riesgos y consecuencias

| Riesgo o consecuencia | Certeza | Mitigación |
|---|---|---|
| La detección de GPS falso es débil; puede dar falsa sensación de seguridad | [Seguro] | Texto honesto en material comercial; meta §9.3 recalibrada (D-2); QR dinámico como prueba fuerte; H10 como red de seguridad |
| Falsos positivos de ubicación (`FROZEN_READINGS` con teléfono quieto) | [Probable] | Indicio débil que nunca marca solo; calibración T-Q09 antes de activar |
| Falsos positivos de selfie repetida en quioscos de cámara fija | [Probable] | D = 4 inicial y solo coincidencia exacta en quiosco si la calibración lo exige |
| El identificador del teléfono se evade con incógnito o borrando datos | [Seguro] | Se declara como límite; detecta el caso común; nunca es evidencia única |
| Más marcas `PENDING` con riesgo de horas no pagadas al cerrar | [Seguro] | Gate P-12 con confirmación y bitácora; bandeja con antigüedad; D-1 |
| Gracia de quiosco permite saltarse la vida durante 7 días con PIN ajeno | [Probable] | Aviso inmediato a HR; verificación facial activa; ventana acotada (D-5) |
| Apagar la prueba de vida del ADR 038 al encender la bandera | [Seguro] | El motor aún no está en producción [Probable]; se activa con el aviso aceptado (D-4) |
| Conflictos de integración con el ADR 040 en `evaluate.ts` y `schema.prisma` | [Probable] | Ampliación aditiva por `opts`, nombres reservados (§2.14), rebase explícito |
| Costo de GitHub Actions si alguien crea un job nuevo | [Seguro] | Pasos dentro de jobs existentes; job nuevo = compuerta de Nivel 3 |
| Cabecera de geolocalización de Netlify no garantizada | [Probable] | `IP_COUNTRY_MISMATCH` queda «no disponible» (B-07) |
| Retraso de hasta 1 h en alertas | [Seguro] | Aceptable para la bandeja de HR; H5 se dispara en línea |
| Positivo: evidencia explicable con instantánea por marca, fuga G1 cerrada para siempre, decisiones trazables con banderas, nómina sin pérdidas silenciosas | [Seguro] | — |

**Revisión legal pendiente (abogado colegiado, junto con L10 del ADR 038):**

- **L1:** texto del aviso 2027.1 (C4 y versión corta del quiosco).
- **L2:** validez de la aceptación en quiosco con código y PIN, y de la gracia «Ahora no».
- **L3:** huella perceptual como dato biométrico guardada sin cifrar a nivel de columna.
- **L4:** conservar los resultados ya registrados tras el retiro del aviso.
- **L5:** plazos de 5 años y 12 meses de las alertas.
- **L6:** base legal del bloqueo móvil ante el rechazo (igual que el consentimiento biométrico actual).

---

## 9. Decisiones que necesitan al dueño

| # | Decisión | Recomendación del architect |
|---|---|---|
| D-1 | P-12: ¿cerrar el periodo con marcas en revisión exige confirmación con nota (blando) o se bloquea hasta decidirlas todas (duro)? | **Blando**: confirmación con nota y bitácora. El bloqueo duro puede retrasar el pago de toda la plantilla, que también perjudica al colaborador |
| D-2 | H4: ¿aceptas que la detección de GPS falso desde el navegador es débil y que la meta §9.3 se sustituya por «acierto medido y publicado por herramienta» más ≤ 1 % de falsos positivos? | **Sí**. Además, abrir en backlog «exigir QR dinámico por sucursal» como prueba de presencia fuerte |
| D-3 | H7 Wi-Fi: pasa a Won't por P-2. ¿Se registra en backlog «conexión de la sucursal por IP como prueba positiva»? | **Sí, como Could futuro**, sin compromiso |
| D-4 | Al encender la bandera en un entorno, la prueba de vida del ADR 038 queda apagada hasta que un ADMIN la active y el colaborador acepte el aviso | **Sí** (coherente con P-UX-11; el motor aún no está en producción) |
| D-5 | Quiosco (P-UX-4): aviso tras código y PIN con Acepto / Ahora no, gracia de 7 días registrando la marca sin controles nuevos y luego bloqueo como en el móvil | **Sí**, sujeto a L2 |
| D-6 | Nuevo secreto `DEVICE_REF_SECRET` en Netlify (production y staging) antes de la E2 | Crearlo tú; no tiene costo |
| D-7 | Huella perceptual de la selfie guardada sin cifrar a nivel de columna (tabla aislada con RLS, borrada con la selfie) para poder compararla | **Sí**, sujeto a L3 |
| D-8 | Entregas E1 (Must) → E2 (Should) → E3 (Could), con encendido de la bandera en producción como compuerta tuya | **Sí** |
| D-9 | Alertas descartadas sin nota ni personas en la bitácora inmutable | **Sí** (cumple P-7 sin dejar rastro nominal) |

---

**Estado:** propuesto, pendiente de aprobación del dueño. Handoff a `backend-dev` (B-01 a B-21), `frontend-dev` (F-01 a F-15) y `qa-engineer` (T-INV-1 a T-INV-6, T-Q01 a T-Q16) tras la aprobación.

## Adenda legal (2026-12-10)

Respuestas del cuaderno legal y su efecto en este ADR: [[GeboArt.Dev/Proyectos/CheckIn/Legal/Legal - consulta-cuaderno-adr-040-042]] (sección «Consecuencias para el proyecto»). Pendiente de validación por el abogado; manda sobre lo anterior cuando la contradiga.

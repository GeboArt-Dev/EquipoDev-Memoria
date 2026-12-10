---
tags: [CheckIn, qa]
tipo: qa
proyecto: CheckIn
adr: 40
backlog: "#24"
version: 0.6.0
fecha: 2026-12-10
veredicto: APROBADO CON OBSERVACIONES
---
# QA - Marcaje sin conexión en el quiosco (ADR 040, v0.6.0)

Proyecto: [[GeboArt.Dev/Proyectos/CheckIn/CheckIn]] · Spec: [[GeboArt.Dev/Proyectos/CheckIn/Specs/Spec - marcaje-offline-quiosco|Spec]] · ADR: [[GeboArt.Dev/Proyectos/CheckIn/ADR/ADR 040 - Marcaje Sin Conexion en el Quiosco|ADR 040]] · UX: [[GeboArt.Dev/Proyectos/CheckIn/UX/UX - marcaje-offline-quiosco|UX]] · Implementación: [[GeboArt.Dev/Proyectos/CheckIn/Implementacion/Impl - ADR040-marcaje-offline-quiosco|Impl]] · Legal: [[GeboArt.Dev/Proyectos/CheckIn/Legal/Legal - consulta-cuaderno-adr-040-042|Legal]]

## Veredicto: APROBADO CON OBSERVACIONES

Sin hallazgos bloqueantes ni críticos. El código de la #24 cumple los criterios de la spec que se pueden ejecutar sin equipo físico. Hay 1 defecto de severidad Media (H-1, `/marcar` cambia con el flag apagado) que debe corregirse antes de publicar 0.6.0 y 4 observaciones menores. La activación en producción sigue cerrada por diseño (compuerta de consentimiento vacía) y los spikes S-1 a S-3 y las pruebas en equipo real siguen **sin ejecutar** (plan de piloto en el §7).

## 1. Ejecución previa al veredicto

| Verificación | Resultado |
|---|---|
| `npx tsc --noEmit` | Limpio (tras ajustar tipos en mis propios tests). |
| `npx vitest run` corrida 1 y corrida 2 (sin base) | 328 archivos pasan, 13 omitidos; **4.748 pruebas pasan, 125 omitidas** (99 previas + 26 de integración nuevas). Idénticas en ambas corridas, sin intermitencias. |
| `npm run test:flight` | 2 archivos, 5 pruebas en verde. |
| `npm run build` | Correcto; `/kiosk/sin-conexion` sale estática (`○`). |
| `tests/rls-guard.test.ts` | 10/10 en verde. Además, en la base desechable ya migrada: 38 de 38 tablas con `relrowsecurity = true` y `KioskOfflineSubmission` con RLS sin `FORCE`. |
| `legacy-scan` (`modern-web-guidance`) | **Omitido**: no está instalado y `npx` habría descargado el paquete (`--no-install` falló por paquete ausente). |
| Integración con base desechable | Ver §3. Suite completa con la base: 4.863 pruebas pasan, 7 omitidas y **1 falla ajena a la #24** (ver H-5). |

## 2. Pruebas unitarias del ADR §7.3.1

| Requisito | Cobertura | Resultado |
|---|---|---|
| Vectores cliente ↔ servidor | `src/lib/kiosk-offline/crypto.test.ts` (35) y `crypto-client.test.ts` (27) reproducen `signedDigestHex` y `entryHash` de los 4 sobres del fixture con el cliente WebCrypto independiente y los abren en el servidor; firmas de petición, ancla y autorización de borrado cruzadas. | OK |
| Sobre alterado en cada campo | El fixture solo tenía 7 alteraciones (faltaban `v`, `kid`, `sealKid`, `clientId`). **Añadido** `tests/qa-adr040-crypto-campos.test.ts`: 14 mutaciones (cada campo de cabecera, `epk.x/y`, `iv`, `ct` alterado/truncado/extendido, `sig`), más contenido fabricado con la clave pública de sellado, esquema estricto. | OK |
| Firma de otro equipo | `forgedByOtherDevice` + integración (sobre declarando otro `deviceId` y firmado con otra clave). | OK |
| Reloj (≥ 20 casos) | `clock.test.ts`: 25 casos en la tabla del §2.5 con bordes exactos (59/61 s, 4:59/5:00/6 min), 46 pruebas en total. | OK |
| Inferencia de tipo (≥ 25 casos) | `infer-type.test.ts`: 30 casos (diurno, nocturno, descansos, ambiguo, inserción entre marcas, sin turno), 37 pruebas. | OK |
| Duplicados, más favorable, catálogo | `duplicates.test.ts` (16), `approval-choice.test.ts` (8) y `clock.test.ts` (`mostFavorableTime`), `flag-catalog.test.ts` (13) y `evaluate.test.ts` (33, por modo). | OK |
| Compuerta de activación | `consent-kiosk-offline.test.ts` (12) + **añadido** en `qa-adr040-crypto-campos.test.ts`: lista vacía y congelada, `push` lanza, ninguna versión la abre, `consent.ts` no lee `process.env`. | OK |
| Comprobante | `crypto-client.test.ts` + **añadido**: 5.000 códigos, alfabeto de 31 símbolos sin ambiguos, desvío por símbolo < 20 %, > 4.990 distintos. | OK |

## 3. Integración contra base desechable (§7.3.2)

- Base creada con nombre propio `qa_adr040_tmp` en el Postgres local. `DATABASE_URL` y `DIRECT_URL` fijadas a ella; `prisma migrate deploy` aplicó **las 32 migraciones** y la línea impresa fue `Datasource "db": PostgreSQL database "qa_adr040_tmp", schema "public" at "localhost:5432"`. La base `checkin` y las demás no se tocaron. **La base se borró al terminar** (`dropdb`; la lista final de bases no la contiene).
- Tests existentes (`CHECKIN_TEST_DB_URL`): 13 archivos de integración. Con la base pasan 136 pruebas; `qa-3a-integration` se probó también con `CHECKIN_QA_DB_URL`; `qa-adr038-integracion-real` exige el servicio facial y sigue omitida. 1 falla ajena a la #24 (H-5).
- Tests nuevos: `tests/qa-adr040-offline.integration.test.ts` (26 pruebas, 2 corridas estables). Usa el cliente de referencia WebCrypto para sellar y firmar, `receiveOfflineItems` y `processPendingSubmissions` reales sobre Prisma, PIN real (scrypt) y `assertPeriodOpen` real.

## 4. Matriz de criterios de aceptación (spec §3)

Leyenda: **OK** = cubierto y en verde. **NEA** = no ejecutable aquí (requiere equipo real, medición o evidencia manual); la lógica está cubierta por pruebas y se indica el plan en el §7. Ningún criterio queda sin test.

| HU | Criterio Gherkin | Test asociado | Resultado |
|---|---|---|---|
| HU-1 | Marca offline con código, PIN y selfie, mensaje «Marca guardada sin conexión · hh:mm…» y vuelta a espera en 3.000 ms | `submit-flow.test.ts`, `punch-service.test.ts`, `kiosk-offline-station.test.tsx` | OK (lógica); ≤ 3,5 s en tablet: NEA |
| HU-1 | Sin selfie no hay marca (2 intentos; cámara no disponible) | `submit-flow.test.ts` (`RETRY_FACE`, `FACE_FAILED`), P-UX-15 | OK |
| HU-1 | No se confirma la identidad (solo primer nombre o «¡Gracias!») | `kiosk-offline-station.test.tsx` (K2), `submit-flow.test.ts` | OK |
| HU-2 | Cambio de estado visible en ≤ 3 s sin recargar ni apagar cámara | `connectivity.test.ts`, `connection-view.test.ts`, `kiosk-connection-status.test.tsx` | OK (lógica); ≤ 3 s en equipo: NEA |
| HU-2 | 5 estados con texto e icono, contraste AA, sin nombres ni horas pendientes | `connection-view.test.ts`, `kiosk-connection-status.test.tsx` | OK (marcado); contraste medido: NEA |
| HU-2 | Sin acceso a la cola sin credenciales | Revisión estática: ninguna ruta ni vista lista, exporta o borra la cola; `store.test.ts` | OK |
| HU-3 | Envío automático al volver la red, 40 marcas con rótulo, hora y recepción | Integración HU-3 (40 marcas, 40 `Punch` con `offlineSubmissionId`, `deferred`, `source KIOSK`); `sync-engine.test.ts` | OK; inicio ≤ 60 s en equipo: NEA |
| HU-3 | Corte a mitad: 25 enviadas, red cae, quedan exactamente 40 | Integración HU-3 (25 → reenvío de 40: 25 `ALREADY_STORED` + 15 `STORED`, 40 filas) | OK |
| HU-3 | Reenvío de una marca ya recibida no duplica | Integración HU-3 (tercer reenvío todo `ALREADY_STORED`; procesar dos veces deja 40 `Punch`) | OK |
| HU-3 | Orden por hora de la marca, no por recepción | Integración HU-3 (entrada offline llega tras la salida en línea: `CLOCK_IN`, `CLOCK_OUT` por `occurredAt`) | OK |
| HU-3 | 1.000 marcas a 1 Mbps en ≤ 30 min | Cálculo teórico ≈ 15 min para ≈ 110 MB; `sync-engine.test.ts` (lotes de 20/4 MB) | NEA |
| HU-4 | Datos ilegibles fuera de CheckIn | `crypto-client.test.ts` y `store.test.ts` (ni código ni nombre en claro, claves no exportables) | OK; inspección real del almacenamiento: NEA |
| HU-4 | Marca alterada: no se registra, auditoría con quiosco, alerta al administrador | Integración HU-4 (alterada, de otro equipo, `deviceId` ajeno, `clientId` repetido → `REJECTED_INTEGRITY`, 0 `Punch`; auditoría `kiosk.offline.tampered`; `KIOSK_OFFLINE_TAMPER` única por `dedupeKey` y con ADMIN como destinatario) | OK |
| HU-4 | Marca fabricada fuera de un quiosco vinculado | `qa-adr040-crypto-campos.test.ts` (contenido forjado con la clave pública de sellado), integración HU-4 | OK |
| HU-4 | Borrado tras confirmación ≤ 60 s | `store.test.ts` (`deleteConfirmed`), `sync-engine.test.ts` (borrado inmediato incl. `ALREADY_STORED`), integración (purga de selfies vencidas) | OK (lógica); 60 s en equipo: NEA |
| HU-4 | Borrado al desvincular o revocar | `wipe.test.ts`, `kiosk-offline-routes.test.ts` (409 `OFFLINE_QUEUE_NOT_EMPTY`), `shell-warmup.test.ts` | OK |
| HU-5 | Rótulo y evidencia en revisión | `offline-ui.test.tsx`, `review.test.ts` | OK |
| HU-5 | Filtro «Registradas sin conexión» combinable | `filters.test.ts`, `queries.test.ts`, `qa-adr040-filtros-coherencia.test.ts` | OK (con H-2) |
| HU-5 | Marca sin banderas: aprobada sola con rótulo | Integración HU-6 (marca limpia → `APPROVED`, `offlineSubmissionId`, sin banderas) | OK |
| HU-5 | Con banderas: pendiente, no cuenta, nota obligatoria | Integración (`PENDING` en HU-7/HU-8), `review-validation-offline.test.ts`, `run-review-offline.test.ts` | OK |
| HU-5 | Alcance del supervisor | `review-lists.test.ts`, `queries.test.ts` | OK |
| HU-6 | Hora fuera del intervalo posible → «Hora no fiable» con intervalo | `clock.test.ts` (25 casos); integración (posterior a la recepción y anterior al ancla: `OFFLINE_CLOCK_UNTRUSTED`, `PENDING`, `intervalTo` guardado) | OK |
| HU-6 | Reloj cambiado durante el apagón | `clock.test.ts` (salto, retroceso al arrancar, discrepancia con la estimación), `time.test.ts` | OK |
| HU-6 | Desfase al reconectar y aviso al administrador | `clock.test.ts` (±6 min, 5 min exactos), `telemetry.test.ts`, `notification-text.test.ts` | OK |
| HU-6 | Orden imposible | `clock.test.ts` (`detectOrderViolations`), `process.test.ts` | OK |
| HU-6 | Ninguna corrección automática de la hora | Integración: `occurredAt` queda igual a la hora declarada; `choice.test.ts`, `approval-choice.test.ts` | OK |
| HU-7 | Revocación: 5 antes y 3 después de las 10:00 | Integración HU-7 (5 `PENDING` con `OFFLINE_KIOSK_REVOKED`; 3 `REJECTED/KIOSK_REVOKED_AFTER` con selfie a 30 días; 0 `APPROVED`) | OK; vuelve a vinculación en ≤ 60 s: NEA |
| HU-7 | Suspensión temporal | Integración HU-7 (`OFFLINE_KIOSK_SUSPENDED`, `PENDING`); `kiosk-state.test.ts` | OK |
| HU-7 | Sesión de 90 días vencida y re-vinculado desde el mismo navegador | Integración HU-7 (vencida: antes `PENDING`, después `REJECTED`; re-vinculado: tratamiento normal) | OK |
| HU-8 | Baja anterior a la marca: rechazo auditado, selfie ≤ 24 h | Integración HU-8 (`NO_EMPLOYMENT`, auditoría `punch.rejected.no_employment`, `selfieDeleteAfter` ≤ 24 h) | OK |
| HU-8 | Baja posterior: se registra con la relación del día de la marca | Integración HU-8 | OK |
| HU-8 | PIN incorrecto: `UNVERIFIED` con selfie; ≥ 3 → alerta | Integración HU-8 (3 `PIN_MISMATCH`, código inexistente `UNKNOWN_CODE`, 1 sola alerta `KIOSK_OFFLINE_PIN_MISMATCH`) | OK |
| HU-8 | Sin consentimiento: sin motor facial, bandera, selfie ≤ 24 h | Integración HU-8 (0 llamadas al motor, `OFFLINE_NO_BIOMETRIC_CONSENT`, `PENDING`, `Punch.selfieKey = null`) | OK |
| HU-8 | Sin foto por Adenda 1 (`selfieOmitted`) | Integración HU-8 (sin subida, sin motor, `OFFLINE_SELFIE_OMITTED`, consistencia con el padrón y auditoría de incoherencia); `submit-flow.test.ts` (K3.3: sin lectura de fotograma ni detector, sobre < 2 KB) | OK |
| HU-9 | Doble pulsación ≤ 2 min en el mismo quiosco | Integración HU-9 (`REJECTED` enlazado con `duplicateOfId`, «Duplicada automática»; reenvío técnico no crea otra) | OK |
| HU-9 | Marca offline + marca en línea en otro dispositivo | Integración HU-9 (ambas visibles, una `PENDING` con `OFFLINE_POSSIBLE_DUPLICATE`, ninguna descartada) | OK (ver O-1) |
| HU-9 | Reenvío técnico nunca es duplicado | Integración HU-3 y HU-9 | OK |
| HU-10 | ≥ 1.000 marcas con selfie, aviso al 80 %, lleno sin sobrescribir | `store.test.ts` (`computeCapacity` con piso 1.000, `evaluateCapacity`, `STORAGE_FULL`), `connection-view.test.ts` | OK (lógica); capacidad real en gama baja: NEA (S-1) |
| HU-10 | Fin de la ventana de 72 h conserva lo guardado | `time.test.ts` (`windowStatus`), `kiosk-offline-station.test.tsx` (K3.2) | OK |
| HU-10 | Marca fuera de plazo → `DEFERRED_TOO_OLD` | Integración HU-10 (recibida con 80 h, `PENDING`) | OK |
| HU-10 | Apagado con 30 marcas en cola | `store.test.ts` (reapertura con `fake-indexeddb`) | OK (lógica); corte de energía real: NEA (S-3) |
| HU-11 | Corte con quiosco sin sincronizar: aviso en pantalla, PDF y correo | `cut-warnings.test.ts`, `daily-cut-sync-warnings` (cortes), `cortes-ui.test.tsx`, `cut-view.test.ts` | OK |
| HU-11 | Marca offline de fecha ya cortada → «Requiere recálculo» | Integración HU-11 (aprobada: `requiresRecalcAt`, `lateOfflinePunches = 1`, 1 notificación; `PENDING` no toca el corte) | OK (ver O-2) |
| HU-11 | Cierre de nómina con quioscos sin sincronizar exige motivo | Integración HU-11 (`loadUnsyncedKiosks`: silencioso, con cola, al día); `offline-close.test.ts`; cierre de 0.5.1 (marcas `PENDING`) sin cambios en el diff | OK |
| HU-11 | Periodo abierto ya calculado: aviso provisional | `approval-handlers.test.ts` (`notifyPeriodStale`); MAR-APR espera la spec de nómina (D-10 del ADR) | OK (provisional) |
| HU-11 | Periodo cerrado: 0 diferencias | Integración HU-11 (`OFFLINE_PERIOD_CLOSED`, `PENDING`, periodo y nómina idénticos) | OK (provisional, bandera propia en lugar de «Cambio posterior al cierre») |
| HU-12 | Desactivado por defecto | Integración HU-12 (sucursal nueva `false`) | OK |
| HU-12 | Activación auditada con valor anterior y nuevo; concurrencia | Integración HU-12 (`kiosk.offline.branchSetting`, `STALE`, rol sin permiso, otra empresa) | OK |
| HU-12 | Desactivación con cola pendiente entrega lo guardado | Integración HU-12 (recepción con la sucursal apagada: `STORED`) | OK |
| HU-12 | Quiosco sin modo offline se comporta como hoy | `offline-mode.test.ts`, `kiosk-offline-station.test.tsx` | OK (con H-1 en `/marcar`) |
| HU-13 | Panel de estado del quiosco | `device-offline.test.tsx`, `connectivity-view.test.ts` | OK |
| HU-13 | Alerta por desconexión prolongada y por reloj o integridad | `jobs.test.ts`, `notification-text.test.ts`, integración HU-4 (alteración) | OK |
| HU-14 | Comprobante de 6 caracteres, buscable en ≤ 2 clics | `crypto-client.test.ts`, `qa-adr040-crypto-campos.test.ts`, `receipt-search` en `offline-ui.test.tsx`, `queries.test.ts` | OK |
| HU-15 | Marca en el portal con rótulo y estado | `recent-punches-accordion.test.tsx`, `qa-adr040-marcar-sin-flag.test.tsx` | OK (con H-1) |

### Métricas del §6 de la spec

| Métrica | Evidencia | Resultado |
|---|---|---|
| 0 marcas perdidas / 0 duplicadas por reenvío | Integración HU-3: 40 de 40, 0 duplicadas tras 3 envíos; conciliación real en equipo | OK en servidor; conciliación real NEA |
| 0 alteradas, fabricadas o con reloj manipulado aceptadas sin revisión | Integración HU-4 y HU-6 (todas `REJECTED` o `PENDING`) | OK |
| 0 de quiosco revocado aprobadas solas | Integración HU-7 (0 `APPROVED`) | OK |
| 0 sin relación laboral aceptadas | Integración HU-8 | OK |
| ≥ 99 % entregadas en ≤ 15 min; ≤ 3,5 s por marca; ≤ 3 s del indicador; ≤ 60 s de borrado; ≤ 20 % en revisión; −80 % de correcciones | Requieren equipo, red medida y 30 días de piloto | NEA |

## 5. Revisión estática y de seguridad

| Punto | Hallazgo | Resultado |
|---|---|---|
| PIN en registros y base | Los únicos `console.*` del módulo (`receive`, `process`, `sync`, `heartbeat`, `rate-limit`) escriben el nombre del error, nunca cuerpo ni contenido. El PIN se verifica en memoria; la bandeja solo guarda `pinVerified` y el código. Integración: el volcado de `KioskOfflineSubmission`, `Punch`, `AuditLog` y `Notification` no contiene el PIN, ni uno incorrecto, ni la imagen; los registros de consola capturados tampoco (con un control positivo del volcado). | OK |
| Selfie con `consent = false` | Cliente: no se lee fotograma ni se llama al detector y el sobre lleva `selfie: null` + `selfieOmitted` (`submit-flow.test.ts`). Servidor: sin motor facial, sin subida, `Punch.selfieKey = null`; si un cliente ajeno enviara foto sin consentimiento, se borra en ≤ 24 h. | OK |
| Compuerta `CONSENT_VERSIONS_COVERING_KIOSK_OFFLINE` | Vacía, congelada (`push` lanza), sin lectura de variables de entorno ni de base. `setBranchOffline` responde `CONSENT_NOT_READY`; `device-key` y `loadKioskOfflineMode` también la aplican, así que una sucursal activada por SQL no abre el modo. Sin escape. | OK |
| Sin el flag, quiosco y `/marcar` no cambian | Quiosco: `offlineMode = null` deja el marcado sin K0 ni textos nuevos (`kiosk-offline-station.test.tsx`); persisten los cambios aprobados de redacción «usted» y tamaños de texto (P-UX-4 y P-UX-11). **`/marcar` sí cambia**: el pie sobre quioscos sin conexión se pinta siempre. | **H-1** |
| Service worker v4 y garantías de 0.5.1 | Diff revisado: lista permitida exacta, `/api/*` y métodos distintos de GET solo en red, `/connectivity.txt` sin interceptar, purga al cerrar sesión (`PURGE_PRIVATE_CACHE` ahora también borra el shell), shell solo lo llena la estación por `postMessage`, sin redirecciones guardadas, ≤ 2 generaciones, `/kiosk-face/` solo se sirve de caché y nunca se guarda por navegación. `kiosk-offline-sw-shell.test.ts` y `qa-adr034-*` en verde. | OK |
| Cierre de nómina con marcas `PENDING` (0.5.1) | Diff de `closePayrollPeriodAction`: solo añadidos; el nuevo control se evalúa después y con el flag encendido; los tests de 0.5.1 siguen en verde. | OK |
| Rutas | `Cache-Control: no-store`, firma obligatoria en `sync` y `wipe-receipt`, antiinundación persistente (30/min, ver §6), tamaños acotados (`policy.ts`), esquemas zod estrictos. | OK |

## 6. Desviaciones de la implementación

| Desviación | Juicio | Veredicto |
|---|---|---|
| «Requiere recálculo» se marca **al aprobar**, no al llegar | El corte solo cuenta marcas aprobadas: una marca `PENDING` o rechazada no cambia lo que el corte contó, así que marcarlo antes sería un falso positivo. Comprobado en integración: la `PENDING` no toca el corte; la aprobada (automática o manual, mismo punto único) sí y notifica una sola vez. La spec dice «cuando llega»; se acepta como cumplimiento en espíritu y debe quedar en la spec o el ADR como decisión (O-2). | Cumple |
| `dedupeKey` = `cut-recalc:{cutId}:{generatedAt}` | Permite avisar de nuevo tras recalcular (cambia `generatedAt`) y mantiene una sola notificación por corte vigente (verificado). No contradice la spec. | Cumple |
| Columnas extra `offlineRateWindowAt` y `offlineRateCount` | El ADR §6 exige limitador persistente sobre la tabla del dispositivo; sin columnas de ventana no es implementable de forma atómica. Verificado con la base: a partir del intento 31 en un minuto responde falso, otro equipo no se ve afectado, la ventana se renueva a los 61 s y 40 peticiones simultáneas dejan pasar exactamente 30. Migración aditiva ya ensayada. | Cumple |
| `nextSeq` en `device-key` | Verificado: tras 2 marcas enviadas, re-registrar la clave devuelve `nextSeq = 3`, deja `offlineLastSeq = 2` y retira la clave anterior con gracia; el cliente (`startChainAt`) solo lo aplica con la cola vacía, así que no choca con `unique(deviceId, seq)`. | Cumple |

## 7. Duplicación de la normalización y filtros (`review-filters.ts` frente a `panel/filters.ts`)

- `normalizeReceipt` backend y frontend dan la misma decisión en 26 entradas (mayúsculas, espacios, guiones, tabuladores, ambiguos `0 O 1 I L`, Unicode); los tres alfabetos son idénticos. Coherente hoy, pero hay **tres definiciones del alfabeto** (`envelope.ts`, `review-filters.ts`) y **dos normalizadores**.
- **El código del backend casi no se usa.** La pantalla de Asistencia solo usa `panel/filters.ts` y `panel/queries.ts`; `parseReviewFilters`, `review-lists.ts` (`findByReceipt`, `listRejectedAttempts`, `loadOfflineReviewSummary`) y los filtros de `review-queries.ts` no tienen consumidores de producción. Solo `normalizeReceipt` de `review-filters.ts` lo usa `review-lists.ts`, que a su vez no se usa.
- Incoherencias reales (cubiertas con `it.fails` en `tests/qa-adr040-filtros-coherencia.test.ts`): **H-2** rango invertido (`hasta` < `desde`): el backend descarta `hasta` y el frontend intercambia los extremos. **H-3** supervisor con `?sucursal=otra`: el backend la descarta, el frontend la conserva en el filtro visible (el alcance en SQL sigue acotado, no hay fuga). **H-4** `findByReceipt`: el backend oculta a no administradores los intentos con `INTEGRITY_FAILED`; el del frontend, que es el que se usa, no lo hace.
- Recomendación: dejar una sola fuente (la del frontend, que es la usada, o mover la lógica a `src/lib/punch/`) y borrar el código muerto del otro lado.

## 8. Calidad visual y accesibilidad

Verificado solo sobre marcado estático y pruebas existentes (el proyecto no tiene jsdom ni se pudo abrir un navegador): KPI de Asistencia y Dispositivos con tarjeta, delta y número; estados de K0 con texto e icono; diálogos con foco y `role="alert"`/`role="status"`; casillas con `aria-disabled` y motivo; textos del quiosco ≥ 12 px y objetivos ≥ 44 px (`qa-admin-overflow-movil.test.ts` en verde). No hay pantalla analítica con gráficos obligatorios en esta feature. **No ejecutable aquí:** 360 px y zoom 200 % en tablas de Asistencia y Dispositivos, anuncio real con lector de pantalla, orden de foco del combobox y contraste medido (plan en el §9).

## 9. No ejecutable aquí y plan para el piloto

| Qué | Por qué no se pudo | Plan del piloto |
|---|---|---|
| S-1 almacenamiento (`persist()`, cuota, 1.000 sobres de 110 KB) en iPad (iPadOS 17 y 18, app de pantalla de inicio) y Android de gama baja | Requiere equipos | Ejecutar el spike en 1 iPad y 1 tablet baja antes de activar una sucursal; guardar resultado en `QA/QA - spike-almacenamiento-quiosco-offline.md`. Decide D-2. |
| S-2 detector de rostro (latencia ≤ 300 ms, Safari, 30 capturas por equipo) | Requiere equipos | Medir en ambos equipos; si falla, aplicar el plan B de D-3. Fijar con la medición el tiempo mínimo de «Guardando…» (P-UX-17). |
| S-3 corte de energía justo después de K2; arranque sin red con 30 marcas | Requiere equipos | Apagado forzado en ambos equipos y comprobar las 30 marcas y la vuelta a marcar sin re-vincular. |
| 1.000 marcas con 1 Mbps (≤ 30 min, marcas nuevas durante el envío) y entrega ≤ 15 min en colas ≤ 200 | Sin banco de red | Limitar la red de la tablet a 1 Mbps; contar a partir de la hora de reconexión. |
| Marca ≤ 3,5 s e indicador ≤ 3 s | Medición en tablet | Cronometrar 30 marcas por equipo (p95). |
| Inspección del almacenamiento antes y después del borrado y de revocar | Requiere herramientas del navegador del equipo | Inspeccionar IndexedDB y CacheStorage con la cola llena, a los 60 s de confirmar y tras revocar. |
| QR de borrado sin red, lector en iPad | Safari de iPad no tiene `BarcodeDetector`; hoy ofrece pegar el código | Decidir si se autoriza una librería de QR antes del piloto en iPad. |
| Reloj adelantado y atrasado durante el apagón | Requiere cambiar la hora del equipo | Adelantar y atrasar 10 min con la tablet sin red y verificar `OFFLINE_CLOCK_UNTRUSTED` en las marcas siguientes. |
| Métricas de negocio (≤ 20 % en revisión, −80 % de correcciones) | Requieren 30 días reales | Línea base de 30 días en 2 o 3 sucursales (P-15) antes de activar. |
| Accesibilidad real y 360 px / zoom 200 % | Sin navegador interactivo | Recorrido manual con lector de pantalla y revisión visual. |
| Texto legal y activación | La compuerta está cerrada por diseño | El abogado valida el aviso; el dueño aprueba y se añade la versión a `CONSENT_VERSIONS_COVERING_KIOSK_OFFLINE` (Nivel 3). |

## 10. Bugs y observaciones

| ID | Severidad | Descripción | Pasos | Esperado frente a obtenido |
|---|---|---|---|---|
| **H-1** | **Media** (corregir antes de publicar 0.6.0) | `/marcar` cambia con el flag apagado: el pie «Si marcaste en un quiosco sin conexión, tu marca aparecerá aquí…» se pinta siempre en «Mis marcajes recientes». Con la compuerta legal cerrada es además información engañosa para el colaborador. | Con `CHECKIN_FLAG_KIOSK_OFFLINE=off`, abrir `/marcar`; el acordeón está abierto por defecto. Archivo `src/app/marcar/recent-punches-accordion.tsx` (`PORTAL_OFFLINE_FOOTER`, línea 147). | Esperado: ninguna diferencia visible sin el flag (o el pie solo si existe una marca sin conexión). Obtenido: el pie aparece. Test que lo documenta: `tests/qa-adr040-marcar-sin-flag.test.tsx` (`it.fails`). |
| H-2 | Baja | Rango invertido interpretado de forma distinta por las dos fuentes (§7). | `?desde=2026-12-10&hasta=2026-12-01` | Mismo resultado en ambas; hoy el backend quita `hasta` y el frontend intercambia. Documentado con `it.fails`. |
| H-3 | Baja | `sucursal` ajena de un supervisor se descarta en el backend y se conserva en la barra del frontend. Sin fuga (el alcance se aplica en SQL). | Supervisor con `?sucursal=<otra>` | Esperado: se ignora o se avisa, igual en ambas. |
| H-4 | Baja | `findByReceipt` del frontend (el usado) no oculta a los no administradores los intentos `INTEGRITY_FAILED` con comprobante (los generados por el procesador, p. ej. `BAD_CLOCK_EVIDENCE`); la UX dice que «Marca alterada» es solo para ADMIN. | Supervisor busca el comprobante de una marca rechazada por integridad | Esperado: igual que inexistente. Obtenido: devuelve el intento. Los rechazos de recepción no tienen comprobante, así que el alcance real es pequeño. |
| H-5 | Ambiental (ajena a la #24) | `tests/qa-adr039-integration.test.ts` > «recordatorio de 24 h» falla contra una base real desde las 16:00 UTC del 2026-12-10: el test fija `NOW = 2026-12-10T14:00Z` pero las solicitudes se crean con el reloj real. Pasa a ser un fallo permanente con base. | Ejecutar ese archivo con `CHECKIN_TEST_DB_URL` | Debe pasar siempre; hoy `stale = 0`. Hay que pasar el reloj a la creación. Sin base el archivo se omite, por eso no afecta la suite normal. |
| O-1 | Observación | HU-9 «marca offline y marca en línea»: la spec dice que «la posterior queda pendiente». La implementación pone la bandera `OFFLINE_POSSIBLE_DUPLICATE` y `PENDING` en la marca offline (la que llega) y deja intacta la ya registrada (decisión del ADR §2.6: la marca guardada nunca se toca). Ambas siguen visibles y solo una cuenta; el resultado para la nómina es el mismo. | Marca en línea 08:02 existente; sincronizar la offline de 08:01 | Se acepta. Actualizar la redacción de la spec. |
| O-2 | Observación | «Requiere recálculo» al aprobar, no al llegar (§6). | — | Dejarlo escrito en la spec. |
| O-3 | Observación | Los puntos de plataforma sin medir (§9), el texto del consentimiento, el MAR-APR de nómina (provisional, D-10) y que el motor facial real de producción sea el de ADR 038 siguen siendo dependencias para activar. | — | — |

## 11. Qué quedó escrito en el repositorio

Solo archivos de prueba, ninguno toca código de producción:
- `tests/qa-adr040-offline.integration.test.ts` (26, integración con base desechable; se omite sin `CHECKIN_TEST_DB_URL`).
- `tests/qa-adr040-crypto-campos.test.ts` (21).
- `tests/qa-adr040-filtros-coherencia.test.ts` (32, con 2 `it.fails`).
- `tests/qa-adr040-marcar-sin-flag.test.tsx` (2, con 1 `it.fails`).

Los 3 `it.fails` pasarán a `it` al corregir H-1, H-2 y H-3. No hubo commits ni se tocó `.claude/`.

## 12. Condiciones antes de cerrar la feature

1. Corregir H-1 (cambio mínimo, pasa a `/devfix`) y volver a ejecutar `tests/qa-adr040-marcar-sin-flag.test.tsx` cambiando `it.fails` por `it`.
2. Unificar o borrar la duplicación del §7 (H-2 a H-4) en el mismo cambio.
3. Aplicar las dos migraciones de la #24 (`20261210000500` y `20261210000600`) y generar las tres claves antes de usar la función con una base real; el dueño decide.
4. Pasar el piloto del §9 antes de encender el flag en cualquier cliente.

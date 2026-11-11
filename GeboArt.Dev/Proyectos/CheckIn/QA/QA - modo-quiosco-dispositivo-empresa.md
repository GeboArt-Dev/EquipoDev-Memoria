---
tags: [CheckIn, qa]
tipo: qa
proyecto: CheckIn
estado: aprobado
fecha: 2026-11-08
---
# QA - Modo Quiosco Físico y Terminal de Sucursal

Enlace al proyecto: [[CheckIn]] · [[GeboArt.Dev/Proyectos/CheckIn/CheckIn|Inicio]]  
Spec de referencia: [[GeboArt.Dev/Proyectos/CheckIn/Specs/Spec - modo-quiosco-dispositivo-empresa|Spec - Modo Quiosco y Marcaje Compartido en Dispositivo de Empresa]]  
ADR de referencia: [[GeboArt.Dev/Proyectos/CheckIn/ADR/ADR 012 - Modo Quiosco Fisico y Terminal de Sucursal|ADR 012 - Modo Quiosco Físico y Terminal de Sucursal]]  
Veredicto final: **APROBADO**

---

## 1. Resumen Ejecutivo de Calidad

Se auditó de forma exhaustiva la funcionalidad de **Modo Quiosco Físico y Terminal de Sucursal** implementada bajo los contratos técnicos del **ADR 012** y los criterios de aceptación Gherkin **H1 a H7** de la especificación funcional.

La suite de validación automatizada comprende **84 archivos de prueba** con **1,481 pruebas unitarias y de integración**, logrando una tasa de aprobación del **100% (1,481/1,481 pasando)** en un tiempo de ejecución de 6.27 segundos. La verificación estática de tipos de TypeScript (`npx tsc --noEmit`) y la compilación productiva en Turbopack (`next build`) concluyeron con **0 errores y 0 advertencias**.

---

## 2. Matriz de Verificación de Criterios de Aceptación (Gherkin H1 - H7)

| Criterio Gherkin / Requerimiento | Test Asociado | Resultado |
|---|---|:---:|
| **H1 (Must): Activación y anclaje de estación**<br>Handshake en `POST /api/kiosk/activate` mediante `companySlug` + `kioskSecret`, validación contra BD y emisión de cookie HttpOnly `checkin_kiosk_session` con TTL de 90 días (7,776,000 s). | `tests/qa-kiosk-api.test.ts` (`activa la terminal exitosamente...`)<br>`src/lib/auth/kiosk-session.test.ts` (`define cookie y TTL conforme a ADR 012`)<br>`src/app/kiosk/kiosk-activation-view.test.tsx` | **OK** |
| **H1 (Límite): Rechazo con 401 por credenciales inválidas**<br>Rechazo con HTTP 401 si el slug de empresa no existe o si la clave `kioskSecret` no coincide con ninguna sucursal activa. | `tests/qa-kiosk-api.test.ts` (`rechaza petición con 401 si el slug de empresa no existe`, `rechaza petición con 401 si el kioskSecret de sucursal es inválido`) | **OK** |
| **H1 (Límite): Payload malformado o incompleto**<br>Rechazo con HTTP 400 si faltan datos requeridos (`INVALID_INPUT`). | `tests/qa-kiosk-api.test.ts` (`rechaza petición con 400 si faltan campos obligatorios`) | **OK** |
| **H2 (Must): Identificación por Código + PIN**<br>Componente táctil con teclado numérico accesible ($48 \times 48\text{ px}$), máscara visual de seguridad `••••` y validación server-side con hash scrypt. | `src/app/kiosk/kiosk-terminal-view.test.tsx` (`renderiza botones de eventos, displays de código/PIN con máscara y teclado táctil accesible (H2)`)<br>`tests/qa-kiosk-api.test.ts` (`rechaza con 401 si el código o PIN es incorrecto`) | **OK** |
| **H3 (Must): Captura de selfie y georreferencia fija de sucursal**<br>Captura continua de cámara frontal, subida a Supabase Storage privado (`selfies-punches`), inferencia biométrica 1:1 y persistencia con `Punch.source = KIOSK`, `distanceM = 0`, `accuracyM = 0` y coordenadas de la sucursal. | `tests/qa-kiosk-api.test.ts` (`registra marcaje exitoso en quiosco con source KIOSK, distanceM 0 y status APPROVED`) | **OK** |
| **H3 (Límite): Discrepancia biométrica (`faceScore < 0.80`)**<br>Si la selfie no coincide suficientemente con la foto de referencia, no interrumpe el flujo de fila física pero clasifica el marcaje con bandera `FACE_MISMATCH` y status `PENDING`. | `tests/qa-kiosk-api.test.ts` (`marca FACE_MISMATCH y status PENDING si el rostro no coincide...`) | **OK** |
| **H3 (Límite): Consentimiento biométrico (Ley 172-13)**<br>Rechazo con HTTP 403 (`BIOMETRIC_CONSENT_REQUIRED`) si la sucursal exige selfie y el empleado no ha firmado consentimiento. | `tests/qa-kiosk-api.test.ts` (`rechaza con 403 si requireSelfie es true y el colaborador no ha dado consentimiento biométrico`) | **OK** |
| **H4 (Must): Reseteo determinista y purga total de memoria en pantalla**<br>Temporizador determinista no cancelable de exactamente 3,000 ms que oculta el banner de confirmación, limpia el DOM y purga del estado reactivo el código, PIN y selfie para proteger la privacidad en fila. | `src/app/kiosk/kiosk-terminal-view.test.tsx` (`reseteo determinista: tras confirmar, temporizador de 3,000 ms purga el estado y retorna a espera (H4)`) | **OK** |
| **H5 (Must): Prevención de suspensión de pantalla**<br>Activación y mantenimiento de Wake Lock (`navigator.wakeLock.request('screen')`) durante la sesión activa del quiosco y liberación controlada al desmontar. | `src/app/kiosk/kiosk-terminal-view.test.tsx` (`Wake Lock API: solicita bloqueo de suspensión de pantalla y libera al desmontar (H5)`) | **OK** |
| **H6 (Should): Desvinculación protegida de terminal**<br>Modal accesible protegido por `kioskSecret` que revoca la sesión HttpOnly (`POST /api/kiosk/deactivate`) impidiendo manipulaciones no autorizadas en sucursal. | `tests/qa-kiosk-api.test.ts` (`desvincula exitosamente si el kioskSecret coincide`, `rechaza con 401 si no hay sesión activa`, `rechaza con 401 si el kioskSecret no coincide`)<br>`src/app/kiosk/kiosk-deactivation-modal.test.tsx` | **OK** |
| **H7 (Should): Bloqueo anti-fuerza bruta**<br>Limitador de tasa por ventana deslizante en memoria indexado por `branchId:employeeCode`. Al 3er intento fallido de PIN bloquea las solicitudes durante 60 segundos retornando HTTP 429 (`TOO_MANY_ATTEMPTS`). | `src/lib/auth/kiosk-rate-limit.test.ts` (4 pruebas unitarias de ventana deslizante y expiración a los 61s)<br>`tests/qa-kiosk-api.test.ts` (`bloquea con 429 tras 3 intentos fallidos consecutivos de PIN (H7 Rate Limiting)`) | **OK** |

---

## 3. Verificación de Accesibilidad y Experiencia de Usuario (WCAG 2.1 AA)

1. **Objetivos Táctiles (Touch Targets)**:
   - Los botones numéricos del teclado en pantalla ($0$ al $9$, Borrar y Limpiar) poseen una altura mínima de $52\text{ px}$ ($\ge 48\times 48\text{ px}$ exigido por WCAG 2.1 AA), garantizando facilidad de uso en tablets Android/iPad montadas en pared.
   - Botón principal de marcaje ("Marcar Entrada / Salida") con tamaño extendido `size="lg"` y altura superior a $56\text{ px}$.
2. **Contraste y Legibilidad**:
   - Contrastes de texto sobre fondo validados en conformidad con la suite de contraste global (`src/lib/ui/contrast.test.ts`), superando la relación $4.5:1$ en estados normales y $3:1$ en elementos gráficos.
3. **Máscara de Seguridad y Privacidad**:
   - Campo de PIN con enmascaramiento estricto mediante caracteres de viñeta (`••••`), previniendo que personas en la fila identifiquen el PIN por observación directa.
4. **Semántica ARIA**:
   - Diálogo modal de desvinculación con `role="dialog"`, `aria-modal="true"` y etiquetado explícito `aria-labelledby="deactivate-title"`.
   - Región de alerta con `role="alert"` y estado de confirmación con `role="status"` y `aria-live="assertive"`.

---

## 4. Registro de Defectos y Bugs

- **Defectos Bloqueantes / Críticos**: 0
- **Defectos Menores / Visuales**: 0
- **Regresiones Detectadas**: 0 (la totalidad de los 1,481 tests del sistema global permanecen íntegros y pasando).

---

## 5. Veredicto Final

# **APROBADO**

La funcionalidad cumple cabalmente con todos los criterios de aceptación funcionales, estándares de seguridad criptográfica HttpOnly, protección contra fuerza bruta y requerimientos de accesibilidad WCAG 2.1 AA establecidos en la Spec y en el ADR 012. Queda autorizada para revisión final por el `code-reviewer` y posterior puesta en producción.

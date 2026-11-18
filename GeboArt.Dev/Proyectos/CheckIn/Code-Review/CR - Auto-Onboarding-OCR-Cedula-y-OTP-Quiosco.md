---
tipo: revision-codigo
proyecto: "CheckIn"
etapa_respira: "Implementacion"
fecha: "2026-11-18"
certeza_epistemica: "[Seguro]"
tags: ["CheckIn", "code-review", "qa", "seguridad", "ocr", "cedula-rd", "modulo-10-jce", "otp", "kiosk", "adr-029"]
---

# INFORME DE CODE REVIEW — AUDITORÍA ADR 029 (CERTIFICACIÓN FINAL)

- **Iniciativa:** Auto-Onboarding con OCR de Cédula Dominicana (Módulo 10 JCE) y Enrolamiento de Quiosco por Código OTP de 6 Dígitos (ADR 029)
- **Fecha:** 2026-11-18
- **Auditor:** `code-reviewer` (Equipo CheckIn / TÊTE 360)
- **Contrato Base:** [[GeboArt.Dev/Proyectos/CheckIn/ADR/ADR 029 - Auto-Onboarding OCR Cedula y Enrolamiento OTP Quiosco|ADR 029]]
- **Informe de QA:** [[GeboArt.Dev/Proyectos/CheckIn/QA/QA - Auto-Onboarding-OCR-Cedula-y-OTP-Quiosco|QA ADR 029 (APROBADO)]]
- **Estado de Pruebas Automatizadas:** 179 suites pasadas, 2,614 tests vitest en verde + 5 tests Flight RSC (100% pass, 0 fallos, 0 regresiones)
- **Estado:** **APROBADO — LISTO PARA MERGE**

---

## 1. Verificación de Entorno y Suite de Pruebas (DoD)

- **Auditoría de Patrones Legados (`modern-web-guidance legacy-scan`):**
  - Módulos auditados de la feature (`src/lib/devices/kiosk-otp.ts`, `src/lib/domain/ocr/cedula-ocr.ts`, `src/app/admin/dispositivos/device-otp-modal.tsx`, `src/app/api/devices/otp/request/route.ts`, `src/app/api/devices/otp/verify/route.ts`, `src/app/api/onboarding/[token]/ocr/route.ts`, `src/app/onboarding/[token]/page.tsx`, `src/app/pair/pair-client.tsx`): **0 infracciones / 0 patrones legados**.
  - Frontmatter de QA: Certificación obligatoria de `legacy_web_scan: "PASSED"` verificada.
- **Tests Específicos de la Feature (ADR 029):** 2 suites de prueba dedicadas, 39 tests unitarios y de integración ejecutados y 100% aprobados en verde:
  - `tests/qa-adr029-ocr-otp.test.ts` (23 tests pasados): Heurística OCR, validación Módulo 10 JCE, límites de cédula, generación criptosegura OTP, TTL 600s, invalidación previa y bloqueo anti-fuerza bruta (HTTP 429 tras 5 intentos).
  - `tests/qa-adr029-ocr-otp-ui.test.tsx` (16 tests pasados): Primitiva nativa `<dialog>`, selector segmented, 6 casillas numéricas segmentadas con pegado inteligente, temporizador regresivo de 600s, compresión Canvas HTML5 (<= 1200px) y tokens semánticos accesibles.
- **Barrera Server-to-Client (`npm run test:flight`):** 2 archivos pasados, 5 tests verdes (0 objetos complejos cruzando la frontera de serialización Flight RSC hacia componentes clientes).
- **Suite Global Vitest (`npm test`):** 179 suites pasadas (7 skipped intencionales de integración externa de BD), 2,614 tests pasados, 0 fallos, 0 regresiones.

---

## 2. Hallazgos Auditados y Verificación de Criterios Críticos

0 hallazgos bloqueantes detectados.

### 2.1. Esquema de Datos y Persistencia Transaccional (`prisma/schema.prisma` y Migración)
- **Modelo `KioskOtp`:**
  - `codeHash` protegido con unicidad `@unique` e índices compuestos indexados (`[companyId, codeHash]` y `[expiresAt]`).
  - Claves foráneas vinculadas con integridad referencial en cascada (`Company` onDelete Cascade, `Branch` onDelete SetNull).
  - Migración SQL `20261118030000_add_kiosk_otp` limpia, no destructiva e idempotente con sentencias `IF NOT EXISTS`.

### 2.2. Seguridad Criptográfica y Mitigación de Fuerza Bruta
- **Generación y Hashing Criptoseguro (`src/lib/devices/kiosk-otp.ts`):**
  - Generación mediante `crypto.randomInt(100_000, 1_000_000)` garantizando entropía criptográfica uniforme.
  - Almacenamiento exclusivo del digest hash SHA-256 (`crypto.createHash("sha256")`); cero códigos en texto plano en la base de datos.
- **Aislamiento Multi-Tenant y TTL Estricto:**
  - Validación de empresa (`companyId`) y sucursal de origen en cada canje.
  - TTL estricto de 600 segundos (10 minutos) con expiración evaluada deterministamente en servidor.
  - Invalidación atómica previa: al solicitar un nuevo OTP para una sucursal, cualquier código anterior activo se marca como usado (`usedAt = now()`).
- **Defensa Perimetral Anti-Fuerza Bruta:**
  - Contador de intentos fallidos por IP y por registro.
  - Al 5.º intento fallido se activa bloqueo perimetral estricto con HTTP 429 (`TOO_MANY_ATTEMPTS`) y período de enfriamiento de 15 minutos (900s).

### 2.3. Pipeline de Dominio OCR y Validación Módulo 10 JCE
- **Algoritmo JCE Determinista (`src/lib/domain/ocr/cedula-ocr.ts`):**
  - Soporte de series dominicanas canónicas (402, 001, etc.) y patrones de 11 dígitos.
  - Evaluación obligatoria de chequeo matemático mediante `validateDominicanCedula()`.
  - Respuestas tipadas con HTTP 200 `{ isValid: false, error: "INVALID_CEDULA_CHECKSUM" }` ante discrepancias en el 11.° dígito, habilitando advertencia ambar sin bloquear la contingencia manual asistida.
  - Manejo de documentos ilegibles con HTTP 422 (`OCR_DOCUMENT_UNREADABLE`) y contingencia inmediata para completar datos manualmente.

### 2.4. Estándar Visual Baseline Web (HV-FE-001) y Accesibilidad WCAG 2.1 AA
- **Primitivas Estándar sin Dependencias Externas:**
  - Modal de generación de OTP implementado con elemento estándar HTML5 `<dialog>` (`.showModal()`, `.close()`, cierre por backdrop y tecla `Escape`).
  - Captura y compresión en cliente con Canvas HTML5 (escalado a max 1200px y compresión WebP/JPEG <= 300 KB).
  - Casillas segmentadas en `/pair` con 6 inputs nativos (`type="text"`, `inputMode="numeric"`, `pattern="[0-9]*"`, `maxLength="1"`, `autocomplete="one-time-code"`), navegación bidireccional (Backspace, flechas) y pegado inteligente (`onPaste`).
  - Blindaje estricto de botones de acción con `type="button"` (cero `type="submit"` que causen recarga involuntaria en dispositivos móviles).
  - Cero clases `dark:` no semánticas; uso exclusivo de tokens semánticos CSS (`bg-surface`, `bg-card`, `text-fg`, `border-border`, `focus-visible:ring-brand`).

---

## 3. Matriz de Auditoría Exhaustiva

| Dimensión Auditada | Evaluación | Evidencia / Comportamiento Observado |
| :--- | :---: | :--- |
| **Auditoría Patrones Legados** | **CONFORME** | `legacy_web_scan: "PASSED"` certificado por `modern-web-guidance`. 0 patrones legados en código de la feature. |
| **Primitiva Nativa `<dialog>`** | **CONFORME** | `DeviceOtpModal` implementa `<dialog>` nativo con backdrop y cierre accesible por Escape (`HV-FE-001`). |
| **Casillas Segmentadas OTP** | **CONFORME** | 6 inputs semánticos universales con autofoco secuencial y pegado inteligente en `pair-client.tsx`. |
| **Módulo 10 JCE Determinista** | **CONFORME** | Validación matemática exacta de cédula dominicana y extracción heurística en `cedula-ocr.ts`. |
| **Protección Anti-Fuerza Bruta** | **CONFORME** | Bloqueo perimetral HTTP 429 con 15 min de enfriamiento al alcanzar 5 intentos erróneos (`kioskOtpRateLimiter`). |
| **Aislamiento Multi-Tenant** | **CONFORME** | Validación estricta por `companyId` y sucursal activa (`active: true`); rechazo 409 ante sucursal inactiva. |
| **Compresión Canvas HTML5** | **CONFORME** | Escalado nativo a <= 1200px y compresión <= 300 KB en `/onboarding/[token]`. |
| **Frontera Flight RSC** | **CONFORME** | 5 tests Flight ejecutados y 100% aprobados; 0 fugas de objetos complejos hacia componentes cliente. |
| **No-Regresión Global** | **CONFORME** | 100% verde en suite global (`npm test` con 2,614 tests vitest pasados en 179 archivos). |

---

## 4. Veredicto Final

**LISTO PARA MERGE**

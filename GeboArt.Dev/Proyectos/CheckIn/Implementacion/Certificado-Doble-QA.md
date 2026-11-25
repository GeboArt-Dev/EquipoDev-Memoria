---
tipo: certificacion-qa
proyecto: "CheckIn"
etapa_respira: "Implementacion"
estado: "APROBADO"
fecha: "2026-11-19"
cobertura_tests_software: 100
total_tests_software: 2798
test_files_software: 190
flight_tests_software: 5
legacy_web_scan: "PASSED"
auditoria_politicas_ads: "100% CUMPLIMIENTO"
variantes_ab_creativos: 2
referencia_auditoria_politicas: "[[Implementacion/Auditoria-QA-Politicas-y-Compliance]]"
referencia_qa_software: "[[QA/QA - auto-onboarding-biometria-kiosco-colaboradores]]"
referencia_qa_adr032: "[[QA/QA - Certificado-Laboral-Salida-Art70]]"
referencia_qa_adr033: "[[QA/QA - Semanas-Partidas-Horas-Extras]]"
referencia_qa_adr034: "[[QA/QA - Estandarizacion-PWA-Modo-Quiosco-Fullscreen]]"
tags: ["CheckIn", "implementacion", "doble-qa", "qa-director", "qa-engineer", "ley-172-13", "meta-capi", "adr032", "adr033", "adr034", "pwa", "kiosk"]
---

# Certificado de Doble QA e Implementación: CheckIn

Enlace al proyecto: [[CheckIn]] · [[Inicio]] · [[Sistema/ADR-Hibrido]] · [[Estructura/Narrativa-y-Microcopy]] · [[Implementacion/Auditoria-QA-Politicas-y-Compliance]] · [[QA/QA - auto-onboarding-biometria-kiosco-colaboradores]] · [[QA/QA - Certificado-Laboral-Salida-Art70]] · [[QA/QA - Semanas-Partidas-Horas-Extras]] · [[QA/QA - Estandarizacion-PWA-Modo-Quiosco-Fullscreen]]  
Fecha de Emisión Original: 2026-11-08  
Fecha de Actualización ADR 032: 2026-11-18  
Fecha de Certificación ADR 033: 2026-11-18  
Fecha de Certificación Final ADR 034: 2026-11-19  
Iniciativa: "Evolución de la Experiencia de Usuario, Cumplimiento Laboral Dominicano y Operativa de la Plataforma CheckIn"  

---

## 1. Alcance de la Implementación (Software y Marketing)

- **Ingeniería de Software**:
  1. Auto-onboarding guiado desatendido en PWA móvil (`/onboarding/[token]`).
  2. Motor OCR de Cédula Dominicana con normalización y verificación algorítmica Módulo 10 JCE.
  3. Captura de biometría facial, cifrado simétrico AES-256-GCM y signed URLs de 15 minutos en Supabase Storage privado.
  4. Enrolamiento seguro de terminales y quioscos por desafío OTP de 6 dígitos numéricos.
  5. Evolución semántica del módulo a *"Colaboradores"* (`/admin/colaboradores`) sin migraciones destructivas (`@@map("Employee")`).
  6. **Certificado Laboral de Salida (Art. 70 CT - ADR 032)**: Generación fáctica estandarizada en 1 clic de constancia laboral con los 4 literales legales de orden público, pureza fáctica anti-causales, compilador vectorial PDFKit Letter con membrete institucional, huella digital SHA-256 inmutable y modal nativo `<dialog>` accesible con Container Queries (`@container`).
  7. **Reglas de Semanas Partidas en Horas Extras RD (Week-Spanning - ADR 033)**: Motor de cálculo semanal continuo Lunes-Domingo (Art. 147 CT), arrastre estricto $W_1 \rightarrow W_2$, escalón progresivo a 68h (35% y 100%, Art. 203 CT), turnos nocturnos mixtos cruzando medianoche (factor 1.15, Art. 158 CT), feriados no computables al ordinario (Art. 205 CT), snapshot de auditoría `RD-week-spanning@2026-11` e inmutabilidad contable ante períodos cerrados (`PERIOD_CLOSED_IMMUTABLE`).
  8. **Estandarización PWA Modo Quiosco Fullscreen (ADR 034)**: Manifiesto web canónico (`manifest.ts`), metadatos Apple iOS (`appleWebApp`, `viewportFit: cover`), Service Worker determinista (`public/sw.js` < 5 KB) con Network-Only estricto para `/api/*` (Ley 172-13), página offline institucional (`public/offline-kiosk.html`), hook `usePwaInstall`, modal interactivo accesible `<dialog>`, banner responsivo `@container` y blindaje táctil en `/kiosk` (`overscroll-y-none`, `touch-manipulation`, `select-none`).
- **Marketing de Producto y Comunicaciones**:
  1. Narrativa institucional y de producto eliminando terminología punitiva.
  2. Matriz de variantes A/B en invitaciones transaccionales WhatsApp y correo electrónico.
  3. Cláusula de consentimiento informado explícito bajo la Ley Dominicana 172-13 y Código de Trabajo (Ley 16-92).
  4. Tracking server-side Meta Conversions API (CAPI) y webhooks CRM con hashing criptográfico HMAC-SHA256.

---

## 2. Dictamen de QA de Software (`qa-engineer`)

- **Estado ADR 032**: **APROBADO** `[Seguro]`.
- **Estado ADR 033**: **APROBADO** `[Seguro]`.
- **Estado ADR 034**: **APROBADO** `[Seguro]`. Subsanado hallazgo `BUG-CHECKIN-ADR034-001` sin regresiones.
- **Cobertura de Pruebas Unitarias e Integración**:
  - Suites específicas de ADR 034: 42 de 42 aprobadas (22 en `tests/qa-adr034-pwa-backend.test.ts` y 20 en `tests/qa-adr034-pwa-ui.test.tsx`).
  - Suite Global Vitest: 2,798 aprobadas, 0 fallidas, 43 omitidas (190 archivos aprobados, 0 fallidos, 7 omitidos - 100% de éxito).
  - Verificación de consistencia H2 en `tests/qa-rediseno.test.ts`: 42 de 42 aprobadas (100%).
  - Vitest Flight: 5 de 5 pruebas aprobadas (100% en 2 archivos).
- **TypeScript & Build**: 0 errores en compilación estricta con Turbopack (`tsc --noEmit`).
- **Auditoría Automatizada Modern Web Guidance**: `legacy_web_scan: "PASSED"` (0 violaciones en componentes y librerías de la feature).
- **Seguridad y Privacidad (Ley 172-13)**: Network-Only estricto sin cacheo en Service Worker para peticiones `/api/*`.
- **Informes Completos de Software**:
  - [[QA/QA - auto-onboarding-biometria-kiosco-colaboradores]]
  - [[QA/QA - Certificado-Laboral-Salida-Art70]]
  - [[QA/QA - Semanas-Partidas-Horas-Extras]]
  - [[QA/QA - Estandarizacion-PWA-Modo-Quiosco-Fullscreen]]

---

## 3. Dictamen de QA de Políticas y Compliance (`qa-director`)

**DICTAMEN: APROBADO `[Seguro]`.**

La auditoría vinculante realizada por la Dirección de Control de Calidad y Políticas certifica:
1. **Cumplimiento Pleno de la Ley 172-13**:
   - Consentimiento informado explícito e inalterable registrado con versión (`2026.1`) y timestamp UTC en base de datos.
   - Prohibición de almacenamiento público; fotos protegidas en Supabase Storage privado y accesibles solo mediante Signed URLs de 900s (15 min).
   - Invariante estricto en Service Worker PWA (ADR 034): Network-Only para endpoints `/api/*`, cero persistencia en CacheStorage o IndexedDB de biometría, selfies o credenciales.
2. **Cumplimiento del Código de Trabajo Dominicano (Ley 16-92)**:
   - Registro fidedigno de jornada laboral para el cálculo justo de horas ordinarias y extras.
   - Transparencia en condiciones salariales y retenciones reglamentarias (TSS / DGII).
   - Inviolabilidad del Principio de Pureza Fáctica del Art. 70 CT (cero causas de terminación ni juicios de valor en certificados de salida).
   - Inviolabilidad de la semana laboral de 44 horas como unidad indivisible (Art. 147 CT) y liquidación fáctica de horas suplementarias al 35% y extraordinarias al 100% (Art. 203 CT).
3. **Brand Safety y Políticas de Meta Ads / WhatsApp Cloud API**:
   - Cero afirmaciones engañosas o promesas exageradas (*misleading claims*).
   - Mensajería categorizada como `UTILITY` conforme a las políticas de Meta Business.
   - Protección estricta de datos PII: Cédulas y fotos excluidas de webhooks externos y analítica comercial; emails y teléfonos transmitidos bajo hash SHA-256 para Meta CAPI.
4. **Guardrails de Marca Tête**:
   - Erradicación del término "Empleado" y sustitución sistemática por "Colaborador". Tono respetuoso, empático y directo.

*Documento de Auditoría Exhaustiva*: [[Implementacion/Auditoria-QA-Politicas-y-Compliance]].

---

## 4. Matriz de Variantes A/B Producidas

| Experimento | Variante A (Control) | Variante B (Retador) | Métrica Clave | Dictamen QA |
|---|---|---|---|:---:|
| **Invitación WhatsApp** | Enfoque Cálido y Directo | Enfoque Institucional Guiado con Pasos | `CTR_4h` / `Onboarding_CVR` | **APROBADO** |
| **Email Transaccional** | Asunto Cálido: *"👋 Bienvenido/a a {{empresa}}..."* | Asunto Formal: *"[Acceso Oficial] Completa tu alta..."* | Open Rate / CTR | **APROBADO** |
| **Call to Action Onboarding** | *"Empezar ahora (toma 3 min)"* | *"Iniciar mi registro seguro"* | Conversión Pantalla 0 | **APROBADO** |
| **Revisión Cédula OCR** | *"Todo está correcto, continuar"* | *"Confirmar mis datos"* | Drop-off Pantalla 2 | **APROBADO** |

---

## 5. Certificación Específica de Software: ADR 032 (Art. 70 CT)

| Dimensión Auditada | Estándar Evaluado | Estado |
|---|---|:---:|
| **Pureza Fáctica** | Invariante de exclusión taxativa de causales de terminación (Arts. 75, 88, 96 CT) y juicios de conducta | **APROBADO** |
| **Literales Legales** | Fechas de entrada y salida, cargo y salario ordinario en cifras (RD$) y letras mayúsculas con centavos | **APROBADO** |
| **Compilación PDF** | 1 página Letter vectorial con membrete patronal, RNC, casilla de firma y digest SHA-256 | **APROBADO** |
| **Primitivas UI Baseline** | Modal nativo `<dialog>`, Container Queries `@container`, cero prefijos `dark:`, foco visible y touch targets $\ge 44\text{px}$ | **APROBADO** |
| **Bloqueo Preventivo** | Detección y bloqueo visual/API ante colaboradores con salario nulo o activos regulares sin egreso | **APROBADO** |
| **Seguridad y Auditoría** | Aislamiento multi-tenant hermético 404, RBAC 401/403 e inserción en `AuditLog` (`EXIT_CERTIFICATE_ART70_GENERATED`) | **APROBADO** |

---

## 6. Auditoría Específica de Software: ADR 033 (Semanas Partidas - Horas Extras RD)

| Dimensión Auditada | Estándar Evaluado | Estado |
|---|---|:---:|
| **Semana Indivisible** | Art. 147 CT: 44h semanales Lunes-Domingo sin partición artificial a 22h ni reinicio a cero en Q2 | **APROBADO** |
| **Atribución Pro-Rata** | Arrastre fáctico $W_1 \rightarrow W_2$ con imputación de horas ordinarias y extras por día civil sin duplicidad | **APROBADO** |
| **Escalón Progresivo** | Art. 203 CT: 35% de 44h a 68h acumuladas; 100% sobre 68h respetando la continuidad semanal | **APROBADO** |
| **Turnos Nocturnos y Feriados** | División de turnos cruzando medianoche (22:00-06:00) con plus 15% nocturno y feriados al 100% sin afectar cupo ordinario | **APROBADO** |
| **Identidad Matemática** | $W_1 + W_2 \equiv \text{Semana corrida}$ con 0.00% de tolerancia matemática | **APROBADO** |
| **Snapshot y Trazabilidad** | Snapshot canónico `RD-week-spanning@2026-11` con bitácora `dailyLog` de 7 días y badges descriptivos | **APROBADO** |
| **Seguridad e Inmutabilidad** | RBAC (`requireManager()`), Multi-Tenant y bloqueo `PERIOD_CLOSED_IMMUTABLE` ante períodos cerrados | **APROBADO** |
| **UI Drawer Baseline** | Elemento nativo `<dialog>`, `@container`, accesibilidad WCAG 2.1 AA, 5 estados de interfaz cubiertos | **APROBADO** |
| **Consistencia Global de Suite** | Ausencia de regresiones en la suite global de pruebas (`npm test`) y diseño (`tests/qa-rediseno.test.ts`) | **APROBADO** |

---

## 7. Auditoría Específica de Software: ADR 034 (Estandarización PWA Modo Quiosco Fullscreen)

| Dimensión Auditada | Estándar Evaluado | Estado |
|---|---|:---:|
| **Manifiesto Web (`manifest.ts`)** | `display: standalone`, `start_url: /kiosk`, `background_color: #0F172A`, iconos 192, 512 y maskable | **APROBADO** |
| **Metadatos Apple (`layout.tsx`)** | `appleWebApp.capable: true`, `statusBarStyle: black-translucent`, `viewportFit: cover` | **APROBADO** |
| **Service Worker (`public/sw.js`)** | Vanilla JS < 5 KB, `skipWaiting()`, `clients.claim()`, Cache-First para static assets | **APROBADO** |
| **Invariante de Privacidad (Ley 172-13)** | Network-Only estricto para `/api/*` (cero persistencia de selfies, biometría o credenciales) | **APROBADO** |
| **Página Offline y Resiliencia** | `public/offline-kiosk.html` funcional con reconexión reactiva en evento `online` | **APROBADO** |
| **Blindaje Táctil en Quiosco** | `overscroll-y-none`, `touch-manipulation`, `select-none` en `/kiosk` y `/pair` | **APROBADO** |
| **Hook React y Asistencia** | `usePwaInstall` con detección reactiva de standalone y captura de `beforeinstallprompt` | **APROBADO** |
| **Accesibilidad de Foco UI** | Modal `<dialog>` accesible sin clases no permitidas (`focus:outline-none` removido) bajo WCAG 2.1 AA y regla H2 | **APROBADO** |
| **Suite Global Vitest** | 190 suites y 2,798 pruebas aprobadas al 100% (0 fallos) en CI/CD | **APROBADO** |

---

## 8. Veredicto Final de Habilitación para Despliegue

```
┌────────────────────────────────────────────────────────────────────────┐
│                        VEREDICTO QA: APROBADO                          │
│                                                                        │
│   [✔] Certificación Base e Implementación: APROBADO                    │
│   [✔] Certificación ADR 032 (Art. 70 CT): APROBADO                     │
│   [✔] Certificación ADR 033 (Semanas Partidas Horas Extras): APROBADO  │
│   [✔] Certificación ADR 034 (PWA Modo Quiosco Fullscreen): APROBADO    │
│   [✔] Legacy Web Guidance Scan: PASSED (0 violaciones en feature)      │
│   [✔] Suites Específicas ADR 034: 42/42 tests pasados (100%)           │
│   [✔] Vitest Flight: 5/5 tests pasados (100%)                          │
│   [✔] Suite Global (npm test): 190 archivos / 2,798 tests pasados      │
│   [✔] Cumplimiento Legal (Ley 172-13 y Ley 16-92): 100%                │
│   [✔] Bugs Abiertos: 0                                                 │
└────────────────────────────────────────────────────────────────────────┘
```

**RESOLUCIÓN**: Se otorga el **CERTIFICADO FORMAL DE DOBLE QA** vinculante para la iniciativa integral de CheckIn, habilitando el despliegue a producción de las nuevas capacidades de PWA Modo Quiosco Fullscreen (ADR 034), Semanas Partidas de Horas Extras (ADR 033), Certificado Laboral Art. 70 CT (ADR 032) y Auto-Onboarding Biométrico.

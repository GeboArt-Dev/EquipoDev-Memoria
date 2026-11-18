---
tipo: certificacion-qa
proyecto: "CheckIn"
etapa_respira: "Implementacion"
estado: "APROBADO"
fecha: "2026-11-18"
cobertura_tests_software: 100
total_tests_software: 2725
test_files_software: 186
flight_tests_software: 5
legacy_web_scan: "PASSED"
auditoria_politicas_ads: "100% CUMPLIMIENTO"
variantes_ab_creativos: 2
referencia_auditoria_politicas: "[[Implementacion/Auditoria-QA-Politicas-y-Compliance]]"
referencia_qa_software: "[[QA/QA - auto-onboarding-biometria-kiosco-colaboradores]]"
referencia_qa_adr032: "[[QA/QA - Certificado-Laboral-Salida-Art70]]"
tags: ["CheckIn", "implementacion", "doble-qa", "qa-director", "qa-engineer", "ley-172-13", "meta-capi", "adr032", "art70-ct"]
---

# Certificado de Doble QA e Implementación: CheckIn

Enlace al proyecto: [[CheckIn]] · [[Inicio]] · [[Sistema/ADR-Hibrido]] · [[Estructura/Narrativa-y-Microcopy]] · [[Implementacion/Auditoria-QA-Politicas-y-Compliance]] · [[QA/QA - auto-onboarding-biometria-kiosco-colaboradores]] · [[QA/QA - Certificado-Laboral-Salida-Art70]]  
Fecha de Emisión Original: 2026-11-08  
Fecha de Actualización y Certificación ADR 032: 2026-11-18  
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
- **Marketing de Producto y Comunicaciones**:
  1. Narrativa institucional y de producto eliminando terminología punitiva.
  2. Matriz de variantes A/B en invitaciones transaccionales WhatsApp y correo electrónico.
  3. Cláusula de consentimiento informado explícito bajo la Ley Dominicana 172-13 y Código de Trabajo (Ley 16-92).
  4. Tracking server-side Meta Conversions API (CAPI) y webhooks CRM con hashing criptográfico HMAC-SHA256.

---

## 2. Dictamen de QA de Software (`qa-engineer`)

- **Estado**: **APROBADO** `[Seguro]`.
- **Cobertura Global de Pruebas Automatizadas**: 100% en suites críticas (2,725 tests aprobados en 186 archivos de prueba en Vitest + 5 tests en Vitest Flight).
- **TypeScript & Build**: 0 errores en compilación estricta con Turbopack (`tsc --noEmit` y `next build`).
- **Auditoría Automatizada Modern Web Guidance**: `legacy_web_scan: "PASSED"` (0 violaciones de estándares web modernos).
- **Seguridad Multi-Tenant y RBAC**: Aislamiento estricto por `companyId` en Prisma y validación de sesiones directivas (`requireManager()`).
- **Informes Completos de Software**:
  - [[QA/QA - auto-onboarding-biometria-kiosco-colaboradores]]
  - [[QA/QA - Certificado-Laboral-Salida-Art70]]

---

## 3. Dictamen de QA de Políticas y Compliance (`qa-director`)

**DICTAMEN: APROBADO `[Seguro]`.**

La auditoría vinculante realizada por la Dirección de Control de Calidad y Políticas certifica:
1. **Cumplimiento Pleno de la Ley 172-13**:
   - Consentimiento informado explícito e inalterable registrado con versión (`2026.1`) y timestamp UTC en base de datos.
   - Prohibición de almacenamiento público; fotos protegidas en Supabase Storage privado y accesibles solo mediante Signed URLs de 900s (15 min).
   - Plantillas faciales cifradas con AES-256-GCM en el servidor antes de persistencia.
2. **Cumplimiento del Código de Trabajo Dominicano (Ley 16-92)**:
   - Registro fidedigno de jornada laboral para el cálculo justo de horas ordinarias y extras.
   - Transparencia en condiciones salariales y retenciones reglamentarias (TSS / DGII).
   - Inviolabilidad del Principio de Pureza Fáctica del Art. 70 CT (cero causas de terminación ni juicios de valor en certificados de salida).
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

## 6. Veredicto Final de Habilitación para Despliegue

```
┌────────────────────────────────────────────────────────────────────────┐
│                   VEREDICTO DOBLE QA: APROBADO                         │
│                                                                        │
│   [✔] QA Software (qa-engineer): 100% verde (2,725 tests / 186 suites) │
│   [✔] Legacy Web Guidance Scan: PASSED (0 violaciones)                │
│   [✔] Certificación ADR 032 (Art. 70 CT): Pureza Fáctica Certificada  │
│   [✔] QA Políticas (qa-director): 100% cumplimiento normativo         │
│   [✔] Variantes A/B Obligatorias: Verificadas e instrumentadas         │
│   [✔] Protección de Datos: Ley 172-13 y Ley 16-92 certificadas        │
└────────────────────────────────────────────────────────────────────────┘
```

**RESOLUCIÓN**: Los entregables de la Etapa I (Implementación) y la extensión normativa ADR 032 quedan formalmente **APROBADOS** y certificados para proceder a la revisión de la CEO y dar paso a la **Etapa R (Resultados)** de la Metodología Oficial RESPIRA® `[Seguro]`.

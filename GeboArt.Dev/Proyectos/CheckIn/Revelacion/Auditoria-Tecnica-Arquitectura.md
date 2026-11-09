---
tipo: auditoria-tecnica
proyecto: CheckIn
fase: R-Revelacion
rol: Software-Architect
fecha: 2026-11-08
tags: [checkin, arquitectura, revelacion, rrhh, ocr, biometria, onboarding]
---

# Auditoría Técnica e Infraestructura: Evolución CheckIn (Auto-Onboarding, OCR, Biometría y Expediente RRHH)

## Diagnóstico Técnico Sintético

La plataforma CheckIn presenta una base arquitectónica madura y desacoplada en Next.js 16 (App Router / Turbopack), React 19 y Prisma 6 con PostgreSQL (Supabase), complementada con una suite de 1,507 pruebas unitarias e integración en Vitest; sin embargo, la incorporación de auto-onboarding con OCR de cédulas dominicanas, enrolamiento biométrico facial real, expediente de RRHH y fingerprinting con OTP introduce nuevos requerimientos de almacenamiento seguro (S3/Supabase Storage), servicios de visión computacional y estrategia de migración no disruptiva para el refactor de "Empleados" a "Colaboradores".

---

## 1. Evaluación de los 4 Ejes Técnicos y Semáforos de Madurez

| Eje Técnico | Semáforo | Calibración | Diagnóstico y Cuello de Botella |
| :--- | :---: | :---: | :--- |
| **Stack y Arquitectura** | 🟡 **Amarillo** | `[Seguro]` | Arquitectura multi-tenant sólida basada en aislamiento estricto por `companyId`. Dominio puro testeable (`src/lib/domain/`). **Cuello de botella:** El backend se ejecuta en funciones serverless de Netlify (AWS Lambda con límite de tamaño de bundle de 50 MB y timeout de 10-26s). Cargar modelos pesados de deep learning (como TensorFlow/ONNX o Tesseract WebAssembly) en el servidor generará `Task timed out` y sobrecostos de cold start. Se requiere delegar la inferencia en APIs cloud especializadas o cliente web ligero. |
| **UX y Usabilidad Técnica** | 🟢 **Verde** | `[Probable]` | Sistema de diseño coherente basado en Tailwind CSS v4, componentes accesibles con soporte de navegación por teclado y formularios controlados/no controlados con validación Zod. El flujo de corrección asistida OCR y captura de documentos/selfies exigirá componentes especializados de cámara web (HTML5 MediaDevices API) con guías visuales de encuadre (overlay SVG) y feedback de iluminación en tiempo real. |
| **Calidad y Seguridad** | 🟡 **Amarillo** | `[Seguro]` | Implementación previa de cifrado simétrico AES-256-GCM (`src/lib/domain/biometrics/crypto.ts`) para plantillas biométricas y cookies httpOnly con JWT (`jose`). **Riesgos críticos:** La custodia de imágenes de cédulas de identidad (anverso/reverso) y selfies bajo la Ley Dominicana 172-13 sobre Protección de Datos de Carácter Personal exige almacenamiento en buckets privados con URLs prefirmadas de vida corta (15 min), cifrado en reposo y consentimiento informado explícito y auditable antes de cualquier captura. |
| **Rendimiento y Escalabilidad** | 🟡 **Amarillo** | `[Probable]` | Las consultas transaccionales de Prisma están optimizadas con índices compuestos (`companyId, cedula`, `companyId, status`). **Cuello de botella:** El procesamiento de imágenes de alta resolución (3-10 MB capturadas por smartphones modernos) puede saturar el ancho de banda y la memoria de las funciones serverless de Next.js si se reciben en Base64 directamente en la API. Debe implementarse compresión y reescalado en el navegador (WebP/Canvas) a un máximo de 1200px / <1 MB antes de la transmisión. |

---

## 2. Análisis de Viabilidad Técnica por Pilar de la Iniciativa

### 2.1. Flujo de Invitación Digital y Auto-Onboarding
- **Estado Actual:** `[Seguro]` Existe el modelo `EmployeeInvitation` en Prisma (`tokenHash`, `expiresAt`, `usedAt`, `sentToEmail`).
- **Solución Recomendada:** 
  - Token criptográfico de 256 bits (SHA-256) generado en servidor con TTL estricto (ej. 72 horas).
  - Endpoint público de canje: `GET /onboarding?token=...` validado mediante Server Actions / Server Components con Suspense streaming para prevenir Hydration Mismatch.
  - El canje bloquea el token contra uso concurrente mediante transacción transaccional atómica en PostgreSQL (`UPDATE ... SET usedAt = now() WHERE usedAt IS NULL`).

### 2.2. OCR y Verificación de Cédula Dominicana
- **Estado Actual:** `[Seguro]` No existe motor de OCR ni captura de documentos de identidad en el repositorio.
- **Alternativas Evaluadas:**
  1. *Tesseract.js / OCR en Servidor:* `[Seguro]` Descartado por consumo de CPU/RAM excesivo en Netlify Serverless (genera OOM) y baja precisión con fondos holográficos de la cédula dominicana.
  2. *OCR en Navegador (Tesseract.js WASM):* `[Probable]` Descarga un bundle WASM de más de 15 MB en dispositivos móviles de colaboradores, degradando la experiencia en redes 3G/4G pyme.
  3. *Servicio Cloud Gestionado (Google Cloud Vision API / AWS Textract / Proveedor ID especializado):* `[Seguro]` **Opción elegida.** Envío directo de imagen comprimida optimizada a API de OCR que retorna el texto crudo. Un parser determinista regex (`src/lib/domain/ocr/cedula-parser.ts`) extrae: Cédula (formato `\d{3}-\d{7}-\d{1}`), Nombres, Apellidos, Fecha de Nacimiento y Vencimiento.
- **Flujo Asistido:** Pantalla interactiva que presenta los datos extraídos junto a la foto del documento, permitiendo al colaborador corregir manualmente cualquier campo antes de guardar. Validación cruzada de la cédula mediante el algoritmo de Módulo 10 dominicano (`validateCedula` ya existente en `src/lib/admin/validation.ts`).

### 2.3. Biometría Facial y Foto de Perfil
- **Estado Actual:** `[Seguro]` Existe `MockFaceBiometricService`, `encryptBiometricTemplate` y campos `faceTemplateEnc`, `biometricConsentAt`. Falta extracción real de embeddings faciales y enrolamiento inicial.
- **Solución Técnica:**
  - Captura con liveness pasivo/activo en cliente (detección de parpadeo o enfoque con `@vladmandic/face-api` o MediaPipe Face Mesh ligero en browser).
  - Extracción de embedding facial (vector de 128 o 512 flotantes). El vector se normaliza y se cifra con AES-256-GCM antes de persistirse en `faceTemplateEnc` de PostgreSQL.
  - La selfie de alta calidad se optimiza a WebP (800x800) y se almacena en Supabase Storage privado (`companies/{companyId}/collaborators/{id}/profile.webp`), guardando la referencia para la foto de perfil del colaborador.

### 2.4. Expediente de RRHH Centralizado
- **Estado Actual:** `[Seguro]` La tabla `Employee` carece de repositorio de documentos adjuntos y datos personales ampliados.
- **Propuesta de Modelo:**
  - Nueva entidad `CollaboratorDocument`:
    ```prisma
    model CollaboratorDocument {
      id             String   @id @default(cuid())
      companyId      String
      collaboratorId String
      type           DocumentType // CEDULA_FRONT, CEDULA_BACK, CONTRACT, MEDICAL_CERT, OTHER
      storageKey     String   // bucket privado Supabase Storage
      fileName       String
      fileSize       Int
      mimeType       String
      status         DocumentStatus @default(PENDING_REVIEW) // PENDING_REVIEW, APPROVED, REJECTED
      rejectionReason String?
      extractedData  Json?    // Datos extraídos por OCR
      reviewedById   String?
      reviewedAt     DateTime?
      createdAt      DateTime @default(now())
      updatedAt      DateTime @updatedAt
    }
    ```
  - Vista en panel administrativo: Pestaña "Expediente" dentro del detalle del colaborador con visor de documentos mediante URLs firmadas efímeras (15 min) y timeline de auditoría de aprobaciones.

### 2.5. Registro de Dispositivos Fijos y Device Fingerprinting
- **Estado Actual:** `[Seguro]` `Device` y `DeviceEnrollmentToken` soportan quioscos con tokens efímeros (120 s) y cookie `checkin_kiosk_session` (90 días). El campo `deviceFingerprint` actualmente recibe únicamente el `navigator.userAgent`.
- **Fortalecimiento:**
  - Cálculo de huella persistente determinista en el cliente combinando: Canvas hash, WebGL renderer, resolución/color depth, audio context fingerprint y un identificador UUID persistido en `localStorage` / `IndexedDB`.
  - Verificación en backend: Detección de discrepancia anómala de huella (ej. cambio drástico de OS/arquitectura bajo la misma sesión de quiosco).
  - Desafío OTP por Correo: Al enrolar un dispositivo fijo o detectar un cambio sospechoso en la huella, el sistema genera un código de 6 dígitos con expiración de 5 minutos enviado al correo registrado de la empresa/sucursal mediante el servicio de notificaciones corporativas.

### 2.6. Renombramiento y Refactor: "Empleados" ➔ "Colaboradores"
- **Riesgo Identificado:** `[Seguro]` Renombrar la tabla en PostgreSQL y el modelo Prisma directamente puede causar caídas de servicio, rotura de FKs en tablas históricas (`Punch`, `ShiftAssignment`, `PayrollItem`, `AuditLog`) y conflicto con migraciones en producción.
- **Estrategia Cero-Downtime:**
  1. *Fase 1 (Semántica y UI):* Renombrar rutas del panel (`/admin/colaboradores`), labels de interfaz, breadcrumbs, navegación (`src/lib/admin/modules.ts`) y mensajes al usuario. Mantener redirección 301/308 desde `/admin/empleados` hacia `/admin/colaboradores`.
  2. *Fase 2 (Capa de Negocio y Tipos):* Introducir alias TypeScript y repositorios semánticos `collaboratorsService` que consuman el modelo `db.employee`.
  3. *Fase 3 (Persistencia Segura):* Si se requiere el cambio en Prisma, utilizar directiva de mapeo:
     `model Collaborator { ... @@map("Employee") }`
     Esto actualiza el código TypeScript y Prisma Client a "Collaborator" sin alterar el nombre físico de la tabla en PostgreSQL ni requerir un `ALTER TABLE ... RENAME` destructivo en producción.

---

## 3. Matriz de Riesgos y Cuellos de Botella Técnicos

| Riesgo | Probabilidad | Impacto | Estrategia de Mitigación |
| :--- | :---: | :---: | :--- |
| **OOM o Timeout por inferencia de OCR/Biometría en Netlify** | Alta | Crítico | Pre-procesamiento de imagen en cliente (Canvas WebP ≤ 1200px) y delegación del OCR en API cloud asíncrona o con timeout controlado (< 5s). |
| **Vulneración de Datos Biométricos (Ley 172-13)** | Media | Crítico | Cifrado AES-256-GCM estricto para embeddings. Nunca almacenar selfies en buckets públicos. Generación obligatoria de firmas efímeras y consentimiento informado versionado. |
| **Rotura de Integridad Referencial por Rename** | Media | Alto | Uso de `@@map("Employee")` en Prisma para preservar la tabla física sin migraciones invasivas ni bloqueos de lectura/escritura. |
| **Spoofing / Suplantación en Device Fingerprinting** | Media | Medio | Complementar huella web con almacenamiento en IndexedDB protegido y desafío obligatorio OTP por correo corporativo. |

---

## 4. Estado de Preparación para Etapas Posteriores

- **Prerrequisito para Etapa E (Estructura):** Arquitectura de flujos UX definida para onboarding móvil y corrección asistida.
- **Prerrequisito para Etapa S (Sistema):** Elaboración de ADR técnico formal integrando los esquemas de Prisma para `CollaboratorDocument`, endpoints de OCR y contratos de API de invitación.

*Auditoría técnica formalizada por el Software Architect en la Etapa R de la Metodología RESPIRA®.*

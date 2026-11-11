---
tags: [CheckIn, adr]
tipo: adr
proyecto: CheckIn
estado: propuesto
fecha: 2026-11-08
---
# ADR 014 - Sistema de Colaboradores, Onboarding con OCR Cédula, Biometría Facial y Enrolamiento OTP

Enlace al proyecto: [[CheckIn]] · [[GeboArt.Dev/Proyectos/CheckIn/CheckIn|Inicio]] · [[Sistema/ADR-Hibrido|ADR Híbrido Oficial (Etapa S)]]  
Estado: Propuesto para aprobación del dueño  
Fecha: 2026-11-08  
Autor: Arquitecto de Software  

---

> [!NOTE] Documento Canónico de la Etapa S (Sistema)
> La especificación técnica completa y los contratos de API oficiales se encuentran formalizados en [[Sistema/ADR-Hibrido]]. A continuación se presenta el resumen de decisiones arquitectónicas y contratos aprobados.

## 1. Contexto y Objetivos
1. **Flujo de Invitación Digital**: Generación de tokens criptográficos de 32 bytes con hash SHA-256 en base de datos (`EmployeeInvitation`), TTL de 48 horas y canje transaccional idempotente.
2. **OCR y Cédula Dominicana**: Inferencia desacoplada en Cloud para no impactar los límites serverless de Netlify, parser regex adaptado a la cédula de la JCE y validación algorítmica Módulo 10 con corrección asistida en 1 toque.
3. **Biometría Facial y Expediente RRHH**: Cifrado AES-256-GCM para la plantilla facial base (`faceTemplateEnc`), custodia de fotos en bucket privado de Supabase Storage con emisión de URLs firmadas de 15 minutos (900s), y registro inmutable de consentimiento bajo la Ley 172-13.
4. **Enrolamiento de Dispositivos por OTP**: Desafío de 6 dígitos numéricos con expiración de 10 minutos despachado al correo corporativo autorizado, huella de hardware (`deviceFingerprint`) y cookie `checkin_kiosk_session` con revocación instantánea (Kill-Switch).
5. **Mapeo de Base de Datos Cero-Downtime**: Transición semántica de `Employee` a `Collaborator` en Prisma ORM mediante `model Collaborator { ... @@map("Employee") }`, preservando intacta la estructura relacional de PostgreSQL.

---

## 2. Contratos de API REST

| Método | Endpoint | Acceso | Propósito |
|---|---|---|---|
| `POST` | `/api/collaborators/invite` | `ADMIN`, `HR` | Despacho de invitación mágica (WhatsApp / Email / Enlace) |
| `GET` | `/api/onboarding/[token]` | Público | Consulta de estado de invitación y datos de empresa |
| `POST` | `/api/onboarding/[token]/ocr` | Público | Procesamiento OCR anverso/reverso y validación Módulo 10 |
| `POST` | `/api/onboarding/[token]/complete` | Público | Canje atómico, firma Ley 172-13, PIN scrypt y selfie cifrada |
| `POST` | `/api/devices/otp/request` | `ADMIN`, `HR` | Solicitud de código de activación de 6 dígitos para quiosco |
| `POST` | `/api/devices/otp/verify` | Público (Kiosk) | Validación del código OTP, registro de dispositivo y emisión de cookie |
| `GET` | `/api/collaborators` | `ADMIN`, `HR` | Listado paginado con contadores vivos estilo Agendrix |
| `GET` | `/api/collaborators/[id]/dossier` | `ADMIN`, `HR` | Expediente digital de RRHH con URLs firmadas (15 min) |

---

## 3. Asignación del Plan de Implementación
- **Artefactos Backend & Seguridad**: Asignados a `backend-dev` (Prisma schema `Collaborator`, conector OCR Cloud, validación Módulo 10, endpoints REST y cifrado AES-256-GCM).
- **Componentes de Interfaz & Accesibilidad**: Asignados a `frontend-dev` (Flujo `/onboarding/[token]` mobile-first, cámara HTML5 con guías SVG, módulo `/admin/colaboradores`, drawer de expediente y pantalla `/pair`).
- **Aseguramiento de Calidad & Trazabilidad**: Asignados a `qa-engineer` (Pruebas unitarias de Módulo 10, pruebas de integración de endpoints, validación de permisos multi-tenant y actualización documental).

ADR listo para aprobación del dueño.

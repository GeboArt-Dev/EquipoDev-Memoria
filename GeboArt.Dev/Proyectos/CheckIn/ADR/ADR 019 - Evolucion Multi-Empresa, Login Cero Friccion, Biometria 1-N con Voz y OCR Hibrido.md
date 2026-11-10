---
tipo: adr
id: ADR-019
proyecto: CheckIn
estado: propuesto
fecha: 2026-11-10
tags: [checkin, adr, multi-tenant, biometria, ocr, tesseract, datatable, voz, cedula]
---

# ADR 019 — Evolución Multi-Empresa, Login Cero Fricción, Biometría 1:N con Voz, Tablas Batch y OCR Híbrido

## 1. Contexto
El dueño del producto definió 11 requerimientos estratégicos en [[GeboArt.Dev/Proyectos/CheckIn/Pendientes|Pendientes.md]] orientados a elevar la calidad, escalabilidad y facilidad de uso de **CheckIn**. Este ADR establece las decisiones de arquitectura y contratos técnicos para implementarlos en 5 etapas sin regresiones sobre los 1,561 tests existentes.

## 2. Decisiones Arquitectónicas Clave

### 2.1. Relación N:M Usuario-Empresa (`UserCompanyMembership`) — Punto 9
- Se mantiene `User.companyId` como puntero a la última empresa activa por retrocompatibilidad, y se añade la tabla `UserCompanyMembership`:
  - `userId`, `companyId`, `role` (`ADMIN | HR | SUPERVISOR`), `branchId?`, `isDefault`, `active`.
  - Restricción `@@unique([userId, companyId])`.
- El JWT (`SessionPayload`) conserva `companyId` representando el tenant activo. Al cambiar de empresa desde el icono `Store` (`CompanySwitcher` en `src/app/admin/shell/sidebar.tsx`), el Server Action `switchActiveCompany` verifica la membresía en BD, registra `COMPANY_SWITCH` en `AuditLog`, re-emite la cookie `checkin_session` y fuerza el remount por `key={activeCompanyId}`.

### 2.2. Resolución de Login de Colaborador por Código o Cédula sin Slug de Empresa — Puntos 4 y 5
- Se añaden los índices `@@index([cedula, active])` y `@@index([code, active])` en `Employee`.
- El endpoint/Server Action de pre-visualización de sucursal (`lookupEmployeeBranch`) aplica rate-limiting por IP y resuelve primero contra el contexto del dispositivo (`checkin_kiosk_session`, `checkin_device_token` o cookie `checkin_last_company`) y luego por coincidencia única global de Cédula (11 dígitos) o Código, devolviendo únicamente el nombre de la sucursal asignada.
- Tanto `/login` como `/kiosk` aceptan indistintamente `code` o `cedula` (`OR: [{ code: input }, { cedula: cleanDigits }]`).

### 2.3. Identificación Biométrica 1:N Acotada por Sucursal y Bienvenida por Voz — Punto 6
- La búsqueda 1:N se acota estrictamente a las plantillas activas (`faceTemplateEnc`) de la sucursal/empresa del dispositivo (`N <= 250`).
- Regla de decisión 1:N: distancia euclidiana $d_1 \le 0.45$ y margen de separación con el segundo candidato $d_2 - d_1 \ge 0.08$. Si $0.45 < d_1 \le 0.60$, solicita confirmación rápida de PIN (fallback seguro).
- Cooldown anti-doble-ponche: 60s en cliente y 180s en servidor por `employeeId`.
- Síntesis de voz mediante `window.speechSynthesis` (`es-DO` / `es-419`): pronuncia `"Bienvenido, [Primer Nombre]"` (`sex === 'M'`) o `"Bienvenida, [Primer Nombre]"` (`sex === 'F'`).

### 2.4. Estrategia OCR para Cédula Dominicana (`tesseract.js` WASM + Validación Oficial) — Puntos 8 y 11
- Se descarta instalar el binario nativo de SO (`tesseract-ocr` C++) en el backend por incompatibilidad con el runtime efímero de AWS Lambda / Netlify (límite de 50 MB).
- Se adopta un adaptador `CedulaOcrProvider` con preprocesamiento en `<canvas>` (recorte de ROIs de cédula, nombre, nacimiento y sexo + binarización de alto contraste) ejecutando **`tesseract.js` (WASM) en un WebWorker del cliente** ($0 USD de costo operativo), validando el número extraído con el algoritmo oficial de Cédula Dominicana del Punto 8 y permitiendo fallback Cloud Vision / edición asistida.

### 2.5. Modelo de Colaborador, Auditoría Obligatoria y Notificaciones — Puntos 1, 2, 3, 7 y 10
- **Colaborador (`Employee`)**: se agregan `email String?`, `birthDate DateTime? @db.Date`, `sex BiologicalSex?` (`M | F`) y soporte de periodicidades salariales (`HOURLY`, `WEEKLY`, `BIWEEKLY`, `MONTHLY`) en `payroll-engine.ts`.
- **Auditoría de Marcajes**: `approveSchema` y `bulkApproveSchema` exigen `note` obligatorio (5 a 500 caracteres), persistido en `Punch.reviewNote` y `AuditLog.after.note`, y visible como columna directa en `audit-view.tsx`.
- **Notificaciones (`Notification`)**: nuevo modelo en Prisma con Server Actions transaccionales para marcar como leída una (`markNotificationRead`), varias (`markNotificationsReadBatch`) o todas (`markAllNotificationsRead`).

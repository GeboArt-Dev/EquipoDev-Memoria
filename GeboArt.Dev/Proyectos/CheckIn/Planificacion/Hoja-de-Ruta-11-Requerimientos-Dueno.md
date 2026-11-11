---
tipo: planificacion
proyecto: CheckIn
estado: propuesto
fecha: 2026-11-10
tags: [checkin, origen, respira, hoja-de-ruta, escalabilidad, ux, multi-empresa, biometria, ocr]
---

# Diagnóstico 360° y Hoja de Ruta por Etapas — 11 Requerimientos del Dueño

Documento maestro consolidado por **Orquestación Central (`/origen`)** tras la auditoría multidisciplinaria de `strategy-consultant`, `product-owner`, `architect` y `backend-dev` sobre la sección `# IDEAS DEL DUEÑO` en [[GeboArt.Dev/Proyectos/CheckIn/Pendientes|Pendientes.md]].

Referencias vinculadas:
- [[GeboArt.Dev/Proyectos/CheckIn/Pendientes|Backlog y Pendientes]]
- [[GeboArt.Dev/Proyectos/CheckIn/ADR/ADR 019 - Evolucion Multi-Empresa, Login Cero Friccion, Biometria 1-N con Voz y OCR Hibrido|ADR 019 — Evolución Multi-Empresa, Login Cero Fricción, Biometría 1:N con Voz y OCR Híbrido]]
- [[GeboArt.Dev/Proyectos/CheckIn/Perfil-Cliente|Perfil-Cliente.md]]

---

## 1. Visión Estratégica y Valor de Negocio (Mercado República Dominicana)

Los 11 requerimientos del dueño evolucionan a **CheckIn** desde un sistema de asistencia single-tenant hacia una **plataforma SaaS Multi-Empresa (Multi-RNC / B2B2B) de Operaciones de Personal y Cumplimiento Laboral**:

1. **Desbloqueo del Segmento Grupos Empresariales y Firmas Contables (Punto 9)**: En RD es práctica habitual que un mismo propietario o contador administre múltiples razones sociales (distintos RNCs en DGII y registros patronales en TSS). Permitir asociar y crear varias empresas bajo una misma cuenta e intercambiar desde el icono `Store` superior izquierdo multiplica el LTV entre **2.5x y 5.0x**.
2. **Ruptura del Techo Operativo PyME hacia Mid-Market (Puntos 1, 2 y 10)**: Las vistas iniciales en tabla con búsqueda, filtros, acciones rápidas en *hover*, edición en Modal y **procesamiento por lote (Bulk Actions)** permiten gestionar nóminas de 50 a 250+ colaboradores en menos de 15 minutos semanales (-90% de tiempo operativo en RRHH).
3. **Experiencia en Piso "Cero Fricción" y "Walk-Up & Smile" (Puntos 4, 5 y 6)**:
   - Login de colaborador pidiendo solo **Código o Cédula + PIN** (sin identificador de empresa) y mostrando su **Sucursal** al instante.
   - Marcaje biométrico **1:N manos libres** tras el alta inicial con saludo por voz (`"Bienvenido/a [PRIMER NOMBRE]"` según el sexo del colaborador), reduciendo el tiempo de marcaje a **≤ 2.5 segundos** y eliminando el *buddy punching* por validación social audible.
4. **Blindaje Legal ante Ministerio de Trabajo, JCE y TSS (Puntos 3, 7 y 8)**:
   - Nota obligatoria (5-500 caracteres) tanto en aprobaciones como en rechazos (individuales y masivos) visible en el reporte de auditoría (Ley 16-92).
   - Expediente con `email` opcional (85% de operarios en RD no usan email activo), `fecha de nacimiento`, `sexo` (`M`/`F` para DGT-3/TSS y voz) y `tipo de salario` alineado a las periodicidades de la empresa.
   - Validación algorítmica oficial de **Cédula Dominicana (11 dígitos)**.

---

## 2. Evaluación Técnica Detallada: Punto por Punto (Estado Actual vs. Diseño Objetivo)

### Punto 1: `/admin/turnos` — Primera vista en tabla de colaboradores, hover con CTAs en Modal y procesamiento por lote
- **Estado actual en código**: `src/app/admin/turnos/page.tsx` y `board.tsx` entran directamente al calendario semanal (`WeekGrid` / `DayView`) filtrado por una sola sucursal. No existe tabla inicial ni selección por checkboxes.
- **Diseño de escalabilidad y UX**:
  - La vista por defecto de `/admin/turnos` será una **Tabla de Alta Densidad** con conmutador rápido `[Vista Tabla | Calendario Semanal]`.
  - **Barra de herramientas**: Búsqueda en vivo (nombre, código, cédula) + filtros por `Sucursal`, `Horario/Plantilla` y `Estado`.
  - **Columnas**: `[Checkbox] | Colaborador | Horario o Turno | Sucursal | Estado | [CTAs en Hover]`.
  - **Interacción en Hover**: Al pasar el mouse (`group hover:bg-surface-muted/70`), la fila se sombrea sutilmente y revela CTAs para **Ver / Editar detalles y turno del colaborador en un Modal** sin perder el scroll ni los filtros aplicados.
  - **Procesamiento por Lote (`BulkActionBar`)**: Al seleccionar $\ge 1$ colaboradores, emerge una barra flotante para aplicar en una sola transacción atómica (`db.$transaction`): *Asignar turno/plantilla*, *Asignar día libre colectivo (`isFreeDay`)*, *Reasignar sucursal* o *Publicar turnos*, validando solapamientos y periodos de nómina cerrados.

### Punto 2: Módulos de `Colaboradores` (antes Empleados) y `Sucursales` — Vista en tabla y CTAs de agregar, editar y eliminar
- **Estado actual en código**: `/admin/empleados` y `/admin/sucursales` tienen el formulario de alta incrustado permanentemente arriba y listan los registros en tarjetas `<ul />` (`EmployeeRow`, `BranchRow`). No existe botón de eliminar sucursal ni ruta `/admin/colaboradores`.
- **Diseño de escalabilidad y UX**:
  - Renombrado canónico a **Colaboradores** en menú lateral (`modules.ts`, `sidebar.tsx`), paleta de comandos y ruta `/admin/colaboradores` (con redirección automática desde `/admin/empleados`).
  - **Vista inicial limpia en Tabla**: Se eliminan los formularios estáticos superiores. En la cabecera se ubica el botón primario **`+ Nuevo Colaborador`** / **`+ Nueva Sucursal`** que abre el formulario en un **Modal**.
  - **CTAs por registro**: Botones de **Editar** (abre Modal precargado) y **Eliminar** (con diálogo de confirmación: ejecuta borrado físico si el registro no tiene historial transaccional, o **baja lógica protegida** si ya posee marcajes/nóminas para preservar la integridad contable exigida por ley).

### Punto 3: Nota obligatoria en aprobaciones o rechazos de marcajes + Reporte de Auditoría
- **Estado actual en código**: En `src/lib/admin/review-validation.ts`, `rejectSchema` ya exige motivo (5-500 chars), pero **`approveSchema` tiene `note` opcional** y **`bulkApproveSchema` no pide nota** (`reviewNote: null` en `run-review.ts`). Además, en `audit-view.tsx` la nota no se ve en la tabla principal sino hasta abrir el modal de Diff.
- **Diseño objetivo**:
  - Hacer obligatoria la nota justificativa (`5 a 500 caracteres`) en `approveSchema` y `bulkApproveSchema` (con chips rápidos opcionales en UI para agilizar la carga de RRHH).
  - Persistir siempre la nota en `Punch.reviewNote` y en `AuditLog.after.note`.
  - Exponer una columna directa de **Nota / Justificación** en la tabla del reporte de auditoría (`/admin/reportes?category=audit`) y en su exportación CSV/PDF.

### Puntos 4 y 5: Login de colaboradores (Solo Código o Cédula + PIN, mostrando Sucursal sin pedir Empresa)
- **Estado actual en código**: `login-form.tsx` exige 3 campos (`Empresa`, `Código`, `PIN`) y `loginEmployee` solo busca por `code`. En el quiosco (`terminal-view.tsx`), el input corta a 10 caracteres, impidiendo digitar los 11 dígitos de una cédula.
- **Diseño de escalabilidad Multi-Tenant y Seguridad**:
  - **UI de Login de Colaborador**: Solo solicita **`Código o Cédula`** y **`PIN de Seguridad`** (se elimina el campo `Empresa`).
  - **Auto-resolución de Sucursal**: Al terminar de digitar el código o cédula (debounce 400 ms), el sistema resuelve la identidad (priorizando el token de dispositivo emparejado o búsqueda indexada global `@@index([cedula, active])` / `@@index([code, active])`) y muestra el badge **`📍 Sucursal: [Nombre de Sucursal]`**.
  - **Prevención de colisiones y enumeración**:
    - Con **Cédula (11 dígitos)** la identificación es única por ciudadano en RD.
    - Con **Código corto (ej. `1001`)**: si el dispositivo ya está vinculado a la empresa (Quiosco, BYOD o cookie recordatoria `checkin_last_company`), resuelve directo; si se accede desde un navegador nuevo y el código `1001` existe en más de una empresa, al validar el PIN desambigua automáticamente o solicita la Cédula / selección de sucursal sin exponer datos privados de terceros.

### Punto 6: Marcaje automático 1:N tras el alta inicial + Bienvenida por voz (`"Bienvenido/a [PRIMER NOMBRE]"`)
- **Estado actual en código**: `src/lib/domain/biometrics/service.ts` usa un `MockFaceBiometricService` 1:1, `/kiosk` exige digitar Código+PIN en cada marcaje y solo emite un beep (`playSuccessChime`). No existe síntesis de voz (`speechSynthesis`).
- **Diseño de escalabilidad Biométrica y Audio**:
  - **Identificación 1:N Manos Libres**: Cuando el colaborador ya cuenta con su plantilla facial (`faceTemplateEnc`), al colocarse frente a la cámara el sistema detecta presencia de rostro estable ($\ge 450\text{ ms}$), extrae el descriptor facial de 128 floats y lo compara contra el padrón activo de la sucursal (`d <= 0.45` + margen de separación $\ge 0.08$ respecto al segundo candidato).
  - **Cooldown Anti-Rebote**: Bloqueo automático de 60s en cliente / 180s en servidor para el mismo colaborador tras un marcaje exitoso, evitando registros duplicados mientras escucha su saludo.
  - **Deducción inteligente de evento**: Calcula automáticamente si corresponde `Entrada`, `Inicio Descanso`, `Fin Descanso` o `Salida` según su estado actual (`deriveWorkStatus`), con opción de cambio en pantalla durante 3 segundos.
  - **Bienvenida por Voz (`Web Speech API`)**: Utilizando `window.speechSynthesis` en español (`es-DO` / `es-419`) y el campo `sex` del colaborador (Punto 7):
    - Si `sex === "M"` $\rightarrow$ **`"Bienvenido, [Primer Nombre]"`**
    - Si `sex === "F"` $\rightarrow$ **`"Bienvenida, [Primer Nombre]"`**

### Punto 7: Nuevos campos en registro de colaborador (`email` opcional, `fecha de nacimiento`, `sexo`, `tipo de salario` por periodicidad)
- **Estado actual en código**: `Employee` en `prisma/schema.prisma` carece de `email`, `birthDate` y `sex`. `SalaryType` solo tiene `MONTHLY` y `HOURLY`.
- **Diseño objetivo**:
  - Añadir a `Employee`:
    - `email String?` (opcional, validado cuando se ingresa; pre-llena invitaciones de onboarding y envío de volantes).
    - `birthDate DateTime? @db.Date` (fecha de nacimiento).
    - `sex BiologicalSex?` (`M` | `F`, indispensable para TSS/DGT-3 y para el saludo de voz `"Bienvenido"` / `"Bienvenida"`).
    - `payFrequency PayFrequency` / `salaryType` sincronizado con las periodicidades definidas por la empresa (`Por hora`, `Semanal`, `Quincenal`, `Mensual`), actualizando `payroll-engine.ts` para calcular el salario base del periodo y la tasa horaria según la periodicidad.

### Punto 8: Validación real de número de Cédula Dominicana con algoritmo público gubernamental
- **Estado actual en código**: `src/lib/admin/validation.ts` solo valida `/^\d{11}$/`, permitiendo números irreales como `11111111111`.
- **Diseño objetivo y coordinación con el Dueño**:
  - Aislar la validación oficial en `src/lib/domain/cedula-rd.ts` y conectarla tanto al formulario de alta/edición como al login por cédula y al post-procesamiento del OCR.
  - **Compuerta de Aviso al Dueño**: Tal como solicitó el dueño (*"Cuando vayas a trabajar este punto avísame para pasarte el código o su fuente"*), **antes de codificar la Etapa 1 te pedimos el código o fuente oficial para integrarlo con exactitud**.

### Punto 9: Soporte Multi-Empresa por cuenta de usuario e intercambiador en el componente `Store`
- **Estado actual en código**: `User` tiene un único `companyId String?` en `schema.prisma` y el bloque con el icono `<Store />` en la esquina superior izquierda (`src/app/admin/shell/sidebar.tsx` L52-64) es un `<div>` estático.
- **Diseño de escalabilidad Multi-Tenant (`UserCompanyMembership`)**:
  - Crear la tabla intermedia `UserCompanyMembership` (`userId`, `companyId`, `role`, `branchId`, `isDefault`, `active`, `@@unique([userId, companyId])`), manteniendo `User.companyId` y `SessionPayload.companyId` como la **empresa activa en sesión** para conservar compatibilidad 100% con todas las consultas actuales.
  - Transformar el bloque `<Store />` en la esquina superior izquierda en el componente interactivo **`<CompanySwitcher />`**:
    - Lista todas las empresas del usuario con indicador de empresa activa.
    - Incluye el CTA **`+ Crear nueva empresa`** (abre modal que crea la empresa, su sucursal inicial y la membresía `ADMIN` en una transacción).
    - Al seleccionar otra empresa, ejecuta `switchActiveCompany(companyId)`, valida membresía, registra `COMPANY_SWITCH` en `AuditLog`, re-emite el JWT y refresca limpiamente el estado de `/admin`.

### Punto 10: Centro de Notificaciones — Marcar como leídas una, varias o todas
- **Estado actual en código**: `notifications-drawer.tsx` usa un arreglo fijo hardcodeado (`SAMPLE_NOTIFICATIONS`) y `topbar.tsx` muestra un punto rojo fijo. No existe tabla `Notification`.
- **Diseño objetivo**:
  - Crear el modelo `Notification` en Prisma (`companyId`, `userId`, `type`, `title`, `description`, `actionUrl`, `readAt`, indexado por `[companyId, userId, readAt, createdAt]`).
  - Soportar en `NotificationsDrawer` y Server Actions:
    1. **Marcar una como leída** (clic o botón individual).
    2. **Marcar varias seleccionadas como leídas** (checkboxes + barra de acción en lote).
    3. **Marcar todas como leídas** (botón en cabecera del drawer).
    4. Badge dinámico en la campana del `Topbar` que desaparece cuando `unreadCount === 0`.

### Punto 11: Evaluación de Tesseract OCR (`https://tesseractocr.org/install/`) vs. Implementación Actual
- **Hallazgo real en el repositorio**:
  1. En el código actual (`d:\GeboArt.Dev\CheckIn`) **todavía no hay ninguna librería OCR instalada** (`package.json` no incluye ni Tesseract ni SDK Cloud).
  2. El enlace `https://tesseractocr.org/install/` apunta al **instalador binario nativo de sistema operativo (`tesseract-ocr` en C++)**.
- **Veredicto Arquitectónico sobre Tesseract OCR**:
  - ❌ **El binario nativo de SO (`tesseractocr.org/install/`) NO debe instalarse en el servidor** porque CheckIn se despliega en **Netlify Serverless (AWS Lambda)**, donde no existen binarios de SO persistentes y el límite de paquete (50 MB) + timeout (10-26s) se saturaría.
  - ✅ **La versión WebAssembly de Tesseract (`tesseract.js`) en el navegador SÍ es una excelente primera capa gratuita**, siempre que se combine con **preprocesamiento en `<canvas>`** y **validación con el algoritmo oficial de Cédula (Punto 8)**:
    - *Por qué*: La cédula dominicana tiene un fondo con trama de seguridad (*guilloche*) y laminado plástico brillante. Si se pasa la foto cruda a Tesseract, su precisión ronda el 60%-70%; pero si recortamos las regiones de interés (ROI de los 11 dígitos, nombre, nacimiento y sexo), aplicamos alto contraste/binarización en Canvas, corremos **`tesseract.js` (WASM) en el cliente ($0 USD de costo)** y verificamos el resultado con el **algoritmo oficial de Cédula (Punto 8)**, obtenemos lectura gratuita e instantánea en ~80%-85% de los casos, dejando un fallback opcional a Cloud Vision / edición asistida solo cuando la cédula esté muy deteriorada.

---

## 3. Plan Maestro de Desarrollo Dividido en 5 Etapas Secuenciales

Para priorizar **calidad sobre rapidez**, evitar retrabajo en formularios/tablas y mantener el 100% de la suite de pruebas en verde en cada entrega, proponemos **5 Etapas incrementales**:

```mermaid
flowchart TD
    E1["ETAPA 1: Cimientos de Datos, Cédula Oficial RD y Auditoría Obligatoria\n(Puntos 3, 7 y 8)"] --> E2["ETAPA 2: Vistas Tabulares Unificadas, Modales y Lotes en Turnos/Colaboradores/Sucursales\n(Puntos 1 y 2)"]
    E2 --> E3["ETAPA 3: Arquitectura Multi-Empresa (Store Switcher) y Centro de Notificaciones\n(Puntos 9 y 10)"]
    E3 --> E4["ETAPA 4: Login Colaborador Cero Fricción (Código o Cédula + Sucursal Automática)\n(Puntos 4 y 5)"]
    E4 --> E5["ETAPA 5: Biometría 1:N Manos Libres con Voz + Escáner OCR de Cédula con Tesseract.js\n(Puntos 6 y 11)"]
```

| Etapa | Título de la Etapa | Puntos | Entregables Clave y Criterio de Calidad |
| :---: | :--- | :---: | :--- |
| **Etapa 1** ✅ | **Cimientos de Dominio, Ficha de Colaborador, Algoritmo Oficial de Cédula y Auditoría de Marcajes** | **3, 7, 8** | ✅ **COMPLETADA (107 suites / 1,619 tests OK)** · [[GeboArt.Dev/Proyectos/CheckIn/Specs/Spec - etapa-1-cimientos-colaborador-cedula-auditoria\|Spec]] · [[GeboArt.Dev/Proyectos/CheckIn/QA/QA - etapa-1-cimientos-colaborador-cedula-auditoria\|QA]] · [[GeboArt.Dev/Proyectos/CheckIn/Code-Review/CR - etapa-1-cimientos-colaborador-cedula-auditoria\|CR]]<br>• Migración Prisma: `email` (opcional), `birthDate`, `sex` (`M`/`F`), y `salaryType`/`payFrequency` según periodicidades de la empresa.<br>• Validador oficial de Cédula Dominicana (`src/lib/domain/cedula-rd.ts`) con el código/fuente del dueño.<br>• Nota obligatoria (5-500 chars) en aprobaciones y rechazos (individuales y en lote) + columna visible en el Reporte de Auditoría. |
| **Etapa 2** ✅ | **Sistema de Tablas Administrativas, Modales y Procesamiento por Lote** | **1, 2** | ✅ **QA y CR APROBADOS (115 suites / 1,753 tests OK), consolidado en Git (commits `f34b86f` fix lint + `1150b92` Etapa 2, v0.2.0, rama development, sin push)** · [[GeboArt.Dev/Proyectos/CheckIn/Specs/Spec - etapa-2-tablas-modales-colaboradores-sucursales-turnos-lotes|Spec]] · [[GeboArt.Dev/Proyectos/CheckIn/QA/QA - etapa-2-tablas-modales-colaboradores-sucursales-turnos-lotes|QA]] · [[GeboArt.Dev/Proyectos/CheckIn/Code-Review/CR - etapa-2-tablas-modales-colaboradores-sucursales-turnos-lotes|CR]]<br>• Renombrado de Empleados a **Colaboradores** (`/admin/colaboradores`).<br>• `/admin/colaboradores` y `/admin/sucursales` inician con vista en tabla, CTA `+ Agregar` en Modal y CTAs por fila (`Editar` en Modal, `Eliminar/Baja` con protección de integridad).<br>• `/admin/turnos` inicia con tabla de colaboradores (`Colaborador \| Horario o Turno \| Sucursal \| Estado`), buscador, filtros, sombreado en hover con CTAs en Modal y **procesamiento por lote** (asignar turno, día libre, sucursal). |
| **Etapa 3A** | **Integridad laboral: Novedades de terminación, contratos versionados y desactivación de sucursales** | **Decisiones del dueño (2026-11-10)** | **Spec APROBADA (2026-11-10); se implementa primero** · [[GeboArt.Dev/Proyectos/CheckIn/Specs/Spec - etapa-3-multiempresa-notificaciones-novedades-contratos-sucursales\|Spec Etapa 3]]<br>• HU-3.1 a 3.7, HU-3.20 y HU-3.8 y 3.9.<br>• La baja solo se hace mediante una Novedad de terminación (Ley 16-92). En lote solo se permiten fin de término, fin de obra, mutuo acuerdo y cierre.<br>• Contratos y horario base versionados: los contratos no se reabren y el vínculo Colaborador↔Contrato es configurable por empresa (Opcional por defecto). El reingreso abre un contrato nuevo y una Novedad errónea se puede anular.<br>• `Branch.active`: desactivar y reactivar con nota y auditoría. Dispositivos suspendidos y colaboradores activos reasignados antes de desactivar. |
| **Etapa 3B** | **Cuenta Multi-Empresa (`Store Switcher`) y Centro de Notificaciones Interactivo** | **9, 10** | **Spec APROBADA (2026-11-10); empieza después de 3A** · [[GeboArt.Dev/Proyectos/CheckIn/Specs/Spec - etapa-3-multiempresa-notificaciones-novedades-contratos-sucursales\|Spec Etapa 3]]<br>• HU-3.10 a 3.19.<br>• Modelo `UserCompanyMembership` (N:M) y componente interactivo en el ícono `Store` (esquina superior izquierda) para crear empresas e intercambiar entre ellas en 1 clic, con aislamiento entre tenants.<br>• Modelo `Notification` y acciones en `NotificationsDrawer` para marcar como leídas **una, varias (selección múltiple) o todas** las notificaciones, actualizando el badge de la campana en tiempo real. |
| **Etapa 4** | **Login de Colaborador Sin Fricción (Código o Cédula + Auto-Sucursal)** | **4, 5** | • Eliminación del campo `Empresa` en el login de colaboradores.<br>• Aceptación indistinta de **Código de Colaborador o Número de Cédula** (11 dígitos) en `/login` y `/kiosk`.<br>• Pre-visualización automática de la **Sucursal** al digitar el código/cédula con protección anti-enumeración y desambiguación inteligente. |
| **Etapa 5** | **Marcaje Biométrico 1:N Manos Libres con Voz + OCR de Cédula (`tesseract.js`)** | **6, 11** | • Reconocimiento facial automático 1:N en próximos marcajes sin pedir datos, con cooldown anti-rebote y bienvenida por síntesis de voz (`"Bienvenido/a [PRIMER NOMBRE]"` según `sex`).<br>• Lector OCR de cédula dominicana con preprocesamiento Canvas + `tesseract.js` (WASM) validado contra el algoritmo oficial del Punto 8. |

# ADR 009: Módulo de Configuración de Empresa, Políticas Laborales y Gobierno de Usuarios (/admin/configuracion)

Fecha: 2026-10-19 · Estado: Propuesto para aprobación del dueño · Autor: Arquitecto de Software  
Spec: `docs/specs/configuracion.md` (Aprobada formalmente v1.0.0, `--auto-approve`)  
UX: `docs/ux/configuracion.md` (Aprobada formalmente, Minimalism & Swiss Style / Modern Corporate Utility)  
Design System: `design-system/checkin/MASTER.md` + Override `design-system/checkin/pages/configuracion.md`  
Dependencias previas: ADR 001 (Rediseño visual), ADR 002 (Panel modular), ADR 003 (Turnos), ADR 004 (Aprobación marcajes), ADR 006 (Nómina comercial dominicana), ADR 008 (Reportes y bitácora).

---

## 1. Contexto

### 1.1 Diagnóstico Técnico y Motivación
Las pequeñas y medianas empresas dominicanas gestionadas en CheckIn requieren un punto neurálgico autónomo para gobernar su identidad societaria ante la DGII, definir sus políticas laborales y fiscales, asegurar el cumplimiento de la Ley 172-13 sobre protección de datos biométricos y administrar los accesos de su personal administrativo sin depender de soporte técnico externo ni manipulaciones manuales en base de datos [Seguro].

Actualmente, el modelo de datos de CheckIn en `prisma/schema.prisma` contiene entidades clave como `Company` y `User`, pero el acceso al módulo `/admin/configuracion` se encuentra en estado provisorio (`"soon"` en `src/lib/admin/modules.ts`, renderizando un componente placeholder `ComingSoon`) [Seguro]. Además:
1. El modelo `Company` carece de campos de contacto formal (`phone`, `email`, `address`), bandera de geocerca obligatoria (`requireGeofenceMobile`) y control de marca de tiempo (`updatedAt`) [Seguro].
2. El modelo `User` carece de bandera de desactivación lógica (`active`) y marca de tiempo (`updatedAt`), lo cual impide suspender usuarios administrativos de forma segura conservando la integridad referencial [Seguro].
3. No existe en el sistema una función pura de validación oficial de RNC dominicano que soporte tanto personas jurídicas (Módulo 11 ponderado para 9 dígitos) como personas físicas unipersonales (Módulo 10 tipo Luhn para 11 dígitos de cédula) [Seguro].
4. No existe una salvaguarda transaccional para impedir el escenario catastrófico de "Cero Administradores" (Zero-Admin Lockout), donde una empresa podría auto-desactivar o degradar a su único administrador activo quedando en orfandad operativa [Seguro].

Este ADR establece la arquitectura técnica, contratos de Server Actions, diseño de dominio puro, migración aditiva segura y salvaguardas de seguridad y auditoría inmutable para `/admin/configuracion`.

### 1.2 Historias de Usuario Cubiertas

| Historia | Prioridad | Cobertura Técnica en este ADR |
|---|:---:|---|
| **H1** Datos Generales y Fiscales (RNC DGII) | **Must** | Validación algorítmica pura de RNC (Módulo 11 de 9 dígitos y Módulo 10 de 11 dígitos) en `src/lib/domain/rnc.ts`, mutación `updateCompanyGeneralAction` con control de rol `ADMIN`/`SUPER_ADMIN` [Seguro]. |
| **H2** Políticas de Asistencia, Tolerancia y Redondeo | **Must** | Mutación `updateCompanyAttendanceAction` para `lateToleranceMin` (0-60 min), `roundingMin` (catálogo 0, 1, 5, 10, 15 min) y `requireGeofenceMobile` (booleano), accesible para `ADMIN` y `HR` [Seguro]. |
| **H3** Parámetros de Pre-Nómina e ISR DGII | **Must** | Mutación `updateCompanyPayrollAction` para `payFrequency` (`WEEKLY`, `BIWEEKLY`, `MONTHLY`), `isrScheme` (`OPCION_A_DIVIDIDO`, `OPCION_B_CIERRE_MES`) y cuenta bancaria pagadora, accesible para `ADMIN` y `HR` [Seguro]. |
| **H4** Privacidad y Retención Ley 172-13 | **Must** | Mutación `updateCompanyPrivacyAction` para `selfieRetentionDays` (30, 60, 90, 180 días) y `biometricConsentText` ($\ge 20$ caracteres), con rol `ADMIN`/`SUPER_ADMIN` [Seguro]. |
| **H5** Gobierno de Usuarios Administrativos | **Must** | Mutaciones `saveAdminUserAction`, `resetUserPasswordAction`, `deactivateUserAction` y `reactivateUserAction`; creación con hash scrypt; sucursal obligatoria para `SUPERVISOR`; salvaguarda transaccional estricta contra Cero Administradores [Seguro]. |
| **H6** Trazabilidad Inmutable de Auditoría | **Must** | Registro transaccional en `AuditLog` para cada mutación con sanitización recursiva de secretos y hashes (`passwordHash`, `pinHash`, `kioskSecret`) [Seguro]. |
| **H7** Identidad Visual Corporativa | **Should** | Mutación `updateCompanyBrandingAction` para `logoUrl` (URL HTTPS) y `brandColor` (`#HEX`) [Seguro]. |
| **H8** Calendario de Feriados Nacionales | **Should** | Vista informativa y enlace de administración al catálogo de feriados dominicanos para cálculo del Art. 205 de Ley 16-92 [Seguro]. |
| **H9** Correo para Alertas Operativas | **Could** | Campo complementario persistido en el perfil de contacto de la entidad [Seguro]. |
| **H10** Exclusiones (DGII telemática, SSO, 2FA, hard-delete) | **Won't** | Quedan formalmente excluidas de esta fase conforme a la spec [Seguro]. |

---

## 2. Decisión

### 2.1 Resumen Arquitectónico
1. **Migración Aditiva No Destructiva de Base de Datos**:
   - Se preservan todas las columnas e índices actuales de `prisma/schema.prisma` [Seguro].
   - En el modelo `Company` se incorporan los campos: `phone` (String?), `email` (String?), `address` (String?), `requireGeofenceMobile` (Boolean @default(true)) y `updatedAt` (DateTime @updatedAt @default(now())) [Seguro].
   - En el modelo `User` se incorporan los campos: `active` (Boolean @default(true)), `name` (String?) y `updatedAt` (DateTime @updatedAt @default(now())) [Seguro].
   - Al ser campos opcionales o con valores predeterminados, la migración es estrictamente aditiva (`ALTER TABLE ... ADD COLUMN ...`), sin tiempos de inactividad ni bloqueos de tablas [Seguro].

2. **Validación Pura de RNC Dominicano en Memoria (`src/lib/domain/rnc.ts`)**:
   - Módulo independiente sin dependencias de base de datos ni de framework, testeable de forma aislada [Seguro].
   - **Personas Jurídicas (9 dígitos)**: normalización a números, coeficientes ponderados `[7, 9, 8, 6, 5, 4, 3, 2]` sobre los primeros 8 dígitos, cálculo de residuo $\pmod{11}$ y mapeo: si residuo es 0 el dígito verificador es 2; si residuo es 1 es 1; si residuo > 1 es $11 - \text{residuo}$ [Seguro].
   - **Personas Físicas (11 dígitos, Cédula)**: normalización y validación Módulo 10 tipo Luhn con ponderaciones alternadas `[1, 2, 1, 2, 1, 2, 1, 2, 1, 2]` sobre los primeros 10 dígitos, suma de dígitos de productos y complemento a 10 [Seguro].
   - Función accesoria `formatRnc(val)` que aplica máscara `X-XX-XXXXX-X` (9 dígitos) o `XXX-XXXXXXX-X` (11 dígitos) [Seguro].

3. **Segregación Estricta de Responsabilidades por Rol**:
   - `SUPERVISOR` y `EMPLOYEE`: acceso denegado inmediatamente en `requireManager()` con redirección a `/admin` o `/marcar` [Seguro].
   - `HR` (Recursos Humanos): acceso de lectura y edición únicamente a las pestañas de **Políticas de Asistencia** y **Pre-Nómina e ISR**. Las pestañas de **Datos Generales**, **Privacidad** e **Identidad Visual** se presentan en modo de solo lectura (`disabled`), y la pestaña de **Usuarios Administrativos** se oculta completamente de la navegación y se bloquea en servidor [Seguro].
   - `ADMIN` y `SUPER_ADMIN`: acceso total de lectura, edición y gobierno de usuarios [Seguro].

4. **Salvaguarda Transaccional de Cero Administradores (Zero-Admin Prevention)**:
   - Todo intento de desactivar un usuario (`active = false`) o degradar su rol hacia `HR` o `SUPERVISOR` evalúa dentro de la misma transacción interactiva (`db.$transaction`) el número de administradores activos:
     $$\text{COUNT}(\text{User WHERE companyId = s.companyId AND role IN ('ADMIN', 'SUPER\_ADMIN') AND active = true})$$
   - Si el recuento es $\le 1$ y el usuario afectado es dicho administrador, la transacción aborta con error: `"Operación denegada: La empresa debe contar con al menos un Administrador activo en todo momento"` [Seguro].

5. **Protección de Credenciales y Auditoría Inmutable**:
   - Las contraseñas iniciales y restablecidas se hashean exclusivamente con `hashSecret(password)` (`scrypt` con sal criptográfica aleatoria de 16 bytes y clave de 64 bytes) [Seguro].
   - En las llamadas a `audit(tx, ...)` se aplica una función purificadora `sanitizeAuditDiff` que censura y elimina recursivamente claves sensibles (`password`, `passwordHash`, `pin`, `pinHash`, `kioskSecret`, `secret`, `token`) tanto de `before` como de `after` [Seguro].

6. **Arquitectura de Interfaz WAI-ARIA y Mobile-First**:
   - Implementación de contenedor cliente `configuracion-dashboard.tsx` con soporte nativo de navegación por pestañas (`role="tablist"`, `role="tab"`, `role="tabpanel"`) navegable por teclado (`←`, `→`, `Home`, `End`) [Seguro].
   - Formularios desacoplados por sección que invocan Server Actions atómicas devuelven `FormState` (`{ error?: string, ok?: string, values?: Record<string, string> }`) y refrescan el árbol mediante `refresh()` de `next/cache` [Seguro].
   - Diálogos modales nativos `<dialog>` con `showModal()`, trampa de foco y comportamiento responsive (modal centrado en escritorio, hoja inferior `bottom-sheet` en móviles) [Seguro].

### 2.2 Diagrama Arquitectónico y Flujo de Datos

```mermaid
flowchart TD
    subgraph Browser ["Navegador Cliente (React 19 / Next.js)"]
        UI["/admin/configuracion (Dashboard Tabs)"]
        TabGeneral["Tab General (RNC en vivo)"]
        TabAttendance["Tab Asistencia (Slider + Segmented)"]
        TabPayroll["Tab Nómina (RadioCards ISR)"]
        TabPrivacy["Tab Privacidad (Consentimiento)"]
        TabUsers["Tab Usuarios (D1, D2, D3)"]
    end

    subgraph ActionsLayer ["Capa de Server Actions (src/app/admin/configuracion/actions.ts)"]
        AuthDAL["requireManager() + requireCompanyAdmin()"]
        ZodVal["company-validation.ts (Zod)"]
        ActionGeneral["updateCompanyGeneralAction"]
        ActionAttend["updateCompanyAttendanceAction"]
        ActionPay["updateCompanyPayrollAction"]
        ActionPriv["updateCompanyPrivacyAction"]
        ActionUser["saveAdminUserAction / deactivate / reset"]
    end

    subgraph DomainLayer ["Motor de Dominio Puro (src/lib/domain/)"]
        RncEngine["rnc.ts (Módulo 11 y Módulo 10)"]
        PwdEngine["password.ts (scrypt hashSecret)"]
        AuditSanitizer["sanitizeAuditDiff()"]
    end

    subgraph DatabaseLayer ["Base de Datos PostgreSQL (Prisma ORM)"]
        TxBlock["db.$transaction()"]
        ZeroAdminCheck["COUNT active admins >= 2"]
        CompanyTable[("Company (Configuraciones)")]
        UserTable[("User (Credenciales y Roles)")]
        AuditTable[("AuditLog (Bitácora Inmutable)")]
    end

    UI --> TabGeneral & TabAttendance & TabPayroll & TabPrivacy & TabUsers
    TabGeneral -->|FormData| ActionGeneral
    TabAttendance -->|FormData| ActionAttend
    TabPayroll -->|FormData| ActionPay
    TabPrivacy -->|FormData| ActionPriv
    TabUsers -->|FormData| ActionUser

    ActionGeneral & ActionAttend & ActionPay & ActionPriv & ActionUser --> AuthDAL
    AuthDAL --> ZodVal
    ZodVal --> RncEngine
    ActionUser --> PwdEngine

    ActionGeneral & ActionAttend & ActionPay & ActionPriv & ActionUser --> TxBlock
    ActionUser --> ZeroAdminCheck
    ZeroAdminCheck -->|OK| TxBlock
    ZeroAdminCheck -->|Fallo (count <= 1)| UI

    TxBlock --> CompanyTable & UserTable
    TxBlock --> AuditSanitizer
    AuditSanitizer --> AuditTable
```

### 2.3 Componentes Afectados y Archivos a Crear/Modificar

#### Archivos a Modificar:
1. `prisma/schema.prisma`:
   - En `model Company`: agregar `phone`, `email`, `address`, `requireGeofenceMobile` y `updatedAt`.
   - En `model User`: agregar `active`, `name` y `updatedAt`.
2. `src/lib/admin/modules.ts`:
   - Cambiar el estado del módulo `/admin/configuracion` de `"soon"` a `"live"`.
3. `src/lib/admin/modules.test.ts`:
   - Ajustar las pruebas del catálogo de módulos reflejando `/admin/configuracion` como activo (`"live"`).
4. `src/app/admin/configuracion/page.tsx`:
   - Reemplazar el componente placeholder `ComingSoon` por el Server Component que lee la configuración y usuarios del tenant y monta el dashboard.
5. `README.md`:
   - Actualizar tabla de módulos y capacidades de gobierno y configuración.

#### Archivos a Crear:
1. `prisma/migrations/<timestamp>_add_company_and_user_config_fields/migration.sql`:
   - Migración aditiva en PostgreSQL generada por Prisma.
2. `src/lib/domain/rnc.ts`:
   - Funciones puras de validación de RNC (Módulo 11 para 9 dígitos, Módulo 10 para 11 dígitos) y formateo de máscara.
3. `src/lib/domain/rnc.test.ts`:
   - Suite completa de pruebas unitarias para RNCs válidos e inválidos de personas jurídicas y físicas.
4. `src/lib/admin/company-validation.ts`:
   - Esquemas Zod para datos societarios, políticas de asistencia, nómina, privacidad y usuarios administrativos.
5. `src/lib/admin/company-validation.test.ts`:
   - Pruebas unitarias de esquemas Zod (formatos de teléfono, límites de tolerancia, longitud de consentimiento).
6. `src/lib/admin/company-queries.ts`:
   - Consultas de solo lectura para `getCompanySettings` y `getAdminUsers` con aislamiento multi-tenant.
7. `src/app/admin/configuracion/actions.ts`:
   - Server Actions con control de roles, transacciones seguras, Zero-Admin Prevention y auditoría.
8. `src/app/admin/configuracion/actions.test.ts`:
   - Pruebas de integración de Server Actions y verificación de salvaguardas.
9. `src/app/admin/configuracion/configuracion-dashboard.tsx`:
   - Shell interactivo cliente con pestañas WAI-ARIA y gestión de estado visual.
10. `src/app/admin/configuracion/components/general-tab.tsx`:
    - Formulario de datos generales y fiscales con validador reactivo de RNC en tiempo real.
11. `src/app/admin/configuracion/components/attendance-tab.tsx`:
    - Formulario de asistencia con slider dual de tolerancia, redondeo segmentado y toggle de geocerca.
12. `src/app/admin/configuracion/components/payroll-tab.tsx`:
    - Formulario de nómina con periodicidad, radio cards de ISR y datos bancarios.
13. `src/app/admin/configuracion/components/privacy-tab.tsx`:
    - Formulario de privacidad con selector de retención y editor de consentimiento biométrico con contador.
14. `src/app/admin/configuracion/components/users-tab.tsx`:
    - Tabla densa / tarjetas de usuarios administrativos, badges de rol y botones de acción.
15. `src/app/admin/configuracion/components/user-form-dialog.tsx`:
    - Diálogo modal D1 para alta y edición de usuario administrativo.
16. `src/app/admin/configuracion/components/reset-password-dialog.tsx`:
    - Diálogo modal D2 para restablecimiento de contraseña con password strength meter.
17. `src/app/admin/configuracion/components/deactivate-user-dialog.tsx`:
    - Diálogo modal D3 para confirmación de desactivación con advertencia visual de Zero-Admin.
18. `src/app/admin/configuracion/components/branding-tab.tsx`:
    - Formulario de identidad visual con previsualización en vivo de logo y selector de color.
19. `src/app/admin/configuracion/components/holidays-tab.tsx`:
    - Visualizador de calendario oficial de feriados dominicanos.
20. `src/lib/admin/configuracion-contrast.test.ts`:
    - Pruebas automatizadas de contraste y accesibilidad WCAG 2.1 AA para los nuevos controles.

---

## 3. Alternativas Descartadas

### A1. Validación Telemática Síncrona contra la API de la DGII
- **Propuesta**: Conectar en tiempo real contra los servicios web de la DGII durante el tipeo del RNC para validar si el contribuyente está activo y verificar su razón social registrada.
- **Razón del descarte**: La DGII no provee una API pública gratuita y de alta disponibilidad con latencias aptas para validaciones interactivas en vivo. La dependencia de un servicio externo gubernamental causaría fallos de red, timeouts y frustración al usuario. La validación matemática pura de Módulo 11 y Módulo 10 es instantánea ($<1\text{ ms}$), opera sin conexión a internet y rechaza con exactitud cualquier número con dígito verificador adulterado o erróneo [Seguro].

### A2. Eliminación Física Permanente (`DELETE`) de Usuarios Administrativos
- **Propuesta**: Permitir la eliminación destructiva de registros en la tabla `User` cuando un administrador abandone la organización.
- **Razón del descarte**: Destruye la integridad referencial y rompe la trazabilidad forense histórica. Los identificadores de usuarios están asociados a aprobaciones de marcajes (`Punch.reviewedById`), cierres de nómina (`PayrollPeriod.closedById`), ajustes salariales (`PayrollAdjustment.reviewedById`) y registros de auditoría (`AuditLog.actorId`). La desactivación lógica (`active = false`) revoca de inmediato la validez de los tokens de sesión conservando el historial inmutable exigido por la ley dominicana [Seguro].

### A3. Monolito de Formulario Único con un Solo Server Action Masivo
- **Propuesta**: Guardar toda la configuración de la empresa (datos societarios, asistencia, nómina, privacidad y usuarios) mediante un único botón "Guardar Todo" y una única Server Action gigantesca.
- **Razón del descarte**: Viola la segregación de responsabilidades. Un usuario con rol `HR` no debe ni puede tener autorización para modificar el RNC ni las políticas de retención biométrica. Además, guardar todos los campos simultáneamente incrementa colisiones por concurrencia cuando varios administradores configuran áreas distintas. La partición en acciones atómicas por dominio (`updateCompanyGeneralAction`, `updateCompanyAttendanceAction`, etc.) garantiza granularidad en auditoría, aislamiento de errores y mínimos privilegios [Seguro].

---

## 4. Contratos de Datos y Server Actions

### 4.1 Esquema de Base de Datos y Migración Aditiva

```prisma
// Modificación aditiva en prisma/schema.prisma

model Company {
  id                   String       @id @default(cuid())
  name                 String
  slug                 String       @unique
  rnc                  String?      @unique
  phone                String?      // Nuevo: Teléfono de contacto dominicano (ej. "8095550100")
  email                String?      // Nuevo: Correo corporativo institucional
  address              String?      // Nuevo: Dirección física de la sede principal
  timezone             String       @default("America/Santo_Domingo")
  payFrequency         PayFrequency @default(BIWEEKLY)
  isrScheme            IsrScheme    @default(OPCION_A_DIVIDIDO)
  companyBank          String?
  companyBankAccount   String?
  lateToleranceMin     Int          @default(10)
  roundingMin          Int          @default(0)
  requireGeofenceMobile Boolean     @default(true) // Nuevo: Marcajes móviles exigen geocerca
  selfieRetentionDays  Int          @default(90)
  biometricConsentText String?
  brandColor           String?
  logoUrl              String?
  trialEndsAt          DateTime?
  createdAt            DateTime     @default(now())
  updatedAt            DateTime     @updatedAt @default(now()) // Nuevo: Marca temporal de edición

  branches           Branch[]
  users              User[]
  employees          Employee[]
  // ... resto de relaciones intactas
}

model User {
  id                   String              @id @default(cuid())
  companyId            String?
  company              Company?            @relation(fields: [companyId], references: [id], onDelete: Cascade)
  email                String?             @unique
  name                 String?             // Nuevo: Nombre legible / cargo
  passwordHash         String?
  role                 Role
  branchId             String?
  active               Boolean             @default(true) // Nuevo: Desactivación lógica de accesos
  createdAt            DateTime            @default(now())
  updatedAt            DateTime            @updatedAt @default(now()) // Nuevo: Marca temporal de edición
  // ... resto de relaciones intactas
}
```

### 4.2 Esquemas Zod (`src/lib/admin/company-validation.ts`)

```typescript
import { z } from "zod";
import { validateRnc } from "@/lib/domain/rnc";

/** RNC o Cédula Dominicana: 9 u 11 dígitos numéricos válidos. */
export const rncSchema = z
  .string()
  .trim()
  .transform((v) => v.replace(/[\s-]/g, ""))
  .refine(
    (v) => v === "" || validateRnc(v).valid,
    "El RNC ingresado no es válido según el algoritmo oficial de la DGII",
  );

/** Teléfono Dominicano: 10 dígitos con código de área 809, 829 o 849. */
export const domPhoneSchema = z
  .string()
  .trim()
  .transform((v) => v.replace(/[\s().-]/g, ""))
  .refine(
    (v) => v === "" || /^(809|829|849)\d{7}$/.test(v),
    "Ingrese un teléfono dominicano válido (809, 829 o 849)",
  );

export const companyGeneralSchema = z.object({
  name: z.string().trim().min(2, "Razón social requerida").max(120),
  rnc: rncSchema.optional().nullable(),
  phone: domPhoneSchema.optional().nullable(),
  email: z.string().trim().email("Correo de contacto inválido").optional().or(z.literal("")),
  address: z.string().trim().max(250).optional().or(z.literal("")),
});

export const companyAttendanceSchema = z.object({
  lateToleranceMin: z.coerce.number().int().min(0, "Mínimo 0 minutos").max(60, "Máximo 60 minutos"),
  roundingMin: z.coerce.number().int().refine((v) => [0, 1, 5, 10, 15].includes(v), {
    message: "Regla de redondeo no admitida (solo 0, 1, 5, 10 o 15)",
  }),
  requireGeofenceMobile: z.preprocess((v) => v === "on" || v === true, z.boolean()),
});

export const companyPayrollSchema = z.object({
  payFrequency: z.enum(["WEEKLY", "BIWEEKLY", "MONTHLY"]),
  isrScheme: z.enum(["OPCION_A_DIVIDIDO", "OPCION_B_CIERRE_MES"]),
  companyBank: z.string().trim().max(50).optional().or(z.literal("")),
  companyBankAccount: z.string().trim().max(30).regex(/^[0-9A-Za-z-]*$/, "Cuenta bancaria inválida").optional().or(z.literal("")),
});

export const companyPrivacySchema = z.object({
  selfieRetentionDays: z.coerce.number().int().refine((v) => [30, 60, 90, 180].includes(v), {
    message: "Plazo de retención no admitido (solo 30, 60, 90 o 180 días)",
  }),
  biometricConsentText: z.string().trim().min(20, "El consentimiento debe tener al menos 20 caracteres"),
});

export const companyBrandingSchema = z.object({
  logoUrl: z.string().trim().url("URL de logotipo inválida").startsWith("https://", "El logotipo debe cargarse por HTTPS").optional().or(z.literal("")),
  brandColor: z.string().trim().regex(/^#([0-9A-Fa-f]{3}|[0-9A-Fa-f]{6})$/, "Color hexadecimal inválido (ej. #4C3BCF)").optional().or(z.literal("")),
});

export const adminUserSaveSchema = z.object({
  id: z.string().optional().nullable(),
  name: z.string().trim().min(2, "Nombre requerido").max(80).optional().or(z.literal("")),
  email: z.string().trim().email("Correo electrónico inválido"),
  role: z.enum(["ADMIN", "HR", "SUPERVISOR"]),
  branchId: z.string().trim().optional().nullable(),
  password: z.string().min(8, "La contraseña debe tener al menos 8 caracteres")
    .regex(/[A-Z]/, "Debe incluir al menos una mayúscula")
    .regex(/[0-9]/, "Debe incluir al menos un número")
    .optional()
    .or(z.literal("")),
}).refine(
  (data) => (data.role !== "SUPERVISOR" ? true : !!data.branchId && data.branchId.length > 0),
  { message: "Los supervisores deben tener una sucursal asignada obligatoriamente", path: ["branchId"] },
).refine(
  (data) => (data.id ? true : !!data.password && data.password.length >= 8),
  { message: "La contraseña es requerida para nuevos usuarios", path: ["password"] },
);

export const resetPasswordSchema = z.object({
  userId: z.string().min(1, "Usuario requerido"),
  password: z.string().min(8, "La contraseña debe tener al menos 8 caracteres")
    .regex(/[A-Z]/, "Debe incluir al menos una mayúscula")
    .regex(/[0-9]/, "Debe incluir al menos un número"),
});

export const toggleUserActiveSchema = z.object({
  userId: z.string().min(1, "Usuario requerido"),
  active: z.boolean(),
});
```

### 4.3 Contratos de Server Actions (`src/app/admin/configuracion/actions.ts`)

Todas las acciones retornan `Promise<FormState>` donde:
```typescript
export type FormState = {
  error?: string;
  ok?: string;
  values?: Record<string, string>;
};
```

1. **`updateCompanyGeneralAction(_: FormState, form: FormData): Promise<FormState>`**:
   - Autorización: Requiere rol `SUPER_ADMIN` o `ADMIN`.
   - Efecto: Actualiza `name`, `rnc`, `phone`, `email`, `address`.
   - Auditoría: `company.general_update`.

2. **`updateCompanyAttendanceAction(_: FormState, form: FormData): Promise<FormState>`**:
   - Autorización: Requiere `SUPER_ADMIN`, `ADMIN` o `HR`.
   - Efecto: Actualiza `lateToleranceMin`, `roundingMin`, `requireGeofenceMobile`.
   - Auditoría: `company.attendance_update`.

3. **`updateCompanyPayrollAction(_: FormState, form: FormData): Promise<FormState>`**:
   - Autorización: Requiere `SUPER_ADMIN`, `ADMIN` o `HR`.
   - Efecto: Actualiza `payFrequency`, `isrScheme`, `companyBank`, `companyBankAccount`.
   - Auditoría: `company.payroll_update`.

4. **`updateCompanyPrivacyAction(_: FormState, form: FormData): Promise<FormState>`**:
   - Autorización: Requiere `SUPER_ADMIN` o `ADMIN`.
   - Efecto: Actualiza `selfieRetentionDays`, `biometricConsentText`.
   - Auditoría: `company.privacy_update`.

5. **`updateCompanyBrandingAction(_: FormState, form: FormData): Promise<FormState>`**:
   - Autorización: Requiere `SUPER_ADMIN` o `ADMIN`.
   - Efecto: Actualiza `logoUrl`, `brandColor`.
   - Auditoría: `company.branding_update`.

6. **`saveAdminUserAction(_: FormState, form: FormData): Promise<FormState>`**:
   - Autorización: Requiere `SUPER_ADMIN` o `ADMIN`.
   - Comportamiento:
     - Si `id` está presente: edición de usuario existente (`name`, `role`, `branchId`). Si el rol anterior era `ADMIN` y se intenta cambiar a `HR`/`SUPERVISOR`, evalúa Zero-Admin Prevention. Si se degrada a `HR`, `branchId` se limpia a `null`.
     - Si `id` es nulo: creación de nuevo usuario con contraseña cifrada mediante `hashSecret`.
   - Auditoría: `user.created` o `user.updated`.

7. **`resetUserPasswordAction(_: FormState, form: FormData): Promise<FormState>`**:
   - Autorización: Requiere `SUPER_ADMIN` o `ADMIN`.
   - Comportamiento: Actualiza `passwordHash` mediante `hashSecret`. Nunca persiste la contraseña en plano ni en logs.
   - Auditoría: `user.password_reset`.

8. **`deactivateUserAction(_: FormState, form: FormData): Promise<FormState>`**:
   - Autorización: Requiere `SUPER_ADMIN` o `ADMIN`.
   - Comportamiento: Evalúa Zero-Admin Prevention. Si es el último administrador activo, rechaza la operación. Si no, actualiza `active = false`.
   - Auditoría: `user.deactivated`.

9. **`reactivateUserAction(_: FormState, form: FormData): Promise<FormState>`**:
   - Autorización: Requiere `SUPER_ADMIN` o `ADMIN`.
   - Comportamiento: Actualiza `active = true`.
   - Auditoría: `user.reactivated`.

---

## 5. Seguridad y Auditoría

### 5.1 Matriz de Autorización en Servidor

| Acción | SUPER_ADMIN | ADMIN | HR | SUPERVISOR |
|---|:---:|:---:|:---:|:---:|
| `updateCompanyGeneralAction` | Permitido | Permitido | Denegado (403) | Denegado (403) |
| `updateCompanyAttendanceAction` | Permitido | Permitido | Permitido | Denegado (403) |
| `updateCompanyPayrollAction` | Permitido | Permitido | Permitido | Denegado (403) |
| `updateCompanyPrivacyAction` | Permitido | Permitido | Denegado (403) | Denegado (403) |
| `updateCompanyBrandingAction` | Permitido | Permitido | Denegado (403) | Denegado (403) |
| `saveAdminUserAction` | Permitido | Permitido | Denegado (403) | Denegado (403) |
| `resetUserPasswordAction` | Permitido | Permitido | Denegado (403) | Denegado (403) |
| `deactivateUserAction` | Permitido | Permitido | Denegado (403) | Denegado (403) |
| `reactivateUserAction` | Permitido | Permitido | Denegado (403) | Denegado (403) |

### 5.2 Implementación de Salvaguarda Zero-Admin (Código Conceptual)

```typescript
// Fragmento ilustrativo de salvaguarda dentro de tx
export async function assertCanDeactivateOrDowngradeAdmin(
  tx: Prisma.TransactionClient,
  companyId: string,
  targetUserId: string,
  newRole?: Role,
  newActive?: boolean,
): Promise<void> {
  const targetUser = await tx.user.findFirst({
    where: { id: targetUserId, companyId },
    select: { role: true, active: true },
  });

  if (!targetUser) throw new Error("Usuario no encontrado");

  const isCurrentAdmin = ["ADMIN", "SUPER_ADMIN"].includes(targetUser.role) && targetUser.active;
  const willRemainAdmin = (newRole ? ["ADMIN", "SUPER_ADMIN"].includes(newRole) : true) && (newActive !== undefined ? newActive : targetUser.active);

  // Si deja de ser un administrador activo, verificar cuántos quedan
  if (isCurrentAdmin && !willRemainAdmin) {
    const activeAdminCount = await tx.user.count({
      where: {
        companyId,
        role: { in: ["ADMIN", "SUPER_ADMIN"] },
        active: true,
      },
    });

    if (activeAdminCount <= 1) {
      throw new Error("Operación denegada: La empresa debe contar con al menos un Administrador activo en todo momento");
    }
  }
}
```

### 5.3 Sanitización Recursiva de Auditoría

```typescript
const SENSITIVE_KEYS = new Set([
  "password",
  "passwordhash",
  "pin",
  "pinhash",
  "kiosksecret",
  "secret",
  "token",
  "facetemplate",
  "facetemplateenc",
]);

export function sanitizeAuditDiff(data: unknown): unknown {
  if (!data || typeof data !== "object") return data;
  if (Array.isArray(data)) return data.map(sanitizeAuditDiff);

  const clean: Record<string, unknown> = {};
  for (const [k, v] of Object.entries(data as Record<string, unknown>)) {
    if (SENSITIVE_KEYS.has(k.toLowerCase())) {
      clean[k] = "[REDACTED]";
    } else if (v && typeof v === "object") {
      clean[k] = sanitizeAuditDiff(v);
    } else {
      clean[k] = v;
    }
  }
  return clean;
}
```

---

## 6. Plan de Implementación

### 6.1 Backend & DevOps (`backend-dev`)
1. **Paso 1: Migración Prisma y Regeneración de Cliente**:
   - Editar `prisma/schema.prisma` agregando campos a `Company` (`phone`, `email`, `address`, `requireGeofenceMobile`, `updatedAt`) y a `User` (`active`, `name`, `updatedAt`).
   - Generar migración SQL y ejecutar `npx prisma generate` [Seguro].
2. **Paso 2: Motor de Dominio Puro para RNC (`src/lib/domain/rnc.ts`)**:
   - Implementar algoritmo Módulo 11 (9 dígitos, ponderación `7,9,8,6,5,4,3,2`) y Módulo 10 (11 dígitos, Luhn dominicano).
   - Crear suite de pruebas unitarias exhaustivas en `src/lib/domain/rnc.test.ts`.
3. **Paso 3: Esquemas de Validación Zod (`src/lib/admin/company-validation.ts`)**:
   - Crear esquemas de validación y sanitización para los formularios de configuración y usuarios.
   - Crear pruebas unitarias en `src/lib/admin/company-validation.test.ts`.
4. **Paso 4: Consultas DAL y Queries (`src/lib/admin/company-queries.ts`)**:
   - Crear funciones `getCompanySettings(companyId)` y `getAdminUsers(companyId)`.
   - Computar `activeAdminCount` y resolver relaciones de sucursales.
5. **Paso 5: Server Actions Transaccionales (`src/app/admin/configuracion/actions.ts`)**:
   - Implementar las 9 Server Actions con verificación de roles (`requireManager`, segregación `ADMIN` vs `HR`), Zero-Admin Prevention, transacciones con Prisma y `audit()` sanitizado.
   - Crear pruebas de integración en `src/app/admin/configuracion/actions.test.ts`.

### 6.2 Frontend & UI/UX (`frontend-dev`)
1. **Paso 6: Activación de Módulo en Navegación**:
   - Cambiar `/admin/configuracion` a `"live"` en `src/lib/admin/modules.ts` y actualizar `modules.test.ts`.
2. **Paso 7: Página Server Component (`src/app/admin/configuracion/page.tsx`)**:
   - Invocar `requireManager()`, leer datos con `getCompanySettings` y `getAdminUsers`, y renderizar el shell pasando datos iniciales y el rol activo del usuario.
3. **Paso 8: Shell Interactivo de Pestañas WAI-ARIA (`configuracion-dashboard.tsx`)**:
   - Implementar barra de pestañas con teclado accesible (`←`, `→`, `Home`, `End`), soporte mobile-first (scroll horizontal sin scrollbar en `<640px`, pestañas fijas en `≥640px`).
   - Ocultar la pestaña `#users` cuando la sesión sea rol `HR`.
4. **Paso 9: Formularios de Configuración por Pestaña**:
   - `general-tab.tsx`: formulario con validador de RNC en vivo y formato dominicano de teléfono.
   - `attendance-tab.tsx`: control dual slider/numérico de tolerancia, selector segmentado de redondeo y switch de geocerca.
   - `payroll-tab.tsx`: selector de periodicidad, radio cards interactivas de esquema ISR DGII y cuenta bancaria.
   - `privacy-tab.tsx`: selector de caducidad y textarea con contador dinámico de caracteres ($\ge 20$).
   - `branding-tab.tsx`: URL de logo con previsualización inmediata y color picker.
   - `holidays-tab.tsx`: listado institucional de feriados dominicanos.
5. **Paso 10: Pestaña de Usuarios y Modales Nativos**:
   - `users-tab.tsx`: tabla densa de usuarios (escritorio) y `DataList` (móvil) con badges de rol y estado.
   - `user-form-dialog.tsx` (D1): alta y edición con asignación de sucursal obligatoria para `SUPERVISOR`.
   - `reset-password-dialog.tsx` (D2): restablecimiento de clave con password strength meter interactivo.
   - `deactivate-user-dialog.tsx` (D3): confirmación con bloqueo visual y advertencia si `activeAdminCount <= 1`.

### 6.3 QA Engineer & Code Reviewer (`qa-engineer`, `code-reviewer`)
1. **Paso 11: Pruebas de Contraste y Accesibilidad WCAG 2.1 AA**:
   - Implementar `src/lib/admin/configuracion-contrast.test.ts` verificando ratios de contraste en claro/oscuro para badges, bordes y botones.
2. **Paso 12: Pruebas de Regresión y Casos Límite**:
   - Validar que un usuario `HR` no pueda modificar datos societarios ni crear usuarios (rechazo 403).
   - Validar que un intento de auto-desactivar al único administrador sea rechazado transaccionalmente.
   - Validar que en `AuditLog` no exista rastro alguno de contraseñas ni hashes.
3. **Paso 13: Documentación y Verificación de CI**:
   - Actualizar `README.md` (tabla de estructura y estado de la aplicación).
   - Ejecutar la secuencia estricta de CI (`prisma generate` → `next typegen` → `tsc --noEmit` → `lint` → `test` → `build`).

---

## 7. Riesgos y Consecuencias

### 7.1 Impactos Positivos
- **Autonomía Operativa**: Los administradores pueden ajustar tolerancias y parámetros sin intervención técnica [Seguro].
- **Cero Orfandad del Tenant**: La salvaguarda Zero-Admin erradica el riesgo de empresas bloqueadas sin administrador activo [Seguro].
- **Cumplimiento Normativo Fidedigno**: Garantía matemática de RNCs conforme a DGII y cumplimiento explícito de la Ley 172-13 en materia de consentimiento y retención de datos [Seguro].
- **Seguridad Forense**: Bitácora de auditoría inmutable con garantía total de no filtración de credenciales criptográficas [Seguro].

### 7.2 Riesgos Identificados y Mitigaciones
- **Riesgo 1: Colisión Concurrente en Guardado de Configuraciones**: Si dos administradores editan la configuración simultáneamente, la última solicitud prevalece.
  - *Mitigación*: La granularidad de Server Actions por sección (`general`, `attendance`, `payroll`, `privacy`) minimiza la superficie de colisión a nivel de campos [Probable].
- **Riesgo 2: Bloqueo de Supervisores por Falta de Sucursal**: Un supervisor creado sin sucursal no podría acotar su alcance.
  - *Mitigación*: El esquema Zod y la validación en base de datos exigen obligatoriamente `branchId` si `role === 'SUPERVISOR'` [Seguro].
- **Riesgo 3: Desfase de Caché del Cliente**: Tras guardar cambios, la UI podría mostrar valores obsoletos.
  - *Mitigación*: Las Server Actions ejecutan `refresh()` de `next/cache`, provocando la revalidación instantánea del árbol de componentes en el servidor [Seguro].

---

ADR listo para aprobación del dueño.

---
tipo: adr
proyecto: CheckIn
estado: propuesto
fecha: 2026-11-08
tags: [CheckIn, adr, arquitectura, seguridad]
---

# ADR 010: Fortalecimiento Arquitectónico, Aislamiento Multi-Tenant y Resiliencia de Despliegue

Enlace al proyecto: [[GeboArt.Dev/Proyectos/CheckIn/CheckIn|CheckIn]]  
Fecha: 2026-11-08 · Estado: Propuesto para aprobación del dueño · Rol: Arquitecto de Software  
Dependencias previas: ADR 001 (Rediseño visual), ADR 002 (Panel modular), ADR 003 (Turnos), ADR 004 (Aprobación marcajes), ADR 005 (Turnos fase 2), ADR 006 (Nómina), ADR 007 (Horario contractual), ADR 008 (Reportes), ADR 009 (Configuración y gobierno).

---

## 1. Contexto

### 1.1 Diagnóstico Técnico y Motivación
La plataforma CheckIn (`checkin.com.do`) ha completado el desarrollo funcional de sus módulos troncales: asistencia móvil geocercada, turnos y rotaciones, aprobación y conciliación de anomalías, pre-nómina bajo legislación dominicana (Ley 16-92, Ley 87-01, DGII Ley 11-92), reportes ejecutivos y configuración institucional [Seguro]. El diagnóstico técnico reciente constata 1,402 pruebas unitarias/integración pasando satisfactoriamente, build exitoso de 21 rutas/endpoints y un motor de dominio puro sin acoplamiento a framework [Seguro].

No obstante, la auditoría arquitectónica identifica 5 vulnerabilidades estructurales y riesgos de resiliencia que deben corregirse antes de certificar el sistema para producción comercial:

1. **Aislamiento Multi-Tenant Débil en Capa de Aplicación**:  
   `[Seguro]` El aislamiento entre empresas reside actualmente en la disciplina manual de los desarrolladores al incluir la cláusula `where: { companyId }` en cada consulta de Prisma y en funciones de aserción (`assertBranch`). El rol de conexión a PostgreSQL en Supabase es el rol dueño (`postgres`/`service_role`), el cual elude deliberadamente las políticas RLS existentes. La omisión accidental de este filtro en cualquier endpoint nuevo o relación anidada causaría una fuga masiva de datos cruzada entre empresas (CWE-639 / BOLA).
2. **Deprecación de Configuración Prisma v6.19.3**:  
   `[Seguro]` El archivo `package.json` mantiene `"prisma": { "seed": "tsx prisma/seed.ts" }`, esquema formalmente deprecado en Prisma v6 que será incompatible en la próxima versión mayor. Se requiere migrar hacia el estándar declarativo `prisma.config.ts`.
3. **Fragilidad Temporal en Suite de Pruebas (Month-Crossing Flakiness)**:  
   `[Seguro]` 7 pruebas fallan en la suite de integración al transicionar del mes de octubre al mes de noviembre de 2026 debido a invocaciones de `todayInSantoDomingo()` con reloj de sistema en vivo sin fijar (`vi.useFakeTimers()`), generando rechazos de regla de negocio (`PAST_WEEK`) y aserciones de mes desalineadas.
4. **Acumulación de Migraciones DDL sin Desplegar**:  
   `[Seguro]` Existen 3 migraciones DDL aditivas clave pendientes de consolidar y desplegar en Supabase (`20261016180000_nomina`, `20261016210000_contract_schedule`, `20261019200000_configuracion`). Si estas migraciones se intentan correr a través del pooler de transacciones (puerto 6543 / `DATABASE_URL`) en lugar de la conexión directa de sesión (puerto 5432 / `DIRECT_URL`), las instrucciones `ALTER TYPE` y `ALTER TABLE` fallarán o bloquearán conexiones activas.
5. **Alerta de Seguridad en Dependencias Web (Next.js 16.4.0)**:  
   `[Seguro]` El build reporta una alerta menor de seguridad en el runtime de Next.js/Turbopack susceptible de remediación inmediata mediante actualización al canal parche seguro.

---

## 2. Decisión

### 2.1 Resumen de la Solución Arquitectónica

1. **Defensa en Profundidad para Aislamiento Multi-Tenant (Prisma Client Extension)**:
   - Se introduce un cliente de base de datos tipado y acotado por tenant: `createTenantDb(companyId: string)` implementado mediante Prisma Client Extensions (`$extends`) en `src/lib/db-tenant.ts` [Seguro].
   - Este middleware de consulta intercepta automáticamente todas las operaciones de lectura y mutación (`findMany`, `findFirst`, `findUnique`, `count`, `create`, `update`, `updateMany`, `delete`, `deleteMany`) sobre modelos con propiedad `companyId` (como `Employee`, `Punch`, `Shift`, `PublishedShift`, `PayrollPeriod`, `PayrollItem`, `AuditLog`), inyectando forzosamente `{ companyId }` en la cláusula `where` y en la carga útil de inserción [Seguro].
   - Se mantiene el cliente global `db` exclusivamente para operaciones de bootstrapping de tenant, autenticación pre-sesión (`User.findUnique({ where: { email } })`) y tareas batch de cron/mantenimiento administrativo de `SUPER_ADMIN` [Seguro].
   - Preparación para RLS nativo de base de datos: En transacciones interactivas sensibles, se inyecta la variable de sesión `SET LOCAL app.current_company_id = '${companyId}'` para acoplar la política RLS a nivel de motor PostgreSQL [Probable].

2. **Migración Declarativa a `prisma.config.ts`**:
   - Se elimina la sección `"prisma"` de `package.json` [Seguro].
   - Se crea el archivo `prisma.config.ts` en la raíz del proyecto utilizando `defineConfig` de Prisma v6, declarando las rutas de esquema, migraciones y el comando seed con `tsx` [Seguro].

3. **Determinismo Temporal e Idempotencia en Testing**:
   - En `actions.test.ts`, `qa-turnos-recurrencia.test.ts` y `reportes/actions.test.ts`, se establece de forma mandatoria un setup de congelamiento temporal en `beforeEach`:
     ```typescript
     vi.useFakeTimers();
     vi.setSystemTime(new Date("2026-10-19T12:00:00.000Z"));
     ```
   - Se restaura con `vi.useRealTimers()` en `afterEach` para evitar efectos secundarios en otras suites [Seguro].

4. **Pipeline Automatizado de Migraciones en CI/CD**:
   - En `.github/workflows/deploy.yml` y entornos de staging/producción, se garantiza que `npx prisma migrate deploy` se ejecute exclusivamente contra `DIRECT_URL` (puerto 5432, pooler de sesión), verificando previamente la ausencia de drift con `prisma migrate status` [Seguro].
   - Se formaliza el commit y consolidación de las 3 migraciones pendientes (`nomina`, `contract_schedule`, `configuracion`) manteniendo su naturaleza estrictamente aditiva e idempotente (`IF NOT EXISTS`) [Seguro].

5. **Parche de Seguridad de Runtime**:
   - Ejecutar la actualización menor de Next.js al parche seguro validado por Turbopack (`next upgrade --agent=security`), ejecutando `next typegen && nsc --noEmit && npm run lint && npm test && npm run build` para certificar regresión cero [Seguro].

### 2.2 Componentes Afectados

- **Infraestructura y Configuración**:
  - `package.json`: Eliminación de bloque `"prisma"`, actualización de parche `next`.
  - `prisma.config.ts` (Nuevo): Configuración canónica de Prisma v6.
  - `.github/workflows/ci.yml` y `deploy.yml`: Validación de variables de entorno y migración directa.
- **Capa de Persistencia y Acceso a Datos (DAL)**:
  - `src/lib/db-tenant.ts` (Nuevo): Factoría de Prisma Client Extension con scoping estricto por `companyId`.
  - `src/lib/auth/session.ts`: Inclusión de helper `getTenantDb()` derivado de la sesión autenticada.
  - `src/app/admin/*/actions.ts`: Adopción progresiva de `getTenantDb()` en Server Actions.
- **Suite de Pruebas**:
  - `src/app/admin/turnos/actions.test.ts`: Timers virtuales fijos.
  - `src/app/admin/turnos/qa-turnos-recurrencia.test.ts`: Timers virtuales fijos.
  - `src/app/admin/reportes/actions.test.ts`: Timers virtuales fijos.

---

## 3. Alternativas Descartadas

### Alternativa 1: Confiar exclusivamente en cláusulas manuales `where: { companyId }`
- *Justificación del descarte*: `[Seguro]` El error humano en desarrollo rápido o refactorizaciones de Server Actions es la causa principal de vulnerabilidades IDOR en aplicaciones multi-tenant B2B. Un solo descuido expone salarios, cédulas y geolocalizaciones de empleados de otra empresa. Depender únicamente de revisiones manuales de código es inaceptable para una plataforma SaaS comercial sujeta a la Ley 172-13.

### Alternativa 2: Bases de datos separadas (Database-per-tenant) o Esquemas PostgreSQL separados (Schema-per-tenant)
- *Justificación del descarte*: `[Seguro]` Incrementa la complejidad operacional, eleva los costos en Supabase y dificulta la ejecución ágil de migraciones en lotes para cientos de pymes. El esquema de tabla compartida con clave discriminadora (`companyId`) optimizado con índices compuestos (`@@index([companyId, ...])`) y Prisma Client Extension ofrece el balance perfecto entre rendimiento, costo y segregación de datos.

### Alternativa 3: Modificar la lógica interna de `todayInSantoDomingo()` para alterar el comportamiento en producción
- *Justificación del descarte*: `[Seguro]` El dominio de tiempo en `src/lib/domain/rd-time.ts` es matemáticamente correcto (UTC-4 fijo, sin DST). Alterar la función para parchar tests introduciría bugs catastróficos en el cálculo de horas y días calendario en producción real. La corrección debe residir estrictamente en la infraestructura de prueba mediante virtualización de reloj (`vi.useFakeTimers`).

---

## 4. Contratos y Especificación Técnica

### 4.1 Contrato del Prisma Client Extension Multi-Tenant (`src/lib/db-tenant.ts`)

```typescript
import { PrismaClient, Prisma } from "@prisma/client";
import { db } from "./db";

/**
 * Genera un cliente de Prisma scoped al tenant especificado.
 * Intercepta consultas a nivel de cliente para forzar el filtro companyId.
 */
export function createTenantDb(companyId: string) {
  if (!companyId) {
    throw new Error("Aislamiento multi-tenant violado: companyId requerido.");
  }

  return db.$extends({
    query: {
      $allModels: {
        async $allOperations({ model, operation, args, query }) {
          // Modelos exceptuados que no pertenecen a un tenant específico
          const GLOBAL_MODELS = ["Company", "User"];
          if (GLOBAL_MODELS.includes(model)) {
            return query(args);
          }

          const a = args as any;

          // Inyección forzosa en operaciones de lectura y filtrado
          if (
            operation === "findMany" ||
            operation === "findFirst" ||
            operation === "findFirstOrThrow" ||
            operation === "count" ||
            operation === "aggregate" ||
            operation === "groupBy"
          ) {
            a.where = { ...a.where, companyId };
          }

          // Inyección forzosa en creación
          if (operation === "create") {
            a.data = { ...a.data, companyId };
          }
          if (operation === "createMany") {
            if (Array.isArray(a.data)) {
              a.data = a.data.map((item: any) => ({ ...item, companyId }));
            }
          }

          // Inyección forzosa en actualización y borrado
          if (
            operation === "update" ||
            operation === "updateMany" ||
            operation === "delete" ||
            operation === "deleteMany"
          ) {
            a.where = { ...a.where, companyId };
          }

          return query(a);
        },
      },
    },
  });
}

export type TenantDb = ReturnType<typeof createTenantDb>;
```

### 4.2 Contrato de Configuración Prisma (`prisma.config.ts`)

```typescript
import { defineConfig } from "prisma/config";

export default defineConfig({
  schema: "prisma/schema.prisma",
  migrations: {
    directory: "prisma/migrations",
  },
  seed: {
    command: "tsx prisma/seed.ts",
  },
});
```

### 4.3 Matriz de Impacto vs. Esfuerzo de Mejoras

| Prioridad | Tarea Arquitectónica | Esfuerzo | Impacto | Justificación y Criterio de Aceptación |
|:---:|---|:---:|:---:|---|
| **P0** | **Idempotencia Temporal en Tests** | Bajo (0.5d) | Crítico | Fijar `vi.setSystemTime` en tests de turnos y reportes. Cero tests fallando (1,409/1,409 pasando). |
| **P0** | **Migración a `prisma.config.ts`** | Bajo (0.5d) | Medio | Eliminar advertencia de deprecación en Prisma 6.19.3 y asegurar compatibilidad futura. |
| **P0** | **Actualización de Seguridad Next.js** | Bajo (0.5d) | Alto | Solventar advisory de seguridad; build Turbopack limpio sin vulnerabilidades conocidas. |
| **P1** | **Consolidación de Migraciones CI/CD** | Medio (1d) | Crítico | Aplicar migraciones `nomina`, `contract_schedule` y `configuracion` vía `DIRECT_URL`. |
| **P1** | **Capa `createTenantDb` (Extensión Prisma)** | Medio (2d) | Crítico | Evitar fugas de datos multi-tenant por omisión humana en consultas de aplicación. |
| **P2** | **Defensa RLS Nativa en Base de Datos** | Alto (3d) | Alto | Añadir políticas RLS en Postgres con contexto `SET LOCAL app.current_company_id`. |
| **P2** | **Métricas y Telemetría Operativa** | Medio (2d) | Medio | Registro de p95, errores 4xx/5xx y volumen de reintentos offline en Supabase/Datadog. |

---

## 5. Seguridad y Gobernanza de Datos

1. **Aislamiento Criptográfico y Secretos**:
   - `[Seguro]` Ninguna contraseña, PIN o secreto biométrico debe persistirse en texto plano. Se mantiene el algoritmo `scrypt` con sal criptográfica única y parámetros auditados en `src/lib/auth/scrypt.ts`.
   - `[Seguro]` Los logs de auditoría en `AuditLog` continuarán sanitizándose recursivamente mediante `sanitizeAuditDiff` antes de su inserción, previniendo la retención de secretos en bitácora.
2. **Protección Contra Formula Injection (CWE-1236)**:
   - `[Seguro]` En el módulo de exportación de reportes (`src/lib/domain/reports-csv.ts`), se mantiene el escape forzoso de caracteres ejecutables (`=`, `+`, `-`, `@`, `\t`, `\r`) ante Microsoft Excel y hojas de cálculo.
3. **Gestión de Variables de Entorno en Despliegue**:
   - `[Seguro]` `DATABASE_URL` utiliza PgBouncer en puerto 6543 (modo transacción) para el tráfico web de alta concurrencia.
   - `[Seguro]` `DIRECT_URL` se reserva exclusivamente para migraciones DDL (`prisma migrate deploy`) en puerto 5432, evitando abortos de transacción provocados por balanceadores de conexión.

---

## 6. Plan de Implementación

### Tareas Asignadas a `backend-dev`
1. Crear `prisma.config.ts` y remover la sección `"prisma"` de `package.json`.
2. Actualizar la versión de Next.js (`npm update next` o versión parche de seguridad) y verificar compatibilidad de build.
3. Implementar `src/lib/db-tenant.ts` con la función `createTenantDb` y extender `requireManager()` en `src/lib/auth/session.ts` para exponer el cliente scoped.
4. Validar las 3 migraciones pendientes contra base de datos local y preparar el pipeline de ejecución con `DIRECT_URL`.

### Tareas Asignadas a `qa-engineer`
1. Incorporar `vi.useFakeTimers()` y `vi.setSystemTime(new Date("2026-10-19T12:00:00Z"))` en `actions.test.ts`, `qa-turnos-recurrencia.test.ts` y `reportes/actions.test.ts`.
2. Verificar que el 100% de las pruebas unitarias y de integración aprueben (1,409/1,409).
3. Diseñar pruebas de regresión multi-tenant para verificar que `createTenantDb` rechaza de forma estricta accesos cruzados entre empresas.

### Tareas Asignadas a `frontend-dev`
1. Verificar que la gestión de errores 4xx en `src/app/marcar/offline-queue.ts` notifique visualmente al usuario si una sesión expiró en lugar de mostrar falsos positivos de sincronización exitosa.
2. Mantener la adherencia a accesibilidad WCAG 2.1 AA en los componentes de alertas y diálogos de configuración.

---

## 7. Riesgos y Consecuencias

### Consecuencias Positivas
- **Aislamiento Estricto y Confiable**: Se erradica el riesgo de fugas de datos entre clientes comerciales al automatizar el filtro `companyId` a nivel de cliente Prisma.
- **Suite de Pruebas Robusta y Determinista**: Las pruebas de integración se ejecutan de manera idéntica en cualquier día del año sin depender del reloj del servidor de CI.
- **Modernización y Mantenibilidad**: Eliminación de dependencias deprecadas y total alineación con el roadmap de Prisma v6 y Next.js 16.
- **Despliegues Seguros**: Separación clara entre el pool de transacciones en runtime y el pool de sesión para migraciones DDL.

### Consecuencias Negativas y Mitigación
- *Sobrecarga leve en la capa de Prisma*: Las extensiones `$extends` agregan una capa mínima de serialización de consulta en Node.js; se mitiga al aplicar la extensión únicamente a modelos con tenant y mantener el cliente singleton nativo para operaciones globales.

---

ADR listo para aprobación del dueño.

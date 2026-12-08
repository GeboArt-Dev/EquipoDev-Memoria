---
tags:
  - CheckIn
  - adr
tipo: adr
proyecto: CheckIn
numero: "037"
estado: propuesto
propuesto_por: "Architect — Equipo-Dev / TÊTE 360"
fecha: 2026-11-28
referencia: "[[CheckIn]]"
normativa_laboral: "N/A (Infraestructura de Datos y Resiliencia del Sistema)"
---

# ADR 037: Auto-Aprovisionamiento, Resiliencia y Self-Healing de Base de Datos

- **Estado**: Propuesto (En pase a revisión de Dueño y Equipo-Dev)
- **Fecha**: 2026-11-28
- **Proyecto**: [[CheckIn]] · [[CheckIn|Inicio CheckIn]] · [[GeboArt.Dev/Proyectos/Smart Logic Solutions/Pendientes|Backlog Técnico]]
- **Dominio**: Resiliencia de Infraestructura, PostgreSQL 16+, Next.js 16 App Router Server Startup Hooks (`src/instrumentation.ts`), Prisma ORM 6+, Advisory Locking Distribuido, Migraciones Programáticas Desatendidas y Zero-Touch Onboarding
- **Referencia del Sistema**: [[CheckIn]]

---

## 1. Contexto y Diagnóstico Epistémico

- `[Seguro]` **Diagnóstico de Falla y Causa Raíz**: En entornos locales de desarrollo frescos, contenedores de CI/CD o despliegues nuevos en infraestructura bare-metal/IaaS, si la base de datos física `checkin` declarada en `DATABASE_URL` no existe físicamente en el clúster de PostgreSQL, o si no se han ejecutado las migraciones iniciales de Prisma, el servidor Next.js falla de forma catastrófica en su primera petición con:
  ```text
  PrismaClientInitializationError: Database 'checkin' does not exist at localhost:5432
  ErrorCode: P1003 (Postgres 3D000)
  ```
- `[Seguro]` **Mandato Arquitectónico del Dueño de Producto**: *"El sistema debe tener la capacidad de solucionar eso solo. Recrear su base de datos o a la parte que le falte de ella para funcionar correctamente."* El sistema debe pasar de una postura pasiva/frágil (que exige al desarrollador u operador ejecutar manualmente comandos de terminal como `createdb`, `prisma migrate dev` y `prisma db seed`) a una arquitectura autónoma y autoreparable (*Self-Healing Database Bootstrap*).
- `[Seguro]` **Ciclo de Vida de Arranque en Next.js 16 (App Router)**: Next.js 16 proporciona de forma nativa y estable el archivo de gancho `src/instrumentation.ts` con la función exportada `register()`. Esta función se invoca exactamente una sola vez en el arranque del proceso del servidor Node.js antes de comenzar a servir tráfico HTTP, lo que la convierte en el punto de intercepción canónico para verificar la integridad del almacenamiento relacional.
- `[Seguro]` **Semántica de PostgreSQL y Restricciones DDL**:
  1. La sentencia `CREATE DATABASE` no puede ejecutarse dentro de un bloque de transacción transaccional multi-sentencia (`CREATE DATABASE cannot run inside a transaction block`).
  2. Los nombres de base de datos en `CREATE DATABASE` son identificadores del motor y no admiten parámetros posicionales (`$1`). Deben sanitizarse rígidamente mediante listas blancas de caracteres alfanuméricos (`/^[a-zA-Z0-9_-]+$/`) y encerrarse entre comillas dobles (`"dbname"`) para prevenir vulnerabilidades de inyección SQL.
  3. Para crear una base de datos inexistente, el cliente debe conectarse inicialmente a una base de datos administrativa preexistente (`postgres` o `template1`) que siempre existe en cualquier clúster de PostgreSQL.
- `[Probable]` **Riesgo de Condiciones de Carrera (Race Conditions) en Servidores Multiproceso**: En entornos de desarrollo con Turbopack o en producción con clusters Node.js (múltiples workers/hilos) o réplicas en Kubernetes/contenedores, múltiples instancias de `register()` intentarán arrancar concurrentemente. Sin un control de concurrencia distribuido, múltiples workers intentarían crear la base de datos o aplicar migraciones simultáneamente, generando bloqueos o errores de colisión.
- `[Especulando]` **Tiempo de Recuperación Desatendido**: El tiempo total requerido para detectar la ausencia de la base de datos, crearla en PostgreSQL, desplegar las 20+ migraciones acumuladas y sembrar la empresa inicial no superará los 3,500 milisegundos en primer arranque, quedando reducido a < 15 milisegundos en arranques subsecuentes mediante verificación rápida de tabla testigo (`_prisma_migrations`).

---

## 2. Decisión Arquitectónica

Se adopta formalmente la arquitectura **Self-Healing Database Bootstrap (SHDBB)** para CheckIn, estructurada en un flujo de auto-recuperación de 5 fases ejecutado de manera determinista en el gancho `register()` de Next.js.

### 2.1 Diagrama de Secuencia de Auto-Reparación (SHDBB Flow)

```mermaid
sequenceDiagram
    autonumber
    participant Server as Next.js 16 (instrumentation.ts)
    participant Boot as db-bootstrap.ts
    participant AdminDB as Postgres Admin DB ("postgres")
    participant TargetDB as Postgres CheckIn DB ("checkin")
    participant CLI as Prisma Migration Engine
    participant Seed as Minimal Resilience Seeder

    Server->>Boot: register() -> bootstrapDatabase()
    Note over Boot: 1. Inspección & Sanitización de DATABASE_URL
    Boot->>TargetDB: Intenta Ping / Conexión (SELECT 1)
    
    alt Base de datos 'checkin' NO EXISTE (Error P1003 / 3D000)
        Note over Boot: FASE 1: Conexión Administrativa
        Boot->>AdminDB: Conectar a URL Admin (db="postgres")
        Boot->>AdminDB: pg_advisory_lock(hashtext('checkin_create_db'))
        Boot->>AdminDB: SELECT 1 FROM pg_database WHERE datname='checkin'
        alt Sigue sin existir
            Boot->>AdminDB: CREATE DATABASE "checkin"
        end
        Boot->>AdminDB: pg_advisory_unlock(hashtext('checkin_create_db'))
        Boot->>AdminDB: Desconectar Admin
    end

    Note over Boot: FASE 2: Conexión Target & Bloqueo Distribuido
    Boot->>TargetDB: Conectar a "checkin"
    Boot->>TargetDB: pg_advisory_lock(hashtext('checkin_schema_migration'))
    
    Note over Boot: FASE 3: Verificación de Esquema & Migraciones
    Boot->>TargetDB: Verificar tabla _prisma_migrations
    alt Faltan tablas o migraciones pendientes
        Boot->>CLI: Ejecutar Programáticamente 'prisma migrate deploy'
        CLI->>TargetDB: Aplicar DDL pendiente en prisma/migrations
        CLI-->>Boot: Migraciones exitosas
    end

    Note over Boot: FASE 4: Seed Mínimo de Resiliencia
    Boot->>TargetDB: SELECT COUNT(*) FROM "Company"
    alt Conteo de Company == 0 (Base vacía)
        Boot->>Seed: seedMinimalResilience(db)
        Seed->>TargetDB: Crear Empresa Demo + Admin (admin@demo.do)
        Seed-->>Boot: Seed de resiliencia completado
    end

    Boot->>TargetDB: pg_advisory_unlock(hashtext('checkin_schema_migration'))
    Boot-->>Server: Bootstrap completado con éxito (Ready to serve)
```

### 2.2 Componentes Afectados y Archivos del Proyecto

| Componente | Archivo | Acción | Responsabilidad |
| :--- | :--- | :--- | :--- |
| **Startup Hook** | `src/instrumentation.ts` | **Crear** | Exportar `register()`, validar `NEXT_RUNTIME === 'nodejs'` e invocar `bootstrapDatabase()`. |
| **Bootstrap Core** | `src/lib/db/db-bootstrap.ts` | **Crear** | Parser de URL, conexión a base admin, DDL seguro `CREATE DATABASE`, advisory locks y orquestación. |
| **Migrator Runner** | `src/lib/db/db-migrator.ts` | **Crear** | Ejecución desatendida y segura de `prisma migrate deploy` con captura de logs y control de timeouts. |
| **Resilience Seeder**| `src/lib/db/db-resilience-seed.ts` | **Crear** | Provisión atómica de Empresa por defecto, Sucursal principal, Administrador inicial y configuración base. |
| **Health API** | `src/app/api/health/db/route.ts` | **Crear** | Endpoint de telemetría y health-check activo para monitorización y validación de QA. |
| **Prisma Singleton**| `src/lib/db.ts` | **Modificar** | Exportar cliente Prisma y registrar callback de auto-recuperación ante reconexión. |
| **Configuración** | `next.config.ts` | **Verificar** | Asegurar compatibilidad con `instrumentationHook` (nativo en Next 16). |

---

## 3. Decisión de Stack Visual y UI (Features con Interfaz)

- **Justificación de Clasificación de Feature**: La presente funcionalidad es primordialmente de **infraestructura de datos, resiliencia de servidor y ciclo de vida de arranque**.
- **Librería de Componentes y Sistema Visual**: 
  - Para pantallas de fallo catastrófico no recuperable en frontend (ej. si el clúster entero de Postgres está inaccesible o apagado): se reutiliza la arquitectura existente basada en **Tailwind CSS 4** y primitivas visuales de **FlyonUI / DaisyUI** integradas en el proyecto.
- **Suite de Iconografía Vectorial**: 
  - `lucide-react` (^1.55.0 ya instalado en `package.json`). Se autoriza el uso de iconos semánticos: `Database`, `ShieldAlert`, `RefreshCw`, `CheckCircle2` y `ServerCrash`.
- **Suite de Visualización de Datos / Gráficos**: 
  - No aplica gráficos para la inicialización; métricas operativas de tiempo de arranque reportadas en formato numérico milisegundos en logs y endpoint JSON de healthcheck.
- **Layout Shell y Accesibilidad**: 
  - Pantalla de fallback de error de base de datos diseñada bajo layout centrado split responsivo, con contraste WCAG 2.1 AA (`color-scheme: dark light`).
- **Autorización Explícita de Dependencias**: 
  - Se autoriza a `backend-dev` a utilizar el driver ligero nativo de PostgreSQL `pg` (o cliente directo Prisma con URL sobreescrita) para operaciones DDL fuera de modelo. No se requieren librerías de UI adicionales.

---

## 4. Alternativas Descartadas

### Alternativa 1: Delegar el aprovisionamiento exclusivamente a scripts de entrada en Docker / `entrypoint.sh`
- **Descripción**: Añadir scripts Bash en el Dockerfile o `docker-compose.yml` que ejecuten `wait-for-it.sh`, `psql -c "CREATE DATABASE ..."` y `prisma migrate deploy` antes de levantar el comando `npm start`.
- **Razón del descarte**: Incompleta e inoperante en entornos locales directos de desarrollo (Windows, macOS o Linux) donde el programador corre `npm run dev` sin contenedores. Incumple directamente el mandato del dueño: el software mismo en su código fuente Next.js debe ser auto-reparable y autosuficiente.

### Alternativa 2: Usar `prisma db push --accept-data-loss` en arranque de desarrollo
- **Descripción**: Invocar `prisma db push` al iniciar para sincronizar el esquema sin usar archivos de migración formales.
- **Razón del descarte**: Destructivo y peligroso. `db push` desincroniza la tabla `_prisma_migrations`, omite disparadores y procedimientos almacenados personalizados, e introduce riesgo crítico de pérdida de datos en entornos que compartan base de datos o al desplegar en staging/producción. Debe usarse siempre `prisma migrate deploy` que respeta la inmutabilidad de `prisma/migrations`.

### Alternativa 3: Script manual en `package.json` (`npm run dev:fresh`)
- **Descripción**: Crear un script compuesto `npm run dev:fresh` que corra `tsx scripts/setup-db.ts && next dev`.
- **Razón del descarte**: Requiere intervención cognitiva y memorización de un nuevo comando por parte de los operadores. Si el desarrollador o el servidor de despliegue ejecuta `next dev` o `next start` estándar, la aplicación vuelve a crashear con P1003. El mecanismo debe residir en el núcleo de la aplicación mediante `instrumentation.ts`.

---

## 5. Contratos de Arquitectura e Interfaces

### 5.1 Contrato del Motor de Bootstrap (`db-bootstrap.ts`)

```typescript
export interface BootstrapConfig {
  databaseUrl: string;
  adminDatabaseName: string; // por defecto: "postgres"
  advisoryLockIdAdmin: number; // 987654321
  advisoryLockIdSchema: number; // 987654322
  lockTimeoutMs: number; // 15000 ms
  autoSeedIfEmpty: boolean;
  adminDefaultEmail?: string;
  adminDefaultPassword?: string;
}

export type BootstrapStatus = 
  | "READY_OK"
  | "DATABASE_CREATED"
  | "MIGRATIONS_APPLIED"
  | "SEEDED_MINIMAL"
  | "FAILED";

export interface BootstrapResult {
  status: BootstrapStatus;
  databaseExisted: boolean;
  migrationsAppliedCount: number;
  seeded: boolean;
  durationMs: number;
  error?: string;
}

export interface IDatabaseBootstrapper {
  bootstrap(config?: Partial<BootstrapConfig>): Promise<BootstrapResult>;
  verifyIntegrity(): Promise<{ isHealthy: boolean; pendingMigrations: string[] }>;
}
```

### 5.2 Contrato API de Diagnóstico y Health-Check (`/api/health/db`)

#### Request:
`GET /api/health/db`  
Cabeceras: `Accept: application/json`

#### Response exitoso (200 OK):
```json
{
  "$schema": "http://json-schema.org/draft-07/schema#",
  "type": "object",
  "properties": {
    "status": { "type": "string", "enum": ["healthy", "degraded", "unhealthy"] },
    "database": {
      "type": "object",
      "properties": {
        "name": { "type": "string" },
        "connected": { "type": "boolean" },
        "latencyMs": { "type": "number" },
        "schemaVersion": { "type": "string" },
        "pendingMigrationsCount": { "type": "integer", "minimum": 0 },
        "hasDefaultAdmin": { "type": "boolean" }
      },
      "required": ["name", "connected", "latencyMs", "pendingMigrationsCount"]
    },
    "timestamp": { "type": "string", "format": "date-time" }
  },
  "required": ["status", "database", "timestamp"]
}
```

#### Response de error (503 Service Unavailable):
```json
{
  "status": "unhealthy",
  "error": {
    "code": "DB_CONNECTION_FAILED",
    "message": "No fue posible conectar al clúster de base de datos.",
    "diagnostic": "PostgreSQL no responde en el puerto especificado o las credenciales son inválidas."
  },
  "timestamp": "2026-11-28T02:00:00.000Z"
}
```

---

## 6. Seguridad y Gobernanza de Datos

1. **Sanitización Estricta de Identificadores DDL**:
   - Para evitar ataques de inyección SQL en la cláusula `CREATE DATABASE`:
     ```typescript
     const DB_NAME_REGEX = /^[a-zA-Z0-9_-]+$/;
     if (!DB_NAME_REGEX.test(targetDbName)) {
       throw new Error(`Nombre de base de datos inválido o inseguro: ${targetDbName}`);
     }
     ```
   - La sentencia se emite exclusivamente con identificadores entrecomillados: `CREATE DATABASE "${targetDbName}"`.
2. **Cero Leaks de Credenciales en Logs de Consola**:
   - Queda terminantemente prohibido imprimir la cadena de conexión cruda (`DATABASE_URL`).
   - Toda salida de logging utiliza una función de sanitización (*URL Redaction*):
     ```typescript
     function redactDatabaseUrl(rawUrl: string): string {
       return rawUrl.replace(/(:\/\/)([^:]+):([^@]+)@/, "$1$2:***@");
     }
     ```
3. **Control de Concurrencia Distribuido (PostgreSQL Advisory Locks)**:
   - Para prevenir que dos o más workers o hilos ejecuten `CREATE DATABASE` simultáneamente, se invoca `SELECT pg_try_advisory_lock(987654321)` sobre la base administrativa.
   - Para la fase de migraciones y sembrado, se invoca `SELECT pg_advisory_lock(987654322)` sobre la base destino.
   - Los bloqueos se liberan garantizadamente en bloques `finally {}`.
4. **Resiliencia de Credenciales Iniciales de Administrador**:
   - Las credenciales iniciales de rescate toman como prioridad las variables de entorno `INITIAL_ADMIN_EMAIL` y `INITIAL_ADMIN_PASSWORD`.
   - Si no están configuradas en entorno local, se asume `admin@demo.do` con contraseña hasheada mediante `hashSecret()` usando `PBKDF2` / `scrypt` estándar ya implementado en CheckIn.

---

## 7. Plan de Implementación Atómico

| Paso | Rol Responsable | Tarea Concreta | Artefactos Resultantes |
| :---: | :---: | :--- | :--- |
| **1** | `backend-dev` | Implementar parser y sanitizador de `DATABASE_URL` y conexión administrativa a `postgres`. | `src/lib/db/db-url-helper.ts` |
| **2** | `backend-dev` | Implementar motor de DDL `CREATE DATABASE` con advisory locks y manejo de códigos P1003/3D000. | `src/lib/db/db-creator.ts` |
| **3** | `backend-dev` | Implementar ejecutor programático de `prisma migrate deploy` con soporte cross-platform. | `src/lib/db/db-migrator.ts` |
| **4** | `backend-dev` | Implementar sembrado atómico mínimo (Empresa Demo, Sucursal Principal y Super Admin). | `src/lib/db/db-resilience-seed.ts` |
| **5** | `backend-dev` | Consolidar orquestador `bootstrapDatabase()` e integrar en `src/instrumentation.ts`. | `src/lib/db/db-bootstrap.ts`<br>`src/instrumentation.ts` |
| **6** | `backend-dev` | Exponer endpoint de telemetría y verificación `/api/health/db`. | `src/app/api/health/db/route.ts` |
| **7** | `qa-engineer` | Diseñar suite de pruebas de resiliencia: simular base inexistente, migraciones faltantes y primer login. | `tests/db/db-bootstrap.test.ts` |
| **8** | `code-reviewer` | Auditoría de sanitización SQL, liberación de advisory locks y verificación de cero leaks de contraseñas. | Dictamen formal de revisión |

---

## 8. Riesgos y Consecuencias

### Consecuencias Positivas (+)
- **Cero Fricción en Onboarding y Despliegues**: Cualquier desarrollador o servidor que clone el repositorio y ejecute `npm run dev` o `npm start` tendrá la aplicación 100% funcional de inmediato, sin errores `P1003` ni necesidad de intervención manual por consola.
- **Idempotencia y Resiliencia**: Si la base de datos ya existe y está al día, el pre-check añade una sobrecarga despreciable (< 15ms) en el arranque del servidor.
- **Consistencia de Entornos**: Se garantiza que el esquema físico de PostgreSQL siempre coincide de manera determinista con el historial versionado en `prisma/migrations`.

### Consecuencias Negativas y Mitigaciones (-)
- **Permisos del Usuario PostgreSQL**: Si el usuario de `DATABASE_URL` carece de privilegios para crear bases de datos (`CREATEDB` privilege), la fase de auto-creación arrojará error de permisos.
  * *Mitigación*: Capturar el error `42501 (insufficient_privilege)`, emitir un mensaje de diagnóstico asistido en terminal indicando el comando SQL exacto (`ALTER USER user CREATEDB;`) y permitir degradación graceful.
- **Sobrecarga de Tiempo en Primer Arranque Frío**: Crear la base y aplicar más de 20 migraciones toma entre 2 y 4 segundos en la primera ejecución.
  * *Mitigación*: El proceso ocurre exclusivamente en `instrumentation.ts` durante el arranque de Node.js, bloqueando peticiones antes de que se acepten conexiones, evitando servir estados inconsistentes a los clientes.

---

## 9. Enlaces y Trazabilidad

- Documento de Inicio: [[CheckIn]]
- Backlog de Tareas: [[GeboArt.Dev/Proyectos/Smart Logic Solutions/Pendientes]]
- Módulo de Conexión Prisma: `src/lib/db.ts`
- Hook de Inicio Next.js: `src/instrumentation.ts`

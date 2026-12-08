---
tags:
  - CheckIn
  - qa
tipo: qa
proyecto: CheckIn
feature: Auto-Aprovisionamiento-y-Self-Healing-de-Base-de-Datos
adr: ADR 037
fecha: 2026-11-28
resultado: APROBADO
---

# Certificado de Aseguramiento de Calidad (QA) — Auto-Aprovisionamiento y Self-Healing de Base de Datos (ADR 037)

Enlace al proyecto: [[CheckIn]] · [[GeboArt.Dev/Proyectos/CheckIn/ADR/ADR 037 - Auto-Aprovisionamiento y Self-Healing de Base de Datos|ADR 037]]

---

## 1. Resumen Ejecutivo

Se certifica la implementación integral de la arquitectura **Self-Healing Database Bootstrap (SHDBB)** y la resiliencia de autenticación bajo el **ADR 037** en CheckIn:

- **Parseo y Sanitización de URL (`src/lib/db/db-url-helper.ts`)**: Validación estricta por lista blanca `/^[a-zA-Z0-9_-]+$/`, redacción de secretos en consola (`redactDatabaseUrl`) y construcción de URL administrativa (`postgres` / `template1`).
- **Auto-creación de Base de Datos (`src/lib/db/db-creator.ts`)**: Detección de errores nativos PostgreSQL `3D000` y Prisma `P1003`, propagación transparente de errores no recuperables (autenticación/red), serialización distribuida con `pg_advisory_lock(987654321)` liberado en `finally`, `CREATE DATABASE "${targetDbName}"` y diagnóstico asistido ante privilegios insuficientes (`42501`).
- **Motor de Migraciones Desatendido (`src/lib/db/db-migrator.ts`)**: Resolución de Prisma CLI local, lectura de migraciones en disco, inspección de `_prisma_migrations` (con tolerancia a `42P01`) y ejecución segura vía `execFile` sin shell bajo `pg_advisory_lock(987654322)` liberado en `finally`.
- **Sembrado Mínimo de Resiliencia (`src/lib/db/db-resilience-seed.ts`)**: Provisión idempotente de Empresa Demo (`demo`), Sucursal `Principal` y Super Admin (`admin@demo.do` o `INITIAL_ADMIN_EMAIL` / `INITIAL_ADMIN_PASSWORD`) únicamente cuando las tablas están vacías.
- **Orquestador, Hook de Arranque y Health-Check (`src/lib/db/db-bootstrap.ts`, `src/instrumentation.ts`, `src/app/api/health/db/route.ts`)**: Ejecución en 3 fases en `register()` (`NEXT_RUNTIME === "nodejs"`), caché en memoria, coalescencia de promesas concurrentes y endpoint `GET /api/health/db` conforme al contrato JSON del ADR 037 §5.2 (`200 OK` / `503 Service Unavailable`).
- **Resiliencia en Acciones de Login (`src/app/login/actions.ts`)**: Manejo controlado de fallos de inicialización/conexión con preservación de campos ingresados y `redirect()` fuera de bloques `try/catch`.

### Evidencia de Ejecución
- **Suite específica ADR 037 y Resiliencia**: `npx vitest run tests/db-bootstrap.test.ts tests/login-actions-resilience.test.ts` → **2 archivos, 21/21 pruebas aprobadas (100%)**:
  - `tests/db-bootstrap.test.ts`: **16/16 PASSED** (63ms)
  - `tests/login-actions-resilience.test.ts`: **5/5 PASSED** (13ms)
- **Verificación de Tipos TypeScript**: `npx tsc --noEmit` → **Exit code 0** (0 errores).
- **Suite Global de Regresión**: `npx vitest run` → **197 archivos aprobados, 7 omitidos (integración con BD real)** · **2,908 pruebas aprobadas, 43 omitidas**.
- **Documentación**: `README.md` actualizado con capacidades y referencia técnica de funciones del subsistema ADR 037.

---

## 2. Tabla de Verificación

| Criterio Gherkin | Test Asociado | Resultado |
|---|---|:---:|
| **Criterio 1 (Seguridad DDL)**: Validar nombres seguros de BD y rechazar intentos de inyección SQL en `CREATE DATABASE` | `tests/db-bootstrap.test.ts` > `valida identificadores seguros de base de datos y rechaza inyecciones SQL` | **OK** |
| **Criterio 2 (Seguridad Logs)**: Ofuscar credenciales en `DATABASE_URL` sin exponer contraseñas en consola | `tests/db-bootstrap.test.ts` > `redactDatabaseUrl ofusca contraseñas y secretos sin alterar la estructura de la URL` | **OK** |
| **Criterio 3 (Parser PostgreSQL)**: Extraer credenciales, host, puerto, BD destino y query params | `tests/db-bootstrap.test.ts` > `parseDatabaseUrl extrae componentes correctamente de una URL PostgreSQL` | **OK** |
| **Criterio 4 (Caso Límite Puerto)**: Asignar puerto `5432` por defecto cuando se omite en la URL | `tests/db-bootstrap.test.ts` > `parseDatabaseUrl asigna puerto 5432 por defecto cuando se omite` | **OK** |
| **Criterio 5 (Caso Límite Protocolo)**: Rechazar protocolos distintos a `postgres:` / `postgresql:` | `tests/db-bootstrap.test.ts` > `parseDatabaseUrl rechaza protocolos no soportados` | **OK** |
| **Criterio 6 (URL Administrativa)**: Generar URL a `postgres` o `template1` preservando credenciales y parámetros | `tests/db-bootstrap.test.ts` > `getAdminDatabaseUrl genera URL a base administrativa preservando credenciales y parámetros` | **OK** |
| **Criterio 7 (Detección P1003 / 3D000)**: Detectar códigos nativos de BD inexistente y descartar errores de auth/red | `tests/db-bootstrap.test.ts` > `detecta códigos de error nativos de PostgreSQL y Prisma para BD inexistente` | **OK** |
| **Criterio 8 (Caso Límite Fallo No Recuperable)**: Re-lanzar errores de conexión no atribuibles a BD inexistente | `tests/db-bootstrap.test.ts` > `re-lanza excepciones no recuperables si el fallo de conexión no es por base de datos inexistente` | **OK** |
| **Criterio 9 (Prisma CLI)**: Resolver la ruta local de Prisma CLI en `node_modules` | `tests/db-bootstrap.test.ts` > `resuelve la ruta local de Prisma CLI` | **OK** |
| **Criterio 10 (Migraciones en Disco)**: Enumerar ordenadamente las carpetas en `prisma/migrations` | `tests/db-bootstrap.test.ts` > `obtiene los nombres ordenados de las migraciones en disco` | **OK** |
| **Criterio 11 (Idempotencia Seeder)**: Omitir sembrado cuando ya existen empresas y usuarios | `tests/db-bootstrap.test.ts` > `no realiza sembrado si la base de datos ya contiene empresas y usuarios` | **OK** |
| **Criterio 12 (Seed Mínimo Resiliencia)**: Crear Empresa Demo, Sucursal Principal y Admin cuando el conteo es 0 | `tests/db-bootstrap.test.ts` > `crea empresa demo, sucursal principal y administrador si conteo es 0` | **OK** |
| **Criterio 13 (Orquestación 3 Fases y Caché)**: Ejecutar creación, migración y seed en orden y responder desde caché en llamadas posteriores | `tests/db-bootstrap.test.ts` > `ejecuta las 3 fases ordenadamente y almacena el resultado en memoria caché` | **OK** |
| **Criterio 14 (Verificación de Integridad)**: Reportar conectividad, BD destino y migraciones pendientes | `tests/db-bootstrap.test.ts` > `verifyIntegrity reporta salud relacional y migraciones pendientes` | **OK** |
| **Criterio 15 (Health API 200 OK)**: Retornar estado `healthy`, latencia, versión de esquema, pendientes=0 y `hasDefaultAdmin` según ADR §5.2 | `tests/db-bootstrap.test.ts` > `devuelve 200 OK con esquema completo según contrato ADR 037 §5.2 cuando la base está saludable` | **OK** |
| **Criterio 16 (Health API 503 Unhealthy)**: Retornar `503` con `DB_CONNECTION_FAILED` cuando PostgreSQL no responde | `tests/db-bootstrap.test.ts` > `devuelve 503 Service Unavailable cuando falla la conexión a la base de datos` | **OK** |
| **Criterio 17 (Resiliencia Login Admin)**: Capturar `PrismaClientInitializationError` sin crashear y preservar email | `tests/login-actions-resilience.test.ts` > `loginAdmin maneja resilientemente PrismaClientInitializationError sin lanzar excepción no controlada` | **OK** |
| **Criterio 18 (Resiliencia Login Empleado)**: Capturar fallos de conexión en `loginEmployee` preservando `company` y `code` | `tests/login-actions-resilience.test.ts` > `loginEmployee maneja resilientemente fallos de conexión a la base de datos sin tumbar la aplicación` | **OK** |
| **Criterio 19 (Seguridad Anti-Enumeración)**: Mantener respuesta `Credenciales inválidas` cuando el usuario no existe | `tests/login-actions-resilience.test.ts` > `loginAdmin mantiene el comportamiento de credenciales inválidas cuando el usuario no existe` | **OK** |
| **Criterio 20 (Control de Flujo Admin)**: Invocar `redirect('/admin')` fuera de `try/catch` en login válido | `tests/login-actions-resilience.test.ts` > `loginAdmin ejecuta redirect('/admin') fuera del try/catch cuando las credenciales son válidas` | **OK** |
| **Criterio 21 (Control de Flujo Empleado)**: Invocar `redirect('/marcar')` fuera de `try/catch` en PIN y empleo válidos | `tests/login-actions-resilience.test.ts` > `loginEmployee ejecuta redirect('/marcar') fuera del try/catch cuando el PIN y empleo son válidos` | **OK** |
| **Criterio 22 (Tipado Estricto y Regresión)**: Compilación `tsc --noEmit` sin errores y suite global sin regresiones | `npx tsc --noEmit` & `npx vitest run` | **OK** |

---

## 3. Verificación de Calidad Visual (Visual Definition of Done)

- **No aplica interfaz gráfica nueva**: De acuerdo con el ADR 037 §3, la funcionalidad corresponde a infraestructura de datos, ciclo de arranque (`src/instrumentation.ts`) y API de diagnóstico JSON (`GET /api/health/db`), preservando el comportamiento visual existente en `/login` con mensajes amigables no destructivos.

---

## 4. Bugs Encontrados

- **Ninguno**.
  - Validación estática de seguridad verificada en código: `assertValidDatabaseName` protege `CREATE DATABASE "${targetDbName}"`, `redactDatabaseUrl` impide fugas de credenciales, `execFile` evita invocación por shell en `prisma migrate deploy`, y los bloques `finally` garantizan la liberación de los Advisory Locks (`987654321` y `987654322`) y cierre de clientes `pg`.

---

## 5. Veredicto Final

**APROBADO**

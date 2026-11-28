---
tags: [CheckIn, fix]
tipo: fix
proyecto: CheckIn
estado: aprobado
fecha: 2026-11-27
---

# Fix - Remediación y Auditoría: Resiliencia en Inicialización de Prisma y Server Actions de Login

Enlace al proyecto: [[CheckIn]] · [[Inicio]]  
Certificación de Calidad: [[GeboArt.Dev/Proyectos/CheckIn/QA/QA - devfix-prisma-init-login-resilience|QA - Certificación: Devfix PrismaClientInitializationError en Login]]  
Fecha de Auditoría: 2026-11-27  
Responsable: Code Reviewer  
Veredicto Final: **APROBADO (LISTO PARA MERGE)**

---

## 1. Resumen Ejecutivo y Causa Raíz (RCA)

Se realizó la auditoría técnica, revisión de contratos, análisis de seguridad OWASP Top 10 y verificación de estándares de Next.js App Router sobre la remediación para la excepción `PrismaClientInitializationError` en el flujo de autenticación:

1. **RCA (Crash no controlado por fallo de inicialización o conexión de Prisma)**:
   - Durante la inicialización del cliente de base de datos o fallos transitorios de red/disponibilidad en PostgreSQL, Prisma lanza `PrismaClientInitializationError` (en desarrollo local manifestado como `Database '(not available)' does not exist`).
   - Las Server Actions de autenticación (`loginAdmin` y `loginEmployee` en `src/app/login/actions.ts`) invocaban las consultas (`db.user.findUnique`, `db.employee.findFirst`) sin encapsulación `try/catch`. Al producirse un fallo a nivel de transporte u ORM, la excepción ascendía descontroladamente provocando un HTTP 500 y crash en el ciclo de ejecución de Next.js / Turbopack.
   - En `src/lib/db.ts`, la instancia de `PrismaClient` no configuraba explícitamente los orígenes de datos ni los niveles de logging según el entorno de ejecución.

2. **Parche Mínimo Implementado**:
   - `src/lib/db.ts`: Se refactorizó la instanciación del singleton `db` para declarar explícitamente `datasources.db.url` a partir de `process.env.DATABASE_URL` cuando esté presente, y se restringió el logging a `['error', 'warn']` en desarrollo y únicamente `['error']` en producción.
   - `src/app/login/actions.ts`: Se envolvieron las consultas de autenticación y verificación de credenciales en bloques `try/catch`. En caso de fallo de infraestructura, se registra el error en el servidor mediante `console.error` y se retorna al cliente un estado amigable y no destructivo: `{ error: "Servicio no disponible temporalmente. Intente más tarde.", values }`.
   - **Propagación de `redirect()`**: Las llamadas a `redirect("/admin")` y `redirect("/marcar")` se ubicaron rigurosamente **fuera** de los bloques `try/catch`, evitando la captura accidental del error de control de flujo interno `NEXT_REDIRECT` propio de Next.js App Router.
   - **Defensas Criptográficas y Timing Attacks**: Se mantuvo inalterado el uso de `DUMMY_HASH` y la ejecución de `verifySecret` tanto para identificadores existentes como no existentes, garantizando tiempo de respuesta constante y previniendo la enumeración de cuentas.

---

## 2. Archivos Auditados y Análisis Técnico

| Archivo | Tipo de Cambio | Auditoría de Seguridad y Estándares | Estado |
|---|---|---|:---:|
| `src/lib/db.ts` | Configuración BD | Declaración segura de `datasources` basada en `process.env.DATABASE_URL`. Patrón singleton en `globalThis` preservado sin degradación de memoria. Logging sanitizado sin filtración de queries ni credenciales. | **APROBADO** |
| `src/app/login/actions.ts` | Server Actions | Control de excepciones robusto ante caídas de BD. Preservación de campos de formulario (`values`) para UX óptima. `redirect()` fuera de `try/catch`. Respuestas genéricas anti-enumeración. Cero tipos `any`. | **APROBADO** |
| `tests/login-actions-resilience.test.ts` | Test de Regresión | 5 escenarios de prueba cubriendo fallos de inicialización, caídas de red, credenciales inválidas y redirecciones exitosas fuera de `try/catch`. | **APROBADO** |

---

## 3. Matriz de Cumplimiento OWASP y Buenas Prácticas Next.js

- **A01: Broken Access Control**: Las sesiones solo se crean (`createSession`) tras verificación criptográfica exitosa y validación de relación laboral vigente (`employedOn`).
- **A02: Cryptographic Failures & Timing Attacks**: Se preserva el hash constante (`DUMMY_HASH`) con scrypt para evaluar contraseñas y PINs con tiempo de cómputo uniforme, mitigando ataques de temporización.
- **A05: Security Misconfiguration / Secret Leakage**:
  - Ninguna traza de stack, cadena de conexión ni detalle de esquema es expuesto al navegador; el cliente únicamente recibe el mensaje genérico de servicio no disponible.
  - Logging en producción restringido a errores críticos en servidor.
- **Next.js App Router Idiomático**:
  - `redirect()` posicionado fuera de los bloques `try/catch` para no interceptar `NEXT_REDIRECT`.
  - Directiva `"use server"` y directiva `"server-only"` preservadas.
- **Verificación Estricta de Tipos**:
  - `npx tsc --noEmit` completado con 0 errores (código de salida 0).
  - Linter `eslint` verificado en los archivos del parche con 0 errores y 0 advertencias.
  - Test suite global: 196 archivos pasados, 2892 tests pasados, 5 tests de flight pasados.

---

## 4. Veredicto Final

# **APROBADO (LISTO PARA MERGE)**

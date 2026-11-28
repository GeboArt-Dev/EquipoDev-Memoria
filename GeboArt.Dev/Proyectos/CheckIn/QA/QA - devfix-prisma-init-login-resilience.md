---
tags: [checkin, qa]
tipo: reporte-qa
fecha: 2026-11-27
estado: APROBADO
---

# Certificación de Calidad (QA) — Remediación Devfix PrismaClientInitializationError en Login

Enlace al proyecto: [[CheckIn]]

## 1. Resumen Ejecutivo
Se certifica la remediación técnica del fallo crítico en la pantalla de inicio de sesión (`/login`) ocasionado por una excepción `PrismaClientInitializationError` (`Database '(not available)' does not exist`):
- **Causa Raíz**: En desarrollo local la base de datos `checkin` en postgres no existía, provocando que Prisma enmascare el error como `Database '(not available)' does not exist`, y las Server Actions de autenticación (`loginAdmin`, `loginEmployee` en `src/app/login/actions.ts`) carecían de envoltorio `try/catch` para capturar fallos de conexión o inicialización de base de datos, desatando un crash no controlado durante el ciclo de renderizado SSR/Turbopack de Next.js.
- **Parche Implementado**:
  1. `src/lib/db.ts`: Inyección explícita de `datasources.db.url` a partir de `process.env.DATABASE_URL` y configuración estricta de niveles de log (`['error', 'warn']` en desarrollo, `['error']` en producción) preservando el patrón singleton `globalThis.prisma`.
  2. `src/app/login/actions.ts`: Envoltorios estructurados `try/catch` en `loginAdmin` y `loginEmployee` que capturan fallos de conexión, emiten log detallado en servidor y retornan de forma no destructiva `{ error: "Servicio no disponible temporalmente. Intente más tarde.", values }` para preservar la experiencia del usuario y los datos del formulario.
  3. `redirect()` fuera de `try/catch`: Se verificó rigurosamente que las llamadas a `redirect("/admin")` y `redirect("/marcar")` se ubiquen fuera de los bloques `try/catch`, permitiendo la correcta propagación de la excepción de control de flujo interno de Next.js (`NEXT_REDIRECT`).
  4. Migración de base de datos: Base de datos local aprovisionada y migraciones aplicadas formalmente mediante `npx prisma migrate deploy`.

---

## 2. Tabla de Verificación de Criterios

| Criterio Gherkin / Técnico | Test Asociado | Resultado |
|---|---|:---:|
| **Escenario 1 (Caso Límite - Prisma Init)**: `loginAdmin` captura `PrismaClientInitializationError` sin lanzar excepción no controlada y preserva valores | `tests/login-actions-resilience.test.ts` > `loginAdmin maneja resilientemente PrismaClientInitializationError sin lanzar excepción no controlada` | **OK** |
| **Escenario 2 (Caso Límite - Caída de Red/BD)**: `loginEmployee` captura fallos de conexión a BD retornando error controlado y preservando `company` y `code` | `tests/login-actions-resilience.test.ts` > `loginEmployee maneja resilientemente fallos de conexión a la base de datos sin tumbar la aplicación` | **OK** |
| **Escenario 3 (Caso Límite - Seguridad / Anti-Enumeración)**: `loginAdmin` mantiene respuesta semántica de credenciales inválidas ante usuario no encontrado | `tests/login-actions-resilience.test.ts` > `loginAdmin mantiene el comportamiento de credenciales inválidas cuando el usuario no existe` | **OK** |
| **Escenario 4 (Caso Feliz - Control de Flujo Admin)**: `loginAdmin` invoca `redirect('/admin')` fuera del bloque `try/catch` al validar credenciales | `tests/login-actions-resilience.test.ts` > `loginAdmin ejecuta redirect('/admin') fuera del try/catch cuando las credenciales son válidas` | **OK** |
| **Escenario 5 (Caso Feliz - Control de Flujo Empleado)**: `loginEmployee` invoca `redirect('/marcar')` fuera del bloque `try/catch` tras validar PIN y empleo activo | `tests/login-actions-resilience.test.ts` > `loginEmployee ejecuta redirect('/marcar') fuera del try/catch cuando el PIN y empleo son válidos` | **OK** |
| **Escenario 6 (Regresión - Consulta Real de BD)**: `loginAdmin` y `db.user.findUnique` ejecutan sin errores de esquema ni drift de columnas | `tests/qa-devfix-login-user.test.ts` (3 tests con conexión a BD) | **OK** |
| **Escenario 7 (Regresión - Rediseño Split-Screen)**: Componentes visuales y accesibilidad del portal de login operan con 100% de conformidad | `tests/qa-auth-redesign.test.tsx` (15 tests) | **OK** |
| **Escenario 8 (Tipado Estricto)**: Compilación TypeScript sin errores en todo el árbol de código | `npx tsc --noEmit` | **OK** |

---

## 3. Registro de Ejecución de Pruebas

### 3.1. Suite de Resiliencia de Login (`login-actions-resilience.test.ts`)
```
 RUN  v3.2.7 D:/GeboArt.Dev/CheckIn
 ✓ tests/login-actions-resilience.test.ts (5 tests) 8ms

 Test Files  1 passed (1)
      Tests  5 passed (5)
   Duration  614ms
```

### 3.2. Suite Integrada de Login y Regresión de Esquema
```
 RUN  v3.2.7 D:/GeboArt.Dev/CheckIn
 ✓ tests/login-actions-resilience.test.ts (5 tests) 9ms
 ✓ tests/qa-devfix-login-user.test.ts (3 tests) 204ms

 Test Files  2 passed (2)
      Tests  8 passed (8)
   Duration  997ms
```

### 3.3. Suite Visual de Autenticación (`qa-auth-redesign.test.tsx`)
```
 RUN  v3.2.7 D:/GeboArt.Dev/CheckIn
 ✓ tests/qa-auth-redesign.test.tsx (15 tests) 36ms

 Test Files  1 passed (1)
      Tests  15 passed (15)
   Duration  1.12s
```

### 3.4. Verificación de Tipos TypeScript
```
npx tsc --noEmit
Exit code: 0 (Cero advertencias, cero errores de tipado)
```

---

## 4. Bugs Encontrados
- **Ninguno**. 
  - La captura de excepciones aísla de manera determinista los fallos de transporte e inicialización de Prisma.
  - La preservación de `values` en el estado devuelto previene la pérdida de datos del usuario en el formulario.
  - `redirect()` de Next.js se mantiene fuera del `try/catch`, garantizando la correcta transición de pantalla en autenticaciones exitosas sin intercepción accidental de la señal de redirección interna.

---

## 5. Veredicto Final
**APROBADO**

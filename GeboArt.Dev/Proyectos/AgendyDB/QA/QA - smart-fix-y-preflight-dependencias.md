---
tags: [agendydb, qa]
---

# QA - Smart Fix Contextual y Pre-flight de Dependencias (v0.1.5)
Proyecto: [[Proyectos/AgendyDB/AgendyDB|AgendyDB]]

## Contexto de la Validación
Validación integral de la remediación y nuevas capacidades de sincronización tras la implementación del **Smart Fix contextual** y el **Pre-flight de Dependencias**:
1. **Pre-flight de Dependencias**:
   - Detección previa de procedimientos almacenados, vistas y funciones que referencian tablas o columnas deseleccionadas.
   - Prevención del error 207 / 208 en motor SQL Server asegurando que los objetos DDL requeridos se creen o alteren antes de la ejecución de rutinas.
   - Opción directa en UI / toast de auto-inclusión de todas las tablas dependientes en el payload de sincronización.
2. **Smart Fix Contextual ante Columna Faltante**:
   - Si durante el análisis o ejecución se detecta una columna faltante en Destino y esta ya existe en la comparación de esquemas (tablas agregadas o modificadas), la UI ofrece auto-incluirla de inmediato y regenerar el script T-SQL sin redirigir al VisualBuilder.
   - Si la columna no existe en la comparación de esquemas, se mantiene el acceso asistido hacia VisualBuilder informando al usuario.
3. **Modal Accesible de Columnas Faltantes**:
   - Componente `ScriptAnalyzerResults` enriquecido con botón de auto-inclusión individual y masiva (`onAutoIncludeAll`), selector dinámico y accesibilidad ARIA completa (`role="dialog"`, `aria-modal="true"`, `aria-labelledby`).

---

## 1. Verificación Cuantitativa de Suites de Pruebas

### A. Frontend Web (`apps/web`)
- **Tests unitarios y de integración**:
  - Comando: `npm test --prefix apps/web -- --run`
  - Total pruebas: **27/27 PASS (0 fallas, 164.79ms)**
  - Cobertura de la feature:
    - `parseTableIdentifier and normalizeIdentifier handle square brackets and schemas` (PASS)
    - `findTableAndColumnInDiff finds table and column in modifiedTables and identifies deselection` (PASS)
    - `findTableAndColumnInDiff finds table in addedTables` (PASS)
    - `detectDeselectedDependencies detects SPs referencing deselected modified tables and columns` (PASS)
    - `detectDeselectedDependencies handles views and functions referencing added tables` (PASS)
    - `autoIncludeDependencies removes keys cleanly without mutating original set` (PASS)
    - Suites existentes (swap de conexiones, scripts versionados, FKs diff, exclusión granular): 21/21 PASS
- **Compilación de producción (Build)**:
  - Comando: `npm run build --prefix apps/web`
  - Resultado: **Exitoso (exit code 0, tsc -b + vite build en 255ms)**

### B. Go Core Engine (`packages/core`)
- Comando: `go test -v ./...`
- Paquetes evaluados:
  - `agendydb/core`: 22 tests PASS (0.02s)
  - `agendydb/core/connectors/sqlserver`: 3 suites con 22 subcasos PASS (0.00s)
  - `agendydb/core/engine`: 3 tests PASS (incluyendo normalización e idempotencia de rutinas)
  - `agendydb/core/migrations`: 13 suites PASS (0.00s)
- **Resultado Go Core**: **41 suites/tests PASS (0 fallas, exit code 0)**

### C. Backend .NET Tests (`tests/AgendyDB.Api.Tests`)
- Comando: `dotnet run --project tests/AgendyDB.Api.Tests`
- Evaluaciones: Ciclo de vida HTTP de proyectos, persistencia SQLite atómica, endpoints de script migrations con filtros de seguridad y localhost, normalización de errores y swap de conexiones.
- **Resultado Backend**: **PASS (45 assertions superadas, 0 fallas, exit code 0)**

### D. Verificación del API Local (Puerto 5055)
- `GET http://127.0.0.1:5055/api/system/ping-core`: **HTTP 200 OK** (`success: true`)
- `GET http://127.0.0.1:5055/api/projects`: **HTTP 200 OK** (retorno correcto de proyectos en SQLite)

---

## 2. Matriz de Verificación de Criterios (Gherkin / E2E)

| Criterio Gherkin | Test Asociado | Resultado |
|---|---|---|
| **Dado** un SP seleccionado que referencia una tabla modificada o añadida que fue desmarcada por el usuario, **cuando** se evalúa el pre-flight de dependencias, **entonces** `detectDeselectedDependencies` reporta la advertencia con las tablas requeridas. | `apps/web/tests/dependency-check.test.mjs::"detectDeselectedDependencies detects SPs referencing deselected modified tables and columns"` | **OK** |
| **Dado** vistas o funciones seleccionadas que referencian tablas añadidas desmarcadas, **cuando** se ejecuta el análisis pre-flight, **entonces** se identifican las claves exactas para auto-inclusión. | `apps/web/tests/dependency-check.test.mjs::"detectDeselectedDependencies handles views and functions referencing added tables"` | **OK** |
| **Dado** un error de columna faltante reportado durante el análisis o ejecución, **cuando** la columna existe en el diff de comparación, **entonces** `findTableAndColumnInDiff` localiza la tabla y provee las claves para auto-inclusión sin enviar al builder. | `apps/web/tests/dependency-check.test.mjs::"findTableAndColumnInDiff finds table and column in modifiedTables and identifies deselection"` | **OK** |
| **Dado** el usuario confirmando la auto-inclusión desde el toast o modal, **cuando** se invoca `autoIncludeDependencies`, **entonces** genera un nuevo conjunto inmutable eliminando las claves del set de deselección. | `apps/web/tests/dependency-check.test.mjs::"autoIncludeDependencies removes keys cleanly without mutating original set"` | **OK** |
| **Dado** un identificador SQL con corchetes y esquema (`[dbo].[Orders]`), **cuando** se normaliza, **entonces** se extrae de forma limpia esquema y nombre en minúsculas. | `apps/web/tests/dependency-check.test.mjs::"parseTableIdentifier and normalizeIdentifier handle square brackets and schemas"` | **OK** |
| **Dado** el frontend Web en producción, **cuando** se compila con TypeScript y Vite, **entonces** emite los bundles limpios sin errores de tipado ni assets rotos. | `npm run build --prefix apps/web` | **OK** |
| **Dado** el backend y Core Go integrados, **cuando** se ejecutan las 45 aserciones de integración y el smoke test HTTP en `/api/system/ping-core`, **entonces** responden exitosamente en menos de 100ms. | `tests/AgendyDB.Api.Tests` y smoke test en puerto 5055 | **OK** |

---

## 3. Calidad Visual y Accesibilidad (Visual DoD)
- **Modal `ScriptAnalyzerResults`**: Estructurado como App Dialog accesible (`role="dialog"`, `aria-modal="true"`, `aria-labelledby="analyzer-results-title"`), con botón cerrar accesible (`aria-label="Cerrar modal de columnas faltantes"`).
- **Consistencia Visual**: Utiliza variables de diseño (`var(--bg-secondary)`, `var(--accent-warning)`, `var(--accent-primary)`, `var(--accent-danger)`), tags monoespaciados para columnas e inferred types, y botones de acción contextual clara.
- **Estados de Interfaz**: Cubre estados de carga (`isBulkCreating`), deshabilitado, lista vacía (`return null`), y feedback por Toast interactivo (`toast.loading`, `toast.success`, `toast.dismiss`).

---

## 4. Bugs Encontrados
- **Ninguno**. La suite completa de 27 pruebas web, 41 pruebas Go, 45 aserciones de API backend y el build de producción finalizaron al 100% sin errores ni regresiones.

---

## 5. Veredicto Final

# **APROBADO**

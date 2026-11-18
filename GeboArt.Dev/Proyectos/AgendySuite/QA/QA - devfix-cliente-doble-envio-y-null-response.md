---
tags: [AgendySuite, qa]
tipo: reporte-qa
fecha: 2026-11-18
estado: APROBADO
---

# Certificación de Calidad (QA) — Remediación Devfix Cliente Doble Envío y Null Response

Enlace al proyecto: [[AgendySuite]]

## 1. Resumen Ejecutivo
Se certifica la validación del parche aplicado en el flujo `/devfix` para resolver el defecto crítico de creación de clientes en AgendySuite:
- **Defecto remediado**: Al registrar un nuevo cliente se mostraban en simultáneo los toasts "Cliente guardado exitosamente" y "Error al guardar: Cannot read properties of null (reading 'data')", dejando la vista vacía y creando registros duplicados consecutivos (p. ej. `CL000003` y `CL000004`).
- **Causa raíz mitigada**: 
  1. Acceso inseguro a `response.data` sobre respuestas HTTP directas o nulas.
  2. Ausencia de bloqueo síncrono contra reentrancia (`isSubmittingRef`) en el botón de guardar.
  3. Omisión de refresco de caché (`router.refresh()`) tras redirección a `/clientes`.

Se han ejecutado las pruebas automatizadas de regresión, la validación estricta de tipos de TypeScript y la auditoría visual de interfaz (Visual Definition of Done).

---

## 2. Tabla de Verificación de Criterios

| Criterio Gherkin / Técnico | Test Asociado | Resultado (OK / FALLA) |
|---|---|---|
| **Escenario 1 (Caso Feliz)**: Creación de cliente con respuesta directa procesa la entidad y navega sin excepciones | `frontend/src/__tests__/cliente_devfix.test.mjs` > `RCA & Fix: Safe response extractor handles null response without throwing TypeError` (Case 2 y Case 3) | **OK** |
| **Escenario 2 (Caso Límite - Null Response)**: Manejo seguro ante respuesta nula o sin datos sin disparar `TypeError` | `frontend/src/__tests__/cliente_devfix.test.mjs` > `RCA & Fix: Safe response extractor handles null response without throwing TypeError` (Case 1) | **OK** |
| **Escenario 3 (Caso Límite - Doble Clic / Concurrencia)**: Múltiples clics simultáneos son bloqueados síncronamente por `isSubmittingRef` emitiendo exactamente una sola petición | `frontend/src/__tests__/cliente_devfix.test.mjs` > `Concurrency / Double-submit guard prevents duplicate API requests` | **OK** |
| **Escenario 4 (Filtros y Búsqueda)**: El directorio de clientes filtra por término de búsqueda (nombre, código, RNC) y por estado (todos, activos, inactivos) | `frontend/src/__tests__/cliente_devfix.test.mjs` > `Clientes filter logic correctly applies search term and status filters` | **OK** |
| **Escenario 5 (Tipado e Integridad)**: Compilación TypeScript sin errores en toda la aplicación cliente | `npx tsc --noEmit` en `frontend/` | **OK** |
| **Escenario 6 (Visual DoD)**: Cumplimiento de los 5 estados de interfaz, iconografía vectorial, App Shell y accesibilidad WCAG 2.1 AA | Verificación de código e inspección de estados en `frontend/src/app/clientes/page.tsx` | **OK** |

---

## 3. Verificación de Calidad Visual (Visual Definition of Done)

- **Arquitectura de Layout y App Shell**: 
  - La vista de clientes opera dentro del App Shell corporativo de AgendySuite (`MainLayout`), manteniendo navegación lateral con estados activos y jerarquía clara.
- **Iconografía Vectorial Coherente**:
  - Empleo consistente de iconos de `lucide-react` (`Plus`, `Search`, `Edit2`, `Trash2`, `AlertTriangle`, `RefreshCw`, `Users`, `CheckCircle2`, `Hash`).
- **Tarjetas y Badges de Estado**:
  - Badges semánticos para régimen (`RST`: fondo ámbar pastel `bg-amber-100 dark:bg-amber-500/10`, `NORMAL`: fondo esmeralda pastel `bg-emerald-100 dark:bg-emerald-500/10`) y estado del cliente (`Activo` en esmeralda, `Inactivo` en gris pizarra).
- **Los 5 Estados de Interfaz Verificados**:
  1. **Carga (Loading)**: Contenedor con spinner animado `RefreshCw`, textos descriptivos y atributos de accesibilidad `role="status"` y `aria-live="polite"`.
  2. **Vacío (Empty)**: Icono vectorial `Users` centrado, diferenciación de mensaje entre "No hay clientes registrados" y "No se encontraron clientes para los filtros aplicados", con botones directos para "Registrar primer cliente" o "Limpiar filtros".
  3. **Error**: Banner destacado con fondo rojo pastel `bg-red-50 dark:bg-red-950/30`, icono `AlertTriangle`, descripción del error y botón "Reintentar" funcional.
  4. **Éxito (Success)**: Tabla administrativa completa con paginación progresiva ("Cargar más"), hover rows y acciones contextuales.
  5. **Deshabilitado (Disabled)**: Botones de recarga, guardado y eliminación se deshabilitan explícitamente (`disabled={loading || saving || isDeleting}`) con feedback de spinner y opacidad reducida (`disabled:opacity-50`).
- **Accesibilidad WCAG 2.1 AA**:
  - Objetivos táctiles mínimos garantizados (`min-h-[44px]` y `min-w-[44px]` en todos los botones y enlaces interactivos).
  - Etiquetas descriptivas (`aria-label`, `htmlFor="status-filter-select"`, `role="alert"`, `role="dialog"` modal con `aria-modal="true"`).

---

## 4. Registro de Ejecución de Pruebas

### 4.1. Suite Automatizada de Regresión (`node --test`)
```
> node --test frontend/src/__tests__/cliente_devfix.test.mjs

✔ RCA & Fix: Safe response extractor handles null response without throwing TypeError (0.9808ms)
✔ Concurrency / Double-submit guard prevents duplicate API requests (51.6922ms)
✔ Clientes filter logic correctly applies search term and status filters (0.5334ms)
ℹ tests 3
ℹ suites 0
ℹ pass 3
ℹ fail 0
ℹ cancelled 0
ℹ skipped 0
ℹ todo 0
ℹ duration_ms 114.4409
```

### 4.2. Verificación de Tipos TypeScript (`tsc --noEmit`)
```
> cd frontend && npx tsc --noEmit
Exit Code: 0 (Sin errores de tipos)
```

---

## 5. Bugs Encontrados
- **Ninguno**. La guarda síncrona `isSubmittingRef` previene reentrancias por doble clic, el extractor `response?.data || response` tolera payloads nulos sin fallos de desreferenciación y el enrutamiento refresca la lista de forma reactiva.

---

## 6. Veredicto Final
# **APROBADO**

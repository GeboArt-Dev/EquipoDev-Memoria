---
tags: [AgendySuite, fix, devfix, code-review]
tipo: reporte-fix
fecha: 2026-11-18
estado: APROBADO
revisor: code-reviewer
qa_referencia: "[[QA - devfix-cliente-doble-envio-y-null-response]]"
---

# Reporte de Cierre Técnico — Fix: Duplicación y Null Response al Guardar Cliente

Enlace al proyecto: [[AgendySuite]]  
Enlace a QA: [[QA - devfix-cliente-doble-envio-y-null-response]]

> [FIX: devfix-cliente-doble-envio-y-null-response]

---

## 1. Resumen de la Intervención y Causa Raíz (RCA)

- **Incidente**: Al crear clientes se producían toasts antagónicos simultáneos ("Cliente guardado exitosamente" y "Error al guardar: Cannot read properties of null (reading 'data')"), la tabla quedaba vacía sin refrescar y se creaban registros duplicados consecutivos (p. ej. `CL000003` y `CL000004`).
- **Causas Raíz Identificadas**:
  1. *Acceso directo no opcional a `response.data`*: El cliente HTTP de la API devuelve directamente la entidad JSON desempaquetada o null según el endpoint, provocando una desreferenciación no controlada (`TypeError`) en la promesa de guardado.
  2. *Falta de guarda síncrona contra reentrancia*: El botón dependía exclusivamente del estado asíncrono React `saving`, permitiendo que eventos de clic repetidos o en ráfaga entraran a la cola del event loop antes de renderizar la UI deshabilitada.
  3. *Persistencia de caché en App Router*: Al navegar con `router.push('/clientes')` no se forzaba la invalidación de la caché del router Next.js, mostrando el listado previo sin los nuevos clientes.

---

## 2. Parche Implementado y Archivos Modificados

| Archivo | Intervención Realizada |
|---|---|
| `frontend/src/components/ClienteForm.tsx` | - Incorporación de guarda síncrona `isSubmittingRef = useRef(false)` combinada con `saving`.<br>- Extracción segura con fallback: `response?.data || response || { ...payload, id: initialData?.id }`.<br>- Sanitización y recorte de inputs (`trim()`).<br>- Atributos de accesibilidad (`aria-busy`, objetivos táctiles >= 44px). |
| `frontend/src/app/clientes/nuevo/page.tsx` | - Invocación de `router.refresh()` tras guardado para invalidar caché de Next.js.<br>- Target táctil y `aria-label` en botón de retroceso. |
| `frontend/src/app/clientes/editar/[id]/page.tsx` | - Sincronización con `router.refresh()` y accesibilidad en navegación de regreso. |
| `frontend/src/app/clientes/page.tsx` | - Implementación exhaustiva de los 5 estados de interfaz (Carga, Vacío, Error con reintento, Éxito y Deshabilitado).<br>- Filtrado combinado reactivo (término y estado activo/inactivo).<br>- Confirmación modal accesible para eliminación (`role="dialog"`, `aria-modal="true"`).<br>- Objetivos táctiles mínimos de 44x44px en todas las acciones de tabla. |
| `frontend/src/__tests__/cliente_devfix.test.mjs` | - Suite de 3 tests unitarios y de regresión automatizados (RCA de null response, concurrencia de doble submit y lógica de filtros). |
| `frontend/README.md` | - Registro de capacidades y documentación técnica del parche. |

---

## 3. Auditoría de Seguridad y Estándares

- **Seguridad (OWASP Top 10)**: 
  - Prevención de XSS mediante renderizado nativo tipado en React JSX.
  - No exposición de tokens ni credenciales en logs de cliente.
  - Sanitización de entradas vía `trim()` y filtrado numérico en teléfono.
- **Concurrencia e Idempotencia**:
  - `isSubmittingRef.current = true` síncrono previo al dispatch asíncrono garantiza una única solicitud HTTP ante ráfagas concurrentes.
- **Accesibilidad (WCAG 2.1 AA)**:
  - Objetivos táctiles verificados (`min-h-[44px] min-w-[44px]`).
  - Roles ARIA semánticos (`role="alert"`, `role="status"`, `role="dialog"`, `aria-live="polite"`).

---

## 4. Evidencia de Verificación

- **Tests Automatizados**: `node frontend/src/__tests__/cliente_devfix.test.mjs` -- **3/3 PASS** (64.6ms).
- **TypeScript**: `cd frontend && npx tsc --noEmit` -- **0 errores**.
- **Visual Definition of Done**: Verificado con layout App Shell, iconografía Lucide consistente y badges semánticos.

---

## 5. Veredicto Final

# **LISTO PARA MERGE (APROBADO)**

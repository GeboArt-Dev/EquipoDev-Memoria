---
tags:
  - CheckIn
  - code-review
tipo: code-review
proyecto: CheckIn
feature: Regimen-Disciplinario-Progresivo-Amonestaciones
adr: ADR 035
fecha: 2026-11-26
auditor: Code Reviewer (Equipo CheckIn / TÊTE 360)
resultado: CAMBIOS REQUERIDOS
---

# INFORME DE CODE REVIEW — AUDITORÍA ADR 035 (RÉGIMEN DISCIPLINARIO PROGRESIVO Y AMONESTACIONES ESCRITAS)

- **Iniciativa:** Régimen Disciplinario Progresivo y Amonestaciones Escritas (Arts. 42 y 47 CT) (ADR 035)
- **Fecha:** 2026-11-26
- **Auditor:** Code Reviewer (Equipo CheckIn / TÊTE 360)
- **Contrato Base:** [[GeboArt.Dev/Proyectos/CheckIn/ADR/ADR 035 - Regimen Disciplinario Progresivo Amonestaciones Escritas Arts 42 y 47 CT|ADR 035]]
- **Informe de QA:** [[GeboArt.Dev/Proyectos/CheckIn/QA/QA - Regimen-Disciplinario-Progresivo-Amonestaciones|QA ADR 035 (APROBADO)]]
- **Estado:** **CAMBIOS REQUERIDOS** (RECHAZADO PREVIO A MERGE)

---

## 1. Verificación de Entorno y Suites de Pruebas (DoD)

- **Verificación Estática de Tipos (TypeScript):**
  - `npx tsc --noEmit` completado exitosamente con **0 errores** (código de salida 0).
- **Pruebas Específicas de la Feature (ADR 035):**
  - `tests/qa-adr035-disciplinary.test.ts` (15 tests passed — 100% verde).
  - `tests/qa-adr035-disciplinary-edge.test.ts` (16 tests passed — 100% verde).
  - `tests/qa-adr035-disciplinary-ui.test.tsx` (18 tests passed — 100% verde).
  - `src/app/admin/empleados/surfaces-3a.test.tsx` (26 tests passed — 100% verde).
  - **Subtotal Feature ADR 035:** 75 tests ejecutados, 75 pasados (100%).
- **Suite de Regresión de Diseño y Accesibilidad (`tests/qa-rediseno.test.ts`):**
  - **1 test fallido**: `H2 consistencia: sin restos del diseño anterior > ningún componente quita el contorno de foco (outline-none) sin reemplazo`.
  - **Archivo infractor:** `src/app/admin/asistencia/punch-parts.tsx:208` por incorporación de la clase `focus-visible:outline-none`.
- **Suite Global Vitest (`npm test`):**
  - Fallo en ejecución completa debido a la regresión introducida en `punch-parts.tsx` que vulnera la invariante de diseño accesible del sistema.

---

## 2. Hallazgos por Severidad

### 2.1. Hallazgos Críticos (Bloqueantes)
- `[Bloqueante] src/app/admin/asistencia/punch-parts.tsx:208 - Uso de 'focus-visible:outline-none' que viola el estándar de diseño accesible del proyecto y quiebra el test de regresión 'tests/qa-rediseno.test.ts' | Impacto: Regresión en la suite de pruebas automatizadas y degradación de foco accesible WCAG 2.1 AA | Solución: Eliminar 'focus-visible:outline-none' de className en DisciplinarySuggestionBadge dejando únicamente 'className="inline-flex cursor-pointer rounded-full focus-visible:ring-2 focus-visible:ring-brand focus-visible:ring-offset-2"'`

### 2.2. Hallazgos Mayores
- *0 hallazgos mayores detectados.* Los Route Handlers, la persistencia en Prisma, el cálculo SHA-256 de no-repudio y el generador PDFKit cumplen estrictamente con los contratos del ADR 035.

### 2.3. Hallazgos Menores
- *Observación de entorno:* `tests/qa-devfix-login-user.test.ts` consulta la base de datos real sin mocks; requiere instancia activa local de PostgreSQL para pasar en local cuando no se ejecutan las suites en entorno aislado.

---

## 3. Matriz de Auditoría Exhaustiva

| Dimensión Auditada | Evaluación | Evidencia / Comportamiento Observado |
| :--- | :---: | :--- |
| **Seguridad y Multi-Tenancy** | **CONFORME** | Aislamiento forzoso por `companyId` en todas las consultas y mutaciones (`POST`, `GET`, `PATCH`, `GET /pdf`). Validación estricta que impide consultar o asociar amonestaciones de colaboradores ajenos al tenant. |
| **Control de Acceso (RBAC)** | **CONFORME** | Restricción rigurosa a `MANAGER_ROLES` (`SUPER_ADMIN`, `ADMIN`, `HR`). Bloqueo con HTTP 403 Forbidden para rol `SUPERVISOR` y `EMPLOYEE` en todos los endpoints de amonestaciones. |
| **Inmutabilidad y No-Repudio** | **CONFORME** | Cálculo canónico de huella criptográfica SHA-256 sobre datos fácticos normalizados y ordenados. Si el colaborador ya firmó (`SIGNED`), se bloquea taxativamente la mutación a negativa con testigos (HTTP 400). Trazabilidad obligatoria de emisión, firma y descarga en `AuditLog`. |
| **Cumplimiento Legal Dominicano** | **CONFORME** | Sustentado en Arts. 42 y 47 CT y jurisprudencia unificada de la SCJ (memoria histórica de 6 meses). Filtro bloqueante anti-multas (Arts. 196 y 211 CT). Bloque 2 para dos (2) testigos patronales con Cédula JCE verificada con Módulo 10. |
| **Salida Vectorial PDFKit (Exactitud)** | **CONFORME** | `generateDisciplinaryNoticePdf` y `generateDgtNoticePdf` producen exactamente 1 página tamaño Letter (612 x 792 pt). Paginación delimitada a máximo 4 ocurrencias fácticas tabuladas y descripción con truncado seguro que evita desbordes. |
| **Frontend Baseline Web & Accesibilidad** | **NO CONFORME (1 FALLO)** | Los componentes `DisciplinaryModal` y `DisciplinaryNoticeDrawer` implementan `<dialog>` nativo, Container Queries `@container`, cero clases `dark:` y touch targets $\ge 44\times 44\text{px}$. Sin embargo, `src/app/admin/asistencia/punch-parts.tsx:208` incluyó `focus-visible:outline-none`, violando la regla de foco del design system. |
| **Documentación y Sincronización** | **CONFORME** | `README.md` actualizado con resumen de la feature y catálogo de funciones. ADR 035 y Certificado QA vinculados en la memoria de Obsidian. |

---

## 4. Diff Concreto para Subsanación

En `src/app/admin/asistencia/punch-parts.tsx`, línea 208:

```diff
--- a/src/app/admin/asistencia/punch-parts.tsx
+++ b/src/app/admin/asistencia/punch-parts.tsx
@@ -205,3 +205,3 @@ export function DisciplinarySuggestionBadge({
       title="Acumula tardanzas o ausencias que ameritan advertencia según Arts. 42 y 47 CT"
-      className="inline-flex cursor-pointer rounded-full focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-brand focus-visible:ring-offset-2"
+      className="inline-flex cursor-pointer rounded-full focus-visible:ring-2 focus-visible:ring-brand focus-visible:ring-offset-2"
     >
```

---

## 5. Veredicto Final

**CAMBIOS REQUERIDOS**

Se deniega la autorización para merge hasta subsanar la regresión en `src/app/admin/asistencia/punch-parts.tsx:208` y verificar la suite `tests/qa-rediseno.test.ts` en verde (100%).

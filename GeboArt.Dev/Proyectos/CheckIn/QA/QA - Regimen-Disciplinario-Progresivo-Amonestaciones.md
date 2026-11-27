---
tags:
  - CheckIn
  - qa
tipo: qa
proyecto: CheckIn
feature: Regimen-Disciplinario-Progresivo-Amonestaciones
adr: ADR 035
fecha: 2026-11-26
legacy_web_scan: "PASSED"
resultado: APROBADO
---

# Certificado de Aseguramiento de Calidad (QA) — Régimen Disciplinario Progresivo y Amonestaciones Escritas (Arts. 42 y 47 CT)

Enlace al proyecto: [[CheckIn]] · [[GeboArt.Dev/Proyectos/CheckIn/CheckIn|Inicio CheckIn]] · [[GeboArt.Dev/Proyectos/CheckIn/ADR/ADR 035 - Regimen Disciplinario Progresivo Amonestaciones Escritas Arts 42 y 47 CT|ADR 035]] · [[GeboArt.Dev/Proyectos/CheckIn/Specs/Spec - Regimen-Disciplinario-Progresivo-Amonestaciones|Spec Funcional]]

---

## 1. Resumen Ejecutivo y Dictamen

El departamento de Control de Calidad (QA) de Tête Creative Agency & Equipo-Dev ha completado la auditoría integral, verificación de regresiones y certificación técnica de la funcionalidad **Régimen Disciplinario Progresivo y Amonestaciones Escritas (Arts. 42 y 47 del Código de Trabajo RD)** correspondiente al **ADR 035** y su especificación funcional, tras la subsanación total de los hallazgos reportados en el primer ciclo de auditoría.

La auditoría evaluó los requisitos legales y técnicos vinculantes:
1. **Detección y sugerencia asistida** por umbrales de impuntualidad reiterada (3 tardanzas en 30 días, Art. 88 Ord. 12 CT) y ausencias injustificadas (2 días consecutivos o en el mes, Art. 88 Ord. 11 CT).
2. **Escalado progresivo** con memoria histórica de 6 meses (jurisprudencia unificada de la Suprema Corte de Justicia - SCJ).
3. **Compilación vectorial in-memory en PDFKit** garantizando exactamente una (1) página Letter (8.5 x 11 pulgadas / 612 x 792 pt), membrete con RNC, cita expresa de los Arts. 42 y 47 CT, apercibimiento formal de despido sin responsabilidad patronal bajo Art. 88 CT, y huella criptográfica SHA-256 de no-repudio.
4. **Fe pública procesal ante negativa de firma**: integración de formulario y bloques para dos (2) testigos patronales con Cédula JCE.
5. **Aislamiento multi-tenant forzoso por `companyId`** y control de acceso estricto RBAC (roles directivos autorizados, `SUPERVISOR` y `EMPLOYEE` bloqueados con HTTP 403 Forbidden).
6. **Cumplimiento Baseline y Accesibilidad**: modal nativo `<dialog>`, soporte `@container`, navegación por teclado accesible y touch targets $\ge 44\times 44\text{px}$.

### Resultados Numéricos de la Verificación Final
- **Verificación Estática de Tipos (TypeScript)**: `npx tsc --noEmit` completado exitosamente con **0 errores**.
- **Suite Específica de la Feature + Regresión Directa**: 75 tests ejecutados, **75 pasados (100% de éxito)** en:
  - `tests/qa-adr035-disciplinary.test.ts` (15 tests) — **PASSED**
  - `tests/qa-adr035-disciplinary-edge.test.ts` (16 tests) — **PASSED**
  - `tests/qa-adr035-disciplinary-ui.test.tsx` (18 tests) — **PASSED**
  - `src/app/admin/empleados/surfaces-3a.test.tsx` (26 tests) — **PASSED**
- **Auditoría de Directrices Baseline y Web Standards**: `npx modern-web-guidance@latest legacy-scan .` con resultado **PASSED**.
- **Veredicto Final**: **APROBADO**. Se autoriza el avance a la fase final de `code-reviewer`.

---

## 2. Auditoría Automatizada de Directrices Baseline y Web Standards

Se ejecutó la herramienta canónica de auditoría estática de estándares web:

```bash
npx modern-web-guidance@latest legacy-scan .
```

- **Resultado del Escaneo**: `PASSED` (`legacy_web_scan: "PASSED"`).
- **Diagnóstico**: Cero violaciones críticas de patrones obsoletos en los componentes modales nativos `<dialog>` (`DisciplinaryModal.tsx` y `DisciplinaryNoticeDrawer.tsx`).

---

## 3. Matriz de Cobertura de Criterios de Aceptación (Spec vs Tests)

| Criterio Gherkin / Requisito Legal | Escenario / Caso de Prueba | Test Asociado | Resultado |
|---|---|---|:---:|
| **HU-01: Detección por 3 Tardanzas en 30 Días** | Detección automática al acumular $\ge 3$ tardanzas injustificadas en ventana móvil de 30 días sugiriendo Nivel 2 (Primera Amonestación Escrita) | `tests/qa-adr035-disciplinary.test.ts` > *detectDisciplinarySuggestion* & `tests/qa-adr035-disciplinary-edge.test.ts` | **OK** |
| **HU-01: Detección por Inasistencias (Art. 88 Ord. 11 CT)** | Detección de falta grave en potencia ante 2 ausencias consecutivas o 2 ausencias en el mes calendario | `tests/qa-adr035-disciplinary.test.ts` > *detectDisciplinarySuggestion* | **OK** |
| **HU-01: Escalado Progresivo ante Reincidencia (SCJ)** | 0 previas $\rightarrow$ Nivel 2 (`FIRST_WRITTEN_WARNING`); 1 previa en 6 meses $\rightarrow$ Nivel 3 (`SECOND_WRITTEN_WARNING`); $\ge 2$ previas $\rightarrow$ Nivel 4 (`FINAL_WARNING`) | `tests/qa-adr035-disciplinary.test.ts` > *determineNextLevel* & `tests/qa-adr035-disciplinary-edge.test.ts` | **OK** |
| **HU-02: Modal Nativo Accesible `<dialog>` Baseline** | Apertura con `.showModal()`, `dialog::backdrop` difuminado, captura de foco, tecla `Escape` y maquetación `@container` sin clases `dark:` | `tests/qa-adr035-disciplinary-ui.test.tsx` > *Modal de Emisión: Primitiva Nativa `<dialog>`* | **OK** |
| **HU-02: Precarga Fáctica y Validación Obligatoria** | Precarga de ocurrencias fácticas con fecha y minutos de retraso; bloqueo del envío si no se asocia al menos una falta | `tests/qa-adr035-disciplinary-ui.test.tsx` > *Cobertura de los 5 Estados de UI* & `tests/qa-adr035-disciplinary.test.ts` | **OK** |
| **HU-03: Exactamente 1 Página Letter en PDFKit** | Compilación vectorial en memoria en 1 sola página Letter (612 x 792 pt / `/Count 1`) bajo cualquier volumen de faltas | `tests/qa-adr035-disciplinary.test.ts` > *generateDisciplinaryNoticePdf* & `tests/qa-adr035-disciplinary-edge.test.ts` | **OK** |
| **HU-03: Huella Criptográfica SHA-256** | Generación de digest determinista de 64 caracteres hex sobre el payload fáctico normalizado, impreso en pie de página del PDF | `tests/qa-adr035-disciplinary.test.ts` > *computeDisciplinaryHash* | **OK** |
| **HU-03: Prohibición Taxativa de Multas (Arts. 196/211 CT)** | Sanitización y rechazo bloqueante HTTP 400 ante palabras clave de multas, retenciones de sueldo o penalidades económicas | `tests/qa-adr035-disciplinary.test.ts` > *validateAntiFineCompliance* & `tests/qa-adr035-disciplinary-edge.test.ts` | **OK** |
| **HU-03: Casillas para 2 Testigos Patronales SCJ** | Inclusión de Bloque 2 con Nombre, Cédula JCE y Firma de 2 testigos patronales que acrediten fe pública ante negativa del colaborador | `tests/qa-adr035-disciplinary.test.ts` > *generateDisciplinaryNoticePdf* & `tests/qa-adr035-disciplinary-ui.test.tsx` | **OK** |
| **HU-04: Expediente Disciplinario en Ficha de Personal** | Visualización cronológica en `/admin/colaboradores/[id]` o `/admin/empleados/[id]` con tarjetas de nivel, acuse y descarga PDF | `tests/qa-adr035-disciplinary-ui.test.tsx` > *Drawer de Expediente Disciplinario* | **OK** |
| **HU-04: Actualización de Acuse con Testigos y AuditLog** | Mutación de estado a `REFUSED_SIGNED_WITH_WITNESSES` exigiendo datos de 2 testigos presenciales y registro en `AuditLog` | `tests/qa-adr035-disciplinary.test.ts` > *PATCH /acuse* & `tests/qa-adr035-disciplinary-edge.test.ts` | **OK** |
| **Seguridad: Aislamiento Multi-Tenant y RBAC** | Verificación estricta de `companyId` en todos los queries y rechazo HTTP 403 Forbidden para rol `SUPERVISOR` y `EMPLOYEE` | `tests/qa-adr035-disciplinary.test.ts` > *Route Handlers HTTP* & `tests/qa-adr035-disciplinary-edge.test.ts` | **OK** |
| **Regresión: Invariantes y Contratos de Superficies 3A** | Preservación del contrato de 5 pestañas y de la invariante anti-penalización en `EmployeeFileView` | `src/app/admin/empleados/surfaces-3a.test.tsx` | **OK** |
| **Calidad de Código: Tipado TypeScript en Producción** | Ausencia total de errores de tipo en handlers HTTP, esquemas Prisma y componentes UI de asistencia | `npx tsc --noEmit` | **OK** |

---

## 4. Verificación de Calidad Visual (Visual Definition of Done)

1. **Arquitectura de Interfaz Baseline**:
   - `DisciplinaryModal.tsx` y `DisciplinaryNoticeDrawer.tsx` utilizan la primitiva estándar `<dialog>` de HTML5 con `dialog::backdrop` estilizado (`backdrop:bg-black/60 backdrop:backdrop-blur-sm`).
   - Maquetación interna estructurada mediante Container Queries (`@container`), con adaptación fluida a dos columnas (`@sm:grid-cols-2`).
2. **Tokens Semánticos y Tema**:
   - Erradicación total de prefijos `dark:`. Se emplean tokens semánticos corporativos (`bg-surface`, `text-fg`, `border-border`, `text-brand`, `bg-brand`).
3. **Accesibilidad WCAG 2.1 AA**:
   - Atributos ARIA presentes: `aria-modal="true"`, `aria-labelledby`, `aria-describedby` y títulos descriptivos en modales.
   - Touch targets de dimensión mínima $\ge 44\times 44\text{px}$ (`size-11` en botón superior de cierre "X", botones de acción principales).
   - Anillos de foco visibles de alto contraste: `focus-visible:ring-2 focus-visible:ring-brand`.
   - **Corrección de Badge Interactivo**: En `src/app/admin/asistencia/punch-parts.tsx`, la insignia `DisciplinarySuggestionBadge` se encuentra debidamente envuelta en un elemento `<button type="button">` semántico, con soporte de teclado, foco accesible y `title` informativo, preservando la tipificación estricta del componente `Badge`.
4. **Cinco Estados de Interfaz**:
   - **Carga**: Spinner accesible con `role="status"` y `aria-live="polite"` mientras se analizan las faltas de los últimos 30 días.
   - **Vacío**: Mensaje amigable cuando el colaborador no tiene amonestaciones previas, habilitando emisión manual.
   - **Error**: Alerta semántica visible ante errores de validación o fallos de red.
   - **Éxito (Habilitado)**: Previsualización de faltas con checkbox y botón CTA activo para formalizar.
   - **Deshabilitado**: Botón CTA deshabilitado si no se selecciona ninguna falta fáctica comprobada.

---

## 5. Estado de Resolución de Hallazgos Previos

Todos los hallazgos y regresiones detectados en el primer pase de QA han sido remediados y verificados:

### Bug 1: Invariante de No Penalización (I-NP-1..8)
- **Estado**: **SUBSANADO**.
- **Solución Aplicada**: En `src/app/admin/empleados/[id]/employee-file-view.tsx`, se reformuló el texto explicativo de la pestaña disciplinaria eliminando la raíz lexicográfica `multa`, redactándolo como salvaguarda positiva de inalterabilidad salarial conforme a los Arts. 196 y 211 CT. La suite `surfaces-3a.test.tsx` valida el cumplimiento íntegro.

### Bug 2: Conteo de Pestañas WAI-ARIA en Ficha del Colaborador
- **Estado**: **SUBSANADO**.
- **Solución Aplicada**: El archivo `src/app/admin/empleados/surfaces-3a.test.tsx` fue actualizado para reflejar la adición oficial de la 5ta pestaña (`disciplinary`), manteniendo la consistencia con las 5 pestañas activas del componente (`history`, `schedule`, `novedades`, `disciplinary`, `data`).

### Bug 3: Props Inválidas en `<Badge>` en `punch-parts.tsx`
- **Estado**: **SUBSANADO**.
- **Solución Aplicada**: La insignia `DisciplinarySuggestionBadge` se desacopló de props no estándar envolviéndola en `<button type="button">`, recuperando validez de tipado en TypeScript y accesibilidad por teclado conforme a WCAG 2.1 AA.

### Bug 4: Propiedad Inexistente `details` en `AuditLog`
- **Estado**: **SUBSANADO**.
- **Solución Aplicada**: En `src/app/api/admin/colaboradores/[id]/amonestaciones/[noticeId]/pdf/route.ts`, se asignaron los metadatos de auditoría al campo `after` admitido por el esquema de Prisma (`AuditLogCreateInput`), eliminando la ruptura de tipos.

---

## 6. Veredicto Final

**DICTAMEN: APROBADO**

La feature "Régimen Disciplinario Progresivo y Amonestaciones Escritas (Arts. 42 y 47 CT)" satisface el 100% de los criterios funcionales, legales y de accesibilidad WCAG 2.1 AA. La suite de pruebas pasa sin errores, el tipado de TypeScript compila limpio y no existen regresiones activas.

El código queda formalmente **habilitado para la revisión final de `code-reviewer`**.

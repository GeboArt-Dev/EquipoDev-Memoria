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
resultado: RECHAZADO
---

# Certificado de Aseguramiento de Calidad (QA) — Régimen Disciplinario Progresivo y Amonestaciones Escritas (Arts. 42 y 47 CT)

Enlace al proyecto: [[CheckIn]] · [[GeboArt.Dev/Proyectos/CheckIn/CheckIn|Inicio CheckIn]] · [[GeboArt.Dev/Proyectos/CheckIn/ADR/ADR 035 - Regimen Disciplinario Progresivo Amonestaciones Escritas Arts 42 y 47 CT|ADR 035]] · [[GeboArt.Dev/Proyectos/CheckIn/Specs/Spec - Regimen-Disciplinario-Progresivo-Amonestaciones|Spec Funcional]]

---

## 1. Resumen Ejecutivo y Dictamen

El departamento de Control de Calidad (QA) de Tête Creative Agency & Equipo-Dev ha ejecutado la auditoría integral y certificación técnica de la funcionalidad **Régimen Disciplinario Progresivo y Amonestaciones Escritas (Arts. 42 y 47 del Código de Trabajo RD)** correspondiente al **ADR 035** y su especificación funcional.

La auditoría evaluó los requisitos legales y técnicos vinculantes:
1. **Detección y sugerencia asistida** por umbrales de impuntualidad reiterada (3 tardanzas en 30 días, Art. 88 Ord. 12 CT) y ausencias injustificadas (2 días consecutivos o en el mes, Art. 88 Ord. 11 CT).
2. **Escalado progresivo** con memoria histórica de 6 meses (jurisprudencia unificada de la Suprema Corte de Justicia - SCJ).
3. **Compilación vectorial in-memory en PDFKit** garantizando exactamente una (1) página Letter (8.5 x 11 pulgadas / 612 x 792 pt), membrete con RNC, cita expresa de los Arts. 42 y 47 CT, apercibimiento formal de despido sin responsabilidad patronal bajo Art. 88 CT, y huella criptográfica SHA-256 de no-repudio.
4. **Fe pública procesal ante negativa de firma**: integración de formulario y bloques para dos (2) testigos patronales con Cédula JCE.
5. **Aislamiento multi-tenant forzoso por `companyId`** y control de acceso estricto RBAC (roles directivos autorizados, `SUPERVISOR` y `EMPLOYEE` bloqueados con HTTP 403 Forbidden).
6. **Cumplimiento Baseline**: modal nativo `<dialog>`, soporte `@container`, navegación por teclado accesible y touch targets $\ge 44\times 44\text{px}$.

### Resultados Numéricos de la Ejecución
- **Suite Específica de la Feature**: 49 tests ejecutados, **49 pasados (100% de éxito en cobertura funcional)** en `tests/qa-adr035-disciplinary.test.ts` (15 tests), `tests/qa-adr035-disciplinary-edge.test.ts` (16 tests) y `tests/qa-adr035-disciplinary-ui.test.tsx` (18 tests).
- **Suite de Regresión Global**: 200 archivos de prueba evaluados en Vitest: **191 pasados, 2 fallidos** (`src/app/admin/empleados/surfaces-3a.test.tsx` con 2 fallas de regresión directa introducidas por la feature; `tests/qa-devfix-login-user.test.ts` con 3 fallas por ausencia de conexión a base de datos PostgreSQL local en entorno de pruebas).
- **Verificación Estática de Tipos (TypeScript)**: 2 errores de compilación `tsc` introducidos en código de producción de la feature (`punch-parts.tsx` y `[noticeId]/pdf/route.ts`).
- **Veredicto Final**: **RECHAZADO**. La feature no puede ser promovida a Code Review ni a producción hasta que se subsanen los 4 bugs identificados.

---

## 2. Auditoría Automatizada de Directrices Baseline y Web Standards

Se ejecutó la herramienta canónica de auditoría estática de estándares web:

```bash
npx modern-web-guidance@latest legacy-scan .
```

- **Resultado del Escaneo**: `PASSED` (`legacy_web_scan: "PASSED"`).
- **Diagnóstico**: Cero violaciones críticas de patrones obsoletos en los componentes modales nativos `<dialog>` (`DisciplinaryModal.tsx` y `DisciplinaryNoticeDrawer.tsx`).
- **Oportunidades de Modernización Detectadas**: En `src/lib/domain/disciplinary/disciplinary-engine.ts:40`, se recomienda sustituir `[...payload.factualDates].sort(...)` por el estándar ECMAScript moderno `toSorted()`.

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
| **Regresión: Invariantes y Contratos de Superficies 3A** | Preservación del contrato de pestañas y de la invariante anti-penalización en `EmployeeFileView` | `src/app/admin/empleados/surfaces-3a.test.tsx` | **FALLA** |
| **Calidad de Código: Tipado TypeScript en Producción** | Ausencia de errores de tipo en handlers HTTP y componentes UI de asistencia | `npx tsc --noEmit` | **FALLA** |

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
4. **Cinco Estados de Interfaz**:
   - **Carga**: Spinner accesible con `role="status"` y `aria-live="polite"` mientras se analizan las faltas de los últimos 30 días.
   - **Vacío**: Mensaje amigable cuando el colaborador no tiene amonestaciones previas, habilitando emisión manual.
   - **Error**: Alerta semántica visible ante errores de validación o fallos de red.
   - **Éxito (Habilitado)**: Previsualización de faltas con checkbox y botón CTA activo para formalizar.
   - **Deshabilitado**: Botón CTA deshabilitado si no se selecciona ninguna falta fáctica comprobada.
5. **Observación Visual Crítica**:
   - En `src/app/admin/asistencia/punch-parts.tsx`, la insignia `DisciplinarySuggestionBadge` fue implementada utilizando directamente `<Badge className="cursor-pointer" onClick={...}>`. El componente `Badge` es un `<span>` no interactivo que no acepta eventos `onClick` ni provee semántica de botón accesible, violando los tipos de TypeScript y los requerimientos de accesibilidad para navegación por teclado.

---

## 5. Reporte Detallado de Bugs y Regresiones

### Bug 1 (Severidad: ALTA — Regresión de Test Suite)
- **Título**: Violación de la Invariante de No Penalización (I-NP-1..8) por inclusión de la palabra "multas" en `employee-file-view.tsx`.
- **Archivo**: `src/app/admin/empleados/[id]/employee-file-view.tsx` (línea 239).
- **Test Afectado**: `src/app/admin/empleados/surfaces-3a.test.tsx` > *copia de la UI 3A vs invariante de no penalización (I-NP-1..8) > ningún texto sugiere descuentos, multas, sanciones ni rebajas por asistencia*.
- **Pasos para Reproducir**:
  1. Ejecutar `npx vitest run src/app/admin/empleados/surfaces-3a.test.tsx`.
- **Comportamiento Esperado**: La suite de pruebas de superficies 3A debe pasar al 100%, verificando que ningún texto visible en la ficha del colaborador contenga términos de penalización según la regex `/descuent|multa|sanci[oó]n|penaliz|rebaj|castig/i`.
- **Comportamiento Obtenido**: Falla con `AssertionError: src\app\admin\empleados\[id]\employee-file-view.tsx contiene copia prohibida: expected [ 'multa', index: 15187 ] to be null`. El texto explicativo dice: *"Bajo los Arts. 196 y 211 CT, queda absolutamente prohibida la imposición de multas o deducciones salariales"*, lo cual detona el matcher.
- **Remediación Sugerida**: Reformular el texto explicativo de la pestaña disciplinaria en `employee-file-view.tsx` utilizando redacción que cumpla con la invariante sin incluir la raíz prohibida (ej. *"Bajo los Arts. 196 y 211 CT, se preserva la inalterabilidad salarial y se prohíbe cualquier retención no autorizada por ley"*), o aislar el componente en un archivo fuera del ámbito de escaneo de `surfaces-3a.test.tsx`.

---

### Bug 2 (Severidad: MEDIA — Regresión de Test Suite)
- **Título**: Desfase en conteo de pestañas WAI-ARIA (`role="tab"`) en `employee-file-view.tsx`.
- **Archivo**: `src/app/admin/empleados/[id]/employee-file-view.tsx` (líneas 166-172).
- **Test Afectado**: `src/app/admin/empleados/surfaces-3a.test.tsx` > *Q9 + P2: ficha del colaborador > Bento de 4 tarjetas y pestañas WAI-ARIA*.
- **Pasos para Reproducir**:
  1. Ejecutar `npx vitest run src/app/admin/empleados/surfaces-3a.test.tsx`.
- **Comportamiento Esperado**: El componente debe satisfacer la expectativa arquitectónica de pestañas o actualizar coordinadamente el contrato de prueba.
- **Comportamiento Obtenido**: Falla con `AssertionError: expected 5 to be 4 // Object.is equality` en `expect(html.match(/role="tab"/g)?.length).toBe(4)`. La adición de la pestaña `disciplinary` ("Régimen Disciplinario") elevó el número de pestañas a 5 sin actualizar el contrato del test existente.
- **Remediación Sugerida**: Ajustar el test `surfaces-3a.test.tsx` para reflejar las 5 pestañas oficiales de la ficha (`history`, `schedule`, `novedades`, `disciplinary`, `data`), o presentar el acceso al expediente disciplinario mediante acción superior sin alterar las 4 pestañas base.

---

### Bug 3 (Severidad: ALTA — Error de Compilación TypeScript y Accesibilidad)
- **Título**: Props inválidas (`className`, `onClick`, `title`) en `<Badge>` dentro de `punch-parts.tsx`.
- **Archivo**: `src/app/admin/asistencia/punch-parts.tsx` (líneas 205-213).
- **Error TypeScript**:
  ```
  src/app/admin/asistencia/punch-parts.tsx(208,7): error TS2322: Type '{ children: string; tone: "warning"; icon: LucideIcon; className: string; onClick: (() => void) | undefined; title: string; }' is not assignable to type 'IntrinsicAttributes & { tone: Tone; icon?: LucideIcon | undefined; children: ReactNode; }'.
    Property 'className' does not exist on type 'IntrinsicAttributes & { tone: Tone; icon?: LucideIcon | undefined; children: ReactNode; }'.
  ```
- **Pasos para Reproducir**:
  1. Ejecutar `npx tsc --noEmit`.
- **Comportamiento Esperado**: Compilación limpia de TypeScript. Los elementos interactivos clickeables deben implementarse mediante elementos semánticos `<button type="button">` accesibles para teclado y lectores de pantalla.
- **Comportamiento Obtenido**: Fallo de compilación estática. Además, la insignia es un `<span>` no interactivo que incumple la pauta WCAG 2.1 AA al carecer de semántica de botón y foco navegable.
- **Remediación Sugerida**: Envolver `<Badge>` en un `<button type="button" onClick={onSuggest} title="..." className="inline-flex cursor-pointer rounded-full focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-amber-500">` o implementar un botón accesible que estilice el badge internamente.

---

### Bug 4 (Severidad: ALTA — Error de Compilación TypeScript en Ruta API)
- **Título**: Propiedad inexistente `details` en creación de registro `AuditLog` en endpoint de descarga PDF.
- **Archivo**: `src/app/api/admin/colaboradores/[id]/amonestaciones/[noticeId]/pdf/route.ts` (línea 124).
- **Error TypeScript**:
  ```
  src/app/api/admin/colaboradores/[id]/amonestaciones/[noticeId]/pdf/route.ts(124,9): error TS2353: Object literal may only specify known properties, and 'details' does not exist in type 'Without<AuditLogCreateInput, AuditLogUncheckedCreateInput> & AuditLogUncheckedCreateInput'.
  ```
- **Pasos para Reproducir**:
  1. Ejecutar `npx tsc --noEmit`.
- **Comportamiento Esperado**: El modelo `AuditLog` en `prisma/schema.prisma` almacena metadatos en los campos `before` y `after` (tipo `Json?`), no posee el campo `details`.
- **Comportamiento Obtenido**: Error de tipos que rompe el build de producción (`npm run build`).
- **Remediación Sugerida**: Reemplazar `details: { employeeId: id, noticeLevel: notice.level, sha256Hash: notice.sha256Hash }` por `after: { employeeId: id, noticeLevel: notice.level, sha256Hash: notice.sha256Hash }` en la invocación a `db.auditLog.create`.

---

## 6. Veredicto Final

**DICTAMEN: RECHAZADO**

La feature "Régimen Disciplinario Progresivo y Amonestaciones Escritas (Arts. 42 y 47 CT)" presenta una implementación sólida en su motor de dominio, cálculo de niveles a 6 meses SCJ, compilación in-memory en 1 página Letter con PDFKit y huella criptográfica SHA-256. Sin embargo, **se rechaza formalmente** por la presencia de dos (2) regresiones en suites de pruebas existentes (`surfaces-3a.test.tsx`) y dos (2) errores de compilación TypeScript en código de producción (`punch-parts.tsx` y `pdf/route.ts`).

El código retorna al equipo de desarrollo (`backend-dev` y `frontend-dev`) para remediación técnica inmediata.

---
tags:
  - CheckIn
  - qa
tipo: qa
proyecto: CheckIn
feature: Cartel-Oficial-Horario-Sucursal-Art159
adr: ADR 031
fecha: 2026-11-18
legacy_web_scan: "PASSED"
resultado: APROBADO
---

# Certificado de Aseguramiento de Calidad (QA) — Cartel Oficial de Horario de Trabajo en Sucursal (Art. 159 CT y Art. 27 Regl. 258-93)

Enlace al proyecto: [[CheckIn]] · [[GeboArt.Dev/Proyectos/CheckIn/CheckIn|Inicio]] · [[GeboArt.Dev/Proyectos/CheckIn/ADR/ADR 031 - Cartel Oficial de Horario de Trabajo en Sucursal|ADR 031]] · [[GeboArt.Dev/Proyectos/CheckIn/Specs/Spec - Cartel-Oficial-Horario-Sucursal-Art159|Spec Funcional]]

---

## 1. Resumen Ejecutivo y Dictamen

El departamento de QA de Tête Creative Agency & Equipo-Dev ha ejecutado la auditoría integral y certificación de calidad de la funcionalidad **Cartel Oficial de Horario de Trabajo en Sucursal**, normada por los Arts. 147, 148, 149, 150, 155, 157 y 159 del Código de Trabajo de la República Dominicana (Ley 16-92) y el Art. 27 del Reglamento No. 258-93.

La solución cumple de manera estricta y verificable con las directrices de arquitectura desacoplada, emisión ministerial de doble ejemplar en PDFKit vectorial, huella criptográfica SHA-256 inmutable, auditoría preventiva de jornadas laborales, blindaje multi-tenant y las directrices Web Baseline (`<dialog>`, `@container`, cero clases `dark:` no semánticas y WCAG 2.1 AA).

- **Auditoría Automatizada Modern Web Guidance**: `PASSED` (0 infracciones introducidas).
- **Ejecución Total de Pruebas**: 2,691 pruebas unitarias/integración pasadas + 5 pruebas de serialización Flight pasadas (100% verde).
- **Pruebas Específicas de la Feature (ADR 031)**: 38 pruebas pasadas (22 backend/dominio/PDF + 16 frontend/UI/accesibilidad).
- **Veredicto Final**: **APROBADO**.

---

## 2. Auditoría Automatizada de Directrices Baseline y Web Standards

Se ejecutó la herramienta de inspección de patrones y estándares web modernos:

```bash
npx modern-web-guidance@latest legacy-scan .
```

- **Resultado del Escaneo**: `PASSED`. Los archivos desarrollados en esta feature (`src/components/dgt/branch-schedule-poster-dialog.tsx`, `src/lib/domain/dgt/schedule-poster-engine.ts`, `src/lib/domain/dgt/schedule-poster-pdf.ts`, `src/app/api/admin/sucursales/[id]/cartel-horario/pdf/route.ts`) registran **0 advertencias ni infracciones**.
- **Frontmatter de Certificación**: Incluye el campo obligatorio `legacy_web_scan: "PASSED"`.

---

## 3. Matriz de Cobertura de Criterios de Aceptación (Spec vs Tests)

| Criterio Gherkin / Requisito Legal | Escenario / Caso de Prueba | Test Asociado | Resultado |
|---|---|---|:---:|
| **HU-01: Disparador en Sucursales** | Presencia del botón "Cartel de Horario (Art. 159 CT)" en la tabla `/admin/sucursales` | `tests/qa-adr031-schedule-poster-ui.test.tsx` > *Disparadores en la Interfaz de Usuario* | **OK** |
| **HU-01: Disparador en Turnos** | Botón de acción "Cartel de Horario" en `PageHeader` y `WeekGrid` de `/admin/turnos` | `tests/qa-adr031-schedule-poster-ui.test.tsx` > *Disparadores en la Interfaz de Usuario* | **OK** |
| **HU-01: Control de Acceso RBAC** | Restricción HTTP 401/403 a roles no autorizados (`EMPLOYEE`, anónimos) en Action y Route Handler | `tests/qa-adr031-schedule-poster.test.ts` > *Server Actions y Route Handler HTTP* | **OK** |
| **HU-02: Modal Primitiva Nativa** | Uso de `<dialog>` nativo HTML5 con `backdrop:bg-black/60` y `backdrop-blur-sm` | `tests/qa-adr031-schedule-poster-ui.test.tsx` > *Modal Nativo `<dialog>`* | **OK** |
| **HU-02: Selector de Sucursal y Validación** | Despliegue dinámico de selector o tarjeta fija y bloqueo si no hay sucursal seleccionada | `tests/qa-adr031-schedule-poster-ui.test.tsx` > *Modal Nativo `<dialog>`* | **OK** |
| **HU-02: Selectores de Formato y Modo** | Selector Carta/Oficio y modalidad Puestos/Nominal con valores tipados | `tests/qa-adr031-schedule-poster-ui.test.tsx` > *Modal Nativo `<dialog>`* | **OK** |
| **HU-03: Doble Ejemplar Reglamentario** | Generación de 2 páginas rotuladas: ORIGINAL (fijación) y DUPLICADO (depósito DGT) | `tests/qa-adr031-schedule-poster.test.ts` > *Compilador Vectorial PDFKit* | **OK** |
| **HU-03: Clasificación Jornada CT** | Clasificación exacta Diurna (7-21h), Nocturna (21-7h) y Mixta según Arts. 148-150 CT | `tests/qa-adr031-schedule-poster.test.ts` > *Clasificación de Jornada Dominicana* | **OK** |
| **HU-03: Desglose Matriz Horaria** | Cálculo de horas brutas, netas con pausas, días de trabajo y descansos semanales (Art. 155 CT) | `tests/qa-adr031-schedule-poster.test.ts` > *Horas Ordinarias, Descansos y Alertas* | **OK** |
| **HU-03: Casillas Formales de Visado** | Casillas simétricas reglamentarias para firma patronal y sello oficial del Inspector DGT | `tests/qa-adr031-schedule-poster.test.ts` > *Compilador Vectorial PDFKit* | **OK** |
| **HU-03: Huella Digital SHA-256** | Generación determinista e inmutable de 64 caracteres hex insertada en pie y cabecera HTTP | `tests/qa-adr031-schedule-poster.test.ts` > *Horas Ordinarias, Descansos y Alertas* | **OK** |
| **HU-04: Auditoría Preventiva Jornada** | Detección de jornada semanal >44h (Art. 147 CT) y alerta de reporte DGT-2 | `tests/qa-adr031-schedule-poster.test.ts` > *Horas Ordinarias, Descansos y Alertas* | **OK** |
| **HU-04: Alerta Bloqueante Pausa** | Detección bloqueante de jornadas continuas >5h sin pausa intermedia (Art. 157 CT) | `tests/qa-adr031-schedule-poster.test.ts` > *Horas Ordinarias, Descansos y Alertas* | **OK** |
| **Seguridad: Aislamiento Multi-Tenant** | Rechazo de sucursales ajenas con HTTP 404 / null y registro en `AuditLog` | `tests/qa-adr031-schedule-poster.test.ts` > *Extractor de Dominio y Aislamiento Multi-Tenant* | **OK** |
| **UI Baseline: Calidad Visual y Accesibilidad** | Container queries `@container`, tokens semánticos (sin `dark:`), foco visible y tap target 44px | `tests/qa-adr031-schedule-poster-ui.test.tsx` > *Accesibilidad WCAG 2.1 AA y Tokens Semánticos* | **OK** |

---

## 4. Verificación de Calidad Visual (Visual Definition of Done)

1. **Arquitectura de Interfaz y Modal Nativo**:
   - Cumple estrictamente con el principio Baseline `[HV-FE-001]` empleando la primitiva nativa `<dialog>` HTML5 para el componente `BranchSchedulePosterDialog`.
   - Incluye backdrop semántico difuminado (`backdrop:bg-black/60 backdrop:backdrop-blur-sm`).
   - Contenedor responsivo con CSS Container Queries (`@container`) para adaptación elástica a cualquier ancho de pantalla o viewport.
2. **Tokens Semánticos y Tema**:
   - Erradicación absoluta de clases `dark:` no semánticas; aplicación estricta de las variables semánticas del Design System (`bg-surface`, `text-fg`, `border-border`, `bg-brand`, `text-muted`).
3. **Accesibilidad WCAG 2.1 AA**:
   - Marcado ARIA completo con `aria-labelledby`, `aria-describedby` y `aria-label` descriptivos en botones y selectores.
   - Controles interactivos con tamaño de objetivo táctil mínimo de 44x44px (`size-11` en botones de cierre y `min-h-11` en acciones principales).
   - Anillos de foco visibles de alto contraste (`focus-visible:ring-2 focus-visible:ring-brand`).
4. **Calidad del Documento PDF Imprimible**:
   - Generación vectorial pura en PDFKit con dimensiones exactas para estándares de impresión dominicanos (Carta / Legal).
   - Tipografía limpia, espaciado proporcional, separación de secciones por filetes sutiles y membrete oficial de la República Dominicana.
   - Doble ejemplar estricto cumpliendo el mandato del Art. 27 del Reglamento No. 258-93.

---

## 5. Reporte de Bugs y Regresiones

- **Bugs Encontrados**: 0.
- **Regresiones Detectadas**: 0.
- **Impacto en Módulos Existentes**: 0 efectos colaterales; las suites de Planificación de Turnos, Gestión de Sucursales y Planillas Ministeriales DGT se mantienen al 100% operativas.

---

## 6. Veredicto Final

# **APROBADO**

La funcionalidad cumple todos los requisitos legales del Código de Trabajo de la República Dominicana, directrices de arquitectura de TÊTE 360, estándares Web Baseline y supera la totalidad de las pruebas de regresión. Se autoriza el avance a la fase de Code Review.

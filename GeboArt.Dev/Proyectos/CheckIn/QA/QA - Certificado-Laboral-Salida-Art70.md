---
tags:
  - CheckIn
  - qa
tipo: qa
proyecto: CheckIn
feature: Certificado-Laboral-Salida-Art70
adr: ADR 032
fecha: 2026-11-18
legacy_web_scan: "PASSED"
resultado: APROBADO
---

# Certificado de Aseguramiento de Calidad (QA) — Certificado Laboral de Salida (Art. 70 del Código de Trabajo RD)

Enlace al proyecto: [[CheckIn]] · [[GeboArt.Dev/Proyectos/CheckIn/CheckIn|Inicio]] · [[GeboArt.Dev/Proyectos/CheckIn/ADR/ADR 032 - Certificado Laboral de Salida Art 70 CT|ADR 032]] · [[GeboArt.Dev/Proyectos/CheckIn/Specs/Spec - Certificado-Laboral-Salida-Art70|Spec Funcional]]

---

## 1. Resumen Ejecutivo y Dictamen

El departamento de Control de Calidad (QA) de Tête Creative Agency & Equipo-Dev ha ejecutado la auditoría integral y certificación técnica de la funcionalidad **Certificado Laboral de Salida (Art. 70 del Código de Trabajo)** correspondiente al **ADR 032** y su especificación funcional.

La auditoría validó de manera exhaustiva el cumplimiento imperativo de orden público del Artículo 70 del Código de Trabajo de la República Dominicana (Ley No. 16-92), garantizando la **regla de oro de pureza fáctica e inmutabilidad documental** (certificación taxativa y excluyente de los 4 literales legales con prohibición absoluta de apreciaciones subjetivas o menciones de causales de terminación de los Arts. 75, 88 o 96 CT). Asimismo, se auditaron los estándares Web Baseline (`<dialog>`, `@container`, cero clases `dark:` no semánticas, anillos de foco visible y touch targets $\ge 44\times 44\text{px}$ bajo WCAG 2.1 AA), la compilación vectorial in-memory en PDFKit con membrete y huella criptográfica SHA-256, y el blindaje de seguridad multi-tenant y RBAC.

- **Auditoría Automatizada Modern Web Guidance**: `PASSED` (`legacy_web_scan: "PASSED"`). Cero violaciones o patrones legados introducidos.
- **Suite Global de Pruebas**: 186 test files aprobados (2,725 tests pasados en Vitest) + 2 flight test suites pasadas (5 tests en `test:flight`). Cero regresiones detectadas en el sistema global.
- **Pruebas Específicas de la Feature (ADR 032)**: 34 tests pasados al 100% (17 backend/dominio/PDF/API + 17 frontend/UI/accesibilidad).
- **Veredicto Final**: **APROBADO**.

---

## 2. Auditoría Automatizada de Directrices Baseline y Web Standards

Se ejecutó la herramienta canónica de auditoría estática de estándares web:

```bash
npx modern-web-guidance@latest legacy-scan .
```

- **Resultado del Escaneo**: `PASSED`.
- **Diagnóstico**: Ningún archivo nuevo o modificado para el Certificado Laboral Art. 70 CT (`src/components/dgt/exit-certificate-modal.tsx`, `src/lib/domain/dgt/exit-certificate-types.ts`, `src/lib/domain/dgt/exit-certificate-engine.ts`, `src/lib/domain/dgt/exit-certificate-pdf.ts`, `src/app/api/admin/empleados/[id]/certificado-salida/preview/route.ts`, `src/app/api/admin/empleados/[id]/certificado-salida/pdf/route.ts`) introduce infracciones a las guías de modernización web (0 advertencias de IME o array mutations).
- **Frontmatter de Certificación**: Incluye de forma obligatoria el campo `legacy_web_scan: "PASSED"`.

---

## 3. Matriz de Cobertura de Criterios de Aceptación (Spec vs Tests)

| Criterio Gherkin / Requisito Legal | Escenario / Caso de Prueba | Test Asociado | Resultado |
|---|---|---|:---:|
| **HU-01: Visualización en Colaborador Desvinculado** | Botón "Certificado Art. 70 CT" visible y habilitado en la ficha del colaborador inactivo (`active = false` o con `endDate`) | `tests/qa-adr032-exit-certificate-ui.test.tsx` > *Integración en Ficha del Colaborador (EmployeeFileView)* | **OK** |
| **HU-01: Ocultación / Bloqueo en Activo Regular** | Botón "Certificado Art. 70 CT" deshabilitado con tooltip explicativo ante colaborador activo sin terminación | `tests/qa-adr032-exit-certificate-ui.test.tsx` > *Integración en Ficha del Colaborador (EmployeeFileView)* | **OK** |
| **HU-01: Control de Acceso RBAC y Privilegios** | Bloqueo HTTP 401 si no hay sesión y 403 Forbidden para rol `EMPLOYEE` en endpoints de preview y PDF | `tests/qa-adr032-exit-certificate.test.ts` > *Route Handlers: Previsualización y Streaming PDF* | **OK** |
| **HU-02: Emisión desde Novedades de Terminación** | Acción "Certificado Art. 70 CT" presente en el drawer de detalle de novedad activa de egreso | `tests/qa-adr032-exit-certificate-ui.test.tsx` > *Integración en NovedadDetailDrawer* | **OK** |
| **HU-02: Terminación con Fecha Efectiva** | Consignación fáctica de la fecha programada de cese y extracción desde `ServicePeriod` / `TerminationNovedad` | `tests/qa-adr032-exit-certificate.test.ts` > *Invariante Absoluto de Pureza Fáctica (Art. 70 CT)* | **OK** |
| **HU-03: Los 4 Literales Taxativos Art. 70 CT** | Inclusión fáctica de entrada, salida, puesto y último salario ordinario en cifras (RD$) y letras mayúsculas | `tests/qa-adr032-exit-certificate.test.ts` > *Motor de Conversión a Letras (DOP) y Fechas Dominicanas* | **OK** |
| **HU-03: Invariante de Pureza Fáctica (Anti-Causales)** | Prohibición absoluta y purga activa de causales de despido (Art. 88, 75, 96), notas disciplinarias o juicios de valor | `tests/qa-adr032-exit-certificate.test.ts` > *Invariante Absoluto de Pureza Fáctica (Art. 70 CT)* | **OK** |
| **HU-03: Leyenda Legal Obligatoria Art. 70** | Inserción mandatoria en pie del documento de la leyenda de expedición fáctica y descargo de juicios perjudiciales | `tests/qa-adr032-exit-certificate.test.ts` > *Compilación Vectorial de PDF (PDFKit)* | **OK** |
| **HU-04: Documento PDF Vectorial 1 Página Letter** | Compilación PDF en memoria (`/Count 1`, tamaño Letter 8.5x11 in) con membrete corporativo, RNC y casillas de firma | `tests/qa-adr032-exit-certificate.test.ts` > *Compilación Vectorial de PDF (PDFKit)* | **OK** |
| **HU-04: Huella Criptográfica SHA-256** | Cálculo determinista de digest SHA-256 de 64 caracteres hex, impreso en pie del PDF y cabecera `X-Document-SHA256` | `tests/qa-adr032-exit-certificate.test.ts` > *Motor de Conversión a Letras (DOP) y Fechas Dominicanas* | **OK** |
| **HU-04: Trazabilidad y Auditoría Legal** | Inserción inmutable en `AuditLog` con acción `EXIT_CERTIFICATE_ART70_GENERATED`, firmante y hash SHA-256 | `tests/qa-adr032-exit-certificate.test.ts` > *Route Handlers: Previsualización y Streaming PDF* | **OK** |
| **HU-05: Modal Nativo Accesible `<dialog>`** | Adopción de `<dialog>` HTML5 nativo con `showModal()`, `dialog::backdrop` difuminado y atributos `aria-modal` | `tests/qa-adr032-exit-certificate-ui.test.tsx` > *Primitiva Nativa `<dialog>` y Estándares Baseline Web* | **OK** |
| **HU-05: Configuración de Firmante Patronal** | Campos precargados y editables para "Nombre del Representante" y "Cargo del Firmante" | `tests/qa-adr032-exit-certificate-ui.test.tsx` > *Pureza Fáctica Estricta y Cobertura de los 4 Literales* | **OK** |
| **HU-05: Bloqueo Preventivo ante Salario Nulo** | Detección de salario <= 0 emitiendo alerta visual de bloqueo, `canEmit = false` y error HTTP 400 `ZERO_SALARY_BLOCKING` | `tests/qa-adr032-exit-certificate-ui.test.tsx` > *Cobertura de los 5 Estados de UI* & `tests/qa-adr032-exit-certificate.test.ts` | **OK** |
| **Seguridad: Aislamiento Multi-Tenant Hermético** | Validación forzada `companyId === session.companyId` con retorno HTTP 404 ante colaboradores ajenos | `tests/qa-adr032-exit-certificate.test.ts` > *Route Handlers: Previsualización y Streaming PDF* | **OK** |

---

## 4. Verificación de Calidad Visual (Visual Definition of Done)

1. **Arquitectura de Interfaz y Estándares Web Baseline**:
   - Cumple de forma estricta con el principio Baseline `[HV-FE-001]` empleando la primitiva nativa `<dialog>` de HTML5 en `ExitCertificateModal.tsx` sin dependencias de terceros.
   - Telón de fondo estilizado con el pseudoelemento nativo `dialog::backdrop` (`backdrop:bg-black/60 backdrop:backdrop-blur-sm`).
   - Maquetación interna fundamentada en **CSS Container Queries (`@container`)**, adaptando el layout de 1 a 2 columnas (`@sm:grid-cols-2`) según el ancho real del contenedor.
2. **Tokens Semánticos y Tema**:
   - Erradicación del 100% de prefijos `dark:`. La interfaz utiliza exclusivamente tokens semánticos corporativos del Design System (`bg-surface`, `text-fg`, `border-border`, `bg-brand`, `text-muted`).
3. **Accesibilidad WCAG 2.1 AA**:
   - Atributos ARIA obligatorios integrados: `aria-modal="true"`, `aria-labelledby` y `aria-describedby`.
   - Touch targets cumpliendo la regla de área mínima $\ge 44\times 44\text{px}$ (`size-11` en botón superior de cierre "X", `min-h-11` en botones de acción y CTA).
   - Anillos de foco visibles de alto contraste: `focus-visible:ring-2 focus-visible:ring-brand`.
4. **Cobertura de los 5 Estados de Interfaz**:
   - **Carga**: Spinner accesible con `role="status"` y `aria-live="polite"` mientras se consultan los datos fácticos.
   - **Vacío / Sin Selección**: Diálogo con cierre programático y restablecimiento de foco.
   - **Error**: Alerta semántica ante fallos de conexión con botón de reintento idempotente.
   - **Éxito (Habilitado)**: Previsualización estructurada de los 4 literales con chips de verificación fáctica y CTA de descarga en 1 clic.
   - **Deshabilitado / Bloqueo Preventivo**: Inhabilitación del botón CTA (`disabled`) y alerta preventiva destacada cuando el colaborador registra salario en cero o nulo o carece de terminación efectiva.
5. **Calidad Tipográfica del Documento PDF Imprimible**:
   - Compilación vectorial en `pdfkit` que garantiza exactamente una (1) página Letter (8.5 x 11 pulgadas).
   - Membrete corporativo patronal, título ministerial centrado, texto jurídico en español dominicano fluido, conversión matemática de montos a letras mayúsculas con desglose de centavos, casillas de firma y huella criptográfica SHA-256.

---

## 5. Reporte de Bugs y Regresiones

- **Bugs Encontrados**: 0.
- **Regresiones Detectadas**: 0. Las 186 suites del proyecto se ejecutan y aprueban al 100%.
- **Impacto en Módulos Existentes**: Cero efectos adversos en Novedades, Ficha de Colaboradores, Planillas DGT ni Pre-Nómina.

---

## 6. Veredicto Final

# **APROBADO**

La funcionalidad cumple con la totalidad de los requisitos legales del Artículo 70 del Código de Trabajo de la República Dominicana (Ley No. 16-92), respeta de manera inviolable el principio de pureza fáctica, satisface los estándares arquitectónicos del ADR 032, cumple las directrices Web Baseline (`legacy_web_scan: "PASSED"`), y supera al 100% las pruebas de regresión automatizadas. Se autoriza la entrega formal a Code Review.
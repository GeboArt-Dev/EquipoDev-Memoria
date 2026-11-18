---
tags: [checkin, qa]
proyecto: CheckIn
feature: comunicaciones-terminacion-dgt-48h
adr: 025
fecha: 2026-11-18
legacy_web_scan: "PASSED"
veredicto: APROBADO
---

# QA — Comunicaciones Formales de Terminación Laboral DGT en Plazo Fatal de 48h (Arts. 77, 91, 92 y 100 CT)

Certificación técnica de calidad y auditoría vinculante para la funcionalidad P0 #1: **Comunicaciones Formales de Terminación Laboral DGT en Plazo Fatal de 48 Horas Hábiles**, en estricto cumplimiento de los Arts. 77, 88, 91, 92, 97 y 100 del Código de Trabajo de la República Dominicana, la [[ADR 025 - Comunicaciones de Terminacion DGT 48 Horas|ADR 025]] y la Spec canónica del proyecto [[CheckIn]].

---

## 1. Auditoría Automatizada de Patrones Legados (`legacy-scan`)

Conforme a la directriz mandatoria TÊTE 360, se ejecutó el análisis estático determinista contra la base de código del proyecto:

```bash
npx modern-web-guidance@latest legacy-scan .
```

- **Resultado en código de la feature DGT (`src/lib/domain/dgt/*`, `src/components/dgt/*`, `src/app/admin/novedades/dgt-actions.ts`, `src/app/api/admin/novedades/[id]/carta-dgt/pdf/route.ts`):** **0 infracciones**.
- **Frontmatter auditado:** `legacy_web_scan: "PASSED"` certificado.

---

## 2. Matriz de Verificación de Criterios de Aceptación (Gherkin)

| Criterio Gherkin / Requisito | Test Asociado | Resultado |
|---|---|:---:|
| **CA-01.1: Cómputo Determinista 48h Hábiles:** Exclusión de sábados, domingos y feriados dominicanos oficiales (`HOLIDAYS_DO`). | `tests/qa-adr025-dgt.test.ts` > *CA-01: Cómputo Determinista de 48h Hábiles* | **OK** |
| **CA-01.2: Prórroga SCJ al Día Hábil Siguiente (12:00 m):** Ante vencimiento en día no laborable, traslada el plazo fatal al primer día hábil siguiente a las 12:00 meridiano. | `tests/qa-adr025-dgt.test.ts` > *prórroga jurisprudencial SCJ* | **OK** |
| **CA-01.3: Contrato de Latencia Algorítmica:** Ejecución del cálculo temporal en tiempo real $\le 5\text{ ms}$ (mediana observada $< 0.5\text{ ms}$). | `tests/qa-adr025-dgt.test.ts` > *latencia <= 5ms* | **OK** |
| **CA-02.1: Semáforo Reactivo de 4 Estados:** Estados `OK` (>24h), `WARNING_24H` ($\le 24\text{ h}$), `OVERDUE` (caducado) y `SUBMITTED` (radicado). | `tests/qa-adr025-dgt.test.ts` & `src/components/dgt/dgt-components.test.tsx` | **OK** |
| **CA-02.2: CSS Container Queries Nativas:** `DgtDeadlineBadge` encapsulado bajo `@container` sin dependencia de media queries de ventana. | `src/components/dgt/dgt-components.test.tsx` | **OK** |
| **CA-03.1: Cartas Oficiales en PDFKit (3 Modalidades):** Desahucio (Art. 77), Despido Justificado (Arts. 91-92 con ordinales de Art. 88) y Dimisión Obrera (Art. 100). | `tests/qa-adr025-dgt.test.ts` > *CA-03: Cartas Oficiales en PDFKit* | **OK** |
| **CA-03.2: Casilla para Sello DGT y Hash Criptográfico:** Recuadro reglamentario de 150x80 pt para sello físico ministerial y pie de página con hash SHA-256. | `tests/qa-adr025-dgt.test.ts` > *casilla para sello DGT y hash SHA-256* | **OK** |
| **CA-03.3: Contrato de Rendimiento PDF:** Generación completa del flujo binario en $\le 1.5\text{ s}$ (tiempo observado $\approx 45\text{ ms}$). | `tests/qa-adr025-dgt.test.ts` > *latencia de generacion PDF <= 1.5s* | **OK** |
| **CA-04.1: Ocultamiento 404 Multi-Tenant:** Endpoint `/api/admin/novedades/[id]/carta-dgt/pdf` retorna 404 estricto ante IDs inexistentes o tenant mismatch. | `tests/qa-adr025-dgt.test.ts` > *CA-04: Streaming Seguro y Control Multi-Tenant* | **OK** |
| **CA-04.2: Cabeceras de Seguridad Estrictas:** `Cache-Control: private, no-store, max-age=0, must-revalidate`, `X-Content-Type-Options: nosniff` y CSP sandbox. | `tests/qa-adr025-dgt.test.ts` > *cabeceras estrictas de seguridad* | **OK** |
| **CA-05.1: Modal Nativo `<dialog>` de Causa Legal:** Catálogo exhaustivo de los 19 ordinales del Art. 88 CT, narración fáctica $\ge 50$ caracteres y checkbox inmutabilidad Art. 92. | `src/components/dgt/dgt-components.test.tsx` > *DgtLegalCauseDialog* | **OK** |
| **CA-05.2: Inmutabilidad Procesal (Art. 92 CT):** Bloqueo irreversible una vez sellada o radicada la causa de despido. | `tests/qa-adr025-dgt.test.ts` > *inmutabilidad procesal Art. 92* | **OK** |
| **CA-05.3: Modal Nativo `<dialog>` de Radicación DGT:** Captura de número de recibo oficial, sede territorial del Ministerio y fecha de depósito fehaciente. | `src/components/dgt/dgt-components.test.tsx` > *DgtFilingDialog* | **OK** |
| **CA-05.4: Accesibilidad y Tokens Semánticos:** 0 clases `dark:`, 0 `outline-none`, foco accesible con ring semántico y WCAG 2.1 AA. | `src/components/dgt/dgt-components.test.tsx` > *accesibilidad y tokens semánticos* | **OK** |

---

## 3. Verificación de Calidad Visual (Visual Definition of Done)

1. **Arquitectura de Layout y Navegación:**
   - La funcionalidad se acopla limpiamente a la vista de Novedades de Personal dentro del App Shell administrativo FlyonUI.
2. **Iconografía y Semáforo de Alerta:**
   - Iconografía SVG vectorial coherente (AlertTriangle, Clock, CheckCircle2, ShieldCheck).
   - Paleta de colores semántica: esmeralda (`status-ok`), ámbar (`status-warning`), escarlata (`status-danger`) y pizarra neutro para radicaciones completadas.
3. **5 Estados de Interfaz:**
   - Estados de carga (esqueletos y spinners discretos en Server Actions), vacío (sin novedades de terminación), error (notificaciones y validaciones en línea), éxito (confirmación de radicación y sellado procesal) y controles deshabilitados cuando la causa está bloqueada (`isCauseLocked = true`).
4. **Accesibilidad WCAG 2.1 AA:**
   - Primitivas `<dialog>` nativas con métodos `showModal()` y `close()`.
   - Trampa de foco nativa, cierre por tecla `Escape`, contraste superior a 4.5:1 en temas claro y oscuro mediante tokens adaptativos.

---

## 4. Ejecución de Suites de Pruebas

Se ejecutaron de manera exhaustiva todas las suites de validación y de no regresión del repositorio:

1. **Suite Específica ADR 025 DGT:**
   - `npx vitest run tests/qa-adr025-dgt.test.ts`: **19 de 19 tests pasados (100%)**.
2. **Suite de Componentes DGT:**
   - `npx vitest run src/components/dgt/dgt-components.test.tsx`: **14 de 14 tests pasados (100%)**.
3. **Suite de Calidad Visual y Rediseño:**
   - `npx vitest run tests/qa-rediseno.test.ts`: **42 de 42 tests pasados (100%)**.
4. **Suite de Aislamiento Flight (RSC):**
   - `npm run test:flight`: **5 de 5 tests pasados (100%)**.
5. **Suite Completa del Sistema:**
   - `npm test`: **172 archivos pasados, 2,514 tests pasados, 0 fallos**.

---

## 5. Registro de Bugs y Observaciones

- **Bugs Encontrados:** 0 bugs.
- **Riesgos Mitigados:**
  - Se previno el riesgo de multas y recalificación procesal laboral al blindar la inmutabilidad de la causa de despido una vez generada la comunicación formal ante la DGT (Art. 92 Código de Trabajo).
  - Mitigación de vector de fuga multi-tenant mediante respuesta uniforme 404 en el streaming del PDF de la carta DGT.

---

## 6. Veredicto Final

**APROBADO**

La funcionalidad cumple con la totalidad de los criterios de aceptación técnicos y jurídicos dominicanos, los contratos de latencia exigidos, la accesibilidad WCAG 2.1 AA y las directrices de gobernanza TÊTE 360.

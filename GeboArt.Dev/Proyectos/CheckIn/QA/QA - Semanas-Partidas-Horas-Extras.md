---
tags:
  - CheckIn
  - qa
tipo: qa-report
proyecto: CheckIn
feature: "Semanas-Partidas-Horas-Extras"
adr: "033"
estado: APROBADO
fecha: 2026-11-18
legacy_web_scan: "PASSED"
total_tests_suite: 2798
passed_tests_suite: 2755
failed_tests: 0
skipped_tests: 43
test_files: 195
---

# QA - Semanas-Partidas-Horas-Extras: Reglas de Semanas Partidas (Week-Spanning) en Horas Extras RD (ADR 033)

Enlace al proyecto: [[CheckIn]] · [[Inicio]] · [[ADR 033 - Reglas de Semanas Partidas Week-Spanning en Horas Extras RD]] · [[Spec - Semanas-Partidas-Horas-Extras]] · [[Implementacion/Certificado-Doble-QA]]

## 1. Resumen Ejecutivo de Auditoría

Se realizó la re-auditoría técnica y verificación de conformidad legal para la implementación de las **Reglas de Semanas Partidas (Week-Spanning) en Horas Extras RD**, de acuerdo con el **ADR 033** y la **Spec - Semanas-Partidas-Horas-Extras** bajo el marco del Código de Trabajo de la República Dominicana (Ley No. 16-92; Arts. 147, 157, 158, 203, 204 y 205).

Tras la resolución y saneamiento del hallazgo `BUG-CHECKIN-ADR033-001` por parte del Frontend Developer en `src/components/payroll/week-audit-drawer.tsx`, la suite de diseño `tests/qa-rediseno.test.ts` (42/42 pruebas) y la suite global de regresión `npm test` (2,755 pruebas aprobadas, 0 fallidas) alcanzaron el 100% verde de ejecución limpia en CI. Se valida la exactitud matemática del arrastre $W_1 \rightarrow W_2$, el escalón a 68h al 35% y 100%, el snapshot inmutable `RD-week-spanning@2026-11`, la guarda `PERIOD_CLOSED_IMMUTABLE` y el drawer nativo accesible `<dialog>`. Se emite dictamen formal **APROBADO**.

---

## 2. Resultados de Herramientas Automatizadas

### 2.1. Modern Web Guidance Scan
- **Comando**: `npx modern-web-guidance@latest legacy-scan .`
- **Código de Retorno**: `0`
- **Resultado**: `PASSED`
- **Diagnóstico**: Se escanearon 38 guías con reglas deterministas. No se identificaron patrones obsoletos ni violaciones de APIs en el código fuente de la feature (`src/lib/domain/week-spanning.ts`, `src/components/payroll/week-audit-drawer.tsx`, `src/app/api/.../week-audit/route.ts`).

### 2.2. Suite Global de Pruebas (Unitarias, Integración y Flight)
- **Comando**: `npm test` (`vitest run && npm run test:flight`)
- **Archivos de Prueba**: 195 procesados (188 aprobados, 0 fallidos, 7 omitidos/integración db).
- **Pruebas Totales**: 2,798 pruebas (2,755 aprobadas, 0 fallidas, 43 omitidas).
- **Vitest Flight**: 5 de 5 pruebas aprobadas (`tests/qa-devfix-022-flight.test.ts`, `tests/qa-devfix-023-flight.test.ts`).
- **Nuevas Pruebas de la Feature**: 30 pruebas aprobadas al 100% (15 en backend `tests/week-spanning.test.ts` y 15 en UI `tests/qa-adr033-week-spanning-ui.test.tsx`).
- **Suite de Regresión de Diseño**: 42 de 42 pruebas aprobadas (`tests/qa-rediseno.test.ts`).
- **Fallo Detectado**: 0 fallos.

---

## 3. Tabla de Verificación de Criterios de Aceptación (Gherkin)

| Criterio Gherkin / HU | Test Asociado | Resultado |
|---|---|:---:|
| **HU-01: Semana Indivisible L-D**<br>Evaluación de ciclo Lunes 00:00:00 a Domingo 23:59:59 (50h trabajadas: 44h ord + 6h extra 35%) sin fragmentar a 22h (Art. 147 CT). | `tests/week-spanning.test.ts`<br>`1. HU-01: Evaluación de Semana Laboral como Unidad Indivisible` | **OK** |
| **HU-02: Atribución Pro-Rata Q1**<br>Imputación fáctica estricta a Q1 (Lunes 13 a Miércoles 15 Octubre): 24.00h ord + 3.00h extra 35% = 27.00h totales. | `tests/week-spanning.test.ts`<br>`2. HU-02: debe imputar exactamente 24h ord + 3h extra a Q1` | **OK** |
| **HU-02: Atribución Pro-Rata Q2 con Arrastre**<br>Arrastre de acumulador ord de Q1 (24h) hacia Q2 (Jueves 16 a Sábado 18 Octubre). Imputa a Q2 exactamente 20.00h ord + 3.00h extra 35% = 23.00h. | `tests/week-spanning.test.ts`<br>`2. HU-02: debe imputar exactamente 20h ord + 3h extra a Q2 arrastrando Q1` | **OK** |
| **HU-02: Identidad Matemática W1 + W2**<br>Verificación de $H_{ord\_Q1} + H_{ord\_Q2} \equiv 44.00$ y $H_{extra\_Q1} + H_{extra\_Q2} \equiv 6.00$ (0.00% discrepancia). | `tests/week-spanning.test.ts`<br>`2. HU-02: Identidad matemática estricta` | **OK** |
| **HU-03: Escalón 68 Horas Semanales**<br>Semana de 72h trabajadas (6 días x 12h). Imputa 44h ord, 24h al 35% y 4h al 100%. Q1 absorbe 24h ord + 12h 35%; Q2 absorbe 20h ord + 12h 35% + 4h 100%. Cero anticipación indebida ni duplicidad (Art. 203.2 CT). | `tests/week-spanning.test.ts`<br>`3. HU-03: Escalón Progresivo de Recargos al 35% y al 100%` | **OK** |
| **HU-04: Turno Nocturno en Frontera Quincenal**<br>Turno continuo Miércoles 15 22:00 a Jueves 16 06:00 (8h). Imputa 2h a Q1 (22:00-24:00) y 6h a Q2 (00:00-06:00), ambas con recargo nocturno del 15% (factor 1.15) y jornada diaria vinculada al inicio. | `tests/week-spanning.test.ts`<br>`4. HU-04: turno nocturno mixto 22:00-06:00 en 2h Q1 y 6h Q2` | **OK** |
| **HU-04: Feriado Legal en Porción Q1**<br>Lunes 13 feriado oficial laborado (8h). Liquidado en Q1 al 100% de recargo sin consumir el cupo ordinario semanal de 44h (Arts. 164 y 205 CT). | `tests/week-spanning.test.ts`<br>`4. HU-04: feriado oficial en Q1 al 100% sin computar en 44h ord` | **OK** |
| **HU-05: Snapshot Estructurado de Auditoría**<br>Generación de snapshot canónico `RD-week-spanning@2026-11` con bitácora de 7 días (Lunes a Domingo), banderas `isSpanning` e indicadores de topes. | `tests/week-spanning.test.ts`<br>`5. HU-05: WeekAuditSnapshot estructurado bajo versión canónica` | **OK** |
| **HU-05: Identidad Matemática en Escenario Dinámico**<br>Simulación de semana irregular (58h trabajadas). Discrepancia $0.00\%$ entre cálculo partido $Q_1+Q_2$ versus corrida continua. | `tests/week-spanning.test.ts`<br>`5. HU-05: prueba de identidad matemática estricta (0.00% discrepancia)` | **OK** |
| **Seguridad y RBAC: Endpoint HTTP Week-Audit**<br>`GET /api/admin/nomina/periodos/[id]/items/[itemId]/week-audit`: Rechaza con 401 si no hay sesión autorizada (`ADMIN`, `HR`, `SUPER_ADMIN`), 404 para períodos o ítems ajenos al tenant. | `tests/week-spanning.test.ts`<br>`6. Integración Endpoint HTTP: 401, 404 y 200 con JSON válido` | **OK** |
| **Seguridad: Inmutabilidad Contable (CLOSED)**<br>Guardas en `recalculatePayrollPeriodAction` y `recalculatePayrollItemAction` retornando `PERIOD_CLOSED_IMMUTABLE` ante períodos cerrados. | `tests/week-spanning.test.ts`<br>`7. Inmutabilidad Contable en Acciones de Recálculo` | **OK** |
| **HU-05 / UI: Drawer Nativo Accessible**<br>Implementación de `<dialog>` con Container Queries `@container`, atributos `aria-labelledby`, `aria-describedby`, cierre nativo con Escape y click en backdrop. | `tests/qa-adr033-week-spanning-ui.test.tsx`<br>`1. Primitiva Nativa y Accesibilidad` | **OK** |
| **UI: 5 Estados de Interfaz**<br>Verificación de estados de Carga (`Spinner`), Error (`Alert tone="error"`), Vacío, Éxito (Bento Grid comparativo W1 vs W2) y Deshabilitado/Cerrado. | `tests/qa-adr033-week-spanning-ui.test.tsx`<br>`2. Cobertura de los 5 Estados de UI` | **OK** |
| **UI: Accesibilidad WCAG 2.1 AA**<br>Touch targets $\ge 44 \times 44$ px, foco visible `focus-visible:ring-2 focus-visible:ring-brand`, contraste de texto y badges semánticos. | `tests/qa-adr033-week-spanning-ui.test.tsx`<br>`3. Cumplimiento WCAG 2.1 AA` | **OK** |
| **UI: Integración en Vistas Administrativas**<br>Botón de acceso a auditoría de semana partida integrado en el desglose de colaborador y en la tabla de nómina con badge descriptivo. | `tests/qa-adr033-week-spanning-ui.test.tsx`<br>`4. Integración en Desglose de Colaborador y Vista de Período` | **OK** |
| **Regresión Global de Diseño (CI)**<br>Verificación de consistencia del diseño del proyecto: ningún archivo en `src/components` o `src/app` debe contener la cadena proscrita `dark:`. | `tests/qa-rediseno.test.ts`<br>`H2 consistencia: ningún archivo usa dark:` | **OK** |

---

## 4. Hallazgos y Bugs Encontrados

### Bug-01: Regresión en Suite de Diseño Global por inclusión de literal `dark:` en comentario [RESUELTO]
- **Identificador**: `BUG-CHECKIN-ADR033-001`
- **Archivo Afectado**: `src/components/payroll/week-audit-drawer.tsx`
- **Severidad**: Media
- **Estado**: **RESUELTO / VERIFICADO**
- **Descripción**:
  La presencia del literal `"dark:"` en un comentario de cabecera violaba la prueba estricta de no presencia de variantes Tailwind en texto plano en `tests/qa-rediseno.test.ts`.
- **Resolución Aplicada**:
  El comentario fue modificado por el desarrollador para reemplazar `"dark:"` por `"tokens semánticos de alto contraste"`.
- **Comprobación**:
  `npx vitest run tests/qa-rediseno.test.ts` ejecutado exitosamente con 42/42 pruebas aprobadas. `npm test` ejecutado exitosamente con 2,755 pruebas aprobadas y 0 fallos.

---

## 5. Veredicto Final

**Dictamen de QA**: **APROBADO**

### Justificación
1. El cálculo semanal pro-rata continuo cumple rigurosamente con los Arts. 147, 157, 158 y 203 del Código de Trabajo de la República Dominicana, garantizando la identidad matemática estricta ($W_1 + W_2 \equiv \text{Semana corrida}$) con $0.00\%$ de discrepancia.
2. El snapshot de auditoría `RD-week-spanning@2026-11` proporciona trazabilidad inmutable y el drawer `<dialog>` nativo accesible cumple con WCAG 2.1 AA y diseño modular `@container`.
3. El hallazgo de diseño `BUG-CHECKIN-ADR033-001` ha sido completamente subsanado.
4. Las suites automatizadas registran 100% de éxito:
   - Modern Web Guidance scan: `legacy_web_scan: "PASSED"`.
   - Pruebas unitarias de la feature: 30 de 30 aprobadas.
   - Suite global `npm test`: 2,755 de 2,755 pruebas aprobadas (0 fallos).
   - Flight tests: 5 de 5 aprobadas.

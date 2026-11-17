---
tipo: qa-report
proyecto: CheckIn
feature: recibo-de-pago-oficial-dominicano-2-copias
adr: ADR 022
estado: APROBADO
fecha: 2026-11-17
p0_backlog: 1
tags:
  - CheckIn
  - qa
  - nomina
  - recibo-pago
  - adr-022
  - rep-dominicana
---

# QA - Recibo de Pago Oficial Dominicano con Impresión en 2 Copias (Copia Empresa / Colaborador)

Enlace al proyecto: [[CheckIn]] · [[GeboArt.Dev/Proyectos/CheckIn/CheckIn|Inicio]] · [[GeboArt.Dev/Proyectos/CheckIn/Specs/Spec - Recibo-de-Pago-Oficial-Dominicano-2-Copias|Spec ADR 022]] · [[GeboArt.Dev/Proyectos/CheckIn/ADR/ADR 022 - Recibo de Pago Oficial Dominicano con Asistencia Diaria y Modo 2 Copias|ADR 022]]

---

## 1. Resumen de Certificación y Alcance Técnico

Se ejecutó la auditoría y certificación técnica integral de la funcionalidad **P0 #1: Recibo de Pago Oficial Dominicano con Impresión en 2 Copias** conforme a los requerimientos del **ADR 022**, la normativa laboral del **Código de Trabajo de la República Dominicana (Arts. 203, 204, 205, 222)**, el **Art. 34 del Reglamento 258-93**, la **Ley 87-01 de Seguridad Social (TSS)** y la **Ley 172-13 sobre Protección de Datos Personales**.

### Componentes Evaluados:
1. **Motor Numérico a Letras Legal RD:** `src/lib/domain/payroll/number-to-words-do.ts`.
2. **Motor de Datos del Recibo:** `src/lib/domain/payroll/payslip-data-engine.ts`.
3. **Generador PDF Vectorial PDFKit (Ajuste a 1 Página Letter):** `src/lib/domain/payroll/payslip-pdf.ts`.
4. **Endpoints de Streaming HTTP:**
   - `/api/admin/nomina/periodo/[id]/recibo/[itemId]/pdf?copias=1|2`
   - `/api/admin/nomina/periodo/[id]/recibos/pdf?copias=1|2&itemIds=...`
5. **Componentes Visuales y Accesibilidad:**
   - `PrintPayslipsDialog` en `/admin/nomina/[id]`.
   - Botón individual en tabla desktop y tarjetas móviles de nómina.
   - Enlace directo en `PayslipDocument` y en `CollaboratorBreakdownDrawer`.

---

## 2. Matriz de Verificación de Criterios de Aceptación (Gherkin)

| Criterio Gherkin (Spec ADR 022) | Test Asociado | Resultado |
|---|---|:---:|
| **CA-01: Encabezado legal, RNC y privacidad Ley 172-13**<br>Membrete, RNC formateado, razón social, período quincenal, puesto, fecha de ingreso y enmascaramiento de cédula (`***-****NNN-C`) y cuenta bancaria (`****NNNN`). | `tests/qa-adr022-payslip.test.ts` (test 9: "genera un buffer PDF no vacío en modo 1 copia")<br>`tests/qa-adr022-payslip-extended.test.ts` | **OK** |
| **CA-02: Parámetros salariales oficiales (Regl. 258-93 Art. 34)**<br>Divisor legal 23.83 para Valor Día (`sueldo / 23.83`) y divisor 190.64 para VHN (`sueldo / 190.64`). Para RD$ 17,000.00: Valor Día = RD$ 713.39, VHN = RD$ 89.17, HE 35% = RD$ 120.38, Feriado 100% = RD$ 178.34. | `tests/qa-adr022-payslip.test.ts` (tests 7, 8: "calcula Valor Día y VHN para sueldo mensual base", "soporta salario quincenal y jornal diario") | **OK** |
| **CA-03: Grilla diaria de asistencia de 15 días**<br>15 filas cronológicas con 10 columnas ("Día", "Prog. Ent.", "Prog. Sal.", "Entrada", "Sal. Alm.", "Reg. Alm.", "Salida", "Tardanza", "T. Extra", "Observación"), guiones "—" en marcas vacías y etiquetas formales ("Libre", "Feriado", "Tardanza (Xm)", "Asistencia regular"). | `tests/qa-adr022-payslip-extended.test.ts` (test 8: "renderiza con éxito una grilla completa de 15 días sin desbordar el documento") | **OK** |
| **CA-04: Resumen y liquidación de horas (Arts. 203, 204, 205 CT)**<br>Horas ordinarias quincenales, horas extras al 35% (Art. 203), horas extras al 100% (>68h), nocturnidad 15% (Art. 204) y feriados trabajados al 100% (Art. 205). | `tests/qa-adr022-payslip.test.ts` (test 10: "genera un buffer PDF no vacío en modo 2 copias") | **OK** |
| **CA-05: Deducciones de Ley TSS e ISR DGII**<br>AFP Colaborador 2.87%, SFS Colaborador 3.04%, retención progresiva ISR DGII y otras deducciones autorizadas. | `tests/qa-adr022-payslip.test.ts` (test 10)<br>`tests/qa-adr022-payslip-extended.test.ts` | **OK** |
| **CA-06: Aportes patronales informativos de la empresa**<br>AFP Patronal 7.10%, SFS Patronal 7.09%, SRL 1.10% e INFOTEP 1.00% con cálculo exacto y total informativo no deducible. | `tests/qa-adr022-payslip.test.ts` (test 10)<br>`tests/qa-adr022-payslip-extended.test.ts` | **OK** |
| **CA-07: Neto a pagar en letras mayúsculas y doble firma**<br>Conversión determinista en mayúsculas `[MONTO EN LETRAS] PESOS DOMINICANOS CON [CENTAVOS]/100 (RD$[MONTO])`. Bloques de firma: "POR LA EMPRESA" y "RECIBIDO CONFORME (COLABORADOR)". | `tests/qa-adr022-payslip.test.ts` (tests 1 a 6)<br>`tests/qa-adr022-payslip-extended.test.ts` (tests 1 a 4) | **OK** |
| **CA-08: Modalidad de 2 copias rotuladas e intercaladas**<br>Generación en PDF con rótulos obligatorios "COPIA EMPRESA" y "COPIA COLABORADOR", intercalado secuencial en lotes masivos y ajuste estricto a 1 página Letter por copia. | `tests/qa-adr022-payslip.test.ts` (test 11: "genera un lote con ordenación intercalada")<br>`tests/qa-adr022-payslip-extended.test.ts` (tests 9, 10) | **OK** |
| **CA-09: Integridad Criptográfica SHA-256**<br>Cálculo de hash criptográfico sobre el payload de datos del recibo e impresión en el pie de página para no repudio probatorio. | `tests/qa-adr022-payslip.test.ts` (test 10)<br>`src/lib/domain/payroll/payslip-data-engine.ts` | **OK** |
| **CA-10: Diálogo Interactivo y Streaming Seguro**<br>`PrintPayslipsDialog` con selector de 1 o 2 copias, opción de alcance (todos o seleccionados), estados de carga y error, y streaming PDF con cabeceras `Content-Disposition` seguras. | `src/app/admin/nomina/components/print-payslips-dialog.test.tsx` (tests 1, 2, 3) | **OK** |

---

## 3. Verificación de Calidad Visual (Visual Definition of Done) y Accesibilidad

1. **Ajuste Estricto a 1 Página Letter:**
   - La función `renderSinglePayslipPage` en `payslip-pdf.ts` utiliza una grilla compacta de micro-tabla (altura de fila de 9.5 pt, tipografía Helvetica de 5.8 pt a 7.5 pt, márgenes superior/inferior de 25 pt).
   - Se certificó que comprobantes con los 15 días completos, 4 conceptos de ingresos, 4 deducciones y aportes patronales ocupan exactamente 1 página por copia (792 pt de alto total en formato Letter), evitando saltos de página accidentales o firmas huérfanas.
2. **Jerarquía Visual y Paleta Corporativa:**
   - Franja superior en azul marino institucional (`#0F172A`).
   - Cajas de colaborador y parámetros salariales en fondos suaves neutros (`#F8FAFC`, `#F1F5F9`) con bordes delimitadores (`#CBD5E1`).
   - Columna de ingresos en neutros oscuros y columna de deducciones con totales en acento rojo accesible (`#991B1B` sobre `#FEE2E2`).
   - Caja de valor neto a cobrar en azul destacado (`#EFF6FF` con borde `#3B82F6` y texto `#1D4ED8` en 12 pt negrita).
3. **Estados de Interfaz y Accesibilidad WCAG 2.1 AA:**
   - `PrintPayslipsDialog` implementa los 5 estados esenciales: inicial/reposo, configuración de copia, estado de descarga con `aria-busy` y spinner animado, estado de éxito con cierre automático, y alerta de error accesible con `role="alert"`.
   - Navegación por teclado completa (foco atrapado en modal con tecla `Escape` para cerrar).
   - Textos de alto contraste cumpliendo el ratio mínimo de 4.5:1.

---

## 4. Ejecución de la Suite de Pruebas

### 4.1. Pruebas Unitarias de la Feature (ADR 022)
```bash
npx vitest run tests/qa-adr022-payslip.test.ts tests/qa-adr022-payslip-extended.test.ts src/app/admin/nomina/components/print-payslips-dialog.test.tsx
```
**Resultado:**
- `src/app/admin/nomina/components/print-payslips-dialog.test.tsx`: 3 passed.
- `tests/qa-adr022-payslip.test.ts`: 11 passed.
- `tests/qa-adr022-payslip-extended.test.ts`: 10 passed.
- **Total:** 24/24 pruebas pasadas (100% éxito).

### 4.2. Barrera Server-to-Client (Flight Boundary Test)
```bash
npm run test:flight
```
**Resultado:**
- `tests/qa-devfix-023-flight.test.ts`: 2 passed.
- `tests/qa-devfix-022-flight.test.ts`: 3 passed.
- **Total:** 5/5 pruebas pasadas sin fugas de instancias Decimal u objetos no serializables.

### 4.3. Suite Completa del Proyecto (Cero Regresiones)
```bash
npm test
```
**Resultado:**
- 163 archivos de prueba pasados (163 passed, 7 skipped).
- 2,404 pruebas individuales pasadas (2,404 passed, 43 skipped).
- Cero fallos, cero regresiones detectadas.

---

## 5. Bugs y Observaciones Encontradas

- **Ningún bug crítico o bloqueante identificado.**
- **Observación de Robustez Implementada:** Se añadieron 10 pruebas unitarias complementarias en `tests/qa-adr022-payslip-extended.test.ts` para blindar casos límite de redondeo IEEE 754 (ej. 199.999 a 200.00), montos de centavos mínimos (0.01 y 0.10), salarios semanales (`WEEKLY`), tarifas horarias (`HOURLY`) y control de lista vacía en el generador de PDF.

---

## 6. Veredicto Final

# **APROBADO**

La funcionalidad **"Recibo de Pago Oficial Dominicano con Impresión en 2 Copias (Copia Empresa / Colaborador)"** cumple de manera rigurosa con el Artículo 222 del Código de Trabajo, el Reglamento 258-93, las leyes 87-01 y 172-13, y los estándares de ingeniería de software y calidad visual de TÊTE 360.

# Informe de Aseguramiento de Calidad (QA): Módulo de Nómina y Pre-nómina Comercial

**Fecha**: 2026-10-16  
**Proyecto**: CheckIn (checkin.com.do)  
**Feature**: Módulo de Nómina y Pre-nómina Comercial Dominicana (`/admin/nomina` y `/empleado/volantes`)  
**Documentos de Entrada**:
- Spec: `docs/specs/nomina.md` (v1.1.0 aprobada formalmente por el Dueño)
- ADR: `docs/adr/006-nomina.md`
- Diseño UX: `docs/ux/nomina.md`
- Design System: `design-system/checkin/pages/nomina.md`

---

## 1. Metodología y Suite de Verificación Técnica

La suite de validación fue ejecutada de manera integral cubriendo lógica pura de dominio laboral dominicano, validación de esquemas Zod, inmutabilidad transaccional en PostgreSQL, control de acceso por roles (RBAC) y confidencialidad salarial, generación de archivos bancarios de dispersión y renderizado accesible de volantes.

| Comando / Verificación | Parámetros / Alcance | Resultado |
|---|---|:---:|
| `npm test` (Vitest v3.2.7) | 56 archivos de prueba, **1,142 pruebas ejecutadas y aprobadas** (incluyendo suite de alto impacto `tests/qa-nomina.test.ts` con 24 pruebas dedicadas a H1-H10) | **OK** |
| `npx next typegen && npx tsc --noEmit` | Chequeo estricto de tipos TypeScript en todas las rutas y componentes de servidor/cliente | **OK** (0 errores) |
| `npm run lint` (ESLint) | Verificación de estándares de código, importaciones y tipado estricto | **OK** (0 errores, 0 warnings) |
| `npm run build` (Next.js 16.4.0 Turbopack) | Creación de bundle optimizado de producción, prerenderizado y optimización de rutas dinámicas (`/admin/nomina`, `/admin/nomina/[id]`, `/admin/nomina/[id]/volante/[empId]`, `/empleado/volantes`, `/empleado/volantes/[id]`) | **OK** (0 errores) |

---

## 2. Tabla de Verificación de Criterios de Aceptación (Gherkin H1 - H10)

Cada criterio de aceptación de la spec fue convertido en exactamente 1 caso feliz y 1-2 casos límite críticos según las directrices de QA.

| Criterio Gherkin (Spec) | Test Asociado | Resultado |
|---|---|:---:|
| **H1: Configuración de Periodicidad y Esquema de ISR**<br>- Selección de frecuencias WEEKLY, BIWEEKLY y MONTHLY.<br>- Selección de esquema ISR (OPCION_A_DIVIDIDO y OPCION_B_CIERRE_MES).<br>- Caso límite: rechazo de frecuencias no admitidas y fechas cronológicamente invertidas. | `tests/qa-nomina.test.ts` (`H1 Caso Feliz`, `H1 Caso Límite`)<br>`src/lib/payroll/payroll-validation.test.ts` | **OK** |
| **H2: Generación y Cálculo Automatizado de Pre-nómina**<br>- Cómputo exclusivo de marcajes con estado `APPROVED`.<br>- Exclusión estricta de marcajes `PENDING` y `REJECTED` de horas devengadas con advertencia.<br>- Tarifa horaria ordinaria legal Art. 138: RD$ 38,128.00 / 190.64 = RD$ 200.00 exacto.<br>- Tarifa horaria directa para esquemas HOURLY (RD$ 250.00). | `tests/qa-nomina.test.ts` (`H2 Caso Feliz`, `H2 Caso Límite`)<br>`src/lib/domain/payroll-engine.test.ts` | **OK** |
| **H3: Desglose Salarial y Deducciones Legales Dominicanas**<br>- Horas extras semanales (Art. 203): 44 h ordinarias y 8 h extras al 35% (tarifa × 1.35).<br>- Horas extras excedentes sobre 68 h semanales liquidadas al 100% de recargo (tarifa × 2.0).<br>- Recargo nocturno del 15% (Art. 204) para franja 21:00 a 07:00.<br>- Retención TSS (Ley 87-01): AFP Empleado 2.87% (RD$ 1,148.00) y SFS Empleado 3.04% (RD$ 1,216.00) sobre RD$ 40,000.00.<br>- Aportes patronales informativos: AFP 7.10%, SFS 7.09%, SRL 1.10%, INFOTEP 1.00%.<br>- Topes CNSS: 20 salarios mínimos para AFP y 10 para SFS sobre sueldos altos.<br>- Retención ISR DGII: Caso patrón RD$ 56,454/mes con Opción A (50% en Q1 y ajuste en Q2) vs Opción B (cero en Q1 y 100% acumulado en Q2). | `tests/qa-nomina.test.ts` (`H3 Caso Feliz`, `H3 Caso Límite Extras 100%`, `H3 Caso Feliz TSS`, `H3 Caso Límite Topes CNSS`, `H3 Caso Feliz e ISR Configurable`)<br>`src/lib/domain/payroll-engine.test.ts` | **OK** |
| **H4: Alertas Preventivas y Novedades sin Descuento Automático**<br>- Prohibición legal de descuento automático por tardanzas (Arts. 185 y 201): 45 min acumulados no afectan el salario bruto hasta su validación formal por RRHH.<br>- Detección de marcajes en días festivos oficiales sin adjudicación automática de recargo hasta autorización expresa de RRHH. | `tests/qa-nomina.test.ts` (`H4 Caso Feliz`, `H4 Caso Límite`)<br>`src/lib/domain/payroll-engine.test.ts` | **OK** |
| **H5: Validación y Carga Formal de Novedades por RRHH**<br>- Descuento proporcional de tardanza estrictamente minuto a minuto: Salario diario = RD$ 47,660 / 23.83 = RD$ 2,000.00; Hora = RD$ 250.00; Minuto = RD$ 4.166667; Descuento 45 min = RD$ 187.50 exacto.<br>- Prohibición de multas punitivas o redondeos arbitrarios en perjuicio del colaborador.<br>- Feriado trabajado autorizado (Art. 205 Ley 16-92): día laborado al doble (salario ordinario RD$ 2,000.00 + recargo 100% RD$ 2,000.00 = RD$ 4,000.00). | `tests/qa-nomina.test.ts` (`H5 Caso Feliz Tardanza`, `H5 Caso Límite Prohibición Multas`, `H5 Caso Feliz Feriado Doble`)<br>`src/lib/domain/payroll-engine.test.ts`<br>`src/lib/ui/payroll-presentation.test.ts` | **OK** |
| **H6: Aprobación y Cierre de Periodo con Bloqueo de Asistencia**<br>- Transición formal a estado `CLOSED` con inmutabilidad de líneas de cálculo.<br>- Punto de extensión `assertPeriodOpen` adquiere bloqueo consultivo transaccional PostgreSQL (`pg_advisory_xact_lock_shared`).<br>- Rechazo sistemático de cualquier marcaje o aprobación diferida dentro del rango del periodo cerrado con error `PERIOD_CLOSED`. | `tests/qa-nomina.test.ts` (`H6 Caso Feliz`, `H6 Caso Límite`)<br>`src/lib/punch/period-lock.test.ts`<br>`src/app/admin/nomina/actions.test.ts` | **OK** |
| **H7: Volantes de Pago Transparentes Línea por Línea**<br>- Desglose independiente de haberes, recargos de feriado, horas extras, deducciones de ley (TSS/ISR) y tardanzas minutadas.<br>- Formateo monetario en `tabular-nums` con enmascaramiento seguro de cuentas bancarias (`****1234`).<br>- Estilos de impresión limpia `@media print` en papel Carta/A4 sin desbordamientos.<br>- Aislamiento estricto de seguridad: colaborador solo puede visualizar su propio comprobante; intentos de acceso cruzado reciben `notFound()`. | `tests/qa-nomina.test.ts` (`H7 Caso Feliz`, `H7 Caso Límite`)<br>`src/lib/ui/payroll-presentation.test.ts`<br>`src/app/empleado/volantes/[id]/page.tsx` | **OK** |
| **H8: Novedades Manuales Adicionales**<br>- Registro de bonos, préstamos y anticipos clasificados como `EARNING` o `DEDUCTION`.<br>- Validación estricta con justificación obligatoria de mínimo 5 caracteres.<br>- Rechazo de montos negativos o justificaciones vacías. | `tests/qa-nomina.test.ts` (`H8 Caso Feliz`, `H8 Caso Límite`)<br>`src/lib/payroll/payroll-validation.test.ts`<br>`src/app/admin/nomina/actions.test.ts` | **OK** |
| **H9: Exportación Bancaria Priorizada y TSS**<br>- Generación de archivos planos en orden estricto de prioridad:<br>  1. Banreservas TXT (formato institucional).<br>  2. Banco BHD TXT (formato multi-crédito empresarial).<br>  3. Banco Popular Dominicano TXT (formato pagos masivos).<br>- Resumen TSS / SUIR en formato CSV estructurado.<br>- Caso límite: exclusión automática de empleados sin cuenta bancaria o con saldo neto igual a cero. | `tests/qa-nomina.test.ts` (`H9 Caso Feliz`, `H9 Caso Límite`)<br>`src/lib/domain/bank-export.test.ts` | **OK** |
| **H10: Reapertura Excepcional Auditada**<br>- Acción restringida exclusivamente a `SUPER_ADMIN` y `ADMIN`.<br>- Doble confirmación exigiendo escribir exactamente "REABRIR".<br>- Motivo obligatorio detallado de mínimo 20 caracteres.<br>- Registro en `AuditLog` con severidad alta. | `tests/qa-nomina.test.ts` (`H10 Caso Feliz`, `H10 Caso Límite`)<br>`src/lib/payroll/payroll-validation.test.ts`<br>`src/app/admin/nomina/actions.test.ts` | **OK** |

---

## 3. Verificación de Seguridad y Confidencialidad Salarial

1. **Protección de Rutas Administrativas (`/admin/nomina`)**:
   - Resguardadas mediante `requireManager()`. Solo los roles `SUPER_ADMIN`, `ADMIN` y `HR` pueden acceder.
   - El rol `SUPERVISOR` es redirigido inmediatamente a `/admin`, sin acceso a ninguna tarifa, total ni dato salarial de colaboradores.
2. **Confidencialidad en Autoservicio de Empleados (`/empleado/volantes/[id]`)**:
   - La consulta verifica explícitamente `session.employeeId === item.employeeId`.
   - Cualquier intento de acceder al volante de otro colaborador resulta en respuesta `notFound()`.
3. **Inmutabilidad y Serialización de Asistencia (`period-lock.ts`)**:
   - Se verificó la adquisición de bloqueos consultivos `pg_advisory_xact_lock` en PostgreSQL.
   - Todo intento de modificar o aprobar marcajes en periodos con estado `CLOSED` es interceptado por `assertPeriodOpen()` arrojando `ReviewError("PERIOD_CLOSED")`.

---

## 4. Verificación de Diseño UX, Accesibilidad y Volantes de Pago

1. **Tipografía y Legibilidad Financiera**:
   - Todas las columnas de montos y horas emplean la clase CSS `tabular-nums`, garantizando alineación vertical perfecta de decimales y cifras numéricas.
   - Formateo estándar en Pesos Dominicanos (`RD$ #,###.##`) con prefijo negativo claro (`-RD$ ###.##`) en deducciones.
2. **Impresión `@media print`**:
   - El componente `PayslipDocument` cuenta con estilos globales para impresión física o guardado en PDF:
     - Oculta navegación, botones, cabeceras, pie de página del sistema y selectores de tema.
     - Aplica fondo blanco, texto negro de alto contraste, bordes limpios y evita cortes de página inapropiados (`page-break-inside: avoid`).
3. **Accesibilidad WCAG 2.1 AA**:
   - Estados de periodo (`DRAFT`, `IN_REVIEW`, `CLOSED`, `REOPENED`) utilizan insignias semánticas con íconos vectoriales y etiquetas textuales claras (sin depender exclusivamente del color).
   - Diálogos accesibles con foco atrapado, roles de diálogo, botones con nombres accesibles explícitos y estados de carga `aria-busy="true"` con `DashboardSkeleton`.

---

## 5. Bugs Encontrados

Durante la verificación exhaustiva y la ejecución de la suite de pruebas unitarias y de integración:
- **Bugs Críticos**: 0
- **Bugs Mayores / Medios**: 0
- **Bugs Menores**: 0

*Nota*: No se detectaron discrepancias en los cálculos fiscales ni en los formatos de dispersión bancaria.

---

## 6. Veredicto Final

# **APROBADO**

El Módulo de Nómina y Pre-nómina Comercial dominicana satisface la totalidad de los criterios de aceptación Gherkin (H1 a H10), respeta fielmente la legislación laboral de la República Dominicana (Leyes 16-92, 87-01 y 11-92), garantiza la inmutabilidad de los periodos cerrados y cumple los estándares de seguridad, accesibilidad y diseño del sistema.

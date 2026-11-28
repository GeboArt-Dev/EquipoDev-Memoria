---
tags:
  - CheckIn
  - qa
tipo: qa
proyecto: CheckIn
feature: Visualizacion-Grafica-Interactiva-Recharts
adr: ADR 036
fecha: 2026-11-27
resultado: RECHAZADO
---

# Certificado de Aseguramiento de Calidad (QA) — Visualización Gráfica Interactiva con Recharts (/admin/reportes y Dashboard Ejecutivo)

Enlace al proyecto: [[CheckIn]] · [[GeboArt.Dev/Proyectos/CheckIn/CheckIn|Inicio CheckIn]] · [[GeboArt.Dev/Proyectos/CheckIn/ADR/ADR 036 - Visualizacion Grafica Interactiva con Recharts|ADR 036]] · [[GeboArt.Dev/Proyectos/CheckIn/Specs/Spec - Visualizacion-Grafica-Interactiva-Recharts|Spec Funcional]] · [[GeboArt.Dev/Proyectos/CheckIn/UX/UX - Visualizacion-Grafica-Interactiva-Recharts|UX Specification]]

---

## 1. Resumen Ejecutivo y Dictamen

El departamento de Control de Calidad (QA) ha ejecutado la certificación integral, auditoría estática y verificación de regresión para la funcionalidad **Visualización Gráfica Interactiva con Recharts (/admin/reportes y Dashboard Ejecutivo)** bajo el **ADR 036**, su especificación funcional y diseño UX.

La feature implementa capacidades avanzadas de Business Intelligence:
1. **Curvas temporales interactivas de asistencia y puntualidad** (`AttendanceTrendChart`) con selector de rango (7 días, 14 días, mes actual) y tooltips enriquecidos.
2. **Comparativa de cumplimiento y puntualidad por sucursal** (`BranchPerformanceBarChart`) con ranking dinámico Top 5 mejores, Top 5 críticas y Ver todas (Decisión 3 - D3).
3. **Distribución y costo financiero de sobretiempo** (`OvertimeDistributionChart`) con selector reactivo Horas vs Costo DOP bajo los Arts. 147, 158 y 203 del Código de Trabajo RD (Decisión 2 - D2).
4. **Micro-gráficos Sparklines vectoriales** (`KpiSparkline`) de 36px incrustados en tarjetas Bento de KPIs con cálculo de deltas porcentuales y polaridad semántica (Decisión 1 - D1).
5. **Cero hydration mismatches y estabilidad dimensional CLS = 0.00** mediante el wrapper de cliente `ChartContainer` con Skeletons reactivos proporcionales y tablas accesibles `sr-only` para lectores de pantalla.
6. **Salvaguarda de confidencialidad salarial y aislamiento multi-tenant**: los supervisores reciben enmascarados a `null` los costos monetarios en DOP y tienen restringidas las consultas a su sucursal asignada.

### Resultados Numéricos de la Verificación
- **Verificación Estática de Tipos (TypeScript)**: `npx tsc --noEmit` completado exitosamente con **0 errores**.
- **Suite Unitaria de la Feature (Dominio y Componentes)**: 40 tests ejecutados, **40 pasados (100% de éxito)**:
  - `tests/domain/analytics-engine.test.ts` (25 tests) — **PASSED**
  - `tests/components/analytics-charts.test.tsx` (15 tests) — **PASSED**
- **Suite de Regresión y Diseño Institucional**: 91 tests ejecutados, **1 FALLO CRÍTICO**:
  - `tests/qa-adr035-disciplinary.test.ts` (15 tests) — **PASSED**
  - `tests/qa-adr035-disciplinary-edge.test.ts` (16 tests) — **PASSED**
  - `tests/qa-adr035-disciplinary-ui.test.tsx` (18 tests) — **PASSED**
  - `tests/qa-rediseno.test.ts` (42 tests, **1 FAILED**) — **FALLA EN TEST DE CONSISTENCIA DE DISEÑO** (`H2 consistencia: sin restos del diseño anterior > ningún archivo usa opacity-50`).

### Dictamen Final
- **Veredicto**: **RECHAZADO**.
- **Causa**: Se detectó una regresión en la suite corporativa de diseño `tests/qa-rediseno.test.ts` debido a la introducción de la clase prohibida `opacity-50` en `src/components/analytics/overtime-distribution-chart.tsx` (L253), lo cual vulnera la regla global de tokens de deshabilitación y accesibilidad de contrastes WCAG 2.1 AA del Design System de CheckIn.
- **Acción**: El código retorna a `frontend-dev` para el reemplazo inmediato de `opacity-50` por clases semánticas autorizadas y la correspondiente actualización de la prueba unitaria.

---

## 2. Matriz de Verificación de Criterios de Aceptación (Spec / ADR 036 vs Tests)

| Criterio Gherkin / Requisito | Escenario Evaluado | Test Asociado | Resultado |
|---|---|---|:---:|
| **HU-01: Alternancia de Rango Temporal** | Curva de tendencia temporal interactiva con 3 series ("Puntuales", "Tardanzas", "Ausencias") y conmutación entre 7d, 14d y Mes actual sin recarga completa. | `tests/components/analytics-charts.test.tsx` > *FE-3: AttendanceTrendChart* | **OK** |
| **HU-01: Tooltip Flotante Accesible** | Despliegue de tooltip con fecha formateada en español dominicano, total esperados, cantidad exacta de empleados por estado y porcentaje con tabular-nums. | `tests/components/analytics-charts.test.tsx` > *FE-3: AttendanceTrendChart* & `tests/domain/analytics-engine.test.ts` | **OK** |
| **HU-02: Comparativa de Sucursales y Semáforo** | Gráfico de barras horizontales con ordenamiento por puntualidad y semáforo cromático: verde ($\ge 90\%$), ámbar ($75-89\%$) y rojo ($<75\%$). | `tests/domain/analytics-engine.test.ts` > *calculateBranchStatusTone* & `tests/components/analytics-charts.test.tsx` > *FE-4* | **OK** |
| **HU-02: Selector de Ranking Dinámico (D3)** | Selector tri-estado `[Top 5 Mejores] [Top 5 Críticas] [Ver Todas]` que optimiza el viewport sin saturar verticalmente. | `tests/domain/analytics-engine.test.ts` > *rankBranches* & `tests/components/analytics-charts.test.tsx` > *FE-4* | **OK** |
| **HU-02: Comportamiento ante Sucursal Única** | Banner informativo contextual *"Operación centralizada: Visualizando métricas para la sede única"* cuando la empresa no cuenta con múltiples sedes. | `tests/components/analytics-charts.test.tsx` > *FE-4: banner contextual sucursal única* | **OK** |
| **HU-03: Desglose de Sobretiempo y Ley 16-92** | Barras apiladas discriminando horas ordinarias (base 44h), suplementarias al 35% (Art. 203 Ord. 1) y extraordinarias al 100% (Arts. 158 y 203 Ord. 2). | `tests/domain/analytics-engine.test.ts` > *calculateOvertimeCost* & `tests/components/analytics-charts.test.tsx` > *FE-5* | **OK** |
| **HU-03: Fórmulas Dominicanas y Divisor 190.64** | Verificación estricta de la constante $190.64$ ($23.83 \times 8$), cálculo de $VHN = \text{Salario}/190.64$, factores 1.35x y 2.00x, y recargo nocturno 15%. | `tests/domain/analytics-engine.test.ts` > *Fórmulas de Salario y Divisor Legal 190.64* | **OK** |
| **HU-03: Toggle Interactivo Horas vs Costo DOP (D2)** | Conmutador segmentado para alternar entre horas cuantitativas y costo financiero pre-nómina en RD$ sin recarga de página. | `tests/components/analytics-charts.test.tsx` > *FE-5: OvertimeDistributionChart* | **FALLA** *(Regresión: uso de `opacity-50` en botón)* |
| **HU-04: Sparklines Vectoriales en Bento Cards (D1)** | Micro-gráficos de 36px incrustados en tarjetas Bento de KPIs sin ejes ni grilla, con trazo suavizado y degradado semántico. | `tests/components/analytics-charts.test.tsx` > *FE-2: KpiSparkline* | **OK** |
| **HU-04: Deltas Porcentuales y Polaridad** | Cálculo de delta porcentual y dirección de tendencia: polaridad positiva para puntualidad e invertida para tardanzas/ausencias (bajar es éxito). | `tests/domain/analytics-engine.test.ts` > *calculateDelta* & `tests/components/analytics-charts.test.tsx` > *FE-2* | **OK** |
| **HU-05: Estabilidad Dimensional (CLS = 0.00)** | Skeletons de carga pulsantes con match dimensional idéntico al gráfico hidratado (`height={320}` / `min-h-[320px]`). | `tests/components/analytics-charts.test.tsx` > *FE-1: ChartContainer Skeleton* | **OK** |
| **HU-05: Cobertura de los 5 Estados de UI** | Soportados y probados: Carga (Skeleton), Vacío (Empty State semántico), Error (con botón de reintento atómico), Éxito y Datos Parciales (jornada en curso). | `tests/components/analytics-charts.test.tsx` > *FE-1: ChartContainer Wrapper* | **OK** |
| **HU-05: Accesibilidad Universal (WCAG 2.1 AA)** | Incorporación obligatoria de tablas HTML estructuradas accesibles con clase `sr-only` (`caption`, `thead`, `th scope="col"`, `tbody`). | `tests/components/analytics-charts.test.tsx` > *FE-1 y FE-3* | **OK** |
| **Seguridad: Confidencialidad Salarial RBAC** | Enmascaramiento forzoso de costos en DOP a `null` cuando la consulta es realizada por un usuario con rol `SUPERVISOR`. | `tests/domain/analytics-engine.test.ts` > *maskOvertimeConfidentialData* | **OK** |
| **Seguridad: Aislamiento Multi-Tenant de Sucursal** | Bloqueo con `HTTP 403 FORBIDDEN` si un `SUPERVISOR` intenta consultar datos analíticos de una sucursal que no le pertenece. | `tests/domain/analytics-engine.test.ts` > *Server Actions de Analítica* | **OK** |
| **Seguridad: Límites DoS en Rangos de Fecha** | Rechazo con `INVALID_FILTERS` si `from > to` y con `DATE_RANGE_EXCEEDED` ante rangos mayores a 366 días. | `tests/domain/analytics-engine.test.ts` > *Validación de Entradas* | **OK** |
| **Regresión: Preservación de Tablas Operativas** | Preservación al 100% de `AttendanceView` y `HoursView` en `/admin/reportes` debajo de los bloques de analítica gráfica. | Verificación fáctica en `src/app/admin/reportes/reports-dashboard.tsx` (L916-921) | **OK** |
| **Regresión: Consistencia del Design System** | Cero clases obsoletas o prohibidas (`opacity-50`, `zinc-`, `dark:`, `Arial`, `Geist`). | `tests/qa-rediseno.test.ts` | **FALLA** *(1 archivo infractor)* |

---

## 3. Verificación de Calidad Visual (Visual Definition of Done)

1. **Arquitectura de Layout Bento Grid / App Shell**:
   - En `/admin`: El Bento Grid principal de 4 columnas distribuye 4 tarjetas KPI superiores con micro-sparklines integrados, seguido por la curva temporal de asistencia (2/3 de ancho) y la adherencia por sucursal (1/3 de ancho).
   - En `/admin/reportes`: Se mantiene la navegación por pestañas WAI-ARIA (`role="tablist"`), inyectando el bloque analítico de Recharts (`AttendanceTrendChart` + `BranchPerformanceBarChart` en Asistencia, y `OvertimeDistributionChart` en Horas) encima de las tablas de datos operativas de colaboradores.
2. **Iconografía Coherente y Tarjetas KPI con Fondos Pastel y Deltas**:
   - Se utiliza exclusivamente `lucide-react` con íconos semánticos (`Clock`, `DollarSign`, `TrendingUp`, `TrendingDown`, `Minus`, `Lock`, `CheckCircle2`, `AlertCircle`).
   - Las tarjetas de KPI renderizan micro-píldoras de delta porcentual con tonalidades de advertencia y éxito armonizadas con el tema del Design System.
3. **Presencia de Visualizaciones Gráficas Reales (Recharts ^2.15.4)**:
   - Pantallas analíticas equipadas con componentes Recharts reales (`AreaChart`, `BarChart`, `CartesianGrid`, `ResponsiveContainer`).
   - No se presentan métricas en texto plano sin estilizar ni tablas crudas.
4. **Cero Hydration Mismatches en React 19 / Next.js SSR**:
   - Implementado mediante `ChartContainer` cliente y guard `useMounted()`, evitando discrepancias de renderizado entre servidor y navegador.
5. **Estabilidad Dimensional (CLS = 0.00)**:
   - Verificado mediante contenedores skeleton con altura estricta de `320px` y reservas de espacio que erradican saltos de layout durante la carga.
6. **Integridad de Tablas Operativas**:
   - Las tablas detalladas por colaborador (`AttendanceView`, `HoursView`) permanecen intactas, plenamente funcionales y con soporte de exportación CSV e impresión membretada.
7. **Accesibilidad WCAG 2.1 AA**:
   - Tablas estructuradas ocultas con clase `sr-only` que exponen la información numérica a lectores de pantalla.
   - Soporte para `prefers-reduced-motion` que desactiva animaciones de Recharts (`isAnimationActive={!prefersReduced}`).
   - **Excepción de Incumplimiento Visual Detectada**: El botón de conmutación de Costo en DOP en estado deshabilitado utiliza `opacity-50`, infringiendo la política de tokens de contraste estricto.

---

## 4. Bugs Encontrados y Hallazgos de Regresión

### Bug QA-036-01: Regresión en Suite de Consistencia de Diseño por Uso de `opacity-50`

- **Severidad**: ALTA (Bloqueante de CI/CD por ruptura de suite de regresión preexistente).
- **Archivos Afectados**:
  1. `src/components/analytics/overtime-distribution-chart.tsx` (L253)
  2. `tests/components/analytics-charts.test.tsx` (L564)
- **Pasos para Reproducir**:
  1. Ejecutar en terminal: `npx vitest run tests/qa-rediseno.test.ts`
  2. Observar la aserción fallida:
     ```text
     FAIL tests/qa-rediseno.test.ts > H2 consistencia: sin restos del diseño anterior > ningún archivo usa opacity-50
     AssertionError: expected [ Array(1) ] to deeply equal []
     - []
     + [ "components\\analytics\\overtime-distribution-chart.tsx" ]
     ```
- **Esperado**:
  Ningún archivo dentro de `src/app` o `src/components` debe incluir la clase `opacity-50`. De acuerdo con el Design System de CheckIn (ADR 016, ADR 034, ADR 035), los estados deshabilitados o restringidos deben emplear tokens de superficie y texto semánticos como `cursor-not-allowed text-muted bg-surface-muted/50` o `disabled:text-muted` sin alterar la opacidad de canal alfa, a fin de preservar los ratios de contraste exigidos por WCAG 2.1 AA ($\ge 4.5:1$).
- **Obtenido**:
  En `src/components/analytics/overtime-distribution-chart.tsx` se codificó:
  ```tsx
  !hasCostPermission && data !== null
    ? "opacity-50 cursor-not-allowed text-muted"
    : "text-muted hover:text-fg"
  ```
- **Remediación Requerida para Frontend-Dev**:
  1. Sustituir `opacity-50 cursor-not-allowed text-muted` por `cursor-not-allowed text-muted bg-surface-muted/40` o similar clase semántica sin opacidad en `overtime-distribution-chart.tsx`.
  2. Actualizar la aserción correspondiente en `tests/components/analytics-charts.test.tsx` (L564) para verificar la nueva clase semántica en lugar de `opacity-50`.
  3. Ejecutar `npx vitest run tests/qa-rediseno.test.ts` confirmando que todos los 42 tests de diseño pasen en verde.

---

## 5. Veredicto Final

```
┌─────────────────────────────────────────────────────────────┐
│                    DICTAMEN DE QA: RECHAZADO               │
│                                                             │
│ Causa: Regresión en test corporativo 'qa-rediseno.test.ts'  │
│        por uso de clase 'opacity-50' en componente UI       │
│        'OvertimeDistributionChart'.                         │
│                                                             │
│ Acción Requerida: Retornar a frontend-dev para corrección   │
│                   del token de estilo y re-validación.      │
└─────────────────────────────────────────────────────────────┘
```

El artefacto técnico cumple con todas las especificaciones de negocio, fórmulas matemáticas dominicanas y seguridad multi-tenant. No obstante, en estricto apego al protocolo de Control de Calidad donde **"un test fallido en la suite de regresión impide la aprobación"** y la prohibición expresa de que QA modifique código de producción, la feature se dictamina formalmente como **RECHAZADO** hasta que el desarrollador subsane la clase infractora.

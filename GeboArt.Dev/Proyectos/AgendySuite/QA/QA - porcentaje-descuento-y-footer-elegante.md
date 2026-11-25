---
tags: [AgendySuite, qa]
fecha: 2026-11-25
autor: QA Engineer
estado: Aprobado
referencia: "[[AgendySuite]]"
spec_origen: "[[Spec - porcentaje-descuento-y-footer-elegante]]"
adr_origen: "[[ADR 010 - porcentaje-descuento-y-footer-elegante]]"
ux_origen: "[[UX - porcentaje-descuento-y-footer-elegante]]"
---

# QA - Porcentaje de Descuento Efectivo y Footer Elegante en Cotizaciones y Facturas

Proyecto: [[AgendySuite]]

---

## 1. Resumen de Ejecución de Pruebas

Se completó la verificación integral de calidad, contraste visual y ausencia de regresiones tras el ajuste de diseño solicitado por el Dueño y la resolución de BUG-001:

- **Backend Go**: 28 paquetes evaluados (`go test -count=1 ./...`). 100% aprobados (incluyendo la suite de seguridad y sanitización allowlist en `cotizacion_handler_test.go`).
- **Frontend Typecheck & Build**: `next build` completado exitosamente sin errores de compilación ni de tipado en las 33 rutas de la aplicación (Turbopack, TypeScript 7.2s).
- **Frontend Unit & Integration Tests**: 61 pruebas ejecutadas con el test runner nativo de Node.js (`node --test frontend/src/__tests__/*.test.mjs`). **61/61 pruebas aprobadas (100% verde)**.
- **Validación Estática de Vistas**: Los 7 archivos de cotizaciones y facturas (`cotizaciones/nueva`, `cotizaciones/editar/[id]`, `cotizaciones/[id]`, `facturas/nueva`, `facturas/editar/[id]`, `facturas/[id]`, `v/cotizacion/[token]`) fueron auditados individualmente, confirmando la remoción total del fondo píldora y la adopción del formato textual directo de alto contraste.

---

## 2. Matriz de Verificación de Criterios de Aceptación (Gherkin)

| Criterio Gherkin (Spec) | Test Asociado | Resultado |
| :--- | :--- | :--- |
| **Escenario 1**: Cálculo reactivo del porcentaje de descuento en formularios de creación y edición (Bruto RD$ 99,000.00, Descuento RD$ 55,000.00 $\rightarrow$ `55.56%`). | `frontend/src/__tests__/descuento_porcentaje_footer.test.mjs` ("Escenario 1: Caso Feliz") | **OK** |
| **Escenario 2**: Descuento cero o nulo oculta el porcentaje en formularios y vistas de consulta para evitar ruido visual. | `frontend/src/__tests__/descuento_porcentaje_footer.test.mjs` ("Escenario 2: Caso Feliz & Límite") | **OK** |
| **Escenario 3**: Manejo de casos borde en motor de cálculo (Monto Bruto cero, valores negativos, `NaN`, `Infinity` retornan `null` de forma segura). | `frontend/src/__tests__/descuento_porcentaje_footer.test.mjs` ("Escenario 3: Casos Límite Críticos") | **OK** |
| **Escenario 4**: Persistencia y renderizado en vistas web, enlace público y PDF A4 (Bruto RD$ 100,000.00, Descuento RD$ 15,000.00 $\rightarrow$ `15.00%`). | `frontend/src/__tests__/descuento_porcentaje_footer.test.mjs` ("Escenario 4: Evaluación de Fórmula en Vistas") | **OK** |
| **Escenario 5**: Segmentación en microtarjetas Bento Grid en footer documental (Datos bancarios con copia de cuenta, régimen fiscal RST y conversión cambiaria). | `frontend/src/__tests__/descuento_porcentaje_footer.test.mjs` ("Escenario 5: Caso Feliz") | **OK** |
| **Escenario 6**: Retrocompatibilidad ante textos planos preexistentes no estructurados (degradación elegante a contenedor unificado con `Info` y `whitespace-pre-wrap`). | `frontend/src/__tests__/descuento_porcentaje_footer.test.mjs` ("Escenario 6: Caso Feliz y Límite") | **OK** |
| **Escenario 7 (Ajuste del Dueño)**: Eliminación total de fondos de píldora y bordes; renderizado textual directo `(-{pct.toFixed(2)}%)` con contraste adaptativo (`text-slate-900 dark:text-white print:text-black`). | `frontend/src/__tests__/descuento_porcentaje_footer.test.mjs` ("Escenario 7: Ajuste Visual") | **OK** |
| **Seguridad Pública**: Endpoint público `GetCotizacionPublicaByToken` aísla de forma determinista secretos corporativos (`P12`, Gmail, OAuth, Drive). | `backend/internal/handlers/cotizacion_handler_test.go` (`TestBuildCotizacionPublicaResponse_SeguridadAllowlist`) | **OK** |

---

## 3. Verificación de Calidad Visual (Visual Definition of Done)

| Dimensión Visual | Especificación Solicitada | Estado | Observación |
| :--- | :--- | :--- | :--- |
| **Tipografía y Formato de Descuento** | Formato textual `(-{pct.toFixed(2)}%)` sin fondos píldora ni bordes envolventes | **Cumple** | Renderizado directo junto a la etiqueta 'Descuento:' / 'Descuentos:' preservando el flujo natural del texto. |
| **Contraste de Color (WCAG 2.1 AA)** | Modo claro: `text-slate-900` (#0f172a / fondo blanco: ratio 18.5:1). Modo oscuro: `dark:text-white` (#ffffff / fondo oscuro: ratio > 15:1). Impresión: `print:text-black` (#000000: ratio 21:1). | **Cumple** | Supera ampliamente el umbral mínimo de 4.5:1 para texto normal y negrita. |
| **Arquitectura de Layout** | Bento Grid responsivo (`grid-cols-1 md:grid-cols-2`) en contenedor `bg-slate-50/80` con bordes redondeados `rounded-3xl` | **Cumple** | Adapta jerarquía limpiamente en viewport móvil y escritorio sin desbordamientos. |
| **Iconografía Vectorial** | Suite `lucide-react` coherente (`Landmark`, `ShieldCheck`, `ArrowLeftRight`, `Mail`, `Copy`, `Check`, `CheckCircle2`, `Info`) | **Cumple** | Iconos integrados en pastillas con fondo suave (`bg-primary/10`, `bg-slate-100`). |
| **Optimización PDF / Impresión** | Reglas de contención A4 (`break-inside-avoid`, `print:bg-white`, `print:border-slate-300`, `print:p-4`, botón copiar oculto `print:hidden`) | **Cumple** | Previene particiones accidentales y saltos a páginas huérfanas en exportación `html-to-image`/`jspdf`. |
| **Manejo de Estados de UI** | 5 estados contemplados: notas vacías (render limpio institucional), texto plano (fallback unificado), notas semánticas (Bento Grid), interacción de copia (feedback 2s con `Check`), y descuento cero (ocultamiento sin gap). | **Cumple** | Cumplimiento total de robustez en interfaz. |

---

## 4. Registro y Remediación de Ajustes y Bugs

### 🎯 Ajuste de Diseño del Dueño: Supresión de Fondo Píldora en Porcentaje de Descuento

- **Requerimiento**: Eliminar la cápsula/badge verde con fondo y bordes en el porcentaje de descuento; adoptar un formato textual directo y limpio `(-{pct.toFixed(2)}%)` con contraste máximo (negro en tema claro, blanco en tema oscuro, negro puro en impresión).
- **Archivos Modificados y Validados**:
  1. `frontend/src/app/cotizaciones/nueva/page.tsx` (L524-526)
  2. `frontend/src/app/cotizaciones/editar/[id]/page.tsx` (L623-625)
  3. `frontend/src/app/cotizaciones/[id]/page.tsx` (L592-594)
  4. `frontend/src/app/facturas/nueva/page.tsx` (L1266-1268)
  5. `frontend/src/app/facturas/editar/[id]/page.tsx` (L717-719)
  6. `frontend/src/app/facturas/[id]/page.tsx` (L1142-1144)
  7. `frontend/src/app/v/cotizacion/[token]/page.tsx` (L257-259)
- **Verificación**: Cero remanentes de clases `bg-emerald-50`, `border-emerald-200` o `text-emerald-700` en los indicadores porcentuales de las 7 vistas.

### ✅ BUG-001 (RESUELTO PREVIAMENTE): Discrepancia matemática en porcentaje de descuento en vistas de consulta y enlace público

- **Estado**: **RESUELTO Y VALIDADO**
- **Causa Raíz**: Doble acumulación de descuento en el denominador en vistas de solo lectura.
- **Corrección**: Normalización del cálculo a `const subtotalNeto = total - impuestos;`.
- **Validación**: 100% verde en `descuento_porcentaje_footer.test.mjs`.

---

## 5. Veredicto Final Binario

# ✅ APROBADO

**Dictamen**:
El ajuste visual solicitado por el Dueño ha sido implementado rigurosamente en los 7 archivos de cotizaciones y facturas, satisfaciendo los criterios de alto contraste (WCAG 2.1 AA), tipografía directa `(-{pct.toFixed(2)}%)` y eliminación absoluta de fondos de píldora. La suite completa de 61 tests unitarios e integrados pasa en verde, el build de producción Next.js finaliza con éxito (0 advertencias críticas) y los tests de Go se mantienen al 100%. Se emite veredicto **APROBADO** para el paso a Code Review.

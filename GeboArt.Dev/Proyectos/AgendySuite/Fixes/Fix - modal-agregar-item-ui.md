---
tags: [AgendySuite, fix, devfix, code-review]
tipo: reporte-fix
fecha: 2026-11-18
estado: APROBADO
revisor: code-reviewer
qa_referencia: "[[QA - devfix-modal-agregar-item]]"
---

# Reporte de Cierre Técnico — Fix: Rediseño Ergonómico Modal "Agregar Ítem" y Componentes de Costo

Enlace al proyecto: [[AgendySuite]]  
Enlace a QA: [[QA - devfix-modal-agregar-item]]

> [FIX: devfix-modal-agregar-item-ui]

---

## 1. Resumen de la Intervención y Causa Raíz (RCA)

- **Incidente**: El modal de "Agregar Ítem" (`ItemSelectorModal` / `ProductoForm`) en AgendySuite presentaba un estrangulamiento severo de interfaz provocado por un límite horizontal rígido (`max-w-2xl` = 672px). Al conmutar a la creación o desglose de "Componentes del costo propio", la subtabla implementada con `grid-cols-12` sin ancho mínimo colapsaba las columnas a 20–30px, provocando superposición ilegible de títulos ("CategoríaCantidadunitario") e inputs microscópicos inoperables para el usuario.
- **Causas Raíz Identificadas**:
  1. *Ancho de contenedor insuficiente*: El modal utilizaba `max-w-2xl` globalmente tanto para búsqueda rápida como para creación con estructura de costos.
  2. *Colapso de subtabla por grilla CSS fija*: Distribución de celdas basada en fracciones de 12 columnas sin `min-w` ni contenedor de desbordamiento horizontal (`overflow-x-auto`).
  3. *Ausencia de arquitectura Bento estructurada*: Mezcla no jerarquizada de campos de entrada con análisis financiero de márgenes, ITBIS y TET.

---

## 2. Parche Auditado y Archivos Modificados

| Archivo | Intervención Realizada |
|---|---|
| `frontend/src/components/ItemSelectorModal.tsx` | - Ancho dinámico adaptativo: `max-w-5xl` durante creación/edición y `max-w-3xl` durante búsqueda en catálogo.<br>- Botón ergonómico de navegación hacia atrás con preservación del término buscado (`initialCreateName`).<br>- Padding responsivo (`p-3 sm:p-4 md:p-6`), etiquetas `aria-label` y accesibilidad de teclado. |
| `frontend/src/components/ProductoForm.tsx` | - Reestructuración Bento Grid en dos columnas: operacional (`lg:col-span-8`) y analítica financiera (`lg:col-span-4` con `sticky top-0`).<br>- Subtabla de componentes de costo con scroll horizontal protegido (`overflow-x-auto` con `min-w-[650px]`), inputs ergonómicos (`h-10` / 40px), autocompletado nativo (`<datalist>`) y pie con suma acumulada en tiempo real.<br>- Sanitización estricta de inputs numéricos con `parseAmount` resiliente a NaN, filtrado de descripciones vacías y tipado seguro de `suplidor_id`.<br>- Tarjeta financiera de márgenes con alerta reactiva de venta a pérdida y botón de aplicación de precio sugerido en 1-clic. |
| `frontend/src/app/productos/page.tsx` | - Verificación de consistencia del modal raíz de catálogo (`max-w-6xl`) que aloja `ProductoForm`. |
| `frontend/src/__tests__/producto_modal_redesign.test.mjs` | - Suite automatizada de 8 pruebas de regresión cubriendo demostración de RCA, dimensionamiento ergonómico, acumulación de subtotales, retenciones de suplidor (ITBIS/TET), venta a pérdida, sanitización de payload, validación de suplidor obligatorio y dinamismo de modal. |
| `README.md` | - Documentación de las nuevas capacidades funcionales del modal, catálogo y bitácora técnica de hooks/funciones. |

---

## 3. Auditoría de Seguridad y Estándares (OWASP Top 10 & WCAG 2.1 AA)

- **Seguridad (OWASP Top 10)**:
  - **A03: Injection & XSS**: Todos los inputs se procesan y renderizan vía React JSX controlado; no se emplea `dangerouslySetInnerHTML` ni evaluación arbitraria de cadenas.
  - **A04: Insecure Design & Input Sanitization**:
    - `parseAmount` valida mediante `Number.parseFloat` y protección `isNaN` retornando `0`.
    - Componentes de costo sin descripción son purgados antes del guardado (`filter((item) => item.descripcion.trim() !== "")`).
    - Validación bloqueante en frontend para ítems subcontratados sin suplidor asociado.
  - **A05: Security Misconfiguration / Secret Exposure**: No se exponen credenciales ni tokens en el cliente.
- **Tipado TypeScript**:
  - Compilación ejecutada con `tsc --noEmit` sobre el proyecto Next.js arrojando **0 errores de compilación**.
- **Accesibilidad (WCAG 2.1 AA)**:
  - Alturas y áreas táctiles: `h-11` (44px) en inputs principales, `h-10` (40px) en celdas de subtabla y botones de acción con dimensiones y padding conformes.
  - Atributos `aria-label` descriptivos en botones iconográficos (`"Eliminar fila N"`, `"Cerrar modal"`, `"Volver a la búsqueda de catálogo"`).
  - Anillos de enfoque visibles con soporte de alto contraste (`focus:ring-2 focus:ring-primary/40`).
  - Uso de primitiva web estándar Baseline (`<datalist>`) para sugerencias de categorías sin sobrecarga de dependencias JS.

---

## 4. Evidencia de Verificación Técnica

- **Pruebas Automatizadas de Regresión**:
  - `node --test frontend/src/__tests__/producto_modal_redesign.test.mjs` -> **8/8 PASS** (65 ms).
  - `node --test frontend/src/__tests__/*.test.mjs` -> **15/15 PASS** (124 ms globales sin regresiones).
- **Verificación de Tipos TypeScript**:
  - `frontend/node_modules/.bin/tsc --noEmit -p frontend/tsconfig.json` -> **Exit Code 0 (0 errores)**.
- **QA Certification**:
  - Dictamen previo emitido como **APROBADO** por `qa-engineer` en `[[QA - devfix-modal-agregar-item]]`.

---

## 5. Veredicto Final

# **LISTO PARA MERGE (APROBADO)**

---
tags: [AgendySuite, qa]
tipo: reporte-qa
fecha: 2026-11-18
estado: APROBADO
---

# Certificación de Calidad (QA) — Parche de Contención Vertical, Scroll y Footer Sticky en Modal "Agregar / Editar Ítem"

Enlace al proyecto: [[AgendySuite]]

## 1. Resumen Ejecutivo
Se certifica la validación del parche aplicado en el flujo `/devfix` de AgendySuite para subsanar el defecto crítico de corte vertical y pérdida de accesibilidad en el modal "Agregar / Editar Ítem":
- **Defecto remediado**: Al ingresar múltiples filas (4 o más componentes de costo propio) o en viewports de altura reducida o estándar (como laptops de 768px a 900px de altura), el modal crecía verticalmente más allá del viewport sin límite de contención, provocando que la zona inferior se cortara en el borde de la pantalla. Los campos de precio de venta y los botones de acción principales "Cancelar" y "Guardar / Guardar en Catálogo" quedaban completamente inaccesibles e invisibles fuera de la ventana.
- **Causa raíz mitigada**:
  1. Ausencia de contención vertical en el contenedor del modal (`ItemSelectorModal.tsx` y `app/productos/page.tsx`), careciendo de `max-h-[90vh]` / `max-h-[92vh]`, `overflow-hidden` y distribución flex en columna con `flex-1 min-h-0`.
  2. `ProductoForm.tsx` no contaba con una separación arquitectónica estricta en 3 zonas (Header fijo, Body scrollable y Footer sticky), causando que el crecimiento del contenido empujara el formulario entero fuera de la vista.
  3. La subtabla de componentes de costo propio se expandía verticalmente de manera indefinida con cada nuevo componente agregado en lugar de delimitar su altura con scroll dedicado.
- **Solución certificada**:
  1. **Contención del modal**: `ItemSelectorModal.tsx` y `app/productos/page.tsx` confinan el diálogo a `max-h-[90vh] sm:max-h-[92vh] overflow-hidden flex flex-col`, pasando `flex-1 min-h-0` al formulario hijo.
  2. **Arquitectura de 3 zonas en `ProductoForm.tsx`**:
     - *Header fijo*: `shrink-0` siempre visible con navegación contextual y cierre.
     - *Body scrollable*: `flex-1 min-h-0 overflow-y-auto` con padding ergonómico y Bento Grid.
     - *Subtabla de costos acotada*: contenedor con `max-h-[320px] overflow-y-auto` y cabecera/pie flotante (`thead sticky top-0`, `tfoot sticky bottom-0`).
     - *Footer sticky permanente*: `shrink-0 sticky bottom-0 z-10 bg-slate-50/95 dark:bg-slate-900/95 backdrop-blur-sm` con botones "Cancelar" y "Guardar" siempre visibles a cualquier resolución.
  3. **Accesibilidad WCAG 2.1 AA**: Touch targets garantizados (botones con `px-5 py-2.5` / `px-6 py-2.5`, altura mínima >= 44x44px), anillos de foco visibles (`focus:ring-2`), soporte para navegación por teclado y contraste adecuado en temas claro y oscuro.

Se ejecutó la suite de pruebas automatizadas completa (`producto_modal_redesign.test.mjs`, `cliente_devfix.test.mjs`), la validación estática de código, el análisis de viewport a 768px, 900px y 1080px, y la compilación estricta de TypeScript (`tsc --noEmit`).

---

## 2. Tabla de Verificación de Criterios

| Criterio Gherkin / Técnico | Test Asociado | Resultado (OK / FALLA) |
|---|---|---|
| **Escenario 1 (RCA - Demostración de desbordamiento vertical)**: En viewport <= 768px con 5 componentes, el contenido total (872px) supera el 90vh (691px) y desborda la pantalla sin contención | `frontend/src/__tests__/producto_modal_redesign.test.mjs` > `RCA: Desbordamiento vertical de formulario al superar 4-5 componentes...` | **OK** |
| **Escenario 2 (Fix - Contención y visibilidad de footer sticky)**: En viewports de 768px, 900px y 1080px, el modal se confina a <= 90vh/92vh y los botones "Cancelar" y "Guardar" permanecen 100% visibles | `frontend/src/__tests__/producto_modal_redesign.test.mjs` > `Fix: Arquitectura de modal ergonómico con body scroll y sticky footer...` | **OK** |
| **Escenario 3 (Fix - Subtabla de costos acotada a 320px)**: Con 10 o más filas de costo (altura natural > 500px), la subtabla se acota a `max-h-[320px]` con scroll vertical independiente | `frontend/src/__tests__/producto_modal_redesign.test.mjs` > `Fix: Tabla de componentes de costo propio con contención max-h-[320px]...` | **OK** |
| **Escenario 4 (Verificación estática de layout en componentes)**: Inspección de clases Tailwind requeridas (`max-h-[90vh]`, `overflow-hidden`, `flex-1 min-h-0 overflow-y-auto`, `shrink-0 sticky bottom-0 z-10`) | `frontend/src/__tests__/producto_modal_redesign.test.mjs` > `Verificación estática de código fuente: ItemSelectorModal y ProductoForm...` | **OK** |
| **Escenario 5 (Diseño horizontal protegido min-w 650px)**: Celdas de tabla mantienen espacio ergonómico mínimo (>= 95px a 180px por columna) | `frontend/src/__tests__/producto_modal_redesign.test.mjs` > `Fix: Diseño ergonómico con tabla min-w-[650px] garantiza espacio óptimo...` | **OK** |
| **Escenario 6 (Cálculo financiero y de rentabilidad)**: Acumulación de costos propios, cálculo de ITBIS/TET para subcontratados y alerta de pérdida reactiva | `frontend/src/__tests__/producto_modal_redesign.test.mjs` > (3 tests de cálculo y márgenes) | **OK** |
| **Escenario 7 (Sanitización y validación de seguridad)**: Filtrado de filas vacías y validación de suplidor obligatorio para ítems tercerizados | `frontend/src/__tests__/producto_modal_redesign.test.mjs` > (2 tests de payload y validación) | **OK** |
| **Escenario 8 (No regresión en clientes)**: Verificación íntegra de la suite previa de clientes | `frontend/src/__tests__/cliente_devfix.test.mjs` (7 tests) | **OK** |
| **Escenario 9 (Compilación estricta TypeScript)**: Cero errores de tipos con `tsc --noEmit` en todo el proyecto frontend | `node frontend/node_modules/typescript/bin/tsc --noEmit -p frontend/tsconfig.json` | **OK** |
| **Escenario 10 (Accesibilidad WCAG 2.1 AA y Visual DoD)**: Touch targets >= 44x44px, estados activos, sticky footer con contraste 95% backdrop blur | Auditoría visual de `ItemSelectorModal.tsx`, `ProductoForm.tsx` y `page.tsx` | **OK** |

---

## 3. Verificación de Calidad Visual (Visual Definition of Done)

- **Arquitectura de Layout y Contención Vertical**:
  - Tanto en `ItemSelectorModal.tsx` como en `app/productos/page.tsx`, el contenedor principal del modal implementa `max-h-[90vh] sm:max-h-[92vh] overflow-hidden flex flex-col`.
  - La ventana modal nunca supera el 90-92% del alto visible del navegador, asegurando un margen perimetral simétrico de al menos 4vh a 5vh superior e inferior.
- **División en Tres Zonas Funcionales**:
  1. **Header Fijo (`shrink-0`)**: Fondo diferenciado `bg-slate-50/70 dark:bg-slate-900/70 border-b`, título con icono vectorial contextual (`PackagePlus` / `Package`), descripción concisa y botón de cierre accesible.
  2. **Body Scrollable (`flex-1 min-h-0 overflow-y-auto`)**: Desplaza suavemente el formulario general, la tabla de costos y el panel Bento lateral sin empujar los controles globales.
  3. **Footer Sticky (`shrink-0 sticky bottom-0 z-10`)**: Anclado en la base del modal con `bg-slate-50/95 dark:bg-slate-900/95 backdrop-blur-sm border-t border-slate-200 dark:border-slate-800`. Los botones "Cancelar" y "Guardar / Guardar Cambios" permanecen inalterables en pantalla sin importar cuántos componentes se agreguen ni la posición del scroll del body.
- **Subtabla de Componentes de Costo Propio**:
  - Contenedor con scroll vertical independiente acotado a `max-h-[320px] overflow-y-auto`.
  - Cabecera fija (`thead className="sticky top-0 bg-slate-100 dark:bg-slate-800 z-10"`), garantizando que las columnas ("Elemento / Concepto", "Categoría", "Cantidad", "Costo Unit.", "Subtotal") sigan visibles durante el desplazamiento de listas largas.
  - Pie de tabla fijo (`tfoot className="sticky bottom-0 bg-slate-100 dark:bg-slate-800 font-semibold z-10"`) con el total calculado visible.
  - Scroll horizontal protegido mediante `min-w-[650px] overflow-x-auto`.
- **Estados de Interfaz y Accesibilidad (WCAG 2.1 AA)**:
  - **Botones táctiles**: "Guardar" y "Cancelar" cumplen con el estándar de touch target (altura 44px con `py-2.5` y `px-5`/`px-6`).
  - **Focus rings**: Contornos de foco visibles `focus:ring-2 focus:ring-primary/40 focus:ring-offset-1` en todos los inputs, selectores y botones.
  - **Estados interactivos**:
    - *Carga*: Botón Guardar muestra "Guardando..." y `disabled:opacity-50` durante la petición.
    - *Éxito*: Cierre inmediato del modal, notificación toast y actualización automática del catálogo o selección en el documento.
    - *Error*: Alerta visual en rojo pastel para venta a pérdida y toast informativo en caso de fallo de red o validación.
    - *Deshabilitado*: Botón guardar deshabilitado durante operaciones asíncronas para evitar dobles envíos.

---

## 4. Registro de Bugs Detectados

| ID | Descripción | Pasos para Reproducir | Esperado vs Obtenido | Severidad | Estado |
|---|---|---|---|---|---|
| N/A | Ninguno | N/A | Todos los criterios de aceptación y pruebas pasaron sin excepciones | N/A | **RESUELTO** |

> Cero bugs visuales, bloqueantes o de regresión detectados durante la certificación.

---

## 5. Veredicto Final

# **APROBADO**

El parche de contención vertical, scroll ergonómico y footer sticky cumple rigurosamente con los criterios de aceptación, pasa el 100% de la suite de pruebas unitarias y de integración (19/19 tests en verde), compila limpiamente en TypeScript sin errores y garantiza una experiencia de usuario fluida y accesible según WCAG 2.1 AA.

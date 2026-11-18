---
tags: [AgendySuite, fix, devfix, code-review]
tipo: reporte-fix
fecha: 2026-11-18
estado: APROBADO
revisor: code-reviewer
qa_referencia: "[[QA - devfix-modal-corte-vertical]]"
---

# Reporte de Cierre Técnico — Fix: Contención Vertical, Scroll Independiente y Footer Sticky en Modal "Agregar / Editar Ítem"

Enlace al proyecto: [[AgendySuite]]  
Enlace a QA: [[QA - devfix-modal-corte-vertical]]

> [FIX: devfix-modal-corte-vertical]

---

## 1. Resumen de la Intervención y Causa Raíz (RCA)

- **Incidente**: Al agregar 4 o más componentes de costo propio o en monitores de resolución estándar (ej. laptops de 768px a 900px de altura vertical), el modal "Agregar / Editar Ítem" (`ItemSelectorModal` / `ProductoForm`) crecía indefinidamente hacia abajo y se cortaba por debajo del borde visible del viewport. Esto provocaba que los campos de fijación de precio de venta, margen comercial y los botones de acción primarios "Cancelar" y "Guardar / Guardar en Catálogo" quedaran completamente inalcanzables e invisibles.
- **Causas Raíz Identificadas**:
  1. *Falta de confinamiento por viewport*: El contenedor modal en `ItemSelectorModal.tsx` y `app/productos/page.tsx` carecía de límites rígidos de altura (`max-h-[90vh]` / `max-h-[92vh]`), de `overflow-hidden` y de la cadena de contención flexbox (`flex-1 min-h-0`).
  2. *Estructura monolítica sin zonas fijas*: `ProductoForm.tsx` no implementaba una arquitectura de 3 zonas desacopladas (Header fijo, Body scrollable y Footer sticky), permitiendo que la expansión del contenido vertical desplazara el pie de formulario fuera del modal.
  3. *Crecimiento vertical no acotado de la subtabla de costos*: Con cada fila agregada a los componentes de costo propio, la tabla empujaba el resto de las secciones comerciales hacia abajo sin scroll vertical propio.

---

## 2. Parche Auditado y Archivos Modificados

| Archivo | Intervención Realizada |
|---|---|
| `frontend/src/components/ItemSelectorModal.tsx` | - Confinamiento estricto del diálogo modal con `max-h-[90vh] sm:max-h-[92vh] overflow-hidden flex flex-col`.<br>- Paso de contención hacia el hijo mediante `flex-1 min-h-0 flex flex-col overflow-hidden` en el contenedor de `ProductoForm`.<br>- Padding responsivo del overlay (`p-3 sm:p-4 md:p-6`) con `bg-black/60 backdrop-blur-sm`. |
| `frontend/src/components/ProductoForm.tsx` | - Arquitectura desacoplada en 3 capas:<br>  1. **Header fijo (`shrink-0`)**: Barra de título, contexto y botón de cierre.<br>  2. **Body scrollable (`flex-1 min-h-0 overflow-y-auto`)**: Desplazamiento vertical fluido de la información básica y el grid Bento.<br>  3. **Footer sticky inferior (`shrink-0 sticky bottom-0 z-10`)**: Anclado con `bg-slate-50/95 dark:bg-slate-900/95 backdrop-blur-sm border-t` garantizando que "Cancelar" y "Guardar" permanezcan 100% visibles y accesibles en cualquier resolución.<br>- Subtabla de componentes de costo acotada a `max-h-[320px] overflow-y-auto` con `thead sticky top-0` y `tfoot sticky bottom-0`. |
| `frontend/src/app/productos/page.tsx` | - Confinamiento del diálogo modal raíz en catálogo (`max-h-[90vh] sm:max-h-[92vh] overflow-hidden flex flex-col`, overlay `p-3 sm:p-4 md:p-6`). |
| `frontend/src/__tests__/producto_modal_redesign.test.mjs` | - 12 tests automatizados pasando: demostración analítica de RCA ante desbordamiento vertical (>4 componentes en <=768px), verificación de contención a 768px, 900px y 1080px, acotamiento de subtabla a 320px y aserciones estáticas de clases Tailwind. |
| `frontend/README.md` | - Registro de arquitectura de contención vertical, scroll independiente y footer sticky en la documentación del frontend. |

---

## 3. Auditoría de Seguridad y Estándares (OWASP Top 10 & WCAG 2.1 AA)

- **Seguridad (OWASP Top 10)**:
  - **A03: Injection & XSS**: Inputs totalmente controlados en React JSX sin uso de APIs de riesgo.
  - **A04: Insecure Design & Input Sanitization**: Parseo numérico seguro con `parseAmount` inmune a `NaN`, descarte automático de componentes vacíos antes del envío a la API y bloqueo obligatorio de ítems subcontratados sin suplidor.
  - **A05: Broken Access Control & Double-Submit**: Protección síncrona contra doble guardado mediante bandera reactiva `saving` y `disabled:opacity-50`.
- **CSS / Tailwind & Arquitectura de Layout**:
  - Reseteo correcto del cálculo flex con `min-h-0` en todos los niveles del árbol DOM.
  - Capas de superposición ordenadas (`z-50` backdrop/modal, `z-10` footer sticky y thead/tfoot).
  - Fondo semitransparente con `backdrop-blur-sm` (95% opacidad en modo claro y oscuro) evitando que el texto inferior se solape visualmente con los botones del footer al hacer scroll.
- **Tipado TypeScript**:
  - `tsc --noEmit` ejecutado sin errores (0 errores de tipado en todo el frontend).
- **Accesibilidad (WCAG 2.1 AA)**:
  - Touch targets conformes (>= 44x44px en botones "Cancelar" y "Guardar" mediante padding `py-2.5` y `px-5`/`px-6`).
  - Anillos de foco visibles (`focus:ring-2 focus:ring-primary/40` y `focus:ring-slate-400/40 outline-none`).
  - Atributos `aria-label` descriptivos en botones iconográficos y semántica estructurada de formulario.

---

## 4. Evidencia de Verificación Técnica

- **Pruebas Automatizadas de Regresión**:
  - `node frontend/src/__tests__/producto_modal_redesign.test.mjs` -> **12/12 PASS** (11.2 ms).
  - `node frontend/src/__tests__/cliente_devfix.test.mjs` -> **7/7 PASS** (69.8 ms).
  - Total: **19/19 tests en verde**.
- **Compilación de Tipos TypeScript**:
  - `cd frontend; npx tsc --noEmit` -> **Exit Code 0 (0 errores)**.
- **QA Certification**:
  - Certificación previa emitida como **APROBADO** por `qa-engineer` en `[[QA - devfix-modal-corte-vertical]]`.

---

## 5. Veredicto Final

# **LISTO PARA MERGE (APROBADO)**
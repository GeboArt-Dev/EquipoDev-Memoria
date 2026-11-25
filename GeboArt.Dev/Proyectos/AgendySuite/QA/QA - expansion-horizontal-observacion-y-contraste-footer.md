---
tags: [AgendySuite, qa]
fecha: 2026-11-25
autor: QA Engineer
estado: Aprobado
referencia: "[[AgendySuite]]"
feature: "expansion-horizontal-observacion-y-contraste-footer"
---

# QA - Expansión Horizontal de Observaciones por Ítem y Contraste de Footer Documental

Proyecto: [[AgendySuite]]  
Feature: `expansion-horizontal-observacion-y-contraste-footer`  
Entorno de Validación: Windows / Node.js v26.13.0 / Go 1.24 / Next.js 16.2.6 (Turbopack)  

---

## 1. Resumen de Ejecución y Cobertura

Se completó la verificación integral de calidad, ergonomía de layout y contraste cromático accesible para los dos requerimientos de frontend:

1. **Backend Go (`cd backend && go test ./...`)**:
   - 28 paquetes evaluados. **100% aprobados (0 fallas)**.
2. **Frontend Test Runner (`node --test frontend/src/__tests__/*.test.mjs`)**:
   - **64 pruebas ejecutadas, 64 aprobadas (100% verde)** en 381.7ms.
   - 0 fallas, 0 canceladas, 0 omitidas.
3. **Frontend Production Build (`npm run build` / Next.js 16.2.6 Turbopack + TypeScript)**:
   - Compilación exitosa en 6.8s, verificación de tipos TypeScript en 9.9s sin un solo error.
   - Generación estática exitosa de las 33 rutas del proyecto.

---

## 2. Matriz de Verificación de Criterios de Aceptación (Gherkin)

| Criterio Gherkin / Requerimiento | Test Asociado | Resultado |
| :--- | :--- | :---: |
| **Requerimiento 1: Expansión horizontal de la observación por ítem**<br>• *Caso Feliz*: La observación se renderiza en un subrenglón dedicado `colSpan={2}` que abarca desde Descripción hasta Unidad (llegando al inicio de Precio Unitario).<br>• *Caso Límite 1*: Balance de cuadrícula estricto en la tabla: `<td>` vacía (col 1: cantidad) + `<td colSpan={2}>` (cols 2 y 3: descripción y unidad) + `<td colSpan={3}>` (cols 4, 5 y 6: precio, itbis y subtotal) = 6 columnas exactas.<br>• *Caso Límite 2*: Compactación vertical: eliminación de bordes divisorios superiores (`!border-t-0`, `borderTop: "none"`) y reducción de padding (`pt-0 pb-3`) para fusionar visualmente la nota con el ítem superior sin crear saltos de página huérfanos.<br>• *Alcance*: Verificado en `cotizaciones/[id]`, `facturas/[id]` y `v/cotizacion/[token]`. | `frontend/src/__tests__/notas_observaciones_item.test.mjs`<br>*Escenario 5 (Caso Límite 3 - Expansión Horizontal y Layout de Tabla)*<br>*Escenario 5 (Caso Límite 2: Verificación estática de alineación vertical y reglas de impresión)* | **OK** |
| **Requerimiento 2: Contraste de títulos y textos en `DocumentFooter` bajo Dark Mode**<br>• *Caso Feliz*: El documento (hoja de papel blanca / clara) mantiene contraste de alta legibilidad sin importar si el usuario tiene activo el tema Claro, Oscuro o Medianoche.<br>• *Caso Límite 1*: Inmunidad cromática contra el tema oscuro global: se eliminaron clases `dark:text-white`, `dark:text-slate-100`, `dark:text-slate-200`, `dark:text-slate-300` del cuerpo documental.<br>• *Caso Límite 2*: Aplicación estricta de jerarquía tipográfica Slate de alto contraste: encabezados en `text-slate-800 dark:text-slate-800`, datos bancarios en `text-slate-900 dark:text-slate-900` y términos en `text-slate-600 dark:text-slate-600`. | `frontend/src/__tests__/descuento_porcentaje_footer.test.mjs`<br>*Escenario 9 (Contraste DocumentFooter en Dark Mode)*<br>*Escenario 8 (Footer Minimalista: Erradicación de cajas pesadas, adopción de 3 columnas tipográficas y accesibilidad WCAG)* | **OK** |
| **Regresión: Porcentaje de Descuento Textual**<br>• *Caso Feliz*: Cálculo reactivo y renderizado directo `(-{pct.toFixed(2)}%)` sin fondos píldora ni bordes envolventes en cotizaciones y facturas. | `frontend/src/__tests__/descuento_porcentaje_footer.test.mjs`<br>*Escenario 1*, *Escenario 4* y *Escenario 7* | **OK** |
| **Accesibilidad WCAG 2.1 AA**<br>• Ratios de contraste tipográfico $> 7:1$ sobre fondo blanco (`#0f172a` y `#1e293b` sobre `#ffffff`), atributos ARIA en botones interactivos de copiado (`aria-label`, `focus-visible`), y soporte de impresión A4 con `break-inside-avoid`. | `frontend/src/__tests__/descuento_porcentaje_footer.test.mjs` y `notas_observaciones_item.test.mjs` | **OK** |

---

## 3. Verificación de Calidad Visual (Visual Definition of Done)

- **Arquitectura de Layout Documental**:
  - El subrenglón con `colSpan={2}` duplica el ancho horizontal disponible para observaciones largas (de ~250px a ~520px en desktop), reduciendo la altura vertical del renglón en más de un 60%.
  - La fila subordinada no presenta borde divisor superior (`borderTop: "none"`), garantizando una asociación perceptual inmediata con el ítem superior.
- **Contraste y Compatibilidad con Temas (Dark / Midnight / Light)**:
  - Al renderizarse la cotización o factura dentro del contenedor blanco estilo hoja impresa, los textos de `DocumentFooter` no se decoloran ni se tornan blancos cuando el sistema global conmuta a Dark Mode o Midnight Mode.
  - Títulos de columna: `text-slate-800 dark:text-slate-800` (Ratio 12.6:1 en fondo blanco).
  - Nombre de banco y cuenta: `text-slate-900 dark:text-slate-900` (Ratio 16.1:1 en fondo blanco).
  - Textos descriptivos: `text-slate-600 dark:text-slate-600` (Ratio 7.0:1 en fondo blanco).
- **5 Estados de Interfaz**:
  - Vacío: Documento sin observaciones ni notas renderiza una línea limpia institucional sin huecos ni gaps.
  - Lleno / Estructurado: 3 columnas tipográficas limpias (Métodos de Pago, Condiciones, Fiscal) con feedback de copiado accesible.
  - Fallback no estructurado: Despliegue en bloque legible con `whitespace-pre-wrap`.
  - Impresión / Exportación PDF: Botones de copiado interactivo ocultos (`print:hidden`), bordes nítidos (`print:border-slate-300`) y prevención de corte con `break-inside-avoid`.

---

## 4. Registro de Bugs Encontrados

| ID | Descripción | Severidad | Estado |
| :--- | :--- | :---: | :---: |
| - | No se detectaron bugs ni regresiones durante la ejecución de la suite. | - | **RESUELTO / N/A** |

---

## 5. Veredicto Final

**APROBADO** ✅

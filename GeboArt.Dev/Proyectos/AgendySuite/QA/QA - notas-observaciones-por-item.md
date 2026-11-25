---
tags: [AgendySuite, qa]
fecha: 2026-11-24
autor: QA Engineer
estado: completado
referencia: "[[AgendySuite]]"
spec_origen: "[[Spec - notas-observaciones-por-item]]"
adr_origen: "[[ADR 009 - notas-observaciones-por-item]]"
ux_origen: "[[UX - notas-observaciones-por-item]]"
---

# QA - Notas u Observaciones por Ítem en Cotizaciones y Facturas

Proyecto: [[AgendySuite]]  
Feature: `notas-observaciones-por-item`  
Entorno de Validación: Local / Windows / Node.js v20 / Go 1.24 / Next.js 16.2.6 (Turbopack)  

---

## 1. Resumen de Ejecución y Cobertura

Se ejecutó la suite completa de pruebas automatizadas, pruebas de integración estática y compilación de producción en ambos extremos (`backend/` y `frontend/`), certificando la implementación integral del campo de notas por renglón/ítem en cotizaciones y facturas.

- **Backend Test Runner (`go test -count=1 ./...`)**:
  - `github.com/geboart/agendysuite-backend/cmd/api`: PASS (0.942s)
  - `github.com/geboart/agendysuite-backend/config`: PASS (0.165s)
  - `github.com/geboart/agendysuite-backend/internal/backup`: PASS (0.556s)
  - `github.com/geboart/agendysuite-backend/internal/dgii`: PASS (0.618s)
  - `github.com/geboart/agendysuite-backend/internal/handlers`: PASS (0.195s)
  - `github.com/geboart/agendysuite-backend/internal/middleware`: PASS (0.608s)
  - `github.com/geboart/agendysuite-backend/internal/repository`: PASS (0.127s)
  - `github.com/geboart/agendysuite-backend/internal/services`: PASS (0.150s)
  - `github.com/geboart/agendysuite-backend/pkg/cache`: PASS (0.393s)
  - `github.com/geboart/agendysuite-backend/pkg/crypto`: PASS (0.385s)
  - **Resultado Backend:** 10 paquetes evaluados, 100% PASS, 0 fallas.
- **Frontend Test Runner (`node --test frontend/src/__tests__/*.test.mjs`)**:
  - 52 pruebas ejecutadas, 52 aprobadas (100% pass), 0 fallas, 0 canceladas, 0 omitidas (152.47ms).
  - Incluye suite específica de 14 pruebas de alto impacto para `notas-observaciones-por-item`.
- **Compilación de Producción Frontend (`npm run build` / Next.js 16 Turbopack + TypeScript)**:
  - Compilación exitosa (`next build` exited with code 0).
  - Verificación estricta de TypeScript: 0 errores de compilación de tipos.
  - 33 rutas estáticas y dinámicas optimizadas limpiamente.
- **Auditoría Baseline y Legacy Scan (`npx modern-web-guidance@latest legacy-scan .`)**:
  - 0 incidencias en los componentes y páginas modificados para la feature.
  - Primitivas estándar web nativas confirmadas (`<textarea maxLength={500}>`, estado controlado, micro-animaciones Tailwind nativas).

---

## 2. Matriz de Verificación de Criterios de Aceptación (Gherkin)

| Criterio Gherkin / Requerimiento | Test Asociado | Resultado |
| :--- | :--- | :---: |
| **Escenario 1: Ingreso y persistencia de nota por ítem en Cotización**<br>• *Caso Feliz*: Diligenciamiento de texto explicativo ("Incluye 3 meses de soporte preventivo") y persistencia íntegra en state y payload.<br>• *Caso Límite 1*: Límite estricto de 500 caracteres (bloqueo / truncamiento seguro en backend y frontend).<br>• *Caso Límite 2*: Preservación de saltos de línea y caracteres especiales sin corrupción. | `frontend/src/__tests__/notas_observaciones_item.test.mjs`<br>*Escenario 1 (Caso Feliz)*<br>*Escenario 1 (Caso Límite 1)*<br>*Escenario 1 (Caso Límite 2)*<br>`backend/internal/repository/item_nota_test.go`<br>*TestSanitizeDetalleNota* | **OK** |
| **Escenario 2: Omisión opcional de la nota en ítem**<br>• *Caso Feliz*: Renglón estándar con nota vacía guardado con cadena vacía sin errores de validación.<br>• *Caso Límite 1*: Nota de solo espacios en blanco sanitizada a vacío.<br>• *Caso Límite 2*: Retrocompatibilidad con documentos y renglones históricos (`nota: null` o `undefined`). | `frontend/src/__tests__/notas_observaciones_item.test.mjs`<br>*Escenario 2 (Caso Feliz)*<br>*Escenario 2 (Caso Límite 1)*<br>*Escenario 2 (Caso Límite 2 - Retrocompatibilidad)*<br>`backend/internal/repository/item_nota_test.go`<br>*TestCotizacionDetalleJSONSerialization/empty nota unmarshals cleanly* | **OK** |
| **Escenario 3: Conversión de Cotización a Factura preservando notas de ítem**<br>• *Caso Feliz*: Traslado del 100% de las notas al pulsar "Convertir a Factura" (`/facturas/nueva?cotizacion_id=...`).<br>• *Caso Límite 1*: Manejo de ítems mixtos (apertura selectiva de `nota_abierta: true` solo para renglones que poseen notas reales). | `frontend/src/__tests__/notas_observaciones_item.test.mjs`<br>*Escenario 3 (Caso Feliz)*<br>*Escenario 3 (Caso Límite 1)*<br>`backend/internal/repository/item_nota_test.go`<br>*TestFacturaDetalleJSONSerialization/preserves nota integrity when converting* | **OK** |
| **Escenario 4: Duplicación de ítem preservando la nota**<br>• *Caso Feliz*: El botón de duplicar clona cantidad, descripción, unidad, precio, descuento y la nota íntegra con estado expandido.<br>• *Caso Límite 1*: Duplicar ítem sin nota clona el estado colapsado y nota vacía sin introducir `undefined`. | `frontend/src/__tests__/notas_observaciones_item.test.mjs`<br>*Escenario 4 (Caso Feliz)*<br>*Escenario 4 (Caso Límite 1)* | **OK** |
| **Escenario 5: Renderizado en vista previa, PDF y vista pública de Cotización y Factura**<br>• *Caso Feliz*: Renderizado subordinado debajo del título con tipografía secundaria (`text-xs italic text-slate-500` / `print:text-[11px] print:text-slate-600`).<br>• *Caso Límite 1 (Zero Gap)*: Cero espacios residuales, paddings o márgenes en ítems sin nota.<br>• *Caso Límite 2*: Celdas adyacentes (`cant`, `unidad`, `precio`, `subtotal`) con `align-top` estricto para evitar descuadre numérico. | `frontend/src/__tests__/notas_observaciones_item.test.mjs`<br>*Escenario 5 (Caso Feliz)*<br>*Escenario 5 (Caso Límite 1 - Zero Gap)*<br>*Escenario 5 (Caso Límite 2)*<br>Verificación estática en `[id]/page.tsx` y `v/cotizacion/[token]/page.tsx` | **OK** |
| **Escenario 6: Compatibilidad con facturación electrónica e-CF DGII**<br>• *Caso Feliz & Límite*: Aislamiento tributario absoluto: el struct fiscal `Item` e-CF no contiene campo nota ni inyecta nodos no estándar en la especificación XML normativa. | `frontend/src/__tests__/notas_observaciones_item.test.mjs`<br>*Escenario 6 (Caso Feliz & Límite)*<br>`backend/internal/repository/item_nota_test.go`<br>*TestDGIIECFDetalleIsolation* | **OK** |
| **Accesibilidad WCAG 2.1 AA**<br>Atributos ARIA `aria-label`, `aria-expanded`, `aria-controls`, contraste cromático $> 4.5:1$ y navegación accesible por teclado. | `frontend/src/__tests__/notas_observaciones_item.test.mjs`<br>*Accesibilidad WCAG 2.1 AA: Verificación de atributos ARIA y controles en formularios* | **OK** |

---

## 3. Verificación de Calidad Visual (Visual Definition of Done)

1. **Arquitectura de Layout y Composición de Tablas**:
   - En formularios de edición (`cotizaciones/nueva`, `cotizaciones/editar/[id]`, `facturas/nueva`, `facturas/editar/[id]`): la celda de descripción alberga el botón sutil colapsado `+ Agregar nota / observación`, expandiéndose suavemente con animación Tailwind nativa (`animate-in fade-in slide-in-from-top-1 duration-150`) sin agregar columnas adicionales fijas que fuercen scroll horizontal innecesario.
   - En todas las tablas de formulario y lectura, las celdas adyacentes (`Cant.`, `Unidad`, `Precio`, `ITBIS`, `Desc.`, `Subtotal`) implementan `align-top`, manteniendo los números anclados en la parte superior sin sufrir desalineaciones verticales cuando la nota multilínea expande la altura de la fila.
2. **Iconografía Vectorial Coherente**:
   - Uso de Lucide React: `FileText` (para disparador de nota), `Trash2` (para remoción de nota), `Copy` (para duplicación de ítem).
3. **Control de Entrada y Contador de Caracteres**:
   - Textarea compacto con límite estricto `maxLength={500}`.
   - Contador visual dinámico con semántica cromática:
     - Normal ($0 - 449$ caracteres): `text-slate-400 dark:text-slate-500`
     - Advertencia ($450 - 499$ caracteres): `text-amber-500 font-semibold`
     - Límite ($500$ caracteres): `text-red-500 font-bold`
4. **Cinco Estados de Interfaz Validados**:
   - **Carga**: Precarga reactiva sin saltos de layout en edición y conversión `cotizacion_id`.
   - **Vacío (Zero Gap)**: Si el ítem no tiene nota (`!det.nota || det.nota.trim().length === 0`), no se renderiza ningún nodo `<p>` ni margen residual. La altura del renglón permanece idéntica a la tradicional.
   - **Error / Validación**: Restricción inmediata a 500 caracteres, impidiendo desbordamientos.
   - **Éxito**: Persistencia íntegra y renderizado con estilo subordinado (`text-xs italic text-slate-500` en pantalla y `print:text-[11px] print:text-slate-600` en impresión A4).
   - **Deshabilitado**: Estados deshabilitados en botones de acción cuando el documento está cerrado o facturado.
5. **Compatibilidad de Impresión y Exportación PDF A4 (`html-to-image` + `jspdf`)**:
   - Clases `break-words` y `whitespace-pre-wrap` para evitar desbordamientos sobre la columna de "Unidad".
   - Ausencia de filtros CSS pesados (`box-shadow`, `backdrop-filter`) en el contenedor de notas que pudieran distorsionar la rasterización en canvas.
6. **Accesibilidad (WCAG 2.1 AA)**:
   - Semántica ARIA completa: `aria-expanded="false|true"`, `aria-controls="item-nota-container-{idx}"`, `aria-label="Nota u observación para ítem {idx + 1}"`.
   - Contraste superior a 4.5:1 en todos los estados.

---

## 4. Bugs Encontrados

Durante la auditoría y ejecución de pruebas no se detectaron defectos bloqueantes ni regresiones en la base de código. Se identificó y resolvió de inmediato una discrepancia de aserción en el orden sintáctico de utilidades CSS en la suite de pruebas estáticas, quedando 100% solventada y aprobada.

---

## 5. Veredicto Final

# **APROBADO**

La feature cumple con el 100% de los criterios de aceptación de la Spec, las decisiones de persistencia y bootstrap del ADR 009, las directrices ergonómicas de UX y los estándares de calidad y accesibilidad de AgendySuite.

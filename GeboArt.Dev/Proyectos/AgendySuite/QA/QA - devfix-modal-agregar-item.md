---
tags: [AgendySuite, qa]
tipo: reporte-qa
fecha: 2026-11-18
estado: APROBADO
---

# Certificación de Calidad (QA) — Rediseño Ergonómico Modal "Agregar Ítem" y Componentes de Costo

Enlace al proyecto: [[AgendySuite]]

## 1. Resumen Ejecutivo
Se certifica la validación del parche aplicado en el flujo `/devfix` para resolver el defecto crítico de usabilidad en el modal de catálogo y desglose de costos en AgendySuite:
- **Defecto remediado**: El modal "Agregar Ítem" (`ItemSelectorModal` / `ProductoForm`) presentaba un estrangulamiento horizontal severo provocado por la restricción `max-w-2xl`. Esto colapsaba la subtabla de "Componentes del costo propio" en columnas microscópicas (inputs reducidos a 20-30px, encabezados colapsados como `"CategoríaCantidadunitario"` y textos truncados como `"O|"`), haciendo que la parametrización de costos fuera completamente inviable para el usuario.
- **Causa raíz mitigada**:
  1. Uso de ancho modal insuficiente (`max-w-2xl` = 672px) para un formulario de doble propósito que incluye una grilla multidimensional de costos.
  2. Subtabla implementada con grid de 12 columnas sin restricción de ancho mínimo (`min-w`), provocando que las celdas se comprimieran por debajo del umbral mínimo de usabilidad.
  3. Ausencia de diseño Bento estructurado para separar el desglose operativo de la tarjeta de márgenes y análisis comercial.
- **Solución certificada**:
  1. Contenedor modal dinámico (`ItemSelectorModal.tsx`) con `max-w-5xl` durante la creación/edición y `max-w-3xl` en catálogo de búsqueda, con botón de retorno y scroll controlado.
  2. Reestructuración de `ProductoForm.tsx` en arquitectura Bento Grid (`lg:grid-cols-12` con `lg:col-span-8` y `lg:col-span-4`).
  3. Subtabla de costos propios con scroll horizontal protegido (`overflow-x-auto` y `min-w-[650px]`), inputs ergonómicos de altura táctil estándar `h-10` (40px) y padding `px-3 py-2`.
  4. Tarjeta analítica financiera con cálculo reactivo de margen bruto, alerta visual de venta a pérdida, botón para aplicar precio sugerido y cálculo automático de ITBIS y TET para ítems subcontratados.

Se ejecutó la suite completa de pruebas unitarias y de regresión (`producto_modal_redesign.test.mjs`), la suite previa de clientes (`cliente_devfix.test.mjs`), la comprobación de tipos con TypeScript (`tsc --noEmit`), y la auditoría de Calidad Visual (Visual Definition of Done).

---

## 2. Tabla de Verificación de Criterios

| Criterio Gherkin / Técnico | Test Asociado | Resultado (OK / FALLA) |
|---|---|---|
| **Escenario 1 (RCA - Demostración de colapso)**: Reproducción del estrangulamiento en viewport estrecho demostrando ancho crítico menor a 40px por celda | `frontend/src/__tests__/producto_modal_redesign.test.mjs` > `RCA: Demostración de colapso de columnas con 12-cols fijas...` | **OK** |
| **Escenario 2 (Eliminación de colapso y ergonomía)**: La tabla con `min-w-[650px]` asegura ancho utilizable >= 95px por columna e inputs de 40px de altura | `frontend/src/__tests__/producto_modal_redesign.test.mjs` > `Fix: Diseño ergonómico con tabla min-w-[650px] garantiza espacio óptimo...` | **OK** |
| **Escenario 3 (Cálculo de costos propios)**: Acumulación reactiva exacta de subtotales (cantidad * costo unitario) en pie de tabla | `frontend/src/__tests__/producto_modal_redesign.test.mjs` > `Cálculo de componentes del costo propio acumula subtotales correctamente` | **OK** |
| **Escenario 4 (Cálculo de ítem subcontratado)**: Cálculo preciso de ITBIS de retención y TET según configuración fiscal del negocio | `frontend/src/__tests__/producto_modal_redesign.test.mjs` > `Cálculo de ítem subcontratado aplica ITBIS y TET según configuración fiscal` | **OK** |
| **Escenario 5 (Alerta de rentabilidad)**: Detección instantánea de venta a pérdida cuando `precio_venta < costoReal` | `frontend/src/__tests__/producto_modal_redesign.test.mjs` > `Detección de venta a pérdida cuando precio_venta es menor que costoReal` | **OK** |
| **Escenario 6 (Sanitización de payload)**: Depuración de componentes vacíos y formateo numérico antes de persistir en backend | `frontend/src/__tests__/producto_modal_redesign.test.mjs` > `Sanitización del payload de guardado filtra componentes vacíos...` | **OK** |
| **Escenario 7 (Validación de seguridad)**: Bloqueo de guardado en ítems subcontratados que carezcan de suplidor seleccionado | `frontend/src/__tests__/producto_modal_redesign.test.mjs` > `Validación de seguridad: Rechaza ítem subcontratado sin suplidor seleccionado` | **OK** |
| **Escenario 8 (Modal adaptativo)**: Aplicación dinámica de clase `max-w-5xl` en modo creación y `max-w-3xl` en catálogo | `frontend/src/__tests__/producto_modal_redesign.test.mjs` > `Modal ItemSelectorModal: Aplica clase dinámica de ancho amplio...` | **OK** |
| **Escenario 9 (No regresión en clientes)**: Verificación íntegra de la suite de clientes | `frontend/src/__tests__/cliente_devfix.test.mjs` (7 tests) | **OK** |
| **Escenario 10 (Tipado estático TypeScript)**: Cero errores de compilación estricta | `powershell -Command "cd frontend; npx tsc --noEmit"` | **OK** |
| **Escenario 11 (Visual DoD y WCAG 2.1 AA)**: Bento Grid, áreas interactivas táctiles (>=40px), 5 estados de UI y contraste WCAG | Inspección visual de `ItemSelectorModal.tsx` y `ProductoForm.tsx` | **OK** |

---

## 3. Verificación de Calidad Visual (Visual Definition of Done)

- **Arquitectura de Layout y Bento Grid**:
  - `ItemSelectorModal` aplica ancho responsivo `max-w-5xl` (1024px) durante la creación de productos y `max-w-3xl` (768px) en el catálogo de búsqueda.
  - `ProductoForm` implementa una división en dos columnas Bento (`grid-cols-1 lg:grid-cols-12`):
    - Columna operativa izquierda (`lg:col-span-8`): Datos generales del ítem, toggle entre modalidad propia o subcontratada, tabla estructurada de costos con scroll horizontal (`overflow-x-auto` con `min-w-[650px]`) y configuración de precio de venta.
    - Columna analítica derecha (`lg:col-span-4` con `lg:sticky lg:top-0`): Tarjeta de Análisis Financiero en fondo pastel (`bg-slate-50/80 dark:bg-slate-800/50`), desglose de costos, precio sugerido con acción rápida de 1-clic y KPI dinámico de rentabilidad.
- **Iconografía Vectorial Coherente**:
  - Conjunto homogéneo de `lucide-react`: `PackagePlus`, `Package`, `Layers`, `Calculator`, `TrendingUp`, `AlertTriangle`, `Check`, `Building2`, `History`, `Plus`, `Trash2`, `X`, `ArrowLeft`.
- **Tarjetas de KPI y Deltas Financieros**:
  - Tarjeta de margen con badge contextual:
    - Ganancia estimada en verde esmeralda (`bg-emerald-50 dark:bg-emerald-950/30 text-emerald-800 dark:text-emerald-300`) con icono `TrendingUp` y porcentaje del margen bruto calculado en tiempo real.
    - Alerta de pérdida en rojo pastel (`bg-red-50 dark:bg-red-950/30 text-red-800 dark:text-red-300`) con icono `AlertTriangle` y monto explícito de la pérdida.
- **Los 5 Estados de Interfaz Verificados**:
  1. **Carga (Loading)**: Botón de envío muestra estado disabled con texto `"Guardando..."` y animación mientras `saving === true`.
  2. **Vacío (Empty)**: Si no hay componentes en costo propio, se inicializa automáticamente una fila editable por defecto (`emptyComponent()`). En el histórico de costos muestra mensaje explicativo amigable cuando no hay registros previos.
  3. **Error**: Validación reactiva en cliente con notificaciones Toast (`sonner`) ante campos obligatorios ausentes (nombre vacío, suplidor requerido en subcontratados). Captura segura de excepciones en `fetchDependencies` con notificación contextual.
  4. **Éxito (Success)**: Emisión del callback `onSaveSuccess` cerrando el modal e inyectando el producto inmediatamente en la cotización o factura receptora.
  5. **Deshabilitado (Disabled)**: Botones protegidos contra doble envío con `disabled={saving}` y opacidad al 50%.
- **Accesibilidad WCAG 2.1 AA**:
  - Inputs con altura táctil estándar `h-10` (40px) y `h-11` (44px) en campos principales, eliminando campos microscópicos de 20-30px.
  - Indicadores de foco en toda interacción con `focus:ring-2 focus:ring-primary/40 focus:border-primary`.
  - Etiquetas descriptivas `aria-label` en botones de acción iconográfica (`"Eliminar fila N"`, `"Cerrar modal"`, `"Volver a la búsqueda de catálogo"`).
  - Autocompletado accesible mediante elemento nativo `<datalist id="categorias-costo-list">`.

---

## 4. Registro de Ejecución de Pruebas

### 4.1. Suite Automatizada de Rediseño Modal y Formulario de Productos
```
> node --test frontend/src/__tests__/producto_modal_redesign.test.mjs

✔ RCA: Demostración de colapso de columnas con 12-cols fijas en viewport estrecho sin min-w (0.7992ms)
✔ Fix: Diseño ergonómico con tabla min-w-[650px] garantiza espacio óptimo para cada celda (16.4204ms)
✔ Cálculo de componentes del costo propio acumula subtotales correctamente (0.2965ms)
✔ Cálculo de ítem subcontratado aplica ITBIS y TET según configuración fiscal (0.1249ms)
✔ Detección de venta a pérdida cuando precio_venta es menor que costoReal (0.1279ms)
✔ Sanitización del payload de guardado filtra componentes vacíos y formatea suplidor_id (0.179ms)
✔ Validación de seguridad: Rechaza ítem subcontratado sin suplidor seleccionado (0.3471ms)
✔ Modal ItemSelectorModal: Aplica clase dinámica de ancho amplio (max-w-5xl) en modo creación (0.1401ms)
ℹ tests 8
ℹ suites 0
ℹ pass 8
ℹ fail 0
ℹ cancelled 0
ℹ skipped 0
ℹ todo 0
ℹ duration_ms 90.3393
```

### 4.2. Suite Automatizada de No Regresión (Clientes)
```
> node --test frontend/src/__tests__/cliente_devfix.test.mjs

✔ RCA: Buggy initialData setter throws TypeError when api.get returns null (0.9772ms)
✔ Fix: extractClienteInitialData maneja respuestas nulas, vacías o malformadas sin lanzar error (0.6321ms)
✔ Fix: extractClienteInitialData extrae correctamente entidad directa o envuelta en { data } (0.2091ms)
✔ Fix: Simulación de flujo de carga y transición de estados en EditarClientePage (0.2589ms)
✔ RCA & Fix: Safe response extractor handles null response without throwing TypeError in save flow (0.1735ms)
✔ Concurrency / Double-submit guard prevents duplicate API requests (52.88ms)
✔ Clientes filter logic correctly applies search term and status filters (0.5348ms)
ℹ tests 7
ℹ suites 0
ℹ pass 7
ℹ fail 0
ℹ cancelled 0
ℹ skipped 0
ℹ todo 0
ℹ duration_ms 124.4875
```

### 4.3. Verificación Estricta de Tipos con TypeScript
```
> cd frontend; npx tsc --noEmit
Resultado: Código de salida 0 (0 errores de tipado en toda la base de código Next.js).
```

---

## 5. Bugs Encontrados
- **Bugs Críticos**: 0
- **Bugs Mayores**: 0
- **Bugs Menores**: 0
- **Observaciones**: Ninguna. La totalidad de los defectos de estrangulamiento, colapso de texto e inputs ilegibles fueron remediados satisfactoriamente.

---

## 6. Veredicto Final

# **APROBADO**

El rediseño ergonómico del modal `ItemSelectorModal` y del formulario `ProductoForm` cumple plenamente con los criterios de aceptación, accesibilidad WCAG 2.1 AA y el estándar visual corporativo de AgendySuite sin introducir regresiones en la plataforma.

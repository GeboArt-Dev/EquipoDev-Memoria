---
tags: [AgendySuite, ux, design-system]
fecha: 2026-11-24
autor: UX/UI Designer
estado: Aprobado para Arquitectura
feature: Notas y Observaciones por Ítem en Cotizaciones y Facturas
---

# UX Design - Notas y Observaciones por Ítem en Cotizaciones y Facturas

**Proyecto:** [[AgendySuite]]  
**Especificación de Referencia:** [[Spec - notas-observaciones-por-item]]  
**Pila UI/UX:** Next.js 14, React 18, Tailwind CSS, Lucide Icons, WCAG 2.1 AA, `html-to-image` + `jspdf`  
**Diseñador:** UX/UI Designer (Equipo-Dev)

---

## 1. Resumen Ejecutivo y Metas de Diseño

Este documento especifica la solución de diseño de interacción y experiencia de usuario (UX/UI) para la incorporación de notas y observaciones a nivel de ítem/renglón en cotizaciones y facturas dentro de AgendySuite.

### Decisiones Aprobadas por el Dueño de Producto:
1. **Formularios de Edición (Cotizaciones y Facturas):** Botón sutil desplegable `+ Agregar nota / observación` (o `+ Nota` en vista reducida) ubicado inmediatamente debajo del campo de descripción del producto/servicio. Al hacer clic, se despliega suavemente un área de texto compacta con opción para remover o descartar. **Propósito UX:** Evitar agregar columnas fijas que ensanchen artificialmente la tabla o fuercen un scroll horizontal innecesario.
2. **Límite de Longitud y Control de Entrada:** Hasta **500 caracteres** de texto plano limpio, acompañado de un contador visual discreto de caracteres para asegurar síntesis y legibilidad en comprobantes comerciales y fiscales.
3. **Notas de Crédito / Débito (e-CF 34/33):** No se requiere arrastrar notas del ítem en modificaciones contables o globales; el diseño prioriza la claridad en cotizaciones y facturas comerciales/fiscales.
4. **Visualización, Enlaces Públicos e Impresión PDF A4:** Renderizado subordinado y natural inmediatamente debajo del título/descripción del ítem, utilizando tipografía secundaria más suave (itálica, menor escala tipográfica y tono contrastado). Cuando un ítem no posee nota, la altura del renglón es estrictamente mínima y sin espacio residual.

---

## 2. Arquitectura de Interacción y Flujos de Usuario

### 2.1. Flujo de Vida del Renglón con Nota

```mermaid
flowchart TD
    A[Usuario añade o visualiza un ítem en la tabla] --> B{¿El ítem ya tiene nota?}
    B -->|No| C[Muestra botón sutil: + Agregar nota / observación]
    B -->|Sí / Precargada| D[Muestra Textarea expandido con nota + Contador + Botón Remover]
    
    C -->|Click en + Agregar nota| E[Animación de despliegue suave & Auto-focus en Textarea]
    E --> F[Usuario escribe especificación: ej. Garantía 1 año, Serial X]
    F --> G[Contador dinámico: N / 500 caracteres]
    
    F -->|Decide cancelar / borrar| H[Click en Remover o Vaciar campo]
    H --> C
    
    F -->|Guarda o Duplica ítem| I[Persistencia en state: det.nota]
    I -->|Acción: Duplicar ítem| J[Clona renglón incluyendo su nota íntegra]
    I -->|Conversión Cotización ➔ Factura| K[Precarga en Factura con el 100% de las notas intactas]
```

### 2.2. Diagrama de Transición de Estados UI en la Celda de Descripción

```mermaid
stateDiagram-v2
    [*] --> Vacio: Renglón inicial sin nota
    Vacio --> Desplegando: Click en "+ Agregar nota"
    Desplegando --> EditandoConFoco: Focus en textarea (expandido)
    EditandoConFoco --> EditandoConFoco: Digitando (0 a 500 chars)
    EditandoConFoco --> AlertaLimite: 450 a 500 chars (contador ámbar/rojo)
    EditandoConFoco --> Vacio: Click en "Remover nota" o borrado completo
    AlertaLimite --> Vacio: Click en "Remover nota"
    EditandoConFoco --> Guardado: OnBlur / Submit del formulario
    Guardado --> [*]
```

---

## 3. Especificación Detallada de Componentes UI

### 3.1. Anatomía de la Celda en Modo Formulario (Creación y Edición)

La columna "Descripción" posee un ancho flexible (`w-full`) para absorber naturalmente el contenido sin romper la alineación de las columnas numéricas (`Cant.`, `Unidad`, `Precio`, `ITBIS`, `Desc.`, `Subtotal`, `Acciones`).

```
+----------------------------------------------------------------------------------------------------+
| Celda Descripción: <td className="p-2 align-top">                                                 |
|                                                                                                    |
| [ Input Principal: Descripción del producto o servicio...                                        ] |
|                                                                                                    |
|   ┌── ESTADO 1: Sin Nota ────────────────────────────────────────────────────────────────────────┐  |
|   │ 📄 + Agregar nota / observación                                                              │  |
|   └──────────────────────────────────────────────────────────────────────────────────────────────┘  |
|                                                                                                    |
|   ┌── ESTADO 2: Con Nota (Desplegado) ───────────────────────────────────────────────────────────┐  |
|   │ ┌──────────────────────────────────────────────────────────────────────────────────────────┐ │  |
|   │ │ Textarea compacto: "Incluye 3 meses de soporte preventivo y sustitución de filtros."   │ │  |
|   │ └──────────────────────────────────────────────────────────────────────────────────────────┘ │  |
|   │  [🗑️ Remover nota]                                                            [ 68/500 chars ]│  |
|   └──────────────────────────────────────────────────────────────────────────────────────────────┘  |
+----------------------------------------------------------------------------------------------------+
```

#### Regla de Alineación Vertical:
- **`align-top` obligatorio en todas las celdas `<td>` de la fila:** Al expandirse la celda de descripción por una nota multilínea, los inputs de cantidad, unidad, precio y subtotal se mantienen anclados en la parte superior, conservando una cuadrícula impecable y ordenada.

---

### 3.2. Implementación de Referencia en Tailwind CSS / JSX

#### A. Estado Colapsado (Botón Sutil):
```tsx
{!item.nota_abierta && !item.nota && (
  <button
    type="button"
    onClick={() => handleAbrirNota(idx)}
    className="group inline-flex items-center gap-1.5 text-xs font-medium text-slate-500 hover:text-primary dark:text-slate-400 dark:hover:text-primary mt-1.5 transition-colors focus:outline-none focus-visible:ring-2 focus-visible:ring-primary/40 rounded px-1 -ml-1"
    aria-expanded="false"
    aria-controls={`item-nota-container-${idx}`}
  >
    <FileText className="w-3.5 h-3.5 text-slate-400 group-hover:text-primary transition-colors" />
    <span>+ Agregar nota / observación</span>
  </button>
)}
```

#### B. Estado Expandido (Área de Texto y Herramientas):
```tsx
{(item.nota_abierta || (item.nota && item.nota.length > 0)) && (
  <div 
    id={`item-nota-container-${idx}`}
    className="mt-2 p-2 rounded-xl bg-slate-50/80 dark:bg-slate-900/60 border border-slate-200/80 dark:border-slate-700/80 space-y-1.5 animate-in fade-in slide-in-from-top-1 duration-150"
  >
    <div className="relative">
      <textarea
        value={item.nota || ""}
        onChange={(e) => handleNotaChange(idx, e.target.value)}
        maxLength={500}
        rows={2}
        placeholder="Aclaración, garantía, alcance técnico, lote o serie..."
        className="w-full px-2.5 py-1.5 text-xs text-slate-800 dark:text-slate-200 bg-white dark:bg-slate-900 rounded-lg border border-slate-200 dark:border-slate-700 focus:border-primary focus:ring-1 focus:ring-primary/30 outline-none resize-none transition-all placeholder:text-slate-400 leading-relaxed font-normal"
        aria-label={`Nota u observación para ítem ${idx + 1}`}
      />
    </div>

    <div className="flex items-center justify-between px-0.5 text-[11px]">
      <button
        type="button"
        onClick={() => handleRemoverNota(idx)}
        className="inline-flex items-center gap-1 text-slate-400 hover:text-red-500 dark:text-slate-500 dark:hover:text-red-400 transition-colors font-medium focus:outline-none focus-visible:ring-1 focus-visible:ring-red-400 rounded px-1 -ml-1"
        title="Eliminar esta nota"
      >
        <Trash2 className="w-3 h-3" />
        <span>Remover nota</span>
      </button>

      <span 
        className={`font-mono text-[10px] ${
          (item.nota?.length || 0) >= 500 
            ? "text-red-500 font-bold" 
            : (item.nota?.length || 0) >= 450 
              ? "text-amber-500 font-semibold" 
              : "text-slate-400 dark:text-slate-500"
        }`}
      >
        {item.nota?.length || 0}/500
      </span>
    </div>
  </div>
)}
```

---

## 4. Visualización en Salidas de Documento (Pantalla, Impresión y PDF A4)

### 4.1. Filosofía de Renderizado Subordinado
En las vistas de lectura y exportación (`cotizaciones/[id]`, `facturas/[id]`, y la vista pública `v/cotizacion/[token]`):
- **Cero Distorsión:** El título del ítem permanece en peso visual primario (`font-medium text-slate-800` o `font-semibold text-slate-900`).
- **Jerarquía Secundaria:** La nota aparece en una línea inmediata inferior, tipografía un escalón menor (`text-xs` o `print:text-[11px]`), color contrastado más suave (`text-slate-500` / `print:text-slate-600`) y estilo cursivo (`italic`).
- **Respeto de Párrafos:** `whitespace-pre-wrap` para conservar saltos de línea intencionados sin desbordar el contenedor.
- **Cero Espacio Residual (Zero Gap):** Si `det.nota` es `null`, `undefined` o cadena vacía tras `.trim()`, el bloque `<p>` no se renderiza en absoluto, garantizando que los renglones sin nota ocupen exactamente la misma altura compacta tradicional.

### 4.2. Código JSX para Tablas de Vista Previa y PDF A4

```tsx
<tr key={i} className="hover:bg-slate-50/50 transition-colors">
  <td className="py-3 px-5 text-center font-medium align-top">{det.cantidad}</td>
  <td className="py-3 px-5 align-top">
    <div className="font-medium text-slate-900 dark:text-white leading-snug">
      {det.descripcion}
    </div>
    {det.nota && det.nota.trim().length > 0 && (
      <p className="mt-1 text-xs text-slate-500 dark:text-slate-400 italic whitespace-pre-wrap leading-relaxed print:text-slate-600 print:text-[11px] print:leading-normal">
        {det.nota.trim()}
      </p>
    )}
  </td>
  <td className="py-3 px-5 text-slate-400 align-top">{det.unidad}</td>
  <td className="py-3 px-5 text-right font-medium align-top">{formatMoney(det.precio_unitario)}</td>
  <td className="py-3 px-5 text-right font-medium text-slate-500 align-top">{formatMoney(det.monto_itbis)}</td>
  <td className="py-3 px-5 text-right font-bold text-slate-900 dark:text-white align-top">{formatMoney(det.subtotal)}</td>
</tr>
```

### 4.3. Compatibilidad con `html-to-image` y `jsPDF`
- **Sin Sombras ni Filtros Extra:** En el contenedor `#pdf-content`, se evita el uso de propiedades CSS como `box-shadow` o `backdrop-filter` dentro de la nota para prevenir artefactos gráficos durante la rasterización canvas.
- **Quiebre de Línea Seguro:** La clase `break-words` impide que una palabra o código alfanumérico largo (e.g. número de serial `SN-9874839201948301928301923`) sobrescriba la columna adyacente de "Unidad".
- **Comportamiento en Impresión de Navegador (`@media print`):** La tipografía secundaria se ajusta a `11px` con contraste 100% legible sobre fondo blanco.

---

## 5. Accesibilidad (WCAG 2.1 AA)

| Elemento | Criterio WCAG | Implementación |
| :--- | :--- | :--- |
| **Ratio de Contraste** | 1.4.3 Contraste mínimo (4.5:1) | Botón `+ Agregar nota`: `text-slate-500` sobre blanco (4.8:1) y `text-primary` en hover (>5:1). Texto de nota: `text-slate-800` (12.6:1). |
| **Navegación por Teclado** | 2.1.1 Acceso por teclado | Toda la interacción es ejecutable mediante `Tab`, `Shift+Tab`, `Space/Enter` (para activar) y `Escape` (para cancelar si el campo está vacío). |
| **Áreas de Toque Táctil** | 2.5.5 Tamaño del objetivo | En dispositivos táctiles, el botón de agregar nota incluye padding invisible táctil (`min-h-[32px]`) para pulsación cómoda. |
| **Semántica ARIA** | 4.1.2 Nombre, función y valor | `aria-expanded="false|true"`, `aria-controls="item-nota-container-idx"` y `aria-label="Nota u observación para ítem N"`. |
| **Anuncio a Lectores de Pantalla** | 1.3.1 Información y relaciones | El contador de caracteres no interrumpe el habla (`aria-live="off"` o solo visual), pero el campo indica claramente su límite mediante `maxLength={500}`. |

---

## 6. Comportamiento en Conversión y Duplicación

### 6.1. Duplicación de Renglón (Botón `Copy`)
Cuando el usuario pulsa el botón "Duplicar ítem":
```tsx
const newDetalles = [...detalles];
newDetalles.splice(idx + 1, 0, { 
  ...detalles[idx],
  // Garantiza que la nota se clone exactamente
  nota: detalles[idx].nota || "",
  nota_abierta: Boolean(detalles[idx].nota)
});
setDetalles(newDetalles);
```

### 6.2. Conversión de Cotización a Factura (`/facturas/nueva?cotizacion_id=...`)
Al cargar los detalles desde la API de cotizaciones:
```tsx
// Cada detalle mapeado incluye su campo 'nota' intacto
detalles: cotizacionData.detalles.map(d => ({
  ...d,
  nota: d.nota || "",
  nota_abierta: Boolean(d.nota)
}))
```
El usuario visualiza de inmediato los ítems que traen observaciones con su textarea abierto y listo para confirmar o complementar antes de emitir la factura.

---

## 7. Pruebas y Criterios de Aceptación UX

1. **Prueba de Carga Limpia (Clean Load):** Al abrir una cotización o factura nueva, ningún ítem muestra cajas de texto vacías que ensanchen la tabla. Solo se ve el enlace sutil `+ Agregar nota / observación`.
2. **Prueba de Expansión Instantánea:** Al hacer clic en `+ Agregar nota`, el textarea se abre sin saltos bruscos y el cursor de texto queda enfocado de inmediato.
3. **Prueba de Límite Estricto:** Al escribir o pegar un texto largo, se detiene a los 500 caracteres sin permitir desbordes, y el contador cambia a color rojo al llegar a 500.
4. **Prueba de PDF sin Solapamiento:** Al descargar o imprimir un documento con 5 ítems (algunos con notas de 3 líneas y otros sin notas), las filas se adaptan proporcionalmente, el texto respeta los márgenes de la columna "Descripción" y las cifras de subtotal se mantienen perfectamente alineadas arriba.
5. **Prueba de Retrocompatibilidad:** Al abrir documentos históricos existentes sin el campo `nota`, la visualización web y el PDF se renderizan exactamente igual que antes, sin espacios en blanco residuales ni mensajes de error.

---

## 8. Handoff para el Arquitecto de Software y Desarrolladores

- **Contrato de Datos del Ítem:**
  - Agregar campo opcional `nota: string | null` en el modelo/DTO de ítems de cotización (`CotizacionDetalle`) y factura (`FacturaDetalle`).
  - Límite en base de datos: `VARCHAR(500)` o `TEXT`.
- **Rutas a Modificar en Frontend:**
  1. `frontend/src/app/cotizaciones/nueva/page.tsx`
  2. `frontend/src/app/cotizaciones/editar/[id]/page.tsx`
  3. `frontend/src/app/cotizaciones/[id]/page.tsx`
  4. `frontend/src/app/facturas/nueva/page.tsx`
  5. `frontend/src/app/facturas/editar/[id]/page.tsx`
  6. `frontend/src/app/facturas/[id]/page.tsx`
  7. `frontend/src/app/v/cotizacion/[token]/page.tsx`
- **Rutas a Modificar en Backend:**
  - Migración / Modelo en base de datos para `cotizacion_detalles` y `factura_detalles` (columna `nota`).
  - Serialización y controladores de creación/edición de cotizaciones y facturas.
  - Endpoint de conversión de cotización a factura para transferir `nota` en cada detalle.

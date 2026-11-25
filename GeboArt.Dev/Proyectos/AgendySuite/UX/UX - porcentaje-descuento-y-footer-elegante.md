---
tags: [AgendySuite, ux, design-system, cotizaciones, facturas]
fecha: 2026-11-24
autor: UX/UI Designer
estado: Aprobado para Arquitectura
feature: Porcentaje de Descuento Efectivo y Footer Elegante en Cotizaciones y Facturas
---

# UX Design - Porcentaje de Descuento Efectivo y Footer Elegante en Cotizaciones y Facturas

**Proyecto:** [[AgendySuite]]  
**Especificación de Referencia:** [[Spec - porcentaje-descuento-y-footer-elegante]]  
**Pila UI/UX:** Next.js 14, React 18, Tailwind CSS v4, Lucide Icons, WCAG 2.1 AA, `html-to-image` + `jspdf`  
**Diseñador:** UX/UI Designer (Equipo-Dev)

---

## 1. Resumen Ejecutivo y Metas de Diseño

Este documento establece la especificación completa de diseño de interfaz (UI), experiencia de usuario (UX) e interacción visual para dos requerimientos clave de la suite documental de AgendySuite:
1. **Visualización y cálculo reactivo del porcentaje de descuento efectivo equivalente** en los resúmenes contables de cotizaciones y facturas.
2. **Rediseño integral del pie de página (footer) documental**, transformando el texto plano o centrado en un sistema estructurado de microtarjetas corporativas con soporte para cuentas bancarias, régimen fiscal (RST), política de tasa cambiaria (USD/DOP) e instrucciones de liquidación.

### Objetivos Clave de UX:
- **Transparencia Financiera Inmediata:** El emisor y el cliente visualizan el ahorro porcentual real otorgado sin requerir cálculos mentales o externos.
- **Jerarquía y Confianza Fiduciaria:** El footer documental proyecta solvencia, formalidad y orden institucional al presentar datos de pago de forma legible y estructurada.
- **Paridad Visual Absoluta:** 100% de coherencia visual entre la interfaz de trabajo interna (dark/light mode), la vista pública web del cliente (`/v/cotizacion/[token]`) y la exportación/impresión directa en PDF A4.
- **Degradación Elegante & Retrocompatibilidad:** Ninguna nota histórica preexistente (texto libre sin formato) se rompe ni deforma el documento.

---

## 2. Arquitectura de Interacción y Flujos de Usuario

### 2.1. Flujo Reactivo de Cálculo del Porcentaje de Descuento

```mermaid
flowchart TD
    A[Usuario edita ítems / precios / cantidades / descuentos] --> B[Cálculo de Totales]
    B --> C{¿Existe Descuento Total > 0?}
    C -->|No| D[Línea de Descuento en 0.00 o Oculta en Consulta/PDF]
    C -->|Sí| E[Cálculo de Monto Bruto Base: Subtotal Neto + Descuento]
    E --> F{¿Monto Bruto > 0?}
    F -->|No / Borde| G[Porcentaje Seguro = 0.00%]
    F -->|Sí| H["Porcentaje = (Descuento / Monto Bruto) * 100"]
    H --> I[Formatear a 2 decimales: ej. 55.56%]
    I --> J[Renderizar Badge Esmeralda: 'Descuento' '[-55.56%]' : '-RD$ 55,000.00']
    J --> K[Actualización en Vivo en Formularios, Vistas y PDF]
```

### 2.2. Flujo de Renderizado y Parsing Heurístico del Footer Documental

```mermaid
flowchart TD
    A1[Fuente de Datos: empresa.configuracion.notas o factura.notas] --> B1{¿Existen notas configuradas?}
    B1 -->|No| C1[Renderizar solo Cierre Institucional sutil]
    B1 -->|Sí| D1[Parser Heurístico Inteligente de Notas]
    D1 --> E1{¿Detecta secciones estándar bancarias / fiscales?}
    E1 -->|Sí: Plantilla o Patrones| F1[Generar Grid Modular de Tarjetas:]
    F1 --> G1[Tarjeta 1: Cuentas Bancarias & Métodos de Pago]
    F1 --> H1[Tarjeta 2: Régimen Fiscal RST & Términos Legales]
    F1 --> I1[Tarjeta 3: Conversión de Moneda USD/DOP & Envío de Recibo]
    E1 -->|No: Texto Libre / Legacy| J1[Tarjeta Unificada Elegante con borde suave, icono y saltos respetados]
    F1 & J1 --> K1[Despedida Institucional Centrada / Sello AgendySuite]
```

---

## 3. Especificación Visual y Componentes UI: Porcentaje de Descuento

### 3.1. Anatomía Visual del Desglose de Descuento

En la tarjeta de resumen contable (`Resumen de Totales`), la fila de descuento incorpora un **badge esmeralda compacto** que acompaña a la etiqueta textual, estableciendo una clara relación entre el porcentaje y el monto descontado:

```
+-------------------------------------------------------------------------+
| Resumen Contable                                                        |
|                                                                         |
| Subtotal Neto:                                            RD$ 44,000.00 |
|                                                                         |
| [🏷️ Descuento] [ -55.56% ]                             -RD$ 55,000.00 |
|                                                                         |
| ITBIS (Impuestos):                                         RD$ 7,920.00 |
| ----------------------------------------------------------------------- |
| TOTAL:                                                    RD$ 51,920.00 |
+-------------------------------------------------------------------------+
```

### 3.2. Reglas de Renderizado por Entorno

| Entorno / Pantalla | Si Descuento == 0.00 | Si Descuento > 0.00 | Comportamiento Visual |
| :--- | :--- | :--- | :--- |
| **Formularios de Creación / Edición** (`/cotizaciones/nueva`, `/facturas/nueva`) | Muestra `Descuento: RD$ 0.00` neutro sin badge | Muestra `Descuento` `[-X.XX%]` en color esmeralda y monto en rojo/esmeralda | Reactivo en tiempo real al tipear en inputs de ítems |
| **Vistas Internas de Consulta** (`/cotizaciones/[id]`, `/facturas/[id]`) | **Oculto** (la fila no se renderiza) | Muestra `Descuento` `[-X.XX%]` : `-RD$ XX.XX` | Jerarquía clara en bloque lateral derecho |
| **Vista Pública Tokenizada** (`/v/cotizacion/[token]`) | **Oculto** | Muestra `Descuento` `[-X.XX%]` : `-RD$ XX.XX` | Idéntica jerarquía y estilo que la vista interna |
| **Exportación / Impresión PDF A4** | **Oculto** | Muestra `Descuento` `[-X.XX%]` : `-RD$ XX.XX` | Colores sólidos de alto contraste compatibles con `html-to-image` |

### 3.3. Estilo Tailwind y Especificación de Tokens

```tsx
// Badge de Porcentaje de Descuento
<div className="flex items-center gap-2">
  <span className="text-slate-600 dark:text-slate-400 font-medium">Descuento:</span>
  <span className="inline-flex items-center px-2 py-0.5 rounded-full text-xs font-semibold font-mono bg-emerald-50 dark:bg-emerald-950/40 text-emerald-700 dark:text-emerald-300 border border-emerald-200 dark:border-emerald-800/60 print:bg-emerald-50 print:text-emerald-800 print:border-emerald-300">
    -{porcentajeDescuento.toFixed(2)}%
  </span>
</div>
<span className="text-emerald-600 dark:text-emerald-400 font-bold">
  -{formatMoney(descuentoTotal)}
</span>
```

---

## 4. Especificación Visual y Componentes UI: Rediseño del Footer Documental

### 4.1. Diagnóstico del Estado Anterior vs. Nuevo Diseño

- **Antes:** Un texto centrado en cursiva gris de 12px (`cotizaciones/[id]`), o un único contenedor con borde lateral azul (`facturas/[id]`), o ausencia total de notas en el enlace público (`/v/cotizacion/[token]`).
- **Ahora:** Un bloque modular integrado (`DocumentFooter`) con fondo sutil, esquinas redondeadas (`rounded-2xl`), borde perimetral (`border-slate-200/70`) y una cuadrícula adaptativa que organiza la información en microtarjetas semánticas.

### 4.2. Wireframe Estructural del Nuevo Footer

```
+----------------------------------------------------------------------------------------------------+
| 📄 CONTENEDOR PRINCIPAL: DocumentFooter (border border-slate-200/80 rounded-2xl p-6 bg-slate-50/50) |
|                                                                                                    |
| ┌── MÓDULO 1: Cuentas Bancarias ───────────────────┐ ┌── MÓDULO 2: Régimen Fiscal & Legal ─────────┐ |
| │ 🏛️ DATOS PARA TRANSFERENCIA O DEPÓSITO          │ │ 🛡️ RÉGIMEN FISCAL & CONDICIONES           │ |
| │                                                  │ │                                             │ |
| │ Qik Banco Digital Dominicano                     │ │ Presupuesto / Proforma                      │ |
| │ Cuenta Ahorro: [ 1010986498 ]                    │ │ Este documento no constituye factura fiscal│ |
| │                                                  │ │                                             │ |
| │ Titulares Autorizados:                           │ │ Régimen Simplificado de Tributación (RST)  │ |
| │ • THAIS CONCEPCION (402-242270-3)                │ │ Contribuyente acogido a la Ley 11-92.       │ |
| │ • GENESIS BUENO (224-0064995-4)                  │ │                                             │ |
| └──────────────────────────────────────────────────┘ └─────────────────────────────────────────────┘ |
|                                                                                                    |
| ┌── MÓDULO 3: Conversión de Moneda & Instrucciones de Pago ──────────────────────────────────────┐ |
| │ 💱 POLÍTICA CAMBIARIA (USD$) & ENVÍO DE COMPROBANTE                                             │ |
| │ Para pagos en moneda nacional (RD$) de montos cotizados en USD$, se aplicará la tasa oficial de   │ |
| │ "Venta" publicada por el Banco Central de la R.D. al momento de liquidar la transacción.        │ |
| │ ✉️ Envíe su comprobante en respuesta al correo de recepción o a info@geboart.com                 │ |
| └──────────────────────────────────────────────────────────────────────────────────────────────────┘ |
|                                                                                                    |
| [🤝 ¡Gracias por su confianza y preferencia! Comprometidos con la excelencia de sus proyectos.]   |
| [🔒 Documento verificado y emitido mediante AgendySuite | Cumplimiento Fiscal DGII República Dom. ] |
+----------------------------------------------------------------------------------------------------+
```

---

## 5. Arquitectura del Componente `DocumentFooter`

### 5.1. Parser Heurístico Inteligente de Notas (`parseDocumentNotes`)

Para garantizar compatibilidad con textos preexistentes guardados en `empresa.configuracion.notas_cotizacion` o `notas_factura`, el componente procesa el texto en memoria clasificando bloques temáticos:

```typescript
export interface ParsedDocumentNotes {
  bancos: {
    titulo: string;
    banco?: string;
    tipoCuenta?: string;
    numeroCuenta?: string;
    titulares: Array<{ nombre: string; documento?: string }>;
    rawLines: string[];
  } | null;
  fiscal: {
    titulo: string;
    esProforma: boolean;
    esRST: boolean;
    detalles: string[];
  } | null;
  monedaInstrucciones: {
    titulo: string;
    politicaCambio?: string;
    instruccionesEnvio?: string;
    rawLines: string[];
  } | null;
  textoLibre: string[];
}
```

#### Heurística de Clasificación:
1. **Detección Bancaria:** Líneas que contienen `"Realizar Pagos a"`, `"Banco"`, `"Cuenta"`, `"Ahorro"`, `"Corriente"`, `"Transferencia"`. Extrae el banco, número de cuenta y titulares con cédula/RNC.
2. **Detección Fiscal:** Líneas con `"Impuestos"`, `"Retenciones"`, `"presupuesto"`, `"proforma"`, `"RST"`, `"Régimen Simplificado"`, `"factura fiscal"`.
3. **Detección de Moneda y Envío:** Líneas con `"Conversión de Moneda"`, `"USD"`, `"Banco Central"`, `"Tasa"`, `"recibo"`, `"comprobante"`, `"correo"`, `"WhatsApp"`.
4. **Fallback Seguro (Texto Libre):** Si una nota no coincide con ningún patrón, se clasifica en `textoLibre` y se renderiza en una tarjeta informativa limpia (`bg-slate-50 border border-slate-200 rounded-xl p-4`).

---

### 5.2. Código de Referencia UX/UI del Componente

```tsx
import React from "react";
import { Landmark, ShieldCheck, ArrowLeftRight, Mail, CheckCircle2, FileText, Info } from "lucide-react";

interface DocumentFooterProps {
  notasRaw?: string;
  tipoDocumento?: "cotizacion" | "factura";
  razonSocial?: string;
}

export function DocumentFooter({ notasRaw = "", tipoDocumento = "cotizacion", razonSocial }: DocumentFooterProps) {
  if (!notasRaw || !notasRaw.trim()) {
    return (
      <footer className="mt-12 pt-6 border-t border-slate-200 text-center space-y-1 print:mt-6 print:pt-4">
        <p className="text-xs text-slate-500 font-medium">
          {razonSocial ? `${razonSocial} • ` : ""}Documento generado electrónicamente por AgendySuite
        </p>
      </footer>
    );
  }

  // Ejecución del parser heurístico
  const parsed = parseDocumentNotes(notasRaw);

  const tieneModulos = Boolean(parsed.bancos || parsed.fiscal || parsed.monedaInstrucciones);

  return (
    <footer className="mt-12 pt-8 border-t border-slate-200 print:mt-6 print:pt-4 print:border-slate-300 break-inside-avoid">
      <div className="bg-slate-50/80 dark:bg-slate-900/40 border border-slate-200/80 dark:border-slate-700/60 rounded-3xl p-6 sm:p-7 space-y-5 print:bg-white print:border-slate-300 print:p-5 print:rounded-2xl">
        
        {tieneModulos ? (
          <>
            {/* Grid Superior: Módulos Bancario y Fiscal */}
            <div className="grid grid-cols-1 md:grid-cols-2 gap-5 print:grid-cols-2 print:gap-4">
              
              {/* Tarjeta Bancaria */}
              {parsed.bancos && (
                <div className="bg-white dark:bg-slate-800/80 rounded-2xl p-5 border border-slate-200/60 dark:border-slate-700 shadow-sm print:shadow-none print:border-slate-200 print:p-4">
                  <div className="flex items-center gap-2.5 mb-3 text-primary">
                    <div className="p-2 rounded-xl bg-primary/10 text-primary">
                      <Landmark className="w-4 h-4" />
                    </div>
                    <h4 className="text-xs font-bold uppercase tracking-wider text-slate-800 dark:text-white">
                      Datos para Transferencia
                    </h4>
                  </div>
                  
                  <div className="space-y-2 text-xs text-slate-600 dark:text-slate-300">
                    {parsed.bancos.banco && (
                      <p className="font-bold text-slate-900 dark:text-white text-sm">
                        {parsed.bancos.banco}
                      </p>
                    )}
                    {parsed.bancos.numeroCuenta && (
                      <div className="inline-flex items-center gap-2 px-2.5 py-1 rounded-lg bg-slate-100 dark:bg-slate-700/60 font-mono font-semibold text-slate-800 dark:text-slate-100 text-xs">
                        <span>{parsed.bancos.tipoCuenta || "Cuenta"}:</span>
                        <span>{parsed.bancos.numeroCuenta}</span>
                      </div>
                    )}
                    {parsed.bancos.titulares.length > 0 && (
                      <div className="mt-2.5 pt-2 border-t border-slate-100 dark:border-slate-700/60 space-y-1">
                        <span className="text-[11px] font-semibold text-slate-400 uppercase tracking-wider block">
                          Titulares Autorizados:
                        </span>
                        {parsed.bancos.titulares.map((titular, idx) => (
                          <p key={idx} className="text-slate-700 dark:text-slate-200">
                            • <strong className="font-medium">{titular.nombre}</strong>
                            {titular.documento && (
                              <span className="text-slate-500 font-mono ml-1">({titular.documento})</span>
                            )}
                          </p>
                        ))}
                      </div>
                    )}
                  </div>
                </div>
              )}

              {/* Tarjeta Fiscal / Legal */}
              {parsed.fiscal && (
                <div className="bg-white dark:bg-slate-800/80 rounded-2xl p-5 border border-slate-200/60 dark:border-slate-700 shadow-sm print:shadow-none print:border-slate-200 print:p-4">
                  <div className="flex items-center gap-2.5 mb-3 text-primary">
                    <div className="p-2 rounded-xl bg-primary/10 text-primary">
                      <ShieldCheck className="w-4 h-4" />
                    </div>
                    <h4 className="text-xs font-bold uppercase tracking-wider text-slate-800 dark:text-white">
                      Régimen Fiscal & Términos
                    </h4>
                  </div>
                  
                  <div className="space-y-2.5 text-xs text-slate-600 dark:text-slate-300">
                    {tipoDocumento === "cotizacion" ? (
                      <div className="p-2.5 rounded-xl bg-amber-500/10 border border-amber-500/20 text-amber-800 dark:text-amber-300 font-medium">
                        Presupuesto / Proforma: Este documento no constituye comprobante fiscal válido para crédito tributario.
                      </div>
                    ) : (
                      <div className="p-2.5 rounded-xl bg-primary/10 border border-primary/20 text-primary font-medium">
                        Comprobante Fiscal emitido de conformidad con la normativa de la DGII.
                      </div>
                    )}
                    
                    {parsed.fiscal.esRST && (
                      <div className="flex items-start gap-2 pt-1 text-slate-600 dark:text-slate-400">
                        <CheckCircle2 className="w-4 h-4 text-emerald-500 shrink-0 mt-0.5" />
                        <span>Contribuyente acogido al <strong>Régimen Simplificado de Tributación (RST)</strong>.</span>
                      </div>
                    )}
                  </div>
                </div>
              )}
            </div>

            {/* Módulo Inferior: Conversión de Moneda & Instrucciones de Envío */}
            {parsed.monedaInstrucciones && (
              <div className="bg-white dark:bg-slate-800/80 rounded-2xl p-4 sm:p-5 border border-slate-200/60 dark:border-slate-700 shadow-sm print:shadow-none print:border-slate-200 print:p-4">
                <div className="flex flex-col sm:flex-row items-start sm:items-center justify-between gap-4 text-xs">
                  <div className="flex items-start gap-2.5 text-slate-600 dark:text-slate-300">
                    <div className="p-1.5 rounded-lg bg-slate-100 dark:bg-slate-700 text-slate-600 dark:text-slate-300 mt-0.5">
                      <ArrowLeftRight className="w-3.5 h-3.5" />
                    </div>
                    <div>
                      <span className="font-bold text-slate-800 dark:text-white block mb-0.5">Conversión de Moneda</span>
                      <p className="text-slate-500 dark:text-slate-400 leading-relaxed">
                        Para pagos en RD$ si la cotización está en USD$, aplicar la tasa de "Venta" del Banco Central de la R.D.
                      </p>
                    </div>
                  </div>

                  <div className="flex items-start gap-2.5 text-slate-600 dark:text-slate-300 sm:border-l sm:border-slate-200 dark:sm:border-slate-700 sm:pl-4">
                    <div className="p-1.5 rounded-lg bg-slate-100 dark:bg-slate-700 text-slate-600 dark:text-slate-300 mt-0.5">
                      <Mail className="w-3.5 h-3.5" />
                    </div>
                    <div>
                      <span className="font-bold text-slate-800 dark:text-white block mb-0.5">Envío de Comprobante</span>
                      <p className="text-slate-500 dark:text-slate-400 leading-relaxed">
                        Enviar recibo de transferencia en respuesta al correo de recepción de este documento.
                      </p>
                    </div>
                  </div>
                </div>
              </div>
            )}
          </>
        ) : (
          /* Fallback Elegante para Texto Libre Preexistente */
          <div className="bg-white dark:bg-slate-800/80 rounded-2xl p-5 border border-slate-200/60 dark:border-slate-700 shadow-sm print:shadow-none print:border-slate-200">
            <div className="flex items-center gap-2 mb-3 text-primary">
              <Info className="w-4 h-4" />
              <h4 className="text-xs font-bold uppercase tracking-wider text-slate-800 dark:text-white">
                Términos y Observaciones Generales
              </h4>
            </div>
            <p className="text-xs text-slate-600 dark:text-slate-300 whitespace-pre-wrap leading-relaxed">
              {notasRaw}
            </p>
          </div>
        )}

        {/* Cierre Institucional Corporativo */}
        <div className="pt-3 border-t border-slate-200/60 dark:border-slate-700/60 text-center space-y-1">
          <p className="text-xs text-slate-600 dark:text-slate-300 font-medium italic">
            ¡Gracias por su confianza y preferencia! Estamos comprometidos con la excelencia y el crecimiento de su negocio.
          </p>
          <p className="text-[11px] text-slate-400 dark:text-slate-500">
            Documento emitido electrónicamente a través de AgendySuite • República Dominicana
          </p>
        </div>

      </div>
    </footer>
  );
}
```

---

## 6. Especificaciones de Diseño para Exportación PDF A4 e Impresión

### 6.1. Retos de Renderizado con `html-to-image` y `jspdf`
1. **Paginación A4 Determinista:** Al capturar el elemento DOM mediante `toJpeg` con `pixelRatio: 2`, el contenido se mapea proporcionalmente a una página A4 vertical (`210mm x 297mm`). Si el footer es excesivamente alto o tiene márgenes grandes, puede forzar una segunda página con apenas 2 o 3 líneas de texto ("huérfanos").
2. **Compactación Responsiva para Impresión:**
   - En pantalla web: `p-6`, `gap-5`, `rounded-3xl`.
   - En contexto PDF / Impresión: `print:p-4`, `print:gap-3`, `print:rounded-xl`, fuentes optimizadas en `text-xs` (11px) e interlineado ajustado (`leading-tight`).
   - Regla CSS obligatoria: `break-inside: avoid; page-break-inside: avoid;` para garantizar que ninguna tarjeta se parta horizontalmente si el documento se extiende a dos páginas.

### 6.2. Reglas de Contraste y Modo Oscuro
- En la interfaz web interna con tema oscuro (`dark`), el contenedor adopta `bg-slate-900/40` y `text-slate-300`.
- **En la exportación a PDF y la vista pública:** El canvas del documento es siempre formal con fondo blanco puro (`#ffffff`), texto `slate-900` / `slate-700`, y bordes `slate-200`. Esto asegura total consistencia física al imprimir en impresoras térmicas o láser convencionales.

---

## 7. Matriz de Cambios por Pantalla / Archivo

| Archivo Fuente | Rol del Cambio | Elementos UI Afectados |
| :--- | :--- | :--- |
| `frontend/src/app/cotizaciones/nueva/page.tsx` | Formulario Emisión Cotización | • Resumen contable: incorporar badge `[-X.XX%]` reactivo junto a la etiqueta `Descuento`.<br>• Manejo de división segura contra monto bruto cero. |
| `frontend/src/app/cotizaciones/[id]/page.tsx` | Consulta & PDF Cotización | • Totales: badge `[-X.XX%]` en color esmeralda si `descuento > 0`.<br>• Pie de página: reemplazar el texto centrado itálico plano por `<DocumentFooter>` estructurado. |
| `frontend/src/app/facturas/nueva/page.tsx` | Formulario Emisión Factura | • Resumen contable: badge reactivo `[-X.XX%]` junto a `Descuento`.<br>• Integración armoniosa con el resumen contable existente y documentos modificatorios. |
| `frontend/src/app/facturas/[id]/page.tsx` | Consulta & PDF Factura | • Totales: badge `[-X.XX%]` en fila de descuento.<br>• Pie de página: reemplazar el contenedor mono-bloque por el `<DocumentFooter>` estructurado (manteniendo compatibilidad con observaciones de notas de crédito). |
| `frontend/src/app/v/cotizacion/[token]/page.tsx` | Enlace Público Cliente | • Totales: badge `[-X.XX%]` esmeralda cuando aplica.<br>• Footer: incorporar el `<DocumentFooter>` corporativo completo en lugar del pie de página vacío anterior. |
| `frontend/src/components/DocumentFooter.tsx` | Componente Compartido Nuevo | • Componente autónomo con parser heurístico, tarjetas bancarias, términos legales RST, regla cambiaria y despedida corporativa. |

---

## 8. Criterios de Aceptación UX y Accesibilidad (WCAG 2.1 AA)

1. **Contraste de Color:**
   - Badge de porcentaje: Fondo `emerald-50` con texto `emerald-700` (Ratio > 4.5:1 sobre fondo blanco). En dark mode: `emerald-950/40` con texto `emerald-300` (Ratio > 5:1).
   - Textos de cuenta bancaria y titulares: `text-slate-900` / `text-slate-800` (Ratio > 7:1).
2. **Legibilidad Monospace:**
   - Los números de cuenta bancaria y porcentajes utilizan `font-mono font-semibold` para evitar ambigüedades en caracteres numéricos (ej. `0` vs `O`, `1` vs `I`).
3. **Escalabilidad Visual:**
   - La cuadrícula de 2 columnas en desktop colapsa fluidamente a 1 columna en pantallas móviles (`< 640px`) asegurando que ningún dato bancario quede recortado o con scroll horizontal.
4. **Sin Falsos Positivos en Descuento Cero:**
   - Si no hay descuento en un documento final, la interfaz no genera badges ni filas vacías que confundan al cliente o al fisco.

---

## 9. Handoff para el Arquitecto de Software

- **Nuevo Componente:** Crear `frontend/src/components/DocumentFooter.tsx` (o en `frontend/src/components/documentos/DocumentFooter.tsx`) exportando el componente y su helper utilitario de parseo `parseDocumentNotes`.
- **Cálculo de Porcentaje Compartido:**
  $$\text{Porcentaje} = \text{Monto Bruto} > 0 \ ? \ \left(\frac{\text{Descuento Total}}{\text{Monto Bruto}}\right) \times 100 \ : \ 0$$
  donde $\text{Monto Bruto} = \text{Subtotal Neto} + \text{Descuento Total}$ (o $\sum (\text{cantidad} \times \text{precio\_unitario})$).
- **Consistencia de Vistas:** Desplegar el componente `DocumentFooter` en las 3 vistas documentales (`cotizaciones/[id]`, `facturas/[id]`, `v/cotizacion/[token]`) garantizando idéntico comportamiento en pantalla y generación de PDF.

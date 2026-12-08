# UX Specification: Rediseño Minimalista y Sobrio del Footer Documental (Cotizaciones y Facturas)

**Proyecto:** AgendySuite  
**Rol:** UX/UI Designer (Equipo-Dev)  
**Fecha:** 25 de Noviembre de 2026  
**Estado:** Propuesta de Alta Gama para Aprobación del Dueño  
**Referencia:** Rechazo de diseño anterior (*"Esto definitivamente no me gusta. No se ve fino."*)

---

## 1. Contexto y Diagnóstico del Rechazo

El Dueño rechazó categóricamente la iteración previa del pie documental de cotizaciones y facturas públicas/internas. Un análisis minucioso de la interfaz rechazada revela las fallas fundamentales que arruinaban la percepción de prestigio y sofisticación del producto:

```
❌ ANATOMÍA DEL DISEÑO RECHAZADO (EFECTO "GAMING / DASHBOARD PESADO"):
┌────────────────────────────────────────────────────────────────────────┐
│ [CONTENEDOR EXTERNO PESADO: bg-slate-50/80 con borde grueso y redondeado] │
│ ┌──────────────────────────────┐  ┌──────────────────────────────────┐ │
│ │ [TARJETA OSCURA ANIDADA 1]   │  │ [TARJETA OSCURA ANIDADA 2]       │ │
│ │ - Fondo bg-white/slate-800   │  │ - Fondo bg-white/slate-800       │ │
│ │ - Bordes notorios y sombra   │  │ - ┌────────────────────────────┐ │ │
│ │ - "Ahorro1010986498" pegado  │  │ │ [CAJA OLIVA/MARRÓN INTERNA]  │ │ │
│ │   sin separación ni aire     │  │ │ - Alerta de color tosca      │ │ │
│ └──────────────────────────────┘  └─┴────────────────────────────┴───┘ │
└────────────────────────────────────────────────────────────────────────┘
```

### Causas Raíz Identificadas:
1. **Sobrecarga de contenedores anidados ("Box-in-a-Box-in-a-Box")**: La estructura parecía un módulo de configuración o un widget de dashboard complejo, no un documento contable ejecutivo. La presencia de 3 capas de bordes y fondos rompe la continuidad visual del papel A4 y de la pantalla.
2. **Carencia de aire y elegancia tipográfica**: En el diseño editorial contemporáneo de alta gama (v.gr., Stripe Invoicing, Linear, Figma invoices, despachos jurídicos y de diseño internacionales), los pies de página descansan sobre **líneas divisorias ultra finas (`border-t`), columnas tipográficas puras y amplios márgenes de respiro**, jamás sobre cajetines cerrados.
3. **Apelmazamiento visual y sintáctico**: Textos juntos como `"Ahorro1010986498"`, cajas de advertencia en tonalidades ámbar/marrón que desviaban el foco hacia un falso estado de peligro o alerta, y redundancia de datos.

---

## 2. Filosofía del Rediseño: Minimalismo y Lujo Corporativo

La nueva propuesta se rige por el principio del **Diseño Sustractivo**: retirar cualquier elemento decorativo que no aporte información, confiando la jerarquía a la tipografía, el espaciado rítmico y separadores lineales casi imperceptibles.

```
✨ ANATOMÍA DE LA PROPUESTA SOBRIA Y ELEGANTE (STRIPE INVOICING STYLE):
──────────────────────────────────────────────────────────────────────────  <-- border-t sutil (1px)
   MÉTODOS DE PAGO                 CONDICIONES DE PAGO             INFORMACIÓN FISCAL
   Qik Banco Digital Dominicano    Conversión USD / DOP            Documento Proforma
   Cuenta de Ahorros               Tasa de venta oficial BC        No genera crédito fiscal (Ley 11-92)
   1010986498 [copiar]             
                                   Envío de Comprobante            Régimen Tributario
   Titulares autorizados           facturacion@geboart.com         Contribuyente acogido al RST
   • Thais Concepcion (402-...)
   • Genesis Bueno (224-...)
──────────────────────────────────────────────────────────────────────────  <-- border-t sutil (1px)
      GeboArt Dominicana · Documento emitido electrónicamente por AgendySuite
```

### Pilares Clave:
* **Cero fondos anidados ni cajas pesadas**: El fondo es idéntico y continuo con el fondo de la página o del papel (`bg-transparent`).
* **Líneas divisorias etéreas**: División superior e inferior con `border-t border-slate-200 dark:border-slate-800/80 print:border-slate-300`.
* **Micro-tipografía refinada con tracking amplio**: Títulos de columna en versalitas / uppercase sutiles (`text-[10px] font-semibold tracking-widest text-slate-400 dark:text-slate-500 uppercase`).
* **Monoespaciado sobrio para números de cuenta y documentos**: Cifras en `font-mono text-xs tracking-wide text-slate-800 dark:text-slate-200 font-medium`.
* **Botón de copia ultra discreto**: Ícono minimalista de 13x13px que se funde en reposo (`opacity-40 hover:opacity-100`) y emite una confirmación instantánea sin alterar las dimensiones ni la sobriedad.
* **Perfección en PDF A4 e Impresión**: Sin fondos oscuros que gasten tinta ni bordes artificiales; se lee como una factura de firma contable internacional.

---

## 3. Matriz Comparativa de Diseño

| Dimensión | Enfoque Previo (Rechazado) | Nuevo Enfoque Minimalista Sobrio |
| :--- | :--- | :--- |
| **Contenedor Principal** | Caja gigante `bg-slate-50/80` redondeada `rounded-3xl` con borde grueso. | Sin contenedor envolvente; apertura directa con `border-t border-slate-200` y amplio espaciado `pt-8`. |
| **Módulos Internos** | Tarjetas anidadas con sombras, bordes de 2px y fondos `dark:bg-slate-800/80`. | Columnas tipográficas limpias sin bordes laterales ni fondos (`grid grid-cols-1 md:grid-cols-3 gap-8`). |
| **Alertas Fiscales** | Caja tosca `bg-amber-500/10` de color marrón/oliva llamativo. | Texto tipográfico sobrio con etiqueta sutil y clara, en perfecta armonía con el resto de la lectura. |
| **Número de Cuenta** | Pegado tipo `"Ahorro1010986498"` dentro de un badge oscuro. | Desglosado: Tipo (`Cuenta de Ahorros`) en gris suave y número en `font-mono font-medium text-slate-900` con separador limpio y botón de copia etéreo. |
| **Titulares de Cuenta** | Lista comprimida con iconos redundantes. | Jerarquía de nombres en seminegrita y números de cédula/RNC en monoespaciado secundario. |
| **Comportamiento Print / PDF** | Se forzaba a simular cajas blancas sobre fondo blanco con bordes grises. | Puramente editorial: líneas de 1px, texto negro/slate nítido, sin fondos ni artificios. |
| **Tema Oscuro** | Bloques contrastantes grises que cortaban la lectura del documento. | Flujo continuo en el fondo oscuro natural (`dark:bg-transparent`), textos graduados en escala `slate-200/400/500`. |

---

## 4. Arquitectura de Información y Distribución en 3 Columnas

### Columna 1: Métodos de Pago & Transferencia
* **Eyebrow Header**: `MÉTODOS DE PAGO` (`text-[10px] font-semibold tracking-widest text-slate-400 dark:text-slate-500 uppercase`).
* **Entidad Financiera**: `Qik Banco Digital Dominicano` (`text-sm font-semibold text-slate-900 dark:text-slate-100`).
* **Detalle de Cuenta**:
  * Etiqueta: `Cuenta de Ahorros` (`text-xs text-slate-500 dark:text-slate-400`).
  * Valor: `1010986498` (`font-mono text-xs font-semibold text-slate-900 dark:text-slate-100`).
  * Acción de Copia: Botón sutil con ícono `Copy` (13px), feedback de cambio a check esmeralda sutil de 2 segundos.
* **Titulares de Cuenta**:
  * Etiqueta: `Titulares autorizados:` (`text-[11px] font-medium text-slate-400 dark:text-slate-500 mt-2 block`).
  * Ítems:
    * `Thais Concepción` — `402-242270-3`
    * `Genesis Bueno` — `224-0064995-4`

### Columna 2: Condiciones de Pago & Recepción
* **Eyebrow Header**: `CONDICIONES DE PAGO` (`text-[10px] font-semibold tracking-widest text-slate-400 dark:text-slate-500 uppercase`).
* **Conversión de Moneda (USD / DOP)**:
  * Etiqueta: `Conversión de Divisa:` (`text-xs font-medium text-slate-800 dark:text-slate-200 block`).
  * Descripción: `Para liquidaciones en RD$ sobre cotizaciones en USD$, se aplicará la tasa de venta oficial del Banco Central de la R.D. a la fecha de la transacción.` (`text-xs text-slate-500 dark:text-slate-400 leading-relaxed mt-0.5`).
* **Confirmación de Pago**:
  * Etiqueta: `Envío de Comprobante:` (`text-xs font-medium text-slate-800 dark:text-slate-200 block mt-2.5`).
  * Descripción: `Favor remitir el volante de depósito o transferencia en respuesta a este correo para validación contable y liberación de servicios.` (`text-xs text-slate-500 dark:text-slate-400 leading-relaxed mt-0.5`).

### Columna 3: Información Fiscal & Legal
* **Eyebrow Header**: `INFORMACIÓN FISCAL & LEGAL` (`text-[10px] font-semibold tracking-widest text-slate-400 dark:text-slate-500 uppercase`).
* **Naturaleza del Documento**:
  * En Cotizaciones: `Presupuesto Proforma` — `Documento emitido con fines meramente estimativos y comerciales. No constituye factura formal con valor de crédito fiscal según normativa DGII (Ley 11-92).`
  * En Facturas: `Factura con Comprobante Fiscal` — `Comprobante electrónico emitido de conformidad con la normativa tributaria nacional de la DGII.`
* **Régimen Especial**:
  * `Régimen Simplificado de Tributación (RST)` (`text-xs font-medium text-slate-700 dark:text-slate-300`).
  * Subtexto: `Contribuyente formalmente acogido al procedimiento simplificado de la DGII.` (`text-xs text-slate-500 dark:text-slate-400 leading-relaxed mt-0.5`).

### Pie de Cierre Institucional
* Separador de línea fina: `border-t border-slate-200/80 dark:border-slate-800/80 print:border-slate-300 mt-8 pt-4`.
* Una sola línea sobria, centrada, tipografía pequeña y aireada:
  `GeboArt Dominicana · Documento emitido electrónicamente por AgendySuite · República Dominicana` (`text-[11px] text-slate-400 dark:text-slate-500 text-center tracking-normal`).

---

## 5. Wireframe Visual de Alta Fidelidad

```
+====================================================================================================+
|                                    DOCUMENTO PRINCIPAL (TOTALES)                                   |
+====================================================================================================+
                                                                                                      
------------------------------------------------------------------------------------------------------ [border-t]
                                                                                                      
  MÉTODOS DE PAGO                     CONDICIONES DE PAGO                 INFORMACIÓN FISCAL          
                                                                                                      
  Qik Banco Digital Dominicano        Conversión de Divisa                Naturaleza Documental       
  Cuenta de Ahorros                   Para liquidaciones en RD$ sobre     Presupuesto Proforma:       
  1010986498  [ ⎘ ]                   cotizaciones en USD$, aplica la     Este documento no tiene     
                                      tasa de venta del Banco Central     validez fiscal para deducir 
  Titulares autorizados:              a la fecha de pago.                 gastos o crédito tributario.
  • Thais Concepción                                                                                  
    402-242270-3                      Envío de Comprobante                Régimen Tributario          
  • Genesis Bueno                     Favor remitir recibo de pago        Contribuyente acogido al    
    224-0064995-4                     en respuesta a este correo para     Régimen Simplificado de     
                                      su inmediata acreditación.          Tributación (RST - DGII).   
                                                                                                      
------------------------------------------------------------------------------------------------------ [border-t]
                GeboArt Dominicana  ·  Emitido por AgendySuite  ·  República Dominicana               
```

---

## 6. Especificación de Clases Tailwind & Accesibilidad (WCAG 2.1 AA)

| Elemento | Clases Tailwind (Modo Claro) | Clases Tailwind (Modo Oscuro) | Clases Tailwind (Print / PDF) |
| :--- | :--- | :--- | :--- |
| **Separador Superior** | `border-t border-slate-200 mt-12 pt-8` | `dark:border-slate-800` | `print:mt-8 print:pt-6 print:border-slate-300` |
| **Grid Contenedor** | `grid grid-cols-1 md:grid-cols-3 gap-8` | `grid grid-cols-1 md:grid-cols-3 gap-8` | `print:grid-cols-3 print:gap-6` |
| **Títulos de Columna** | `text-[10px] font-semibold tracking-wider text-slate-400 uppercase` | `dark:text-slate-500` | `print:text-slate-500` |
| **Nombre del Banco** | `text-sm font-semibold text-slate-900` | `dark:text-slate-100` | `print:text-slate-900` |
| **Número de Cuenta** | `font-mono text-xs font-semibold text-slate-800` | `dark:text-slate-200` | `print:text-slate-900` |
| **Botón de Copia** | `text-slate-400 hover:text-slate-700 transition-colors p-1 rounded` | `dark:text-slate-500 dark:hover:text-slate-300` | `print:hidden` |
| **Titular & Documento** | `text-xs text-slate-700` y `text-slate-400 font-mono` | `dark:text-slate-300` y `dark:text-slate-500` | `print:text-slate-800` |
| **Textos Explicativos** | `text-xs text-slate-500 leading-relaxed` | `dark:text-slate-400` | `print:text-slate-600` |
| **Línea Institucional** | `text-[11px] text-slate-400 text-center` | `dark:text-slate-500` | `print:text-slate-500` |

### Accesibilidad:
- Ratio de contraste mínimo de texto en slate-900 / white: **> 12:1** (supera con creces el umbral WCAG 2.1 AA de 4.5:1).
- Ratio de contraste para texto secundario slate-500 sobre blanco: **4.6:1** (pasa WCAG AA).
- Botón de copia con atributo explícito `aria-label="Copiar número de cuenta bancaria"`.
- Semántica HTML estricta: `<footer role="contentinfo">`, encabezados `<h3>` o `<h4>` sobrios, párrafos de texto con interlineado holgado (`leading-relaxed`).
- Regla de imprenta: `break-inside-avoid` para garantizar que la sección no se rompa por la mitad al generar el PDF de cotización o factura.

---

## 7. Componente React de Referencia (`DocumentFooter.tsx`)

El siguiente componente sustituye de manera inmediata el código anterior, eliminando el envoltorio tosco y aplicando la refinada estética Stripe:

```tsx
import React, { useState } from "react";
import { Copy, Check } from "lucide-react";
import { parseDocumentNotes, ParsedDocumentNotes } from "@/utils/documentoUtils";

export { parseDocumentNotes };
export type { ParsedDocumentNotes };

export interface DocumentFooterProps {
  notasRaw?: string;
  tipoDocumento?: "cotizacion" | "factura";
  razonSocial?: string;
  className?: string;
}

export function DocumentFooter({
  notasRaw = "",
  tipoDocumento = "cotizacion",
  razonSocial,
  className = "",
}: DocumentFooterProps) {
  const [copiedAccount, setCopiedAccount] = useState(false);

  if (!notasRaw || !notasRaw.trim()) {
    return (
      <footer className={`mt-10 pt-6 border-t border-slate-200 dark:border-slate-800 text-center print:mt-6 print:pt-4 print:border-slate-300 break-inside-avoid ${className}`}>
        <p className="text-[11px] text-slate-400 dark:text-slate-500 tracking-normal print:text-slate-500">
          {razonSocial ? `${razonSocial} · ` : ""}Documento generado electrónicamente por AgendySuite · República Dominicana
        </p>
      </footer>
    );
  }

  const parsed = parseDocumentNotes(notasRaw);

  const handleCopyAccount = (accountNumber: string) => {
    if (!accountNumber) return;
    navigator.clipboard?.writeText(accountNumber);
    setCopiedAccount(true);
    setTimeout(() => setCopiedAccount(false), 2000);
  };

  return (
    <footer className={`mt-12 pt-8 border-t border-slate-200 dark:border-slate-800 print:mt-8 print:pt-6 print:border-slate-300 break-inside-avoid ${className}`}>
      {parsed.esEstructurado ? (
        <div className="grid grid-cols-1 md:grid-cols-3 gap-8 print:grid-cols-3 print:gap-6 text-left">
          
          {/* Columna 1: Información de Pago y Cuentas Bancarias */}
          <div className="space-y-3">
            <span className="text-[10px] font-semibold tracking-widest text-slate-400 dark:text-slate-500 uppercase block">
              Métodos de Pago
            </span>

            {parsed.bancos && (
              <div className="space-y-2">
                {parsed.bancos.banco && (
                  <p className="text-sm font-semibold text-slate-900 dark:text-slate-100 print:text-slate-900">
                    {parsed.bancos.banco}
                  </p>
                )}

                {parsed.bancos.numeroCuenta && (
                  <div className="flex items-center gap-1.5 text-xs">
                    <span className="text-slate-500 dark:text-slate-400">
                      {parsed.bancos.tipoCuenta ? `Cuenta de ${parsed.bancos.tipoCuenta}:` : "Cuenta:"}
                    </span>
                    <span className="font-mono font-semibold text-slate-900 dark:text-slate-100 tracking-wider">
                      {parsed.bancos.numeroCuenta}
                    </span>
                    <button
                      type="button"
                      onClick={() => handleCopyAccount(parsed.bancos!.numeroCuenta!)}
                      title="Copiar número de cuenta"
                      aria-label="Copiar número de cuenta bancaria"
                      className="p-1 text-slate-400 hover:text-slate-700 dark:text-slate-500 dark:hover:text-slate-300 transition-colors rounded print:hidden"
                    >
                      {copiedAccount ? (
                        <Check className="w-3.5 h-3.5 text-emerald-600 dark:text-emerald-400" />
                      ) : (
                        <Copy className="w-3.5 h-3.5" />
                      )}
                    </button>
                  </div>
                )}

                {parsed.bancos.titulares.length > 0 && (
                  <div className="pt-2 space-y-1">
                    <span className="text-[11px] font-medium text-slate-400 dark:text-slate-500 block">
                      Titulares autorizados:
                    </span>
                    <div className="space-y-1">
                      {parsed.bancos.titulares.map((titular, idx) => (
                        <div key={idx} className="text-xs text-slate-700 dark:text-slate-300 print:text-slate-800">
                          <span className="font-medium">• {titular.nombre}</span>
                          {titular.documento && (
                            <span className="text-slate-400 dark:text-slate-500 font-mono ml-1.5 text-[11px]">
                              ({titular.documento})
                            </span>
                          )}
                        </div>
                      ))}
                    </div>
                  </div>
                )}
              </div>
            )}
          </div>

          {/* Columna 2: Términos de Liquidación y Confirmación */}
          <div className="space-y-3">
            <span className="text-[10px] font-semibold tracking-widest text-slate-400 dark:text-slate-500 uppercase block">
              Condiciones de Pago
            </span>

            <div className="space-y-3 text-xs">
              <div>
                <span className="font-medium text-slate-800 dark:text-slate-200 block mb-0.5">
                  Conversión de Divisa
                </span>
                <p className="text-slate-500 dark:text-slate-400 leading-relaxed">
                  {parsed.monedaInstrucciones?.politicaCambio ||
                    "Para pagos en RD$ sobre montos cotizados en USD$, se aplicará la tasa de venta oficial del Banco Central de la R.D. vigente al momento de pago."}
                </p>
              </div>

              <div>
                <span className="font-medium text-slate-800 dark:text-slate-200 block mb-0.5">
                  Envío de Comprobante
                </span>
                <p className="text-slate-500 dark:text-slate-400 leading-relaxed">
                  {parsed.monedaInstrucciones?.instruccionesEnvio ||
                    "Remitir constancia de transferencia en respuesta al correo de recepción de este documento para su acreditación inmediata."}
                </p>
              </div>
            </div>
          </div>

          {/* Columna 3: Información Fiscal & Normativa */}
          <div className="space-y-3">
            <span className="text-[10px] font-semibold tracking-widest text-slate-400 dark:text-slate-500 uppercase block">
              Información Fiscal & Legal
            </span>

            <div className="space-y-2.5 text-xs">
              <div>
                <span className="font-medium text-slate-800 dark:text-slate-200 block mb-0.5">
                  {tipoDocumento === "cotizacion" ? "Presupuesto Proforma" : "Comprobante Fiscal"}
                </span>
                <p className="text-slate-500 dark:text-slate-400 leading-relaxed">
                  {tipoDocumento === "cotizacion"
                    ? "Este presupuesto proforma no constituye comprobante fiscal con derecho a crédito tributario (Ley 11-92)."
                    : "Factura comercial emitida bajo los parámetros legales de facturación electrónica de la DGII."}
                </p>
              </div>

              {parsed.fiscal?.esRST && (
                <div>
                  <span className="font-medium text-slate-800 dark:text-slate-200 block mb-0.5">
                    Régimen Tributario
                  </span>
                  <p className="text-slate-500 dark:text-slate-400 leading-relaxed">
                    Contribuyente debidamente acogido al Régimen Simplificado de Tributación (RST).
                  </p>
                </div>
              )}

              {parsed.fiscal?.detalles && parsed.fiscal.detalles.length > 0 && !parsed.fiscal.esRST && (
                <p className="text-slate-500 dark:text-slate-400 leading-relaxed">
                  {parsed.fiscal.detalles.slice(0, 2).join(". ")}
                </p>
              )}
            </div>
          </div>

        </div>
      ) : (
        /* Fallback Minimalista para Texto Libre no estructurado */
        <div className="space-y-2 text-left">
          <span className="text-[10px] font-semibold tracking-widest text-slate-400 dark:text-slate-500 uppercase block">
            Notas & Términos Generales
          </span>
          <p className="text-xs text-slate-600 dark:text-slate-400 leading-relaxed whitespace-pre-wrap max-w-3xl">
            {notasRaw}
          </p>
        </div>
      )}

      {/* Frase Institucional Final: Una sola línea limpia y centrada */}
      <div className="mt-8 pt-4 border-t border-slate-200/80 dark:border-slate-800/80 print:border-slate-300 text-center">
        <p className="text-[11px] text-slate-400 dark:text-slate-500 print:text-slate-500">
          {razonSocial ? `${razonSocial} · ` : ""}Documento generado electrónicamente por AgendySuite · República Dominicana
        </p>
      </div>
    </footer>
  );
}
```

---

## 8. Verificación de Resiliencia del Parser Heurístico

Para erradicar de raíz el error tipográfico detectado por el Dueño (`"Ahorro1010986498"`), se afinan las siguientes salvaguardas:
1. **Espaciado garantizado en template**: La interpolación explícita `Cuenta de {tipoCuenta}: {numeroCuenta}` asegura que nunca se agrupen los tokens aunque el parser capture `Ahorro` sin espacios adyacentes.
2. **Normalización del tipo de cuenta**: Mapeo estricto a `"Ahorros"` o `"Corriente"` con capitalización adecuada.
3. **Desacoplamiento del nombre del banco en la lista de titulares**: Si una línea contiene `Qik Banco Digital Dominicano`, queda excluida automáticamente del array de personas autorizadas.
4. **Filtro de caracteres especiales**: Limpieza de guiones, asteriscos y viñetas repetitivas del texto libre.

---

## 9. Próximos Pasos (Workflow de Equipo-Dev)

1. **Aprobación del Dueño**: Presentar este documento y mockups correspondientes.
2. **Pase a Frontend-Dev (`frontend-dev`)**: Implementación directa en `frontend/src/components/DocumentFooter.tsx` y validación en las 3 vistas documentales (`/cotizaciones/[id]`, `/facturas/[id]`, `/v/cotizacion/[token]`).
3. **Pase a QA (`qa-engineer`)**: Verificación de pruebas automatizadas en `descuento_porcentaje_footer.test.mjs`, generación de PDF A4 y contraste visual WCAG 2.1 AA en temas claro y oscuro.

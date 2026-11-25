---
tags: [AgendySuite, adr]
fecha: 2026-11-25
estado: Diseno para alcance autorizado
---
# ADR 011 - Estructura de totales de documentos
Proyecto: [[AgendySuite]]
Referencias: [[Spec - estructura-totales-documentos]], [[UX - estructura-totales-documentos]]

## Decision
Crear frontend/src/components/DocumentTotals.tsx como componente presentacional compartido sin dependencias nuevas. Props minimas: subtotalNeto, descuentoTotal, impuestos, total, formatMoney, tasasItbis opcionales (valores reales del detalle). className opcional. Reconstruir subtotal bruto = subtotalNeto + descuentoTotal en presentacion; no recalcular total ni impuestos. Reutilizar calculateDiscountPercentage; null se presenta como 0.00% solo cuando descuento cero, manteniendo helper compatible con pruebas existentes.

Orden: Subtotal; Descuento (xx.xx%); separador; Subtotal con descuento; ITBIS (tasa); separador; TOTAL A PAGAR. dl/dt/dd con columnas alineadas, tabular-nums, importe nowrap, etiqueta flexible; descuento verde oscuro y monto gris; total morado. Bloque ancho completo movil y 24-26rem escritorio, break-inside-avoid en impresion. Mantener formato moneda existente mediante callback.

## Contratos por ruta
- cotizaciones/nueva y cotizaciones/editar/[id]: pasar subtotalNeto, totalDescuentos, totalImpuestos, totalGeneral y tasas detalles.map(tasa_itbis).
- facturas/nueva y facturas/editar/[id]: mismos valores; noLlevaItbis fuerza tasas [0], conforme al calculo vigente. En nueva, preservar rama de documento modificatorio y sus importes/etiquetas, integrar resumen compartido solo factura normal.
- cotizaciones/[id], v/cotizacion/[token], facturas/[id]: subtotalNeto = documento.total - documento.impuestos, descuentoTotal = documento.descuento_total, impuestos y total persistidos, tasas del detalle. Facturas/[id] conservar integro esDocumentoModificatorio.
- Vista factura admite notas credito/debito: sus saldos, ajustes y Monto del documento no deben convertirse a TOTAL A PAGAR.
- Publica usa misma implementacion para eliminar etiqueta fija 18%; impresion/exportador captura vista existente, verificar CSS de impresion y no romper captura.

## Etiqueta ITBIS
Helper puro opcional en documentoUtils.ts: tasas finitas no negativas, unicas. Una tasa: ITBIS (18%) o (0%); varias: ITBIS (tasas mixtas). Si falta una tasa o no hay detalle: ITBIS sin porcentaje. No inferir exencion simplemente porque impuestos=0 ni tasa=impuestos/neto: descuento total o bases mixtas harian esa inferencia incorrecta. No cambiar calculos fiscales o payloads.

## Validacion
Agregar pruebas solo de nueva logica de etiqueta fiscal si se crea helper, cubriendo unica/mixta/exenta/ausente y caso descuento 99,000/60,000=60.61%. Ejecutar pruebas existentes node --test src/__tests__/*.test.mjs, lint y build frontend. QA visual separada: movil, impresion y ejemplo solicitado. No backend/DB requerido. Preservar modificaciones previas sin commit, notas/footer y README existente; documentar cambio del modulo sin sobrescribir trabajo ajeno.

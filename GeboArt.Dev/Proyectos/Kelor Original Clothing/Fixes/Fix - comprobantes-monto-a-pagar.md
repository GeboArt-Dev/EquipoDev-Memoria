---
tags: [kelor, fix]
origen: "docs/fixes/comprobantes-monto-a-pagar.md"
tipo: fix
proyecto: "Kelor Original Clothing"
estado: no determinado
fecha: null
adaptado: 2026-10-26
---

# Fix: Comprobantes Monto a Pagar vs Pagado

- **Fecha**: 2026-10-21
- **Tipo**: Remediación Rápida (Bugfix)
- **Estado**: Resuelto y Verificado

## 1. Diagnóstico y Causa Raíz (RCA)
Los comprobantes de pedido y de carrito compartido reutilizaban de manera estática la etiqueta de importe pagado (`paymentReceiptAmount`) sin discriminar si el flujo o método de checkout solicitaba un pago en línea. En pedidos de carrito WhatsApp o con método de contra entrega (COD), se mostraba erróneamente "MONTO PAGADO" cuando la orden aún no había sido liquidada financieramente.

## 2. Parche Aplicado
- **Archivos modificados**:
  - `frontend/components/cart/CartCheckoutView.tsx`: Añadida etiqueta `paymentReceiptAmountToPay` en los diccionarios de idioma (ES/EN), función helper `isReceiptWithoutPaymentRequest` y bifurcación condicional para mostrar "Monto a pagar" en flujos sin cobro online previo (WhatsApp y COD), manteniendo "Monto pagado" para cobros web aprobados con tarjeta Azul.
  - `README.md`: Documentada la regla de negocio y función técnica de comprobantes.

## 3. Test de Regresión Obligatorio
- **Archivo de prueba**: `frontend/__tests__/components/CartCheckoutReceiptRegression.test.tsx`
- **Comprobación**: Valida de forma automatizada que los comprobantes de WhatsApp (ES y EN) y de contra entrega (COD) muestren "Monto a pagar" / "Amount to pay" excluyendo "Monto pagado", mientras que los comprobantes con cobro online vía tarjeta muestren "Monto pagado" / "Amount paid".

## 4. Verificación de No-Regresión
- **Suite ejecutada**: `cd frontend; npm test` (206/206 tests en 49 suites pasando) y `dotnet test` (31/31 tests pasando).
- **Resultado**: APROBADO (0 fallos, suite íntegra en verde)
- **Revisión de Seguridad**: Sin hallazgos Bloqueantes en Code Review

---
Proyecto: [[KOC]]

# Diagnóstico y RCA: Falsa Alerta "El total cambió" en Checkout y Discrepancia con Envío

**Fecha**: 2026-11-08  
**Proyecto**: kelororiginalclothing.com  
**Módulo**: Frontend (`CartCheckoutView.tsx`, `CheckoutPriceGuardPanel.tsx`) & Backend (`CarritoController.cs`, `CheckoutAmounts.cs`)  
**Severidad**: Alta (Confusión severa al comprador y riesgo de omisión de cobro de envío)  

---

## 1. Problema Observado
En el checkout, con 1 producto ("Enterizos Estraple 2 Colores Negro - Os", RD$400.00) y Entrega a Domicilio (RD$250.00), el sistema muestra un banner amarillo:
> **"El total cambió"**  
> *Revisa los precios actualizados y confirma para continuar.*  
> **Nuevo subtotal: RD$400.00**  
> **Nuevo total: RD$400.00**  
> [Confirmar nuevo total] [Cancelar]

Mientras que a la derecha, el "Resumen de compra" muestra:
> Subtotal: RD$400.00  
> Envío: RD$250.00  
> **Total estimado: RD$650.00**

El precio y subtotal del artículo son idénticos (RD$400.00), generando desconcierto absoluto en el comprador.

---

## 2. Root Cause Analysis (RCA)

### A. Sobrecarga Semántica en Backend (`CarritoController.cs:4892` / `TiendaController.cs:1996`)
1. El backend utiliza el código `PRECIO_CAMBIADO` para dos situaciones distintas:
   - Variación real de precios en el catálogo de productos (HU-10).
   - Discrepancia en el Total General (`CheckoutAmounts.Differs(totalRequest, montos.Total) >= 0.015`).
2. Cuando el frontend envió `totalRequest = 650.00` (400 + 250), pero el servidor calculó `freshShipping = 0.00` (debido al bug de la columna del SP previo o fallo de resolución de envío en sesión degradada), el backend calculó `montos.Total = 400.00`.
3. Al detectar `|650 - 400| = 250`, el backend respondió con `PRECIO_CAMBIADO`, enviando `subtotal: 400.00` y `total: 400.00`.

### B. Ausencia de Guarda de No-Operación en Frontend (`CartCheckoutView.tsx:6030` - `raisePriceIssue`)
1. Al recibir `PRECIO_CAMBIADO`, el frontend invocó `raisePriceIssue`.
2. La rutina evaluó `diffPricedLines(items, lines)` y encontró **0 artículos con cambio de precio** (`rows = []`).
3. Sin embargo, no validó si `rows.length === 0` y si `error.subtotal === subtotal`. Asumió ciegamente que los precios de los productos habían variado y montó el banner de confirmación obligatoria.
4. Renderizó `Nuevo subtotal: 400.00` y `Nuevo total: 400.00` (tomado directamente del `error.total` sin sumarle el envío de RD$250.00 ya seleccionado en pantalla).

### C. Riesgo Crítico de Negocio
Si el cliente hacía clic en **[Confirmar nuevo total]**, el frontend fijaba `confirmedTotalRef.current = 400.00`. Al reintentar la transacción, se cobraban RD$400.00 en lugar de RD$650.00, provocando la pérdida económica del flete (RD$250.00).

---

## 3. Plan de Solución

1. **Guarda de No-Op en `CartCheckoutView.tsx` (`raisePriceIssue`)**:
   Si `diffPricedLines(items, lines).length === 0` y la diferencia entre `error.subtotal` y `subtotal` es menor a 0.005, no levantar el panel de *"El total cambió"* para artículos.
2. **Cálculo Coherente de `issue.total` con Envío**:
   Si las prendas realmente cambiaran de precio, el `issue.total` proyectado en el panel debe calcularse coherentemente sumando el costo de envío activo (`shippingCost`) seleccionado por el cliente, evitando contradicciones con el resumen lateral.
3. **Diferenciación Semántica en Backend**:
   Asegurar que las discrepancias de flete se manejen bajo `COSTO_ENVIO_NO_VALIDADO` y no bajo `PRECIO_CAMBIADO`.

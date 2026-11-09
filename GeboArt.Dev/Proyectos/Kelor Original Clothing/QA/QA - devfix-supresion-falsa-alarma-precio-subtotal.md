---
tags: [kelororiginalclothing.com, qa]
---

# QA - Supresión de Falsa Alarma de Precio Cambiado por Eco de Subtotal (`devfix-supresion-falsa-alarma-precio-subtotal`)

Proyecto: [[kelororiginalclothing.com]]  
Módulo: Frontend / Checkout Web (`CartCheckoutView.tsx`, `CartCheckoutPriceGuard.test.tsx`)  
Fecha de Ejecución: 2026-11-09  
Responsable: QA Engineer  

---

## 1. Alcance de la Certificación

Auditoría técnica, ejecución de suites automatizadas y análisis de regresión en el flujo `/devfix` tras la remediación de la falsa alarma "El total cambió" en el Checkout:

1. **RCA Identificado y Remediado**:
   - En commit previo `a87f0b4`, `raisePriceIssue` asignaba de forma directa `candidateTotal = roundCurrencyAmount(error.total)` sin discriminar si `error.total` representaba un subtotal sin flete.
   - Cuando el backend retornaba `PRECIO_CAMBIADO` con `subtotal: X` y `total: X` habiendo un costo de envío activo `shippingCost > 0`, el frontend comparaba `X` contra `X + shippingCost`, disparando indebidamente el banner `checkout-price-guard-panel` y desplegando el copy contradictorio *"Nuevo subtotal: RD$X / Nuevo total: RD$X"*.
2. **Parche Quirúrgico Implementado (`CartCheckoutView.tsx`)**:
   - Detección precisa de eco de subtotal (`isSubtotalEcho`): se evalúa si `error.total` replica o no supera el subtotal existiendo un costo de envío activo (`shippingCost > 0`).
   - Si `isSubtotalEcho` es verdadero, `candidateTotal` ignora el valor defectuoso y utiliza el total general computado por el cliente (`computedGrandTotal = subtotal + shippingCost - discount`).
   - Normalización del mensaje de error alternativo (`fallbackMsg`): si `error.mensaje` hace referencia al total cambiado cuando no existen discrepancias reales, se neutraliza hacia la notificación de aviso estándar amigable sin desplegar falsas alarmas.
3. **Validación de Suites Automatizadas**:
   - Verificación de 2 nuevos tests de regresión en `CartCheckoutPriceGuard.test.tsx` (cobertura para pago contra entrega y pago con tarjeta Azul).
   - Verificación de la suite completa de componentes de carrito (9 suites, 179 tests pasados).
   - Verificación de la suite global del frontend Jest (134 suites, 1001 tests pasados).
   - Verificación de tipado estricto TypeScript (`tsc --noEmit`) sin errores.

---

## 2. Matriz de Verificación de Criterios (Gherkin)

| Criterio Gherkin | Test Asociado | Resultado |
|---|---|:---:|
| **Prevención de Falsa Alarma en Pago Contra Entrega (Caso Límite)**<br>Dado un carrito con entrega a domicilio y costo de envío activo<br>Cuando el backend responde `PRECIO_CAMBIADO` con `total` igual a `subtotal` (sin incluir el envío) pero las prendas y precios no cambiaron<br>Entonces no debe activarse el banner `checkout-price-guard-panel`, no debe congelarse la pantalla y se muestra la notificación de advertencia estándar amigable. | `CartCheckoutPriceGuard.test.tsx`: *no activación del banner cuando el backend devuelve PRECIO_CAMBIADO con total igual al subtotal sin incluir envío (falsa alerta por eco de subtotal evitada)* | **OK** |
| **Prevención de Falsa Alarma en Pago con Tarjeta Azul (Caso Límite)**<br>Dado un checkout con tarjeta Azul y costo de envío activo<br>Cuando la preparación del pago falla con error 400 y código `PRECIO_CAMBIADO` con `total` igual a `subtotal`<br>Entonces no debe activarse el banner `checkout-price-guard-panel`, no se redirige a la pasarela externa y se presenta el aviso de advertencia seguro. | `CartCheckoutPriceGuard.test.tsx`: *no activación del banner en pago con tarjeta (Azul) cuando PRECIO_CAMBIADO devuelve total igual al subtotal sin incluir envío* | **OK** |
| **Cambio de Precio Legítimo de Prendas (Caso Feliz)**<br>Dado un pedido donde los precios de catálogo de las prendas sí cambiaron en el servidor<br>Cuando el backend responde `PRECIO_CAMBIADO`<br>Entonces se despliega el panel de reconciliación mostrando el desglose antes/ahora y la coherencia del total integrando el envío. | `CartCheckoutPriceGuard.test.tsx`: *PRECIO_CAMBIADO cuando las prendas sí cambian de precio: coherencia del total con costo de envío* | **OK** |
| **Reconciliación Legítima de Total por Recálculo de Servidor (Caso Feliz)**<br>Dado un pedido donde las prendas no cambiaron pero el backend envió un recálculo genuino del total general<br>Cuando se recibe `PRECIO_CAMBIADO`<br>Entonces se presenta el nuevo total general para confirmación del cliente. | `CartCheckoutPriceGuard.test.tsx`: *reconciliación de total cuando productos y subtotal son idénticos pero el total del backend difiere (envío o recálculo)* | **OK** |
| **Integridad de Tipos y Compilación TypeScript**<br>Dado el código del frontend modificado<br>Cuando se ejecuta la verificación de tipos (`tsc --noEmit`)<br>Entonces compila limpiamente con 0 errores. | `cd frontend; npx tsc --noEmit` | **OK** |

---

## 3. Ejecución de la Suite de Pruebas Automatizadas

### Typechecking TypeScript (`tsc --noEmit`)
- **Comando**: `cd frontend; npx tsc --noEmit`
- **Resultado**: Código de salida `0` (**0 errores de tipos**)

### Jest (Suite Focalizada de la Feature)
- **Comando**: `npm --prefix frontend test -- CartCheckoutPriceGuard.test.tsx`
- **Resultados**:
  - Test Suites: **1 de 1 pasada**
  - Tests Totales: **31 pasados de 31** (incluyendo los 2 nuevos tests de regresión)
  - Fallados: **0**
  - Estado: **PASS**

### Jest (Suites de Módulo Carrito y Checkout)
- **Comando**: `npm --prefix frontend test -- __tests__/components/Cart`
- **Resultados**:
  - Test Suites: **9 de 9 pasadas**
  - Tests Totales: **179 pasados de 179**
  - Fallados: **0**
  - Estado: **PASS**

### Jest (Suite Global de No-Regresión)
- **Comando**: `npm --prefix frontend test`
- **Resultados**:
  - Test Suites: **134 de 134 pasadas**
  - Tests Totales: **1001 pasados de 1001**
  - Fallados: **0**
  - Tiempo de ejecución: **18.743 s**
  - Estado: **PASS (100% éxito sin regresiones)**

---

## 4. Bugs Encontrados

- **Ninguno**: El parche implementado en `frontend/components/cart/CartCheckoutView.tsx` es quirúrgico, no rompe contratos existentes y resuelve el falso positivo en todos los canales de pago evaluados (Contra Entrega y Tarjeta Azul).

---

## 5. Veredicto Final

**APROBADO**

**Justificación**:
El análisis de regresión y las pruebas automatizadas confirman que la heurística defensiva `isSubtotalEcho` suprime con éxito la falsa alarma de precio cuando el servidor devuelve un total idéntico al subtotal habiendo flete activo. Los 2 nuevos tests de regresión y los 31 tests de `CartCheckoutPriceGuard.test.tsx` pasaron al 100%, la suite global completó 1001/1001 tests exitosos y TypeScript validó con 0 errores. La documentación del proyecto ha sido actualizada conforme a las directrices de gobernanza.

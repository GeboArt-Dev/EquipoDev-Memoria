# Diagnóstico y RCA: Bloqueo en Checkout con Pago Contra Entrega al pulsar "Completar orden"

**Fecha**: 2026-11-09  
**Proyecto**: kelororiginalclothing.com  
**Módulo**: Frontend (`CartCheckoutView.tsx`) & Backend (`TiendaController.cs`)  
**Severidad**: Crítica (Bloqueo 100% de órdenes contra entrega en checkout)  
**Reportado**: "tras el arreglo del problema anterior, ahora no avanza al siguiente paso cuando presiono completar orden."

---

## 1. Problema Observado
Al presionar el botón **"Completar orden"** con la modalidad **"Pago contra entrega"** (y términos aceptados):
- El botón muestra brevemente el estado de carga y vuelve a su estado normal.
- La pantalla **no avanza** al paso de confirmación/éxito ni muestra ninguna notificación de error.

---

## 2. Root Cause Analysis (RCA)

### Causa Primaria: Salida Silenciosa (Silent Return) en `raisePriceIssue`
En el commit reciente `35e4ee36`, con el objetivo de evitar el modal falso de "El total cambió", se agregó la guarda:
```ts
const lines = error.lineas ?? [];
const rows = diffPricedLines(items, lines);
if (rows.length === 0 && Math.abs((error.subtotal ?? subtotal) - subtotal) < 0.005) {
  return;
}
```

1. **Rechazo por el Backend**:
   Al enviar la orden contra entrega a `Tienda/TIENDA_ORDEN_PEDIDO_INSERTAR_DELIVERY_WEB`, el backend detecta una discrepancia en el total general (`objeto.TOTAL != montos.Total`, típicamente por cálculo del flete en servidor vs cliente) y responde con:
   ```json
   {
     "respuesta": false,
     "codigo": "PRECIO_CAMBIADO",
     "mensaje": "El total cambió...",
     "subtotal": 400.0,
     "total": ...
   }
   ```
2. **Intercepción y Congelamiento**:
   - En [`CartCheckoutView.tsx:6884`](file:///d:/GeboArt.Dev/kelororiginalclothing.com/frontend/components/cart/CartCheckoutView.tsx#L6884):
     `parseCheckoutPriceError(response)` detecta `deliveryPriceError`.
     Limpia avisos (`setPaymentNotice(null)`) e invoca `raisePriceIssue("payment", deliveryPriceError)`.
   - Como los productos en sí no cambiaron de precio unitario (`rows.length === 0`) y el subtotal es idéntico (`Math.abs(diff) < 0.005`), la guarda ejecuta **`return;` inmediato**.
   - Al ejecutar `return;`:
     * No se abre el modal ni se muestra ningún mensaje de error al usuario.
     * No se confirma ni reintenta la orden con el total reconciliado.
     * La orden **nunca se insertó** en la base de datos (el backend la rechazó con `respuesta: false`).
     * El bloque `finally` restaura el botón (`paymentPreparing = false`).
   - El usuario queda atrapado en la pantalla sin avanzar y sin ninguna retroalimentación.

---

## 3. Causa Secundaria: Discrepancia de Flete entre Frontend y Backend en Contra Entrega
¿Por qué el backend rechaza la orden con `PRECIO_CAMBIADO`?
En `TiendaController.cs:1958`, el backend intenta resolver `TryResolveDestinationShipping(objeto.ZONA, objeto.DESTINO, out envioServidor)`.
Si los valores de `ZONA` y `DESTINO` enviados en el payload difieren del identificador o descripción que el backend espera, el servidor resuelve `envioServidor = 0`, calculando `montos.Total = 400` mientras que el cliente envía `TOTAL = 650`.

---

## 4. Plan de Remediación

1. **En Frontend (`CartCheckoutView.tsx` - `raisePriceIssue`)**:
   - La guarda no debe salir en silencio si el total del servidor difiere del total local (`Math.abs(error.total - total) >= 0.005`).
   - Si no hay diferencias en prendas pero sí en el flete/total general, debe permitirse la reconciliación del total del servidor o reintentar automáticamente con el total validado por el backend, sin congelar la interfaz.
2. **En Backend y Frontend (Payload de Delivery)**:
   - Verificar la consistencia de los campos de zona y destino enviados en `tiendaApi.insertarOrdenDelivery` para que coincidan con la resolución de `TryResolveDestinationShipping`.

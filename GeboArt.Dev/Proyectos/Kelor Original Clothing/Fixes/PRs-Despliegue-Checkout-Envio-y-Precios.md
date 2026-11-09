# Pull Requests de Despliegue: Remediación de Checkout, Envío y Privacidad Comercial

**Fecha**: 2026-11-08  
**Proyecto**: kelororiginalclothing.com  
**Rama Origen**: `fix/checkout-shipping-and-pricing-guard`  
**Estado**: Publicados y Listos para Merge  

---

## 📌 Resumen de Pull Requests Generados

| Repositorio | PR # | Rama Base | Estado | Enlace |
| :--- | :---: | :--- | :---: | :--- |
| **DataBaseMs** | **#16** | `master` | OPEN | [PR #16 en GitHub](https://github.com/Kelor-Original-Clothing/databasems/pull/16) |
| **backend** | **#243** | `development` | OPEN | [PR #243 en GitHub](https://github.com/Kelor-Original-Clothing/backend/pull/243) |
| **frontend** | **#246** | `development` | OPEN | [PR #246 en GitHub](https://github.com/Kelor-Original-Clothing/frontend/pull/246) |

---

## 📋 Detalle Técnico por Componente

### 1. DataBaseMs (PR #16)
- **Título**: `fix(sp): proyectar CODIGO_ZONA y PRECIO en DELIVERY_ZONA_DESTINO_CONSULTA_ACTIVO_WEB`
- **Cambio**: Proyección de `ZD.CODIGO_ZONA` y `ZD.PRECIO` en el Stored Procedure para evitar errores de DataReader y resolver tarifas de envío activas.

### 2. Backend (PR #243)
- **Título**: `fix(checkout): resolver tarifa de envio a domicilio defensivamente con fallback a filtro web`
- **Cambio**:
  - Lectura tolerante e insensible a mayúsculas/minúsculas en `CD_Delivery_Zona_Destino.cs` con métodos auxiliares `HasColumn` y `ReadDeliveryZonaDestinoRow`.
  - Fallback automático hacia `DELIVERY_ZONA_DESTINO_CONSULTA_FILTRO_WEB` en `CN_Delivery_Zona_Destino.cs` ante listas activas vacías.
  - Resolución robusta en `CheckoutAmounts.cs`.
  - 802 pruebas unitarias pasando al 100%.

### 3. Frontend (PR #246)
- **Título**: `fix(checkout): suprimir falsas alertas de precio cambiado y proteger privacidad de sesion`
- **Cambio**:
  - Guarda No-Op en `CartCheckoutView.tsx`: no alertar si los precios de las prendas y subtotal son idénticos.
  - Integración obligatoria del costo de envío seleccionado en `computedTotal`.
  - Neutralización de copys de sesión en `cart-pricing-copy.ts` (ES/EN) para proteger la confidencialidad de precios por cliente.
  - 998 pruebas unitarias pasando al 100%.

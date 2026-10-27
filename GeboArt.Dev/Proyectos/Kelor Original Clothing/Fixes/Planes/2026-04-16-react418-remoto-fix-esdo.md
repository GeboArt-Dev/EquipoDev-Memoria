---
tipo: fix
proyecto: "Kelor Original Clothing"
estado: no determinado
fecha: null
tags: [kelor-original-clothing, fix]
adaptado: 2026-10-26
---

# Fix React 418 en remoto (es-DO + deploy estable)

Fecha: 2026-04-16
Ruta: `D:\GeboArt.Dev\kelororiginalclothing.com\frontend`

## 1. EXPLORE

- Error reportado: `Minified React error #418` solo en ambiente remoto.
- Se detecto render de moneda sin locale explicito en:
  - `components/account/orders/OrderItem.tsx`
- Se detecto formato monetario forzado a `en-US` en:
  - `components/account/orders/OrderView.tsx`
  - `components/account/AccountOrdersView.tsx`
- En publish profile estaba `EnableMsDeployAppOffline=false`, lo que aumenta riesgo de mezcla de artefactos durante despliegue.

## 2. PLAN

1. Estandarizar formato monetario a `es-DO` en vistas de pedidos.
2. Activar `AppOffline` en MSDeploy para reducir inconsistencias de runtime durante publish.
3. Validar compilacion de frontend.

## 3. IMPLEMENT

Cambios aplicados:
- `OrderItem.tsx`: `toLocaleString("es-DO")`.
- `OrderView.tsx`: `formatCurrency` usa `es-DO`.
- `AccountOrdersView.tsx`: `formatCurrency` usa `es-DO`.
- `FrontEnd.pubxml`: `EnableMsDeployAppOffline=true`.

Validacion:
- `npm run build` exitoso.

Pendiente operativo fuera de repo:
- Si hay Cloudflare/Rocket Loader/minificacion HTML en el host, desactivarlo para este sitio si persisten errores de hidratacion.

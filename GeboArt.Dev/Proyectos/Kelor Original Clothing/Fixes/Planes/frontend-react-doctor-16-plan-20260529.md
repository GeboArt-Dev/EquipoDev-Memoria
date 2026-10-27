---
tipo: fix
proyecto: "Kelor Original Clothing"
estado: no determinado
fecha: null
tags: [kelor-original-clothing, fix]
adaptado: 2026-10-26
---

# Plan cierre 16 warnings React Doctor (2026-05-29)

1) Concurrencia async
- app/[locale]/layout.tsx: paralelizar getPublicConfig + getDictionary
- src/services/home.ts: paralelizar llamadas independientes detectadas
- app/api/payments/azul/status/route.ts: confirmar/ajustar Promise.all y parseos

2) SEO metadata
- app/page.tsx: export metadata
- app/[locale]/w/[alias]/page.tsx: export metadata

3) Estructuras y complejidad
- app/api/account/client/addresses/[id]/default/route.ts: reemplazar find en bucle por Map
- app/api/account/client/addresses/[id]/route.ts: reemplazar find en bucle por Map
- app/api/public/search/route.ts: usar toSorted
- src/lib/cart-store.ts: short-circuit length+every
- src/services/productService.ts: eliminar sort()[0] para min/max

4) UI
- components/account/orders/OrderProductsPanel.tsx: size-[86px] y next/image
- src/lib/auth-store.ts: renombrar constantes de storage key para evitar falso positivo de secrets

5) Validación
- npm run lint
- npm run doctor -- --json

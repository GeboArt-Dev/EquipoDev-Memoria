---
tipo: spec
proyecto: "Kelor Original Clothing"
estado: no determinado
fecha: null
tags: [kelor-original-clothing, spec]
adaptado: 2026-10-26
---

# Implementacion /recientes persistente

- Backend: endpoints TIENDA_CLIENTE_NAVEGACION_INSERTAR_WEB y TIENDA_CLIENTE_NAVEGACION_MIGRAR_TEMPORAL_A_CLIENTE_WEB en ProductosController + CN/CD.
- Backend: TIENDA_PRODUCTO_RECIENTES_WEB en CD_Tienda_Productos ahora usa APP_EVENT_LOG por CLIENTE_ID, evento view, vigencia configurable y max configurable.
- Admin E-commerce: parametros RECENTLY_VIEWED_LIFETIME_DAYS (1-90) y RECENTLY_VIEWED_MAX_ITEMS (1-48) en consulta/guardado y UI.
- Frontend: nueva vista RecentlyViewedView + wiring en app/[locale]/[slug]/page.tsx.
- DB: migracion para defaults de parametros.
- Docs: actualizar README.TECNICO en backend y frontend.

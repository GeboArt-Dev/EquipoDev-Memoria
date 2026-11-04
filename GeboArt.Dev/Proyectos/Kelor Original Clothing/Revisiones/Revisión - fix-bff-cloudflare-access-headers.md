---
tags: [kelor, revision]
tipo: revision
proyecto: "Kelor Original Clothing"
estado: APROBADO
fecha: 2026-11-03
---

# Revisión: service token de Cloudflare Access en el BFF (frontend 1.4.2)

Proyecto: [[KOC]] · QA: [[GeboArt.Dev/Proyectos/Kelor Original Clothing/QA/QA - fix-bff-cloudflare-access-headers|QA - fix-bff-cloudflare-access-headers]] · Fix: [[GeboArt.Dev/Proyectos/Kelor Original Clothing/Fixes/Fix - login-tras-restablecer-clave|Fix - login-tras-restablecer-clave]]

**Veredicto: APROBADO, sin hallazgos bloqueantes.**

- **Secretos (A02/A05):**
  - El service token solo se añade si el origen exacto (esquema, host y puerto) de la URL coincide con `LEGACY_MVC_BASE_URL` o `SERVER_API_BASE_URL`. Hay tests para un host ajeno y para un dominio con el mismo prefijo.
  - No se registra ningún valor. Los tests usan marcadores, no valores reales.
- **SSRF (A10):** no amplía la superficie. Todos los callers de `fetchLegacyUpstream` construyen la URL desde esas bases, y el proxy valida los segmentos (`isAllowedSegment`).
- **Compatibilidad:** sin las variables `CF_ACCESS_*` (local) el comportamiento es idéntico. En las rutas que ya añadían el token, `set` reescribe el mismo valor.
- **No bloqueante (ya existía):** si el backend respondiera con una redirección a otro origen, `fetch` reenviaría las cabeceras personalizadas. El login usa `redirect: "manual"`; el proxy y otras rutas siguen redirecciones como antes. Posible mejora: `redirect: "manual"` o descartar el token en redirecciones entre orígenes.
- **Deuda:** el proxy, keepalive, `http-client`, `public-config` y `whatsapp-assigned-agent` siguen añadiendo el token por su cuenta. Se puede unificar en `fetchLegacyUpstream` más adelante; queda fuera del parche mínimo.

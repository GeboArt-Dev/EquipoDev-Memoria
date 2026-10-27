---
tipo: spec
proyecto: "Kelor Original Clothing"
estado: no determinado
fecha: null
tags: [kelor-original-clothing, spec]
adaptado: 2026-10-26
---

# Plan - CSP segura con nonce para Next

## Objetivo
Resolver bloqueos de scripts inline de Next sin usar `unsafe-inline` en `script-src-elem`.

## Explore
- Revisar `web.config`, `next.config.ts`, `proxy.ts`, `server.js`.
- Confirmar conflicto entre CSP estatica IIS y scripts inline de hidratacion.

## Implement
- Mover CSP a `proxy.ts` con nonce por request.
- Inyectar nonce en request (`x-nonce`) y CSP en response.
- Remover CSP estatica en `web.config` para evitar doble politica/conflicto.

## Verificacion
- Ejecutar `npm --prefix frontend run build`.

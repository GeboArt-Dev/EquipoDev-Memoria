---
tipo: arquitectura
proyecto: "Kelor Original Clothing"
estado: no determinado
fecha: null
tags: [kelor-original-clothing, arquitectura]
adaptado: 2026-10-26
---

# Task Plan: Frontend Cache Freshness Policy

## Objective
Ensure browser receives latest frontend changes (.js/.css) predictably after deploys.

## Explore
- Next.js app with `next.config.ts` and no explicit `headers()` policy.
- Dynamic pages use ISR (`revalidate = 30`) in some routes.
- Risk: stale HTML from proxy/CDN/browser can keep pointing to old client bundles.

## Minimal Strategy
1. Add `headers()` in `next.config.ts`.
2. Force HTML/doc navigations to revalidate (`Cache-Control: no-cache, no-store, must-revalidate`).
3. Keep hashed bundles in `/_next/static/*` immutable (safe and fast).
4. Make `/assets/*` (public non-hashed files) always revalidate.

## Validation
- Run `npm run lint`.
- Verify config compiles and changed headers are present in source.

## Scope
- Include: `frontend/next.config.ts`
- Exclude from commit: `.workplans`

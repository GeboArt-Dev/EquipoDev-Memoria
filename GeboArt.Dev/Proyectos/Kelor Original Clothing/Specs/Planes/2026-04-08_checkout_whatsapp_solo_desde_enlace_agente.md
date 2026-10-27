---
tipo: spec
proyecto: "Kelor Original Clothing"
estado: no determinado
fecha: null
tags: [kelor-original-clothing, spec]
adaptado: 2026-10-26
---

# 2026-04-08 - Checkout WhatsApp solo desde enlace de agente

## EXPLORE
- `CartCheckoutView` recupera alias de agente desde query, `sessionStorage` y cookie (`KELOR_WA_ALIAS`).
- Ese fallback persistente permite que el canal WhatsApp aparezca aunque la navegacion actual no venga de `/w/{alias}`.
- `proxy.ts` y `app/[locale]/w/[alias]/page.tsx` redirigen con `wa`, pero no marcan de forma fuerte el origen de agente para el checkout.

## PLAN
1. Marcar origen de agente al entrar por `/w/{alias}` con `wa_src=agent`.
2. Persistir contexto de agente solo cuando exista origen valido (`wa_src=agent`).
3. En checkout, si no hay origen de agente valido, limpiar alias persistido y ocultar flujo WhatsApp.
4. Mantener compatibilidad del flujo cuando si viene desde enlace agente.
5. Validar con `npm run lint` y `npm run build`.

## IMPLEMENT
- `frontend/proxy.ts`
- `frontend/app/[locale]/w/[alias]/page.tsx`
- `frontend/components/cart/CartCheckoutView.tsx`

## COMMIT
- Commit local (sin PR) hasta confirmacion funcional.

---
tipo: fix
proyecto: "Kelor Original Clothing"
estado: no determinado
fecha: null
tags: [kelor-original-clothing, fix]
adaptado: 2026-10-26
---

# Fix console warnings after OTP rollout (2026-04-08)

## EXPLORE
- Revisar por qué `POST /api/auth/login` devuelve `401` en flujo OTP exitoso.
- Identificar componente que renderiza `/assets/brand/logo_ligth_kelor.svg` above-the-fold.

## PLAN
1. Tratar `otp_required` como estado intermedio no-error en BFF (`/api/auth/login`) para evitar `401` en desafío OTP.
2. Hacer parser de `authService.login` tolerante a payload `ok:false` aunque HTTP sea 200.
3. Marcar logo principal del header con carga eager/priority para suprimir warning de LCP.
4. Ejecutar `npm run lint` y `npm run build` en frontend.

## IMPLEMENT
- Editar solo frontend:
  - `app/api/auth/login/route.ts`
  - `src/services/authService.ts`
  - `components/SiteHeader.tsx`

## COMMIT/PR
- Si validación pasa, preparar commit con justificación clara y dejar listo para push/PR.

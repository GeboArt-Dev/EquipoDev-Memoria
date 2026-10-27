---
tipo: spec
proyecto: "Kelor Original Clothing"
estado: no determinado
fecha: null
tags: [kelor-original-clothing, spec]
adaptado: 2026-10-26
---

# Plan - Ocultar Dirección de referencia en checkout

Fecha: 2026-05-12
Issue: https://github.com/Kelor-Original-Clothing/frontend/issues/165
Scope: frontend (con validación de impacto backend vía payloads)

## EXPLORE (sin cambios)
1. Identificar en `components/cart/CartCheckoutView.tsx` dónde se renderiza `Dirección de referencia`.
2. Identificar validaciones obligatorias asociadas al campo en flujos web/whatsapp.
3. Verificar cómo se materializa `DIRECCION` en payloads de checkout para backend.

## IMPLEMENT
1. Ocultar/remover input `Dirección de referencia` para `EnvioNacional` en checkout web y whatsapp.
2. Quitar obligatoriedad del campo en validaciones de continuidad de flujo.
3. Mantener compatibilidad de materialización enviando fallback seguro para `DIRECCION` cuando aplique `EnvioNacional`.
4. Mantener obligatorio `Dirección completa` para `Entrega a domicilio`.

## VALIDATE
1. Verificar por búsqueda que no queden referencias activas al campo en render de `EnvioNacional`.
2. Ejecutar `npm run lint` en frontend para validar compilación estática.
3. Verificar `git diff` para confirmar cambio acotado.

## UPDATE README
1. Actualizar `frontend/README.TECNICO.md` con entrada técnica del cambio.
2. Confirmar orden cronológico descendente (más reciente arriba).

## COMMIT
- Pendiente de confirmación explícita del usuario.

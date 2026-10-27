---
tipo: spec
proyecto: "Kelor Original Clothing"
estado: no determinado
fecha: null
tags: [kelor-original-clothing, spec]
adaptado: 2026-10-26
---

# Plan - Reactividad / no-adjust-state-on-prop-change (frontend)

Fecha: 2026-05-29
Ruta: D:\GeboArt.Dev\kelororiginalclothing.com\frontend

## Objetivo
Reducir de forma real la deuda de `setState` sincronico en `useEffect` (origen de `no-adjust-state-on-prop-change` / `react-hooks/set-state-in-effect`) sin romper flujos existentes.

## Evidencia base (explore)
- Existe baseline en `frontend/eslint-report.json`.
- Conteo actual en ese reporte:
  - `react-hooks/set-state-in-effect`: 75
  - `react-hooks/refs`: 40
  - `react-hooks/preserve-manual-memoization`: 2
- Top archivo por impacto: `components/cart/CartCheckoutView.tsx` (27).

## Estrategia minimalista
1. No tocar `CartCheckoutView` en la primera fase (alto riesgo funcional).
2. Corregir primero hooks compartidos y componentes aislados con patron de ajuste de estado directo por cambios reactivos.
3. Mantener cambios pequenos, verificables y sin fallbacks de comportamiento.
4. Medir antes/despues con reporte dedicado para no depender de configuracion `off` global.

## Implementacion (fase 1)
1. `src/hooks/useSearchSuggestions.ts`
- Evitar `setSuggestions` y `setLoading` sincronicos tempranos dentro del cuerpo del effect.
- Mantener solo actualizacion post-async en callback, con guardas de cancelacion.

2. `src/hooks/usePriceTierAccess.ts`
- Eliminar ajuste de estado sincronico `loading: true` dentro del effect.
- Derivar estado de carga a partir de clave de solicitud/inflight en memoria o estructura equivalente sin cascada innecesaria.

3. `components/BannerGallery.tsx`
- Remover reset sincronico de estado por cambio de longitud de slides.
- Reemplazar por logica derivada o clamp seguro en render/evento de navegacion.

## Verificacion
1. Generar reporte dedicado con regla activa:
- `npx eslint . --rule "react-hooks/set-state-in-effect:error" -f json -o eslint-reactivity-report.json`
2. Comparar conteo `react-hooks/set-state-in-effect` contra baseline (75).
3. Ejecutar `npm run lint` para asegurar que no se introduce regresion en pipeline actual.

## Criterio de salida
- Reduccion medible de incidencias en `eslint-reactivity-report.json`.
- Sin cambios en flujo de checkout critico.
- README actualizado con el avance tecnico de la fase.

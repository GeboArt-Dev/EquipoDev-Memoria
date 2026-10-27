---
tipo: fix
proyecto: "Kelor Original Clothing"
estado: no determinado
fecha: null
tags: [kelor-original-clothing, fix]
adaptado: 2026-10-26
---

# Plan: Fix MojiBake en frontend

1. Validar archivos afectados por patrones de MojiBake (`Ã`, `Â`, `�`, `â...`).
2. Corregir codificación únicamente en los archivos afectados detectados:
   - `components/cart/CartCheckoutView.tsx`
   - `README.TECNICO.md`
3. Re-validar con `rg` que no queden patrones MojiBake en `frontend`.
4. Ejecutar validación rápida de lint para asegurar que no se rompió implementación.
5. Actualizar README técnico con registro de corrección.
